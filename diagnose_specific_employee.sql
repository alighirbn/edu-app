-- تشخيص دقيق للموظف: علي عمران موسى ابو غربان
-- لمعرفة السبب الدقيق للقدم = 0

-- ========================================
-- 1. معلومات الموظف والتواريخ المهمة
-- ========================================
SELECT
    '=== معلومات الموظف ===' as section,
    e.id,
    e.full_name,
    e.hiring_date AS 'تاريخ التعيين',
    e.job_grade_date AS 'تاريخ بداية الدرجة',
    e.career_stage_date AS 'تاريخ المرحلة الحالية',
    e.next_allowance_date AS 'تاريخ العلاوة القادمة',
    e.next_promotion_date AS 'تاريخ الترفيع القادم',
    e.total_appreciation_months AS 'قدم متاح',
    e.career_stage_id AS 'المرحلة الحالية',
    e.job_grade_id AS 'الدرجة الحالية'
FROM employees e
WHERE e.full_name LIKE '%علي%عمران%'
   OR e.full_name LIKE '%ابو غربان%'
LIMIT 1;

-- ========================================
-- 2. آخر علاوة (تحديد نقطة البداية للحساب)
-- ========================================
SELECT
    '=== آخر علاوة ===' as section,
    ah.allowance_date AS 'تاريخ آخر علاوة',
    ah.from_career_stage AS 'من مرحلة',
    ah.to_career_stage AS 'إلى مرحلة',
    ah.notes AS 'ملاحظات'
FROM allowance_history ah
WHERE ah.employee_id = (
    SELECT id FROM employees
    WHERE full_name LIKE '%علي%عمران%' OR full_name LIKE '%ابو غربان%'
    LIMIT 1
)
ORDER BY ah.allowance_date DESC
LIMIT 1;

-- ========================================
-- 3. كتب الشكر مع السنوات
-- ========================================
SELECT
    '=== كتب الشكر ===' as section,
    al.id,
    al.title AS 'العنوان',
    al.year AS 'السنة',
    al.letter_date AS 'تاريخ الكتاب',
    al.letter_category AS 'النوع',
    CASE
        WHEN al.letter_category = 'prime_minister' THEN 6
        ELSE 1
    END AS 'قيمة بالأشهر',
    al.type AS 'فردي/جماعي',
    -- التحقق من الاستخدام
    (SELECT COUNT(*)
     FROM appreciation_letter_usage alu
     WHERE alu.appreciation_letter_id = al.id
       AND alu.employee_id = (SELECT id FROM employees WHERE full_name LIKE '%علي%عمران%' LIMIT 1)
    ) AS 'مستخدم؟'
FROM appreciation_letters al
WHERE al.type = 'individual'
  AND EXISTS (
      SELECT 1 FROM appreciation_letter_employee ale
      WHERE ale.appreciation_letter_id = al.id
        AND ale.employee_id = (SELECT id FROM employees WHERE full_name LIKE '%علي%عمران%' LIMIT 1)
  )
  OR (
      al.type = 'collective'
      -- هنا يجب فحص المعايير يدوياً
  )
ORDER BY al.year DESC;

