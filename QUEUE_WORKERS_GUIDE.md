# 🚀 دليل تشغيل Multiple Queue Workers

## نظرة عامة
النظام الآن مُعَد لتشغيل **5 Workers متزامنين** بدلاً من worker واحد، مما يزيد سرعة معالجة Jobs من **1-2** إلى **5** في نفس الوقت!

---

## 📋 الملفات المتوفرة

### 1️⃣ `start-queue-worker.bat`
**الوظيفة:** تشغيل 5 Queue Workers في الخلفية

**الاستخدام:**
```bash
# انقر نقر مزدوج على الملف أو شغله من CMD
start-queue-worker.bat
```

**المميزات:**
- يشغل 5 workers تلقائياً
- كل worker في نافذة منفصلة (minimized)
- كل worker يعالج Jobs بشكل مستقل
- تأخير 1 ثانية بين تشغيل كل worker لتجنب تحميل زائد

**الإعدادات:**
- `--tries=3` : عدد المحاولات في حالة الفشل
- `--timeout=900` : مدة تنفيذ Job (15 دقيقة)
- `--sleep=3` : وقت الانتظار بين Jobs (3 ثواني)
- `--max-jobs=1000` : عدد Jobs لكل worker قبل إعادة التشغيل

---

### 2️⃣ `stop-queue-workers.bat`
**الوظيفة:** إيقاف جميع Workers العاملة

**الاستخدام:**
```bash
stop-queue-workers.bat
```

**المميزات:**
- يوقف جميع Queue Workers تلقائياً
- يعرض عدد العمليات التي تم إيقافها
- آمن ولا يؤثر على عمليات PHP الأخرى

---

### 3️⃣ `restart-queue-workers.bat`
**الوظيفة:** إعادة تشغيل Workers (Stop ثم Start)

**الاستخدام:**
```bash
restart-queue-workers.bat
```

**متى تستخدمه:**
- بعد تحديث الكود
- عند تغيير إعدادات Queue
- عند حدوث مشاكل في Workers

---

## 🎯 كيفية الاستخدام

### خطوة 1: بدء التشغيل
```bash
# شغل الملف
start-queue-worker.bat

# ستظهر رسالة:
# ========================================
#   5 Workers Started Successfully!
# ========================================
```

### خطوة 2: التحقق من العمل
- افتح صفحة المراقبة: `/hr/monitor/recalculation`
- ستشاهد عدد **Jobs قيد التنفيذ** يصل إلى **5** (بدلاً من 1-2)
- ستشاهد سرعة معالجة أعلى في "موظف/ساعة"

### خطوة 3: الإيقاف (عند الحاجة)
```bash
# لإيقاف جميع Workers
stop-queue-workers.bat
```

### خطوة 4: إعادة التشغيل (بعد التحديثات)
```bash
# لإعادة تشغيل Workers
restart-queue-workers.bat
```

---

## 📊 الفوائد

| قبل | بعد |
|-----|-----|
| 1 Worker فقط | 5 Workers متزامنين |
| 1-2 Job في نفس الوقت | 5 Jobs في نفس الوقت |
| معالجة أبطأ | معالجة أسرع **3-5x** |
| وقت إنهاء أطول | وقت إنهاء أقصر بكثير |

**مثال:**
- **1000 موظف** مع worker واحد → **~17 ساعة**
- **1000 موظف** مع 5 workers → **~3-4 ساعات** ⚡

---

## ⚙️ تخصيص عدد Workers

إذا أردت تغيير العدد من 5 إلى 10 (أو أي رقم آخر):

1. افتح `start-queue-worker.bat`
2. أضف/احذف سطور `start "Queue Worker X"`
3. احفظ الملف

**مثال لـ 10 Workers:**
```batch
echo [6/10] Starting Worker 6...
start "Queue Worker 6" /MIN cmd /c "php artisan queue:work --tries=3 --timeout=900 --sleep=3 --max-jobs=1000"
timeout /t 1 /nobreak >nul

echo [7/10] Starting Worker 7...
start "Queue Worker 7" /MIN cmd /c "php artisan queue:work --tries=3 --timeout=900 --sleep=3 --max-jobs=1000"
timeout /t 1 /nobreak >nul

... (وهكذا حتى 10)
```

---

## 🛠️ استكشاف الأخطاء

### المشكلة: Workers لا تعمل
**الحل:**
```bash
# 1. أوقف جميع Workers
stop-queue-workers.bat

# 2. تحقق من إعدادات Queue في .env
QUEUE_CONNECTION=database

# 3. شغل Workers من جديد
start-queue-worker.bat
```

### المشكلة: Jobs قيد التنفيذ لا تزيد عن 2
**السبب المحتمل:**
- لم يتم تشغيل `start-queue-worker.bat` الجديد
- Workers القديمة لا تزال تعمل

**الحل:**
```bash
# 1. أوقف جميع Workers القديمة
stop-queue-workers.bat

# 2. شغل النظام الجديد
start-queue-worker.bat
```

### المشكلة: استهلاك CPU/Memory عالي
**الحل:**
- قلل عدد Workers من 5 إلى 3
- زد قيمة `--sleep` من 3 إلى 5 ثواني

---

## 📌 ملاحظات مهمة

1. **عدد Workers يعتمد على موارد السيرفر:**
   - Server قوي → 10-15 workers
   - Server متوسط → 5-7 workers
   - Server ضعيف → 2-3 workers

2. **لا تشغل workers أكثر من اللازم:**
   - زيادة Workers = استهلاك أكبر للذاكرة
   - راقب استخدام CPU/Memory

3. **شغل Workers في Background:**
   - يمكنك غلق نافذة CMD الرئيسية بعد التشغيل
   - Workers ستستمر في العمل في الخلفية

4. **إعادة التشغيل بعد التحديثات:**
   - دائماً شغل `restart-queue-workers.bat` بعد:
     - تحديث الكود
     - تغيير إعدادات
     - تعديل Jobs

---

## 🎉 النتيجة

الآن نظامك أسرع **3-5 مرات** في معالجة Jobs! 🚀

---

**آخر تحديث:** 2025-12-12
