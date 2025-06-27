<x-app-layout>
    <x-slot name="header">
        @include('basic.nav.navigation')
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div>
                        <div class="container">
                            <h2>مستندات الموظف: {{ $employee->full_name }} (رقم: {{ $employee->job_number }})</h2>

                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>الاسم</th>
                                        <th>الوصف</th>
                                        <th>الرابط</th>
                                        <th>تحميل</th>
                                        <th>أنشأ بواسطة</th>
                                        <th>تاريخ الإنشاء</th>
                                        <th>نوع الملف</th>
                                        <th>حجم الملف</th>
                                        
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($documents as $doc)
                                        <tr>
                                            <td>{{ $doc->file_name }}</td>
                                            <td>{{ $doc->description ?? 'لا يوجد وصف' }}</td>
                                            <td><a href="{{ asset('storage/' . $doc->file_path) }}"
                                                    target="_blank">عرض</a></td>
                                            <td><a href="{{ asset('storage/' . $doc->file_path) }}" download>تحميل</a>
                                            </td>
                                            <td>{{ $doc->creator->name ?? 'غير معروف' }}</td>
                                            <td>{{ $doc->created_at->format('Y-m-d H:i:s') }}</td>
                                            <td>{{ $doc->file_type }}</td>
                                            <td>{{ number_format($doc->file_size / 1024, 2) }} كيلوبايت</td>
                                            
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- PDF Preview Modal -->
    <div class="modal fade" id="pdfPreviewModal" tabindex="-1" aria-labelledby="pdfPreviewModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="pdfPreviewModalLabel">معاينة المستند</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Primary method: iframe for browser-native PDF rendering -->
                    <iframe id="pdfPreviewFrame" style="width: 100%; height: 600px; display: block;"
                        frameborder="0"></iframe>
                    <!-- Fallback method: canvas for PDF.js rendering -->
                    <canvas id="pdfPreviewCanvas" style="width: 100%; height: 600px; display: none;"></canvas>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>