<?php

namespace App\Http\Controllers\Ticketing;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ServiceCatalog;
use App\Models\Unit;
use App\Models\User;
use App\Services\PublicServiceHealthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TicketRoutingPreferenceController extends Controller
{
    public function index(): View
    {
        $services = ServiceCatalog::query()
            ->with(['defaultUnit:id,name,code', 'preferredPic:id,name,username'])
            ->orderBy('category')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $units = Unit::query()
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $staffMembers = User::query()
            ->with(['unit:id,name,code', 'roles:id,name', 'preferredServices:id,preferred_pic_id,name'])
            ->where('is_active', true)
            ->where(function ($query): void {
                $query->whereHas('roles', function ($roleQuery): void {
                    $roleQuery->whereIn('name', ['super-admin', 'unit-head', 'staff', 'student-staff']);
                })->orWhere('type', 'Staf');
            })
            ->orderBy('name')
            ->get();

        $picCandidates = $staffMembers
            ->filter(static fn (User $member): bool => $member->canBeTicketPic())
            ->values();

        $categories = $services->pluck('category')->unique()->values();

        return view('pages.ticketing.routing-preferences', compact(
            'services',
            'units',
            'staffMembers',
            'picCandidates',
            'categories',
        ));
    }

    public function updateService(Request $request, ServiceCatalog $service): RedirectResponse
    {
        $validated = $request->validate([
            'default_unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'preferred_pic_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'default_team_size' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        if (! empty($validated['preferred_pic_id'])) {
            $preferredPic = User::find((int) $validated['preferred_pic_id']);
            if (! $preferredPic || ! $preferredPic->canBeTicketPic()) {
                throw ValidationException::withMessages([
                    'preferred_pic_id' => 'PIC prioritas harus merupakan staf/student staff aktif yang diizinkan menjadi PIC.',
                ]);
            }
        }

        $oldValues = [
            'default_unit_id' => $service->default_unit_id,
            'preferred_pic_id' => $service->preferred_pic_id,
            'default_team_size' => $service->default_team_size,
        ];

        $newValues = [
            'default_unit_id' => ! empty($validated['default_unit_id']) ? (int) $validated['default_unit_id'] : null,
            'preferred_pic_id' => ! empty($validated['preferred_pic_id']) ? (int) $validated['preferred_pic_id'] : null,
            'default_team_size' => (int) $validated['default_team_size'],
        ];

        DB::transaction(function () use ($service, $oldValues, $newValues, $request): void {
            $service->update($newValues);

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'ticket_routing.service_updated',
                'model_type' => ServiceCatalog::class,
                'model_id' => $service->id,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        PublicServiceHealthService::forgetCache();

        return redirect()
            ->route('ticket.routing.index', ['tab' => 'services'])
            ->with('success', "Preferensi routing layanan {$service->name} berhasil diperbarui.");
    }

    public function bulkUpdateServices(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.id' => ['required', 'integer', 'distinct', 'exists:service_catalogs,id'],
            'items.*.default_unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'items.*.preferred_pic_id' => ['nullable', 'integer', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'items.*.default_team_size' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        $picIds = collect($validated['items'])
            ->pluck('preferred_pic_id')
            ->filter(static fn ($id): bool => ! empty($id))
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values();

        if ($picIds->isNotEmpty()) {
            $usersById = User::with('roles')->whereIn('id', $picIds)->get()->keyBy('id');
            foreach ($picIds as $picId) {
                $candidate = $usersById->get($picId);
                if (! $candidate || ! $candidate->canBeTicketPic()) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu PIC prioritas bukan staf/student staff aktif yang diizinkan menjadi PIC.',
                    ]);
                }
            }
        }

        $updatedCount = 0;

        DB::transaction(function () use ($validated, $request, &$updatedCount): void {
            $serviceIds = array_map(static fn (array $item): int => (int) $item['id'], $validated['items']);
            $servicesById = ServiceCatalog::whereIn('id', $serviceIds)->get()->keyBy('id');

            foreach ($validated['items'] as $item) {
                $service = $servicesById->get((int) $item['id']);
                if (! $service) {
                    continue;
                }

                $service->update([
                    'default_unit_id' => ! empty($item['default_unit_id']) ? (int) $item['default_unit_id'] : null,
                    'preferred_pic_id' => ! empty($item['preferred_pic_id']) ? (int) $item['preferred_pic_id'] : null,
                    'default_team_size' => (int) $item['default_team_size'],
                ]);
                $updatedCount++;
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'ticket_routing.services_bulk_updated',
                'model_type' => ServiceCatalog::class,
                'model_id' => null,
                'new_values' => ['updated_count' => $updatedCount, 'service_ids' => $serviceIds],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        PublicServiceHealthService::forgetCache();

        return redirect()
            ->route('ticket.routing.index', ['tab' => 'services'])
            ->with('success', "{$updatedCount} preferensi routing layanan berhasil disimpan.");
    }

    public function bulkUpdateStaff(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.id' => ['required', 'integer', 'distinct', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'items.*.can_be_pic' => ['required', 'boolean'],
            'items.*.preferred_service_ids' => ['nullable', 'array', 'max:200'],
            'items.*.preferred_service_ids.*' => ['integer', 'distinct', 'exists:service_catalogs,id'],
        ]);

        $updatedCount = 0;

        DB::transaction(function () use ($validated, $request, &$updatedCount): void {
            $userIds = array_map(static fn (array $item): int => (int) $item['id'], $validated['items']);
            $usersById = User::with('roles')->whereIn('id', $userIds)->get()->keyBy('id');

            foreach ($validated['items'] as $item) {
                $user = $usersById->get((int) $item['id']);
                if (! $user || ! $user->is_active || ! $user->isTicketingStaff()) {
                    throw ValidationException::withMessages([
                        'items' => 'Salah satu pengguna bukan staf atau student staff aktif yang terdaftar di ticketing.',
                    ]);
                }

                $canBePic = (bool) $item['can_be_pic'];
                $user->update(['can_be_pic' => $canBePic]);

                if (! $canBePic) {
                    ServiceCatalog::where('preferred_pic_id', $user->id)
                        ->update(['preferred_pic_id' => null]);
                } else {
                    $selectedServiceIds = array_values(array_unique(array_map(
                        'intval',
                        $item['preferred_service_ids'] ?? [],
                    )));

                    $clearQuery = ServiceCatalog::where('preferred_pic_id', $user->id);
                    if (! empty($selectedServiceIds)) {
                        $clearQuery->whereNotIn('id', $selectedServiceIds);
                    }
                    $clearQuery->update(['preferred_pic_id' => null]);

                    if (! empty($selectedServiceIds)) {
                        ServiceCatalog::whereIn('id', $selectedServiceIds)
                            ->update(['preferred_pic_id' => $user->id]);
                    }
                }

                $updatedCount++;
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'ticket_routing.staff_bulk_updated',
                'model_type' => User::class,
                'model_id' => null,
                'new_values' => ['updated_count' => $updatedCount, 'user_ids' => $userIds],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        PublicServiceHealthService::forgetCache();

        return redirect()
            ->route('ticket.routing.index', ['tab' => 'staff'])
            ->with('success', "Preferensi PIC untuk {$updatedCount} pegawai berhasil disimpan.");
    }

    public function updateStaffEligibility(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'can_be_pic' => ['required', 'boolean'],
        ]);

        if (! $user->is_active || ! $user->isTicketingStaff()) {
            throw ValidationException::withMessages([
                'can_be_pic' => 'Pengguna ini bukan staf atau student staff aktif yang terdaftar di ticketing.',
            ]);
        }

        $canBePic = (bool) $validated['can_be_pic'];
        $oldValue = (bool) ($user->can_be_pic ?? true);
        $clearedServicesCount = 0;

        DB::transaction(function () use ($user, $canBePic, $oldValue, $request, &$clearedServicesCount): void {
            $user->update(['can_be_pic' => $canBePic]);

            if (! $canBePic) {
                $clearedServicesCount = ServiceCatalog::where('preferred_pic_id', $user->id)
                    ->update(['preferred_pic_id' => null]);
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'ticket_routing.staff_pic_eligibility_updated',
                'model_type' => User::class,
                'model_id' => $user->id,
                'old_values' => ['can_be_pic' => $oldValue],
                'new_values' => [
                    'can_be_pic' => $canBePic,
                    'cleared_preferred_services' => $clearedServicesCount,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        if ($clearedServicesCount > 0) {
            PublicServiceHealthService::forgetCache();
        }

        $statusText = $canBePic
            ? "{$user->name} sekarang diizinkan menjadi PIC tiket."
            : "{$user->name} ditandai sebagai Non-PIC (hanya dapat menjadi anggota tim kolaborator).";

        if ($clearedServicesCount > 0) {
            $statusText .= " {$clearedServicesCount} layanan yang menjadikan {$user->name} sebagai PIC prioritas telah direset.";
        }

        return redirect()
            ->route('ticket.routing.index', ['tab' => 'staff'])
            ->with('success', $statusText);
    }
}
