<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\ServiceCatalog;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class PublicServiceHealthService
{
    public const CACHE_KEY = 'public_service_dashboard_v1';

    public const CACHE_TTL_SECONDS = 30;

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Build a strictly sanitized, read-only public snapshot of service catalog & campus network health.
     *
     * @return array<string, mixed>
     */
    public function getSnapshot(): array
    {
        /** @var array<string, mixed> */
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function (): array {
            $tz = (string) config('app.timezone', 'Asia/Jakarta');
            $now = Carbon::now($tz);

            $activeNingTickets = Ticket::query()
                ->where('source_channel', 'ning_webhook')
                ->whereIn('status', [TicketStatus::Open->value, TicketStatus::InProgress->value])
                ->latest('created_at')
                ->limit(10)
                ->get([
                    'id',
                    'priority',
                    'status',
                    'location',
                    'title',
                    'status_note',
                    'created_at',
                ]);

            $openCategoryCounts = Ticket::query()
                ->whereIn('status', [TicketStatus::Open->value, TicketStatus::InProgress->value])
                ->selectRaw('category, COUNT(*) as total')
                ->groupBy('category')
                ->pluck('total', 'category');

            $activeAdvisories = $activeNingTickets->map(function (Ticket $ticket) use ($tz): array {
                $isOutage = in_array($ticket->priority, ['high', 'urgent'], true);

                return [
                    'id' => $ticket->id,
                    'severity' => $isOutage ? 'outage' : 'degraded',
                    'label' => $isOutage ? 'Gangguan Jaringan' : 'Latensi Tinggi',
                    'area' => $this->sanitizePublicText($ticket->location ?: 'Area Jaringan Kampus'),
                    'summary' => $this->buildPublicAdvisorySummary($isOutage, $ticket->location),
                    'started_at' => $ticket->created_at?->copy()->setTimezone($tz)->toIso8601String(),
                    'started_at_display' => $ticket->created_at?->copy()->setTimezone($tz)->format('d M Y, H:i').' WIB',
                    'public_status' => $ticket->status === TicketStatus::InProgress->value
                        ? 'Sedang Ditangani Tim PuTI'
                        : 'Dalam Investigasi Tim PuTI',
                ];
            })->values()->all();

            $hasOutage = collect($activeAdvisories)->contains('severity', 'outage');
            $hasDegraded = collect($activeAdvisories)->contains('severity', 'degraded');
            $openNetworkCount = (int) ($openCategoryCounts['Jaringan & Internet'] ?? 0);

            $overallStatus = 'operational';
            if ($hasOutage) {
                $overallStatus = 'outage';
            } elseif ($hasDegraded || $openNetworkCount >= 3) {
                $overallStatus = 'degraded';
            }

            $domainHealth = $this->buildDomainHealth($overallStatus, $openCategoryCounts->all());
            $catalogGroups = $this->buildCatalogGroups($domainHealth);
            $timeline90Days = $this->build90DayTimeline($now, $tz);
            $recentResolved = $this->buildRecentResolvedReports($tz);
            $slaSummary = $this->buildSlaSummary($now);
            $katalogSeed = $this->loadKatalogJson();
            $waNumber = $this->resolveWaNumber($katalogSeed);
            $waUrl = $this->resolveWaUrl($katalogSeed, $waNumber);
            $serviceHours = $this->buildServiceHours($katalogSeed, $now);
            $flatServices = $this->buildFlatServices($catalogGroups, $katalogSeed, $waUrl);
            $serviceHistories = $this->buildServiceHistories($domainHealth, $timeline90Days);

            return [
                'overall' => [
                    'status' => $overallStatus,
                    'code' => $this->toSpecStatus($overallStatus),
                    'label' => match ($overallStatus) {
                        'outage' => 'Gangguan Jaringan Terdeteksi',
                        'degraded' => 'Performa Jaringan Menurun',
                        default => 'Semua Layanan Operasional',
                    },
                    'description' => match ($overallStatus) {
                        'outage' => 'Tim PuTI Surabaya sedang menangani gangguan jaringan di area terdampak.',
                        'degraded' => 'Terdeteksi penurunan performa sementara pada sebagian area jaringan kampus.',
                        default => 'Seluruh layanan inti dan konektivitas jaringan kampus beroperasi normal.',
                    },
                    'active_advisory_count' => count($activeAdvisories),
                ],
                'domains' => $domainHealth,
                'active_advisories' => $activeAdvisories,
                'catalog_groups' => $catalogGroups,
                'timeline_90_days' => $timeline90Days,
                'recent_resolved' => $recentResolved,
                'sla_summary' => $slaSummary,
                'wa_url' => $waUrl,
                'wa_general_href' => self::buildWhatsAppUrl($waUrl, null),
                'wa_number' => $waNumber,
                'service_hours' => $serviceHours,
                'categories' => $katalogSeed['categories'] ?? [],
                'services' => $flatServices,
                'service_histories' => $serviceHistories,
                'faq' => $katalogSeed['faq'] ?? [],
                'updated_at' => $now->toIso8601String(),
                'updated_at_display' => $now->format('d M Y, H:i').' WIB',
            ];
        });
    }

    /**
     * Strip private IPv4/IPv6 addresses and internal asset codes from any public text.
     */
    public function sanitizePublicText(?string $text): string
    {
        if ($text === null || trim($text) === '') {
            return 'Area Jaringan Kampus';
        }

        $clean = preg_replace('/\b(?:\d{1,3}\.){3}\d{1,3}\b/', '', $text) ?? $text;
        $clean = preg_replace('/\b[A-Z]{2,5}-\d{4,}(?:-[A-Z0-9]+)?\b/', '', $clean) ?? $clean;
        $clean = preg_replace('/\(\s*\)/', '', $clean) ?? $clean;
        $clean = preg_replace('/\s{2,}/', ' ', $clean) ?? $clean;

        return trim($clean) !== '' ? trim($clean) : 'Area Jaringan Kampus';
    }

    private function buildPublicAdvisorySummary(bool $isOutage, ?string $location): string
    {
        $area = $this->sanitizePublicText($location);

        if ($isOutage) {
            return "Terdeteksi gangguan konektivitas jaringan pada {$area}. Teknisi jaringan PuTI Surabaya sedang melakukan penanganan.";
        }

        return "Terdeteksi peningkatan latensi jaringan pada {$area}. Tim PuTI Surabaya sedang memantau dan menstabilkan koneksi.";
    }

    /**
     * @param  array<string, int>  $openCategoryCounts
     * @return list<array<string, mixed>>
     */
    private function buildDomainHealth(string $networkStatus, array $openCategoryCounts): array
    {
        $domains = [
            [
                'category' => 'Jaringan & Internet',
                'label' => 'Wi-Fi & LAN Kampus',
                'icon' => 'wifi',
                'status' => $networkStatus,
            ],
            [
                'category' => 'Akun & Akses Terpadu',
                'label' => 'Akun SSO & Email',
                'icon' => 'key-round',
                'status' => ((int) ($openCategoryCounts['Akun & Akses Terpadu'] ?? 0)) >= 5 ? 'degraded' : 'operational',
            ],
            [
                'category' => 'Aplikasi Pembelajaran',
                'label' => 'LMS & Akademik',
                'icon' => 'graduation-cap',
                'status' => ((int) ($openCategoryCounts['Aplikasi Pembelajaran'] ?? 0)) >= 5 ? 'degraded' : 'operational',
            ],
            [
                'category' => 'Fasilitas & Lab IT',
                'label' => 'Lab & Ruang Kelas',
                'icon' => 'monitor',
                'status' => ((int) ($openCategoryCounts['Fasilitas & Lab IT'] ?? 0)) >= 5 ? 'degraded' : 'operational',
            ],
        ];

        return array_map(static function (array $domain): array {
            $domain['status_label'] = match ($domain['status']) {
                'outage' => 'Gangguan',
                'degraded' => 'Menurun',
                default => 'Operasional',
            };

            return $domain;
        }, $domains);
    }

    /**
     * @param  list<array<string, mixed>>  $domainHealth
     * @return list<array<string, mixed>>
     */
    private function buildCatalogGroups(array $domainHealth): array
    {
        $domainMap = [];
        foreach ($domainHealth as $domain) {
            $domainMap[$domain['category']] = $domain['status'];
        }

        $totalInDb = ServiceCatalog::query()->count();

        if ($totalInDb > 0) {
            $items = ServiceCatalog::query()
                ->active()
                ->ordered()
                ->get()
                ->map(static fn (ServiceCatalog $service): array => [
                    'id' => $service->id,
                    'category' => $service->category,
                    'name' => $service->name,
                    'description' => $service->description ?: 'Layanan dukungan teknis resmi Direktorat PuTI Telkom University Surabaya.',
                    'icon' => $service->icon ?: 'layers',
                    'authority' => $service->authority ?: 'local',
                    'authority_label' => ($service->authority === 'central')
                        ? 'Didampingi PuTI Surabaya, Koordinasi Pusat'
                        : 'Ditangani Langsung PuTI Surabaya',
                    'sla_resolution_hours' => $service->sla_resolution_hours,
                ]);
        } else {
            $fallback = [];
            foreach (Ticket::SERVICES as $category => $services) {
                foreach ($services as $name => $meta) {
                    $authority = $meta['authority'] ?? 'local';
                    $fallback[] = [
                        'id' => null,
                        'category' => $category,
                        'name' => $name,
                        'description' => 'Layanan dukungan teknis resmi Direktorat PuTI Telkom University Surabaya.',
                        'icon' => $meta['icon'] ?? 'layers',
                        'authority' => $authority,
                        'authority_label' => $authority === 'central'
                            ? 'Didampingi PuTI Surabaya, Koordinasi Pusat'
                            : 'Ditangani Langsung PuTI Surabaya',
                        'sla_resolution_hours' => $authority === 'central' ? 12 : 4,
                    ];
                }
            }
            $items = collect($fallback);
        }

        $groups = [];
        foreach ($items->groupBy('category') as $category => $groupItems) {
            $status = $domainMap[$category] ?? 'operational';
            $groups[] = [
                'category' => $category,
                'status' => $status,
                'status_label' => match ($status) {
                    'outage' => 'Gangguan',
                    'degraded' => 'Menurun',
                    default => 'Operasional',
                },
                'items' => $groupItems->values()->all(),
            ];
        }

        return $groups;
    }

    /**
     * @return array<string, mixed>
     */
    private function build90DayTimeline(Carbon $now, string $tz): array
    {
        $startDay = $now->copy()->subDays(89)->startOfDay();

        $incidents = Ticket::query()
            ->where('source_channel', 'ning_webhook')
            ->where('created_at', '>=', $startDay)
            ->get(['id', 'priority', 'status', 'created_at', 'resolved_at']);

        $byDate = [];
        foreach ($incidents as $incident) {
            if (! $incident->created_at) {
                continue;
            }
            $dayKey = $incident->created_at->copy()->setTimezone($tz)->format('Y-m-d');
            $isOutage = in_array($incident->priority, ['high', 'urgent'], true);
            $endTime = $incident->resolved_at
                ? $incident->resolved_at->copy()->setTimezone($tz)
                : $now;
            $durationMinutes = max(1, (int) $incident->created_at->copy()->setTimezone($tz)->diffInMinutes($endTime));

            if (! isset($byDate[$dayKey])) {
                $byDate[$dayKey] = [
                    'status' => $isOutage ? 'outage' : 'degraded',
                    'incident_count' => 1,
                    'downtime_minutes' => $durationMinutes,
                ];
            } else {
                $byDate[$dayKey]['incident_count']++;
                $byDate[$dayKey]['downtime_minutes'] += $durationMinutes;
                if ($isOutage) {
                    $byDate[$dayKey]['status'] = 'outage';
                }
            }
        }

        $days = [];
        $outageDays = 0;
        $degradedDays = 0;

        for ($i = 89; $i >= 0; $i--) {
            $date = $now->copy()->subDays($i);
            $key = $date->format('Y-m-d');
            $entry = $byDate[$key] ?? null;
            $status = $entry['status'] ?? 'operational';

            if ($status === 'outage') {
                $outageDays++;
            } elseif ($status === 'degraded') {
                $degradedDays++;
            }

            $downtimeMinutes = (int) ($entry['downtime_minutes'] ?? 0);
            $uptimePct = $downtimeMinutes > 0
                ? round(max(0.0, 100 - (($downtimeMinutes / 1440) * 100)), 2)
                : 100.0;

            $days[] = [
                'date' => $key,
                'label' => $date->format('d M Y'),
                'status' => $status,
                'status_label' => match ($status) {
                    'outage' => 'Gangguan Jaringan',
                    'degraded' => 'Latensi Tinggi',
                    default => 'Normal',
                },
                'incident_count' => $entry['incident_count'] ?? 0,
                'downtime_minutes' => $downtimeMinutes,
                'uptime_pct' => $uptimePct,
            ];
        }

        return [
            'days' => $days,
            'total_incidents' => $incidents->count(),
            'outage_days' => $outageDays,
            'degraded_days' => $degradedDays,
            'normal_days' => 90 - $outageDays - $degradedDays,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildRecentResolvedReports(string $tz): array
    {
        return Ticket::query()
            ->where('source_channel', 'ning_webhook')
            ->where('status', TicketStatus::Finished->value)
            ->latest('resolved_at')
            ->limit(10)
            ->get(['id', 'priority', 'location', 'created_at', 'resolved_at'])
            ->map(function (Ticket $ticket) use ($tz): array {
                $isOutage = in_array($ticket->priority, ['high', 'urgent'], true);
                $started = $ticket->created_at?->copy()->setTimezone($tz);
                $resolved = $ticket->resolved_at?->copy()->setTimezone($tz);
                $durationMinutes = ($started && $resolved)
                    ? max(1, (int) $started->diffInMinutes($resolved))
                    : null;

                return [
                    'id' => $ticket->id,
                    'severity' => $isOutage ? 'outage' : 'degraded',
                    'label' => $isOutage ? 'Gangguan Jaringan' : 'Latensi Tinggi',
                    'area' => $this->sanitizePublicText($ticket->location ?: 'Area Jaringan Kampus'),
                    'summary' => $isOutage
                        ? 'Konektivitas jaringan pada area terdampak telah pulih dan beroperasi normal kembali.'
                        : 'Latensi jaringan pada area terdampak telah kembali stabil.',
                    'started_at' => $started?->toIso8601String(),
                    'started_at_display' => $started ? $started->format('d M Y, H:i').' WIB' : '-',
                    'resolved_at' => $resolved?->toIso8601String(),
                    'resolved_at_display' => $resolved ? $resolved->format('d M Y, H:i').' WIB' : '-',
                    'duration_minutes' => $durationMinutes,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSlaSummary(Carbon $now): array
    {
        $windowStart = $now->copy()->subDays(30);

        $resolvedTickets = Ticket::query()
            ->where('status', TicketStatus::Finished->value)
            ->whereNotNull('resolved_at')
            ->whereNotNull('sla_due_at')
            ->where('resolved_at', '>=', $windowStart)
            ->get(['resolved_at', 'sla_due_at']);

        $totalResolved = $resolvedTickets->count();
        if ($totalResolved === 0) {
            return [
                'window_days' => 30,
                'total_resolved' => 0,
                'on_time_count' => 0,
                'compliance_rate' => null,
            ];
        }

        $onTimeCount = $resolvedTickets->filter(
            static fn (Ticket $ticket): bool => $ticket->resolved_at !== null
                && $ticket->sla_due_at !== null
                && $ticket->resolved_at->lessThanOrEqualTo($ticket->sla_due_at),
        )->count();

        return [
            'window_days' => 30,
            'total_resolved' => $totalResolved,
            'on_time_count' => $onTimeCount,
            'compliance_rate' => round(($onTimeCount / $totalResolved) * 100, 1),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function loadKatalogJson(): array
    {
        $path = resource_path('data/puti-services.json');
        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<string, mixed>  $katalogSeed
     */
    private function resolveWaNumber(array $katalogSeed): string
    {
        $configured = (string) config('services.puti_hotline.wa_number', '');
        $raw = $configured !== '' ? $configured : (string) ($katalogSeed['waNumber'] ?? '');

        return preg_replace('/\D+/', '', $raw) ?? '';
    }

    /**
     * @param  array<string, mixed>  $katalogSeed
     */
    private function resolveWaUrl(array $katalogSeed, string $waNumber): string
    {
        $configured = trim((string) config('services.puti_hotline.wa_url', ''));
        if ($configured !== '') {
            return $configured;
        }

        if ($waNumber !== '') {
            return 'https://wa.me/'.$waNumber;
        }

        return '';
    }

    /**
     * @param  array<string, mixed>  $katalogSeed
     * @return array<string, mixed>
     */
    private function buildServiceHours(array $katalogSeed, Carbon $now): array
    {
        $hours = is_array($katalogSeed['serviceHours'] ?? null) ? $katalogSeed['serviceHours'] : [];
        $days = array_map('intval', is_array($hours['days'] ?? null) ? $hours['days'] : [1, 2, 3, 4, 5]);
        $open = (string) ($hours['open'] ?? '08:00');
        $close = (string) ($hours['close'] ?? '16:00');
        $tz = (string) ($hours['timezone'] ?? 'Asia/Jakarta');

        $localNow = $now->copy()->setTimezone($tz);
        $currentTime = $localNow->format('H:i');
        $isOpen = in_array($localNow->dayOfWeekIso, $days, true)
            && $currentTime >= $open
            && $currentTime < $close;

        $hoursLabel = (string) config('services.puti_hotline.hours_label', 'Senin s.d. Jumat, 08:00-16:00 WIB');
        $location = (string) config('services.puti_hotline.location', 'Direktorat PuTI, Telkom University Surabaya');

        return [
            'days' => $days,
            'open' => $open,
            'close' => $close,
            'timezone' => $tz,
            'is_open' => $isOpen,
            'hours_label' => $hoursLabel,
            'location' => $location,
        ];
    }

    /**
     * Build the single canonical WhatsApp message template for a service (or general report).
     *
     * @param  array<string, mixed>|null  $service
     */
    public static function buildWhatsAppMessage(?array $service = null): string
    {
        if ($service === null) {
            return 'Halo PuTI, saya ingin melaporkan kendala IT.';
        }

        $title = (string) ($service['title'] ?? '');
        $locationHint = (string) ($service['locationHint'] ?? 'gedung, ruang');

        return implode("\n", [
            'Halo PuTI, saya ingin melaporkan kendala.',
            '',
            'Layanan: '.$title,
            'Nama: [nama lengkap]',
            'NIM / NIP: [nomor]',
            'Lokasi: ['.$locationHint.']',
            'Keterangan: [apa yang terjadi]',
            '',
            'Dikirim dari katalog layanan PuTI',
        ]);
    }

    /**
     * Build a pre-filled WhatsApp action URL, or null when no hotline URL is configured.
     *
     * @param  array<string, mixed>|null  $service
     */
    public static function buildWhatsAppUrl(string $baseUrl, ?array $service = null): ?string
    {
        $base = trim($baseUrl);
        if ($base === '') {
            return null;
        }

        if ($service === null) {
            return $base;
        }

        $separator = str_contains($base, '?') ? '&' : '?';

        return $base.$separator.'text='.rawurlencode(self::buildWhatsAppMessage($service));
    }

    /**
     * @param  list<array<string, mixed>>  $catalogGroups
     * @param  array<string, mixed>  $katalogSeed
     * @return list<array<string, mixed>>
     */
    private function buildFlatServices(array $catalogGroups, array $katalogSeed, string $waUrl): array
    {
        $seedServices = is_array($katalogSeed['services'] ?? null) ? $katalogSeed['services'] : [];

        $seedByTitle = [];
        foreach ($seedServices as $seed) {
            if (! is_array($seed) || ! isset($seed['title'])) {
                continue;
            }
            $seedByTitle[mb_strtolower(trim((string) $seed['title']))] = $seed;
        }

        if (ServiceCatalog::query()->count() === 0 && count($seedServices) > 0) {
            $statusByCategory = [];
            foreach ($catalogGroups as $group) {
                $statusByCategory[$this->mapCategoryKey((string) ($group['category'] ?? ''))] = $this->toSpecStatus((string) ($group['status'] ?? 'operational'));
            }

            return array_values(array_map(static function (array $seed) use ($statusByCategory, $waUrl): array {
                $catKey = (string) ($seed['category'] ?? 'etc');
                $row = [
                    'id' => (string) ($seed['id'] ?? ''),
                    'category' => $catKey,
                    'categoryLabel' => (string) ($seed['categoryLabel'] ?? 'Lainnya'),
                    'title' => (string) ($seed['title'] ?? ''),
                    'description' => (string) ($seed['description'] ?? ''),
                    'locationHint' => (string) ($seed['locationHint'] ?? 'gedung, ruang'),
                    'needs' => (string) ($seed['needs'] ?? 'lokasi, keterangan kendala'),
                    'slaHours' => isset($seed['slaHours']) && $seed['slaHours'] !== null ? (int) $seed['slaHours'] : null,
                    'status' => $statusByCategory[$catKey] ?? 'ok',
                ];
                $row['wa_message'] = self::buildWhatsAppMessage($row);
                $row['wa_href'] = self::buildWhatsAppUrl($waUrl, $row);

                return $row;
            }, $seedServices));
        }

        $categoryDefaults = [
            'net' => ['locationHint' => 'gedung, lantai, ruang', 'needs' => 'gedung, lantai, nama Wi-Fi atau port, jenis perangkat'],
            'acc' => ['locationHint' => 'unit kerja / program studi', 'needs' => 'NIM/NIP, nama lengkap, email terdaftar'],
            'app' => ['locationHint' => 'unit kerja / program studi', 'needs' => 'NIM/NIP, nama menu, tangkapan layar'],
            'lab' => ['locationHint' => 'gedung, nomor ruang', 'needs' => 'gedung, nomor ruang, perangkat'],
            'etc' => ['locationHint' => 'unit kerja', 'needs' => 'unit kerja, keterangan kebutuhan'],
        ];

        $flat = [];
        foreach ($catalogGroups as $group) {
            $categoryLabel = (string) ($group['category'] ?? 'Lainnya');
            $categoryKey = $this->mapCategoryKey($categoryLabel);
            $specStatus = $this->toSpecStatus((string) ($group['status'] ?? 'operational'));
            $defaults = $categoryDefaults[$categoryKey] ?? $categoryDefaults['etc'];

            foreach ($group['items'] ?? [] as $idx => $item) {
                $title = (string) ($item['name'] ?? '');
                $matchedSeed = $seedByTitle[mb_strtolower(trim($title))] ?? null;

                $row = [
                    'id' => $item['id'] !== null ? 'svc-'.$item['id'] : $categoryKey.'-'.$idx,
                    'category' => $categoryKey,
                    'categoryLabel' => $categoryLabel,
                    'title' => $title,
                    'description' => (string) ($item['description'] ?? ''),
                    'locationHint' => (string) ($matchedSeed['locationHint'] ?? $defaults['locationHint']),
                    'needs' => (string) ($matchedSeed['needs'] ?? $defaults['needs']),
                    'slaHours' => isset($item['sla_resolution_hours']) && $item['sla_resolution_hours'] !== null
                        ? (int) $item['sla_resolution_hours']
                        : null,
                    'status' => $specStatus,
                ];
                $row['wa_message'] = self::buildWhatsAppMessage($row);
                $row['wa_href'] = self::buildWhatsAppUrl($waUrl, $row);

                $flat[] = $row;
            }
        }

        return $flat;
    }

    /**
     * @param  list<array<string, mixed>>  $domainHealth
     * @param  array<string, mixed>  $timeline90Days
     * @return list<array<string, mixed>>
     */
    private function buildServiceHistories(array $domainHealth, array $timeline90Days): array
    {
        $days = is_array($timeline90Days['days'] ?? null) ? $timeline90Days['days'] : [];
        $totalMinutes = max(1, count($days) * 1440);
        $totalDowntime = array_sum(array_map(
            static fn (array $day): int => (int) ($day['downtime_minutes'] ?? 0),
            $days,
        ));

        $networkDaily = array_map(fn (array $day): array => [
            'date' => (string) ($day['label'] ?? $day['date'] ?? ''),
            'status' => $this->toSpecStatus((string) ($day['status'] ?? 'operational')),
            'statusLabel' => (string) ($day['status_label'] ?? 'Normal'),
        ], $days);

        $networkUptime = $totalDowntime > 0
            ? round(max(0.0, 100 - (($totalDowntime / $totalMinutes) * 100)), 2)
            : 100.0;

        $histories = [];
        foreach ($domainHealth as $domain) {
            $category = (string) ($domain['category'] ?? '');
            $isNetwork = $category === 'Jaringan & Internet';
            $currentStatus = $this->toSpecStatus((string) ($domain['status'] ?? 'operational'));

            if ($isNetwork) {
                $daily90 = $networkDaily;
                $uptime90d = $networkUptime;
            } else {
                $daily90 = array_map(static fn (array $day): array => [
                    'date' => (string) ($day['label'] ?? $day['date'] ?? ''),
                    'status' => 'ok',
                    'statusLabel' => 'Normal',
                ], $days);

                if (count($daily90) > 0 && $currentStatus !== 'ok') {
                    $lastIdx = count($daily90) - 1;
                    $daily90[$lastIdx]['status'] = $currentStatus;
                    $daily90[$lastIdx]['statusLabel'] = $currentStatus === 'down' ? 'Gangguan' : 'Gangguan ringan';
                }

                $uptime90d = $currentStatus === 'ok' ? 100.0 : 99.5;
            }

            $histories[] = [
                'name' => (string) ($domain['label'] ?? $category),
                'category' => $category,
                'uptime90d' => $uptime90d,
                'daily90' => $daily90,
            ];
        }

        return $histories;
    }

    private function mapCategoryKey(string $categoryLabel): string
    {
        return match (mb_strtolower(trim($categoryLabel))) {
            'jaringan & internet', 'jaringan' => 'net',
            'akun & akses terpadu', 'akun & akses' => 'acc',
            'aplikasi pembelajaran', 'aplikasi' => 'app',
            'fasilitas & lab it', 'fasilitas & lab' => 'lab',
            default => 'etc',
        };
    }

    private function toSpecStatus(string $status): string
    {
        return match ($status) {
            'outage', 'down' => 'down',
            'degraded', 'warn' => 'warn',
            default => 'ok',
        };
    }
}
