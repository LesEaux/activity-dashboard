<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class StravaApiClient
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private string $clientId,
        private string $clientSecret,
        private string $refreshToken,
    ) {
    }

    public function getAccessToken(): string
    {
        $response = $this->httpClient->request('POST', 'https://www.strava.com/api/v3/oauth/token', [
            'body' => [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'refresh_token' => $this->refreshToken,
                'grant_type' => 'refresh_token',
            ],
        ]);

        $data = $response->toArray(false);

        if (!isset($data['access_token'])) {
            throw new \RuntimeException('Impossible de récupérer un access_token Strava.');
        }

        return $data['access_token'];
    }

    public function getActivities(int $perPage = 10): array
    {
        $accessToken = $this->getAccessToken();

        $response = $this->httpClient->request('GET', 'https://www.strava.com/api/v3/athlete/activities', [
            'headers' => [
                'Authorization' => 'Bearer '.$accessToken,
            ],
            'query' => [
                'per_page' => $perPage,
            ],
        ]);

        return $response->toArray();
    }
}
