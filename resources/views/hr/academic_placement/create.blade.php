<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            @if ($placementType === 'higher_only')
                لجنة احتساب الشهادات العليا
            @else
                لجنة احتساب الشهادات الأولية
            @endif
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-[98%] mx-auto sm:px-6 lg:px-8">

            {{-- العنوان + زر العودة --}}
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-bold text-gray-800 flex items-center">
                    @if ($placementType === 'higher_only')
                        <i class="fas fa-graduation-cap ml-2 text-indigo-600"></i>
                        <span>لجنة احتساب الشهادات العليا</span>
                        <span class="text-sm font-normal text-indigo-600 mr-2">(ماجستير ودكتوراه)</span>
                    @else
                        <i class="fas fa-university ml-2 text-purple-600"></i>
                        <span>لجنة احتساب الشهادات الأولية</span>
                        <span class="text-sm font-normal text-purple-600 mr-2">(بكالوريوس، دبلوم، إعدادية، متوسطة)</span>
                    @endif
                </h2>

                <a href="{{ route('hr.academic-placement.index') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-gray-700 active:bg-gray-800 focus:outline-none focus:ring ring-gray-300 transition">
                    <i class="fas fa-arrow-right ml-2"></i>
                    العودة للقائمة
                </a>
            </div>

            {{-- البانر التوضيحي --}}
            <div class="bg-gradient-to-r from-{{ $placementType === 'higher_only' ? 'indigo' : 'purple' }}-50 to-blue-50 border-l-4 border-{{ $placementType === 'higher_only' ? 'indigo' : 'purple' }}-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-{{ $placementType === 'higher_only' ? 'indigo' : 'purple' }}-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    @if ($placementType === 'higher_only')
                        كيفية إنشاء قائمة لجنة الشهادات العليا
                    @else
                        كيفية إنشاء قائمة لجنة الشهادات الأولية
                    @endif
                </h3>
                <ol class="list-decimal list-inside text-sm text-gray-700 space-y-1">
                    @if ($placementType === 'higher_only')
                        <li>ابحث عن الموظفين الحاصلين على شهادة ماجستير أو دكتوراه</li>
                    @else
                        <li>ابحث عن الموظفين الحاصلين على شهادة بكالوريوس، دبلوم، إعدادية، أو متوسطة</li>
                    @endif
                    <li>حدد الموظفين المراد إضافتهم للقائمة</li>
                    <li>أدخل بيانات الشهادة الجديدة وتاريخ التخرج لكل موظف</li>
                    @if ($placementType === 'all')
                        <li class="text-blue-700 font-medium">
                            <i class="fas fa-rocket ml-1"></i>
                            عند تفعيل خيار "التسريع" سيقترح النظام الدرجة والمرحلة المستهدفة وفق قرار (103) - يمكنك تعديل الاقتراح
                        </li>
                    @endif
                    <li>اضغط على "إنشاء القائمة" لحفظ المسودة</li>
                </ol>
            </div>

            {{-- أداة البحث عن الموظفين --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="px-6 py-4 border-b bg-{{ $placementType === 'higher_only' ? 'indigo' : 'purple' }}-800">
                    <h5 class="font-semibold text-white">
                        @if ($placementType === 'higher_only')
                            البحث عن الموظفين المؤهلين لاحتساب الشهادات العليا
                        @else
                            البحث عن الموظفين المؤهلين لاحتساب الشهادات الأولية
                        @endif
                    </h5>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">البحث بالاسم أو رقم الموظف</label>
                            <input type="text" id="search-input"
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-sm"
                                placeholder="أدخل اسم الموظف أو رقمه">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">عدد النتائج</label>
                            <select id="limit-select"
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-sm">
                                <option value="100">100</option>
                                <option value="500" selected>500</option>
                                <option value="1000">1000</option>
                                <option value="">الكل</option>
                            </select>
                        </div>

                        <div class="flex items-end">
                            <button type="button" id="search-btn"
                                class="w-full inline-flex items-center justify-center px-4 py-2 bg-purple-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-purple-700 focus:outline-none focus:ring ring-purple-300 transition">
                                <i class="fas fa-search ml-2"></i>
                                بحث
                            </button>
                        </div>
                    </div>

                    <div id="loading-spinner" class="hidden text-center py-4">
                        <i class="fas fa-spinner fa-spin text-purple-600 text-2xl"></i>
                        <p class="text-sm text-gray-600 mt-2">جاري البحث...</p>
                    </div>

                    <div id="search-results" class="mt-4"></div>
                </div>
            </div>

            {{-- نموذج إنشاء القائمة --}}
            <form method="POST" action="{{ route('hr.academic-placement.store') }}" id="placement-form">
                @csrf
                <input type="hidden" name="placement_type" value="{{ $placementType }}">

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="px-6 py-4 border-b bg-gray-800">
                        <h5 class="font-semibold text-white">الموظفون المحددون للاحتساب</h5>
                    </div>
                    <div class="p-6">
                        <div id="selected-employees-container">
                            <div class="text-center py-10 text-gray-400">
                                <i class="fas fa-users text-4xl mb-3"></i>
                                <p>لم يتم تحديد أي موظف بعد</p>
                                <p class="text-xs">استخدم أداة البحث أعلاه لإضافة موظفين</p>
                            </div>
                        </div>

                        <div id="selected-employees-table" class="hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full divide-y divide-gray-200 text-sm table-auto">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-3 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[8%]">الاسم</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[5%]">رقم الموظف</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[4%]">الدرجة الحالية</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[4%]">المرحلة الحالية</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[8%]">العنوان الوظيفي السابق</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[10%]">الشهادة الجديدة</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[8%]">تاريخ التخرج</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[9%]">الدرجة الجديدة</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[9%]">المرحلة الجديدة</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[10%]">العنوان الوظيفي الجديد</th>
                                            @if ($placementType === 'all')
                                                <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[10%] bg-blue-50">
                                                    <span class="flex items-center">
                                                        <i class="fas fa-rocket ml-1 text-blue-600"></i>
                                                        التسريع (103)
                                                    </span>
                                                </th>
                                            @endif
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[3%]">حذف</th>
                                        </tr>
                                    </thead>
                                    <tbody id="selected-employees-tbody" class="bg-white divide-y divide-gray-200">
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-6 flex justify-end">
                                <button type="submit"
                                    class="inline-flex items-center px-6 py-3 bg-purple-600 border border-transparent rounded-md font-semibold text-sm text-white tracking-widest hover:bg-purple-700 focus:outline-none focus:ring ring-purple-300 transition">
                                    <i class="fas fa-check-circle ml-2"></i>
                                    إنشاء القائمة
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

        </div>
    </div>

    <script>
        let selectedEmployees = [];
        let academicAchievements = @json($academicAchievements);
        let jobTitles = @json($jobTitles);
        let jobGrades = @json($jobGrades);
        let careerStages = @json($careerStages);

        document.getElementById('search-btn').addEventListener('click', searchEmployees);
        document.getElementById('search-input').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchEmployees();
            }
        });

        function searchEmployees() {
            const searchValue = document.getElementById('search-input').value.trim();
            const limit = document.getElementById('limit-select').value;

            document.getElementById('loading-spinner').classList.remove('hidden');
            document.getElementById('search-results').innerHTML = '';

            fetch(`{{ route('hr.academic-placement.get-eligible-employees') }}?placement_type={{ $placementType }}&limit=${limit}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        search: searchValue
                    })
                })
                .then(response => response.json())
                .then(data => {
                    document.getElementById('loading-spinner').classList.add('hidden');

                    if (data.success && data.employees && data.employees.length > 0) {
                        displaySearchResults(data.employees, data.showing, data.total_count);
                    } else {
                        document.getElementById('search-results').innerHTML = `
                            <div class="text-center py-6 text-gray-500">
                                <i class="fas fa-info-circle text-2xl mb-2"></i>
                                <p>لا توجد نتائج</p>
                            </div>
                        `;
                    }
                })
                .catch(error => {
                    document.getElementById('loading-spinner').classList.add('hidden');
                    console.error('Error:', error);
                    alert('حدث خطأ أثناء البحث');
                });
        }

        function displaySearchResults(employees, showing, total) {
            let html = `
                <div class="mb-3 text-sm text-gray-600">
                    <span class="font-semibold">${showing}</span> موظف
                    ${total > showing ? ` من أصل <span class="font-semibold">${total}</span>` : ''}
                </div>
                <div class="overflow-x-auto max-h-96 border rounded">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 sticky top-0">
                            <tr>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">تحديد</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">الاسم</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">رقم الموظف</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">الدرجة/المرحلة</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">العنوان الوظيفي</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">الشهادة الحالية</th>
                                <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">الراتب</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
            `;

            employees.forEach(emp => {
                const isSelected = selectedEmployees.find(e => e.id === emp.id);
                html += `
                    <tr class="${isSelected ? 'bg-purple-50' : ''}">
                        <td class="px-3 py-2 whitespace-nowrap">
                            <input type="checkbox" ${isSelected ? 'checked' : ''}
                                onchange="toggleEmployee(${emp.id}, '${emp.full_name}', '${emp.job_number}', ${emp.job_grade_id}, ${emp.career_stage_id}, ${emp.academic_achievement_id}, '${emp.academic_achievement || '-'}', ${emp.job_title_id}, '${emp.job_title || '-'}')"
                                class="rounded border-gray-300 text-purple-600 focus:ring-purple-500">
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap font-semibold">${emp.full_name}</td>
                        <td class="px-3 py-2 whitespace-nowrap">${emp.job_number}</td>
                        <td class="px-3 py-2 whitespace-nowrap">${emp.job_grade_id}/${emp.career_stage_id}</td>
                        <td class="px-3 py-2 whitespace-nowrap text-xs">${emp.job_title || '-'}</td>
                        <td class="px-3 py-2 whitespace-nowrap text-xs">${emp.academic_achievement || '-'}</td>
                        <td class="px-3 py-2 whitespace-nowrap">${new Intl.NumberFormat().format(emp.nominal_salary)}</td>
                    </tr>
                `;
            });

            html += `
                        </tbody>
                    </table>
                </div>
            `;

            document.getElementById('search-results').innerHTML = html;
        }

        function toggleEmployee(id, name, jobNumber, gradeId, stageId, academicId, academicName, jobTitleId, jobTitleName) {
            const index = selectedEmployees.findIndex(e => e.id === id);

            if (index > -1) {
                selectedEmployees.splice(index, 1);
            } else {
                // الحصول على فئة العنوان الوظيفي
                const jobTitle = jobTitles.find(jt => jt.id == jobTitleId);
                const jobCategoryId = jobTitle ? jobTitle.job_category_id : null;

                selectedEmployees.push({
                    id,
                    name,
                    jobNumber,
                    gradeId,
                    stageId,
                    academicId,
                    academicName,
                    jobTitleId,
                    jobTitleName,
                    jobCategoryId,  // ✅ إضافة الفئة الوظيفية
                    newJobTitleId: null,
                    newJobTitleName: '-',
                    newGradeId: null,
                    newStageId: null,
                    // ✅ حقول التسريع
                    isAccelerationEligible: false,
                    accelerationType: 'no_acceleration',
                    targetGrade: null,
                    targetStage: null,
                    accelerationSuggestion: null
                });
            }

            updateSelectedEmployeesTable();
        }

        function removeEmployee(id) {
            selectedEmployees = selectedEmployees.filter(e => e.id !== id);
            updateSelectedEmployeesTable();
            searchEmployees(); // تحديث نتائج البحث
        }

        /**
         * فلترة الشهادات الأكاديمية لعرض فقط الشهادات الأعلى من الشهادة الحالية للموظف
         */
        function getHigherAchievements(currentAchievementId) {
            // إيجاد الشهادة الحالية
            const currentAchievement = academicAchievements.find(ach => ach.id == currentAchievementId);

            if (!currentAchievement) {
                // إذا لم توجد شهادة حالية، عرض الشهادات الأساسية فقط
                return academicAchievements.filter(ach =>
                    ['اعدادية', 'دبلوم', 'بكلوريوس'].includes(ach.academic_achievement)
                );
            }

            // فلترة الشهادات التي لها amount أكبر من الشهادة الحالية
            return academicAchievements.filter(ach => ach.amount > currentAchievement.amount);
        }

        function updateSelectedEmployeesTable() {
            if (selectedEmployees.length === 0) {
                document.getElementById('selected-employees-container').classList.remove('hidden');
                document.getElementById('selected-employees-table').classList.add('hidden');
                return;
            }

            document.getElementById('selected-employees-container').classList.add('hidden');
            document.getElementById('selected-employees-table').classList.remove('hidden');

            let html = '';
            selectedEmployees.forEach((emp, index) => {
                html += `
                    <tr>
                        <td class="px-3 py-3 font-semibold text-sm">${emp.name}</td>
                        <td class="px-2 py-3 text-sm">${emp.jobNumber}</td>
                        <td class="px-2 py-3 text-center text-sm">${emp.gradeId}</td>
                        <td class="px-2 py-3 text-center text-sm">${emp.stageId}</td>
                        <td class="px-2 py-3 text-sm">${emp.jobTitleName || '-'}</td>
                        <td class="px-2 py-3">
                            <input type="hidden" name="employee_data[${index}][employee_id]" value="${emp.id}">
                            <select name="employee_data[${index}][academic_achievement_id]" required
                                data-employee-id="${emp.id}"
                                class="academic-achievement-select block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-sm py-2"
                                onchange="onAcademicAchievementChange(${emp.id})">
                                <option value="">اختر الشهادة...</option>
                                ${getHigherAchievements(emp.academicId).map(ach => `
                                    <option value="${ach.id}" data-min-grade="${ach.min_job_grade_id}" data-min-stage="${ach.min_career_stage_id}">
                                        ${ach.academic_achievement}
                                    </option>
                                `).join('')}
                            </select>
                        </td>
                        <td class="px-2 py-3">
                            <input type="date" name="employee_data[${index}][graduation_date]" required
                                data-employee-id="${emp.id}"
                                class="graduation-date-input block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-sm py-2">
                        </td>
                        <td class="px-2 py-3">
                            <select name="employee_data[${index}][new_job_grade_id]" required
                                data-employee-id="${emp.id}"
                                class="new-job-grade-select block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-sm py-2"
                                onchange="onNewGradeChange(${emp.id})" disabled>
                                <option value="">اختر الدرجة...</option>
                                ${jobGrades.map(jg => `
                                    <option value="${jg.id}" ${jg.id == emp.newGradeId ? 'selected' : ''}>
                                        ${jg.job_grade}
                                    </option>
                                `).join('')}
                            </select>
                        </td>
                        <td class="px-2 py-3">
                            <select name="employee_data[${index}][new_career_stage_id]" required
                                data-employee-id="${emp.id}"
                                class="new-career-stage-select block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-sm py-2" disabled>
                                <option value="">اختر المرحلة...</option>
                                ${careerStages.map(cs => `
                                    <option value="${cs.id}" ${cs.id == emp.newStageId ? 'selected' : ''}>
                                        ${cs.career_stage}
                                    </option>
                                `).join('')}
                            </select>
                        </td>
                        <td class="px-2 py-3">
                            <select name="employee_data[${index}][new_job_title_id]" required
                                data-employee-id="${emp.id}"
                                class="new-job-title-select block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-sm py-2" disabled>
                                <option value="">اختر العنوان الوظيفي...</option>
                                ${jobTitles.map(jt => `
                                    <option value="${jt.id}" ${jt.id == emp.newJobTitleId ? 'selected' : ''}>
                                        ${jt.job_title}
                                    </option>
                                `).join('')}
                            </select>
                        </td>
                        @if ($placementType === 'all')
                        <td class="px-2 py-3 bg-blue-50">
                            <div class="space-y-2">
                                <label class="flex items-center text-xs">
                                    <input type="checkbox" name="employee_data[${index}][is_acceleration_eligible]"
                                        value="1" ${emp.isAccelerationEligible ? 'checked' : ''}
                                        data-employee-id="${emp.id}"
                                        class="acceleration-eligible-checkbox rounded border-gray-300 text-blue-600 focus:ring-blue-500 ml-1"
                                        onchange="toggleAccelerationFields(${emp.id}, this.checked)">
                                    <span class="font-medium">مشمول بالتسريع</span>
                                </label>
                                <div id="acceleration-fields-${emp.id}" class="space-y-1 ${emp.isAccelerationEligible ? '' : 'hidden'}">
                                    <select name="employee_data[${index}][acceleration_type]"
                                        data-employee-id="${emp.id}"
                                        class="acceleration-type-select block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-xs py-1">
                                        <option value="same_category" ${emp.accelerationType === 'same_category' ? 'selected' : ''}>نفس الفئة</option>
                                        <option value="different_category" ${emp.accelerationType === 'different_category' ? 'selected' : ''}>فئة مختلفة</option>
                                        <option value="no_acceleration" ${emp.accelerationType === 'no_acceleration' ? 'selected' : ''}>غير مشمول</option>
                                    </select>
                                    <div class="grid grid-cols-2 gap-1">
                                        <select name="employee_data[${index}][target_job_grade]"
                                            data-employee-id="${emp.id}"
                                            class="target-grade-select block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-xs py-1">
                                            <option value="">الدرجة المستهدفة</option>
                                            ${jobGrades.map(jg => `
                                                <option value="${jg.id}" ${jg.id == emp.targetGrade ? 'selected' : ''}>
                                                    ${jg.job_grade}
                                                </option>
                                            `).join('')}
                                        </select>
                                        <select name="employee_data[${index}][target_career_stage]"
                                            data-employee-id="${emp.id}"
                                            class="target-stage-select block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 text-xs py-1">
                                            <option value="">المرحلة المستهدفة</option>
                                            ${careerStages.map(cs => `
                                                <option value="${cs.id}" ${cs.id == emp.targetStage ? 'selected' : ''}>
                                                    ${cs.career_stage}
                                                </option>
                                            `).join('')}
                                        </select>
                                    </div>
                                    <div id="acceleration-suggestion-${emp.id}" class="text-xs p-1 rounded ${emp.accelerationSuggestion ? 'bg-blue-100 text-blue-800' : 'hidden'}">
                                        <i class="fas fa-lightbulb ml-1"></i>
                                        <span class="suggestion-text"></span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        @endif
                        <td class="px-2 py-3 text-center">
                            <button type="button" onclick="removeEmployee(${emp.id})"
                                class="text-red-600 hover:text-red-800 text-lg">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });

            document.getElementById('selected-employees-tbody').innerHTML = html;
        }


        // ✅ إظهار/إخفاء حقول التسريع
        function toggleAccelerationFields(employeeId, isChecked) {
            const fieldsDiv = document.getElementById(`acceleration-fields-${employeeId}`);
            if (fieldsDiv) {
                if (isChecked) {
                    fieldsDiv.classList.remove('hidden');
                    // استدعاء API للحصول على الاقتراح عند تفعيل التسريع
                    checkAcceleration(employeeId);
                } else {
                    fieldsDiv.classList.add('hidden');
                }
            }

            // تحديث بيانات الموظف
            const emp = selectedEmployees.find(e => e.id === employeeId);
            if (emp) {
                emp.isAccelerationEligible = isChecked;
            }
        }

        /**
         * ✅ عند اختيار الشهادة الجديدة - تحديث الدرجة والمرحلة تلقائياً
         */
        function onAcademicAchievementChange(employeeId) {
            const emp = selectedEmployees.find(e => e.id === employeeId);
            if (!emp) return;

            const tableRow = document.querySelector(`tr:has([data-employee-id="${employeeId}"])`);
            if (!tableRow) return;

            const academicSelect = tableRow.querySelector('.academic-achievement-select');
            const selectedOption = academicSelect.options[academicSelect.selectedIndex];

            if (!selectedOption || !selectedOption.value) {
                // إذا لم يتم اختيار شهادة، قفل الحقول الأخرى
                const gradeSelect = tableRow.querySelector('.new-job-grade-select');
                const stageSelect = tableRow.querySelector('.new-career-stage-select');
                const titleSelect = tableRow.querySelector('.new-job-title-select');

                gradeSelect.disabled = true;
                stageSelect.disabled = true;
                titleSelect.disabled = true;
                return;
            }

            // الحصول على الحد الأدنى للدرجة والمرحلة من الشهادة
            const minGradeId = parseInt(selectedOption.dataset.minGrade);
            const minStageId = parseInt(selectedOption.dataset.minStage);

            // تحديث الدرجة والمرحلة في select
            const gradeSelect = tableRow.querySelector('.new-job-grade-select');
            const stageSelect = tableRow.querySelector('.new-career-stage-select');

            gradeSelect.value = minGradeId;
            stageSelect.value = minStageId;

            // تفعيل الحقول
            gradeSelect.disabled = false;
            stageSelect.disabled = false;

            // تحديث بيانات الموظف في المصفوفة
            emp.newGradeId = minGradeId;
            emp.newStageId = minStageId;

            // تحديث العنوان الوظيفي بناءً على الدرجة الجديدة
            onNewGradeChange(employeeId);
        }

        /**
         * ✅ عند تغيير الدرجة الجديدة - تحديث العنوان الوظيفي تلقائياً
         */
        function onNewGradeChange(employeeId) {
            const emp = selectedEmployees.find(e => e.id === employeeId);
            if (!emp) return;

            const tableRow = document.querySelector(`tr:has([data-employee-id="${employeeId}"])`);
            if (!tableRow) return;

            const gradeSelect = tableRow.querySelector('.new-job-grade-select');
            const titleSelect = tableRow.querySelector('.new-job-title-select');
            const newGradeId = parseInt(gradeSelect.value);

            if (!newGradeId) {
                titleSelect.disabled = true;
                return;
            }

            // تحديث بيانات الموظف
            emp.newGradeId = newGradeId;

            // ✅ فلترة العناوين الوظيفية: عرض جميع العناوين للدرجة المحددة من جميع الفئات
            const titlesToShow = jobTitles.filter(jt => jt.job_grade_id === newGradeId);

            // تحديث خيارات select
            titleSelect.innerHTML = '<option value="">اختر العنوان الوظيفي...</option>';
            titlesToShow.forEach(jt => {
                const option = document.createElement('option');
                option.value = jt.id;
                option.textContent = jt.job_title;
                titleSelect.appendChild(option);
            });

            // اختيار ذكي للعنوان الوظيفي
            const oldJobCategory = emp.jobCategoryId; // الفئة القديمة

            if (titlesToShow.length === 1) {
                // إذا كان هناك عنوان واحد فقط، اختره تلقائياً
                titleSelect.value = titlesToShow[0].id;
                emp.newJobTitleId = titlesToShow[0].id;
            } else if (titlesToShow.length > 0 && oldJobCategory) {
                // محاولة اختيار عنوان ذكي من نفس الفئة إن وُجد (لكن عرض الكل)
                const smartMatch = titlesToShow.find(jt => jt.job_category_id === oldJobCategory);
                if (smartMatch) {
                    titleSelect.value = smartMatch.id;
                    emp.newJobTitleId = smartMatch.id;
                }
            }

            titleSelect.disabled = false;
        }

        // ✅ التحقق من أهلية التسريع (استدعاء API)
        function checkAcceleration(employeeId) {
            const emp = selectedEmployees.find(e => e.id === employeeId);
            if (!emp) return;

            // الحصول على القيم من النموذج
            const tableRow = document.querySelector(`tr:has([data-employee-id="${employeeId}"])`);
            if (!tableRow) return;

            const academicSelect = tableRow.querySelector('.academic-achievement-select');
            const graduationInput = tableRow.querySelector('.graduation-date-input');
            const gradeSelect = tableRow.querySelector('.new-job-grade-select');
            const stageSelect = tableRow.querySelector('.new-career-stage-select');
            const titleSelect = tableRow.querySelector('.new-job-title-select');

            const academicId = academicSelect?.value;
            const graduationDate = graduationInput?.value;
            const newGradeId = gradeSelect?.value;
            const newStageId = stageSelect?.value;
            const newTitleId = titleSelect?.value;

            // التحقق من اكتمال البيانات
            if (!academicId || !graduationDate || !newGradeId || !newStageId || !newTitleId) {
                return; // انتظر حتى يكمل المستخدم البيانات
            }

            @if ($placementType === 'all')
            // استدعاء API للحصول على الاقتراح
            fetch('{{ route('hr.academic-placement.calculate-new-job-title') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    employee_id: employeeId,
                    academic_achievement_id: academicId,
                    graduation_date: graduationDate
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.acceleration_suggestion) {
                    const suggestion = data.acceleration_suggestion;

                    if (suggestion.eligible) {
                        // عرض رسالة الاقتراح
                        const suggestionDiv = document.getElementById(`acceleration-suggestion-${employeeId}`);
                        if (suggestionDiv) {
                            const suggestionText = suggestionDiv.querySelector('.suggestion-text');
                            suggestionText.textContent = `💡 ${suggestion.reason}`;
                            suggestionDiv.classList.remove('hidden');
                        }

                        // ملء القيم المقترحة في الحقول
                        const typeSelect = tableRow.querySelector('.acceleration-type-select');
                        const targetGradeSelect = tableRow.querySelector('.target-grade-select');
                        const targetStageSelect = tableRow.querySelector('.target-stage-select');

                        if (typeSelect) typeSelect.value = suggestion.type || 'same_category';
                        if (targetGradeSelect) targetGradeSelect.value = suggestion.target_grade || '';
                        if (targetStageSelect) targetStageSelect.value = suggestion.target_stage || '';

                        // تحديث بيانات الموظف
                        emp.accelerationType = suggestion.type || 'same_category';
                        emp.targetGrade = suggestion.target_grade;
                        emp.targetStage = suggestion.target_stage;
                        emp.accelerationSuggestion = suggestion;
                    } else {
                        // إذا لم يكن مؤهلاً للتسريع
                        const suggestionDiv = document.getElementById(`acceleration-suggestion-${employeeId}`);
                        if (suggestionDiv) {
                            const suggestionText = suggestionDiv.querySelector('.suggestion-text');
                            suggestionText.textContent = 'هذا الموظف غير مؤهل للتسريع حالياً';
                            suggestionDiv.classList.remove('hidden');
                            suggestionDiv.classList.remove('bg-blue-100', 'text-blue-800');
                            suggestionDiv.classList.add('bg-gray-100', 'text-gray-600');
                        }
                    }
                }
            })
            .catch(error => {
                console.error('Error checking acceleration:', error);
            });
            @endif
        }

        // التحقق من النموذج قبل الإرسال
        document.getElementById('placement-form').addEventListener('submit', function(e) {
            if (selectedEmployees.length === 0) {
                e.preventDefault();
                alert('يجب تحديد موظف واحد على الأقل');
                return false;
            }
        });
    </script>

</x-app-layout>
