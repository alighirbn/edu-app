{{-- 
    هذا ملف View بديل مبسط بدون الاعتماد على Bootstrap
    يمكن استخدامه إذا كنت تريد تصميم بسيط
--}}

<!DOCTYPE html>
<html lang="ar" dir="rtl">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>مراقبة Jobs</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: #f5f5f5;
                padding: 20px;
            }

            .container {
                max-width: 1200px;
                margin: 0 auto;
            }

            .header {
                background: white;
                padding: 20px;
                border-radius: 8px;
                margin-bottom: 20px;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            }

            .header h1 {
                color: #333;
                margin-bottom: 10px;
            }

            .stats-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 20px;
                margin-bottom: 20px;
            }

            .stat-card {
                background: white;
                padding: 20px;
                border-radius: 8px;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
                border-right: 4px solid;
            }

            .stat-card.warning {
                border-right-color: #ff9800;
            }

            .stat-card.info {
                border-right-color: #2196F3;
            }

            .stat-card.danger {
                border-right-color: #f44336;
            }

            .stat-card.success {
                border-right-color: #4CAF50;
            }

            .stat-card h3 {
                font-size: 14px;
                color: #666;
                margin-bottom: 10px;
                text-transform: uppercase;
            }

            .stat-card .number {
                font-size: 32px;
                font-weight: bold;
                color: #333;
            }

            .card {
                background: white;
                padding: 20px;
                border-radius: 8px;
                margin-bottom: 20px;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            }

            .card-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 20px;
                padding-bottom: 15px;
                border-bottom: 2px solid #f0f0f0;
            }

            .card-header h2 {
                font-size: 18px;
                color: #333;
            }

            table {
                width: 100%;
                border-collapse: collapse;
            }

            table th,
            table td {
                padding: 12px;
                text-align: right;
                border-bottom: 1px solid #f0f0f0;
            }

            table th {
                background: #f9f9f9;
                font-weight: 600;
                color: #666;
                font-size: 14px;
            }

            table tr:hover {
                background: #fafafa;
            }

            .badge {
                display: inline-block;
                padding: 4px 12px;
                border-radius: 12px;
                font-size: 12px;
                font-weight: 600;
            }

            .badge-info {
                background: #e3f2fd;
                color: #1976d2;
            }

            .badge-danger {
                background: #ffebee;
                color: #c62828;
            }

            .badge-success {
                background: #e8f5e9;
                color: #2e7d32;
            }

            .btn {
                padding: 8px 16px;
                border: none;
                border-radius: 4px;
                cursor: pointer;
                font-size: 14px;
                text-decoration: none;
                display: inline-block;
            }

            .btn-primary {
                background: #2196F3;
                color: white;
            }

            .btn-danger {
                background: #f44336;
                color: white;
            }

            .btn-warning {
                background: #ff9800;
                color: white;
            }

            .btn-sm {
                padding: 4px 8px;
                font-size: 12px;
            }

            .btn:hover {
                opacity: 0.9;
            }

            .empty-state {
                text-align: center;
                padding: 40px;
                color: #999;
            }

            .empty-state svg {
                width: 64px;
                height: 64px;
                margin-bottom: 16px;
                opacity: 0.3;
            }

            @media (max-width: 768px) {
                .stats-grid {
                    grid-template-columns: 1fr;
                }

                table {
                    font-size: 12px;
                }

                table th,
                table td {
                    padding: 8px;
                }
            }
        </style>
    </head>

    <body>
        <div class="container">
            {{-- Header --}}
            <div class="header">
                <h1>مراقبة إعادة حساب الموظفين</h1>
                <p style="color: #666; margin-top: 10px;">
                    آخر تحديث: <span id="last-update">{{ now()->format('Y-m-d H:i:s') }}</span>
                </p>
            </div>

            {{-- Statistics --}}
            <div class="stats-grid">
                <div class="stat-card warning">
                    <h3>Jobs المعلقة</h3>
                    <div class="number" id="pending-jobs">{{ $stats['pending'] }}</div>
                </div>

                <div class="stat-card info">
                    <h3>قيد المعالجة</h3>
                    <div class="number" id="processing-jobs">{{ $stats['processing'] }}</div>
                </div>

                <div class="stat-card danger">
                    <h3>Jobs فاشلة</h3>
                    <div class="number" id="failed-jobs">{{ $stats['failed'] }}</div>
                </div>

                <div class="stat-card success">
                    <h3>تم التحديث مؤخراً</h3>
                    <div class="number" id="completed-recently">{{ $stats['completed_recently'] }}</div>
                    <p style="font-size: 12px; color: #666; margin-top: 5px;">
                        من أصل {{ number_format($stats['total_employees']) }} موظف
                    </p>
                </div>
            </div>

            {{-- Pending Jobs --}}
            <div class="card">
                <div class="card-header">
                    <h2>آخر Jobs المضافة</h2>
                    <button class="btn btn-primary btn-sm" onclick="refreshStats()">تحديث</button>
                </div>

                @if (count($recentJobs) > 0)
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>الاسم</th>
                                <th>Queue</th>
                                <th>المحاولات</th>
                                <th>التاريخ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentJobs as $job)
                                <tr>
                                    <td>{{ $job['id'] }}</td>
                                    <td>{{ $job['job_name'] }}</td>
                                    <td><span class="badge badge-info">{{ $job['queue'] }}</span></td>
                                    <td>{{ $job['attempts'] }}</td>
                                    <td>{{ $job['created_at'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="empty-state">
                        <p>لا توجد Jobs معلقة</p>
                    </div>
                @endif
            </div>

            {{-- Failed Jobs --}}
            <div class="card">
                <div class="card-header">
                    <h2>Jobs الفاشلة</h2>
                    @if ($stats['failed'] > 0)
                        <div>
                            <form method="POST" action="{{ route('hr.monitor.retry-all-failed') }}"
                                style="display: inline;">
                                @csrf
                                <button type="submit" class="btn btn-warning btn-sm">إعادة محاولة الكل</button>
                            </form>
                        </div>
                    @endif
                </div>

                @if (count($failedJobs) > 0)
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Queue</th>
                                <th>الخطأ</th>
                                <th>التاريخ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($failedJobs as $job)
                                <tr>
                                    <td>{{ $job['id'] }}</td>
                                    <td><span class="badge badge-danger">{{ $job['queue'] }}</span></td>
                                    <td>{{ Str::limit($job['exception'], 50) }}</td>
                                    <td>{{ $job['failed_at'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="empty-state">
                        <p>لا توجد Jobs فاشلة</p>
                    </div>
                @endif
            </div>
        </div>

        <script>
            function refreshStats() {
                fetch('{{ route('hr.monitor.live-stats') }}')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('pending-jobs').textContent = data.stats.pending;
                            document.getElementById('processing-jobs').textContent = data.stats.processing;
                            document.getElementById('failed-jobs').textContent = data.stats.failed;
                            document.getElementById('completed-recently').textContent = data.stats.completed_recently;
                            document.getElementById('last-update').textContent = data.timestamp;
                        }
                    });
            }

            // Auto refresh every 10 seconds
            setInterval(refreshStats, 10000);
        </script>
    </body>

</html>
