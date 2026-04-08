@extends('admin.master_layout')
@section('title')
    <title>{{ __('Certificate Templates') }}</title>
@endsection

@section('admin-content')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <h1>{{ __('Certificate Templates') }}</h1>
                <div class="section-header-breadcrumb">
                    <div class="breadcrumb-item active"><a href="{{ route('admin.dashboard') }}">{{ __('Dashboard') }}</a></div>
                    <div class="breadcrumb-item">{{ __('Certificate Templates') }}</div>
                </div>
            </div>

            <div class="section-body">
                @php
                    $setting = cache()->get('setting') ?? (object) [];
                    $defaultTitle = old('title', $editTemplate?->title ?: __('CERTIFICATE OF COMPLETION'));
                    $defaultSubTitle = old('sub_title', $editTemplate?->sub_title ?: __('This is to certify that'));
                    $defaultBody = old('body', $editTemplate?->body ?: '{{student_name}} has successfully completed {{course_name}} on {{completion_date}}.');
                    $initialBackground = $editTemplate?->background_image
                        ? asset($editTemplate->background_image)
                        : asset('uploads/website-images/certificate.png');
                    $defaultSignaturePath = data_get($setting, 'default_certificate_signature', 'uploads/website-images/signature.png');
                    $resolvedSignaturePath = $editTemplate?->signature_image ?: $defaultSignaturePath;
                    $initialSignature = is_file(public_path($resolvedSignaturePath)) ? asset($resolvedSignaturePath) : null;
                @endphp

                <div class="row mt-4">
                    <div class="col-lg-5">
                        <div class="card">
                            <div class="card-header">
                                <h4>{{ $editTemplate ? __('Edit Template') : __('Create Template') }}</h4>
                            </div>
                            <div class="card-body">
                                <form method="POST"
                                    action="{{ $editTemplate ? route('admin.certificate-builder.templates.update', $editTemplate->id) : route('admin.certificate-builder.templates.store') }}"
                                    enctype="multipart/form-data">
                                    @csrf
                                    @if ($editTemplate)
                                        @method('PUT')
                                    @endif

                                    <div class="form-group">
                                        <label>{{ __('Template Name') }} <code>*</code></label>
                                        <input type="text" name="template_name" class="form-control"
                                            value="{{ old('template_name', $editTemplate?->template_name) }}" required>
                                    </div>

                                    <div class="form-group">
                                        <label>{{ __('Title') }}</label>
                                        <input type="text" name="title" id="preview_title_input" class="form-control"
                                            value="{{ $defaultTitle }}">
                                    </div>

                                    <div class="form-group">
                                        <label>{{ __('Sub Title') }}</label>
                                        <input type="text" name="sub_title" id="preview_sub_title_input" class="form-control"
                                            value="{{ $defaultSubTitle }}">
                                    </div>

                                    <div class="form-group">
                                        <label>{{ __('Body') }}</label>
                                        <textarea name="body" id="preview_body_input" class="form-control h-150">{{ $defaultBody }}</textarea>
                                    </div>

                                    <div class="form-group">
                                        <label>{{ __('Background Image') }}</label>
                                        <input type="file" name="background_image" id="preview_background_input" class="form-control">
                                    </div>

                                    <div class="form-group">
                                        <label>{{ __('Instructor Signature Image') }}</label>
                                        <input type="file" name="signature_image" id="preview_signature_input" class="form-control">
                                        <small class="text-muted d-block mt-1">
                                            {{ __('If not uploaded, default signature from General Settings will be used.') }}
                                        </small>
                                    </div>

                                    <div class="form-group">
                                        <div class="custom-control custom-checkbox">
                                            <input type="checkbox" class="custom-control-input" id="is_active"
                                                name="is_active" value="1"
                                                {{ old('is_active', $editTemplate?->is_active) ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="is_active">{{ __('Set as Active Template') }}</label>
                                        </div>
                                    </div>

                                    <button class="btn btn-primary">
                                        {{ $editTemplate ? __('Update Template') : __('Create Template') }}
                                    </button>

                                    @if ($editTemplate)
                                        <a href="{{ route('admin.certificate-builder.templates.index') }}"
                                            class="btn btn-secondary">{{ __('Cancel') }}</a>
                                    @endif
                                </form>
                            </div>
                        </div>

                        <div class="alert alert-primary mt-3">
                            <h6>{{ __('Available Placeholders') }}</h6>
                            <p class="mb-0">
                                @{{student_name}}, @{{course_name}}, @{{instructor_name}}, @{{instructor_title}}, @{{completion_date}}, @{{certificate_id}}, @{{lms_name}}
                            </p>
                            <p class="mb-0 mt-2 text-muted">
                                {{ __('Legacy [] placeholders also work for backward compatibility.') }}
                            </p>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="card">
                            <div class="card-header">
                                <h4>{{ __('Live Preview') }}</h4>
                            </div>
                            <div class="card-body">
                                <p class="text-danger text-center mb-3">{{ __('Background size should be around 930px x 600px') }}</p>
                                <div class="template-preview-wrap">
                                    <div id="template_preview" class="template-preview-body"
                                        style="background-image:url('{{ $initialBackground }}')">
                                        <div class="template-preview-content">
                                            <h2 id="preview_title_text">{{ $defaultTitle }}</h2>
                                            <h4 id="preview_sub_title_text">{{ $defaultSubTitle }}</h4>
                                            <div class="student-token">@{{student_name}}</div>
                                            <div class="preview-line"></div>
                                            <p id="preview_body_text">{!! nl2br(e($defaultBody)) !!}</p>
                                        </div>
                                        <div class="template-preview-footer">
                                            <div class="signature-box">
                                                <img id="preview_signature_image" src="{{ $initialSignature }}" alt="signature"
                                                    style="{{ $initialSignature ? '' : 'display:none;' }}">
                                                <div class="signature-line"></div>
                                                <div class="signature-name">@{{instructor_name}}</div>
                                            </div>
                                            <div class="certificate-code">@{{certificate_id}}</div>
                                        </div>
                                    </div>
                                </div>
                                <p class="text-muted text-center mt-3 mb-0">
                                    {{ __('Preview updates live while you type or change images.') }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-2">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h4>{{ __('All Templates') }}</h4>
                            </div>
                            <div class="card-body table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>{{ __('SN') }}</th>
                                            <th>{{ __('Template Name') }}</th>
                                            <th>{{ __('Status') }}</th>
                                            <th>{{ __('Actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($templates as $template)
                                            <tr>
                                                <td>{{ $templates->firstItem() + $loop->index }}</td>
                                                <td>{{ $template->template_name }}</td>
                                                <td>
                                                    @if ($template->is_active)
                                                        <span class="badge badge-success">{{ __('Active') }}</span>
                                                    @else
                                                        <span class="badge badge-secondary">{{ __('Inactive') }}</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <a href="{{ route('admin.certificate-builder.templates.index', ['edit' => $template->id]) }}"
                                                        class="btn btn-warning btn-sm"><i class="fa fa-edit"></i></a>
                                                    <a href="{{ route('admin.certificate-builder.templates.preview', $template->id) }}"
                                                        class="btn btn-info btn-sm" target="_blank"><i class="fa fa-eye"></i></a>
                                                    <a href="javascript:;" class="btn btn-danger btn-sm"
                                                        data-toggle="modal" data-target="#deleteModal"
                                                        onclick="deleteData({{ $template->id }})"><i class="fa fa-trash"></i></a>
                                                </td>
                                            </tr>
                                        @empty
                                            <x-empty-table :name="__('Template')" route="admin.certificate-builder.templates.index"
                                                create="no" :message="__('No data found!')" colspan="4"></x-empty-table>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="card-footer">
                                {{ $templates->links() }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <x-admin.delete-modal />
@endsection

@push('js')
    <script>
        function deleteData(id) {
            $("#deleteForm").attr("action", '{{ url('/admin/certificate-builder/templates') }}' + "/" + id)
        }

        (function() {
            const titleInput = document.getElementById('preview_title_input');
            const subTitleInput = document.getElementById('preview_sub_title_input');
            const bodyInput = document.getElementById('preview_body_input');
            const bgInput = document.getElementById('preview_background_input');
            const signatureInput = document.getElementById('preview_signature_input');

            const titleText = document.getElementById('preview_title_text');
            const subTitleText = document.getElementById('preview_sub_title_text');
            const bodyText = document.getElementById('preview_body_text');
            const previewCard = document.getElementById('template_preview');
            const signatureImage = document.getElementById('preview_signature_image');

            const defaultTitle = @json($defaultTitle);
            const defaultSubTitle = @json($defaultSubTitle);
            const defaultBody = @json($defaultBody);
            const initialBackground = @json($initialBackground);
            const initialSignature = @json($initialSignature);

            const escapeHtml = (unsafe) => {
                const div = document.createElement('div');
                div.textContent = unsafe;
                return div.innerHTML;
            };

            const setLiveText = () => {
                titleText.textContent = titleInput.value.trim() || defaultTitle;
                subTitleText.textContent = subTitleInput.value.trim() || defaultSubTitle;

                const bodyValue = (bodyInput.value || defaultBody).trim() || defaultBody;
                bodyText.innerHTML = escapeHtml(bodyValue).replace(/\n/g, '<br>');
            };

            const readImage = (file, callback) => {
                if (!file) {
                    callback(null);
                    return;
                }
                const reader = new FileReader();
                reader.onload = (event) => callback(event.target.result);
                reader.readAsDataURL(file);
            };

            titleInput.addEventListener('input', setLiveText);
            subTitleInput.addEventListener('input', setLiveText);
            bodyInput.addEventListener('input', setLiveText);

            bgInput.addEventListener('change', function() {
                readImage(this.files[0], function(src) {
                    previewCard.style.backgroundImage = `url('${src || initialBackground}')`;
                });
            });

            signatureInput.addEventListener('change', function() {
                readImage(this.files[0], function(src) {
                    if (src) {
                        signatureImage.src = src;
                        signatureImage.style.display = 'block';
                    } else if (initialSignature) {
                        signatureImage.src = initialSignature;
                        signatureImage.style.display = 'block';
                    } else {
                        signatureImage.style.display = 'none';
                    }
                });
            });

            setLiveText();
        })();
    </script>
@endpush

@push('css')
    <style>
        .template-preview-wrap {
            width: 100%;
            overflow-x: auto;
            display: flex;
            justify-content: center;
        }

        .template-preview-body {
            width: 930px;
            min-height: 600px;
            background-position: center;
            background-size: cover;
            background-repeat: no-repeat;
            position: relative;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 34px 50px 26px;
            color: #111827;
        }

        .template-preview-content {
            text-align: center;
            margin-top: 20px;
        }

        .template-preview-content h2 {
            font-size: 52px;
            font-weight: 800;
            letter-spacing: 1px;
            color: #0c4a9a;
            margin-bottom: 4px;
            text-transform: uppercase;
        }

        .template-preview-content h4 {
            font-size: 30px;
            font-weight: 500;
            margin-bottom: 18px;
            color: #1f2937;
        }

        .template-preview-content .student-token {
            font-size: 38px;
            font-weight: 700;
            margin-bottom: 10px;
            color: #111827;
        }

        .template-preview-content .preview-line {
            width: 320px;
            margin: 8px auto 18px;
            border-top: 2px solid #9ca3af;
        }

        .template-preview-content p {
            max-width: 760px;
            margin: 0 auto;
            font-size: 22px;
            line-height: 1.55;
            color: #374151;
        }

        .template-preview-footer {
            position: absolute;
            left: 50px;
            right: 50px;
            bottom: 28px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }

        .signature-box {
            text-align: left;
            width: 260px;
        }

        .signature-box img {
            max-width: 180px;
            max-height: 70px;
            margin-bottom: 6px;
        }

        .signature-box .signature-line {
            border-top: 2px solid #111827;
            margin-top: 4px;
            width: 220px;
        }

        .signature-box .signature-name {
            font-size: 17px;
            margin-top: 7px;
            color: #111827;
        }

        .certificate-code {
            font-size: 17px;
            font-weight: 600;
            color: #1f2937;
        }
    </style>
@endpush
