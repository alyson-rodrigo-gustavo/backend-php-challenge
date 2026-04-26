<?php

namespace App\Repositories\Contracts;

use App\Models\Show;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ShowRepositoryInterface
{

    public function lists(?string $name  = null, string  $sort  = 'created_at', string  $order = 'desc', int $size  = 15): LengthAwarePaginator;
    public function getShowById(string $id) : ?Show;
    public function create(array $data) : ?Show;
    public function update(string $id, array $data) : ?Show;
    public function delete(string $id): void;
    public function findByIntegrationId(string $integrationId) : ?Show;

}