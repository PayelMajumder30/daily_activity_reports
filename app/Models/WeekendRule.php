<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeekendRule extends Model
{
    //
    public $table = 'weekend_rules';
    protected $fillable = ['day_of_week','day_name', 'is_weekend'];

    protected $casts = [
        'day_of_week' => 'integer',
        'is_weekend'  => 'boolean',
    ];
}
