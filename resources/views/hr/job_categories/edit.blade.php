<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            تعديل الفئة الوظيفية
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- بانر علوي --}}
            <div class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <div class="flex justify-between items-center mb-3">
                    <div>
                        <h3 class="text-lg font-semibold mb-2 flex items-center">
                            <svg class="w-6 h-6 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                </path>
                            </svg>
                            تعديل الفئة الوظيفية
                        </h3>
                        <p class="text-sm text-gray-700">
                            تحديث معلومات الفئة: {{ $category->category_name }}
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('hr.job-categories.show', $category->id) }}"
                           class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                            رجوع
                        </a>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2 text-xs">
                    <span class="px-3 py-1 rounded-full bg-blue-100 text-blue-800 font-semibold">المسميات: {{ $category->jobTitles->count() }}</span>
                    <span class="px-3 py-1 rounded-full bg-green-100 text-green-800 font-semibold">القواعد: {{ \App\Models\HR\JobTitleRule::where('job_category_id', $category->id)->count() }}</span>
                    @if ($category->is_active)
                        <span class="px-3 py-1 rounded-full bg-green-100 text-green-800 font-semibold">نشط</span>
                    @else
                        <span class="px-3 py-1 rounded-full bg-red-100 text-red-800 font-semibold">غير نشط</span>
                    @endif
                </div>
            </div>

            {{-- رسائل الأخطاء --}}
            @if ($errors->any())
                <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
                    <div class="flex items-start">
                        <svg class="w-6 h-6 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <div>
                            <h6 class="font-semibold mb-2">يوجد أخطاء في النموذج:</h6>
                            <ul class="list-disc list-inside">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            <form action="{{ route('hr.job-categories.update', $category->id) }}" method="POST" id="editCategoryForm">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    {{-- معلومات الفئة الأساسية --}}
                    <div class="lg:col-span-2 space-y-6">
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="text-lg font-semibold text-gray-900 mb-6 pb-4 border-b">المعلومات الأساسية</h3>

                                {{-- اسم الفئة بالعربي --}}
                                <div class="mb-4">
                                    <label for="category_name" class="block text-sm font-medium text-gray-700 mb-2">
                                        اسم الفئة (بالعربي)
                                        <span class="text-red-600">*</span>
                                    </label>
                                    <input type="text"
                                        class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500 @error('category_name') border-red-500 @enderror"
                                        id="category_name" name="category_name"
                                        value="{{ old('category_name', $category->category_name) }}"
                                        placeholder="مثال: قانوني، تدريسي، طبي" required>
                                    @error('category_name')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                    <p class="mt-1 text-sm text-gray-500">
                                        سيتم تحديث هذا الاسم في جميع المسميات والقواعد المرتبطة
                                    </p>
                                </div>

                                {{-- اسم الفئة بالإنجليزي --}}
                                <div class="mb-4">
                                    <label for="category_name_en" class="block text-sm font-medium text-gray-700 mb-2">
                                        اسم الفئة (بالإنجليزي)
                                        <span class="text-gray-500 text-xs">(اختياري)</span>
                                    </label>
                                    <input type="text"
                                        class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500 @error('category_name_en') border-red-500 @enderror"
                                        id="category_name_en" name="category_name_en"
                                        value="{{ old('category_name_en', $category->category_name_en) }}"
                                        placeholder="Example: Legal, Teaching, Medical" dir="ltr">
                                    @error('category_name_en')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- الوصف --}}
                                <div class="mb-4">
                                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                                        الوصف
                                        <span class="text-gray-500 text-xs">(اختياري)</span>
                                    </label>
                                    <textarea
                                        class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500 @error('description') border-red-500 @enderror"
                                        id="description" name="description" rows="4"
                                        placeholder="أدخل وصفاً تفصيلياً للفئة الوظيفية...">{{ old('description', $category->description) }}</textarea>
                                    @error('description')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- ترتيب العرض --}}
                                <div class="mb-4">
                                    <label for="sort_order" class="block text-sm font-medium text-gray-700 mb-2">
                                        ترتيب العرض
                                        <span class="text-gray-500 text-xs">(اختياري)</span>
                                    </label>
                                    <input type="number"
                                        class="w-full px-4 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500 @error('sort_order') border-red-500 @enderror"
                                        id="sort_order" name="sort_order"
                                        value="{{ old('sort_order', $category->sort_order) }}" min="1"
                                        placeholder="1, 2, 3...">
                                    @error('sort_order')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                    <p class="mt-1 text-sm text-gray-500">
                                        الأرقام الأصغر تظهر أولاً في القوائم
                                    </p>
                                </div>

                                {{-- الحالة --}}
                                <div class="mb-0">
                                    <label class="block text-sm font-medium text-gray-700 mb-3">الحالة</label>
                                    <div class="flex items-center">
                                        <input type="checkbox" id="is_active" name="is_active" value="1"
                                            {{ old('is_active', $category->is_active) ? 'checked' : '' }}
                                            class="w-12 h-6 bg-gray-200 rounded-full appearance-none cursor-pointer transition-colors relative
                                                   checked:bg-green-500 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2
                                                   before:content-[''] before:absolute before:w-5 before:h-5 before:rounded-full before:bg-white
                                                   before:top-0.5 before:right-0.5 before:transition-transform checked:before:translate-x-6">
                                        <label for="is_active" class="mr-3 cursor-pointer">
                                            <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">نشط</span>
                                            <span class="text-sm text-gray-600 mr-2">الفئة متاحة للاستخدام</span>
                                        </label>
                                    </div>
                                    <p class="mt-2 text-sm text-yellow-700 bg-yellow-50 px-3 py-2 rounded">
                                        إلغاء التفعيل سيؤثر على جميع المسميات المرتبطة
                                    </p>
                                </div>

                                {{-- عنوان تدريسي --}}
                                <div class="mt-4">
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" name="is_teaching" value="1"
                                            {{ old('is_teaching', $category->is_teaching) ? 'checked' : '' }}
                                            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                        <span class="text-sm font-medium text-gray-700">عنوان تدريسي (معلم...)</span>
                                    </label>
                                    <p class="mt-1 text-xs text-gray-500">
                                        العناوين التدريسية ما تخضع لقاعدة مطابقة الشهادة وسنوات الخدمة بحد الترفيع؛ القاعدة للعناوين الإدارية بس.
                                        التغيير يعيد حساب موظفي عناوين الفئة.
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- أزرار الحفظ --}}
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <div class="flex justify-between items-center">
                                    <div class="flex gap-3">
                                        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                                            حفظ التعديلات
                                        </button>
                                        <a href="{{ route('hr.job-categories.show', $category->id) }}"
                                           class="px-6 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400 transition">
                                            إلغاء
                                        </a>
                                    </div>
                                    <button type="button"
                                            class="px-4 py-2 bg-red-100 text-red-700 rounded hover:bg-red-200 transition"
                                            onclick="openDeleteModal()">
                                        حذف الفئة
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- الإحصائيات والمعلومات الجانبية --}}
                    <div class="space-y-6">
                        {{-- إحصائيات الفئة --}}
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="bg-gradient-to-r from-blue-500 to-blue-600 text-white p-4">
                                <h6 class="font-semibold">إحصائيات الفئة</h6>
                            </div>
                            <div class="p-4 space-y-3">
                                <div class="flex justify-between items-center pb-3 border-b">
                                    <span class="text-sm text-gray-600">عدد المسميات</span>
                                    <span class="px-3 py-1 bg-blue-100 text-blue-800 rounded-full text-sm font-semibold">
                                        {{ $category->jobTitles->count() }}
                                    </span>
                                </div>

                                <div class="flex justify-between items-center pb-3 border-b">
                                    <span class="text-sm text-gray-600">عدد القواعد</span>
                                    <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-sm font-semibold">
                                        {{ \App\Models\HR\JobTitleRule::where('job_category_id', $category->id)->count() }}
                                    </span>
                                </div>

                                <div class="flex justify-between items-center pb-3 border-b">
                                    <span class="text-sm text-gray-600">عدد الموظفين</span>
                                    <span class="px-3 py-1 bg-purple-100 text-purple-800 rounded-full text-sm font-semibold">
                                        {{ $category->jobTitles->sum(function ($title) {
                                            return \App\Models\Basic\Employee\Employee::where('job_title_id', $title->id)->count();
                                        }) }}
                                    </span>
                                </div>

                                <div class="flex justify-between items-center">
                                    <span class="text-sm text-gray-600">تاريخ الإنشاء</span>
                                    <span class="text-sm text-gray-900">{{ $category->created_at->format('Y-m-d') }}</span>
                                </div>
                            </div>
                        </div>

                        {{-- المسميات المرتبطة --}}
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-4 border-b">
                                <h6 class="font-semibold text-gray-900">المسميات المرتبطة ({{ $category->jobTitles->count() }})</h6>
                            </div>
                            <div>
                                @if ($category->jobTitles->count() > 0)
                                    <div class="divide-y">
                                        @foreach ($category->jobTitles->sortByDesc('job_grade_id') as $title)
                                            <div class="p-3 hover:bg-gray-50 transition">
                                                <div class="flex justify-between items-center">
                                                    <span class="text-sm text-gray-900">{{ $title->job_title }}</span>
                                                    <span class="px-2 py-1 bg-gray-100 text-gray-700 rounded text-xs">
                                                        درجة {{ $title->job_grade_id }}
                                                    </span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="p-6 text-center text-gray-500">
                                        <svg class="mx-auto h-12 w-12 text-gray-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path>
                                        </svg>
                                        <p class="text-sm">لا توجد مسميات مرتبطة</p>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- تنبيهات --}}
                        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-lg">
                            <h6 class="text-yellow-800 font-semibold mb-3 flex items-center">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                                    </path>
                                </svg>
                                تنبيهات مهمة
                            </h6>
                            <ul class="text-sm text-yellow-700 space-y-2">
                                <li>• تغيير اسم الفئة سيؤثر على جميع السجلات المرتبطة</li>
                                <li>• تعطيل الفئة سيمنع استخدامها في العمليات الجديدة</li>
                                <li>• حذف الفئة سيحذف جميع المسميات والقواعد المرتبطة</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </form>

            {{-- Delete Confirmation Modal --}}
            <div id="deleteCategoryModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
                <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
                    <div class="mt-3">
                        <div class="flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mx-auto">
                            <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                                </path>
                            </svg>
                        </div>
                        <h3 class="text-lg font-medium text-gray-900 text-center mt-4 mb-2">تأكيد الحذف</h3>
                        <p class="text-sm text-gray-500 text-center mb-4">
                            سيتم حذف الفئة "<strong>{{ $category->category_name }}</strong>"
                            و <strong>{{ $category->jobTitles->count() }}</strong> مسمى وظيفي
                            و <strong>{{ \App\Models\HR\JobTitleRule::where('job_category_id', $category->id)->count() }}</strong> قاعدة
                        </p>
                        @if ($category->jobTitles->count() > 0)
                            <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 px-4 py-3 rounded text-sm mb-4">
                                <strong>تحذير:</strong> هذه العملية لا يمكن التراجع عنها!
                            </div>
                        @endif
                        <div class="flex gap-3 justify-center">
                            <button onclick="closeDeleteModal()"
                                    class="px-4 py-2 bg-gray-300 text-gray-700 rounded hover:bg-gray-400 transition">
                                إلغاء
                            </button>
                            <form action="{{ route('hr.job-categories.destroy', $category->id) }}" method="POST" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 transition">
                                    نعم، احذف الفئة
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        // تأكيد قبل الحفظ إذا كان هناك تغيير في الاسم
        const form = document.getElementById('editCategoryForm');
        const originalName = '{{ $category->category_name }}';
        const nameInput = document.getElementById('category_name');

        form.addEventListener('submit', function(e) {
            if (nameInput.value !== originalName) {
                if (!confirm('تم تغيير اسم الفئة من "' + originalName + '" إلى "' + nameInput.value +
                        '".\n\nسيتم تحديث جميع السجلات المرتبطة. هل تريد المتابعة؟')) {
                    e.preventDefault();
                }
            }
        });

        // فتح مودال الحذف
        function openDeleteModal() {
            document.getElementById('deleteCategoryModal').classList.remove('hidden');
        }

        // إغلاق مودال الحذف
        function closeDeleteModal() {
            document.getElementById('deleteCategoryModal').classList.add('hidden');
        }

        // إغلاق المودال عند الضغط خارجه
        window.onclick = function(event) {
            const modal = document.getElementById('deleteCategoryModal');
            if (event.target === modal) {
                closeDeleteModal();
            }
        }
    </script>

</x-app-layout>
