<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\HR\EmployeeAccelerationImport;
use App\Services\EmployeeCalculation\AcademicPlacementOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * إدارة التسريعات المستوردة من الملاحظات (قرار 103)
 * يتم إنشاء أمر احتساب شهادة (Academic Placement Order) من البيانات المستوردة
 */
class AccelerationImportController extends Controller
{

    /**
     * عرض صفحة التسريعات المستوردة
     */
    public function index(Request $request)
    {
        $status = $request->get('status', 'all');

        $query = EmployeeAccelerationImport::with(['employee'])
            ->orderBy('created_at', 'desc');

        // فلترة حسب الحالة
        if ($status === 'pending') {
            $query->pending();
        } elseif ($status === 'processed') {
            $query->processed();
        } elseif ($status === 'ready') {
            $query->ready();
        }

        $imports = $query->paginate(50);

        // إحصائيات بسيطة
        $stats = [
            'total' => EmployeeAccelerationImport::count(),
            'pending' => EmployeeAccelerationImport::pending()->count(),
            'processed' => EmployeeAccelerationImport::processed()->count(),
            'ready' => EmployeeAccelerationImport::ready()->count(),
        ];

        // قائمة الشهادات الأكاديمية
        $academicAchievements = \App\Models\Basic\Employee\Academic_Achievement::orderBy('id')->get();

        return view('hr.acceleration-import.index', compact(
            'imports',
            'stats',
            'status',
            'academicAchievements'
        ));
    }

