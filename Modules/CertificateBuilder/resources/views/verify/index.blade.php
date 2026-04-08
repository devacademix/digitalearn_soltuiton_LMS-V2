@extends('frontend.layouts.master')

@section('meta_title', __('Certificate Verification'))

@section('contents')
    <x-frontend.breadcrumb :title="__('Certificate Verification')" :links="[['url' => route('home'), 'text' => __('Home')], ['url' => '', 'text' => __('certificate verification')]]" />

    <section class="section-py-120">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="mb-3">{{ __('Verify Certificate') }}</h4>
                            <form method="GET" action="{{ route('certificate.verify') }}" class="row g-2">
                                <div class="col-md-9">
                                    <input type="text" name="certificate_id" class="form-control"
                                        placeholder="{{ __('Enter Certificate ID') }}"
                                        value="{{ $searchCertificateId }}">
                                </div>
                                <div class="col-md-3">
                                    <button class="btn btn-primary w-100">{{ __('Verify') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    @if ($searchCertificateId)
                        <div class="card mt-4">
                            <div class="card-body">
                                @if ($certificate)
                                    <h5 class="mb-3">{{ __('Verification Result') }}</h5>
                                    <p><strong>{{ __('Certificate ID') }}:</strong> {{ $certificate->certificate_id }}</p>
                                    <p><strong>{{ __('Student Name') }}:</strong> {{ $certificate->student?->name }}</p>
                                    <p><strong>{{ __('Course Name') }}:</strong> {{ $certificate->course?->title }}</p>
                                    <p><strong>{{ __('Completion Date') }}:</strong> {{ formatDate($certificate->issue_date) }}</p>
                                    <p>
                                        <strong>{{ __('Certificate Status') }}:</strong>
                                        @if ($certificate->status === 'valid')
                                            <span class="badge badge-success">{{ __('Valid') }}</span>
                                        @else
                                            <span class="badge badge-danger">{{ __('Revoked') }}</span>
                                        @endif
                                    </p>
                                @else
                                    <div class="alert alert-danger mb-0">
                                        {{ __('Certificate not found. Please check the certificate ID and try again.') }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection

