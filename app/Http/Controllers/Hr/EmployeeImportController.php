<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;
use App\Jobs\ImportEmployeesJob;
use App\Models\HR\EmployeeImportLog;
use App\Services\Import\EmployeeImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EmployeeImportController extends Controller
{
    protected EmployeeImportService $importService;

    public function __construct()
    {
        $this->importService = new EmployeeImportService();
    }

    /**
     * عرض صفحة الاستيراد
     */
    public function index()
    {
        // الحصول على آخر 10 عمليات استيراد
        $recentImports = EmployeeImportLog::with('user')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // إحصائيات عامة
        $stats = [
            'total_imports' => EmployeeImportLog::count(),
            'successful' => EmployeeImportLog::where('status', 'completed')->count(),
            'failed' => EmployeeImportLog::where('status', 'failed')->count(),
            'total_employees_imported' => EmployeeImportLog::sum('new_employees'),
            'total_employees_updated' => EmployeeImportLog::sum('updated_employees'),
        ];

        return view('hr.employee-import.index', compact('recentImports', 'stats'));
    }

    /**
     * رفع ملف واحد
     */
    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls|max:10240', // 10MB max
            'strategy' => 'required|in:create-only,update-existing,create-or-update,merge-smart',
        ]);

        // حفظ الملف بشكل دائم (سيتم حذفه بعد المعالجة)
        $file = $request->file('file');
        $fileName = time() . '_' . $file->getClientOriginalName();
        $filePath = $file->storeAs('imports/pending', $fileName);
        $fullPath = storage_path('app/' . $filePath);

        // إنشاء سجل للاستيراد
        $importLog = EmployeeImportLog::create([
            'file_name' => $fileName,
            'file_path' => $fullPath,
            'strategy' => $request->input('strategy'),
            'status' => 'pending',
            'user_id' => auth()->id(),
        ]);

        $ok = $this->runImport($fullPath, $request->input('strategy'), $importLog->id);

        return response()->json([
            'success' => $ok,
            'message' => $this->importMessage($ok, $importLog->id),
            'import_log_id' => $importLog->id,
            'batch_id' => $importLog->batch_id,
        ]);
    }

    /**
     * تشغيل الاستيراد: بالخلفية إذا config('hr.use_queue')، وإلا مباشرة داخل الطلب.
     * يرجع false إذا فشل التنفيذ المباشر (السجل ينعلّم failed داخل الـ Job).
     */
    private function runImport(string $fullPath, string $strategy, int $importLogId): bool
    {
        if (config('hr.use_queue', false)) {
            ImportEmployeesJob::dispatch($fullPath, $strategy, auth()->id(), $importLogId);
            return true;
        }

        @set_time_limit(0);

        try {
            ImportEmployeesJob::dispatchSync($fullPath, $strategy, auth()->id(), $importLogId);
            return true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('فشل الاستيراد المباشر', [
                'import_log_id' => $importLogId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    private function importMessage(bool $ok, int $importLogId): string
    {
        if (config('hr.use_queue', false)) {
            return 'تم رفع الملف بنجاح. جاري المعالجة في الخلفية...';
        }

        if (!$ok) {
            // markAsFailed يخزن السبب بـ notes
            $error = EmployeeImportLog::find($importLogId)?->notes;
            return 'فشل الاستيراد' . ($error ? ': ' . $error : '');
        }

        return 'تم الاستيراد بنجاح';
    }

    /**
     * رفع ملفات متعددة
     */
    public function uploadMultiple(Request $request)
    {
        $request->validate([
            'files' => 'required|array|min:1',
            'files.*' => 'file|mimes:xlsx,xls|max:10240',
            'strategy' => 'required|in:create-only,update-existing,create-or-update,merge-smart',
        ]);

        $importLogs = [];

        // حفظ الملفات وإنشاء مهام منفصلة لكل ملف
        foreach ($request->file('files') as $index => $file) {
            $fileName = time() . '_' . $index . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs('imports/pending', $fileName);
            $fullPath = storage_path('app/' . $filePath);

            // إنشاء سجل للاستيراد
            $importLog = EmployeeImportLog::create([
                'file_name' => $fileName,
                'file_path' => $fullPath,
                'strategy' => $request->input('strategy'),
                'status' => 'pending',
                'user_id' => auth()->id(),
            ]);

            $ok = $this->runImport($fullPath, $request->input('strategy'), $importLog->id);

            $importLogs[] = [
                'id' => $importLog->id,
                'batch_id' => $importLog->batch_id,
                'file_name' => $fileName,
                'success' => $ok,
            ];
        }

        $failed = count(array_filter($importLogs, fn ($log) => !$log['success']));

        return response()->json([
            'success' => $failed === 0,
            'message' => config('hr.use_queue', false)
                ? 'تم رفع الملفات بنجاح. جاري المعالجة في الخلفية...'
                : ($failed === 0 ? 'تم استيراد جميع الملفات بنجاح' : "فشل استيراد {$failed} من " . count($importLogs) . ' ملف'),
            'imports' => $importLogs,
        ]);
    }

    /**
     * عرض تفاصيل عملية استيراد
     */
    public function show($id)
    {
        $importLog = EmployeeImportLog::with(['user', 'sources.employee'])
            ->findOrFail($id);

        return view('hr.employee-import.show', compact('importLog'));
    }

    /**
     * عرض جميع عمليات الاستيراد
     */
    public function history()
    {
        $imports = EmployeeImportLog::with('user')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('hr.employee-import.history', compact('imports'));
    }

    /**
     * الحصول على حالة الاستيراد (للتحديث المباشر)
     */
    public function status($batchId)
    {
        $importLog = EmployeeImportLog::where('batch_id', $batchId)->firstOrFail();

        return response()->json([
            'status' => $importLog->status,
            'progress' => $importLog->progress_percentage,
            'stats' => [
                'total' => $importLog->total_rows,
                'new' => $importLog->new_employees,
                'updated' => $importLog->updated_employees,
                'skipped' => $importLog->skipped_rows,
                'failed' => $importLog->failed_rows,
            ],
            'completed' => $importLog->status === 'completed',
            'failed' => $importLog->status === 'failed',
        ]);
    }

    /**
     * تنزيل تقرير الأخطاء
     */
    public function downloadErrors($id)
    {
        $importLog = EmployeeImportLog::findOrFail($id);

        if (empty($importLog->errors)) {
            return back()->with('error', 'لا توجد أخطاء في هذا الاستيراد');
        }

        $errors = $importLog->errors;
        $csv = "رقم الصف,الخطأ,التاريخ\n";

        foreach ($errors as $error) {
            $csv .= sprintf(
                "%d,\"%s\",\"%s\"\n",
                $error['row'],
                str_replace('"', '""', $error['error']),
                $error['timestamp']
            );
        }

        return response($csv)
            ->header('Content-Type', 'text/csv; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="errors_' . $importLog->id . '.csv"')
            ->header('Content-Transfer-Encoding', 'binary');
    }

    /**
     * حذف سجل استيراد
     */
    public function destroy($id)
    {
        $importLog = EmployeeImportLog::findOrFail($id);
        $importLog->delete();

        return redirect()->route('hr.employee-import.history')
            ->with('success', 'تم حذف سجل الاستيراد بنجاح');
    }
}
