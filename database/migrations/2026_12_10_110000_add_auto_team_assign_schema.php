<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'can_be_pic')) {
                $table->boolean('can_be_pic')->default(true)->after('is_active');
            }
        });

        Schema::table('service_catalogs', function (Blueprint $table): void {
            if (! Schema::hasColumn('service_catalogs', 'default_unit_id')) {
                $table->foreignId('default_unit_id')
                    ->nullable()
                    ->after('authority')
                    ->constrained('units')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('service_catalogs', 'preferred_pic_id')) {
                $table->foreignId('preferred_pic_id')
                    ->nullable()
                    ->after('default_unit_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('service_catalogs', 'default_team_size')) {
                $table->unsignedTinyInteger('default_team_size')
                    ->default(1)
                    ->after('preferred_pic_id');
            }
        });

        if (! Schema::hasTable('ticket_assignees')) {
            Schema::create('ticket_assignees', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['ticket_id', 'user_id']);
                $table->index(['user_id', 'ticket_id']);
            });
        }

        // Only super-admin, unit-head (with assign-ticket), and current ticket PIC may assign tickets.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permission = Permission::where('name', 'assign-ticket')->where('guard_name', 'web')->first();
        $staffRole = Role::where('name', 'staff')->where('guard_name', 'web')->first();
        if ($permission && $staffRole && $staffRole->hasPermissionTo($permission)) {
            $staffRole->revokePermissionTo($permission);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permission = Permission::where('name', 'assign-ticket')->where('guard_name', 'web')->first();
        $staffRole = Role::where('name', 'staff')->where('guard_name', 'web')->first();
        if ($permission && $staffRole && ! $staffRole->hasPermissionTo($permission)) {
            $staffRole->givePermissionTo($permission);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Schema::dropIfExists('ticket_assignees');

        Schema::table('service_catalogs', function (Blueprint $table): void {
            if (Schema::hasColumn('service_catalogs', 'default_team_size')) {
                $table->dropColumn('default_team_size');
            }
            if (Schema::hasColumn('service_catalogs', 'preferred_pic_id')) {
                $table->dropConstrainedForeignId('preferred_pic_id');
            }
            if (Schema::hasColumn('service_catalogs', 'default_unit_id')) {
                $table->dropConstrainedForeignId('default_unit_id');
            }
        });

        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'can_be_pic')) {
                $table->dropColumn('can_be_pic');
            }
        });
    }
};
