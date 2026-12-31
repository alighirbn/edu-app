# موديول الموارد البشرية (HR)

> مرجع لـ Claude بالجلسات القادمة: المسميات، والترابط، ونقاط الدخول، والقواعد. مو توثيق لكل دالة.
> قصة كل إصلاح مكانها `git log`. هنا تنكتب **القاعدة الناتجة** بس.
> آخر تحديث: 2026-11-26.

## 1. الغرض والمواقع

الموديول يدير **المسار الوظيفي لموظفي الدولة** حسب قانون الخدمة العراقي: الدرجة والمرحلة والراتب الاسمي، ويحسب لكل موظف **تاريخ العلاوة القادمة** و**تاريخ الترفيع القادم**.

**مواقع الكود** (ما في مجلد مستقل):
`routes/hr/hr.php` (prefix `hr.`) · `app/Http/Controllers/Hr/` · `app/Services/EmployeeCalculation/` · `app/Services/Import/EmployeeImportService.php` · `app/Models/Hr/` · `app/Models/Basic/Employee/Employee.php` · `app/Jobs/` · `config/hr.php` (+ `app/Services/Hr/HrSettings.php`، §12) · `database/migrations/hr/` (وجزء بالجذر) · `resources/views/hr/`.
- CRUD الموظف نفسه خارج الموديول: `routes/basic/employee.php` → `Basic\EmployeeController`.
- **النقل والتكليف والتنسيب وتكليف الإدارة مو من الـ HR**: موديول مستقل "التعليم العام والملاك" ([ges.md](ges.md)). يكتب على `employees.facility_id` و`facility_id_assignment` و`facility_id_placement` بس، وما يأثر على حسابات الـ HR.
- **ماكو** Policies ولا Events ولا Listeners ولا FormRequests. الـ validation داخل الـ controllers، والصلاحيات `permission:` middleware (spatie) بالـ routes.
- الـ services تُنشأ بـ `new` (بدون DI)، و`Promotion` ↔ `Allowance` يستدعون بعض.
- التماس مع موديول الرواتب ([f.md](f.md)): `App\Models\Financial\Salary_Scale` (grade × stage)، والطرفين يكتبون `employees.nominal_salary`. الرواتب **ما تعدّل** الدرجة/المرحلة/العنوان/الشهادة.

## 2. قاموس المصطلحات

| المصطلح | بالكود | ملاحظة |
|---|---|---|
| الدرجة | `job_grade_id` → `Job_Grade` | **1 = أعلى، 10 = أدنى**. `job_grade` بيها `id=0` |
| المرحلة | `career_stage_id` → `Career_Stage` | كل علاوة = مرحلة +1 |
| تاريخ الدرجة | `job_grade_date` | بداية الفترة بالدرجة، أساس الترفيع |
| تاريخ المرحلة | `career_stage_date` | = تاريخ آخر علاوة، أساس العلاوة |
| تاريخ التعيين | `appointment_date` | آخر بديل لبداية الحساب |
| العلاوة (السنوية) | allowance · `AllowanceHistory` · `next_allowance_date` | مرحلة +1 بنفس الدرجة |
| الترفيع | promotion · `PromotionHistory` · `next_promotion_date` | درجة −1، مرحلة = 1 |
| الاستحقاق / تاريخ الاستحقاق | `next_*_date` · `eligibility_date` (بتفصيل الأمر) | |
| استحقاق قديم (عمود Excel) | `career_stage_date` | أساس كل الحسابات بالاستيراد |
| استحقاق جديد (عمود Excel) | `next_allowance_date ?? next_promotion_date` | أيهما أول |
| الراتب الاسمي / السلّم الراتبي | `Salary_Scale` | grade × stage |
| قواعد الدرجة | `JobGradeRule` | `max_allowances`, `required_months`, `can_promote` |
| العنوان الوظيفي | `job_title_id` → `Job_Title` | مثل "معلم اقدم" |
| الفئة الوظيفية | `JobCategory` | مجموعة عناوين بسلّم واحد |
| سلّم العناوين | `JobTitleRule` · `next_job_title_id` | العنوان التالي عند الترفيع |
| الشهادة | `academic_achievement_id` → `Academic_Achievement` | 1–11 (§5.1)، 11 = محو الامية (نفس الابتدائية، migration `2026_11_26_000001`) |
| شهادة مطابقة | `is_certificate_matching` (يدوي) | تأثر على حد الترفيع. **العنوان التدريسي يُعامل مطابق دائماً** |
| عنوان تدريسي | `job_categories.is_teaching` · `PromotionLimitService::isTeachingTitle` | معلم... ما يخضع لقاعدة المطابقة وسنوات الخدمة |
| سنوات الخدمة | `PromotionLimitService::serviceYears` | من `appointment_date`؛ `experience_years` اليدوي بس إذا ماكو تاريخ تعيين |
| احتساب الشهادة | AcademicPlacement (`AcademicPlacementOrder/Detail/History`) | نقل الموظف لدرجة شهادته الجديدة |
| التسريع | Acceleration (`AcademicPlacementAcceleration`) | رجوع تدريجي لدرجته السابقة بعد الاحتساب |
| التسكين | — | بداية الموظف بمرحلة > 1 (مثلاً ماجستير 6/3) |
| علاوة ضمنية | `startingStage − 1` | علاوات محسوبة بدون سجل |
| كتاب شكر | `AppreciationLetter` · `status: draft/issued` | اعتيادي = شهر، رئيس الوزراء (PM) = 6 أشهر لأول كتابين بالخدمة بس |
| كتاب جماعي | `AppreciationLetterCriterion` · `appliesToEmployee` | ينطبق حسب `criteria` |
| استعمال الكتاب | `AppreciationLetterUsage` · `used_for` | allowance / promotion / penalty / `*_correction` / `pre_import` |
| عقوبة | `EmployeePenalty` · `PenaltyType` | لفت نظر 3 أشهر، إنذار 6، توبيخ 12 (`base_delay_months`) |
| إجازة | `EmployeeLeave` · `LeaveType.affects_service` | none / allowance / promotion / both |
| إجازة بدون قدم شكر | `LeaveType.appreciation_credit = false` | مثل المعين المتفرغ: كتب الشكر خلالها ما تقدّم |
| الانفكاك | `recordRelease` | بدايتها الفعلية، وقبله الإجازة ما تأثر |
| المباشرة | `recordReturn` | نهاية الإجازة |
| غياب | `EmployeeAbsence` | `excluded_dates` JSON |
| الأمر الإداري / القائمة | `AdministrativeOrder` + `AdministrativeOrderDetail` | علاوات أو ترفيعات جماعية |
| المحضر / القرار | protocol / decision | مراحل أمر الترفيع |
| المسار الوظيفي | `EmployeeCareerTimeline` · `CareerTimelineService` | سجل المراحل |
| أمر التصويب | `CorrectionOrder` + `CorrectionOrderLine` · `CorrectionOrderService` | تصويب تاريخ استحقاق **منفّذ** وزحف اللي بعده، ينطبع وينصدّر Excel (§4.8) |
| الاستحقاقات المنفّذة | `ExecutedEventsService::events` | سجلات العلاوة والترفيع + بداية المرحلة وقت الاستيراد (pseudo) |
| تصحيح البيانات | `EmployeeDataCorrection` | سجل كل تعديل يدوي |
| الدورة التدريبية | `TrainingCourse` (pivot `employee_training_course`, `completion_date`) | شرط للترفيع والتسريع. صفحات `training-courses.*`: إضافة وتعديل وحذف الدورة، والموظفون المشاركون (إضافة وحذف) **بتاريخ إتمام لكل موظف** (`completion_dates[id]`، والحقل `completion_date` افتراضي للموظف الجديد، `TrainingCourseController::syncEmployees`). سكربت المشاركين مشترك `_participants_script.blade.php`. حذف الدورة يحذف تسجيلاتها (cascade)، وما تنحذف إذا مستعملة بتسريع. `TrainingCoursePagesTest` |
| قفل إعادة الحساب | `RecalculationLock` | يمنع عمليتين جماعيتين سوا |

## 3. الترابط

```
حدث (إجازة، غياب، عقوبة، كتاب شكر، تصحيح، تصويب، استيراد)
   ↓
EmployeeRecalculationService::recalculateSingleEmployee
   ↓  (AllowanceCalculationService + PromotionCalculationService + PromotionLimitService)
employees.next_allowance_date / next_promotion_date / total_appreciation_months / total_penalty_months
   ↓
AdministrativeOrderService::getEligibleEmployeesFor*  (next_*_date <= until_date)
   ↓
AdministrativeOrder (draft → … → issued)
   ↓
executeOrder: تحديث الدرجة/المرحلة/الراتب/العنوان + AllowanceHistory/PromotionHistory
              + AppreciationLetterUsage + refreshCalculatedDates (نفس دوال إعادة الحساب)
```

### Models وعلاقاتها
> `php artisan model:show` يحتاج `doctrine/dbal` وهو غير منصّب، فالعلاقات مأخوذة من كود الـ models.

```
Employee (employees) ─┬─ belongsTo: Facility, Job_Grade, Career_Stage, Job_Title, Academic_Achievement
                      ├─ hasMany: EmployeeLeave, EmployeeAbsence, AcademicPlacementAcceleration, EmployeeCareerTimeline
                      └─ belongsToMany: TrainingCourse (employee_training_course, completion_date)
EmployeeLeave ─ belongsTo Employee, LeaveType
EmployeeAbsence ─ belongsTo Employee, Job_Grade, Career_Stage
EmployeePenalty ─ belongsTo Employee, PenaltyType, Job_Grade, Career_Stage
PenaltyType (affects_allowance, affects_promotion, can_be_cancelled_by_appreciation)
AppreciationLetter ─ belongsToMany Employee (appreciation_letter_employees) · hasMany Criterion · hasMany Usage
AppreciationLetterUsage ─ belongsTo Letter, Employee, AdministrativeOrder, EmployeePenalty  (used_for, used_at_grade, months_credited)
AdministrativeOrder ─ hasMany AdministrativeOrderDetail (from/to grade+stage, old/new salary) · belongsTo User ×5
AllowanceHistory / PromotionHistory ─ belongsTo Employee     (مصدر "تاريخ البداية" بالحسابات)
AcademicPlacementOrder ─ hasMany Detail ─ (Acceleration ─ belongsTo TrainingCourse)
EmployeeCareerTimeline ─ belongsTo Employee, AdministrativeOrder, Job_Grade/Career_Stage/Job_Title (from/to)
CorrectionOrder ─ belongsTo Employee, User (created_by), AppreciationLetter · hasMany CorrectionOrderLine (from/to grade+stage, old/new date)
JobGradeRule · JobTitleRule ─ JobCategory, Job_Title (next title)
RecalculationLock · EmployeeImportLog ─ hasMany EmployeeImportSource · EmployeeDataCorrection · EmployeeAccelerationImport
```

