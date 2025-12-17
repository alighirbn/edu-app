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
                                            <th class="px-3 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[10%]">الاسم</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[6%]">رقم الموظف</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[5%]">الدرجة الحالية</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[5%]">المرحلة الحالية</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[10%]">العنوان الوظيفي السابق</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[12%]">الدرجة الجديدة</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[12%]">المرحلة الجديدة</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[13%]">العنوان الوظيفي الجديد</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[13%]">الشهادة الجديدة</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[10%]">تاريخ التخرج</th>
                                            <th class="px-2 py-3 text-right text-sm font-medium text-gray-500 uppercase w-[4%]">حذف</th>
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
                    newJobTitleId: null,
                    newJobTitleName: '-',
                    newGradeId: null,
                    newStageId: null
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
                            <select name="employee_data[${index}][new_job_grade_id]" required
                                data-employee-id="${emp.id}"
                                class="new-job-grade-select block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-sm py-2">
                                <option value="">اختر الدرجة...</option>
                                ${jobGrades.map(jg => `
                                    <option value="${jg.id}" ${jg.id == emp.newGradeId || jg.id == emp.gradeId ? 'selected' : ''}>
                                        ${jg.job_grade}
                                    </option>
                                `).join('')}
                            </select>
                        </td>
                        <td class="px-2 py-3">
                            <select name="employee_data[${index}][new_career_stage_id]" required
                                data-employee-id="${emp.id}"
                                class="new-career-stage-select block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-sm py-2">
                                <option value="">اختر المرحلة...</option>
                                ${careerStages.map(cs => `
                                    <option value="${cs.id}" ${cs.id == emp.newStageId || cs.id == emp.stageId ? 'selected' : ''}>
                                        ${cs.career_stage}
                                    </option>
                                `).join('')}
                            </select>
                        </td>
                        <td class="px-2 py-3">
                            <select name="employee_data[${index}][new_job_title_id]" required
                                data-employee-id="${emp.id}"
                                class="new-job-title-select block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-sm py-2">
                                <option value="">اختر العنوان الوظيفي...</option>
                                ${jobTitles.map(jt => `
                                    <option value="${jt.id}" ${jt.id == emp.newJobTitleId || jt.id == emp.jobTitleId ? 'selected' : ''}>
                                        ${jt.job_title}
                                    </option>
                                `).join('')}
                            </select>
                        </td>
                        <td class="px-2 py-3">
                            <select name="employee_data[${index}][academic_achievement_id]" required
                                data-employee-id="${emp.id}"
                                class="academic-achievement-select block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 text-sm py-2">
                                <option value="">اختر الشهادة...</option>
                                ${getHigherAchievements(emp.academicId).map(ach => `
                                    <option value="${ach.id}">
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
