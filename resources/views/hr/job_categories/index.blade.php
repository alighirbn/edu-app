<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('الفئات الوظيفية') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div
                    class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded flex items-center justify-between">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7">
                            </path>
                        </svg>
                        <span>{{ session('success') }}</span>
                    </div>
                </div>
            @endif

            {{-- زر الإضافة --}}
            <div class="mb-6 flex items-center justify-between">
                <a href="{{ route('hr.job-categories.create') }}"
                    class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 border border-transparent rounded-lg font-semibold text-sm text-white uppercase tracking-widest hover:from-blue-700 hover:to-indigo-700 transition shadow-lg">
                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    {{ __('إضافة فئة جديدة') }}
                </a>

                <div class="text-sm text-gray-600">
                    <span class="font-semibold">{{ $categories->total() }}</span> فئة إجمالي
                </div>
            </div>

            {{-- البطاقات --}}
            @if ($categories->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($categories as $category)
                        <div
                            class="bg-white overflow-hidden shadow-lg rounded-lg hover:shadow-xl transition-shadow duration-300 border border-gray-200">
                            {{-- الهيدر --}}
                            <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-4">
                                <div class="flex items-center justify-between">
                                    <h3 class="text-lg font-bold text-white">
                                        {{ $category->category_name }}
                                    </h3>
                                    @if ($category->is_active)
                                        <span
                                            class="px-2 py-1 bg-green-400 bg-opacity-90 text-green-900 text-xs font-semibold rounded-full">
                                            نشط
                                        </span>
                                    @else
                                        <span
                                            class="px-2 py-1 bg-red-400 bg-opacity-90 text-red-900 text-xs font-semibold rounded-full">
                                            غير نشط
                                        </span>
                                    @endif
                                </div>
                                @if ($category->category_name_en)
                                    <p class="text-blue-100 text-sm mt-1">{{ $category->category_name_en }}</p>
                                @endif
                            </div>

                            {{-- المحتوى --}}
                            <div class="p-6">
                                @if ($category->description)
                                    <p class="text-gray-600 text-sm mb-4 line-clamp-2">
                                        {{ $category->description }}
                                    </p>
                                @endif

                                <div class="flex items-center justify-between mb-4">
                                    <div class="flex items-center text-gray-700">
                                        <svg class="w-5 h-5 text-blue-600 ml-2" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                            </path>
                                        </svg>
                                        <span
                                            class="text-lg font-bold text-blue-600">{{ $category->job_titles_count }}</span>
                                        <span class="text-sm text-gray-600 mr-1">مسمى وظيفي</span>
                                    </div>

                                    <div class="text-xs text-gray-500">
                                        <svg class="w-4 h-4 inline ml-1" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        {{ $category->created_at->diffForHumans() }}
                                    </div>
                                </div>

                                {{-- الأزرار --}}
                                <div class="flex gap-2 pt-4 border-t border-gray-200">
                                    <a href="{{ route('hr.job-categories.show', $category->id) }}"
                                        class="flex-1 inline-flex items-center justify-center px-4 py-2 bg-blue-50 border border-blue-200 rounded-md font-semibold text-xs text-blue-700 uppercase tracking-widest hover:bg-blue-100 transition">
                                        <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z">
                                            </path>
                                        </svg>
                                        عرض
                                    </a>

                                    <a href="{{ route('hr.job-categories.edit', $category->id) }}"
                                        class="flex-1 inline-flex items-center justify-center px-4 py-2 bg-indigo-50 border border-indigo-200 rounded-md font-semibold text-xs text-indigo-700 uppercase tracking-widest hover:bg-indigo-100 transition">
                                        <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                            </path>
                                        </svg>
                                        تعديل
                                    </a>

                                    <form method="POST"
                                        action="{{ route('hr.job-categories.destroy', $category->id) }}"
                                        onsubmit="return confirm('هل أنت متأكد من حذف هذه الفئة؟ سيتم حذف جميع المسميات والقواعد المرتبطة بها!');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="inline-flex items-center justify-center px-4 py-2 bg-red-50 border border-red-200 rounded-md font-semibold text-xs text-red-700 uppercase tracking-widest hover:bg-red-100 transition">
                                            <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                </path>
                                            </svg>
                                            حذف
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-6">
                    {{ $categories->links() }}
                </div>
            @else
                <div class="bg-white rounded-lg shadow-sm p-12">
                    <div class="text-center">
                        <svg class="mx-auto h-16 w-16 text-gray-400" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                            </path>
                        </svg>
                        <h3 class="mt-4 text-lg font-medium text-gray-900">لا توجد فئات وظيفية</h3>
                        <p class="mt-2 text-sm text-gray-500">ابدأ بإضافة فئة جديدة مع مسمياتها الوظيفية</p>
                        <div class="mt-6">
                            <a href="{{ route('hr.job-categories.create') }}"
                                class="inline-flex items-center px-6 py-3 bg-blue-600 border border-transparent rounded-md font-semibold text-sm text-white uppercase tracking-widest hover:bg-blue-700 transition">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4v16m8-8H4"></path>
                                </svg>
                                إضافة فئة جديدة
                            </a>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
