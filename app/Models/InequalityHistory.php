<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InequalityHistory extends Model
{
    protected $fillable = [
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
}
