# موديول الموارد البشرية (HR)

> مرجع للجلسات القادمة. يوثّق الحدود بين الطبقات ونقاط الدخول فقط، مو كل دالة.
> آخر تحديث: 2026-11-18.

## 1. الغرض وأهم الميزات

الموديول يدير **المسار الوظيفي لموظفي الدولة** حسب قانون الخدمة العراقي: الدرجة (`job_grade_id`، **1 = أعلى درجة، 10 = أدنى**) والمرحلة (`career_stage_id`) والراتب الاسمي، ويحسب **تاريخ العلاوة القادمة** و**تاريخ الترفيع القادم** لكل موظف.

الميزات: الإجازات (مع الانفكاك والمباشرة)، الغيابات، العقوبات، كتب الشكر، الأوامر الإدارية للعلاوات والترفيعات، احتساب الشهادة والتسريع، الدورات التدريبية، المسار الوظيفي (timeline)، تصحيح البيانات، استيراد الموظفين من Excel، مراقبة إعادة الحساب، والسلّم الوظيفي.

**مواقع الكود** (ما في مجلد مستقل):
`routes/hr/hr.php` (prefix `hr.`) · `app/Http/Controllers/Hr/` · `app/Services/EmployeeCalculation/` · `app/Services/Import/EmployeeImportService.php` · `app/Models/Hr/` · `app/Models/Basic/Employee/Employee.php` · `app/Jobs/` · `config/hr.php` · `database/migrations/hr/` (وجزء بالجذر) · `resources/views/hr/`.
- **ماكو** Policies ولا Events ولا Listeners ولا FormRequests. الـ validation داخل الـ controllers، والصلاحيات `permission:` middleware (spatie) بالـ routes.
- **Tests:** `tests/Feature/Hr/` (Pest). **`HrScenarioTest.php` هو المرجع العملي للقواعد:** 18 حالة (كتب شكر، عقوبات، إجازات، غياب، أوامر علاوات وترفيعات) بقيم متوقعة محسوبة يدوياً؛ أي تعديل على الحسابات لازم يبقيها ناجحة أو يحدّث الحالة عن قصد. الاختبارات تشتغل على قاعدة **`edu_testing`** المفروضة بـ `phpunit.xml`، و`tests/CreatesApplication.php` يرفض أي قاعدة غيرها لأن `RefreshDatabase` يمسح كل الجداول. التشغيل: `php vendor/bin/pest tests/Feature/Hr`. البيانات المرجعية (درجات، مراحل، سلّم، قواعد) تنزرع داخل كل test بـ `DB::table`، و`employees` عنده أعمدة FK بقيم افتراضية لازم تنحط `null` (شوف `hrEmployee()`).

## 2. الـ Models وعلاقاتها

> `php artisan model:show` يحتاج `doctrine/dbal` وهو غير منصّب، فالعلاقات أدناه مأخوذة من كود الـ models.

```
Employee (employees) ─┬─ belongsTo: Facility, Job_Grade, Career_Stage, Job_Title, Academic_Achievement
                      ├─ hasMany: EmployeeLeave, EmployeeAbsence, AcademicPlacementAcceleration, EmployeeCareerTimeline
                      └─ belongsToMany: TrainingCourse (employee_training_course, completion_date)
EmployeeLeave ─ belongsTo Employee, LeaveType            (LeaveType.affects_service: none|allowance|promotion|both)
EmployeeAbsence ─ belongsTo Employee, Job_Grade, Career_Stage   (excluded_dates JSON)
EmployeePenalty ─ belongsTo Employee, PenaltyType, Job_Grade, Career_Stage
PenaltyType (affects_allowance, affects_promotion, can_be_cancelled_by_appreciation)
AppreciationLetter ─ belongsToMany Employee (appreciation_letter_employees) · hasMany Criterion (للجماعي) · hasMany Usage
AppreciationLetterUsage ─ belongsTo Letter, Employee, AdministrativeOrder, EmployeePenalty  (used_for, used_at_grade, months_credited)
AdministrativeOrder ─ hasMany AdministrativeOrderDetail (from/to grade+stage, old/new salary) · belongsTo User ×5
AllowanceHistory / PromotionHistory ─ belongsTo Employee     (السجل التاريخي، مصدر "تاريخ البداية" بالحسابات)
AcademicPlacementOrder ─ hasMany Detail ─ (Acceleration ─ belongsTo TrainingCourse)
EmployeeCareerTimeline ─ belongsTo Employee, AdministrativeOrder, Job_Grade/Career_Stage/Job_Title (from/to)
JobGradeRule (max_allowances, required_months, can_promote) · JobTitleRule ─ JobCategory, Job_Title (next title)
RecalculationLock · EmployeeImportLog ─ hasMany EmployeeImportSource · EmployeeDataCorrection · EmployeeAccelerationImport
```
الراتب يجي من `App\Models\Financial\Salary_Scale` (grade × stage)، وهذي هي نقطة التماس الوحيدة مع موديول الرواتب.

## 3. Feature Map

