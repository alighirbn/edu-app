<?php
use App\Http\Controllers\Financial\FinancialAccountantController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'financial/financial_accountant', 'middleware' => ['auth', 'verified']], function () {
    Route::get('/', [FinancialAccountantController::class, 'index'])->middleware('permission:financial_accountant-list')->name('financial_accountant.index');

    Route::get('/create', [FinancialAccountantController::class, 'create'])->middleware('permission:financial_accountant-create')->name('financial_accountant.create');
    Route::post('/create', [FinancialAccountantController::class, 'store'])->middleware('permission:financial_accountant-create')->name('financial_accountant.store');

    Route::get('/show/{url_address}', [FinancialAccountantController::class, 'show'])->middleware('permission:financial_accountant-show')->name('financial_accountant.show');

    Route::get('/edit/{url_address}', [FinancialAccountantController::class, 'edit'])->middleware('permission:financial_accountant-update')->name('financial_accountant.edit');
    Route::patch('/update/{url_address}', [FinancialAccountantController::class, 'update'])->middleware('permission:financial_accountant-update')->name('financial_accountant.update');

    Route::delete('/delete/{url_address}', [FinancialAccountantController::class, 'destroy'])->middleware('permission:financial_accountant-delete')->name('financial_accountant.destroy');
});
