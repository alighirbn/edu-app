# CLAUDE.md

## موديول HR
- التوثيق الكامل: [docs/hr.md](docs/hr.md). اقرأه قبل أي شغل على الـ HR بدل ما تستكشف الكود من جديد.
- الكود موزّع: `routes/hr/hr.php`, `app/Http/Controllers/Hr/`, `app/Services/EmployeeCalculation/`, `app/Models/Hr/`, `app/Models/Basic/Employee/Employee.php`, `app/Jobs/`, `config/hr.php`, `database/migrations/hr/`, `resources/views/hr/`.

## موديول التعليم العام والملاك (ges)
- **مستقل عن الـ HR**: النقل والتكليف والتنسيب (انفكاك + مباشرة) وتكليف الإدارة/المعاون وملاك الجهات.
- التوثيق الكامل: [docs/ges.md](docs/ges.md). اقرأه قبل أي شغل عليه.
- الكود: `routes/ges/ges.php`, `app/Http/Controllers/Ges/`, `app/Services/Ges/`, `app/Models/Ges/`, `database/migrations/ges/`, `resources/views/ges/`, `tests/Feature/Ges/`.

## موديول المالية والرواتب (financial / payroll)
- حساب رواتب الموظفين الشهرية من قبل المحاسبين: الراتب الاسمي + المخصصات − الاستقطاعات، مجاميع الجهات، وتصدير CSV للمصارف.
- التوثيق الكامل: [docs/f.md](docs/f.md). اقرأه قبل أي شغل على الرواتب.
- الكود: `routes/financial/`, `app/Http/Controllers/Financial/`, `app/Services/Financial/`, `app/Models/Financial/`, `app/Http/Requests/Financial/`, `database/migrations/financial/`, `resources/views/financial/`. الحساب نفسه بالـ JS داخل `resources/views/financial/payroll/{create,edit}.blade.php`.

## الوضع المظلم (عام لكل الموديولات)
- يتفعّل بـ `html.dark-mode` + `data-bs-theme="dark"` (سكربت بالـ `<head>` في `layouts/app.blade.php`).
- ألوان Tailwind الفاتحة/النصوص الغامقة متغيرات CSS تتبدّل تلقائياً — معرّفة في `tailwind.config.js` (`vars`). لا تضف قواعد dark لكلاسات Tailwind.
- `resources/css/dark-mode.css` فقط للأساس، الشريط الجانبي/الهيدر، Select2، وكلاسات Bootstrap ثابتة اللون (`.bg-white`, `.bg-light`...).
- أي CSS مخصص بصفحة فيه خلفية فاتحة ثابتة (`#fff`, `#f8f9fa`...) يحتاج قاعدة `html.dark-mode` جنبه باستخدام `var(--bg-tertiary)` وأخواتها.
- بعد تعديل `tailwind.config.js` أو `dark-mode.css`: `npm run build`.

## قواعد
- **بعد أي تعديل على الـ HR، حدّث docs/hr.md.**
- **بعد أي تعديل على التعليم العام والملاك، حدّث docs/ges.md.**
- **بعد أي تعديل على المالية والرواتب، حدّث docs/f.md.**
