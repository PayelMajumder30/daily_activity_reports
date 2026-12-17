<?php

namespace App\Exports;

use App\Models\IncidentIssueRegister;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;


class IncidentIssueRegisterExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $status;
    protected $filters;

    public function __construct($status, $filters = [])
    {
        $this->status = $status;
        $this->filters = $filters;
    }

    public function query()
    {
        $query = IncidentIssueRegister::with([
            'assetIssueRegister.custodian',
            'assetIssueRegister.assetInventory.assetModel',
            'supportUser',
            'category'
        ])
        ->where('status', $this->status);

        // Filter by Custodian Name
        if (!empty($this->filters['custodian_name'])) {

            $custodianName = trim($this->filters['custodian_name']);

            $query->whereHas('assetIssueRegister.custodian', function ($q) use ($custodianName) {
                $q->where('custodian_name', 'like', '%' . $custodianName . '%');
            });
        }

        // Filter by Asset Model
        if (!empty($this->filters['asset_model'])) {

            $assetModel = trim($this->filters['asset_model']);

            $query->whereHas('assetIssueRegister.assetInventory.assetModel', function ($q) use ($assetModel) {
                $q->where('model_name', 'like', '%' . $assetModel . '%');
            });
        }

        // Filter by Asset Serial Number
        if (!empty($this->filters['serial_no'])) {

            $serialNo = trim($this->filters['serial_no']);

            $query->whereHas('assetIssueRegister.assetInventory', function ($q) use ($serialNo) {
                $q->where('serial_no', 'like', '%' . $serialNo . '%');
            });
        }

        return $query->orderBy('call_generated_at', 'desc');
    }

    public function headings(): array
    {
        return [
            'Sl No.',
            'Call ID',
            'Custodian Name',
            'Asset Tag No.',         
            'Asset Model',
            'Asset Serial No.',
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
            $incident->assetIssueRegister?->custodian?->custodian_name ?? '-',
            $incident->assetIssueRegister?->assetInventory?->tag_no ?? '-',           
            $incident->assetIssueRegister?->assetInventory?->assetModel?->model_name ?? '-',
            $incident->assetIssueRegister?->assetInventory?->serial_no ?? '-',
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
