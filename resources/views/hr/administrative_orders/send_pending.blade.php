<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('الاوامر الادارية') }}
        </h2>
    </x-slot>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card border-warning">
                    <div class="card-header bg-warning text-dark">
                        <h4 class="mb-0"><i class="fas fa-paper-plane"></i> إرسال الأمر إلى الصادرة</h4>
                    </div>

                    <div class="card-body">
                        {{-- معلومات الأمر --}}
                        <div class="alert alert-info">
                            <h5><i class="fas fa-info-circle"></i> معلومات الأمر:</h5>
                            <ul class="mb-0">
                                <li><strong>النوع:</strong>
                                    {{ $order->order_type === 'allowance' ? 'علاوات' : 'ترفيعات' }}
                                </li>
                                <li><strong>تاريخ الإنشاء:</strong> {{ $order->created_date->format('Y-m-d') }}</li>
                                <li><strong>عدد الموظفين:</strong> {{ $order->employee_count }}</li>
                                <li><strong>الحالة الحالية:</strong>
                                    <span class="badge badge-secondary">مسودة</span>
                                </li>
                            </ul>
                        </div>

                        <hr>

                        <div class="alert alert-warning">
                            <h6><i class="fas fa-exclamation-triangle"></i> ما هي الخطوة التالية؟</h6>
                            <p class="mb-2">عند إرسال الأمر إلى الصادرة:</p>
                            <ul class="mb-0">
                                <li>سيتغير حالة الأمر من <strong>مسودة</strong> إلى <strong>معلق</strong></li>
                                <li>سيتم طباعة القائمة وإرسالها إلى قسم الصادرة</li>
                                <li>قسم الصادرة سيعطيك رقم وتاريخ الأمر الرسمي</li>
                                <li>بعد الحصول على الرقم، قم بإدخاله في النظام لإصدار الأمر</li>
                            </ul>
                        </div>

                        <hr>

                        <form action="{{ route('hr.administrative-orders.send-pending', $order->id) }}" method="POST"
                            id="send-form">
                            @csrf

                            {{-- checkbox التأكيد --}}
                            <div class="form-group">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="confirm_send" required>
                                    <label class="custom-control-label" for="confirm_send">
                                        <strong>أؤكد أنني راجعت القائمة وجاهز لإرسالها إلى الصادرة</strong>
                                    </label>
                                </div>
                            </div>

                            {{-- الأزرار --}}
                            <div class="row mt-4">
                                <div class="col-md-6">
                                    <button type="submit" class="btn btn-warning btn-lg btn-block" id="send-btn"
                                        disabled>
                                        <i class="fas fa-paper-plane"></i> إرسال إلى الصادرة
                                    </button>
                                </div>
                                <div class="col-md-6">
                                    <a href="{{ route('hr.administrative-orders.show', $order->id) }}"
                                        class="btn btn-secondary btn-lg btn-block">
                                        <i class="fas fa-times"></i> إلغاء
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div class="card-footer bg-light">
                        <div class="row">
                            <div class="col-md-12">
                                <small class="text-muted">
                                    <i class="fas fa-lightbulb"></i>
                                    <strong>نصيحة:</strong> يمكنك طباعة القائمة من
                                    <a href="{{ route('hr.administrative-orders.print', $order->id) }}"
                                        target="_blank">هنا</a>
                                    قبل الإرسال للصادرة
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- قائمة الموظفين المختصرة --}}
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-users"></i> الموظفين في الأمر ({{ $order->employee_count }})
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group" style="max-height: 300px; overflow-y: auto;">
                            @foreach ($order->details as $detail)
                                <div class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1">{{ $detail->employee->full_name }}</h6>
                                        <small>{{ $detail->employee->job_number }}</small>
                                    </div>
                                    <p class="mb-1">
                                        @if ($order->order_type === 'allowance')
                                            مرحلة {{ $detail->from_career_stage }} ← {{ $detail->to_career_stage }}
                                        @else
                                            درجة {{ $detail->from_job_grade }} ← {{ $detail->to_job_grade }}
                                        @endif
                                    </p>
                                    <small class="text-success">
                                        <i class="fas fa-money-bill-wave"></i>
                                        زيادة: {{ number_format($detail->salary_difference, 0) }} دينار
                                    </small>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .list-group-item {
            transition: background-color 0.2s;
        }

        .list-group-item:hover {
            background-color: #f8f9fa;
        }

        #send-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
    </style>

    <script>
        $(document).ready(function() {
            // تفعيل زر الإرسال عند التأكيد
            $('#confirm_send').change(function() {
                $('#send-btn').prop('disabled', !this.checked);
            });

            // تأكيد قبل الإرسال
            $('#send-form').submit(function(e) {
                if (!$('#confirm_send').is(':checked')) {
                    e.preventDefault();
                    alert('يجب تأكيد الإرسال أولاً');
                    return false;
                }

                const confirmed = confirm(
                    'هل أنت متأكد من إرسال الأمر إلى الصادرة؟\n\n' +
                    'سيتغير حالة الأمر إلى "معلق" ولن يمكن التعديل عليه.'
                );

                if (!confirmed) {
                    e.preventDefault();
                    return false;
                }

                // تعطيل الزر لمنع النقر المزدوج
                $('#send-btn').prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin"></i> جارِ الإرسال...'
                );
            });
        });
    </script>
</x-app-layout>
