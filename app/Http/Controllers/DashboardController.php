<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard.index', [
            'stats' => [
                'students' => 0,
                'teachers' => 0,
                'courses' => 0,
                'payments' => 0,
            ],
        ]);
    }
}
