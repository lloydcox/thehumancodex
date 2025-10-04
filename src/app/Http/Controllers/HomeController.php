<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * Handles the display of the main application dashboard.
 *
 * This controller ensures that the user is authenticated before showing
 * the primary "home" or dashboard view of the application.
 */
class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * This constructor applies the 'auth' middleware to all methods in
     * this controller, ensuring that only authenticated users can access them.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function index(): View
    {
        return view('home');
    }
}
