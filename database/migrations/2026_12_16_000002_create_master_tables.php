<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master data: brand -> unit_type -> color, plus standar_values (lookup lists).
 * Rows are never removed; `deleted = true` hides them from pick lists.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Lookup lists, e.g. purpose "car fuel": key 1 = EV, key 2 = Hybrid
        Schema::create('standar_values', function (Blueprint $table) {
            $table->id();
            $table->string('purpose', 100);
            $table->string('key', 50);
            $table->string('value');
            $table->boolean('deleted')->default(false);

            $table->index('purpose');
        });
        DB::statement('CREATE UNIQUE INDEX standar_values_purpose_key_unique ON standar_values (purpose, key) WHERE deleted = false');

        Schema::create('brand', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->boolean('deleted')->default(false);
            $table->timestamps();
        });
        DB::statement('CREATE UNIQUE INDEX brand_name_unique ON brand (lower(name)) WHERE deleted = false');

        Schema::create('unit_type', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained('brand');
            $table->string('name', 100);
            $table->string('type_sv', 50)->nullable(); // standar_values.key for purpose "car fuel"
            $table->timestamps();
            $table->boolean('deleted')->default(false);

            $table->index('brand_id');
        });
        DB::statement('CREATE UNIQUE INDEX unit_type_brand_name_unique ON unit_type (brand_id, lower(name)) WHERE deleted = false');

        Schema::create('color', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_type_id')->constrained('unit_type');
            $table->string('name', 100);
            $table->timestamps();
            $table->boolean('deleted')->default(false);

            $table->index('unit_type_id');
        });
        DB::statement('CREATE UNIQUE INDEX color_unit_type_name_unique ON color (unit_type_id, lower(name)) WHERE deleted = false');
    }

    public function down(): void
    {
        Schema::dropIfExists('color');
        Schema::dropIfExists('unit_type');
        Schema::dropIfExists('brand');
        Schema::dropIfExists('standar_values');
    }
};
