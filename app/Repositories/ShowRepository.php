<?php

namespace App\Repositories;

use App\Models\Show;
use App\Repositories\Contracts\ShowRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ShowRepository implements ShowRepositoryInterface
{

    public function __construct(private Show $model) {}

    /**
     * @return Collection
     */
    public function lists(?string $name  = null, string  $sort  = 'created_at', string  $order = 'desc', int $size  = 15): LengthAwarePaginator
    {
        return $this->model
            ->when($name, fn($q) => $q->where('name', 'like', "%{$name}%"))
            ->orderBy($this->sanitizeSort($sort), $order)
            ->paginate($size);
    }

    /**
     * @param string $id
     * @return Show|null
     */
    public function getShowById(string $id) : Show|null
    {
        return $this->model->find($id);
    }

    /**
     * @param array $data
     * @return Show
     */
    public function create(array $data) : Show
    {
        return $this->model->create($data);
    }

    /**
     * @param string $id
     * @param array $data
     * @return Show
     */
    public function update(string $id, array $data) : Show
    {
        $show = $this->model->findOrFail($id);

        $show->update($data);

        return $show->fresh();
    }

    /**
     * @param string $id
     * @return void
     */
    public function delete(string $id) : void
    {
        $show = $this->model->findOrFail($id);

        $show->delete();
    }

    /**
     * @param string $id
     * @return mixed
     */
    public function findByIntegrationId(string $integrationId) : ?Show
    {
        return $this->model
            ->where('id_integration', $integrationId)
            ->first(); // ← null se não existir, sem lançar exception
    }

    private function sanitizeSort(string $sort): string
    {
        $allowed = ['name', 'rating', 'created_at'];

        return in_array($sort, $allowed) ? $sort : 'created_at';
    }
}