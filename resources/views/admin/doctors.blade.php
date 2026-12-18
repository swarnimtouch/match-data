@extends('layouts.admin')

@section('title', 'Doctor Registrations')
@section('page_title', 'Doctor Registrations')
@section('page_subtitle', 'Manage registered doctors, game results, and export records')

@push('admin_styles')
<link href="https://cdn.datatables.net/2.2.2/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/responsive/3.0.4/css/responsive.bootstrap5.min.css" rel="stylesheet">
<style>
    table.dataTable.dtr-inline.collapsed > tbody > tr > td.dtr-control,
    table.dataTable.dtr-inline.collapsed > tbody > tr > th.dtr-control {
        position: relative !important;
        padding-left: 2.1rem !important;
    }
    table.dataTable.dtr-inline.collapsed > tbody > tr > td.dtr-control:before,
    table.dataTable.dtr-inline.collapsed > tbody > tr > th.dtr-control:before {
        position: absolute !important;
        top: 50% !important;
        left: 0.5rem !important;
        transform: translateY(-50%) !important;
        margin: 0 !important;
        background: transparent !important;
        background-color: transparent !important;
        border: none !important;
        box-shadow: none !important;
        color: #02437a !important;
        content: '▸' !important;
        font-size: 1.35rem !important;
        line-height: 1 !important;
        height: auto !important;
        width: auto !important;
    }
    table.dataTable.dtr-inline.collapsed > tbody > tr.dtr-expanded > td.dtr-control:before,
    table.dataTable.dtr-inline.collapsed > tbody > tr.dtr-expanded > th.dtr-control:before {
        background: transparent !important;
        background-color: transparent !important;
        color: #0e7568 !important;
        content: '▾' !important;
    }
    .btn-excel-green {
        background-color: #16a34a;
        border-color: #15803d;
        color: #ffffff;
        font-weight: 600;
        border-radius: 0.65rem;
    }
    .btn-excel-green:hover {
        background-color: #15803d;
        border-color: #166534;
        color: #ffffff;
    }
    .btn-excel-green:disabled,
    .btn-excel-green.disabled {
        background-color: #86efac;
        border-color: #86efac;
        color: #14532d;
        opacity: 0.65;
        cursor: not-allowed;
        pointer-events: auto;
    }
    .page-item.active .page-link {
        background-color: #02437a;
        border-color: #02437a;
    }
    .dt-length label {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.875rem;
        color: #475569;
        font-weight: 500;
    }
    .dt-length select.form-select {
        border-radius: 0.6rem;
        border: 1.5px solid #cbd5e1;
        padding-right: 2rem;
        font-weight: 600;
        color: #02437a;
        cursor: pointer;
    }
    .dt-length select.form-select:focus {
        border-color: #18a896;
        box-shadow: 0 0 0 3px rgba(24, 168, 150, 0.16);
    }
    .dt-search-wrap {
        position: relative;
        display: inline-flex;
        align-items: center;
    }
    .dt-search-wrap .dt-search-icon {
        position: absolute;
        left: 0.75rem;
        color: #64748b;
        pointer-events: none;
        font-size: 0.88rem;
    }
    .dt-search-wrap input.dt-custom-search {
        padding-left: 2.15rem;
        padding-right: 2rem;
        border-radius: 999px;
        border: 1.5px solid #cbd5e1;
        min-width: 15rem;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, min-width 0.2s ease;
    }
    .dt-search-wrap input.dt-custom-search:focus {
        border-color: #02437a;
        box-shadow: 0 0 0 3px rgba(2, 67, 122, 0.14);
        min-width: 17.5rem;
    }
    .dt-search-clear {
        position: absolute;
        right: 0.55rem;
        background: none;
        border: none;
        color: #94a3b8;
        padding: 0 0.25rem;
        cursor: pointer;
        display: none;
        line-height: 1;
    }
    .dt-search-clear:hover {
        color: #dc2626;
    }
</style>
@endpush

