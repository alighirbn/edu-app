<?php

namespace App\Services\Import;

use App\Models\Basic\Employee\Academic_Achievement;
use App\Models\Basic\Employee\Employee;
use App\Models\Financial\Salary_Scale;
use App\Models\HR\AppreciationLetter;
use App\Models\HR\EmployeeImportLog;
use App\Models\HR\EmployeeImportSource;
use App\Models\HR\EmployeeLeave;
use App\Models\HR\EmployeePenalty;
use App\Services\EmployeeCalculation\EmployeeRecalculationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EmployeeImportService
{
    protected EmployeeRecalculationService $recalculationService;

    public function __construct()
    {
        $this->recalculationService = new EmployeeRecalculationService();
    }

    /**
     * استيراد ملف Excel واحد
     *
     * @param string $filePath مسار الملف
     * @param string $strategy استراتيجية الدمج
     * @param int|null $userId معرف المستخدم
     * @return array
     */
    public function importFile(string $filePath, string $strategy = 'create-or-update', ?int $userId = null): array
    {
        // زيادة وقت التنفيذ لـ 10 دقائق (600 ثانية)
        set_time_limit(600);
        ini_set('max_execution_time', '600');
        ini_set('memory_limit', '512M');

        // التحقق من وجود الملف
        if (!file_exists($filePath)) {
            return [
                'success' => false,
                'message' => 'الملف غير موجود: ' . $filePath,
            ];
        }

        // إنشاء سجل للاستيراد
        $importLog = EmployeeImportLog::create([
            'file_name' => basename($filePath),
            'file_path' => $filePath,
            'strategy' => $strategy,
            'status' => 'pending',
            'user_id' => $userId,
        ]);

        try {
            // بدء العملية
            $importLog->markAsStarted();

            // قراءة ملف Excel
            $data = $this->readExcelFile($filePath);

            if (empty($data)) {
                $importLog->markAsFailed('الملف فارغ أو لا يحتوي على بيانات');
                return [
                    'success' => false,
                    'message' => 'الملف فارغ أو لا يحتوي على بيانات',
                    'import_log_id' => $importLog->id,
                ];
            }

            // تحديث عدد الصفوف
            $importLog->update(['total_rows' => count($data)]);

            // معالجة البيانات
            $result = $this->processData($data, $importLog, $strategy);

            // إنهاء العملية
            $importLog->markAsCompleted();

            return [
                'success' => true,
                'message' => 'تم الاستيراد بنجاح',
                'import_log_id' => $importLog->id,
                'batch_id' => $importLog->batch_id,
                'stats' => [
                    'total' => $importLog->total_rows,
                    'new' => $importLog->new_employees,
                    'updated' => $importLog->updated_employees,
                    'skipped' => $importLog->skipped_rows,
                    'failed' => $importLog->failed_rows,
                ],
                'duration' => $importLog->duration,
            ];
        } catch (\Exception $e) {
            $importLog->markAsFailed($e->getMessage());
            Log::error('خطأ في استيراد الموظفين', [
                'file' => $filePath,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage(),
                'import_log_id' => $importLog->id,
            ];
        }
    }

    /**
     * استيراد ملفات متعددة
     *
     * @param array $filePaths مسارات الملفات
     * @param string $strategy استراتيجية الدمج
     * @param int|null $userId معرف المستخدم
     * @return array
     */
    public function importMultipleFiles(array $filePaths, string $strategy = 'create-or-update', ?int $userId = null): array
    {
        $results = [];
        $totalSuccess = 0;
        $totalFailed = 0;

        foreach ($filePaths as $filePath) {
            $result = $this->importFile($filePath, $strategy, $userId);
            $results[] = $result;

            if ($result['success']) {
                $totalSuccess++;
            } else {
                $totalFailed++;
            }
        }

        return [
            'success' => $totalFailed === 0,
            'total_files' => count($filePaths),
            'successful' => $totalSuccess,
            'failed' => $totalFailed,
            'results' => $results,
        ];
    }

    /**
     * قراءة ملف Excel
     *
     * @param string $filePath
     * @return array
     */
    public function readExcelFile(string $filePath): array
    {
        // استخدام مكتبة xlsx من Node.js
        $command = sprintf(
            'node -e "const XLSX = require(\'xlsx\'); const workbook = XLSX.readFile(\'%s\'); const sheetName = workbook.SheetNames[0]; const worksheet = workbook.Sheets[sheetName]; const data = XLSX.utils.sheet_to_json(worksheet); console.log(JSON.stringify(data));"',
            addslashes($filePath)
        );

        $output = shell_exec($command);

        if (empty($output)) {
            throw new \Exception('فشل في قراءة ملف Excel');
        }

        $data = json_decode($output, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('فشل في تحليل بيانات Excel: ' . json_last_error_msg());
        }

        return $data;
    }

    /**
     * معالجة البيانات
     *
     * @param array $data
     * @param EmployeeImportLog $importLog
     * @param string $strategy
     * @return void
     */
    public function processData(array $data, EmployeeImportLog $importLog, string $strategy): void
    {
        $employeeIdsToRecalculate = [];

        foreach ($data as $index => $row) {
            // إعادة تعيين الوقت لكل 10 صفوف لتجنب timeout
            if ($index % 10 === 0) {
                set_time_limit(60);
            }

            $rowNumber = $index + 2; // +2 لأن الصف الأول هو العناوين والمصفوفة تبدأ من 0

            try {
                DB::beginTransaction();

                // تحويل صف Excel إلى بيانات موظف
                $employeeData = $this->mapExcelRowToEmployee($row);

                // البحث عن موظف موجود
                $existingEmployee = $this->findExistingEmployee($employeeData);

                if ($existingEmployee) {
                    // الموظف موجود - تحديد الإجراء حسب الاستراتيجية
                    $action = $this->handleExistingEmployee($existingEmployee, $employeeData, $strategy);

                    if ($action === 'updated') {
                        $importLog->incrementStats('updated');
                        $this->logImportSource($existingEmployee, $importLog, $rowNumber);
                        $employeeIdsToRecalculate[] = $existingEmployee->id;

                        // معالجة كتب الشكر
                        $this->processAppreciationLetters($existingEmployee, $employeeData);

                        // معالجة الإجازات
                        $this->processLeaves($existingEmployee, $employeeData);

                        // معالجة العقوبات
                        $this->processPenalties($existingEmployee, $employeeData);
                    } else {
                        $importLog->incrementStats('skipped');
                    }
                } else {
                    // موظف جديد
                    if (in_array($strategy, ['create-only', 'create-or-update', 'merge-smart'])) {
                        $newEmployee = $this->createEmployee($employeeData);
                        $importLog->incrementStats('new');
                        $this->logImportSource($newEmployee, $importLog, $rowNumber);
                        $employeeIdsToRecalculate[] = $newEmployee->id;

                        // معالجة كتب الشكر
                        $this->processAppreciationLetters($newEmployee, $employeeData);

                        // معالجة الإجازات
                        $this->processLeaves($newEmployee, $employeeData);

                        // معالجة العقوبات
                        $this->processPenalties($newEmployee, $employeeData);
                    } else {
                        $importLog->incrementStats('skipped');
                    }
                }

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                $importLog->incrementStats('failed');
                $importLog->addError($rowNumber, $e->getMessage(), $row);
                Log::error('خطأ في معالجة صف', [
                    'row' => $rowNumber,
                    'data' => $row,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // إعادة حساب الموظفين المضافين/المحدثين
        if (!empty($employeeIdsToRecalculate)) {
            $this->recalculateEmployees($employeeIdsToRecalculate);
        }
    }

    /**
     * تحويل صف Excel إلى بيانات موظف
     *
     * @param array $row
     * @return array
     */
    protected function mapExcelRowToEmployee(array $row): array
    {
        // Mapping بين أعمدة Excel وحقول قاعدة البيانات
        return [
            'job_number' => $row['الرقم الوظيفي'] ?? null,
            'full_name' => $row['الاسم الثلاثي'] ?? null,
            'job_title_name' => $row['العنوان الوظيفي'] ?? null,
            'facility_name' => $row['مكان العمل'] ?? null,
            // الراتب القديم هو الراتب الاسمي الحالي للموظف
            'nominal_salary' => $row['راتب قديم'] ?? null,
            'job_grade' => $row['الدرجة الوظيفية'] ?? null,
            'new_salary' => $row['راتب جديد'] ?? null, // راتب جديد محتمل (للمعلومات فقط)
            'career_stage' => $row['مرحلة الراتب'] ?? null,
            'next_allowance_date' => $this->parseExcelDate($row['أستحقاق جديد'] ?? null),
            'next_promotion_date' => $this->parseExcelDate($row['أستحقاق الترفيع'] ?? null),
            'appreciation_letters' => $row['ارقام كتب الشكر'] ?? null,
            'penalties' => $row['العقوبات'] ?? null,
            'notes' => $row['الملاحظات'] ?? null,
            // تم تعطيل استيراد حقل "ملاحظات أخرى" لأن البيانات فيه غير صحيحة
            // 'other_notes' => $row['ملاحظات اخرى'] ?? $row['ملاحظات أخرى'] ?? null,
            'academic_achievement' => $row['الشهادة'] ?? null,
            'contract_type' => $row['العقود'] ?? null,
            'appointment_date' => $this->parseExcelDate($row['المباشرة لأول مرة'] ?? null),
            'job_grade_date' => $this->parseExcelDate($row['تاريخ الحصول على الدرجة'] ?? null),
            'career_stage_date' => $this->parseExcelDate($row['أستحقاق قديم'] ?? null),
        ];
    }

    /**
     * البحث عن موظف موجود
     *
     * @param array $data
     * @return Employee|null
     */
    protected function findExistingEmployee(array $data): ?Employee
    {
        // البحث بالرقم الوظيفي أولاً
        if (!empty($data['job_number'])) {
            $employee = Employee::where('job_number', $data['job_number'])->first();
            if ($employee) {
                return $employee;
            }
        }

        // البحث بالاسم الكامل كخيار بديل
        if (!empty($data['full_name'])) {
            $employee = Employee::where('full_name', $data['full_name'])->first();
            if ($employee) {
                return $employee;
            }
        }

        return null;
    }

    /**
     * معالجة موظف موجود حسب الاستراتيجية
     *
     * @param Employee $employee
     * @param array $newData
     * @param string $strategy
     * @return string 'updated'|'skipped'
     */
    protected function handleExistingEmployee(Employee $employee, array $newData, string $strategy): string
    {
        switch ($strategy) {
            case 'create-only':
                return 'skipped';

            case 'update-existing':
            case 'create-or-update':
                $this->updateEmployee($employee, $newData);
                return 'updated';

            case 'merge-smart':
                $mergedData = $this->mergeEmployeeData($employee, $newData);
                $this->updateEmployee($employee, $mergedData);
                return 'updated';

            default:
                return 'skipped';
        }
    }

    /**
     * إنشاء موظف جديد
     *
     * @param array $data
     * @return Employee
     */
    protected function createEmployee(array $data): Employee
    {
        $employeeData = $this->prepareEmployeeData($data);
        return Employee::create($employeeData);
    }

    /**
     * تحديث موظف موجود
     *
     * @param Employee $employee
     * @param array $data
     * @return void
     */
    protected function updateEmployee(Employee $employee, array $data): void
    {
        $employeeData = $this->prepareEmployeeData($data, $employee);
        $employee->update($employeeData);
    }

    /**
     * تجهيز بيانات الموظف للحفظ
     *
     * @param array $data
     * @param Employee|null $existingEmployee
     * @return array
     */
    protected function prepareEmployeeData(array $data, ?Employee $existingEmployee = null): array
    {
        $prepared = [];

        // البيانات الأساسية
        if (!empty($data['job_number'])) {
            $prepared['job_number'] = $data['job_number'];
        }

        if (!empty($data['full_name'])) {
            $prepared['full_name'] = $data['full_name'];
            // تقسيم الاسم
            $nameParts = explode(' ', $data['full_name']);
            $prepared['name'] = $nameParts[0] ?? '';
            $prepared['father_name'] = $nameParts[1] ?? '';
            $prepared['grandfather_name'] = $nameParts[2] ?? '';
            $prepared['surname'] = $nameParts[3] ?? '';
        }

        if (!empty($data['nominal_salary'])) {
            $prepared['nominal_salary'] = (float) $data['nominal_salary'];
        }

        if (!empty($data['next_allowance_date'])) {
            $prepared['next_allowance_date'] = $data['next_allowance_date'];
        }

        if (!empty($data['next_promotion_date'])) {
            $prepared['next_promotion_date'] = $data['next_promotion_date'];
        }

        if (!empty($data['appointment_date'])) {
            $prepared['appointment_date'] = $data['appointment_date'];
        }

        if (!empty($data['job_grade_date'])) {
            $prepared['job_grade_date'] = $data['job_grade_date'];
        }

        if (!empty($data['career_stage_date'])) {
            $prepared['career_stage_date'] = $data['career_stage_date'];
        }

        // حساب job_grade_date من career_stage_date إذا لم يكن موجوداً
        if (empty($prepared['job_grade_date']) && !empty($data['career_stage_date'])) {
            // سنحسب job_grade_date بعد تحديد career_stage_id
            $needsJobGradeDateCalculation = true;
        }

        // محاولة تحديد الدرجة والمرحلة من الراتب الاسمي الحالي (راتب قديم) أولاً
        $foundFromSalary = false;
        if (!empty($data['nominal_salary'])) {
            $salaryMatch = $this->findJobGradeAndStageFromSalary($data['nominal_salary']);
            if ($salaryMatch) {
                $prepared['job_grade_id'] = $salaryMatch['job_grade_id'];
                $prepared['career_stage_id'] = $salaryMatch['career_stage_id'];
                $foundFromSalary = true;
            }
        }

        // إذا لم نجد من الراتب الاسمي، نستخدم القيم المباشرة من الملف
        if (!$foundFromSalary) {
            // البحث عن الدرجة الوظيفية
            if (!empty($data['job_grade'])) {
                $jobGradeId = $this->findOrCreateJobGrade($data['job_grade']);
                if ($jobGradeId) {
                    $prepared['job_grade_id'] = $jobGradeId;
                }
            }

            // البحث عن مرحلة الراتب
            if (!empty($data['career_stage'])) {
                $careerStageId = $this->findOrCreateCareerStage($data['career_stage']);
                if ($careerStageId) {
                    $prepared['career_stage_id'] = $careerStageId;
                }
            }
        }

        // البحث عن العنوان الوظيفي
        if (!empty($data['job_title_name'])) {
            // تمرير job_grade_id إذا كان متاحاً للبحث الذكي
            $jobGradeId = $prepared['job_grade_id'] ?? null;
            $jobTitleId = $this->findOrCreateJobTitle($data['job_title_name'], $jobGradeId);
            if ($jobTitleId) {
                $prepared['job_title_id'] = $jobTitleId;
            }
        }

        // البحث عن مكان العمل
        if (!empty($data['facility_name'])) {
            $facilityId = $this->findOrCreateFacility($data['facility_name']);
            if ($facilityId) {
                $prepared['facility_id'] = $facilityId;
            }
        }

        // البحث عن الشهادة الدراسية
        if (!empty($data['academic_achievement'])) {
            $academicAchievementId = $this->findOrCreateAcademicAchievement($data['academic_achievement']);
            if ($academicAchievementId) {
                $prepared['academic_achievement_id'] = $academicAchievementId;
            }
        }

        // جمع الملاحظات (تم تعطيل استيراد حقل "ملاحظات أخرى")
        $allNotes = [];
        if (!empty($data['notes'])) {
            $allNotes[] = trim($data['notes']);
        }
        // تم تعطيل استيراد حقل "ملاحظات أخرى" لأن البيانات فيه غير صحيحة
        // if (!empty($data['other_notes'])) {
        //     $allNotes[] = trim($data['other_notes']);
        // }

        // دمج الملاحظات في نص واحد
        $combinedNotes = !empty($allNotes) ? implode(' | ', $allNotes) : null;

        // تحليل الملاحظات لتحديد حالة الموظف
        if (!empty($combinedNotes)) {
            $employeeStatusId = $this->detectEmployeeStatusFromNotes($combinedNotes);
            if ($employeeStatusId) {
                $prepared['employee_status_id'] = $employeeStatusId;
            }

            // حفظ الملاحظات المجمعة في قاعدة البيانات
            $prepared['notes'] = $combinedNotes;
        }

        // معالجة حقل العقوبات (يحتوي على عدد أشهر التأخير من عقوبات أو إجازات)
        if (!empty($data['penalties'])) {
            // محاولة استخراج الرقم من حقل العقوبات
            $penaltyMonths = $this->extractPenaltyMonths($data['penalties']);
            if ($penaltyMonths > 0) {
                $prepared['total_penalty_months'] = $penaltyMonths;
            }
        }

        // حساب job_grade_date من career_stage_date والمرحلة الحالية
        if (isset($needsJobGradeDateCalculation) && $needsJobGradeDateCalculation) {
            if (!empty($prepared['career_stage_id']) && !empty($data['career_stage_date'])) {
                $calculatedJobGradeDate = $this->calculateJobGradeDateFromCareerStage(
                    $prepared['career_stage_id'],
                    $data['career_stage_date']
                );
                if ($calculatedJobGradeDate) {
                    $prepared['job_grade_date'] = $calculatedJobGradeDate;
                }
            }
        }

        return $prepared;
    }

    /**
     * دمج ذكي للبيانات القديمة والجديدة
     *
     * @param Employee $existing
     * @param array $newData
     * @return array
     */
    protected function mergeEmployeeData(Employee $existing, array $newData): array
    {
        $merged = $newData;

        // قواعد الدمج الذكي:
        // 1. إذا كانت القيمة الجديدة فارغة، نستخدم القديمة
        // 2. إذا كان التاريخ الجديد أقدم، نستخدم القديم
        // 3. إذا كان الراتب الجديد أقل، نستخدم الأعلى

        // الاحتفاظ بالبيانات القديمة إذا كانت الجديدة فارغة
        if (empty($merged['job_number']) && !empty($existing->job_number)) {
            $merged['job_number'] = $existing->job_number;
        }

        if (empty($merged['full_name']) && !empty($existing->full_name)) {
            $merged['full_name'] = $existing->full_name;
        }

        // استخدام الراتب الأعلى
        if (!empty($existing->nominal_salary) && !empty($merged['nominal_salary'])) {
            $merged['nominal_salary'] = max($existing->nominal_salary, $merged['nominal_salary']);
        }

        return $merged;
    }

    /**
     * تسجيل مصدر الاستيراد
     *
     * @param Employee $employee
     * @param EmployeeImportLog $importLog
     * @param int $rowNumber
     * @return void
     */
    protected function logImportSource(Employee $employee, EmployeeImportLog $importLog, int $rowNumber): void
    {
        EmployeeImportSource::create([
            'employee_id' => $employee->id,
            'import_log_id' => $importLog->id,
            'source_file' => $importLog->file_name,
            'row_number' => $rowNumber,
            'is_latest' => true,
        ]);
    }

    /**
     * إعادة حساب الموظفين
     *
     * @param array $employeeIds
     * @return void
     */
    protected function recalculateEmployees(array $employeeIds): void
    {
        try {
            foreach ($employeeIds as $employeeId) {
                $this->recalculationService->recalculateSingleEmployee($employeeId);
            }
        } catch (\Exception $e) {
            Log::error('خطأ في إعادة حساب الموظفين', [
                'employee_ids' => $employeeIds,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * تحويل تاريخ Excel إلى تنسيق قاعدة البيانات
     *
     * @param mixed $excelDate
     * @return string|null
     */
    protected function parseExcelDate($excelDate): ?string
    {
        if (empty($excelDate)) {
            return null;
        }

        // إذا كان رقم Excel Serial Date
        if (is_numeric($excelDate)) {
            $timestamp = ($excelDate - 25569) * 86400;
            $parsedDate = date('Y-m-d', $timestamp);

            // التحقق من أن السنة منطقية
            $year = (int) date('Y', $timestamp);
            if ($year < 1950 || $year > 2100) {
                Log::warning('تاريخ Excel غير منطقي (رقم)', [
                    'excel_value' => $excelDate,
                    'parsed_date' => $parsedDate,
                    'year' => $year,
                ]);
                return null;
            }

            return $parsedDate;
        }

        // تحويل إلى نص
        $excelDate = trim((string) $excelDate);

        // قائمة بصيغ التواريخ المحتملة
        $formats = [
            'Y-m-d',      // 2016-01-01
            'Y/m/d',      // 2016/01/01
            'd/m/Y',      // 01/01/2016
            'd-m-Y',      // 01-01-2016
            'm/d/Y',      // 01/01/2016 (أمريكي)
            'd.m.Y',      // 01.01.2016
            'Y.m.d',      // 2016.01.01
        ];

        foreach ($formats as $format) {
            try {
                $date = \DateTime::createFromFormat($format, $excelDate);

                // التحقق من أن التحليل نجح
                if ($date && $date->format($format) === $excelDate) {
                    $year = (int) $date->format('Y');

                    // التحقق من أن السنة منطقية
                    if ($year >= 1950 && $year <= 2100) {
                        return $date->format('Y-m-d');
                    } else {
                        Log::warning('تاريخ Excel غير منطقي (نص)', [
                            'excel_value' => $excelDate,
                            'format' => $format,
                            'year' => $year,
                        ]);
                    }
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        // محاولة أخيرة باستخدام DateTime العادي
        try {
            $date = new \DateTime($excelDate);
            $year = (int) $date->format('Y');

            // التحقق من أن السنة منطقية
            if ($year >= 1950 && $year <= 2100) {
                return $date->format('Y-m-d');
            }

            Log::warning('تاريخ Excel غير منطقي (تحليل تلقائي)', [
                'excel_value' => $excelDate,
                'parsed_date' => $date->format('Y-m-d'),
                'year' => $year,
            ]);
        } catch (\Exception $e) {
            Log::warning('فشل تحليل تاريخ Excel', [
                'excel_value' => $excelDate,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    /**
     * البحث عن الدرجة والمرحلة من خلال الراتب الاسمي الحالي
     *
     * @param float $salary الراتب الاسمي الحالي (راتب قديم من Excel)
     * @return array|null ['job_grade_id' => int, 'career_stage_id' => int]
     */
    protected function findJobGradeAndStageFromSalary($salary): ?array
    {
        if (empty($salary)) {
            return null;
        }

        // تحويل إلى float
        $salary = (float) $salary;

        // البحث في جدول سلم الرواتب عن تطابق دقيق
        $salaryScale = Salary_Scale::where('salary', $salary)->first();

        if ($salaryScale) {
            return [
                'job_grade_id' => $salaryScale->job_grade_id,
                'career_stage_id' => $salaryScale->career_stage_id,
            ];
        }

        // إذا لم نجد تطابق دقيق، نبحث عن أقرب راتب (ضمن هامش ±1000)
        $tolerance = 1000;
        $salaryScale = Salary_Scale::whereBetween('salary', [$salary - $tolerance, $salary + $tolerance])
            ->orderByRaw('ABS(salary - ?)', [$salary])
            ->first();

        if ($salaryScale) {
            return [
                'job_grade_id' => $salaryScale->job_grade_id,
                'career_stage_id' => $salaryScale->career_stage_id,
            ];
        }

        // لم نجد تطابق
        Log::warning('لم يتم العثور على راتب مطابق في سلم الرواتب', [
            'salary' => $salary,
        ]);

        return null;
    }

    /**
     * حساب تاريخ الحصول على الدرجة من خلال المرحلة الحالية
     *
     * المنطق: job_grade_date = career_stage_date - (رقم_المرحلة - 1) سنوات
     * مثال: إذا كان الموظف في المرحلة 3 وحصل عليها في 2023-01-01
     *        فإن تاريخ حصوله على الدرجة = 2023-01-01 - 2 سنوات = 2021-01-01
     *
     * @param int $careerStageId معرف المرحلة الحالية
     * @param string $careerStageDate تاريخ الحصول على المرحلة الحالية
     * @return string|null تاريخ الحصول على الدرجة
     */
    protected function calculateJobGradeDateFromCareerStage(int $careerStageId, string $careerStageDate): ?string
    {
        try {
            // الحصول على معلومات المرحلة
            $careerStage = \App\Models\Basic\Employee\Career_Stage::find($careerStageId);

            if (!$careerStage || empty($careerStage->career_stage)) {
                return null;
            }

            // رقم المرحلة (1, 2, 3, ...)
            $stageNumber = (int) $careerStage->career_stage;

            // إذا كان في المرحلة 1، فإن تاريخ الدرجة = تاريخ المرحلة
            if ($stageNumber <= 1) {
                return $careerStageDate;
            }

            // حساب عدد السنوات التي قضاها في الدرجة قبل الوصول للمرحلة الحالية
            $yearsInGrade = $stageNumber - 1;

            // حساب تاريخ الحصول على الدرجة
            $careerStageDateObj = new \DateTime($careerStageDate);
            $careerStageDateObj->modify("-{$yearsInGrade} years");

            return $careerStageDateObj->format('Y-m-d');
        } catch (\Exception $e) {
            Log::error('خطأ في حساب تاريخ الحصول على الدرجة', [
                'career_stage_id' => $careerStageId,
                'career_stage_date' => $careerStageDate,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * البحث عن أو إنشاء درجة وظيفية
     */
    protected function findOrCreateJobGrade($gradeNumber): ?int
    {
        if (empty($gradeNumber)) {
            return null;
        }

        // البحث عن الدرجة
        $jobGrade = \App\Models\Basic\Employee\Job_Grade::where('job_grade', $gradeNumber)->first();

        if ($jobGrade) {
            return $jobGrade->id;
        }

        // إنشاء درجة جديدة
        try {
            $newJobGrade = \App\Models\Basic\Employee\Job_Grade::create([
                'job_grade' => $gradeNumber,
            ]);

            return $newJobGrade->id;
        } catch (\Exception $e) {
            Log::error('خطأ في إنشاء درجة وظيفية', [
                'job_grade' => $gradeNumber,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * البحث عن أو إنشاء مرحلة راتب
     */
    protected function findOrCreateCareerStage($stageNumber): ?int
    {
        if (empty($stageNumber)) {
            return null;
        }

        // البحث عن المرحلة
        $careerStage = \App\Models\Basic\Employee\Career_Stage::where('career_stage', $stageNumber)->first();

        if ($careerStage) {
            return $careerStage->id;
        }

        // إنشاء مرحلة جديدة
        try {
            $newCareerStage = \App\Models\Basic\Employee\Career_Stage::create([
                'career_stage' => $stageNumber,
            ]);

            return $newCareerStage->id;
        } catch (\Exception $e) {
            Log::error('خطأ في إنشاء مرحلة راتب', [
                'career_stage' => $stageNumber,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * البحث الذكي عن عنوان وظيفي موجود
     * يبحث بناءً على الدرجة الوظيفية والاختصارات
     */
    protected function findOrCreateJobTitle(string $titleName, ?int $jobGradeId = null): ?int
    {
        if (empty($titleName)) {
            return null;
        }

        // تنظيف النص
        $titleName = trim($titleName);

        // بناء الاستعلام الأساسي
        $query = \App\Models\Basic\Employee\Job_Title::query();

        // إذا كانت الدرجة متاحة، نبحث ضمن نفس الدرجة أولاً
        if ($jobGradeId) {
            $query->where('job_grade_id', $jobGradeId);
        }

        // 1. البحث الدقيق
        $jobTitle = (clone $query)->where('job_title', $titleName)->first();
        if ($jobTitle) {
            return $jobTitle->id;
        }

        // 2. البحث عن تطابق جزئي (الاسم المدخل موجود ضمن العنوان)
        $jobTitle = (clone $query)->where('job_title', 'LIKE', '%' . $titleName . '%')->first();
        if ($jobTitle) {
            return $jobTitle->id;
        }

        // 3. البحث عن أول حرف من كل كلمة (للاختصارات)
        // مثلاً: "م م" يطابق "مدير مشروع"
        if (strlen($titleName) <= 5) {
            $titles = (clone $query)->get();
            foreach ($titles as $title) {
                $words = explode(' ', $title->job_title);
                $initials = '';
                foreach ($words as $word) {
                    if (!empty($word)) {
                        $initials .= mb_substr($word, 0, 1);
                    }
                }
                // مقارنة الاختصار (مع وبدون مسافات)
                $titleNameNoSpaces = str_replace(' ', '', $titleName);
                if ($initials === $titleNameNoSpaces || str_replace(' ', '', $titleName) === $initials) {
                    return $title->id;
                }
            }
        }

        // 4. البحث في أي كلمة من العنوان
        // مثلاً: "مدير" يطابق "مدير مشروع" أو "نائب مدير"
        $words = explode(' ', $titleName);
        foreach ($words as $word) {
            $word = trim($word);
            if (strlen($word) >= 3) {
                $jobTitle = (clone $query)->where('job_title', 'LIKE', '%' . $word . '%')->first();
                if ($jobTitle) {
                    return $jobTitle->id;
                }
            }
        }

        // 5. إذا لم نجد ضمن الدرجة، نبحث في كل الدرجات
        if ($jobGradeId) {
            return $this->findOrCreateJobTitle($titleName, null);
        }

        // لم يتم العثور على العنوان الوظيفي
        Log::warning('لم يتم العثور على عنوان وظيفي مطابق', [
            'job_title' => $titleName,
            'job_grade_id' => $jobGradeId,
        ]);

        return null;
    }

    /**
     * البحث عن أو إنشاء منشأة
     */
    protected function findOrCreateFacility(string $facilityName): ?int
    {
        if (empty($facilityName)) {
            return null;
        }

        // تنظيف النص
        $facilityName = trim($facilityName);

        // البحث عن المنشأة (بحث دقيق)
        $facility = \App\Models\Basic\Facility\Facility::where('name', $facilityName)->first();

        if ($facility) {
            return $facility->id;
        }

        // محاولة بحث تقريبي (LIKE)
        $facility = \App\Models\Basic\Facility\Facility::where('name', 'LIKE', '%' . $facilityName . '%')
            ->orWhere('name', 'LIKE', $facilityName . '%')
            ->first();

        if ($facility) {
            return $facility->id;
        }

        // إنشاء منشأة جديدة
        try {
            $newFacility = \App\Models\Basic\Facility\Facility::create([
                'name' => $facilityName,
                'url_address' => Str::slug($facilityName) . '-' . time(),
            ]);

            return $newFacility->id;
        } catch (\Exception $e) {
            Log::error('خطأ في إنشاء منشأة', [
                'name' => $facilityName,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * معالجة كتب الشكر للموظف
     *
     * @param Employee $employee
     * @param array $data
     * @return void
     */
    protected function processAppreciationLetters(Employee $employee, array $data): void
    {
        if (empty($data['appreciation_letters'])) {
            return;
        }

        try {
            // تحليل نص كتب الشكر
            $letters = $this->parseAppreciationLetters($data['appreciation_letters']);

            if (empty($letters)) {
                return;
            }

            // إنشاء أو تحديث كتب الشكر
            foreach ($letters as $letterData) {
                $this->createOrUpdateAppreciationLetter($employee, $letterData);
            }
        } catch (\Exception $e) {
            Log::error('خطأ في معالجة كتب الشكر', [
                'employee_id' => $employee->id,
                'error' => $e->getMessage(),
                'data' => $data['appreciation_letters'],
            ]);
        }
    }

    /**
     * تحليل نص كتب الشكر من Excel
     *
     * التنسيق المتوقع: "3300في2025/3/1 10832في2025/2/27 30301في2025/12/4"
     * حيث: رقم_الكتاب في التاريخ (مفصول بمسافات لكتب متعددة)
     *
     * @param string $text
     * @return array
     */
    protected function parseAppreciationLetters(string $text): array
    {
        $text = trim($text);

        if (empty($text)) {
            return [];
        }

        $letters = [];

        // تقسيم النص حسب المسافات للحصول على كتب الشكر المنفصلة
        $parts = preg_split('/\s+/', $text);

        foreach ($parts as $part) {
            $part = trim($part);

            if (empty($part)) {
                continue;
            }

            // تجاهل النصوص الوصفية (مثل "دورة تدريبية بالأمر")
            if (!preg_match('/\d/', $part)) {
                continue;
            }

            // تقسيم الرقم والتاريخ حسب كلمة "في"
            $components = preg_split('/في/', $part, 2);

            if (count($components) >= 2) {
                $number = trim($components[0]);
                $date = trim($components[1]);

                // تحويل التاريخ
                $parsedDate = $this->parseExcelDate($date);

                if ($parsedDate && !empty($number)) {
                    $letters[] = [
                        'letter_number' => $number,
                        'letter_date' => $parsedDate,
                        'category' => 'regular', // افتراضي
                    ];
                }
            } elseif (count($components) === 1 && preg_match('/^\d+$/', $components[0])) {
                // رقم فقط بدون تاريخ
                $letters[] = [
                    'letter_number' => trim($components[0]),
                    'letter_date' => now()->format('Y-m-d'),
                    'category' => 'regular',
                ];
            }
        }

        return $letters;
    }

    /**
     * إنشاء أو تحديث كتاب شكر
     *
     * @param Employee $employee
     * @param array $letterData
     * @return void
     */
    protected function createOrUpdateAppreciationLetter(Employee $employee, array $letterData): void
    {
        // البحث عن كتاب شكر موجود بنفس الرقم
        $existingLetter = AppreciationLetter::where('letter_number', $letterData['letter_number'])
            ->where('letter_date', $letterData['letter_date'])
            ->first();

        if ($existingLetter) {
            // التحقق من ارتباط الموظف بالكتاب
            if (!$existingLetter->employees()->where('employee_id', $employee->id)->exists()) {
                // ربط الموظف بالكتاب الموجود
                $existingLetter->employees()->attach($employee->id);
            }
        } else {
            // إنشاء كتاب شكر جديد فردي
            $letterDate = \Carbon\Carbon::parse($letterData['letter_date']);

            $newLetter = AppreciationLetter::create([
                'letter_number' => $letterData['letter_number'],
                'letter_date' => $letterData['letter_date'],
                'year' => $letterDate->year,
                'type' => 'individual',
                'status' => 'issued',
                'title' => 'كتاب شكر - مستورد',
                'letter_category' => 'regular',
                'notes' => 'تم الاستيراد من ملف Excel',
            ]);

            // ربط الكتاب بالموظف
            $newLetter->employees()->attach($employee->id);
        }
    }

    /**
     * تحليل الملاحظات لتحديد حالة الموظف
     *
     * @param string|null $notes
     * @return int|null
     */
    protected function detectEmployeeStatusFromNotes(?string $notes): ?int
    {
        // إذا كانت الملاحظات موجودة، نبحث عن الحالة المناسبة
        if (!empty($notes)) {
            // تنظيف النص
            $notes = trim($notes);

            // 1. فحص حالة "متوفي" (لها الأولوية القصوى)
            $deceasedKeywords = ['متوفي', 'متوفى', 'وفاة', 'نعي', 'المرحوم', 'توفي'];
            foreach ($deceasedKeywords as $keyword) {
                if (mb_stripos($notes, $keyword) !== false) {
                    $status = \App\Models\Basic\Employee\Employee_Status::where('employee_status', 'متوفي')->first();
                    if ($status) {
                        return $status->id;
                    }
                }
            }

            // 2. فحص حالة "مجاز" (الإجازات التي توقف العلاوات والترفيعات)
            $leaveKeywords = [
                'سنة بدون راتب',
                'بدون راتب',
                'براتب اسمي',
                'خمس سنوات براتب',
                'اجازة مرضية',
                'إجازة مرضية',
            ];
            foreach ($leaveKeywords as $keyword) {
                if (mb_stripos($notes, $keyword) !== false) {
                    $status = \App\Models\Basic\Employee\Employee_Status::where('employee_status', 'مجاز')->first();
                    if ($status) {
                        return $status->id;
                    }
                }
            }

            // 3. فحص حالة "متقاعد"
            $retiredKeywords = ['متقاعد', 'تقاعد', 'احالة على التقاعد', 'إحالة على التقاعد'];
            foreach ($retiredKeywords as $keyword) {
                if (mb_stripos($notes, $keyword) !== false) {
                    $status = \App\Models\Basic\Employee\Employee_Status::where('employee_status', 'متقاعد')->first();
                    if ($status) {
                        return $status->id;
                    }
                }
            }

            // 4. فحص حالة "منقول" - فقط إذا كان "منقول إلى" وليس "جاء نقلاً من"
            // إذا كانت الملاحظة تحتوي على "جاء نقلاً من" فهو مستمر بالوظيفة
            $transferFromKeywords = ['جاء نقلاً من', 'جاء نقلا من', 'نقل من'];
            $isTransferredFrom = false;
            foreach ($transferFromKeywords as $keyword) {
                if (mb_stripos($notes, $keyword) !== false) {
                    $isTransferredFrom = true;
                    break;
                }
            }

            // إذا لم يكن "جاء نقلاً من"، نفحص إذا كان "منقول إلى"
            if (!$isTransferredFrom) {
                $transferToKeywords = ['منقول الى', 'منقول إلى', 'منقول لمحافظة', 'منقول ل', 'نقل الى', 'نقل إلى'];
                foreach ($transferToKeywords as $keyword) {
                    if (mb_stripos($notes, $keyword) !== false) {
                        $status = \App\Models\Basic\Employee\Employee_Status::where('employee_status', 'منقول')->first();
                        if ($status) {
                            return $status->id;
                        }
                    }
                }
            }
        }

        // إذا لم يتم العثور على حالة محددة، نرجع حالة "مستمر بالوظيفة" كحالة افتراضية
        $defaultStatus = \App\Models\Basic\Employee\Employee_Status::where('employee_status', 'مستمر بالوظيفة')->first();
        return $defaultStatus ? $defaultStatus->id : null;
    }

    /**
     * استخراج عدد أشهر التأخير من حقل العقوبات
     *
     * @param mixed $penaltiesData
     * @return int
     */
    protected function extractPenaltyMonths($penaltiesData): int
    {
        if (empty($penaltiesData)) {
            return 0;
        }

        // تحويل إلى نص
        $penaltiesText = (string) $penaltiesData;

        // محاولة استخراج الرقم من النص
        // يمكن أن يكون الرقم مباشرة أو مع نص مثل "5 أشهر" أو "5شهر"
        if (preg_match('/(\d+)/', $penaltiesText, $matches)) {
            return (int) $matches[1];
        }

        return 0;
    }

    /**
     * البحث عن شهادة دراسية موجودة
     *
     * @param string $achievementName
     * @return int|null
     */
    protected function findOrCreateAcademicAchievement(string $achievementName): ?int
    {
        if (empty($achievementName)) {
            return null;
        }

        // تنظيف النص
        $achievementName = trim($achievementName);

        // البحث عن الشهادة (بحث دقيق)
        $achievement = Academic_Achievement::where('academic_achievement', $achievementName)->first();

        if ($achievement) {
            return $achievement->id;
        }

        // محاولة بحث تقريبي (LIKE)
        $achievement = Academic_Achievement::where('academic_achievement', 'LIKE', '%' . $achievementName . '%')
            ->orWhere('academic_achievement', 'LIKE', $achievementName . '%')
            ->first();

        if ($achievement) {
            return $achievement->id;
        }


        return null;
    }

    /**
     * معالجة الإجازات للموظف من الملاحظات
     *
     * @param Employee $employee
     * @param array $data
     * @return void
     */
    protected function processLeaves(Employee $employee, array $data): void
    {
        // جمع كل الملاحظات (تم تعطيل استيراد حقل "ملاحظات أخرى")
        $allNotes = [];
        if (!empty($data['notes'])) {
            $allNotes[] = trim($data['notes']);
        }
        // تم تعطيل استيراد حقل "ملاحظات أخرى" لأن البيانات فيه غير صحيحة
        // if (!empty($data['other_notes'])) {
        //     $allNotes[] = trim($data['other_notes']);
        // }

        $combinedNotes = !empty($allNotes) ? implode(' | ', $allNotes) : '';

        try {
            // تحليل الملاحظات للبحث عن الإجازات
            $leaves = $this->parseLeaves($combinedNotes);

            // إذا لم نجد تفاصيل إجازة كاملة ولكن الملاحظات تحتوي على كلمة "اجازة" أو "إجازة"
            // وحقل العقوبات يحتوي على رقم، فهذا يعني إجازة بتأخير
            if (empty($leaves) && !empty($combinedNotes)) {
                $hasLeaveKeyword = (mb_stripos($combinedNotes, 'اجازة') !== false ||
                                   mb_stripos($combinedNotes, 'إجازة') !== false);

                if ($hasLeaveKeyword && !empty($data['penalties'])) {
                    $penaltyMonths = $this->extractPenaltyMonths($data['penalties']);

                    if ($penaltyMonths > 0) {
                        // إنشاء إجازة بناءً على الملاحظات والعقوبات
                        $leaves[] = [
                            'leave_type_name' => 'إجازة بدون راتب (فترة معينة)',
                            'start_date' => null,
                            'end_date' => null,
                            'release_date' => $data['career_stage_date'] ?? null, // تاريخ الاستحقاق القديم
                            'release_order_number' => null,
                            'notes' => "إجازة مستنتجة من الملاحظات وحقل العقوبات ({$penaltyMonths} شهر تأخير)",
                        ];
                    }
                }
            }

            if (empty($leaves)) {
                return;
            }

            // إنشاء سجلات الإجازات
            foreach ($leaves as $leaveData) {
                $this->createOrUpdateLeave($employee, $leaveData);
            }
        } catch (\Exception $e) {
            Log::error('خطأ في معالجة الإجازات', [
                'employee_id' => $employee->id,
                'error' => $e->getMessage(),
                'notes' => $combinedNotes,
            ]);
        }
    }

    /**
     * تحليل الملاحظات للبحث عن الإجازات
     *
     * @param string $notes
     * @return array
     */
    protected function parseLeaves(string $notes): array
    {
        $notes = trim($notes);

        if (empty($notes)) {
            return [];
        }

        $leaves = [];
        $leaveTypeName = null;
        $startDate = null;
        $endDate = null;
        $releaseDate = null;
        $releaseOrderNumber = null;

        // البحث عن نمط "اجازة X سنوات" أو "إجازة X سنة"
        if (preg_match('/(اجازة|إجازة)\s*(\d+)\s*(سنة|سنوات)/u', $notes, $matches)) {
            $years = (int) $matches[2];

            // فحص إذا كانت الإجازة براتب أو بدون راتب
            $hasWithSalary = (mb_stripos($notes, 'براتب') !== false);
            $hasWithoutSalary = (mb_stripos($notes, 'بدون راتب') !== false);
            $hasNominalSalary = (mb_stripos($notes, 'براتب اسمي') !== false);

            // تحديد نوع الإجازة بناءً على عدد السنوات ونوع الراتب
            if ($years == 4 && $hasNominalSalary) {
                // حالة خاصة: إجازة 4 سنوات براتب اسمي
                $leaveTypeName = 'اجازة 4 سنوات براتب اسمي';
            } elseif ($years >= 5) {
                // إجازة 5 سنوات فأكثر
                if ($hasWithSalary && !$hasWithoutSalary) {
                    $leaveTypeName = 'إجازة دراسية'; // براتب = دراسية
                } else {
                    $leaveTypeName = 'إجازة الخمس سنوات'; // بدون راتب أو غير محدد
                }
            } elseif ($years >= 1) {
                // إجازة سنة واحدة أو أكثر (أقل من 5)
                if ($hasWithSalary && !$hasWithoutSalary) {
                    $leaveTypeName = 'إجازة براتب';
                } else {
                    $leaveTypeName = 'إجازة سنة بدون راتب';
                }
            } else {
                // إجازة أقل من سنة
                if ($hasWithSalary && !$hasWithoutSalary) {
                    $leaveTypeName = 'إجازة براتب';
                } else {
                    $leaveTypeName = 'إجازة بدون راتب (فترة معينة)';
                }
            }

            // محاولة استخراج التواريخ إذا وجدت
            if (preg_match('/من\s*(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})\s*(?:الى|إلى|لغاية)?\s*(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})?/', $notes, $dateMatches)) {
                $startDate = $this->parseExcelDate($dateMatches[1]);
                if (isset($dateMatches[2])) {
                    $endDate = $this->parseExcelDate($dateMatches[2]);
                }
            }

            // استخراج معلومات الانفكاك (يبحث عن: انفكاك، إنفكاك، انفك، انفكت)
            if (preg_match('/(انفكاك|إنفكاك|انفك|انفكت)\s*(?:في|بتاريخ)?\s*(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})?/u', $notes, $releaseMatches)) {
                if (isset($releaseMatches[2])) {
                    $releaseDate = $this->parseExcelDate($releaseMatches[2]);
                }
            }

            // استخراج رقم أمر الانفكاك
            if (preg_match('/(أمر|امر|كتاب)\s*(انفكاك|إنفكاك)?\s*(?:رقم|#)?\s*(\d+)/u', $notes, $orderMatches)) {
                $releaseOrderNumber = $orderMatches[3];
            }

            $leaves[] = [
                'leave_type_name' => $leaveTypeName,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'release_date' => $releaseDate,
                'release_order_number' => $releaseOrderNumber,
                'notes' => "إجازة {$years} سنة/سنوات - مستخرجة من الملاحظات",
            ];

            // عدم البحث عن الأنماط الأخرى إذا وجدنا هذا النمط
            return $leaves;
        }

        // البحث عن أنواع الإجازات المختلفة
        $leavePatterns = [
            'اجازة دراسية' => 'إجازة دراسية',
            'إجازة دراسية' => 'إجازة دراسية',
            'دراسية' => 'إجازة دراسية',
            'اجازة مرضية' => 'إجازة مرضية',
            'إجازة مرضية' => 'إجازة مرضية',
            'مرضية' => 'إجازة مرضية',
            'خمس سنوات' => 'إجازة الخمس سنوات',
            'سنة بدون راتب' => 'إجازة سنة بدون راتب',
            'بدون راتب' => 'إجازة بدون راتب (فترة معينة)',
            'براتب اسمي' => 'إجازة براتب',
            'براتب' => 'إجازة براتب',
        ];

        foreach ($leavePatterns as $keyword => $leaveTypeName) {
            if (mb_stripos($notes, $keyword) !== false) {
                // محاولة استخراج التواريخ إذا وجدت
                $startDate = null;
                $endDate = null;
                $releaseDate = null;
                $releaseOrderNumber = null;

                // البحث عن نمط التواريخ في النص
                if (preg_match('/من\s*(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})\s*(?:الى|إلى|لغاية)?\s*(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})?/', $notes, $matches)) {
                    $startDate = $this->parseExcelDate($matches[1]);
                    if (isset($matches[2])) {
                        $endDate = $this->parseExcelDate($matches[2]);
                    }
                }

                // استخراج معلومات الانفكاك (يبحث عن: انفكاك، إنفكاك، انفك، انفكت)
                if (preg_match('/(انفكاك|إنفكاك|انفك|انفكت)\s*(?:في|بتاريخ)?\s*(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})?/u', $notes, $releaseMatches)) {
                    if (isset($releaseMatches[2])) {
                        $releaseDate = $this->parseExcelDate($releaseMatches[2]);
                    }
                }

                // استخراج رقم أمر الانفكاك
                if (preg_match('/(أمر|امر|كتاب)\s*(انفكاك|إنفكاك)?\s*(?:رقم|#)?\s*(\d+)/u', $notes, $orderMatches)) {
                    $releaseOrderNumber = $orderMatches[3];
                }

                $leaves[] = [
                    'leave_type_name' => $leaveTypeName,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'release_date' => $releaseDate,
                    'release_order_number' => $releaseOrderNumber,
                    'notes' => $keyword . ' - مستخرجة من الملاحظات',
                ];
            }
        }

        return $leaves;
    }

    /**
     * إنشاء أو تحديث إجازة للموظف
     *
     * @param Employee $employee
     * @param array $leaveData
     * @return void
     */
    protected function createOrUpdateLeave(Employee $employee, array $leaveData): void
    {
        // البحث عن نوع الإجازة
        $leaveType = \App\Models\HR\LeaveType::where('name', $leaveData['leave_type_name'])->first();

        if (!$leaveType) {
            Log::warning('نوع الإجازة غير موجود', [
                'leave_type_name' => $leaveData['leave_type_name'],
            ]);
            return;
        }

        // التحقق من وجود إجازة مشابهة
        $existingLeave = EmployeeLeave::where('employee_id', $employee->id)
            ->where('leave_type_id', $leaveType->id)
            ->where('status', 'active')
            ->first();

        if (!$existingLeave) {
            // تحضير البيانات للإجازة الجديدة
            // ✅ تاريخ البداية: إذا لم يكن موجوداً، نستخدم تاريخ الانفكاك أو التاريخ الحالي
            $startDate = $leaveData['start_date']
                ?? $leaveData['release_date']
                ?? now();

            $createData = [
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveType->id,
                'start_date' => $startDate,
                'end_date' => $leaveData['end_date'],
                'notes' => $leaveData['notes'] ?? 'تم الاستيراد من ملف Excel',
            ];

            // إضافة معلومات الانفكاك إذا كانت موجودة
            if (!empty($leaveData['release_date'])) {
                $createData['release_date'] = $leaveData['release_date'];
                // إذا كان هناك تاريخ انفكاك، فالإجازة منتهية
                $createData['status'] = 'completed';
            } else {
                // إذا لم يكن هناك تاريخ انفكاك، فالإجازة جارية
                $createData['status'] = 'active';
            }

            if (!empty($leaveData['release_order_number'])) {
                $createData['release_order_number'] = $leaveData['release_order_number'];
                // استخدام نفس تاريخ الانفكاك كتاريخ لأمر الانفكاك إذا لم يكن محدداً
                $createData['release_order_date'] = $leaveData['release_date'] ?? now();
            }

            // إنشاء إجازة جديدة
            EmployeeLeave::create($createData);
        }
    }

    /**
     * معالجة العقوبات للموظف من الملاحظات
     *
     * @param Employee $employee
     * @param array $data
     * @return void
     */
    protected function processPenalties(Employee $employee, array $data): void
    {
        // جمع كل الملاحظات (تم تعطيل استيراد حقل "ملاحظات أخرى")
        $allNotes = [];
        if (!empty($data['notes'])) {
            $allNotes[] = trim($data['notes']);
        }
        // تم تعطيل استيراد حقل "ملاحظات أخرى" لأن البيانات فيه غير صحيحة
        // if (!empty($data['other_notes'])) {
        //     $allNotes[] = trim($data['other_notes']);
        // }

        // إضافة حقل العقوبات إذا كان موجوداً
        if (!empty($data['penalties'])) {
            $allNotes[] = 'عقوبة: ' . trim($data['penalties']);
        }

        if (empty($allNotes)) {
            return;
        }

        $combinedNotes = implode(' | ', $allNotes);

        try {
            // تحليل الملاحظات للبحث عن العقوبات
            $penalties = $this->parsePenalties($combinedNotes);

            if (empty($penalties)) {
                return;
            }

            // إنشاء سجلات العقوبات
            foreach ($penalties as $penaltyData) {
                $this->createOrUpdatePenalty($employee, $penaltyData);
            }
        } catch (\Exception $e) {
            Log::error('خطأ في معالجة العقوبات', [
                'employee_id' => $employee->id,
                'error' => $e->getMessage(),
                'notes' => $combinedNotes,
            ]);
        }
    }

    /**
     * تحليل الملاحظات للبحث عن العقوبات
     *
     * @param string $notes
     * @return array
     */
    protected function parsePenalties(string $notes): array
    {
        $notes = trim($notes);

        if (empty($notes)) {
            return [];
        }

        $penalties = [];

        // البحث عن أنواع العقوبات المختلفة
        // يجب أن تتطابق القيم مع penalty_name في جدول penalty_types
        $penaltyPatterns = [
            'لفت نظر' => 'لفت النظر',
            'لفت النظر' => 'لفت النظر',
            'إنذار' => 'الإنذار',
            'الإنذار' => 'الإنذار',
            'انذار' => 'الإنذار',
            'قطع راتب' => 'قطع الراتب',
            'قطع الراتب' => 'قطع الراتب',
            'تخفيض راتب' => 'إنقاص الراتب',
            'تخفيض الراتب' => 'إنقاص الراتب',
            'إنقاص راتب' => 'إنقاص الراتب',
            'إنقاص الراتب' => 'إنقاص الراتب',
            'توبيخ' => 'التوبيخ',
            'التوبيخ' => 'التوبيخ',
            'تنزيل درجة' => 'تنزيل الدرجة',
            'تنزيل الدرجة' => 'تنزيل الدرجة',
            'فصل' => 'الفصل',
            'الفصل' => 'الفصل',
            'عزل' => 'العزل',
            'العزل' => 'العزل',
        ];

        foreach ($penaltyPatterns as $keyword => $penaltyTypeName) {
            if (mb_stripos($notes, $keyword) !== false) {
                // ✅ التحقق من أن العقوبة ليست ملغاة
                // كلمات دلالية على الإلغاء (جمع كل الأشكال الموجودة في اللوق)
                $cancellationKeywords = [
                    'إلغاء',
                    'الغاء',
                    'ألغيت',
                    'الغيت',
                    'ملغاة',
                    'ملغية',
                    'تم إلغاء',
                    'تم الغاء',
                    'الغائه',
                    'الغائها',
                    'والغي',
                    'الغي',
                    'والغيت',
                    'الغاء معنوي',
                    'وتم الغاء',
                ];

                $isCancelled = false;
                foreach ($cancellationKeywords as $cancelWord) {
                    // البحث عن كلمة الإلغاء قبل أو بعد نوع العقوبة
                    $keywordPosition = mb_stripos($notes, $keyword);
                    $cancelPosition = mb_stripos($notes, $cancelWord);

                    if ($cancelPosition !== false) {
                        // إذا كانت كلمة الإلغاء قريبة من نوع العقوبة (ضمن 20 حرف)
                        if (abs($keywordPosition - $cancelPosition) <= 20) {
                            $isCancelled = true;
                            break;
                        }
                    }
                }

                // إذا كانت العقوبة ملغاة، تجاهلها
                if ($isCancelled) {
                    continue;
                }

                // محاولة استخراج التواريخ إذا وجدت
                $penaltyDate = null;

                // البحث عن نمط التواريخ في النص
                if (preg_match('/(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})/', $notes, $matches)) {
                    $penaltyDate = $this->parseExcelDate($matches[1]);
                }

                // محاولة استخراج رقم الأمر
                $orderNumber = null;
                // البحث عن "الامر" أو "الأمر" أو "امر" متبوعاً برقم
                if (preg_match('/(الامر|الأمر|امر|أمر)\s*(\d+)/u', $notes, $matches)) {
                    $orderNumber = $matches[2];
                }

                // محاولة استخراج عدد أشهر التأخير
                $delayMonths = 0;
                if (preg_match('/(\d+)\s*(?:شهر|اشهر|أشهر)/', $notes, $matches)) {
                    $delayMonths = (int) $matches[1];
                }

                $penalties[] = [
                    'penalty_type_name' => $penaltyTypeName,
                    'penalty_date' => $penaltyDate ?? now(),
                    'order_number' => $orderNumber,
                    'delay_months' => $delayMonths,
                    'notes' => $keyword . ' - مستخرجة من الملاحظات',
                ];
            }
        }

        return $penalties;
    }

    /**
     * إنشاء أو تحديث عقوبة للموظف
     *
     * @param Employee $employee
     * @param array $penaltyData
     * @return void
     */
    protected function createOrUpdatePenalty(Employee $employee, array $penaltyData): void
    {
        // البحث عن نوع العقوبة
        $penaltyType = \App\Models\HR\PenaltyType::where('penalty_name', $penaltyData['penalty_type_name'])->first();

        if (!$penaltyType) {
            Log::warning('نوع العقوبة غير موجود', [
                'penalty_type_name' => $penaltyData['penalty_type_name'],
            ]);
            return;
        }

        // التحقق من وجود عقوبة مشابهة
        $existingPenalty = EmployeePenalty::where('employee_id', $employee->id)
            ->where('penalty_type_id', $penaltyType->id)
            ->where('penalty_date', $penaltyData['penalty_date'])
            ->first();

        if (!$existingPenalty) {
            // إنشاء عقوبة جديدة
            EmployeePenalty::create([
                'employee_id' => $employee->id,
                'penalty_type_id' => $penaltyType->id,
                'penalty_date' => $penaltyData['penalty_date'],
                'penalty_order_number' => $penaltyData['order_number'] ?? 'غير محدد',
                'penalty_order_date' => $penaltyData['penalty_date'],
                'calculated_delay_months' => $penaltyData['delay_months'] ?? 0,
                'start_date' => $penaltyData['penalty_date'],
                'status' => 'active',
                'notes' => $penaltyData['notes'] ?? 'تم الاستيراد من ملف Excel',
            ]);
        }
    }
}
