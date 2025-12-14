/**
 * Payroll Form Management
 * Handles dynamic calculations and field management for payroll creation
 */

console.log('Payroll form script loaded');

class PayrollFormManager {
    constructor(employeeData, salaryScaleData) {
        console.log('PayrollFormManager constructor called');
        this.employee = employeeData;
        this.salaryScale = salaryScaleData;
        this.init();
    }

    /**
     * Initialize the form
     */
    init() {
        this.initializeValues();
        this.setupEventListeners();
        this.initializeDynamicFields();
        this.calculate();
    }

    /**
     * Get nested property value safely
     */
    getNestedProperty(obj, path) {
        return path.split('.').reduce((current, prop) => {
            return current && current[prop] !== undefined ? current[prop] : null;
        }, obj);
    }

    /**
     * Initialize all form values
     */
    initializeValues() {
        // Set employee ID
        $('#employee_id').val(this.employee.id);

        // Initialize allowances with 0
        $('input.allowances').val(0);

        // Initialize deductions with 0
        $('input.deduction').val(0);

        // Initialize implementation with 0
        $('input.implementation').each(function() {
            if (!$(this).val()) {
                $(this).val(0);
            }
        });

        // Initialize nominal_salary_amount
        $('#nominal_salary_amount')
            .val(this.salaryScale.salary)
            .prop('disabled', true)
            .css('background-color', '#d3d3d3');

        // Initialize total_salary_amount
        $('#total_salary_amount')
            .prop('disabled', true)
            .css('background-color', '#d3d3d3');
    }

    /**
     * Calculate total salary
     */
    calculate() {
        let sum = 0;

        // Add all allowances
        $('input.allowances').each(function() {
            const value = parseFloat($(this).val()) || 0;
            sum += value;
        });

        // Subtract all deductions
        $('input.deduction').each(function() {
            const value = parseFloat($(this).val()) || 0;
            sum -= value;
        });

        // Subtract all implementations
        $('input.implementation').each(function() {
            const value = parseFloat($(this).val()) || 0;
            sum -= value;
        });

        $('#total_salary_amount').val(sum.toFixed(2));
    }

    /**
     * Get value from data source path
     */
    getSourceValue(sourcePath, sourceTypePath) {
        // Remove 'employee.' prefix if exists since we're already working with employee data
        const cleanSourcePath = sourcePath.replace(/^employee\./, '');
        const cleanSourceTypePath = sourceTypePath.replace(/^employee\./, '');

        const sourceValue = this.getNestedProperty(this.employee, cleanSourcePath);
        const sourceType = this.getNestedProperty(this.employee, cleanSourceTypePath);

        if (sourceType === 2) {
            return (sourceValue || 0) * this.salaryScale.salary;
        }

        return sourceValue || 0;
    }

    /**
     * Initialize dynamic fields with checkboxes
     */
    initializeDynamicFields() {
        const self = this;

        console.log('Employee Data:', this.employee);
        console.log('Salary Scale:', this.salaryScale);

        $('.payroll-checkbox').each(function() {
            const checkbox = $(this);
            const inputId = checkbox.data('input');
            const input = $('#' + inputId);
            const dataType = checkbox.data('type');

            if (dataType === 'dynamic') {
                const sourcePath = checkbox.data('source');
                const sourceTypePath = checkbox.data('sourcetype');

                if (sourcePath) {
                    console.log('Processing field:', inputId, 'Source:', sourcePath);
                    const value = self.getSourceValue(sourcePath, sourceTypePath);
                    console.log('Calculated value:', value);
                    input.val(value);
                }
            }

            // Disable and style the field
            input.prop('disabled', true).css('background-color', '#d3d3d3');
        });

        this.calculate();
    }

    /**
     * Setup all event listeners
     */
    setupEventListeners() {
        const self = this;

        // Listen to changes on allowances
        $('input.allowances').on('change input', function() {
            self.calculate();
        });

        // Listen to changes on deductions
        $('input.deduction').on('change input', function() {
            self.calculate();
        });

        // Listen to changes on implementations
        $('input.implementation').on('change input', function() {
            self.calculate();
        });

        // Handle checkbox clicks
        $('.payroll-checkbox').on('click', function() {
            const checkbox = $(this);
            const inputId = checkbox.data('input');
            const input = $('#' + inputId);
            const changeId = checkbox.data('change');
            const changeInput = $('#' + changeId);

            if (checkbox.is(':checked')) {
                // Enable field for manual entry
                input.val(0)
                    .prop('disabled', false)
                    .css('background-color', 'yellow')
                    .focus()
                    .select();

                // Set change flag
                if (changeInput.length) {
                    changeInput.val(1);
                }
            } else {
                // Restore default value
                const dataType = checkbox.data('type');
                const sourcePath = checkbox.data('source');
                const sourceTypePath = checkbox.data('sourcetype');
                const changeSourcePath = checkbox.data('changesource');

                if (dataType === 'dynamic' && sourcePath) {
                    const value = self.getSourceValue(sourcePath, sourceTypePath);
                    input.val(value);
                }

                // Restore change value
                if (changeInput.length && changeSourcePath) {
                    const changeValue = self.getNestedProperty(self.employee, changeSourcePath);
                    changeInput.val(changeValue);
                }

                // Disable field
                input.prop('disabled', true).css('background-color', '#d3d3d3');
            }

            self.calculate();
        });

        // Handle form submission
        $('#submit').on('click', function() {
            // Enable all fields before submission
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
    console.log('Document ready');
    console.log('payrollEmployeeData exists:', typeof window.payrollEmployeeData !== 'undefined');
    console.log('payrollSalaryScale exists:', typeof window.payrollSalaryScale !== 'undefined');

    // Check if payroll data is available
    if (typeof window.payrollEmployeeData !== 'undefined' && typeof window.payrollSalaryScale !== 'undefined') {
        console.log('Creating PayrollFormManager instance');
        new PayrollFormManager(window.payrollEmployeeData, window.payrollSalaryScale);
    } else {
        console.error('Payroll data not available!');
    }
});
