# موديول المالية والرواتب (Financial / Payroll)

> مرجع لـ Claude بالجلسات القادمة: المسميات، والترابط، ونقاط الدخول، وقواعد الحساب. مو توثيق لكل دالة.
> قصة كل إصلاح مكانها `git log`. هنا تنكتب **القاعدة الناتجة** بس.
> آخر تحديث: 2026-11-18.

## 1. الغرض والمواقع

الموديول يخلّي **المحاسب** يحسب ويحفظ **راتب كل موظف لكل شهر مالي**: الراتب الاسمي + المخصصات − الاستقطاعات − كتب التنفيذ. وبعدين مجاميع لكل جهة وتصدير CSV للمصارف.

**مواقع الكود**:
`routes/financial/{financial_accountant,financial_default,payroll,payroll_date}.php` (تنضمّ من `routes/web.php`، **بدون prefix بالأسماء**: `payroll.*`, `payroll_date.*`, `financial_accountant.*`, `financial_default.*`، واللوحة `financial.index`) · `app/Http/Controllers/Financial/` · `app/Services/Financial/{Payroll_Services,PayrollCalculator}.php` · `app/Models/Financial/` · `app/Http/Requests/Financial/` · `database/migrations/financial/` · `resources/views/financial/` · `resources/views/components/financial-dashboard-button.blade.php` · `tests/Feature/Financial/PayrollTest.php`.
- القائمة الجانبية: `resources/views/financial/nav/navigation.blade.php` (تنضمّ من `layouts/sidebar.blade.php`).
- الصلاحيات: `permission:` middleware (spatie) على كل route (فيه test يتأكد). `payroll-{list,employees_list,show,create,update,delete}`, `payroll_date-*`, `financial_accountant-*`, `financial_default-list`, `dashboard-financial`. البيانات المالية للموظف بـ `employee-update`. المحاسبين مستخدمين بدور `accountant`.
- الـ services بالـ container injection (`Payroll_Services` يستلم `PayrollCalculator` بالـ constructor).
- الاختبارات: `php vendor/bin/pest tests/Feature/Financial`.

### العلاقة مع الـ HR
- **`Salary_Scale`** (grade × stage → `salary`) مشترك: الـ HR يعدّله (`hr.salary-scale.index`)، والرواتب تاخذ منه الاسمي **بدون cache**.
- **`employees.nominal_salary` / `total_salary`** يكتب عليهم الطرفين: الـ HR عند الأوامر/الاحتساب/التسريع/التصويب، والرواتب عند كل حفظ راتب.
- **الرواتب ما تغيّر** الدرجة ولا المرحلة ولا العنوان الوظيفي ولا الشهادة (`FinancialEmployeeRequest` ما يقبلهن). تعديلهن من الـ HR بس.
- علاقات الرواتب على `Employee`: `get_last_payroll` = **آخر راتب حسب السنة/الشهر** (`ofMany`)، `get_payroll_last_values` (`latestOfMany`)، `get_payroll_facility` (`salary_address_id`)، و`payroll_facility` (accessor: `get_payroll_facility` وإلا `get_facility`؛ حمّل الاثنين). الـ API (`Api\GuestController`) يرجّع `get_last_payroll` أيضاً.

## 2. قاموس المصطلحات

