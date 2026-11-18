<?php

namespace App\Models\Ges;

use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Facility\Facility;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * تكليف الموظف بالإدارة (مدير) أو معاون لمؤسسة.
 * المسار: issued → active (مباشرة) → ended. مدير فعّال واحد بكل مؤسسة.
 */
class EmployeePositionAssignment extends Model
{
    protected $table = 'employee_position_assignments';

    public const POSITIONS = [
        'manager'   => 'مدير (الإدارة)',
        'assistant' => 'معاون',
    ];

    public const STATUSES = [
        'issued'    => 'صادر - بانتظار المباشرة',
        'active'    => 'نافذ',
        'ended'     => 'منتهي',
        'cancelled' => 'ملغى',
    ];

    protected $fillable = [
        'employee_id', 'facility_id', 'position', 'assistant_title',
        'order_number', 'order_date', 'status',
        'commencement_date', 'end_date', 'end_order_number', 'end_reason',
        'notes', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'order_date'        => 'date',
        'commencement_date' => 'date',
        'end_date'          => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function facility()
    {
        return $this->belongsTo(Facility::class, 'facility_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /** صادر أو نافذ */
    public function scopeCurrent($query)
    {
        return $query->whereIn('status', ['issued', 'active']);
    }

    public function getPositionLabelAttribute(): string
    {
        if ($this->position === 'assistant' && $this->assistant_title) {
            return $this->assistant_title;
        }
        return self::POSITIONS[$this->position] ?? $this->position;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
