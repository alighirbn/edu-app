<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenaltyType extends Model
{
    use HasFactory;

    protected $fillable = [
        'penalty_name',
        'delay_months',
        'affects_allowance',
        'affects_promotion',
        'description',
    ];

    protected $casts = [
        'delay_months' => 'integer',
        'affects_allowance' => 'boolean',
        'affects_promotion' => 'boolean',
    ];

    /**
     * العقوبات المطبقة
     */
    public function employeePenalties(): HasMany
    {
        return $this->hasMany(EmployeePenalty::class);
    }
}
