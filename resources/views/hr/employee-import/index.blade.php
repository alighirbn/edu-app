
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __(' استيراد الموظفين من Excel') }}
        </h2>
    </x-slot>
<style>
    .drop-zone {
        border: 3px dashed #007bff;
        border-radius: 10px;
        padding: 50px;
        text-align: center;
        transition: all 0.3s;
        background: #f8f9fa;
    }

    .drop-zone.dragover {
        background: #e7f3ff;
        border-color: #0056b3;
    }

    .upload-icon {
        font-size: 64px;
        color: #007bff;
        margin-bottom: 20px;
    }

    .file-list {
        list-style: none;
        padding: 0;
    }

    .file-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px;
        margin: 5px 0;
        background: white;
        border: 1px solid #dee2e6;
        border-radius: 5px;
    }

    html.dark-mode .drop-zone { background: var(--bg-tertiary); }
    html.dark-mode .drop-zone.dragover { background: rgba(0, 123, 255, 0.15); }
    html.dark-mode .file-item { background: var(--bg-secondary); border-color: var(--border-color); }

    .progress-container {
        margin-top: 20px;
    }

    .stat-card {
        border-left: 4px solid;
        transition: transform 0.2s;
    }

    .stat-card:hover {
        transform: translateY(-5px);
    }
</style>

