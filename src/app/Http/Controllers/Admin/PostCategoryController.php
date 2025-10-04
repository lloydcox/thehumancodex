<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\PostCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Manages Post Categories in the admin panel.
 *
 * This controller handles the creation, display, updating, and deletion of
 * post categories, which are used to classify user posts.
 */
class PostCategoryController extends Controller
{
    /**
     * Display a listing of the post categories.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function show(): View
    {
        return view('admin.pages.post_categories', [
            'post_categories' => PostCategory::all()
        ]);
    }

    /**
     * Show the form for creating a new post category.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function showPostCategoryForm(): View
    {
        return view('admin.pages.add_new_post_category');
    }

    /**
     * Show the form for editing the specified post category.
     *
     * @param \App\PostCategory $postCategory The category to edit.
     * @return \Illuminate\Contracts\View\View
     */
    public function showEditPostCategoryFrom(PostCategory $postCategory): View
    {
        return view('admin.pages.edit_post_category', [
            'postCategory' => $postCategory
        ]);
    }

    /**
     * Update the specified post category in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param \App\PostCategory $postCategory The category to update.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function editPostCategory(Request $request, PostCategory $postCategory): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:250|unique:post_categories,title,' . $postCategory->id,
            'description' => 'nullable|string|max:250',
            'color_code' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $postCategory->update($validator->validated());
        return redirect()->route('admin.post-categories.show')->with('success', 'Category updated successfully.');
    }

    /**
     * Store a newly created post category in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:250|unique:post_categories,title',
            'description' => 'nullable|string|max:250',
            'color_code' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        PostCategory::create($validator->validated());
        return redirect()->route('admin.post-categories.show')->with('success', 'Category created successfully.');
    }

    /**
     * Remove the specified post category from storage.
     *
     * The category can only be deleted if it is not currently associated with any posts.
     *
     * @param \App\PostCategory $postCategory The category to delete.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function delete(PostCategory $postCategory): RedirectResponse
    {
        if ($postCategory->posts()->exists()) {
            return redirect()->back()->with('error', 'This category has posts associated with it and cannot be deleted.');
        }

        $postCategory->delete();
        return redirect()->route('admin.post-categories.show')->with('success', 'Category deleted successfully.');
    }
}
