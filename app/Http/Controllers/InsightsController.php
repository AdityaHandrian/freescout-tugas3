<?php

namespace App\Http\Controllers;

use App\Fp\Insights\StatsService;

/**
 * FP EPL: dashboard with support statistics and SLA.
 */
class InsightsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(StatsService $stats)
    {
        $user = auth()->user();
        $mailbox_ids = $user->mailboxesIdsCanView();

        return view('fp/insights', [
            'stats'     => $stats->getDashboard($mailbox_ids),
            'has_mailboxes' => count($mailbox_ids) > 0,
        ]);
    }
}
