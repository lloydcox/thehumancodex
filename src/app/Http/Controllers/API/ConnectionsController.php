<?php

namespace App\Http\Controllers\API;

use App\Connection;
use App\ConnectionCategory;
use App\ConnectionGrouping;
use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Handles API requests related to user connections and their categories.
 */
class ConnectionsController
{
    /**
     * Get a list of all users connected to a given user.
     *
     * @param \App\User $user The user whose connections are to be listed.
     * @return \Illuminate\Http\JsonResponse
     */
    public function connectionsList(User $user): JsonResponse
    {
        return response()->json([
            'message' => 'Connections retrieved successfully.',
            'status' => 'success',
            'data' => Connection::allConnectedTo($user),
        ]);
    }

    /**
     * Remove the connection between the authenticated user and another user.
     *
     * @param \App\User $user The user to disconnect from.
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function removeConnection(User $user, Request $request): JsonResponse
    {
        $authUser = $request->user();
        Connection::removeConnectionsBetween($authUser, $user);

        return response()->json([
            'message' => 'Connection was removed!',
            'status' => 'success',
            'data' => Connection::allConnectedTo($authUser)
        ]);
    }

    /**
     * Send connection invitations to a list of emails.
     *
     * If an email belongs to an existing user, a connection request is created.
     * If not, an email invitation should be sent (TODO).
     *
     * @param \Illuminate\Http\Request $request The request containing a list of emails.
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendInvitation(Request $request): JsonResponse
    {
        $authUser = $request->user();
        $emails = collect($request->input('emails', []));
        $users = User::whereIn('email', $emails)->get();

        foreach ($users as $user) {
            Connection::addConnectionBetween($authUser, $user);
        }

        foreach ($emails->diff($users->pluck('email')) as $email) {
            // TODO: Add logic to send an email invitation to the app for non-existing users.
        }

        return response()->json([
            'message' => 'Invitations were sent.',
            'status' => 'success',
            'data' => null
        ]);
    }

    /**
     * Get the list of connection categories, indicating which ones apply to a specific connection.
     *
     * @param \App\User $user The user who is the target of the connection.
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function connectionCategoryList(User $user, Request $request): JsonResponse
    {
        $authUser = $request->user();
        $connectionCategories = ConnectionCategory::all();

        $connection = Connection::connectionWith($user);
        $assignedCategoryIds = $connection ? $connection->groups()->pluck('connection_category_id') : collect();

        $connectionCategories->each(function ($category) use ($assignedCategoryIds) {
            $category->checked = $assignedCategoryIds->contains($category->id);
        });

        return response()->json([
            'message' => 'Connection categories retrieved!',
            'status' => 'success',
            'data' => ['connectionCategories' => $connectionCategories],
        ]);
    }

    /**
     * Update the categories for a specific connection.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function connectionCategoryStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'connectedUser' => 'required|integer|exists:users,id',
            'selectedConnectionCategories' => 'nullable|string',
        ]);

        $authUser = $request->user();
        $connection = Connection::connectionWith(User::find($validated['connectedUser']));
        if (!$connection) {
            return response()->json(['message' => 'Connection not found.'], 404);
        }

        // Sync the categories for the connection.
        ConnectionGrouping::where('connection_id', $connection->id)->delete();
        $categoryIds = !empty($validated['selectedConnectionCategories']) ? explode(',', $validated['selectedConnectionCategories']) : [];

        $newGroupings = collect($categoryIds)->map(function ($id) use ($connection) {
            if (is_numeric($id) && $id > 0) {
                return ['connection_id' => $connection->id, 'connection_category_id' => (int)$id];
            }
            return null;
        })->filter()->all();

        if (!empty($newGroupings)) {
            ConnectionGrouping::insert($newGroupings);
        }

        return response()->json([
            'message' => 'Connection categories updated!',
            'status' => 'success',
            'data' => null
        ]);
    }

    /**
     * Get connections that belong to a given list of category IDs.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getConnectionsByConnectionCategories(): JsonResponse
    {
        $categoryIds = request('categories') ? explode(',', request('categories')) : null;
        if (empty($categoryIds)) {
            return response()->json([
                'message' => 'Connection categories are required.',
                'status' => 'failed',
                'data' => []
            ], 422);
        }

        $loggedInUserId = Auth::id();

        // Get IDs of connections that have the specified categories
        $connectionIds = ConnectionGrouping::whereIn('connection_category_id', $categoryIds)
            ->pluck('connection_id')->unique();

        // Get the actual connections and eager load the user models
        $connections = Connection::whereIn('id', $connectionIds)
            ->where(function ($query) use ($loggedInUserId) {
                $query->where('user_id', $loggedInUserId)
                      ->orWhere('connected_user_id', $loggedInUserId);
            })
            ->with(['sender', 'invited'])->get();

        // Extract the user models from the connections
        $users = $connections->map(function ($connection) use ($loggedInUserId) {
            return $connection->user_id == $loggedInUserId ? $connection->invited : $connection->sender;
        })->unique('id')->values();

        return response()->json([
            'message' => 'Connections retrieved successfully.',
            'status' => 'success',
            'data' => $users
        ]);
    }
}