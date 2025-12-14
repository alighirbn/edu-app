<x-app-layout>

    <x-slot name="header">
        @include('financial.nav.navigation')
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div>
                        @if ($errors->any())
                            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                                @foreach ($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif

                        @include('financial.employee.show')

                        <div class="float-left">
                            @can('employee-update')
                                <a href="{{ route('payroll.employee_edit', $employee->url_address) }}"
                                    class="mx-4 my-4 inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                    {{ __('word.edit') }}
                                </a>
                            @endcan
                        </div>

                        <form method="POST" action="{{ route('payroll.update', $payroll->url_address) }}">
                            @csrf
                            @method('patch')

                            {{-- Hidden Fields --}}
                            @php
                                $hiddenFields = [
                                    'id' => $payroll->id,
                                    'employee_id' => $payroll->employee_id,
                                    'financial_month_id' => $payroll->financial_month_id,
                                    'financial_accountent_id' => $payroll->financial_accountent_id,
                                    'facility_id' => $payroll->facility_id,
                                    'main_section_id' => $employee->get_payroll_facility->main_section_id ?? null,
                                    'children_count_id' => $employee->children_count_id,
                                    'marital_status_id' => $employee->marital_status_id,
                                    'driver_allowance_id' => $employee->driver_allowance_id,
                                    'agricultural_risk_id' => $employee->agricultural_risk_id,
                                    'electric_shock_id' => $employee->electric_shock_id,
                                    'university_service_id' => $employee->university_service_id,
                                    'danager_provision_id' => $employee->danager_provision_id,
                                    'night_watchman_id' => $employee->night_watchman_id,
                                    'security_guard_id' => $employee->security_guard_id,
                                    'contract_type_id' => $employee->contract_type_id,
                                    'assignment_type_id' => $employee->assignment_type_id,
                                    'job_grade_id' => $employee->job_grade_id,
                                    'career_stage_id' => $employee->career_stage_id,
                                    'academic_achievement_id' => $employee->academic_achievement_id,
                                    'scientific_title_stage_id' => $employee->scientific_title_stage_id,
                                    'url_address' => $payroll->url_address,
                                ];
                            @endphp

                            @foreach ($hiddenFields as $name => $value)
                                <input type="hidden" id="{{ $name }}" name="{{ $name }}" value="{{ $value }}">
                            @endforeach

                            {{-- Nominal Salary Section --}}
                            <h2 class="font-semibold text-l text-gray-800 leading-tight mx-4 my-4 w-full">
                                {{ __('word.nominal_salary') }}
                            </h2>
                            <div class="flex flex-wrap">
                                <x-payroll-input-field id="payroll_year" name="payroll_year" label="payroll_year"
                                    :value="$payroll_date->payroll_year" />

                                <x-payroll-input-field id="payroll_month" name="payroll_month" label="payroll_month"
                                    :value="$payroll_date->payroll_month" />

                                <x-payroll-input-field id="nominal_salary_amount" name="nominal_salary_amount"
                                    label="nominal_salary_amount" css-class="allowances"
                                    :value="old('nominal_salary_amount') ?? $payroll->nominal_salary_amount" />

                                <x-payroll-input-field id="payroll_days" name="payroll_days" label="payroll_days"
                                    :value="30" />

                                <x-payroll-input-field id="payroll_missing_days" name="payroll_missing_days"
                                    label="payroll_missing_days" :value="0" />
                            </div>

                            {{-- Allowances Section --}}
                            <div class="allowances-section">
                                <h2 class="font-semibold text-l text-gray-800 leading-tight mx-4 my-4 w-full">
                                    {{ __('word.allowances') }}
                                </h2>

                                @php
                                    $allowances = [
                                        [
                                            'id' => 'Fixed_allowances_amount',
                                            'label' => 'Fixed_allowances_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.contract_type_id',
                                                'change' => 'contract_type_id',
                                                'type' => 'dynamic',
                                                'sourcetype' => 'employee.get_contract_type.amount_type_id',
                                                'source' => 'employee.get_contract_type.amount',
                                            ],
                                        ],
                                        [
                                            'id' => 'transportation_allowances_amount',
                                            'label' => 'transportation_allowances_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.get_payroll_facility.main_section_id',
                                                'change' => 'main_section_id',
                                                'type' => 'dynamic',
                                                'sourcetype' =>
                                                    'employee.get_payroll_facility.get_main_section_id.amount_type_id',
                                                'source' => 'employee.get_payroll_facility.get_main_section_id.amount',
                                            ],
                                        ],
                                        [
                                            'id' => 'Certificate_allowance_amount',
                                            'label' => 'Certificate_allowance_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.academic_achievement_id',
                                                'change' => 'academic_achievement_id',
                                                'type' => 'dynamic',
                                                'sourcetype' => 'employee.get_academic_achievement.amount_type_id',
                                                'source' => 'employee.get_academic_achievement.amount',
                                            ],
                                        ],
                                        [
                                            'id' => 'Position_allowance_amount',
                                            'label' => 'Position_allowance_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.assignment_type_id',
                                                'change' => 'assignment_type_id',
                                                'type' => 'dynamic',
                                                'sourcetype' => 'employee.get_assignment_type.amount_type_id',
                                                'source' => 'employee.get_assignment_type.amount',
                                            ],
                                        ],
                                        [
                                            'id' => 'danager_allowance_amount',
                                            'label' => 'danager_allowance_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.danager_provision_id',
                                                'change' => 'danager_provision_id',
                                                'type' => 'dynamic',
                                                'sourcetype' => 'employee.get_danager_provision.amount_type_id',
                                                'source' => 'employee.get_danager_provision.amount',
                                            ],
                                        ],
                                        [
                                            'id' => 'electric_shock_allowance_amount',
                                            'label' => 'electric_shock_allowance_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.electric_shock_id',
                                                'change' => 'electric_shock_id',
                                                'type' => 'dynamic',
                                                'sourcetype' => 'employee.get_electric_shock.amount_type_id',
                                                'source' => 'employee.get_electric_shock.amount',
                                            ],
                                        ],
                                        [
                                            'id' => 'University_service_allowance_amount',
                                            'label' => 'University_service_allowance_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.university_service_id',
                                                'change' => 'university_service_id',
                                                'type' => 'dynamic',
                                                'sourcetype' => 'employee.get_university_service.amount_type_id',
                                                'source' => 'employee.get_university_service.amount',
                                            ],
                                        ],
                                        [
                                            'id' => 'Scientific_title_allowance_amount',
                                            'label' => 'Scientific_title_allowance_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.scientific_title_stage_id',
                                                'change' => 'scientific_title_stage_id',
                                                'type' => 'dynamic',
                                                'sourcetype' => 'employee.get_scientific_title_stage.amount_type_id',
                                                'source' => 'employee.get_scientific_title_stage.amount',
                                            ],
                                        ],
                                        [
                                            'id' => 'Marital_Status_allowance_amount',
                                            'label' => 'Marital_Status_allowance_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.marital_status_id',
                                                'change' => 'marital_status_id',
                                                'type' => 'dynamic',
                                                'sourcetype' => 'employee.get_marital_status.amount_type_id',
                                                'source' => 'employee.get_marital_status.amount',
                                            ],
                                        ],
                                        [
                                            'id' => 'number_of_children_allowance_amount',
                                            'label' => 'number_of_children_allowance_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.children_count_id',
                                                'change' => 'children_count_id',
                                                'type' => 'dynamic',
                                                'sourcetype' => 'employee.get_children_count.amount_type_id',
                                                'source' => 'employee.get_children_count.amount',
                                            ],
                                        ],
                                        [
                                            'id' => 'Night_watchman_allowance_amount',
                                            'label' => 'Night_watchman_allowance_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.night_watchman_id',
                                                'change' => 'night_watchman_id',
                                                'type' => 'dynamic',
                                                'sourcetype' => 'employee.get_night_watchman.amount_type_id',
                                                'source' => 'employee.get_night_watchman.amount',
                                            ],
                                        ],
                                        [
                                            'id' => 'Security_guard_allowance_amount',
                                            'label' => 'Security_guard_allowance_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.security_guard_id',
                                                'change' => 'security_guard_id',
                                                'type' => 'dynamic',
                                                'sourcetype' => 'employee.get_security_guard.amount_type_id',
                                                'source' => 'employee.get_security_guard.amount',
                                            ],
                                        ],
                                        [
                                            'id' => 'driver_allowance_amount',
                                            'label' => 'driver_allowance_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.driver_allowance_id',
                                                'change' => 'driver_allowance_id',
                                                'type' => 'dynamic',
                                                'sourcetype' => 'employee.get_driver_allowance.amount_type_id',
                                                'source' => 'employee.get_driver_allowance.amount',
                                            ],
                                        ],
                                        [
                                            'id' => 'agricultural_risk_allowance_amount',
                                            'label' => 'agricultural_risk_allowance_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.agricultural_risk_id',
                                                'change' => 'agricultural_risk_id',
                                                'type' => 'dynamic',
                                                'sourcetype' => 'employee.get_agricultural_risk.amount_type_id',
                                                'source' => 'employee.get_agricultural_risk.amount',
                                            ],
                                        ],
                                        [
                                            'id' => 'currency_difference_allowance_amount',
                                            'label' => 'currency_difference_allowance_amount',
                                        ],
                                        [
                                            'id' => 'Debit_increases_1_allowance_amount',
                                            'label' => 'Debit_increases_1_allowance_amount',
                                        ],
                                        [
                                            'id' => 'Debit_increases_2_allowance_amount',
                                            'label' => 'Debit_increases_2_allowance_amount',
                                        ],
                                        [
                                            'id' => 'Previous_salary_allowance_amount',
                                            'label' => 'Previous_salary_allowance_amount',
                                        ],
                                        [
                                            'id' => 'Tuition_expenses_allowance_amount',
                                            'label' => 'Tuition_expenses_allowance_amount',
                                        ],
                                        ['id' => 'Trustees_amount', 'label' => 'Trustees_amount'],
                                    ];
                                @endphp

                                <div class="flex flex-wrap">
                                    @foreach ($allowances as $allowance)
                                        <x-payroll-input-field :id="$allowance['id']" :name="$allowance['id']" :label="$allowance['label']"
                                            css-class="allowances" :has-checkbox="$allowance['checkbox'] ?? false"
                                            :checkbox-data="$allowance['data'] ?? []"
                                            :value="old($allowance['id']) ?? $payroll->{$allowance['id']}" />
                                    @endforeach

                                    <x-payroll-input-field id="total_salary_amount" name="total_salary_amount"
                                        label="total_salary_amount"
                                        :value="old('total_salary_amount') ?? $payroll->total_salary_amount" />
                                </div>
                            </div>

                            {{-- Deductions Section --}}
                            <div class="deductions-section">
                                <h2 class="font-semibold text-l text-gray-800 leading-tight mx-4 my-4 w-full">
                                    {{ __('word.deduction') }}
                                </h2>

                                @php
                                    $deductions = [
                                        [
                                            'id' => 'retirement_contributions_amount',
                                            'label' => 'retirement_contributions_amount',
                                        ],
                                        [
                                            'id' => 'retirement_amount',
                                            'label' => 'retirement_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.contract_type_id',
                                                'change' => 'contract_type_id',
                                                'type' => 'dynamic',
                                                'sourcetype' => 'employee.get_contract_type.amount_type_id_retirement',
                                                'source' => 'employee.get_contract_type.amount_retirement',
                                            ],
                                        ],
                                        ['id' => 'tax_deduction_amount', 'label' => 'tax_deduction_amount'],
                                        [
                                            'id' => 'Social_Welfare_Fund_amount',
                                            'label' => 'Social_Welfare_Fund_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.contract_type_id',
                                                'change' => 'contract_type_id',
                                                'type' => 'dynamic',
                                                'sourcetype' =>
                                                    'employee.get_contract_type.amount_type_id_Social_Welfare_Fund',
                                                'source' => 'employee.get_contract_type.amount_Social_Welfare_Fund',
                                            ],
                                        ],
                                        ['id' => 'Medical_Insurance_amount', 'label' => 'Medical_Insurance_amount'],
                                        ['id' => 'life_insurance_amount', 'label' => 'life_insurance_amount'],
                                        ['id' => 'stamp_fee_amount', 'label' => 'stamp_fee_amount'],
                                        [
                                            'id' => 'support_fund_amount',
                                            'label' => 'support_fund_amount',
                                            'checkbox' => true,
                                            'data' => [
                                                'changesource' => 'employee.contract_type_id',
                                                'change' => 'contract_type_id',
                                                'type' => 'dynamic',
                                                'sourcetype' =>
                                                    'employee.get_contract_type.amount_type_id_support_fund',
                                                'source' => 'employee.get_contract_type.amount_support_fund',
                                            ],
                                        ],
                                        [
                                            'id' => 'central_Statistical_Organization_amount',
                                            'label' => 'central_Statistical_Organization_amount',
                                        ],
                                    ];
                                @endphp

                                <div class="flex flex-wrap">
                                    @foreach ($deductions as $deduction)
                                        <x-payroll-input-field :id="$deduction['id']" :name="$deduction['id']" :label="$deduction['label']"
                                            css-class="deduction" :has-checkbox="$deduction['checkbox'] ?? false"
                                            :checkbox-data="$deduction['data'] ?? []"
                                            :value="old($deduction['id']) ?? $payroll->{$deduction['id']}" />
                                    @endforeach
                                </div>
                            </div>

                            {{-- Implementation Section --}}
                            <div class="implementation-section">
                                <h2 class="font-semibold text-l text-gray-800 leading-tight mx-4 my-4 w-full">
                                    {{ __('word.implementation') }}
                                </h2>

                                @for ($i = 1; $i <= 21; $i++)
                                    @if (($i - 1) % 2 === 0)
                                        <div class="flex flex-wrap">
                                    @endif

                                    <x-payroll-input-field id="implementation_mail_{{ $i }}_id"
                                        name="implementation_mail_{{ $i }}_id"
                                        label="implementation_mail_{{ $i }}_id" type="text"
                                        :value="old('implementation_mail_' . $i . '_id') ?? $payroll->{'implementation_mail_' . $i . '_id'}" />

                                    <x-payroll-input-field id="implementation_mail_{{ $i }}_amount"
                                        name="implementation_mail_{{ $i }}_amount"
                                        label="implementation_mail_{{ $i }}_amount" css-class="implementation"
                                        :value="old('implementation_mail_' . $i . '_amount') ?? $payroll->{'implementation_mail_' . $i . '_amount'}" />

                                    @if ($i % 2 === 0 || $i === 21)
                                        </div>
                                    @endif
                                @endfor
                            </div>

                            {{-- Submit Button --}}
                            <div class="mx-4 my-4 w-full">
                                <x-primary-button class="ml-4" id="submit">
                                    {{ __('word.save') }}
                                </x-primary-button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Load JavaScript --}}
    <script>
        // Pass data to JavaScript safely
        window.payrollEmployeeData = @json($employee);
        window.payrollSalaryScale = @json($salary_scale);
    </script>

    <script>
        /**
         * Payroll Form Management
         */
        class PayrollFormManager {
            constructor(employeeData, salaryScaleData) {
                this.employee = employeeData;
                this.salaryScale = salaryScaleData;
                this.init();
            }

            init() {
                this.initializeValues();
                this.setupEventListeners();
                this.initializeDynamicFields();
                this.calculate();
            }

            getNestedProperty(obj, path) {
                return path.split('.').reduce((current, prop) => {
                    return current && current[prop] !== undefined ? current[prop] : null;
                }, obj);
            }

            initializeValues() {
                $('#employee_id').val(this.employee.id);
                $('#nominal_salary_amount')
                    .val(this.salaryScale.salary)
                    .prop('disabled', true)
                    .css('background-color', '#d3d3d3');

                $('#total_salary_amount')
                    .prop('disabled', true)
                    .css('background-color', '#d3d3d3');
            }

            calculate() {
                let sum = 0;

                $('input.allowances').each(function() {
                    const value = parseFloat($(this).val()) || 0;
                    sum += value;
                });

                $('input.deduction').each(function() {
                    const value = parseFloat($(this).val()) || 0;
                    sum -= value;
                });

                $('input.implementation').each(function() {
                    const value = parseFloat($(this).val()) || 0;
                    sum -= value;
                });

                $('#total_salary_amount').val(sum.toFixed(2));
            }

            getSourceValue(sourcePath, sourceTypePath) {
                const cleanSourcePath = sourcePath.replace(/^employee\./, '');
                const cleanSourceTypePath = sourceTypePath.replace(/^employee\./, '');

                const sourceValue = this.getNestedProperty(this.employee, cleanSourcePath);
                const sourceType = this.getNestedProperty(this.employee, cleanSourceTypePath);

                if (sourceType === 2) {
                    return (sourceValue || 0) * this.salaryScale.salary;
                }

                return sourceValue || 0;
            }

            initializeDynamicFields() {
                const self = this;

                $('.payroll-checkbox').each(function() {
                    const checkbox = $(this);
                    const inputId = checkbox.data('input');
                    const input = $('#' + inputId);
                    const dataType = checkbox.data('type');

                    if (dataType === 'dynamic') {
                        const sourcePath = checkbox.data('source');
                        const sourceTypePath = checkbox.data('sourcetype');

                        if (sourcePath) {
                            const expectedValue = self.getSourceValue(sourcePath, sourceTypePath);
                            const currentValue = parseFloat(input.val()) || 0;

                            if (Math.abs(currentValue - expectedValue) < 0.01) {
                                input.prop('disabled', true).css('background-color', '#d3d3d3');
                            } else {
                                input.prop('disabled', false).css('background-color', 'yellow');
                                checkbox.prop('checked', true);
                            }
                        }
                    }
                });

                this.calculate();
            }

            setupEventListeners() {
                const self = this;

                $('input.allowances').on('change input', function() {
                    self.calculate();
                });

                $('input.deduction').on('change input', function() {
                    self.calculate();
                });

                $('input.implementation').on('change input', function() {
                    self.calculate();
                });

                $('.payroll-checkbox').on('click', function() {
                    const checkbox = $(this);
                    const inputId = checkbox.data('input');
                    const input = $('#' + inputId);
                    const changeId = checkbox.data('change');
                    const changeInput = $('#' + changeId);

                    if (checkbox.is(':checked')) {
                        input.val(0)
                            .prop('disabled', false)
                            .css('background-color', 'yellow')
                            .focus()
                            .select();

                        if (changeInput.length) {
                            changeInput.val(1);
                        }
                    } else {
                        const dataType = checkbox.data('type');
                        const sourcePath = checkbox.data('source');
                        const sourceTypePath = checkbox.data('sourcetype');
                        const changeSourcePath = checkbox.data('changesource');

                        if (dataType === 'dynamic' && sourcePath) {
                            const value = self.getSourceValue(sourcePath, sourceTypePath);
                            input.val(value);
                        }

                        if (changeInput.length && changeSourcePath) {
                            const changeValue = self.getNestedProperty(self.employee, changeSourcePath);
                            changeInput.val(changeValue);
                        }

                        input.prop('disabled', true).css('background-color', '#d3d3d3');
                    }

                    self.calculate();
                });

                $('#submit').on('click', function() {
                    $('#nominal_salary_amount')
                        .val(self.salaryScale.salary)
                        .prop('disabled', false);

                    $('#total_salary_amount').prop('disabled', false);

                    $('.payroll-checkbox').each(function() {
                        const inputId = $(this).data('input');
                        $('#' + inputId).prop('disabled', false);
                    });

                    self.calculate();
                });
            }
        }

        // Initialize when document is ready
        $(document).ready(function() {
            if (typeof window.payrollEmployeeData !== 'undefined' && typeof window.payrollSalaryScale !== 'undefined') {
                new PayrollFormManager(window.payrollEmployeeData, window.payrollSalaryScale);
            }
        });
    </script>
</x-app-layout>
