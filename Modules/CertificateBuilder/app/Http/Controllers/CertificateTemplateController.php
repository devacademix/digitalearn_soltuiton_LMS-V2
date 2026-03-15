<?php

namespace Modules\CertificateBuilder\app\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Modules\CertificateBuilder\app\Models\CertificateTemplate;

class CertificateTemplateController extends Controller
{
    public function index(Request $request)
    {
        checkAdminHasPermissionAndThrowException('course.certificate.management');

        $templates = CertificateTemplate::latest('id')->paginate(10);
        $editTemplate = null;

        if ($request->filled('edit')) {
            $editTemplate = CertificateTemplate::find($request->edit);
        }

        return view('certificatebuilder::templates.index', compact('templates', 'editTemplate'));
    }

    public function store(Request $request)
    {
        checkAdminHasPermissionAndThrowException('course.certificate.management');

        $data = $request->validate([
            'template_name' => ['required', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'sub_title' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'background_image' => ['nullable', 'image', 'max:4096'],
            'signature_image' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (!empty($data['is_active'])) {
            CertificateTemplate::query()->update(['is_active' => 0]);
        }

        $template = CertificateTemplate::create([
            'template_name' => $data['template_name'],
            'title' => $data['title'] ?? null,
            'sub_title' => $data['sub_title'] ?? null,
            'body' => $data['body'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        if ($request->hasFile('background_image')) {
            $template->background_image = file_upload($request->file('background_image'), 'uploads/certificates/templates/');
        }

        if ($request->hasFile('signature_image')) {
            $template->signature_image = file_upload($request->file('signature_image'), 'uploads/certificates/templates/');
        }

        $template->save();

        return redirect()->route('admin.certificate-builder.templates.index')
            ->with(['messege' => __('Certificate template created successfully'), 'alert-type' => 'success']);
    }

    public function update(Request $request, CertificateTemplate $template)
    {
        checkAdminHasPermissionAndThrowException('course.certificate.management');

        $data = $request->validate([
            'template_name' => ['required', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'sub_title' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'background_image' => ['nullable', 'image', 'max:4096'],
            'signature_image' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (!empty($data['is_active'])) {
            CertificateTemplate::query()->where('id', '!=', $template->id)->update(['is_active' => 0]);
        }

        $template->update([
            'template_name' => $data['template_name'],
            'title' => $data['title'] ?? null,
            'sub_title' => $data['sub_title'] ?? null,
            'body' => $data['body'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        if ($request->hasFile('background_image')) {
            $template->background_image = file_upload(
                $request->file('background_image'),
                'uploads/certificates/templates/',
                $template->background_image
            );
        }

        if ($request->hasFile('signature_image')) {
            $template->signature_image = file_upload(
                $request->file('signature_image'),
                'uploads/certificates/templates/',
                $template->signature_image
            );
        }

        $template->save();

        return redirect()->route('admin.certificate-builder.templates.index')
            ->with(['messege' => __('Certificate template updated successfully'), 'alert-type' => 'success']);
    }

    public function destroy(CertificateTemplate $template)
    {
        checkAdminHasPermissionAndThrowException('course.certificate.management');

        if ($template->background_image && File::exists(public_path($template->background_image))) {
            File::delete(public_path($template->background_image));
        }
        if ($template->signature_image && File::exists(public_path($template->signature_image))) {
            File::delete(public_path($template->signature_image));
        }

        $template->delete();

        return redirect()->route('admin.certificate-builder.templates.index')
            ->with(['messege' => __('Certificate template deleted successfully'), 'alert-type' => 'success']);
    }

    public function preview(CertificateTemplate $template)
    {
        checkAdminHasPermissionAndThrowException('course.certificate.management');
        $certificateId = 'DLS-AZ304-' . now()->format('Y') . '-9XH23';
        $verificationUrl = route('certificate.verify.id', ['certificateId' => $certificateId]);
        $setting = cache()->get('setting') ?? (object) [];
        $lmsName = $setting->app_name ?? 'Digitalearn Solution';
        $instructorName = data_get($setting, 'default_certificate_instructor_name', $lmsName);
        $instructorTitle = data_get($setting, 'default_certificate_instructor_title', 'Academic Director, Digitalearn Solution');
        $footerLogoFromTable = null;
        if (class_exists('\\Modules\\FooterSetting\\app\\Models\\FooterSetting')) {
            try {
                $footerLogoFromTable = \Modules\FooterSetting\app\Models\FooterSetting::query()->value('logo');
            } catch (\Throwable $th) {
                $footerLogoFromTable = null;
            }
        }
        $logoPath = $footerLogoFromTable ?: (data_get($setting, 'footer_logo') ?: data_get($setting, 'logo', 'uploads/website-images/logo.svg'));
        $watermarkPath = $this->resolveRasterWatermarkPath($setting, $logoPath);

        $replaceMap = $this->buildPlaceholderMap([
            'student_name' => 'John Doe',
            'course_name' => 'Advanced Laravel Development',
            'course' => 'Advanced Laravel Development',
            'instructor_name' => $instructorName,
            'instructor_title' => $instructorTitle,
            'completion_date' => formatDate(now()),
            'date' => formatDate(now()),
            'certificate_id' => $certificateId,
            'lms_name' => $lmsName,
            'platform_name' => $lmsName,
        ]);

        $title = str_replace(array_keys($replaceMap), array_values($replaceMap), $template->title ?? 'CERTIFICATE OF COMPLETION');
        $subTitle = str_replace(array_keys($replaceMap), array_values($replaceMap), $template->sub_title ?? 'This is to certify that');
        $body = str_replace(array_keys($replaceMap), array_values($replaceMap), $template->body ?? '{{student_name}} has successfully completed {{course_name}}.');

        return view('certificatebuilder::pdf.certificate', [
            'title' => $title,
            'subTitle' => $subTitle,
            'body' => $body,
            'studentName' => 'John Doe',
            'courseName' => 'Advanced Laravel Development',
            'completionDate' => formatDate(now()),
            'instructorName' => $instructorName,
            'instructorTitle' => $instructorTitle,
            'certificateId' => $certificateId,
            'lmsName' => $lmsName,
            'verificationUrl' => $verificationUrl,
            'backgroundImage' => $this->imageAsDataUri($template->background_image),
            'signatureImage' => $this->imageAsPdfImageSource(
                data_get($setting, 'default_certificate_signature') ?: ($template->signature_image ?: 'uploads/website-images/signature.png')
            ),
            'qrCodeImage' => $this->generatePreviewQrCodeDataUri($verificationUrl),
            'logoImage' => $this->imageAsPdfImageSource($logoPath),
            'watermarkImage' => $this->imageAsPdfImageSource($watermarkPath),
            'verifiedBadgeImage' => $this->resolvePreviewVerifiedBadgeImage(),
        ]);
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

    protected function imageAsDataUri(?string $relativePath): ?string
    {
        if (!$relativePath || !File::exists(public_path($relativePath))) {
            return null;
        }

        $mimeType = File::mimeType(public_path($relativePath)) ?: 'image/png';
        $contents = File::get(public_path($relativePath));

        return "data:{$mimeType};base64," . base64_encode($contents);
    }

    protected function imageAsPdfImageSource(?string $relativePath): ?string
    {
        if (!$relativePath || !File::exists(public_path($relativePath))) {
            return null;
        }

        return $this->imageAsDataUri($relativePath);
    }

    protected function generatePreviewQrCodeDataUri(string $verificationUrl): ?string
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
                // Keep preview usable even if QR service is unreachable.
            }
        }

        if (File::exists($qrAbsolutePath)) {
            $contents = File::get($qrAbsolutePath);
            return 'data:image/png;base64,' . base64_encode($contents);
        }

        return null;
    }

    protected function resolveRasterWatermarkPath(object $setting, ?string $logoPath = null): ?string
    {
        $candidates = [
            data_get($setting, 'footer_logo'),
            data_get($setting, 'logo'),
            $logoPath,
            'uploads/website-images/logo.png',
            'uploads/website-images/logo.jpg',
            'uploads/website-images/logo.jpeg',
            'uploads/website-images/logo.webp',
        ];

        foreach ($candidates as $candidate) {
            if (!$candidate || !File::exists(public_path($candidate))) {
                continue;
            }

            $ext = strtolower(pathinfo((string) $candidate, PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                return (string) $candidate;
            }
        }

        return $logoPath;
    }

    protected function resolvePreviewVerifiedBadgeImage(): ?string
    {
        $candidates = [
            'uploads/website-images/verified-badge.png',
            'uploads/website-images/verified-badge.webp',
            'uploads/website-images/verified-badge.jpg',
            'uploads/website-images/verified-badge.jpeg',
        ];

        foreach ($candidates as $candidate) {
            $resolved = $this->imageAsDataUri($candidate);
            if ($resolved) {
                return $resolved;
            }
        }

        return null;
    }
}
