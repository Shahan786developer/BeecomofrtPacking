<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Color extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'color_code',
        'text_color',
        'sort_order',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Calculate optimal contrast text color (#ffffff or #000000) based on background hex code.
     */
    public static function calculateContrastTextColor(?string $hex): string
    {
        if (empty($hex)) {
            return '#ffffff';
        }

        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        if (strlen($hex) !== 6) {
            return '#ffffff';
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        // YIQ color luminance calculation formula
        $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;

        return ($yiq >= 150) ? '#000000' : '#ffffff';
    }

    /**
     * Retrieve all colors ordered for palette presentation.
     */
    public static function getAllOrdered(): Collection
    {
        return static::orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get();
    }
}
