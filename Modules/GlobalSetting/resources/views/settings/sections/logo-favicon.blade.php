<div class="tab-pane fade" id="logo_favicon_tab" role="tabpanel">
    <form action="{{ route('admin.update-logo-favicon') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row justify-content-center">

        <div class="form-group col-lg-4">
            <label>{{ __('Logo') }} <code>({{ __('Recommended') }}: 155X40 PX)</code></label>
            <div id="image-preview-1" class="image-preview">
                <label for="image-upload-1" id="image-label-1">{{ __('Image') }}</label>
                <input type="file" name="logo" id="image-upload-1">
            </div>
            @error('logo')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group col-lg-4">
            <label>{{ __('Favicon') }} <code>({{ __('Recommended') }}: 64X64 PX)</code></label>
            <div id="image-preview-2" class="image-preview">
                <label for="image-upload-2" id="image-label-2">{{ __('Image') }}</label>
                <input type="file" name="favicon" id="image-upload-2">
            </div>
            @error('favicon')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group col-lg-4">
            <label>{{ __('Preloader') }} <code>({{ __('Recommended') }}: 40X40 PX)</code></label>
            <div id="image-preview-3" class="image-preview">
                <label for="image-upload-3" id="image-label-3">{{ __('Image') }}</label>
                <input type="file" name="preloader" id="image-upload-3">
            </div>
            @error('preloader')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group col-lg-4">
            <label>{{ __('Footer Logo') }} <code>({{ __('Recommended') }}: 150X40 PX)</code></label>
            <div id="image-preview-footer" class="image-preview">
                <label for="image-upload-footer" id="image-label-footer">{{ __('Image') }}</label>
                <input type="file" name="footer_logo" id="image-upload-footer">
            </div>
            @error('footer_logo')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group col-lg-4">
            <label>{{ __('Default Certificate Signature') }} <code>({{ __('Recommended') }}: 300X100 PX)</code></label>
            <div id="image-preview-certificate-signature" class="image-preview">
                <label for="image-upload-certificate-signature" id="image-label-certificate-signature">{{ __('Image') }}</label>
                <input type="file" name="default_certificate_signature" id="image-upload-certificate-signature">
            </div>
            @error('default_certificate_signature')
                <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group col-lg-4">
            <label>{{ __('Default Instructor Name') }}</label>
            <input type="text" class="form-control" name="default_certificate_instructor_name"
                value="{{ old('default_certificate_instructor_name', data_get($setting, 'default_certificate_instructor_name', 'Digitalearn Solution')) }}">
        </div>

        <div class="form-group col-lg-4">
            <label>{{ __('Default Instructor Title') }}</label>
            <input type="text" class="form-control" name="default_certificate_instructor_title"
                value="{{ old('default_certificate_instructor_title', data_get($setting, 'default_certificate_instructor_title', 'Academic Director, Digitalearn Solution')) }}">
        </div>
        </div>

       
        <button class="btn btn-primary">{{ __('Update') }}</button>
    </form>
</div>
