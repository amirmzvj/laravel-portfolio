<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\Property;
use App\Support\PriceEstimator;
use App\Support\Selection;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $featured = Property::active()->featured()->with('agent')
            ->latest()->take(6)->get();

        $neighborhoods = PriceEstimator::neighborhoodStats()->take(8)->values();
        $maxAvgPerMeter = (int) $neighborhoods->max('avg_per_meter');

        $stats = [
            'properties' => Property::active()->count(),
            'agents' => Agent::count(),
            'deals' => (int) Agent::sum('deals_count'),
            'neighborhoods' => Property::active()->distinct('neighborhood')->count('neighborhood'),
        ];

        $agents = Agent::orderByDesc('deals_count')->take(4)->get();

        $recentlyViewed = Selection::recentlyViewed();

        return view('home', compact('featured', 'neighborhoods', 'maxAvgPerMeter', 'stats', 'agents', 'recentlyViewed'));
    }
}
