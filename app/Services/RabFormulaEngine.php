<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Safe recursive-descent arithmetic evaluator for dynamic RAB and summary formulas.
 * Supports numbers, column keys, + - * / ( ), SUM(col), and ROUND(expr, digits?).
 */
class RabFormulaEngine
{
    /** @var list<array{type: string, value: string}> */
    private array $tokens = [];

    private int $pos = 0;

    /** @var array<string, float> */
    private array $rowContext = [];

    /** @var list<array<string, mixed>> */
    private array $allRows = [];

    /**
     * Evaluate all formula columns across rows (topologically ordered with cycle detection)
     * and compute aggregate summary rules.
     *
     * @param  array{columns?: list<array<string, mixed>>}  $schema
     * @param  list<array<string, mixed>>  $rows
     * @param  list<array<string, mixed>>  $summaryRules
     * @return array{rows: list<array<string, mixed>>, computed_totals: array<string, float>}
     */
    public function evaluateDocument(array $schema, array $rows, array $summaryRules = [], bool $evaluateVendorFormulas = false): array
    {
        $columns = $schema['columns'] ?? [];
        $formulaCols = [];
        foreach ($columns as $col) {
            $type = (string) ($col['type'] ?? 'text');
            $key = (string) ($col['key'] ?? '');
            if ($key === '') {
                continue;
            }
            if ($type === 'formula' || ($evaluateVendorFormulas && $type === 'vendor_formula')) {
                $formulaCols[$key] = (string) ($col['formula'] ?? '');
            }
        }

        $evalOrder = $this->resolveTopologicalOrder($formulaCols);

        $computedRows = [];
        foreach ($rows as $row) {
            $rowData = is_array($row) ? $row : [];
            $numericContext = [];
            foreach ($rowData as $k => $val) {
                if (is_numeric($val)) {
                    $numericContext[(string) $k] = (float) $val;
                }
            }

            foreach ($evalOrder as $colKey) {
                $expr = trim($formulaCols[$colKey]);
                $value = $expr === '' ? 0.0 : $this->evaluate($expr, $numericContext);
                $numericContext[$colKey] = $value;
                $rowData[$colKey] = $value;
            }

            $computedRows[] = $rowData;
        }

        $computedTotals = [];
        foreach ($summaryRules as $rule) {
            $ruleKey = (string) ($rule['key'] ?? '');
            $ruleFormula = trim((string) ($rule['formula'] ?? ''));
            if ($ruleKey === '' || $ruleFormula === '') {
                continue;
            }

            $computedTotals[$ruleKey] = $this->evaluate($ruleFormula, $computedTotals, $computedRows);
        }

        return [
            'rows' => array_values($computedRows),
            'computed_totals' => $computedTotals,
        ];
    }

    /**
     * Validate a formula expression syntax without needing row data.
     */
    public function validateExpression(string $expression): void
    {
        $trimmed = trim($expression);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Formula tidak boleh kosong.');
        }

        $this->tokens = $this->tokenize($trimmed);
        $this->pos = 0;
        $this->validateAstExpr();

