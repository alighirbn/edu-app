<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('سجل عمليات الاستيراد') }}
        </h2>
    </x-slot>

<style>
    .import-card {
        transition: all 0.3s;
        border-right: 4px solid transparent;
    }

    .import-card:hover {
        transform: translateX(-5px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }

    .import-card.status-completed {
        border-right-color: #28a745;
    }

    .import-card.status-failed {
        border-right-color: #dc3545;
    }

    .import-card.status-processing {
        border-right-color: #ffc107;
    }

    .stats-mini {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
    }

    .stat-mini-item {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .filter-section {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 20px;
    }

    html.dark-mode .filter-section {
        background: var(--bg-tertiary);
    }
</style>

<div class="container-fluid">
    <!-- عنوان الصفحة -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-1">📚 سجل عمليات الاستيراد</h2>
                    <p class="text-muted">عرض وإدارة جميع عمليات استيراد الموظفين</p>
                </div>
                <a href="{{ route('hr.employee-import.index') }}" class="btn btn-primary">
                    <i class="fas fa-upload"></i> استيراد جديد
                </a>
            </div>
        </div>
    </div>

    <!-- الفلاتر والبحث -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="filter-section">
                <form method="GET" action="{{ route('hr.employee-import.history') }}" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">البحث</label>
                        <input type="text" name="search" class="form-control"
                               placeholder="ابحث باسم الملف أو Batch ID..."
                               value="{{ request('search') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">الحالة</label>
                        <select name="status" class="form-select">
                            <option value="">الكل</option>
                            <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>مكتمل</option>
                            <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>فاشل</option>
                            <option value="processing" {{ request('status') === 'processing' ? 'selected' : '' }}>جاري المعالجة</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">التاريخ</label>
                        <input type="date" name="date" class="form-control"
                               value="{{ request('date') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter"></i> تطبيق
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- إحصائيات سريعة -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-primary mb-0">{{ $imports->total() }}</h3>
                    <small class="text-muted">إجمالي العمليات</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-success mb-0">{{ $imports->where('status', 'completed')->count() }}</h3>
                    <small class="text-muted">عمليات ناجحة</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-danger mb-0">{{ $imports->where('status', 'failed')->count() }}</h3>
                    <small class="text-muted">عمليات فاشلة</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-info mb-0">{{ $imports->sum('new_employees') }}</h3>
                    <small class="text-muted">موظفين جدد</small>
                </div>
            </div>
        </div>
    </div>

    <!-- قائمة العمليات -->
    <div class="row">
        <div class="col-12">
            @if($imports->count() > 0)
            <div class="row">
                @foreach($imports as $import)
                <div class="col-md-6 mb-3">
                    <div class="card import-card status-{{ $import->status }}">
                        <div class="card-body">
                            <!-- الهيدر -->
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="flex-grow-1">
                                    <h5 class="mb-1">
                                        <i class="fas fa-file-excel text-success"></i>
                                        {{ $import->file_name }}
                                    </h5>
                                    <small class="text-muted">
                                        <i class="fas fa-calendar"></i> {{ $import->created_at->format('Y-m-d H:i') }}
                                        <span class="mx-2">|</span>
                                        <i class="fas fa-user"></i> {{ $import->user->name ?? 'غير محدد' }}
                                    </small>
                                </div>
                                <span class="badge
                                    @if($import->status === 'completed') bg-success
                                    @elseif($import->status === 'failed') bg-danger
                                    @else bg-warning @endif">
                                    @if($import->status === 'completed') مكتمل
                                    @elseif($import->status === 'failed') فاشل
                                    @else جاري @endif
                                </span>
                            </div>

                            <!-- الإحصائيات -->
                            @if($import->status === 'completed')
                            <div class="stats-mini mb-3">
                                <div class="stat-mini-item">
                                    <i class="fas fa-list text-primary"></i>
                                    <strong>{{ $import->total_rows }}</strong>
                                    <small class="text-muted">إجمالي</small>
                                </div>
                                <div class="stat-mini-item">
                                    <i class="fas fa-plus-circle text-success"></i>
                                    <strong>{{ $import->new_employees }}</strong>
                                    <small class="text-muted">جديد</small>
                                </div>
                                <div class="stat-mini-item">
                                    <i class="fas fa-sync text-warning"></i>
                                    <strong>{{ $import->updated_employees }}</strong>
                                    <small class="text-muted">محدّث</small>
                                </div>
                                @if($import->failed_rows > 0)
                                <div class="stat-mini-item">
                                    <i class="fas fa-exclamation-circle text-danger"></i>
                                    <strong>{{ $import->failed_rows }}</strong>
                                    <small class="text-muted">فاشل</small>
                                </div>
                                @endif
                            </div>
                            @endif

                            <!-- معلومات إضافية -->
                            <div class="mb-3">
                                <small class="text-muted">
                                    <strong>الاستراتيجية:</strong>
                                    @if($import->import_strategy === 'create-only') إضافة فقط
                                    @elseif($import->import_strategy === 'update-existing') تحديث فقط
                                    @elseif($import->import_strategy === 'create-or-update') إضافة وتحديث
                                    @elseif($import->import_strategy === 'merge-smart') دمج ذكي
                                    @else {{ $import->import_strategy }}
                                    @endif
                                </small>
                                <br>
                                <small class="text-muted">
                                    <strong>Batch ID:</strong>
                                    <code class="small">{{ $import->batch_id }}</code>
                                </small>
                            </div>

                            <!-- Progress Bar -->
                            @if($import->status === 'processing')
                            <div class="progress mb-3" style="height: 20px;">
                                <div class="progress-bar progress-bar-striped progress-bar-animated"
                                     role="progressbar"
                                     style="width: {{ $import->progress_percentage }}%">
                                    {{ $import->progress_percentage }}%
                                </div>
                            </div>
                            @endif

                            <!-- الإجراءات -->
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    @if($import->errors && count($import->errors) > 0)
                                    <span class="badge bg-danger">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        {{ count($import->errors) }} أخطاء
                                    </span>
                                    @endif
                                </div>
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('hr.employee-import.show', $import->id) }}"
                                       class="btn btn-outline-primary">
                                        <i class="fas fa-eye"></i> التفاصيل
                                    </a>
                                    @if($import->errors && count($import->errors) > 0)
                                    <a href="{{ route('hr.employee-import.download-errors', $import->id) }}"
                                       class="btn btn-outline-danger">
                                        <i class="fas fa-download"></i> الأخطاء
                                    </a>
                                    @endif
                                    <form action="{{ route('hr.employee-import.destroy', $import->id) }}"
                                          method="POST" class="d-inline"
                                          onsubmit="return confirm('هل أنت متأكد من حذف هذا السجل؟')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            <!-- Pagination -->
            <div class="row">
                <div class="col-12">
                    <div class="d-flex justify-content-center">
                        {{ $imports->links() }}
                    </div>
                </div>
            </div>
            @else
            <!-- حالة عدم وجود بيانات -->
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                    <h4 class="text-muted">لا توجد عمليات استيراد</h4>
                    <p class="text-muted">لم يتم العثور على أي عمليات استيراد تطابق معايير البحث</p>
                    <a href="{{ route('hr.employee-import.index') }}" class="btn btn-primary mt-3">
                        <i class="fas fa-upload"></i> ابدأ الاستيراد الآن
                    </a>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script>
// تحديث تلقائي للعمليات الجارية
document.addEventListener('DOMContentLoaded', function() {
    const processingImports = document.querySelectorAll('.status-processing');

    if (processingImports.length > 0) {
        // إعادة تحميل الصفحة كل 5 ثواني إذا كان هناك عمليات جارية
        setTimeout(() => {
            location.reload();
        }, 5000);
    }
});
</script>
@endpush
</x-app-layout>
