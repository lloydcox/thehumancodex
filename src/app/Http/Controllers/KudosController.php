<?php

namespace App\Http\Controllers;

use App\Kudos;
use App\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Handles the "kudos" (like) functionality for posts.
 *
 * This controller provides a method to toggle a kudo on a post.
 * It creates or deletes the kudo and its associated notification.
 */
class KudosController extends Controller
{
    /**
     * Toggle a kudo on a specific post for the authenticated user.
     *
     * If a kudo from the user already exists for the post, it is removed,
     * along with its corresponding notification. If no kudo exists, a new
     * one is created, and a notification is generated for the post owner.
     *
     * @param int $postId The ID of the post to toggle the kudo on.
     * @return \Illuminate\Http\JsonResponse
     */
    public function toggle(int $postId): JsonResponse
    {
        $user = Auth::user();
        $userId = $user->id;
        $kudoData = [
            'user_id' => $userId,
            'post_id' => $postId,
        ];

        // Notification data to find and delete the specific kudo notification.
        $notificationData = [
            'notifyUser_id' => $userId,
            'post_id' => $postId,
            'target_type' => 'App\Kudos'
        ];

        if (Kudos::where($kudoData)->exists()) {
            Kudos::where($kudoData)->delete();
            Notification::where($notificationData)->delete();

            return response()->json([
                'message' => 'Kudos was removed!',
                'status' => 'success',
                'data' => ['user_id' => $user->id]
            ], 200);
        }

        $kudos = Kudos::create($kudoData);
        $this->createNotification(Auth::user(), $kudos, $userId, 'add', $postId);

        $kudos->user = $user;

        return response()->json([
            'message' => 'Kudos was added!',
            'status' => 'success',
            'data' => $kudos
        ], 201);
    }
}