-- ========================================
-- 4. مقارنة: سنوات كتب الشكر مع تاريخ البداية
-- ========================================
SELECT
    '=== المقارنة ===' as section,
    COALESCE(
        (SELECT ah.allowance_date FROM allowance_history ah
         WHERE ah.employee_id = e.id
         ORDER BY ah.allowance_date DESC LIMIT 1),
        e.career_stage_date,
        e.job_grade_date,
        e.hiring_date
    ) AS 'تاريخ البداية للحساب',

    YEAR(COALESCE(
        (SELECT ah.allowance_date FROM allowance_history ah
         WHERE ah.employee_id = e.id
         ORDER BY ah.allowance_date DESC LIMIT 1),
        e.career_stage_date,
        e.job_grade_date,
        e.hiring_date
    )) AS 'سنة البداية',

    (SELECT MIN(al.year)
     FROM appreciation_letters al
     INNER JOIN appreciation_letter_employee ale ON al.id = ale.appreciation_letter_id
     WHERE ale.employee_id = e.id
    ) AS 'أقدم كتاب شكر (السنة)',

    (SELECT MAX(al.year)
     FROM appreciation_letters al
     INNER JOIN appreciation_letter_employee ale ON al.id = ale.appreciation_letter_id
     WHERE ale.employee_id = e.id
    ) AS 'أحدث كتاب شكر (السنة)',

    CASE
        WHEN (SELECT MIN(al.year) FROM appreciation_letters al
              INNER JOIN appreciation_letter_employee ale ON al.id = ale.appreciation_letter_id
              WHERE ale.employee_id = e.id)
             < YEAR(COALESCE(
                 (SELECT ah.allowance_date FROM allowance_history ah WHERE ah.employee_id = e.id ORDER BY ah.allowance_date DESC LIMIT 1),
                 e.career_stage_date,
                 e.job_grade_date,
                 e.hiring_date
             ))
        THEN '❌ كتب الشكر في سنوات قبل تاريخ البداية!'
        ELSE '✅ كتب الشكر بعد تاريخ البداية'
    END AS 'التشخيص'
FROM employees e
WHERE e.full_name LIKE '%علي%عمران%' OR e.full_name LIKE '%ابو غربان%'
LIMIT 1;

-- ========================================
-- 5. كتب الشكر التي يجب أن تُحتسب (بعد تاريخ البداية)
-- ========================================
SELECT
    '=== كتب الشكر المفترض احتسابها ===' as section,
    al.year AS 'السنة',
    al.title AS 'العنوان',
    CASE
        WHEN al.letter_category = 'prime_minister' THEN 6
        ELSE 1
    END AS 'قيمة بالأشهر'
FROM appreciation_letters al
INNER JOIN appreciation_letter_employee ale ON al.id = ale.appreciation_letter_id
INNER JOIN employees e ON ale.employee_id = e.id
WHERE (e.full_name LIKE '%علي%عمران%' OR e.full_name LIKE '%ابو غربان%')
  AND al.year >= YEAR(COALESCE(
      (SELECT ah.allowance_date FROM allowance_history ah
       WHERE ah.employee_id = e.id
       ORDER BY ah.allowance_date DESC LIMIT 1),
      e.career_stage_date,
      e.job_grade_date,
      e.hiring_date
  ))
  -- والكتاب غير مستخدم
  AND NOT EXISTS (
      SELECT 1 FROM appreciation_letter_usage alu
      WHERE alu.appreciation_letter_id = al.id
        AND alu.employee_id = e.id
  )
ORDER BY al.year DESC;

-- ========================================
-- 6. الإجازات المؤثرة (إن وجدت)
-- ========================================
SELECT
    '=== الإجازات المؤثرة ===' as section,
    lt.name AS 'نوع الإجازة',
    el.start_date AS 'تاريخ البداية',
    el.end_date AS 'تاريخ النهاية',
    el.affects_allowance AS 'تؤثر على العلاوة',
    el.affects_promotion AS 'تؤثر على الترفيع',
    el.status AS 'الحالة'
FROM employee_leaves el
INNER JOIN leave_types lt ON el.leave_type_id = lt.id
WHERE el.employee_id = (
    SELECT id FROM employees
    WHERE full_name LIKE '%علي%عمران%' OR full_name LIKE '%ابو غربان%'
    LIMIT 1
)
AND (el.affects_allowance = 1 OR el.affects_promotion = 1)
ORDER BY el.start_date DESC;

-- ========================================
-- 7. الخلاصة والتوصيات
-- ========================================
SELECT
    '=== الخلاصة ===' as section,
    CONCAT(
        'إذا كانت "كتب الشكر المفترض احتسابها" = 0، ',
        'فهذا يعني أن كل كتب الشكر في سنوات قبل آخر علاوة/ترفيع. ',
        'الحل: إضافة كتب شكر جديدة في السنوات الحالية.'
    ) AS 'الملاحظة';
