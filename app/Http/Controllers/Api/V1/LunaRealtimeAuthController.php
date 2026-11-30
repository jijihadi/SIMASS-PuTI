<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RealtimeChannel;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tanda tangan channel privat Reverb (protokol Pusher) untuk bot Luna.
 * Luna bukan user yang login, jadi tidak lewat /broadcasting/auth: kuncinya
 * LUNA_API_KEY (middleware luna.api) dan hanya channel luna.tickets yang boleh.
 */
final class LunaRealtimeAuthController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'socket_id' => ['required', 'string', 'regex:/^\d+\.\d+$/'],
            'channel_name' => ['required', 'string'],
        ]);

        if ($validated['channel_name'] !== 'private-'.RealtimeChannel::LunaTickets->value) {
            return response()->json(['success' => false, 'message' => 'Channel tidak diizinkan.'], 403);
        }

        $key = (string) config('broadcasting.connections.reverb.key');
        $secret = (string) config('broadcasting.connections.reverb.secret');
        if ($key === '' || $secret === '') {
            return response()->json(['success' => false, 'message' => 'Realtime belum dikonfigurasi.'], 503);
        }

        $signature = hash_hmac('sha256', $validated['socket_id'].':'.$validated['channel_name'], $secret);

        return response()->json(['auth' => $key.':'.$signature]);
    }
}
