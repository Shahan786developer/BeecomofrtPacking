<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'code',
        'owner_name',
        'phone',
        'phone_2',
        'phone_3',
        'phone_4',
        'email',
        'city',
        'address',
        'ntn',
        'strn',
        'credit_days',
        'credit_day',
        'is_default_dismissed',
        'default_dismissed_at',
    ];

    protected $casts = [
        'credit_days' => 'integer',
        'is_default_dismissed' => 'boolean',
        'default_dismissed_at' => 'datetime',
    ];

    /**
     * Customer codes are no longer entered by hand. Generate a stable,
     * unique code for every new customer so barcode labels and existing
     * code-based lookups keep working.
     */
    protected static function booted(): void
    {
        static::created(function (Customer $customer) {
            if (empty($customer->code)) {
                $customer->code = 'B' . str_pad((string) $customer->id, 3, '0', STR_PAD_LEFT);
                $customer->saveQuietly();
            }
        });
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getFormattedCodeAttribute(): string
    {
        return $this->code ?: ('B' . sprintf('%03d', $this->id));
    }

    public function getDisplayWithCodeAttribute(): string
    {
        if ($this->code && str_contains($this->name, "({$this->code})")) {
            return $this->name;
        }
        return "{$this->name} ({$this->formatted_code})";
    }

    public function getSearchDropdownLabelAttribute(): string
    {
        $details = array_filter([$this->owner_name, $this->city]);
        if (!empty($details)) {
            return "{$this->name} — " . implode(' • ', $details);
        }
        return $this->name;
    }

    /**
     * Clean phone number for WhatsApp direct link with Pakistan prefix 92
     */
    public function getCleanWhatsappPhoneAttribute(): ?string
    {
        $phone = $this->phone ?: ($this->phone_2 ?: ($this->phone_3 ?: $this->phone_4));
        if (!$phone) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', (string) $phone);
        if (empty($digits)) {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            $digits = '92' . substr($digits, 1);
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '3')) {
            $digits = '92' . $digits;
        }

        return $digits;
    }

    /**
     * Live previous balance from ledger
     * (total sales + JV debits minus total returns, cash receipts, and JV credits)
     */
    public function getPreviousBalance(): float
    {
        $debits = (float) $this->sales()->sum('total_amount') + (float) $this->journalVouchers()->where('type', 'debit')->sum('amount');
        $credits = (float) $this->returns()->sum('total_amount') + (float) $this->cashReceipts()->sum('amount') + (float) $this->journalVouchers()->where('type', 'credit')->sum('amount');
        return round($debits - $credits, 2);
    }

    public function saleOrders(): HasMany
    {
        return $this->hasMany(SaleOrder::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ReturnRecord::class);
    }

    public function cashReceipts(): HasMany
    {
        return $this->hasMany(CashReceipt::class);
    }

    public function journalVouchers(): HasMany
    {
        return $this->hasMany(JournalVoucher::class);
    }

    public function getTotalInvoicedAttribute(): float
    {
        $sales = (float) $this->sales()->sum('total_amount');
        $jvDebits = (float) $this->journalVouchers()->where('type', 'debit')->sum('amount');
        return round($sales + $jvDebits, 2);
    }

    public function getTotalReturnedAttribute(): float
    {
        return (float) $this->returns()->sum('total_amount');
    }

    public function getTotalPaidAttribute(): float
    {
        $paid = (float) $this->cashReceipts()->sum('amount');
        $jvCredits = (float) $this->journalVouchers()->where('type', 'credit')->sum('amount');
        return round($paid + $jvCredits, 2);
    }

    public function getBalanceDueAttribute(): float
    {
        $due = $this->total_invoiced - ($this->total_paid + $this->total_returned);
        return round(max(0, $due), 2);
    }

    public function getCreditDaysLabelAttribute(): string
    {
        return $this->credit_days ? "{$this->credit_days} Days" : 'None';
    }

    /**
     * Approximate days pending since oldest invoice
     */
    public function getPendingDaysAttribute(): int
    {
        $info = $this->getOldestUnpaidInvoiceInfo();
        return $info ? $info['days_elapsed'] : 0;
    }

    /**
     * FIFO Calculation of the oldest unpaid or partially paid invoice
     */
    public function getOldestUnpaidInvoiceInfo(): ?array
    {
        $totalInvoiced = $this->total_invoiced;
        $totalSettled = $this->total_paid + $this->total_returned;
        $due = round(max(0, $totalInvoiced - $totalSettled), 2);

        if ($due <= 0) {
            return null;
        }

        $remainingSettled = $totalSettled;
        $oldestUnpaid = null;
        $unpaidPortion = 0.0;

        $sales = $this->sales()->orderBy('invoice_date', 'asc')->orderBy('id', 'asc')->get();

        foreach ($sales as $sale) {
            $saleTotal = (float) $sale->total_amount;
            if ($remainingSettled >= $saleTotal) {
                $remainingSettled -= $saleTotal;
            } else {
                $oldestUnpaid = $sale;
                $unpaidPortion = round($saleTotal - $remainingSettled, 2);
                break;
            }
        }

        if (!$oldestUnpaid) {
            // Edge case: customer has positive balance due but no specific sales in table
            $date = $this->created_at ? Carbon::parse($this->created_at)->startOfDay() : now()->startOfDay();
            $calc = $this->calculateDueDateAndOverdue($date, (int)($this->credit_days ?: 0), $this->credit_day);

            return [
                'sale' => null,
                'invoice_no' => 'Opening / Prior Balance',
                'invoice_date' => $date,
                'invoice_amount' => $due,
                'unpaid_portion' => $due,
                'total_balance_due' => $due,
                'days_elapsed' => $calc['days_elapsed'],
                'credit_days' => $calc['credit_days'],
                'credit_day' => $calc['credit_day'],
                'due_date' => $calc['due_date'],
                'is_overdue' => $calc['is_overdue'],
                'overdue_days' => $calc['overdue_days'],
            ];
        }

        $invoiceDate = $oldestUnpaid->invoice_date ? Carbon::parse($oldestUnpaid->invoice_date)->startOfDay() : Carbon::parse($oldestUnpaid->created_at)->startOfDay();
        $calc = $this->calculateDueDateAndOverdue($invoiceDate, (int)($this->credit_days ?: 0), $this->credit_day);

        return [
            'sale' => $oldestUnpaid,
            'invoice_no' => $oldestUnpaid->invoice_no,
            'invoice_date' => $invoiceDate,
            'invoice_amount' => (float) $oldestUnpaid->total_amount,
            'unpaid_portion' => $unpaidPortion,
            'total_balance_due' => $due,
            'days_elapsed' => $calc['days_elapsed'],
            'credit_days' => $calc['credit_days'],
            'credit_day' => $calc['credit_day'],
            'due_date' => $calc['due_date'],
            'is_overdue' => $calc['is_overdue'],
            'overdue_days' => $calc['overdue_days'],
        ];
    }

    /**
     * Calculate Due Date and Overdue status
     * If credit_day is set, due date is the specified day of week on or after invoice_date + credit_days.
     * The customer becomes overdue only after that entire day has finished (past 12:00 AM midnight).
     */
    public function calculateDueDateAndOverdue(Carbon|string $startDate, ?int $creditDays = null, ?string $creditDay = null): array
    {
        $startDate = is_string($startDate) ? Carbon::parse($startDate)->startOfDay() : (clone $startDate)->startOfDay();
        $creditDays = $creditDays !== null ? $creditDays : (int)($this->credit_days ?: 0);
        $creditDay = $creditDay !== null ? $creditDay : $this->credit_day;

        $daysElapsed = (int) $startDate->diffInDays(now()->startOfDay());
        $dueDate = null;
        $isOverdue = false;
        $overdueDays = 0;

        if ($creditDays > 0) {
            $baseDueDate = (clone $startDate)->addDays($creditDays);
            $normalizedDay = $creditDay ? ucfirst(strtolower(trim($creditDay))) : null;

            if ($normalizedDay && in_array($normalizedDay, ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'])) {
                if ($baseDueDate->format('l') === $normalizedDay) {
                    $dueDate = $baseDueDate;
                } else {
                    $dueDate = (clone $baseDueDate)->next($normalizedDay);
                }
            } else {
                $dueDate = $baseDueDate;
            }

            if (!$this->is_default_dismissed && $dueDate) {
                // Must pass the entire day: once 12:00 AM midnight arrives (new day begins), now()->startOfDay() > dueDate->startOfDay()
                if (now()->startOfDay()->gt($dueDate->startOfDay())) {
                    $isOverdue = true;
                    $overdueDays = (int) $dueDate->startOfDay()->diffInDays(now()->startOfDay());
                }
            }
        }

        return [
            'days_elapsed' => $daysElapsed,
            'credit_days' => $creditDays,
            'credit_day' => $creditDay,
            'due_date' => $dueDate,
            'is_overdue' => $isOverdue,
            'overdue_days' => $overdueDays,
        ];
    }

    /**
     * Is this customer in the Default List?
     * (Has credit_days, has balance_due > 0, not dismissed, and due date has fully passed)
     */
    public function isDefaulter(): bool
    {
        if ($this->is_default_dismissed) {
            return false;
        }

        if (empty($this->credit_days) || (int)$this->credit_days <= 0) {
            return false;
        }

        $info = $this->getOldestUnpaidInvoiceInfo();
        return $info !== null && $info['is_overdue'] === true;
    }
}

