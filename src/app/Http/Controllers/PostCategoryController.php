<?php

namespace App\Http\Controllers;

use App\PostCategory;
use Illuminate\Http\JsonResponse;

/**
 * Handles API requests for post categories.
 *
 * This controller provides a method to retrieve all available post categories.
 */
class PostCategoryController extends Controller
{
    /**
     * Retrieve all post categories.
     *
     * Returns a JSON response containing a list of all post categories
     * from the database.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(): JsonResponse
    {
        $postCategories = PostCategory::all();
        return response()->json([
            'status' => 'success',
            'message' => '',
            'data' => $postCategories
        ]);
    }
}
