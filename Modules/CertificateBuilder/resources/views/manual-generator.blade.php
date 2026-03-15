@extends('admin.master_layout')
@section('title')
    <title>{{ __('Manual Certificate Generator') }}</title>
@endsection

@section('admin-content')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <h1>{{ __('Manual Certificate Generator') }}</h1>
                <div class="section-header-breadcrumb">
                    <div class="breadcrumb-item active"><a href="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</a></div>
                    <div class="breadcrumb-item">{{ __('Manual Generator') }}</div>
                </div>
            </div>

            <div class="section-body">
                @if (isset($gdAvailable) && !$gdAvailable)
                    <div class="alert alert-warning mt-2">
                        <strong>{{ __('PDF image rendering is limited because PHP GD is disabled on the web server.') }}</strong>
                        <div class="mt-1">
                            {{ __('Enable the GD extension in web PHP to show signature, logo and QR in generated certificates.') }}
                        </div>
                    </div>
                @endif

                <div class="row mt-4">
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h4>{{ __('Generate For One Student') }}</h4>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="{{ route('admin.certificate-builder.manual-generate.single') }}">
                                    @csrf
                                    <div class="form-group">
                                        <label>{{ __('Student') }}</label>
                                        <select name="student_id" class="form-control" required>
                                            <option value="">{{ __('Select') }}</option>
                                            @foreach ($students as $student)
                                                <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->email }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>{{ __('Course') }}</label>
                                        <select name="course_id" class="form-control" required>
                                            <option value="">{{ __('Select') }}</option>
                                            @foreach ($courses as $course)
                                                <option value="{{ $course->id }}">{{ $course->title }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>{{ __('Template') }}</label>
                                        <select name="template_id" class="form-control">
                                            <option value="">{{ __('Use Active Template') }}</option>
                                            @foreach ($templates as $template)
                                                <option value="{{ $template->id }}">{{ $template->template_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>{{ __('Issue Date') }}</label>
                                        <input type="date" name="issue_date" class="form-control">
                                    </div>
                                    <button class="btn btn-primary">{{ __('Generate') }}</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h4>{{ __('Bulk Generate') }}</h4>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="{{ route('admin.certificate-builder.manual-generate.bulk') }}">
                                    @csrf
                                    <div class="form-group">
                                        <label>{{ __('Students') }}</label>
                                        <select name="student_ids[]" class="form-control" multiple size="8" required>
                                            @foreach ($students as $student)
                                                <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->email }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>{{ __('Course') }}</label>
                                        <select name="course_id" class="form-control" required>
                                            <option value="">{{ __('Select') }}</option>
                                            @foreach ($courses as $course)
                                                <option value="{{ $course->id }}">{{ $course->title }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>{{ __('Template') }}</label>
                                        <select name="template_id" class="form-control">
                                            <option value="">{{ __('Use Active Template') }}</option>
                                            @foreach ($templates as $template)
                                                <option value="{{ $template->id }}">{{ $template->template_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>{{ __('Issue Date') }}</label>
                                        <input type="date" name="issue_date" class="form-control">
                                    </div>
                                    <button class="btn btn-primary">{{ __('Generate Bulk') }}</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h4>{{ __('Upload External PDF') }}</h4>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="{{ route('admin.certificate-builder.manual-upload') }}"
                                    enctype="multipart/form-data">
                                    @csrf
                                    <div class="form-group">
                                        <label>{{ __('Student') }}</label>
                                        <select name="student_id" class="form-control" required>
                                            <option value="">{{ __('Select') }}</option>
                                            @foreach ($students as $student)
                                                <option value="{{ $student->id }}">{{ $student->name }} ({{ $student->email }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>{{ __('Course') }}</label>
                                        <select name="course_id" class="form-control" required>
                                            <option value="">{{ __('Select') }}</option>
                                            @foreach ($courses as $course)
                                                <option value="{{ $course->id }}">{{ $course->title }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>{{ __('Template') }}</label>
                                        <select name="template_id" class="form-control">
                                            <option value="">{{ __('Optional') }}</option>
                                            @foreach ($templates as $template)
                                                <option value="{{ $template->id }}">{{ $template->template_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>{{ __('Issue Date') }}</label>
                                        <input type="date" name="issue_date" class="form-control">
                                    </div>
                                    <div class="form-group">
                                        <label>{{ __('Certificate PDF') }}</label>
                                        <input type="file" name="certificate_pdf" class="form-control" accept="application/pdf" required>
                                    </div>
                                    <button class="btn btn-primary">{{ __('Upload & Assign') }}</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h4>{{ __('Bulk Generate by Google Sheet (CSV)') }}</h4>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="{{ route('admin.certificate-builder.manual-generate.bulk-sheet') }}"
                                    enctype="multipart/form-data">
                                    @csrf

                                    <div class="alert alert-info mb-4">
                                        <strong>{{ __('Google Sheets Steps:') }}</strong><br>
                                        {{ __('Open your sheet and download as CSV (File > Download > Comma Separated Values).') }}<br>
                                        {{ __('Required header: student_id or student_email. You can also add course_id, template_id, issue_date.') }}
                                    </div>

                                    <div class="form-group">
                                        <label>{{ __('Upload CSV File') }} <span class="text-danger">*</span></label>
                                        <input type="file" name="sheet_file" class="form-control" accept=".csv,.txt" required>
                                        <small class="text-muted">
                                            {{ __('Example headers: student_email, course_id, template_id, issue_date') }}
                                        </small>
                                    </div>

                                    <div class="form-group">
                                        <label>{{ __('Default Course (Optional)') }}</label>
                                        <select name="course_id" class="form-control">
                                            <option value="">{{ __('Use per-row course_id from sheet') }}</option>
                                            @foreach ($courses as $course)
                                                <option value="{{ $course->id }}">{{ $course->title }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label>{{ __('Default Template (Optional)') }}</label>
                                        <select name="template_id" class="form-control">
                                            <option value="">{{ __('Use Active Template / per-row template_id') }}</option>
                                            @foreach ($templates as $template)
                                                <option value="{{ $template->id }}">{{ $template->template_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label>{{ __('Default Issue Date (Optional)') }}</label>
                                        <input type="date" name="issue_date" class="form-control">
                                    </div>

                                    <button class="btn btn-primary">{{ __('Generate from Sheet') }}</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
