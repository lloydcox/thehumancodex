<?php

namespace App\Http\Controllers;

use App\Post;
use App\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Handles search functionality for users and posts.
 *
 * This controller provides methods to display search results and filter options.
 * It parses search queries and applies filters to find relevant users and posts.
 */
class SearchController extends Controller
{
    /**
     * Display the main search results page.
     *
     * @param \Illuminate\Http\Request $request The incoming HTTP request containing the search query and filters.
     * @return \Illuminate\Contracts\View\View
     */
    public function index(Request $request): View
    {
        $results = collect([
            'users' => $this->getUsers($request),
            'posts' => $this->getPosts($request)
        ]);

        return view('user.search.index', compact('results'));
    }

    /**
     * Display the search filters page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function filters(): View
    {
        return view('user.search.filters');
    }

    /**
     * Parse the search query and filters from the request.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Support\Collection A collection containing the search term and parsed filters.
     */
    private function parseInput(Request $request): \Illuminate\Support\Collection
    {
        $data = collect([
            'search' => $request->get('q'),
            'filters' => collect($request->get('filters')),
        ]);

        $data['filters'] = $data['filters']->map(function ($filter) {
            if ($filter) {
                return explode(',', str_replace(' ', '', $filter));
            }
            return null;
        });

        return $data;
    }

    /**
     * Get users matching the search criteria.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Database\Eloquent\Collection
     */
    private function getUsers(Request $request): Collection
    {
        $query = User::where('id', '!=', Auth::id())->take(10);
        $searchData = $this->parseInput($request);

        if ($searchData['search']) {
            $names = explode(' ', $searchData['search']);
            $query->where(function ($q) use ($names) {
                foreach (['first_name', 'last_name'] as $key => $field) {
                    foreach ($names as $key2 => $name) {
                        if (!$key && !$key2) {
                            $q->where($field, 'like', "$name%");
                        } else {
                            $q->orWhere($field, 'like', "$name%");
                        }
                    }
                }
            });
        }

        if (!empty($searchData['filters']['placeOfBirth'])) {
            $query->whereIn('location', $searchData['filters']['placeOfBirth']);
        }

        return $query->get();
    }

    /**
     * Get posts matching the search criteria.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Database\Eloquent\Collection
     */
    private function getPosts(Request $request): Collection
    {
        $query = Post::with('user', 'comments.user')->take(10);
        $searchData = $this->parseInput($request);

        if ($searchData['search']) {
            $query->where('title', 'like', "%{$searchData['search']}%");
        }

        if (!empty($searchData['filters']['codexLocation'])) {
            $query->whereIn('location', $searchData['filters']['codexLocation']);
        }

        if (!empty($searchData['filters']['placeOfBirth'])) {
            $query->whereHas('user', function ($q) use ($searchData) {
                $q->whereIn('location', $searchData['filters']['placeOfBirth']);
            });
        }

        return $query->get();
    }
}
