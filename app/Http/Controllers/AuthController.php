<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function show(): View
    {
        return view('login', [
            'demoUsers' => config('desk.demo') ? User::whereLike('email', '%@example.com')->orderBy('id')->get() : collect(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        if (! Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'That email and password do not match.'])->onlyInput('email');
        }

        return $this->enter($request);
    }

    /** One-click sign in, for the demo only. */
    public function demo(Request $request): RedirectResponse
    {
        abort_unless(config('desk.demo'), 404);

        Auth::login(User::where('role', $request->string('role'))->firstOrFail());

        return $this->enter($request);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function enter(Request $request): RedirectResponse
    {
        $request->session()->regenerate();

        return redirect()->intended(route($request->user()->homeRoute()));
    }
}