    /**
     * تعديل سجل التسريع
     */
    public function update(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'graduation_date' => 'nullable|date',
                'training_order_number' => 'nullable|string|max:50',
                'training_date' => 'nullable|date',
                'notes' => 'nullable|string',
                'old_salary' => 'nullable|numeric',
                'academic_achievement_id' => 'nullable|exists:academic_achievements,id',
                'current_job_grade_id' => 'nullable|exists:job_grade,id',
                'current_career_stage_id' => 'nullable|exists:career_stage,id',
                'target_job_grade_id' => 'nullable|exists:job_grade,id',
                'target_career_stage_id' => 'nullable|exists:career_stage,id',
            ]);

            $import = EmployeeAccelerationImport::findOrFail($id);

            if ($import->isProcessed()) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن تعديل سجل تم معالجته'
                ], 400);
            }

            $import->update($validated);

            // إعادة استخراج البيانات إذا تم تحديث الملاحظات أو الراتب
            $updateData = [];

            // استخراج extracted_job_title_id إذا لم يكن موجود
            if (!$import->extracted_job_title_id && $import->employee) {
                $updateData['extracted_job_title_id'] = $import->employee->job_title_id;
            }

            // استخراج الدرجة والمرحلة الحالية (من العنوان الوظيفي)
            if (!$import->current_job_grade_id && $import->employee?->jobTitle?->job_grade_id) {
                $updateData['current_job_grade_id'] = $import->employee->jobTitle->job_grade_id;
                $updateData['current_career_stage_id'] = 1; // دائماً المرحلة الأولى
            }

            // استخراج الدرجة والمرحلة المستهدفة (من بيانات الموظف الحالية)
            if (!$import->target_job_grade_id && $import->employee) {
                $updateData['target_job_grade_id'] = $import->employee->job_grade_id;
                $updateData['target_career_stage_id'] = $import->employee->career_stage_id;
            }

            // استخراج academic_achievement_id من الملاحظات إذا لم يتم تحديده مباشرة
            if (isset($validated['notes']) && !isset($validated['academic_achievement_id']) && !$import->academic_achievement_id) {
                $achievementId = $import->extractAcademicAchievementFromNotes();
                if ($achievementId) {
                    $updateData['academic_achievement_id'] = $achievementId;
                }
            }

            if (!empty($updateData)) {
                $import->update($updateData);
            }

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث السجل بنجاح'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * حذف سجل (قبل المعالجة فقط)
     */
    public function destroy($id)
    {
        try {
            $import = EmployeeAccelerationImport::findOrFail($id);

            if ($import->isProcessed()) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن حذف سجل تم معالجته'
                ], 400);
            }

            $import->delete();

            return response()->json([
                'success' => true,
                'message' => 'تم حذف السجل بنجاح'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * إنشاء أمر احتساب شهادة من السجلات المستوردة
     */
    public function createPlacementOrder(Request $request)
    {
        try {
            DB::beginTransaction();

            // الحصول على السجلات الجاهزة
            $imports = EmployeeAccelerationImport::with(['employee', 'extractedJobTitle'])
                ->pending()
                ->whereNotNull('graduation_date')
                ->get();

            if ($imports->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'لا توجد سجلات جاهزة لإنشاء أمر احتساب'
                ], 400);
            }

            // تحديث البيانات المفقودة
            foreach ($imports as $import) {
                $needsUpdate = false;
                $updateData = [];

                // استخراج extracted_job_title_id إذا لم يكن موجود
                if (!$import->extracted_job_title_id && $import->employee) {
                    $updateData['extracted_job_title_id'] = $import->employee->job_title_id;
                    $needsUpdate = true;
                }

                // استخراج الدرجة والمرحلة الحالية (من العنوان الوظيفي)
                if (!$import->current_job_grade_id && $import->employee?->jobTitle?->job_grade_id) {
                    $updateData['current_job_grade_id'] = $import->employee->jobTitle->job_grade_id;
                    $updateData['current_career_stage_id'] = 1; // دائماً المرحلة الأولى
                    $needsUpdate = true;
                }

                // استخراج الدرجة والمرحلة المستهدفة (من بيانات الموظف الحالية)
                if (!$import->target_job_grade_id && $import->employee) {
                    $updateData['target_job_grade_id'] = $import->employee->job_grade_id;
                    $updateData['target_career_stage_id'] = $import->employee->career_stage_id;
                    $needsUpdate = true;
                }

                // استخراج academic_achievement_id إذا لم يكن موجود
                if (!$import->academic_achievement_id) {
                    $academicAchievementId = $import->extractAcademicAchievementFromNotes();
                    if ($academicAchievementId) {
                        $updateData['academic_achievement_id'] = $academicAchievementId;
                        $needsUpdate = true;
                    }
                }

                if ($needsUpdate) {
                    $import->update($updateData);
                    $import->refresh();
                }
            }

            // التحقق من أن جميع السجلات جاهزة
            $notReady = $imports->filter(fn($import) => !$import->isReadyForPlacementOrder());
            if ($notReady->isNotEmpty()) {
                // تحليل البيانات المفقودة لكل سجل
                $missingDetails = $notReady->map(function ($import) {
                    $missing = [];
                    if (!$import->hasGraduationDate()) $missing[] = 'تاريخ التخرج';
                    if (!$import->academic_achievement_id) $missing[] = 'الشهادة';
                    if (!$import->extracted_job_title_id) $missing[] = 'العنوان الوظيفي';
                    if (!$import->current_job_grade_id) $missing[] = 'الدرجة الحالية';
                    if (!$import->current_career_stage_id) $missing[] = 'المرحلة الحالية';
                    if (!$import->target_job_grade_id) $missing[] = 'الدرجة المستهدفة';
                    if (!$import->target_career_stage_id) $missing[] = 'المرحلة المستهدفة';

                    return [
                        'employee' => $import->employee->full_name ?? 'غير معروف',
                        'employee_id' => $import->employee_id,
                        'missing' => $missing,
                    ];
                })->values();

                return response()->json([
                    'success' => false,
                    'message' => 'بعض السجلات غير مكتملة. يرجى تحديث البيانات التالية:',
                    'not_ready_count' => $notReady->count(),
                    'details' => $missingDetails,
                ], 400);
            }

            // إنشاء أمر الاحتساب
            $placementOrderService = new AcademicPlacementOrderService();

            // تحضير بيانات الموظفين
            $employeeData = $imports->map(function ($import) {
                $employee = $import->employee;
                $jobTitle = $import->extractedJobTitle;

                return [
                    'employee_id' => $employee->id,
                    'academic_achievement_id' => $import->academic_achievement_id,
                    'graduation_date' => $import->graduation_date->format('Y-m-d'),

                    // البيانات الحالية (من العنوان الوظيفي المستخرج)
                    'new_job_title_id' => $jobTitle->id,
                    'new_job_grade_id' => $jobTitle->job_grade_id,
                    'new_career_stage_id' => 1, // دائماً 1 للتسريع

                    // معلومات التسريع
                    'is_acceleration_eligible' => true,
                    'acceleration_type' => 'legacy_import',
                    'target_job_grade' => $import->target_job_grade_id,
                    'target_career_stage' => $import->target_career_stage_id,

                    // معلومات إضافية (للربط لاحقاً)
                    '_import_id' => $import->id,
                ];
            })->toArray();

            // إنشاء الأمر
            $result = $placementOrderService->createPlacementOrder(
                $employeeData,
                'all' // أو 'higher_only' حسب الحاجة
            );

            if (!$result['success']) {
                throw new \Exception($result['message']);
            }

            // ربط السجلات المستوردة بالأمر
            $orderId = $result['order_id'];
            foreach ($imports as $import) {
                $import->update([
                    'academic_placement_order_id' => $orderId,
                ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'order_id' => $orderId,
                'employees_count' => $imports->count(),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('خطأ في إنشاء أمر احتساب من السجلات المستوردة', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * استكمال المعالجة بعد تنفيذ الأمر
     * (يُستدعى من webhook أو cron job)
     */
    public function markAsProcessed($orderId)
    {
        try {
            $order = \App\Models\HR\AcademicPlacementOrder::findOrFail($orderId);

            if ($order->status !== 'executed') {
                return response()->json([
                    'success' => false,
                    'message' => 'الأمر لم يُنفذ بعد'
                ], 400);
            }

            // تحديث السجلات المرتبطة
            EmployeeAccelerationImport::where('academic_placement_order_id', $orderId)
                ->update([
                    'status' => 'processed',
                    'processed_at' => now(),
                    'processed_by' => auth()->id(),
                ]);

            return response()->json([
                'success' => true,
                'message' => 'تم تحديث حالة السجلات المستوردة بنجاح'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ], 500);
        }
    }
}
