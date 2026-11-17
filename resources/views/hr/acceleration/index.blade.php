<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            إدارة التسريع وفق قرار (103)
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-[98%] mx-auto sm:px-6 lg:px-8">
{{-- فلاتر --}}
            <div class="bg-white rounded-lg shadow mb-6 p-4">
                <div class="flex items-center gap-2">
                    <x-hr-dashboard-button />
                    <a href="{{ route('hr.acceleration-import.index') }}"
                       class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-md text-sm font-medium flex items-center gap-2">
                        <i class="fas fa-file-import"></i>
                        <span>استيراد التسريع</span>
                    </a>
                    <span class="text-sm font-medium text-gray-700 mr-auto">عرض:</span>
                    <a href="?status=all"
                       class="px-4 py-2 rounded-md text-sm {{ $status === 'all' ? 'bg-purple-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                        الكل
                    </a>
                    <a href="?status=awaiting_training"
                       class="px-4 py-2 rounded-md text-sm {{ $status === 'awaiting_training' ? 'bg-purple-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                        بانتظار الدورة
                    </a>
                    <a href="?status=eligible"
                       class="px-4 py-2 rounded-md text-sm {{ $status === 'eligible' ? 'bg-purple-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                        مستحقة للتنفيذ
                    </a>
                    <a href="?status=pending"
                       class="px-4 py-2 rounded-md text-sm {{ $status === 'pending' ? 'bg-purple-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                        معلقة
                    </a>
                    <a href="?status=executed"
                       class="px-4 py-2 rounded-md text-sm {{ $status === 'executed' ? 'bg-purple-600 text-white' : 'bg-gray-200 text-gray-700' }}">
                        منفذة
                    </a>
                </div>
            </div>
            {{-- إحصائيات سريعة --}}
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="text-sm text-gray-600">الإجمالي</div>
                    <div class="text-2xl font-bold text-gray-800">{{ $stats['total'] }}</div>
                </div>
                <div class="bg-yellow-50 rounded-lg shadow p-4">
                    <div class="text-sm text-yellow-800">معلقة</div>
                    <div class="text-2xl font-bold text-yellow-600">{{ $stats['pending'] }}</div>
                </div>
                <div class="bg-red-50 rounded-lg shadow p-4">
                    <div class="text-sm text-red-800">بانتظار الدورة</div>
                    <div class="text-2xl font-bold text-red-600">{{ $stats['awaiting_training'] }}</div>
                </div>
                <div class="bg-blue-50 rounded-lg shadow p-4">
                    <div class="text-sm text-blue-800">مستحقة</div>
                    <div class="text-2xl font-bold text-blue-600">{{ $stats['eligible'] }}</div>
                </div>
                <div class="bg-green-50 rounded-lg shadow p-4">
                    <div class="text-sm text-green-800">منفذة</div>
                    <div class="text-2xl font-bold text-green-600">{{ $stats['executed'] }}</div>
                </div>
            </div>



            {{-- جدول التسريع --}}
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="px-6 py-4 border-b bg-gray-800">
                    <h5 class="font-semibold text-white">خطوات التسريع</h5>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الموظف</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الخطوة</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الانتقال</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الراتب</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">تاريخ الاستحقاق</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الدورة التدريبية</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الحالة</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($accelerations as $acceleration)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-gray-900">{{ $acceleration->employee->full_name }}</div>
                                    <div class="text-xs text-gray-500">{{ $acceleration->employee->job_number }}</div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-purple-100 text-purple-800 font-bold">
                                        {{ $acceleration->acceleration_step }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-xs">
                                        <span class="text-gray-600">من:</span>
                                        <span class="font-semibold">{{ $acceleration->from_job_grade }}/{{ $acceleration->from_career_stage }}</span>
                                    </div>
                                    <div class="text-xs">
                                        <span class="text-gray-600">إلى:</span>
                                        <span class="font-semibold text-green-600">{{ $acceleration->to_job_grade }}/{{ $acceleration->to_career_stage }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-xs text-gray-600">{{ number_format($acceleration->from_salary) }}</div>
                                    <div class="text-xs font-semibold text-green-600">{{ number_format($acceleration->to_salary) }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-sm">{{ $acceleration->eligibility_date->format('Y-m-d') }}</div>
                                    @if($acceleration->eligibility_date <= now())
                                        <div class="text-xs text-green-600">✓ حان الموعد</div>
                                    @else
                                        <div class="text-xs text-gray-500">بعد {{ $acceleration->eligibility_date->diffForHumans() }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($acceleration->training_course_completed)
                                        <div class="flex items-center text-green-600">
                                            <i class="fas fa-check-circle ml-1"></i>
                                            <span class="text-xs">تم الإكمال</span>
                                        </div>
                                        @if($acceleration->trainingCourse)
                                            <div class="text-xs text-gray-500 mt-1">{{ $acceleration->trainingCourse->course_name }}</div>
                                        @endif
                                    @else
                                        <select id="course-{{ $acceleration->id }}"
                                                class="block w-full rounded-md border-gray-300 text-xs py-1">
                                            <option value="">اختر الدورة...</option>
                                            @foreach($trainingCourses as $course)
                                                <option value="{{ $course->id }}">{{ $course->course_name }}</option>
                                            @endforeach
                                        </select>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($acceleration->status === 'executed')
                                        <span class="px-2 py-1 rounded-full text-xs bg-green-100 text-green-800">منفذة</span>
                                    @elseif($acceleration->status === 'eligible')
                                        <span class="px-2 py-1 rounded-full text-xs bg-blue-100 text-blue-800">مستحقة</span>
                                    @elseif($acceleration->status === 'pending')
                                        <span class="px-2 py-1 rounded-full text-xs bg-yellow-100 text-yellow-800">معلقة</span>
                                    @else
                                        <span class="px-2 py-1 rounded-full text-xs bg-gray-100 text-gray-800">{{ $acceleration->status }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        @if(!$acceleration->training_course_completed)
                                            <button onclick="markTrainingCompleted({{ $acceleration->id }})"
                                                    class="px-3 py-1 bg-blue-600 text-white rounded text-xs hover:bg-blue-700">
                                                ✓ تسجيل الدورة
                                            </button>
                                        @elseif($acceleration->status === 'eligible')
                                            <button onclick="executeAcceleration({{ $acceleration->id }})"
                                                    class="px-3 py-1 bg-green-600 text-white rounded text-xs hover:bg-green-700">
                                                ⚡ تنفيذ الترقية
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                                    لا توجد خطوات تسريع
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-4 border-t">
                    {{ $accelerations->links() }}
                </div>
            </div>

        </div>
    </div>

    <script>
        function markTrainingCompleted(accelerationId) {
            const courseSelect = document.getElementById(`course-${accelerationId}`);
            const courseId = courseSelect?.value;

            if (!courseId) {
                alert('يرجى اختيار الدورة التدريبية أولاً');
                return;
            }

            if (!confirm('هل أنت متأكد من تسجيل إكمال الدورة التدريبية؟')) {
                return;
            }

            fetch('{{ route('hr.acceleration.mark-training-completed', 987654321) }}'.replace('987654321', accelerationId), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    training_course_id: courseId
                })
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

        function executeAcceleration(accelerationId) {
            if (!confirm('هل أنت متأكد من تنفيذ هذه الترقية؟ سيتم تحديث بيانات الموظف مباشرة.')) {
                return;
            }

            fetch('{{ route('hr.acceleration.execute', 987654321) }}'.replace('987654321', accelerationId), {
                method: 'POST',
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
    </script>

</x-app-layout>
