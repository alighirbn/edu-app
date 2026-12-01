{{-- Dashboard --}}
@can('hr-dashboard')
    <a href="{{ route('hr.dashboard') }}" class="mx-2">الرئيسية</a>
@endcan

{{-- الإجازات --}}
@can('hr-leaves-index')
    <a href="{{ route('hr.leaves.index') }}" class="mx-2">الإجازات</a>
@endcan

{{-- الغيابات --}}
@can('hr-absences-index')
    <a href="{{ route('hr.absences.index') }}" class="mx-2">الغيابات</a>
@endcan

{{-- الأوامر الإدارية --}}
@can('hr-administrative-orders-index')
    <a href="{{ route('hr.administrative-orders.index') }}" class="mx-2">
        الأوامر الإدارية
    </a>
@endcan

@can('hr-administrative-orders-allowances-create')
    <a href="{{ route('hr.administrative-orders.allowances.create') }}" class="mx-2">
        إنشاء قائمة علاوات
    </a>
@endcan

@can('hr-administrative-orders-promotions-create')
    <a href="{{ route('hr.administrative-orders.promotions.create') }}" class="mx-2">
        إنشاء قائمة ترفيعات
    </a>
@endcan

{{-- البحث التفصيلي عن الموظف --}}
@can('hr-employee-details-index')
    <a href="{{ route('hr.employee-details.index') }}" class="mx-2">
        البحث عن موظف
    </a>
@endcan

{{-- كتب الشكر --}}
@can('hr-appreciation-list')
    <a href="{{ route('hr.appreciation-letters.index') }}" class="mx-2">
        كتب الشكر
    </a>
@endcan

@can('hr-appreciation-create-individual')
    <a href="{{ route('hr.appreciation-letters.create.individual') }}" class="mx-2">
        إضافة كتاب شكر فردي
    </a>
@endcan

@can('hr-appreciation-create-collective')
    <a href="{{ route('hr.appreciation-letters.create.collective') }}" class="mx-2">
        إضافة كتاب شكر جماعي
    </a>
@endcan

{{-- العقوبات --}}
@can('hr-penalties-list')
    <a href="{{ route('hr.penalties.index') }}" class="mx-2">
        العقوبات
    </a>
@endcan

@can('hr-penalties-create')
    <a href="{{ route('hr.penalties.create') }}" class="mx-2">
        إضافة عقوبة
    </a>
@endcan

{{-- الوصف الوظيفي --}}
@can('hr-job-categories-index')
    <a href="{{ route('hr.job-categories.index') }}" class="mx-2">
        الوصف الوظيفي
    </a>
@endcan

{{-- أوامر التصويب --}}
@can('hr-correction-orders-index')
    <a href="{{ route('hr.correction-orders.index') }}" class="mx-2">
        أوامر التصويب
    </a>
@endcan

{{-- تصحيح بيانات الموظفين --}}
@can('hr-employee-data-correction-index')
    <a href="{{ route('hr.employee-data-correction.index') }}" class="mx-2">
        تصحيح البيانات
    </a>
@endcan

{{-- مراقبة Jobs وإعادة الحساب --}}
@can('hr-monitor-recalculation')
    <a href="{{ route('hr.monitor.recalculation') }}" class="mx-2">
        مراقبة Jobs
    </a>
@endcan

{{-- إعدادات الـ HR --}}
@can('hr-settings-edit')
    <a href="{{ route('hr.settings.edit') }}" class="mx-2">
        الإعدادات
    </a>
@endcan
