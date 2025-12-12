-- التحقق من بيانات الموظف: علي عمران موسى ابو غربان

-- 1. معلومات الموظف الأساسية
SELECT
    id,
    full_name,
    job_number,
    hiring_date,
    job_grade_id,
    career_stage_id,
    career_stage_date,
    job_grade_date,
    next_allowance_date,
    next_promotion_date,
    total_appreciation_months,
    total_penalty_months,
    last_recalculation_date
FROM employees
WHERE full_name LIKE '%علي%عمران%موسى%'
   OR full_name LIKE '%ابو غربان%'
LIMIT 1;

-- 2. كتب الشكر الفردية للموظف
SELECT
    al.id,
    al.title,
    al.letter_number,
    al.letter_date,
    al.year,
    al.letter_category,
    CASE
        WHEN al.letter_category = 'prime_minister' THEN '6 أشهر'
        ELSE '1 شهر'
    END as credit_value,
    al.status
FROM appreciation_letters al
INNER JOIN appreciation_letter_employee ale ON al.id = ale.appreciation_letter_id
INNER JOIN employees e ON ale.employee_id = e.id
WHERE e.full_name LIKE '%علي%عمران%موسى%'
   OR e.full_name LIKE '%ابو غربان%'
ORDER BY al.year DESC;

-- 3. استخدامات كتب الشكر (هل تم استخدامها في علاوات/ترفيعات سابقة؟)
SELECT
    al.title,
    al.year,
    alu.used_for,
    alu.used_date,
    alu.year as usage_year,
    ao.order_number,
    ao.order_date
FROM appreciation_letter_usage alu
INNER JOIN appreciation_letters al ON alu.appreciation_letter_id = al.id
INNER JOIN employees e ON alu.employee_id = e.id
LEFT JOIN administrative_orders ao ON alu.administrative_order_id = ao.id
WHERE e.full_name LIKE '%علي%عمران%موسى%'
   OR e.full_name LIKE '%ابو غربان%'
ORDER BY alu.used_date DESC;

-- 4. سجل العلاوات التاريخي
SELECT
    from_career_stage,
    to_career_stage,
    allowance_date,
    effective_date,
    old_salary,
    new_salary,
    notes
FROM allowance_history
WHERE employee_id = (
    SELECT id FROM employees
    WHERE full_name LIKE '%علي%عمران%موسى%'
       OR full_name LIKE '%ابو غربان%'
    LIMIT 1
)
ORDER BY allowance_date DESC;

-- 5. سجل الترفيعات التاريخي
SELECT
    from_job_grade,
    to_job_grade,
    from_career_stage,
    to_career_stage,
    promotion_date,
    order_number,
    old_salary,
    new_salary
FROM promotion_history
WHERE employee_id = (
    SELECT id FROM employees
    WHERE full_name LIKE '%علي%عمران%موسى%'
       OR full_name LIKE '%ابو غربان%'
    LIMIT 1
)
ORDER BY promotion_date DESC;

-- 6. الإجازات المؤثرة الفعالة (قد تمنع الاستحقاق)
SELECT
    lt.name as leave_type,
    el.start_date,
    el.end_date,
    el.release_date,
    el.return_date,
    el.affects_allowance,
    el.affects_promotion,
    el.status
FROM employee_leaves el
INNER JOIN leave_types lt ON el.leave_type_id = lt.id
WHERE el.employee_id = (
    SELECT id FROM employees
    WHERE full_name LIKE '%علي%عمران%موسى%'
       OR full_name LIKE '%ابو غربان%'
    LIMIT 1
)
AND el.status = 'active'
AND (el.affects_allowance = 1 OR el.affects_promotion = 1)
ORDER BY el.start_date DESC;

-- 7. العقوبات النافذة
SELECT
    pt.penalty_name,
    ep.penalty_date,
    ep.calculated_delay_months,
    ep.status
FROM employee_penalties ep
INNER JOIN penalty_types pt ON ep.penalty_type_id = pt.id
WHERE ep.employee_id = (
    SELECT id FROM employees
    WHERE full_name LIKE '%علي%عمران%موسى%'
       OR full_name LIKE '%ابو غربان%'
    LIMIT 1
)
AND ep.status = 'active'
ORDER BY ep.penalty_date DESC;

-- 8. حساب تفصيلي للأشهر المطلوبة للعلاوة
-- (هذا يحتاج تنفيذ بعد معرفة البيانات من الاستعلامات السابقة)
