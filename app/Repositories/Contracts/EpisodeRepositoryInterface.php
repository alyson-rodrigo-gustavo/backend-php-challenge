<?php

namespace App\Repositories\Contracts;

use App\Models\Episode;
use Illuminate\Database\Eloquent\Collection;
interface EpisodeRepositoryInterface
{

    public function listByShow(string $showId): Collection;
    public function getById(string $id): ?Episode;
    public function create(array $data): Episode;
    public function update(string $id, array $data): Episode;
    public function delete(string $id): void;
    public function findByIntegrationId(int $integrationId): ?Episode;
    public function averageRatingBySeason(string $showId): Collection;

    public function countEpisodes(?string $showId = null): int;

}