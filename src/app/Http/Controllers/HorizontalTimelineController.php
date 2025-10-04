<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * Handles the display of the horizontal timeline feature.
 *
 * This controller is responsible for showing a timeline view of a user's
 * profile in a horizontal layout.
 */
class HorizontalTimelineController extends Controller
{
    /**
     * Display the horizontal timeline page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function index(): View
    {
        return view('user.profile.horizontal-timeline');
    }
}
