<?php

namespace App\Services\Ges;

use App\Models\Basic\Employee\Employee;
use App\Models\Ges\EmployeeMovement;
use App\Models\Ges\EmployeePositionAssignment;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * التعليم العام والملاك.
 *
 * أوامر النقل/التكليف/التنسيب: الأمر ما يغيّر شي على الموظف لحد المباشرة.
 *   - النقل: المباشرة تغيّر الملاك (employees.facility_id).
 *   - التكليف/التنسيب: المباشرة تكتب facility_id_assignment / facility_id_placement،
 *     والانتهاء يفرّغها (رجوع للملاك). مباشرة تكليف جديد تنهي التكليف السابق من نفس النوع.
 *
 * تكليف الإدارة/المعاون: مدير نافذ واحد بكل مؤسسة؛ مباشرة مدير جديد تنهي القديم.
 *
 * الأخطاء المنطقية = DomainException برسالة عربية تنعرض للمستخدم.
 */
class StaffingService
{
    // ======================= النقل / التكليف / التنسيب =======================

    public function createMovement(array $data, ?int $userId = null): EmployeeMovement
    {
        return DB::transaction(function () use ($data, $userId) {
            $employee = Employee::lockForUpdate()->findOrFail($data['employee_id']);

            if (EmployeeMovement::where('employee_id', $employee->id)->open()->exists()) {
                throw new DomainException('للموظف أمر نقل/تكليف/تنسيب غير مكتمل. أكمل مباشرته أو ألغه أولاً.');
            }

            $from = $data['type'] === 'transfer' ? $employee->facility_id : $employee->work_facility_id;

            if ((int) $data['to_facility_id'] === (int) $from) {
                throw new DomainException('الجهة المنقول/المكلف إليها هي نفس جهة الموظف الحالية.');
            }

            return EmployeeMovement::create([
                'employee_id'       => $employee->id,
                'type'              => $data['type'],
                'from_facility_id'  => $from,
                'to_facility_id'    => $data['to_facility_id'],
                'order_number'      => $data['order_number'],
                'order_date'        => $data['order_date'],
                'expected_end_date' => $data['type'] === 'transfer' ? null : ($data['expected_end_date'] ?? null),
                'notes'             => $data['notes'] ?? null,
                'status'            => 'issued',
                'created_by'        => $userId,
            ]);
        });
    }

    /** الانفكاك من الجهة الحالية */
    public function release(EmployeeMovement $movement, string $date, ?string $orderNumber, ?int $userId = null): EmployeeMovement
    {
        if (!$movement->canRelease()) {
            throw new DomainException('لا يمكن تسجيل الانفكاك لهذا الأمر بحالته الحالية.');
        }
        $this->assertNotBefore($date, $movement->order_date, 'تاريخ الانفكاك لا يسبق تاريخ الأمر.');

        $movement->update([
            'status'               => 'released',
            'release_date'         => $date,
            'release_order_number' => $orderNumber,
            'updated_by'           => $userId,
        ]);

        return $movement;
    }

    /** المباشرة بالجهة الجديدة: هنا يتغيّر الموظف */
    public function commence(EmployeeMovement $movement, string $date, ?string $orderNumber, ?int $userId = null): EmployeeMovement
    {
        if (!$movement->canCommence()) {
            throw new DomainException('المباشرة تكون بعد تسجيل الانفكاك.');
        }
        $this->assertNotBefore($date, $movement->release_date, 'تاريخ المباشرة لا يسبق تاريخ الانفكاك.');

        return DB::transaction(function () use ($movement, $date, $orderNumber, $userId) {
            $employee = Employee::lockForUpdate()->findOrFail($movement->employee_id);
            $field = EmployeeMovement::EMPLOYEE_FIELD[$movement->type];

            if ($movement->isTemporary()) {
                // التكليف/التنسيب السابق من نفس النوع ينتهي بتاريخ هذي المباشرة
                EmployeeMovement::where('employee_id', $employee->id)
                    ->where('type', $movement->type)
                    ->commenced()
                    ->whereKeyNot($movement->id)
                    ->update([
                        'status'           => 'ended',
                        'end_date'         => $date,
                        'end_order_number' => $orderNumber,
                        'updated_by'       => $userId,
                        'updated_at'       => now(),
                    ]);
            }

            $employee->update([$field => $movement->to_facility_id]);

            $movement->update([
                'status'                    => 'commenced',
                'commencement_date'         => $date,
                'commencement_order_number' => $orderNumber,
                'updated_by'                => $userId,
            ]);

            return $movement;
        });
    }

