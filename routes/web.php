<?php

use App\Http\Controllers\TestController;
use App\Http\Controllers\CompareExcelController;
use App\Http\Controllers\ExcelComparisionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImportTxtFile;
use App\Services\ElasticsearchService;
use Elastic\Elasticsearch\ClientBuilder;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::post('import_excel',[ExcelComparisionController::class,'importTxt'])->name('import.excel');
Route::get('run_export_job', [ExcelComparisionController::class, 'runExportJob'])->name('run.export.job');
Route::get('excel_download/{name}', [HomeController::class, 'Exceldownload'])->name('excel.download');
Route::get('reset_results',[HomeController::class, 'resetResults'])->name('reset_results');


Route::get('/import', function () {
    return view('import');
});

Route::post('/import', [ImportTxtFile::class, 'import'])->name('import.txt');
