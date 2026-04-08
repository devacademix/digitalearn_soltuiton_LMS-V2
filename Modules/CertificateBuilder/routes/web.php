<?php

use Illuminate\Support\Facades\Route;
use Modules\CertificateBuilder\app\Http\Controllers\CertificateBuilderController;
use Modules\CertificateBuilder\app\Http\Controllers\ManualCertificateController;
use Modules\CertificateBuilder\app\Http\Controllers\StudentCertificateController;
use Modules\CertificateBuilder\app\Http\Controllers\CertificateTemplateController;
use Modules\CertificateBuilder\app\Http\Controllers\CertificateVerificationController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::group(['middleware' => ['auth:admin', 'translation'], 'prefix' => 'admin', 'as' => 'admin.'], function () {
    Route::get('certificate-builder/templates', [CertificateTemplateController::class, 'index'])->name('certificate-builder.templates.index');
    Route::post('certificate-builder/templates', [CertificateTemplateController::class, 'store'])->name('certificate-builder.templates.store');
    Route::put('certificate-builder/templates/{template}', [CertificateTemplateController::class, 'update'])->name('certificate-builder.templates.update');
    Route::delete('certificate-builder/templates/{template}', [CertificateTemplateController::class, 'destroy'])->name('certificate-builder.templates.destroy');
    Route::get('certificate-builder/templates/{template}/preview', [CertificateTemplateController::class, 'preview'])->name('certificate-builder.templates.preview');

    Route::get('certificate-builder/manual-generator', [ManualCertificateController::class, 'manualGenerator'])->name('certificate-builder.manual-generator');
    Route::post('certificate-builder/manual-generate/single', [ManualCertificateController::class, 'generateSingle'])->name('certificate-builder.manual-generate.single');
    Route::post('certificate-builder/manual-generate/bulk', [ManualCertificateController::class, 'generateBulk'])->name('certificate-builder.manual-generate.bulk');
    Route::post('certificate-builder/manual-generate/bulk-sheet', [ManualCertificateController::class, 'generateBulkFromSheet'])->name('certificate-builder.manual-generate.bulk-sheet');
    Route::post('certificate-builder/manual-upload', [ManualCertificateController::class, 'uploadExternal'])->name('certificate-builder.manual-upload');

    Route::get('certificate-builder/issued', [ManualCertificateController::class, 'issuedIndex'])->name('certificate-builder.issued.index');
    Route::put('certificate-builder/{certificate}/revoke', [ManualCertificateController::class, 'revoke'])->name('certificate-builder.revoke');
    Route::put('certificate-builder/{certificate}/reissue', [ManualCertificateController::class, 'reissue'])->name('certificate-builder.reissue');
    Route::get('certificate-builder/{certificate}/download', [ManualCertificateController::class, 'download'])->name('certificate-builder.download');

    Route::post('certificate-builder/item/update', [CertificateBuilderController::class, 'updateItem'])->name('certificate-builder.item.update');
    Route::resource('certificate-builder', CertificateBuilderController::class)->only(['index', 'update'])->names('certificate-builder');
});

Route::group(['middleware' => ['auth', 'verified'], 'prefix' => 'student', 'as' => 'student.'], function () {
    Route::get('my-certificates', [StudentCertificateController::class, 'index'])->name('certificates.index');
    Route::get('my-certificates/{certificateId}', [StudentCertificateController::class, 'show'])->name('certificates.show');
    Route::get('my-certificates/{certificateId}/download', [StudentCertificateController::class, 'download'])->name('certificates.download');
});

Route::get('certificate/verify', [CertificateVerificationController::class, 'index'])->name('certificate.verify');
Route::get('certificate/verify/{certificateId}', [CertificateVerificationController::class, 'verifyById'])->name('certificate.verify.id');
