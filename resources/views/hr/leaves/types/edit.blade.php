<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('تعديل نوع إجازة') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="mb-4">
                <a href="{{ route('hr.leaves.types.index') }}" class="text-blue-600 hover:text-blue-900">
                    ← العودة لقائمة الأنواع
                </a>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('hr.leaves.types.update', $type->id) }}">
                        @csrf
                        @method('PUT')

                        {{-- الاسم --}}
                        <div class="mb-4">
                            <label for="name" class="block text-sm font-medium text-gray-700">اسم النوع *</label>
                            <input type="text" id="name" name="name"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('name') border-red-500 @enderror"
                                value="{{ old('name', $type->name) }}" required>
                            @error('name')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- الاسم الإنجليزي --}}
                        <div class="mb-4">
                            <label for="name_en" class="block text-sm font-medium text-gray-700">الاسم بالإنجليزية
                                (اختياري)</label>
                            <input type="text" id="name_en" name="name_en"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('name_en') border-red-500 @enderror"
                                value="{{ old('name_en', $type->name_en) }}">
                            @error('name_en')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- التأثير على الخدمة --}}
                        <div class="mb-4">
                            <label for="affects_service" class="block text-sm font-medium text-gray-700">
                                التأثير على الخدمة *
                            </label>
                            <select id="affects_service" name="affects_service"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('affects_service') border-red-500 @enderror"
                                required>
                                <option value="none"
                                    {{ old('affects_service', $type->affects_service) == 'none' ? 'selected' : '' }}>
                                    لا تؤثر على الخدمة
                                </option>
                                <option value="allowance"
                                    {{ old('affects_service', $type->affects_service) == 'allowance' ? 'selected' : '' }}>
                                    تؤثر على العلاوة فقط
                                </option>
                                <option value="promotion"
                                    {{ old('affects_service', $type->affects_service) == 'promotion' ? 'selected' : '' }}>
                                    تؤثر على الترفيع فقط
                                </option>
                                <option value="both"
                                    {{ old('affects_service', $type->affects_service) == 'both' ? 'selected' : '' }}>
                                    تؤثر على العلاوة والترفيع
                                </option>
                            </select>
                            @error('affects_service')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- كتب الشكر خلال الإجازة --}}
                        <div class="mb-4">
                            <input type="hidden" name="appreciation_credit" value="0">
                            <label class="inline-flex items-center">
                                <input type="checkbox" name="appreciation_credit" value="1"
                                    class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500"
                                    {{ old('appreciation_credit', $type->appreciation_credit) ? 'checked' : '' }}>
                                <span class="mr-2 text-sm text-gray-700">كتب الشكر خلال الإجازة تمنح قدم</span>
                            </label>
                            <p class="mt-1 text-xs text-gray-500">
                                ألغِ التحديد لإجازات مثل المعين المتفرغ: الكتاب الصادر بين الانفكاك والمباشرة ما يقدّم العلاوة ولا الترفيع، بس يلغي العقوبات.
                            </p>
                        </div>

                        {{-- عدد الأشهر --}}
                        <div class="mb-4">
                            <label for="duration_months" class="block text-sm font-medium text-gray-700">
                                عدد الأشهر (اختياري)
                            </label>
                            <input type="number" id="duration_months" name="duration_months" min="1" max="120"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('duration_months') border-red-500 @enderror"
                                value="{{ old('duration_months', $type->duration_months) }}"
                                placeholder="أدخل عدد الأشهر الافتراضية للإجازة">
                            @error('duration_months')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            <p class="mt-1 text-xs text-gray-500">
                                عدد الأشهر الافتراضية لهذا النوع من الإجازة. اتركه فارغاً للإجازات أقل من شهر أو غير المحددة المدة.
                            </p>
                        </div>

                        {{-- الحالة --}}
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700">الحالة</label>
                            <label class="inline-flex items-center mt-2">
                                <input type="checkbox" name="is_active" value="1"
                                    class="rounded border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500"
                                    {{ old('is_active', $type->is_active) ? 'checked' : '' }}>
                                <span class="mr-2 text-sm text-gray-700">فعّال</span>
                            </label>
                        </div>

                        {{-- الوصف --}}
                        <div class="mb-4">
                            <label for="description" class="block text-sm font-medium text-gray-700">الوصف
                                (اختياري)</label>
                            <textarea id="description" name="description" rows="3"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm @error('description') border-red-500 @enderror">{{ old('description', $type->description) }}</textarea>
                            @error('description')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- الأزرار --}}
                        <div class="flex justify-end gap-4">
                            <a href="{{ route('hr.leaves.types.index') }}"
                                class="px-4 py-2 bg-gray-300 rounded-md hover:bg-gray-400">
                                إلغاء
                            </a>
                            <button type="submit"
                                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">
                                حفظ التعديلات
                            </button>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
