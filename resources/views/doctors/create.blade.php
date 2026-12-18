@extends('layouts.app')

@section('title', 'Doctor Registration — Pharma Match Challenge')

@push('styles')
<style>
    html, body {
        height: 100dvh;
        max-height: 100dvh;
        overflow: hidden;
    }
    .client-viewport {
        height: 100dvh;
        max-height: 100dvh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: max(clamp(0.5rem, 2dvh, 1.5rem), env(safe-area-inset-top)) max(clamp(0.75rem, 3vw, 1.5rem), env(safe-area-inset-right)) max(clamp(0.5rem, 2dvh, 1.5rem), env(safe-area-inset-bottom)) max(clamp(0.75rem, 3vw, 1.5rem), env(safe-area-inset-left));
        overflow: hidden;
    }
    .client-container {
        width: 100%;
        max-width: 32.5rem;
        max-height: 96dvh;
    }
    .register-card {
        padding: clamp(1.1rem, 3dvh, 2rem) clamp(1.15rem, 3.5vw, 2.25rem);
        max-height: 95dvh;
        overflow: hidden;
    }
    .register-title {
        font-size: clamp(1.35rem, 3.3dvh, 1.95rem);
        line-height: 1.15;
    }
    .doctor-form-logo {
        height: clamp(2.6rem, 7dvh, 4.2rem);
        width: auto;
        max-width: 82%;
        object-fit: contain;
    }
    .field-group {
        margin-bottom: clamp(0.5rem, 1.45dvh, 0.95rem);
    }
    .field-group .form-label {
        font-size: clamp(0.78rem, 1.6dvh, 0.88rem);
        margin-bottom: clamp(0.15rem, 0.45dvh, 0.3rem);
        color: #1e293b;
        font-weight: 600;
    }
    .input-icon-wrap {
        position: relative;
    }
    .input-icon-wrap .field-icon {
        position: absolute;
        left: 0.85rem;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        pointer-events: none;
        font-size: clamp(0.85rem, 1.8dvh, 1rem);
    }
    .input-icon-wrap .form-control {
        padding-left: 2.35rem;
        height: clamp(2.25rem, 5.2dvh, 2.8rem);
        border-radius: 0.75rem;
        border: 1.5px solid #e2e8f0;
        font-size: clamp(0.95rem, 1.75dvh, 1rem);
        background: #ffffff;
    }
    @media (max-width: 767.98px) {
        .input-icon-wrap .form-control {
            font-size: 16px;
        }
    }
    .input-icon-wrap .form-control:focus {
        border-color: var(--pharma-magenta);
        box-shadow: 0 0 0 3px rgba(163, 35, 142, 0.14);
    }
    .submit-btn {
        height: clamp(2.65rem, 6dvh, 3.25rem);
        font-size: clamp(0.95rem, 2.1dvh, 1.1rem);
    }
    label.error {
        font-size: clamp(0.7rem, 1.35dvh, 0.78rem);
        margin-top: 0.15rem;
    }
</style>
@endpush

@section('content')
<div class="bg-pharma-backdrop" aria-hidden="true">
    @include('partials.festive-backdrop')
</div>

