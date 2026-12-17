<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_procurement_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('inventory_procurement_items', 'reference_url')) {
                $table->string('reference_url', 500)->nullable()->after('brand_model');
            }
            if (! Schema::hasColumn('inventory_procurement_items', 'reference_image_path')) {
                $table->string('reference_image_path', 255)->nullable()->after('reference_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventory_procurement_items', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('inventory_procurement_items', 'reference_url') ? 'reference_url' : null,
                Schema::hasColumn('inventory_procurement_items', 'reference_image_path') ? 'reference_image_path' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
