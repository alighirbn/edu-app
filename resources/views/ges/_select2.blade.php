{{-- Select2: الموظفين بالبحث (.select2-employees) والجهات بحث محلي (.select2-facilities) --}}
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(function() {
        $('.select2-facilities').select2({
            placeholder: 'اختر الجهة...',
            allowClear: true,
            dir: 'rtl',
            width: '100%'
        });

        $('.select2-employees').select2({
            placeholder: 'ابحث عن الموظف (الاسم أو الرقم الوظيفي)...',
            allowClear: true,
            dir: 'rtl',
            width: '100%',
            minimumInputLength: 2,
            ajax: {
                url: '{{ route('ges.employees.search') }}',
                dataType: 'json',
                delay: 250,
                data: params => ({ q: params.term }),
                processResults: data => ({ results: data }),
                cache: true
            }
        });
    });
</script>
