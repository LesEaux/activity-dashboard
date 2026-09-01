<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class HevyApiClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $apiKey,
    ) {
    }

    public function getWorkouts(int $page = 1, int $pageSize = 10): array
    {
        $response = $this->httpClient->request('GET', 'https://api.hevyapp.com/v1/workouts', [
            'headers' => [
                'api-key' => $this->apiKey,
            ],
            'query' => [
                'page' => $page,
                'pageSize' => $pageSize,
            ],
        ]);

        return $response->toArray();
    }

    public function getAllWorkouts(int $pageSize = 10): array
    {
        $firstPage = $this->getWorkouts(1, $pageSize);

        $allWorkouts = $firstPage['workouts'] ?? [];
        $pageCount = $firstPage['page_count'] ?? 1;

        for ($page = 2; $page <= $pageCount; $page++) {
            $data = $this->getWorkouts($page, $pageSize);
            $allWorkouts = array_merge($allWorkouts, $data['workouts'] ?? []);
        }

        return $allWorkouts;
    }

    public function getExerciseTemplates(int $page = 1, int $pageSize = 100): array
    {
        $response = $this->httpClient->request('GET', 'https://api.hevyapp.com/v1/exercise_templates', [
            'headers' => ['api-key' => $this->apiKey],
            'query' => ['page' => $page, 'pageSize' => $pageSize],
        ]);

        return $response->toArray();
    }

    public function getAllExerciseTemplates(int $pageSize = 100): array
    {
        $firstPage = $this->getExerciseTemplates(1, $pageSize);
        $templates = $firstPage['exercise_templates'] ?? [];
        $pageCount = (int) ($firstPage['page_count'] ?? 1);

        for ($page = 2; $page <= $pageCount; $page++) {
            $data = $this->getExerciseTemplates($page, $pageSize);
            $templates = array_merge($templates, $data['exercise_templates'] ?? []);
        }

        return $templates;
    }
}
