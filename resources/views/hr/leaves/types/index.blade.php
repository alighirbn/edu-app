<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('أنواع الإجازات') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded">
                    {{ session('success') }}
                </div>
            @endif

            <div class="mb-4 flex justify-between items-center">
                <a href="{{ route('hr.leaves.index') }}" class="text-blue-600 hover:text-blue-900">
                    ← العودة إلى إدارة الإجازات
                </a>

                <a href="{{ route('hr.leaves.types.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                    <i class="fas fa-plus ml-2"></i> إضافة نوع إجازة
                </a>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if ($types->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-2 text-xs font-medium text-gray-500 uppercase">#</th>
                                        <th class="px-4 py-2 text-xs font-medium text-gray-500 uppercase">الاسم</th>
                                        <th class="px-4 py-2 text-xs font-medium text-gray-500 uppercase">التأثير على
                                            الخدمة</th>
                                        <th class="px-4 py-2 text-xs font-medium text-gray-500 uppercase">الحالة</th>
                                        <th class="px-4 py-2 text-xs font-medium text-gray-500 uppercase">الوصف</th>
                                        <th class="px-4 py-2 text-xs font-medium text-gray-500 uppercase">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($types as $type)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-4 py-2 text-sm">{{ $type->id }}</td>
                                            <td class="px-4 py-2 text-sm">
                                                {{ $type->name }}
                                                @if ($type->name_en)
                                                    <br><span class="text-xs text-gray-500">{{ $type->name_en }}</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-2 text-sm">
                                                @php
                                                    $effectLabel = match ($type->affects_service) {
                                                        'allowance' => 'تؤثر على العلاوة',
                                                        'promotion' => 'تؤثر على الترفيع',
                                                        'both' => 'تؤثر على العلاوة والترفيع',
                                                        default => 'لا تؤثر على الخدمة',
                                                    };
                                                @endphp
                                                {{ $effectLabel }}
                                                @unless ($type->appreciation_credit)
                                                    <br><span class="text-xs text-amber-700">كتب الشكر خلالها بدون قدم</span>
                                                @endunless
                                            </td>
                                            <td class="px-4 py-2 text-sm">
                                                @if ($type->is_active)
                                                    <span
                                                        class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800">
                                                        فعّال
                                                    </span>
                                                @else
                                                    <span
                                                        class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800">
                                                        غير فعّال
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-2 text-sm">
                                                {{ $type->description ?? '-' }}
                                            </td>
                                            <td class="px-4 py-2 text-sm">
                                                <a href="{{ route('hr.leaves.types.edit', $type->id) }}"
                                                    class="text-blue-600 hover:text-blue-900">
                                                    تعديل
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4">
                            {{ $types->links() }}
                        </div>
                    @else
                        <p class="text-center text-gray-500 text-sm py-4">
                            لا توجد أنواع إجازات مُسجلة حالياً.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
