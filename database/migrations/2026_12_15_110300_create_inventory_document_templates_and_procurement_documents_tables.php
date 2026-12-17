<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventory_document_templates')) {
            Schema::create('inventory_document_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('doc_type', 40);
                $table->text('description')->nullable();
                $table->json('schema_json');
                $table->json('default_summary_rules_json')->nullable();
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['doc_type', 'is_active'], 'inv_doc_tpl_type_active_idx');
            });
        }

        if (! Schema::hasTable('inventory_procurement_documents')) {
            Schema::create('inventory_procurement_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('procurement_id')->constrained('inventory_procurements')->cascadeOnDelete();
                $table->foreignId('template_id')->nullable()->constrained('inventory_document_templates')->nullOnDelete();
                $table->string('doc_type', 40);
                $table->string('title');
                $table->unsignedInteger('version')->default(1);
                $table->json('schema_json');
                $table->json('rows_json');
                $table->json('summary_rules_json')->nullable();
                $table->json('computed_totals_json')->nullable();
                $table->json('meta_json')->nullable();
                $table->string('file_path')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['procurement_id', 'doc_type'], 'inv_proc_doc_type_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_procurement_documents');
        Schema::dropIfExists('inventory_document_templates');
    }
};
