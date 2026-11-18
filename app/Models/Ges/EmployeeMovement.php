<?php

namespace App\Models\Ges;

use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Facility\Facility;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * أمر نقل / تكليف / تنسيب.
 * المسار: issued → released (انفكاك) → commenced (مباشرة) → ended (انتهاء، للتكليف والتنسيب فقط).
 */
class EmployeeMovement extends Model
{
    protected $table = 'employee_movements';

    public const TYPES = [
        'transfer'   => 'نقل',
        'assignment' => 'تكليف',
        'placement'  => 'تنسيب',
    ];

    public const STATUSES = [
        'issued'    => 'صادر - بانتظار الانفكاك',
        'released'  => 'منفك - بانتظار المباشرة',
        'commenced' => 'باشر',
        'ended'     => 'منتهي',
        'cancelled' => 'ملغى',
    ];

    /** الحقل اللي يتحدّث على الموظف عند المباشرة */
    public const EMPLOYEE_FIELD = [
        'transfer'   => 'facility_id',
        'assignment' => 'facility_id_assignment',
        'placement'  => 'facility_id_placement',
    ];

    protected $fillable = [
        'employee_id', 'type', 'from_facility_id', 'to_facility_id',
        'order_number', 'order_date', 'expected_end_date', 'status',
        'release_date', 'release_order_number',
        'commencement_date', 'commencement_order_number',
        'end_date', 'end_order_number', 'cancellation_reason',
        'notes', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'order_date'        => 'date',
        'expected_end_date' => 'date',
        'release_date'      => 'date',
        'commencement_date' => 'date',
        'end_date'          => 'date',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function fromFacility()
    {
        return $this->belongsTo(Facility::class, 'from_facility_id');
    }

    public function toFacility()
    {
        return $this->belongsTo(Facility::class, 'to_facility_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** issued أو released: أمر ما اكتمل */
    public function scopeOpen($query)
    {
        return $query->whereIn('status', ['issued', 'released']);
    }

    public function scopeCommenced($query)
    {
        return $query->where('status', 'commenced');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function isTemporary(): bool
    {
        return $this->type !== 'transfer';
    }

    public function canRelease(): bool
    {
        return $this->status === 'issued';
    }

    public function canCommence(): bool
    {
        return $this->status === 'released';
    }

    public function canEnd(): bool
    {
        return $this->isTemporary() && $this->status === 'commenced';
    }

    public function canCancel(): bool
    {
        return in_array($this->status, ['issued', 'released'], true);
    }
}
