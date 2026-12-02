<?php

namespace App\Support\Csv;

use Symfony\Component\HttpFoundation\StreamedResponse;

final class CsvTabularReader
{
    public const DEFAULT_MAX_ROWS = 1000;

    /**
     * Parse a CSV file path into normalized headers and associative trimmed rows.
     *
     * @return array{headers: list<string>, rows: list<array<string, string>>, truncated: bool}
     */
    public static function parseFile(string $path, int $maxRows = self::DEFAULT_MAX_ROWS): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return ['headers' => [], 'rows' => [], 'truncated' => false];
        }

        try {
            return self::parseStream($handle, $maxRows);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Parse a raw CSV string into normalized headers and associative trimmed rows.
     *
     * @return array{headers: list<string>, rows: list<array<string, string>>, truncated: bool}
     */
    public static function parseString(string $csv, int $maxRows = self::DEFAULT_MAX_ROWS): array
    {
        $handle = fopen('php://memory', 'r+');
        if ($handle === false) {
            return ['headers' => [], 'rows' => [], 'truncated' => false];
        }

        fwrite($handle, $csv);
        rewind($handle);

        try {
            return self::parseStream($handle, $maxRows);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Neutralize spreadsheet formula injection on exported CSV cells.
     */
    public static function sanitizeFormulaCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str === '') {
            return '';
        }

        $firstChar = $str[0];
        if (in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$str;
        }

        return $str;
    }

    /**
     * Stream a UTF-8 BOM CSV response with formula-safe cells.
     *
     * @param  list<string>  $columns
     * @param  list<list<scalar|null>>  $rows
     */
    public static function streamCsv(string $filename, array $columns, array $rows): StreamedResponse
    {
        return response()->stream(function () use ($columns, $rows): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                return;
            }
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $columns);
            foreach ($rows as $row) {
                $safeRow = array_map(
                    static fn (mixed $cell): string => self::sanitizeFormulaCell($cell),
                    $row,
                );
                fputcsv($output, $safeRow);
            }
            fclose($output);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * @param  resource  $handle
     * @return array{headers: list<string>, rows: list<array<string, string>>, truncated: bool}
     */
    private static function parseStream($handle, int $maxRows): array
    {
        $firstLine = fgets($handle);
        if ($firstLine === false) {
            return ['headers' => [], 'rows' => [], 'truncated' => false];
        }

        $delimiter = self::detectDelimiter($firstLine);
        rewind($handle);

        $rawHeader = fgetcsv($handle, 0, $delimiter);
        if (! is_array($rawHeader) || empty($rawHeader)) {
            return ['headers' => [], 'rows' => [], 'truncated' => false];
        }

        $rawHeader[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $rawHeader[0]) ?? (string) $rawHeader[0];
        $headers = array_values(array_map(
            static fn ($col): string => strtolower(trim((string) $col)),
            $rawHeader,
        ));

        $headerCount = count($headers);
        $rows = [];
        $truncated = false;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $nonEmpty = array_filter($row, static fn ($v): bool => trim((string) $v) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            if (count($rows) >= $maxRows) {
                $truncated = true;
                break;
            }

            $padded = array_pad(array_slice($row, 0, $headerCount), $headerCount, '');
            $assoc = [];
            foreach ($headers as $idx => $key) {
                if ($key === '') {
                    continue;
                }
                $assoc[$key] = trim((string) ($padded[$idx] ?? ''));
            }
            $rows[] = $assoc;
        }

        return [
            'headers' => $headers,
            'rows' => $rows,
            'truncated' => $truncated,
        ];
    }

    private static function detectDelimiter(string $firstLine): string
    {
        $semicolons = substr_count($firstLine, ';');
        $commas = substr_count($firstLine, ',');

        return $semicolons > $commas ? ';' : ',';
    }
}
