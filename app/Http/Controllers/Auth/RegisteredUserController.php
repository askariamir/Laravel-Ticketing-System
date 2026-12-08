<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthenticationService;
use Illuminate\Http\RedirectResponse;

class RegisteredUserController extends Controller
{
    public function store(RegisterRequest $request, AuthenticationService $auth): RedirectResponse
    {
        $auth->register($request->validated('name'), $request->validated('email'), $request->validated('password'));
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
