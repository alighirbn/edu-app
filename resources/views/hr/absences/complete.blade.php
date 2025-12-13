<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            إنهاء الغياب
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">
                        ⚠️ تأكيد إنهاء الغياب
                    </h3>

                    <div class="mb-6 p-4 bg-yellow-50 border border-yellow-200 rounded">
                        <p class="text-sm text-gray-700 mb-2">
                            <strong>الموظف:</strong> {{ $absence->employee->full_name }}
                        </p>
                        <p class="text-sm text-gray-700 mb-2">
                            <strong>الفترة:</strong> من {{ $absence->start_date->format('Y-m-d') }} إلى {{ $absence->end_date->format('Y-m-d') }}
                        </p>
                        <p class="text-sm text-gray-700">
                            <strong>عدد الأيام:</strong> {{ $absence->total_days }} يوم
                        </p>
                    </div>

                    <p class="mb-6 text-gray-700">
                        هل أنت متأكد من إنهاء هذا الغياب؟ سيتم تغيير الحالة إلى "منتهي" وإعادة حساب تواريخ الاستحقاق.
                    </p>

                    <form method="POST" action="{{ route('hr.absences.complete', $absence->id) }}">
                        @csrf

                        <div class="flex gap-3">
                            <button type="submit"
                                class="px-6 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition">
                                تأكيد الإنهاء
                            </button>
                            <a href="{{ route('hr.absences.show', $absence->id) }}"
                                class="px-6 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400 transition">
                                إلغاء
                            </a>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
