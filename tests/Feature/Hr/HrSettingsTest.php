<?php

use App\Models\Hr\HrSetting;
use App\Models\User;
use App\Services\Hr\HrSettings;
use Spatie\Permission\Models\Permission;

/*
 * صفحة إعدادات الـ HR: القيم المحفوظة تكتب فوق config/hr.php، والمساوية للافتراضي ما تنحفظ.
 */

beforeEach(function () {
    $this->withoutMiddleware([
        \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
        \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
    ]);

    HrSettings::refresh();

    $this->user = User::forceCreate([
        'name' => 'hr', 'email' => 'hr-settings@test.local', 'password' => bcrypt('x'),
        'department_id' => 1, 'url_address' => str_repeat('s', 60), 'Status' => 'active',
    ]);
    foreach (['hr-settings-edit', 'hr-settings-update'] as $p) {
        Permission::findOrCreate($p);
    }
    $this->user->givePermissionTo(['hr-settings-edit', 'hr-settings-update']);
});

afterEach(fn () => HrSettings::refresh());

/** الفورم كما ترسله الصفحة بالقيم الحالية */
function hrSettingsPayload(array $changes = []): array
{
    $settings = [];
    foreach (HrSettings::fields() as $key => $field) {
        $value = HrSettings::current($key);
        $value = match ($field['type']) {
            'bool' => $value ? '1' : '0',
            'int' => $value === null ? '' : (string) $value,
            'lines' => implode("\r\n", (array) $value),
            'signatures' => array_map(fn ($s) => [
                'title' => $s['title'],
                'mode' => $s['name'] === 'creator' ? 'creator' : ($s['name'] === null ? 'blank' : 'text'),
                'name' => in_array($s['name'], [null, 'creator'], true) ? '' : $s['name'],
            ], $value),
            default => $value,
        };
        data_set($settings, $key, $changes[$key] ?? $value);
    }

    return ['settings' => $settings];
}

test('saving the page unchanged stores nothing', function () {
    $this->actingAs($this->user)
        ->put(route('hr.settings.update'), hrSettingsPayload())
        ->assertRedirect(route('hr.settings.edit'))
        ->assertSessionHas('recalculate', false);

    expect(HrSetting::count())->toBe(0);
});

test('a changed value overrides config and flags recalculation', function () {
    $this->actingAs($this->user)
        ->put(route('hr.settings.update'), hrSettingsPayload([
            'allowances.min_months_before_promotion_to_stop_allowances' => '6',
            'print.order.signatory.name' => 'اسم جديد',
            'print.order.org_lines' => "سطر 1\r\n\r\n  سطر 2  ",
            'print.order.types.allowance.copies_to' => '',
        ]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('recalculate', true);

    expect(config('hr.allowances.min_months_before_promotion_to_stop_allowances'))->toBe(6)
        ->and(config('hr.print.order.signatory.name'))->toBe('اسم جديد')
        ->and(config('hr.print.order.org_lines'))->toBe(['سطر 1', 'سطر 2'])
        ->and(config('hr.print.order.types.allowance.copies_to'))->toBeNull()
        ->and(HrSetting::pluck('key')->sort()->values()->all())->toBe([
            'allowances.min_months_before_promotion_to_stop_allowances',
            'print.order.org_lines',
            'print.order.signatory.name',
        ])
        ->and(config('hr_defaults.allowances.min_months_before_promotion_to_stop_allowances'))->toBe(12);
});

test('setting a value back to the default deletes its row', function () {
    HrSettings::save(hrSettingsPayload(['allowances.max_career_stage' => '11'])['settings'], null);
    expect(HrSetting::where('key', 'allowances.max_career_stage')->exists())->toBeTrue();

    HrSettings::save(hrSettingsPayload(['allowances.max_career_stage' => (string) HrSettings::default('allowances.max_career_stage')])['settings'], null);

    expect(HrSetting::count())->toBe(0)
        ->and(config('hr.allowances.max_career_stage'))->toBe(HrSettings::default('allowances.max_career_stage'));
});

test('committee and signatures rows are normalised and blank rows dropped', function () {
    HrSettings::save(hrSettingsPayload([
        'print.order.committee' => [
            ['name' => ' أ ', 'role' => 'ر', 'sign_name' => 'ت', 'sign_title' => 'ص'],
            'n1' => ['name' => '', 'role' => '', 'sign_name' => '', 'sign_title' => ''],
        ],
        'print.signatures' => [
            ['title' => 'المنظِّم', 'mode' => 'creator', 'name' => 'يتجاهل'],
            ['title' => 'المدير', 'mode' => 'text', 'name' => 'فلان'],
            ['title' => 'شعبة', 'mode' => 'blank', 'name' => ''],
            ['title' => '', 'mode' => 'text', 'name' => 'بدون صفة'],
        ],
    ])['settings'], $this->user->id);

    expect(config('hr.print.order.committee'))->toEqual([['name' => 'أ', 'role' => 'ر', 'sign_name' => 'ت', 'sign_title' => 'ص']])
        ->and(config('hr.print.signatures'))->toEqual([
            ['title' => 'المنظِّم', 'name' => 'creator'],
            ['title' => 'المدير', 'name' => 'فلان'],
            ['title' => 'شعبة', 'name' => null],
        ]);
});

test('invalid values are rejected', function () {
    $this->actingAs($this->user)
        ->put(route('hr.settings.update'), hrSettingsPayload([
            'allowances.behavior_after_max_stage' => 'whatever',
            'allowances.max_career_stage' => '',
        ]))
        ->assertSessionHasErrors(['settings.allowances.behavior_after_max_stage', 'settings.allowances.max_career_stage']);

    expect(HrSetting::count())->toBe(0);
});

test('reset restores one group only', function () {
    HrSettings::save(hrSettingsPayload([
        'promotion_limits.diploma_grade_3_min_experience' => '18',
        'print.order.title' => 'عنوان',
    ])['settings'], null);

    $this->actingAs($this->user)
        ->post(route('hr.settings.reset'), ['group' => 'promotions'])
        ->assertRedirect(route('hr.settings.edit'))
        ->assertSessionHas('recalculate', true);

    expect(config('hr.promotion_limits.diploma_grade_3_min_experience'))->toBe(HrSettings::default('promotion_limits.diploma_grade_3_min_experience'))
        ->and(config('hr.print.order.title'))->toBe('عنوان');
});

test('the page shows the current values and needs the permission', function () {
    HrSettings::save(hrSettingsPayload(['print.order.signatory.name' => 'موقّع الاختبار'])['settings'], null);

    $this->actingAs($this->user)
        ->get(route('hr.settings.edit'))
        ->assertOk()
        ->assertSee('موقّع الاختبار')
        ->assertSee('قواعد العلاوات')
        ->assertSee('معدّل');

    $other = User::forceCreate([
        'name' => 'x', 'email' => 'x@test.local', 'password' => bcrypt('x'),
        'department_id' => 1, 'url_address' => str_repeat('x', 60), 'Status' => 'active',
    ]);
    $this->actingAs($other)->get(route('hr.settings.edit'))->assertForbidden();
});

test('overrides survive config caching (defaults restored before applying)', function () {
    HrSettings::save(hrSettingsPayload(['print.order.title' => 'معدّل'])['settings'], null);
    HrSetting::query()->delete();

    // config('hr') لسه بيه القيمة القديمة كأنها من config:cache؛ apply يرجعها للأصل
    \Illuminate\Support\Facades\Cache::forget(HrSettings::CACHE_KEY);
    HrSettings::apply();

    expect(config('hr.print.order.title'))->toBe(HrSettings::default('print.order.title'));
});
