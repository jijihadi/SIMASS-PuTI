<?php

namespace App\Services;

use App\Models\InventoryProcurement;
use App\Models\InventoryProcurementDocument;
use App\Models\InventoryRfqInvite;
use RuntimeException;
use ZipArchive;

class VendorRabXlsxExporter
{
    /**
     * Build a standards-compliant OOXML (.xlsx) vendor RAB workbook from the frozen public payload.
     * Never reads internal cost/markup/HPS fields.
     *
     * @param  array<string, mixed>  $publicPayload
     * @param  array<int, array<string, mixed>>  $quotedByRow
     */
    public function buildBinary(InventoryRfqInvite $invite, array $publicPayload, array $quotedByRow = []): string
    {
        $rows = array_values(is_array($publicPayload['rows'] ?? null) ? $publicPayload['rows'] : []);
        $hasReferenceUrls = collect($rows)->contains(static fn (array $r): bool => ! empty($r['reference_url']));

        $sheetXml = $this->buildSheetXml($invite, $publicPayload, $rows, $quotedByRow, $hasReferenceUrls);

        return $this->packXlsx($sheetXml, 'RAB Vendor');
    }

    /**
     * Build a styled OOXML (.xlsx) workbook for any archived internal procurement document (RAB, Tech Spec, BAST, etc.).
     */
    public function buildProcurementDocumentBinary(
        InventoryProcurement $procurement,
        InventoryProcurementDocument $document
    ): string {
        $columns = array_values(is_array($document->schema_json['columns'] ?? null) ? $document->schema_json['columns'] : []);
        $rows = array_values(is_array($document->rows_json ?? null) ? $document->rows_json : []);
        $totals = is_array($document->computed_totals_json ?? null) ? $document->computed_totals_json : [];

        $sheetXml = $this->buildDocumentSheetXml($procurement, $document, $columns, $rows, $totals);
        $sheetTitle = mb_substr(preg_replace('/[\\\\\\/?*\\[\\]:]/', '', (string) $document->doc_type_label) ?: 'Dokumen', 0, 31);

        return $this->packXlsx($sheetXml, $sheetTitle);
    }

