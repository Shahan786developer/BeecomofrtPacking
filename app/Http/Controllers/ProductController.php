<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Dozen;
use App\Models\PricingRule;
use App\Models\Product;
use App\Models\Sku;
use App\Models\StockMovement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['category', 'dozen', 'pricingRule', 'sku']);

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('product_code', 'like', "%{$search}%")
                  ->orWhere('sku_code', 'like', "%{$search}%")
                  ->orWhere('bill_no', 'like', "%{$search}%")
                  ->orWhereHas('category', function ($catQ) use ($search) {
                      $catQ->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Parent Category filter
        if ($parentCategory = $request->input('parent_category')) {
            $query->where('parent_category', $parentCategory);
        }

        // Category filter
        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        // Stock status filter
        $stockStatus = $request->input('stock_status');
        if ($stockStatus === 'in_stock') {
            $query->where('stock_quantity', '>', 0);
        } elseif ($stockStatus === 'zero') {
            $query->where('stock_quantity', 0);
        } elseif ($stockStatus === 'negative') {
            $query->where('stock_quantity', '<', 0);
        } elseif ($stockStatus === 'depleted_month') {
            $query->where('stock_quantity', '<=', 0)
                  ->whereNotNull('zero_stock_date')
                  ->where('zero_stock_date', '<=', Carbon::now()->subMonth());
        }

        $products = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('products.index', compact('products', 'categories'));
    }

    public function create(Request $request)
    {
        $rawType = $request->query('type', $request->query('parent_category', 'bee_comfort'));
        $activeType = (strtolower(str_replace([' ', '_'], '', $rawType)) === 'china') ? 'China' : 'Bee Comfort';

        $parentCategories = ['Bee Comfort', 'China'];
        $categories = Category::orderBy('name')->get();
        $defaultCategory = Category::where('is_default', true)->first();
        $dozens = Dozen::orderBy('quantity')->get();
        $defaultDozen = Dozen::where('is_default', true)->first() ?? Dozen::where('quantity', 12)->first();

        // All pricing rules (Percentage & Category-based)
        $pricingRules = PricingRule::with('category')->orderBy('name')->get();
        $defaultPricingRule = PricingRule::where('is_default', true)->first() ?? $pricingRules->first();

        // Generate next preview 7-digit SKU for China form
        $previewSku = Sku::generateNextUniqueCode();

        return view('products.create', compact(
            'activeType',
            'parentCategories',
            'categories',
            'defaultCategory',
            'dozens',
            'defaultDozen',
            'pricingRules',
            'defaultPricingRule',
            'previewSku'
        ));
    }

    public function store(Request $request)
    {
        $parentCat = $request->input('parent_category', 'Bee Comfort');
        $isChina = ($parentCat === 'China');

        if ($isChina) {
            $rules = [
                'bill_no' => 'nullable|string|max:100',
                'parent_category' => 'required|string|in:Bee Comfort,China',
                'category_id' => 'required|exists:categories,id',
                'dozen_id' => 'required|exists:dozens,id',
                'product_code' => 'required|string|max:50',
                'sku_code' => 'nullable|string|max:50|unique:products,sku_code',
                'quantity' => 'required|integer',
                'actual_price' => 'required|numeric|min:0',
                'pricing_rule_id' => 'required|exists:pricing_rules,id',
                'selling_price' => 'nullable|numeric|min:0',
                'is_default_sale_order' => 'nullable|boolean',
            ];

            $messages = [
                'parent_category.required' => 'Please select a parent category (Bee Comfort or China).',
                'category_id.required' => 'Please select a product category.',
                'dozen_id.required' => 'Please select a dozen unit.',
                'product_code.required' => 'Product Code is required (e.g. AA-01).',
                'sku_code.unique' => 'This SKU Code is already assigned to another product.',
                'quantity.required' => 'Initial stock quantity is required.',
                'actual_price.required' => 'Actual Purchase Price is required for China products.',
                'pricing_rule_id.required' => 'Please select a pricing rule for China products.',
            ];
        } else {
            // Bee Comfort: simple product title, no dozen, no product code, pricing configuration
            $rules = [
                'bill_no' => 'nullable|string|max:100',
                'parent_category' => 'required|string|in:Bee Comfort,China',
                'product_title' => 'nullable|string|max:255',
                'category_id' => 'nullable|exists:categories,id',
                'dozen_id' => 'nullable|exists:dozens,id',
                'product_code' => 'nullable|string|max:50',
                'sku_code' => 'nullable|string|max:50|unique:products,sku_code',
                'quantity' => 'required|integer',
                'actual_price' => 'nullable|numeric|min:0',
                'pricing_rule_id' => 'nullable|exists:pricing_rules,id',
                'selling_price' => 'nullable|numeric|min:0',
                'is_default_sale_order' => 'nullable|boolean',
            ];

            if (!$request->filled('category_id') && !$request->filled('product_title')) {
                $rules['product_title'] = 'required|string|max:255';
            }

            $messages = [
                'parent_category.required' => 'Please select a parent category.',
                'product_title.required' => 'Product Title is required.',
                'category_id.required' => 'Please select a product category.',
                'sku_code.unique' => 'This SKU Code is already assigned to another product.',
                'quantity.required' => 'Initial stock quantity is required.',
            ];
        }

        $validated = $request->validate($rules, $messages);

        $defaultSaleOrder = !$isChina && $request->boolean('is_default_sale_order');

        $product = DB::transaction(function () use ($validated, $request, $isChina, $defaultSaleOrder) {
            // Only one Bee Comfort article can be the default on new sale orders.
            if ($defaultSaleOrder) {
                Product::query()->update(['is_default_sale_order' => false]);
            }

            // SKU handling: Allocate unique 7-digit SKU or use custom entered SKU
            if (!empty($validated['sku_code'])) {
                $customSku = trim($validated['sku_code']);
                $sku = Sku::firstOrCreate(['sku_code' => $customSku]);
            } else {
                $sku = Sku::allocate();
            }

            // Selling price and pricing rule handling
            $actualPrice = null;
            $pricingRuleId = null;
            $sellingPrice = null;

            if ($request->filled('actual_price')) {
                $actualPrice = (float) $request->input('actual_price');
                $pricingRuleId = !empty($validated['pricing_rule_id']) ? $validated['pricing_rule_id'] : null;

                if ($pricingRuleId) {
                    $pricingRule = PricingRule::find($pricingRuleId);
                    if ($request->filled('selling_price') && is_numeric($request->input('selling_price'))) {
                        $sellingPrice = (float) $request->input('selling_price');
                    } elseif ($pricingRule) {
                        $sellingPrice = $pricingRule->calculateSellingPrice($actualPrice);
                    }
                } elseif ($request->filled('selling_price') && is_numeric($request->input('selling_price'))) {
                    $sellingPrice = (float) $request->input('selling_price');
                }
            } elseif ($request->filled('selling_price') && is_numeric($request->input('selling_price'))) {
                $sellingPrice = (float) $request->input('selling_price');
            }

            // Category & classification handling
            if (!$isChina && $request->filled('product_title')) {
                $category = Category::firstOrCreate(['name' => trim($request->input('product_title'))]);
                $categoryId = $category->id;
                $dozenId = null;
                $productCode = null;
            } else {
                $categoryId = $validated['category_id'] ?? null;
                $dozenId = $validated['dozen_id'] ?? null;
                $productCode = !empty($validated['product_code']) ? strtoupper(trim($validated['product_code'])) : null;
            }

            $initialQty = (int) $validated['quantity'];
            $zeroDate = null;
            if ($initialQty <= 0) {
                $zeroDate = Carbon::now();
            }

            $product = Product::create([
                'bill_no' => !empty($validated['bill_no']) ? trim($validated['bill_no']) : null,
                'parent_category' => $validated['parent_category'],
                'category_id' => $categoryId,
                'dozen_id' => $dozenId,
                'product_code' => $productCode,
                'sku_id' => $sku->id,
                'sku_code' => $sku->sku_code,
                'actual_price' => $actualPrice,
                'pricing_rule_id' => $pricingRuleId,
                'selling_price' => $sellingPrice,
                'stock_quantity' => $initialQty,
                'zero_stock_date' => $zeroDate,
                'is_default_sale_order' => $defaultSaleOrder,
            ]);

            // Record initial stock movement
            StockMovement::create([
                'product_id' => $product->id,
                'type' => 'initial',
                'quantity_change' => $initialQty,
                'previous_stock' => 0,
                'new_stock' => $initialQty,
                'reference_id' => $product->id,
                'reference_type' => Product::class,
                'notes' => 'Registered with initial stock' . ($product->bill_no ? ' from Bill #' . $product->bill_no : ''),
            ]);

            return $product;
        });

        $successMsg = "Product '{$product->title}' (SKU: {$product->sku_code}) registered successfully.";
        if ($isChina && $product->selling_price) {
            $successMsg .= " Selling price: Rs. " . number_format($product->selling_price, 2) . ".";
        }

        return redirect()->route('products.index')
            ->with('success', $successMsg);
    }

    public function show(Product $product)
    {
        $product->load(['category', 'dozen', 'pricingRule', 'sku', 'stockMovements' => function ($q) {
            $q->with('customer')->latest()->take(25);
        }]);

        return view('products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $parentCategories = ['Bee Comfort', 'China'];
        $categories = Category::orderBy('name')->get();
        $dozens = Dozen::orderBy('quantity')->get();
        $pricingRules = PricingRule::with('category')->orderBy('name')->get();

        return view('products.edit', compact('product', 'parentCategories', 'categories', 'dozens', 'pricingRules'));
    }

    public function update(Request $request, Product $product)
    {
        $parentCat = $request->input('parent_category', $product->parent_category);
        $isChina = ($parentCat === 'China');

        if ($isChina) {
            $rules = [
                'bill_no' => 'nullable|string|max:100',
                'parent_category' => 'required|string|in:Bee Comfort,China',
                'category_id' => 'required|exists:categories,id',
                'dozen_id' => 'required|exists:dozens,id',
                'product_code' => 'required|string|max:50',
                'sku_code' => 'required|string|max:50|unique:products,sku_code,' . $product->id,
                'stock_quantity' => 'nullable|integer',
                'actual_price' => 'required|numeric|min:0',
                'pricing_rule_id' => 'required|exists:pricing_rules,id',
                'selling_price' => 'nullable|numeric|min:0',
                'is_default_sale_order' => 'nullable|boolean',
            ];

            $messages = [
                'parent_category.required' => 'Please select a parent category.',
                'category_id.required' => 'Please select a category.',
                'dozen_id.required' => 'Please select a dozen unit.',
                'product_code.required' => 'Product Code is required.',
                'sku_code.required' => 'SKU Code is required.',
                'actual_price.required' => 'Actual Purchase Price is required for China products.',
                'pricing_rule_id.required' => 'Please select a pricing rule for China products.',
            ];
        } else {
            // Bee Comfort: simple product title, optional dozen/code, pricing configuration
            $rules = [
                'bill_no' => 'nullable|string|max:100',
                'parent_category' => 'required|string|in:Bee Comfort,China',
                'product_title' => 'nullable|string|max:255',
                'category_id' => 'nullable|exists:categories,id',
                'dozen_id' => 'nullable|exists:dozens,id',
                'product_code' => 'nullable|string|max:50',
                'sku_code' => 'required|string|max:50|unique:products,sku_code,' . $product->id,
                'stock_quantity' => 'nullable|integer',
                'actual_price' => 'nullable|numeric|min:0',
                'pricing_rule_id' => 'nullable|exists:pricing_rules,id',
                'selling_price' => 'nullable|numeric|min:0',
                'is_default_sale_order' => 'nullable|boolean',
            ];

            if (!$request->filled('category_id') && !$request->filled('product_title')) {
                $rules['product_title'] = 'required|string|max:255';
            }

            $messages = [
                'parent_category.required' => 'Please select a parent category.',
                'product_title.required' => 'Product Title is required.',
                'sku_code.required' => 'SKU Code is required.',
            ];
        }

        $validated = $request->validate($rules, $messages);

        $defaultSaleOrder = !$isChina && $request->boolean('is_default_sale_order');

        DB::transaction(function () use ($validated, $request, $product, $isChina, $defaultSaleOrder) {
            if ($defaultSaleOrder) {
                Product::query()->where('id', '!=', $product->id)
                    ->update(['is_default_sale_order' => false]);
            }

            $actualPrice = null;
            $pricingRuleId = null;
            $sellingPrice = null;

            if ($request->filled('actual_price')) {
                $actualPrice = (float) $request->input('actual_price');
                $pricingRuleId = !empty($validated['pricing_rule_id']) ? $validated['pricing_rule_id'] : null;

                if ($pricingRuleId) {
                    $pricingRule = PricingRule::find($pricingRuleId);
                    if ($request->filled('selling_price') && is_numeric($request->input('selling_price'))) {
                        $sellingPrice = (float) $request->input('selling_price');
                    } elseif ($pricingRule) {
                        $sellingPrice = $pricingRule->calculateSellingPrice($actualPrice);
                    }
                } elseif ($request->filled('selling_price') && is_numeric($request->input('selling_price'))) {
                    $sellingPrice = (float) $request->input('selling_price');
                }
            } elseif ($request->filled('selling_price') && is_numeric($request->input('selling_price'))) {
                $sellingPrice = (float) $request->input('selling_price');
            }

            // Category & classification handling
            if (!$isChina && $request->filled('product_title')) {
                $category = Category::firstOrCreate(['name' => trim($request->input('product_title'))]);
                $categoryId = $category->id;
                $dozenId = null;
                $productCode = null;
            } else {
                $categoryId = $request->input('category_id', $product->category_id);
                $dozenId = $request->input('dozen_id', $product->dozen_id);
                $productCode = $request->filled('product_code') ? strtoupper(trim($request->input('product_code'))) : $product->product_code;
            }

            $newSku = trim($validated['sku_code']);
            $skuId = $product->sku_id;
            if ($newSku !== $product->sku_code) {
                $sku = Sku::firstOrCreate(['sku_code' => $newSku]);
                $skuId = $sku->id;
            }

            $oldStock = (int) $product->stock_quantity;
            $newStock = array_key_exists('stock_quantity', $validated) && !is_null($validated['stock_quantity'])
                ? (int) $validated['stock_quantity']
                : $oldStock;
            $stockDiff = $newStock - $oldStock;

            // Zero stock tracking
            $zeroDate = $product->zero_stock_date;
            if ($newStock <= 0) {
                if (is_null($zeroDate)) {
                    $zeroDate = Carbon::now();
                }
            } else {
                $zeroDate = null;
            }

            $product->update([
                'bill_no' => !empty($validated['bill_no']) ? trim($validated['bill_no']) : null,
                'parent_category' => $validated['parent_category'],
                'category_id' => $categoryId,
                'dozen_id' => $dozenId,
                'product_code' => $productCode,
                'sku_id' => $skuId,
                'sku_code' => $newSku,
                'actual_price' => $actualPrice,
                'pricing_rule_id' => $pricingRuleId,
                'selling_price' => $sellingPrice,
                'stock_quantity' => $newStock,
                'zero_stock_date' => $zeroDate,
                'is_default_sale_order' => $defaultSaleOrder,
            ]);

            // If stock quantity was changed, log an adjustment movement
            if ($stockDiff !== 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => 'adjustment',
                    'quantity_change' => $stockDiff,
                    'previous_stock' => $oldStock,
                    'new_stock' => $newStock,
                    'reference_id' => $product->id,
                    'reference_type' => Product::class,
                    'notes' => "Manual stock edit from {$oldStock} to {$newStock} units",
                ]);
            }
        });

        return redirect()->route('products.index')
            ->with('success', "Product '{$product->title}' updated successfully.");
    }

    /**
     * Mark a Bee Comfort product as the default article on new sale orders.
     */
    public function setDefaultSaleOrder(Product $product)
    {
        if ($product->parent_category !== 'Bee Comfort') {
            return back()->with('error', 'Only Bee Comfort products can be selected as the default sale-order article.');
        }

        DB::transaction(function () use ($product) {
            Product::query()->where('id', '!=', $product->id)
                ->update(['is_default_sale_order' => false]);

            $product->update(['is_default_sale_order' => true]);
        });

        return back()->with('success', "Product '{$product->title}' will now be selected by default on new sale orders.");
    }

    public function movements(Product $product)
    {
        $movements = $product->stockMovements()->with('customer')->latest()->paginate(20);
        return view('products.movements', compact('product', 'movements'));
    }
}
