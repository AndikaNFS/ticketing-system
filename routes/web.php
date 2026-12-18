<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\AssetImageController;
use App\Http\Controllers\AssetRepairController;
use App\Http\Controllers\AssetRepairImageController;
use App\Http\Controllers\AssetTransferController;
use App\Http\Controllers\AssetTransferImageController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BuildingController;
use App\Http\Controllers\DailyReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\OutletController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\ScheduleBuildingController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\StrukturController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserPermissionController;
use App\Http\Controllers\UserRoleController;
use App\Http\Controllers\VisitBuildingController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CompletionApprovalController;
use App\Http\Controllers\InventoryExcelController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\WhatsappController;
use App\Models\Asset;
use App\Models\AssetImage;
use Illuminate\Support\Facades\Route;

Route::get('/login', function () {
    return view('auth.login');
});
Route::get('/form-login', function () {
    return view('auth.form-login');
});
Route::get('/register', function () {
    return view('auth.register');
});
Route::get('/welcome', function () {
    return view('welcome');
})->name('welcome');

Route::get('/svg', function () {
    return view('components.svg');
})->name('components.svg');

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/struktur', [StrukturController::class, 'index'])->name('struktur.index');

// Route::get('/dashboard', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');
Route::get('/ticket', [TicketController::class, 'userCreate'])->name('tickets.users.create');
Route::post('/store', [TicketController::class, 'storeUser'])->name('tickets.users.storeUser');


    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // API untuk chart (AJAX)
    Route::get('/dashboard/chart/status', [DashboardController::class, 'chartStatus']);
    Route::get('/dashboard/chart/pic', [DashboardController::class, 'chartPIC']);
    Route::get('/dashboard/chart/outlet', [DashboardController::class, 'chartOutlet']);
    Route::get('/dashboard/chart/monthly', [DashboardController::class, 'chartMonthly']);
    Route::get('/dashboard/chart/sla', [DashboardController::class, 'chartSLA']);

// Route::get('/dashboard', [DashboardController::class, 'index'])->name('guest.index');

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/', [AuthenticatedSessionController::class, 'store']);

});

// APPROVAL
Route::middleware(['auth', 'role:admin1|superadmin', 'permission:review completion,web',])->prefix('completion-approvals')->name('completion-approvals.')->group(function () {
    Route::get('/', [CompletionApprovalController::class, 'index'])->name('index');
    Route::get('/ready', [CompletionApprovalController::class, 'ready'])->name('ready');
    Route::get('/{approval}', [CompletionApprovalController::class, 'show'])->name('show');
    Route::post('/{approval}/approve', [CompletionApprovalController::class, 'approve'])->name('approve');
    Route::post('/{approval}/reject', [CompletionApprovalController::class, 'reject'])->name('reject');
    

});
Route::middleware(['auth'])->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::get('/latest', [NotificationController::class, 'latest'])->name('latest');
    Route::post('/read-all', [NotificationController::class, 'markAllAsRead'])->name('read-all');
    Route::post('/{id}/open', [NotificationController::class, 'open'])->whereUuid('id')->name('open');
});

