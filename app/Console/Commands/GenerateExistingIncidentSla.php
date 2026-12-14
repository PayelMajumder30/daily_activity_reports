<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\IncidentIssueRegister;
use App\Models\IncidentSlaRegister;
use App\Services\SlaCalculatorService;

class GenerateExistingIncidentSla extends Command
{
    protected $signature = 'sla:generate-existing';

    protected $description = 'Generate SLA records for existing closed incidents';

    public function handle(SlaCalculatorService $slaCalculator)
    {
        $this->info('Generating SLA records...');

        IncidentIssueRegister::where('status', 'Close')
            ->whereNotNull('call_generated_at')
            ->whereNotNull('call_closed_at')
            ->chunkById(100, function ($incidents) use ($slaCalculator) {

                foreach ($incidents as $incident) {

                    $sla = $slaCalculator->evaluate($incident);

                    IncidentSlaRegister::updateOrCreate(
                        [
                            'incident_issue_register_id' => $incident->id,
                        ],
                        [
                            'response_time_minutes'     => $sla['response_time_minutes'],
                            'resolution_time_minutes'   => $sla['resolution_time_minutes'],
                            'response_sla_miss'         => $sla['response_sla_miss'],
                            'resolution_sla_miss'       => $sla['resolution_sla_miss'],
                            'response_penalty_amount'   => $sla['response_penalty_amount'],
                            'resolution_penalty_amount' => $sla['resolution_penalty_amount'],
                            'calculated_at'             => now(),
                        ]
                    );
                }

                $this->info('Processed ' . $incidents->count() . ' incidents.');
            });

        $this->info('Existing incident SLA generation completed.');

        return Command::SUCCESS;
    }
}