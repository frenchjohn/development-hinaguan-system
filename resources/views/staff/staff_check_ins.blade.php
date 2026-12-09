<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<title>Check Ins — Hinaguan Nature Park</title>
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
		'resources/js/staff_js/staff_check_ins.js',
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

		/* ── Expanded reservation row + nested guest panel ── */
		.reservation-row.row-is-expanded > td {
			background-color: rgba(23, 138, 82, 0.05);
		}
		.reservation-row.row-is-expanded > td:first-child {
			border-left: 3px solid rgba(23, 138, 82, 0.55);
		}
		/* Nested panel row: continues the left border and tint seamlessly */
		.reservation-row.row-is-expanded + .reservation-nested-row > td {
			background-color: rgba(23, 138, 82, 0.03);
			border-left: 3px solid rgba(23, 138, 82, 0.35);
			border-top: 1px solid rgba(23, 138, 82, 0.12);
		}
		[data-theme="dark"] .reservation-row.row-is-expanded > td {
			background-color: rgba(23, 138, 82, 0.09);
		}
		[data-theme="dark"] .reservation-row.row-is-expanded > td:first-child {
			border-left-color: rgba(23, 138, 82, 0.6);
		}
		[data-theme="dark"] .reservation-row.row-is-expanded + .reservation-nested-row > td {
			background-color: rgba(23, 138, 82, 0.06);
			border-left-color: rgba(23, 138, 82, 0.4);
			border-top-color: rgba(23, 138, 82, 0.18);
		}

		/* ── Walk-In Stay Dates Modal (clean, flat calendar) ── */
		#walkInCalendarModal .edit-calendar__day {
			height: 2.25rem;
			border-radius: 0.5rem;
			border: 1px solid transparent;
			background: transparent;
			backdrop-filter: none;
			-webkit-backdrop-filter: none;
			color: #334155;
			font-size: 0.78rem;
			font-weight: 500;
			box-shadow: none;
		}
		#walkInCalendarModal .edit-calendar__day.is-available {
			background: transparent;
			border-color: transparent;
			color: #0f172a;
			font-weight: 600;
		}
		#walkInCalendarModal .edit-calendar__day.is-available:hover {
			background: #f1f5f9;
			border-color: #cbd5e1;
			transform: none;
			box-shadow: none;
		}
		#walkInCalendarModal .edit-calendar__day.is-selected,
		#walkInCalendarModal .edit-calendar__day.is-selected:hover {
			background: #155e3c !important;
			border-color: #155e3c !important;
			color: #ffffff !important;
			font-weight: 600;
		}
		#walkInCalendarModal .edit-calendar__day.is-disabled {
			background: transparent;
			border-color: transparent;
			color: #cbd5e1;
			opacity: 0.65;
		}
		[data-theme="dark"] #walkInCalendarModal .edit-calendar__day {
			background: transparent;
			border-color: transparent;
			color: #cbd5e1;
		}
		[data-theme="dark"] #walkInCalendarModal .edit-calendar__day.is-available {
			color: #f1f5f9;
		}
		[data-theme="dark"] #walkInCalendarModal .edit-calendar__day.is-available:hover {
			background: rgba(255, 255, 255, 0.08);
			border-color: rgba(255, 255, 255, 0.14);
		}
		[data-theme="dark"] #walkInCalendarModal .edit-calendar__day.is-disabled {
			color: #525252;
		}
		#walkInCalendarModal .session-pill-btn {
			padding: 0.4rem 0.75rem !important;
			font-size: 0.75rem !important;
			font-weight: 600 !important;
			border-radius: 0.5rem !important;
			border-width: 1px !important;
			box-shadow: none !important;
		}
		#walkInCalendarModal .session-pill-btn[data-active="true"],
		#walkInCalendarModal .session-pill-btn.is-active {
			background-color: #155e3c !important;
			background: #155e3c !important;
			border-color: #155e3c !important;
			box-shadow: none !important;
		}
	</style>
