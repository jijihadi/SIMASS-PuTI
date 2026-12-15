<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('inventory_maintenances') && ! Schema::hasColumn('inventory_maintenances', 'escalated_to_procurement_id')) {
            Schema::table('inventory_maintenances', function (Blueprint $table) {
                $table->foreignId('escalated_to_procurement_id')
                    ->nullable()
                    ->after('bulk_batch_id')
                    ->constrained('inventory_procurements')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('bulk_maintenance_batches') && ! Schema::hasColumn('bulk_maintenance_batches', 'escalated_to_procurement_id')) {
            Schema::table('bulk_maintenance_batches', function (Blueprint $table) {
                $table->foreignId('escalated_to_procurement_id')
                    ->nullable()
                    ->after('maintenance_schedule_id')
                    ->constrained('inventory_procurements')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('inventory_histories') && ! Schema::hasColumn('inventory_histories', 'inventory_procurement_id')) {
            Schema::table('inventory_histories', function (Blueprint $table) {
                $table->foreignId('inventory_procurement_id')
                    ->nullable()
                    ->after('inventory_item_id')
                    ->constrained('inventory_procurements')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('inventory_histories') && Schema::hasColumn('inventory_histories', 'inventory_procurement_id')) {
            Schema::table('inventory_histories', function (Blueprint $table) {
                $table->dropConstrainedForeignId('inventory_procurement_id');
            });
        }

        if (Schema::hasTable('bulk_maintenance_batches') && Schema::hasColumn('bulk_maintenance_batches', 'escalated_to_procurement_id')) {
            Schema::table('bulk_maintenance_batches', function (Blueprint $table) {
                $table->dropConstrainedForeignId('escalated_to_procurement_id');
            });
        }

        if (Schema::hasTable('inventory_maintenances') && Schema::hasColumn('inventory_maintenances', 'escalated_to_procurement_id')) {
            Schema::table('inventory_maintenances', function (Blueprint $table) {
                $table->dropConstrainedForeignId('escalated_to_procurement_id');
            });
        }
    }
};
