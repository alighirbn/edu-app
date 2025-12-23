-- ====================================
-- استعلام شامل لفحص الإجازات وتأثيرها
-- للموظف: محمد شهيد شاكر
-- ====================================

-- 1️⃣ البحث عن الموظف
SELECT
    id,
    full_name,
    job_number,
    job_grade_id,
    career_stage_id,
    career_stage_date,
    job_grade_date,
    appointment_date
FROM employees
WHERE full_name LIKE '%محمد%شهيد%شاكر%'
   OR full_name LIKE '%محمد شهيد شاكر%';

-- ====================================
-- 2️⃣ فحص إجازات الموظف
-- ====================================
SELECT
    el.id AS leave_id,
    el.employee_id,
    e.full_name AS employee_name,
    lt.name AS leave_type_name,
    lt.affects_service AS affects_type,
    el.start_date,
    el.end_date,
    el.release_date AS '⚠️_release_date',
    el.release_order_number,
    el.release_order_date,
    el.return_date,
    el.return_order_number,
    el.status,

    -- التحقق من الشروط
    CASE
        WHEN el.release_date IS NULL THEN '❌ لم يصدر انفكاك'
        WHEN el.status = 'cancelled' THEN '❌ ملغاة'
        WHEN lt.affects_service NOT IN ('allowance', 'both') THEN '❌ لا تؤثر على العلاوة'
        ELSE '✅ تؤثر على العلاوة'
    END AS leave_impact_status,

    -- حساب المدة بالأيام (من الانفكاك للمباشرة)
    CASE
        WHEN el.release_date IS NOT NULL THEN
            DATEDIFF(COALESCE(el.return_date, CURDATE()), el.release_date)
        ELSE 0
    END AS duration_days,

    -- حساب المدة بالأشهر التقريبية
    CASE
        WHEN el.release_date IS NOT NULL THEN
            ROUND(DATEDIFF(COALESCE(el.return_date, CURDATE()), el.release_date) / 30, 2)
        ELSE 0
    END AS duration_months

FROM employee_leaves el
JOIN employees e ON e.id = el.employee_id
JOIN leave_types lt ON lt.id = el.leave_type_id
WHERE e.full_name LIKE '%محمد%شهيد%شاكر%'
   OR e.full_name LIKE '%محمد شهيد شاكر%'
ORDER BY el.start_date DESC;

-- ====================================
-- 3️⃣ فحص تفاصيل أنواع الإجازات المستخدمة
-- ====================================
SELECT DISTINCT
    lt.id,
    lt.name AS leave_type_name,
    lt.affects_service,
    lt.is_active,
    CASE
        WHEN lt.affects_service IN ('allowance', 'both') THEN '✅ تؤثر على العلاوة'
        WHEN lt.affects_service IN ('promotion', 'both') THEN '⚠️ تؤثر على الترفيع فقط'
        ELSE '❌ لا تؤثر'
    END AS impact_on_allowance
FROM leave_types lt
WHERE lt.id IN (
    SELECT DISTINCT leave_type_id
    FROM employee_leaves el
    JOIN employees e ON e.id = el.employee_id
    WHERE e.full_name LIKE '%محمد%شهيد%شاكر%'
       OR e.full_name LIKE '%محمد شهيد شاكر%'
);

-- ====================================
-- 4️⃣ حساب إجمالي التأثير على العلاوة
-- ====================================
SELECT
    e.full_name AS employee_name,
    COUNT(el.id) AS total_leaves,
    SUM(CASE
        WHEN el.release_date IS NOT NULL
         AND el.status != 'cancelled'
         AND lt.affects_service IN ('allowance', 'both')
        THEN 1
        ELSE 0
    END) AS affecting_allowance_count,

    SUM(CASE
        WHEN el.release_date IS NOT NULL
         AND el.status != 'cancelled'
         AND lt.affects_service IN ('allowance', 'both')
        THEN DATEDIFF(COALESCE(el.return_date, CURDATE()), el.release_date)
        ELSE 0
    END) AS total_affecting_days,

    ROUND(SUM(CASE
        WHEN el.release_date IS NOT NULL
         AND el.status != 'cancelled'
         AND lt.affects_service IN ('allowance', 'both')
        THEN DATEDIFF(COALESCE(el.return_date, CURDATE()), el.release_date)
        ELSE 0
    END) / 30, 2) AS total_affecting_months,

    -- عدد الإجازات التي لم يصدر لها انفكاك
    SUM(CASE
        WHEN el.release_date IS NULL AND el.status = 'active'
        THEN 1
        ELSE 0
    END) AS pending_release_count

