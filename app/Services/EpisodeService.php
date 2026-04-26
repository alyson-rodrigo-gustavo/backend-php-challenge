<?php

namespace App\Services;

use App\Exceptions\NotFoundException;
use App\Repositories\Contracts\EpisodeRepository;

class EpisodeService
{
    public function __construct(private readonly EpisodeRepository $episodeRepository)
    {
    }

    public function averageRatingBySeason(?string $showId = null, int $size = 15): array
    {
        $total = $this->episodeRepository->countEpisodes($showId);

        if ($total === 0) {
            throw new NotFoundException(
                $showId
                    ? 'Nenhum episódio encontrado para este show'
                    : 'Nenhum episódio cadastrado'
            );
        }

        $paginator = $this->episodeRepository->paginateShows(
            showId: $showId,
            size: $size
        );

        $showIds = collect($paginator->items())
            ->pluck('show_id')
            ->toArray();

        $collection = $this->episodeRepository->averageRatingBySeason(
            showId: $showId,
            showIds: $showIds
        );

        $grouped = $collection->groupBy('show_id');

        $shows = collect($showIds)->map(function ($id) use ($grouped) {
            $seasons = $grouped->get($id, collect());

            return [
                'show_id' => $id,
                // se seasons vazia -> show tem episodios, mas todos com rating null
                'seasons' => $seasons->map(fn ($row) => [
                    'season' => $row->season,
                    'average_rating' => round($row->average_rating ?? 0, 2),
                ])->values()->toArray(),
            ];
        })->toArray();

        return [
            'items' => $shows,
            'total' => $this->episodeRepository->countShows($showId),
            'page' => $paginator->currentPage() - 1,
            'size' => $paginator->perPage(),
        ];
    }
}
