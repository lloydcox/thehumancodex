<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Handles API requests for searching the Frequently Asked Questions (FAQ).
 */
class FAQSearchController extends Controller
{
    /**
     * Search the FAQ content and display the results.
     *
     * This method searches for a given keyword within the keywords of the FAQ
     * data stored in the `constance.faq` configuration file. It returns a view
     * with the search results or a message if no results are found.
     *
     * @param \Illuminate\Http\Request $request The incoming HTTP request.
     * @return \Illuminate\Contracts\View\View
     */
    public function index(Request $request): View
    {
        $keyword = $request->input('keyword');

        if (!$keyword) {
            return view('public.search_results', [
                'results' => [],
                'keyword' => null,
                'message' => 'Please enter a search query.'
            ]);
        }

        $allFaqs = Arr::flatten(config('constance.faq', []), 1);
        $results = collect($allFaqs)->filter(function ($faqItem) use ($keyword) {
            foreach ($faqItem['key_word'] as $word) {
                if (Str::contains(strtolower($word), strtolower($keyword))) {
                    return true;
                }
            }
            return false;
        })->map(function ($faqItem) {
            return [
                'question' => $faqItem['question'],
                'answer' => $faqItem['answer'],
                'slug' => $faqItem['slug']
            ];
        })->unique('slug')->values();

        return view('public.search_results', [
            'results' => $results,
            'keyword' => $keyword,
            'message' => $results->isEmpty() ? 'No search results found.' : null
        ]);
    }
}
