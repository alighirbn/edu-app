<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Employee;
use App\Models\Hr\Leave\Leave;
use App\Models\Managment\Issued_Order;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class LeaveController extends Controller
{
    public function create()
    {
        $start = now();
        $employee = Employee::with('get_work_address')->first();

        $leave = new Leave([
            'department_id' => 1,
            'main_facility_id' => 1,
            'sub_facility_id' => 2,
            'order_type_id' => 1,
            'order_text' => $employee->full_name,
            'employee_id' => $employee->id,
            'employee_facility_id' => $employee->get_work_address->id,
        ]);

        $leave->save();

        $issued_order = new Issued_Order([
            'url_address' => 2,
            'department_id' => 1,
            'main_facility_id' => 1,
            'sub_facility_id' => 2,
            'issued_facility_id' => 3,
            'order_number' => '1234',
            'order_date' => now(),
        ]);
        $leave->issued_order()->save($issued_order);

        return now()->diffInMilliseconds($start);
    }

    public function view()
    {

        // dd(Issued_Order::with('issued_orderable')
        //         ->whereHasMorph('issued_orderable', [Leave::class], function ($query) {
        //             $query->where('employee_id', 10);
        //         })->or->get());

        // dd(Issued_Order::with('issued_orderable')
        //          ->whereMorphRelation('issued_orderable', Leave::class, 'get_employee.id', '10')->get());

        // $issued_order = Issued_Order::query()
        //     ->with(['issued_orderable' => function (MorphTo $morphTo) {
        //         $morphTo->morphWith([
        //             Leave::class => ['get_employee'],
        //         ]);
        //     }])->get();

        // dd($issued_order);

        dd(Issued_Order::query()
                ->with(['issued_orderable' => function (MorphTo $morphTo) {
                    $morphTo->morphWith([
                        Leave::class => ['get_employee'],
                    ]);
                }])
                ->whereHasMorph('issued_orderable', Leave::class, function ($query) {
                    $query->whereHas('get_employee', function ($q) {
                        $q->where('id', 1); // Your Condition
                    });
                })->orwhereHasMorph('issued_orderable', Leave::class, function ($query) {
                $query->whereHas('get_employee', function ($q) {
                    $q->where('name', 'علي عمران موسى'); // Your Condition
                });
            })->get());

    }

    public function getIPAddress()
    {
        //whether ip is from the share internet
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        }
        //whether ip is from the proxy
        elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        }
        //whether ip is from the remote address
        else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        return $ip;
    }
}