        if ($this->pos < count($this->tokens)) {
            throw new InvalidArgumentException("Token tidak terduga pada formula: {$this->tokens[$this->pos]['value']}");
        }
    }

    /**
     * Evaluate a validated arithmetic expression against a row context and/or table rows.
     *
     * @param  array<string, mixed>  $rowContext
     * @param  list<array<string, mixed>>  $allRows
     */
    public function evaluate(string $expression, array $rowContext = [], array $allRows = []): float
    {
        $trimmed = trim($expression);
        if ($trimmed === '') {
            return 0.0;
        }

        $this->tokens = $this->tokenize($trimmed);
        $this->pos = 0;
        $this->rowContext = [];
        foreach ($rowContext as $k => $v) {
            if (is_numeric($v)) {
                $this->rowContext[(string) $k] = (float) $v;
            }
        }
        $this->allRows = $allRows;

        $result = $this->parseAddSub();
        if ($this->pos < count($this->tokens)) {
            throw new InvalidArgumentException("Sintaks formula tidak valid di dekat: {$this->tokens[$this->pos]['value']}");
        }

        return $result;
    }

    /**
     * Extract column identifiers referenced by an expression (for cycle detection).
     *
     * @return list<string>
     */
    public function extractDependencies(string $expression): array
    {
        $tokens = $this->tokenize($expression);
        $deps = [];

        foreach ($tokens as $idx => $token) {
            if ($token['type'] !== 'ident') {
                continue;
            }

            $nextIsParen = isset($tokens[$idx + 1]) && $tokens[$idx + 1]['type'] === 'lparen';
            $upper = strtoupper($token['value']);
            if ($nextIsParen && in_array($upper, ['SUM', 'ROUND'], true)) {
                continue;
            }

            $deps[] = $token['value'];
        }

        return array_values(array_unique($deps));
    }

    /**
     * Resolve dependency order across formula columns and fail fast on cyclic references.
     *
     * @param  array<string, string>  $formulaCols
     * @return list<string>
     */
    private function resolveTopologicalOrder(array $formulaCols): array
    {
        $depsMap = [];
        foreach ($formulaCols as $key => $expr) {
            $trimmed = trim($expr);
            $depsMap[$key] = $trimmed === '' ? [] : $this->extractDependencies($trimmed);
        }

        $state = []; // 'visiting' | 'visited'
        $order = [];

        $visit = function (string $node) use (&$visit, &$state, &$order, $depsMap): void {
            if (($state[$node] ?? null) === 'visited') {
                return;
            }

            if (($state[$node] ?? null) === 'visiting') {
                throw new InvalidArgumentException("Circular dependency terdeteksi pada kolom formula '{$node}'.");
            }

            $state[$node] = 'visiting';
            foreach ($depsMap[$node] ?? [] as $dep) {
                if (array_key_exists($dep, $depsMap)) {
                    $visit($dep);
                }
            }
            $state[$node] = 'visited';
            $order[] = $node;
        };

        foreach (array_keys($formulaCols) as $key) {
            $visit($key);
        }

        return $order;
    }

    /**
     * @return list<array{type: string, value: string}>
     */
    private function tokenize(string $expression): array
    {
        if (strlen($expression) > 500) {
            throw new InvalidArgumentException('Formula melebihi panjang maksimum 500 karakter.');
        }

        $tokens = [];
        $len = strlen($expression);
        $i = 0;

        while ($i < $len) {
            $ch = $expression[$i];

            if (ctype_space($ch)) {
                $i++;

                continue;
            }

            if (ctype_digit($ch) || ($ch === '.' && $i + 1 < $len && ctype_digit($expression[$i + 1]))) {
                $start = $i;
                $dotSeen = false;
                while ($i < $len && (ctype_digit($expression[$i]) || ($expression[$i] === '.' && ! $dotSeen))) {
                    if ($expression[$i] === '.') {
                        $dotSeen = true;
                    }
                    $i++;
                }
                $tokens[] = ['type' => 'number', 'value' => substr($expression, $start, $i - $start)];

                continue;
            }

            if (ctype_alpha($ch) || $ch === '_') {
                $start = $i;
                while ($i < $len && (ctype_alnum($expression[$i]) || $expression[$i] === '_')) {
                    $i++;
                }
                $tokens[] = ['type' => 'ident', 'value' => substr($expression, $start, $i - $start)];

                continue;
            }

            $singleCharType = match ($ch) {
                '+' => 'plus',
                '-' => 'minus',
                '*' => 'mul',
                '/' => 'div',
                '(' => 'lparen',
                ')' => 'rparen',
                ',' => 'comma',
                default => null,
            };

            if ($singleCharType === null) {
                throw new InvalidArgumentException("Karakter tidak diizinkan pada formula RAB: '{$ch}'.");
            }

            $tokens[] = ['type' => $singleCharType, 'value' => $ch];
            $i++;
        }

        return $tokens;
    }

    private function parseAddSub(): float
    {
        $left = $this->parseMulDiv();

        while ($this->pos < count($this->tokens) && in_array($this->tokens[$this->pos]['type'], ['plus', 'minus'], true)) {
            $op = $this->tokens[$this->pos]['type'];
            $this->pos++;
            $right = $this->parseMulDiv();
            $left = $op === 'plus' ? $left + $right : $left - $right;
        }

        return $left;
    }

    private function parseMulDiv(): float
    {
        $left = $this->parseUnary();

        while ($this->pos < count($this->tokens) && in_array($this->tokens[$this->pos]['type'], ['mul', 'div'], true)) {
            $op = $this->tokens[$this->pos]['type'];
            $this->pos++;
            $right = $this->parseUnary();
            if ($op === 'div') {
                if (abs($right) < 1e-12) {
                    throw new InvalidArgumentException('Pembagian dengan nol tidak diizinkan dalam formula RAB.');
                }
                $left /= $right;
            } else {
                $left *= $right;
            }
        }

        return $left;
    }

    private function parseUnary(): float
    {
        if ($this->pos < count($this->tokens) && in_array($this->tokens[$this->pos]['type'], ['plus', 'minus'], true)) {
            $op = $this->tokens[$this->pos]['type'];
            $this->pos++;
            $val = $this->parseUnary();

            return $op === 'minus' ? -$val : $val;
        }

        return $this->parsePrimary();
    }

    private function parsePrimary(): float
    {
        if ($this->pos >= count($this->tokens)) {
            throw new InvalidArgumentException('Ekspresi formula tidak lengkap.');
        }

        $token = $this->tokens[$this->pos];

        if ($token['type'] === 'number') {
            $this->pos++;

            return (float) $token['value'];
        }

        if ($token['type'] === 'lparen') {
            $this->pos++;
            $value = $this->parseAddSub();
            $this->expect('rparen', 'Kurung tutup ) tidak ditemukan.');

            return $value;
        }

        if ($token['type'] === 'ident') {
            $this->pos++;
            $name = $token['value'];

            if ($this->pos < count($this->tokens) && $this->tokens[$this->pos]['type'] === 'lparen') {
                return $this->parseFunctionCall($name);
            }

            return (float) ($this->rowContext[$name] ?? 0.0);
        }

        throw new InvalidArgumentException("Token formula tidak terduga: {$token['value']}");
    }

    private function parseFunctionCall(string $name): float
    {
        $upper = strtoupper($name);
        $this->expect('lparen', "Kurung buka ( diharapkan setelah {$name}.");

        if ($upper === 'SUM') {
            $argToken = $this->tokens[$this->pos] ?? null;
            if (! $argToken || $argToken['type'] !== 'ident') {
                throw new InvalidArgumentException('Fungsi SUM() hanya menerima nama kolom tunggal.');
            }
            $colKey = $argToken['value'];
            $this->pos++;
            $this->expect('rparen', 'Kurung tutup ) diharapkan setelah argumen SUM().');

            $sum = 0.0;
            foreach ($this->allRows as $row) {
                if (isset($row[$colKey]) && is_numeric($row[$colKey])) {
                    $sum += (float) $row[$colKey];
                }
            }

            return $sum;
        }

        if ($upper === 'ROUND') {
            $value = $this->parseAddSub();
            $precision = 0;
            if ($this->pos < count($this->tokens) && $this->tokens[$this->pos]['type'] === 'comma') {
                $this->pos++;
                $precision = (int) round($this->parseAddSub());
                $precision = max(-4, min(6, $precision));
            }
            $this->expect('rparen', 'Kurung tutup ) diharapkan setelah argumen ROUND().');

            return round($value, $precision);
        }

        throw new InvalidArgumentException("Fungsi '{$name}' tidak diizinkan pada formula RAB.");
    }

    private function validateAstExpr(): void
    {
        $this->validateAstMulDiv();
        while ($this->pos < count($this->tokens) && in_array($this->tokens[$this->pos]['type'], ['plus', 'minus'], true)) {
            $this->pos++;
            $this->validateAstMulDiv();
        }
    }

    private function validateAstMulDiv(): void
    {
        $this->validateAstUnary();
        while ($this->pos < count($this->tokens) && in_array($this->tokens[$this->pos]['type'], ['mul', 'div'], true)) {
            $this->pos++;
            $this->validateAstUnary();
        }
    }

    private function validateAstUnary(): void
    {
        if ($this->pos < count($this->tokens) && in_array($this->tokens[$this->pos]['type'], ['plus', 'minus'], true)) {
            $this->pos++;
            $this->validateAstUnary();

            return;
        }

        if ($this->pos >= count($this->tokens)) {
            throw new InvalidArgumentException('Ekspresi formula tidak lengkap.');
        }

        $token = $this->tokens[$this->pos];
        if ($token['type'] === 'number') {
            $this->pos++;

            return;
        }

        if ($token['type'] === 'lparen') {
            $this->pos++;
            $this->validateAstExpr();
            $this->expect('rparen', 'Kurung tutup ) tidak ditemukan.');

            return;
        }

        if ($token['type'] === 'ident') {
            $this->pos++;
            if ($this->pos < count($this->tokens) && $this->tokens[$this->pos]['type'] === 'lparen') {
                $upper = strtoupper($token['value']);
                $this->pos++;
                if ($upper === 'SUM') {
                    $arg = $this->tokens[$this->pos] ?? null;
                    if (! $arg || $arg['type'] !== 'ident') {
                        throw new InvalidArgumentException('Fungsi SUM() hanya menerima nama kolom tunggal.');
                    }
                    $this->pos++;
                    $this->expect('rparen', 'Kurung tutup ) diharapkan setelah SUM().');

                    return;
                }
                if ($upper === 'ROUND') {
                    $this->validateAstExpr();
                    if ($this->pos < count($this->tokens) && $this->tokens[$this->pos]['type'] === 'comma') {
                        $this->pos++;
                        $this->validateAstExpr();
                    }
                    $this->expect('rparen', 'Kurung tutup ) diharapkan setelah ROUND().');

                    return;
                }

                throw new InvalidArgumentException("Fungsi '{$token['value']}' tidak diizinkan pada formula RAB.");
            }

            return;
        }

        throw new InvalidArgumentException("Token formula tidak valid: {$token['value']}");
    }

    private function expect(string $type, string $errorMessage): void
    {
        if ($this->pos >= count($this->tokens) || $this->tokens[$this->pos]['type'] !== $type) {
            throw new InvalidArgumentException($errorMessage);
        }

        $this->pos++;
    }
}
