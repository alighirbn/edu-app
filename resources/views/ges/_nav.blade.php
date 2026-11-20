{{-- شريط أقسام التعليم العام والملاك + رسائل الجلسة --}}
<div class="mb-6 flex flex-wrap gap-2">
    @php
        $links = [
            ['ges.index', 'dashboard-ges', 'الرئيسية', 'ges.index'],
            ['ges.movements.index', 'ges-movements-index', 'أوامر النقل والتكليف والتنسيب', 'ges.movements.*'],
            ['ges.positions.index', 'ges-positions-index', 'تكليف الإدارة والمعاونين', 'ges.positions.*'],
            ['ges.facility', 'ges-facility', 'ملاك جهة', 'ges.facility'],
            ['ges.facility-correction', 'ges-facility-correction', 'تصحيح الملاك جماعياً', 'ges.facility-correction*'],
        ];
    @endphp
    @foreach ($links as [$name, $perm, $label, $pattern])
        @can($perm)
            <a href="{{ route($name) }}"
                class="inline-flex items-center px-4 py-2 rounded-md font-semibold text-xs transition
                {{ request()->routeIs($pattern) ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-50' }}">
                {{ $label }}
            </a>
        @endcan
    @endforeach
</div>

@if (session('success'))
    <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
        <ul class="list-disc list-inside">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
