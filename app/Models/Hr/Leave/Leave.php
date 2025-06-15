<?php

namespace App\Models\Hr\Leave;

use App\Models\Managment\Issued_Order;
use App\Models\Basic\Employee\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Leave extends Model
{
    use HasFactory;
    protected $table = 'leaves';

    public function issued_order(): MorphOne
    {
        return $this->morphOne(Issued_Order::class, 'issued_orderable');
    }

    public function get_employee()
    {
        return $this->hasone(Employee::class, 'id', 'employee_id');
    }

    protected $fillable = [
        'department_id',
        'main_facility_id',
        'sub_facility_id',
        'order_type_id',
        'order_text',
        'employee_id',
        'employee_facility_id',
    ];
}
