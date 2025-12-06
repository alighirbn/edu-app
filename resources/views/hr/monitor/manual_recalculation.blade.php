@extends('layouts.app')

@section('title', 'إعادة حساب يدوية')

@section('content')
    <div class="container" dir="rtl">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                {{-- Header --}}
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="m-0 font-weight-bold text-primary">
                                <i class="fas fa-calculator"></i>
                                إعادة حساب تواريخ الاستحقاق
                            </h5>
                            <a href="{{ route('hr.monitor.recalculation') }}" class="btn btn-sm btn-secondary">
                                <i class="fas fa-arrow-right"></i>
                                رجوع
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>ملاحظة:</strong>
                            إعادة الحساب ستتم في الخلفية. يمكنك متابعة التقدم من صفحة المراقبة.
                        </div>

                        {{-- إحصائيات سريعة --}}
                        <div class="row mb-4">
                            <div class="col-md-4 text-center mb-3">
                                <div class="border rounded p-3 bg-light">
                                    <h3 class="text-primary mb-0">{{ number_format($stats['total']) }}</h3>
                                    <small class="text-muted">إجمالي الموظفين</small>
                                </div>
                            </div>
                            <div class="col-md-4 text-center mb-3">
                                <div class="border rounded p-3 bg-light">
                                    <h3 class="text-info mb-0">{{ number_format($stats['with_allowance_date']) }}</h3>
                                    <small class="text-muted">لديهم تاريخ علاوة</small>
                                </div>
                            </div>
                            <div class="col-md-4 text-center mb-3">
                                <div class="border rounded p-3 bg-light">
                                    <h3 class="text-success mb-0">{{ number_format($stats['with_promotion_date']) }}</h3>
                                    <small class="text-muted">لديهم تاريخ ترفيع</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- النموذج --}}
                <form method="POST" action="{{ route('hr.monitor.execute-manual-recalculation') }}"
                    id="recalculation-form">
                    @csrf

                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="fas fa-sliders-h"></i>
                                خيارات إعادة الحساب
                            </h6>
                        </div>
                        <div class="card-body">
                            {{-- نوع إعادة الحساب --}}
                            <div class="form-group">
                                <label class="font-weight-bold">اختر نطاق إعادة الحساب:</label>

                                <div class="custom-control custom-radio mb-2">
                                    <input type="radio" id="type-all" name="type" value="all"
                                        class="custom-control-input" checked>
                                    <label class="custom-control-label" for="type-all">
                                        <i class="fas fa-users text-primary"></i>
                                        <strong>جميع الموظفين</strong>
                                        <br>
                                        <small class="text-muted">
                                            إعادة حساب جميع الموظفين ({{ number_format($stats['total']) }} موظف)
                                        </small>
                                    </label>
                                </div>

                                <div class="custom-control custom-radio mb-2">
                                    <input type="radio" id="type-facility" name="type" value="facility"
                                        class="custom-control-input">
                                    <label class="custom-control-label" for="type-facility">
                                        <i class="fas fa-building text-info"></i>
                                        <strong>دائرة/منشأة محددة</strong>
                                        <br>
                                        <small class="text-muted">
                                            إعادة حساب موظفي دائرة معينة فقط
                                        </small>
                                    </label>
                                </div>

                                <div class="custom-control custom-radio mb-2">
                                    <input type="radio" id="type-employees" name="type" value="employees"
                                        class="custom-control-input">
                                    <label class="custom-control-label" for="type-employees">
                                        <i class="fas fa-user-check text-success"></i>
                                        <strong>موظفين محددين</strong>
                                        <br>
                                        <small class="text-muted">
                                            إعادة حساب موظفين معينين بالاسم
                                        </small>
                                    </label>
                                </div>
                            </div>

                            {{-- اختيار الدائرة --}}
                            <div id="facility-section" class="form-group" style="display: none;">
                                <label for="facility_id">اختر الدائرة:</label>
                                <select name="facility_id" id="facility_id" class="form-control">
                                    <option value="">-- اختر --</option>
                                    @foreach ($facilities as $facility)
                                        <option value="{{ $facility->id }}">
                                            {{ $facility->facility_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- اختيار الموظفين --}}
                            <div id="employees-section" class="form-group" style="display: none;">
                                <label for="employee_ids">اختر الموظفين:</label>
                                <select name="employee_ids[]" id="employee_ids" class="form-control select2" multiple>
                                </select>
                                <small class="form-text text-muted">
                                    ابحث عن الموظفين بالاسم أو رقم الموظف
                                </small>
                            </div>
                        </div>
                    </div>

                    {{-- معلومات إضافية --}}
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="fas fa-info-circle"></i>
                                معلومات مهمة
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="text-success">
                                        <i class="fas fa-check-circle"></i>
                                        ما الذي سيحدث؟
                                    </h6>
                                    <ul class="small">
                                        <li>سيتم إرسال Jobs للمعالجة في الخلفية</li>
                                        <li>كل Job يعالج 100 موظف</li>
                                        <li>لن يتأثر أداء النظام</li>
                                        <li>يمكنك متابعة العمل بشكل طبيعي</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-info">
                                        <i class="fas fa-clock"></i>
                                        الوقت المتوقع
                                    </h6>
                                    <ul class="small" id="estimated-time">
                                        <li>جميع الموظفين: ~14-20 ساعة</li>
                                        <li>دائرة واحدة: حسب عدد الموظفين</li>
                                        <li>موظفين محددين: دقائق معدودة</li>
                                    </ul>
                                </div>
                            </div>

                            <div class="alert alert-warning mt-3 mb-0">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>تنبيه:</strong>
                                تأكد من تشغيل Queue Worker قبل البدء.
                            </div>
                        </div>
                    </div>

                    {{-- أزرار الإجراءات --}}
                    <div class="card shadow mb-4">
                        <div class="card-body text-center">
                            <button type="submit" class="btn btn-primary btn-lg" id="submit-btn">
                                <i class="fas fa-play"></i>
                                بدء إعادة الحساب
                            </button>
                            <a href="{{ route('hr.monitor.recalculation') }}" class="btn btn-secondary btn-lg">
                                <i class="fas fa-times"></i>
                                إلغاء
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <style>
            .select2-container--default .select2-selection--multiple {
                border: 1px solid #ced4da;
                border-radius: 0.25rem;
            }
        </style>
    @endpush

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <script>
            $(document).ready(function() {
                // Initialize Select2
                $('#employee_ids').select2({
                    placeholder: 'ابحث عن موظف...',
                    ajax: {
                        url: '{{ route('hr.employees.search') }}',
                        dataType: 'json',
                        delay: 250,
                        data: function(params) {
                            return {
                                q: params.term
                            };
                        },
                        processResults: function(data) {
                            return {
                                results: data
                            };
                        },
                        cache: true
                    },
                    minimumInputLength: 2
                });

                // Toggle sections based on radio selection
                $('input[name="type"]').change(function() {
                    const type = $(this).val();

                    $('#facility-section').hide();
                    $('#employees-section').hide();

                    if (type === 'facility') {
                        $('#facility-section').show();
                    } else if (type === 'employees') {
                        $('#employees-section').show();
                    }
                });

                // Form validation
                $('#recalculation-form').submit(function(e) {
                    const type = $('input[name="type"]:checked').val();

                    if (type === 'facility' && !$('#facility_id').val()) {
                        e.preventDefault();
                        alert('يرجى اختيار الدائرة');
                        return false;
                    }

                    if (type === 'employees' && $('#employee_ids').val().length === 0) {
                        e.preventDefault();
                        alert('يرجى اختيار موظف واحد على الأقل');
                        return false;
                    }

                    // Confirm
                    const confirmMsg = type === 'all' ?
                        'هل أنت متأكد من إعادة حساب جميع الموظفين ({{ number_format($stats['total']) }} موظف)؟' :
                        'هل أنت متأكد من المتابعة؟';

                    if (!confirm(confirmMsg)) {
                        e.preventDefault();
                        return false;
                    }

                    // Disable button
                    $('#submit-btn').prop('disabled', true)
                        .html('<i class="fas fa-spinner fa-spin"></i> جاري الإرسال...');
                });
            });
        </script>
    @endpush
@endsection
