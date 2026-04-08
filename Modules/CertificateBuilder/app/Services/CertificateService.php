<?php

namespace Modules\CertificateBuilder\app\Services;

use App\Models\Course;
use App\Models\User;
use Carbon\Carbon;
use Dompdf\Dompdf;
use App\Models\QuizResult;
use App\Models\CourseProgress;
use App\Models\CourseChapterItem;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Modules\CertificateBuilder\app\Models\Certificate;
use Modules\CertificateBuilder\app\Models\CertificateTemplate;

class CertificateService
{
    public function generateCertificate(
        int $studentId,
        int $courseId,
        ?int $templateId = null,
        string $issueType = 'auto',
        ?Carbon $issueDate = null
    ): ?Certificate {
        $student = User::findOrFail($studentId);
        $course = Course::withTrashed()->findOrFail($courseId);

        if ($issueType === 'auto' && (int) $course->certificate !== 1) {
            return null;
        }

        $existingCertificate = Certificate::where('student_id', $studentId)
            ->where('course_id', $courseId)
            ->first();

        if (
            $issueType === 'auto' &&
            $existingCertificate &&
            $existingCertificate->status === 'valid' &&
            $existingCertificate->pdf_path &&
            File::exists(public_path($existingCertificate->pdf_path)) &&
            $this->pdfContainsEmbeddedImage($existingCertificate->pdf_path)
        ) {
            return $existingCertificate;
        }

        if ($issueType === 'auto' && $existingCertificate?->status === 'revoked') {
            return $existingCertificate;
        }

        $template = $this->resolveTemplate($templateId);
        $resolvedIssueDate = $issueDate ?? $this->resolveCompletionDate($studentId, $courseId);

        $certificate = Certificate::updateOrCreate(
            ['student_id' => $studentId, 'course_id' => $courseId],
            [
                'certificate_id' => $existingCertificate?->certificate_id ?? $this->generateUniqueCertificateId($course),
                'template_id' => $template?->id,
                'issue_type' => $issueType,
                'issue_date' => $resolvedIssueDate->toDateString(),
                'status' => 'valid',
                'revoked_at' => null,
                'revoked_reason' => null,
            ]
        );

        $pdfPath = $this->renderCertificatePdf($certificate, $student, $course, $template, $resolvedIssueDate);
        $certificate->update(['pdf_path' => $pdfPath]);

        return $certificate->fresh(['student', 'course', 'template']);
    }

    public function generateManualCertificate(
        int $studentId,
        int $courseId,
        ?int $templateId = null,
        ?Carbon $issueDate = null
    ): ?Certificate {
        return $this->generateCertificate($studentId, $courseId, $templateId, 'manual', $issueDate);
    }

    public function assignExternalCertificate(
        int $studentId,
        int $courseId,
        string $uploadedPdfPath,
        ?int $templateId = null,
        ?Carbon $issueDate = null
    ): Certificate {
        $existingCertificate = Certificate::where('student_id', $studentId)
            ->where('course_id', $courseId)
            ->first();
        $course = Course::withTrashed()->find($courseId);

        return Certificate::updateOrCreate(
            ['student_id' => $studentId, 'course_id' => $courseId],
            [
                'certificate_id' => $existingCertificate?->certificate_id ?? $this->generateUniqueCertificateId($course),
                'template_id' => $templateId,
                'issue_type' => 'upload',
                'issue_date' => ($issueDate ?? now())->toDateString(),
                'pdf_path' => $uploadedPdfPath,
                'status' => 'valid',
                'revoked_at' => null,
                'revoked_reason' => null,
            ]
        );
    }

    public function generateAutomaticIfEligible(int $studentId, int $courseId): ?Certificate
    {
        if (!$this->isCourseCompleted($studentId, $courseId)) {
            return null;
        }

        return $this->generateCertificate($studentId, $courseId, null, 'auto', now());
    }

    public function verifyCertificate(string $certificateId): ?Certificate
    {
        return Certificate::with(['student:id,name', 'course:id,title', 'template:id,template_name'])
            ->where('certificate_id', $certificateId)
            ->first();
    }

    public function getStudentCertificates(int $studentId)
    {
        return Certificate::with(['course:id,title,slug', 'template:id,template_name'])
            ->where('student_id', $studentId)
            ->latest('id')
            ->paginate(12);
    }

    public function revokeCertificate(string $certificateId, ?string $reason = null): bool
    {
        $certificate = Certificate::where('certificate_id', $certificateId)->first();
        if (!$certificate) {
            return false;
        }

        $certificate->update([
            'status' => 'revoked',
            'revoked_at' => now(),
            'revoked_reason' => $reason,
        ]);

        return true;
    }

