<?php

use App\Services\Import\EmployeeImportService;
use Database\Seeders\TeacherJobTitlesSeeder;
use Illuminate\Support\Facades\DB;

/*
 * تحليل ملف Excel الحقيقي: التواريخ، كتب الشكر، أسماء الأعمدة، والعناوين الوظيفية.
 */

function importCall(string $method, ...$args)
{
    $service = new EmployeeImportService();
    $ref = new ReflectionMethod($service, $method);
    $ref->setAccessible(true);

    return $ref->invoke($service, ...$args);
}

test('text dates are day/month/year (Iraqi), never American', function () {
    expect(importCall('parseExcelDate', '1/3/2026'))->toBe('2026-03-01')
        ->and(importCall('parseExcelDate', '22/4/2026'))->toBe('2026-04-22')
        ->and(importCall('parseExcelDate', '05/09/2024'))->toBe('2024-09-05')
        ->and(importCall('parseExcelDate', '2025/3/1'))->toBe('2025-03-01')
        ->and(importCall('parseExcelDate', '2025-12-04'))->toBe('2025-12-04')
        ->and(importCall('parseExcelDate', '31/2/2026'))->toBeNull()
        ->and(importCall('parseExcelDate', 46225))->toBe('2026-07-22'); // رقم Excel
});

test('appreciation letters are read in the file format and the old format', function () {
    expect(importCall('parseAppreciationLetters', ' (7211 في 1/3/2026) (4016 في 22/4/2026) (14209 في 26/4/2026)'))->toBe([
        ['letter_number' => '7211', 'letter_date' => '2026-03-01', 'category' => 'regular'],
        ['letter_number' => '4016', 'letter_date' => '2026-04-22', 'category' => 'regular'],
        ['letter_number' => '14209', 'letter_date' => '2026-04-26', 'category' => 'regular'],
    ])
        ->and(importCall('parseAppreciationLetters', '3300في2025/3/1 10832في2025/2/27'))->toBe([
            ['letter_number' => '3300', 'letter_date' => '2025-03-01', 'category' => 'regular'],
            ['letter_number' => '10832', 'letter_date' => '2025-02-27', 'category' => 'regular'],
        ])
        ->and(importCall('parseAppreciationLetters', '(11115 )في 10/3/2026'))->toHaveCount(1)
        // رقم بدون تاريخ ما ينضاف (قبل كان ينأرخ بتاريخ اليوم)
        ->and(importCall('parseAppreciationLetters', '18410'))->toBe([]);
});

test('the imported baseline does not overwrite the recalculated next allowance date', function () {
    foreach (range(1, 10) as $g) {
        DB::table('job_grade')->insert(['id' => $g, 'job_grade' => "G{$g}"]);
    }
    foreach (range(1, 11) as $s) {
        DB::table('career_stage')->insert(['id' => $s, 'career_stage' => "S{$s}"]);
    }
    $nullForeignKeys = array_fill_keys([
        'academic_achievement_id', 'first_academic_achievement_id', 'agricultural_risk_id', 'assignment_type_id',
        'children_count_id', 'contract_type_id', 'danager_provision_id', 'driver_allowance_id', 'electric_shock_id',
        'employee_status_id', 'employment_type_id', 'facility_id', 'gender_id', 'marital_status_id',
        'mother_language_id', 'nationality_id', 'night_watchman_id', 'scientific_title_stage_id',
        'security_guard_id', 'spouse_job_id', 'university_service_id',
    ], null);
    $id = DB::table('employees')->insertGetId(array_merge($nullForeignKeys, [
        'full_name' => 'Baseline', 'job_grade_id' => 5, 'career_stage_id' => 3,
        'career_stage_date' => '2026-01-30', 'next_allowance_date' => '2026-10-30', // بعد خصم 3 كتب شكر
    ]));

    (new \App\Services\EmployeeCalculation\CareerTimelineService())->createInitialBaseline(\App\Models\Basic\Employee\Employee::find($id));

    // قبل: كان يكتب 2027-01-30 (تاريخ المرحلة + 12) فوق الحساب
    expect(DB::table('employees')->where('id', $id)->value('next_allowance_date'))->toStartWith('2026-10-30');
});

