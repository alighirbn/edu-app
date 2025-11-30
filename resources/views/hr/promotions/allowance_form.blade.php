<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">تنفيذ علاوة - {{ $employee->full_name }}</h2></x-slot>
    <div class="py-12"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8"><div class="bg-white overflow-hidden shadow-sm sm:rounded-lg"><div class="p-6">
    <div class="mb-6 p-4 bg-blue-50 rounded-lg">
        <h3 class="font-semibold mb-2">معلومات العلاوة:</h3>
        <p><span class="text-gray-600">الدرجة الحالية:</span> {{ $employee->get_job_grade?->job_grade }}</p>
        <p><span class="text-gray-600">المرحلة الحالية:</span> {{ $employee->get_career_stage?->career_stage }}</p>
        <p><span class="text-gray-600">المرحلة الجديدة:</span> {{ $employee->career_stage_id + 1 }}</p>
        <p><span class="text-gray-600">تاريخ الاستحقاق:</span> {{ $employee->next_allowance_date }}</p>
    </div>
    <form method="POST" action="{{ route('hr.promotions.allowance.execute', $employee->id) }}">
        @csrf
        <div class="mb-6"><p class="text-sm text-gray-600">هل أنت متأكد من تنفيذ العلاوة لهذا الموظف؟</p></div>
        <div class="flex items-center justify-end gap-4">
            <a href="{{ route('hr.promotions.employee.eligibility', $employee->id) }}" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">إلغاء</a>
            <x-primary-button class="bg-blue-600 hover:bg-blue-700">تأكيد تنفيذ العلاوة</x-primary-button>
        </div>
    </form>
    </div></div></div></div>
</x-app-layout>