    public function reissueCertificate(string $certificateId, ?int $templateId = null, ?Carbon $issueDate = null): ?Certificate
    {
        $certificate = Certificate::where('certificate_id', $certificateId)->first();
        if (!$certificate) {
            return null;
        }

        return $this->generateCertificate(
            (int) $certificate->student_id,
            (int) $certificate->course_id,
            $templateId ?? $certificate->template_id,
            'reissue',
            $issueDate ?? now()
        );
    }

    protected function resolveTemplate(?int $templateId = null): ?CertificateTemplate
    {
        if ($templateId) {
            return CertificateTemplate::find($templateId);
        }

        $activeTemplate = CertificateTemplate::where('is_active', 1)->first();
        if ($activeTemplate) {
            return $activeTemplate;
        }

        $firstTemplate = CertificateTemplate::first();
        if ($firstTemplate) {
            return $firstTemplate;
        }

        return CertificateTemplate::create([
            'template_name' => 'Default Certificate Template',
            'title' => 'CERTIFICATE OF COMPLETION',
            'sub_title' => 'This is to certify that',
            'body' => '{{student_name}} has successfully completed {{course_name}} on {{completion_date}} under the guidance of {{instructor_name}}.',
            'is_active' => 1,
        ]);
    }

    protected function renderCertificatePdf(
        Certificate $certificate,
        User $student,
        Course $course,
        ?CertificateTemplate $template,
        Carbon $issueDate
    ): string {
        // Dompdf rendering can be expensive on large templates; allow enough time.
        if (function_exists('set_time_limit')) {
            @set_time_limit(180);
        }

        $directory = public_path('uploads/certificates');
        if (!File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $verificationUrl = route('certificate.verify.id', ['certificateId' => $certificate->certificate_id]);
        $setting = Cache::get('setting') ?? (object) [];
        $lmsName = $setting->app_name ?? 'Digitalearn Solution';
        $defaultInstructorName = trim((string) data_get($setting, 'default_certificate_instructor_name', ''));
        $defaultInstructorTitle = trim((string) data_get($setting, 'default_certificate_instructor_title', ''));
        $instructorName = $course->instructor?->name ?: ($defaultInstructorName !== '' ? $defaultInstructorName : $lmsName);
        $instructorTitle = $defaultInstructorTitle !== '' ? $defaultInstructorTitle : 'Academic Director, Digitalearn Solution';

        $placeholderMap = $this->buildPlaceholderMap([
            'student_name' => $student->name,
            'course_name' => $course->title,
            'course' => $course->title,
            'instructor_name' => $instructorName,
            'instructor_title' => $instructorTitle,
            'completion_date' => formatDate($issueDate),
            'date' => formatDate($issueDate),
            'certificate_id' => $certificate->certificate_id,
            'lms_name' => $lmsName,
            'platform_name' => $lmsName,
        ]);

        $title = $this->replacePlaceholders($template?->title ?? 'CERTIFICATE OF COMPLETION', $placeholderMap);
        $subTitle = $this->replacePlaceholders($template?->sub_title ?? 'This is to certify that', $placeholderMap);
        $body = $this->replacePlaceholders(
            $template?->body ?? '{{student_name}} has successfully completed {{course_name}} on {{completion_date}}.',
            $placeholderMap
        );

        // Do not gate image/QR rendering behind GD: local data URIs work without it.
        $backgroundImage = $this->imageAsPdfImageSource($template?->background_image);
        $configuredSignaturePath = data_get($setting, 'default_certificate_signature');
        $signatureImage = $this->resolveSignatureImageSource(
            $configuredSignaturePath ?: $template?->signature_image,
            'uploads/website-images/signature.png'
        );
        $qrCodeImage = $this->generateQrCodeDataUri($verificationUrl);
        $logoImage = $this->resolveCompanyLogoImageSource($setting);
        $watermarkImage = $this->resolveWatermarkImageSource($setting, $logoImage);
        $verifiedBadgeImage = $this->resolveVerifiedBadgeImageSource();

        $viewData = [
            'title' => $title,
            'subTitle' => $subTitle,
            'body' => $body,
            'studentName' => $student->name,
            'courseName' => $course->title,
            'completionDate' => formatDate($issueDate),
            'instructorName' => $instructorName,
            'instructorTitle' => $instructorTitle,
            'certificateId' => $certificate->certificate_id,
            'lmsName' => $lmsName,
            'verificationUrl' => $verificationUrl,
            'backgroundImage' => $backgroundImage,
            'signatureImage' => $signatureImage,
            'qrCodeImage' => $qrCodeImage,
            'logoImage' => $logoImage,
            'watermarkImage' => $watermarkImage,
            'verifiedBadgeImage' => $verifiedBadgeImage,
            'plainMode' => false,
        ];

        // We intentionally avoid remote assets for stability and speed.
        $dompdf = new Dompdf([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'isFontSubsettingEnabled' => true,
        ]);

        try {
            $html = view('certificatebuilder::pdf.certificate', $viewData)->render();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'landscape');
            $dompdf->render();
        } catch (\Throwable $th) {
            if (str_contains($th->getMessage(), 'PHP GD extension')) {
                // Step 1 fallback: keep images, but remove GD-sensitive visual effects (e.g. gradients).
                $viewData['plainMode'] = true;
                try {
                    $html = view('certificatebuilder::pdf.certificate', $viewData)->render();
                    $dompdf = new Dompdf([
                        'isRemoteEnabled' => true,
                        'isHtml5ParserEnabled' => true,
                        'isFontSubsettingEnabled' => true,
                    ]);
                    $dompdf->loadHtml($html);
                    $dompdf->setPaper('A4', 'landscape');
                    $dompdf->render();
                } catch (\Throwable $th2) {
                    // Step 2 fallback: generate text-only PDF as a last resort.
                    $viewData['backgroundImage'] = null;
                    $viewData['signatureImage'] = null;
                    $viewData['qrCodeImage'] = null;
                    $viewData['logoImage'] = null;
                    $viewData['watermarkImage'] = null;
                    $viewData['verifiedBadgeImage'] = null;
                    $html = view('certificatebuilder::pdf.certificate', $viewData)->render();
                    $dompdf = new Dompdf([
                        'isRemoteEnabled' => true,
                        'isHtml5ParserEnabled' => true,
                        'isFontSubsettingEnabled' => true,
                    ]);
                    $dompdf->loadHtml($html);
                    $dompdf->setPaper('A4', 'landscape');
                    $dompdf->render();
                }
            } else {
                throw $th;
            }
        }

        $filename = Str::slug($certificate->certificate_id) . '.pdf';
        $relativePath = 'uploads/certificates/' . $filename;
        File::put(public_path($relativePath), $dompdf->output());

        // Keep a diagnostic trail when assets are expected but missing in generated output.
        $assetRequested = !empty($backgroundImage)
            || !empty($signatureImage)
            || !empty($qrCodeImage)
            || !empty($logoImage)
            || !empty($watermarkImage)
            || !empty($verifiedBadgeImage);
        if ($assetRequested && !$this->pdfContainsEmbeddedImage($relativePath)) {
            logger()->warning('Certificate PDF generated without embedded images.', [
                'certificate_id' => $certificate->certificate_id,
                'student_id' => $certificate->student_id,
                'course_id' => $certificate->course_id,
            ]);
        }

        return $relativePath;
    }

