{{-- تصحيح الملاك جماعياً: تأشير موظفين ← اختيار جهة ← تطبيق ← حفظ. تصحيح بيانات، مو أمر نقل --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">تصحيح الملاك (مقر العمل) جماعياً</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @include('ges._nav')

            <div class="mb-4 p-4 bg-yellow-50 border border-yellow-300 text-yellow-800 rounded text-sm">
                هذه الصفحة لتصحيح أخطاء الإدخال فقط، وتغيّر الملاك مباشرة بدون أمر نقل.
                الموظف اللي عنده أمر نقل/تكليف/تنسيب يتغيّر ملاكه بأمر نقل.
            </div>

            {{-- الفلتر --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6 mb-6">
                <form method="GET" class="flex flex-wrap gap-3 items-end">
                    <div class="flex-1 min-w-[16rem]">
                        <label class="block text-sm font-medium text-gray-700">الملاك الحالي</label>
                        <select name="facility_id" class="mt-1 block w-full select2-facilities">
                            <option value=""></option>
                            @foreach ($facilities as $f)
                                <option value="{{ $f->id }}" @selected(request('facility_id') == $f->id)>{{ $f->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex-1 min-w-[12rem]">
                        <label class="block text-sm font-medium text-gray-700">بحث (الاسم أو الرقم الوظيفي)</label>
                        <input type="text" name="q" value="{{ request('q') }}" class="mt-1 block w-full border-gray-300 rounded-md">
                    </div>
                    <button class="px-4 py-2 bg-blue-600 text-white rounded-md">عرض</button>
                    <a href="{{ route('ges.facility-correction') }}" class="px-4 py-2 bg-gray-200 rounded-md">مسح</a>
                </form>
            </div>

            <form method="POST" action="{{ route('ges.facility-correction.store') }}" id="correction-form">
                @csrf

                {{-- شريط التطبيق الجماعي --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-4 mb-4 sticky top-0 z-10 border-b-2 border-blue-500">
                    <div class="flex flex-wrap gap-3 items-end">
                        <div class="flex-1 min-w-[16rem]">
                            <label class="block text-sm font-medium text-gray-700">
                                الجهة الصحيحة للمؤشَّر عليهم (<span id="checked-count">0</span>)
                            </label>
                            <select id="bulk-facility" class="mt-1 block w-full select2-facilities">
                                <option value=""></option>
                                @foreach ($facilities as $f)
                                    <option value="{{ $f->id }}">{{ $f->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" id="apply-btn" class="px-4 py-2 bg-indigo-600 text-white rounded-md">تطبيق على المؤشَّر عليهم</button>
                        <button type="submit" id="save-btn" class="px-4 py-2 bg-green-600 text-white rounded-md disabled:opacity-50" disabled>
                            حفظ التغييرات (<span id="pending-count">0</span>)
                        </button>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">أشّر على الموظفين (أو اضغط على السطر)، اختر الجهة، اضغط "تطبيق"، كرّر لباقي الجهات، وبالأخير "حفظ".</p>
                </div>

                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <p class="text-sm text-gray-600 mb-3">العدد: {{ $employees->total() }}</p>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-right w-8"><input type="checkbox" id="check-all"></th>
                                    <th class="px-3 py-2 text-right">#</th>
                                    <th class="px-3 py-2 text-right">الاسم</th>
                                    <th class="px-3 py-2 text-right">الرقم الوظيفي</th>
                                    <th class="px-3 py-2 text-right">العنوان الوظيفي</th>
                                    <th class="px-3 py-2 text-right">الملاك الحالي</th>
                                    <th class="px-3 py-2 text-right">الملاك الجديد</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse ($employees as $i => $e)
                                    @php $isLocked = in_array($e->id, $locked); @endphp
                                    <tr class="emp-row {{ $isLocked ? 'bg-gray-50 text-gray-400' : 'cursor-pointer hover:bg-blue-50' }}" data-id="{{ $e->id }}">
                                        <td class="px-3 py-2">
                                            @unless ($isLocked)
                                                <input type="checkbox" class="emp-check" value="{{ $e->id }}">
                                            @endunless
                                        </td>
                                        <td class="px-3 py-2">{{ $employees->firstItem() + $i }}</td>
                                        <td class="px-3 py-2">{{ $e->full_name }}</td>
                                        <td class="px-3 py-2">{{ $e->job_number }}</td>
                                        <td class="px-3 py-2">{{ $e->get_job_title?->job_title }}</td>
                                        <td class="px-3 py-2">{{ $e->facility?->name ?? '—' }}</td>
                                        <td class="px-3 py-2 new-cell">
                                            @if ($isLocked)
                                                <span class="text-xs">عنده أمر نقل/تكليف/تنسيب</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="px-3 py-4 text-center text-gray-500">لا يوجد موظفون.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">{{ $employees->links() }}</div>
                </div>
            </form>
        </div>
    </div>

    @include('ges._select2')

    <script>
        $(function () {
            const facilityNames = @json($facilities->pluck('name', 'id'));
            const pending = {}; // employee_id => facility_id

            const $rows = $('.emp-row');
            const updateCounts = () => {
                $('#checked-count').text($('.emp-check:checked').length);
                const n = Object.keys(pending).length;
                $('#pending-count').text(n);
                $('#save-btn').prop('disabled', n === 0);
            };

            const setPending = (id, facilityId) => {
                const $cell = $rows.filter(`[data-id="${id}"]`).find('.new-cell');
                if (!facilityId) {
                    delete pending[id];
                    $cell.empty();
                    return;
                }
                pending[id] = facilityId;
                $cell.html(
                    `<input type="hidden" name="changes[${id}]" value="${facilityId}">` +
                    `<span class="text-green-700 font-semibold"></span> ` +
                    `<button type="button" class="undo text-red-600 text-xs mr-2" data-id="${id}">تراجع</button>`
                );
                $cell.find('span').text(facilityNames[facilityId]);
            };

            // استرجاع التغييرات بعد خطأ بالحفظ
            Object.entries(@json(old('changes', []))).forEach(([id, f]) => setPending(id, f));

            $rows.on('click', function (ev) {
                if ($(ev.target).is('input, button, a')) return;
                const $c = $(this).find('.emp-check');
                $c.prop('checked', !$c.prop('checked'));
                updateCounts();
            });
            $(document).on('change', '.emp-check', updateCounts);
            $('#check-all').on('change', function () {
                $('.emp-check').prop('checked', this.checked);
                updateCounts();
            });

            $('#apply-btn').on('click', function () {
                const facilityId = $('#bulk-facility').val();
                const $checked = $('.emp-check:checked');
                if (!facilityId) return alert('اختر الجهة أولاً.');
                if (!$checked.length) return alert('أشّر على موظف واحد على الأقل.');
                $checked.each(function () { setPending(this.value, facilityId); }).prop('checked', false);
                $('#check-all').prop('checked', false);
                updateCounts();
            });

            $(document).on('click', '.undo', function () {
                setPending($(this).data('id'), null);
                updateCounts();
            });

            // تنبيه قبل مغادرة الصفحة بتغييرات غير محفوظة
            let submitting = false;
            $('#correction-form').on('submit', () => { submitting = true; });
            window.addEventListener('beforeunload', ev => {
                if (!submitting && Object.keys(pending).length) { ev.preventDefault(); ev.returnValue = ''; }
            });

            updateCounts();
        });
    </script>
</x-app-layout>