| المصطلح | بالكود | ملاحظة |
|---|---|---|
| المحاسب | `Financial_Accountant` · `forUser($userId)` | **فعّال بس** (`status = active`). مستخدم واحد = محاسب واحد |
| جهات المحاسب | `facilitys.facility_accountent_id` | جهة وحدة = محاسب واحد. شاشة المحاسب تعرض الحرّة + جهاته |
| موظفين المحاسب | `$accountant->employeesQuery()` | جهة الراتب ∈ جهاته. **كل** وصول لموظف أو راتب يمر من هنا |
| عنوان الراتب | `employees.salary_address_id` → `get_payroll_facility` | الجهة اللي يستلم منها إذا تختلف عن الملاك. **فارغ عند كل الموظفين حالياً** |
| جهة الراتب | `$employee->payroll_facility_id` / `payroll_facility` · بالـ SQL `Employee::PAYROLL_FACILITY_SQL` | **عنوان الراتب، وإلا جهة الملاك (`facility_id`)**. هذي اللي تحدد المحاسب والنقل و`payroll.facility_id`. تتبع النقل (ges) ما دام عنوان الراتب فارغ |
| القاطع | `facilitys.main_section_id` → `main_sections` | يحدد مخصصات النقل |
| الشهر المالي | `Payroll_Date` · `financial_month_id` | `status`: `active` (مفتوح) / `closed` (مغلق). `unique(year, month)` |
| الشهر الحالي | `Payroll_Date::current()` | **أكبر سنة/شهر** (مو آخر مضاف). بدون cache |
| الراتب الشهري | `Payroll` (`payroll`) | `unique(employee_id, financial_month_id)` |
| الصافي | `total_salary_amount` | الاسم قديم ("مجموع")، القيمة صافي |
| الراتب الكلي | `$payroll->gross_amount` | الاسمي + المخصصات (accessor، مو عمود) |
| مجموع الاستقطاعات | `$payroll->deductions_total` | الاستقطاعات + كتب التنفيذ (accessor) |
| حقل محسوب | `Payroll::DYNAMIC_ALLOWANCES` / `DYNAMIC_DEDUCTIONS` | قيمته من جدول بحث مرتبط بالموظف |
| حقل يدوي | `MANUAL_ALLOWANCES` / `MANUAL_DEDUCTIONS` | يكتبه المحاسب |
| تجاوز يدوي | `override[]` بالفورم · `payroll.overridden_fields` (JSON) | المحاسب يستبدل قيمة محسوبة؛ تنحفظ عشان الملء التلقائي يحافظ عليها |
| كتب التنفيذ | `implementation_mail_{1..21}_id` (رقم الكتاب) + `_amount` | `Payroll::MAIL_COUNT` |
| آخر القيم | `Payroll_Last_Values` | IDs بيانات الموظف + كتب التنفيذ عند آخر حفظ، سجل لكل موظف |
| غير محدد | `Payroll::UNSPECIFIED_ID = 1` | الـ ID اللي ينكتب بآخر القيم لما الحقل المرتبط متجاوز |
| نوع المبلغ | `amount_type_id` | **1 مبلغ ثابت، 2 نسبة من الاسمي** (`Payroll::AMOUNT_TYPE_PERCENT`) |
| ملء تلقائي | `autoFill` / route `payroll.auto_fill` | راتب الشهر الحالي من آخر راتب (§4.5) |
| إضافة الكل | `addAll` / `payroll.add_all` | ملء تلقائي لكل موظفي المحاسب |

## 3. الترابط

```
Payroll_Date (مفتوح)        Financial_Accountant (فعّال) ─< facilitys.facility_accountent_id
       │                                  │
       └────► employees_list ◄── employeesQuery() (salary_address_id ∈ جهاته)
                    │
     ┌──────────────┼────────────────────────┐
  create/store   auto_fill / add_all        edit/update (الشهر الحالي بس)
     └──────────────┴──────► Payroll_Services::store/update
                                 │  PayrollCalculator::calculate  ← الحساب كله هنا
                                 │  Payroll create/update
                                 │  Payroll_Last_Values::updateOrCreate
                                 ▼  employees.nominal_salary / total_salary
       facility_sum (+ ?print=1)  ·  export_csv (ملف لكل مصرف، ≤3000/ملف، ZIP)
```

### Models
```
Financial_Accountant ─ hasMany Facility (get_facility) · Department, User ×3 · employeesQuery() · forUser()
Payroll ─ Employee, Facility, Payroll_Date, Financial_Accountant, User ×2 · ثوابت الحقول · gross_amount, deductions_total
Payroll_Date ─ hasMany Payroll (payrolls) · current() · isActive() · label
Payroll_Last_Values ─ Employee
Salary_Scale ─ Job_Grade, Career_Stage
```

### Feature Map

