@extends('layouts.app')

@section('title', 'Admin Portal Login')

@push('styles')
<style>
    html, body {
        height: 100dvh;
        max-height: 100dvh;
        overflow: hidden;
        background-color: #f1f5f9 !important;
    }
    .login-wrapper {
        height: 100dvh;
        max-height: 100dvh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: clamp(0.75rem, 2.5dvh, 1.5rem);
        overflow: hidden;
        background-color: #f1f5f9;
    }
    .login-card {
        width: 100%;
        max-width: 27.5rem;
        max-height: 95dvh;
        padding: clamp(1.35rem, 3.2dvh, 2.25rem) clamp(1.25rem, 3.5vw, 2.25rem);
    }
    .admin-login-logo {
        height: clamp(2.6rem, 6.5dvh, 3.9rem);
        width: auto;
        max-width: 82%;
        object-fit: contain;
    }
    .input-icon-group {
        position: relative;
    }
    .input-icon-group .input-icon-left {
        position: absolute;
        left: 0.9rem;
        top: 50%;
        transform: translateY(-50%);
        color: #64748b;
        z-index: 4;
        pointer-events: none;
    }
    .input-icon-group .form-control {
        padding-left: 2.5rem;
        padding-right: 2.5rem;
        height: 2.875rem;
        border-radius: 0.75rem;
        border: 1.5px solid #e2e8f0;
    }
    .input-icon-group .form-control:focus {
        border-color: var(--pharma-navy);
        box-shadow: 0 0 0 3px rgba(2, 67, 122, 0.14);
    }
    .input-icon-group .password-toggle {
        position: absolute;
        right: 0.75rem;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #64748b;
        cursor: pointer;
        padding: 0.25rem;
        z-index: 4;
    }
    .input-icon-group .password-toggle:hover {
        color: var(--pharma-navy);
    }
</style>
@endpush

@section('content')
<div class="login-wrapper">
    <div class="auth-showcase-card login-card">
        <div class="text-center mb-3">
            <div class="mb-2">
                <img
                    src="{{ asset('images/logos.png') }}"
                    alt="Zypcare Lifesciences Private Limited and Svizera Health Care"
                    draggable="false"
                    class="admin-login-logo"
                >
            </div>
            <h3 class="font-display fw-semibold mb-1 text-dark">
                Admin <span class="gradient-title">Portal Login</span>
            </h3>
            <p class="text-secondary small mb-0">Sign in to manage doctor registrations &amp; game scores</p>
        </div>

        <hr class="text-muted opacity-25 mb-3">

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger py-2 small">
                <i class="bi bi-exclamation-circle-fill me-1"></i> {{ $errors->first() }}
            </div>
        @endif

        <form id="adminLoginForm" action="{{ route('admin.login.submit') }}" method="POST" novalidate>
            @csrf

            <div class="mb-3">
                <label for="email" class="form-label fw-semibold small text-dark">
                    Admin Email ID <span class="text-danger">*</span>
                </label>
                <div class="input-icon-group">
                    <i class="bi bi-envelope-fill input-icon-left"></i>
                    <input
                        type="email"
                        class="form-control @error('email') is-invalid @enderror"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="Enter admin email"
                        required
                        autofocus
                    >
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label fw-semibold small text-dark">
                    Password <span class="text-danger">*</span>
                </label>
                <div class="input-icon-group">
                    <i class="bi bi-lock-fill input-icon-left"></i>
                    <input
                        type="password"
                        class="form-control @error('password') is-invalid @enderror"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                    >
                    <button type="button" class="password-toggle" id="togglePassword" aria-label="Toggle password visibility">
                        <i class="bi bi-eye-slash" id="togglePasswordIcon"></i>
                    </button>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remember" name="remember">
                    <label class="form-check-label small text-muted" for="remember">
                        Remember me
                    </label>
                </div>
            </div>

            <div class="d-grid mb-3">
                <button type="submit" class="btn-arcade-primary w-100 py-2 fs-6">
                    <span>Login to Dashboard</span>
                    <i class="bi bi-box-arrow-in-right"></i>
                </button>
            </div>

            <div class="text-center text-muted small">
                <i class="bi bi-shield-fill-check me-1" style="color: var(--pharma-teal);"></i> Authorized Personnel Only
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    $('#togglePassword').on('click', function () {
        const $password = $('#password');
        const $icon = $('#togglePasswordIcon');
        const isPassword = $password.attr('type') === 'password';

        $password.attr('type', isPassword ? 'text' : 'password');
        $icon.toggleClass('bi-eye-slash', !isPassword).toggleClass('bi-eye', isPassword);
    });

    $('#adminLoginForm').validate({
        rules: {
            email: {
                required: true,
                email: true
            },
            password: {
                required: true
            }
        },
        messages: {
            email: {
                required: 'Please enter admin email.',
                email: 'Please enter a valid email address.'
            },
            password: {
                required: 'Please enter password.'
            }
        },
        errorPlacement: function (error, element) {
            error.insertAfter(element.closest('.input-icon-group'));
        },
        highlight: function (element) {
            $(element).addClass('is-invalid');
        },
        unhighlight: function (element) {
            $(element).removeClass('is-invalid');
        }
    });
});
</script>
@endpush
