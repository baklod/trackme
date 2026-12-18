<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DeviceController extends Controller
{
    public function edit(Request $request): Response
    {
        $device = $this->deviceFor($request);

        abort_if($device === null, 404);

        return Inertia::render('Device/Edit', [
            'device' => [
                'id' => $device->device_id,
                'name' => $device->name,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'device_id' => 'required|string|max:100|unique:devices,device_id',
            'name' => 'required|string|max:100',
        ]);

        $token = Str::random(64);

        $device = Device::create([
            'user_id' => $request->user()->id,
            'device_id' => $validated['device_id'],
            'name' => $validated['name'],
            'api_token_hash' => hash('sha256', $token),
        ]);

        return response()->json([
            'message' => 'Device registered successfully.',
            'device' => $device,
            'api_token' => $token,
        ], 201);
    }

    public function update(Request $request): RedirectResponse
    {
        $device = $this->deviceFor($request);

        abort_if($device === null, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $device->update([
            'name' => $validated['name'],
        ]);

        return redirect()->route('dashboard');
    }

    private function deviceFor(Request $request): ?Device
    {
        $user = $request->user();

        if ($user === null) {
            return null;
        }

        $deviceId = $request->session()->get('device_id');

        $device = Device::query()
            ->where('user_id', $user->id)
            ->when(
                is_string($deviceId) && $deviceId !== '',
                fn ($query) => $query->where('device_id', $deviceId),
            )
            ->first();

        if ($device !== null) {
            return $device;
        }

        return Device::query()
            ->where('user_id', $user->id)
            ->latest()
            ->first();
    }
}
