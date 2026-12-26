<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Support\Journals;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/** Выгрузка электронных журналов по защите персональных данных в PDF за период. */
class JournalController extends Controller
{
    public function pdf(Request $request, string $journal)
    {
        abort_unless(isset(Journals::TITLES[$journal]), 404);

        try {
            [$from, $to, $label] = Journals::range((string) $request->query('period', 'week'), $request->query('from'), $request->query('to'));
        } catch (\InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        $filters = $journal === 'access' ? ['event' => (string) $request->query('event', ''), 'search' => (string) $request->query('search', '')] : [];
        $data = Journals::data($journal, $from, $to, Journals::PDF_LIMIT, $filters);

        AccessLog::record('admin.export', null, 'journal', null, ['journal' => $journal, 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'rows' => count($data['rows'])]);

        return Pdf::loadView('pdf.journal', $data + [
            'periodLabel' => $label,
            'truncated' => $data['total'] > count($data['rows']),
            'operator' => $this->operator(),
        ])->setPaper('a4', 'landscape')->download('journal-'.$journal.'-'.$from->format('Ymd').'-'.$to->format('Ymd').'.pdf');
    }

    private function operator(): string
    {
        $path = base_path('docs/legal/operator.json');
        $data = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];

        return (string) ($data['NAME'] ?? '');
    }
}
