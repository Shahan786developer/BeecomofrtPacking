<?php

namespace Tests\Feature;

use App\Models\CashReceipt;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use App\Models\UserPermission;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerDefaultListTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $staffUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@gmail.com'],
            ['name' => 'Super Administrator', 'password' => bcrypt('waqar$1234'), 'role' => 'superadmin', 'is_active' => true]
        );
        $this->superAdmin->role = 'superadmin';
        $this->superAdmin->is_active = true;
        $this->superAdmin->save();

        $this->staffUser = User::create([
            'name' => 'Staff Salesman',
            'phone1' => '03009988776',
            'password' => bcrypt('password123'),
            'role' => 'user',
            'is_active' => true,
        ]);
    }

    /**
     * 1. Test Customer registration and update with credit_days
     */
    public function test_customer_registration_and_update_with_credit_days(): void
    {
        $this->actingAs($this->superAdmin);

        // Store customer with 7 days term
        $response7 = $this->post(route('customers.store'), [
            'name' => 'Al-Rehman Cloth House',
            'owner_name' => 'Sheikh Rehman',
            'phone' => '03001112233',
            'city' => 'Faisalabad',
            'credit_days' => 7,
        ]);
        $response7->assertRedirect(route('customers.index'));
        $this->assertDatabaseHas('customers', [
            'name' => 'Al-Rehman Cloth House',
            'credit_days' => 7,
        ]);

        $customer = Customer::where('name', 'Al-Rehman Cloth House')->first();
        $this->assertEquals('7 Days', $customer->credit_days_label);

        // Update to 15 days
        $response15 = $this->put(route('customers.update', $customer), [
            'name' => 'Al-Rehman Cloth House',
            'owner_name' => 'Sheikh Rehman',
            'phone' => '03001112233',
            'city' => 'Faisalabad',
            'credit_days' => 15,
        ]);
        $response15->assertRedirect(route('customers.index'));
        $customer->refresh();
        $this->assertEquals(15, $customer->credit_days);
        $this->assertEquals('15 Days', $customer->credit_days_label);

        // Update to null (None)
        $this->put(route('customers.update', $customer), [
            'name' => 'Al-Rehman Cloth House',
            'credit_days' => '',
        ]);
        $customer->refresh();
        $this->assertNull($customer->credit_days);
        $this->assertEquals('None', $customer->credit_days_label);
    }

    /**
     * 2. Test Customer Default List inclusion rules (FIFO Overdue logic)
     */
    public function test_customer_default_list_inclusion_and_tabs(): void
    {
        $this->actingAs($this->superAdmin);

        // Customer A: 7 days term, invoice from 5 days ago (NOT overdue)
        $custA = Customer::create([
            'name' => 'Cust A Not Overdue',
            'owner_name' => 'Owner A',
            'phone' => '03000000001',
            'city' => 'Lahore',
            'credit_days' => 7,
        ]);
        Sale::create([
            'user_id' => $this->superAdmin->id,
            'customer_id' => $custA->id,
            'invoice_no' => 'BC-SIN-A1',
            'bill_type' => 'bee_comfort',
            'invoice_date' => Carbon::today()->subDays(5)->toDateString(),
            'subtotal' => 10000,
            'discount' => 0,
            'total_amount' => 10000,
        ]);

        // Customer B: 7 days term, invoice from 8 days ago (OVERDUE by 1 day)
        $custB = Customer::create([
            'name' => 'Cust B Seven Day Overdue',
            'owner_name' => 'Owner B',
            'phone' => '03000000002',
            'city' => 'Faisalabad',
            'credit_days' => 7,
        ]);
        Sale::create([
            'user_id' => $this->superAdmin->id,
            'customer_id' => $custB->id,
            'invoice_no' => 'BC-SIN-B1',
            'bill_type' => 'bee_comfort',
            'invoice_date' => Carbon::today()->subDays(8)->toDateString(),
            'subtotal' => 25000,
            'discount' => 0,
            'total_amount' => 25000,
        ]);

        // Customer C: 15 days term, invoice from 16 days ago (OVERDUE by 1 day)
        $custC = Customer::create([
            'name' => 'Cust C Fifteen Day Overdue',
            'owner_name' => 'Owner C',
            'phone' => '03000000003',
            'city' => 'Karachi',
            'credit_days' => 15,
        ]);
        Sale::create([
            'user_id' => $this->superAdmin->id,
            'customer_id' => $custC->id,
            'invoice_no' => 'BC-SIN-C1',
            'bill_type' => 'bee_comfort',
            'invoice_date' => Carbon::today()->subDays(16)->toDateString(),
            'subtotal' => 50000,
            'discount' => 0,
            'total_amount' => 50000,
        ]);

        // Customer D: 30 days term, invoice from 35 days ago (OVERDUE by 5 days)
        $custD = Customer::create([
            'name' => 'Cust D Thirty Day Overdue',
            'owner_name' => 'Owner D',
            'phone' => '03000000004',
            'city' => 'Multan',
            'credit_days' => 30,
        ]);
        Sale::create([
            'user_id' => $this->superAdmin->id,
            'customer_id' => $custD->id,
            'invoice_no' => 'BC-SIN-D1',
            'bill_type' => 'bee_comfort',
            'invoice_date' => Carbon::today()->subDays(35)->toDateString(),
            'subtotal' => 80000,
            'discount' => 0,
            'total_amount' => 80000,
        ]);

        // Customer E: None (No term) with old invoice (NOT in default list)
        $custE = Customer::create([
            'name' => 'Cust E No Term',
            'owner_name' => 'Owner E',
            'phone' => '03000000005',
            'credit_days' => null,
        ]);
        Sale::create([
            'user_id' => $this->superAdmin->id,
            'customer_id' => $custE->id,
            'invoice_no' => 'BC-SIN-E1',
            'bill_type' => 'bee_comfort',
            'invoice_date' => Carbon::today()->subDays(40)->toDateString(),
            'subtotal' => 15000,
            'discount' => 0,
            'total_amount' => 15000,
        ]);

        // 1. Visit "All Defaulters" Tab
        $responseAll = $this->get(route('customers.default-list', ['tab' => 'all']));
        $responseAll->assertStatus(200);
        $responseAll->assertSee('Customer Default List');
        $responseAll->assertSee('Cust B Seven Day Overdue');
        $responseAll->assertSee('Cust C Fifteen Day Overdue');
        $responseAll->assertSee('Cust D Thirty Day Overdue');
        $responseAll->assertDontSee('Cust A Not Overdue');
        $responseAll->assertDontSee('Cust E No Term');

        // Verify metrics
        $responseAll->assertSee('Rs. 155,000.00'); // 25,000 + 50,000 + 80,000

        // 2. Visit "7 Days" Tab
        $response7 = $this->get(route('customers.default-list', ['tab' => '7']));
        $response7->assertStatus(200);
        $response7->assertSee('Cust B Seven Day Overdue');
        $response7->assertDontSee('Cust C Fifteen Day Overdue');
        $response7->assertDontSee('Cust D Thirty Day Overdue');
        $response7->assertSee('Rs. 25,000.00');

        // 3. Visit "15 Days" Tab
        $response15 = $this->get(route('customers.default-list', ['tab' => '15']));
        $response15->assertStatus(200);
        $response15->assertSee('Cust C Fifteen Day Overdue');
        $response15->assertDontSee('Cust B Seven Day Overdue');
        $response15->assertDontSee('Cust D Thirty Day Overdue');
        $response15->assertSee('Rs. 50,000.00');

        // 4. Visit "30 Days" Tab
        $response30 = $this->get(route('customers.default-list', ['tab' => '30']));
        $response30->assertStatus(200);
        $response30->assertSee('Cust D Thirty Day Overdue');
        $response30->assertDontSee('Cust B Seven Day Overdue');
        $response30->assertDontSee('Cust C Fifteen Day Overdue');
        $response30->assertSee('Rs. 80,000.00');
    }

    /**
     * 3. Test that paying off previous balance removes customer from Default List
     */
    public function test_paying_previous_balance_removes_customer_from_default_list(): void
    {
        $this->actingAs($this->superAdmin);

        $customer = Customer::create([
            'name' => 'Recovery Target Shop',
            'owner_name' => 'Malik Tariq',
            'phone' => '03112233445',
            'city' => 'Rawalpindi',
            'credit_days' => 7,
        ]);

        Sale::create([
            'user_id' => $this->superAdmin->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'BC-SIN-REC-1',
            'bill_type' => 'bee_comfort',
            'invoice_date' => Carbon::today()->subDays(10)->toDateString(),
            'subtotal' => 30000,
            'discount' => 0,
            'total_amount' => 30000,
        ]);

        $this->assertTrue($customer->isDefaulter());

        // Check customer is listed on default list
        $resBefore = $this->get(route('customers.default-list'));
        $resBefore->assertSee('Recovery Target Shop');
        $resBefore->assertSee('Rs. 30,000.00');

        // Record full payment via Cash Receipt
        CashReceipt::create([
            'voucher_no' => 'CRV-REC-01',
            'customer_id' => $customer->id,
            'user_id' => $this->superAdmin->id,
            'payment_date' => Carbon::today()->toDateString(),
            'amount' => 30000,
            'payment_method' => 'cash',
        ]);

        $customer->refresh();
        $this->assertEquals(0, $customer->balance_due);
        $this->assertFalse($customer->isDefaulter());

        // Customer must no longer appear in default list
        $resAfter = $this->get(route('customers.default-list'));
        $resAfter->assertDontSee('Recovery Target Shop');
        $resAfter->assertSee('No Defaulter Customers Found!');
    }

    /**
     * 4. Test Search and Ledger Navigation
     */
    public function test_default_list_search_and_ledger_link(): void
    {
        $this->actingAs($this->superAdmin);

        $customer = Customer::create([
            'name' => 'Searchable Textile Mill',
            'owner_name' => 'Mian Babar',
            'phone' => '03337778899',
            'city' => 'Gujranwala',
            'credit_days' => 15,
        ]);

        Sale::create([
            'user_id' => $this->superAdmin->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'BC-SIN-SRCH-1',
            'bill_type' => 'bee_comfort',
            'invoice_date' => Carbon::today()->subDays(20)->toDateString(),
            'subtotal' => 45000,
            'discount' => 0,
            'total_amount' => 45000,
        ]);

        // Search matches
        $resFound = $this->get(route('customers.default-list', ['search' => 'Babar']));
        $resFound->assertStatus(200);
        $resFound->assertSee('Searchable Textile Mill');
        $resFound->assertSee('Mian Babar');
        $resFound->assertSee(route('customers.ledger', $customer));

        // Search misses
        $resNotFound = $this->get(route('customers.default-list', ['search' => 'NonExistentXYZ']));
        $resNotFound->assertStatus(200);
        $resNotFound->assertDontSee('Searchable Textile Mill');
    }

    /**
     * 5. Test customer registration with credit_day and user assignment
     */
    public function test_customer_registration_and_update_with_credit_day_and_user(): void
    {
        $this->actingAs($this->superAdmin);

        // Super Admin registers customer assigned to staffUser with Monday recovery
        $response = $this->post(route('customers.store'), [
            'name' => 'Faisal Fabrics',
            'owner_name' => 'Faisal Mehmood',
            'phone' => '03001239988',
            'city' => 'Gujranwala',
            'credit_days' => 7,
            'credit_day' => 'Monday',
            'user_id' => $this->staffUser->id,
        ]);
        $response->assertRedirect(route('customers.index'));

        $this->assertDatabaseHas('customers', [
            'name' => 'Faisal Fabrics',
            'credit_days' => 7,
            'credit_day' => 'Monday',
            'user_id' => $this->staffUser->id,
            'is_default_dismissed' => false,
        ]);

        $customer = Customer::where('name', 'Faisal Fabrics')->first();
        $this->assertEquals($this->staffUser->id, $customer->user_id);
        $this->assertEquals('Monday', $customer->credit_day);

        // Update customer credit_day and assigned user
        $this->put(route('customers.update', $customer), [
            'name' => 'Faisal Fabrics Updated',
            'credit_days' => 15,
            'credit_day' => 'Thursday',
            'user_id' => $this->superAdmin->id,
        ]);
        $customer->refresh();
        $this->assertEquals('Faisal Fabrics Updated', $customer->name);
        $this->assertEquals(15, $customer->credit_days);
        $this->assertEquals('Thursday', $customer->credit_day);
        $this->assertEquals($this->superAdmin->id, $customer->user_id);

        // Non-superadmin registering a customer defaults user_id to themselves
        UserPermission::create([
            'user_id' => $this->staffUser->id,
            'module' => 'customers',
            'can_create' => true,
            'can_read' => true,
            'can_update' => true,
            'can_delete' => false,
            'can_print' => true,
        ]);

        $this->actingAs($this->staffUser);
        $this->post(route('customers.store'), [
            'name' => 'Salesman Own Customer',
            'phone' => '03124455667',
            'credit_days' => 7,
            'credit_day' => 'Wednesday',
        ]);

        $this->assertDatabaseHas('customers', [
            'name' => 'Salesman Own Customer',
            'user_id' => $this->staffUser->id,
            'credit_day' => 'Wednesday',
        ]);
    }

    /**
     * 6. Test Weekly Recovery Day timing:
     * Customer has all of designated day to pay; only past midnight (12:00 AM) does overdue trigger.
     */
    public function test_default_list_weekly_recovery_day_timing(): void
    {
        $this->actingAs($this->superAdmin);

        // Fixed Sunday: 2026-11-01
        $saleDate = Carbon::parse('2026-11-01 10:00:00'); // Sunday

        $customer = Customer::create([
            'name' => 'Sunday Market Shop',
            'phone' => '03009998877',
            'credit_days' => 7,
            'credit_day' => 'Monday',
        ]);

        Sale::create([
            'user_id' => $this->superAdmin->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'BC-SIN-TIME-1',
            'bill_type' => 'bee_comfort',
            'invoice_date' => $saleDate->toDateString(),
            'subtotal' => 20000,
            'discount' => 0,
            'total_amount' => 20000,
        ]);

        // Next Monday after 7 days from Sunday Nov 01:
        // Nov 01 + 7 days = Nov 08 (Sunday). Next 'Monday' is Nov 09.
        $calc = $customer->calculateDueDateAndOverdue($saleDate->toDateString());
        $this->assertEquals('2026-11-09', $calc['due_date']->toDateString());

        // During Monday (e.g., Nov 09, 14:00:00) -> customer is NOT overdue
        Carbon::setTestNow(Carbon::parse('2026-11-09 14:00:00'));
        $mondayStatus = $customer->calculateDueDateAndOverdue($saleDate->toDateString());
        $this->assertFalse($mondayStatus['is_overdue'], 'Customer should NOT be overdue on Monday during business day');
        $this->assertEquals(0, $mondayStatus['overdue_days']);

        // Past midnight into Tuesday (Nov 10, 00:00:01) -> customer IS overdue by 1 day
        Carbon::setTestNow(Carbon::parse('2026-11-10 00:00:01'));
        $tuesdayStatus = $customer->calculateDueDateAndOverdue($saleDate->toDateString());
        $this->assertTrue($tuesdayStatus['is_overdue'], 'Customer must be overdue at midnight after Monday completes');
        $this->assertEquals(1, $tuesdayStatus['overdue_days']);

        // Check appearance on default list at Tuesday 00:01
        $res = $this->get(route('customers.default-list'));
        $res->assertStatus(200);
        $res->assertSee('Sunday Market Shop');
        $res->assertSee('Monday');

        Carbon::setTestNow(); // Reset time travel
    }

    /**
     * 7. Test User filtering on Default List & Salesman scoping
     */
    public function test_default_list_user_filtering_and_scoping(): void
    {
        $salesman2 = User::create([
            'name' => 'Second Salesman',
            'phone1' => '03001234567',
            'password' => bcrypt('password123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        // Customer 1 assigned to staffUser
        $cust1 = Customer::create([
            'name' => 'Cust 1 For StaffUser',
            'phone' => '03001110001',
            'credit_days' => 7,
            'user_id' => $this->staffUser->id,
        ]);
        Sale::create([
            'user_id' => $this->superAdmin->id,
            'customer_id' => $cust1->id,
            'invoice_no' => 'BC-SIN-FLT-1',
            'bill_type' => 'bee_comfort',
            'invoice_date' => Carbon::today()->subDays(10)->toDateString(),
            'subtotal' => 10000,
            'discount' => 0,
            'total_amount' => 10000,
        ]);

        // Customer 2 assigned to salesman2
        $cust2 = Customer::create([
            'name' => 'Cust 2 For Salesman2',
            'phone' => '03001110002',
            'credit_days' => 7,
            'user_id' => $salesman2->id,
        ]);
        Sale::create([
            'user_id' => $this->superAdmin->id,
            'customer_id' => $cust2->id,
            'invoice_no' => 'BC-SIN-FLT-2',
            'bill_type' => 'bee_comfort',
            'invoice_date' => Carbon::today()->subDays(10)->toDateString(),
            'subtotal' => 15000,
            'discount' => 0,
            'total_amount' => 15000,
        ]);

        // Super Admin sees both
        $this->actingAs($this->superAdmin);
        $resAll = $this->get(route('customers.default-list'));
        $resAll->assertSee('Cust 1 For StaffUser');
        $resAll->assertSee('Cust 2 For Salesman2');

        // Super Admin filters by staffUser
        $resFilter1 = $this->get(route('customers.default-list', ['user_id' => $this->staffUser->id]));
        $resFilter1->assertSee('Cust 1 For StaffUser');
        $resFilter1->assertDontSee('Cust 2 For Salesman2');

        // Super Admin filters by salesman2
        $resFilter2 = $this->get(route('customers.default-list', ['user_id' => $salesman2->id]));
        $resFilter2->assertSee('Cust 2 For Salesman2');
        $resFilter2->assertDontSee('Cust 1 For StaffUser');

        // Salesman (staffUser) logs in -> only sees their assigned customer
        UserPermission::create([
            'user_id' => $this->staffUser->id,
            'module' => 'customers',
            'can_create' => true,
            'can_read' => true,
            'can_update' => true,
            'can_delete' => false,
            'can_print' => true,
        ]);

        $this->actingAs($this->staffUser);
        $resStaff = $this->get(route('customers.default-list'));
        $resStaff->assertStatus(200);
        $resStaff->assertSee('Cust 1 For StaffUser');
        $resStaff->assertDontSee('Cust 2 For Salesman2');
    }

    /**
     * 8. Test Super Admin can dismiss/remove customer from default list
     */
    public function test_super_admin_can_dismiss_customer_from_default_list(): void
    {
        $customer = Customer::create([
            'name' => 'Dismissible Defaulter',
            'phone' => '03009991122',
            'credit_days' => 7,
            'is_default_dismissed' => false,
        ]);

        Sale::create([
            'user_id' => $this->superAdmin->id,
            'customer_id' => $customer->id,
            'invoice_no' => 'BC-SIN-DISM-1',
            'bill_type' => 'bee_comfort',
            'invoice_date' => Carbon::today()->subDays(12)->toDateString(),
            'subtotal' => 18000,
            'discount' => 0,
            'total_amount' => 18000,
        ]);

        // Customer is visible in default list
        $this->actingAs($this->superAdmin);
        $resBefore = $this->get(route('customers.default-list'));
        $resBefore->assertSee('Dismissible Defaulter');

        // Non-superadmin cannot dismiss
        UserPermission::create([
            'user_id' => $this->staffUser->id,
            'module' => 'customers',
            'can_create' => true,
            'can_read' => true,
            'can_update' => true,
            'can_delete' => true,
            'can_print' => true,
        ]);

        $this->actingAs($this->staffUser);
        $resForbidden = $this->delete(route('customers.dismiss-default', $customer));
        $resForbidden->assertStatus(403);

        // Super Admin dismisses customer
        $this->actingAs($this->superAdmin);
        $resDismiss = $this->delete(route('customers.dismiss-default', $customer));
        $resDismiss->assertRedirect();

        $customer->refresh();
        $this->assertTrue($customer->is_default_dismissed);
        $this->assertNotNull($customer->default_dismissed_at);

        // Customer no longer appears in default list
        session()->forget('success');
        $resAfter = $this->get(route('customers.default-list'));
        $resAfter->assertDontSee('Dismissible Defaulter');
        $resAfter->assertDontSee(route('customers.ledger', $customer));

        // Super Admin can restore default tracking via update
        $resRestore = $this->put(route('customers.update', $customer), [
            'name' => 'Dismissible Defaulter',
            'credit_days' => 7,
            'restore_default' => '1',
        ]);
        $resRestore->assertRedirect(route('customers.index'));

        $customer->refresh();
        $this->assertFalse($customer->is_default_dismissed);
        $this->assertNull($customer->default_dismissed_at);

        // Appears back in default list
        $resRestored = $this->get(route('customers.default-list'));
        $resRestored->assertSee('Dismissible Defaulter');
    }
}
