<?php

namespace App\Http\Controllers;


use App\ConnectionCategory;
use App\PostCategory;
use App\UserCookieApproval;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Handles the display of static content pages and the main landing page.
 *
 * This controller is responsible for returning views for various informational
 * pages like "About Us", "FAQ", "Legal", etc. It also determines whether
 * to show the public landing page or the authenticated user's dashboard.
 */
class CmsController extends Controller
{
    /**
     * Display the "About Us" page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function about(): View
    {
        return view('public.about');
    }

    /**
     * Display the "Frequently Asked Questions" page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function faq(): View
    {
        return view('public.faq');
    }

    /**
     * Display the "Legal" information page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function legal(): View
    {
        return view('public.legal');
    }

    /**
     * Display the "Privacy Policy" page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function policy(): View
    {
        return view('public.policy');
    }

    /**
     * Display the "Terms of Service" page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function terms(): View
    {
        return view('public.terms');
    }

    /**
     * Display the "Cookie Policy" page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function cookies(): View
    {
        return view('public.cookies');
    }

    /**
     * Display the "Contact Us" page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function contact(): View
    {
        return view('public.contact');
    }

    /**
     * Display the "Community Rules" page.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function rules(): View
    {
        return view('public.rules');
    }

    /**
     * Display the main landing page or the user dashboard.
     *
     * If the user is authenticated, it displays their personalized dashboard,
     * checks for cookie consent, and passes relevant data to the view.
     * If the user is a guest, it displays the public landing page.
     *
     * @param \Illuminate\Http\Request $request The incoming HTTP request.
     * @return \Illuminate\Contracts\View\View
     */
    public function landing(Request $request): View
    {
        $user = Auth::user();
        $postCategories = PostCategory::all();
        $connectionCategories = ConnectionCategory::all();
        $cookieBanner = false;

        if ($user) {
            $userCookieApproval = UserCookieApproval::where('user_id', $user->id)->first();
            if (is_null($userCookieApproval)) {
                $cookieBanner = true;
            } elseif ($request->ip() !== $userCookieApproval->client_ip) {
                $cookieBanner = true;
            } elseif ($userCookieApproval->status !== 'Agreed') {
                $cookieBanner = true;
            }

            return view('user.index', compact('user', 'postCategories', 'cookieBanner', 'connectionCategories'));
        }

        return view('landing');
    }
}
