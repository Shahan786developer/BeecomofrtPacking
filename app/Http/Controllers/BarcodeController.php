<?php

namespace App\Http\Controllers;

use App\Models\BarcodeConfiguration;
use App\Models\BarcodeDescription;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BarcodeController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with(['category', 'dozen', 'sku'])
            ->orderBy('product_code')
            ->get();

        $config = BarcodeConfiguration::getActive();

        // Optional preselected product
        $selectedProduct = null;
        if ($request->has('product_id')) {
            $selectedProduct = Product::with(['category', 'dozen', 'sku'])->find($request->product_id);
        }

        return view('barcode.index', compact(
            'products',
            'config',
            'selectedProduct'
        ));
    }

    public function print(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1|max:1000',
        ]);

        $product = Product::with(['category', 'dozen', 'sku'])->findOrFail($validated['product_id']);
        $config = BarcodeConfiguration::getActive();
        $quantity = (int) $validated['quantity'];

        // Second line combined text: [Category Name] [Product Code] -> e.g. "Silk Touch AA-01"
        $secondLine = trim($product->category->name . ' ' . $product->product_code);

        return view('barcode.print', compact('product', 'secondLine', 'config', 'quantity'));
    }

    public function customerIndex(Request $request)
    {
        $customers = Customer::orderBy('name')->get();
        $config = BarcodeConfiguration::getActive();

        $selectedCustomer = null;
        if ($request->filled('customer_id')) {
            $selectedCustomer = Customer::find($request->customer_id);
        }

        return view('barcode.customer', compact('customers', 'config', 'selectedCustomer'));
    }

    public function customerPrint(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'quantity' => 'required|integer|min:1|max:1000',
            'barcode_code' => 'nullable|string|max:50',
            'show_row1' => 'nullable|boolean',
            'show_row2' => 'nullable|boolean',
            'show_row3' => 'nullable|boolean',
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);
        $config = BarcodeConfiguration::getActive();
        $quantity = (int) $validated['quantity'];
        $barcodeCode = !empty($validated['barcode_code']) ? trim($validated['barcode_code']) : $customer->formatted_code;
        $showRow1 = $request->boolean('show_row1');
        $showRow2 = $request->boolean('show_row2');
        $showRow3 = $request->boolean('show_row3');

        return view('barcode.customer_print', compact(
            'customer',
            'config',
            'quantity',
            'barcodeCode',
            'showRow1',
            'showRow2',
            'showRow3'
        ));
    }

    public function settings()
    {
        $config = BarcodeConfiguration::getActive();

        return view('barcode.settings', compact('config'));
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'brand_name' => 'required|string|max:100',
            'label_width_mm' => 'required|numeric|min:10|max:100',
            'label_height_mm' => 'required|numeric|min:10|max:100',
            'barcode_type' => 'required|string|max:50',
            'font_size' => 'required|integer|min:6|max:18',
            'font_family' => 'required|string|max:100',
            'text_align' => 'required|string|in:center,left,right',
            'rotation' => 'required|integer|in:0,90,180,270',
            'auto_resize' => 'nullable|boolean',
        ]);

        $config = BarcodeConfiguration::getActive();
        $config->update([
            'brand_name' => $validated['brand_name'],
            'label_width_mm' => $validated['label_width_mm'],
            'label_height_mm' => $validated['label_height_mm'],
            'barcode_type' => $validated['barcode_type'],
            'font_size' => $validated['font_size'],
            'font_family' => $validated['font_family'],
            'text_align' => $validated['text_align'],
            'rotation' => $validated['rotation'],
            'auto_resize' => $request->boolean('auto_resize'),
        ]);

        return redirect()->route('barcode.settings')
            ->with('success', 'Thermal Barcode Configuration updated successfully.');
    }

    public function storeDescription(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50|unique:barcode_descriptions,name',
            'is_default' => 'nullable|boolean',
        ]);

        $isDefault = $request->boolean('is_default');

        DB::transaction(function () use ($validated, $isDefault) {
            if ($isDefault) {
                BarcodeDescription::where('is_default', true)->update(['is_default' => false]);
            }

            $desc = BarcodeDescription::create([
                'name' => strtoupper(trim($validated['name'])),
                'is_default' => $isDefault,
            ]);

            if ($isDefault) {
                $config = BarcodeConfiguration::getActive();
                $config->update(['default_description_id' => $desc->id]);
            }
        });

        return redirect()->route('barcode.settings')
            ->with('success', "Second-line description '{$validated['name']}' added successfully.");
    }

    public function setDefaultDescription(BarcodeDescription $description)
    {
        DB::transaction(function () use ($description) {
            BarcodeDescription::where('is_default', true)->update(['is_default' => false]);
            $description->update(['is_default' => true]);

            $config = BarcodeConfiguration::getActive();
            $config->update(['default_description_id' => $description->id]);
        });

        return redirect()->route('barcode.settings')
            ->with('success', "'{$description->name}' is now set as the default second-line description.");
    }

    public function destroyDescription(BarcodeDescription $description)
    {
        $description->delete();

        return redirect()->route('barcode.settings')
            ->with('success', 'Barcode description removed successfully.');
    }
}
