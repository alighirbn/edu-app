<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('مراقبة إعادة الحساب') }}
        </h2>

    </x-slot>

    <div class="container-fluid" dir="rtl">
        {{-- Header --}}
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-1">
                            <i class="fas fa-chart-line text-primary"></i>
                            مراقبة إعادة حساب الموظفين
                        </h2>
                        <p class="text-muted">
                            <i class="fas fa-clock"></i>
                            آخر تحديث: <span id="last-update">{{ now()->format('Y-m-d H:i:s') }}</span>
                        </p>
                    </div>
                    <div>
                        <button class="btn btn-primary" id="refresh-btn">
                            <i class="fas fa-sync-alt"></i>
                            تحديث
                        </button>
                        <a href="{{ route('hr.monitor.manual-recalculation') }}" class="btn btn-success">
                            <i class="fas fa-calculator"></i>
                            إعادة حساب يدوية
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- إحصائيات سريعة --}}
        <div class="row mb-4">
            {{-- Jobs المعلقة --}}
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card border-left-warning shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                    Jobs المعلقة
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800" id="pending-jobs">
                                    {{ $stats['pending'] }}
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-hourglass-half fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Jobs قيد المعالجة --}}
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card border-left-info shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                    قيد المعالجة
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800" id="processing-jobs">
                                    {{ $stats['processing'] }}
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-cog fa-spin fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Jobs الفاشلة --}}
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card border-left-danger shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                    Jobs فاشلة
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800" id="failed-jobs">
                                    {{ $stats['failed'] }}
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- موظفين مُحدَّثين --}}
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="card border-left-success shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                    تم التحديث مؤخراً
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800" id="completed-recently">
                                    {{ $stats['completed_recently'] }}
                                </div>
                                <div class="text-xs text-muted">
                                    من أصل {{ number_format($stats['total_employees']) }} موظف
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- الصفوف الرئيسية --}}
        <div class="row">
            {{-- Jobs المعلقة --}}
            <div class="col-xl-6 mb-4">
                <div class="card shadow">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-list"></i>
                            آخر Jobs المضافة
                        </h6>
                        @if ($stats['pending'] > 0)
                            <form method="POST" action="{{ route('hr.monitor.cancel-pending') }}"
                                onsubmit="return confirm('هل أنت متأكد من إلغاء جميع Jobs المعلقة؟')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-danger">
                                    <i class="fas fa-times"></i>
                                    إلغاء الكل
                                </button>
                            </form>
                        @endif
                    </div>
                    <div class="card-body">
                        @if (count($recentJobs) > 0)
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>الاسم</th>
                                            <th>Queue</th>
                                            <th>المحاولات</th>
                                            <th>التاريخ</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($recentJobs as $job)
                                            <tr>
                                                <td>{{ $job['id'] }}</td>
                                                <td>
                                                    <small>{{ $job['job_name'] }}</small>
                                                </td>
                                                <td>
                                                    <span class="badge badge-info">{{ $job['queue'] }}</span>
                                                </td>
                                                <td>{{ $job['attempts'] }}</td>
                                                <td>
                                                    <small>{{ $job['created_at'] }}</small>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-inbox fa-3x mb-3"></i>
                                <p>لا توجد Jobs معلقة</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Jobs الفاشلة --}}
            <div class="col-xl-6 mb-4">
                <div class="card shadow">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 font-weight-bold text-danger">
                            <i class="fas fa-exclamation-circle"></i>
                            Jobs الفاشلة
                        </h6>
                        @if ($stats['failed'] > 0)
                            <div>
                                <form method="POST" action="{{ route('hr.monitor.retry-all-failed') }}"
                                    class="d-inline" onsubmit="return confirm('إعادة محاولة جميع Jobs الفاشلة؟')">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-warning">
                                        <i class="fas fa-redo"></i>
                                        إعادة محاولة الكل
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('hr.monitor.delete-all-failed') }}"
                                    class="d-inline" onsubmit="return confirm('حذف جميع Jobs الفاشلة؟')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="fas fa-trash"></i>
                                        حذف الكل
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                    <div class="card-body">
                        @if (count($failedJobs) > 0)
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Queue</th>
                                            <th>الخطأ</th>
                                            <th>التاريخ</th>
                                            <th>إجراءات</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($failedJobs as $job)
                                            <tr>
                                                <td>{{ $job['id'] }}</td>
                                                <td>
                                                    <span class="badge badge-secondary">{{ $job['queue'] }}</span>
                                                </td>
                                                <td>
                                                    <small class="text-danger">
                                                        {{ Str::limit($job['exception'], 50) }}
                                                    </small>
                                                </td>
                                                <td>
                                                    <small>{{ $job['failed_at'] }}</small>
                                                </td>
                                                <td>
                                                    <form method="POST"
                                                        action="{{ route('hr.monitor.retry-failed', $job['id']) }}"
                                                        class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-xs btn-warning"
                                                            title="إعادة محاولة">
                                                            <i class="fas fa-redo"></i>
                                                        </button>
                                                    </form>
                                                    <form method="POST"
                                                        action="{{ route('hr.monitor.delete-failed', $job['id']) }}"
                                                        class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-xs btn-danger"
                                                            title="حذف">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-4 text-muted">
                                <i class="fas fa-check-circle fa-3x mb-3 text-success"></i>
                                <p>لا توجد Jobs فاشلة</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- إحصائيات الموظفين --}}
        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-users"></i>
                            إحصائيات الموظفين
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 text-center mb-3">
                                <div class="border rounded p-3">
                                    <h4 class="text-primary">{{ number_format($employeeStats['total']) }}</h4>
                                    <p class="text-muted mb-0">إجمالي الموظفين</p>
                                </div>
                            </div>
                            <div class="col-md-3 text-center mb-3">
                                <div class="border rounded p-3">
                                    <h4 class="text-info">{{ number_format($employeeStats['with_allowance_date']) }}
                                    </h4>
                                    <p class="text-muted mb-0">لديهم تاريخ علاوة</p>
                                </div>
                            </div>
                            <div class="col-md-3 text-center mb-3">
                                <div class="border rounded p-3">
                                    <h4 class="text-success">
                                        {{ number_format($employeeStats['with_promotion_date']) }}
                                    </h4>
                                    <p class="text-muted mb-0">لديهم تاريخ ترفيع</p>
                                </div>
                            </div>
                            <div class="col-md-3 text-center mb-3">
                                <div class="border rounded p-3">
                                    <h4 class="text-warning">{{ $employeeStats['percentage_calculated'] }}%</h4>
                                    <p class="text-muted mb-0">نسبة المحسوبة مؤخراً</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .border-left-warning {
            border-left: 0.25rem solid #f6c23e !important;
        }

        .border-left-info {
            border-left: 0.25rem solid #36b9cc !important;
        }

        .border-left-danger {
            border-left: 0.25rem solid #e74a3b !important;
        }

        .border-left-success {
            border-left: 0.25rem solid #1cc88a !important;
        }
    </style>

    <script>
        $(document).ready(function() {
            // التحديث التلقائي كل 10 ثواني
            setInterval(function() {
                refreshStats();
            }, 10000);

            // زر التحديث اليدوي
            $('#refresh-btn').click(function() {
                refreshStats();
            });

            function refreshStats() {
                $.ajax({
                    url: '{{ route('hr.monitor.live-stats') }}',
                    method: 'GET',
                    success: function(response) {
                        if (response.success) {
                            $('#pending-jobs').text(response.stats.pending);
                            $('#processing-jobs').text(response.stats.processing);
                            $('#failed-jobs').text(response.stats.failed);
                            $('#completed-recently').text(response.stats.completed_recently);
                            $('#last-update').text(response.timestamp);
                        }
                    }
                });
            }
        });
    </script>

</x-app-layout>
