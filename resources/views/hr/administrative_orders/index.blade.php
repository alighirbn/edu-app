<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('الاوامر الادارية') }}
        </h2>
    </x-slot>

    <div class="container-fluid">
        {{-- العنوان والإحصائيات --}}
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="mb-4">الأوامر الإدارية</h2>
            </div>
        </div>

        {{-- الإحصائيات --}}
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card border-info">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-arrow-up"></i> العلاوات</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-3">
                                <h3 class="text-secondary">{{ $statistics['allowances']['draft'] }}</h3>
                                <small>مسودات</small>
                            </div>
                            <div class="col-3">
                                <h3 class="text-warning">{{ $statistics['allowances']['pending'] }}</h3>
                                <small>معلقة</small>
                            </div>
                            <div class="col-3">
                                <h3 class="text-info">{{ $statistics['allowances']['issued'] }}</h3>
                                <small>صادرة</small>
                            </div>
                            <div class="col-3">
                                <h3 class="text-success">{{ $statistics['allowances']['executed'] }}</h3>
                                <small>منفذة</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border-success">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-level-up-alt"></i> الترفيعات</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-3">
                                <h3 class="text-secondary">{{ $statistics['promotions']['draft'] }}</h3>
                                <small>مسودات</small>
                            </div>
                            <div class="col-3">
                                <h3 class="text-warning">{{ $statistics['promotions']['pending'] }}</h3>
                                <small>معلقة</small>
                            </div>
                            <div class="col-3">
                                <h3 class="text-info">{{ $statistics['promotions']['issued'] }}</h3>
                                <small>صادرة</small>
                            </div>
                            <div class="col-3">
                                <h3 class="text-success">{{ $statistics['promotions']['executed'] }}</h3>
                                <small>منفذة</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- أزرار الإجراءات --}}
        <div class="row mb-4">
            <div class="col-md-6">
                <a href="{{ route('hr.administrative-orders.allowances.create') }}"
                    class="btn btn-info btn-lg btn-block">
                    <i class="fas fa-plus-circle"></i> إنشاء قائمة علاوات جديدة
                </a>
            </div>
            <div class="col-md-6">
                <a href="{{ route('hr.administrative-orders.promotions.create') }}"
                    class="btn btn-success btn-lg btn-block">
                    <i class="fas fa-plus-circle"></i> إنشاء قائمة ترفيعات جديدة
                </a>
            </div>
        </div>

        {{-- فلاتر البحث --}}
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-filter"></i> تصفية النتائج</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('hr.administrative-orders.index') }}">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>النوع</label>
                                <select name="type" class="form-control">
                                    <option value="">الكل</option>
                                    <option value="allowance" {{ request('type') == 'allowance' ? 'selected' : '' }}>
                                        علاوات
                                    </option>
                                    <option value="promotion" {{ request('type') == 'promotion' ? 'selected' : '' }}>
                                        ترفيعات</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>الحالة</label>
                                <select name="status" class="form-control">
                                    <option value="">الكل</option>
                                    <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>مسودة
                                    </option>
                                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>معلق
                                    </option>
                                    <option value="issued" {{ request('status') == 'issued' ? 'selected' : '' }}>صادر
                                    </option>
                                    <option value="executed" {{ request('status') == 'executed' ? 'selected' : '' }}>
                                        منفذ
                                    </option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>السنة</label>
                                <select name="year" class="form-control">
                                    <option value="">الكل</option>
                                    @for ($y = date('Y'); $y >= date('Y') - 5; $y--)
                                        <option value="{{ $y }}"
                                            {{ request('year') == $y ? 'selected' : '' }}>
                                            {{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fas fa-search"></i> بحث
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- جدول الأوامر --}}
        <div class="card">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">قائمة الأوامر الإدارية</h5>
            </div>
            <div class="card-body">
                @if ($orders->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="thead-dark">
                                <tr>
                                    <th>رقم الأمر</th>
                                    <th>النوع</th>
                                    <th>تاريخ الإنشاء</th>
                                    <th>تاريخ الأمر</th>
                                    <th>عدد الموظفين</th>
                                    <th>الحالة</th>
                                    <th>منشئ الأمر</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orders as $order)
                                    <tr>
                                        <td>
                                            @if ($order->order_number)
                                                <strong>{{ $order->order_number }}</strong>
                                            @else
                                                <span class="text-muted">بدون رقم</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span
                                                class="badge badge-{{ $order->order_type === 'allowance' ? 'info' : 'success' }}">
                                                {{ $order->order_type === 'allowance' ? 'علاوات' : 'ترفيعات' }}
                                            </span>
                                        </td>
                                        <td>{{ $order->created_date->format('Y-m-d') }}</td>
                                        <td>
                                            @if ($order->order_date)
                                                {{ $order->order_date->format('Y-m-d') }}
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td><strong>{{ $order->employee_count }}</strong></td>
                                        <td>
                                            @if ($order->isDraft())
                                                <span class="badge badge-secondary">مسودة</span>
                                            @elseif($order->isPending())
                                                <span class="badge badge-warning">معلق</span>
                                            @elseif($order->isIssued())
                                                <span class="badge badge-info">صادر</span>
                                            @else
                                                <span class="badge badge-success">منفذ</span>
                                            @endif
                                        </td>
                                        <td>{{ $order->creator->name ?? '-' }}</td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('hr.administrative-orders.show', $order->id) }}"
                                                    class="btn btn-sm btn-primary" title="عرض التفاصيل">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('hr.administrative-orders.print', $order->id) }}"
                                                    target="_blank" class="btn btn-sm btn-secondary" title="طباعة">
                                                    <i class="fas fa-print"></i>
                                                </a>
                                                @if ($order->isDraft())
                                                    <form
                                                        action="{{ route('hr.administrative-orders.destroy', $order->id) }}"
                                                        method="POST" style="display: inline;"
                                                        onsubmit="return confirm('هل أنت متأكد من حذف هذا الأمر؟')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-danger"
                                                            title="حذف">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    <div class="mt-3">
                        {{ $orders->links() }}
                    </div>
                @else
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle fa-3x mb-3"></i>
                        <h5>لا توجد أوامر إدارية</h5>
                        <p>يمكنك إنشاء قائمة علاوات أو ترفيعات جديدة من الأزرار أعلاه</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <style>
        .card {
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .btn-block {
            padding: 15px;
            font-size: 1.1rem;
        }

        .table td,
        .table th {
            vertical-align: middle;
        }
    </style>

</x-app-layout>
