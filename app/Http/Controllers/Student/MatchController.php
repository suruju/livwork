<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Jobs\RefreshStudentJobMatches;
use App\Models\JobMatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MatchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $profile = $request->user()->studentProfile()->first();

        $query = $profile
            ? JobMatch::query()->forProfile($profile)
            : JobMatch::query()->whereRaw('1 = 0');

        $query
            ->with(['vacancy.company'])
            ->whereHas('vacancy', fn ($query) => $query->open())
            ->recommended()
            ->orderByDesc('score')
            ->orderByDesc('id');

        $matchCount = (clone $query)->count();
        $strongCount = (clone $query)->where('score', '>=', 80)->count();
        $topScore = (int) ((clone $query)->max('score') ?? 0);

        return view('student.matches.index', [
            'profile' => $profile,
            'matches' => $query->paginate(12)->withQueryString(),
            'matchCount' => $matchCount,
            'strongCount' => $strongCount,
            'topScore' => $topScore,
        ]);
    }

    public function refresh(Request $request): RedirectResponse
    {
        $profile = $request->user()->studentProfileOrCreate();

        RefreshStudentJobMatches::dispatchSync($profile->id);

        return back()->with('status', __('Matches refreshed.'));
    }
}
