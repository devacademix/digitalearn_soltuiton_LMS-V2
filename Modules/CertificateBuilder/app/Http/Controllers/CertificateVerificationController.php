<?php

namespace Modules\CertificateBuilder\app\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\CertificateBuilder\app\Services\CertificateService;

class CertificateVerificationController extends Controller
{
    public function index(Request $request, CertificateService $certificateService)
    {
        $certificate = null;
        $searchCertificateId = null;

        if ($request->filled('certificate_id')) {
            $searchCertificateId = trim($request->certificate_id);
            $certificate = $certificateService->verifyCertificate($searchCertificateId);
        }

        return view('certificatebuilder::verify.index', compact('certificate', 'searchCertificateId'));
    }

    public function verifyById(string $certificateId, CertificateService $certificateService)
    {
        $certificate = $certificateService->verifyCertificate($certificateId);
        $searchCertificateId = $certificateId;

        return view('certificatebuilder::verify.index', compact('certificate', 'searchCertificateId'));
    }
}

