<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'device_id' => ['required', 'string', 'max:100'],
        ]);

        $device = Device::query()
            ->with('user')
            ->where('device_id', $validated['device_id'])
            ->first();

        if ($device === null || $device->user === null) {
            throw ValidationException::withMessages([
                'device_id' => 'No device is registered with this ID.',
            ]);
        }

        Auth::login($device->user);

        $request->session()->regenerate();
        $request->session()->put('device_id', $device->device_id);

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
