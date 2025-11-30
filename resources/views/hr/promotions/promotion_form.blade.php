<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">تنفيذ ترفيع - {{ $employee->full_name }}</h2></x-slot>
    <div class="py-12"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8"><div class="bg-white overflow-hidden shadow-sm sm:rounded-lg"><div class="p-6">
    <div class="mb-6 p-4 bg-green-50 rounded-lg">
        <h3 class="font-semibold mb-2">معلومات الترفيع:</h3>
        <p><span class="text-gray-600">الدرجة الحالية:</span> {{ $employee->get_job_grade?->job_grade }}</p>
        <p><span class="text-gray-600">الدرجة الجديدة:</span> {{ $employee->job_grade_id - 1 }}</p>
        <p><span class="text-gray-600">تاريخ الاستحقاق:</span> {{ $employee->next_promotion_date }}</p>
    </div>
    <form method="POST" action="{{ route('hr.promotions.promotion.execute', $employee->id) }}">
        @csrf
        <div class="mb-4">
            <x-input-label for="type" :value="__('نوع الترفيع')" />
            <select id="type" name="type" class="block mt-1 w-full border-gray-300 rounded-md">
                <option value="regular">عادي</option>
                <option value="academic">أكاديمي</option>
                <option value="exceptional">استثنائي</option>
            </select>
        </div>
        <div class="mb-4">
            <x-input-label for="order_number" :value="__('رقم الأمر (اختياري)')" />
            <x-text-input id="order_number" name="order_number" type="text" class="block mt-1 w-full" />
        </div>
        <div class="mb-4">
            <x-input-label for="order_date" :value="__('تاريخ الأمر (اختياري)')" />
            <x-text-input id="order_date" name="order_date" type="date" class="block mt-1 w-full" />
        </div>
        <div class="flex items-center justify-end gap-4">
            <a href="{{ route('hr.promotions.employee.eligibility', $employee->id) }}" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">إلغاء</a>
            <x-primary-button class="bg-green-600 hover:bg-green-700">تأكيد تنفيذ الترفيع</x-primary-button>
        </div>
    </form>
    </div></div></div></div>
</x-app-layout>