test('a title matched at another grade is resolved on the same ladder', function () {
    foreach (range(1, 11) as $g) {
        DB::table('job_grade')->insert(['id' => $g, 'job_grade' => "G{$g}"]);
    }
    DB::table('job_categories')->insert(['id' => 19, 'category_name' => 'معاون خدمة']);
    // نفس سلّم النظام (2026-11-26): موظف خدمة (10) → موظف خدمات اقدم (9) → موظف خدمة اقدم (8) → موظف خدمات (7، 6، 5)
    DB::table('job_title')->insert([
        ['id' => 127, 'job_title' => 'موظف خدمات', 'job_category_id' => 19, 'job_grade_id' => 5, 'next_job_title_id' => null],
        ['id' => 126, 'job_title' => 'موظف خدمات', 'job_category_id' => 19, 'job_grade_id' => 6, 'next_job_title_id' => 127],
        ['id' => 125, 'job_title' => 'موظف خدمات', 'job_category_id' => 19, 'job_grade_id' => 7, 'next_job_title_id' => 126],
        ['id' => 124, 'job_title' => 'موظف خدمة اقدم', 'job_category_id' => 19, 'job_grade_id' => 8, 'next_job_title_id' => 125],
        ['id' => 129, 'job_title' => 'موظف خدمات اقدم', 'job_category_id' => 19, 'job_grade_id' => 9, 'next_job_title_id' => 124],
        ['id' => 128, 'job_title' => 'موظف خدمة', 'job_category_id' => 19, 'job_grade_id' => 10, 'next_job_title_id' => 129],
    ]);

    expect(importCall('findOrCreateJobTitle', 'م.خ.اقدم', 8))->toBe(124)      // عنوان قديم انشال + للخلف لعنوان الدرجة 8
        ->and(importCall('findOrCreateJobTitle', 'م.خ.اقدم', 7))->toBe(125)     // عنوان قديم → نفس الدرجة
        ->and(importCall('findOrCreateJobTitle', 'رئيس معاون خدمة اقدم', 5))->toBe(127)
        ->and(importCall('findOrCreateJobTitle', 'موظف خدمات', 6))->toBe(126)   // نفس الاسم بعدة درجات: نفس الدرجة
        ->and(importCall('findOrCreateJobTitle', 'موظف خدمات', 9))->toBe(129)   // للخلف خطوتين
        ->and(importCall('findOrCreateJobTitle', 'موظف خدمة', 10))->toBe(128)
        ->and(importCall('findOrCreateJobTitle', 'موظف خدمات', 11))->toBe(125); // السلّم ما يوصل: يبقى المطابق مع تحذير
});

