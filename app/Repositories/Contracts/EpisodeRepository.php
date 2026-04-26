<?php

namespace App\Repositories\Contracts;

use App\Models\Episode;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class EpisodeRepository implements EpisodeRepositoryInterface
{
    public function __construct(private Episode $model) {}

    public function listByShow(string $showId): Collection
    {
        return $this->model
            ->where('show_id', $showId)
            ->get();
    }

    public function getById(string $id): ?Episode
    {
        return $this->model->findOrFail($id);
    }

    public function create(array $data): Episode
    {
        return $this->model->create($data);
    }

    public function update(string $id, array $data): Episode
    {
        $episode = $this->model->findOrFail($id);

        $episode->update($data);

        return $episode->fresh();
    }

    public function delete(string $id): void
    {
        $episode = $this->model->findOrFail($id);

        $episode->delete();
    }

    public function findByIntegrationId(int $integrationId): ?Episode
    {
        return $this->model
            ->where('id_integration', $integrationId)
            ->first();
    }

    public function countEpisodes(?string $showId = null): int
    {
        return $this->model
            ->when($showId, fn($q) => $q->where('show_id', $showId))
            ->count();
    }

    public function paginateShows(
        ?string $showId = null,
        int     $size   = 15
    ): LengthAwarePaginator {
        return $this->model
            ->select('show_id')
            ->when($showId, fn($q) => $q->where('show_id', $showId))
            ->distinct()
            ->orderBy('show_id')
            ->paginate($size, ['*'], 'page', null)
            ->setCollection(
                $this->model
                    ->select('show_id')
                    ->when($showId, fn($q) => $q->where('show_id', $showId))
                    ->distinct()
                    ->orderBy('show_id')
                    ->get()
            );
    }

    public function averageRatingBySeason(
        ?string $showId  = null,
        ?array  $showIds = null
    ): Collection {
        return $this->model
            ->selectRaw('show_id, season, AVG(rating) as average_rating')
            ->when($showId,  fn($q) => $q->where('show_id', $showId))
            ->when($showIds, fn($q) => $q->whereIn('show_id', $showIds))
            ->whereNotNull('rating')
            ->groupBy('show_id', 'season')
            ->orderBy('show_id')
            ->orderBy('season')
            ->get();
    }

    public function countShows(?string $showId = null): int
    {
        return $this->model
            ->select('show_id')
            ->when($showId, fn($q) => $q->where('show_id', $showId))
            ->distinct()
            ->count('show_id'); // ← COUNT(DISTINCT show_id)
    }
}