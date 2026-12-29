<?php

namespace App\Http\Controllers\Murid;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\User;
use App\Services\LevelSystem;
use App\Services\RewardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RewardController extends Controller
{
    public function __construct(private LevelSystem $levels) {}

    public function badges(Request $request, RewardService $rewards): View
    {
        $user = $request->user();

        return view('murid.badges', [
            'level' => $this->levels->progress($user->xp_points),
            'levels' => config('gamimath.levels'),
            'badges' => Badge::orderBy('xp_threshold')->orderBy('id')->get(),
            'owned' => $user->badges()->pluck('badges.id')->all(),
            'xpByOperation' => $rewards->xpByOperation($user),
        ]);
    }

    /** Rakan sekelas sahaja: tahun dan kelas yang sama. */
    public function leaderboard(Request $request): View
    {
        $user = $request->user();
        $classmates = User::where('role', Role::Murid)
            ->where('year_level', $user->year_level)
            ->where('class_name', $user->class_name)
            ->withCount('badges')
            ->orderByDesc('xp_points')->orderBy('name')
            ->get();

        return view('murid.leaderboard', [
            'user' => $user,
            // Murid dengan XP yang sama berkongsi kedudukan.
            'rows' => $classmates->map(fn (User $murid) => [
                'user' => $murid,
                'rank' => $classmates->where('xp_points', '>', $murid->xp_points)->count() + 1,
                'emoji' => $this->levels->emoji($murid->current_level),
            ]),
        ]);
    }
}
