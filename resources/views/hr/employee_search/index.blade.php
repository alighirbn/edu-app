<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('البحث عن موظف') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <div class="mb-4">
                <x-hr-dashboard-button />
            </div>

            <!-- مربع البحث -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="mb-4">
                        <label for="employee-search" class="block text-sm font-medium text-gray-700 mb-2">
                            ابحث باسم الموظف، الرقم الوظيفي، أو الرقم الوطني
                        </label>
                        <input type="text" id="employee-search"
                            class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
                            placeholder="اكتب اسم الموظف أو رقمه الوظيفي..." autocomplete="off">
                    </div>

                    <!-- نتائج البحث -->
                    <div id="search-results" class="hidden mt-4">
                        <div class="border rounded-md max-h-96 overflow-y-auto">
                            <div id="results-container"></div>
                        </div>
                    </div>

                    <!-- حالة التحميل -->
                    <div id="loading-state" class="hidden mt-4 text-center text-gray-500">
                        <svg class="animate-spin h-5 w-5 inline" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        <span class="mr-2">جاري البحث...</span>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('employee-search');
            const resultsContainer = document.getElementById('results-container');
            const searchResults = document.getElementById('search-results');
            const loadingState = document.getElementById('loading-state');
            let searchTimeout;

            searchInput.addEventListener('input', function() {
                const query = this.value.trim();

                clearTimeout(searchTimeout);

                if (query.length < 2) {
                    searchResults.classList.add('hidden');
                    loadingState.classList.add('hidden');
                    return;
                }

                // إظهار حالة التحميل
                loadingState.classList.remove('hidden');
                searchResults.classList.add('hidden');

                searchTimeout = setTimeout(() => {
                    fetch(`/hr/employee-details/search?q=${encodeURIComponent(query)}`)
                        .then(response => response.json())
                        .then(data => {
                            loadingState.classList.add('hidden');

                            if (data.length === 0) {
                                resultsContainer.innerHTML = `
                                    <div class="p-4 text-center text-gray-500">
                                        لا توجد نتائج
                                    </div>
                                `;
                            } else {
                                resultsContainer.innerHTML = data.map(employee => `
                                    <a href="/hr/employee-details/${employee.id}" 
                                       class="block p-4 hover:bg-gray-50 border-b last:border-b-0">
                                        <div class="flex items-center justify-between">
                                            <div class="flex-1">
                                                <div class="font-semibold text-gray-900">${employee.full_name}</div>
                                                <div class="text-sm text-gray-600 mt-1">
                                                    <span class="inline-block ml-4">
                                                        <span class="text-gray-500">رقم الوظيفة:</span> ${employee.job_number}
                                                    </span>
                                                    <span class="inline-block ml-4">
                                                        <span class="text-gray-500">المسمى:</span> ${employee.job_title || 'غير محدد'}
                                                    </span>
                                                </div>
                                                <div class="text-sm text-gray-500 mt-1">
                                                    ${employee.job_grade || 'غير محدد'} - ${employee.career_stage || 'غير محدد'}
                                                    ${employee.facility ? ' | ' + employee.facility : ''}
                                                </div>
                                            </div>
                                            <div>
                                                <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                                </svg>
                                            </div>
                                        </div>
                                    </a>
                                `).join('');
                            }

                            searchResults.classList.remove('hidden');
                        })
                        .catch(error => {
                            console.error('خطأ في البحث:', error);
                            loadingState.classList.add('hidden');
                            resultsContainer.innerHTML = `
                                <div class="p-4 text-center text-red-500">
                                    حدث خطأ أثناء البحث
                                </div>
                            `;
                            searchResults.classList.remove('hidden');
                        });
                }, 300);
            });

            // إخفاء النتائج عند النقر خارجها
            document.addEventListener('click', function(event) {
                if (!searchInput.contains(event.target) && !searchResults.contains(event.target)) {
                    searchResults.classList.add('hidden');
                }
            });
        });
    </script>

</x-app-layout>
