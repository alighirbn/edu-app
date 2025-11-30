<?php

namespace App\Models\HR;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppreciationLetterCriterion extends Model
{
    use HasFactory;

    protected $fillable = [
        'appreciation_letter_id',
        'criterion_type',
        'criterion_value',
    ];

    /**
     * كتاب الشكر
     */
    public function appreciationLetter(): BelongsTo
    {
        return $this->belongsTo(AppreciationLetter::class);
    }
}
