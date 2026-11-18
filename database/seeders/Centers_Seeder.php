<?php

namespace Database\Seeders;

use App\Models\Basic\Facility\Facility;
use App\Models\Basic\Facility\Facility_Type;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * مراكز محو الأمية ومدارس التعليم المسرع (المصدر: ورقة "المراكز" في "النجف جميع البيانات.xlsx").
 * تُربط تحت "قسم محو الامية". آمن للتشغيل أكثر من مرة (يتخطى الأسماء الموجودة).
 *
 * مدارس التعليم المسرع الموجودة مسبقاً في Schools_Seeder (بأسماء مختلفة قليلاً) مستثناة هنا:
 * الجواهر، الحزام الأخضر، الجنائن المعلقة، الشهب الثاقبة، ام ابيها، الرحيق، الطارق.
 */
class Centers_Seeder extends Seeder
{
    private const SCHOOL_TYPE_ID = 10; // مدرسة (نفس قيمة Schools_Seeder)
    private const STAGE_PRIMARY = 2;   // ابتدائي
    private const GENDER_FEMALE = 1;
    private const GENDER_MALE = 2;
    private const GENDER_MIXED = 3;

    private array $literacyCenters = [
        'مركز الاولياء اناث لمحو الأمية',
        'مركز الأولياء ذكور لمحو الأمية',
        'مركز الجنان لمحو الأمية',
        'مركز اكاديمية الشرطة لمحو الأمية',
        'مركز الانصار لمحو الأمية',
        'مركز السدير لمحو الأمية',
        'مركز الشهيد حسن شحاته لمحو الأمية',
        'مركز نور العلم لمحو الأمية',
        'مركز الرباب لمحو الأمية',
        'مركز الوتر لمحو الأمية',
        'مركز محمد تقي الخوئي لمحو الأمية',
        'مركز السلام لمحو الأمية',
        'مركز ام سلمة لمحو الأمية',
        'مركز العباسية لمحو الأمية',
        'مركز مسلم بن عقيل لمحو الأمية',
        'مركز اسوان لمحو الأمية',
        'مركز العلوية لمحو الأمية',
        'مركز ابن رشد لمحو الأمية',
        'مركز سفير الحسين لمحو الأمية',
        'مركز المسار لمحو الأمية',
        'مركز الثبات لمحو الأمية',
        'مركز الانفال لمحو الأمية',
        'مركز سامراء لمحو الأمية',
        'مركز تاج الدين لمحو الأمية',
        'مركز القبس لمحو الأمية',
        'مركز العلم نور لمحو الأمية',
        'مركز الحيرة لمحو الأمية',
        'مركز النعمان لمحو الأمية',
        'مركز الحرية لمحو الأمية',
        'مركز الطف لمحو الأمية',
        'مركز العامل لمحو الأمية',
    ];

    private array $acceleratedSchools = [
        'مدرسة البيت المعمور للتعليم المسرع',
        'مدرسة الكنز للتعليم المسرع',
        'مدرسة مدينة العلم للتعليم المسرع',
        'مدرسة النبراس للتعليم المسرع',
        'مدرسة اعلام الدين للتعليم المسرع',
        'مدرسة الأقمار المنيرة للتعليم المسرع',
        'مدرسة الركن اليماني للتعليم المسرع',
        'مدرسة يثرب للتعليم المسرع',
        'مدرسة حياة شرارة للتعليم المسرع',
        'مدرسة طريق الامل للتعليم المسرع',
        'مدرسة ابواب الامل للتعليم المسرع',
        'مدرسة وطن السلام للتعليم المسرع',
        'مدرسة السمو للتعليم المسرع',
        'مدرسة زنة العرش للتعليم المسرع',
        'مدرسة الازل للتعليم المسرع',
        'مدرسة الوادي المقدس للتعليم المسرع',
        'مدرسة هاجر للتعليم المسرع',
        'مدرسة الانجم الزاهرة للتعليم المسرع',
        'مدرسة البقعه المباركة للتعليم المسرع',
        'مدرسة ضياء العلم للتعليم المسرع',
        'مدرسة الشيخ الكرباسي للتعليم المسرع',
        'مدرسة الرواسي للتعليم المسرع',
        'مدرسة النخيل للتعليم المسرع',
        'مدرسة ارض الخير للتعليم المسرع',
        'مدرسة الهلال للتعليم المسرع',
        'مدرسة در النجف للتعليم المسرع',
    ];

    public function run(): void
    {
        $parentId = Facility::where('name', 'قسم محو الامية')->value('id');
        $centerTypeId = Facility_Type::firstOrCreate(['facility_types' => 'مركز'])->id;

        foreach ($this->literacyCenters as $name) {
            $this->seed($name, $centerTypeId, $parentId);
        }
        foreach ($this->acceleratedSchools as $name) {
            $this->seed($name, self::SCHOOL_TYPE_ID, $parentId);
        }
    }

    private function seed(string $name, int $typeId, ?int $parentId): void
    {
        if (Facility::where('name', $name)->exists()) {
            return;
        }

        Facility::create([
            'department_id' => 1,
            'facility_parent_id' => $parentId,
            'facility_type_id' => $typeId,
            'name' => $name,
            'is_main_school' => 1,
            'url_address' => Str::random(60),
            'established_year' => 0,
            'duality_id' => 1,
            'main_section_id' => 1,
            'school_gender_id' => $this->gender($name),
            'school_invironment_id' => 1,
            'school_property_id' => 1,
            'school_stage_id' => self::STAGE_PRIMARY,
            'school_time_id' => 1,
            'province_id' => 1,
        ]);
    }

    private function gender(string $name): int
    {
        if (str_contains($name, 'اناث')) {
            return self::GENDER_FEMALE;
        }
        if (str_contains($name, 'ذكور')) {
            return self::GENDER_MALE;
        }
        return self::GENDER_MIXED;
    }
}
