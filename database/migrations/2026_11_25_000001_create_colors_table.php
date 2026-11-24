<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('colors')) {
            Schema::create('colors', function (Blueprint $table) {
                $table->id();
                $table->string('name', 64)->unique();
                $table->string('color_code', 20)->default('#0d9488'); // Hex color code
                $table->string('text_color', 20)->default('#ffffff'); // Contrast text color (#000000 or #ffffff)
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_default')->default(false);
                $table->timestamps();
            });
        }

        // Default palette of 18 standard wholesale packaging colors
        $defaults = [
            ['name' => 'Black',         'color_code' => '#000000', 'text_color' => '#ffffff'],
            ['name' => 'Skin',          'color_code' => '#d8b18a', 'text_color' => '#000000'],
            ['name' => 'White',         'color_code' => '#ffffff', 'text_color' => '#000000'],
            ['name' => 'Mehroon',       'color_code' => '#800000', 'text_color' => '#ffffff'],
            ['name' => 'Baby Pink',     'color_code' => '#f4c2c2', 'text_color' => '#000000'],
            ['name' => 'Grey',          'color_code' => '#6b7280', 'text_color' => '#ffffff'],
            ['name' => 'Pink',          'color_code' => '#ec4899', 'text_color' => '#ffffff'],
            ['name' => 'Red',           'color_code' => '#dc2626', 'text_color' => '#ffffff'],
            ['name' => 'Royal Blue',    'color_code' => '#2563eb', 'text_color' => '#ffffff'],
            ['name' => 'Champagne',     'color_code' => '#fad6a5', 'text_color' => '#000000'],
            ['name' => 'Charcoal Grey', 'color_code' => '#374151', 'text_color' => '#ffffff'],
            ['name' => 'Dark Pink',     'color_code' => '#db2777', 'text_color' => '#ffffff'],
            ['name' => 'Dusty Rose',    'color_code' => '#dcae96', 'text_color' => '#000000'],
            ['name' => 'Ivory',         'color_code' => '#fffff0', 'text_color' => '#000000'],
            ['name' => 'Navy',          'color_code' => '#1e3a8a', 'text_color' => '#ffffff'],
            ['name' => 'Nude Beige',    'color_code' => '#d2b48c', 'text_color' => '#000000'],
            ['name' => 'Purple',        'color_code' => '#7e22ce', 'text_color' => '#ffffff'],
            ['name' => 'Sage Green',    'color_code' => '#84a98c', 'text_color' => '#000000'],
        ];

        $now = now();
        foreach ($defaults as $index => $color) {
            DB::table('colors')->updateOrInsert(
                ['name' => $color['name']],
                [
                    'color_code' => $color['color_code'],
                    'text_color' => $color['text_color'],
                    'sort_order' => $index + 1,
                    'is_default' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('colors');
    }
};
