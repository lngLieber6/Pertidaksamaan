<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InequalityHistory extends Model
{
    protected $fillable = [
        'user_id',
        'mode',
        'type',
        'a',
        'b',
        'operator',
        'c',
        'expression',
        'raw_expression',
        'interval_notation',
        'set_notation',
        'special_case',
    ];

    protected $casts = [
        'a' => 'float',
        'b' => 'float',
        'c' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
