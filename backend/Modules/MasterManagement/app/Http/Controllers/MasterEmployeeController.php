<?php

declare(strict_types=1);

namespace Modules\MasterManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\MasterManagement\Models\MasterEmployee;
use Modules\MasterManagement\Repositories\MasterEmployeeRepositoryInterface;
use Modules\UserManagement\Models\User;

class MasterEmployeeController extends Controller
{
    public function __construct(
        private MasterEmployeeRepositoryInterface $masterEmployeeRepository,
    ) {}

    public function index(): JsonResponse
    {
        $rows = $this->masterEmployeeRepository->getEmployeesWithRoles();

        $data = $rows->map(fn (User $user) => [
            'id' => $user->employee?->id,
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->roles->pluck('name'),
            'grade' => $user->employee?->grade,
            'point_of_hire' => $user->employee?->point_of_hire,
            'hire_region' => $user->employee?->hire_region,
            'date_of_join' => $user->employee?->date_of_join,
            'office_location' => $user->employee?->office_location,
            'bank_name' => $user->employee?->bank_name,
            'bank_account_number' => $user->employee?->bank_account_number,
            'annual_ticket_eligible' => (bool) ($user->employee->annual_ticket_eligible ?? false),
        ]);

        return response()->json(['data' => $data]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request);

        $employee = $this->masterEmployeeRepository->create($validated);

        return response()->json(['message' => 'Employee created successfully.', 'data' => $employee], 201);
    }

    public function update(Request $request, MasterEmployee $master_employee): JsonResponse
    {
        $validated = $this->validatePayload($request, $master_employee);

        $employee = $this->masterEmployeeRepository->update($master_employee, $validated);

        return response()->json(['message' => 'Employee updated successfully.', 'data' => $employee]);
    }

    public function destroy(MasterEmployee $master_employee): JsonResponse
    {
        $this->masterEmployeeRepository->delete($master_employee);

        return response()->json(['message' => 'Employee deleted successfully.']);
    }

    /** @return array<string, mixed> */
    private function validatePayload(Request $request, ?MasterEmployee $existing = null): array
    {
        return $request->validate([
            'user_id' => [
                $existing ? 'prohibited' : 'required',
                'integer',
                Rule::exists('users', 'id')->where('status', 1),
                $existing
                    ? null
                    : Rule::unique('master_employees', 'user_id'),
            ],
            'grade' => ['nullable', 'integer', 'min:1', 'max:255'],
            // Point of Hire bebas diisi kota; hire_region null = Domestic, selain itu singapore / overseas
            'point_of_hire' => ['nullable', 'string', 'max:100'],
            'hire_region' => ['nullable', 'string', 'in:singapore,overseas'],
            // Date of join wajib ketika karyawan di-set entitled annual ticket - dasar perhitungan periode kuota
            'date_of_join' => ['nullable', 'date', 'before_or_equal:today', 'required_if:annual_ticket_eligible,true'],
            'office_location' => ['nullable', 'string', 'max:100'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'annual_ticket_eligible' => ['nullable', 'boolean'],
        ], [
            'date_of_join.required_if' => 'Date of join is required when the employee is entitled to the Annual Ticket.',
        ]);
    }
}