@section('admin_content')
<div class="card shadow-sm" style="border-radius: 1.15rem; background: rgba(255, 255, 255, 0.96);">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2 rounded-top-4">
        <h5 class="font-display mb-0 fw-semibold text-dark">
            <i class="bi bi-table me-2" style="color: #a3238e;"></i>Doctor Listing
        </h5>

        @if ($doctors->isEmpty())
            <button
                type="button"
                id="downloadExcelBtn"
                class="btn btn-sm btn-excel-green px-3 py-2"
                disabled
                title="No doctor records available to export"
            >
                <i class="bi bi-file-earmark-excel me-1"></i> Download Excel
            </button>
        @else
            <a
                id="downloadExcelBtn"
                href="{{ route('admin.doctors.export', ['search' => $search]) }}"
                class="btn btn-sm btn-excel-green px-3 py-2"
            >
                <i class="bi bi-file-earmark-excel me-1"></i> Download Excel
            </a>
        @endif
    </div>

    <div class="card-body p-3">
        <table id="doctorsTable" class="table table-hover table-striped align-middle nowrap w-100">
            <thead class="table-light">
                <tr>
                    <th>Sr. No.</th>
                    <th>Doctor Name</th>
                    <th>Mobile Number</th>
                    <th>Degree</th>
                    <th>City</th>
                    <th>Plays</th>
                    <th>Latest Score</th>
                    <th>Attempts</th>
                    <th>Time Taken</th>
                    <th>Status</th>
                    <th>Registered At (IST)</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($doctors as $doctor)
                    @php
                        $playsPayload = $doctor->gamePlays->map(function ($play) {
                            return [
                                'play_number' => $play->play_number,
                                'score' => $play->score,
                                'attempts' => $play->attempts,
                                'duration' => $play->formatted_duration,
                                'completed_at' => $play->completed_at?->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A') ?? '-',
                            ];
                        })->values();
                    @endphp
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="fw-medium">{{ $doctor->doctor_name }}</td>
                        <td>{{ $doctor->mobile_number }}</td>
                        <td>
                            <span class="badge rounded-pill" style="background: rgba(2, 67, 122, 0.1); color: #02437a;">
                                {{ $doctor->degree }}
                            </span>
                        </td>
                        <td>{{ $doctor->city }}</td>
                        <td data-order="{{ $doctor->game_plays_count }}">
                            @if ($doctor->game_plays_count > 0)
                                <button
                                    type="button"
                                    class="btn btn-sm rounded-pill px-2.5 py-0.5 fw-medium view-plays-btn"
                                    style="background: rgba(2, 67, 122, 0.1); color: #02437a; border: 1px solid rgba(2, 67, 122, 0.2);"
                                    data-doctor-name="{{ $doctor->doctor_name }}"
                                    data-plays='@json($playsPayload)'
                                    title="View all played rounds"
                                >
                                    <i class="bi bi-eye me-1"></i>{{ $doctor->game_plays_count }} {{ $doctor->game_plays_count === 1 ? 'Play' : 'Plays' }}
                                </button>
                            @else
                                <span class="text-muted small">0</span>
                            @endif
                        </td>
                        <td class="font-mono-num">
                            @if ($doctor->score !== null)
                                <span class="badge rounded-pill" style="background: rgba(163, 35, 142, 0.1); color: #a3238e;">
                                    {{ $doctor->score }}
                                </span>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td class="font-mono-num">{{ $doctor->attempts ?? '-' }}</td>
                        <td class="font-mono-num" data-order="{{ $doctor->time_taken_seconds ?? -1 }}">
                            {{ $doctor->formatted_duration }}
                        </td>
                        <td>
                            @if ($doctor->game_completed_at)
                                <span class="badge rounded-pill" style="background: rgba(24, 168, 150, 0.15); color: #0e7568;">
                                    Completed
                                </span>
                            @else
                                <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">
                                    Pending
                                </span>
                            @endif
                        </td>
                        <td class="text-muted small" data-order="{{ $doctor->created_at?->timestamp ?? 0 }}">
                            {{ $doctor->created_at?->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}
                        </td>
                        <td>
                            <form
                                action="{{ route('admin.doctors.destroy', $doctor) }}"
                                method="POST"
                                class="d-inline delete-doctor-form"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="button" class="btn btn-sm btn-outline-danger delete-doctor-btn" title="Delete Doctor">
                                    <i class="bi bi-trash"></i> Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Play History Modal -->
<div class="modal fade" id="playHistoryModal" tabindex="-1" aria-labelledby="playHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 1.15rem; overflow: hidden;">
            <div class="modal-header text-white" style="background: linear-gradient(90deg, #02437a 0%, #a3238e 100%);">
                <div>
                    <h5 class="modal-title font-display mb-0" id="playHistoryModalLabel">Game Play History</h5>
                    <div class="small opacity-75" id="playHistoryDoctorName"></div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-sm-4">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Round</th>
                                <th>Score</th>
                                <th>Attempts</th>
                                <th>Time Taken</th>
                                <th>Completed At (IST)</th>
                            </tr>
                        </thead>
                        <tbody id="playHistoryTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('admin_scripts')
<script src="https://cdn.datatables.net/2.2.2/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.2.2/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/3.0.4/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/3.0.4/js/responsive.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(function () {
    const table = $('#doctorsTable').DataTable({
        responsive: true,
        pageLength: 10,
        lengthMenu: [[10, 25, 50, 100, -1], ['10', '25', '50', '100', 'All']],
        order: [[0, 'asc']],
        language: {
            emptyTable: 'No doctor records found.',
            lengthMenu: 'Show _MENU_ rows',
            search: '',
            searchPlaceholder: 'Search name, mobile, degree, city...'
        },
        columnDefs: [
            { responsivePriority: 1, targets: 1 },
            { responsivePriority: 2, targets: 2 },
            { responsivePriority: 3, targets: 6 },
            { responsivePriority: 4, targets: 11 },
            { orderable: false, searchable: false, targets: 11 }
        ],
        initComplete: function () {
            const $searchContainer = $('.dt-search');
            const $input = $searchContainer.find('input[type="search"]');
            $input.addClass('dt-custom-search');
            $input.wrap('<div class="dt-search-wrap"></div>');
            const $wrap = $input.parent('.dt-search-wrap');
            $wrap.prepend('<i class="bi bi-search dt-search-icon"></i>');
            const $clearBtn = $('<button type="button" class="dt-search-clear" title="Clear search"><i class="bi bi-x-circle-fill"></i></button>');
            $wrap.append($clearBtn);

            $input.on('input', function () {
                $clearBtn.toggle($(this).val().length > 0);
            });
            $clearBtn.on('click', function () {
                $input.val('').trigger('input').focus();
                table.search('').draw();
            });
        }
    });

    const $excelBtn = $('#downloadExcelBtn');
    const syncExcelButtonState = () => {
        if (!$excelBtn.length || $excelBtn.is('button')) return;
        const visibleCount = table.rows({ search: 'applied' }).count();
        const isEmpty = visibleCount === 0;
        $excelBtn.toggleClass('disabled', isEmpty);
        $excelBtn.attr('aria-disabled', isEmpty ? 'true' : 'false');
        $excelBtn.attr('title', isEmpty ? 'No matching doctor records to export' : 'Download Excel');
    };

    syncExcelButtonState();
    table.on('draw', syncExcelButtonState);

    $excelBtn.on('click', function (e) {
        if ($(this).hasClass('disabled') || $(this).is(':disabled')) {
            e.preventDefault();
        }
    });

    $(document).on('click', '.view-plays-btn', function () {
        const doctorName = $(this).data('doctor-name');
        const plays = $(this).data('plays') || [];
        const $tbody = $('#playHistoryTableBody');
        $tbody.empty();

        $('#playHistoryDoctorName').text(`Dr. ${doctorName}`);

        plays.forEach(function (play) {
            const $tr = $('<tr></tr>');
            $tr.append($('<td></td>').html(`<span class="badge rounded-pill" style="background: rgba(2, 67, 122, 0.1); color: #02437a;">Round #${play.play_number}</span>`));
            $tr.append($('<td class="font-mono-num fw-semibold"></td>').text(play.score));
            $tr.append($('<td class="font-mono-num"></td>').text(play.attempts));
            $tr.append($('<td class="font-mono-num"></td>').text(play.duration));
            $tr.append($('<td class="text-muted small"></td>').text(play.completed_at));
            $tbody.append($tr);
        });

        bootstrap.Modal.getOrCreateInstance(document.getElementById('playHistoryModal')).show();
    });

    $(document).on('click', '.delete-doctor-btn', function () {
        const form = $(this).closest('.delete-doctor-form');

        Swal.fire({
            title: 'Are you sure?',
            text: 'This doctor record will be permanently deleted!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#a3238e',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then(function (result) {
            if (result.isConfirmed) {
                form.trigger('submit');
            }
        });
    });

    @if (session('success'))
        Swal.fire({
            icon: 'success',
            title: 'Deleted!',
            text: @json(session('success')),
            confirmButtonColor: '#02437a',
            timer: 2500,
            timerProgressBar: true
        });
    @endif
});
</script>
@endpush
