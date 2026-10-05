<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

final class DashboardPreviewController
{
    public function __invoke(string $section = 'overview'): Response
    {
        abort_unless(in_array($section, config('dashboard.sections'), true), 404);

        return Inertia::render('Admin/Dashboard', ['section' => $section]);
    }
}
