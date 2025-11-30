<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">فحص التسكين - {{ $employee->full_name }}</h2></x-slot>
    <div class="py-12"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6"><div class="p-6">
        <h3 class="text-lg font-semibold mb-4">معلومات الموظف</h3>
        <div class="grid grid-cols-2 gap-4">
            <div><p class="text-gray-600">الشهادة الحالية:</p><p class="font-medium">{{ $employee->get_academic_achievement?->academic_achievement }}</p></div>
            <div><p class="text-gray-600">شهادة التعيين:</p><p class="font-medium">{{ $employee->get_first_academic_achievement?->academic_achievement }}</p></div>
            <div><p class="text-gray-600">الدرجة الحالية:</p><p class="font-medium">{{ $employee->get_job_grade?->job_grade }}</p></div>
        </div>
    </div></div>
    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg"><div class="p-6">
        @if($needsPlacement)
            <div class="p-4 bg-green-50 rounded-lg mb-4">
                <p class="font-semibold text-green-700">✓ هذا الموظف يحتاج لتسكين</p>
                <p class="text-sm mt-2">الدرجة المستحقة: {{ $deservedGrade }}</p>
            </div>
            <a href="{{ route('hr.academic-placement.placement.form', $employee->id) }}" class="px-4 py-2 bg-blue-600 text-white rounded">تنفيذ التسكين</a>
        @else
            <div class="p-4 bg-gray-50 rounded-lg">
                <p class="text-gray-600">هذا الموظف لا يحتاج لتسكين</p>
            </div>
        @endif
    </div></div>
    </div></div>
</x-app-layout>