<?php

namespace App\Models\Basic\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gender extends Model
{
    use HasFactory;

    // المعرّفات حسب ترتيب Gender_Seeder
    public const UNSPECIFIED = 1;
    public const MALE = 2;
    public const FEMALE = 3;

    protected $table = 'gender';
    protected $fillable = [
        'gender',
    ];
}
