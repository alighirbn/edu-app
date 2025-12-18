<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                تعديل دورة: {{ $course->course_name }}
            </h2>
            <a href="{{ route('hr.training-courses.index') }}"
               class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700">
                ← العودة للقائمة
            </a>
        </div>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white rounded-lg shadow-md overflow-hidden">
                <div class="px-6 py-4 bg-gray-800 border-b">
                    <h3 class="text-lg font-semibold text-white">تعديل معلومات الدورة التدريبية</h3>
                </div>

                <form action="{{ route('hr.training-courses.update', $course->id) }}" method="POST" class="p-6">
                    @csrf
                    @method('PUT')

                    {{-- اسم الدورة --}}
                    <div class="mb-6">
                        <label for="course_name" class="block text-sm font-medium text-gray-700 mb-2">
                            اسم الدورة <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               name="course_name"
                               id="course_name"
                               value="{{ old('course_name', $course->course_name) }}"
                               required
                               class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        @error('course_name')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- رمز الدورة --}}
                    <div class="mb-6">
                        <label for="course_code" class="block text-sm font-medium text-gray-700 mb-2">
                            رمز الدورة <span class="text-red-500">*</span>
                        </label>
                        <input type="text"
                               name="course_code"
                               id="course_code"
                               value="{{ old('course_code', $course->course_code) }}"
                               required
                               class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        @error('course_code')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- الوصف --}}
                    <div class="mb-6">
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                            وصف الدورة
                        </label>
                        <textarea name="description"
                                  id="description"
                                  rows="4"
                                  class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">{{ old('description', $course->description) }}</textarea>
                        @error('description')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- الجهة المانحة --}}
                    <div class="mb-6">
                        <label for="provider" class="block text-sm font-medium text-gray-700 mb-2">
                            الجهة المانحة
                        </label>
                        <input type="text"
                               name="provider"
                               id="provider"
                               value="{{ old('provider', $course->provider) }}"
                               class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        @error('provider')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- مدة الدورة --}}
                    <div class="mb-6">
                        <label for="duration_hours" class="block text-sm font-medium text-gray-700 mb-2">
                            مدة الدورة (بالساعات)
                        </label>
                        <input type="number"
                               name="duration_hours"
                               id="duration_hours"
                               min="1"
                               value="{{ old('duration_hours', $course->duration_hours) }}"
                               class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        @error('duration_hours')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        {{-- تاريخ البدء --}}
                        <div>
                            <label for="start_date" class="block text-sm font-medium text-gray-700 mb-2">
                                تاريخ البدء
                            </label>
                            <input type="date"
                                   name="start_date"
                                   id="start_date"
                                   value="{{ old('start_date', $course->start_date?->format('Y-m-d')) }}"
                                   class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            @error('start_date')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- تاريخ الانتهاء --}}
                        <div>
                            <label for="end_date" class="block text-sm font-medium text-gray-700 mb-2">
                                تاريخ الانتهاء
                            </label>
                            <input type="date"
                                   name="end_date"
                                   id="end_date"
                                   value="{{ old('end_date', $course->end_date?->format('Y-m-d')) }}"
                                   class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            @error('end_date')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- حالة الدورة --}}
                    <div class="mb-6">
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                            حالة الدورة <span class="text-red-500">*</span>
                        </label>
                        <select name="status"
                                id="status"
                                required
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="active" {{ old('status', $course->status) === 'active' ? 'selected' : '' }}>نشطة</option>
                            <option value="inactive" {{ old('status', $course->status) === 'inactive' ? 'selected' : '' }}>غير نشطة</option>
                            <option value="completed" {{ old('status', $course->status) === 'completed' ? 'selected' : '' }}>منتهية</option>
                        </select>
                        @error('status')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- معلومات إضافية --}}
                    <div class="bg-blue-50 border border-blue-200 rounded-md p-4 mb-6">
                        <div class="text-sm text-blue-800">
                            <strong>عدد الموظفين المسجلين:</strong> {{ $course->enrolled_count }} موظف
                        </div>
                    </div>

                    {{-- أزرار الحفظ --}}
                    <div class="flex items-center justify-end gap-3 pt-4 border-t">
                        <a href="{{ route('hr.training-courses.index') }}"
                           class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">
                            إلغاء
                        </a>
                        <button type="submit"
                                class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                            حفظ التعديلات
                        </button>
                    </div>

                </form>
            </div>

        </div>
    </div>

</x-app-layout>
