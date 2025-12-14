<x-app-layout>
    <x-slot name="header">
        @include('financial.nav.navigation')
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="text-gray-900">
                    {{-- Flash Messages --}}
                    @if ($message = Session::get('success'))
                        <div class="alert alert-success mx-6 mt-4">
                            <p>{{ $message }}</p>
                        </div>
                    @elseif ($message = Session::get('failure'))
                        <div class="alert alert-danger mx-6 mt-4">
                            <p>{{ $message }}</p>
                        </div>
                    @endif

                    {{-- Filter Controls --}}
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-4 p-6">
                        {{-- Search Input --}}
                        <div>
                            <x-input-label for="search" class="mb-1" :value="__('word.search')" />
                            <input type="text" id="search"
                                   class="w-full block mt-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                   placeholder="{{ __('word.search') }}...">
                        </div>

                        {{-- Facility Filter --}}
                        <div>
                            <x-input-label for="facility_id" class="mb-1" :value="__('word.facility_name')" />
                            <select id="facility_id" class="w-full block mt-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">{{ __('word.show_all') }}</option>
                                @foreach ($facilitys as $facility)
                                    <option value="{{ $facility->id }}">{{ $facility->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Per Page Selector --}}
                        <div>
                            <x-input-label for="per_page" class="mb-1" :value="__('word.per_page') ?? 'Per Page'" />
                            <select id="per_page" class="w-full block mt-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="10">10</option>
                                <option value="25" selected>25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                            </select>
                        </div>

                        {{-- Action Buttons --}}
                        <div>
                            <x-input-label class="mb-1" :value="__('word.action')" />
                            <a href="{{ route('payroll.add_all') }}"
                               class="w-full inline-block text-center mt-1 px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition">
                                {{ __('word.payroll_add_all') }}
                            </a>
                        </div>

                        {{-- Export CSV Button --}}
                        <div>
                            <x-input-label class="mb-1" :value="__('word.export') ?? 'تصدير'" />
                            <a href="{{ route('payroll.export_csv') }}"
                               class="w-full inline-block text-center mt-1 px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition">
                                <svg class="inline-block w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                {{ __('word.export_csv') ?? 'تصدير CSV' }}
                            </a>
                        </div>
                    </div>

                    {{-- Loading Indicator --}}
                    <div id="loading" class="hidden text-center py-4">
                        <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-gray-900"></div>
                        <p class="mt-2 text-gray-600">{{ __('word.loading') ?? 'Loading' }}...</p>
                    </div>

                    {{-- Table Container --}}
                    <div class="overflow-x-auto px-6">
                        <table class="table table-bordered w-full" id="employees-table">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="text-center p-3 w-12"></th>
                                    <th class="text-center p-3 cursor-pointer hover:bg-gray-100" data-sort="job_number">
                                        {{ __('word.card_id') }}
                                        <span class="sort-icon ml-1">⇅</span>
                                    </th>
                                    <th class="text-center p-3 cursor-pointer hover:bg-gray-100" data-sort="full_name">
                                        {{ __('word.full_name') }}
                                        <span class="sort-icon ml-1">⇅</span>
                                    </th>
                                    <th class="text-center p-3 cursor-pointer hover:bg-gray-100" data-sort="bank_account">
                                        {{ __('word.bank_account_id') }}
                                        <span class="sort-icon ml-1">⇅</span>
                                    </th>
                                    <th class="text-center p-3">{{ __('word.facility_name') }}</th>
                                    <th class="text-center p-3">{{ __('word.nominal_salary') }}</th>
                                    <th class="text-center p-3">{{ __('word.total_salary_amount') }}</th>
                                    <th class="text-center p-3">{{ __('word.action') }}</th>
                                    <th class="text-center p-3">{{ __('word.payroll_note') }}</th>
                                </tr>
                            </thead>
                            <tbody id="employees-tbody">
                                {{-- Data will be loaded via AJAX --}}
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination Info and Controls --}}
                    <div class="flex flex-col md:flex-row justify-between items-center px-6 py-4 bg-gray-50">
                        <div class="text-sm text-gray-700 mb-3 md:mb-0" id="pagination-info">
                            {{ __('word.showing') ?? 'Showing' }} <span id="from">0</span> {{ __('word.to') ?? 'to' }} <span id="to">0</span> {{ __('word.of') ?? 'of' }} <span id="total">0</span> {{ __('word.entries') ?? 'entries' }}
                        </div>
                        <div class="flex gap-2" id="pagination-controls">
                            {{-- Pagination buttons will be generated here --}}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .sort-icon {
            display: inline-block;
            opacity: 0.3;
            transition: opacity 0.2s;
        }
        th[data-sort]:hover .sort-icon {
            opacity: 0.7;
        }
        th[data-sort].active .sort-icon {
            opacity: 1;
        }
        th[data-sort].asc .sort-icon::before {
            content: '↑';
        }
        th[data-sort].desc .sort-icon::before {
            content: '↓';
        }
        .page-btn {
            padding: 0.5rem 0.75rem;
            border: 1px solid #d1d5db;
            background: white;
            border-radius: 0.375rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        .page-btn:hover {
            background: #f3f4f6;
        }
        .page-btn.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }
        .page-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        #employees-tbody tr {
            transition: background-color 0.2s;
        }
        #employees-tbody tr:hover {
            background-color: #f9fafb;
        }
    </style>

    <script>
        class EmployeeList {
            constructor() {
                this.currentPage = 1;
                this.perPage = 25;
                this.sortField = 'full_name';
                this.sortDirection = 'asc';
                this.search = '';
                this.facilityId = '';
                this.debounceTimer = null;
                this.init();
            }

            init() {
                // Event listeners
                document.getElementById('search').addEventListener('input', (e) => {
                    clearTimeout(this.debounceTimer);
                    this.debounceTimer = setTimeout(() => {
                        this.search = e.target.value;
                        this.currentPage = 1;
                        this.loadData();
                    }, 500);
                });

                document.getElementById('facility_id').addEventListener('change', (e) => {
                    this.facilityId = e.target.value;
                    this.currentPage = 1;
                    this.loadData();
                });

                document.getElementById('per_page').addEventListener('change', (e) => {
                    this.perPage = parseInt(e.target.value);
                    this.currentPage = 1;
                    this.loadData();
                });

                // Sortable columns
                document.querySelectorAll('th[data-sort]').forEach(th => {
                    th.addEventListener('click', () => {
                        const field = th.dataset.sort;
                        if (this.sortField === field) {
                            this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
                        } else {
                            this.sortField = field;
                            this.sortDirection = 'asc';
                        }
                        this.updateSortIcons();
                        this.loadData();
                    });
                });

                // Initial load
                this.loadData();
            }

            updateSortIcons() {
                document.querySelectorAll('th[data-sort]').forEach(th => {
                    th.classList.remove('active', 'asc', 'desc');
                    th.querySelector('.sort-icon').textContent = '⇅';
                });
                const activeTh = document.querySelector(`th[data-sort="${this.sortField}"]`);
                if (activeTh) {
                    activeTh.classList.add('active', this.sortDirection);
                }
            }

            async loadData() {
                const loading = document.getElementById('loading');
                const tbody = document.getElementById('employees-tbody');

                loading.classList.remove('hidden');
                tbody.innerHTML = '';

                try {
                    const params = new URLSearchParams({
                        page: this.currentPage,
                        per_page: this.perPage,
                        sort_field: this.sortField,
                        sort_direction: this.sortDirection,
                        search: this.search,
                        facility_id: this.facilityId
                    });

                    const response = await fetch(`{{ route('payroll.employees_list') }}?${params}`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    });

                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }

                    const data = await response.json();
                    this.renderTable(data.data);
                    this.renderPagination(data.pagination);
                } catch (error) {
                    console.error('Error loading data:', error);
                    tbody.innerHTML = '<tr><td colspan="9" class="text-center text-red-600 py-4">Error loading data. Please try again.</td></tr>';
                } finally {
                    loading.classList.add('hidden');
                }
            }

            renderTable(employees) {
                const tbody = document.getElementById('employees-tbody');

                if (employees.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-gray-500">{{ __("word.no_data") ?? "No data available" }}</td></tr>';
                    return;
                }

                tbody.innerHTML = employees.map((employee, index) => `
                    <tr class="border-b">
                        <td class="text-center p-3">${employee.color_html}</td>
                        <td class="text-center p-3">${employee.job_number || ''}</td>
                        <td class="text-center p-3 font-medium text-gray-700">${employee.full_name || ''}</td>
                        <td class="text-center p-3">${employee.bank_account || ''}</td>
                        <td class="text-center p-3 font-medium text-gray-700">${employee.facility_name}</td>
                        <td class="text-center p-3">${this.formatNumber(employee.nominal_salary)}</td>
                        <td class="text-center p-3">${this.formatNumber(employee.total_salary)}</td>
                        <td class="text-center p-3">${employee.action_html}</td>
                        <td class="text-center p-3 text-sm">${employee.note_html}</td>
                    </tr>
                `).join('');
            }

            renderPagination(pagination) {
                document.getElementById('from').textContent = pagination.from || 0;
                document.getElementById('to').textContent = pagination.to || 0;
                document.getElementById('total').textContent = pagination.total || 0;

                const controls = document.getElementById('pagination-controls');
                const lastPage = pagination.last_page || 1;
                const currentPage = pagination.current_page || 1;

                let html = '';

                // Previous button
                html += `<button class="page-btn" ${currentPage === 1 ? 'disabled' : ''} onclick="employeeList.goToPage(${currentPage - 1})">‹</button>`;

                // Page numbers
                const maxButtons = 5;
                let startPage = Math.max(1, currentPage - Math.floor(maxButtons / 2));
                let endPage = Math.min(lastPage, startPage + maxButtons - 1);

                if (endPage - startPage < maxButtons - 1) {
                    startPage = Math.max(1, endPage - maxButtons + 1);
                }

                if (startPage > 1) {
                    html += `<button class="page-btn" onclick="employeeList.goToPage(1)">1</button>`;
                    if (startPage > 2) {
                        html += `<span class="px-2">...</span>`;
                    }
                }

                for (let i = startPage; i <= endPage; i++) {
                    html += `<button class="page-btn ${i === currentPage ? 'active' : ''}" onclick="employeeList.goToPage(${i})">${i}</button>`;
                }

                if (endPage < lastPage) {
                    if (endPage < lastPage - 1) {
                        html += `<span class="px-2">...</span>`;
                    }
                    html += `<button class="page-btn" onclick="employeeList.goToPage(${lastPage})">${lastPage}</button>`;
                }

                // Next button
                html += `<button class="page-btn" ${currentPage === lastPage ? 'disabled' : ''} onclick="employeeList.goToPage(${currentPage + 1})">›</button>`;

                controls.innerHTML = html;
            }

            goToPage(page) {
                this.currentPage = page;
                this.loadData();
            }

            formatNumber(num) {
                if (!num) return '0';
                return new Intl.NumberFormat().format(num);
            }
        }

        // Initialize on page load
        let employeeList;
        document.addEventListener('DOMContentLoaded', () => {
            employeeList = new EmployeeList();
        });
    </script>
</x-app-layout>
