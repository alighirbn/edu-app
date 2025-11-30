<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            تفاصيل إعادة الحساب - {{ $employee->full_name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-4">تفاصيل إعادة حساب الموظف</h3>

                <div class="space-y-3">
                    <p><span class="font-semibold text-gray-600">الاسم:</span> {{ $employee->full_name }}</p>
                    <p><span class="font-semibold text-gray-600">الرقم الوظيفي:</span> {{ $employee->job_number }}</p>
                    <p><span class="font-semibold text-gray-600">الدرجة الحالية:</span>
                        {{ $employee->get_job_grade?->job_grade }}</p>
                    <p><span class="font-semibold text-gray-600">المرحلة الحالية:</span>
                        {{ $employee->get_career_stage?->career_stage }}</p>
                </div>

                <form action="{{ route('hr.promotions.recalculate.employee', $employee->id) }}" method="POST"
                    class="mt-6">
                    @csrf

                    <button type="submit"
                        class="px-6 py-3 bg-yellow-600 text-white rounded hover:bg-yellow-700 transition">
                        تنفيذ إعادة الحساب
                    </button>

                    <a href="{{ route('hr.promotions.employee.eligibility', $employee->id) }}"
                        class="ml-3 px-6 py-3 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                        العودة
                    </a>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
