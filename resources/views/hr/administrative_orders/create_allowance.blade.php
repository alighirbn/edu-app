<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('الاوامر الادارية') }}
        </h2>
    </x-slot>

    <div class="container-fluid">
        <div class="row mb-4">
            <div class="col-12">
                <h2>إنشاء قائمة علاوات جديدة</h2>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('hr.administrative-orders.index') }}">الأوامر
                                الإدارية</a></li>
                        <li class="breadcrumb-item active">إنشاء قائمة علاوات</li>
                    </ol>
                </nav>
            </div>
        </div>

        <form action="{{ route('hr.administrative-orders.allowances.store') }}" method="POST">
            @csrf

            <div class="row">
                {{-- معلومات القائمة --}}
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="fas fa-info-circle"></i> معلومات القائمة</h5>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info">
                                <h6><i class="fas fa-lightbulb"></i> ملاحظة:</h6>
                                <p class="mb-0">سيتم جمع جميع الموظفين المستحقين للعلاوة تلقائياً بناءً على:</p>
                                <ul class="mb-0 mt-2">
                                    <li>تاريخ الاستحقاق</li>
                                    <li>كتب الشكر المتاحة</li>
                                    <li>العقوبات</li>
                                    <li>عدم تجاوز الحد الأقصى للمراحل</li>
                                </ul>
                            </div>

                            <div class="form-group">
                                <label>
                                    <input type="checkbox" name="all_eligible" value="1" checked>
                                    جمع جميع المستحقين تلقائياً
                                </label>
                            </div>

                            <hr>

                            <div class="form-group" id="specific_employees" style="display: none;">
                                <label>اختيار موظفين محددين (اختياري)</label>
                                <select name="employee_ids[]" class="form-control select2" multiple>
                                    {{-- يتم ملء القائمة ديناميكياً من AJAX --}}
                                </select>
                                <small class="form-text text-muted">اترك فارغاً لجمع جميع المستحقين</small>
                            </div>
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-body text-center">
                            <button type="submit" class="btn btn-info btn-lg btn-block">
                                <i class="fas fa-check-circle"></i> إنشاء القائمة
                            </button>
                            <a href="{{ route('hr.administrative-orders.index') }}"
                                class="btn btn-secondary btn-block mt-2">
                                <i class="fas fa-times"></i> إلغاء
                            </a>
                        </div>
                    </div>
                </div>

                {{-- معاينة الموظفين المستحقين --}}
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-dark text-white">
                            <h5 class="mb-0"><i class="fas fa-users"></i> الموظفين المستحقين للعلاوة</h5>
                        </div>
                        <div class="card-body">
                            <div id="eligible-employees-loading" class="text-center py-5">
                                <i class="fas fa-spinner fa-spin fa-3x text-info"></i>
                                <p class="mt-3">جارِ تحميل قائمة الموظفين المستحقين...</p>
                            </div>

                            <div id="eligible-employees-content" style="display: none;">
                                <div class="alert alert-success">
                                    <strong>عدد المستحقين:</strong> <span id="eligible-count">0</span> موظف
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-striped table-sm" id="eligible-table">
                                        <thead class="thead-dark">
                                            <tr>
                                                <th>ت</th>
                                                <th>الاسم</th>
                                                <th>رقم الموظف</th>
                                                <th>الدرجة</th>
                                                <th>المرحلة الحالية</th>
                                                <th>المرحلة الجديدة</th>
                                                <th>تاريخ الاستحقاق</th>
                                            </tr>
                                        </thead>
                                        <tbody id="eligible-tbody">
                                            {{-- يتم ملؤها بـ JavaScript --}}
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div id="eligible-employees-error" class="alert alert-warning" style="display: none;">
                                <i class="fas fa-exclamation-triangle"></i>
                                <span id="error-message">لا يوجد موظفين مستحقين للعلاوة حالياً</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        $(document).ready(function() {
            // تحميل قائمة الموظفين المستحقين
            loadEligibleEmployees();

            function loadEligibleEmployees() {
                $.ajax({
                    url: '{{ route('hr.administrative-orders.api.eligible-allowances') }}',
                    method: 'GET',
                    success: function(response) {
                        if (response.success && response.employees_count > 0) {
                            // عرض القائمة
                            displayEligibleEmployees(response.employees);
                        } else {
                            // لا يوجد موظفين
                            showError(response.message || 'لا يوجد موظفين مستحقين');
                        }
                    },
                    error: function() {
                        showError('حدث خطأ في تحميل القائمة');
                    }
                });
            }

            function displayEligibleEmployees(employees) {
                $('#eligible-count').text(employees.length);

                let html = '';
                employees.forEach(function(emp, index) {
                    html += `
                <tr>
                    <td>${index + 1}</td>
                    <td>${emp.full_name}</td>
                    <td>${emp.job_number}</td>
                    <td>درجة ${emp.job_grade_id}</td>
                    <td>${emp.career_stage_id}</td>
                    <td><strong class="text-success">${emp.career_stage_id + 1}</strong></td>
                    <td>${emp.next_allowance_date || '-'}</td>
                </tr>
            `;
                });

                $('#eligible-tbody').html(html);
                $('#eligible-employees-loading').hide();
                $('#eligible-employees-content').show();
            }

            function showError(message) {
                $('#error-message').text(message);
                $('#eligible-employees-loading').hide();
                $('#eligible-employees-error').show();
            }

            // تفعيل Select2 للاختيار المتعدد
            $('.select2').select2({
                placeholder: 'اختر الموظفين',
                dir: 'rtl'
            });
        });
    </script>

</x-app-layout>
