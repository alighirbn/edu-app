{{--
    إعدادات الـ HR: كل قيمة تكتب فوق config/hr.php (App\Services\Hr\HrSettings).
    القيمة المساوية للافتراضي ما تنحفظ، و"استرجاع الافتراضي" يحذف المحفوظ للمجموعة.
--}}
@php
    $settings = \App\Services\Hr\HrSettings::class;

    $inputName = fn (string $key) => 'settings[' . str_replace('.', '][', $key) . ']';
    $inputId = fn (string $key) => 's_' . str_replace('.', '_', $key);
    $display = function ($value) {
        if (is_bool($value)) return $value ? 'مفعّل' : 'مطفي';
        if ($value === null) return 'فارغ';
        return (string) $value;
    };
    $inputClass = 'block mt-1 w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm';
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('إعدادات الموارد البشرية') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="p-4 rounded bg-green-50 text-green-800">{{ session('success') }}</div>
            @endif

            @if (session('recalculate'))
                <div class="p-4 rounded bg-yellow-50 text-yellow-800">
                    ⚠️ تغيّرت قواعد الحساب. تواريخ الاستحقاق المحفوظة للموظفين ما تتحدث لحد ما تعيد حساب الكل.
                    @can('hr-promotions-recalculate-all-form')
                        <a href="{{ route('hr.promotions.recalculate.all.form') }}" class="font-semibold underline">إعادة حساب الكل</a>
                    @endcan
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded bg-red-50 text-red-800">
                    <p class="font-semibold mb-1">ما انحفظت الإعدادات:</p>
                    <ul class="list-disc pr-5 text-sm">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-4 text-sm text-gray-700 space-y-2">
                <p>القيم الافتراضية بملف <code>config/hr.php</code>. القيمة اللي تغيّرها هنا تُستعمل بدلها، والحقل المعدّل عليه علامة <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-700 text-xs">معدّل</span>.</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($groups as $id => $group)
                        <a href="#group-{{ $id }}" class="px-3 py-1 rounded-full bg-gray-100 text-gray-700 hover:bg-gray-200">{{ $group['title'] }}</a>
                    @endforeach
                </div>
            </div>

            {{-- فورمات الاسترجاع خارج فورم الحفظ (الأزرار تشير لها بـ form=) --}}
            @foreach ($groups as $id => $group)
                <form id="reset-{{ $id }}" method="POST" action="{{ route('hr.settings.reset') }}" class="hidden">
                    @csrf
                    <input type="hidden" name="group" value="{{ $id }}">
                </form>
            @endforeach

            <form method="POST" action="{{ route('hr.settings.update') }}" class="space-y-6">
                @csrf
                @method('PUT')

                @foreach ($groups as $id => $group)
                    <section id="group-{{ $id }}" class="bg-white shadow-sm sm:rounded-lg p-6 scroll-mt-24">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-3 mb-4">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">{{ $group['title'] }}</h3>
                                @if ($group['recalculate'])
                                    <p class="text-xs text-yellow-700 mt-1">تغييرها يحتاج إعادة حساب الكل بعد الحفظ.</p>
                                @endif
                                @if (!empty($group['note']))
                                    <p class="text-xs text-gray-500 mt-1">{{ $group['note'] }}</p>
                                @endif
                            </div>
                            <button type="submit" form="reset-{{ $id }}"
                                    onclick="return confirm('ترجيع كل قيم «{{ $group['title'] }}» للافتراضي؟')"
                                    class="text-xs px-3 py-1.5 rounded border border-gray-300 text-gray-600 hover:bg-gray-50">
                                استرجاع الافتراضي
                            </button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-5">
                            @foreach ($group['fields'] as $key => $field)
                                @php
                                    $name = $inputName($key);
                                    $id_ = $inputId($key);
                                    $current = $settings::current($key);
                                    $default = $settings::default($key);
                                    $overridden = $settings::isOverridden($key);
                                    $wide = in_array($field['type'], ['textarea', 'lines', 'committee', 'signatures']);
                                    $old = old('settings.' . $key);
                                @endphp
                                <div class="{{ $wide ? 'md:col-span-2' : '' }}">
                                    <div class="flex items-center gap-2">
                                        @if ($field['type'] !== 'bool')
                                            <label for="{{ $id_ }}" class="font-medium text-sm text-gray-700">{{ $field['label'] }}</label>
                                        @endif
                                        @if ($overridden)
                                            <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-700 text-xs">معدّل</span>
                                        @endif
                                    </div>

                                    @switch($field['type'])
                                        @case('bool')
                                            @php $checked = $old !== null ? (bool) $old : (bool) $current; @endphp
                                            <input type="hidden" name="{{ $name }}" value="0">
                                            <label class="inline-flex items-center gap-2 mt-1 cursor-pointer">
                                                <input type="checkbox" id="{{ $id_ }}" name="{{ $name }}" value="1" @checked($checked)
                                                       class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                                <span class="font-medium text-sm text-gray-700">{{ $field['label'] }}</span>
                                            </label>
                                            @break

                                        @case('int')
                                            <input type="number" id="{{ $id_ }}" name="{{ $name }}" min="{{ $field['min'] }}" max="{{ $field['max'] }}"
                                                   value="{{ $old ?? $current }}" @required(!($field['nullable'] ?? false)) class="{{ $inputClass }} max-w-xs">
                                            @break

                                        @case('select')
                                            <select id="{{ $id_ }}" name="{{ $name }}" class="{{ $inputClass }}">
                                                @foreach ($field['options'] as $value => $label)
                                                    <option value="{{ $value }}" @selected(($old ?? $current) === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                            @break

                                        @case('text')
                                            <input type="text" id="{{ $id_ }}" name="{{ $name }}" value="{{ $old ?? $current }}" required class="{{ $inputClass }}">
                                            @break

                                        @case('textarea')
                                            <textarea id="{{ $id_ }}" name="{{ $name }}" rows="5" required class="{{ $inputClass }} leading-7">{{ $old ?? $current }}</textarea>
                                            @break

                                        @case('lines')
                                            <textarea id="{{ $id_ }}" name="{{ $name }}" rows="{{ max(3, count((array) $current) + 1) }}"
                                                      @required(!($field['nullable'] ?? false)) class="{{ $inputClass }}">{{ $old ?? implode("\n", (array) $current) }}</textarea>
                                            @break

                                        @case('committee')
                                            @php $rows = is_array($old) ? $old : (array) $current; @endphp
                                            <div class="overflow-x-auto mt-1">
                                                <table class="min-w-full text-sm" data-rows="{{ $name }}">
                                                    <thead class="bg-gray-50">
                                                        <tr>
                                                            <th class="px-2 py-1 text-right text-gray-500">الاسم (بالديباجة)</th>
                                                            <th class="px-2 py-1 text-right text-gray-500">الصفة (بالديباجة)</th>
                                                            <th class="px-2 py-1 text-right text-gray-500">اسم التوقيع</th>
                                                            <th class="px-2 py-1 text-right text-gray-500">صفة التوقيع</th>
                                                            <th></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach (array_values($rows) as $i => $row)
                                                            <tr>
                                                                @foreach (['name', 'role', 'sign_name', 'sign_title'] as $col)
                                                                    <td class="px-1 py-1"><input type="text" name="{{ $name }}[{{ $i }}][{{ $col }}]" value="{{ $row[$col] ?? '' }}" class="{{ $inputClass }} mt-0"></td>
                                                                @endforeach
                                                                <td class="px-1"><button type="button" class="text-red-600 hover:text-red-800" data-remove-row title="حذف">✕</button></td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                                <template>
                                                    <tr>
                                                        @foreach (['name', 'role', 'sign_name', 'sign_title'] as $col)
                                                            <td class="px-1 py-1"><input type="text" name="{{ $name }}[__i__][{{ $col }}]" class="{{ $inputClass }} mt-0"></td>
                                                        @endforeach
                                                        <td class="px-1"><button type="button" class="text-red-600 hover:text-red-800" data-remove-row title="حذف">✕</button></td>
                                                    </tr>
                                                </template>
                                                <button type="button" data-add-row class="mt-2 text-sm text-indigo-600 hover:text-indigo-800">+ إضافة عضو</button>
                                            </div>
                                            @break

                                        @case('signatures')
                                            @php
                                                $rows = is_array($old) ? $old : array_map(fn ($s) => [
                                                    'title' => $s['title'] ?? '',
                                                    'mode' => ($s['name'] ?? null) === 'creator' ? 'creator' : (($s['name'] ?? null) === null ? 'blank' : 'text'),
                                                    'name' => in_array($s['name'] ?? null, [null, 'creator'], true) ? '' : $s['name'],
                                                ], (array) $current);
                                                $modes = ['creator' => 'اسم منشئ الأمر', 'blank' => 'سطر فارغ للتوقيع', 'text' => 'اسم ثابت'];
                                            @endphp
                                            <div class="overflow-x-auto mt-1">
                                                <table class="min-w-full text-sm" data-rows="{{ $name }}">
                                                    <thead class="bg-gray-50">
                                                        <tr>
                                                            <th class="px-2 py-1 text-right text-gray-500">الصفة</th>
                                                            <th class="px-2 py-1 text-right text-gray-500">الاسم</th>
                                                            <th class="px-2 py-1 text-right text-gray-500">الاسم الثابت</th>
                                                            <th></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach (array_values($rows) as $i => $row)
                                                            <tr>
                                                                <td class="px-1 py-1"><input type="text" name="{{ $name }}[{{ $i }}][title]" value="{{ $row['title'] ?? '' }}" class="{{ $inputClass }} mt-0"></td>
                                                                <td class="px-1 py-1">
                                                                    <select name="{{ $name }}[{{ $i }}][mode]" class="{{ $inputClass }} mt-0">
                                                                        @foreach ($modes as $value => $label)
                                                                            <option value="{{ $value }}" @selected(($row['mode'] ?? 'blank') === $value)>{{ $label }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </td>
                                                                <td class="px-1 py-1"><input type="text" name="{{ $name }}[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}" placeholder="بس إذا «اسم ثابت»" class="{{ $inputClass }} mt-0"></td>
                                                                <td class="px-1"><button type="button" class="text-red-600 hover:text-red-800" data-remove-row title="حذف">✕</button></td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                                <template>
                                                    <tr>
                                                        <td class="px-1 py-1"><input type="text" name="{{ $name }}[__i__][title]" class="{{ $inputClass }} mt-0"></td>
                                                        <td class="px-1 py-1">
                                                            <select name="{{ $name }}[__i__][mode]" class="{{ $inputClass }} mt-0">
                                                                @foreach ($modes as $value => $label)
                                                                    <option value="{{ $value }}" @selected($value === 'blank')>{{ $label }}</option>
                                                                @endforeach
                                                            </select>
                                                        </td>
                                                        <td class="px-1 py-1"><input type="text" name="{{ $name }}[__i__][name]" placeholder="بس إذا «اسم ثابت»" class="{{ $inputClass }} mt-0"></td>
                                                        <td class="px-1"><button type="button" class="text-red-600 hover:text-red-800" data-remove-row title="حذف">✕</button></td>
                                                    </tr>
                                                </template>
                                                <button type="button" data-add-row class="mt-2 text-sm text-indigo-600 hover:text-indigo-800">+ إضافة توقيع</button>
                                            </div>
                                            @break
                                    @endswitch

                                    @if (!empty($field['help']))
                                        <p class="text-xs text-gray-500 mt-1">{{ $field['help'] }}</p>
                                    @endif
                                    @if ($overridden && in_array($field['type'], ['bool', 'int', 'select', 'text']))
                                        <p class="text-xs text-gray-400 mt-1">
                                            الافتراضي: {{ $field['type'] === 'select' ? ($field['options'][$default] ?? $default) : $display($default) }}
                                        </p>
                                    @endif
                                    @error('settings.' . $key)
                                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach

                <div class="sticky bottom-0 bg-white shadow-sm sm:rounded-lg p-4 flex justify-end gap-3 border-t">
                    <x-primary-button>{{ __('حفظ الإعدادات') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // إضافة/حذف صفوف اللجنة والتواقيع
        document.addEventListener('click', function (e) {
            const add = e.target.closest('[data-add-row]');
            if (add) {
                const box = add.parentElement;
                const html = box.querySelector('template').innerHTML.replaceAll('__i__', 'n' + Date.now());
                box.querySelector('tbody').insertAdjacentHTML('beforeend', html);
                return;
            }
            const remove = e.target.closest('[data-remove-row]');
            if (remove) {
                remove.closest('tr').remove();
            }
        });
    </script>
</x-app-layout>
