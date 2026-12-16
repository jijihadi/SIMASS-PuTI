<?php

namespace App\Http\Controllers;

use App\Services\ProcurementRfqService;
use App\Services\VendorRabXlsxExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicRfqController extends Controller
{
    public function __construct(
        public ProcurementRfqService $rfqService,
        public VendorRabXlsxExporter $xlsxExporter,
    ) {}

    public function show(string $token): Response
    {
        $invite = $this->rfqService->resolvePublicInvite($token);
        if (! $invite) {
            return $this->noindexView('pages.rfq.invalid', [
                'reason' => 'Tautan penawaran RFQ tidak ditemukan atau sudah tidak berlaku.',
            ], 404);
        }

        if ($invite->isOpenForSubmission()) {
            $this->rfqService->recordVendorView($invite);
            $invite->refresh();
        }

        $publicPayload = $invite->rabSnapshot?->public_payload_json ?? [];
        $quotedByRow = [];
        foreach ($invite->quoted_rows_json ?? [] as $row) {
            $quotedByRow[(int) ($row['row_index'] ?? 0)] = $row;
        }

        return $this->noindexView('pages.rfq.public-show', [
            'invite' => $invite,
            'token' => $token,
            'publicPayload' => $publicPayload,
            'quotedByRow' => $quotedByRow,
            'isEditable' => $invite->isOpenForSubmission() && ! ($invite->procurement?->statusEnum()?->isTerminal() ?? true),
        ]);
    }

    public function exportXlsx(string $token): Response
    {
        $invite = $this->rfqService->resolvePublicInvite($token);
        if (! $invite) {
            return $this->noindexView('pages.rfq.invalid', [
                'reason' => 'Tautan unduh RAB RFQ tidak ditemukan.',
            ], 404);
        }

        if ($invite->isExpired()) {
            return $this->noindexView('pages.rfq.invalid', [
                'reason' => 'Masa berlaku tautan RFQ telah berakhir.',
            ], 410);
        }

        $publicPayload = $invite->rabSnapshot?->public_payload_json ?? [];
        $quotedByRow = [];
        foreach ($invite->quoted_rows_json ?? [] as $row) {
            $quotedByRow[(int) ($row['row_index'] ?? 0)] = $row;
        }

        $code = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($publicPayload['procurement_code'] ?? 'RFQ'));
        $version = (int) ($publicPayload['snapshot_version'] ?? 1);
        $filename = "RAB_Vendor_{$code}_v{$version}.xlsx";

        $binary = $this->xlsxExporter->buildBinary($invite, $publicPayload, $quotedByRow);

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function exportCsv(string $token): StreamedResponse|Response
    {
        $invite = $this->rfqService->resolvePublicInvite($token);
        if (! $invite) {
            return $this->noindexView('pages.rfq.invalid', [
                'reason' => 'Tautan unduh RAB RFQ tidak ditemukan.',
            ], 404);
        }

        if ($invite->isExpired()) {
            return $this->noindexView('pages.rfq.invalid', [
                'reason' => 'Masa berlaku tautan RFQ telah berakhir.',
            ], 410);
        }

        $publicPayload = $invite->rabSnapshot?->public_payload_json ?? [];
        $columns = $publicPayload['columns'] ?? [];
        $rows = $publicPayload['rows'] ?? [];

        $code = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($publicPayload['procurement_code'] ?? 'RFQ'));
        $filename = "RFQ_{$code}_v".((int) ($publicPayload['snapshot_version'] ?? 1)).'.csv';

        $hasReferenceUrls = collect($rows)->contains(static fn (array $r): bool => ! empty($r['reference_url']));

        return response()->streamDownload(function () use ($columns, $rows, $hasReferenceUrls): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $headers = array_map(fn (array $col): string => $this->escapeCsvCell((string) ($col['label'] ?? $col['key'] ?? '')), $columns);
            if ($hasReferenceUrls) {
                $headers[] = 'Referensi URL';
            }
            fputcsv($out, $headers);

            foreach ($rows as $row) {
                $line = [];
                foreach ($columns as $col) {
                    $key = (string) ($col['key'] ?? '');
                    $line[] = $this->escapeCsvCell((string) ($row[$key] ?? ''));
                }
                if ($hasReferenceUrls) {
                    $line[] = $this->escapeCsvCell((string) ($row['reference_url'] ?? ''));
                }
                fputcsv($out, $line);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function submit(Request $request, string $token): RedirectResponse|Response
    {
        $invite = $this->rfqService->resolvePublicInvite($token);
        if (! $invite) {
            return $this->noindexView('pages.rfq.invalid', [
                'reason' => 'Tautan penawaran RFQ tidak valid.',
            ], 404);
        }

        if ($request->filled('website_hp')) {
            throw ValidationException::withMessages([
                'unit_prices' => 'Pengiriman ditolak oleh proteksi anti-bot.',
            ]);
        }

        $validated = $request->validate([
            'unit_prices' => ['required', 'array', 'min:1'],
            'unit_prices.*' => ['required', 'numeric', 'min:0', 'max:99999999999'],
            'vendor_notes' => ['nullable', 'string', 'max:2000'],
            'quote_pdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $this->rfqService->submitVendorQuote(
            invite: $invite,
            submittedUnitPrices: $validated['unit_prices'],
            vendorNotes: $validated['vendor_notes'] ?? null,
            quotePdf: $request->file('quote_pdf'),
        );

        return redirect()->route('rfq.show', ['token' => $token])
            ->with('success', 'Penawaran harga Anda berhasil dikirimkan dan tercatat oleh tim PuTI.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function noindexView(string $view, array $data, int $status = 200): Response
    {
        return response()
            ->view($view, $data, $status)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    private function escapeCsvCell(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
