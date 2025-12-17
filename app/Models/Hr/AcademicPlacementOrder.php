<?php

namespace App\Models\HR;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicPlacementOrder extends Model
{
    use HasFactory;

    protected $table = 'academic_placement_orders';

    protected $fillable = [
        'placement_type',
        'status',
        'protocol_number',
        'protocol_date',
        'protocol_by',
        'decision_number',
        'decision_date',
        'decision_by',
        'administrative_order_number',
        'administrative_order_date',
        'issued_by',
        'execution_date',
        'executed_by',
        'employee_count',
        'created_date',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'protocol_date' => 'date',
        'decision_date' => 'date',
        'administrative_order_date' => 'date',
        'execution_date' => 'date',
        'created_date' => 'date',
    ];

    // ========== Relationships ==========

    public function details()
    {
        return $this->hasMany(AcademicPlacementOrderDetail::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function protocolCreator()
    {
        return $this->belongsTo(User::class, 'protocol_by');
    }

    public function decisionCreator()
    {
        return $this->belongsTo(User::class, 'decision_by');
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function executor()
    {
        return $this->belongsTo(User::class, 'executed_by');
    }

    // ========== Status Check Methods ==========

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isPendingProtocol(): bool
    {
        return $this->status === 'pending_protocol';
    }

    public function hasProtocol(): bool
    {
        return !empty($this->protocol_number);
    }

    public function isPendingDecision(): bool
    {
        return $this->status === 'pending_decision';
    }

    public function hasDecision(): bool
    {
        return !empty($this->decision_number);
    }

    public function isPendingOrder(): bool
    {
        return $this->status === 'pending_order';
    }

    public function isIssued(): bool
    {
        return $this->status === 'issued';
    }

    public function isExecuted(): bool
    {
        return $this->status === 'executed';
    }

    // ========== Scopes ==========

    public function scopeDrafts($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeIssued($query)
    {
        return $query->where('status', 'issued');
    }

    public function scopeExecuted($query)
    {
        return $query->where('status', 'executed');
    }

    public function scopeHigherOnly($query)
    {
        return $query->where('placement_type', 'higher_only');
    }

    public function scopeAll($query)
    {
        return $query->where('placement_type', 'all');
    }
}
