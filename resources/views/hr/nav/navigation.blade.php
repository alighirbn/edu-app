   <a href="{{ route('hr.dashboard') }}" class="mx-2">الرئيسية</a>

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
