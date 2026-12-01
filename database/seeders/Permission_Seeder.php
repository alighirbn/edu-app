<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class Permission_Seeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // add Permissions
        $permissions = [

            // ************************ Dashboard ************************
            'dashboard-info',
            'dashboard-hr',
            'dashboard-ges',
            'dashboard-financial',
            'dashboard-Planning',
            'dashboard-users',
            'dashboard-roles',
            'tables-edit',

            // ************************ Employees ************************
            'employee-list',
            'employee-show',
            'employee-create',
            'employee-update',
            'employee-delete',

            // ************************ Buildings ************************
            'building-list',
            'building-show',
            'building-create',
            'building-update',
            'building-delete',

            // ************************ Facilities ************************
            'facility-list',
            'facility-show',
            'facility-create',
            'facility-update',
            'facility-delete',


            // ************************ Financial ************************
            'financial_accountant-list',
            'financial_accountant-show',
            'financial_accountant-create',
            'financial_accountant-update',
            'financial_accountant-delete',

            'payroll-list',
            'payroll-employees_list',
            'payroll-show',
            'payroll-create',
            'payroll-update',
            'payroll-delete',

            'payroll_date-list',
            'payroll_date-show',
            'payroll_date-create',
            'payroll_date-update',
            'payroll_date-delete',

            'financial_default-list',
            'financial_default-update',


            // ************************ HR - Dashboard ************************
            'hr-dashboard',


            // ************************ HR - Job Categories ************************
            'hr-job-categories-index',
            'hr-job-categories-create',
            'hr-job-categories-store',
            'hr-job-categories-show',
            'hr-job-categories-edit',
            'hr-job-categories-update',
            'hr-job-categories-destroy',
            'hr-job-categories-add-titles',
            'hr-job-categories-statistics',
            'hr-job-categories-validate',


            // ************************ HR - Job Title Rules ************************
            'hr-job-title-rules-index',
            'hr-job-title-rules-create',
            'hr-job-title-rules-store',
            'hr-job-title-rules-show',
            'hr-job-title-rules-edit',
            'hr-job-title-rules-update',
            'hr-job-title-rules-destroy',
            'hr-job-title-rules-promotion-path',
            'hr-job-title-rules-statistics',
            'hr-job-title-rules-next-job-title',


            // ************************ HR - Leaves ************************
            'hr-leaves-index',
            'hr-leaves-create',
            'hr-leaves-store',
            'hr-leaves-pending-release',
            'hr-leaves-released-not-returned',
            'hr-leaves-types-index',
            'hr-leaves-types-create',
            'hr-leaves-types-store',
            'hr-leaves-types-edit',
            'hr-leaves-types-update',
            'hr-leaves-employee',
            'hr-leaves-employee-report',
            'hr-leaves-show',
            'hr-leaves-release-form',
            'hr-leaves-release',
            'hr-leaves-end-form',
            'hr-leaves-end',
            'hr-leaves-cancel',
            'hr-leaves-destroy',


            // ************************ HR - Absences ************************
            'hr-absences-index',
            'hr-absences-create',
            'hr-absences-store',
            'hr-absences-employee',
            'hr-absences-employee-report',
            'hr-absences-show',
            'hr-absences-complete-form',
            'hr-absences-complete',
            'hr-absences-cancel-form',
            'hr-absences-cancel',
            'hr-absences-destroy',


            // ************************ HR - Employee Search (Quick Search API) ************************
            'hr-employees-search',
            'hr-employees-get',


            // ************************ HR - Monitor/Recalculation ************************
            'hr-monitor-recalculation',
            'hr-monitor-live-stats',
            'hr-monitor-retry-all-failed',
            'hr-monitor-retry-failed',
            'hr-monitor-delete-all-failed',
            'hr-monitor-delete-failed',
            'hr-monitor-cancel-pending',
            'hr-monitor-show-job',
            'hr-monitor-cleanup',
            'hr-monitor-export-stats',
            'hr-monitor-manual-recalculation',
            'hr-monitor-execute-manual-recalculation',


            // ************************ HR - Appreciation Letters ************************
            'hr-appreciation-list',
            'hr-appreciation-create-individual',
            'hr-appreciation-create-collective',
            'hr-appreciation-show',
            'hr-appreciation-issue',
            'hr-appreciation-delete',
            'hr-appreciation-employee-letters',


            // ************************ HR - Penalties ************************
            'hr-penalties-list',
            'hr-penalties-create',
            'hr-penalties-store',
            'hr-penalties-show',
            'hr-penalties-cancel',
            'hr-penalties-cancel-by-appreciation',
            'hr-penalties-delete',
            'hr-penalties-employee',
            'hr-penalties-type-info',


            // ************************ HR - Promotions & Allowances ************************

            'hr-promotions-dashboard',
            'hr-promotions-employee-eligibility',
            'hr-promotions-allowance-form',
            'hr-promotions-allowance-execute',
            'hr-promotions-promotion-form',
            'hr-promotions-promotion-execute',
            'hr-promotions-recalculate-form',
            'hr-promotions-recalculate-execute',
            'hr-promotions-recalculate-all-form',
            'hr-promotions-recalculate-all',
            'hr-promotions-process-eligible-form',
            'hr-promotions-process-eligible',
            'hr-promotions-eligible-allowance',
            'hr-promotions-eligible-promotion',
            'hr-promotions-allowance-history',
            'hr-promotions-promotion-history',


            // ************************ HR - Administrative Orders (NEW + COMPLETE) ************************

            'hr-administrative-orders-index',
            'hr-administrative-orders-show',

            'hr-administrative-orders-allowances-create',
            'hr-administrative-orders-allowances-store',

            'hr-administrative-orders-promotions-create',
            'hr-administrative-orders-promotions-store',

            'hr-administrative-orders-send-pending',
            'hr-administrative-orders-issue',
            'hr-administrative-orders-execute',
            'hr-administrative-orders-delete',
            'hr-administrative-orders-print',

            'hr-administrative-orders-search-allowances',
            'hr-administrative-orders-search-promotions',

            'hr-administrative-orders-api-eligible-allowances',
            'hr-administrative-orders-api-eligible-promotions',


            // ************************ HR - Employee Search & Full Details ************************
            'hr-employee-details-index',
            'hr-employee-details-search',
            'hr-employee-details-show',
            'hr-employee-details-print',
            'hr-employee-details-export',


            // ************************ HR - Academic Placement ************************
            'hr-academic-placement-index',
            'hr-academic-placement-create',
            'hr-academic-placement-store',
            'hr-academic-placement-show',
            'hr-academic-placement-destroy',
            'hr-academic-placement-print',
            'hr-academic-placement-eligible',
            'hr-academic-placement-send-protocol',
            'hr-academic-placement-create-protocol',
            'hr-academic-placement-send-decision',
            'hr-academic-placement-issue-decision',
            'hr-academic-placement-send-order',
            'hr-academic-placement-issue-order',
            'hr-academic-placement-execute',


            // ************************ HR - Acceleration Management ************************
            'hr-acceleration-index',
            'hr-acceleration-mark-training',
            'hr-acceleration-execute',
            'hr-acceleration-employee-details',
            'hr-acceleration-update-statuses',


            // ************************ HR - Training Courses ************************
            'hr-training-courses-index',
            'hr-training-courses-create',
            'hr-training-courses-store',
            'hr-training-courses-show',
            'hr-training-courses-edit',
            'hr-training-courses-update',
            'hr-training-courses-destroy',
            'hr-training-courses-update-status',


            // ************************ HR - Employee Data Correction ************************
            'hr-employee-data-correction-index',
            'hr-employee-data-correction-update',
            'hr-employee-data-correction-history',
            'hr-employee-data-correction-export',

            // ************************ HR - Administrative Order Stages / Import / Career Timeline ************************
            // (أُضيفت 2026-11-17، وعلى القواعد الموجودة تنضاف بالـ migration: 2026_11_17_000001_add_missing_hr_route_permissions)
            'hr-administrative-orders-send-protocol',
            'hr-administrative-orders-create-protocol',
            'hr-administrative-orders-send-decision',
            'hr-administrative-orders-issue-decision',
            'hr-administrative-orders-send-order',
            'hr-administrative-orders-issue-order',
            'hr-employee-import-index',
            'hr-employee-import-upload',
            'hr-employee-import-delete',
            'hr-career-timeline-index',
            'hr-career-timeline-show',
            // hr-career-timeline-correct/recalculate انشالت: المسار عرض فقط (2026_11_21_000003)
            'hr-appreciation-apply-late', // migration: 2026_11_17_000002_add_late_appreciation_letter_permission
            'hr-correction-orders-index', // migration: 2026_11_21_000002_add_correction_order_permissions
            'hr-correction-orders-show',
            'hr-correction-orders-create',
            'hr-settings-edit', // migration: 2026_11_26_000004_add_hr_settings_permissions
            'hr-settings-update',


            // ************************ التعليم العام والملاك (ges، مستقل عن الـ HR) ************************
            'ges-facility',
            'ges-employees-search',
            'ges-movements-index',
            'ges-movements-create',
            'ges-movements-store',
            'ges-movements-show',
            'ges-movements-release',
            'ges-movements-commence',
            'ges-movements-end',
            'ges-movements-cancel',
            'ges-positions-index',
            'ges-positions-create',
            'ges-positions-store',
            'ges-positions-commence',
            'ges-positions-end',
            'ges-positions-cancel',
            'ges-facility-correction',
            'ges-facility-correction-store',

            // ************************ Users ************************
            'user-list',
            'user-show',
            'user-create',
            'user-update',
            'user-delete',

            // ************************ Roles ************************
            'role-list',
            'role-show',
            'role-create',
            'role-update',
            'role-delete',
        ];


        foreach ($permissions as $permission) {
            // findOrCreate: بعض الصلاحيات تنشأ بالـ migrations قبل الـ seeder
            Permission::findOrCreate($permission);
        }

        $user = User::create([
            'name' => 'admin',
            'email' => 'admin@admin.com',
            'password' => bcrypt('12345678'),
            'department_id' => 1,
            'url_address' => $this->get_random_string(60),
            'Status' => 'active',
        ]);

        $role = Role::create(['name' => 'admin']);

        $per = Permission::pluck('id', 'id')->all();

        $role->syncPermissions($per);

        $user->assignRole([$role]);

        $role = Role::create(['name' => 'accountant']);
        $role->syncPermissions($per);
        $user = User::create([
            'name' => 'العباس',
            'email' => 'samir@gmail.com',
            'password' => bcrypt('12345678'),
            'department_id' => 1,
            'url_address' => $this->get_random_string(60),
            'Status' => 'active',
        ]);
        $user->assignRole([$role]);
    }

    public function get_random_string($length)
    {
        $array = array(0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 'a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k', 'l', 'm', 'n', 'o', 'p', 'q', 'r', 's', 't', 'u', 'v', 'w', 'x', 'y', 'z', 'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z');
        $text = "";
        $length = rand(22, $length);

        for ($i = 0; $i < $length; $i++) {
            $random = rand(0, 61);
            $text .= $array[$random];
        }
        return $text;
    }
}
