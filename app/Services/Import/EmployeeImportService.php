<?php

namespace App\Services\Import;

use App\Models\Basic\Employee\Academic_Achievement;
use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Employee\Gender;
use App\Models\Financial\Salary_Scale;
use App\Models\HR\AppreciationLetter;
use App\Models\HR\AppreciationLetterUsage;
use App\Models\HR\EmployeeImportLog;
use App\Models\HR\EmployeeImportSource;
use App\Models\HR\EmployeeLeave;
use App\Models\HR\EmployeePenalty;
use App\Services\EmployeeCalculation\EmployeeRecalculationService;
use App\Services\EmployeeCalculation\CareerTimelineService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EmployeeImportService
{
    protected EmployeeRecalculationService $recalculationService;
    protected CareerTimelineService $careerTimelineService;

    // Cache للبيانات المتكررة لتسريع الاستيراد
    protected array $jobGradesCache = [];
    protected array $careerStagesCache = [];
    protected array $jobTitlesCache = [];
    protected array $facilitiesCache = [];
    protected array $academicAchievementsCache = [];

    // Cache إضافي للبيانات المرجعية (تحسين الأداء)
    protected array $salaryScalesCache = [];
    protected array $employeeStatusesCache = [];
    protected array $leaveTypesCache = [];
    protected array $penaltyTypesCache = [];
    protected array $existingEmployeesCache = [];

    // حجم الـ Chunk لمعالجة الصفوف
    protected int $chunkSize = 100;

    // علامة تحميل البيانات المرجعية
    protected bool $referenceDataLoaded = false;

    public function __construct()
    {
        $this->recalculationService = new EmployeeRecalculationService();
        $this->careerTimelineService = new CareerTimelineService();
    }

    /**
     * تحميل جميع البيانات المرجعية مسبقاً لتسريع الاستيراد
     * يتم استدعاؤها مرة واحدة في بداية عملية الاستيراد
     */
    protected function preloadReferenceData(): void
    {
        if ($this->referenceDataLoaded) {
            return;
        }

        // تحميل الدرجات الوظيفية
        $jobGrades = \App\Models\Basic\Employee\Job_Grade::all();
        foreach ($jobGrades as $grade) {
            $this->jobGradesCache[$grade->job_grade] = $grade->id;
        }

        // تحميل مراحل الراتب
        $careerStages = \App\Models\Basic\Employee\Career_Stage::all();
        foreach ($careerStages as $stage) {
            $this->careerStagesCache[$stage->career_stage] = $stage->id;
        }

        // تحميل سلم الرواتب (للبحث عن الدرجة والمرحلة من الراتب)
        $salaryScales = Salary_Scale::select('salary', 'job_grade_id', 'career_stage_id')->get();
        foreach ($salaryScales as $scale) {
            $this->salaryScalesCache[(string)$scale->salary] = [
                'job_grade_id' => $scale->job_grade_id,
                'career_stage_id' => $scale->career_stage_id,
            ];
        }

        // تحميل حالات الموظفين
        $statuses = \App\Models\Basic\Employee\Employee_Status::all();
        foreach ($statuses as $status) {
            $this->employeeStatusesCache[$status->employee_status] = $status->id;
        }

        // تحميل أنواع الإجازات
        $leaveTypes = \App\Models\HR\LeaveType::all();
        foreach ($leaveTypes as $type) {
            $this->leaveTypesCache[$type->name] = $type;
        }

        // تحميل أنواع العقوبات
        $penaltyTypes = \App\Models\HR\PenaltyType::all();
        foreach ($penaltyTypes as $type) {
            $this->penaltyTypesCache[$type->penalty_name] = $type;
        }

        // تحميل الشهادات الدراسية
        $achievements = Academic_Achievement::all();
        foreach ($achievements as $achievement) {
            $this->academicAchievementsCache[$achievement->academic_achievement] = $achievement->id;
        }

        // تحميل المنشآت
        $facilities = \App\Models\Basic\Facility\Facility::all();
        foreach ($facilities as $facility) {
            $this->facilitiesCache[$facility->name] = $facility->id;
        }

        // تحميل العناوين الوظيفية
        $jobTitles = \App\Models\Basic\Employee\Job_Title::all();
        foreach ($jobTitles as $title) {
            $cacheKey = $title->job_title . '_' . ($title->job_grade_id ?? 'null');
            $this->jobTitlesCache[$cacheKey] = $title->id;
        }

        $this->referenceDataLoaded = true;

        Log::info('تم تحميل البيانات المرجعية بنجاح', [
            'job_grades' => count($this->jobGradesCache),
            'career_stages' => count($this->careerStagesCache),
            'salary_scales' => count($this->salaryScalesCache),
            'employee_statuses' => count($this->employeeStatusesCache),
            'leave_types' => count($this->leaveTypesCache),
            'penalty_types' => count($this->penaltyTypesCache),
        ]);
    }

    /**
     * تحميل الموظفين الموجودين مسبقاً للبحث السريع
     * @param array $jobNumbers أرقام الموظفين للبحث عنها
     * @param array $fullNames أسماء الموظفين للبحث عنها
     */
    protected function preloadExistingEmployees(array $jobNumbers, array $fullNames): void
    {
        // تنظيف القيم الفارغة
        $jobNumbers = array_filter($jobNumbers);
        $fullNames = array_filter($fullNames);

        if (empty($jobNumbers) && empty($fullNames)) {
            return;
        }

        // البحث عن الموظفين بالرقم الوظيفي أو الاسم
        $employees = Employee::query()
            ->when(!empty($jobNumbers), function ($query) use ($jobNumbers) {
                $query->whereIn('job_number', $jobNumbers);
            })
            ->orWhere(function ($query) use ($fullNames) {
                if (!empty($fullNames)) {
                    $query->whereIn('full_name', $fullNames);
                }
            })
            ->get();

        foreach ($employees as $employee) {
            if ($employee->job_number) {
                $this->existingEmployeesCache['job_number_' . $employee->job_number] = $employee;
            }
            if ($employee->full_name) {
                $this->existingEmployeesCache['full_name_' . $employee->full_name] = $employee;
            }
        }

        Log::info('تم تحميل الموظفين الموجودين', ['count' => count($employees)]);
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
        // زيادة وقت التنفيذ لـ 30 دقيقة (1800 ثانية)
        set_time_limit(1800);
        ini_set('max_execution_time', '1800');
        ini_set('memory_limit', '1024M');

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
        // مكتبة xlsx من Node.js. السكربت يقص النطاق المعلن للشيت على البيانات الفعلية
        // (بعض الملفات تعلن مليون صف، فالقراءة كانت تعلق دقائق والصفحة تبقى "جاري الاستيراد").
        $command = sprintf(
            'node %s %s',
            escapeshellarg(resource_path('scripts/read-excel.cjs')),
            escapeshellarg($filePath)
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
        // توحيد أسماء الأعمدة (مسافات زائدة، واختلاف الهمزة)
        $data = array_map([$this, 'normalizeRowKeys'], $data);

        // تحميل البيانات المرجعية مسبقاً (مرة واحدة فقط)
        $this->preloadReferenceData();

        // استخراج أرقام الموظفين والأسماء للتحميل المسبق
        $jobNumbers = array_column($data, 'الرقم الوظيفي');
        $fullNames = array_column($data, 'الاسم الثلاثي');
        $this->preloadExistingEmployees($jobNumbers, $fullNames);

        $employeeIdsToRecalculate = [];

        // معالجة البيانات في مجموعات (chunks) لتحسين الأداء
        $chunks = array_chunk($data, $this->chunkSize, true);
        $globalIndex = 0;

        foreach ($chunks as $chunk) {
            try {
                DB::beginTransaction();

                foreach ($chunk as $index => $row) {
                    $rowNumber = $globalIndex + 2; // +2 لأن الصف الأول هو العناوين والمصفوفة تبدأ من 0
                    $globalIndex++;

                    try {
                        // تحويل صف Excel إلى بيانات موظف
                        $employeeData = $this->mapExcelRowToEmployee($row);

                        // ✅ صف فارغ (مثلاً بس عمود التسلسل "ت" معبّى): قبل كان ينشئ موظف فارغ
                        if (empty($employeeData['full_name']) && empty($employeeData['job_number'])) {
                            $importLog->incrementStats('skipped');
                            continue;
                        }

                        // البحث عن موظف موجود (من الـ Cache)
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

                                // معالجة التسريع (قرار 103)
                                $this->processAcceleration($existingEmployee, $employeeData);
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

                                // إضافة الموظف الجديد للـ Cache
                                if ($newEmployee->job_number) {
                                    $this->existingEmployeesCache['job_number_' . $newEmployee->job_number] = $newEmployee;
                                }
                                if ($newEmployee->full_name) {
                                    $this->existingEmployeesCache['full_name_' . $newEmployee->full_name] = $newEmployee;
                                }

                                // معالجة كتب الشكر
                                $this->processAppreciationLetters($newEmployee, $employeeData);

                                // معالجة الإجازات
                                $this->processLeaves($newEmployee, $employeeData);

                                // معالجة العقوبات
                                $this->processPenalties($newEmployee, $employeeData);

                                // معالجة التسريع (قرار 103)
                                $this->processAcceleration($newEmployee, $employeeData);
                            } else {
                                $importLog->incrementStats('skipped');
                            }
                        }
                    } catch (\Exception $e) {
                        // تسجيل الخطأ ومتابعة الصفوف الأخرى في نفس الـ chunk
                        $importLog->incrementStats('failed');
                        $importLog->addError($rowNumber, $e->getMessage(), $row);
                        Log::error('خطأ في معالجة صف', [
                            'row' => $rowNumber,
                            'data' => $row,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('خطأ في معالجة chunk', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // إعادة حساب الموظفين المضافين/المحدثين بشكل مجمع
        if (!empty($employeeIdsToRecalculate)) {
            $this->recalculateEmployeesBatch($employeeIdsToRecalculate);
        }
    }

    /**
     * إعادة حساب الموظفين بشكل مجمع (محسن للأداء)
     *
     * @param array $employeeIds
     * @return void
     */
    protected function recalculateEmployeesBatch(array $employeeIds): void
    {
        try {
            // معالجة الموظفين في مجموعات
            $chunks = array_chunk($employeeIds, 50);

            foreach ($chunks as $chunk) {
                foreach ($chunk as $employeeId) {
                    try {
                        // إعادة حساب المواعيد
                        $this->recalculationService->recalculateSingleEmployee($employeeId);

                        // إنشاء نقطة البداية في المسار الوظيفي (إذا لم تكن موجودة)
                        $employee = Employee::find($employeeId);
                        if ($employee && $employee->job_grade_id && $employee->career_stage_id) {
                            $this->careerTimelineService->createInitialBaseline($employee);
                        }
                    } catch (\Exception $e) {
                        Log::error('خطأ في إعادة حساب موظف', [
                            'employee_id' => $employeeId,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('خطأ في إعادة حساب الموظفين', [
                'employee_ids_count' => count($employeeIds),
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * أسماء أعمدة بديلة → الاسم اللي يتوقعه mapExcelRowToEmployee
     */
    protected array $headerAliases = [
        'استحقاق قديم' => 'أستحقاق قديم',
        // تاريخ التعيين: منه تنحسب سنوات الخدمة (شرط ترفيع الدبلوم الإداري)
        'تاريخ التعيين' => 'المباشرة لأول مرة',
        'تاريخ التعين' => 'المباشرة لأول مرة',
        'التعيين' => 'المباشرة لأول مرة',
        'المباشرة لاول مرة' => 'المباشرة لأول مرة',
        'تاريخ المباشرة' => 'المباشرة لأول مرة',
        'تاريخ المباشرة لأول مرة' => 'المباشرة لأول مرة',
        'تاريخ المباشرة لاول مرة' => 'المباشرة لأول مرة',
        'تاريخ أول مباشرة' => 'المباشرة لأول مرة',
        'تاريخ اول مباشرة' => 'المباشرة لأول مرة',
        'مركز محو الأمية' => 'مركز محو الامية',
        'المركز / المدرسة' => 'مركز محو الامية',
        'المركز/المدرسة' => 'مركز محو الامية',
        'المركز / المدرسه' => 'مركز محو الامية',
        'المدرسة / المركز' => 'مركز محو الامية',
        'المركز' => 'مركز محو الامية',
        'المدرسة' => 'مركز محو الامية',
        // الجنس: 1 بعمود "اناث" = أنثى، فارغ = ذكر
        'إناث' => 'اناث',
        'الاناث' => 'اناث',
        'الإناث' => 'اناث',
        'انثى' => 'اناث',
        'أنثى' => 'اناث',
    ];

    /**
     * توحيد مفاتيح الصف: حذف المسافات الزائدة وتطبيق الأسماء البديلة
     */
    protected function normalizeRowKeys(array $row): array
    {
        $normalized = [];
        foreach ($row as $key => $value) {
            $key = preg_replace('/\s+/u', ' ', trim((string) $key));
            $key = $this->headerAliases[$key] ?? $key;
            $value = is_string($value) ? trim($value) : $value;
            // ما نكتب فوق عمود موجود بالاسم الأصلي، إلا إذا كان فارغ
            // (الخلايا الفارغة توصل null، فعمود بديل فارغ ما يغطي على عمود معبّى)
            if (!array_key_exists($key, $normalized) || ($normalized[$key] === null || $normalized[$key] === '')) {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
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
            // ملف محو الأمية: المكان بعمود "مركز محو الامية" وبأسماء مختصرة (العلوية = مركز العلوية لمحو الأمية)
            'literacy_center_name' => $row['مركز محو الامية'] ?? null,
            // الراتب القديم هو الراتب الاسمي الحالي للموظف
            'nominal_salary' => $row['راتب قديم'] ?? null,
            'job_grade' => $row['الدرجة الوظيفية'] ?? null,
            'new_salary' => $row['راتب جديد'] ?? null, // راتب جديد محتمل (للمعلومات فقط)
            'career_stage' => $row['مرحلة الراتب'] ?? null,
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
            'gender_id' => $this->genderFromFemaleColumn($row),
        ];
    }

    /**
     * عمود "اناث": أي قيمة (1، نعم، ✓) = أنثى، فارغ أو 0 = ذكر.
     * إذا الملف ما بيه العمود: null (ما نغيّر جنس الموظف).
     */
    protected function genderFromFemaleColumn(array $row): ?int
    {
        if (!array_key_exists('اناث', $row)) {
            return null;
        }

        $value = trim((string) $row['اناث']);

        return ($value === '' || $value === '0') ? Gender::MALE : Gender::FEMALE;
    }

    /**
     * البحث عن موظف موجود (محسن باستخدام Cache)
     *
     * @param array $data
     * @return Employee|null
     */
    protected function findExistingEmployee(array $data): ?Employee
    {
        // البحث في الـ Cache أولاً (أسرع بكثير)
        if (!empty($data['job_number'])) {
            $cacheKey = 'job_number_' . $data['job_number'];
            if (isset($this->existingEmployeesCache[$cacheKey])) {
                return $this->existingEmployeesCache[$cacheKey];
            }
        }

        if (!empty($data['full_name'])) {
            $cacheKey = 'full_name_' . $data['full_name'];
            if (isset($this->existingEmployeesCache[$cacheKey])) {
                return $this->existingEmployeesCache[$cacheKey];
            }
        }

        // إذا لم يوجد في الـ Cache، نبحث في قاعدة البيانات (استعلام واحد فقط)
        $employee = null;

        if (!empty($data['job_number']) || !empty($data['full_name'])) {
            $query = Employee::query();

            if (!empty($data['job_number']) && !empty($data['full_name'])) {
                // البحث بالرقم الوظيفي أو الاسم في استعلام واحد
                $query->where('job_number', $data['job_number'])
                      ->orWhere('full_name', $data['full_name']);
            } elseif (!empty($data['job_number'])) {
                $query->where('job_number', $data['job_number']);
            } else {
                $query->where('full_name', $data['full_name']);
            }

            $employee = $query->first();

            // إضافة للـ Cache للاستخدام لاحقاً
            if ($employee) {
                if ($employee->job_number) {
                    $this->existingEmployeesCache['job_number_' . $employee->job_number] = $employee;
                }
                if ($employee->full_name) {
                    $this->existingEmployeesCache['full_name_' . $employee->full_name] = $employee;
                }
            }
        }

        return $employee;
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

        // توليد url_address إذا كان موظفاً جديداً أو إذا كان الموظف الموجود ليس لديه url_address
        if (!$existingEmployee || empty($existingEmployee->url_address)) {
            $prepared['url_address'] = $this->generateRandomUrlAddress();
        }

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

        if (!empty($data['gender_id'])) {
            $prepared['gender_id'] = $data['gender_id'];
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
            // تمرير job_grade إذا كان موجوداً للبحث بدقة أكبر
            $jobGrade = $data['job_grade'] ?? null;
            $salaryMatch = $this->findJobGradeAndStageFromSalary($data['nominal_salary'], $jobGrade);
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
        } elseif (!empty($data['literacy_center_name'])) {
            $facilityId = $this->findLiteracyCenterFacility($data['literacy_center_name']);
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

        // ✅ تواريخ رقمية بفواصل (مع أو بدون أصفار): السنة أولاً = سنة/شهر/يوم، غير ذلك = يوم/شهر/سنة (الصيغة العراقية).
        // قبل كان "1/3/2026" يفشل بالصيغ (لأنها تتوقع 01/03/2026) وينقرأ بالآخر أمريكي (3 كانون الثاني بدل 1 آذار)
        if (preg_match('/^(\d{4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})$/', $excelDate, $m)) {
            [$year, $month, $day] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', $excelDate, $m)) {
            [$day, $month, $year] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        }

        if (isset($year)) {
            if (checkdate($month, $day, $year) && $year >= 1950 && $year <= 2100) {
                return sprintf('%04d-%02d-%02d', $year, $month, $day);
            }

            Log::warning('تاريخ Excel غير صالح', ['excel_value' => $excelDate]);
            return null;
        }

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
     * البحث عن الدرجة والمرحلة من خلال الراتب الاسمي الحالي (محسن باستخدام Cache)
     *
     * @param float $salary الراتب الاسمي الحالي (راتب قديم من Excel)
     * @param string|null $jobGrade اسم الدرجة الوظيفية (اختياري) - لتحسين دقة البحث
     * @return array|null ['job_grade_id' => int, 'career_stage_id' => int]
     */
    protected function findJobGradeAndStageFromSalary($salary, $jobGrade = null): ?array
    {
        if (empty($salary)) {
            return null;
        }

        // تحويل إلى float
        $salary = (float) $salary;
        $salaryKey = (string) $salary;

        // إذا تم تمرير job_grade، نحاول الحصول على job_grade_id
        $jobGradeId = null;
        if (!empty($jobGrade)) {
            $jobGradeId = $this->findOrCreateJobGrade($jobGrade);
        }

        // البحث في الـ Cache أولاً (تطابق دقيق)
        if (isset($this->salaryScalesCache[$salaryKey])) {
            $cachedResult = $this->salaryScalesCache[$salaryKey];
            // إذا كان job_grade_id محدد، نتأكد من التطابق
            if ($jobGradeId === null || $cachedResult['job_grade_id'] == $jobGradeId) {
                return $cachedResult;
            }
        }

        // إذا لم نجد تطابق دقيق، نبحث عن أقرب راتب في الـ Cache (ضمن هامش ±1000)
        $tolerance = 1000;
        $closestMatch = null;
        $closestDiff = PHP_INT_MAX;

        foreach ($this->salaryScalesCache as $cachedSalary => $data) {
            $cachedSalaryFloat = (float) $cachedSalary;
            $diff = abs($cachedSalaryFloat - $salary);

            // إذا كان job_grade_id محدد، نتأكد من التطابق
            if ($jobGradeId !== null && $data['job_grade_id'] != $jobGradeId) {
                continue;
            }

            if ($diff <= $tolerance && $diff < $closestDiff) {
                $closestDiff = $diff;
                $closestMatch = $data;
            }
        }

        if ($closestMatch) {
            return $closestMatch;
        }

        // إذا لم يوجد في الـ Cache، نبحث في قاعدة البيانات (حالة نادرة)
        $query = Salary_Scale::where('salary', $salary);

        // إضافة شرط job_grade_id إذا كان متاحاً
        if ($jobGradeId !== null) {
            $query->where('job_grade_id', $jobGradeId);
        }

        $salaryScale = $query->first();

        if ($salaryScale) {
            $result = [
                'job_grade_id' => $salaryScale->job_grade_id,
                'career_stage_id' => $salaryScale->career_stage_id,
            ];
            $this->salaryScalesCache[$salaryKey] = $result;
            return $result;
        }

        // لم نجد تطابق
        Log::warning('لم يتم العثور على راتب مطابق في سلم الرواتب', [
            'salary' => $salary,
            'job_grade' => $jobGrade,
            'job_grade_id' => $jobGradeId,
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
     * البحث عن أو إنشاء درجة وظيفية (مع cache)
     */
    protected function findOrCreateJobGrade($gradeNumber): ?int
    {
        if (empty($gradeNumber)) {
            return null;
        }

        // التحقق من الـ cache أولاً
        if (isset($this->jobGradesCache[$gradeNumber])) {
            return $this->jobGradesCache[$gradeNumber];
        }

        // البحث عن الدرجة
        $jobGrade = \App\Models\Basic\Employee\Job_Grade::where('job_grade', $gradeNumber)->first();

        if ($jobGrade) {
            $this->jobGradesCache[$gradeNumber] = $jobGrade->id;
            return $jobGrade->id;
        }

        // إنشاء درجة جديدة
        try {
            $newJobGrade = \App\Models\Basic\Employee\Job_Grade::create([
                'job_grade' => $gradeNumber,
            ]);

            $this->jobGradesCache[$gradeNumber] = $newJobGrade->id;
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
     * البحث عن أو إنشاء مرحلة راتب (مع cache)
     */
    protected function findOrCreateCareerStage($stageNumber): ?int
    {
        if (empty($stageNumber)) {
            return null;
        }

        // التحقق من الـ cache أولاً
        if (isset($this->careerStagesCache[$stageNumber])) {
            return $this->careerStagesCache[$stageNumber];
        }

        // البحث عن المرحلة
        $careerStage = \App\Models\Basic\Employee\Career_Stage::where('career_stage', $stageNumber)->first();

        if ($careerStage) {
            $this->careerStagesCache[$stageNumber] = $careerStage->id;
            return $careerStage->id;
        }

        // إنشاء مرحلة جديدة
        try {
            $newCareerStage = \App\Models\Basic\Employee\Career_Stage::create([
                'career_stage' => $stageNumber,
            ]);

            $this->careerStagesCache[$stageNumber] = $newCareerStage->id;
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
     * البحث الذكي عن عنوان وظيفي موجود (مع cache)
     * يبحث بناءً على الدرجة الوظيفية والاختصارات
     */
    /**
     * عنوان قديم (بعد normalizeTitleForMatch) ← عنوان بنفس السلّم الجديد.
     * سلّم موظف الخدمة تغيّر 2026-11-26 (migration 2026_11_26_000002): "معاون خدمة اقدم" و"رئيس معاون خدمة اقدم" ما موجودة.
     */
    private const RETIRED_TITLES = [
        'معاون خدمة اقدم' => 'موظف خدمات',
        'رئيس معاون خدمة اقدم' => 'موظف خدمات',
    ];

    protected function findOrCreateJobTitle(string $titleName, ?int $jobGradeId = null): ?int
    {
        if (empty($titleName)) {
            return null;
        }

        $titleName = preg_replace('/\s+/u', ' ', trim($titleName));

        $cacheKey = $titleName . '_' . ($jobGradeId ?? 'null');
        if (array_key_exists($cacheKey, $this->jobTitlesCache)) {
            return $this->jobTitlesCache[$cacheKey];
        }

        // ⚠️ بدون مطابقة جزئية: قبل كانت "سائق اقدم" تنربط بـ "امين صندوق اقدم" لأن كلمة "اقدم" تطابق.
        // العنوان يحدد العنوان التالي بالترفيع، فالأفضل يبقى فارغ ويتصحح يدوياً من عنوان غلط.

        // 1. مسار المعلمين: العنوان ينحسب من المسار + الدرجة (الرقم بالملف ممكن يكون قديم بعد ترفيع)
        $teacherTitle = $this->resolveTeacherTitleName($titleName, $jobGradeId);
        if ($teacherTitle) {
            $id = \App\Models\Basic\Employee\Job_Title::where('job_title', $teacherTitle)
                ->where('job_grade_id', $jobGradeId)
                ->value('id');

            if ($id) {
                return $this->jobTitlesCache[$cacheKey] = $id;
            }
        }

        // 2. مطابقة كاملة بعد فك الاختصارات وتوحيد المسافات والألف (أ/إ/آ = ا)، ونفضّل نفس الدرجة
        $wanted = $this->normalizeTitleForMatch($this->expandTitleAbbreviations($titleName));
        // عناوين قديمة انشالت من النظام (الملفات بعدها تستعملها): تنربط بالسلّم الجديد، والدرجة تحدد العنوان بالخطوة 3
        $wanted = self::RETIRED_TITLES[$wanted] ?? $wanted;
        $candidates = \App\Models\Basic\Employee\Job_Title::query()
            ->get(['id', 'job_title', 'job_grade_id', 'next_job_title_id'])
            ->filter(fn ($t) => $this->normalizeTitleForMatch($t->job_title) === $wanted);

        $match = $candidates->firstWhere('job_grade_id', $jobGradeId) ?? $candidates->first();

        // ✅ الاسم مطابق بس بدرجة ثانية: نمشي بنفس السلّم (next_job_title_id) لحد درجة الموظف.
        // مثال: "م.خ.اقدم" بالدرجة 8 → "معاون خدمة اقدم" (7) ينزل خطوة لـ "موظف خدمات" (8)
        if ($match && $jobGradeId && (int) $match->job_grade_id !== (int) $jobGradeId) {
            $onLadder = $this->walkTitleLadderToGrade($match, (int) $jobGradeId);

            Log::warning('عنوان وظيفي مطابق لكن بدرجة مختلفة', [
                'job_title' => $titleName,
                'employee_grade' => $jobGradeId,
                'title_grade' => $match->job_grade_id,
                'resolved_on_ladder' => $onLadder?->job_title,
            ]);

            $match = $onLadder ?? $match;
        }

        if (!$match) {
            Log::warning('لم يتم العثور على عنوان وظيفي مطابق', [
                'job_title' => $titleName,
                'job_grade_id' => $jobGradeId,
            ]);
        }

        return $this->jobTitlesCache[$cacheKey] = $match?->id;
    }

    /**
     * يمشي بسلّم العناوين (next_job_title_id) من عنوان معيّن لحد عنوان بالدرجة المطلوبة.
     * الدرجة الأعلى = رقم أصغر: للأمام (ترفيع) إذا الموظف أعلى من العنوان، وللخلف إذا أدنى.
     */
    protected function walkTitleLadderToGrade($title, int $targetGrade)
    {
        $current = $title;

        for ($steps = 0; $steps < 12 && $current; $steps++) {
            if ((int) $current->job_grade_id === $targetGrade) {
                return $current;
            }

            $current = (int) $current->job_grade_id > $targetGrade
                // الموظف أعلى من العنوان (العنوان قديم بعد ترفيع): العنوان التالي
                ? ($current->next_job_title_id
                    ? \App\Models\Basic\Employee\Job_Title::find($current->next_job_title_id, ['id', 'job_title', 'job_grade_id', 'next_job_title_id'])
                    : null)
                // الموظف أدنى من العنوان: العنوان اللي يؤدي لهذا العنوان
                : \App\Models\Basic\Employee\Job_Title::where('next_job_title_id', $current->id)
                    ->first(['id', 'job_title', 'job_grade_id', 'next_job_title_id']);
        }

        return null;
    }

    /**
     * "معلم 2" أو "معلم جامعي ثالث" + الدرجة → اسم العنوان الصحيح حسب الدرجة (مثلاً "معلم أول" للدرجة 4)
     */
    protected function resolveTeacherTitleName(string $titleName, ?int $jobGradeId): ?string
    {
        // نفس سلّم TeacherJobTitlesSeeder ("معلم" ينتهي بالدرجة 2، و"معلم جامعي" بالدرجة 1)
        $ranksByGrade = [8 => 'خامس', 7 => 'رابع', 6 => 'ثالث', 5 => 'ثاني', 4 => 'أول', 3 => 'أقدم', 2 => 'أقدم ثاني', 1 => 'أقدم أول'];

        if (!$jobGradeId || !isset($ranksByGrade[$jobGradeId])) {
            return null;
        }

        if (!preg_match('/^(معلم(?: جامعي)?)(?:\s+\S+)?$/u', $titleName, $m)) {
            return null;
        }

        return $m[1] . ' ' . $ranksByGrade[$jobGradeId];
    }

    /**
     * فك اختصارات العناوين بالملفات: "م.خ.اقدم" → "معاون خدمة اقدم"، "م. ر.حراس" → "معاون رئيس حراس"،
     * "م.مدير حسابات" → "معاون مدير حسابات". (معتمدة من المستخدم 2026-11-17)
     */
    protected function expandTitleAbbreviations(string $title): string
    {
        $title = preg_replace('/\s*\.\s*/u', '.', trim($title));

        if (!str_starts_with($title, 'م.')) {
            return $title;
        }

        $title = preg_replace(['/^م\.ر\./u', '/^م\.خ\./u', '/^م\./u'], ['معاون رئيس ', 'معاون خدمة ', 'معاون '], $title);

        return preg_replace('/\s+/u', ' ', trim($title));
    }

    protected function normalizeTitleForMatch(string $title): string
    {
        $title = preg_replace('/\s+/u', ' ', trim($title));

        return str_replace(['أ', 'إ', 'آ'], 'ا', $title);
    }

    /**
     * توحيد اسم منشأة للمقارنة: المسافات، أ/إ/آ = ا، ة = ه، ى = ي
     */
    protected function normalizeFacilityName(string $name): string
    {
        $name = preg_replace('/\s+/u', ' ', trim($name));
        return str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], $name);
    }

    /**
     * مكان العمل من عمود "مركز محو الامية" (اسم مختصر).
     * عمود "مركز محو الامية" أو "المركز / المدرسة". "مدرسة X" تبدأ بالمدرسة، والباقي بالمركز:
     * "مركز X لمحو الأمية" ← الاسم نفسه ← "مدرسة X للتعليم المسرع" ← "X للتعليم المسرع" ← منشأة وحيدة تحتوي الاسم.
     * ما ينشئ منشأة جديدة: إذا ما انطابق أو انطابق على أكثر من وحدة، يبقى فارغ مع تحذير.
     */
    protected function findLiteracyCenterFacility(string $name): ?int
    {
        $key = $this->normalizeFacilityName($name);
        if ($key === '') {
            return null;
        }

        $byName = [];
        foreach ($this->facilitiesCache as $facilityName => $id) {
            $byName[$this->normalizeFacilityName((string) $facilityName)][] = $id;
        }

        $base = preg_replace('/^(مركز|مدرسه) /u', '', $key);
        $candidates = str_starts_with($key, 'مدرسه ')
            ? [$key, "مدرسه {$base} للتعليم المسرع", "{$base} للتعليم المسرع", "مركز {$base} لمحو الاميه"]
            : ["مركز {$base} لمحو الاميه", $key, "مدرسه {$base} للتعليم المسرع", "{$base} للتعليم المسرع"];
        foreach ($candidates as $candidate) {
            if (isset($byName[$candidate]) && count($byName[$candidate]) === 1) {
                return $byName[$candidate][0];
            }
        }

        $matches = [];
        foreach ($byName as $facilityName => $ids) {
            if (mb_strpos($facilityName, $key) !== false) {
                array_push($matches, ...$ids);
            }
        }
        if (count($matches) === 1) {
            return $matches[0];
        }

        Log::warning('مكان العمل (مركز محو الامية) ما انطابق مع منشأة', [
            'name' => $name,
            'candidates' => count($matches),
        ]);
        return null;
    }

    /**
     * البحث عن أو إنشاء منشأة (مع cache)
     */
    protected function findOrCreateFacility(string $facilityName): ?int
    {
        if (empty($facilityName)) {
            return null;
        }

        // تنظيف النص
        $facilityName = trim($facilityName);

        // التحقق من الـ cache أولاً
        if (isset($this->facilitiesCache[$facilityName])) {
            return $this->facilitiesCache[$facilityName];
        }

        // البحث عن المنشأة (بحث دقيق)
        $facility = \App\Models\Basic\Facility\Facility::where('name', $facilityName)->first();

        if ($facility) {
            $this->facilitiesCache[$facilityName] = $facility->id;
            return $facility->id;
        }

        // محاولة بحث تقريبي (LIKE)
        $facility = \App\Models\Basic\Facility\Facility::where('name', 'LIKE', '%' . $facilityName . '%')
            ->orWhere('name', 'LIKE', $facilityName . '%')
            ->first();

        if ($facility) {
            $this->facilitiesCache[$facilityName] = $facility->id;
            return $facility->id;
        }

        // إنشاء منشأة جديدة
        try {
            $newFacility = \App\Models\Basic\Facility\Facility::create([
                'name' => $facilityName,
                'url_address' => Str::slug($facilityName) . '-' . time(),
            ]);

            $this->facilitiesCache[$facilityName] = $newFacility->id;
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
                $this->markLetterUsedBeforeImport($employee, $letterData);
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
     * التنسيقات المدعومة: "3300في2025/3/1 10832في2025/2/27" أو "(7211 في 1/3/2026) (4016 في 22/4/2026)"
     * التاريخ بالصيغة العراقية يوم/شهر/سنة، أو سنة/شهر/يوم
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

        // رقم الكتاب ثم "في" ثم التاريخ، مع أقواس ومسافات اختيارية:
        //   "3300في2025/3/1"   "(7211 في 1/3/2026)"   "(11115 )في 10/3/2026"
        // ⚠️ الكتاب بدون تاريخ ما ينضاف (قبل كان ينأرخ بتاريخ اليوم، فيعطي قدم من تاريخ غلط)
        preg_match_all(
            '/(\d+)\s*\)?\s*في\s*(\d{1,4}[\/\-.]\d{1,2}[\/\-.]\d{1,4})/u',
            $text,
            $matches,
            PREG_SET_ORDER
        );

        foreach ($matches as [, $number, $date]) {
            $parsedDate = $this->parseExcelDate($date);

            if ($parsedDate) {
                $letters[] = [
                    'letter_number' => $number,
                    'letter_date' => $parsedDate,
                    'category' => 'regular', // افتراضي
                ];
            } else {
                Log::warning('تاريخ كتاب شكر غير مفهوم', ['letter_number' => $number, 'date' => $date]);
            }
        }

        return $letters;
    }

    /**
     * كتاب بالملف تاريخه قبل بداية المرحلة الحالية = انصرف أصلاً بالاستحقاق اللي وصّل لهذي المرحلة
     * (تاريخ المرحلة بالملف محسوب بيه). نسجّله مستعمل "قبل الاستيراد" حتى ما ينحسب مرتين
     * (مثلاً زر "تطبيق على حدث سابق" لكتاب الشكر المتأخر).
     * used_for = pre_import و months_credited = 0: ما يغيّر أي تاريخ، ولا ينحسب لترفيع الدرجة.
     */
    protected function markLetterUsedBeforeImport(Employee $employee, array $letterData): void
    {
        if (!$employee->career_stage_date
            || !\Carbon\Carbon::parse($letterData['letter_date'])->lt(\Carbon\Carbon::parse($employee->career_stage_date))) {
            return;
        }

        $letterId = AppreciationLetter::where('letter_number', $letterData['letter_number'])
            ->whereDate('letter_date', $letterData['letter_date'])
            ->value('id');

        if (!$letterId || AppreciationLetterUsage::where('appreciation_letter_id', $letterId)->where('employee_id', $employee->id)->exists()) {
            return;
        }

        AppreciationLetterUsage::create([
            'appreciation_letter_id' => $letterId,
            'employee_id' => $employee->id,
            'used_for' => 'pre_import',
            'used_date' => \Carbon\Carbon::parse($employee->career_stage_date)->toDateString(),
            'year' => \Carbon\Carbon::parse($letterData['letter_date'])->year,
            'used_at_grade' => $employee->job_grade_id,
            'used_at_stage' => $employee->career_stage_id,
            'months_credited' => 0,
            'selected_by_user' => false,
        ]);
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
     * تحليل الملاحظات لتحديد حالة الموظف (محسن باستخدام Cache)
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
                    return $this->getEmployeeStatusIdFromCache('متوفي');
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
                    return $this->getEmployeeStatusIdFromCache('مجاز');
                }
            }

            // 3. فحص حالة "متقاعد"
            $retiredKeywords = ['متقاعد', 'تقاعد', 'احالة على التقاعد', 'إحالة على التقاعد'];
            foreach ($retiredKeywords as $keyword) {
                if (mb_stripos($notes, $keyword) !== false) {
                    return $this->getEmployeeStatusIdFromCache('متقاعد');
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
                        return $this->getEmployeeStatusIdFromCache('منقول');
                    }
                }
            }
        }

        // إذا لم يتم العثور على حالة محددة، نرجع حالة "مستمر بالوظيفة" كحالة افتراضية
        return $this->getEmployeeStatusIdFromCache('مستمر بالوظيفة');
    }

    /**
     * الحصول على معرف حالة الموظف من الـ Cache
     *
     * @param string $statusName
     * @return int|null
     */
    protected function getEmployeeStatusIdFromCache(string $statusName): ?int
    {
        // البحث في الـ Cache أولاً
        if (isset($this->employeeStatusesCache[$statusName])) {
            return $this->employeeStatusesCache[$statusName];
        }

        // إذا لم يوجد في الـ Cache، نبحث في قاعدة البيانات (حالة نادرة)
        $status = \App\Models\Basic\Employee\Employee_Status::where('employee_status', $statusName)->first();
        if ($status) {
            $this->employeeStatusesCache[$statusName] = $status->id;
            return $status->id;
        }

        return null;
    }

    /**
     * الحصول على نوع الإجازة من الـ Cache
     *
     * @param string $leaveTypeName
     * @return object|null
     */
    protected function getLeaveTypeFromCache(string $leaveTypeName)
    {
        // البحث في الـ Cache أولاً
        if (isset($this->leaveTypesCache[$leaveTypeName])) {
            return $this->leaveTypesCache[$leaveTypeName];
        }

        // إذا لم يوجد في الـ Cache، نبحث في قاعدة البيانات (حالة نادرة)
        $leaveType = \App\Models\HR\LeaveType::where('name', $leaveTypeName)->first();
        if ($leaveType) {
            $this->leaveTypesCache[$leaveTypeName] = $leaveType;
            return $leaveType;
        }

        return null;
    }

    /**
     * الحصول على نوع العقوبة من الـ Cache
     *
     * @param string $penaltyTypeName
     * @return object|null
     */
    protected function getPenaltyTypeFromCache(string $penaltyTypeName)
    {
        // البحث في الـ Cache أولاً
        if (isset($this->penaltyTypesCache[$penaltyTypeName])) {
            return $this->penaltyTypesCache[$penaltyTypeName];
        }

        // إذا لم يوجد في الـ Cache، نبحث في قاعدة البيانات (حالة نادرة)
        $penaltyType = \App\Models\HR\PenaltyType::where('penalty_name', $penaltyTypeName)->first();
        if ($penaltyType) {
            $this->penaltyTypesCache[$penaltyTypeName] = $penaltyType;
            return $penaltyType;
        }

        return null;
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
     * البحث عن شهادة دراسية موجودة (مع cache)
     *
     * @param string $achievementName
     * @return int|null
     */
    protected function findOrCreateAcademicAchievement(string $achievementName): ?int
    {
        if (empty($achievementName)) {
            return null;
        }

        // استخراج اسم الشهادة المعياري
        $normalizedName = $this->normalizeAcademicAchievement($achievementName);

        if (empty($normalizedName)) {
            return null;
        }

        // التحقق من الـ cache أولاً
        if (isset($this->academicAchievementsCache[$normalizedName])) {
            return $this->academicAchievementsCache[$normalizedName];
        }

        // البحث عن الشهادة (بحث دقيق)
        $achievement = Academic_Achievement::where('academic_achievement', $normalizedName)->first();

        if ($achievement) {
            $this->academicAchievementsCache[$normalizedName] = $achievement->id;
            return $achievement->id;
        }

        return null;
    }

    /**
     * تطبيع اسم الشهادة الدراسية واستخراج الشهادة المعيارية
     *
     * @param string $rawText النص الخام من حقل الشهادة
     * @return string|null اسم الشهادة المعياري أو null
     */
    protected function normalizeAcademicAchievement(string $rawText): ?string
    {
        // تنظيف النص
        $text = trim($rawText);

        // إزالة علامات الاقتباس والأسطر الجديدة
        $text = str_replace(['"', "\r", "\n"], ' ', $text);

        // تحويل المسافات المتعددة إلى مسافة واحدة
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text);

        if (empty($text)) {
            return null;
        }

        // أخذ أول جزء قبل السلاش (/) أو الفاصل
        // مثال: "ماجستير/محاسبة" → "ماجستير"
        // مثال: "بكالوريوس / ادارة اعمال" → "بكالوريوس"
        $parts = preg_split('/[\/\\\\]/', $text);
        $mainPart = trim($parts[0] ?? $text);

        // إذا كان الجزء الأول فارغًا أو تخصص فقط، جرب الجزء الثاني
        if (empty($mainPart) || $this->isSpecializationOnly($mainPart)) {
            $mainPart = trim($parts[1] ?? $mainPart);
        }

        // إزالة "ال" التعريف من البداية
        $mainPart = preg_replace('/^ال/', '', $mainPart);

        // إزالة الكلمات الإضافية في النهاية
        $mainPart = preg_replace('/\s+(بعد التعيين|وقف|شيعي|سني|اسلامي|مهني|تجارة|صناعي|زراعي|فني|تقني).*$/iu', '', $mainPart);

        // تحويل النص إلى صيغة معيارية
        $mainPart = trim($mainPart);

        // خريطة الأنماط إلى الشهادات المعيارية
        $patterns = [
            // دكتوراه
            'دكتوراه' => 'دكتوراه',
            'دكتوراة' => 'دكتوراه',

            // ماجستير
            'ماجستير' => 'ماجستير',
            'ماجيستير' => 'ماجستير',

            // دبلوم عالي
            'دبلوم عالي' => 'دبلوم عالي',

            // بكالوريوس
            'بكالوريوس' => 'بكلوريوس',
            'بكلوريوس' => 'بكلوريوس',
            'البكالوريوس' => 'بكلوريوس',
            'البكلوريوس' => 'بكلوريوس',
            'بكالريوس' => 'بكلوريوس',
            'ادارة واقتصاد' => 'بكلوريوس',
            'ادارة اعمال' => 'بكلوريوس',
            'اداب' => 'بكلوريوس',
            'علوم' => 'بكلوريوس',
            'تربية' => 'بكلوريوس',
            'محاسبة' => 'بكلوريوس',
            'قانون' => 'بكلوريوس',

            // دبلوم
            'دبلوم' => 'دبلوم',
            'معهد تقني' => 'دبلوم',
            'معهد' => 'دبلوم',
            'دبلوم تقني' => 'دبلوم',
            'دبلوم فني' => 'دبلوم',
            'معهد تكنولوجي' => 'دبلوم',

            // اعدادية
            'اعدادية' => 'اعدادية',
            'الاعدادية' => 'اعدادية',

            // متوسطة
            'متوسطة' => 'متوسطة',
            'المتوسطة' => 'متوسطة',

            // ابتدائية
            'ابتدائية' => 'ابتدائية',
            'الابتدائية' => 'ابتدائية',
            'الابتداية' => 'ابتدائية',

            // محو الامية
            'محو' => 'محو الامية',
            'محو أمية' => 'محو الامية',
            'محو امية' => 'محو الامية',
            'محو الأمية' => 'محو الامية',
            'محو الامية' => 'محو الامية',

            // بدون شهادة
            'بدون شهادة' => 'بدون شهادة',
            'بدون شهاده' => 'بدون شهادة',
        ];

        // البحث في الخريطة (بحث دقيق أولاً)
        $lowerPart = mb_strtolower($mainPart, 'UTF-8');
        foreach ($patterns as $pattern => $standard) {
            if ($lowerPart === mb_strtolower($pattern, 'UTF-8')) {
                return $standard;
            }
        }

        // بحث تقريبي (يبدأ بـ)
        foreach ($patterns as $pattern => $standard) {
            if (mb_strpos($lowerPart, mb_strtolower($pattern, 'UTF-8')) === 0) {
                return $standard;
            }
        }

        // بحث تقريبي (يحتوي على) - مع ترتيب الأولوية
        $priorityOrder = [
            'دكتوراه', 'دكتوراة',
            'ماجستير', 'ماجيستير',
            'دبلوم عالي',
            'بكالوريوس', 'بكلوريوس', 'البكالوريوس',
            'دبلوم تقني', 'دبلوم فني', 'دبلوم',
            'معهد تقني', 'معهد تكنولوجي', 'معهد',
            'اعدادية', 'الاعدادية',
            'متوسطة', 'المتوسطة',
            'ابتدائية', 'الابتدائية', 'الابتداية',
            'محو', 'بدون شهادة', 'بدون شهاده',
        ];

        foreach ($priorityOrder as $pattern) {
            if (mb_strpos($lowerPart, mb_strtolower($pattern, 'UTF-8')) !== false) {
                return $patterns[$pattern];
            }
        }

        // إذا لم نجد تطابق، نرجع null
        return null;
    }

    /**
     * التحقق مما إذا كان النص تخصصًا فقط وليس شهادة
     *
     * @param string $text
     * @return bool
     */
    protected function isSpecializationOnly(string $text): bool
    {
        $specializations = [
            'محاسبة', 'ادارة اعمال', 'اقتصاد', 'قانون', 'حاسبات', 'حاسوب',
            'كهرباء', 'ميكانيك', 'مدني', 'معماري', 'كيمياء', 'فيزياء',
            'رياضيات', 'لغة عربية', 'لغة انكليزية', 'انكليزي', 'جغرافية',
            'تاريخ', 'فلسفة', 'علم نفس', 'اجتماع', 'سكرتارية', 'مساحة',
            'زراعة', 'طب', 'صيدلة', 'تمريض', 'هندسة', 'علوم'
        ];

        $lowerText = mb_strtolower(trim($text), 'UTF-8');

        foreach ($specializations as $spec) {
            if ($lowerText === mb_strtolower($spec, 'UTF-8')) {
                return true;
            }
        }

        return false;
    }

    /**
     * معالجة الإجازات للموظف من الملاحظات
     * ✅ محدّث: يمرر تاريخ دخول المرحلة كبديل عند عدم وجود تاريخ أمر أو انفكاك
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

        $combinedNotes = !empty($allNotes) ? implode(' | ', $allNotes) : '';

        // ✅ تاريخ دخول المرحلة كبديل (الملاحظة الثانية من المستخدم)
        $fallbackDate = $data['career_stage_date'] ?? null;

        try {
            // تحليل الملاحظات للبحث عن الإجازات
            $leaves = $this->parseLeaves($combinedNotes);

            // إذا لم نجد تفاصيل إجازة كاملة ولكن الملاحظات تحتوي على كلمة "اجازة" أو "إجازة"
            // وحقل العقوبات يحتوي على رقم، فهذا يعني إجازة بتأخير
            if (empty($leaves) && !empty($combinedNotes)) {
                $hasLeaveKeyword = (mb_stripos($combinedNotes, 'اجازة') !== false ||
                                   mb_stripos($combinedNotes, 'إجازة') !== false ||
                                   mb_stripos($combinedNotes, 'مجاز') !== false);

                if ($hasLeaveKeyword && !empty($data['penalties'])) {
                    $penaltyMonths = $this->extractPenaltyMonths($data['penalties']);

                    if ($penaltyMonths > 0) {
                        // إنشاء إجازة بناءً على الملاحظات والعقوبات
                        $leaves[] = [
                            'leave_type_name' => 'إجازة بدون راتب (فترة معينة)',
                            'start_date' => null,
                            'end_date' => null,
                            'release_date' => $fallbackDate,
                            'release_order_number' => null,
                            'needs_fallback_date' => true,
                            'notes' => "إجازة مستنتجة من الملاحظات وحقل العقوبات ({$penaltyMonths} شهر تأخير)",
                        ];
                    }
                }
            }

            if (empty($leaves)) {
                return;
            }

            // ✅ ترتيب الإجازات حسب تاريخ الانفكاك (الأقدم أولاً)
            usort($leaves, function ($a, $b) {
                $dateA = $a['release_date'] ?? $a['order_date'] ?? '9999-12-31';
                $dateB = $b['release_date'] ?? $b['order_date'] ?? '9999-12-31';
                return strcmp($dateA, $dateB);
            });

            // ✅ تحديد حالة كل إجازة بناءً على وجود إجازة لاحقة
            // إذا وجدت إجازة لاحقة → الإجازة السابقة منتهية (completed)
            // تاريخ المباشرة للإجازة السابقة = تاريخ انفكاك الإجازة اللاحقة
            $leavesCount = count($leaves);
            for ($i = 0; $i < $leavesCount; $i++) {
                $isLastLeave = ($i === $leavesCount - 1);

                if (!$isLastLeave) {
                    // ليست آخر إجازة → منتهية
                    // تاريخ المباشرة = تاريخ انفكاك الإجازة التالية
                    $nextLeave = $leaves[$i + 1];
                    $leaves[$i]['resume_date'] = $leaves[$i]['resume_date']
                        ?? $nextLeave['release_date']
                        ?? $nextLeave['order_date'];
                    $leaves[$i]['is_completed_by_next_leave'] = true;
                }
            }

            // إنشاء سجلات الإجازات
            foreach ($leaves as $leaveData) {
                $this->createOrUpdateLeave($employee, $leaveData, $fallbackDate);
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
     * يدعم إجازات متعددة في نفس النص مفصولة بـ "/" أو "و"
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

        // تقسيم النص إلى أجزاء منفصلة لكل إجازة محتملة
        // الفاصل يمكن أن يكون "/" أو "و" في بداية الجملة
        $segments = $this->splitNotesIntoSegments($notes);

        foreach ($segments as $segment) {
            $segment = trim($segment);
            if (empty($segment)) {
                continue;
            }

            // تحليل كل جزء على حدة
            $leaveData = $this->parseLeaveSegment($segment);
            if ($leaveData) {
                $leaves[] = $leaveData;
            }
        }

        return $leaves;
    }

    /**
     * تقسيم النص إلى أجزاء منفصلة لكل إجازة أو عقوبة
     * يتجنب تقسيم التواريخ التي تستخدم "/" كفاصل
     * ✅ محدّث: يربط تاريخ المباشرة بالإجازة السابقة إذا كان منفصلاً
     *
     * @param string $notes
     * @return array
     */
    protected function splitNotesIntoSegments(string $notes): array
    {
        // أولاً: استبدال "/" في التواريخ بعلامة مؤقتة
        // نمط التاريخ: YYYY/M/D أو D/M/YYYY
        $notes = preg_replace_callback('/(\d{1,4})\/(\d{1,2})\/(\d{1,4})/u', function ($matches) {
            return $matches[1] . '###DATE_SEP###' . $matches[2] . '###DATE_SEP###' . $matches[3];
        }, $notes);

        // ✅ تقسيم على الفواصل المختلفة:
        // 1. "//" أو "/" مع مسافات حولها (فاصل بين الجمل)
        // 2. "وايضا" أو "و ايضا" أو "و أيضا" متبوعة بكلمة إجازة
        // 3. "و " متبوعة مباشرة بكلمة إجازة أو عقوبة
        $segments = preg_split('/\s*\/\/\s*|\s*\/\s*|(?:وايضا|و\s*ايضا|و\s*أيضا)\s+(?=اجازة|إجازة|اجازه)|\s+و\s+(?=اجازة|إجازة|اجازه|عقوبة)/u', $notes);

        // إعادة "/" في التواريخ
        $segments = array_map(function ($segment) {
            return str_replace('###DATE_SEP###', '/', $segment);
        }, $segments);

        // ✅ معالجة الأجزاء التي تبدأ بـ "باشر" وليست إجازة - ربطها بالإجازة السابقة
        $mergedSegments = [];
        $lastLeaveIndex = -1;

        foreach ($segments as $index => $segment) {
            $segment = trim($segment);
            if (empty($segment)) {
                continue;
            }

            // التحقق إذا كان الجزء يبدأ بـ "باشر" أو "وباشر"
            $startsWithResume = preg_match('/^(?:و)?باشر/u', $segment);
            $hasLeaveKeyword = (mb_stripos($segment, 'اجازة') !== false || mb_stripos($segment, 'إجازة') !== false || mb_stripos($segment, 'اجازه') !== false);

            if ($startsWithResume && !$hasLeaveKeyword && $lastLeaveIndex >= 0) {
                // ✅ ربط هذا الجزء بالإجازة السابقة
                $mergedSegments[$lastLeaveIndex] .= ' ' . $segment;
            } else {
                $mergedSegments[] = $segment;
                // تحديث مؤشر آخر إجازة
                if ($hasLeaveKeyword) {
                    $lastLeaveIndex = count($mergedSegments) - 1;
                }
            }
        }

        return $mergedSegments;
    }

    /**
     * تحليل جزء واحد من الملاحظات للبحث عن إجازة
     * ✅ محدّث: يدعم أنماط متعددة ومتنوعة من النصوص
     *
     * @param string $segment
     * @return array|null
     */
    protected function parseLeaveSegment(string $segment): ?array
    {
        // ✅ تجاهل الأجزاء التي لا تحتوي على إجازة
        // يدعم: اجازة، إجازة، اجازه (بالهاء)، مجاز، مجازة
        $hasLeaveKeyword = (
            mb_stripos($segment, 'اجازة') !== false ||
            mb_stripos($segment, 'إجازة') !== false ||
            mb_stripos($segment, 'اجازه') !== false ||  // بالهاء
            mb_stripos($segment, 'مجاز') !== false ||
            mb_stripos($segment, 'مجازة') !== false
        );

        if (!$hasLeaveKeyword) {
            return null;
        }

        $leaveTypeName = null;
        $years = 0;
        $orderNumber = null;
        $orderDate = null;
        $releaseDate = null;
        $resumeDate = null;
        $isCut = false; // ✅ هل تم قطع الإجازة

        // ✅ التحقق من أن الإجازة تم قطعها
        if (mb_stripos($segment, 'قطع') !== false || mb_stripos($segment, 'وتم قطعها') !== false) {
            $isCut = true;
        }

        // ✅ نمط 1: "اجازة بدون راتب X سنة" (الرقم بعد "راتب")
        // مثال: اجازة بدون راتب 2 سنة
        if (preg_match('/(اجازة|إجازة|اجازه)\s*(?:بدون راتب|براتب اسمي|براتب)\s*(\d+)\s*(سنة|سنوات)/u', $segment, $matches)) {
            $years = (int) $matches[2];
        }
        // ✅ نمط 2: "اجازة [ثانية/ثالثة] X سنة/سنوات" أو "مجاز X سنوات"
        // مثال: اجازة ثانية 5 سنوات، مجاز 5 سنوات
        elseif (preg_match('/(اجازة|إجازة|اجازه|مجاز|مجازة)\s*(?:ثانية|ثالثة|رابعة|خامسة)?\s*(\d+)\s*(سنة|سنوات)/u', $segment, $matches)) {
            $years = (int) $matches[2];
        }
        // ✅ نمط 3: "لديه/لديها اجازة X سنة/سنوات"
        // مثال: لديها اجازه سنة بدون راتب
        elseif (preg_match('/(?:لديه|لديها)\s*(اجازة|إجازة|اجازه)\s*(?:ثانية|ثالثة|رابعة|خامسة)?\s*(\d+)?\s*(سنة|سنوات)/u', $segment, $matches)) {
            $years = !empty($matches[2]) ? (int) $matches[2] : 1;
        }
        // ✅ نمط 4: "اجازة سنة" (بدون رقم = 1 سنة)
        // مثال: واجازة سنة بدون راتب
        elseif (preg_match('/(اجازة|إجازة|اجازه)\s*(سنة)\s*(بدون راتب|براتب|براتب اسمي)?/u', $segment, $matches)) {
            $years = 1;
        }

        // ✅ إذا لم نجد نمط السنوات، نبحث عن أنواع محددة بالكلمات
        if ($years === 0) {
            if (mb_stripos($segment, 'خمس سنوات') !== false || mb_stripos($segment, '5 سنوات') !== false) {
                $years = 5;
            } elseif (mb_stripos($segment, 'اربع سنوات') !== false || mb_stripos($segment, 'أربع سنوات') !== false || mb_stripos($segment, '4 سنوات') !== false) {
                $years = 4;
            } elseif (mb_stripos($segment, 'ثلاث سنوات') !== false || mb_stripos($segment, '3 سنوات') !== false) {
                $years = 3;
            } elseif (mb_stripos($segment, 'سنتين') !== false || mb_stripos($segment, 'سنتان') !== false || mb_stripos($segment, '2 سنة') !== false) {
                $years = 2;
            } elseif (mb_stripos($segment, 'سنة') !== false) {
                $years = 1;
            }
        }

        // ✅ تحديد نوع الإجازة - فقط الأنواع الموجودة في قاعدة البيانات:
        // 1. إجازة الخمس سنوات (affects_service: both)
        // 2. إجازة سنة بدون راتب (affects_service: both)
        // 3. إجازة براتب (affects_service: none)
        // 4. إجازة دراسية (affects_service: none)
        // 5. إجازة مرضية (affects_service: none)
        // 6. اجازة 4 سنوات براتب اسمي (affects_service: both)

        $hasWithSalary = (mb_stripos($segment, 'براتب') !== false);
        $hasWithoutSalary = (mb_stripos($segment, 'بدون راتب') !== false);
        $hasNominalSalary = (mb_stripos($segment, 'براتب اسمي') !== false);

        // البحث عن نوع محدد أولاً
        if (mb_stripos($segment, 'دراسية') !== false) {
            // إجازة دراسية
            $leaveTypeName = 'إجازة دراسية';
        } elseif (mb_stripos($segment, 'مرضية') !== false) {
            // إجازة مرضية
            $leaveTypeName = 'إجازة مرضية';
        } elseif ($years == 4 || mb_stripos($segment, 'اربع') !== false || mb_stripos($segment, 'أربع') !== false) {
            // إجازة 4 سنوات براتب اسمي
            $leaveTypeName = 'اجازة 4 سنوات براتب اسمي';
        } elseif ($years >= 5 || mb_stripos($segment, 'خمس') !== false) {
            // إجازة الخمس سنوات
            $leaveTypeName = 'إجازة الخمس سنوات';
        } elseif ($hasWithSalary && !$hasWithoutSalary && !$hasNominalSalary) {
            // إجازة براتب (بدون "بدون راتب" وبدون "راتب اسمي")
            $leaveTypeName = 'إجازة براتب';
        } elseif ($years >= 1 || $hasWithoutSalary) {
            // إجازة سنة بدون راتب (تشمل 1، 2، 3 سنوات بدون راتب)
            $leaveTypeName = 'إجازة سنة بدون راتب';
        } else {
            // افتراضي: إجازة سنة بدون راتب
            $leaveTypeName = 'إجازة سنة بدون راتب';
        }

        // ✅ استخراج رقم الأمر والتاريخ - أنماط متعددة
        // نمط 1: "الامر XXXXفيYYYY/M/D" أو "بالامر XXXXفيYYYY/M/D" (ملتصقين)
        if (preg_match('/(الامر|الأمر|بالامر|بالأمر|حسب الامر|حسب الأمر)\s*(\d+)\s*في\s*(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})/u', $segment, $orderMatches)) {
            $orderNumber = $orderMatches[2];
            $orderDate = $this->parseExcelDate($orderMatches[3]);
        }
        // نمط 2: "بالامر XXXXفيYYYY/M/D" (بدون مسافة بين الرقم و "في")
        elseif (preg_match('/(الامر|الأمر|بالامر|بالأمر|حسب الامر|حسب الأمر)\s*(\d+)في(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})/u', $segment, $orderMatches)) {
            $orderNumber = $orderMatches[2];
            $orderDate = $this->parseExcelDate($orderMatches[3]);
        }
        // نمط 3: "الامر XXXX في YYYY/M/D" (مع مسافات)
        elseif (preg_match('/(الامر|الأمر|بالامر|بالأمر|حسب الامر|حسب الأمر)\s+(\d+)\s+في\s+(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})/u', $segment, $orderMatches)) {
            $orderNumber = $orderMatches[2];
            $orderDate = $this->parseExcelDate($orderMatches[3]);
        }
        // نمط 4: "الامر XXXX" (رقم فقط بدون تاريخ)
        elseif (preg_match('/(الامر|الأمر|بالامر|بالأمر|حسب الامر|حسب الأمر)\s*(\d+)/u', $segment, $orderMatches)) {
            $orderNumber = $orderMatches[2];
            // محاولة استخراج التاريخ بشكل منفصل بعد الرقم
            if (preg_match('/(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})/', $segment, $dateMatches)) {
                $orderDate = $this->parseExcelDate($dateMatches[1]);
            }
        }

        // ✅ استخراج تاريخ الانفكاك - أنماط متعددة
        // نمط 1: "انفك YYYY/M/D" أو "انفك في YYYY/M/D" أو "انفكت YYYY/M/D"
        if (preg_match('/(انفكاك|إنفكاك|انفك|انفكت)\s*(?:في)?\s*(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})/u', $segment, $releaseMatches)) {
            $releaseDate = $this->parseExcelDate($releaseMatches[2]);
        }

        // ✅ استخراج تاريخ المباشرة - أنماط متعددة
        // نمط 1: "باشر في YYYY/M/D" أو "وباشر في YYYY/M/D" أو "باشر YYYY/M/D"
        if (preg_match('/(?:و|ثم\s*)?(باشر|باشرت)\s*(?:في)?\s*(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})/u', $segment, $resumeMatches)) {
            $resumeDate = $this->parseExcelDate($resumeMatches[2]);
        }

        // ✅✅✅ الملاحظة الأولى: إذا لم يوجد تاريخ انفكاك، نستخدم تاريخ الأمر
        if (empty($releaseDate) && !empty($orderDate)) {
            $releaseDate = $orderDate;
        }

        // حساب تاريخ البداية (تاريخ الأمر أو تاريخ الانفكاك)
        $startDate = $orderDate ?? $releaseDate;

        // حساب تاريخ النهاية (إذا كان لدينا تاريخ المباشرة)
        $endDate = $resumeDate;

        return [
            'leave_type_name' => $leaveTypeName,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'release_date' => $releaseDate,
            'release_order_number' => $orderNumber,
            'order_date' => $orderDate,
            'resume_date' => $resumeDate,
            'years' => $years,
            'is_cut' => $isCut,
            'needs_fallback_date' => empty($orderDate) && empty($releaseDate), // ✅ علامة لاستخدام تاريخ دخول الدرجة
            'notes' => $this->buildLeaveNotes($years, $isCut),
        ];
    }

    /**
     * بناء نص الملاحظات للإجازة
     *
     * @param int $years
     * @param bool $isCut
     * @return string
     */
    protected function buildLeaveNotes(int $years, bool $isCut): string
    {
        $notes = $years > 0
            ? "إجازة {$years} سنة/سنوات - مستخرجة من الملاحظات"
            : "إجازة - مستخرجة من الملاحظات";

        if ($isCut) {
            $notes .= ' (تم قطعها)';
        }

        return $notes;
    }

    /**
     * إنشاء أو تحديث إجازة للموظف (محسن باستخدام Cache)
     * ✅ محدّث: تحديد الحالة بناءً على وجود تاريخ المباشرة وليس الانفكاك
     * ✅ محدّث: يستخدم تاريخ دخول المرحلة كبديل إذا لم يوجد تاريخ أمر أو انفكاك
     *
     * @param Employee $employee
     * @param array $leaveData
     * @param string|null $fallbackDate تاريخ دخول المرحلة كبديل
     * @return void
     */
    protected function createOrUpdateLeave(Employee $employee, array $leaveData, ?string $fallbackDate = null): void
    {
        // البحث عن نوع الإجازة من الـ Cache
        $leaveType = $this->getLeaveTypeFromCache($leaveData['leave_type_name']);

        if (!$leaveType) {
            Log::warning('نوع الإجازة غير موجود', [
                'leave_type_name' => $leaveData['leave_type_name'],
            ]);
            return;
        }

        // ✅ التحقق من وجود إجازة مشابهة بنفس رقم الأمر أو نفس تاريخ الانفكاك
        $existingLeaveQuery = EmployeeLeave::where('employee_id', $employee->id)
            ->where('leave_type_id', $leaveType->id);

        if (!empty($leaveData['release_order_number'])) {
            $existingLeaveQuery->where('release_order_number', $leaveData['release_order_number']);
        } elseif (!empty($leaveData['release_date'])) {
            $existingLeaveQuery->where('release_date', $leaveData['release_date']);
        } else {
            $existingLeaveQuery->where('status', 'active');
        }

        $existingLeave = $existingLeaveQuery->first();

        if (!$existingLeave) {
            // ✅✅✅ الملاحظة الثانية: استخدام تاريخ دخول المرحلة كبديل إذا لم يوجد تاريخ أمر ولا انفكاك
            $needsFallback = !empty($leaveData['needs_fallback_date']) && $leaveData['needs_fallback_date'] === true;

            // تحضير البيانات للإجازة الجديدة
            // ✅ تاريخ البداية: إذا لم يكن موجوداً، نستخدم تاريخ الانفكاك، ثم تاريخ دخول المرحلة، ثم التاريخ الحالي
            $startDate = $leaveData['start_date']
                ?? $leaveData['release_date']
                ?? ($fallbackDate ?? now());

            // ✅ تاريخ الانفكاك: نستخدم تاريخ دخول المرحلة كبديل إذا لم يوجد
            $releaseDate = $leaveData['release_date'] ?? ($needsFallback ? $fallbackDate : null);

            // ✅ حساب تاريخ الانتهاء بناءً على duration_months إذا لم يكن موجوداً
            $endDate = $leaveData['end_date'] ?? null;
            if (!$endDate && $leaveType->duration_months && $startDate) {
                try {
                    $startDateObj = new \DateTime($startDate);
                    $endDateObj = clone $startDateObj;
                    $endDateObj->modify('+' . $leaveType->duration_months . ' months');
                    $endDate = $endDateObj->format('Y-m-d');
                } catch (\Exception $e) {
                    Log::warning('فشل حساب تاريخ الانتهاء', [
                        'employee_id' => $employee->id,
                        'start_date' => $startDate,
                        'duration_months' => $leaveType->duration_months,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $createData = [
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveType->id,
                'start_date' => $startDate,
                'end_date' => $endDate,

                // ✅ حفظ الدرجة والمرحلة وقت الإجازة
                'job_grade_id_at_leave' => $employee->job_grade_id,
                'career_stage_id_at_leave' => $employee->career_stage_id,

                'notes' => $leaveData['notes'] ?? 'تم الاستيراد من ملف Excel',
            ];

            // ✅ إضافة معلومات الانفكاك إذا كانت موجودة
            if (!empty($releaseDate)) {
                $createData['release_date'] = $releaseDate;
            }

            // ✅ إضافة تاريخ المباشرة (العودة) إذا كان موجوداً
            if (!empty($leaveData['resume_date'])) {
                $createData['return_date'] = $leaveData['resume_date'];
            }

            // ✅ تحديد الحالة بناءً على وجود تاريخ المباشرة
            // إذا وجد تاريخ مباشرة → الإجازة منتهية (completed)
            // إذا لم يوجد تاريخ مباشرة → الإجازة جارية (active) - الموظف لا يزال في إجازة
            if (!empty($leaveData['resume_date'])) {
                $createData['status'] = 'completed';
            } else {
                $createData['status'] = 'active';
            }

            if (!empty($leaveData['release_order_number'])) {
                $createData['release_order_number'] = $leaveData['release_order_number'];
                // استخدام تاريخ الأمر إذا كان موجوداً، وإلا تاريخ الانفكاك، ثم تاريخ دخول المرحلة
                $createData['release_order_date'] = $leaveData['order_date']
                    ?? $leaveData['release_date']
                    ?? $fallbackDate
                    ?? now();
            }

            // ✅✅✅ الملاحظة الثانية: حساب الفترة الفعلية للإجازات المقطوعة
            // إجازة الخمس سنوات ممكن أن يقطعها الموظف، فتصبح مثلاً سنتان فقط
            // نسجل 5 سنوات ولكن الفترة الفعلية تُحسب من الانفكاك للمباشرة
            if (!empty($leaveData['resume_date']) && !empty($releaseDate)) {
                try {
                    $releaseDateObj = new \DateTime($releaseDate);
                    $resumeDateObj = new \DateTime($leaveData['resume_date']);
                    $actualDays = $releaseDateObj->diff($resumeDateObj)->days;
                    $createData['excluded_days'] = $actualDays;

                    // ✅ إضافة ملاحظة إذا كانت الإجازة مقطوعة (الفترة الفعلية أقل من المطلوبة)
                    $yearsRequested = $leaveData['years'] ?? 0;
                    $actualYears = round($actualDays / 365, 2);

                    // إذا الفترة الفعلية أقل من المطلوبة بشكل ملحوظ، نعتبرها مقطوعة
                    if ($yearsRequested > 0 && $actualYears < $yearsRequested - 0.5) {
                        $createData['notes'] = ($createData['notes'] ?? '')
                            . " | الفترة الفعلية: {$actualYears} سنة ({$actualDays} يوم) من أصل {$yearsRequested} سنة";
                    }
                } catch (\Exception $e) {
                    Log::warning('خطأ في حساب الفترة الفعلية للإجازة', [
                        'release_date' => $releaseDate,
                        'resume_date' => $leaveData['resume_date'],
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // إنشاء إجازة جديدة
            $newLeave = EmployeeLeave::create($createData);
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

            // ✅ عمود العقوبات رقم فقط (أشهر تأخير) وما بالملاحظات إجازة (processLeaves يتعامل وياها):
            // نحوّله لعقوبة نوعها حسب مدة التأخير (3 = لفت نظر، 6 = إنذار، 12 = توبيخ)، بتاريخ بداية المرحلة
            if (empty($penalties)) {
                $fromColumn = $this->penaltyFromMonthsColumn($employee, $data);
                if ($fromColumn) {
                    $penalties[] = $fromColumn;
                }
            }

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
     * عمود "العقوبات" = رقم أشهر فقط → بيانات عقوبة بالنوع اللي مدته تساوي الرقم
     */
    protected function penaltyFromMonthsColumn(Employee $employee, array $data): ?array
    {
        $value = trim((string) ($data['penalties'] ?? ''));
        if (!preg_match('/^\d+$/', $value)) {
            return null;
        }

        $notes = (string) ($data['notes'] ?? '');
        if (preg_match('/اجازة|إجازة|مجاز/u', $notes)) {
            return null; // الرقم هنا تأخير إجازة (processLeaves)
        }

        $months = (int) $value;
        $type = \App\Models\HR\PenaltyType::where('base_delay_months', $months)
            ->where('is_active', true)
            ->orderBy('severity_level')
            ->first();

        if (!$type || !$employee->career_stage_date) {
            Log::warning('عمود العقوبات: ما ينطابق مع نوع عقوبة', [
                'employee_id' => $employee->id,
                'months' => $months,
            ]);
            return null;
        }

        return [
            'penalty_type_name' => $type->penalty_name,
            'penalty_date' => \Carbon\Carbon::parse($employee->career_stage_date)->toDateString(),
            'delay_months' => $months,
            'order_number' => 'مستورد',
            'notes' => "مستورد من عمود العقوبات ({$months} شهر) - النوع والتاريخ مستنتجان، يحتاج تدقيق",
        ];
    }

    /**
     * تحليل الملاحظات للبحث عن العقوبات
     * يدعم عقوبات متعددة واستخراج رقم الأمر والتاريخ الملتصقين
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

        // تقسيم النص إلى أجزاء للبحث عن عقوبات متعددة
        $segments = $this->splitNotesIntoSegments($notes);

        foreach ($segments as $segment) {
            $segment = trim($segment);
            if (empty($segment)) {
                continue;
            }

            // تحليل كل جزء على حدة للبحث عن عقوبة
            $penaltyData = $this->parsePenaltySegment($segment);
            if ($penaltyData) {
                $penalties[] = $penaltyData;
            }
        }

        return $penalties;
    }

    /**
     * تحليل جزء واحد من الملاحظات للبحث عن عقوبة
     *
     * @param string $segment
     * @return array|null
     */
    protected function parsePenaltySegment(string $segment): ?array
    {
        // ✅ تجاهل الأجزاء التي تحتوي على "من غير" أو "بدون" قبل نوع العقوبة
        // مثل: "من غير الانذار" أو "بدون عقوبة"
        // لكن نستثني "بدون راتب" لأنها سياق إجازة وليست استثناء عقوبة
        $exclusionPatterns = [
            'من غير',
            'دون احتساب',
            'بغير',
        ];

        foreach ($exclusionPatterns as $pattern) {
            if (mb_stripos($segment, $pattern) !== false) {
                return null; // هذا ليس عقوبة فعلية
            }
        }

        // فحص خاص لـ "بدون" - نتجاهلها فقط إذا لم تكن "بدون راتب"
        if (mb_stripos($segment, 'بدون') !== false && mb_stripos($segment, 'بدون راتب') === false) {
            return null;
        }

        // البحث عن أنواع العقوبات المختلفة
        // يجب أن تتطابق القيم مع penalty_name في جدول penalty_types
        $penaltyPatterns = [
            'عقوبة انذار' => 'الإنذار',
            'عقوبة إنذار' => 'الإنذار',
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

        $foundPenaltyType = null;
        $foundKeyword = null;

        foreach ($penaltyPatterns as $keyword => $penaltyTypeName) {
            if (mb_stripos($segment, $keyword) !== false) {
                $foundPenaltyType = $penaltyTypeName;
                $foundKeyword = $keyword;
                break;
            }
        }

        // إذا لم نجد عقوبة، نرجع null
        if (!$foundPenaltyType) {
            return null;
        }

        // ✅ التحقق من أن العقوبة ليست ملغاة
        $cancellationKeywords = [
            'إلغاء', 'الغاء', 'ألغيت', 'الغيت', 'ملغاة', 'ملغية',
            'تم إلغاء', 'تم الغاء', 'الغائه', 'الغائها',
            'والغي', 'الغي', 'والغيت', 'الغاء معنوي', 'وتم الغاء',
        ];

        foreach ($cancellationKeywords as $cancelWord) {
            if (mb_stripos($segment, $cancelWord) !== false) {
                return null; // العقوبة ملغاة
            }
        }

        $penaltyDate = null;
        $orderNumber = null;

        // ✅ استخراج رقم الأمر والتاريخ من نمط "الامر XXXXفيYYYY/M/D" أو "حسب الامر XXXXفيYYYY/M/D"
        // النمط: رقم ملتصق بـ "في" ثم تاريخ (مثل: 42778في2016/9/5)
        if (preg_match('/(الامر|الأمر|بالامر|بالأمر|حسب الامر|حسب الأمر)\s*(\d+)\s*في\s*(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})/u', $segment, $orderMatches)) {
            $orderNumber = $orderMatches[2];
            $penaltyDate = $this->parseExcelDate($orderMatches[3]);
        }
        // ✅ نمط بديل: "الامر XXXX في YYYY/M/D" (مع مسافات)
        elseif (preg_match('/(الامر|الأمر|بالامر|بالأمر|حسب الامر|حسب الأمر)\s*(\d+)\s+في\s+(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})/u', $segment, $orderMatches)) {
            $orderNumber = $orderMatches[2];
            $penaltyDate = $this->parseExcelDate($orderMatches[3]);
        }
        // ✅ نمط بديل: "الامر XXXX" (رقم فقط بدون تاريخ)
        elseif (preg_match('/(الامر|الأمر|بالامر|بالأمر|حسب الامر|حسب الأمر)\s*(\d+)/u', $segment, $orderMatches)) {
            $orderNumber = $orderMatches[2];
            // محاولة استخراج التاريخ بشكل منفصل
            if (preg_match('/(\d{4}[-\/]\d{1,2}[-\/]\d{1,2})/', $segment, $dateMatches)) {
                $penaltyDate = $this->parseExcelDate($dateMatches[1]);
            }
        }

        // محاولة استخراج عدد أشهر التأخير
        $delayMonths = 0;
        if (preg_match('/(\d+)\s*(?:شهر|اشهر|أشهر)/u', $segment, $delayMatches)) {
            $delayMonths = (int) $delayMatches[1];
        }

        return [
            'penalty_type_name' => $foundPenaltyType,
            'penalty_date' => $penaltyDate ?? now()->format('Y-m-d'),
            'order_number' => $orderNumber,
            'delay_months' => $delayMonths,
            'notes' => $foundKeyword . ' - مستخرجة من الملاحظات',
        ];
    }

    /**
     * إنشاء أو تحديث عقوبة للموظف (محسن باستخدام Cache)
     *
     * @param Employee $employee
     * @param array $penaltyData
     * @return void
     */
    protected function createOrUpdatePenalty(Employee $employee, array $penaltyData): void
    {
        // البحث عن نوع العقوبة من الـ Cache
        $penaltyType = $this->getPenaltyTypeFromCache($penaltyData['penalty_type_name']);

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

                // ✅ حفظ الدرجة والمرحلة وقت العقوبة
                'job_grade_id_at_penalty' => $employee->job_grade_id,
                'career_stage_id_at_penalty' => $employee->career_stage_id,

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

    /**
     * معالجة التسريع للموظف من الملاحظات (قرار 103)
     *
     * @param Employee $employee
     * @param array $data
     * @return void
     */
    protected function processAcceleration(Employee $employee, array $data): void
    {
        // جمع الملاحظات
        $allNotes = [];
        if (!empty($data['notes'])) {
            $allNotes[] = trim($data['notes']);
        }

        if (empty($allNotes)) {
            return;
        }

        $combinedNotes = implode(' | ', $allNotes);

        // تحليل الملاحظات للبحث عن التسريع
        $accelerationData = $this->parseAccelerationFromNotes($combinedNotes);

        if ($accelerationData) {
            try {
                $this->createAccelerationRecord($employee, $accelerationData, $combinedNotes, $data);
            } catch (\Exception $e) {
                Log::error('خطأ في إنشاء سجل التسريع', [
                    'employee_id' => $employee->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // استخراج وإنشاء سجلات الدورات التدريبية للموظف
        try {
            $this->createTrainingCoursesForEmployee($employee, $combinedNotes);
        } catch (\Exception $e) {
            Log::error('خطأ في إنشاء سجلات الدورات التدريبية', [
                'employee_id' => $employee->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * تحليل الملاحظات للبحث عن بيانات التسريع (قرار 103)
     *
     * @param string $notes
     * @return array|null
     */
    protected function parseAccelerationFromNotes(string $notes): ?array
    {
        $notes = trim($notes);

        if (empty($notes)) {
            return null;
        }

        // التحقق من وجود إشارة للتسريع أو القرار 103
        $hasAcceleration = false;

        // أنماط التعرف على التسريع
        $accelerationPatterns = [
            '/تسريع\s*103/ui',
            '/103\s*تسريع/ui',
            '/قرار\s*103/ui',
            '/\b103\b/u',
        ];

        foreach ($accelerationPatterns as $pattern) {
            if (preg_match($pattern, $notes)) {
                $hasAcceleration = true;
                break;
            }
        }

        if (!$hasAcceleration) {
            return null;
        }

        $result = [
            'decision_number' => '103',
            'graduation_date' => null,
            'acceleration_date' => null,
            'training_course' => null,
        ];

        // استخراج تاريخ التخرج بأنماط مختلفة
        $graduationPatterns = [
            // تاريخ التخرج في YYYY/MM/DD أو YYYY/M/D
            '/تاريخ\s*التخرج\s*(?:في|:)?\s*(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/ui',
            // التخرج في YYYY/MM/DD
            '/التخرج\s*(?:في|:)?\s*(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/ui',
            // متخرج YYYY/MM/DD
            '/متخرج\s*(?:في|:)?\s*(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/ui',
            // تخرج بتاريخ YYYY/MM/DD
            '/تخرج\s*بتاريخ\s*(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/ui',
            // تاريخ التخرج YYYY/MM/DD (بدون "في")
            '/تاريخ\s*التخرج\s+(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/ui',
            // YYYY/MM/DD بعد تسريع 103 مباشرة (سطر جديد)
            '/تسريع\s*103\s*[\r\n]+\s*(\d{4})[\/\-](\d{1,2})(?:[\/\-](\d{1,2}))?/ui',
            // YYYY/MM فقط (شهر وسنة)
            '/تسريع\s*103\s*[\r\n]+\s*(\d{4})[\/\-](\d{1,2})(?![\/\-])/ui',
        ];

        foreach ($graduationPatterns as $pattern) {
            if (preg_match($pattern, $notes, $matches)) {
                $year = $matches[1];
                $month = str_pad($matches[2], 2, '0', STR_PAD_LEFT);
                $day = isset($matches[3]) && !empty($matches[3]) ? str_pad($matches[3], 2, '0', STR_PAD_LEFT) : '01';
                $result['graduation_date'] = "{$year}-{$month}-{$day}";
                break;
            }
        }

        // استخراج تاريخ التسريع
        $accelerationDatePatterns = [
            // التسريع من YYYY/MM/DD
            '/التسريع\s*(?:من|في|:)\s*(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/ui',
            // تسريع 103 في YYYY/MM/DD
            '/تسريع\s*103\s*(?:في|:)\s*(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/ui',
        ];

        foreach ($accelerationDatePatterns as $pattern) {
            if (preg_match($pattern, $notes, $matches)) {
                $year = $matches[1];
                $month = str_pad($matches[2], 2, '0', STR_PAD_LEFT);
                $day = str_pad($matches[3], 2, '0', STR_PAD_LEFT);
                $result['acceleration_date'] = "{$year}-{$month}-{$day}";
                break;
            }
        }

        // استخراج بيانات الدورة التدريبية
        // دورة تدريبية بالامر XXXX في YYYY/MM/DD
        $trainingPattern = '/دورة\s*تدريبية\s*بالامر\s*(\d+)\s*(?:في|:)\s*(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/ui';
        if (preg_match($trainingPattern, $notes, $matches)) {
            $result['training_course'] = [
                'order_number' => $matches[1],
                'date' => "{$matches[2]}-" . str_pad($matches[3], 2, '0', STR_PAD_LEFT) . "-" . str_pad($matches[4], 2, '0', STR_PAD_LEFT),
            ];
        }

        return $result;
    }

    /**
     * إنشاء سجل التسريع للموظف
     *
     * @param Employee $employee
     * @param array $accelerationData
     * @param string $notes
     * @param array $data
     * @return void
     */
    protected function createAccelerationRecord(Employee $employee, array $accelerationData, string $notes, array $data): void
    {
        // استخراج معلومات الشهادة من حقل الشهادة باستخدام الدوال المحسنة
        $academicAchievementId = null;
        if (!empty($data['academic_achievement'])) {
            $normalizedAchievement = $this->normalizeAcademicAchievement($data['academic_achievement']);
            if ($normalizedAchievement) {
                $academicAchievementId = $this->findOrCreateAcademicAchievement($normalizedAchievement);
            }
        }

        // استخراج الراتب القديم من حقل الراتب القديم
        $oldSalary = !empty($data['nominal_salary']) ? (float) $data['nominal_salary'] : null;

        // التحقق من وجود سجل تسريع سابق
        $existingAcceleration = \App\Models\HR\EmployeeAccelerationImport::where('employee_id', $employee->id)
            ->first();

        // استخراج العنوان الوظيفي من حقل البيانات المستوردة (بدون مقارنة الدرجة)
        $extractedJobTitleId = null;
        $currentJobGradeId = null;

        if (!empty($data['job_title_name'])) {
            // البحث عن العنوان الوظيفي بدون تحديد الدرجة (استخدام آلية تحليل النص المتقدمة)
            $extractedJobTitleId = $this->findOrCreateJobTitle($data['job_title_name'], null);

            // استخراج الدرجة من العنوان الوظيفي المستخرج
            if ($extractedJobTitleId) {
                $jobTitle = \App\Models\Basic\Employee\Job_Title::find($extractedJobTitleId);
                if ($jobTitle) {
                    $currentJobGradeId = $jobTitle->job_grade_id;
                } else {
                    Log::warning('لم يتم العثور على العنوان الوظيفي المستخرج', [
                        'employee_id' => $employee->id,
                        'extracted_job_title_id' => $extractedJobTitleId,
                    ]);
                }
            } else {
                Log::warning('لم يتم العثور على عنوان وظيفي مطابق للتسريع', [
                    'employee_id' => $employee->id,
                    'search_term' => $data['job_title_name'],
                ]);
            }
        } else {
            Log::warning('حقل العنوان الوظيفي فارغ في بيانات التسريع', [
                'employee_id' => $employee->id,
            ]);
        }

        // حساب الدرجة والمرحلة المستهدفة من راتب الموظف الحالي
        $targetJobGradeId = $employee->job_grade_id;
        $targetCareerStageId = $employee->career_stage_id;

        if ($oldSalary) {
            // تمرير job_grade إذا كان موجوداً للبحث بدقة أكبر
            $jobGrade = $data['job_grade'] ?? null;
            $targetMatch = $this->findJobGradeAndStageFromSalary($oldSalary, $jobGrade);
            if ($targetMatch) {
                $targetJobGradeId = $targetMatch['job_grade_id'];
                $targetCareerStageId = $targetMatch['career_stage_id'];
            }
        }

        $recordData = [
            'graduation_date' => $accelerationData['graduation_date'],
            'training_order_number' => $accelerationData['training_course']['order_number'] ?? null,
            'training_date' => $accelerationData['training_course']['date'] ?? null,
            'notes' => $notes,
            'academic_achievement_id' => $academicAchievementId,
            'extracted_job_title_id' => $extractedJobTitleId,
            // الدرجة والمرحلة الحالية (من العنوان الوظيفي المستخرج - نقطة البداية للتسريع)
            'current_job_grade_id' => $currentJobGradeId,
            'current_career_stage_id' => 1, // دائماً المرحلة الأولى
            // الدرجة والمرحلة المستهدفة (محسوبة من راتب الموظف الحالي)
            'target_job_grade_id' => $targetJobGradeId,
            'target_career_stage_id' => $targetCareerStageId,
            'old_salary' => $oldSalary,
        ];

        if ($existingAcceleration) {
            // تحديث السجل الموجود
            $existingAcceleration->update($recordData);
        } else {
            // إنشاء سجل جديد
            \App\Models\HR\EmployeeAccelerationImport::create(array_merge($recordData, [
                'employee_id' => $employee->id,
                'status' => 'pending',
            ]));
        }
    }

    /**
     * استخراج جميع الدورات التدريبية من الملاحظات
     *
     * @param string $notes
     * @return array
     */
    protected function extractTrainingCoursesFromNotes(string $notes): array
    {
        $notes = trim($notes);

        if (empty($notes)) {
            return [];
        }

        // التحقق من وجود "استثناء من الدورة التدريبية"
        if (preg_match('/استثناء\s+من\s+الدورة\s+التدريبية/ui', $notes)) {
            return [];
        }

        // التحقق من وجود "غير داخل دورة"
        if (preg_match('/غير\s+داخل\s+دورة/ui', $notes)) {
            return [];
        }

        $courses = [];

        // استخراج جميع الدورات التدريبية
        // النمط الأول: دورة تدريبية (30) يوم بالامر XXXX في YYYY/MM/DD
        $pattern30Days = '/دورة\s*تدريبية\s*\(?\s*30\s*\)?\s*يوم\s*بالامر\s*(\d+)\s*(?:في|:)\s*(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/ui';
        if (preg_match_all($pattern30Days, $notes, $matches30, PREG_SET_ORDER)) {
            foreach ($matches30 as $match) {
                $courses[] = [
                    'course_name' => 'دورة 30 يوم',
                    'duration_days' => 30,
                    'order_number' => $match[1],
                    'date' => "{$match[2]}-" . str_pad($match[3], 2, '0', STR_PAD_LEFT) . "-" . str_pad($match[4], 2, '0', STR_PAD_LEFT),
                ];
            }
        }

        // النمط الثاني: دورة تدريبية بالامر XXXX في YYYY/MM/DD (بدون ذكر المدة - افتراضياً 14 يوم)
        $pattern14Days = '/دورة\s*تدريبية\s*بالامر\s*(\d+)\s*(?:في|:)\s*(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/ui';
        if (preg_match_all($pattern14Days, $notes, $matches14, PREG_SET_ORDER)) {
            foreach ($matches14 as $match) {
                // التحقق من أن هذه الدورة ليست من دورات 30 يوم
                $orderNumber = $match[1];
                $date = "{$match[2]}-" . str_pad($match[3], 2, '0', STR_PAD_LEFT) . "-" . str_pad($match[4], 2, '0', STR_PAD_LEFT);

                // البحث في دورات 30 يوم للتأكد من عدم التكرار
                $isDuplicate = false;
                foreach ($courses as $existingCourse) {
                    if ($existingCourse['order_number'] === $orderNumber && $existingCourse['date'] === $date) {
                        $isDuplicate = true;
                        break;
                    }
                }

                if (!$isDuplicate) {
                    $courses[] = [
                        'course_name' => 'دورة 14 يوم',
                        'duration_days' => 14,
                        'order_number' => $orderNumber,
                        'date' => $date,
                    ];
                }
            }
        }

        // النمط الثالث: اجتياز دورة بالامر XXXX في YYYY/MM/DD (افتراضياً 14 يوم)
        $patternPassed = '/اجتياز\s*دورة\s*بالامر\s*(\d+)\s*(?:في|:)\s*(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})/ui';
        if (preg_match_all($patternPassed, $notes, $matchesPassed, PREG_SET_ORDER)) {
            foreach ($matchesPassed as $match) {
                $orderNumber = $match[1];
                $date = "{$match[2]}-" . str_pad($match[3], 2, '0', STR_PAD_LEFT) . "-" . str_pad($match[4], 2, '0', STR_PAD_LEFT);

                // التحقق من عدم التكرار
                $isDuplicate = false;
                foreach ($courses as $existingCourse) {
                    if ($existingCourse['order_number'] === $orderNumber && $existingCourse['date'] === $date) {
                        $isDuplicate = true;
                        break;
                    }
                }

                if (!$isDuplicate) {
                    $courses[] = [
                        'course_name' => 'دورة 14 يوم',
                        'duration_days' => 14,
                        'order_number' => $orderNumber,
                        'date' => $date,
                    ];
                }
            }
        }

        return $courses;
    }

    /**
     * إنشاء سجلات الدورات التدريبية للموظف
     *
     * @param Employee $employee
     * @param string $notes
     * @return void
     */
    protected function createTrainingCoursesForEmployee(Employee $employee, string $notes): void
    {
        $courses = $this->extractTrainingCoursesFromNotes($notes);

        if (empty($courses)) {
            return;
        }

        foreach ($courses as $courseData) {
            try {
                // البحث عن الدورة أو إنشائها
                $course = \App\Models\Hr\TrainingCourse::firstOrCreate(
                    [
                        'course_code' => "ORDER-{$courseData['order_number']}",
                    ],
                    [
                        'course_name' => $courseData['course_name'],
                        'description' => "دورة تدريبية للترفيع - الأمر رقم {$courseData['order_number']}",
                        'duration_hours' => $courseData['duration_days'] * 8, // تحويل الأيام إلى ساعات (8 ساعات/يوم)
                        'provider' => 'غير محدد',
                        'start_date' => $courseData['date'],
                        'end_date' => date('Y-m-d', strtotime($courseData['date'] . " + {$courseData['duration_days']} days")),
                        'status' => 'completed',
                    ]
                );

                // ربط الموظف بالدورة (إذا لم يكن مرتبطاً بها مسبقاً)
                $employee->trainingCourses()->syncWithoutDetaching([
                    $course->id => [
                        'completion_date' => $courseData['date'],
                    ]
                ]);

            } catch (\Exception $e) {
                Log::error('خطأ في إنشاء سجل الدورة التدريبية', [
                    'employee_id' => $employee->id,
                    'course_data' => $courseData,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * توليد نص عشوائي لـ URL Address
     *
     * @param int $maxLength الطول الأقصى (افتراضياً 60)
     * @return string
     */
    protected function generateRandomUrlAddress(int $maxLength = 60): string
    {
        $array = array_merge(range(0, 9), range('a', 'z'), range('A', 'Z'));
        $text = "";
        $actualLength = rand(22, $maxLength);

        for ($i = 0; $i < $actualLength; $i++) {
            $random = rand(0, count($array) - 1);
            $text .= $array[$random];
        }

        return $text;
    }

}
