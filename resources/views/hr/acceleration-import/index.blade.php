<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            التسريعات المستوردة - قرار (103)
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-[98%] mx-auto sm:px-6 lg:px-8">

            {{-- فلاتر مبسطة وزر إنشاء أمر احتساب --}}
            <div class="bg-white rounded-lg shadow mb-6 p-4">
                <div class="flex flex-wrap items-center gap-2 justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-hr-dashboard-button />
                        <span class="text-sm font-medium text-gray-700">الحالة:</span>
                    <a href="?status=all"
                       class="px-4 py-2 rounded-md text-sm {{ $status === 'all' ? 'bg-purple-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                        الكل
                    </a>
                    <a href="?status=pending"
                       class="px-4 py-2 rounded-md text-sm {{ $status === 'pending' ? 'bg-purple-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                        بانتظار المعالجة
                    </a>
                    <a href="?status=ready"
                       class="px-4 py-2 rounded-md text-sm {{ $status === 'ready' ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                        جاهز للمعالجة
                    </a>
                    <a href="?status=processed"
                       class="px-4 py-2 rounded-md text-sm {{ $status === 'processed' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                        تم المعالجة
                    </a>
                    </div>

                    {{-- زر إنشاء أمر احتساب --}}
                    @if($stats['ready'] > 0)
                        <button onclick="createPlacementOrder()"
                                class="px-4 py-2 bg-green-600 text-white rounded-md text-sm hover:bg-green-700 font-bold flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            إنشاء أمر احتساب شهادة ({{ $stats['ready'] }} موظف)
                        </button>
                    @endif
                </div>
            </div>

            {{-- إحصائيات مبسطة --}}
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="text-sm text-gray-600">الإجمالي</div>
                    <div class="text-2xl font-bold text-gray-800">{{ $stats['total'] }}</div>
                </div>
                <div class="bg-yellow-50 rounded-lg shadow p-4">
                    <div class="text-sm text-yellow-800">بانتظار المعالجة</div>
                    <div class="text-2xl font-bold text-yellow-600">{{ $stats['pending'] }}</div>
                </div>
                <div class="bg-green-50 rounded-lg shadow p-4">
                    <div class="text-sm text-green-800">جاهز للمعالجة</div>
                    <div class="text-2xl font-bold text-green-600">{{ $stats['ready'] }}</div>
                </div>
                <div class="bg-blue-50 rounded-lg shadow p-4">
                    <div class="text-sm text-blue-800">تم المعالجة</div>
                    <div class="text-2xl font-bold text-blue-600">{{ $stats['processed'] }}</div>
                </div>
            </div>

            {{-- جدول التسريعات المستوردة --}}
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="px-6 py-4 border-b bg-gray-800">
                    <h5 class="font-semibold text-white">التسريعات المستوردة من الملاحظات</h5>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الموظف</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">تاريخ التخرج</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الدورة التدريبية</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الحالة</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الملاحظات</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($imports as $import)
                            <tr class="hover:bg-gray-50" id="row-{{ $import->id }}">
                                <td class="px-4 py-3">
                                    @if($import->employee)
                                        <div class="font-semibold text-gray-900">{{ $import->employee->full_name }}</div>
                                        <div class="text-xs text-gray-500">{{ $import->employee->job_number }}</div>
                                        <div class="text-xs text-gray-400">
                                            @if($import->current_job_grade_id && $import->target_job_grade_id)
                                                <span class="text-blue-600">التسريع:</span>
                                                من ({{ $import->current_job_grade_id }}/{{ $import->current_career_stage_id ?? 1 }})
                                                ← إلى ({{ $import->target_job_grade_id }}/{{ $import->target_career_stage_id }})
                                            @else
                                                الدرجة: {{ $import->employee->job_grade_id }} / المرحلة: {{ $import->employee->career_stage_id }}
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-red-500">موظف غير موجود</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($import->graduation_date)
                                        <div class="text-sm font-semibold">{{ $import->graduation_date->format('Y-m-d') }}</div>
                                    @else
                                        <span class="text-xs text-red-400">غير محدد</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($import->training_order_number)
                                        <div class="flex items-center text-green-600">
                                            <svg class="w-4 h-4 ml-1" fill="currentColor" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                            </svg>
                                            <span class="text-xs">{{ $import->training_order_number }}</span>
                                        </div>
                                        @if($import->training_date)
                                            <div class="text-xs text-gray-500 mt-1">{{ $import->training_date->format('Y-m-d') }}</div>
                                        @endif
                                    @else
                                        <span class="text-xs text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($import->status === 'processed')
                                        <span class="px-2 py-1 rounded-full text-xs bg-blue-100 text-blue-800">تم المعالجة</span>
                                    @elseif($import->isReadyForPlacementOrder())
                                        <span class="px-2 py-1 rounded-full text-xs bg-green-100 text-green-800">جاهز</span>
                                    @else
                                        <div class="space-y-1">
                                            <span class="px-2 py-1 rounded-full text-xs bg-yellow-100 text-yellow-800">بانتظار المعالجة</span>
                                            @php
                                                $missing = [];
                                                if (!$import->hasGraduationDate()) $missing[] = 'تاريخ التخرج';
                                                if (!$import->academic_achievement_id) $missing[] = 'الشهادة';
                                                if (!$import->extracted_job_title_id) $missing[] = 'العنوان الوظيفي';
                                                if (!$import->current_job_grade_id) $missing[] = 'الدرجة الحالية';
                                                if (!$import->current_career_stage_id) $missing[] = 'المرحلة الحالية';
                                                if (!$import->target_job_grade_id) $missing[] = 'الدرجة المستهدفة';
                                                if (!$import->target_career_stage_id) $missing[] = 'المرحلة المستهدفة';
                                            @endphp
                                            @if(count($missing) > 0)
                                                <div class="text-[10px] text-red-600">
                                                    ينقص: {{ implode('، ', $missing) }}
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="max-w-xs">
                                        <div class="text-xs text-gray-600 truncate" title="{{ $import->notes }}">
                                            {{ Str::limit($import->notes, 40) }}
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-col gap-1">
                                        {{-- زر التعديل --}}
                                        @if($import->isPending())
                                            <button onclick="showEditModal({{ $import->id }}, {{ json_encode([
                                                'graduation_date' => $import->graduation_date?->format('Y-m-d'),
                                                'academic_achievement_id' => $import->academic_achievement_id,
                                                'training_order_number' => $import->training_order_number,
                                                'training_date' => $import->training_date?->format('Y-m-d'),
                                                'notes' => $import->notes,
                                                'old_salary' => $import->old_salary,
                                                'current_job_grade_id' => $import->current_job_grade_id,
                                                'current_career_stage_id' => $import->current_career_stage_id,
                                                'target_job_grade_id' => $import->target_job_grade_id,
                                                'target_career_stage_id' => $import->target_career_stage_id,
                                            ]) }})"
                                                    class="px-2 py-1 bg-blue-600 text-white rounded text-xs hover:bg-blue-700">
                                                تعديل
                                            </button>

                                            {{-- زر الحذف --}}
                                            <button onclick="deleteImport({{ $import->id }})"
                                                    class="px-2 py-1 bg-red-100 text-red-700 rounded text-xs hover:bg-red-200">
                                                حذف
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                    لا توجد تسريعات مستوردة
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-4 border-t">
                    {{ $imports->links() }}
                </div>
            </div>
        </div>
    </div>

    {{-- Modal التعديل المبسط --}}
    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-[600px]" dir="rtl">
            <h3 class="text-lg font-semibold mb-4 border-b pb-2">تعديل بيانات التسريع</h3>
            <input type="hidden" id="editImportId">

            <div class="grid grid-cols-1 gap-4">
                {{-- تاريخ التخرج --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">تاريخ التخرج</label>
                    <input type="date" id="editGraduationDate"
                           class="w-full rounded-md border-gray-300 shadow-sm text-sm">
                </div>

                {{-- الشهادة الأكاديمية --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">الشهادة الأكاديمية</label>
                    <select id="editAcademicAchievementId"
                            class="w-full rounded-md border-gray-300 shadow-sm text-sm">
                        <option value="">اختر الشهادة</option>
                        @foreach($academicAchievements as $achievement)
                            <option value="{{ $achievement->id }}">{{ $achievement->academic_achievement }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 mt-1">يمكن اختيار الشهادة مباشرة أو تركها ليتم استخراجها من الملاحظات</p>
                </div>

                {{-- الدورة التدريبية --}}
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">رقم أمر الدورة</label>
                        <input type="text" id="editTrainingOrderNumber"
                               class="w-full rounded-md border-gray-300 shadow-sm text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">تاريخ الدورة</label>
                        <input type="date" id="editTrainingDate"
                               class="w-full rounded-md border-gray-300 shadow-sm text-sm">
                    </div>
                </div>

                {{-- الراتب القديم (للمرجع فقط) --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">الراتب القديم (للمرجع)</label>
                    <input type="number" id="editOldSalary" step="0.01"
                           class="w-full rounded-md border-gray-300 shadow-sm text-sm"
                           placeholder="مثال: 850000">
                    <p class="text-xs text-gray-500 mt-1">للمرجع فقط - يتم استخراج الدرجات تلقائياً</p>
                </div>

                {{-- معلومات التسريع (read-only) --}}
                <div class="bg-blue-50 p-3 rounded-md border border-blue-200">
                    <div class="text-sm font-medium text-blue-900 mb-2">معلومات التسريع (تلقائية)</div>
                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-gray-600">من الدرجة/المرحلة:</span>
                            <span class="font-semibold text-gray-900" id="displayCurrentGrade">-</span>
                        </div>
                        <div>
                            <span class="text-gray-600">إلى الدرجة/المرحلة:</span>
                            <span class="font-semibold text-gray-900" id="displayTargetGrade">-</span>
                        </div>
                    </div>
                    <p class="text-xs text-blue-700 mt-2">يتم استخراج هذه البيانات تلقائياً من العنوان الوظيفي وبيانات الموظف</p>
                </div>

                {{-- الملاحظات --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">الملاحظات</label>
                    <textarea id="editNotes" rows="3"
                              class="w-full rounded-md border-gray-300 shadow-sm text-sm"
                              placeholder="مثال: ماجستير، دكتوراه، بكالوريوس..."></textarea>
                    <p class="text-xs text-gray-500 mt-1">تُستخرج الشهادة من الملاحظات تلقائياً إذا لم يتم اختيارها</p>
                </div>
            </div>

            <div class="flex justify-end gap-2 mt-6 pt-4 border-t">
                <button onclick="closeEditModal()"
                        class="px-4 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                    إلغاء
                </button>
                <button onclick="saveEdit()"
                        class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                    حفظ
                </button>
            </div>
        </div>
    </div>

    <script>
        // Modal التعديل
        function showEditModal(importId, data) {
            document.getElementById('editImportId').value = importId;
            document.getElementById('editGraduationDate').value = data.graduation_date || '';
            document.getElementById('editAcademicAchievementId').value = data.academic_achievement_id || '';
            document.getElementById('editTrainingOrderNumber').value = data.training_order_number || '';
            document.getElementById('editTrainingDate').value = data.training_date || '';
            document.getElementById('editOldSalary').value = data.old_salary || '';
            document.getElementById('editNotes').value = data.notes || '';

            // عرض معلومات التسريع
            const currentGrade = data.current_job_grade_id && data.current_career_stage_id
                ? `${data.current_job_grade_id} / ${data.current_career_stage_id}`
                : 'سيتم استخراجها تلقائياً';
            const targetGrade = data.target_job_grade_id && data.target_career_stage_id
                ? `${data.target_job_grade_id} / ${data.target_career_stage_id}`
                : 'سيتم استخراجها تلقائياً';

            document.getElementById('displayCurrentGrade').textContent = currentGrade;
            document.getElementById('displayTargetGrade').textContent = targetGrade;

            document.getElementById('editModal').classList.remove('hidden');
            document.getElementById('editModal').classList.add('flex');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
            document.getElementById('editModal').classList.remove('flex');
        }

        function saveEdit() {
            const importId = document.getElementById('editImportId').value;
            const data = {
                graduation_date: document.getElementById('editGraduationDate').value || null,
                academic_achievement_id: document.getElementById('editAcademicAchievementId').value || null,
                training_order_number: document.getElementById('editTrainingOrderNumber').value || null,
                training_date: document.getElementById('editTrainingDate').value || null,
                old_salary: document.getElementById('editOldSalary').value || null,
                notes: document.getElementById('editNotes').value || null,
            };

            fetch('{{ route('hr.acceleration-import.update', 987654321) }}'.replace('987654321', importId), {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(data)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert('خطأ: ' + data.message);
                }
            })
            .catch(error => {
                alert('حدث خطأ في الاتصال');
                console.error(error);
            });

            closeEditModal();
        }

        // حذف السجل
        function deleteImport(importId) {
            if (!confirm('هل أنت متأكد من حذف هذا السجل؟')) {
                return;
            }

            fetch('{{ route('hr.acceleration-import.update', 987654321) }}'.replace('987654321', importId), {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert('خطأ: ' + data.message);
                }
            })
            .catch(error => {
                alert('حدث خطأ في الاتصال');
                console.error(error);
            });
        }

        // إنشاء أمر احتساب شهادة
        function createPlacementOrder() {
            if (!confirm('هل أنت متأكد من إنشاء أمر احتساب شهادة لجميع الموظفين الجاهزين؟\n\nسيتم إنشاء أمر واحد يحتوي على جميع الموظفين الجاهزين.\nيمكنك مراجعة الأمر وتعديله قبل التنفيذ.')) {
                return;
            }

            // عرض رسالة انتظار
            const loadingMsg = 'جاري إنشاء أمر الاحتساب...';
            alert(loadingMsg);

            fetch('{{ route('hr.acceleration-import.create-placement-order') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(`${data.message}\n\nرقم الأمر: ${data.order_id}\nعدد الموظفين: ${data.employees_count}\n\nسيتم الانتقال إلى صفحة الأمر...`);
                    // إعادة التوجيه لصفحة الأمر
                    window.location.href = '{{ route('hr.academic-placement.show', 987654321) }}'.replace('987654321', data.order_id);
                } else {
                    // عرض تفاصيل السجلات غير المكتملة إن وجدت
                    let errorMessage = 'خطأ: ' + data.message;
                    if (data.details && data.details.length > 0) {
                        errorMessage += '\n\nالسجلات غير المكتملة:\n';
                        data.details.forEach((item, index) => {
                            errorMessage += `\n${index + 1}. ${item.employee}`;
                            errorMessage += `\n   ينقص: ${item.missing.join('، ')}`;
                        });
                        errorMessage += '\n\nيرجى تعديل هذه السجلات باستخدام زر "تعديل" ثم المحاولة مرة أخرى.';
                    }
                    alert(errorMessage);
                }
            })
            .catch(error => {
                alert('حدث خطأ في الاتصال');
                console.error(error);
            });
        }
    </script>

</x-app-layout>
