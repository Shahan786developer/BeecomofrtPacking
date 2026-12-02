<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PricingRule;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Sku;
use Illuminate\Http\Request;

class ApiController extends Controller
{
    /**
     * Preview next unique 7-digit SKU
     */
    public function generateSku()
    {
        $code = Sku::generateNextUniqueCode();
        return response()->json([
            'sku' => $code,
            'length' => strlen($code),
        ]);
    }

    /**
     * Calculate selling price dynamically
     * Formula: Selling Price = CEILING((Actual Price * (1 + Percentage / 100)) / 10) * 10
     */
    public function calculateSellingPrice(Request $request)
    {
        $actualPrice = (float) $request->input('actual_price', 0);
        $pricingRuleId = $request->input('pricing_rule_id');

        if (!$pricingRuleId) {
            return response()->json([
                'selling_price' => 0.0,
                'percentage' => 0,
            ]);
        }

        $rule = PricingRule::find($pricingRuleId);
        if (!$rule) {
            return response()->json([
                'selling_price' => 0.0,
                'percentage' => 0,
            ]);
        }

        $sellingPrice = $rule->calculateSellingPrice($actualPrice);

        return response()->json([
            'actual_price' => $actualPrice,
            'percentage' => (float) $rule->percentage,
            'rule_name' => $rule->name,
            'selling_price' => $sellingPrice,
            'formula' => "CEIL(({$actualPrice} * (1 + {$rule->percentage}/100)) / 10) * 10 = {$sellingPrice}",
        ]);
    }

    /**
     * Scan / search product by 7-digit SKU
     */
    public function getProductBySku(Request $request, string $sku)
    {
        $cleanSku = trim($sku);

        $product = Product::with(['category', 'dozen', 'sku'])
            ->where(function ($q) use ($cleanSku) {
                $q->where('sku_code', $cleanSku)
                  ->orWhere('product_code', $cleanSku);

                if (is_numeric($cleanSku)) {
                    $padded = str_pad($cleanSku, 7, '0', STR_PAD_LEFT);
                    $q->orWhere('sku_code', $padded);
                }
            })
            ->first();

        if (!$product) {
            return response()->json([
                'found' => false,
                'message' => "No product found with SKU or Code '{$sku}'.",
            ], 404);
        }

        $parentCat = $product->parent_category ?? 'Bee Comfort';
        $normalizedParent = strtolower(str_replace(' ', '', $parentCat)) === 'china' ? 'china' : 'bee_comfort';

        $expectedBillType = $request->input('bill_type');
        if ($expectedBillType && in_array($expectedBillType, ['bee_comfort', 'china'])) {
            if ($expectedBillType !== $normalizedParent) {
                return response()->json([
                    'found' => true,
                    'mismatch' => true,
                    'product_bill_type' => $normalizedParent,
                    'parent_category' => $parentCat,
                    'title' => $product->title,
                    'message' => "Product '{$product->title}' belongs to {$parentCat} catalog and cannot be added to a " . ($expectedBillType === 'china' ? 'China' : 'Bee Comfort') . " bill.",
                ]);
            }
        }

        return response()->json([
            'found' => true,
            'mismatch' => false,
            'id' => $product->id,
            'sku_code' => $product->sku_code,
            'product_code' => $product->product_code,
            'category_name' => $product->category->name,
            'dozen_label' => $product->dozen?->label ?? '',
            'parent_category' => $parentCat,
            'title' => $product->title, // Dynamic combined title e.g. "Comfort Fit (12 pieces) AA-01"
            'selling_price' => (float) $product->selling_price,
            'stock_quantity' => $product->stock_quantity,
        ]);
    }

    /**
     * Fetch items for an invoice to populate Return form
     */
    public function getSaleItems(int $saleId)
    {
        $sale = Sale::with(['customer', 'details' => function ($q) {
            $q->with(['product.category', 'product.dozen']);
        }])->find($saleId);

        if (!$sale) {
            return response()->json(['found' => false, 'message' => 'Sale invoice not found.'], 404);
        }

        $items = $sale->details->map(function ($detail) {
            return [
                'sale_detail_id' => $detail->id,
                'product_id' => $detail->product_id,
                'sku_code' => $detail->sku_code,
                'product_title' => $detail->product_title,
                'unit_price' => (float) $detail->unit_price,
                'quantity_sold' => (int) $detail->quantity,
                'returned_quantity' => (int) $detail->returned_quantity,
                'eligible_quantity' => $detail->eligible_return_quantity,
            ];
        });

        return response()->json([
            'found' => true,
            'sale_id' => $sale->id,
            'invoice_no' => $sale->invoice_no,
            'customer_name' => $sale->customer->name,
            'invoice_date' => $sale->invoice_date->format('Y-m-d'),
            'items' => $items,
        ]);
    }

    /**
     * Live customer lookup for every customer picker in the application.
     * Returns {value, text} pairs that TomSelect can consume directly.
     */
    public function searchCustomers(Request $request)
    {
        $term = trim((string) $request->input('q', $request->input('search', '')));
        $user = $request->user();

        $query = Customer::query();

        if ($user && !$user->isSuperAdmin()) {
            $query->where('user_id', $user->id);
        }

        if ($term !== '') {
            $like = '%' . $term . '%';

            $query->where(function ($q) use ($like, $term) {
                $q->where('name', 'like', $like)
                  ->orWhere('code', 'like', $like)
                  ->orWhere('owner_name', 'like', $like)
                  ->orWhere('phone', 'like', $like)
                  ->orWhere('phone_2', 'like', $like)
                  ->orWhere('phone_3', 'like', $like)
                  ->orWhere('phone_4', 'like', $like)
                  ->orWhere('email', 'like', $like)
                  ->orWhere('city', 'like', $like)
                  ->orWhere('address', 'like', $like)
                  ->orWhere('ntn', 'like', $like)
                  ->orWhere('strn', 'like', $like);

                // Allow generated codes such as B001 even when code is null.
                if (preg_match('/^b?0*(\d+)$/i', $term, $matches)) {
                    $q->orWhere('id', (int) $matches[1]);
                }
            });
        }

        $results = $query->orderBy('name')
            ->limit(30)
            ->get()
            ->map(function (Customer $customer) {
                $search = implode(' ', array_filter([
                    $customer->name,
                    $customer->owner_name,
                    $customer->city,
                    $customer->formatted_code,
                    $customer->phone,
                    $customer->phone_2,
                    $customer->phone_3,
                    $customer->phone_4,
                    $customer->email,
                    $customer->ntn,
                    $customer->strn,
                    $customer->address,
                ]));

                return [
                    'value' => (string) $customer->id,
                    'text' => $customer->search_dropdown_label,
                    'code' => (string) $customer->formatted_code,
                    'phone' => (string) $customer->phone,
                    'owner_name' => (string) $customer->owner_name,
                    'city' => (string) $customer->city,
                    'search' => $search,
                ];
            })
            ->values();

        return response()->json(['results' => $results]);
    }

    /**
     * Get live customer balance from ledger
     */
    public function getCustomerBalance(Customer $customer)
    {
        $balance = $customer->getPreviousBalance();
        return response()->json([
            'found' => true,
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'owner_name' => $customer->owner_name,
            'city' => $customer->city,
            'phone' => $customer->phone,
            'previous_balance' => (float) $balance,
            'balance' => (float) $balance,
            'formatted_balance' => number_format($balance, 2),
        ]);
    }
}
