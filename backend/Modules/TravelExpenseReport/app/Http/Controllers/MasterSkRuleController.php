<?php

declare(strict_types=1);

namespace Modules\TravelExpenseReport\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\TravelExpenseReport\Http\Requests\StoreMasterSkRuleRequest;
use Modules\TravelExpenseReport\Http\Requests\UpdateMasterSkRuleRequest;
use Modules\TravelExpenseReport\Http\Resources\MasterSkRuleResource;
use Modules\TravelExpenseReport\Services\MasterSkRuleService;

class MasterSkRuleController extends Controller
{
    public function __construct(
        private MasterSkRuleService $masterSkRuleService
    ) {
    }

    public function index(): JsonResponse
    {
        return ApiResponse::success(
            MasterSkRuleResource::collection($this->masterSkRuleService->getAll())
        );
    }

    public function show(int $id): JsonResponse
    {
        return ApiResponse::success(
            new MasterSkRuleResource($this->masterSkRuleService->findById($id))
        );
    }

    public function store(StoreMasterSkRuleRequest $request): JsonResponse
    {
        $rule = $this->masterSkRuleService->create($request->validated());

        return ApiResponse::success(
            new MasterSkRuleResource($rule),
            'Master SK rule created successfully.',
            201
        );
    }

    public function update(UpdateMasterSkRuleRequest $request, int $id): JsonResponse
    {
        $rule = $this->masterSkRuleService->update($id, $request->validated());

        return ApiResponse::success(
            new MasterSkRuleResource($rule),
            'Master SK rule updated successfully.'
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $this->masterSkRuleService->findById($id);
        $this->masterSkRuleService->delete($id);

        return ApiResponse::success(null, 'Master SK rule deleted successfully.');
    }
}