    /** انتهاء التكليف/التنسيب = انفكاك منه ورجوع للملاك */
    public function endMovement(EmployeeMovement $movement, string $date, ?string $orderNumber, ?int $userId = null): EmployeeMovement
    {
        if (!$movement->canEnd()) {
            throw new DomainException('الإنهاء للتكليف أو التنسيب المباشر فقط.');
        }
        $this->assertNotBefore($date, $movement->commencement_date, 'تاريخ الانتهاء لا يسبق تاريخ المباشرة.');

        return DB::transaction(function () use ($movement, $date, $orderNumber, $userId) {
            $employee = Employee::lockForUpdate()->findOrFail($movement->employee_id);
            $field = EmployeeMovement::EMPLOYEE_FIELD[$movement->type];

            // ما نمسح الحقل إذا صار عليه تكليف أحدث
            if ((int) $employee->{$field} === (int) $movement->to_facility_id) {
                $employee->update([$field => null]);
            }

            $movement->update([
                'status'           => 'ended',
                'end_date'         => $date,
                'end_order_number' => $orderNumber,
                'updated_by'       => $userId,
            ]);

            return $movement;
        });
    }

    public function cancelMovement(EmployeeMovement $movement, string $reason, ?int $userId = null): EmployeeMovement
    {
        if (!$movement->canCancel()) {
            throw new DomainException('لا يمكن إلغاء أمر بعد المباشرة.');
        }

        $movement->update([
            'status'              => 'cancelled',
            'cancellation_reason' => $reason,
            'updated_by'          => $userId,
        ]);

        return $movement;
    }

    // ======================= تكليف الإدارة / المعاون =======================

    public function createPosition(array $data, ?int $userId = null): EmployeePositionAssignment
    {
        return DB::transaction(function () use ($data, $userId) {
            $employeeId = (int) $data['employee_id'];

            if (EmployeePositionAssignment::where('employee_id', $employeeId)->current()->exists()) {
                throw new DomainException('الموظف مكلف حالياً بإدارة أو معاونية. أنهِ تكليفه الحالي أولاً.');
            }

            if ($data['position'] === 'manager'
                && EmployeePositionAssignment::where('facility_id', $data['facility_id'])
                    ->where('position', 'manager')->where('status', 'issued')->exists()) {
                throw new DomainException('يوجد أمر تكليف مدير لهذه الجهة بانتظار المباشرة.');
            }

            return EmployeePositionAssignment::create([
                'employee_id'     => $employeeId,
                'facility_id'     => $data['facility_id'],
                'position'        => $data['position'],
                'assistant_title' => $data['position'] === 'assistant' ? ($data['assistant_title'] ?? null) : null,
                'order_number'    => $data['order_number'],
                'order_date'      => $data['order_date'],
                'notes'           => $data['notes'] ?? null,
                'status'          => 'issued',
                'created_by'      => $userId,
            ]);
        });
    }

    public function commencePosition(EmployeePositionAssignment $position, string $date, ?int $userId = null): EmployeePositionAssignment
    {
        if ($position->status !== 'issued') {
            throw new DomainException('المباشرة للأوامر الصادرة فقط.');
        }
        $this->assertNotBefore($date, $position->order_date, 'تاريخ المباشرة لا يسبق تاريخ الأمر.');

        return DB::transaction(function () use ($position, $date, $userId) {
            if ($position->position === 'manager') {
                EmployeePositionAssignment::where('facility_id', $position->facility_id)
                    ->where('position', 'manager')
                    ->active()
                    ->whereKeyNot($position->id)
                    ->update([
                        'status'           => 'ended',
                        'end_date'         => $date,
                        'end_order_number' => $position->order_number,
                        'end_reason'       => 'تكليف مدير جديد',
                        'updated_by'       => $userId,
                        'updated_at'       => now(),
                    ]);
            }

            $position->update([
                'status'            => 'active',
                'commencement_date' => $date,
                'updated_by'        => $userId,
            ]);

            return $position;
        });
    }

