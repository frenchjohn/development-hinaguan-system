<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reservations — Hinaguan Nature Park</title>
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
        'resources/css/homepage.css',
        'resources/components/css_js/header.css',
        'resources/components/css_js/staff_sidemenu.css',
        'resources/css/chatbot.css',
        'resources/css/staff_css/staff_shared.css',
        'resources/components/css_js/header.js',
        'resources/components/css_js/sidemenu.js',
        'resources/js/staff_js/staff_reservations.js',
        'resources/js/staff_chatbot.js',
    ])
    <script>
        window.staffAmenitiesData = @json($allAmenities ?? []);
        window.ACTIVE_OCCUPIED_AMENITY_IDS = @json($activeOccupiedAmenityIds ?? []);
    </script>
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
        @keyframes input-error-shake {
            0%, 100% { transform: translateX(0); }
            20%, 60% { transform: translateX(-3px); }
            40%, 80% { transform: translateX(3px); }
        }
        .input-error-highlight {
            border-color: #ef4444 !important;
            box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.25) !important;
            outline: 2px solid #ef4444 !important;
            outline-offset: 1px !important;
            background-color: rgba(254, 242, 242, 0.65) !important;
            animation: input-error-shake 0.3s ease-in-out;
        }
        [data-theme="dark"] .input-error-highlight {
            border-color: #f87171 !important;
            box-shadow: 0 0 0 2px rgba(248, 113, 113, 0.3) !important;
            outline: 2px solid #f87171 !important;
            outline-offset: 1px !important;
            background-color: rgba(239, 68, 68, 0.15) !important;
        }
    </style>
