<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('الاوامر الادارية') }}
        </h2>
    </x-slot>
    <div class="container-fluid">
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <h2>{{ $order->title }}</h2>
                    <a href="{{ route('hr.administrative-orders.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-right"></i> العودة للقائمة
                    </a>
                </div>
            </div>
        </div>

        {{-- معلومات الأمر --}}
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">معلومات الأمر</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-borderless">
                            <tr>
                                <th width="40%">النوع:</th>
                                <td>
                                    <span
                                        class="badge badge-{{ $order->order_type === 'allowance' ? 'info' : 'success' }}">
                                        {{ $order->order_type === 'allowance' ? 'علاوات' : 'ترفيعات' }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>الحالة:</th>
                                <td>
                                    @if ($order->isDraft())
                                        <span class="badge badge-secondary">مسودة</span>
                                    @elseif($order->isPending())
                                        <span class="badge badge-warning">معلق (في الصادرة)</span>
                                    @elseif($order->isIssued())
                                        <span class="badge badge-info">صادر</span>
                                    @else
                                        <span class="badge badge-success">منفذ</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>تاريخ الإنشاء:</th>
                                <td>{{ $order->created_date->format('Y-m-d') }}</td>
                            </tr>
                            @if ($order->order_number)
                                <tr>
                                    <th>رقم الأمر:</th>
                                    <td><strong>{{ $order->order_number }}</strong></td>
                                </tr>
                            @endif
                            @if ($order->order_date)
                                <tr>
                                    <th>تاريخ الأمر:</th>
                                    <td>{{ $order->order_date->format('Y-m-d') }}</td>
                                </tr>
                            @endif
                            @if ($order->execution_date)
                                <tr>
                                    <th>تاريخ التنفيذ:</th>
                                    <td>{{ $order->execution_date->format('Y-m-d') }}</td>
                                </tr>
                            @endif
                            <tr>
                                <th>عدد الموظفين:</th>
                                <td><strong>{{ $order->employee_count }}</strong> موظف</td>
                            </tr>
                            @if ($order->isExecuted())
                                <tr>
                                    <th>المنفذ:</th>
                                    <td>{{ $order->executed_count }} موظف</td>
                                </tr>
                            @endif
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">الإجراءات المتاحة</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            {{-- طباعة القائمة --}}
                            <a href="{{ route('hr.administrative-orders.print', $order->id) }}" target="_blank"
                                class="btn btn-primary btn-lg">
                                <i class="fas fa-print"></i> طباعة القائمة
                            </a>

                            {{-- إرسال للصادرة --}}
                            @if ($order->isDraft())
                                <a href="{{ route('hr.administrative-orders.send-pending-form', $order->id) }}"
                                    class="btn btn-warning btn-lg">
                                    <i class="fas fa-paper-plane"></i> إرسال للصادرة
                                </a>
                            @endif

                            {{-- إصدار الأمر --}}
                            @if ($order->isPending())
                                <a href="{{ route('hr.administrative-orders.issue-form', $order->id) }}"
                                    class="btn btn-info btn-lg">
                                    <i class="fas fa-stamp"></i> إصدار الأمر (إضافة رقم وتاريخ)
                                </a>
                            @endif

                            {{-- تنفيذ الأمر --}}
                            @if ($order->isIssued())
                                <a href="{{ route('hr.administrative-orders.execute-form', $order->id) }}"
                                    class="btn btn-success btn-lg">
                                    <i class="fas fa-check-circle"></i> تنفيذ الأمر
                                </a>
                            @endif

                            {{-- حذف (المسودات فقط) --}}
                            @if ($order->isDraft())
                                <form action="{{ route('hr.administrative-orders.destroy', $order->id) }}"
                                    method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا الأمر؟')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-lg w-100">
                                        <i class="fas fa-trash"></i> حذف الأمر
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- قائمة الموظفين --}}
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0">قائمة الموظفين المستحقين</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="thead-dark">
                                    <tr>
                                        <th>ت</th>
                                        <th>الاسم الكامل</th>
                                        <th>رقم الموظف</th>
                                        <th>الدائرة</th>
                                        <th>الحالة الحالية</th>
                                        <th>الحالة الجديدة</th>
                                        <th>الراتب القديم</th>
                                        <th>الراتب الجديد</th>
                                        <th>الزيادة</th>
                                        <th>تاريخ الاستحقاق</th>
                                        <th>الحالة</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($order->details as $index => $detail)
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>
                                                <strong>{{ $detail->employee->full_name }}</strong>
                                            </td>
                                            <td>{{ $detail->employee->job_number }}</td>
                                            <td>{{ $detail->employee->facility->name ?? '-' }}</td>
                                            <td>
                                                @if ($order->order_type === 'allowance')
                                                    مرحلة {{ $detail->from_career_stage }}
                                                @else
                                                    درجة {{ $detail->from_job_grade }} / مرحلة
                                                    {{ $detail->from_career_stage }}
                                                @endif
                                            </td>
                                            <td>
                                                @if ($order->order_type === 'allowance')
                                                    <strong class="text-success">مرحلة
                                                        {{ $detail->to_career_stage }}</strong>
                                                @else
                                                    <strong class="text-success">درجة {{ $detail->to_job_grade }} /
                                                        مرحلة
                                                        {{ $detail->to_career_stage }}</strong>
                                                @endif
                                            </td>
                                            <td>{{ number_format($detail->old_salary, 0) }}</td>
                                            <td><strong>{{ number_format($detail->new_salary, 0) }}</strong></td>
                                            <td class="text-success">
                                                <strong>+{{ number_format($detail->salary_difference, 0) }}</strong>
                                            </td>
                                            <td>
                                                {{ $detail->eligibility_date ? $detail->eligibility_date->format('Y-m-d') : '-' }}
                                            </td>
                                            <td>
                                                @if ($detail->isExecuted())
                                                    <span class="badge badge-success">منفذ</span>
                                                @elseif($detail->isCancelled())
                                                    <span class="badge badge-danger">ملغي</span>
                                                @else
                                                    <span class="badge badge-secondary">معلق</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot class="bg-light">
                                    <tr>
                                        <th colspan="6" class="text-right">المجموع:</th>
                                        <th>{{ number_format($order->details->sum('old_salary'), 0) }}</th>
                                        <th>{{ number_format($order->details->sum('new_salary'), 0) }}</th>
                                        <th class="text-success">
                                            <strong>+{{ number_format($order->details->sum('salary_difference'), 0) }}</strong>
                                        </th>
                                        <th colspan="2"></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- تفاصيل التنفيذ (إن وجدت) --}}
        @if (session('execution_details'))
            <div class="row mt-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0">نتائج التنفيذ</h5>
                        </div>
                        <div class="card-body">
                            @php $details = session('execution_details'); @endphp

                            <div class="alert alert-info">
                                <h6>ملخص التنفيذ:</h6>
                                <ul class="mb-0">
                                    <li>تم التنفيذ بنجاح: <strong>{{ $details['executed'] }}</strong> موظف</li>
                                    @if ($details['failed'] > 0)
                                        <li class="text-danger">فشل التنفيذ: <strong>{{ $details['failed'] }}</strong>
                                            موظف
                                        </li>
                                    @endif
                                </ul>
                            </div>

                            @if (!empty($details['errors']))
                                <div class="alert alert-danger">
                                    <h6>الأخطاء:</h6>
                                    <ul class="mb-0">
                                        @foreach ($details['errors'] as $error)
                                            <li>{{ $error['employee_name'] }}: {{ $error['error'] }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script>
        $(document).ready(function() {
            // تفعيل DataTables للجدول
            $('.table').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/ar.json'
                },
                pageLength: 25,
                order: [
                    [0, 'asc']
                ]
            });
        });
    </script>

</x-app-layout>
