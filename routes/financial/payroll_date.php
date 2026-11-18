<?php
use App\Http\Controllers\Financial\Payroll_DateController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'financial/payroll_date', 'middleware' => ['auth', 'verified']], function () {
    Route::get('/', [Payroll_DateController::class, 'index'])->middleware('permission:payroll_date-list')->name('payroll_date.index');

    Route::get('/create', [Payroll_DateController::class, 'create'])->middleware('permission:payroll_date-create')->name('payroll_date.create');
    Route::post('/create', [Payroll_DateController::class, 'store'])->middleware('permission:payroll_date-create')->name('payroll_date.store');

    Route::get('/show/{url_address}', [Payroll_DateController::class, 'show'])->middleware('permission:payroll_date-show')->name('payroll_date.show');

    Route::get('/edit/{url_address}', [Payroll_DateController::class, 'edit'])->middleware('permission:payroll_date-update')->name('payroll_date.edit');
    Route::patch('/update/{url_address}', [Payroll_DateController::class, 'update'])->middleware('permission:payroll_date-update')->name('payroll_date.update');

    Route::delete('/delete/{url_address}', [Payroll_DateController::class, 'destroy'])->middleware('permission:payroll_date-delete')->name('payroll_date.destroy');
});
