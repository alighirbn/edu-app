<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __(' الفئات الوظيفية') }}
        </h2>

        <style>
            .table tbody tr {
                transition: all 0.2s;
            }

            .table tbody tr:hover {
                background-color: #f8f9fa;
                transform: translateX(-2px);
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            }

            .btn-group .btn {
                border-radius: 0;
            }

            .btn-group .btn:first-child {
                border-top-right-radius: 0.25rem;
                border-bottom-right-radius: 0.25rem;
            }

            .btn-group .btn:last-child {
                border-top-left-radius: 0.25rem;
                border-bottom-left-radius: 0.25rem;
            }

            .card {
                border-radius: 12px;
                overflow: hidden;
            }

            #searchInput:focus {
                border-color: #667eea;
                box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
            }
        </style>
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
                                    <i class="fas fa-layer-group me-2"></i>
                                    الفئات الوظيفية
                                </h4>
                                <p class="mb-0 opacity-75">إدارة الفئات الوظيفية ومسارات الترفيع</p>
                            </div>
                            <div class="d-flex gap-2">
                                <x-hr-dashboard-button class="btn btn-secondary btn-lg" />
                                <a href="{{ route('hr.job-categories.create') }}" class="btn btn-light btn-lg">
                                <i class="fas fa-plus me-2"></i>
                                إضافة فئة جديدة
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Success Message --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fas fa-check-circle fa-2x me-3"></i>
                    <div>{{ session('success') }}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- Statistics Cards --}}
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-3">
                                <div class="rounded-circle p-3" style="background: rgba(102, 126, 234, 0.1);">
                                    <i class="fas fa-layer-group fa-2x text-primary"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="text-muted mb-1">إجمالي الفئات</h6>
                                <h3 class="mb-0">{{ $categories->total() }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-3">
                                <div class="rounded-circle p-3" style="background: rgba(40, 167, 69, 0.1);">
                                    <i class="fas fa-check-circle fa-2x text-success"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="text-muted mb-1">الفئات النشطة</h6>
                                <h3 class="mb-0">{{ $categories->where('is_active', true)->count() }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-3">
                                <div class="rounded-circle p-3" style="background: rgba(23, 162, 184, 0.1);">
                                    <i class="fas fa-briefcase fa-2x text-info"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="text-muted mb-1">إجمالي المسميات</h6>
                                <h3 class="mb-0">{{ $categories->sum('job_titles_count') }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-3">
                                <div class="rounded-circle p-3" style="background: rgba(255, 193, 7, 0.1);">
                                    <i class="fas fa-route fa-2x text-warning"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="text-muted mb-1">إجمالي القواعد</h6>
                                <h3 class="mb-0">{{ \App\Models\HR\JobTitleRule::count() }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Categories Table --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-list text-primary me-2"></i>
                        قائمة الفئات ({{ $categories->total() }})
                    </h5>
                    <div class="d-flex gap-2">
                        <input type="text" id="searchInput" class="form-control" placeholder="بحث..."
                            style="width: 250px;">
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                @if ($categories->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="categoriesTable">
                            <thead class="bg-light">
                                <tr>
                                    <th class="px-4 py-3" width="5%">#</th>
                                    <th class="px-4 py-3" width="20%">اسم الفئة</th>
                                    <th class="px-4 py-3" width="20%">الاسم بالإنجليزي</th>
                                    <th class="px-4 py-3" width="25%">الوصف</th>
                                    <th class="px-4 py-3 text-center" width="10%">المسميات</th>
                                    <th class="px-4 py-3 text-center" width="10%">الحالة</th>
                                    <th class="px-4 py-3 text-center" width="10%">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($categories as $index => $category)
                                    <tr>
                                        <td class="px-4">
                                            <span class="text-muted">{{ $categories->firstItem() + $index }}</span>
                                        </td>
                                        <td class="px-4">
                                            <div class="d-flex align-items-center">
                                                <div class="rounded-circle me-3 d-flex align-items-center justify-content-center"
                                                    style="width: 40px; height: 40px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                                    <i class="fas fa-layer-group text-white"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-bold">{{ $category->category_name }}</div>
                                                    <small
                                                        class="text-muted">{{ $category->created_at->format('Y-m-d') }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-4">
                                            <span class="text-muted"
                                                dir="ltr">{{ $category->category_name_en ?? '-' }}</span>
                                        </td>
                                        <td class="px-4">
                                            <div class="text-muted small"
                                                style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                                {{ $category->description ?? 'لا يوجد وصف' }}
                                            </div>
                                        </td>
                                        <td class="px-4 text-center">
                                            <span class="badge bg-primary fs-6">
                                                {{ $category->job_titles_count }}
                                            </span>
                                        </td>
                                        <td class="px-4 text-center">
                                            @if ($category->is_active)
                                                <span class="badge bg-success">
                                                    <i class="fas fa-check me-1"></i>
                                                    نشط
                                                </span>
                                            @else
                                                <span class="badge bg-secondary">
                                                    <i class="fas fa-times me-1"></i>
                                                    غير نشط
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 text-center">
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('hr.job-categories.show', $category->id) }}"
                                                    class="btn btn-sm btn-outline-primary" data-bs-toggle="tooltip"
                                                    title="عرض">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('hr.job-categories.edit', $category->id) }}"
                                                    class="btn btn-sm btn-outline-success" data-bs-toggle="tooltip"
                                                    title="تعديل">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-outline-danger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#deleteModal{{ $category->id }}" title="حذف">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>

                                    {{-- Delete Modal --}}
                                    <div class="modal fade" id="deleteModal{{ $category->id }}" tabindex="-1"
                                        aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow">
                                                <div class="modal-header bg-danger text-white">
                                                    <h5 class="modal-title">
                                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                                        تأكيد الحذف
                                                    </h5>
                                                    <button type="button" class="btn-close btn-close-white"
                                                        data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="text-center">
                                                        <i class="fas fa-trash-alt text-danger fa-4x mb-3"></i>
                                                        <h5 class="mb-3">هل أنت متأكد؟</h5>
                                                        <p class="text-muted mb-4">
                                                            سيتم حذف الفئة
                                                            "<strong>{{ $category->category_name }}</strong>"
                                                            و <strong>{{ $category->job_titles_count }}</strong> مسمى
                                                            وظيفي مرتبط
                                                        </p>
                                                        <div class="alert alert-warning">
                                                            <i class="fas fa-exclamation-circle me-2"></i>
                                                            هذه العملية لا يمكن التراجع عنها!
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary"
                                                        data-bs-dismiss="modal">إلغاء</button>
                                                    <form
                                                        action="{{ route('hr.job-categories.destroy', $category->id) }}"
                                                        method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger">
                                                            <i class="fas fa-trash-alt me-2"></i>
                                                            نعم، احذف
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    @if ($categories->hasPages())
                        <div class="card-footer bg-white border-top">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="text-muted small">
                                    عرض {{ $categories->firstItem() }} - {{ $categories->lastItem() }} من
                                    {{ $categories->total() }}
                                </div>
                                <div>
                                    {{ $categories->links() }}
                                </div>
                            </div>
                        </div>
                    @endif
                @else
                    <div class="p-5 text-center">
                        <i class="fas fa-inbox fa-4x text-muted mb-4 opacity-25"></i>
                        <h5 class="text-muted mb-3">لا توجد فئات وظيفية</h5>
                        <p class="text-muted mb-4">ابدأ بإضافة أول فئة وظيفية</p>
                        <a href="{{ route('hr.job-categories.create') }}" class="btn btn-primary btn-lg">
                            <i class="fas fa-plus me-2"></i>
                            إضافة فئة جديدة
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // تفعيل tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function(tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // البحث في الجدول
            const searchInput = document.getElementById('searchInput');
            const table = document.getElementById('categoriesTable');

            if (searchInput && table) {
                searchInput.addEventListener('keyup', function() {
                    const filter = this.value.toLowerCase();
                    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

                    Array.from(rows).forEach(function(row) {
                        // تخطي الـ modals
                        if (row.classList.contains('modal')) return;

                        const text = row.textContent.toLowerCase();
                        row.style.display = text.includes(filter) ? '' : 'none';
                    });
                });
            }

            // تلاشي رسالة النجاح بعد 5 ثواني
            const alertElement = document.querySelector('.alert-success');
            if (alertElement) {
                setTimeout(function() {
                    alertElement.classList.remove('show');
                    setTimeout(function() {
                        alertElement.remove();
                    }, 150);
                }, 5000);
            }
        });
    </script>
</x-app-layout>
