<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminOverview;
use App\Services\Google\GoogleAnalyticsData;
use App\Services\Google\SearchConsoleData;
use App\Services\Google\ServiceAccount;
use Illuminate\Http\Request;

/** Admin "Analytics": Google traffic and search, leads, supply, revenue signals and costs. */
class AnalyticsController extends Controller
{
    public function index(Request $request, GoogleAnalyticsData $ga, SearchConsoleData $gsc, ServiceAccount $account)
    {
        $days = (int) $request->query('days', 28);
        if (! in_array($days, AdminOverview::PERIODS, true)) {
            $days = 28;
        }

        $o = new AdminOverview($days);
        $fresh = $request->boolean('refresh');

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
            // null = not connected yet; ['error' => ...] = Google refused; ['data' => ...] = numbers.
            'traffic' => $ga->configured() ? $ga->report($days, $fresh) : null,
            'search' => $gsc->configured() ? $gsc->report($days, $fresh) : null,
            'google' => [
                'key_installed' => $account->configured(),
                'email' => $account->email(),
                'property_id' => $ga->propertyId(),
                'site' => $gsc->site(),
            ],
        ]);
    }
}
