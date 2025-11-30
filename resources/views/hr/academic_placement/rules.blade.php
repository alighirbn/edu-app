<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">قواعد التسكين الأكاديمي</h2></x-slot>
    <div class="py-12"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8"><div class="bg-white overflow-hidden shadow-sm sm:rounded-lg"><div class="p-6">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-right">المؤهل الأكاديمي</th>
                <th class="px-6 py-3 text-right">الحد الأدنى للدرجة</th>
                <th class="px-6 py-3 text-right">الحد الأقصى للدرجة</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @foreach($rules as $rule)
            <tr>
                <td class="px-6 py-4">{{ $rule->academicAchievement->academic_achievement }}</td>
                <td class="px-6 py-4">الدرجة {{ $rule->min_grade }}</td>
                <td class="px-6 py-4">الدرجة {{ $rule->max_grade }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    </div></div></div></div>
</x-app-layout>