| الميزة | Route | ملاحظات |
|---|---|---|
| لوحة الحسابات | `financial.index` → `FinancialController@index` | الشهر الحالي + إحصائيات المحاسب + كروت الوحدات |
| موظفين المحاسب | `payroll.employees_list` | paginate بالسيرفر، فلاتر: بحث/جهة/حالة (محسوب/لم يُحسب)/ترتيب. عمود المتغيرات (§4.6) |
| حساب راتب | `payroll.create` / `payroll.store` (`{url}` = الموظف) | view `payroll/form` |
| تعديل راتب | `payroll.edit` / `payroll.update` | الشهر الحالي ومفتوح |
| حذف راتب | `payroll.destroy` | الشهر الحالي ومفتوح |
| ملء تلقائي | `POST payroll.auto_fill` (`{url}` = آخر راتب) | |
| إضافة الكل | `POST payroll.add_all` | sync. يرجّع عدد المضاف/المتروك/الفاشل |
| عرض راتب | `payroll.show` | |
| الرواتب المحفوظة | `payroll.index` | `?month_id=` |
| مجاميع الجهات | `payroll.facility_sum` → `facilityReport` | `?month_id=`، `?view=summary|allowances|deductions`، `?print=1` = طباعة تفصيلية (`sum_print`). كل جهة فيها موظفين للمحاسب (حتى بدون رواتب): محسوب/الكل + رابط للمتبقين، اسمي، مخصصات، كلي، استقطاعات، كتب تنفيذ، صافي، متوسط. بطاقات: التقدّم، المتبقي، والفرق بالصافي عن الشهر السابق. التفصيل يخفي الأعمدة الصفرية |
| مفصّل بالموظفين | `payroll.facility_detail` | `?month_id=&facility_id=&search=&view=`. سطر لكل راتب (paginate 50) + مجموع كل النتائج (`aggregate`، مو الصفحة بس)، عدد اللي لم يُحسب، والحقول اليدوية مظلّلة. `?print=1` = كشف مطبوع مجمّع حسب الجهة بمجموع لكل جهة ومجموع كلي وتواقيع. يفتح من اسم الجهة أو زر "مفصّل بالموظفين" بمجاميع الجهات |
| تصدير CSV | `payroll.export_csv` | `?month_id=` |
| البيانات المالية للموظف | `payroll.employee_edit` / `employee_update` | بعدها يحوّل للراتب |
| الأشهر المالية | `payroll_date.*` | `show` يحوّل لـ `edit` |
| المحاسبين | `financial_accountant.*` | CRUD + checkboxes للجهات |
| قيم المخصصات | `financial_default.index` | عرض؛ التعديل عبر `tables.view` |

### واجهات (نمط الموارد البشرية)
- كل صفحة: `x-slot header` بعنوان، `py-12 max-w-7xl`، `@include('financial.partials.flash')` (success / error / `$errors`)، شريط أزرار يبدأ بـ `<x-financial-dashboard-button />` أو زر رجوع، كروت `bg-white shadow-sm sm:rounded-lg p-6`، جداول `divide-y` بترويسة `bg-gray-50`، شارات حالة `rounded-full`.
- ماكو DataTables ولا AJAX بالموديول؛ كله Blade + `paginate()`.
- Tailwind مبني بـ Vite: صنف جديد ما يشتغل إلا بعد `npm run build`.

## 4. قواعد الحساب (`PayrollCalculator`)

> **السيرفر هو المرجع الوحيد.** الفورم يرسل القيم اليدوية والمتجاوزة وكتب التنفيذ والأيام بس. الموظف والشهر والمحاسب والجهة والاسمي والمحسوب والصافي كلها يحددها السيرفر. الـ JS بالفورم معاينة.

### 4.1 المعادلة
```
total_salary_amount = nominal + Σ allowances − Σ deductions − Σ implementation_mail_*_amount
```
- الاسمي = `Salary_Scale[job_grade_id][career_stage_id]`. ماكو سجل → `DomainException` (الفورم يرجع برسالة).
- كل مبلغ `integer` (دينار): المحسوب `round()`، والمدخل `round()`.
- `payroll_days` (30) و`payroll_missing_days` (0) للتوثيق؛ **ماكو تناسب أيام**.

