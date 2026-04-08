<?php

namespace Modules\CertificateBuilder\app\Http\Controllers;

use App\Models\Course;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\File;
use Modules\CertificateBuilder\app\Models\Certificate;
use Modules\CertificateBuilder\app\Models\CertificateTemplate;
use Modules\CertificateBuilder\app\Services\CertificateService;

class ManualCertificateController extends Controller
{
    public function manualGenerator()
    {
        checkAdminHasPermissionAndThrowException('course.certificate.management');

        $students = User::where('role', 'student')->select('id', 'name', 'email')->orderBy('name')->get();
        $courses = Course::select('id', 'title')->orderBy('title')->get();
        $templates = CertificateTemplate::select('id', 'template_name')->orderByDesc('is_active')->orderBy('template_name')->get();
        $gdAvailable = function_exists('imagecreatetruecolor');

        return view('certificatebuilder::manual-generator', compact('students', 'courses', 'templates', 'gdAvailable'));
    }

    public function generateSingle(Request $request, CertificateService $certificateService)
    {
        checkAdminHasPermissionAndThrowException('course.certificate.management');

        $data = $request->validate([
            'student_id' => ['required', 'exists:users,id'],
            'course_id' => ['required', 'exists:courses,id'],
            'template_id' => ['nullable', 'exists:certificate_templates,id'],
            'issue_date' => ['nullable', 'date'],
        ]);

        $certificateService->generateManualCertificate(
            (int) $data['student_id'],
            (int) $data['course_id'],
            $data['template_id'] ?? null,
            !empty($data['issue_date']) ? Carbon::parse($data['issue_date']) : null
        );

        return redirect()->route('admin.certificate-builder.issued.index')
            ->with(['messege' => __('Certificate generated successfully'), 'alert-type' => 'success']);
    }

