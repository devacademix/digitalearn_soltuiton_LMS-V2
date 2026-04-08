<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseChapterItem;
use App\Models\CourseProgress;
use App\Models\CourseReview;
use App\Models\QuizResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;
use Modules\CertificateBuilder\app\Services\CertificateService;
use Modules\Order\app\Models\Enrollment;
use Modules\Order\app\Models\Order;

class StudentDashboardController extends Controller {
    public function index(): View {
        $totalEnrolledCourses = Enrollment::where('user_id', userAuth()->id)->count();
        $totalQuizAttempts = QuizResult::where('user_id', userAuth()->id)->count();
        $totalReviews = CourseReview::where('user_id', userAuth()->id)->count();
        $orders = Order::where('buyer_id', userAuth()->id)->orderBy('id', 'desc')->take(10)->get();
        return view('frontend.student-dashboard.index', compact(
            'totalEnrolledCourses',
            'totalQuizAttempts',
            'totalReviews',
            'orders'
        ));
    }

    function enrolledCourses() {
        $enrolls = Enrollment::with(['course' => function ($q) {
            $q->withTrashed();
        }])->where('user_id', userAuth()->id)->orderByDesc('id')->paginate(10);
        return view('frontend.student-dashboard.enrolled-courses.index', compact('enrolls'));
    }

    function quizAttempts() {
        Session::forget('course_slug');
        $quizAttempts = QuizResult::with(['quiz'])->where('user_id', userAuth()->id)->orderByDesc('id')->paginate(10);

        return view('frontend.student-dashboard.quiz-attempts.index', compact('quizAttempts'));
    }

    function downloadCertificate(string $id, CertificateService $certificateService) {
        $course = Course::withTrashed()->find($id);
        if (!$course || (int) $course->certificate !== 1) {
            return abort(404);
        }

        $courseLectureCount = CourseChapterItem::whereHas('chapter', function ($q) use ($course) {
            $q->where('course_id', $course->id);
        })->count();

        $courseLectureCompletedByUser = CourseProgress::where('user_id', userAuth()->id)
            ->where('course_id', $course->id)->where('watched', 1)->count();

        $courseCompletedPercent = $courseLectureCount > 0 ? ($courseLectureCompletedByUser / $courseLectureCount) * 100 : 0;

        if ($courseCompletedPercent < 100) {
            return abort(404);
        }

        $certificate = $certificateService->generateAutomaticIfEligible((int) userAuth()->id, (int) $course->id);

        if (!$certificate) {
            return redirect()->back()->with([
                'alert-type' => 'error',
                'messege' => __('Course is not fully completed yet or quiz pass requirement is missing.'),
            ]);
        }

        if ($certificate->status === 'revoked') {
            return redirect()->back()->with([
                'alert-type' => 'error',
                'messege' => __('Your certificate is revoked. Please contact the administrator.'),
            ]);
        }

        if (!$certificate->pdf_path || !File::exists(public_path($certificate->pdf_path))) {
            $certificate = $certificateService->reissueCertificate($certificate->certificate_id, $certificate->template_id, now());
        }

        if (!$certificate || !$certificate->pdf_path || !File::exists(public_path($certificate->pdf_path))) {
            return redirect()->back()->with([
                'alert-type' => 'error',
                'messege' => __('Certificate file is missing. Please contact the administrator.'),
            ]);
        }

        return response()->download(public_path($certificate->pdf_path), $certificate->certificate_id . '.pdf');
    }
}
