<?php

namespace Database\Seeders;

use App\Models\Basic\Employee\Gender;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class Employee_Seeder extends Seeder
{
    /**
     * إعداد القيم الثابتة للمفاتيح الأجنبية وباقي الحقول المطلوبة.
     */
    protected array $defaults = [
        'user_id_create' => 1,
        'user_id_update' => 1,
        'facility_id' => 1,
        'facility_id_assignment' => 1,
        'facility_id_placement' => 1,
        'salary_address_id' => 1,
        'spouse_job_id' => 1,
        'children_count_id' => 1,
        'marital_status_id' => 1,
        'nationality_id' => 1,
        'mother_language_id' => 1,
        'gender_id' => 1,
        'driver_allowance_id' => 1,
        'agricultural_risk_id' => 1,
        'electric_shock_id' => 1,
        'university_service_id' => 1,
        'night_watchman_id' => 1,
        'security_guard_id' => 1,
        'danager_provision_id' => 1,
        'employee_status_id' => 1,
        'contract_type_id' => 1,
        'employment_type_id' => 1,
        'assignment_type_id' => 1,
        'job_title_id' => 29, // ثابت حالياً
        // ❌️ حذفنا job_grade_id و career_stage_id من الـ defaults حتى نقرأها من CSV
        'academic_achievement_id' => 5,
        'teaching_specialization_id' => 1,
        'employee_password' => '00000000',
    ];

    /**
     * مجموعة أرقام الموظفين الموجودة مسبقاً في قاعدة البيانات
     * حتى لا نعمل استعلام exists لكل رقم.
     */
    protected array $existingJobNumbers = [];

    /**
     * تحويل التاريخ القادم من CSV (سلسلة نصية أو رقم تسلسلي Excel) إلى Y-m-d.
     */
    protected function parseDate(?string $val): ?string
    {
        if ($val === null || $val === '') {
            return null;
        }

        // إذا كان رقمًا: قد يكون Serial من إكسل (أيام منذ 1899-12-30)
        if (is_numeric($val)) {
            try {
                $base = Carbon::create(1899, 12, 30);
                $date = $base->copy()->addDays((int) $val);
                return $date->format('Y-m-d');
            } catch (\Throwable $e) {
                // تجاهل ونحاول كنص لاحقاً
            }
        }

        // نحاول كنص
        $ts = strtotime($val);
        if ($ts !== false) {
            return date('Y-m-d', $ts);
        }

        return null;
    }

    /**
     * توليد عنوان URL عشوائي بطول 60 (unique).
     */
    protected function randomUrlAddress(int $len = 60): string
    {
        return Str::lower(Str::random($len));
    }

    /**
     * تنظيف الرقم الوظيفي والتأكد من تفرده مع التحكم في الطول.
     * تم إلغاء استعلامات DB المتكررة واستبدالها بفحص على مصفوفة في الذاكرة.
     */
    protected function sanitizeJobNumber(?string $num, array &$processed): string
    {
        // إزالة أي رموز غير رقمية
        $num = preg_replace('/\D/', '', trim($num ?? ''));

        // الحد الأقصى لطول الرقم الوظيفي
        $maxLength = 15;

        // لو الرقم مفقود أو صفر → نولّد رقم عشوائي فريد
        if ($num === '' || $num === '0' || $num === '00000000') {
            do {
                $num = str_pad(mt_rand(1, 999999), 6, '0', STR_PAD_LEFT);
            } while (
                isset($processed[$num]) ||
                isset($this->existingJobNumbers[$num])
            );

            // نضيفه إلى المصفوفة حتى لا يتكرر لاحقاً
            $processed[$num] = true;
            $this->existingJobNumbers[$num] = true;

            return $num;
        }

        // تأكد من أن الرقم لا يتجاوز الطول المسموح
        $num = substr($num, 0, $maxLength);

        // إذا كان الرقم موجوداً مسبقاً
        $originalNum = $num;
        $attempt = 0;

        while (
            isset($processed[$num]) ||
            isset($this->existingJobNumbers[$num])
        ) {
            $attempt++;
            $suffix = $attempt;
            $newNum = $originalNum . $suffix;
            $newNum = substr($newNum, 0, $maxLength);

            if ($attempt > 5) {
                do {
                    $newNum = str_pad(mt_rand(100000, 999999), 6, '0', STR_PAD_LEFT);
                } while (
                    isset($processed[$newNum]) ||
                    isset($this->existingJobNumbers[$newNum])
                );

                $processed[$newNum] = true;
                $this->existingJobNumbers[$newNum] = true;

                return $newNum;
            }

            $num = $newNum;
        }

        // خزن الرقم حتى لا يُعاد استخدامه لاحقاً
        $processed[$num] = true;
        $this->existingJobNumbers[$num] = true;

        return $num;
    }

    /**
     * قراءة CSV بطريقة آمنة للذاكرة.
     */
    protected function readCsv(string $path): \Generator
    {
        $handle = fopen($path, 'r');
        if (!$handle) {
            throw new \RuntimeException("Cannot open CSV: {$path}");
        }

        // اقرأ العناوين (Header)
        $headers = fgetcsv($handle);
        if ($headers === false) {
            fclose($handle);
            throw new \RuntimeException("Empty or invalid CSV header.");
        }

        // تنظيف شامل للأسماء (إزالة فراغات زائدة + توحيد المسافات)
        $headers = array_map(function ($h) {
            if ($h === null) return null;
            $h = trim(preg_replace('/\s+/u', ' ', $h)); // تبقي مسافة واحدة فقط
            return $h;
        }, $headers);

        // Log headers for debugging
        $this->command->info("🔍 Parsed CSV headers: " . json_encode($headers, JSON_UNESCAPED_UNICODE));

        while (($row = fgetcsv($handle)) !== false) {
            $assoc = [];
            foreach ($headers as $i => $key) {
                $value = $row[$i] ?? null;
                if (is_string($value)) {
                    $value = trim($value);
                }
                $assoc[$key] = $value;
            }

            // Skip empty rows (all values empty or null)
            if (count(array_filter($assoc, 'strlen')) === 0) {
                continue;
            }

            yield $assoc;
        }

        fclose($handle);
    }

    /**
     * Sanitize phone number to ensure it's a valid integer or null.
     */
    protected function sanitizePhoneNumber(?string $phone): ?int
    {
        // Remove non-numeric characters
        $phone = preg_replace('/\D/', '', trim($phone ?? ''));

        // If empty or invalid, return null (if column allows null) or a default integer
        if (empty($phone)) {
            return null; // Or return 0 if null is not allowed
        }

        // Ensure it's a valid integer
        return (int) $phone;
    }

    public function run(): void
    {
        // إيقاف تسجيل الاستعلامات لتخفيف الحمل
        DB::connection()->disableQueryLog();

        // تحميل أرقام الموظفين الموجودة مسبقاً في الجدول مرة واحدة
        $this->existingJobNumbers = DB::table('employees')
            ->pluck('job_number')
            ->filter()
            ->all();

        // تحويلها إلى شكل [job_number => true] لسهولة الفحص
        $this->existingJobNumbers = array_fill_keys($this->existingJobNumbers, true);

        $csvPath = database_path('seeders/data.csv');
        if (!file_exists($csvPath)) {
            $this->command->error("❌ لم يتم العثور على ملف CSV: {$csvPath}");
            $this->command->warn("حوّل data.xlsx إلى data.csv (UTF-8) وضعه في database/seeders ثم أعد التشغيل.");
            return;
        }

        $this->command->info("📘 قراءة الملف: database/seeders/data.csv");

        $batch = [];
        $batchSize = 100; // تكبير حجم الدفعة لتقليل عدد عمليات الإدخال
        $inserted = 0;
        $skipped = 0;
        $seen = 0;
        $processedJobNumbers = [];

        try {
            foreach ($this->readCsv($csvPath) as $row) {
                $seen++;

                // Log first 5 rows for debugging
                if ($seen <= 5) {
                    $jobNum = $row['الرقم الوظيفي'] ?? 'null';
                    $fullName = $row['الاسم الرباعي واللقب'] ?? 'null';
                    $this->command->info("🔍 Row {$seen} data: job_number = {$jobNum}, full_name = {$fullName}");
                }

                // Validate required fields
                $jobNumber = trim($row['الرقم الوظيفي'] ?? '');
                $fullName = trim($row['الاسم الرباعي واللقب'] ?? '');

                if (empty($jobNumber) || empty($fullName)) {
                    $skipped++;
                    if ($skipped <= 10) {
                        $this->command->warn("⚠️  تم تخطي سطر {$seen}: رقم وظيفي = '{$jobNumber}', اسم رباعي = '{$fullName}'");
                    }
                    continue;
                }

                // Sanitize job number (بدون استعلام DB متكرر)
                $cleanJobNumber = $this->sanitizeJobNumber($jobNumber, $processedJobNumbers);
                if ($cleanJobNumber !== $jobNumber && $inserted < 100) {
                    $this->command->warn("⚠️  تم تعديل الرقم الوظيفي من {$jobNumber} إلى {$cleanJobNumber} بسبب التكرار أو التصحيح");
                }

                // Parse dates
                $firstJoin               = $this->parseDate($row['تاريخ اول مباشره'] ?? null);
                $birthDate               = $this->parseDate($row['تاريخ الولاده صح'] ?? null);
                $nationalCardDate        = $this->parseDate($row['تاريخ اصدار البطاقه الوطنيه'] ?? null);
                $ministerialOrderDate    = $this->parseDate($row['تاريخ الامر الوزاري'] ?? null);
                $administrativeOrderDate = $this->parseDate($row['تاريخ امر التعيين الاداري'] ?? null);

                // 🔹 قراءة الدرجة والمرحلة من CSV (مطابقة لعناوين ملفك)
                $jobGradeFromCsv    = trim($row['الدرجه']   ?? '');
                $careerStageFromCsv = trim($row['المرحله'] ?? '');

                $jobGradeId    = $jobGradeFromCsv    !== '' ? (int) $jobGradeFromCsv    : 1;
                $careerStageId = $careerStageFromCsv !== '' ? (int) $careerStageFromCsv : 1;

                // Map CSV fields to database columns
                $data = array_merge([
                    'url_address' => $this->randomUrlAddress(60),
                    'job_number'  => $cleanJobNumber,

                    'name'                     => trim($row['الاسم الاول'] ?? ''),
                    'father_name'              => trim($row['الاسم الثاني'] ?? ''),
                    'grandfather_name'         => trim($row['الاسم الثالث'] ?? ''),
                    'fourth_grandfather_name'  => trim($row['الاسم الرابع'] ?? ''),
                    'surname'                  => trim($row['اللقب'] ?? ''),

                    'full_name' => $fullName,

                    'mother_full_name'        => trim($row['اسم الام الكامل الصحيح'] ?? ''),
                    'mother_name'             => trim($row['اسم الام'] ?? ''),
                    'mother_father_name'      => trim($row['اب الام'] ?? ''),
                    'mother_grandfather_name' => trim($row['جد الام'] ?? ''),
                    // ⚠️ ملاحظة: عندك عمودين بنفس الاسم "اللقب" في CSV (للموظف وللأم)
                    // حالياً الإثنين حيتخزنون على نفس المفتاح في $row، فالأخير يغلب.
                    // الأفضل تغيّر في ملف CSV الثاني إلى "لقب الام" مثلاً.
                    'mother_surname'          => trim($row['اللقب'] ?? ''),

                    'first_husband_name' => trim($row['اسم الزوج/ه'] ?? ''),

                    'gender_id' => match (trim($row['الجنس'] ?? '')) {
                        'ذكر' => Gender::MALE,
                        'انثى', 'أنثى' => Gender::FEMALE,
                        default => Gender::UNSPECIFIED,
                    },

                    'employee_phone_number' => $this->sanitizePhoneNumber($row['رقم الهاتف'] ?? ''),

                    'place_of_birth' => trim($row['مكان الولاده'] ?? ''),
                    'date_of_birth'  => $birthDate,

                    'national_card_number'            => trim($row['رقم البطاقه الوطنيه'] ?? ''),
                    'national_card_issuing_authority' => trim($row['مكان اصدار البطاقه الوطنيه صح'] ?? ''),
                    'national_card_date_of_issue'     => $nationalCardDate,

                    'certificate_of_appointment_university_institute_school_name'
                    => trim($row['اسم المدرسه'] ?? ''),

                    'housing_card_governorate'  => trim($row['القضاء'] ?? ''),
                    'housing_card_neighborhood' => trim($row['الحي'] ?? ''),
                    'housing_card_number'       => trim($row['رقم البطاقه التموينيه'] ?? ''),
                    'civil_status_registry_number' => trim($row['رقم المركز التمويني'] ?? ''),

                    'appointment_ministerial_order_number' => trim($row['رقم امر الوزاري'] ?? ''),
                    'appointment_ministerial_order_date'   => $ministerialOrderDate,

                    'appointment_administrative_order_number' => trim($row['رقم امر التعيين الاداري'] ?? ''),
                    'appointment_administrative_order_date'   => $administrativeOrderDate,

                    'certificate_of_appointment'       => trim($row['الشهاده'] ?? ''),
                    'certificate_of_appointment_major' => trim($row['التخصص الدقيق'] ?? ''),

                    // 🔹 الدرجة والمرحلة من CSV
                    'job_grade_id'    => $jobGradeId,
                    'career_stage_id' => $careerStageId,

                    // العنوان الوظيفي حالياً ثابت = 1
                    'job_title_id' => 1,

                    'appointment_first_initiation_date' => $firstJoin,

                    'created_at' => now(),
                    'updated_at' => now(),
                ], $this->defaults);

                $batch[] = $data;

                if (count($batch) >= $batchSize) {
                    try {
                        DB::table('employees')->insert($batch);
                        $inserted += count($batch);
                        $this->command->info("✅ أُدرجت دفعة: {$inserted} / قراءة: {$seen}");
                        $batch = [];
                    } catch (\Exception $e) {
                        $this->command->error("❌ خطأ في إدخال الدفعة: " . $e->getMessage());
                        foreach ($batch as $singleRecord) {
                            try {
                                DB::table('employees')->insert($singleRecord);
                                $inserted++;
                                $this->command->info("✅ أُدخل سجل فردي: {$singleRecord['job_number']}");
                            } catch (\Exception $singleError) {
                                $skipped++;
                                $this->command->error("❌ فشل إدخال سجل فردي {$singleRecord['job_number']}: " . $singleError->getMessage());
                            }
                        }
                        $batch = [];
                    }
                }
            }

            // Insert remaining batch
            if (!empty($batch)) {
                try {
                    DB::table('employees')->insert($batch);
                    $inserted += count($batch);
                    $this->command->info("✅ أُدرجت الدفعة الأخيرة: " . count($batch) . " سجلاً");
                } catch (\Exception $e) {
                    $this->command->error("❌ خطأ في إدخال الدفعة الأخيرة: " . $e->getMessage());
                    foreach ($batch as $singleRecord) {
                        try {
                            DB::table('employees')->insert($singleRecord);
                            $inserted++;
                        } catch (\Exception $singleError) {
                            $skipped++;
                            $this->command->error("❌ فشل إدخال سجل فردي {$singleRecord['job_number']}: " . $singleError->getMessage());
                        }
                    }
                }
            }

            $this->command->info("🎯 النتيجة النهائية → مدخل: {$inserted}، متخطّى: {$skipped}، إجمالي مقروء: {$seen}");

            if ($skipped > 0) {
                $this->command->warn("💡 تم تخطي {$skipped} سجل بسبب أخطاء في الإدخال");
            }
        } catch (\Throwable $e) {
            $this->command->error('❌ خطأ: ' . $e->getMessage());
            throw $e;
        }
    }
}
