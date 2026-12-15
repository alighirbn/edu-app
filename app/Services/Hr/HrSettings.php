<?php

namespace App\Services\Hr;

use App\Models\Hr\HrSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * إعدادات الـ HR القابلة للتعديل من الواجهة (صفحة hr.settings.edit).
 *
 * - config/hr.php = القيم الافتراضية. كل سطر بجدول hr_settings يكتب فوق مفتاح منه.
 * - apply() ينادى من AppServiceProvider::boot، فكل config('hr.…') بالكود يقرأ القيمة المعدّلة بدون أي تغيير.
 * - القيمة المساوية للافتراضي ما تنحفظ (السطر ينحذف)، حتى تغيير الملف يوصل لها.
 */
class HrSettings
{
    public const CACHE_KEY = 'hr_settings.overrides';

    private const DATE_METHODS = [
        'eligibility_date' => 'تاريخ الاستحقاق الأصلي (الموصى به)',
        'order_date' => 'تاريخ إصدار الأمر الإداري',
        'execution_date' => 'تاريخ تنفيذ الأمر',
    ];

    /** المجموعات بترتيب الصفحة. recalculate = تغييرها يحتاج إعادة حساب الكل. */
    public static function groups(): array
    {
        return [
            'allowances' => ['title' => 'قواعد العلاوات', 'recalculate' => true],
            'promotions' => ['title' => 'قواعد الترفيع وحدود الشهادة', 'recalculate' => true],
            'orders' => ['title' => 'تنفيذ الأوامر الإدارية', 'recalculate' => false,
                'note' => 'يأثر على الأوامر اللي تتنفذ بعد الحفظ، مو على المنفّذة.'],
            'print_order' => ['title' => 'طباعة الأوامر الإدارية: الترويسة واللجنة والموقّع', 'recalculate' => false],
            'print_allowance' => ['title' => 'طباعة أمر العلاوة', 'recalculate' => false],
            'print_promotion' => ['title' => 'طباعة أمر الترفيع', 'recalculate' => false],
            'print_protocol' => ['title' => 'طباعة محضر الترقية والترفيع', 'recalculate' => false],
            'print_decision' => ['title' => 'طباعة قرار الترقية والترفيع', 'recalculate' => false],
            'print_correction' => ['title' => 'طباعة أمر التصويب', 'recalculate' => false],
            'advanced' => ['title' => 'إعدادات تقنية (متقدم)', 'recalculate' => false,
                'note' => '⚠️ تخص الخادم. تفعيل Queue بدون تشغيل php artisan queue:work يوقف التنفيذ والاستيراد وإعادة الحساب.'],
        ];
    }

