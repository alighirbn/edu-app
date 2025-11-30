<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">تنفيذ التسكين - {{ $employee->full_name }}</h2></x-slot>
    <div class="py-12"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8"><div class="bg-white overflow-hidden shadow-sm sm:rounded-lg"><div class="p-6">
    <div class="mb-6 p-4 bg-blue-50 rounded-lg">
        <p><span class="text-gray-600">الدرجة الحالية:</span> {{ $employee->get_job_grade?->job_grade }}</p>
        <p><span class="text-gray-600">الدرجة المستحقة:</span> {{ $deservedGrade }}</p>
    </div>
    <form method="POST" action="{{ route('hr.academic-placement.execute', $employee->id) }}">
        @csrf
        <div class="mb-4">
            <x-input-label for="order_number" :value="__('رقم الأمر (اختياري)')" />
            <x-text-input id="order_number" name="order_number" type="text" class="block mt-1 w-full" />
        </div>
        <div class="mb-4">
            <x-input-label for="order_date" :value="__('تاريخ الأمر (اختياري)')" />
            <x-text-input id="order_date" name="order_date" type="date" class="block mt-1 w-full" />
        </div>
        <div class="flex items-center justify-end gap-4">
            <a href="{{ route('hr.academic-placement.check', $employee->id) }}" class="px-4 py-2 bg-gray-300 rounded">إلغاء</a>
            <x-primary-button>تأكيد التسكين</x-primary-button>
        </div>
    </form>
    </div></div></div></div>
</x-app-layout>