<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('تصحيح بيانات الموظفين') }}
        </h2>
    </x-slot>

    <style>
        .editable-cell {
            cursor: pointer;
            transition: background-color 0.2s;
            min-width: 80px;
        }
        .editable-cell:hover {
            background-color: #e0f2fe !important;
        }
        .readonly-cell {
            background-color: #f3f4f6 !important;
        }
        .editing {
            background-color: #fef3c7 !important;
        }
        .editable-input {
            width: 100%;
            padding: 4px 6px;
            border: 2px solid #3b82f6;
            border-radius: 4px;
            font-size: 12px;
        }
        .update-success {
            animation: flash-green 1s ease-out;
        }
        @keyframes flash-green {
            0% { background-color: #86efac; }
            100% { background-color: transparent; }
        }
        .table-container {
            overflow-x: auto;
        }
        table {
            font-size: 12px;
        }
        th, td {
            white-space: nowrap;
            padding: 6px 8px !important;
        }
        .toast-container {
            position: fixed;
            bottom: 20px;
            left: 20px;
            z-index: 9999;
        }
        .toast {
            padding: 12px 20px;
            border-radius: 8px;
            margin-top: 10px;
            color: white;
        }
        .toast-success { background-color: #10b981; }
        .toast-error { background-color: #ef4444; }
    </style>

    <div class="container-fluid py-3" x-data="employeeCorrection()">
        {{-- العنوان والفلاتر --}}
        <div class="card mb-3">
            <div class="card-body py-3">
                <div class="row align-items-center">
                    <div class="col-md-4">
                        <h5 class="mb-0">تصحيح بيانات الموظفين</h5>
                        <small class="text-muted">انقر على أي خلية للتعديل - Enter للحفظ - Escape للإلغاء</small>
                    </div>
                    <div class="col-md-8">
                        <form method="GET" class="row g-2">
                            <div class="col-md-4">
                                <input type="text" name="search" class="form-control form-control-sm"
                                       placeholder="بحث بالاسم أو الرقم الوظيفي..."
                                       value="{{ request('search') }}">
                            </div>
                            <div class="col-md-3">
                                <select name="job_grade_id" class="form-select form-select-sm">
                                    <option value="">-- كل الدرجات --</option>
                                    @foreach($jobGrades as $grade)
                                        <option value="{{ $grade->id }}" {{ request('job_grade_id') == $grade->id ? 'selected' : '' }}>
                                            {{ $grade->job_grade }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary btn-sm w-100">بحث</button>
                            </div>
                            <div class="col-md-2">
                                <a href="{{ route('hr.employee-data-correction.index') }}" class="btn btn-outline-secondary btn-sm w-100">مسح</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- الجدول --}}
        <div class="card">
            <div class="card-body p-0">
                <div class="table-container">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center">#</th>
                                <th>الرقم الوظيفي</th>
                                <th>اسم الموظف</th>
                                <th class="text-center">الدرجة</th>
                                <th class="text-center">المرحلة</th>
                                <th>العنوان الوظيفي</th>
                                <th>الشهادة</th>
                                <th class="text-center">مطابقة</th>
                                <th class="text-center">الخبرة</th>
                                <th class="text-center">تاريخ الدرجة</th>
                                <th class="text-center">تاريخ المرحلة</th>
                                <th class="text-center">الراتب</th>
                                <th class="text-center readonly-cell">كتب الشكر</th>
                                <th class="text-center readonly-cell">العلاوة القادمة</th>
                                <th class="text-center readonly-cell">الترفيع القادم</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($employees as $index => $emp)
                            <tr data-id="{{ $emp->id }}" data-job-grade-id="{{ $emp->job_grade_id }}" data-career-stage-id="{{ $emp->career_stage_id }}">
                                <td class="text-center text-muted">{{ $employees->firstItem() + $index }}</td>
                                <td>{{ $emp->job_number }}</td>
                                <td>{{ $emp->full_name }}</td>

                                {{-- الدرجة --}}
                                <td class="text-center editable-cell"
                                    @click="startEdit($event, {{ $emp->id }}, 'job_grade_id', 'select')"
                                    data-field="job_grade_id"
                                    data-value="{{ $emp->job_grade_id }}">
                                    {{ $emp->get_job_grade?->job_grade ?? '-' }}
                                </td>

                                {{-- المرحلة --}}
                                <td class="text-center editable-cell"
                                    @click="startEdit($event, {{ $emp->id }}, 'career_stage_id', 'select')"
                                    data-field="career_stage_id"
                                    data-value="{{ $emp->career_stage_id }}">
                                    {{ $emp->get_career_stage?->career_stage ?? '-' }}
                                </td>

                                {{-- العنوان الوظيفي --}}
                                <td class="editable-cell"
                                    @click="startEdit($event, {{ $emp->id }}, 'job_title_id', 'select')"
                                    data-field="job_title_id"
                                    data-value="{{ $emp->job_title_id }}">
                                    {{ $emp->get_job_title?->job_title ?? '-' }}
                                </td>

                                {{-- الشهادة --}}
                                <td class="editable-cell"
                                    @click="startEdit($event, {{ $emp->id }}, 'academic_achievement_id', 'select')"
                                    data-field="academic_achievement_id"
                                    data-value="{{ $emp->academic_achievement_id }}">
                                    {{ $emp->get_academic_achievement?->academic_achievement ?? '-' }}
                                </td>

                                {{-- مطابقة --}}
                                <td class="text-center editable-cell"
                                    @click="startEdit($event, {{ $emp->id }}, 'is_certificate_matching', 'checkbox')"
                                    data-field="is_certificate_matching"
                                    data-value="{{ $emp->is_certificate_matching ? 1 : 0 }}">
                                    @if($emp->is_certificate_matching)
                                        <span class="text-success fw-bold">✓</span>
                                    @else
                                        <span class="text-danger fw-bold">✗</span>
                                    @endif
                                </td>

                                {{-- الخبرة --}}
                                <td class="text-center editable-cell"
                                    @click="startEdit($event, {{ $emp->id }}, 'experience_years', 'number')"
                                    data-field="experience_years"
                                    data-value="{{ $emp->experience_years }}">
                                    {{ $emp->experience_years ?? '-' }}
                                </td>

                                {{-- تاريخ الدرجة --}}
                                <td class="text-center editable-cell"
                                    @click="startEdit($event, {{ $emp->id }}, 'job_grade_date', 'date')"
                                    data-field="job_grade_date"
                                    data-value="{{ $emp->job_grade_date ? \Carbon\Carbon::parse($emp->job_grade_date)->format('Y-m-d') : '' }}">
                                    {{ $emp->job_grade_date ? \Carbon\Carbon::parse($emp->job_grade_date)->format('Y-m-d') : '-' }}
                                </td>

                                {{-- تاريخ المرحلة --}}
                                <td class="text-center editable-cell"
                                    @click="startEdit($event, {{ $emp->id }}, 'career_stage_date', 'date')"
                                    data-field="career_stage_date"
                                    data-value="{{ $emp->career_stage_date ? \Carbon\Carbon::parse($emp->career_stage_date)->format('Y-m-d') : '' }}">
                                    {{ $emp->career_stage_date ? \Carbon\Carbon::parse($emp->career_stage_date)->format('Y-m-d') : '-' }}
                                </td>

                                {{-- الراتب --}}
                                <td class="text-center editable-cell"
                                    @click="startEdit($event, {{ $emp->id }}, 'nominal_salary', 'number')"
                                    data-field="nominal_salary"
                                    data-value="{{ $emp->nominal_salary }}">
                                    {{ number_format($emp->nominal_salary ?? 0) }}
                                </td>

                                {{-- حقول للعرض فقط --}}
                                <td class="text-center readonly-cell" data-field="total_appreciation_months">{{ $emp->total_appreciation_months ?? 0 }}</td>
                                <td class="text-center readonly-cell" data-field="next_allowance_date">{{ $emp->next_allowance_date ? \Carbon\Carbon::parse($emp->next_allowance_date)->format('Y-m-d') : '-' }}</td>
                                <td class="text-center readonly-cell" data-field="next_promotion_date">{{ $emp->next_promotion_date ? \Carbon\Carbon::parse($emp->next_promotion_date)->format('Y-m-d') : '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="15" class="text-center py-4 text-muted">لا توجد بيانات</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                <div class="p-3">
                    {{ $employees->links() }}
                </div>
            </div>
        </div>

        {{-- Toast Container --}}
        <div class="toast-container" id="toastContainer"></div>
    </div>

    <script>
        function employeeCorrection() {
            return {
                // بيانات القوائم المنسدلة
                options: {
                    job_grade_id: @json($jobGrades->pluck('job_grade', 'id')),
                    career_stage_id: @json($careerStages->pluck('career_stage', 'id')),
                    job_title_id: @json($jobTitles->pluck('job_title', 'id')),
                    academic_achievement_id: @json($academicAchievements->pluck('academic_achievement', 'id')),
                },

                currentCell: null,
                originalHtml: null,

                async startEdit(event, employeeId, field, type) {
                    const cell = event.target.closest('td');
                    if (cell.classList.contains('editing')) return;

                    // إلغاء التحرير السابق
                    if (this.currentCell) {
                        this.cancelEdit();
                    }

                    this.currentCell = cell;
                    this.originalHtml = cell.innerHTML;
                    cell.classList.add('editing');

                    const currentValue = cell.dataset.value || '';
                    let input;

                    if (type === 'select') {
                        // للعناوين الوظيفية: جلب حسب الدرجة
                        if (field === 'job_title_id') {
                            const row = cell.closest('tr');
                            const jobGradeId = row.dataset.jobGradeId;

                            cell.innerHTML = '<span class="text-muted">جاري التحميل...</span>';

                            try {
                                const response = await fetch(`/hr/employee-data-correction/job-titles-by-grade?job_grade_id=${jobGradeId}`, {
                                    headers: {
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                    }
                                });
                                const data = await response.json();

                                if (data.success) {
                                    input = document.createElement('select');
                                    input.className = 'editable-input';
                                    input.innerHTML = '<option value="">-- اختر --</option>';
                                    Object.entries(data.job_titles).forEach(([id, name]) => {
                                        const selected = id == currentValue ? 'selected' : '';
                                        input.innerHTML += `<option value="${id}" ${selected}>${name}</option>`;
                                    });
                                } else {
                                    this.showToast('فشل تحميل العناوين الوظيفية', 'error');
                                    this.cancelEdit();
                                    return;
                                }
                            } catch (error) {
                                this.showToast('حدث خطأ في الاتصال', 'error');
                                this.cancelEdit();
                                return;
                            }
                        } else {
                            const opts = this.options[field] || {};
                            input = document.createElement('select');
                            input.className = 'editable-input';
                            input.innerHTML = '<option value="">-- اختر --</option>';
                            Object.entries(opts).forEach(([id, name]) => {
                                const selected = id == currentValue ? 'selected' : '';
                                input.innerHTML += `<option value="${id}" ${selected}>${name}</option>`;
                            });
                        }
                    } else if (type === 'checkbox') {
                        input = document.createElement('input');
                        input.type = 'checkbox';
                        input.className = 'form-check-input';
                        input.checked = currentValue == 1;
                        input.style.width = '20px';
                        input.style.height = '20px';
                    } else if (type === 'date') {
                        input = document.createElement('input');
                        input.type = 'date';
                        input.className = 'editable-input';
                        input.value = currentValue;
                    } else {
                        input = document.createElement('input');
                        input.type = 'number';
                        input.step = '0.01';
                        input.className = 'editable-input';
                        input.value = currentValue;
                    }

                    input.dataset.employeeId = employeeId;
                    input.dataset.field = field;
                    input.dataset.type = type;

                    cell.innerHTML = '';
                    cell.appendChild(input);
                    input.focus();

                    // أحداث
                    input.addEventListener('keydown', (e) => {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            this.saveEdit(input);
                        } else if (e.key === 'Escape') {
                            this.cancelEdit();
                        }
                    });

                    input.addEventListener('blur', () => {
                        setTimeout(() => {
                            if (this.currentCell) {
                                this.saveEdit(input);
                            }
                        }, 100);
                    });
                },

                cancelEdit() {
                    if (this.currentCell) {
                        this.currentCell.classList.remove('editing');
                        this.currentCell.innerHTML = this.originalHtml;
                        this.currentCell = null;
                        this.originalHtml = null;
                    }
                },

                async saveEdit(input) {
                    const employeeId = input.dataset.employeeId;
                    const field = input.dataset.field;
                    const type = input.dataset.type;
                    let value = type === 'checkbox' ? (input.checked ? 1 : 0) : input.value;

                    // حفظ النص المختار قبل حذف الـ input
                    let selectedText = '';
                    if (type === 'select' && input.selectedIndex >= 0) {
                        selectedText = input.options[input.selectedIndex]?.text || '';
                    }

                    const cell = this.currentCell;
                    cell.classList.remove('editing');
                    cell.innerHTML = '<span class="text-muted">جاري الحفظ...</span>';

                    try {
                        const response = await fetch(`/hr/employee-data-correction/${employeeId}`, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ field, value })
                        });

                        const data = await response.json();

                        if (data.success) {
                            this.showToast('تم التحديث بنجاح', 'success');
                            cell.classList.add('update-success');
                            setTimeout(() => cell.classList.remove('update-success'), 1000);

                            // تحديث القيمة المعروضة
                            cell.dataset.value = value;

                            // إذا تم تغيير الدرجة أو المرحلة، حدث البيانات في الصف
                            if (field === 'job_grade_id') {
                                const row = cell.closest('tr');
                                row.dataset.jobGradeId = value;
                            }
                            if (field === 'career_stage_id') {
                                const row = cell.closest('tr');
                                row.dataset.careerStageId = value;
                            }

                            if (type === 'select') {
                                // للعناوين الوظيفية: استخدم النص المحفوظ
                                if (field === 'job_title_id') {
                                    cell.textContent = selectedText || '-';
                                } else {
                                    cell.textContent = selectedText || this.options[field]?.[value] || '-';
                                }
                            } else if (type === 'checkbox') {
                                cell.innerHTML = value == 1
                                    ? '<span class="text-success fw-bold">✓</span>'
                                    : '<span class="text-danger fw-bold">✗</span>';
                            } else if (field === 'nominal_salary') {
                                cell.textContent = Number(value).toLocaleString();
                            } else {
                                cell.textContent = value || '-';
                            }

                            // تحديث الحقول المحسوبة إذا وُجدت
                            if (data.updated_data) {
                                const row = cell.closest('tr');

                                // تحديث الراتب إذا تم تغييره تلقائياً
                                if (data.salary_updated && data.updated_data.nominal_salary !== undefined) {
                                    const salaryCell = row.querySelector('td[data-field="nominal_salary"]');
                                    if (salaryCell) {
                                        salaryCell.dataset.value = data.updated_data.nominal_salary;
                                        salaryCell.textContent = Number(data.updated_data.nominal_salary).toLocaleString();
                                        salaryCell.classList.add('update-success');
                                        setTimeout(() => salaryCell.classList.remove('update-success'), 1000);
                                        this.showToast('تم تحديث الراتب تلقائياً', 'success');
                                    }
                                }

                                // تحديث الحقول readonly
                                if (data.updated_data.next_allowance_date !== undefined) {
                                    const allowanceCell = row.querySelector('td[data-field="next_allowance_date"]');
                                    if (allowanceCell) allowanceCell.textContent = data.updated_data.next_allowance_date || '-';
                                }
                                if (data.updated_data.next_promotion_date !== undefined) {
                                    const promotionCell = row.querySelector('td[data-field="next_promotion_date"]');
                                    if (promotionCell) promotionCell.textContent = data.updated_data.next_promotion_date || '-';
                                }
                            }
                        } else {
                            this.showToast(data.message || 'فشل التحديث', 'error');
                            cell.innerHTML = this.originalHtml;
                        }
                    } catch (error) {
                        this.showToast('حدث خطأ في الاتصال', 'error');
                        cell.innerHTML = this.originalHtml;
                    }

                    this.currentCell = null;
                    this.originalHtml = null;
                },

                showToast(message, type) {
                    const container = document.getElementById('toastContainer');
                    const toast = document.createElement('div');
                    toast.className = `toast toast-${type}`;
                    toast.textContent = message;
                    container.appendChild(toast);
                    setTimeout(() => toast.remove(), 3000);
                }
            };
        }
    </script>

</x-app-layout>
