# Routes المطلوب إضافتها

## 📋 في `routes/web.php` أو `routes/hr.php`

أضف هذه الـ Routes لتفعيل الميزات الجديدة:

```php
use App\Http\Controllers\HR\AdministrativeOrderController;

// ✅ Route Group للأوامر الإدارية
Route::prefix('hr/administrative-orders')->name('hr.administrative-orders.')->group(function () {

    // 1. API لفحص حالة إعادة الحساب (AJAX)
    Route::get('/check-recalculation', [AdministrativeOrderController::class, 'checkRecalculationStatus'])
        ->name('check-recalculation');

    // 2. Dashboard لمراقبة عمليات إعادة الحساب
    Route::get('/recalculation-monitor', [AdministrativeOrderController::class, 'recalculationMonitor'])
        ->name('recalculation-monitor');

});
```

---

## 🔗 الـ Routes الكاملة المطلوبة

### 1. API Endpoint - فحص حالة إعادة الحساب

**Route:**
```php
GET /hr/administrative-orders/check-recalculation
```

**Controller Method:**
```php
AdministrativeOrderController@checkRecalculationStatus
```

**Response:**
```json
{
  "has_active_recalculation": true,
  "lock": {
    "id": 1,
    "description": "إعادة حساب بعد إضافة كتاب شكر جماعي (رقم: 123)",
    "progress_percentage": 45.5,
    "completed_jobs": 145,
    "total_jobs": 320,
    "total_employees": 32000,
    "started_at": "2025-12-07 10:30:00",
    "estimated_time_remaining": "15 دقيقة"
  }
}
```

**الاستخدام:**
- يُستخدم من JavaScript للتحقق الدوري
- يعرض تحذيرات في الصفحات
- تحديث Progress Bars

---

### 2. Dashboard - مراقبة عمليات إعادة الحساب

**Route:**
```php
GET /hr/administrative-orders/recalculation-monitor
```

**Controller Method:**
```php
AdministrativeOrderController@recalculationMonitor
```

**View:**
```php
resources/views/hr/administrative_orders/recalculation_monitor.blade.php
```

**Features:**
- عرض العملية النشطة مع Progress Bar
- إحصائيات (مكتملة، فاشلة، متوسط الوقت)
- آخر 10 عمليات
- Auto-refresh كل 5 ثواني

---

## 🎨 إضافة في Navigation/Menu

أضف رابط للـ Dashboard في قائمة HR:

```blade
{{-- في resources/views/layouts/partials/sidebar.blade.php --}}

<li class="nav-item">
    <a href="{{ route('hr.administrative-orders.recalculation-monitor') }}" class="nav-link">
        <i class="bi bi-speedometer2"></i>
        <span>مراقبة إعادة الحساب</span>
        @if(\App\Models\HR\RecalculationLock::hasActiveRecalculation())
            <span class="badge bg-warning">جاري</span>
        @endif
    </a>
</li>
```

---

## ⚙️ Console Commands

### 1. تنظيف Locks القديمة

```bash
# تنظيف Locks أقدم من 7 أيام (افتراضي)
php artisan recalculation:clean-old

# تنظيف Locks أقدم من 30 يوم
php artisan recalculation:clean-old --days=30

# حذف بدون تأكيد (للـ Cron Jobs)
php artisan recalculation:clean-old --force
```

**إضافة إلى Cron (Scheduled Task):**

في `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    // تنظيف Locks القديمة كل أسبوع
    $schedule->command('recalculation:clean-old --force')
        ->weekly()
        ->sundays()
        ->at('02:00');
}
```

---

## 🧪 اختبار Routes

### اختبار API:

```bash
curl http://localhost/hr/administrative-orders/check-recalculation
```

أو في المتصفح:
```
http://localhost/edu-app/public/hr/administrative-orders/check-recalculation
```

### اختبار Dashboard:

في المتصفح:
```
http://localhost/edu-app/public/hr/administrative-orders/recalculation-monitor
```

---

## 📝 Checklist

- [ ] إضافة Routes في `routes/web.php` أو `routes/hr.php`
- [ ] اختبار API Endpoint
- [ ] اختبار Dashboard
- [ ] إضافة رابط في Navigation/Menu
- [ ] إضافة Scheduled Task للتنظيف
- [ ] اختبار Console Command

---

## 🔒 Middleware & Permissions (اختياري)

إذا كنت تستخدم نظام صلاحيات:

```php
Route::prefix('hr/administrative-orders')->middleware(['auth', 'can:manage-hr'])->group(function () {
    // Routes هنا...
});
```

---

**تاريخ الإنشاء:** 2025-12-07
