<?php

use App\Services\Import\EmployeeImportService;

/*
 * ملف حقيقي (قاعدة علاوات وترفيعات 2026) أعلن نطاق A1:EG1048572 لـ 1375 صف،
 * و sheet_to_json لف على المليون صف: القراءة أخذت ~3 دقائق والصفحة بقت "جاري الاستيراد".
 * readExcelFile لازم يقص النطاق على البيانات الفعلية.
 */
test('readExcelFile ignores an inflated sheet range', function () {
    $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ملف نطاق كبير ' . uniqid() . '.xlsx';
    $script = tempnam(sys_get_temp_dir(), 'mk') . '.js';
    file_put_contents($script, sprintf(
        "const X=require(%s);const rows=[];for(let i=1;i<=500;i++)rows.push({'الاسم':'موظف '+i,'الرقم':i});"
        . "const ws=X.utils.json_to_sheet(rows);ws['!ref']='A1:EG1048572';"
        . "const wb=X.utils.book_new();X.utils.book_append_sheet(wb,ws,'s');X.writeFile(wb,process.argv[2])",
        json_encode(base_path('node_modules/xlsx'))
    ));
    exec('node ' . escapeshellarg($script) . ' ' . escapeshellarg($path), $out, $code);
    @unlink($script);
    expect($code)->toBe(0);

    $start = microtime(true);
    $rows = (new EmployeeImportService())->readExcelFile($path);
    $seconds = microtime(true) - $start;
    @unlink($path);

    expect($rows)->toHaveCount(500)
        ->and($rows[0])->toBe(['الاسم' => 'موظف 1', 'الرقم' => 1])
        ->and($rows[499]['الرقم'])->toBe(500)
        ->and($seconds)->toBeLessThan(10);
});

// عمود "اناث" فارغ = ذكر، فلازم الخلية الفارغة توصل null بدل ما يختفي مفتاحها
test('readExcelFile keeps empty cells as null', function () {
    $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'اناث ' . uniqid() . '.xlsx';
    $script = tempnam(sys_get_temp_dir(), 'mk') . '.js';
    file_put_contents($script, sprintf(
        "const X=require(%s);const ws=X.utils.aoa_to_sheet([['الاسم الثلاثي','اناث'],['زينب',1],['علي',null]]);"
        . "const wb=X.utils.book_new();X.utils.book_append_sheet(wb,ws,'s');X.writeFile(wb,process.argv[2])",
        json_encode(base_path('node_modules/xlsx'))
    ));
    exec('node ' . escapeshellarg($script) . ' ' . escapeshellarg($path), $out, $code);
    @unlink($script);
    expect($code)->toBe(0);

    $rows = (new EmployeeImportService())->readExcelFile($path);
    @unlink($path);

    expect($rows)->toBe([
        ['الاسم الثلاثي' => 'زينب', 'اناث' => 1],
        ['الاسم الثلاثي' => 'علي', 'اناث' => null],
    ]);
});