<div class="container-fluid">
    <!-- عنوان الصفحة -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-1">📊 استيراد الموظفين من Excel</h2>
                    <p class="text-muted">رفع وإدارة ملفات Excel لبيانات الموظفين</p>
                </div>
                <a href="{{ route('hr.employee-import.history') }}" class="btn btn-outline-primary">
                    <i class="fas fa-history"></i> عرض السجلات
                </a>
            </div>
        </div>
    </div>

    <!-- الإحصائيات -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card stat-card" style="border-left-color: #007bff;">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="text-muted">إجمالي العمليات</h6>
                            <h3 class="mb-0">{{ $stats['total_imports'] }}</h3>
                        </div>
                        <div class="text-primary">
                            <i class="fas fa-file-upload fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card stat-card" style="border-left-color: #28a745;">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="text-muted">ناجحة</h6>
                            <h3 class="mb-0 text-success">{{ $stats['successful'] }}</h3>
                        </div>
                        <div class="text-success">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card stat-card" style="border-left-color: #17a2b8;">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="text-muted">موظفين جدد</h6>
                            <h3 class="mb-0 text-info">{{ $stats['total_employees_imported'] }}</h3>
                        </div>
                        <div class="text-info">
                            <i class="fas fa-user-plus fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card stat-card" style="border-left-color: #ffc107;">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h6 class="text-muted">محدّثين</h6>
                            <h3 class="mb-0 text-warning">{{ $stats['total_employees_updated'] }}</h3>
                        </div>
                        <div class="text-warning">
                            <i class="fas fa-sync fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- منطقة الرفع -->
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-upload"></i> رفع ملفات Excel</h5>
                </div>
                <div class="card-body">
                    <!-- اختيار الاستراتيجية -->
                    <div class="mb-4">
                        <label class="form-label"><strong>استراتيجية الدمج:</strong></label>
                        <select id="strategy" class="form-select">
                            <option value="create-or-update" selected>إضافة الجديد وتحديث الموجود (موصى به)</option>
                            <option value="create-only">إضافة موظفين جدد فقط</option>
                            <option value="update-existing">تحديث الموجودين فقط</option>
                            <option value="merge-smart">دمج ذكي - أخذ الأحدث والأكمل</option>
                        </select>
                        <small class="text-muted" id="strategy-description">
                            سيتم إضافة الموظفين الجدد وتحديث بيانات الموظفين الموجودين
                        </small>
                    </div>

                    <!-- منطقة السحب والإفلات -->
                    <div class="drop-zone" id="dropZone">
                        <div class="upload-icon">
                            <i class="fas fa-cloud-upload-alt"></i>
                        </div>
                        <h4>اسحب وأفلت ملفات Excel هنا</h4>
                        <p class="text-muted">أو</p>
                        <button type="button" class="btn btn-primary" onclick="document.getElementById('fileInput').click()">
                            <i class="fas fa-folder-open"></i> اختر الملفات
                        </button>
                        <input type="file" id="fileInput" multiple accept=".xlsx,.xls" style="display: none;">
                        <p class="text-muted mt-2 mb-0">يدعم: .xlsx, .xls | الحد الأقصى: 10MB لكل ملف</p>
                    </div>

                    <!-- قائمة الملفات المحددة -->
                    <div id="fileListContainer" style="display: none;" class="mt-3">
                        <h6>الملفات المحددة:</h6>
                        <ul class="file-list" id="fileList"></ul>
                        <button type="button" class="btn btn-success btn-lg w-100" id="uploadBtn">
                            <i class="fas fa-upload"></i> رفع واستيراد الآن
                        </button>
                    </div>

                    <!-- Progress -->
                    <div id="progressContainer" class="progress-container" style="display: none;">
                        <div class="alert alert-info">
                            <i class="fas fa-spinner fa-spin"></i> جاري الاستيراد...
                        </div>
                        <div class="progress" style="height: 25px;">
                            <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated"
                                 role="progressbar" style="width: 0%">0%</div>
                        </div>
                    </div>

                    <!-- النتائج -->
                    <div id="resultsContainer" style="display: none;" class="mt-3"></div>
                </div>
            </div>
        </div>

        <!-- آخر العمليات -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="fas fa-history"></i> آخر العمليات</h5>
                </div>
                <div class="card-body" style="max-height: 500px; overflow-y: auto;">
                    @forelse($recentImports as $import)
                    <div class="mb-3 p-2 border-bottom">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="mb-1">{{ $import->file_name }}</h6>
                                <small class="text-muted">{{ $import->created_at->diffForHumans() }}</small>
                            </div>
                            <span class="badge
                                @if($import->status === 'completed') bg-success
                                @elseif($import->status === 'failed') bg-danger
                                @else bg-warning @endif">
                                @if($import->status === 'completed') مكتمل
                                @elseif($import->status === 'failed') فاشل
                                @else جاري @endif
                            </span>
                        </div>
                        @if($import->status === 'completed')
                        <div class="mt-2">
                            <small class="text-muted">
                                <i class="fas fa-plus-circle text-success"></i> {{ $import->new_employees }} جديد
                                <i class="fas fa-sync text-warning mx-2"></i> {{ $import->updated_employees }} محدّث
                            </small>
                        </div>
                        @endif
                        <a href="{{ route('hr.employee-import.show', $import->id) }}"
                           class="btn btn-sm btn-outline-primary mt-2">
                            عرض التفاصيل
                        </a>
                    </div>
                    @empty
                    <p class="text-center text-muted">لا توجد عمليات سابقة</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('fileInput');
    const fileList = document.getElementById('fileList');
    const fileListContainer = document.getElementById('fileListContainer');
    const uploadBtn = document.getElementById('uploadBtn');
    const strategySelect = document.getElementById('strategy');
    const strategyDescription = document.getElementById('strategy-description');

    let selectedFiles = [];

    // وصف الاستراتيجيات
    const strategyDescriptions = {
        'create-only': 'سيتم إضافة الموظفين الجدد فقط وتخطي الموظفين الموجودين',
        'update-existing': 'سيتم تحديث بيانات الموظفين الموجودين فقط وتخطي الموظفين الجدد',
        'create-or-update': 'سيتم إضافة الموظفين الجدد وتحديث بيانات الموظفين الموجودين',
        'merge-smart': 'سيتم دمج البيانات بذكاء - اختيار الأحدث والأكمل'
    };

    // تحديث وصف الاستراتيجية
    strategySelect.addEventListener('change', function() {
        strategyDescription.textContent = strategyDescriptions[this.value];
    });

    // منع السلوك الافتراضي
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropZone.addEventListener(eventName, preventDefaults, false);
    });

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    // تأثيرات السحب
    ['dragenter', 'dragover'].forEach(eventName => {
        dropZone.addEventListener(eventName, () => dropZone.classList.add('dragover'));
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropZone.addEventListener(eventName, () => dropZone.classList.remove('dragover'));
    });

    // معالجة الإفلات
    dropZone.addEventListener('drop', handleDrop);
    fileInput.addEventListener('change', handleFileSelect);

    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        handleFiles(files);
    }

    function handleFileSelect(e) {
        const files = e.target.files;
        handleFiles(files);
    }

    function handleFiles(files) {
        selectedFiles = Array.from(files).filter(file =>
            file.name.endsWith('.xlsx') || file.name.endsWith('.xls')
        );

        if (selectedFiles.length === 0) {
            alert('يرجى اختيار ملفات Excel صالحة (.xlsx, .xls)');
            return;
        }

        displayFileList();
        fileListContainer.style.display = 'block';
    }

    function displayFileList() {
        fileList.innerHTML = '';
        selectedFiles.forEach((file, index) => {
            const li = document.createElement('li');
            li.className = 'file-item';
            li.innerHTML = `
                <div>
                    <i class="fas fa-file-excel text-success"></i>
                    <strong>${file.name}</strong>
                    <small class="text-muted">(${formatFileSize(file.size)})</small>
                </div>
                <button type="button" class="btn btn-sm btn-danger" onclick="removeFile(${index})">
                    <i class="fas fa-times"></i>
                </button>
            `;
            fileList.appendChild(li);
        });
    }

    window.removeFile = function(index) {
        selectedFiles.splice(index, 1);
        if (selectedFiles.length === 0) {
            fileListContainer.style.display = 'none';
        } else {
            displayFileList();
        }
    };

    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
    }

    // رفع الملفات
    uploadBtn.addEventListener('click', async function() {
        if (selectedFiles.length === 0) {
            alert('يرجى اختيار ملف واحد على الأقل');
            return;
        }

        const formData = new FormData();
        const strategy = strategySelect.value;

        if (selectedFiles.length === 1) {
            formData.append('file', selectedFiles[0]);
            formData.append('strategy', strategy);
            await uploadSingleFile(formData);
        } else {
            selectedFiles.forEach(file => formData.append('files[]', file));
            formData.append('strategy', strategy);
            await uploadMultipleFiles(formData);
        }
    });

    async function uploadSingleFile(formData) {
        showProgress();

        try {
            const response = await fetch('{{ route('hr.employee-import.upload') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                // بدء المراقبة
                updateProgressMessage('تم رفع الملف بنجاح. جاري المعالجة...');
                monitorImportProgress(result.batch_id);
            } else {
                hideProgress();
                showError(result.message);
            }
        } catch (error) {
            hideProgress();
            showError('حدث خطأ في الاتصال بالخادم: ' + error.message);
        }
    }

    async function uploadMultipleFiles(formData) {
        showProgress();

        try {
            const response = await fetch('{{ route('hr.employee-import.upload-multiple') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                // بدء المراقبة لكل ملف
                updateProgressMessage('تم رفع الملفات بنجاح. جاري المعالجة...');
                monitorMultipleImports(result.imports);
            } else {
                hideProgress();
                showError(result.message || 'فشل الاستيراد');
            }
        } catch (error) {
            hideProgress();
            showError('حدث خطأ في الاتصال بالخادم: ' + error.message);
        }
    }

    function showProgress() {
        document.getElementById('progressContainer').style.display = 'block';
        uploadBtn.disabled = true;
    }

    function hideProgress() {
        document.getElementById('progressContainer').style.display = 'none';
        uploadBtn.disabled = false;
    }

    function updateProgressMessage(message) {
        document.querySelector('#progressContainer .alert').innerHTML =
            `<i class="fas fa-spinner fa-spin"></i> ${message}`;
    }

    function updateProgressBar(percentage) {
        const progressBar = document.getElementById('progressBar');
        progressBar.style.width = percentage + '%';
        progressBar.textContent = Math.round(percentage) + '%';
    }

    // مراقبة تقدم استيراد واحد
    async function monitorImportProgress(batchId) {
        const checkStatus = async () => {
            try {
                const response = await fetch('{{ route('hr.employee-import.status', 987654321) }}'.replace('987654321', batchId), {
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });

                const status = await response.json();

                // تحديث شريط التقدم
                if (status.progress !== undefined) {
                    updateProgressBar(status.progress);
                }

                // التحقق من الحالة
                if (status.completed) {
                    hideProgress();
                    showSuccess(status.stats);
                    return;
                } else if (status.failed) {
                    hideProgress();
                    showError('فشل الاستيراد. يرجى التحقق من السجلات للمزيد من التفاصيل.');
                    return;
                }

                // الاستمرار في المراقبة
                setTimeout(checkStatus, 2000); // كل ثانيتين

            } catch (error) {
                console.error('خطأ في مراقبة التقدم:', error);
                setTimeout(checkStatus, 2000);
            }
        };

        checkStatus();
    }

    // مراقبة ملفات متعددة
    async function monitorMultipleImports(imports) {
        let completedCount = 0;
        let totalImports = imports.length;

        const checkAllStatus = async () => {
            let allCompleted = true;
            let anyFailed = false;

            for (const imp of imports) {
                try {
                    const response = await fetch('{{ route('hr.employee-import.status', 987654321) }}'.replace('987654321', imp.batch_id), {
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    });

                    const status = await response.json();

                    if (!status.completed && !status.failed) {
                        allCompleted = false;
                    }

                    if (status.failed) {
                        anyFailed = true;
                    }
                } catch (error) {
                    allCompleted = false;
                }
            }

            const progress = (completedCount / totalImports) * 100;
            updateProgressBar(progress);

            if (allCompleted) {
                hideProgress();
                if (anyFailed) {
                    showError('تم إكمال بعض الملفات مع وجود أخطاء. يرجى مراجعة السجلات.');
                } else {
                    showSuccess({ message: 'تم استيراد جميع الملفات بنجاح' });
                }
                return;
            }

            setTimeout(checkAllStatus, 3000);
        };

        checkAllStatus();
    }

    function showSuccess(data) {
        const stats = data || {};
        const message = data.message || 'تم الاستيراد بنجاح!';

        document.getElementById('resultsContainer').innerHTML = `
            <div class="alert alert-success">
                <h5><i class="fas fa-check-circle"></i> ${message}</h5>
                ${stats.total !== undefined ? `
                <hr>
                <div class="row">
                    <div class="col-md-3 text-center">
                        <h4>${stats.total || 0}</h4>
                        <small>إجمالي</small>
                    </div>
                    <div class="col-md-3 text-center">
                        <h4 class="text-success">${stats.new || 0}</h4>
                        <small>جديد</small>
                    </div>
                    <div class="col-md-3 text-center">
                        <h4 class="text-warning">${stats.updated || 0}</h4>
                        <small>محدّث</small>
                    </div>
                    <div class="col-md-3 text-center">
                        <h4 class="text-danger">${stats.failed || 0}</h4>
                        <small>فاشل</small>
                    </div>
                </div>
                ` : ''}
                <div class="mt-3">
                    <a href="{{ route('hr.employee-import.history') }}" class="btn btn-primary">
                        عرض التفاصيل الكاملة
                    </a>
                </div>
            </div>
        `;
        document.getElementById('resultsContainer').style.display = 'block';

        // إعادة تعيين الملفات
        selectedFiles = [];
        fileListContainer.style.display = 'none';
        fileInput.value = '';

        // تحديث الصفحة بعد 5 ثواني
        setTimeout(() => location.reload(), 5000);
    }

    function showError(message) {
        document.getElementById('resultsContainer').innerHTML = `
            <div class="alert alert-danger">
                <h5><i class="fas fa-exclamation-circle"></i> فشل الاستيراد</h5>
                <p>${message}</p>
            </div>
        `;
        document.getElementById('resultsContainer').style.display = 'block';
    }
});
</script>
</x-app-layout>
