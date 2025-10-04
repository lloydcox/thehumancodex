<?php

namespace App\Http\Controllers;

use App\Post;
use App\PostCategory;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

/**
 * Handles GDPR-related requests for accessing user data.
 *
 * This controller provides methods for users to view their own data,
 * such as their posts (moments), comments, kudos, and connections,
 * in compliance with data access rights.
 */
class AccessUserDataController extends Controller
{
    /**
     * Display the main page for data access options.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function show(): View
    {
        return view('user.gdpr.access_data');
    }

    /**
     * Display the user's posts (moments), grouped by date.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function showMoments(): View
    {
        $posts = Auth::user()->posts()->with('postCategory', 'comments.user', 'kudos.user', 'user')
            ->orderBy('updated_at', 'DESC')->get();
        $groupedResult = [];
        $tempDates = [];
        foreach ($posts as $post) {
            $date = Carbon::parse($post->date)->format('Y-m-d');
            if (!in_array($date, $tempDates)) {
                $tempDates[] = $date;
                $groupedResult[$date] = [
                    $post
                ];
            } else {
                $groupedResult[$date][] = $post;
            }
        }

        $allCategories = PostCategory::all();
        return view('user.gdpr.access_moments', [
            'moments' => json_encode($groupedResult),
            'categories' => $allCategories
        ]);
    }

    /**
     * Display the user's comments, grouped by date.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function showComments(): View
    {
        $comments = Auth::user()->comments()->with('user')
            ->orderBy('updated_at', 'DESC')->get();
        $groupedResult = [];
        $tempDates = [];
        foreach ($comments as $index => $comment) {
            $date = Carbon::parse($comment->updated_at)->format('Y-m-d');
            $post = Post::where('id', $comment->post_id)->with('postCategory', 'comments.user', 'kudos.user', 'user')->first();
            if ($post) {
                $comments[$index]->post = $post;
                if (!in_array($date, $tempDates)) {
                    $tempDates[] = $date;
                    $groupedResult[$date] = [
                        $comment
                    ];
                } else {
                    $groupedResult[$date][] = $comment;
                }
            }
        }

        $allCategories = PostCategory::all();
        return view('user.gdpr.access_comments', [
            'comments' => json_encode($groupedResult),
            'categories' => $allCategories
        ]);
    }

    /**
     * Display the user's kudos, grouped by date.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function showKudos(): View
    {
        $kudos = Auth::user()->kudos()->with('user')
            ->orderBy('updated_at', 'DESC')->get();
        $groupedResult = [];
        $tempDates = [];
        foreach ($kudos as $index => $kudosItem) {
            $date = Carbon::parse($kudosItem->updated_at)->format('Y-m-d');
            $post = Post::where('id', $kudosItem->post_id)->with('postCategory', 'comments.user', 'kudos.user', 'user')->first();
            if ($post) {
                $kudos[$index]->post = $post;
                if (!in_array($date, $tempDates)) {
                    $tempDates[] = $date;
                    $groupedResult[$date] = [
                        $kudosItem
                    ];
                } else {
                    $groupedResult[$date][] = $kudosItem;
                }
            }
        }

        $allCategories = PostCategory::all();
        return view('user.gdpr.access_kudos', [
            'kudos' => json_encode($groupedResult),
            'categories' => $allCategories
        ]);
    }

    /**
     * Display the user's connections, grouped by date.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function showConnections(): View
    {
        $connections = Auth::user()->connections()->accepted()->with('user')
            ->orderBy('updated_at', 'DESC')->get();
        $groupedResult = [];
        $tempDates = [];
        foreach ($connections as $index => $connection) {
            $date = Carbon::parse($connection->updated_at)->format('Y-m-d');
            if (!in_array($date, $tempDates)) {
                $tempDates[] = $date;
                $groupedResult[$date] = [
                    $connection->user
                ];
            } else {
                $groupedResult[$date][] = $connection->user;
            }
        }
        return view('user.gdpr.access_connections', [
            'connections' => json_encode($groupedResult)
        ]);
    }
}
