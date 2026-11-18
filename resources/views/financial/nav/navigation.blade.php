@can('dashboard-financial')
    <a href="{{ route('financial.index') }}" class="mx-2">الرئيسية</a>
@endcan

@can('payroll-employees_list')
    <a href="{{ route('payroll.employees_list') }}" class="mx-2">رواتب الموظفين</a>
@endcan

@can('payroll-list')
    <a href="{{ route('payroll.index') }}" class="mx-2">الرواتب المحفوظة</a>
@endcan

@can('payroll-show')
    <a href="{{ route('payroll.facility_sum') }}" class="mx-2">مجاميع الجهات</a>
@endcan

@can('payroll_date-list')
    <a href="{{ route('payroll_date.index') }}" class="mx-2">الأشهر المالية</a>
@endcan

@can('financial_accountant-list')
    <a href="{{ route('financial_accountant.index') }}" class="mx-2">المحاسبون</a>
@endcan

@can('financial_default-list')
    <a href="{{ route('financial_default.index') }}" class="mx-2">قيم المخصصات</a>
@endcan
