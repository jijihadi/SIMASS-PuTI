<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventory_rab_snapshots')) {
            Schema::create('inventory_rab_snapshots', function (Blueprint $table) {
                $table->id();
                $table->foreignId('procurement_id')->constrained('inventory_procurements')->cascadeOnDelete();
                $table->foreignId('document_id')->nullable()->constrained('inventory_procurement_documents')->nullOnDelete();
                $table->unsignedInteger('version')->default(1);
                $table->json('internal_payload_json');
                $table->json('public_payload_json');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('created_at')->nullable();

                $table->index(['procurement_id', 'version'], 'inv_rab_snap_proc_ver_idx');
            });
        }

        if (! Schema::hasTable('inventory_rfq_invites')) {
            Schema::create('inventory_rfq_invites', function (Blueprint $table) {
                $table->id();
                $table->foreignId('procurement_id')->constrained('inventory_procurements')->cascadeOnDelete();
                $table->foreignId('rab_snapshot_id')->constrained('inventory_rab_snapshots')->cascadeOnDelete();
                $table->string('vendor_name');
                $table->string('vendor_email')->nullable();
                $table->string('vendor_phone', 50)->nullable();
                $table->string('token_hash', 64)->unique();
                $table->text('token_encrypted')->nullable();
                $table->string('status', 32)->default('pending');
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('viewed_at')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->json('quoted_rows_json')->nullable();
                $table->decimal('quoted_total', 15, 2)->nullable();
                $table->text('vendor_notes')->nullable();
                $table->string('attachment_path')->nullable();
                $table->boolean('is_winner')->default(false);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['procurement_id', 'status'], 'inv_rfq_inv_proc_status_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_rfq_invites');
        Schema::dropIfExists('inventory_rab_snapshots');
    }
};
