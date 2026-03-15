@extends('frontend.student-dashboard.layouts.master')

@section('dashboard-contents')
    <div class="dashboard__content-wrap">
        <div class="dashboard__content-title d-flex justify-content-between">
            <h4 class="title">{{ __('Certificate Details') }}</h4>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>{{ __('Certificate ID') }}:</strong> {{ $certificate->certificate_id }}</p>
                        <p><strong>{{ __('Course') }}:</strong> {{ $certificate->course?->title }}</p>
                        <p><strong>{{ __('Issue Date') }}:</strong> {{ formatDate($certificate->issue_date) }}</p>
                        <p><strong>{{ __('Status') }}:</strong> {{ ucfirst($certificate->status) }}</p>
                        <p><strong>{{ __('Issue Type') }}:</strong> {{ ucfirst($certificate->issue_type) }}</p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>{{ __('Template') }}:</strong> {{ $certificate->template?->template_name ?? __('N/A') }}</p>
                        <p><strong>{{ __('Verification URL') }}:</strong></p>
                        <p>
                            <a href="{{ route('certificate.verify.id', $certificate->certificate_id) }}" target="_blank">
                                {{ route('certificate.verify.id', $certificate->certificate_id) }}
                            </a>
                        </p>
                    </div>
                </div>

                <a href="{{ route('student.certificates.download', $certificate->certificate_id) }}"
                    class="btn btn-primary">{{ __('Download Certificate') }}</a>
                <a href="{{ route('student.certificates.index') }}" class="btn btn-secondary">{{ __('Back') }}</a>
            </div>
        </div>
    </div>
@endsection

