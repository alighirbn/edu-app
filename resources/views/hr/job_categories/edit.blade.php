<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('تعديل الفئة الوظيفية') }}
        </h2>
    </x-slot>

    <div class="container-fluid px-4" dir="rtl">
        {{-- Header --}}
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm"
                    style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <div class="card-body py-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="text-white">
                                <h4 class="mb-1">
                                    <i class="fas fa-edit me-2"></i>
                                    تعديل الفئة الوظيفية
                                </h4>
                                <p class="mb-0 opacity-75">تحديث معلومات الفئة: {{ $category->category_name }}</p>
                            </div>
                            <a href="{{ route('hr.job-categories.show', $category->id) }}" class="btn btn-light">
                                <i class="fas fa-arrow-right me-2"></i>
                                رجوع
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Error Messages --}}
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-circle fa-2x me-3"></i>
                    <div>
                        <h6 class="mb-2">يوجد أخطاء في النموذج:</h6>
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- Edit Form --}}
        <form action="{{ route('hr.job-categories.update', $category->id) }}" method="POST" id="editCategoryForm">
            @csrf
            @method('PUT')

            <div class="row">
                {{-- معلومات الفئة الأساسية --}}
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white py-3">
                            <h5 class="mb-0">
                                <i class="fas fa-info-circle text-primary me-2"></i>
                                المعلومات الأساسية
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            {{-- اسم الفئة بالعربي --}}
                            <div class="mb-4">
                                <label for="category_name" class="form-label fw-bold">
                                    اسم الفئة (بالعربي)
                                    <span class="text-danger">*</span>
                                </label>
                                <input type="text"
                                    class="form-control form-control-lg @error('category_name') is-invalid @enderror"
                                    id="category_name" name="category_name"
                                    value="{{ old('category_name', $category->category_name) }}"
                                    placeholder="مثال: قانوني، تدريسي، طبي" required autocomplete="off">
                                @error('category_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">
                                    <i class="fas fa-lightbulb text-warning"></i>
                                    سيتم تحديث هذا الاسم في جميع المسميات والقواعد المرتبطة
                                </div>
                            </div>

                            {{-- اسم الفئة بالإنجليزي --}}
                            <div class="mb-4">
                                <label for="category_name_en" class="form-label fw-bold">
                                    اسم الفئة (بالإنجليزي)
                                    <span class="text-muted small">(اختياري)</span>
                                </label>
                                <input type="text"
                                    class="form-control form-control-lg @error('category_name_en') is-invalid @enderror"
                                    id="category_name_en" name="category_name_en"
                                    value="{{ old('category_name_en', $category->category_name_en) }}"
                                    placeholder="Example: Legal, Teaching, Medical" dir="ltr" autocomplete="off">
                                @error('category_name_en')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- الوصف --}}
                            <div class="mb-4">
                                <label for="description" class="form-label fw-bold">
                                    الوصف
                                    <span class="text-muted small">(اختياري)</span>
                                </label>
                                <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description"
                                    rows="4" placeholder="أدخل وصفاً تفصيلياً للفئة الوظيفية...">{{ old('description', $category->description) }}</textarea>
                                @error('description')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            {{-- ترتيب العرض --}}
                            <div class="mb-4">
                                <label for="sort_order" class="form-label fw-bold">
                                    ترتيب العرض
                                    <span class="text-muted small">(اختياري)</span>
                                </label>
                                <input type="number" class="form-control @error('sort_order') is-invalid @enderror"
                                    id="sort_order" name="sort_order"
                                    value="{{ old('sort_order', $category->sort_order) }}" min="1"
                                    placeholder="1, 2, 3...">
                                @error('sort_order')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">
                                    <i class="fas fa-info-circle text-info"></i>
                                    الأرقام الأصغر تظهر أولاً في القوائم
                                </div>
                            </div>

                            {{-- الحالة --}}
                            <div class="mb-0">
                                <label class="form-label fw-bold d-block mb-3">الحالة</label>
                                <div class="form-check form-switch form-check-lg">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                                        value="1" {{ old('is_active', $category->is_active) ? 'checked' : '' }}
                                        style="width: 3em; height: 1.5em;">
                                    <label class="form-check-label" for="is_active">
                                        <span class="badge bg-success me-2">نشط</span>
                                        الفئة متاحة للاستخدام
                                    </label>
                                </div>
                                <div class="form-text mt-2">
                                    <i class="fas fa-exclamation-triangle text-warning"></i>
                                    إلغاء التفعيل سيؤثر على جميع المسميات المرتبطة
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- أزرار الحفظ --}}
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <button type="submit" class="btn btn-primary btn-lg px-5">
                                        <i class="fas fa-save me-2"></i>
                                        حفظ التعديلات
                                    </button>
                                    <a href="{{ route('hr.job-categories.show', $category->id) }}"
                                        class="btn btn-light btn-lg px-4 ms-2">
                                        <i class="fas fa-times me-2"></i>
                                        إلغاء
                                    </a>
                                </div>
                                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal"
                                    data-bs-target="#deleteCategoryModal">
                                    <i class="fas fa-trash-alt me-2"></i>
                                    حذف الفئة
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- الإحصائيات والمعلومات الجانبية --}}
                <div class="col-lg-4">
                    {{-- إحصائيات الفئة --}}
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-gradient text-white py-3"
                            style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                            <h6 class="mb-0">
                                <i class="fas fa-chart-bar me-2"></i>
                                إحصائيات الفئة
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3 pb-3 border-bottom">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted">
                                        <i class="fas fa-briefcase text-primary me-2"></i>
                                        عدد المسميات
                                    </span>
                                    <span class="badge bg-primary fs-6">{{ $category->jobTitles->count() }}</span>
                                </div>
                            </div>

                            <div class="mb-3 pb-3 border-bottom">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted">
                                        <i class="fas fa-route text-success me-2"></i>
                                        عدد القواعد
                                    </span>
                                    <span class="badge bg-success fs-6">
                                        {{ \App\Models\HR\JobTitleRule::where('job_category_id', $category->id)->count() }}
                                    </span>
                                </div>
                            </div>

                            <div class="mb-3 pb-3 border-bottom">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted">
                                        <i class="fas fa-users text-info me-2"></i>
                                        عدد الموظفين
                                    </span>
                                    <span class="badge bg-info fs-6">
                                        {{ $category->jobTitles->sum(function ($title) {
                                            return \App\Models\Basic\Employee\Employee::where('job_title_id', $title->id)->count();
                                        }) }}
                                    </span>
                                </div>
                            </div>

                            <div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-muted">
                                        <i class="fas fa-calendar-alt text-warning me-2"></i>
                                        تاريخ الإنشاء
                                    </span>
                                    <span class="small">{{ $category->created_at->format('Y-m-d') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- المسميات المرتبطة --}}
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-light py-3">
                            <h6 class="mb-0">
                                <i class="fas fa-list text-primary me-2"></i>
                                المسميات المرتبطة ({{ $category->jobTitles->count() }})
                            </h6>
                        </div>
                        <div class="card-body p-0">
                            @if ($category->jobTitles->count() > 0)
                                <div class="list-group list-group-flush">
                                    @foreach ($category->jobTitles->sortByDesc('job_grade_id') as $title)
                                        <div class="list-group-item">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <i class="fas fa-briefcase text-muted me-2"></i>
                                                    {{ $title->job_title }}
                                                </div>
                                                <span class="badge bg-secondary">درجة
                                                    {{ $title->job_grade_id }}</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="p-4 text-center text-muted">
                                    <i class="fas fa-inbox fa-3x mb-3 opacity-25"></i>
                                    <p class="mb-0">لا توجد مسميات مرتبطة</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- تنبيهات --}}
                    <div class="card border-0 shadow-sm border-warning"
                        style="border-right: 4px solid #ffc107 !important;">
                        <div class="card-body">
                            <h6 class="text-warning mb-3">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                تنبيهات مهمة
                            </h6>
                            <ul class="small mb-0 pe-3">
                                <li class="mb-2">تغيير اسم الفئة سيؤثر على جميع السجلات المرتبطة</li>
                                <li class="mb-2">تعطيل الفئة سيمنع استخدامها في العمليات الجديدة</li>
                                <li class="mb-0">حذف الفئة سيحذف جميع المسميات والقواعد المرتبطة</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    {{-- Delete Confirmation Modal --}}
    <div class="modal fade" id="deleteCategoryModal" tabindex="-1" aria-labelledby="deleteCategoryModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteCategoryModalLabel">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        تأكيد الحذف
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="text-center mb-4">
                        <i class="fas fa-trash-alt text-danger fa-4x mb-3"></i>
                        <h5 class="mb-3">هل أنت متأكد من حذف هذه الفئة؟</h5>
                        <p class="text-muted mb-4">
                            سيتم حذف الفئة "<strong>{{ $category->category_name }}</strong>"
                            و <strong>{{ $category->jobTitles->count() }}</strong> مسمى وظيفي
                            و
                            <strong>{{ \App\Models\HR\JobTitleRule::where('job_category_id', $category->id)->count() }}</strong>
                            قاعدة
                        </p>
                    </div>

                    @if ($category->jobTitles->count() > 0)
                        <div class="alert alert-warning mb-0">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <strong>تحذير:</strong> هذه العملية لا يمكن التراجع عنها!
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>
                        إلغاء
                    </button>
                    <form action="{{ route('hr.job-categories.destroy', $category->id) }}" method="POST"
                        class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash-alt me-2"></i>
                            نعم، احذف الفئة
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <style>
        .form-control:focus,
        .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .form-control-lg {
            font-size: 1.1rem;
            padding: 0.75rem 1rem;
        }

        .form-check-input:checked {
            background-color: #28a745;
            border-color: #28a745;
        }

        .list-group-item {
            border-right: 0;
            border-left: 0;
            transition: background-color 0.2s;
        }

        .list-group-item:hover {
            background-color: #f8f9fa;
        }

        .card {
            border-radius: 12px;
            overflow: hidden;
        }

        .btn-lg {
            padding: 0.75rem 1.5rem;
            font-size: 1.05rem;
        }

        .bg-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // تأكيد قبل الحفظ إذا كان هناك تغيير في الاسم
            const form = document.getElementById('editCategoryForm');
            const originalName = '{{ $category->category_name }}';
            const nameInput = document.getElementById('category_name');

            form.addEventListener('submit', function(e) {
                if (nameInput.value !== originalName) {
                    if (!confirm('تم تغيير اسم الفئة من "' + originalName + '" إلى "' + nameInput.value +
                            '".\n\nسيتم تحديث جميع السجلات المرتبطة. هل تريد المتابعة؟')) {
                        e.preventDefault();
                    }
                }
            });

            // تفعيل tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });
        });
    </script>

</x-app-layout>
