<?php

namespace App\Models\Hr;

use Illuminate\Database\Eloquent\Model;

/**
 * قيمة من الواجهة تكتب فوق مفتاح بـ config/hr.php. القراءة والكتابة عبر App\Services\Hr\HrSettings.
 */
class HrSetting extends Model
{
    protected $table = 'hr_settings';

    protected $fillable = ['key', 'value', 'updated_by'];

    protected $casts = ['value' => 'json'];
}
