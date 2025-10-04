<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\UserCookieApproval;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Handles API requests related to user cookie consent.
 */
class CookieController extends Controller
{
    /**
     * Record the authenticated user's approval of cookie usage.
     *
     * This method finds an existing cookie approval record for the user or
     * creates a new one, setting the status to 'Agreed' and updating the
     * client's IP address.
     *
     * @param \Illuminate\Http\Request $request The incoming HTTP request.
     * @return \Illuminate\Http\JsonResponse
     */
    public function acceptCookies(Request $request): JsonResponse
    {
        try {
            UserCookieApproval::updateOrCreate(
                ['user_id' => Auth::id()],
                [
                    'client_ip' => $request->ip(),
                    'status' => 'Agreed'
                ]
            );
        } catch (\Exception $exception) {
            return response()->json([
                'message' => "An unexpected error occurred while saving cookie preferences.",
                'status' => 'error',
                'data' => $exception->getMessage()
            ], 500);
        }

        return response()->json([
            'message' => 'Cookie Approval Updated',
            'status' => 'success',
            'data' => null
        ]);
    }
}
