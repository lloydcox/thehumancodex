<?php

namespace App\Http\Controllers\API;

use App\Exceptions\GoogleApiException;
use App\Http\Controllers\Controller;
use App\Services\Google\GoogleAutocompleteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Handles API requests for location-based searches.
 */
class SearchController extends Controller
{
    /**
     * Get place autocomplete suggestions from the Google Places API.
     *
     * @param \Illuminate\Http\Request $request The incoming request containing the search query.
     * @param \App\Services\Google\GoogleAutocompleteService $googlePlaces The service to interact with the Google Places API.
     * @return \Illuminate\Http\JsonResponse
     */
    public function places(Request $request, GoogleAutocompleteService $googlePlaces): JsonResponse
    {
        try {
            $response = $googlePlaces->search($request->get('query'));
            return response()->json([
                'status' => 'success',
                'data' => $response['places'],
                'message' => ''
            ]);
        } catch (GoogleApiException $e) {
            return response()->json([
                'status' => 'error',
                'data' => [],
                'message' => 'No suggestions found'
            ], 404);
        }
    }
}