@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-3">
                <i class="bi bi-speedometer2"></i> مراقبة عمليات إعادة الحساب
            </h2>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">لوحة التحكم</a></li>
                    <li class="breadcrumb-item active">مراقبة إعادة الحساب</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- الإحصائيات --}}
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-white-50 mb-0">عمليات مكتملة</h6>
                            <h2 class="mb-0">{{ number_format($statistics['total_completed']) }}</h2>
                        </div>
                        <i class="bi bi-check-circle fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card text-white bg-danger">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-white-50 mb-0">عمليات فاشلة</h6>
                            <h2 class="mb-0">{{ number_format($statistics['total_failed']) }}</h2>
                        </div>
                        <i class="bi bi-x-circle fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title text-white-50 mb-0">متوسط الوقت</h6>
                            <h2 class="mb-0">
                                @if($statistics['avg_duration'])
                                    {{ round($statistics['avg_duration'] / 60, 1) }} دقيقة
                                @else
                                    --
                                @endif
                            </h2>
                        </div>
                        <i class="bi bi-clock-history fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- العملية النشطة --}}
    @if($activeLock)
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-warning shadow-sm">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">
                            <i class="bi bi-hourglass-split"></i> عملية قيد التنفيذ حالياً
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-2">
                                    <strong><i class="bi bi-info-circle"></i> الوصف:</strong>
                                    <br>{{ $activeLock->description }}
                                </p>
                                <p class="mb-2">
                                    <strong><i class="bi bi-calendar"></i> بدأت في:</strong>
                                    {{ $activeLock->started_at->format('Y-m-d H:i:s') }}
                                    <small class="text-muted">({{ $activeLock->started_at->diffForHumans() }})</small>
                                </p>
                                <p class="mb-0">
                                    <strong><i class="bi bi-people"></i> عدد الموظفين:</strong>
                                    {{ number_format($activeLock->total_employees) }} موظف
                                </p>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span><strong>التقدم:</strong></span>
                                        <span class="fw-bold" id="progress-text">
                                            {{ $activeLock->progress_percentage }}%
                                        </span>
                                    </div>
                                    <div class="progress" style="height: 30px;">
                                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-warning"
                                             id="progress-bar"
                                             role="progressbar"
                                             style="width: {{ $activeLock->progress_percentage }}%"
                                             aria-valuenow="{{ $activeLock->progress_percentage }}"
                                             aria-valuemin="0"
                                             aria-valuemax="100">
                                            <strong>{{ $activeLock->progress_percentage }}%</strong>
                                        </div>
                                    </div>
                                    <small class="text-muted">
                                        <i class="bi bi-lightning"></i>
                                        {{ $activeLock->completed_jobs }} / {{ $activeLock->total_jobs }} jobs منتهية
                                        @if($activeLock->failed_jobs > 0)
                                            <span class="text-danger">({{ $activeLock->failed_jobs }} فاشلة)</span>
                                        @endif
                                    </small>
                                </div>

                                @if($activeLock->estimated_time_remaining)
                                    <div class="alert alert-info mb-0">
                                        <i class="bi bi-clock"></i>
                                        <strong>الوقت المتبقي التقريبي:</strong>
                                        <span id="estimated-time">{{ $activeLock->estimated_time_remaining }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Auto-refresh Script --}}
        <script>
            // تحديث كل 5 ثواني
            const refreshInterval = setInterval(async () => {
                try {
                    const response = await fetch('{{ route('hr.administrative-orders.check-recalculation') }}');
                    const data = await response.json();

                    if (!data.has_active_recalculation) {
                        clearInterval(refreshInterval);
                        location.reload(); // إعادة تحميل الصفحة عند الانتهاء
                    } else {
                        // تحديث UI
                        const progressBar = document.getElementById('progress-bar');
                        const progressText = document.getElementById('progress-text');
                        const estimatedTime = document.getElementById('estimated-time');

                        if (progressBar && data.lock) {
                            const percentage = data.lock.progress_percentage;
                            progressBar.style.width = percentage + '%';
                            progressBar.setAttribute('aria-valuenow', percentage);
                            progressBar.innerHTML = '<strong>' + percentage + '%</strong>';

                            if (progressText) {
                                progressText.textContent = percentage + '%';
                            }

                            if (estimatedTime && data.lock.estimated_time_remaining) {
                                estimatedTime.textContent = data.lock.estimated_time_remaining;
                            }
                        }
                    }
                } catch (error) {
                    console.error('خطأ في تحديث البيانات:', error);
                }
            }, 5000);

            // تنظيف عند مغادرة الصفحة
            window.addEventListener('beforeunload', () => {
                clearInterval(refreshInterval);
            });
        </script>
    @else
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-success">
                    <i class="bi bi-check-circle"></i>
                    <strong>لا توجد عمليات قيد التنفيذ حالياً</strong>
                </div>
            </div>
        </div>
    @endif

    {{-- آخر العمليات --}}
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="bi bi-clock-history"></i> آخر 10 عمليات
                    </h5>
                </div>
                <div class="card-body p-0">
                    @if($recentLocks->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>الوصف</th>
                                        <th>الحالة</th>
                                        <th>عدد الموظفين</th>
                                        <th>Jobs</th>
                                        <th>المدة</th>
                                        <th>تاريخ الانتهاء</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($recentLocks as $lock)
                                        <tr>
                                            <td>{{ $lock->id }}</td>
                                            <td>
                                                <small>{{ $lock->description }}</small>
                                            </td>
                                            <td>
                                                @if($lock->status === 'completed')
                                                    <span class="badge bg-success">
                                                        <i class="bi bi-check-circle"></i> مكتمل
                                                    </span>
                                                @elseif($lock->status === 'failed')
                                                    <span class="badge bg-danger">
                                                        <i class="bi bi-x-circle"></i> فاشل
                                                    </span>
                                                @endif
                                            </td>
                                            <td>
                                                <i class="bi bi-people"></i>
                                                {{ number_format($lock->total_employees) }}
                                            </td>
                                            <td>
                                                {{ $lock->completed_jobs }}/{{ $lock->total_jobs }}
                                                @if($lock->failed_jobs > 0)
                                                    <small class="text-danger">({{ $lock->failed_jobs }} فاشل)</small>
                                                @endif
                                            </td>
                                            <td>
                                                @if($lock->completed_at && $lock->started_at)
                                                    @php
                                                        $duration = $lock->started_at->diffInSeconds($lock->completed_at);
                                                        $minutes = floor($duration / 60);
                                                        $seconds = $duration % 60;
                                                    @endphp
                                                    <i class="bi bi-stopwatch"></i>
                                                    @if($minutes > 0)
                                                        {{ $minutes }}د {{ $seconds }}ث
                                                    @else
                                                        {{ $seconds }}ث
                                                    @endif
                                                @else
                                                    --
                                                @endif
                                            </td>
                                            <td>
                                                <small>
                                                    {{ $lock->completed_at ? $lock->completed_at->format('Y-m-d H:i') : '--' }}
                                                    <br>
                                                    <span class="text-muted">
                                                        {{ $lock->completed_at ? $lock->completed_at->diffForHumans() : '' }}
                                                    </span>
                                                </small>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="p-4 text-center text-muted">
                            <i class="bi bi-inbox fs-1"></i>
                            <p class="mb-0">لا توجد عمليات سابقة</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
