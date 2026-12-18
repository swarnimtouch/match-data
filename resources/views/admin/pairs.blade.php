@extends('layouts.admin')

@section('title', 'Match Pairs')
@section('page_title', 'Match Pairs')
@section('page_subtitle', 'Manage brand logos, USP content, and visibility (minimum 3 visible, maximum 6 pairs)')

@push('admin_styles')
<style>
    .pair-toolbar-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 1.05rem;
        padding: 1rem 1.25rem;
        box-shadow: 0 4px 14px rgba(2, 67, 122, 0.04);
    }
    .pair-admin-card {
        border-radius: 1.15rem;
        background: #ffffff;
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }
    .pair-admin-card.is-hidden-item {
        border-style: dashed !important;
        border-color: #cbd5e1 !important;
        background: #f8fafc;
    }
    .pair-admin-card.is-hidden-item .pair-preview-wrap img {
        opacity: 0.48;
        filter: grayscale(35%);
    }
    .vis-switch-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.42rem;
        padding: 0.2rem 0.55rem 0.2rem 0.28rem;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #475569;
        font-size: 0.76rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.16s ease;
    }
    .vis-switch-track {
        position: relative;
        width: 34px;
        height: 19px;
        border-radius: 999px;
        background: #cbd5e1;
        transition: background-color 0.18s ease;
        flex-shrink: 0;
    }
    .vis-switch-knob {
        position: absolute;
        top: 2px;
        left: 2px;
        width: 15px;
        height: 15px;
        border-radius: 50%;
        background: #ffffff;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.28);
        transition: transform 0.18s ease;
    }
    .vis-switch-btn.is-on {
        background: rgba(16, 185, 129, 0.1);
        border-color: rgba(16, 185, 129, 0.38);
        color: #047857;
    }
    .vis-switch-btn.is-on .vis-switch-track {
        background: #10b981;
    }
    .vis-switch-btn.is-on .vis-switch-knob {
        transform: translateX(15px);
    }
    .vis-switch-btn:hover:not(:disabled) {
        filter: brightness(0.97);
    }
    .vis-switch-btn:disabled {
        opacity: 0.72;
        cursor: not-allowed;
    }
    .pair-preview-wrap {
        position: relative;
        height: 130px;
    }
    .hidden-ribbon-badge {
        position: absolute;
        top: 0.55rem;
        right: 0.55rem;
        background: rgba(15, 23, 42, 0.78);
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.22rem 0.6rem;
        border-radius: 999px;
        pointer-events: none;
    }
</style>
@endpush

@section('admin_content')
@if ($errors->any())
    <div class="alert alert-danger py-2 small mb-3">
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Top Summary & Add Button Toolbar -->
<div class="pair-toolbar-card d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="badge rounded-pill px-3 py-2 fw-semibold" style="background: rgba(2, 67, 122, 0.1); color: #02437a; font-size: 0.85rem;">
            <i class="bi bi-diagram-3-fill me-1"></i> Slots Used: {{ $items->count() }} / {{ $maxItems }}
        </span>
        <span class="badge rounded-pill px-3 py-2 fw-semibold" style="background: rgba(16, 185, 129, 0.12); color: #047857; font-size: 0.85rem;">
            <i class="bi bi-eye-fill me-1"></i> Visible in Game: {{ $activeCount }} (Min {{ $minItems }})
        </span>
        @if ($items->count() - $activeCount > 0)
            <span class="badge rounded-pill px-3 py-2 fw-semibold bg-secondary bg-opacity-10 text-secondary" style="font-size: 0.85rem;">
                <i class="bi bi-eye-slash-fill me-1"></i> Hidden: {{ $items->count() - $activeCount }}
            </span>
        @endif
    </div>

    <div>
        @if ($items->count() < $maxItems)
            <button
                type="button"
                id="openAddPairBtn"
                class="btn btn-primary fw-semibold px-3 py-2"
                style="background-color: #02437a; border-color: #02437a; border-radius: 0.75rem;"
                data-bs-toggle="modal"
                data-bs-target="#addPairModal"
            >
                <i class="bi bi-plus-circle-fill me-1"></i> Add Match Pair ({{ $items->count() }}/{{ $maxItems }})
            </button>
        @else
            <span class="badge rounded-pill px-3 py-2 fw-semibold" style="background: rgba(163, 35, 142, 0.12); color: #a3238e; font-size: 0.85rem;">
                <i class="bi bi-check2-all me-1"></i> Maximum {{ $maxItems }} Pairs Reached
            </span>
        @endif
    </div>
