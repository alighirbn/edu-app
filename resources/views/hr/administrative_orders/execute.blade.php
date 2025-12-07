<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('الاوامر الادارية') }}
        </h2>
    </x-slot>

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-10">

                <div class="card border-success">
                    <div class="card-header bg-success text-white">
                        <h4 class="mb-0"><i class="fas fa-check-circle"></i> تنفيذ الأمر الإداري</h4>
                    </div>

                    <div class="card-body">

                        {{-- معلومات الأمر --}}
                        <div class="alert alert-info">
                            <h5><i class="fas fa-file-alt"></i> معلومات الأمر:</h5>

                            <div class="row">
                                <div class="col-md-6">
                                    <ul class="mb-0">

                                        {{-- رقم الأمر الإداري --}}
                                        <li><strong>رقم الأمر:</strong>
                                            {{ $order->administrative_order_number }}
                                        </li>

                                        {{-- تاريخ الأمر الإداري --}}
                                        <li><strong>تاريخ الأمر:</strong>
                                            {{ optional($order->administrative_order_date)->format('Y-m-d') }}
                                        </li>

                                        {{-- نوع الأمر --}}
                                        <li><strong>النوع:</strong>
                                            {{ $order->order_type === 'allowance' ? 'علاوات' : 'ترفيعات' }}
                                        </li>

                                    </ul>
                                </div>

                                <div class="col-md-6">
                                    <ul class="mb-0">
                                        <li><strong>عدد الموظفين:</strong> {{ $order->employee_count }}</li>
                                        <li><strong>تاريخ الإنشاء:</strong>
                                            {{ optional($order->created_date)->format('Y-m-d') }}
                                        </li>
                                        <li><strong>الحالة:</strong>
                                            <span class="badge badge-info">صادر</span>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <hr>

                        {{-- التحذير --}}
                        <div class="alert alert-warning">
                            <h6><i class="fas fa-exclamation-triangle"></i> تحذير مهم:</h6>

                            <p class="mb-2">عند تنفيذ الأمر، سيتم:</p>
                            <ul class="mb-0">
                                <li>تطبيق {{ $order->order_type === 'allowance' ? 'العلاوات' : 'الترفيعات' }} على جميع
                                    الموظفين ({{ $order->employee_count }} موظف)</li>
                                <li>تحديث بياناتهم الوظيفية ورواتبهم</li>
                                <li>تسجيل كتب الشكر كمستخدمة</li>
                                <li>إعادة حساب تواريخ الاستحقاق القادمة</li>
                            </ul>

                            <p class="mt-2 mb-0 text-danger">
                                <strong>لا يمكن التراجع عن التنفيذ بعد الموافقة!</strong>
                            </p>
                        </div>

                        {{-- فورم التنفيذ --}}
                        <form action="{{ route('hr.administrative-orders.execute', $order->id) }}" method="POST"
                            id="execution-form">

                            @csrf

                            {{-- تاريخ التنفيذ --}}
                            <div class="form-group">
                                <label for="execution_date" class="required">تاريخ التنفيذ الفعلي</label>

                                <input type="date" class="form-control @error('execution_date') is-invalid @enderror"
                                    id="execution_date" name="execution_date"
                                    value="{{ old('execution_date', date('Y-m-d')) }}" required>

                                @error('execution_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror

                                <small class="form-text text-muted">
                                    التاريخ الذي سيتم فيه تطبيق التغييرات (عادةً اليوم أو تاريخ الأمر)
                                </small>
                            </div>

                            <hr>

                            {{-- موافقة المستخدم --}}
                            <div class="form-group">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="confirm_execution" required>

                                    <label class="custom-control-label" for="confirm_execution">
                                        <strong class="text-danger">أؤكد أنني راجعت القائمة وأريد تنفيذ الأمر لجميع
                                            الموظفين</strong>
                                    </label>
                                </div>
                            </div>

                            {{-- الأزرار --}}
                            <div class="row mt-4">
                                <div class="col-md-6">
                                    <button type="submit" class="btn btn-success btn-lg btn-block" id="execute-btn"
                                        disabled>
                                        <i class="fas fa-play-circle"></i> تنفيذ الأمر الآن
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
                        <small class="text-muted">
                            <i class="fas fa-info-circle"></i>
                            بعد التنفيذ، يمكنك مراجعة تفاصيل التنفيذ في صفحة تفاصيل الأمر.
                        </small>
                    </div>

                </div>

                {{-- قائمة الموظفين --}}
                <div class="card mt-4">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-users"></i>
                            قائمة الموظفين الذين سيتم تنفيذ الأمر عليهم ({{ $order->employee_count }})
                        </h5>
                    </div>

                    <div class="card-body p-0">
                        @if($order->employee_count > 100)
                            <div class="alert alert-warning alert-sm m-3 mb-0">
                                <i class="fas fa-info-circle"></i>
                                <small>يتم عرض أول 100 موظف فقط. عند التنفيذ، سيتم تطبيق الأمر على جميع الـ {{ $order->employee_count }} موظف.</small>
                            </div>
                        @endif
                        <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                            <table class="table table-sm table-striped mb-0">
                                <thead class="thead-dark" style="position: sticky; top: 0;">
                                    <tr>
                                        <th>ت</th>
                                        <th>الاسم</th>
                                        <th>رقم الموظف</th>

                                        @if ($order->order_type === 'allowance')
                                            <th>من مرحلة</th>
                                            <th>إلى مرحلة</th>
                                        @else
                                            <th>من درجة</th>
                                            <th>إلى درجة</th>
                                        @endif

                                        <th>الراتب القديم</th>
                                        <th>الراتب الجديد</th>
                                        <th>الزيادة</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach ($order->details as $index => $detail)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>{{ $detail->employee->full_name }}</td>
                                            <td>{{ $detail->employee->job_number }}</td>

                                            @if ($order->order_type === 'allowance')
                                                <td>{{ $detail->from_career_stage }}</td>
                                                <td class="text-success font-weight-bold">
                                                    {{ $detail->to_career_stage }}
                                                </td>
                                            @else
                                                <td>{{ $detail->from_job_grade }}</td>
                                                <td class="text-success font-weight-bold">
                                                    {{ $detail->to_job_grade }}
                                                </td>
                                            @endif

                                            <td>{{ number_format($detail->old_salary, 0) }}</td>
                                            <td><strong>{{ number_format($detail->new_salary, 0) }}</strong></td>
                                            <td class="text-success font-weight-bold">
                                                +{{ number_format($detail->salary_difference, 0) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>

                                <tfoot class="bg-light">
                                    <tr>
                                        <th colspan="5" class="text-right">المجموع:</th>
                                        <th>{{ number_format($order->details->sum('old_salary'), 0) }}</th>
                                        <th>{{ number_format($order->details->sum('new_salary'), 0) }}</th>
                                        <th class="text-success font-weight-bold">
                                            +{{ number_format($order->details->sum('salary_difference'), 0) }}
                                        </th>
                                    </tr>
                                </tfoot>

                            </table>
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

        #execute-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
    </style>

    <script>
        $(document).ready(function() {

            // تفعيل زر التنفيذ عند التأكيد
            $('#confirm_execution').change(function() {
                $('#execute-btn').prop('disabled', !this.checked);
            });

            // تأكيد التنفيذ
            $('#execution-form').submit(function(e) {

                if (!$('#confirm_execution').is(':checked')) {
                    e.preventDefault();
                    alert('يجب تأكيد التنفيذ أولاً');
                    return false;
                }

                const confirmed = confirm(
                    '⚠️ تحذير نهائي!\n\n' +
                    'هل أنت متأكد من تنفيذ الأمر؟\n' +
                    'سيتم تطبيق التغييرات على {{ $order->employee_count }} موظف.\n' +
                    'لا يمكن التراجع.\n\n' +
                    'اضغط موافق للاستمرار.'
                );

                if (!confirmed) {
                    e.preventDefault();
                    return false;
                }

                // تعطيل الزر لمنع النقر المزدوج
                $('#execute-btn').prop('disabled', true).html(
                    '<i class="fas fa-spinner fa-spin"></i> جارِ التنفيذ...'
                );

            });

        });
    </script>

</x-app-layout>
