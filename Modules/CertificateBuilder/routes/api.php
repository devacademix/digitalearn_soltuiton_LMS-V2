<?php

use Illuminate\Support\Facades\Route;
use Modules\CertificateBuilder\app\Http\Controllers\CertificateApiController;

/*
    |--------------------------------------------------------------------------
    | API Routes
    |--------------------------------------------------------------------------
    |
    | Here is where you can register API routes for your application. These
    | routes are loaded by the RouteServiceProvider within a group which
    | is assigned the "api" middleware group. Enjoy building your API!
    |
*/

Route::middleware(['auth:sanctum'])->prefix('v1')->name('api.')->group(function () {
    Route::get('certificates', [CertificateApiController::class, 'myCertificates'])->name('certificates.index');
    Route::get('certificates/{certificateId}', [CertificateApiController::class, 'show'])->name('certificates.show');
    Route::get('certificates/{certificateId}/download', [CertificateApiController::class, 'download'])->name('certificates.download');
});

Route::prefix('v1')->name('api.')->group(function () {
    Route::get('certificate-verification/{certificateId}', [CertificateApiController::class, 'verify'])->name('certificates.verify');
});
