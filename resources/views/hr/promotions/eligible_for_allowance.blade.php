<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">الموظفون المستحقون للعلاوة</h2></x-slot>
    <div class="py-12"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8"><div class="bg-white overflow-hidden shadow-sm sm:rounded-lg"><div class="p-6">
    @if($employees->count() > 0)
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-right">رقم الوظيفة</th>
                    <th class="px-6 py-3 text-right">الاسم</th>
                    <th class="px-6 py-3 text-right">الدرجة</th>
                    <th class="px-6 py-3 text-right">المرحلة</th>
                    <th class="px-6 py-3 text-right">تاريخ الاستحقاق</th>
                    <th class="px-6 py-3 text-right">الإجراءات</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($employees as $employee)
                <tr>
                    <td class="px-6 py-4">{{ $employee->job_number }}</td>
                    <td class="px-6 py-4">{{ $employee->full_name }}</td>
                    <td class="px-6 py-4">{{ $employee->get_job_grade?->job_grade }}</td>
                    <td class="px-6 py-4">{{ $employee->get_career_stage?->career_stage }}</td>
                    <td class="px-6 py-4">{{ $employee->next_allowance_date }}</td>
                    <td class="px-6 py-4">
                        <a href="{{ route('hr.promotions.allowance.form', $employee->id) }}" class="text-blue-600">تنفيذ</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $employees->links() }}</div>
    @else
        <p class="text-center text-gray-500 py-8">لا يوجد موظفون مستحقون للعلاوة حالياً</p>
    @endif
    </div></div></div></div>
</x-app-layout>