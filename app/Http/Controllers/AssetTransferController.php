<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\{AssetInventory, Custodian, AssetIssueRegister, AssetTransfer, AssetType, AssetModel, Discipline, DeptSection, AssetTransferHistory};

class AssetTransferController extends Controller
{
    //

    public function bulkTransfer()
    {
        $disciplines = Discipline::where('status', 1)->orderBy('name')->get();

        return view('asset-issue-register.bulk-transfer', compact('disciplines'));
    }

    public function bulkTransferCustodians(Request $request)
    {
        $search = $request->get('q');

        $query = Custodian::with(['designation'])
            ->where('status', 1);

        // Return selected custodian details
        if ($request->filled('id') && $request->get('details') == 1) {

            $custodian = Custodian::with('designation')->where('id', $request->id)->where('status', 1)->firstOrFail();      

            if (auth()->user()->role != 0) {

               $locationIds = permittedLocationIds()->toArray();

                if (!in_array($custodian->location_id, $locationIds)) {
                    abort(403, 'Unauthorized access.');
                }
            }

            return response()->json([
                'emp_id'        => $custodian->emp_id ?? '',
                'designation'   => $custodian->designation?->name ?? '',
            ]);
        }
        
        // Restrict non-management users to permitted locations
        if (auth()->user()->role != 0) {
            $locationIds = permittedLocationIds();

            $query->whereIn('location_id', $locationIds ?? []);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('custodian_name', 'like', "%{$search}%")
                ->orWhere('emp_id', 'like', "%{$search}%");
            });
        }

        $custodians = $query->orderBy('custodian_name')->limit(20)->get();

        return response()->json([
            'results' => $custodians->map(function ($custodian) {
                return [
                    'id'   => $custodian->id,
                    'text' => $custodian->custodian_name . ' - ' . ($custodian->emp_id ?? 'N/A'),
                ];
            })
        ]);
    }

    public function bulkTransferAssets($id)
    {
        $custodian = Custodian::where('id', $id)
            ->where('status', 1)
            ->firstOrFail();

        // Station permission
        if (auth()->user()->role != 0) {

            $locationIds = permittedLocationIds()->toArray();

            if (!in_array($custodian->location_id, $locationIds)) {
                abort(403, 'Unauthorized access.');
            }
        }

        $assets = AssetIssueRegister::with([
            'assetInventory.assetModel.assetType',
            'assetInventory.location',
            'assetInventory.station',
            'discipline',
            'deptSection',
        ])
        ->where('custodian_id', $custodian->id)
        ->where('issue_status', 'Issued')
        ->whereHas('assetInventory', function ($query) {
            $query->where('status', 1);
        })
        ->orderBy('id')
        ->get();

        return response()->json([
            'success' => true,

            'custodian' => [
                'id'   => $custodian->id,
                'name' => $custodian->custodian_name,
                'emp_id' => $custodian->emp_id,
            ],

            'assets' => $assets->map(function ($issue) {

                return [
                    'id'           => encryptId($issue->id),
                    'tag_no'       => $issue->assetInventory?->tag_no ?? '-',
                    'asset_type'   => $issue->assetInventory?->assetModel?->assetType?->name ?? '-',
                    'asset_model'  => $issue->assetInventory?->assetModel?->model_name ?? '-',
                    'serial_no'    => $issue->assetInventory?->serial_no ?? '-',
                    'department'   => $issue->discipline?->name ?? '-',
                    'section'      => $issue->deptSection?->section_name ?? '-',
                    'issued_date'  => $issue->issued_date?->format('d-m-Y') ?? '-',
                ];

            }),
        ]);
    }

    

    public function bulkTransferStore(Request $request)
    {
        // Basic validation
        $request->validate([
            'issue_ids'       => ['required', 'array', 'min:1'],
            'issue_ids.*'     => ['required', 'string'],
            'to_custodian_id' => ['required', 'exists:custodians,id'],
            'discipline_id'   => ['required', 'exists:disciplines,id'],
            'dept_section_id' => ['nullable', 'exists:dept_sections,id'],
            'transfer_date'   => ['required', 'date'],
            'remarks'         => ['nullable', 'string'],
        ], [
            'issue_ids.required'       => 'Please select at least one asset.',
            'issue_ids.min'            => 'Please select at least one asset.',
            'to_custodian_id.required' => 'Please select the new custodian.',
            'discipline_id.required'   => 'Please select the department.',
            'transfer_date.required'   => 'Transfer date is required.',
        ]);

        DB::beginTransaction();

        try {

            /*
            |--------------------------------------------------------------------------
            | 1. Decrypt and validate issue IDs
            |--------------------------------------------------------------------------
            */

            $issueIds = collect($request->issue_ids)
                ->map(function ($id) {
                    return decryptId($id);
                })
                ->unique()
                ->values();

            if ($issueIds->isEmpty()) {
                throw new \Exception('Please select at least one asset.');
            }

            /*
            |--------------------------------------------------------------------------
            | 2. Lock selected issue records
            |--------------------------------------------------------------------------
            */

            $issues = AssetIssueRegister::with([
                'assetInventory',
                'custodian'
            ])
                ->whereIn('id', $issueIds)
                ->where('issue_status', 'Issued')
                ->lockForUpdate()
                ->get();

            if ($issues->count() !== $issueIds->count()) {
                throw new \Exception(
                    'Some selected assets are no longer available for transfer. Please refresh and try again.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 3. All selected assets must belong to the same current custodian
            |--------------------------------------------------------------------------
            */

            $fromCustodianIds = $issues->pluck('custodian_id')->unique();

            if ($fromCustodianIds->count() !== 1) {
                throw new \Exception(
                    'Please select assets belonging to the same custodian.'
                );
            }

            $fromCustodian = $issues->first()->custodian;

            if (!$fromCustodian) {
                throw new \Exception('Existing custodian not found.');
            }

            /*
            |--------------------------------------------------------------------------
            | 4. Validate source location permission
            |--------------------------------------------------------------------------
            */

            if (auth()->user()->role != 0) {

                $locationIds = permittedLocationIds();

                if (!$locationIds->contains(function ($id) use ($fromCustodian) {
                    return (int) $id === (int) $fromCustodian->location_id;
                })) {
                    throw new \Exception(
                        'You do not have permission to transfer these assets.'
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 5. Validate new custodian
            |--------------------------------------------------------------------------
            */

            $toCustodian = Custodian::where('id', $request->to_custodian_id)
                ->where('status', 1)
                ->first();

            if (!$toCustodian) {
                throw new \Exception(
                    'Selected new custodian is inactive or invalid.'
                );
            }

            if ((int) $fromCustodian->id === (int) $toCustodian->id) {
                throw new \Exception(
                    'New custodian must be different from existing custodian.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 6. Validate destination location permission
            |--------------------------------------------------------------------------
            */

            if (auth()->user()->role != 0) {

                $locationIds = permittedLocationIds();

                if (!$locationIds->contains(function ($id) use ($toCustodian) {
                    return (int) $id === (int) $toCustodian->location_id;
                })) {
                    throw new \Exception(
                        'You do not have permission to transfer assets to this location.'
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 7. Validate department
            |--------------------------------------------------------------------------
            */

            $discipline = Discipline::where('id', $request->discipline_id)
                ->where('status', 1)
                ->first();

            if (!$discipline) {
                throw new \Exception(
                    'Selected department is inactive or invalid.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 8. Validate section
            |--------------------------------------------------------------------------
            */

            $deptSection = null;

            if ($request->filled('dept_section_id')) {

                $deptSection = DeptSection::where('id', $request->dept_section_id)
                    ->where('discipline_id', $request->discipline_id)
                    ->where('status', 1)
                    ->first();

                if (!$deptSection) {
                    throw new \Exception('Selected section is invalid.');
                }
            }

            /*
            |--------------------------------------------------------------------------
            | 9. Transfer each selected asset
            |--------------------------------------------------------------------------
            */

            foreach ($issues as $issue) {

                if (!$issue->assetInventory) {
                    throw new \Exception(
                        'Asset inventory record not found.'
                    );
                }

                // 1. Update old issue record
                $issue->update([
                    'issue_status'  => 'Transferred',
                    'transfer_date' => $request->transfer_date,
                    'remarks'       => $request->remarks,
                ]);

                // 2. Create new issue record for new custodian
                $newIssue = AssetIssueRegister::create([
                    'asset_inventory_id' => $issue->asset_inventory_id,
                    'custodian_id'       => $toCustodian->id,
                    'discipline_id'      => $request->discipline_id,
                    'dept_section_id'    => $deptSection?->id,
                    'user_type'          => $issue->user_type,
                    'operator_name'      => $issue->operator_name,
                    'issued_date'        => $request->transfer_date,
                    'returned_date'      => null,
                    'retained_date'      => null,
                    'transfer_date'      => null,
                    'issue_status'       => 'Issued',
                    'remarks'            => $request->remarks,
                ]);

                // 3. Save transfer history
                AssetTransferHistory::create([
                    'from_asset_issue_register_id' => $issue->id,
                    'to_asset_issue_register_id'   => $newIssue->id,
                    'transfer_date'                => $request->transfer_date,
                    'created_by'                   => auth()->id(),
                    'remarks'                      => $request->remarks,
                ]);

                // 4. Keep inventory assigned
                $issue->assetInventory->update([
                    'asset_status' => 'Assigned'
                ]);

                // 5. Event log
                eventLog(
                    'Transferred',
                    'Asset Issue Register',
                    'Asset ' . ($issue->assetInventory->tag_no ?? '-') .
                    ' transferred from ' . $fromCustodian->custodian_name .
                    ' to ' . $toCustodian->custodian_name .
                    ' by user ID: ' . auth()->id()
                );
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $issues->count() . ' asset(s) transferred successfully.'
            ]);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        }
    }

    public function bulkTransferSections(Request $request)
    {
        $request->validate([
            'discipline_id' => ['required', 'exists:disciplines,id'],
        ]);

        $sections = DeptSection::where('discipline_id', $request->discipline_id)
            ->where('status', 1)
            ->orderBy('section_name')
            ->get(['id', 'section_name']);

        return response()->json($sections);
    }
}
