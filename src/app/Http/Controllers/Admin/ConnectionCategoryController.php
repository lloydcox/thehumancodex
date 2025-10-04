<?php

namespace App\Http\Controllers\Admin;

use App\ConnectionCategory;
use App\ConnectionGrouping;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Manages Connection Categories in the admin panel.
 *
 * This controller handles the creation, display, updating, and deletion of
 * connection categories, which are used to classify relationships between users.
 */
class ConnectionCategoryController extends Controller
{
    /**
     * Display a listing of the connection categories.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function show(): View
    {
        return view('admin.pages.connection_categories', [
            'connection_categories' => ConnectionCategory::all()
        ]);
    }

    /**
     * Show the form for creating a new connection category.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function showConnectionCategoryForm(): View
    {
        return view('admin.pages.add_new_connection_category');
    }

    /**
     * Show the form for editing the specified connection category.
     *
     * @param \App\ConnectionCategory $connectionCategory The category to edit.
     * @return \Illuminate\Contracts\View\View
     */
    public function showEditConnectionCategoryFrom(ConnectionCategory $connectionCategory): View
    {
        return view('admin.pages.edit_connection_category', [
            'connectionCategory' => $connectionCategory
        ]);
    }

    /**
     * Store a newly created connection category in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:250|unique:connection_categories,title',
            'description' => 'nullable|string|max:250',
            'color_code' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        ConnectionCategory::create($validator->validated());
        return redirect()->route('admin.connection-categories.show')->with('success', 'Category created successfully.');
    }

    /**
     * Update the specified connection category in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param \App\ConnectionCategory $connectionCategory The category to update.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function editConnectionCategory(Request $request, ConnectionCategory $connectionCategory): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:250|unique:connection_categories,title,' . $connectionCategory->id,
            'description' => 'nullable|string|max:250',
            'color_code' => 'required|string|max:255'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $connectionCategory->update($validator->validated());
        return redirect()->route('admin.connection-categories.show')->with('success', 'Category updated successfully.');
    }

    /**
     * Remove the specified connection category from storage.
     *
     * The category can only be deleted if it is not currently associated with any
     * active connection groupings.
     *
     * @param \App\ConnectionCategory $connectionCategory The category to delete.
     * @return \Illuminate\Http\RedirectResponse
     */
    public function delete(ConnectionCategory $connectionCategory): RedirectResponse
    {
        if ($connectionCategory->connectionGroupings()->exists()) {
            return redirect()->back()->with('error', 'This category is in use and cannot be deleted. Please edit it instead.');
        }

        $connectionCategory->delete();
        return redirect()->route('admin.connection-categories.show')->with('success', 'Category deleted successfully.');
    }
}
