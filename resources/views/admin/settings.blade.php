@extends('layouts.admin')

@section('title', 'Site Settings')
@section('page_title', 'Site Settings')
@section('page_subtitle', 'Configure project title and browser favicon icon')

@section('admin_content')
<div class="row">
    <div class="col-lg-7 col-xl-6">
        <div class="card shadow-sm border" style="border-radius: 1.15rem; background: #ffffff;">
            <div class="card-header bg-white py-3 rounded-top-4">
                <h5 class="font-display mb-0 fw-semibold text-dark">
                    <i class="bi bi-sliders me-2" style="color: #02437a;"></i>General Branding Settings
                </h5>
            </div>

            <div class="card-body p-4">
                @if ($errors->any())
                    <div class="alert alert-danger py-2 small">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-4">
                        <label for="project_title" class="form-label fw-semibold text-dark">
                            Project Title <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            id="project_title"
                            name="project_title"
                            class="form-control @error('project_title') is-invalid @enderror"
                            value="{{ old('project_title', $setting->project_title) }}"
                            placeholder="Enter browser tab project title"
                            maxlength="150"
                            required
                        >
                        <div class="form-text">This title appears in the browser tab across all pages.</div>
                    </div>

                    <div class="mb-4">
                        <label for="favicon" class="form-label fw-semibold text-dark">
                            Favicon Icon
                        </label>
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <div class="border rounded-3 p-2 bg-light d-flex align-items-center justify-content-center" style="width: 3.375rem; height: 3.375rem;">
                                <img
                                    id="faviconPreview"
                                    src="{{ $setting->favicon_path ? asset($setting->favicon_path) : asset('favicon.ico') }}"
                                    alt="Current Favicon"
                                    style="max-width: 2.25rem; max-height: 2.25rem; object-fit: contain;"
                                >
                            </div>
                            <div class="small text-secondary">
                                Current browser tab icon.<br>
                                Allowed: `.ico`, `.png`, `.jpg`, `.svg`, `.webp` (max 2MB).
                            </div>
                        </div>
                        <input
                            type="file"
                            id="favicon"
                            name="favicon"
                            class="form-control @error('favicon') is-invalid @enderror"
                            accept=".ico,.png,.jpg,.jpeg,.svg,.webp"
                        >
                    </div>

                    <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" style="background-color: #02437a; border-color: #02437a;">
                        <i class="bi bi-check2-circle me-1"></i> Save Settings
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('admin_scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(function () {
    $('#favicon').on('change', function (e) {
        const file = e.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
            $('#faviconPreview').attr('src', ev.target.result);
        };
        reader.readAsDataURL(file);
    });

    @if (session('success'))
        Swal.fire({
            icon: 'success',
            title: 'Saved!',
            text: @json(session('success')),
            confirmButtonColor: '#02437a',
            timer: 2500,
            timerProgressBar: true
        });
    @endif
});
</script>
@endpush
