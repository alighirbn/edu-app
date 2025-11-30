{{-- HR - Appreciation Letters --}}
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

{{-- HR - Penalties --}}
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

{{-- HR - Promotions / Allowances --}}
@can('hr-promotions-dashboard')
    <a href="{{ route('hr.promotions.dashboard') }}" class="mx-2">
        لوحة الترفيعات والعلاوات
    </a>
@endcan

@can('hr-promotions-eligible-allowance')
    <a href="{{ route('hr.promotions.eligible.allowance') }}" class="mx-2">
        مستحقي العلاوة
    </a>
@endcan

@can('hr-promotions-eligible-promotion')
    <a href="{{ route('hr.promotions.eligible.promotion') }}" class="mx-2">
        مستحقي الترفيع
    </a>
@endcan

{{-- HR - Academic Placement --}}
@can('hr-academic-placement')
    <a href="{{ route('hr.academic-placement.index') }}" class="mx-2">
        التسكين الأكاديمي
    </a>
@endcan

@can('hr-academic-rules')
    <a href="{{ route('hr.academic-placement.rules') }}" class="mx-2">
        قواعد التسكين
    </a>
@endcan
