<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $currentUser = Auth::user();
        $isSuperAdmin = $currentUser->isSuperAdmin();

        $query = Customer::with(['user'])->withCount(['sales', 'returns']);

        // Scope to user if not Super Admin
        if (!$isSuperAdmin) {
            $query->where('user_id', $currentUser->id);
        } else {
            if ($request->filled('user_id') && $request->user_id !== 'all') {
                $query->where('user_id', $request->user_id);
            }
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('owner_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('phone_2', 'like', "%{$search}%")
                  ->orWhere('phone_3', 'like', "%{$search}%")
                  ->orWhere('phone_4', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%")
                  ->orWhere('ntn', 'like', "%{$search}%")
                  ->orWhere('strn', 'like', "%{$search}%");
            });
        }

        $perPage = (int) $request->input('per_page', 50);
        if ($perPage <= 0 || $perPage > 500) {
            $perPage = 50;
        }

        $customers = $query->orderBy('name')->paginate($perPage)->withQueryString();
        $users = $isSuperAdmin ? User::orderBy('name')->get() : collect();

        return view('customers.index', compact('customers', 'search', 'perPage', 'users'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'name' => 'required|string|max:150',
            'code' => 'nullable|string|max:50',
            'owner_name' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:50',
            'phone_2' => 'nullable|string|max:50',
            'phone_3' => 'nullable|string|max:50',
            'phone_4' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'city' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:255',
            'ntn' => 'nullable|string|max:50',
            'strn' => 'nullable|string|max:50',
            'credit_days' => 'nullable|integer|in:7,15,30',
            'credit_day' => 'nullable|string|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday',
        ]);

        if (empty($validated['user_id']) && !Auth::user()->isSuperAdmin()) {
            $validated['user_id'] = Auth::id();
        }

        $customer = Customer::create($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'customer' => $customer,
                'message' => 'Customer registered successfully.',
            ]);
        }

        return redirect()->route('customers.index')
            ->with('success', "Customer '{$customer->name}' added successfully.");
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'name' => 'required|string|max:150',
            'code' => 'nullable|string|max:50',
            'owner_name' => 'nullable|string|max:150',
            'phone' => 'nullable|string|max:50',
            'phone_2' => 'nullable|string|max:50',
            'phone_3' => 'nullable|string|max:50',
            'phone_4' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'city' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:255',
            'ntn' => 'nullable|string|max:50',
            'strn' => 'nullable|string|max:50',
            'credit_days' => 'nullable|integer|in:7,15,30',
            'credit_day' => 'nullable|string|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday',
        ]);

        if ($request->has('restore_default') && $request->restore_default == '1') {
            $customer->is_default_dismissed = false;
            $customer->default_dismissed_at = null;
        }

        $customer->update($validated);

        return redirect()->route('customers.index')
            ->with('success', "Customer '{$customer->name}' updated successfully.");
    }

    /**
     * Customer Default List (Aging & Credit Recovery)
     * Categorized into tabs: All, 7 Days, 15 Days, 30 Days
     */
    public function defaultList(Request $request)
    {
        $currentUser = Auth::user();
        $isSuperAdmin = $currentUser->isSuperAdmin();

        $tab = $request->input('tab', 'all');
        $search = $request->input('search');

        $query = Customer::whereIn('credit_days', [7, 15, 30])
            ->where('is_default_dismissed', false)
            ->with(['sales', 'returns', 'cashReceipts', 'user']);

        // Scope by user if not Super Admin
        if (!$isSuperAdmin) {
            $query->where('user_id', $currentUser->id);
        } else {
            if ($request->filled('user_id') && $request->user_id !== 'all') {
                $query->where('user_id', $request->user_id);
            }
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('owner_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('phone_2', 'like', "%{$search}%")
                  ->orWhere('phone_3', 'like', "%{$search}%")
                  ->orWhere('phone_4', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $allTermCustomers = $query->get();

        $defaulters = collect();

        foreach ($allTermCustomers as $customer) {
            $info = $customer->getOldestUnpaidInvoiceInfo();
            if ($info && $info['is_overdue']) {
                $defaulters->push([
                    'customer' => $customer,
                    'info' => $info,
                    'credit_days' => (int) $customer->credit_days,
                    'credit_day' => $customer->credit_day,
                    'balance_due' => $info['total_balance_due'],
                    'days_elapsed' => $info['days_elapsed'],
                    'overdue_days' => $info['overdue_days'],
                ]);
            }
        }

        $stats = [
            'all' => [
                'count' => $defaulters->count(),
                'total_amount' => (float) $defaulters->sum('balance_due'),
            ],
            '7' => [
                'count' => $defaulters->where('credit_days', 7)->count(),
                'total_amount' => (float) $defaulters->where('credit_days', 7)->sum('balance_due'),
            ],
            '15' => [
                'count' => $defaulters->where('credit_days', 15)->count(),
                'total_amount' => (float) $defaulters->where('credit_days', 15)->sum('balance_due'),
            ],
            '30' => [
                'count' => $defaulters->where('credit_days', 30)->count(),
                'total_amount' => (float) $defaulters->where('credit_days', 30)->sum('balance_due'),
            ],
        ];

        $filteredDefaulters = $defaulters;
        if (in_array($tab, ['7', '15', '30'])) {
            $filteredDefaulters = $defaulters->where('credit_days', (int) $tab);
        }

        $filteredDefaulters = $filteredDefaulters->sortByDesc('overdue_days')->values();
        $users = $isSuperAdmin ? User::orderBy('name')->get() : collect();
        $userId = $request->input('user_id');

        return view('customers.default_list', compact('filteredDefaulters', 'stats', 'tab', 'search', 'users', 'userId'));
    }

    /**
     * Super Admin removes / dismisses a customer from the default list
     */
    public function dismissFromDefaultList(Customer $customer)
    {
        if (!Auth::user()->isSuperAdmin()) {
            abort(403, 'Only Super Admin can remove customers from the Default List.');
        }

        $customer->update([
            'is_default_dismissed' => true,
            'default_dismissed_at' => now(),
        ]);

        return back()->with('success', "Customer '{$customer->name}' has been removed from the Default List.");
    }

    public function destroy(Customer $customer)
    {
        if ($customer->sales()->count() > 0) {
            return back()->with('error', 'Cannot delete customer who has existing sales records.');
        }

        $customer->delete();
        return redirect()->route('customers.index')->with('success', 'Customer deleted successfully.');
    }

    public function report(Request $request)
    {
        $customers = Customer::orderBy('name')->get();
        $selectedCustomerId = $request->input('customer_id') ?: ($customers->first()->id ?? null);

        if (!$selectedCustomerId) {
            return redirect()->route('customers.index')->with('info', 'Please register a customer first.');
        }

        $customer = Customer::findOrFail($selectedCustomerId);
        return $this->renderLedger($request, $customer, $customers);
    }

    public function ledger(Request $request, Customer $customer)
    {
        $customers = Customer::orderBy('name')->get();
        return $this->renderLedger($request, $customer, $customers);
    }

    public function printStatement(Request $request, Customer $customer)
    {
        $company = \App\Models\CompanyProfile::getActive();
        return $this->renderLedger($request, $customer, collect(), true, $company);
    }

    protected function renderLedger(Request $request, Customer $customer, $allCustomers, bool $isPrint = false, $company = null)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // Opening balance removed per request
        $openingBalance = 0.0;

        // Queries within date range
        $salesQuery = $customer->sales()->with(['details.product.category', 'details.product.dozen']);
        $returnsQuery = $customer->returns()->with(['details.product.category', 'details.product.dozen', 'sale']);
        $receiptsQuery = $customer->cashReceipts();
        $jvsQuery = $customer->journalVouchers();

        if ($startDate) {
            $salesQuery->whereDate('invoice_date', '>=', $startDate);
            $returnsQuery->whereDate('return_date', '>=', $startDate);
            $receiptsQuery->whereDate('payment_date', '>=', $startDate);
            $jvsQuery->whereDate('voucher_date', '>=', $startDate);
        }

        if ($endDate) {
            $salesQuery->whereDate('invoice_date', '<=', $endDate);
            $returnsQuery->whereDate('return_date', '<=', $endDate);
            $receiptsQuery->whereDate('payment_date', '<=', $endDate);
            $jvsQuery->whereDate('voucher_date', '<=', $endDate);
        }

        $sales = $salesQuery->get();
        $returns = $returnsQuery->get();
        $receipts = $receiptsQuery->get();
        $jvs = $jvsQuery->get();

        // Build unified chronological transactions
        $transactions = collect();

        foreach ($sales as $sale) {
            $dateTime = $sale->created_at ?: Carbon::parse($sale->invoice_date);
            $transactions->push([
                'id' => 'sale_' . $sale->id,
                'model_id' => $sale->id,
                'type' => 'sale',
                'type_label' => 'Sale Invoice',
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'doc_no' => $sale->invoice_no,
                'related_doc_no' => null,
                'date' => $sale->invoice_date ? $sale->invoice_date->format('Y-m-d') : $dateTime->format('Y-m-d'),
                'date_time' => $dateTime,
                'date_formatted' => $sale->invoice_date ? $sale->invoice_date->format('d M Y') : $dateTime->format('d M Y'),
                'items_count' => $sale->details->count(),
                'quantity' => (int) $sale->details->sum('quantity'),
                'quantity_formatted' => '+' . $sale->details->sum('quantity'),
                'debit' => (float) $sale->total_amount,
                'credit' => 0.0,
                'amount' => (float) $sale->total_amount,
                'view_url' => route('sales.show', $sale),
                'items' => $sale->details->map(fn($d) => [
                    'name' => $d->product ? $d->product->title : 'Product #' . $d->product_id,
                    'sku' => $d->product ? $d->product->sku_code : '—',
                    'quantity' => $d->quantity,
                    'unit_price' => (float) $d->unit_price,
                    'subtotal' => (float) $d->total_amount,
                ]),
                'notes' => $sale->notes ?: '',
            ]);
        }

        foreach ($returns as $ret) {
            $dateTime = $ret->created_at ?: Carbon::parse($ret->return_date);
            $transactions->push([
                'id' => 'return_' . $ret->id,
                'model_id' => $ret->id,
                'type' => 'return',
                'type_label' => 'Bill Return',
                'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                'doc_no' => $ret->return_no,
                'related_doc_no' => $ret->sale ? $ret->sale->invoice_no : null,
                'date' => $ret->return_date ? $ret->return_date->format('Y-m-d') : $dateTime->format('Y-m-d'),
                'date_time' => $dateTime,
                'date_formatted' => $ret->return_date ? $ret->return_date->format('d M Y') : $dateTime->format('d M Y'),
                'items_count' => $ret->details->count(),
                'quantity' => (int) $ret->details->sum('quantity'),
                'quantity_formatted' => '-' . $ret->details->sum('quantity'),
                'debit' => 0.0,
                'credit' => (float) $ret->total_amount,
                'amount' => (float) $ret->total_amount,
                'view_url' => route('returns.show', $ret),
                'items' => $ret->details->map(fn($d) => [
                    'name' => $d->product ? $d->product->title : 'Product #' . $d->product_id,
                    'sku' => $d->product ? $d->product->sku_code : '—',
                    'quantity' => $d->quantity,
                    'unit_price' => (float) $d->unit_price,
                    'subtotal' => (float) $d->total_amount,
                ]),
                'notes' => $ret->reason ?: '',
            ]);
        }

        foreach ($receipts as $r) {
            $dateTime = $r->created_at ?: Carbon::parse($r->payment_date);
            $transactions->push([
                'id' => 'receipt_' . $r->id,
                'model_id' => $r->id,
                'type' => 'receipt',
                'type_label' => 'Cash Receipt (CRV)',
                'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                'doc_no' => $r->voucher_no,
                'related_doc_no' => null,
                'date' => $r->payment_date ? $r->payment_date->format('Y-m-d') : $dateTime->format('Y-m-d'),
                'date_time' => $dateTime,
                'date_formatted' => $r->payment_date ? $r->payment_date->format('d M Y') : $dateTime->format('d M Y'),
                'items_count' => 1,
                'quantity' => 0,
                'quantity_formatted' => '—',
                'debit' => 0.0,
                'credit' => (float) $r->amount,
                'amount' => (float) $r->amount,
                'view_url' => route('receipts.show', $r),
                'items' => collect(),
                'notes' => ($r->payment_method ? '[' . ucfirst(str_replace('_', ' ', $r->payment_method)) . '] ' : '') . ($r->notes ?: ''),
            ]);
        }

        foreach ($jvs as $jv) {
            $dateTime = $jv->created_at ?: Carbon::parse($jv->voucher_date);
            $isDebit = ($jv->type === 'debit');
            $transactions->push([
                'id' => 'jv_' . $jv->id,
                'model_id' => $jv->id,
                'type' => 'jv',
                'type_label' => $isDebit ? 'Journal Voucher (Debit)' : 'Journal Voucher (Credit)',
                'badge_class' => $isDebit ? 'bg-warning-subtle text-dark border border-warning' : 'bg-info-subtle text-info-emphasis border border-info',
                'doc_no' => $jv->voucher_no,
                'related_doc_no' => $jv->reference_no ?: null,
                'date' => $jv->voucher_date ? $jv->voucher_date->format('Y-m-d') : $dateTime->format('Y-m-d'),
                'date_time' => $dateTime,
                'date_formatted' => $jv->voucher_date ? $jv->voucher_date->format('d M Y') : $dateTime->format('d M Y'),
                'items_count' => 1,
                'quantity' => 0,
                'quantity_formatted' => '—',
                'debit' => $isDebit ? (float) $jv->amount : 0.0,
                'credit' => !$isDebit ? (float) $jv->amount : 0.0,
                'amount' => (float) $jv->amount,
                'view_url' => route('vouchers.show', $jv),
                'items' => collect(),
                'notes' => ($isDebit ? '[Debit Adjustment] ' : '[Credit Adjustment] ') . ($jv->notes ?: ''),
            ]);
        }

        // Sort chronologically ascending to compute running balances correctly
        $sorted = $transactions->sortBy(fn($t) => $t['date_time']->timestamp)->values();

        $running = 0.0;
        $withBalance = $sorted->map(function ($tx) use (&$running) {
            $running += ($tx['debit'] - $tx['credit']);
            $tx['running_balance'] = $running;
            return $tx;
        });

        // Totals in current range
        $rangeDebits = (float) $withBalance->sum('debit');
        $rangeCredits = (float) $withBalance->sum('credit');
        $closingBalance = $running;

        // Customer lifetime totals
        $lifetimeInvoiced = $customer->total_invoiced;
        $lifetimePaid = $customer->total_paid;
        $lifetimeReturned = $customer->total_returned;
        $lifetimeBalanceDue = $customer->balance_due;

        if ($isPrint) {
            return view('customers.statement', compact(
                'customer',
                'company',
                'startDate',
                'endDate',
                'openingBalance',
                'closingBalance',
                'rangeDebits',
                'rangeCredits',
                'lifetimeInvoiced',
                'lifetimePaid',
                'lifetimeReturned',
                'lifetimeBalanceDue',
                'withBalance'
            ));
        }

        // Default display on screen: latest first
        $allTransactions = $withBalance->reverse()->values();

        // Search & Type filter on screen
        $search = $request->input('search');
        $typeFilter = $request->input('type');

        $filteredTransactions = $allTransactions;
        if ($typeFilter && in_array($typeFilter, ['sale', 'return', 'receipt', 'jv'])) {
            $filteredTransactions = $filteredTransactions->where('type', $typeFilter);
        }

        if ($search) {
            $s = strtolower($search);
            $filteredTransactions = $filteredTransactions->filter(function ($t) use ($s) {
                if (str_contains(strtolower($t['doc_no']), $s)) return true;
                if (!empty($t['related_doc_no']) && str_contains(strtolower($t['related_doc_no']), $s)) return true;
                if (str_contains(strtolower($t['date_formatted']), $s)) return true;
                if (str_contains(strtolower($t['notes']), $s)) return true;
                foreach ($t['items'] as $it) {
                    if (str_contains(strtolower($it['name']), $s)) return true;
                    if (str_contains(strtolower($it['sku']), $s)) return true;
                }
                return false;
            });
        }

        return view('customers.ledger', compact(
            'customer',
            'allCustomers',
            'allTransactions',
            'filteredTransactions',
            'startDate',
            'endDate',
            'openingBalance',
            'closingBalance',
            'rangeDebits',
            'rangeCredits',
            'lifetimeInvoiced',
            'lifetimePaid',
            'lifetimeReturned',
            'lifetimeBalanceDue',
            'search',
            'typeFilter'
        ));
    }
}
