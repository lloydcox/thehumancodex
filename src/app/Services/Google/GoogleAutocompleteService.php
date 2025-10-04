<?php

namespace App\Services\Google;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Arr;

/**
 * A service for interacting with the Google Places Autocomplete API.
 *
 * This service extends the base GoogleService to fetch, parse, and cache
 * location suggestions, specifically for cities.
 */
class GoogleAutocompleteService extends GoogleService
{
    /**
     * The base URL for the Google Places API.
     * @var string
     */
    protected $baseUrl = 'https://maps.googleapis.com/maps/api/place/';

    /**
     * Search for city suggestions based on user input.
     *
     * Results from the Google API are cached for 30 days to reduce API usage.
     *
     * @param string $input The user's search query.
     * @return array The parsed and cached search results.
     * @throws \App\Exceptions\GoogleApiException
     */
    public function search(string $input): array
    {
        $cacheKey = "place::autocomplete::" . md5($input);

        return Cache::remember($cacheKey, now()->addDays(30), function () use ($input) {
            $data = $this->get($this->serviceUrl(), [
                'input' => $input,
                'types' => '(cities)'
            ]);

            return $this->parseResults($data);
        });
    }

    /**
     * Construct the specific service URL for the autocomplete endpoint.
     *
     * @return string The full URL for the autocomplete API.
     */
    private function serviceUrl(): string
    {
        return $this->baseUrl . 'autocomplete/' . $this->format;
    }

    /**
     * Parse the raw results from the Google Places API into a structured array.
     *
     * @param object $data The raw data object from the Google API response.
     * @return array A structured array containing the status and a collection of places.
     */
    private function parseResults(object $data): array
    {
        $places = collect($data->predictions)->map(function ($prediction) {
            return [
                'city' => Arr::first($prediction->terms)->value,
                'country' => Arr::last($prediction->terms)->value ?? null
            ];
        });

        return [
            'status' => $data->status,
            'places' => $places->unique()->values(),
        ];
    }
}