@extends('admin.master_layout')
@section('title')
    <title>{{ __('Issued Certificates') }}</title>
@endsection

@section('admin-content')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <h1>{{ __('Issued Certificates') }}</h1>
                <div class="section-header-breadcrumb">
                    <div class="breadcrumb-item active"><a href="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</a></div>
                    <div class="breadcrumb-item">{{ __('Issued Certificates') }}</div>
                </div>
            </div>

            <div class="section-body">
                <div class="card mt-4">
                    <div class="card-header">
                        <h4>{{ __('All Issued Certificates') }}</h4>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="row mb-4">
                            <div class="col-md-6">
                                <input type="text" name="search" class="form-control"
                                    placeholder="{{ __('Search by student/course/certificate ID') }}"
                                    value="{{ request('search') }}">
                            </div>
                            <div class="col-md-3">
                                <select name="status" class="form-control">
                                    <option value="">{{ __('All Status') }}</option>
                                    <option value="valid" @selected(request('status') === 'valid')>{{ __('Valid') }}</option>
                                    <option value="revoked" @selected(request('status') === 'revoked')>{{ __('Revoked') }}</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button class="btn btn-primary">{{ __('Filter') }}</button>
                                <a href="{{ route('admin.certificate-builder.issued.index') }}"
                                    class="btn btn-secondary">{{ __('Reset') }}</a>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>{{ __('Certificate ID') }}</th>
                                        <th>{{ __('Student') }}</th>
                                        <th>{{ __('Course') }}</th>
                                        <th>{{ __('Issue Type') }}</th>
                                        <th>{{ __('Issue Date') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($certificates as $certificate)
                                        <tr>
                                            <td>{{ $certificate->certificate_id }}</td>
                                            <td>{{ $certificate->student?->name }}</td>
                                            <td>{{ $certificate->course?->title }}</td>
                                            <td>{{ ucfirst($certificate->issue_type) }}</td>
                                            <td>{{ formatDate($certificate->issue_date) }}</td>
                                            <td>
                                                @if ($certificate->status === 'valid')
                                                    <span class="badge badge-success">{{ __('Valid') }}</span>
                                                @else
                                                    <span class="badge badge-danger">{{ __('Revoked') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                <a class="btn btn-info btn-sm"
                                                    href="{{ route('admin.certificate-builder.download', $certificate->id) }}">
                                                    <i class="fa fa-download"></i>
                                                </a>

                                                @if ($certificate->status === 'valid')
                                                    <form class="d-inline"
                                                        action="{{ route('admin.certificate-builder.revoke', $certificate->id) }}"
                                                        method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <button class="btn btn-danger btn-sm"
                                                            onclick="return confirm('{{ __('Are you sure?') }}')">
                                                            <i class="fa fa-ban"></i>
                                                        </button>
                                                    </form>
                                                @endif

                                                <button class="btn btn-warning btn-sm" data-toggle="collapse"
                                                    data-target="#reissue-form-{{ $certificate->id }}">
                                                    <i class="fa fa-sync"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <tr class="collapse" id="reissue-form-{{ $certificate->id }}">
                                            <td colspan="7">
                                                <form class="row"
                                                    action="{{ route('admin.certificate-builder.reissue', $certificate->id) }}"
                                                    method="POST">
                                                    @csrf
                                                    @method('PUT')
                                                    <div class="col-md-4">
                                                        <label>{{ __('Template') }}</label>
                                                        <select name="template_id" class="form-control">
                                                            <option value="">{{ __('Current Template') }}</option>
                                                            @foreach ($templates as $template)
                                                                <option value="{{ $template->id }}">
                                                                    {{ $template->template_name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label>{{ __('Issue Date') }}</label>
                                                        <input type="date" class="form-control" name="issue_date"
                                                            value="{{ $certificate->issue_date?->format('Y-m-d') }}">
                                                    </div>
                                                    <div class="col-md-4 d-flex align-items-end">
                                                        <button class="btn btn-primary">{{ __('Reissue Certificate') }}</button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <x-empty-table :name="__('Certificate')" route="admin.certificate-builder.manual-generator"
                                            create="yes" :message="__('No data found!')" colspan="7"></x-empty-table>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer">
                        {{ $certificates->links() }}
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

