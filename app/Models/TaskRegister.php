<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaskRegister extends Model
{
    //
    public $table = 'task_registers';
    protected $fillable = ['call_id', 'support_user_id', 'category_id', 'remarks', 'engineer_remarks', 'status', 'priority_status', 
    'call_generated_at', 'call_attended_at', 'call_closed_at'];
    
    protected $casts = [
        'call_generated_at' => 'datetime',
        'call_attended_at'  => 'datetime',
        'call_closed_at'    => 'datetime',
    ];

   
    public function supportUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'support_user_id');                      
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(IssueCategory::class, 'category_id');                          
    }

}
