<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminLoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final class AdminSessionController
{
    public function create(): Response
    {
        return Inertia::render('Admin/Login');
    }

    public function store(AdminLoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        // Do not consume an unvalidated intended URL from another application.
        return redirect()->route('dashboard.home');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('dashboard')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('dashboard.login');
    }
}
