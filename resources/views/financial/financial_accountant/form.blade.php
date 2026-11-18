@php
    $editing = $financial_accountant->exists;
    $inputClass = 'mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500';
    $selected = collect(old('facility', $editing ? $facilitys->where('facility_accountent_id', $financial_accountant->id)->pluck('id')->all() : []))
        ->map(fn ($id) => (int) $id)->all();
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $editing ? 'تعديل المحاسب ' . $financial_accountant->name : 'إضافة محاسب' }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('financial.partials.flash')

            <div class="mb-6 flex flex-wrap gap-3">
                <a href="{{ route('financial_accountant.index') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                    رجوع للمحاسبين
                </a>
            </div>

            <form method="POST" action="{{ $editing ? route('financial_accountant.update', $financial_accountant->url_address) : route('financial_accountant.store') }}">
                @csrf
                @if ($editing)
                    @method('PATCH')
                @endif

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4 border-b pb-2">بيانات المحاسب</h3>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700">الاسم</label>
                                <input type="text" name="name" id="name" maxlength="50" value="{{ old('name', $financial_accountant->name) }}" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label for="user_id" class="block text-sm font-medium text-gray-700">المستخدم (دور accountant)</label>
                                <select name="user_id" id="user_id" class="{{ $inputClass }}">
                                    <option value="">—</option>
                                    @foreach ($users as $user)
                                        <option value="{{ $user->id }}" @selected(old('user_id', $financial_accountant->user_id) == $user->id)>{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="department_id" class="block text-sm font-medium text-gray-700">القسم</label>
                                <select name="department_id" id="department_id" class="{{ $inputClass }}">
                                    @foreach ($departments as $department)
                                        <option value="{{ $department->id }}" @selected(old('department_id', $financial_accountant->department_id) == $department->id)>{{ $department->department }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="status" class="block text-sm font-medium text-gray-700">الحالة</label>
                                <select name="status" id="status" class="{{ $inputClass }}">
                                    @foreach (\App\Models\Financial\Financial_Accountant::STATUSES as $key => $label)
                                        <option value="{{ $key }}" @selected(old('status', $financial_accountant->status) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-4 border-b pb-2">
                            <h3 class="text-lg font-semibold">
                                الجهات <span class="text-sm text-gray-500">(الحرّة + جهات هذا المحاسب)</span>
                                <span class="text-sm text-blue-700" id="facility-count"></span>
                            </h3>
                            <div class="flex gap-3 items-center">
                                <input type="text" id="facility-filter" placeholder="تصفية بالاسم"
                                    class="border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm">
                                <label class="inline-flex items-center text-sm text-gray-700">
                                    <input type="checkbox" id="facility-all" class="rounded border-gray-300 text-blue-600 ml-1">
                                    تحديد الظاهر
                                </label>
                            </div>
                        </div>

                        <div class="overflow-x-auto max-h-[32rem] overflow-y-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50 sticky top-0">
                                    <tr>
                                        <th class="px-4 py-3 w-10"></th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الجهة</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">النوع</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الجهة الأم</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200" id="facility-rows">
                                    @foreach ($facilitys as $facility)
                                        <tr class="hover:bg-gray-50 transition" data-name="{{ $facility->name }}">
                                            <td class="px-4 py-2">
                                                <input type="checkbox" name="facility[]" value="{{ $facility->id }}" @checked(in_array($facility->id, $selected, true))
                                                    class="js-facility rounded border-gray-300 text-blue-600">
                                            </td>
                                            <td class="px-6 py-2 text-sm text-gray-900">{{ $facility->name }}</td>
                                            <td class="px-6 py-2 text-sm text-gray-500">{{ $facility->get_facility_type_id->facility_types ?? '' }}</td>
                                            <td class="px-6 py-2 text-sm text-gray-500">{{ $facility->get_facility_parent_id->name ?? '' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                        class="inline-flex items-center px-6 py-3 bg-blue-600 border border-transparent rounded-md font-semibold text-sm text-white hover:bg-blue-700 transition">
                        حفظ
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function() {
            const rows = Array.from(document.querySelectorAll('#facility-rows tr'));
            const count = document.getElementById('facility-count');
            const updateCount = () => count.textContent = '— المحدد: ' + document.querySelectorAll('.js-facility:checked').length;

            document.getElementById('facility-filter').addEventListener('input', function() {
                const term = this.value.trim();
                rows.forEach(r => r.style.display = !term || r.dataset.name.includes(term) ? '' : 'none');
            });
            document.getElementById('facility-all').addEventListener('change', function() {
                rows.filter(r => r.style.display !== 'none')
                    .forEach(r => r.querySelector('.js-facility').checked = this.checked);
                updateCount();
            });
            document.getElementById('facility-rows').addEventListener('change', updateCount);
            updateCount();
        })();
    </script>
</x-app-layout>
