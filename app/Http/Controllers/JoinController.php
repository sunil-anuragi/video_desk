<?php

namespace App\Http\Controllers;

use App\Models\Creator;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Creators make their own account here, or get back to their send page. */
class JoinController extends Controller
{
    public function show(): View
    {
        return view('join');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'email' => ['required', 'email', 'max:190', 'unique:creators,email', 'unique:'.User::class.',email'],
            'password' => 'required|string|min:8|max:72',
            'pay_to' => 'nullable|string|max:120',
        ], ['email.unique' => 'That email is already used. Sign in instead.']);

        $creator = Creator::create([
            ...$data,
            'handle' => (Str::slug($data['name'], '.') ?: 'creator').'.'.Str::lower(Str::random(6)),
            'send_token' => Str::random(32),
            'fee_cents' => config('desk.new_creator_fee_cents'),
        ]);

        return redirect()->route('send', $creator->send_token)->with('status', 'Your account is ready. Send your first video.');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['login_email' => 'required|email', 'login_password' => 'required|string']);
        $creator = Creator::whereNotNull('password')->where('email', Str::lower($data['login_email']))->first();

        if (! $creator || ! Hash::check($data['login_password'], $creator->password)) {
            return back()->withErrors(['login_email' => 'That email and password do not match.'])->onlyInput('login_email');
        }

        return redirect()->route('send', $creator->send_token);
    }
}
