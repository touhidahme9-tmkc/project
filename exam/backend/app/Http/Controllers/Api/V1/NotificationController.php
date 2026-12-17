<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\PushSubscription;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $items = AppNotification::where('user_id', $request->user()->id)
            ->latest()
            ->paginate($request->integer('per_page', 20));

        return $this->paginated($items);
    }

    public function markRead(Request $request, string $id): JsonResponse
    {
        $n = AppNotification::where('user_id', $request->user()->id)->findOrFail($id);
        $n->update(['read_at' => now()]);
        return $this->success($n, 'Notification marked as read.');
    }

    public function markAllRead(Request $request): JsonResponse
    {
        AppNotification::where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return $this->success(null, 'All notifications marked as read.');
    }

    public function subscribePush(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string'],
            'p256dh_key' => ['nullable', 'string'],
            'auth_token' => ['nullable', 'string'],
        ]);

        $sub = PushSubscription::updateOrCreate(
            ['user_id' => $request->user()->id, 'endpoint' => $validated['endpoint']],
            [
                'p256dh_key' => $validated['p256dh_key'] ?? null,
                'auth_token' => $validated['auth_token'] ?? null,
                'user_agent' => $request->userAgent(),
            ]
        );

        return $this->success($sub, 'Push subscription saved.', 201);
    }
}
