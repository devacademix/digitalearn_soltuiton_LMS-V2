@extends('frontend.student-dashboard.layouts.master')

@section('dashboard-contents')
    <div class="dashboard__content-wrap">
        <div class="dashboard__content-title d-flex justify-content-between">
            <h4 class="title">{{ __('My Certificates') }}</h4>
        </div>

        <div class="row">
            @forelse ($certificates as $certificate)
                <div class="col-md-6">
                    <div class="card mb-4">
                        <div class="card-body">
                            <h6 class="mb-1">{{ $certificate->course?->title }}</h6>
                            <p class="mb-1">{{ __('Certificate ID') }}: {{ $certificate->certificate_id }}</p>
                            <p class="mb-3">{{ __('Issued On') }}: {{ formatDate($certificate->issue_date) }}</p>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('student.certificates.download', $certificate->certificate_id) }}"
                                    class="btn btn-primary btn-sm">{{ __('Download PDF') }}</a>
                                <a href="{{ route('student.certificates.show', $certificate->certificate_id) }}"
                                    class="btn btn-info btn-sm">{{ __('View Details') }}</a>
                                <a href="{{ route('certificate.verify.id', $certificate->certificate_id) }}"
                                    class="btn btn-outline-secondary btn-sm" target="_blank">{{ __('Share Link') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="alert alert-info">{{ __('No certificates found yet.') }}</div>
                </div>
            @endforelse
        </div>

        <div class="mt-3">
            {{ $certificates->links() }}
        </div>
    </div>
@endsection

