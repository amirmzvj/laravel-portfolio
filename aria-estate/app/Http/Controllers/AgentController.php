<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use Illuminate\View\View;

class AgentController extends Controller
{
    public function index(): View
    {
        $agents = Agent::withCount(['properties' => fn ($q) => $q->active()])
            ->orderByDesc('deals_count')
            ->get();

        return view('agents.index', compact('agents'));
    }
}
