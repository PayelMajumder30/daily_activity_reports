<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentSlaRegister extends Model
{
    //
    public $table = 'incident_sla_registers';
    protected $fillable = ['incident_issue_register_id', 'response_time_minutes', 'resolution_time_minutes', 'response_sla_miss', 
                            'resolution_sla_miss', 'response_penalty_amount', 'resolution_penalty_amount', 'calculated_at'];

    protected $casts = [
        'response_sla_miss'     => 'boolean',
        'resolution_sla_miss'   => 'boolean',
        'calculated_at'         => 'datetime',
    ];

    public function incident() {
        return $this->belongsTo(IncidentIssueRegister::class, 'incident_issue_register_id');       
    }
}
