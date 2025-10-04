<?php

namespace App\Services;

use App\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;
use Intervention\Image\Image as InterventionImage;

/**
 * Handles the process of uploading and updating user avatars.
 *
 * This service encapsulates the logic for processing a new avatar image,
 * storing it, removing the old one, and updating the user's record.
 */
class AvatarUploader
{
    /**
     * The filesystem disk instance.
     *
     * @var \Illuminate\Contracts\Filesystem\Filesystem
     */
    private $disk;

    /**
     * AvatarUploader constructor.
     */
    public function __construct()
    {
        $this->disk = Storage::disk('public');
    }

    /**
     * Upload and update a user's avatar.
     *
     * This is the main public method that orchestrates the avatar upload process
     * within a database transaction to ensure data integrity.
     *
     * @param \App\User $user The user whose avatar is being updated.
     * @param string $image The base64 encoded image string.
     * @return string The public path to the new avatar.
     */
    public function upload(User $user, string $image): string
    {
        DB::beginTransaction();

        $file = $this->makeImage($image);
        $path = $this->uploadImage($user, $file);

        $this->removeOldAvatar($user);

        $this->updateUser($user, $path);

        DB::commit();

        return $user->fresh()->avatar;
    }

    /**
     * Create and process an image from a base64 string.
     *
     * @param string $image The base64 encoded image string.
     * @return \Intervention\Image\Image
     */
    private function makeImage(string $image): InterventionImage
    {
        $file = Image::make($image);

        $file->fit(800, 800, function ($constraint) {
            $constraint->aspectRatio();
            $constraint->upsize();
        });

        return $file;
    }

    /**
     * Store the processed image file.
     *
     * @param \App\User $user The user object.
     * @param \Intervention\Image\Image $file The processed image file.
     * @return string The public storage path of the new avatar.
     */
    private function uploadImage(User $user, InterventionImage $file): string
    {
        $userId = $user->id;
        $fileName = time() . ".png";
        $imagePath = "images/user/{$userId}/{$fileName}";
        $this->disk->put($imagePath, (string)$file->encode());

        return '/storage/' . $imagePath;
    }

    /**
     * Remove the user's old avatar file if it exists.
     *
     * @param \App\User $user
     * @return void
     */
    private function removeOldAvatar(User $user): void
    {
        $currentAvatar = $user->avatar; // Uses the accessor
        if ($currentAvatar && $currentAvatar !== '/images/profile_placeholder.png') {
            $path = str_replace('/storage/', '', $currentAvatar);
            if ($this->disk->exists($path)) {
                $this->disk->delete($path);
            }
        }
    }

    /**
     * Update the user's avatar path in the database.
     *
     * @param \App\User $user
     * @param string $path The public path to the new avatar.
     * @return \App\User
     */
    private function updateUser(User $user, string $path): User
    {
        $user->data()->updateOrCreate(
            ['code' => 'avatar'],
            ['value' => $path]
        );

        return $user;
    }
}