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
        if (Schema::hasTable('inventory_statuses')) {
            $now = now();
            DB::table('inventory_statuses')->insertOrIgnore([
                'code' => 'needs_procurement',
                'name' => 'Perlu Pengadaan / Beli Baru',
                'color' => 'rose',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (Schema::hasTable('ticket_inventory_item')) {
            Schema::table('ticket_inventory_item', function (Blueprint $table): void {
                if (! Schema::hasColumn('ticket_inventory_item', 'previous_status')) {
                    $table->string('previous_status', 30)->nullable()->after('inventory_item_id');
                }
                if (! Schema::hasColumn('ticket_inventory_item', 'resolution_action')) {
                    $table->string('resolution_action', 30)->nullable()->after('previous_status');
                }
                if (! Schema::hasColumn('ticket_inventory_item', 'replacement_inventory_item_id')) {
                    $table->foreignId('replacement_inventory_item_id')
                        ->nullable()
                        ->after('resolution_action')
                        ->constrained('inventory_items')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('ticket_inventory_item', 'resolution_note')) {
                    $table->string('resolution_note', 500)->nullable()->after('replacement_inventory_item_id');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('ticket_inventory_item')) {
            Schema::table('ticket_inventory_item', function (Blueprint $table): void {
                if (Schema::hasColumn('ticket_inventory_item', 'replacement_inventory_item_id')) {
                    $table->dropForeign(['replacement_inventory_item_id']);
                }

                $columns = array_values(array_filter([
                    Schema::hasColumn('ticket_inventory_item', 'previous_status') ? 'previous_status' : null,
                    Schema::hasColumn('ticket_inventory_item', 'resolution_action') ? 'resolution_action' : null,
                    Schema::hasColumn('ticket_inventory_item', 'replacement_inventory_item_id') ? 'replacement_inventory_item_id' : null,
                    Schema::hasColumn('ticket_inventory_item', 'resolution_note') ? 'resolution_note' : null,
                ]));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }

        if (Schema::hasTable('inventory_statuses')) {
            DB::table('inventory_statuses')->where('code', 'needs_procurement')->delete();
        }
    }
};
