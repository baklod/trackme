<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TrackerController extends Controller
{
    public function updateLocation(Request $request)
    {
        $validated = $request->validate([
            'device_id' => 'required|string',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'speed' => 'nullable|numeric|min:0',
            'recorded_at' => 'nullable|date',
        ]);

        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'message' => 'Missing device token.',
            ], 401);
        }

        $device = Device::where(
            'device_id',
            $validated['device_id']
        )->first();

        if (
            !$device ||
            !hash_equals(
                $device->api_token_hash,
                hash('sha256', $token)
            )
        ) {
            return response()->json([
                'message' => 'Invalid device credentials.',
            ], 401);
        }

        DB::transaction(function () use ($device, $validated) {
            $device->locations()->create([
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'speed' => $validated['speed'] ?? null,
                'recorded_at' => $validated['recorded_at'] ?? now(),
            ]);

            $device->update([
                'last_seen_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Location received successfully.',
        ]);
    }

    public function latestLocation(Request $request, string $deviceId)
    {
        $device = Device::where('device_id', $deviceId)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $location = $device->locations()
            ->latest('recorded_at')
            ->first();

        return response()->json([
            'device' => $device->device_id,
            'name' => $device->name,
            'last_seen_at' => $device->last_seen_at,
            'location' => $location,
        ]);
    }

    public function locationHistory(Request $request, string $deviceId)
    {
        $device = Device::where('device_id', $deviceId)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        return response()->json(
            $device->locations()
                ->latest('recorded_at')
                ->paginate(100)
        );
    }
}