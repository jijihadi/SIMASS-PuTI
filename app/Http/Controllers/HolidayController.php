<?php

namespace App\Http\Controllers;

use App\Domain\Bulk\HolidayImportPlanner;
use App\Http\Requests\BulkHolidayDeleteRequest;
use App\Models\AuditLog;
use App\Models\Holiday;
use App\Support\Csv\CsvTabularReader;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HolidayController extends Controller
{
    public function index(Request $request): View
    {
        $year = (int) $request->input('year', Carbon::now()->year);

        $holidays = Holiday::whereYear('date', $year)
            ->orderBy('date')
            ->get();

        $years = range(Carbon::now()->year - 1, Carbon::now()->year + 1);

        return view('pages.holiday.index', compact('holidays', 'year', 'years'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'unique:holidays,date'],
            'name' => ['required', 'string', 'max:255'],
            'is_national' => ['boolean'],
        ]);

        Holiday::create($data);

        return back()->with('status', 'Hari libur berhasil ditambahkan.');
    }

    public function update(Request $request, Holiday $holiday): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'unique:holidays,date,'.$holiday->id],
            'name' => ['required', 'string', 'max:255'],
            'is_national' => ['boolean'],
        ]);

        $holiday->update($data);

        return back()->with('status', 'Hari libur berhasil diperbarui.');
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        $holiday->delete();

        return back()->with('status', 'Hari libur berhasil dihapus.');
    }

    public function template(): StreamedResponse
    {
        $year = Carbon::now()->year;

        return CsvTabularReader::streamCsv(
            'template-hari-libur-puti.csv',
            ['date', 'name', 'is_national'],
            [
                ["{$year}-01-01", 'Tahun Baru Masehi', 1],
                ["{$year}-08-17", 'Hari Kemerdekaan Republik Indonesia', 1],
                ["{$year}-12-26", 'Cuti Bersama Kampus', 0],
            ],
        );
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $file = $request->file('file');
        $parsed = $file ? CsvTabularReader::parseFile($file->getRealPath()) : ['headers' => [], 'rows' => [], 'truncated' => false];

        if (! in_array('date', $parsed['headers'], true) || ! in_array('name', $parsed['headers'], true)) {
            return back()->with('error', 'Header CSV wajib memiliki kolom date dan name.');
        }

        $plan = HolidayImportPlanner::plan($parsed['rows'], (string) config('app.timezone', 'Asia/Jakarta'));
        $created = 0;
        $updated = 0;
        $skipped = $plan['skipped'];

        DB::transaction(function () use ($plan, $request, &$created, &$updated, $skipped): void {
            foreach ($plan['valid'] as $item) {
                $existing = Holiday::whereDate('date', $item['date'])->first();
                if ($existing) {
                    $existing->update([
                        'name' => $item['name'],
                        'is_national' => $item['is_national'],
                    ]);
                    $updated++;
                } else {
                    Holiday::create($item);
                    $created++;
                }
            }

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'holiday.imported',
                'model_type' => Holiday::class,
                'model_id' => null,
                'new_values' => [
                    'created' => $created,
                    'updated' => $updated,
                    'skipped' => $skipped,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return back()->with('status', "Import CSV hari libur selesai: {$created} baru, {$updated} diperbarui, {$skipped} dilewati.");
    }

    public function bulkDelete(BulkHolidayDeleteRequest $request): RedirectResponse
    {
        $ids = array_values(array_unique(array_map('intval', $request->validated('ids'))));

        DB::transaction(function () use ($ids, $request): void {
            Holiday::whereIn('id', $ids)->delete();

            AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'holiday.bulk_delete',
                'model_type' => Holiday::class,
                'model_id' => null,
                'new_values' => [
                    'ids' => $ids,
                    'count' => count($ids),
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'created_at' => now(),
            ]);
        });

        return back()->with('status', count($ids).' hari libur berhasil dihapus.');
    }
}
