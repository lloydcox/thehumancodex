<?php

namespace App\Http\Controllers;

use App\Comments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Handles the creation of comments on posts.
 *
 * This controller is responsible for storing new comments made by users on a post,
 * creating a notification for the post owner, and returning a JSON response.
 */
class CommentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return void
     */
    public function index()
    {
        // Not implemented.
    }

    /**
     * Create and store a new comment on a post.
     *
     * @param \Illuminate\Http\Request $request The incoming HTTP request containing the comment content.
     * @param int $post_id The ID of the post being commented on.
     * @return \Illuminate\Http\JsonResponse
     */
    public function create(Request $request, int $post_id): JsonResponse
    {
        $user = Auth::user();
        $content = $request->get('comment');

        $comment = Comments::create([
            'user_id' => $user->id,
            'post_id' => $post_id,
            'content' => $content,
        ]);

        $this->createNotification($user, $comment, $user->id, 'add', $post_id);
        $comment->user = $user;

        return response()->json([
            'message' => 'Comment was added!',
            'status' => 'success',
            'data' => $comment
        ], 201);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return void
     */
    public function store(Request $request)
    {
        // Not implemented.
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return void
     */
    public function show(int $id)
    {
        // Not implemented.
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return void
     */
    public function edit(int $id)
    {
        // Not implemented.
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param int $id
     * @return void
     */
    public function update(Request $request, int $id)
    {
        // Not implemented.
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return void
     */
    public function destroy(int $id)
    {
        // Not implemented.
    }
}
