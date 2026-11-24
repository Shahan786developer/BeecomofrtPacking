<?php

namespace Tests\Feature;

use App\Models\BarcodeConfiguration;
use App\Models\BarcodeDescription;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Dozen;
use App\Models\PricingRule;
use App\Models\Product;
use App\Models\ReturnRecord;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\SaleOrder;
use App\Models\Sku;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BeeComfortTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $admin = \App\Models\User::where('email', 'superadmin@gmail.com')->first();
        if ($admin) {
            $this->actingAs($admin);
        }
    }

    /**
     * Test Selling Price Calculation formula:
     * Selling Price = CEILING((Actual Price * (1 + Percentage / 100)) / 10) * 10
     * Examples: 900->900, 901->910, 902->910, 905->910, 907->910, 915->920, 989->990
     */
    public function test_selling_price_calculation_formula(): void
    {
        // 0% markup test
        $this->assertEquals(900.0, PricingRule::calculateFromValues(900.0, 0));
        $this->assertEquals(910.0, PricingRule::calculateFromValues(901.0, 0));
        $this->assertEquals(910.0, PricingRule::calculateFromValues(902.0, 0));
        $this->assertEquals(910.0, PricingRule::calculateFromValues(905.0, 0));
        $this->assertEquals(910.0, PricingRule::calculateFromValues(907.0, 0));
        $this->assertEquals(920.0, PricingRule::calculateFromValues(915.0, 0));
        $this->assertEquals(990.0, PricingRule::calculateFromValues(989.0, 0));

        // Multiples of 10 remain unchanged
        $this->assertEquals(1000.0, PricingRule::calculateFromValues(1000.0, 0));

        // With 35% markup on 650: 650 * 1.35 = 877.5 -> Ceil(87.75)*10 = 880
        $this->assertEquals(880.0, PricingRule::calculateFromValues(650.0, 35));
    }

    /**
     * Test dynamic unified Product Title:
     * Category, Dozens, and Product Code are combined dynamically throughout the application.
     * Example: Comfort Fit (12 pieces) AA-01
     */
    public function test_dynamic_product_title_accessor(): void
    {
        $category = Category::where('name', 'Comfort Fit')->first();
        $dozen = Dozen::where('quantity', 12)->first();
        $sku = Sku::allocate();
        $rule = PricingRule::where('percentage', 35.0)->first();

        $product = Product::create([
            'bill_no' => 'BILL-TEST-1',
            'category_id' => $category->id,
            'dozen_id' => $dozen->id,
            'product_code' => 'AA-01',
            'sku_id' => $sku->id,
            'sku_code' => $sku->sku_code,
            'actual_price' => 650.0,
            'pricing_rule_id' => $rule->id,
            'selling_price' => 880.0,
            'stock_quantity' => 50,
        ]);

        $this->assertEquals('Comfort Fit (12 pieces) AA-01', $product->title);
    }

    /**
     * Test automatic 7-digit SKU generation and uniqueness
     */
    public function test_automatic_seven_digit_sku_generation(): void
    {
        $sku1 = Sku::allocate();
        $sku2 = Sku::allocate();

        $this->assertEquals(7, strlen($sku1->sku_code));
        $this->assertEquals(7, strlen($sku2->sku_code));
        $this->assertNotEquals($sku1->sku_code, $sku2->sku_code);
        $this->assertTrue(is_numeric($sku1->sku_code));
    }

    /**
     * Test Product Registration Form submission via controller
     */
    public function test_product_registration(): void
    {
        $category = Category::first();
        $dozen = Dozen::where('quantity', 12)->first();
        $rule = PricingRule::first();

        $response = $this->post(route('products.store'), [
            'bill_no' => 'BILL-NEW-99',
            'parent_category' => 'Bee Comfort',
            'category_id' => $category->id,
            'dozen_id' => $dozen->id,
            'product_code' => 'bb-99', // Lowercase should be saved as uppercase BB-99
            'actual_price' => 500,
            'pricing_rule_id' => $rule->id,
            'quantity' => 60,
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::where('product_code', 'BB-99')->first();
        $this->assertNotNull($product);
        $this->assertEquals('Bee Comfort', $product->parent_category);
        $this->assertEquals(7, strlen($product->sku_code));
        $this->assertEquals(60, $product->stock_quantity);

        // Check stock movement
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'initial',
            'quantity_change' => 60,
            'new_stock' => 60,
        ]);
    }

    /**
     * Test Sales Invoice:
     * - Saves invoice and invoice details
     * - Deducts sold quantity from product stock
     * - Maintains negative stock accurately if oversold
     * - Records zero_stock_date
     * - Saves stock movement history
     */
    public function test_sales_invoice_creation_and_stock_deduction(): void
    {
        $product = Product::where('stock_quantity', '>', 5)->first();
        $initialStock = $product->stock_quantity;
        $customer = Customer::first();

        $soldQty = 3;

        $response = $this->post(route('sales.store'), [
            'customer_id' => $customer->id,
            'bill_type' => 'bee_comfort',
            'invoice_no' => 'BC-INV-TEST-0001',
            'invoice_date' => date('Y-m-d'),
            'discount' => 10,
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => $soldQty,
                ],
            ],
        ]);

        $sale = Sale::where('invoice_no', 'BC-INV-TEST-0001')->first();
        $this->assertNotNull($sale);
        $this->assertEquals('bee_comfort', $sale->bill_type);
        $response->assertRedirect(route('sales.index', ['bill_type' => 'bee_comfort']));

        // Verify stock deduction
        $product->refresh();
        $this->assertEquals($initialStock - $soldQty, $product->stock_quantity);

        // Verify stock movement
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'sale',
            'quantity_change' => -$soldQty,
            'new_stock' => $initialStock - $soldQty,
        ]);

        // Test overselling into negative stock
        $excessSold = $product->stock_quantity + 5; // Will make stock -5
        $this->post(route('sales.store'), [
            'customer_id' => $customer->id,
            'bill_type' => 'bee_comfort',
            'invoice_no' => 'BC-INV-TEST-OVERSOLD',
            'invoice_date' => date('Y-m-d'),
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => $excessSold,
                ],
            ],
        ]);

        $product->refresh();
        $this->assertEquals(-5, $product->stock_quantity);
        $this->assertNotNull($product->zero_stock_date);
    }

    /**
     * Test Bill Return:
     * - Linked to original invoice
     * - Prevents returning more than sold
     * - Restores stock correctly
     * - Logs stock movement
     */
    public function test_bill_return_and_stock_restoration(): void
    {
        $product = Product::first();
        $customer = Customer::first();

        // 1. Create a sale of 10 units
        $sale = Sale::create([
            'invoice_no' => 'BC-INV-TEST-FOR-RET',
            'bill_type' => 'bee_comfort',
            'customer_id' => $customer->id,
            'invoice_date' => date('Y-m-d'),
            'subtotal' => $product->selling_price * 10,
            'total_amount' => $product->selling_price * 10,
        ]);

        $saleDetail = SaleDetail::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'product_title' => $product->title,
            'sku_code' => $product->sku_code,
            'unit_price' => $product->selling_price,
            'quantity' => 10,
            'returned_quantity' => 0,
            'total_amount' => $product->selling_price * 10,
        ]);

        $stockBeforeReturn = $product->fresh()->stock_quantity;

        // 2. Try returning 15 units (exceeds 10 eligible) -> should fail
        $responseFail = $this->post(route('returns.store'), [
            'return_type' => 'bee_comfort',
            'sale_id' => $sale->id,
            'return_no' => 'BC-RET-TEST-FAIL',
            'return_date' => date('Y-m-d'),
            'items' => [
                [
                    'sale_detail_id' => $saleDetail->id,
                    'quantity' => 15,
                ],
            ],
        ]);
        $responseFail->assertSessionHasErrors('items');

        // 3. Return 4 units (valid)
        $responseSuccess = $this->post(route('returns.store'), [
            'return_type' => 'bee_comfort',
            'sale_id' => $sale->id,
            'return_no' => 'BC-RET-TEST-SUCCESS',
            'return_date' => date('Y-m-d'),
            'reason' => 'Defective packaging',
            'items' => [
                [
                    'sale_detail_id' => $saleDetail->id,
                    'quantity' => 4,
                ],
            ],
        ]);

        $return = ReturnRecord::where('return_no', 'BC-RET-TEST-SUCCESS')->first();
        $this->assertNotNull($return);
        $this->assertEquals('bee_comfort', $return->return_type);
        $responseSuccess->assertRedirect(route('returns.index', ['return_type' => 'bee_comfort']));

        // Check stock restored
        $product->refresh();
        $this->assertEquals($stockBeforeReturn + 4, $product->stock_quantity);

        // Check sale detail returned_quantity updated
        $saleDetail->refresh();
        $this->assertEquals(4, $saleDetail->returned_quantity);
        $this->assertEquals(6, $saleDetail->eligible_return_quantity);

        // 4. Test Direct Return Intake (No Original Invoice Required)
        $stockBeforeDirect = $product->fresh()->stock_quantity;
        $directResponse = $this->post(route('returns.store'), [
            'customer_id' => $customer->id,
            'return_no' => 'RET-DIRECT-TEST-01',
            'return_date' => date('Y-m-d'),
            'reason' => 'Direct return from customer',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 3,
                    'unit_price' => $product->selling_price,
                ],
            ],
        ]);
        $directResponse->assertRedirect(route('returns.index'));
        $directReturn = ReturnRecord::where('return_no', 'RET-DIRECT-TEST-01')->first();
        $this->assertNotNull($directReturn);
        $this->assertNull($directReturn->sale_id);
        $this->assertEquals($customer->id, $directReturn->customer_id);
        $this->assertEquals($stockBeforeDirect + 3, $product->fresh()->stock_quantity);

        // 5. Test Direct Return Create View UI elements
        $createPage = $this->get(route('returns.create'));
        $createPage->assertStatus(200);
        $createPage->assertSee('Customer Account');
        $createPage->assertSee('Search &amp; Select Product to Return', false);
        $createPage->assertSee('Scan Returned SKU Barcode');
        $createPage->assertSee('Fast Return Billing');

        // 6. Test Direct Return Show View (no sale_id null pointer error)
        $showPage = $this->get(route('returns.show', $directReturn));
        $showPage->assertStatus(200);
        $showPage->assertSee('Direct Customer Return');
        $showPage->assertDontSee('View Original Invoice');

        // 7. Test Direct Return Edit View (no sale_id null pointer error)
        $editPage = $this->get(route('returns.edit', $directReturn));
        $editPage->assertStatus(200);
        $editPage->assertSee('Edit Customer Bill Return');
        $editPage->assertSee('Update Return Bill');

        // 8. Test Direct Return in Index List
        $indexPage = $this->get(route('returns.index'));
        $indexPage->assertStatus(200);
        $indexPage->assertSee($directReturn->return_no);
        $indexPage->assertSee('Direct Return');
    }

    /**
     * Test one-month zero/negative stock notification condition
     */
    public function test_one_month_zero_negative_stock_notification(): void
    {
        $depletedProduct = Product::where('stock_quantity', '<=', 0)
            ->whereNotNull('zero_stock_date')
            ->first();

        $this->assertNotNull($depletedProduct);
        $this->assertTrue($depletedProduct->isDepletedForOneMonth());
        $this->assertGreaterThanOrEqual(30, $depletedProduct->depleted_days);

        // Test dashboard loads and contains notification
        $response = $this->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Critical Attention: One-Month Depleted Stock Alert');
        $response->assertSee($depletedProduct->sku_code);
    }

    /**
     * Test Thermal Barcode Generation and Auto-Fetched Second-Line
     */
    public function test_barcode_configuration_and_print(): void
    {
        $product = Product::with('category')->first();
        $config = BarcodeConfiguration::getActive();

        $response = $this->post(route('barcode.print'), [
            'product_id' => $product->id,
            'quantity' => 5,
        ]);

        $response->assertStatus(200);
        $response->assertSee('BEE COMFORT');
        $response->assertSee($product->category->name);
        $response->assertSee($product->product_code);
        $response->assertSee($product->sku_code);
    }

    /**
     * Test Customer creation with Owner Name and 4 Phone numbers
     */
    public function test_customer_creation_with_owner_and_four_phones(): void
    {
        $response = $this->post(route('customers.store'), [
            'name' => 'Royal Garments International',
            'owner_name' => 'Haji Muhammad Iqbal',
            'phone' => '03001234567',
            'phone_2' => '03217654321',
            'phone_3' => '03459876543',
            'phone_4' => '03123456789',
            'city' => 'Faisalabad',
            'address' => 'Clock Tower Market Shop 44',
        ]);

        $response->assertRedirect(route('customers.index'));

        $customer = Customer::where('name', 'Royal Garments International')->first();
        $this->assertNotNull($customer);
        $this->assertEquals('Haji Muhammad Iqbal', $customer->owner_name);
        $this->assertEquals('03001234567', $customer->phone);
        $this->assertEquals('03217654321', $customer->phone_2);
        $this->assertEquals('03459876543', $customer->phone_3);
        $this->assertEquals('03123456789', $customer->phone_4);
    }

    /**
     * Test A4 Printable Invoice View
     */
    public function test_a4_printable_invoice_layout(): void
    {
        $sale = Sale::first();
        $response = $this->get(route('sales.print', $sale));

        $response->assertStatus(200);
        $response->assertSee('Bee Comfort');
        $response->assertSee($sale->invoice_no);
        $response->assertSee($sale->customer->name);
        $response->assertSee('Print Invoice (A4)');
    }

    /**
     * Test Customer Ledger History and Account Metrics
     */
    public function test_customer_ledger_history_and_metrics(): void
    {
        $customer = Customer::first();
        $response = $this->get(route('customers.ledger', $customer));

        $response->assertStatus(200);
        $response->assertSee($customer->name);
        $response->assertSee('Total Invoices');
        $response->assertSee('Total Purchased');
        $response->assertSee('Total Returns');
        $response->assertSee('Customer Transaction History');
    }

    /**
     * Test Authentication Protection: unauthenticated visitor cannot access system
     */
    public function test_unauthenticated_user_redirects_to_login(): void
    {
        auth()->logout();

        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');

        $response2 = $this->get('/products');
        $response2->assertRedirect('/login');
    }

    /**
     * Test Super Admin Login with exact provided credentials
     */
    public function test_super_admin_authentication_and_credentials(): void
    {
        auth()->logout();

        // Failed attempt with wrong password
        $failResponse = $this->post(route('login.post'), [
            'email' => 'superadmin@gmail.com',
            'password' => 'wrongpass',
        ]);
        $failResponse->assertSessionHasErrors('email');
        $this->assertFalse(auth()->check());

        // Successful login with superadmin@gmail.com / waqar$1234
        $successResponse = $this->post(route('login.post'), [
            'email' => 'superadmin@gmail.com',
            'password' => 'waqar$1234',
        ]);
        $successResponse->assertRedirect('/dashboard');
        $this->assertTrue(auth()->check());
        $this->assertEquals('superadmin@gmail.com', auth()->user()->email);

        // Logout
        $logoutResponse = $this->post(route('logout'));
        $logoutResponse->assertRedirect('/login');
        $this->assertFalse(auth()->check());
    }

    /**
     * Test Dozen Unit Management and Default Pre-selection
     */
    public function test_dozens_unit_management_and_default(): void
    {
        // Add new dozen unit
        $response = $this->post(route('dozens.store'), [
            'label' => '18 pieces',
            'quantity' => 18,
            'is_default' => 1,
        ]);
        $response->assertRedirect(route('dozens.index'));

        $dozen = Dozen::where('label', '18 pieces')->first();
        $this->assertNotNull($dozen);
        $this->assertTrue($dozen->is_default);

        // Verify product create page pre-selects this default
        $createPage = $this->get(route('products.create'));
        $createPage->assertStatus(200);
        $createPage->assertSee('18 pieces');
    }

    /**
     * Test Cash Receipt Voucher (CRV) Flow and Real-time Balance Calculation:
     * User scenario: Customer has 2800 bill, pays 1000 via CRV, remaining balance is 1800.
     */
    public function test_cash_receipt_voucher_crv_and_customer_balance_calculation(): void
    {
        $customer = Customer::create([
            'name' => 'Al-Karam Garments',
            'owner_name' => 'Sheikh Waqas',
            'phone' => '03001234567',
            'city' => 'Lahore',
        ]);

        $product = Product::first();

        // 1. Create Sale Invoice of Rs. 2,800.00
        $sale = Sale::create([
            'bill_type' => 'bee_comfort',
            'invoice_no' => 'INV-TEST-2800',
            'customer_id' => $customer->id,
            'invoice_date' => Carbon::today(),
            'subtotal' => 2800.00,
            'discount_amount' => 0.00,
            'total_amount' => 2800.00,
        ]);

        SaleDetail::create([
            'sale_id' => $sale->id,
            'product_id' => $product->id,
            'product_title' => $product->title,
            'sku_code' => $product->sku_code,
            'quantity' => 1,
            'unit_price' => 2800.00,
            'total_amount' => 2800.00,
        ]);

        // Customer has Rs. 2800.00 pending
        $customer->refresh();
        $this->assertEquals(2800.00, $customer->total_invoiced);
        $this->assertEquals(0.00, $customer->total_paid);
        $this->assertEquals(2800.00, $customer->balance_due);

        // 2. Customer pays Rs. 1,000.00 via Cash Receipt Voucher (CRV)
        $voucherNo = \App\Models\CashReceipt::generateNextVoucherNo();
        $this->assertStringStartsWith('CRV-', $voucherNo);

        $response = $this->post(route('receipts.store'), [
            'voucher_no' => $voucherNo,
            'customer_id' => $customer->id,
            'amount' => 1000.00,
            'payment_date' => Carbon::today()->format('Y-m-d'),
            'payment_method' => 'cash',
            'notes' => 'Advance partial bill payment',
        ]);

        $response->assertRedirect();

        // 3. Verify Customer balance is now exactly Rs. 1,800.00
        $customer->refresh();
        $this->assertEquals(2800.00, $customer->total_invoiced);
        $this->assertEquals(1000.00, $customer->total_paid);
        $this->assertEquals(1800.00, $customer->balance_due);

        // 4. Verify Customer Ledger includes the CRV entry and correct Running Balance
        $ledgerResponse = $this->get(route('customers.ledger', $customer));
        $ledgerResponse->assertStatus(200);
        $ledgerResponse->assertSee($voucherNo);
        $ledgerResponse->assertSee('1,800.00');
    }

    /**
     * Test Company Profile Settings update and dynamic Sale Invoice print branding
     */
    public function test_company_profile_settings_and_dynamic_invoice_print(): void
    {
        $updateResponse = $this->post(route('settings.company.update'), [
            'company_name' => 'Bee Comfort Premium Garments',
            'tagline' => 'Wholesale Packaging Solutions',
            'warehouse_address' => 'Plot #45, Industrial Estate, Faisalabad',
            'phone_primary' => '+92 321 7654321',
            'email' => 'sales@beecomfort.com',
            'invoice_terms' => 'Custom Terms: Goods once sold cannot be returned without original barcode tag.',
        ]);

        $updateResponse->assertRedirect(route('settings.company'));

        $company = \App\Models\CompanyProfile::getActive();
        $this->assertEquals('Bee Comfort Premium Garments', $company->company_name);
        $this->assertEquals('+92 321 7654321', $company->phone_primary);

        // Verify print view for sale uses updated company profile terms and does not display phone/email
        $sale = Sale::first();
        if ($sale) {
            $printResponse = $this->get(route('sales.print', $sale));
            $printResponse->assertStatus(200);
            $printResponse->assertSee('Bee Comfort Premium Garments');
            $printResponse->assertDontSee('+92 321 7654321');
            $printResponse->assertDontSee('sales@beecomfort.com');
        }
    }

    /**
     * Test Printable Customer Statement View
     */
    public function test_customer_printable_statement(): void
    {
        $customer = Customer::first();
        $response = $this->get(route('customers.print-statement', $customer));
        $response->assertStatus(200);
        $response->assertSee('STATEMENT');
        $response->assertSee($customer->name);
    }

    /**
     * Test Locked Sale Return flow when initiated from Sale Invoice
     */
    public function test_locked_sale_return_flow(): void
    {
        $sale = Sale::first();
        if ($sale) {
            $response = $this->get(route('returns.create', [
                'sale_id' => $sale->id,
                'return_type' => $sale->bill_type ?? 'bee_comfort',
            ]));

            $response->assertStatus(200);
            $response->assertSee($sale->invoice_no);
            $response->assertSee($sale->customer->name);
            $response->assertSee('Locked to Original Invoice');
        }
    }

    /**
     * Test Separate China & Bee Comfort Bill creation pages and strict catalog product isolation
     */
    public function test_separate_china_and_bee_comfort_bill_pages_and_strict_product_filtering(): void
    {
        $category = Category::first();
        $dozen = Dozen::first();
        $pricingRule = PricingRule::first();
        $skuChina = Sku::allocate();
        $skuBee = Sku::allocate();

        // Create China Product
        $chinaProduct = Product::create([
            'bill_no' => 'BILL-CH-01',
            'parent_category' => 'China',
            'category_id' => $category->id,
            'dozen_id' => $dozen->id,
            'pricing_rule_id' => $pricingRule->id,
            'product_code' => 'CH-999',
            'sku_id' => $skuChina->id,
            'sku_code' => $skuChina->sku_code,
            'actual_price' => 500,
            'selling_price' => 600,
            'stock_quantity' => 100,
        ]);

        // Create Bee Comfort Product
        $beeProduct = Product::create([
            'bill_no' => 'BILL-BC-01',
            'parent_category' => 'Bee Comfort',
            'category_id' => $category->id,
            'dozen_id' => $dozen->id,
            'pricing_rule_id' => $pricingRule->id,
            'product_code' => 'BC-999',
            'sku_id' => $skuBee->id,
            'sku_code' => $skuBee->sku_code,
            'actual_price' => 700,
            'selling_price' => 850,
            'stock_quantity' => 100,
        ]);

        $customer = Customer::first();

        // 1. Visit China Bill Create Page
        $chinaPage = $this->get(route('sales.create', ['bill_type' => 'china']));
        $chinaPage->assertStatus(200);
        $chinaPage->assertSee('New China Sales Invoice');
        $chinaPage->assertSee('China Catalog Locked');
        $chinaPage->assertSee($chinaProduct->clean_title);
        $chinaPage->assertSee($chinaProduct->sku_code);
        $chinaPage->assertDontSee($beeProduct->sku_code);

        // 2. Visit Bee Comfort Bill Create Page
        $beePage = $this->get(route('sales.create', ['bill_type' => 'bee_comfort']));
        $beePage->assertStatus(200);
        $beePage->assertSee('New Bee Comfort Sales Invoice');
        $beePage->assertSee('Bee Comfort Catalog Locked');
        $beePage->assertSee($beeProduct->clean_title);
        $beePage->assertSee($beeProduct->sku_code);
        $beePage->assertDontSee($chinaProduct->sku_code);

        // 3. API Barcode scan mismatch check
        $apiMismatch = $this->getJson("/api/products/by-sku/{$chinaProduct->sku_code}?bill_type=bee_comfort");
        $apiMismatch->assertStatus(200);
        $apiMismatch->assertJson(['found' => true, 'mismatch' => true]);

        // 4. Server-side validation prevents cross-category injection
        $invalidPost = $this->post(route('sales.store'), [
            'bill_type' => 'bee_comfort',
            'invoice_no' => 'BC-INV-TEST-CROSS',
            'customer_id' => $customer->id,
            'invoice_date' => Carbon::today()->format('Y-m-d'),
            'items' => [
                ['product_id' => $chinaProduct->id, 'quantity' => 1]
            ]
        ]);
        $invalidPost->assertSessionHasErrors('items');
    }

    /**
     * Test Separate China and Bee Comfort Returns Locking
     */
    public function test_separate_china_and_bee_comfort_returns_locking(): void
    {
        // Visit China Return Create Page
        $chinaReturnPage = $this->get(route('returns.create', ['return_type' => 'china']));
        $chinaReturnPage->assertStatus(200);
        $chinaReturnPage->assertSee('Process China Bill Return');

        // Visit Bee Comfort Return Create Page
        $bcReturnPage = $this->get(route('returns.create', ['return_type' => 'bee_comfort']));
        $bcReturnPage->assertStatus(200);
        $bcReturnPage->assertSee('Process Bee Comfort Bill Return');
    }

    /**
     * Test Dashboard Gross Profit (Actual Price vs Selling Price) and China vs Bee Comfort Comparison
     */
    public function test_dashboard_gross_profit_and_china_vs_bee_comfort_comparison(): void
    {
        $dashboard = $this->get(route('dashboard'));
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Gross Profit');
        $dashboard->assertSee('Bee Comfort vs China');
        $dashboard->assertSee('Performance');
        $dashboard->assertSee('categoryComparisonChart');
    }

    /**
     * Test Dashboard loads cleanly when a direct return without a linked sale exists
     */
    public function test_dashboard_with_direct_returns_without_sale_link(): void
    {
        $customer = Customer::first();
        $this->assertNotNull($customer);

        // Create a direct return record with sale_id = null
        $directReturn = \App\Models\ReturnRecord::create([
            'return_no' => 'RET-DIRECT-001',
            'return_type' => 'bee_comfort',
            'sale_id' => null,
            'customer_id' => $customer->id,
            'return_date' => Carbon::today(),
            'total_amount' => 1500.00,
            'reason' => 'Direct customer return intake',
        ]);

        $response = $this->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('RET-DIRECT-001');
        $response->assertSee('Direct Return');
    }

    /**
     * Test SIN Sequential Invoice Numbering for Bee Comfort (BC-SIN-XX) and China (CH-SIN-XX)
     */
    public function test_sin_invoice_numbering_series(): void
    {
        // Fresh sequence begins at 01
        $bcNext1 = Sale::generateNextInvoiceNo('bee_comfort');
        $this->assertMatchesRegularExpression('/^BC-SIN-\d{2,}$/', $bcNext1);

        $chNext1 = Sale::generateNextInvoiceNo('china');
        $this->assertMatchesRegularExpression('/^CH-SIN-\d{2,}$/', $chNext1);

        // Create sale with BC-SIN-01
        $customer = Customer::first();
        Sale::create([
            'invoice_no' => 'BC-SIN-01',
            'bill_type' => 'bee_comfort',
            'customer_id' => $customer->id,
            'invoice_date' => Carbon::today(),
            'subtotal' => 500,
            'total_amount' => 500,
        ]);

        $bcNext2 = Sale::generateNextInvoiceNo('bee_comfort');
        $this->assertEquals('BC-SIN-02', $bcNext2);

        // China should remain independent
        Sale::create([
            'invoice_no' => 'CH-SIN-01',
            'bill_type' => 'china',
            'customer_id' => $customer->id,
            'invoice_date' => Carbon::today(),
            'subtotal' => 500,
            'total_amount' => 500,
        ]);

        $chNext2 = Sale::generateNextInvoiceNo('china');
        $this->assertEquals('CH-SIN-02', $chNext2);
    }

    /**
     * Test Product Registration with optional bill_no, editable SKU, and editable selling price
     */
    public function test_product_registration_optional_bill_no_editable_sku_and_editable_selling_price(): void
    {
        $cat = Category::first();
        $dozen = Dozen::first();
        $rule = PricingRule::first();

        // Register product with NO bill_no (optional), CUSTOM sku, and CUSTOM selling_price
        $customSku = '9988771';
        $customSellingPrice = 1250.00;

        $response = $this->post(route('products.store'), [
            'bill_no' => '', // optional / omitted
            'parent_category' => 'Bee Comfort',
            'category_id' => $cat->id,
            'dozen_id' => $dozen->id,
            'product_code' => 'ZZ-99',
            'sku_code' => $customSku,
            'actual_price' => 700.00,
            'pricing_rule_id' => $rule->id,
            'selling_price' => $customSellingPrice, // custom override
            'quantity' => 50,
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::where('sku_code', $customSku)->first();
        $this->assertNotNull($product);
        $this->assertNull($product->bill_no);
        $this->assertEquals($customSku, $product->sku_code);
        $this->assertEquals(1250.00, $product->selling_price);

        // Test editing product allows updating sku and selling_price and leaving bill_no blank
        $updateSku = '9988772';
        $updateResponse = $this->put(route('products.update', $product), [
            'bill_no' => '',
            'parent_category' => 'Bee Comfort',
            'category_id' => $cat->id,
            'dozen_id' => $dozen->id,
            'product_code' => 'ZZ-98',
            'sku_code' => $updateSku,
            'actual_price' => 750.00,
            'pricing_rule_id' => $rule->id,
            'selling_price' => 1400.00,
        ]);

        $updateResponse->assertRedirect(route('products.index'));
        $product->refresh();
        $this->assertEquals($updateSku, $product->sku_code);
        $this->assertEquals(1400.00, $product->selling_price);
        $this->assertEquals('ZZ-98', $product->product_code);
    }

    /**
     * Test A4 Printable Invoice Layout Customizations:
     * - No phone numbers
     * - No billing summary card
     * - No SKU column in item rows
     * - No 'Prepared By'
     * - No commercial bill footer
     * - No printed timestamp at top
     */
    public function test_a4_invoice_print_customizations(): void
    {
        $sale = Sale::with(['customer', 'details'])->first();
        $this->assertNotNull($sale);

        $response = $this->get(route('sales.print', $sale));
        $response->assertStatus(200);

        // Customer phone, Owner and City must not appear
        if ($sale->customer->phone) {
            $response->assertDontSee($sale->customer->phone);
        }
        $response->assertDontSee('Owner:');
        $response->assertDontSee('City:');

        // Billing summary card must not appear
        $response->assertDontSee('Billing Summary');

        // SKU column header must not appear in table
        $response->assertDontSee('<th class="text-center" style="width: 85px;">SKU</th>', false);

        // 'Prepared By' must not appear
        $response->assertDontSee('Prepared By');
        $response->assertDontSee('Billing Staff');

        // Old footer must not appear
        $response->assertDontSee('Commercial Bill • This is an official computer-generated invoice receipt');

        // Printed timestamp must not appear at top
        $response->assertDontSee('Printed:');
    }

    /**
     * Test that "Add Product" and "New Sale" buttons are removed from top navbar
     */
    public function test_top_navbar_quick_action_buttons_removed(): void
    {
        $response = $this->get(route('products.index'));
        $response->assertStatus(200);

        // Header must not have Add Product or New Sale buttons
        $response->assertDontSee('<i class="bi bi-plus-lg me-1"></i> Add Product', false);
        $response->assertDontSee('<i class="bi bi-cart-plus me-1"></i> New Sale', false);

        // Sidebar must have Sale Orders link
        $response->assertSee(route('orders.index'));
        $response->assertSee('Sale Orders');
    }

    /**
     * Test Sale Orders Index view, filter bar, and matrix table with rowspan grouping
     */
    public function test_sale_orders_index_view_and_matrix_display(): void
    {
        $response = $this->get(route('orders.index'));
        $response->assertStatus(200);

        // Title and header
        $response->assertSee('Sale Orders');
        $response->assertSee('Hashmi Brothers');
        $response->assertSee('Book New Order');

        // Filter bar elements
        $response->assertSee('Voucher No');
        $response->assertSee('All Voucher Nos');
        $response->assertSee('All Customers');
        $response->assertSee('Start Date');
        $response->assertSee('End Date');

        // Matrix table size columns
        $response->assertSee('<th class="size-std">32</th>', false);
        $response->assertSee('<th class="size-std">42</th>', false);
        $response->assertSee('<th class="size-plus">44</th>', false);
        $response->assertSee('<th class="size-plus">50</th>', false);

        // Sample seeded orders
        $response->assertSee('#181');
        $response->assertSee('ABID HOSIERY');
        $response->assertSee('B055');
        $response->assertSee('#180');
        $response->assertSee('BREMOD HOUSE OF COSMETICS');
        $response->assertSee('B348');

        // Actions
        $response->assertSee('✏️ Edit');
        $response->assertSee('👁️ View');
        $response->assertSee('🗑️ Delete');
    }

    /**
     * Test Create New Order - Hashmi Brothers booking form
     */
    public function test_sale_orders_create_page(): void
    {
        $response = $this->get(route('orders.create'));
        $response->assertStatus(200);

        $response->assertSee('Create New Order - Hashmi Brothers');
        $response->assertSee('sidebar-collapsed');
        $response->assertSee('Customer');
        $response->assertSee('-- Select Customer --');
        $response->assertSee('Order / Voucher No');
        $response->assertSee('Order Date');
        $response->assertSee('Order Articles');
        $response->assertSee('Article #1');
        $response->assertSee('Select Article');
        $response->assertSee('Article Details (Color, Cup & Sizes)', false);
        $response->assertSee('Sizes (32-42: Standard Rate | 44-50: Plus Size Rate)');
        $response->assertDontSee('new-custom-color-input');
        $response->assertDontSee('add-custom-color-btn');
        $response->assertSee('Grand Total Quantity');
        $response->assertSee('Save & Book Order', false);

        // Verify Cup Options B, C, D, DD
        $response->assertSee('<option value="B"', false);
        $response->assertSee('<option value="C"', false);
        $response->assertSee('<option value="D"', false);
        $response->assertSee('<option value="DD"', false);

        // Verify key requested colors
        $response->assertSee('Sage Green');
        $response->assertSee('Baby Pink');
        $response->assertSee('Royal Blue');
        $response->assertSee('Champagne');
        $response->assertSee('Charcoal Grey');
        $response->assertSee('Nude Beige');

        // Verify backend registered products exist in available articles
        $product = Product::first();
        if ($product && !empty($product->title)) {
            $response->assertSee($product->title);
        }
    }

    /**
     * Test Sale Order store with multi-articles and 10-size matrix calculation
     */
    public function test_sale_order_store_and_matrix_calculation(): void
    {
        $customer = Customer::where('name', 'ABID HOSIERY')->first();
        $this->assertNotNull($customer);

        $payload = [
            'order_no' => '#999',
            'customer_id' => $customer->id,
            'order_date' => '2026-11-08',
            'status' => 'Pending',
            'notes' => 'Test order booking',
            'articles' => [
                [
                    'article_name' => 'COMFORT FIT 32-42',
                    'items' => [
                        [
                            'color' => 'SKIN',
                            'cup' => 'DD',
                            'size_32' => 10,
                            'size_34' => 0,
                            'size_36' => 0,
                            'size_38' => 20,
                            'size_40' => 20,
                            'size_42' => 20,
                            'size_44' => 10,
                            'size_46' => 0,
                            'size_48' => 10,
                            'size_50' => 10,
                            'rate_std' => 500.00,
                            'rate_plus' => 550.00,
                        ],
                        [
                            'color' => 'BLACK',
                            'cup' => 'B',
                            'size_32' => 5,
                            'size_34' => 0,
                            'size_36' => 0,
                            'size_38' => 15,
                            'size_40' => 15,
                            'size_42' => 0,
                            'size_44' => 0,
                            'size_46' => 0,
                            'size_48' => 0,
                            'size_50' => 5,
                            'rate_std' => 500.00,
                            'rate_plus' => 550.00,
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->post(route('orders.store'), $payload);
        $response->assertRedirect(route('orders.index'));
        $response->assertSessionHas('success');

        $order = \App\Models\SaleOrder::where('order_no', '#999')->first();
        $this->assertNotNull($order);
        // Total qty: row1 = 10+20+20+20+10+10+10 = 100; row2 = 5+15+15+5 = 40; sum = 140
        $this->assertEquals(140, $order->total_quantity);
        $this->assertCount(2, $order->items);

        // Verify cup DD was saved
        $itemDD = $order->items()->where('cup', 'DD')->first();
        $this->assertNotNull($itemDD);
        $this->assertEquals('SKIN', $itemDD->color);
    }

    /**
     * Test Sale Order edit, update, print, and destroy
     */
    public function test_sale_order_lifecycle_edit_print_delete(): void
    {
        $order = \App\Models\SaleOrder::where('order_no', '#181')->first();
        $this->assertNotNull($order);

        // Edit view
        $editResponse = $this->get(route('orders.edit', $order));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('Edit Order #181');
        $editResponse->assertSee('sidebar-collapsed');
        $editResponse->assertDontSee('new-custom-color-input');
        $editResponse->assertDontSee('add-custom-color-btn');
        $editResponse->assertSee('searchable-select');
        $editResponse->assertSee('<option value="DD"', false);

        // Print view
        $printResponse = $this->get(route('orders.print', $order));
        $printResponse->assertStatus(200);
        $printResponse->assertSee('Order Booking Sheet');
        $printResponse->assertSee('#181');
        $printResponse->assertSee('ABID HOSIERY');

        // Update with DD cup
        $updatePayload = [
            'order_no' => '#181',
            'customer_id' => $order->customer_id,
            'order_date' => '2026-11-08',
            'status' => 'Completed',
            'notes' => 'Updated notes',
            'articles' => [
                [
                    'article_name' => 'COMFORT FIT 32-42',
                    'items' => [
                        [
                            'color' => 'Sage Green',
                            'cup' => 'DD',
                            'size_32' => 50,
                            'size_34' => 0,
                            'size_36' => 0,
                            'size_38' => 0,
                            'size_40' => 0,
                            'size_42' => 0,
                            'size_44' => 0,
                            'size_46' => 0,
                            'size_48' => 0,
                            'size_50' => 0,
                        ],
                    ],
                ],
            ],
        ];

        $updateResponse = $this->put(route('orders.update', $order), $updatePayload);
        $updateResponse->assertRedirect(route('orders.index'));

        $order->refresh();
        $this->assertEquals('Completed', $order->status);
        $this->assertEquals(50, $order->total_quantity);

        $updatedItem = $order->items->first();
        $this->assertEquals('DD', $updatedItem->cup);
        $this->assertEquals('Sage Green', $updatedItem->color);

        // Delete
        $deleteResponse = $this->delete(route('orders.destroy', $order));
        $deleteResponse->assertRedirect(route('orders.index'));
        $this->assertDatabaseMissing('sale_orders', ['id' => $order->id]);
    }

    /**
     * Test Separate China & Bee Comfort Product creation forms
     */
    public function test_separate_china_and_bee_comfort_product_registration_forms(): void
    {
        // 1. Visit Bee Comfort Registration Page
        $bcPage = $this->get(route('products.create', ['type' => 'bee_comfort']));
        $bcPage->assertStatus(200);
        $bcPage->assertSee('Register Bee Comfort Product');
        $bcPage->assertSee('Manual SKU Code');
        $bcPage->assertSee('Product Title');
        $bcPage->assertSee('3. Pricing Configuration (Rupees Rs.)');
        $bcPage->assertDontSee('name="dozen_id"', false);
        $bcPage->assertDontSee('name="product_code"', false);

        // 2. Visit China Registration Page
        $chinaPage = $this->get(route('products.create', ['type' => 'china']));
        $chinaPage->assertStatus(200);
        $chinaPage->assertSee('Register China Product');
        $chinaPage->assertSee('SKU Code (7-Digits)');
        $chinaPage->assertSee('Auto 7-Digits (Editable)');
        $chinaPage->assertSee('3. Pricing Configuration (Rupees Rs.)');
        $chinaPage->assertSee('Actual Purchase Price');
        $chinaPage->assertSee('name="dozen_id"', false);
        $chinaPage->assertSee('name="product_code"', false);
    }

    /**
     * Test Bee Comfort product registration with manual SKU and omitted prices
     */
    public function test_bee_comfort_registration_with_manual_sku_and_no_prices(): void
    {
        $cat = Category::first();
        $dozen = Dozen::first();
        $manualSku = 'BC-MANUAL-99';

        $response = $this->post(route('products.store'), [
            'parent_category' => 'Bee Comfort',
            'category_id' => $cat->id,
            'dozen_id' => $dozen->id,
            'product_code' => 'MN-01',
            'sku_code' => $manualSku,
            'quantity' => 150,
            // no actual_price, pricing_rule_id, selling_price
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::where('sku_code', $manualSku)->first();
        $this->assertNotNull($product);
        $this->assertEquals('Bee Comfort', $product->parent_category);
        $this->assertEquals($manualSku, $product->sku_code);
        $this->assertEquals(150, $product->stock_quantity);
        $this->assertNull($product->actual_price);
        $this->assertNull($product->pricing_rule_id);
        $this->assertNull($product->selling_price);

        // Movement created
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'initial',
            'quantity_change' => 150,
            'new_stock' => 150,
        ]);
    }

    /**
     * Test editing product warehouse stock quantity creates adjustment movement
     */
    public function test_edit_product_stock_quantity_creates_adjustment_movement(): void
    {
        $cat = Category::first();
        $dozen = Dozen::first();

        $product = Product::create([
            'parent_category' => 'Bee Comfort',
            'category_id' => $cat->id,
            'dozen_id' => $dozen->id,
            'product_code' => 'ST-01',
            'sku_id' => Sku::allocate()->id,
            'sku_code' => 'ST10001',
            'stock_quantity' => 50,
        ]);

        // Edit stock quantity from 50 to 75
        $response = $this->put(route('products.update', $product), [
            'parent_category' => 'Bee Comfort',
            'category_id' => $cat->id,
            'dozen_id' => $dozen->id,
            'product_code' => 'ST-01',
            'sku_code' => 'ST10001',
            'stock_quantity' => 75,
        ]);

        $response->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertEquals(75, $product->stock_quantity);

        // Verify audit adjustment movement recorded
        $movement = $product->stockMovements()->where('type', 'adjustment')->first();
        $this->assertNotNull($movement);
        $this->assertEquals(25, $movement->quantity_change);
        $this->assertEquals(50, $movement->previous_stock);
        $this->assertEquals(75, $movement->new_stock);
        $this->assertStringContainsString('50 to 75 units', $movement->notes);
    }

    /**
     * Test product show and movements views display customer name for outward sales
     */
    public function test_product_show_and_movements_display_customer_name_for_sales(): void
    {
        $customer = Customer::create([
            'name' => 'Al-Madina Traders',
            'owner_name' => 'Haji Usman',
            'phone' => '03001234567',
        ]);

        $cat = Category::first();
        $dozen = Dozen::first();
        $pricingRule = PricingRule::first();

        $product = Product::create([
            'parent_category' => 'Bee Comfort',
            'category_id' => $cat->id,
            'dozen_id' => $dozen->id,
            'pricing_rule_id' => $pricingRule->id,
            'product_code' => 'DS-01',
            'sku_id' => Sku::allocate()->id,
            'sku_code' => 'DS10001',
            'actual_price' => 500,
            'selling_price' => 650,
            'stock_quantity' => 100,
        ]);

        // Create sale invoice for this product
        $saleResponse = $this->post(route('sales.store'), [
            'bill_type' => 'bee_comfort',
            'invoice_no' => 'BC-SIN-TEST-CUST',
            'customer_id' => $customer->id,
            'invoice_date' => Carbon::today()->format('Y-m-d'),
            'items' => [
                ['product_id' => $product->id, 'quantity' => 25],
            ],
        ]);
        $saleResponse->assertRedirect();

        // Check product show page
        $showResponse = $this->get(route('products.show', $product));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Customer / Company');
        $showResponse->assertSee('Al-Madina Traders');
        $showResponse->assertSee('(Haji Usman)');

        // Check product movements ledger page
        $movementsResponse = $this->get(route('products.movements', $product));
        $movementsResponse->assertStatus(200);
        $movementsResponse->assertSee('Customer / Company');
        $movementsResponse->assertSee('Al-Madina Traders');
        $movementsResponse->assertSee('(Haji Usman)');
    }

    /**
     * Test Color Management: adding color with color picker hex code, automatic contrast text, and deletion
     */
    public function test_color_management_store_and_contrast(): void
    {
        // 1. Add Dark Color (e.g. Dark Maroon #3b0a0a) -> Contrast text must be #ffffff (White)
        $darkResponse = $this->post(route('orders.colors.store'), [
            'name' => 'Dark Maroon',
            'color_code' => '#3b0a0a',
        ]);
        $darkResponse->assertRedirect();

        $darkColor = \App\Models\Color::where('name', 'Dark Maroon')->first();
        $this->assertNotNull($darkColor);
        $this->assertEquals('#3b0a0a', $darkColor->color_code);
        $this->assertEquals('#ffffff', $darkColor->text_color);

        // 2. Add Light Color (e.g. Pale Cream #fef9c3) -> Contrast text must be #000000 (Black)
        $lightResponse = $this->post(route('orders.colors.store'), [
            'name' => 'Pale Cream',
            'color_code' => '#fef9c3',
        ]);
        $lightResponse->assertRedirect();

        $lightColor = \App\Models\Color::where('name', 'Pale Cream')->first();
        $this->assertNotNull($lightColor);
        $this->assertEquals('#fef9c3', $lightColor->color_code);
        $this->assertEquals('#000000', $lightColor->text_color);

        // 3. API colors list returns json with registered colors
        $apiResponse = $this->getJson(route('orders.colors.index'));
        $apiResponse->assertStatus(200);
        $apiResponse->assertJsonFragment(['name' => 'Dark Maroon']);
        $apiResponse->assertJsonFragment(['name' => 'Pale Cream']);

        // 4. Delete custom color
        $deleteResponse = $this->delete(route('orders.colors.destroy', $lightColor));
        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('colors', ['id' => $lightColor->id]);
    }

    /**
     * Test Sale Orders Color Quick-Add Buttons and Manage Colors Modal
     */
    public function test_sale_orders_color_buttons_and_modal(): void
    {
        // Index view has Manage Colors modal trigger
        $indexResponse = $this->get(route('orders.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee('Add / Manage Colors');
        $indexResponse->assertSee('manageColorsModal');
        $indexResponse->assertSee('newColorPickerInput');

        // Create view has Quick Add Color palette buttons
        $createResponse = $this->get(route('orders.create'));
        $createResponse->assertStatus(200);
        $createResponse->assertSee('quick-add-color-btn');
        $createResponse->assertSee('Quick Add Color Line:');
        $createResponse->assertSee('manageColorsModal');
        $createResponse->assertSee('data-color="Sage Green"', false);
        $createResponse->assertSee('data-color="Black"', false);
    }

    /**
     * Test Bee Comfort Product registration with product_title, pricing rule calculation, and simple title.
     */
    public function test_bee_comfort_product_registration_with_title_and_pricing_calculation(): void
    {
        $pricingRule = \App\Models\PricingRule::first();
        $title = 'Cotton Comfort Daily Wear';
        $manualSku = 'BC-TEST-COTTON-01';

        $response = $this->post(route('products.store'), [
            'parent_category' => 'Bee Comfort',
            'product_title' => $title,
            'sku_code' => $manualSku,
            'quantity' => 75,
            'actual_price' => 500.00,
            'pricing_rule_id' => $pricingRule->id,
            'selling_price' => null, // auto-calculated
        ]);

        $response->assertRedirect(route('products.index'));

        $product = Product::where('sku_code', $manualSku)->first();
        $this->assertNotNull($product);
        $this->assertEquals('Bee Comfort', $product->parent_category);
        $this->assertNull($product->dozen_id);
        $this->assertNull($product->product_code);
        $this->assertEquals($title, $product->title); // Simple title without (12 pieces) or code
        $this->assertEquals(500.00, $product->actual_price);
        $this->assertNotNull($product->selling_price);
        $this->assertGreaterThan(500, $product->selling_price);

        // Edit view retains simple title and pricing
        $editResponse = $this->get(route('products.edit', $product));
        $editResponse->assertStatus(200);
        $editResponse->assertSee('Product Title');
        $editResponse->assertSee($title);
        $editResponse->assertSee('3. Pricing Configuration (Rupees Rs.)');
    }

    /**
     * Test Sale Orders index defaults to current month
     */
    public function test_sale_orders_index_defaults_to_current_month(): void
    {
        $customer = Customer::first();
        $user = User::first();

        // 1. Order in current month
        $currentOrder = SaleOrder::create([
            'order_no' => 'ORD-CURR-001',
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'order_date' => Carbon::now()->toDateString(),
            'total_quantity' => 12,
            'status' => 'Pending',
        ]);

        // 2. Order from 2 months ago
        $pastOrder = SaleOrder::create([
            'order_no' => 'ORD-PAST-002',
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'order_date' => Carbon::now()->subMonths(2)->toDateString(),
            'total_quantity' => 24,
            'status' => 'Completed',
        ]);

        // Default view: current month only
        $response = $this->get(route('orders.index'));
        $response->assertStatus(200);
        $response->assertSee('ORD-CURR-001');
        $response->assertDontSee('ORD-PAST-002');
        $response->assertSee('This Month');
        $response->assertSee('All Dates');

        // All dates view: both visible
        $allDatesResponse = $this->get(route('orders.index', ['all_dates' => 1]));
        $allDatesResponse->assertStatus(200);
        $allDatesResponse->assertSee('ORD-CURR-001');
        $allDatesResponse->assertSee('ORD-PAST-002');
    }

    /**
     * Test Sale Invoices and Sale Orders filter by customer assigned user
     */
    public function test_sales_and_orders_filter_by_customer_assigned_user(): void
    {
        // Create staff user A and staff user B
        $staffA = User::create([
            'name' => 'Agent Staff A',
            'email' => 'staff_a_' . uniqid() . '@beecomfort.com',
            'password' => bcrypt('password'),
            'role' => 'user',
            'is_active' => true,
        ]);
        $staffB = User::create([
            'name' => 'Agent Staff B',
            'email' => 'staff_b_' . uniqid() . '@beecomfort.com',
            'password' => bcrypt('password'),
            'role' => 'user',
            'is_active' => true,
        ]);

        // Assign permissions for sales and orders
        foreach (['sales', 'orders'] as $mod) {
            \App\Models\UserPermission::updateOrCreate(
                ['user_id' => $staffA->id, 'module' => $mod],
                ['can_read' => true, 'can_create' => true, 'can_update' => true, 'can_delete' => true, 'can_print' => true]
            );
            \App\Models\UserPermission::updateOrCreate(
                ['user_id' => $staffB->id, 'module' => $mod],
                ['can_read' => true, 'can_create' => true, 'can_update' => true, 'can_delete' => true, 'can_print' => true]
            );
        }

        // Customer assigned to Staff A
        $customerA = Customer::create([
            'name' => 'Assigned Cust A ' . uniqid(),
            'owner_name' => 'Owner A',
            'city' => 'Lahore',
            'user_id' => $staffA->id,
        ]);

        // Sale Invoice created by Staff B, but customer is assigned to Staff A
        $sale = \App\Models\Sale::create([
            'invoice_no' => 'INV-SCOP-' . rand(1000, 9999),
            'customer_id' => $customerA->id,
            'user_id' => $staffB->id,
            'invoice_date' => Carbon::today()->toDateString(),
            'bill_type' => 'bee_comfort',
            'subtotal' => 1500,
            'discount' => 0,
            'total_amount' => 1500,
        ]);

        // Sale Order created by Staff B, but customer is assigned to Staff A
        $order = SaleOrder::create([
            'order_no' => 'ORD-SCOP-' . rand(1000, 9999),
            'customer_id' => $customerA->id,
            'user_id' => $staffB->id,
            'order_date' => Carbon::today()->toDateString(),
            'total_quantity' => 30,
            'status' => 'Pending',
        ]);

        // Acting as Staff A: should see invoice & order because customer is assigned to Staff A
        $this->actingAs($staffA);

        $salesRespA = $this->get(route('sales.index', ['bill_type' => 'bee_comfort']));
        $salesRespA->assertStatus(200);
        $salesRespA->assertSee($sale->invoice_no);

        $ordersRespA = $this->get(route('orders.index'));
        $ordersRespA->assertStatus(200);
        $ordersRespA->assertSee($order->order_no);

        // Super Admin filtering by Staff A
        $superAdmin = User::where('role', 'superadmin')->first();
        $this->actingAs($superAdmin);

        $saSalesResp = $this->get(route('sales.index', ['user_id' => $staffA->id, 'bill_type' => 'bee_comfort']));
        $saSalesResp->assertStatus(200);
        $saSalesResp->assertSee($sale->invoice_no);

        $saOrdersResp = $this->get(route('orders.index', ['user_id' => $staffA->id]));
        $saOrdersResp->assertStatus(200);
        $saOrdersResp->assertSee($order->order_no);
    }
}

