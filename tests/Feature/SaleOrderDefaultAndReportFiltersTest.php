<?php

namespace Tests\Feature;

use App\Models\CashReceipt;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ReturnRecord;
use App\Models\Sale;
use App\Models\SaleOrder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleOrderDefaultAndReportFiltersTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::where('email', 'superadmin@gmail.com')->firstOrFail();
        $this->superAdmin->role = 'superadmin';
        $this->superAdmin->is_active = true;
        $this->superAdmin->save();

        $this->customer = Customer::firstOrFail();

        $this->actingAs($this->superAdmin);
    }

    public function test_default_article_is_preselected_on_sale_order_create(): void
    {
        $product = Product::where('parent_category', 'Bee Comfort')->firstOrFail();

        $response = $this->post(route('products.default-sale-order', $product));
        $response->assertRedirect();
        $this->assertTrue($product->fresh()->is_default_sale_order);

        $createPage = $this->get(route('orders.create'));
        $createPage->assertStatus(200);
        $createPage->assertViewHas('defaultSaleOrderArticle', $product->title);
        $createPage->assertSee('value="' . e($product->title) . '" selected', false);
    }

    public function test_crv_shows_filtered_total_and_print_list_uses_same_filters(): void
    {
        $today = Carbon::today();

        CashReceipt::create([
            'voucher_no' => 'CRV-FILTER-TODAY',
            'customer_id' => $this->customer->id,
            'user_id' => $this->superAdmin->id,
            'payment_date' => $today->toDateString(),
            'amount' => 1111.00,
            'payment_method' => 'cash',
        ]);

        CashReceipt::create([
            'voucher_no' => 'CRV-FILTER-OLD',
            'customer_id' => $this->customer->id,
            'user_id' => $this->superAdmin->id,
            'payment_date' => $today->copy()->subDays(10)->toDateString(),
            'amount' => 2222.00,
            'payment_method' => 'cash',
        ]);

        $filters = [
            'from_date' => $today->toDateString(),
            'to_date' => $today->toDateString(),
        ];

        $index = $this->get(route('receipts.index', $filters));
        $index->assertStatus(200);
        $index->assertSee('CRV-FILTER-TODAY');
        $index->assertDontSee('CRV-FILTER-OLD');
        $index->assertSee('Total (1 voucher)');
        $index->assertSee('Rs. 1,111.00');

        $printList = $this->get(route('receipts.print-list', $filters));
        $printList->assertStatus(200);
        $printList->assertSee('CRV-FILTER-TODAY');
        $printList->assertDontSee('CRV-FILTER-OLD');
        $printList->assertSee('TOTAL (1 voucher)');
        $printList->assertSee('Rs. 1,111.00');
    }

    public function test_returns_date_range_filter(): void
    {
        $today = Carbon::today();

        ReturnRecord::create([
            'return_no' => 'RET-FILTER-TODAY',
            'return_type' => 'bee_comfort',
            'customer_id' => $this->customer->id,
            'user_id' => $this->superAdmin->id,
            'return_date' => $today->toDateString(),
            'total_amount' => 500.00,
            'reason' => 'Recent return',
        ]);

        ReturnRecord::create([
            'return_no' => 'RET-FILTER-OLD',
            'return_type' => 'bee_comfort',
            'customer_id' => $this->customer->id,
            'user_id' => $this->superAdmin->id,
            'return_date' => $today->copy()->subDays(20)->toDateString(),
            'total_amount' => 700.00,
            'reason' => 'Old return',
        ]);

        $response = $this->get(route('returns.index', [
            'from_date' => $today->toDateString(),
            'to_date' => $today->toDateString(),
        ]));

        $response->assertStatus(200);
        $response->assertSee('RET-FILTER-TODAY');
        $response->assertDontSee('RET-FILTER-OLD');
    }

    public function test_sales_and_orders_date_range_filters(): void
    {
        $today = Carbon::today();

        Sale::create([
            'invoice_no' => 'INV-FILTER-TODAY',
            'bill_type' => 'bee_comfort',
            'customer_id' => $this->customer->id,
            'user_id' => $this->superAdmin->id,
            'invoice_date' => $today->toDateString(),
            'subtotal' => 1000.00,
            'discount' => 0,
            'total_amount' => 1000.00,
        ]);

        Sale::create([
            'invoice_no' => 'INV-FILTER-OLD',
            'bill_type' => 'bee_comfort',
            'customer_id' => $this->customer->id,
            'user_id' => $this->superAdmin->id,
            'invoice_date' => $today->copy()->subDays(20)->toDateString(),
            'subtotal' => 2000.00,
            'discount' => 0,
            'total_amount' => 2000.00,
        ]);

        SaleOrder::create([
            'order_no' => 'ORDER-FILTER-TODAY',
            'customer_id' => $this->customer->id,
            'user_id' => $this->superAdmin->id,
            'order_date' => $today->toDateString(),
            'status' => 'Pending',
            'total_quantity' => 10,
            'total_amount' => 1500.00,
        ]);

        SaleOrder::create([
            'order_no' => 'ORDER-FILTER-OLD',
            'customer_id' => $this->customer->id,
            'user_id' => $this->superAdmin->id,
            'order_date' => $today->copy()->subDays(20)->toDateString(),
            'status' => 'Pending',
            'total_quantity' => 20,
            'total_amount' => 3000.00,
        ]);

        $sales = $this->get(route('sales.index', [
            'start_date' => $today->toDateString(),
            'end_date' => $today->toDateString(),
        ]));
        $sales->assertStatus(200);
        $sales->assertSee('INV-FILTER-TODAY');
        $sales->assertDontSee('INV-FILTER-OLD');

        $orders = $this->get(route('orders.index', [
            'start_date' => $today->toDateString(),
            'end_date' => $today->toDateString(),
        ]));
        $orders->assertStatus(200);
        $orders->assertSee('ORDER-FILTER-TODAY');
        $orders->assertDontSee('ORDER-FILTER-OLD');
    }
}
