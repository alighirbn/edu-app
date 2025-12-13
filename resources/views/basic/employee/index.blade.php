<x-app-layout>
    <x-slot name="header">
        @include('basic.nav.navigation')
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    {{-- Success Message --}}
                    @if ($message = Session::get('success'))
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4"
                            role="alert">
                            <span class="block sm:inline">{{ $message }}</span>
                        </div>
                    @endif

                    {{-- Header with Actions --}}
                    <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
                        <h2 class="text-2xl font-bold text-gray-800">قائمة الموظفين</h2>

                        <div class="flex gap-2">
                            <a href="{{ route('employee.create') }}"
                                class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded inline-flex items-center">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4v16m8-8H4"></path>
                                </svg>
                                إضافة موظف جديد
                            </a>

                            <a href="{{ route('employee.download') }}"
                                class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded inline-flex items-center">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                </svg>
                                تصدير CSV
                            </a>
                        </div>
                    </div>

                    {{-- Search Form --}}
                    <div class="mb-6">
                        <form method="GET" action="{{ route('employee.index') }}" class="flex gap-2">
                            <div class="flex-1">
                                <input type="text" name="search" value="{{ request('search') }}"
                                    placeholder="بحث عن موظف (الاسم، رقم الوظيفة، اسم الأم، الهاتف، البريد الإلكتروني...)"
                                    class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            </div>
                            <button type="submit"
                                class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-lg">
                                بحث
                            </button>
                            @if (request('search'))
                                <a href="{{ route('employee.index') }}"
                                    class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-6 rounded-lg">
                                    مسح
                                </a>
                            @endif
                        </form>
                    </div>

                    {{-- Results Summary --}}
                    <div class="mb-4 text-sm text-gray-600">
                        عرض {{ $employees->firstItem() ?? 0 }} - {{ $employees->lastItem() ?? 0 }} من أصل
                        {{ $employees->total() }} موظف
                        @if (request('search'))
                            <span class="font-semibold">(تصفية بواسطة: "{{ request('search') }}")</span>
                        @endif
                    </div>

                    {{-- Table --}}
                    <div class="overflow-x-auto">
                        <table class="min-w-full bg-white border border-gray-300">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th
                                        class="px-4 py-3 border-b text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                        الإجراءات
                                    </th>
                                    <th
                                        class="px-4 py-3 border-b text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                        #
                                    </th>
                                    <th
                                        class="px-4 py-3 border-b text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                        رقم الوظيفة
                                    </th>
                                    <th
                                        class="px-4 py-3 border-b text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                        الاسم الكامل
                                    </th>
                                    <th
                                        class="px-4 py-3 border-b text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                        اسم الأم الكامل
                                    </th>
                                    <th
                                        class="px-4 py-3 border-b text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                        عنوان العمل
                                    </th>
                                    <th
                                        class="px-4 py-3 border-b text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                        العنوان الوظيفي
                                    </th>
                                    <th
                                        class="px-4 py-3 border-b text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">
                                        الحالة
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse($employees as $index => $employee)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 whitespace-nowrap text-sm">
                                            <div class="flex gap-2">
                                                <a href="{{ route('employee.show', $employee->url_address) }}"
                                                    class="text-blue-600 hover:text-blue-900" title="عرض">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z">
                                                        </path>
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z">
                                                        </path>
                                                    </svg>
                                                </a>

                                                @can('employee-show')
                                                    <a href="{{ route('employee.documents', $employee->url_address) }}"
                                                        class="text-indigo-600 hover:text-indigo-900" title="المستندات">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                                            </path>
                                                        </svg>
                                                    </a>
                                                @endcan

                                                <a href="{{ route('employee.edit', $employee->url_address) }}"
                                                    class="text-yellow-600 hover:text-yellow-900" title="تعديل">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                        viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                                        </path>
                                                    </svg>
                                                </a>

                                                <form action="{{ route('employee.destroy', $employee->url_address) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('هل أنت متأكد من حذف هذا الموظف؟');"
                                                    class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-600 hover:text-red-900"
                                                        title="حذف">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                            </path>
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">
                                            {{ $employees->firstItem() + $index }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">
                                            {{ $employee->job_number }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900">
                                            {{ $employee->full_name }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900">
                                            {{ $employee->mother_full_name }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900">
                                            {{ $employee->get_facility->facility_name ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900">
                                            {{ $employee->get_job_title->job_title ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-sm">
                                            <span
                                                class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                                                {{ $employee->get_employee_status ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                                                {{ $employee->get_employee_status->employee_status ?? '-' }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                                            @if (request('search'))
                                                لم يتم العثور على موظفين يطابقون معايير البحث.
                                            @else
                                                لا توجد بيانات موظفين متاحة.
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    <div class="mt-6">
                        {{ $employees->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
