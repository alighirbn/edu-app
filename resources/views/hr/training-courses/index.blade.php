<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                إدارة الدورات التدريبية
            </h2>
            <a href="{{ route('hr.training-courses.create') }}"
               class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                + إضافة دورة جديدة
            </a>
        </div>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-[98%] mx-auto sm:px-6 lg:px-8">

            {{-- رسائل النجاح والخطأ --}}
            @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
            @endif

            @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                {{ session('error') }}
            </div>
            @endif

            {{-- فلاتر --}}
            <div class="bg-white rounded-lg shadow mb-6 p-4">
                <div class="flex items-center gap-2">
                     <x-hr-dashboard-button />
                    <span class="text-sm font-medium text-gray-700">عرض:</span>
                    <a href="?status=all"
                       class="px-4 py-2 rounded-md text-sm {{ $status === 'all' ? 'bg-purple-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                        الكل
                    </a>
                    <a href="?status=active"
                       class="px-4 py-2 rounded-md text-sm {{ $status === 'active' ? 'bg-purple-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                        نشطة
                    </a>
                    <a href="?status=inactive"
                       class="px-4 py-2 rounded-md text-sm {{ $status === 'inactive' ? 'bg-purple-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                        غير نشطة
                    </a>
                    <a href="?status=completed"
                       class="px-4 py-2 rounded-md text-sm {{ $status === 'completed' ? 'bg-purple-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                        منتهية
                    </a>
                </div>
            </div>
            {{-- إحصائيات سريعة --}}
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="text-sm text-gray-600">الإجمالي</div>
                    <div class="text-2xl font-bold text-gray-800">{{ $stats['total'] }}</div>
                </div>
                <div class="bg-green-50 rounded-lg shadow p-4">
                    <div class="text-sm text-green-800">نشطة</div>
                    <div class="text-2xl font-bold text-green-600">{{ $stats['active'] }}</div>
                </div>
                <div class="bg-gray-50 rounded-lg shadow p-4">
                    <div class="text-sm text-gray-800">غير نشطة</div>
                    <div class="text-2xl font-bold text-gray-600">{{ $stats['inactive'] }}</div>
                </div>
                <div class="bg-blue-50 rounded-lg shadow p-4">
                    <div class="text-sm text-blue-800">منتهية</div>
                    <div class="text-2xl font-bold text-blue-600">{{ $stats['completed'] }}</div>
                </div>
            </div>

            {{-- جدول الدورات --}}
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="px-6 py-4 border-b bg-gray-800">
                    <h5 class="font-semibold text-white">قائمة الدورات التدريبية</h5>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">#</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">اسم الدورة</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">رمز الدورة</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الجهة المانحة</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">المدة</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">التواريخ</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">المسجلين</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الحالة</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($courses as $course)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 text-gray-900">{{ $course->id }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-gray-900">{{ $course->course_name }}</div>
                                    @if($course->description)
                                        <div class="text-xs text-gray-500 mt-1">{{ Str::limit($course->description, 50) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded text-xs font-mono">
                                        {{ $course->course_code }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-gray-600">
                                    {{ $course->provider ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if($course->duration_hours)
                                        <span class="text-sm font-semibold">{{ $course->duration_hours }}</span>
                                        <span class="text-xs text-gray-500">ساعة</span>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($course->start_date)
                                        <div class="text-xs">
                                            <span class="text-gray-600">من:</span>
                                            <span class="font-semibold">{{ $course->start_date->format('Y-m-d') }}</span>
                                        </div>
                                    @endif
                                    @if($course->end_date)
                                        <div class="text-xs">
                                            <span class="text-gray-600">إلى:</span>
                                            <span class="font-semibold">{{ $course->end_date->format('Y-m-d') }}</span>
                                        </div>
                                    @endif
                                    @if(!$course->start_date && !$course->end_date)
                                        <span class="text-gray-400 text-xs">غير محدد</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-blue-100 text-blue-800 font-bold text-sm">
                                        {{ $course->enrolled_count }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @if($course->status === 'active')
                                        <span class="px-2 py-1 rounded-full text-xs bg-green-100 text-green-800 font-semibold">نشطة</span>
                                    @elseif($course->status === 'inactive')
                                        <span class="px-2 py-1 rounded-full text-xs bg-gray-100 text-gray-800 font-semibold">غير نشطة</span>
                                    @else
                                        <span class="px-2 py-1 rounded-full text-xs bg-blue-100 text-blue-800 font-semibold">منتهية</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('hr.training-courses.show', $course->id) }}"
                                           class="inline-flex items-center px-3 py-1.5 rounded-md text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700"
                                           title="عرض الدورة وموظفيها">
                                            عرض
                                        </a>
                                        <a href="{{ route('hr.training-courses.edit', $course->id) }}"
                                           class="inline-flex items-center px-3 py-1.5 rounded-md text-sm font-semibold text-white bg-yellow-500 hover:bg-yellow-600"
                                           title="تعديل الدورة والموظفين">
                                            تعديل
                                        </a>
                                        <form action="{{ route('hr.training-courses.destroy', $course->id) }}"
                                              method="POST"
                                              class="inline"
                                              onsubmit="return confirm('هل أنت متأكد من حذف هذه الدورة؟{{ $course->enrolled_count ? ' سينحذف معها تسجيل ' . $course->enrolled_count . ' موظف، ومن ما عنده دورة ثانية بدرجته الحالية يصير غير مستحق للترفيع.' : '' }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="inline-flex items-center px-3 py-1.5 rounded-md text-sm font-semibold text-white bg-red-600 hover:bg-red-700"
                                                    title="حذف">
                                                حذف
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                                    لا توجد دورات تدريبية
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-4 border-t">
                    {{ $courses->links() }}
                </div>
            </div>

        </div>
    </div>

</x-app-layout>