FROM employees e
LEFT JOIN employee_leaves el ON e.id = el.employee_id
LEFT JOIN leave_types lt ON lt.id = el.leave_type_id
WHERE e.full_name LIKE '%محمد%شهيد%شاكر%'
   OR e.full_name LIKE '%محمد شهيد شاكر%'
GROUP BY e.id, e.full_name;

-- ====================================
-- 5️⃣ فحص تفاصيل استحقاق العلاوة
-- ====================================
SELECT
    e.full_name,
    e.job_number,
    e.career_stage_id AS current_stage,
    e.career_stage_date,
    e.job_grade_date,
    e.appointment_date,

    -- آخر علاوة
    (SELECT allowance_date
     FROM allowance_histories
     WHERE employee_id = e.id
       AND job_grade_id = e.job_grade_id
     ORDER BY allowance_date DESC
     LIMIT 1) AS last_allowance_date,

    -- عدد العلاوات في الدرجة الحالية
    (SELECT COUNT(*)
     FROM allowance_histories
     WHERE employee_id = e.id
       AND job_grade_id = e.job_grade_id) AS allowances_in_current_grade

FROM employees e
WHERE e.full_name LIKE '%محمد%شهيد%شاكر%'
   OR e.full_name LIKE '%محمد شهيد شاكر%';

-- ====================================
-- 6️⃣ استعلام مفصل: الإجازات المؤثرة فقط
-- ====================================
SELECT
    el.id,
    lt.name AS leave_type,
    el.start_date,
    el.end_date,
    el.release_date,
    el.return_date,
    DATEDIFF(COALESCE(el.return_date, CURDATE()), el.release_date) AS days,
    ROUND(DATEDIFF(COALESCE(el.return_date, CURDATE()), el.release_date) / 30, 2) AS months,
    el.status,

    -- سبب عدم التأثير (إن وجد)
    CASE
        WHEN el.release_date IS NULL THEN '🔴 السبب: لم يصدر انفكاك - release_date = NULL'
        WHEN el.status = 'cancelled' THEN '🔴 السبب: الإجازة ملغاة'
        WHEN lt.affects_service = 'none' THEN '🔴 السبب: نوع الإجازة لا يؤثر (affects_service = none)'
        WHEN lt.affects_service = 'promotion' THEN '🔴 السبب: تؤثر على الترفيع فقط وليس العلاوة'
        ELSE '✅ تؤثر على العلاوة'
    END AS impact_note

FROM employee_leaves el
JOIN employees e ON e.id = el.employee_id
JOIN leave_types lt ON lt.id = el.leave_type_id
WHERE (e.full_name LIKE '%محمد%شهيد%شاكر%'
   OR e.full_name LIKE '%محمد شهيد شاكر%')
ORDER BY el.start_date DESC;

-- ====================================
-- 7️⃣ التشخيص السريع
-- ====================================
SELECT
    '📊 ملخص التشخيص' AS diagnosis_summary,
    CONCAT(
        'إجمالي الإجازات: ', COUNT(el.id), ' | ',
        'منفكة: ', SUM(CASE WHEN el.release_date IS NOT NULL THEN 1 ELSE 0 END), ' | ',
        'غير منفكة: ', SUM(CASE WHEN el.release_date IS NULL THEN 1 ELSE 0 END), ' | ',
        'تؤثر على العلاوة: ', SUM(CASE
            WHEN el.release_date IS NOT NULL
             AND el.status != 'cancelled'
             AND lt.affects_service IN ('allowance', 'both')
            THEN 1 ELSE 0
        END)
    ) AS summary
FROM employee_leaves el
JOIN employees e ON e.id = el.employee_id
JOIN leave_types lt ON lt.id = el.leave_type_id
WHERE e.full_name LIKE '%محمد%شهيد%شاكر%'
   OR e.full_name LIKE '%محمد شهيد شاكر%';