### Feature Map

| الميزة | Route (`hr.*`) | Controller | Service | Models | Jobs |
|---|---|---|---|---|---|
| إجازات | `leaves.*` | `LeaveController` | `LeaveService` | EmployeeLeave, LeaveType | — |
| غيابات | `absences.*` | `AbsenceController` | `AbsenceService` | EmployeeAbsence | — |
| عقوبات | `penalties.*` | `PenaltyController` | `PenaltyService` | EmployeePenalty, PenaltyType, AppreciationLetterUsage | — |
| كتب شكر | `appreciation-letters.*` | `AppreciationLetterController` | `AppreciationService`, `LateAppreciationLetterService`, `EmployeeRecalculationService` | AppreciationLetter, Criterion, Usage | `RecalculateEmployeesBatchJob` |
| أوامر التصويب | `correction-orders.*` | `CorrectionOrderController` | `CorrectionOrderService`, `ExecutedEventsService`, `Export\CorrectionOrderExcel` | CorrectionOrder(+Line), AppreciationLetterUsage | — |
| علاوة/ترفيع فردي | `promotions.*` | `EmployeePromotionController` | `AllowanceCalculationService`, `PromotionCalculationService`, `PromotionLimitService` | AllowanceHistory, PromotionHistory, JobGradeRule | `RecalculateEmployeesBatchJob` |
| أوامر إدارية | `administrative-orders.*` | `AdministrativeOrderController` | `AdministrativeOrderService` | AdministrativeOrder(+Detail), RecalculationLock | `ExecuteAdministrativeOrderJob` |
| احتساب شهادة | `academic-placement.*` | `AcademicPlacementController` | `AcademicPlacementOrderService`, `AcademicPlacementService` | AcademicPlacementOrder/Detail/History | — |
| تسريع | `acceleration.*`, `acceleration-import.*` | `AccelerationManagementController`, `AccelerationImportController` | `AccelerationService`, `AcademicPlacementOrderService` | AcademicPlacementAcceleration, EmployeeAccelerationImport | — |
| مسار وظيفي (عرض فقط) | `career-timeline.*` | `CareerTimelineController` | `CareerTimelineService` | EmployeeCareerTimeline | — |
| تصحيح بيانات | `employee-data-correction.*` | `EmployeeDataCorrectionController` | `EmployeeRecalculationService` | EmployeeDataCorrection | — |
| استيراد Excel | `employee-import.*` | `EmployeeImportController` | `EmployeeImportService` | EmployeeImportLog/Source | `ImportEmployeesJob` |
| مراقبة الحساب | `monitor.*` | `RecalculationMonitorController` | (مباشرة على `jobs`/`failed_jobs`) | RecalculationLock | — |
| بحث/تفاصيل موظف | `employee-details.*`, `employees.*` | `EmployeeSearchAndDetailsController`, `EmployeeSearchController` | كل خدمات الحساب (قراءة) | — | — |
| إعدادات | `job-categories.*`, `job-title-rules.*`, `training-courses.*`, `salary-scale.index`, `dashboard` | بنفس الاسم | — | JobCategory, JobTitleRule, TrainingCourse, JobGradeRule | — |
| قيم `config/hr.php` من الواجهة | `settings.edit/update/reset` | `Hr\HrSettingController` | `Hr\HrSettings` | HrSetting (`hr_settings`) | — |

**Artisan:** `employees:recalculate`، `employees:import`، `acceleration:process`، `recalculation:clean-old`، `hr:fake-dates`، `fix:employee-acceleration`، `employees:update-academic-achievements`. **ولا واحد منها مجدول** بـ `Kernel.php`، ولا `ProcessDailyPromotionsAndAllowancesJob`، فالتحديث التلقائي اليومي **ما يصير**.

### حالات الطلبات
- Leave / Absence: `active → completed | cancelled`.
- Penalty: `active → expired | cancelled` (`cancellation_reason`: administrative | appreciation).
- AppreciationLetter: `draft → issued`.
- AdministrativeOrder (علاوة): `draft → issued → executed`. `pending` مسار قديم بدون زر يوصل له، وزر "إصدار الأمر الإداري" يطلع للمسودة وللـ `pending`.
- AdministrativeOrder (ترفيع) وAcademicPlacementOrder: `draft → pending_protocol → protocol → pending_decision → decision → pending_order → issued → executed`.
  - **أزرار صفحة عرض أمر الترفيع** (`show.blade.php`، قرار المستخدم 2026-12-15): كل مرحلة = طباعة وثيقتها + زر يطلب عدد وتاريخها:
    - مسودة: "طباعة المحضر" + **"إنشاء قرار"** (`create-protocol-form`: عدد وتاريخ **المحضر** ← `protocol`).
    - `protocol`: "طباعة القرار" + **"إنشاء الأمر الإداري"** (`issue-decision-form`: عدد وتاريخ **القرار** ← `decision`).
    - `decision` وما بعده: "طباعة الأمر الإداري" + "إصدار الأمر الإداري" (`issue-administrative-order-form` ← `issued`).
    - "طباعة الأمر الإداري" **ما تطلع قبل القرار**. طباعات المراحل السابقة أزرار ثانوية. الحالات والـ routes ما تغيّرت، بس التسميات. `PromotionOrderFlowTest`.
- Acceleration: `pending → eligible → executed | cancelled`.
- RecalculationLock: `queued | processing → completed | failed`.

## 4. قواعد الحساب

**نقطة المركز:** `EmployeeRecalculationService::recalculateSingleEmployee()` تكتب على الموظف `next_allowance_date` و`next_promotion_date` و`total_appreciation_months` و`total_penalty_months`. **أي تغيير** يستدعيها بعده.

### 4.1 العلاوة (`AllowanceCalculationService::calculateNextAllowanceDate`)
`start + 12 − شهر_الشكر + تأخير_العقوبة`، وبعدها `+ أشهر الإجازات المؤثرة`، وبعدها `+ أيام الغياب/30` (يُقرّب للأعلى).
- `start` = آخر علاوة بالفترة الحالية بالدرجة، وإلا `career_stage_date`، وإلا `job_grade_date`، وإلا `appointment_date`.
- ماكو علاوة (`null`) إذا: تسريع نشط، أو وصل الحد، أو الحد امتلأ والترفيع قريب (تحت).

**عدد العلاوات بالدرجة** (`countAllowancesInCurrentGrade`) = سجلات `AllowanceHistory::inCurrentGrade` + **علاوات ضمنية** (`startingStage − 1`). المرحلة اللي بدأ بيها بالدرجة:
1. من `to_career_stage` لآخر ترفيع للدرجة.
2. إذا ماكو ترفيع: `stage − عدد العلاوات`.
3. إذا ماكو سجل (بيانات مستوردة): من الفرق بين `job_grade_date` و`career_stage_date`. فرق 6 أشهر أو أقل = تسكين (بدأ بنفس المرحلة)، وإلا كل 12 شهر علاوة.