test('imported letters dated before the stage start are marked used before import (no date change)', function () {
    foreach (range(1, 10) as $g) {
        DB::table('job_grade')->insert(['id' => $g, 'job_grade' => "G{$g}"]);
    }
    foreach (range(1, 11) as $s) {
        DB::table('career_stage')->insert(['id' => $s, 'career_stage' => "S{$s}"]);
    }
    $nullForeignKeys = array_fill_keys([
        'academic_achievement_id', 'first_academic_achievement_id', 'agricultural_risk_id', 'assignment_type_id',
        'children_count_id', 'contract_type_id', 'danager_provision_id', 'driver_allowance_id', 'electric_shock_id',
        'employee_status_id', 'employment_type_id', 'facility_id', 'gender_id', 'marital_status_id',
        'mother_language_id', 'nationality_id', 'night_watchman_id', 'scientific_title_stage_id',
        'security_guard_id', 'spouse_job_id', 'university_service_id',
    ], null);
    $id = DB::table('employees')->insertGetId(array_merge($nullForeignKeys, [
        'full_name' => 'مستورد', 'job_grade_id' => 5, 'career_stage_id' => 3, 'career_stage_date' => '2026-10-18',
    ]));
    $employee = \App\Models\Basic\Employee\Employee::find($id);

    importCall('processAppreciationLetters', $employee, ['appreciation_letters' => '(1045 في 8/1/2026) (34601 في 14/11/2026)']);

    $usage = DB::table('appreciation_letter_usage')->where('employee_id', $id)->get();
    expect($usage)->toHaveCount(1)                                     // قبل المرحلة بس
        ->and($usage->first()->used_for)->toBe('pre_import')
        ->and((int) $usage->first()->months_credited)->toBe(0)
        ->and(DB::table('appreciation_letters')->where('id', $usage->first()->appreciation_letter_id)->value('letter_number'))->toBe('1045');

    // الكتاب المنصرف قبل الاستيراد ما يطلع "متأخر"
    $letter = \App\Models\HR\AppreciationLetter::where('letter_number', '1045')->first();
    expect((new \App\Services\EmployeeCalculation\LateAppreciationLetterService())->plan($employee, $letter)['status'])->toBe('already_used');
});

test('abbreviated titles are expanded', function () {
    expect(importCall('expandTitleAbbreviations', 'م.خ.اقدم'))->toBe('معاون خدمة اقدم')
        ->and(importCall('expandTitleAbbreviations', 'م.خ. اقدم'))->toBe('معاون خدمة اقدم')
        ->and(importCall('expandTitleAbbreviations', 'م. ر.حراس'))->toBe('معاون رئيس حراس')
        ->and(importCall('expandTitleAbbreviations', 'م.ر.سواق'))->toBe('معاون رئيس سواق')
        ->and(importCall('expandTitleAbbreviations', 'م.ملاحظ'))->toBe('معاون ملاحظ')
        ->and(importCall('expandTitleAbbreviations', 'م.مدير حسابات'))->toBe('معاون مدير حسابات')
        ->and(importCall('expandTitleAbbreviations', 'محاسب اقدم'))->toBe('محاسب اقدم');
});

test('a bare number in the penalties column becomes the penalty type with that delay', function () {
    foreach ([['attention', 'لفت النظر', 3, 1], ['warning', 'الإنذار', 6, 2], ['reprimand', 'التوبيخ', 12, 4]] as [$code, $name, $months, $sev]) {
        \App\Models\HR\PenaltyType::create([
            'penalty_code' => $code, 'penalty_name' => $name, 'base_delay_months' => $months,
            'affects_allowance' => true, 'affects_promotion' => true, 'severity_level' => $sev, 'is_active' => true,
        ]);
    }
    $employee = new \App\Models\Basic\Employee\Employee(['career_stage_date' => '2026-06-30']);
    $employee->id = 1;

    expect(importCall('penaltyFromMonthsColumn', $employee, ['penalties' => '3']))
        ->toMatchArray(['penalty_type_name' => 'لفت النظر', 'penalty_date' => '2026-06-30', 'delay_months' => 3])
        ->and(importCall('penaltyFromMonthsColumn', $employee, ['penalties' => 6])['penalty_type_name'])->toBe('الإنذار')
        // الرقم مع إجازة بالملاحظات = تأخير إجازة، مو عقوبة
        ->and(importCall('penaltyFromMonthsColumn', $employee, ['penalties' => '3', 'notes' => 'مجاز بدون راتب']))->toBeNull()
        // رقم ما يطابق أي نوع
        ->and(importCall('penaltyFromMonthsColumn', $employee, ['penalties' => '7']))->toBeNull();
});

