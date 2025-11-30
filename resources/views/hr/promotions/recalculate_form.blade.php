<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">إعادة حساب - {{ $employee->full_name }}</h2></x-slot>
    <div class="py-12"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8"><div class="bg-white overflow-hidden shadow-sm sm:rounded-lg"><div class="p-6">
    <div class="mb-6 p-4 bg-yellow-50 rounded-lg">
        <h3 class="font-semibold mb-2">تنبيه:</h3>
        <p>سيتم إعادة حساب تواريخ الاستحقاق للعلاوات والترفيعات بناءً على:</p>
        <ul class="list-disc list-inside mt-2 text-sm">
            <li>كتب الشكر (القدم)</li>
            <li>العقوبات (التأخير)</li>
            <li>قواعد الترفيع المعتمدة</li>
        </ul>
    </div>
    <form method="POST" action="{{ route('hr.promotions.recalculate.employee', $employee->id) }}">
        @csrf
        <div class="flex items-center justify-end gap-4">
            <a href="{{ route('hr.promotions.employee.eligibility', $employee->id) }}" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">إلغاء</a>
            <x-primary-button class="bg-yellow-600 hover:bg-yellow-700">تأكيد إعادة الحساب</x-primary-button>
        </div>
    </form>
    </div></div></div></div>
</x-app-layout>