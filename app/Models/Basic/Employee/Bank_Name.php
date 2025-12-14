<?php

namespace App\Models\Basic\Employee;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bank_Name extends Model
{
    use HasFactory;

    protected $table = 'bank_name';

    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
    ];

    public function employees()
    {
        return $this->hasMany(Employee::class, 'bank_name_id');
    }
}
