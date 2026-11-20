# موديول التعليم العام والملاك (ges)

> مرجع لـ Claude بالجلسات القادمة: المسميات، والترابط، ونقاط الدخول، والقواعد.
> **موديول مستقل عن الـ HR** (قرار المستخدم 2026-11-18). ما يستعمل كود ولا routes ولا صلاحيات الـ HR.
> آخر تحديث: 2026-11-20.

## 1. الغرض والمواقع

يدير **مكان عمل الموظف**: ملاكه، وأوامر النقل والتكليف والتنسيب مع الانفكاك والمباشرة، وتكليف الموظف بالإدارة (مدير) أو معاوناً لجهة.

| الطبقة | الموقع |
|---|---|
| Routes | `routes/ges/ges.php` (prefix `/ges`، names `ges.*`)، مسجّل بـ `routes/web.php` داخل `checkStatus` |
| Controller | `app/Http/Controllers/Ges/StaffingController.php` |
| Service | `app/Services/Ges/StaffingService.php` (كل المنطق، تُنشأ بـ `new`) |
| Models | `app/Models/Ges/EmployeeMovement.php`، `app/Models/Ges/EmployeePositionAssignment.php` |
| Views | `resources/views/ges/` (`_nav` شريط الأقسام والرسائل، `_select2`، `nav/navigation` للشريط الجانبي) |
| Migrations | `database/migrations/ges/` |
| Tests | `tests/Feature/Ges/StaffingTest.php`، التشغيل `php vendor/bin/pest tests/Feature/Ges` |

- **المدخل:** رابط "التعليم العام والملاك" (`word.ges`) بالقائمة الرئيسية (`layouts/navigation.blade.php`، صلاحية `dashboard-ges`) وقسم بالشريط الجانبي (`layouts/sidebar.blade.php`). الرابط كان يشير لـ `disengagement.index` غير المسجّل؛ `DisengagementController` قديم وما مربوط بأي route.
- **نقاط التماس مع باقي النظام:** `Employee` (`app/Models/Basic/Employee/Employee.php`: الحقول بـ `$fillable`، والعلاقات `assignmentFacility`, `placementFacility`, `movements`, `positionAssignments`، والـ accessor `work_facility_id`) و`Facility` (`facilitys`). **ما يأثر على حسابات الـ HR** ولا على `salary_address_id` (عنوان الراتب يبقى يدوي). بس **مباشرة النقل تغيّر جهة الراتب** للموظف اللي عنوان راتبه فارغ، لأن الرواتب تاخذ الملاك بديلاً ([f.md](f.md)).

## 2. المصطلحات

| المصطلح | بالكود | ملاحظة |
|---|---|---|
| الملاك | `employees.facility_id` | الجهة الأصلية. يتغيّر بمباشرة **النقل**، أو بـ **تصحيح الملاك** (تصحيح أخطاء إدخال) |
| النقل / التكليف / التنسيب | `EmployeeMovement.type`: transfer / assignment / placement | أمر + انفكاك + مباشرة |
| مكان التكليف / التنسيب | `facility_id_assignment` / `facility_id_placement` | مؤقت، الملاك يبقى. الأعمدة قديمة بالـ migration الأصلي وما كانت مستعملة |
| مكان العمل الفعلي | `Employee::work_facility_id` | التكليف، وإلا التنسيب، وإلا الملاك |
| الانفكاك / المباشرة | `release_*` / `commencement_*` بـ `EmployeeMovement` | **غير** انفكاك ومباشرة الإجازة بالـ HR |
| تكليف بالإدارة / معاون | `EmployeePositionAssignment.position`: manager / assistant | `assistant_title` حر، مثل "معاون إداري" |
| ملاك جهة | `StaffingService::facilityStaff` | كل من يخص جهة |
| الجهات | `facilitys` + `facility_types` | وزارة، مديرية، مكتب المعاون الإداري/الفني، قسم، شعبة، مدرسة، روضة... (917 جهة على `edu`) |

## 3. الحالات

- `EmployeeMovement`: `issued → released → commenced → ended` (ended للتكليف والتنسيب بس)، و`cancelled` قبل المباشرة.
- `EmployeePositionAssignment`: `issued → active → ended`، و`cancelled` قبل المباشرة.

## 4. القواعد

**أوامر النقل والتكليف والتنسيب** (`ges.movements.*`):
- **الأمر ما يغيّر الموظف.** التغيير بالمباشرة بس (`EmployeeMovement::EMPLOYEE_FIELD`): النقل يكتب `facility_id`، والتكليف والتنسيب يكتبون `facility_id_assignment` / `facility_id_placement`. الانتهاء يفرّغ الحقل (رجوع للملاك) **بس إذا بعده يشير لنفس الجهة**.
- جهة "من" تنحسب تلقائياً: النقل = الملاك، والتكليف والتنسيب = `work_facility_id`. الجهة الهدف ما تساوي جهة "من".
- **أمر مفتوح واحد** (issued/released) لكل موظف، من أي نوع. الإلغاء قبل المباشرة بس.
- التسلسل إلزامي: انفكاك بعد الأمر، ومباشرة بعد الانفكاك، وانتهاء بعد المباشرة. التواريخ ما ترجع لورا.
- مباشرة تكليف (أو تنسيب) جديد **تنهي السابق من نفس النوع** بتاريخ المباشرة. النقل ما ينهي التكليف القائم.
- `expected_end_date` تنبيه بس (عداد "تجاوز تاريخ الانتهاء" بالرئيسية)، ما ينهي شي تلقائياً.

