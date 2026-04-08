<?php

namespace Modules\CertificateBuilder\app\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Modules\CertificateBuilder\app\Models\Certificate;
use Modules\CertificateBuilder\app\Services\CertificateService;

class CertificateApiController extends Controller
{
    public function myCertificates(Request $request)
    {
        $limit = $request->filled('limit') && is_numeric($request->limit) ? (int) $request->limit : 10;
        $certificates = Certificate::with(['course:id,title,slug', 'template:id,template_name'])
            ->where('student_id', auth()->id())
            ->latest('id')
            ->paginate($limit);

        return response()->json([
            'status' => 'success',
            'data' => $certificates,
        ]);
    }

    public function show(string $certificateId)
    {
        $certificate = Certificate::with(['student:id,name', 'course:id,title,slug', 'template:id,template_name'])
            ->where('student_id', auth()->id())
            ->where('certificate_id', $certificateId)
            ->first();

        if (!$certificate) {
            return response()->json(['status' => 'error', 'message' => 'Not Found!'], 404);
        }

        return response()->json(['status' => 'success', 'data' => $certificate], 200);
    }

    public function download(string $certificateId, CertificateService $certificateService)
    {
        $certificate = Certificate::where('student_id', auth()->id())
            ->where('certificate_id', $certificateId)
            ->first();

        if (!$certificate) {
            return response()->json(['status' => 'error', 'message' => 'Not Found!'], 404);
        }

        if (!$certificate->pdf_path || !File::exists(public_path($certificate->pdf_path))) {
            $certificate = $certificateService->reissueCertificate($certificate->certificate_id);
        }

        if (!$certificate || !$certificate->pdf_path || !File::exists(public_path($certificate->pdf_path))) {
            return response()->json(['status' => 'error', 'message' => 'Certificate file missing'], 404);
        }

        return response()->download(public_path($certificate->pdf_path), $certificate->certificate_id . '.pdf');
    }

    public function verify(string $certificateId, CertificateService $certificateService)
    {
        $certificate = $certificateService->verifyCertificate($certificateId);
        if (!$certificate) {
            return response()->json(['status' => 'error', 'message' => 'Certificate not found'], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'certificate_id' => $certificate->certificate_id,
                'student_name' => $certificate->student?->name,
                'course_name' => $certificate->course?->title,
                'completion_date' => formatDate($certificate->issue_date),
                'certificate_status' => ucfirst($certificate->status),
            ],
        ], 200);
    }
}

