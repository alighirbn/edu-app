<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('تصحيح بيانات الموظفين') }}
        </h2>
    </x-slot>

    <style>
        .editable-cell {
            cursor: pointer;
            transition: all 0.15s ease;
            min-width: 80px;
            position: relative;
        }
        .editable-cell:hover {
            background-color: #dbeafe !important;
        }
        .readonly-cell {
            background-color: #f9fafb !important;
            color: #6b7280;
        }
        .editing-cell {
            background-color: #fef3c7 !important;
            padding: 2px !important;
        }
        .saving-cell {
            opacity: 0.6;
            pointer-events: none;
        }
        .editable-input {
            width: 100%;
            padding: 4px 8px;
            border: 2px solid #3b82f6;
            border-radius: 4px;
            font-size: 12px;
            outline: none;
        }
        .editable-input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }
        .cell-updated {
            animation: flash-success 0.8s ease-out;
        }
        @keyframes flash-success {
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
            padding: 8px 10px !important;
            vertical-align: middle;
        }
        .toast-wrapper {
            position: fixed;
            bottom: 20px;
            left: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .toast-item {
            padding: 12px 20px;
            border-radius: 8px;
            color: white;
            font-size: 14px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            animation: slideIn 0.3s ease-out;
        }
        @keyframes slideIn {
            from { transform: translateX(-100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        .toast-success { background-color: #10b981; }
        .toast-error { background-color: #ef4444; }
        .toast-info { background-color: #3b82f6; }
        .spinner {
            display: inline-block;
            width: 14px;
            height: 14px;
            border: 2px solid #e5e7eb;
            border-top-color: #3b82f6;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .employee-row:hover {
            background-color: #f8fafc;
        }
        html.dark-mode .editable-cell:hover { background-color: rgba(59, 130, 246, 0.18) !important; }
        html.dark-mode .readonly-cell { background-color: var(--bg-tertiary) !important; color: var(--text-muted); }
        html.dark-mode .editing-cell { background-color: rgba(234, 179, 8, 0.18) !important; }
        html.dark-mode .employee-row:hover { background-color: rgba(255, 255, 255, 0.04); }
    </style>

    <div class="container-fluid py-3" x-data="employeeCorrectionApp()">
        {{-- زر العودة --}}
        <div class="mb-3">
            <x-hr-dashboard-button />
        </div>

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
                                <select name="job_grade_id" class="form-select form-select-sm" autocomplete="off">
                                    <option value="" {{ !request('job_grade_id') ? 'selected' : '' }}>-- كل الدرجات --</option>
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
                    <table class="table table-bordered mb-0">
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
                                <th class="text-center">تاريخ التعيين</th>
                                <th class="text-center" title="تنحسب بس للموظف اللي ماعنده تاريخ تعيين">الخبرة (بدون تعيين)</th>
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
                            <tr class="employee-row" x-data="employeeRow(@js([
                                'id' => $emp->id,
                                'job_grade_id' => $emp->job_grade_id,
                                'career_stage_id' => $emp->career_stage_id,
                                'job_title_id' => $emp->job_title_id,
                                'academic_achievement_id' => $emp->academic_achievement_id,
                                'is_certificate_matching' => $emp->is_certificate_matching ? 1 : 0,
                                'experience_years' => $emp->experience_years,
                                'appointment_date' => $emp->appointment_date ? \Carbon\Carbon::parse($emp->appointment_date)->format('Y-m-d') : '',
                                'job_grade_date' => $emp->job_grade_date ? \Carbon\Carbon::parse($emp->job_grade_date)->format('Y-m-d') : '',
                                'career_stage_date' => $emp->career_stage_date ? \Carbon\Carbon::parse($emp->career_stage_date)->format('Y-m-d') : '',
                                'nominal_salary' => $emp->nominal_salary,
                                'total_appreciation_months' => $emp->total_appreciation_months ?? 0,
                                'next_allowance_date' => $emp->next_allowance_date ? \Carbon\Carbon::parse($emp->next_allowance_date)->format('Y-m-d') : '',
                                'next_promotion_date' => $emp->next_promotion_date ? \Carbon\Carbon::parse($emp->next_promotion_date)->format('Y-m-d') : '',
                            ]))">
                                <td class="text-center text-muted">{{ $employees->firstItem() + $index }}</td>
                                <td>{{ $emp->job_number }}</td>
                                <td>{{ $emp->full_name }}</td>

                                {{-- الدرجة --}}
                                <td class="text-center editable-cell"
                                    :class="{ 'editing-cell': editing === 'job_grade_id', 'saving-cell': saving === 'job_grade_id', 'cell-updated': updated === 'job_grade_id' }"
                                    @click="edit('job_grade_id', 'select')">
                                    <template x-if="editing === 'job_grade_id'">
                                        <select class="editable-input"
                                                x-model="editValue"
                                                @keydown.enter.prevent="save()"
                                                @keydown.escape.prevent="cancel()"
                                                x-ref="input"
                                                x-init="$nextTick(() => $refs.input?.focus())">
                                            <option value="">-- اختر --</option>
                                            <template x-for="(name, id) in $store.options.job_grades" :key="id">
                                                <option :value="id" x-text="name"></option>
                                            </template>
                                        </select>
                                    </template>
                                    <template x-if="editing !== 'job_grade_id'">
                                        <span>
                                            <template x-if="saving === 'job_grade_id'"><span class="spinner"></span></template>
                                            <span x-text="$store.options.job_grades[data.job_grade_id] || '-'"></span>
                                        </span>
                                    </template>
                                </td>

                                {{-- المرحلة --}}
                                <td class="text-center editable-cell"
                                    :class="{ 'editing-cell': editing === 'career_stage_id', 'saving-cell': saving === 'career_stage_id', 'cell-updated': updated === 'career_stage_id' }"
                                    @click="edit('career_stage_id', 'select')">
                                    <template x-if="editing === 'career_stage_id'">
                                        <select class="editable-input"
                                                x-model="editValue"
                                                @keydown.enter.prevent="save()"
                                                @keydown.escape.prevent="cancel()"
                                                x-ref="input"
                                                x-init="$nextTick(() => $refs.input?.focus())">
                                            <option value="">-- اختر --</option>
                                            <template x-for="(name, id) in $store.options.career_stages" :key="id">
                                                <option :value="id" x-text="name"></option>
                                            </template>
                                        </select>
                                    </template>
                                    <template x-if="editing !== 'career_stage_id'">
                                        <span>
                                            <template x-if="saving === 'career_stage_id'"><span class="spinner"></span></template>
                                            <span x-text="$store.options.career_stages[data.career_stage_id] || '-'"></span>
                                        </span>
                                    </template>
                                </td>

                                {{-- العنوان الوظيفي --}}
                                <td class="editable-cell"
                                    :class="{ 'editing-cell': editing === 'job_title_id', 'saving-cell': saving === 'job_title_id', 'cell-updated': updated === 'job_title_id' }"
                                    @click="editJobTitle()">
                                    <template x-if="editing === 'job_title_id'">
                                        <div>
                                            <template x-if="loadingJobTitles">
                                                <span class="text-muted"><span class="spinner"></span> جاري التحميل...</span>
                                            </template>
                                            <template x-if="!loadingJobTitles">
                                                <select class="editable-input"
                                                        x-model="editValue"
                                                        @keydown.enter.prevent="save()"
                                                        @keydown.escape.prevent="cancel()"
                                                        x-ref="jobTitleInput">
                                                    <option value="">-- اختر --</option>
                                                    <template x-for="(name, id) in filteredJobTitles" :key="id">
                                                        <option :value="id" x-text="name"></option>
                                                    </template>
                                                </select>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="editing !== 'job_title_id'">
                                        <span>
                                            <template x-if="saving === 'job_title_id'"><span class="spinner"></span></template>
                                            <span x-text="getJobTitleName()"></span>
                                        </span>
                                    </template>
                                </td>

                                {{-- الشهادة --}}
                                <td class="editable-cell"
                                    :class="{ 'editing-cell': editing === 'academic_achievement_id', 'saving-cell': saving === 'academic_achievement_id', 'cell-updated': updated === 'academic_achievement_id' }"
                                    @click="edit('academic_achievement_id', 'select')">
                                    <template x-if="editing === 'academic_achievement_id'">
                                        <select class="editable-input"
                                                x-model="editValue"
                                                @keydown.enter.prevent="save()"
                                                @keydown.escape.prevent="cancel()"
                                                x-ref="input"
                                                x-init="$nextTick(() => $refs.input?.focus())">
                                            <option value="">-- اختر --</option>
                                            <template x-for="(name, id) in $store.options.academic_achievements" :key="id">
                                                <option :value="id" x-text="name"></option>
                                            </template>
                                        </select>
                                    </template>
                                    <template x-if="editing !== 'academic_achievement_id'">
                                        <span>
                                            <template x-if="saving === 'academic_achievement_id'"><span class="spinner"></span></template>
                                            <span x-text="$store.options.academic_achievements[data.academic_achievement_id] || '-'"></span>
                                        </span>
                                    </template>
                                </td>

                                {{-- مطابقة --}}
                                <td class="text-center editable-cell"
                                    :class="{ 'saving-cell': saving === 'is_certificate_matching', 'cell-updated': updated === 'is_certificate_matching' }"
                                    @click="toggleCertificateMatching()">
                                    <template x-if="saving === 'is_certificate_matching'">
                                        <span class="spinner"></span>
                                    </template>
                                    <template x-if="saving !== 'is_certificate_matching'">
                                        <span :class="data.is_certificate_matching == 1 ? 'text-success fw-bold' : 'text-danger fw-bold'"
                                              x-text="data.is_certificate_matching == 1 ? '✓' : '✗'"></span>
                                    </template>
                                </td>

                                {{-- تاريخ التعيين: منه تنحسب سنوات الخدمة (شرط ترفيع الدبلوم الإداري) --}}
                                <td class="text-center editable-cell"
                                    :class="{ 'editing-cell': editing === 'appointment_date', 'saving-cell': saving === 'appointment_date', 'cell-updated': updated === 'appointment_date' }"
                                    @click="edit('appointment_date', 'date')">
                                    <template x-if="editing === 'appointment_date'">
                                        <input type="date"
                                               class="editable-input"
                                               x-model="editValue"
                                               @keydown.enter.prevent="save()"
                                               @keydown.escape.prevent="cancel()"
                                               x-ref="input"
                                               x-init="$nextTick(() => $refs.input?.focus())">
                                    </template>
                                    <template x-if="editing !== 'appointment_date'">
                                        <span>
                                            <template x-if="saving === 'appointment_date'"><span class="spinner"></span></template>
                                            <span x-text="data.appointment_date || '-'"></span>
                                        </span>
                                    </template>
                                </td>

                                {{-- الخبرة (بس إذا ماكو تاريخ تعيين) --}}
                                <td class="text-center editable-cell"
                                    :class="{ 'editing-cell': editing === 'experience_years', 'saving-cell': saving === 'experience_years', 'cell-updated': updated === 'experience_years' }"
                                    @click="edit('experience_years', 'number')">
                                    <template x-if="editing === 'experience_years'">
                                        <input type="number"
                                               step="0.5"
                                               min="0"
                                               class="editable-input"
                                               x-model="editValue"
                                               @keydown.enter.prevent="save()"
                                               @keydown.escape.prevent="cancel()"
                                               x-ref="input"
                                               x-init="$nextTick(() => { $refs.input?.focus(); $refs.input?.select(); })">
                                    </template>
                                    <template x-if="editing !== 'experience_years'">
                                        <span>
                                            <template x-if="saving === 'experience_years'"><span class="spinner"></span></template>
                                            <span x-text="data.experience_years ?? '-'"></span>
                                        </span>
                                    </template>
                                </td>

                                {{-- تاريخ الدرجة --}}
                                <td class="text-center editable-cell"
                                    :class="{ 'editing-cell': editing === 'job_grade_date', 'saving-cell': saving === 'job_grade_date', 'cell-updated': updated === 'job_grade_date' }"
                                    @click="edit('job_grade_date', 'date')">
                                    <template x-if="editing === 'job_grade_date'">
                                        <input type="date"
                                               class="editable-input"
                                               x-model="editValue"
                                               @keydown.enter.prevent="save()"
                                               @keydown.escape.prevent="cancel()"
                                               x-ref="input"
                                               x-init="$nextTick(() => $refs.input?.focus())">
                                    </template>
                                    <template x-if="editing !== 'job_grade_date'">
                                        <span>
                                            <template x-if="saving === 'job_grade_date'"><span class="spinner"></span></template>
                                            <span x-text="data.job_grade_date || '-'"></span>
                                        </span>
                                    </template>
                                </td>

                                {{-- تاريخ المرحلة --}}
                                <td class="text-center editable-cell"
                                    :class="{ 'editing-cell': editing === 'career_stage_date', 'saving-cell': saving === 'career_stage_date', 'cell-updated': updated === 'career_stage_date' }"
                                    @click="edit('career_stage_date', 'date')">
                                    <template x-if="editing === 'career_stage_date'">
                                        <input type="date"
                                               class="editable-input"
                                               x-model="editValue"
                                               @keydown.enter.prevent="save()"
                                               @keydown.escape.prevent="cancel()"
                                               x-ref="input"
                                               x-init="$nextTick(() => $refs.input?.focus())">
                                    </template>
                                    <template x-if="editing !== 'career_stage_date'">
                                        <span>
                                            <template x-if="saving === 'career_stage_date'"><span class="spinner"></span></template>
                                            <span x-text="data.career_stage_date || '-'"></span>
                                        </span>
                                    </template>
                                </td>

                                {{-- الراتب --}}
                                <td class="text-center editable-cell"
                                    :class="{ 'editing-cell': editing === 'nominal_salary', 'saving-cell': saving === 'nominal_salary', 'cell-updated': updated === 'nominal_salary' }"
                                    @click="edit('nominal_salary', 'number')">
                                    <template x-if="editing === 'nominal_salary'">
                                        <input type="number"
                                               step="1000"
                                               min="0"
                                               class="editable-input"
                                               x-model="editValue"
                                               @keydown.enter.prevent="save()"
                                               @keydown.escape.prevent="cancel()"
                                               x-ref="input"
                                               x-init="$nextTick(() => { $refs.input?.focus(); $refs.input?.select(); })">
                                    </template>
                                    <template x-if="editing !== 'nominal_salary'">
                                        <span>
                                            <template x-if="saving === 'nominal_salary'"><span class="spinner"></span></template>
                                            <span x-text="formatNumber(data.nominal_salary)"></span>
                                        </span>
                                    </template>
                                </td>

                                {{-- حقول للعرض فقط --}}
                                <td class="text-center readonly-cell"
                                    :class="{ 'cell-updated': updated === 'total_appreciation_months' }"
                                    x-text="data.total_appreciation_months ?? 0"></td>
                                <td class="text-center readonly-cell"
                                    :class="{ 'cell-updated': updated === 'next_allowance_date' }"
                                    x-text="data.next_allowance_date || '-'"></td>
                                <td class="text-center readonly-cell"
                                    :class="{ 'cell-updated': updated === 'next_promotion_date' }"
                                    x-text="data.next_promotion_date || '-'"></td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="16" class="text-center py-4 text-muted">لا توجد بيانات</td>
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
        <div class="toast-wrapper">
            <template x-for="toast in toasts" :key="toast.id">
                <div class="toast-item" :class="'toast-' + toast.type" x-text="toast.message"
                     x-init="setTimeout(() => removeToast(toast.id), 3000)"></div>
            </template>
        </div>
    </div>

    <script>
        // إعادة تعيين فلتر الدرجة عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', () => {
            const gradeSelect = document.querySelector('select[name="job_grade_id"]');
            const urlParams = new URLSearchParams(window.location.search);
            const gradeParam = urlParams.get('job_grade_id');
            if (gradeSelect && (!gradeParam || gradeParam === '')) {
                gradeSelect.value = '';
            }
        });

        // Global store للخيارات
        document.addEventListener('alpine:init', () => {
            Alpine.store('options', {
                job_grades: @json($jobGrades->pluck('job_grade', 'id')),
                career_stages: @json($careerStages->pluck('career_stage', 'id')),
                job_titles: @json($jobTitles->pluck('job_title', 'id')),
                academic_achievements: @json($academicAchievements->pluck('academic_achievement', 'id')),
            });

            Alpine.store('csrf', document.querySelector('meta[name="csrf-token"]').content);
        });

        function employeeCorrectionApp() {
            return {
                toasts: [],
                toastId: 0,

                showToast(message, type = 'success') {
                    const id = ++this.toastId;
                    this.toasts.push({ id, message, type });
                },

                removeToast(id) {
                    this.toasts = this.toasts.filter(t => t.id !== id);
                }
            };
        }

        function employeeRow(initialData) {
            return {
                data: initialData,
                editing: null,
                editValue: null,
                editField: null,
                saving: null,
                updated: null,
                loadingJobTitles: false,
                filteredJobTitles: {},
                cachedJobTitleName: null,

                edit(field, type) {
                    if (this.saving || this.editing === field) return;

                    // إلغاء أي تحرير سابق
                    this.cancel();

                    this.editing = field;
                    this.editField = field;
                    this.editValue = this.data[field] ?? '';
                },

                async editJobTitle() {
                    if (this.saving || this.editing === 'job_title_id') return;

                    this.cancel();
                    this.editing = 'job_title_id';
                    this.editField = 'job_title_id';
                    this.editValue = this.data.job_title_id ?? '';
                    this.loadingJobTitles = true;

                    try {
                        const response = await fetch(`{{ route('hr.employee-data-correction.job-titles-by-grade') }}?job_grade_id=${this.data.job_grade_id}`, {
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': Alpine.store('csrf')
                            }
                        });
                        const result = await response.json();

                        if (result.success) {
                            this.filteredJobTitles = result.job_titles;
                            this.$nextTick(() => {
                                this.$refs.jobTitleInput?.focus();
                            });
                        } else {
                            this.showToast('فشل تحميل العناوين الوظيفية', 'error');
                            this.cancel();
                        }
                    } catch (error) {
                        this.showToast('حدث خطأ في الاتصال', 'error');
                        this.cancel();
                    } finally {
                        this.loadingJobTitles = false;
                    }
                },

                cancel() {
                    this.editing = null;
                    this.editValue = null;
                    this.editField = null;
                    this.loadingJobTitles = false;
                },

                async toggleCertificateMatching() {
                    if (this.saving) return;

                    const newValue = this.data.is_certificate_matching == 1 ? 0 : 1;
                    await this.saveField('is_certificate_matching', newValue);
                },

                async save() {
                    if (!this.editing || this.saving) return;

                    const field = this.editField;
                    const value = this.editValue;

                    // التحقق من عدم تغيير القيمة
                    if (value == this.data[field]) {
                        this.cancel();
                        return;
                    }

                    this.cancel();
                    await this.saveField(field, value);
                },

                async saveField(field, value) {
                    this.saving = field;

                    try {
                        const response = await fetch('{{ route('hr.employee-data-correction.update', 987654321) }}'.replace('987654321', this.data.id), {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': Alpine.store('csrf'),
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ field, value })
                        });

                        const result = await response.json();

                        if (result.success) {
                            // تحديث البيانات المحلية
                            this.data[field] = value;

                            // مسح الكاش عند تغيير العنوان الوظيفي
                            if (field === 'job_title_id') {
                                this.cachedJobTitleName = null;
                            }

                            // تحديث الحقول المحسوبة
                            if (result.updated_data) {
                                if (result.updated_data.next_allowance_date !== undefined) {
                                    this.data.next_allowance_date = result.updated_data.next_allowance_date || '';
                                    this.flashUpdate('next_allowance_date');
                                }
                                if (result.updated_data.next_promotion_date !== undefined) {
                                    this.data.next_promotion_date = result.updated_data.next_promotion_date || '';
                                    this.flashUpdate('next_promotion_date');
                                }
                                if (result.updated_data.total_appreciation_months !== undefined) {
                                    this.data.total_appreciation_months = result.updated_data.total_appreciation_months;
                                    this.flashUpdate('total_appreciation_months');
                                }
                                if (result.salary_updated && result.updated_data.nominal_salary !== undefined) {
                                    this.data.nominal_salary = result.updated_data.nominal_salary;
                                    this.flashUpdate('nominal_salary');
                                    this.showToast('تم تحديث الراتب تلقائياً', 'info');
                                }
                            }

                            this.flashUpdate(field);
                            this.showToast('تم التحديث بنجاح', 'success');
                        } else {
                            this.showToast(result.message || 'فشل التحديث', 'error');
                        }
                    } catch (error) {
                        this.showToast('حدث خطأ في الاتصال', 'error');
                    } finally {
                        this.saving = null;
                    }
                },

                flashUpdate(field) {
                    this.updated = field;
                    setTimeout(() => {
                        if (this.updated === field) {
                            this.updated = null;
                        }
                    }, 800);
                },

                showToast(message, type) {
                    // الوصول للـ parent component
                    const app = Alpine.$data(document.querySelector('[x-data="employeeCorrectionApp()"]'));
                    if (app) {
                        app.showToast(message, type);
                    }
                },

                getJobTitleName() {
                    if (!this.data.job_title_id) return '-';

                    // استخدام الكاش إذا متوفر
                    if (this.cachedJobTitleName && this.cachedJobTitleId === this.data.job_title_id) {
                        return this.cachedJobTitleName;
                    }

                    // البحث في الـ filtered أولاً ثم في الكل
                    const name = this.filteredJobTitles[this.data.job_title_id]
                              || Alpine.store('options').job_titles[this.data.job_title_id]
                              || '-';

                    // تخزين في الكاش
                    this.cachedJobTitleName = name;
                    this.cachedJobTitleId = this.data.job_title_id;

                    return name;
                },

                formatNumber(value) {
                    if (value === null || value === undefined || value === '') return '-';
                    return Number(value).toLocaleString('en-US');
                }
            };
        }
    </script>

</x-app-layout>