    public function endPosition(EmployeePositionAssignment $position, string $date, ?string $orderNumber, ?string $reason, ?int $userId = null): EmployeePositionAssignment
    {
        if ($position->status !== 'active') {
            throw new DomainException('الإنهاء للتكليف النافذ فقط.');
        }
        $this->assertNotBefore($date, $position->commencement_date, 'تاريخ الانتهاء لا يسبق تاريخ المباشرة.');

        $position->update([
            'status'           => 'ended',
            'end_date'         => $date,
            'end_order_number' => $orderNumber,
            'end_reason'       => $reason,
            'updated_by'       => $userId,
        ]);

        return $position;
    }

    public function cancelPosition(EmployeePositionAssignment $position, string $reason, ?int $userId = null): EmployeePositionAssignment
    {
        if ($position->status !== 'issued') {
            throw new DomainException('الإلغاء قبل المباشرة فقط.');
        }

        $position->update([
            'status'     => 'cancelled',
            'end_reason' => $reason,
            'updated_by' => $userId,
        ]);

        return $position;
    }

    // ======================= ملاك جهة =======================

    /** كل من يخص الجهة: ملاكها، المكلفين والمنسبين إليها، ملاكها العاملين خارجها، إدارتها */
    public function facilityStaff(int $facilityId): array
    {
        $with = ['get_job_title', 'get_job_grade', 'facility', 'assignmentFacility', 'placementFacility'];

        $own = Employee::with($with)->where('facility_id', $facilityId)->orderBy('full_name')->get();

        return [
            'own_working'   => $own->filter(fn ($e) => (int) $e->work_facility_id === $facilityId)->values(),
            'own_outside'   => $own->filter(fn ($e) => (int) $e->work_facility_id !== $facilityId)->values(),
            'assigned_in'   => Employee::with($with)->where('facility_id_assignment', $facilityId)
                ->where('facility_id', '!=', $facilityId)->orderBy('full_name')->get(),
            'placed_in'     => Employee::with($with)->where('facility_id_placement', $facilityId)
                ->whereNull('facility_id_assignment')
                ->where('facility_id', '!=', $facilityId)->orderBy('full_name')->get(),
            'positions'     => EmployeePositionAssignment::with('employee')->where('facility_id', $facilityId)
                ->active()->orderBy('position', 'desc')->get(),
            'incoming'      => EmployeeMovement::with(['employee', 'fromFacility'])->where('to_facility_id', $facilityId)
                ->open()->latest('order_date')->get(),
        ];
    }

    // ======================= تصحيح الملاك (تصحيح بيانات، مو نقل) =======================

    /** الموظفون اللي ملاكهم مقفول على التصحيح: عندهم أمر نقل/تكليف/تنسيب غير ملغى */
    public function correctionLockedIds(array $employeeIds): array
    {
        return EmployeeMovement::whereIn('employee_id', $employeeIds)
            ->where('status', '!=', 'cancelled')
            ->distinct()->pluck('employee_id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * يصحّح الملاك (facility_id) مباشرة بدون أمر نقل، لتصحيح أخطاء الإدخال.
     * $changes = [employee_id => facility_id]. يرفض الكل إذا أحدهم عنده أمر غير ملغى.
     * يرجع عدد اللي تغيّروا فعلاً.
     */
    public function correctFacilities(array $changes, ?int $userId = null): int
    {
        $changes = collect($changes)->mapWithKeys(fn ($f, $e) => [(int) $e => (int) $f])->filter()->all();
        if (!$changes) {
            throw new DomainException('ما اكو تغييرات للحفظ.');
        }

        return DB::transaction(function () use ($changes, $userId) {
            $locked = $this->correctionLockedIds(array_keys($changes));
            if ($locked) {
                $names = Employee::whereIn('id', $locked)->pluck('full_name')->implode('، ');
                throw new DomainException('ما ينصحّح ملاكهم لأن عندهم أوامر نقل/تكليف/تنسيب (غيّره بأمر نقل): ' . $names);
            }

            $updated = 0;
            foreach ($changes as $employeeId => $facilityId) {
                $updated += Employee::whereKey($employeeId)->where('facility_id', '!=', $facilityId)
                    ->update(['facility_id' => $facilityId, 'user_id_update' => $userId]);
            }

            return $updated;
        });
    }

    private function assertNotBefore(string $date, $reference, string $message): void
    {
        if ($reference && Carbon::parse($date)->lt(Carbon::parse($reference)->startOfDay())) {
            throw new DomainException($message);
        }
    }
}