    protected function resolveCompletionDate(int $studentId, int $courseId): Carbon
    {
        $lastProgress = CourseProgress::where('user_id', $studentId)
            ->where('course_id', $courseId)
            ->where('watched', 1)
            ->latest('updated_at')
            ->first();

        if ($lastProgress?->updated_at) {
            return Carbon::parse($lastProgress->updated_at);
        }

        $lastPassedQuiz = QuizResult::where('user_id', $studentId)
            ->where('status', 'pass')
            ->whereHas('quiz', fn ($query) => $query->where('course_id', $courseId))
            ->latest('updated_at')
            ->first();

        if ($lastPassedQuiz?->updated_at) {
            return Carbon::parse($lastPassedQuiz->updated_at);
        }

        return now();
    }

    protected function isCourseCompleted(int $studentId, int $courseId): bool
    {
        $totalItems = CourseChapterItem::whereHas('chapter', fn ($query) => $query->where('course_id', $courseId))->count();
        if ($totalItems <= 0) {
            return false;
        }

        $completedItems = CourseProgress::where('user_id', $studentId)
            ->where('course_id', $courseId)
            ->where('watched', 1)
            ->count();

        if ($completedItems < $totalItems) {
            return false;
        }

        return $this->hasPassedRequiredQuizzes($studentId, $courseId);
    }

