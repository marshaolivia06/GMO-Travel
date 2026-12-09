<?php

namespace Modules\AuthorityMatrix\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\AuthorityMatrix\Models\AuthorityMatrix;
use Modules\MasterManagement\Models\Department;
use Modules\MasterManagement\Models\Section;
use Spatie\Permission\Models\Role;

/**
 * Alur approval TER berbasis Travel Order (business trip) - dibagi per wilayah.
 *
 *  - Sect Head  : Domestic      = GMO -> Dept Head -> OC -> Finance
 *               : Singapore     = GMO -> Dept Head -> OC -> Div Head -> Finance
 *               : Overseas      = GMO -> Dept Head -> OC -> Div Head -> Presdir -> Finance
 *  - Dept Head  : Domestic      = GMO -> OC -> Div Head -> Finance
 *               : Singapore     = GMO -> OC -> Div Head -> Finance
 *               : Overseas      = GMO -> OC -> Div Head -> Presdir -> Finance
 *  - Div Head   : semua wilayah = GMO -> OC -> Presdir -> Finance (matrix generik)
 *  - Presdir    : semua wilayah = GMO -> OC -> Finance (matrix generik)
 *
 * Finance = 4 langkah (sama seperti matrix TER lama/annual ticket):
 *  Supervisor (Finance & Accounting, Account Payable) check
 *  -> Sect Head (Section Account Payable) approve
 *  -> Supervisor (Finance & Accounting, Finance & Treasury) check
 *  -> Sect Head (Section Finance & Treasury) approve
 *
 * Matrix generik TER lama (requester Sect Head & Dept Head tanpa region) TIDAK diubah -
 * tetap dipakai sebagai fallback TER Annual Ticket.
 */
class TerTravelOrderApprovalMatrixSeeder extends Seeder
{
    public function run(): void
    {
        $roleId = fn (string $name) => Role::where('name', $name)->value('id');
        $departmentId = fn (string $name) => Department::where('name', $name)->value('id');
        $sectionId = fn (string $name) => Section::where('name', $name)->value('id');

        $gmo = ['role_id' => $roleId('Admin-GMO'), 'label' => 'Admin.GMO', 'action_type' => 'check'];
        $deptHead = ['role_id' => $roleId('Dept Head'), 'label' => 'Dept.Head', 'action_type' => 'approve'];
        $divHead = ['role_id' => $roleId('Div Head'), 'label' => 'Div.Head', 'action_type' => 'approve'];
        $presdir = ['role_id' => $roleId('President Director'), 'label' => 'President.Director', 'action_type' => 'approve'];
        $oc = [
            'role_id' => $roleId('Supervisor'),
            'label' => 'Supervisor',
            'action_type' => 'check',
            'is_specific_department' => true,
            'department_id' => $departmentId('Operation Control'),
        ];
        $finance = [
            ['role_id' => $roleId('Supervisor'), 'label' => 'Supervisor', 'action_type' => 'check', 'is_specific_department' => true, 'department_id' => $departmentId('Finance & Accounting'), 'area' => 'Account Payable'],
            ['role_id' => $roleId('Sect Head'), 'label' => 'Sect.Head', 'action_type' => 'approve', 'is_specific_section' => true, 'section_id' => $sectionId('Account Payable')],
            ['role_id' => $roleId('Supervisor'), 'label' => 'Supervisor', 'action_type' => 'check', 'is_specific_department' => true, 'department_id' => $departmentId('Finance & Accounting'), 'area' => 'Finance & Treasury'],
            ['role_id' => $roleId('Sect Head'), 'label' => 'Sect.Head', 'action_type' => 'approve', 'is_specific_section' => true, 'section_id' => $sectionId('Finance & Treasury')],
        ];

        $matrices = [
            ['requester' => 'Sect Head', 'travel_region' => 'Domestic', 'steps' => [$gmo, $deptHead, $oc, ...$finance]],
            ['requester' => 'Sect Head', 'travel_region' => 'Singapore', 'steps' => [$gmo, $deptHead, $oc, $divHead, ...$finance]],
            ['requester' => 'Sect Head', 'travel_region' => 'Overseas', 'steps' => [$gmo, $deptHead, $oc, $divHead, $presdir, ...$finance]],
            ['requester' => 'Dept Head', 'travel_region' => 'Domestic', 'steps' => [$gmo, $oc, $divHead, ...$finance]],
            ['requester' => 'Dept Head', 'travel_region' => 'Singapore', 'steps' => [$gmo, $oc, $divHead, ...$finance]],
            ['requester' => 'Dept Head', 'travel_region' => 'Overseas', 'steps' => [$gmo, $oc, $divHead, $presdir, ...$finance]],
            ['requester' => 'Div Head', 'travel_region' => null, 'steps' => [$gmo, $oc, $presdir, ...$finance]],
            ['requester' => 'President Director', 'travel_region' => null, 'steps' => [$gmo, $oc, ...$finance]],
        ];

        foreach ($matrices as $definition) {
            $matrix = AuthorityMatrix::updateOrCreate([
                'document_type' => 'Travel Expense Report',
                'requester_role_id' => $roleId($definition['requester']),
                'travel_region' => $definition['travel_region'],
            ], ['status' => 1]);

            // Steps selalu di-replace agar seeder bisa dijalankan ulang dengan hasil konsisten
            $matrix->steps()->delete();

            foreach (array_values($definition['steps']) as $index => $step) {
                $matrix->steps()->create(['step' => $index + 1, 'role_level' => $index + 1] + $step);
            }
        }
    }
}