</head>
<body class="antialiased staff-portal">
	<div class="dash-layout">
		<x-staff_sidemenu active="checkins" userName="{{ session('auth_user.name') ?? 'Staff User' }}" userRole="Staff" />

		<div class="dash-main">
			<x-header
				title="Check Ins"
				subtitle="Active check-ins and walk-ins"
			/>

			<main class="dash-content p-6">
				<script>
					window.staffGuestData = @json($guestData ?? []);
					window.staffReservationData = @json($reservationData ?? []);
					window.ALL_AMENITIES = @json($amenities ?? []);
					window.SERVER_TODAY = "{{ now()->toDateString() }}";
					window.SERVER_CURRENT_SESSION = "{{ ($currentPeriod ?? '') === 'nighttime' ? 'Nighttime' : 'Daytime' }}";
					window.AVAILABLE_AMENITY_IDS = @json($availableAmenityIds ?? []);
					window.OCCUPIED_TODAY_AMENITY_IDS = @json($occupiedTodayAmenityIds ?? []);
					window.parkSettings = @json($settings ?? null);
				</script>
				@if (session('success'))
					<div class="mb-4 rounded-xl border border-glass-border bg-[rgba(26,58,31,0.15)] px-4 py-3 text-hp-green" id="pageFlashSuccess" data-page-flash="success">{{ session('success') }}</div>
				@endif

					@php
						// 1. Calculate Active Customers
						$activeCustomers = collect($customers ?? collect())->filter(function ($customer) {
							return $customer->reservationGuests->filter(function ($guest) {
								$reservation = $guest->reservation ?? null;
								if (! $reservation) return false;
								if ($guest->checked_out_at) return false;
								if (! $reservation->check_in) return false;
								return $reservation->status === 'Checked In';
							})->isNotEmpty();
						});

						// 2. Guest Demographics & Detailed Crosses
						$guestSummaryFemale = 0;
						$guestSummaryMale = 0;
						$guestSummaryForeign = 0;
						$guestSummaryFilipino = 0;

						$demoMaleFil = 0; $demoMaleFor = 0;
						$demoFemFil = 0; $demoFemFor = 0;

						// Age Groups (Kids: 0-12, Teen: 13-17, Adult: 18-59, Senior: 60+)
						$ageKids = 0; $ageTeen = 0; $ageAdult = 0; $ageSenior = 0;
						$ageFilKids = 0; $ageForKids = 0;
						$ageFilTeen = 0; $ageForTeen = 0;
						$ageFilAdult = 0; $ageForAdult = 0;
						$ageFilSenior = 0; $ageForSenior = 0;

						// Roles
						$activeMainGuests = 0;
						$activeSingleCompanions = 0;
						$activeBulkCompanions = 0;

						// 3. Guest Checkout Due
						$guestSummaryCheckoutDue = 0;
						$guestSummaryNearCheckout = 0;
						$dueMainGuests = 0;
						$dueSingleCompanions = 0;
						$dueBulkCompanions = 0;

						foreach ($activeCustomers as $customer) {
							$resEntry = $customer->reservationGuests->filter(function ($guest) {
								return $guest->reservation && !$guest->checked_out_at && $guest->reservation->check_in && $guest->reservation->status === 'Checked In';
							})->first();
							$resId = $resEntry?->reservation?->id;
							$coAt = $reservationData[$resId]['checkout_at'] ?? null;

							$isPrimary = $resEntry?->is_primary_guest ?? false;
							$firstName = strtolower(trim($customer->first_name ?? ''));
							$isBulk = str_starts_with($firstName, 'bulk') || str_contains($firstName, 'companion');
							$isForeign = (bool)($customer->is_foreigner ?? false);
							$gender = strtolower($customer->gender ?? '');

							// Roles Count
							if ($isPrimary) $activeMainGuests++;
							elseif ($isBulk) $activeBulkCompanions++;
							else $activeSingleCompanions++;

							// Demographics
							if ($gender === 'male') {
								$guestSummaryMale++;
								if ($isForeign) $demoMaleFor++; else $demoMaleFil++;
							} elseif ($gender === 'female') {
								$guestSummaryFemale++;
								if ($isForeign) $demoFemFor++; else $demoFemFil++;
							}

							if ($isForeign) $guestSummaryForeign++; else $guestSummaryFilipino++;

							// Age Groups
							$age = is_numeric($customer->age) ? (int)$customer->age : null;
							if ($age !== null) {
								if ($age <= 12) {
									$ageKids++;
									if ($isForeign) $ageForKids++; else $ageFilKids++;
								} elseif ($age <= 17) {
									$ageTeen++;
									if ($isForeign) $ageForTeen++; else $ageFilTeen++;
								} elseif ($age <= 59) {
									$ageAdult++;
									if ($isForeign) $ageForAdult++; else $ageFilAdult++;
								} else {
									$ageSenior++;
									if ($isForeign) $ageForSenior++; else $ageFilSenior++;
								}
							}

							// Due
							if ($coAt) {
								$coCarbon = \Carbon\Carbon::parse($coAt);
								if ($coCarbon->isPast()) {
									$guestSummaryCheckoutDue++;
									if ($isPrimary) $dueMainGuests++;
									elseif ($isBulk) $dueBulkCompanions++;
									else $dueSingleCompanions++;
								} elseif ($coCarbon->diffInMinutes(now()) <= 60) {
									$guestSummaryNearCheckout++;
								}
							}
						}

						// 4. Reservations & Revenue
						$resSummaryCheckoutDue = 0;
						$resSummaryNearCheckout = 0;
						foreach ($activeReservations ?? [] as $res) {
							$coAt = $reservationData[$res->id]['checkout_at'] ?? null;
							if ($coAt) {
								$coCarbon = \Carbon\Carbon::parse($coAt);
								if ($coCarbon->isPast()) {
									$resSummaryCheckoutDue++;
								} elseif ($coCarbon->diffInMinutes(now()) <= 60) {
									$resSummaryNearCheckout++;
								}
							}
						}

						$totalActiveRes = count($activeReservations ?? []);
						$totalAmount = collect($activeReservations ?? [])->sum('total_amount');

						// 5. Top Mini-Stats
						$todaysCheckins = collect($activeReservations ?? [])
							->filter(fn($r) => \Carbon\Carbon::parse($r->check_in)->isToday())
							->count();
						$walkInsToday = collect($activeReservations ?? [])
							->filter(fn($r) => $r->reservation_type === 'walk_in' && \Carbon\Carbon::parse($r->check_in)->isToday())
							->count();
						$expectedCheckouts = $guestSummaryCheckoutDue + $guestSummaryNearCheckout;

						// 6. Real Comparisons vs Yesterday & vs Last Month
						$yesterdayDate = now()->subDay()->toDateString();
						$yesterdayActiveGuests = \App\Models\ReservationGuest::whereHas('reservation', function($q) use ($yesterdayDate) {
							$q->whereDate('check_in', $yesterdayDate)
							  ->orWhere(function($q2) use ($yesterdayDate) {
								  $q2->whereNull('check_in')->whereDate('reservation_date', $yesterdayDate)->where('status', '!=', 'Cancelled');
							  });
						})->count();

						$activeGuestCount = $activeCustomers->count();
						if ($yesterdayActiveGuests > 0) {
							$guestTrendPct = round((($activeGuestCount - $yesterdayActiveGuests) / $yesterdayActiveGuests) * 100);
						} elseif ($activeGuestCount > 0) {
							$guestTrendPct = 100;
						} else {
							$guestTrendPct = 0;
						}

						$yesterdayActiveRes = \App\Models\Reservation::whereDate('check_in', $yesterdayDate)
							->orWhere(function($q) use ($yesterdayDate) {
								$q->whereNull('check_in')->whereDate('reservation_date', $yesterdayDate)->where('status', '!=', 'Cancelled');
							})->count();

						if ($yesterdayActiveRes > 0) {
							$resTrendPct = round((($totalActiveRes - $yesterdayActiveRes) / $yesterdayActiveRes) * 100);
						} elseif ($totalActiveRes > 0) {
							$resTrendPct = 100;
						} else {
							$resTrendPct = 0;
						}

						$todayAmount = (float) $totalAmount;
						$yesterdayAmount = (float) \App\Models\Reservation::whereDate('created_at', $yesterdayDate)
							->orWhereDate('reservation_date', $yesterdayDate)
							->sum('amount_paid');

						if ($yesterdayAmount > 0) {
							$amountTrendPct = round((($todayAmount - $yesterdayAmount) / $yesterdayAmount) * 100);
						} elseif ($todayAmount > 0) {
							$amountTrendPct = 100;
						} else {
							$amountTrendPct = 0;
						}

						$thisMonthRev = (float) \App\Models\Reservation::whereYear('created_at', now()->year)
							->whereMonth('created_at', now()->month)
							->sum('amount_paid');

						$lastMonthDate = now()->subMonth();
						$lastMonthRev = (float) \App\Models\Reservation::whereYear('created_at', $lastMonthDate->year)
							->whereMonth('created_at', $lastMonthDate->month)
							->sum('amount_paid');

						if ($lastMonthRev > 0) {
							$monthTrendPct = round((($thisMonthRev - $lastMonthRev) / $lastMonthRev) * 100);
						} elseif ($thisMonthRev > 0) {
							$monthTrendPct = 100;
						} else {
							$monthTrendPct = 0;
						}

						// 7. Pool Activity & Access Analytics
						$activeGuestsWithPool = 0;
						$activeGuestsNoPool = 0;
						$activeKidsWithPool = 0;
						$activeTeensWithPool = 0;
						$activeAdultsWithPool = 0;
						$activeSeniorsWithPool = 0;
						$poolRevenueToday = 0;

						foreach ($activeCustomers as $customer) {
							$resGuest = $customer->reservationGuests->first(function ($guest) {
								return $guest->reservation && !$guest->checked_out_at && $guest->reservation->check_in && $guest->reservation->status === 'Checked In';
							});
							$hasPool = (bool) ($resGuest?->has_pool_access ?? false);
							if ($hasPool) {
								$activeGuestsWithPool++;
								$age = is_numeric($customer->age) ? (int)$customer->age : null;
								if ($age !== null) {
									if ($age <= 12) $activeKidsWithPool++;
									elseif ($age <= 17) $activeTeensWithPool++;
									elseif ($age <= 59) $activeAdultsWithPool++;
									else $activeSeniorsWithPool++;
								}
							} else {
								$activeGuestsNoPool++;
							}
						}

						foreach ($activeReservations ?? [] as $res) {
							$poolRevenueToday += (float) ($res->entranceFee?->pool_fee ?? 0);
						}
						$totalActiveGuests = $activeCustomers->count();
						$poolAccessPct = $totalActiveGuests > 0 ? round(($activeGuestsWithPool / $totalActiveGuests) * 100) : 0;
						$noPoolAccessPct = 100 - $poolAccessPct;
					@endphp
					@php
						$hasAnyReservationAmenityDue = false;
						foreach ($activeReservations ?? [] as $r) {
							$rAmenities = $reservationData[$r->id]['reservation_amenities'] ?? [];
							foreach ($rAmenities as $raData) {
								if (($raData['status'] ?? '') === 'Completed') continue;
								if (!empty($raData['checkout_at']) && \Carbon\Carbon::parse($raData['checkout_at'])->isPast()) {
									$hasAnyReservationAmenityDue = true;
									break 2;
								}
							}
						}
					@endphp

					@php
						$currentCheckInTab = request('tab') === 'dashboard' ? 'dashboard' : 'reservation';
					@endphp

					<!-- MASTER TABS -->
					<div class="mb-5 flex items-center justify-start">
						<div class="inline-flex items-center gap-1.5 rounded-2xl border border-glass-border bg-glass p-1.5 shadow-glass backdrop-blur-md dark:border-white/10 dark:bg-[#181b19]/80" role="tablist">
							<button type="button" class="checkins-tab {{ $currentCheckInTab === 'reservation' ? 'is-active bg-hp-green text-white shadow-sm' : 'bg-transparent text-hp-text-muted hover:bg-glass-hover hover:text-hp-text dark:text-[#9ca3af] dark:hover:text-[#f3f4f6]' }} inline-flex cursor-pointer items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-all duration-150" data-tab-target="reservation" role="tab" aria-selected="{{ $currentCheckInTab === 'reservation' ? 'true' : 'false' }}">
								<svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" /></svg>
								<span>Reservations</span>
								@if($hasAnyReservationAmenityDue || ($resSummaryCheckoutDue ?? 0) > 0)
									<span class="master-resv-due-dot inline-block h-2 w-2 rounded-full bg-red-500 shadow-[0_0_6px_rgba(239,68,68,0.7)] animate-pulse" title="Reservations have checkouts due"></span>
								@endif
							</button>
							<button type="button" class="checkins-tab {{ $currentCheckInTab === 'dashboard' ? 'is-active bg-hp-green text-white shadow-sm' : 'bg-transparent text-hp-text-muted hover:bg-glass-hover hover:text-hp-text dark:text-[#9ca3af] dark:hover:text-[#f3f4f6]' }} inline-flex cursor-pointer items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-all duration-150" data-tab-target="dashboard" role="tab" aria-selected="{{ $currentCheckInTab === 'dashboard' ? 'true' : 'false' }}">
								<svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" /></svg>
								<span>Analytics Dashboard</span>
							</button>
						</div>
					</div>



					<div id="dashboardSection" class="tab-content-section space-y-5" style="{{ $currentCheckInTab === 'dashboard' ? '' : 'display: none;' }}">
						{{-- Top KPI Strip (Overview) --}}
						<div id="widgetOverview" class="scroll-mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
							{{-- Active Guests --}}
							<div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-[#181b19]">
								<div class="flex items-center justify-between">
									<span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Active Guests</span>
									@if ($guestTrendPct > 0)
										<span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">+{{ $guestTrendPct }}% vs yesterday</span>
									@elseif ($guestTrendPct < 0)
										<span class="text-[11px] font-semibold text-red-600 dark:text-red-400">-{{ abs($guestTrendPct) }}% vs yesterday</span>
									@else
										<span class="text-[11px] font-medium text-slate-400">0% vs yesterday</span>
									@endif
								</div>
								<div class="mt-2 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $activeCustomers->count() }}</div>
								<div class="mt-2.5 flex items-center gap-3 border-t border-slate-100 pt-2 text-[11px] text-slate-500 dark:border-white/10 dark:text-slate-400">
									<span>Main: <strong class="font-semibold text-slate-700 dark:text-slate-200">{{ $activeMainGuests }}</strong></span>
									<span>Single: <strong class="font-semibold text-slate-700 dark:text-slate-200">{{ $activeSingleCompanions }}</strong></span>
									<span>Comp: <strong class="font-semibold text-slate-700 dark:text-slate-200">{{ $activeBulkCompanions }}</strong></span>
								</div>
							</div>

							{{-- Active Reservations --}}
							<div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-[#181b19]">
								<div class="flex items-center justify-between">
									<span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Active Reservations</span>
									@if ($resTrendPct > 0)
										<span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">+{{ $resTrendPct }}% vs yesterday</span>
									@elseif ($resTrendPct < 0)
										<span class="text-[11px] font-semibold text-red-600 dark:text-red-400">-{{ abs($resTrendPct) }}% vs yesterday</span>
									@else
										<span class="text-[11px] font-medium text-slate-400">0% vs yesterday</span>
									@endif
								</div>
								<div class="mt-2 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">{{ $totalActiveRes }}</div>
								<div class="mt-2.5 border-t border-slate-100 pt-2 text-[11px] dark:border-white/10">
									@if ($resSummaryCheckoutDue > 0)
										<span class="font-semibold text-red-600 dark:text-red-400">{{ $resSummaryCheckoutDue }} {{ $resSummaryCheckoutDue === 1 ? 'reservation' : 'reservations' }} due for checkout</span>
									@else
										<span class="text-slate-500 dark:text-slate-400">All active stays within schedule</span>
									@endif
								</div>
							</div>

							{{-- Active Stay Total --}}
							<div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-[#181b19]">
								<div class="flex items-center justify-between">
									<span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Active Stay Total</span>
									@if ($amountTrendPct > 0)
										<span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">+{{ $amountTrendPct }}% vs yesterday</span>
									@elseif ($amountTrendPct < 0)
										<span class="text-[11px] font-semibold text-red-600 dark:text-red-400">-{{ abs($amountTrendPct) }}% vs yesterday</span>
									@else
										<span class="text-[11px] font-medium text-slate-400">0% vs yesterday</span>
									@endif
								</div>
								<div class="mt-2 text-2xl font-bold tabular-nums text-emerald-800 dark:text-emerald-400">₱{{ number_format($totalAmount, 0) }}</div>
								<div class="mt-2.5 border-t border-slate-100 pt-2 text-[11px] text-slate-500 dark:border-white/10 dark:text-slate-400">
									Combined total of checked-in stays
								</div>
							</div>

							{{-- Revenue This Month --}}
							<div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-[#181b19]">
								<div class="flex items-center justify-between">
									<span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Revenue This Month</span>
									@if ($monthTrendPct > 0)
										<span class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">+{{ $monthTrendPct }}% vs last mo</span>
									@elseif ($monthTrendPct < 0)
										<span class="text-[11px] font-semibold text-red-600 dark:text-red-400">-{{ abs($monthTrendPct) }}% vs last mo</span>
									@else
										<span class="text-[11px] font-medium text-slate-400">0% vs last mo</span>
									@endif
								</div>
								<div class="mt-2 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">₱{{ number_format($thisMonthRev, 2) }}</div>
								<div class="mt-2.5 border-t border-slate-100 pt-2 text-[11px] text-slate-500 dark:border-white/10 dark:text-slate-400">
									Month-to-date collected revenue
								</div>
							</div>
						</div>

						{{-- Middle Breakdown Row: Demographics, Age Groups, Pool Activity --}}
						<div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
							{{-- Demographics --}}
							<div id="widgetDemographics" class="scroll-mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-[#181b19]">
								@php
									$totalGuests = $activeCustomers->count();
									$pctMale = $totalGuests > 0 ? round(($guestSummaryMale / $totalGuests) * 100) : 0;
									$pctFem = $totalGuests > 0 ? round(($guestSummaryFemale / $totalGuests) * 100) : 0;
									$pctFor = $totalGuests > 0 ? round(($guestSummaryForeign / $totalGuests) * 100) : 0;
									$pctFil = $totalGuests > 0 ? round(($guestSummaryFilipino / $totalGuests) * 100) : 0;
								@endphp
								<div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-white/10">
									<h4 class="m-0 text-sm font-bold text-slate-900 dark:text-white">Demographics</h4>
									<span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $totalGuests }} active</span>
								</div>

								{{-- Gender Split --}}
								<div class="mt-4">
									<div class="mb-1.5 flex items-center justify-between text-xs">
										<span class="font-semibold text-slate-700 dark:text-slate-200">Gender Split</span>
										<span class="tabular-nums text-slate-500 dark:text-slate-400">{{ $guestSummaryMale }}M / {{ $guestSummaryFemale }}F</span>
									</div>
									<div class="flex h-2.5 w-full overflow-hidden rounded bg-slate-100 dark:bg-white/10">
										<div class="h-full bg-emerald-700 dark:bg-emerald-500" style="width: {{ $pctMale }}%;"></div>
										<div class="h-full bg-amber-500" style="width: {{ $pctFem }}%;"></div>
									</div>
									<div class="mt-2 grid grid-cols-2 gap-3 text-xs">
										<div class="rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2 dark:border-white/10 dark:bg-white/[0.03]">
											<div class="flex items-center justify-between">
												<span class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300"><span class="h-2 w-2 rounded-xs bg-emerald-700 dark:bg-emerald-500"></span>Male</span>
												<strong class="tabular-nums text-slate-900 dark:text-white">{{ $guestSummaryMale }} ({{ $pctMale }}%)</strong>
											</div>
											<div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Fil: {{ $demoMaleFil }} &middot; For: {{ $demoMaleFor }}</div>
										</div>
										<div class="rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2 dark:border-white/10 dark:bg-white/[0.03]">
											<div class="flex items-center justify-between">
												<span class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300"><span class="h-2 w-2 rounded-xs bg-amber-500"></span>Female</span>
												<strong class="tabular-nums text-slate-900 dark:text-white">{{ $guestSummaryFemale }} ({{ $pctFem }}%)</strong>
											</div>
											<div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Fil: {{ $demoFemFil }} &middot; For: {{ $demoFemFor }}</div>
										</div>
									</div>
								</div>

								{{-- Nationality Split --}}
								<div class="mt-5 border-t border-slate-100 pt-4 dark:border-white/10">
									<div class="mb-1.5 flex items-center justify-between text-xs">
										<span class="font-semibold text-slate-700 dark:text-slate-200">Nationality</span>
										<span class="tabular-nums text-slate-500 dark:text-slate-400">{{ $pctFil }}% Local</span>
									</div>
									<div class="flex h-2.5 w-full overflow-hidden rounded bg-slate-100 dark:bg-white/10">
										<div class="h-full bg-emerald-700 dark:bg-emerald-500" style="width: {{ $pctFil }}%;"></div>
										<div class="h-full bg-sky-600" style="width: {{ $pctFor }}%;"></div>
									</div>
									<div class="mt-2 grid grid-cols-2 gap-3 text-xs">
										<div class="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2 dark:border-white/10 dark:bg-white/[0.03]">
											<span class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300"><span class="h-2 w-2 rounded-xs bg-emerald-700 dark:bg-emerald-500"></span>Filipino</span>
											<strong class="tabular-nums text-slate-900 dark:text-white">{{ $guestSummaryFilipino }} ({{ $pctFil }}%)</strong>
										</div>
										<div class="flex items-center justify-between rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2 dark:border-white/10 dark:bg-white/[0.03]">
											<span class="flex items-center gap-1.5 text-slate-600 dark:text-slate-300"><span class="h-2 w-2 rounded-xs bg-sky-600"></span>Foreigner</span>
											<strong class="tabular-nums text-slate-900 dark:text-white">{{ $guestSummaryForeign }} ({{ $pctFor }}%)</strong>
										</div>
									</div>
								</div>
							</div>

							{{-- Age Groups --}}
							<div id="widgetAgeGroups" class="scroll-mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-[#181b19]">
								@php
									$pctKids = $totalGuests > 0 ? round(($ageKids / $totalGuests) * 100) : 0;
									$pctTeen = $totalGuests > 0 ? round(($ageTeen / $totalGuests) * 100) : 0;
									$pctAdult = $totalGuests > 0 ? round(($ageAdult / $totalGuests) * 100) : 0;
									$pctSenior = $totalGuests > 0 ? round(($ageSenior / $totalGuests) * 100) : 0;
								@endphp
								<div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-white/10">
									<h4 class="m-0 text-sm font-bold text-slate-900 dark:text-white">Age Groups</h4>
									<span class="text-xs font-medium text-slate-500 dark:text-slate-400">Share of {{ $totalGuests }} guests</span>
								</div>

								<div class="mt-4 space-y-3.5">
									<div>
										<div class="mb-1 flex items-baseline justify-between text-xs">
											<span class="font-semibold text-slate-700 dark:text-slate-200">Kids <span class="font-normal text-slate-400">(0–12 yrs)</span></span>
											<span class="tabular-nums font-semibold text-slate-900 dark:text-white">{{ $ageKids }} <span class="font-normal text-slate-400">({{ $pctKids }}%)</span></span>
										</div>
										<div class="h-2 w-full overflow-hidden rounded bg-slate-100 dark:bg-white/10">
											<div class="h-full rounded bg-emerald-700 dark:bg-emerald-500" style="width: {{ $pctKids }}%;"></div>
										</div>
										<div class="mt-0.5 text-[11px] text-slate-400">Fil: {{ $ageFilKids }} &middot; For: {{ $ageForKids }}</div>
									</div>

									<div>
										<div class="mb-1 flex items-baseline justify-between text-xs">
											<span class="font-semibold text-slate-700 dark:text-slate-200">Teens <span class="font-normal text-slate-400">(13–17 yrs)</span></span>
											<span class="tabular-nums font-semibold text-slate-900 dark:text-white">{{ $ageTeen }} <span class="font-normal text-slate-400">({{ $pctTeen }}%)</span></span>
										</div>
										<div class="h-2 w-full overflow-hidden rounded bg-slate-100 dark:bg-white/10">
											<div class="h-full rounded bg-emerald-700 dark:bg-emerald-500" style="width: {{ $pctTeen }}%;"></div>
										</div>
										<div class="mt-0.5 text-[11px] text-slate-400">Fil: {{ $ageFilTeen }} &middot; For: {{ $ageForTeen }}</div>
									</div>

									<div>
										<div class="mb-1 flex items-baseline justify-between text-xs">
											<span class="font-semibold text-slate-700 dark:text-slate-200">Adults <span class="font-normal text-slate-400">(18–59 yrs)</span></span>
											<span class="tabular-nums font-semibold text-slate-900 dark:text-white">{{ $ageAdult }} <span class="font-normal text-slate-400">({{ $pctAdult }}%)</span></span>
										</div>
										<div class="h-2 w-full overflow-hidden rounded bg-slate-100 dark:bg-white/10">
											<div class="h-full rounded bg-emerald-700 dark:bg-emerald-500" style="width: {{ $pctAdult }}%;"></div>
										</div>
										<div class="mt-0.5 text-[11px] text-slate-400">Fil: {{ $ageFilAdult }} &middot; For: {{ $ageForAdult }}</div>
									</div>

									<div>
										<div class="mb-1 flex items-baseline justify-between text-xs">
											<span class="font-semibold text-slate-700 dark:text-slate-200">Seniors <span class="font-normal text-slate-400">(60+ yrs)</span></span>
											<span class="tabular-nums font-semibold text-slate-900 dark:text-white">{{ $ageSenior }} <span class="font-normal text-slate-400">({{ $pctSenior }}%)</span></span>
										</div>
										<div class="h-2 w-full overflow-hidden rounded bg-slate-100 dark:bg-white/10">
											<div class="h-full rounded bg-emerald-700 dark:bg-emerald-500" style="width: {{ $pctSenior }}%;"></div>
										</div>
										<div class="mt-0.5 text-[11px] text-slate-400">Fil: {{ $ageFilSenior }} &middot; For: {{ $ageForSenior }}</div>
									</div>
								</div>
							</div>

							{{-- Pool Activity --}}
							<div id="widgetPool" class="scroll-mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-[#181b19]">
								<div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-white/10">
									<h4 class="m-0 text-sm font-bold text-slate-900 dark:text-white">Pool Activity</h4>
									<span class="text-xs font-semibold text-sky-700 dark:text-sky-400">{{ $activeGuestsWithPool }} {{ $activeGuestsWithPool === 1 ? 'swimmer' : 'swimmers' }}</span>
								</div>

								<div class="mt-4 grid grid-cols-3 gap-2.5">
									<div class="rounded-lg border border-slate-100 bg-slate-50/70 p-2.5 dark:border-white/10 dark:bg-white/[0.03]">
										<div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pool Pass</div>
										<div class="mt-1 text-lg font-bold tabular-nums text-sky-700 dark:text-sky-400">{{ $activeGuestsWithPool }}</div>
										<div class="text-[11px] text-slate-400">{{ $poolAccessPct }}%</div>
									</div>
									<div class="rounded-lg border border-slate-100 bg-slate-50/70 p-2.5 dark:border-white/10 dark:bg-white/[0.03]">
										<div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">No Pool</div>
										<div class="mt-1 text-lg font-bold tabular-nums text-slate-700 dark:text-slate-200">{{ $activeGuestsNoPool }}</div>
										<div class="text-[11px] text-slate-400">{{ $noPoolAccessPct }}%</div>
									</div>
									<div class="rounded-lg border border-slate-100 bg-slate-50/70 p-2.5 dark:border-white/10 dark:bg-white/[0.03]">
										<div class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pool Fees</div>
										<div class="mt-1 text-lg font-bold tabular-nums text-emerald-800 dark:text-emerald-400">₱{{ number_format($poolRevenueToday, 0) }}</div>
										<div class="text-[11px] text-slate-400">Active</div>
									</div>
								</div>

								<div class="mt-4">
									<div class="mb-1.5 flex items-center justify-between text-xs">
										<span class="font-medium text-slate-600 dark:text-slate-300">Pool vs Sightseeing</span>
										<span class="tabular-nums text-slate-500 dark:text-slate-400">{{ $poolAccessPct }}% with pool</span>
									</div>
									<div class="flex h-2.5 w-full overflow-hidden rounded bg-slate-100 dark:bg-white/10">
										<div class="h-full bg-sky-600" style="width: {{ $poolAccessPct }}%;"></div>
										<div class="h-full bg-slate-300 dark:bg-slate-600" style="width: {{ $noPoolAccessPct }}%;"></div>
									</div>
								</div>

								<div class="mt-5">
									<div class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Swimmers by Age Group</div>
									<div class="grid grid-cols-4 divide-x divide-slate-200 rounded-lg border border-slate-200 bg-slate-50/50 text-center dark:divide-white/10 dark:border-white/10 dark:bg-white/[0.02]">
										<div class="px-2 py-2">
											<div class="text-[11px] text-slate-500 dark:text-slate-400">Kids</div>
											<div class="mt-0.5 text-sm font-bold tabular-nums text-slate-900 dark:text-white">{{ $activeKidsWithPool }}</div>
										</div>
										<div class="px-2 py-2">
											<div class="text-[11px] text-slate-500 dark:text-slate-400">Teens</div>
											<div class="mt-0.5 text-sm font-bold tabular-nums text-slate-900 dark:text-white">{{ $activeTeensWithPool }}</div>
										</div>
										<div class="px-2 py-2">
											<div class="text-[11px] text-slate-500 dark:text-slate-400">Adults</div>
											<div class="mt-0.5 text-sm font-bold tabular-nums text-slate-900 dark:text-white">{{ $activeAdultsWithPool }}</div>
										</div>
										<div class="px-2 py-2">
											<div class="text-[11px] text-slate-500 dark:text-slate-400">Seniors</div>
											<div class="mt-0.5 text-sm font-bold tabular-nums text-slate-900 dark:text-white">{{ $activeSeniorsWithPool }}</div>
										</div>
									</div>
								</div>
							</div>
						</div>

						{{-- Bottom Row: Checkout Alerts & Upcoming Check-outs --}}
						<div id="widgetCheckoutAlerts" class="scroll-mt-6 rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-[#181b19]">
							<div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
								{{-- Checkout Alerts --}}
								<div class="lg:col-span-5">
									<div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-white/10">
										<h4 class="m-0 text-sm font-bold text-slate-900 dark:text-white">Checkout Alerts</h4>
										<span class="text-xs font-semibold {{ $resSummaryCheckoutDue > 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-500 dark:text-slate-400' }}">
											{{ $resSummaryCheckoutDue }} {{ $resSummaryCheckoutDue === 1 ? 'reservation' : 'reservations' }} due
										</span>
									</div>
									<div class="mt-4 grid grid-cols-2 gap-3">
										<div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-white/10 dark:bg-white/[0.03]">
											<div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Guests Due</div>
											<div class="mt-1 text-2xl font-bold tabular-nums {{ $guestSummaryCheckoutDue > 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-900 dark:text-white' }}">{{ $guestSummaryCheckoutDue }}</div>
										</div>
										<div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-white/10 dark:bg-white/[0.03]">
											<div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Main Guests Due</div>
											<div class="mt-1 text-2xl font-bold tabular-nums {{ $dueMainGuests > 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-900 dark:text-white' }}">{{ $dueMainGuests }}</div>
										</div>
										<div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-white/10 dark:bg-white/[0.03]">
											<div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Single Comp. Due</div>
											<div class="mt-1 text-2xl font-bold tabular-nums {{ $dueSingleCompanions > 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-900 dark:text-white' }}">{{ $dueSingleCompanions }}</div>
										</div>
										<div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-white/10 dark:bg-white/[0.03]">
											<div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Companions Due</div>
											<div class="mt-1 text-2xl font-bold tabular-nums {{ $dueBulkCompanions > 0 ? 'text-red-600 dark:text-red-400' : 'text-slate-900 dark:text-white' }}">{{ $dueBulkCompanions }}</div>
										</div>
									</div>
								</div>

								{{-- Upcoming Check-outs --}}
								<div class="lg:col-span-7 lg:border-l lg:border-slate-200 lg:pl-6 dark:lg:border-white/10">
									<div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-white/10">
										<h4 class="m-0 text-sm font-bold text-slate-900 dark:text-white">Active Stay Timers</h4>
										<button type="button" onclick="document.querySelector('[data-tab-target=&quot;reservation&quot;]')?.click();" class="cursor-pointer bg-transparent p-0 text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">
											View in Reservations &rarr;
										</button>
									</div>

									<div class="mt-4 divide-y divide-slate-100 overflow-hidden rounded-lg border border-slate-200 dark:divide-white/10 dark:border-white/10">
										@forelse (collect($activeReservations ?? [])->take(4) as $res)
											@php
												$primaryGuest = $res->reservationGuests->firstWhere('is_primary_guest', true)?->customer;
												$guestName = $primaryGuest ? trim(($primaryGuest->first_name ?? '') . ' ' . ($primaryGuest->last_name ?? '')) : 'Unknown';
												$amenityNames = $res->reservationAmenities->pluck('amenity.amenities_name')->filter()->unique()->join(', ');
												$entranceLabel = $res->entranceFee
													? 'Entrance' . ($res->entranceFee->pricing_type ? ' · ' . $res->entranceFee->pricing_type : '')
													: '';
											@endphp
											<div class="flex items-center justify-between gap-3 bg-white px-3.5 py-2.5 dark:bg-transparent">
												<div class="min-w-0">
													<div class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $amenityNames ?: ($entranceLabel ?: 'Entrance') }}</div>
													<div class="truncate text-xs text-slate-500 dark:text-slate-400">{{ $guestName }}</div>
												</div>
												<div class="shrink-0 rounded-md border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-200">
													<span class="table-time-left" data-checkout-at="{{ $reservationData[$res->id]['checkout_at'] ?? '' }}"></span>
												</div>
											</div>
										@empty
											<div class="py-8 text-center text-xs text-slate-500 dark:text-slate-400">
												No active check-outs scheduled
											</div>
										@endforelse
									</div>
								</div>
							</div>
						</div>
					</div>

					{{-- RESERVATION TABLE --}}
					<div id="reservationTableSection" class="tab-content-section" style="{{ $currentCheckInTab === 'dashboard' ? 'display: none;' : '' }}">
						<section class="rounded-[var(--radius-lg)] border border-[var(--border)] bg-[var(--surface)] p-5 shadow-[var(--shadow-sm)] relative">

							{{-- Section Header --}}
							<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-[var(--border)] pb-3 mb-2.5">
								<div class="flex items-center gap-2.5">
									<span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300">
										<i class="bi bi-person-check-fill text-sm"></i>
									</span>
									<div>
										<h3 class="m-0 text-sm font-bold text-[var(--ink)]">Check-Ins Management Log</h3>
										<p class="m-0 text-[11px] text-[var(--ink-muted)]">
											<span id="resvResultsCount">Showing {{ $activeReservations->count() }} of {{ $activeReservations->count() }} reservations</span>
											<span id="guestResultsCount" class="sr-only">Showing {{ $activeCustomers->count() }} active guest{{ $activeCustomers->count() === 1 ? '' : 's' }}</span>
										</p>
									</div>
								</div>
							</div>

							{{-- Filter Bar: Search & Quick Actions --}}
							<div class="resv-control-strip mb-2.5 flex flex-wrap items-center justify-between gap-2.5">
								<div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-0">
									{{-- Search Input --}}
									<div class="relative flex-1 min-w-[200px] max-w-xs">
										<i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-xs text-[var(--ink-muted)] pointer-events-none"></i>
										<input
											type="search"
											id="resvSearchInput"
											placeholder="Search ID, guest, amenity..."
											class="h-9 w-full rounded-xl border border-[var(--border)] bg-gray-50 dark:bg-neutral-900/40 pl-8 pr-3 text-xs text-[var(--ink)] placeholder-[var(--ink-muted)] outline-none focus:border-emerald-500 transition-colors"
										>
									</div>

									{{-- Hidden toggle element so scripts referencing it don't break --}}
									<button type="button" id="resvFilterToggle" class="hidden" aria-hidden="true" tabindex="-1"></button>
									<i id="resvFilterChevron" class="hidden"></i>

									<button type="button" class="hidden h-9 items-center justify-center gap-1.5 px-3.5 rounded-xl border border-[var(--border)] bg-white dark:bg-neutral-900 text-xs font-semibold text-[var(--ink-muted)] hover:border-rose-400 hover:text-rose-600 dark:hover:text-rose-400 transition-all cursor-pointer" id="resvFiltersClear">
										<i class="bi bi-x-circle text-xs"></i>
										<span>Clear</span>
									</button>
								</div>
								<div class="flex flex-wrap items-center gap-2">
									<button type="button" id="scanQrBtn" onclick="if (typeof window.openScanQrModal === 'function') { window.openScanQrModal(); } else { const m = document.getElementById('scanQrModal'); if (m) { m.classList.remove('hidden'); m.classList.add('is-open'); m.setAttribute('aria-hidden', 'false'); m.style.display = 'flex'; } }" class="h-9 px-3.5 inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-[var(--border)] bg-gray-50 dark:bg-neutral-900/40 text-xs font-semibold text-[var(--ink)] hover:border-emerald-500 hover:text-emerald-600 dark:hover:text-emerald-400 active:scale-95 transition-all shadow-2xs" title="Scan reservation QR Code" aria-label="QR Code">
										<i class="bi bi-qr-code-scan text-xs"></i>
										<span>QR Code</span>
									</button>
									<button type="button" class="h-9 inline-flex cursor-pointer items-center gap-2 rounded-xl border border-emerald-600 bg-emerald-600 px-3.5 text-xs font-semibold text-white shadow-2xs transition-all hover:bg-emerald-700 active:scale-95" data-open-add-guest-modal="true">
										<i class="bi bi-person-plus-fill text-xs"></i>
										<span>Walk-in Checkin</span>
									</button>
								</div>
							</div>

							{{-- Filter Panel (Matches Staff Reservations 5-column layout) --}}
							<div class="guest-toolbar resv-filter-panel mb-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 items-end gap-2.5 rounded-xl border border-[var(--border)] bg-gray-50/70 dark:bg-neutral-900/40 p-3.5 shadow-2xs" id="resvFilterPanel">
								<label class="grid gap-1.5 text-xs font-semibold text-[var(--ink)] min-w-0">
									<span>Sort by</span>
									<select id="resvSortSelect" class="h-9 w-full appearance-none rounded-xl border border-[var(--border)] bg-white dark:bg-neutral-900 px-3 text-xs text-[var(--ink)] outline-none focus:border-emerald-500 cursor-pointer transition-colors">
										<option value="nearest_checkout" selected>Nearest to Checkout</option>
										<option value="latest_checkout">Latest Checkout</option>
										<option value="checkin_newest">Check-in: Newest First</option>
										<option value="checkin_oldest">Check-in: Oldest First</option>
										<option value="id_desc">Reservation # (High-Low)</option>
										<option value="id_asc">Reservation # (Low-High)</option>
										<option value="guest_name">Main Guest (A-Z)</option>
										<option value="guest_count">Guest Count (High-Low)</option>
									</select>
								</label>
								<label class="grid gap-1.5 text-xs font-semibold text-[var(--ink)] min-w-0">
									<span>Type</span>
									<select id="resvTypeFilter" class="h-9 w-full appearance-none rounded-xl border border-[var(--border)] bg-white dark:bg-neutral-900 px-3 text-xs text-[var(--ink)] outline-none focus:border-emerald-500 cursor-pointer transition-colors">
										<option value="all">All Types</option>
										<option value="walk_in">Walk-in only</option>
										<option value="online">Online only</option>
									</select>
								</label>
								<label class="grid gap-1.5 text-xs font-semibold text-[var(--ink)] min-w-0">
									<span>Amenities</span>
									<select id="resvAmenityFilter" class="h-9 w-full appearance-none rounded-xl border border-[var(--border)] bg-white dark:bg-neutral-900 px-3 text-xs text-[var(--ink)] outline-none focus:border-emerald-500 cursor-pointer transition-colors">
										<option value="all" selected>All Stays</option>
										<option value="with_amenities">With Amenities</option>
										<option value="visit_only">Visit Only</option>
									</select>
								</label>
								<label class="grid gap-1.5 text-xs font-semibold text-[var(--ink)] min-w-0">
									<span>Checkout status</span>
									<select id="resvStatusFilter" class="h-9 w-full appearance-none rounded-xl border border-[var(--border)] bg-white dark:bg-neutral-900 px-3 text-xs text-[var(--ink)] outline-none focus:border-emerald-500 cursor-pointer transition-colors">
										<option value="all">All Status</option>
										<option value="due">Due / Overdue</option>
										<option value="near">&le; 2h Left</option>
										<option value="normal">Active / Regular</option>
									</select>
								</label>
								<div class="grid gap-1.5 text-xs font-semibold text-[var(--ink)] min-w-0">
									<span>Check-in date</span>
									<button type="button" id="resvDateRangeBtn" class="h-9 w-full flex items-center justify-between gap-2 rounded-xl border border-[var(--border)] bg-white dark:bg-neutral-900 px-3 text-xs font-normal text-[var(--ink)] hover:border-emerald-500 transition-colors cursor-pointer">
										<span id="resvDateRangeLabel" class="truncate">Any date</span>
										<i class="bi bi-calendar3 text-xs text-[var(--ink-muted)] shrink-0"></i>
									</button>
								</div>
							</div>

							{{-- Scrollable Table Container --}}
							<div class="overflow-x-auto overflow-y-auto max-h-[460px] rounded-xl border border-[var(--border)] custom-scrollbar" id="staffCheckInsResvTableWrap" style="max-height: 460px;">
								<table class="w-full text-left text-xs border-separate border-spacing-0" id="staffCheckInsResvTable">
									<thead class="sticky top-0 z-10 shadow-xs">
										<tr class="font-semibold text-[var(--ink-muted)]">
											<th class="sticky top-0 z-10 py-3 px-4 whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)]">Reservation</th>
											<th class="sticky top-0 z-10 py-3 px-4 whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)] min-w-[200px]">Main Guest</th>
											<th class="sticky top-0 z-10 py-3 px-4 whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)]">Check-in &amp; Time</th>
											<th class="sticky top-0 z-10 py-3 px-4 whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)] min-w-[180px]">Amenities</th>
											<th class="sticky top-0 z-10 py-3 px-4 text-center whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)]">Guests</th>
											<th class="sticky top-0 z-10 py-3 px-4 text-center whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)]">Status / Time Left</th>
											<th class="sticky top-0 z-10 py-3 px-4 text-center whitespace-nowrap bg-gray-50 dark:bg-neutral-900 border-b border-[var(--border)] w-10"></th>
										</tr>
									</thead>
									<tbody id="checkInsReservationTableBody">
										@forelse ($activeReservations ?? collect() as $reservation)
											@php
												$primaryGuest = $reservation->reservationGuests->firstWhere('is_primary_guest', true)?->customer;
												$rowAmenityNames = $reservation->reservationAmenities->pluck('amenity.amenities_name')->filter()->unique()->join(', ');
												$rowPrimaryName = $primaryGuest ? trim(($primaryGuest->first_name ?? '') . ' ' . ($primaryGuest->last_name ?? '')) : '';
												$guestInitials = $primaryGuest
													? collect(explode(' ', trim(($primaryGuest->first_name ?? '') . ' ' . ($primaryGuest->last_name ?? ''))))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?'
													: '?';
												// Mixed Time badge: multiple amenities spanning different time periods
												$resvTimePeriods = $reservation->reservationAmenities
													->map(fn ($ra) => str_replace([' Aircon', 'Aircon'], '', (string) $ra->pricing_type))
													->filter()
													->unique();
												$isMixedTime = $reservation->reservationAmenities->count() > 1 && $resvTimePeriods->count() > 1;
												$isVisitOnly = $reservation->reservationAmenities->isEmpty();

												$checkoutAtStr = $reservationData[$reservation->id]['checkout_at'] ?? null;
												$checkoutDue = false;
												$checkoutNear = false;
												if ($checkoutAtStr) {
													$coCarbon = \Carbon\Carbon::parse($checkoutAtStr);
													if ($coCarbon->isPast()) {
														$checkoutDue = true;
													} else {
														// Near checkout: 2 hours or below left (<= 120 minutes)
														$diffMinutes = (int) now()->diffInMinutes($coCarbon, false);
														if ($diffMinutes >= 0 && $diffMinutes <= 120) {
															$checkoutNear = true;
														}
													}
												}
												$highlightClass = $checkoutDue ? 'row-checkout-due' : ($checkoutNear ? 'row-checkout-near' : '');

												// Check if any individual amenity is past its checkout time
												$resAmenitiesData = $reservationData[$reservation->id]['reservation_amenities'] ?? [];
												$hasAmenityDue = false;
												$amenityCheckoutTimes = [];
												foreach ($resAmenitiesData as $raData) {
													if (($raData['status'] ?? '') === 'Completed') continue;
													if (!empty($raData['checkout_at'])) {
														$amenityCheckoutTimes[] = $raData['checkout_at'];
														if (\Carbon\Carbon::parse($raData['checkout_at'])->isPast()) {
															$hasAmenityDue = true;
														}
													}
												}

												// Only flag specific amenity due if the entire reservation stay is NOT already due for checkout
												$isSpecificAmenityDue = $hasAmenityDue && !$checkoutDue;

												$totalResGuests = $reservation->reservationGuests->count();
												$remainingResGuests = $reservation->reservationGuests->whereNull('checked_out_at')->count();

												// Pre-compute checkout pill state to avoid layout shifts on initial paint
												$resStatus = strtolower((string)($reservation->status ?? ''));
												$isCheckedOut = in_array($resStatus, ['checked_out', 'checkedout', 'checked-out']);
												$initialTimeLeftStr = '';
												if (!$isCheckedOut && $checkoutAtStr) {
													$coCarbon = \Carbon\Carbon::parse($checkoutAtStr);
													if ($coCarbon->isPast()) {
														$initialTimeLeftStr = 'Time to checkout';
													} else {
														$diffMinutesTotal = max(0, (int) now()->diffInMinutes($coCarbon));
														$diffHours = floor($diffMinutesTotal / 60);
														$remMinutes = $diffMinutesTotal % 60;
														$initialTimeLeftStr = ($diffHours > 0 ? "{$diffHours}h " : '') . "{$remMinutes}m left";
													}
												}
											@endphp
											<tr
												class="reservation-row {{ $highlightClass }} transition-colors hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer select-none"
												data-reservation-id="{{ $reservation->id }}"
												data-reservation-type="{{ $reservation->reservation_type }}"
												data-has-amenities="{{ $isVisitOnly ? 'false' : 'true' }}"
												data-amenity-mode="{{ $isVisitOnly ? 'visit_only' : 'with_amenities' }}"
												data-check-in-date="{{ $reservation->check_in ? \Carbon\Carbon::parse($reservation->check_in)->format('Y-m-d') : '' }}"
												data-checkin-timestamp="{{ $reservation->check_in ? \Carbon\Carbon::parse($reservation->check_in)->timestamp : 0 }}"
												data-checkout-at="{{ $checkoutAtStr ?? '' }}"
												data-checkout-timestamp="{{ $checkoutAtStr ? \Carbon\Carbon::parse($checkoutAtStr)->timestamp : 9999999999 }}"
												data-checkout-status="{{ $checkoutDue ? 'due' : ($checkoutNear ? 'near' : 'normal') }}"
												data-primary-name="{{ strtolower($rowPrimaryName) }}"
												data-amenities-name="{{ strtolower($rowAmenityNames) }}"
												data-amount-total="{{ (float) ($reservation->total_amount ?? 0) }}"
												data-guest-count="{{ $totalResGuests }}"
												data-reservation-search="{{ strtolower(trim($reservation->formatted_id . ' ' . $reservation->id . ' ' . ($reservation->reservation_type === 'walk_in' ? 'walk-in' : 'online') . ' ' . ($isVisitOnly ? 'visit only visit' : 'with amenities') . ' ' . $rowPrimaryName . ' ' . ($reservation->booker_name ?? '') . ' ' . $rowAmenityNames . ' ' . ($reservation->status ?? ''))) }}"
												data-amenity-checkout-times="{{ implode(',', $amenityCheckoutTimes) }}"
												tabindex="0"
												role="button"
												aria-label="View reservation {{ $reservation->formatted_id }}"
												onclick="if (typeof window.openReservationModal === 'function') { window.openReservationModal('{{ $reservation->id }}'); } else if (window.AppPage && typeof window.AppPage['staff_check_ins'] === 'function') { window.AppPage['staff_check_ins'](); window.openReservationModal && window.openReservationModal('{{ $reservation->id }}'); }"
											>
												{{-- Reservation ID & Type --}}
												<td class="py-3 px-4 whitespace-nowrap border-b border-[var(--border)] align-middle">
													<div class="flex items-center gap-1.5">
														<span class="inline-flex items-center gap-0.5 rounded-lg bg-gray-100 dark:bg-neutral-800 px-2 py-0.5 text-xs font-bold text-[var(--ink)] font-mono">
															<i class="bi bi-hash text-[10px] text-[var(--ink-muted)]"></i>{{ $reservation->formatted_id }}
														</span>
														@if($isSpecificAmenityDue)
															<span class="amenity-due-dot inline-block h-2 w-2 shrink-0 rounded-full bg-red-500 shadow-[0_0_6px_rgba(239,68,68,0.7)] animate-pulse" title="A specific amenity in this reservation is due for checkout"></span>
														@endif
													</div>
													<div class="mt-1 flex items-center gap-1.5 text-[11px] text-[var(--ink-muted)]">
														<span>{{ $reservation->reservation_type === 'walk_in' ? 'Walk-in' : 'Online' }}</span>
														@if ($isMixedTime)
															<span class="inline-flex items-center gap-0.5 rounded-full border border-amber-500/20 bg-amber-500/10 px-1.5 py-0.2 text-[10px] font-bold text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">Mixed</span>
														@endif
													</div>
												</td>

												{{-- Main Guest --}}
												<td class="py-3 px-4 border-b border-[var(--border)] align-middle">
													@if ($primaryGuest)
														@php
															$resHasAmenity = (bool) $reservation->reservationAmenities->isNotEmpty();
															$primaryGuestObj = $reservation->reservationGuests->firstWhere('is_primary_guest', true);
															$primaryHasPool = (bool) ($primaryGuestObj?->has_pool_access ?? false);
														@endphp
														<div class="flex items-center gap-2.5">
															<span class="flex h-8 w-8 shrink-0 select-none items-center justify-center rounded-full bg-emerald-900 text-xs font-bold uppercase text-white shadow-xs" title="Main Guest">
																{{ $guestInitials }}
															</span>
															<div class="min-w-0">
																<div class="flex items-center gap-1.5 flex-wrap">
																	<span class="font-bold text-xs text-[var(--ink)] leading-snug">{{ trim(($primaryGuest->first_name ?? '') . ' ' . ($primaryGuest->middle_name ?? '') . ' ' . ($primaryGuest->last_name ?? '')) }}</span>
																	@if($primaryHasPool)
																		<span class="inline-flex items-center gap-1 rounded-full bg-sky-500/15 border border-sky-500/30 px-1.5 py-0.2 text-[10px] font-bold text-sky-800 dark:text-sky-300" title="Pool Access Active"><i class="bi bi-water"></i> Pool</span>
																	@endif
																</div>
															</div>
														</div>
													@else
														<span class="text-xs text-[var(--ink-muted)]">—</span>
													@endif
												</td>

												{{-- Check-in & Time --}}
												<td class="py-3 px-4 whitespace-nowrap border-b border-[var(--border)] align-middle">
													<p class="m-0 font-bold text-xs text-[var(--ink)]">{{ $reservation->check_in ? \Carbon\Carbon::parse($reservation->check_in)->format('M d, Y') : '—' }}</p>
													<p class="m-0 mt-0.5 text-[10px] text-[var(--ink-muted)]">{{ $reservation->check_in ? \Carbon\Carbon::parse($reservation->check_in)->format('h:i A') : '—' }}</p>
												</td>

												{{-- Amenities --}}
												<td class="py-3 px-4 border-b border-[var(--border)] align-middle max-w-[200px]">
													@php
														$amenityNames = $reservation->reservationAmenities->pluck('amenity.amenities_name')->filter()->unique()->join(', ');
													@endphp
													@if ($isVisitOnly)
														<span class="inline-flex items-center gap-1 rounded-full border border-teal-200 bg-teal-50 px-2.5 py-0.5 text-[11px] font-semibold text-teal-700 dark:border-teal-800/40 dark:bg-teal-950/40 dark:text-teal-300" title="Visit Only (No amenities booked)">
															<i class="bi bi-geo-alt-fill text-teal-600 text-[10px]"></i>
															Visit Only
														</span>
													@else
														<div class="flex items-center gap-1.5">
															<span class="text-xs text-[var(--ink-muted)] truncate" title="{{ $amenityNames }}">{{ $amenityNames }}</span>
															@if($isSpecificAmenityDue)
																<span class="amenity-due-dot inline-block h-2 w-2 shrink-0 rounded-full bg-red-500 shadow-[0_0_6px_rgba(239,68,68,0.7)] animate-pulse" title="A specific amenity in this reservation is due for checkout"></span>
															@endif
														</div>
													@endif
												</td>

												{{-- Guests --}}
												<td class="py-3 px-4 text-center whitespace-nowrap border-b border-[var(--border)] align-middle">
													<p class="m-0 font-bold text-xs text-[var(--ink)]">{{ $totalResGuests }} Total</p>
													<p class="m-0 mt-0.5 text-[10px] text-[var(--ink-muted)]">{{ $remainingResGuests }} Remaining</p>
												</td>

												{{-- Status / Time Left --}}
												<td class="py-3 px-4 text-center whitespace-nowrap border-b border-[var(--border)] align-middle">
													<div class="flex items-center justify-center gap-1.5 flex-wrap min-h-[26px]">
														<span class="table-time-left inline-flex items-center gap-1 rounded-lg border px-2.5 py-1 text-xs font-semibold {{ $isCheckedOut ? 'bg-gray-50 text-gray-700 border-gray-200 dark:bg-neutral-800 dark:text-gray-300' : ($checkoutDue ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300' : ($checkoutNear ? 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300' : 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300')) }}" data-checkout-at="{{ $checkoutAtStr ?? '' }}" data-status="{{ $reservation->status ?? '' }}">
															@if ($isCheckedOut)
																Checked Out
															@elseif ($checkoutDue)
																Time to checkout
															@elseif ($initialTimeLeftStr)
																<i class="bi bi-clock text-[10px]"></i>
																<span>{{ $initialTimeLeftStr }}</span>
															@else
																Checked In
															@endif
														</span>
														@if($isSpecificAmenityDue)
															<span class="amenity-due-status-pill inline-flex items-center gap-1 rounded-lg bg-rose-50 border border-rose-200 px-2 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-950/40 dark:text-rose-300" title="One or more specific amenities are time to checkout">
																<span class="h-1.5 w-1.5 rounded-full bg-rose-500 animate-pulse"></span> Amenity Due
															</span>
														@endif
													</div>
												</td>

												{{-- Action chevron --}}
												<td class="py-3 px-4 text-center whitespace-nowrap border-b border-[var(--border)] align-middle text-[var(--ink-muted)]">
													<i class="bi bi-chevron-right text-xs"></i>
												</td>
											</tr>
										@empty
											<tr>
												<td colspan="7" class="py-14 text-center text-xs text-[var(--ink-muted)] border-b border-[var(--border)]">
													<div class="flex flex-col items-center justify-center gap-2">
														<i class="bi bi-calendar-x text-4xl opacity-30"></i>
														<p class="m-0 font-medium text-[var(--ink)]">No active reservations found.</p>
														<p class="m-0 text-[11px] text-[var(--ink-muted)]">There are no checked-in reservations right now.</p>
													</div>
												</td>
											</tr>
										@endforelse
									</tbody>
								</table>
							</div>
						</section>
					</div>
				</div>
			</main>
		</div>
	</div>
	<!-- Modals (Direct children of body) -->
	<div class="guest-modal" id="guestModal" aria-hidden="true" style="z-index: 1100;">
		<div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-modal="true"></div>
		<div class="guest-modal__content relative z-[1] w-full max-w-[720px] max-h-[min(84vh,760px)] overflow-y-auto rounded-2xl bg-glass p-6 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="guestModalTitle">
			<button type="button" class="guest-modal__close absolute right-3 top-3 cursor-pointer border-0 bg-transparent text-2xl text-hp-text" data-close-modal="true" aria-label="Close details">&times;</button>
			<div class="guest-modal__header mb-4 flex items-center gap-3">
				<h3 id="guestModalTitle" class="guest-modal__title m-0 font-display text-xl text-hp-text">Guest Details</h3>
				<span id="guestModalRole" class="guest-modal__role-badge inline-flex items-center rounded-full px-3 py-1.5 text-[0.78rem] font-bold uppercase tracking-[0.04em]"></span>
			</div>
			<div id="guestModalBody" class="guest-modal__body grid gap-4"></div>
			<div class="guest-form__actions mt-6 flex justify-end gap-3" id="guestModalActions">
				<button type="button" class="guest-form__button--secondary cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2.5 text-sm font-semibold text-hp-text transition-all duration-200 hover:bg-glass-hover hover:border-glass-border-strong" data-close-modal="true">Close</button>
				<button type="button" class="guest-form__button cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-hp-green-dark" id="guestCheckOutBtn">Check Out</button>
			</div>
		</div>
	</div>

	<script>
		window.ALL_AMENITIES = @json($amenities ?? []);
		window.SERVER_CURRENT_SESSION = "{{ ($currentPeriod ?? '') === 'nighttime' ? 'Nighttime' : 'Daytime' }}";
		window.SERVER_TODAY = "{{ now()->toDateString() }}";
	</script>

	<div class="guest-modal guest-modal--add" id="addGuestModal" aria-hidden="true">
		<div class="guest-modal__backdrop absolute inset-0 bg-black/55 dark:bg-black/75" data-close-add-modal="true"></div>
		<div class="guest-modal__content walkin-fixed-modal relative z-[1] w-full max-w-[1040px] h-[700px] max-h-[92vh] flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-white/10 dark:bg-[#1a1d1b]" role="dialog" aria-modal="true" aria-labelledby="addGuestModalTitle">
			
			<!-- Modal Header at Top -->
			<div class="guest-modal__header mb-3 shrink-0 flex items-center justify-between gap-3 border-b border-slate-200 pb-3 dark:border-white/10">
				<div>
					<h3 id="addGuestModalTitle" class="m-0 text-base font-bold text-slate-900 dark:text-white">Add Walk-In Reservation</h3>
					<p class="m-0 mt-0.5 text-xs text-slate-500 dark:text-slate-400">Configure stay schedule, select amenities, and register walk-in guests.</p>
				</div>
				<button type="button" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10 dark:hover:text-slate-200" data-close-add-modal="true" aria-label="Close add guest form">
					<i class="bi bi-x-lg text-xs"></i>
				</button>
			</div>

			<form id="addGuestForm" class="guest-form flex flex-col flex-1 min-h-0 overflow-hidden" action="{{ route('staff.checkins.guests.store') }}" method="POST">
				@csrf
				<input type="hidden" name="guest_mode" value="with_primary">
				<input type="hidden" name="reservation_type" id="reservation_type" value="walk_in">
				<input type="hidden" name="check_in" id="check_in" value="{{ now()->toDateString() }}">
				
				<!-- Master Reservation Dates & Sessions -->
				<input type="hidden" name="start_date" id="walkInStartDate" value="{{ now()->toDateString() }}">
				<input type="hidden" name="end_date" id="walkInEndDate" value="{{ now()->toDateString() }}">
				<input type="hidden" name="start_slot" id="walkInStartSlot" value="{{ ($currentPeriod ?? '') === 'nighttime' ? 'Nighttime' : 'Daytime' }}">
				<input type="hidden" name="end_slot" id="walkInEndSlot" value="{{ ($currentPeriod ?? '') === 'nighttime' ? 'Nighttime' : 'Daytime' }}">
				<input type="hidden" name="total_days" id="walkInTotalDays" value="1">
				<input type="hidden" name="time_period" id="time_period" value="{{ $currentPeriod ?? 'daytime' }}">
				<input type="hidden" name="total_amount" id="totalAmountInput" value="0">

				@if ($errors->any())
					<div class="mb-2.5 shrink-0 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2 text-xs font-semibold text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400">
						<ul class="m-0 list-disc pl-5">
							@foreach ($errors->all() as $error)
								<li>{{ $error }}</li>
							@endforeach
						</ul>
					</div>
				@endif
				@if (session('success'))
					<div class="mb-2.5 shrink-0 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-800 dark:border-emerald-800/30 dark:bg-emerald-950/30 dark:text-emerald-300">
						{{ session('success') }}
					</div>
				@endif

				<!-- Master Top Bar -->
				<div class="walkin-compact-topbar mb-3 shrink-0 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 dark:border-white/10 dark:bg-white/[0.03] relative z-20">
					<div class="flex items-center gap-2 flex-wrap min-w-0">
						<!-- 1. Stay Schedule & Duration -->
						<div class="walkin-top-popover-group" tabindex="0">
							<button type="button" class="walkin-pill-btn flex h-8 items-center gap-2 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors cursor-pointer hover:border-slate-400 dark:border-white/15 dark:bg-neutral-900 dark:text-slate-200" id="walkInOpenCalendarBtn">
								<i class="bi bi-calendar3 text-xs text-emerald-700 dark:text-emerald-400"></i>
								<span id="walkInStayCompactText" class="font-semibold text-slate-800 dark:text-slate-100">Today ({{ ($currentPeriod ?? '') === 'nighttime' ? 'Nighttime' : 'Daytime' }})</span>
								<span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">Change</span>
							</button>
							<div class="walkin-top-popover p-3 rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#1f1f1f] shadow-xl min-w-[260px]">
								<div class="mb-1 flex items-center justify-between">
									<span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Stay Schedule & Duration</span>
									<span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">Starts Today</span>
								</div>
								<div class="text-xs font-bold text-slate-900 dark:text-white" id="walkInScheduleSummaryText">Today ({{ ($currentPeriod ?? '') === 'nighttime' ? 'Nighttime' : 'Daytime' }}) — 1 Day</div>
								<div class="text-[11px] text-slate-500 mb-2" id="walkInScheduleDatesText">{{ now()->format('M d, Y') }} ({{ ($currentPeriod ?? '') === 'nighttime' ? 'Nighttime' : 'Daytime' }})</div>
								<button type="button" class="w-full h-8 px-3 rounded-lg bg-[#155e3c] hover:bg-[#114b30] text-white text-xs font-semibold transition-colors cursor-pointer" onclick="document.getElementById('walkInOpenCalendarBtn')?.click()">
									Change Check-Out Date / Session
								</button>
							</div>
						</div>

						<!-- 2. Entrance Fee Policy -->
						<div class="walkin-top-popover-group" tabindex="0">
							<div class="walkin-pill-btn flex h-8 items-center gap-2 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors cursor-pointer hover:border-slate-400 dark:border-white/15 dark:bg-neutral-900 dark:text-slate-200">
								<i class="bi bi-ticket-perforated-fill text-xs text-amber-600 dark:text-amber-400"></i>
								<span id="walkInEntranceCompactText" class="font-semibold text-slate-800 dark:text-slate-100">Entrance: Standard Rate</span>
								<i class="bi bi-chevron-down text-[10px] text-slate-400 transition-transform"></i>
							</div>
							<div class="walkin-top-popover p-3 rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#1f1f1f] shadow-xl min-w-[280px]">
								<label class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-400" for="walkInEntranceOption">
									Entrance Fee Policy
								</label>
								<select name="entrance_option" id="walkInEntranceOption" class="h-8 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
									<option value="all_paid" selected>All Pay Entrance Fee (Standard Rate)</option>
									<option value="specific">Specific Pay (Pick Free Guests)</option>
									<option value="all_free">All Free Entrance (Promo • ₱0.00)</option>
								</select>
								<p class="mt-1.5 m-0 text-[11px] text-slate-500" id="walkInEntranceOptionHelp">All guests pay standard entrance based on age.</p>
							</div>
						</div>

						<!-- 3. Pool Access Policy -->
						<div class="walkin-top-popover-group" tabindex="0">
							<div class="walkin-pill-btn flex h-8 items-center gap-2 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors cursor-pointer hover:border-slate-400 dark:border-white/15 dark:bg-neutral-900 dark:text-slate-200">
								<i class="bi bi-water text-xs text-sky-600 dark:text-sky-400"></i>
								<span id="walkInPoolCompactText" class="font-semibold text-slate-800 dark:text-slate-100">Pool: None</span>
								<i class="bi bi-chevron-down text-[10px] text-slate-400 transition-transform"></i>
							</div>
							<div class="walkin-top-popover p-3 rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-[#1f1f1f] shadow-xl min-w-[280px]">
								<label class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-400" for="walkInPoolOption">
									Pool Access Policy
								</label>
								<select name="pool_option" id="walkInPoolOption" class="h-8 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
									<option value="no_pool" selected>No Pool Access (Default • ₱0.00)</option>
									<option value="specific">Specific Pool Access (Select Guests)</option>
									<option value="all_paid">All Pool Access (Standard Rate)</option>
									<option value="all_free">All Pool Access Free (Promo • ₱0.00)</option>
								</select>
								<input type="hidden" name="include_pool" id="include_pool_legacy" value="0">
								<p class="mt-1.5 m-0 text-[11px] text-slate-500" id="walkInPoolOptionHelp">No pool fee will be charged for any guest.</p>
							</div>
						</div>
					</div>
				</div>

				<!-- Walk-In Modal Body: Two-Column Layout -->
				<div class="walkin-modal-body flex-1 min-h-0 flex flex-row gap-5 items-stretch overflow-hidden">
					<!-- Left Navigation Sidebar -->
					<aside class="walkin-modal-sidebar shrink-0 w-48 lg:w-52 h-full overflow-hidden flex flex-col justify-between pr-4 border-r border-slate-200 dark:border-white/10 pb-1">
						<div class="flex flex-col gap-1">
							<!-- 1. Amenities -->
							<button type="button" class="walkin-tab-btn is-active" data-walkin-target="amenitiesTab">
								<div class="flex items-center gap-2.5 min-w-0">
									<div class="walkin-tab-icon">
										<i class="bi bi-house-door"></i>
									</div>
									<div class="min-w-0 text-left">
										<div class="walkin-tab-title truncate">Amenities</div>
										<div class="walkin-tab-sub truncate">Cottages &amp; rooms</div>
									</div>
								</div>
								<span id="walkInSidebarAmenitiesBadge" class="walkin-tab-badge inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded text-[11px] font-bold shrink-0">0</span>
							</button>

							<!-- 2. Guests -->
							<button type="button" class="walkin-tab-btn" data-walkin-target="guestsTab">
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
									<span id="walkInMainGuestStatus" class="walkin-status-indicator inline-flex items-center justify-center w-5 h-5 rounded border border-slate-300 dark:border-white/20 bg-slate-100 dark:bg-white/10 text-slate-400 text-[11px] font-semibold shrink-0" title="Main guest required"><i class="bi bi-person text-[11px]"></i></span>
									<span id="walkInSidebarCompanionsBadge" class="walkin-tab-badge inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded text-[11px] font-bold shrink-0">0</span>
								</div>
							</button>

							<!-- 3. Fees & Summary -->
							<button type="button" class="walkin-tab-btn" data-walkin-target="feesTab">
								<div class="flex items-center gap-2.5 min-w-0">
									<div class="walkin-tab-icon">
										<i class="bi bi-receipt"></i>
									</div>
									<div class="min-w-0 text-left">
										<div class="walkin-tab-title truncate">Fees &amp; Summary</div>
										<div class="walkin-tab-sub truncate">Totals &amp; checkout</div>
									</div>
								</div>
								<span id="walkInSidebarFeesBadge" class="walkin-tab-fees-badge inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-bold shrink-0">₱0.00</span>
							</button>
						</div>

						<!-- Sidebar Bottom: Total + Submit -->
						<div class="pt-3 border-t border-slate-200 dark:border-white/10 flex flex-col gap-2">
							<div class="flex items-center justify-between px-0.5">
								<span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Total</span>
								<strong class="text-base font-bold text-slate-900 dark:text-white tracking-tight" id="walkInSidebarGrandTotalText">₱0.00</strong>
							</div>
							<button type="submit" class="w-full h-9 cursor-pointer rounded-lg border-0 bg-[#155e3c] px-3 text-xs font-semibold text-white transition-colors hover:bg-[#114b30] flex items-center justify-center gap-1.5" id="sidebarCheckInBtn">
								<i class="bi bi-check2-circle text-sm"></i>
								<span>Check In Walk-In</span>
							</button>
						</div>
					</aside>

					<!-- Right Content Pane -->
					<div class="walkin-modal-content-area flex-1 min-w-0 h-full overflow-y-auto pr-1 flex flex-col justify-between">
						<!-- Pane 1: Amenities -->
						<div class="walkin-tab-pane flex-1 flex flex-col justify-between" id="amenitiesTab">
							<div class="flex-1" id="amenitySection">
								<div class="guest-form__section-header mb-3 flex flex-wrap items-center justify-between gap-2">
									<div>
										<h4 class="m-0 text-sm font-bold text-slate-900 dark:text-white">Amenities</h4>
										<p class="m-0 text-xs text-slate-500 dark:text-slate-400">Add available amenities and customize individual stay schedules.</p>
									</div>
									<button type="button" class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border-0 bg-[#155e3c] px-3.5 text-xs font-semibold text-white transition-colors hover:bg-[#114b30]" id="chooseAmenitiesBtn">
										<i class="bi bi-plus-lg text-xs"></i>
										<span>Select Amenities</span>
									</button>
								</div>
								<!-- Selected Amenities Container -->
								<div id="selectedAmenitiesContainer" class="w-full max-h-[380px] overflow-y-auto pr-1">
									<div class="flex flex-col items-center justify-center p-8 text-center text-slate-500 rounded-lg border border-dashed border-slate-300 bg-slate-50/50 dark:border-white/15 dark:bg-white/[0.02]" id="noAmenitiesNotice">
										<i class="bi bi-house-door text-2xl mb-1 text-slate-400"></i>
										<span class="text-xs">No amenities selected yet. Click "Select Amenities" to add rooms or cottages.</span>
									</div>
								</div>
								<!-- Hidden inputs container for selected amenities form submission -->
								<div id="amenitiesHiddenInputs"></div>
							</div>
							<!-- Tab Footer -->
							<div class="pt-3 mt-auto border-t border-slate-200 dark:border-white/10 flex items-center justify-end">
								<button type="button" class="walkin-step-btn inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10 cursor-pointer transition-colors" data-step-to="guestsTab">
									<span>Next: Guests</span>
									<i class="bi bi-arrow-right"></i>
								</button>
							</div>
						</div>

						<!-- Pane 2: Guests (Merged Main Guest + Companions) -->
						<div class="walkin-tab-pane flex-1 flex flex-col justify-between" id="guestsTab" style="display: none;">
							<div class="flex-1 overflow-y-auto pr-1">
								<!-- Hidden inputs mirror for primary guest inside addGuestForm -->
								<div id="primaryGuestHiddenInputs"></div>
								<input type="checkbox" name="primary_guest[is_free_entrance]" id="primary_is_free_entrance" class="hidden" value="1" form="addGuestForm">
								<input type="checkbox" name="primary_guest[has_pool_access]" id="primary_has_pool_access" class="hidden" value="1" form="addGuestForm">

								<!-- SECTION A: Main Guest -->
								<div class="mb-4">
									<div class="guest-form__section-header mb-2 flex items-center justify-between">
										<h4 class="m-0 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Main Guest (Primary Booker)</h4>
									</div>

									<!-- Clickable Main Guest Card -->
									<div id="mainGuestCard" class="group relative cursor-pointer rounded-lg border border-slate-200 bg-slate-50/70 p-3.5 transition-colors hover:border-slate-300 dark:border-white/10 dark:bg-white/[0.02]" role="button" tabindex="0" title="Click to fill up main guest information">
										<!-- Empty State -->
										<div id="mainGuestEmptyState" class="flex items-center justify-between gap-3">
											<div class="flex items-center gap-3 min-w-0">
												<div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:border-white/10 dark:bg-white/5">
													<i class="bi bi-person-plus text-base"></i>
												</div>
												<div class="min-w-0">
													<div class="flex items-center gap-2 flex-wrap">
														<span class="font-bold text-xs text-slate-900 dark:text-white">Main Guest</span>
														<span id="mainGuestCardRequiredBadge" class="inline-flex items-center rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-slate-600 dark:border-white/15 dark:bg-white/10 dark:text-slate-300">
															Required
														</span>
													</div>
													<p class="m-0 text-xs text-slate-500 mt-0.5">Not added yet — Click to fill up main guest information</p>
												</div>
											</div>
											<div class="shrink-0">
												<span class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition-colors group-hover:border-slate-400 dark:border-white/15 dark:bg-white/10 dark:text-slate-200">
													<i class="bi bi-plus-lg text-xs"></i>
													<span>Add Main Guest</span>
												</span>
											</div>
										</div>

										<!-- Filled State (Initially Hidden) -->
										<div id="mainGuestFilledState" class="hidden items-center justify-between gap-3">
											<div class="flex items-center gap-3 min-w-0 flex-1">
												<div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#155e3c] text-white text-sm">
													<i class="bi bi-person-check"></i>
												</div>
												<div class="min-w-0 flex-1">
													<div class="flex items-center gap-2 flex-wrap">
														<span id="mainGuestCardName" class="font-bold text-xs text-slate-900 dark:text-white truncate"></span>
														<span id="mainGuestCardRateBadge" class="rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[11px] font-semibold text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-200">Adult Rate</span>
														<span id="mainGuestCardNationality" class="rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[11px] font-medium text-slate-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-300">Filipino</span>
														<span id="mainGuestCardAmenity" class="hidden rounded border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-[11px] font-semibold text-emerald-800 dark:border-emerald-800/40 dark:bg-emerald-950/30 dark:text-emerald-300"></span>
													</div>
													<div class="flex items-center gap-3 text-xs text-slate-500 mt-0.5 flex-wrap">
														<span id="mainGuestCardDetails"></span>
														<span id="mainGuestCardContact" class="truncate"></span>
													</div>
												</div>
											</div>
											<div class="shrink-0 flex items-center gap-2">
												<!-- Specific Entrance & Pool Toggles -->
												<div id="mainGuestCardTogglesWrap" class="flex items-center gap-1.5">
													<span id="mainGuestCardEntranceBadgeWrap"></span>
													<span id="mainGuestCardPoolBadgeWrap"></span>
												</div>
												<button type="button" class="inline-flex h-8 items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-white/10 dark:text-slate-200 transition-colors cursor-pointer" id="editMainGuestBtn">
													<i class="bi bi-pencil-square"></i>
													<span>Edit</span>
												</button>
											</div>
										</div>
									</div>
								</div>

								<div class="border-t border-slate-200 dark:border-white/10 my-3"></div>

								<!-- SECTION B: Companion List -->
								<div id="companionSection">
									<div class="guest-form__section-header mb-3 flex flex-wrap items-center justify-between gap-2">
										<div>
											<div class="flex items-center gap-2">
												<h4 class="m-0 text-sm font-bold text-slate-900 dark:text-white">Companions</h4>
												<span id="walkInCompanionCountBadge" class="rounded border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:border-white/10 dark:bg-white/10 dark:text-slate-200">0 companions</span>
											</div>
											<p class="m-0 text-xs text-slate-500 dark:text-slate-400">Register additional guests individually or add groups.</p>
										</div>
										<div class="flex items-center gap-2">
											<button type="button" id="toggleCompanionFilterBtn" class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10 transition-colors" title="Toggle Search & Filters">
												<i class="bi bi-funnel text-xs"></i>
												<span>Filter &amp; Search</span>
											</button>
											<button type="button" class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border-0 bg-[#155e3c] px-3.5 text-xs font-semibold text-white transition-colors hover:bg-[#114b30]" id="addCompanionBtn">
												<i class="bi bi-person-plus text-xs"></i>
												<span>Add Companions</span>
											</button>
										</div>
									</div>
									<div id="companionFilterToolbar" class="mb-3 hidden flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 p-2.5 dark:border-white/10 dark:bg-white/[0.03]">
										<div class="relative flex-1 min-w-[170px]">
											<i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
											<input type="text" id="companionSearchInput" placeholder="Search single companion..." class="h-8 w-full rounded-lg border border-slate-300 bg-white pl-8 pr-3 text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
										</div>
										<div class="w-auto min-w-[110px]">
											<select id="companionFilterGender" class="h-8 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
												<option value="">All Genders</option>
												<option value="Male">Male</option>
												<option value="Female">Female</option>
											</select>
										</div>
										<div class="w-auto min-w-[125px]">
											<select id="companionFilterAgeGroup" class="h-8 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-medium text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
												<option value="">All Age Groups</option>
												<option value="0-12">Kids (0-12)</option>
												<option value="13-17">Teens (13-17)</option>
												<option value="18-59">Adults (18-59)</option>
												<option value="60+">Seniors (60+)</option>
											</select>
										</div>
										<button type="button" id="companionFilterResetBtn" class="hidden h-8 items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-600 hover:text-red-600 dark:border-white/15 dark:bg-transparent dark:text-slate-300 transition-colors cursor-pointer" title="Reset filters">
											<i class="bi bi-x-circle"></i>
											<span>Reset</span>
										</button>
									</div>
									<div id="companionList" class="guest-companion-list grid gap-2 max-h-[350px] overflow-y-auto overflow-x-hidden pr-1"></div>
									<div id="companionHiddenFields"></div>
								</div>
							</div>
							<!-- Tab Footer -->
							<div class="pt-3 mt-auto border-t border-slate-200 dark:border-white/10 flex items-center justify-between">
								<button type="button" class="walkin-step-btn inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10 cursor-pointer transition-colors" data-step-to="amenitiesTab">
									<i class="bi bi-arrow-left"></i>
									<span>Amenities</span>
								</button>
								<button type="button" class="walkin-step-btn inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10 cursor-pointer transition-colors" data-step-to="feesTab">
									<span>Next: Fees &amp; Summary</span>
									<i class="bi bi-arrow-right"></i>
								</button>
							</div>
						</div>

						<!-- Pane 3: Fees & Summary -->
						<div class="walkin-tab-pane flex-1 flex flex-col justify-between" id="feesTab" style="display: none;">
							<div class="flex-1">
								<div class="guest-form__section-header mb-3 flex items-center justify-between">
									<div>
										<h4 class="m-0 text-sm font-bold text-slate-900 dark:text-white">Fees &amp; Summary</h4>
										<p class="m-0 text-xs text-slate-500 dark:text-slate-400">Review entrance fees, pool access, amenities subtotal, and extra charges.</p>
									</div>
								</div>

								<div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 mb-4">
									<!-- Entrance & Pool Breakdown -->
									<div class="rounded-lg border border-slate-200 bg-slate-50/60 p-4 dark:border-white/10 dark:bg-white/[0.02]">
										<div class="text-xs font-bold text-slate-900 dark:text-white mb-2.5">Entrance &amp; Pool Fees</div>
										<div class="flex flex-col gap-2 text-xs text-slate-600 dark:text-slate-300">
											<div class="flex justify-between">
												<span>Adult Entrance:</span>
												<strong class="text-slate-900 dark:text-white" id="adultEntranceFee">₱0.00</strong>
											</div>
											<div class="flex justify-between">
												<span>Child Entrance:</span>
												<strong class="text-slate-900 dark:text-white" id="childEntranceFee">₱0.00</strong>
											</div>
											<div class="flex justify-between">
												<span>Pool Fee:</span>
												<strong class="text-slate-900 dark:text-white" id="poolFee">₱0.00</strong>
											</div>
											<div class="flex justify-between border-t border-slate-200 dark:border-white/10 pt-2 font-bold">
												<span class="text-slate-900 dark:text-white">Entrance Subtotal:</span>
												<strong class="text-[#155e3c] dark:text-emerald-400" id="totalEntranceFee">₱0.00</strong>
											</div>
										</div>
									</div>

									<!-- Amenities & Extra Head Breakdown -->
									<div class="rounded-lg border border-slate-200 bg-slate-50/60 p-4 flex flex-col justify-between dark:border-white/10 dark:bg-white/[0.02]">
										<div>
											<div class="text-xs font-bold text-slate-900 dark:text-white mb-2.5">Amenities &amp; Extras</div>
											<div class="flex flex-col gap-2 text-xs text-slate-600 dark:text-slate-300">
												<div class="flex justify-between">
													<span>Amenities Subtotal:</span>
													<strong class="text-slate-900 dark:text-white" id="walkInAmenitiesSubtotal">₱0.00</strong>
												</div>
												<div id="walkInExtraHeadFeeSummaryWrap" class="flex justify-between" style="display: none;">
													<span>Extra Head Fee:</span>
													<strong class="text-slate-900 dark:text-white" id="walkInExtraHeadSubtotal">₱0.00</strong>
												</div>
											</div>
										</div>
										<div class="mt-3 rounded border border-slate-200 bg-white p-2.5 text-[11px] text-slate-500 dark:border-white/10 dark:bg-white/5 dark:text-slate-400">
											Policy &amp; stay range can be adjusted anytime at the top bar.
										</div>
									</div>
								</div>
							</div>

							<!-- Overall Total Bar & Actions -->
							<div class="mt-auto flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 dark:border-white/10 dark:bg-white/[0.03]">
								<div>
									<div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Grand Total Amount</div>
									<div class="text-xl font-bold text-slate-900 dark:text-white" id="reservationTotal">₱0.00</div>
								</div>
								<div class="guest-form__actions flex flex-wrap gap-2">
									<button type="button" class="walkin-step-btn inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10 cursor-pointer transition-colors" data-step-to="guestsTab">
										<i class="bi bi-arrow-left"></i>
										<span>Guests</span>
									</button>
								</div>
							</div>
						</div>
					</div>
				</div>
			</form>
		</div>
	</div>

				<!-- Walk-In Main Guest Fill Up Modal -->
				<div class="guest-modal guest-modal--compact fixed inset-0 hidden items-center justify-center p-4" id="walkInMainGuestModal" aria-hidden="true" style="z-index: 1250 !important;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/55 dark:bg-black/75" data-close-main-guest-modal="true"></div>
					<div class="guest-modal__content relative z-[1] flex w-full max-w-[640px] max-h-[90vh] flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl dark:border-white/10 dark:bg-[#1a1d1b]" style="padding: 0 !important;" role="dialog" aria-modal="true" aria-labelledby="walkInMainGuestModalTitle">
						<!-- MODAL HEADER -->
						<div class="flex shrink-0 items-center justify-between border-b border-slate-200 px-6 py-4 dark:border-white/10">
							<div>
								<h3 id="walkInMainGuestModalTitle" class="m-0 text-base font-bold text-slate-900 dark:text-white">Main Guest Information</h3>
								<p class="m-0 mt-0.5 text-xs text-slate-500 dark:text-slate-400">Fill out the primary booker / walk-in contact information.</p>
							</div>
							<button type="button" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10 dark:hover:text-slate-200" data-close-main-guest-modal="true" aria-label="Close form">
								<i class="bi bi-x-lg text-xs"></i>
							</button>
						</div>

						<!-- MODAL BODY -->
						<div class="flex-1 overflow-y-auto px-6 py-4">
							<div id="primaryGuestFormFields" class="space-y-3.5">
								<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
									<div class="grid gap-1">
										<label class="text-xs font-semibold text-slate-700 dark:text-slate-200 whitespace-nowrap" for="primary_first_name">First name <span class="text-red-500">*</span></label>
										<input type="text" form="addGuestForm" name="primary_guest[first_name]" id="primary_first_name" placeholder="Enter first name" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
									</div>
									<div class="grid gap-1">
										<label class="text-xs font-semibold text-slate-700 dark:text-slate-200 whitespace-nowrap" for="primary_middle_name">Middle name <span class="text-slate-400 font-normal">(optional)</span></label>
										<input type="text" form="addGuestForm" name="primary_guest[middle_name]" id="primary_middle_name" placeholder="Optional" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
									</div>
									<div class="grid gap-1">
										<label class="text-xs font-semibold text-slate-700 dark:text-slate-200 whitespace-nowrap" for="primary_last_name">Last name <span class="text-red-500">*</span></label>
										<input type="text" form="addGuestForm" name="primary_guest[last_name]" id="primary_last_name" placeholder="Enter last name" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
									</div>
								</div>

								<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
									<div class="grid gap-1">
										<div class="flex h-5 items-center justify-between gap-1">
											<label class="text-xs font-semibold text-slate-700 dark:text-slate-200 whitespace-nowrap" for="primary_age">Age <span class="text-red-500">*</span></label>
											<span id="primaryAgeBadge" class="rounded border border-slate-200 bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-700 dark:border-white/10 dark:bg-white/10 dark:text-slate-200">Adult Rate</span>
										</div>
										<input type="number" form="addGuestForm" name="primary_guest[age]" id="primary_age" min="0" placeholder="Age in years" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
									</div>
									<div class="grid gap-1">
										<div class="flex h-5 items-center">
											<label class="text-xs font-semibold text-slate-700 dark:text-slate-200 whitespace-nowrap" for="primary_gender">Gender <span class="text-red-500">*</span></label>
										</div>
										<select form="addGuestForm" name="primary_guest[gender]" id="primary_gender" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs text-slate-900 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
											<option value="" disabled selected>Select gender</option>
											<option value="Male">Male</option>
											<option value="Female">Female</option>
										</select>
									</div>
									<div class="grid gap-1">
										<div class="flex h-5 items-center">
											<label class="text-xs font-semibold text-slate-700 dark:text-slate-200 whitespace-nowrap" for="primaryGuestIsForeigner">Nationality <span class="text-red-500">*</span></label>
										</div>
										<select form="addGuestForm" name="primary_guest[is_foreigner]" id="primaryGuestIsForeigner" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs text-slate-900 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
											<option value="0" selected>Filipino</option>
											<option value="1">Foreigner</option>
										</select>
									</div>
								</div>

								<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
									<div class="grid gap-1">
										<label class="text-xs font-semibold text-slate-700 dark:text-slate-200" for="primary_phone">Phone Number <span class="text-red-500">*</span></label>
										<input type="text" form="addGuestForm" name="primary_guest[phone]" id="primary_phone" placeholder="09xxxxxxxxx" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
									</div>
									<div class="grid gap-1">
										<label class="text-xs font-semibold text-slate-700 dark:text-slate-200" for="primary_email">Email Address <span class="text-red-500">*</span></label>
										<input type="email" form="addGuestForm" name="primary_guest[email]" id="primary_email" placeholder="example@email.com" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
									</div>
								</div>

								<div class="grid gap-1" id="walkInPrimaryAmenityWrap" style="display: none;">
									<label class="text-xs font-semibold text-slate-700 dark:text-slate-200" for="primary_amenity_id">Assign to Amenity</label>
									<select form="addGuestForm" name="primary_guest[amenity_id]" id="primary_amenity_id" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs text-slate-900 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
										<option value="" selected>No amenity</option>
									</select>
								</div>

								<div id="walkInPrimaryPoolAccessRow" class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 dark:border-white/10 dark:bg-white/[0.03]">
									<div class="min-w-0 pr-3">
										<p class="m-0 text-xs font-semibold text-slate-900 dark:text-white">Main Guest Pool Access</p>
										<p class="m-0 text-[11px] text-slate-500 dark:text-slate-400" id="walkInPrimaryPoolHint">Include pool pass for the main guest (standard rate applies if no amenity benefit).</p>
									</div>
									<input type="checkbox" id="walkInModalPrimaryHasPool" class="h-4 w-4 accent-[#155e3c] cursor-pointer shrink-0">
								</div>

								<!-- Walk-In Privacy & Notification Preferences -->
								<div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3.5 space-y-2.5 dark:border-white/10 dark:bg-white/[0.02]">
									<div>
										<p class="m-0 text-xs font-bold text-slate-900 dark:text-white">Privacy &amp; Notifications</p>
										<p class="m-0 text-[11px] text-slate-500 dark:text-slate-400">Choose whether automated SMS and email receipts are sent to this guest.</p>
									</div>

									<div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
										<label class="flex items-start gap-2.5 rounded-lg border border-slate-200 bg-white p-2.5 cursor-pointer hover:border-slate-300 dark:border-white/10 dark:bg-neutral-900 transition-colors">
											<input type="checkbox" id="walkInAllowSms" name="allow_sms" value="1" checked form="addGuestForm" class="mt-0.5 h-4 w-4 accent-[#155e3c] cursor-pointer shrink-0">
											<div class="min-w-0">
												<span class="block text-xs font-semibold text-slate-900 dark:text-white">Allow SMS Messages</span>
												<span class="block text-[11px] text-slate-500 dark:text-slate-400 leading-tight">SMS alerts &amp; confirmations</span>
											</div>
										</label>

										<label class="flex items-start gap-2.5 rounded-lg border border-slate-200 bg-white p-2.5 cursor-pointer hover:border-slate-300 dark:border-white/10 dark:bg-neutral-900 transition-colors">
											<input type="checkbox" id="walkInAllowEmail" name="allow_email" value="1" checked form="addGuestForm" class="mt-0.5 h-4 w-4 accent-[#155e3c] cursor-pointer shrink-0">
											<div class="min-w-0">
												<span class="block text-xs font-semibold text-slate-900 dark:text-white">Allow Email Notifications</span>
												<span class="block text-[11px] text-slate-500 dark:text-slate-400 leading-tight">Checkout receipts &amp; updates</span>
											</div>
										</label>
									</div>
								</div>
							</div>

							<!-- Validation error message in modal -->
							<div id="mainGuestModalError" class="hidden mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400">
								Please enter all required fields.
							</div>
						</div>

						<!-- MODAL FOOTER -->
						<div class="flex shrink-0 items-center justify-end gap-2 border-t border-slate-200 bg-slate-50 px-6 py-3.5 dark:border-white/10 dark:bg-white/[0.03]">
							<button type="button" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10" data-close-main-guest-modal="true">Cancel</button>
							<button type="button" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border-0 bg-[#155e3c] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#114b30]" id="saveMainGuestBtn">Save Main Guest</button>
						</div>
					</div>
				</div>

				<!-- Walk-In Range Calendar Modal -->
				<div class="guest-modal" id="walkInCalendarModal" aria-hidden="true" style="z-index: 1250 !important;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-walkin-calendar="true"></div>
					<div class="guest-modal__content relative z-[1] flex w-full max-w-[560px] max-h-[90vh] flex-col overflow-hidden rounded-xl border border-slate-200 bg-white p-0 shadow-xl dark:border-white/10 dark:bg-neutral-900" role="dialog" aria-modal="true" aria-labelledby="walkInCalendarModalTitle">
						<!-- Modal Header -->
						<div class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-200 px-5 py-3.5 dark:border-white/10">
							<div class="min-w-0">
								<h3 id="walkInCalendarModalTitle" class="m-0 text-base font-semibold text-slate-900 dark:text-white">Stay Dates</h3>
								<p class="m-0 mt-0.5 text-xs text-slate-500 dark:text-slate-400">Check-in starts today. Pick your check-out date and session.</p>
							</div>
							<div class="flex shrink-0 items-center gap-2">
								<span class="rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-200" id="walkInCalCurrentBadge">1D Stay</span>
								<button type="button" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10 dark:hover:text-slate-200" data-close-walkin-calendar="true" aria-label="Close calendar">
									<i class="bi bi-x-lg text-xs"></i>
								</button>
							</div>
						</div>

						<!-- Modal Body -->
						<div class="flex-1 overflow-y-auto px-5 py-4 space-y-3.5">
							<div id="walkInCalAttachedNotice" class="hidden rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] font-medium text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300"></div>

							<!-- Check-In & Check-Out Summary -->
							<div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
								<div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 dark:border-white/10 dark:bg-white/[0.03]">
									<div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Check-In (Today)</div>
									<div class="mt-0.5 text-xs font-semibold leading-snug text-slate-900 dark:text-white" id="walkInTopCheckInText">
										{{ now()->format('M d, Y') }} · {{ ($currentPeriod ?? '') === 'nighttime' ? 'Nighttime (8:00 PM)' : 'Daytime (8:00 AM)' }}
									</div>
								</div>

								<div class="rounded-lg border border-emerald-600/25 bg-emerald-50/60 px-3 py-2 dark:border-emerald-500/30 dark:bg-emerald-500/10">
									<div class="text-[11px] font-medium text-emerald-800 dark:text-emerald-300">Check-Out</div>
									<div class="mt-0.5 text-xs font-semibold leading-snug text-slate-900 dark:text-white" id="walkInTopCheckoutFullText">
										{{ (($currentPeriod ?? '') === 'nighttime' ? now()->addDay() : now())->format('M d, Y') }} · {{ ($currentPeriod ?? '') === 'nighttime' ? '8:00 AM (Next Morning)' : '5:00 PM (Daytime)' }}
									</div>
								</div>
							</div>

							<!-- Check-Out Session Selector -->
							<div class="flex flex-wrap items-center justify-between gap-2.5">
								<span class="text-xs font-medium text-slate-700 dark:text-slate-300">Check-out session</span>
								<div class="flex items-center gap-2" id="walkInEndSlotGroup">
									<button type="button" class="session-pill-btn whitespace-nowrap" data-slot-type="end" data-slot-val="Daytime">
										<i class="bi bi-sun-fill text-xs text-amber-500"></i>
										<span>Daytime (5 PM)</span>
									</button>
									<button type="button" class="session-pill-btn whitespace-nowrap" data-slot-type="end" data-slot-val="Nighttime">
										<i class="bi bi-moon-stars-fill text-xs text-indigo-400"></i>
										<span>Nighttime (8 AM)</span>
									</button>
								</div>
							</div>

							<!-- Calendar -->
							<div class="rounded-lg border border-slate-200 bg-white p-3 dark:border-white/10 dark:bg-white/[0.02]">
								<div class="mb-2 flex items-center justify-between gap-2">
									<button type="button" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-base leading-none text-slate-600 transition-colors hover:bg-slate-50 dark:border-white/12 dark:bg-white/5 dark:text-slate-200 dark:hover:bg-white/10" id="walkInCalPrev" aria-label="Previous month">&lsaquo;</button>
									<div class="flex min-w-0 items-center gap-2">
										<div class="text-sm font-semibold capitalize text-slate-900 dark:text-white" id="walkInCalTitle">&mdash;</div>
										<select class="h-7 cursor-pointer rounded-md border border-slate-200 bg-white px-2 text-xs font-semibold text-slate-700 focus:border-[#155e3c] focus:outline-none dark:border-white/12 dark:bg-neutral-800 dark:text-slate-200" id="walkInCalYear" aria-label="Select year"></select>
									</div>
									<button type="button" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-base leading-none text-slate-600 transition-colors hover:bg-slate-50 dark:border-white/12 dark:bg-white/5 dark:text-slate-200 dark:hover:bg-white/10" id="walkInCalNext" aria-label="Next month">&rsaquo;</button>
								</div>

								<div class="grid grid-cols-7 gap-1 border-b border-slate-100 pb-1.5 dark:border-white/5">
									<span class="text-center text-[11px] font-semibold uppercase tracking-wide text-slate-400">Su</span>
									<span class="text-center text-[11px] font-semibold uppercase tracking-wide text-slate-400">Mo</span>
									<span class="text-center text-[11px] font-semibold uppercase tracking-wide text-slate-400">Tu</span>
									<span class="text-center text-[11px] font-semibold uppercase tracking-wide text-slate-400">We</span>
									<span class="text-center text-[11px] font-semibold uppercase tracking-wide text-slate-400">Th</span>
									<span class="text-center text-[11px] font-semibold uppercase tracking-wide text-slate-400">Fr</span>
									<span class="text-center text-[11px] font-semibold uppercase tracking-wide text-slate-400">Sa</span>
								</div>

								<div class="edit-calendar__grid relative mt-1.5 grid min-h-[180px] grid-cols-7 gap-1" id="walkInCalGrid"></div>

								<div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2 text-[11px] text-slate-500 dark:border-white/10 dark:text-slate-400">
									<div class="flex flex-wrap items-center gap-3">
										<span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-[#155e3c]"></span> Selected</span>
										<span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-slate-300 dark:bg-white/25"></span> Available</span>
										<span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-rose-500"></span> Booked</span>
									</div>
									<span id="walkInCalStepHelp" class="font-medium text-slate-600 dark:text-slate-300">Click date to set Check-Out</span>
								</div>
							</div>
						</div>

						<!-- Modal Footer -->
						<div class="flex shrink-0 items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-5 py-3 dark:border-white/10 dark:bg-white/[0.03]">
							<div class="min-w-0">
								<div class="truncate text-xs font-semibold text-slate-800 dark:text-white" id="walkInCalCheckoutDateText">
									Check-Out: {{ now()->addDay()->format('M d, Y') }} · 8:00 AM (Next Morning)
								</div>
								<div class="truncate text-[11px] text-slate-500 dark:text-slate-400" id="walkInCalSummaryScheduleText">
									1 Day Stay (1 Nighttime) • Check-In: {{ now()->format('M d, Y') }}
								</div>
							</div>
							<div class="flex shrink-0 items-center gap-2">
								<!-- Hidden legacy elements for JS compatibility -->
								<div id="walkInCalSummaryText" class="hidden"></div>
								<div id="walkInCalSpanText" class="hidden"></div>
								<button type="button" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10" data-close-walkin-calendar="true">Cancel</button>
								<button type="button" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border-0 bg-[#155e3c] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#114b30] whitespace-nowrap" id="walkInCalApplyBtn">Apply Schedule</button>
							</div>
						</div>
					</div>
				</div>

				<!-- Walk-In Per-Amenity Schedule Customizer Modal -->
				<div class="guest-modal guest-modal--compact" id="walkInAmenityScheduleModal" aria-hidden="true" style="z-index: 1250 !important;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-walkin-amenity-schedule="true"></div>
					<div class="guest-modal__content guest-modal__content--compact relative z-[1] w-full max-w-[500px] max-h-[min(84vh,760px)] overflow-y-auto rounded-2xl bg-glass p-6 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="walkInAmenityScheduleTitle">
						<button type="button" class="guest-modal__close group absolute right-3 top-3 cursor-pointer w-8 h-8 rounded-full border border-gray-300/80 bg-white/80 hover:bg-red-50 hover:border-red-300 text-gray-500 hover:text-red-600 dark:border-white/15 dark:bg-white/10 dark:text-gray-300 dark:hover:bg-red-950/40 dark:hover:border-red-800/60 dark:hover:text-red-400 flex items-center justify-center transition-all duration-200 shadow-xs hover:scale-105 active:scale-95 z-10" data-close-walkin-amenity-schedule="true" aria-label="Close schedule form">
							<i class="bi bi-x-lg text-xs font-bold transition-transform duration-200 group-hover:rotate-90"></i>
						</button>
						<h3 id="walkInAmenityScheduleTitle" class="guest-modal__title m-0 font-display text-xl text-hp-text">Customize Amenity Stay</h3>
						<input type="hidden" id="walkInAmenityScheduleAmenityId" value="">
						
						<!-- Allowed Range Notice -->
						<div id="walkInAmenityScheduleAllowedRangeHint" class="mt-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3 text-xs text-emerald-800 dark:text-emerald-300">
							<strong>Allowed Stay Window:</strong> <span id="walkInAmenityScheduleRangeText">—</span>
						</div>

						<div class="mt-4 grid gap-4">
							<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
								<div class="grid gap-1.5">
									<label class="text-xs font-bold uppercase tracking-wider text-hp-text-muted" for="walkInAmenityStartDate">Check-In Date</label>
									<input type="date" id="walkInAmenityStartDate" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2 text-sm text-hp-text transition-colors duration-300 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
								</div>
								<div class="grid gap-1.5">
									<label class="text-xs font-bold uppercase tracking-wider text-hp-text-muted" for="walkInAmenityStartSlot">Check-In Session</label>
									<select id="walkInAmenityStartSlot" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2 text-sm text-hp-text transition-colors duration-300 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
										<option value="Daytime">Daytime</option>
										<option value="Nighttime">Nighttime</option>
									</select>
								</div>
							</div>

							<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
								<div class="grid gap-1.5">
									<label class="text-xs font-bold uppercase tracking-wider text-hp-text-muted" for="walkInAmenityEndDate">Check-Out Date</label>
									<input type="date" id="walkInAmenityEndDate" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2 text-sm text-hp-text transition-colors duration-300 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
								</div>
								<div class="grid gap-1.5">
									<label class="text-xs font-bold uppercase tracking-wider text-hp-text-muted" for="walkInAmenityEndSlot">Check-Out Session</label>
									<select id="walkInAmenityEndSlot" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2 text-sm text-hp-text transition-colors duration-300 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
										<option value="Daytime">Daytime</option>
										<option value="Nighttime">Nighttime</option>
									</select>
								</div>
							</div>

							<div id="walkInAmenityAirconWrap" class="flex items-center gap-2 rounded-xl border border-glass-border bg-glass p-3">
								<input type="checkbox" id="walkInAmenityAirconToggle" class="h-4 w-4 accent-hp-green">
								<label for="walkInAmenityAirconToggle" class="cursor-pointer text-sm font-semibold text-hp-text">
									Air-Conditioned Option <small id="walkInAmenityAirconDiff" class="text-xs text-hp-text-muted"></small>
								</label>
							</div>

							<div class="rounded-xl border border-glass-border bg-glass p-3.5 text-xs text-hp-text-muted">
								<div class="flex justify-between font-bold text-hp-text dark:text-[#f3f4f6]">
									<span>Duration:</span>
									<span id="walkInAmenityDurationText">1 Day (1D 0N)</span>
								</div>
								<div class="mt-1 flex justify-between">
									<span>Price Calculation:</span>
									<span id="walkInAmenityMathText">₱0.00</span>
								</div>
								<div class="mt-1 flex justify-between border-t border-glass-border/40 pt-1 font-bold text-hp-green">
									<span>Amenity Total:</span>
									<span id="walkInAmenityTotalPrice">₱0.00</span>
								</div>
							</div>
						</div>

						<div class="guest-form__actions mt-5 flex justify-end gap-2">
							<button type="button" class="guest-form__secondary cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2 text-xs font-semibold text-hp-text hover:bg-glass-hover" data-close-walkin-amenity-schedule="true">Cancel</button>
							<button type="button" class="guest-form__button cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2 text-xs font-bold text-white transition-colors duration-150 hover:bg-hp-green-dark" id="walkInAmenitySaveScheduleBtn">Save Amenity Stay</button>
						</div>
					</div>
				</div>

				<!-- Choose Amenities Modal -->
				<div class="guest-modal guest-modal--compact" id="amenityModal" aria-hidden="true" style="z-index: 1250 !important;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/55 dark:bg-black/75" data-close-amenity-modal="true"></div>
					<div class="guest-modal__content guest-modal__content--wide relative z-[1] w-full max-w-4xl max-h-[min(88vh,760px)] flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-white/10 dark:bg-[#1a1d1b]" role="dialog" aria-modal="true" aria-labelledby="amenityModalTitle">
						<div class="mb-3 shrink-0 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3 dark:border-white/10">
							<div>
								<h3 id="amenityModalTitle" class="m-0 text-base font-bold text-slate-900 dark:text-white">Choose Available Amenities</h3>
								<p class="m-0 mt-0.5 text-xs text-slate-500 dark:text-slate-400">Select rooms or cottages and review availability for this stay.</p>
							</div>
							<div class="flex items-center gap-2">
								<span class="rounded-md border border-slate-200 bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 dark:border-white/10 dark:bg-white/10 dark:text-slate-200" id="amenityModalStayBadge">
									Today Stay
								</span>
								<button type="button" class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10 dark:hover:text-slate-200" data-close-amenity-modal="true" aria-label="Close amenity selection">
									<i class="bi bi-x-lg text-xs"></i>
								</button>
							</div>
						</div>

						<!-- Filter Controls -->
						<div class="mb-3 shrink-0 flex flex-wrap items-center justify-between gap-2.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 dark:border-white/10 dark:bg-white/[0.03]">
							<div class="flex items-center gap-1 rounded-lg border border-slate-200 bg-white p-0.5 dark:border-white/10 dark:bg-neutral-900" id="walkInAmenityStatusFilters" role="tablist">
								<button type="button" class="walkin-filter-pill is-active cursor-pointer rounded-md px-2.5 py-1 text-xs font-semibold transition-colors bg-[#155e3c] text-white" data-filter-status="available">
									<span>Available</span>
									<span class="ms-1 text-[11px] opacity-85" id="walkInCountAvailable">0</span>
								</button>
								<button type="button" class="walkin-filter-pill cursor-pointer rounded-md px-2.5 py-1 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10" data-filter-status="occupied">
									<span>Occupied</span>
									<span class="ms-1 text-[11px] opacity-75" id="walkInCountOccupied">0</span>
								</button>
								<button type="button" class="walkin-filter-pill cursor-pointer rounded-md px-2.5 py-1 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/10" data-filter-status="all">
									<span>All</span>
									<span class="ms-1 text-[11px] opacity-75" id="walkInCountAll">0</span>
								</button>
							</div>

							<div class="flex items-center gap-2">
								<label for="walkInAmenityCategorySelect" class="text-xs font-semibold text-slate-600 dark:text-slate-300 shrink-0">Category:</label>
								<select id="walkInAmenityCategorySelect" class="h-8 cursor-pointer rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-800 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
									<option value="all">All Categories</option>
								</select>
							</div>
						</div>

						<!-- Amenities Table Container -->
						<div class="flex-1 min-h-0 overflow-y-auto rounded-lg border border-slate-200 dark:border-white/10 custom-scrollbar" id="amenitiesContainer">
							<div class="flex items-center justify-center py-10 text-xs text-slate-500">
								<span class="mr-2 inline-block h-4 w-4 animate-spin rounded-full border-2 border-slate-300 border-t-[#155e3c]"></span>
								Checking amenity availability...
							</div>
						</div>

						<!-- Modal Footer -->
						<div class="mt-3 shrink-0 flex items-center justify-between border-t border-slate-200 pt-3 dark:border-white/10">
							<div class="text-xs text-slate-500 dark:text-slate-400">
								<span id="walkInAmenityFilterSummaryText">Showing available amenities</span>
							</div>
							<button type="button" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border-0 bg-[#155e3c] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#114b30]" data-close-amenity-modal="true">Done</button>
						</div>
					</div>
				</div>

				<!-- TWO COLUMN COMPANION MODAL (WALK-IN) -->
				<div class="guest-modal guest-modal--add guest-modal--wide fixed inset-0 hidden items-center justify-center p-4" id="companionModal" aria-hidden="true" style="z-index: 1250 !important;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/50 backdrop-blur-[2px]" data-close-companion-modal="true"></div>
					<div class="guest-modal__content guest-modal__content--wide relative z-[1] flex w-full max-w-[920px] max-h-[90vh] flex-col overflow-hidden rounded-2xl border border-neutral-200 dark:border-neutral-800 bg-white dark:bg-[#161917] shadow-2xl" style="padding: 0 !important;" role="dialog" aria-modal="true" aria-labelledby="companionModalTitle">
						<!-- MODAL HEADER -->
						<div class="flex shrink-0 items-center justify-between border-b border-neutral-200 dark:border-neutral-800 px-6 py-4">
							<div class="flex items-center gap-2.5">
								<h3 id="companionModalTitle" class="m-0 font-display text-lg font-bold text-neutral-900 dark:text-white">Add Companions</h3>
								<span class="inline-flex items-center rounded-md bg-emerald-800 px-2 py-0.5 font-mono text-xs font-bold text-white">Walk-In</span>
							</div>
							<button type="button" class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent text-xl text-neutral-500 transition-colors hover:bg-neutral-100 hover:text-neutral-900 dark:hover:bg-neutral-800 dark:hover:text-white" data-close-companion-modal="true" aria-label="Close companion form">&times;</button>
						</div>

						<!-- SCROLLABLE TWO COLUMN BODY -->
						<div class="flex-1 overflow-y-auto px-6 py-5">
							<div class="grid grid-cols-1 gap-6 lg:grid-cols-12 items-start">
								<!-- LEFT SIDE: COMPANION GROUP FORM -->
								<div class="lg:col-span-6 min-w-0">
									<!-- Single Companion Form (kept hidden for JS compatibility) -->
									<form id="walkInCompanionForm" class="guest-form--tab-content hidden" data-companion-content="single" action="#" aria-hidden="true">
										<input type="text" name="first_name" id="companion_first_name">
										<input type="text" name="middle_name" id="companion_middle_name">
										<input type="text" name="last_name" id="companion_last_name">
										<input type="number" name="age" id="companion_age">
										<input type="hidden" name="age_type" id="companion_age_type" value="adult">
										<span id="companionAgeComputedBadge" class="hidden">Adult</span>
										<select name="gender" id="companion_gender"><option value="Male" selected>Male</option><option value="Female">Female</option></select>
										<select name="is_foreigner" id="companionIsForeigner"><option value="0" selected>Filipino</option><option value="1">Foreigner</option></select>
										<input type="text" name="phone" id="companion_phone">
										<input type="email" name="email" id="companion_email">
										<div id="walkInSingleCompanionAmenityWrap" style="display: none;"><select name="amenity_id" id="walkInCompanionAmenity"><option value="" selected>No amenity</option></select></div>
										<div id="singleCompanionAccessRow">
											<div id="singleCompanionFreeEntranceWrap" style="display: none;"><input type="checkbox" name="is_free_entrance" id="companion_is_free_entrance" value="1"></div>
											<div id="singleCompanionPoolWrap"><span id="singleCompanionPoolSubtext"></span><span id="singleCompanionPoolBenefitBadge" class="hidden"></span><input type="checkbox" name="has_pool_access" id="companion_has_pool_access" value="1"></div>
										</div>
									</form>

									<!-- Bulk Companion Form -->
									<form id="walkInBulkCompanionForm" class="guest-form--tab-content guest-form--tab-content--active space-y-4" data-companion-content="bulk" action="#">
										<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
											<div>
												<label class="mb-1.5 block text-xs font-semibold text-neutral-700 dark:text-neutral-300">Gender</label>
												<div class="grid grid-cols-2 overflow-hidden rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-900">
													<label class="cursor-pointer text-center border-r border-neutral-300 dark:border-neutral-700">
														<input type="radio" name="gender" value="Male" checked class="peer sr-only">
														<span class="block py-2 text-xs font-semibold text-neutral-700 dark:text-neutral-300 transition-colors peer-checked:bg-emerald-800 peer-checked:text-white">Male</span>
													</label>
													<label class="cursor-pointer text-center">
														<input type="radio" name="gender" value="Female" class="peer sr-only">
														<span class="block py-2 text-xs font-semibold text-neutral-700 dark:text-neutral-300 transition-colors peer-checked:bg-emerald-800 peer-checked:text-white">Female</span>
													</label>
												</div>
											</div>
											<div>
												<label class="mb-1.5 block text-xs font-semibold text-neutral-700 dark:text-neutral-300">Nationality</label>
												<div class="grid grid-cols-2 overflow-hidden rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-900">
													<label class="cursor-pointer text-center border-r border-neutral-300 dark:border-neutral-700">
														<input type="radio" name="is_foreigner" value="0" checked class="peer sr-only">
														<span class="block py-2 text-xs font-semibold text-neutral-700 dark:text-neutral-300 transition-colors peer-checked:bg-emerald-800 peer-checked:text-white">Filipino</span>
													</label>
													<label class="cursor-pointer text-center">
														<input type="radio" name="is_foreigner" value="1" class="peer sr-only">
														<span class="block py-2 text-xs font-semibold text-neutral-700 dark:text-neutral-300 transition-colors peer-checked:bg-emerald-800 peer-checked:text-white">Foreigner</span>
													</label>
												</div>
											</div>
										</div>

										<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
											<div>
												<label class="mb-1.5 block text-xs font-semibold text-neutral-700 dark:text-neutral-300">Age Group</label>
												<div class="grid grid-cols-2 overflow-hidden rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-900 text-center">
													<label class="cursor-pointer border-b border-r border-neutral-300 dark:border-neutral-700">
														<input type="radio" name="age_group" value="0-12" class="peer sr-only">
														<span class="block px-1.5 py-1.5 text-[11px] font-semibold text-neutral-700 dark:text-neutral-300 transition-colors peer-checked:bg-emerald-800 peer-checked:text-white">Kids (0-12)</span>
													</label>
													<label class="cursor-pointer border-b border-neutral-300 dark:border-neutral-700">
														<input type="radio" name="age_group" value="13-17" class="peer sr-only">
														<span class="block px-1.5 py-1.5 text-[11px] font-semibold text-neutral-700 dark:text-neutral-300 transition-colors peer-checked:bg-emerald-800 peer-checked:text-white">Teens (13-17)</span>
													</label>
													<label class="cursor-pointer border-r border-neutral-300 dark:border-neutral-700">
														<input type="radio" name="age_group" value="18-59" checked class="peer sr-only">
														<span class="block px-1.5 py-1.5 text-[11px] font-semibold text-neutral-700 dark:text-neutral-300 transition-colors peer-checked:bg-emerald-800 peer-checked:text-white">Adults (18-59)</span>
													</label>
													<label class="cursor-pointer">
														<input type="radio" name="age_group" value="60+" class="peer sr-only">
														<span class="block px-1.5 py-1.5 text-[11px] font-semibold text-neutral-700 dark:text-neutral-300 transition-colors peer-checked:bg-emerald-800 peer-checked:text-white">Seniors (60+)</span>
													</label>
												</div>
											</div>

											<div>
												<label class="mb-1.5 block text-xs font-semibold text-neutral-700 dark:text-neutral-300" for="bulk_companion_quantity">Quantity</label>
												<div class="flex h-10 items-center rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-900 px-1">
													<button type="button" id="walkInBulkQtyMinusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-white dark:bg-neutral-800 text-sm font-bold text-neutral-700 dark:text-neutral-200 shadow-2xs hover:bg-neutral-100">−</button>
													<input type="number" name="quantity" id="bulk_companion_quantity" value="1" min="1" max="500" class="no-spinners m-0 w-full flex-1 border-0 bg-transparent text-center font-mono text-sm font-bold text-neutral-900 dark:text-white focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
													<button type="button" id="walkInBulkQtyPlusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-white dark:bg-neutral-800 text-sm font-bold text-neutral-700 dark:text-neutral-200 shadow-2xs hover:bg-neutral-100">+</button>
												</div>
											</div>
										</div>

										<div id="walkInBulkCompanionAmenityWrap" style="display: none;">
											<div class="mb-1.5 flex items-center justify-between">
												<label class="text-xs font-semibold text-neutral-700 dark:text-neutral-300 m-0" for="walkInBulkCompanionAmenity">Assign to Amenity</label>
												<span class="text-[11px] text-neutral-400">Optional</span>
											</div>
											<select name="amenity_id" id="walkInBulkCompanionAmenity" class="w-full rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-900 px-3 py-2 text-xs font-semibold text-neutral-900 dark:text-white focus:border-emerald-700 focus:outline-none">
												<option value="" selected>No amenity</option>
											</select>
										</div>

										<div class="grid grid-cols-1 gap-2" id="bulkCompanionAccessRow">
											<!-- Free Entrance Compact Stepper Card -->
											<div class="rounded-lg border border-neutral-200 dark:border-neutral-800 bg-neutral-50 dark:bg-neutral-900/50 p-3 flex flex-col justify-between gap-1.5" id="bulkCompanionFreeEntranceWrap" style="display: none;">
												<div class="flex items-center justify-between gap-1">
													<label class="text-xs font-semibold text-neutral-800 dark:text-neutral-200 flex items-center gap-1.5 cursor-pointer m-0 select-none truncate" for="bulk_companion_free_quantity">
														<i class="bi bi-ticket-perforated-fill text-amber-600"></i> Free Entrance
													</label>
													<span class="text-[11px] font-semibold text-neutral-500 shrink-0" id="bulkFreeQtyHint">0 of 1</span>
												</div>
												<div class="flex h-9 items-center gap-1 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 px-1">
													<button type="button" id="walkInBulkFreeMinusBtn" class="flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-neutral-100 dark:bg-neutral-800 text-xs font-bold text-neutral-700 dark:text-neutral-200 hover:bg-neutral-200">−</button>
													<input type="number" name="free_entrance_quantity" id="bulk_companion_free_quantity" min="0" max="1" value="0" class="no-spinners m-0 w-full flex-1 border-0 bg-transparent text-center font-mono text-xs font-bold text-neutral-900 dark:text-white focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
													<button type="button" id="walkInBulkFreePlusBtn" class="flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-neutral-100 dark:bg-neutral-800 text-xs font-bold text-neutral-700 dark:text-neutral-200 hover:bg-neutral-200">+</button>
												</div>
											</div>

											<!-- Pool Access Checkbox Card -->
											<div class="flex items-center justify-between rounded-lg border border-neutral-200 dark:border-neutral-800 bg-neutral-50 dark:bg-neutral-900/50 px-3.5 py-2.5" id="bulkCompanionPoolWrap">
												<div class="min-w-0 pr-3">
													<p class="m-0 text-xs font-semibold text-neutral-900 dark:text-white truncate">Pool Access Pass</p>
													<p class="m-0 text-[11px] text-neutral-500 truncate" id="bulkCompanionPoolSubtext">Grant pool access for these companions</p>
												</div>
												<div class="flex items-center gap-2 shrink-0">
													<span id="bulkCompanionPoolBenefitBadge" class="hidden rounded bg-emerald-100 dark:bg-emerald-950/60 px-2 py-0.5 text-[10px] font-bold text-emerald-800 dark:text-emerald-300">Free Benefit</span>
													<input type="checkbox" name="bulk_has_pool_access" id="bulk_companion_has_pool" value="1" class="h-4 w-4 accent-emerald-700 rounded cursor-pointer">
												</div>
												<input type="hidden" name="pool_access_quantity" id="bulk_companion_pool_quantity" value="0">
											</div>
										</div>

										<div class="flex items-center justify-between pt-1 gap-3">
											<label class="inline-flex items-center gap-2 cursor-pointer select-none" for="walkInBlockSameGroup" title="When checked, prevents adding a duplicate group; uncheck to auto-add into the existing group">
												<input type="checkbox" id="walkInBlockSameGroup" checked class="h-4 w-4 accent-emerald-700 rounded cursor-pointer">
												<span class="text-xs font-semibold text-neutral-700 dark:text-neutral-300">Block same group</span>
											</label>
											<button type="submit" class="inline-flex h-9 items-center gap-1.5 cursor-pointer rounded-lg border-0 bg-emerald-800 px-4 text-xs font-semibold text-white transition-colors hover:bg-emerald-900">
												<svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
												<span>Add Companions</span>
											</button>
										</div>
									</form>
								</div>

								<!-- RIGHT SIDE: STAGED COMPANIONS -->
								<div class="lg:col-span-6 min-w-0 space-y-4">
									<div class="rounded-xl border border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-900/40 p-4" id="modalCompanionPreviewSection">
										<div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-neutral-200 dark:border-neutral-800 pb-2.5">
											<h4 class="m-0 text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-neutral-300">Staged Companions</h4>
											<div class="flex items-center gap-2">
												<span id="modalCompanionPreviewCountBadge" class="rounded-md bg-neutral-200/70 dark:bg-neutral-800 px-2 py-0.5 text-[11px] font-semibold text-neutral-700 dark:text-neutral-300">0 companions</span>
												<button type="button" id="toggleModalCompanionFilterBtn" class="inline-flex h-7 items-center gap-1 px-2.5 rounded-md border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-[11px] font-semibold text-neutral-700 dark:text-neutral-200 hover:bg-neutral-100 transition-colors cursor-pointer" title="Toggle Search & Filter">
													<i class="bi bi-funnel text-[11px]"></i>
													<span>Filter</span>
												</button>
												<button type="button" id="modalCompanionClearAllBtn" class="hidden text-xs font-semibold text-red-600 hover:text-red-700 cursor-pointer border-0 bg-transparent p-0">Clear</button>
											</div>
										</div>

										<!-- Modal Staged Search & Filter Toolbar (Default is hidden) -->
										<div id="modalCompanionFilterToolbar" class="mb-2.5 hidden flex-wrap items-center gap-1.5 rounded-lg border border-neutral-200 dark:border-neutral-700 bg-white dark:bg-neutral-900 p-2">
											<div class="relative flex-1 min-w-[130px]">
												<i class="bi bi-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-neutral-400"></i>
												<input type="text" id="modalCompanionSearchInput" placeholder="Search single name..." class="h-7 w-full rounded-md border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800 pl-7 pr-2 text-[11px] text-neutral-900 dark:text-white focus:border-emerald-700 focus:outline-none">
											</div>
											<div class="w-auto min-w-[90px]">
												<select id="modalCompanionFilterGender" class="h-7 w-full rounded-md border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800 px-2 text-[11px] font-medium text-neutral-800 dark:text-white focus:border-emerald-700 focus:outline-none">
													<option value="">Gender</option>
													<option value="Male">Male</option>
													<option value="Female">Female</option>
												</select>
											</div>
											<div class="w-auto min-w-[100px]">
												<select id="modalCompanionFilterAgeGroup" class="h-7 w-full rounded-md border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800 px-2 text-[11px] font-medium text-neutral-800 dark:text-white focus:border-emerald-700 focus:outline-none">
													<option value="">Age Group</option>
													<option value="0-12">Kids (0-12)</option>
													<option value="13-17">Teens (13-17)</option>
													<option value="18-59">Adults (18-59)</option>
													<option value="60+">Seniors (60+)</option>
												</select>
											</div>
											<button type="button" id="modalCompanionFilterResetBtn" class="hidden items-center gap-1 rounded-md border border-neutral-300 bg-white px-2 py-1 text-[11px] font-semibold text-neutral-600 hover:text-red-600 cursor-pointer" title="Reset filters">
												<i class="bi bi-x-circle"></i>
											</button>
										</div>

										<!-- Scrollable Staged List Container -->
										<div id="modalCompanionPreviewList" class="grid gap-2 max-h-[280px] overflow-y-auto pr-1 [scrollbar-width:thin]">
											<!-- Populated dynamically via JS -->
										</div>
									</div>
								</div>
							</div>
						</div>

						<!-- PINNED MODAL FOOTER -->
						<div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-neutral-200 dark:border-neutral-800 bg-neutral-50 dark:bg-[#1a1e1b] px-6 py-3.5">
							<div class="text-xs font-medium text-neutral-500">
								<span id="modalCompanionFooterSummary">0 companions added so far</span>
							</div>
							<div class="flex items-center gap-2">
								<button type="button" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-4 text-xs font-semibold text-neutral-700 dark:text-neutral-200 transition-colors hover:bg-neutral-100" data-close-companion-modal="true">Cancel</button>
								<button type="button" id="modalConfirmAllCompanionsBtn" class="inline-flex h-9 items-center gap-1.5 cursor-pointer rounded-lg border-0 bg-emerald-800 px-4 text-xs font-semibold text-white transition-colors hover:bg-emerald-900" data-close-companion-modal="true">
									<i class="bi bi-check2-circle text-sm"></i>
									<span>Confirm</span>
								</button>
							</div>
						</div>
					</div>
				</div>

				<!-- Walk-In Edit Companion Group Modal -->
				<div class="guest-modal hidden" id="walkInCompanionGroupEditModal" aria-hidden="true" style="z-index: 1350 !important;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/80" data-close-group-edit-modal="true"></div>
					<div class="guest-modal__content relative z-[1] w-full max-w-[560px] !max-h-none !overflow-visible rounded-2xl bg-hp-cream p-5 sm:p-6 shadow-2xl dark:bg-[rgba(26,30,28,0.98)] border border-glass-border animate-fade-in" role="dialog" aria-modal="true" aria-labelledby="walkInGroupEditTitle">
						<button type="button" class="group absolute right-4 top-4 cursor-pointer w-8 h-8 rounded-full border border-gray-300/80 bg-white/80 hover:bg-red-50 hover:border-red-300 text-gray-500 hover:text-red-600 dark:border-white/15 dark:bg-white/10 dark:text-gray-300 dark:hover:bg-red-950/40 dark:hover:border-red-800/60 dark:hover:text-red-400 flex items-center justify-center transition-all duration-200 shadow-xs z-10" data-close-group-edit-modal="true" aria-label="Close modal">
							<i class="bi bi-x-lg text-xs font-bold transition-transform duration-200 group-hover:rotate-90"></i>
						</button>

						<!-- Modal Header -->
						<div class="mb-3 flex items-center gap-3 border-b border-glass-border/60 pb-3">
							<div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-hp-green/15 text-hp-green">
								<i class="bi bi-people-fill text-lg"></i>
							</div>
							<div>
								<h3 id="walkInGroupEditTitle" class="m-0 font-display text-base font-bold text-hp-text dark:text-[#f3f4f6]">Edit Companion Group</h3>
								<p class="m-0 text-xs text-hp-text-muted">Adjust group size and access privileges</p>
							</div>
						</div>

						<!-- Demographics Badge -->
						<div class="mb-3 flex flex-wrap items-center gap-2">
							<span id="groupEditDemographicsBadge" class="inline-flex items-center gap-1.5 rounded-lg bg-hp-green/15 text-hp-green px-3 py-1 text-xs font-bold">
								<!-- e.g. Male • Filipino • Adults (18-59) -->
							</span>
							<span id="groupEditAmenityBadge" class="hidden inline-flex items-center gap-1.5 rounded-lg bg-amber-500/15 text-amber-800 dark:text-amber-300 border border-amber-500/30 px-2.5 py-1 text-xs font-bold">
								<!-- Amenity name if selected -->
							</span>
						</div>

						<form id="walkInGroupEditForm" class="grid gap-3" action="#">
							<input type="hidden" id="groupEditGroupIndex" value="-1">

							<!-- Assign to Amenity -->
							<div id="groupEditAmenityWrap" class="grid gap-1" style="display: none;">
								<div class="flex items-center justify-between">
									<label class="text-xs font-bold text-hp-text dark:text-[#f3f4f6] m-0" for="groupEditAmenitySelect">Assign to Amenity</label>
									<span class="text-[11px] text-hp-text-muted">Optional</span>
								</div>
								<select id="groupEditAmenitySelect" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-900 focus:border-[#155e3c] focus:outline-none dark:border-white/15 dark:bg-neutral-900 dark:text-white">
									<option value="">No amenity</option>
								</select>
							</div>

							<!-- Row 1: Group Quantity (Inline Row) -->
							<div class="flex items-center justify-between gap-3 rounded-xl border border-glass-border bg-glass/60 dark:bg-white/5 px-3.5 py-2.5">
								<div>
									<label class="text-sm font-bold text-hp-text dark:text-[#f3f4f6] flex items-center gap-2 cursor-pointer m-0" for="groupEditQuantityInput">
										<i class="bi bi-people text-hp-green text-base"></i> Group Quantity
									</label>
									<p class="m-0 text-xs text-hp-text-muted">Total number of guests in this group</p>
								</div>
								<div class="flex items-center gap-1 rounded-lg border border-glass-border bg-white/90 dark:bg-black/30 p-1 shadow-2xs">
									<button type="button" id="groupEditQtyMinusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-black/5 dark:bg-white/10 text-base font-extrabold text-hp-text hover:bg-black/10 active:scale-95 transition-all" title="Decrease quantity">−</button>
									<input type="number" id="groupEditQuantityInput" min="1" max="500" value="1" class="no-spinners m-0 w-14 border-0 bg-transparent text-center font-display text-base font-bold text-hp-green-dark dark:text-hp-green focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none" title="Type custom quantity">
									<button type="button" id="groupEditQtyPlusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-black/5 dark:bg-white/10 text-base font-extrabold text-hp-text hover:bg-black/10 active:scale-95 transition-all" title="Increase quantity">+</button>
								</div>
							</div>

							<!-- Row 2: Free Entrance & Pool Access (SIDE-BY-SIDE 2-COL GRID) -->
							<div class="grid grid-cols-1 sm:grid-cols-2 gap-3" id="groupEditAccessRow">
								<!-- Field 2: Free Entrance Access -->
								<div class="rounded-xl border border-amber-500/30 bg-amber-500/5 dark:bg-amber-500/10 p-3 flex flex-col justify-between gap-2 transition-all" id="groupEditFreeEntranceWrap">
									<div class="flex items-center justify-between gap-1.5">
										<label class="text-xs font-bold text-amber-900 dark:text-amber-200 flex items-center gap-1.5 cursor-pointer m-0 truncate select-none" for="groupEditFreeInput">
											<i class="bi bi-ticket-perforated-fill text-amber-600 text-sm"></i> Free Entrance
										</label>
										<span class="text-xs font-bold text-amber-800 dark:text-amber-300 shrink-0" id="groupEditFreeHint">0 of 1</span>
									</div>
									<div class="flex items-center gap-1 rounded-lg border border-amber-500/20 bg-white/95 dark:bg-black/30 p-1 shadow-2xs">
										<button type="button" id="groupEditFreeMinusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-black/5 dark:bg-white/10 text-sm font-extrabold text-amber-900 dark:text-amber-200 hover:bg-black/10 active:scale-95 transition-all" title="Decrease free">−</button>
										<input type="number" id="groupEditFreeInput" min="0" max="1" value="0" class="no-spinners m-0 w-full flex-1 border-0 bg-transparent text-center font-display text-sm font-bold text-amber-950 dark:text-amber-100 focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none" title="Type custom free entrance count">
										<button type="button" id="groupEditFreePlusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-black/5 dark:bg-white/10 text-sm font-extrabold text-amber-900 dark:text-amber-200 hover:bg-black/10 active:scale-95 transition-all" title="Increase free">+</button>
									</div>
									<div class="flex items-center justify-end gap-1.5 pt-0.5">
										<button type="button" id="groupEditFreeZeroBtn" class="cursor-pointer rounded-lg border border-amber-500/25 bg-white/80 dark:bg-white/10 px-2.5 py-1 text-xs font-bold text-amber-800 dark:text-amber-300 hover:bg-amber-500/20 active:scale-95 transition-all">None (0)</button>
										<button type="button" id="groupEditFreeAllBtn" class="cursor-pointer rounded-lg border border-amber-500/25 bg-white/80 dark:bg-white/10 px-2.5 py-1 text-xs font-bold text-amber-800 dark:text-amber-300 hover:bg-amber-500/20 active:scale-95 transition-all">All Free</button>
									</div>
								</div>

								<!-- Field 3: Pool Access Passes -->
								<div class="rounded-xl border border-sky-500/30 bg-sky-500/5 dark:bg-sky-500/10 p-3 flex flex-col justify-between gap-2 transition-all" id="groupEditPoolWrap">
									<div class="flex items-center justify-between gap-1.5">
										<label class="text-xs font-bold text-sky-900 dark:text-sky-200 flex items-center gap-1.5 cursor-pointer m-0 truncate select-none" for="groupEditPoolInput">
											<i class="bi bi-water text-sky-600 text-sm"></i> Pool Passes
										</label>
										<span class="text-xs font-bold text-sky-800 dark:text-sky-300 shrink-0" id="groupEditPoolHint">0 of 1</span>
									</div>
									<div class="flex items-center gap-1 rounded-lg border border-sky-500/20 bg-white/95 dark:bg-black/30 p-1 shadow-2xs">
										<button type="button" id="groupEditPoolMinusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-black/5 dark:bg-white/10 text-sm font-extrabold text-sky-900 dark:text-sky-200 hover:bg-black/10 active:scale-95 transition-all" title="Decrease pool">−</button>
										<input type="number" id="groupEditPoolInput" min="0" max="1" value="0" class="no-spinners m-0 w-full flex-1 border-0 bg-transparent text-center font-display text-sm font-bold text-sky-950 dark:text-sky-100 focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none" title="Type custom pool pass count">
										<button type="button" id="groupEditPoolPlusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-black/5 dark:bg-white/10 text-sm font-extrabold text-sky-900 dark:text-sky-200 hover:bg-black/10 active:scale-95 transition-all">+</button>
									</div>
									<div class="flex items-center justify-end gap-1.5 pt-0.5">
										<button type="button" id="groupEditPoolZeroBtn" class="cursor-pointer rounded-lg border border-sky-500/25 bg-white/80 dark:bg-white/10 px-2.5 py-1 text-xs font-bold text-sky-800 dark:text-sky-300 hover:bg-sky-500/20 active:scale-95 transition-all">None (0)</button>
										<button type="button" id="groupEditPoolAllBtn" class="cursor-pointer rounded-lg border border-sky-500/25 bg-white/80 dark:bg-white/10 px-2.5 py-1 text-xs font-bold text-sky-800 dark:text-sky-300 hover:bg-sky-500/20 active:scale-95 transition-all">All Pool</button>
									</div>
								</div>
							</div>

							<!-- Actions -->
							<div class="mt-1 flex items-center justify-end gap-2.5 border-t border-glass-border/60 pt-3">
								<button type="button" class="cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2 text-xs sm:text-sm font-semibold text-hp-text transition-colors hover:bg-glass-hover" data-close-group-edit-modal="true">Cancel</button>
								<button type="submit" class="inline-flex items-center gap-1.5 cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2 text-xs sm:text-sm font-bold text-white shadow-xs transition-all hover:bg-hp-green-dark active:scale-[0.98]">
									<i class="bi bi-check-lg text-sm"></i>
									<span>Apply Changes</span>
								</button>
							</div>
						</form>
					</div>
				</div>

				<!-- Duplicate Companion Warning Modal -->
				<div class="guest-modal hidden" id="duplicateCompanionModal" aria-hidden="true" style="z-index: 1350 !important;">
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
				<div class="guest-modal hidden" id="removeCompanionConfirmModal" aria-hidden="true" style="z-index: 1350 !important;">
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

				<!-- Payment & Review Confirmation Modal -->
				<div class="guest-modal" id="paymentConfirmModal" aria-hidden="true" style="z-index: 1250 !important;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/75" data-close-payment-modal="true"></div>
					<div class="guest-modal__content relative z-[1] w-full max-w-[640px] max-h-[min(90vh,840px)] overflow-y-auto rounded-2xl bg-glass p-6 shadow-2xl dark:bg-[rgba(30,30,30,0.98)]" role="dialog" aria-modal="true" aria-labelledby="paymentConfirmTitle">
						<button type="button" class="guest-modal__close group absolute right-4 top-4 cursor-pointer w-8 h-8 rounded-full border border-gray-300/80 bg-white/80 hover:bg-red-50 hover:border-red-300 text-gray-500 hover:text-red-600 dark:border-white/15 dark:bg-white/10 dark:text-gray-300 dark:hover:bg-red-950/40 dark:hover:border-red-800/60 dark:hover:text-red-400 flex items-center justify-center transition-all duration-200 shadow-xs hover:scale-105 active:scale-95 z-10" data-close-payment-modal="true" aria-label="Close modal">
							<i class="bi bi-x-lg text-xs font-bold transition-transform duration-200 group-hover:rotate-90"></i>
						</button>
						
						<div class="guest-modal__header mb-4 flex items-center gap-3 border-b border-glass-border pb-3">
							<div class="flex h-11 w-11 items-center justify-center rounded-xl bg-hp-green/15 text-hp-green">
								<svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
									<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z" />
								</svg>
							</div>
							<div>
								<h3 id="paymentConfirmTitle" class="guest-modal__title m-0 font-display text-xl font-bold text-hp-text">Review & Payment Confirmation</h3>
								<p class="m-0 text-xs text-hp-text-muted">Review walk-in reservation details, stay schedule, and total cost before check-in</p>
							</div>
						</div>

						<div class="guest-modal__body grid gap-3.5">
							<!-- Expected Checkout Banner -->
							<div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-3.5 text-xs text-emerald-900 dark:text-emerald-200">
								<div class="flex items-center gap-2 font-bold text-sm text-emerald-800 dark:text-emerald-300">
									<svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
										<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
									</svg>
									<span>Expected Check-Out</span>
								</div>
								<div class="mt-1 text-base font-extrabold text-hp-green-dark dark:text-emerald-300" id="payConfirmExpectedCheckoutText">
									—
								</div>
								<div class="mt-0.5 text-[0.75rem] text-hp-text-muted" id="payConfirmStayScheduleBreakdown">
									—
								</div>
							</div>

							<!-- Primary Guest & Party Details -->
							<div class="rounded-xl border border-glass-border bg-hp-cream/60 p-3.5 text-xs text-hp-text dark:bg-white/5 grid gap-2">
								<div class="flex justify-between items-center border-b border-glass-border/40 pb-2">
									<span class="text-hp-text-muted font-semibold">Primary Guest:</span>
									<strong id="payConfirmGuestName" class="font-bold text-hp-text text-sm">-</strong>
								</div>
								<div class="flex justify-between items-center">
									<span class="text-hp-text-muted font-semibold">Contact Info:</span>
									<span id="payConfirmContactInfo" class="font-medium">-</span>
								</div>
								<div class="flex justify-between items-center">
									<span class="text-hp-text-muted font-semibold">Guest Profile:</span>
									<span id="payConfirmDemographics" class="font-medium">-</span>
								</div>
								<div class="flex justify-between items-center border-t border-glass-border/40 pt-1.5">
									<span class="text-hp-text-muted font-semibold">Total Guests:</span>
									<span id="payConfirmPartyCount" class="font-bold text-hp-green">1 Guest</span>
								</div>
							</div>

							<!-- Entrance & Pool Fees Breakdown -->
							<div class="rounded-xl border border-glass-border bg-glass p-3.5 text-xs text-hp-text grid gap-2">
								<div class="font-bold text-hp-text-muted uppercase tracking-wider text-[0.7rem]">Entrance & Access Fees</div>
								<div class="flex justify-between items-center">
									<span class="text-hp-text-muted">Adult Entrance:</span>
									<span id="payConfirmAdultFee" class="font-medium">₱0.00</span>
								</div>
								<div class="flex justify-between items-center">
									<span class="text-hp-text-muted">Child Entrance:</span>
									<span id="payConfirmChildFee" class="font-medium">₱0.00</span>
								</div>
								<div class="flex justify-between items-center">
									<span class="text-hp-text-muted">Pool Access:</span>
									<span id="payConfirmPoolFee" class="font-medium">₱0.00</span>
								</div>
								<div class="flex justify-between items-center border-t border-glass-border/40 pt-1.5 font-semibold">
									<span>Entrance Subtotal:</span>
									<span id="payConfirmEntranceTotal" class="text-hp-green font-bold">₱0.00</span>
								</div>
							</div>

							<!-- Selected Amenities Breakdown -->
							<div class="rounded-xl border border-glass-border bg-glass p-3.5 text-xs text-hp-text grid gap-2">
								<div class="flex justify-between items-center">
									<span class="font-bold text-hp-text-muted uppercase tracking-wider text-[0.7rem]">Selected Amenities</span>
									<span id="payConfirmAmenitiesSubtotal" class="font-bold text-hp-green">₱0.00</span>
								</div>
								<div id="payConfirmAmenitiesList" class="grid gap-1.5 text-xs text-hp-text-muted">
									<p class="m-0 text-hp-text-muted italic">No amenities selected</p>
								</div>
							</div>

							<!-- Extra Head Fees Breakdown -->
							<div class="rounded-xl border border-glass-border bg-glass p-3.5 text-xs text-hp-text grid gap-2" id="payConfirmExtraHeadWrap" style="display: none;">
								<div class="flex justify-between items-center">
									<span class="font-bold text-hp-text-muted uppercase tracking-wider text-[0.7rem]">Extra Head Fees (Capacity Limit)</span>
									<span id="payConfirmExtraHeadSubtotal" class="font-bold text-[#e65100] dark:text-[#ffb74d]">₱0.00</span>
								</div>
								<div id="payConfirmExtraHeadList" class="grid gap-1 text-xs text-hp-text-muted"></div>
							</div>

							<!-- Big Payment Box -->
							<div class="rounded-xl border border-hp-green/30 bg-hp-green/10 p-4 text-center">
								<span class="block text-xs font-bold uppercase tracking-wider text-hp-green">Total Amount to Pay</span>
								<strong id="payConfirmGrandTotal" class="block font-display text-3xl font-extrabold text-hp-green-dark dark:text-[#4ade80] mt-1">₱0.00</strong>
								<span class="mt-1.5 inline-block rounded-full bg-hp-green px-3.5 py-1 text-[0.72rem] font-bold uppercase tracking-wider text-white">Full Payment at Counter (Paid)</span>
							</div>
						</div>

						<div class="guest-form__actions mt-5 flex flex-wrap justify-end gap-3 border-t border-glass-border pt-4">
							<button type="button" class="guest-form__button--secondary cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2.5 text-sm font-semibold text-hp-text transition-all duration-200 hover:bg-glass-hover hover:border-glass-border-strong" id="cancelPaymentBtn" data-close-payment-modal="true">Back / Edit</button>
							<button type="button" class="guest-form__button cursor-pointer rounded-xl border-0 bg-hp-green px-6 py-2.5 text-sm font-bold text-white transition-colors duration-200 hover:bg-hp-green-dark shadow-lg shadow-hp-green/20" id="confirmPaymentBtn">Confirm Payment & Check In</button>
						</div>
					</div>
				</div>

				{{-- Check In Modal (used when scanning a reservation) --}}
				<div class="guest-modal guest-modal--add" id="checkInModal" aria-hidden="true">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-check-in-modal="true"></div>
					<div class="guest-modal__content guest-modal__content--wide relative z-[1] w-full max-w-[900px] max-h-[min(84vh,760px)] overflow-y-auto rounded-2xl bg-glass p-6 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="checkInModalTitle">
						<button type="button" class="guest-modal__close absolute right-3 top-3 cursor-pointer border-0 bg-transparent text-2xl text-hp-text" data-close-check-in-modal="true" aria-label="Close check-in form">&times;</button>
						<h3 id="checkInModalTitle" class="guest-modal__title m-0 font-display text-xl text-hp-text">Check In Reservation</h3>
						<form id="checkInForm" class="guest-form mt-6 grid gap-4" action="#">
							<div class="guest-form__group grid gap-2">
								<label class="guest-form__label text-sm font-semibold text-hp-text">Guest mode</label>
								<div class="guest-form__chips flex flex-wrap gap-2">
									<label class="guest-form__chip flex cursor-pointer items-center gap-2 rounded-full border border-glass-border bg-glass px-4 py-2 text-sm font-semibold text-hp-text transition-all duration-200 has-[:checked]:border-hp-green has-[:checked]:bg-hp-green has-[:checked]:text-white">
										<input type="radio" name="check_in_guest_mode" value="with_primary" checked class="sr-only">
										<span>With primary guest</span>
									</label>
									<label class="guest-form__chip flex cursor-pointer items-center gap-2 rounded-full border border-glass-border bg-glass px-4 py-2 text-sm font-semibold text-hp-text transition-all duration-200 has-[:checked]:border-hp-green has-[:checked]:bg-hp-green has-[:checked]:text-white">
										<input type="radio" name="check_in_guest_mode" value="visitors_only" class="sr-only">
										<span>Visitors only</span>
									</label>
								</div>
							</div>

							<div id="checkInPrimaryGuestSection" class="guest-form__section grid gap-3 rounded-2xl border border-glass-border bg-hp-cream p-4 transition-colors duration-300 dark:bg-white/5">
								<div class="guest-form__section-header mb-1">
									<h4 class="guest-form__section-title m-0 text-base font-bold text-hp-text dark:text-[#f3f4f6]">Primary guest</h4>
								</div>
								<div class="guest-form__row guest-form__row--three grid grid-cols-1 gap-4 sm:grid-cols-3">
									<label class="guest-form__field grid gap-1.5">
										<span class="text-sm font-semibold text-hp-text">First name</span>
										<input type="text" name="check_in_primary_guest[first_name]" placeholder="First name" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm text-hp-text transition-colors duration-300 placeholder:text-hp-text-muted/60 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
									</label>
									<label class="guest-form__field grid gap-1.5">
										<span class="text-sm font-semibold text-hp-text">Middle name</span>
										<input type="text" name="check_in_primary_guest[middle_name]" placeholder="Middle name" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm text-hp-text transition-colors duration-300 placeholder:text-hp-text-muted/60 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
									</label>
									<label class="guest-form__field grid gap-1.5">
										<span class="text-sm font-semibold text-hp-text">Last name</span>
										<input type="text" name="check_in_primary_guest[last_name]" placeholder="Last name" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm text-hp-text transition-colors duration-300 placeholder:text-hp-text-muted/60 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
									</label>
								</div>
								<div class="guest-form__row guest-form__row--three grid grid-cols-1 gap-4 sm:grid-cols-3">
									<label class="guest-form__field grid gap-1.5">
										<span class="text-sm font-semibold text-hp-text">Age</span>
										<input type="number" name="check_in_primary_guest[age]" min="0" placeholder="Age" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm text-hp-text transition-colors duration-300 placeholder:text-hp-text-muted/60 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
									</label>
									<label class="guest-form__field grid gap-1.5">
										<span class="text-sm font-semibold text-hp-text">Gender</span>
										<select name="check_in_primary_guest[gender]" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm text-hp-text transition-colors duration-300 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
											<option value="">Select gender</option>
											<option value="Male">Male</option>
											<option value="Female">Female</option>
										</select>
									</label>
									<label class="guest-form__field grid gap-1.5">
										<span class="text-sm font-semibold text-hp-text">Nationality</span>
										<select name="check_in_primary_guest[is_foreigner]" id="checkInPrimaryIsForeigner" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm text-hp-text transition-colors duration-300 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
											<option value="0" selected>Filipino</option>
											<option value="1">Foreigner</option>
										</select>
									</label>
								</div>
								<div class="guest-form__row guest-form__row--two grid grid-cols-1 gap-4 sm:grid-cols-2">
									<label class="guest-form__field grid gap-1.5">
										<span class="text-sm font-semibold text-hp-text">Phone</span>
										<input type="text" name="check_in_primary_guest[phone]" placeholder="Phone number" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm text-hp-text transition-colors duration-300 placeholder:text-hp-text-muted/60 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
									</label>
									<label class="guest-form__field grid gap-1.5">
										<span class="text-sm font-semibold text-hp-text">Email</span>
										<input type="email" name="check_in_primary_guest[email]" placeholder="Email address" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm text-hp-text transition-colors duration-300 placeholder:text-hp-text-muted/60 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
									</label>
								</div>
							</div>

							<!-- Privacy & Notification Preferences -->
							<div class="guest-form__section grid gap-2.5 rounded-2xl border border-glass-border bg-hp-cream p-4 transition-colors duration-300 dark:bg-white/5">
								<div class="flex items-center justify-between gap-2">
									<div class="flex items-center gap-2">
										<div class="flex h-6 w-6 items-center justify-center rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 text-xs">
											<i class="bi bi-shield-check"></i>
										</div>
										<div>
											<p class="m-0 text-xs font-bold text-hp-text dark:text-[#f3f4f6]">Privacy & Notifications</p>
											<p class="m-0 text-[0.7rem] text-hp-text-muted">Guest communication & notifications preference</p>
										</div>
									</div>
									<span class="text-[0.68rem] font-semibold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full">Discreet Stay Protection</span>
								</div>

								<div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1 border-t border-glass-border/60">
									<label class="flex items-start gap-2.5 rounded-lg border border-glass-border bg-white/70 dark:bg-[#1f2421] p-2.5 cursor-pointer hover:bg-white dark:hover:bg-[#252c28] transition-colors">
										<input type="checkbox" id="checkInPageAllowSms" name="allow_sms" value="1" checked class="mt-0.5 h-4 w-4 accent-hp-green cursor-pointer shrink-0">
										<div class="min-w-0">
											<span class="block text-xs font-bold text-hp-text dark:text-[#f3f4f6]">Allow SMS Messages</span>
											<span class="block text-[0.68rem] text-hp-text-muted leading-tight">Confirmations, announcements & text updates</span>
										</div>
									</label>

									<label class="flex items-start gap-2.5 rounded-lg border border-glass-border bg-white/70 dark:bg-[#1f2421] p-2.5 cursor-pointer hover:bg-white dark:hover:bg-[#252c28] transition-colors">
										<input type="checkbox" id="checkInPageAllowEmail" name="allow_email" value="1" checked class="mt-0.5 h-4 w-4 accent-hp-green cursor-pointer shrink-0">
										<div class="min-w-0">
											<span class="block text-xs font-bold text-hp-text dark:text-[#f3f4f6]">Allow Email Notifications</span>
											<span class="block text-[0.68rem] text-hp-text-muted leading-tight">Checkout receipt emails & digital receipts</span>
										</div>
									</label>
								</div>
								<p class="m-0 text-[0.67rem] text-amber-700/90 dark:text-amber-400/80 italic">
									<i class="bi bi-info-circle mr-1"></i>Uncheck either option if the guest requests privacy and does not want automated SMS or email receipts sent.
								</p>
							</div>

							<div class="guest-form__section grid gap-3 rounded-2xl border border-glass-border bg-hp-cream p-4 transition-colors duration-300 dark:bg-white/5">
								<div class="guest-form__section-header mb-1 flex items-center justify-between gap-2">
									<h4 class="guest-form__section-title m-0 text-base font-bold text-hp-text dark:text-[#f3f4f6]">Companions</h4>
									<div class="flex gap-2">
										<button type="button" class="guest-form__secondary cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2 text-sm font-semibold text-hp-text transition-all duration-200 hover:bg-glass-hover hover:border-glass-border-strong" id="checkInAddCompanionBtn">+ Add Single</button>
										<button type="button" class="guest-form__secondary cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2 text-sm font-semibold text-hp-text transition-all duration-200 hover:bg-glass-hover hover:border-glass-border-strong" id="checkInBulkCompanionBtn">+ Add Companions</button>
									</div>
								</div>
								<div id="checkInCompanionList" class="guest-companion-list grid gap-2"></div>
								<div id="checkInCompanionHiddenFields"></div>
							</div>

							<div class="guest-form__actions flex flex-wrap justify-end gap-3">
								<button type="button" class="guest-form__secondary cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2.5 text-sm font-semibold text-hp-text transition-all duration-200 hover:bg-glass-hover hover:border-glass-border-strong" data-close-check-in-modal="true">Cancel</button>
								<button type="submit" class="guest-form__button cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-hp-green-dark">Check In</button>
							</div>
						</form>
					</div>
				</div>

				{{-- Check Out Confirmation Modal (Manual Click) --}}
				<div class="guest-modal" id="checkOutConfirmModal" aria-hidden="true" style="z-index: 1400;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/80" data-close-check-out-confirm="true"></div>
					<div class="guest-modal__content guest-modal__content--compact relative z-[1] w-full max-w-[440px] rounded-2xl bg-white p-6 shadow-2xl dark:bg-[#181818] border border-neutral-200 dark:border-neutral-800" role="dialog" aria-modal="true" aria-labelledby="checkOutConfirmTitle">
						<button type="button" class="guest-modal__close absolute right-4 top-4 cursor-pointer border-0 bg-transparent text-2xl text-neutral-600 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white" data-close-check-out-confirm="true" aria-label="Close confirmation">&times;</button>
						<div class="mb-4 flex items-center gap-3">
							<div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-neutral-100 text-neutral-900 dark:bg-neutral-800 dark:text-neutral-100">
								<i class="bi bi-box-arrow-right text-xl"></i>
							</div>
							<div>
								<h3 id="checkOutConfirmTitle" class="guest-modal__title m-0 text-base font-bold text-neutral-900 dark:text-white">Confirm Check Out</h3>
								<p id="checkOutConfirmSubtitle" class="m-0 text-xs text-neutral-500 dark:text-neutral-400">Reservation Checkout</p>
							</div>
						</div>
						<p id="checkOutConfirmMessage" class="mb-4 text-sm text-neutral-700 dark:text-neutral-300 leading-relaxed font-medium">Would you like to check out this reservation?</p>
						<div id="checkOutConfirmGuestPreview" class="mb-4 hidden"></div>
						<div class="guest-form__actions flex flex-wrap justify-end gap-2.5 pt-3 border-t border-neutral-200 dark:border-neutral-800">
							<button type="button" class="cursor-pointer rounded-xl border border-neutral-300 dark:border-neutral-700 bg-transparent px-4 py-2 text-xs font-semibold text-neutral-700 dark:text-neutral-300 transition-all duration-150 hover:bg-neutral-100 dark:hover:bg-neutral-800" data-close-check-out-confirm="true">Cancel</button>
							<button type="button" class="cursor-pointer rounded-xl border-0 bg-neutral-900 dark:bg-white px-5 py-2 text-xs font-semibold text-white dark:text-neutral-900 transition-colors duration-150 hover:bg-neutral-800 dark:hover:bg-neutral-100 shadow-sm" id="confirmCheckOutBtn">Yes, Check Out</button>
						</div>
					</div>
				</div>

				{{-- Specific Amenity Check Out Confirmation Modal --}}
				<div class="guest-modal" id="amenityCheckOutConfirmModal" aria-hidden="true" style="z-index: 1450;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/80 backdrop-blur-[2px]" data-close-amenity-checkout-confirm="true"></div>
					<div class="guest-modal__content guest-modal__content--compact relative z-[1] w-full max-w-[430px] rounded-2xl bg-white p-6 shadow-2xl dark:bg-[#181818] border border-neutral-200 dark:border-neutral-800" role="dialog" aria-modal="true" aria-labelledby="amenityCheckOutConfirmTitle">
						<button type="button" class="guest-modal__close absolute right-4 top-4 cursor-pointer border-0 bg-transparent text-2xl text-neutral-600 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white" data-close-amenity-checkout-confirm="true" aria-label="Close confirmation">&times;</button>
						<div class="mb-4 flex items-center gap-3">
							<div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-600 dark:bg-red-950/60 dark:text-red-400">
								<i class="bi bi-door-open text-xl"></i>
							</div>
							<div>
								<h3 id="amenityCheckOutConfirmTitle" class="guest-modal__title m-0 text-base font-bold text-neutral-900 dark:text-white">Check Out Amenity?</h3>
								<p id="amenityCheckOutConfirmSubtitle" class="m-0 text-xs text-neutral-500 dark:text-neutral-400">Individual Amenity Checkout</p>
							</div>
						</div>
						<div id="amenityCheckOutConfirmBadge" class="mb-3 hidden rounded-xl border border-red-200 bg-red-50/80 px-3.5 py-2.5 dark:border-red-900/50 dark:bg-red-950/30">
							<div class="text-[11px] font-semibold uppercase tracking-wider text-red-600 dark:text-red-400">Amenity</div>
							<div id="amenityCheckOutConfirmName" class="text-sm font-bold text-neutral-900 dark:text-white mt-0.5"></div>
						</div>
						<p id="amenityCheckOutConfirmMessage" class="mb-4 text-sm text-neutral-700 dark:text-neutral-300 leading-relaxed">
							Are you sure you want to check out this amenity? The reservation will remain active until all amenities are checked out.
						</p>
						<div class="guest-form__actions flex flex-wrap justify-end gap-2.5 pt-3 border-t border-neutral-200 dark:border-neutral-800">
							<button type="button" class="cursor-pointer rounded-xl border border-neutral-300 dark:border-neutral-700 bg-transparent px-4 py-2 text-xs font-semibold text-neutral-700 dark:text-neutral-300 transition-all duration-150 hover:bg-neutral-100 dark:hover:bg-neutral-800" data-close-amenity-checkout-confirm="true">Cancel</button>
							<button type="button" class="cursor-pointer rounded-xl border-0 bg-red-600 px-5 py-2 text-xs font-bold text-white transition-colors duration-150 hover:bg-red-700 shadow-sm inline-flex items-center gap-1.5" id="confirmAmenityCheckOutBtn">
								<i class="bi bi-box-arrow-right"></i>
								<span>Yes, Check Out</span>
							</button>
						</div>
					</div>
				</div>

				{{-- QR Check Out Confirmation Modal (Table Style for QR Scanner) --}}
				<div class="guest-modal" id="qrCheckOutConfirmModal" aria-hidden="true" style="z-index: 1400;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/80" data-close-qr-check-out-confirm="true"></div>
					<div class="guest-modal__content guest-modal__content--compact relative z-[1] w-full max-w-[520px] max-h-[min(90vh,820px)] overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:bg-[#181818] border border-neutral-200 dark:border-neutral-800" role="dialog" aria-modal="true" aria-labelledby="qrCheckOutConfirmTitle">
						<button type="button" class="guest-modal__close absolute right-4 top-4 cursor-pointer border-0 bg-transparent text-2xl text-neutral-600 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white" data-close-qr-check-out-confirm="true" aria-label="Close confirmation">&times;</button>
						<h3 id="qrCheckOutConfirmTitle" class="guest-modal__title m-0 text-lg font-bold text-neutral-900 dark:text-white mb-1">Confirm Check Out</h3>
						<p id="qrCheckOutConfirmMessage" class="mb-4 text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed">Review the reservation summary below before proceeding to checkout &amp; charges:</p>
						<div id="qrCheckOutConfirmPreview" class="mb-5"></div>
						<div class="guest-form__actions flex flex-wrap justify-end gap-2.5 pt-3 border-t border-neutral-200 dark:border-neutral-800">
							<button type="button" class="cursor-pointer rounded-xl border border-neutral-300 dark:border-neutral-700 bg-transparent px-4 py-2 text-xs font-semibold text-neutral-700 dark:text-neutral-300 transition-all duration-150 hover:bg-neutral-100 dark:hover:bg-neutral-800" data-close-qr-check-out-confirm="true">Cancel</button>
							<button type="button" class="cursor-pointer rounded-xl border-0 bg-neutral-900 dark:bg-white px-5 py-2 text-xs font-semibold text-white dark:text-neutral-900 transition-colors duration-150 hover:bg-neutral-800 dark:hover:bg-neutral-100 shadow-sm" id="confirmQrCheckOutBtn">Yes, Check Out</button>
						</div>
					</div>
				</div>

				{{-- Reservation Detail Modal --}}
				<div class="guest-modal" id="reservationModal" aria-hidden="true" style="z-index: 1100;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/80 backdrop-blur-sm" data-close-reservation-modal="true" onclick="const m = document.getElementById('reservationModal'); if (m) { m.classList.remove('is-open'); m.setAttribute('aria-hidden', 'true'); m.style.display = 'none'; }"></div>
					<div class="guest-modal__content relative z-[1] flex flex-col overflow-hidden rounded-2xl bg-glass shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="reservationModalTitle" style="width: min(94vw, 780px) !important; max-width: 780px !important; height: min(92vh, 880px) !important; min-height: min(86vh, 760px) !important; max-height: 94vh !important; padding: 0 !important; display: flex !important; flex-direction: column !important;">
						<button type="button" class="guest-modal__close absolute right-4 top-4 cursor-pointer border-0 bg-transparent text-2xl text-hp-text z-10" data-close-reservation-modal="true" onclick="const m = document.getElementById('reservationModal'); if (m) { m.classList.remove('is-open'); m.setAttribute('aria-hidden', 'true'); m.style.display = 'none'; }" aria-label="Close details">&times;</button>
						<div class="guest-modal__header p-5 pb-3 flex items-center justify-between border-b border-[rgba(13,44,29,0.1)] dark:border-white/10 shrink-0">
							<div class="flex items-center gap-2.5">
								<h3 id="reservationModalTitle" class="guest-modal__title m-0 font-display text-xl text-hp-text">Reservation Details</h3>
								<span id="reservationModalStatus" class="guest-modal__role-badge inline-flex items-center rounded-full px-3 py-0.5 text-xs font-bold uppercase tracking-[0.04em]"></span>
							</div>
						</div>
						<div id="reservationModalBody" class="guest-modal__body p-6 overflow-y-auto flex-1 space-y-4" style="display: flex !important; flex-direction: column !important; flex: 1 1 0% !important; min-height: 0 !important; overflow-y: auto !important; padding: 1.5rem 1.75rem !important;"></div>
						<div class="guest-form__actions p-4 px-6 border-t border-[rgba(13,44,29,0.1)] dark:border-white/10 bg-hp-cream/90 dark:bg-[#1a201c] backdrop-blur-md shrink-0 flex items-center justify-between gap-3 flex-wrap" id="reservationModalActions">
							<button type="button" class="guest-form__button--secondary cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2 text-xs font-semibold text-hp-text transition-all duration-200 hover:bg-glass-hover hover:border-glass-border-strong" data-close-reservation-modal="true" onclick="const m = document.getElementById('reservationModal'); if (m) { m.classList.remove('is-open'); m.setAttribute('aria-hidden', 'true'); m.style.display = 'none'; }">Close</button>
							<div class="flex items-center gap-2.5 flex-wrap ml-auto" id="reservationModalStickyButtons"></div>
						</div>
					</div>
				</div>

				{{-- Add Companion to Active Reservation Modal --}}
				<div class="guest-modal guest-modal--add guest-modal--wide fixed inset-0 hidden items-center justify-center p-4" id="reservationAddCompanionModal" aria-hidden="true" style="z-index: 1250;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/50 backdrop-blur-[2px]" data-close-reservation-add-companion="true"></div>
					<div class="guest-modal__content guest-modal__content--wide relative z-[1] flex w-full max-w-[980px] max-h-[90vh] flex-col overflow-hidden rounded-2xl border border-neutral-200 dark:border-neutral-800 bg-white dark:bg-[#161917] shadow-2xl" style="padding: 0 !important;" role="dialog" aria-modal="true" aria-labelledby="reservationAddCompanionTitle">
						<!-- MODAL HEADER -->
						<div class="flex shrink-0 items-center justify-between border-b border-neutral-200 dark:border-neutral-800 px-6 py-4">
							<div class="flex items-center gap-2.5">
								<h3 id="reservationAddCompanionTitle" class="m-0 font-display text-lg font-bold text-neutral-900 dark:text-white">Add Companions</h3>
								<span id="reservationAddCompanionFor" class="inline-flex items-center rounded-md bg-emerald-800 px-2 py-0.5 font-mono text-xs font-bold text-white"></span>
							</div>
							<button type="button" class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent text-xl text-neutral-500 transition-colors hover:bg-neutral-100 hover:text-neutral-900 dark:hover:bg-neutral-800 dark:hover:text-white" data-close-reservation-add-companion="true" aria-label="Close companion form">&times;</button>
						</div>

						<!-- SCROLLABLE TWO COLUMN BODY -->
						<div class="flex-1 overflow-y-auto px-6 py-5">
							<div class="grid grid-cols-1 gap-6 lg:grid-cols-12 items-start">
								<!-- LEFT SIDE: COMPANION GROUP FORM -->
								<div class="lg:col-span-6 min-w-0">
									<form id="reservationAddSingleForm" class="hidden" aria-hidden="true"></form>

									<form id="reservationAddBulkForm" class="space-y-4" action="#">
										<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
											<div>
												<label class="mb-1.5 block text-xs font-semibold text-neutral-700 dark:text-neutral-300">Gender</label>
												<div class="grid grid-cols-2 overflow-hidden rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-900">
													<label class="cursor-pointer text-center border-r border-neutral-300 dark:border-neutral-700">
														<input type="radio" name="gender" value="Male" checked class="peer sr-only">
														<span class="block py-2 text-xs font-semibold text-neutral-700 dark:text-neutral-300 transition-colors peer-checked:bg-emerald-800 peer-checked:text-white">Male</span>
													</label>
													<label class="cursor-pointer text-center">
														<input type="radio" name="gender" value="Female" class="peer sr-only">
														<span class="block py-2 text-xs font-semibold text-neutral-700 dark:text-neutral-300 transition-colors peer-checked:bg-emerald-800 peer-checked:text-white">Female</span>
													</label>
												</div>
											</div>

											<div>
												<label class="mb-1.5 block text-xs font-semibold text-neutral-700 dark:text-neutral-300">Nationality</label>
												<div class="grid grid-cols-2 overflow-hidden rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-900">
													<label class="cursor-pointer text-center border-r border-neutral-300 dark:border-neutral-700">
														<input type="radio" name="is_foreigner" value="0" checked class="peer sr-only">
														<span class="block py-2 text-xs font-semibold text-neutral-700 dark:text-neutral-300 transition-colors peer-checked:bg-emerald-800 peer-checked:text-white">Filipino</span>
													</label>
													<label class="cursor-pointer text-center">
														<input type="radio" name="is_foreigner" value="1" class="peer sr-only">
														<span class="block py-2 text-xs font-semibold text-neutral-700 dark:text-neutral-300 transition-colors peer-checked:bg-emerald-800 peer-checked:text-white">Foreigner</span>
													</label>
												</div>
											</div>
										</div>

										<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
											<div>
												<label class="mb-1.5 block text-xs font-semibold text-neutral-700 dark:text-neutral-300">Age Group</label>
												<div class="grid grid-cols-2 overflow-hidden rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-900 text-center">
													<label class="cursor-pointer border-b border-r border-neutral-300 dark:border-neutral-700">
														<input type="radio" name="age_group" value="0-12" class="peer sr-only">
														<span class="block px-1.5 py-1.5 text-[11px] font-semibold text-neutral-700 dark:text-neutral-300 transition-colors peer-checked:bg-emerald-800 peer-checked:text-white">Kids (0-12)</span>
													</label>
													<label class="cursor-pointer border-b border-neutral-300 dark:border-neutral-700">
														<input type="radio" name="age_group" value="13-17" class="peer sr-only">
														<span class="block px-1.5 py-1.5 text-[11px] font-semibold text-neutral-700 dark:text-neutral-300 transition-colors peer-checked:bg-emerald-800 peer-checked:text-white">Teens (13-17)</span>
													</label>
													<label class="cursor-pointer border-r border-neutral-300 dark:border-neutral-700">
														<input type="radio" name="age_group" value="18-59" checked class="peer sr-only">
														<span class="block px-1.5 py-1.5 text-[11px] font-semibold text-neutral-700 dark:text-neutral-300 transition-colors peer-checked:bg-emerald-800 peer-checked:text-white">Adults (18-59)</span>
													</label>
													<label class="cursor-pointer">
														<input type="radio" name="age_group" value="60+" class="peer sr-only">
														<span class="block px-1.5 py-1.5 text-[11px] font-semibold text-neutral-700 dark:text-neutral-300 transition-colors peer-checked:bg-emerald-800 peer-checked:text-white">Seniors (60+)</span>
													</label>
												</div>
											</div>

											<div>
												<label class="mb-1.5 block text-xs font-semibold text-neutral-700 dark:text-neutral-300" for="resadd_bulk_quantity">Quantity</label>
												<div class="flex h-10 items-center rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-900 px-1">
													<button type="button" id="resAddBulkQtyMinus" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-white dark:bg-neutral-800 text-sm font-bold text-neutral-700 dark:text-neutral-200 shadow-2xs hover:bg-neutral-100">−</button>
													<input type="number" name="quantity" id="resadd_bulk_quantity" value="1" min="1" max="500" class="no-spinners m-0 w-full flex-1 border-0 bg-transparent text-center font-mono text-sm font-bold text-neutral-900 dark:text-white focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
													<button type="button" id="resAddBulkQtyPlus" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-white dark:bg-neutral-800 text-sm font-bold text-neutral-700 dark:text-neutral-200 shadow-2xs hover:bg-neutral-100">+</button>
												</div>
											</div>
										</div>

										<div id="resaddBulkAmenityWrap" style="display: none;">
											<div class="mb-1.5 flex items-center justify-between">
												<label class="text-xs font-semibold text-neutral-700 dark:text-neutral-300 m-0" for="resadd_bulk_amenity">Assign to Amenity</label>
												<span class="text-[11px] text-neutral-400">Optional</span>
											</div>
											<select name="amenity_id" id="resadd_bulk_amenity" class="w-full rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-900 px-3 py-2 text-xs font-semibold text-neutral-900 dark:text-white focus:border-emerald-700 focus:outline-none">
												<option value="" selected>No amenity</option>
											</select>
											<div id="resaddBulkAmenityBenefitBadge" class="hidden mt-1.5 rounded-md border border-emerald-200 dark:border-emerald-900/60 bg-emerald-50 dark:bg-emerald-950/30 px-2.5 py-1.5 text-[11px] font-medium text-emerald-800 dark:text-emerald-300 flex items-center gap-1.5">
												<span id="resaddBulkAmenityBenefitText">Includes Free Entrance &amp; Free Pool Access</span>
											</div>
										</div>

										<div id="resAddBulkAccessRow">
											<div class="hidden" id="resAddBulkFreeEntranceWrap" style="display: none !important;">
												<span id="resAddBulkFreeHint">0 of 1 with free entrance</span>
												<button type="button" id="resAddBulkFreeMinus">−</button>
												<input type="number" name="free_passes" id="resadd_bulk_free_passes" min="0" max="1" value="0">
												<button type="button" id="resAddBulkFreePlus">+</button>
											</div>

											<div class="flex items-center justify-between rounded-lg border border-neutral-200 dark:border-neutral-800 bg-neutral-50 dark:bg-neutral-900/50 px-3.5 py-2.5" id="resAddBulkPoolWrap">
												<div class="min-w-0 pr-3">
													<p class="m-0 text-xs font-semibold text-neutral-900 dark:text-white truncate">Pool Access Pass</p>
													<p class="m-0 text-[11px] text-neutral-500 truncate" id="resAddBulkPoolSubtext">Grant pool access for these companions</p>
												</div>
												<div class="flex items-center gap-2 shrink-0">
													<span id="resAddBulkPoolBenefitBadge" class="hidden rounded bg-emerald-100 dark:bg-emerald-950/60 px-2 py-0.5 text-[10px] font-bold text-emerald-800 dark:text-emerald-300">Free Benefit</span>
													<input type="checkbox" name="bulk_has_pool_access" id="resadd_bulk_has_pool" value="1" class="h-4 w-4 accent-emerald-700 rounded cursor-pointer">
												</div>
												<input type="hidden" name="pool_passes" id="resadd_bulk_pool_passes" value="0">
											</div>
										</div>

										<div class="flex items-center justify-between pt-1 gap-3">
											<label class="inline-flex items-center gap-2 cursor-pointer select-none" for="resAddBlockSameGroup" title="When checked, prevents adding a duplicate group; uncheck to auto-add into the existing group">
												<input type="checkbox" id="resAddBlockSameGroup" checked class="h-4 w-4 accent-emerald-700 rounded cursor-pointer">
												<span class="text-xs font-semibold text-neutral-700 dark:text-neutral-300">Block same group</span>
											</label>
											<button type="submit" class="inline-flex h-9 items-center gap-1.5 cursor-pointer rounded-lg border-0 bg-emerald-800 px-4 text-xs font-semibold text-white transition-colors hover:bg-emerald-900">
												<svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
												<span>Add Companions</span>
											</button>
										</div>
									</form>
								</div>

								<!-- RIGHT SIDE: STAGED LIST & FEE LEDGER -->
								<div class="lg:col-span-6 min-w-0 space-y-4">
									<div class="rounded-xl border border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-900/40 p-4">
										<div class="mb-3 flex items-center justify-between border-b border-neutral-200 dark:border-neutral-800 pb-2.5">
											<h4 class="m-0 text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-neutral-300">Staged Companions</h4>
											<div class="flex items-center gap-2">
												<span id="reservationAddCompanionPreviewCount" class="rounded-md bg-neutral-200/70 dark:bg-neutral-800 px-2 py-0.5 text-[11px] font-semibold text-neutral-700 dark:text-neutral-300">0 companions</span>
												<button type="button" id="resAddCompanionClearBtn" class="hidden text-xs font-semibold text-red-600 hover:text-red-700 cursor-pointer border-0 bg-transparent p-0">Clear</button>
											</div>
										</div>

										<div id="reservationAddCompanionPreviewList" class="grid gap-2 max-h-[260px] overflow-auto pr-1 [scrollbar-width:thin]">
											<p class="m-auto max-w-[240px] text-center text-xs text-neutral-400 py-5">Fill the form on the left to add companions.</p>
										</div>
									</div>

									<div class="rounded-xl border border-neutral-200 dark:border-neutral-800 bg-white dark:bg-neutral-900/60 p-4">
										<div class="mb-2.5 flex items-center justify-between border-b border-neutral-200 dark:border-neutral-800 pb-2">
											<span class="text-[11px] font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">Payment Calculation</span>
											<span id="resAddCalcPeriodBadge" class="rounded bg-neutral-100 dark:bg-neutral-800 px-2 py-0.5 text-[11px] font-semibold text-neutral-700 dark:text-neutral-300">Daytime</span>
										</div>
										<div class="space-y-1.5 text-xs text-neutral-700 dark:text-neutral-300">
											<div class="flex justify-between items-center">
												<span class="text-neutral-500">Adult Entrance (<span id="resAddCalcAdultCount">0</span>)</span>
												<span id="resAddCalcAdultSubtotal" class="font-mono font-medium">₱0.00</span>
											</div>
											<div class="flex justify-between items-center">
												<span class="text-neutral-500">Child Entrance (<span id="resAddCalcChildCount">0</span>)</span>
												<span id="resAddCalcChildSubtotal" class="font-mono font-medium">₱0.00</span>
											</div>
											<div class="flex justify-between items-center" id="resAddCalcFreeRow" style="display: none;">
												<span class="text-amber-700 dark:text-amber-300">Free Passes (<span id="resAddCalcFreeCount">0</span>)</span>
												<span class="font-mono font-medium text-amber-700 dark:text-amber-300">₱0.00</span>
											</div>
											<div class="flex justify-between items-center">
												<span class="text-neutral-500">Pool Access (<span id="resAddCalcPoolCount">0</span>)</span>
												<span id="resAddCalcPoolSubtotal" class="font-mono font-medium">₱0.00</span>
											</div>
											<div class="flex justify-between items-center" id="resAddCalcFreePoolRow" style="display: none;">
												<span class="text-emerald-700 dark:text-emerald-300">Free Pool Passes (<span id="resAddCalcFreePoolCount">0</span>)</span>
												<span class="font-mono font-medium text-emerald-700 dark:text-emerald-300">₱0.00</span>
											</div>
											<div class="flex justify-between items-center" id="resAddCalcExtraHeadRow" style="display: none;">
												<span class="text-amber-700 dark:text-amber-300">Extra Capacity (<span id="resAddCalcExtraHeadCount">0</span>)</span>
												<span id="resAddCalcExtraHeadSubtotal" class="font-mono font-medium text-amber-700 dark:text-amber-300">₱0.00</span>
											</div>
											<div class="flex justify-between items-center border-t border-neutral-200 dark:border-neutral-800 pt-2 mt-2 font-bold">
												<span class="text-neutral-900 dark:text-white">Total Calculated</span>
												<span id="resAddCalcGrandTotal" class="font-mono text-sm font-bold text-emerald-800 dark:text-emerald-400">₱0.00</span>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>

						<!-- PINNED MODAL FOOTER -->
						<div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-neutral-200 dark:border-neutral-800 bg-neutral-50 dark:bg-[#1a1e1b] px-6 py-3.5">
							<div class="text-xs font-medium text-neutral-500 flex items-center gap-2">
								<span id="resAddCompanionFooterSummary">0 companions added so far</span>
								<span>&bull;</span>
								<span>Total: <strong id="resAddFooterTotalPayment" class="font-mono text-sm font-bold text-neutral-900 dark:text-white">₱0.00</strong></span>
							</div>
							<div class="flex items-center gap-2">
								<button type="button" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 px-4 text-xs font-semibold text-neutral-700 dark:text-neutral-200 transition-colors hover:bg-neutral-100" data-close-reservation-add-companion="true">Cancel</button>
								<button type="button" id="reservationAddAllCompanionsBtn" class="inline-flex h-9 items-center gap-1.5 cursor-pointer rounded-lg border-0 bg-emerald-800 px-4 text-xs font-semibold text-white transition-colors hover:bg-emerald-900 disabled:cursor-not-allowed disabled:opacity-50" disabled>
									<span>Review &amp; Confirm</span>
								</button>
							</div>
						</div>
					</div>
				</div>

				{{-- Confirmation Modal for Adding Companions to Active Reservation --}}
				<div class="guest-modal guest-modal--compact hidden" id="reservationAddCompanionConfirmModal" aria-hidden="true" style="z-index: 1350 !important;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/75" data-close-res-add-confirm="true"></div>
					<div class="guest-modal__content guest-modal__content--compact relative z-[1] w-full max-w-[560px] max-h-[min(90vh,820px)] overflow-y-auto rounded-3xl bg-hp-cream p-5 sm:p-6 shadow-2xl dark:bg-[rgba(26,30,28,0.98)] border border-glass-border" role="dialog" aria-modal="true" aria-labelledby="resAddConfirmTitle">
						<button type="button" class="guest-modal__close absolute right-4 top-4 cursor-pointer w-8 h-8 rounded-full border border-gray-300/80 bg-white/80 text-gray-500 hover:bg-red-50 hover:border-red-300 hover:text-red-600 dark:border-white/15 dark:bg-white/10 dark:text-gray-300 flex items-center justify-center transition-all duration-200 z-10" data-close-res-add-confirm="true" aria-label="Close confirmation">&times;</button>
						
						<!-- Header -->
						<div class="guest-modal__header mb-4 flex items-center gap-3 border-b border-glass-border pb-3">
							<div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-hp-green/15 text-hp-green">
								<i class="bi bi-receipt text-xl"></i>
							</div>
							<div>
								<h3 id="resAddConfirmTitle" class="guest-modal__title m-0 font-display text-lg sm:text-xl font-bold text-hp-text dark:text-[#f3f4f6]">Confirm Additional Companion Payment</h3>
								<p class="m-0 text-xs text-hp-text-muted">Review payment calculation before adding companion(s) to this reservation</p>
							</div>
						</div>

						<div class="guest-modal__body grid gap-3.5">
							<!-- Reservation & Guest Target Banner -->
							<div class="rounded-2xl border border-glass-border bg-glass/60 dark:bg-white/5 p-3.5 text-xs text-hp-text grid gap-2">
								<div class="flex justify-between items-center border-b border-glass-border/40 pb-2">
									<span class="text-hp-text-muted font-semibold">Active Reservation:</span>
									<strong id="resAddConfirmResNumber" class="font-bold text-hp-text text-sm">#—</strong>
								</div>
								<div class="flex justify-between items-center">
									<span class="text-hp-text-muted font-semibold">Booker Name:</span>
									<span id="resAddConfirmBookerName" class="font-medium text-hp-text">—</span>
								</div>
								<div class="flex justify-between items-center border-t border-glass-border/40 pt-1.5">
									<span class="text-hp-text-muted font-semibold">New Companions to Add:</span>
									<span id="resAddConfirmTotalGuests" class="font-bold text-hp-green">0 Guests</span>
								</div>
								<div class="text-[0.75rem] text-hp-text-muted" id="resAddConfirmCompanionsSummary">
									—
								</div>
							</div>

							<!-- Itemized Fees Breakdown -->
							<div class="rounded-2xl border border-glass-border bg-glass p-3.5 text-xs text-hp-text grid gap-2">
								<div class="flex justify-between items-center border-b border-glass-border/40 pb-1.5">
									<span class="font-bold text-hp-text-muted uppercase tracking-wider text-[0.7rem]">Fee Breakdown</span>
									<span id="resAddConfirmPeriodBadge" class="rounded-full bg-hp-green/15 px-2 py-0.5 text-[0.7rem] font-bold text-hp-green">Daytime</span>
								</div>

								<div class="flex justify-between items-center">
									<span class="text-hp-text-muted" id="resAddConfirmAdultLabel">Adult Entrance:</span>
									<span id="resAddConfirmAdultAmount" class="font-medium">₱0.00</span>
								</div>
								<div class="flex justify-between items-center">
									<span class="text-hp-text-muted" id="resAddConfirmChildLabel">Child Entrance:</span>
									<span id="resAddConfirmChildAmount" class="font-medium">₱0.00</span>
								</div>
								<div class="flex justify-between items-center" id="resAddConfirmFreeRow" style="display: none;">
									<span class="text-amber-800 dark:text-amber-300" id="resAddConfirmFreeLabel">Free Entrance:</span>
									<span class="font-medium text-amber-800 dark:text-amber-300">₱0.00 (Free)</span>
								</div>
								<div class="flex justify-between items-center">
									<span class="text-hp-text-muted" id="resAddConfirmPoolLabel">Pool Access:</span>
									<span id="resAddConfirmPoolAmount" class="font-medium">₱0.00</span>
								</div>
								<div class="flex justify-between items-center" id="resAddConfirmFreePoolRow" style="display: none;">
									<span class="text-sky-800 dark:text-sky-300" id="resAddConfirmFreePoolLabel">Free Pool Access:</span>
									<span class="font-medium text-sky-800 dark:text-sky-300">₱0.00 (Benefit)</span>
								</div>
								<div class="flex justify-between items-center" id="resAddConfirmExtraHeadRow" style="display: none;">
									<span class="text-amber-800 dark:text-amber-300" id="resAddConfirmExtraHeadLabel">Extra Head Fee (Capacity Limit):</span>
									<span id="resAddConfirmExtraHeadAmount" class="font-medium text-amber-800 dark:text-amber-300">₱0.00</span>
								</div>
							</div>

							<!-- Big Highlighted Payment Box -->
							<div class="rounded-2xl border border-hp-green/30 bg-hp-green/10 p-4 text-center">
								<span class="block text-xs font-bold uppercase tracking-wider text-hp-green">Total Additional Payment</span>
								<strong id="resAddConfirmGrandTotal" class="block font-display text-3xl font-extrabold text-hp-green-dark dark:text-[#4ade80] mt-1">₱0.00</strong>
								<span id="resAddConfirmPaymentBadge" class="mt-1.5 inline-block rounded-full bg-hp-green px-3.5 py-1 text-[0.72rem] font-bold uppercase tracking-wider text-white">To Collect at Counter</span>
							</div>
						</div>

						<!-- Action Buttons -->
						<div class="guest-form__actions mt-5 flex flex-wrap justify-end gap-3 border-t border-glass-border pt-4">
							<button type="button" class="guest-form__button--secondary cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2 text-xs font-semibold text-hp-text transition-all duration-200 hover:bg-glass-hover hover:border-glass-border-strong" data-close-res-add-confirm="true">Back / Edit</button>
							<button type="button" class="inline-flex items-center gap-2 cursor-pointer rounded-xl border-0 bg-hp-green px-6 py-2.5 text-xs sm:text-sm font-bold text-white transition-all duration-200 hover:bg-hp-green-dark shadow-md active:scale-[0.98]" id="resAddConfirmSubmitBtn">
								<i class="bi bi-check2-circle text-base"></i>
								<span>Confirm & Add Companions</span>
							</button>
						</div>
					</div>
				</div>

				<!-- Reservation Edit Companion Group Modal -->
				<div class="guest-modal hidden" id="resAddGroupEditModal" aria-hidden="true" style="z-index: 1350 !important;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/60 dark:bg-black/80" data-close-res-group-edit-modal="true"></div>
					<div class="guest-modal__content relative z-[1] w-full max-w-[560px] !max-h-none !overflow-visible rounded-2xl bg-hp-cream p-5 sm:p-6 shadow-2xl dark:bg-[rgba(26,30,28,0.98)] border border-glass-border animate-fade-in" role="dialog" aria-modal="true" aria-labelledby="resAddGroupEditTitle">
						<button type="button" class="group absolute right-4 top-4 cursor-pointer w-8 h-8 rounded-full border border-gray-300/80 bg-white/80 hover:bg-red-50 hover:border-red-300 text-gray-500 hover:text-red-600 dark:border-white/15 dark:bg-white/10 dark:text-gray-300 dark:hover:bg-red-950/40 dark:hover:border-red-800/60 dark:hover:text-red-400 flex items-center justify-center transition-all duration-200 shadow-xs z-10" data-close-res-group-edit-modal="true" aria-label="Close modal">
							<i class="bi bi-x-lg text-xs font-bold transition-transform duration-200 group-hover:rotate-90"></i>
						</button>

						<!-- Modal Header -->
						<div class="mb-3 flex items-center gap-3 border-b border-glass-border/60 pb-3">
							<div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-hp-green/15 text-hp-green">
								<i class="bi bi-people-fill text-lg"></i>
							</div>
							<div>
								<h3 id="resAddGroupEditTitle" class="m-0 font-display text-base font-bold text-hp-text dark:text-[#f3f4f6]">Edit Companion Group</h3>
								<p class="m-0 text-xs text-hp-text-muted">Adjust group size and access privileges</p>
							</div>
						</div>

						<!-- Demographics Badge -->
						<div class="mb-3 flex flex-wrap items-center gap-2">
							<span id="resAddGroupEditDemographicsBadge" class="inline-flex items-center gap-1.5 rounded-lg bg-hp-green/15 text-hp-green px-3 py-1 text-xs font-bold"></span>
							<span id="resAddGroupEditAmenityBadge" class="hidden inline-flex items-center gap-1.5 rounded-lg bg-amber-500/15 text-amber-800 dark:text-amber-300 border border-amber-500/30 px-2.5 py-1 text-xs font-bold"></span>
						</div>

						<form id="resAddGroupEditForm" class="grid gap-3" action="#">
							<input type="hidden" id="resAddGroupEditIndex" value="-1">

							<!-- Row 1: Group Quantity -->
							<div class="flex items-center justify-between gap-3 rounded-xl border border-glass-border bg-glass/60 dark:bg-white/5 px-3.5 py-2.5">
								<div>
									<label class="text-sm font-bold text-hp-text dark:text-[#f3f4f6] flex items-center gap-2 cursor-pointer m-0" for="resAddGroupEditQuantityInput">
										<i class="bi bi-people text-hp-green text-base"></i> Group Quantity
									</label>
									<p class="m-0 text-xs text-hp-text-muted">Total number of guests in this group</p>
								</div>
								<div class="flex items-center gap-1 rounded-lg border border-glass-border bg-white/90 dark:bg-black/30 p-1 shadow-2xs">
									<button type="button" id="resAddGroupEditQtyMinusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-black/5 dark:bg-white/10 text-base font-extrabold text-hp-text hover:bg-black/10 active:scale-95 transition-all" title="Decrease quantity">−</button>
									<input type="number" id="resAddGroupEditQuantityInput" min="1" max="500" value="1" class="no-spinners m-0 w-14 border-0 bg-transparent text-center font-display text-base font-bold text-hp-green-dark dark:text-hp-green focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
									<button type="button" id="resAddGroupEditQtyPlusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-black/5 dark:bg-white/10 text-base font-extrabold text-hp-text hover:bg-black/10 active:scale-95 transition-all" title="Increase quantity">+</button>
								</div>
							</div>

							<!-- Row 2: Free Entrance & Pool Access -->
							<div class="grid grid-cols-1 gap-3" id="resAddGroupEditAccessRow">
								<!-- Free Entrance Access (Hidden: Entrance fee is automated) -->
								<div class="hidden" id="resAddGroupEditFreeWrap" style="display: none !important;">
									<div class="flex items-center justify-between gap-1.5">
										<label class="text-xs font-bold text-amber-900 dark:text-amber-200 flex items-center gap-1.5 cursor-pointer m-0 truncate select-none" for="resAddGroupEditFreeInput">
											<i class="bi bi-ticket-perforated-fill text-amber-600 text-sm"></i> Free Entrance
										</label>
										<span class="text-xs font-bold text-amber-800 dark:text-amber-300 shrink-0" id="resAddGroupEditFreeHint">0 of 1</span>
									</div>
									<div class="flex items-center gap-1 rounded-lg border border-amber-500/20 bg-white/95 dark:bg-black/30 p-1 shadow-2xs">
										<button type="button" id="resAddGroupEditFreeMinusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-black/5 dark:bg-white/10 text-sm font-extrabold text-amber-900 dark:text-amber-200 hover:bg-black/10 active:scale-95 transition-all">−</button>
										<input type="number" id="resAddGroupEditFreeInput" min="0" max="1" value="0" class="no-spinners m-0 w-full flex-1 border-0 bg-transparent text-center font-display text-sm font-bold text-amber-950 dark:text-amber-100 focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
										<button type="button" id="resAddGroupEditFreePlusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-black/5 dark:bg-white/10 text-sm font-extrabold text-amber-900 dark:text-amber-200 hover:bg-black/10 active:scale-95 transition-all">+</button>
									</div>
									<div class="flex items-center justify-end gap-1.5 pt-0.5">
										<button type="button" id="resAddGroupEditFreeZeroBtn" class="cursor-pointer rounded-lg border border-amber-500/25 bg-white/80 dark:bg-white/10 px-2.5 py-1 text-xs font-bold text-amber-800 dark:text-amber-300 hover:bg-amber-500/20 active:scale-95 transition-all">None (0)</button>
										<button type="button" id="resAddGroupEditFreeAllBtn" class="cursor-pointer rounded-lg border border-amber-500/25 bg-white/80 dark:bg-white/10 px-2.5 py-1 text-xs font-bold text-amber-800 dark:text-amber-300 hover:bg-amber-500/20 active:scale-95 transition-all">All Free</button>
									</div>
								</div>

								<!-- Pool Access Passes -->
								<div class="rounded-xl border border-sky-500/30 bg-sky-500/5 dark:bg-sky-500/10 p-3 flex flex-col justify-between gap-2 transition-all w-full" id="resAddGroupEditPoolWrap">
									<div class="flex items-center justify-between gap-1.5">
										<label class="text-xs font-bold text-sky-900 dark:text-sky-200 flex items-center gap-1.5 cursor-pointer m-0 truncate select-none" for="resAddGroupEditPoolInput">
											<i class="bi bi-water text-sky-600 text-sm"></i> Pool Passes
										</label>
										<span class="text-xs font-bold text-sky-800 dark:text-sky-300 shrink-0" id="resAddGroupEditPoolHint">0 of 1</span>
									</div>
									<div class="flex items-center gap-1 rounded-lg border border-sky-500/20 bg-white/95 dark:bg-black/30 p-1 shadow-2xs">
										<button type="button" id="resAddGroupEditPoolMinusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-black/5 dark:bg-white/10 text-sm font-extrabold text-sky-900 dark:text-sky-200 hover:bg-black/10 active:scale-95 transition-all">−</button>
										<input type="number" id="resAddGroupEditPoolInput" min="0" max="1" value="0" class="no-spinners m-0 w-full flex-1 border-0 bg-transparent text-center font-display text-sm font-bold text-sky-950 dark:text-sky-100 focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
										<button type="button" id="resAddGroupEditPoolPlusBtn" class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-md border-0 bg-black/5 dark:bg-white/10 text-sm font-extrabold text-sky-900 dark:text-sky-200 hover:bg-black/10 active:scale-95 transition-all">+</button>
									</div>
									<div class="flex items-center justify-end gap-1.5 pt-0.5">
										<button type="button" id="resAddGroupEditPoolZeroBtn" class="cursor-pointer rounded-lg border border-sky-500/25 bg-white/80 dark:bg-white/10 px-2.5 py-1 text-xs font-bold text-sky-800 dark:text-sky-300 hover:bg-sky-500/20 active:scale-95 transition-all">None (0)</button>
										<button type="button" id="resAddGroupEditPoolAllBtn" class="cursor-pointer rounded-lg border border-sky-500/25 bg-white/80 dark:bg-white/10 px-2.5 py-1 text-xs font-bold text-sky-800 dark:text-sky-300 hover:bg-sky-500/20 active:scale-95 transition-all">All Pool</button>
									</div>
								</div>
							</div>

							<!-- Actions -->
							<div class="mt-1 flex items-center justify-end gap-2.5 border-t border-glass-border/60 pt-3">
								<button type="button" class="cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2 text-xs sm:text-sm font-semibold text-hp-text transition-colors hover:bg-glass-hover" data-close-res-group-edit-modal="true">Cancel</button>
								<button type="submit" class="inline-flex items-center gap-1.5 cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2 text-xs sm:text-sm font-bold text-white shadow-xs transition-all hover:bg-hp-green-dark active:scale-[0.98]">
									<i class="bi bi-check-lg text-sm"></i>
									<span>Apply Changes</span>
								</button>
							</div>
						</form>
					</div>
				</div>

				{{-- Scan QR Modal --}}
				<div class="guest-modal guest-modal--add fixed inset-0 z-[1100] hidden items-center justify-center is-open:flex" id="scanQrModal" aria-hidden="true" style="z-index: 1100;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-scan-modal="true"></div>
					<div class="guest-modal__content guest-modal__content--wide relative z-[1] flex w-full max-w-[900px] max-h-[min(84vh,760px)] flex-row overflow-y-auto rounded-2xl bg-hp-cream p-6 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="scanQrModalTitle">
						<button type="button" class="guest-modal__close absolute right-3 top-3 cursor-pointer border-0 bg-transparent text-2xl text-hp-text" data-close-scan-modal="true" aria-label="Close QR scanner">&times;</button>
						<div class="flex flex-1 flex-col justify-center p-6">
							<h3 id="scanQrModalTitle" class="guest-modal__title m-0 mb-6 font-display text-xl text-hp-text">Scan Reservation QR</h3>
							<p class="scan-modal__hint mb-6 text-sm leading-relaxed text-hp-text">Allow camera access and hold the reservation QR code in front of the lens.</p>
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

				{{-- Companion modal used by check-in flow --}}
				<div class="guest-modal guest-modal--compact" id="checkInCompanionModal" aria-hidden="true">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-check-in-companion-modal="true"></div>
					<div class="guest-modal__content guest-modal__content--compact relative z-[1] w-full max-w-[500px] max-h-[min(84vh,760px)] overflow-y-auto rounded-2xl bg-glass p-6 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="checkInCompanionModalTitle">
						<button type="button" class="guest-modal__close absolute right-3 top-3 cursor-pointer border-0 bg-transparent text-2xl text-hp-text" data-close-check-in-companion-modal="true" aria-label="Close companion form">&times;</button>
						<h3 id="checkInCompanionModalTitle" class="guest-modal__title m-0 font-display text-xl text-hp-text">Add Companion</h3>
						<form id="checkInCompanionForm" class="guest-form mt-6 grid gap-4" action="#">
							<div class="guest-form__row guest-form__row--three grid grid-cols-1 gap-4 sm:grid-cols-3">
								<label class="guest-form__field grid gap-1.5">
									<span class="text-sm font-semibold text-hp-text">First name</span>
									<input type="text" name="first_name" placeholder="First name" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm text-hp-text transition-colors duration-300 placeholder:text-hp-text-muted/60 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
								</label>
								<label class="guest-form__field grid gap-1.5">
									<span class="text-sm font-semibold text-hp-text">Middle name</span>
									<input type="text" name="middle_name" placeholder="Middle name" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm text-hp-text transition-colors duration-300 placeholder:text-hp-text-muted/60 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
								</label>
								<label class="guest-form__field grid gap-1.5">
									<span class="text-sm font-semibold text-hp-text">Last name</span>
									<input type="text" name="last_name" placeholder="Last name" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm text-hp-text transition-colors duration-300 placeholder:text-hp-text-muted/60 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
								</label>
							</div>
							<div class="guest-form__row guest-form__row--three grid grid-cols-1 gap-4 sm:grid-cols-3">
								<label class="guest-form__field grid gap-1.5">
									<span class="text-sm font-semibold text-hp-text">Age</span>
									<input type="number" name="age" min="0" placeholder="Age" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm text-hp-text transition-colors duration-300 placeholder:text-hp-text-muted/60 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
								</label>
								<label class="guest-form__field grid gap-1.5">
									<span class="text-sm font-semibold text-hp-text">Gender</span>
									<select name="gender" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm text-hp-text transition-colors duration-300 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
										<option value="">Select gender</option>
										<option value="Male">Male</option>
										<option value="Female">Female</option>
									</select>
								</label>
								<label class="guest-form__field grid gap-1.5">
									<span class="text-sm font-semibold text-hp-text">Nationality</span>
									<select name="is_foreigner" id="checkInCompanionIsForeigner" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm text-hp-text transition-colors duration-300 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
										<option value="0" selected>Filipino</option>
										<option value="1">Foreigner</option>
									</select>
								</label>
							</div>
							<div class="guest-form__row guest-form__row--two grid grid-cols-1 gap-4 sm:grid-cols-2">
								<label class="guest-form__field grid gap-1.5">
									<span class="text-sm font-semibold text-hp-text">Phone</span>
									<input type="text" name="phone" placeholder="Phone number" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm text-hp-text transition-colors duration-300 placeholder:text-hp-text-muted/60 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
								</label>
								<label class="guest-form__field grid gap-1.5">
									<span class="text-sm font-semibold text-hp-text">Email</span>
									<input type="email" name="email" placeholder="Email address" class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm text-hp-text transition-colors duration-300 placeholder:text-hp-text-muted/60 focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
								</label>
							</div>
							<div class="guest-form__actions flex flex-wrap justify-end gap-3">
								<button type="button" class="guest-form__secondary cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2.5 text-sm font-semibold text-hp-text transition-all duration-200 hover:bg-glass-hover hover:border-glass-border-strong" data-close-check-in-companion-modal="true">Cancel</button>
								<button type="submit" class="guest-form__button cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-hp-green-dark">Add Companion</button>
							</div>
						</form>
					</div>
				</div>

				{{-- Check In Confirmation Modal --}}
				<div class="guest-modal guest-modal--compact" id="checkInConfirmationModal" aria-hidden="true">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-check-in-confirmation="true"></div>
					<div class="guest-modal__content guest-modal__content--compact relative z-[1] w-full max-w-[500px] max-h-[min(84vh,760px)] overflow-y-auto rounded-2xl bg-glass p-6 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="checkInConfirmationTitle">
						<button type="button" class="guest-modal__close absolute right-3 top-3 cursor-pointer border-0 bg-transparent text-2xl text-hp-text" data-close-check-in-confirmation="true" aria-label="Close confirmation">&times;</button>
						<h3 id="checkInConfirmationTitle" class="guest-modal__title m-0 font-display text-xl text-hp-text">Check In Reservation</h3>
						<div id="checkInConfirmationBody" class="guest-modal__body mt-6 grid gap-4"></div>
						<div class="guest-form__actions mt-6 flex flex-wrap justify-end gap-3">
							<button type="button" class="guest-form__secondary cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2.5 text-sm font-semibold text-hp-text transition-all duration-200 hover:bg-glass-hover hover:border-glass-border-strong" data-close-check-in-confirmation="true">Cancel</button>
							<button type="button" class="guest-form__button cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-hp-green-dark" id="confirmCheckInBtn">Yes, Check In</button>
						</div>
					</div>
				</div>

				{{-- Companion Groups Summary Modal --}}
				<div class="guest-modal guest-modal--compact" id="companionSummaryModal" aria-hidden="true">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-companion-summary="true"></div>
					<div class="guest-modal__content guest-modal__content--compact relative z-[1] w-full max-w-[500px] max-h-[min(84vh,760px)] overflow-y-auto rounded-2xl bg-glass p-6 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="companionSummaryTitle">
						<button type="button" class="guest-modal__close absolute right-3 top-3 cursor-pointer border-0 bg-transparent text-2xl text-hp-text" data-close-companion-summary="true" aria-label="Close summary">&times;</button>
						<h3 id="companionSummaryTitle" class="guest-modal__title m-0 font-display text-xl text-hp-text">Companion Groups Summary</h3>
						<div id="companionSummaryBody" class="guest-modal__body mt-6 grid gap-4"></div>
						<div class="guest-form__actions mt-6 flex flex-wrap justify-end gap-3">
							<button type="button" class="guest-form__secondary cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2.5 text-sm font-semibold text-hp-text transition-all duration-200 hover:bg-glass-hover hover:border-glass-border-strong" data-close-companion-summary="true">Cancel</button>
							<button type="button" class="guest-form__button cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-hp-green-dark" id="proceedToCheckInBtn">Proceed to Check In</button>
						</div>
					</div>
				</div>

				{{-- Bulk Companion Modal --}}
				<div class="guest-modal guest-modal--compact" id="bulkCompanionModal" aria-hidden="true" style="z-index: 1250;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-bulk-companion-modal="true"></div>
					<div class="guest-modal__content guest-modal__content--compact relative z-[1] w-full max-w-[500px] max-h-[min(84vh,760px)] overflow-y-auto rounded-2xl bg-glass p-6 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="bulkCompanionModalTitle">
						<button type="button" class="guest-modal__close absolute right-3 top-3 cursor-pointer border-0 bg-transparent text-2xl text-hp-text" data-close-bulk-companion-modal="true" aria-label="Close bulk companion form">&times;</button>

						<div class="guest-modal__header mb-4 flex flex-col items-center gap-1 border-b-0 pb-0 text-center">
							<div class="guest-modal__icon-wrap mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-hp-green-mid text-white shadow-[0_4px_12px_rgba(46,125,85,0.2)]">
								<svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
									<path d="M4.5 6.375a4.125 4.125 0 118.25 0 4.125 4.125 0 01-8.25 0zM14.25 8.625a3.375 3.375 0 116.75 0 3.375 3.375 0 01-6.75 0zM1.5 19.125a7.125 7.125 0 0114.25 0v.003l-.001.119a.75.75 0 01-.363.63 13.067 13.067 0 01-6.761 1.873c-2.472 0-4.786-.684-6.76-1.873a.75.75 0 01-.364-.63l-.001-.122zM17.25 19.128l-.001.144a2.25 2.25 0 01-.233.96 10.088 10.088 0 005.06-1.01.75.75 0 00.42-.643 4.875 4.875 0 00-6.957-4.611 8.586 8.586 0 011.71 5.157v.003z" />
								</svg>
							</div>
							<h3 id="bulkCompanionModalTitle" class="guest-modal__title m-0 font-display text-xl text-hp-text">Add Companions in Bulk</h3>
							<p class="guest-modal__subtitle mt-1 text-sm text-hp-text-muted">Quickly generate multiple companions of the same demographic profile.</p>
						</div>

						<form id="bulkCompanionForm" class="guest-form mt-6 grid gap-4" action="#">
							<div class="bulk-panel mb-6 rounded-2xl border border-glass-border bg-glass-hover p-5">
								<div class="guest-form__row guest-form__row--two grid grid-cols-1 gap-4 sm:grid-cols-2">
									<div class="bulk-field flex flex-col gap-2">
										<span class="bulk-field__label text-[0.8rem] font-semibold uppercase tracking-[0.5px] text-hp-text-muted">Gender</span>
										<div class="bulk-segment flex overflow-hidden rounded-xl border border-glass-border bg-glass">
											<label class="bulk-segment__btn relative flex-1 cursor-pointer text-center">
												<input type="radio" name="gender" value="Male" checked class="absolute h-0 w-0 opacity-0">
												<span class="block border-r border-glass-border px-2 py-2.5 text-sm font-medium transition-all duration-200">Male</span>
											</label>
											<label class="bulk-segment__btn relative flex-1 cursor-pointer text-center">
												<input type="radio" name="gender" value="Female" class="absolute h-0 w-0 opacity-0">
												<span class="block px-2 py-2.5 text-sm font-medium transition-all duration-200">Female</span>
											</label>
										</div>
									</div>

									<div class="bulk-field flex flex-col gap-2">
										<span class="bulk-field__label text-[0.8rem] font-semibold uppercase tracking-[0.5px] text-hp-text-muted">Nationality</span>
										<div class="bulk-segment flex overflow-hidden rounded-xl border border-glass-border bg-glass">
											<label class="bulk-segment__btn relative flex-1 cursor-pointer text-center">
												<input type="radio" name="is_foreigner" value="0" checked class="absolute h-0 w-0 opacity-0">
												<span class="block border-r border-glass-border px-2 py-2.5 text-sm font-medium transition-all duration-200">Filipino</span>
											</label>
											<label class="bulk-segment__btn relative flex-1 cursor-pointer text-center">
												<input type="radio" name="is_foreigner" value="1" class="absolute h-0 w-0 opacity-0">
												<span class="block px-2 py-2.5 text-sm font-medium transition-all duration-200">Foreigner</span>
											</label>
										</div>
									</div>
								</div>

								<div class="guest-form__row mt-5 grid gap-4">
									<label class="guest-form__field grid gap-1.5">
										<span class="text-[0.8rem] font-semibold uppercase tracking-[0.5px] text-hp-text-muted">Age Group</span>
										<select name="age_group" id="bulkCompanionAgeGroup" class="w-full cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-3 text-sm text-hp-text">
											<option value="0-12">Kids (0-12 years)</option>
											<option value="13-17">Teens (13-17 years)</option>
											<option value="18-59">Adults (18-59 years)</option>
											<option value="60+">Seniors (60+ years)</option>
										</select>
									</label>
								</div>
							</div>

							<!-- Quantity Stepper -->
							<div class="bulk-quantity-panel text-center">
								<span class="bulk-field__label mb-3 block text-[0.85rem] font-semibold uppercase tracking-[0.5px] text-hp-text-muted">Number of Companions</span>
								<div class="bulk-stepper inline-flex items-center overflow-hidden rounded-2xl border border-glass-border-strong bg-glass shadow-glass">
									<button type="button" class="bulk-stepper__btn flex h-12 w-12 cursor-pointer items-center justify-center border-0 bg-transparent text-hp-text transition-colors duration-200 hover:bg-glass-hover" id="bulkBtnMinus" aria-label="Decrease quantity">
										<svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h12.5a.75.75 0 010 1.5H3.75A.75.75 0 013 10z" clip-rule="evenodd" /></svg>
									</button>
									<input type="number" name="quantity" id="bulkCompanionQuantity" class="bulk-stepper__input h-12 w-[60px] border-x border-glass-border bg-transparent text-center text-xl font-bold text-hp-text [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none" min="1" max="50" value="1" required>
									<button type="button" class="bulk-stepper__btn flex h-12 w-12 cursor-pointer items-center justify-center border-0 bg-transparent text-hp-text transition-colors duration-200 hover:bg-glass-hover" id="bulkBtnPlus" aria-label="Increase quantity">
										<svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v5.5h5.5a.75.75 0 010 1.5h-5.5v5.5a.75.75 0 01-1.5 0v-5.5h-5.5a.75.75 0 010-1.5h5.5v-5.5A.75.75 0 0110 3z" clip-rule="evenodd" /></svg>
									</button>
								</div>
							</div>

							<div class="guest-form__actions mt-8 flex gap-4">
								<button type="button" class="guest-form__secondary flex-1 cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2.5 text-sm font-semibold text-hp-text transition-all duration-200 hover:bg-glass-hover hover:border-glass-border-strong" data-close-bulk-companion-modal="true">Cancel</button>
								<button type="submit" class="guest-form__button flex flex-[2] cursor-pointer items-center justify-center gap-2 rounded-xl border-0 bg-hp-green-mid px-5 py-2.5 text-sm font-semibold text-white transition-colors duration-200 hover:bg-hp-green-dark" id="generateCompanionsBtn">
									<svg class="h-[18px] w-[18px]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.75.75v5.5h5.5a.75.75 0 010 1.5h-5.5v5.5a.75.75 0 01-1.5 0v-5.5h-5.5a.75.75 0 010-1.5h5.5v-5.5A.75.75 0 0110 3z" clip-rule="evenodd" /></svg>
									Generate Companions
								</button>
							</div>
						</form>
					</div>
				</div>

				{{-- Bulk Group Manage Modal --}}
				<div class="guest-modal guest-modal--compact" id="bulkGroupManageModal" aria-hidden="true" style="z-index: 1250;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-bulk-manage-modal="true"></div>
					<div class="guest-modal__content relative z-[1] w-full max-w-[640px] max-h-[min(88vh,820px)] overflow-y-auto rounded-2xl bg-glass p-0 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="bulkGroupManageTitle">
						<button type="button" class="guest-modal__close absolute right-4 top-4 z-10 cursor-pointer border-0 bg-transparent text-2xl text-hp-text" data-close-bulk-manage-modal="true" aria-label="Close form">&times;</button>

						<div class="guest-modal__header flex flex-col items-center gap-1 border-b-0 p-6 pb-3 text-center">
							<div class="guest-modal__icon-wrap mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-[#6e9f54] to-[#2e7d55] text-white shadow-[0_4px_15px_rgba(46,125,85,0.3)]">
								<svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
								</svg>
							</div>
							<h3 id="bulkGroupManageTitle" class="guest-modal__title m-0 text-lg font-bold text-hp-text">Manage Companions</h3>
							<div class="mt-1 flex items-center justify-center gap-2 text-xs text-hp-text-muted">
								<span>Reservation</span>
								<span id="bulkManageResId" class="rounded-lg border border-glass-border bg-glass-hover px-2 py-0.5 font-semibold text-hp-text">#</span>
							</div>
						</div>

						<div class="guest-modal__body p-6 pt-0 text-center">
							<div class="mb-4 flex flex-wrap items-center justify-center gap-2">
								<div id="bulkManageDemographics" class="inline-flex items-center gap-1.5 rounded-full border border-dashed border-[rgba(46,125,85,0.3)] bg-hp-cream px-3.5 py-1.5 text-xs font-semibold text-hp-green-mid dark:bg-white/5">
									<!-- Rendered dynamically via JS -->
								</div>
								<div class="inline-flex items-center gap-1 rounded-full border border-glass-border bg-glass px-3 py-1.5 text-xs font-semibold text-hp-text-muted">
									<span>Total Inside:</span>
									<strong id="bulkManageActiveCount" class="text-hp-text">0</strong>
									<span>/</span>
									<span id="bulkManageTotalCount">0</span>
								</div>
							</div>

							{{-- 2 Separate Checkouters (Pool vs No Pool) --}}
							<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
								{{-- Section 1: Companions WITH Pool Access --}}
								<div class="rounded-2xl border border-sky-500/25 bg-sky-500/5 p-4 text-center flex flex-col justify-between dark:bg-sky-950/20">
									<div>
										<div class="inline-flex items-center gap-1.5 rounded-full bg-sky-500/15 border border-sky-500/30 px-3 py-1 text-xs font-bold text-sky-700 dark:text-sky-300 mb-2">
											<i class="bi bi-water"></i>
											<span>With Pool Pass</span>
										</div>

										<div class="my-2">
											<span id="bulkManagePoolActiveCount" class="font-['Montserrat',sans-serif] text-3xl font-extrabold leading-none text-sky-600 dark:text-sky-400">0</span>
											<div class="text-[0.75rem] text-hp-text-muted mt-1">
												<span>out of <strong id="bulkManagePoolTotalCount" class="text-hp-text">0</strong> inside</span>
											</div>
										</div>
									</div>

									<div id="bulkManagePoolControls" class="mt-3 pt-3 border-t border-sky-500/20">
										<div class="flex items-center justify-center gap-1.5 mb-2">
											<button type="button" id="bulkManagePoolQtyMinus" aria-label="Decrease quantity" class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-sky-500/30 bg-glass text-base text-hp-text hover:bg-sky-500/20 transition-colors">−</button>
											<input type="number" id="bulkManagePoolQtyInput" value="1" min="1" max="50" class="bulk-stepper__input h-8 w-14 border border-sky-500/30 rounded-lg bg-glass text-center text-sm font-bold text-hp-text [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none" aria-label="Pool companions to check out">
											<button type="button" id="bulkManagePoolQtyPlus" aria-label="Increase quantity" class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-sky-500/30 bg-glass text-base text-hp-text hover:bg-sky-500/20 transition-colors">+</button>
										</div>
										<div class="flex items-center gap-2">
											<button type="button" id="bulkManagePoolBtnDecrease" title="Quick check out 1 pool companion" class="flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-sky-500/30 bg-sky-500/15 text-sky-700 dark:text-sky-300 font-bold hover:bg-sky-500/25 transition-colors">−1</button>
											<button type="button" id="bulkManagePoolCheckOutBtn" class="flex-1 flex h-9 cursor-pointer items-center justify-center gap-1.5 rounded-xl border-0 bg-sky-600 px-3 text-xs font-bold text-white transition-colors hover:bg-sky-700 shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
												Check Out Pool
											</button>
										</div>
									</div>
									<div id="bulkManagePoolEmptyMsg" class="hidden text-xs text-hp-text-muted italic py-3">All pool companions checked out</div>
								</div>

								{{-- Section 2: Companions WITHOUT Pool Access --}}
								<div class="rounded-2xl border border-amber-500/25 bg-amber-500/5 p-4 text-center flex flex-col justify-between dark:bg-amber-950/20">
									<div>
										<div class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/15 border border-amber-500/30 px-3 py-1 text-xs font-bold text-amber-800 dark:text-amber-300 mb-2">
											<i class="bi bi-person-fill"></i>
											<span>Standard (No Pool)</span>
										</div>

										<div class="my-2">
											<span id="bulkManageNoPoolActiveCount" class="font-['Montserrat',sans-serif] text-3xl font-extrabold leading-none text-amber-700 dark:text-amber-400">0</span>
											<div class="text-[0.75rem] text-hp-text-muted mt-1">
												<span>out of <strong id="bulkManageNoPoolTotalCount" class="text-hp-text">0</strong> inside</span>
											</div>
										</div>
									</div>

									<div id="bulkManageNoPoolControls" class="mt-3 pt-3 border-t border-amber-500/20">
										<div class="flex items-center justify-center gap-1.5 mb-2">
											<button type="button" id="bulkManageNoPoolQtyMinus" aria-label="Decrease quantity" class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-amber-500/30 bg-glass text-base text-hp-text hover:bg-amber-500/20 transition-colors">−</button>
											<input type="number" id="bulkManageNoPoolQtyInput" value="1" min="1" max="50" class="bulk-stepper__input h-8 w-14 border border-amber-500/30 rounded-lg bg-glass text-center text-sm font-bold text-hp-text [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none" aria-label="Standard companions to check out">
											<button type="button" id="bulkManageNoPoolQtyPlus" aria-label="Increase quantity" class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-amber-500/30 bg-glass text-base text-hp-text hover:bg-amber-500/20 transition-colors">+</button>
										</div>
										<div class="flex items-center gap-2">
											<button type="button" id="bulkManageNoPoolBtnDecrease" title="Quick check out 1 standard companion" class="flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-amber-500/30 bg-amber-500/15 text-amber-800 dark:text-amber-300 font-bold hover:bg-amber-500/25 transition-colors">−1</button>
											<button type="button" id="bulkManageNoPoolCheckOutBtn" class="flex-1 flex h-9 cursor-pointer items-center justify-center gap-1.5 rounded-xl border-0 bg-amber-600 px-3 text-xs font-bold text-white transition-colors hover:bg-amber-700 shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
												Check Out Standard
											</button>
										</div>
									</div>
									<div id="bulkManageNoPoolEmptyMsg" class="hidden text-xs text-hp-text-muted italic py-3">All standard companions checked out</div>
								</div>
							</div>

							<div class="flex items-center justify-center gap-2 rounded-xl border border-glass-border bg-glass p-2.5 text-left text-[0.75rem] leading-[1.4] text-hp-text-muted">
								<svg class="h-4 w-4 shrink-0 text-hp-green" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
								<span>Check out companions with pool passes or standard companions separately by specifying quantity and clicking the corresponding checkout button.</span>
							</div>
						</div>
					</div>
					</div>
				</div>

				{{-- Adjust / Extend Stay Schedule Modal --}}
				<div class="guest-modal guest-modal--compact" id="extendStayModal" aria-hidden="true" style="z-index: 1250;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-extend-stay-modal="true"></div>
					<div class="guest-modal__content guest-modal__content--range relative z-[1] w-full max-w-[680px] max-h-[min(92vh,860px)] overflow-y-auto rounded-2xl bg-glass p-6 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="extendStayTitle">
						<button type="button" class="guest-modal__close absolute right-3.5 top-3.5 cursor-pointer border-0 bg-transparent text-2xl text-hp-text" data-close-extend-stay-modal="true" aria-label="Close modal">&times;</button>
						<div class="guest-modal__header mb-3 flex flex-wrap items-center justify-between gap-3 border-b border-[rgba(13,44,29,0.1)] pb-3 dark:border-white/10">
							<div class="flex items-center gap-2.5">
								<div class="flex h-9 w-9 items-center justify-center rounded-xl bg-hp-green/10 text-hp-green dark:bg-hp-green/20">
									<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
										<path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
									</svg>
								</div>
								<div>
									<h3 id="extendStayTitle" class="guest-modal__title m-0 font-display text-lg font-bold text-hp-text">Adjust Stay Schedule</h3>
									<span class="text-xs text-hp-text-muted">Reservation #<span id="extendStayResId"></span></span>
								</div>
							</div>
							<span class="rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3 py-1 text-xs font-bold text-emerald-600 dark:text-emerald-400" id="extendStayCurrentBadge">Stay Window</span>
						</div>

						<form id="extendStayForm" class="grid gap-3.5">
							<input type="hidden" id="extendStayNewEndDate" value="">
							<input type="hidden" id="extendStayNewEndSlot" value="Daytime">

							<div class="rounded-xl border border-glass-border bg-hp-cream/60 p-3 dark:bg-white/5">
								<div class="text-[0.7rem] font-bold uppercase tracking-wider text-hp-text-muted mb-0.5">Current Stay Schedule</div>
								<div class="text-xs font-bold text-hp-text" id="extendStayCurrentSummary">—</div>
								<div class="mt-1 text-[0.72rem] text-hp-text-muted" id="extendStayBoundaryHelp">You can extend the stay forward or step back as long as it does not cross booked amenities.</div>
							</div>

							{{-- Check-Out Session Selector --}}
							<div class="grid gap-1">
								<span class="text-[0.72rem] font-bold uppercase tracking-[0.04em] text-hp-text-muted">Check-Out Session</span>
								<div class="flex gap-2" id="extendStayEndSlotGroup">
									<button type="button" class="session-pill-btn flex-1" data-slot-val="Daytime" data-active="true">
										<i class="bi bi-sun-fill text-[0.8rem] opacity-80"></i>
										<span>Daytime (until 5:00 PM)</span>
									</button>
									<button type="button" class="session-pill-btn flex-1" data-slot-val="Nighttime">
										<i class="bi bi-moon-stars-fill text-[0.8rem] opacity-80"></i>
										<span>Nighttime (until 6:00 AM)</span>
									</button>
								</div>
							</div>

							{{-- Interactive 5-Year Calendar --}}
							<div class="edit-calendar edit-calendar--modal rounded-[0.85rem] border border-glass-border bg-hp-cream p-3.5 transition-colors duration-300 dark:bg-white/5 dark:border-white/10">
								<div class="edit-calendar__head mb-2 flex items-center justify-between gap-2">
									<button type="button" class="edit-calendar__nav inline-flex h-[1.9rem] w-[1.9rem] cursor-pointer items-center justify-center rounded-[0.5rem] border border-glass-border bg-glass text-lg leading-none text-hp-text transition-all duration-200 hover:border-hp-green hover:bg-hp-green/10 dark:border-white/12 dark:bg-white/6 dark:text-[#f3f4f6]" id="extendStayCalPrev" aria-label="Previous month">&lsaquo;</button>
									<div class="edit-calendar__title-wrap flex min-w-0 items-baseline gap-2">
										<div class="edit-calendar__title text-[0.9rem] font-bold capitalize text-hp-text dark:text-[#f3f4f6]" id="extendStayCalTitle">&mdash;</div>
										<select class="edit-calendar__year cursor-pointer rounded-[0.45rem] border border-glass-border bg-glass px-2 py-0.5 text-xs font-bold text-hp-text transition-all duration-200 hover:border-hp-green focus:border-hp-green focus:outline-none dark:border-white/12 dark:bg-white/6 dark:text-[#f3f4f6]" id="extendStayCalYear" aria-label="Select year"></select>
									</div>
									<button type="button" class="edit-calendar__nav inline-flex h-[1.9rem] w-[1.9rem] cursor-pointer items-center justify-center rounded-[0.5rem] border border-glass-border bg-glass text-lg leading-none text-hp-text transition-all duration-200 hover:border-hp-green hover:bg-hp-green/10 dark:border-white/12 dark:bg-white/6 dark:text-[#f3f4f6]" id="extendStayCalNext" aria-label="Next month">&rsaquo;</button>
								</div>

								<div class="edit-calendar__weekdays mt-1.5 grid grid-cols-7 gap-1">
									<span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Su</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Mo</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Tu</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">We</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Th</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Fr</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Sa</span>
								</div>

								<div class="edit-calendar__grid relative mt-1 grid min-h-[190px] grid-cols-7 gap-1" id="extendStayCalGrid"></div>

								<div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-glass-border pt-2 text-[0.7rem] text-hp-text-muted dark:border-white/10">
									<div class="flex flex-wrap items-center gap-2">
										<span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-hp-green"></span> Selected Stay</span>
										<span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-hp-green/20"></span> In Stay Range</span>
									</div>
									<span id="extendStayCalStepHelp" class="font-semibold text-hp-green dark:text-[#9ca3af]">Click date to set Check-Out</span>
								</div>
							</div>

							<div id="extendStayWarning" class="hidden rounded-xl border border-amber-500/30 bg-amber-500/10 p-2.5 text-xs text-amber-700 dark:text-amber-300"></div>

							<div class="mt-1 flex justify-end gap-3">
								<button type="button" class="cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2 text-sm font-semibold text-hp-text transition-all hover:bg-glass-hover" data-close-extend-stay-modal="true">Cancel</button>
								<button type="submit" class="cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2 text-sm font-semibold text-white transition-all hover:bg-hp-green-dark" id="submitExtendStayBtn">Save Stay Schedule</button>
							</div>
						</form>
					</div>
				</div>

				{{-- Extend Existing Amenity Modal --}}
				<div class="guest-modal guest-modal--compact" id="extendAmenityModal" aria-hidden="true" style="z-index: 1250;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-extend-amenity-modal="true"></div>
					<div class="guest-modal__content guest-modal__content--range relative z-[1] w-full max-w-[680px] max-h-[min(92vh,860px)] overflow-y-auto rounded-2xl bg-glass p-6 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="extendAmenityTitle">
						<button type="button" class="guest-modal__close absolute right-3.5 top-3.5 cursor-pointer border-0 bg-transparent text-2xl text-hp-text" data-close-extend-amenity-modal="true" aria-label="Close modal">&times;</button>
						<div class="guest-modal__header mb-3 flex flex-wrap items-center justify-between gap-3 border-b border-[rgba(13,44,29,0.1)] pb-3 dark:border-white/10">
							<div class="flex items-center gap-2.5">
								<div class="flex h-9 w-9 items-center justify-center rounded-xl bg-hp-green/10 text-hp-green dark:bg-hp-green/20">
									<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
										<path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
									</svg>
								</div>
								<div>
									<h3 id="extendAmenityTitle" class="guest-modal__title m-0 font-display text-lg font-bold text-hp-text">Extend Amenity Duration</h3>
									<span class="text-xs text-hp-text-muted" id="extendAmenitySubtitle">Extend active amenity</span>
								</div>
							</div>
						</div>

						<form id="extendAmenityForm" class="grid gap-3.5">
							<input type="hidden" id="extendAmenityResId" value="">
							<input type="hidden" id="extendAmenityRaId" value="">
							<input type="hidden" id="extendAmenityNewEndDate" value="">
							<input type="hidden" id="extendAmenityNewEndSlot" value="Daytime">

							{{-- Non-reversibility Policy Notice --}}
							<div class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 text-xs text-amber-800 dark:text-amber-300 flex items-start gap-2">
								<svg class="h-4 w-4 shrink-0 mt-0.5 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
								</svg>
								<div>
									<strong>Notice:</strong> Once an amenity extension is confirmed and paid, its duration <strong>cannot be decreased or stepped back</strong>. It can only be extended further within the stay schedule.
								</div>
							</div>

							<div class="rounded-xl border border-glass-border bg-hp-cream/60 p-3 dark:bg-white/5">
								<div class="flex justify-between items-center mb-1">
									<span class="text-xs font-semibold uppercase tracking-wider text-hp-text-muted">Amenity</span>
									<strong class="text-sm font-bold text-hp-text" id="extendAmenityName">—</strong>
								</div>
								<div class="flex justify-between items-center mb-1">
									<span class="text-xs text-hp-text-muted">Current Duration</span>
									<span class="text-xs font-semibold text-hp-text" id="extendAmenityCurrentDuration">—</span>
								</div>
								<div class="flex justify-between items-center">
									<span class="text-xs text-hp-text-muted">Master Stay Window Limit</span>
									<span class="text-xs font-semibold text-hp-green" id="extendAmenityStayLimit">—</span>
								</div>
							</div>

							{{-- Check-Out Session Selector --}}
							<div class="grid gap-1">
								<span class="text-[0.72rem] font-bold uppercase tracking-[0.04em] text-hp-text-muted">New Check-Out Session</span>
								<div class="flex gap-2" id="extendAmenityEndSlotGroup">
									<button type="button" class="session-pill-btn flex-1" data-slot-val="Daytime" data-active="true">
										<i class="bi bi-sun-fill text-[0.8rem] opacity-80"></i>
										<span>Daytime</span>
									</button>
									<button type="button" class="session-pill-btn flex-1" data-slot-val="Nighttime">
										<i class="bi bi-moon-stars-fill text-[0.8rem] opacity-80"></i>
										<span>Nighttime</span>
									</button>
								</div>
							</div>

							{{-- Interactive 5-Year Calendar for Amenity Extension --}}
							<div class="edit-calendar edit-calendar--modal rounded-[0.85rem] border border-glass-border bg-hp-cream p-3.5 transition-colors duration-300 dark:bg-white/5 dark:border-white/10">
								<div class="edit-calendar__head mb-2 flex items-center justify-between gap-2">
									<button type="button" class="edit-calendar__nav inline-flex h-[1.9rem] w-[1.9rem] cursor-pointer items-center justify-center rounded-[0.5rem] border border-glass-border bg-glass text-lg leading-none text-hp-text transition-all duration-200 hover:border-hp-green hover:bg-hp-green/10 dark:border-white/12 dark:bg-white/6 dark:text-[#f3f4f6]" id="extendAmenityCalPrev" aria-label="Previous month">&lsaquo;</button>
									<div class="edit-calendar__title-wrap flex min-w-0 items-baseline gap-2">
										<div class="edit-calendar__title text-[0.9rem] font-bold capitalize text-hp-text dark:text-[#f3f4f6]" id="extendAmenityCalTitle">&mdash;</div>
										<select class="edit-calendar__year cursor-pointer rounded-[0.45rem] border border-glass-border bg-glass px-2 py-0.5 text-xs font-bold text-hp-text transition-all duration-200 hover:border-hp-green focus:border-hp-green focus:outline-none dark:border-white/12 dark:bg-white/6 dark:text-[#f3f4f6]" id="extendAmenityCalYear" aria-label="Select year"></select>
									</div>
									<button type="button" class="edit-calendar__nav inline-flex h-[1.9rem] w-[1.9rem] cursor-pointer items-center justify-center rounded-[0.5rem] border border-glass-border bg-glass text-lg leading-none text-hp-text transition-all duration-200 hover:border-hp-green hover:bg-hp-green/10 dark:border-white/12 dark:bg-white/6 dark:text-[#f3f4f6]" id="extendAmenityCalNext" aria-label="Next month">&rsaquo;</button>
								</div>

								<div class="edit-calendar__weekdays mt-1.5 grid grid-cols-7 gap-1">
									<span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Su</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Mo</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Tu</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">We</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Th</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Fr</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Sa</span>
								</div>

								<div class="edit-calendar__grid relative mt-1 grid min-h-[190px] grid-cols-7 gap-1" id="extendAmenityCalGrid"></div>

								<div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-glass-border pt-2 text-[0.7rem] text-hp-text-muted dark:border-white/10">
									<div class="flex flex-wrap items-center gap-2">
										<span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-hp-green"></span> Extended Range</span>
										<span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-rose-500"></span> Booked (Conflict)</span>
										<span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-amber-500/60"></span> Exceeds Stay</span>
									</div>
									<span id="extendAmenityCalStepHelp" class="font-semibold text-hp-green dark:text-[#9ca3af]">Click date to extend amenity</span>
								</div>
							</div>

							{{-- Price & Extra Duration Preview --}}
							<div class="rounded-xl border border-glass-border bg-glass p-3.5">
								<div class="flex justify-between text-xs mb-1.5">
									<span class="text-hp-text-muted">Added Continuous Sessions:</span>
									<strong class="text-hp-text" id="extendAmenityAddedSessionsText">0 sessions</strong>
								</div>
								<div class="flex justify-between text-sm font-bold border-t border-glass-border pt-1.5">
									<span class="text-hp-text">Additional Fee to Pay:</span>
									<span class="text-hp-green font-extrabold text-base" id="extendAmenityAddedCostText">₱0.00</span>
								</div>
							</div>

							<div id="extendAmenityWarning" class="hidden rounded-xl border border-amber-500/30 bg-amber-500/10 p-2.5 text-xs text-amber-700 dark:text-amber-300"></div>

							<div class="mt-1 flex justify-end gap-3">
								<button type="button" class="cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2 text-sm font-semibold text-hp-text transition-all hover:bg-glass-hover" data-close-extend-amenity-modal="true">Cancel</button>
								<button type="submit" class="cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2 text-sm font-semibold text-white transition-all hover:bg-hp-green-dark" id="submitExtendAmenityBtn">Proceed to Pay & Confirm</button>
							</div>
						</form>
					</div>
				</div>

				{{-- Add New Amenity Mid-Stay Modal --}}
				<div class="guest-modal guest-modal--wide" id="addAmenityMidStayModal" aria-hidden="true" style="z-index: 1250;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-add-amenity-modal="true"></div>
					<div class="guest-modal__content guest-modal__content--wide relative z-[1] w-full max-w-[580px] max-h-[min(90vh,840px)] overflow-y-auto rounded-2xl bg-glass p-6 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="addAmenityMidStayTitle">
						<button type="button" class="guest-modal__close absolute right-3 top-3 cursor-pointer border-0 bg-transparent text-2xl text-hp-text" data-close-add-amenity-modal="true" aria-label="Close add amenity modal">&times;</button>
						<div class="guest-modal__header mb-4 flex items-center justify-between gap-3 border-b border-[rgba(13,44,29,0.1)] pb-3 dark:border-white/10">
							<div class="flex items-center gap-2.5">
								<div class="flex h-9 w-9 items-center justify-center rounded-xl bg-hp-green/10 text-hp-green dark:bg-hp-green/20">
									<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
										<path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
									</svg>
								</div>
								<div>
									<h3 id="addAmenityMidStayTitle" class="guest-modal__title m-0 font-display text-lg font-bold text-hp-text">Add Amenity Mid-Stay</h3>
									<span class="text-xs text-hp-text-muted">Add new amenity to Reservation #<span id="addAmenityResId"></span></span>
								</div>
							</div>
						</div>

						<form id="addAmenityMidStayForm" class="grid gap-3.5">
							<input type="hidden" id="addAmenityMidStayResId" value="">
							<input type="hidden" id="addAmenityNewStartDate" value="">
							<input type="hidden" id="addAmenityNewStartSlot" value="Daytime">
							<input type="hidden" id="addAmenityNewEndDate" value="">
							<input type="hidden" id="addAmenityNewEndSlot" value="Daytime">

							<!-- 1. Select Amenity -->
							<div class="grid gap-1.5">
								<label class="text-xs font-bold uppercase tracking-wider text-hp-text-muted" for="midStayAmenitySelect">Select Amenity</label>
								<select id="midStayAmenitySelect" required class="w-full rounded-xl border border-glass-border bg-glass px-3.5 py-2.5 text-sm font-semibold text-hp-text transition-colors focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5">
									<option value="">-- Choose an amenity --</option>
								</select>
							</div>

							<!-- 2. Stay Limit Window Banner -->
							<div class="flex items-center justify-between rounded-xl border border-glass-border bg-glass px-3 py-2 text-xs dark:border-white/10 dark:bg-white/5">
								<div class="flex items-center gap-1.5 font-bold uppercase tracking-wider text-hp-text-muted text-[0.7rem]">
									<svg class="h-4 w-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
										<path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
									</svg>
									<span>Reservation Stay Window</span>
								</div>
								<span id="addAmenityStayLimit" class="font-extrabold text-amber-800 dark:text-amber-300">—</span>
							</div>

							<!-- 3. Start and End Schedule Selectors -->
							<div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
								<!-- Start Schedule -->
								<div class="rounded-xl border border-glass-border bg-glass p-2.5 dark:border-white/10 dark:bg-white/5 flex flex-col gap-1.5">
									<div class="flex items-center justify-between">
										<span class="text-[0.7rem] font-bold uppercase tracking-[0.04em] text-hp-text-muted">Amenity Check-In</span>
										<span id="addAmenityStartDateBadge" class="text-xs font-extrabold text-emerald-600 dark:text-emerald-400">Today</span>
									</div>
									<div class="flex gap-2" id="addAmenityStartSlotGroup">
										<button type="button" class="session-pill-btn flex-1 cursor-pointer" data-slot-val="Daytime" data-active="true">
											<i class="bi bi-sun-fill text-[0.8rem] opacity-80"></i>
											<span>Daytime</span>
										</button>
										<button type="button" class="session-pill-btn flex-1 cursor-pointer" data-slot-val="Nighttime">
											<i class="bi bi-moon-stars-fill text-[0.8rem] opacity-80"></i>
											<span>Nighttime</span>
										</button>
									</div>
								</div>
								<!-- End Schedule -->
								<div class="rounded-xl border border-glass-border bg-glass p-2.5 dark:border-white/10 dark:bg-white/5 flex flex-col gap-1.5">
									<div class="flex items-center justify-between">
										<span class="text-[0.7rem] font-bold uppercase tracking-[0.04em] text-hp-text-muted">Amenity Check-Out</span>
										<span id="addAmenityEndDateBadge" class="text-xs font-extrabold text-hp-green">Today</span>
									</div>
									<div class="flex gap-2" id="addAmenityEndSlotGroup">
										<button type="button" class="session-pill-btn flex-1 cursor-pointer" data-slot-val="Daytime" data-active="true">
											<i class="bi bi-sun-fill text-[0.8rem] opacity-80"></i>
											<span>Daytime</span>
										</button>
										<button type="button" class="session-pill-btn flex-1 cursor-pointer" data-slot-val="Nighttime">
											<i class="bi bi-moon-stars-fill text-[0.8rem] opacity-80"></i>
											<span>Nighttime</span>
										</button>
									</div>
								</div>
							</div>

							<!-- 4. Aircon Option (Only shown if amenity actually has aircon) -->
							<div id="midStayAirconWrapper" class="hidden">
								<label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-glass-border bg-glass p-3 text-xs text-hp-text hover:bg-glass-hover">
									<input type="checkbox" id="midStayIsAircon" class="h-4 w-4 accent-hp-green">
									<span class="font-bold">With Aircon Option</span>
								</label>
							</div>

							<!-- 5. 5-Year Calendar Component -->
							<div class="edit-calendar edit-calendar--modal rounded-[0.85rem] border border-glass-border bg-hp-cream p-4 transition-colors duration-300 dark:bg-white/5 dark:border-white/10">
								<div class="edit-calendar__head mb-2 flex items-center justify-between gap-2">
									<button type="button" class="edit-calendar__nav inline-flex h-[2rem] w-[2rem] cursor-pointer items-center justify-center rounded-[0.55rem] border border-glass-border bg-glass text-lg leading-none text-hp-text transition-all duration-200 hover:border-hp-green hover:bg-hp-green/10 dark:border-white/12 dark:bg-white/6 dark:text-[#f3f4f6]" id="addAmenityCalPrev" aria-label="Previous month">&lsaquo;</button>
									<div class="edit-calendar__title-wrap flex min-w-0 items-baseline gap-2">
										<div class="edit-calendar__title text-[0.95rem] font-bold capitalize text-hp-text dark:text-[#f3f4f6]" id="addAmenityCalTitle">&mdash;</div>
										<select class="edit-calendar__year cursor-pointer rounded-[0.45rem] border border-glass-border bg-glass px-2.5 py-1 text-[0.85rem] font-bold text-hp-text transition-all duration-200 hover:border-hp-green focus:border-hp-green focus:outline-none dark:border-white/12 dark:bg-white/6 dark:text-[#f3f4f6]" id="addAmenityCalYear" aria-label="Select year"></select>
									</div>
									<button type="button" class="edit-calendar__nav inline-flex h-[2rem] w-[2rem] cursor-pointer items-center justify-center rounded-[0.55rem] border border-glass-border bg-glass text-lg leading-none text-hp-text transition-all duration-200 hover:border-hp-green hover:bg-hp-green/10 dark:border-white/12 dark:bg-white/6 dark:text-[#f3f4f6]" id="addAmenityCalNext" aria-label="Next month">&rsaquo;</button>
								</div>

								<div class="edit-calendar__weekdays mt-2 grid grid-cols-7 gap-1">
									<span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Su</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Mo</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Tu</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">We</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Th</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Fr</span><span class="text-center text-[0.65rem] font-bold uppercase tracking-[0.06em] text-hp-text-muted">Sa</span>
								</div>

								<div class="edit-calendar__grid relative mt-1 grid min-h-[200px] grid-cols-7 gap-1 transition-opacity duration-250" id="addAmenityCalGrid">
									<div class="col-span-7 flex flex-col items-center justify-center py-10 text-xs text-hp-text-muted font-medium">Please select an amenity above</div>
								</div>

								<div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-glass-border pt-2 text-[0.72rem] text-hp-text-muted dark:border-white/10">
									<div class="flex flex-wrap items-center gap-2">
										<span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-hp-green"></span> Selected Stay</span>
										<span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span> Booked</span>
										<span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span> Exceeds Stay</span>
									</div>
									<span id="addAmenityCalStepHelp" class="font-semibold text-hp-green dark:text-[#9ca3af]">Click date to set check-out</span>
								</div>
							</div>

							<!-- 6. Price Preview -->
							<div class="rounded-xl border border-glass-border bg-glass p-3.5">
								<div class="flex justify-between text-xs mb-1.5">
									<span class="text-hp-text-muted font-semibold">Continuous Sessions:</span>
									<strong class="text-hp-text" id="midStaySlotsText">0 sessions</strong>
								</div>
								<div class="flex justify-between text-sm font-bold border-t border-glass-border pt-1.5">
									<span class="text-hp-text">Total Amenity Fee:</span>
									<span class="text-hp-green font-extrabold text-base" id="midStayCostText">₱0.00</span>
								</div>
							</div>

							<div id="addAmenityWarning" class="hidden rounded-xl border border-amber-500/30 bg-amber-500/10 p-3 text-xs font-semibold text-amber-700 dark:text-amber-300"></div>

							<div class="mt-1 flex justify-end gap-3">
								<button type="button" class="cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2.5 text-sm font-semibold text-hp-text transition-all hover:bg-glass-hover" data-close-add-amenity-modal="true">Cancel</button>
								<button type="submit" class="cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2.5 text-sm font-semibold text-white transition-all hover:bg-hp-green-dark" id="submitAddAmenityBtn">Proceed to Pay & Confirm</button>
							</div>
						</form>
					</div>
				</div>

				{{-- Final Extension / Addition Payment Confirmation Modal --}}
				<div class="guest-modal guest-modal--compact" id="extensionPaymentModal" aria-hidden="true" style="z-index: 1350;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-extension-payment-modal="true"></div>
					<div class="guest-modal__content guest-modal__content--compact relative z-[1] w-full max-w-[520px] max-h-[min(84vh,760px)] overflow-y-auto rounded-2xl bg-glass p-6 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="extensionPaymentTitle">
						<button type="button" class="guest-modal__close absolute right-3 top-3 cursor-pointer border-0 bg-transparent text-2xl text-hp-text" data-close-extension-payment-modal="true" aria-label="Close payment modal">&times;</button>
						<div class="guest-modal__header mb-4 flex items-center gap-2.5 border-b border-[rgba(13,44,29,0.1)] pb-3 dark:border-white/10">
							<div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:bg-emerald-500/20">
								<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
								</svg>
							</div>
							<div>
								<h3 id="extensionPaymentTitle" class="guest-modal__title m-0 font-display text-lg font-bold text-hp-text">Review & Pay at Counter</h3>
								<span class="text-xs text-hp-text-muted">Confirm payment to apply booking</span>
							</div>
						</div>

						<div class="grid gap-4">
							<div class="rounded-xl border border-glass-border bg-hp-cream/60 p-4 dark:bg-white/5">
								<div class="text-xs font-semibold uppercase tracking-wider text-hp-text-muted mb-2">Itemized Addition Details</div>
								<div class="flex justify-between items-center text-sm font-bold text-hp-text mb-1">
									<span id="extPayItemName">—</span>
									<span class="text-hp-green font-extrabold" id="extPayItemCost">₱0.00</span>
								</div>
								<div class="text-xs text-hp-text-muted mb-2" id="extPayItemSchedule">—</div>
								<div class="border-t border-glass-border pt-2 text-xs flex justify-between text-hp-text-muted">
									<span>Payment Method:</span>
									<strong class="text-hp-text">Cash at Counter</strong>
								</div>
							</div>

							<div class="flex items-center justify-between rounded-xl bg-hp-green/10 border border-hp-green/20 p-4">
								<div>
									<span class="block text-xs uppercase font-bold text-hp-green-dark dark:text-emerald-300">Amount Due Now</span>
									<span class="text-xs text-hp-text-muted">Collect payment from guest</span>
								</div>
								<span class="text-2xl font-extrabold text-hp-green" id="extPayTotalAmount">₱0.00</span>
							</div>

							<div class="mt-2 flex justify-end gap-3">
								<button type="button" class="cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2.5 text-sm font-semibold text-hp-text transition-all hover:bg-glass-hover" data-close-extension-payment-modal="true">Back / Cancel</button>
								<button type="button" class="cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2.5 text-sm font-semibold text-white transition-all hover:bg-hp-green-dark" id="confirmExtensionPaymentBtn">Confirm & Pay at Counter</button>
							</div>
						</div>
					</div>
				</div>

				{{-- Unified Companion Checkout Modal for Reservations --}}
				<div class="guest-modal" id="reservationCompanionCheckoutModal" aria-hidden="true" style="z-index: 1250;">
					<div class="guest-modal__backdrop absolute inset-0 bg-black/50 dark:bg-black/75" data-close-companion-checkout-modal="true"></div>
					<div class="guest-modal__content relative z-[1] w-full max-w-[720px] max-h-[min(88vh,820px)] overflow-y-auto rounded-2xl bg-glass p-0 shadow-glass dark:bg-[rgba(30,30,30,0.95)]" role="dialog" aria-modal="true" aria-labelledby="companionCheckoutModalTitle">
						<button type="button" class="guest-modal__close absolute right-4 top-4 z-10 cursor-pointer border-0 bg-transparent text-2xl text-hp-text" data-close-companion-checkout-modal="true" aria-label="Close modal">&times;</button>

						{{-- Modal Header --}}
						<div class="guest-modal__header flex flex-col items-center gap-1 border-b border-glass-border/40 p-6 pb-4 text-center">
							<div class="guest-modal__icon-wrap mx-auto mb-2 flex h-12 w-12 items-center justify-center rounded-full bg-gradient-to-br from-[#178a52] to-[#0e5c37] text-white shadow-[0_4px_15px_rgba(23,138,82,0.3)]">
								<svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
									<path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />
								</svg>
							</div>
							<h3 id="companionCheckoutModalTitle" class="guest-modal__title m-0 text-xl font-bold text-hp-text">Group Checkout</h3>
							<div class="mt-1 flex flex-wrap items-center justify-center gap-2 text-xs text-hp-text-muted">
								<span>Reservation <strong id="companionCheckoutResId" class="text-hp-text">#</strong></span>
								<span>&bull;</span>
								<span id="companionCheckoutBookerName" class="font-semibold text-hp-text"></span>
							</div>
							<div class="mt-3 flex flex-wrap items-center justify-center gap-2" id="companionCheckoutStatsPills">
								<!-- Injected dynamically via JS -->
							</div>
						</div>

						{{-- Modal Body --}}
						<div class="guest-modal__body p-6 pt-4 space-y-4" id="companionCheckoutModalBody">
							<!-- Dynamic guests & companions content rendered via JS -->
						</div>

						{{-- Modal Footer Actions --}}
						<div class="sticky bottom-0 z-10 flex flex-wrap items-center justify-between gap-3 border-t border-glass-border/40 bg-hp-cream/95 backdrop-blur-md p-4 dark:bg-[#181b19]/95">
							<div class="text-xs font-semibold text-hp-text" id="companionCheckoutSelectedSummary">
								0 guests selected for checkout
							</div>
							<div class="flex items-center gap-2.5">
								<button type="button" class="cursor-pointer rounded-xl border border-glass-border bg-glass px-4 py-2 text-xs font-semibold text-hp-text hover:bg-glass-hover hover:border-glass-border-strong transition-all" data-close-companion-checkout-modal="true">
									Cancel
								</button>
								<button type="button" id="companionCheckoutSubmitBtn" class="flex items-center gap-1.5 cursor-pointer rounded-xl border-0 bg-hp-green px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-hp-green-dark transition-all disabled:opacity-40 disabled:cursor-not-allowed">
									<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
									<span>Checkout Selected Guests</span>
								</button>
							</div>
						</div>
					</div>
				</div>

	{{-- Check-in Date Range Modal (outside .dash-layout so backdrop covers header & sidebar) --}}
	<div class="guest-modal fixed inset-0 z-[1400] hidden items-center justify-center p-4 is-open:flex" style="z-index: 1400 !important;" id="resvDateRangeModal" aria-hidden="true">
		<div class="guest-modal__backdrop absolute inset-0 bg-black/55 dark:bg-black/75" data-close-resv-date-modal="true"></div>
		<div class="relative z-[1] w-full max-w-sm overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xl dark:border-white/10 dark:bg-[#1a1d1b]" role="dialog" aria-modal="true" aria-labelledby="resvDateRangeModalTitle">
			<div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5 dark:border-white/10">
				<h3 id="resvDateRangeModalTitle" class="m-0 text-sm font-bold text-slate-900 dark:text-white">Check-in Date Range</h3>
				<button type="button" data-close-resv-date-modal="true" aria-label="Close" class="inline-flex h-7 w-7 cursor-pointer items-center justify-center rounded-md border-0 bg-transparent text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10 dark:hover:text-slate-200">
					<i class="bi bi-x-lg text-xs"></i>
				</button>
			</div>
			<div class="grid gap-3 px-5 py-4">
				<label class="grid gap-1 text-xs font-semibold text-slate-700 dark:text-slate-200">
					<span>From</span>
					<input type="date" id="resvDateFrom" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs text-slate-900 outline-none focus:border-[#155e3c] dark:border-white/15 dark:bg-neutral-900 dark:text-white">
				</label>
				<label class="grid gap-1 text-xs font-semibold text-slate-700 dark:text-slate-200">
					<span>To</span>
					<input type="date" id="resvDateTo" class="h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-xs text-slate-900 outline-none focus:border-[#155e3c] dark:border-white/15 dark:bg-neutral-900 dark:text-white">
				</label>
			</div>
			<div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3 dark:border-white/10 dark:bg-white/[0.03]">
				<button type="button" id="resvDateRangeClearBtn" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10">Clear</button>
				<button type="button" id="resvDateRangeDoneBtn" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border-0 bg-[#155e3c] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#114b30]">Apply</button>
			</div>
		</div>
	</div>
	<x-staff_chatbot />

	<script>
		window.staffGuestData = @json($guestData ?? []);
		window.staffReservationData = @json($reservationData ?? []);
		window.ALL_AMENITIES = @json($amenities ?? []);
		window.SERVER_TODAY = "{{ now()->toDateString() }}";
		window.SERVER_CURRENT_SESSION = "{{ ($currentPeriod ?? '') === 'nighttime' ? 'Nighttime' : 'Daytime' }}";
		window.AVAILABLE_AMENITY_IDS = @json($availableAmenityIds ?? []);
		window.OCCUPIED_TODAY_AMENITY_IDS = @json($occupiedTodayAmenityIds ?? []);
		window.parkSettings = @json($settings ?? null);
	</script>
</body>
</html>
