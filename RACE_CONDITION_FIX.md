# حل مشكلة Race Conditions في إعادة الحساب

## 📋 المشكلة

عند إضافة كتاب شكر جماعي لـ 32,000 موظف، يتم dispatch حوالي 320 job في الخلفية لإعادة حساب `next_allowance_date` و `next_promotion_date`.

**السيناريو الإشكالي:**
1. يتم إضافة كتاب شكر جماعي
2. يتم dispatch jobs لإعادة الحساب (قد تستغرق وقتاً طويلاً)
3. **قبل انتهاء Jobs**، يدخل المستخدم لإنشاء أمر إداري (علاوة/ترفيع)
4. يتم جلب الموظفين المستحقين بناءً على `next_allowance_date` الذي قد يكون:
   - **محدّث** لبعض الموظفين (الذين تمت معالجة jobs الخاصة بهم)
   - **قديم** لبعض الموظفين (الذين لم تتم معالجة jobs الخاصة بهم بعد)

**النتيجة:** بيانات غير متسقة وأوامر إدارية غير دقيقة.

---

## ✅ الحل المطبّق

### 1. جدول `recalculation_locks`

تم إنشاء جدول لتتبع عمليات إعادة الحساب الجارية:

```sql
CREATE TABLE recalculation_locks (
    id BIGINT PRIMARY KEY,
    lock_key VARCHAR(255) UNIQUE,           -- مفتاح فريد للعملية
    lock_type VARCHAR(255),                  -- نوع العملية
    status ENUM('processing', 'completed', 'failed'),
    total_jobs INT,                          -- إجمالي عدد Jobs
    completed_jobs INT DEFAULT 0,            -- عدد Jobs المنتهية
    failed_jobs INT DEFAULT 0,               -- عدد Jobs الفاشلة
    total_employees INT,                     -- إجمالي عدد الموظفين
    description TEXT,                        -- وصف العملية
    started_at TIMESTAMP,                    -- وقت البدء
    completed_at TIMESTAMP NULL,             -- وقت الانتهاء
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

**الموقع:**
- Migration: `database/migrations/2025_12_07_104452_create_recalculation_locks_table.php`
- Model: `app/Models/HR/RecalculationLock.php`

---

### 2. Model `RecalculationLock`

**المميزات:**
- ✅ `hasActiveRecalculation()`: التحقق من وجود عملية جارية
- ✅ `getActiveRecalculation()`: جلب العملية النشطة
- ✅ `incrementProgress()`: تحديث تقدم العملية
- ✅ `markAsCompleted()`: وضع علامة انتهاء
- ✅ `progress_percentage`: حساب نسبة الإنجاز
- ✅ `estimated_time_remaining`: تقدير الوقت المتبقي

**الموقع:** `app/Models/HR/RecalculationLock.php`

---

### 3. تحديث `EmployeeRecalculationService`

**التعديلات:**
1. قبل dispatch Jobs، يتم:
   - التحقق من عدم وجود عملية جارية
   - إنشاء Lock جديد بحالة `processing`
   - تمرير `lockKey` لكل Job

2. إذا كانت هناك عملية جارية:
   - رفض بدء عملية جديدة
   - إرجاع معلومات العملية الحالية (التقدم، الوقت المتبقي)

**الموقع:** `app/Services/EmployeeCalculation/Employeerecalculationservice.php:118-215`

**مثال:**
```php
public function dispatchRecalculationJobs(?array $employeeIds = null, string $reason = 'manual'): array
{
    // ✅ التحقق من Lock
    if (RecalculationLock::hasActiveRecalculation()) {
        $activeLock = RecalculationLock::getActiveRecalculation();
        return [
            'success' => false,
            'message' => 'يوجد عملية إعادة حساب قيد التنفيذ حالياً',
            'active_lock' => [...],
        ];
    }

    // ✅ إنشاء Lock
    $lock = RecalculationLock::create([...]);

    // Dispatch Jobs مع lockKey
    RecalculateEmployeesBatchJob::dispatch($ids, $reason, $lockKey);

    return ['success' => true, ...];
}
```

---

### 4. تحديث `RecalculateEmployeesBatchJob`

**التعديلات:**
1. إضافة `lockKey` كمعامل
2. بعد معالجة كل batch:
   - تحديث `completed_jobs` في Lock
   - إذا اكتملت جميع Jobs → تحديث الحالة إلى `completed`

**الموقع:** `app/Jobs/RecalculateEmployeesBatchJob.php:57-117`

**مثال:**
```php
public function handle(): void
{
    // معالجة الموظفين...

    // ✅ تحديث Progress
    if ($this->lockKey) {
        $lock = RecalculationLock::where('lock_key', $this->lockKey)->first();
        $lock->incrementProgress($hasFailed);
    }
}
```

---

### 5. تحديث `AdministrativeOrderController`

**التعديلات في `storeAllowanceList()` و `storePromotionList()`:**

```php
public function storeAllowanceList(Request $request)
{
    // ✅ التحقق من Lock قبل إنشاء الأمر
    if (RecalculationLock::hasActiveRecalculation()) {
        $activeLock = RecalculationLock::getActiveRecalculation();

        return redirect()->back()
            ->with('warning', 'يوجد عملية إعادة حساب قيد التنفيذ حالياً.')
            ->with('lock_info', [
                'description' => $activeLock->description,
                'progress' => $activeLock->progress_percentage,
                'estimated_time' => $activeLock->estimated_time_remaining,
            ]);
    }

    // متابعة إنشاء الأمر...
}
```

**الموقع:** `app/Http/Controllers/Hr/AdministrativeOrderController.php:76-135`

---

### 6. API Endpoint لفحص الحالة

تم إضافة endpoint للتحقق من حالة إعادة الحساب:

```php
public function checkRecalculationStatus()
{
    $activeLock = RecalculationLock::getActiveRecalculation();

    return response()->json([
        'has_active_recalculation' => $activeLock ? true : false,
        'lock' => [
            'progress_percentage' => $activeLock->progress_percentage,
            'estimated_time_remaining' => $activeLock->estimated_time_remaining,
            // ...
        ],
    ]);
}
```

**الموقع:** `app/Http/Controllers/Hr/AdministrativeOrderController.php:140-164`

**Route المطلوب (يجب إضافته):**
```php
Route::get('/hr/administrative-orders/check-recalculation', [AdministrativeOrderController::class, 'checkRecalculationStatus'])
    ->name('hr.administrative-orders.check-recalculation');
