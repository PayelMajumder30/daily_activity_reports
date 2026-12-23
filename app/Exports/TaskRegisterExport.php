<?php

namespace App\Exports;

use App\Models\TaskRegister;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TaskRegisterExport implements FromCollection, WithHeadings, WithMapping
{
    protected string $status;
    protected int $rowNumber = 0;

    public function __construct(string $status)
    {
        $this->status = $status;
    }

    public function collection(): Collection
    {
        return TaskRegister::with(['supportUser', 'category'])
            ->where('status', $this->status)
            ->latest('id')
            ->get();
    }

    public function headings(): array
    {
        return [
            'Sl No',
            'Call ID',
            'Assigned To',
            'Category',
            'Call Priority',
            'Call Generation Time',
            'Call Attend Time',
            'Call Closing Time',
            'Task Details',
            'Remarks of Service Engineer',
            'Status',
        ];
    }

    public function map($task): array
    {
        $this->rowNumber++;

        return [
            $this->rowNumber,
            $task->call_id ?? '-',
            $task->supportUser?->name ?? 'N/A',
            $task->category?->title ?? 'N/A',
            $task->priority_status ?? 'Medium',
            $task->call_generated_at?->format('d-m-Y H:i:s') ?? '-',
            $task->call_attended_at?->format('d-m-Y H:i:s') ?? '-',
            $task->call_closed_at?->format('d-m-Y H:i:s') ?? '-',
            trim(strip_tags($task->remarks ?? '')) ?: '-',
            trim(strip_tags($task->engineer_remarks ?? '')) ?: 'N/A',
            $task->status ?? '-',
        ];
    }
}