<?php

namespace App\Http\Controllers;

use App\Models\CashReceipt;
use App\Models\CompanyProfile;
use App\Models\Customer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CashReceiptController extends Controller
{
    public function index(Request $request)
    {
        [$query, $totalQuery, $metricsQuery, $fromDate, $toDate, $todayStr, $yesterdayStr] = $this->buildFilteredQuery($request);
        $isSuperAdmin = Auth::user()->isSuperAdmin();

        // Today's dedicated single-day metrics
        $todayCollected = (float) (clone $metricsQuery)->whereDate('payment_date', $todayStr)->sum('amount');
        $todayVouchers = (int) (clone $metricsQuery)->whereDate('payment_date', $todayStr)->count();

        $receipts = $query->orderByDesc('id')->paginate(15)->withQueryString();
        $totalCollected = (float) $totalQuery->sum('amount');
        $customers = Customer::orderBy('name')->get();
        $users = $isSuperAdmin ? User::orderBy('name')->get() : collect();

        return view('receipts.index', compact(
            'receipts',
            'totalCollected',
            'todayCollected',
            'todayVouchers',
            'customers',
            'users',
            'fromDate',
            'toDate',
            'todayStr',
            'yesterdayStr'
        ));
    }

    /**
     * Printable list of every CRV matching the current filters (not paginated).
     */
    public function printList(Request $request)
    {
        [$query, $totalQuery, , $fromDate, $toDate] = $this->buildFilteredQuery($request);

        $receipts = $query->orderByDesc('id')->get();
        $totalCollected = (float) $totalQuery->sum('amount');
        $company = CompanyProfile::getActive();

        return view('receipts.print-list', compact(
            'receipts',
            'totalCollected',
            'company',
            'fromDate',
            'toDate'
        ));
    }

    /**
     * Build the shared CRV query used by both the index and the printable list.
     *
     * @return array{0: \Illuminate\Database\Eloquent\Builder, 1: \Illuminate\Database\Eloquent\Builder, 2: \Illuminate\Database\Eloquent\Builder, 3: ?string, 4: ?string, 5: string, 6: string}
     */
    private function buildFilteredQuery(Request $request): array
    {
        $currentUser = Auth::user();
        $isSuperAdmin = $currentUser->isSuperAdmin();

        $query = CashReceipt::with(['customer', 'user']);
        $totalQuery = CashReceipt::query();

        // Scope to user if not Super Admin
        if (!$isSuperAdmin) {
            $query->where('user_id', $currentUser->id);
            $totalQuery->where('user_id', $currentUser->id);
        } elseif ($request->filled('user_id') && $request->user_id !== 'all') {
            $query->where('user_id', $request->user_id);
            $totalQuery->where('user_id', $request->user_id);
        }

        $todayStr = Carbon::today()->toDateString();
        $yesterdayStr = Carbon::yesterday()->toDateString();

        if ($search = $request->input('search')) {
            $searchFilter = function ($q) use ($search) {
                $q->where('voucher_no', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('name', 'like', "%{$search}%")
                         ->orWhere('owner_name', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                  });
            };
            $query->where($searchFilter);
            $totalQuery->where($searchFilter);
        }

        if ($customerId = $request->input('customer_id')) {
            $query->where('customer_id', $customerId);
            $totalQuery->where('customer_id', $customerId);
        }

        // Snapshot before date filtering so the "today" metrics stay independent.
        $metricsQuery = clone $totalQuery;

        // Custom date filters (if explicitly provided or via quick_date)
        if ($request->input('quick_date') === 'today') {
            $fromDate = $todayStr;
            $toDate = $todayStr;
        } elseif ($request->input('quick_date') === 'yesterday') {
            $fromDate = $yesterdayStr;
            $toDate = $yesterdayStr;
        } else {
            $fromDate = $request->input('from_date');
            $toDate = $request->input('to_date');
        }

        if ($fromDate) {
            $query->whereDate('payment_date', '>=', $fromDate);
            $totalQuery->whereDate('payment_date', '>=', $fromDate);
        }

        if ($toDate) {
            $query->whereDate('payment_date', '<=', $toDate);
            $totalQuery->whereDate('payment_date', '<=', $toDate);
        }

        return [$query, $totalQuery, $metricsQuery, $fromDate, $toDate, $todayStr, $yesterdayStr];
    }

    public function create(Request $request)
    {
        $customers = Customer::orderBy('name')->get();
        $nextVoucherNo = CashReceipt::generateNextVoucherNo();
        $today = Carbon::today()->format('Y-m-d');
        $selectedCustomerId = $request->input('customer_id');

        return view('receipts.create', compact('customers', 'nextVoucherNo', 'today', 'selectedCustomerId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'voucher_no' => 'required|string|unique:cash_receipts,voucher_no',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string|max:50',
            'notes' => 'nullable|string|max:500',
        ], [
            'customer_id.required' => 'Please select a customer.',
            'amount.min' => 'Payment amount must be greater than zero.',
        ]);

        $validated['user_id'] = Auth::id();

        $receipt = CashReceipt::create($validated);
        $customer = $receipt->customer;

        $remainingBalance = number_format($customer->balance_due, 2);

        if ($request->input('action') === 'save_and_print') {
            return redirect()->route('receipts.print', $receipt)
                ->with('success', "Payment {$receipt->voucher_no} (Rs. " . number_format($receipt->amount, 2) . ") recorded for {$customer->name}. Remaining Balance: Rs. {$remainingBalance}");
        }

        // Redirect back to customer's ledger or receipt index with clear remaining balance notification
        if ($request->input('redirect_to') === 'customer_ledger') {
            return redirect()->route('customers.ledger', $customer)
                ->with('success', "Cash Receipt {$receipt->voucher_no} of Rs. " . number_format($receipt->amount, 2) . " saved successfully. Remaining Customer Balance: Rs. {$remainingBalance}");
        }

        return redirect()->route('receipts.index')
            ->with('success', "Payment {$receipt->voucher_no} (Rs. " . number_format($receipt->amount, 2) . ") recorded for {$customer->name}. Remaining Balance: Rs. {$remainingBalance}");
    }

    public function show(CashReceipt $receipt)
    {
        $this->checkReceiptOwnership($receipt);

        $receipt->load(['customer', 'user']);
        $company = CompanyProfile::getActive();

        return view('receipts.show', compact('receipt', 'company'));
    }

    public function print(CashReceipt $receipt)
    {
        $this->checkReceiptOwnership($receipt);

        $receipt->load(['customer', 'user']);
        $company = CompanyProfile::getActive();

        return view('receipts.print', compact('receipt', 'company'));
    }

    public function edit(CashReceipt $receipt)
    {
        $this->checkReceiptOwnership($receipt);

        $customers = Customer::orderBy('name')->get();
        return view('receipts.edit', compact('receipt', 'customers'));
    }

    public function update(Request $request, CashReceipt $receipt)
    {
        $this->checkReceiptOwnership($receipt);

        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string|max:50',
            'notes' => 'nullable|string|max:500',
        ]);

        $receipt->update($validated);

        return redirect()->route('receipts.index')
            ->with('success', "Cash Receipt {$receipt->voucher_no} updated successfully.");
    }

    public function destroy(CashReceipt $receipt)
    {
        $this->checkReceiptOwnership($receipt);

        $voucherNo = $receipt->voucher_no;
        $receipt->delete();

        return redirect()->route('receipts.index')
            ->with('success', "Cash Receipt {$voucherNo} removed successfully.");
    }

    /**
     * Enforce ownership check: users only access their own vouchers.
     */
    protected function checkReceiptOwnership(CashReceipt $receipt): void
    {
        if (!Auth::user()->isSuperAdmin() && $receipt->user_id && $receipt->user_id != Auth::id()) {
            abort(403, 'Unauthorized access: You are only allowed to view and manage your own cash receipt vouchers.');
        }
    }
}
