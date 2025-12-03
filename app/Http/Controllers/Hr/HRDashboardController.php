<?php

namespace App\Http\Controllers\HR;

use App\Http\Controllers\Controller;

class HRDashboardController extends Controller
{
    public function index()
    {
        // لو حبيت تضيف إحصائيات لاحقاً، تقدر ترجعها هنا إلى الواجهة
        return view('hr.dashboard');
    }
}
