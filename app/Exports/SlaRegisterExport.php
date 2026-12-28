<?php

namespace App\Exports;

use App\Models\{IncidentIssueRegister, IncidentSlaRegister};
use App\Services\SlaCalculatorService;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class SlaRegisterExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $filters;

    public function __construct(array $filters = []){
        $this->filters = $filters;
    }

    public function query() {
        $query = IncidentIssueRegister::query()->with(['supportUser:id,name', 'category:id,title', 'slaRegister'])->where('status', 'Close');

        // Priority filter
        if(!empty($this->filters['priority'])) {
            $query->where('priority_status', $this->filters['priority']);
        }

        // Closing From Date
        if(!empty($this->filters['from_date'])) {
            $query->whereDate('call_closed_at', '>=', $this->filters['from_date']);
        }

        // Closing To Date
        if(!empty($this->filters['to_date'])) {
            $query->whereDate('call_closed_at', '<=', $this->filters['to_date']);
        }

        // Search filter
        if (!empty($this->filters['search'])) {
            $search = trim($this->filters['search']);

            $query->where(function ($q) use ($search) {
                $q->where('call_id', 'like', "%{$search}%")
                    ->orWhereHas('supportUser', function ($u) use ($search) {
                        $u->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('category', function ($c) use ($search) {
                        $c->where('title', 'like', "%{$search}%");
                    });
            });
        }

        // Response Time SLA Miss Filter
        if(isset($this->filters['response_sla_miss']) && $this->filters['response_sla_miss'] !== '') {
            $query->whereHas('slaRegister', function ($q) {
                $q->where('response_sla_miss', $this->filters['response_sla_miss'] == 'yes' ? 1 : 0);
            });
        }

        // Resolution Time SLA Miss Filter
        if(isset($this->filters['resolution_sla_miss']) && $this->filters['resolution_sla_miss'] !== '') {
            $query->whereHas('slaRegister', function ($q) {
                $q->where('resolution_sla_miss', $this->filters['resolution_sla_miss'] == 'yes' ? 1 : 0);
            });
        }

        return $query->latest('call_closed_at');
    }

    public function headings(): array {
        return ['Call ID', 'Assigned To',  'Category', 'Call Priority', 'Call Generation Time', 'Call Attend Time',
            'Call Closing Time', 'Remarks of Service Engineer', 'Response Time', 'Resolution Time',
            'Response Time SLA Miss', 'Resolution Time SLA Miss', 'Penalty Amount'];
    }

    public function map($row): array
    {
        $slaCalculator = app(SlaCalculatorService::class);

        return [
            $row->call_id,
            optional($row->supportUser)->name ?? '-',
            optional($row->category)->title ?? '-',
            $row->priority_status ?? '-',

            optional($row->call_generated_at)->format('d-m-Y h:i A') ?? '-',
            optional($row->call_attended_at)->format('d-m-Y h:i A') ?? '-',
            optional($row->call_closed_at)->format('d-m-Y h:i A') ?? '-',

            $row->engineer_remarks ?? '-',

            $slaCalculator->formatMinutes(
                $row->slaRegister?->response_time_minutes
            ),

            $slaCalculator->formatMinutes(
                $row->slaRegister?->resolution_time_minutes
            ),

            $row->slaRegister?->response_sla_miss ? 'Yes' : 'No',

            $row->slaRegister?->resolution_sla_miss ? 'Yes' : 'No',

            number_format(
                $row->slaRegister?->penalty_amount ?? 0,
                2,
                '.',
                ''
            ),
        ];
    }
}