Route::middleware('auth')->group(function () {
   
// Route::get('/dashboard', [DashboardController::class, 'index'])->name('guest.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index')->middleware('role:admin|admin1|superadmin|direksi');
    Route::get('/visits', [VisitController::class, 'index'])->name('visits.index')->middleware('role:admin|admin1|superadmin|direksi');
    // Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index')->middleware('role:admin|inventory|admin1|superadmin|direksi');
    Route::get('/visits/{id}/detail', [VisitController::class, 'show'])->name('visits.detail')->middleware('role:admin|admin1|superadmin|direksi');
    Route::get('/ticket/{id}/detail', [TicketController::class, 'show'])->name('tickets.detail')->middleware('role:admin|admin1|superadmin|direksi');

    Route::middleware(['role:admin|admin1|superadmin', 'auth'])->group(function () {
        Route::get('/ticket/create', [TicketController::class, 'create'])->name('tickets.create');
        Route::get('/ticket/{id}/edit', [TicketController::class, 'edit'])->name('tickets.edit');
        Route::put('/ticket/{id}', [TicketController::class, 'update'])->name('tickets.update');
        Route::post('/ticket/store', [TicketController::class, 'store'])->name('tickets.store');
        Route::delete('/ticket/images/{id}', [TicketController::class, 'destroyImage'])->name('ticket.images.destroy');

        Route::post('/ticket/{ticket}/final-completion', [TicketController::class, 'submitFinalCompletion'])->name('tickets.submit-final-completion');

        Route::get('/visits/create', [VisitController::class, 'create'])->name('visits.create');
        Route::post('/visits/store', [VisitController::class, 'store'])->name('visits.store');
        Route::get('/visits/{id}/edit', [VisitController::class, 'edit'])->name('visits.edit');
        Route::put('/visits/{id}', [VisitController::class, 'update'])->name('visits.update');
        Route::delete('/visits/images/{id}', [VisitController::class, 'destroyImage'])->name('visits.images.destroy');

        Route::post('/visits/{visit}/submit-completion', [CompletionApprovalController::class, 'submit'])->name('visits.submit-completion');
        // Route::post('/visits/{visits}/submit-completion', [CompletionApprovalController::class, 'submit'])

        Route::get('/inventory/create', [InventoryController::class, 'create'])->name('inventory.create');
        Route::post('/inventory/store', [InventoryController::class, 'store'])->name('inventory.store');
        Route::get('/inventory/{id}/edit', [InventoryController::class, 'edit'])->name('inventory.edit');
        Route::put('/inventory/{id}', [InventoryController::class, 'update'])->name('inventory.update');
        Route::get('/inventory/{id}/detail', [InventoryController::class, 'show'])->name('inventory.detail');
        Route::delete('/inventory/images/{id}', [InventoryController::class, 'destroyImage'])->name('inventory.images.destroy');
        
    });

    Route::get('/admin/index', [AdminController::class, 'index'])->name('users.index')
        ->middleware('role:superadmin');

    Route::post('/admin/make-admin/{id}', [AdminController::class, 'makeAdmin'])->name('admin.makeAdmin')
    ->middleware('role:superadmin');

    // Route::get('/schedules/{employee}/edit', [ScheduleController::class, 'edit'])->name('schedules.edit');
    // Route::post('/schedules/{employee}/store', [ScheduleController::class, 'store'])->name('schedules.store');
    
    Route::get('/schedules/exports/pdf', [ScheduleController::class, 'exportPdf'])->name('schedules.exports.pdf');
    Route::get('/schedules/exports/excel', [ScheduleController::class, 'exportExcel'])->name('schedules.exports.excel');
    Route::middleware(['role:admin|admin1|superadmin'])->group(function () {
        Route::get('/schedules/{id}/edit/{start_date?}', [ScheduleController::class, 'edit'])->name('schedules.edit.weekly');
        Route::post('/schedules/{id}/store', [ScheduleController::class, 'store'])->name('schedules.store');
    });
    Route::get('/schedules/{id}/show/{start_date?}', [ScheduleController::class, 'show'])->name('schedules.show.weekly');
    
    Route::get('/building/schedules/exports/pdf', [ScheduleBuildingController::class, 'exportPdf'])->name('building.schedules.exports.pdf');
    Route::get('/building/schedules/exports/excel', [ScheduleBuildingController::class, 'exportExcel'])->name('building.schedules.exports.excel');
    Route::middleware(['role:admin|admin1|superadmin|maintenance'])->group(function () {
        Route::get('/building/schedules/{id}/edit/{start_date?}', [ScheduleBuildingController::class, 'edit'])->name('building.schedules.edit.weekly');
        Route::post('/building/schedules/{id}/store', [ScheduleBuildingController::class, 'store'])->name('building.schedules.store');

    });
    Route::middleware(['role:admin|admin1|superadmin|direksi|maintenance|maintenance1'])->group(function () {
        Route::get('/building/visits/index', [VisitBuildingController::class, 'index'])->name('building.visits.index');
    });

    Route::middleware(['role:admin|admin1|superadmin|maintenance|maintenance1', 'auth'])->group(function () {
        Route::get('/building/visits/create', [VisitBuildingController::class, 'create'])->name('building.visits.create');
        Route::post('/building/visits/store', [VisitBuildingController::class, 'store'])->name('building.visits.store');
        Route::get('/building/visits/{id}/edit', [VisitBuildingController::class, 'edit'])->name('building.visits.edit');
        Route::put('/building/visits/{id}', [VisitBuildingController::class, 'update'])->name('building.visits.update');
        Route::get('/building/visits/{id}/detail', [VisitBuildingController::class, 'show'])->name('building.visits.detail');
    });
    Route::resource('schedulebuilds', ScheduleBuildingController::class);
    
    
    Route::resource('schedules', ScheduleController::class);
    Route::middleware(['role:superadmin'])->group(function () {
        Route::get('/roles/{role}/permissions', [RolePermissionController::class, 'edit'])->name('roles.permissions');
        Route::put('/roles/{role}/permissions', [RolePermissionController::class, 'update'])->name('roles.permissions.update');
        
        Route::get('/users/{user}/permissions', [UserPermissionController::class, 'edit'])->name('users.permissions');
        Route::put('/users/{user}/permissions', [UserPermissionController::class, 'update'])->name('users.permissions.update');
        
        Route::get('/users/{user}/roles', [UserRoleController::class, 'edit'])->name('users.roles');
        Route::put('/users/{user}/roles', [UserRoleController::class, 'update'])->name('users.roles.update');
        Route::get('/users/index', [UserController::class, 'index'])->name('admin.users.index');

        Route::post('/employees/it/store', [EmployeeController::class, 'storeIT'])->name('employees.it');
        Route::post('/employees/build/store', [EmployeeController::class, 'storeBuild'])->name('employees.build');
        Route::put('/employees/{id}/it/update', [EmployeeController::class, 'updateIT'])->name('employees.it.update');
        Route::put('/employees/{id}/build/update', [EmployeeController::class, 'updateBuild'])->name('employees.build.update');
        Route::get('/employees/{id}/edit_it', [EmployeeController::class, 'editIT'])->name('employees.it.edit');
        Route::get('/employees/{id}/edit_build', [EmployeeController::class, 'editBuild'])->name('employees.build.edit');
        Route::patch('/employees/it/{employee}/toggle', [EmployeeController::class, 'toggleIT'])->name('employees.it.toggle');
        Route::patch('/employees/build/{employeebuild}/toggle', [EmployeeController::class, 'toggleBuild'])->name('employees.build.toggle');

        // Route::get('/employee/index', [EmployeeController::class, 'index'])->name('admin.employees.index');
        // Route::get('/employee/{id}/edit', [EmployeeController::class, 'edit'])->name('admin.employee.edit');
        // Route::post('/employee/edit', [EmployeeController::class, 'edit'])->name('admin.employee.edit');
    });

    Route::get('/test-wa', [VisitController::class, 'testWA']);
        // Route::put('/users/{user}/roles', [UserController::class, 'update'])->name('users.roles.update');
    

    Route::get('/visits/export-excel', [VisitController::class, 'exportExcel'])->name('visit.export.excel');
    Route::get('/visits/export-pdf', [VisitController::class, 'exportPDF'])->name('visit.export.pdf');

    Route::get('/ticket/export-excel', [TicketController::class, 'exportExcel'])->name('ticket.export.excel');
    Route::get('/ticket/export-pdf', [TicketController::class, 'exportPDF'])->name('ticket.export.pdf');

    Route::get('/outlets/index', [OutletController::class, 'index'])->name('outlets.index');
    Route::get('/outlets/{id}/edit', [OutletController::class, 'edit'])->name('outlets.edit');
    Route::get('/outlets/create', [OutletController::class, 'create'])->name('outlets.create');
    Route::post('/outlets/store', [OutletController::class, 'store'])->name('outlets.store');
    Route::put('/outlets/{id}/update', [OutletController::class, 'update'])->name('outlets.update');
    
    Route::middleware(['role:admin|admin1|superadmin|building|direksi|maintenance|maintenance1'])->group(function () {
        Route::get('/building/index', [BuildingController::class, 'index'])->name('building.tickets.index');
    });
    
    Route::middleware(['role:admin|admin1|superadmin|admin|building|maintenance|maintenance1'])->group(function () {
    
        Route::get('/building/create', [BuildingController::class, 'create'])->name('building.tickets.create');
        Route::post('/building/store', [BuildingController::class, 'store'])->name('building.tickets.store');
        Route::get('/building/{id}/detail', [BuildingController::class, 'show'])->name('building.tickets.detail');
        Route::get('/building/{id}/edit', [BuildingController::class, 'edit'])->name('building.tickets.edit');
        Route::put('/building/{id}/update', [BuildingController::class, 'update'])->name('building.tickets.update');
        Route::delete('/images/{id}', [BuildingController::class, 'destroyImage'])->name('images.destroy');
        
        Route::get('/building/vendors/create', [BuildingController::class, 'createVendor'])->name('building.vendors.create');
        Route::get('/building/vendors/', [BuildingController::class, 'indexVendor'])->name('building.vendors.index');
        Route::get('/building/vendors/{id}/edit', [BuildingController::class, 'editVendor'])->name('building.vendors.edit');
        Route::put('/building/vendors/{id}/update', [BuildingController::class, 'updateVendor'])->name('building.vendors.update');
        Route::post('/building/vendors/store', [BuildingController::class, 'storeVendor'])->name('building.vendors.store');
        
        Route::get('/building/pics/create', [BuildingController::class, 'createPic'])->name('building.pics.create');
        Route::get('/building/pics/', [BuildingController::class, 'indexPic'])->name('building.pics.index');
        Route::get('/building/pics/{id}/edit', [BuildingController::class, 'editPic'])->name('building.pics.edit');
        Route::put('/building/pics/{id}/update', [BuildingController::class, 'updatePic'])->name('building.pics.update');
        Route::post('/building/pics/store', [BuildingController::class, 'storePic'])->name('building.pics.store');

        Route::get('/building/export-excel', [BuildingController::class, 'exportExcel'])->name('building.export.excel');
        Route::get('/building/export-pdf', [BuildingController::class, 'exportPDF'])->name('building.export.pdf');

    });
    
    Route::get('/reports/{id}/edit', [DailyReportController::class, 'edit'])->name('reports.edit');
    Route::resource('reports', DailyReportController::class);
    Route::get('/reports/export/exportexcel', [DailyReportController::class, 'exportExcel'])->name('reports.export.export_excel');
});