    public function generateBulk(Request $request, CertificateService $certificateService)
    {
        checkAdminHasPermissionAndThrowException('course.certificate.management');

        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'exists:users,id'],
            'course_id' => ['required', 'exists:courses,id'],
            'template_id' => ['nullable', 'exists:certificate_templates,id'],
            'issue_date' => ['nullable', 'date'],
        ]);

        $issueDate = !empty($data['issue_date']) ? Carbon::parse($data['issue_date']) : null;
        foreach ($data['student_ids'] as $studentId) {
            $certificateService->generateManualCertificate(
                (int) $studentId,
                (int) $data['course_id'],
                $data['template_id'] ?? null,
                $issueDate
            );
        }

        return redirect()->route('admin.certificate-builder.issued.index')
            ->with(['messege' => __('Bulk certificates generated successfully'), 'alert-type' => 'success']);
    }

    public function generateBulkFromSheet(Request $request, CertificateService $certificateService)
    {
        checkAdminHasPermissionAndThrowException('course.certificate.management');

        $data = $request->validate([
            'sheet_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'template_id' => ['nullable', 'exists:certificate_templates,id'],
            'issue_date' => ['nullable', 'date'],
        ]);

        $rows = $this->parseUploadedSheetRows($request->file('sheet_file'));
        if (empty($rows)) {
            return redirect()->back()->withInput()->with([
                'messege' => __('Sheet is empty or format is invalid. Please upload CSV exported from Google Sheets with headers.'),
                'alert-type' => 'error',
            ]);
        }

        $defaultCourseId = !empty($data['course_id']) ? (int) $data['course_id'] : null;
        $defaultTemplateId = !empty($data['template_id']) ? (int) $data['template_id'] : null;
        $defaultIssueDate = !empty($data['issue_date']) ? Carbon::parse($data['issue_date']) : null;

        $validCourseIds = Course::query()->pluck('id')->map(fn ($id) => (int) $id)->flip();
        $validTemplateIds = CertificateTemplate::query()->pluck('id')->map(fn ($id) => (int) $id)->flip();

        $generatedCount = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // header is on row 1
            $student = $this->resolveStudentFromSheetRow($row);
            if (!$student) {
                $errors[] = __("Row :row: student not found. Use student_id or student_email.", ['row' => $rowNumber]);
                continue;
            }

            $courseId = $this->resolveIntegerFromRow($row, 'course_id') ?? $defaultCourseId;
            if (!$courseId || !$validCourseIds->has((int) $courseId)) {
                $errors[] = __("Row :row: invalid course_id.", ['row' => $rowNumber]);
                continue;
            }

            $templateId = $this->resolveIntegerFromRow($row, 'template_id') ?? $defaultTemplateId;
            if (!empty($templateId) && !$validTemplateIds->has((int) $templateId)) {
                $errors[] = __("Row :row: invalid template_id.", ['row' => $rowNumber]);
                continue;
            }

            $issueDate = $defaultIssueDate;
            $issueDateRaw = trim((string) ($row['issue_date'] ?? $row['completion_date'] ?? ''));
            if ($issueDateRaw !== '') {
                try {
                    $issueDate = Carbon::parse($issueDateRaw);
                } catch (\Throwable $th) {
                    $errors[] = __("Row :row: invalid issue_date.", ['row' => $rowNumber]);
                    continue;
                }
            }

            try {
                $certificateService->generateManualCertificate(
                    (int) $student->id,
                    (int) $courseId,
                    !empty($templateId) ? (int) $templateId : null,
                    $issueDate
                );
                $generatedCount++;
            } catch (\Throwable $th) {
                $errors[] = __("Row :row: certificate generation failed.", ['row' => $rowNumber]);
            }
        }

        if ($generatedCount === 0) {
            return redirect()->back()->withInput()->with([
                'messege' => __('No certificates were generated from the uploaded sheet.'),
                'alert-type' => 'error',
            ]);
        }

        $message = __('Generated :count certificate(s) from sheet.', ['count' => $generatedCount]);
        if (!empty($errors)) {
            $message .= ' ' . __('Skipped :count row(s).', ['count' => count($errors)]);
            $message .= ' ' . implode(' | ', array_slice($errors, 0, 3));
            if (count($errors) > 3) {
                $message .= ' ' . __('+ :count more issue(s).', ['count' => count($errors) - 3]);
            }
        }

        return redirect()->route('admin.certificate-builder.issued.index')->with([
            'messege' => $message,
            'alert-type' => !empty($errors) ? 'warning' : 'success',
        ]);
    }

    public function uploadExternal(Request $request, CertificateService $certificateService)
    {
        checkAdminHasPermissionAndThrowException('course.certificate.management');

        $data = $request->validate([
            'student_id' => ['required', 'exists:users,id'],
            'course_id' => ['required', 'exists:courses,id'],
            'template_id' => ['nullable', 'exists:certificate_templates,id'],
            'issue_date' => ['nullable', 'date'],
            'certificate_pdf' => ['required', 'mimes:pdf', 'max:10240'],
        ]);

        $uploadedPdfPath = file_upload($request->file('certificate_pdf'), 'uploads/certificates/external/');

        $certificateService->assignExternalCertificate(
            (int) $data['student_id'],
            (int) $data['course_id'],
            $uploadedPdfPath,
            $data['template_id'] ?? null,
            !empty($data['issue_date']) ? Carbon::parse($data['issue_date']) : null
        );

        return redirect()->route('admin.certificate-builder.issued.index')
            ->with(['messege' => __('External certificate assigned successfully'), 'alert-type' => 'success']);
    }

    public function issuedIndex(Request $request)
    {
        checkAdminHasPermissionAndThrowException('course.certificate.management');

        $query = Certificate::with(['student:id,name,email', 'course:id,title', 'template:id,template_name'])
            ->latest('id');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($subQuery) use ($search) {
                $subQuery->where('certificate_id', 'like', "%{$search}%")
                    ->orWhereHas('student', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('course', fn ($q) => $q->where('title', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $certificates = $query->paginate(20)->withQueryString();
        $templates = CertificateTemplate::select('id', 'template_name')->orderByDesc('is_active')->orderBy('template_name')->get();

        return view('certificatebuilder::issued.index', compact('certificates', 'templates'));
    }

    public function revoke(Request $request, Certificate $certificate, CertificateService $certificateService)
    {
        checkAdminHasPermissionAndThrowException('course.certificate.management');

        $request->validate([
            'revoked_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $certificateService->revokeCertificate($certificate->certificate_id, $request->revoked_reason);

        return redirect()->back()
            ->with(['messege' => __('Certificate revoked successfully'), 'alert-type' => 'success']);
    }

    public function reissue(Request $request, Certificate $certificate, CertificateService $certificateService)
    {
        checkAdminHasPermissionAndThrowException('course.certificate.management');

        $data = $request->validate([
            'template_id' => ['nullable', 'exists:certificate_templates,id'],
            'issue_date' => ['nullable', 'date'],
        ]);

        $certificateService->reissueCertificate(
            $certificate->certificate_id,
            $data['template_id'] ?? null,
            !empty($data['issue_date']) ? Carbon::parse($data['issue_date']) : null
        );

        return redirect()->back()
            ->with(['messege' => __('Certificate reissued successfully'), 'alert-type' => 'success']);
    }

    public function download(Certificate $certificate, CertificateService $certificateService)
    {
        checkAdminHasPermissionAndThrowException('course.certificate.management');

        if (!$certificate->pdf_path || !File::exists(public_path($certificate->pdf_path))) {
            $certificate = $certificateService->reissueCertificate($certificate->certificate_id);
        }

        if (!$certificate || !$certificate->pdf_path || !File::exists(public_path($certificate->pdf_path))) {
            return redirect()->back()->with(['messege' => __('Certificate file is missing'), 'alert-type' => 'error']);
        }

        return response()->download(public_path($certificate->pdf_path), $certificate->certificate_id . '.pdf');
    }

    protected function parseUploadedSheetRows($sheetFile): array
    {
        $csv = new \SplFileObject($sheetFile->getRealPath());
        $csv->setFlags(\SplFileObject::READ_CSV | \SplFileObject::SKIP_EMPTY | \SplFileObject::DROP_NEW_LINE);

        $headers = null;
        $rows = [];

        foreach ($csv as $row) {
            if (!is_array($row) || !$this->hasNonEmptyCell($row)) {
                continue;
            }

            $cells = array_map(
                fn ($value) => is_string($value) ? trim($value) : trim((string) $value),
                $row
            );

            if ($headers === null) {
                $headers = array_map(fn ($header) => $this->normalizeSheetHeader($header), $cells);
                continue;
            }

            $mappedRow = [];
            foreach ($headers as $index => $header) {
                if ($header === '') {
                    continue;
                }

                $mappedRow[$header] = $cells[$index] ?? '';
            }

            if ($this->hasNonEmptyCell($mappedRow)) {
                $rows[] = $mappedRow;
            }
        }

        return $rows;
    }

    protected function hasNonEmptyCell(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return true;
            }
        }

        return false;
    }

    protected function normalizeSheetHeader(string $header): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', trim($header));
        $header = strtolower($header);
        $header = str_replace([' ', '-'], '_', $header);

        return (string) preg_replace('/[^a-z0-9_]/', '', $header);
    }

    protected function resolveIntegerFromRow(array $row, string $field): ?int
    {
        if (!array_key_exists($field, $row)) {
            return null;
        }

        $value = trim((string) $row[$field]);
        if ($value === '' || !preg_match('/^\d+$/', $value)) {
            return null;
        }

        return (int) $value;
    }

    protected function resolveStudentFromSheetRow(array $row): ?User
    {
        $studentId = $this->resolveIntegerFromRow($row, 'student_id');
        if (!empty($studentId)) {
            return User::where('role', 'student')->where('id', $studentId)->first();
        }

        $email = trim((string) ($row['student_email'] ?? $row['email'] ?? ''));
        if ($email === '') {
            return null;
        }

        return User::where('role', 'student')->where('email', $email)->first();
    }
}