<div class="client-viewport">
    <div class="client-container">
        <div class="auth-showcase-card register-card">
            <div class="text-center mb-2 mb-sm-3">
                <div class="mb-2">
                    <img
                        src="{{ asset('images/logos.png') }}"
                        alt="Zypcare Lifesciences Private Limited and Svizera Health Care"
                        draggable="false"
                        class="doctor-form-logo"
                    >
                </div>
                <span class="pill-badge mb-2">
                    <span class="rounded-circle" style="width: 0.45rem; height: 0.45rem; background: #18a896; display: inline-block;"></span>
                    Interactive Clinical Arcade
                </span>
                <h1 class="font-display register-title fw-semibold text-dark mb-0">
                    Doctor <span class="gradient-title">Registration</span>
                </h1>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger py-1 px-3 small mb-2 rounded-3">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="doctorForm" action="{{ route('doctors.store') }}" method="POST" novalidate>
                @csrf

                <div class="field-group">
                    <label for="doctor_name" class="form-label">
                        Doctor Name <span class="text-danger">*</span>
                    </label>
                    <div class="input-icon-wrap">
                        <i class="bi bi-person-fill field-icon"></i>
                        <input
                            type="text"
                            class="form-control @error('doctor_name') is-invalid @enderror"
                            id="doctor_name"
                            name="doctor_name"
                            value="{{ old('doctor_name') }}"
                            placeholder="Enter doctor full name"
                            maxlength="150"
                            required
                        >
                    </div>
                    @error('doctor_name')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field-group">
                    <label for="mobile_number" class="form-label">
                        Mobile Number <span class="text-danger">*</span>
                    </label>
                    <div class="input-icon-wrap">
                        <i class="bi bi-telephone-fill field-icon"></i>
                        <input
                            type="text"
                            class="form-control @error('mobile_number') is-invalid @enderror"
                            id="mobile_number"
                            name="mobile_number"
                            value="{{ old('mobile_number') }}"
                            placeholder="Enter 10-digit mobile number"
                            maxlength="10"
                            inputmode="numeric"
                            required
                        >
                    </div>
                    @error('mobile_number')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field-group">
                    <label for="degree" class="form-label">
                        Degree <span class="text-danger">*</span>
                    </label>
                    <div class="input-icon-wrap">
                        <i class="bi bi-mortarboard-fill field-icon"></i>
                        <input
                            type="text"
                            class="form-control @error('degree') is-invalid @enderror"
                            id="degree"
                            name="degree"
                            value="{{ old('degree') }}"
                            placeholder="e.g., MBBS, MD, MS"
                            maxlength="150"
                            required
                        >
                    </div>
                    @error('degree')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="field-group mb-3">
                    <label for="city" class="form-label">
                        City <span class="text-danger">*</span>
                    </label>
                    <div class="input-icon-wrap">
                        <i class="bi bi-geo-alt-fill field-icon"></i>
                        <input
                            type="text"
                            class="form-control @error('city') is-invalid @enderror"
                            id="city"
                            name="city"
                            value="{{ old('city') }}"
                            placeholder="Enter city name"
                            maxlength="120"
                            required
                        >
                    </div>
                    @error('city')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn-arcade-primary submit-btn w-100">
                        <span>Proceed to Game</span>
                        <i class="bi bi-arrow-right-circle-fill"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    $('#mobile_number').on('input', function () {
        const cleaned = this.value.replace(/\D/g, '').slice(0, 10);
        if (this.value !== cleaned) {
            this.value = cleaned;
        }
    });

    $.validator.addMethod('exactDigits', function (value, element, length) {
        return this.optional(element) || new RegExp('^\\d{' + length + '}$').test(value.trim());
    }, 'Please enter a valid 10-digit mobile number.');

    $('#doctorForm').validate({
        rules: {
            doctor_name: {
                required: true,
                minlength: 2,
                maxlength: 150
            },
            mobile_number: {
                required: true,
                exactDigits: 10
            },
            degree: {
                required: true,
                minlength: 2,
                maxlength: 150
            },
            city: {
                required: true,
                minlength: 2,
                maxlength: 120
            }
        },
        messages: {
            doctor_name: {
                required: 'Doctor name is required.',
                minlength: 'Doctor name must be at least 2 characters.',
                maxlength: 'Doctor name cannot exceed 150 characters.'
            },
            mobile_number: {
                required: 'Mobile number is required.',
                exactDigits: 'Please enter a valid 10-digit mobile number.'
            },
            degree: {
                required: 'Degree is required.',
                minlength: 'Degree must be at least 2 characters.',
                maxlength: 'Degree cannot exceed 150 characters.'
            },
            city: {
                required: 'City is required.',
                minlength: 'City must be at least 2 characters.',
                maxlength: 'City cannot exceed 120 characters.'
            }
        },
        errorElement: 'label',
        errorPlacement: function (error, element) {
            error.insertAfter(element.closest('.input-icon-wrap'));
        },
        highlight: function (element) {
            $(element).addClass('is-invalid').removeClass('is-valid');
        },
        unhighlight: function (element) {
            $(element).removeClass('is-invalid').addClass('is-valid');
        }
    });
});
</script>
@endpush
