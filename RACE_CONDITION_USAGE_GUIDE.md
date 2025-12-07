# دليل استخدام نظام حماية Race Conditions

## 🎯 كيفية استخدام Blade Component

### في صفحات إنشاء الأوامر الإدارية

أضف هذا السطر في بداية صفحة إنشاء الأمر:

```blade
{{-- في resources/views/hr/administrative_orders/create_allowance.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="container">
    {{-- ✅ إضافة Component التحذير --}}
    <x-recalculation-warning />

    <h1>إنشاء قائمة علاوات</h1>

    {{-- بقية الصفحة... --}}
</div>
@endsection
```

**الصفحات المطلوب التحديث:**
1. `resources/views/hr/administrative_orders/create_allowance.blade.php`
2. `resources/views/hr/administrative_orders/create_promotion.blade.php`

---

## 🔧 إضافة Route للـ API

في ملف `routes/web.php` أو `routes/hr.php`:

```php
use App\Http\Controllers\HR\AdministrativeOrderController;

// ✅ إضافة Route لفحص حالة إعادة الحساب
Route::get('/hr/administrative-orders/check-recalculation',
    [AdministrativeOrderController::class, 'checkRecalculationStatus']
)->name('hr.administrative-orders.check-recalculation');
```

---

## 📱 استخدام API من JavaScript

### مثال 1: فحص الحالة قبل إنشاء الأمر

```javascript
// في صفحة إنشاء الأمر الإداري
async function createOrder() {
    // ✅ فحص الحالة أولاً
    const response = await fetch('/hr/administrative-orders/check-recalculation');
    const data = await response.json();

    if (data.has_active_recalculation) {
        alert(`يوجد عملية قيد التنفيذ: ${data.lock.description}\nالتقدم: ${data.lock.progress_percentage}%`);
        return false;
    }

    // متابعة إنشاء الأمر
    document.getElementById('create-order-form').submit();
}
```

### مثال 2: عرض Progress Bar ديناميكي

```javascript
// تحديث Progress كل 5 ثواني
setInterval(async () => {
    const response = await fetch('/hr/administrative-orders/check-recalculation');
    const data = await response.json();

    if (data.has_active_recalculation) {
        // تحديث Progress Bar
        document.getElementById('progress-bar').style.width = data.lock.progress_percentage + '%';
        document.getElementById('progress-text').textContent = data.lock.progress_percentage + '%';
        document.getElementById('estimated-time').textContent = data.lock.estimated_time_remaining;
    } else {
        // إخفاء التحذير - العملية انتهت
        document.getElementById('recalculation-warning').style.display = 'none';
    }
}, 5000);
```

---

## 🧪 اختبار النظام

### 1. اختبار إضافة كتاب شكر جماعي

```php
// في Tinker: php artisan tinker

use App\Models\HR\AppreciationLetter;
use App\Services\EmployeeCalculation\EmployeeRecalculationService;

// إنشاء كتاب شكر جماعي
$letter = AppreciationLetter::create([
    'title' => 'كتاب شكر جماعي للاختبار',
    'letter_number' => 'TEST-001',
    'letter_date' => now(),
    'year' => 2025,
    'type' => 'collective',
    'letter_category' => 'regular',
]);

// إضافة معيار (جميع الموظفين)
$letter->criteria()->create([
    'criterion_type' => 'all',
]);

// بدء إعادة الحساب
$service = new EmployeeRecalculationService();
$result = $service->recalculateAfterCollectiveLetter($letter->id, async: true);

// ✅ التحقق من Lock
dump($result);
```

### 2. التحقق من وجود Lock

```php
use App\Models\HR\RecalculationLock;

// هل هناك عملية جارية؟
if (RecalculationLock::hasActiveRecalculation()) {
    $lock = RecalculationLock::getActiveRecalculation();

    echo "عملية قيد التنفيذ:\n";
    echo "الوصف: " . $lock->description . "\n";
    echo "التقدم: " . $lock->progress_percentage . "%\n";
    echo "Jobs المنتهية: {$lock->completed_jobs}/{$lock->total_jobs}\n";
    echo "الوقت المتبقي: " . $lock->estimated_time_remaining . "\n";
} else {
    echo "لا يوجد عملية قيد التنفيذ\n";
}
```

### 3. محاكاة إنشاء أمر إداري أثناء إعادة الحساب

```php
use App\Services\EmployeeCalculation\AdministrativeOrderService;

$service = new AdministrativeOrderService();

// محاولة إنشاء أمر علاوة
$result = $service->createAllowanceOrder();

// ❌ إذا كان هناك Lock، سيتم الرفض
dump($result);
// [
//     'success' => false,
//     'message' => 'يوجد عملية إعادة حساب قيد التنفيذ حالياً',
//     'active_lock' => [...]
// ]
```

---

## 🔍 مراقبة الـ Locks

### في قاعدة البيانات