**تكليف الإدارة/المعاون** (`ges.positions.*`):
- الموظف إله تكليف واحد صادر أو نافذ.
- **مدير نافذ واحد بكل جهة**: مباشرة المدير الجديد تنهي القديم (`end_reason = 'تكليف مدير جديد'`، ورقم أمر الجديد). ما يصير أمرين مدير صادرين لنفس الجهة. المعاونين بلا حد.

**ملاك جهة** (`ges.facility`): ملاكها العاملين بيها، والمكلفين إليها، والمنسبين إليها (بدون تكليف)، وملاكها العاملين برّه، والإدارة النافذة، والأوامر القادمة غير المكتملة.

**تصحيح الملاك جماعياً** (`ges.facility-correction`، صلاحيتين `ges-facility-correction` و`-store`، migration 000003):
- لتصحيح أخطاء الإدخال بس (انطلبت 2026-11-20: 155 موظف انحفظ ملاكهم الوزارة بالغلط). يكتب `facility_id` (و`user_id_update`) **مباشرة بدون أمر نقل** (`StaffingService::correctFacilities`).
- الصفحة: فلتر بالملاك الحالي + بحث، 200 بالصفحة. تأشير موظفين ← اختيار جهة ← "تطبيق" (يحط `changes[employee_id]=facility_id` مخفي بالسطر) ← تكرار ← "حفظ". تنبيه قبل مغادرة الصفحة بتغييرات غير محفوظة، والتغييرات ترجع من `old()` بعد خطأ.
- **مقفول** على أي موظف عنده أمر نقل/تكليف/تنسيب غير ملغى (`correctionLockedIds`): السطر بلا checkbox، والحفظ يرفض الدفعة كلها إذا بيها واحد مقفول. هذول يتغيرون بأمر نقل.
- ما يلمس التكليف ولا التنسيب ولا `salary_address_id`، بس الرواتب تاخذ الملاك بديلاً لعنوان الراتب الفارغ ([f.md](f.md)).

**الأخطاء:** الخدمة ترمي `DomainException` برسالة عربية، والـ controller (`attempt`) يرجعها `back()->with('error')`.

## 5. قواعد لأي كود جديد

1. **الروابط بـ `route()`** (الموقع تحت `/edu-app/public/{ar|en}/`). المقاطع الثابتة قبل `/{id}`، و`{id}` عليه `whereNumber`.
2. **الصلاحيات:** كل route عليه `permission:` (`every ges route requires a permission`). الرئيسية = `dashboard-ges` الموجودة أصلاً، والباقي `ges-*`. **صلاحية جديدة = تنضاف لـ `PERMISSIONS` بـ migration 000001 (للتنصيب الجديد) + migration جديدة تنشئها وتعطيها لأدوار `dashboard-ges` + سطر بـ `Permission_Seeder`.**
3. **بحث الموظفين** بـ `ges.employees.search` الخاص بالموديول، مو بحث الـ HR.
4. **Tests:** الموظف بـ `staffingEmployee()` (أعمدة FK = null)، والجهة بـ `staffingFacility()` (`main_section_id` = null). **لا ترسم صفحة كاملة بالـ layout بالاختبار**: يخرّب `node` بـ `EmployeeImportWithoutQueueTest` لما ينشغل مجلد `tests/Feature` كامل. افحص `getData()` من الـ controller. الصفحات تنفحص برسم يدوي على `edu` داخل transaction ترجع.
5. `EmployeeImportWithoutQueueTest` **متقلّب** بتشغيل `tests/Feature` كامل (فشل مرة ونجح بالإعادة بنفس الكود، وعلق مرة لحاله على `node`). قبل ما تلوم كود جديد، أعد التشغيل وجرّبه مع اختباراتك بس (`--filter`). الـ 22 الفاشلة بـ `tests/Feature/Auth` و`ExampleTest` قديمة.

## 6. التاريخ

- انبنى أول مرة داخل الـ HR (`hr.staffing.*`، صلاحيات `hr-staffing-*`)، وطلع لموديول مستقل بنفس اليوم. migration 000001 مسجّلة بنفس الاسم فما تنعاد، و000002 تحذف `hr-staffing-*` وتنشئ `ges-*`. الجداول والبيانات ما تغيّرت.
- ماكو طباعة أوامر بعد.

## 7. حالة البيانات على `edu` (لقطة 2026-11-20)
- 155 موظف (انضافوا 2026-11-19)، ماكو أي أمر نقل/تكليف/تنسيب ولا تكليف إدارة (أمر التجربة #5 القديم راح مع إعادة الإدخال).
- كان ملاكهم كلهم الوزارة (1) بالغلط. المستخدم جرّب صفحة التصحيح وحطهم كلهم على "قسم محو الامية" (7)، وراح يصححهم واحد واحد منها.
- `dashboard-ges` وصلاحيات `ges-*` عند الدورين `admin` و`accountant`.
