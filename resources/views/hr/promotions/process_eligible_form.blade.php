<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">معالجة المستحقين</h2></x-slot>
    <div class="py-12"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
    <div class="grid grid-cols-2 gap-6 mb-6">
        <div class="bg-white p-6 rounded-lg shadow">
            <h3 class="text-lg font-semibold mb-2">مستحقون للعلاوة</h3>
            <p class="text-4xl font-bold text-blue-600">{{ $report['eligible_for_allowance'] }}</p>
        </div>
        <div class="bg-white p-6 rounded-lg shadow">
            <h3 class="text-lg font-semibold mb-2">مستحقون للترفيع</h3>
            <p class="text-4xl font-bold text-green-600">{{ $report['eligible_for_promotion'] }}</p>
        </div>
    </div>
    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg"><div class="p-6">
    <div class="mb-6 p-4 bg-blue-50 rounded-lg">
        <h3 class="font-semibold mb-2">ملاحظة:</h3>
        <p>سيتم تنفيذ العلاوات والترفيعات تلقائياً لجميع الموظفين المستحقين.</p>
    </div>
    <form method="POST" action="{{ route('hr.promotions.process.eligible') }}">
        @csrf
        <div class="flex items-center justify-end gap-4">
            <a href="{{ route('hr.promotions.dashboard') }}" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">إلغاء</a>
            <x-primary-button class="bg-blue-600 hover:bg-blue-700">تأكيد معالجة المستحقين</x-primary-button>
        </div>
    </form>
    </div></div>
    </div></div>
</x-app-layout>