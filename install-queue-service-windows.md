# تثبيت Queue Worker كخدمة Windows (للسيرفر الإنتاجي)

## الطريقة 1: استخدام Task Scheduler

### الخطوة 1: فتح Task Scheduler
1. اضغط `Win + R`
2. اكتب `taskschd.msc` واضغط Enter

### الخطوة 2: إنشاء مهمة جديدة
1. انقر على "Create Basic Task" من القائمة اليمنى
2. الاسم: `Laravel Queue Worker`
3. الوصف: `Runs Laravel queue worker for employee recalculation jobs`

### الخطوة 3: Trigger
- اختر "When the computer starts"
- انقر Next

### الخطوة 4: Action
- اختر "Start a program"
- Program/script: `C:\xampp\php\php.exe`
- Add arguments: `artisan queue:work --tries=3 --timeout=900`
- Start in: `C:\xampp\htdocs\edu-app`
- انقر Finish

### الخطوة 5: تعديل المهمة
1. انقر بزر الماوس الأيمن على المهمة → Properties
2. في تبويب General:
   - ✅ Run whether user is logged on or not
   - ✅ Run with highest privileges
3. في تبويب Settings:
   - ✅ If the task fails, restart every: 1 minute
   - ✅ Attempt to restart up to: 3 times

---

## الطريقة 2: استخدام NSSM (Non-Sucking Service Manager)

### الخطوة 1: تحميل NSSM
1. حمل NSSM من: https://nssm.cc/download
2. فك الضغط وضع `nssm.exe` في مجلد `C:\nssm`

### الخطوة 2: تثبيت الخدمة
افتح Command Prompt كمسؤول وشغل:

```bash
cd C:\nssm
nssm install LaravelQueueWorker
```

### الخطوة 3: التكوين في نافذة NSSM
- **Application Path:** `C:\xampp\php\php.exe`
- **Startup directory:** `C:\xampp\htdocs\edu-app`
- **Arguments:** `artisan queue:work --tries=3 --timeout=900`
- **Service name:** `LaravelQueueWorker`

### الخطوة 4: إعدادات إضافية
في تبويب Details:
- Display name: `Laravel Queue Worker`
- Description: `Processes Laravel queue jobs for employee recalculation`

في تبويب Exit actions:
- Restart application
- Delay restart by: 5000 milliseconds

### الخطوة 5: تشغيل الخدمة
```bash
nssm start LaravelQueueWorker
```

### أوامر إضافية:
```bash
# إيقاف الخدمة
nssm stop LaravelQueueWorker

# إعادة تشغيل الخدمة
nssm restart LaravelQueueWorker

# حالة الخدمة
nssm status LaravelQueueWorker

# حذف الخدمة
nssm remove LaravelQueueWorker confirm
```

---

## الطريقة 3: Supervisor (يتطلب WSL أو Linux Server)

إذا كنت تستخدم Linux Server، أنشئ ملف `/etc/supervisor/conf.d/laravel-worker.conf`:

```ini
[program:laravel-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/edu-app/artisan queue:work database --sleep=3 --tries=3 --timeout=900
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/edu-app/storage/logs/worker.log
stopwaitsecs=3600
```

ثم:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start laravel-worker:*
```

---

## التحقق من عمل الخدمة

### في Windows:
1. افتح Services (`services.msc`)
2. ابحث عن "Laravel Queue Worker"
3. تأكد أن الحالة "Running"

### اختبار:
1. أضف كتاب شكر جماعي
2. شغل: `php artisan queue:monitor database`
3. يجب أن ترى الوظائف تتم معالجتها

---

## ملاحظات مهمة

⚠️ **مهم:** عند تحديث الكود:
```bash
# أوقف الخدمة
nssm stop LaravelQueueWorker

# حدّث الكود
git pull

# أعد تشغيل الخدمة
nssm start LaravelQueueWorker
```

⚠️ **للمطورين:** في بيئة التطوير، استخدم فقط:
```bash
php artisan queue:work
```
ولا تحتاج لتثبيت خدمة.
