<?php


use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{DashboardController, UploadController, ComplaintController, UploaderController, UserConfigurationController, ConfigureController, EventLogController,
                            SettingController, AssetInventoryController, IssueRegController, CustodianController, AssetIssueRegisterController, AssetRetainedController, UserPermissionController,
                            IncidentIssueRegisterController, AssetTransferController, TaskregisterController, DashboardCallIssueController, CalenderController, SlaRegisterController};
use App\Http\Controllers\Auth\ForgetPasswordController;

// Route::get('/', function () {
//     return view('welcome');
// });

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/forgot-password', function () {
    return view('auth.forgot-password');
})->middleware('guest')->name('password.request');

Route::post('/forgot-password/change', [ForgetPasswordController::class, 'update'])->middleware('throttle:5,1')->name('password.change');
    
Route::middleware(['auth', 'prevent-back-history', 'user.status'])->group(function() {

    // dashboard For management
    Route::middleware('role:0')->group(function(){
        // Route::get('/dashboard', [DashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/dashboard/pie_chart', [DashboardController::class, 'pieChartData'])->name('dashboard.pieChart');
        Route::get('/dashboard/bar_chart', [DashboardController::class, 'barpieChartData'])->name('dashboard.barChart');
        Route::get('/dashboard/status_details', [DashboardController::class, 'statusDetails'])->name('dashboard.statusDetails');
        Route::get('/total_complaints', [ComplaintController::class, 'index'])->name('complaints.index');
        Route::get('/complaints/search', [ComplaintController::class, 'search'])->name('complaints.search');
        Route::get('/complaints/export', [ComplaintController::class, 'export'])->name('complaints.export');    
        Route::post('/upload', [UploadController::class, 'store'])->name('upload.store');   

        // dashboard generated from incident issue register, task register
        Route::get('/call-issue-dashboard', [DashboardCallIssueController::class, 'index'])->name('call-issue.dashboard');
        Route::get('/call-issue-dashboard/details', [DashboardCallIssueController::class, 'details'])->name('call-issue.details');
        
        //User configuration
        Route::prefix('configure/user')->name('user-configuration.')->group(function () {
            Route::get('/', [UserConfigurationController::class,'index'])->name('index');
            Route::get('/create', [UserConfigurationController::class,'create'])->name('create');
            Route::post('/store', [UserConfigurationController::class,'store'])->name('store');
            Route::get('/edit/{id}', [UserConfigurationController::class,'edit'])->name('edit');
            Route::put('/update/{id}', [UserConfigurationController::class,'update'])->name('update');
            Route::delete('/delete/{id}', [UserConfigurationController::class,'destroy'])->name('destroy');
            Route::post('/status/{id}', [UserConfigurationController::class,'changeStatus'])->name('changeStatus');
            Route::get('/stations/{locationId}', [UserConfigurationController::class,'getStations'])->name('stations');
        });

        // Activity Configuration
        Route::prefix('configure/activity')->name('activity-configuration.')->group(function () {   
            Route::get('/', [ConfigureController::class,'index'])->name('index');
            Route::post('/store', [ConfigureController::class,'store'])->name('store');
            Route::get('/edit/{id}', [ConfigureController::class,'edit'])->name('edit');
            Route::put('/update/{id}', [ConfigureController::class,'update'])->name('update');
            Route::delete('/delete/{id}', [ConfigureController::class,'destroy'])->name('destroy');
            Route::post('/status/{id}', [ConfigureController::class,'changeStatus'])->name('changeStatus');
        });

        // Status Configuration
        Route::prefix('configure/status')->name('status-configuration.')->group(function () {   
            Route::get('/', [ConfigureController::class,'statusIndex'])->name('index');
            Route::post('/store', [ConfigureController::class,'statusStore'])->name('store');
            Route::get('/edit/{id}', [ConfigureController::class,'statusEdit'])->name('edit');
            Route::put('/update/{id}', [ConfigureController::class,'statusUpdate'])->name('update');
            Route::delete('/delete/{id}', [ConfigureController::class,'statusDestroy'])->name('destroy');
            Route::post('/status/{id}', [ConfigureController::class,'statusChange'])->name('statusChange');
        });

        // for audit trail
        Route::get('/audit-trail', [EventLogController::class, 'index'])->name('audit.trail');

        Route::prefix('user-location-permission')->name('user-location-permission.')->group(function() {
            Route::get('/', [UserPermissionController::class, 'index'])->name('index');
            Route::post('/', [UserPermissionController::class, 'store'])->name('store');
        });
        
    });

    //For Uploader and management both
    Route::prefix('upload_complaint')->name('uploader.')->group(function(){
        Route::get('/', [UploaderController::class,'index'])->name('index');
        Route::post('/preview', [UploaderController::class,'uploadPreview'])->name('preview');
        Route::post('/update/{id}',[UploaderController::class,'updateTemp'])->name('update');
        Route::post('/save',[UploaderController::class,'savePermanent'])->name('save');
        Route::delete('/delete/{upload_id}',[UploaderController::class,'deleteUpload'])->name('delete');
        Route::get('/download_template',[UploaderController::class,'downloadTemplate'])->name('downloadTemplate');
    });

    Route::middleware('role:0,1')->group(function(){
        // Asset Inventory
        // setting/Designation
        Route::prefix('setting/designation')->name('designation.')->group(function () {   
            Route::get('/', [SettingController::class,'desIndex'])->name('index');
            Route::post('/store', [SettingController::class,'desStore'])->name('store');
            Route::get('/edit/{id}', [SettingController::class,'desEdit'])->name('edit');
            Route::put('/update/{id}', [SettingController::class,'desUpdate'])->name('update');
            Route::post('/status/{id}', [SettingController::class,'desChangeStatus'])->name('changeStatus');
        });

        // setting/Discipline(department)
        Route::prefix('setting/department')->name('discipline.')->group(function () {   
            Route::get('/', [SettingController::class,'discIndex'])->name('index');
            Route::post('/store', [SettingController::class,'discStore'])->name('store');
            Route::get('/edit/{id}', [SettingController::class,'discEdit'])->name('edit');
            Route::put('/update/{id}', [SettingController::class,'discUpdate'])->name('update');
            Route::post('/status/{id}', [SettingController::class,'discChangeStatus'])->name('changeStatus');

            // section
            Route::prefix('sections')->name('sections.')->group(function() {
                Route::get('/{id}', [SettingController::class, 'sectionIndex'])->name('index');
                Route::post('/store/{id}', [SettingController::class, 'sectionStore'])->name('store');
                Route::get('/edit/{id}', [SettingController::class, 'sectionEdit'])->name('edit');
                Route::put('/update/{id}', [SettingController::class, 'sectionUpdate'])->name('update');       
                Route::post('/status/{id}', [SettingController::class, 'sectionStatus'])->name('status');
            });
        });

        // setting/Asset Type
        Route::prefix('setting/asset-type')->name('asset-type.')->group(function () {   
            Route::get('/', [SettingController::class,'assetIndex'])->name('index');
            Route::post('/store', [SettingController::class,'assetStore'])->name('store');
            Route::get('/edit/{id}', [SettingController::class,'assetEdit'])->name('edit');
            Route::put('/update/{id}', [SettingController::class,'assetUpdate'])->name('update');
            Route::post('/status/{id}', [SettingController::class,'assetChangeStatus'])->name('changeStatus');
        });

        // setting/asset model
        Route::prefix('setting/asset-model')->name('asset-model.')->group(function () {   
            Route::get('/', [SettingController::class,'assetModelIndex'])->name('index');
            Route::post('/store', [SettingController::class,'assetModelStore'])->name('store');
            Route::get('/edit/{id}', [SettingController::class,'assetModelEdit'])->name('edit');
            Route::put('/update/{id}', [SettingController::class,'assetModelUpdate'])->name('update');
            Route::post('/status/{id}', [SettingController::class,'assetModelChangeStatus'])->name('changeStatus');
        });

        // setting/Asset Tag no
        Route::prefix('setting/asset-tag')->name('asset-tag.')->group(function () {   
            Route::get('/', [SettingController::class,'tagIndex'])->name('index');
            Route::post('/store', [SettingController::class,'tagStore'])->name('store');
            Route::get('/edit/{id}', [SettingController::class,'tagEdit'])->name('edit');
            Route::put('/update/{id}', [SettingController::class,'tagUpdate'])->name('update');
            Route::post('/status/{id}', [SettingController::class,'tagChangeStatus'])->name('changeStatus');
        });

        // setting/location
        Route::prefix('setting/region')->name('location.')->group(function () {   
            Route::get('/', [SettingController::class,'locationIndex'])->name('index');
            Route::post('/store', [SettingController::class,'locationStore'])->name('store');
            Route::get('/edit/{id}', [SettingController::class,'locationEdit'])->name('edit');
            Route::put('/update/{id}', [SettingController::class,'locationUpdate'])->name('update');
            Route::post('/status/{id}', [SettingController::class,'locationChangeStatus'])->name('changeStatus');

            // airport/station
            Route::prefix('stations')->name('stations.')->group(function () {
                Route::get('/{id}', [SettingController::class, 'stationIndex'])->name('index');
                Route::post('/store/{id}', [SettingController::class, 'stationStore'])->name('store');
                Route::get('/edit/{id}', [SettingController::class, 'stationEdit'])->name('edit');
                Route::put('/update/{id}', [SettingController::class, 'stationUpdate'])->name('update');       
                Route::post('/status/{id}', [SettingController::class, 'stationStatus'])->name('status');
                Route::get('/by-location/{id}', [SettingController::class, 'stationsByLocation'])->name('byLocation');
            });       
        });

        // setting/issue category
        Route::prefix('setting/issue-category')->name('issue_category.')->group(function () {   
            Route::get('/', [SettingController::class,'catIndex'])->name('index');
            Route::post('/store', [SettingController::class,'catStore'])->name('store');
            Route::get('/edit/{id}', [SettingController::class,'catEdit'])->name('edit');
            Route::put('/update/{id}', [SettingController::class,'catUpdate'])->name('update');
            Route::post('/status/{id}', [SettingController::class,'catChangeStatus'])->name('changeStatus');
        });

        // setting/calendar
        Route::prefix('setting/calendar')->name('calendar.')->group(function () {
            Route::get('/', [CalenderController::class, 'index'])->name('index');
            Route::post('/weekends', [CalenderController::class, 'updateWeekends'])->name('weekendsUpdate');
            Route::post('/holidays', [CalenderController::class, 'storeHoliday'])->name('holidayStore');
            Route::put('/holidays/{holiday}', [CalenderController::class, 'updateHoliday'])->name('holidaysUpdate');
            Route::patch('/holidays/{holiday}/toggle', [CalenderController::class, 'toggleHoliday'])->name('holidaysToggle');       
        });
    });


    Route::middleware('role:0,1')->group(function(){
        // Custodian
        Route::prefix('custodian')->name('custodian.')->group(function() {
            Route::get('/', [CustodianController::class, 'index'])->name('index');
            Route::get('/create', [CustodianController::class, 'create'])->name('create');
            Route::post('/store', [CustodianController::class, 'store'])->name('store');  
            Route::get('/edit/{id}', [CustodianController::class,'edit'])->name('edit');
            Route::put('/update/{id}', [CustodianController::class,'update'])->name('update');
            Route::get('/sections/{id}', [CustodianController::class, 'sections'])->name('sections');    
            Route::post('/status/{id}', [CustodianController::class,'changeStatus'])->name('changeStatus');        
            Route::get('/stations/{locationId}', [CustodianController::class,'stationsByLocation'])->name('stationsByLocation');        
        });

        // asset inventory
        Route::prefix('asset-inventory')->name('asset-inventory.')->group(function() {
            Route::get('/', [AssetInventoryController::class, 'index'])->name('index');
            Route::get('/create', [AssetInventoryController::class, 'create'])->name('create');
            Route::post('/store', [AssetInventoryController::class, 'store'])->name('store');
            Route::get('/stations/{locationId}', [AssetInventoryController::class,'stationsByLocation'])->name('stationsByLocation'); 
            Route::get('/generate-preview', [AssetInventoryController::class, 'generatePreview'])->name('generatePreview');
            Route::get('/generate-tags/{location}/{station}/{assetType}/{quantity}',[AssetInventoryController::class, 'generateTags'])->name('generateTags');
            Route::get('/get-models/{type}', [AssetInventoryController::class,'getModels'])->name('getModels');   
            Route::get('/export', [AssetInventoryController::class, 'export'])->name('export');    
            Route::get('/excel-template', [AssetInventoryController::class, 'downloadTemplate'])->name('downloadTemplate');
            Route::post('/import-excel', [AssetInventoryController::class, 'importExcel'])->name('importExcel');    
            
            Route::post('/outstation', [AssetInventoryController::class, 'outstation'])->name('outstation');       
            Route::get('/outstation/stations/{location}', [AssetInventoryController::class, 'getOutstationStations'])->name('outstation.stations');
            Route::get('/outstation/details/{id}', [AssetInventoryController::class, 'getOutstationDetails'])->name('outstation.details');  
            Route::get('/outstation/history/{id}', [AssetInventoryController::class, 'outstationHistory'])->name('outstation.history');   
            Route::get('/outstation/history/{id}/export', [AssetInventoryController::class, 'exportOutstationHistory'])->name('outstation.history.export');  
            Route::get('/asset-history/{id}/', [AssetInventoryController::class, 'assetHistory'])->name('asset.history');  

            Route::get('/issue-history/export/{id}/', [AssetInventoryController::class, 'exportIssueHistory'])->name('asset.history.export');  
            Route::get('/repair-history/export/{id}/', [AssetInventoryController::class, 'exportRepairHistory'])->name('repair-history.export');  

            Route::post('/scrap/{id}', [AssetInventoryController::class, 'scrap'])->name('scrap'); 

            Route::get('repair/details/{id}', [AssetInventoryController::class, 'getRepairDetails'])->name('repair.details');  
            Route::post('repair/send', [AssetInventoryController::class, 'sendForRepair'])->name('repair.send');  
            Route::post('repair/return', [AssetInventoryController::class, 'returnFromRepair'])->name('repair.return');  
            Route::get('repair/history/{id}', [AssetInventoryController::class, 'repairHistory'])->name('repair.history');  

            Route::get('/replacement-details/{id}', [AssetInventoryController::class, 'replacementDetails'])->name('replacement.details');
            Route::post('/replacement/{id}', [AssetInventoryController::class, 'replaceAsset'])->name('replacement.store');
    
        
        });

        // asset outststaion history
        Route::get('/outstation-transfer-register', [AssetInventoryController::class, 'outstationHistoryIndex'])->name('outstation.history.index');
        Route::get('/outstation-transfer-register/export', [AssetInventoryController::class, 'exportOutstationRegister'])->name('outstation.register.export');

        // asset replacement register
        Route::get('/asset-replacement-register', [AssetInventoryController::class, 'replacementIndex'])->name('replacement.history.index');
        Route::get('/asset-replacement-register/export', [AssetInventoryController::class, 'exportReplacement'])->name('replacement.history.export');

        // Old Asset Replacement Entry
        Route::get('/asset-replacement/old-entry', [AssetInventoryController::class, 'oldReplacementEntry'])->name('asset-replacement.old-entry');
        Route::post('/asset-replacement/old-entry/store', [AssetInventoryController::class, 'storeOldReplacementEntry'])->name('asset-replacement.old-entry.store');
        Route::post('/asset-replacement/old-entry/bulk-store', [AssetInventoryController::class, 'storeBulkOldReplacementEntry'])->name('asset-replacement.old-entry.bulk-store');
        

        // asset register
        Route::prefix('issue-register')->name('issue-register.')->group(function() {
            Route::get('/', [IssueRegController::class, 'index'])->name('index');
            Route::get('/create', [IssueRegController::class, 'create'])->name('create');
            Route::post('/store', [IssueRegController::class, 'store'])->name('store');
            Route::get('/sections/{id}', [IssueRegController::class, 'getSections'])->name('sections');
            Route::get('/employee/{emp_id}/assets', [IssueRegController::class, 'employeeAssets'])->name('employee-assets');
        });

        // asset issue register
        Route::prefix('asset-issue-register')->name('asset-issue-register.')->group(function() {
            Route::get('/', [AssetIssueRegisterController::class, 'index'])->name('index');
            Route::get('/create', [AssetIssueRegisterController::class, 'create'])->name('create');
            Route::post('/store', [AssetIssueRegisterController::class, 'store'])->name('store');
            Route::get('/edit/{id}', [AssetIssueRegisterController::class, 'edit'])->name('edit');
            Route::put('/update/{id}', [AssetIssueRegisterController::class, 'update'])->name('update');
            Route::post('/return/{id}', [AssetIssueRegisterController::class, 'returnAsset'])->name('return');
            Route::get('/custodian-details/{id}', [AssetIssueRegisterController::class, 'custodianDetails'])->name('custodian-details');
            Route::get('/department-sections/{id}', [AssetIssueRegisterController::class, 'getDepartmentSections'])->name('department-sections');
            Route::get('/custodian-asset-details/{id}', [AssetIssueRegisterController::class, 'custodianAssetDetails'])->name('custodian-asset-details');
            Route::get('/custodian-export/{id}', [AssetIssueRegisterController::class, 'custodianExport'])->name('custodian-export');

            // asset transfer
            Route::get('/transfer-details/{id}', [AssetIssueRegisterController::class, 'transferDetails'])->name('transfer-details');
            Route::post('/transfer', [AssetIssueRegisterController::class, 'transferAsset'] )->name('transfer');            
            Route::get('/export', [AssetIssueRegisterController::class, 'export'])->name('export');    
            Route::post('/{id}/retain', [AssetIssueRegisterController::class, 'retain'])->name('retain');   

            // bulk transfer 
            Route::get('/bulk-transfer', [AssetTransferController::class, 'bulkTransfer'])->name('bulk-transfer');
            Route::get('/bulk-transfer/custodians', [AssetTransferController::class, 'bulkTransferCustodians'])->name('bulk-transfer.custodians');
            Route::get('/bulk-transfer/assets/{id}', [AssetTransferController::class, 'bulkTransferAssets'])->name('bulk-transfer.assets');      
            Route::post('/bulk-transfer/store', [AssetTransferController::class, 'bulkTransferStore'])->name('bulk-transfer.store'); 
            Route::get('/bulk-transfer/sections', [AssetTransferController::class, 'bulkTransferSections'])->name('bulk-transfer.sections'); 
                
            Route::get('/sections-by-department', [AssetIssueRegisterController::class, 'getSectionsByDepartment'])->name('sections-by-department');
            
        });

        // Asset retained
        Route::prefix('asset-retained')->name('asset-retained.')->group(function() {
            Route::get('/create', [AssetRetainedController::class, 'create'])->name('create');
            Route::post('/store', [AssetRetainedController::class, 'store'])->name('store');
            Route::get('/custodian-assets/{custodianId}', [AssetRetainedController::class, 'getCustodianAssets'])->name('custodian-assets');
            Route::get('/asset-details/{assetId}', [AssetRetainedController::class, 'getAssetDetailsByTag'])->name('asset-details');
        });

        // SLA register
        Route::prefix('sla-register')->name('sla-register.')->group(function(){
            Route::get('/', [SlaRegisterController::class, 'index'])->name('index');
            Route::get('/export', [SlaRegisterController::class, 'export'])->name('export');
        });
       
    });

     // Incident issue register
        Route::prefix('incident-issue-register')->name('incident_issue_register.')->group(function(){
            Route::get('/', [IncidentIssueRegisterController::class, 'index'])->name('index');
            Route::get('/create', [IncidentIssueRegisterController::class, 'create'])->name('create');
            Route::post('/store', [IncidentIssueRegisterController::class, 'store'])->name('store');
            Route::get('/search-asset', [IncidentIssueRegisterController::class, 'searchAsset'])->name('searchAsset');
            Route::get('/asset-details/{id}', [IncidentIssueRegisterController::class, 'assetDetails'])->name('assetDetails');
            Route::get('/{id}/details', [IncidentIssueRegisterController::class, 'details'])->name('details');
            Route::post('/{id}/attend', [IncidentIssueRegisterController::class, 'attend'])->name('attend');
            Route::post('/{id}/close', [IncidentIssueRegisterController::class, 'close'])->name('close');
            Route::post('/{id}/change-engineer', [IncidentIssueRegisterController::class, 'changeEngineer'])->name('changeEngineer');
            Route::get('/export/{status}', [IncidentIssueRegisterController::class, 'export'])->name('export');
            Route::post('/update-remarks/{id}', [IncidentIssueRegisterController::class, 'updateRemarks'])->name('updateRemarks');
        });

        // Task issue register
        Route::prefix('task-register')->name('task-register.')->group(function(){
            Route::get('/', [TaskregisterController::class, 'index'])->name('index');
            Route::get('/create', [TaskregisterController::class, 'create'])->name('create');
            Route::post('/store', [TaskregisterController::class, 'store'])->name('store');
            Route::get('/{id}/details', [TaskregisterController::class, 'details'])->name('details');
            Route::post('/{id}/attend', [TaskregisterController::class, 'attend'])->name('attend');
            Route::post('/{id}/close', [TaskregisterController::class, 'close'])->name('close');
            Route::post('/{id}/change-engineer', [TaskregisterController::class, 'changeEngineer'])->name('changeEngineer');
            Route::get('/export/{status}', [TaskregisterController::class, 'export'])->name('export');
            Route::post('/update-remarks/{id}', [TaskregisterController::class, 'updateRemarks'])->name('updateRemarks');
            Route::get('/export/{status}', [TaskregisterController::class, 'export'])->name('export');
        });

        
        
                
       

});

require __DIR__.'/auth.php';
    

        