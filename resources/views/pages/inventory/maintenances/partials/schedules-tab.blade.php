<div x-show="currentTab === 'schedules'"
    x-data="maintenanceScheduleManager(@js([
        'storeUrl' => route('inventory.schedules.store'),
        'updateBaseUrl' => url('/inventory/schedules'),
        'defaultPicId' => auth()->id(),
    ]))"
    class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Left: Create / Edit Schedule Form -->
    <div class="bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4 h-fit">
        <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3">
            <h3 class="font-bold text-base text-gray-900 dark:text-white flex items-center gap-2">
                <iconify-icon icon="lucide:calendar-plus" class="text-lg text-amber-600" aria-hidden="true"></iconify-icon>
                <span x-text="editingId ? 'Edit Jadwal Rutin' : 'Buat Jadwal Rutin Baru'"></span>
            </h3>
            <x-button type="button" variant="secondary" size="sm" x-show="editingId" @click="resetForm()">
                Batal Edit
            </x-button>
        </div>

        <form :action="editingId ? `${updateBaseUrl}/${editingId}` : storeUrl" method="POST" class="space-y-3 text-xs">
            @csrf
            <template x-if="editingId">
                <input type="hidden" name="_method" value="PUT">
            </template>

            <div>
                <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                    Nama Jadwal Rutin <span class="text-red-500">*</span>
                </label>
                <input type="text" name="title" x-model="form.title" required
                    placeholder="Contoh: Pengecekan Mingguan PC Lab 1"
                    class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Jenis Kegiatan</label>
                    <select name="maintenance_type" x-model="form.maintenance_type" data-no-select2 required
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                        <option value="preventive">Preventive (Rutin)</option>
                        <option value="inspection">Inspection (Inspeksi)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Frekuensi</label>
                    <select name="frequency" x-model="form.frequency" data-no-select2 required
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                        @foreach ($maintenanceCycles as $cycle)
                            <option value="{{ $cycle->value }}">{{ $cycle->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div x-show="isWeekly()">
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Hari Pelaksanaan</label>
                    <select name="day_of_week" x-model="form.day_of_week" :disabled="!isWeekly()" data-no-select2
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                        <option value="1">Senin</option>
                        <option value="2">Selasa</option>
                        <option value="3">Rabu</option>
                        <option value="4">Kamis</option>
                        <option value="5">Jumat</option>
                        <option value="6">Sabtu</option>
                        <option value="7">Minggu</option>
                    </select>
                </div>

                <div x-show="!isWeekly()">
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Tanggal Setiap Periode (1-28)</label>
                    <input type="number" name="day_of_month" x-model="form.day_of_month" :disabled="isWeekly()" min="1" max="28"
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Jam Pelaksanaan</label>
                    <input type="time" name="scheduled_time" x-model="form.scheduled_time" data-no-flatpickr required
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                </div>
            </div>

            <div>
                <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                    Jadwal Mulai / Berikutnya (Opsional)
                </label>
                <input type="date" name="next_run_at" x-model="form.next_run_at" data-no-flatpickr
                    class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                <p class="text-[10px] text-gray-400 mt-1">Kosongkan untuk menghitung otomatis sesuai hari/tanggal pilihan.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Reminder (Hari Sebelum)</label>
                    <input type="number" name="remind_days_before" x-model="form.remind_days_before" min="0" max="14" required
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                </div>
                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Ulangi Jika Telat (Hari)</label>
                    <input type="number" name="overdue_repeat_days" x-model="form.overdue_repeat_days" min="1" max="14" required
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Filter Gedung</label>
                    <select name="building_id" x-model="form.building_id" data-no-select2
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                        <option value="">-- Semua Gedung --</option>
                        @foreach ($buildings as $building)
                            <option value="{{ $building->id }}">{{ $building->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Filter Ruang / Lokasi</label>
                    <select name="campus_location_id" x-model="form.campus_location_id" data-no-select2
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                        <option value="">-- Semua Lokasi --</option>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Filter Kategori</label>
                    <select name="category_filter" x-model="form.category_filter" data-no-select2
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                        <option value="">-- Semua Kategori --</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}">{{ $category }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">
                        PIC Pelaksana <span class="text-red-500">*</span>
                    </label>
                    <select name="pic_user_id" x-model="form.pic_user_id" data-no-select2 required
                        class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                        @foreach ($eligiblePics as $pic)
                            <option value="{{ $pic->id }}">{{ $pic->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="pt-1">
                <x-status-toggle name="notify_unit_head" x-model="form.notify_unit_head"
                    label="Kirim pengingat dan eskalasi ke Unit Head" />
            </div>

            <div>
                <label class="block font-bold text-gray-700 dark:text-gray-300 mb-1">Catatan</label>
                <textarea name="notes" rows="2" x-model="form.notes"
                    placeholder="Instruksi checklist atau catatan rutin..."
                    class="w-full px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800"></textarea>
            </div>

            <x-button type="submit" variant="warning" class="w-full">
                <span x-text="editingId ? 'Simpan Perubahan Jadwal' : 'Simpan Jadwal Rutin'"></span>
            </x-button>
        </form>
    </div>

    <!-- Right: Configured Schedules List -->
    <div class="lg:col-span-2 bg-white dark:bg-gray-900 rounded-3xl border border-gray-200 dark:border-gray-800 p-6 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-gray-100 dark:border-gray-800 pb-3">
            <div>
                <h3 class="font-bold text-base text-gray-900 dark:text-white">Daftar Jadwal Maintenance Rutin</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Pengingat dikirim otomatis ke PIC dan Unit Head sebelum jatuh tempo serta berulang jika terlambat.
                </p>
            </div>
        </div>

        @if ($schedules->isEmpty())
            <div class="p-12 text-center text-xs text-gray-500 dark:text-gray-400">
                Belum ada jadwal maintenance rutin yang dikonfigurasi.
            </div>
        @else
            <div class="space-y-3">
                @foreach ($schedules as $sched)
                    @php
                        $isOverdue = $sched->isOverdue();
                        $isDueSoon = $sched->isDueSoon();
                        $activeBatch = $sched->activeBatch();
                        $statusBadge = match (true) {
                            ! $sched->is_active => ['Nonaktif', 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'],
                            $isOverdue => ['Terlambat '.$sched->overdueDays().' Hari', 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300'],
                            $isDueSoon => ['Jatuh Tempo', 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300'],
                            default => ['Aktif', 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300'],
                        };
                        $editPayload = [
                            'id' => $sched->id,
                            'title' => $sched->title,
                            'maintenance_type' => $sched->maintenance_type,
                            'frequency' => $sched->frequency,
                            'day_of_week' => $sched->day_of_week ?? 1,
                            'day_of_month' => $sched->day_of_month ?? 1,
                            'scheduled_time' => substr((string) ($sched->scheduled_time ?: '09:00'), 0, 5),
                            'next_run_at' => $sched->next_run_at?->format('Y-m-d') ?? '',
                            'remind_days_before' => $sched->remind_days_before,
                            'overdue_repeat_days' => $sched->overdue_repeat_days,
                            'building_id' => $sched->building_id ? (string) $sched->building_id : '',
                            'campus_location_id' => $sched->campus_location_id ? (string) $sched->campus_location_id : '',
                            'category_filter' => $sched->category_filter ?? '',
                            'pic_user_id' => (string) $sched->pic_user_id,
                            'notify_unit_head' => (bool) $sched->notify_unit_head,
                            'notes' => $sched->notes ?? '',
                        ];
                    @endphp
                    <div data-schedule-card class="rounded-2xl border {{ $isOverdue ? 'border-rose-200 dark:border-rose-900/70 bg-rose-50/40 dark:bg-rose-950/15' : 'border-gray-200 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-800/40' }} p-4 space-y-3 text-xs">
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono font-bold text-amber-700 dark:text-amber-400">{{ $sched->schedule_code }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $statusBadge[1] }}">{{ $statusBadge[0] }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-purple-50 text-purple-700 dark:bg-purple-950/50 dark:text-purple-300">
                                        {{ $sched->frequency_label }}
                                    </span>
                                    @if ($activeBatch)
                                        <a href="{{ route('inventory.bulk.show', $activeBatch) }}"
                                            class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300">
                                            Batch Berjalan: {{ $activeBatch->batch_code }}
                                        </a>
                                    @endif
                                </div>
                                <h4 class="font-bold text-sm text-gray-900 dark:text-white">{{ $sched->title }}</h4>
                                <p class="text-[11px] text-gray-600 dark:text-gray-400">
                                    Jadwal: <strong>{{ $sched->schedule_summary }}</strong>
                                    · Berikutnya: <strong>{{ $sched->next_run_at?->translatedFormat('j F Y, H:i') ?? '-' }}</strong>
                                    · PIC: <strong>{{ $sched->pic?->name ?? '-' }}</strong>
                                    @if ($sched->notify_unit_head)
                                        · <span class="text-amber-700 dark:text-amber-400">+ Unit Head</span>
                                    @endif
                                </p>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                    Cakupan:
                                    {{ $sched->building?->name ?? 'Semua Gedung' }}
                                    / {{ $sched->campusLocation?->name ?? 'Semua Lokasi' }}
                                    / {{ $sched->category_filter ?: 'Semua Kategori' }}
                                    @if ($sched->last_completed_at)
                                        · Terakhir selesai: {{ $sched->last_completed_at->translatedFormat('j F Y, H:i') }}
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                @if ($activeBatch)
                                    <x-button :href="route('inventory.bulk.show', $activeBatch)" variant="table-blue" size="table">
                                        Buka Batch
                                    </x-button>
                                @else
                                    <form action="{{ route('inventory.schedules.start', $sched) }}" method="POST">
                                        @csrf
                                        <x-button type="submit" variant="primary" size="table">
                                            Jalankan Sekarang
                                        </x-button>
                                    </form>
                                @endif

                                <x-action-menu label="Aksi jadwal {{ $sched->schedule_code }}" width="w-48">
                                    <button type="button" role="menuitem"
                                        @click="loadForEdit({{ Js::from($editPayload) }})"
                                        class="w-full flex items-center gap-2.5 px-3.5 py-2 text-left text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                                        <iconify-icon icon="lucide:pencil" class="text-sm text-telkom-600 shrink-0" aria-hidden="true"></iconify-icon>
                                        <span>Edit Jadwal</span>
                                    </button>
                                    @if ($activeBatch)
                                        <a href="{{ route('inventory.bulk.show', $activeBatch) }}" role="menuitem"
                                            class="flex items-center gap-2.5 px-3.5 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 transition">
                                            <iconify-icon icon="lucide:layers" class="text-sm text-blue-500 shrink-0" aria-hidden="true"></iconify-icon>
                                            <span>Buka Batch Berjalan</span>
                                        </a>
                                    @endif
                                </x-action-menu>

                                <form action="{{ route('inventory.schedules.toggle', $sched) }}" method="POST" class="inline-flex items-center px-1">
                                    @csrf
                                    @method('PATCH')
                                    <x-status-toggle mode="submit" :checked="(bool) $sched->is_active"
                                        title="Aktifkan / Nonaktifkan jadwal rutin" />
                                </form>

                                <form action="{{ route('inventory.schedules.destroy', $sched) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <x-hold-delete-button label="Tahan Hapus" holding-label="Menghapus..." done-label="Menghapus..."
                                        size="sm" variant="table-danger" />
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
    function maintenanceScheduleManager(config) {
        const emptyForm = () => ({
            title: '',
            maintenance_type: 'preventive',
            frequency: 'weekly',
            day_of_week: 1,
            day_of_month: 1,
            scheduled_time: '09:00',
            next_run_at: '',
            remind_days_before: 2,
            overdue_repeat_days: 2,
            building_id: '',
            campus_location_id: '',
            category_filter: '',
            pic_user_id: String(config.defaultPicId || ''),
            notify_unit_head: true,
            notes: '',
        });

        return {
            storeUrl: config.storeUrl,
            updateBaseUrl: config.updateBaseUrl,
            editingId: null,
            form: emptyForm(),
            isWeekly() {
                return this.form.frequency === 'weekly' || this.form.frequency === 'biweekly';
            },
            loadForEdit(payload) {
                this.editingId = payload.id;
                this.form = {
                    title: payload.title || '',
                    maintenance_type: payload.maintenance_type || 'preventive',
                    frequency: payload.frequency || 'weekly',
                    day_of_week: payload.day_of_week || 1,
                    day_of_month: payload.day_of_month || 1,
                    scheduled_time: payload.scheduled_time || '09:00',
                    next_run_at: payload.next_run_at || '',
                    remind_days_before: payload.remind_days_before ?? 2,
                    overdue_repeat_days: payload.overdue_repeat_days ?? 2,
                    building_id: payload.building_id || '',
                    campus_location_id: payload.campus_location_id || '',
                    category_filter: payload.category_filter || '',
                    pic_user_id: String(payload.pic_user_id || config.defaultPicId || ''),
                    notify_unit_head: Boolean(payload.notify_unit_head),
                    notes: payload.notes || '',
                };
            },
            resetForm() {
                this.editingId = null;
                this.form = emptyForm();
            },
        };
    }
</script>
@endpush