Route::prefix('admin')->middleware('role:superadmin')->group(function () {
    Route::resource('roles', RoleController::class);
    Route::resource('permissions', PermissionController::class);
    Route::resource('employees', EmployeeController::class);
    
});

Route::prefix('building')->middleware('role:superadmin')->group(function () {
    // Route::resource('tickets', BuildingController::class);
});

// INVENTORY
Route::prefix('inventory')->middleware(['auth', 'role:superadmin|admin|admin1|inventory|direksi'])->group(function () {
    // Route::resource('categories', CategoryController::class);
    // Route::resource('inventory', InventoryController::class);

    // Inventories : lihat daftar
    Route::get('/inventories', [InventoryController::class, 'index'])->middleware('permission:inventory.view')->name('inventories.index');
    // Inventories : tambah
    Route::get('/inventories/create', [InventoryController::class, 'create'])->middleware('permission:inventory.create')->name('inventories.create');
    Route::post('/inventories', [InventoryController::class, 'store'])->middleware('permission:inventory.create')->name('inventories.store');
    
    // Export Import
    Route::get('/inventories/export', [InventoryExcelController::class, 'export'])->middleware('permission:inventory.export')->name('inventories.export');
    Route::get('/inventories/download-template', [InventoryController::class, 'downloadTemplate'])->name('inventories.download-template');
    // Route::get('/inventories/template', [InventoryExcelController::class, 'template'])->name('inventories.download-template');
    
    Route::post('/inventories/import', [InventoryExcelController::class, 'import'])->middleware('permission:inventory.create')->name('inventories.import');
    Route::get('/inventories/{inventory}', [InventoryController::class, 'show'])->middleware('permission:inventory.view')->name('inventories.show');
    Route::get('/inventories/{inventory}/edit', [InventoryController::class, 'edit'])->middleware('permission:inventory.edit')->name('inventories.edit');
    Route::put('/inventories/{inventory}', [InventoryController::class, 'update'])->middleware('permission:inventory.edit')->name('inventories.update');
    Route::delete('/inventories/{inventory}', [InventoryController::class, 'destroy'])->middleware('permission:inventory.delete')->name('inventories.destroy');
    
    // Category: lihat daftar
    Route::get('/categories', [CategoryController::class, 'index'])->middleware('permission:category.view')->name('categories.index');
    Route::get('/categories/create', [CategoryController::class, 'create'])->middleware('permission:category.create')->name('categories.create');
    Route::post('/categories', [CategoryController::class, 'store'])->middleware('permission:category.create')->name('categories.store');
    Route::get('/categories/{category}', [CategoryController::class, 'show'])->middleware('permission:category.view')->name('categories.show');
    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->middleware('permission:category.edit')->name('categories.edit');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->middleware('permission:category.edit')->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->middleware('permission:category.delete')->name('categories.destroy');


    
    

    Route::patch(
        'categories/{category}/toggle-status',
        [CategoryController::class, 'toggleStatus']
    )->name('categories.toggle-status');

    // Route::resource('inventories', InventoryController::class);

    // Route::resource('assets', AssetController::class);
    Route::get('/assets', [AssetController::class, 'index'])->middleware('permission:asset.view')->name('assets.index');
    Route::get('/assets/outlet/{outlet}', [AssetController::class, 'outlet'])->middleware('permission:asset.view')->name('assets.outlet');
    Route::get('/assets/outlet/{outlet}/warehouse', [AssetController::class, 'warehouse'])->middleware('permission:asset.view')->name('assets.warehouse');
    Route::get('/assets/outlet/{outlet}/create', [AssetController::class, 'create'])->middleware('permission:asset.create')->name('assets.create');
    Route::post('/assets/outlet/{outlet}', [AssetController::class, 'store'])->name('assets.store');
    Route::get('/assets/barcode/print', [AssetController::class, 'printBarcode'])->name('assets.barcode.print');
    Route::get('/assets/{asset}', [AssetController::class, 'show'])->name('assets.show');
    Route::get('/assets/{asset}/edit', [AssetController::class, 'edit'])->middleware('permission:asset.edit')->name('assets.edit');
    Route::put('/assets/{asset}', [AssetController::class, 'update'])->name('assets.update');
    Route::delete('/assets/{asset}', [AssetController::class, 'destroy'])->middleware('permission:asset.delete')->name('assets.destroy');
    Route::post('/assets/{asset}/generate-asset-number', [AssetController::class, 'generateAssetNumber'])->name('assets.generate-asset-number');
    Route::post('/assets/generate-asset-number-create', [AssetController::class, 'generateAssetNumberCreate'])->name('assets.generate-asset-number-create');
    Route::delete('/asset-transfers/{transfer}', [AssetTransferController::class, 'destroy'])->middleware('permission:transfers.delete')->name('asset-transfers.destroy');
    // Route::post('/assets/transfer-selected', [AssetTransferController::class, 'createSelected'])->name('asset-transfers.form-selected');
    Route::post('/assets/transfer-selected/form', [AssetTransferController::class, 'formSelected'])->middleware('permission:asset.transfer')->name('asset-transfers.form-selected');
    Route::post('/assets/transfer-selected/confirm', [AssetTransferController::class, 'storeSelected'])->name('asset-transfers.store-selected');

    // Upload Image
    Route::post('/assets/{asset}/images', [AssetImageController::class, 'store'])->name('assets.images.store');
    Route::delete('/assets/{asset}/images/{image}', [AssetImageController::class, 'destroy'])->middleware('permission:image.delete')->name('assets.images.destroy');
    Route::post('/assets/{outlet}/assets/import-photos', [AssetImageController::class, 'importZip'])->name('assets.images.import-zip');
    Route::post('/assets/outlets/{outlet}/assets/import-photos', [AssetImageController::class, 'importZip'])->name('assets.images.import-zip');
    Route::post('/asset-transfers/{transfer}/images', [AssetTransferImageController::class, 'store'])->name('asset-transfers.images.store');
    Route::delete('/asset-transfers/{transfer}/images/{image}', [AssetTransferImageController::class, 'destroy'])->name('asset-tranfers.images.destroy');
    Route::post('/asset-repairs/{repair}/images', [AssetRepairImageController::class, 'store'])->name('asset-repairs.images.store');
    Route::delete('/asset-repairs/{repair}/images/{image}', [AssetRepairImageController::class, 'destroy'])->middleware('permission:image.delete')->name('asset-repairs.images.destroy');
    Route::delete('/asset-transfers/{transfer}/images/{image}', [AssetTransferImageController::class, 'destroy'])->middleware('permission:image.delete')->name('asset-transfers.images.destroy');
    

    // Export
    Route::get('/assets/{outlet}/assets/export', [AssetController::class, 'exportOutlet'])->name('assets.outlet.export');
    Route::get('/assets/{outlet}/assets/export-pdf', [AssetController::class, 'exportOutletPdf'])->name('assets.outlet.export-pdf');
    Route::get('/assets/{asset}/transfer', [AssetTransferController::class, 'create'])->middleware('permission:transfer.create')->name('assets.asset-transfers.create');
    Route::post('/assets/{asset}/transfer', [AssetTransferController::class, 'store'])->name('assets.asset-transfers.store');
    Route::get('/asset-transfers', [AssetTransferController::class, 'index'])->middleware('permission:transfer.view')->name('assets.transfers.index');
    Route::get('/asset-transfers/{transfer}', [AssetTransferController::class, 'show'])->name('assets.transfers.show');
    
    Route::get('/asset-repairs', [AssetRepairController::class, 'index'])->middleware('permission:repair.view')->name('assets.repairs.index');
    Route::get('/asset-repairs/{repair}', [AssetRepairController::class, 'show'])->middleware('permission:repair.detail')->name('assets.repairs.show');
    Route::put('/asset-repairs/{repair}/complete', [AssetRepairController::class, 'complete'])->name('assets.repairs.complete');
    Route::get('/assets/{asset}/repair', [AssetRepairController::class, 'create'])->middleware('permission:repair.create')->name('assets.repairs.create');
    Route::post('/assets/{asset}/repair', [AssetRepairController::class, 'store'])->name('assets.repairs.store');
    Route::get('/asset-repair/{repair}/edit', [AssetRepairController::class, 'edit'])->middleware('permission:repair.edit')->name('assets.repairs.edit');
    Route::put('/asset-repair/{repair}', [AssetRepairController::class, 'update'])->name('assets.repairs.update');

});

// Route::post('/whatsapp/webhook', [WhatsappController::class, 'webhook'])->name('whatsapp.webhook');


// // Hanya user dengan role 'admin'
// Route::middleware(['role:admin'])->group(function () {
//     Route::resource('roles', RoleController::class);
//     Route::resource('permissions', PermissionController::class);
// });

// // Hanya user dengan permission tertentu
// Route::get('/ticket/delete/{id}', [TicketController::class, 'destroy'])
//     ->middleware('permission:delete ticket');

require __DIR__.'/auth.php';
