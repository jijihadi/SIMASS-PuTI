<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventory_procurements')) {
            Schema::create('inventory_procurements', function (Blueprint $table) {
                $table->id();
                $table->string('procurement_code', 40)->unique();
                $table->string('title');
                $table->string('type', 40)->default('new_procurement');
                $table->string('status', 32)->default('draft');
                $table->foreignId('source_ticket_id')->nullable()->constrained('tickets')->nullOnDelete();
                $table->foreignId('source_bulk_batch_id')->nullable()->constrained('bulk_maintenance_batches')->nullOnDelete();
                $table->foreignId('campus_location_id')->nullable()->constrained('campus_locations')->nullOnDelete();
                $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->decimal('budget_ceiling', 15, 2)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['status', 'created_at'], 'inv_proc_status_created_idx');
                $table->index('source_ticket_id', 'inv_proc_ticket_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_procurements');
    }
};
