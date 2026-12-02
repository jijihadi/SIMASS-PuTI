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

            return [
                'overall' => [
                    'status' => $overallStatus,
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
                'downtime_minutes' => $entry['downtime_minutes'] ?? 0,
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
}
