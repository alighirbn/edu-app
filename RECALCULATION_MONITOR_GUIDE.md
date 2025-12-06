# 📊 دليل نظام مراقبة إعادة الحساب

## نظرة عامة

نظام مراقبة Jobs إعادة حساب تواريخ استحقاق الموظفين (العلاوات والترفيعات) بشكل مباشر وشامل.

---

## 🎯 الميزات الرئيسية

### 1. **مراقبة Jobs المعلقة**
- عرض جميع Jobs المعلقة في الطابور
- معرفة عدد المحاولات لكل Job
- إلغاء Jobs المعلقة إذا لزم الأمر

### 2. **مراقبة Jobs المكتملة بنجاح**
- عرض آخر 20 موظف تم إعادة حساب تواريخهم
- عرض تاريخ العلاوة وتاريخ الترفيع المحسوب لكل موظف
- معرفة وقت التحديث لكل موظف

### 3. **مراقبة Jobs الفاشلة**
- عرض جميع Jobs الفاشلة مع رسالة الخطأ
- إعادة محاولة Jobs فاشلة محددة
- إعادة محاولة جميع Jobs الفاشلة دفعة واحدة
- حذف Jobs فاشلة

### 4. **إحصائيات شاملة**
- عدد Jobs المعلقة
- عدد Jobs قيد المعالجة
- عدد Jobs الفاشلة
- عدد الموظفين المحدثين اليوم
- إجمالي عدد الموظفين

---

## 📍 الوصول للنظام

### الرابط:
```
/hr/monitor/recalculation
```

### Route Name:
```php
route('hr.monitor.recalculation')
```

---

## 🔧 كيفية الاستخدام

### 1. **الصفحة الرئيسية للمراقبة**

#### البطاقات العلوية (Dashboard Cards):
- **Jobs المعلقة**: عدد Jobs في انتظار المعالجة
- **قيد المعالجة**: عدد Jobs التي يتم معالجتها حالياً
- **Jobs فاشلة**: عدد Jobs فشلت في التنفيذ
- **تم التحديث مؤخراً**: عدد الموظفين الذين تم تحديثهم

#### التبويبات (Tabs):
1. **Jobs المعلقة**
   - عرض آخر 10 Jobs معلقة
   - معلومات: ID, اسم Job, Queue, المحاولات, التاريخ
   - زر "إلغاء الكل" لإلغاء جميع Jobs المعلقة

2. **Jobs المكتملة**
   - عرض آخر 20 موظف تم تحديثهم
   - معلومات: كود الموظف, الاسم, تاريخ العلاوة, تاريخ الترفيع, وقت التحديث

3. **Jobs الفاشلة**
   - عرض Jobs الفاشلة
   - معلومات: ID, اسم Job, Queue, رسالة الخطأ, التاريخ
   - إجراءات: إعادة محاولة، حذف

---

## 🛠️ إدارة Jobs الفاشلة

### إعادة محاولة Job واحد:
```php
// من خلال الواجهة: اضغط على زر "إعادة محاولة" بجانب Job
POST: /hr/monitor/retry-failed/{id}
```

### إعادة محاولة جميع Jobs الفاشلة:
```php
// من خلال الواجهة: اضغط على زر "إعادة محاولة الكل"
POST: /hr/monitor/retry-all-failed
```

### حذف Job فاشل:
```php
// من خلال الواجهة: اضغط على زر "حذف"
DELETE: /hr/monitor/delete-failed/{id}
```

### حذف جميع Jobs الفاشلة:
```php
// من خلال الواجهة: اضغط على زر "حذف الكل"
DELETE: /hr/monitor/delete-all-failed
```

---

## 🎬 إعادة حساب يدوية

### الوصول:
```
/hr/monitor/manual-recalculation
```

### الخيارات المتاحة:

#### 1. إعادة حساب جميع الموظفين
- يرسل Jobs لجميع الموظفين في النظام
- كل Job يعالج 100 موظف
- يعمل في الخلفية

#### 2. إعادة حساب موظفي دائرة محددة
- اختر الدائرة من القائمة
- يرسل Jobs لموظفي الدائرة فقط

#### 3. إعادة حساب موظفين محددين
- ابحث عن الموظفين بالاسم أو الرقم
- اختر موظف أو أكثر
- يرسل Jobs للموظفين المحددين فقط

---

## 📊 API للإحصائيات المباشرة

### الحصول على إحصائيات حية:
```php
GET: /hr/monitor/live-stats

// Response:
{
    "success": true,
    "stats": {
        "pending": 50,
        "processing": 5,
        "failed": 2,
        "recent": 30,
        "completed_recently": 100,
        "completed_today": 500,
        "total_employees": 1000
    },
    "timestamp": "2024-01-15 10:30:00"
}
```

