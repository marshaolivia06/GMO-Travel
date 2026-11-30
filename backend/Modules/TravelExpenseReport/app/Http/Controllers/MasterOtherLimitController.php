<?php

declare(strict_types=1);

namespace Modules\TravelExpenseReport\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request as HttpRequest;
use Modules\TravelExpenseReport\Http\Requests\StoreMasterOtherLimitRequest;
use Modules\TravelExpenseReport\Http\Requests\UpdateMasterOtherLimitRequest;
use Modules\TravelExpenseReport\Http\Resources\MasterOtherLimitResource;
use Modules\TravelExpenseReport\Services\MasterOtherLimitService;

class MasterOtherLimitController extends Controller
{
    public function __construct(
        private MasterOtherLimitService $masterOtherLimitService
    ) {
    }

    public function index(HttpRequest $request): JsonResponse
    {
        $itemCode = $request->filled('item_code') ? $request->string('item_code')->toString() : null;

        return ApiResponse::success(
            MasterOtherLimitResource::collection($this->masterOtherLimitService->getAll($itemCode))
        );
    }

    public function show(int $id): JsonResponse
    {
        return ApiResponse::success(
            new MasterOtherLimitResource($this->masterOtherLimitService->findById($id))
        );
    }

    public function store(StoreMasterOtherLimitRequest $request): JsonResponse
    {
        $limit = $this->masterOtherLimitService->create($request->validated());

        return ApiResponse::success(
            new MasterOtherLimitResource($limit),
            'Master other limit created successfully.',
            201
        );
    }

    public function update(UpdateMasterOtherLimitRequest $request, int $id): JsonResponse
    {
        $limit = $this->masterOtherLimitService->update($id, $request->validated());

        return ApiResponse::success(
            new MasterOtherLimitResource($limit),
            'Master other limit updated successfully.'
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $this->masterOtherLimitService->findById($id);
        $this->masterOtherLimitService->delete($id);

        return ApiResponse::success(null, 'Master other limit deleted successfully.');
    }
}
