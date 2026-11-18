<?php

namespace App\Models\Financial;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payroll_Date extends Model
{
    use HasFactory;
    protected $table = 'payroll_date';

    public const STATUSES = ['active' => 'مفتوح', 'closed' => 'مغلق'];

    /** الشهر المالي الحالي = أحدث سنة/شهر (مو آخر سجل مضاف). */
    public static function current(): ?self
    {
        return static::query()
            ->orderByDesc('payroll_year')
            ->orderByDesc('payroll_month')
            ->orderByDesc('id')
            ->first();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function getLabelAttribute(): string
    {
        return sprintf('%d / %02d', $this->payroll_year, $this->payroll_month);
    }

    public function payrolls()
    {
        return $this->hasMany(Payroll::class, 'financial_month_id');
    }

    public function get_user_create()
    {
        return $this->hasone(User::class, 'id', 'user_id_create');
    }
    public function get_user_update()
    {
        return $this->hasone(User::class, 'id', 'user_id_update');
    }

    protected $fillable = [
        'payroll_year',
        'payroll_month',
        'url_address',
        'status',
        'user_id_create',
        'user_id_update',
    ];
}
