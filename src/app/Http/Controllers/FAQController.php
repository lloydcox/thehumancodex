<?php

namespace App\Http\Controllers;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Handles the display of the Frequently Asked Questions (FAQ) pages.
 *
 * This controller retrieves FAQ data from a configuration file and displays
 * both the main FAQ page with top questions and individual answer pages,
 * which can contain either text or video content.
 */
class FAQController extends Controller
{
    /**
     * Display the main FAQ page with a selection of top questions.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function showFaqPage(): View
    {
        $topQuestions = [];
        $i = 0;
        foreach (config('constance.faq', []) as $category) {
            if ($i < 3 && isset($category[$i])) {
                $topQuestions[$i] = $category[$i];
            }
            $i++;
        }
        return view('public.faq', [
            'topQuestions' => $topQuestions,
        ]);
    }

    /**
     * Display the answer page for a specific FAQ.
     *
     * This method finds the FAQ item corresponding to the provided slug
     * in the request. Based on the configuration for that item, it renders
     * a view with either a text answer or a video.
     *
     * @param \Illuminate\Http\Request $request The incoming request, expected to contain the 'slug' of the FAQ.
     * @return \Illuminate\Contracts\View\View|void
     */
    public function showVideoPage(Request $request)
    {
        $slug = $request->slug;
        foreach (config('constance.faq', []) as $category) {
            foreach ($category as $faqItem) {
                if ($slug === $faqItem['slug']) {
                    if ($faqItem['showVideo'] === false) {
                        return view('public.faq_answers', [
                            'type' => 1,
                            'section' => $faqItem['question'],
                            'answer' => $faqItem['answer'],
                        ]);
                    } else {
                        return view('public.faq_answers', [
                            'type' => 2,
                            'section' => $faqItem['question'],
                            'answer' => $faqItem['video_path']
                        ]);
                    }
                }
            }
        }
        // It's good practice to handle the case where the slug is not found.
        abort(404);
    }
}
