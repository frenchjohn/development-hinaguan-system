<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Records & Archives — Hinaguan Nature Park</title>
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
    @vite([
        'resources/css/app.css',
        'resources/css/homepage.css',
        'resources/components/css_js/header.css',
        'resources/components/css_js/staff_sidemenu.css',
        'resources/css/chatbot.css',
        'resources/css/staff_css/staff_shared.css',
        'resources/components/css_js/header.js',
        'resources/components/css_js/sidemenu.js',
        'resources/js/staff_js/staff_records.js',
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
        body.staff-portal [class*="backdrop-blur"] {
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
        }
    </style>
</head>
<body class="antialiased staff-portal">
    <div class="dash-layout">
        <x-staff_sidemenu active="records" userName="{{ session('auth_user.name') ?? 'Staff User' }}" userRole="Staff" />

        <div class="dash-main">
            <x-header
                title="Records & Archives"
                subtitle="Historical records of checked-out guests, completed stays, no shows, and cancelled reservations"
            />

            <main class="dash-content p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">

                <!-- SUMMARY STRIP METRIC CARDS -->
                <div class="mb-5 grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-5">
                    <!-- Card 1: Guest Records -->
                    <article class="flex items-center gap-3.5 p-4 rounded-[var(--radius-lg)] border border-[var(--border)] bg-[var(--surface)] shadow-[var(--shadow-sm)] transition-all duration-200 hover:-translate-y-0.5">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-100/80 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="m-0 text-xl font-extrabold leading-tight text-[var(--ink)] tabular-nums" id="counterGuestRecords">{{ $guestRecordsCount }}</p>
                            <p class="m-0 text-xs font-bold text-[var(--ink)]">Guest Records</p>
                            <p class="m-0 text-[11px] text-[var(--ink-muted)] truncate">Checked-out visitors</p>
                        </div>
                    </article>

                    <!-- Card 2: Checked Out Stays -->
                    <article class="flex items-center gap-3.5 p-4 rounded-[var(--radius-lg)] border border-[var(--border)] bg-[var(--surface)] shadow-[var(--shadow-sm)] transition-all duration-200 hover:-translate-y-0.5">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-100/80 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="m-0 text-xl font-extrabold leading-tight text-[var(--ink)] tabular-nums" id="counterCheckedOut">{{ $checkedOutCount ?? $completedReservationsCount }}</p>
                            <p class="m-0 text-xs font-bold text-[var(--ink)]">Checked Out</p>
                            <p class="m-0 text-[11px] text-[var(--ink-muted)] truncate">Completed visits</p>
                        </div>
                    </article>

                    <!-- Card 3: No Show Records -->
                    <article class="flex items-center gap-3.5 p-4 rounded-[var(--radius-lg)] border border-[var(--border)] bg-[var(--surface)] shadow-[var(--shadow-sm)] transition-all duration-200 hover:-translate-y-0.5">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="m-0 text-xl font-extrabold leading-tight text-[var(--ink)] tabular-nums" id="counterNoShow">{{ $noShowCount ?? 0 }}</p>
                            <p class="m-0 text-xs font-bold text-[var(--ink)]">No Show</p>
                            <p class="m-0 text-[11px] text-[var(--ink-muted)] truncate">Unattended bookings</p>
                        </div>
                    </article>

                    <!-- Card 4: Cancelled Records -->
                    <article class="flex items-center gap-3.5 p-4 rounded-[var(--radius-lg)] border border-[var(--border)] bg-[var(--surface)] shadow-[var(--shadow-sm)] transition-all duration-200 hover:-translate-y-0.5">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-100/80 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="m-0 text-xl font-extrabold leading-tight text-[var(--ink)] tabular-nums" id="counterCancelled">{{ $cancelledCount ?? 0 }}</p>
                            <p class="m-0 text-xs font-bold text-[var(--ink)]">Cancelled</p>
                            <p class="m-0 text-[11px] text-[var(--ink-muted)] truncate">Voided bookings</p>
                        </div>
                    </article>

                    <!-- Card 5: Total Revenue Logged -->
                    <article class="flex items-center gap-3.5 p-4 rounded-[var(--radius-lg)] border border-[var(--border)] bg-[var(--surface)] shadow-[var(--shadow-sm)] transition-all duration-200 hover:-translate-y-0.5 sm:col-span-2 lg:col-span-1">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-100/80 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="m-0 text-xl font-extrabold leading-tight text-[var(--ink)] tabular-nums" id="counterRevenueCollected">₱{{ number_format($completedRevenue, 0) }}</p>
                            <p class="m-0 text-xs font-bold text-[var(--ink)]">Total Revenue</p>
                            <p class="m-0 text-[11px] text-[var(--ink-muted)] truncate">Ingested funds</p>
                        </div>
                    </article>
                </div>


                {{-- RESERVATION RECORDS TABLE --}}
                <div class="min-w-0">

                    <!-- RESERVATION RECORDS -->
                    @php
                        $totalResvCount = $checkedOutReservations->count();
                        $walkInCount  = $checkedOutReservations->where('reservation_type', 'walk_in')->count();
                        $onlineCount  = $checkedOutReservations->where('reservation_type', '!=', 'walk_in')->count();
                    @endphp
                    <section data-tab-content="reservations">
                        <div class="my-4 rounded-[var(--radius-lg)] border border-[var(--border)] bg-[var(--surface)] p-5 shadow-[var(--shadow-sm)] relative">
                            {{-- Section Header & Top Controls --}}
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[var(--border)] pb-4 mb-4">
                                <div class="flex items-center gap-2.5 flex-wrap">
                                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300">
                                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                        </svg>
                                    </span>
                                    <div>
                                        <h3 class="m-0 text-sm font-bold text-[var(--ink)]">Reservation Records Log</h3>
                                        <p class="m-0 text-[11px] text-[var(--ink-muted)]">Completed, no-show, and cancelled reservations</p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    {{-- All / Online / Walk-in section buttons --}}
                                    <div class="h-9 inline-flex items-center gap-1 rounded-xl border border-[var(--border)] bg-gray-50 dark:bg-neutral-900/40 p-1 text-xs">
                                        <button type="button" id="tabAll" data-resv-type="all"
                                            class="resv-type-tab resv-type-tab--active inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-[#178a52] px-2.5 py-1 text-xs font-bold text-white shadow-2xs transition-all">
                                            <span>All</span>
                                            <span class="rounded-full bg-white/25 px-1.5 py-0.2 text-[10px] font-bold">{{ $totalResvCount }}</span>
                                        </button>
                                        <button type="button" id="tabOnline" data-resv-type="online"
                                            class="resv-type-tab inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold text-[var(--ink-muted)] hover:text-[var(--ink)] transition-all">
                                            <span>Online</span>
                                            <span class="rounded-full bg-gray-200/80 dark:bg-neutral-800 px-1.5 py-0.2 text-[10px] font-bold text-[var(--ink-muted)]">{{ $onlineCount }}</span>
                                        </button>
                                        <button type="button" id="tabWalkIn" data-resv-type="walk_in"
                                            class="resv-type-tab inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold text-[var(--ink-muted)] hover:text-[var(--ink)] transition-all">
                                            <span>Walk-in</span>
                                            <span class="rounded-full bg-gray-200/80 dark:bg-neutral-800 px-1.5 py-0.2 text-[10px] font-bold text-[var(--ink-muted)]">{{ $walkInCount }}</span>
                                        </button>
                                    </div>

                                    <div class="relative">
                                        <i class="bi bi-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-[var(--ink-muted)]"></i>
                                        <input type="search" id="reservationSearchInput" placeholder="Search guest, email, phone, ID..." class="h-9 w-56 sm:w-64 rounded-xl border border-[var(--border)] bg-gray-50 dark:bg-neutral-900/40 pl-8 pr-3 text-xs text-[var(--ink)] placeholder:text-[var(--ink-muted)] focus:bg-[var(--surface)] focus:border-emerald-500 focus:outline-none transition-all shadow-2xs">
                                    </div>

                                    <button type="button" id="printRecordsPdfBtn" class="h-9 inline-flex items-center justify-center gap-1.5 rounded-xl border border-[var(--border)] bg-gray-50 dark:bg-neutral-900/40 px-3.5 text-xs font-semibold text-[var(--ink)] transition-all hover:border-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-300 shadow-2xs cursor-pointer" title="Print currently filtered records as PDF">
                                        <i class="bi bi-printer text-xs text-emerald-600 dark:text-emerald-400"></i>
                                        <span>Print as PDF</span>
                                    </button>
                                </div>
                            </div>

                            {{-- Filter Panel (Permanently Open, matching Check-Ins) --}}
                            <div class="guest-filter-shell mb-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 items-stretch gap-3 rounded-xl border border-[var(--border)] bg-gray-50/70 dark:bg-neutral-900/40 p-4 shadow-2xs" id="reservationFilterPanel">
                                {{-- 1. Status --}}
                                <div class="rounded-xl border border-[var(--border)] bg-white dark:bg-neutral-900 p-3 shadow-2xs flex flex-col justify-between gap-1.5 focus-within:border-emerald-500 transition-colors">
                                    <label for="reservationStatusFilter" class="flex items-center gap-1.5 text-xs font-bold text-[var(--ink)]">
                                        <i class="bi bi-check2-circle text-emerald-600 dark:text-emerald-400"></i>
                                        <span>Status</span>
                                    </label>
                                    <select id="reservationStatusFilter" class="w-full appearance-none rounded-lg border border-[var(--border)] bg-gray-50 dark:bg-neutral-800 px-3 py-1.5 text-xs font-medium text-[var(--ink)] outline-none focus:border-emerald-500 cursor-pointer transition-colors">
                                        <option value="all">All Statuses</option>
                                        <option value="checked out">Checked Out</option>
                                        <option value="no show">No Show</option>
                                        <option value="cancelled">Cancelled</option>
                                    </select>
                                    <span class="text-[10px] text-[var(--ink-muted)]">Filter by final outcome</span>
                                </div>

                                {{-- 2. Checked In By --}}
                                <div class="rounded-xl border border-[var(--border)] bg-white dark:bg-neutral-900 p-3 shadow-2xs flex flex-col justify-between gap-1.5 focus-within:border-emerald-500 transition-colors">
                                    <label for="reservationCheckInStaffFilter" class="flex items-center gap-1.5 text-xs font-bold text-[var(--ink)]">
                                        <i class="bi bi-box-arrow-in-right text-emerald-600 dark:text-emerald-400"></i>
                                        <span>Checked In By</span>
                                    </label>
                                    <select id="reservationCheckInStaffFilter" class="w-full appearance-none rounded-lg border border-[var(--border)] bg-gray-50 dark:bg-neutral-800 px-3 py-1.5 text-xs font-medium text-[var(--ink)] outline-none focus:border-emerald-500 cursor-pointer transition-colors">
                                        <option value="all">All Staff</option>
                                        @foreach($staffMembersList ?? [] as $staffMember)
                                            <option value="{{ strtolower($staffMember) }}">{{ $staffMember }}</option>
                                        @endforeach
                                    </select>
                                    <span class="text-[10px] text-[var(--ink-muted)]">Handling check-in staff</span>
                                </div>

                                {{-- 3. Checked Out By --}}
                                <div class="rounded-xl border border-[var(--border)] bg-white dark:bg-neutral-900 p-3 shadow-2xs flex flex-col justify-between gap-1.5 focus-within:border-emerald-500 transition-colors">
                                    <label for="reservationCheckOutStaffFilter" class="flex items-center gap-1.5 text-xs font-bold text-[var(--ink)]">
                                        <i class="bi bi-box-arrow-right text-emerald-600 dark:text-emerald-400"></i>
                                        <span>Checked Out By</span>
                                    </label>
                                    <select id="reservationCheckOutStaffFilter" class="w-full appearance-none rounded-lg border border-[var(--border)] bg-gray-50 dark:bg-neutral-800 px-3 py-1.5 text-xs font-medium text-[var(--ink)] outline-none focus:border-emerald-500 cursor-pointer transition-colors">
                                        <option value="all">All Staff</option>
                                        @foreach($staffMembersList ?? [] as $staffMember)
                                            <option value="{{ strtolower($staffMember) }}">{{ $staffMember }}</option>
                                        @endforeach
                                    </select>
                                    <span class="text-[10px] text-[var(--ink-muted)]">Handling check-out staff</span>
                                </div>

                                {{-- 4. Sort By --}}
                                <div class="rounded-xl border border-[var(--border)] bg-white dark:bg-neutral-900 p-3 shadow-2xs flex flex-col justify-between gap-1.5 focus-within:border-emerald-500 transition-colors">
                                    <label for="reservationSortSelect" class="flex items-center gap-1.5 text-xs font-bold text-[var(--ink)]">
                                        <i class="bi bi-sort-down text-emerald-600 dark:text-emerald-400"></i>
                                        <span>Sort Order</span>
                                    </label>
                                    <select id="reservationSortSelect" class="w-full appearance-none rounded-lg border border-[var(--border)] bg-gray-50 dark:bg-neutral-800 px-3 py-1.5 text-xs font-semibold text-[var(--ink)] outline-none focus:border-emerald-500 cursor-pointer transition-colors">
                                        <option value="date-desc">Date (Newest first)</option>
                                        <option value="date-asc">Date (Oldest first)</option>
                                        <option value="res-id-desc">Reservation ID (High-Low)</option>
                                        <option value="res-id-asc">Reservation ID (Low-High)</option>
                                        <option value="name-asc">Main Guest Name (A-Z)</option>
                                        <option value="name-desc">Main Guest Name (Z-A)</option>
                                        <option value="amount-desc">Amount Paid (High-Low)</option>
                                    </select>
                                    <span class="text-[10px] text-[var(--ink-muted)]">Active sort criterion</span>
                                </div>

                                {{-- 5. Date Range & Reset --}}
                                <div class="sm:col-span-2 rounded-xl border border-[var(--border)] bg-white dark:bg-neutral-900 p-3 shadow-2xs flex flex-col justify-between gap-1.5 focus-within:border-emerald-500 transition-colors">
                                    <div class="flex items-center justify-between">
                                        <span class="flex items-center gap-1.5 text-xs font-bold text-[var(--ink)]">
                                            <i class="bi bi-calendar-range text-emerald-600 dark:text-emerald-400"></i>
                                            <span>Date Range</span>
                                        </span>
                                        <button type="button" id="reservationFiltersClear" class="cursor-pointer text-[10px] font-bold text-rose-600 hover:underline">Reset</button>
                                    </div>
                                    <div class="grid grid-cols-2 gap-1.5">
                                        <input type="date" id="reservationCheckOutFrom" class="w-full rounded-lg border border-[var(--border)] bg-gray-50 dark:bg-neutral-800 px-2 py-1 text-[11px] font-medium text-[var(--ink)] outline-none focus:border-emerald-500 transition-colors" title="From Date">
                                        <input type="date" id="reservationCheckOutTo" class="w-full rounded-lg border border-[var(--border)] bg-gray-50 dark:bg-neutral-800 px-2 py-1 text-[11px] font-medium text-[var(--ink)] outline-none focus:border-emerald-500 transition-colors" title="To Date">
                                    </div>
                                    <div class="flex justify-between text-[10px] text-[var(--ink-muted)]">
                                        <span>From</span>
                                        <span>To</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Scrollable Table Container (matching Check-Ins) --}}
                            <div class="overflow-x-auto overflow-y-auto max-h-[460px] rounded-xl border border-[var(--border)] custom-scrollbar" id="reservationTableWrap" style="max-height: 460px;">
                                <table class="w-full text-left text-xs border-separate border-spacing-0" id="staffRecordsTable">
                                    <thead class="sticky top-0 z-10 shadow-xs">
                                        <tr class="font-semibold text-[var(--ink-muted)]">
                                            <th class="sticky top-0 z-10 py-3 px-4 whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)]">Reservation</th>
                                            <th class="sticky top-0 z-10 py-3 px-4 whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)] min-w-[200px]">Main Guest</th>
                                            <th class="sticky top-0 z-10 py-3 px-4 text-center whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)]">Guests</th>
                                            <th class="sticky top-0 z-10 py-3 px-4 text-center whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)]">Status</th>
                                            <th class="sticky top-0 z-10 py-3 px-4 whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)]">Schedule / Check-in</th>
                                            <th class="sticky top-0 z-10 py-3 px-4 whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)]">Check-out / Activity</th>
                                            <th class="sticky top-0 z-10 py-3 px-4 text-right whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)]">Paid / Total</th>
                                            <th class="sticky top-0 z-10 py-3 px-4 text-center whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)] w-10"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="reservationTableBody">
                                        @php
                                            $walkInReservations = $checkedOutReservations->filter(fn($r) => ($r->reservation_type ?? '') === 'walk_in');
                                            $onlineReservations = $checkedOutReservations->filter(fn($r) => ($r->reservation_type ?? '') !== 'walk_in');

                                            $formatGroupCheckoutBlade = function (array $members, $fallbackCheckOut = null): string {
                                                $counts = [];
                                                foreach ($members as $m) {
                                                    $rawCo = $m['checked_out_at'] ?? $fallbackCheckOut;
                                                    $dateStr = $rawCo ? \Carbon\Carbon::parse($rawCo)->format('M d, Y · h:i A') : 'Completed at checkout';
                                                    $counts[$dateStr] = ($counts[$dateStr] ?? 0) + 1;
                                                }
                                                if (count($counts) <= 1) {
                                                    return array_key_first($counts) ?? ($fallbackCheckOut ? \Carbon\Carbon::parse($fallbackCheckOut)->format('M d, Y · h:i A') : 'Completed at checkout');
                                                }
                                                $parts = [];
                                                foreach ($counts as $date => $cnt) {
                                                    $parts[] = "{$cnt}x ({$date})";
                                                }
                                                return implode(', ', $parts);
                                            };
                                        @endphp

                                        @forelse ($onlineReservations as $reservation)
                                            @php
                                                $normalizedStatus = trim((string) $reservation->status);
                                                $allGuestsCheckedOut = $reservation->reservationGuests->isNotEmpty() && $reservation->reservationGuests->every(fn ($g) => $g->checked_out_at !== null);
                                                
                                                if (in_array($normalizedStatus, ['No Show', 'no show', 'No show', 'no_show'])) {
                                                    $displayStatus = 'No Show';
                                                    $statusTheme = 'bg-slate-100 text-slate-700 border-slate-300 dark:bg-slate-800/50 dark:text-slate-300 dark:border-slate-700';
                                                } elseif (in_array($normalizedStatus, ['Cancelled', 'cancelled', 'Cancel'])) {
                                                    $displayStatus = 'Cancelled';
                                                    $statusTheme = 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/40';
                                                } else {
                                                    $displayStatus = 'Checked Out';
                                                    $statusTheme = 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/40';
                                                }

                                                $lastGuestCheckout = $reservation->reservationGuests->pluck('checked_out_at')->filter()->max();
                                                $displayCheckout = $reservation->check_out ?: $lastGuestCheckout;
                                                $effectiveDate = $displayCheckout ?: ($reservation->reservation_date ?: $reservation->created_at);
                                                $resDetail = $reservationData[$reservation->id] ?? null;
                                                $checkInStaff = $resDetail['checked_in_staff'] ?? '';
                                                $checkOutStaff = $resDetail['checked_out_staff'] ?? '';
                                                $guestInitials = collect(explode(' ', trim((string) ($reservation->booker_name ?? ''))))
                                                    ->filter()
                                                    ->take(2)
                                                    ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                                                    ->implode('') ?: '?';
                                            @endphp
                                            <tr
                                                class="reservation-row group transition-colors hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer select-none"
                                                data-reservation-id="{{ $reservation->id }}"
                                                data-reservation-type="{{ $reservation->reservation_type === 'walk_in' ? 'walk_in' : 'online' }}"
                                                data-guest-count="{{ $reservation->number_of_guests ?? 1 }}"
                                                data-booker-name="{{ strtolower($reservation->booker_name ?? '') }}"
                                                data-email="{{ strtolower($reservation->email ?? '') }}"
                                                data-status="{{ strtolower($displayStatus) }}"
                                                data-checked-in-by="{{ strtolower($checkInStaff) }}"
                                                data-checked-out-by="{{ strtolower($checkOutStaff) }}"
                                                data-check-out="{{ $effectiveDate ?? '' }}"
                                                data-amount="{{ (float) ($reservation->amount_paid ?? 0) }}"
                                                data-search="{{ strtolower(trim(($reservation->booker_name ?? '') . ' ' . ($reservation->email ?? '') . ' ' . ($reservation->phone ?? '') . ' ' . $reservation->formatted_id . ' res #' . $reservation->formatted_id . ' ' . $reservation->id . ' res #' . $reservation->id . ' ' . $displayStatus)) }}"
                                                tabindex="0"
                                                role="button"
                                            >
                                                <td class="py-3 px-4 whitespace-nowrap border-b border-[var(--border)] align-middle">
                                                    <div class="flex items-center gap-2 min-w-0">
                                                        @if($reservation->reservationGuests->count() > 0)
                                                            <button type="button" class="btn-expand-row flex h-6 w-6 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-[var(--border)] bg-gray-50 dark:bg-neutral-800 text-[var(--ink-muted)] transition-all hover:bg-[#178a52] hover:text-white [&.expanded]:rotate-180 [&.expanded]:text-[#178a52]" data-expand-reservation="{{ $reservation->id }}" aria-label="Toggle Companions">
                                                                <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
                                                            </button>
                                                        @endif
                                                        <div class="min-w-0">
                                                            <span class="inline-flex items-center gap-0.5 rounded-lg bg-gray-100 dark:bg-neutral-800 px-2 py-0.5 text-xs font-bold text-[var(--ink)] font-mono">
                                                                <i class="bi bi-hash text-[10px] text-[var(--ink-muted)]"></i>{{ $reservation->formatted_id }}
                                                            </span>
                                                            <div class="mt-1 text-[11px] text-[var(--ink-muted)]">
                                                                {{ ($reservation->reservation_type ?? 'online') === 'walk_in' ? 'Walk-in' : 'Online' }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-3 px-4 border-b border-[var(--border)] align-middle">
                                                    <div class="flex items-center gap-2.5">
                                                        <div class="h-8 w-8 rounded-full bg-emerald-900 dark:bg-emerald-800 text-white text-[11px] font-bold flex items-center justify-center shrink-0">
                                                            {{ $guestInitials }}
                                                        </div>
                                                        <div class="min-w-0">
                                                            <div class="font-bold text-[var(--ink)] truncate max-w-[210px]">{{ $reservation->booker_name }}</div>
                                                            <div class="text-[11px] text-[var(--ink-muted)] truncate max-w-[210px]">{{ $reservation->email ?: 'No email' }} · {{ $reservation->phone ?: 'No phone' }}</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-3 px-4 text-center whitespace-nowrap border-b border-[var(--border)] align-middle">
                                                    <div class="font-bold text-[var(--ink)]">{{ $reservation->number_of_guests }} Total</div>
                                                </td>
                                                <td class="py-3 px-4 text-center whitespace-nowrap border-b border-[var(--border)] align-middle">
                                                    <span class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $statusTheme }}">{{ $displayStatus }}</span>
                                                </td>
                                                <td class="py-3 px-4 whitespace-nowrap border-b border-[var(--border)] align-middle">
                                                    @if($reservation->check_in)
                                                        <div class="font-semibold text-[var(--ink)]">{{ \Carbon\Carbon::parse($reservation->check_in)->format('M d, Y') }}</div>
                                                        <div class="text-[11px] text-[var(--ink-muted)]">{{ \Carbon\Carbon::parse($reservation->check_in)->format('h:i A') }}</div>
                                                    @elseif($reservation->reservation_date)
                                                        <div class="font-semibold text-[var(--ink)]">{{ \Carbon\Carbon::parse($reservation->reservation_date)->format('M d, Y') }}</div>
                                                        <div class="text-[11px] text-[var(--ink-muted)]">{{ $reservation->start_slot ?? 'Daytime' }}</div>
                                                    @else
                                                        <span class="text-[var(--ink-muted)]">N/A</span>
                                                    @endif
                                                </td>
                                                <td class="py-3 px-4 whitespace-nowrap border-b border-[var(--border)] align-middle">
                                                    @if($displayCheckout)
                                                        <div class="font-semibold text-[var(--ink)]">{{ \Carbon\Carbon::parse($displayCheckout)->format('M d, Y') }}</div>
                                                        <div class="text-[11px] text-[var(--ink-muted)]">{{ \Carbon\Carbon::parse($displayCheckout)->format('h:i A') }}</div>
                                                    @elseif($reservation->end_date)
                                                        <div class="font-semibold text-[var(--ink)]">{{ \Carbon\Carbon::parse($reservation->end_date)->format('M d, Y') }}</div>
                                                        <div class="text-[11px] text-[var(--ink-muted)]">{{ $reservation->end_slot ?? 'Daytime' }}</div>
                                                    @else
                                                        <span class="text-[var(--ink-muted)]">N/A</span>
                                                    @endif
                                                </td>
                                                <td class="py-3 px-4 text-right whitespace-nowrap border-b border-[var(--border)] align-middle tabular-nums">
                                                    <div class="font-bold text-emerald-600 dark:text-emerald-400">₱{{ number_format($reservation->amount_paid, 2) }}</div>
                                                    <div class="text-[11px] text-[var(--ink-muted)]">of ₱{{ number_format($reservation->total_amount, 2) }}</div>
                                                    @if(in_array(strtolower((string)$reservation->status), ['cancelled', 'cancel']) && (float)($reservation->refunded_amount ?? 0) > 0)
                                                        <div class="text-[10px] text-rose-600 dark:text-rose-400 font-semibold mt-0.5">(₱{{ number_format($reservation->refunded_amount, 2) }} refunded)</div>
                                                    @endif
                                                </td>
                                                <td class="py-3 px-4 text-center whitespace-nowrap border-b border-[var(--border)] align-middle text-[var(--ink-muted)]">
                                                    <i class="bi bi-chevron-right text-xs"></i>
                                                </td>
                                            </tr>

                                            {{-- COMPANION ROWS --}}
                                            @php
                                                $isBulkCompanionName = function (?string $name): bool {
                                                    $name = strtolower(trim((string) $name));
                                                    return str_starts_with($name, 'bulk') || str_contains($name, 'companion');
                                                };

                                                $bulkAgeGroupLabel = function ($age): string {
                                                    if ($age === null || $age === '') return 'Unknown';
                                                    if (!is_numeric($age)) return (string) $age;
                                                    $age = (int) $age;
                                                    if ($age <= 12) return '0-12';
                                                    if ($age <= 17) return '13-17';
                                                    if ($age <= 59) return '18-59';
                                                    return '60+';
                                                };

                                                $formatGroupCheckoutBlade = function (array $members, ?string $fallbackCheckout = null): string {
                                                    if (empty($members)) {
                                                        return $fallbackCheckout ? \Carbon\Carbon::parse($fallbackCheckout)->format('M d, Y · h:i A') : 'Completed at checkout';
                                                    }
                                                    $counts = [];
                                                    foreach ($members as $m) {
                                                        $raw = $m['checked_out_at'] ?? $fallbackCheckout;
                                                        $formatted = $raw ? \Carbon\Carbon::parse($raw)->format('M d, Y · h:i A') : 'Completed at checkout';
                                                        $counts[$formatted] = ($counts[$formatted] ?? 0) + 1;
                                                    }
                                                    if (count($counts) <= 1) {
                                                        return !empty($counts) ? (string) array_key_first($counts) : ($fallbackCheckout ? \Carbon\Carbon::parse($fallbackCheckout)->format('M d, Y · h:i A') : 'Completed at checkout');
                                                    }
                                                    $parts = [];
                                                    foreach ($counts as $dateStr => $count) {
                                                        $parts[] = "{$count}x ({$dateStr})";
                                                    }
                                                    return implode(', ', $parts);
                                                };

                                                $companionGuests = $reservation->reservationGuests->filter(fn ($g) => ! $g->is_primary_guest && $g->customer);
                                                $groupedCompanionRows = [];
                                                $bulkGroupsForRes = [];

                                                foreach ($companionGuests as $guest) {
                                                    $customer = $guest->customer;
                                                    if ($isBulkCompanionName($customer->first_name)) {
                                                        $ageGroup = $bulkAgeGroupLabel($customer->age);
                                                        $gender = $customer->gender ?? 'N/A';
                                                        $genderLower = strtolower($gender);
                                                        $nationality = $customer->is_foreigner ? 'Foreigner' : 'Filipino';
                                                        $key = "{$reservation->id}|{$ageGroup}|{$genderLower}|{$nationality}";

                                                        if (! isset($bulkGroupsForRes[$key])) {
                                                            $bulkGroupsForRes[$key] = [
                                                                'type' => 'bulk',
                                                                'key' => $key,
                                                                'name' => 'Bulk Companions',
                                                                'age_group' => $ageGroup,
                                                                'gender' => $gender,
                                                                'nationality' => $nationality,
                                                                'is_foreigner' => (bool) $customer->is_foreigner,
                                                                'has_pool_access' => false,
                                                                'pool_access_count' => 0,
                                                                'count' => 0,
                                                                'members' => [],
                                                            ];
                                                        }
                                                        $bulkGroupsForRes[$key]['count']++;
                                                        if ($guest->has_pool_access) {
                                                            $bulkGroupsForRes[$key]['has_pool_access'] = true;
                                                            $bulkGroupsForRes[$key]['pool_access_count']++;
                                                        }
                                                        $bulkGroupsForRes[$key]['members'][] = [
                                                            'customer_id' => $customer->id,
                                                            'has_pool_access' => (bool) $guest->has_pool_access,
                                                            'check_in' => $guest->reservation?->check_in ? \Carbon\Carbon::parse($guest->reservation->check_in)->toDateTimeString() : null,
                                                            'checked_out_at' => $guest->checked_out_at ? \Carbon\Carbon::parse($guest->checked_out_at)->toDateTimeString() : null,
                                                        ];
                                                    } else {
                                                        $groupedCompanionRows[] = [
                                                            'type' => 'regular',
                                                            'guest' => $guest,
                                                        ];
                                                    }
                                                }

                                                foreach ($bulkGroupsForRes as $bg) {
                                                    $groupedCompanionRows[] = $bg;
                                                }
                                            @endphp

                                            @foreach ($groupedCompanionRows as $compRow)
                                                @if ($compRow['type'] === 'bulk')
                                                    <tr
                                                        class="companion-row companion-of-{{ $reservation->id }} group cursor-pointer select-none bg-[#f6faf7] dark:bg-[#111f16] hover:bg-[#ebf5ed] dark:hover:bg-[#162a1e] transition-colors border-l-4 border-l-emerald-600"
                                                        data-bulk-group="true"
                                                        data-bulk-key="{{ $compRow['key'] }}"
                                                        data-bulk-name="{{ $compRow['name'] }}"
                                                        data-bulk-count="{{ $compRow['count'] }}"
                                                        data-bulk-age="{{ $compRow['age_group'] }}"
                                                        data-bulk-gender="{{ $compRow['gender'] }}"
                                                        data-bulk-nationality="{{ $compRow['nationality'] }}"
                                                        data-has-pool="{{ ($compRow['has_pool_access'] ?? false) ? 'true' : 'false' }}"
                                                        data-reservation-id="{{ $reservation->id }}"
                                                        data-bulk-members='@json($compRow['members'])'
                                                        tabindex="0"
                                                        role="button"
                                                        aria-label="View {{ $compRow['name'] }} group details"
                                                        style="display: none;"
                                                    >
                                                        <td colspan="2" class="py-2.5 px-5 pl-12">
                                                            <div class="cell-person cell-person--companion flex items-center gap-3 min-w-0">
                                                                <span class="cell-person__avatar cell-person__avatar--bulk flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white shadow-2xs" title="Bulk Companion Group">
                                                                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M8.25 6.75a3.75 3.75 0 117.5 0 3.75 3.75 0 01-7.5 0zM15.75 9.75a3 3 0 116 0 3 3 0 01-6 0zM2.25 9.75a3 3 0 116 0 3 3 0 01-6 0zM6.31 15.117A6.745 6.745 0 0112 12a6.745 6.745 0 016.709 7.498.75.75 0 01-.372.568A12.696 12.696 0 0112 21.75c-2.305 0-4.47-.612-6.337-1.684a.75.75 0 01-.372-.568 6.787 6.787 0 011.019-4.38z" clip-rule="evenodd" /><path d="M5.082 14.254a8.287 8.287 0 00-1.308 5.135 9.687 9.687 0 01-1.764-.44l-.115-.04a.563.563 0 01-.373-.487l-.01-.121a3.75 3.75 0 016.576-3.036 7.525 7.525 0 00-3.006-1.011zM18.918 14.254a8.287 8.287 0 011.308 5.135 9.687 9.687 0 001.764-.44l.115-.04a.563.563 0 00.373-.487l.01-.121a3.75 3.75 0 00-6.576-3.036 7.525 7.525 0 013.006-1.011z" /></svg>
                                                                </span>
                                                                <div class="cell-person__body min-w-0">
                                                                    <div class="guest-name text-xs font-bold text-[#0d2c1d] dark:text-[#f5f5f0] flex items-center gap-1.5 flex-wrap">
                                                                        <span>{{ $compRow['name'] }}</span>
                                                                        <span class="px-2 py-0.5 text-[0.65rem] font-bold rounded-full bg-[#e0eae2] text-[#2c5f3e] dark:bg-[#1a3324] dark:text-[#8fd0ab]">{{ $compRow['count'] }}x</span>
                                                                        @if ($compRow['has_pool_access'] ?? false)
                                                                            <span class="inline-flex items-center gap-1 rounded-md bg-[#e0f2fe] dark:bg-[#082f49] px-1.5 py-0.5 text-[0.65rem] font-bold text-[#0284c7] dark:text-[#38bdf8] border border-[#bae6fd] dark:border-[#0369a1]/40 shadow-2xs" title="{{ $compRow['pool_access_count'] ?? $compRow['count'] }} with Pool">
                                                                                <svg class="h-2.5 w-2.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0 3-1 4.5 0M2.25 16.5c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0 3-1 4.5 0M2.25 20.25c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0 3-1 4.5 0" /></svg>
                                                                                Pool ({{ $compRow['pool_access_count'] ?? $compRow['count'] }})
                                                                            </span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="guest-meta text-[0.7rem] text-[#718774] dark:text-[#889b8a]">Bulk companion group</div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="py-2.5 px-4 text-xs font-medium text-[#0d2c1d] dark:text-[#f5f5f0]">{{ $compRow['age_group'] }}</td>
                                                        <td class="py-2.5 px-4"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $compRow['is_foreigner'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-[#e8eee9] text-[#2c5f3e] dark:bg-[#202722] dark:text-gray-300' }}">{{ $compRow['nationality'] }}</span></td>
                                                        <td class="py-2.5 px-4 text-xs text-[#5a6b5c] dark:text-[#a8b8a8]">
                                                            @php
                                                                $groupCheckIn = $compRow['members'][0]['check_in'] ?? ($reservation->check_in ? \Carbon\Carbon::parse($reservation->check_in)->toDateTimeString() : null);
                                                            @endphp
                                                            @if($groupCheckIn)
                                                                <div class="font-bold text-[#0d2c1d] dark:text-[#f5f5f0]">{{ \Carbon\Carbon::parse($groupCheckIn)->format('M d, Y') }}</div>
                                                                <div class="text-[0.7rem] text-[#718774] dark:text-[#889b8a]">{{ \Carbon\Carbon::parse($groupCheckIn)->format('h:i A') }}</div>
                                                            @else
                                                                <span class="text-[#889b8a]">N/A</span>
                                                            @endif
                                                        </td>
                                                        <td class="py-2.5 px-4 text-xs text-[#5a6b5c] dark:text-[#a8b8a8]">
                                                            @php
                                                                $groupCheckoutFormatted = $formatGroupCheckoutBlade($compRow['members'], $reservation->check_out);
                                                            @endphp
                                                            <div class="font-bold text-[#0d2c1d] dark:text-[#f5f5f0] leading-snug">{{ $groupCheckoutFormatted }}</div>
                                                        </td>
                                                        <td colspan="2"></td>
                                                    </tr>
                                                @else
                                                    @php
                                                        $guest = $compRow['guest'];
                                                        $compHasPool = (bool) ($guest->has_pool_access ?? false);
                                                    @endphp
                                                    <tr
                                                        class="companion-row companion-of-{{ $reservation->id }} group cursor-pointer select-none bg-[#f6faf7] dark:bg-[#111f16] hover:bg-[#ebf5ed] dark:hover:bg-[#162a1e] transition-colors border-l-4 border-l-emerald-600"
                                                        data-customer-id="{{ $guest->customer->id }}"
                                                        data-has-pool="{{ $compHasPool ? 'true' : 'false' }}"
                                                        tabindex="0"
                                                        role="button"
                                                        aria-label="View details for {{ collect([$guest->customer->first_name, $guest->customer->middle_name, $guest->customer->last_name])->filter()->join(' ') }}"
                                                        style="display: none;"
                                                    >
                                                        <td colspan="2" class="py-2.5 px-5 pl-12">
                                                            <div class="cell-person cell-person--companion flex items-center gap-3 min-w-0">
                                                                <span class="cell-person__avatar cell-person__avatar--companion flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-700 text-white shadow-2xs" title="Companion">
                                                                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 119 0 4.5 4.5 0 01-9 0zM3.751 20.105a8.25 8.25 0 0116.498 0 .75.75 0 01-.437.695A18.683 18.683 0 0112 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 01-.437-.695z" clip-rule="evenodd" /></svg>
                                                                </span>
                                                                <div class="cell-person__body min-w-0">
                                                                    <div class="guest-name text-xs font-bold text-[#0d2c1d] dark:text-[#f5f5f0] flex items-center gap-1.5 flex-wrap">
                                                                        <span>{{ collect([$guest->customer->first_name, $guest->customer->middle_name, $guest->customer->last_name])->filter()->join(' ') }}</span>
                                                                        @if ($compHasPool)
                                                                            <span class="inline-flex items-center gap-1 rounded-md bg-[#e0f2fe] dark:bg-[#082f49] px-1.5 py-0.5 text-[0.65rem] font-bold text-[#0284c7] dark:text-[#38bdf8] border border-[#bae6fd] dark:border-[#0369a1]/40 shadow-2xs" title="Availing Pool Access">
                                                                                <svg class="h-2.5 w-2.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0 3-1 4.5 0M2.25 16.5c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0 3-1 4.5 0M2.25 20.25c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0 3-1 4.5 0" /></svg>
                                                                                Pool Access
                                                                            </span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="guest-meta text-[0.7rem] text-[#718774] dark:text-[#889b8a] font-mono">ID: #{{ $guest->customer->id }} · Companion</div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="py-2.5 px-4 text-xs font-medium text-[#0d2c1d] dark:text-[#f5f5f0]">{{ $guest->customer->age ?? 'N/A' }}</td>
                                                        <td class="py-2.5 px-4"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $guest->customer->is_foreigner ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-[#e8eee9] text-[#2c5f3e] dark:bg-[#202722] dark:text-gray-300' }}">{{ $guest->customer->is_foreigner ? 'Foreigner' : 'Filipino' }}</span></td>
                                                        <td class="py-2.5 px-4 text-xs text-[#5a6b5c] dark:text-[#a8b8a8]">
                                                            @php
                                                                $compCheckIn = $guest->reservation?->check_in ?? $reservation->check_in;
                                                            @endphp
                                                            @if($compCheckIn)
                                                                <div class="font-bold text-[#0d2c1d] dark:text-[#f5f5f0]">{{ \Carbon\Carbon::parse($compCheckIn)->format('M d, Y') }}</div>
                                                                <div class="text-[0.7rem] text-[#718774] dark:text-[#889b8a]">{{ \Carbon\Carbon::parse($compCheckIn)->format('h:i A') }}</div>
                                                            @else
                                                                <span class="text-[#889b8a]">N/A</span>
                                                            @endif
                                                        </td>
                                                        <td class="py-2.5 px-4 text-xs text-[#5a6b5c] dark:text-[#a8b8a8]">
                                                            @php
                                                                $compCheckOut = $guest->checked_out_at ?? $reservation->check_out;
                                                            @endphp
                                                            @if($compCheckOut)
                                                                <div class="font-bold text-[#0d2c1d] dark:text-[#f5f5f0]">{{ \Carbon\Carbon::parse($compCheckOut)->format('M d, Y') }}</div>
                                                                <div class="text-[0.7rem] text-[#718774] dark:text-[#889b8a]">{{ \Carbon\Carbon::parse($compCheckOut)->format('h:i A') }}</div>
                                                            @else
                                                                <span class="text-[#889b8a]">Completed at checkout</span>
                                                            @endif
                                                        </td>
                                                        <td colspan="2"></td>
                                                    </tr>
                                                @endif
                                            @endforeach
                                        @empty
                                            <tr class="online-empty-placeholder empty-placeholder-row"><td colspan="8" class="px-5 py-8 text-center text-xs text-[#889b8a] italic">No online reservation records.</td></tr>
                                        @endforelse

                                        @forelse ($walkInReservations as $reservation)
                                            @php
                                                $normalizedStatus = trim((string) $reservation->status);
                                                $allGuestsCheckedOut = $reservation->reservationGuests->isNotEmpty() && $reservation->reservationGuests->every(fn ($g) => $g->checked_out_at !== null);
                                                
                                                if (in_array($normalizedStatus, ['No Show', 'no show', 'No show', 'no_show'])) {
                                                    $displayStatus = 'No Show';
                                                    $statusTheme = 'bg-slate-100 text-slate-700 border-slate-300 dark:bg-slate-800/50 dark:text-slate-300 dark:border-slate-700';
                                                } elseif (in_array($normalizedStatus, ['Cancelled', 'cancelled', 'Cancel'])) {
                                                    $displayStatus = 'Cancelled';
                                                    $statusTheme = 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/40';
                                                } else {
                                                    $displayStatus = 'Checked Out';
                                                    $statusTheme = 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/40';
                                                }

                                                $lastGuestCheckout = $reservation->reservationGuests->pluck('checked_out_at')->filter()->max();
                                                $displayCheckout = $reservation->check_out ?: $lastGuestCheckout;
                                                $effectiveDate = $displayCheckout ?: ($reservation->reservation_date ?: $reservation->created_at);
                                                $resDetail = $reservationData[$reservation->id] ?? null;
                                                $checkInStaff = $resDetail['checked_in_staff'] ?? '';
                                                $checkOutStaff = $resDetail['checked_out_staff'] ?? '';
                                                $guestInitials = collect(explode(' ', trim((string) ($reservation->booker_name ?? ''))))
                                                    ->filter()
                                                    ->take(2)
                                                    ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
                                                    ->implode('') ?: '?';
                                            @endphp
                                            <tr
                                                class="reservation-row group transition-colors hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer select-none"
                                                data-reservation-id="{{ $reservation->id }}"
                                                data-reservation-type="{{ $reservation->reservation_type === 'walk_in' ? 'walk_in' : 'online' }}"
                                                data-guest-count="{{ $reservation->number_of_guests ?? 1 }}"
                                                data-booker-name="{{ strtolower($reservation->booker_name ?? '') }}"
                                                data-email="{{ strtolower($reservation->email ?? '') }}"
                                                data-status="{{ strtolower($displayStatus) }}"
                                                data-checked-in-by="{{ strtolower($checkInStaff) }}"
                                                data-checked-out-by="{{ strtolower($checkOutStaff) }}"
                                                data-check-out="{{ $effectiveDate ?? '' }}"
                                                data-amount="{{ (float) ($reservation->amount_paid ?? 0) }}"
                                                data-search="{{ strtolower(trim(($reservation->booker_name ?? '') . ' ' . ($reservation->email ?? '') . ' ' . ($reservation->phone ?? '') . ' ' . $reservation->formatted_id . ' res #' . $reservation->formatted_id . ' ' . $reservation->id . ' res #' . $reservation->id . ' ' . $displayStatus)) }}"
                                                tabindex="0"
                                                role="button"
                                            >
                                                <td class="py-3 px-4 whitespace-nowrap border-b border-[var(--border)] align-middle">
                                                    <div class="flex items-center gap-2 min-w-0">
                                                        @if($reservation->reservationGuests->count() > 0)
                                                            <button type="button" class="btn-expand-row flex h-6 w-6 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-[var(--border)] bg-gray-50 dark:bg-neutral-800 text-[var(--ink-muted)] transition-all hover:bg-[#178a52] hover:text-white [&.expanded]:rotate-180 [&.expanded]:text-[#178a52]" data-expand-reservation="{{ $reservation->id }}" aria-label="Toggle Companions">
                                                                <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
                                                            </button>
                                                        @endif
                                                        <div class="min-w-0">
                                                            <span class="inline-flex items-center gap-0.5 rounded-lg bg-gray-100 dark:bg-neutral-800 px-2 py-0.5 text-xs font-bold text-[var(--ink)] font-mono">
                                                                <i class="bi bi-hash text-[10px] text-[var(--ink-muted)]"></i>{{ $reservation->formatted_id }}
                                                            </span>
                                                            <div class="mt-1 text-[11px] text-[var(--ink-muted)]">
                                                                {{ ($reservation->reservation_type ?? 'online') === 'walk_in' ? 'Walk-in' : 'Online' }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-3 px-4 border-b border-[var(--border)] align-middle">
                                                    <div class="flex items-center gap-2.5">
                                                        <div class="h-8 w-8 rounded-full bg-emerald-900 dark:bg-emerald-800 text-white text-[11px] font-bold flex items-center justify-center shrink-0">
                                                            {{ $guestInitials }}
                                                        </div>
                                                        <div class="min-w-0">
                                                            <div class="font-bold text-[var(--ink)] truncate max-w-[210px]">{{ $reservation->booker_name }}</div>
                                                            <div class="text-[11px] text-[var(--ink-muted)] truncate max-w-[210px]">{{ $reservation->email ?: 'No email' }} · {{ $reservation->phone ?: 'No phone' }}</div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="py-3 px-4 text-center whitespace-nowrap border-b border-[var(--border)] align-middle">
                                                    <div class="font-bold text-[var(--ink)]">{{ $reservation->number_of_guests }} Total</div>
                                                </td>
                                                <td class="py-3 px-4 text-center whitespace-nowrap border-b border-[var(--border)] align-middle">
                                                    <span class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $statusTheme }}">{{ $displayStatus }}</span>
                                                </td>
                                                <td class="py-3 px-4 whitespace-nowrap border-b border-[var(--border)] align-middle">
                                                    @if($reservation->check_in)
                                                        <div class="font-semibold text-[var(--ink)]">{{ \Carbon\Carbon::parse($reservation->check_in)->format('M d, Y') }}</div>
                                                        <div class="text-[11px] text-[var(--ink-muted)]">{{ \Carbon\Carbon::parse($reservation->check_in)->format('h:i A') }}</div>
                                                    @elseif($reservation->reservation_date)
                                                        <div class="font-semibold text-[var(--ink)]">{{ \Carbon\Carbon::parse($reservation->reservation_date)->format('M d, Y') }}</div>
                                                        <div class="text-[11px] text-[var(--ink-muted)]">{{ $reservation->start_slot ?? 'Daytime' }}</div>
                                                    @else
                                                        <span class="text-[var(--ink-muted)]">N/A</span>
                                                    @endif
                                                </td>
                                                <td class="py-3 px-4 whitespace-nowrap border-b border-[var(--border)] align-middle">
                                                    @if($displayCheckout)
                                                        <div class="font-semibold text-[var(--ink)]">{{ \Carbon\Carbon::parse($displayCheckout)->format('M d, Y') }}</div>
                                                        <div class="text-[11px] text-[var(--ink-muted)]">{{ \Carbon\Carbon::parse($displayCheckout)->format('h:i A') }}</div>
                                                    @elseif($reservation->end_date)
                                                        <div class="font-semibold text-[var(--ink)]">{{ \Carbon\Carbon::parse($reservation->end_date)->format('M d, Y') }}</div>
                                                        <div class="text-[11px] text-[var(--ink-muted)]">{{ $reservation->end_slot ?? 'Daytime' }}</div>
                                                    @else
                                                        <span class="text-[var(--ink-muted)]">N/A</span>
                                                    @endif
                                                </td>
                                                <td class="py-3 px-4 text-right whitespace-nowrap border-b border-[var(--border)] align-middle tabular-nums">
                                                    <div class="font-bold text-emerald-600 dark:text-emerald-400">₱{{ number_format($reservation->amount_paid, 2) }}</div>
                                                    <div class="text-[11px] text-[var(--ink-muted)]">of ₱{{ number_format($reservation->total_amount, 2) }}</div>
                                                    @if(in_array(strtolower((string)$reservation->status), ['cancelled', 'cancel']) && (float)($reservation->refunded_amount ?? 0) > 0)
                                                        <div class="text-[10px] text-rose-600 dark:text-rose-400 font-semibold mt-0.5">(₱{{ number_format($reservation->refunded_amount, 2) }} refunded)</div>
                                                    @endif
                                                </td>
                                                <td class="py-3 px-4 text-center whitespace-nowrap border-b border-[var(--border)] align-middle text-[var(--ink-muted)]">
                                                    <i class="bi bi-chevron-right text-xs"></i>
                                                </td>
                                            </tr>

                                            {{-- COMPANION ROWS --}}
                                            @php
                                                $isBulkCompanionName = function (?string $name): bool {
                                                    $name = strtolower(trim((string) $name));
                                                    return str_starts_with($name, 'bulk') || str_contains($name, 'companion');
                                                };

                                                $bulkAgeGroupLabel = function ($age): string {
                                                    if ($age === null || $age === '') return 'Unknown';
                                                    if (!is_numeric($age)) return (string) $age;
                                                    $age = (int) $age;
                                                    if ($age <= 12) return '0-12';
                                                    if ($age <= 17) return '13-17';
                                                    if ($age <= 59) return '18-59';
                                                    return '60+';
                                                };

                                                $companionGuests = $reservation->reservationGuests->filter(fn ($g) => ! $g->is_primary_guest && $g->customer);
                                                $groupedCompanionRows = [];
                                                $bulkGroupsForRes = [];

                                                foreach ($companionGuests as $guest) {
                                                    $customer = $guest->customer;
                                                    if ($isBulkCompanionName($customer->first_name)) {
                                                        $ageGroup = $bulkAgeGroupLabel($customer->age);
                                                        $gender = $customer->gender ?? 'N/A';
                                                        $genderLower = strtolower($gender);
                                                        $nationality = $customer->is_foreigner ? 'Foreigner' : 'Filipino';
                                                        $key = "{$reservation->id}|{$ageGroup}|{$genderLower}|{$nationality}";

                                                        if (! isset($bulkGroupsForRes[$key])) {
                                                            $bulkGroupsForRes[$key] = [
                                                                'type' => 'bulk',
                                                                'key' => $key,
                                                                'name' => 'Bulk Companions',
                                                                'age_group' => $ageGroup,
                                                                'gender' => $gender,
                                                                'nationality' => $nationality,
                                                                'is_foreigner' => (bool) $customer->is_foreigner,
                                                                'has_pool_access' => false,
                                                                'pool_access_count' => 0,
                                                                'count' => 0,
                                                                'members' => [],
                                                            ];
                                                        }
                                                        $bulkGroupsForRes[$key]['count']++;
                                                        if ($guest->has_pool_access) {
                                                            $bulkGroupsForRes[$key]['has_pool_access'] = true;
                                                            $bulkGroupsForRes[$key]['pool_access_count']++;
                                                        }
                                                        $bulkGroupsForRes[$key]['members'][] = [
                                                            'customer_id' => $customer->id,
                                                            'has_pool_access' => (bool) $guest->has_pool_access,
                                                            'check_in' => $guest->reservation?->check_in ? \Carbon\Carbon::parse($guest->reservation->check_in)->toDateTimeString() : null,
                                                            'checked_out_at' => $guest->checked_out_at ? \Carbon\Carbon::parse($guest->checked_out_at)->toDateTimeString() : null,
                                                        ];
                                                    } else {
                                                        $groupedCompanionRows[] = [
                                                            'type' => 'regular',
                                                            'guest' => $guest,
                                                        ];
                                                    }
                                                }

                                                foreach ($bulkGroupsForRes as $bg) {
                                                    $groupedCompanionRows[] = $bg;
                                                }
                                            @endphp

                                            @foreach ($groupedCompanionRows as $compRow)
                                                @if ($compRow['type'] === 'bulk')
                                                    <tr
                                                        class="companion-row companion-of-{{ $reservation->id }} group cursor-pointer select-none bg-[#f6faf7] dark:bg-[#111f16] hover:bg-[#ebf5ed] dark:hover:bg-[#162a1e] transition-colors border-l-4 border-l-emerald-600"
                                                        data-bulk-group="true"
                                                        data-bulk-key="{{ $compRow['key'] }}"
                                                        data-bulk-name="{{ $compRow['name'] }}"
                                                        data-bulk-count="{{ $compRow['count'] }}"
                                                        data-bulk-age="{{ $compRow['age_group'] }}"
                                                        data-bulk-gender="{{ $compRow['gender'] }}"
                                                        data-bulk-nationality="{{ $compRow['nationality'] }}"
                                                        data-has-pool="{{ ($compRow['has_pool_access'] ?? false) ? 'true' : 'false' }}"
                                                        data-reservation-id="{{ $reservation->id }}"
                                                        data-bulk-members='@json($compRow['members'])'
                                                        tabindex="0"
                                                        role="button"
                                                        aria-label="View {{ $compRow['name'] }} group details"
                                                        style="display: none;"
                                                    >
                                                        <td colspan="2" class="py-2.5 px-5 pl-12">
                                                            <div class="cell-person cell-person--companion flex items-center gap-3 min-w-0">
                                                                <span class="cell-person__avatar cell-person__avatar--bulk flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white shadow-2xs" title="Bulk Companion Group">
                                                                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M8.25 6.75a3.75 3.75 0 117.5 0 3.75 3.75 0 01-7.5 0zM15.75 9.75a3 3 0 116 0 3 3 0 01-6 0zM2.25 9.75a3 3 0 116 0 3 3 0 01-6 0zM6.31 15.117A6.745 6.745 0 0112 12a6.745 6.745 0 016.709 7.498.75.75 0 01-.372.568A12.696 12.696 0 0112 21.75c-2.305 0-4.47-.612-6.337-1.684a.75.75 0 01-.372-.568 6.787 6.787 0 011.019-4.38z" clip-rule="evenodd" /><path d="M5.082 14.254a8.287 8.287 0 00-1.308 5.135 9.687 9.687 0 01-1.764-.44l-.115-.04a.563.563 0 01-.373-.487l-.01-.121a3.75 3.75 0 016.576-3.036 7.525 7.525 0 00-3.006-1.011zM18.918 14.254a8.287 8.287 0 011.308 5.135 9.687 9.687 0 001.764-.44l.115-.04a.563.563 0 00.373-.487l.01-.121a3.75 3.75 0 00-6.576-3.036 7.525 7.525 0 013.006-1.011z" /></svg>
                                                                </span>
                                                                <div class="cell-person__body min-w-0">
                                                                    <div class="guest-name text-xs font-bold text-[#0d2c1d] dark:text-[#f5f5f0] flex items-center gap-1.5 flex-wrap">
                                                                        <span>{{ $compRow['name'] }}</span>
                                                                        <span class="px-2 py-0.5 text-[0.65rem] font-bold rounded-full bg-[#e0eae2] text-[#2c5f3e] dark:bg-[#1a3324] dark:text-[#8fd0ab]">{{ $compRow['count'] }}x</span>
                                                                        @if ($compRow['has_pool_access'] ?? false)
                                                                            <span class="inline-flex items-center gap-1 rounded-md bg-[#e0f2fe] dark:bg-[#082f49] px-1.5 py-0.5 text-[0.65rem] font-bold text-[#0284c7] dark:text-[#38bdf8] border border-[#bae6fd] dark:border-[#0369a1]/40 shadow-2xs" title="{{ $compRow['pool_access_count'] ?? $compRow['count'] }} with Pool">
                                                                                <svg class="h-2.5 w-2.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0 3-1 4.5 0M2.25 16.5c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0 3-1 4.5 0M2.25 20.25c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0 3-1 4.5 0" /></svg>
                                                                                Pool ({{ $compRow['pool_access_count'] ?? $compRow['count'] }})
                                                                            </span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="guest-meta text-[0.7rem] text-[#718774] dark:text-[#889b8a]">Bulk companion group</div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="py-2.5 px-4 text-xs font-medium text-[#0d2c1d] dark:text-[#f5f5f0]">{{ $compRow['age_group'] }}</td>
                                                        <td class="py-2.5 px-4"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $compRow['is_foreigner'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-[#e8eee9] text-[#2c5f3e] dark:bg-[#202722] dark:text-gray-300' }}">{{ $compRow['nationality'] }}</span></td>
                                                        <td class="py-2.5 px-4 text-xs text-[#5a6b5c] dark:text-[#a8b8a8]">
                                                            @php
                                                                $groupCheckIn = $compRow['members'][0]['check_in'] ?? ($reservation->check_in ? \Carbon\Carbon::parse($reservation->check_in)->toDateTimeString() : null);
                                                            @endphp
                                                            @if($groupCheckIn)
                                                                <div class="font-bold text-[#0d2c1d] dark:text-[#f5f5f0]">{{ \Carbon\Carbon::parse($groupCheckIn)->format('M d, Y') }}</div>
                                                                <div class="text-[0.7rem] text-[#718774] dark:text-[#889b8a]">{{ \Carbon\Carbon::parse($groupCheckIn)->format('h:i A') }}</div>
                                                            @else
                                                                <span class="text-[#889b8a]">N/A</span>
                                                            @endif
                                                        </td>
                                                        <td class="py-2.5 px-4 text-xs text-[#5a6b5c] dark:text-[#a8b8a8]">
                                                            @php
                                                                $groupCheckoutFormatted = $formatGroupCheckoutBlade($compRow['members'], $reservation->check_out);
                                                            @endphp
                                                            <div class="font-bold text-[#0d2c1d] dark:text-[#f5f5f0] leading-snug">{{ $groupCheckoutFormatted }}</div>
                                                        </td>
                                                        <td colspan="2"></td>
                                                    </tr>
                                                @else
                                                    @php
                                                        $guest = $compRow['guest'];
                                                        $compHasPool = (bool) ($guest->has_pool_access ?? false);
                                                    @endphp
                                                    <tr
                                                        class="companion-row companion-of-{{ $reservation->id }} group cursor-pointer select-none bg-[#f6faf7] dark:bg-[#111f16] hover:bg-[#ebf5ed] dark:hover:bg-[#162a1e] transition-colors border-l-4 border-l-emerald-600"
                                                        data-customer-id="{{ $guest->customer->id }}"
                                                        data-has-pool="{{ $compHasPool ? 'true' : 'false' }}"
                                                        tabindex="0"
                                                        role="button"
                                                        aria-label="View details for {{ collect([$guest->customer->first_name, $guest->customer->middle_name, $guest->customer->last_name])->filter()->join(' ') }}"
                                                        style="display: none;"
                                                    >
                                                        <td colspan="2" class="py-2.5 px-5 pl-12">
                                                            <div class="cell-person cell-person--companion flex items-center gap-3 min-w-0">
                                                                <span class="cell-person__avatar cell-person__avatar--companion flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-700 text-white shadow-2xs" title="Companion">
                                                                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path fill-rule="evenodd" d="M7.5 6a4.5 4.5 0 119 0 4.5 4.5 0 01-9 0zM3.751 20.105a8.25 8.25 0 0116.498 0 .75.75 0 01-.437.695A18.683 18.683 0 0112 22.5c-2.786 0-5.433-.608-7.812-1.7a.75.75 0 01-.437-.695z" clip-rule="evenodd" /></svg>
                                                                </span>
                                                                <div class="cell-person__body min-w-0">
                                                                    <div class="guest-name text-xs font-bold text-[#0d2c1d] dark:text-[#f5f5f0] flex items-center gap-1.5 flex-wrap">
                                                                        <span>{{ collect([$guest->customer->first_name, $guest->customer->middle_name, $guest->customer->last_name])->filter()->join(' ') }}</span>
                                                                        @if ($compHasPool)
                                                                            <span class="inline-flex items-center gap-1 rounded-md bg-[#e0f2fe] dark:bg-[#082f49] px-1.5 py-0.5 text-[0.65rem] font-bold text-[#0284c7] dark:text-[#38bdf8] border border-[#bae6fd] dark:border-[#0369a1]/40 shadow-2xs" title="Availing Pool Access">
                                                                                <svg class="h-2.5 w-2.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0 3-1 4.5 0M2.25 16.5c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0 3-1 4.5 0M2.25 20.25c1.5 1 3 1 4.5 0s3-1 4.5 0 3 1 4.5 0 3-1 4.5 0" /></svg>
                                                                                Pool Access
                                                                            </span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="guest-meta text-[0.7rem] text-[#718774] dark:text-[#889b8a] font-mono">ID: #{{ $guest->customer->id }} · Companion</div>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td class="py-2.5 px-4 text-xs font-medium text-[#0d2c1d] dark:text-[#f5f5f0]">{{ $guest->customer->age ?? 'N/A' }}</td>
                                                        <td class="py-2.5 px-4"><span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $guest->customer->is_foreigner ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-[#e8eee9] text-[#2c5f3e] dark:bg-[#202722] dark:text-gray-300' }}">{{ $guest->customer->is_foreigner ? 'Foreigner' : 'Filipino' }}</span></td>
                                                        <td class="py-2.5 px-4 text-xs text-[#5a6b5c] dark:text-[#a8b8a8]">
                                                            @php
                                                                $compCheckIn = $guest->reservation?->check_in ?? $reservation->check_in;
                                                            @endphp
                                                            @if($compCheckIn)
                                                                <div class="font-bold text-[#0d2c1d] dark:text-[#f5f5f0]">{{ \Carbon\Carbon::parse($compCheckIn)->format('M d, Y') }}</div>
                                                                <div class="text-[0.7rem] text-[#718774] dark:text-[#889b8a]">{{ \Carbon\Carbon::parse($compCheckIn)->format('h:i A') }}</div>
                                                            @else
                                                                <span class="text-[#889b8a]">N/A</span>
                                                            @endif
                                                        </td>
                                                        <td class="py-2.5 px-4 text-xs text-[#5a6b5c] dark:text-[#a8b8a8]">
                                                            @php
                                                                $compCheckOut = $guest->checked_out_at ?? $reservation->check_out;
                                                            @endphp
                                                            @if($compCheckOut)
                                                                <div class="font-bold text-[#0d2c1d] dark:text-[#f5f5f0]">{{ \Carbon\Carbon::parse($compCheckOut)->format('M d, Y') }}</div>
                                                                <div class="text-[0.7rem] text-[#718774] dark:text-[#889b8a]">{{ \Carbon\Carbon::parse($compCheckOut)->format('h:i A') }}</div>
                                                            @else
                                                                <span class="text-[#889b8a]">Completed at checkout</span>
                                                            @endif
                                                        </td>
                                                        <td colspan="2"></td>
                                                    </tr>
                                                @endif
                                            @endforeach
                                        @empty
                                            <tr class="walk-in-empty-placeholder empty-placeholder-row"><td colspan="8" class="px-5 py-8 text-center text-xs text-[#889b8a] italic">No walk-in reservation records.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            {{-- RESERVATION TABLE PAGINATION (Embedded in Card Footer) --}}
                            <div class="records-pagination mt-4 pt-3 border-t border-[var(--border)] flex flex-wrap items-center justify-between gap-x-5 gap-y-3 text-xs">
                                <div class="flex items-center gap-2 text-[var(--ink-muted)]">
                                    <span class="font-medium">Showing</span>
                                    <select id="reservationPerPage" class="cursor-pointer rounded-xl border border-[var(--border)] bg-gray-50 dark:bg-neutral-900/40 px-3 py-1.5 text-xs font-semibold text-[var(--ink)] focus:border-emerald-500 focus:outline-none shadow-2xs">
                                        <option value="10">10</option>
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                        <option value="100" selected>100</option>
                                    </select>
                                    <span class="font-medium">per page</span>
                                </div>
                                <span id="reservationResultsCount" class="font-bold text-[var(--ink)]">Showing 0 of 0 reservations</span>
                                <div class="flex items-center gap-2">
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" id="reservationPrevPage" class="cursor-pointer rounded-xl border border-[var(--border)] bg-gray-50 dark:bg-neutral-900/40 px-3.5 py-1.5 font-bold text-[var(--ink)] transition-all hover:border-emerald-500 disabled:cursor-not-allowed disabled:opacity-40 shadow-2xs">‹ Prev</button>
                                        <div id="reservationPageNumbers" class="flex items-center gap-1"></div>
                                        <button type="button" id="reservationNextPage" class="cursor-pointer rounded-xl border border-[var(--border)] bg-gray-50 dark:bg-neutral-900/40 px-3.5 py-1.5 font-bold text-[var(--ink)] transition-all hover:border-emerald-500 disabled:cursor-not-allowed disabled:opacity-40 shadow-2xs">Next ›</button>
                                    </div>
                                    <div class="hidden sm:flex items-center gap-1.5 pl-3 border-l border-[var(--border)] text-xs text-[var(--ink-muted)]">
                                        <span>Go to</span>
                                        <input type="number" id="reservationPageInput" min="1" value="1" class="w-14 rounded-xl border border-[var(--border)] bg-gray-50 dark:bg-neutral-900/40 px-2 py-1 text-center text-xs font-semibold text-[var(--ink)] focus:border-emerald-500 focus:outline-none shadow-2xs">
                                        <button type="button" id="reservationGoPage" class="cursor-pointer rounded-xl bg-[#178a52] px-3 py-1 font-bold text-white transition-colors hover:bg-[#126e41] border-0 shadow-2xs">Go</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </main>
        </div>
    </div>

    {{-- MODALS (Direct children of body) --}}
    <div class="guest-modal fixed inset-0 z-[1000] hidden items-center justify-center is-open:flex" id="guestModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/60 backdrop-blur-sm" data-close-modal="true"></div>
        <div class="guest-modal__content relative z-[1] w-full max-w-[720px] max-h-[min(84vh,760px)] overflow-y-auto rounded-2xl bg-white dark:bg-[#181b19] border border-[#dbe3de] dark:border-[#282c29] p-6 shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="guestModalTitle">
            <button type="button" class="guest-modal__close absolute right-4 top-4 cursor-pointer border-0 bg-transparent text-2xl text-[#5a6b5c] hover:text-[#0d2c1d] dark:text-[#a8b8a8] dark:hover:text-white" data-close-modal="true" aria-label="Close details">&times;</button>
            <div class="guest-modal__header mb-4 flex items-center gap-3">
                <h3 id="guestModalTitle" class="guest-modal__title m-0 text-lg font-bold text-[#0d2c1d] dark:text-[#f5f5f0]">Guest Details</h3>
            </div>
            <div id="guestModalBody" class="guest-modal__body grid gap-4 text-xs"></div>
        </div>
    </div>

    <div class="guest-modal fixed inset-0 z-[1000] hidden items-center justify-center is-open:flex" id="reservationModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/60 backdrop-blur-xs" data-close-reservation-modal="true"></div>
        <div class="guest-modal__content relative z-[1] w-full max-w-2xl max-h-[min(90vh,820px)] flex flex-col overflow-hidden rounded-2xl bg-white dark:bg-[#181b19] border border-[#dbe3de] dark:border-[#282c29] p-0 shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="reservationModalTitle">
            <div class="px-5 py-4 border-b border-[#e8eee9] dark:border-[#282c29] bg-white dark:bg-[#181b19] flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span id="reservationModalIdBadge" class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-bold tracking-wide bg-[#f0f4f1] text-[#2c5f3e] dark:bg-[#202722] dark:text-[#8fd0ab] border border-[#dbe3de] dark:border-[#282c29] font-mono">#0</span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h3 id="reservationModalTitle" class="guest-modal__title m-0 text-base font-bold text-[#0d2c1d] dark:text-[#f5f5f0] truncate">Reservation Record</h3>
                            <span id="reservationModalStatusBadge" class="inline-flex items-center px-2 py-0.5 rounded-full text-[0.68rem] font-bold border"></span>
                        </div>
                        <p id="reservationModalSubtitle" class="m-0 text-[0.72rem] text-[#5a6b5c] dark:text-[#a8b8a8]">Archive Details & Activity Summary</p>
                    </div>
                </div>
                <button type="button" class="guest-modal__close flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#5a6b5c] hover:bg-[#f4f7f5] hover:text-[#0d2c1d] dark:text-[#a8b8a8] dark:hover:bg-[#202722] dark:hover:text-white transition-colors cursor-pointer border-0 bg-transparent text-xl leading-none" data-close-reservation-modal="true" aria-label="Close details">&times;</button>
            </div>
            <div id="reservationModalBody" class="guest-modal__body p-5 overflow-y-auto flex-1 min-h-0 space-y-4 text-xs"></div>
            <div id="reservationModalFooter" class="px-5 py-3 border-t border-[#e8eee9] dark:border-[#282c29] bg-[#f8faf9] dark:bg-[#141715] flex items-center justify-between gap-3 shrink-0">
                <span class="text-[0.72rem] text-[#5a6b5c] dark:text-[#a8b8a8]" id="reservationModalFooterInfo"></span>
                <div class="flex items-center gap-2">
                    <button type="button" id="modalDownloadReceiptBtn" style="display: none;" class="hidden inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs cursor-pointer active:scale-95 transition-all">
                        <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <span>Official Receipt</span>
                    </button>
                    <button type="button" id="modalReopenBtn" style="display: none;" class="hidden inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-xs cursor-pointer active:scale-95 transition-all">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
                        <span>Reopen Reservation</span>
                    </button>
                    <button type="button" class="cursor-pointer rounded-xl border border-[#dbe3de] dark:border-[#282c29] bg-white dark:bg-[#181b19] px-4 py-1.5 text-xs font-semibold text-[#0d2c1d] dark:text-[#f5f5f0] hover:bg-[#f4f7f5] dark:hover:bg-[#141715]" data-close-reservation-modal="true">Close</button>
                </div>
            </div>
        </div>
    </div>

    {{-- REOPEN CONFIRMATION MODAL --}}
    <div class="guest-modal guest-modal--confirm fixed inset-0 z-[1400] hidden items-center justify-center is-open:flex" style="z-index: 1400 !important;" id="reopenConfirmModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/80 backdrop-blur-xs" data-close-reopen-confirm="true"></div>
        <div class="guest-modal__content relative z-[1] w-full max-w-[480px] flex flex-col overflow-hidden rounded-2xl bg-white dark:bg-[#181b19] border border-[#dbe3de] dark:border-[#282c29] p-6 shadow-2xl animate-fade-in" role="dialog" aria-modal="true" aria-labelledby="reopenConfirmTitle">
            <button type="button" class="guest-modal__close absolute right-4 top-4 flex h-8 w-8 items-center justify-center rounded-lg text-[#5a6b5c] hover:bg-[#e8eee9] hover:text-[#0d2c1d] dark:text-[#a8b8a8] dark:hover:bg-[#202722] dark:hover:text-white transition-colors cursor-pointer border-0 bg-transparent text-xl leading-none" data-close-reopen-confirm="true" aria-label="Close modal">&times;</button>
            <div class="mx-auto mb-3.5 flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/25 shadow-xs">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
            </div>
            <div class="text-center space-y-1">
                <h3 id="reopenConfirmTitle" class="m-0 text-lg font-bold text-[#0d2c1d] dark:text-[#f5f5f0]">Reopen Reservation</h3>
                <p class="text-xs text-[#5a6b5c] dark:text-[#a8b8a8]" id="reopenConfirmSubtitle">Change booking status back to Pending</p>
            </div>

            <div class="my-4 p-3.5 rounded-xl bg-[#f8faf9] dark:bg-[#141715] border border-[#dbe3de] dark:border-[#282c29] space-y-3 text-xs">
                <div class="flex items-center justify-between">
                    <span class="text-[#718774] dark:text-[#889b8a]">Reservation ID:</span>
                    <span class="font-bold font-mono text-[#0d2c1d] dark:text-[#f5f5f0]" id="reopenConfirmResId">#0</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-[#718774] dark:text-[#889b8a]">Main Guest:</span>
                    <span class="font-bold text-[#0d2c1d] dark:text-[#f5f5f0]" id="reopenConfirmBookerName">—</span>
                </div>

                {{-- Stay Schedule (Check-in to Check-out) --}}
                <div class="p-3 rounded-xl bg-white dark:bg-[#181b19] border border-[#e5e9e6] dark:border-[#282c29] space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[0.68rem] font-bold uppercase tracking-wider text-[#718774] dark:text-[#889b8a]">Reserved Stay Schedule</span>
                        <span class="text-[0.68rem] text-[#178a52] dark:text-[#8fd0ab] font-bold" id="reopenConfirmStayDays">1 Day Stay</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="p-2.5 rounded-lg bg-[#f4f7f5] dark:bg-[#141715] border border-[#dbe3de] dark:border-[#282c29]">
                            <div class="flex items-center gap-1.5 text-emerald-700 dark:text-emerald-400 font-semibold text-[0.7rem] mb-1">
                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75"/></svg>
                                <span>Check-In</span>
                            </div>
                            <div class="font-bold text-[#0d2c1d] dark:text-[#f5f5f0]" id="reopenConfirmCheckIn">—</div>
                            <div class="text-[0.68rem] text-[#718774] dark:text-[#889b8a]" id="reopenConfirmCheckInSlot">Daytime</div>
                        </div>
                        <div class="p-2.5 rounded-lg bg-[#f4f7f5] dark:bg-[#141715] border border-[#dbe3de] dark:border-[#282c29]">
                            <div class="flex items-center gap-1.5 text-rose-700 dark:text-rose-400 font-semibold text-[0.7rem] mb-1">
                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
                                <span>Check-Out</span>
                            </div>
                            <div class="font-bold text-[#0d2c1d] dark:text-[#f5f5f0]" id="reopenConfirmCheckOut">—</div>
                            <div class="text-[0.68rem] text-[#718774] dark:text-[#889b8a]" id="reopenConfirmCheckOutSlot">Daytime</div>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1.5 border-t border-[#e8eee9] dark:border-[#282c29]">
                    <span class="text-[#718774] dark:text-[#889b8a]">New Status:</span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30">Pending</span>
                </div>
            </div>

            <p class="text-xs text-center text-[#5a6b5c] dark:text-[#a8b8a8] leading-relaxed mb-4">
                Original dates, reserved amenities, guests, and payment records will be preserved and listed on the active Staff Reservations page.
            </p>

            <div id="reopenConfirmError" class="hidden mb-4 p-3 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/40 text-xs text-rose-700 dark:text-rose-300 text-center"></div>

            <div class="flex items-center justify-center gap-2.5">
                <button type="button" class="cursor-pointer rounded-xl border border-[#dbe3de] dark:border-[#282c29] bg-white dark:bg-[#181b19] px-4 py-2 text-xs font-semibold text-[#0d2c1d] dark:text-[#f5f5f0] hover:bg-[#f4f7f5] dark:hover:bg-[#141715] transition-all" data-close-reopen-confirm="true">Cancel</button>
                <button type="button" id="confirmReopenActionBtn" class="inline-flex items-center gap-1.5 cursor-pointer rounded-xl border-0 bg-amber-600 px-5 py-2 text-xs font-bold text-white shadow-md hover:bg-amber-700 active:scale-[0.98] transition-all">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
                    <span>Yes, Reopen</span>
                </button>
            </div>
        </div>
    </div>

    {{-- REOPEN SUCCESS MODAL --}}
    <div class="guest-modal guest-modal--success fixed inset-0 z-[1500] hidden items-center justify-center is-open:flex" style="z-index: 1500 !important;" id="reopenSuccessModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/80 backdrop-blur-xs" data-close-reopen-success="true"></div>
        <div class="guest-modal__content relative z-[1] w-full max-w-[440px] flex flex-col overflow-hidden rounded-2xl bg-white dark:bg-[#181b19] border border-[#dbe3de] dark:border-[#282c29] p-6 shadow-2xl animate-fade-in text-center" role="dialog" aria-modal="true" aria-labelledby="reopenSuccessTitle">
            <button type="button" class="guest-modal__close absolute right-4 top-4 flex h-8 w-8 items-center justify-center rounded-lg text-[#5a6b5c] hover:bg-[#e8eee9] hover:text-[#0d2c1d] dark:text-[#a8b8a8] dark:hover:bg-[#202722] dark:hover:text-white transition-colors cursor-pointer border-0 bg-transparent text-xl leading-none" data-close-reopen-success="true" aria-label="Close modal">&times;</button>
            <div class="mx-auto mb-3.5 flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/25 shadow-xs">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
            </div>
            <h3 id="reopenSuccessTitle" class="m-0 text-lg font-bold text-[#0d2c1d] dark:text-[#f5f5f0]">Reservation Reopened!</h3>
            <p id="reopenSuccessMessage" class="mt-2 mb-5 text-xs text-[#5a6b5c] dark:text-[#a8b8a8] leading-relaxed">
                The reservation has been returned to Pending status and is now listed on the active Staff Reservations page.
            </p>
            <div class="flex items-center justify-center gap-2.5">
                <button type="button" class="cursor-pointer rounded-xl border border-[#dbe3de] dark:border-[#282c29] bg-white dark:bg-[#181b19] px-4 py-2 text-xs font-semibold text-[#0d2c1d] dark:text-[#f5f5f0] hover:bg-[#f4f7f5] dark:hover:bg-[#141715] transition-all" data-close-reopen-success="true">Stay on Records</button>
                <a href="{{ route('staff.reservations') }}" class="inline-flex items-center gap-1.5 cursor-pointer rounded-xl border-0 bg-[#178a52] px-5 py-2 text-xs font-bold text-white shadow-md hover:bg-[#126e41] active:scale-[0.98] transition-all no-underline">
                    <span>Go to Reservations</span>
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" /></svg>
                </a>
            </div>
        </div>
    </div>

    {{-- NO RECORDS TO PRINT MODAL MESSAGE (1.5s fade in and fade out animation, no buttons) --}}
    <style>
        @keyframes recordModalFadeInOut {
            0% {
                opacity: 0;
                transform: scale(0.9);
            }
            18% {
                opacity: 1;
                transform: scale(1);
            }
            78% {
                opacity: 1;
                transform: scale(1);
            }
            100% {
                opacity: 0;
                transform: scale(0.9);
            }
        }
        @keyframes recordBackdropFadeInOut {
            0% { opacity: 0; }
            18% { opacity: 1; }
            78% { opacity: 1; }
            100% { opacity: 0; }
        }
        .animate-modal-fade-15 {
            animation: recordModalFadeInOut 1.5s cubic-bezier(0.16, 1, 0.3, 1) forwards !important;
        }
        .animate-backdrop-fade-15 {
            animation: recordBackdropFadeInOut 1.5s ease forwards !important;
        }
    </style>
    <div class="fixed inset-0 pointer-events-none"
         style="display: none; align-items: center; justify-content: center; z-index: 9999 !important;"
         id="noRecordsModal"
         role="status"
         aria-live="polite">
        <div class="absolute inset-0 bg-black/40 dark:bg-black/60 backdrop-blur-xs pointer-events-none"
             id="noRecordsModalBackdrop"></div>
        <div class="relative z-[1] w-full max-w-[360px] mx-4 flex flex-col items-center overflow-hidden rounded-2xl bg-white dark:bg-[#181b19] border border-[#dbe3de] dark:border-[#282c29] p-6 shadow-2xl text-center pointer-events-auto"
             id="noRecordsModalCard">
            <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/25 shadow-xs">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </div>
            <h3 id="noRecordsModalTitle" class="m-0 text-base font-bold text-[#0d2c1d] dark:text-[#f5f5f0]">
                No Records to Print
            </h3>
            <p id="noRecordsModalMsg" class="mt-1.5 text-xs text-[#5a6b5c] dark:text-[#a8b8a8] leading-relaxed">
                There are currently no records available in the table.
            </p>
        </div>
    </div>

    {{-- OFFICIAL RECEIPT PREVIEW MODAL --}}
    <div class="guest-modal fixed inset-0 z-[1350] hidden items-center justify-center p-4 is-open:flex" style="z-index: 1350 !important;" id="receiptPreviewModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/65 backdrop-blur-xs" data-close-receipt-preview="true"></div>
        <div class="relative z-[1] w-full max-w-2xl flex flex-col overflow-hidden rounded-2xl bg-white dark:bg-[#181b19] border border-[#dbe3de] dark:border-[#282c29] p-0 shadow-2xl" style="height: min(88vh, 760px); max-height: 92vh;" role="dialog" aria-modal="true" aria-labelledby="receiptPreviewTitle">
            <div class="px-5 py-3.5 border-b border-[#e8eee9] dark:border-[#282c29] bg-white dark:bg-[#181b19] flex items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h3 id="receiptPreviewTitle" class="m-0 text-sm font-bold text-[#0d2c1d] dark:text-[#f5f5f0] truncate">Official Receipt Preview</h3>
                            <span id="receiptPreviewResBadge" class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-[#f0f4f1] text-[#2c5f3e] dark:bg-[#202722] dark:text-[#8fd0ab] border border-[#dbe3de] dark:border-[#282c29] font-mono">#0</span>
                        </div>
                        <p id="receiptPreviewSubtitle" class="m-0 text-[11px] text-[#5a6b5c] dark:text-[#a8b8a8] truncate">Hinaguan Nature Park</p>
                    </div>
                </div>
                <button type="button" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[#5a6b5c] hover:bg-[#f4f7f5] hover:text-[#0d2c1d] dark:text-[#a8b8a8] dark:hover:bg-[#202722] dark:hover:text-white transition-colors cursor-pointer border-0 bg-transparent text-xl leading-none" data-close-receipt-preview="true" aria-label="Close receipt preview">&times;</button>
            </div>
            <div class="relative flex-1 min-h-0 flex flex-col p-3 sm:p-4 bg-[#f4f7f5] dark:bg-[#121513]">
                <div id="receiptPreviewLoading" class="absolute inset-4 flex flex-col items-center justify-center gap-2 rounded-xl bg-white/90 dark:bg-[#181b19]/90 text-xs font-semibold text-[#5a6b5c] dark:text-[#a8b8a8] z-10">
                    <span class="h-6 w-6 animate-spin rounded-full border-2 border-emerald-600 border-t-transparent"></span>
                    <span>Loading official receipt...</span>
                </div>
                <iframe id="receiptPreviewIframe" title="Official Receipt Preview" class="w-full flex-1 min-h-0 rounded-xl border border-[#dbe3de] dark:border-[#282c29] bg-white"></iframe>
            </div>
            <div class="px-5 py-3 border-t border-[#e8eee9] dark:border-[#282c29] bg-[#f8faf9] dark:bg-[#141715] flex flex-wrap items-center justify-between gap-2 shrink-0">
                <span class="text-[11px] text-[#5a6b5c] dark:text-[#a8b8a8]">Same official format sent to guest email</span>
                <div class="flex items-center gap-2">
                    <button type="button" class="cursor-pointer rounded-xl border border-[#dbe3de] dark:border-[#282c29] bg-white dark:bg-[#181b19] px-3.5 py-1.5 text-xs font-semibold text-[#0d2c1d] dark:text-[#f5f5f0] hover:bg-[#f4f7f5] dark:hover:bg-[#141715]" data-close-receipt-preview="true">Close</button>
                    <button type="button" id="receiptPreviewPrintBtn" class="inline-flex items-center gap-1.5 cursor-pointer rounded-xl border border-[#dbe3de] dark:border-[#282c29] bg-white dark:bg-[#181b19] px-3.5 py-1.5 text-xs font-semibold text-[#0d2c1d] dark:text-[#f5f5f0] hover:border-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-300 transition-colors">
                        <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
                        </svg>
                        <span>Print</span>
                    </button>
                    <a id="receiptPreviewDownloadBtn" href="#" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-1.5 text-xs font-semibold shadow-xs transition-all no-underline">
                        <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>Download PDF</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <x-staff_chatbot />

    <script>
        window.staffGuestData = @json($guestData ?? []);
        window.staffBulkGroupData = @json($bulkGroupData ?? []);
        window.staffReservationData = @json($reservationData ?? []);
        window.staffReservationAmounts = @json($reservationAmounts ?? []);
    </script>
</body>
</html>
