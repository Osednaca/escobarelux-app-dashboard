<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

final class AdminDashboardController
{
    public function __invoke(Request $request, string $section = 'overview'): View
    {
        abort_unless(in_array($section, config('dashboard.sections'), true), 404);

        return view('admin-readiness', ['administrator' => $request->user('dashboard')]);
    }
}
