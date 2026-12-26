<?php

namespace App\Http\Controllers;

use App\Models\AdCampaign;
use App\Models\AdLink;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Отчёт по рекламным ссылкам в PDF — с теми же фильтрами, что на странице (период, кампания). */
class AdLinksPdfController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $range = $request->query('p') === 'range';
        $from = $range && $request->filled('from') ? rescue(fn () => Carbon::parse($request->query('from'))->startOfDay(), null, false) : null;
        $to = $range && $request->filled('to') ? rescue(fn () => Carbon::parse($request->query('to'))->endOfDay(), null, false) : null;
        $campaign = (string) $request->query('c', '');

        $links = AdLink::report($from, $to, $campaign);
        $campaignLabel = match (true) {
            $campaign === '' => 'все кампании',
            $campaign === 'none' => 'без кампании',
            default => 'кампания «'.(AdCampaign::find($campaign)?->name ?? '?').'»',
        };
        $periodLabel = $from || $to
            ? ($from ? 'с '.$from->format('d.m.Y') : 'с начала').' по '.($to ? $to->format('d.m.Y') : 'сегодня')
            : 'за всё время';

        return Pdf::loadView('pdf.ad-links', compact('links', 'periodLabel', 'campaignLabel'))
            ->setPaper('a4', 'landscape')
            ->download('ad-links-'.now()->format('Ymd-His').'.pdf');
    }
}