### 4.2 الحقول المحسوبة
القيمة = `amount_type == 2 ? round(amount × الاسمي) : amount`. التعريف بـ `Payroll::DYNAMIC_*` (`id` عمود الموظف، `relation` مسار العلاقة، `amount`/`type` أعمدة القيمة).

| الحقل | المصدر | القيم (DB `edu`، 2026-11-18) |
|---|---|---|
| `Fixed_allowances_amount` | `contract_type.amount` | ملاك 150,000 |
| `transportation_allowances_amount` | `جهة الراتب → main_sections.amount` | النجف مركز/الكوفة 20,000 · ريف الكوفة/المناذرة 30,000 |
| `Certificate_allowance_amount` | `academic_achievements` | بدون/محو الامية/ابتدائية/متوسطة 15% · اعدادية 25% · دبلوم 35% · بكلوريوس 45% · دبلوم عالي 55% · ماجستير 75% · دكتوراه 100% |
| `Position_allowance_amount` | `assignment_type` | مدير عام 1,500,000 ثابت · معاون مدير عام 30% · مدير قسم 20% · معاون قسم/مسؤول شعبة 15% · مدير مدرسة 25% · معاون مدرسة 15% |
| `danager_allowance_amount` | `danager_provision` | قانونية/محاسبية/برمجية 30% · هندسية ميدانية 55% · ادارية 35% |
| `electric_shock_allowance_amount` | `electric_shock` | 50,000 |
| `University_service_allowance_amount` | `university_service` | 100% |
| `Scientific_title_allowance_amount` | `scientific_title_stage` | 15/20/25/30% |
| `Marital_Status_allowance_amount` | `marital_status` | متزوج 50,000 |
| `number_of_children_allowance_amount` | `children_count` | 10,000 لكل طفل، حد 40,000 |
| `Night_watchman_` / `Security_guard_` / `driver_` / `agricultural_risk_allowance_amount` | جداولها | 43,750 |
| `retirement_amount` | `contract_type.amount_retirement` (`amount_type_id_retirement`) | ملاك 10% |
| `Social_Welfare_Fund_amount` | `contract_type.amount_Social_Welfare_Fund` | ملاك 0.2% |
| `support_fund_amount` | `contract_type.amount_support_fund` | ملاك 1,000 |

اليدوية: مخصصات `currency_difference_`, `Debit_increases_1/2_` (+ `_note`), `Previous_salary_`, `Tuition_expenses_allowance_amount`, `Trustees_amount`؛ استقطاعات `retirement_contributions_`, `tax_deduction_`, `Medical_Insurance_`, `life_insurance_`, `stamp_fee_`, `central_Statistical_Organization_amount`. **الضريبة يدوية**.

### 4.3 التجاوز اليدوي
- بالفورم كل حقل محسوب رمادي وجنبه "تعديل يدوي" (`override[]`). مأشّر → السيرفر ياخذ القيمة المدخلة وينحفظ اسم الحقل بـ `overridden_fields`. مو مأشّر → السيرفر يحسب ويتجاهل المدخل.
- بآخر القيم: ID المرتبط بالحقل المتجاوز ينكتب `1` (غير محدد)، فيبين الشهر الجاي كـ"متغير". (حقول `contract_type` الأربعة تشترك بنفس الـ ID.)
- رواتب قديمة `overridden_fields = null`: الفورم يعتبر أي حقل يختلف عن المحسوب متجاوز.

### 4.4 الحفظ (`Payroll_Services::store/update`)
1. الشهر الحالي لازم موجود ومفتوح، والتعديل/الحذف على راتب الشهر الحالي بس.
2. `store` يرفض إذا موجود راتب لنفس الموظف بنفس الشهر (وفوقها unique index).
3. transaction: `Payroll` ← `Payroll_Last_Values::updateOrCreate` (IDs + كتب التنفيذ) ← `employees.nominal_salary/total_salary`.
4. `financial_accountent_id` و`facility_id` من المحاسب الحالي وجهة راتب الموظف الحالية (حتى بالتعديل).

