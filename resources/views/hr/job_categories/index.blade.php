<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            فئات العناوين الوظيفية
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="flex gap-2 p-6 mb-6 ">
                <x-hr-dashboard-button class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition" />
                <a href="{{ route('hr.job-categories.create') }}"
                    class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                    + إضافة فئة جديدة
                </a>

            </div>
            {{-- تنبيهات النجاح و الأخطاء --}}
            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
                    {{ session('error') }}
                </div>
            @endif

            {{-- بانر علوي --}}
            <div
                class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <div class="flex justify-between items-center mb-3">
                    <div>
                        <h3 class="text-lg font-semibold mb-2 flex items-center">
                            <svg class="w-6 h-6 mr-2 text-blue-600" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10">
                                </path>
                            </svg>
                            فئات العناوين الوظيفية
                        </h3>
                        <p class="text-sm text-gray-700">
                            إدارة الفئات الوظيفية (تعليمي، إداري، قانوني...) وربط العناوين الوظيفية بكل فئة ومتابعة
                            تسلسل العناوين داخل الفئة.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2 text-xs">
                    <span class="px-3 py-1 rounded-full bg-blue-100 text-blue-800 font-semibold">إجمالي:
                        {{ $categories->total() }}</span>
                    <span class="px-3 py-1 rounded-full bg-green-100 text-green-800 font-semibold">النشطة:
                        {{ $categories->where('is_active', true)->count() }}</span>
                    <span class="px-3 py-1 rounded-full bg-yellow-100 text-yellow-800 font-semibold">المسميات:
                        {{ $categories->sum('job_titles_count') }}</span>
                </div>
            </div>

            {{-- قائمة الفئات --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4 pb-4 border-b">
                        <h3 class="text-lg font-semibold">
                            قائمة الفئات ({{ $categories->total() }})
                        </h3>
                        <input type="text" id="searchInput"
                            class="px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500"
                            placeholder="بحث...">
                    </div>

                    @if ($categories->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200" id="categoriesTable">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">#
                                        </th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">اسم
                                            الفئة</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            الاسم بالإنجليزي</th>
                                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">
                                            الوصف</th>
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">
                                            المسميات</th>
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">
                                            الحالة</th>
                                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">
                                            الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($categories as $index => $category)
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="px-4 py-3 text-sm text-gray-500">
                                                {{ $categories->firstItem() + $index }}
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex items-center">
                                                    <div
                                                        class="flex-shrink-0 h-10 w-10 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 flex items-center justify-center">
                                                        <svg class="w-5 h-5 text-white" fill="none"
                                                            stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10">
                                                            </path>
                                                        </svg>
                                                    </div>
                                                    <div class="mr-3">
                                                        <div class="font-semibold text-gray-900">
                                                            {{ $category->category_name }}</div>
                                                        <div class="text-xs text-gray-500">
                                                            {{ $category->created_at->format('Y-m-d') }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-500" dir="ltr">
                                                {{ $category->category_name_en ?? '-' }}
                                            </td>
                                            <td class="px-4 py-3 text-sm text-gray-600">
                                                <div class="truncate max-w-xs">
                                                    {{ $category->description ?? 'لا يوجد وصف' }}
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <span
                                                    class="px-3 py-1 rounded-full text-sm font-semibold bg-blue-100 text-blue-800">
                                                    {{ $category->job_titles_count }}
                                                </span>
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                @if ($category->is_active)
                                                    <span
                                                        class="px-3 py-1 rounded-full text-sm font-semibold bg-green-100 text-green-800">
                                                        نشط
                                                    </span>
                                                @else
                                                    <span
                                                        class="px-3 py-1 rounded-full text-sm font-semibold bg-gray-100 text-gray-800">
                                                        غير نشط
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <div class="flex justify-center gap-2">
                                                    <a href="{{ route('hr.job-categories.show', $category->id) }}"
                                                        class="px-3 py-1 text-sm bg-blue-100 text-blue-700 rounded hover:bg-blue-200 transition"
                                                        title="عرض">
                                                        عرض
                                                    </a>
                                                    <a href="{{ route('hr.job-categories.edit', $category->id) }}"
                                                        class="px-3 py-1 text-sm bg-green-100 text-green-700 rounded hover:bg-green-200 transition"
                                                        title="تعديل">
                                                        تعديل
                                                    </a>
                                                    <button type="button"
                                                        class="px-3 py-1 text-sm bg-red-100 text-red-700 rounded hover:bg-red-200 transition"
                                                        onclick="openDeleteModal({{ $category->id }}, '{{ $category->category_name }}', {{ $category->job_titles_count }})"
                                                        title="حذف">
                                                        حذف
                                                    </button>
                                                </div>

                                                {{-- Delete Modal --}}
                                                <div id="deleteModal{{ $category->id }}"
                                                    class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
                                                    <div
                                                        class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                                                        <div class="mt-3">
                                                            <div
                                                                class="flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mx-auto">
                                                                <svg class="h-6 w-6 text-red-600" fill="none"
                                                                    stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                                        stroke-width="2"
                                                                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                                                                    </path>
                                                                </svg>
                                                            </div>
                                                            <h3
                                                                class="text-lg font-medium text-gray-900 text-center mt-4 mb-2">
                                                                تأكيد الحذف</h3>
                                                            <p class="text-sm text-gray-500 text-center mb-4">
                                                                سيتم حذف الفئة
                                                                "<strong>{{ $category->category_name }}</strong>"
                                                                و <strong>{{ $category->job_titles_count }}</strong>
                                                                مسمى وظيفي مرتبط
                                                            </p>
                                                            <div
                                                                class="bg-yellow-50 border border-yellow-200 text-yellow-800 px-4 py-3 rounded text-sm mb-4">
                                                                هذه العملية لا يمكن التراجع عنها!
                                                            </div>
                                                            <div class="flex gap-3 justify-center">
                                                                <button onclick="closeDeleteModal({{ $category->id }})"
                                                                    class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400 transition">
                                                                    إلغاء
                                                                </button>
                                                                <form
                                                                    action="{{ route('hr.job-categories.destroy', $category->id) }}"
                                                                    method="POST" class="inline">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button type="submit"
                                                                        class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 transition">
                                                                        نعم، احذف
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Pagination --}}
                        @if ($categories->hasPages())
                            <div class="mt-4 pt-4 border-t">
                                <div class="flex justify-between items-center">
                                    <div class="text-sm text-gray-700">
                                        عرض {{ $categories->firstItem() }} - {{ $categories->lastItem() }} من
                                        {{ $categories->total() }}
                                    </div>
                                    <div>
                                        {{ $categories->links() }}
                                    </div>
                                </div>
                            </div>
                        @endif
                    @else
                        <div class="text-center py-12">
                            <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4">
                                </path>
                            </svg>
                            <h5 class="text-lg font-semibold text-gray-700 mb-2">لا توجد فئات وظيفية</h5>
                            <p class="text-gray-500 mb-4">ابدأ بإضافة أول فئة وظيفية</p>
                            <a href="{{ route('hr.job-categories.create') }}"
                                class="inline-block px-6 py-3 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                                + إضافة فئة جديدة
                            </a>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>

    <script>
        // البحث في الجدول
        const searchInput = document.getElementById('searchInput');
        const table = document.getElementById('categoriesTable');

        if (searchInput && table) {
            searchInput.addEventListener('keyup', function() {
                const filter = this.value.toLowerCase();
                const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

                Array.from(rows).forEach(function(row) {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(filter) ? '' : 'none';
                });
            });
        }

        // فتح مودال الحذف
        function openDeleteModal(id, name, count) {
            document.getElementById('deleteModal' + id).classList.remove('hidden');
        }

        // إغلاق مودال الحذف
        function closeDeleteModal(id) {
            document.getElementById('deleteModal' + id).classList.add('hidden');
        }

        // إغلاق المودال عند الضغط خارجه
        window.onclick = function(event) {
            if (event.target.classList.contains('fixed')) {
                event.target.classList.add('hidden');
            }
        }

        // تلاشي رسالة النجاح بعد 5 ثواني
        document.addEventListener('DOMContentLoaded', function() {
            const successAlert = document.querySelector('.bg-green-100');
            const errorAlert = document.querySelector('.bg-red-100');

            [successAlert, errorAlert].forEach(alert => {
                if (alert) {
                    setTimeout(function() {
                        alert.style.opacity = '0';
                        alert.style.transition = 'opacity 0.5s';
                        setTimeout(function() {
                            alert.remove();
                        }, 500);
                    }, 5000);
                }
            });
        });
    </script>
</x-app-layout>
