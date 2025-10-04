<?php

namespace App\Http\Controllers\API;

use App\Connection;
use App\Http\Controllers\Controller;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Handles API requests for managing user connection requests.
 */
class RequestsController extends Controller
{
    /**
     * Get a list of all pending connection requests for the authenticated user.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function requestsList(): JsonResponse
    {
        $data = Connection::allRequestFor(Auth::user());

        return response()->json([
            'message' => 'Requests retrieved successfully.',
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Approve a pending connection request.
     *
     * This method ensures the authenticated user is the one who received the request,
     * updates the connection to be accepted, and creates a notification for the
     * user who originally sent the request.
     *
     * @param \App\Connection $connection The connection request to approve.
     * @return \Illuminate\Http\JsonResponse
     */
    public function approveRequest(Connection $connection): JsonResponse
    {
        // Ensure the authenticated user is the one receiving the request.
        if ($connection->connected_user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $connection->update(['accepted' => true]);

        // Notify the original sender that their request was accepted.
        $this->createNotification($connection->invited, $connection, $connection->user_id, 'add', null);

        return response()->json([
            'message' => 'You have a new connection! Nice!',
            'status' => 'success',
            'data' => Connection::allRequestFor(Auth::user())
        ]);
    }

    /**
     * Decline and delete a pending connection request.
     *
     * This method ensures the authenticated user is the one who received the request
     * before deleting it.
     *
     * @param \App\Connection $connection The connection request to decline.
     * @return \Illuminate\Http\JsonResponse
     */
    public function declineRequest(Connection $connection): JsonResponse
    {
        // Ensure the authenticated user is the one who can decline the request.
        if ($connection->connected_user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $connection->delete();

        return response()->json([
            'message' => 'Request was declined.',
            'status' => 'success',
            'data' => Connection::allRequestFor(Auth::user())
        ]);
    }
}