| الميزة | Route (`hr.*`) | Controller | Service | Models | Jobs |
|---|---|---|---|---|---|
| إجازات | `leaves.*` | `LeaveController` | `LeaveService` | EmployeeLeave, LeaveType | — |
| غيابات | `absences.*` | `AbsenceController` | `AbsenceService` | EmployeeAbsence | — |
| عقوبات | `penalties.*` | `PenaltyController` | `PenaltyService` | EmployeePenalty, PenaltyType, AppreciationLetterUsage | — |
| كتب شكر | `appreciation-letters.*` | `AppreciationLetterController` | `AppreciationService` + `EmployeeRecalculationService` | AppreciationLetter, Criterion, Usage | `RecalculateEmployeesBatchJob` (للجماعي) |
| علاوة/ترفيع فردي | `promotions.*` | `EmployeePromotionController` | `AllowanceCalculationService`, `PromotionCalculationService`, `PromotionLimitService` | AllowanceHistory, PromotionHistory, JobGradeRule | `RecalculateEmployeesBatchJob` (لإعادة حساب الكل) |
| أوامر إدارية جماعية | `administrative-orders.*` | `AdministrativeOrderController` | `AdministrativeOrderService` | AdministrativeOrder(+Detail), RecalculationLock | `ExecuteAdministrativeOrderJob` |
| احتساب شهادة | `academic-placement.*` | `AcademicPlacementController` | `AcademicPlacementOrderService`, `AcademicPlacementService` | AcademicPlacementOrder/Detail/History | — |
| تسريع | `acceleration.*`, `acceleration-import.*` | `AccelerationManagementController`, `AccelerationImportController` | `AccelerationService`, `AcademicPlacementOrderService` | AcademicPlacementAcceleration, EmployeeAccelerationImport | — |
| مسار وظيفي | `career-timeline.*` | `CareerTimelineController` | `CareerTimelineService` (`correctStage`, `cascadeRecalculate`) | EmployeeCareerTimeline | — |
| تصحيح بيانات | `employee-data-correction.*` | `EmployeeDataCorrectionController` | `EmployeeRecalculationService` | EmployeeDataCorrection | — |
| استيراد Excel | `employee-import.*` | `EmployeeImportController` | `EmployeeImportService` (2981 سطر) | EmployeeImportLog/Source | `ImportEmployeesJob` |
| مراقبة الحساب | `monitor.*` | `RecalculationMonitorController` | (مباشرة على `jobs`/`failed_jobs`) | RecalculationLock | — |
| بحث/تفاصيل موظف | `employee-details.*`, `employees.*` | `EmployeeSearchAndDetailsController`, `EmployeeSearchController` | كل خدمات الحساب (قراءة) | — | — |
| إعدادات | `job-categories.*`, `job-title-rules.*`, `training-courses.*`, `salary-scale.index`, `dashboard` | بنفس الاسم | — | JobCategory, JobTitleRule, TrainingCourse, JobGradeRule | — |

CRUD الموظف نفسه موجود خارج الموديول: `routes/basic/employee.php` → `Basic\EmployeeController`.
Artisan: `employees:recalculate`، `employees:import`، `acceleration:process`، `recalculation:clean-old`، `hr:fake-dates`، `fix:employee-acceleration`، `employees:update-academic-achievements`. **ولا واحد منها مجدول** بـ `Kernel.php`.

## 4. قواعد العمل

**نقطة المركز:** `EmployeeRecalculationService::recalculateSingleEmployee()` تكتب على الموظف `next_allowance_date` و`next_promotion_date` و`total_appreciation_months` و`total_penalty_months`. **أي تغيير** (إجازة، غياب، عقوبة، شكر، تصحيح) يستدعيها بعده.

**العلاوة** (`AllowanceCalculationService::calculateNextAllowanceDate`):
`start + 12 − شهر_الشكر + تأخير_العقوبة`، وبعدها `+ أشهر الإجازات المؤثرة`، وبعدها `+ أيام الغياب/30` (يُقرّب للأعلى).
- `start` = آخر `allowance_date` بالدرجة، وإذا ماكو فـ `career_stage_date`، وإذا ماكو فـ `job_grade_date`، وإذا ماكو فـ `appointment_date`.
- ماكو علاوة إذا: عنده تسريع نشط، أو وصل الحد، أو `max_allowances` امتلأت والترفيع باقي عليه أقل من 12 شهر (`config hr.allowances.*`).

**الترفيع** (`PromotionCalculationService`): `gradeStart + JobGradeRule.required_months − شكر(max 12) + عقوبة`، ثم تُضاف الإجازات والغيابات (فلترة بالدرجة فقط).
- الأهلية تحتاج: درجة > 1، `can_promote`، ما واصل حد الشهادة (`PromotionLimitService`)، ماكو إجازة أو غياب نشط، و**دورة تدريبية مكتملة بالدرجة الحالية** (حملة الماجستير والدكتوراه، IDs 9 و10، معفيين منها).
- الترفيع: `grade − 1`، `stage = 1`، والراتب من `Salary_Scale`، والعنوان من `JobTitleRule`.

**كتب الشكر:** الاعتيادي = شهر واحد، ورئيس الوزراء = 6 أشهر. الحد: 3 اعتيادي بدون PM، أو 6+2 مع PM واحد، أو 12 مع اثنين. الكتاب الجماعي ينطبق حسب `criteria` (`appliesToEmployee`).
- **بس الكتب الصادرة (`status = issued`) تنحسب أو تنستعمل:** `AppreciationLetter::issued()` بكل حسابات `AppreciationService` وبإلغاء العقوبة. `getEmployeeAppreciationLetters` يرجع المسودات للعرض (مع حقل `status`)، و`getAvailable*Letters` تفلترها.
- **الكتاب يُستخدم مرة وحدة:** أي سجل بـ `AppreciationLetterUsage` للموظف = الكتاب مستعمل (علاوة، ترفيع، أو إلغاء عقوبة). `regularUsages`/`pmUsages` (deprecated) صارت = `usages()`.

**العقوبات:** تُطبَّق **العقوبة الأشد فقط** (المادة 9 ثانياً)، مو مجموعها. الإلغاء بالشكر (المادة 21): لفت نظر يحتاج كتاب واحد، والإنذار يحتاج كتابين، فقط إذا `can_be_cancelled_by_appreciation`. الدرجة والمرحلة وقت العقوبة تُحفظ ويُفلتر عليها، والـ `null` القديم يدخل بالفلترة.