test('header variants are normalised', function () {
    $row = importCall('normalizeRowKeys', ['استحقاق قديم' => 46225, 'التحصيل العلمي ' => 'x', ' الاسم الثلاثي' => ' أحمد علي ']);

    expect($row)->toHaveKey('أستحقاق قديم', 46225)
        ->toHaveKey('التحصيل العلمي', 'x')
        ->toHaveKey('الاسم الثلاثي', 'أحمد علي');
});

test('teacher titles come from track + grade; other titles need an exact match', function () {
    foreach (range(1, 10) as $g) {
        DB::table('job_grade')->insert(['id' => $g, 'job_grade' => "G{$g}"]);
    }
    DB::table('job_categories')->insert(['id' => 20, 'category_name' => 'سائق']);
    DB::table('job_title')->insert([
        ['id' => 500, 'job_title' => 'سائق اقدم', 'job_category_id' => 20, 'job_grade_id' => 8],
        ['id' => 501, 'job_title' => 'امين صندوق اقدم', 'job_category_id' => 20, 'job_grade_id' => 7],
    ]);
    (new TeacherJobTitlesSeeder())->run();
    (new TeacherJobTitlesSeeder())->run(); // التكرار ما ينشئ نسخ

    $title = fn (string $name, int $grade) => DB::table('job_title')->where('id', importCall('findOrCreateJobTitle', $name, $grade))->value('job_title');

    // معلم: 8..2 (7 عناوين)، معلم جامعي: 8..1 (8 عناوين)
    expect(DB::table('job_title')->where('job_title', 'like', 'معلم%')->count())->toBe(15)
        ->and($title('معلم جامعي 1', 1))->toBe('معلم جامعي أقدم أول')
        ->and($title('معلم 2', 2))->toBe('معلم أقدم ثاني')
        ->and($title('معلم 2', 5))->toBe('معلم ثاني')
        ->and($title('معلم 2', 4))->toBe('معلم أول')            // ترفّع والعنوان بالملف قديم
        ->and($title('معلم  3', 6))->toBe('معلم ثالث')          // مسافتين
        ->and($title('معلم جامعي 3', 6))->toBe('معلم جامعي ثالث')
        ->and($title('سائق أقدم', 8))->toBe('سائق اقدم')         // أ = ا
        ->and(importCall('findOrCreateJobTitle', 'سائق اقدم', 7))->toBe(500) // نفس الاسم بدرجة ثانية (مع تحذير بالسجل)
        ->and(importCall('findOrCreateJobTitle', 'م.خ. اقدم', 7))->toBeNull(); // قبل: "امين صندوق اقدم"

    // سلسلة الترفيع: معلم ثاني → معلم أول
    $second = DB::table('job_title')->where('job_title', 'معلم ثاني')->first();
    expect(DB::table('job_title')->where('id', $second->next_job_title_id)->value('job_title'))->toBe('معلم أول')
        ->and(DB::table('job_title_rules')->where('job_title_id', $second->id)->value('next_job_title_id'))->toBe($second->next_job_title_id);

    // نهاية السلّم: معلم أقدم → أقدم ثاني (آخره)، معلم جامعي أقدم → أقدم ثاني → أقدم أول (آخره)
    $next = fn (string $name) => DB::table('job_title')->where('id',
        DB::table('job_title_rules')->where('job_title_id', DB::table('job_title')->where('job_title', $name)->value('id'))->value('next_job_title_id')
    )->value('job_title');
    expect($next('معلم أقدم'))->toBe('معلم أقدم ثاني')
        ->and($next('معلم أقدم ثاني'))->toBeNull()
        ->and($next('معلم جامعي أقدم'))->toBe('معلم جامعي أقدم ثاني')
        ->and($next('معلم جامعي أقدم ثاني'))->toBe('معلم جامعي أقدم أول')
        ->and($next('معلم جامعي أقدم أول'))->toBeNull();
});

