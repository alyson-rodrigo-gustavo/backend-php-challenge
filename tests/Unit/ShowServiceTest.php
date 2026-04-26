<?php

namespace Tests\Unit;

use App\Integration\Client\RequestService;
use App\Integration\DTO\EpisodeRequestDTO;
use App\Integration\DTO\RatingDTO;
use App\Integration\DTO\ShowsRequestDTO;
use App\Models\Episode;
use App\Models\Show;
use App\Repositories\Contracts\EpisodeRepositoryInterface;
use App\Repositories\Contracts\ShowRepositoryInterface;
use App\Services\ShowService;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;

class ShowServiceTest extends TestCase
{

    private ShowRepositoryInterface|MockInterface $showRepository;
    private EpisodeRepositoryInterface|MockInterface $episodeRepository;
    private RequestService|MockInterface $requestService;
    private ShowService $service;

    protected function setUp(): void
    {
        parent::setUp();

        // arrange global — mocks das dependências
        $this->showRepository    = \Mockery::mock(ShowRepositoryInterface::class);
        $this->episodeRepository = \Mockery::mock(EpisodeRepositoryInterface::class);
        $this->requestService    = \Mockery::mock(RequestService::class);

        $this->service = new ShowService(
            $this->showRepository,
            $this->episodeRepository,
            $this->requestService
        );
    }

    protected function tearDown(): void
    {
        \Mockery::close();
        parent::tearDown();
    }

    public function test_create_show_throws_404_when_not_found_in_tvmaze(): void
    {
        // arrange
        $this->requestService
            ->shouldReceive('getShow')
            ->once()
            ->with('Show Inexistente')
            ->andReturn(null);

        // assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionCode(404);
        $this->expectExceptionMessage('Show não encontrado na TVMaze');

        // act
        $this->service->createShow('Show Inexistente');
    }

    public function test_create_show_throws_409_when_already_synced(): void
    {
        // arrange
        $dto = $this->makeShowDTO();

        $this->requestService
            ->shouldReceive('getShow')
            ->once()
            ->andReturn($dto);

        $this->showRepository
            ->shouldReceive('findByIntegrationId')
            ->once()
            ->with($dto->id)
            ->andReturn(new Show()); // ← simula show já existente

        // assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionCode(409);
        $this->expectExceptionMessage('Show já sincronizado');

        // act
        $this->service->createShow('Cobra Kai');
    }

    public function test_create_show_persists_show_and_episodes(): void
    {
        // arrange
        $dto  = $this->makeShowDTO();
        $show = new Show(['id' => 'uuid-fake', 'name' => 'Cobra Kai']);

        $this->requestService
            ->shouldReceive('getShow')
            ->once()
            ->andReturn($dto);

        $this->showRepository
            ->shouldReceive('findByIntegrationId')
            ->once()
            ->andReturn(null); // ← não existe ainda

        $this->showRepository
            ->shouldReceive('create')
            ->once()
            ->andReturn($show);

        // espera criar 1 episode
        $this->episodeRepository
            ->shouldReceive('create')
            ->once()
            ->andReturn(new Episode());

        // act
        $result = $this->service->createShow('Cobra Kai');

        // assert
        $this->assertInstanceOf(Show::class, $result);
        $this->assertEquals('Cobra Kai', $result->name);
    }

    private function makeShowDTO(): ShowsRequestDTO
    {
        return new ShowsRequestDTO(
            id:             30960,
            name:           'Cobra Kai',
            type:           'Scripted',
            language:       'English',
            status:         'Ended',
            runtime:        null,
            averageRuntime: 35,
            officialSite:   'https://netflix.com',
            rating:         new RatingDTO(average: 7.1),
            summary:        'A karate story.',
            episodes: [
                new EpisodeRequestDTO(
                    id:       1430546,
                    name:     'Ace Degenerate',
                    season:   1,
                    number:   1,
                    type:     'regular',
                    airdate:  '2018-05-02',
                    airtime:  null,
                    airstamp: '2018-05-02T12:00:00+00:00',
                    runtime:  29,
                    rating:   new RatingDTO(average: 7.7),
                    summary:  'Episode summary.',
                ),
            ]
        );
    }

}