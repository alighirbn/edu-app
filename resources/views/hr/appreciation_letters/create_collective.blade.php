<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('إضافة كتاب شكر جماعي') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    <form method="POST" action="{{ route('hr.appreciation-letters.store.collective') }}">
                        @csrf

                        <!-- معلومات الكتاب -->
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold mb-4">{{ __('معلومات كتاب الشكر') }}</h3>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <x-input-label for="title" :value="__('عنوان كتاب الشكر')" />
                                    <x-text-input id="title" class="block mt-1 w-full" type="text" name="title"
                                        :value="old('title')" required />
                                    <x-input-error :messages="$errors->get('title')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label for="letter_number" :value="__('رقم الكتاب')" />
                                    <x-text-input id="letter_number" class="block mt-1 w-full" type="text"
                                        name="letter_number" :value="old('letter_number')" required />
                                    <x-input-error :messages="$errors->get('letter_number')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label for="letter_date" :value="__('تاريخ الكتاب')" />
                                    <x-text-input id="letter_date" class="block mt-1 w-full" type="date"
                                        name="letter_date" :value="old('letter_date')" required />
                                    <x-input-error :messages="$errors->get('letter_date')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label for="year" :value="__('السنة')" />
                                    <x-text-input id="year" class="block mt-1 w-full" type="number" name="year"
                                        :value="old('year', now()->year)" required min="2020" max="2100" />
                                    <x-input-error :messages="$errors->get('year')" class="mt-2" />
                                </div>

                                <!-- ⭐ جديد: نوع كتاب الشكر -->
                                <div class="md:col-span-2">
                                    <x-input-label for="letter_category" :value="__('نوع كتاب الشكر')" />
                                    <select id="letter_category" name="letter_category"
                                        class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                        required>
                                        <option value="regular"
                                            {{ old('letter_category', 'regular') == 'regular' ? 'selected' : '' }}>
                                            {{ __('اعتيادي (قدم 1 شهر)') }}
                                        </option>
                                        <option value="prime_minister"
                                            {{ old('letter_category') == 'prime_minister' ? 'selected' : '' }}>
                                            {{ __('من رئيس الوزراء (قدم 6 أشهر)') }}
                                        </option>
                                    </select>
                                    <p class="mt-1 text-sm text-gray-600">
                                        <span class="font-medium">ملاحظة:</span> كتاب الشكر من رئيس الوزراء يمنح 6 أشهر
                                        قدم ولا يمكن احتساب أكثر من كتاب واحد في السنة
                                    </p>
                                    <x-input-error :messages="$errors->get('letter_category')" class="mt-2" />
                                </div>
                            </div>

                            <div class="mt-4">
                                <x-input-label for="notes" :value="__('ملاحظات')" />
                                <textarea id="notes" name="notes" rows="3"
                                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('notes') }}</textarea>
                                <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                            </div>
                        </div>

                        <!-- المعايير -->
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold mb-4">{{ __('معايير الشمول') }}</h3>

                            <div id="criteria-container">
                                <div class="criteria-item mb-4 p-4 border border-gray-200 rounded-lg">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <x-input-label for="criteria_type_0" :value="__('نوع المعيار')" />
                                            <select id="criteria_type_0" name="criteria[0][type]"
                                                class="criteria-type block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                                required>
                                                <option value="">{{ __('اختر المعيار') }}</option>
                                                <option value="all">{{ __('الجميع') }}</option>
                                                <option value="job_title">{{ __('المسمى الوظيفي') }}</option>
                                                <option value="facility">{{ __('المنشأة') }}</option>
                                                <option value="employment_type">{{ __('نوع التوظيف') }}</option>
                                                <option value="job_grade">{{ __('الدرجة الوظيفية') }}</option>
                                                <option value="gender">{{ __('الجنس') }}</option>
                                                <option value="contract_type">{{ __('نوع العقد') }}</option>
                                            </select>
                                        </div>

                                        <div class="criteria-value-container" style="display: none;">
                                            <x-input-label for="criteria_value_0" :value="__('القيمة')" />

                                            <select id="criteria_value_job_title_0" name="criteria[0][value]"
                                                class="criteria-value hidden block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                                data-type="job_title">
                                                <option value="">{{ __('اختر المسمى') }}</option>
                                                @foreach ($job_titles as $job_title)
                                                    <option value="{{ $job_title->id }}">{{ $job_title->job_title }}
                                                    </option>
                                                @endforeach
                                            </select>

                                            <select id="criteria_value_facility_0" name="criteria[0][value]"
                                                class="criteria-value hidden block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                                data-type="facility">
                                                <option value="">{{ __('اختر المنشأة') }}</option>
                                                @foreach ($facilities as $facility)
                                                    <option value="{{ $facility->id }}">{{ $facility->facility_name }}
                                                    </option>
                                                @endforeach
                                            </select>

                                            <select id="criteria_value_employment_type_0" name="criteria[0][value]"
                                                class="criteria-value hidden block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                                data-type="employment_type">
                                                <option value="">{{ __('اختر النوع') }}</option>
                                                @foreach ($employment_types as $employment_type)
                                                    <option value="{{ $employment_type->id }}">
                                                        {{ $employment_type->employment_type }}</option>
                                                @endforeach
                                            </select>

                                            <select id="criteria_value_job_grade_0" name="criteria[0][value]"
                                                class="criteria-value hidden block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                                data-type="job_grade">
                                                <option value="">{{ __('اختر الدرجة') }}</option>
                                                @foreach ($job_grades as $job_grade)
                                                    <option value="{{ $job_grade->id }}">{{ $job_grade->job_grade }}
                                                    </option>
                                                @endforeach
                                            </select>

                                            <select id="criteria_value_gender_0" name="criteria[0][value]"
                                                class="criteria-value hidden block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                                data-type="gender">
                                                <option value="">{{ __('اختر الجنس') }}</option>
                                                @foreach ($genders as $gender)
                                                    <option value="{{ $gender->id }}">{{ $gender->gender }}
                                                    </option>
                                                @endforeach
                                            </select>

                                            <select id="criteria_value_contract_type_0" name="criteria[0][value]"
                                                class="criteria-value hidden block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                                data-type="contract_type">
                                                <option value="">{{ __('اختر نوع العقد') }}</option>
                                                @foreach ($contract_types as $contract_type)
                                                    <option value="{{ $contract_type->id }}">
                                                        {{ $contract_type->contract_type }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="button" id="add-criteria"
                                class="mt-2 inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4v16m8-8H4"></path>
                                </svg>
                                {{ __('إضافة معيار آخر') }}
                            </button>
                        </div>

                        <!-- أزرار -->
                        <div class="flex items-center justify-end gap-4">
                            <a href="{{ route('hr.appreciation-letters.index') }}"
                                class="inline-flex items-center px-4 py-2 bg-gray-300 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-400 transition">
                                {{ __('إلغاء') }}
                            </a>

                            <x-primary-button>
                                {{ __('حفظ كتاب الشكر') }}
                            </x-primary-button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

    <script>
        let criteriaIndex = 1;

        document.addEventListener('DOMContentLoaded', function() {
            // Handle criteria type change
            document.addEventListener('change', function(e) {
                if (e.target.classList.contains('criteria-type')) {
                    handleCriteriaTypeChange(e.target);
                }
            });

            // Add new criteria
            document.getElementById('add-criteria').addEventListener('click', function() {
                const container = document.getElementById('criteria-container');
                const template = container.querySelector('.criteria-item').cloneNode(true);

                // Update indices
                template.querySelectorAll('[name]').forEach(el => {
                    el.name = el.name.replace(/\[\d+\]/, '[' + criteriaIndex + ']');
                    el.id = el.id.replace(/_\d+$/, '_' + criteriaIndex);
                });

                // Reset values
                template.querySelector('.criteria-type').value = '';
                template.querySelector('.criteria-value-container').style.display = 'none';
                template.querySelectorAll('.criteria-value').forEach(el => {
                    el.classList.add('hidden');
                    el.value = '';
                });

                // Add remove button
                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'text-red-600 hover:text-red-900 text-sm mt-2';
                removeBtn.textContent = '× إزالة هذا المعيار';
                removeBtn.onclick = function() {
                    if (confirm('هل تريد حذف هذا المعيار؟')) {
                        template.remove();
                    }
                };
                template.appendChild(removeBtn);

                container.appendChild(template);
                criteriaIndex++;
            });
        });

        function handleCriteriaTypeChange(selectElement) {
            const parent = selectElement.closest('.criteria-item');
            const valueContainer = parent.querySelector('.criteria-value-container');
            const valueSelects = parent.querySelectorAll('.criteria-value');
            const type = selectElement.value;

            if (type === 'all' || type === '') {
                valueContainer.style.display = 'none';
                valueSelects.forEach(el => {
                    el.classList.add('hidden');
                    el.disabled = true;
                });
            } else {
                valueContainer.style.display = 'block';
                valueSelects.forEach(el => {
                    if (el.getAttribute('data-type') === type) {
                        el.classList.remove('hidden');
                        el.disabled = false;
                    } else {
                        el.classList.add('hidden');
                        el.disabled = true;
                    }
                });
            }
        }
    </script>
</x-app-layout>