test('the appointment date column is read under its common names', function (string $header) {
    $row = importCall('normalizeRowKeys', [$header => '15/9/2004', 'الاسم الثلاثي' => 'أحمد']);

    expect(importCall('mapExcelRowToEmployee', $row)['appointment_date'])->toBe('2004-09-15');
})->with(['المباشرة لأول مرة', 'تاريخ التعيين', ' تاريخ  التعيين ', 'المباشرة لاول مرة', 'تاريخ المباشرة', 'تاريخ اول مباشرة']);

test('the females column sets the gender: 1 = female, empty = male, missing column = unchanged', function () {
    $gender = fn (array $row) => importCall('mapExcelRowToEmployee', importCall('normalizeRowKeys', $row + ['الاسم الثلاثي' => 'أحمد']))['gender_id'];

    expect($gender(['اناث' => 1]))->toBe(\App\Models\Basic\Employee\Gender::FEMALE)
        ->and($gender(['اناث' => '1']))->toBe(3)
        ->and($gender(['إناث ' => 'نعم']))->toBe(3)
        ->and($gender(['اناث' => null]))->toBe(2)   // خلية فارغة (defval: null)
        ->and($gender(['اناث' => '']))->toBe(2)
        ->and($gender(['اناث' => 0]))->toBe(2)
        ->and($gender([]))->toBeNull();              // الملف ما بيه العمود

    // عمود بديل فارغ ما يغطي على عمود معبّى بنفس الاسم الموحّد
    expect(importCall('normalizeRowKeys', ['المركز' => null, 'مركز محو الامية' => 'العلوية'])['مركز محو الامية'])->toBe('العلوية')
        ->and(importCall('normalizeRowKeys', ['مركز محو الامية' => 'العلوية', 'المركز' => 'غيرها'])['مركز محو الامية'])->toBe('العلوية');
});

test('the literacy center column becomes the workplace, matched to the full center name', function () {
    foreach (['مركز محو الامية ', 'المركز / المدرسة'] as $header) {
        $row = importCall('normalizeRowKeys', [$header => 'العلوية ', 'الاسم الثلاثي' => 'أحمد']);
        expect(importCall('mapExcelRowToEmployee', $row)['literacy_center_name'])->toBe('العلوية');
    }

    $service = new EmployeeImportService();
    $cache = new ReflectionProperty($service, 'facilitiesCache');
    $cache->setAccessible(true);
    $cache->setValue($service, [
        'العلوية' => 514,                              // مدرسة بنفس الاسم: ما تنختار
        'مركز العلوية لمحو الأمية' => 934,
        'مركز العباسية لمحو الأمية' => 931,
        'مدرسة النخيل للتعليم المسرع' => 971,
        'الشهب الثاقبة للتعليم المسرع' => 398,
        'بطلة كربلاء' => 850,
        'قسم محو الامية' => 7,
        'مركز الاولياء اناث لمحو الأمية' => 918,
        'مركز الأولياء ذكور لمحو الأمية' => 919,
    ]);
    $find = new ReflectionMethod($service, 'findLiteracyCenterFacility');
    $find->setAccessible(true);

    expect($find->invoke($service, 'العلوية'))->toBe(934)
        ->and($find->invoke($service, 'مركز العباسية '))->toBe(931)
        ->and($find->invoke($service, 'النخيل'))->toBe(971)
        ->and($find->invoke($service, 'مدرسة النخيل'))->toBe(971)
        ->and($find->invoke($service, 'مركز العلوية'))->toBe(934)
        ->and($find->invoke($service, 'مدرسة الشهب الثاقبة'))->toBe(398)
        ->and($find->invoke($service, 'بطلة كربلاء'))->toBe(850)
        ->and($find->invoke($service, 'قسم محو الأمية'))->toBe(7)
        ->and($find->invoke($service, 'الاولياء'))->toBeNull()   // ذكور أو إناث؟ يبقى فارغ مع تحذير
        ->and($find->invoke($service, 'غير موجود'))->toBeNull();  // ما ينشئ منشأة
});
