<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\AvatarUploader;
use App\UserCategoryInput;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * Handles API requests for updating user settings.
 *
 * This controller provides endpoints for updating a user's avatar, profile information,
 * email address, and password.
 */
class SettingsController extends Controller
{
    /**
     * Update the authenticated user's avatar.
     *
     * @param \Illuminate\Http\Request $request The request containing the base64-encoded image.
     * @param \App\Services\AvatarUploader $avatarUploader The service responsible for handling the avatar upload.
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateAvatar(Request $request, AvatarUploader $avatarUploader): JsonResponse
    {
        try {
            $user = $request->user();
            $image = $request->get('image');
            $avatar = $avatarUploader->upload($user, $image);
        } catch (\Exception $exception) {
            return response()->json([
                'message' => "We can't process this file. Try another one.",
                'status' => 'error',
                'data' => null
            ], 422);
        }

        return response()->json([
            'message' => 'Avatar was successfully updated',
            'status' => 'success',
            'data' => $avatar
        ]);
    }

    /**
     * Get the profile data for the authenticated user.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $user->only(['email', 'first_name', 'last_name', 'age', 'avatar', 'location', 'gender', 'description']);

        return response()->json([
            'message' => 'Profile data retrieved successfully.',
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Update the authenticated user's profile information.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'gender' => 'required|string|max:255',
            'description' => 'nullable|string',
            'categoryInputs' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Please check the form fields.',
                'status' => 'error',
                'data' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();
        try {
            $user = $request->user();
            $user->update($validator->validated());

            // Update description in user_data table
            $user->data()->updateOrCreate(
                ['code' => 'description'],
                ['value' => $request->input('description', '')]
            );

            // Update user category inputs
            if ($request->has('categoryInputs')) {
                foreach ($request->input('categoryInputs') as $index => $categoryInput) {
                    if ($categoryInput !== null) {
                        UserCategoryInput::updateOrCreate(
                            ['user_id' => $user->id, 'post_category_id' => $index],
                            ['input' => $categoryInput]
                        );
                    }
                }
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'An error occurred while updating the profile.',
                'status' => 'error',
                'data' => $e->getMessage()
            ], 500);
        }

        return response()->json([
            'message' => 'Profile was successfully updated',
            'status' => 'success',
            'data' => null
        ]);
    }

    /**
     * Update the authenticated user's email address.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateEmail(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:255|unique:users,email,' . Auth::id(),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Please check the form fields.',
                'status' => 'error',
                'data' => $validator->errors()
            ], 422);
        }

        $request->user()->update($validator->validated());

        return response()->json([
            'message' => 'Email was successfully updated',
            'redirect' => url('settings/account'),
            'status' => 'success',
            'data' => null
        ]);
    }

    /**
     * Update the authenticated user's password.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => 'required|string|confirmed|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Please check the form fields.',
                'status' => 'error',
                'data' => $validator->errors()
            ], 422);
        }

        $user = $request->user();

        if (!Hash::check($request->input('current_password'), $user->password)) {
            return response()->json([
                'message' => 'The provided current password does not match our records.',
                'status' => 'error',
                'data' => ['current_password' => 'Current password is invalid.']
            ], 422);
        }

        $user->password = Hash::make($request->input('new_password'));
        $user->save();

        return response()->json([
            'message' => 'Password was successfully changed',
            'redirect' => url('settings/account'),
            'status' => 'success',
            'data' => null
        ]);
    }
}