</head>
<body class="antialiased staff-portal">
    <div class="dash-layout">
        <x-staff_sidemenu active="reservations" userName="{{ session('auth_user.name') ?? 'Staff User' }}" userRole="Staff" />

        <div class="dash-main">
            <x-header
                title="Reservations"
                subtitle="Manage online reservations and walk-in check-ins"
            />

            <main class="dash-content p-6">
                @php
                    $parkSettings = \App\Models\ParkSetting::first();
                    $currentHour = now()->format('H:i');
                    $daytimeStart = $parkSettings?->daytime_start ?? '06:00';
                    $daytimeEnd = $parkSettings?->daytime_end ?? '17:00';
                    $nighttimeStart = $parkSettings?->nighttime_start ?? '17:00';
                    $nighttimeEnd = $parkSettings?->nighttime_end ?? '06:00';
                    $timePeriod = 'Daytime';
                    if ($nighttimeStart && $nighttimeEnd) {
                        if ($nighttimeStart <= $nighttimeEnd) {
                            if ($currentHour >= $nighttimeStart && $currentHour <= $nighttimeEnd) $timePeriod = 'Nighttime';
                        } else {
                            if ($currentHour >= $nighttimeStart || $currentHour <= $nighttimeEnd) $timePeriod = 'Nighttime';
                        }
                    }
                @endphp

                <script data-spa-data="">
                    window.staffAmenitiesData = @json($allAmenities ?? []);
                    window.staffReservationData = @json($reservationData ?? []);
                </script>
                <div class="resv-metrics mb-5 grid grid-cols-4 gap-3" style="display: grid !important; grid-template-columns: repeat(4, minmax(0, 1fr)) !important;" data-park-settings="{{ json_encode([
                    'daytime_start' => $daytimeStart,
                    'daytime_end' => $daytimeEnd,
                    'nighttime_start' => $nighttimeStart,
                    'nighttime_end' => $nighttimeEnd,
                    'daytime_adult_entrance_fee' => $parkSettings->daytime_adult_entrance_fee ?? 0,
                    'daytime_child_entrance_fee' => $parkSettings->daytime_child_entrance_fee ?? 0,
                    'nighttime_adult_entrance_fee' => $parkSettings->nighttime_adult_entrance_fee ?? 0,
                    'nighttime_child_entrance_fee' => $parkSettings->nighttime_child_entrance_fee ?? 0,
                    'day_pool_fee' => $parkSettings->day_pool_fee ?? 0,
                    'night_pool_fee' => $parkSettings->night_pool_fee ?? 0,
                ]) }}">
                    <!-- 1. DATE & TIME -->
                    <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-[#181b19] min-w-0">
                        <p class="m-0 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 truncate">Date &amp; Time</p>
                        <p class="m-0 mt-2 text-lg font-bold leading-tight text-slate-900 dark:text-white truncate" id="resvDate">{{ now()->format('F j, Y') }}</p>
                        <p class="m-0 mt-1.5 text-xs font-medium tabular-nums text-slate-500 dark:text-slate-400 truncate" id="resvTime">{{ now()->format('g:i A') }}</p>
                    </article>

                    <!-- 2. SESSION -->
                    <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-[#181b19] min-w-0">
                        <p class="m-0 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 truncate">Current Session</p>
                        <p class="m-0 mt-2 text-lg font-bold leading-tight text-slate-900 dark:text-white truncate" id="resvSession">{{ $timePeriod === 'Nighttime' ? 'Overnight' : $timePeriod }}</p>
                        <p class="m-0 mt-1.5 text-xs text-slate-500 dark:text-slate-400 truncate">
                            {{ $timePeriod === 'Daytime' ? ($daytimeStart ? \Carbon\Carbon::parse($daytimeStart)->format('g:i A') : '6:00 AM') . ' – ' . ($daytimeEnd ? \Carbon\Carbon::parse($daytimeEnd)->format('g:i A') : '5:00 PM') : ($nighttimeStart ? \Carbon\Carbon::parse($nighttimeStart)->format('g:i A') : '5:00 PM') . ' – ' . ($nighttimeEnd ? \Carbon\Carbon::parse($nighttimeEnd)->format('g:i A') : '6:00 AM') }}
                        </p>
                    </article>

                    <!-- 3. PENDING RESERVATIONS -->
                    <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-[#181b19] min-w-0">
                        <p class="m-0 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 truncate">Pending Reservations</p>
                        <p class="m-0 mt-2 text-2xl font-bold tabular-nums leading-tight text-slate-900 dark:text-white">{{ $pendingCount }}</p>
                        <p class="m-0 mt-1.5 text-xs text-slate-500 dark:text-slate-400 truncate">Awaiting confirmation</p>
                    </article>

                    <!-- 4. TODAY & PAST RESERVATIONS -->
                    <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-[#181b19] min-w-0">
                        <p class="m-0 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 truncate">Today &amp; Past</p>
                        <p class="m-0 mt-2 text-2xl font-bold tabular-nums leading-tight text-slate-900 dark:text-white">{{ $scheduledOrPastCount ?? 0 }}</p>
                        <p class="m-0 mt-1.5 text-xs text-slate-500 dark:text-slate-400 truncate">
                            <span>{{ $todayScheduledCount ?? 0 }} today</span>
                            @if(($pastScheduleCount ?? 0) > 0)
                                &middot; <span class="font-semibold text-red-600 dark:text-red-400">{{ $pastScheduleCount }} past schedule</span>
                            @endif
                        </p>
                    </article>
                </div>

                @if (!empty($weatherAlerts) && count($weatherAlerts) > 0)
                @php
                    // Compute summary numbers for the compact strip
                    $severeAlerts  = array_filter($weatherAlerts, fn($a) => $a['rain_chance'] >= 80 || preg_match('/typhoon|storm|hurricane/i', $a['condition']));
                    $severeCount   = count($severeAlerts);
                    $totalCount    = count($weatherAlerts);
                    // Strip label
                    if ($severeCount > 0) {
                        $stripLabel = $severeCount . ' reservation' . ($severeCount > 1 ? 's' : '') . ' may not get across — severe weather';
                        $stripClass = 'border-red-300/70 bg-gradient-to-r from-red-50 to-rose-50 dark:border-red-500/25 dark:from-red-950/30 dark:to-rose-950/20';
                        $stripIconClass = 'text-red-600 dark:text-red-400 bg-red-100 dark:bg-red-500/20';
                        $stripIcon = 'bi-hurricane';
                        $pillClass = 'bg-red-100 text-red-700 dark:bg-red-950/40 dark:text-red-400';
                    } else {
                        $stripLabel = $totalCount . ' reservation' . ($totalCount > 1 ? 's' : '') . ' ' . ($totalCount > 1 ? 'face' : 'faces') . ' rainy weather';
                        $stripClass = 'border-amber-300/60 bg-gradient-to-r from-amber-50 to-orange-50 dark:border-amber-500/20 dark:from-amber-950/30 dark:to-orange-950/20';
                        $stripIconClass = 'text-amber-600 dark:text-amber-400 bg-amber-100 dark:bg-amber-500/20';
                        $stripIcon = 'bi-cloud-rain-fill';
                        $pillClass = 'bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400';
                    }
                @endphp
                {{-- ░░ COMPACT WEATHER STRIP ░░ --}}
                <button type="button" id="weatherAlertStripBtn"
                    class="w-full mb-4 flex items-center gap-3 rounded-2xl border {{ $stripClass }} px-4 py-3 text-left shadow-sm transition-all duration-200 hover:shadow-md hover:scale-[1.005] active:scale-[0.998] cursor-pointer"
                    aria-haspopup="dialog" aria-controls="weatherAlertModal" data-open-weather-modal="true"
                    onclick="if (typeof window.openWeatherAlertModal === 'function') { window.openWeatherAlertModal(); }">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl text-sm {{ $stripIconClass }} pointer-events-none">
                        <i class="bi {{ $stripIcon }}"></i>
                    </span>
                    <div class="flex-1 min-w-0 text-left pointer-events-none">
                        <p class="m-0 text-sm font-bold text-[#183d28] dark:text-[#e8f5e9] truncate">⚠️ {{ $stripLabel }}</p>
                        <p class="m-0 text-xs text-[#718076] dark:text-[#9baaa1]">Based on 3-day forecast · Tap to review and notify guests</p>
                    </div>
                    <span class="shrink-0 inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $pillClass }} pointer-events-none">
                        View details <i class="bi bi-chevron-right text-[9px]"></i>
                    </span>
                </button>

                {{-- ░░ WEATHER ALERT MODAL ░░ --}}
                <script>
                    window.weatherAlertsData = @json($weatherAlerts);
                </script>
                @endif

                @if (session('success'))
                    <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-300 font-medium" id="pageFlashSuccess" data-page-flash="success">{{ session('success') }}</div>
                @endif


                <section class="rounded-[var(--radius-lg)] border border-[var(--border)] bg-[var(--surface)] p-5 shadow-[var(--shadow-sm)]">

                    {{-- Section header --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[var(--border)] pb-4 mb-4">
                        <div>
                            <h3 class="m-0 text-sm font-bold text-[var(--ink)]">Reservation Management Log</h3>
                            <p class="m-0 mt-0.5 text-[11px] text-[var(--ink-muted)]">
                                <span id="reservationResultsCount">Showing {{ $reservations->count() }} of {{ $reservations->count() }} reservation{{ $reservations->count() === 1 ? '' : 's' }}</span>
                            </p>
                        </div>
                    </div>

                    {{-- ============================================================ --}}
                    {{-- FILTER BAR                                                    --}}
                    {{-- ============================================================ --}}
                    <div class="resv-toolbar mb-4 flex flex-wrap items-center justify-between gap-2.5">
                        <div class="resv-toolbar__left flex flex-wrap items-center gap-2.5 flex-1 min-w-0">

                            {{-- Search --}}
                            <div class="relative flex-1 min-w-[200px] max-w-xs">
                                <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-xs text-[var(--ink-muted)] pointer-events-none"></i>
                                <input 
                                    type="search" 
                                    id="reservationSearchInput" 
                                    placeholder="Search main guest, ID, phone..." 
                                    autocomplete="off"
                                    spellcheck="false"
                                    class="h-9 w-full rounded-xl border border-[var(--border)] bg-gray-50 dark:bg-neutral-900/40 pl-8 pr-8 text-xs text-[var(--ink)] placeholder-[var(--ink-muted)] outline-none focus:border-emerald-500 transition-colors [&::-webkit-search-cancel-button]:hidden [&::-webkit-search-decoration]:hidden"
                                >
                                <button 
                                    type="button" 
                                    id="reservationSearchClearBtn" 
                                    class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 flex h-4 w-4 items-center justify-center rounded-full text-[var(--ink-muted)] hover:text-[var(--ink)] cursor-pointer transition-colors" 
                                    aria-label="Clear search"
                                    title="Clear"
                                >
                                    <i class="bi bi-x text-sm leading-none"></i>
                                </button>
                            </div>

                            {{-- Hidden Filter Toggle hook for JS backwards compatibility --}}
                            <button type="button" id="reservationFilterToggle" class="hidden" aria-hidden="true" tabindex="-1"></button>

                            {{-- Reschedule Requests --}}
                            <button 
                                type="button" 
                                class="h-9 flex items-center gap-2 px-3.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-white/5 dark:text-slate-200 transition-colors cursor-pointer" 
                                id="reschedRequestsBtn" 
                                title="View Reschedule Requests"
                            >
                                <span>Resched Requests</span>
                                <span id="reschedRequestsBadge" class="hidden inline-flex items-center justify-center px-1.5 py-0.5 text-[10px] font-bold leading-none text-white bg-amber-600 rounded">0</span>
                            </button>
                        </div>

                        {{-- Right actions --}}
                        <div class="resv-toolbar__right flex flex-wrap items-center gap-2">
                            <button 
                                type="button" 
                                id="scanQrBtn" 
                                class="h-9 px-3.5 inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-[var(--border)] bg-gray-50 dark:bg-neutral-900/40 text-xs font-semibold text-[var(--ink)] hover:border-emerald-500 hover:text-emerald-600 dark:hover:text-emerald-400 active:scale-95 transition-all shadow-2xs" 
                                title="Scan reservation QR Code" 
                                aria-label="QR Code"
                            >
                                <i class="bi bi-qr-code-scan text-xs"></i>
                                <span>QR Code</span>
                            </button>

                            <button 
                                type="button" 
                                class="resv-tool-btn h-9 flex items-center gap-1.5 px-3.5 rounded-xl border border-[var(--border)] bg-gray-50 dark:bg-neutral-900/40 text-xs font-semibold text-[var(--ink-muted)] hover:border-emerald-500 hover:text-emerald-600 dark:hover:text-emerald-400 active:scale-95 transition-all cursor-pointer shadow-2xs" 
                                id="refreshTableBtn"
                                title="Refresh reservations"
                            >
                                <i class="bi bi-arrow-clockwise text-xs"></i>
                                <span>Refresh</span>
                            </button>
                        </div>
                    </div>

                    {{-- Filter Panel (Permanently Open) --}}
                    <div class="guest-toolbar resv-filter-panel mb-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 items-end gap-3 rounded-xl border border-[var(--border)] bg-gray-50/70 dark:bg-neutral-900/40 p-4 shadow-2xs" id="reservationFilterPanel">
                        <label class="grid gap-1.5 text-xs font-semibold text-[var(--ink)]">
                            <span>Sort by</span>
                            <select id="reservationSortSelect" class="h-9 w-full appearance-none rounded-xl border border-[var(--border)] bg-white dark:bg-neutral-900 px-3 text-xs text-[var(--ink)] outline-none focus:border-emerald-500 cursor-pointer transition-colors">
                                <option value="date-asc">Reservation date (soonest)</option>
                                <option value="date-desc">Reservation date (latest)</option>
                                <option value="name-asc">Main Guest (A-Z)</option>
                                <option value="name-desc">Main Guest (Z-A)</option>
                                <option value="amount-desc">Amount (High-Low)</option>
                            </select>
                        </label>
                        <label class="grid gap-1.5 text-xs font-semibold text-[var(--ink)]">
                            <span>Status</span>
                            <select id="reservationStatusFilter" class="h-9 w-full appearance-none rounded-xl border border-[var(--border)] bg-white dark:bg-neutral-900 px-3 text-xs text-[var(--ink)] outline-none focus:border-emerald-500 cursor-pointer transition-colors">
                                <option value="all">All statuses</option>
                                <option value="today">Today's Reservations</option>
                                <option value="past">Past / Overdue Arrival</option>
                                <option value="pending">Pending</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="checked in">Checked In</option>
                                <option value="checked out">Checked Out</option>
                                <option value="cancelled">Cancelled</option>
                                <option value="no show">No Show</option>
                            </select>
                        </label>
                        <label class="grid gap-1.5 text-xs font-semibold text-[var(--ink)]">
                            <span>Reservation date from</span>
                            <input type="date" id="reservationDateFrom" class="h-9 w-full rounded-xl border border-[var(--border)] bg-white dark:bg-neutral-900 px-3 text-xs text-[var(--ink)] outline-none focus:border-emerald-500 transition-colors">
                        </label>
                        <label class="grid gap-1.5 text-xs font-semibold text-[var(--ink)]">
                            <span>Reservation date to</span>
                            <input type="date" id="reservationDateTo" class="h-9 w-full rounded-xl border border-[var(--border)] bg-white dark:bg-neutral-900 px-3 text-xs text-[var(--ink)] outline-none focus:border-emerald-500 transition-colors">
                        </label>
                        <button type="button" class="h-9 flex items-center justify-center gap-1.5 px-3.5 rounded-xl border border-[var(--border)] bg-white dark:bg-neutral-900 text-xs font-semibold text-[var(--ink-muted)] hover:border-rose-400 hover:text-rose-600 dark:hover:text-rose-400 transition-all cursor-pointer" id="reservationFiltersClear">
                            <i class="bi bi-x-circle text-xs"></i>
                            <span>Clear</span>
                        </button>
                    </div>

                    {{-- ============================================================ --}}
                    {{-- TABLE (Scrollable inside, ~7 items visible)                   --}}
                    {{-- ============================================================ --}}
                    <div class="overflow-x-auto overflow-y-auto max-h-[460px] rounded-xl border border-[var(--border)] custom-scrollbar" id="reservationTableWrap" style="max-height: 460px;">
                        <table class="w-full text-left text-xs border-separate border-spacing-0">
                            <thead class="sticky top-0 z-10 shadow-xs">
                                <tr class="font-semibold text-[var(--ink-muted)]">
                                    <th class="sticky top-0 z-10 py-3 px-4 text-center whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)] w-[90px]">ID</th>
                                    <th class="sticky top-0 z-10 py-3 px-4 whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)] min-w-[220px]">Main Guest</th>
                                    <th class="sticky top-0 z-10 py-3 px-4 whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)] min-w-[180px]">Reservation Date</th>
                                    <th class="sticky top-0 z-10 py-3 px-4 text-center whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)] min-w-[140px]">Session</th>
                                    <th class="sticky top-0 z-10 py-3 px-4 text-center whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)] min-w-[120px]">Status</th>
                                    <th class="sticky top-0 z-10 py-3 px-4 text-right whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)] min-w-[120px]">Amount</th>
                                </tr>
                            </thead>
                            <tbody id="reservationTableBody">
                                @forelse ($reservations as $reservation)
                                    @php
                                        $resDateStr = $reservation->reservation_date;
                                        $resDateObj = $resDateStr ? \Carbon\Carbon::parse($resDateStr)->startOfDay() : null;
                                        $todayObj = now()->startOfDay();
                                        $isToday = $resDateObj && $resDateObj->equalTo($todayObj);
                                        $statusLower = strtolower($reservation->status);
                                        $isPendingOrConfirmed = in_array($statusLower, ['pending', 'confirmed']);
                                        $isPastArrival = $resDateObj && $resDateObj->lessThan($todayObj) && $isPendingOrConfirmed;
                                        $daysOverdue = $isPastArrival ? $todayObj->diffInDays($resDateObj) : 0;

                                        $timeSlots = $reservationData[$reservation->id]['time_slots'] ?? [];
                                        $initials = collect(explode(' ', trim($reservation->booker_name ?? '?')))
                                            ->filter()
                                            ->take(1)
                                            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                                            ->implode('') ?: '?';
                                        $resStartDate = $reservation->reservation_date ? \Carbon\Carbon::parse($reservation->reservation_date)->format('Y-m-d') : null;
                                        $resEndDate = $reservation->end_date ? \Carbon\Carbon::parse($reservation->end_date)->format('Y-m-d') : null;
                                        $totalDays = (int) ($reservation->total_days ?? ($resStartDate && $resEndDate ? (\Carbon\Carbon::parse($resStartDate)->diffInDays(\Carbon\Carbon::parse($resEndDate)) + 1) : 1));
                                        $isMultiDay = $resEndDate && $resStartDate && ($resEndDate !== $resStartDate) && ($totalDays > 1);
                                    @endphp
                                    <tr
                                        class="guest-row reservation-row {{ $isToday ? 'today-reservation' : '' }} {{ $isPastArrival ? 'past-reservation' : '' }} transition-colors hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer select-none"
                                        data-reservation-id="{{ $reservation->id }}"
                                        data-booker-name="{{ e($reservation->booker_name) }}"
                                        data-email="{{ e($reservation->email) }}"
                                        data-phone="{{ e($reservation->phone) }}"
                                        data-reservation-date="{{ $reservation->reservation_date }}"
                                        data-status="{{ strtolower($reservation->status) }}"
                                        data-guests="{{ $reservation->number_of_guests }}"
                                        data-total-amount="{{ (float) $reservation->total_amount }}"
                                        data-is-past="{{ $isPastArrival ? '1' : '0' }}"
                                        data-search="{{ strtolower(trim($reservation->formatted_id . ' #' . $reservation->formatted_id . ' ' . $reservation->id . ' #' . $reservation->id . ' ' . ($reservation->booker_name ?? '') . ' ' . ($reservation->email ?? '') . ' ' . ($reservation->phone ?? '') . ' ' . ($reservation->status ?? '') . ($isPastArrival ? ' past overdue' : '') . ($isToday ? ' today' : '') . ' ' . ($reservation->start_slot ?? '') . ' ' . (($reservation->start_slot ?? '') === 'Nighttime' ? 'overnight' : ''))) }}"
                                        tabindex="0"
                                        role="button"
                                        aria-label="View reservation details for {{ e($reservation->booker_name) }} (#{{ $reservation->formatted_id }})"
                                    >
                                        {{-- ID --}}
                                        <td class="py-3 px-4 text-center whitespace-nowrap border-b border-[var(--border)]">
                                            <span class="inline-flex items-center gap-0.5 rounded-lg bg-gray-100 dark:bg-neutral-800 px-2 py-0.5 text-xs font-bold text-[var(--ink)] font-mono">
                                                <i class="bi bi-hash text-[10px] text-[var(--ink-muted)]"></i>{{ $reservation->formatted_id }}
                                            </span>
                                        </td>

                                        {{-- Main Guest --}}
                                        <td class="py-3 px-4 border-b border-[var(--border)]">
                                            <div class="flex items-center gap-2.5">
                                                <span class="flex h-8 w-8 shrink-0 select-none items-center justify-center rounded-lg bg-[#155e3c] text-xs font-bold uppercase text-white">
                                                    {{ $initials }}
                                                </span>
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5 flex-wrap">
                                                        <span class="font-bold text-xs text-[var(--ink)] leading-snug">{{ $reservation->booker_name }}</span>
                                                        @if ($isToday)
                                                            <span class="inline-flex items-center rounded border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-800 dark:border-emerald-800/40 dark:bg-emerald-950/40 dark:text-emerald-300">Today</span>
                                                        @elseif ($isPastArrival)
                                                            <span class="inline-flex items-center rounded border border-red-200 bg-red-50 px-1.5 py-0.5 text-[10px] font-semibold text-red-700 dark:border-red-800/40 dark:bg-red-950/40 dark:text-red-300" title="Arrival date was {{ $resDateObj->format('M j, Y') }} ({{ abs($daysOverdue) }} {{ abs($daysOverdue) === 1 ? 'day' : 'days' }} overdue)">
                                                                Overdue ({{ abs($daysOverdue) }}d)
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <p class="m-0 mt-0.5 text-[11px] text-[var(--ink-muted)] truncate max-w-xs">{{ $reservation->email }}</p>
                                                </div>
                                            </div>
                                        </td>

                                        {{-- Reservation Date --}}
                                        <td class="py-3 px-4 whitespace-nowrap border-b border-[var(--border)]">
                                            @if ($isMultiDay)
                                                <p class="m-0 font-bold text-xs {{ $isPastArrival ? 'text-rose-600 dark:text-rose-400' : 'text-[var(--ink)]' }}">
                                                    {{ \Carbon\Carbon::parse($reservation->reservation_date)->format('M d, Y') }} – {{ \Carbon\Carbon::parse($reservation->end_date)->format('M d, Y') }}
                                                </p>
                                                <p class="m-0 mt-0.5 text-[10px] text-[var(--ink-muted)]">({{ $totalDays }} Days Stay)</p>
                                                @if ($isPastArrival)
                                                    <p class="m-0 mt-0.5 text-[10px] font-semibold text-rose-600 dark:text-rose-400">
                                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>Overdue Arrival
                                                    </p>
                                                @endif
                                            @else
                                                <p class="m-0 font-bold text-xs {{ $isPastArrival ? 'text-rose-600 dark:text-rose-400' : 'text-[var(--ink)]' }}">
                                                    {{ $resDateObj ? $resDateObj->format('M d, Y') : '—' }}
                                                </p>
                                                <p class="m-0 mt-0.5 text-[10px] text-[var(--ink-muted)]">(1 Day Stay)</p>
                                                @if ($isPastArrival)
                                                    <p class="m-0 mt-0.5 text-[10px] font-semibold text-rose-600 dark:text-rose-400">
                                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>Overdue Arrival
                                                    </p>
                                                @endif
                                            @endif
                                        </td>

                                        {{-- Session --}}
                                        <td class="py-3 px-4 text-center whitespace-nowrap border-b border-[var(--border)]">
                                            @if ($isMultiDay)
                                                <span class="inline-flex items-center rounded-md border border-teal-200 bg-teal-50 px-2.5 py-0.5 text-[11px] font-semibold text-teal-800 dark:border-teal-800/40 dark:bg-teal-950/40 dark:text-teal-300">
                                                    Continuous Stay ({{ $totalDays }}D)
                                                </span>
                                            @elseif (!empty($timeSlots))
                                                <div class="flex flex-wrap items-center justify-center gap-1">
                                                    @foreach ($timeSlots as $slot)
                                                        @php
                                                            $isNight = in_array(strtolower($slot), ['nighttime', 'overnight']);
                                                        @endphp
                                                        <span class="inline-flex items-center rounded-md border px-2.5 py-0.5 text-[11px] font-semibold {{ $isNight ? 'border-indigo-200 bg-indigo-50 text-indigo-800 dark:border-indigo-800/40 dark:bg-indigo-950/40 dark:text-indigo-300' : 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800/40 dark:bg-amber-950/40 dark:text-amber-300' }}">
                                                            {{ $isNight ? 'Overnight' : str_ireplace('nighttime', 'Overnight', $slot) }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @else
                                                @php
                                                    $startSlot = $reservation->start_slot ?? 'Daytime';
                                                    $isNight = in_array(strtolower($startSlot), ['nighttime', 'overnight']);
                                                @endphp
                                                <span class="inline-flex items-center rounded-md border px-2.5 py-0.5 text-[11px] font-semibold {{ $isNight ? 'border-indigo-200 bg-indigo-50 text-indigo-800 dark:border-indigo-800/40 dark:bg-indigo-950/40 dark:text-indigo-300' : 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800/40 dark:bg-amber-950/40 dark:text-amber-300' }}">
                                                    {{ $isNight ? 'Overnight' : str_ireplace('nighttime', 'Overnight', $startSlot) }}
                                                </span>
                                            @endif
                                        </td>

                                        {{-- Status --}}
                                        <td class="py-3 px-4 text-center whitespace-nowrap border-b border-[var(--border)]">
                                            @php
                                                $status = ucfirst(strtolower($reservation->status));
                                                $statusClass = match($status) {
                                                    'Pending' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/40',
                                                    'Confirmed' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/40',
                                                    'Checked In', 'Checked in' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/40',
                                                    'Checked Out', 'Checked out' => 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800/40',
                                                    'Cancelled' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/40',
                                                    'No Show', 'No show' => 'bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-900/40 dark:text-slate-300 dark:border-slate-800/40',
                                                    default => 'bg-gray-50 text-gray-700 border-gray-200 dark:bg-neutral-800 dark:text-gray-300 dark:border-neutral-700'
                                                };
                                            @endphp
                                            <span class="reservation-status inline-flex items-center justify-center rounded-lg border px-2.5 py-1 text-xs font-semibold {{ $statusClass }}">
                                                {{ $reservation->status }}
                                            </span>
                                        </td>

                                        {{-- Amount --}}
                                        <td class="py-3 px-4 text-right whitespace-nowrap border-b border-[var(--border)]">
                                            <span class="font-bold text-xs text-[var(--ink)]">₱{{ number_format($reservation->total_amount, 2) }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-14 text-center text-xs text-[var(--ink-muted)] border-b border-[var(--border)]">
                                            <div class="flex flex-col items-center justify-center gap-2">
                                                <i class="bi bi-calendar-x text-4xl opacity-30"></i>
                                                <p class="m-0 font-medium text-[var(--ink)]">No pending online reservations found.</p>
                                                <p class="m-0 text-[11px] text-[var(--ink-muted)]">Reservation records will appear here.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

            </main>
        </div>
    </div>

    <!-- Modals (Direct children of body) -->
    <!-- Modals (Direct children of body) -->
    <div class="guest-modal fixed inset-0 z-[1000] hidden items-center justify-center is-open:flex" id="reservationModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/80 backdrop-blur-xs" data-close-reservation-modal="true"></div>
        <div class="relative z-[1] w-full max-w-[1020px] max-h-[92vh] flex flex-col overflow-hidden rounded-3xl bg-hp-cream dark:bg-[rgba(26,30,28,0.98)] border border-glass-border shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="reservationModalTitle">
            <div class="guest-modal__header shrink-0 flex items-center justify-between gap-3 px-6 py-3 border-b border-[rgba(13,44,29,0.1)] dark:border-white/10 bg-white/40 dark:bg-white/[0.02] !mb-0" style="margin-bottom: 0 !important;">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-hp-green/15 text-hp-green">
                        <i class="bi bi-info-circle-fill text-lg"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 id="reservationModalTitle" class="guest-modal__title m-0 font-display text-xl font-bold text-hp-text dark:text-[#f3f4f6]">Reservation Details</h3>
                            <span id="reservationModalIdBadge" class="inline-flex items-center rounded-md bg-[#e8f5e9] px-2.5 py-0.5 text-xs font-bold text-[#1b4332] font-mono dark:bg-emerald-950/60 dark:text-emerald-300">#9</span>
                        </div>
                        <p class="m-0 text-xs text-hp-text-muted mt-0.5">Overview of customer booking, reserved amenities, and stay schedule.</p>
                    </div>
                </div>
                <div class="guest-modal__header-actions flex items-center gap-2.5">
                    <span id="reservationModalStatus" class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold bg-[#e8f5e9] text-[#1b4332] border border-[#c8e6c9]/60 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/40"></span>
                    <!-- Sleek Sticky 'X' Close Button -->
                    <button type="button" class="group cursor-pointer w-8 h-8 shrink-0 rounded-full border border-gray-300/80 bg-white/80 hover:bg-red-50 hover:border-red-300 text-gray-500 hover:text-red-600 dark:border-white/15 dark:bg-white/10 dark:text-gray-300 dark:hover:bg-red-950/40 dark:hover:border-red-800/60 dark:hover:text-red-400 flex items-center justify-center transition-all duration-200 shadow-xs hover:scale-105 active:scale-95" data-close-reservation-modal="true" aria-label="Close reservation details" style="position: static !important;">
                        <i class="bi bi-x-lg text-xs font-bold transition-transform duration-200 group-hover:rotate-90"></i>
                    </button>
                </div>
            </div>
            <div id="reservationModalBody" class="flex-1 min-h-0 overflow-y-auto custom-scrollbar px-6 sm:px-8 py-5"></div>
            <!-- Sticky Action Footer with Left Status actions (Cancelled/No-Show) and Right Confirm/Close -->
            <div id="reservationModalFooter" class="shrink-0 sticky bottom-0 z-10 flex items-center justify-between gap-3 px-6 sm:px-8 py-3.5 border-t border-[rgba(13,44,29,0.1)] dark:border-white/10 bg-white/85 dark:bg-[#1a1e1c]/95 backdrop-blur-md flex-wrap sm:flex-nowrap"></div>
        </div>
    </div>

    <!-- Change Amenity Modal (for Pending Reservations) -->
    <div class="guest-modal fixed inset-0 z-[1250] hidden items-center justify-center is-open:flex" style="z-index: 1250 !important;" id="changeAmenityModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/80 backdrop-blur-xs" data-close-change-amenity="true"></div>
        <div class="relative z-[1] w-full max-w-[560px] max-h-[90vh] flex flex-col overflow-hidden rounded-3xl bg-hp-cream dark:bg-[rgba(26,30,28,0.98)] border border-glass-border shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="changeAmenityModalTitle">
            <!-- Header -->
            <div class="shrink-0 flex items-center justify-between gap-3 px-6 py-4 border-b border-[rgba(13,44,29,0.1)] dark:border-white/10 bg-white/50 dark:bg-white/[0.02]">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-hp-green/15 text-hp-green dark:bg-emerald-950/60 dark:text-emerald-300">
                        <i class="bi bi-arrow-left-right text-lg"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 id="changeAmenityModalTitle" class="m-0 font-display text-lg font-bold text-hp-text dark:text-[#f3f4f6] truncate">Change Amenity</h3>
                        <p id="changeAmenityModalSubtitle" class="m-0 text-xs text-hp-text-muted truncate">Swap booked unit with another available unit of the same category and price</p>
                    </div>
                </div>
                <button type="button" class="group cursor-pointer w-8 h-8 shrink-0 rounded-full border border-gray-300/80 bg-white/80 hover:bg-red-50 hover:border-red-300 text-gray-500 hover:text-red-600 dark:border-white/15 dark:bg-white/10 dark:text-gray-300 dark:hover:bg-red-950/40 dark:hover:border-red-800/60 dark:hover:text-red-400 flex items-center justify-center transition-all duration-200 shadow-xs hover:scale-105 active:scale-95" data-close-change-amenity="true" aria-label="Close change amenity modal">
                    <i class="bi bi-x-lg text-xs font-bold transition-transform duration-200 group-hover:rotate-90"></i>
                </button>
            </div>

            <!-- Body -->
            <div id="changeAmenityModalBody" class="flex-1 min-h-0 overflow-y-auto custom-scrollbar px-6 py-4 space-y-4 text-xs">
                <!-- Current Amenity Info Card -->
                <div id="changeAmenityCurrentCard" class="rounded-2xl border border-gray-200/80 dark:border-white/10 bg-white dark:bg-[#1c221e] p-4 space-y-2.5 shadow-2xs">
                    <div class="flex items-center justify-between text-xs font-bold">
                        <span class="text-gray-500 uppercase tracking-wider text-[10px]">Current Reserved Amenity</span>
                        <span id="changeAmenityCurrentPrice" class="text-hp-green dark:text-emerald-400 font-mono text-xs">₱0.00</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-[#e8f5e9] text-[#1b4332] dark:bg-emerald-950/60 dark:text-emerald-300 flex items-center justify-center font-bold shrink-0">
                            <i class="bi bi-house-door-fill text-base"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div id="changeAmenityCurrentName" class="font-bold text-gray-900 dark:text-white text-sm truncate">—</div>
                            <div id="changeAmenityCurrentRates" class="text-gray-500 dark:text-gray-400 text-[11px] truncate mt-0.5">Rates: Daytime ₱0.00 · Overnight ₱0.00</div>
                        </div>
                    </div>
                    <div class="pt-2 border-t border-gray-100 dark:border-white/5 flex items-center gap-1.5 text-[11px] text-gray-600 dark:text-gray-300">
                        <i class="bi bi-calendar3 text-[0.7rem] text-hp-green dark:text-emerald-400"></i>
                        <span id="changeAmenityCurrentSchedule">Schedule: —</span>
                    </div>
                </div>

                <!-- Section: Available Choices -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-bold text-gray-800 dark:text-gray-200 text-xs">Available Replacement Units</span>
                        <span id="changeAmenityChoicesCount" class="text-[11px] text-hp-green dark:text-emerald-300 font-semibold">Loading...</span>
                    </div>
                    <div id="changeAmenityOptionsContainer" class="grid gap-2">
                        <!-- Populated dynamically via JS -->
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="shrink-0 flex items-center justify-end gap-2.5 px-6 py-3.5 border-t border-[rgba(13,44,29,0.1)] dark:border-white/10 bg-white/80 dark:bg-[#1a1e1c]/95">
                <button type="button" class="cursor-pointer rounded-xl border border-gray-300/80 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-white/15 dark:bg-white/5 dark:text-gray-300 dark:hover:bg-white/10 transition-colors" data-close-change-amenity="true">Cancel</button>
                <button type="button" id="confirmChangeAmenityBtn" disabled class="cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2 text-xs font-bold text-white transition-all hover:bg-hp-green-dark shadow-sm active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center gap-1.5">
                    <i class="bi bi-check2 text-xs"></i>
                    <span>Confirm Change</span>
                </button>
            </div>
        </div>
    </div>

    <div class="guest-modal guest-modal--calendar fixed inset-0 z-[1250] hidden items-center justify-center is-open:flex" style="z-index: 1250 !important;" id="editCalendarModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-edit-calendar="true"></div>
        <div class="guest-modal__content guest-modal__content--range relative z-[1] w-full max-w-[620px] max-h-[92vh] flex flex-col rounded-2xl bg-glass p-5 shadow-glass dark:bg-[rgba(30,30,30,0.96)]" role="dialog" aria-modal="true" aria-labelledby="editCalendarModalTitle">
            <div class="guest-modal__header mb-2.5 flex items-center justify-between border-b border-[rgba(13,44,29,0.1)] pb-2.5 dark:border-white/10">
                <div class="min-w-0">
                    <h3 id="editCalendarModalTitle" class="guest-modal__title m-0 font-display text-base sm:text-lg text-hp-text">Reschedule Stay</h3>
                    <p class="m-0 text-xs text-hp-text-muted">Select continuous stay dates (up to 5 years ahead)</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="edit-calendar__modal-date whitespace-nowrap rounded-full border border-glass-border bg-[rgba(200,164,93,0.12)] px-2.5 py-0.5 text-xs font-semibold text-[#8a7a4d] dark:border-[rgba(200,164,93,0.35)] dark:bg-[rgba(200,164,93,0.14)] dark:text-[#c8a45d]" id="editCalModalCurrent"></span>
                    <button type="button" class="cursor-pointer w-7 h-7 rounded-full border border-gray-300/80 bg-white/80 hover:bg-red-50 hover:border-red-300 text-gray-500 hover:text-red-600 dark:border-white/15 dark:bg-white/10 dark:text-gray-300 dark:hover:bg-red-950/40 dark:hover:border-red-800/60 dark:hover:text-red-400 flex items-center justify-center transition-all duration-150 shadow-xs" data-close-edit-calendar="true" aria-label="Close calendar">
                        <i class="bi bi-x-lg text-[0.65rem] font-bold"></i>
                    </button>
                </div>
            </div>

            <!-- Check-in & Check-out Clear Summary Bar -->
            <div class="mb-2.5 rounded-xl border border-glass-border bg-glass p-2.5 dark:border-white/10 dark:bg-white/5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <!-- Check-In Box -->
                    <div class="flex items-center gap-2.5 rounded-lg border border-emerald-500/25 bg-emerald-500/10 px-3 py-2 text-xs">
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white font-black text-[0.7rem] shadow-xs">IN</div>
                        <div class="min-w-0">
                            <div class="text-[0.62rem] font-bold uppercase tracking-wider text-hp-text-muted">Check-In Session</div>
                            <div class="font-black text-emerald-800 dark:text-emerald-300 text-xs sm:text-[0.82rem] truncate" id="editTopCheckInText">
                                —
                            </div>
                        </div>
                    </div>

                    <!-- Check-Out Box (States the whole date & time) -->
                    <div class="flex items-center gap-2.5 rounded-lg border-2 border-emerald-500/40 bg-emerald-500/15 px-3 py-2 text-xs shadow-xs">
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-hp-green text-white shadow-xs">
                            <i class="bi bi-box-arrow-right text-sm"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-[0.62rem] font-black uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                                Check-Out Date & Time
                            </div>
                            <div class="font-black text-hp-text dark:text-white text-xs sm:text-[0.85rem] tracking-tight truncate" id="editTopCheckoutFullText">
                                —
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Session Pickers -->
                <div class="mt-2 pt-2 border-t border-glass-border dark:border-white/10 grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <div>
                        <span class="text-[0.65rem] font-bold text-hp-text-muted block mb-1">Check-In Session:</span>
                        <div class="grid grid-cols-2 gap-1.5" id="editStartSlotGroup">
                            <button type="button" class="session-pill-btn flex items-center justify-center gap-1 py-1 px-2 text-xs" data-slot-type="start" data-slot-val="Daytime">
                                <i class="bi bi-sun-fill text-[0.75rem] text-amber-500"></i>
                                <span>Daytime (8 AM)</span>
                            </button>
                            <button type="button" class="session-pill-btn flex items-center justify-center gap-1 py-1 px-2 text-xs" data-slot-type="start" data-slot-val="Nighttime">
                                <i class="bi bi-moon-stars-fill text-[0.75rem] text-indigo-400"></i>
                                <span>Overnight (5 PM)</span>
                            </button>
                        </div>
                    </div>
                    <div>
                        <span class="text-[0.65rem] font-bold text-hp-text-muted block mb-1">Check-Out Session:</span>
                        <div class="grid grid-cols-2 gap-1.5" id="editEndSlotGroup">
                            <button type="button" class="session-pill-btn flex items-center justify-center gap-1 py-1 px-2 text-xs" data-slot-type="end" data-slot-val="Daytime">
                                <i class="bi bi-sun-fill text-[0.75rem] text-amber-500"></i>
                                <span>Daytime (5 PM)</span>
                            </button>
                            <button type="button" class="session-pill-btn flex items-center justify-center gap-1 py-1 px-2 text-xs" data-slot-type="end" data-slot-val="Nighttime">
                                <i class="bi bi-moon-stars-fill text-[0.75rem] text-indigo-400"></i>
                                <span>Overnight (8 AM)</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Calendar Component -->
            <div class="edit-calendar edit-calendar--modal rounded-xl border border-glass-border bg-hp-cream p-3 transition-colors duration-300 dark:bg-white/5 dark:border-white/10">
                <div class="edit-calendar__head mb-1.5 flex items-center justify-between gap-2">
                    <button type="button" class="edit-calendar__nav inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg border border-glass-border bg-glass text-base leading-none text-hp-text transition-all duration-200 hover:border-hp-green hover:bg-hp-green/10 dark:border-white/12 dark:bg-white/6 dark:text-[#f3f4f6]" id="editCalPrev" aria-label="Previous month">&lsaquo;</button>
                    <div class="edit-calendar__title-wrap flex min-w-0 items-baseline gap-2">
                        <div class="edit-calendar__title text-sm font-bold capitalize text-hp-text dark:text-[#f3f4f6]" id="editCalTitle">&mdash;</div>
                        <select class="edit-calendar__year cursor-pointer rounded-md border border-glass-border bg-glass px-2 py-0.5 text-xs font-bold text-hp-text transition-all duration-200 hover:border-hp-green focus:border-hp-green focus:outline-none dark:border-white/12 dark:bg-white/6 dark:text-[#f3f4f6]" id="editCalYear" aria-label="Select year"></select>
                    </div>
                    <button type="button" class="edit-calendar__nav inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg border border-glass-border bg-glass text-base leading-none text-hp-text transition-all duration-200 hover:border-hp-green hover:bg-hp-green/10 dark:border-white/12 dark:bg-white/6 dark:text-[#f3f4f6]" id="editCalNext" aria-label="Next month">&rsaquo;</button>
                </div>

                <div class="edit-calendar__weekdays mt-1 grid grid-cols-7 gap-1">
                    <span class="text-center text-[0.68rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Su</span><span class="text-center text-[0.68rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Mo</span><span class="text-center text-[0.68rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Tu</span><span class="text-center text-[0.68rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">We</span><span class="text-center text-[0.68rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Th</span><span class="text-center text-[0.68rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Fr</span><span class="text-center text-[0.68rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Sa</span>
                </div>

                <div class="edit-calendar__grid relative mt-1 grid min-h-[170px] grid-cols-7 gap-1 transition-opacity duration-250" id="editCalGrid"></div>

                <div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-glass-border pt-1.5 text-[0.68rem] text-hp-text-muted dark:border-white/10">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-hp-green"></span> Selected Range</span>
                        <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-[rgba(13,44,29,0.2)] dark:bg-white/20"></span> Unavailable</span>
                    </div>
                    <span id="editCalStepHelp" class="font-semibold text-hp-green dark:text-emerald-400">Click date to set check-in</span>
                </div>
            </div>

            <!-- Unified Single Action Footer with Prominent Check-Out Date & Time -->
            <div class="mt-2.5 flex items-center justify-between gap-3 border-t border-glass-border pt-2 dark:border-white/10">
                <div class="min-w-0">
                    <div class="text-xs font-black text-hp-text dark:text-white truncate" id="editCalCheckoutDateText">
                        —
                    </div>
                    <div class="text-[0.68rem] text-hp-text-muted mt-0.5 truncate" id="editCalSummaryScheduleText">
                        Check-In: <span id="editCalCheckInText">—</span>
                    </div>
                    <div class="text-[0.68rem] font-bold text-emerald-700 dark:text-emerald-400 mt-0.5" id="editCalCostSummary">
                        ₱0.00
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <div id="editCalSummaryText" class="hidden"></div>
                    <div id="editTopCheckoutBadge" class="hidden"></div>
                    <div id="editCalDaysBadgeText" class="hidden"></div>
                    <button type="button" class="cursor-pointer rounded-xl border border-glass-border bg-glass px-3.5 py-1.5 text-xs font-semibold text-hp-text hover:bg-glass-hover" data-close-edit-calendar="true">Cancel</button>
                    <button type="button" class="cursor-pointer rounded-xl border-0 bg-hp-green px-4 py-1.5 text-xs font-bold text-white transition-colors duration-150 hover:bg-hp-green-dark shadow-xs whitespace-nowrap" id="editCalApplyBtn">Apply Schedule</button>
                </div>
            </div>
        </div>
    </div>

    <div class="guest-modal guest-modal--confirm fixed inset-0 z-[1400] hidden items-center justify-center p-4 is-open:flex" style="z-index: 1400 !important;" id="confirmModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/55 dark:bg-black/75" data-close-confirm-modal="true"></div>
        <div class="relative z-[1] w-full max-w-[420px] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl dark:border-white/10 dark:bg-[#1a1d1b]" role="dialog" aria-modal="true" aria-labelledby="confirmModalTitle">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-white/10">
                <div class="flex items-center gap-3 min-w-0">
                    <div id="confirmModalIconWrap" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-[#155e3c] dark:bg-emerald-950/50 dark:text-emerald-400">
                        <i id="confirmModalIcon" class="bi bi-check2-circle text-base"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 id="confirmModalTitle" class="m-0 text-sm font-bold text-slate-900 dark:text-white">Confirm Action</h3>
                        <p id="confirmModalSubtitle" class="m-0 mt-0.5 text-xs text-slate-500 dark:text-slate-400">Please review before continuing.</p>
                    </div>
                </div>
                <button type="button" data-close-confirm-modal="true" aria-label="Close" class="inline-flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-transparent text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10 dark:hover:text-slate-200">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>
            <div class="px-5 py-4">
                <p id="confirmModalMessage" class="m-0 text-[13px] leading-relaxed text-slate-700 dark:text-slate-200">Are you sure you want to proceed?</p>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3.5 dark:border-white/10 dark:bg-white/[0.03]">
                <button type="button" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10" id="confirmModalCancel">No</button>
                <button type="button" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border-0 bg-[#155e3c] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#114b30]" id="confirmModalConfirm">Yes</button>
            </div>
        </div>
    </div>

    <div class="guest-modal guest-modal--success fixed inset-0 z-[1500] hidden items-center justify-center is-open:flex" style="z-index: 1500 !important;" id="successModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-success-modal="true"></div>
        <div class="guest-modal__content guest-modal__content--success relative z-[1] w-full max-w-[400px] max-h-[min(84vh,760px)] overflow-y-auto rounded-2xl bg-glass p-8 text-center shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="successModalTitle">
            <div class="guest-modal__success-icon mx-auto mb-6 flex h-16 w-16 items-center justify-center rounded-full bg-[rgba(34,197,94,0.1)] text-[#22c55e] dark:bg-[rgba(34,197,94,0.2)]">
                <svg class="h-8 w-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h3 id="successModalTitle" class="guest-modal__title guest-modal__title--success m-0 mb-3 font-display text-xl text-[#22c55e]">Success</h3>
            <p id="successModalMessage" class="guest-modal__message mb-8 text-[0.95rem] leading-relaxed text-hp-text-muted">Operation completed successfully!</p>
            <div class="guest-modal__actions flex justify-center gap-3">
                <button type="button" class="guest-form__button min-w-[100px] cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-hp-green-dark" id="successModalClose">OK</button>
            </div>
        </div>
    </div>

    <!-- RESCHEDULE REQUESTS LIST MODAL -->
    <div class="guest-modal fixed inset-0 z-[1300] hidden items-center justify-center p-4 is-open:flex" style="z-index: 1300 !important;" id="reschedRequestsModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/55 dark:bg-black/75" data-close-resched-requests-modal="true"></div>
        <div class="guest-modal__content guest-modal__content--wide relative z-[1] w-full max-w-5xl max-h-[90vh] flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl dark:border-white/10 dark:bg-[#1a1d1b] my-auto" role="dialog" aria-modal="true" aria-labelledby="reschedRequestsModalTitle">
            <div class="shrink-0 flex items-center justify-between gap-3 border-b border-slate-100 px-6 py-4 dark:border-white/10">
                <div>
                    <h3 id="reschedRequestsModalTitle" class="m-0 text-base font-bold text-slate-900 dark:text-white">Reservation Reschedule &amp; Refund Requests</h3>
                    <p class="m-0 mt-0.5 text-xs text-slate-500 dark:text-slate-400">Click any request row to view full details and take action.</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="refreshReschedRequestsBtn" class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10">
                        <i class="bi bi-arrow-clockwise text-xs"></i>
                        <span>Refresh</span>
                    </button>
                    <button type="button" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10 dark:hover:text-slate-200" data-close-resched-requests-modal="true" aria-label="Close modal">
                        <i class="bi bi-x-lg text-xs"></i>
                    </button>
                </div>
            </div>

            <!-- Status & Type Filter Bar -->
            <div class="shrink-0 flex flex-wrap items-center gap-4 border-b border-slate-100 bg-slate-50/70 px-6 py-2.5 dark:border-white/10 dark:bg-white/[0.02]">
                <div class="flex items-center gap-2">
                    <label for="reschedStatusFilter" class="text-xs font-semibold text-slate-600 dark:text-slate-300">Status:</label>
                    <select id="reschedStatusFilter" class="h-8 cursor-pointer rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-[#1a1d1b] dark:text-slate-100">
                        <option value="submitted" selected>Awaiting Action (0)</option>
                        <option value="all">All Statuses (0)</option>
                        <option value="pending">Link Sent / Pending (0)</option>
                        <option value="approved">Approved (0)</option>
                        <option value="declined">Declined (0)</option>
                        <option value="expired">Expired (0)</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <label for="reschedTypeFilter" class="text-xs font-semibold text-slate-600 dark:text-slate-300">Type:</label>
                    <select id="reschedTypeFilter" class="h-8 cursor-pointer rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-[#1a1d1b] dark:text-slate-100">
                        <option value="all" selected>All Types</option>
                        <option value="reschedule">Reschedule</option>
                        <option value="refund">50% Refund</option>
                    </select>
                </div>
            </div>

            <!-- Table / Request list -->
            <div class="flex-1 min-h-[280px] overflow-y-auto custom-scrollbar p-5">
                <div id="reschedRequestsList">
                    {{-- Skeleton loader (replaced by JS on load) --}}
                    <div class="overflow-hidden rounded-lg border border-slate-200 dark:border-white/10">
                        <div class="divide-y divide-slate-100 dark:divide-white/10">
                            @foreach(range(1,4) as $_)
                            <div class="flex items-center gap-4 px-4 py-3 animate-pulse">
                                <div class="h-4 w-12 rounded bg-slate-200 dark:bg-white/10"></div>
                                <div class="h-4 w-32 rounded bg-slate-200 dark:bg-white/10"></div>
                                <div class="h-4 w-24 rounded bg-slate-100 dark:bg-white/5"></div>
                                <div class="h-4 w-40 rounded bg-slate-100 dark:bg-white/5"></div>
                                <div class="h-5 w-24 rounded bg-slate-200 dark:bg-white/10 ml-auto"></div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="shrink-0 flex items-center justify-between border-t border-slate-100 bg-slate-50 px-6 py-3.5 dark:border-white/10 dark:bg-white/[0.03]">
                <div class="text-xs text-slate-500 dark:text-slate-400">
                    Showing <span id="reschedRequestsTotalShowing" class="font-bold text-slate-900 dark:text-white">0</span> request(s)
                </div>
                <button type="button" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10" data-close-resched-requests-modal="true">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- RESCHEDULE / REFUND REQUEST DETAIL MODAL -->
    <div class="guest-modal fixed inset-0 z-[1350] hidden items-center justify-center p-4 is-open:flex" style="z-index: 1350 !important;" id="reschedRequestDetailModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/55 dark:bg-black/75" data-close-resched-detail-modal="true"></div>
        <div class="relative z-[1] w-full max-w-xl max-h-[90vh] flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl dark:border-white/10 dark:bg-[#1a1d1b] my-auto" role="dialog" aria-modal="true" aria-labelledby="reschedDetailTitle">
            <div class="shrink-0 flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-white/10">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span id="reschedDetailId" class="font-mono text-xs font-bold text-slate-500 dark:text-slate-400">#000</span>
                        <h3 id="reschedDetailTitle" class="m-0 text-sm font-bold text-slate-900 dark:text-white truncate">Request Details</h3>
                        <span id="reschedDetailStatusBadge"></span>
                    </div>
                    <p id="reschedDetailSubtitle" class="m-0 mt-0.5 text-xs text-slate-500 dark:text-slate-400">Review request information and choose an action.</p>
                </div>
                <button type="button" data-close-resched-detail-modal="true" aria-label="Close" class="inline-flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-transparent text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10 dark:hover:text-slate-200">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>
            <div id="reschedDetailBody" class="flex-1 overflow-y-auto custom-scrollbar px-5 py-4 text-xs text-slate-700 dark:text-slate-200"></div>
            <div id="reschedDetailFooter" class="shrink-0 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3.5 dark:border-white/10 dark:bg-white/[0.03]"></div>
        </div>
    </div>

    <!-- SEND RESCHEDULE REQUEST SMS MODAL (TRIGGERED FROM RESERVATION DETAIL) -->
    <div class="guest-modal fixed inset-0 z-[1350] hidden items-center justify-center is-open:flex" style="z-index: 1350 !important;" id="requestReschedModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/80 backdrop-blur-xs" data-close-request-resched-modal="true"></div>
        <div class="guest-modal__content relative z-[1] w-full max-w-[540px] max-h-[92vh] flex flex-col overflow-hidden rounded-3xl bg-white dark:bg-[#1a1e1c] border border-glass-border shadow-2xl mx-3 sm:mx-4 my-auto" role="dialog" aria-modal="true" aria-labelledby="requestReschedModalTitle">
            <div class="shrink-0 flex items-center justify-between gap-3 px-6 py-4 border-b border-[rgba(13,44,29,0.1)] dark:border-white/10 bg-hp-cream dark:bg-white/[0.02]">
                <div>
                    <h3 id="requestReschedModalTitle" class="m-0 font-display text-lg font-bold text-hp-text dark:text-[#f3f4f6]">Send Reschedule / Refund Link (SMS)</h3>
                    <p class="m-0 text-xs text-hp-text-muted mt-0.5">Send a temporary 24-hour single-use link for guest to choose a new date or request a 50% refund</p>
                </div>
                <button type="button" class="group cursor-pointer w-8 h-8 rounded-full border border-gray-300/80 bg-white/80 hover:bg-red-50 hover:border-red-300 text-gray-500 hover:text-red-600 dark:border-white/15 dark:bg-white/10 dark:text-gray-300 dark:hover:bg-red-950/40 dark:hover:border-red-800/60 dark:hover:text-red-400 flex items-center justify-center transition-all duration-200 shadow-xs hover:scale-105 active:scale-95" data-close-request-resched-modal="true" aria-label="Close modal">
                    <i class="bi bi-x-lg text-xs font-bold transition-transform duration-200 group-hover:rotate-90"></i>
                </button>
            </div>

            <form id="sendReschedSmsForm" class="flex flex-col flex-1 min-h-0 overflow-y-auto custom-scrollbar p-6 space-y-4">
                <input type="hidden" id="sendReschedReservationId" value="">

                <!-- Booker & Reservation Card -->
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10 flex items-center justify-between">
                    <div>
                        <span class="text-[0.68rem] font-bold uppercase tracking-wider text-slate-400 block">Main Guest</span>
                        <div class="font-bold text-slate-900 dark:text-white text-sm" id="sendReschedBookerName">—</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300 font-mono font-bold text-xs" id="sendReschedIdBadge">#—</span>
                </div>

                <!-- Active Link Notice (displayed if reservation already has an active pending link) -->
                <div id="sendReschedActiveNotice" class="hidden p-3.5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border-2 border-amber-500/50 text-xs text-amber-950 dark:text-amber-200">
                    <div class="flex items-center justify-between gap-2 mb-2 flex-wrap">
                        <div class="flex items-center gap-1.5">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-600 text-white uppercase tracking-wider shadow-2xs">
                                <i class="bi bi-link-45deg"></i> Link Still Active
                            </span>
                            <span class="font-bold text-[11px]" id="sendReschedActiveExpiryText">Expires in 24 hours</span>
                        </div>
                        <span class="text-[10px] font-semibold text-amber-800 dark:text-amber-400">Cannot create new link</span>
                    </div>
                    <p class="m-0 text-[11px] text-amber-900 dark:text-amber-300 leading-relaxed mb-2">
                        An active reschedule &amp; refund link is already pending for this reservation. You cannot generate a new conflicting link, but you can <strong>send the link again via SMS</strong> or copy it below:
                    </p>
                    <div class="relative flex items-center">
                        <input type="text" id="sendReschedActiveLinkInput" readonly class="w-full pl-3 pr-20 py-2 text-xs font-mono font-bold rounded-xl border border-amber-300 dark:border-amber-700 bg-white dark:bg-[#1a201c] text-slate-800 dark:text-slate-100 select-all focus:outline-none" />
                        <button type="button" id="copyActiveReschedLinkBtn" class="absolute right-1.5 px-3 py-1 text-[11px] font-bold bg-amber-600 hover:bg-amber-700 active:scale-95 text-white rounded-lg cursor-pointer transition-all flex items-center gap-1 shadow-2xs">
                            <i class="bi bi-clipboard" id="copyActiveIcon"></i>
                            <span id="copyActiveLinkText">Copy</span>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10">
                        <span class="text-slate-400 block text-[0.68rem] font-medium uppercase">Current Date</span>
                        <span class="font-bold text-slate-800 dark:text-slate-200 text-xs" id="sendReschedCurrentDate">—</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-white/5 border border-slate-200 dark:border-white/10">
                        <span class="text-slate-400 block text-[0.68rem] font-medium uppercase">Session</span>
                        <span class="font-bold text-slate-800 dark:text-slate-200 text-xs" id="sendReschedSession">—</span>
                    </div>
                </div>

                <!-- Recipient Mobile -->
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label for="sendReschedPhone" class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                            Recipient Mobile Number:
                        </label>
                        <span class="text-[0.68rem] text-slate-400 font-medium">Philippine Mobile (starts with 09)</span>
                    </div>
                    <div class="relative flex items-center">
                        <span class="absolute left-3 flex items-center gap-1 text-xs font-bold text-slate-500 dark:text-slate-400 select-none">
                            <i class="bi bi-phone"></i>
                        </span>
                        <input type="text" id="sendReschedPhone" maxlength="13" class="w-full pl-8 pr-3.5 py-2 text-xs font-mono font-medium rounded-xl border border-slate-200 bg-white dark:bg-white/5 dark:border-white/15 dark:text-white focus:border-emerald-600 focus:outline-none" placeholder="09XXXXXXXXX">
                    </div>
                    <p class="text-[0.68rem] text-slate-400 mt-1">
                        Must be an 11-digit Philippine mobile number starting with <strong class="text-emerald-700 dark:text-emerald-400">09</strong> (e.g. 09123456789).
                    </p>
                </div>

                <!-- Message Textarea -->
                <div>
                    <label for="sendReschedMessage" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                        Rescheduling &amp; 50% Refund Message Preview / Content:
                    </label>
                    <textarea id="sendReschedMessage" rows="9" class="w-full p-3 text-xs rounded-xl border border-slate-200 bg-white dark:bg-white/5 dark:border-white/15 dark:text-white focus:border-emerald-600 focus:outline-none leading-relaxed font-sans"></textarea>
                    <p class="text-[0.68rem] text-slate-400 mt-1">
                        The secure link placeholder <code class="bg-slate-100 dark:bg-white/10 px-1 py-0.5 rounded text-emerald-700 dark:text-emerald-400">{link}</code> will be replaced automatically with the guest's 24-hour single-use portal link.
                    </p>
                </div>

                <!-- Delivery notice callout -->
                <div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-800/40 text-xs text-emerald-900 dark:text-emerald-200 flex items-start gap-2.5">
                    <i class="bi bi-chat-text-fill text-emerald-600 text-sm shrink-0 mt-0.5"></i>
                    <div class="text-[0.72rem] leading-relaxed">
                        <strong>Official SMS Notification:</strong><br>
                        This notification will be delivered directly via PhilSMS gateway formatted with Hinaguan Nature Park's official reschedule notification, 24-hour portal link, and contact hotline.
                    </div>
                </div>

                <div id="sendReschedErrorAlert" class="hidden p-3 rounded-xl bg-red-50 text-red-700 text-xs border border-red-200"></div>
            </form>

            <div class="shrink-0 flex items-center justify-end gap-3 px-6 py-3.5 border-t border-[rgba(13,44,29,0.1)] dark:border-white/10 bg-slate-50 dark:bg-white/[0.02]">
                <button type="button" class="cursor-pointer rounded-xl border border-glass-border bg-white/80 dark:bg-white/10 px-4 py-2 text-xs font-semibold text-hp-text hover:bg-white dark:hover:bg-white/15" data-close-request-resched-modal="true">
                    Cancel
                </button>
                <button type="button" id="submitSendReschedBtn" class="cursor-pointer rounded-xl border-0 bg-hp-green hover:bg-hp-green-dark px-5 py-2 text-xs font-bold text-white transition-all shadow-sm flex items-center gap-1.5 active:scale-[0.98]">
                    <i class="bi bi-send-fill text-xs"></i>
                    <span>Send Reschedule SMS</span>
                </button>
            </div>
        </div>
    </div>

    <!-- DECLINE RESCHEDULE REASON MODAL -->
    <div class="guest-modal fixed inset-0 z-[1400] hidden items-center justify-center is-open:flex" style="z-index: 1400 !important;" id="declineReschedModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/80 backdrop-blur-xs" data-close-decline-resched-modal="true"></div>
        <div class="guest-modal__content relative z-[1] w-full max-w-[420px] rounded-3xl bg-white dark:bg-[#1a1e1c] border border-glass-border shadow-2xl p-6 text-center mx-3 my-auto" role="dialog" aria-modal="true" aria-labelledby="declineReschedTitle">
            <div class="w-12 h-12 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center mx-auto mb-3 text-xl">
                <i class="bi bi-x-octagon"></i>
            </div>
            <h4 id="declineReschedTitle" class="font-display font-bold text-lg text-slate-900 dark:text-white mb-1">Decline Reschedule Request</h4>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-4 leading-relaxed">
                Are you sure you want to decline this reschedule request? An SMS notification will be sent to the guest.
            </p>
            <div class="text-left mb-4">
                <label for="declineReschedReason" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Optional Reason / Note:</label>
                <textarea id="declineReschedReason" rows="2" class="w-full p-2.5 text-xs rounded-xl border border-slate-200 bg-white dark:bg-white/5 dark:border-white/15 dark:text-white focus:border-rose-500 focus:outline-none" placeholder="e.g. Park fully booked on chosen date"></textarea>
            </div>
            <input type="hidden" id="declineReschedRequestId" value="">
            <div class="flex items-center justify-center gap-3">
                <button type="button" class="cursor-pointer px-4 py-2 rounded-xl border border-slate-200 text-slate-700 dark:text-slate-300 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-white/10" data-close-decline-resched-modal="true">Cancel</button>
                <button type="button" id="confirmDeclineReschedBtn" class="cursor-pointer px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition-all shadow-sm">Yes, Decline</button>
            </div>
        </div>
    </div>

    <!-- PROCESS 50% REFUND MODAL -->
    <div class="guest-modal fixed inset-0 z-[1450] hidden items-center justify-center is-open:flex" style="z-index: 1450 !important;" id="processRefundModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/80 backdrop-blur-xs" data-close-process-refund-modal="true"></div>
        <div class="guest-modal__content relative z-[1] w-full max-w-[500px] rounded-3xl bg-white dark:bg-[#1a1e1c] border border-glass-border shadow-2xl p-6 text-left mx-3 my-auto" role="dialog" aria-modal="true" aria-labelledby="processRefundTitle">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-white/10 mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-2xl bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 flex items-center justify-center text-lg">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div>
                        <h4 id="processRefundTitle" class="font-display font-bold text-base sm:text-lg text-slate-900 dark:text-white m-0">Confirm 50% Refund Sent</h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Manual GCash / E-Wallet Refund Disbursement</p>
                    </div>
                </div>
                <button type="button" class="cursor-pointer w-8 h-8 rounded-full border border-gray-300/80 bg-white/80 hover:bg-red-50 hover:border-red-300 text-gray-500 hover:text-red-600 dark:border-white/15 dark:bg-white/10 dark:text-gray-300 flex items-center justify-center transition-all shadow-xs" data-close-process-refund-modal="true">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            <!-- Refund Info Card -->
            <div class="p-4 rounded-2xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/40 text-xs mb-4 space-y-2">
                <div class="flex items-center justify-between pb-2 border-b border-amber-200/60 dark:border-amber-800/40">
                    <span class="text-slate-600 dark:text-slate-400 font-medium">Main Guest:</span>
                    <span class="font-bold text-slate-900 dark:text-white" id="refundModalBookerName">—</span>
                </div>
                <div class="flex items-center justify-between pb-2 border-b border-amber-200/60 dark:border-amber-800/40">
                    <span class="text-slate-600 dark:text-slate-400 font-medium">Reservation ID:</span>
                    <span class="font-mono font-bold text-emerald-800 dark:text-emerald-400" id="refundModalResId">#0</span>
                </div>
                <div class="flex items-center justify-between py-1">
                    <span class="text-amber-950 dark:text-amber-300 font-bold uppercase text-[0.7rem]">50% Refund Amount to Send:</span>
                    <span class="font-display font-extrabold text-emerald-700 dark:text-emerald-400 text-lg" id="refundModalAmount">₱0.00</span>
                </div>
                <div class="pt-2 border-t border-amber-200/60 dark:border-amber-800/40">
                    <span class="text-slate-600 dark:text-slate-400 font-medium block mb-1">Recipient Account:</span>
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-white/80 dark:bg-white/5 border border-amber-200/60 dark:border-white/10">
                        <div class="min-w-0">
                            <span class="font-bold text-slate-900 dark:text-white text-xs block" id="refundModalAccountName">—</span>
                            <span class="text-slate-500 font-mono text-[0.72rem]" id="refundModalProviderAndNumber">GCash &middot; 09XXXXXXXXX</span>
                        </div>
                        <button type="button" id="copyRefundNumberBtn" class="cursor-pointer px-2.5 py-1 rounded-lg border border-slate-200 hover:border-emerald-600 bg-white hover:bg-emerald-50 text-slate-700 hover:text-emerald-800 text-[0.68rem] font-bold flex items-center gap-1 transition-colors">
                            <i class="bi bi-clipboard"></i>
                            <span id="copyRefundNumberBtnText">Copy</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Reference Number & Notes Form -->
            <form id="processRefundForm" class="space-y-3">
                <input type="hidden" id="processRefundRequestId" value="">

                <div>
                    <label for="refundRefNumber" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                        GCash / E-Wallet Reference Number:
                    </label>
                    <input type="text" id="refundRefNumber" class="w-full px-3 py-2 text-xs font-mono font-bold rounded-xl border border-slate-200 dark:border-white/15 dark:bg-white/5 dark:text-white focus:border-emerald-600 focus:outline-none" placeholder="e.g. 1002 9384 8123">
                    <p class="text-[0.68rem] text-slate-400 mt-1">Found on the GCash transaction receipt screenshot.</p>
                </div>

                <div>
                    <label for="refundStaffNotes" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                        Staff Remarks / Notes (Optional):
                    </label>
                    <input type="text" id="refundStaffNotes" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 dark:border-white/15 dark:bg-white/5 dark:text-white focus:border-emerald-600 focus:outline-none" placeholder="e.g. Sent via Front Desk GCash terminal">
                </div>

                <div class="pt-2">
                    <label class="flex items-start gap-2.5 cursor-pointer text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                        <input type="checkbox" id="confirmRefundTransferCheck" required class="mt-0.5 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                        <span>
                            I confirm that I have <strong>manually sent the 50% refund</strong> to the guest's GCash account.
                        </span>
                    </label>
                </div>
            </form>

            <div class="flex items-center justify-end gap-2.5 mt-5 pt-4 border-t border-slate-100 dark:border-white/10">
                <button type="button" class="cursor-pointer px-4 py-2 rounded-xl border border-slate-200 text-slate-700 dark:text-slate-300 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-white/10" data-close-process-refund-modal="true">
                    Cancel
                </button>
                <button type="button" id="confirmProcessRefundBtn" class="cursor-pointer px-5 py-2 rounded-xl bg-hp-green hover:bg-hp-green-dark active:scale-95 text-white text-xs font-bold transition-all shadow-sm flex items-center gap-1.5">
                    <i class="bi bi-check2-circle text-xs"></i>
                    <span>Confirm Refund Sent</span>
                </button>
            </div>
        </div>
    </div>

    <!-- CHOOSE AMENITIES MODAL (WALK-IN STYLE) -->
    <div class="guest-modal guest-modal--compact fixed inset-0 z-[1060] hidden items-center justify-center is-open:flex" style="z-index: 1060 !important;" id="checkInAmenityPickerModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/55 dark:bg-black/75" data-close-checkin-amenity-picker="true"></div>
        <div class="guest-modal__content guest-modal__content--wide relative z-[1] w-full max-w-[820px] max-h-[min(90vh,820px)] flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-white/10 dark:bg-[#1a1d1b]" role="dialog" aria-modal="true" aria-labelledby="checkInAmenityPickerTitle">
            <div class="mb-3 shrink-0 flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3 dark:border-white/10">
                <div>
                    <h3 id="checkInAmenityPickerTitle" class="m-0 text-base font-bold text-slate-900 dark:text-white">Select Amenities</h3>
                    <p class="m-0 mt-0.5 text-xs text-slate-500 dark:text-slate-400">Select available cottages, rooms, or amenities to add.</p>
                </div>
                <div class="flex items-center gap-2">
                    <div class="rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-200" id="checkInAmenityPickerStayBadge">
                        Stay Schedule
                    </div>
                    <button type="button" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10 dark:hover:text-slate-200" data-close-checkin-amenity-picker="true" aria-label="Close amenity picker">
                        <i class="bi bi-x-lg text-xs"></i>
                    </button>
                </div>
            </div>

            <!-- Filter Controls -->
            <div class="mb-3 shrink-0 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 p-2 dark:border-white/10 dark:bg-white/[0.03]">
                <div class="flex flex-wrap items-center gap-1.5" id="checkInAmenityStatusFilters" role="tablist">
                    <button type="button" class="checkin-amenity-filter-pill is-active cursor-pointer rounded-md px-2.5 py-1 text-xs font-semibold transition-colors bg-[#155e3c] text-white" data-picker-status="available">
                        <span>Available</span>
                        <span class="ms-1 rounded bg-white/20 px-1.5 py-0.2 text-[10px]" id="checkInCountAvailable">0</span>
                    </button>
                    <button type="button" class="checkin-amenity-filter-pill cursor-pointer rounded-md px-2.5 py-1 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-200/70 dark:text-slate-300 dark:hover:bg-white/10" data-picker-status="occupied">
                        <span>Occupied</span>
                        <span class="ms-1 rounded bg-red-100 text-red-700 dark:bg-red-950/40 dark:text-red-300 px-1.5 py-0.2 text-[10px]" id="checkInCountOccupied">0</span>
                    </button>
                    <button type="button" class="checkin-amenity-filter-pill cursor-pointer rounded-md px-2.5 py-1 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-200/70 dark:text-slate-300 dark:hover:bg-white/10" data-picker-status="reserved">
                        <span>Reserved</span>
                        <span class="ms-1 rounded bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300 px-1.5 py-0.2 text-[10px]" id="checkInCountReserved">0</span>
                    </button>
                    <button type="button" class="checkin-amenity-filter-pill cursor-pointer rounded-md px-2.5 py-1 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-200/70 dark:text-slate-300 dark:hover:bg-white/10" data-picker-status="all">
                        <span>All</span>
                        <span class="ms-1 rounded bg-slate-200 px-1.5 py-0.2 text-[10px] dark:bg-white/20" id="checkInCountAll">0</span>
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <label for="checkInAmenityCategorySelect" class="text-xs font-semibold text-slate-500 shrink-0">Category:</label>
                    <select id="checkInAmenityCategorySelect" class="h-8 cursor-pointer rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
                        <option value="all">All Categories</option>
                    </select>
                </div>
            </div>

            <!-- Amenities Table Container -->
            <div class="flex-1 min-h-0 overflow-y-auto pr-1 space-y-4" id="checkInAmenityPickerContainer">
                <div class="flex items-center justify-center py-10 text-xs text-slate-500">
                    Checking amenity availability...
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="mt-3.5 shrink-0 flex items-center justify-between border-t border-slate-200 pt-3 dark:border-white/10">
                <div class="text-xs text-slate-500">
                    <span id="checkInAmenityPickerSummaryText">Showing available amenities</span>
                </div>
                <button type="button" class="h-9 cursor-pointer rounded-lg border-0 bg-[#155e3c] px-5 text-xs font-semibold text-white transition-colors hover:bg-[#114b30]" data-close-checkin-amenity-picker="true">Done</button>
            </div>
        </div>
    </div>

    <!-- CHECK IN RESERVATION MODAL (WALK-IN STYLE 3-TAB SIDEBAR LAYOUT) -->
    <div class="guest-modal guest-modal--add" id="checkInModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/55 dark:bg-black/75" data-close-check-in-modal="true"></div>
        <div class="guest-modal__content walkin-fixed-modal relative z-[1] w-full max-w-[1040px] h-[700px] max-h-[92vh] flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-white/10 dark:bg-[#1a1d1b]" role="dialog" aria-modal="true" aria-labelledby="checkInModalTitle">

            <!-- Modal Header -->
            <div class="guest-modal__header mb-3 shrink-0 flex items-center justify-between gap-3 border-b border-slate-200 pb-3 dark:border-white/10">
                <div class="flex items-center gap-2.5 flex-wrap">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 id="checkInModalTitle" class="m-0 text-base font-bold text-slate-900 dark:text-white">Check In Reservation</h3>
                            <span class="inline-flex items-center rounded-full border border-emerald-500/30 bg-emerald-500/10 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Online Reservation</span>
                        </div>
                        <p class="m-0 mt-0.5 text-xs text-slate-500 dark:text-slate-400">Review stay schedule, amenities, guests, and fees before completing check-in.</p>
                    </div>
                </div>
                <button type="button" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10 dark:hover:text-slate-200" data-close-check-in-modal="true" aria-label="Close check-in form">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            <form id="checkInForm" class="guest-form flex flex-col flex-1 min-h-0 overflow-hidden" action="#">
                <input type="hidden" name="check_in_guest_mode" value="with_primary">
                <input type="hidden" name="check_in_reservation_date" id="checkInReservationDate">
                <input type="hidden" name="check_in_end_date" id="checkInEndDate">
                <input type="hidden" name="check_in_start_slot" id="checkInStartSlot" value="Daytime">
                <input type="hidden" name="check_in_end_slot" id="checkInEndSlot" value="Daytime">

                <!-- Primary Guest Hidden Form Mirror Inputs -->
                <div id="checkInPrimaryGuestHiddenInputs" class="hidden" style="display: none !important;">
                    <input type="hidden" name="check_in_primary_guest[first_name]" id="checkInHiddenPrimaryFirstName">
                    <input type="hidden" name="check_in_primary_guest[middle_name]" id="checkInHiddenPrimaryMiddleName">
                    <input type="hidden" name="check_in_primary_guest[last_name]" id="checkInHiddenPrimaryLastName">
                    <input type="hidden" name="check_in_primary_guest[age]" id="checkInHiddenPrimaryAge">
                    <input type="hidden" name="check_in_primary_guest[gender]" id="checkInHiddenPrimaryGender">
                    <input type="hidden" name="check_in_primary_guest[is_foreigner]" id="checkInHiddenPrimaryIsForeigner" value="0">
                    <input type="hidden" name="check_in_primary_guest[phone]" id="checkInHiddenPrimaryPhone">
                    <input type="hidden" name="check_in_primary_guest[email]" id="checkInHiddenPrimaryEmail">
                    <input type="hidden" name="check_in_primary_guest[has_pool_access]" id="checkInHiddenPrimaryHasPool" value="0">
                    <input type="hidden" name="check_in_primary_guest[amenity_id]" id="checkInHiddenPrimaryAmenityId">
                </div>

                <!-- Master Top Bar (Walk-In Style) -->
                <div class="walkin-compact-topbar mb-3 shrink-0 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 dark:border-white/10 dark:bg-white/[0.03] relative z-20">
                    <div class="flex items-center gap-2 flex-wrap min-w-0">
                        <!-- 1. Stay Schedule -->
                        <div class="walkin-top-popover-group" tabindex="0">
                            <button type="button" class="walkin-pill-btn flex h-8 items-center gap-2 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors cursor-pointer hover:border-slate-400 dark:border-white/15 dark:bg-neutral-900 dark:text-slate-200" id="checkInRescheduleBtn">
                                <i class="bi bi-calendar3 text-xs text-emerald-700 dark:text-emerald-400"></i>
                                <span id="checkInScheduleSummaryText" class="font-semibold text-slate-800 dark:text-slate-100">Today — 1 Day</span>
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">Change</span>
                            </button>
                            <div class="walkin-top-popover p-3 rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#1f1f1f] shadow-xl min-w-[260px]">
                                <div class="mb-1 flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Stay Schedule</span>
                                    <span id="checkInStaySessionBadge" class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">Scheduled</span>
                                </div>
                                <div class="text-xs font-bold text-slate-900 dark:text-white" id="checkInStayCompactText">Scheduled Stay</div>
                                <div class="text-[11px] text-slate-500 mb-2" id="checkInScheduleDatesText">Check-in schedule</div>
                                <button type="button" class="w-full h-8 px-3 rounded-lg bg-[#155e3c] hover:bg-[#114b30] text-white text-xs font-semibold transition-colors cursor-pointer" onclick="document.getElementById('checkInRescheduleBtn')?.click()">
                                    Change Dates / Sessions
                                </button>
                            </div>
                        </div>

                        <!-- 2. Entrance Policy -->
                        <div class="walkin-top-popover-group" tabindex="0">
                            <div class="walkin-pill-btn flex h-8 items-center gap-2 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors cursor-pointer hover:border-slate-400 dark:border-white/15 dark:bg-neutral-900 dark:text-slate-200">
                                <i class="bi bi-ticket-perforated-fill text-xs text-amber-600 dark:text-amber-400"></i>
                                <span id="checkInEntranceCompactText" class="font-semibold text-slate-800 dark:text-slate-100">Entrance: Standard Rate</span>
                                <i class="bi bi-chevron-down text-[10px] text-slate-400 transition-transform"></i>
                            </div>
                            <div class="walkin-top-popover p-3 rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#1f1f1f] shadow-xl min-w-[280px]">
                                <label class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-400" for="checkInEntranceOption">Entrance Fee Policy</label>
                                <select name="entrance_option" id="checkInEntranceOption" class="h-8 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
                                    <option value="all_paid" selected>Standard Rate (Pay by Age)</option>
                                    <option value="all_free">Free Entrance (Promo • ₱0.00)</option>
                                </select>
                                <span class="hidden" id="checkInEntranceOptionHelp"></span>
                            </div>
                        </div>

                        <!-- 3. Pool Policy -->
                        <div class="walkin-top-popover-group" tabindex="0">
                            <div class="walkin-pill-btn flex h-8 items-center gap-2 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors cursor-pointer hover:border-slate-400 dark:border-white/15 dark:bg-neutral-900 dark:text-slate-200">
                                <i class="bi bi-water text-xs text-sky-600 dark:text-sky-400"></i>
                                <span id="checkInPoolCompactText" class="font-semibold text-slate-800 dark:text-slate-100">Pool: None</span>
                                <i class="bi bi-chevron-down text-[10px] text-slate-400 transition-transform"></i>
                            </div>
                            <div class="walkin-top-popover p-3 rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#1f1f1f] shadow-xl min-w-[280px]">
                                <label class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-400" for="checkInPoolOption">Pool Access Policy</label>
                                <select name="pool_option" id="checkInPoolOption" class="h-8 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
                                    <option value="no_pool" selected>No Pool (Default • ₱0.00)</option>
                                    <option value="specific">Specific (Selected Guests)</option>
                                    <option value="all_paid">All Paid (Standard Rate)</option>
                                    <option value="all_free">All Free (Promo • ₱0.00)</option>
                                </select>
                                <input type="hidden" name="check_in_include_pool" id="checkInIncludePoolLegacy" value="0">
                                <span class="hidden" id="checkInPoolOptionHelp"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Two-Column Body (Walk-In Style) -->
                <div class="walkin-modal-body flex-1 min-h-0 flex flex-row gap-5 items-stretch overflow-hidden">
                    <!-- Left Navigation Sidebar -->
                    <aside class="walkin-modal-sidebar shrink-0 w-48 lg:w-52 h-full overflow-hidden flex flex-col justify-between pr-4 border-r border-slate-200 dark:border-white/10 pb-1">
                        <div class="flex flex-col gap-1">
                            <!-- 1. Amenities -->
                            <button type="button" class="walkin-tab-btn is-active" data-checkin-target="checkInAmenitiesTab">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="walkin-tab-icon">
                                        <i class="bi bi-house-door"></i>
                                    </div>
                                    <div class="min-w-0 text-left">
                                        <div class="walkin-tab-title truncate">Amenities</div>
                                        <div class="walkin-tab-sub truncate">Cottages &amp; rooms</div>
                                    </div>
                                </div>
                                <span id="checkInSidebarAmenitiesBadge" class="walkin-tab-badge inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded text-[11px] font-bold shrink-0">0</span>
                            </button>

                            <!-- 2. Guests -->
                            <button type="button" class="walkin-tab-btn" data-checkin-target="checkInGuestsTab">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="walkin-tab-icon">
                                        <i class="bi bi-people"></i>
                                    </div>
                                    <div class="min-w-0 text-left">
                                        <div class="walkin-tab-title truncate">Guests</div>
                                        <div class="walkin-tab-sub truncate">Main &amp; companions</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <span id="checkInMainGuestStatus" class="walkin-status-indicator inline-flex items-center justify-center w-5 h-5 rounded border border-slate-300 dark:border-white/20 bg-slate-100 dark:bg-white/10 text-slate-400 text-[11px] font-semibold shrink-0" title="Main guest required"><i class="bi bi-person text-[11px]"></i></span>
                                    <span id="checkInSidebarCompanionsBadge" class="walkin-tab-badge inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded text-[11px] font-bold shrink-0">0</span>
                                </div>
                            </button>

                            <!-- 3. Fees & Summary -->
                            <button type="button" class="walkin-tab-btn" data-checkin-target="checkInFeesTab">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="walkin-tab-icon">
                                        <i class="bi bi-receipt"></i>
                                    </div>
                                    <div class="min-w-0 text-left">
                                        <div class="walkin-tab-title truncate">Fees &amp; Summary</div>
                                        <div class="walkin-tab-sub truncate">Totals &amp; checkout</div>
                                    </div>
                                </div>
                                <span id="checkInSidebarFeesBadge" class="walkin-tab-fees-badge inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-bold shrink-0">₱0.00</span>
                            </button>
                        </div>

                        <!-- Sidebar Bottom: Total + Submit -->
                        <div class="pt-3 border-t border-slate-200 dark:border-white/10 flex flex-col gap-2">
                            <div class="flex items-center justify-between px-0.5">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total to Pay</span>
                                <strong class="text-base font-bold text-slate-900 dark:text-white tracking-tight" id="checkInSidebarGrandTotalText">₱0.00</strong>
                            </div>
                            <button type="submit" class="w-full h-9 cursor-pointer rounded-lg border-0 bg-[#155e3c] px-3 text-xs font-semibold text-white transition-colors hover:bg-[#114b30] flex items-center justify-center gap-1.5" id="checkInSubmitBtn">
                                <i class="bi bi-check2-circle text-sm"></i>
                                <span>Check In Reservation</span>
                            </button>
                        </div>
                    </aside>

                    <!-- Right Content Pane -->
                    <div class="walkin-modal-content-area flex-1 min-w-0 h-full overflow-y-auto pr-1 flex flex-col justify-between" id="checkInScrollContent">

                        <!-- Pane 1: Amenities -->
                        <div class="checkin-tab-pane flex-1 flex flex-col justify-between" id="checkInAmenitiesTab">
                            <div class="flex-1">
                                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h4 class="m-0 text-sm font-bold text-slate-900 dark:text-white">Reserved Amenities</h4>
                                        <p class="m-0 text-xs text-slate-500 dark:text-slate-400">Review reserved amenities or add additional units.</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center rounded-full border border-emerald-500/20 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-300" id="checkInAmenitiesCountBadge">0 Booked</span>
                                        <button type="button" id="openCheckInAddAmenityModalBtn" class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border-0 bg-[#155e3c] px-3.5 text-xs font-semibold text-white transition-colors hover:bg-[#114b30]" title="Add another room, cottage, or amenity">
                                            <i class="bi bi-plus-lg text-xs"></i>
                                            <span>Add Amenity</span>
                                        </button>
                                    </div>
                                </div>
                                <div id="checkInAmenitiesContainer" class="selected-amenities-grid grid gap-2.5 max-h-[380px] overflow-y-auto pr-1"></div>
                            </div>
                            <div class="pt-3 mt-auto border-t border-slate-200 dark:border-white/10 flex items-center justify-end">
                                <button type="button" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10 cursor-pointer transition-colors" data-checkin-step-to="checkInGuestsTab">
                                    <span>Next: Guests</span>
                                    <i class="bi bi-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Pane 2: Guests (Walk-In Style: Main Guest Card + Companions) -->
                        <div class="checkin-tab-pane hidden flex-1 flex-col justify-between" id="checkInGuestsTab">
                            <div class="flex-1 overflow-y-auto pr-1">
                                <!-- SECTION A: Main Guest -->
                                <div class="mb-4">
                                    <div class="guest-form__section-header mb-2 flex items-center justify-between">
                                        <h4 class="m-0 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Main Guest (Primary Booker)</h4>
                                        <span id="checkInMainGuestReadyBadge" class="inline-flex items-center gap-1 rounded-full border border-emerald-500/30 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400">
                                            <i class="bi bi-check-circle-fill text-[10px]"></i>
                                            <span>Primary Guest</span>
                                        </span>
                                    </div>

                                    <!-- Clickable Main Guest Card -->
                                    <div id="checkInMainGuestCard" class="group relative cursor-pointer rounded-lg border border-slate-200 bg-slate-50/70 p-3.5 transition-colors hover:border-slate-300 dark:border-white/10 dark:bg-white/[0.02]" role="button" tabindex="0" title="Click to fill up main guest information">
                                        <!-- Empty State -->
                                        <div id="checkInMainGuestEmptyState" class="flex items-center justify-between gap-3">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:border-white/10 dark:bg-white/5">
                                                    <i class="bi bi-person-plus text-base"></i>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <span class="font-bold text-xs text-slate-900 dark:text-white">Main Guest</span>
                                                        <span class="inline-flex items-center rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 dark:border-white/15 dark:bg-white/10 dark:text-slate-300">Required</span>
                                                    </div>
                                                    <p class="m-0 text-xs text-slate-500 mt-0.5">Not complete yet — Click to fill up main guest information</p>
                                                </div>
                                            </div>
                                            <div class="shrink-0">
                                                <span class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition-colors group-hover:border-slate-400 dark:border-white/15 dark:bg-white/10 dark:text-slate-200">
                                                    <i class="bi bi-pencil-square text-xs"></i>
                                                    <span>Fill Details</span>
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Filled State -->
                                        <div id="checkInMainGuestFilledState" class="hidden items-center justify-between gap-3">
                                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#155e3c] text-white text-sm">
                                                    <i class="bi bi-person-check"></i>
                                                </div>
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <span id="checkInMainGuestCardName" class="font-bold text-xs text-slate-900 dark:text-white truncate"></span>
                                                        <span id="checkInMainGuestCardRateBadge" class="rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[11px] font-semibold text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-200">Adult Rate</span>
                                                        <span id="checkInMainGuestCardNationality" class="rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[11px] font-medium text-slate-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-300">Filipino</span>
                                                    </div>
                                                    <div class="flex items-center gap-3 text-xs text-slate-500 mt-0.5 flex-wrap">
                                                        <span id="checkInMainGuestCardDetails"></span>
                                                        <span id="checkInMainGuestCardContact" class="truncate"></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="shrink-0 flex items-center gap-2">
                                                <button type="button" class="inline-flex h-8 items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-white/10 dark:text-slate-200 transition-colors cursor-pointer" id="checkInEditMainGuestBtn">
                                                    <i class="bi bi-pencil-square"></i>
                                                    <span>Edit</span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="border-t border-slate-200 dark:border-white/10 my-3"></div>

                                <!-- SECTION B: Companions -->
                                <div id="checkInCompanionSection">
                                    <div class="guest-form__section-header mb-3 flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <h4 class="m-0 text-sm font-bold text-slate-900 dark:text-white">Companions</h4>
                                                <span id="checkInCompanionCountBadge" class="rounded border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:border-white/10 dark:bg-white/10 dark:text-slate-200">0 companions</span>
                                            </div>
                                            <p class="m-0 text-xs text-slate-500 dark:text-slate-400">Register additional guests individually or add groups.</p>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <button type="button" id="toggleCheckInCompanionFilterBtn" class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10 transition-colors" title="Toggle Search & Filters">
                                                <i class="bi bi-funnel text-xs"></i>
                                                <span>Filter &amp; Search</span>
                                            </button>
                                            <button type="button" class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border-0 bg-[#155e3c] px-3.5 text-xs font-semibold text-white transition-colors hover:bg-[#114b30]" id="checkInAddCompanionBtn">
                                                <i class="bi bi-person-plus text-xs"></i>
                                                <span>Add Companions</span>
                                            </button>
                                        </div>
                                    </div>

                                    <div id="checkInCompanionFilterToolbar" class="mb-3 hidden flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 p-2.5 dark:border-white/10 dark:bg-white/[0.03]">
                                        <div class="relative flex-1 min-w-[170px]">
                                            <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                                            <input type="text" id="checkInCompanionSearchInput" placeholder="Search companion..." class="h-8 w-full rounded-lg border border-slate-300 bg-white pl-8 pr-3 text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
                                        </div>
                                        <div class="w-auto min-w-[110px]">
                                            <select id="checkInCompanionFilterGender" class="h-8 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
                                                <option value="">All Genders</option>
                                                <option value="Male">Male</option>
                                                <option value="Female">Female</option>
                                            </select>
                                        </div>
                                        <div class="w-auto min-w-[125px]">
                                            <select id="checkInCompanionFilterAgeGroup" class="h-8 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
                                                <option value="">All Age Groups</option>
                                                <option value="0-12">Kids (0-12)</option>
                                                <option value="13-17">Teens (13-17)</option>
                                                <option value="18-59">Adults (18-59)</option>
                                                <option value="60+">Seniors (60+)</option>
                                            </select>
                                        </div>
                                        <button type="button" id="checkInCompanionFilterResetBtn" class="hidden h-8 items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-600 hover:text-red-600 dark:border-white/15 dark:bg-transparent dark:text-slate-300 transition-colors cursor-pointer">
                                            <i class="bi bi-x-circle"></i>
                                            <span>Reset</span>
                                        </button>
                                    </div>

                                    <div id="checkInCompanionList" class="guest-companion-list grid gap-2 max-h-[300px] overflow-y-auto overflow-x-hidden pr-1"></div>
                                    <div id="checkInCompanionHiddenFields"></div>
                                </div>
                            </div>

                            <div class="pt-3 mt-auto border-t border-slate-200 dark:border-white/10 flex items-center justify-between">
                                <button type="button" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10 cursor-pointer transition-colors" data-checkin-step-to="checkInAmenitiesTab">
                                    <i class="bi bi-arrow-left"></i>
                                    <span>Amenities</span>
                                </button>
                                <button type="button" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10 cursor-pointer transition-colors" data-checkin-step-to="checkInFeesTab">
                                    <span>Next: Fees &amp; Summary</span>
                                    <i class="bi bi-arrow-right"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Pane 3: Fees & Summary -->
                        <div class="checkin-tab-pane hidden flex-1 flex-col justify-between" id="checkInFeesTab">
                            <div class="flex-1 space-y-4 overflow-y-auto pr-1">
                                <div class="flex items-center justify-between border-b border-slate-200 pb-2.5 dark:border-white/10">
                                    <div>
                                        <h4 class="m-0 text-sm font-bold text-slate-900 dark:text-white">Fees &amp; Payment Summary</h4>
                                        <p class="m-0 text-xs text-slate-500 dark:text-slate-400">Consolidated breakdown of online balance and admission fees.</p>
                                    </div>
                                    <span id="checkInEffectivePeriodBadge" class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">—</span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="rounded-lg border border-slate-200 bg-white p-4 dark:border-white/10 dark:bg-[#202422]">
                                        <div class="text-xs font-bold text-slate-800 dark:text-white mb-2.5 flex items-center gap-1.5">
                                            <i class="bi bi-ticket-detailed text-emerald-700"></i> Entrance &amp; Pool Fees
                                        </div>
                                        <div class="flex flex-col gap-2 text-xs text-slate-500">
                                            <div class="flex justify-between">
                                                <span>Adults Entrance:</span>
                                                <strong class="text-slate-800 dark:text-gray-200" id="checkInAdultSummary">0 × ₱0.00</strong>
                                            </div>
                                            <div class="flex justify-between">
                                                <span>Children Entrance:</span>
                                                <strong class="text-slate-800 dark:text-gray-200" id="checkInChildSummary">0 × ₱0.00</strong>
                                            </div>
                                            <div class="flex justify-between">
                                                <span>Pool Fee:</span>
                                                <strong class="text-slate-800 dark:text-gray-200" id="checkInPoolSummary">₱0.00</strong>
                                            </div>
                                            <div class="flex justify-between border-t border-slate-200 dark:border-white/10 pt-2 font-bold">
                                                <span class="text-slate-800 dark:text-gray-100">Entrance Subtotal:</span>
                                                <strong class="text-emerald-700 dark:text-emerald-400" id="checkInEntranceTotal">₱0.00</strong>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="rounded-lg border border-slate-200 bg-white p-4 dark:border-white/10 dark:bg-[#202422] flex flex-col justify-between">
                                        <div>
                                            <div class="text-xs font-bold text-slate-800 dark:text-white mb-2.5 flex items-center gap-1.5">
                                                <i class="bi bi-shield-check text-emerald-700"></i> Online Booking &amp; Extras
                                            </div>
                                            <div class="flex flex-col gap-2 text-xs text-slate-500">
                                                <div class="flex justify-between">
                                                    <span>Booking Amount:</span>
                                                    <strong class="text-slate-800 dark:text-gray-200" id="checkInBookingTotalText">₱0.00</strong>
                                                </div>
                                                <div class="flex justify-between">
                                                    <span>Online Paid Deposit:</span>
                                                    <strong class="text-emerald-700 dark:text-emerald-400" id="checkInBookingPaidText">₱0.00</strong>
                                                </div>
                                                <div class="flex justify-between font-semibold">
                                                    <span>Remaining Balance:</span>
                                                    <strong class="text-amber-700 dark:text-amber-300" id="checkInReservationBalance">₱0.00</strong>
                                                </div>
                                                <div id="checkInExtraHeadCard" class="flex justify-between border-t border-slate-200 dark:border-white/10 pt-2">
                                                    <span>Extra Guest Fee:</span>
                                                    <strong class="text-amber-700 dark:text-amber-300" id="checkInExtraHeadTotal">₱0.00</strong>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50/70 p-4 dark:border-emerald-800/40 dark:bg-emerald-950/20">
                                    <div>
                                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Amount to Pay at Check-In</div>
                                        <div class="text-2xl font-bold text-emerald-800 dark:text-emerald-400" id="checkInGrandTotal">₱0.00</div>
                                    </div>
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-white px-3 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                                        <i class="bi bi-cash-stack"></i>
                                        <span>Consolidated Payment</span>
                                    </span>
                                </div>
                            </div>

                            <div class="pt-3 mt-auto border-t border-slate-200 dark:border-white/10 flex items-center justify-between">
                                <button type="button" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10 cursor-pointer transition-colors" data-checkin-step-to="checkInGuestsTab">
                                    <i class="bi bi-arrow-left"></i>
                                    <span>Back: Guests</span>
                                </button>
                                <button type="button" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10 cursor-pointer transition-colors" data-close-check-in-modal="true">
                                    <span>Cancel</span>
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Guest Modal for Online Reservation Check-In (Matches Walk-In Main Guest Modal) -->
    <div class="guest-modal guest-modal--add" id="checkInMainGuestModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/55 dark:bg-black/75" data-close-checkin-main-guest-modal="true"></div>
        <div class="guest-modal__content relative z-[1] w-full max-w-[600px] max-h-[88vh] flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-white/10 dark:bg-[#1a1d1b]" role="dialog" aria-modal="true" aria-labelledby="checkInMainGuestModalTitle">
            <div class="mb-3 shrink-0 flex items-center justify-between gap-3 border-b border-slate-200 pb-3 dark:border-white/10">
                <div>
                    <h3 id="checkInMainGuestModalTitle" class="m-0 text-base font-bold text-slate-900 dark:text-white">Main Guest Information</h3>
                    <p class="m-0 mt-0.5 text-xs text-slate-500 dark:text-slate-400">Verify or update primary booker contact and admission details.</p>
                </div>
                <button type="button" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10 dark:hover:text-slate-200" data-close-checkin-main-guest-modal="true" aria-label="Close main guest modal">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto pr-1 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div class="grid gap-1">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200" for="checkInMainFirstName">First name <span class="text-red-500">*</span></label>
                        <input type="text" id="checkInMainFirstName" placeholder="Enter first name" class="h-9 w-full rounded-lg border border-slate-300 bg-white dark:bg-[#232725] px-3 text-xs text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:text-[#f3f4f6]">
                    </div>
                    <div class="grid gap-1">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200" for="checkInMainMiddleName">Middle name <span class="text-slate-400 font-normal">(Optional)</span></label>
                        <input type="text" id="checkInMainMiddleName" placeholder="Optional" class="h-9 w-full rounded-lg border border-slate-300 bg-white dark:bg-[#232725] px-3 text-xs text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:text-[#f3f4f6]">
                    </div>
                    <div class="grid gap-1">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200" for="checkInMainLastName">Last name <span class="text-red-500">*</span></label>
                        <input type="text" id="checkInMainLastName" placeholder="Enter last name" class="h-9 w-full rounded-lg border border-slate-300 bg-white dark:bg-[#232725] px-3 text-xs text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:text-[#f3f4f6]">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div class="grid gap-1">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold text-slate-700 dark:text-slate-200" for="checkInMainAge">Age <span class="text-red-500">*</span></label>
                            <span id="checkInMainAgeBadge" class="hidden rounded px-1.5 py-0.5 text-[10px] font-bold text-emerald-700 bg-emerald-100 dark:bg-emerald-950/40 dark:text-emerald-300">Adult Rate</span>
                        </div>
                        <input type="number" id="checkInMainAge" min="0" placeholder="e.g. 25" class="h-9 w-full rounded-lg border border-slate-300 bg-white dark:bg-[#232725] px-3 text-xs text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:text-[#f3f4f6]">
                    </div>
                    <div class="grid gap-1">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200" for="checkInMainGender">Gender <span class="text-red-500">*</span></label>
                        <select id="checkInMainGender" class="h-9 w-full rounded-lg border border-slate-300 bg-white dark:bg-[#232725] px-3 text-xs text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:text-[#f3f4f6]">
                            <option value="" disabled selected>Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    <div class="grid gap-1">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200" for="checkInMainIsForeigner">Nationality <span class="text-red-500">*</span></label>
                        <select id="checkInMainIsForeigner" class="h-9 w-full rounded-lg border border-slate-300 bg-white dark:bg-[#232725] px-3 text-xs text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:text-[#f3f4f6]">
                            <option value="0" selected>Filipino</option>
                            <option value="1">Foreigner</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div class="grid gap-1">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200" for="checkInMainPhone">Phone Number</label>
                        <input type="text" id="checkInMainPhone" placeholder="09xxxxxxxxx" class="h-9 w-full rounded-lg border border-slate-300 bg-white dark:bg-[#232725] px-3 text-xs text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:text-[#f3f4f6]">
                    </div>
                    <div class="grid gap-1">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200" for="checkInMainEmail">Email Address</label>
                        <input type="email" id="checkInMainEmail" placeholder="example@email.com" class="h-9 w-full rounded-lg border border-slate-300 bg-white dark:bg-[#232725] px-3 text-xs text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:text-[#f3f4f6]">
                    </div>
                </div>

                <div class="hidden gap-1" id="checkInMainAmenityWrap">
                    <label class="text-xs font-semibold text-slate-700 dark:text-slate-200" for="checkInMainAmenity">Assign to Amenity</label>
                    <select id="checkInMainAmenity" class="h-9 w-full rounded-lg border border-slate-300 bg-white dark:bg-[#232725] px-3 text-xs font-semibold text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:text-[#f3f4f6]">
                        <option value="" selected>No amenity</option>
                    </select>
                </div>

                <div id="checkInMainPoolAccessRow" class="flex items-center justify-between rounded-lg border border-sky-200 bg-sky-50/70 p-2.5 dark:border-sky-500/30 dark:bg-sky-500/10">
                    <div class="flex items-center gap-2">
                        <i class="bi bi-water text-sky-600 dark:text-sky-400"></i>
                        <div>
                            <p class="m-0 text-xs font-bold text-sky-900 dark:text-sky-200">Main Guest Pool Access</p>
                            <p class="m-0 text-[11px] text-sky-700/80 dark:text-sky-300/80">Grant pool access pass for the primary guest</p>
                        </div>
                    </div>
                    <input type="checkbox" id="checkInPrimaryGuestHasPool" value="1" class="h-4 w-4 accent-[#155e3c] cursor-pointer">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                    <label class="flex items-start gap-2 rounded-lg border border-slate-200 bg-slate-50 p-2.5 cursor-pointer hover:bg-slate-100 dark:border-white/10 dark:bg-[#1f2421]">
                        <input type="checkbox" id="checkInAllowSms" name="allow_sms" value="1" checked class="mt-0.5 h-3.5 w-3.5 accent-[#155e3c] cursor-pointer shrink-0">
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Allow SMS Messages</span>
                    </label>
                    <label class="flex items-start gap-2 rounded-lg border border-slate-200 bg-slate-50 p-2.5 cursor-pointer hover:bg-slate-100 dark:border-white/10 dark:bg-[#1f2421]">
                        <input type="checkbox" id="checkInAllowEmail" name="allow_email" value="1" checked class="mt-0.5 h-3.5 w-3.5 accent-[#155e3c] cursor-pointer shrink-0">
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Allow Email Notifications</span>
                    </label>
                </div>

                <div id="checkInMainGuestModalError" class="hidden rounded-lg border border-red-300 bg-red-50 p-2.5 text-xs font-semibold text-red-600 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400">
                    Please fill up all required fields for the main guest (first name, last name, age, gender).
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-200 dark:border-white/10 flex items-center justify-end gap-2">
                <button type="button" class="h-9 px-4 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-transparent dark:text-slate-200 cursor-pointer" data-close-checkin-main-guest-modal="true">Close</button>
                <button type="button" id="saveCheckInMainGuestBtn" class="h-9 px-5 rounded-lg border-0 bg-[#155e3c] text-xs font-semibold text-white hover:bg-[#114b30] cursor-pointer">Save Main Guest</button>
            </div>
        </div>
    </div>

    <div class="guest-modal guest-modal--add fixed inset-0 z-[1000] hidden items-center justify-center is-open:flex" id="scanQrModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-scan-modal="true"></div>
        <div class="guest-modal__content guest-modal__content--wide relative z-[1] flex w-full max-w-[900px] max-h-[min(84vh,760px)] flex-row overflow-y-auto rounded-2xl bg-hp-cream p-6 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="scanQrModalTitle">
            <button type="button" class="guest-modal__close absolute right-3 top-3 cursor-pointer border-0 bg-transparent text-2xl text-hp-text" data-close-scan-modal="true" aria-label="Close QR scanner">&times;</button>
            <div class="flex flex-1 flex-col justify-center p-6">
                <h3 id="scanQrModalTitle" class="guest-modal__title m-0 mb-4 font-display text-xl text-hp-text">Scan Reservation QR</h3>
                <p class="scan-modal__hint mb-3 text-sm leading-relaxed text-hp-text">Allow camera access and hold the reservation QR code in front of the lens.</p>
                <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-emerald-500/25 bg-emerald-500/10 p-3 text-xs text-emerald-900 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-200">
                    <i class="bi bi-upc-scan text-base shrink-0 text-emerald-600 dark:text-emerald-400 mt-0.5"></i>
                    <div>
                        <span class="font-bold">Using a handheld USB / Wireless scanner?</span>
                        <p class="mt-0.5 mb-0 text-[0.8rem] opacity-90">No need to use the camera! Handheld QR scanners work anywhere across all staff pages. Just aim and scan!</p>
                    </div>
                </div>
                <label class="guest-form__field mb-4 grid gap-1.5">
                    <span class="mb-1 block text-sm font-semibold text-hp-text">Camera</span>
                    <select id="qrCameraSelect" class="w-full rounded-xl border border-hp-green-dark bg-white px-3.5 py-3 text-black"></select>
                </label>
                <div class="scan-modal__status mb-6 rounded-lg bg-[rgba(26,58,31,0.1)] px-3 py-2 text-sm font-semibold text-hp-green" id="qrScannerStatus">Ready to scan</div>
                <div class="guest-form__actions mt-auto flex flex-col gap-3">
                    <button type="button" class="guest-form__button cursor-pointer rounded-lg border-0 bg-hp-green-dark px-4 py-3 font-medium text-white" id="stopQrBtn">Stop Scanner</button>
                </div>
            </div>
            <div class="flex flex-1 items-center justify-center bg-black/5 p-6 dark:bg-black/20">
                <div id="qrScanner" class="scan-modal__scanner h-[300px] w-full max-w-[400px] overflow-hidden rounded-xl bg-black"></div>
            </div>
        </div>
    </div>

    <!-- UNIFIED TWO-COLUMN COMPANION MODAL (WALK-IN STYLE) -->
    <div class="guest-modal guest-modal--wide fixed inset-0 z-[1060] hidden items-center justify-center is-open:flex" style="z-index: 1060 !important;" id="checkInCompanionModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/55 dark:bg-black/75" data-close-check-in-companion-modal="true"></div>
        <div class="guest-modal__content guest-modal__content--companion-unified relative z-[1] w-full max-h-[min(92vh,780px)] flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-white/10 dark:bg-[#1a1d1b] !w-[min(920px,96vw)] !max-w-[920px]" style="width: min(920px, 96vw) !important; max-width: 920px !important;" role="dialog" aria-modal="true" aria-labelledby="checkInCompanionModalTitle">
            <div class="mb-3 shrink-0 flex items-center justify-between border-b border-slate-200 pb-3 dark:border-white/10">
                <div>
                    <h3 id="checkInCompanionModalTitle" class="m-0 text-base font-bold text-slate-900 dark:text-white">Add Companions</h3>
                    <p class="m-0 mt-0.5 text-xs text-slate-500 dark:text-slate-400">Add companions by group and review the list before applying to check-in.</p>
                </div>
                <button type="button" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10 dark:hover:text-slate-200" data-close-check-in-companion-modal="true" aria-label="Close modal">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto min-h-0 pr-1 grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5 items-start check-in-companion-layout [scrollbar-width:thin]">
                <!-- LEFT SIDE: COMPANION CREATOR FORMS (Col 1) -->
                <div class="min-w-0 w-full flex flex-col gap-3 check-in-companion-column">

                    <!-- SINGLE COMPANION FORM -->
                    <form id="checkInCompanionForm" class="guest-form--tab-content hidden flex-col gap-3" data-checkin-companion-content="single" action="#" aria-hidden="true">
                        <div class="rounded-2xl border border-glass-border bg-glass/60 dark:bg-white/5 p-4 flex flex-col gap-3">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 !mb-0">
                                <div class="guest-form__field-group grid gap-1 !mb-0">
                                    <label class="guest-form__label text-xs font-semibold text-hp-text">First Name <span class="text-red-500">*</span></label>
                                    <input type="text" name="first_name" required placeholder="First name" class="guest-form__input w-full rounded-xl border border-glass-border bg-glass px-3 py-2 text-xs text-hp-text transition-colors focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
                                </div>
                                <div class="guest-form__field-group grid gap-1 !mb-0">
                                    <label class="guest-form__label text-xs font-semibold text-hp-text">Middle Name</label>
                                    <input type="text" name="middle_name" placeholder="Middle name" class="guest-form__input w-full rounded-xl border border-glass-border bg-glass px-3 py-2 text-xs text-hp-text transition-colors focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
                                </div>
                                <div class="guest-form__field-group grid gap-1 !mb-0">
                                    <label class="guest-form__label text-xs font-semibold text-hp-text">Last Name <span class="text-red-500">*</span></label>
                                    <input type="text" name="last_name" required placeholder="Last name" class="guest-form__input w-full rounded-xl border border-glass-border bg-glass px-3 py-2 text-xs text-hp-text transition-colors focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 !mb-0">
                                <div class="guest-form__field-group grid gap-1 !mb-0">
                                    <label class="guest-form__label text-xs font-semibold text-hp-text">Age <span class="text-red-500">*</span></label>
                                    <input type="number" name="age" min="0" max="130" required placeholder="Age" class="guest-form__input w-full rounded-xl border border-glass-border bg-glass px-3 py-2 text-xs text-hp-text transition-colors focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
                                </div>
                                <div class="guest-form__field-group grid gap-1 !mb-0">
                                    <label class="guest-form__label text-xs font-semibold text-hp-text">Gender <span class="text-red-500">*</span></label>
                                    <select name="gender" required class="guest-form__select w-full rounded-xl border border-glass-border bg-glass px-3 py-2 text-xs font-semibold text-hp-text transition-colors focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
                                        <option value="Male" selected>Male</option>
                                        <option value="Female">Female</option>
                                    </select>
                                </div>
                                <div class="guest-form__field-group grid gap-1 !mb-0">
                                    <label class="guest-form__label text-xs font-semibold text-hp-text">Nationality <span class="text-red-500">*</span></label>
                                    <select name="is_foreigner" class="guest-form__select w-full rounded-xl border border-glass-border bg-glass px-3 py-2 text-xs font-semibold text-hp-text transition-colors focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
                                        <option value="0" selected>Filipino</option>
                                        <option value="1">Foreigner</option>
                                    </select>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 !mb-0">
                                <div class="guest-form__field-group grid gap-1 !mb-0">
                                    <label class="guest-form__label text-xs font-semibold text-hp-text">Phone</label>
                                    <input type="text" name="phone" placeholder="Optional phone" class="guest-form__input w-full rounded-xl border border-glass-border bg-glass px-3 py-2 text-xs text-hp-text transition-colors focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
                                </div>
                                <div class="guest-form__field-group grid gap-1 !mb-0">
                                    <label class="guest-form__label text-xs font-semibold text-hp-text">Email</label>
                                    <input type="email" name="email" placeholder="Optional email" class="guest-form__input w-full rounded-xl border border-glass-border bg-glass px-3 py-2 text-xs text-hp-text transition-colors focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
                                </div>
                            </div>
                            <div class="guest-form__field-group hidden flex-col gap-1 w-full !mb-0" id="checkInCompanionAmenityWrap">
                                <label class="guest-form__label text-xs font-semibold text-hp-text">Assign to Amenity</label>
                                <select name="amenity_id" id="checkInCompanionAmenity" class="guest-form__select w-full rounded-xl border border-glass-border bg-glass px-3 py-2 text-xs font-semibold text-hp-text transition-colors focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
                                    <option value="" selected>No amenity</option>
                                </select>
                                <div id="checkInCompanionAmenityBenefitBadge" class="hidden mt-1 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-2 py-1 text-[0.72rem] font-semibold text-emerald-800 dark:text-emerald-300 items-center gap-1.5">
                                    <i class="bi bi-gift-fill text-emerald-600 dark:text-emerald-400 text-xs shrink-0"></i>
                                    <span id="checkInCompanionAmenityBenefitText">Includes Free Entrance & Free Pool Access</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between rounded-xl border border-sky-500/30 bg-sky-500/5 p-2.5 dark:border-sky-500/20 !mb-0" id="checkInCompanionPoolWrap">
                                <div class="flex items-center gap-2 min-w-0">
                                    <i class="bi bi-water text-base text-sky-600 dark:text-sky-400 shrink-0"></i>
                                    <div class="min-w-0">
                                        <p class="m-0 text-xs font-bold text-sky-900 dark:text-sky-200 truncate">Pool Pass</p>
                                        <p class="m-0 text-[0.68rem] text-hp-text-muted truncate" id="checkInCompanionPoolSubtext">Grant pool access</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span id="checkInCompanionPoolBenefitBadge" class="hidden text-[0.68rem] font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-500/15 border border-emerald-500/30 px-2 py-0.5 rounded-md">Free Benefit</span>
                                    <label class="relative inline-flex cursor-pointer items-center shrink-0">
                                        <input type="checkbox" name="has_pool_access" id="checkInCompanionHasPool" value="1" class="h-4 w-4 accent-hp-green rounded cursor-pointer">
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="guest-form__actions flex flex-wrap justify-end pt-1 !mt-1 !border-t-0">
                            <button type="submit" class="guest-form__button inline-flex items-center gap-2 cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2.5 text-xs font-bold text-white transition-all duration-200 hover:bg-hp-green-dark shadow-sm active:scale-[0.98]">
                                <i class="bi bi-person-plus-fill"></i>
                                <span>Add Single Companion</span>
                            </button>
                        </div>
                    </form>

                    <!-- BULK COMPANIONS FORM -->
                    <form id="checkInBulkCompanionForm" class="guest-form--tab-content guest-form--tab-content--active flex flex-col gap-3" data-checkin-companion-content="bulk" action="#">
                        <div class="rounded-2xl border border-glass-border bg-glass/60 dark:bg-white/5 p-4 flex flex-col gap-3">
                            <!-- Row 1: Gender & Nationality -->
                            <div class="grid grid-cols-2 gap-3 !mb-0">
                                <div class="guest-form__field-group grid gap-1 !mb-0">
                                    <label class="guest-form__label text-xs font-semibold text-hp-text">Gender</label>
                                    <div class="flex overflow-hidden rounded-xl border border-glass-border bg-glass h-10">
                                        <label class="flex-1 text-center cursor-pointer flex items-center justify-center">
                                            <input type="radio" name="gender" value="Male" checked class="peer sr-only">
                                            <span class="w-full h-full flex items-center justify-center py-2 text-xs font-semibold transition-colors peer-checked:bg-hp-green peer-checked:text-white border-r border-glass-border">Male</span>
                                        </label>
                                        <label class="flex-1 text-center cursor-pointer flex items-center justify-center">
                                            <input type="radio" name="gender" value="Female" class="peer sr-only">
                                            <span class="w-full h-full flex items-center justify-center py-2 text-xs font-semibold transition-colors peer-checked:bg-hp-green peer-checked:text-white">Female</span>
                                        </label>
                                    </div>
                                </div>
                                <div class="guest-form__field-group grid gap-1 !mb-0">
                                    <label class="guest-form__label text-xs font-semibold text-hp-text">Nationality</label>
                                    <div class="flex overflow-hidden rounded-xl border border-glass-border bg-glass h-10">
                                        <label class="flex-1 text-center cursor-pointer flex items-center justify-center">
                                            <input type="radio" name="is_foreigner" value="0" checked class="peer sr-only">
                                            <span class="w-full h-full flex items-center justify-center py-2 text-xs font-semibold transition-colors peer-checked:bg-hp-green peer-checked:text-white border-r border-glass-border">Filipino</span>
                                        </label>
                                        <label class="flex-1 text-center cursor-pointer flex items-center justify-center">
                                            <input type="radio" name="is_foreigner" value="1" class="peer sr-only">
                                            <span class="w-full h-full flex items-center justify-center py-2 text-xs font-semibold transition-colors peer-checked:bg-hp-green peer-checked:text-white">Foreigner</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Row 2: Age Group & Group Quantity -->
                            <div class="grid grid-cols-2 gap-3 !mb-0">
                                <div class="guest-form__field-group grid gap-1 !mb-0">
                                    <label class="guest-form__label text-xs font-semibold text-hp-text">Age Group</label>
                                    <div class="grid grid-cols-2 overflow-hidden rounded-xl border border-glass-border bg-glass text-center h-[68px]">
                                        <label class="cursor-pointer border-b border-r border-glass-border flex items-center justify-center">
                                            <input type="radio" name="age_group" value="0-12" class="peer sr-only">
                                            <span class="w-full h-full flex items-center justify-center py-1 text-xs font-semibold transition-colors peer-checked:bg-hp-green peer-checked:text-white">Kids (0-12)</span>
                                        </label>
                                        <label class="cursor-pointer border-b border-glass-border flex items-center justify-center">
                                            <input type="radio" name="age_group" value="13-17" class="peer sr-only">
                                            <span class="w-full h-full flex items-center justify-center py-1 text-xs font-semibold transition-colors peer-checked:bg-hp-green peer-checked:text-white">Teens (13-17)</span>
                                        </label>
                                        <label class="cursor-pointer border-r border-glass-border flex items-center justify-center">
                                            <input type="radio" name="age_group" value="18-59" checked class="peer sr-only">
                                            <span class="w-full h-full flex items-center justify-center py-1 text-xs font-semibold transition-colors peer-checked:bg-hp-green peer-checked:text-white">Adults (18-59)</span>
                                        </label>
                                        <label class="cursor-pointer flex items-center justify-center">
                                            <input type="radio" name="age_group" value="60+" class="peer sr-only">
                                            <span class="w-full h-full flex items-center justify-center py-1 text-xs font-semibold transition-colors peer-checked:bg-hp-green peer-checked:text-white">Seniors (60+)</span>
                                        </label>
                                    </div>
                                </div>

                                <div class="guest-form__field-group grid gap-1 !mb-0">
                                    <label class="guest-form__label text-xs font-semibold text-hp-text">Group Quantity</label>
                                    <div class="flex items-center gap-1.5 rounded-xl border border-glass-border bg-glass p-1.5 h-[68px]">
                                        <button type="button" id="checkInBulkQtyMinusBtn" class="flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-lg border-0 bg-black/5 dark:bg-white/10 text-base font-extrabold text-hp-text transition-colors hover:bg-black/10 active:scale-95">−</button>
                                        <input type="number" name="quantity" id="checkInBulkCompanionQuantity" value="1" min="1" max="500" class="no-spinners m-0 w-full flex-1 border-0 bg-transparent text-center font-display text-lg font-bold text-hp-green-dark dark:text-hp-green focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                                        <button type="button" id="checkInBulkQtyPlusBtn" class="flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-lg border-0 bg-black/5 dark:bg-white/10 text-base font-extrabold text-hp-text transition-colors hover:bg-black/10 active:scale-95">+</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Row 3: Assign to Amenity -->
                            <div class="guest-form__field-group hidden flex-col gap-1 w-full !mb-0" id="checkInBulkCompanionAmenityWrap">
                                <label class="guest-form__label text-xs font-semibold text-hp-text" for="checkInBulkCompanionAmenity">Assign to Amenity</label>
                                <select name="amenity_id" id="checkInBulkCompanionAmenity" class="guest-form__select w-full rounded-xl border border-glass-border bg-glass px-3 py-2 text-xs font-semibold text-hp-text transition-colors focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
                                    <option value="" selected>No amenity</option>
                                </select>
                                <div id="checkInBulkCompanionAmenityBenefitBadge" class="hidden mt-1 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-2 py-1 text-[0.72rem] font-semibold text-emerald-800 dark:text-emerald-300 items-center gap-1.5">
                                    <i class="bi bi-gift-fill text-emerald-600 dark:text-emerald-400 text-xs shrink-0"></i>
                                    <span id="checkInBulkCompanionAmenityBenefitText">Includes Free Entrance & Free Pool Access</span>
                                </div>
                            </div>

                            <!-- Row 4: Pool Access Checkbox Card -->
                            <div class="flex items-center justify-between rounded-xl border border-sky-500/30 bg-sky-500/5 p-2.5 dark:border-sky-500/20 w-full !mb-0" id="checkInBulkCompanionPoolWrap">
                                <div class="flex items-center gap-2 min-w-0">
                                    <i class="bi bi-water text-base text-sky-600 dark:text-sky-400 shrink-0"></i>
                                    <div class="min-w-0">
                                        <p class="m-0 text-xs font-bold text-sky-900 dark:text-sky-200 truncate">Pool Access Pass</p>
                                        <p class="m-0 text-[0.68rem] text-hp-text-muted truncate" id="checkInBulkCompanionPoolSubtext">Grant pool access for these companions</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span id="checkInBulkCompanionPoolBenefitBadge" class="hidden text-[0.68rem] font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-500/15 border border-emerald-500/30 px-2 py-0.5 rounded-md">Free Benefit</span>
                                    <label class="relative inline-flex cursor-pointer items-center shrink-0">
                                        <input type="checkbox" name="has_pool_access" id="checkInBulkCompanionHasPool" value="1" class="h-4 w-4 accent-hp-green rounded cursor-pointer">
                                    </label>
                                </div>
                                <input type="hidden" name="pool_access_quantity" id="checkInBulkPoolQuantity" value="0">
                            </div>
                        </div>
                        <!-- Row 5: Add Companions Submit Button -->
                        <div class="guest-form__actions flex flex-wrap justify-end pt-1 !mt-1 !border-t-0">
                            <button type="submit" class="guest-form__button inline-flex items-center gap-2 cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2.5 text-xs font-bold text-white transition-all duration-200 hover:bg-hp-green-dark shadow-sm active:scale-[0.98]">
                                <i class="bi bi-people-fill"></i>
                                <span>Add Companions</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- RIGHT SIDE: STAGED COMPANION PREVIEW (Col 2) -->
                <div class="min-w-0 w-full flex flex-col gap-3 check-in-companion-preview">
                    <div class="rounded-2xl border border-glass-border bg-hp-cream/70 dark:bg-white/5 p-3.5 sm:p-4 shadow-xs flex flex-col min-w-0 w-full" id="checkInModalCompanionPreviewSection">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-glass-border/40 pb-2.5">
                            <div class="flex items-center gap-2">
                                <i class="bi bi-person-lines-fill text-hp-green text-base"></i>
                                <h4 class="m-0 text-sm font-bold text-hp-text dark:text-[#f3f4f6]">Staged Companions</h4>
                            </div>
                            <div class="flex items-center gap-2">
                                <span id="checkInModalCompanionPreviewCountBadge" class="rounded-full bg-hp-green/15 px-2.5 py-0.5 text-xs font-bold text-hp-green">0 companions</span>
                                <button type="button" id="toggleCheckInModalCompanionFilterBtn" class="flex h-7 items-center gap-1.5 px-2.5 rounded-lg border border-glass-border bg-glass text-xs font-semibold text-hp-text hover:bg-glass-hover hover:border-glass-border-strong transition-colors cursor-pointer" title="Toggle Search & Filter">
                                    <i class="bi bi-funnel text-xs text-hp-green"></i>
                                    <span class="text-[0.72rem]">Filter</span>
                                </button>
                                <button type="button" id="checkInModalCompanionClearAllBtn" class="hidden text-xs font-semibold text-red-500 hover:text-red-700 transition-colors cursor-pointer">
                                    Clear
                                </button>
                            </div>
                        </div>

                        <!-- Modal Staged Search & Filter Toolbar (Default is hidden) -->
                        <div id="checkInModalCompanionFilterToolbar" class="mb-3 hidden flex-wrap items-center gap-1.5 rounded-xl border border-glass-border/70 bg-glass/70 p-2 transition-all animate-fade-in">
                            <!-- Search single companion by name -->
                            <div class="relative flex-1 min-w-[130px]">
                                <i class="bi bi-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[0.65rem] text-hp-text-muted/70"></i>
                                <input type="text" id="checkInModalCompanionSearchInput" placeholder="Search single name..." class="w-full rounded-lg border border-glass-border bg-glass py-1 pl-7 pr-2 text-[0.72rem] text-hp-text placeholder:text-hp-text-muted/60 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
                            </div>
                            
                            <!-- Filter bulk: Gender -->
                            <div class="w-auto min-w-[90px]">
                                <select id="checkInModalCompanionFilterGender" class="w-full rounded-lg border border-glass-border bg-glass px-2 py-1 text-[0.72rem] font-medium text-hp-text focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
                                    <option value="">Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>

                            <!-- Filter bulk: Age Group -->
                            <div class="w-auto min-w-[100px]">
                                <select id="checkInModalCompanionFilterAgeGroup" class="w-full rounded-lg border border-glass-border bg-glass px-2 py-1 text-[0.72rem] font-medium text-hp-text focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
                                    <option value="">Age Group</option>
                                    <option value="0-12">Kids (0-12)</option>
                                    <option value="13-17">Teens (13-17)</option>
                                    <option value="18-59">Adults (18-59)</option>
                                    <option value="60+">Seniors (60+)</option>
                                </select>
                            </div>

                            <button type="button" id="checkInModalCompanionFilterResetBtn" class="hidden items-center gap-1 rounded-lg border border-glass-border bg-glass px-2 py-1 text-[0.68rem] font-semibold text-hp-text-muted hover:text-red-500 hover:border-red-500/30 transition-colors cursor-pointer" title="Reset filters">
                                <i class="bi bi-x-circle"></i>
                            </button>
                        </div>

                        <!-- Scrollable Staged List Container -->
                        <div id="checkInModalCompanionPreviewList" class="grid gap-2 max-h-[440px] overflow-y-auto overflow-x-hidden min-w-0 w-full pr-1">
                            <!-- Populated dynamically via JS -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- MODAL FOOTER ACTIONS -->
            <div class="shrink-0 mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-glass-border/40 pt-3">
                <div class="text-xs font-medium text-hp-text-muted">
                    <span id="checkInModalCompanionFooterSummary">0 companions added so far</span>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <button type="button" class="guest-form__secondary cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2.5 text-xs font-semibold text-hp-text transition-all duration-200 hover:bg-glass-hover hover:border-glass-border-strong" data-close-check-in-companion-modal="true">Cancel</button>
                    <button type="button" id="checkInModalConfirmAllCompanionsBtn" class="inline-flex items-center gap-2 cursor-pointer rounded-xl border-0 bg-hp-green px-6 py-2.5 text-xs font-bold text-white transition-all duration-200 hover:bg-hp-green-dark shadow-md active:scale-[0.98]" data-close-check-in-companion-modal="true">
                        <i class="bi bi-check2-circle text-base"></i>
                        <span>Add All Companions Created</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Check-In Companion Group Edit Modal -->
    <div class="guest-modal hidden fixed inset-0 items-center justify-center is-open:flex" id="checkInCompanionGroupEditModal" aria-hidden="true" style="z-index: 1060;">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/80" data-close-checkin-group-edit-modal="true"></div>
        <div class="guest-modal__content relative z-[1] w-full max-w-[560px] !max-h-none !overflow-visible rounded-2xl bg-hp-cream p-5 sm:p-6 shadow-2xl dark:bg-[rgba(26,30,28,0.98)] border border-glass-border animate-fade-in" role="dialog" aria-modal="true" aria-labelledby="checkInGroupEditTitle">
            <button type="button" class="group absolute right-4 top-4 cursor-pointer w-8 h-8 rounded-full border border-gray-300/80 bg-white/80 hover:bg-red-50 hover:border-red-300 text-gray-500 hover:text-red-600 dark:border-white/15 dark:bg-white/10 dark:text-gray-300 dark:hover:bg-red-950/40 dark:hover:border-red-800/60 dark:hover:text-red-400 flex items-center justify-center transition-all duration-200 shadow-xs z-10" data-close-checkin-group-edit-modal="true" aria-label="Close modal">
                <i class="bi bi-x-lg text-xs font-bold transition-transform duration-200 group-hover:rotate-90"></i>
            </button>

            <!-- Modal Header -->
            <div class="mb-3 flex items-center gap-3 border-b border-glass-border/60 pb-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-hp-green/15 text-hp-green">
                    <i class="bi bi-people-fill text-lg"></i>
                </div>
                <div>
                    <h3 id="checkInGroupEditTitle" class="m-0 font-display text-base font-bold text-hp-text dark:text-[#f3f4f6]">Edit Companion Group</h3>
                    <p class="m-0 text-xs text-hp-text-muted">Adjust group size and access privileges</p>
                </div>
            </div>

            <!-- Demographics Badge -->
            <div class="mb-3 flex flex-wrap items-center gap-2">
                <span id="checkInGroupEditDemographicsBadge" class="inline-flex items-center gap-1.5 rounded-lg bg-hp-green/15 text-hp-green px-3 py-1 text-xs font-bold"></span>
                <span id="checkInGroupEditAmenityBadge" class="hidden inline-flex items-center gap-1.5 rounded-lg bg-amber-500/15 text-amber-800 dark:text-amber-300 border border-amber-500/30 px-2.5 py-1 text-xs font-bold"></span>
            </div>

            <form id="checkInGroupEditForm" class="grid gap-3" action="#">
                <input type="hidden" id="checkInGroupEditGroupIndex" value="-1">

                <!-- Row 1: Group Quantity (Inline Row) -->
                <div class="flex items-center justify-between gap-3 rounded-xl border border-glass-border bg-glass/60 dark:bg-white/5 px-3.5 py-2.5">
                    <div>
                        <label class="text-sm font-bold text-hp-text dark:text-[#f3f4f6] flex items-center gap-2 cursor-pointer m-0" for="checkInGroupEditQuantityInput">
                            <i class="bi bi-people text-hp-green text-base"></i> Group Quantity
                        </label>
                        <p class="m-0 text-xs text-hp-text-muted">Total number of guests in this group</p>
                    </div>
                    <div class="flex items-center gap-1 rounded-lg border border-glass-border bg-white/90 dark:bg-black/30 p-1 shadow-2xs">
                        <button type="button" id="checkInGroupEditQtyMinusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-black/5 dark:bg-white/10 text-base font-extrabold text-hp-text hover:bg-black/10 active:scale-95 transition-all" title="Decrease quantity">−</button>
                        <input type="number" id="checkInGroupEditQuantityInput" min="1" max="500" value="1" class="no-spinners m-0 w-14 border-0 bg-transparent text-center font-display text-base font-bold text-hp-green-dark dark:text-hp-green focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none" title="Type custom quantity">
                        <button type="button" id="checkInGroupEditQtyPlusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-black/5 dark:bg-white/10 text-base font-extrabold text-hp-text hover:bg-black/10 active:scale-95 transition-all" title="Increase quantity">+</button>
                    </div>
                </div>

                <!-- Row 2: Pool Access Passes -->
                <div class="grid grid-cols-1 gap-3" id="checkInGroupEditAccessRow">
                    <div class="rounded-xl border border-sky-500/30 bg-sky-500/5 dark:bg-sky-500/10 p-3 flex flex-col justify-between gap-2 transition-all" id="checkInGroupEditPoolWrap">
                        <div class="flex items-center justify-between gap-1.5">
                            <label class="text-xs font-bold text-sky-900 dark:text-sky-200 flex items-center gap-1.5 cursor-pointer m-0 truncate select-none" for="checkInGroupEditPoolInput">
                                <i class="bi bi-water text-sky-600 text-sm"></i> Pool Passes
                            </label>
                            <span class="text-xs font-bold text-sky-800 dark:text-sky-300 shrink-0" id="checkInGroupEditPoolHint">0 of 1</span>
                        </div>
                        <div class="flex items-center gap-1 rounded-lg border border-sky-500/20 bg-white/95 dark:bg-black/30 p-1 shadow-2xs">
                            <button type="button" id="checkInGroupEditPoolMinusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-black/5 dark:bg-white/10 text-sm font-extrabold text-sky-900 dark:text-sky-200 hover:bg-black/10 active:scale-95 transition-all" title="Decrease pool">−</button>
                            <input type="number" id="checkInGroupEditPoolInput" min="0" max="1" value="0" class="no-spinners m-0 w-full flex-1 border-0 bg-transparent text-center font-display text-sm font-bold text-sky-950 dark:text-sky-100 focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none" title="Type custom pool pass count">
                            <button type="button" id="checkInGroupEditPoolPlusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-black/5 dark:bg-white/10 text-sm font-extrabold text-sky-900 dark:text-sky-200 hover:bg-black/10 active:scale-95 transition-all">+</button>
                        </div>
                        <div class="flex items-center justify-end gap-1.5 pt-0.5">
                            <button type="button" id="checkInGroupEditPoolZeroBtn" class="cursor-pointer rounded-lg border border-sky-500/25 bg-white/80 dark:bg-white/10 px-2.5 py-1 text-xs font-bold text-sky-800 dark:text-sky-300 hover:bg-sky-500/20 active:scale-95 transition-all">None (0)</button>
                            <button type="button" id="checkInGroupEditPoolAllBtn" class="cursor-pointer rounded-lg border border-sky-500/25 bg-white/80 dark:bg-white/10 px-2.5 py-1 text-xs font-bold text-sky-800 dark:text-sky-300 hover:bg-sky-500/20 active:scale-95 transition-all">All Pool</button>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="mt-1 flex items-center justify-end gap-2.5 border-t border-glass-border/60 pt-3">
                    <button type="button" class="cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2 text-xs sm:text-sm font-semibold text-hp-text transition-colors hover:bg-glass-hover" data-close-checkin-group-edit-modal="true">Cancel</button>
                    <button type="submit" class="inline-flex items-center gap-1.5 cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2 text-xs sm:text-sm font-bold text-white shadow-xs transition-all hover:bg-hp-green-dark active:scale-[0.98]">
                        <i class="bi bi-check-lg text-sm"></i>
                        <span>Apply Changes</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Duplicate Companion Warning Modal -->
    <div class="guest-modal hidden z-[1065]" id="duplicateCompanionModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/80" data-close-duplicate-modal="true"></div>
        <div class="guest-modal__content relative z-[1] w-full max-w-[440px] rounded-2xl bg-glass p-6 shadow-2xl dark:bg-[rgba(30,30,30,0.98)] text-center animate-fade-in" role="dialog" aria-modal="true" aria-labelledby="duplicateCompanionTitle">
            <div class="mx-auto mb-3.5 flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-500/15 text-amber-600 dark:text-amber-400">
                <i class="bi bi-exclamation-triangle-fill text-2xl"></i>
            </div>
            <h3 id="duplicateCompanionTitle" class="m-0 font-display text-lg font-bold text-hp-text dark:text-[#f3f4f6]">Companion Already Exists</h3>
            <p id="duplicateCompanionMessage" class="mt-2 mb-5 text-xs leading-relaxed text-hp-text-muted">
                A companion with identical information has already been created.
            </p>
            <div class="flex justify-center">
                <button type="button" class="cursor-pointer rounded-xl border-0 bg-hp-green px-6 py-2.5 text-xs font-bold text-white shadow-md transition-all hover:bg-hp-green-dark active:scale-[0.98]" data-close-duplicate-modal="true">
                    Got It
                </button>
            </div>
        </div>
    </div>

    <!-- Remove Companion Confirmation Modal -->
    <div class="guest-modal hidden z-[1070]" id="removeCompanionConfirmModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/80" data-close-remove-companion-modal="true"></div>
        <div class="guest-modal__content relative z-[1] w-full max-w-[420px] rounded-2xl bg-glass p-6 shadow-2xl dark:bg-[rgba(30,30,30,0.98)] text-center animate-fade-in" role="dialog" aria-modal="true" aria-labelledby="removeCompanionModalTitle">
            <div class="mx-auto mb-3.5 flex h-14 w-14 items-center justify-center rounded-2xl bg-red-500/15 text-red-500 dark:text-red-400 border border-red-500/20 shadow-xs">
                <i class="bi bi-trash3-fill text-2xl"></i>
            </div>
            <h3 id="removeCompanionModalTitle" class="m-0 font-display text-lg font-bold text-hp-text dark:text-[#f3f4f6]">Remove Companion?</h3>
            <p id="removeCompanionModalMessage" class="mt-2 mb-5 text-xs leading-relaxed text-hp-text-muted">
                Are you sure you want to remove this companion? This action cannot be undone.
            </p>
            <div class="flex items-center justify-center gap-2.5">
                <button type="button" class="cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2 text-xs font-semibold text-hp-text transition-all hover:bg-glass-hover active:scale-[0.98]" data-close-remove-companion-modal="true">
                    Cancel
                </button>
                <button type="button" id="confirmRemoveCompanionBtn" class="inline-flex items-center gap-1.5 cursor-pointer rounded-xl border-0 bg-red-600 px-5 py-2 text-xs font-bold text-white shadow-md transition-all hover:bg-red-700 active:scale-[0.98]">
                    <i class="bi bi-trash3 text-xs"></i>
                    <span>Yes, Remove</span>
                </button>
            </div>
        </div>
    </div>

    <div class="guest-modal guest-modal--compact fixed inset-0 z-[1000] hidden items-center justify-center is-open:flex" id="checkInConfirmationModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-check-in-confirmation="true"></div>
        <div class="guest-modal__content guest-modal__content--compact relative z-[1] w-full max-w-[500px] max-h-[min(84vh,760px)] overflow-y-auto rounded-2xl bg-glass p-6 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="checkInConfirmationTitle">
            <button type="button" class="guest-modal__close absolute right-3 top-3 cursor-pointer border-0 bg-transparent text-2xl text-hp-text" data-close-check-in-confirmation="true" aria-label="Close confirmation">&times;</button>
            <h3 id="checkInConfirmationTitle" class="guest-modal__title m-0 font-display text-xl text-hp-text">Check In Reservation</h3>
            <div id="checkInConfirmationBody" class="guest-modal__body mt-6 grid gap-5"></div>
            <div class="guest-form__actions mt-6 flex flex-wrap justify-end gap-3">
                <button type="button" class="guest-form__secondary cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2.5 text-sm font-semibold text-hp-text transition-all duration-200 hover:bg-glass-hover hover:border-glass-border-strong" data-close-check-in-confirmation="true">Cancel</button>
                <button type="button" class="guest-form__button cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-hp-green-dark" id="confirmCheckInBtn">Yes, Check In</button>
            </div>
        </div>
    </div>

    <div class="guest-modal guest-modal--compact fixed inset-0 z-[1000] hidden items-center justify-center is-open:flex" id="companionSummaryModal" aria-hidden="true">
        <div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-companion-summary="true"></div>
        <div class="guest-modal__content guest-modal__content--compact relative z-[1] w-full max-w-[500px] max-h-[min(84vh,760px)] overflow-y-auto rounded-2xl bg-glass p-6 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="companionSummaryTitle">
            <button type="button" class="guest-modal__close absolute right-3 top-3 cursor-pointer border-0 bg-transparent text-2xl text-hp-text" data-close-companion-summary="true" aria-label="Close summary">&times;</button>
            <h3 id="companionSummaryTitle" class="guest-modal__title m-0 font-display text-xl text-hp-text">Companion Groups Summary</h3>
            <div id="companionSummaryBody" class="guest-modal__body mt-6 grid gap-5"></div>
            <div class="guest-form__actions mt-6 flex flex-wrap justify-end gap-3">
                <button type="button" class="guest-form__secondary cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2.5 text-sm font-semibold text-hp-text transition-all duration-200 hover:bg-glass-hover hover:border-glass-border-strong" data-close-companion-summary="true">Cancel</button>
                <button type="button" class="guest-form__button cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-hp-green-dark" id="proceedToCheckInBtn">Proceed to Check In</button>
            </div>
        </div>
    </div>

    {{-- ░░░ WEATHER ALERT MODAL (PURE TAILWIND) ░░░ --}}
    <div id="weatherAlertModal" role="dialog" aria-modal="true" aria-labelledby="weatherAlertModalTitle"
         class="fixed inset-0 z-[1300] hidden items-center justify-center p-3 sm:p-4 overflow-y-auto is-open:flex"
         style="display: none;"
         aria-hidden="true"
         data-close-weather-modal="true"
         onclick="if (event.target === this) { window.closeWeatherAlertModal && window.closeWeatherAlertModal(); }">
        {{-- Backdrop --}}
        <div class="fixed inset-0 bg-black/60 dark:bg-black/80 backdrop-blur-xs transition-opacity cursor-pointer" 
             id="weatherAlertModalBackdrop" 
             data-close-weather-modal="true"
             onclick="window.closeWeatherAlertModal && window.closeWeatherAlertModal()"></div>

        {{-- Dialog Panel --}}
        <div class="relative z-10 w-full max-w-2xl max-h-[90vh] sm:max-h-[85vh] flex flex-col rounded-3xl sm:rounded-2xl bg-white dark:bg-[#161a18] shadow-2xl overflow-hidden border border-[#e5e9e6] dark:border-white/10 my-auto"
             onclick="event.stopPropagation()">

            {{-- Modal Header --}}
            <div class="shrink-0 flex items-start justify-between gap-3 px-6 py-4 border-b border-[#e5e9e6] dark:border-white/10 bg-[#f7faf8] dark:bg-white/[0.02]">
                <div class="flex items-center gap-3">
                    <span id="weatherModalHeaderIcon" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-base bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-400">
                        <i class="bi bi-cloud-rain-fill"></i>
                    </span>
                    <div>
                        <h3 id="weatherAlertModalTitle" class="m-0 text-base font-bold text-[#183d28] dark:text-[#e8f5e9]">Weather Advisory</h3>
                        <p class="m-0 text-xs text-[#718076] dark:text-[#9baaa1]">Upcoming reservations affected by forecast weather</p>
                    </div>
                </div>
                <button type="button" id="closeWeatherAlertModal"
                    class="group cursor-pointer w-8 h-8 rounded-full border border-gray-300/80 bg-white/80 hover:bg-red-50 hover:border-red-300 text-gray-500 hover:text-red-600 dark:border-white/15 dark:bg-white/10 dark:text-gray-300 dark:hover:bg-red-950/40 dark:hover:border-red-800/60 dark:hover:text-red-400 flex items-center justify-center transition-all duration-200 shadow-xs hover:scale-105 active:scale-95 mt-0.5"
                    aria-label="Close"
                    data-close-weather-modal="true"
                    onclick="window.closeWeatherAlertModal && window.closeWeatherAlertModal()">
                    <i class="bi bi-x-lg text-xs font-bold transition-transform duration-200 group-hover:rotate-90 pointer-events-none"></i>
                </button>
            </div>

            {{-- Modal Body --}}
            <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4" id="weatherAlertModalBody">
                {{-- Rendered by JS --}}
            </div>

            {{-- Modal Footer --}}
            <div class="shrink-0 px-6 py-3.5 border-t border-[#e5e9e6] dark:border-white/10 bg-gray-50/50 dark:bg-white/[0.01] flex items-center justify-between gap-3">
                <p class="m-0 text-[11px] text-[#718076] dark:text-[#9baaa1]">
                    <i class="bi bi-info-circle mr-1"></i>Forecast via WeatherAPI · 3-day window only
                </p>
                <button type="button" id="closeWeatherAlertModalFooterBtn"
                    class="cursor-pointer rounded-xl border border-gray-300 dark:border-white/15 bg-white dark:bg-white/5 px-4 py-2 text-xs sm:text-sm font-semibold text-[#183d28] dark:text-[#f3f4f6] transition-colors hover:bg-gray-100 dark:hover:bg-white/10"
                    data-close-weather-modal="true"
                    onclick="window.closeWeatherAlertModal && window.closeWeatherAlertModal()">
                    Close
                </button>
            </div>
        </div>
    </div>

    <script>
    (function () {
        const getModal = () => document.getElementById('weatherAlertModal');
        const getBody  = () => document.getElementById('weatherAlertModalBody');
        const getHeaderIcon = () => document.getElementById('weatherModalHeaderIcon');

        const getAlerts = () => {
            const raw = window.weatherAlertsData;
            if (Array.isArray(raw)) return raw;
            if (raw && typeof raw === 'object') return Object.values(raw);
            return [];
        };

        // Severity helpers
        const isSevere = a => a && (Number(a.rain_chance) >= 80 || /typhoon|storm|hurricane/i.test(String(a.condition || '')));
        const isStrong = a => a && (Number(a.rain_chance) >= 65 || /heavy rain|downpour|thunder/i.test(String(a.condition || '')));

        function severityMeta(alert) {
            if (isSevere(alert)) return {
                level: 'SEVERE',
                label: 'Severe / Typhoon-level',
                bg:    'bg-red-50 dark:bg-red-950/20',
                border:'border-red-200 dark:border-red-500/20',
                pill:  'bg-red-100 text-red-700 dark:bg-red-950/40 dark:text-red-400',
                icon:  'bi-hurricane',
                iconColor: 'text-red-600 dark:text-red-400 bg-red-100 dark:bg-red-500/20',
                suggestion: true,
                badgeColor: 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
            };
            if (isStrong(alert)) return {
                level: 'STRONG',
                label: 'Heavy Rain / Thunderstorm',
                bg:    'bg-orange-50 dark:bg-orange-950/20',
                border:'border-orange-200 dark:border-orange-500/20',
                pill:  'bg-orange-100 text-orange-700 dark:bg-orange-950/40 dark:text-orange-400',
                icon:  'bi-cloud-lightning-rain-fill',
                iconColor: 'text-orange-600 dark:text-orange-400 bg-orange-100 dark:bg-orange-500/20',
                suggestion: false,
                badgeColor: 'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300',
            };
            return {
                level: 'MODERATE',
                label: 'Moderate Rain',
                bg:    'bg-amber-50 dark:bg-amber-950/20',
                border:'border-amber-200 dark:border-amber-500/20',
                pill:  'bg-amber-100 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400',
                icon:  'bi-cloud-rain-fill',
                iconColor: 'text-amber-600 dark:text-amber-400 bg-amber-100 dark:bg-amber-500/20',
                suggestion: false,
                badgeColor: 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
            };
        }

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function buildModal() {
            const body = getBody();
            const headerIcon = getHeaderIcon();
            if (!body) return;
            const alerts = getAlerts();

            // Update header icon to red if any severe
            if (headerIcon) {
                if (alerts.some(isSevere)) {
                    headerIcon.className = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-base bg-red-100 text-red-600 dark:bg-red-500/20 dark:text-red-400';
                    headerIcon.innerHTML = '<i class="bi bi-hurricane"></i>';
                } else {
                    headerIcon.className = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-base bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-400';
                    headerIcon.innerHTML = '<i class="bi bi-cloud-rain-fill"></i>';
                }
            }

            if (!alerts.length) {
                body.innerHTML = `
                    <div class="py-12 text-center text-sm text-[#718076] dark:text-[#9baaa1]">
                        <i class="bi bi-sun text-3xl text-amber-500 block mb-2"></i>
                        No weather alerts found for upcoming reservations.
                    </div>
                `;
                return;
            }

            // Group by date
            const byDate = {};
            alerts.forEach(a => {
                if (a && a.date) {
                    (byDate[a.date] = byDate[a.date] || []).push(a);
                }
            });

            const today    = new Date().toISOString().split('T')[0];
            const tomorrow = new Date(Date.now() + 86400000).toISOString().split('T')[0];

            const fragment = document.createDocumentFragment();

            Object.entries(byDate).forEach(([date, dateAlerts]) => {
                const first = dateAlerts[0] || {};
                const isToday    = date === today;
                const isTomorrow = date === tomorrow;
                const dayLabel   = isToday ? 'Today' : (isTomorrow ? 'Tomorrow' : (first.day_name || ''));
                const hasSevere  = dateAlerts.some(isSevere);

                // Date section header
                const section = document.createElement('div');
                section.className = 'space-y-3';

                const dateRow = document.createElement('div');
                dateRow.className = 'flex items-center gap-2 mb-1';
                dateRow.innerHTML = `
                    <span class="text-xs font-bold uppercase tracking-wider text-[#718076] dark:text-[#9baaa1]">${escapeHtml(dayLabel)}</span>
                    <span class="text-xs text-[#9baaa1] dark:text-[#6b7876]">${escapeHtml(first.date_label || date)}</span>
                    ${hasSevere ? '<span class="inline-flex items-center gap-1 rounded-full bg-red-100 dark:bg-red-950/40 px-2 py-0.5 text-[10px] font-bold text-red-700 dark:text-red-400"><i class="bi bi-exclamation-triangle-fill text-[9px]"></i> SEVERE</span>' : ''}
                `;
                section.appendChild(dateRow);

                dateAlerts.forEach(alert => {
                    const meta = severityMeta(alert);
                    const amenities = (alert.amenity_names || []).join(', ') || '—';
                    const tempStr   = alert.max_temp_c != null
                        ? `${Math.round(alert.max_temp_c)}°/${Math.round(alert.min_temp_c ?? alert.max_temp_c)}°C`
                        : '';
                    const bookerName = escapeHtml(alert.booker_name || 'Guest');
                    const condition  = escapeHtml(alert.condition || 'Rain');
                    const rainChance = Number(alert.rain_chance || 0);
                    const resId      = escapeHtml(alert.reservation_id);
                    const sessionLbl = escapeHtml(alert.session_label || '');

                    const card = document.createElement('div');
                    card.className = `rounded-2xl border ${meta.border} ${meta.bg} p-4 shadow-2xs`;
                    card.innerHTML = `
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-base ${meta.iconColor}">
                                ${alert.icon
                                    ? `<img src="${alert.icon}" alt="${condition}" class="h-8 w-8 drop-shadow-sm" loading="lazy">`
                                    : `<i class="bi ${meta.icon}"></i>`}
                            </span>
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                    <span class="font-bold text-sm text-[#183d28] dark:text-[#e8f5e9]">#${resId}</span>
                                    <span class="text-[#718076] dark:text-[#9baaa1] text-xs">·</span>
                                    <span class="font-semibold text-sm text-[#374151] dark:text-[#d1fae5] truncate max-w-[160px]">${bookerName}</span>
                                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold ${meta.pill}">
                                        <i class="bi bi-droplet-fill text-[9px]"></i>${rainChance}% rain
                                    </span>
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold ${meta.badgeColor}">${meta.label}</span>
                                    ${sessionLbl ? `<span class="inline-flex items-center gap-0.5 rounded-full bg-sky-100 dark:bg-sky-950/40 px-2 py-0.5 text-[10px] font-semibold text-sky-700 dark:text-sky-400"><i class="bi bi-clock text-[9px]"></i>${sessionLbl}</span>` : ''}
                                </div>
                                <div class="text-xs text-[#718076] dark:text-[#9baaa1] space-y-0.5">
                                    <p class="m-0"><i class="bi bi-cloud-fill mr-1"></i>${condition}${tempStr ? ' · ' + tempStr : ''}</p>
                                    <p class="m-0"><i class="bi bi-building mr-1"></i>${escapeHtml(amenities)}</p>
                                </div>
                                ${meta.suggestion ? `
                                <div class="mt-2.5 rounded-xl border border-red-200/80 dark:border-red-500/15 bg-white/70 dark:bg-black/30 p-3">
                                    <p class="m-0 text-xs font-semibold text-red-700 dark:text-red-400 mb-1">
                                        <i class="bi bi-exclamation-triangle-fill mr-1"></i>Severe weather — guest may not be able to proceed
                                    </p>
                                    <p class="m-0 text-[11px] text-[#718076] dark:text-[#9baaa1] mb-2.5">
                                        Consider sending a reschedule request via SMS so the guest can pick a safer date.
                                    </p>
                                    <button type="button"
                                        class="weather-alert-resched-btn inline-flex items-center gap-1.5 rounded-xl border border-red-300/80 bg-red-600 hover:bg-red-700 active:bg-red-800 dark:bg-red-700 dark:hover:bg-red-600 px-3.5 py-1.5 text-xs font-bold text-white transition-all cursor-pointer shadow-xs active:scale-95"
                                        data-reservation-id="${resId}"
                                        data-booker-name="${bookerName}"
                                        data-date-label="${escapeHtml(alert.date_label || date)}"
                                        data-condition="${condition}"
                                        data-session-label="${sessionLbl}"
                                        title="Send reschedule SMS to guest">
                                        <i class="bi bi-send-fill text-[10px]"></i>
                                        Send Reschedule Request via SMS
                                    </button>
                                </div>` : `
                                <div class="mt-2.5 rounded-xl border border-[#e5e9e6] dark:border-white/10 bg-white/70 dark:bg-black/30 p-2.5">
                                    <p class="m-0 text-[11px] text-[#718076] dark:text-[#9baaa1]">
                                        <i class="bi bi-info-circle mr-1"></i>Heads up — rain is forecast but the event can likely proceed. Monitor the weather closer to the date.
                                    </p>
                                    <button type="button"
                                        class="weather-alert-resched-btn mt-2 inline-flex items-center gap-1.5 rounded-xl border border-amber-300/80 bg-white dark:bg-[#242a26] hover:bg-amber-50 dark:hover:bg-amber-950/30 px-3 py-1.5 text-xs font-semibold text-amber-800 dark:text-amber-300 transition-all cursor-pointer shadow-2xs active:scale-95"
                                        data-reservation-id="${resId}"
                                        data-booker-name="${bookerName}"
                                        data-date-label="${escapeHtml(alert.date_label || date)}"
                                        data-condition="${condition}"
                                        data-session-label="${sessionLbl}"
                                        title="Optionally send a reschedule request">
                                        <i class="bi bi-send text-[10px]"></i>
                                        Suggest Reschedule (Optional)
                                    </button>
                                </div>`}
                            </div>
                        </div>
                    `;
                    section.appendChild(card);
                });

                fragment.appendChild(section);
            });

            body.innerHTML = '';
            body.appendChild(fragment);

            // Bind reschedule buttons → open the existing send-reschedule modal
            body.querySelectorAll('.weather-alert-resched-btn').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const resId = btn.dataset.reservationId;
                    closeModal();

                    // Find reservation in window.staffReservationData (supports Array or Object map)
                    const rawData = window.staffReservationData;
                    const resList = Array.isArray(rawData) ? rawData : (rawData && typeof rawData === 'object' ? Object.values(rawData) : []);
                    const foundRes = resList.find(r => String(r.id) === String(resId)) || (rawData && rawData[resId]);

                    if (typeof window.openRequestReschedModal === 'function' && foundRes) {
                        window.openRequestReschedModal(foundRes);
                        return;
                    }

                    const existingModal = document.getElementById('requestReschedModal');
                    if (existingModal) {
                        const idInput = document.getElementById('sendReschedReservationId');
                        const bookerEl = document.getElementById('sendReschedBookerName');
                        const badgeEl = document.getElementById('sendReschedIdBadge');
                        const dateEl = document.getElementById('sendReschedCurrentDate');
                        const sessionEl = document.getElementById('sendReschedSession');
                        const messageInput = document.getElementById('sendReschedMessage');

                        if (idInput) idInput.value = resId;
                        if (bookerEl) bookerEl.textContent = btn.dataset.bookerName || 'Guest';
                        if (badgeEl) badgeEl.textContent = `#${resId}`;
                        if (dateEl) dateEl.textContent = btn.dataset.dateLabel || '—';
                        if (sessionEl) sessionEl.textContent = btn.dataset.sessionLabel || 'Daytime';
                        if (messageInput) {
                            const formattedResId = (typeof formatReservationId === 'function') ? formatReservationId(resId) : String(resId).padStart(4, '0');
                            const contactNum = window.PARK_CONTACT_NUMBER || '09383763722';
                            const condition = btn.dataset.condition ? ` (${btn.dataset.condition})` : '';
                            const dateLabel = btn.dataset.dateLabel || 'your scheduled date';
                            const sessionNote = btn.dataset.sessionLabel ? ` (${btn.dataset.sessionLabel})` : '';
                            const booker = btn.dataset.bookerName || 'Valued Guest';

                            messageInput.value = `Hi ${booker},\n\n` +
                                `This is from Hinaguan Nature Park regarding your reservation #${formattedResId}.\n\n` +
                                `We regret to inform you that the park will not be available on ${dateLabel}${sessionNote} due to unfavorable weather conditions${condition}.\n\n` +
                                `You may choose a new preferred date or request a 50% refund using the link below.\n` +
                                `Please note: the link will be available within 24 hours.\n\n` +
                                `For further assistance, you may also call us at 📞 ${contactNum}.\n\n` +
                                `Thank you for your kind understanding and continued support.\n\n` +
                                `{link}`;
                        }

                        existingModal.classList.add('is-open');
                        existingModal.classList.remove('hidden');
                        existingModal.style.display = 'flex';
                        existingModal.setAttribute('aria-hidden', 'false');
                        document.body.classList.add('overflow-hidden');
                    }
                });
            });
        }

        function openModal() {
            const modal = getModal();
            if (!modal) {
                console.warn('[weatherAlertModal] Modal element not found in DOM');
                return;
            }
            if (modal.classList.contains('is-open')) return;
            try {
                buildModal();
            } catch (err) {
                console.error('Error building weather alert modal:', err);
            }
            modal.classList.add('is-open');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            modal.style.display = 'flex';
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            const modal = getModal();
            if (!modal) return;
            modal.classList.remove('is-open');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            modal.style.display = 'none';
            modal.setAttribute('aria-hidden', 'true');
            const anyOpen = document.querySelectorAll('.modal.is-open, .guest-modal.is-open, [id$="Modal"].is-open').length > 0;
            if (!anyOpen) {
                document.body.classList.remove('overflow-hidden');
            }
        }

        // Global functions always reference current active modal
        window.openWeatherAlertModal = openModal;
        window.closeWeatherAlertModal = closeModal;

        // Register document-level listeners ONCE
        if (!window.__weatherAlertModalInitialized) {
            window.__weatherAlertModalInitialized = true;

            document.addEventListener('click', function (e) {
                const openTrigger = e.target.closest('#weatherAlertStripBtn, [data-open-weather-modal="true"]');
                if (openTrigger) {
                    e.preventDefault();
                    if (typeof window.openWeatherAlertModal === 'function') {
                        window.openWeatherAlertModal();
                    }
                    return;
                }

                const closeTrigger = e.target.closest('[data-close-weather-modal="true"]');
                if (closeTrigger) {
                    const currentModal = document.getElementById('weatherAlertModal');
                    if (currentModal && currentModal.classList.contains('is-open')) {
                        e.preventDefault();
                        if (typeof window.closeWeatherAlertModal === 'function') {
                            window.closeWeatherAlertModal();
                        }
                    }
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    const currentModal = document.getElementById('weatherAlertModal');
                    if (currentModal && currentModal.classList.contains('is-open')) {
                        if (typeof window.closeWeatherAlertModal === 'function') {
                            window.closeWeatherAlertModal();
                        }
                    }
                }
            });
        }
    })();
    </script>

    {{-- Staff Chatbot Component --}}
    <x-staff_chatbot />

    <script>
        window.staffReservationData = @json($reservationData ?? []);
        window.ALL_AMENITIES = @json($allAmenities ?? []);
        window.PARK_CONTACT_NUMBER = @json(\App\Models\ParkSetting::first()?->contact_number ?: '09383763722');
    </script>
</body>
</html>
