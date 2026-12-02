<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_catalogs', function (Blueprint $table) {
            if (! Schema::hasColumn('service_catalogs', 'description')) {
                $table->text('description')->nullable()->after('name');
            }
            if (! Schema::hasColumn('service_catalogs', 'icon')) {
                $table->string('icon', 50)->nullable()->after('description');
            }
            if (! Schema::hasColumn('service_catalogs', 'authority')) {
                $table->string('authority', 20)->default('local')->after('icon');
            }
            if (! Schema::hasColumn('service_catalogs', 'sort_order')) {
                $table->unsignedInteger('sort_order')->default(0)->after('is_active');
            }
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->index(['source_channel', 'status', 'created_at'], 'tickets_source_status_created_idx');
            $table->index(['category', 'status', 'created_at'], 'tickets_category_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex('tickets_source_status_created_idx');
            $table->dropIndex('tickets_category_status_created_idx');
        });

        Schema::table('service_catalogs', function (Blueprint $table) {
            $columns = array_filter(
                ['description', 'icon', 'authority', 'sort_order'],
                static fn (string $column): bool => Schema::hasColumn('service_catalogs', $column),
            );
            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
