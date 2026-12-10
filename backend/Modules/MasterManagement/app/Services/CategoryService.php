<?php

declare(strict_types=1);

namespace Modules\MasterManagement\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\MasterManagement\Models\Category;
use Modules\MasterManagement\Repositories\CategoryRepositoryInterface;

class CategoryService
{
    public function __construct(
        private CategoryRepositoryInterface $categoryRepository
    ) {}

    /** @return LengthAwarePaginator<int, Category> */
    public function paginate(int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        return $this->categoryRepository->paginate($perPage, $search);
    }

    public function findById(int $id): Category
    {
        return $this->categoryRepository->findById($id);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Category
    {
        return $this->categoryRepository->create($data);
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): Category
    {
        return $this->categoryRepository->update($id, $data);
    }

    public function delete(int $id): bool
    {
        return $this->categoryRepository->delete($id);
    }

    public function isUsedByDepartment(int $id): bool
    {
        return $this->categoryRepository->isUsedByDepartment($id);
    }
}
