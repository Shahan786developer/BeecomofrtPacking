<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'invoice_no',
        'bill_type',
        'customer_id',
        'invoice_date',
        'subtotal',
        'discount',
        'total_amount',
        'show_previous_balance',
        'previous_balance',
        'notes',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'subtotal' => 'float',
        'discount' => 'float',
        'total_amount' => 'float',
        'show_previous_balance' => 'boolean',
        'previous_balance' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(SaleDetail::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ReturnRecord::class);
    }

    public static function generateNextInvoiceNo(string $billType = 'bee_comfort'): string
    {
        $prefix = ($billType === 'china') ? 'CH-SIN-' : 'BC-SIN-';
        $invoices = static::where('invoice_no', 'like', $prefix . '%')
            ->pluck('invoice_no');

        $maxNum = 0;
        foreach ($invoices as $inv) {
            $numPart = substr($inv, strlen($prefix));
            if (is_numeric($numPart)) {
                $n = (int) $numPart;
                if ($n > $maxNum) {
                    $maxNum = $n;
                }
            }
        }

        $nextNum = $maxNum + 1;
        $formattedNum = str_pad((string) $nextNum, max(2, strlen((string) $nextNum)), '0', STR_PAD_LEFT);

        return $prefix . $formattedNum;
    }

    /**
     * Direct WhatsApp sharing link with invoice details and direct PDF link
     */
    public function getWhatsappShareUrlAttribute(): string
    {
        $customer = $this->customer;
        $phone = $customer?->clean_whatsapp_phone;
        $customerName = $customer?->name ?? 'Valued Customer';
        $invoiceDate = $this->invoice_date ? $this->invoice_date->format('d-M-Y') : date('d-M-Y');
        $totalAmount = number_format($this->total_amount, 2);
        $totalQty = $this->relationLoaded('details') ? $this->details->sum('quantity') : $this->details()->sum('quantity');

        $pdfUrl = route('sales.public_print', ['sale' => $this->id, 'pdf' => 1]);

        $message = "Assalam-o-Alaikum,\n"
                 . "*BEE COMFORT — Sales Invoice #{$this->invoice_no}*\n"
                 . "--------------------------------\n"
                 . "Customer: {$customerName}\n"
                 . "Date: {$invoiceDate}\n"
                 . "Quantity: {$totalQty} pcs\n"
                 . "Total Amount: Rs. {$totalAmount}\n"
                 . "--------------------------------\n"
                 . "View / Download Invoice PDF:\n"
                 . "{$pdfUrl}\n\n"
                 . "Thank you for your business!";

        if ($phone) {
            return "https://api.whatsapp.com/send?phone={$phone}&text=" . urlencode($message);
        }

        return "https://api.whatsapp.com/send?text=" . urlencode($message);
    }
}
