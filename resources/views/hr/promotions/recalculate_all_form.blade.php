<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">إعادة حساب جميع الموظفين</h2></x-slot>
    <div class="py-12"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8"><div class="bg-white overflow-hidden shadow-sm sm:rounded-lg"><div class="p-6">
    <div class="mb-6 p-4 bg-red-50 rounded-lg">
        <h3 class="font-semibold mb-2 text-red-700">تحذير:</h3>
        <p>سيتم إعادة حساب تواريخ الاستحقاق لجميع الموظفين ({{ $totalEmployees }} موظف)</p>
        <p class="mt-2 text-sm">هذه العملية قد تستغرق بعض الوقت وستتم في الخلفية.</p>
    </div>
    <form method="POST" action="{{ route('hr.promotions.recalculate.all') }}">
        @csrf
        <div class="flex items-center justify-end gap-4">
            <a href="{{ route('hr.promotions.dashboard') }}" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">إلغاء</a>
            <x-primary-button class="bg-red-600 hover:bg-red-700">تأكيد إعادة حساب الجميع</x-primary-button>
        </div>
    </form>
    </div></div></div></div>
</x-app-layout>