{{--
    سكربت "الموظفون المشاركون" المشترك بين إنشاء وتعديل الدورة.
    كل موظف بالقائمة له تاريخ إتمام خاص (completion_dates[id])، والحقل العام completion_date
    هو التاريخ الافتراضي للموظف اللي ينضاف، وزر "تطبيق على الجميع" ينسخه لكل الموظفين.
    المتغير: $initialEmployees = [[id, name, jobNumber, jobTitle, completionDate], ...]
--}}
<script>
    let selectedEmployees = @json($initialEmployees ?? []);
    let searchTimeout = null;

    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('employee_search');
        const searchResults = document.getElementById('search_results');
        const searchLoading = document.getElementById('search_loading');

        updateSelectedEmployees();

        // البحث التلقائي أثناء الكتابة
        searchInput.addEventListener('input', function() {
            const query = searchInput.value.trim();

            if (searchTimeout) {
                clearTimeout(searchTimeout);
            }

            if (query.length < 2) {
                searchResults.classList.add('hidden');
                searchLoading.classList.add('hidden');
                return;
            }

            searchLoading.classList.remove('hidden');
            searchTimeout = setTimeout(() => performSearch(query), 500);
        });

        // إخفاء النتائج عند النقر خارج منطقة البحث
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                searchResults.classList.add('hidden');
            }
        });

        searchInput.addEventListener('focus', function() {
            if (searchInput.value.trim().length >= 2 && searchResults.innerHTML.trim() !== '') {
                searchResults.classList.remove('hidden');
            }
        });

        // Enter: نتيجة وحدة تنضاف مباشرة، وأكثر من نتيجة ينبّه
        searchInput.addEventListener('keydown', function(e) {
            if (e.key !== 'Enter') {
                return;
            }
            e.preventDefault(); // منع إرسال النموذج

            const results = window.lastSearchResults;
            if (!results || results.length === 0) {
                return;
            }

            const availableResults = results.filter(emp => !selectedEmployees.some(e => e.id === emp.id));
            if (availableResults.length === 1) {
                addEmployee(availableResults[0]);
                searchInput.focus();
            } else if (availableResults.length > 1) {
                highlightSearchResults();
            }
        });

        // تطبيق التاريخ الافتراضي على كل الموظفين
        const applyAll = document.getElementById('apply_completion_date_to_all');
        if (applyAll) {
            applyAll.addEventListener('click', function() {
                const date = document.getElementById('completion_date').value;
                selectedEmployees.forEach(emp => emp.completionDate = date);
                updateSelectedEmployees();
            });
        }

        function performSearch(query) {
            fetch(`{{ route('hr.employees.search') }}?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    searchLoading.classList.add('hidden');
                    window.lastSearchResults = data;
                    displaySearchResults(data);
                })
                .catch(error => {
                    console.error('Error:', error);
                    searchLoading.classList.add('hidden');
                    searchResults.innerHTML = '<p class="p-4 text-red-500">حدث خطأ في البحث</p>';
                    searchResults.classList.remove('hidden');
                });
        }
    });

    function highlightSearchResults() {
        const resultsDiv = document.getElementById('search_results');
        resultsDiv.classList.remove('hidden');

        resultsDiv.classList.add('ring-2', 'ring-yellow-400');
        setTimeout(() => resultsDiv.classList.remove('ring-2', 'ring-yellow-400'), 1000);

        if (!resultsDiv.querySelector('.multiple-results-alert')) {
            const alertDiv = document.createElement('div');
            alertDiv.className = 'multiple-results-alert p-2 bg-yellow-50 text-yellow-700 text-sm border-b border-yellow-200';
            alertDiv.textContent = 'يوجد أكثر من نتيجة، يرجى النقر على الاسم المطلوب';
            resultsDiv.insertBefore(alertDiv, resultsDiv.firstChild);
            setTimeout(() => alertDiv.remove(), 3000);
        }
    }

    function displaySearchResults(employees) {
        const resultsDiv = document.getElementById('search_results');

        if (employees.length === 0) {
            resultsDiv.innerHTML = '<p class="p-4 text-gray-500">لا توجد نتائج</p>';
            resultsDiv.classList.remove('hidden');
            return;
        }

        resultsDiv.innerHTML = '';
        const container = document.createElement('div');
        container.className = 'divide-y divide-gray-200';

        employees.forEach(emp => {
            const empDiv = document.createElement('div');
            empDiv.className = 'p-3 hover:bg-gray-50 cursor-pointer flex justify-between items-center';

            const infoDiv = document.createElement('div');
            const nameDiv = document.createElement('div');
            nameDiv.className = 'font-medium';
            nameDiv.textContent = emp.full_name || emp.name || 'غير محدد';
            const detailsDiv = document.createElement('div');
            detailsDiv.className = 'text-sm text-gray-500';
            detailsDiv.textContent = `${emp.job_number || 'غير محدد'} - ${emp.job_title || 'غير محدد'}`;
            infoDiv.append(nameDiv, detailsDiv);
            empDiv.appendChild(infoDiv);

            if (selectedEmployees.some(e => e.id === emp.id)) {
                const selectedSpan = document.createElement('span');
                selectedSpan.className = 'text-green-600 text-sm';
                selectedSpan.textContent = '✓ محدد';
                empDiv.appendChild(selectedSpan);
            }

            empDiv.addEventListener('click', () => addEmployee(emp));
            container.appendChild(empDiv);
        });

        resultsDiv.appendChild(container);
        resultsDiv.classList.remove('hidden');
    }

    function addEmployee(emp) {
        if (selectedEmployees.some(e => e.id === emp.id)) {
            alert('هذا الموظف محدد مسبقاً');
            return;
        }

        // آخر موظف مضاف يظهر أولاً، بالتاريخ الافتراضي
        selectedEmployees.unshift({
            id: emp.id,
            name: emp.full_name || emp.name || 'غير محدد',
            jobNumber: emp.job_number || 'غير محدد',
            jobTitle: emp.job_title || 'غير محدد',
            completionDate: document.getElementById('completion_date')?.value || ''
        });
        updateSelectedEmployees();

        const searchInput = document.getElementById('employee_search');
        searchInput.value = '';
        document.getElementById('search_results').classList.add('hidden');
        window.lastSearchResults = null;
        setTimeout(() => searchInput.focus(), 100);
    }

    function removeEmployee(id) {
        selectedEmployees = selectedEmployees.filter(e => e.id !== id);
        updateSelectedEmployees();

        const searchInput = document.getElementById('employee_search');
        if (searchInput.value.trim().length >= 2 && window.lastSearchResults) {
            displaySearchResults(window.lastSearchResults);
        }
    }

    function updateSelectedEmployees() {
        const container = document.getElementById('selected_employees');
        const countElement = document.getElementById('employees_count');

        if (countElement) {
            countElement.textContent = selectedEmployees.length;
        }

        if (selectedEmployees.length === 0) {
            container.innerHTML = '<p class="text-sm text-gray-500">لم يتم اختيار أي موظف بعد</p>';
            return;
        }

        container.innerHTML = '';
        const wrapper = document.createElement('div');
        wrapper.className = 'space-y-2';

        selectedEmployees.forEach(emp => {
            const empCard = document.createElement('div');
            empCard.className = 'flex flex-wrap items-center justify-between gap-3 p-3 bg-gray-50 rounded-lg';

            const infoDiv = document.createElement('div');
            infoDiv.className = 'flex-1 min-w-[12rem]';
            const nameDiv = document.createElement('div');
            nameDiv.className = 'font-medium';
            nameDiv.textContent = emp.name;
            const detailsDiv = document.createElement('div');
            detailsDiv.className = 'text-sm text-gray-500';
            detailsDiv.textContent = `${emp.jobNumber} - ${emp.jobTitle}`;
            infoDiv.append(nameDiv, detailsDiv);

            // تاريخ إتمام هذا الموظف
            const dateLabel = document.createElement('label');
            dateLabel.className = 'flex items-center gap-2 text-sm text-gray-600';
            dateLabel.textContent = 'تاريخ الإتمام:';
            const dateInput = document.createElement('input');
            dateInput.type = 'date';
            dateInput.name = `completion_dates[${emp.id}]`;
            dateInput.value = emp.completionDate || '';
            dateInput.className = 'rounded-md border-gray-300 shadow-sm text-sm focus:border-blue-500 focus:ring-blue-500';
            const warn = document.createElement('span');
            warn.className = 'text-xs text-red-600';
            warn.textContent = 'بدون تاريخ = ما تنحسب للترفيع';
            warn.hidden = !!emp.completionDate;
            dateInput.addEventListener('change', () => {
                emp.completionDate = dateInput.value;
                warn.hidden = !!dateInput.value;
            });
            dateLabel.append(dateInput, warn);

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'text-red-600 hover:text-red-900';
            removeBtn.title = 'حذف الموظف من الدورة';
            removeBtn.innerHTML = `
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            `;
            removeBtn.addEventListener('click', () => removeEmployee(emp.id));

            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'employee_ids[]';
            hiddenInput.value = emp.id;

            empCard.append(infoDiv, dateLabel, removeBtn, hiddenInput);
            wrapper.appendChild(empCard);
        });

        container.appendChild(wrapper);
    }
</script>