    /**
     * الحقول: المفتاح بعد "hr." => التعريف.
     * types: bool, int, select, text, textarea, lines (سطر لكل عنصر), committee, signatures.
     * nullable = الفارغ مسموح (null). default = إذا المفتاح ما موجود بالملف.
     */
    public static function fields(): array
    {
        $preambleHelp = 'الرموز: :year = سنة تاريخ الأمر، :members = أعضاء اللجنة، :range = أول وآخر تسلسل.';
        $copiesHelp = 'سطر لكل جهة. فارغ = النسخ المشتركة للأوامر.';

        return [
            // ───── قواعد العلاوات ─────
            'allowances.allow_after_max_grade' => ['group' => 'allowances', 'type' => 'bool',
                'label' => 'السماح بالعلاوة بعد آخر درجة',
                'help' => 'الموظف اللي وصل حد ترفيعه يستمر بالعلاوات السنوية.'],
            'allowances.max_career_stage' => ['group' => 'allowances', 'type' => 'int', 'min' => 1, 'max' => 99,
                'label' => 'الحد الأقصى للمراحل', 'help' => 'عادةً 11 مرحلة لكل درجة.'],
            'allowances.behavior_after_max_stage' => ['group' => 'allowances', 'type' => 'select',
                'label' => 'سلوك العلاوة بعد المرحلة القصوى',
                'options' => ['continue' => 'يستمر بالعلاوات (12، 13، ...)', 'stop' => 'يتوقف', 'salary_only' => 'زيادة راتب فقط بدون تغيير المرحلة'],
                'help' => 'يعمل فقط إذا "السماح بالعلاوة بعد آخر درجة" مفعّل.'],
            'allowances.absolute_max_career_stage' => ['group' => 'allowances', 'type' => 'int', 'min' => 1, 'max' => 99, 'nullable' => true,
                'label' => 'الحد الأقصى المطلق للمراحل', 'help' => 'فارغ = غير محدود.'],
            'allowances.allowance_calculation_method' => ['group' => 'allowances', 'type' => 'select',
                'label' => 'مقدار العلاوة بعد المرحلة القصوى',
                'options' => ['higher_grade' => 'مقدار علاوة الدرجة الأعلى', 'same_grade' => 'مقدار علاوة نفس الدرجة']],
            'allowances.min_months_before_promotion_to_stop_allowances' => ['group' => 'allowances', 'type' => 'int', 'min' => 0, 'max' => 120,
                'label' => 'أشهر قبل الترفيع لإيقاف العلاوات',
                'help' => 'الموظف اللي اكتمل حد علاواته: العلاوة الإضافية تنعطى بس إذا تسبق الترفيع بهذا العدد من الأشهر أو أكثر.'],

            // ───── قواعد الترفيع ─────
            'promotions.auto_update_job_title' => ['group' => 'promotions', 'type' => 'bool',
                'label' => 'تحديث العنوان الوظيفي تلقائياً عند الترفيع', 'help' => 'حسب سلّم العناوين.'],
            'promotion_limits.enabled' => ['group' => 'promotions', 'type' => 'bool',
                'label' => 'تفعيل حدود الترفيع حسب الشهادة'],
            'promotion_limits.max_stage_in_allowance_path' => ['group' => 'promotions', 'type' => 'int', 'min' => 1, 'max' => 99,
                'label' => 'الحد الأقصى للمراحل في مسار العلاوات',
                'help' => 'بعد حد الترفيع يستمر بالعلاوات لحد هذه المرحلة من كل درجة بالمسار.'],
            'promotion_limits.diploma_grade_3_min_experience' => ['group' => 'promotions', 'type' => 'int', 'min' => 0, 'max' => 60,
                'label' => 'سنوات الخدمة للدبلوم (إداري) للترفيع للدرجة 3'],
            'promotion_limits.diploma_grade_2_min_experience' => ['group' => 'promotions', 'type' => 'int', 'min' => 0, 'max' => 60,
                'label' => 'سنوات الخدمة للدبلوم (إداري) للترفيع للدرجة 2'],

            // ───── تنفيذ الأوامر ─────
            'administrative_orders.promotion_date_calculation_method' => ['group' => 'orders', 'type' => 'select',
                'label' => 'تاريخ الدرجة الجديد عند تنفيذ أمر الترفيع', 'options' => self::DATE_METHODS],
            'administrative_orders.allowance_date_calculation_method' => ['group' => 'orders', 'type' => 'select',
                'label' => 'تاريخ المرحلة الجديد عند تنفيذ أمر العلاوة', 'options' => self::DATE_METHODS],

            // ───── طباعة الأوامر: مشترك ─────
            'print.order.ministry' => ['group' => 'print_order', 'type' => 'text', 'label' => 'الوزارة (يمين الترويسة)'],
            'print.order.org_lines' => ['group' => 'print_order', 'type' => 'lines', 'label' => 'الجهة (يسار الترويسة)', 'help' => 'سطر لكل سطر.'],
            'print.order.division' => ['group' => 'print_order', 'type' => 'text', 'label' => 'الشعبة'],
            'print.order.title' => ['group' => 'print_order', 'type' => 'text', 'label' => 'عنوان الأمر'],
            'print.order.signatory.name' => ['group' => 'print_order', 'type' => 'text', 'label' => 'اسم الموقّع (المدير العام)'],
            'print.order.signatory.title' => ['group' => 'print_order', 'type' => 'text', 'label' => 'صفة الموقّع'],
            'print.order.committee' => ['group' => 'print_order', 'type' => 'committee', 'label' => 'لجنة الترقية والترفيع',
                'help' => 'الاسم والصفة يطلعون بالديباجة (:members)، واسم وصفة التوقيع تحت التواقيع. الأول = مدير القسم.'],
            'print.order.copies_to' => ['group' => 'print_order', 'type' => 'lines', 'label' => 'نسخة منه إلى (مشترك)', 'help' => 'سطر لكل جهة.'],

            // ───── أمر العلاوة ─────
            'print.order.types.allowance.subject' => ['group' => 'print_allowance', 'type' => 'text', 'label' => 'الموضوع'],
            'print.order.types.allowance.preamble' => ['group' => 'print_allowance', 'type' => 'textarea', 'label' => 'الديباجة', 'help' => $preambleHelp],
            'print.order.types.allowance.copies_to' => ['group' => 'print_allowance', 'type' => 'lines', 'nullable' => true, 'label' => 'نسخة منه إلى', 'help' => $copiesHelp],
            'print.order.types.allowance.frame' => ['group' => 'print_allowance', 'type' => 'bool', 'default' => true, 'label' => 'إطار حول الصفحة الأولى'],

            // ───── أمر الترفيع ─────
            'print.order.types.promotion.subject' => ['group' => 'print_promotion', 'type' => 'text', 'label' => 'الموضوع'],
            'print.order.types.promotion.preamble' => ['group' => 'print_promotion', 'type' => 'textarea', 'label' => 'الديباجة', 'help' => $preambleHelp],
            'print.order.types.promotion.copies_to' => ['group' => 'print_promotion', 'type' => 'lines', 'nullable' => true, 'label' => 'نسخة منه إلى', 'help' => $copiesHelp],
            'print.order.types.promotion.frame' => ['group' => 'print_promotion', 'type' => 'bool', 'default' => true, 'label' => 'إطار حول الصفحة الأولى'],

            // ───── المحضر ─────
            'print.order.types.protocol.subject' => ['group' => 'print_protocol', 'type' => 'text', 'label' => 'الموضوع'],
            'print.order.types.protocol.preamble' => ['group' => 'print_protocol', 'type' => 'textarea', 'label' => 'الديباجة', 'help' => $preambleHelp],
            'print.order.types.protocol.copies_to' => ['group' => 'print_protocol', 'type' => 'lines', 'nullable' => true, 'label' => 'نسخة منه إلى', 'help' => $copiesHelp],
            'print.order.types.protocol.frame' => ['group' => 'print_protocol', 'type' => 'bool', 'default' => true, 'label' => 'إطار حول الصفحة الأولى'],

            // ───── القرار ─────
            'print.order.types.decision.subject' => ['group' => 'print_decision', 'type' => 'text', 'label' => 'الموضوع'],
            'print.order.types.decision.preamble' => ['group' => 'print_decision', 'type' => 'textarea', 'label' => 'الديباجة',
                'help' => $preambleHelp . ' :protocol = عدد وتاريخ المحضر.'],
            'print.order.types.decision.copies_to' => ['group' => 'print_decision', 'type' => 'lines', 'nullable' => true, 'label' => 'نسخة منه إلى', 'help' => $copiesHelp],
            'print.order.types.decision.frame' => ['group' => 'print_decision', 'type' => 'bool', 'default' => true, 'label' => 'إطار حول الصفحة الأولى'],
            'print.order.types.decision.committee_signatures' => ['group' => 'print_decision', 'type' => 'bool', 'default' => true, 'label' => 'تواقيع اللجنة'],

            // ───── أمر التصويب ─────
            'print.header_lines' => ['group' => 'print_correction', 'type' => 'lines', 'label' => 'أسطر الترويسة', 'help' => 'سطر لكل سطر (تُستعمل بالطباعة وملف Excel).'],
            'print.signatures' => ['group' => 'print_correction', 'type' => 'signatures', 'label' => 'التواقيع'],
            'print.copies_to' => ['group' => 'print_correction', 'type' => 'lines', 'nullable' => true, 'label' => 'نسخة منه إلى', 'help' => 'سطر لكل جهة.'],

            // ───── تقني ─────
            'use_queue' => ['group' => 'advanced', 'type' => 'bool', 'label' => 'تشغيل العمليات الثقيلة بالخلفية (Queue)',
                'help' => 'تنفيذ الأوامر، إعادة الحساب الجماعية، واستيراد Excel. يحتاج php artisan queue:work شغّال.'],
            'recalculation.use_queue' => ['group' => 'advanced', 'type' => 'bool', 'label' => 'إعادة الحساب الجماعية عبر القفل وصفحة المراقبة',
                'help' => 'مطفي = حلقة بسيطة بدون قفل. ما يحدد Queue أو لا.'],
            'recalculation.batch_size' => ['group' => 'advanced', 'type' => 'int', 'min' => 1, 'max' => 10000, 'label' => 'حجم دفعة إعادة الحساب'],
            'administrative_orders.use_queue_for_recalculation' => ['group' => 'advanced', 'type' => 'bool', 'label' => 'إعادة الحساب بعد تنفيذ الأمر عبر القفل'],
            'administrative_orders.bulk_insert_chunk_size' => ['group' => 'advanced', 'type' => 'int', 'min' => 1, 'max' => 10000, 'label' => 'حجم دفعة الإدخال عند إنشاء أمر'],
            'administrative_orders.execution_chunk_size' => ['group' => 'advanced', 'type' => 'int', 'min' => 1, 'max' => 10000, 'label' => 'حجم دفعة تنفيذ الأمر'],
        ];
    }

