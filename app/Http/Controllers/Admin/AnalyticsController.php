<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminOverview;
use Illuminate\Http\Request;

/** Admin "Analytics": leads, supply, revenue signals and costs, plus Google links. */
class AnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $days = (int) $request->query('days', 28);
        if (! in_array($days, AdminOverview::PERIODS, true)) {
            $days = 28;
        }

        $o = new AdminOverview($days);

        return view('admin.analytics', [
            'days' => $days,
            'periods' => AdminOverview::PERIODS,
            'todo' => $o->todo(),
            'leads' => $o->leads(),
            'daily' => $o->daily(),
            'topListings' => $o->topListings(),
            'byCategory' => $o->enquiriesByCategory(),
            'supply' => $o->supply(),
            'revenue' => $o->revenue(),
            'costs' => $o->costs(),
            'gaId' => config('services.ga4.measurement_id'),
        ]);
    }
}
