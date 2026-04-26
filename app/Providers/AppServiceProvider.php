<?php

namespace App\Providers;

use App\Integration\Client\AbstractRequest;
use App\Integration\Client\RequestService;
use App\Repositories\Contracts\EpisodeRepository;
use App\Repositories\Contracts\EpisodeRepositoryInterface;
use App\Repositories\Contracts\ShowRepositoryInterface;
use App\Repositories\ShowRepository;
use App\Services\ShowService;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {

        $this->app->singleton(ClientInterface::class, function () {
            return new Client([
                'connect_timeout' => 3,
                'timeout'         => 5,
                'headers'         => [
                    'Accept'     => 'application/json',
                    'User-Agent' => 'Laravel/TVMazeClient',
                ],
            ]);
        });

        $this->app->singleton(AbstractRequest::class, function ($app) {
            return new AbstractRequest(
                $app->make(ClientInterface::class)
            );
        });

        $this->app->singleton(RequestService::class, function ($app) {
            return new RequestService(
                $app->make(AbstractRequest::class)
            );
        });

        $this->app->bind(
            ShowRepositoryInterface::class,
            ShowRepository::class
        );

        $this->app->bind(
            EpisodeRepositoryInterface::class,
            EpisodeRepository::class
        );

        $this->app->singleton(ShowService::class, function ($app) {
            return new ShowService(
                $app->make(ShowRepositoryInterface::class),
                $app->make(EpisodeRepositoryInterface::class),
                $app->make(RequestService::class)
            );
        });
    }

    public function boot(): void
    {
        //
    }
}
