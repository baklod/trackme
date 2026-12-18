<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function show(Request $request): Response
    {
        $device = $this->deviceFor($request);

        return Inertia::render('Dashboard', [
            'device' => $device === null ? null : [
                'id' => $device->device_id,
                'name' => $device->name,
                'location' => $this->locationFor($device),
            ],
            'mapboxToken' => (string) config('services.mapbox.token'),
        ]);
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

    /**
     * @return array{latitude: string, longitude: string, speed: string|null, recordedAt: string|null}|null
     */
    private function locationFor(Device $device): ?array
    {
        $location = $device->locations()->latest('recorded_at')->first();

        if ($location === null) {
            return null;
        }

        return [
            'latitude' => number_format((float) $location->latitude, 7, '.', ''),
            'longitude' => number_format((float) $location->longitude, 7, '.', ''),
            'speed' => $location->speed === null ? null : number_format((float) $location->speed, 2, '.', ''),
            'recordedAt' => $location->recorded_at?->toIso8601String(),
        ];
    }
}
