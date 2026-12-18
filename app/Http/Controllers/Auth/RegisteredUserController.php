<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:100'],
            'device_id' => ['required', 'string', 'max:100', 'unique:devices,device_id'],
        ]);

        $token = Str::random(64);

        $user = DB::transaction(function () use ($validated, $token): User {
            $user = User::create([
                'name' => $validated['username'],
                'email' => Str::uuid().'@users.track-me.invalid',
                'password' => Str::password(40),
            ]);

            $user->devices()->create([
                'device_id' => $validated['device_id'],
                'name' => $validated['username'],
                'api_token_hash' => hash('sha256', $token),
            ]);

            return $user;
        });

        Auth::login($user);

        $request->session()->regenerate();
        $request->session()->put('device_id', $validated['device_id']);

        Inertia::flash('apiToken', $token);

        return redirect()->route('dashboard');
    }
}