</div>

<div class="row g-4">
    @foreach ($items as $item)
        @php
            $isCurrentOld = (int) old('form_pair_id') === (int) $item->id;
            $isActive = (bool) $item->is_active;
            $isMinimumTotal = $items->count() <= $minItems;
            $isMinVisibleReached = $isActive && $activeCount <= $minItems;
            $cannotDelete = $isMinimumTotal || $isMinVisibleReached;
        @endphp
        <div class="col-md-6 col-xl-4">
            <div class="card shadow-sm border h-100 pair-admin-card {{ $isActive ? '' : 'is-hidden-item' }}">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center gap-2 rounded-top-4">
                    <span class="font-display fw-semibold text-dark text-truncate">
                        #0{{ $loop->iteration }} • {{ $item->product_name }}
                    </span>

                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <form action="{{ route('admin.pairs.toggle', $item) }}" method="POST" class="d-inline m-0">
                            @csrf
                            @method('PATCH')
                            <button
                                type="submit"
                                role="switch"
                                aria-checked="{{ $isActive ? 'true' : 'false' }}"
                                class="vis-switch-btn {{ $isActive ? 'is-on' : 'is-off' }}"
                                {{ $isMinVisibleReached ? 'disabled' : '' }}
                                title="{{ $isMinVisibleReached ? 'At least ' . $minItems . ' match pairs must stay visible' : ($isActive ? 'Visible in game — click to turn Off' : 'Hidden from game — click to turn On') }}"
                            >
                                <span class="vis-switch-track" aria-hidden="true">
                                    <span class="vis-switch-knob"></span>
                                </span>
                                <span>{{ $isActive ? 'Visible' : 'Hidden' }}</span>
                                @if ($isMinVisibleReached)
                                    <i class="bi bi-lock-fill" style="font-size: 0.68rem;"></i>
                                @endif
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div class="rounded-3 border bg-light p-3 mb-3 d-flex align-items-center justify-content-center pair-preview-wrap">
                        <img
                            id="preview-{{ $item->id }}"
                            src="{{ asset($item->logo_path) }}"
                            alt="{{ $item->product_name }}"
                            style="max-width: 85%; max-height: 82%; width: auto; height: auto; object-fit: contain;"
                        >
                        @if (! $isActive)
                            <span class="hidden-ribbon-badge">
                                <i class="bi bi-eye-slash me-1"></i> Hidden in Game
                            </span>
                        @endif
                    </div>

                    <div>
                        <form id="update-form-{{ $item->id }}" action="{{ route('admin.pairs.update', $item) }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="form_pair_id" value="{{ $item->id }}">

                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-dark">
                                    Brand Name <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="text"
                                    name="product_name"
                                    class="form-control form-control-sm"
                                    placeholder="Enter brand name"
                                    value="{{ $isCurrentOld ? old('product_name') : $item->product_name }}"
                                    maxlength="120"
                                    required
                                >
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-dark">
                                    USP / Clinical Benefit <span class="text-danger">*</span>
                                </label>
                                <textarea
                                    name="usp_text"
                                    rows="2"
                                    class="form-control form-control-sm"
                                    placeholder="Enter USP or clinical benefit text"
                                    maxlength="300"
                                    required
                                >{{ $isCurrentOld ? old('usp_text') : $item->usp_text }}</textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small text-dark">
                                    Change Brand Logo
                                </label>
                                <input
                                    type="file"
                                    name="logo"
                                    class="form-control form-control-sm pair-logo-input"
                                    data-preview="#preview-{{ $item->id }}"
                                    accept=".png,.jpg,.jpeg,.webp"
                                >
                                <div class="form-text">PNG, JPG, or WEBP (max 5MB). Transparent PNG recommended.</div>
                            </div>
                        </form>

                        <div class="d-flex gap-2">
                            <button
                                type="submit"
                                form="update-form-{{ $item->id }}"
                                class="btn btn-sm btn-primary py-2 fw-semibold flex-grow-1"
                                style="background-color: #02437a; border-color: #02437a; border-radius: 0.45rem;"
                            >
                                <i class="bi bi-cloud-arrow-up me-1"></i> Update
                            </button>

                            <form id="delete-form-{{ $item->id }}" action="{{ route('admin.pairs.destroy', $item) }}" method="POST" class="m-0">
                                @csrf
                                @method('DELETE')
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-danger py-2 px-3 fw-semibold btn-delete-pair"
                                    style="border-radius: 0.45rem;"
                                    data-form="#delete-form-{{ $item->id }}"
                                    data-title="{{ $item->product_name }}"
                                    {{ $cannotDelete ? 'disabled' : '' }}
                                    title="{{ $isMinimumTotal ? 'At least ' . $minItems . ' match pairs must remain' : ($isMinVisibleReached ? 'At least ' . $minItems . ' visible pairs must stay On before deleting' : 'Delete Match Pair') }}"
                                >
                                    <i class="bi bi-trash3"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<!-- Add New Match Pair Modal -->
