// يقرأ أول شيت من ملف Excel ويطبع صفوفه JSON (يستدعيه EmployeeImportService::readExcelFile).
// الاستخدام: node read-excel.cjs <path>
//
// بعض الملفات تعلن نطاق (!ref) أكبر بكثير من بياناتها (مثلاً A1:EG1048572 لـ 1375 صف فعلي)،
// و sheet_to_json يلف على النطاق المعلن كله، فالقراءة تاخذ دقائق. لذلك نحسب النطاق من الخلايا الفعلية.
const XLSX = require('xlsx');

const workbook = XLSX.readFile(process.argv[2]);
const worksheet = workbook.Sheets[workbook.SheetNames[0]];

let maxRow = -1;
let maxCol = -1;
for (const key of Object.keys(worksheet)) {
    if (key[0] === '!') continue;
    const cell = worksheet[key];
    if (cell.v === undefined || cell.v === null || cell.v === '') continue;
    const { r, c } = XLSX.utils.decode_cell(key);
    if (r > maxRow) maxRow = r;
    if (c > maxCol) maxCol = c;
}

if (maxRow < 0) {
    process.stdout.write('[]');
    process.exit(0);
}

const declared = XLSX.utils.decode_range(worksheet['!ref'] || 'A1');
worksheet['!ref'] = XLSX.utils.encode_range({
    s: declared.s,
    e: { r: Math.min(maxRow, declared.e.r), c: Math.min(maxCol, declared.e.c) },
});

// defval: الخلية الفارغة توصل null بدل ما يختفي مفتاحها، حتى نميّز "العمود موجود وفارغ"
// (مثلاً عمود "اناث": فارغ = ذكر) عن "الملف ما بيه العمود".
process.stdout.write(JSON.stringify(XLSX.utils.sheet_to_json(worksheet, { defval: null })));
