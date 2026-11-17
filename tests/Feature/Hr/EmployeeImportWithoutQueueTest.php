<?php

use App\Models\HR\EmployeeImportLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

/*
 * الاستيراد مع hr.use_queue = false ينفذ داخل الطلب، وما يحتاج queue:work.
 * الـ Queue مضبوط على database (نفس .env): لو انرسل Job كان ينضاف لجدول jobs ويبقى معلّق.
 */

beforeEach(function () {
    $this->withoutMiddleware([
        \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
        \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
    ]);
});

test('an Excel import completes inside the request when the queue is disabled', function () {
    config(['hr.use_queue' => false, 'queue.default' => 'database']);

    foreach (range(1, 10) as $g) {
        DB::table('job_grade')->insert(['id' => $g, 'job_grade' => "G{$g}"]);
    }
    foreach (range(1, 11) as $s) {
        DB::table('career_stage')->insert(['id' => $s, 'career_stage' => "S{$s}"]);
    }

    $user = User::forceCreate([
        'name' => 'importer', 'email' => 'importer@example.test', 'password' => bcrypt('secret'),
        'department_id' => 1, 'url_address' => str_repeat('b', 60), 'Status' => 'active',
    ]);
    foreach (['hr-employee-import-upload', 'hr-employee-import-index'] as $permission) {
        Permission::findOrCreate($permission);
    }
    $user->givePermissionTo(['hr-employee-import-upload', 'hr-employee-import-index']);

    // ملف Excel حقيقي، يكتبه نفس مكتبة xlsx (Node) اللي يقرأ بيها الاستيراد
    $path = tempnam(sys_get_temp_dir(), 'imp') . '.xlsx';
    $rows = json_encode([[
        'الرقم الوظيفي' => '990001', 'الاسم الثلاثي' => 'موظف تجربة الاستيراد',
        'الدرجة الوظيفية' => 7, 'مرحلة الراتب' => 2,
        'المباشرة لأول مرة' => '1/2/2015', 'تاريخ الحصول على الدرجة' => '1/2/2020', 'أستحقاق قديم' => '1/2/2025',
    ]], JSON_UNESCAPED_UNICODE);
    // السكربت بملف: اقتباس "node -e" على Windows يخرّب النص العربي
    $script = $path . '.js';
    file_put_contents($script, sprintf(
        "const X=require(%s);const wb=X.utils.book_new();X.utils.book_append_sheet(wb,X.utils.json_to_sheet(%s),'s');X.writeFile(wb,%s)",
        json_encode(base_path('node_modules/xlsx')), $rows, json_encode($path)
    ));
    exec('node ' . escapeshellarg($script), $out, $code);
    @unlink($script);
    expect($code)->toBe(0);

    // جداول المراجع (facilitys، الجنس، ...) فارغة بقاعدة الاختبار، وقيم employees الافتراضية تأشر عليها
    DB::statement('SET FOREIGN_KEY_CHECKS=0');

    $response = $this->actingAs($user)->post(route('hr.employee-import.upload'), [
        'file' => new UploadedFile($path, 'employees.xlsx', null, null, true),
        'strategy' => 'create-or-update',
    ])->assertOk()->json();

    expect($response['success'])->toBeTrue()
        ->and($response['message'])->toBe('تم الاستيراد بنجاح')
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(EmployeeImportLog::find($response['import_log_id'])->status)->toBe('completed')
        ->and(DB::table('employees')->where('job_number', '990001')->value('full_name'))->toBe('موظف تجربة الاستيراد');

    // أول فحص من الصفحة يلكاه مكتمل، فما تبقى تنتظر
    $status = $this->actingAs($user)->get(route('hr.employee-import.status', $response['batch_id']))->assertOk()->json();
    expect($status['completed'])->toBeTrue()
        ->and($status['stats']['new'])->toBe(1);

    DB::statement('SET FOREIGN_KEY_CHECKS=1');
    @unlink($path);
});
