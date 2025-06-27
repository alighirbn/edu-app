<?php

namespace App\Models\Basic\Employee;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    protected $fillable = [
        'employee_id',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
        'description',
        'user_id_create'
    ];
}
