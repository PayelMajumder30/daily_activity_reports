<?php

namespace App\Exports;

use App\Models\AssetIssueRegister;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Illuminate\Http\Request;

class AssetIssueRegisterExport implements FromCollection, WithHeadings, ShouldAutoSize
{
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function collection()
    {
        $request = $this->request;

        $query = AssetIssueRegister::with([
            'assetInventory.assetModel.assetType',
            'assetInventory.location',
            'custodian.designation',
            'custodian.discipline',
            'custodian.section',
            'discipline',
            'deptSection'
        ]);

        /*
        |--------------------------------------------------------------------------
        | Call Coordinator Location / Station Permission
        |--------------------------------------------------------------------------
        */

        if (auth()->user()->role == 1) {

            $permittedStations = permittedStationIds();
            $query->whereHas('assetInventory', function ($q) use ($permittedStations) {
                $q->whereIn('station_id', $permittedStations);
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Employee ID
        |--------------------------------------------------------------------------
        */

        if ($request->filled('emp_id')) {
            $query->whereHas('custodian', function ($q) use ($request) {
                $q->where(
                    'emp_id',
                    'LIKE',
                    '%' . $request->emp_id . '%'
                );
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Custodian Name
        |--------------------------------------------------------------------------
        */

        if ($request->filled('custodian_name')) {
            $query->whereHas('custodian', function ($q) use ($request) {
                $q->where(
                    'custodian_name',
                    'LIKE',
                    '%' . $request->custodian_name . '%'
                );
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Asset Tag
        |--------------------------------------------------------------------------
        */

        if ($request->filled('tag_no')) {
            $query->whereHas('assetInventory', function ($q) use ($request) {
                $q->where(
                    'tag_no',
                    'LIKE',
                    '%' . $request->tag_no . '%'
                );
            });
        }

        /*
        |--------------------------------------------------------------------------
        | Decrypt Asset Type ID
        |--------------------------------------------------------------------------
        */

        $assetTypeId = null;

        if ($request->filled('asset_type')) {
            try {
                $assetTypeId = decryptId($request->asset_type);
            } catch (\Exception $e) {
                $assetTypeId = null;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Asset Type Filter
        |--------------------------------------------------------------------------
        */

        if ($assetTypeId) {
            $query->whereHas(
                'assetInventory.assetModel.assetType',
                function ($q) use ($assetTypeId) {
                    $q->where('id', $assetTypeId);
                }
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Decrypt Asset Model ID
        |--------------------------------------------------------------------------
        */

        $assetModelId = null;

        if ($request->filled('asset_model')) {
            try {
                $assetModelId = decryptId($request->asset_model);
            } catch (\Exception $e) {
                $assetModelId = null;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Asset Model Filter
        |--------------------------------------------------------------------------
        */

        if ($assetModelId) {
            $query->whereHas(
                'assetInventory.assetModel',
                function ($q) use ($assetModelId) {
                    $q->where('id', $assetModelId);
                }
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Issue Status
        |--------------------------------------------------------------------------
        */

        if ($request->filled('issue_status')) {
            $query->where(
                'issue_status',
                $request->issue_status
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Decrypt Asset Department ID
        |--------------------------------------------------------------------------
        */

        $disciplineId = null;

        if ($request->filled('discipline_id')) {
            try {
                $disciplineId = decryptId($request->discipline_id);
                $query->where('discipline_id', $disciplineId);
            } catch (\Exception $e) {
                $query->whereRaw('1 = 0');
                $disciplineId = null;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Asset Section Filter
        |--------------------------------------------------------------------------
        */

        if ($request->filled('dept_section_id')) {
            try {
                $sectionId = decryptId($request->dept_section_id);
                $query->where('dept_section_id', $sectionId);

                // Optional guard: if a department is also selected, ensure the section belongs to it
                if ($disciplineId) {
                    $query->whereHas('deptSection', function ($q) use ($disciplineId) {
                        $q->where('discipline_id', $disciplineId);
                    });
                }
            } catch (\Exception $e) {
                $query->whereRaw('1 = 0');
            }
        }

        return $query->latest()->get()->map(function ($issue) {
            return [
                'Tag No.'       => $issue->assetInventory->tag_no ?? 'N/A',
                'Asset Type'    => ucwords($issue->assetInventory->assetModel->assetType->name ?? 'N/A'),
                'Asset Model'   => $issue->assetInventory->assetModel->model_name ?? 'N/A',  
                
                 // Asset Department and Section
                'Asset Department'  => ucwords($issue->discipline->name ?? 'N/A'),
                'Asset Section' => ucwords($issue->deptSection->section_name ?? 'N/A'),

                'Custodian'     => ucwords($issue->custodian->custodian_name ?? 'N/A'),                                          
                'Employee ID'   => $issue->custodian->emp_id ?? 'N/A',
                'Department'    => ucwords($issue->custodian->discipline->name ?? 'N/A'),                                           
                'Section'       => ucwords($issue->custodian->section->name ?? 'N/A'),                                          
                'Designation'   => ucwords($issue->custodian->designation->name ?? 'N/A'),                                           
                'User Type'     => ucfirst($issue->user_type ?? 'N/A'),                                           
                'Operator Name' => ucfirst($issue->operator_name ?? 'N/A'),                                           
                'Issued Date'   => $issue->issued_date ? $issue->issued_date->format('d-m-Y') : 'N/A',                                                                            
                'Transfer Date' => $issue->transfer_date ? $issue->transfer_date->format('d-m-Y') : '-',                                                
                'Returned Date' => $issue->returned_date ? $issue->returned_date->format('d-m-Y') : '-',                                              
                'Retained Date' => $issue->retained_date ? $issue->retained_date->format('d-m-Y') : '-',                                               
                'Status'        => $issue->issue_status ?? 'N/A',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Tag No.',
            'Asset Type',
            'Asset Model',
            'Asset Department',
            'Asset Section',
            'Custodian',
            'Employee ID',
            'Department',
            'Section',
            'Designation',
            'User Type',
            'Operator Name',
            'Issued Date',
            'Transfer Date',
            'Returned Date',
            'Retained Date',
            'Status',
        ];
    }
}