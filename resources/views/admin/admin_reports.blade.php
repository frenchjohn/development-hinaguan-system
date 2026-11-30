<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Reports — Hinaguan Nature Park</title>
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="{{ asset('vendor/xlsx/xlsx.full.min.js') }}"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite([
        'resources/css/app.css',
        'resources/css/homepage.css',
        'resources/components/css_js/header.css',
        'resources/components/css_js/staff_sidemenu.css',
        'resources/css/chatbot.css',
        'resources/css/staff_css/staff_shared.css',
        'resources/css/admin_css/admin_shared.css',
        'resources/components/css_js/header.js',
        'resources/components/css_js/sidemenu.js',
        'resources/js/admin_js/admin_reports.js',
        'resources/js/admin_chatbot.js',
    ])
    <style>
        body.admin-portal {
            background-color: #ebf3ec !important;
        }
        [data-theme="dark"] body.admin-portal {
            background-color: #0f1110 !important;
        }
        body.admin-portal .dash-layout,
        body.admin-portal .dash-main,
        body.admin-portal .dash-content {
            background: transparent !important;
            background-color: transparent !important;
            background-image: none !important;
        }
        body.admin-portal .dash-main {
            position: relative !important;
            min-height: 100vh;
            z-index: 0;
        }
        body.admin-portal .dash-main::before {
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
            body.admin-portal .dash-main::before {
                left: 0 !important;
            }
        }
        [data-theme="dark"] body.admin-portal .dash-main::before {
            background-color: #0f1110 !important;
            background-image: linear-gradient(rgba(15, 17, 16, 0.94), rgba(15, 17, 16, 0.97)), url('{{ asset('storage/design_images/staff-admin-background-image.jpeg') }}') !important;
            filter: none !important;
            -webkit-filter: none !important;
            opacity: 1 !important;
        }
        body.admin-portal .dash-content {
            position: relative !important;
            z-index: 1 !important;
        }
        body.admin-portal [class*="backdrop-blur"] {
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
        }

        /* Hide print elements strictly on screen view */
        @media screen {
            .print-only-header,
            .print-summary-box,
            .print-ledger-title {
                display: none !important;
            }
        }

        .report-tab-btn {
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .report-tab-btn:not(.is-active):hover {
            background-color: rgba(255, 255, 255, 0.5) !important;
            color: var(--hp-text, #111827) !important;
        }
        [data-theme="dark"] .report-tab-btn:not(.is-active):hover {
            background-color: rgba(255, 255, 255, 0.1) !important;
            color: #ffffff !important;
        }
        .report-tab-btn.is-active {
            color: #ffffff !important;
            background: #1c5c3c !important;
            box-shadow: 0 4px 14px rgba(28, 92, 60, 0.3) !important;
        }
        [data-theme="dark"] .report-tab-btn.is-active {
            background: #1c5c3c !important;
            color: #ffffff !important;
        }

        .matrix-sub-tab {
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .matrix-sub-tab:not(.is-active):hover {
            background-color: rgba(255, 255, 255, 0.5) !important;
            color: var(--hp-text, #111827) !important;
        }
        [data-theme="dark"] .matrix-sub-tab:not(.is-active):hover {
            background-color: rgba(255, 255, 255, 0.1) !important;
            color: #ffffff !important;
        }
        .matrix-sub-tab.is-active {
            background: #1c5c3c !important;
            color: #ffffff !important;
            box-shadow: 0 2px 8px rgba(28, 92, 60, 0.25) !important;
        }
        .ai-glass-hero {
            background: linear-gradient(135deg, rgba(28, 92, 60, 0.08) 0%, rgba(59, 130, 246, 0.08) 100%), var(--glass-bg, rgba(255, 255, 255, 0.7));
        }
        [data-theme="dark"] .ai-glass-hero {
            background: linear-gradient(135deg, rgba(28, 92, 60, 0.15) 0%, rgba(59, 130, 246, 0.15) 100%), var(--glass-bg, rgba(20, 23, 21, 0.8));
        }
        .ai-preset-card {
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .ai-preset-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(28, 92, 60, 0.15);
            border-color: rgba(28, 92, 60, 0.4);
        }
        @keyframes pulse-glow {
            0%, 100% { opacity: 0.6; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.03); }
        }
        .animate-pulse-glow {
            animation: pulse-glow 3s infinite ease-in-out;
        }

        .print-logo {
            max-width: 52px !important;
            max-height: 52px !important;
            width: 52px !important;
            height: 52px !important;
            object-fit: cover !important;
        }

        /* Matrix Cell Styling Utilities */
        .matrix-cell-val {
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 26px;
            height: 24px;
            border-radius: 6px;
        }

        /* ===== PRINT SPECIFIC STYLES (CLEAN BLACK & WHITE OFFICIAL REPORT) ===== */
        @media print {
            aside, header, nav, .dash-sidebar, .sidebar-wrapper, .header-container, .dash-header-wrap, 
            #reportsFilters, #exportCsvBtn, #printReportsButton, #includeLedgerPrintToggleWrapper, 
            #resetFiltersBtn, .preset-chip, .matrix-tab-item, .matrix-controls-panel, 
            .web-only-section, .web-only-charts, .dash-header, .report-tab-btn, #dateFilterModal,
            .web-only-tab-wrapper { 
                display: none !important; 
            }

            /* Completely remove background image, pseudo-elements, and background colors */
            body.admin-portal,
            body.admin-portal .dash-layout,
            body.admin-portal .dash-main,
            body.admin-portal .dash-content,
            html {
                background: #ffffff !important;
                background-color: #ffffff !important;
                background-image: none !important;
                color: #111827 !important;
            }

            body.admin-portal .dash-main::before,
            .dash-main::before {
                display: none !important;
                content: none !important;
                background: none !important;
                background-image: none !important;
            }

            @page { 
                size: A4 portrait; 
                margin: 10mm 12mm; 
            }

            html, body { 
                background: #ffffff !important; 
                color: #111827 !important; 
                font-family: Arial, "Helvetica Neue", Helvetica, sans-serif !important; 
                font-size: 8pt !important; 
                line-height: 1.35 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .dash-layout, .dash-main, .dash-content {
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                background: transparent !important;
            }

            /* Remove shadows */
            * {
                box-shadow: none !important;
                text-shadow: none !important;
            }

            .print-standard-report {
                display: block !important;
                width: 100% !important;
                background: #ffffff !important;
            }

            /* Ledger table visibility: default HIDDEN in print, unless body has .print-with-ledger */
            .print-ledger-section {
                display: none !important;
            }

            body.print-with-ledger .print-ledger-section {
                display: block !important;
                margin-top: 14px !important;
                page-break-before: auto !important;
                border: none !important;
                background: transparent !important;
                padding: 0 !important;
            }

            body.print-with-ledger .print-ledger-title {
                display: block !important;
                font-size: 8.5pt !important;
                font-weight: 700 !important;
                text-transform: uppercase !important;
                letter-spacing: 0.5px !important;
                margin: 12px 0 5px 0 !important;
                color: #18181b !important;
                border-bottom: 1px solid #d4d4d8 !important;
                padding-bottom: 2px !important;
            }

            body.print-with-ledger table#printReservationsTable,
            body.print-with-ledger table#reservationsTable {
                width: 100% !important;
                border-collapse: collapse !important;
                font-size: 7.5pt !important;
                border: 1px solid #d4d4d8 !important;
                background: #ffffff !important;
            }

            body.print-with-ledger table#printReservationsTable thead th,
            body.print-with-ledger table#reservationsTable thead th {
                background: #fafafa !important;
                color: #52525b !important;
                font-weight: 600 !important;
                text-transform: uppercase !important;
                border-bottom: 1px solid #d4d4d8 !important;
                border-right: 1px solid #e4e4e7 !important;
                padding: 4px 6px !important;
                font-size: 7pt !important;
            }

            body.print-with-ledger table#printReservationsTable tbody td,
            body.print-with-ledger table#reservationsTable tbody td {
                border-bottom: 1px solid #e4e4e7 !important;
                border-right: 1px solid #f4f4f5 !important;
                padding: 4px 6px !important;
                color: #18181b !important;
                background: transparent !important;
            }

            body.print-with-ledger table#printReservationsTable tr:nth-child(even),
            body.print-with-ledger table#reservationsTable tr:nth-child(even) {
                background-color: transparent !important;
            }

            body.print-with-ledger table#printReservationsTable tr,
            body.print-with-ledger table#reservationsTable tr {
                page-break-inside: avoid !important;
            }

            body.print-with-ledger .status-pill {
                border: none !important;
                background: transparent !important;
                padding: 0 !important;
                font-weight: 600 !important;
                color: #18181b !important;
            }
        }
    </style>