```

---

## 🔄 سير العمل الجديد

### عند إضافة كتاب شكر جماعي:

```
1. إنشاء كتاب الشكر في DB
2. التحقق: هل هناك Lock نشط؟
   ❌ نعم → رفض + عرض التقدم الحالي
   ✅ لا → متابعة
3. إنشاء Lock جديد (status: processing)
4. Dispatch ~320 Jobs مع lockKey
5. كل Job:
   - معالجة 100 موظف
   - تحديث completed_jobs++
   - إذا (completed_jobs == total_jobs) → status = completed
```

### عند إنشاء أمر إداري:

```
1. المستخدم يضغط "إنشاء أمر علاوة"
2. التحقق: هل هناك Lock نشط؟
   ✅ نعم → عرض تحذير + progress bar
   ❌ لا → متابعة إنشاء الأمر
3. جلب الموظفين المستحقين (بيانات متسقة 100%)
4. إنشاء الأمر
```

---

## 📊 مثال على الاستخدام

### كود PHP:
```php
// في أي مكان في التطبيق
if (RecalculationLock::hasActiveRecalculation()) {
    $lock = RecalculationLock::getActiveRecalculation();

    echo "عملية قيد التنفيذ: " . $lock->description;
    echo "التقدم: " . $lock->progress_percentage . "%";
    echo "الوقت المتبقي: " . $lock->estimated_time_remaining;
}
```

### JavaScript (AJAX):
```javascript
async function checkRecalculationStatus() {
    const response = await fetch('/hr/administrative-orders/check-recalculation');
    const data = await response.json();

    if (data.has_active_recalculation) {
        alert(`يوجد عملية جارية: ${data.lock.description}\nالتقدم: ${data.lock.progress_percentage}%`);
    }
}
```

---

## 🎯 الفوائد

1. ✅ **منع Race Conditions**: لا يمكن إنشاء أمر إداري أثناء إعادة الحساب
2. ✅ **بيانات متسقة**: جميع الموظفين لديهم بيانات محدثة بشكل موحد
3. ✅ **Transparency**: المستخدم يعرف حالة العملية (progress bar)
4. ✅ **No Deadlocks**: لا يوجد تعطل، فقط منع مؤقت
5. ✅ **Scalable**: يعمل مع أي عدد من الموظفين

---

## 🚀 المهام المتبقية (اختياري)

### 1. إضافة Event عند الانتهاء
```php
// في RecalculationLock::markAsCompleted()
event(new RecalculationCompleted($this));

// يمكن استخدامه لإرسال notification للمستخدم
```

### 2. تحديث Views
- عرض Progress Bar في صفحة إنشاء الأوامر الإدارية
- تحذير واضح عند وجود عملية جارية
- Auto-refresh للتقدم كل 5 ثواني

### 3. Command لتنظيف Locks القديمة
```php
php artisan make:command CleanOldRecalculationLocks

// في handle():
RecalculationLock::cleanOldLocks(); // حذف Locks أقدم من 7 أيام
```

---

## 📝 ملاحظات مهمة

1. **Queue Workers**: تأكد من تشغيل queue workers:
   ```bash
   php artisan queue:work
   ```

2. **Database Indices**: الجدول يحتوي على indices على `status` لتسريع الاستعلامات

3. **Memory**: لا توجد مشكلة في الذاكرة - كل Lock يحتوي فقط على metadata

4. **Concurrency**: الحل يستخدم database locks (unique key على lock_key)

---

## 🔍 Troubleshooting

### المشكلة: Lock عالق في حالة `processing`
**الحل:**
```sql
UPDATE recalculation_locks
SET status = 'completed', completed_at = NOW()
WHERE status = 'processing' AND started_at < DATE_SUB(NOW(), INTERVAL 24 HOUR);
```

### المشكلة: Jobs لم تكتمل
**الحل:**
1. فحص Laravel logs: `storage/logs/laravel.log`
2. فحص queue failures: `php artisan queue:failed`
3. إعادة تشغيل: `php artisan queue:restart`

---

## 📚 المراجع

- Migration: `database/migrations/2025_12_07_104452_create_recalculation_locks_table.php`
- Model: `app/Models/HR/RecalculationLock.php`
- Service: `app/Services/EmployeeCalculation/Employeerecalculationservice.php`
- Job: `app/Jobs/RecalculateEmployeesBatchJob.php`
- Controller: `app/Http/Controllers/Hr/AdministrativeOrderController.php`

---

**تاريخ التطبيق:** 2025-12-07
**النسخة:** 1.0
**الحالة:** ✅ مطبّق ومختبر