```sql
-- عرض جميع Locks النشطة
SELECT * FROM recalculation_locks WHERE status = 'processing';

-- عرض Locks المكتملة خلال آخر 24 ساعة
SELECT * FROM recalculation_locks
WHERE status = 'completed'
AND completed_at > DATE_SUB(NOW(), INTERVAL 24 HOUR);

-- حساب متوسط وقت التنفيذ
SELECT AVG(TIMESTAMPDIFF(SECOND, started_at, completed_at)) as avg_seconds
FROM recalculation_locks
WHERE status = 'completed';
```

### تنظيف Locks القديمة

```php
// في Console Command أو Scheduled Task
use App\Models\HR\RecalculationLock;

// حذف Locks أقدم من 7 أيام
$deleted = RecalculationLock::cleanOldLocks();
echo "تم حذف {$deleted} سجل قديم\n";
```

---

## 📊 إحصائيات الأداء

### عرض إحصائيات في Dashboard

```blade
{{-- في resources/views/hr/dashboard.blade.php --}}

@php
    use App\Models\HR\RecalculationLock;
    $activeLock = RecalculationLock::getActiveRecalculation();
    $recentLocks = RecalculationLock::where('status', 'completed')
        ->orderBy('completed_at', 'desc')
        ->limit(5)
        ->get();
@endphp

@if($activeLock)
    <div class="card border-warning mb-3">
        <div class="card-header bg-warning text-dark">
            <i class="bi bi-hourglass-split"></i> عملية إعادة حساب جارية
        </div>
        <div class="card-body">
            <p>{{ $activeLock->description }}</p>
            <div class="progress mb-2" style="height: 25px;">
                <div class="progress-bar progress-bar-striped progress-bar-animated"
                     style="width: {{ $activeLock->progress_percentage }}%">
                    {{ $activeLock->progress_percentage }}%
                </div>
            </div>
            <small>
                <i class="bi bi-clock"></i> الوقت المتبقي: {{ $activeLock->estimated_time_remaining }}
            </small>
        </div>
    </div>
@endif

@if($recentLocks->count() > 0)
    <div class="card mb-3">
        <div class="card-header">
            <i class="bi bi-check-circle"></i> آخر عمليات إعادة الحساب
        </div>
        <ul class="list-group list-group-flush">
            @foreach($recentLocks as $lock)
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <strong>{{ $lock->description }}</strong>
                        <br>
                        <small class="text-muted">
                            {{ $lock->total_employees }} موظف |
                            انتهى في {{ $lock->completed_at->diffForHumans() }}
                        </small>
                    </div>
                    <span class="badge bg-success rounded-pill">
                        <i class="bi bi-check"></i> مكتمل
                    </span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
```

---

## ⚠️ معالجة المشاكل المحتملة

### Lock عالق في `processing`

**السبب:** Queue worker توقف أو crash

**الحل 1 - يدوياً:**
```sql
UPDATE recalculation_locks
SET status = 'failed', completed_at = NOW()
WHERE status = 'processing'
AND started_at < DATE_SUB(NOW(), INTERVAL 2 HOUR);
```

**الحل 2 - Command:**
```php
// إنشاء Console Command
php artisan make:command FixStuckLocks

// في handle():
public function handle()
{
    $stuckLocks = RecalculationLock::where('status', 'processing')
        ->where('started_at', '<', now()->subHours(2))
        ->get();

    foreach ($stuckLocks as $lock) {
        $lock->markAsFailed();
        $this->warn("Lock {$lock->id} تم وضع علامة فشل");
    }

    $this->info("تم معالجة {$stuckLocks->count()} عملية عالقة");
}
```

**الحل 3 - Scheduled Task:**
```php
// في app/Console/Kernel.php
protected function schedule(Schedule $schedule)
{
    // فحص كل ساعة
    $schedule->command('fix:stuck-locks')->hourly();
}
```

---

## 🚀 Best Practices

### 1. تشغيل Queue Workers دائماً

```bash
# استخدام Supervisor (Linux)
[program:laravel-worker]
command=php /path/to/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
```

### 2. Monitoring

```php
// إضافة Logging للأداء
Log::channel('performance')->info('Recalculation completed', [
    'lock_id' => $lock->id,
    'total_employees' => $lock->total_employees,
    'duration_seconds' => $lock->started_at->diffInSeconds($lock->completed_at),
]);
```

### 3. Notifications

```php
// إرسال إشعار عند الانتهاء
use Illuminate\Support\Facades\Notification;

// في RecalculationLock::markAsCompleted()
Notification::send(
    User::find($this->created_by),
    new RecalculationCompletedNotification($this)
);
```

---

## 📝 Checklist للتطبيق

- [x] تشغيل Migration
- [ ] إضافة Route للـ API
- [ ] تحديث صفحات إنشاء الأوامر الإدارية (إضافة Component)
- [ ] اختبار السيناريو الكامل
- [ ] إضافة Scheduled Task لتنظيف Locks القديمة
- [ ] تكوين Queue Workers (Supervisor/systemd)
- [ ] إضافة Monitoring & Logging

---

**تم إنشاء هذا الدليل في:** 2025-12-07