### 4.5 الملء التلقائي (`autoFill`)
- من آخر راتب: ينسخ **اليدوية + كتب التنفيذ + الملاحظات + الأيام + المتجاوزة (بقيمها)**.
- **يعيد حساب** الاسمي وباقي المحسوبة حسب وضع الموظف الحالي (درجة، مرحلة، جهة…)، ويمر بنفس `store` (نفس الفحوص، آخر القيم، وتحديث الموظف). `user_id_create` = المستخدم الحالي.
- `addAll`: يتخطى اللي عندهم راتب هالشهر، ويترك اللي ما عندهم أي راتب سابق (لازم حساب يدوي أول مرة)، والأخطاء لكل موظف تتجمع وما توقف الباقي.

### 4.6 عمود المتغيرات (`PayrollCalculator::changeNotes`)
يقارن IDs آخر القيم بقيم الموظف الحالية (والقاطع بجهة الراتب الحالية)، ويضيف ملاحظة إذا آخر راتب بيه مخصصات يدوية أو كتب تنفيذ. الغرض تنبيه المحاسب قبل الملء التلقائي.

### 4.7 التصدير والمجاميع
- CSV: `الراتب الاسمي، الراتب الكلي (gross)، المواصلات، الاستقطاعات (deductions_total)، صافي الراتب (total_salary_amount)`. ما يُطرح شي من الصافي.
- `facilitySums`: `SUM` لكل حقل مالي + `COUNT` لكل جهة (`payroll.facility_id`). `facilityReport` يضيف عليها عدد موظفين كل جهة (حسب جهة الراتب) فتطلع الجهات اللي ما انحسب بيها شي. الطباعة كل الأعمدة + سطر مجموع.

## 5. قواعد لأي كود جديد
- حقل مالي جديد: migration (`payroll`، و`payroll_last_values` لو ID) ← `$fillable` ← الثابت المناسب بـ `Payroll` (محسوب أو يدوي). الفورم والعرض والمجاميع والطباعة و`PayrollRequest` يقرون من الثوابت تلقائياً. ترجمة `word.<field>`.
- لا تحسب بالـ JS شي يحتاجه السيرفر؛ عدّل `PayrollCalculator` بس.
- كل وصول لموظف/راتب يمر من `employeesQuery()` أو `payrollFor()`، وإلا 404/403.
- الشهر الحالي دائماً `Payroll_Date::current()`. لا ترجّع cache للشهر أو السلّم أو المحاسب (كان يسبب قيم قديمة).
- الحذف: الشهر اللي عليه رواتب ما ينحذف (يُغلق)، والمحاسب اللي عليه رواتب ما ينحذف (يُعطّل). حذف المحاسب يحرر جهاته.
- route يغيّر بيانات = POST/PATCH/DELETE، مو GET.

## 6. مخاطر قائمة ⚠️
- قائمة الموظفين تفلتر بـ `COALESCE(salary_address_id, facility_id)` فما تستفيد من الـ index؛ مقبول لعشرات الآلاف.
- `amount` بجداول البحث، وتعديلها من `tables.view` (محرّر عام بلا تحقق). قيمة غلط تأثر على كل الرواتب الجديدة.
- `payroll_last_values` عليه FKs لجداول البحث؛ تجاوز يكتب `1`، فلازم يبقى سجل `id = 1` ("غير محدد") بكل جدول.
- "إضافة الكل" sync؛ لعدد كبير جداً ممكن يطوّل الطلب (كان فيه Job غير مربوط وانحذف).
- `employee_update` يسمح بتغيير `job_number` (unique، 9 أرقام).
- ملف `Payroll_dateController.php` اسمه يختلف بحالة الحرف عن الصنف `Payroll_DateController` (يشتغل على Windows).

## 7. حالة البيانات على `edu` (لقطة 2026-11-18، تتقادم)
- 155 موظف، كلهم `salary_address_id = null` و`facility_id` معبّى ← جهة الراتب = جهة الملاك.
- محاسب واحد (`id 1`، user 2) فعّال ومربوط بـ 974 جهة، ويشوف الـ 155.
- `salary_scales`: 228 سجل. مثال: 10/1 = 170,000 · 1/1 = 910,000.
- migration `2026_11_18_100000_harden_payroll_tables` منفّذ (`overridden_fields` + الـ unique indexes).
