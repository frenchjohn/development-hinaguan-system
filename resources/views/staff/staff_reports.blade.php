<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Staff Shift & Activity Report — Hinaguan Nature Park</title>
    <script>
        // Prevent flash of wrong theme by setting theme immediately
        (function() {
            const theme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
    <link rel="icon" type="image/jpeg" href="{{ asset('storage/design_images/main_logo.jpeg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=montserrat:400,500,600,700|playfair-display:400,500,600,700|poppins:300,400,500,600,700" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite([
        'resources/css/app.css',
        'resources/components/css_js/header.css',
        'resources/components/css_js/staff_sidemenu.css',
        'resources/css/chatbot.css',
        'resources/css/staff_css/staff_shared.css',
        'resources/components/css_js/header.js',
        'resources/components/css_js/sidemenu.js',
        'resources/js/staff_js/staff_reports.js',
        'resources/js/staff_chatbot.js',
    ])
    <style>
        body.staff-portal {
            background-color: #ebf3ec !important;
        }
        [data-theme="dark"] body.staff-portal {
            background-color: #0f1110 !important;
        }
        body.staff-portal .dash-layout,
        body.staff-portal .dash-main,
        body.staff-portal .dash-content {
            background: transparent !important;
            background-color: transparent !important;
            background-image: none !important;
        }
        body.staff-portal .dash-main {
            position: relative !important;
            min-height: 100vh;
            z-index: 0;
        }
        body.staff-portal .dash-main::before {
            content: '' !important;
            display: block !important;
            position: fixed !important;
            top: 0 !important;
            left: var(--dash-sidebar-w, 10rem) !important;
            right: 0 !important;
            bottom: 0 !important;
            width: auto !important;
            height: 100vh !important;
            z-index: -1 !important;
            pointer-events: none !important;
            background-color: #ebf3ec !important;
            background-image: linear-gradient(rgba(255, 255, 255, 0.4), rgba(255, 255, 255, 0.3)), url('{{ asset('storage/design_images/staff-admin-background-image.jpeg') }}') !important;
            background-size: 100% 100% !important;
            background-position: center center !important;
            background-repeat: no-repeat !important;
            filter: none !important;
            -webkit-filter: none !important;
            opacity: 1 !important;
            transition: left 0.25s ease !important;
        }
        .dash-layout.sidebar-collapsed .dash-main::before {
            left: 0 !important;
        }
        @media (max-width: 992px) {
            body.staff-portal .dash-main::before {
                left: 0 !important;
            }
        }
        [data-theme="dark"] body.staff-portal .dash-main::before {
            background-color: #0f1110 !important;
            background-image: linear-gradient(rgba(15, 17, 16, 0.94), rgba(15, 17, 16, 0.97)), url('{{ asset('storage/design_images/staff-admin-background-image.jpeg') }}') !important;
            filter: none !important;
            -webkit-filter: none !important;
            opacity: 1 !important;
        }
        body.staff-portal .dash-content {
            position: relative !important;
            z-index: 1 !important;
        }
        body.staff-portal [class*="backdrop-blur"] {
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
        }
        @media print {
            body.staff-portal .dash-main::before {
                display: none !important;
            }
        }
    </style>
</head>
<body class="antialiased staff-portal text-[#1c2b22] dark:text-[#f3f4f6]">
    <div class="dash-layout min-h-screen flex bg-transparent print:hidden">
        <x-staff_sidemenu active="reports" userName="{{ session('auth_user.name') ?? 'Staff User' }}" userRole="Staff" />

        <div class="dash-main flex-1 flex flex-col min-w-0 relative min-h-screen z-0 bg-transparent">
            <x-header
                title="Staff Shift & Activity Report"
                subtitle="Personal shift performance, cash collections, and guest transaction ledger"
            />

            <main class="dash-content w-full min-w-0 p-4 sm:p-6 space-y-6">

                {{-- UNIFIED EXECUTIVE SHIFT TOOLBAR & FILTER CONSOLE --}}
                <div class="mb-6 rounded-2xl border border-glass-border bg-glass p-5 shadow-glass">
                    {{-- Row 1: Staff Identity & Primary Shift Actions --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-glass-border">
                        {{-- Staff Identity Left Column --}}
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="m-0 text-xl font-bold text-hp-text tracking-tight">{{ $staffName }}</h1>
                                <span class="inline-flex items-center rounded-md bg-black/5 dark:bg-white/10 px-2 py-0.5 text-xs font-semibold text-hp-text-muted">
                                    Staff ID #{{ $staffId }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-md {{ $currentSession === 'Daytime' ? 'bg-amber-500/15 text-amber-700 dark:text-amber-300' : 'bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' }} px-2.5 py-0.5 text-xs font-semibold">
                                    @if($currentSession === 'Daytime')
                                        <i class="bi bi-sun-fill text-[0.7rem] text-amber-500"></i> Daytime Session (08:00 AM – 05:00 PM)
                                    @else
                                        <i class="bi bi-moon-stars-fill text-[0.7rem] text-indigo-400"></i> Overnight Session (05:00 PM – 08:00 AM)
                                    @endif
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-xs text-hp-text-muted">
                                <span class="inline-flex items-center gap-1">
                                    <i class="bi bi-calendar3"></i> {{ now()->format('l, F j, Y') }}
                                </span>
                                <span>&bull;</span>
                                <span id="filterViewingText">Viewing: <strong class="text-hp-text font-semibold">{{ ucwords(str_replace('_', ' ', $preset)) }}</strong> ({{ $filterFrom ? \Carbon\Carbon::parse($filterFrom)->format('M d, Y') : 'Start' }} &rarr; {{ $filterTo ? \Carbon\Carbon::parse($filterTo)->format('M d, Y') : 'End' }})</span>
                            </div>
                        </div>

                        {{-- Action Buttons Right Column --}}
                        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                            {{-- Shift Activity Ledger Modal Trigger --}}
                            <button type="button" id="openLedgerBtn" class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-glass-border bg-white/80 dark:bg-black/20 hover:bg-glass-hover px-3.5 py-2 text-xs font-bold text-hp-text shadow-xs transition-colors">
                                <i class="bi bi-journal-text text-sm text-[#1c5c3c] dark:text-[#6ab88c]"></i>
                                <span>Shift Activity Ledger</span>
                                <span id="ledgerCountBadge" class="rounded-full bg-[#1c5c3c]/10 dark:bg-emerald-500/20 text-[#1c5c3c] dark:text-[#6ab88c] px-2 py-0.5 text-[0.7rem] font-bold">{{ $ledgerRows->count() }}</span>
                            </button>

                            {{-- Handover Slip Modal Trigger --}}
                            <button type="button" id="openHandoverModalBtn" class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-[#1c5c3c] hover:bg-[#15462e] px-3.5 py-2 text-xs font-bold text-white shadow-xs transition-colors">
                                <i class="bi bi-printer text-sm"></i>
                                <span>Print Handover Slip</span>
                            </button>

                            {{-- Manual Refresh Button --}}
                            <button type="button" id="manualRefreshReportsBtn" class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-glass-border bg-white/80 dark:bg-black/20 hover:bg-glass-hover hover:border-emerald-500/40 px-3.5 py-2 text-xs font-bold text-hp-text shadow-xs transition-all active:scale-95" title="Refresh report metrics & activity">
                                <i class="bi bi-arrow-clockwise text-sm text-[#1c5c3c] dark:text-[#6ab88c] transition-transform duration-300" id="refreshReportsIcon"></i>
                                <span id="refreshReportsBtnText">Refresh</span>
                            </button>
                        </div>
                    </div>

                    {{-- Row 2: Streamlined Filter Bar --}}
                    <form method="GET" action="{{ route('staff.reports') }}" id="reportFilterForm" class="pt-4">
                        <input type="hidden" name="preset" id="presetInput" value="{{ $preset }}">
                        <input type="hidden" name="date_from" id="dateFromInput" value="{{ $filterFrom }}">
                        <input type="hidden" name="date_to" id="dateToInput" value="{{ $filterTo }}">
                        <input type="hidden" name="session" id="sessionInput" value="{{ $sessionFilter }}">

                        <div class="flex flex-wrap items-center justify-between gap-3">
                            {{-- Filter Controls --}}
                            <div class="flex flex-wrap items-center gap-2.5">
                                {{-- Date & Session Filter Modal Trigger --}}
                                <button
                                    type="button"
                                    id="openDateFilterModalBtn"
                                    class="h-[38px] inline-flex cursor-pointer items-center justify-between gap-2.5 rounded-xl border border-glass-border bg-white/80 dark:bg-[#161a17]/80 hover:bg-glass-hover px-3.5 py-1.5 text-xs font-semibold text-hp-text transition-all shadow-xs"
                                >
                                    <span class="flex items-center gap-2">
                                        <i class="bi bi-calendar-range text-emerald-600 dark:text-emerald-400"></i>
                                        <span id="dateFilterBtnLabel">
                                            @php
                                                $labelParts = [];
                                                if ($filterFrom && $filterTo) {
                                                    if ($filterFrom === $filterTo) {
                                                        $labelParts[] = \Carbon\Carbon::parse($filterFrom)->format('M d, Y');
                                                    } else {
                                                        $labelParts[] = \Carbon\Carbon::parse($filterFrom)->format('m/d') . ' to ' . \Carbon\Carbon::parse($filterTo)->format('m/d');
                                                    }
                                                } elseif ($filterFrom) {
                                                    $labelParts[] = \Carbon\Carbon::parse($filterFrom)->format('M d, Y');
                                                } elseif ($filterTo) {
                                                    $labelParts[] = 'Until ' . \Carbon\Carbon::parse($filterTo)->format('m/d');
                                                } elseif ($preset && $preset !== 'all' && $preset !== 'custom') {
                                                    $labelParts[] = ucwords(str_replace('_', ' ', $preset));
                                                }

                                                if ($sessionFilter === 'daytime') {
                                                    $labelParts[] = 'Daytime';
                                                } elseif ($sessionFilter === 'nighttime' || $sessionFilter === 'overnight') {
                                                    $labelParts[] = 'Overnight';
                                                }
                                            @endphp
                                            {{ count($labelParts) > 0 ? implode(' • ', $labelParts) : 'Date & Session' }}
                                        </span>
                                    </span>
                                    <span id="dateFilterActiveDot" class="{{ ($filterFrom || $filterTo || ($sessionFilter && $sessionFilter !== 'all')) ? '' : 'hidden' }} h-2 w-2 rounded-full bg-emerald-500"></span>
                                </button>

                                {{-- Action Dropdown --}}
                                <div class="relative flex items-center">
                                    <i class="bi bi-funnel-fill absolute left-3 text-xs text-hp-text-muted pointer-events-none"></i>
                                    <select name="action" id="actionSelect" class="h-[38px] rounded-xl border border-glass-border bg-white/80 dark:bg-[#161a17]/80 pl-8 pr-7 py-1.5 text-xs font-semibold text-hp-text outline-none focus:border-[#1c5c3c] cursor-pointer appearance-none shadow-xs">
                                        <option value="all" {{ $actionFilter === 'all' ? 'selected' : '' }}>All Logged Actions</option>
                                        <option value="checked_in" {{ $actionFilter === 'checked_in' ? 'selected' : '' }}>Check-Ins Only</option>
                                        <option value="checked_out" {{ $actionFilter === 'checked_out' ? 'selected' : '' }}>Check-Outs Only</option>
                                        <option value="additional_charge_paid" {{ $actionFilter === 'additional_charge_paid' ? 'selected' : '' }}>Damage / Incident Fees</option>
                                        <option value="added_amenity" {{ $actionFilter === 'added_amenity' ? 'selected' : '' }}>Amenities Added</option>
                                        <option value="companion_added" {{ $actionFilter === 'companion_added' ? 'selected' : '' }}>Companions Added</option>
                                        <option value="reservation_extended" {{ $actionFilter === 'reservation_extended' ? 'selected' : '' }}>Extensions</option>
                                        <option value="cancelled" {{ $actionFilter === 'cancelled' ? 'selected' : '' }}>Cancellations</option>
                                        <option value="no_show" {{ $actionFilter === 'no_show' ? 'selected' : '' }}>No-Shows</option>
                                    </select>
                                    <i class="bi bi-chevron-down absolute right-2.5 text-[0.6rem] text-hp-text-muted pointer-events-none"></i>
                                </div>

                                {{-- Reset Filters --}}
                                <span id="resetFilterContainer">
                                    @if(($sessionFilter && $sessionFilter !== 'all') || ($actionFilter && $actionFilter !== 'all') || ($preset && $preset !== 'today') || $filterFrom || $filterTo)
                                        <button type="button" id="resetStaffFiltersBtn" class="h-[38px] inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-glass-border bg-white/80 dark:bg-[#161a17]/80 px-3 py-1.5 text-xs font-semibold text-hp-text-muted hover:text-hp-text hover:bg-glass-hover transition-colors shadow-xs" title="Reset Filters">
                                            <i class="bi bi-arrow-counterclockwise text-xs"></i>
                                            <span>Reset</span>
                                        </button>
                                    @endif
                                </span>
                            </div>

                            {{-- Right Telemetry Indicator --}}
                            <div class="hidden sm:flex items-center gap-2 text-xs text-hp-text-muted">
                                <span class="inline-block h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span>Real-time Shift Telemetry</span>
                            </div>
                        </div>
                    </form>
                </div>

                {{-- DYNAMIC DATA WRAPPER (KPIs & Shift Reconciliation) --}}
                <div id="reportsDataContainer" class="space-y-6 transition-opacity duration-150">

                    {{-- KPI METRICS CARDS (6 METRICS) --}}
                    <div class="mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4">
                    {{-- 1. Total Collections --}}
                    <article class="rounded-2xl border border-glass-border bg-glass p-4 shadow-glass flex flex-col justify-between hover:border-emerald-500/40 cursor-pointer transition-all duration-150 group"
                             role="button"
                             tabindex="0"
                             data-breakdown-action="all_payments"
                             data-breakdown-title="Total Collections"
                             data-breakdown-total="₱{{ number_format($totalCollections, 2) }}"
                             title="Click to view all collected ledger records">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-hp-text-muted group-hover:text-hp-text transition-colors">Total Collections</span>
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-2xl font-display font-bold text-emerald-600 dark:text-emerald-400 leading-tight">
                                ₱{{ number_format($totalCollections, 2) }}
                            </div>
                            <p class="text-[0.7rem] text-hp-text-muted mt-1 font-medium flex items-center justify-between">
                                <span>Personally collected on this shift</span>
                                <span class="text-[0.65rem] font-bold text-emerald-600 dark:text-emerald-400 opacity-0 group-hover:opacity-100 transition-opacity">View ledger &rarr;</span>
                            </p>
                        </div>
                    </article>

                    {{-- 2. Check-Ins --}}
                    <article class="rounded-2xl border border-glass-border bg-glass p-4 shadow-glass flex flex-col justify-between hover:border-green-500/40 cursor-pointer transition-all duration-150 group"
                             role="button"
                             tabindex="0"
                             data-breakdown-action="checked_in"
                             data-breakdown-title="Check-In Collections"
                             data-breakdown-total="₱{{ number_format($checkInCollections, 2) }}"
                             title="Click to view check-in ledger records">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-hp-text-muted group-hover:text-hp-text transition-colors">Check-Ins</span>
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-green-500/15 text-green-700 dark:text-green-400 group-hover:bg-green-600 group-hover:text-white transition-colors">
                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-2xl font-display font-bold text-hp-text leading-tight">
                                {{ $checkInsCount }}
                            </div>
                            <p class="text-[0.7rem] text-hp-text-muted mt-1 font-medium flex items-center justify-between">
                                <span>₱{{ number_format($checkInCollections, 2) }} entrance/room fees</span>
                                <span class="text-[0.65rem] font-bold text-green-600 dark:text-green-400 opacity-0 group-hover:opacity-100 transition-opacity">View ledger &rarr;</span>
                            </p>
                        </div>
                    </article>

                    {{-- 3. Check-Outs --}}
                    <article class="rounded-2xl border border-glass-border bg-glass p-4 shadow-glass flex flex-col justify-between hover:border-sky-500/40 cursor-pointer transition-all duration-150 group"
                             role="button"
                             tabindex="0"
                             data-breakdown-action="checked_out"
                             data-breakdown-title="Check-Outs"
                             data-breakdown-total="{{ $checkOutsCount }} completed"
                             title="Click to view check-out ledger records">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-hp-text-muted group-hover:text-hp-text transition-colors">Check-Outs</span>
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-500/15 text-sky-700 dark:text-sky-400 group-hover:bg-sky-600 group-hover:text-white transition-colors">
                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-2xl font-display font-bold text-hp-text leading-tight">
                                {{ $checkOutsCount }}
                            </div>
                            <p class="text-[0.7rem] text-hp-text-muted mt-1 font-medium flex items-center justify-between">
                                <span>Completed departures</span>
                                <span class="text-[0.65rem] font-bold text-sky-600 dark:text-sky-400 opacity-0 group-hover:opacity-100 transition-opacity">View ledger &rarr;</span>
                            </p>
                        </div>
                    </article>

                    {{-- 4. Guests Handled --}}
                    <article class="rounded-2xl border border-glass-border bg-glass p-4 shadow-glass flex flex-col justify-between hover:border-blue-500/40 cursor-pointer transition-all duration-150 group"
                             role="button"
                             tabindex="0"
                             data-breakdown-action="guests_handled"
                             data-breakdown-title="Guests Handled"
                             data-breakdown-total="{{ $totalGuestsHandled }} guests"
                             title="Click to view handled guest ledger records">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-hp-text-muted group-hover:text-hp-text transition-colors">Guests Handled</span>
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-500/15 text-blue-700 dark:text-blue-400 group-hover:bg-blue-600 group-hover:text-white transition-colors">
                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-2xl font-display font-bold text-hp-text leading-tight">
                                {{ $totalGuestsHandled }}
                            </div>
                            <p class="text-[0.7rem] text-hp-text-muted mt-1 font-medium flex items-center justify-between">
                                <span>Across {{ $totalReservationsHandled }} reservations</span>
                                <span class="text-[0.65rem] font-bold text-blue-600 dark:text-blue-400 opacity-0 group-hover:opacity-100 transition-opacity">View ledger &rarr;</span>
                            </p>
                        </div>
                    </article>

                    {{-- 5. Damage Charges --}}
                    <article class="rounded-2xl border border-glass-border bg-glass p-4 shadow-glass flex flex-col justify-between hover:border-amber-500/40 cursor-pointer transition-all duration-150 group"
                             role="button"
                             tabindex="0"
                             data-breakdown-action="additional_charge_paid"
                             data-breakdown-title="Damage & Incident Payments"
                             data-breakdown-total="₱{{ number_format($damageChargesCollected, 2) }}"
                             title="Click to view damage ledger records">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-hp-text-muted group-hover:text-hp-text transition-colors">Damage Fees</span>
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-400 group-hover:bg-amber-600 group-hover:text-white transition-colors">
                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-2xl font-display font-bold text-amber-700 dark:text-amber-400 leading-tight">
                                ₱{{ number_format($damageChargesCollected, 2) }}
                            </div>
                            <p class="text-[0.7rem] text-hp-text-muted mt-1 font-medium flex items-center justify-between">
                                <span>{{ $damageChargesCount }} incident collections</span>
                                <span class="text-[0.65rem] font-bold text-amber-600 dark:text-amber-400 opacity-0 group-hover:opacity-100 transition-opacity">View ledger &rarr;</span>
                            </p>
                        </div>
                    </article>

                    {{-- 6. Added Amenities & Extras --}}
                    <article class="rounded-2xl border border-glass-border bg-glass p-4 shadow-glass flex flex-col justify-between hover:border-purple-500/40 cursor-pointer transition-all duration-150 group"
                             role="button"
                             tabindex="0"
                             data-breakdown-action="amenities_and_extras"
                             data-breakdown-title="Amenities & Extras"
                             data-breakdown-total="₱{{ number_format($amenitiesCollected + $companionsCollected + $extensionsCollected, 2) }}"
                             title="Click to view amenities & extras ledger records">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-bold uppercase tracking-wider text-hp-text-muted group-hover:text-hp-text transition-colors">Amenities & Extras</span>
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-purple-500/15 text-purple-700 dark:text-purple-400 group-hover:bg-purple-600 group-hover:text-white transition-colors">
                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                            </div>
                        </div>
                        <div>
                            <div class="text-2xl font-display font-bold text-purple-700 dark:text-purple-400 leading-tight">
                                ₱{{ number_format($amenitiesCollected + $companionsCollected + $extensionsCollected, 2) }}
                            </div>
                            <p class="text-[0.7rem] text-hp-text-muted mt-1 font-medium flex items-center justify-between">
                                <span>{{ $amenitiesAddedCount }} amenities, {{ $companionsCount }} companions</span>
                                <span class="text-[0.65rem] font-bold text-purple-600 dark:text-purple-400 opacity-0 group-hover:opacity-100 transition-opacity">View ledger &rarr;</span>
                            </p>
                        </div>
                    </article>
                </div>

                {{-- SHIFT RECONCILIATION & CASH DRAWER BREAKDOWN --}}
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    {{-- Cash Handover Breakdown Card --}}
                    <div class="lg:col-span-1 rounded-2xl border border-glass-border bg-glass p-5 shadow-glass flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between border-b border-glass-border pb-3 mb-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#1c5c3c]/15 text-[#1c5c3c] dark:text-[#6ab88c]">
                                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    </div>
                                    <div>
                                        <h2 class="m-0 text-base font-display font-bold text-hp-text">Shift Cash Breakdown</h2>
                                        <p class="text-[0.65rem] text-hp-text-muted m-0">Click any total to view itemized ledger</p>
                                    </div>
                                </div>
                                <span class="rounded-md bg-emerald-500/10 px-2 py-0.5 text-[0.68rem] font-bold text-emerald-700 dark:text-emerald-300">Reconciled</span>
                            </div>

                            <div class="space-y-1.5 text-sm">
                                {{-- 1. Entrance & Check-In --}}
                                <div class="group flex items-center justify-between py-2 px-2.5 -mx-1 rounded-xl hover:bg-emerald-500/10 dark:hover:bg-emerald-500/15 cursor-pointer transition-all duration-150 border border-transparent hover:border-emerald-500/20 active:scale-[0.99]"
                                     role="button"
                                     tabindex="0"
                                     data-breakdown-action="checked_in"
                                     data-breakdown-title="Entrance & Check-In Collections"
                                     data-breakdown-total="₱{{ number_format($checkInCollections, 2) }}"
                                     title="Click to view contributing ledger records">
                                    <span class="text-hp-text-muted group-hover:text-hp-text flex items-center gap-2 text-xs sm:text-sm font-medium transition-colors">
                                        <span class="h-2 w-2 rounded-full bg-green-500 shrink-0"></span>
                                        Entrance & Check-In Collections
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-hp-text group-hover:text-emerald-700 dark:group-hover:text-emerald-300 transition-colors">₱{{ number_format($checkInCollections, 2) }}</span>
                                        <span class="inline-flex items-center justify-center h-5 w-5 rounded-md bg-black/5 dark:bg-white/10 group-hover:bg-emerald-600 group-hover:text-white text-hp-text-muted transition-colors text-[10px]">
                                            <i class="bi bi-chevron-right"></i>
                                        </span>
                                    </div>
                                </div>

                                {{-- 2. Damage & Incident Fees --}}
                                <div class="group flex items-center justify-between py-2 px-2.5 -mx-1 rounded-xl hover:bg-emerald-500/10 dark:hover:bg-emerald-500/15 cursor-pointer transition-all duration-150 border border-transparent hover:border-emerald-500/20 active:scale-[0.99]"
                                     role="button"
                                     tabindex="0"
                                     data-breakdown-action="additional_charge_paid"
                                     data-breakdown-title="Damage & Incident Payments"
                                     data-breakdown-total="₱{{ number_format($damageChargesCollected, 2) }}"
                                     title="Click to view contributing ledger records">
                                    <span class="text-hp-text-muted group-hover:text-hp-text flex items-center gap-2 text-xs sm:text-sm font-medium transition-colors">
                                        <span class="h-2 w-2 rounded-full bg-amber-500 shrink-0"></span>
                                        Damage & Incident Payments
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-hp-text group-hover:text-emerald-700 dark:group-hover:text-emerald-300 transition-colors">₱{{ number_format($damageChargesCollected, 2) }}</span>
                                        <span class="inline-flex items-center justify-center h-5 w-5 rounded-md bg-black/5 dark:bg-white/10 group-hover:bg-emerald-600 group-hover:text-white text-hp-text-muted transition-colors text-[10px]">
                                            <i class="bi bi-chevron-right"></i>
                                        </span>
                                    </div>
                                </div>

                                {{-- 3. Extra Amenities --}}
                                <div class="group flex items-center justify-between py-2 px-2.5 -mx-1 rounded-xl hover:bg-emerald-500/10 dark:hover:bg-emerald-500/15 cursor-pointer transition-all duration-150 border border-transparent hover:border-emerald-500/20 active:scale-[0.99]"
                                     role="button"
                                     tabindex="0"
                                     data-breakdown-action="added_amenity"
                                     data-breakdown-title="Extra Amenity Payments"
                                     data-breakdown-total="₱{{ number_format($amenitiesCollected, 2) }}"
                                     title="Click to view contributing ledger records">
                                    <span class="text-hp-text-muted group-hover:text-hp-text flex items-center gap-2 text-xs sm:text-sm font-medium transition-colors">
                                        <span class="h-2 w-2 rounded-full bg-purple-500 shrink-0"></span>
                                        Extra Amenity Payments
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-hp-text group-hover:text-emerald-700 dark:group-hover:text-emerald-300 transition-colors">₱{{ number_format($amenitiesCollected, 2) }}</span>
                                        <span class="inline-flex items-center justify-center h-5 w-5 rounded-md bg-black/5 dark:bg-white/10 group-hover:bg-emerald-600 group-hover:text-white text-hp-text-muted transition-colors text-[10px]">
                                            <i class="bi bi-chevron-right"></i>
                                        </span>
                                    </div>
                                </div>

                                {{-- 4. Companions / Extra Guests --}}
                                <div class="group flex items-center justify-between py-2 px-2.5 -mx-1 rounded-xl hover:bg-emerald-500/10 dark:hover:bg-emerald-500/15 cursor-pointer transition-all duration-150 border border-transparent hover:border-emerald-500/20 active:scale-[0.99]"
                                     role="button"
                                     tabindex="0"
                                     data-breakdown-action="companion_added"
                                     data-breakdown-title="Companions / Extra Guests"
                                     data-breakdown-total="₱{{ number_format($companionsCollected, 2) }}"
                                     title="Click to view contributing ledger records">
                                    <span class="text-hp-text-muted group-hover:text-hp-text flex items-center gap-2 text-xs sm:text-sm font-medium transition-colors">
                                        <span class="h-2 w-2 rounded-full bg-teal-500 shrink-0"></span>
                                        Companions / Extra Guests
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-hp-text group-hover:text-emerald-700 dark:group-hover:text-emerald-300 transition-colors">₱{{ number_format($companionsCollected, 2) }}</span>
                                        <span class="inline-flex items-center justify-center h-5 w-5 rounded-md bg-black/5 dark:bg-white/10 group-hover:bg-emerald-600 group-hover:text-white text-hp-text-muted transition-colors text-[10px]">
                                            <i class="bi bi-chevron-right"></i>
                                        </span>
                                    </div>
                                </div>

                                {{-- 5. Reservation Extensions --}}
                                <div class="group flex items-center justify-between py-2 px-2.5 -mx-1 rounded-xl hover:bg-emerald-500/10 dark:hover:bg-emerald-500/15 cursor-pointer transition-all duration-150 border border-transparent hover:border-emerald-500/20 active:scale-[0.99]"
                                     role="button"
                                     tabindex="0"
                                     data-breakdown-action="reservation_extended"
                                     data-breakdown-title="Reservation Extensions"
                                     data-breakdown-total="₱{{ number_format($extensionsCollected, 2) }}"
                                     title="Click to view contributing ledger records">
                                    <span class="text-hp-text-muted group-hover:text-hp-text flex items-center gap-2 text-xs sm:text-sm font-medium transition-colors">
                                        <span class="h-2 w-2 rounded-full bg-indigo-500 shrink-0"></span>
                                        Reservation Extensions
                                    </span>
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-hp-text group-hover:text-emerald-700 dark:group-hover:text-emerald-300 transition-colors">₱{{ number_format($extensionsCollected, 2) }}</span>
                                        <span class="inline-flex items-center justify-center h-5 w-5 rounded-md bg-black/5 dark:bg-white/10 group-hover:bg-emerald-600 group-hover:text-white text-hp-text-muted transition-colors text-[10px]">
                                            <i class="bi bi-chevron-right"></i>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-t-2 border-[#1c5c3c]/30">
                            <div class="group flex items-center justify-between p-2.5 -mx-1 rounded-xl hover:bg-emerald-500/10 dark:hover:bg-emerald-500/15 cursor-pointer transition-all duration-150 border border-transparent hover:border-emerald-500/20 active:scale-[0.99]"
                                 role="button"
                                 tabindex="0"
                                 data-breakdown-action="all_payments"
                                 data-breakdown-title="Total Handover Collections"
                                 data-breakdown-total="₱{{ number_format($totalCollections, 2) }}"
                                 title="Click to view all collected ledger records">
                                <div>
                                    <span class="text-xs uppercase font-bold text-hp-text-muted group-hover:text-hp-text transition-colors">Total Handover Cash</span>
                                    <p class="text-[0.68rem] text-hp-text-muted">Net cash verified for drawer turnover</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="text-xl font-display font-bold text-[#1c5c3c] dark:text-[#6ab88c]">
                                        ₱{{ number_format($totalCollections, 2) }}
                                    </div>
                                    <span class="inline-flex items-center justify-center h-6 w-6 rounded-md bg-[#1c5c3c]/10 dark:bg-emerald-500/20 group-hover:bg-[#1c5c3c] group-hover:text-white text-[#1c5c3c] dark:text-[#6ab88c] transition-colors text-xs">
                                        <i class="bi bi-chevron-right"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Shift Activity Distribution Card --}}
                    <div class="lg:col-span-2 rounded-2xl border border-glass-border bg-glass p-5 shadow-glass flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between border-b border-glass-border pb-3 mb-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-500/15 text-blue-700 dark:text-blue-400">
                                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                    </div>
                                    <h2 class="m-0 text-base font-display font-bold text-hp-text">Shift Operations Summary</h2>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" class="open-ledger-trigger text-xs font-semibold text-[#1c5c3c] dark:text-[#6ab88c] hover:underline flex items-center gap-1 cursor-pointer">
                                        <span>Open Full Ledger ({{ $ledgerRows->count() }})</span>
                                        <span>→</span>
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-4">
                                <div class="rounded-xl border border-glass-border p-3 text-center bg-white/40 dark:bg-black/20">
                                    <span class="block text-xl font-display font-bold text-green-600">{{ $checkInsCount }}</span>
                                    <span class="text-xs text-hp-text-muted">Check-Ins</span>
                                </div>
                                <div class="rounded-xl border border-glass-border p-3 text-center bg-white/40 dark:bg-black/20">
                                    <span class="block text-xl font-display font-bold text-sky-600">{{ $checkOutsCount }}</span>
                                    <span class="text-xs text-hp-text-muted">Check-Outs</span>
                                </div>
                                <div class="rounded-xl border border-glass-border p-3 text-center bg-white/40 dark:bg-black/20">
                                    <span class="block text-xl font-display font-bold text-amber-600">{{ $damageChargesCount }}</span>
                                    <span class="text-xs text-hp-text-muted">Damages/Extra</span>
                                </div>
                                <div class="rounded-xl border border-glass-border p-3 text-center bg-white/40 dark:bg-black/20">
                                    <span class="block text-xl font-display font-bold text-purple-600">{{ $amenitiesAddedCount + $companionsCount }}</span>
                                    <span class="text-xs text-hp-text-muted">Amenities/Extras</span>
                                </div>
                            </div>

                            {{-- Operational notes --}}
                            <div class="rounded-xl border border-glass-border/70 bg-surface-2/60 p-3.5 text-xs text-hp-text space-y-1.5">
                                <div class="flex items-center gap-2 text-hp-text font-semibold">
                                    <svg class="h-4 w-4 text-[#1c5c3c]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    Shift Handover Verification
                                </div>
                                <p class="text-hp-text-muted leading-relaxed">
                                    Ensure that all cash collections (<strong>₱{{ number_format($totalCollections, 2) }}</strong>) match your physical drawer turnover. Click "Print Handover Slip" to inspect the official handover slip and print physical turnover signatures.
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between text-xs text-hp-text-muted gap-2">
                            <span>Logged In: <strong>{{ $staffName }}</strong> ({{ $staffEmail }})</span>
                            <button type="button" class="open-ledger-trigger inline-flex items-center gap-1.5 rounded-lg border border-glass-border px-3 py-1.5 text-xs font-semibold text-hp-text hover:bg-glass-hover cursor-pointer transition-colors">
                                <svg class="h-3.5 w-3.5 text-[#1c5c3c]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                                View Detailed Ledger Table
                            </button>
                        </div>
                    </div>
                </div>

                {{-- ============================================================ --}}
                {{-- GUEST DEMOGRAPHICS (GENDER, AGE & NATIONALITY FROM RECORDS) --}}
                {{-- ============================================================ --}}
                <div class="rounded-2xl border border-glass-border bg-glass p-5 shadow-glass">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-glass-border pb-3 mb-4">
                        <div class="flex items-center gap-2.5">
                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-500/15 text-[#1c5c3c] dark:text-[#6ab88c]">
                                <i class="bi bi-people-fill text-sm"></i>
                            </div>
                            <div>
                                <h2 class="m-0 text-base font-display font-bold text-hp-text">Guest Demographics (Handled Records)</h2>
                                <p class="m-0 text-[11px] text-hp-text-muted">Gender, age bracket, and nationality breakdown from your handled guest profiles</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center rounded-full border border-emerald-500/20 bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-[#1c5c3c] dark:text-[#6ab88c]">
                            {{ $demographics['total'] ?? 0 }} Profiled Guest(s)
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        {{-- Gender --}}
                        <div class="rounded-xl border border-glass-border bg-white/40 dark:bg-black/20 p-4">
                            <div class="flex items-center gap-2 mb-3">
                                <i class="bi bi-gender-ambiguous text-sm text-[#1c5c3c] dark:text-[#6ab88c]"></i>
                                <h3 class="m-0 text-xs font-bold uppercase tracking-wider text-hp-text-muted">Gender</h3>
                            </div>
                            <div class="space-y-2 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="text-hp-text font-medium">Male</span>
                                    <span class="font-bold text-hp-text tabular-nums">{{ $demographics['male'] ?? 0 }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-hp-text font-medium">Female</span>
                                    <span class="font-bold text-hp-text tabular-nums">{{ $demographics['female'] ?? 0 }}</span>
                                </div>
                                @if(($demographics['other_gender'] ?? 0) > 0)
                                    <div class="flex items-center justify-between">
                                        <span class="text-hp-text-muted font-medium">Other / Unspecified</span>
                                        <span class="font-bold text-hp-text tabular-nums">{{ $demographics['other_gender'] }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Age Brackets --}}
                        <div class="rounded-xl border border-glass-border bg-white/40 dark:bg-black/20 p-4">
                            <div class="flex items-center gap-2 mb-3">
                                <i class="bi bi-calendar2-heart text-sm text-sky-600 dark:text-sky-400"></i>
                                <h3 class="m-0 text-xs font-bold uppercase tracking-wider text-hp-text-muted">Age Brackets</h3>
                            </div>
                            <div class="space-y-2 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="text-hp-text font-medium">Kids (0–12)</span>
                                    <span class="font-bold text-hp-text tabular-nums">{{ $demographics['kids'] ?? 0 }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-hp-text font-medium">Teens (13–17)</span>
                                    <span class="font-bold text-hp-text tabular-nums">{{ $demographics['teens'] ?? 0 }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-hp-text font-medium">Adults (18–59)</span>
                                    <span class="font-bold text-hp-text tabular-nums">{{ $demographics['adults'] ?? 0 }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-hp-text font-medium">Seniors (60+)</span>
                                    <span class="font-bold text-hp-text tabular-nums">{{ $demographics['seniors'] ?? 0 }}</span>
                                </div>
                                @if(($demographics['unknown_age'] ?? 0) > 0)
                                    <div class="flex items-center justify-between">
                                        <span class="text-hp-text-muted font-medium">Age Not Set</span>
                                        <span class="font-bold text-hp-text tabular-nums">{{ $demographics['unknown_age'] }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Nationality --}}
                        <div class="rounded-xl border border-glass-border bg-white/40 dark:bg-black/20 p-4">
                            <div class="flex items-center gap-2 mb-3">
                                <i class="bi bi-globe-asia-australia text-sm text-amber-600 dark:text-amber-400"></i>
                                <h3 class="m-0 text-xs font-bold uppercase tracking-wider text-hp-text-muted">Nationality</h3>
                            </div>
                            <div class="space-y-2 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="text-hp-text font-medium">Filipino (Local)</span>
                                    <span class="font-bold text-hp-text tabular-nums">{{ $demographics['filipino'] ?? 0 }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-hp-text font-medium">Foreigner</span>
                                    <span class="font-bold text-hp-text tabular-nums">{{ $demographics['foreigner'] ?? 0 }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- End reportsDataContainer --}}
                </div>

            </main>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- 1. SHIFT ACTIVITY & PAYMENT LEDGER MODAL (Fixed Overlay) --}}
    {{-- ============================================================ --}}
    <div id="ledgerModal" class="fixed inset-0 z-[1000] hidden items-center justify-center p-3 sm:p-6 print:hidden" role="dialog" aria-modal="true" aria-labelledby="ledgerModalTitle">
        {{-- Backdrop --}}
        <div class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" data-close-ledger-modal="true"></div>

        {{-- Dialog Box --}}
        <div class="relative flex flex-col w-full max-w-5xl max-h-[90vh] bg-white dark:bg-[#161a17] border border-glass-border rounded-2xl shadow-2xl overflow-hidden z-10 animate-in fade-in zoom-in-95 duration-150">
            {{-- Modal Header --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800 bg-gray-50/75 dark:bg-[#121513]">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-700 dark:text-emerald-400">
                        <i class="bi bi-journal-text text-xl"></i>
                    </div>
                    <div>
                        <h2 id="ledgerModalTitle" class="m-0 text-base sm:text-lg font-display font-bold text-hp-text">Shift Activity & Payment Ledger</h2>
                        <p id="ledgerModalSubtitle" class="m-0 text-xs text-hp-text-muted">Transactions handled by {{ $staffName }} • {{ ucfirst($sessionFilter) }} Session ({{ ucwords(str_replace('_', ' ', $preset)) }})</p>
                    </div>
                </div>
                <button type="button" id="closeLedgerModalBtn" class="rounded-xl p-2 text-hp-text-muted hover:bg-black/5 dark:hover:bg-white/10 hover:text-hp-text transition-colors cursor-pointer">
                    <i class="bi bi-x-lg text-sm"></i>
                </button>
            </div>

            {{-- Category Filter Banner (Active when clicked from Cash Breakdown or KPI) --}}
            <div id="ledgerCategoryBanner" class="hidden px-6 py-2.5 bg-emerald-500/10 dark:bg-emerald-950/40 border-b border-emerald-500/20 dark:border-emerald-800/60 flex items-center justify-between text-xs transition-all">
                <div class="flex items-center gap-2 text-emerald-800 dark:text-emerald-200 flex-wrap">
                    <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-700 dark:text-emerald-400">
                        <i class="bi bi-funnel-fill text-xs"></i>
                        <span>Filter:</span>
                    </span>
                    <span id="ledgerCategoryName" class="font-bold text-emerald-950 dark:text-emerald-100">Damage &amp; Incident Payments</span>
                    <span id="ledgerCategoryTotalBadge" class="rounded-md bg-[#1c5c3c]/15 dark:bg-emerald-500/20 text-[#1c5c3c] dark:text-[#6ab88c] font-bold px-2 py-0.5 text-[0.7rem]">₱0.00</span>
                </div>
                <button type="button" id="clearCategoryFilterBtn" class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:text-emerald-900 dark:hover:text-emerald-200 underline cursor-pointer">
                    <i class="bi bi-arrow-counterclockwise text-xs"></i>
                    <span>Show All Shift Activities</span>
                </button>
            </div>

            {{-- Search & Controls --}}
            <div class="px-6 pt-4 pb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-gray-100 dark:border-gray-800/80 bg-white dark:bg-[#161a17]">
                <div class="relative w-full sm:w-80">
                    <i class="bi bi-search absolute left-3 top-2.5 text-xs text-hp-text-muted"></i>
                    <input type="text" id="ledgerSearchInput" placeholder="Search guest, action, or ID..." class="w-full rounded-xl border border-glass-border bg-gray-50 dark:bg-[#121513] pl-8 pr-3 py-2 text-xs text-hp-text outline-none focus:border-[#1c5c3c] focus:ring-1 focus:ring-[#1c5c3c]">
                </div>
                <span id="ledgerCountDisplay" class="text-xs font-semibold text-hp-text-muted">Showing {{ $ledgerRows->count() }} transaction(s)</span>
            </div>

            {{-- Modal Body: Scrollable Table --}}
            <div class="overflow-y-auto flex-1 p-0">
                <table class="w-full text-left text-xs border-collapse">
                    <thead class="bg-gray-50 dark:bg-[#121513] text-gray-500 dark:text-gray-400 uppercase text-[0.68rem] font-bold sticky top-0 z-10 border-b border-gray-200 dark:border-gray-800">
                        <tr>
                            <th class="px-5 py-3">Time & Date</th>
                            <th class="px-3 py-3">Shift</th>
                            <th class="px-3 py-3">Action</th>
                            <th class="px-4 py-3">Reservation & Main Guest</th>
                            <th class="px-4 py-3">Transaction Details</th>
                            <th class="px-5 py-3 text-right">Collected Amount</th>
                        </tr>
                    </thead>
                    <tbody id="ledgerTableBody" class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($ledgerRows as $row)
                            <tr class="ledger-row hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-colors"
                                data-action="{{ $row['action'] }}"
                                data-amount="{{ $row['payment_amount'] }}"
                                data-search="{{ strtolower($row['guest_name'] . ' ' . ($row['guest_demographics'] ?? '') . ' ' . $row['action'] . ' ' . $row['title'] . ' ' . $row['description'] . ' res#' . $row['reservation_id']) }}">
                                {{-- Timestamp --}}
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <div class="font-bold text-hp-text">{{ $row['time_raw'] }}</div>
                                    <div class="text-[0.68rem] text-hp-text-muted">{{ $row['date_raw'] }}</div>
                                </td>

                                {{-- Shift pill --}}
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[0.68rem] font-semibold {{ $row['session_tag'] === 'Daytime' ? 'bg-amber-500/10 text-amber-700 dark:text-amber-300' : 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-300' }}">
                                        @if($row['session_tag'] === 'Daytime')
                                            <i class="bi bi-sun-fill text-[0.65rem] text-amber-500"></i>
                                        @else
                                            <i class="bi bi-moon-stars-fill text-[0.65rem] text-indigo-400"></i>
                                        @endif
                                        {{ $row['session_tag'] }}
                                    </span>
                                </td>

                                {{-- Action Badge --}}
                                <td class="px-3 py-3 whitespace-nowrap">
                                    @php
                                        $actionColor = match($row['action']) {
                                            'checked_in' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border-emerald-500/20',
                                            'checked_out' => 'bg-blue-500/10 text-blue-700 dark:text-blue-300 border-blue-500/20',
                                            'additional_charge_paid' => 'bg-amber-500/10 text-amber-700 dark:text-amber-300 border-amber-500/20',
                                            'added_amenity' => 'bg-teal-500/10 text-teal-700 dark:text-teal-300 border-teal-500/20',
                                            'companion_added' => 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border-indigo-500/20',
                                            'reservation_extended' => 'bg-violet-500/10 text-violet-700 dark:text-violet-300 border-violet-500/20',
                                            'cancelled', 'no_show' => 'bg-rose-500/10 text-rose-700 dark:text-rose-300 border-rose-500/20',
                                            default => 'bg-gray-500/10 text-gray-700 dark:text-gray-300 border-gray-500/20',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[0.68rem] font-bold uppercase tracking-wider border {{ $actionColor }}">
                                        {{ str_replace('_', ' ', $row['action']) }}
                                    </span>
                                </td>

                                {{-- Reservation & Guest --}}
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if($row['reservation_id'])
                                        <div class="font-semibold text-hp-text flex items-center gap-1.5">
                                            <span>{{ $row['guest_name'] }}</span>
                                            <span class="text-[0.68rem] font-bold text-[#1c5c3c] dark:text-[#6ab88c]">#{{ $row['reservation_id'] }}</span>
                                        </div>
                                        <div class="text-[0.68rem] text-hp-text-muted">{{ $row['guests_count'] }} guest(s)</div>
                                        @if(!empty($row['guest_demographics']))
                                            <div class="text-[0.65rem] text-emerald-700 dark:text-emerald-300 mt-0.5">{{ $row['guest_demographics'] }}</div>
                                        @endif
                                    @else
                                        <span class="text-hp-text-muted">General Log</span>
                                    @endif
                                </td>

                                {{-- Details --}}
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-hp-text">{{ $row['title'] }}</div>
                                    <div class="text-[0.68rem] text-hp-text-muted leading-tight line-clamp-2">{{ $row['description'] }}</div>
                                </td>

                                {{-- Amount --}}
                                <td class="px-5 py-3 whitespace-nowrap text-right font-display font-bold">
                                    @if($row['payment_amount'] > 0)
                                        <span class="text-emerald-600 dark:text-emerald-400 text-sm font-bold">+ ₱{{ $row['formatted_amount'] }}</span>
                                    @else
                                        <span class="text-hp-text-muted text-xs">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr id="ledgerEmptyRow">
                                <td colspan="6" class="py-12 text-center text-hp-text-muted text-sm">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <i class="bi bi-clipboard2-x text-3xl text-hp-text-muted/60"></i>
                                        <span>No activity or payment logs found for the selected period and session.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Modal Footer --}}
            <div class="flex items-center justify-between px-6 py-3.5 border-t border-gray-200 dark:border-gray-800 bg-gray-50/75 dark:bg-[#121513]">
                <div id="ledgerFooterTotal" class="text-xs text-hp-text-muted">
                    Total Collections: <strong class="text-emerald-600 dark:text-emerald-400 font-display text-sm font-bold">₱{{ number_format($totalCollections, 2) }}</strong>
                </div>
                <button type="button" id="closeLedgerModalBtnFooter" class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2 text-xs font-semibold text-hp-text hover:bg-black/5 dark:hover:bg-white/10 transition-colors cursor-pointer">
                    Close Ledger
                </button>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- 2. HANDOVER SLIP PREVIEW & PRINT MODAL (Fixed Overlay) --}}
    {{-- ============================================================ --}}
    <div id="handoverModal" class="fixed inset-0 z-[1000] hidden items-center justify-center p-3 sm:p-6 print:hidden" role="dialog" aria-modal="true" aria-labelledby="handoverModalTitle">
        {{-- Backdrop --}}
        <div class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" data-close-handover-modal="true"></div>

        {{-- Dialog Box --}}
        <div class="relative flex flex-col w-full max-w-3xl max-h-[90vh] bg-white dark:bg-[#161a17] border border-glass-border rounded-2xl shadow-2xl overflow-hidden z-10 animate-in fade-in zoom-in-95 duration-150">
            {{-- Modal Header --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800 bg-gray-50/75 dark:bg-[#121513]">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#1c5c3c]/15 text-[#1c5c3c] dark:text-[#6ab88c]">
                        <i class="bi bi-printer-fill text-xl"></i>
                    </div>
                    <div>
                        <h2 id="handoverModalTitle" class="m-0 text-base sm:text-lg font-display font-bold text-hp-text">Shift Handover Slip Preview</h2>
                        <p class="m-0 text-xs text-hp-text-muted">Review the official reconciliation slip below before printing</p>
                    </div>
                </div>
                <button type="button" id="closeHandoverModalBtn" class="rounded-xl p-2 text-hp-text-muted hover:bg-black/5 dark:hover:bg-white/10 hover:text-hp-text transition-colors cursor-pointer">
                    <i class="bi bi-x-lg text-sm"></i>
                </button>
            </div>

            {{-- Preview Content (The actual slip) --}}
            <div class="overflow-y-auto flex-1 p-5 sm:p-6 bg-gray-100/70 dark:bg-[#121513]">
                <div class="p-6 bg-white text-black rounded-xl border border-gray-300 shadow-sm text-sm font-sans" id="handoverSlipPreviewContent">
                    <div class="text-center border-b-2 border-black pb-4 mb-4">
                        <h1 class="text-xl font-bold tracking-wide uppercase">Hinaguan Nature Park</h1>
                        <h2 class="text-sm font-semibold text-gray-700">Official Staff Shift Handover & Reconciliation Slip</h2>
                        <p class="text-[0.7rem] text-gray-500 mt-1">Generated: {{ now()->format('F d, Y • h:i A') }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4 border border-gray-300 p-3 rounded-lg mb-4 text-xs">
                        <div>
                            <p><strong>Duty Staff Name:</strong> {{ $staffName }}</p>
                            <p><strong>Staff Account ID:</strong> #{{ $staffId }}</p>
                            <p><strong>Shift Session:</strong> {{ $sessionFilter === 'nighttime' ? 'Overnight' : ucfirst($sessionFilter) }} Session</p>
                        </div>
                        <div>
                            <p><strong>Report Period:</strong> {{ ucwords(str_replace('_', ' ', $preset)) }} ({{ $filterFrom ? \Carbon\Carbon::parse($filterFrom)->format('M d, Y') : 'Start' }} → {{ $filterTo ? \Carbon\Carbon::parse($filterTo)->format('M d, Y') : 'End' }})</p>
                            <p><strong>Total Guests Handled:</strong> {{ $totalGuestsHandled }}</p>
                            <p><strong>Total Handled Reservations:</strong> {{ $totalReservationsHandled }}</p>
                        </div>
                    </div>

                    <h3 class="text-xs font-bold uppercase mb-2 border-b border-gray-300 pb-1">Shift Collections & Operations Summary</h3>
                    <table class="w-full text-left text-xs border border-gray-300 mb-4">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="p-2 border border-gray-300">Operational Category</th>
                                <th class="p-2 border border-gray-300 text-center">Count</th>
                                <th class="p-2 border border-gray-300 text-right">Collected Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="p-2 border border-gray-300">Guest Check-Ins Handled</td>
                                <td class="p-2 border border-gray-300 text-center font-bold">{{ $checkInsCount }}</td>
                                <td class="p-2 border border-gray-300 text-right">₱{{ number_format($checkInCollections, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="p-2 border border-gray-300">Guest Check-Outs Handled</td>
                                <td class="p-2 border border-gray-300 text-center font-bold">{{ $checkOutsCount }}</td>
                                <td class="p-2 border border-gray-300 text-right">₱0.00</td>
                            </tr>
                            <tr>
                                <td class="p-2 border border-gray-300">Damage & Incident Fees</td>
                                <td class="p-2 border border-gray-300 text-center font-bold">{{ $damageChargesCount }}</td>
                                <td class="p-2 border border-gray-300 text-right">₱{{ number_format($damageChargesCollected, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="p-2 border border-gray-300">Extra Amenities Added</td>
                                <td class="p-2 border border-gray-300 text-center font-bold">{{ $amenitiesAddedCount }}</td>
                                <td class="p-2 border border-gray-300 text-right">₱{{ number_format($amenitiesCollected, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="p-2 border border-gray-300">Companions / Extra Guests Added</td>
                                <td class="p-2 border border-gray-300 text-center font-bold">{{ $companionsCount }}</td>
                                <td class="p-2 border border-gray-300 text-right">₱{{ number_format($companionsCollected, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="p-2 border border-gray-300">Reservation Extensions Processed</td>
                                <td class="p-2 border border-gray-300 text-center font-bold">{{ $extensionsCount }}</td>
                                <td class="p-2 border border-gray-300 text-right">₱{{ number_format($extensionsCollected, 2) }}</td>
                            </tr>
                            <tr class="bg-gray-100 font-bold">
                                <td class="p-2 border border-gray-300 text-sm" colspan="2">TOTAL NET CASH DRAWER TURNOVER</td>
                                <td class="p-2 border border-gray-300 text-right text-sm">₱{{ number_format($totalCollections, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <table class="w-full text-xs border-collapse mt-4 mb-2">
                        <thead>
                            <tr class="bg-gray-100 text-left uppercase text-[0.68rem]">
                                <th class="p-2 border border-gray-300" colspan="2">Guest Demographics Count ({{ $demographics['total'] ?? 0 }} Profiled)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="p-2 border border-gray-300 font-semibold w-1/3">Nationality</td>
                                <td class="p-2 border border-gray-300">Filipino: <strong>{{ $demographics['filipino'] ?? 0 }}</strong> &nbsp;|&nbsp; Foreigner: <strong>{{ $demographics['foreigner'] ?? 0 }}</strong></td>
                            </tr>
                            <tr>
                                <td class="p-2 border border-gray-300 font-semibold">Gender</td>
                                <td class="p-2 border border-gray-300">Male: <strong>{{ $demographics['male'] ?? 0 }}</strong> &nbsp;|&nbsp; Female: <strong>{{ $demographics['female'] ?? 0 }}</strong>@if(($demographics['other_gender'] ?? 0) > 0) &nbsp;|&nbsp; Other: <strong>{{ $demographics['other_gender'] }}</strong>@endif</td>
                            </tr>
                            <tr>
                                <td class="p-2 border border-gray-300 font-semibold">Age Brackets</td>
                                <td class="p-2 border border-gray-300">Kids (0–12): <strong>{{ $demographics['kids'] ?? 0 }}</strong> &nbsp;|&nbsp; Teens (13–17): <strong>{{ $demographics['teens'] ?? 0 }}</strong> &nbsp;|&nbsp; Adults (18–59): <strong>{{ $demographics['adults'] ?? 0 }}</strong> &nbsp;|&nbsp; Seniors (60+): <strong>{{ $demographics['seniors'] ?? 0 }}</strong>@if(($demographics['unknown_age'] ?? 0) > 0) &nbsp;|&nbsp; N/A: <strong>{{ $demographics['unknown_age'] }}</strong>@endif</td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="mt-8 pt-4 border-t border-gray-400 grid grid-cols-3 gap-6 text-center text-[0.7rem]">
                        <div>
                            <div class="border-b border-black mb-1 h-10"></div>
                            <p class="font-bold uppercase">{{ $staffName }}</p>
                            <p class="text-gray-500">Outgoing Staff</p>
                        </div>
                        <div>
                            <div class="border-b border-black mb-1 h-10"></div>
                            <p class="font-bold uppercase">_________________________</p>
                            <p class="text-gray-500">Incoming Staff</p>
                        </div>
                        <div>
                            <div class="border-b border-black mb-1 h-10"></div>
                            <p class="font-bold uppercase">_________________________</p>
                            <p class="text-gray-500">Duty Supervisor</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="flex items-center justify-end gap-3 px-6 py-3.5 border-t border-gray-200 dark:border-gray-800 bg-gray-50/75 dark:bg-[#121513]">
                <button type="button" id="closeHandoverModalBtnFooter" class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2 text-xs font-semibold text-hp-text hover:bg-black/5 dark:hover:bg-white/10 transition-colors cursor-pointer">
                    Close
                </button>
                <button type="button" id="printHandoverSlipBtn" class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-[#1c5c3c] hover:bg-[#14402b] px-5 py-2.5 text-xs font-semibold text-white shadow-sm transition-all">
                    <i class="bi bi-printer-fill"></i>
                    <span>Print Official Slip Now</span>
                </button>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- 3. HIDDEN PRINTABLE CONTAINER FOR BROWSER PRINT ENGINE --}}
    {{-- ============================================================ --}}
    <div id="printableHandoverSlip" class="hidden print:block p-8 bg-white text-black font-sans print:w-full print:bg-white print:text-black">
        <div class="text-center border-b-2 border-black pb-4 mb-6">
            <h1 class="text-2xl font-bold tracking-wide uppercase">Hinaguan Nature Park</h1>
            <h2 class="text-base font-semibold text-gray-700">Official Staff Shift Handover & Reconciliation Slip</h2>
            <p class="text-xs text-gray-500 mt-1">Generated: {{ now()->format('F d, Y • h:i A') }}</p>
        </div>

        <div class="grid grid-cols-2 gap-4 border border-gray-300 p-4 rounded-lg mb-6 text-sm">
            <div>
                <p><strong>Duty Staff Name:</strong> {{ $staffName }}</p>
                <p><strong>Staff Account ID:</strong> #{{ $staffId }}</p>
                <p><strong>Shift Session:</strong> {{ ucfirst($sessionFilter) }} Session</p>
            </div>
            <div>
                <p><strong>Report Period:</strong> {{ ucwords(str_replace('_', ' ', $preset)) }} ({{ $filterFrom ? \Carbon\Carbon::parse($filterFrom)->format('M d, Y') : 'Start' }} → {{ $filterTo ? \Carbon\Carbon::parse($filterTo)->format('M d, Y') : 'End' }})</p>
                <p><strong>Total Guests Handled:</strong> {{ $totalGuestsHandled }}</p>
                <p><strong>Total Handled Reservations:</strong> {{ $totalReservationsHandled }}</p>
            </div>
        </div>

        <h3 class="text-base font-bold uppercase mb-2 border-b border-gray-300 pb-1">Operational Activity Summary</h3>
        <table class="w-full text-left text-sm border border-gray-300 mb-6">
            <thead class="bg-gray-100">
                <tr>
                    <th class="p-2 border border-gray-300">Operational Category</th>
                    <th class="p-2 border border-gray-300 text-center">Count</th>
                    <th class="p-2 border border-gray-300 text-right">Collected Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="p-2 border border-gray-300">Guest Check-Ins Processed</td>
                    <td class="p-2 border border-gray-300 text-center font-bold">{{ $checkInsCount }}</td>
                    <td class="p-2 border border-gray-300 text-right">₱{{ number_format($checkInCollections, 2) }}</td>
                </tr>
                <tr>
                    <td class="p-2 border border-gray-300">Guest Check-Outs Processed</td>
                    <td class="p-2 border border-gray-300 text-center font-bold">{{ $checkOutsCount }}</td>
                    <td class="p-2 border border-gray-300 text-right">₱0.00</td>
                </tr>
                <tr>
                    <td class="p-2 border border-gray-300">Damage / Incident Fees Collected</td>
                    <td class="p-2 border border-gray-300 text-center font-bold">{{ $damageChargesCount }}</td>
                    <td class="p-2 border border-gray-300 text-right">₱{{ number_format($damageChargesCollected, 2) }}</td>
                </tr>
                <tr>
                    <td class="p-2 border border-gray-300">Extra Amenities Added</td>
                    <td class="p-2 border border-gray-300 text-center font-bold">{{ $amenitiesAddedCount }}</td>
                    <td class="p-2 border border-gray-300 text-right">₱{{ number_format($amenitiesCollected, 2) }}</td>
                </tr>
                <tr>
                    <td class="p-2 border border-gray-300">Extra Companions / Walk-In Guests</td>
                    <td class="p-2 border border-gray-300 text-center font-bold">{{ $companionsCount }}</td>
                    <td class="p-2 border border-gray-300 text-right">₱{{ number_format($companionsCollected, 2) }}</td>
                </tr>
                <tr>
                    <td class="p-2 border border-gray-300">Reservation Extensions Processed</td>
                    <td class="p-2 border border-gray-300 text-center font-bold">{{ $extensionsCount }}</td>
                    <td class="p-2 border border-gray-300 text-right">₱{{ number_format($extensionsCollected, 2) }}</td>
                </tr>
                <tr class="bg-gray-100 font-bold">
                    <td class="p-2 border border-gray-300 text-base" colspan="2">TOTAL NET CASH DRAWER TURNOVER</td>
                    <td class="p-2 border border-gray-300 text-right text-base">₱{{ number_format($totalCollections, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <table class="w-full text-xs border-collapse mt-5 mb-4">
            <thead>
                <tr class="bg-gray-100 text-left uppercase text-[0.7rem]">
                    <th class="p-2 border border-gray-300" colspan="2">Guest Demographics Count ({{ $demographics['total'] ?? 0 }} Profiled)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="p-2 border border-gray-300 font-semibold w-1/3">Nationality</td>
                    <td class="p-2 border border-gray-300">Filipino: <strong>{{ $demographics['filipino'] ?? 0 }}</strong> &nbsp;|&nbsp; Foreigner: <strong>{{ $demographics['foreigner'] ?? 0 }}</strong></td>
                </tr>
                <tr>
                    <td class="p-2 border border-gray-300 font-semibold">Gender</td>
                    <td class="p-2 border border-gray-300">Male: <strong>{{ $demographics['male'] ?? 0 }}</strong> &nbsp;|&nbsp; Female: <strong>{{ $demographics['female'] ?? 0 }}</strong>@if(($demographics['other_gender'] ?? 0) > 0) &nbsp;|&nbsp; Other: <strong>{{ $demographics['other_gender'] }}</strong>@endif</td>
                </tr>
                <tr>
                    <td class="p-2 border border-gray-300 font-semibold">Age Brackets</td>
                    <td class="p-2 border border-gray-300">Kids (0–12): <strong>{{ $demographics['kids'] ?? 0 }}</strong> &nbsp;|&nbsp; Teens (13–17): <strong>{{ $demographics['teens'] ?? 0 }}</strong> &nbsp;|&nbsp; Adults (18–59): <strong>{{ $demographics['adults'] ?? 0 }}</strong> &nbsp;|&nbsp; Seniors (60+): <strong>{{ $demographics['seniors'] ?? 0 }}</strong>@if(($demographics['unknown_age'] ?? 0) > 0) &nbsp;|&nbsp; N/A: <strong>{{ $demographics['unknown_age'] }}</strong>@endif</td>
                </tr>
            </tbody>
        </table>

        <div class="mt-12 pt-8 border-t border-gray-400 grid grid-cols-3 gap-8 text-center text-xs">
            <div>
                <div class="border-b border-black mb-1 h-12"></div>
                <p class="font-bold uppercase">{{ $staffName }}</p>
                <p class="text-gray-500">Outgoing Staff Signature</p>
            </div>
            <div>
                <div class="border-b border-black mb-1 h-12"></div>
                <p class="font-bold uppercase">_________________________</p>
                <p class="text-gray-500">Incoming Staff Signature</p>
            </div>
            <div>
                <div class="border-b border-black mb-1 h-12"></div>
                <p class="font-bold uppercase">_________________________</p>
                <p class="text-gray-500">Duty Supervisor Signature</p>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- 4. DATE & SESSION FILTER MODAL                               --}}
    {{-- ============================================================ --}}
    <div
        id="dateFilterModal"
        class="hidden fixed inset-0 z-[2000] items-center justify-center p-4 bg-black/60 backdrop-blur-xs transition-opacity print:hidden"
        role="dialog"
        aria-modal="true"
        aria-labelledby="dateFilterModalTitle"
    >
        <div class="relative w-full max-w-md rounded-2xl bg-white dark:bg-[#141715] border border-gray-200 dark:border-neutral-800 shadow-2xl overflow-hidden flex flex-col">
            
            {{-- Header --}}
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-200 dark:border-neutral-800 bg-gray-50/50 dark:bg-neutral-900/40">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300">
                        <i class="bi bi-calendar-range text-sm"></i>
                    </span>
                    <div>
                        <h3 id="dateFilterModalTitle" class="m-0 text-sm font-bold text-gray-900 dark:text-neutral-100">Filter by Date &amp; Session</h3>
                        <p class="m-0 text-[11px] text-gray-500 dark:text-neutral-400">Configure date range and operating session</p>
                    </div>
                </div>
                <button
                    type="button"
                    id="closeDateFilterModalBtn"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer transition-colors"
                    aria-label="Close"
                >
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            {{-- Body --}}
            <div class="p-5 space-y-4 text-xs">
                
                {{-- Date Section (Start & End Dates) --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="block font-bold text-gray-900 dark:text-neutral-100">Select Date</label>
                        <span class="text-[10px] text-gray-500 dark:text-neutral-400">Leave End empty for single date</span>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <span class="block text-[11px] text-gray-500 dark:text-neutral-400 mb-1 font-semibold">Start Date</span>
                            <div class="relative">
                                <i class="bi bi-calendar-event absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none"></i>
                                <input
                                    type="date"
                                    id="modalStartDateInput"
                                    value="{{ $filterFrom }}"
                                    class="h-9 w-full appearance-none rounded-xl border border-gray-200 dark:border-neutral-800 bg-gray-50 dark:bg-neutral-900/60 pl-8 pr-2.5 text-xs text-gray-900 dark:text-neutral-100 outline-none focus:border-emerald-500 cursor-pointer transition-colors font-medium"
                                >
                            </div>
                        </div>
                        <div>
                            <span class="block text-[11px] text-gray-500 dark:text-neutral-400 mb-1 font-semibold">End Date <span class="text-[10px] font-normal text-gray-400">(optional)</span></span>
                            <div class="relative">
                                <i class="bi bi-calendar-check absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400 pointer-events-none"></i>
                                <input
                                    type="date"
                                    id="modalEndDateInput"
                                    value="{{ $filterTo !== $filterFrom ? $filterTo : '' }}"
                                    class="h-9 w-full appearance-none rounded-xl border border-gray-200 dark:border-neutral-800 bg-gray-50 dark:bg-neutral-900/60 pl-8 pr-2.5 text-xs text-gray-900 dark:text-neutral-100 outline-none focus:border-emerald-500 cursor-pointer transition-colors font-medium"
                                >
                            </div>
                        </div>
                    </div>

                    {{-- Quick Presets --}}
                    <div class="flex flex-wrap items-center gap-1.5 pt-1">
                        <span class="text-[10px] font-semibold text-gray-500 dark:text-neutral-400 mr-0.5">Quick:</span>
                        <button type="button" id="presetTodayBtn" class="px-2 py-0.5 rounded-md border border-gray-200 dark:border-neutral-800 bg-gray-50 dark:bg-neutral-900/40 text-[11px] font-semibold text-gray-600 dark:text-neutral-400 hover:border-emerald-500 hover:text-emerald-600 dark:hover:text-emerald-400 cursor-pointer transition-all">
                            Today
                        </button>
                        <button type="button" id="presetYesterdayBtn" class="px-2 py-0.5 rounded-md border border-gray-200 dark:border-neutral-800 bg-gray-50 dark:bg-neutral-900/40 text-[11px] font-semibold text-gray-600 dark:text-neutral-400 hover:border-emerald-500 hover:text-emerald-600 dark:hover:text-emerald-400 cursor-pointer transition-all">
                            Yesterday
                        </button>
                        <button type="button" id="presetThisWeekBtn" class="px-2 py-0.5 rounded-md border border-gray-200 dark:border-neutral-800 bg-gray-50 dark:bg-neutral-900/40 text-[11px] font-semibold text-gray-600 dark:text-neutral-400 hover:border-emerald-500 hover:text-emerald-600 dark:hover:text-emerald-400 cursor-pointer transition-all">
                            This Week
                        </button>
                        <button type="button" id="presetThisMonthBtn" class="px-2 py-0.5 rounded-md border border-gray-200 dark:border-neutral-800 bg-gray-50 dark:bg-neutral-900/40 text-[11px] font-semibold text-gray-600 dark:text-neutral-400 hover:border-emerald-500 hover:text-emerald-600 dark:hover:text-emerald-400 cursor-pointer transition-all">
                            This Month
                        </button>
                        <button type="button" id="presetLastMonthBtn" class="px-2 py-0.5 rounded-md border border-gray-200 dark:border-neutral-800 bg-gray-50 dark:bg-neutral-900/40 text-[11px] font-semibold text-gray-600 dark:text-neutral-400 hover:border-emerald-500 hover:text-emerald-600 dark:hover:text-emerald-400 cursor-pointer transition-all">
                            Last Month
                        </button>
                    </div>
                </div>

                {{-- Subtle Divider --}}
                <div class="border-t border-gray-200 dark:border-neutral-800 pt-3">
                    {{-- Operating Session (small compact dropdown, out of the highlight) --}}
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <label for="modalSessionSelect" class="block font-semibold text-gray-900 dark:text-neutral-100 text-[11px]">Operating Session</label>
                            <p class="m-0 text-[10px] text-gray-500 dark:text-neutral-400">Filter logs by operating hours</p>
                        </div>
                        <div class="relative min-w-[190px]">
                            <select
                                id="modalSessionSelect"
                                class="h-8 w-full appearance-none rounded-lg border border-gray-200 dark:border-neutral-800 bg-gray-50 dark:bg-neutral-900/60 pl-2.5 pr-7 text-xs text-gray-900 dark:text-neutral-100 outline-none focus:border-emerald-500 cursor-pointer transition-colors"
                            >
                                <option value="all" {{ ($sessionFilter === 'all' || !$sessionFilter) ? 'selected' : '' }}>All Sessions (24 hrs)</option>
                                <option value="daytime" {{ $sessionFilter === 'daytime' ? 'selected' : '' }}>Daytime ({{ $daytimeHoursFormatted ?? '8:00 AM – 5:00 PM' }})</option>
                                <option value="nighttime" {{ ($sessionFilter === 'nighttime' || $sessionFilter === 'overnight') ? 'selected' : '' }}>Overnight ({{ $overnightHoursFormatted ?? '6:00 PM – 8:00 AM' }})</option>
                            </select>
                            <i class="bi bi-chevron-down absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] text-gray-400 pointer-events-none"></i>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Footer --}}
            <div class="flex items-center justify-between gap-3 px-5 py-3.5 border-t border-gray-200 dark:border-neutral-800 bg-gray-50/50 dark:bg-neutral-900/40">
                <button
                    type="button"
                    id="modalResetFilterBtn"
                    class="h-9 px-3.5 rounded-xl border border-gray-200 dark:border-neutral-800 bg-white dark:bg-neutral-800 text-xs font-semibold text-gray-600 dark:text-neutral-400 hover:border-rose-400 hover:text-rose-600 dark:hover:text-rose-400 cursor-pointer transition-all"
                >
                    Reset
                </button>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        id="modalCancelFilterBtn"
                        class="h-9 px-4 rounded-xl border border-gray-200 dark:border-neutral-800 bg-white dark:bg-neutral-800 text-xs font-semibold text-gray-900 dark:text-neutral-100 hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer transition-all"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        id="modalApplyFilterBtn"
                        class="h-9 px-5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer transition-all"
                    >
                        Apply Filter
                    </button>
                </div>
            </div>

        </div>
    </div>

    <x-staff_chatbot />
</body>
</html>

