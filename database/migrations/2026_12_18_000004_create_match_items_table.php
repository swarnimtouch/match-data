<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('match_items', function (Blueprint $table) {
            $table->id();
            $table->string('product_name', 120);
            $table->string('logo_path', 255);
            $table->string('usp_text', 300);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('match_items')->insert([
            [
                'product_name' => 'Doxinate 24',
                'logo_path' => 'images/brands/doxinate-24.png',
                'usp_text' => 'Instant release & action in NVP',
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'product_name' => 'Elferri XT',
                'logo_path' => 'images/brands/elferri-xt.png',
                'usp_text' => 'Armed with liposomal technology – lesser side effects & better absorption',
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'product_name' => 'Lactoflow',
                'logo_path' => 'images/brands/lactoflow.png',
                'usp_text' => 'Instant milk sufficiency',
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'product_name' => 'Femarelle',
                'logo_path' => 'images/brands/femarelle.png',
                'usp_text' => 'The only PhytoSERM brand with patented DT56a',
                'is_active' => true,
                'sort_order' => 4,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'product_name' => 'Clofert Max',
                'logo_path' => 'images/brands/clofert-max.png',
                'usp_text' => 'Combipack maximizing male fertility',
                'is_active' => true,
                'sort_order' => 5,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'product_name' => 'Zynometol M',
                'logo_path' => 'images/brands/zynometol-m.png',
                'usp_text' => 'A Powerful Pair for Utmost Care in PMOS',
                'is_active' => true,
                'sort_order' => 6,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('match_items');
    }
};
