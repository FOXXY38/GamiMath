<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\Topic;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $active = Topic::where('is_active', true)->get(['operation_type', 'year_level'])
            ->countBy(fn (Topic $topic) => "{$topic->operation_type->value}-{$topic->year_level}");

        return view('guru.dashboard', [
            'active' => $active,
            'total' => Topic::count(),
        ]);
    }
}