    protected function hasPassedRequiredQuizzes(int $studentId, int $courseId): bool
    {
        $course = Course::with(['quizzes:id,course_id'])->find($courseId);
        if (!$course || $course->quizzes->isEmpty()) {
            return true;
        }

        foreach ($course->quizzes as $quiz) {
            $hasPass = QuizResult::where('user_id', $studentId)
                ->where('quiz_id', $quiz->id)
                ->where('status', 'pass')
                ->exists();

            if (!$hasPass) {
                return false;
            }
        }

        return true;
    }

    protected function generateUniqueCertificateId(?Course $course = null): string
    {
        $courseCode = $course ? $this->extractCourseCode($course) : 'COURSE';
        $year = now()->format('Y');

        do {
            $candidate = 'DLS-' . $courseCode . '-' . $year . '-' . strtoupper(Str::random(5));
        } while (Certificate::where('certificate_id', $candidate)->exists());

        return $candidate;
    }

    protected function replacePlaceholders(string $content, array $replaceMap): string
    {
        return str_replace(array_keys($replaceMap), array_values($replaceMap), $content);
    }

    protected function buildPlaceholderMap(array $dynamicValues): array
    {
        $replaceMap = [];

        foreach ($dynamicValues as $key => $value) {
            $normalizedValue = (string) $value;
            $replaceMap['[' . $key . ']'] = $normalizedValue;
            $replaceMap['{{' . $key . '}}'] = $normalizedValue;
        }

        return $replaceMap;
    }

    protected function extractCourseCode(Course $course): string
    {
        $sources = [
            (string) $course->slug,
            (string) $course->title,
        ];

        $tokens = [];
        foreach ($sources as $source) {
            $parts = preg_split('/[^A-Za-z0-9]+/', strtoupper($source)) ?: [];
            foreach ($parts as $part) {
                $clean = preg_replace('/[^A-Z0-9]/', '', $part);
                if ($clean !== null && $clean !== '') {
                    $tokens[] = $clean;
                }
            }
        }

        foreach ($tokens as $token) {
            if (strlen($token) >= 3 && preg_match('/[A-Z]/', $token) && preg_match('/\d/', $token)) {
                return substr($token, 0, 8);
            }
        }

        $composed = '';
        foreach ($tokens as $token) {
            $composed .= substr($token, 0, 3);
            if (strlen($composed) >= 8) {
                break;
            }
        }

        if ($composed !== '') {
            return substr($composed, 0, 8);
        }

        return 'COURSE';
    }

    protected function imageAsDataUri(?string $relativePath): ?string
    {
        if (!$relativePath) {
            return null;
        }

        $absolutePath = public_path($relativePath);
        if (!File::exists($absolutePath)) {
            return null;
        }

        $mimeType = File::mimeType($absolutePath) ?: 'image/png';
        $contents = File::get($absolutePath);

        return "data:{$mimeType};base64," . base64_encode($contents);
    }

    protected function imageAsPdfImageSource(?string $relativePath): ?string
    {
        if (!$relativePath) {
            return null;
        }

        $absolutePath = public_path($relativePath);
        if (!File::exists($absolutePath)) {
            return null;
        }

        return $this->imageAsDataUri($relativePath);
    }

    protected function resolveCompanyLogoImageSource(object $setting): ?string
    {
        $footerLogoFromTable = null;
        if (class_exists('\\Modules\\FooterSetting\\app\\Models\\FooterSetting')) {
            try {
                $footerLogoFromTable = \Modules\FooterSetting\app\Models\FooterSetting::query()->value('logo');
            } catch (\Throwable $th) {
                $footerLogoFromTable = null;
            }
        }

        $candidates = [
            $footerLogoFromTable,
            data_get($setting, 'footer_logo'),
            data_get($setting, 'logo'),
            'uploads/website-images/logo.svg',
        ];

        // Prefer raster logo formats for stable PDF rendering.
        foreach ($candidates as $path) {
            if (!$path) {
                continue;
            }

            $ext = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                $resolved = $this->imageAsPdfImageSource((string) $path);
                if ($resolved) {
                    return $resolved;
                }
            }
        }

        // Fallback to whatever is available (including SVG).
        foreach ($candidates as $path) {
            if (!$path) {
                continue;
            }

            $resolved = $this->imageAsPdfImageSource((string) $path);
            if ($resolved) {
                return $resolved;
            }
        }

