<?php

namespace App\Services\Import;

use App\Models\Basic\Employee\Academic_Achievement;
use App\Models\Basic\Employee\Employee;
use App\Models\Financial\Salary_Scale;
use App\Models\HR\AppreciationLetter;
use App\Models\HR\EmployeeImportLog;
use App\Models\HR\EmployeeImportSource;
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
            'old_salary' => $row['راتب قديم'] ?? null,
            'job_grade' => $row['الدرجة الوظيفية'] ?? null,
            'nominal_salary' => $row['راتب جديد'] ?? null,
            'career_stage' => $row['مرحلة الراتب'] ?? null,
            'next_allowance_date' => $this->parseExcelDate($row['أستحقاق جديد'] ?? null),
            'next_promotion_date' => $this->parseExcelDate($row['أستحقاق الترفيع'] ?? null),
            'appreciation_letters' => $row['ارقام كتب الشكر'] ?? null,
            'penalties' => $row['العقوبات'] ?? null,
            'notes' => $row['الملاحظات'] ?? null,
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

        // محاولة تحديد الدرجة والمرحلة من الراتب القديم أولاً
        $foundFromSalary = false;
        if (!empty($data['old_salary'])) {
            $salaryMatch = $this->findJobGradeAndStageFromSalary($data['old_salary']);
            if ($salaryMatch) {
                $prepared['job_grade_id'] = $salaryMatch['job_grade_id'];
                $prepared['career_stage_id'] = $salaryMatch['career_stage_id'];
                $foundFromSalary = true;
            }
        }

        // إذا لم نجد من الراتب القديم، نستخدم القيم المباشرة من الملف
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
            $jobTitleId = $this->findOrCreateJobTitle($data['job_title_name']);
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
            return date('Y-m-d', $timestamp);
        }

        // محاولة تحليل التاريخ
        try {
            $date = new \DateTime($excelDate);
            return $date->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * البحث عن الدرجة والمرحلة من خلال الراتب الاسمي
     *
     * @param float $salary الراتب الاسمي القديم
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
     * البحث عن أو إنشاء عنوان وظيفي
     */
    protected function findOrCreateJobTitle(string $titleName): ?int
    {
        if (empty($titleName)) {
            return null;
        }

        // تنظيف النص
        $titleName = trim($titleName);

        // البحث عن العنوان الوظيفي (بحث تقريبي)
        $jobTitle = \App\Models\Basic\Employee\Job_Title::where('job_title', $titleName)->first();

        if ($jobTitle) {
            return $jobTitle->id;
        }

        // محاولة بحث تقريبي (LIKE)
        $jobTitle = \App\Models\Basic\Employee\Job_Title::where('job_title', 'LIKE', '%' . $titleName . '%')
            ->orWhere('job_title', 'LIKE', $titleName . '%')
            ->first();

        if ($jobTitle) {
            return $jobTitle->id;
        }

        // إنشاء عنوان وظيفي جديد
        try {
            // الحصول على أول job_category_id و job_grade_id متاح أو استخدام 1 كقيمة افتراضية
            $defaultCategoryId = DB::table('job_categories')->first()->id ?? 1;
            $defaultGradeId = DB::table('job_grade')->first()->id ?? 1;

            $newJobTitle = \App\Models\Basic\Employee\Job_Title::create([
                'job_title' => $titleName,
                'job_category_id' => $defaultCategoryId,
                'job_grade_id' => $defaultGradeId,
            ]);

            return $newJobTitle->id;
        } catch (\Exception $e) {
            Log::error('خطأ في إنشاء عنوان وظيفي', [
                'job_title' => $titleName,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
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

        // لم يتم العثور على الشهادة
        Log::warning('لم يتم العثور على شهادة مطابقة', [
            'academic_achievement' => $achievementName,
        ]);

        return null;
    }
}
