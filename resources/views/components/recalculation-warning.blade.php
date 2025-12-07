@if(session('warning') && session('lock_info'))
    <div class="alert alert-warning alert-dismissible fade show" role="alert" id="recalculation-warning">
        <div class="d-flex align-items-start">
            <div class="flex-shrink-0">
                <i class="bi bi-exclamation-triangle-fill fs-4"></i>
            </div>
            <div class="flex-grow-1 ms-3">
                <h5 class="alert-heading mb-2">
                    <i class="bi bi-clock-history"></i> عملية إعادة حساب قيد التنفيذ
                </h5>
                <p class="mb-2">
                    <strong>{{ session('warning') }}</strong>
                </p>

                @php
                    $lockInfo = session('lock_info');
                @endphp

                <div class="mt-3">
                    <p class="mb-1">
                        <i class="bi bi-info-circle"></i>
                        <strong>العملية:</strong> {{ $lockInfo['description'] ?? 'جاري إعادة حساب بيانات الموظفين' }}
                    </p>

                    @if(isset($lockInfo['progress']))
                        <div class="mb-2">
                            <div class="d-flex justify-content-between mb-1">
                                <span><i class="bi bi-bar-chart-fill"></i> التقدم:</span>
                                <span class="fw-bold" id="progress-percentage">{{ $lockInfo['progress'] }}%</span>
                            </div>
                            <div class="progress" style="height: 25px;">
                                <div class="progress-bar progress-bar-striped progress-bar-animated bg-warning"
                                     role="progressbar"
                                     id="progress-bar"
                                     style="width: {{ $lockInfo['progress'] }}%"
                                     aria-valuenow="{{ $lockInfo['progress'] }}"
                                     aria-valuemin="0"
                                     aria-valuemax="100">
                                    {{ $lockInfo['progress'] }}%
                                </div>
                            </div>
                        </div>
                    @endif

                    @if(isset($lockInfo['estimated_time']))
                        <p class="mb-1">
                            <i class="bi bi-hourglass-split"></i>
                            <strong>الوقت المتبقي التقريبي:</strong>
                            <span id="estimated-time">{{ $lockInfo['estimated_time'] }}</span>
                        </p>
                    @endif

                    <hr class="my-2">

                    <p class="mb-0 small">
                        <i class="bi bi-lightbulb"></i>
                        <strong>ملاحظة:</strong>
                        يُرجى الانتظار حتى انتهاء إعادة الحساب للحصول على بيانات دقيقة ومحدثة.
                        سيتم تحديث الصفحة تلقائياً عند الانتهاء.
                    </p>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    </div>

    {{-- Auto-refresh للتحقق من حالة إعادة الحساب --}}
    <script>
        // التحقق كل 10 ثواني
        const checkInterval = setInterval(async () => {
            try {
                const response = await fetch('{{ route('hr.administrative-orders.check-recalculation') }}');
                const data = await response.json();

                if (!data.has_active_recalculation) {
                    // انتهت العملية - تحديث الصفحة
                    clearInterval(checkInterval);
                    location.reload();
                } else {
                    // تحديث Progress
                    const progressBar = document.getElementById('progress-bar');
                    const progressText = document.getElementById('progress-percentage');
                    const estimatedTime = document.getElementById('estimated-time');

                    if (progressBar && data.lock) {
                        const percentage = data.lock.progress_percentage;
                        progressBar.style.width = percentage + '%';
                        progressBar.setAttribute('aria-valuenow', percentage);
                        progressBar.textContent = percentage + '%';

                        if (progressText) {
                            progressText.textContent = percentage + '%';
                        }

                        if (estimatedTime && data.lock.estimated_time_remaining) {
                            estimatedTime.textContent = data.lock.estimated_time_remaining;
                        }
                    }
                }
            } catch (error) {
                console.error('خطأ في فحص حالة إعادة الحساب:', error);
            }
        }, 10000); // كل 10 ثواني

        // تنظيف عند مغادرة الصفحة
        window.addEventListener('beforeunload', () => {
            clearInterval(checkInterval);
        });
    </script>
@endif
