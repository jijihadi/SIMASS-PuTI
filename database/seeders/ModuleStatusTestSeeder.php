<?php

namespace Database\Seeders;

use App\Enums\InventoryAssetType;
use App\Enums\InventoryCondition;
use App\Enums\InventoryStatus;
use App\Enums\MaintenanceCycle;
use App\Enums\MaintenanceStatus;
use App\Enums\ProcurementStatus;
use App\Enums\ProcurementType;
use App\Enums\RfqInviteStatus;
use App\Enums\TicketStatus;
use App\Models\BulkMaintenanceBatch;
use App\Models\CampusLocation;
use App\Models\InventoryItem;
use App\Models\InventoryMaintenance;
use App\Models\InventoryProcurement;
use App\Models\InventoryRfqInvite;
use App\Models\MaintenanceSchedule;
use App\Models\Overtime;
use App\Models\OvertimeTransfer;
use App\Models\Presence;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\TicketSlaLog;
use App\Models\User;
use App\Services\ProcurementEscalationService;
use App\Services\ProcurementRfqService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ModuleStatusTestSeeder extends Seeder
{
    public function run(): void
    {
        $staff = User::where('is_active', true)
            ->whereHas('roles', static fn ($q) => $q->whereIn('name', ['super-admin', 'unit-head', 'staff']))
            ->orderBy('id')
            ->first()
            ?? User::orderBy('id')->first();

        $reporter = User::where('is_active', true)
            ->whereDoesntHave('roles', static fn ($q) => $q->whereIn('name', ['super-admin', 'unit-head', 'staff']))
            ->orderBy('id')
            ->first()
            ?? $staff;

        if (! $staff) {
            $this->command?->error('No users found in database. Please seed users first.');

            return;
        }

        $building = CampusLocation::where('type', 'building')->orderBy('id')->first();
        $floor = $building
            ? CampusLocation::where('parent_id', $building->id)->orderBy('id')->first()
            : CampusLocation::where('type', 'floor')->orderBy('id')->first();
        $location = $floor ?? $building ?? CampusLocation::orderBy('id')->first();

        $inventoryByStatus = $this->seedInventoryStatuses($staff, $building, $floor, $location);
        $this->seedTicketingStatuses($staff, $reporter, $inventoryByStatus);
        $this->seedMaintenanceStatuses($staff, $building, $location, $inventoryByStatus);
        $this->seedProcurementAndRfqStatuses($staff, $location);
        $this->seedPresenceAndOvertimeStatuses($staff);

        $this->command?->info('ModuleStatusTestSeeder completed: seeded test entries for every status across Ticketing, Inventory, Maintenance, Routine Schedules, Procurement, Vendor RFQ, and Presensi/Overtime.');
    }

    /**
     * @return array<string, InventoryItem>
     */
    private function seedInventoryStatuses(
        User $staff,
        ?CampusLocation $building,
        ?CampusLocation $floor,
        ?CampusLocation $location
    ): array {
        $definitions = [
            InventoryStatus::Active->value => [
                'code' => 'INV-TEST-ACTIVE',
                'name' => '[TEST] PC Lab Multimedia — Aktif',
                'asset_type' => InventoryAssetType::Physical->value,
                'category' => 'Komputer & PC Lab',
                'brand_model' => 'Dell OptiPlex 7090 MT',
                'condition' => InventoryCondition::Good->value,
                'maintenance_cycle' => MaintenanceCycle::Monthly->value,
                'next_maintenance_date' => now()->addDays(12)->toDateString(),
                'renewal_date' => null,
            ],
            InventoryStatus::InUse->value => [
                'code' => 'INV-TEST-INUSE',
                'name' => '[TEST] Lisensi Microsoft 365 A3 — Digunakan',
                'asset_type' => InventoryAssetType::Digital->value,
                'category' => 'Digital & Lisensi Software',
                'brand_model' => 'Microsoft Volume Licensing',
                'condition' => InventoryCondition::Good->value,
                'maintenance_cycle' => null,
                'next_maintenance_date' => null,
                'renewal_date' => now()->addDays(25)->toDateString(),
            ],
            InventoryStatus::Spare->value => [
                'code' => 'INV-TEST-SPARE',
                'name' => '[TEST] Access Point Cadangan — Gudang',
                'asset_type' => InventoryAssetType::Physical->value,
                'category' => 'Perangkat Jaringan',
                'brand_model' => 'UniFi U6-Pro',
                'condition' => InventoryCondition::Good->value,
                'maintenance_cycle' => MaintenanceCycle::Quarterly->value,
                'next_maintenance_date' => now()->addMonths(2)->toDateString(),
                'renewal_date' => null,
            ],
            InventoryStatus::Maintenance->value => [
                'code' => 'INV-TEST-MAINT',
                'name' => '[TEST] Proyektor Ruang 302 — Perawatan',
                'asset_type' => InventoryAssetType::Physical->value,
                'category' => 'Proyektor & AV',
                'brand_model' => 'Epson EB-X500',
                'condition' => InventoryCondition::Maintenance->value,
                'maintenance_cycle' => MaintenanceCycle::Monthly->value,
                'next_maintenance_date' => now()->subDays(2)->toDateString(),
                'renewal_date' => null,
            ],
            InventoryStatus::NeedsProcurement->value => [
                'code' => 'INV-TEST-PROC',
                'name' => '[TEST] Switch Core Lantai 2 — Perlu Pengadaan',
                'asset_type' => InventoryAssetType::Physical->value,
                'category' => 'Perangkat Jaringan',
                'brand_model' => 'MikroTik CRS328-24P-4S+',
                'condition' => InventoryCondition::Damaged->value,
                'maintenance_cycle' => MaintenanceCycle::Quarterly->value,
                'next_maintenance_date' => now()->subDays(5)->toDateString(),
                'renewal_date' => null,
            ],
            InventoryStatus::Retired->value => [
                'code' => 'INV-TEST-RETIRED',
                'name' => '[TEST] Server Rack Lama 2018 — Afkir',
                'asset_type' => InventoryAssetType::Physical->value,
                'category' => 'Server & Infrastruktur',
                'brand_model' => 'HP ProLiant DL360 Gen8',
                'condition' => InventoryCondition::Retired->value,
                'maintenance_cycle' => null,
                'next_maintenance_date' => null,
                'renewal_date' => null,
            ],
        ];

        $items = [];
        foreach ($definitions as $status => $def) {
            $items[$status] = InventoryItem::updateOrCreate(
                ['asset_code' => $def['code']],
                [
                    'name' => $def['name'],
                    'asset_type' => $def['asset_type'],
                    'category' => $def['category'],
                    'brand_model' => $def['brand_model'],
                    'serial_number' => 'SN-'.$def['code'],
                    'building_id' => $building?->id,
                    'floor_id' => $floor?->id,
                    'campus_location_id' => $location?->id,
                    'location_detail' => 'Ruang Uji Status PuTI',
                    'condition' => $def['condition'],
                    'status' => $status,
                    'maintenance_cycle' => $def['maintenance_cycle'],
                    'next_maintenance_date' => $def['next_maintenance_date'],
                    'renewal_date' => $def['renewal_date'],
                    'notes' => "Data uji otomatis untuk status inventaris: {$status}.",
                ]
            );
        }

        return $items;
    }

    /**
     * @param  array<string, InventoryItem>  $inventoryByStatus
     */
    private function seedTicketingStatuses(User $staff, User $reporter, array $inventoryByStatus): void
    {
        $definitions = [
            TicketStatus::Open->value => [
                'number' => 'TIC-TEST-OPEN',
                'title' => '[TEST] Status Diterima (Open) — Wi-Fi Lab 204 Lambat',
                'description' => 'Data uji status Open. Koneksi Wi-Fi Eduroam di Lab 204 terputus-putus saat praktikum.',
                'priority' => 'medium',
                'assigned_to' => $staff->id,
                'sla_due_at' => now()->addHours(12),
                'sla_paused_at' => null,
                'resolved_at' => null,
                'central_ticket_ref' => null,
                'cancel_reason' => null,
                'transferred_unit' => null,
                'status_note' => null,
                'asset' => $inventoryByStatus[InventoryStatus::Active->value] ?? null,
            ],
            TicketStatus::InProgress->value => [
                'number' => 'TIC-TEST-PROG',
                'title' => '[TEST] Status Sedang Dikerjakan — Proyektor Ruang 302 Redup',
                'description' => 'Data uji status In Progress. Teknisi sedang mengecek lampu dan kabel HDMI proyektor.',
                'priority' => 'high',
                'assigned_to' => $staff->id,
                'sla_due_at' => now()->addHours(4),
                'sla_paused_at' => null,
                'resolved_at' => null,
                'central_ticket_ref' => null,
                'cancel_reason' => null,
                'transferred_unit' => null,
                'status_note' => 'Teknisi sedang melakukan pengecekan unit di lokasi.',
                'asset' => $inventoryByStatus[InventoryStatus::Maintenance->value] ?? null,
            ],
            TicketStatus::Finished->value => [
                'number' => 'TIC-TEST-DONE',
                'title' => '[TEST] Status Selesai — Kabel LAN Ruang Dosen Longgar',
                'description' => 'Data uji status Finished. Konektor RJ45 telah di-crimping ulang dan koneksi normal.',
                'priority' => 'low',
                'assigned_to' => $staff->id,
                'sla_due_at' => now()->subHours(2),
                'sla_paused_at' => null,
                'resolved_at' => now()->subHours(3),
                'central_ticket_ref' => null,
                'cancel_reason' => null,
                'transferred_unit' => null,
                'status_note' => 'Konektor RJ45 diganti baru dan sudah dites ping stabil.',
                'asset' => null,
            ],
            TicketStatus::Canceled->value => [
                'number' => 'TIC-TEST-CANC',
                'title' => '[TEST] Status Dibatalkan — Perbaikan Stopkontak Ruang Kelas',
                'description' => 'Data uji status Canceled. Permintaan dialihkan ke unit Sarpras Kampus.',
                'priority' => 'low',
                'assigned_to' => $staff->id,
                'sla_due_at' => now()->addHours(8),
                'sla_paused_at' => null,
                'resolved_at' => now()->subHour(),
                'central_ticket_ref' => null,
                'cancel_reason' => 'transferred_unit',
                'transferred_unit' => 'Sarpras Kampus',
                'status_note' => 'Kelistrikan gedung ditangani oleh unit Sarpras.',
                'asset' => null,
            ],
            TicketStatus::Failed->value => [
                'number' => 'TIC-TEST-FAIL',
                'title' => '[TEST] Status Gagal Ditangani — Switch PoE Mati Total',
                'description' => 'Data uji status Failed. Power supply switch terbakar dan memerlukan pengadaan unit baru.',
                'priority' => 'urgent',
                'assigned_to' => $staff->id,
                'sla_due_at' => now()->subHour(),
                'sla_paused_at' => null,
                'resolved_at' => null,
                'central_ticket_ref' => null,
                'cancel_reason' => null,
                'transferred_unit' => null,
                'status_note' => 'PSU internal rusak berat, direkomendasikan eskalasi ke Pengadaan.',
                'asset' => $inventoryByStatus[InventoryStatus::NeedsProcurement->value] ?? null,
            ],
            TicketStatus::Redirected->value => [
                'number' => 'TIC-TEST-REDR',
                'title' => '[TEST] Status Dialihkan ke Pusat — Reset MFA Akun SSO',
                'description' => 'Data uji status Redirected. Memerlukan otorisasi helpdesk pusat Bandung.',
                'priority' => 'medium',
                'assigned_to' => $staff->id,
                'sla_due_at' => now()->addHours(18),
                'sla_paused_at' => now()->subMinutes(45),
                'resolved_at' => null,
                'central_ticket_ref' => 'PST-2026-0099',
                'cancel_reason' => null,
                'transferred_unit' => null,
                'status_note' => 'Dieskalasi ke Helpdesk Pusat Tel-U Bandung.',
                'asset' => null,
            ],
        ];

        foreach ($definitions as $status => $def) {
            $ticket = Ticket::updateOrCreate(
                ['ticket_number' => $def['number']],
                [
                    'user_id' => $reporter->id,
                    'inventory_item_id' => $def['asset']?->id,
                    'assigned_to' => $def['assigned_to'],
                    'category' => 'Jaringan & Internet',
                    'service_item' => 'Wi-Fi Kampus (Eduroam / TelU-Guest)',
                    'authority' => $status === TicketStatus::Redirected->value ? 'central' : 'local',
                    'scope' => 'internal',
                    'status' => $status,
                    'priority' => $def['priority'],
                    'location' => 'Gedung Kuliah Bersama — Lantai 2',
                    'title' => $def['title'],
                    'description' => $def['description'],
                    'source_channel' => 'web',
                    'sla_due_at' => $def['sla_due_at'],
                    'sla_paused_at' => $def['sla_paused_at'],
                    'resolved_at' => $def['resolved_at'],
                    'central_ticket_ref' => $def['central_ticket_ref'],
                    'cancel_reason' => $def['cancel_reason'],
                    'transferred_unit' => $def['transferred_unit'],
                    'status_note' => $def['status_note'],
                ]
            );

            if ($def['asset']) {
                $ticket->inventoryItems()->syncWithoutDetaching([$def['asset']->id]);
            }

            if ($status === TicketStatus::InProgress->value && $ticket->messages()->count() === 0) {
                TicketMessage::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $staff->id,
                    'sender_type' => 'staff',
                    'message' => 'Halo, teknisi PuTI sedang menuju ruang 302 untuk pengecekan perangkat.',
                    'is_internal' => false,
                ]);
                TicketMessage::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $reporter->id,
                    'sender_type' => 'user',
                    'message' => 'Baik Pak, ruangan sudah terbuka dan siap dicek.',
                    'is_internal' => false,
                ]);
            }

            if ($status === TicketStatus::Redirected->value && $ticket->slaLogs()->count() === 0) {
                TicketSlaLog::create([
                    'ticket_id' => $ticket->id,
                    'paused_at' => now()->subMinutes(45),
                    'resumed_at' => null,
                    'duration_minutes' => 0,
                    'reason' => 'Menunggu tindak lanjut Helpdesk Pusat (#PST-2026-0099)',
                ]);
            }
        }
    }

    /**
     * @param  array<string, InventoryItem>  $inventoryByStatus
     */
    private function seedMaintenanceStatuses(
        User $staff,
        ?CampusLocation $building,
        ?CampusLocation $location,
        array $inventoryByStatus
    ): void {
        $defaultItem = $inventoryByStatus[InventoryStatus::Active->value]
            ?? InventoryItem::orderBy('id')->first();

        if ($defaultItem) {
            $mntDefinitions = [
                MaintenanceStatus::Scheduled->value => [
                    'code' => 'MNT-TEST-SCHED',
                    'title' => '[TEST] Maintenance Terjadwal — Pembersihan Debu PC Lab',
                    'item' => $inventoryByStatus[InventoryStatus::Active->value] ?? $defaultItem,
                    'started_at' => now()->addDays(2),
                    'completed_at' => null,
                    'result_condition' => null,
                    'notes' => 'Terjadwal pengecekan kipas CPU dan pembersihan rutin.',
                ],
                MaintenanceStatus::InProgress->value => [
                    'code' => 'MNT-TEST-PROG',
                    'title' => '[TEST] Maintenance Dikerjakan — Kalibrasi Proyektor',
                    'item' => $inventoryByStatus[InventoryStatus::Maintenance->value] ?? $defaultItem,
                    'started_at' => now()->subHours(2),
                    'completed_at' => null,
                    'result_condition' => null,
                    'notes' => 'Sedang dilakukan pembersihan lensa dan penggantian filter.',
                ],
                MaintenanceStatus::Completed->value => [
                    'code' => 'MNT-TEST-DONE',
                    'title' => '[TEST] Maintenance Selesai — Update Firmware Access Point',
                    'item' => $inventoryByStatus[InventoryStatus::Spare->value] ?? $defaultItem,
                    'started_at' => now()->subDays(2),
                    'completed_at' => now()->subDays(2)->addHours(2),
                    'result_condition' => InventoryCondition::Good->value,
                    'notes' => 'Firmware diperbarui ke versi stabil terbaru, uji sinyal lolos.',
                ],
                MaintenanceStatus::Failed->value => [
                    'code' => 'MNT-TEST-FAIL',
                    'title' => '[TEST] Maintenance Gagal — Penggantian PSU Switch Core',
                    'item' => $inventoryByStatus[InventoryStatus::NeedsProcurement->value] ?? $defaultItem,
                    'started_at' => now()->subDay(),
                    'completed_at' => now()->subDay()->addHour(),
                    'result_condition' => InventoryCondition::Damaged->value,
                    'notes' => 'Board utama ikut terbakar, tidak ekonomis diperbaiki. Perlu pengadaan baru.',
                ],
                MaintenanceStatus::Canceled->value => [
                    'code' => 'MNT-TEST-CANC',
                    'title' => '[TEST] Maintenance Dibatalkan — Pengecekan Server Lama',
                    'item' => $inventoryByStatus[InventoryStatus::Retired->value] ?? $defaultItem,
                    'started_at' => now()->subDays(3),
                    'completed_at' => null,
                    'result_condition' => null,
                    'notes' => 'Dibatalkan karena aset sudah masuk daftar afkir.',
                ],
            ];

            foreach ($mntDefinitions as $status => $def) {
                InventoryMaintenance::updateOrCreate(
                    ['maintenance_code' => $def['code']],
                    [
                        'inventory_item_id' => $def['item']->id,
                        'type' => 'preventive',
                        'status' => $status,
                        'result_condition' => $def['result_condition'],
                        'performed_by' => $staff->id,
                        'title' => $def['title'],
                        'action_notes' => $def['notes'],
                        'started_at' => $def['started_at'],
                        'completed_at' => $def['completed_at'],
                    ]
                );
            }
        }

        // Bulk Maintenance Batches — all 5 statuses
        foreach (MaintenanceStatus::cases() as $mStatus) {
            BulkMaintenanceBatch::updateOrCreate(
                ['batch_code' => 'BLK-TEST-'.strtoupper(substr($mStatus->value, 0, 5))],
                [
                    'title' => "[TEST] Batch Maintenance — {$mStatus->label()}",
                    'maintenance_type' => 'preventive',
                    'campus_location_id' => $location?->id,
                    'category_filter' => 'Komputer & PC Lab',
                    'status' => $mStatus->value,
                    'scheduled_at' => $mStatus === MaintenanceStatus::Scheduled ? now()->addDays(2) : now()->subDay(),
                    'completed_at' => in_array($mStatus, [MaintenanceStatus::Completed, MaintenanceStatus::Failed], true) ? now()->subHours(4) : null,
                    'performed_by' => $staff->id,
                    'notes' => "Data uji batch maintenance untuk status {$mStatus->label()}.",
                ]
            );
        }

        // Routine Maintenance Schedules — Overdue, Upcoming, Paused
        $scheduleDefinitions = [
            [
                'schedule_code' => 'SCH-TEST-OVERDUE',
                'title' => '[TEST] Jadwal Rutin Terlambat (Overdue) — Cek Lab Komputer',
                'frequency' => 'weekly',
                'day_of_week' => 1,
                'day_of_month' => null,
                'next_run_at' => now()->subDays(2),
                'is_active' => true,
            ],
            [
                'schedule_code' => 'SCH-TEST-UPCOMING',
                'title' => '[TEST] Jadwal Rutin Aktif (Mendatang) — Cek Perangkat Jaringan',
                'frequency' => 'biweekly',
                'day_of_week' => 3,
                'day_of_month' => null,
                'next_run_at' => now()->addDays(3),
                'is_active' => true,
            ],
            [
                'schedule_code' => 'SCH-TEST-PAUSED',
                'title' => '[TEST] Jadwal Rutin Nonaktif (Dijeda) — Audit Proyektor',
                'frequency' => 'monthly',
                'day_of_week' => null,
                'day_of_month' => 15,
                'next_run_at' => now()->addDays(10),
                'is_active' => false,
            ],
        ];

        foreach ($scheduleDefinitions as $sched) {
            MaintenanceSchedule::updateOrCreate(
                ['schedule_code' => $sched['schedule_code']],
                [
                    'title' => $sched['title'],
                    'maintenance_type' => 'preventive',
                    'frequency' => $sched['frequency'],
                    'day_of_week' => $sched['day_of_week'],
                    'day_of_month' => $sched['day_of_month'],
                    'scheduled_time' => '09:00',
                    'next_run_at' => $sched['next_run_at'],
                    'remind_days_before' => 2,
                    'overdue_repeat_days' => 2,
                    'building_id' => $building?->id,
                    'campus_location_id' => $location?->id,
                    'category_filter' => 'Komputer & PC Lab',
                    'pic_user_id' => $staff->id,
                    'notify_unit_head' => true,
                    'is_active' => $sched['is_active'],
                    'created_by' => $staff->id,
                    'notes' => 'Data uji jadwal maintenance rutin.',
                ]
            );
        }
    }

    private function seedProcurementAndRfqStatuses(User $staff, ?CampusLocation $location): void
    {
        $escalationService = app(ProcurementEscalationService::class);
        $rfqService = app(ProcurementRfqService::class);

        $procConfigs = [
            ProcurementStatus::Draft->value => [
                'code' => 'PRC-TEST-DRAFT',
                'title' => '[TEST] Draft Pengadaan — Workstation Lab AI',
                'item_name' => 'PC Workstation Core i7 + RTX 4060',
                'qty' => 4,
                'estimate' => 18500000,
                'received' => 0,
                'item_status' => 'planned',
            ],
            ProcurementStatus::SpecReview->value => [
                'code' => 'PRC-TEST-REVIEW',
                'title' => '[TEST] Review Spesifikasi & RAB — Access Point Gedung Baru',
                'item_name' => 'Access Point Wi-Fi 6E Enterprise',
                'qty' => 6,
                'estimate' => 4200000,
                'received' => 0,
                'item_status' => 'planned',
            ],
            ProcurementStatus::Approved->value => [
                'code' => 'PRC-TEST-APPROVED',
                'title' => '[TEST] Disetujui Unit Head — UPS Rack Server',
                'item_name' => 'UPS Rackmount Online 3000VA',
                'qty' => 2,
                'estimate' => 12500000,
                'received' => 0,
                'item_status' => 'planned',
            ],
            ProcurementStatus::RfqOpen->value => [
                'code' => 'PRC-TEST-RFQOPEN',
                'title' => '[TEST] RFQ Vendor Dibuka — Switch PoE & Patch Panel (Semua Status RFQ)',
                'item_name' => 'Switch Manageable 24-Port PoE+',
                'qty' => 3,
                'estimate' => 7500000,
                'received' => 0,
                'item_status' => 'planned',
            ],
            ProcurementStatus::Executing->value => [
                'code' => 'PRC-TEST-EXEC',
                'title' => '[TEST] Proses Pengadaan — Pengadaan Proyektor Kelas',
                'item_name' => 'Proyektor Laser 4500 Lumens Full HD',
                'qty' => 3,
                'estimate' => 9800000,
                'received' => 0,
                'item_status' => 'ordered',
            ],
            ProcurementStatus::Handover->value => [
                'code' => 'PRC-TEST-HANDOVER',
                'title' => '[TEST] Serah Terima / BAST — Monitor Desain Grafis',
                'item_name' => 'Monitor 27 Inch IPS QHD 100% sRGB',
                'qty' => 5,
                'estimate' => 4500000,
                'received' => 2,
                'item_status' => 'partial',
            ],
            ProcurementStatus::Completed->value => [
                'code' => 'PRC-TEST-DONE',
                'title' => '[TEST] Pengadaan Selesai — Peremajaan Keyboard & Mouse Lab',
                'item_name' => 'Paket Keyboard + Mouse Wireless Ergonomis',
                'qty' => 10,
                'estimate' => 450000,
                'received' => 10,
                'item_status' => 'commissioned',
            ],
            ProcurementStatus::Canceled->value => [
                'code' => 'PRC-TEST-CANC',
                'title' => '[TEST] Pengadaan Dibatalkan — Server Backup Cadangan',
                'item_name' => 'Server Tower Dual Xeon',
                'qty' => 1,
                'estimate' => 45000000,
                'received' => 0,
                'item_status' => 'canceled',
            ],
        ];

        foreach ($procConfigs as $status => $cfg) {
            $isApproved = in_array($status, [
                ProcurementStatus::Approved->value,
                ProcurementStatus::RfqOpen->value,
                ProcurementStatus::Executing->value,
                ProcurementStatus::Handover->value,
                ProcurementStatus::Completed->value,
            ], true);

            $proc = InventoryProcurement::updateOrCreate(
                ['procurement_code' => $cfg['code']],
                [
                    'title' => $cfg['title'],
                    'type' => ProcurementType::NewProcurement->value,
                    'status' => $status,
                    'campus_location_id' => $location?->id,
                    'pic_user_id' => $staff->id,
                    'created_by' => $staff->id,
                    'approved_by' => $isApproved ? $staff->id : null,
                    'approved_at' => $isApproved ? now()->subDays(2) : null,
                    'budget_ceiling' => $cfg['qty'] * $cfg['estimate'] * 1.15,
                    'notes' => "Data uji status pengadaan: {$status}.",
                ]
            );

            if ($proc->items()->count() === 0) {
                $proc->items()->create([
                    'action_type' => 'new_unit',
                    'category' => 'Perangkat Jaringan',
                    'asset_type' => InventoryAssetType::Physical->value,
                    'item_name' => $cfg['item_name'],
                    'brand_model' => 'Referensi Standar PuTI',
                    'reference_url' => 'https://e-katalog.lkpp.go.id/',
                    'quantity' => $cfg['qty'],
                    'received_quantity' => $cfg['received'],
                    'unit_estimate' => $cfg['estimate'],
                    'target_location_id' => $location?->id,
                    'status' => $cfg['item_status'],
                    'notes' => 'Baris uji otomatis.',
                ]);
            }

            if ($proc->documents()->count() === 0) {
                $escalationService->seedStarterDocuments($proc, $staff->id);
            }

            // Seed all 6 RfqInviteStatus cases inside PRC-TEST-RFQOPEN
            if ($status === ProcurementStatus::RfqOpen->value) {
                $snapshot = $proc->rabSnapshots()->latest('version')->first()
                    ?? $rfqService->freezeRabSnapshot($proc, null, $staff->id);

                $rfqQuotes = [
                    RfqInviteStatus::Pending->value => ['vendor' => 'CV Sinar Teknologi (Pending)', 'price' => null],
                    RfqInviteStatus::Viewed->value => ['vendor' => 'PT Nusantara Media (Viewed)', 'price' => null],
                    RfqInviteStatus::Submitted->value => ['vendor' => 'PT Mitra Jaringan Utama (Submitted)', 'price' => 7200000],
                    RfqInviteStatus::RevisionRequested->value => ['vendor' => 'CV Karya Digital (Revision)', 'price' => 8100000],
                    RfqInviteStatus::Awarded->value => ['vendor' => 'PT Solusi Kampus Prima (Awarded)', 'price' => 6950000],
                    RfqInviteStatus::Closed->value => ['vendor' => 'PT Arsip Vendor Lama (Closed)', 'price' => 7850000],
                ];

                foreach ($rfqQuotes as $rfqStatus => $rfqInfo) {
                    $exists = InventoryRfqInvite::where('procurement_id', $proc->id)
                        ->where('vendor_name', $rfqInfo['vendor'])
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    $plainToken = Str::random(64);
                    $unitPrice = $rfqInfo['price'];
                    $quotedRows = $unitPrice !== null ? [[
                        'row_index' => 0,
                        'uraian' => $cfg['item_name'],
                        'qty' => $cfg['qty'],
                        'harga_vendor' => $unitPrice,
                        'subtotal_vendor' => $unitPrice * $cfg['qty'],
                    ]] : null;

                    InventoryRfqInvite::create([
                        'procurement_id' => $proc->id,
                        'rab_snapshot_id' => $snapshot->id,
                        'vendor_name' => $rfqInfo['vendor'],
                        'vendor_email' => Str::slug($rfqStatus).'@vendor-test.example',
                        'vendor_phone' => '081234567890',
                        'token_hash' => InventoryRfqInvite::hashToken($plainToken),
                        'token_encrypted' => $plainToken,
                        'status' => $rfqStatus,
                        'expires_at' => now()->addDays(7),
                        'viewed_at' => $rfqStatus !== RfqInviteStatus::Pending->value ? now()->subHours(5) : null,
                        'submitted_at' => $unitPrice !== null ? now()->subHours(2) : null,
                        'quoted_rows_json' => $quotedRows,
                        'quoted_total' => $unitPrice !== null ? $unitPrice * $cfg['qty'] : null,
                        'vendor_notes' => $unitPrice !== null ? 'Garansi resmi 3 tahun, ready stock 7 hari kerja.' : null,
                        'created_by' => $staff->id,
                    ]);
                }
            }
        }
    }

    private function seedPresenceAndOvertimeStatuses(User $fallbackUser): void
    {
        $studentStaff = User::where('is_active', true)
            ->whereHas('roles', static fn ($q) => $q->where('name', 'student-staff'))
            ->orderBy('id')
            ->first()
            ?? $fallbackUser;

        $days = [
            'tepat' => [
                'date' => now()->subDays(1),
                'jam_masuk' => '07:55:00',
                'jam_pulang' => '16:30:00',
                'total_jam' => '8 Jam 35 Menit',
                'pekerjaan' => '[TEST] Presensi Tepat Waktu — Operasional harian layanan PuTI.',
            ],
            'telat' => [
                'date' => now()->subDays(2),
                'jam_masuk' => '08:45:00',
                'jam_pulang' => '15:30:00',
                'total_jam' => '6 Jam 45 Menit',
                'pekerjaan' => '[TEST] Presensi Terlambat — Pengecekan jaringan gedung & lab.',
            ],
            'belum_pulang' => [
                'date' => now()->subDays(3),
                'jam_masuk' => '07:50:00',
                'jam_pulang' => null,
                'total_jam' => null,
                'pekerjaan' => '[TEST] Presensi Belum Check-Out — Shift berjalan.',
            ],
            'lembur' => [
                'date' => now()->subDays(4),
                'jam_masuk' => '07:50:00',
                'jam_pulang' => '18:30:00',
                'total_jam' => '10 Jam 40 Menit',
                'pekerjaan' => '[TEST] Presensi Lembur — Pemeliharaan server & jaringan luar jam kerja.',
            ],
        ];

        $seededPresences = [];
        foreach ($days as $key => $cfg) {
            $date = $cfg['date'];
            $seededPresences[$key] = Presence::updateOrCreate(
                [
                    'user_id' => $studentStaff->id,
                    'tanggal' => $date->toDateString(),
                ],
                [
                    'jam_masuk' => $cfg['jam_masuk'],
                    'jam_pulang' => $cfg['jam_pulang'],
                    'pekerjaan' => $cfg['pekerjaan'],
                    'hari' => $date->locale('id')->translatedFormat('l'),
                    'total_jam' => $cfg['total_jam'],
                    'menit_tambahan' => 0,
                ]
            );
        }

        // Seed all 3 Overtime Saldo statuses: penuh (Tersedia Penuh), sebagian (Terpakai Sebagian), habis (Habis Terpakai)
        $overtimeDefs = [
            'penuh' => [
                'date' => now()->subDays(1)->toDateString(),
                'presence_id' => $seededPresences['tepat']->id,
                'durasi_menit' => 120,
                'sisa_menit' => 120,
                'keterangan' => '[TEST] Lembur Tersedia Penuh — Maintenance jaringan malam.',
                'transfer_menit' => 0,
            ],
            'sebagian' => [
                'date' => now()->subDays(2)->toDateString(),
                'presence_id' => $seededPresences['telat']->id,
                'durasi_menit' => 120,
                'sisa_menit' => 60,
                'keterangan' => '[TEST] Lembur Terpakai Sebagian — Persiapan lab ujian.',
                'transfer_menit' => 60,
            ],
            'habis' => [
                'date' => now()->subDays(3)->toDateString(),
                'presence_id' => $seededPresences['belum_pulang']->id,
                'durasi_menit' => 90,
                'sisa_menit' => 0,
                'keterangan' => '[TEST] Lembur Habis Terpakai — Backup server akhir pekan.',
                'transfer_menit' => 90,
            ],
        ];

        foreach ($overtimeDefs as $ot) {
            $overtime = Overtime::updateOrCreate(
                [
                    'user_id' => $studentStaff->id,
                    'tanggal' => $ot['date'],
                    'keterangan' => $ot['keterangan'],
                ],
                [
                    'presence_id' => $ot['presence_id'],
                    'durasi_menit' => $ot['durasi_menit'],
                    'sisa_menit' => $ot['sisa_menit'],
                ]
            );

            if ($ot['transfer_menit'] > 0 && $overtime->transfers()->count() === 0) {
                OvertimeTransfer::create([
                    'overtime_id' => $overtime->id,
                    'presence_id' => $seededPresences['telat']->id,
                    'user_id' => $studentStaff->id,
                    'tanggal_transfer' => now()->toDateString(),
                    'durasi_menit' => $ot['transfer_menit'],
                    'keterangan' => '[TEST] Alokasi saldo lembur ke shift terlambat.',
                ]);
            }
        }
    }
}
