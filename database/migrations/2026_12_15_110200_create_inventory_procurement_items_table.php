<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventory_procurement_items')) {
            Schema::create('inventory_procurement_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('procurement_id')->constrained('inventory_procurements')->cascadeOnDelete();
                $table->string('action_type', 32)->default('new_unit');
                $table->foreignId('source_item_id')->nullable()->constrained('inventory_items')->nullOnDelete();
                $table->foreignId('target_item_id')->nullable()->constrained('inventory_items')->nullOnDelete();
                $table->string('category', 100);
                $table->string('asset_type', 24)->default('physical');
                $table->string('item_name');
                $table->string('brand_model')->nullable();
                $table->json('spec_payload_json')->nullable();
                $table->unsignedInteger('quantity')->default(1);
                $table->unsignedInteger('received_quantity')->default(0);
                $table->decimal('unit_estimate', 15, 2)->default(0);
                $table->foreignId('target_location_id')->nullable()->constrained('campus_locations')->nullOnDelete();
                $table->string('status', 32)->default('planned');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['source_item_id', 'status'], 'inv_proc_item_source_status_idx');
                $table->index(['procurement_id', 'status'], 'inv_proc_item_proc_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_procurement_items');
    }
};
