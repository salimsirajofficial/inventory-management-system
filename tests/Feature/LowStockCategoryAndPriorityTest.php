<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Enums\UserRole;
use App\Livewire\Categories\CategoryForm;
use App\Livewire\Products\LowStockProductTable;
use App\Livewire\Products\ProductForm;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Unit;
use App\Models\User;
use App\Services\DashboardStatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class LowStockCategoryAndPriorityTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Unit $unit;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'username' => 'admin_lowstock_tester',
            'role' => UserRole::ADMIN,
        ]);

        $this->unit = Unit::create([
            'name' => 'Pieces',
            'symbol' => 'pcs',
        ]);

        $this->customer = Customer::create([
            'name' => 'Walk-in Customer',
            'phone' => '0911000000',
        ]);
    }

    public function test_category_form_saves_min_stock_threshold_and_products_inherit_it(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CategoryForm::class)
            ->set('name', 'Soft Drinks')
            ->set('min_stock', 25)
            ->call('save')
            ->assertHasNoErrors();

        $category = Category::where('name', 'Soft Drinks')->first();
        $this->assertNotNull($category);
        $this->assertEquals(25, $category->min_stock);

        // Create a product without setting min_stock (inherits from category)
        Livewire::test(ProductForm::class)
            ->set('name', 'Ambo Water 500ml')
            ->set('sku', 'AMB-500')
            ->set('category_id', $category->id)
            ->set('unit_id', $this->unit->id)
            ->set('purchase_price', 20)
            ->set('selling_price', 30)
            ->set('quantity', 20)
            ->set('min_stock', null)
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::where('sku', 'AMB-500')->first();
        $this->assertNull($product->min_stock);
        $this->assertEquals(25, $product->effective_min_stock);
        $this->assertEquals('low_stock', $product->stock_status);
        $this->assertTrue(Product::lowStock()->where('id', $product->id)->exists());

        // Raising stock above category limit moves it to in_stock
        $product->update(['quantity' => 30]);
        $product->refresh();
        $this->assertEquals('in_stock', $product->stock_status);
        $this->assertFalse(Product::lowStock()->where('id', $product->id)->exists());

        // Updating category min_stock to 35 triggers low_stock again without touching product
        $category->update(['min_stock' => 35]);
        $product->refresh();
        $this->assertEquals(35, $product->effective_min_stock);
        $this->assertEquals('low_stock', $product->stock_status);
        $this->assertTrue(Product::lowStock()->where('id', $product->id)->exists());
    }

    public function test_product_level_min_stock_override_takes_precedence_over_category(): void
    {
        $category = Category::create([
            'name' => 'Grains',
            'slug' => 'grains',
            'min_stock' => 20,
        ]);

        $product = Product::create([
            'name' => 'Special Teff',
            'sku' => 'TEFF-01',
            'category_id' => $category->id,
            'unit_id' => $this->unit->id,
            'purchase_price' => 100,
            'selling_price' => 130,
            'quantity' => 10,
            'min_stock' => 5,
            'is_active' => true,
        ]);

        $this->assertEquals(5, $product->effective_min_stock);
        $this->assertEquals('in_stock', $product->stock_status);
        $this->assertFalse(Product::lowStock()->where('id', $product->id)->exists());
    }

    public function test_low_stock_alerts_prioritize_frequently_sold_products_on_top(): void
    {
        Cache::forget('dashboard_low_stock');

        $category = Category::create([
            'name' => 'Beverages',
            'slug' => 'beverages',
            'min_stock' => 20,
        ]);

        // Product A: never sold, lowest quantity (1 left)
        $slowItem = Product::create([
            'name' => 'Slow Item',
            'sku' => 'SLOW-1',
            'category_id' => $category->id,
            'unit_id' => $this->unit->id,
            'purchase_price' => 10,
            'selling_price' => 15,
            'quantity' => 1,
            'min_stock' => null,
            'is_active' => true,
        ]);

        // Product B: moderately sold (5 units)
        $mediumItem = Product::create([
            'name' => 'Medium Item',
            'sku' => 'MED-1',
            'category_id' => $category->id,
            'unit_id' => $this->unit->id,
            'purchase_price' => 10,
            'selling_price' => 15,
            'quantity' => 8,
            'min_stock' => null,
            'is_active' => true,
        ]);

        // Product C: fast-moving / often on sale (40 units across multiple sales), 10 left
        $fastItem = Product::create([
            'name' => 'Fast Moving Item',
            'sku' => 'FAST-1',
            'category_id' => $category->id,
            'unit_id' => $this->unit->id,
            'purchase_price' => 10,
            'selling_price' => 15,
            'quantity' => 10,
            'min_stock' => null,
            'is_active' => true,
        ]);

        $this->recordCompletedSale($mediumItem, 5);
        $this->recordCompletedSale($fastItem, 25);
        $this->recordCompletedSale($fastItem, 15);

        /** @var DashboardStatsService $statsService */
        $statsService = app(DashboardStatsService::class);
        $alerts = $statsService->getLowStockProducts(5);

        $this->assertCount(3, $alerts);
        $this->assertEquals($fastItem->id, $alerts[0]['id']);
        $this->assertEquals($mediumItem->id, $alerts[1]['id']);
        $this->assertEquals($slowItem->id, $alerts[2]['id']);
        $this->assertEquals(40, (int) $alerts[0]['recent_sold_qty']);

        // Also verify LowStockProductTable renders with fast-moving item first
        $this->actingAs($this->admin);
        Livewire::test(LowStockProductTable::class)
            ->assertSeeInOrder(['Fast Moving Item', 'Medium Item', 'Slow Item']);
    }

    private function recordCompletedSale(Product $product, int $qty): void
    {
        $sale = Sale::create([
            'invoice_number' => 'INV-' . uniqid(),
            'customer_id' => $this->customer->id,
            'created_by' => $this->admin->id,
            'sale_date' => now()->subDays(2),
            'subtotal' => $qty * $product->selling_price,
            'tax' => 0,
            'discount' => 0,
            'total' => $qty * $product->selling_price,
            'cash_received' => $qty * $product->selling_price,
            'change' => 0,
            'payment_method' => PaymentMethod::CASH,
            'status' => SaleStatus::COMPLETED,
        ]);

        SaleItem::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'quantity' => $qty,
            'cost_price' => $product->purchase_price,
            'unit_price' => $product->selling_price,
            'final_price' => $product->selling_price,
            'discount' => 0,
            'subtotal' => $qty * $product->selling_price,
        ]);
    }
}
