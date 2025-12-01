{{-- HR - Appreciation Letters --}}
@can('hr-appreciation-list')
    <a href="{{ route('hr.appreciation-letters.index') }}" class="mx-2">كتب الشكر</a>
@endcan

@can('hr-appreciation-create-individual')
    <a href="{{ route('hr.appreciation-letters.create.individual') }}" class="mx-2">إضافة كتاب شكر فردي</a>
@endcan

@can('hr-appreciation-create-collective')
    <a href="{{ route('hr.appreciation-letters.create.collective') }}" class="mx-2">إضافة كتاب شكر جماعي</a>
@endcan

{{-- HR - Penalties --}}
@can('hr-penalties-list')
    <a href="{{ route('hr.penalties.index') }}" class="mx-2">العقوبات</a>
@endcan

@can('hr-penalties-create')
    <a href="{{ route('hr.penalties.create') }}" class="mx-2">إضافة عقوبة</a>
@endcan

{{-- HR - Promotions / Allowances --}}
@can('hr-promotions-dashboard')
    <a href="{{ route('hr.promotions.dashboard') }}" class="mx-2">لوحة الترفيعات والعلاوات</a>
@endcan

@can('hr-promotions-eligible-allowance')
    <a href="{{ route('hr.promotions.eligible.allowance') }}" class="mx-2">مستحقي العلاوة</a>
@endcan

@can('hr-promotions-eligible-promotion')
    <a href="{{ route('hr.promotions.eligible.promotion') }}" class="mx-2">مستحقي الترفيع</a>
@endcan

{{-- NEW: Process All Eligible --}}
@can('hr-promotions-process-eligible')
    <a href="{{ route('hr.promotions.process.eligible.form') }}" class="mx-2">معالجة المستحقين</a>
@endcan

{{-- HR - Administrative Orders (قوائم الأوامر الإدارية) --}}
@can('hr-administrative-orders-index')
    <a href="{{ route('hr.administrative-orders.index') }}" class="mx-2">الأوامر الإدارية</a>
@endcan

@can('hr-administrative-orders-allowances-create')
    <a href="{{ route('hr.administrative-orders.allowances.create') }}" class="mx-2">إنشاء قائمة علاوات</a>
@endcan

@can('hr-administrative-orders-promotions-create')
    <a href="{{ route('hr.administrative-orders.promotions.create') }}" class="mx-2">إنشاء قائمة ترفيعات</a>
@endcan
