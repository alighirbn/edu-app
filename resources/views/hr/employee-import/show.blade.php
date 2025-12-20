<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('تفاصيل عملية الاستيراد') }}
        </h2>
    </x-slot>

<style>
    .stat-card {
        border-left: 4px solid;
        transition: transform 0.2s;
    }

    .stat-card:hover {
        transform: translateY(-5px);
    }

    .timeline {
        position: relative;
        padding: 20px 0;
    }

    .timeline-item {
        position: relative;
        padding-left: 30px;
        padding-bottom: 20px;
        border-left: 2px solid #dee2e6;
    }

    .timeline-item:last-child {
        border-left: none;
    }

    .timeline-dot {
        position: absolute;
        left: -8px;
        width: 14px;
        height: 14px;
        border-radius: 50%;
        background: #007bff;
        border: 2px solid white;
    }

    .source-badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 3px;
        font-size: 0.85em;
    }
</style>

<div class="container-fluid">
    <!-- عنوان الصفحة -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-1">📄 تفاصيل عملية الاستيراد</h2>
                    <p class="text-muted">{{ $importLog->file_name }}</p>
                </div>
                <div>
                    @if($importLog->errors && count($importLog->errors) > 0)
                    <a href="{{ route('hr.employee-import.download-errors', $importLog->id) }}"
                       class="btn btn-outline-danger me-2">
                        <i class="fas fa-download"></i> تحميل الأخطاء
                    </a>
                    @endif
                    <a href="{{ route('hr.employee-import.history') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-right"></i> العودة للسجلات
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- معلومات أساسية -->
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-info-circle"></i> معلومات العملية</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <strong>رقم العملية:</strong><br>
                            <span class="text-muted">#{{ $importLog->id }}</span>
                        </div>
                        <div class="col-md-3">
                            <strong>الحالة:</strong><br>
                            <span class="badge
                                @if($importLog->status === 'completed') bg-success
                                @elseif($importLog->status === 'failed') bg-danger
                                @else bg-warning @endif">
                                @if($importLog->status === 'completed') مكتمل
                                @elseif($importLog->status === 'failed') فاشل
                                @else جاري المعالجة @endif
                            </span>
                        </div>
                        <div class="col-md-3">
                            <strong>اسم الملف:</strong><br>
                            <span class="text-muted">{{ $importLog->file_name }}</span>
                        </div>
                        <div class="col-md-3">
                            <strong>التاريخ:</strong><br>
                            <span class="text-muted">{{ $importLog->created_at->format('Y-m-d H:i') }}</span>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-3">
                            <strong>المستخدم:</strong><br>
                            <span class="text-muted">{{ $importLog->user->name ?? 'غير محدد' }}</span>
                        </div>
                        <div class="col-md-3">
                            <strong>الاستراتيجية:</strong><br>
                            <span class="text-muted">
                                @if($importLog->import_strategy === 'create-only') إضافة فقط
                                @elseif($importLog->import_strategy === 'update-existing') تحديث فقط
                                @elseif($importLog->import_strategy === 'create-or-update') إضافة وتحديث
                                @elseif($importLog->import_strategy === 'merge-smart') دمج ذكي
                                @else {{ $importLog->import_strategy }}
                                @endif
                            </span>
                        </div>
                        <div class="col-md-3">
                            <strong>Batch ID:</strong><br>
                            <code class="text-muted small">{{ $importLog->batch_id }}</code>
                        </div>
                        <div class="col-md-3">
                            <strong>المدة الزمنية:</strong><br>
                            <span class="text-muted">
                                @if($importLog->completed_at)
                                    {{ $importLog->completed_at->diffInSeconds($importLog->created_at) }} ثانية
                                @else
                                    جاري المعالجة...
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- الإحصائيات -->
    <div class="row mb-4">
        <div class="col-md-2">
            <div class="card stat-card" style="border-left-color: #007bff;">
                <div class="card-body text-center">
                    <h3 class="mb-0 text-primary">{{ $importLog->total_rows }}</h3>
                    <small class="text-muted">إجمالي الصفوف</small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card stat-card" style="border-left-color: #28a745;">
                <div class="card-body text-center">
                    <h3 class="mb-0 text-success">{{ $importLog->new_employees }}</h3>
                    <small class="text-muted">موظفين جدد</small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card stat-card" style="border-left-color: #ffc107;">
                <div class="card-body text-center">
                    <h3 class="mb-0 text-warning">{{ $importLog->updated_employees }}</h3>
                    <small class="text-muted">محدّثين</small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card stat-card" style="border-left-color: #6c757d;">
                <div class="card-body text-center">
                    <h3 class="mb-0 text-secondary">{{ $importLog->skipped_rows }}</h3>
                    <small class="text-muted">متخطى</small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card stat-card" style="border-left-color: #dc3545;">
                <div class="card-body text-center">
                    <h3 class="mb-0 text-danger">{{ $importLog->failed_rows }}</h3>
                    <small class="text-muted">فاشل</small>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card stat-card" style="border-left-color: #17a2b8;">
                <div class="card-body text-center">
                    <h3 class="mb-0 text-info">{{ $importLog->progress_percentage }}%</h3>
                    <small class="text-muted">التقدم</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- مصادر الاستيراد -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-database"></i> مصادر البيانات المستوردة
                        <span class="badge bg-light text-dark">{{ $importLog->sources->count() }}</span>
                    </h5>
                </div>
                <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                    @if($importLog->sources->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>رقم الصف</th>
                                    <th>الموظف</th>
                                    <th>الحالة</th>
                                    <th>النوع</th>
                                    <th>التاريخ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($importLog->sources as $source)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td><code>{{ $source->source_row_number }}</code></td>
                                    <td>
                                        @if($source->employee)
                                        <a href="{{ route('hr.employee-details.show', $source->employee_id) }}"
                                           class="text-decoration-none">
                                            <strong>{{ $source->employee->first_name }} {{ $source->employee->last_name }}</strong><br>
                                            <small class="text-muted">{{ $source->employee->employee_id }}</small>
                                        </a>
                                        @else
                                        <span class="text-muted">غير محدد</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge
                                            @if($source->import_status === 'success') bg-success
                                            @elseif($source->import_status === 'failed') bg-danger
                                            @else bg-warning @endif">
                                            {{ ucfirst($source->import_status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="source-badge
                                            @if($source->import_type === 'new') bg-success text-white
                                            @elseif($source->import_type === 'update') bg-warning text-dark
                                            @else bg-secondary text-white @endif">
                                            @if($source->import_type === 'new') جديد
                                            @elseif($source->import_type === 'update') تحديث
                                            @else {{ $source->import_type }}
                                            @endif
                                        </span>
                                    </td>
                                    <td>
                                        <small class="text-muted">{{ $source->created_at->format('H:i') }}</small>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-inbox fa-3x mb-3"></i>
                        <p>لا توجد بيانات مستوردة</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- الأخطاء -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-exclamation-triangle"></i> الأخطاء
                        @if($importLog->errors)
                        <span class="badge bg-light text-dark">{{ count($importLog->errors) }}</span>
                        @endif
                    </h5>
                </div>
                <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                    @if($importLog->errors && count($importLog->errors) > 0)
                    <div class="timeline">
                        @foreach($importLog->errors as $error)
                        <div class="timeline-item">
                            <div class="timeline-dot bg-danger"></div>
                            <div class="card border-danger mb-2">
                                <div class="card-body p-2">
                                    <div class="d-flex justify-content-between">
                                        <strong class="text-danger">صف #{{ $error['row'] ?? 'N/A' }}</strong>
                                        <small class="text-muted">
                                            {{ isset($error['timestamp']) ? \Carbon\Carbon::parse($error['timestamp'])->format('H:i:s') : '' }}
                                        </small>
                                    </div>
                                    <p class="mb-0 mt-1 small">{{ $error['error'] ?? 'خطأ غير محدد' }}</p>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-check-circle fa-3x mb-3 text-success"></i>
                        <p>لا توجد أخطاء!</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- الإجراءات -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0">الإجراءات المتاحة</h6>
                        </div>
                        <div>
                            @if($importLog->errors && count($importLog->errors) > 0)
                            <a href="{{ route('hr.employee-import.download-errors', $importLog->id) }}"
                               class="btn btn-outline-danger">
                                <i class="fas fa-download"></i> تحميل تقرير الأخطاء
                            </a>
                            @endif
                            <a href="{{ route('hr.employee-import.index') }}" class="btn btn-outline-primary">
                                <i class="fas fa-upload"></i> استيراد جديد
                            </a>
                            <form action="{{ route('hr.employee-import.destroy', $importLog->id) }}"
                                  method="POST" class="d-inline"
                                  onsubmit="return confirm('هل أنت متأكد من حذف هذا السجل؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger">
                                    <i class="fas fa-trash"></i> حذف السجل
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</x-app-layout>