    /** يكتب القيم المحفوظة فوق config('hr'). القيم الأصلية تنحفظ بـ hr_defaults. */
    public static function apply(): void
    {
        // بعد config:cache الملف المخزّن بيه hr معدّل، فنرجع للأصل كل مرة قبل التطبيق
        if (is_array(config('hr_defaults'))) {
            config(['hr' => config('hr_defaults')]);
        } else {
            config(['hr_defaults' => config('hr')]);
        }

        $fields = static::fields();
        foreach (static::overrides() as $key => $value) {
            if (isset($fields[$key])) {
                config(["hr.{$key}" => $value]);
            }
        }
    }

    /** key => value للمحفوظ. أي خطأ بالقاعدة (قبل migrate مثلاً) = ولا شي. */
    public static function overrides(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn () => HrSetting::pluck('value', 'key')->all());
        } catch (\Throwable) {
            return [];
        }
    }

    public static function default(string $key): mixed
    {
        return data_get(config('hr_defaults', []), $key, static::fields()[$key]['default'] ?? null);
    }

    public static function current(string $key): mixed
    {
        return data_get(config('hr', []), $key, static::fields()[$key]['default'] ?? null);
    }

    public static function isOverridden(string $key): bool
    {
        return array_key_exists($key, static::overrides());
    }

    /** قواعد التحقق لـ $request->input('settings') */
    public static function rules(): array
    {
        $rules = ['settings' => ['required', 'array']];

        foreach (static::fields() as $key => $field) {
            $name = "settings.{$key}";
            $required = ($field['nullable'] ?? false) ? 'nullable' : 'required';

            switch ($field['type']) {
                case 'bool':
                    $rules[$name] = ['nullable', 'boolean'];
                    break;
                case 'int':
                    $rules[$name] = [$required, 'integer', 'min:' . $field['min'], 'max:' . $field['max']];
                    break;
                case 'select':
                    $rules[$name] = ['required', 'in:' . implode(',', array_keys($field['options']))];
                    break;
                case 'text':
                    $rules[$name] = ['required', 'string', 'max:500'];
                    break;
                case 'textarea':
                case 'lines':
                    $rules[$name] = [$required, 'string', 'max:10000'];
                    break;
                case 'committee':
                    $rules[$name] = ['nullable', 'array'];
                    foreach (['name', 'role', 'sign_name', 'sign_title'] as $col) {
                        $rules["{$name}.*.{$col}"] = ['nullable', 'string', 'max:500'];
                    }
                    break;
                case 'signatures':
                    $rules[$name] = ['nullable', 'array'];
                    $rules["{$name}.*.title"] = ['nullable', 'string', 'max:500'];
                    $rules["{$name}.*.mode"] = ['nullable', 'in:creator,blank,text'];
                    $rules["{$name}.*.name"] = ['nullable', 'string', 'max:500'];
                    break;
            }
        }

        return $rules;
    }

    /** أسماء الحقول برسائل التحقق */
    public static function attributes(): array
    {
        $attributes = [];
        foreach (static::fields() as $key => $field) {
            $attributes["settings.{$key}"] = $field['label'];
        }

        return $attributes;
    }

    /** يحوّل قيمة الفورم لنفس شكل config/hr.php */
    public static function normalize(string $key, mixed $input): mixed
    {
        $field = static::fields()[$key];
        $nullable = $field['nullable'] ?? false;

        switch ($field['type']) {
            case 'bool':
                return (bool) $input;
            case 'int':
                return ($input === null || $input === '') && $nullable ? null : (int) $input;
            case 'select':
            case 'text':
                return trim((string) $input);
            case 'textarea':
                return trim(str_replace("\r\n", "\n", (string) $input));
            case 'lines':
                $lines = array_values(array_filter(
                    array_map('trim', preg_split('/\R/u', (string) $input)),
                    fn ($line) => $line !== ''
                ));

                return $lines === [] && $nullable ? null : $lines;
            case 'committee':
                return array_values(array_filter(array_map(fn ($row) => [
                    'name' => trim((string) ($row['name'] ?? '')),
                    'role' => trim((string) ($row['role'] ?? '')),
                    'sign_name' => trim((string) ($row['sign_name'] ?? '')),
                    'sign_title' => trim((string) ($row['sign_title'] ?? '')),
                ], (array) $input), fn ($row) => implode('', $row) !== ''));
            case 'signatures':
                $rows = [];
                foreach ((array) $input as $row) {
                    $title = trim((string) ($row['title'] ?? ''));
                    if ($title === '') {
                        continue;
                    }
                    $name = match ($row['mode'] ?? 'blank') {
                        'creator' => 'creator',
                        'text' => trim((string) ($row['name'] ?? '')) ?: null,
                        default => null,
                    };
                    $rows[] = ['title' => $title, 'name' => $name];
                }

                return $rows;
        }

        return $input;
    }

    /**
     * يحفظ كل الحقول من الفورم (بعد التحقق). يرجّع المفاتيح اللي تغيّرت قيمتها الفعلية.
     */
    public static function save(array $settings, ?int $userId): array
    {
        $changed = [];

        DB::transaction(function () use ($settings, $userId, &$changed) {
            foreach (static::fields() as $key => $field) {
                $value = static::normalize($key, data_get($settings, $key));

                if (!static::same($value, static::current($key))) {
                    $changed[] = $key;
                }

                if (static::same($value, static::default($key))) {
                    HrSetting::where('key', $key)->delete();
                } else {
                    HrSetting::updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => $userId]);
                }
            }
        });

        static::refresh();

        return $changed;
    }

    /** يرجّع مجموعة (أو الكل إذا null) للقيم الافتراضية. يرجّع المفاتيح اللي تغيّرت. */
    public static function reset(?string $group = null): array
    {
        $keys = array_keys(array_filter(static::fields(), fn ($f) => $group === null || $f['group'] === $group));
        $changed = array_values(array_filter($keys, fn ($key) => !static::same(static::current($key), static::default($key))));

        HrSetting::whereIn('key', $keys)->delete();
        static::refresh();

        return $changed;
    }

    /** هل بين المفاتيح شي يحتاج إعادة حساب الكل؟ */
    public static function needsRecalculation(array $keys): bool
    {
        $fields = static::fields();
        $groups = static::groups();

        foreach ($keys as $key) {
            if ($groups[$fields[$key]['group']]['recalculate'] ?? false) {
                return true;
            }
        }

        return false;
    }

    /** مقارنة بدون ترتيب المفاتيح (MySQL JSON يعيد ترتيبها) */
    public static function same(mixed $a, mixed $b): bool
    {
        return static::canonical($a) === static::canonical($b);
    }

    private static function canonical(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        $value = array_map([static::class, 'canonical'], $value);
        if (!array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }

    public static function refresh(): void
    {
        Cache::forget(self::CACHE_KEY);
        static::apply();
    }
}
