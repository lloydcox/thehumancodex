<?php
/**
 * Created by PhpStorm.
 * User: szyman
 * Date: 05.12.18
 * Time: 18:27
 */

namespace App\Services\Google;


use App\Exceptions\GoogleApiException;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;
use Psr\Http\Message\ResponseInterface;

/**
 * An abstract base class for interacting with Google API services.
 *
 * This class provides common functionality, such as an HTTP client,
 * API key management, and a generic method for making GET requests.
 */
abstract class GoogleService
{
    /**
     * The Google API key.
     * @var string
     */
    protected $apiKey;

    /**
     * The Guzzle HTTP client instance.
     * @var \GuzzleHttp\Client
     */
    protected $httpClient;

    /**
     * The expected format of the API response.
     * @var string
     */
    protected $format = 'json';

    /**
     * GoogleService constructor.
     *
     * Initializes the Google API key and the HTTP client.
     */
    public function __construct()
    {
        $this->apiKey = env('GOOGLE_API_KEY');
        $this->httpClient = new HttpClient();
    }

    /**
     * Perform a GET request to a Google API endpoint.
     *
     * @param string $baseUrl The base URL of the API endpoint.
     * @param array $params An array of query parameters for the request.
     * @return object The decoded JSON response from the API.
     * @throws \App\Exceptions\GoogleApiException If the API request fails or returns a non-OK status.
     */
    public function get(string $baseUrl, array $params): object
    {
        $defaultParams = ['key' => $this->apiKey];
        $url = $baseUrl . '?' . http_build_query($defaultParams + $params);

        try {
            $response = $this->httpClient->request('GET', $url);
        } catch (GuzzleException $exception) {
            Log::error($exception->getMessage());
            throw new GoogleApiException('Failed to communicate with Google API.');
        }

        $data = $this->decodeResponse($response);

        if ($data->status !== 'OK') {
            throw new GoogleApiException($data->error_message ?? "Google API Status: {$data->status}");
        }

        return $data;
    }

    /**
     * Decode the HTTP response body.
     *
     * @param \Psr\Http\Message\ResponseInterface $response The HTTP response from the API.
     * @return mixed The decoded response body.
     */
    protected function decodeResponse(ResponseInterface $response)
    {
        return $this->format === 'json' ? json_decode($response->getBody()) : (string)$response->getBody();
    }
}