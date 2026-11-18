<?php
use App\Http\Controllers\Financial\PayrollController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'financial/payroll', 'middleware' => ['auth', 'verified']], function () {

    // lists
    Route::get('/', [PayrollController::class, 'index'])->middleware('permission:payroll-list')->name('payroll.index');
    Route::get('/employees_list', [PayrollController::class, 'employees_list'])->middleware('permission:payroll-employees_list')->name('payroll.employees_list');
    Route::post('/add_all', [PayrollController::class, 'add_all'])->middleware('permission:payroll-create')->name('payroll.add_all');

    // create (url_address = الموظف)
    Route::get('/create/{url_address}', [PayrollController::class, 'create'])->middleware('permission:payroll-create')->name('payroll.create');
    Route::post('/create/{url_address}', [PayrollController::class, 'store'])->middleware('permission:payroll-create')->name('payroll.store');
    // auto fill (url_address = آخر راتب)
    Route::post('/auto_fill/{url_address}', [PayrollController::class, 'auto_fill'])->middleware('permission:payroll-create')->name('payroll.auto_fill');

    // show / reports
    Route::get('/show/{url_address}', [PayrollController::class, 'show'])->middleware('permission:payroll-show')->name('payroll.show');
    Route::get('/facility_sum', [PayrollController::class, 'sum_payrolls'])->middleware('permission:payroll-show')->name('payroll.facility_sum');
    Route::get('/facility_detail', [PayrollController::class, 'facility_detail'])->middleware('permission:payroll-show')->name('payroll.facility_detail');
    Route::get('/export-csv', [PayrollController::class, 'exportCsv'])->middleware('permission:payroll-show')->name('payroll.export_csv');

    // update
    Route::get('/edit/{url_address}', [PayrollController::class, 'edit'])->middleware('permission:payroll-update')->name('payroll.edit');
    Route::patch('/update/{url_address}', [PayrollController::class, 'update'])->middleware('permission:payroll-update')->name('payroll.update');

    // employee financial data
    Route::get('/employee/edit/{url_address}', [PayrollController::class, 'employee_edit'])->middleware('permission:employee-update')->name('payroll.employee_edit');
    Route::patch('/employee/update/{url_address}', [PayrollController::class, 'employee_update'])->middleware('permission:employee-update')->name('payroll.employee_update');

    // delete
    Route::delete('/delete/{url_address}', [PayrollController::class, 'destroy'])->middleware('permission:payroll-delete')->name('payroll.destroy');
});
