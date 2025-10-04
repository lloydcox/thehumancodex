<?php

namespace App\Services\Google;

use App\Exceptions\GoogleApiException;
use Illuminate\Support\Facades\Cache;

/**
 * A service for interacting with the Google Geocoding API.
 *
 * This service converts human-readable addresses into geographic coordinates
 * (latitude and longitude).
 */
class GoogleGeocodeService extends GoogleService
{
    /**
     * The base URL for the Google Geocoding API.
     * @var string
     */
    protected $baseUrl = 'https://maps.googleapis.com/maps/api/geocode/';

    /**
     * Find the geographic coordinates for a given address.
     *
     * Results are cached for 30 days to improve performance and reduce API costs.
     *
     * @param string $input The address or location name to geocode.
     * @return array An array containing the status, lat, lng, and formatted location.
     * @throws \App\Exceptions\GoogleApiException If no results are found.
     */
    public function find(string $input): array
    {
        $cacheKey = "place::geocode::" . md5($input);

        return Cache::remember($cacheKey, now()->addDays(30), function () use ($input) {
            $data = $this->get($this->serviceUrl(), [
                'address' => $input,
                'sensor' => 'false' // 'sensor' is deprecated, but set to false as per old best practices.
            ]);

            if (empty($data->results)) {
                throw new GoogleApiException("No results found for the address: {$input}");
            }

            return $this->parseResults($data);
        });
    }

    /**
     * Construct the specific service URL for the geocode endpoint.
     *
     * @return string The full URL for the geocode API.
     */
    private function serviceUrl(): string
    {
        return $this->baseUrl . $this->format;
    }

    /**
     * Parse the raw results from the Google Geocoding API.
     *
     * @param object $data The raw data object from the Google API response.
     * @return array A structured array containing the geocoded data.
     */
    private function parseResults(object $data): array
    {
        $result = $data->results[0];

        return [
            'status' => $data->status,
            'lng' => $result->geometry->location->lng,
            'lat' => $result->geometry->location->lat,
            'location' => $result->formatted_address
        ];
    }
}
