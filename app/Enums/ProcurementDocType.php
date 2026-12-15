<?php

namespace App\Enums;

enum ProcurementDocType: string
{
    case KakTor = 'kak_tor';
    case TechSpec = 'tech_spec';
    case Rab = 'rab';
    case Bast = 'bast';
    case BaPenghapusan = 'ba_penghapusan';
    case VendorQuote = 'vendor_quote';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::KakTor => 'KAK / Term of Reference',
            self::TechSpec => 'Spesifikasi Teknis',
            self::Rab => 'Rencana Anggaran Biaya (RAB)',
            self::Bast => 'Berita Acara Serah Terima (BAST)',
            self::BaPenghapusan => 'Berita Acara Penghapusan',
            self::VendorQuote => 'Penawaran Vendor',
            self::Other => 'Dokumen Pendukung',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::KakTor => 'lucide:file-text',
            self::TechSpec => 'lucide:cpu',
            self::Rab => 'lucide:calculator',
            self::Bast => 'lucide:file-check-2',
            self::BaPenghapusan => 'lucide:file-x-2',
            self::VendorQuote => 'lucide:receipt',
            self::Other => 'lucide:folder-open',
        };
    }
}
