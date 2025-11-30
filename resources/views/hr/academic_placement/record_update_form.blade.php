<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">تسجيل تحديث شهادة - {{ $employee->full_name }}</h2></x-slot>
    <div class="py-12"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8"><div class="bg-white overflow-hidden shadow-sm sm:rounded-lg"><div class="p-6">
    <form method="POST" action="{{ route('hr.academic-placement.record.update', $employee->id) }}">
        @csrf
        <div class="mb-4">
            <x-input-label for="old_academic_id" :value="__('الشهادة القديمة')" />
            <select id="old_academic_id" name="old_academic_id" class="block mt-1 w-full border-gray-300 rounded-md" required>
                @foreach($academic_achievements as $achievement)
                    <option value="{{ $achievement->id }}">{{ $achievement->academic_achievement }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-4">
            <x-input-label for="new_academic_id" :value="__('الشهادة الجديدة')" />
            <select id="new_academic_id" name="new_academic_id" class="block mt-1 w-full border-gray-300 rounded-md" required>
                @foreach($academic_achievements as $achievement)
                    <option value="{{ $achievement->id }}">{{ $achievement->academic_achievement }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-center justify-end gap-4">
            <a href="{{ route('hr.academic-placement.history', $employee->id) }}" class="px-4 py-2 bg-gray-300 rounded">إلغاء</a>
            <x-primary-button>حفظ التحديث</x-primary-button>
        </div>
    </form>
    </div></div></div></div>
</x-app-layout>