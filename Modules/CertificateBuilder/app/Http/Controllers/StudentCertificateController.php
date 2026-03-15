<?php

namespace Modules\CertificateBuilder\app\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\File;
use Modules\CertificateBuilder\app\Models\Certificate;
use Modules\CertificateBuilder\app\Services\CertificateService;

class StudentCertificateController extends Controller
{
    public function index(CertificateService $certificateService)
    {
        $certificates = $certificateService->getStudentCertificates((int) userAuth()->id);

        return view('certificatebuilder::student.index', compact('certificates'));
    }

    public function show(string $certificateId)
    {
        $certificate = Certificate::with(['course:id,title,slug', 'template:id,template_name'])
            ->where('student_id', userAuth()->id)
            ->where('certificate_id', $certificateId)
            ->firstOrFail();

        return view('certificatebuilder::student.show', compact('certificate'));
    }

    public function download(string $certificateId, CertificateService $certificateService)
    {
        $certificate = Certificate::where('student_id', userAuth()->id)
            ->where('certificate_id', $certificateId)
            ->firstOrFail();

        if (!$certificate->pdf_path || !File::exists(public_path($certificate->pdf_path))) {
            $certificate = $certificateService->reissueCertificate($certificate->certificate_id);
        }

        if (!$certificate || !$certificate->pdf_path || !File::exists(public_path($certificate->pdf_path))) {
            return redirect()->back()->with(['messege' => __('Certificate file is missing'), 'alert-type' => 'error']);
        }

        return response()->download(public_path($certificate->pdf_path), $certificate->certificate_id . '.pdf');
    }
}

