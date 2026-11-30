<?php

namespace App\Exports;

use App\Models\IncidentIssueRegister;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class IncidentIssueRegisterExport implements
    FromQuery,
    WithHeadings,
    WithMapping,
    ShouldAutoSize
{
    protected $status;

    public function __construct($status)
    {
        $this->status = $status;
    }

    public function query()
    {
        return IncidentIssueRegister::with([
            'assetIssueRegister.assetInventory',
            'supportUser',
            'category'
        ])
        ->where('status', $this->status)
        ->orderBy('call_generated_at', 'desc');
    }

    public function headings(): array
    {
        return [
            'Sl No.',
            'Call ID',
            'Asset Tag No.',
            'Issue Category',
            'Assigned Engineer',
            'Priority',
            'Original Call Remarks',
            'Engineer Remarks',
            'Status',
            'Call Generated At',
            'Call Attended At',
            'Call Closed At',
        ];
    }

    public function map($incident): array
    {
        static $sl = 0;

        $sl++;

        return [
            $sl,
            $incident->call_id,
            $incident->assetIssueRegister?->assetInventory?->tag_no ?? '-',
            $incident->category?->title ?? '-',
            $incident->supportUser?->name ?? '-',
            $incident->priority_status ?? '-',
            $incident->remarks ?? '-',
            $incident->engineer_remarks ?? '-',
            $incident->status,
            $incident->call_generated_at?->format('d-m-Y h:i A') ?? '-',
            $incident->call_attended_at?->format('d-m-Y h:i A') ?? '-',
            $incident->call_closed_at?->format('d-m-Y h:i A') ?? '-',
        ];
    }
}