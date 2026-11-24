<?php

namespace Tests\Feature;

use App\Models\CashReceipt;
use App\Models\Customer;
use App\Models\User;
use App\Models\UserPermission;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashReceiptAndCustomerBarcodeTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $staffUser;
    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        // 1. Super Admin
        $this->superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@gmail.com'],
            ['name' => 'Super Administrator', 'password' => bcrypt('waqar$1234'), 'role' => 'superadmin', 'is_active' => true]
        );
        $this->superAdmin->role = 'superadmin';
        $this->superAdmin->is_active = true;
        $this->superAdmin->save();

        // 2. Staff User
        $this->staffUser = User::create([
            'name' => 'Field Salesman',
            'phone1' => '03007654321',
            'password' => bcrypt('password123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        // 3. Sample Customer
        $this->customer = Customer::create([
            'name' => 'Al-Madina Fabrics',
            'code' => 'B078',
            'owner_name' => 'Haji Muhammad',
            'phone' => '03211112233',
            'city' => 'Faisalabad',
            'address' => 'Clock Tower Bazaar',
        ]);
    }

    /**
     * 1. Customer Barcode Generator View & Print Tests
     */
    public function test_customer_barcode_generator_view_and_print(): void
    {
        $this->actingAs($this->superAdmin);

        // View Customer Barcode Studio
        $response = $this->get(route('barcode.customer'));
        $response->assertStatus(200);
        $response->assertSee('Customer Barcode Generator');
        $response->assertSee('Al-Madina Fabrics');
        $response->assertSee('B078');
        $response->assertSee('barcode_code');
        $response->assertSee('show_row1');
        $response->assertSee('show_row2');
        $response->assertSee('show_row3');

        // Print Customer 32x22mm Thermal Barcode
        $printResponse = $this->post(route('barcode.customer.print'), [
            'customer_id' => $this->customer->id,
            'quantity' => 3,
        ]);

        $printResponse->assertStatus(200);
        $printResponse->assertSee('Al-Madina Fabrics');
        $printResponse->assertSee('B078');
        $printResponse->assertSee('data-code="B078"', false);
        $printResponse->assertSee('32mm 22mm', false);
    }

    public function test_customer_barcode_print_defaults_to_barcode_only_with_editable_code(): void
    {
        $this->actingAs($this->superAdmin);

        // A. Default Print (Rows 1, 2, 3 unchecked / omitted)
        $defaultPrint = $this->post(route('barcode.customer.print'), [
            'customer_id' => $this->customer->id,
            'quantity' => 2,
        ]);

        $defaultPrint->assertStatus(200);
        $defaultPrint->assertSee('sticker-barcode-only');
        $defaultPrint->assertDontSee('<div class="row-brand">', false);
        $defaultPrint->assertDontSee('<div class="row-customer-name">', false);
        $defaultPrint->assertDontSee('<div class="row-customer-details">', false);
        $defaultPrint->assertSee('row-code');
        $defaultPrint->assertSee('data-code="B078"', false);

        // B. Custom Edited 4-Digit Code (e.g. '9988')
        $editedCodePrint = $this->post(route('barcode.customer.print'), [
            'customer_id' => $this->customer->id,
            'quantity' => 1,
            'barcode_code' => '9988',
        ]);

        $editedCodePrint->assertStatus(200);
        $editedCodePrint->assertSee('data-code="9988"', false);
        $editedCodePrint->assertSee('9988');

        // C. Explicitly Enabled Rows (show_row1, show_row2, show_row3)
        $enabledRowsPrint = $this->post(route('barcode.customer.print'), [
            'customer_id' => $this->customer->id,
            'quantity' => 1,
            'show_row1' => '1',
            'show_row2' => '1',
            'show_row3' => '1',
        ]);

        $enabledRowsPrint->assertStatus(200);
        $enabledRowsPrint->assertDontSee('thermal-sticker-page sticker-barcode-only', false);
        $enabledRowsPrint->assertSee('row-brand');
        $enabledRowsPrint->assertSee('row-customer-name');
        $enabledRowsPrint->assertSee('row-customer-details');
    }

    /**
     * 2. CRV Payment Methods: EasyPaisa & JazzCash
     */
    public function test_crv_supports_easypaisa_and_jazzcash_payment_methods(): void
    {
        $this->actingAs($this->superAdmin);

        // Store with EasyPaisa
        $responseEasy = $this->post(route('receipts.store'), [
            'customer_id' => $this->customer->id,
            'voucher_no' => 'CRV-EP-001',
            'payment_date' => Carbon::today()->toDateString(),
            'amount' => 15000.00,
            'payment_method' => 'easypaisa',
            'notes' => 'Received via EasyPaisa Merchant Till',
        ]);

        $responseEasy->assertRedirect(route('receipts.index'));
        $this->assertDatabaseHas('cash_receipts', [
            'voucher_no' => 'CRV-EP-001',
            'payment_method' => 'easypaisa',
            'amount' => 15000.00,
        ]);

        // Store with JazzCash
        $responseJazz = $this->post(route('receipts.store'), [
            'customer_id' => $this->customer->id,
            'voucher_no' => 'CRV-JC-002',
            'payment_date' => Carbon::today()->toDateString(),
            'amount' => 25000.00,
            'payment_method' => 'jazzcash',
            'notes' => 'Received via JazzCash Account',
        ]);

        $responseJazz->assertRedirect(route('receipts.index'));
        $this->assertDatabaseHas('cash_receipts', [
            'voucher_no' => 'CRV-JC-002',
            'payment_method' => 'jazzcash',
            'amount' => 25000.00,
        ]);

        // Verify index displays badges for EasyPaisa and JazzCash
        $indexResponse = $this->get(route('receipts.index'));
        $indexResponse->assertSee('EasyPaisa');
        $indexResponse->assertSee('JazzCash');
    }

    /**
     * 3. CRV Single-Day Default Filtering (Today by default)
     */
    public function test_crv_defaults_to_today_filtering(): void
    {
        $this->actingAs($this->superAdmin);

        // Create a receipt for Today
        $todayReceipt = CashReceipt::create([
            'voucher_no' => 'CRV-TODAY-01',
            'customer_id' => $this->customer->id,
            'user_id' => $this->superAdmin->id,
            'payment_date' => Carbon::today()->toDateString(),
            'amount' => 5000.00,
            'payment_method' => 'cash',
        ]);

        // Create a receipt from 5 days ago
        $oldReceipt = CashReceipt::create([
            'voucher_no' => 'CRV-OLD-05',
            'customer_id' => $this->customer->id,
            'user_id' => $this->superAdmin->id,
            'payment_date' => Carbon::today()->subDays(5)->toDateString(),
            'amount' => 12000.00,
            'payment_method' => 'cash',
        ]);

        // 1. Default visit without query params: shows all records so yesterday entries are not hidden, with Today metrics highlighted
        $response = $this->get(route('receipts.index'));
        $response->assertStatus(200);
        $response->assertSee('CRV-TODAY-01');
        $response->assertSee('CRV-OLD-05');
        $response->assertSee("Rs. 5,000.00"); // Today's collected metric card
        $response->assertSee("Rs. 17,000.00"); // All-time collection card

        // 2. Quick Filter: Today only
        $responseToday = $this->get(route('receipts.index', ['quick_date' => 'today']));
        $responseToday->assertStatus(200);
        $responseToday->assertSee('CRV-TODAY-01');
        $responseToday->assertDontSee('CRV-OLD-05');

        // 3. Filter by older date specifically
        $responseOld = $this->get(route('receipts.index', [
            'from_date' => Carbon::today()->subDays(6)->toDateString(),
            'to_date' => Carbon::today()->subDays(4)->toDateString(),
        ]));
        $responseOld->assertStatus(200);
        $responseOld->assertDontSee('CRV-TODAY-01');
        $responseOld->assertSee('CRV-OLD-05');
        $responseOld->assertSee("Rs. 12,000.00");
    }

    /**
     * 4. Hide "Total Invoiced" Card for Non-Superadmin Users in CRV Form
     */
    public function test_total_invoiced_visibility_guard_in_crv_form(): void
    {
        // Give staffUser receipts permissions
        UserPermission::create([
            'user_id' => $this->staffUser->id,
            'module' => 'receipts',
            'can_create' => true,
            'can_read' => true,
        ]);

        // Super Admin sees "Total Invoiced"
        $this->actingAs($this->superAdmin);
        $superResponse = $this->get(route('receipts.create'));
        $superResponse->assertStatus(200);
        $superResponse->assertSee('Total Invoiced');
        $superResponse->assertSee('Previously Received');
        $superResponse->assertSee('Current Outstanding Due');

        // Staff User does NOT see "Total Invoiced"
        $this->actingAs($this->staffUser);
        $staffResponse = $this->get(route('receipts.create'));
        $staffResponse->assertStatus(200);
        $staffResponse->assertDontSee('Total Invoiced');
        $staffResponse->assertSee('Previously Received');
        $staffResponse->assertSee('Current Outstanding Due');
    }

    /**
     * 5. CRV 52mm Thermal Receipt Slip
     */
    public function test_crv_52mm_thermal_receipt_slip(): void
    {
        $this->actingAs($this->superAdmin);

        $receipt = CashReceipt::create([
            'voucher_no' => 'CRV-52MM-999',
            'customer_id' => $this->customer->id,
            'user_id' => $this->superAdmin->id,
            'payment_date' => Carbon::today()->toDateString(),
            'amount' => 7500.00,
            'payment_method' => 'easypaisa',
            'notes' => '52mm Thermal Roll Test Slip',
        ]);

        $response = $this->get(route('receipts.print', $receipt));
        $response->assertStatus(200);
        $response->assertSee('52mm auto', false);
        $response->assertSee('CRV-52MM-999');
        $response->assertSee('AL-MADINA FABRICS');
        $response->assertSee('CASH RECEIPT');
        $response->assertSee('CUSTOMER DETAILS');
        $response->assertSee('PREVIOUS:');
        $response->assertSee('RECEIVED:');
        $response->assertSee('BALANCE:');
        $response->assertSee('crv-fin-table');
        $response->assertSee('crv-row-balance');
        $response->assertSee('THANK YOU');
        $response->assertDontSee('E-mail:');
        $response->assertDontSee('EXPORT QUALITY');
        $response->assertDontSee('Complete Range of Feminine Inner Wear');
        $response->assertDontSee($this->customer->phone);
    }

    /**
     * 6. CRV creation buttons and customer dropdown format without pending due
     */
    public function test_crv_creation_buttons_and_customer_dropdown(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->get(route('receipts.create'));
        $response->assertStatus(200);
        $response->assertSee('Save &amp; Exit', false);
        $response->assertSee('Save &amp; Print', false);
        $response->assertDontSee('[Pending Due:');

        // Test Save & Exit redirects to index
        $postExit = $this->post(route('receipts.store'), [
            'customer_id' => $this->customer->id,
            'voucher_no' => 'CRV-BTN-001',
            'payment_date' => Carbon::today()->toDateString(),
            'amount' => 500.00,
            'payment_method' => 'cash',
            'action' => 'save_and_exit',
        ]);
        $postExit->assertRedirect(route('receipts.index'));

        // Test Save & Print redirects to receipts.print
        $postPrint = $this->post(route('receipts.store'), [
            'customer_id' => $this->customer->id,
            'voucher_no' => 'CRV-BTN-002',
            'payment_date' => Carbon::today()->toDateString(),
            'amount' => 1000.00,
            'payment_method' => 'cash',
            'action' => 'save_and_print',
        ]);
        $createdReceipt = CashReceipt::where('voucher_no', 'CRV-BTN-002')->first();
        $this->assertNotNull($createdReceipt);
        $postPrint->assertRedirect(route('receipts.print', $createdReceipt));
    }
}
