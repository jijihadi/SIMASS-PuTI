<?php

namespace Database\Seeders;

use App\Models\ServiceCatalog;
use Illuminate\Database\Seeder;

class ServiceCatalogSeeder extends Seeder
{
    /**
     * Seed default PuTI Surabaya service catalog items idempotently.
     */
    public function run(): void
    {
        $items = [
            [
                'category' => 'Jaringan & Internet',
                'name' => 'Wi-Fi Kampus (Eduroam / TelU-Guest)',
                'description' => 'Kendala koneksi Wi-Fi kampus, login Eduroam, sinyal lemah, atau perangkat gagal tersambung di area gedung.',
                'icon' => 'wifi',
                'authority' => 'local',
                'sla_resolution_hours' => 4,
                'sort_order' => 10,
            ],
            [
                'category' => 'Jaringan & Internet',
                'name' => 'Jaringan Kabel LAN Gedung / Ruangan',
                'description' => 'Perbaikan port LAN ruangan, kabel jaringan tidak terdeteksi, atau gangguan koneksi kabel di ruang kerja dan lab.',
                'icon' => 'cable',
                'authority' => 'local',
                'sla_resolution_hours' => 4,
                'sort_order' => 20,
            ],
            [
                'category' => 'Akun & Akses Terpadu',
                'name' => 'Akun iGracias & Single Sign-On (SSO)',
                'description' => 'Pendampingan kendala login SSO, reset akses akun iGracias, dan sinkronisasi data akun civitas akademika.',
                'icon' => 'key-round',
                'authority' => 'central',
                'sla_resolution_hours' => 8,
                'sort_order' => 30,
            ],
            [
                'category' => 'Akun & Akses Terpadu',
                'name' => 'Email Kampus & Lisensi Microsoft 365',
                'description' => 'Bantuan akses email resmi kampus, aktivasi lisensi Microsoft 365, dan pendampingan kendala autentikasi MFA.',
                'icon' => 'mail',
                'authority' => 'central',
                'sla_resolution_hours' => 12,
                'sort_order' => 40,
            ],
            [
                'category' => 'Aplikasi Pembelajaran',
                'name' => 'LMS CeLOE & Perkuliahan Daring',
                'description' => 'Pendampingan kendala akses kelas di LMS CeLOE, unggah materi, kuis daring, dan integrasi akun kuliah.',
                'icon' => 'graduation-cap',
                'authority' => 'central',
                'sla_resolution_hours' => 12,
                'sort_order' => 50,
            ],
            [
                'category' => 'Aplikasi Pembelajaran',
                'name' => 'Sistem Informasi Akademik Lokal',
                'description' => 'Dukungan teknis aplikasi internal kampus Surabaya, portal layanan unit, serta kendala akses fitur lokal.',
                'icon' => 'layout-dashboard',
                'authority' => 'local',
                'sla_resolution_hours' => 12,
                'sort_order' => 60,
            ],
            [
                'category' => 'Fasilitas & Lab IT',
                'name' => 'Komputer Laboratorium / PC Kerja',
                'description' => 'Perbaikan perangkat keras dan lunak PC laboratorium komputer, instalasi software praktikum, dan pemeliharaan unit.',
                'icon' => 'monitor',
                'authority' => 'local',
                'sla_resolution_hours' => 24,
                'sort_order' => 70,
            ],
            [
                'category' => 'Fasilitas & Lab IT',
                'name' => 'Proyektor / Perangkat Ruang Kelas',
                'description' => 'Penanganan proyektor kelas, kabel HDMI/VGA, audio ruang kuliah, dan perangkat presentasi pendukung perkuliahan.',
                'icon' => 'projector',
                'authority' => 'local',
                'sla_resolution_hours' => 4,
                'sort_order' => 80,
            ],
            [
                'category' => 'Lainnya',
                'name' => 'Konsultasi / Kendala IT Lainnya',
                'description' => 'Permohonan konsultasi teknis, dukungan acara kampus, atau pelaporan kendala IT di luar kategori standar.',
                'icon' => 'help-circle',
                'authority' => 'local',
                'sla_resolution_hours' => 24,
                'sort_order' => 90,
            ],
        ];

        foreach ($items as $item) {
            ServiceCatalog::firstOrCreate(
                [
                    'category' => $item['category'],
                    'name' => $item['name'],
                ],
                [
                    'description' => $item['description'],
                    'icon' => $item['icon'],
                    'authority' => $item['authority'],
                    'sla_resolution_hours' => $item['sla_resolution_hours'],
                    'is_active' => true,
                    'sort_order' => $item['sort_order'],
                ],
            );
        }
    }
}