### التحديث التلقائي:
- الصفحة تتحدث تلقائياً كل **10 ثوانٍ**
- يمكن التحديث يدوياً بالضغط على زر "تحديث"

---

## ⚠️ ملاحظات مهمة

### 1. تشغيل Queue Worker
**يجب تشغيل Queue Worker لمعالجة Jobs:**

#### Windows:
```bash
php artisan queue:work --queue=recalculation,default
```

#### أو استخدام الملف الدفعي:
```bash
start-queue-worker.bat
```

### 2. مراقبة الأداء
- راقب عدد Jobs المعلقة
- إذا زاد العدد بشكل كبير، قد تحتاج إلى:
  - تشغيل عدة Workers
  - زيادة timeout
  - التحقق من أخطاء النظام

### 3. معالجة Jobs الفاشلة
- تحقق من رسالة الخطأ أولاً
- أصلح المشكلة إن أمكن
- أعد المحاولة

### 4. الأداء
- كل Job يعالج **100 موظف**
- الوقت المتوقع لكل Job: **1-2 دقيقة**
- إعادة حساب جميع الموظفين قد تستغرق **14-20 ساعة** (حسب العدد)

---

## 🔍 استكشاف الأخطاء

### المشكلة: Jobs معلقة ولا تُعالج
**الحل:**
- تأكد من تشغيل Queue Worker
- تحقق من ملف `.env` → `QUEUE_CONNECTION=database`
- راجع logs في `storage/logs/laravel.log`

### المشكلة: Jobs تفشل بشكل متكرر
**الحل:**
- راجع رسالة الخطأ في تفاصيل Job
- تحقق من الاتصال بقاعدة البيانات
- تأكد من صحة بيانات الموظفين

### المشكلة: الصفحة لا تتحدث
**الحل:**
- تحقق من أن jQuery محمّل في الصفحة
- افتح Console في المتصفح للبحث عن أخطاء JavaScript
- تأكد من Route `hr.monitor.live-stats`

---

## 📝 المسارات (Routes) المتاحة

| الاسم | الطريقة | المسار | الوصف |
|------|---------|--------|-------|
| `hr.monitor.recalculation` | GET | `/hr/monitor/recalculation` | الصفحة الرئيسية |
| `hr.monitor.live-stats` | GET | `/hr/monitor/live-stats` | إحصائيات API |
| `hr.monitor.retry-all-failed` | POST | `/hr/monitor/retry-all-failed` | إعادة محاولة الكل |
| `hr.monitor.retry-failed` | POST | `/hr/monitor/retry-failed/{id}` | إعادة محاولة Job |
| `hr.monitor.delete-all-failed` | DELETE | `/hr/monitor/delete-all-failed` | حذف كل الفاشلة |
| `hr.monitor.delete-failed` | DELETE | `/hr/monitor/delete-failed/{id}` | حذف Job فاشل |
| `hr.monitor.cancel-pending` | POST | `/hr/monitor/cancel-pending` | إلغاء Jobs معلقة |
| `hr.monitor.manual-recalculation` | GET | `/hr/monitor/manual-recalculation` | صفحة إعادة الحساب |
| `hr.monitor.execute-manual-recalculation` | POST | `/hr/monitor/manual-recalculation` | تنفيذ إعادة الحساب |

---

## 👨‍💻 للمطورين

### الـ Controller:
```php
App\Http\Controllers\HR\RecalculationMonitorController
```

### الـ Views:
- `resources/views/hr/monitor/recalculation.blade.php` - الصفحة الرئيسية
- `resources/views/hr/monitor/manual_recalculation.blade.php` - إعادة الحساب اليدوية
- `resources/views/hr/monitor/job_details.blade.php` - تفاصيل Job

### الـ Job المستخدم:
```php
App\Jobs\RecalculateEmployeesBatchJob
```

### الـ Service:
```php
App\Services\EmployeeCalculation\EmployeeRecalculationService
```

---

## ✅ خلاصة سريعة

1. **افتح صفحة المراقبة**: `/hr/monitor/recalculation`
2. **شغّل Queue Worker**: `php artisan queue:work`
3. **راقب Jobs** من التبويبات الثلاثة
4. **عالج Jobs الفاشلة** عند الحاجة
5. **استخدم إعادة الحساب اليدوية** عند الضرورة

---

**ملاحظة:** هذا النظام يعمل في الخلفية بشكل آمن دون التأثير على أداء التطبيق.
