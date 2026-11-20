<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('الاوامر الادارية') }}
        </h2>
    </x-slot>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">

                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h4 class="mb-0"><i class="fas fa-stamp"></i> إصدار الأمر الإداري</h4>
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
                                    <span class="badge badge-warning">معلق (في الصادرة)</span>
                                </li>
                            </ul>
                        </div>

                        <hr>

                        <div class="alert alert-warning">
                            <h6><i class="fas fa-exclamation-triangle"></i> تنبيه مهم:</h6>
                            <p class="mb-0">
                                الرجاء إدخال رقم وتاريخ الأمر كما وردا من الصادرة بدقة.
                                هذه المعلومات ستكون ثابتة ولا يمكن تغييرها بعد الإصدار.
                            </p>
                        </div>

                        <form action="{{ route('hr.administrative-orders.issue', $order->id) }}" method="POST">
                            @csrf

                            {{-- رقم الأمر الإداري --}}
                            <div class="form-group">
                                <label for="administrative_order_number" class="required">رقم الأمر الإداري</label>

                                <input type="text"
                                    class="form-control @error('administrative_order_number') is-invalid @enderror"
                                    id="administrative_order_number" name="administrative_order_number"
                                    value="{{ old('administrative_order_number') }}" placeholder="مثال: أ.إ/1234/2025"
                                    required autofocus>

                                @error('administrative_order_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror

                                <small class="form-text text-muted">
                                    أدخل رقم الأمر كما هو موضح في الكتاب الصادر.
                                </small>
                            </div>

                            {{-- تاريخ الأمر الإداري --}}
                            <div class="form-group">
                                <label for="administrative_order_date" class="required">تاريخ الأمر الإداري</label>

                                <input type="date"
                                    class="form-control @error('administrative_order_date') is-invalid @enderror"
                                    id="administrative_order_date" name="administrative_order_date"
                                    value="{{ old('administrative_order_date', date('Y-m-d')) }}" required>

                                @error('administrative_order_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror

                                <small class="form-text text-muted">
                                    تاريخ الأمر كما هو مكتوب في الكتاب الصادر.
                                </small>
                            </div>

                            <hr>

                            <div class="row">
                                <div class="col-md-6">
                                    <button type="submit" class="btn btn-info btn-lg btn-block">
                                        <i class="fas fa-check-circle"></i> إصدار الأمر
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
                            <div class="col-md-6">
                                <small class="text-muted">
                                    <i class="fas fa-user"></i>
                                    منشئ الأمر: {{ $order->creator->name ?? '-' }}
                                </small>
                            </div>

                            <div class="col-md-6 text-right">
                                <small class="text-muted">
                                    <i class="fas fa-calendar"></i>
                                    تاريخ الإنشاء: {{ $order->created_date->format('Y-m-d') }}
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- قائمة الموظفين --}}
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-users"></i>
                            الموظفين في الأمر ({{ $order->employee_count }})
                        </h5>
                    </div>

                    <div class="card-body">
                        @if($order->employee_count > 100)
                            <div class="alert alert-warning alert-sm mb-2">
                                <i class="fas fa-info-circle"></i>
                                <small>يتم عرض أول 100 موظف فقط. للاطلاع على القائمة الكاملة، راجع صفحة التفاصيل.</small>
                            </div>
                        @endif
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
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <style>
        .required::after {
            content: " *";
            color: red;
        }

        .list-group-item {
            transition: background-color 0.2s;
        }

        .list-group-item:hover {
            background-color: #f8f9fa;
        }

        html.dark-mode .list-group-item:hover {
            background-color: var(--bg-tertiary);
        }
    </style>

    <script>
        $(document).ready(function() {

            $('form').submit(function(e) {

                const number = $('#administrative_order_number').val().trim();

                if (number === '') {
                    e.preventDefault();
                    alert('الرجاء إدخال رقم الأمر');
                    $('#administrative_order_number').focus();
                    return false;
                }

                return confirm('هل أنت متأكد من رقم وتاريخ الأمر؟ لن يمكن التعديل بعد الإصدار.');
            });

        });
    </script>
</x-app-layout>
