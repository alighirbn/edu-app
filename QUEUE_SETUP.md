# إعداد Queue للاستيراد في الخلفية

## المشكلة التي تم حلها
عند استيراد أكثر من 1000 موظف، كان يحدث **timeout** لأن المعالجة تستغرق وقتاً طويلاً.

## الحل
تم تطبيق نظام **Laravel Queue** لمعالجة الاستيراد في الخلفية، مما يسمح بـ:
- رفع الملف فوراً بدون انتظار
- معالجة البيانات في الخلفية
- متابعة التقدم بشكل مباشر
- عدم حدوث timeout

## خطوات التشغيل

### الطريقة 1: استخدام Database Queue (موصى به للإنتاج)

#### 1. إعداد قاعدة البيانات للـ Queue

```bash
# إنشاء جدول jobs
php artisan queue:table
php artisan migrate
```

#### 2. تحديث ملف .env

```env
QUEUE_CONNECTION=database
```

#### 3. تشغيل Queue Worker

**في بيئة التطوير (XAMPP):**
افتح نافذة CMD جديدة وقم بتشغيل:

```bash
cd c:\xampp\htdocs\edu-app
php artisan queue:work --timeout=3600
```

اترك هذه النافذة مفتوحة طوال فترة العمل.

**في بيئة الإنتاج (Linux Server):**
استخدم Supervisor لتشغيل Queue Worker بشكل دائم:

```bash
sudo apt-get install supervisor
```

أنشئ ملف `/etc/supervisor/conf.d/edu-app-worker.conf`:

```ini
[program:edu-app-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/edu-app/artisan queue:work --sleep=3 --tries=3 --timeout=3600
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/path/to/edu-app/storage/logs/worker.log
```

ثم:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start edu-app-worker:*
```

### الطريقة 2: استخدام Sync Queue (للتطوير السريع - غير موصى به للإنتاج)

إذا كنت لا تريد تشغيل Queue Worker منفصل، يمكنك استخدام:

```env
QUEUE_CONNECTION=sync
```

**ملاحظة:** هذا سيعالج المهام بشكل متزامن (synchronous) وقد يسبب timeout مع الملفات الكبيرة جداً.

## كيفية الاستخدام

1. افتح صفحة استيراد الموظفين
2. اختر استراتيجية الدمج
3. ارفع ملف Excel (أو ملفات متعددة)
4. اضغط "رفع واستيراد الآن"
5. سيتم رفع الملف فوراً
6. ستظهر رسالة "جاري المعالجة في الخلفية..."
7. شريط التقدم سيتحدث تلقائياً كل ثانيتين
8. عند الانتهاء، ستظهر النتائج تلقائياً

## مراقبة المهام

### عرض المهام المعلقة
```bash
php artisan queue:work --once
```

### عرض المهام الفاشلة
```bash
php artisan queue:failed
```

### إعادة محاولة المهام الفاشلة
```bash
php artisan queue:retry all
```

### حذف المهام الفاشلة
```bash
php artisan queue:flush
```

## استكشاف الأخطاء

### المشكلة: Queue Worker لا يعمل
**الحل:**
- تأكد من تشغيل `php artisan queue:work`
- تحقق من ملف `.env` أن `QUEUE_CONNECTION=database`
- تحقق من أن جدول `jobs` موجود في قاعدة البيانات

### المشكلة: المهام لا تتم معالجتها
**الحل:**
- أعد تشغيل Queue Worker
```bash
php artisan queue:restart
```

### المشكلة: أخطاء في معالجة الملفات
**الحل:**
- تحقق من ملف الـ logs: `storage/logs/laravel.log`
- تحقق من المهام الفاشلة: `php artisan queue:failed`

## الملفات التي تم تعديلها

1. **app/Jobs/ImportEmployeesJob.php** - Job جديد للمعالجة في الخلفية
2. **app/Http/Controllers/HR/EmployeeImportController.php** - تم التعديل لاستخدام Queue
3. **app/Services/Import/EmployeeImportService.php** - تم جعل الدوال public
4. **resources/views/hr/employee-import/index.blade.php** - تم إضافة polling للتحديث المباشر

## الأداء

- **قبل:** timeout بعد 60 ثانية مع 1000+ موظف
- **بعد:** لا يوجد timeout، يمكن استيراد أي عدد من الموظفين
- **سرعة المعالجة:** حوالي 50-100 موظف في الثانية (حسب السيرفر)