    private function packXlsx(string $sheetXml, string $sheetName): string
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'rab_xlsx_');
        if ($tmpPath === false) {
            throw new RuntimeException('Unable to allocate temporary file for XLSX generation.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpPath);
            throw new RuntimeException('Unable to initialize XLSX archive.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($sheetName));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $binary = file_get_contents($tmpPath);
        @unlink($tmpPath);

        if ($binary === false) {
            throw new RuntimeException('Unable to read generated XLSX archive.');
        }

        return $binary;
    }

    /**
     * @param  list<array<string, mixed>>  $columns
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, mixed>  $totals
     */
    private function buildDocumentSheetXml(
        InventoryProcurement $procurement,
        InventoryProcurementDocument $document,
        array $columns,
        array $rows,
        array $totals
    ): string {
        $totalCols = max(2, count($columns) + 1);
        $lastColLetter = $this->columnLetter($totalCols);

        $colsXml = '<cols><col min="1" max="1" width="6" customWidth="1"/>';
        foreach ($columns as $idx => $col) {
            $colNum = $idx + 2;
            $type = (string) ($col['type'] ?? 'text');
            $width = in_array($type, ['currency', 'formula', 'vendor_currency', 'vendor_formula'], true)
                ? 22
                : (in_array($type, ['number', 'integer', 'percent'], true) ? 12 : 30);
            $colsXml .= '<col min="'.$colNum.'" max="'.$colNum.'" width="'.$width.'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $docDate = $document->created_at
            ? $document->created_at->copy()->locale('id')->translatedFormat('j F Y')
            : now()->locale('id')->translatedFormat('j F Y');

        $xmlRows = [];
        $xmlRows[] = $this->rowXml(1, [
            $this->stringCell('A1', strtoupper($document->title).' — DIREKTORAT PuTI TELKOM UNIVERSITY SURABAYA', 1),
        ], 26);
        $xmlRows[] = $this->rowXml(2, [
            $this->stringCell('A2', 'Kode Pengadaan', 2),
            $this->stringCell('B2', (string) $procurement->procurement_code, 0),
        ]);
        $xmlRows[] = $this->rowXml(3, [
            $this->stringCell('A3', 'Judul Proyek', 2),
            $this->stringCell('B3', (string) $procurement->title, 0),
        ]);
        $xmlRows[] = $this->rowXml(4, [
            $this->stringCell('A4', 'Jenis & Versi', 2),
            $this->stringCell('B4', "{$document->doc_type_label} (v{$document->version}) • Tanggal: {$docDate}", 0),
        ]);
        $xmlRows[] = $this->rowXml(5, [
            $this->stringCell('A5', 'PIC / Lokasi', 2),
            $this->stringCell('B5', ($procurement->pic?->name ?? '-').' • '.($procurement->campusLocation?->name ?? 'Lintas Lokasi'), 0),
        ]);

        // Row 7: Table Headers
        $headerCells = [$this->stringCell('A7', 'No', 3)];
        foreach ($columns as $idx => $col) {
            $letter = $this->columnLetter($idx + 2);
            $label = (string) ($col['label'] ?? $col['key'] ?? '');
            $headerCells[] = $this->stringCell("{$letter}7", $label, 3);
        }
        $xmlRows[] = $this->rowXml(7, $headerCells, 24);

        // Rows 8..N: Document Rows
        $currentRow = 8;
        foreach ($rows as $rowIdx => $row) {
            $cells = [$this->numberCell("A{$currentRow}", $rowIdx + 1, 5)];
            foreach ($columns as $colIdx => $col) {
                $letter = $this->columnLetter($colIdx + 2);
                $key = (string) ($col['key'] ?? '');
                $type = (string) ($col['type'] ?? 'text');
                $val = $row[$key] ?? '';

                $isMoney = in_array($type, ['currency', 'formula', 'vendor_currency', 'vendor_formula'], true) && is_numeric($val);
                $isNumber = in_array($type, ['number', 'integer', 'percent'], true) && is_numeric($val);

                if ($isMoney) {
                    $cells[] = $this->numberCell("{$letter}{$currentRow}", (float) $val, 6);
                } elseif ($isNumber) {
                    $cells[] = $this->numberCell("{$letter}{$currentRow}", (float) $val, 5);
                } else {
                    $cells[] = $this->stringCell("{$letter}{$currentRow}", (string) ($val !== '' ? $val : '-'), 4);
                }
            }
            $xmlRows[] = $this->rowXml($currentRow, $cells, 20);
            $currentRow++;
        }

        // Totals Summary Rows
        if ($totals !== []) {
            $currentRow++;
            $labelCol = $this->columnLetter(max(2, $totalCols - 1));
            foreach ($totals as $k => $v) {
                $label = ucwords(str_replace('_', ' ', (string) $k));
                $isMoneyTotal = is_numeric($v) && ! str_contains((string) $k, 'unit');
                $valCell = $isMoneyTotal
                    ? $this->numberCell("{$lastColLetter}{$currentRow}", (float) $v, 8)
                    : (is_numeric($v)
                        ? $this->numberCell("{$lastColLetter}{$currentRow}", (float) $v, 7)
                        : $this->stringCell("{$lastColLetter}{$currentRow}", (string) $v, 7));

                $xmlRows[] = $this->rowXml($currentRow, [
                    $this->stringCell("{$labelCol}{$currentRow}", $label, 7),
                    $valCell,
                ], 22);
                $currentRow++;
            }
        }

        $lastRowNum = max(7, $currentRow - 1);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="A1:'.$lastColLetter.$lastRowNum.'"/>'
            .'<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="18"/>'
            .$colsXml
            .'<sheetData>'.implode('', $xmlRows).'</sheetData>'
            .'<mergeCells count="1"><mergeCell ref="A1:'.$lastColLetter.'1"/></mergeCells>'
            .'</worksheet>';
    }

    private function columnLetter(int $columnNumber): string
    {
        $letter = '';
        while ($columnNumber > 0) {
            $mod = ($columnNumber - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $columnNumber = intdiv($columnNumber - $mod - 1, 26);
        }

        return $letter;
    }

    /**
     * @param  array<string, mixed>  $publicPayload
     * @param  list<array<string, mixed>>  $rows
     * @param  array<int, array<string, mixed>>  $quotedByRow
     */
    private function buildSheetXml(
        InventoryRfqInvite $invite,
        array $publicPayload,
        array $rows,
        array $quotedByRow,
        bool $hasReferenceUrls
    ): string {
        $code = (string) ($publicPayload['procurement_code'] ?? '-');
        $title = (string) ($publicPayload['title'] ?? 'Pengadaan PuTI');
        $vendorName = (string) ($invite->vendor_name ?? '-');
        $downloadedAt = now()->locale('id')->translatedFormat('j F Y, H:i');
        $expiresAt = $invite->expires_at
            ? $invite->expires_at->copy()->locale('id')->translatedFormat('j F Y, H:i')
            : '-';

        $colWidths = [
            1 => 6,   // A: No
            2 => 36,  // B: Uraian
            3 => 34,  // C: Spesifikasi
            4 => 10,  // D: Qty
            5 => 12,  // E: Satuan
            6 => 22,  // F: Harga Satuan Vendor (Rp)
            7 => 24,  // G: Subtotal Vendor (Rp)
        ];
        if ($hasReferenceUrls) {
            $colWidths[8] = 42; // H: Referensi URL
        }

        $colsXml = '<cols>';
        foreach ($colWidths as $colIdx => $width) {
            $colsXml .= '<col min="'.$colIdx.'" max="'.$colIdx.'" width="'.$width.'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $xmlRows = [];
        // Row 1: Title
        $xmlRows[] = $this->rowXml(1, [
            $this->stringCell('A1', 'PERMINTAAN PENAWARAN HARGA (RFQ) — DIREKTORAT PuTI TELKOM UNIVERSITY SURABAYA', 1),
        ], 26);

        // Rows 2-5: Metadata
        $xmlRows[] = $this->rowXml(2, [
            $this->stringCell('A2', 'Kode Pengadaan', 2),
            $this->stringCell('B2', $code, 0),
        ]);
        $xmlRows[] = $this->rowXml(3, [
            $this->stringCell('A3', 'Judul Proyek', 2),
            $this->stringCell('B3', $title, 0),
        ]);
        $xmlRows[] = $this->rowXml(4, [
            $this->stringCell('A4', 'Nama Vendor', 2),
            $this->stringCell('B4', $vendorName, 0),
        ]);
        $xmlRows[] = $this->rowXml(5, [
            $this->stringCell('A5', 'Batas Waktu Penawaran', 2),
            $this->stringCell('B5', "{$expiresAt} (Diunduh: {$downloadedAt})", 0),
        ]);

        // Row 7: Table Header
        $headerCells = [
            $this->stringCell('A7', 'No', 3),
            $this->stringCell('B7', 'Uraian Barang / Jasa', 3),
            $this->stringCell('C7', 'Spesifikasi', 3),
            $this->stringCell('D7', 'Qty', 3),
            $this->stringCell('E7', 'Satuan', 3),
            $this->stringCell('F7', 'Harga Satuan Vendor (Rp)', 3),
            $this->stringCell('G7', 'Subtotal Vendor (Rp)', 3),
        ];
        if ($hasReferenceUrls) {
            $headerCells[] = $this->stringCell('H7', 'Referensi URL', 3);
        }
        $xmlRows[] = $this->rowXml(7, $headerCells, 24);

        // Rows 8..N: Item Rows
        $startRow = 8;
        $currentRow = $startRow;
        foreach ($rows as $idx => $row) {
            $rowIndex = (int) ($row['row_index'] ?? $idx);
            $uraian = (string) ($row['uraian'] ?? '-');
            $spesifikasi = (string) ($row['spesifikasi'] ?? '-');
            $qty = is_numeric($row['qty'] ?? null) ? (float) $row['qty'] : 1.0;
            $satuan = (string) ($row['satuan'] ?? 'Unit');
            $quotedPrice = $quotedByRow[$rowIndex]['harga_vendor'] ?? 0;
            $unitPrice = is_numeric($quotedPrice) ? (float) $quotedPrice : 0.0;
            $cachedSubtotal = round($qty * $unitPrice);

            $cells = [
                $this->numberCell("A{$currentRow}", $idx + 1, 5),
                $this->stringCell("B{$currentRow}", $uraian, 4),
                $this->stringCell("C{$currentRow}", $spesifikasi, 4),
                $this->numberCell("D{$currentRow}", $qty, 5),
                $this->stringCell("E{$currentRow}", $satuan, 5),
                $this->numberCell("F{$currentRow}", $unitPrice, 6),
                $this->formulaCell("G{$currentRow}", "D{$currentRow}*F{$currentRow}", $cachedSubtotal, 6),
            ];

            if ($hasReferenceUrls) {
                $refUrl = $this->sanitizeUrl((string) ($row['reference_url'] ?? ''));
                $cells[] = $this->stringCell("H{$currentRow}", $refUrl !== '' ? $refUrl : '-', 4);
            }

            $xmlRows[] = $this->rowXml($currentRow, $cells, 20);
            $currentRow++;
        }

        // Grand Total Row
        $lastDataRow = max($startRow, $currentRow - 1);
        $totalRow = $currentRow;
        $cachedGrandTotal = 0.0;
        foreach ($rows as $idx => $row) {
            $rowIndex = (int) ($row['row_index'] ?? $idx);
            $qty = is_numeric($row['qty'] ?? null) ? (float) $row['qty'] : 1.0;
            $quotedPrice = $quotedByRow[$rowIndex]['harga_vendor'] ?? 0;
            $unitPrice = is_numeric($quotedPrice) ? (float) $quotedPrice : 0.0;
            $cachedGrandTotal += round($qty * $unitPrice);
        }

        $totalCells = [
            $this->stringCell("A{$totalRow}", '', 7),
            $this->stringCell("B{$totalRow}", 'TOTAL PENAWARAN VENDOR', 7),
            $this->stringCell("C{$totalRow}", '', 7),
            $this->stringCell("D{$totalRow}", '', 7),
            $this->stringCell("E{$totalRow}", '', 7),
            $this->stringCell("F{$totalRow}", '', 7),
            $rows !== []
                ? $this->formulaCell("G{$totalRow}", "SUM(G{$startRow}:G{$lastDataRow})", $cachedGrandTotal, 8)
                : $this->numberCell("G{$totalRow}", 0, 8),
        ];
        if ($hasReferenceUrls) {
            $totalCells[] = $this->stringCell("H{$totalRow}", '', 7);
        }
        $xmlRows[] = $this->rowXml($totalRow, $totalCells, 24);

        $lastColLetter = $hasReferenceUrls ? 'H' : 'G';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="A1:'.$lastColLetter.$totalRow.'"/>'
            .'<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="18"/>'
            .$colsXml
            .'<sheetData>'.implode('', $xmlRows).'</sheetData>'
            .'<mergeCells count="1"><mergeCell ref="A1:'.$lastColLetter.'1"/></mergeCells>'
            .'</worksheet>';
    }

    /**
     * @param  list<string>  $cells
     */
    private function rowXml(int $rowNumber, array $cells, ?int $height = null): string
    {
        $ht = $height !== null ? ' ht="'.$height.'" customHeight="1"' : '';

        return '<row r="'.$rowNumber.'"'.$ht.'>'.implode('', $cells).'</row>';
    }

    private function stringCell(string $ref, string $value, int $styleIndex): string
    {
        $safe = $this->neutralizeFormulaInjection($value);
        $escaped = htmlspecialchars($safe, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<c r="'.$ref.'" t="inlineStr" s="'.$styleIndex.'"><is><t xml:space="preserve">'.$escaped.'</t></is></c>';
    }

    private function numberCell(string $ref, float|int $value, int $styleIndex): string
    {
        return '<c r="'.$ref.'" s="'.$styleIndex.'"><v>'.$value.'</v></c>';
    }

    private function formulaCell(string $ref, string $formula, float|int $cachedValue, int $styleIndex): string
    {
        $escapedFormula = htmlspecialchars($formula, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<c r="'.$ref.'" s="'.$styleIndex.'"><f>'.$escapedFormula.'</f><v>'.$cachedValue.'</v></c>';
    }

    private function neutralizeFormulaInjection(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    private function sanitizeUrl(string $url): string
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return '';
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true) || filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return '';
        }

        return $trimmed;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(string $sheetName = 'RAB Vendor'): string
    {
        $escapedName = htmlspecialchars($sheetName, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.$escapedName.'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        // Style indices:
        // 0: default
        // 1: bold 13pt title (crimson #B6252A)
        // 2: bold metadata label
        // 3: table header (bold white on #B6252A fill, centered, bordered)
        // 4: data text (bordered, wrapText)
        // 5: data centered (bordered)
        // 6: data Rupiah currency ("Rp "#,##0, bordered, right-aligned)
        // 7: total row label (bold, light gray fill, bordered)
        // 8: total row Rupiah currency (bold, light gray fill, bordered, right-aligned)
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1">'
            .'<numFmt numFmtId="164" formatCode="&quot;Rp &quot;#,##0"/>'
            .'</numFmts>'
            .'<fonts count="4">'
            .'<font><sz val="10"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="13"/><color rgb="FFB6252A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FF1F2937"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFB6252A"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF3F4F6"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border>'
            .'<left style="thin"><color rgb="FFD1D5DB"/></left>'
            .'<right style="thin"><color rgb="FFD1D5DB"/></right>'
            .'<top style="thin"><color rgb="FFD1D5DB"/></top>'
            .'<bottom style="thin"><color rgb="FFD1D5DB"/></bottom>'
            .'<diagonal/>'
            .'</border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="9">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }
}