**الإجازة:** ما تأثر إلا **بعد الانفكاك** (`recordRelease`)، والمباشرة (`recordReturn`) تحدد نهايتها. التأثير حسب `LeaveType.affects_service`.
- ⚠️ **سؤال مفتوح:** مدة الإجازة تنحسب بـ `diffInMonths` (Carbon 2)، وهي ترجع **أشهر كاملة** وتشيل الكسر لكل إجازة، فإجازة 24 يوم = صفر. أما الغياب فينحسب بالأيام ÷ 30 ويتقرّب للأعلى، يعني 24 يوم غياب = شهر. هذا مو مصلَّح لأنه قرار قانوني. على `edu` إجازة مؤثرة وحدة (سنة كاملة، #155)، فما يأثر هسه.

**حالات الطلبات:**
- Leave / Absence: `active → completed | cancelled`.
- Penalty: `active → expired | cancelled` (`cancellation_reason`: administrative | appreciation).
- AppreciationLetter: `draft → issued` (مرحلة "الصادرة" انحذفت).
- AdministrativeOrder (علاوة): `draft → pending → issued → executed`.
- AdministrativeOrder (ترفيع) وAcademicPlacementOrder: `draft → pending_protocol → protocol → pending_decision → decision → pending_order → issued → executed`.
- Acceleration: `pending → eligible → executed | cancelled`.
- RecalculationLock: `queued | processing → completed | failed`.

**المستحقين لحد تاريخ (`until_date`، 2026-11-18):** صفحتا إنشاء قائمة العلاوات والترفيعات بيهن حقل تاريخ (GET `?until_date=Y-m-d`، الافتراضي اليوم) حتى يحضّرون القوائم قبل موعدها. يمر لـ API المعاينة (`api.eligible-allowances/promotions`) ولـ `store` (حقل مخفي)، وبالخدمة `getEligibleEmployeesFor*($ids, $limit, $untilDate)` و`create*Order($ids, $untilDate)` يبدّل `now()` بشرط `next_*_date <= $untilDate`. الفارغ أو الغلط = اليوم (`AdministrativeOrderController::untilDate`). تاريخ الاستحقاق بالتفصيل يبقى تاريخ الموظف نفسه، فالتنفيذ (`eligibility_date`) ما يتأثر. مثبّت بـ `AdministrativeOrderCreationTest` (يحتاج `hrEmployee` من `AdministrativeOrderExecutionTest`، فشغّل مجلد `tests/Feature/Hr` كامل).
- **الموظف بقائمة مفتوحة ما يطلع بقائمة ثانية** (`employeesInOpenOrders`): يُستبعد من المستحقين كل موظف إله تفصيل حالته مو `executed` بأمر من نفس النوع غير محذوف. قبل (2026-11-18) ماكو هالاستبعاد، فتاريخ استحقاقه يبقى قديم لحد التنفيذ ويطلع بقائمتين، والتحضير المسبق يخلي هالشي أكثر احتمالاً. حذف المسودة يرجّعه. تفصيل فشل تنفيذه يبقى بأمره (يتنفذ من نفس الأمر).
- **التنفيذ قبل تاريخ الاستحقاق مسموح:** الراتب والمرحلة يتغيرون يوم التنفيذ، بس `career_stage_date`/`job_grade_date` = تاريخ الاستحقاق (مستقبلي)، والاستحقاق الجاي ينحسب منه. الأمر 1 على `edu` تنفذ 2026-11-18 وبيه تاريخ 2026-11-28.
- ⚠️ **اختبار:** رسم صفحة كاملة بالـ layout (`$this->get(...create)`) داخل `AdministrativeOrderCreationTest` خلّى `node` بـ `EmployeeImportWithoutQueueTest` يطلع بكود 1073741845، فالاختبار يستدعي الـ controller ويفحص `getData()` بدل الرسم.

**طباعة الأمر (`administrative-orders/{id}/print`، 2026-11-18):** شكل رسمي A4 عمودي: ترويسة (الأسطر من `config('hr.print.header_lines')`: جمهورية العراق، وزارة التربية، المديرية العامة للتربية في محافظة النجف الأشرف، قسم محو الأمية، شعبة الشؤون الإدارية والمالية والقانونية) + الشعار `public/images/logo.png` + العدد والتاريخ (`administrative_order_number/date`، فارغة قبل الإصدار مع شارة "غير نافذة")، ثم "م/ العلاوة السنوية" أو "م/ الترفيع"، ديباجة (قانون الرواتب 22 لسنة 2008، ومع الترفيع رقم المحضر والقرار إذا موجودين)، الجدول (الدرجة/المرحلة والراتب قبل وبعد من التفصيل نفسه، مو من الموظف الحالي)، التواقيع (`hr.print.signatures`، `name = 'creator'` = منشئ القائمة)، و"صورة منه إلى" (`hr.print.copies_to`). القالب القديم كان يقرأ `order_number/order_date` و`jobGrade->name` وهي مو موجودة، فكانت تطلع فارغة.

**تواريخ تنفيذ الأمر:** `config hr.administrative_orders.*_date_calculation_method` = `eligibility_date` (الافتراضي)، أو `order_date`، أو `execution_date`.

**الصلاحيات:** `permission:hr-<feature>-<action>` لكل route. إعادة الحساب الجماعية تمر عبر `RecalculationLock`، فما تشتغل عمليتين بنفس الوقت إلا إذا `queueIfBusy`.

**Queue أو تنفيذ مباشر:** مفتاح واحد هو `config('hr.use_queue')` (`HR_USE_QUEUE` بـ `.env`، **الافتراضي `false`**، يعني تنفيذ مباشر وما يحتاج `queue:work`). يتحكم بأربع أماكن:
1. **إعادة الحساب الجماعية:** كلها تمر بـ `EmployeeRecalculationService::dispatchRecalculationJobs`. المباشر ينفذ نفس `RecalculateEmployeesBatchJob` بـ `dispatchSync` (مع نفس الـ lock والتقدم)، ويرجع `message` "تمت إعادة حساب N موظف". المستدعون (كتب الشكر، صفحة المراقبة، `promotions.recalculate.all`) يعرضون `$result['message']`.
2. **تنفيذ الأمر الإداري:** `AdministrativeOrderController::execute`، والـ Queue فقط إذا المفتاح مفعّل.
3. **استيراد Excel:** `EmployeeImportController::runImport` (`dispatchSync` + `set_time_limit(0)`). **ما يحتاج `queue:work`** (تأكد 2026-11-18): الصفحة تبقى "جاري المعالجة" لحد ما يخلص الطلب، وبعدها أول فحص لـ `status` يلكاه `completed`. مثبّت بـ `EmployeeImportWithoutQueueTest` (رفع ملف حقيقي والـ queue = `database`، وجدول `jobs` يبقى فارغ). Node يشتغل عادي تحت Apache (SYSTEM، الـ PATH بيه nodejs). الاستيراد الوحيد اللي احتاج worker كان قبل ما ينضاف المفتاح (commit `475862d`). **إذا الصفحة علقت على "جاري الاستيراد" والمفتاح مطفي:** مو الـ queue؛ شوف `node.exe` شغال (ابنه `cmd.exe` تحت Apache) = القراءة بطيئة (§4.0).
4. **إعادة حساب الكل:** `EmployeePromotionController::recalculateAll` يستدعي `dispatchRecalculationJobs(null)` (قبل كان يرسل Job لكل موظف).

مفاتيح `hr.recalculation.use_queue` و`administrative_orders.use_queue_for_recalculation` **ما تحدد Queue**؛ تحدد بس إذا إعادة الحساب تمر بالـ lock أو بحلقة بسيطة. `dispatchRecalculationJobs([])` = ولا موظف، و`null` = الكل.

### 4.0 استيراد Excel (`EmployeeImportService`)
- يقرأ **الورقة الأولى فقط** عبر Node بسكربت `resources/scripts/read-excel.cjs` (`node_modules/xlsx`، المسار يمر بـ `escapeshellarg`). **السكربت يقص `!ref` على الخلايا الفعلية**: ملف "قاعدة علاوات وترفيعات 2026" أعلن `A1:EG1048572` لـ 1375 صف، و`sheet_to_json` لف على المليون صف، فالقراءة أخذت ~3 دقائق تحت Apache والصفحة بقت "جاري الاستيراد" (بدا كأنه ينتظر الـ queue، بس `jobs` كان فارغ). بعد القص: 0.2 ثانية. مثبّت بـ `ReadExcelFileTest`. الأعمدة تنعرف بالعنوان (`mapExcelRowToEmployee`)، و`normalizeRowKeys` يشيل المسافات الزائدة ويطبق `$headerAliases` (مثلاً `استحقاق قديم` = `أستحقاق قديم`).
- **`أستحقاق قديم` = تاريخ آخر علاوة = `career_stage_date`**، وهو أساس كل الحسابات. إذا ماكو `تاريخ الحصول على الدرجة` ينحسب تقديرياً = تاريخ المرحلة − (المرحلة − 1) سنة.
- الموظف ينعرف بـ `الرقم الوظيفي` **أو** `الاسم الثلاثي`. الصف بدون الاثنين ينتخطى (`skipped`).
- **كتب الشكر:** `(7211 في 1/3/2026)` أو `3300في2025/3/1`، والكتاب بدون تاريخ ما ينضاف. **التواريخ النصية يوم/شهر/سنة (عراقي)**، أو سنة/شهر/يوم إذا السنة أولاً.
- **العنوان الوظيفي:** المعلمون من المسار + الدرجة (`resolveTeacherTitleName`)، والباقي مطابقة كاملة (توحيد مسافات و أ/ا) وإلا يبقى فارغ مع تحذير بالسجل. **ماكو مطابقة جزئية**، لأنها كانت تربط "سائق اقدم" بـ "امين صندوق اقدم".
- بعد الاستيراد: `recalculateSingleEmployee`، ثم `createInitialBaseline` (ما يكتب التواريخ بعد التعديل).
- **مسارات المعلمين:** `TeacherJobTitlesSeeder` (فئتان منفصلتان "معلم" و"معلم جامعي"، آمن للتكرار، ويحدّث ربط العنوان التالي بالسلّم كله):
  - "معلم" (دبلوم): خامس=8 … أقدم=3، أقدم ثاني=2 (آخر السلّم).
  - "معلم جامعي" (بكالوريوس): خامس=8 … أقدم=3، أقدم ثاني=2، أقدم أول=1.
  - الدرجتين 2 و1 انضافن 2026-11-18. المصدر: جدول تعديل قانون الملاك 2024 على moj.gov.iq (فيه "الاولى مدرس اقدم اول")، ودليل رواتب الكوادر التربوية. مدونة وحدة تعكس ترتيب "أول" و"ثاني"، فاعتمدنا الجدول الرسمي.
  - "معلم جامعي خامس" (8) مستنتج: المصادر تبدي المعلم الجامعي من الدرجة 7.
  - `resolveTeacherTitleName` بالاستيراد يستعمل نفس السلّم.
  - مسجّل بـ `DatabaseSeeder` (بعد `JobCategoriesSeeder` وقبل `Employee_Seeder`)، فقاعدة جديدة تاخذه تلقائياً.
  - لازم يشتغل على `edu` قبل الاستيراد. **انشغّل على `edu` بـ 2026-11-18:** "معلم" (فئة 36، عناوين 262–267 و274) و"معلم جامعي" (فئة 37، عناوين 268–273 و275–276). وقتها 123 من 155 موظف بدون عنوان وظيفي، لأن الاستيراد صار قبل السيدر.
- **العنوان مطابق بس بدرجة ثانية:** `walkTitleLadderToGrade` يمشي بنفس السلّم (`next_job_title_id`) لحد درجة الموظف. للخلف إذا الموظف أدنى ("م.خ.اقدم" بالدرجة 8 → "موظف خدمات")، وللأمام إذا العنوان قديم بعد ترفيع. إذا السلّم ما يوصل، يبقى المطابق مع تحذير.
- **سلّم "معاون خدمة" بالنظام:** موظف خدمات (8) → معاون خدمة اقدم (7) → معاون خدمة اقدم (6) → رئيس معاون خدمة اقدم (5). صُحّح 6 موظفين بالدرجة 8 (2026-11-17)، والتصحيح مسجّل بـ `employee_data_corrections`.
- **اختصارات العناوين** (`expandTitleAbbreviations`، معتمدة من المستخدم): `م.ر.` = معاون رئيس، `م.خ.` = معاون خدمة، `م.` = معاون.
- **عمود `العقوبات` كرقم فقط** (`penaltyFromMonthsColumn`): يتحول لعقوبة نوعها `base_delay_months` = الرقم (3 لفت نظر، 6 إنذار، 12 توبيخ)، بتاريخ `career_stage_date` ورقم أمر "مستورد" (مستنتج، يحتاج تدقيق). إذا الملاحظات بيها إجازة، الرقم = تأخير إجازة (`processLeaves`).
- `الملاحظات` تنقرأ كنص حر (إجازات، دورات، تسريع)، والنصوص المعقدة (قطع إجازة، فترة مدورة) **تنفهم غلط**.
- **عمود `أستحقاق جديد` بالملف = الاستحقاق القادم (علاوة أو ترفيع، أيهما أول).** الموظف اللي خلص علاوات درجته `next_allowance_date = null` وتاريخه بـ `next_promotion_date`.
- **طريقة التجربة الآمنة** (استُعملت 2026-11-17 على ملف 155 موظف، والنتيجة 147 مطابقة):
  1. انسخ `edu` لـ `edu_testing` (CREATE LIKE + INSERT SELECT مع `NO_AUTO_VALUE_ON_ZERO`، لأن `job_grade` بيها `id=0`).
  2. شغّل الـ seeder والاستيراد مع فرض `database.connections.mysql.database = edu_testing` والتأكد قبل الكتابة.
  3. قارن `next_allowance_date ?? next_promotion_date` مع `أستحقاق جديد`.
  ⚠️ اختبارات Pest تمسح `edu_testing` (`RefreshDatabase`)، فالتجربة تنعاد بعدها.
  النتيجة النهائية للتجربة: 148/155 مطابقة. الـ 7 الباقية معروفة: 13 (كتاب بدون رقم بالملف)، 88 (كتاب مكرر بالملف)، 110 (كتاب قبل بداية المرحلة، سؤال قانوني)، 136/143/147 (الملف ما يحسب كتبهم، سؤال مفتوح)، 156 (قطع إجازة، إدخال يدوي).

### 4.1 تفاصيل العلاوة والترفيع

**حدود الترفيع حسب الشهادة** (`PromotionLimitService::getMaxJobGrade`، يتفعّل بـ `hr.promotion_limits.enabled`):

| الشهادة (`academic_achievement_id`) | أعلى درجة يوصلها |
|---|---|
| دكتوراه (10)، ماجستير (9) | بلا حد |
| بكالوريوس (7)، دبلوم عالي (8) | بلا حد إذا `is_certificate_matching`، وإلا الدرجة 4 |
| دبلوم (6) مطابق | 2 إذا الخبرة 25 سنة فأكثر، و3 إذا 20 سنة فأكثر، وإلا 4 |
| دبلوم (6) غير مطابق | 4 |
| إعدادية (5) | 3 |
| متوسطة وأقل (1 إلى 4) | 4 |

**"يقدر يترفّع؟" قرار واحد:** `PromotionLimitService::canBePromotedStructurally` = درجة > 1 + ما واصل حد الشهادة + `JobGradeRule.can_promote`. يستعمله `AllowanceCalculationService::canEmployeeBePromoted` (علاوة أو ترفيع؟)، و`PromotionCalculationService` (تاريخ وأهلية الترفيع)، و`AdministrativeOrderService::getEligibleEmployeesForPromotion` (القائمة). **لا تضيف شرط بمكان واحد بس.**
- **العنوان التالي مو شرط استحقاق:** `hasNextJobTitle` تنبيه بيانات. الموظف بدونه يظهر بقائمة الترفيع مع "لا يوجد عنوان تالي" (`has_next_job_title`) و`createPromotionOrder` يستبعده (مثل الدورات). قبل، نقص العنوان كان يحوّله لمستحق علاوة بصمت ويطلع بالقائمتين (حالة هناء عبد زيد عودة، 2026-11-17). مثبّت بحالات 19 و20 بـ `HrScenarioTest`.

**الفترة الحالية بالدرجة:** كل حسابات العلاوة والترفيع تقرأ السجل التاريخي **لفترة الموظف الحالية بالدرجة** بس:
- `PromotionHistory::lastIntoCurrentGrade`: آخر ترفيع للدرجة، **إلا إذا `job_grade_date` بعده**، يعني الموظف طلع من الدرجة ورجعلها.
- `currentGradeEntryDate`: تاريخ الترفيع، وإلا `job_grade_date`.
- `AllowanceHistory::inCurrentGrade`: علاوات الدرجة اللي تاريخها **بعد** بداية الفترة.

السبب إن التسريع (`same_category`) يرجّع الموظف لدرجته السابقة، وبيها سجلات من فترته الأولى. قبل الإصلاح (2026-11-18) كان الترفيع ينحسب من الترفيع القديم والعلاوة من آخر علاوة قديمة، فيطلعون مستحقين فوراً. مثبّت بـ `ReturnToPreviousGradeTest`. على `edu` ما أثّر (ماكو سجلات تاريخية ولا تسريع لحد 2026-11-18). **أي استعلام جديد على السجل التاريخي للدرجة الحالية لازم يستعمل هالدوال.**

**عدد العلاوات بالدرجة** (`countAllowancesInCurrentGrade`) = سجلات `AllowanceHistory::inCurrentGrade` + **علاوات ضمنية** (`startingStage − 1`). المرحلة اللي بدأ بيها بالدرجة تُحدد هيچ:
1. من `to_career_stage` لآخر ترفيع للدرجة.
2. إذا ماكو ترفيع: `stage − عدد العلاوات`.
3. إذا ماكو سجل (بيانات مستوردة): من الفرق بين `job_grade_date` و`career_stage_date`. إذا الفرق 6 أشهر أو أقل يُعتبر تسكين (بدأ بنفس المرحلة)، وإلا كل 12 شهر تُحسب علاوة.

إذا العدد ≥ `JobGradeRule.max_allowances` والموظف يقدر يترفّع، فالعلاوة الإضافية تنعطى بس إذا **تاريخها نفسه** ≤ تاريخ الترفيع − `min_months_before_promotion_to_stop_allowances` (12)، وإلا `null` والاستحقاق القادم ترفيع (`promotionCutoffDate`). وإذا ما يقدر يترفّع، يستمر بالعلاوات بشرط `allow_after_max_grade`.
- ✅ **انصلح (2026-11-18):** الشرط كان يقيس الـ 12 شهر من **`now()`** (يوم إعادة الحساب)، فالنتيجة تتغير حسب يوم الحساب: علاوة مستحقة ومتأخرة التنفيذ تختفي إذا الترفيع صار قريب من اليوم، وتطلع علاوة بنفس يوم الترفيع إذا الحساب صار بيوم العلاوة اللي قبلها. مثبّت بـ `AllowanceBeforePromotionTest` (ماجستير مسكّن 6/3: علاوات بالسنة 1 و2 و3 وترفيع بالرابعة)، وحالة 24 بـ `HrScenarioTest` تعدّلت لأن توقّعها كان معتمد على `now`. على `edu` كان اكو 6 موظفين تاريخ علاوتهم = تاريخ ترفيعهم (15، 38، 80، 93، 126، 155)، وانعاد حسابهم 2026-11-18: العلاوة صارت `null` والترفيع بقى نفسه.
- مثال: الماجستير يتسكّن 6/3، فيُحسب له علاوتين ضمنيتين، والحد (3) يكتمل من أول علاوة. بس العلاوات تستمر لأن كل وحدة تسبق الترفيع بـ 12 شهر أو أكثر.

**العلاوة بعد آخر مرحلة بالسلّم** (`calculateNewSalary`): إذا المرحلة الجديدة موجودة بـ `Salary_Scale` ينأخذ راتبها مباشرة. وإذا مو موجودة:
- **إذا للشهادة مسار خاص** (`getAllowancePathAfterLimit`): العلاوة = الفرق بين راتب المرحلة 11 والمرحلة 10 لدرجة المسار الحالية، والراتب ما يتجاوز `getAbsoluteMaxSalary`. المسارات:
  - بكالوريوس أو دبلوم عالي غير مطابق: 4 ← 3 ← 2 ← 1 (الأخيرة بلا حد).
  - دبلوم: من حده لحد الدرجة 1.
  - إعدادية: 3 ← 2.
  - متوسطة وأقل: 4 ← 3.
- **وإذا ماكو مسار خاص:** `allowance_calculation_method = higher_grade` يعني قيمة العلاوة تنحسب من الدرجة الأعلى (`grade − 1`)، والراتب سقفه راتب المرحلة 11 بالدرجة الأعلى. إذا وصل السقف (`hasReachedMaxSalaryForGrade`) تتوقف العلاوات.
- ⚠️ `hr.allowances.max_career_stage` = **30** بالـ config (الكود يفترض 11)، بينما `promotion_limits.max_stage_in_allowance_path` = 11.

**كتب الشكر بالترفيع** (`calculateAdvancementMonthsForPromotion`) = `months_credited` للكتب اللي **استُعملت للعلاوات بنفس الدرجة** + الكتب غير المستعملة من `career_stage_date`، والمجموع أقصاه 12. يعني الكتاب اللي قدّم العلاوة يقدّم الترفيع هم. عند تنفيذ الأمر الإداري تُسجّل الكتب كمستعملة (`recordLetterUsageForOrder`): للعلاوة من بداية المرحلة، وللترفيع من بداية الدرجة القديمة.

**احتساب الشهادة والتسريع** (قرار 103):
1. **الاحتساب** (`AcademicPlacementService`): الموظف ينقل لـ `Academic_Achievement.min_job_grade_id/min_career_stage_id` للشهادة الجديدة، والعنوان يبقى نفسه. الشروط: الشهادة أعلى (`amount`) والدرجة الحالية ≥ حد الشهادة. التاريخ الجديد = **تاريخ التنفيذ (`now`)** مو تاريخ التخرج.
2. **أهلية التسريع** (`determineAccelerationEligibility`): يستحق فقط إذا الدرجة الجديدة **أدنى** من الحالية (رقم أكبر)، والهدف يكون الرجوع لدرجته ومرحلته السابقة. الفئة الوظيفية (نفسها أو مختلفة) تغيّر نوع التسريع بس.
3. **الخطوات** (`createAccelerationSteps`): كل خطوة درجة وحدة لفوق، **كل سنتين** من تاريخ الاستحقاق، والمرحلة 1 إلا آخر خطوة تاخذ المرحلة الهدف. الحالات: `pending ← eligible` (الأخيرة يحدّثها `updateEligibleStatus`).
4. **التنفيذ** (`executeAcceleration`): يحتاج حالة `eligible` + **دورة تدريبية مكتملة**. بعدها `career_stage_date = eligibility_date`، و`job_grade_date = eligibility_date − (stage − 1) سنة`، والعنوان من `JobTitleRule` بنفس الفئة، وآخر شي `recalculateFutureDates`.
5. **طول ما التسريع نشط ما ينحسب لا علاوة ولا ترفيع** (`hasActiveAcceleration` يرجع `null`).

**تصويب المسار الوظيفي** (`CareerTimelineService::correctStage` ← `cascadeRecalculate` ← `updateEmployeeDates`):
- `updateEmployeeDates` ينقل للموظف من المرحلة الحالية: الدرجة، والمرحلة، والراتب، و`career_stage_date`. **`job_grade_date`** ياخذه من آخر ترفيع بالمسار، وإلا من `imported_job_grade_date` لنقطة البداية، وإلا يبقى مثل ما هو. بعدها التواريخ القادمة بنفس دوال إعادة الحساب، **حتى لو فارغة**.
- **كتب الشكر المختارة بتصويب المرحلة الحالية ما تنسجّل مستعملة** (تنصرف عند تنفيذ الأمر). بمرحلة سابقة تنسجّل `allowance_correction`/`promotion_correction`، و`allowance_correction` ينحسب للترفيع بنفس الدرجة.
- ⚠️ **أرقام التصويب اليدوية** (أشهر شكر/عقوبة/إجازة/غياب بدون سجلات حقيقية) تأثر على تاريخ المرحلة بالمسار بس، **مو على تواريخ الموظف** (اللي تنحسب من السجلات). قرار مفتوح.
- انصلح 2026-11-17 (حالات 21–24 بـ `HrScenarioTest`):
  - كل "إعادة حساب" أو "تصويب" كان يكتب تاريخ المرحلة بمكان تاريخ الدرجة، فينزاح الترفيع سنين.
  - تصويب تاريخ الدرجة ما كان يثبت.
  - كتب التصويب كانت تضيع.
  - كان ينكتب تاريخ علاوة لموظف استحقاقه القادم ترفيع.

  تحقّقت: ما انستعمل التصويب على `edu` قبل الإصلاح.

**كتاب شكر متأخر لحدث منفّذ** (`LateAppreciationLetterService`، صفحة `hr.appreciation-letters.late.form`، صلاحية `hr-appreciation-apply-late`):
- الحالة الشائعة: الكتاب يوصل بعد ما تنفّذت العلاوة أو الترفيع اللي يعود إله. الحساب العادي ما يشوفه (تاريخه قبل بداية المرحلة الحالية)، فبدون هذي العملية يضيع.
- `plan()` معاينة بدون كتابة، و`apply()` نفس الخطة داخل transaction. الأحداث تنبني من `allowance_history` + `promotion_history`، و**بداية المرحلة وقت الاستيراد** تُعتبر حدث (علاوة إذا المرحلة > 1، وإلا ترفيع). فترة انتظار كل حدث تبدأ من الحدث اللي قبله.
- القواعد:
  - الكتاب لأول حدث فترته تحتوي تاريخه، بسقف الحدث (3 اعتيادية، أو 6+2، أو 12). **السقف واصل = الكتاب ما يتطبق ويضيع** (قرار المستخدم).
  - الكتاب المنصرف لعلاوة يقدّم ترفيع نفس الدرجة (لحد 12).
  - علاوات نفس الدرجة بعده تنزاح بأشهر العلاوة، والترفيع وكل اللي بعده بأشهر الترفيع.
- `apply` يحدّث:
  - تواريخ السجلات، و`career_stage_date`/`job_grade_date`.
  - مداخل المسار ونقطة البداية.
  - سجل استخدام (`used_for` = allowance/promotion).
  - سجل تصحيح البيانات (مع رقم وتاريخ أمر التصويب الاختياريين).
  - إعادة الحساب.
- صفحة كتب الموظف تعلّم الكتب المتأخرة بزر "تطبيق على حدث سابق"، و`issue()` ينبّه بأسماء الموظفين.
- **`used_for = pre_import`** (`months_credited = 0`): كتاب من ملف الاستيراد تاريخه قبل بداية المرحلة = انصرف أصلاً بالملف (تاريخ المرحلة محسوب بيه). ما يغيّر تاريخ ولا ينحسب لترفيع الدرجة، بس يمنع احتسابه مرتين. الاستيراد يسجّله تلقائياً (`markLetterUsedBeforeImport`). 2026-11-17 انسجّل 13 كتاب لـ 5 موظفين على `edu` بصفر تغيير بالتواريخ. **ضمنها كتاب 4016 لهدى منعم فلاح (#110)، وهو السؤال القانوني المفتوح.** إذا الجواب "ينحسب للعلاوة الجاية"، احذف سجله.
- مثبّت بحالات 26–31 بـ `HrScenarioTest` و`LateAppreciationLetterPagesTest`.

**تنفيذ الأمر الإداري** (`AdministrativeOrderService::executeOrder`، تفصيل بتفصيل):
1. كل تفصيل يشتغل داخل `DB::transaction` خاص بيه (savepoint)، فإذا فشل موظف تنلغي كتاباته هو بس، والتفصيل يبقى غير منفّذ والأمر يبقى `issued`.
2. **علاوة:** `AllowanceHistory`، ثم تسجيل كتب الشكر (من `career_stage_date` القديم)، ثم تحديث المرحلة والراتب والتاريخ، ثم `refreshCalculatedDates`.
3. **ترفيع:** يحسب بداية الدرجة القديمة **قبل** التحديث، ثم تحديث الدرجة والمرحلة والراتب والعنوان والتواريخ، ثم `PromotionHistory`، ثم تسجيل كتب الشكر من بداية الدرجة القديمة، ثم `refreshCalculatedDates`.
4. `refreshCalculatedDates` يستدعي **نفس دوال** `recalculateSingleEmployee` (`calculateNextAllowanceDate` و`calculateNextPromotionDate` والمجاميع)، بس يرمي exception عند الفشل بدل الفشل الصامت. فالتواريخ بعد التنفيذ = نتيجة أي إعادة حساب لاحقة، وهذا مثبّت بـ `tests/Feature/Hr/AdministrativeOrderExecutionTest.php`. **لا ترجّع حساب inline منفصل.**

تاريخ الدرجة أو المرحلة الجديد بالأمر يتحدد بـ `determinePromotionDate/AllowanceDate`: `detail.eligibility_date`، وإذا ماكو فـ `next_*_date`، وإذا ماكو فتاريخ التنفيذ. أما الطريقة الفردية (`executePromotion/executeAllowance` بـ `promotions.*`) فتستعمل `now()`.

## 5. أشياء حساسة وغريبة ⚠️

0. **الموقع يشتغل تحت `https://localhost/edu-app/public/{ar|en}/`** (مجلد فرعي + بادئة لغة من `mcamara/laravel-localization` بـ `RouteServiceProvider`). **أي رابط أو `fetch` بالـ JS لازم ينبني بـ `route()`**، مو مسار ثابت مثل `/hr/...` (هذا يروح لـ `https://localhost/hr/...` ويفشل). للمسارات اللي بيها معرّف: `'{{ route('hr.x.show', 987654321) }}'.replace('987654321', id)`. انصلح 2026-11-17 بـ 18 مكان (البحث عن موظف، حالة الاستيراد، المسار الوظيفي، التسريع، تصحيح البيانات، الغيابات)، ومثبّت بـ `HrRoutesTest`. باختبارات الصفحات عطّل `LocaleSessionRedirect` و`LaravelLocalizationRedirectFilter` (شوف `EmployeeSearchPageTest`).

1. **Namespace مقابل المجلد:** الـ classes بـ `App\Models\HR` و`App\Http\Controllers\HR`، لكن المجلد `Hr`، وأسماء ملفات مثل `Allowancehistory.php` و`Penaltycontroller.php` ما تطابق اسم الـ class. هذا يشتغل على Windows فقط، وعلى Linux (PSR-4 حساس لحالة الأحرف) راح ينكسر. لا تنشئ ملفات جديدة بنفس النمط. `TrainingCourse` و`EmployeeCareerTimeline` يستعملون `App\Models\Hr`.
2. **Models مكررة ميتة:** `app/Models/Models/HR/AcademicPlacement*` (namespace `App\Models\Models\HR`)، فلا تعدّل عليها.
3. ✅ **انصلح (2026-11-17):** المسارات بمقطع واحد (`history`، `check-recalculation`، `recalculation-monitor`) كانت معرّفة بعد `/{id}` وتروح لـ `show()`. هسه قبله، و`{id}` عليه `whereNumber`. **أي مسار جديد بمقطع ثابت لازم ينحط قبل `/{id}`.**
4. ✅ **انصلح (2026-11-17):** كل مسار `hr.*` عليه `permission:`، وهذا مثبّت بـ `HrRoutesTest`. الصلاحيات الجديدة (13) انضافت بـ migration `2026_11_17_000001_add_missing_hr_route_permissions`، اللي يعطيها للأدوار اللي عندها الصلاحية المصدر، وبـ `Permission_Seeder` (صار `findOrCreate`):
   - `hr-administrative-orders-{send-protocol,create-protocol,send-decision,issue-decision,send-order,issue-order}` ← `hr-administrative-orders-issue`.
   - `hr-employee-import-{index,upload,delete}` ← `hr-employee-data-correction-update`.
   - `hr-career-timeline-{index,show}` ← `hr-dashboard`، و`hr-career-timeline-{correct,recalculate}` ← `hr-employee-data-correction-update`.
   - `check-recalculation` يستعمل `hr-administrative-orders-index`، و`recalculation-monitor` يستعمل `hr-monitor-recalculation`.
   - `salary-scale` بقى على `hr-dashboard` (عرض فقط).
   **صلاحية جديدة = migration تنشئها وتعطيها للأدوار + سطر بـ `Permission_Seeder`.** الصلاحية غير الموجودة بقاعدة البيانات تمنع الكل، حتى الأدمن.
5. ✅ **انصلح (2026-11-17):** كتب الشكر المسودة كانت تنحسب بالقدم، وكتاب رئيس الوزراء المستعمل لإلغاء عقوبة كان يرجع يعطي 6 أشهر (لأن `pmUsages` كانت تفلتر `months_credited = 6`). مثبّت بحالات 07 و13 بـ `HrScenarioTest`.
6. **Transactions متداخلة:** `recalculateSingleEmployee` تفتح transaction خاصة بيها، وإذا فشلت ترجع `success=false` **بدون exception**. الخدمة الأم تعمل commit عادي، فتبقى التواريخ قديمة بصمت.
7. **تنفيذ الأمر بالـ queue:** `executed_by = auth()->id()` يصير `null` داخل الـ Job. والحماية من التنفيذ المزدوج تفحص `isExecuted()` بس، والأمر يبقى `issued` طول ما الـ Job شغال، فضغطتين ممكن تنتج Jobين. إذا فشل أي detail يبقى الأمر `issued`، وإعادة التنفيذ تكمّل بس التفاصيل غير المنفذة (`status != executed`).
8. **`ImportEmployeesJob` بـ `tries=3`** والاستيراد مو idempotent، فإعادة المحاولة بعد فشل جزئي ممكن تكرر بيانات.
9. **`executePromotion` (الفردي)** يستعمل `now()` كتاريخ ترفيع، مو تاريخ الاستحقاق، بعكس الأمر الإداري.
10. **`hr:fake-dates`** يكتب تواريخ وهمية على `employees` **بدون تأكيد ولا فحص بيئة**. لا تشغّله على بيانات حقيقية.
11. **أرقام سحرية:** الشهادات `academic_achievement_id` من 1 لـ 10 بـ `PromotionLimitService` (كـ consts) و`[9, 10]` hardcoded بـ `PromotionCalculationService`. أنواع الإجازات تنزرع **داخل الـ migration** (`2024_12_01_create_employee_leaves_table`).
12. **التبعيات:** الـ services تُنشأ بـ `new` (بدون DI)، و`Promotion` ↔ `Allowance` يستدعون بعض. الـ `QUEUE_CONNECTION=database`، فإذا `HR_USE_QUEUE=true` لازم `queue:work` شغال وإلا ما يتنفذ شي. موديول الرواتب (`ProcessBulkPayrollJob`) **ما يتأثر** بالمفتاح وما زال يحتاج الـ worker.
17. **Lock عالق:** إذا انقطع طلب إعادة حساب مباشر بالنص (timeout أو خطأ fatal)، يبقى `RecalculationLock` على `processing` ويمنع أي إعادة حساب جماعية بعدها ("يوجد عملية قيد التنفيذ"). الحل `php artisan recalculation:clean-old` أو تحديث الـ lock يدوياً لـ `failed`. الحد الزمني للتنفيذ المباشر 600 ثانية.
19. **سؤال مفتوح (قرار قانوني):** كتاب شكر صادر بالدرجة الحالية بس **قبل** دخول المرحلة الحالية وما انستعمل، ما ينحسب لا للعلاوة ولا للترفيع (`calculateAdvancementMonthsForPromotion` تحسب غير المستعمل من `career_stage_date` بس). شوف حالة 06 بـ `HrScenarioTest`.
21. ✅ **انصلح (2026-11-17):** `CareerTimelineService::createInitialBaseline` كان يكتب `next_allowance_date = تاريخ المرحلة + 12` **بعد** إعادة الحساب، فيمسح أثر كتب الشكر والعقوبات لكل موظف مستورد، ويخفي الموظفين اللي استحقاقهم القادم ترفيع.
20. ✅ **انصلح (2026-11-18):** `createAllowanceOrder`/`createPromotionOrder` كانوا يرجعون بدون `rollBack` إذا ماكو مستحقين (transaction مفتوحة لآخر الطلب)، وإذا كل المستحقين ما إلهم راتب بالسلّم كانوا يعملون `commit` قبل فحص `detailsAdded === 0`، فيبقى **أمر مسودة فارغ** بالقاعدة. هسه الحالتين `rollBack`، ومثبّت بـ `AdministrativeOrderCreationTest`. (فحصت `edu`: ماكو أوامر فارغة.)
18. ✅ **انصلح (2026-11-17):** `last_recalculation_date` و`carried_service_months` ما كانوا بـ `Employee::$fillable`، فكانوا ينحذفون بصمت من كل `update()`. أي كود قديم يعتمد على `last_recalculation_date` كان يشوفه `null`.
13. `ProcessDailyPromotionsAndAllowancesJob` و`acceleration:process` غير مجدولين، فالتحديث التلقائي اليومي **ما يصير**.
14. ✅ **انصلح (2026-11-17):** تنفيذ الأمر الإداري كان عنده حساب inline منفصل (الترفيع دائماً 48 شهر، والعلاوة بعد الترفيع على الدرجة القديمة، وما يحدّث `next_promotion_date` بعد العلاوة)، وكان يستعمل `hiring_date` غير الموجود، ويقرأ بداية الدرجة القديمة بعد ما تتحدث فما ينسجل استخدام كتب الشكر. الإصلاح شال الحساب المكرر والكود الميت (`executeOrderDetail`، `executeAllowanceDetail`، `executePromotionDetail`، `calculateNext*DateInline`)، والتفاصيل بالقسم 4.1.
15. **البيانات المنفّذة قبل الإصلاح** ممكن تكون تواريخها غلط. الحل إعادة حساب لموظفي الأوامر المنفذة (`employees:recalculate` أو `monitor.manual-recalculation`). استخدام كتب الشكر الناقص بالترفيعات القديمة **ما يتصلّح** بإعادة الحساب.
22. ✅ **انصلح (2026-11-18):** ستة ملفات بـ `app/Services/EmployeeCalculation/` أسماؤها ما تطابق الكلاس بالحروف الكبيرة (مثل `Allowancecalculationservice.php`)، فالـ autoload (PSR-4) كان يشتغل على Windows بس ويفشل على Linux. انعادت تسميتها: `AcademicPlacementService`، `AllowanceCalculationService`، `AppreciationService`، `EmployeeRecalculationService`، `PenaltyService`، `PromotionCalculationService`. **اسم أي ملف جديد لازم يطابق اسم الكلاس حرفياً.**
16. **`tests/Feature/ExampleTest.php` و`Auth/*`** كانت تشتغل على قاعدة `edu` الحقيقية مع `RefreshDatabase` قبل إضافة `edu_testing` لـ `phpunit.xml`. `ExampleTest` فاشل أصلاً (يتوقع 200 من `/`، ويرجع 302).
