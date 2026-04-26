<?php

namespace App\Services;

use App\Exceptions\ConflictException;
use App\Helpers\PaginationHelper;
use App\Integration\Client\RequestService;
use App\Exceptions\NotFoundException;
use App\Models\Show;
use App\Repositories\Contracts\EpisodeRepositoryInterface;
use App\Repositories\Contracts\ShowRepositoryInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\DB;

class ShowService
{
    public function __construct(
        private readonly ShowRepositoryInterface $showRepository,
        private readonly EpisodeRepositoryInterface $episodeRepository,
        private readonly RequestService $requestService
    ) {
    }

    public function createShow(string $name): Show
    {
        $dto = $this->requestService->getShow($name);

        if (!$dto) {
            throw new NotFoundException('Show não encontrado na TVMaze');
        }

        $existing = $this->showRepository->findByIntegrationId($dto->id);

        if ($existing) {
            throw new ConflictException('Show já sincronizado');
        }

        try {
            return $this->runInTransaction(function () use ($dto) {
                $show = $this->showRepository->create([
                    'id_integration' => $dto->id,
                    'name' => $dto->name,
                    'type' => $dto->type,
                    'language' => $dto->language,
                    'status' => $dto->status,
                    'runtime' => $dto->runtime,
                    'average_runtime' => $dto->averageRuntime,
                    'official_site' => $dto->officialSite,
                    'rating' => $dto->rating?->average,
                    'summary' => $dto->summary ?: null,
                ]);

                foreach ($dto->episodes as $episode) {
                    $this->episodeRepository->create([
                        'show_id' => $show->id,
                        'id_integration' => $episode->id,
                        'name' => $episode->name,
                        'season' => $episode->season,
                        'number' => $episode->number,
                        'type' => $episode->type,
                        'airdate' => $episode->airdate,
                        'airtime' => $episode->airtime,
                        'airstamp' => $episode->airstamp,
                        'runtime' => $episode->runtime,
                        'rating' => $episode->rating?->average,
                        'summary' => $episode->summary ?: null,
                    ]);
                }

                return $show;
            });
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                throw new ConflictException('Show já sincronizado', $e);
            }

            throw $e;
        }
    }

    public function listShows(
        ?string $name = null,
        string $sort = 'created_at',
        string $order = 'desc',
        int $size = 15
    ): array {
        $paginator = $this->showRepository->lists(
            name: $name,
            sort: $sort,
            order: $order,
            size: $size,
        );

        return PaginationHelper::formatPageResult($paginator);
    }

    public function getShow(string $id): Show
    {
        $show = $this->showRepository->getShowById($id);

        if (!$show) {
            throw new NotFoundException('Show não encontrado');
        }

        return $show;
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;

        if (in_array($sqlState, ['23000', '23505'], true)) {
            return true;
        }

        return str_contains(strtolower($exception->getMessage()), 'unique');
    }

    private function runInTransaction(callable $callback): mixed
    {
        if (Facade::getFacadeApplication() === null) {
            return $callback();
        }

        return DB::transaction($callback);
    }
}
