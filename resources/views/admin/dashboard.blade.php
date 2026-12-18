@extends('layouts.admin')

@section('title', 'Admin Dashboard')
@section('page_title', 'Dashboard')
@section('page_subtitle', 'Doctor registrations & game overview')

@section('admin_content')
<div class="row g-3">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="border-bottom-color: rgba(163, 35, 142, 0.45);">
            <div class="stat-icon" style="background: rgba(163, 35, 142, 0.12); color: #a3238e;">
                <i class="bi bi-person-check-fill"></i>
            </div>
            <div>
                <div class="text-secondary small fw-medium">Total Doctors</div>
                <div class="font-mono-num fs-2 fw-bold text-dark lh-1 mt-1">{{ $totalDoctors }}</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="border-bottom-color: rgba(2, 67, 122, 0.45);">
            <div class="stat-icon" style="background: rgba(2, 67, 122, 0.12); color: #02437a;">
                <i class="bi bi-calendar-check-fill"></i>
            </div>
            <div>
                <div class="text-secondary small fw-medium">Registered Today</div>
                <div class="font-mono-num fs-2 fw-bold text-dark lh-1 mt-1">{{ $todayDoctors }}</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="border-bottom-color: rgba(24, 168, 150, 0.5);">
            <div class="stat-icon" style="background: rgba(24, 168, 150, 0.14); color: #0e7568;">
                <i class="bi bi-trophy-fill"></i>
            </div>
            <div>
                <div class="text-secondary small fw-medium">Games Completed</div>
                <div class="font-mono-num fs-2 fw-bold text-dark lh-1 mt-1">{{ $completedGames }}</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="border-bottom-color: rgba(163, 35, 142, 0.45);">
            <div class="stat-icon" style="background: rgba(2, 67, 122, 0.1); color: #02437a;">
                <i class="bi bi-arrow-repeat"></i>
            </div>
            <div>
                <div class="text-secondary small fw-medium">Total Rounds Played</div>
                <div class="font-mono-num fs-2 fw-bold text-dark lh-1 mt-1">{{ $totalRoundsPlayed }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
