<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">الموظفون المحتاجون للتسكين الأكاديمي</h2></x-slot>
    <div class="py-12"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8"><div class="bg-white overflow-hidden shadow-sm sm:rounded-lg"><div class="p-6">
    @if($employeesNeedingPlacement->count() > 0)
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-right">رقم الوظيفة</th>
                    <th class="px-6 py-3 text-right">الاسم</th>
                    <th class="px-6 py-3 text-right">الدرجة الحالية</th>
                    <th class="px-6 py-3 text-right">الشهادة الحالية</th>
                    <th class="px-6 py-3 text-right">شهادة التعيين</th>
                    <th class="px-6 py-3 text-right">الإجراءات</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($employeesNeedingPlacement as $employee)
                <tr>
                    <td class="px-6 py-4">{{ $employee->job_number }}</td>
                    <td class="px-6 py-4">{{ $employee->full_name }}</td>
                    <td class="px-6 py-4">{{ $employee->get_job_grade?->job_grade }}</td>
                    <td class="px-6 py-4">{{ $employee->get_academic_achievement?->academic_achievement }}</td>
                    <td class="px-6 py-4">{{ $employee->get_first_academic_achievement?->academic_achievement }}</td>
                    <td class="px-6 py-4">
                        <a href="{{ route('hr.academic-placement.check', $employee->id) }}" class="text-blue-600">فحص</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="text-center text-gray-500 py-8">لا يوجد موظفون يحتاجون للتسكين حالياً</p>
    @endif
    </div></div></div></div>
</x-app-layout>