**الحد والترفيع القريب:** إذا العدد ≥ `JobGradeRule.max_allowances` والموظف يقدر يترفّع، فالعلاوة الإضافية تنعطى بس إذا **تاريخها نفسه** ≤ تاريخ الترفيع − `min_months_before_promotion_to_stop_allowances` (12)، وإلا `null` والاستحقاق القادم ترفيع (`promotionCutoffDate`). **القياس من تاريخ العلاوة، مو من `now()`**، حتى النتيجة ما تتغير حسب يوم الحساب (`AllowanceBeforePromotionTest`). وإذا ما يقدر يترفّع، يستمر بالعلاوات بشرط `allow_after_max_grade`.
- `countAllowancesInCurrentGrade` يرجّع **0** للمستورد بدون سجل (`getStartingStageInCurrentGrade` يقدّر البداية من فرق التاريخين)، فالحساب والتفسير (`getAllowanceCalculationDetails`) يستنتجون العلاوات من المرحلة (`career_stage_id − 1`) لما العدد 0. بدونها الصفحة كانت تكتب "لا توجد علاوة متاحة" بدل "يحتاج للترفيع" (2026-11-22، مثال #126).
- مثال: الماجستير يتسكّن 6/3، فإله علاوتين ضمنيتين والحد (3) يكتمل من أول علاوة، بس العلاوات تستمر لأن كل وحدة تسبق الترفيع بـ 12 شهر أو أكثر.

**العلاوة بعد آخر مرحلة بالسلّم** (`calculateNewSalary`): إذا المرحلة الجديدة موجودة بـ `Salary_Scale` ينأخذ راتبها. وإذا مو موجودة:
- **إذا للشهادة مسار خاص** (`getAllowancePathAfterLimit`): العلاوة = راتب المرحلة 11 − المرحلة 10 لدرجة المسار الحالية، والراتب ما يتجاوز `getAbsoluteMaxSalary`. المسارات:
  - بكالوريوس أو دبلوم عالي غير مطابق: 4 ← 3 ← 2 ← 1 (الأخيرة بلا حد).
  - دبلوم: من حده لحد الدرجة 1.
  - إعدادية: 3 ← 2.
  - متوسطة وأقل: 4 ← 3.
- **وإلا:** `allowance_calculation_method = higher_grade`: قيمة العلاوة من الدرجة الأعلى (`grade − 1`)، والسقف راتب المرحلة 11 بالدرجة الأعلى. إذا وصل السقف (`hasReachedMaxSalaryForGrade`) تتوقف العلاوات.

### 4.2 الترفيع (`PromotionCalculationService`)
`gradeStart + JobGradeRule.required_months − شكر(max 12) + عقوبة`، ثم تُضاف الإجازات والغيابات (فلترة بالدرجة فقط).
- الأهلية: `canBePromotedStructurally` (تحت) + ماكو إجازة أو غياب نشط + **دورة تدريبية مكتملة بالدرجة الحالية** (`completion_date` ≥ بداية الدرجة).
- **الإعفاء من الدورة** مصدره الوحيد `PromotionCalculationService::trainingExemptionReason`: الماجستير والدكتوراه (IDs 9 و10) و**العناوين التدريسية** (فئة `is_teaching`: معلم، مدرس، معلم جامعي، **كل الشهادات بضمنها الدبلوم**، قرار المستخدم 2026-12-15). يستعمله `hasCompletedTrainingInCurrentGrade` وقائمة الترفيع (`AdministrativeOrderService`، الحالة `exempt` مع السبب) وصفحة الموظف. **لا تكرر الشرط بمكان ثاني.** حالة 49 بـ `HrScenarioTest`.
- الدورة تأثر على **الأهلية بس**، مو على `next_promotion_date` المخزون، فتغيير الدورات ما يحتاج إعادة حساب.
- التنفيذ: `grade − 1`، `stage = 1`، الراتب من `Salary_Scale`، العنوان من `JobTitleRule`.

**"يقدر يترفّع؟" قرار واحد:** `PromotionLimitService::canBePromotedStructurally` = درجة > 1 + ما واصل حد الشهادة + `JobGradeRule.can_promote`. يستعمله `AllowanceCalculationService::canEmployeeBePromoted`، و`PromotionCalculationService`، و`AdministrativeOrderService::getEligibleEmployeesForPromotion`. **لا تضيف شرط بمكان واحد بس.**
- **العنوان التالي مو شرط استحقاق:** `hasNextJobTitle` تنبيه بيانات. الموظف بدونه يظهر بقائمة الترفيع مع "لا يوجد عنوان تالي" (`has_next_job_title`)، و`createPromotionOrder` يستبعده. ما يتحوّل لمستحق علاوة (حالات 19 و20 بـ `HrScenarioTest`).

**حد الترفيع حسب الشهادة** (`PromotionLimitService::getMaxJobGrade`، يتفعّل بـ `hr.promotion_limits.enabled`):

| الشهادة (`academic_achievement_id`) | أعلى درجة يوصلها |
|---|---|
| دكتوراه (10)، ماجستير (9) | بلا حد |
| بكالوريوس (7)، دبلوم عالي (8) | بلا حد إذا مطابق، وإلا 4 |
| دبلوم (6) مطابق | 2، **بس** الترفيع للدرجة 3 ما يصير قبل التعيين + 20 سنة، وللدرجة 2 قبل التعيين + 25 |
| دبلوم (6) غير مطابق | 4 |
| إعدادية (5) | 3 |
| متوسطة وأقل (1–4)، محو الامية (11) | 4 |

**المطابقة وسنوات الخدمة (2026-11-21، قرار المستخدم):**
- **العناوين التدريسية** (فئة `is_teaching`: "معلم"، "معلم جامعي"، "تدريسي"، تنعلّم من فورم الفئة) **ما تخضع** لقاعدة المطابقة ولا سنوات الخدمة: `isCertificateMatching` = true دائماً و`requiredServiceYears` = null. القاعدة للعناوين الإدارية بس.
- **معلم الدبلوم: الحد الأعلى الدرجة 2** ويستمر بالعلاوات (`allow_after_max_grade`)، بدون شرط خدمة. يجي من قاعدة الدبلوم المطابق (المعلم مطابق دائماً). المعلم البكالوريوس وما فوق بلا حد، يوصل الأولى ("معلم جامعي أقدم أول"). **السقف بس للدبلوم، مو لكل العناوين التدريسية** (قرار المستخدم). حالة 48.
- **سنوات الخدمة من تاريخ التعيين** (`serviceYears`)، مو حقل يدوي. شرط الخدمة **مو حد ثابت**: `getMaxJobGrade` للدبلوم المطابق = 2 دائماً، و`PromotionCalculationService::calculateNextPromotionDate` يأخّر الترفيع لـ `serviceEligibilityDate` (التعيين + 20/25، `config hr.promotion_limits.diploma_grade_*_min_experience`). فالنتيجة ما تعتمد على يوم الحساب، والعلاوات تستمر لحد 12 شهر قبل الترفيع (§4.1).
- بالطريق الاعتيادي (تعيين 8/5، مدد 4/4/4/5) يوصل الدرجة 4 بـ 17 سنة ويستحق الـ 3 بـ 22، فالشرط يأثر بس على اللي تقدّم بكتب الشكر.
- **بدون تاريخ تعيين:** `experience_years` اليدوي؛ إذا ما يكفي = ما يترفّع (`lacksServiceData` بـ `canBePromotedStructurally`).
- **صفحة تصحيح البيانات** بيها عمود "تاريخ التعيين" (و"الخبرة" صار "الخبرة (بدون تعيين)"). تغيير تاريخ التعيين أو الشهادة أو المطابقة أو الخبرة أو العنوان يعيد حساب الموظف (`fieldsRequiringRecalculation`). `EmployeeDataCorrectionAppointmentTest`.
- المسار المستقبلي (`calculateFutureCareerPath`) يعطي علاوات "بانتظار إكمال سنوات الخدمة" لحد التاريخ.
- تغيير `is_teaching` بفورم الفئة يعيد حساب موظفي عناوينها.
- مثبّت بحالات 44–48 بـ `HrScenarioTest`.
- ❓ مصدر شرط 20/25 سنة ما لگيته بنص قانون الرواتب 22/2008 (المادة 9 بس تسمح بالعلاوة إذا تعذّر الترفيع)؛ غالباً تعديل لاحق أو تعليمات ملاك. القيم بـ config.
- **الدبلوم يتعيّن 8/5** (قانون الرواتب م4 أولاً/هـ: المعاهد سنتين بعد الإعدادية، 260 ألف). `academic_achievements.min_career_stage_id` تصلّح لـ 5 (migration `2026_11_21_000004`، والـ seeder). والإعدادية تصلّحت لـ 8/1 بنفس الـ migration (م4 أولاً/د، كانت 10/1).

### 4.3 الفترة الحالية بالدرجة
كل حسابات العلاوة والترفيع تقرأ السجل التاريخي **لفترة الموظف الحالية بالدرجة** بس، لأن التسريع (`same_category`) يرجّع الموظف لدرجة سابقة بيها سجلات من فترته الأولى:
- `PromotionHistory::lastIntoCurrentGrade`: آخر ترفيع للدرجة، **إلا إذا `job_grade_date` بعده** (طلع ورجع).
- `currentGradeEntryDate`: تاريخ الترفيع، وإلا `job_grade_date`.
- `AllowanceHistory::inCurrentGrade`: علاوات الدرجة اللي تاريخها **بعد** بداية الفترة.

**أي استعلام جديد على السجل التاريخي للدرجة الحالية لازم يستعمل هالدوال** (`ReturnToPreviousGradeTest`).

### 4.4 كتب الشكر
- الاعتيادي = شهر، رئيس الوزراء = 6 أشهر. الحد: 3 اعتيادي بدون PM، أو 6+2 مع PM واحد، أو 12 مع اثنين.
- **كتب PM المؤثرة كتابين بس طيلة الخدمة** (`AppreciationLetter::PM_EFFECTIVE_LIMIT`): أول كتابين صادرين حسب `letter_date` (ثم id)، فردي وجماعي، **والكل يستهلك** (مستعمل لعلاوة/ترفيع/إلغاء عقوبة/`pre_import`، قبل المرحلة، أو خلال إجازة بدون قدم). الثالث وما بعده **يُعامل اعتيادي (شهر)** ويدخل بحد الاعتيادي. المصدر الوحيد `AppreciationLetter::effectivePmLetterIds` + `creditMonthsFor`/`isEffectivePmFor`؛ مطبّق بـ `AppreciationService` (`calculateAdvancementMonths`/`ForYear`، `getEmployeeAppreciationLetters` يرجع `credit_months` الفعلي و`pm_over_limit`، و`getAvailablePm/Regular*` تفلتر على `credit_months` مو التصنيف)، و`LateAppreciationLetterService` (أشهر الكتاب، وكتب الحدث تنعدّ PM بـ `months_credited = 6`)، و`CorrectionOrderService::candidateLetters` (عبر `getEmployeeAppreciationLetters`). **أي مسار جديد يحسب أشهر كتاب لازم يستعمل `creditMonthsFor` مو `letter_category`.** حالات 35–36 بـ `HrScenarioTest`.
- **بس `status = issued` تنحسب أو تنستعمل** (`AppreciationLetter::issued()`) بكل حسابات `AppreciationService` وبإلغاء العقوبة. `getEmployeeAppreciationLetters` يرجع المسودات للعرض، و`getAvailable*Letters` تفلترها.
- **الكتاب يُستخدم مرة وحدة:** أي سجل `AppreciationLetterUsage` للموظف = مستعمل. `regularUsages`/`pmUsages` (deprecated) = `usages()`.
- **بالترفيع** (`calculateAdvancementMonthsForPromotion`) = `months_credited` للكتب المستعملة للعلاوات **بنفس الدرجة** + غير المستعملة من `career_stage_date`، أقصاه 12. يعني الكتاب اللي قدّم العلاوة يقدّم الترفيع هم.
- عند تنفيذ الأمر تُسجّل الكتب مستعملة (`recordLetterUsageForOrder`): للعلاوة من بداية المرحلة، وللترفيع من بداية الدرجة القديمة.
- **`used_for = pre_import`** (`months_credited = 0`): كتاب بملف الاستيراد تاريخه قبل بداية المرحلة = انصرف أصلاً بالملف. ما يغيّر تاريخ ولا ينحسب لترفيع الدرجة، بس يمنع احتسابه مرتين. الاستيراد يسجّله تلقائياً (`markLetterUsedBeforeImport`).

**كتاب متأخر لحدث منفّذ** (`LateAppreciationLetterService`، صفحة `hr.appreciation-letters.late.form`، صلاحية `hr-appreciation-apply-late`): الكتاب يوصل بعد ما تنفّذت العلاوة أو الترفيع اللي يعود إله، والحساب العادي ما يشوفه.
- `plan()` معاينة بدون كتابة، و`apply()` نفس الخطة داخل transaction.
- الأحداث من `allowance_history` + `promotion_history`، و**بداية المرحلة وقت الاستيراد** حدث (علاوة إذا المرحلة > 1، وإلا ترفيع). فترة كل حدث تبدأ من اللي قبله.
- الكتاب لأول حدث فترته تحتوي تاريخه، بسقف الحدث. **السقف واصل = الكتاب يضيع** (قرار المستخدم). المنصرف لعلاوة يقدّم ترفيع نفس الدرجة (لحد 12). علاوات نفس الدرجة بعده تنزاح بأشهر العلاوة، والترفيع وما بعده بأشهر الترفيع.
- `apply` يمر بـ `CorrectionOrderService::execute` (§4.8): يحدّث تواريخ السجلات، و`career_stage_date`/`job_grade_date`، ومداخل المسار ونقطة البداية، وسجل استخدام، وسجل تصحيح البيانات، ثم إعادة الحساب، و**ينشئ أمر تصويب** (السبب `appreciation_letter` أو `pm_appreciation_letter` إذا الكتاب انحسب 6 أشهر، مع رقم وتاريخ الأمر الاختياريين). بعد التطبيق الصفحة تفتح الأمر للطباعة إذا عند المستخدم `hr-correction-orders-show`.
- صفحة كتب الموظف (`hr.appreciation-letters.employee`، `/hr/appreciation-letters/employee/{id}`) تعلّم الكتب المتأخرة بزر "تطبيق على حدث سابق"، و`issue()` ينبّه بأسماء الموظفين. ماكو إلها رابط بالقوائم أو بصفحة الموظف (قرار المستخدم)، توصل بالرابط مباشرة أو بعد تطبيق كتاب متأخر.
- مثبّت بحالات 26–31 بـ `HrScenarioTest` و`LateAppreciationLetterPagesTest`.

### 4.5 العقوبات، الإجازات، الغيابات
- **العقوبات:** تُطبَّق **الأشد فقط** (المادة 9 ثانياً)، مو المجموع. الإلغاء بالشكر (المادة 21): لفت نظر = كتاب واحد، إنذار = كتابين، فقط إذا `can_be_cancelled_by_appreciation`. الدرجة والمرحلة وقت العقوبة تُحفظ ويُفلتر عليها، والـ `null` القديم يدخل بالفلترة.
- **الإجازة:** ما تأثر إلا **بعد الانفكاك**، والمباشرة تحدد نهايتها. التأثير حسب `affects_service`. المدة بـ `diffInMonths` (أشهر كاملة، الكسر ينشال) — شوف §6.
- **كتب الشكر خلال إجازة `appreciation_credit = false`** (المعين المتفرغ، `affects_service = none`): الكتاب اللي تاريخه من الانفكاك لحد قبل يوم المباشرة (بدون مباشرة = مفتوحة، والملغاة ما تدخل) **ما يمنح قدم** للعلاوة ولا للترفيع، فردي وجماعي، **بس يلغي العقوبات**. الفترات من `EmployeeLeave::noAppreciationCreditPeriods` و`dateInPeriods`، ومطبّقة بـ `AppreciationService` (`calculateAdvancementMonths`/`ForYear`، `getEmployeeAppreciationLetters` يعلّم `no_credit_leave` و`getAvailable*Letters` تستبعده، `getUnusedLettersCountBatch`)، و`LateAppreciationLetterService::plan` (`no_credit_leave`)، و`CorrectionOrderService::candidateLetters`. **أي مسار جديد يحسب كتب شكر لازم يستعملها.** تغيير الخاصية بنوع الإجازة يعيد حساب أصحاب الإجازات المنفكّة منه. حالات 32–34 بـ `HrScenarioTest`.
- **الغياب:** الأيام ÷ 30 يتقرّب للأعلى، مع استثناء `excluded_dates`.

### 4.6 احتساب الشهادة والتسريع (قرار 103)
1. **الاحتساب** (`AcademicPlacementService`): الموظف ينقل لـ `Academic_Achievement.min_job_grade_id/min_career_stage_id`، والعنوان يبقى. الشروط: الشهادة أعلى (`amount`) والدرجة الحالية ≥ حد الشهادة. التاريخ الجديد = **تاريخ التنفيذ (`now`)**، مو التخرج.
2. **أهلية التسريع** (`determineAccelerationEligibility`): فقط إذا الدرجة الجديدة **أدنى** (رقم أكبر)، والهدف الرجوع لدرجته ومرحلته السابقة. الفئة (نفسها أو مختلفة) تغيّر نوع التسريع بس.
3. **الخطوات** (`createAccelerationSteps`): كل خطوة درجة وحدة لفوق، **كل سنتين** من تاريخ الاستحقاق، المرحلة 1 إلا آخر خطوة تاخذ المرحلة الهدف. `updateEligibleStatus` يحوّل `pending → eligible`.
4. **التنفيذ** (`executeAcceleration`): يحتاج `eligible` + **دورة مكتملة**. بعدها `career_stage_date = eligibility_date`، `job_grade_date = eligibility_date − (stage − 1) سنة`، العنوان من `JobTitleRule` بنفس الفئة، ثم `recalculateFutureDates`.
5. **طول ما التسريع نشط ماكو علاوة ولا ترفيع** (`hasActiveAcceleration` → `null`).

### 4.7 المسار الوظيفي (عرض فقط)
- `EmployeeCareerTimeline` سجل مراحل للعرض (`career-timeline.index/show/summary/entry.show`). **ما يدخل بالحساب**: العلاوة تبدأ من `AllowanceHistory` ثم `career_stage_date`، والترفيع من `PromotionHistory` ثم `job_grade_date`.
- **التصويب منه انشال (2026-11-21)** مع `correctStage`/`cascadeRecalculate`/`updateEmployeeDates` وصلاحيتي `hr-career-timeline-correct/recalculate` (migration `2026_11_21_000003`). السبب: كان يغيّر المسار و`career_stage_date` بس، **مو سجلات العلاوة والترفيع**، فالموظف اللي عنده علاوة منفّذة بالنظام تصويبه ما يأثر على استحقاقه الجاي، وما كان يطلع وثيقة.
- البديل: تواريخ الاستحقاقات المنفّذة **بأمر التصويب** (§4.8)، والدرجة/المرحلة/`job_grade_date` من **تصحيح البيانات** (`employee-data-correction`).
- `is_corrected`/`correction_notes` بالمداخل القديمة تبقى معروضة. سجلات `allowance_correction`/`promotion_correction` القديمة تبقى تنحسب.
- `createInitialBaseline` (بعد الاستيراد) **ما يكتب** التواريخ القادمة؛ إعادة الحساب قبله هي المصدر. `ExecutedEventsService::shift` يحدّث نقطة البداية ومداخل المسار عند أمر التصويب.

### 4.8 أمر التصويب (`CorrectionOrderService`، صفحات `hr.correction-orders.*`)
الدائرة تصدر أمر تصويب لموظف لما يطلع تاريخ استحقاق **منفّذ** غلط: كتاب شكر ما انحسب (اعتيادي أو رئيس وزراء)، إجازة ما انحسبت، كتاب انحسب وهو خطأ، خطأ أو نقص. الأسباب ثابتة بـ `CorrectionOrder::REASONS` (اسم بالقائمة + عبارة الديباجة).
- **مداخل الصفحة:** القائمة الجانبية (الموارد البشرية ← أوامر التصويب)، كرت بلوحة الـ HR (`hr.dashboard`)، وبصفحة معلومات الموظف (`employee-details.show`) زر "أمر تصويب" بالعنوان (يفتح الإنشاء بـ `?employee_id=`) وقسم بآخر 10 أوامر للموظف (`$correctionOrders`). وكتاب الشكر المتأخر يفتح أمره بعد التطبيق.
- **موظف واحد لكل أمر.** المستخدم يختار الاستحقاق المنفّذ (من `ExecutedEventsService::events`، والموظف المستورد حدثه الوحيد بداية مرحلته) والتاريخ الصحيح.
- **الزحف:** كل استحقاق منفّذ بعده يزحف بنفس المدة (أشهر كاملة بـ `NoOverflow` + أيام)، والمستخدم يقدر يحدد تاريخ أي واحد منهم (`overrides`)، مثلاً ترفيع واصل سقف الشكر. التواريخ لازم تبقى متصاعدة وإلا الخطة تنرفض.
- **الاستحقاق القادم ما ينكتب يدوياً:** ينحسب بإعادة الحساب من التواريخ الجديدة. السبب إذا إجازة أو عقوبة لازم يتسجّل بصفحته حتى يأثر على الترفيع القادم (الإجازة تنفلتر بالدرجة للترفيع).
- **كتب شكر مختارة بالأمر** (اختياري، من `candidateLetters`: صادرة، غير مستعملة، مو خلال إجازة بدون قدم) تنسجّل `allowance_correction`/`promotion_correction` بدرجة ومرحلة الاستحقاق المصوَّب و`creditMonthsFor`، فتقدّم الترفيع بنفس الدرجة وما تنحسب مرتين. المدة نفسها يحددها المستخدم بالتاريخ.
- **الأمر الأصلي والكتاب المستبدَل** (migration `2026_12_17_000001`): كل سطر بيه `original_order_number/date` = الأمر الإداري اللي منح الاستحقاق. الافتراضي من `ExecutedEventsService::originalOrder` (الترفيع: `order_number/order_date` بالسجل؛ العلاوة: الرقم من ملاحظة "تنفيذ أمر إداري رقم X" والتاريخ من `administrative_orders`؛ قبل الاستيراد: فارغ). يتعدّل بعمود بالمعاينة (`original_orders[index][number|date]`، المدخل يغلب السجل) وبصفحة العرض (`lines[id][...]`). والأمر نفسه بيه `replaced_letter_number/date` = كتاب اعتيادي انحسب سابقاً وانشال بدال الكتاب الجديد (مثلاً 3 اعتيادي صارت PM + 2 = فرق 5 أشهر، وهذا تصويب يدوي لأن `LateAppreciationLetterService` ما يعرف كتب ما قبل الاستيراد فيعطي 6).
  - الطباعة تبني `:body` بـ PHP: "تقرَّر تصويب تاريخ استحقاق … للسيد/للسيدة (الاسم) الممنوح بموجب الأمر الإداري ذي العدد…"، "واحتسابه بدلاً من كتاب الشكر ذي العدد… المحتسب سابقاً"، ومصير الأوامر اللاحقة: الأسطر الزاحفة (`followingLines`) مع أوامرها، أو "ولا يترتب عليه تصويب أوامر لاحقة". عمود "الأمر الأصلي" بالجدول وبالـ Excel.
  - كتاب مختار (`letter_ids`) يصير `appreciation_letter_id` للأمر، ويُكتب مستنداً إذا `reason_text` فارغ.
- **`execute()`** (داخل transaction المستدعي، وآخر معامل `$originalOrders`): إعادة حساب (حالة "قبل" دقيقة) ← `ExecutedEventsService::shift` ← callback (تسجيل كتب) ← إعادة حساب ← الأمر بسطوره (سطر لكل استحقاق تغيّر، `is_anchor` للمصوَّب، `is_pre_import`) + قبل/بعد لتاريخ المرحلة والدرجة والعلاوة والترفيع القادمين ← سجل تصحيح `correction_order` وحقول التواريخ.
- **`shift`** يكتب `career_stage_date` بس إذا آخر حدث تغيّر، و`job_grade_date` بس إذا آخر ترفيع تغيّر.
- **تاريخ الدرجة المستورد (2026-11-22):** ملف الاستيراد ما بيه "تاريخ الحصول على الدرجة"، فـ `calculateJobGradeDateFromCareerStage` يحسبه = تاريخ المرحلة − (المرحلة − 1) سنين (كل الـ 155 على `edu`). يعني الكتب المنصرفة قبل الاستيراد داخلة بتاريخ الدرجة وبالترفيع، وهذا سبب `pre_import` بـ `months_credited = 0` (لو انحسبت تصير مرتين). وكتاب انحسب **خطأ** قبل الاستيراد داخل هم، فتصويب المرحلة وحده ما يأخّر الترفيع.
  - `CorrectionOrderService::derivedGradeDate`: لعلاوة "قبل الاستيراد"، بدون ترفيع بالنظام للدرجة الحالية، وتاريخ الدرجة = تاريخ الحدث − `from_stage` سنين (يعني محسوب، مو مصحّح يدوياً) → الخطة ترجّع `grade_date` (قديم/جديد = التاريخ الجديد − `from_stage` سنين).
  - خيار `shift_grade_date` بالمعاينة. فارغ = الافتراضي `shiftsGradeDateByDefault`: **مفعّل بس لـ `wrong_credit`**. كتاب ما انحسب أو إجازة: سجلهم يأثر على الترفيع بنفسه، فتحريك تاريخ الدرجة يحسبهم مرتين. المستخدم يقدر يغيّره، وتغيير السبب بالصفحة يرجّعه لافتراضي السبب.
  - `execute(..., $newGradeDate)` ← `ExecutedEventsService::shiftImportedGradeDate`: `job_grade_date` + `imported_job_grade_date` بنقطة البداية، وينسجّل بسجل التصحيح. الطباعة تكتب "ويُصوَّب تاريخ حصوله على الدرجة"، والـ Excel سطر "تاريخ الدرجة".
  - مثال #126: علاوة 2026-11-28 ← 2026-12-28 بكتاب خطأ: الدرجة 2022-11-28 ← 2022-12-28، الترفيع 2027-11-28 ← 2027-12-28.
- **المعاينة** (`create(..., persist: false)`، GET `?preview=1`) = نفس التطبيق داخل transaction يتراجع، فالمعروض هو المحفوظ بالضبط. فورم الحفظ ياخذ تواريخ الزحف من صفوف المعاينة، وأي تعديل بعد المعاينة يوقف زر الحفظ لحد إعادة المعاينة. تواريخ الزحف اليدوية تنحسب بس إذا الاستحقاق المصوَّب وتاريخه ما تغيّروا (`planned_index/planned_date`).
- **بعد الحفظ** تتعدّل بيانات الأمر بس (العدد والتاريخ والمستند والملاحظات والأوامر الأصلية والكتاب المستبدَل). الأمر بدون عدد = "غير صادر بعد". غلط التواريخ يتصلّح بأمر تصويب جديد، أو بالحذف.
- **الحذف = تراجع كامل** (`CorrectionOrderService::delete`، `DELETE correction-orders/{id}`، صلاحية `hr-correction-orders-delete` لأدوار `-create`، migration `2026_12_17_000002`): الاستحقاقات ترجع لـ `old_date` عبر `shift` (السجلات والمسار وتاريخ المرحلة/الدرجة)، وتاريخ الدرجة المستورد يرجع لـ `job_grade_date_before` إذا تغيّر، والكتب المسجّلة بالأمر تنحذف (`appreciation_letter_usage.correction_order_id`، يربطها `execute` بعد الـ callback: سجلات `selected_by_user` الجديدة للموظف)، ثم إعادة حساب وسجل تصحيح `correction_order_deleted`.
  - **ممنوع** (`deletionBlocker`، يطلع سببه بصفحة العرض بدال الزر): أمر أحدث لنفس الموظف (الأحدث أولاً)، علاوة/ترفيع منفّذ بعد الأمر، أو تاريخ أي حدث بالأمر تغيّر (`originalDates` يطابق السطر بالحدث بـ history id أو pseudo، وتاريخه الحالي = `new_date`).
- **الطباعة** (`print`) **على نموذج أمر العلاوة** (قرار المستخدم 2026-12-17): نفس شكلية الأمر الإداري عبر `hr.partials.order_print_styles` + `order_letterhead` + `order_print_digits` (مشتركة مع `administrative_orders/print`). صفحة عمودية: الترويسة (العدد، والتاريخ فارغ للكتابة باليد قبل الإصدار، بدون شارة)، "أمر إداري / م/ تصويب تاريخ استحقاق"، الديباجة `config('hr.print.order.types.correction.preamble')` (السند القانوني + `:body`)، ثم تصويب تاريخ الدرجة والاستحقاق القادم والملاحظة، "المرافقات: جدول تصويب…"، توقيع `signatory` (المدير العام) بمجال 3 سم (`.sign-gap` ؛ إذا النص طويل سكربت يقرّب الأسطر من 2 لحد 1.3 وبعدها المجال يتقلّص لحد 60px، لأن الصفحة ارتفاعها ثابت و"نسخة منه" كانت تنقص)، نسخة منه (`types.correction.copies_to` أو المشترك). صفحة عرضية: "جدول مرفق بالأمر الإداري…" (الاسم/العنوان/التحصيل rowspan، الاستحقاق، الدرجة/المرحلة قبل وبعد، الأمر الأصلي، التاريخين، المدة، الملاحظة). السيد/السيدة والضمائر (ه/ها، و"حصوله/له" بعبارة السبب) حسب `get_gender`.
- **Excel** (`excel`): نفس الجدول بملف xlsx عبر `App\Services\Export\XlsxWriter` (ZipArchive، بدون مكتبة، الورقة من اليمين لليسار).
- فروقات الراتب بأثر رجعي ما يحسبها النظام.
- مثبّت بحالات 37–43 بـ `HrScenarioTest` و`CorrectionOrderPagesTest` (وتاريخ الدرجة المحسوب بآخر 4 حالات بـ `CorrectionOrderPagesTest`).

## 5. الأوامر الإدارية

**المستحقين لحد تاريخ (`until_date`):** صفحتا إنشاء قائمة العلاوات والترفيعات بيهن حقل تاريخ (GET `?until_date=Y-m-d`، الافتراضي اليوم، الفارغ أو الغلط = اليوم عبر `AdministrativeOrderController::untilDate`). يمر لـ API المعاينة (`api.eligible-allowances/promotions`) ولـ `store` (حقل مخفي)، وبالخدمة `getEligibleEmployeesFor*($ids, $limit, $untilDate)` و`create*Order($ids, $untilDate)` بشرط `next_*_date <= $untilDate`. `eligibility_date` بالتفصيل يبقى تاريخ الموظف نفسه.
- **الموظف بقائمة مفتوحة ما يطلع بقائمة ثانية** (`employeesInOpenOrders`): يُستبعد كل موظف إله تفصيل مو `executed` بأمر من نفس النوع غير محذوف. حذف المسودة يرجّعه، وتفصيل فشل تنفيذه يتنفذ من نفس الأمر.
- ماكو مستحقين أو كلهم بدون راتب بالسلّم = `rollBack`، ما ينخلق أمر فارغ.
- مثبّت بـ `AdministrativeOrderCreationTest` (يحتاج `hrEmployee` من `AdministrativeOrderExecutionTest`، فشغّل مجلد `tests/Feature/Hr` كامل).

**التنفيذ** (`AdministrativeOrderService::executeOrder`، تفصيل بتفصيل):
1. كل تفصيل بـ `DB::transaction` خاص (savepoint): فشل موظف يلغي كتاباته هو بس، والتفصيل يبقى غير منفّذ والأمر `issued`. إعادة التنفيذ تكمّل غير المنفذة.
2. **علاوة:** `AllowanceHistory` ← تسجيل الكتب (من `career_stage_date` القديم) ← تحديث المرحلة والراتب والتاريخ ← `refreshCalculatedDates`.
3. **ترفيع:** يحسب بداية الدرجة القديمة **قبل** التحديث ← تحديث الدرجة والمرحلة والراتب والعنوان والتواريخ ← `PromotionHistory` ← تسجيل الكتب ← `refreshCalculatedDates`.
4. `refreshCalculatedDates` = **نفس دوال** `recalculateSingleEmployee` بس يرمي exception عند الفشل. **لا ترجّع حساب inline منفصل** (`AdministrativeOrderExecutionTest`).

**تاريخ الدرجة/المرحلة الجديد** (`determinePromotionDate/AllowanceDate`): `detail.eligibility_date`، وإلا `next_*_date`، وإلا تاريخ التنفيذ. الطريقة البديلة بـ `config hr.administrative_orders.*_date_calculation_method` = `eligibility_date` (افتراضي) / `order_date` / `execution_date`.
- **التنفيذ قبل تاريخ الاستحقاق مسموح:** الراتب والمرحلة يتغيرون يوم التنفيذ، بس التواريخ = تاريخ الاستحقاق (مستقبلي)، والاستحقاق الجاي ينحسب منه.
- الطريقة الفردية (`executePromotion/executeAllowance` بـ `promotions.*`) تستعمل `now()` بعكس الأمر الإداري.

**طباعات الأمر الإداري (`print.blade.php`، شكليات الورد المعتمدة 2026-11-26)، حسب `$variant`:**
| variant | المسار | الورد | الفرق |
|---|---|---|---|
| `allowance` | `administrative-orders/{id}/print` (`printList`) | "امر علاوة 2026" | "أمر إداري / م/ العلاوات السنوية"، المرفقات بـ السيد/السيدة، توقيع المدير العام بمجال 3 سم. الديباجة منقّحة ومختصرة عن الورد (قرار المستخدم 2026-12-31) |
| `promotion` | نفس المسار للترفيع | بدون ورد (قرار المستخدم 2026-12-31 بدل "امر ترفيع" اللي كان نصه محضر) | "أمر إداري / م/ ترفيع"، العدد والتاريخ = `administrative_order_number/date`، الديباجة "وإلحاقاً بقرار الترفيع المرقم" بـ `:decision` ("رقم في تاريخ"، فارغ للكتابة باليد قبله)، المرافقات ← المدير العام بس (`committee_signatures = false`) بمجال توقيع 3 سم (`.signatory.sign-space`)، نسخة منه 3 أسطر |
| `protocol` | `administrative-orders/{id}/print-protocol` (`printProtocol`، ترفيع بس وإلا 404؛ زر "طباعة المحضر" بصفحة العرض) | "محضر ترفيع" | العدد والتاريخ = `protocol_number/date`، الديباجة مختصرة بدون أسماء اللجنة `:members` (قرار المستخدم 2026-12-31 خلاف الورد؛ الأسماء بالتواقيع بس)، المرافقات ← اللجنة ← المدير العام (المرافقات فوق التواقيع بكل الأنواع، قرار المستخدم 2026-12-28 خلاف الورد)، مجال التوقيع 2 سم فوق اللجنة و3 سم فوق المدير العام (`.sign-space`)، بدون إطار، نسخة منه 4 أسطر |
| `decision` | `administrative-orders/{id}/print-decision` (`printDecision`، ترفيع بس) | ⚠️ **ما عندنا ورد** (مبدئي على نمط أمر الترفيع) | العدد والتاريخ = `decision_number/date`، الديباجة "وإلحاقاً بمحضر الترفيع المرقم" بـ `:protocol` ("رقم في تاريخ"، فارغ للكتابة باليد قبله)، بدون تواقيع اللجنة (`committee_signatures = false`)، مجال توقيع المدير العام 3 سم، مجموعة إعدادات "طباعة قرار الترقية والترفيع" |
- **صفحة 1** (A4 عمودي، `@page cover` بهامش 7mm وارتفاع 281mm: بدون هامش الطابعة الحقيقية تدفع الصفحة لورقة ثالثة فارغة، إطار رفيع-سميك-رفيع إلا إذا `frame => false`، علامة مائية): الترويسة (يمين: "وزارة التربية" + `public/images/literacy-logo.jpg`؛ وسط: بسمه تعالى + جمهورية العراق + `iraq-emblem.jpg`؛ يسار: الجهة + الشعبة + العدد + التاريخ، **بدون نقاط** بعد العدد والتاريخ). الخط الرمادي تحت العمودين = خلفيتين `linear-gradient` (رمادي 7px + أسود 1px) **مو `box-shadow`**: الـ shadow كان يطلع بطباعة Chrome خط رفيع عمودي بحافة العمود جنب الشعار. والصور عليها `clip-path: inset(4px)` لأن `literacy-logo.jpg` بحافته خط رفيع. قبل الإصدار: العدد فارغ والتاريخ "/ / سنة" للكتابة باليد، **بدون شارة "غير نافذ"** (يُطبع ويوقَّع ثم يُصدَّر، وبعدها يُدخل العدد والتاريخ).
- **صفحة 2+** (`@page annex` A4 عرضي):
  - العلاوة: عنوان "جدول مرفق بالأمر الإداري…"، الدرجة/المرحلة والراتب قبل وبعد، **تاريخ الاستحقاق القديم** (`previousDatesForPrint`: `career_stage_date` لغير المنفّذ، `period_start` من `ExecutedEventsService` للمنفّذ) و**الحالي** (`eligibility_date`)، كتب الشكر (عدد + "العدد في التاريخ")، الملاحظات.
  - الترفيع والمحضر (مثل الورد، بدون عنوان): ت، الاسم الثلاثي، التحصيل، تاريخ استحقاق الترفيع (`eligibility_date`، عمود واحد)، "بجانب الحذف" (العنوان الوظيفي + الدرجة قبل) و"بجانب الاحداث" (بعد)، الراتب الاسمي (`new_salary`)، كتب الشكر "(العدد في ي/ش/سنة)"، **الدورات**.
  - **الدورات** (`coursesForPrint`): رموز الدورات المكتملة (`course_code`، مفصولة بـ "، "). غير المنفّذ = من `determineGradeStartDate`؛ المنفّذ = من آخر ترفيع لـ `from_job_grade` قبل الاستحقاق لحد `eligibility_date`. **العنوان التدريسي فارغ دائماً**؛ الماجستير والدكتوراه تطلع دورتهم إذا عندهم.
  - العناوين (`promotionTitlesForPrint`): المنفّذ = `from_job_title/to_job_title` من حدث الترفيع بـ `EmployeeCareerTimeline` المربوط بالأمر؛ غير المنفّذ = الحالي + `JobTitleRule::getNextJobTitle` (وإلا يبقى نفسه).
  - الكتب (`lettersForPrint`): المنفّذ = المسجّل بـ `appreciation_letter_usage` على الأمر (`used_for` حسب النوع)؛ غير المنفّذ = `AppreciationService::selectLettersForOrder` من نفس تاريخ البداية اللي يستعمله التنفيذ (العلاوة `career_stage_date`، الترفيع `PromotionHistory::currentGradeEntryDate`)، فالطباعة = اللي راح يتسجّل.
  - **بدون** سطر عدد المشمولين وبدون تواقيع المنظِّم.
- النصوص بـ `config('hr.print.order')`: مشترك (الترويسة، `signatory`، `copies_to`، `committee`) + `types.allowance|promotion|protocol` (`subject`، `preamble`، واختياري `copies_to`/`frame`). الديباجة escaped وفيها: `:year` = سنة تاريخ الأمر/المحضر (أو الحالية قبله)، `:members` = "(name – role) و(…)" من `committee`، `:range` = "تبدء بالتسلسل (1) (**الأول**) وتنتهي بالتسلسل (N) (**الأخير**)". `committee`: `name/role` للديباجة و`sign_name/sign_title` للتواقيع (مدير القسم اسمه بالديباجة "احمد محمد عبد الله" وبالتوقيع "احمد محمد الموسوي" مثل الورد)؛ تنعرض بالعكس حتى يطلع مدير القسم يسار الصف. مربع `.signatory` عرضه `min-width: 7cm` (يتوسع) والمسمى `.sign-title` بـ `white-space: pre`: `signatory.title` نص متعدد الأسطر (`textarea` بالإعدادات) وكل سطر ينطبع تحت الثاني ("المدير العام" وتحتها "نائب رئيس مجلس محو الامية في المحافظة") بدون التفاف، حتى المسميات الطويلة مثل "نائب رئيس مجلس محو الامية" تبقى بسطر واحد. أرقام الأمر الوزاري وأمر تأليف اللجنة ثابتة بالنص.
- **الأرقام بالعربي (٠١٢...)**: سكربت بآخر الصفحة يحوّل كل أرقام النص. يعني أي HTML يجي من السيرفر بأرقام لاتينية.
- الستايل والترويسة وتحويل الأرقام بـ `hr.partials.order_print_styles/order_letterhead/order_print_digits`، مشتركة مع طباعة أمر التصويب. الشكلية القديمة (`hr.partials.print_styles` + `hr.print.signatures/copies_to`) انشالت؛ باقي `hr.print.header_lines` لترويسة Excel أمر التصويب بس.

## 6. Queue أو تنفيذ مباشر

مفتاح واحد: `config('hr.use_queue')` (`HR_USE_QUEUE`، **الافتراضي `false`** = تنفيذ مباشر بدون `queue:work`). يتحكم بـ:
1. **إعادة الحساب الجماعية:** كلها عبر `EmployeeRecalculationService::dispatchRecalculationJobs` (`[]` = ولا موظف، `null` = الكل). المباشر ينفذ `RecalculateEmployeesBatchJob` بـ `dispatchSync` مع نفس الـ lock، ويرجع `message`. المستدعون (كتب الشكر، المراقبة، `promotions.recalculate.all`) يعرضون `$result['message']`.
2. **تنفيذ الأمر الإداري:** `AdministrativeOrderController::execute`.
3. **استيراد Excel:** `EmployeeImportController::runImport` (`dispatchSync` + `set_time_limit(0)`). الصفحة تبقى "جاري المعالجة" لحد ما يخلص الطلب (`EmployeeImportWithoutQueueTest`).

- `hr.recalculation.use_queue` و`administrative_orders.use_queue_for_recalculation` **ما تحدد Queue**؛ بس إذا إعادة الحساب تمر بالـ lock أو بحلقة بسيطة.
- `RecalculationLock` يمنع عمليتين جماعيتين سوا إلا إذا `queueIfBusy`.
- `QUEUE_CONNECTION=database`. إذا `HR_USE_QUEUE=true` لازم `queue:work`. موديول الرواتب ما يستعمل queue (إضافة الكل sync).
- **إذا صفحة الاستيراد علقت والمفتاح مطفي:** مو الـ queue. شوف `node.exe` (ابن `cmd.exe` تحت Apache) = القراءة بطيئة (§7).

## 7. استيراد Excel (`EmployeeImportService`)
- يقرأ **الورقة الأولى فقط** عبر Node: `resources/scripts/read-excel.cjs` (`node_modules/xlsx`، المسار بـ `escapeshellarg`). **السكربت يقص `!ref` على الخلايا الفعلية**، لأن ملفات تعلن مدى مليون صف وتخلي القراءة دقائق (`ReadExcelFileTest`). Node يشتغل تحت Apache (SYSTEM، الـ PATH بيه nodejs).
- الأعمدة تنعرف بالعنوان (`mapExcelRowToEmployee`)، و`normalizeRowKeys` يشيل المسافات ويطبق `$headerAliases` (مثلاً `استحقاق قديم` = `أستحقاق قديم`).
- **تاريخ التعيين** (`appointment_date`) من عمود `المباشرة لأول مرة`، وأسماؤه البديلة بـ `$headerAliases`: `تاريخ التعيين`، `تاريخ المباشرة`، `المباشرة لاول مرة`، `تاريخ اول مباشرة`... منه تنحسب سنوات الخدمة (§4.2). إعادة استيراد موظف موجود تحدّثه، والكتب والإجازات والعقوبات ما تتكرر (تفحص الموجود).
- **مكان العمل** (`facility_id`): عمود `مكان العمل` بالاسم الكامل (`findOrCreateFacility`، ينشئ منشأة إذا ما لگاها)، وإذا ماكو، عمود `مركز محو الامية` (أسماؤه البديلة: `المركز / المدرسة`، `المركز`، `المدرسة`؛ أسماء مختصرة) عبر `findLiteracyCenterFacility`: `مركز X لمحو الأمية` ← الاسم نفسه ← `مدرسة X للتعليم المسرع` ← `X للتعليم المسرع` ← منشأة وحيدة تحتوي الاسم، و`مدرسة X` تبدأ بالمدرسة قبل المركز (توحيد أ/ا، ة/ه). **ما ينشئ منشأة**، والغامض (`الاولياء` = ذكور أو إناث) يبقى فارغ مع تحذير. **الخلية الفارغة = default العمود `facility_id = 1` (الوزارة)**؛ قبل هذا الإصلاح كل الملف صار وزارة لأن عمود `مكان العمل` ما موجود بيه.
- **`أستحقاق قديم` = `career_stage_date`**. إذا ماكو `تاريخ الحصول على الدرجة`: تقديري = تاريخ المرحلة − (المرحلة − 1) سنة.
- الموظف ينعرف بـ `الرقم الوظيفي` **أو** `الاسم الثلاثي`، وبدون الاثنين `skipped`.
- **كتب الشكر:** `(7211 في 1/3/2026)` أو `3300في2025/3/1`، وبدون تاريخ ما ينضاف. **التواريخ النصية يوم/شهر/سنة**، أو سنة/شهر/يوم إذا السنة أولاً. الكتاب قبل بداية المرحلة = `pre_import`.
- **العقوبات كرقم** (`penaltyFromMonthsColumn`): عقوبة نوعها `base_delay_months` = الرقم، بتاريخ `career_stage_date` ورقم أمر "مستورد". إذا الملاحظات بيها إجازة، الرقم = تأخير إجازة (`processLeaves`).
- **الجنس** (`gender_id`, 2026-11-24): عمود `اناث` (بدائله: `إناث`، `الاناث`، `الإناث`، `انثى`، `أنثى`). أي قيمة غير 0 = أنثى (`Gender::FEMALE = 3`)، فارغ أو 0 = ذكر (`Gender::MALE = 2`)، وإذا الملف ما بيه العمود ما يتغير (`genderFromFemaleColumn` → null؛ الافتراضي `1` = غير محدد). جدول `gender`: 1 غير محدد، 2 ذكر، 3 أنثى (ثوابت بـ `Gender`). حتى الخلية الفارغة تتميّز عن العمود المفقود، **`read-excel.cjs` يقرأ بـ `defval: null`**: كل عمود يوصل، والفارغ null. فـ `normalizeRowKeys` يخلي القيمة المعبّاة تغلب الفارغة لما عمودين ينتهون لنفس الاسم الموحّد. الموظفين المستوردين قبل هذا كلهم على 1: إعادة الاستيراد تصلّحهم.
- `الملاحظات` نص حر (إجازات، دورات، تسريع)، والنصوص المعقدة (قطع إجازة، فترة مدورة) **تنفهم غلط**.
- الموظف اللي خلص علاوات درجته: `next_allowance_date = null` وتاريخه بـ `next_promotion_date`.
- بعد الاستيراد: `recalculateSingleEmployee`، ثم `createInitialBaseline`.

**العنوان الوظيفي:**
- المعلمون من المسار + الدرجة (`resolveTeacherTitleName`)، والباقي مطابقة كاملة (توحيد مسافات وأ/ا)، وإلا فارغ مع تحذير. **ماكو مطابقة جزئية** (كانت تربط "سائق اقدم" بـ "امين صندوق اقدم").
- **اختصارات** (`expandTitleAbbreviations`، معتمدة من المستخدم): `م.ر.` = معاون رئيس، `م.خ.` = معاون خدمة، `م.` = معاون.
- **مطابق بس بدرجة ثانية:** `walkTitleLadderToGrade` يمشي بالسلّم (`next_job_title_id`) لحد درجة الموظف، للخلف أو للأمام. إذا ما يوصل يبقى المطابق مع تحذير.
- **سلّم موظف الخدمة** (فئة 19، اسمها على `edu` "موظف خدمة" وبالـ seeder "معاون خدمة"؛ من المستخدم 2026-11-26 **حرفياً**، migration `2026_11_26_000002`): موظف خدمة (10) → موظف خدمات اقدم (9) → موظف خدمة اقدم (8) → موظف خدمات (7) → موظف خدمات (6) → موظف خدمات (5، آخر السلّم = حد الترفيع). العناوين 8–5 نفس الـ IDs (124–127) بأسماء جديدة، و10 و9 مضافة.
  - العناوين القديمة "معاون خدمة اقدم"/"رئيس معاون خدمة اقدم" (و`م.خ.اقدم`) بالملفات تنربط بـ "موظف خدمات" عبر `EmployeeImportService::RETIRED_TITLES`، والدرجة تحدد العنوان بالسلّم.
- **مسارات المعلمين** (`TeacherJobTitlesSeeder`، آمن للتكرار، مسجّل بـ `DatabaseSeeder` بعد `JobCategoriesSeeder` وقبل `Employee_Seeder`، ولازم يشتغل قبل الاستيراد):
  - "معلم" (دبلوم): خامس=8 … أقدم=3، أقدم ثاني=2 (آخر السلّم).
  - "معلم جامعي" (بكالوريوس): خامس=8 … أقدم=3، أقدم ثاني=2، أقدم أول=1. "معلم جامعي خامس" (8) مستنتج، لأن المصادر تبدي من 7.
  - المصدر: جدول تعديل قانون الملاك 2024 (moj.gov.iq) ودليل رواتب الكوادر التربوية.

**طريقة التجربة الآمنة على بيانات حقيقية:**
1. انسخ `edu` لـ `edu_testing` (CREATE LIKE + INSERT SELECT مع `NO_AUTO_VALUE_ON_ZERO`، بسبب `job_grade.id=0`).
2. شغّل الـ seeder والاستيراد مع فرض `database.connections.mysql.database = edu_testing` والتأكد قبل الكتابة.
3. قارن `next_allowance_date ?? next_promotion_date` مع `أستحقاق جديد`.

⚠️ اختبارات Pest تمسح `edu_testing`، فالتجربة تنعاد بعدها.

## 8. قواعد لأي كود جديد

1. **الروابط:** الموقع تحت `https://localhost/edu-app/public/{ar|en}/` (مجلد فرعي + `mcamara/laravel-localization`). **أي رابط أو `fetch` بالـ JS بـ `route()`**، مو مسار ثابت. للمعرّف: `'{{ route('hr.x.show', 987654321) }}'.replace('987654321', id)` (`HrRoutesTest`).
2. **المسارات:** أي مسار بمقطع ثابت ينحط **قبل** `/{id}`، و`{id}` عليه `whereNumber`.
3. **الصلاحيات:** كل route عليه `permission:hr-<feature>-<action>` (`HrRoutesTest`). **صلاحية جديدة = migration تنشئها وتعطيها للأدوار + سطر بـ `Permission_Seeder` (`findOrCreate`)**. الصلاحية غير الموجودة تمنع الكل حتى الأدمن. مثال: `2026_11_17_000001_add_missing_hr_route_permissions`.
4. **تصدير Excel:** ماكو مكتبة (لا PhpSpreadsheet ولا maatwebsite). استعمل `App\Services\Export\XlsxWriter` (ورقة وحدة RTL، دمج، عرض أعمدة، A4). صفحات طباعة الأوامر الرسمية تستعمل `@include('hr.partials.order_print_styles')` و`order_letterhead`.
5. **أسماء الملفات = اسم الكلاس حرفياً** (PSR-4 على Linux). ملفات قديمة ما تطابق (مثل `Allowancehistory.php`، `Penaltycontroller.php`)، والـ namespace `App\Models\HR` و`App\Http\Controllers\HR` بينما المجلد `Hr`. هذا يشتغل على Windows بس. `TrainingCourse` و`EmployeeCareerTimeline` يستعملون `App\Models\Hr`.
6. **Models مكررة ميتة:** `app/Models/Models/HR/AcademicPlacement*`، لا تعدّل عليها.
7. **حقول جديدة على `Employee`** لازم تنضاف لـ `$fillable`، وإلا تنحذف بصمت من `update()`.
8. **السجل التاريخي للدرجة** عبر دوال §4.3، و**شروط الترفيع** عبر `canBePromotedStructurally`، و**التواريخ بعد أي تعديل** عبر نفس دوال إعادة الحساب.
9. **Tests:** `tests/Feature/Hr/` (Pest)، التشغيل `php vendor/bin/pest tests/Feature/Hr`. القاعدة **`edu_testing`** مفروضة بـ `phpunit.xml`، و`tests/CreatesApplication.php` يرفض غيرها لأن `RefreshDatabase` يمسح كل الجداول.
   - **`HrScenarioTest.php` هو المرجع العملي للقواعد** بقيم محسوبة يدوياً. أي تعديل على الحسابات يبقيها ناجحة أو يحدّث الحالة عن قصد.
   - البيانات المرجعية تنزرع داخل كل test بـ `DB::table`، وأعمدة FK بـ `employees` لازم تنحط `null` (`hrEmployee()`).
   - باختبارات الصفحات عطّل `LocaleSessionRedirect` و`LaravelLocalizationRedirectFilter` (`EmployeeSearchPageTest`).
   - لا ترسم صفحة كاملة بالـ layout داخل `AdministrativeOrderCreationTest`: خلّت `node` بـ `EmployeeImportWithoutQueueTest` يطلع بكود 1073741845. استدعِ الـ controller وافحص `getData()`.
10. **Font Awesome مو محمّل بالـ layout**: `<i class="fas ...">` ما تطلع (36 صفحة تستعملها، أكثرها `administrative_orders` و`academic_placement`). أزرار الإجراءات تنكتب نص (عرض، تعديل، حذف، طباعة)، مو أيقونة بس. صُلحت بقائمة الأوامر الإدارية وقائمة الدورات (2026-12-15).
   - `tests/Feature/ExampleTest.php` فاشل أصلاً (يتوقع 200 من `/` ويرجع 302).

## 9. مخاطر قائمة ⚠️

1. **Transactions متداخلة:** `recalculateSingleEmployee` تفتح transaction خاصة، وإذا فشلت ترجع `success=false` **بدون exception**، فالخدمة الأم تعمل commit والتواريخ تبقى قديمة بصمت.
2. **تنفيذ الأمر بالـ queue:** `executed_by` يصير `null` داخل الـ Job. الحماية من التنفيذ المزدوج تفحص `isExecuted()` بس، والأمر يبقى `issued` طول ما الـ Job شغال، فضغطتين = Jobين.
3. **`ImportEmployeesJob` بـ `tries=3`** والاستيراد مو idempotent، فإعادة المحاولة ممكن تكرر بيانات.
4. **Lock عالق:** طلب إعادة حساب مباشر انقطع بالنص يخلي `RecalculationLock` على `processing` ويمنع الباقي ("يوجد عملية قيد التنفيذ"). الحل `php artisan recalculation:clean-old` أو تحديثه يدوياً لـ `failed`. حد التنفيذ المباشر 600 ثانية.
5. **`hr:fake-dates`** يكتب تواريخ وهمية **بدون تأكيد ولا فحص بيئة**. لا تشغّله على بيانات حقيقية.
6. **أرقام سحرية:** الشهادات 1–11 كـ consts (محو الامية 11 بالآخر حتى ما تتغيّر الـ IDs) بـ `PromotionLimitService` و`[9, 10]` hardcoded بـ `PromotionCalculationService`. أنواع الإجازات تنزرع **داخل الـ migration** `2024_12_01_create_employee_leaves_table`، و"إجازة المعين المتفرغ" (`none`، `appreciation_credit = false`، 24 شهر) بـ `2026_11_24_000001_add_full_time_caregiver_leave_type`.
7. **Config متناقض:** `hr.allowances.max_career_stage` = **30** (الكود يفترض 11)، و`promotion_limits.max_stage_in_allowance_path` = 11. والقيمة الفعلية ممكن تكون معدّلة من صفحة الإعدادات (§12)، فشوف جدول `hr_settings` قبل ما تعتمد على الملف.
8. **بيانات منفّذة قبل إصلاحات 2026-11-17** ممكن تواريخها غلط. الحل إعادة حساب (`employees:recalculate` أو `monitor.manual-recalculation`). استخدام كتب الشكر الناقص بالترفيعات القديمة **ما يتصلّح** بإعادة الحساب.

## 10. أسئلة قانونية مفتوحة ❓

1. **مدة الإجازة مقابل الغياب:** الإجازة بـ `diffInMonths` (أشهر كاملة، 24 يوم = صفر)، والغياب أيام ÷ 30 للأعلى (24 يوم = شهر). مو مصلَّح لأنه قرار قانوني.
2. **كتاب شكر بالدرجة الحالية قبل دخول المرحلة الحالية وغير مستعمل:** ما ينحسب لا للعلاوة ولا للترفيع (حالة 06 بـ `HrScenarioTest`). على `edu` الموظف #110 عنده كتاب مسجّل `pre_import`؛ إذا الجواب "ينحسب للعلاوة الجاية"، احذف سجله.
3. **عقوبة مستوردة من رقم:** التاريخ ورقم الأمر مستنتجين، يحتاج تدقيق.
4. **أمر تصويب لكتاب انحسب خطأ:** الأمر يأخّر التواريخ، بس سجل استخدام الكتاب (`months_credited`) يبقى، فيدخل بقدم الترفيع القادم بنفس الدرجة. يحتاج قرار: يتصفّر سجل الاستخدام بالأمر؟

## 11. حالة البيانات على `edu` (لقطة 2026-11-18، تتقادم)
- 155 موظف مستورد. مقارنة الاستيراد مع `أستحقاق جديد`: 148/155. الباقي معروف: 13 (كتاب بدون رقم)، 88 (كتاب مكرر)، 110 (سؤال §10.2)، 136/143/147 (الملف ما يحسب كتبهم، سؤال مفتوح)، 156 (قطع إجازة، إدخال يدوي).
- `TeacherJobTitlesSeeder` انشغّل: "معلم" فئة 36، "معلم جامعي" فئة 37.
- إجازة مؤثرة وحدة (#155، سنة كاملة). ماكو سجلات تاريخية ولا تسريع. ما انستعمل التصويب.
- **المعين المتفرغ (2026-11-24):** 14 إجازة بانفكاك وبدون مباشرة (مفتوحة: كتب الشكر بعد الانفكاك ما تقدّم لحد ما تتسجّل المباشرة)، لـ 125، 131، 135، 139، 142، 143، 151، 20، 52، 77، 119، 73، 148، 146. أمر الانفكاك بنفس رقم وتاريخ أمر الإجازة (الجدول ما بيه أمر انفكاك). تأخّر بس 135 (+3)، 142 (ترفيع +3)، 148 (+1). #139 تاريخ أمره بالجدول 2026/6/22 غلط، الصحيح 2025/6/22 (تأكيد المستخدم). وسبعة من الجدول **مو موجودين بالنظام**: عبير عبودي فهد، حازم سالم عذاب، هادي عبد السيد بلكت، محمد خزعل جابر، رضا رسول عبد، عباس فاضل عليوي، منال احمد سعيد.
- **ولا موظف عنده `appointment_date`** (155/155، 2026-11-21)، فشرط الخدمة للدبلوم الإداري (136، 148) يوقفهم لحد ما يندخل. بعد migration `2026_11_21_000004` وإعادة الحساب تغيّر 9 بس: معلمين دبلوم بالدرجة 4 صار عدهم ترفيع (4، 26، 30، 62، 68، 84، 94، 95، 117).
- أوامر التصويب: `2026_11_21_000001/2` انشغّلت على `edu` (2026-11-21، الصلاحيات لـ admin وaccountant). `2026_11_21_000003` (شيل صلاحيتي تصويب المسار) انشغّلت. `2026_11_21_000004` (`is_teaching` + الدبلوم 8/5 + الإعدادية 8/1) انشغّلت وانعاد الحساب.
- الأمر 1 تنفّذ 2026-11-18 بتاريخ استحقاق 2026-11-28.

## 12. الإعدادات من الواجهة (`hr.settings.*`، 2026-11-26)
كل قيم `config/hr.php` تتعدّل من صفحة "الإعدادات" (القائمة الجانبية + كرت بلوحة الـ HR)، **بدون تغيير أي `config('hr.…')` بالكود**:
- `App\Services\Hr\HrSettings::apply()` بـ `AppServiceProvider::boot`: يحفظ الملف الأصلي بـ `config('hr_defaults')`، ثم يكتب فوق `config('hr')` سطور جدول `hr_settings` (`key` بعد `hr.`، `value` JSON). القراءة بـ cache `hr_settings.overrides` (forever، ينمسح عند الحفظ). أي خطأ بالقاعدة (قبل migrate) = ولا override.
  - بعد `config:cache` الملف المخزّن بيه القيم المعدّلة، فـ `apply` يرجّع `hr` من `hr_defaults` كل مرة قبل التطبيق.
- **القيمة المساوية للافتراضي ما تنحفظ** (السطر ينحذف)، فتعديل الملف يوصل لكل مفتاح ما تغيّر. المقارنة بـ `HrSettings::same` بدون ترتيب المفاتيح، لأن MySQL JSON يعيد ترتيبها.
- **مفتاح جديد بالملف ما يطلع بالصفحة** لحد ما ينضاف لـ `HrSettings::fields()` (المجموعة، النوع: bool/int/select/text/textarea/lines/committee/signatures، label، help، min/max، rows لـ textarea، nullable، default). المفاتيح الغير معرّفة بـ `fields()` ما تنطبق حتى لو بالجدول.
- المجموعات (`groups()`): قواعد العلاوات، قواعد الترفيع (`recalculate = true`: بعد الحفظ تنبيه بزر "إعادة حساب الكل"، **ما تنعاد تلقائياً**)، تنفيذ الأوامر، طباعة الأوامر (مشترك/علاوة/ترفيع/محضر/قرار)، طباعة أمر التصويب (`types.correction` + أسطر ترويسة Excel؛ نوع الحقل `signatures` انشال)، تقني (`use_queue` وأحجام الدفعات، مع تحذير queue:work).
- `lines` = سطر لكل عنصر؛ `copies_to` لنوع الأمر أو للتصويب فارغ = `null` (يرجع للمشترك/ما ينطبع). `signatures`: الوضع creator/blank/text ← `name` = `'creator'`/`null`/النص. صفوف اللجنة والتواقيع الفارغة تنشال.
- "استرجاع الافتراضي" لكل مجموعة (`settings.reset` بـ `group`).
- صلاحيات `hr-settings-edit` (الصفحة) و`hr-settings-update` (الحفظ والاسترجاع)، migration `2026_11_26_000004` تعطيها لأدوار `hr-promotions-recalculate-all` (على `edu`: admin وaccountant، انشغّلت 2026-11-26). الجدول `2026_11_26_000003`.
- مثبّت بـ `HrSettingsTest`. بالاختبارات اللي تغيّر الإعدادات نادي `HrSettings::refresh()` بـ afterEach.
