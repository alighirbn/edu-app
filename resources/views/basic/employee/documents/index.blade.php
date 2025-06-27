<x-app-layout>
    <x-slot name="header">
        @include('basic.nav.navigation')
    </x-slot>

    <!-- Include PDF.js -->
    <script src="{{ asset('js/pdf.min.js') }}"></script>
    <script>
        pdfjsLib.GlobalWorkerOptions.workerSrc = "{{ asset('js/pdf.worker.min.js') }}";
    </script>

    <div class="py-6">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="container">
                        <h2>مستندات الموظف: {{ $employee->full_name }} (رقم: {{ $employee->job_number }})</h2>
<br>
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>معاينة</th>
                                    <th>الاسم</th>
                                    <th>الوصف</th>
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
                                        <td>
                                            @if (Str::endsWith($doc->file_name, ['.pdf', '.PDF']))
                                                <a href="#" data-bs-toggle="modal" data-bs-target="#pdfPreviewModal"
                                                    data-pdf-url="{{ asset('storage/' . $doc->file_path) }}">
                                                    <canvas id="thumb-{{ $loop->index }}" width="100" height="140"
                                                        style="border:1px solid #ccc; cursor: pointer;"></canvas>
                                                </a>
                                                <script>
                                                    document.addEventListener("DOMContentLoaded", function () {
                                                        const url = "{{ asset('storage/' . $doc->file_path) }}";
                                                        const canvasId = "thumb-{{ $loop->index }}";

                                                        pdfjsLib.getDocument(url).promise.then(function (pdf) {
                                                            return pdf.getPage(1);
                                                        }).then(function (page) {
                                                            const scale = 0.3;
                                                            const viewport = page.getViewport({ scale: scale });

                                                            const canvas = document.getElementById(canvasId);
                                                            const context = canvas.getContext('2d');
                                                            canvas.height = viewport.height;
                                                            canvas.width = viewport.width;

                                                            const renderContext = {
                                                                canvasContext: context,
                                                                viewport: viewport
                                                            };
                                                            page.render(renderContext);
                                                        });
                                                    });
                                                </script>
                                            @else
                                                <span>غير متاح</span>
                                            @endif
                                        </td>
                                        <td>{{ $doc->file_name }}</td>
                                        <td>{{ $doc->description ?? 'لا يوجد وصف' }}</td>
                                        <td><a href="{{ asset('storage/' . $doc->file_path) }}" download>تنزيل</a></td>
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
    <!-- PDF Preview Modal -->
    <div class="modal fade" id="pdfPreviewModal" tabindex="-1" aria-labelledby="pdfPreviewModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="pdfPreviewModalLabel">معاينة المستند</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <iframe id="pdfPreviewFrame" style="width: 100%; height: 100vh;" frameborder="0"></iframe>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn" data-bs-dismiss="modal">إغلاق</button>
                </div>
            </div>
        </div>
    </div>


    <!-- Handle PDF Preview Loading -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const previewModal = document.getElementById('pdfPreviewModal');
            previewModal.addEventListener('show.bs.modal', function (event) {
                const trigger = event.relatedTarget;
                const pdfUrl = trigger.getAttribute('data-pdf-url');
                const frame = document.getElementById('pdfPreviewFrame');
                frame.src = pdfUrl;
            });
        });
    </script>
</x-app-layout>