        return null;
    }

    protected function resolveWatermarkImageSource(object $setting, ?string $resolvedLogoImage = null): ?string
    {
        $footerLogoFromTable = null;
        if (class_exists('\\Modules\\FooterSetting\\app\\Models\\FooterSetting')) {
            try {
                $footerLogoFromTable = \Modules\FooterSetting\app\Models\FooterSetting::query()->value('logo');
            } catch (\Throwable $th) {
                $footerLogoFromTable = null;
            }
        }

        $candidates = [
            $footerLogoFromTable,
            data_get($setting, 'footer_logo'),
            data_get($setting, 'logo'),
            'uploads/website-images/logo.png',
            'uploads/website-images/logo.jpg',
            'uploads/website-images/logo.jpeg',
            'uploads/website-images/logo.webp',
        ];

        foreach ($candidates as $path) {
            if (!$path) {
                continue;
            }

            $ext = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));
            if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                continue;
            }

            $resolved = $this->imageAsPdfImageSource((string) $path);
            if ($resolved) {
                return $resolved;
            }
        }

        return $resolvedLogoImage;
    }

    protected function resolveVerifiedBadgeImageSource(): ?string
    {
        $candidates = [
            'uploads/website-images/verified-badge.png',
            'uploads/website-images/verified-badge.webp',
            'uploads/website-images/verified-badge.jpg',
            'uploads/website-images/verified-badge.jpeg',
        ];

        foreach ($candidates as $path) {
            $resolved = $this->imageAsPdfImageSource($path);
            if ($resolved) {
                return $resolved;
            }
        }

        return null;
    }

    protected function resolveSignatureImageSource(?string $relativePath, ?string $defaultSignaturePath = null): ?string
    {
        $candidatePath = $relativePath;
        if (!$this->isLikelySignatureImage($candidatePath)) {
            $candidatePath = $defaultSignaturePath ?: 'uploads/website-images/signature.png';
        }

        return $this->imageAsPdfImageSource($candidatePath);
    }

    protected function isLikelySignatureImage(?string $relativePath): bool
    {
        if (!$relativePath) {
            return false;
        }

        $absolutePath = public_path($relativePath);
        if (!File::exists($absolutePath)) {
            return false;
        }

        $dimensions = @getimagesize($absolutePath);
        if (!$dimensions || empty($dimensions[0]) || empty($dimensions[1])) {
            return true;
        }

        $width = (int) $dimensions[0];
        $height = (int) $dimensions[1];
        if ($width <= 0 || $height <= 0) {
            return false;
        }

        // Prevent full-certificate or oversized uploads from being treated as signature assets.
        if ($width > 1200 || $height > 500) {
            return false;
        }

        $ratio = $width / $height;

        // Signature images are usually wide and shorter than full certificate backgrounds.
        if ($ratio >= 2.0) {
            return true;
        }

        return $ratio >= 1.7 && $height <= 260;
    }

    protected function generateQrCodeDataUri(string $verificationUrl): ?string
    {
        $qrDirectory = public_path('uploads/certificates/qrcodes');
        if (!File::isDirectory($qrDirectory)) {
            File::makeDirectory($qrDirectory, 0755, true);
        }

        $qrFilename = 'qr-' . md5($verificationUrl) . '.png';
        $qrAbsolutePath = $qrDirectory . DIRECTORY_SEPARATOR . $qrFilename;

        $providers = [
            'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . urlencode($verificationUrl),
            'https://chart.googleapis.com/chart?cht=qr&chs=180x180&chl=' . urlencode($verificationUrl),
            'https://quickchart.io/qr?size=180&text=' . urlencode($verificationUrl),
        ];

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 15,
                'header' => "User-Agent: Mozilla/5.0\r\nAccept: image/png,image/*;q=0.8,*/*;q=0.5\r\n",
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ]);

        foreach ($providers as $qrGeneratorUrl) {
            try {
                $binary = @file_get_contents($qrGeneratorUrl, false, $context);
                if ($binary !== false) {
                    File::put($qrAbsolutePath, $binary);
                    return 'data:image/png;base64,' . base64_encode($binary);
                }
            } catch (\Throwable $th) {
                // Try next provider.
            }
        }

        // Fallback to last successful cached QR file, if available.
        if (File::exists($qrAbsolutePath)) {
            $contents = File::get($qrAbsolutePath);
            return 'data:image/png;base64,' . base64_encode($contents);
        }

        return null;
    }

    protected function pdfContainsEmbeddedImage(?string $relativePath): bool
    {
        if (!$relativePath) {
            return false;
        }

        $absolutePath = public_path($relativePath);
        if (!File::exists($absolutePath)) {
            return false;
        }

        $pdfContents = @File::get($absolutePath);
        if ($pdfContents === false || $pdfContents === null) {
            return false;
        }

        return preg_match('/\/Subtype\s*\/Image/', $pdfContents) === 1;
    }

    
}
