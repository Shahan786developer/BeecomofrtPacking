<?php

namespace App\Http\Controllers;

use App\Models\Color;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ColorController extends Controller
{
    /**
     * Return list of active colors (useful for AJAX palette re-rendering).
     */
    public function index(): JsonResponse
    {
        $colors = Color::getAllOrdered();
        return response()->json([
            'success' => true,
            'colors' => $colors,
        ]);
    }

    /**
     * Store a newly created color in storage.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:64|unique:colors,name',
            'color_code' => ['required', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/i'],
            'text_color' => ['nullable', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/i'],
        ], [
            'name.unique' => 'This color name has already been registered.',
            'color_code.regex' => 'Please provide a valid hexadecimal color code (e.g. #3b82f6).',
        ]);

        $hexCode = $validated['color_code'];
        $textColor = !empty($validated['text_color'])
            ? $validated['text_color']
            : Color::calculateContrastTextColor($hexCode);

        $maxSort = Color::max('sort_order') ?? 0;

        $color = Color::create([
            'name' => trim($validated['name']),
            'color_code' => $hexCode,
            'text_color' => $textColor,
            'sort_order' => $maxSort + 1,
            'is_default' => false,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Color "' . $color->name . '" registered successfully.',
                'color' => $color,
            ]);
        }

        return redirect()->back()->with('success', 'Color "' . $color->name . '" registered successfully.');
    }

    /**
     * Update an existing color in storage.
     */
    public function update(Request $request, Color $color): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:64|unique:colors,name,' . $color->id,
            'color_code' => ['required', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/i'],
            'text_color' => ['nullable', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/i'],
        ], [
            'name.unique' => 'This color name has already been registered.',
            'color_code.regex' => 'Please provide a valid hexadecimal color code (e.g. #3b82f6).',
        ]);

        $hexCode = $validated['color_code'];
        $textColor = !empty($validated['text_color'])
            ? $validated['text_color']
            : Color::calculateContrastTextColor($hexCode);

        $color->update([
            'name' => trim($validated['name']),
            'color_code' => $hexCode,
            'text_color' => $textColor,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Color "' . $color->name . '" updated successfully.',
                'color' => $color,
            ]);
        }

        return redirect()->back()->with('success', 'Color "' . $color->name . '" updated successfully.');
    }

    /**
     * Remove the specified color from storage.
     */
    public function destroy(Request $request, Color $color): JsonResponse|RedirectResponse
    {
        $colorName = $color->name;
        $color->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Color "' . $colorName . '" removed successfully.',
            ]);
        }

        return redirect()->back()->with('success', 'Color "' . $colorName . '" removed successfully.');
    }
}
