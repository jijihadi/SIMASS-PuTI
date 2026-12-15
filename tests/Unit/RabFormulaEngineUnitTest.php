<?php

use App\Services\RabFormulaEngine;

test('evaluates arithmetic markup formulas and aggregate summaries safely', function () {
    $engine = new RabFormulaEngine;

    $schema = [
        'columns' => [
            ['key' => 'uraian', 'label' => 'Uraian', 'type' => 'text'],
            ['key' => 'qty', 'label' => 'Qty', 'type' => 'number'],
            ['key' => 'harga_satuan_modal', 'label' => 'Modal', 'type' => 'currency'],
            ['key' => 'markup_pct', 'label' => 'Markup', 'type' => 'number'],
            ['key' => 'harga_satuan_jual', 'label' => 'Jual', 'type' => 'formula', 'formula' => 'ROUND(harga_satuan_modal * (1 + markup_pct / 100), 0)'],
            ['key' => 'subtotal_internal', 'label' => 'Subtotal', 'type' => 'formula', 'formula' => 'ROUND(qty * harga_satuan_jual, 0)'],
        ],
    ];

    $rows = [
        ['uraian' => 'PC Lab', 'qty' => 2, 'harga_satuan_modal' => 10000000, 'markup_pct' => 10],
        ['uraian' => 'Monitor', 'qty' => 4, 'harga_satuan_modal' => 2500000, 'markup_pct' => 20],
    ];

    $summaryRules = [
        ['key' => 'dpp_internal', 'label' => 'DPP', 'formula' => 'SUM(subtotal_internal)'],
        ['key' => 'ppn_internal', 'label' => 'PPN', 'formula' => 'ROUND(SUM(subtotal_internal) * 0.11, 0)'],
        ['key' => 'grand_total_internal', 'label' => 'Grand Total', 'formula' => 'ROUND(SUM(subtotal_internal) * 1.11, 0)'],
    ];

    $result = $engine->evaluateDocument($schema, $rows, $summaryRules);

    expect($result['rows'][0]['harga_satuan_jual'])->toBe(11000000.0)
        ->and($result['rows'][0]['subtotal_internal'])->toBe(22000000.0)
        ->and($result['rows'][1]['harga_satuan_jual'])->toBe(3000000.0)
        ->and($result['rows'][1]['subtotal_internal'])->toBe(12000000.0)
        ->and($result['computed_totals']['dpp_internal'])->toBe(34000000.0)
        ->and($result['computed_totals']['ppn_internal'])->toBe(3740000.0)
        ->and($result['computed_totals']['grand_total_internal'])->toBe(37740000.0);
});

test('rejects unsafe code, disallowed functions, and division by zero', function (string $unsafeExpr) {
    $engine = new RabFormulaEngine;

    expect(fn () => $engine->evaluate($unsafeExpr, ['qty' => 2, 'zero' => 0]))
        ->toThrow(InvalidArgumentException::class);
})->with([
    ['system("whoami")'],
    ['exec("ls"); 1'],
    ['100 / zero'],
    ['MAX(qty, 1)'],
    ['$qty * 10'],
    ['(10 + 5'],
]);

test('detects circular formula dependencies between columns', function () {
    $engine = new RabFormulaEngine;

    $schema = [
        'columns' => [
            ['key' => 'col_a', 'type' => 'formula', 'formula' => 'col_b + 10'],
            ['key' => 'col_b', 'type' => 'formula', 'formula' => 'col_a * 2'],
        ],
    ];

    expect(fn () => $engine->evaluateDocument($schema, [['col_a' => 0]]))
        ->toThrow(InvalidArgumentException::class);
});