<div class="modal fade" id="addPairModal" tabindex="-1" aria-labelledby="addPairModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 1.15rem;">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title font-display fw-semibold text-dark" id="addPairModalLabel">
                    <i class="bi bi-plus-circle-fill me-2" style="color: #02437a;"></i>Add New Match Pair
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form action="{{ route('admin.pairs.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4">
                    <div class="rounded-3 border bg-light p-3 mb-3 d-flex align-items-center justify-content-center" style="height: 130px;">
                        <img
                            id="addPreviewImg"
                            src=""
                            alt="Logo Preview"
                            class="d-none"
                            style="max-width: 85%; max-height: 85%; width: auto; height: auto; object-fit: contain;"
                        >
                        <div id="addPreviewPlaceholder" class="text-center text-secondary small">
                            <i class="bi bi-image d-block fs-3 mb-1"></i>
                            Brand logo preview will appear here
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-dark">
                            Brand Name <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            name="product_name"
                            class="form-control"
                            placeholder="e.g., Doxinate 24"
                            value="{{ !old('form_pair_id') ? old('product_name') : '' }}"
                            maxlength="120"
                            required
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small text-dark">
                            USP / Clinical Benefit <span class="text-danger">*</span>
                        </label>
                        <textarea
                            name="usp_text"
                            rows="2"
                            class="form-control"
                            placeholder="e.g., Instant release & action in NVP"
                            maxlength="300"
                            required
                        >{{ !old('form_pair_id') ? old('usp_text') : '' }}</textarea>
                    </div>

                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                id="addIsActiveSwitch"
                                name="is_active"
                                value="1"
                                checked
                            >
                            <label class="form-check-label fw-semibold small text-dark" for="addIsActiveSwitch">
                                Visible in Game
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="form-label fw-semibold small text-dark">
                            Brand Logo <span class="text-danger">*</span>
                        </label>
                        <input
                            type="file"
                            name="logo"
                            id="addPairLogoInput"
                            class="form-control"
                            accept=".png,.jpg,.jpeg,.webp"
                            required
                        >
                        <div class="form-text">PNG, JPG, or WEBP (max 5MB). Transparent PNG recommended.</div>
                    </div>
                </div>

                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold px-4" style="background-color: #02437a; border-color: #02437a;">
                        <i class="bi bi-plus-circle-fill me-1"></i> Save Pair
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('admin_scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(function () {
    $('.pair-logo-input').on('change', function (e) {
        const file = e.target.files?.[0];
        const target = $(this).data('preview');
        if (!file || !target) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
            $(target).attr('src', ev.target.result);
        };
        reader.readAsDataURL(file);
    });

    $('#addPairLogoInput').on('change', function (e) {
        const file = e.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
            $('#addPreviewImg').attr('src', ev.target.result).removeClass('d-none');
            $('#addPreviewPlaceholder').addClass('d-none');
        };
        reader.readAsDataURL(file);
    });

    $('.btn-delete-pair').on('click', function () {
        const formSelector = $(this).data('form');
        const title = $(this).data('title') || 'this pair';

        Swal.fire({
            icon: 'warning',
            title: 'Delete Match Pair?',
            text: `Are you sure you want to delete "${title}"?`,
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, Delete',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed && formSelector) {
                $(formSelector).trigger('submit');
            }
        });
    });

    @if ($errors->any() && !old('form_pair_id') && !$errors->has('pair_limit') && !$errors->has('pair_guard'))
        const addModalEl = document.getElementById('addPairModal');
        if (addModalEl) {
            new bootstrap.Modal(addModalEl).show();
        }
    @endif

    @if (session('success'))
        Swal.fire({
            icon: 'success',
            title: 'Done!',
            text: @json(session('success')),
            confirmButtonColor: '#02437a',
            timer: 2400,
            timerProgressBar: true
        });
    @endif
});
</script>
@endpush