</head>
<body class="admin-portal font-sans antialiased text-hp-text">
    <div class="dash-layout">
        <x-admin_sidemenu active="reports" userName="{{ session('auth_user.name') ?? 'Admin User' }}" userRole="Admin" />

        <div class="dash-main">
            <x-header
                title="Admin Reports & Analytics"
                subtitle="Comprehensive analytics, revenue performance, and park operational ledger"
            />

            <main class="dash-content p-6">

                <!-- SECTION NAVIGATION TABS -->
                <div class="web-only-section mb-6 flex flex-wrap items-center justify-between gap-4">
                    <div class="inline-flex rounded-2xl border border-glass-border bg-glass p-1.5 shadow-glass backdrop-blur-md">
                        <button type="button" id="tabMatrixReports" class="report-tab-btn is-active flex items-center gap-2.5 rounded-xl px-5 py-2.5 text-sm font-semibold transition-all duration-200 cursor-pointer bg-[#1c5c3c] text-white shadow-md shadow-[#1c5c3c]/20">
                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <span>Daily Occupancy Matrix</span>
                        </button>
                        <button type="button" id="tabStandardReports" class="report-tab-btn flex items-center gap-2.5 rounded-xl px-5 py-2.5 text-sm font-semibold transition-all duration-200 cursor-pointer text-hp-text-muted hover:text-hp-text hover:bg-glass-hover">
                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                            <span>Standard Reports</span>
                        </button>
                        <button type="button" id="tabAiReports" class="report-tab-btn flex items-center gap-2.5 rounded-xl px-5 py-2.5 text-sm font-semibold transition-all duration-200 cursor-pointer text-hp-text-muted hover:text-hp-text hover:bg-glass-hover">
                            <svg class="h-4 w-4 text-emerald-500 animate-pulse" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            <span>AI Report Studio</span>
                            <span class="rounded-full bg-emerald-500/15 px-2 py-0.5 text-[0.65rem] font-bold text-emerald-600 dark:text-emerald-400">AI Innovation</span>
                        </button>
                    </div>

                    <div class="hidden sm:flex items-center gap-2 text-xs text-hp-text-muted">
                        <span class="inline-block h-2 w-2 rounded-full bg-emerald-500 animate-ping"></span>
                        <span>Live Database Analytics Sync</span>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- SECTION 1: DAILY AMENITY & ROOM OCCUPANCY MATRIX         -->
                <!-- ========================================================= -->
                <div id="matrixReportsSection" class="transition-opacity duration-300">
                    <section class="mb-8 overflow-hidden rounded-3xl border border-glass-border bg-glass p-6 md:p-8 shadow-glass transition-all duration-300" id="amenityMatrixSection">
                        {{-- Top Header matching user's official Excel format --}}
                        <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-5 border-b border-glass-border pb-6 mb-6">
                            <div class="flex items-start gap-4">
                                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-[#e7f3ec] text-[#1c5c3c] dark:bg-[#1e2220] dark:text-[#6ab88c] shadow-sm">
                                    <svg class="h-7 w-7" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2 mb-1.5">
                                        <span class="rounded-md bg-hp-green-mid/15 px-2.5 py-0.5 text-xs font-bold uppercase tracking-wider text-hp-green-mid" id="matrixActiveMonthLabel">
                                            SEPTEMBER 2026
                                        </span>
                                    </div>
                                    <h2 class="m-0 font-display text-2xl font-bold text-hp-text">
                                        Daily Amenity & Room Occupancy Matrix
                                    </h2>
                                    <p class="m-0 text-xs text-hp-text-muted mt-0.5" id="matrixSubtitlePeriod">
                                        Sep 1, 2026 to Sep 30, 2026 (30 days)
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 w-full lg:w-auto">
                                <button type="button" class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white px-4 py-2.5 text-xs font-semibold shadow-sm transition-all active:scale-95" id="exportMatrixExcelBtn" title="Download formatted Excel workbook matching official template with full column widths">
                                    <svg class="h-4 w-4 text-emerald-200" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm1.5 12.5-1.5 2.5 1.5 2.5h-1.6l-.9-1.7-.9 1.7H9l1.5-2.5L9 14.5h1.6l.9 1.7.9-1.7h1.6zM13 9V3.5L18.5 9H13z"/>
                                    </svg>
                                    <span>Download Excel (.xlsx)</span>
                                </button>
                                <button type="button" class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-xl bg-hp-green-mid px-4 py-2.5 text-xs font-semibold text-white shadow-md shadow-hp-green-mid/20 transition-all hover:bg-[#15462e] active:scale-95" id="printMatrixPdfBtn">
                                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                    </svg>
                                    <span>Download / Print PDF</span>
                                </button>
                            </div>
                        </div>                        {{-- SUB-VIEW SWITCHER INSIDE DAILY OCCUPANCY SECTION --}}
                        <div class="mb-5 flex flex-wrap items-center justify-between gap-4 border-b border-glass-border pb-4">
                            <div class="inline-flex rounded-2xl border border-glass-border bg-glass p-1.5 shadow-xs">
                                <button type="button" id="subTabRoomsMatrix" class="matrix-sub-tab is-active flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition-all duration-200 cursor-pointer bg-[#1c5c3c] text-white shadow-xs">
                                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                    <span>Amenity & Room Occupancy Matrix</span>
                                </button>
                                <button type="button" id="subTabGuestsMatrix" class="matrix-sub-tab flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold text-hp-text-muted hover:text-hp-text hover:bg-glass-hover transition-all duration-200 cursor-pointer">
                                    <svg class="h-4 w-4 text-emerald-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                    </svg>
                                    <span>Number of Guests Matrix (Demographics)</span>
                                </button>
                            </div>
                            
                            <div class="text-xs text-hp-text-muted">
                                <span class="font-medium">Active Sheet:</span>
                                <span id="matrixCurrentViewLabel" class="font-bold text-hp-text ml-1">Monthly Room Occupancy</span>
                            </div>
                        </div>

                        {{-- Control & Filter Toolbar for Matrix --}}
                        <div class="matrix-controls-panel mb-6 flex flex-col gap-5 rounded-2xl border border-glass-border bg-glass p-5 shadow-sm">
                            {{-- Row 1: Quick Presets & Custom Date Range --}}
                            <div class="flex flex-col xl:flex-row items-start xl:items-center justify-between gap-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-hp-text mr-1">
                                        <svg class="h-3.5 w-3.5 text-hp-green-mid" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        Time Presets:
                                    </span>
                                    <button type="button" class="matrix-tab-item cursor-pointer inline-flex items-center justify-center px-3.5 py-1.5 rounded-full text-xs font-semibold border border-gray-300 dark:border-gray-700 bg-white dark:bg-[#1a201c] text-gray-700 dark:text-gray-200 shadow-xs hover:border-hp-green-mid hover:text-hp-green-mid transition-all" data-matrix-preset="today">Today</button>
                                    <button type="button" class="matrix-tab-item cursor-pointer inline-flex items-center justify-center px-3.5 py-1.5 rounded-full text-xs font-semibold border border-gray-300 dark:border-gray-700 bg-white dark:bg-[#1a201c] text-gray-700 dark:text-gray-200 shadow-xs hover:border-hp-green-mid hover:text-hp-green-mid transition-all" data-matrix-preset="7d">Last 7 Days</button>
                                    <button type="button" class="matrix-tab-item is-active cursor-pointer inline-flex items-center justify-center px-3.5 py-1.5 rounded-full text-xs font-semibold border border-[#1c5c3c] bg-[#1c5c3c] text-white shadow-xs transition-all" data-matrix-preset="1m">This Month (1 Month)</button>
                                    <button type="button" class="matrix-tab-item cursor-pointer inline-flex items-center justify-center px-3.5 py-1.5 rounded-full text-xs font-semibold border border-gray-300 dark:border-gray-700 bg-white dark:bg-[#1a201c] text-gray-700 dark:text-gray-200 shadow-xs hover:border-hp-green-mid hover:text-hp-green-mid transition-all" data-matrix-preset="last_month">Last Month</button>
                                    <button type="button" class="matrix-tab-item cursor-pointer inline-flex items-center justify-center px-3.5 py-1.5 rounded-full text-xs font-semibold border border-gray-300 dark:border-gray-700 bg-white dark:bg-[#1a201c] text-gray-700 dark:text-gray-200 shadow-xs hover:border-hp-green-mid hover:text-hp-green-mid transition-all" data-matrix-preset="3m">Last 3 Months</button>
                                    <button type="button" class="matrix-tab-item cursor-pointer inline-flex items-center justify-center px-3.5 py-1.5 rounded-full text-xs font-semibold border border-gray-300 dark:border-gray-700 bg-white dark:bg-[#1a201c] text-gray-700 dark:text-gray-200 shadow-xs hover:border-hp-green-mid hover:text-hp-green-mid transition-all" data-matrix-preset="1y">1 Year (This Year)</button>
                                    <button type="button" class="matrix-tab-item cursor-pointer inline-flex items-center justify-center px-3.5 py-1.5 rounded-full text-xs font-semibold border border-gray-300 dark:border-gray-700 bg-white dark:bg-[#1a201c] text-gray-700 dark:text-gray-200 shadow-xs hover:border-hp-green-mid hover:text-hp-green-mid transition-all" data-matrix-preset="all">All Time</button>
                                </div>

                                <div class="flex items-center gap-2.5 shrink-0 bg-white dark:bg-[#1a201c] p-1.5 rounded-xl border border-gray-300/80 dark:border-gray-700/80 shadow-xs">
                                    <span class="text-xs font-bold text-hp-text-muted px-1">Date Range:</span>
                                    <input id="matrixDateFrom" type="date" class="rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-black/20 px-2.5 py-1 text-xs text-hp-text outline-none focus:border-hp-green-mid" />
                                    <span class="text-xs text-hp-text-muted font-bold">→</span>
                                    <input id="matrixDateTo" type="date" class="rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-black/20 px-2.5 py-1 text-xs text-hp-text outline-none focus:border-hp-green-mid" />
                                    <button type="button" id="matrixApplyDateBtn" class="cursor-pointer rounded-lg bg-hp-green-mid px-3 py-1 text-xs font-bold text-white shadow-xs hover:bg-[#15462e] transition-colors">
                                        Apply
                                    </button>
                                </div>
                            </div>

                            {{-- Row 2: Clean Columns Bar with Modal Launcher (Only visible in Rooms Matrix view) --}}
                            <div id="matrixRoomsControlsRow" class="border-t border-glass-border/60 pt-3 flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-3">
                                    <button type="button" id="openMatrixColumnsModalBtn" class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-hp-green-mid/40 bg-hp-green-mid/10 hover:bg-hp-green-mid/20 dark:bg-hp-green-mid/15 dark:hover:bg-hp-green-mid/25 px-3.5 py-2 text-xs font-bold text-hp-green-mid transition-all active:scale-95 shadow-xs">
                                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                                        </svg>
                                        <span>Select Columns / Amenities</span>
                                        <span id="matrixActiveColumnsBadge" class="rounded-full bg-hp-green-mid text-white px-2 py-0.5 text-[0.65rem] font-extrabold tracking-wide shadow-xs">
                                            {{ $allAmenities->count() }} of {{ $allAmenities->count() }} Active
                                        </span>
                                    </button>
                                    <span id="matrixColumnsSummaryText" class="text-xs text-hp-text-muted font-medium">
                                        Showing all {{ $allAmenities->count() }} amenities
                                    </span>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button type="button" id="matrixQuickResetAllBtn" class="text-xs font-semibold text-hp-green-mid hover:underline cursor-pointer flex items-center gap-1.5 transition-colors">
                                        <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                        <span>Reset to All Amenities</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- MODAL: CUSTOMIZE COLUMNS / AMENITIES --}}
                        <div id="matrixColumnsModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm opacity-0 pointer-events-none transition-all duration-200">
                            <div class="matrix-modal-card relative w-full max-w-2xl rounded-3xl border border-glass-border bg-white dark:bg-[#161a17] text-hp-text shadow-2xl overflow-hidden flex flex-col max-h-[85vh] transform scale-95 transition-transform duration-200">
                                {{-- Modal Header --}}
                                <div class="flex items-center justify-between border-b border-glass-border px-6 py-5 bg-gray-50/50 dark:bg-white/[0.02]">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#e7f3ec] text-[#1c5c3c] dark:bg-[#1e2220] dark:text-[#6ab88c] shadow-xs">
                                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <h3 class="text-base font-bold text-hp-text">Select Columns / Amenities</h3>
                                            <p class="text-xs text-hp-text-muted">Choose which rooms or cottages appear in the matrix ledger</p>
                                        </div>
                                    </div>
                                    <button type="button" id="closeMatrixColumnsModalBtn" class="h-8 w-8 rounded-full border border-glass-border flex items-center justify-center text-hp-text-muted hover:text-hp-text hover:bg-glass-hover transition-colors cursor-pointer">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>

                                {{-- Modal Search & Master Bar --}}
                                <div class="px-6 py-3.5 border-b border-glass-border bg-white dark:bg-[#161a17] flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                                    <div class="relative flex-1">
                                        <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-hp-text-muted" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                        </svg>
                                        <input type="text" id="matrixAmenitySearchInput" placeholder="Search amenities (e.g. A-House 1, Bamboo...)" class="w-full pl-9 pr-3 py-1.5 text-xs rounded-xl border border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-black/20 text-hp-text outline-none focus:border-hp-green-mid" />
                                    </div>
                                    <div class="flex items-center gap-3 shrink-0">
                                        <button type="button" id="matrixSelectAllAmenitiesBtn" class="text-xs font-semibold text-hp-green-mid hover:underline cursor-pointer">Select All</button>
                                        <span class="text-gray-300 dark:text-gray-700">|</span>
                                        <button type="button" id="matrixClearAllAmenitiesBtn" class="text-xs font-semibold text-hp-text-muted hover:text-rose-500 cursor-pointer">Clear All</button>
                                    </div>
                                </div>

                                {{-- Modal Body: Categorized Amenity Checklist --}}
                                <div class="px-6 py-5 overflow-y-auto max-h-[50vh] space-y-5 bg-gray-50/30 dark:bg-black/10" id="matrixModalAmenityList">
                                    {{-- Master Select All Row --}}
                                    <label class="flex items-center justify-between p-3.5 rounded-2xl border border-hp-green-mid/30 bg-hp-green-mid/5 hover:bg-hp-green-mid/10 transition-colors cursor-pointer">
                                        <div class="flex items-center gap-3">
                                            <input type="checkbox" id="matrixToggleAllCheckbox" class="h-4 w-4 rounded border-gray-300 text-hp-green-mid focus:ring-hp-green-mid cursor-pointer" checked>
                                            <span class="text-xs font-bold text-hp-text">All Amenities (Default)</span>
                                        </div>
                                        <span class="text-xs text-hp-green-mid font-semibold">{{ $allAmenities->count() }} Total Units</span>
                                    </label>

                                    @if(isset($amenityCategories['a_houses']) && $amenityCategories['a_houses']['count'] > 0)
                                    <div class="category-group-block rounded-2xl border border-glass-border bg-glass/60 p-4">
                                        <div class="flex items-center justify-between mb-3 pb-2 border-b border-glass-border/60">
                                            <label class="flex items-center gap-2.5 cursor-pointer">
                                                <input type="checkbox" id="matrixToggleCategoryAHouses" class="matrix-category-cb h-4 w-4 rounded border-gray-300 text-hp-green-mid focus:ring-hp-green-mid cursor-pointer" data-category="a_houses" checked>
                                                <span class="text-xs font-bold uppercase tracking-wider text-hp-text">A-Houses</span>
                                            </label>
                                            <span class="rounded-full bg-hp-green-mid/15 px-2.5 py-0.5 text-[0.65rem] font-bold text-hp-green-mid">
                                                {{ $amenityCategories['a_houses']['count'] }} Units
                                            </span>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            @foreach($allAmenities as $amenity)
                                                @php
                                                    $catKey = (stripos($amenity->amenities_name, 'A-House') !== false || stripos($amenity->amenities_name, 'A House') !== false) ? 'a_houses' : ((stripos($amenity->amenities_name, 'Cottage') !== false) ? 'cottages' : 'rooms_others');
                                                @endphp
                                                @if($catKey === 'a_houses')
                                                <label class="amenity-item-card flex items-center justify-between p-3 rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-[#1a201c] hover:border-hp-green-mid transition-all cursor-pointer shadow-2xs" data-amenity-name="{{ strtolower($amenity->amenities_name) }}">
                                                    <div class="flex items-center gap-2.5">
                                                        <input type="checkbox" 
                                                            class="matrix-amenity-checkbox h-4 w-4 rounded border-gray-300 text-hp-green-mid focus:ring-hp-green-mid cursor-pointer" 
                                                            value="{{ $amenity->id }}" 
                                                            data-id="{{ $amenity->id }}" 
                                                            data-name="{{ $amenity->amenities_name }}" 
                                                            data-category="a_houses"
                                                            checked>
                                                        <span class="text-xs font-semibold text-hp-text">{{ $amenity->amenities_name }}</span>
                                                    </div>
                                                    <span class="text-[0.65rem] font-medium text-hp-text-muted">A-House</span>
                                                </label>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                    @endif

                                    @if(isset($amenityCategories['cottages']) && $amenityCategories['cottages']['count'] > 0)
                                    <div class="category-group-block rounded-2xl border border-glass-border bg-glass/60 p-4">
                                        <div class="flex items-center justify-between mb-3 pb-2 border-b border-glass-border/60">
                                            <label class="flex items-center gap-2.5 cursor-pointer">
                                                <input type="checkbox" id="matrixToggleCategoryCottages" class="matrix-category-cb h-4 w-4 rounded border-gray-300 text-hp-green-mid focus:ring-hp-green-mid cursor-pointer" data-category="cottages" checked>
                                                <span class="text-xs font-bold uppercase tracking-wider text-hp-text">Cottages</span>
                                            </label>
                                            <span class="rounded-full bg-blue-500/15 px-2.5 py-0.5 text-[0.65rem] font-bold text-blue-700 dark:text-blue-400">
                                                {{ $amenityCategories['cottages']['count'] }} Units
                                            </span>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            @foreach($allAmenities as $amenity)
                                                @php
                                                    $catKey = (stripos($amenity->amenities_name, 'A-House') !== false || stripos($amenity->amenities_name, 'A House') !== false) ? 'a_houses' : ((stripos($amenity->amenities_name, 'Cottage') !== false) ? 'cottages' : 'rooms_others');
                                                @endphp
                                                @if($catKey === 'cottages')
                                                <label class="amenity-item-card flex items-center justify-between p-3 rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-[#1a201c] hover:border-hp-green-mid transition-all cursor-pointer shadow-2xs" data-amenity-name="{{ strtolower($amenity->amenities_name) }}">
                                                    <div class="flex items-center gap-2.5">
                                                        <input type="checkbox" 
                                                            class="matrix-amenity-checkbox h-4 w-4 rounded border-gray-300 text-hp-green-mid focus:ring-hp-green-mid cursor-pointer" 
                                                            value="{{ $amenity->id }}" 
                                                            data-id="{{ $amenity->id }}" 
                                                            data-name="{{ $amenity->amenities_name }}" 
                                                            data-category="cottages"
                                                            checked>
                                                        <span class="text-xs font-semibold text-hp-text">{{ $amenity->amenities_name }}</span>
                                                    </div>
                                                    <span class="text-[0.65rem] font-medium text-hp-text-muted">Cottage</span>
                                                </label>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                    @endif

                                    @if(isset($amenityCategories['rooms_others']) && $amenityCategories['rooms_others']['count'] > 0)
                                    <div class="category-group-block rounded-2xl border border-glass-border bg-glass/60 p-4">
                                        <div class="flex items-center justify-between mb-3 pb-2 border-b border-glass-border/60">
                                            <label class="flex items-center gap-2.5 cursor-pointer">
                                                <input type="checkbox" id="matrixToggleCategoryRoomsOthers" class="matrix-category-cb h-4 w-4 rounded border-gray-300 text-hp-green-mid focus:ring-hp-green-mid cursor-pointer" data-category="rooms_others" checked>
                                                <span class="text-xs font-bold uppercase tracking-wider text-hp-text">Rooms & Others</span>
                                            </label>
                                            <span class="rounded-full bg-purple-500/15 px-2.5 py-0.5 text-[0.65rem] font-bold text-purple-700 dark:text-purple-400">
                                                {{ $amenityCategories['rooms_others']['count'] }} Units
                                            </span>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                            @foreach($allAmenities as $amenity)
                                                @php
                                                    $catKey = (stripos($amenity->amenities_name, 'A-House') !== false || stripos($amenity->amenities_name, 'A House') !== false) ? 'a_houses' : ((stripos($amenity->amenities_name, 'Cottage') !== false) ? 'cottages' : 'rooms_others');
                                                @endphp
                                                @if($catKey === 'rooms_others')
                                                <label class="amenity-item-card flex items-center justify-between p-3 rounded-xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-[#1a201c] hover:border-hp-green-mid transition-all cursor-pointer shadow-2xs" data-amenity-name="{{ strtolower($amenity->amenities_name) }}">
                                                    <div class="flex items-center gap-2.5">
                                                        <input type="checkbox" 
                                                            class="matrix-amenity-checkbox h-4 w-4 rounded border-gray-300 text-hp-green-mid focus:ring-hp-green-mid cursor-pointer" 
                                                            value="{{ $amenity->id }}" 
                                                            data-id="{{ $amenity->id }}" 
                                                            data-name="{{ $amenity->amenities_name }}" 
                                                            data-category="rooms_others"
                                                            checked>
                                                        <span class="text-xs font-semibold text-hp-text">{{ $amenity->amenities_name }}</span>
                                                    </div>
                                                    <span class="text-[0.65rem] font-medium text-hp-text-muted">Room / Other</span>
                                                </label>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                    @endif
                                </div>

                                {{-- Modal Footer --}}
                                <div class="border-t border-glass-border px-6 py-4 bg-gray-50/50 dark:bg-white/[0.02] flex items-center justify-between gap-3">
                                    <div class="text-xs text-hp-text font-semibold">
                                        <span id="matrixModalSelectedCount">{{ $allAmenities->count() }}</span> of {{ $allAmenities->count() }} Amenities Selected
                                    </div>
                                    <div class="flex items-center gap-2.5">
                                        <button type="button" id="cancelMatrixColumnsModalBtn" class="px-4 py-2 rounded-xl border border-glass-border bg-white dark:bg-[#1a201c] text-xs font-semibold text-hp-text hover:bg-glass-hover transition-all cursor-pointer">
                                            Cancel
                                        </button>
                                        <button type="button" id="applyMatrixColumnsModalBtn" class="px-5 py-2 rounded-xl bg-hp-green-mid text-xs font-bold text-white shadow-md shadow-hp-green-mid/20 hover:bg-[#15462e] active:scale-95 transition-all cursor-pointer">
                                            Apply Columns
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- VIEW 1: Excel-Style Daily Amenity & Room Occupancy Matrix Grid Table --}}
                        <div id="matrixRoomsContainer" class="block">
                            <div class="relative max-h-[620px] overflow-x-auto overflow-y-auto rounded-2xl border border-glass-border bg-glass-hover/20 shadow-inner">
                                <table class="w-full border-separate border-spacing-0 text-center text-xs" id="amenityDailyMatrixTable">
                                    <thead>
                                        <!-- Super Header Row (Row 1) -->
                                        <tr id="matrixSuperHeaderRow" class="bg-[#1c5c3c] text-white font-bold tracking-wider uppercase text-[0.7rem]">
                                            <th rowspan="2" class="sticky top-0 left-0 z-40 w-[65px] min-w-[65px] max-w-[65px] py-2 px-3 border border-white/20 bg-[#1c5c3c] text-white font-bold tracking-wider uppercase text-[0.7rem] align-middle box-border">DATE</th>
                                            <th rowspan="2" class="sticky top-0 left-[65px] z-40 w-[105px] min-w-[105px] max-w-[105px] py-2 px-3 border border-white/20 bg-[#1c5c3c] text-white font-bold tracking-wider uppercase text-[0.7rem] align-middle shadow-[3px_0_6px_-2px_rgba(0,0,0,0.25)] box-border">DAY</th>
                                            <th id="matrixSuperHeaderAmenity" colspan="{{ $allAmenities->count() }}" class="sticky top-0 z-20 h-8 max-h-8 leading-8 py-0 px-3 border border-white/20 bg-[#15462e] tracking-widest text-[0.75rem] font-bold text-white uppercase align-middle box-border">
                                                ROOM / AMENITY IDENTIFICATION
                                            </th>
                                            <th rowspan="2" class="sticky top-0 z-20 py-2 px-3 border border-white/20 min-w-[100px] bg-[#1e4a33] text-white font-bold tracking-wider uppercase text-[0.7rem] align-middle leading-tight box-border">NUMBER OF GUEST CHECK IN</th>
                                            <th rowspan="2" class="sticky top-0 z-20 py-2 px-3 border border-white/20 min-w-[100px] bg-[#1e4a33] text-white font-bold tracking-wider uppercase text-[0.7rem] align-middle leading-tight box-border">NUMBER OF GUESTS STAYED OVERNIGHT</th>
                                            <th rowspan="2" class="sticky top-0 z-20 py-2 px-3 border border-white/20 min-w-[95px] bg-[#1e4a33] text-white font-bold tracking-wider uppercase text-[0.7rem] align-middle leading-tight box-border">NUMBER OF ROOMS OCCUPIED</th>
                                        </tr>
                                        <!-- Sub Header Row (Row 2: Dynamic Amenity Columns) -->
                                        <tr id="matrixAmenitySubHeaderRow" class="bg-[#246b47] text-white font-semibold text-[0.68rem] tracking-wide">
                                            @foreach($allAmenities as $amenity)
                                                <th class="sticky top-8 z-10 py-1.5 px-2.5 border border-white/20 bg-[#246b47] text-white text-[0.68rem] font-bold tracking-wide align-middle min-w-[85px] box-border" data-col-amenity-id="{{ $amenity->id }}">
                                                    {{ strtoupper($amenity->amenities_name) }}
                                                </th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody id="matrixTableBody" class="divide-y divide-glass-border bg-glass">
                                        <!-- Populated dynamically by JS -->
                                    </tbody>
                                    <tfoot id="matrixTableFoot" class="font-bold bg-[#eaf3ed] dark:bg-[#1a231d] text-hp-text border-t-2 border-[#1c5c3c]">
                                        <!-- Populated dynamically by JS -->
                                    </tfoot>
                                </table>
                            </div>

                            {{-- Multi-room Group Booking Explanation & Legend --}}
                            <div class="mt-2.5 flex items-center gap-2 px-3 py-2 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/60 dark:border-emerald-800/40 text-[0.75rem] text-emerald-800 dark:text-emerald-300">
                                <svg class="w-4 h-4 flex-shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span><strong>Even Distribution Active:</strong> For group bookings reserving multiple rooms/amenities, guest counts are allocated across the occupied units so row room sums match the <em>Number of Guest Check In</em>. Hover over any occupied cell to view the exact booking details.</span>
                            </div>
                        </div>

                        {{-- VIEW 2: Excel-Style Number of Guests Breakdown (Male / Female / Foreigner / Total) Table --}}
                        <div id="matrixGuestsContainer" class="hidden">
                            <div class="relative max-h-[620px] overflow-x-auto overflow-y-auto rounded-2xl border border-glass-border bg-glass-hover/20 shadow-inner">
                                <table class="w-full border-separate border-spacing-0 text-center text-xs" id="amenityGuestsMatrixTable">
                                    <thead>
                                        <tr class="bg-[#1c5c3c] text-white font-bold tracking-wider uppercase text-[0.72rem]">
                                            <th class="sticky top-0 left-0 z-40 w-[80px] min-w-[80px] max-w-[80px] py-2.5 px-3 border border-white/20 bg-[#1c5c3c] text-white font-bold tracking-wider uppercase align-middle box-border">DATE</th>
                                            <th class="sticky top-0 left-[80px] z-40 w-[110px] min-w-[110px] max-w-[110px] py-2.5 px-3 border border-white/20 bg-[#1c5c3c] text-white font-bold tracking-wider uppercase align-middle shadow-[3px_0_6px_-2px_rgba(0,0,0,0.25)] box-border">DAY</th>
                                            <th class="sticky top-0 z-20 py-2.5 px-3 border border-white/20 min-w-[120px] bg-[#1e4a33] text-white font-bold tracking-wider uppercase align-middle box-border">MALE</th>
                                            <th class="sticky top-0 z-20 py-2.5 px-3 border border-white/20 min-w-[120px] bg-[#1e4a33] text-white font-bold tracking-wider uppercase align-middle box-border">FEMALE</th>
                                            <th class="sticky top-0 z-20 py-2.5 px-3 border border-white/20 min-w-[120px] bg-[#1e4a33] text-white font-bold tracking-wider uppercase align-middle box-border">FOREIGNER</th>
                                            <th class="sticky top-0 z-20 py-2.5 px-3 border border-white/20 min-w-[130px] bg-[#15462e] text-white font-bold tracking-wider uppercase align-middle box-border">TOTAL</th>
                                        </tr>
                                    </thead>
                                    <tbody id="matrixGuestsTableBody" class="divide-y divide-glass-border bg-glass">
                                        <!-- Populated dynamically by JS -->
                                    </tbody>
                                    <tfoot id="matrixGuestsTableFoot" class="font-bold bg-[#eaf3ed] dark:bg-[#1a231d] text-hp-text border-t-2 border-[#1c5c3c]">
                                        <!-- Populated dynamically by JS -->
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        {{-- Dynamic Month Quick Tabs at bottom (like Excel Tabs in user photo) --}}
                        <div class="mt-4 flex flex-wrap items-center gap-2 pt-2 border-t border-glass-border text-xs text-hp-text-muted">
                            <span class="font-bold uppercase tracking-wider text-[0.7rem] mr-1">Sheet Quick Tabs:</span>
                            <div id="matrixSheetMonthTabs" class="flex flex-wrap items-center gap-2">
                                <!-- Populated dynamically by JS -->
                            </div>
                        </div>
                    </section>
                </div>

                <!-- ========================================== -->
                <!-- SECTION 2: STANDARD OPERATIONAL REPORTS   -->
                <!-- ========================================== -->
                <div id="standardReportsSection" class="hidden transition-opacity duration-300">
                    <!-- PRINT ONLY OFFICIAL REPORT (CLEAN REFINED BLACK & WHITE FORMAT) -->
                    <div class="print-standard-report hidden print:block">
                        <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #71717a; padding-bottom: 10px; margin-bottom: 12px;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <img src="{{ asset('storage/design_images/main_logo.jpeg') }}" alt="Hinaguan Nature Park Logo" style="width: 42px; height: 42px; object-fit: contain; filter: grayscale(100%);">
                                <div>
                                    <h1 style="margin: 0; font-size: 14pt; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; color: #18181b;">Hinaguan Nature Park</h1>
                                    <p style="margin: 2px 0 0 0; font-size: 8.5pt; font-weight: 600; text-transform: uppercase; color: #52525b; letter-spacing: 0.5px;">Standard Operational &amp; Revenue Report</p>
                                </div>
                            </div>
                            <div style="text-align: right; font-size: 7.5pt; color: #52525b; line-height: 1.4;">
                                <div style="font-weight: 700; color: #18181b;">OFFICIAL PARK RECORD</div>
                                <div>Generated: <span id="printGeneratedTimestamp">{{ now()->format('M d, Y • h:i A') }}</span></div>
                            </div>
                        </div>

                        <!-- FILTER / SCOPE METADATA (SYNCS DYNAMICALLY WITH FILTERS) -->
                        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 4px 16px; font-size: 7.5pt; border: 1px solid #d4d4d8; padding: 6px 10px; margin-bottom: 14px; background: #ffffff;">
                            <div><strong style="color: #3f3f46;">Date Range / Period:</strong> <span id="printDateRangeLabel" style="color: #18181b;">This Month</span></div>
                            <div><strong style="color: #3f3f46;">Operating Session:</strong> <span id="printSessionLabel" style="color: #18181b;">24 Hours (All Sessions)</span></div>
                            <div><strong style="color: #3f3f46;">Amenity Filter:</strong> <span id="printAmenityLabel" style="color: #18181b;">All Amenities</span></div>
                            <div><strong style="color: #3f3f46;">Status Filter:</strong> <span id="printStatusLabel" style="color: #18181b;">All Statuses</span></div>
                        </div>

                        <!-- I. OPERATIONAL & REVENUE SUMMARY -->
                        <div style="margin-bottom: 14px;">
                            <div style="font-size: 8.5pt; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px; color: #18181b; border-bottom: 1px solid #d4d4d8; padding-bottom: 2px;">
                                I. Operational &amp; Revenue Summary
                            </div>
                            <table style="width: 100%; border-collapse: collapse; border: 1px solid #d4d4d8; font-size: 8pt; text-align: center;">
                                <thead>
                                    <tr style="border-bottom: 1px solid #d4d4d8; background: #fafafa;">
                                        <th style="padding: 5px 6px; border-right: 1px solid #e4e4e7; font-weight: 600; text-transform: uppercase; font-size: 7pt; color: #52525b; width: 25%;">Total Reservations</th>
                                        <th style="padding: 5px 6px; border-right: 1px solid #e4e4e7; font-weight: 600; text-transform: uppercase; font-size: 7pt; color: #52525b; width: 25%;">Total Guests</th>
                                        <th style="padding: 5px 6px; border-right: 1px solid #e4e4e7; font-weight: 600; text-transform: uppercase; font-size: 7pt; color: #52525b; width: 25%;">Total Gross Revenue</th>
                                        <th style="padding: 5px 6px; font-weight: 600; text-transform: uppercase; font-size: 7pt; color: #52525b; width: 25%;">Staff Collections (Remittance)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td style="padding: 6px 6px; border-right: 1px solid #e4e4e7; font-size: 11pt; font-weight: 700; color: #18181b;" id="printKpiRes">{{ $totalReservations }}</td>
                                        <td style="padding: 6px 6px; border-right: 1px solid #e4e4e7; font-size: 11pt; font-weight: 700; color: #18181b;" id="printKpiGuests">{{ $totalGuests }}</td>
                                        <td style="padding: 6px 6px; border-right: 1px solid #e4e4e7; font-size: 11pt; font-weight: 700; color: #18181b;" id="printKpiRev">₱{{ number_format($revenue, 2) }}</td>
                                        <td style="padding: 6px 6px; font-size: 11pt; font-weight: 700; color: #18181b;" id="printKpiStaffRev">₱{{ number_format($thisMonthStaffCollections, 2) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- II. STAFF COLLECTIONS & DOINGS BREAKDOWN -->
                        <div style="margin-bottom: 14px;">
                            <div style="font-size: 8.5pt; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px; color: #18181b; border-bottom: 1px solid #d4d4d8; padding-bottom: 2px;">
                                II. Staff Remittance &amp; Activity Breakdown
                            </div>
                            <table style="width: 100%; border-collapse: collapse; border: 1px solid #d4d4d8; font-size: 7.5pt;" id="printStaffCollectionsTable">
                                <thead>
                                    <tr style="border-bottom: 1px solid #d4d4d8; background: #fafafa; text-transform: uppercase; font-size: 7pt; color: #52525b;">
                                        <th style="padding: 4px 6px; border-right: 1px solid #e4e4e7; text-align: left; width: 42%;">Staff Personnel</th>
                                        <th style="padding: 4px 6px; border-right: 1px solid #e4e4e7; text-align: center; width: 24%;">Transactions Handled</th>
                                        <th style="padding: 4px 6px; border-right: 1px solid #e4e4e7; text-align: right; width: 22%;">Money Received (Remittance)</th>
                                        <th style="padding: 4px 6px; text-align: right; width: 12%;">Share</th>
                                    </tr>
                                </thead>
                                <tbody id="printStaffCollectionsTableBody">
                                    <!-- Populated dynamically by JS matching active date & session filter -->
                                </tbody>
                                <tfoot id="printStaffCollectionsTableFoot" style="border-top: 1px solid #d4d4d8; font-weight: 600; background: #fafafa; color: #18181b;">
                                    <!-- Populated dynamically by JS -->
                                </tfoot>
                            </table>
                        </div>

                        <!-- PRINT DOCUMENT SIGN-OFF BLOCK -->
                        <div class="print-signatures" style="margin-top: 18px; padding-top: 12px; border-top: 1px solid #e4e4e7; display: grid; grid-template-columns: repeat(2, 1fr); gap: 36px; font-size: 7.5pt; page-break-inside: avoid;">
                            <div>
                                <p style="margin: 0 0 24px 0; font-weight: 600; text-transform: uppercase; color: #52525b;">Prepared &amp; Verified By:</p>
                                <div style="border-top: 1px solid #71717a; width: 80%; padding-top: 3px;">
                                    <div style="font-weight: 700; color: #18181b;">{{ session('auth_user.name') ?? 'Admin User' }}</div>
                                    <div style="color: #71717a;">Park Administrator / Operations</div>
                                </div>
                            </div>
                            <div>
                                <p style="margin: 0 0 24px 0; font-weight: 600; text-transform: uppercase; color: #52525b;">Acknowledged &amp; Received By:</p>
                                <div style="border-top: 1px solid #71717a; width: 80%; padding-top: 3px;">
                                    <div style="font-weight: 700; color: #18181b;">Park Management / Accounting</div>
                                    <div style="color: #71717a;">Hinaguan Nature Park Operations</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ===== FILTER TOOLBAR ===== --}}
                    <section class="group is-open mb-6 overflow-hidden rounded-2xl border border-glass-border bg-glass p-6 shadow-glass transition-all duration-300" id="reportsFilters">
                        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-glass-border pb-4" id="filterToggleBtn">
                            <div class="flex items-center gap-4">
                                <div class="flex h-11 w-11 items-center justify-center rounded-[10px] bg-[#e7f3ec] text-[#1c5c3c] dark:bg-[#1e2220] dark:text-[#6ab88c]">
                                    <svg class="h-[22px] w-[22px]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                                </div>
                                <div>
                                    <h3 class="m-0 text-lg font-semibold text-hp-text">Filter Operational Ledger</h3>
                                    <p class="m-0 text-sm text-hp-text-muted">Narrow reservations by amenity, status, payment status, or date range</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-3">
                                {{-- Include Ledger in Print Checkbox (Default: Not Included) --}}
                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-[10px] border border-glass-border px-3 py-2 text-xs font-semibold text-hp-text transition-all hover:bg-glass-hover select-none" id="includeLedgerPrintToggleWrapper" title="Check this if you want the detailed reservations ledger table to be included in the printed report">
                                    <input type="checkbox" id="includeLedgerInPrintCheckbox" class="h-4 w-4 rounded border-gray-300 text-hp-green-mid focus:ring-hp-green-mid cursor-pointer">
                                    <span>Include Ledger in Print</span>
                                </label>

                                <button type="button" class="inline-flex cursor-pointer items-center gap-2 rounded-[10px] border border-glass-border px-3.5 py-2 text-xs font-semibold text-hp-text transition-all hover:bg-glass-hover" id="openAdminLedgerModalBtnHeader" title="Open Detailed Reservation Ledger Modal">
                                    <i class="bi bi-journal-text text-hp-green-mid text-sm"></i>
                                    <span>View Ledger</span>
                                </button>

                                <button type="button" class="inline-flex cursor-pointer items-center gap-2 rounded-[10px] border border-glass-border px-3.5 py-2 text-xs font-semibold text-hp-text transition-all hover:bg-glass-hover" id="exportCsvBtn">
                                    <svg class="h-4 w-4 text-hp-green-mid" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    Export CSV
                                </button>
                                <button type="button" class="inline-flex cursor-pointer items-center gap-2 rounded-[10px] border border-glass-border px-3.5 py-2 text-xs font-semibold text-hp-text transition-all hover:bg-glass-hover" id="printReportsButton">
                                    <svg class="h-4 w-4 text-hp-green-mid" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    Print PDF
                                </button>
                                <button type="button" class="inline-flex cursor-pointer items-center gap-2 rounded-[10px] border border-glass-border px-3.5 py-2 text-xs font-semibold text-hp-text transition-all hover:bg-glass-hover" id="resetFiltersBtn">
                                    <svg class="h-4 w-4 text-hp-text-muted" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    Reset
                                </button>
                            </div>
                        </div>

                        <div class="pt-4">
                            <div class="mb-5 grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-4">
                                <label class="flex flex-col gap-2">
                                    <span class="text-xs font-semibold text-hp-text-muted">Amenity</span>
                                    <select id="amenityFilter" class="w-full rounded-xl border border-glass-border bg-transparent px-3 py-2 text-sm text-hp-text outline-none focus:border-hp-green-mid">
                                        <option value="all">All amenities</option>
                                        @foreach($amenityOptions as $amenityOption)
                                            <option value="{{ $amenityOption }}">{{ $amenityOption }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="flex flex-col gap-2">
                                    <span class="text-xs font-semibold text-hp-text-muted">Reservation Status</span>
                                    <select id="statusFilter" class="w-full rounded-xl border border-glass-border bg-transparent px-3 py-2 text-sm text-hp-text outline-none focus:border-hp-green-mid">
                                        <option value="all">All statuses</option>
                                        @foreach($statusOptions as $statusOption)
                                            <option value="{{ $statusOption }}">{{ $statusOption }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="flex flex-col gap-2">
                                    <span class="text-xs font-semibold text-hp-text-muted">Date &amp; Session</span>
                                    <button
                                        type="button"
                                        id="openDateFilterModalBtn"
                                        class="h-[38px] w-full flex items-center justify-between gap-2 px-3.5 rounded-xl border border-emerald-500 bg-emerald-50/60 dark:bg-emerald-950/30 text-xs font-semibold text-emerald-700 dark:text-emerald-300 transition-all cursor-pointer shadow-2xs"
                                    >
                                        <span class="flex items-center gap-2">
                                            <i class="bi bi-calendar-event text-emerald-600 dark:text-emerald-400"></i>
                                            <span id="dateFilterBtnLabel">{{ now()->format('M 01') }} – {{ now()->endOfMonth()->format('M d') }} • 24 hrs</span>
                                        </span>
                                        <span id="dateFilterActiveDot" class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                    </button>
                                </label>
                                <label class="flex flex-col gap-2">
                                    <span class="text-xs font-semibold text-hp-text-muted">Active Filter Output</span>
                                    <div class="flex h-[38px] items-center rounded-xl border border-glass-border bg-glass-hover px-3 text-xs font-semibold text-hp-text-muted" id="activeFilterText">
                                        Showing reservations for This Month (24 hrs)
                                    </div>
                                </label>
                            </div>
                        </div>
                    </section>

                    {{-- ===== KPI STAT CARDS (WEB ONLY) ===== --}}
                    <div class="web-only-section mb-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        <article id="kpiReservationsCard" role="button" tabindex="0" class="flex items-start gap-4 rounded-2xl border border-glass-border bg-glass p-5 shadow-glass cursor-pointer transition-all hover:border-[#1c5c3c]/40 hover:bg-glass-hover/50 focus:outline-none focus:ring-2 focus:ring-[#1c5c3c]/30" title="Click to view Reservations breakdown">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#e7f3ec] text-[#1c5c3c] dark:bg-[#1e2220] dark:text-[#6ab88c]">
                                <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </div>
                            <div class="flex flex-col">
                                <h4 class="m-0 mb-0.5 font-display text-2xl font-bold text-hp-text" id="kpiReservations">{{ $totalReservations }}</h4>
                                <p class="m-0 mb-1 text-sm font-semibold text-hp-text-muted">Total Reservations</p>
                                <span class="text-xs text-hp-text-muted opacity-70">• Active in ledger</span>
                            </div>
                        </article>

                        <article id="kpiGuestsCard" role="button" tabindex="0" class="flex items-start gap-4 rounded-2xl border border-glass-border bg-glass p-5 shadow-glass cursor-pointer transition-all hover:border-[#4b8022]/40 hover:bg-glass-hover/50 focus:outline-none focus:ring-2 focus:ring-[#4b8022]/30" title="Click to view Guests breakdown">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#eaf5e1] text-[#4b8022] dark:bg-[#213316] dark:text-[#96c76e]">
                                <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            </div>
                            <div class="flex flex-col">
                                <h4 class="m-0 mb-0.5 font-display text-2xl font-bold text-hp-text" id="kpiGuests">{{ $totalGuests }}</h4>
                                <p class="m-0 mb-1 text-sm font-semibold text-hp-text-muted">Total Guests</p>
                                <span class="text-xs text-hp-text-muted opacity-70">• Booked visitor volume</span>
                            </div>
                        </article>

                        <article id="kpiRevenueCard" role="button" tabindex="0" class="flex items-start gap-4 rounded-2xl border border-glass-border bg-glass p-5 shadow-glass cursor-pointer transition-all hover:border-[#2a6a8f]/40 hover:bg-glass-hover/50 focus:outline-none focus:ring-2 focus:ring-[#2a6a8f]/30" title="Click to view Revenue breakdown">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#e5f0f6] text-[#2a6a8f] dark:bg-[#182c38] dark:text-[#6ea9c9]">
                                <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <div class="flex flex-col">
                                <h4 class="m-0 mb-0.5 font-display text-2xl font-bold text-hp-text" id="kpiRevenue">₱{{ number_format($revenue, 2) }}</h4>
                                <p class="m-0 mb-1 text-sm font-semibold text-hp-text-muted">Total Revenue</p>
                                <span class="text-xs text-hp-text-muted opacity-70">• Filtered gross revenue</span>
                            </div>
                        </article>

                        {{-- Staff Collections / Money Received by Staff (Remittance) --}}
                        <article id="kpiStaffCollectionsCard" class="flex items-start gap-4 rounded-2xl border border-glass-border bg-glass p-5 shadow-glass ring-1 ring-amber-500/20 hover:ring-amber-500/40 hover:bg-glass-hover/50 cursor-pointer transition-all" title="Click to view full Staff Collections & Remittance Breakdown">
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-400">
                                <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                            </div>
                            <div class="flex flex-col">
                                <h4 class="m-0 mb-0.5 font-display text-2xl font-bold text-amber-700 dark:text-amber-400" id="kpiStaffCollections">₱{{ number_format($thisMonthStaffCollections, 2) }}</h4>
                                <p class="m-0 mb-1 text-sm font-semibold text-hp-text-muted flex items-center gap-1.5">
                                    <span>Staff Collections</span>
                                    <span class="rounded bg-amber-500/15 px-1.5 py-0.2 text-[0.65rem] font-bold text-amber-700 dark:text-amber-300">Remittance</span>
                                </p>
                                <span class="text-xs text-hp-text-muted opacity-70" id="kpiStaffCollectionsCount">• Money received by staff</span>
                            </div>
                        </article>
                    </div>

                    {{-- ===== REVENUE TREND CHART (WEB ONLY) ===== --}}
                    <div class="web-only-charts web-only-section mb-6">
                        {{-- Revenue Trend Area Chart --}}
                        <section class="flex flex-col rounded-2xl border border-glass-border bg-glass p-6 shadow-glass">
                            <div class="mb-6 flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#e7f3ec] text-[#1c5c3c] dark:bg-[#1e2220] dark:text-[#6ab88c]">
                                        <svg class="h-[18px] w-[18px]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                                    </div>
                                    <h3 class="m-0 text-lg font-semibold text-hp-text">Revenue Performance Trend</h3>
                                </div>
                            </div>
                            <div class="relative h-[300px] sm:h-[320px] w-full flex-1" id="revenueChartWrapper">
                                <canvas id="revenueChart"></canvas>
                            </div>
                        </section>
                    </div>

                    <div class="web-only-charts web-only-section mb-6 grid grid-cols-1 gap-6 xl:grid-cols-2">
                        {{-- Top Amenities Breakdown --}}
                        <section class="flex flex-col rounded-2xl border border-glass-border bg-glass p-6 shadow-glass">
                            <div class="mb-4 flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#e7f3ec] text-[#1c5c3c] dark:bg-[#1e2220] dark:text-[#6ab88c]">
                                        <svg class="h-[18px] w-[18px]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                    </div>
                                    <div>
                                        <h3 class="m-0 text-lg font-semibold text-hp-text">Popular Amenities</h3>
                                        <p class="m-0 text-xs text-hp-text-muted">Most reserved amenities</p>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-4 flex justify-between border-b border-glass-border pb-2 text-xs font-semibold uppercase tracking-[0.5px] text-hp-text-muted">
                                <span>Amenity Name</span>
                                <span>Bookings</span>
                            </div>
                            <div class="flex flex-col gap-4" id="topAmenitiesContainer">
                                <!-- Populated dynamically by JS -->
                            </div>
                        </section>

                        {{-- Peak Days Breakdown --}}
                        <section class="flex flex-col rounded-2xl border border-glass-border bg-glass p-6 shadow-glass">
                            <div class="mb-4 flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#e7f3ec] text-[#1c5c3c] dark:bg-[#1e2220] dark:text-[#6ab88c]">
                                        <svg class="h-[18px] w-[18px]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    </div>
                                    <div>
                                        <h3 class="m-0 text-lg font-semibold text-hp-text">Peak Visitor Days</h3>
                                        <p class="m-0 text-xs text-hp-text-muted">Distribution by day of week</p>
                                    </div>
                                </div>
                            </div>
                            <div class="flex flex-1 items-end justify-between gap-2 pt-6 pb-2" id="peakDaysContainer">
                                <!-- Populated dynamically by JS -->
                            </div>
                        </section>
                    </div>

                    {{-- ===== STAFF COLLECTIONS GRAPH & OVERVIEW (WEB ONLY) ===== --}}
                    <section class="web-only-section mb-6 rounded-2xl border border-glass-border bg-glass p-6 shadow-glass">
                        <div class="mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-glass-border pb-4">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-400">
                                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="m-0 text-lg font-semibold text-hp-text flex items-center gap-2 flex-wrap">
                                        <span>Staff Collections &amp; Remittance</span>
                                        <span class="rounded-full bg-amber-500/15 px-2.5 py-0.5 text-[0.68rem] font-bold text-amber-700 dark:text-amber-400">Cash Received by Staff</span>
                                    </h3>
                                    <p class="m-0 text-xs text-hp-text-muted">Comparative graph of on-site cash collections and remittances per staff member</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-3">
                                <div class="flex items-center gap-1.5 rounded-xl border border-glass-border bg-glass/60 px-3 py-1.5 text-xs">
                                    <span class="text-hp-text-muted font-medium">Total Remitted:</span>
                                    <span class="text-sm font-bold text-amber-700 dark:text-amber-400" id="staffCollectionsChartTotal">₱{{ number_format($thisMonthStaffCollections, 2) }}</span>
                                </div>
                                <button type="button" id="openStaffCollectionsModalBtn" class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-amber-600 dark:bg-amber-500 hover:bg-amber-700 dark:hover:bg-amber-600 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition-all focus:ring-2 focus:ring-amber-500/30">
                                    <i class="bi bi-arrows-fullscreen text-xs"></i>
                                    <span>View Remittance Breakdown</span>
                                    <span id="staffCollectionsBadgeCount" class="ml-1 rounded-full bg-white/20 px-2 py-0.5 text-[0.7rem] font-bold">Details</span>
                                </button>
                            </div>
                        </div>

                        {{-- Graph Canvas Area --}}
                        <div class="relative w-full">
                            <div class="relative h-[270px] sm:h-[300px] w-full" id="staffCollectionsChartWrapper">
                                <canvas id="staffCollectionsChart"></canvas>
                            </div>
                            {{-- Empty State when no collections --}}
                            <div id="staffCollectionsChartEmpty" class="hidden flex-col items-center justify-center py-12 text-center text-xs text-hp-text-muted">
                                <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-500/10 text-amber-600 mb-2">
                                    <i class="bi bi-wallet2 text-2xl"></i>
                                </div>
                                <p class="font-medium text-hp-text">No staff collections recorded</p>
                                <p class="text-[0.75rem] text-hp-text-muted mt-0.5">No cash remittance entries found for the selected filter period and session.</p>
                            </div>
                        </div>

                        {{-- Quick Staff Ranking Pills --}}
                        <div class="mt-4 pt-3 border-t border-glass-border flex flex-wrap items-center justify-between gap-2 text-xs" id="staffCollectionsQuickSummary">
                            <!-- Populated dynamically by JS -->
                        </div>
                    </section>

                    {{-- ===== LEDGER CARD (WEB ONLY) ===== --}}
                    <section class="web-only-section rounded-2xl border border-glass-border bg-glass p-6 shadow-glass">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-center gap-4">
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-[#e7f3ec] text-[#1c5c3c] dark:bg-[#1e2220] dark:text-[#6ab88c]">
                                    <i class="bi bi-journal-text text-2xl"></i>
                                </div>
                                <div>
                                    <h3 class="m-0 text-lg font-semibold text-hp-text">Detailed Reservation Ledger</h3>
                                    <p class="m-0 text-xs text-hp-text-muted" id="standardReportLedgerSummaryText">
                                        Browse all active records in the selected view (paginated at 100 records per page)
                                    </p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-3">
                                <button type="button" id="openAdminLedgerModalBtn" class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-[#1c5c3c] px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition-all hover:bg-[#16482f] focus:ring-2 focus:ring-[#1c5c3c]/30">
                                    <i class="bi bi-arrows-fullscreen text-xs"></i>
                                    <span>Open Reservation Ledger</span>
                                    <span id="ledgerBadgeCount" class="ml-1 rounded-full bg-white/20 px-2 py-0.5 text-[0.7rem] font-bold">{{ count($reservations) }}</span>
                                </button>
                            </div>
                        </div>
                    </section>

                    {{-- ===== PRINT ONLY LEDGER TABLE ===== --}}
                    <section class="print-ledger-section hidden print:block">
                        <div class="print-ledger-title">III. Detailed Reservation Operational Ledger</div>
                        <div class="dash-table-wrap overflow-x-auto">
                            <table class="dash-table w-full text-left text-sm" id="printReservationsTable">
                                <thead>
                                    <tr class="border-b border-glass-border text-xs uppercase tracking-wider text-hp-text-muted">
                                        <th class="py-3 px-3">Booker</th>
                                        <th class="py-3 px-3">Amenity</th>
                                        <th class="py-3 px-3">Check-in Date</th>
                                        <th class="py-3 px-3">Guests</th>
                                        <th class="py-3 px-3">Amount</th>
                                        <th class="py-3 px-3">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($reservations as $r)
                                        @php
                                            $amenitiesStr = $r->reservationAmenities->pluck('amenity.amenities_name')->filter()->join(', ') ?: 'None';
                                            $effectiveCheckIn = $r->check_in ?? $r->reservation_date;
                                            $checkInStr = $effectiveCheckIn ? \Illuminate\Support\Carbon::parse($effectiveCheckIn)->timezone(config('app.timezone', 'Asia/Manila'))->format('Y-m-d') : '';

                                            $slot = strtolower((string) ($r->start_slot ?? ''));
                                            if (str_contains($slot, 'day') || str_contains($slot, 'morning') || str_contains($slot, 'afternoon')) {
                                                $resSession = 'daytime';
                                            } elseif (str_contains($slot, 'night') || str_contains($slot, 'overnight')) {
                                                $resSession = 'overnight';
                                            } else {
                                                $checkInTime = $r->check_in ? \Illuminate\Support\Carbon::parse($r->check_in)->timezone(config('app.timezone', 'Asia/Manila')) : null;
                                                if ($checkInTime) {
                                                    $hour = (int) $checkInTime->format('G');
                                                    $resSession = ($hour >= 6 && $hour < 18) ? 'daytime' : 'overnight';
                                                } else {
                                                    $resSession = 'daytime';
                                                }
                                            }
                                        @endphp
                                        <tr class="border-b border-glass-border/50"
                                            data-amenity="{{ strtolower($amenitiesStr) }}"
                                            data-status="{{ strtolower($r->status) }}"
                                            data-checkin="{{ $checkInStr }}"
                                            data-session="{{ $resSession }}">
                                            <td class="py-3 px-3 font-medium text-hp-text">{{ $r->booker_name }}</td>
                                            <td class="py-3 px-3 text-xs text-hp-text-muted">{{ $amenitiesStr }}</td>
                                            <td class="mono-cell py-3 px-3 text-xs text-hp-text-muted">{{ $effectiveCheckIn ? \Illuminate\Support\Carbon::parse($effectiveCheckIn)->timezone(config('app.timezone', 'Asia/Manila'))->format('M d, Y') : 'N/A' }}</td>
                                            <td class="py-3 px-3 text-xs text-hp-text">{{ $r->number_of_guests }}</td>
                                            <td class="py-3 px-3 font-semibold text-hp-text">₱{{ number_format($r->amount_paid, 2) }}</td>
                                            <td class="py-3 px-3">
                                                <span class="status-pill status-pill--{{ strtolower(str_replace(' ', '-', $r->status)) }} rounded-full px-2.5 py-1 text-[0.7rem] font-bold">{{ $r->status }}</span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="py-6 text-center text-sm text-hp-text-muted">No reservations found.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                </div>

                <!-- ========================================== -->
                <!-- SECTION 2: AI REPORT STUDIO & ANALYST     -->
                <!-- ========================================== -->
                <div id="aiReportsSection" class="hidden transition-opacity duration-300">
                    {{-- Hero Studio Banner --}}
                    <section class="ai-glass-hero relative mb-6 overflow-hidden rounded-3xl border border-emerald-500/20 p-6 md:p-8 shadow-glass">
                        <div class="relative z-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                            <div class="max-w-2xl">
                                <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3 py-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                    <svg class="h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                    <span>AI Executive Report Studio</span>
                                </div>
                                <h2 class="m-0 mb-2 font-display text-2xl md:text-3xl font-bold text-hp-text">
                                    Ask What Data You Need, AI Delivers
                                </h2>
                                <p class="m-0 text-sm leading-relaxed text-hp-text-muted">
                                    Query park operations, revenue, visitor trends, and amenity performance in plain English. Get instant calculated metrics, structured breakdown tables, and strategic recommendations tailored for executive decision-making.
                                </p>
                            </div>
                            <div class="flex items-center gap-3 shrink-0">
                                <div class="rounded-2xl border border-glass-border bg-glass p-4 text-center shadow-sm backdrop-blur-md">
                                    <span class="block text-2xl font-bold text-emerald-600 dark:text-emerald-400">Live</span>
                                    <span class="text-[0.7rem] uppercase tracking-wider text-hp-text-muted">Data Connected</span>
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- AI Quick Analytical Presets --}}
                    <div class="mb-6">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="m-0 text-sm font-bold uppercase tracking-wider text-hp-text-muted">Quick Analytical Audits</h3>
                            <span class="text-xs text-hp-text-muted">Click any preset to generate instantly</span>
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                            <button type="button" class="ai-preset-card group flex flex-col items-start rounded-2xl border border-glass-border bg-glass p-4 text-left shadow-sm cursor-pointer transition-all hover:border-emerald-500/40 hover:bg-glass-hover" data-ai-prompt="Analyze our total revenue performance, collected sales, outstanding balances, and average spend per reservation.">
                                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 group-hover:scale-110 transition-transform">
                                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                                <h4 class="m-0 mb-1 text-sm font-bold text-hp-text">Revenue & Financials</h4>
                                <p class="m-0 text-xs text-hp-text-muted leading-tight">Sales, unpaid dues & spending patterns</p>
                            </button>

                            <button type="button" class="ai-preset-card group flex flex-col items-start rounded-2xl border border-glass-border bg-glass p-4 text-left shadow-sm cursor-pointer transition-all hover:border-emerald-500/40 hover:bg-glass-hover" data-ai-prompt="What are our peak booking days, highest traffic months, and weekly visitor distribution trends?">
                                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 group-hover:scale-110 transition-transform">
                                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                                </div>
                                <h4 class="m-0 mb-1 text-sm font-bold text-hp-text">Peak Days & Forecast</h4>
                                <p class="m-0 text-xs text-hp-text-muted leading-tight">Weekend surges & seasonal demand</p>
                            </button>

                            <button type="button" class="ai-preset-card group flex flex-col items-start rounded-2xl border border-glass-border bg-glass p-4 text-left shadow-sm cursor-pointer transition-all hover:border-emerald-500/40 hover:bg-glass-hover" data-ai-prompt="Which amenities generate the most revenue vs the most bookings, and which are underutilized?">
                                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400 group-hover:scale-110 transition-transform">
                                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                </div>
                                <h4 class="m-0 mb-1 text-sm font-bold text-hp-text">Amenity Utilization</h4>
                                <p class="m-0 text-xs text-hp-text-muted leading-tight">Profitable vs underused attractions</p>
                            </button>

                            <button type="button" class="ai-preset-card group flex flex-col items-start rounded-2xl border border-glass-border bg-glass p-4 text-left shadow-sm cursor-pointer transition-all hover:border-emerald-500/40 hover:bg-glass-hover" data-ai-prompt="Break down guest volumes, average party sizes, and online booking vs on-site walk-in distribution.">
                                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 group-hover:scale-110 transition-transform">
                                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                </div>
                                <h4 class="m-0 mb-1 text-sm font-bold text-hp-text">Guests & Channels</h4>
                                <p class="m-0 text-xs text-hp-text-muted leading-tight">Party sizes, online vs walk-in splits</p>
                            </button>

                            <button type="button" class="ai-preset-card group flex flex-col items-start rounded-2xl border border-glass-border bg-glass p-4 text-left shadow-sm cursor-pointer transition-all hover:border-emerald-500/40 hover:bg-glass-hover" data-ai-prompt="Provide strategic business recommendations to maximize park revenue and boost weekday booking rates.">
                                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-teal-500/10 text-teal-600 dark:text-teal-400 group-hover:scale-110 transition-transform">
                                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                                </div>
                                <h4 class="m-0 mb-1 text-sm font-bold text-hp-text">Growth Strategies</h4>
                                <p class="m-0 text-xs text-hp-text-muted leading-tight">Actionable ideas to boost revenue</p>
                            </button>
                        </div>
                    </div>

                    {{-- AI Custom Natural-Language Query Box --}}
                    <section class="mb-6 rounded-3xl border border-glass-border bg-glass p-6 shadow-glass">
                        <form id="aiReportForm" class="flex flex-col gap-4">
                            <div class="flex items-center justify-between">
                                <label for="aiQueryInput" class="text-sm font-bold text-hp-text flex items-center gap-2">
                                    <svg class="h-4 w-4 text-emerald-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                                    Custom Report Query
                                </label>
                                <span class="text-xs text-hp-text-muted">Type any question or scenario you want analyzed</span>
                            </div>

                            <div class="relative">
                                <textarea id="aiQueryInput" rows="3" class="w-full rounded-2xl border border-glass-border bg-glass-hover/60 p-4 text-sm text-hp-text placeholder-hp-text-muted/60 outline-none transition-all focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 resize-none" placeholder="e.g. 'Compare revenue between online and walk-in bookings for the last 30 days', 'What is our most profitable amenity and what should we price it at?', 'Summarize our cancellations and suggest ways to reduce them'"></textarea>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-hp-text-muted">
                                    <span class="font-semibold">Quick Suggestions:</span>
                                    <button type="button" class="ai-suggest-btn rounded-full border border-glass-border bg-glass px-2.5 py-1 transition-all hover:bg-emerald-500/10 hover:text-emerald-600 hover:border-emerald-500/30 cursor-pointer" data-fill="Compare online booking revenue vs on-site walk-in revenue and show key metrics.">Online vs Walk-in</button>
                                    <button type="button" class="ai-suggest-btn rounded-full border border-glass-border bg-glass px-2.5 py-1 transition-all hover:bg-emerald-500/10 hover:text-emerald-600 hover:border-emerald-500/30 cursor-pointer" data-fill="Analyze our cancellation rates, pending bookings, and potential revenue loss.">Cancellation Audit</button>
                                    <button type="button" class="ai-suggest-btn rounded-full border border-glass-border bg-glass px-2.5 py-1 transition-all hover:bg-emerald-500/10 hover:text-emerald-600 hover:border-emerald-500/30 cursor-pointer" data-fill="Give me a comprehensive executive summary of this month's park performance and visitor trends.">Monthly Executive Summary</button>
                                </div>

                                <div class="flex items-center gap-3">
                                    <button type="button" id="aiClearBtn" class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-glass-border px-4 py-2.5 text-xs font-semibold text-hp-text-muted transition-all hover:bg-glass-hover">
                                        Clear
                                    </button>
                                    <button type="submit" id="aiSubmitBtn" class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-emerald-600/20 transition-all hover:bg-emerald-700 active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed">
                                        <svg id="aiSubmitIcon" class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                        <span id="aiSubmitText">Generate AI Analysis</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </section>

                    {{-- AI Report Output Container --}}
                    <div id="aiReportOutputContainer">
                        {{-- Initial Placeholder State --}}
                        <div id="aiEmptyState" class="flex flex-col items-center justify-center rounded-3xl border border-dashed border-glass-border bg-glass/40 py-16 px-6 text-center shadow-sm">
                            <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 animate-pulse-glow">
                                <svg class="h-8 w-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            </div>
                            <h3 class="m-0 mb-2 font-display text-xl font-bold text-hp-text">Ready to Generate Your Custom AI Report</h3>
                            <p class="m-0 max-w-md text-sm text-hp-text-muted">
                                Select one of the quick analytical audit presets above or type a specific question about revenue, amenities, or guest bookings.
                            </p>
                        </div>

                        {{-- Loading State --}}
                        <div id="aiLoadingState" class="hidden flex flex-col items-center justify-center rounded-3xl border border-glass-border bg-glass py-20 px-6 text-center shadow-glass">
                            <div class="relative mb-6">
                                <div class="h-16 w-16 rounded-full border-4 border-emerald-500/20 border-t-emerald-600 animate-spin"></div>
                                <div class="absolute inset-0 flex items-center justify-center">
                                    <svg class="h-6 w-6 text-emerald-600 animate-pulse" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                </div>
                            </div>
                            <h3 class="m-0 mb-2 font-display text-lg font-bold text-hp-text" id="aiLoadingText">Analyzing Real-time Park Database...</h3>
                            <p class="m-0 text-xs text-hp-text-muted">Mining reservations, computing financial KPIs, and structuring findings</p>
                        </div>

                        {{-- Generated Report Container (Populated dynamically via JS) --}}
                        <div id="aiReportResults" class="hidden flex flex-col gap-6"></div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- DATE & SESSION FILTER MODAL                                  --}}
    {{-- ============================================================ --}}
    <div
        id="dateFilterModal"
        class="hidden fixed inset-0 z-[2000] items-center justify-center p-4 bg-black/60 backdrop-blur-xs transition-opacity"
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
                        <button type="button" id="presetAllTimeBtn" class="px-2 py-0.5 rounded-md border border-gray-200 dark:border-neutral-800 bg-gray-50 dark:bg-neutral-900/40 text-[11px] font-semibold text-gray-600 dark:text-neutral-400 hover:border-emerald-500 hover:text-emerald-600 dark:hover:text-emerald-400 cursor-pointer transition-all">
                            All Time
                        </button>
                    </div>
                </div>

                {{-- Subtle Divider --}}
                <div class="border-t border-gray-200 dark:border-neutral-800 pt-3">
                    {{-- Operating Session (small compact dropdown, out of the highlight) --}}
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <label for="modalSessionSelect" class="block font-semibold text-gray-900 dark:text-neutral-100 text-[11px]">Operating Session</label>
                            <p class="m-0 text-[10px] text-gray-500 dark:text-neutral-400">Filter reservations by operating hours</p>
                        </div>
                        <div class="relative min-w-[190px]">
                            <select
                                id="modalSessionSelect"
                                class="h-8 w-full appearance-none rounded-lg border border-gray-200 dark:border-neutral-800 bg-gray-50 dark:bg-neutral-900/60 pl-2.5 pr-7 text-xs text-gray-900 dark:text-neutral-100 outline-none focus:border-emerald-500 cursor-pointer transition-colors"
                            >
                                <option value="">All Sessions (24 hrs)</option>
                                <option value="daytime">Daytime ({{ $daytimeHoursFormatted ?? '8:00 AM – 5:00 PM' }})</option>
                                <option value="overnight">Overnight ({{ $overnightHoursFormatted ?? '6:00 PM – 8:00 AM' }})</option>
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

    {{-- ============================================================ --}}
    {{-- DETAILED RESERVATION LEDGER MODAL (100 DATA PER PAGE)        --}}
    {{-- ============================================================ --}}
    <div id="adminLedgerModal" class="fixed inset-0 z-[1000] hidden items-center justify-center p-3 sm:p-6 print:hidden" role="dialog" aria-modal="true" aria-labelledby="adminLedgerModalTitle">
        {{-- Backdrop --}}
        <div class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" data-close-admin-ledger-modal="true"></div>

        {{-- Dialog Box --}}
        <div class="relative flex flex-col w-full max-w-6xl max-h-[92vh] bg-white dark:bg-[#161a17] border border-glass-border rounded-2xl shadow-2xl overflow-hidden z-10 animate-in fade-in zoom-in-95 duration-150">
            {{-- Modal Header --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800 bg-gray-50/75 dark:bg-[#121513]">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-700 dark:text-emerald-400">
                        <i class="bi bi-journal-text text-xl"></i>
                    </div>
                    <div>
                        <h2 id="adminLedgerModalTitle" class="m-0 text-base sm:text-lg font-display font-bold text-hp-text">Detailed Reservation Ledger</h2>
                        <p id="adminLedgerModalSubtitle" class="m-0 text-xs text-hp-text-muted">Standard Report Operations • 100 records per page</p>
                    </div>
                </div>
                <button type="button" id="closeAdminLedgerModalBtn" class="rounded-xl p-2 text-hp-text-muted hover:bg-black/5 dark:hover:bg-white/10 hover:text-hp-text transition-colors cursor-pointer" title="Close modal (Esc)">
                    <i class="bi bi-x-lg text-sm"></i>
                </button>
            </div>

            {{-- Filter & Search Toolbar inside Modal --}}
            <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-gray-100 dark:border-gray-800/80 bg-white dark:bg-[#161a17]">
                <div class="relative w-full sm:w-80">
                    <i class="bi bi-search absolute left-3 top-2.5 text-xs text-hp-text-muted"></i>
                    <input type="text" id="adminLedgerSearchInput" placeholder="Search booker, amenity, ID, status..." class="w-full rounded-xl border border-glass-border bg-gray-50 dark:bg-[#121513] pl-8 pr-3 py-2 text-xs text-hp-text outline-none focus:border-[#1c5c3c] focus:ring-1 focus:ring-[#1c5c3c]">
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <span id="adminLedgerCounterLabel" class="font-semibold text-hp-text-muted">Showing 0 of 0 reservations</span>
                    <span class="inline-flex items-center gap-1 rounded-md bg-emerald-500/10 dark:bg-emerald-500/20 px-2 py-1 text-[0.7rem] font-bold text-emerald-700 dark:text-emerald-400" id="adminLedgerTotalAmountBadge">
                        Total: ₱0.00
                    </span>
                </div>
            </div>

            {{-- Modal Body: Scrollable Table --}}
            <div class="overflow-y-auto flex-1 p-0">
                <table class="w-full text-left text-xs border-collapse" id="reservationsTable">
                    <thead class="bg-gray-50 dark:bg-[#121513] text-gray-500 dark:text-gray-400 uppercase text-[0.68rem] font-bold sticky top-0 z-10 border-b border-gray-200 dark:border-gray-800">
                        <tr>
                            <th class="px-5 py-3">Booker & ID</th>
                            <th class="px-4 py-3">Amenity</th>
                            <th class="px-4 py-3">Check-in Date</th>
                            <th class="px-4 py-3">Session</th>
                            <th class="px-3 py-3 text-center">Guests</th>
                            <th class="px-5 py-3 text-right">Amount</th>
                            <th class="px-5 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody id="adminLedgerTableBody" class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($reservations as $r)
                            @php
                                $amenitiesStr = $r->reservationAmenities->pluck('amenity.amenities_name')->filter()->join(', ') ?: 'None';
                                $effectiveCheckIn = $r->check_in ?? $r->reservation_date;
                                $checkInStr = $effectiveCheckIn ? \Illuminate\Support\Carbon::parse($effectiveCheckIn)->timezone(config('app.timezone', 'Asia/Manila'))->format('Y-m-d') : '';

                                $slot = strtolower((string) ($r->start_slot ?? ''));
                                if (str_contains($slot, 'day') || str_contains($slot, 'morning') || str_contains($slot, 'afternoon')) {
                                    $resSession = 'daytime';
                                } elseif (str_contains($slot, 'night') || str_contains($slot, 'overnight')) {
                                    $resSession = 'overnight';
                                } else {
                                    $checkInTime = $r->check_in ? \Illuminate\Support\Carbon::parse($r->check_in)->timezone(config('app.timezone', 'Asia/Manila')) : null;
                                    if ($checkInTime) {
                                        $hour = (int) $checkInTime->format('G');
                                        $resSession = ($hour >= 6 && $hour < 18) ? 'daytime' : 'overnight';
                                    } else {
                                        $resSession = 'daytime';
                                    }
                                }
                            @endphp
                            <tr class="admin-ledger-row hover:bg-black/[0.02] dark:hover:bg-white/[0.02] transition-colors"
                                data-amenity="{{ strtolower($amenitiesStr) }}"
                                data-status="{{ strtolower($r->status) }}"
                                data-checkin="{{ $checkInStr }}"
                                data-session="{{ $resSession }}"
                                data-amount="{{ (float) $r->amount_paid }}"
                                data-search="{{ strtolower($r->booker_name . ' ' . $amenitiesStr . ' ' . $r->status . ' ' . $checkInStr . ' ' . $r->number_of_guests . ' ' . $r->amount_paid . ' res#' . $r->id . ' #' . $r->id . ' ' . $resSession) }}">
                                <td class="px-5 py-3 whitespace-nowrap font-medium text-hp-text">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold">{{ $r->booker_name }}</span>
                                        <span class="rounded-md bg-black/5 dark:bg-white/10 px-1.5 py-0.5 text-[0.65rem] font-bold text-hp-text-muted">#{{ $r->id }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-hp-text-muted max-w-[220px] truncate" title="{{ $amenitiesStr }}">{{ $amenitiesStr }}</td>
                                <td class="mono-cell px-4 py-3 text-xs text-hp-text-muted whitespace-nowrap">{{ $effectiveCheckIn ? \Illuminate\Support\Carbon::parse($effectiveCheckIn)->timezone(config('app.timezone', 'Asia/Manila'))->format('M d, Y') : 'N/A' }}</td>
                                <td class="px-4 py-3 text-xs whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[0.68rem] font-semibold {{ $resSession === 'daytime' ? 'bg-amber-500/10 text-amber-700 dark:text-amber-300' : 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-300' }}">
                                        @if($resSession === 'daytime')
                                            <i class="bi bi-sun-fill text-[0.65rem] text-amber-500"></i>
                                            <span>Daytime</span>
                                        @else
                                            <i class="bi bi-moon-stars-fill text-[0.65rem] text-indigo-400"></i>
                                            <span>Overnight</span>
                                        @endif
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-xs text-center font-medium text-hp-text whitespace-nowrap">{{ $r->number_of_guests }}</td>
                                <td class="px-5 py-3 font-semibold text-hp-text text-right whitespace-nowrap">₱{{ number_format($r->amount_paid, 2) }}</td>
                                <td class="px-5 py-3 text-center whitespace-nowrap">
                                    <span class="status-pill status-pill--{{ strtolower(str_replace(' ', '-', $r->status)) }} rounded-full px-2.5 py-1 text-[0.7rem] font-bold">{{ $r->status }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr id="adminLedgerEmptyRow">
                                <td colspan="7" class="py-12 text-center text-sm text-hp-text-muted">No reservations found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Modal Footer: Pagination & Actions --}}
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 px-6 py-3 border-t border-gray-200 dark:border-gray-800 bg-gray-50/75 dark:bg-[#121513]">
                <div class="text-xs text-hp-text-muted" id="adminLedgerPaginationInfo">
                    Showing page 1 of 1 (100 items per page)
                </div>

                {{-- Pagination Controls --}}
                <div class="flex items-center gap-1" id="adminLedgerPaginationControls">
                    <button type="button" id="adminLedgerFirstPageBtn" class="px-2.5 py-1 rounded-lg border border-glass-border text-xs font-semibold hover:bg-glass-hover disabled:opacity-40 disabled:pointer-events-none transition-colors cursor-pointer" title="First Page">
                        <i class="bi bi-chevron-double-left"></i>
                    </button>
                    <button type="button" id="adminLedgerPrevPageBtn" class="px-2.5 py-1 rounded-lg border border-glass-border text-xs font-semibold hover:bg-glass-hover disabled:opacity-40 disabled:pointer-events-none transition-colors cursor-pointer" title="Previous Page">
                        <i class="bi bi-chevron-left"></i>
                    </button>
                    <div id="adminLedgerPageNumbers" class="flex items-center gap-1">
                        <!-- Rendered by JS -->
                    </div>
                    <button type="button" id="adminLedgerNextPageBtn" class="px-2.5 py-1 rounded-lg border border-glass-border text-xs font-semibold hover:bg-glass-hover disabled:opacity-40 disabled:pointer-events-none transition-colors cursor-pointer" title="Next Page">
                        <i class="bi bi-chevron-right"></i>
                    </button>
                    <button type="button" id="adminLedgerLastPageBtn" class="px-2.5 py-1 rounded-lg border border-glass-border text-xs font-semibold hover:bg-glass-hover disabled:opacity-40 disabled:pointer-events-none transition-colors cursor-pointer" title="Last Page">
                        <i class="bi bi-chevron-double-right"></i>
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" id="closeAdminLedgerModalBtnFooter" class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2 text-xs font-semibold text-hp-text hover:bg-black/5 dark:hover:bg-white/10 transition-colors cursor-pointer">
                        Close Ledger
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- STAFF COLLECTIONS & REMITTANCE BREAKDOWN MODAL               --}}
    {{-- ============================================================ --}}
    <div id="staffCollectionsModal" class="fixed inset-0 z-[1000] hidden items-center justify-center p-3 sm:p-6 print:hidden" role="dialog" aria-modal="true" aria-labelledby="staffCollectionsModalTitle">
        {{-- Backdrop --}}
        <div class="fixed inset-0 bg-black/60 backdrop-blur-sm transition-opacity" data-close-staff-collections-modal="true"></div>

        {{-- Dialog Box --}}
        <div class="relative flex flex-col w-full max-w-5xl max-h-[92vh] bg-white dark:bg-[#161a17] border border-glass-border rounded-2xl shadow-2xl overflow-hidden z-10 animate-in fade-in zoom-in-95 duration-150">
            {{-- Modal Header --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800 bg-gray-50/75 dark:bg-[#121513]">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-400">
                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                    <div>
                        <h2 id="staffCollectionsModalTitle" class="m-0 text-base sm:text-lg font-display font-bold text-hp-text flex items-center gap-2 flex-wrap">
                            <span>Staff Collections &amp; Remittance Breakdown</span>
                            <span class="rounded-full bg-amber-500/15 px-2.5 py-0.5 text-[0.68rem] font-bold text-amber-700 dark:text-amber-400">Cash Received by Staff</span>
                        </h2>
                        <p id="staffCollectionsModalSubtitle" class="m-0 text-xs text-hp-text-muted">On-site walk-ins, check-in balances, companions, and damage payments received by staff personnel</p>
                    </div>
                </div>
                <button type="button" id="closeStaffCollectionsModalBtn" class="rounded-xl p-2 text-hp-text-muted hover:bg-black/5 dark:hover:bg-white/10 hover:text-hp-text transition-colors cursor-pointer" title="Close modal (Esc)">
                    <i class="bi bi-x-lg text-sm"></i>
                </button>
            </div>

            {{-- Summary Toolbar inside Modal --}}
            <div class="px-6 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-gray-100 dark:border-gray-800/80 bg-white dark:bg-[#161a17]">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-hp-text-muted">Total Remitted:</span>
                    <span class="text-base font-bold text-amber-700 dark:text-amber-400" id="staffBreakdownTotalAmount">₱{{ number_format($thisMonthStaffCollections, 2) }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-hp-text-muted" id="staffTransactionCountLabel">0 payments in selected period</span>
                </div>
            </div>

            {{-- Modal Body: Fixed for 3 staff rows, scrollbar if 4+ --}}
            <div class="p-6">
                {{-- Scrollable Table of Staff Collections: max-h-[285px] perfectly displays 3 staff rows, scrollbar if 4+ --}}
                <div class="overflow-x-auto overflow-y-auto max-h-[285px] rounded-xl border border-glass-border shadow-sm">
                    <table class="w-full text-left text-xs border-collapse" id="staffCollectionsTable">
                        <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-[#121513] border-b border-glass-border uppercase tracking-wider text-hp-text-muted text-[0.7rem]">
                            <tr>
                                <th class="py-2.5 px-3 bg-gray-50 dark:bg-[#121513]">Staff Name</th>
                                <th class="py-2.5 px-3 bg-gray-50 dark:bg-[#121513]">Transactions Handled</th>
                                <th class="py-2.5 px-3 bg-gray-50 dark:bg-[#121513]">Recent Activity</th>
                                <th class="py-2.5 px-3 bg-gray-50 dark:bg-[#121513]">Total Money Received (Remittance)</th>
                                <th class="py-2.5 px-3 text-right bg-gray-50 dark:bg-[#121513]">Share of Remittance</th>
                            </tr>
                        </thead>
                        <tbody id="staffCollectionsTableBody" class="divide-y divide-glass-border/60">
                            <!-- Populated dynamically by JS based on date & session filter -->
                        </tbody>
                        <tfoot id="staffCollectionsTableFoot" class="sticky bottom-0 z-10 font-bold border-t border-glass-border text-hp-text bg-gray-50 dark:bg-[#121513]">
                            <!-- Populated dynamically by JS -->
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="flex items-center justify-end gap-3 px-6 py-3.5 border-t border-gray-200 dark:border-gray-800 bg-gray-50/75 dark:bg-[#121513]">
                <button type="button" id="closeStaffCollectionsModalBtnFooter" class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2 text-xs font-semibold text-hp-text hover:bg-black/5 dark:hover:bg-white/10 transition-colors cursor-pointer">
                    Close Breakdown
                </button>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- SPECIFIC STAFF PAYMENTS DETAIL MODAL                         --}}
    {{-- ============================================================ --}}
    <div id="staffPaymentsDetailModal" class="fixed inset-0 z-[1050] hidden items-center justify-center p-3 sm:p-6 print:hidden" role="dialog" aria-modal="true" aria-labelledby="staffPaymentsDetailModalTitle">
        {{-- Backdrop --}}
        <div class="fixed inset-0 bg-black/70 backdrop-blur-sm transition-opacity" data-close-staff-payments-detail-modal="true"></div>

        {{-- Dialog Box --}}
        <div class="relative flex flex-col w-full max-w-4xl max-h-[92vh] bg-white dark:bg-[#161a17] border border-glass-border rounded-2xl shadow-2xl overflow-hidden z-10 animate-in fade-in zoom-in-95 duration-150">
            {{-- Modal Header --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800 bg-gray-50/75 dark:bg-[#121513]">
                <div class="flex items-center gap-3">
                    <div id="staffPaymentsDetailAvatar" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-500/20 text-amber-700 dark:text-amber-300 font-bold text-sm">
                        ST
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h2 id="staffPaymentsDetailModalTitle" class="m-0 text-base sm:text-lg font-display font-bold text-hp-text">
                                Payments Handled by Staff
                            </h2>
                            <span id="staffPaymentsDetailBadge" class="rounded-full bg-emerald-500/15 px-2.5 py-0.5 text-[0.68rem] font-bold text-emerald-700 dark:text-emerald-400">
                                0 payments
                            </span>
                        </div>
                        <p id="staffPaymentsDetailSubtitle" class="m-0 text-xs text-hp-text-muted">
                            Complete breakdown of cash collections received during the selected period
                        </p>
                    </div>
                </div>
                <button type="button" id="closeStaffPaymentsDetailModalBtn" class="rounded-xl p-2 text-hp-text-muted hover:bg-black/5 dark:hover:bg-white/10 hover:text-hp-text transition-colors cursor-pointer" title="Close (Esc)">
                    <i class="bi bi-x-lg text-sm"></i>
                </button>
            </div>

            {{-- Summary & Search Toolbar --}}
            <div class="px-6 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-gray-100 dark:border-gray-800/80 bg-white dark:bg-[#161a17]">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-hp-text-muted">Total Collected:</span>
                    <span id="staffPaymentsDetailTotalAmount" class="text-base font-bold text-emerald-600 dark:text-emerald-400">₱0.00</span>
                    <span class="text-xs text-hp-text-muted" id="staffPaymentsPeriodLabel"></span>
                </div>
                {{-- Search Filter --}}
                <div class="relative w-full sm:w-64">
                    <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-hp-text-muted text-xs"></i>
                    <input type="text" id="staffPaymentsSearchInput" placeholder="Search res #, guest, or type..." class="w-full rounded-xl border border-glass-border bg-gray-50/80 dark:bg-[#121513] pl-8 pr-3 py-1.5 text-xs text-hp-text placeholder:text-hp-text-muted/60 focus:outline-none focus:ring-1 focus:ring-emerald-500 transition-all">
                </div>
            </div>

            {{-- Modal Body: Scrollable Table of Payments --}}
            <div class="p-6 overflow-y-auto flex-1 max-h-[calc(92vh-200px)]">
                <div class="overflow-x-auto rounded-xl border border-glass-border shadow-sm">
                    <table class="w-full text-left text-xs border-collapse" id="staffPaymentsDetailTable">
                        <thead class="sticky top-0 z-10 bg-gray-50 dark:bg-[#121513] border-b border-glass-border uppercase tracking-wider text-hp-text-muted text-[0.7rem]">
                            <tr>
                                <th class="py-2.5 px-3 bg-gray-50 dark:bg-[#121513]">Date &amp; Time</th>
                                <th class="py-2.5 px-3 bg-gray-50 dark:bg-[#121513]">Reservation / Guest</th>
                                <th class="py-2.5 px-3 bg-gray-50 dark:bg-[#121513]">Payment Category</th>
                                <th class="py-2.5 px-3 bg-gray-50 dark:bg-[#121513]">Details &amp; Remarks</th>
                                <th class="py-2.5 px-3 text-right bg-gray-50 dark:bg-[#121513]">Amount Received</th>
                            </tr>
                        </thead>
                        <tbody id="staffPaymentsDetailTableBody" class="divide-y divide-glass-border/60">
                            <!-- Populated dynamically by JS -->
                        </tbody>
                        <tfoot id="staffPaymentsDetailTableFoot" class="sticky bottom-0 z-10 font-bold border-t border-glass-border text-hp-text bg-gray-50 dark:bg-[#121513]">
                            <!-- Populated dynamically by JS -->
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div class="flex items-center justify-between gap-3 px-6 py-3.5 border-t border-gray-200 dark:border-gray-800 bg-gray-50/75 dark:bg-[#121513]">
                <button type="button" id="backToStaffCollectionsBtn" class="flex items-center gap-1.5 rounded-xl border border-gray-300 dark:border-gray-700 px-3.5 py-2 text-xs font-semibold text-hp-text hover:bg-black/5 dark:hover:bg-white/10 transition-colors cursor-pointer">
                    <i class="bi bi-arrow-left"></i>
                    <span>Back to Remittance Summary</span>
                </button>
                <button type="button" id="closeStaffPaymentsDetailModalBtnFooter" class="rounded-xl border border-gray-300 dark:border-gray-700 px-4 py-2 text-xs font-semibold text-hp-text hover:bg-black/5 dark:hover:bg-white/10 transition-colors cursor-pointer">
                    Close
                </button>
            </div>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- KPI BREAKDOWN MODAL (Reservations / Guests / Revenue)        --}}
    {{-- ============================================================ --}}
    <div id="kpiBreakdownModal" class="fixed inset-0 z-[1000] hidden items-center justify-center p-3 sm:p-6 print:hidden" role="dialog" aria-modal="true" aria-labelledby="kpiBreakdownModalTitle">
        <div class="fixed inset-0 bg-black/60 transition-opacity" data-close-kpi-breakdown-modal="true"></div>

        <div class="relative z-10 flex w-full max-w-4xl max-h-[88vh] flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl dark:border-white/10 dark:bg-neutral-900">
            {{-- Header --}}
            <div class="flex shrink-0 items-center justify-between gap-3 border-b border-slate-200 px-5 py-3.5 dark:border-white/10">
                <div class="flex items-center gap-3 min-w-0">
                    <div id="kpiBreakdownIcon" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#e7f3ec] text-[#1c5c3c] dark:bg-[#1e2220] dark:text-[#6ab88c]">
                        <i class="bi bi-calendar-check text-base"></i>
                    </div>
                    <div class="min-w-0">
                        <h2 id="kpiBreakdownModalTitle" class="m-0 text-base font-semibold text-slate-900 dark:text-white truncate">Breakdown</h2>
                        <p id="kpiBreakdownModalSubtitle" class="m-0 mt-0.5 text-xs text-slate-500 dark:text-slate-400 truncate">Filtered ledger records</p>
                    </div>
                </div>
                <button type="button" id="closeKpiBreakdownModalBtn" class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-white/10 dark:hover:text-slate-200" aria-label="Close modal">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            {{-- Summary Strip + Search --}}
            <div class="flex shrink-0 flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-200 bg-slate-50/70 px-5 py-3 dark:border-white/10 dark:bg-white/[0.02]">
                <div id="kpiBreakdownStats" class="flex flex-wrap items-center gap-4 text-xs">
                    {{-- Populated by JS --}}
                </div>
                <div class="relative w-full sm:w-64">
                    <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" id="kpiBreakdownSearchInput" placeholder="Search ID, guest, amenity..." class="h-8 w-full rounded-lg border border-slate-300 bg-white pl-8 pr-3 text-xs text-slate-900 placeholder:text-slate-400 focus:border-[#1c5c3c] focus:outline-none dark:border-white/15 dark:bg-neutral-800 dark:text-white">
                </div>
            </div>

            {{-- Table Body --}}
            <div class="flex-1 overflow-y-auto px-5 py-4">
                <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-white/10">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead id="kpiBreakdownTableHead" class="sticky top-0 z-10 border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:border-white/10 dark:bg-neutral-800 dark:text-slate-400">
                        </thead>
                        <tbody id="kpiBreakdownTableBody" class="divide-y divide-slate-100 bg-white dark:divide-white/10 dark:bg-transparent">
                        </tbody>
                        <tfoot id="kpiBreakdownTableFoot" class="sticky bottom-0 z-10 border-t border-slate-200 bg-slate-50 font-semibold text-slate-800 dark:border-white/10 dark:bg-neutral-800 dark:text-white">
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Footer --}}
            <div class="flex shrink-0 items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-5 py-3 dark:border-white/10 dark:bg-white/[0.03]">
                <span id="kpiBreakdownFooterCount" class="text-xs text-slate-500 dark:text-slate-400">0 records</span>
                <button type="button" id="closeKpiBreakdownModalBtnFooter" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10">
                    Close
                </button>
            </div>
        </div>
    </div>

    <script data-spa-data>
        window.reportData = {!! json_encode($reportData ?? []) !!};
    </script>
    {{-- Admin AI Intelligence Chatbot --}}
    <x-admin_chatbot />
</body>
</html>
