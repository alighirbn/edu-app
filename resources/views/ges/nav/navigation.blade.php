{{-- قائمة التعليم العام والملاك بالشريط الجانبي --}}
@can('dashboard-ges')
    <a href="{{ route('ges.index') }}" class="mx-2">الرئيسية</a>
@endcan

@can('ges-movements-index')
    <a href="{{ route('ges.movements.index') }}" class="mx-2">أوامر النقل والتكليف والتنسيب</a>
@endcan

@can('ges-movements-create')
    <a href="{{ route('ges.movements.create', ['type' => 'transfer']) }}" class="mx-2">أمر نقل جديد</a>
    <a href="{{ route('ges.movements.create', ['type' => 'assignment']) }}" class="mx-2">أمر تكليف جديد</a>
    <a href="{{ route('ges.movements.create', ['type' => 'placement']) }}" class="mx-2">أمر تنسيب جديد</a>
@endcan

@can('ges-positions-index')
    <a href="{{ route('ges.positions.index') }}" class="mx-2">تكليف الإدارة والمعاونين</a>
@endcan

@can('ges-facility')
    <a href="{{ route('ges.facility') }}" class="mx-2">ملاك جهة</a>
@endcan

@can('ges-facility-correction')
    <a href="{{ route('ges.facility-correction') }}" class="mx-2">تصحيح الملاك جماعياً</a>
@endcan
