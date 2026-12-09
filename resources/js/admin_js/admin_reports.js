import Chart from 'chart.js/auto';
import * as XLSX from 'xlsx';

if (typeof window !== 'undefined') {
    window.Chart = Chart;
    window.XLSX = XLSX;
}

window.AppPage = window.AppPage || {};
window.AppPage['admin_reports'] = function () {
    const data = window.reportData || {};
    const rawRows = data.rawRows || [];
    const allAmenities = data.allAmenities || [];
    const reservationsList = data.reservations || [];

    const printButton = document.getElementById('printReportsButton');
    const exportCsvBtn = document.getElementById('exportCsvBtn');
    const amenityFilter = document.getElementById('amenityFilter');
    const statusFilter = document.getElementById('statusFilter');
    const reservationsTable = document.getElementById('reservationsTable');
    const printReservationsTable = document.getElementById('printReservationsTable');
    const activeFilterText = document.getElementById('activeFilterText');
    const resetFiltersBtn = document.getElementById('resetFiltersBtn');
    const includeLedgerInPrintCheckbox = document.getElementById('includeLedgerInPrintCheckbox');

    // Admin Ledger Modal & Pagination State (100 items per page)
    const LEDGER_PAGE_SIZE = 100;
    let ledgerCurrentPage = 1;
    let ledgerSearchQuery = '';

    const openAdminLedgerModalBtn = document.getElementById('openAdminLedgerModalBtn');
    const openAdminLedgerModalBtnHeader = document.getElementById('openAdminLedgerModalBtnHeader');
    const closeAdminLedgerModalBtn = document.getElementById('closeAdminLedgerModalBtn');
    const closeAdminLedgerModalBtnFooter = document.getElementById('closeAdminLedgerModalBtnFooter');
    const adminLedgerModal = document.getElementById('adminLedgerModal');
    const adminLedgerSearchInput = document.getElementById('adminLedgerSearchInput');

    // Staff Collections Breakdown Modal Elements
    const openStaffCollectionsModalBtn = document.getElementById('openStaffCollectionsModalBtn');
    const closeStaffCollectionsModalBtn = document.getElementById('closeStaffCollectionsModalBtn');
    const closeStaffCollectionsModalBtnFooter = document.getElementById('closeStaffCollectionsModalBtnFooter');
    const staffCollectionsModal = document.getElementById('staffCollectionsModal');
    const kpiStaffCollectionsCard = document.getElementById('kpiStaffCollectionsCard');

    // Specific Staff Payments Detail Modal Elements
    const staffPaymentsDetailModal = document.getElementById('staffPaymentsDetailModal');
    const closeStaffPaymentsDetailModalBtn = document.getElementById('closeStaffPaymentsDetailModalBtn');
    const closeStaffPaymentsDetailModalBtnFooter = document.getElementById('closeStaffPaymentsDetailModalBtnFooter');
    const backToStaffCollectionsBtn = document.getElementById('backToStaffCollectionsBtn');
    const staffPaymentsDetailModalTitle = document.getElementById('staffPaymentsDetailModalTitle');
    const staffPaymentsDetailBadge = document.getElementById('staffPaymentsDetailBadge');
    const staffPaymentsDetailAvatar = document.getElementById('staffPaymentsDetailAvatar');
    const staffPaymentsDetailTotalAmount = document.getElementById('staffPaymentsDetailTotalAmount');
    const staffPaymentsSearchInput = document.getElementById('staffPaymentsSearchInput');

    // Date & Session Modal Trigger & Elements
    const openModalBtn = document.getElementById('openDateFilterModalBtn');
    const closeModalBtn = document.getElementById('closeDateFilterModalBtn');
    const cancelModalBtn = document.getElementById('modalCancelFilterBtn');
    const applyModalBtn = document.getElementById('modalApplyFilterBtn');
    const resetModalBtn = document.getElementById('modalResetFilterBtn');
    const dateFilterModal = document.getElementById('dateFilterModal');
    const dateFilterBtnLabel = document.getElementById('dateFilterBtnLabel');
    const dateFilterActiveDot = document.getElementById('dateFilterActiveDot');

    // Inside Modal
    const modalStartDateInput = document.getElementById('modalStartDateInput');
    const modalEndDateInput = document.getElementById('modalEndDateInput');
    const modalSessionSelect = document.getElementById('modalSessionSelect');
    const presetTodayBtn = document.getElementById('presetTodayBtn');
    const presetYesterdayBtn = document.getElementById('presetYesterdayBtn');
    const presetThisWeekBtn = document.getElementById('presetThisWeekBtn');
    const presetThisMonthBtn = document.getElementById('presetThisMonthBtn');
    const presetLastMonthBtn = document.getElementById('presetLastMonthBtn');
    const presetAllTimeBtn = document.getElementById('presetAllTimeBtn');

    const isoDate = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

    // Standard Report section default: This Month, 24 hrs session
    const currentNow = new Date();
    const defaultThisMonthStart = new Date(currentNow.getFullYear(), currentNow.getMonth(), 1);
    const defaultThisMonthEnd = new Date(currentNow.getFullYear(), currentNow.getMonth() + 1, 0);

    const defaultStartDate = isoDate(defaultThisMonthStart);
    const defaultEndDate = isoDate(defaultThisMonthEnd);

    // Applied Date & Session State (Default: This Month, 24 hrs session)
    let appliedStartDate = defaultStartDate;
    let appliedEndDate = defaultEndDate;
    let appliedSession = ''; // 24 hrs session (all sessions)

    // =========================================================
    // DAILY AMENITY & ROOM OCCUPANCY MONITORING MATRIX ENGINE
    // =========================================================
    const matrixTableBody = document.getElementById('matrixTableBody');
    const matrixTableFoot = document.getElementById('matrixTableFoot');
    const matrixAmenitySubHeaderRow = document.getElementById('matrixAmenitySubHeaderRow');
    const matrixSuperHeaderAmenity = document.getElementById('matrixSuperHeaderAmenity');
    const matrixDateFromInput = document.getElementById('matrixDateFrom');
    const matrixDateToInput = document.getElementById('matrixDateTo');
    const matrixApplyDateBtn = document.getElementById('matrixApplyDateBtn');
    const matrixPresetBtns = document.querySelectorAll('.matrix-tab-item[data-matrix-preset]');
    const matrixAmenityCheckboxes = document.querySelectorAll('.matrix-amenity-checkbox');
    const matrixToggleAllCheckbox = document.getElementById('matrixToggleAllCheckbox');
    const matrixCategoryCheckboxes = document.querySelectorAll('.matrix-category-cb');
    const matrixSelectAllBtn = document.getElementById('matrixSelectAllAmenitiesBtn');
    const matrixClearAllBtn = document.getElementById('matrixClearAllAmenitiesBtn');
    const exportMatrixExcelBtn = document.getElementById('exportMatrixExcelBtn');
    const exportMatrixCsvBtn = document.getElementById('exportMatrixCsvBtn');
    const printMatrixPdfBtn = document.getElementById('printMatrixPdfBtn');
    const matrixSheetMonthTabs = document.getElementById('matrixSheetMonthTabs');
    const matrixSubtitlePeriod = document.getElementById('matrixSubtitlePeriod');
    const matrixTotalRoomsLabel = document.getElementById('matrixTotalRoomsLabel');
    const matrixActiveMonthLabel = document.getElementById('matrixActiveMonthLabel');
    const matrixActiveMonthBanner = document.getElementById('matrixActiveMonthBanner');
    const matrixActiveDateRangePill = document.getElementById('matrixActiveDateRangePill');
    const subTabRoomsMatrix = document.getElementById('subTabRoomsMatrix');
    const subTabGuestsMatrix = document.getElementById('subTabGuestsMatrix');
    const matrixRoomsContainer = document.getElementById('matrixRoomsContainer');
    const matrixGuestsContainer = document.getElementById('matrixGuestsContainer');
    const matrixRoomsControlsRow = document.getElementById('matrixRoomsControlsRow');
    const matrixGuestsTableBody = document.getElementById('matrixGuestsTableBody');
    const matrixGuestsTableFoot = document.getElementById('matrixGuestsTableFoot');
    const matrixCurrentViewLabel = document.getElementById('matrixCurrentViewLabel');

    let currentMatrixView = sessionStorage.getItem('admin_reports_matrix_subview') || 'rooms'; // 'rooms' or 'guests'

    // Selected amenities state (defaults to all)
    let selectedAmenityIds = new Set(allAmenities.map(a => String(a.id)));

    // Date range helper for Month calculations
    const getMonthRange = (year, monthIndex) => {
        const start = new Date(year, monthIndex, 1);
        const end = new Date(year, monthIndex + 1, 0);
        return { start: isoDate(start), end: isoDate(end) };
    };

    const now = new Date();
    const defaultMonthRange = getMonthRange(now.getFullYear(), now.getMonth());
    let currentMatrixStartDate = sessionStorage.getItem('admin_reports_matrix_start_date') || defaultMonthRange.start;
    let currentMatrixEndDate = sessionStorage.getItem('admin_reports_matrix_end_date') || defaultMonthRange.end;

    if (matrixDateFromInput) matrixDateFromInput.value = currentMatrixStartDate;
    if (matrixDateToInput) matrixDateToInput.value = currentMatrixEndDate;

    const getDatesInRange = (startDateStr, endDateStr) => {
        const dates = [];
        if (!startDateStr || !endDateStr) return dates;
        const curr = new Date(startDateStr + 'T00:00:00');
        const end = new Date(endDateStr + 'T00:00:00');

        let count = 0;
        while (curr <= end && count <= 366) {
            dates.push(isoDate(curr));
            curr.setDate(curr.getDate() + 1);
            count++;
        }
        return dates;
    };

    const computeMatrixData = (dateList, activeAmenityIds) => {
        const amenityIdList = Array.from(activeAmenityIds);
        const dayNames = ['SUNDAY', 'MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY', 'SATURDAY'];

        const rows = [];
        const columnTotals = {};
        amenityIdList.forEach(id => columnTotals[id] = 0);
        let grandTotalCheckIn = 0;
        let grandTotalOvernight = 0;
        let grandTotalRoomsOccupied = 0;
        const seenOvernightResIds = new Set();

        dateList.forEach(dateStr => {
            const dateObj = new Date(dateStr + 'T00:00:00');
            const dayNum = dateObj.getDate();
            const dayName = dayNames[dateObj.getDay()];

            const amenityGuestsMap = {};
            const amenityDetailsMap = {};
            const amenityCellEntriesMap = {};
            amenityIdList.forEach(id => {
                amenityGuestsMap[id] = 0;
                amenityDetailsMap[id] = [];
                amenityCellEntriesMap[id] = [];
            });

            let dayGuestsCheckIn = 0;
            let dayGuestsOvernight = 0;

            reservationsList.forEach(r => {
                // Strictly include actual stays that have Checked In, Checked Out, or Completed
                // Do NOT include Pending, Confirmed, Cancelled, or No Show
                const statusNormalized = String(r.status || '').trim().toLowerCase();
                const isExcluded = statusNormalized === 'pending' ||
                    statusNormalized === 'confirmed' ||
                    statusNormalized === 'cancelled' ||
                    statusNormalized === 'cancel' ||
                    statusNormalized === 'no show' ||
                    statusNormalized === 'no_show';
                const isEligibleStay = statusNormalized === 'checked in' ||
                    statusNormalized === 'checked-in' ||
                    statusNormalized === 'checked out' ||
                    statusNormalized === 'checked-out' ||
                    statusNormalized === 'checkedout' ||
                    statusNormalized === 'completed' ||
                    (Boolean(r.check_in) && !isExcluded);
                if (isExcluded || !isEligibleStay) return;

                const resCheckIn = r.check_in ? String(r.check_in).slice(0, 10) : null;
                const resEnd = r.end_date ? String(r.end_date).slice(0, 10) : null;
                const totalDays = Number(r.total_days) || 1;
                const guests = Number(r.guests) || 0;

                if (!resCheckIn) return;

                let isOccupiedOnThisDate = false;

                // Multi-day stay rule: covers from resCheckIn to resEnd inclusive
                if (resEnd && resEnd > resCheckIn && totalDays > 1) {
                    if (dateStr >= resCheckIn && dateStr <= resEnd) {
                        isOccupiedOnThisDate = true;
                    }
                } else {
                    // Single-day or overnight checkout next morning rule: only counts on check-in day
                    if (dateStr === resCheckIn) {
                        isOccupiedOnThisDate = true;
                    }
                }

                if (isOccupiedOnThisDate) {
                    // Determine whether the guest actually stayed overnight on THIS specific dateStr:
                    // - If already checked out on dateStr before 6 PM (18:00), they did not stay overnight on dateStr.
                    // - For multi-day stays (resEnd > resCheckIn): nights before resEnd are overnight; resEnd itself is overnight ONLY if end_slot is Nighttime.
                    // - For single-day stays: overnight if is_overnight / reservation_type === 'overnight'.
                    const checkedOutBeforeNightOnDate = Boolean(r.check_out_date)
                        && String(r.check_out_date).slice(0, 10) === dateStr
                        && r.check_out_hour !== null
                        && r.check_out_hour !== undefined
                        && Number(r.check_out_hour) < 18;
                    const endSlotLower = String(r.end_slot || '').toLowerCase();
                    const endsWithNighttime = endSlotLower.includes('night');
                    let isOvernightOnThisDate = false;
                    if (!checkedOutBeforeNightOnDate) {
                        if (resEnd && resEnd > resCheckIn && totalDays > 1) {
                            isOvernightOnThisDate = (dateStr < resEnd) || (dateStr === resEnd && endsWithNighttime);
                        } else {
                            isOvernightOnThisDate = Boolean(r.is_overnight) || r.reservation_type === 'overnight';
                        }
                    }

                    if (r.amenities && r.amenities.length > 0) {
                        const reservationAmenityGuests = {};
                        const usesAssignedGuests = Boolean(r.has_assigned_amenities);
                        const uniqueAmenityIds = [];
                        const seenForDist = new Set();

                        r.amenities.forEach(ra => {
                            const aId = String(ra.amenity_id);
                            if (seenForDist.has(aId)) return;
                            seenForDist.add(aId);
                            uniqueAmenityIds.push(aId);
                        });

                        const effectiveUnits = Math.max(1, uniqueAmenityIds.length);

                        if (usesAssignedGuests) {
                            // Use exact guest count assigned to each amenity in reservation_guests
                            r.amenities.forEach(ra => {
                                const aId = String(ra.amenity_id);
                                if (!(aId in reservationAmenityGuests)) {
                                    reservationAmenityGuests[aId] = Number(ra.assigned_guests) || 0;
                                }
                            });
                        } else {
                            // Fallback for legacy records without per-amenity guest assignments: distribute evenly
                            const totalUnits = r.amenities.reduce((sum, ra) => sum + Math.max(1, Number(ra.quantity) || 1), 0);
                            const distUnits = Math.max(1, totalUnits);
                            const basePerUnit = Math.floor(guests / distUnits);
                            let remainder = guests % distUnits;

                            r.amenities.forEach(ra => {
                                const aId = String(ra.amenity_id);
                                const qty = Math.max(1, Number(ra.quantity) || 1);
                                let assigned = basePerUnit * qty;
                                for (let u = 0; u < qty; u++) {
                                    if (remainder > 0) {
                                        assigned += 1;
                                        remainder -= 1;
                                    }
                                }
                                reservationAmenityGuests[aId] = (reservationAmenityGuests[aId] || 0) + assigned;
                            });
                        }

                        let hasMatchingActiveAmenity = false;
                        let activeAssignedGuests = 0;

                        uniqueAmenityIds.forEach(aId => {
                            if (activeAmenityIds.has(aId)) {
                                const assigned = reservationAmenityGuests[aId] || 0;
                                if (assigned > 0) {
                                    amenityGuestsMap[aId] = (amenityGuestsMap[aId] || 0) + assigned;
                                    activeAssignedGuests += assigned;
                                    hasMatchingActiveAmenity = true;

                                    // Descriptive tooltip for hover clarity
                                    if (usesAssignedGuests) {
                                        amenityDetailsMap[aId].push(
                                            `${r.customer_name || 'Guest'}: ${assigned} assigned guest(s) (Reservation total: ${guests})`
                                        );
                                    } else if (effectiveUnits > 1) {
                                        amenityDetailsMap[aId].push(
                                            `${r.customer_name || 'Guest'}: ${assigned} guest(s) (Part of ${guests}-guest group booking across ${effectiveUnits} rooms/amenities)`
                                        );
                                    } else {
                                        amenityDetailsMap[aId].push(
                                            `${r.customer_name || 'Guest'}: ${assigned} guest(s)`
                                        );
                                    }

                                    const raObj = r.amenities.find(item => String(item.amenity_id) === aId);
                                    const assignedList = (raObj?.guest_names && raObj.guest_names.length > 0)
                                        ? raObj.guest_names
                                        : (r.all_guest_names && r.all_guest_names.length > 0 ? r.all_guest_names : []);

                                    amenityCellEntriesMap[aId].push({
                                        reservationId: r.id,
                                        formattedId: r.formatted_id || String(r.id).padStart(3, '0'),
                                        bookerName: r.customer_name || 'Guest',
                                        status: r.status || 'Checked In',
                                        reservationType: r.reservation_type || 'Online',
                                        checkIn: r.check_in || null,
                                        checkOut: r.check_out || null,
                                        endDate: r.end_date || null,
                                        isOvernight: isOvernightOnThisDate,
                                        totalDays,
                                        assignedGuests: assigned,
                                        totalGuests: guests,
                                        guestNames: assignedList,
                                        amenityStatus: raObj?.amenity_status || 'Active',
                                    });
                                }
                            }
                        });

                        // Strictly only include in Check-In and Overnight counts for active amenities
                        if (hasMatchingActiveAmenity) {
                            if (dateStr === resCheckIn) {
                                dayGuestsCheckIn += activeAssignedGuests;
                            }
                            if (isOvernightOnThisDate) {
                                dayGuestsOvernight += activeAssignedGuests;
                                if (!seenOvernightResIds.has(String(r.id))) {
                                    seenOvernightResIds.add(String(r.id));
                                    grandTotalOvernight += activeAssignedGuests;
                                }
                            }
                        }
                    }
                }
            });

            // Calculate distinct rooms occupied on this day
            let dayRoomsOccupied = 0;
            amenityIdList.forEach(id => {
                if (amenityGuestsMap[id] > 0) {
                    dayRoomsOccupied += 1;
                }
                columnTotals[id] = (columnTotals[id] || 0) + (amenityGuestsMap[id] || 0);
            });

            grandTotalCheckIn += dayGuestsCheckIn;
            grandTotalRoomsOccupied += dayRoomsOccupied;

            rows.push({
                dateStr,
                dayNum,
                dayName,
                amenityGuestsMap,
                amenityDetailsMap,
                amenityCellEntriesMap,
                dayGuestsCheckIn,
                dayGuestsOvernight,
                dayRoomsOccupied
            });
        });

        return {
            rows,
            columnTotals,
            grandTotalCheckIn,
            grandTotalOvernight,
            grandTotalRoomsOccupied
        };
    };

    const renderAmenityMatrix = () => {
        if (!matrixTableBody) return;

        const visibleAmenities = allAmenities.filter(a => selectedAmenityIds.has(String(a.id)));

        if (matrixTotalRoomsLabel) {
            matrixTotalRoomsLabel.textContent = `${visibleAmenities.length} of ${allAmenities.length} Rooms Active`;
        }

        // Update superheader colspan
        if (matrixSuperHeaderAmenity) {
            matrixSuperHeaderAmenity.colSpan = Math.max(visibleAmenities.length, 1);
        }

        // Update subheader columns
        if (matrixAmenitySubHeaderRow) {
            if (visibleAmenities.length === 0) {
                matrixAmenitySubHeaderRow.innerHTML = '<th class="py-2 px-3 border border-white/20 text-center italic text-xs text-white">No amenities selected</th>';
            } else {
                matrixAmenitySubHeaderRow.innerHTML = visibleAmenities.map(a => `
                    <th class="sticky top-8 z-10 py-1.5 px-2.5 border border-white/20 bg-[#246b47] text-white text-[0.68rem] font-bold tracking-wide align-middle min-w-[85px] box-border" data-col-amenity-id="${a.id}">
                        ${a.name.toUpperCase()}
                    </th>
                `).join('');
            }
        }

        const dateList = getDatesInRange(currentMatrixStartDate, currentMatrixEndDate);

        // Format Month and Date Range Labels
        const dStart = new Date(currentMatrixStartDate + 'T00:00:00');
        const dEnd = new Date(currentMatrixEndDate + 'T00:00:00');
        const startMonthName = dStart.toLocaleDateString('en-US', { month: 'long' });
        const startYear = dStart.getFullYear();
        const endMonthName = dEnd.toLocaleDateString('en-US', { month: 'long' });
        const endYear = dEnd.getFullYear();

        let monthLabelText = '';
        let bannerText = '';
        if (startMonthName === endMonthName && startYear === endYear) {
            monthLabelText = `${startMonthName.toUpperCase()} ${startYear}`;
            bannerText = `FOR THE MONTH OF: ${startMonthName.toUpperCase()} ${startYear}`;
        } else {
            monthLabelText = `${dStart.toLocaleDateString('en-US', { month: 'short' }).toUpperCase()} ${startYear} – ${dEnd.toLocaleDateString('en-US', { month: 'short' }).toUpperCase()} ${endYear}`;
            bannerText = `PERIOD: ${monthLabelText}`;
        }

        if (matrixActiveMonthLabel) {
            matrixActiveMonthLabel.textContent = monthLabelText;
        }

        if (matrixSubtitlePeriod) {
            const startFmt = dStart.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            const endFmt = dEnd.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            matrixSubtitlePeriod.textContent = `${startFmt} to ${endFmt} (${dateList.length} days)`;
        }

        if (dateList.length === 0) {
            matrixTableBody.innerHTML = `
                <tr>
                    <td colspan="${visibleAmenities.length + 5}" class="py-10 text-center text-sm text-hp-text-muted">
                        No valid date range selected.
                    </td>
                </tr>
            `;
            if (matrixTableFoot) matrixTableFoot.innerHTML = '';
            return;
        }

        const { rows, columnTotals, grandTotalCheckIn, grandTotalOvernight, grandTotalRoomsOccupied } = computeMatrixData(dateList, selectedAmenityIds);

        const collectUniqueReservationEntries = (entryList) => {
            const byRes = new Map();
            entryList.forEach(({ dateStr, amenityName, entry }) => {
                const key = String(entry.reservationId);
                const taggedGuests = (Array.isArray(entry.guestNames) ? entry.guestNames : []).map((g, idx) => ({
                    ...g,
                    amenityName: amenityName || '',
                    _dedupKey: g.id ? `id_${g.id}` : `${g.name}__${amenityName || ''}__${idx}`,
                }));

                if (!byRes.has(key)) {
                    const seenGuestKeys = new Set();
                    const uniqueGuests = [];
                    taggedGuests.forEach(g => {
                        const gKey = g._dedupKey;
                        if (!seenGuestKeys.has(gKey)) {
                            seenGuestKeys.add(gKey);
                            uniqueGuests.push(g);
                        }
                    });

                    byRes.set(key, {
                        ...entry,
                        guestNames: uniqueGuests,
                        _seenGuestKeys: seenGuestKeys,
                        _seenAmenityCounted: new Set(amenityName ? [amenityName] : []),
                        amenityLabels: amenityName ? new Set([amenityName]) : new Set(),
                        occupiedDates: dateStr ? new Set([dateStr]) : new Set(),
                    });
                } else {
                    const existing = byRes.get(key);
                    if (amenityName) {
                        existing.amenityLabels.add(amenityName);
                        if (!existing._seenAmenityCounted.has(amenityName)) {
                            existing._seenAmenityCounted.add(amenityName);
                            existing.assignedGuests = (Number(existing.assignedGuests) || 0) + (Number(entry.assignedGuests) || 0);
                        }
                    }
                    if (dateStr) existing.occupiedDates.add(dateStr);
                    taggedGuests.forEach(g => {
                        const gKey = g._dedupKey;
                        if (!existing._seenGuestKeys.has(gKey)) {
                            existing._seenGuestKeys.add(gKey);
                            existing.guestNames.push(g);
                        }
                    });
                }
            });
            return Array.from(byRes.values()).map(item => {
                const { _seenGuestKeys, _seenAmenityCounted, amenityLabels, occupiedDates, ...rest } = item;
                return {
                    ...rest,
                    amenityLabelText: Array.from(amenityLabels).join(', '),
                    occupiedDatesText: Array.from(occupiedDates).sort().join(', '),
                };
            });
        };

        window.__matrixCellEntriesLookup = {};
        window.__matrixRowSummaryEntries = {};

        // Render Table Body Rows
        matrixTableBody.innerHTML = rows.map(r => {
            const rowAllRaw = [];
            const rowCheckInRaw = [];
            const rowOvernightRaw = [];

            const amenityCells = visibleAmenities.map(a => {
                const aId = String(a.id);
                const count = r.amenityGuestsMap[aId] || 0;
                const cellEntries = r.amenityCellEntriesMap?.[aId] || [];
                cellEntries.forEach(entry => {
                    rowAllRaw.push({ dateStr: r.dateStr, amenityName: a.name, entry });
                    if (entry.checkIn && r.dateStr === String(entry.checkIn).slice(0, 10)) {
                        rowCheckInRaw.push({ dateStr: r.dateStr, amenityName: a.name, entry });
                    }
                    if (Boolean(entry.isOvernight)) {
                        rowOvernightRaw.push({ dateStr: r.dateStr, amenityName: a.name, entry });
                    }
                });

                if (count > 0) {
                    const cellKey = `${r.dateStr}__${aId}`;
                    window.__matrixCellEntriesLookup[cellKey] = cellEntries;
                    const details = (r.amenityDetailsMap && r.amenityDetailsMap[aId] && r.amenityDetailsMap[aId].length > 0)
                        ? r.amenityDetailsMap[aId].join('\n')
                        : `${a.name}: ${count} guest(s)`;
                    return `<td class="py-2 px-2 text-center border-r border-b border-gray-200/80 dark:border-white/10 font-bold text-hp-text"><button type="button" class="matrix-count-pill-btn inline-flex items-center justify-center min-w-[26px] h-6 px-1.5 rounded-md font-bold bg-[#1c5c3c]/15 text-[#1c5c3c] dark:bg-[#4c9a5f]/25 dark:text-[#6ab88c] text-xs cursor-pointer transition-all hover:scale-110 hover:bg-[#1c5c3c] hover:text-white dark:hover:bg-[#4c9a5f] dark:hover:text-white shadow-2xs" data-matrix-date="${r.dateStr}" data-amenity-id="${a.id}" data-amenity-name="${String(a.name).replace(/"/g, '&quot;')}" data-guest-count="${count}" title="${details.replace(/"/g, '&quot;')}">${count}</button></td>`;
                }
                return `<td class="py-2 px-2 text-center border-r border-b border-gray-200/80 dark:border-white/10 text-hp-text-muted/30 font-normal text-xs">-</td>`;
            }).join('');

            window.__matrixRowSummaryEntries[r.dateStr] = {
                checkin: collectUniqueReservationEntries(rowCheckInRaw),
                overnight: collectUniqueReservationEntries(rowOvernightRaw),
                rooms: collectUniqueReservationEntries(rowAllRaw),
            };

            const makeRowSummaryBtn = (kind, label, val, emptyFallback) => {
                if (val > 0) {
                    return `<button type="button" class="matrix-row-summary-btn inline-flex items-center justify-center min-w-[26px] h-6 px-1.5 rounded-md font-bold bg-[#1c5c3c]/15 text-[#1c5c3c] dark:bg-[#4c9a5f]/25 dark:text-[#6ab88c] text-xs cursor-pointer transition-all hover:scale-110 hover:bg-[#1c5c3c] hover:text-white dark:hover:bg-[#4c9a5f] dark:hover:text-white shadow-2xs" data-matrix-date="${r.dateStr}" data-summary-kind="${kind}" data-summary-label="${label}" data-summary-count="${val}" title="View details">${val}</button>`;
                }
                return emptyFallback;
            };

            return `
                <tr class="hover:bg-glass-hover/50 transition-colors">
                    <td class="sticky left-0 z-10 w-[65px] min-w-[65px] max-w-[65px] py-2.5 px-3 font-semibold text-hp-text bg-white dark:bg-[#161b18] border-r border-b border-gray-200/80 dark:border-white/10 whitespace-nowrap text-center text-xs box-border">${r.dayNum}</td>
                    <td class="sticky left-[65px] z-10 w-[105px] min-w-[105px] max-w-[105px] py-2.5 px-3 font-medium text-hp-text-muted bg-white dark:bg-[#161b18] border-r border-b border-gray-200/80 dark:border-white/10 whitespace-nowrap text-left text-xs shadow-[3px_0_6px_-2px_rgba(0,0,0,0.12)] dark:shadow-[3px_0_6px_-2px_rgba(0,0,0,0.4)] box-border">${r.dayName}</td>
                    ${amenityCells}
                    <td class="py-2.5 px-3 font-bold text-hp-text text-center border-r border-b border-gray-200/80 dark:border-white/10 bg-[#1c5c3c]/5 dark:bg-[#1c5c3c]/10 text-xs">${makeRowSummaryBtn('checkin', 'Guest Check-Ins', r.dayGuestsCheckIn, '-')}</td>
                    <td class="py-2.5 px-3 font-bold text-hp-text text-center border-r border-b border-gray-200/80 dark:border-white/10 bg-[#1c5c3c]/5 dark:bg-[#1c5c3c]/10 text-xs">${makeRowSummaryBtn('overnight', 'Guests Stayed Overnight', r.dayGuestsOvernight, '-')}</td>
                    <td class="py-2.5 px-3 font-bold text-hp-text text-center border-r border-b border-gray-200/80 dark:border-white/10 bg-[#1c5c3c]/5 dark:bg-[#1c5c3c]/10 text-xs">${makeRowSummaryBtn('rooms', 'Rooms Occupied', r.dayRoomsOccupied, '0')}</td>
                </tr>
            `;
        }).join('');

        // Render Table Footer Summary
        window.__matrixColumnTotalEntries = {};
        window.__matrixGrandTotalEntries = {
            checkin: [],
            overnight: [],
            rooms: [],
        };

        visibleAmenities.forEach(a => {
            const aId = String(a.id);
            const rawList = [];
            rows.forEach(r => {
                const cellEntries = r.amenityCellEntriesMap?.[aId] || [];
                cellEntries.forEach(entry => {
                    rawList.push({ dateStr: r.dateStr, amenityName: a.name, entry });
                });
            });
            window.__matrixColumnTotalEntries[aId] = collectUniqueReservationEntries(rawList);
        });

        const rawAllRooms = [];
        const rawCheckIn = [];
        const rawOvernight = [];
        rows.forEach(r => {
            visibleAmenities.forEach(a => {
                const aId = String(a.id);
                const cellEntries = r.amenityCellEntriesMap?.[aId] || [];
                cellEntries.forEach(entry => {
                    rawAllRooms.push({ dateStr: r.dateStr, amenityName: a.name, entry });
                    if (entry.checkIn && r.dateStr === String(entry.checkIn).slice(0, 10)) {
                        rawCheckIn.push({ dateStr: r.dateStr, amenityName: a.name, entry });
                    }
                    if (Boolean(entry.isOvernight)) {
                        rawOvernight.push({ dateStr: r.dateStr, amenityName: a.name, entry });
                    }
                });
            });
        });
        window.__matrixGrandTotalEntries.rooms = collectUniqueReservationEntries(rawAllRooms);
        window.__matrixGrandTotalEntries.checkin = collectUniqueReservationEntries(rawCheckIn);
        window.__matrixGrandTotalEntries.overnight = collectUniqueReservationEntries(rawOvernight);

        if (matrixTableFoot) {
            const footerAmenityCells = visibleAmenities.map(a => {
                const total = columnTotals[String(a.id)] || 0;
                if (total > 0) {
                    return `<td class="py-3 px-2 text-center font-bold text-hp-green-mid border-r border-b border-gray-200/80 dark:border-white/10 text-xs"><button type="button" class="matrix-total-pill-btn inline-flex items-center justify-center min-w-[26px] h-6 px-1.5 rounded-md font-bold bg-[#1c5c3c]/15 text-[#1c5c3c] dark:bg-[#4c9a5f]/25 dark:text-[#6ab88c] text-xs cursor-pointer transition-all hover:scale-110 hover:bg-[#1c5c3c] hover:text-white dark:hover:bg-[#4c9a5f] dark:hover:text-white shadow-2xs" data-total-kind="amenity" data-amenity-id="${a.id}" data-amenity-name="${String(a.name).replace(/"/g, '&quot;')}" data-total-count="${total}" title="View all reservations for ${String(a.name).replace(/"/g, '&quot;')}">${total}</button></td>`;
                }
                return `<td class="py-3 px-2 text-center font-bold text-hp-green-mid border-r border-b border-gray-200/80 dark:border-white/10 text-xs">${total}</td>`;
            }).join('');

            const makeGrandBtn = (kind, label, val) => {
                if (val > 0) {
                    return `<button type="button" class="matrix-total-pill-btn inline-flex items-center justify-center min-w-[26px] h-6 px-2 rounded-md font-bold bg-[#1c5c3c]/15 text-[#1c5c3c] dark:bg-[#4c9a5f]/25 dark:text-[#6ab88c] text-xs cursor-pointer transition-all hover:scale-110 hover:bg-[#1c5c3c] hover:text-white dark:hover:bg-[#4c9a5f] dark:hover:text-white shadow-2xs" data-total-kind="${kind}" data-total-label="${label}" data-total-count="${val}" title="View details">${val}</button>`;
                }
                return `${val}`;
            };

            matrixTableFoot.innerHTML = `
                <tr class="bg-[#eaf3ed] dark:bg-[#1a231d]">
                    <td class="sticky left-0 z-10 w-[65px] min-w-[65px] py-3 px-3 font-bold uppercase tracking-wider text-hp-text bg-[#e2ede4] dark:bg-[#1a231d] border-r border-b border-gray-200/80 dark:border-white/10 text-center text-xs box-border"></td>
                    <td class="sticky left-[65px] z-10 w-[105px] min-w-[105px] py-3 px-3 text-left font-bold uppercase tracking-wider text-hp-text bg-[#e2ede4] dark:bg-[#1a231d] border-r border-b border-gray-200/80 dark:border-white/10 text-xs shadow-[3px_0_6px_-2px_rgba(0,0,0,0.12)] dark:shadow-[3px_0_6px_-2px_rgba(0,0,0,0.4)] box-border">TOTAL</td>
                    ${footerAmenityCells}
                    <td class="py-3 px-3 text-center font-bold text-hp-green-mid text-xs border-r border-b border-gray-200/80 dark:border-white/10">${makeGrandBtn('checkin', 'Total Guest Check-Ins', grandTotalCheckIn)}</td>
                    <td class="py-3 px-3 text-center font-bold text-hp-green-mid text-xs border-r border-b border-gray-200/80 dark:border-white/10">${makeGrandBtn('overnight', 'Total Overnight Guests', grandTotalOvernight)}</td>
                    <td class="py-3 px-3 text-center font-bold text-hp-green-mid text-xs border-r border-b border-gray-200/80 dark:border-white/10">${makeGrandBtn('rooms', 'Total Rooms Occupied', grandTotalRoomsOccupied)}</td>
                </tr>
            `;
        }

        // Seamlessly sync subheader top offset to match superheader height perfectly
        syncMatrixHeaderTops();
        requestAnimationFrame(syncMatrixHeaderTops);
        setTimeout(syncMatrixHeaderTops, 60);
    };

    // ==========================================
    // MATRIX OCCUPANCY CELL DETAIL MODAL
    // ==========================================
    const matrixOccModal = document.getElementById('matrixOccupancyDetailModal');
    const matrixOccContent = document.getElementById('matrixOccupancyDetailContent');
    const matrixOccTitle = document.getElementById('matrixOccModalTitle');
    const matrixOccSubtitle = document.getElementById('matrixOccModalSubtitle');
    const matrixOccCountBadge = document.getElementById('matrixOccModalCountBadge');
    const matrixOccBody = document.getElementById('matrixOccModalBody');
    const matrixOccFooterNote = document.getElementById('matrixOccModalFooterNote');
    const closeMatrixOccBtn = document.getElementById('closeMatrixOccModalBtn');
    const doneMatrixOccBtn = document.getElementById('doneMatrixOccModalBtn');

    const escapeHtml = (str) => String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const closeMatrixOccModal = () => {
        if (!matrixOccModal) return;
        matrixOccModal.classList.remove('opacity-100');
        matrixOccModal.classList.add('opacity-0', 'pointer-events-none');
        matrixOccModal.setAttribute('aria-hidden', 'true');
        if (matrixOccContent) {
            matrixOccContent.classList.remove('scale-100');
            matrixOccContent.classList.add('scale-95');
        }
    };

    const renderMatrixOccModalEntries = (entries, titleText, subtitleText, badgeText, footerText) => {
        if (!matrixOccModal || !matrixOccBody) return;

        if (matrixOccTitle) {
            matrixOccTitle.textContent = titleText || 'Amenity Occupancy Details';
        }
        if (matrixOccSubtitle) {
            matrixOccSubtitle.textContent = subtitleText || '';
        }
        if (matrixOccCountBadge) {
            matrixOccCountBadge.textContent = badgeText || '0 guests';
        }
        if (matrixOccFooterNote) {
            matrixOccFooterNote.textContent = footerText || `${entries.length} ${entries.length === 1 ? 'reservation' : 'reservations'}`;
        }

        window.__matrixRemainingGuestsLookup = {};

        if (entries.length === 0) {
            matrixOccBody.innerHTML = `
                <div class="rounded-xl border border-dashed border-glass-border p-8 text-center text-sm text-hp-text-muted">
                    No reservation details found for this selection.
                </div>
            `;
        } else {
            matrixOccBody.innerHTML = entries.map((entry, entryIdx) => {
                const statusLower = String(entry.status || '').toLowerCase();
                const isCheckedOut = Boolean(entry.checkOut)
                    || statusLower.includes('checked out')
                    || statusLower.includes('checked-out')
                    || statusLower === 'completed';

                const statusBadgeClass = isCheckedOut
                    ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30'
                    : 'bg-sky-500/15 text-sky-700 dark:text-sky-300 border-sky-500/30';

                const checkoutBadgeHtml = entry.checkOut
                    ? `<span class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Checked out: ${escapeHtml(entry.checkOut)}</span>
                       </span>`
                    : `<span class="inline-flex items-center gap-1.5 rounded-lg border border-amber-500/30 bg-amber-500/15 px-2.5 py-1 text-xs font-semibold text-amber-700 dark:text-amber-300">
                            <svg class="h-3.5 w-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Not yet checked out</span>
                       </span>`;

                const guestsList = Array.isArray(entry.guestNames) ? entry.guestNames : [];
                const expectedCount = Number(entry.assignedGuests) || guestsList.length;
                const missingGuestCount = Math.max(0, expectedCount - guestsList.length);
                const inlineLimit = 3;
                const visibleGuests = guestsList.slice(0, inlineLimit);
                const hiddenGuests = guestsList.slice(inlineLimit);
                const remainingTotal = hiddenGuests.length + missingGuestCount;
                const remKey = `rem_${entry.reservationId}_${entryIdx}`;

                if (remainingTotal > 0) {
                    window.__matrixRemainingGuestsLookup[remKey] = {
                        formattedId: entry.formattedId,
                        bookerName: entry.bookerName,
                        remainingGuests: hiddenGuests,
                        missingCount: missingGuestCount,
                    };
                }

                const guestsHtml = guestsList.length > 0
                    ? `<div class="mt-3 pt-3 border-t border-glass-border">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-hp-text-muted mb-2">
                                Guests (${expectedCount})
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                ${visibleGuests.map(g => {
                                    const gName = escapeHtml(g.name || 'Guest');
                                    const primaryTag = g.is_primary
                                        ? '<span class="ml-1 rounded bg-[#1c5c3c]/15 px-1.5 py-0.5 text-[10px] font-bold text-[#1c5c3c] dark:bg-[#4c9a5f]/25 dark:text-[#6ab88c]">Primary</span>'
                                        : '';
                                    const amenityTag = g.amenityName
                                        ? `<span class="ml-1 rounded bg-gray-100 dark:bg-white/10 px-1.5 py-0.5 text-[10px] font-medium text-hp-text-muted">${escapeHtml(g.amenityName)}</span>`
                                        : '';
                                    const gCheckout = g.checked_out_at
                                        ? `<span class="ml-1 text-[10px] text-hp-text-muted">(Out: ${escapeHtml(g.checked_out_at)})</span>`
                                        : '';
                                    return `<span class="inline-flex items-center rounded-lg border border-glass-border bg-white dark:bg-[#1e2420] px-2.5 py-1 text-xs font-medium text-hp-text">${gName}${primaryTag}${amenityTag}${gCheckout}</span>`;
                                }).join('')}
                                ${remainingTotal > 0 ? `<button type="button" class="matrix-additional-guests-btn inline-flex items-center gap-1 rounded-lg border border-[#1c5c3c]/35 bg-[#1c5c3c]/10 px-2.5 py-1 text-xs font-bold text-[#1c5c3c] dark:border-[#4c9a5f]/40 dark:bg-[#4c9a5f]/20 dark:text-[#6ab88c] cursor-pointer transition-all hover:bg-[#1c5c3c] hover:text-white dark:hover:bg-[#4c9a5f] dark:hover:text-white" data-rem-key="${remKey}">+ ${remainingTotal} additional ${remainingTotal === 1 ? 'guest' : 'guests'}</button>` : ''}
                            </div>
                       </div>`
                    : `<div class="mt-3 pt-3 border-t border-glass-border text-xs text-hp-text-muted">
                            Primary Booker: <span class="font-semibold text-hp-text">${escapeHtml(entry.bookerName)}</span> (${expectedCount} ${expectedCount === 1 ? 'guest' : 'guests'})
                       </div>`;

                const typeLabel = String(entry.reservationType || 'Online').replace(/_/g, ' ');
                const amenityMeta = entry.amenityLabelText ? ` · Amenity: <span class="font-medium text-hp-text">${escapeHtml(entry.amenityLabelText)}</span>` : '';

                return `
                    <div class="rounded-2xl border border-glass-border bg-glass-hover/35 dark:bg-white/[0.03] p-4 shadow-2xs">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-sm font-bold text-hp-text">Reservation #${escapeHtml(entry.formattedId)}</span>
                                    <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold ${statusBadgeClass}">${escapeHtml(entry.status)}</span>
                                    <span class="rounded-full border border-glass-border bg-white/70 dark:bg-white/5 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-hp-text-muted">${escapeHtml(typeLabel)}</span>
                                </div>
                                <div class="text-xs text-hp-text-muted mt-1">
                                    Booker: <span class="font-semibold text-hp-text">${escapeHtml(entry.bookerName)}</span>
                                    ${entry.checkIn ? ` · Check-in: <span class="font-medium text-hp-text">${escapeHtml(entry.checkIn)}</span>` : ''}
                                    ${amenityMeta}
                                </div>
                            </div>
                            <div class="shrink-0">
                                ${checkoutBadgeHtml}
                            </div>
                        </div>
                        ${guestsHtml}
                    </div>
                `;
            }).join('');
        }

        matrixOccModal.classList.remove('opacity-0', 'pointer-events-none');
        matrixOccModal.classList.add('opacity-100');
        matrixOccModal.setAttribute('aria-hidden', 'false');
        if (matrixOccContent) {
            matrixOccContent.classList.remove('scale-95');
            matrixOccContent.classList.add('scale-100');
        }
    };

    const openMatrixOccModal = (dateStr, amenityId, amenityName, guestCount) => {
        const cellKey = `${dateStr}__${String(amenityId)}`;
        const entries = (window.__matrixCellEntriesLookup && window.__matrixCellEntriesLookup[cellKey]) || [];

        let formattedDate = dateStr;
        if (dateStr) {
            const parsed = new Date(dateStr + 'T00:00:00');
            if (!isNaN(parsed.getTime())) {
                formattedDate = parsed.toLocaleDateString('en-US', {
                    weekday: 'long',
                    month: 'short',
                    day: 'numeric',
                    year: 'numeric',
                });
            }
        }

        const total = Number(guestCount) || 0;
        renderMatrixOccModalEntries(
            entries,
            amenityName || 'Amenity Occupancy Details',
            formattedDate,
            `${total} ${total === 1 ? 'guest' : 'guests'}`,
            `${entries.length} ${entries.length === 1 ? 'reservation' : 'reservations'} recorded on this date`
        );
    };

    matrixTableBody?.addEventListener('click', (e) => {
        const pillBtn = e.target.closest('.matrix-count-pill-btn');
        if (pillBtn) {
            e.preventDefault();
            openMatrixOccModal(
                pillBtn.dataset.matrixDate,
                pillBtn.dataset.amenityId,
                pillBtn.dataset.amenityName,
                pillBtn.dataset.guestCount
            );
            return;
        }

        const rowSummaryBtn = e.target.closest('.matrix-row-summary-btn');
        if (rowSummaryBtn) {
            e.preventDefault();
            const dateStr = rowSummaryBtn.dataset.matrixDate;
            const kind = rowSummaryBtn.dataset.summaryKind;
            const label = rowSummaryBtn.dataset.summaryLabel || 'Daily Summary';
            const count = Number(rowSummaryBtn.dataset.summaryCount) || 0;
            const entries = (window.__matrixRowSummaryEntries && window.__matrixRowSummaryEntries[dateStr]?.[kind]) || [];

            let formattedDate = dateStr;
            if (dateStr) {
                const parsed = new Date(dateStr + 'T00:00:00');
                if (!isNaN(parsed.getTime())) {
                    formattedDate = parsed.toLocaleDateString('en-US', {
                        weekday: 'long',
                        month: 'short',
                        day: 'numeric',
                        year: 'numeric',
                    });
                }
            }

            const unitLabel = kind === 'rooms' ? (count === 1 ? 'room' : 'rooms') : (count === 1 ? 'guest' : 'guests');
            renderMatrixOccModalEntries(
                entries,
                label,
                formattedDate,
                `${count} ${unitLabel}`,
                `${entries.length} ${entries.length === 1 ? 'reservation' : 'reservations'} recorded on this date`
            );
        }
    });

    matrixTableFoot?.addEventListener('click', (e) => {
        const totalBtn = e.target.closest('.matrix-total-pill-btn');
        if (!totalBtn) return;
        e.preventDefault();

        const kind = totalBtn.dataset.totalKind;
        const count = Number(totalBtn.dataset.totalCount) || 0;
        const periodLabel = matrixSubtitlePeriod?.textContent || `${currentMatrixStartDate} to ${currentMatrixEndDate}`;

        if (kind === 'amenity') {
            const aId = String(totalBtn.dataset.amenityId || '');
            const aName = totalBtn.dataset.amenityName || 'Amenity';
            const entries = (window.__matrixColumnTotalEntries && window.__matrixColumnTotalEntries[aId]) || [];
            renderMatrixOccModalEntries(
                entries,
                `${aName} — Period Total`,
                periodLabel,
                `${count} total ${count === 1 ? 'guest-day' : 'guest-days'}`,
                `${entries.length} ${entries.length === 1 ? 'reservation' : 'reservations'} in selected period`
            );
        } else {
            const label = totalBtn.dataset.totalLabel || 'Period Total';
            const entries = (window.__matrixGrandTotalEntries && window.__matrixGrandTotalEntries[kind]) || [];
            const unitLabel = kind === 'rooms' ? (count === 1 ? 'room-day' : 'room-days') : (count === 1 ? 'guest' : 'guests');
            renderMatrixOccModalEntries(
                entries,
                label,
                periodLabel,
                `${count} ${unitLabel}`,
                `${entries.length} ${entries.length === 1 ? 'reservation' : 'reservations'} in selected period`
            );
        }
    });

    closeMatrixOccBtn?.addEventListener('click', closeMatrixOccModal);
    doneMatrixOccBtn?.addEventListener('click', closeMatrixOccModal);
    matrixOccModal?.addEventListener('click', (e) => {
        if (e.target === matrixOccModal) closeMatrixOccModal();
    });

    // Remaining / Additional Guests Sub-Modal
    const remGuestsModal = document.getElementById('matrixRemainingGuestsModal');
    const remGuestsContent = document.getElementById('matrixRemainingGuestsContent');
    const remGuestsTitle = document.getElementById('matrixRemGuestsTitle');
    const remGuestsSubtitle = document.getElementById('matrixRemGuestsSubtitle');
    const remGuestsBody = document.getElementById('matrixRemGuestsBody');
    const closeRemGuestsBtn = document.getElementById('closeMatrixRemGuestsBtn');
    const doneRemGuestsBtn = document.getElementById('doneMatrixRemGuestsBtn');

    const closeRemGuestsModal = () => {
        if (!remGuestsModal) return;
        remGuestsModal.classList.remove('opacity-100');
        remGuestsModal.classList.add('opacity-0', 'pointer-events-none');
        remGuestsModal.setAttribute('aria-hidden', 'true');
        if (remGuestsContent) {
            remGuestsContent.classList.remove('scale-100');
            remGuestsContent.classList.add('scale-95');
        }
    };

    const openRemGuestsModal = (remKey) => {
        const data = window.__matrixRemainingGuestsLookup?.[remKey];
        if (!data || !remGuestsModal || !remGuestsBody) return;

        if (remGuestsTitle) {
            remGuestsTitle.textContent = `Remaining Guests — Reservation #${data.formattedId}`;
        }
        if (remGuestsSubtitle) {
            remGuestsSubtitle.textContent = `Booker: ${data.bookerName || 'Guest'}`;
        }

        const itemsHtml = (data.remainingGuests || []).map((g, idx) => {
            const gName = escapeHtml(g.name || 'Guest');
            const primaryTag = g.is_primary
                ? '<span class="rounded bg-[#1c5c3c]/15 px-1.5 py-0.5 text-[10px] font-bold text-[#1c5c3c] dark:bg-[#4c9a5f]/25 dark:text-[#6ab88c]">Primary</span>'
                : '';
            const amenityTag = g.amenityName
                ? `<span class="rounded bg-gray-100 dark:bg-white/10 px-1.5 py-0.5 text-[10px] font-medium text-hp-text-muted">${escapeHtml(g.amenityName)}</span>`
                : '';
            const metaParts = [];
            if (g.gender) metaParts.push(escapeHtml(g.gender));
            if (g.age !== null && g.age !== undefined && g.age !== '') metaParts.push(`Age ${escapeHtml(g.age)}`);
            if (g.is_foreigner) metaParts.push('Foreigner');
            const metaHtml = metaParts.length > 0
                ? `<div class="text-[11px] text-hp-text-muted mt-0.5">${metaParts.join(' · ')}</div>`
                : '';
            const checkoutBadge = g.checked_out_at
                ? `<span class="rounded-md border border-emerald-500/30 bg-emerald-500/10 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">Out: ${escapeHtml(g.checked_out_at)}</span>`
                : `<span class="rounded-md border border-amber-500/30 bg-amber-500/15 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:text-amber-300">Not yet checked out</span>`;

            return `
                <div class="flex items-center justify-between gap-3 rounded-xl border border-glass-border bg-glass-hover/30 dark:bg-white/[0.03] px-3.5 py-2.5">
                    <div>
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-xs font-bold text-hp-text">${idx + 4}. ${gName}</span>
                            ${primaryTag}
                            ${amenityTag}
                        </div>
                        ${metaHtml}
                    </div>
                    <div class="shrink-0">${checkoutBadge}</div>
                </div>
            `;
        }).join('');

        const missingHtml = data.missingCount > 0
            ? `<div class="rounded-xl border border-dashed border-glass-border p-3 text-xs text-hp-text-muted text-center">
                    ${data.missingCount} additional ${data.missingCount === 1 ? 'guest' : 'guests'} included in the reservation count without individual guest profiles.
               </div>`
            : '';

        remGuestsBody.innerHTML = itemsHtml + missingHtml;

        remGuestsModal.classList.remove('opacity-0', 'pointer-events-none');
        remGuestsModal.classList.add('opacity-100');
        remGuestsModal.setAttribute('aria-hidden', 'false');
        if (remGuestsContent) {
            remGuestsContent.classList.remove('scale-95');
            remGuestsContent.classList.add('scale-100');
        }
    };

    matrixOccBody?.addEventListener('click', (e) => {
        const remBtn = e.target.closest('.matrix-additional-guests-btn');
        if (!remBtn) return;
        e.preventDefault();
        openRemGuestsModal(remBtn.dataset.remKey);
    });

    closeRemGuestsBtn?.addEventListener('click', closeRemGuestsModal);
    doneRemGuestsBtn?.addEventListener('click', closeRemGuestsModal);
    remGuestsModal?.addEventListener('click', (e) => {
        if (e.target === remGuestsModal) closeRemGuestsModal();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (remGuestsModal && !remGuestsModal.classList.contains('pointer-events-none')) {
                closeRemGuestsModal();
                return;
            }
            if (matrixOccModal && !matrixOccModal.classList.contains('pointer-events-none')) {
                closeMatrixOccModal();
            }
        }
    });

    const syncMatrixHeaderTops = () => {
        if (!matrixSuperHeaderAmenity) return;
        const superHdrHeight = matrixSuperHeaderAmenity.offsetHeight || matrixSuperHeaderAmenity.getBoundingClientRect().height;
        if (superHdrHeight > 0) {
            const subRowThs = document.querySelectorAll('#matrixAmenitySubHeaderRow th');
            subRowThs.forEach(th => {
                th.style.top = `${Math.round(superHdrHeight)}px`;
            });
        }
    };

    window.addEventListener('resize', syncMatrixHeaderTops);
    window.addEventListener('load', syncMatrixHeaderTops);
    window.addEventListener('spa:navigated', () => {
        setTimeout(syncMatrixHeaderTops, 50);
    });
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(syncMatrixHeaderTops);
    }

    const computeGuestsDemographicsData = (dateList) => {
        const dayNames = ['SUNDAY', 'MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY', 'SATURDAY'];
        const rows = [];
        let grandTotalMale = 0;
        let grandTotalFemale = 0;
        let grandTotalForeigner = 0;
        let grandTotalAllGuests = 0;

        const grandRaw = { male: [], female: [], foreigner: [], all: [] };

        const buildResGuestsWithAmenity = (r) => {
            const seen = new Set();
            const out = [];
            (r.amenities || []).forEach(ra => {
                const amName = ra.amenity_name || '';
                (ra.guest_names || []).forEach((g, idx) => {
                    const key = g.id ? `id_${g.id}` : `${g.name}__${amName}__${idx}`;
                    if (!seen.has(key)) {
                        seen.add(key);
                        out.push({ ...g, amenityName: amName });
                    }
                });
            });
            // Also include any guests without an assigned amenity (e.g. visitors / companions with no amenity)
            (r.all_guest_names || []).forEach((g, idx) => {
                const key = g.id ? `id_${g.id}` : `${g.name}__noam__${idx}`;
                if (!seen.has(key)) {
                    seen.add(key);
                    out.push({ ...g, amenityName: (r.amenities && r.amenities.length > 0) ? 'No amenity' : 'Visit Only' });
                }
            });
            return out;
        };

        const dedupDemographicsEntries = (rawList) => {
            const byRes = new Map();
            rawList.forEach(({ dateStr, entry }) => {
                const key = String(entry.reservationId);
                if (!byRes.has(key)) {
                    byRes.set(key, {
                        ...entry,
                        _dates: new Set(dateStr ? [dateStr] : []),
                    });
                } else {
                    const existing = byRes.get(key);
                    if (dateStr) existing._dates.add(dateStr);
                }
            });
            return Array.from(byRes.values()).map(({ _dates, ...rest }) => rest);
        };

        dateList.forEach(dateStr => {
            const dateObj = new Date(dateStr + 'T00:00:00');
            const dayNum = dateObj.getDate();
            const dayName = dayNames[dateObj.getDay()];

            let dayMale = 0;
            let dayFemale = 0;
            let dayForeigner = 0;
            const dayEntries = { male: [], female: [], foreigner: [], all: [] };

            reservationsList.forEach(r => {
                const statusNormalized = String(r.status || '').trim().toLowerCase();
                const isExcluded = statusNormalized === 'pending' ||
                    statusNormalized === 'confirmed' ||
                    statusNormalized === 'cancelled' ||
                    statusNormalized === 'cancel' ||
                    statusNormalized === 'no show' ||
                    statusNormalized === 'no_show';
                const isEligibleStay = statusNormalized === 'checked in' ||
                    statusNormalized === 'checked-in' ||
                    statusNormalized === 'checked out' ||
                    statusNormalized === 'checked-out' ||
                    statusNormalized === 'checkedout' ||
                    statusNormalized === 'completed' ||
                    (Boolean(r.check_in) && !isExcluded);
                if (isExcluded || !isEligibleStay) return;

                const resCheckIn = r.check_in ? String(r.check_in).slice(0, 10) : null;
                const resEnd = r.end_date ? String(r.end_date).slice(0, 10) : null;
                const totalDays = Number(r.total_days) || 1;

                if (!resCheckIn) return;

                // Morning checkout (< 12:00 PM) on a subsequent day is not counted as a new stay day
                const isMorningCheckoutDay = Boolean(r.check_out_date)
                    && String(r.check_out_date).slice(0, 10) === dateStr
                    && dateStr > resCheckIn
                    && r.check_out_hour !== null
                    && r.check_out_hour !== undefined
                    && Number(r.check_out_hour) < 12;
                if (isMorningCheckoutDay) return;

                let isOccupiedOnThisDate = false;
                if (resEnd && resEnd > resCheckIn && totalDays > 1) {
                    if (dateStr >= resCheckIn && dateStr <= resEnd) {
                        isOccupiedOnThisDate = true;
                    }
                } else {
                    if (dateStr === resCheckIn) {
                        isOccupiedOnThisDate = true;
                    }
                }

                if (!isOccupiedOnThisDate) return;

                const male = Number(r.male_count) || 0;
                const female = Number(r.female_count) || 0;
                const foreigner = Number(r.foreigner_count) || 0;
                const totalGuests = Number(r.guests) || 0;

                let resMale = 0;
                let resFemale = 0;
                let resForeigner = 0;
                if (male + female + foreigner > 0) {
                    resMale = male;
                    resFemale = female;
                    resForeigner = foreigner;
                } else if (totalGuests > 0) {
                    resMale = Math.ceil(totalGuests / 2);
                    resFemale = Math.floor(totalGuests / 2);
                }

                dayMale += resMale;
                dayFemale += resFemale;
                dayForeigner += resForeigner;

                const resGuests = buildResGuestsWithAmenity(r);
                const maleGuests = resGuests.filter(g => !g.is_foreigner && String(g.gender || '').toLowerCase() === 'male');
                const femaleGuests = resGuests.filter(g => !g.is_foreigner && String(g.gender || '').toLowerCase() === 'female');
                const foreignerGuests = resGuests.filter(g => Boolean(g.is_foreigner));
                const amenityLabelText = (r.amenities && r.amenities.length > 0)
                    ? r.amenities.map(a => a.amenity_name).filter(Boolean).join(', ')
                    : 'Visit Only (No Amenity)';

                const makeDemoEntry = (guestSubset, countVal) => ({
                    reservationId: r.id,
                    formattedId: r.formatted_id || String(r.id).padStart(3, '0'),
                    bookerName: r.customer_name || 'Guest',
                    status: r.status || 'Checked In',
                    reservationType: r.reservation_type || 'Online',
                    checkIn: r.check_in || null,
                    checkOut: r.check_out || null,
                    endDate: r.end_date || null,
                    assignedGuests: countVal,
                    totalGuests: totalGuests,
                    guestNames: guestSubset,
                    amenityLabelText,
                });

                if (resMale > 0) {
                    const e = makeDemoEntry(maleGuests, resMale);
                    dayEntries.male.push(e);
                    grandRaw.male.push({ dateStr, entry: e });
                }
                if (resFemale > 0) {
                    const e = makeDemoEntry(femaleGuests, resFemale);
                    dayEntries.female.push(e);
                    grandRaw.female.push({ dateStr, entry: e });
                }
                if (resForeigner > 0) {
                    const e = makeDemoEntry(foreignerGuests, resForeigner);
                    dayEntries.foreigner.push(e);
                    grandRaw.foreigner.push({ dateStr, entry: e });
                }
                const resAll = resMale + resFemale + resForeigner;
                if (resAll > 0) {
                    const e = makeDemoEntry(resGuests, resAll);
                    dayEntries.all.push(e);
                    grandRaw.all.push({ dateStr, entry: e });
                }
            });

            const dayTotal = dayMale + dayFemale + dayForeigner;
            grandTotalMale += dayMale;
            grandTotalFemale += dayFemale;
            grandTotalForeigner += dayForeigner;
            grandTotalAllGuests += dayTotal;

            rows.push({
                dateStr,
                dayNum,
                dayName,
                dayMale,
                dayFemale,
                dayForeigner,
                dayTotal,
                dayEntries,
            });
        });

        return {
            rows,
            grandTotalMale,
            grandTotalFemale,
            grandTotalForeigner,
            grandTotalAllGuests,
            grandEntries: {
                male: dedupDemographicsEntries(grandRaw.male),
                female: dedupDemographicsEntries(grandRaw.female),
                foreigner: dedupDemographicsEntries(grandRaw.foreigner),
                all: dedupDemographicsEntries(grandRaw.all),
            },
        };
    };

    const renderGuestsDemographicsMatrix = () => {
        if (!matrixGuestsTableBody) return;

        const dateList = getDatesInRange(currentMatrixStartDate, currentMatrixEndDate);
        const dStart = new Date(currentMatrixStartDate + 'T00:00:00');
        const dEnd = new Date(currentMatrixEndDate + 'T00:00:00');
        const startMonthName = dStart.toLocaleDateString('en-US', { month: 'long' });
        const startYear = dStart.getFullYear();
        const endMonthName = dEnd.toLocaleDateString('en-US', { month: 'long' });
        const endYear = dEnd.getFullYear();

        let monthLabelText = (startMonthName === endMonthName && startYear === endYear)
            ? `${startMonthName.toUpperCase()} ${startYear}`
            : `${dStart.toLocaleDateString('en-US', { month: 'short' }).toUpperCase()} ${startYear} – ${dEnd.toLocaleDateString('en-US', { month: 'short' }).toUpperCase()} ${endYear}`;

        if (matrixActiveMonthLabel) matrixActiveMonthLabel.textContent = `GUESTS - ${monthLabelText}`;
        if (matrixSubtitlePeriod) {
            const startFmt = dStart.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            const endFmt = dEnd.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            matrixSubtitlePeriod.textContent = `${startFmt} to ${endFmt} (${dateList.length} days)`;
        }

        if (dateList.length === 0) {
            matrixGuestsTableBody.innerHTML = `
                <tr>
                    <td colspan="6" class="py-10 text-center text-sm text-hp-text-muted">
                        No valid date range selected.
                    </td>
                </tr>
            `;
            if (matrixGuestsTableFoot) matrixGuestsTableFoot.innerHTML = '';
            return;
        }

        const { rows, grandTotalMale, grandTotalFemale, grandTotalForeigner, grandTotalAllGuests, grandEntries } = computeGuestsDemographicsData(dateList);

        window.__demoRowEntriesLookup = {};
        window.__demoGrandEntriesLookup = grandEntries;

        const makeDemoBtn = (dateStr, kind, label, val, colorClasses, emptyFallback) => {
            if (val > 0) {
                return `<button type="button" class="demo-count-pill-btn inline-flex items-center justify-center min-w-[26px] h-6 px-2 rounded-md font-bold text-xs cursor-pointer transition-all hover:scale-110 shadow-2xs ${colorClasses}" data-demo-date="${dateStr}" data-demo-kind="${kind}" data-demo-label="${label}" data-demo-count="${val}" title="View ${label} details">${val}</button>`;
            }
            return emptyFallback;
        };

        const makeDemoTotalBtn = (kind, label, val, colorClasses) => {
            if (val > 0) {
                return `<button type="button" class="demo-total-pill-btn inline-flex items-center justify-center min-w-[26px] h-6 px-2 rounded-md font-bold text-xs cursor-pointer transition-all hover:scale-110 shadow-2xs ${colorClasses}" data-demo-kind="${kind}" data-demo-label="${label}" data-demo-count="${val}" title="View ${label} details">${val}</button>`;
            }
            return `${val}`;
        };

        matrixGuestsTableBody.innerHTML = rows.map(r => {
            window.__demoRowEntriesLookup[r.dateStr] = r.dayEntries;
            return `
                <tr class="hover:bg-glass-hover/50 transition-colors">
                    <td class="sticky left-0 z-10 w-[80px] min-w-[80px] max-w-[80px] py-2.5 px-3 font-semibold text-hp-text bg-white dark:bg-[#161b18] border-r border-b border-gray-200/80 dark:border-white/10 whitespace-nowrap text-center text-xs box-border">${r.dayNum}</td>
                    <td class="sticky left-[80px] z-10 w-[110px] min-w-[110px] max-w-[110px] py-2.5 px-3 font-medium text-hp-text-muted bg-white dark:bg-[#161b18] border-r border-b border-gray-200/80 dark:border-white/10 whitespace-nowrap text-left text-xs shadow-[3px_0_6px_-2px_rgba(0,0,0,0.12)] dark:shadow-[3px_0_6px_-2px_rgba(0,0,0,0.4)] box-border">${r.dayName}</td>
                    <td class="py-2.5 px-3 font-bold text-hp-text text-center border-r border-b border-gray-200/80 dark:border-white/10 text-xs">${makeDemoBtn(r.dateStr, 'male', 'Male Guests', r.dayMale, 'bg-blue-500/10 text-blue-600 dark:bg-blue-500/20 dark:text-blue-400 hover:bg-blue-600 hover:text-white', '-')}</td>
                    <td class="py-2.5 px-3 font-bold text-hp-text text-center border-r border-b border-gray-200/80 dark:border-white/10 text-xs">${makeDemoBtn(r.dateStr, 'female', 'Female Guests', r.dayFemale, 'bg-pink-500/10 text-pink-600 dark:bg-pink-500/20 dark:text-pink-400 hover:bg-pink-600 hover:text-white', '-')}</td>
                    <td class="py-2.5 px-3 font-bold text-hp-text text-center border-r border-b border-gray-200/80 dark:border-white/10 text-xs">${makeDemoBtn(r.dateStr, 'foreigner', 'Foreigner Guests', r.dayForeigner, 'bg-amber-500/10 text-amber-600 dark:bg-amber-500/20 dark:text-amber-400 hover:bg-amber-600 hover:text-white', '-')}</td>
                    <td class="py-2.5 px-3 font-extrabold text-hp-text text-center border-r border-b border-gray-200/80 dark:border-white/10 bg-[#1c5c3c]/5 dark:bg-[#1c5c3c]/10 text-xs">${makeDemoBtn(r.dateStr, 'all', 'Total Guests', r.dayTotal, 'bg-[#1c5c3c]/15 text-[#1c5c3c] dark:bg-[#4c9a5f]/25 dark:text-[#6ab88c] hover:bg-[#1c5c3c] hover:text-white dark:hover:bg-[#4c9a5f] dark:hover:text-white', '0')}</td>
                </tr>
            `;
        }).join('');

        if (matrixGuestsTableFoot) {
            matrixGuestsTableFoot.innerHTML = `
                <tr class="bg-[#eaf3ed] dark:bg-[#1a231d]">
                    <td class="sticky left-0 z-10 w-[80px] min-w-[80px] py-3 px-3 font-bold uppercase tracking-wider text-hp-text bg-[#e2ede4] dark:bg-[#1a231d] border-r border-b border-gray-200/80 dark:border-white/10 text-center text-xs box-border"></td>
                    <td class="sticky left-[80px] z-10 w-[110px] min-w-[110px] py-3 px-3 text-left font-bold uppercase tracking-wider text-hp-text bg-[#e2ede4] dark:bg-[#1a231d] border-r border-b border-gray-200/80 dark:border-white/10 text-xs shadow-[3px_0_6px_-2px_rgba(0,0,0,0.12)] dark:shadow-[3px_0_6px_-2px_rgba(0,0,0,0.4)] box-border">TOTAL</td>
                    <td class="py-3 px-3 text-center font-bold text-blue-700 dark:text-blue-400 text-xs border-r border-b border-gray-200/80 dark:border-white/10">${makeDemoTotalBtn('male', 'Total Male Guests', grandTotalMale, 'bg-blue-500/15 text-blue-700 dark:bg-blue-500/20 dark:text-blue-400 hover:bg-blue-600 hover:text-white')}</td>
                    <td class="py-3 px-3 text-center font-bold text-pink-700 dark:text-pink-400 text-xs border-r border-b border-gray-200/80 dark:border-white/10">${makeDemoTotalBtn('female', 'Total Female Guests', grandTotalFemale, 'bg-pink-500/15 text-pink-700 dark:bg-pink-500/20 dark:text-pink-400 hover:bg-pink-600 hover:text-white')}</td>
                    <td class="py-3 px-3 text-center font-bold text-amber-700 dark:text-amber-400 text-xs border-r border-b border-gray-200/80 dark:border-white/10">${makeDemoTotalBtn('foreigner', 'Total Foreigner Guests', grandTotalForeigner, 'bg-amber-500/15 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400 hover:bg-amber-600 hover:text-white')}</td>
                    <td class="py-3 px-3 text-center font-extrabold text-hp-green-mid text-xs border-r border-b border-gray-200/80 dark:border-white/10">${makeDemoTotalBtn('all', 'Total Guests (All)', grandTotalAllGuests, 'bg-[#1c5c3c]/15 text-[#1c5c3c] dark:bg-[#4c9a5f]/25 dark:text-[#6ab88c] hover:bg-[#1c5c3c] hover:text-white dark:hover:bg-[#4c9a5f] dark:hover:text-white')}</td>
                </tr>
            `;
        }
    };

    matrixGuestsTableBody?.addEventListener('click', (e) => {
        const btn = e.target.closest('.demo-count-pill-btn');
        if (!btn) return;
        e.preventDefault();
        const dateStr = btn.dataset.demoDate;
        const kind = btn.dataset.demoKind;
        const label = btn.dataset.demoLabel || 'Guests';
        const count = Number(btn.dataset.demoCount) || 0;
        const entries = window.__demoRowEntriesLookup?.[dateStr]?.[kind] || [];

        let formattedDate = dateStr;
        if (dateStr) {
            const parsed = new Date(dateStr + 'T00:00:00');
            if (!isNaN(parsed.getTime())) {
                formattedDate = parsed.toLocaleDateString('en-US', {
                    weekday: 'long',
                    month: 'short',
                    day: 'numeric',
                    year: 'numeric',
                });
            }
        }

        renderMatrixOccModalEntries(
            entries,
            label,
            formattedDate,
            `${count} ${count === 1 ? 'guest' : 'guests'}`,
            `${entries.length} ${entries.length === 1 ? 'reservation' : 'reservations'} recorded on this date`
        );
    });

    matrixGuestsTableFoot?.addEventListener('click', (e) => {
        const btn = e.target.closest('.demo-total-pill-btn');
        if (!btn) return;
        e.preventDefault();
        const kind = btn.dataset.demoKind;
        const label = btn.dataset.demoLabel || 'Total Guests';
        const count = Number(btn.dataset.demoCount) || 0;
        const entries = window.__demoGrandEntriesLookup?.[kind] || [];
        const periodLabel = matrixSubtitlePeriod?.textContent || `${currentMatrixStartDate} to ${currentMatrixEndDate}`;

        renderMatrixOccModalEntries(
            entries,
            label,
            periodLabel,
            `${count} ${count === 1 ? 'guest' : 'guests'}`,
            `${entries.length} ${entries.length === 1 ? 'reservation' : 'reservations'} in selected period`
        );
    });

    const setSubTabActive = (activeBtn, inactiveBtn) => {
        if (activeBtn) {
            activeBtn.classList.remove('text-hp-text-muted', 'hover:bg-glass-hover');
            activeBtn.classList.add('is-active', 'bg-[#1c5c3c]', 'text-white', 'shadow-xs');
        }
        if (inactiveBtn) {
            inactiveBtn.classList.remove('is-active', 'bg-[#1c5c3c]', 'text-white', 'shadow-xs');
            inactiveBtn.classList.add('text-hp-text-muted', 'hover:bg-glass-hover');
        }
    };

    const renderCurrentMatrixView = () => {
        if (currentMatrixView === 'rooms') {
            setSubTabActive(subTabRoomsMatrix, subTabGuestsMatrix);
            if (matrixRoomsContainer) matrixRoomsContainer.classList.remove('hidden');
            if (matrixGuestsContainer) matrixGuestsContainer.classList.add('hidden');
            if (matrixRoomsControlsRow) matrixRoomsControlsRow.classList.remove('hidden');
            if (matrixCurrentViewLabel) matrixCurrentViewLabel.textContent = 'Monthly Room Occupancy';
            renderAmenityMatrix();
        } else {
            setSubTabActive(subTabGuestsMatrix, subTabRoomsMatrix);
            if (matrixRoomsContainer) matrixRoomsContainer.classList.add('hidden');
            if (matrixGuestsContainer) matrixGuestsContainer.classList.remove('hidden');
            if (matrixRoomsControlsRow) matrixRoomsControlsRow.classList.add('hidden');
            if (matrixCurrentViewLabel) matrixCurrentViewLabel.textContent = 'Number of Guests (Demographics)';
            renderGuestsDemographicsMatrix();
        }
    };

    if (subTabRoomsMatrix) {
        subTabRoomsMatrix.addEventListener('click', () => {
            currentMatrixView = 'rooms';
            sessionStorage.setItem('admin_reports_matrix_subview', 'rooms');
            renderMonthQuickTabs();
            renderCurrentMatrixView();
        });
    }

    if (subTabGuestsMatrix) {
        subTabGuestsMatrix.addEventListener('click', () => {
            currentMatrixView = 'guests';
            sessionStorage.setItem('admin_reports_matrix_subview', 'guests');
            renderMonthQuickTabs();
            renderCurrentMatrixView();
        });
    }

    const renderMonthQuickTabs = () => {
        if (!matrixSheetMonthTabs) return;

        const tabs = [];
        const d = new Date();
        for (let i = 5; i >= 0; i--) {
            const targetDate = new Date(d.getFullYear(), d.getMonth() - i, 1);
            const mName = targetDate.toLocaleDateString('en-US', { month: 'long' });
            const year = targetDate.getFullYear();
            const range = getMonthRange(year, targetDate.getMonth());

            const isCurrentRange = range.start === currentMatrixStartDate && range.end === currentMatrixEndDate;

            tabs.push({
                label: `MONTHLY REPORT - ${mName.toUpperCase()}`,
                view: 'rooms',
                range,
                isActive: isCurrentRange && currentMatrixView === 'rooms'
            });

            tabs.push({
                label: `GUESTS - ${mName.toUpperCase()}`,
                view: 'guests',
                range,
                isActive: isCurrentRange && currentMatrixView === 'guests'
            });
        }

        matrixSheetMonthTabs.innerHTML = tabs.map(t => `
            <button type="button" class="matrix-sheet-tab rounded-lg border border-glass-border px-3 py-1.5 text-[0.72rem] font-bold tracking-wide transition-all hover:bg-glass-hover cursor-pointer ${t.isActive ? 'bg-[#1c5c3c] text-white border-[#1c5c3c] shadow-xs' : 'bg-glass text-hp-text'}" 
                data-start="${t.range.start}" data-end="${t.range.end}" data-view="${t.view}">
                ${t.label}
            </button>
        `).join('');

        matrixSheetMonthTabs.querySelectorAll('.matrix-sheet-tab').forEach(btn => {
            btn.addEventListener('click', () => {
                currentMatrixStartDate = btn.dataset.start;
                currentMatrixEndDate = btn.dataset.end;
                currentMatrixView = btn.dataset.view;

                sessionStorage.setItem('admin_reports_matrix_subview', currentMatrixView);
                sessionStorage.setItem('admin_reports_matrix_start_date', currentMatrixStartDate);
                sessionStorage.setItem('admin_reports_matrix_end_date', currentMatrixEndDate);

                if (matrixDateFromInput) matrixDateFromInput.value = currentMatrixStartDate;
                if (matrixDateToInput) matrixDateToInput.value = currentMatrixEndDate;

                updatePresetButtonStyles(null);
                renderMonthQuickTabs();
                renderCurrentMatrixView();
            });
        });
    };

    // Matrix Quick Preset Buttons
    const updatePresetButtonStyles = (activeBtn) => {
        matrixPresetBtns.forEach(p => {
            p.classList.remove('is-active', 'bg-[#1c5c3c]', 'text-white', 'border-[#1c5c3c]');
            p.classList.add('bg-white', 'text-gray-700', 'border-gray-300');
        });
        if (activeBtn) {
            activeBtn.classList.add('is-active', 'bg-[#1c5c3c]', 'text-white', 'border-[#1c5c3c]');
            activeBtn.classList.remove('bg-white', 'text-gray-700', 'border-gray-300');
        }
    };

    // Set initial active preset style
    const savedPreset = sessionStorage.getItem('admin_reports_matrix_preset') || '1m';
    const initialActivePreset = document.querySelector(`.matrix-tab-item[data-matrix-preset="${savedPreset}"]`);
    if (initialActivePreset && (!sessionStorage.getItem('admin_reports_matrix_start_date') || sessionStorage.getItem('admin_reports_matrix_preset'))) {
        updatePresetButtonStyles(initialActivePreset);
    } else {
        updatePresetButtonStyles(null);
    }

    matrixPresetBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            updatePresetButtonStyles(btn);

            const preset = btn.dataset.matrixPreset;
            const today = new Date();

            if (preset === 'today') {
                currentMatrixStartDate = isoDate(today);
                currentMatrixEndDate = isoDate(today);
            } else if (preset === '7d') {
                const past7 = new Date(today.getFullYear(), today.getMonth(), today.getDate() - 6);
                currentMatrixStartDate = isoDate(past7);
                currentMatrixEndDate = isoDate(today);
            } else if (preset === '1m') {
                const range = getMonthRange(today.getFullYear(), today.getMonth());
                currentMatrixStartDate = range.start;
                currentMatrixEndDate = range.end;
            } else if (preset === 'last_month') {
                const range = getMonthRange(today.getFullYear(), today.getMonth() - 1);
                currentMatrixStartDate = range.start;
                currentMatrixEndDate = range.end;
            } else if (preset === '3m') {
                const past3m = new Date(today.getFullYear(), today.getMonth() - 2, 1);
                const rangeEnd = getMonthRange(today.getFullYear(), today.getMonth()).end;
                currentMatrixStartDate = isoDate(past3m);
                currentMatrixEndDate = rangeEnd;
            } else if (preset === '1y') {
                currentMatrixStartDate = `${today.getFullYear()}-01-01`;
                currentMatrixEndDate = `${today.getFullYear()}-12-31`;
            } else if (preset === 'all') {
                currentMatrixStartDate = '2026-01-01';
                currentMatrixEndDate = `${today.getFullYear()}-12-31`;
            }

            sessionStorage.setItem('admin_reports_matrix_start_date', currentMatrixStartDate);
            sessionStorage.setItem('admin_reports_matrix_end_date', currentMatrixEndDate);
            sessionStorage.setItem('admin_reports_matrix_preset', preset);

            if (matrixDateFromInput) matrixDateFromInput.value = currentMatrixStartDate;
            if (matrixDateToInput) matrixDateToInput.value = currentMatrixEndDate;

            renderMonthQuickTabs();
            renderCurrentMatrixView();
        });
    });

    if (matrixApplyDateBtn) {
        matrixApplyDateBtn.addEventListener('click', () => {
            if (matrixDateFromInput && matrixDateFromInput.value) {
                currentMatrixStartDate = matrixDateFromInput.value;
            }
            if (matrixDateToInput && matrixDateToInput.value) {
                currentMatrixEndDate = matrixDateToInput.value;
            }
            sessionStorage.setItem('admin_reports_matrix_start_date', currentMatrixStartDate);
            sessionStorage.setItem('admin_reports_matrix_end_date', currentMatrixEndDate);
            sessionStorage.removeItem('admin_reports_matrix_preset');

            updatePresetButtonStyles(null);
            renderMonthQuickTabs();
            renderCurrentMatrixView();
        });
    }

    // Modal Elements for Columns Customizer
    const matrixColumnsModal = document.getElementById('matrixColumnsModal');
    const openMatrixColumnsModalBtn = document.getElementById('openMatrixColumnsModalBtn');
    const closeMatrixColumnsModalBtn = document.getElementById('closeMatrixColumnsModalBtn');
    const cancelMatrixColumnsModalBtn = document.getElementById('cancelMatrixColumnsModalBtn');
    const applyMatrixColumnsModalBtn = document.getElementById('applyMatrixColumnsModalBtn');
    const matrixAmenitySearchInput = document.getElementById('matrixAmenitySearchInput');
    const matrixActiveColumnsBadge = document.getElementById('matrixActiveColumnsBadge');
    const matrixColumnsSummaryText = document.getElementById('matrixColumnsSummaryText');
    const matrixModalSelectedCount = document.getElementById('matrixModalSelectedCount');
    const matrixQuickResetAllBtn = document.getElementById('matrixQuickResetAllBtn');

    const openColumnsModal = () => {
        if (!matrixColumnsModal) return;
        matrixColumnsModal.classList.remove('opacity-0', 'pointer-events-none');
        matrixColumnsModal.classList.add('opacity-100', 'pointer-events-auto', 'is-open');
        matrixColumnsModal.setAttribute('aria-hidden', 'false');
        const card = matrixColumnsModal.querySelector('.matrix-modal-card');
        if (card) {
            card.classList.remove('scale-95');
            card.classList.add('scale-100');
        }
        if (matrixAmenitySearchInput) {
            matrixAmenitySearchInput.value = '';
            filterAmenityCards('');
            setTimeout(() => matrixAmenitySearchInput.focus(), 50);
        }
        updateMasterAndCategoryCheckboxes();
    };

    const closeColumnsModal = () => {
        if (!matrixColumnsModal) return;
        const card = matrixColumnsModal.querySelector('.matrix-modal-card');
        if (card) {
            card.classList.remove('scale-100');
            card.classList.add('scale-95');
        }
        matrixColumnsModal.classList.remove('opacity-100', 'pointer-events-auto', 'is-open');
        matrixColumnsModal.classList.add('opacity-0', 'pointer-events-none');
        matrixColumnsModal.setAttribute('aria-hidden', 'true');
        window.dispatchEvent(new CustomEvent('modal:closed'));
    };

    const filterAmenityCards = (query) => {
        const q = (query || '').toLowerCase().trim();
        const cards = document.querySelectorAll('.amenity-item-card');
        const categoryBlocks = document.querySelectorAll('.category-group-block');

        cards.forEach(card => {
            const name = card.dataset.amenityName || '';
            const match = !q || name.includes(q);
            card.style.display = match ? 'flex' : 'none';
        });

        categoryBlocks.forEach(block => {
            const visibleCards = block.querySelectorAll('.amenity-item-card:not([style*="display: none"])');
            block.style.display = visibleCards.length > 0 ? 'block' : 'none';
        });
    };

    openMatrixColumnsModalBtn?.addEventListener('click', openColumnsModal);
    closeMatrixColumnsModalBtn?.addEventListener('click', closeColumnsModal);
    cancelMatrixColumnsModalBtn?.addEventListener('click', closeColumnsModal);
    applyMatrixColumnsModalBtn?.addEventListener('click', () => {
        closeColumnsModal();
        renderAmenityMatrix();
    });

    matrixColumnsModal?.addEventListener('click', (e) => {
        if (e.target === matrixColumnsModal) closeColumnsModal();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && matrixColumnsModal && !matrixColumnsModal.classList.contains('pointer-events-none')) {
            closeColumnsModal();
        }
    });

    matrixAmenitySearchInput?.addEventListener('input', (e) => {
        filterAmenityCards(e.target.value);
    });

    // Amenity Checkboxes Event Handlers
    const updateMasterAndCategoryCheckboxes = () => {
        const total = matrixAmenityCheckboxes.length;
        const checkedCount = selectedAmenityIds.size;

        if (matrixActiveColumnsBadge) {
            matrixActiveColumnsBadge.textContent = `${checkedCount} of ${total} Active`;
        }
        if (matrixModalSelectedCount) {
            matrixModalSelectedCount.textContent = checkedCount;
        }
        if (matrixColumnsSummaryText) {
            if (checkedCount === total) {
                matrixColumnsSummaryText.textContent = `Showing all ${total} amenities`;
            } else if (checkedCount === 0) {
                matrixColumnsSummaryText.textContent = `No amenities selected (0 visible)`;
            } else {
                matrixColumnsSummaryText.textContent = `Custom view: ${checkedCount} of ${total} amenities active`;
            }
        }

        if (matrixToggleAllCheckbox) {
            matrixToggleAllCheckbox.checked = checkedCount === total;
            matrixToggleAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < total;
        }

        matrixCategoryCheckboxes.forEach(catCb => {
            const cat = catCb.dataset.category;
            const catCbs = Array.from(matrixAmenityCheckboxes).filter(cb => cb.dataset.category === cat);
            const catChecked = catCbs.filter(cb => selectedAmenityIds.has(String(cb.value))).length;
            catCb.checked = catChecked === catCbs.length && catCbs.length > 0;
            catCb.indeterminate = catChecked > 0 && catChecked < catCbs.length;
        });
    };

    if (matrixToggleAllCheckbox) {
        matrixToggleAllCheckbox.addEventListener('change', () => {
            const checked = matrixToggleAllCheckbox.checked;
            matrixAmenityCheckboxes.forEach(cb => {
                cb.checked = checked;
                if (checked) {
                    selectedAmenityIds.add(String(cb.value));
                } else {
                    selectedAmenityIds.delete(String(cb.value));
                }
            });
            matrixCategoryCheckboxes.forEach(catCb => catCb.checked = checked);
            updateMasterAndCategoryCheckboxes();
            renderAmenityMatrix();
        });
    }

    matrixCategoryCheckboxes.forEach(catCb => {
        catCb.addEventListener('change', () => {
            const cat = catCb.dataset.category;
            const checked = catCb.checked;
            matrixAmenityCheckboxes.forEach(cb => {
                if (cb.dataset.category === cat) {
                    cb.checked = checked;
                    if (checked) {
                        selectedAmenityIds.add(String(cb.value));
                    } else {
                        selectedAmenityIds.delete(String(cb.value));
                    }
                }
            });
            updateMasterAndCategoryCheckboxes();
            renderAmenityMatrix();
        });
    });

    matrixAmenityCheckboxes.forEach(cb => {
        cb.addEventListener('change', () => {
            const id = String(cb.value);
            if (cb.checked) {
                selectedAmenityIds.add(id);
            } else {
                selectedAmenityIds.delete(id);
            }
            updateMasterAndCategoryCheckboxes();
            renderAmenityMatrix();
        });
    });

    if (matrixSelectAllBtn) {
        matrixSelectAllBtn.addEventListener('click', () => {
            matrixAmenityCheckboxes.forEach(cb => {
                cb.checked = true;
                selectedAmenityIds.add(String(cb.value));
            });
            updateMasterAndCategoryCheckboxes();
            renderAmenityMatrix();
        });
    }

    if (matrixClearAllBtn) {
        matrixClearAllBtn.addEventListener('click', () => {
            matrixAmenityCheckboxes.forEach(cb => {
                cb.checked = false;
                selectedAmenityIds.delete(String(cb.value));
            });
            updateMasterAndCategoryCheckboxes();
            renderAmenityMatrix();
        });
    }

    if (matrixQuickResetAllBtn) {
        matrixQuickResetAllBtn.addEventListener('click', () => {
            matrixAmenityCheckboxes.forEach(cb => {
                cb.checked = true;
                selectedAmenityIds.add(String(cb.value));
            });
            updateMasterAndCategoryCheckboxes();
            renderAmenityMatrix();
        });
    }

    // ==========================================
    // MATRIX EXCEL (.XLSX) & CSV EXPORT ENGINE
    // ==========================================
    function exportMatrixToExcel() {
        const dateList = getDatesInRange(currentMatrixStartDate, currentMatrixEndDate);
        if (dateList.length === 0) {
            alert('No data to export.');
            return;
        }

        const xlsxLib = (typeof XLSX !== 'undefined' && XLSX && XLSX.utils) ? XLSX : (window.XLSX || {});
        if (!xlsxLib || !xlsxLib.utils) {
            alert('Excel generator is not ready. Downloading CSV fallback instead.');
            if (exportMatrixCsvBtn) exportMatrixCsvBtn.click();
            return;
        }

        const dStart = new Date(currentMatrixStartDate + 'T00:00:00');
        const dEnd = new Date(currentMatrixEndDate + 'T00:00:00');
        const startMonthName = dStart.toLocaleDateString('en-US', { month: 'long' });
        const startYear = dStart.getFullYear();
        const endMonthName = dEnd.toLocaleDateString('en-US', { month: 'long' });
        const endYear = dEnd.getFullYear();
        const monthLabelText = (startMonthName === endMonthName && startYear === endYear)
            ? `${startMonthName.toUpperCase()} ${startYear}`
            : `${dStart.toLocaleDateString('en-US', { month: 'short' }).toUpperCase()} ${startYear} - ${dEnd.toLocaleDateString('en-US', { month: 'short' }).toUpperCase()} ${endYear}`;

        const wb = xlsxLib.utils.book_new();

        // 1. Build Room / Amenity Matrix Sheet (Matching Image 3 template)
        const visibleAmenities = allAmenities.filter(a => selectedAmenityIds.has(String(a.id)));
        const { rows, columnTotals, grandTotalCheckIn, grandTotalOvernight, grandTotalRoomsOccupied } = computeMatrixData(dateList, selectedAmenityIds);

        const roomSheetData = [];

        // Row 1: Super Header Row (0-indexed row 0)
        // Cell A1 displays the month (e.g. SEPTEMBER 2026)
        const superHeader = [monthLabelText, 'DAY', 'ROOM IDENTIFICATION'];
        for (let i = 1; i < visibleAmenities.length; i++) {
            superHeader.push('');
        }
        superHeader.push('NUMBER OF');
        superHeader.push('NUMBER OF');
        superHeader.push('NUMBER OF ROOMS');
        roomSheetData.push(superHeader);

        // Row 2: Sub Header Row (0-indexed row 1)
        // Cell A2 displays DATE
        const subHeader = ['DATE', ''];
        visibleAmenities.forEach(a => {
            subHeader.push(a.name.toUpperCase());
        });
        subHeader.push('GUEST CHECK IN');
        subHeader.push('GUESTS STAYED OVERNIGHT');
        subHeader.push('OCCUPIED');
        roomSheetData.push(subHeader);

        // Daily Data Rows (0-indexed rows 2 onwards)
        rows.forEach(r => {
            const rowArr = [
                r.dayNum,
                r.dayName
            ];
            visibleAmenities.forEach(a => {
                const count = r.amenityGuestsMap[String(a.id)];
                rowArr.push(count > 0 ? count : '');
            });
            rowArr.push(r.dayGuestsCheckIn || 0);
            rowArr.push(r.dayGuestsOvernight || 0);
            rowArr.push(r.dayRoomsOccupied || 0);
            roomSheetData.push(rowArr);
        });

        // Total Row
        const totalRowArr = ['TOTAL', ''];
        visibleAmenities.forEach(a => {
            const colTot = columnTotals[String(a.id)];
            totalRowArr.push(colTot > 0 ? colTot : 0);
        });
        totalRowArr.push(grandTotalCheckIn, grandTotalOvernight, grandTotalRoomsOccupied);
        roomSheetData.push(totalRowArr);

        const wsRooms = xlsxLib.utils.aoa_to_sheet(roomSheetData);

        // Column Widths for Room Matrix Sheet (Eliminates header truncation)
        wsRooms['!cols'] = [
            { wch: Math.max(monthLabelText.length + 3, 16) }, // Month & DATE
            { wch: 15 }, // DAY
            ...visibleAmenities.map(a => ({
                wch: Math.max(String(a.name).length + 4, 12)
            })),
            { wch: 18 }, // NUMBER OF / GUEST CHECK IN
            { wch: 26 }, // NUMBER OF / GUESTS STAYED OVERNIGHT
            { wch: 18 }, // NUMBER OF ROOMS / OCCUPIED
        ];

        // Cell Merges for Room Matrix Sheet
        const numAmenities = visibleAmenities.length;
        const superRowIdx = 0;
        const subRowIdx = 1;
        const totalRowIdx = 2 + rows.length;

        const roomMerges = [
            { s: { r: superRowIdx, c: 1 }, e: { r: subRowIdx, c: 1 } }, // DAY
            { s: { r: totalRowIdx, c: 0 }, e: { r: totalRowIdx, c: 1 } } // TOTAL label
        ];
        if (numAmenities > 1) {
            roomMerges.push({
                s: { r: superRowIdx, c: 2 },
                e: { r: superRowIdx, c: 1 + numAmenities }
            });
        }
        wsRooms['!merges'] = roomMerges;

        // 2. Build Guests Demographics Sheet
        const { rows: guestRows, grandTotalMale, grandTotalFemale, grandTotalForeigner, grandTotalAllGuests } = computeGuestsDemographicsData(dateList);
        const guestsSheetData = [];
        guestsSheetData.push([monthLabelText, 'DAY', 'MALE', 'FEMALE', 'FOREIGNER', 'TOTAL']);
        guestsSheetData.push(['DATE', '', '', '', '', '']);

        guestRows.forEach(r => {
            guestsSheetData.push([
                r.dayNum,
                r.dayName,
                r.dayMale,
                r.dayFemale,
                r.dayForeigner,
                r.dayTotal
            ]);
        });
        guestsSheetData.push(['TOTAL', '', grandTotalMale, grandTotalFemale, grandTotalForeigner, grandTotalAllGuests]);

        const wsGuests = xlsxLib.utils.aoa_to_sheet(guestsSheetData);
        wsGuests['!cols'] = [
            { wch: Math.max(monthLabelText.length + 3, 16) },  // Month & DATE
            { wch: 15 }, // DAY
            { wch: 14 }, // MALE
            { wch: 14 }, // FEMALE
            { wch: 16 }, // FOREIGNER
            { wch: 16 }  // TOTAL
        ];
        wsGuests['!merges'] = [
            { s: { r: 0, c: 1 }, e: { r: 1, c: 1 } }, // DAY
            { s: { r: 0, c: 2 }, e: { r: 1, c: 2 } }, // MALE
            { s: { r: 0, c: 3 }, e: { r: 1, c: 3 } }, // FEMALE
            { s: { r: 0, c: 4 }, e: { r: 1, c: 4 } }, // FOREIGNER
            { s: { r: 0, c: 5 }, e: { r: 1, c: 5 } }, // TOTAL
            { s: { r: 2 + guestRows.length, c: 0 }, e: { r: 2 + guestRows.length, c: 1 } } // TOTAL label
        ];

        // Format sheet titles (matching Image 3 tabs like "MONTHLY REPORT-JUNE" and "GUESTS-JUNE")
        const roomsSheetTitle = `MONTHLY REPORT-${startMonthName.toUpperCase()}`.substring(0, 31);
        const guestsSheetTitle = `GUESTS-${startMonthName.toUpperCase()}`.substring(0, 31);

        if (currentMatrixView === 'guests') {
            xlsxLib.utils.book_append_sheet(wb, wsGuests, guestsSheetTitle);
            xlsxLib.utils.book_append_sheet(wb, wsRooms, roomsSheetTitle);
        } else {
            xlsxLib.utils.book_append_sheet(wb, wsRooms, roomsSheetTitle);
            xlsxLib.utils.book_append_sheet(wb, wsGuests, guestsSheetTitle);
        }

        const fileName = `Hinaguan_Park_Amenity_Monitoring_Matrix_${currentMatrixStartDate}_${currentMatrixEndDate}.xlsx`;
        xlsxLib.writeFile(wb, fileName);
    }

    if (exportMatrixExcelBtn) {
        exportMatrixExcelBtn.addEventListener('click', exportMatrixToExcel);
    }

    // Matrix CSV Export
    if (exportMatrixCsvBtn) {
        exportMatrixCsvBtn.addEventListener('click', () => {
            const dateList = getDatesInRange(currentMatrixStartDate, currentMatrixEndDate);
            if (dateList.length === 0) {
                alert('No data to export.');
                return;
            }

            if (currentMatrixView === 'guests') {
                const { rows, grandTotalMale, grandTotalFemale, grandTotalForeigner, grandTotalAllGuests } = computeGuestsDemographicsData(dateList);
                let csv = '\uFEFF';
                csv += 'DATE,DAY,MALE,FEMALE,FOREIGNER,TOTAL\n';
                rows.forEach(r => {
                    csv += [r.dayNum, `"${r.dayName}"`, r.dayMale, r.dayFemale, r.dayForeigner, r.dayTotal].join(',') + '\n';
                });
                csv += ['TOTAL', '', grandTotalMale, grandTotalFemale, grandTotalForeigner, grandTotalAllGuests].join(',') + '\n';

                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                const url = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.setAttribute('href', url);
                link.setAttribute('download', `Hinaguan_Park_Number_of_Guests_${currentMatrixStartDate}_${currentMatrixEndDate}.csv`);
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                return;
            }

            // Room / Amenity Matrix CSV Export
            const visibleAmenities = allAmenities.filter(a => selectedAmenityIds.has(String(a.id)));
            const { rows, columnTotals, grandTotalCheckIn, grandTotalOvernight, grandTotalRoomsOccupied } = computeMatrixData(dateList, selectedAmenityIds);

            let csv = '\uFEFF';
            const superHeaderCols = ['DATE', 'DAY', '"ROOM IDENTIFICATION"', ...Array(Math.max(visibleAmenities.length - 1, 0)).fill('""'), '"NUMBER OF"', '"NUMBER OF"', '"NUMBER OF ROOMS"'];
            const subHeaderCols = ['""', '""', ...visibleAmenities.map(a => `"${a.name.replace(/"/g, '""')}"`), '"GUEST CHECK IN"', '"GUESTS STAYED OVERNIGHT"', '"OCCUPIED"'];
            csv += superHeaderCols.join(',') + '\n';
            csv += subHeaderCols.join(',') + '\n';

            rows.forEach(r => {
                const amenityValues = visibleAmenities.map(a => {
                    const val = r.amenityGuestsMap[String(a.id)];
                    return val > 0 ? val : 0;
                });
                const line = [r.dayNum, `"${r.dayName}"`, ...amenityValues, r.dayGuestsCheckIn, r.dayGuestsOvernight, r.dayRoomsOccupied];
                csv += line.join(',') + '\n';
            });

            const totalAmenityValues = visibleAmenities.map(a => columnTotals[String(a.id)] || 0);
            const totalRow = ['TOTAL', '', ...totalAmenityValues, grandTotalCheckIn, grandTotalOvernight, grandTotalRoomsOccupied];
            csv += totalRow.join(',') + '\n';

            const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.setAttribute('href', url);
            link.setAttribute('download', `Hinaguan_Park_Amenity_Monitoring_Matrix_${currentMatrixStartDate}_${currentMatrixEndDate}.csv`);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        });
    }

    // Matrix Clean Print / PDF Export (Table & Data Only)
    function printMatrixReport() {
        const dateList = getDatesInRange(currentMatrixStartDate, currentMatrixEndDate);
        if (dateList.length === 0) {
            alert('No data to export or print.');
            return;
        }

        const dStart = new Date(currentMatrixStartDate + 'T00:00:00');
        const dEnd = new Date(currentMatrixEndDate + 'T00:00:00');
        const startMonthName = dStart.toLocaleDateString('en-US', { month: 'long' });
        const startYear = dStart.getFullYear();
        const endMonthName = dEnd.toLocaleDateString('en-US', { month: 'long' });
        const endYear = dEnd.getFullYear();
        const monthLabelText = (startMonthName === endMonthName && startYear === endYear)
            ? `${startMonthName.toUpperCase()} ${startYear}`
            : `${dStart.toLocaleDateString('en-US', { month: 'short' }).toUpperCase()} ${startYear} - ${dEnd.toLocaleDateString('en-US', { month: 'short' }).toUpperCase()} ${endYear}`;

        let tableHtml = '';
        let titleLabel = '';

        if (currentMatrixView === 'guests') {
            titleLabel = 'Daily Guests Demographics Matrix';
            const { rows: guestRows, grandTotalMale, grandTotalFemale, grandTotalForeigner, grandTotalAllGuests } = computeGuestsDemographicsData(dateList);

            tableHtml = `
                <table class="print-matrix-table">
                    <thead>
                        <tr style="background-color: #1c5c3c; color: #ffffff;">
                            <th style="width: 70px; font-weight: bold;">${monthLabelText}</th>
                            <th rowspan="2" style="width: 110px; font-weight: bold;">DAY</th>
                            <th rowspan="2" style="font-weight: bold;">MALE</th>
                            <th rowspan="2" style="font-weight: bold;">FEMALE</th>
                            <th rowspan="2" style="font-weight: bold;">FOREIGNER</th>
                            <th rowspan="2" style="font-weight: bold; background-color: #15462e;">TOTAL GUESTS</th>
                        </tr>
                        <tr style="background-color: #246b47; color: #ffffff;">
                            <th style="font-weight: bold;">DATE</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${guestRows.map((r, idx) => `
                            <tr style="background-color: ${idx % 2 === 0 ? '#ffffff' : '#f9fafb'};">
                                <td style="font-weight: bold;">${r.dayNum}</td>
                                <td>${r.dayName}</td>
                                <td>${r.dayMale > 0 ? r.dayMale : '-'}</td>
                                <td>${r.dayFemale > 0 ? r.dayFemale : '-'}</td>
                                <td>${r.dayForeigner > 0 ? r.dayForeigner : '-'}</td>
                                <td style="font-weight: bold; background-color: #f0fdf4;">${r.dayTotal > 0 ? r.dayTotal : 0}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                    <tfoot>
                        <tr style="background-color: #eaf3ed; font-weight: bold; border-top: 2px solid #1c5c3c;">
                            <td colspan="2" style="text-align: center; font-weight: bold;">TOTAL</td>
                            <td>${grandTotalMale}</td>
                            <td>${grandTotalFemale}</td>
                            <td>${grandTotalForeigner}</td>
                            <td style="font-weight: bold; background-color: #dcfce7;">${grandTotalAllGuests}</td>
                        </tr>
                    </tfoot>
                </table>
            `;
        } else {
            titleLabel = 'Daily Amenity & Room Occupancy Matrix';
            const visibleAmenities = allAmenities.filter(a => selectedAmenityIds.has(String(a.id)));
            const { rows, columnTotals, grandTotalCheckIn, grandTotalOvernight, grandTotalRoomsOccupied } = computeMatrixData(dateList, selectedAmenityIds);

            tableHtml = `
                <table class="print-matrix-table">
                    <thead>
                        <tr style="background-color: #1c5c3c; color: #ffffff;">
                            <th style="width: 55px; font-weight: bold; font-size: 7pt;">${monthLabelText}</th>
                            <th rowspan="2" style="width: 80px; font-weight: bold;">DAY</th>
                            <th colspan="${visibleAmenities.length}" style="font-weight: bold; letter-spacing: 0.5px;">ROOM / AMENITY IDENTIFICATION</th>
                            <th style="width: 75px; font-weight: bold;">NUMBER OF</th>
                            <th style="width: 85px; font-weight: bold;">NUMBER OF</th>
                            <th style="width: 75px; font-weight: bold;">NUMBER OF ROOMS</th>
                        </tr>
                        <tr style="background-color: #246b47; color: #ffffff;">
                            <th style="font-weight: bold;">DATE</th>
                            ${visibleAmenities.map(a => `<th style="font-size: 6.5pt; font-weight: bold; padding: 3px 1px;">${a.name.toUpperCase()}</th>`).join('')}
                            <th style="font-size: 6.5pt; font-weight: bold;">GUEST CHECK IN</th>
                            <th style="font-size: 6.5pt; font-weight: bold;">GUESTS STAYED OVERNIGHT</th>
                            <th style="font-size: 6.5pt; font-weight: bold;">OCCUPIED</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rows.map((r, idx) => `
                            <tr style="background-color: ${idx % 2 === 0 ? '#ffffff' : '#f9fafb'};">
                                <td style="font-weight: bold;">${r.dayNum}</td>
                                <td style="font-size: 7pt;">${r.dayName}</td>
                                ${visibleAmenities.map(a => {
                const val = r.amenityGuestsMap[String(a.id)];
                const details = (r.amenityDetailsMap && r.amenityDetailsMap[String(a.id)] && r.amenityDetailsMap[String(a.id)].length > 0)
                    ? r.amenityDetailsMap[String(a.id)].join(' • ')
                    : '';
                const titleAttr = details ? `title="${details.replace(/"/g, '&quot;')}"` : '';
                return `<td style="${val > 0 ? 'font-weight: bold; background-color: #e8f5e9;' : 'color: #999;'}" ${titleAttr}>${val > 0 ? val : '-'}</td>`;
            }).join('')}
                                <td style="font-weight: 600;">${r.dayGuestsCheckIn > 0 ? r.dayGuestsCheckIn : '-'}</td>
                                <td style="font-weight: 600;">${r.dayGuestsOvernight > 0 ? r.dayGuestsOvernight : '-'}</td>
                                <td style="font-weight: 600;">${r.dayRoomsOccupied > 0 ? r.dayRoomsOccupied : '0'}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                    <tfoot>
                        <tr style="background-color: #eaf3ed; font-weight: bold; border-top: 2px solid #1c5c3c;">
                            <td colspan="2" style="text-align: center; font-weight: bold;">TOTAL</td>
                            ${visibleAmenities.map(a => {
                const tot = columnTotals[String(a.id)];
                return `<td style="font-weight: bold;">${tot > 0 ? tot : 0}</td>`;
            }).join('')}
                            <td style="font-weight: bold;">${grandTotalCheckIn}</td>
                            <td style="font-weight: bold;">${grandTotalOvernight}</td>
                            <td style="font-weight: bold;">${grandTotalRoomsOccupied}</td>
                        </tr>
                    </tfoot>
                </table>
                <p style="margin: 6px 0 0 0; font-size: 6.5pt; color: #555; font-style: italic;">
                    * Note: For multi-room group bookings, guests are allocated evenly across the occupied rooms so row room counts directly match the Number of Guest Check In.
                </p>
            `;
        }

        const printDoc = `<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Hinaguan Nature Park — ${titleLabel}</title>
    <style>
        @page {
            size: landscape;
            margin: 6mm 8mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #000000;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 7.5pt;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            border-bottom: 2px solid #1c5c3c;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }
        .report-title-box h1 {
            margin: 0;
            font-size: 13pt;
            font-weight: bold;
            color: #1c5c3c;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .report-title-box p {
            margin: 2px 0 0 0;
            font-size: 8.5pt;
            color: #444;
        }
        .report-meta-box {
            text-align: right;
            font-size: 7.5pt;
            color: #333;
            line-height: 1.35;
        }
        table.print-matrix-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }
        table.print-matrix-table th,
        table.print-matrix-table td {
            border: 1px solid #777;
            padding: 2.5px 1.5px;
            text-align: center;
            vertical-align: middle;
            font-size: 7pt;
        }
        table.print-matrix-table thead th {
            border: 1px solid #1c5c3c;
        }
        table.print-matrix-table tfoot td {
            border-top: 2px solid #1c5c3c;
            border-bottom: 2px solid #1c5c3c;
        }
    </style>
</head>
<body>
    <div class="report-header">
        <div class="report-title-box">
            <h1>Hinaguan Nature Park</h1>
            <p>${titleLabel}</p>
        </div>
        <div class="report-meta-box">
            <div><strong>Month:</strong> ${monthLabelText}</div>
            <div><strong>Reporting Period:</strong> ${currentMatrixStartDate} to ${currentMatrixEndDate}</div>
        </div>
    </div>
    ${tableHtml}
</body>
</html>`;

        const iframe = document.createElement('iframe');
        iframe.style.position = 'fixed';
        iframe.style.right = '0';
        iframe.style.bottom = '0';
        iframe.style.width = '0';
        iframe.style.height = '0';
        iframe.style.border = '0';
        document.body.appendChild(iframe);

        const doc = iframe.contentWindow.document;
        doc.open();
        doc.write(printDoc);
        doc.close();

        iframe.contentWindow.focus();
        setTimeout(() => {
            iframe.contentWindow.print();
            setTimeout(() => {
                if (document.body.contains(iframe)) {
                    document.body.removeChild(iframe);
                }
            }, 1000);
        }, 300);
    }

    if (printMatrixPdfBtn) {
        printMatrixPdfBtn.addEventListener('click', printMatrixReport);
    }

    // Initial render of Matrix Table and Tabs
    renderMonthQuickTabs();
    renderCurrentMatrixView();

    const matchesFilter = (row) => {
        const amenity = (row.amenities || row.dataset?.amenity || '').toLowerCase();
        const status = (row.status || row.dataset?.status || '').toLowerCase();
        const checkin = row.check_in || row.dataset?.checkin;
        const rowSession = (row.session || row.dataset?.session || '').toLowerCase();

        const amenityMatch = !amenityFilter || amenityFilter.value === 'all' || amenity.includes(amenityFilter.value.toLowerCase());
        const statusMatch = !statusFilter || statusFilter.value === 'all' || status === statusFilter.value.toLowerCase();

        let dateMatch = true;
        if (appliedStartDate || appliedEndDate) {
            if (checkin) {
                const checkinDay = String(checkin).slice(0, 10);
                if (appliedStartDate && appliedEndDate) {
                    dateMatch = checkinDay >= appliedStartDate && checkinDay <= appliedEndDate;
                } else if (appliedStartDate) {
                    dateMatch = checkinDay === appliedStartDate;
                } else if (appliedEndDate) {
                    dateMatch = checkinDay <= appliedEndDate;
                }
            } else {
                dateMatch = false;
            }
        }

        let sessionMatch = true;
        if (appliedSession) {
            sessionMatch = rowSession === appliedSession;
        }

        return amenityMatch && statusMatch && dateMatch && sessionMatch;
    };

    const getFilteredRows = () => {
        return rawRows.filter(matchesFilter);
    };

    const formatMoney = (val) => '₱' + Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const renderTopAmenities = (filteredRows) => {
        const container = document.getElementById('topAmenitiesContainer');
        if (!container) return;

        const counts = {};
        filteredRows.forEach(row => {
            if (row.amenities && row.amenities !== 'None') {
                const amenities = row.amenities.split(', ');
                amenities.forEach(a => {
                    counts[a] = (counts[a] || 0) + 1;
                });
            }
        });

        const sorted = Object.entries(counts).sort((a, b) => b[1] - a[1]).slice(0, 5);
        const max = sorted.length > 0 ? sorted[0][1] : 1;

        container.innerHTML = '';
        if (sorted.length === 0) {
            container.innerHTML = '<p class="py-4 text-center text-xs text-hp-text-muted">No amenities reserved in this period.</p>';
            return;
        }

        sorted.forEach(([name, count]) => {
            const pct = Math.round((count / max) * 100);
            container.innerHTML += `
                <div class="flex flex-col gap-1">
                    <div class="flex justify-between text-xs font-semibold">
                        <span class="text-hp-text">${name}</span>
                        <span class="text-hp-green-mid font-bold">${count}</span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-glass-hover">
                        <div class="h-full rounded-full bg-[#1c5c3c] transition-all duration-500" style="width: ${pct}%"></div>
                    </div>
                </div>
            `;
        });
    };

    const renderPeakDays = (filteredRows) => {
        const container = document.getElementById('peakDaysContainer');
        if (!container) return;

        const days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        const counts = { 'Sun': 0, 'Mon': 0, 'Tue': 0, 'Wed': 0, 'Thu': 0, 'Fri': 0, 'Sat': 0 };

        filteredRows.forEach(row => {
            if (row.check_in) {
                const d = new Date(row.check_in);
                if (!isNaN(d.getTime())) {
                    counts[days[d.getDay()]] += 1;
                }
            }
        });

        const max = Math.max(...Object.values(counts), 1);
        container.innerHTML = '';

        days.forEach(day => {
            const pct = Math.round((counts[day] / max) * 100);
            container.innerHTML += `
                <div class="flex flex-1 flex-col items-center gap-2">
                    <span class="text-[0.7rem] font-bold text-hp-text">${counts[day]}</span>
                    <div class="h-24 w-full max-w-[28px] overflow-hidden rounded-t-lg bg-glass-hover flex items-end">
                        <div class="w-full rounded-t-lg bg-[#1c5c3c] transition-all duration-500" style="height: ${pct}%"></div>
                    </div>
                    <span class="text-[0.7rem] font-semibold text-hp-text-muted">${day}</span>
                </div>
            `;
        });
    };

    let revenueChart = null;
    let donutChart = null;
    let staffCollectionsChart = null;

    const updateCharts = (filteredRows) => {
        if (typeof Chart === 'undefined') return;

        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        const textColor = isDark ? '#9baaa1' : '#5c6b62';
        const gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.07)';

        Chart.defaults.color = textColor;
        Chart.defaults.font.family = "'Montserrat', sans-serif";

        // 1. Revenue Chart (grouped by check-in date)
        const dateRevenueMap = {};
        filteredRows.forEach(r => {
            if (r.check_in) {
                const dateKey = String(r.check_in).slice(0, 10);
                dateRevenueMap[dateKey] = (dateRevenueMap[dateKey] || 0) + Number(r.amount || 0);
            }
        });

        const sortedDates = Object.keys(dateRevenueMap).sort();
        const labels = sortedDates.length > 0 ? sortedDates : ['No Data'];
        const values = sortedDates.length > 0 ? sortedDates.map(d => dateRevenueMap[d]) : [0];

        const ctxRev = document.getElementById('revenueChart');
        if (ctxRev) {
            if (revenueChart) revenueChart.destroy();
            const gradient = ctxRev.getContext('2d').createLinearGradient(0, 0, 0, 300);
            gradient.addColorStop(0, isDark ? 'rgba(28,92,60,0.5)' : 'rgba(28,92,60,0.35)');
            gradient.addColorStop(1, isDark ? 'rgba(28,92,60,0.05)' : 'rgba(28,92,60,0.02)');

            revenueChart = new Chart(ctxRev, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Revenue (₱)',
                        data: values,
                        borderColor: isDark ? '#4c9a5f' : '#1c5c3c',
                        backgroundColor: gradient,
                        borderWidth: 2.5,
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: isDark ? '#4c9a5f' : '#1c5c3c',
                        pointBorderColor: '#ffffff',
                        pointRadius: 4,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false } },
                        y: {
                            grid: { color: gridColor },
                            ticks: {
                                callback: (v) => {
                                    if (v >= 1000) {
                                        const k = v / 1000;
                                        return '₱' + (Number.isInteger(k) ? k : k.toFixed(1).replace(/\.0$/, '')) + 'k';
                                    }
                                    return '₱' + v;
                                }
                            }
                        }
                    }
                }
            });
        }
    };

    const updatePrintLabels = (filteredRows) => {
        const printAmenityLabel = document.getElementById('printAmenityLabel');
        const printStatusLabel = document.getElementById('printStatusLabel');
        const printDateRangeLabel = document.getElementById('printDateRangeLabel');
        const printSessionLabel = document.getElementById('printSessionLabel');
        const printTimestamp = document.getElementById('printGeneratedTimestamp');
        const printKpiRes = document.getElementById('printKpiRes');
        const printKpiRev = document.getElementById('printKpiRev');
        const printKpiStaffRev = document.getElementById('printKpiStaffRev');
        const printKpiGuests = document.getElementById('printKpiGuests');

        if (printAmenityLabel) {
            printAmenityLabel.textContent = amenityFilter && amenityFilter.value !== 'all' ? amenityFilter.value : 'All Amenities';
        }
        if (printStatusLabel) {
            printStatusLabel.textContent = statusFilter && statusFilter.value !== 'all' ? statusFilter.value : 'All Statuses';
        }
        if (printDateRangeLabel) {
            let label = 'All Time';
            if (appliedStartDate && appliedEndDate) {
                if (appliedStartDate === defaultStartDate && appliedEndDate === defaultEndDate) {
                    label = `This Month (${appliedStartDate} to ${appliedEndDate})`;
                } else {
                    label = `${appliedStartDate} to ${appliedEndDate}`;
                }
            } else if (appliedStartDate) {
                label = `From ${appliedStartDate}`;
            } else if (appliedEndDate) {
                label = `Until ${appliedEndDate}`;
            }
            printDateRangeLabel.textContent = label;
        }

        if (printSessionLabel) {
            if (appliedSession === 'daytime') {
                printSessionLabel.textContent = 'Daytime (08:00 AM – 05:00 PM)';
            } else if (appliedSession === 'overnight') {
                printSessionLabel.textContent = 'Overnight (Evening Session)';
            } else {
                printSessionLabel.textContent = '24 Hours (All Sessions)';
            }
        }

        if (printTimestamp) {
            const cur = new Date();
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const m = months[cur.getMonth()];
            const d = String(cur.getDate()).padStart(2, '0');
            const y = cur.getFullYear();
            let hours = cur.getHours();
            const ampm = hours >= 12 ? 'PM' : 'AM';
            hours = hours % 12 || 12;
            const mins = String(cur.getMinutes()).padStart(2, '0');
            printTimestamp.textContent = `${m} ${d}, ${y} • ${hours}:${mins} ${ampm}`;
        }

        if (printKpiRes) printKpiRes.textContent = filteredRows.length;
        if (printKpiRev) {
            const totalRev = filteredRows.reduce((acc, r) => acc + Number(r.amount || 0), 0);
            printKpiRev.textContent = formatMoney(totalRev);
        }
        if (printKpiGuests) {
            const totalG = filteredRows.reduce((acc, r) => acc + Number(r.guests || 0), 0);
            printKpiGuests.textContent = totalG;
        }

        const filteredStaff = getFilteredStaffCollections();
        const totalStaffRev = filteredStaff.reduce((sum, s) => sum + Number(s.payment_amount || 0), 0);
        if (printKpiStaffRev) {
            printKpiStaffRev.textContent = formatMoney(totalStaffRev);
        }

        // Render Clean Black & White Staff Doings Table in Print
        const printStaffTbody = document.getElementById('printStaffCollectionsTableBody');
        const printStaffTfoot = document.getElementById('printStaffCollectionsTableFoot');
        if (printStaffTbody) {
            if (filteredStaff.length === 0) {
                printStaffTbody.innerHTML = `
                    <tr>
                        <td colspan="4" style="padding: 6px 8px; text-align: center; font-style: italic; color: #52525b; border-bottom: 1px solid #d4d4d8;">
                            No staff collections recorded for the selected filter period and session.
                        </td>
                    </tr>
                `;
                if (printStaffTfoot) printStaffTfoot.innerHTML = '';
            } else {
                const staffMap = {};
                filteredStaff.forEach(log => {
                    const name = log.staff_name || 'Staff User';
                    if (!staffMap[name]) {
                        staffMap[name] = { name: name, count: 0, total: 0 };
                    }
                    staffMap[name].count += 1;
                    staffMap[name].total += Number(log.payment_amount || 0);
                });

                const sortedStaff = Object.values(staffMap).sort((a, b) => b.total - a.total);
                let rowsHtml = '';
                sortedStaff.forEach((st, idx) => {
                    const pct = totalStaffRev > 0 ? ((st.total / totalStaffRev) * 100).toFixed(1) : '0.0';
                    rowsHtml += `
                        <tr style="border-bottom: 1px solid #e4e4e7;">
                            <td style="padding: 4px 6px; border-right: 1px solid #e4e4e7; font-weight: 600; color: #18181b;">
                                ${idx + 1}. ${st.name}
                            </td>
                            <td style="padding: 4px 6px; border-right: 1px solid #e4e4e7; text-align: center; color: #27272a;">
                                ${st.count} ${st.count === 1 ? 'transaction' : 'transactions'}
                            </td>
                            <td style="padding: 4px 6px; border-right: 1px solid #e4e4e7; text-align: right; font-weight: 600; color: #18181b;">
                                ${formatMoney(st.total)}
                            </td>
                            <td style="padding: 4px 6px; text-align: right; color: #52525b;">
                                ${pct}%
                            </td>
                        </tr>
                    `;
                });
                printStaffTbody.innerHTML = rowsHtml;

                if (printStaffTfoot) {
                    printStaffTfoot.innerHTML = `
                        <tr>
                            <td style="padding: 5px 6px; border-right: 1px solid #e4e4e7; text-transform: uppercase;">Total Staff Collections</td>
                            <td style="padding: 5px 6px; border-right: 1px solid #e4e4e7; text-align: center;">${filteredStaff.length} transactions</td>
                            <td style="padding: 5px 6px; border-right: 1px solid #e4e4e7; text-align: right;">${formatMoney(totalStaffRev)}</td>
                            <td style="padding: 5px 6px; text-align: right;">100.0%</td>
                        </tr>
                    `;
                }
            }
        }
    };

    const getFilteredStaffCollections = () => {
        return (data.staffCollections || []).filter(item => {
            let dateMatch = true;
            if (appliedStartDate || appliedEndDate) {
                if (item.date) {
                    if (appliedStartDate && appliedEndDate) {
                        dateMatch = item.date >= appliedStartDate && item.date <= appliedEndDate;
                    } else if (appliedStartDate) {
                        dateMatch = item.date === appliedStartDate;
                    } else if (appliedEndDate) {
                        dateMatch = item.date <= appliedEndDate;
                    }
                } else {
                    dateMatch = false;
                }
            }

            let sessionMatch = true;
            if (appliedSession) {
                sessionMatch = item.session === appliedSession;
            }

            return dateMatch && sessionMatch;
        });
    };

    const renderStaffCollectionsBreakdown = (staffLogs) => {
        const tbody = document.getElementById('staffCollectionsTableBody');
        const tfoot = document.getElementById('staffCollectionsTableFoot');
        const countLabel = document.getElementById('staffTransactionCountLabel');

        const totalStaffAmount = staffLogs.reduce((sum, s) => sum + Number(s.payment_amount || 0), 0);

        if (countLabel) {
            countLabel.textContent = `${staffLogs.length} payment${staffLogs.length === 1 ? '' : 's'} in selected period`;
        }

        if (tbody) {
            tbody.innerHTML = '';
            if (staffLogs.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="py-6 text-center text-xs text-hp-text-muted">
                            <i class="bi bi-wallet2 text-xl block mb-1 opacity-50"></i>
                            No staff collections recorded for the selected date range and session.
                        </td>
                    </tr>
                `;
            } else {
                // Group by staff_name
                const staffMap = {};
                staffLogs.forEach(log => {
                    const name = log.staff_name || 'Staff User';
                    if (!staffMap[name]) {
                        staffMap[name] = {
                            name: name,
                            count: 0,
                            total: 0,
                            recentActions: new Set(),
                            lastTime: log.date + ' ' + (log.time || ''),
                            payments: []
                        };
                    }
                    staffMap[name].count += 1;
                    staffMap[name].total += Number(log.payment_amount || 0);
                    staffMap[name].payments.push(log);
                    if (log.action) {
                        const cleanAct = log.action.replace(/_/g, ' ');
                        staffMap[name].recentActions.add(cleanAct);
                    }
                });

                Object.values(staffMap).sort((a, b) => b.total - a.total).forEach(staff => {
                    const pct = totalStaffAmount > 0 ? Math.round((staff.total / totalStaffAmount) * 100) : 0;
                    const actionTags = Array.from(staff.recentActions).slice(0, 3).map(act =>
                        `<span class="rounded bg-black/5 dark:bg-white/5 px-2 py-0.5 text-[0.65rem] font-semibold capitalize text-hp-text-muted">${act}</span>`
                    ).join(' ');

                    const initials = staff.name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2) || 'ST';

                    tbody.innerHTML += `
                        <tr class="hover:bg-glass-hover/50 transition-colors">
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="h-7 w-7 rounded-full bg-amber-500/20 text-amber-700 dark:text-amber-300 font-bold flex items-center justify-center text-xs shrink-0">
                                        ${initials}
                                    </div>
                                    <div>
                                        <div class="font-bold text-hp-text">${staff.name}</div>
                                        <div class="text-[0.68rem] text-hp-text-muted">Front-Desk Staff / Cashier</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                <button type="button"
                                        class="open-staff-payments-btn inline-flex items-center gap-1.5 rounded-lg bg-emerald-500/10 dark:bg-emerald-500/20 px-2.5 py-1 text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:bg-emerald-500/25 dark:hover:bg-emerald-500/35 hover:scale-[1.03] active:scale-95 transition-all cursor-pointer ring-1 ring-emerald-500/30 hover:ring-emerald-500/50 shadow-sm group"
                                        data-staff-name="${staff.name.replace(/"/g, '&quot;')}"
                                        title="Click to view all ${staff.count} payments handled by ${staff.name}">
                                    <i class="bi bi-receipt group-hover:rotate-6 transition-transform"></i>
                                    <span>${staff.count} ${staff.count === 1 ? 'payment' : 'payments'}</span>
                                    <i class="bi bi-chevron-right text-[0.65rem] opacity-70 group-hover:translate-x-0.5 transition-transform"></i>
                                </button>
                            </td>
                            <td class="py-3 px-3">
                                <div class="flex flex-wrap gap-1 items-center">
                                    ${actionTags || '<span class="text-hp-text-muted text-[0.68rem]">Payments received</span>'}
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                <div class="font-bold text-sm text-amber-700 dark:text-amber-400">
                                    ${formatMoney(staff.total)}
                                </div>
                                <div class="text-[0.65rem] text-hp-text-muted">Direct Cash / Remittance</div>
                            </td>
                            <td class="py-3 px-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <div class="w-16 h-1.5 rounded-full bg-gray-200 dark:bg-neutral-800 overflow-hidden">
                                        <div class="h-full bg-amber-500 rounded-full" style="width: ${pct}%"></div>
                                    </div>
                                    <span class="font-bold text-hp-text">${pct}%</span>
                                </div>
                            </td>
                        </tr>
                    `;
                });

                // Attach click listeners to all itemized payment buttons
                tbody.querySelectorAll('.open-staff-payments-btn').forEach(btn => {
                    btn.addEventListener('click', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        const sName = btn.getAttribute('data-staff-name');
                        const staffObj = staffMap[sName];
                        if (staffObj) {
                            openStaffPaymentsDetailModal(sName, staffObj.payments, staffObj.total);
                        }
                    });
                });
            }
        }

        if (tfoot) {
            if (staffLogs.length > 0) {
                tfoot.innerHTML = `
                    <tr class="bg-gray-50 dark:bg-[#121513]">
                        <td class="py-3 px-3">
                            <span class="uppercase tracking-wider text-[0.7rem] font-bold text-hp-text">Total Staff Remittance</span>
                        </td>
                        <td class="py-3 px-3 text-hp-text font-bold">
                            <button type="button"
                                    id="openAllStaffPaymentsBtn"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-500/10 dark:bg-emerald-500/20 px-2.5 py-1 text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:bg-emerald-500/25 dark:hover:bg-emerald-500/35 hover:scale-[1.03] active:scale-95 transition-all cursor-pointer ring-1 ring-emerald-500/30 hover:ring-emerald-500/50 shadow-sm group"
                                    title="Click to view all ${staffLogs.length} payments handled by all staff">
                                <i class="bi bi-receipt group-hover:rotate-6 transition-transform"></i>
                                <span>${staffLogs.length} ${staffLogs.length === 1 ? 'payment' : 'payments'}</span>
                                <i class="bi bi-chevron-right text-[0.65rem] opacity-70 group-hover:translate-x-0.5 transition-transform"></i>
                            </button>
                        </td>
                        <td class="py-3 px-3 text-hp-text-muted text-[0.7rem]">
                            All on-site cashier collections
                        </td>
                        <td class="py-3 px-3 text-sm font-bold text-amber-700 dark:text-amber-400">
                            ${formatMoney(totalStaffAmount)}
                        </td>
                        <td class="py-3 px-3 text-right text-hp-text font-bold">
                            100%
                        </td>
                    </tr>
                `;

                document.getElementById('openAllStaffPaymentsBtn')?.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    openStaffPaymentsDetailModal('All Staff Personnel', staffLogs, totalStaffAmount);
                });
            } else {
                tfoot.innerHTML = '';
            }
        }
    };

    const updateStaffCollectionsChart = (filteredStaff) => {
        if (typeof Chart === 'undefined') return;

        const ctx = document.getElementById('staffCollectionsChart');
        const emptyState = document.getElementById('staffCollectionsChartEmpty');
        const wrapper = document.getElementById('staffCollectionsChartWrapper');
        const chartTotal = document.getElementById('staffCollectionsChartTotal');
        const badgeCount = document.getElementById('staffCollectionsBadgeCount');
        const quickSummary = document.getElementById('staffCollectionsQuickSummary');

        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        const textColor = isDark ? '#9baaa1' : '#5c6b62';
        const gridColor = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.07)';

        const totalStaffRev = filteredStaff.reduce((sum, s) => sum + Number(s.payment_amount || 0), 0);

        if (chartTotal) {
            chartTotal.textContent = formatMoney(totalStaffRev);
        }
        if (badgeCount) {
            badgeCount.textContent = `${filteredStaff.length} payment${filteredStaff.length === 1 ? '' : 's'}`;
        }

        if (!ctx) return;

        if (filteredStaff.length === 0) {
            if (staffCollectionsChart) {
                staffCollectionsChart.destroy();
                staffCollectionsChart = null;
            }
            if (wrapper) wrapper.classList.add('hidden');
            if (emptyState) {
                emptyState.classList.remove('hidden');
                emptyState.classList.add('flex');
            }
            if (quickSummary) {
                quickSummary.innerHTML = `
                    <div class="text-hp-text-muted italic py-1">No cashier transactions recorded for this period</div>
                `;
            }
            return;
        }

        if (wrapper) wrapper.classList.remove('hidden');
        if (emptyState) {
            emptyState.classList.add('hidden');
            emptyState.classList.remove('flex');
        }

        // Aggregate by staff_name
        const staffMap = {};
        filteredStaff.forEach(log => {
            const name = log.staff_name || 'Staff User';
            if (!staffMap[name]) {
                staffMap[name] = { name: name, count: 0, total: 0 };
            }
            staffMap[name].count += 1;
            staffMap[name].total += Number(log.payment_amount || 0);
        });

        const sortedStaff = Object.values(staffMap).sort((a, b) => b.total - a.total);
        const labels = sortedStaff.map(s => s.name);
        const amounts = sortedStaff.map(s => s.total);

        // Update Quick Summary ranking pills below the chart
        if (quickSummary) {
            const topCollector = sortedStaff[0];
            const avgPerStaff = sortedStaff.length > 0 ? totalStaffRev / sortedStaff.length : 0;
            quickSummary.innerHTML = `
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500/10 dark:bg-amber-500/20 px-2.5 py-1 font-semibold text-amber-700 dark:text-amber-400">
                        <i class="bi bi-trophy-fill text-xs text-amber-500"></i>
                        <span>Top Collector: <strong>${topCollector.name}</strong> (${formatMoney(topCollector.total)})</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-glass-hover/60 px-2.5 py-1 text-hp-text-muted">
                        <i class="bi bi-people text-xs"></i>
                        <span>${sortedStaff.length} active cashier${sortedStaff.length === 1 ? '' : 's'}</span>
                    </span>
                </div>
                <div class="text-hp-text-muted">
                    <span>Average per cashier: <strong class="text-hp-text font-semibold">${formatMoney(avgPerStaff)}</strong></span>
                </div>
            `;
        }

        if (staffCollectionsChart) {
            staffCollectionsChart.destroy();
            staffCollectionsChart = null;
        }

        const chartCtx = ctx.getContext('2d');
        const gradient = chartCtx.createLinearGradient(0, 0, 450, 0);
        if (isDark) {
            gradient.addColorStop(0, '#f59e0b');
            gradient.addColorStop(1, '#fbbf24');
        } else {
            gradient.addColorStop(0, '#d97706');
            gradient.addColorStop(1, '#f59e0b');
        }

        staffCollectionsChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Remittance Collections (₱)',
                    data: amounts,
                    backgroundColor: gradient,
                    borderRadius: 8,
                    borderSkipped: false,
                    barThickness: Math.min(32, Math.max(18, Math.round(180 / Math.max(sortedStaff.length, 1)))),
                    maxBarThickness: 34,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: isDark ? 'rgba(22, 26, 23, 0.95)' : 'rgba(255, 255, 255, 0.95)',
                        titleColor: isDark ? '#ffffff' : '#18181b',
                        bodyColor: isDark ? '#d4d4d8' : '#3f3f46',
                        borderColor: isDark ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.1)',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 10,
                        callbacks: {
                            label: function (context) {
                                const val = context.raw || 0;
                                const staffObj = sortedStaff[context.dataIndex];
                                const count = staffObj ? staffObj.count : 0;
                                const pct = totalStaffRev > 0 ? ((val / totalStaffRev) * 100).toFixed(1) : 0;
                                return [
                                    ` Remittance: ${formatMoney(val)}`,
                                    ` Handled: ${count} transaction${count === 1 ? '' : 's'} (${pct}% share)`
                                ];
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        grid: { display: false },
                        ticks: {
                            color: textColor,
                            font: { weight: '600', size: 12 }
                        }
                    },
                    x: {
                        beginAtZero: true,
                        grid: { color: gridColor },
                        ticks: {
                            color: textColor,
                            callback: (v) => {
                                if (v >= 1000) {
                                    const k = v / 1000;
                                    return '₱' + (Number.isInteger(k) ? k : k.toFixed(1).replace(/\.0$/, '')) + 'k';
                                }
                                return '₱' + v;
                            }
                        }
                    }
                }
            }
        });
    };

    const renderLedgerPagination = () => {
        if (!reservationsTable) return;

        const allRows = Array.from(reservationsTable.querySelectorAll('tbody tr.admin-ledger-row'));
        const emptyRow = document.getElementById('adminLedgerEmptyRow');

        // Filter rows by main filters AND search query
        const matchingRows = allRows.filter((row) => {
            const matchesActiveFilter = matchesFilter({
                amenities: row.dataset.amenity,
                status: row.dataset.status,
                check_in: row.dataset.checkin,
                session: row.dataset.session
            });
            if (!matchesActiveFilter) return false;

            if (ledgerSearchQuery) {
                const searchStr = (row.dataset.search || '').toLowerCase();
                if (!searchStr.includes(ledgerSearchQuery)) {
                    return false;
                }
            }
            return true;
        });

        const totalMatching = matchingRows.length;
        const totalPages = Math.max(1, Math.ceil(totalMatching / LEDGER_PAGE_SIZE));

        if (ledgerCurrentPage > totalPages) {
            ledgerCurrentPage = totalPages;
        }
        if (ledgerCurrentPage < 1) {
            ledgerCurrentPage = 1;
        }

        const startIndex = (ledgerCurrentPage - 1) * LEDGER_PAGE_SIZE;
        const endIndex = Math.min(startIndex + LEDGER_PAGE_SIZE, totalMatching);

        // Hide all rows first
        allRows.forEach((row) => {
            row.style.display = 'none';
        });

        // Show only the 100 rows for the current page
        for (let i = startIndex; i < endIndex; i++) {
            if (matchingRows[i]) {
                matchingRows[i].style.display = '';
            }
        }

        // Show/hide empty state row
        if (emptyRow) {
            emptyRow.style.display = totalMatching === 0 ? '' : 'none';
        }

        // Sum amount for all matching rows
        const totalMatchingAmount = matchingRows.reduce((sum, row) => sum + Number(row.dataset.amount || 0), 0);

        // Update UI counters and badges
        const ledgerBadgeCount = document.getElementById('ledgerBadgeCount');
        if (ledgerBadgeCount) {
            ledgerBadgeCount.textContent = totalMatching;
        }

        const standardReportLedgerSummaryText = document.getElementById('standardReportLedgerSummaryText');
        if (standardReportLedgerSummaryText) {
            standardReportLedgerSummaryText.textContent = totalMatching === 0
                ? 'No active records found for the selected view'
                : `Showing ${totalMatching} active records in the selected view (100 per page)`;
        }

        const counterLabel = document.getElementById('adminLedgerCounterLabel');
        if (counterLabel) {
            counterLabel.textContent = totalMatching === 0
                ? 'No matching reservations'
                : `Showing ${startIndex + 1}–${endIndex} of ${totalMatching} reservations`;
        }

        const totalAmountBadge = document.getElementById('adminLedgerTotalAmountBadge');
        if (totalAmountBadge) {
            totalAmountBadge.textContent = `Total: ${formatMoney(totalMatchingAmount)}`;
        }

        const paginationInfo = document.getElementById('adminLedgerPaginationInfo');
        if (paginationInfo) {
            paginationInfo.textContent = totalMatching === 0
                ? 'Showing 0 reservations'
                : `Showing ${startIndex + 1}–${endIndex} of ${totalMatching} (Page ${ledgerCurrentPage} of ${totalPages} • 100 per page)`;
        }

        const modalSubtitle = document.getElementById('adminLedgerModalSubtitle');
        if (modalSubtitle) {
            let sessionText = '24 hrs (All Sessions)';
            if (appliedSession === 'daytime') sessionText = 'Daytime Session';
            if (appliedSession === 'overnight') sessionText = 'Overnight Session';

            let dateText = 'All Time';
            if (appliedStartDate && appliedEndDate) {
                dateText = appliedStartDate === defaultStartDate && appliedEndDate === defaultEndDate
                    ? 'This Month'
                    : `${appliedStartDate} to ${appliedEndDate}`;
            } else if (appliedStartDate) {
                dateText = `From ${appliedStartDate}`;
            } else if (appliedEndDate) {
                dateText = `Until ${appliedEndDate}`;
            }

            modalSubtitle.textContent = `${dateText} • ${sessionText} • 100 records per page`;
        }

        // Active filter text on the main report page
        if (activeFilterText) {
            const isAllDefault = appliedStartDate === defaultStartDate && appliedEndDate === defaultEndDate && !appliedSession && (!amenityFilter || amenityFilter.value === 'all') && (!statusFilter || statusFilter.value === 'all');
            activeFilterText.textContent = isAllDefault
                ? `Showing ${totalMatching} of ${allRows.length} reservations (This Month • 24 hrs)`
                : (totalMatching === allRows.length
                    ? 'Showing all reservations'
                    : `Showing ${totalMatching} of ${allRows.length} reservations`);
        }

        // Update pagination buttons
        const firstBtn = document.getElementById('adminLedgerFirstPageBtn');
        const prevBtn = document.getElementById('adminLedgerPrevPageBtn');
        const nextBtn = document.getElementById('adminLedgerNextPageBtn');
        const lastBtn = document.getElementById('adminLedgerLastPageBtn');
        const pageNumbersContainer = document.getElementById('adminLedgerPageNumbers');

        if (firstBtn) firstBtn.disabled = (ledgerCurrentPage <= 1);
        if (prevBtn) prevBtn.disabled = (ledgerCurrentPage <= 1);
        if (nextBtn) nextBtn.disabled = (ledgerCurrentPage >= totalPages || totalMatching === 0);
        if (lastBtn) lastBtn.disabled = (ledgerCurrentPage >= totalPages || totalMatching === 0);

        if (pageNumbersContainer) {
            pageNumbersContainer.innerHTML = '';

            const createPageBtn = (pageNum) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = pageNum;
                btn.className = pageNum === ledgerCurrentPage
                    ? 'h-7 min-w-[28px] px-2 rounded-lg bg-[#1c5c3c] text-white text-xs font-bold transition-all shadow-xs cursor-default'
                    : 'h-7 min-w-[28px] px-2 rounded-lg border border-glass-border hover:bg-glass-hover text-xs font-semibold text-hp-text transition-all cursor-pointer';
                btn.addEventListener('click', () => {
                    ledgerCurrentPage = pageNum;
                    renderLedgerPagination();
                    const container = reservationsTable.closest('.overflow-y-auto');
                    if (container) container.scrollTop = 0;
                });
                return btn;
            };

            const createEllipsis = () => {
                const span = document.createElement('span');
                span.textContent = '…';
                span.className = 'px-1 text-xs text-hp-text-muted select-none';
                return span;
            };

            if (totalPages <= 7) {
                for (let p = 1; p <= totalPages; p++) {
                    pageNumbersContainer.appendChild(createPageBtn(p));
                }
            } else {
                pageNumbersContainer.appendChild(createPageBtn(1));

                let startPage = Math.max(2, ledgerCurrentPage - 1);
                let endPage = Math.min(totalPages - 1, ledgerCurrentPage + 1);

                if (ledgerCurrentPage <= 3) {
                    startPage = 2;
                    endPage = 4;
                } else if (ledgerCurrentPage >= totalPages - 2) {
                    startPage = totalPages - 3;
                    endPage = totalPages - 1;
                }

                if (startPage > 2) {
                    pageNumbersContainer.appendChild(createEllipsis());
                }

                for (let p = startPage; p <= endPage; p++) {
                    pageNumbersContainer.appendChild(createPageBtn(p));
                }

                if (endPage < totalPages - 1) {
                    pageNumbersContainer.appendChild(createEllipsis());
                }

                pageNumbersContainer.appendChild(createPageBtn(totalPages));
            }
        }
    };

    const applyFilters = () => {
        const filteredRows = getFilteredRows();

        // Update Print Reservations Table Rows (all matching rows visible in print)
        if (printReservationsTable) {
            const printRows = printReservationsTable.querySelectorAll('tbody tr');
            printRows.forEach((row) => {
                const show = matchesFilter({
                    amenities: row.dataset.amenity,
                    status: row.dataset.status,
                    check_in: row.dataset.checkin,
                    session: row.dataset.session
                });
                row.style.display = show ? '' : 'none';
            });
        }

        // Render paginated Ledger Modal rows (100 per page)
        renderLedgerPagination();

        // Update KPIs
        const kpiRes = document.getElementById('kpiReservations');
        const kpiRev = document.getElementById('kpiRevenue');
        const kpiGuests = document.getElementById('kpiGuests');
        const kpiStaffCollections = document.getElementById('kpiStaffCollections');
        const kpiStaffCount = document.getElementById('kpiStaffCollectionsCount');
        const staffBreakdownTotal = document.getElementById('staffBreakdownTotalAmount');

        if (kpiRes) kpiRes.textContent = filteredRows.length;
        if (kpiRev) {
            const totalRev = filteredRows.reduce((acc, r) => acc + Number(r.amount || 0), 0);
            kpiRev.textContent = formatMoney(totalRev);
        }
        if (kpiGuests) {
            const totalGuestsCount = filteredRows.reduce((acc, r) => acc + Number(r.guests || 0), 0);
            kpiGuests.textContent = totalGuestsCount;
        }

        // Filter and update Staff Collections (Remittance)
        const filteredStaff = getFilteredStaffCollections();
        const totalStaffRev = filteredStaff.reduce((sum, s) => sum + Number(s.payment_amount || 0), 0);

        if (kpiStaffCollections) kpiStaffCollections.textContent = formatMoney(totalStaffRev);
        if (kpiStaffCount) kpiStaffCount.textContent = `• ${filteredStaff.length} payment${filteredStaff.length === 1 ? '' : 's'} received by staff`;
        if (staffBreakdownTotal) staffBreakdownTotal.textContent = formatMoney(totalStaffRev);

        const chartTotal = document.getElementById('staffCollectionsChartTotal');
        if (chartTotal) chartTotal.textContent = formatMoney(totalStaffRev);

        const badgeCount = document.getElementById('staffCollectionsBadgeCount');
        if (badgeCount) badgeCount.textContent = `${filteredStaff.length} payment${filteredStaff.length === 1 ? '' : 's'}`;

        // Render staff collections breakdown table in modal & overview graph on page
        renderStaffCollectionsBreakdown(filteredStaff);
        updateStaffCollectionsChart(filteredStaff);

        // Update Print Labels
        updatePrintLabels(filteredRows);

        // Update Charts & Visualizers
        renderTopAmenities(filteredRows);
        renderPeakDays(filteredRows);
        updateCharts(filteredRows);
    };

    // ─── Quick Presets Helpers for Date Modal ────────────────────────────────
    function toISODateString(d) {
        const year = d.getFullYear();
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    function formatShortDate(iso) {
        if (!iso) return '';
        try {
            const [y, m, d] = iso.split('-').map(Number);
            const dt = new Date(y, m - 1, d);
            return dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
        } catch {
            return iso;
        }
    }

    presetTodayBtn?.addEventListener('click', () => {
        if (modalStartDateInput) modalStartDateInput.value = toISODateString(new Date());
        if (modalEndDateInput) modalEndDateInput.value = '';
    });

    presetYesterdayBtn?.addEventListener('click', () => {
        const d = new Date();
        d.setDate(d.getDate() - 1);
        if (modalStartDateInput) modalStartDateInput.value = toISODateString(d);
        if (modalEndDateInput) modalEndDateInput.value = '';
    });

    presetThisWeekBtn?.addEventListener('click', () => {
        const now = new Date();
        const dayOfWeek = now.getDay();
        const start = new Date(now);
        start.setDate(now.getDate() - (dayOfWeek === 0 ? 6 : dayOfWeek - 1));
        const end = new Date(start);
        end.setDate(start.getDate() + 6);

        if (modalStartDateInput) modalStartDateInput.value = toISODateString(start);
        if (modalEndDateInput) modalEndDateInput.value = toISODateString(end);
    });

    presetThisMonthBtn?.addEventListener('click', () => {
        const now = new Date();
        const start = new Date(now.getFullYear(), now.getMonth(), 1);
        const end = new Date(now.getFullYear(), now.getMonth() + 1, 0);

        if (modalStartDateInput) modalStartDateInput.value = toISODateString(start);
        if (modalEndDateInput) modalEndDateInput.value = toISODateString(end);
    });

    presetLastMonthBtn?.addEventListener('click', () => {
        const now = new Date();
        const start = new Date(now.getFullYear(), now.getMonth() - 1, 1);
        const end = new Date(now.getFullYear(), now.getMonth(), 0);

        if (modalStartDateInput) modalStartDateInput.value = toISODateString(start);
        if (modalEndDateInput) modalEndDateInput.value = toISODateString(end);
    });

    presetAllTimeBtn?.addEventListener('click', () => {
        if (modalStartDateInput) modalStartDateInput.value = '';
        if (modalEndDateInput) modalEndDateInput.value = '';
    });

    // ─── Date Filter Modal Open & Close ──────────────────────────────────────
    function openModal() {
        if (!dateFilterModal) return;

        if (modalStartDateInput && (!modalStartDateInput.value || dateFilterModal.classList.contains('hidden'))) {
            modalStartDateInput.value = appliedStartDate;
        }
        if (modalEndDateInput && (!modalEndDateInput.value || dateFilterModal.classList.contains('hidden'))) {
            modalEndDateInput.value = appliedEndDate;
        }
        if (modalSessionSelect && (!modalSessionSelect.value || dateFilterModal.classList.contains('hidden'))) {
            modalSessionSelect.value = appliedSession;
        }

        dateFilterModal.classList.remove('hidden');
        dateFilterModal.classList.add('flex', 'is-open');
        dateFilterModal.setAttribute('aria-hidden', 'false');
    }

    function closeModal() {
        if (!dateFilterModal) return;
        dateFilterModal.classList.add('hidden');
        dateFilterModal.classList.remove('flex', 'is-open');
        dateFilterModal.setAttribute('aria-hidden', 'true');
        window.dispatchEvent(new CustomEvent('modal:closed'));
    }

    openModalBtn?.addEventListener('click', openModal);
    closeModalBtn?.addEventListener('click', closeModal);
    cancelModalBtn?.addEventListener('click', closeModal);

    // Close when clicking backdrop
    dateFilterModal?.addEventListener('click', (e) => {
        if (e.target === dateFilterModal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && dateFilterModal && !dateFilterModal.classList.contains('hidden')) {
            closeModal();
        }
    });

    // Reset inside modal (resets back to default: This Month, 24 hrs session)
    resetModalBtn?.addEventListener('click', () => {
        if (modalStartDateInput) modalStartDateInput.value = defaultStartDate;
        if (modalEndDateInput) modalEndDateInput.value = defaultEndDate;
        if (modalSessionSelect) modalSessionSelect.value = '';
    });

    // Apply inside modal
    applyModalBtn?.addEventListener('click', () => {
        let startVal = (modalStartDateInput?.value ?? '').trim();
        let endVal = (modalEndDateInput?.value ?? '').trim();

        // If user provided both dates and swapped start/end, auto-correct
        if (startVal && endVal && startVal > endVal) {
            const temp = startVal;
            startVal = endVal;
            endVal = temp;
        }

        appliedStartDate = startVal;
        appliedEndDate = endVal;
        appliedSession = modalSessionSelect?.value ?? '';

        updateTriggerButtonUI();
        closeModal();
        applyFilters();
    });

    // ─── Trigger Button State Sync ───────────────────────────────────────────
    function updateTriggerButtonUI() {
        const hasDate = appliedStartDate !== '' || appliedEndDate !== '';
        const hasSession = appliedSession !== '';
        const isActive = hasDate || hasSession;

        if (!isActive) {
            if (dateFilterBtnLabel) dateFilterBtnLabel.textContent = 'All Time • 24 hrs';
            if (dateFilterActiveDot) dateFilterActiveDot.classList.add('hidden');
            openModalBtn?.classList.remove('border-emerald-500', 'bg-emerald-50/60', 'dark:bg-emerald-950/30', 'text-emerald-700', 'dark:text-emerald-300');
            return;
        }

        if (dateFilterActiveDot) dateFilterActiveDot.classList.remove('hidden');
        openModalBtn?.classList.add('border-emerald-500', 'bg-emerald-50/60', 'dark:bg-emerald-950/30', 'text-emerald-700', 'dark:text-emerald-300');

        const parts = [];
        if (appliedStartDate && appliedEndDate) {
            if (appliedStartDate === defaultStartDate && appliedEndDate === defaultEndDate) {
                parts.push(`This Month (${formatShortDate(appliedStartDate)} – ${formatShortDate(appliedEndDate)})`);
            } else if (appliedStartDate === appliedEndDate) {
                parts.push(formatShortDate(appliedStartDate));
            } else {
                parts.push(`${formatShortDate(appliedStartDate)} – ${formatShortDate(appliedEndDate)}`);
            }
        } else if (appliedStartDate) {
            parts.push(`From ${formatShortDate(appliedStartDate)}`);
        } else if (appliedEndDate) {
            parts.push(`Until ${formatShortDate(appliedEndDate)}`);
        } else {
            parts.push('All Time');
        }

        if (appliedSession === 'daytime') {
            parts.push('Daytime');
        } else if (appliedSession === 'overnight') {
            parts.push('Overnight');
        } else {
            parts.push('24 hrs');
        }

        if (dateFilterBtnLabel) {
            dateFilterBtnLabel.textContent = parts.join(' • ') || 'Filtered';
        }
    }

    // Set initial values in modal inputs
    if (modalStartDateInput) modalStartDateInput.value = appliedStartDate;
    if (modalEndDateInput) modalEndDateInput.value = appliedEndDate;
    if (modalSessionSelect) modalSessionSelect.value = appliedSession;
    updateTriggerButtonUI();

    [amenityFilter, statusFilter].forEach((input) => {
        input?.addEventListener('change', () => {
            applyFilters();
        });
    });

    if (resetFiltersBtn) {
        resetFiltersBtn.addEventListener('click', () => {
            if (amenityFilter) amenityFilter.value = 'all';
            if (statusFilter) statusFilter.value = 'all';
            appliedStartDate = defaultStartDate;
            appliedEndDate = defaultEndDate;
            appliedSession = '';

            if (modalStartDateInput) modalStartDateInput.value = defaultStartDate;
            if (modalEndDateInput) modalEndDateInput.value = defaultEndDate;
            if (modalSessionSelect) modalSessionSelect.value = '';

            if (adminLedgerSearchInput) adminLedgerSearchInput.value = '';
            ledgerSearchQuery = '';
            ledgerCurrentPage = 1;

            updateTriggerButtonUI();
            applyFilters();
        });
    }

    // CSV Export
    if (exportCsvBtn) {
        exportCsvBtn.addEventListener('click', () => {
            const filteredRows = getFilteredRows();
            if (filteredRows.length === 0) {
                alert('No data available for CSV export.');
                return;
            }

            let csvContent = 'data:text/csv;charset=utf-8,';
            csvContent += 'ID,Customer,Amenities,Check-In Date,Status,Payment Status,Amount,Guests\n';

            filteredRows.forEach(r => {
                const line = [
                    r.id,
                    `"${(r.customer_name || '').replace(/"/g, '""')}"`,
                    `"${(r.amenities || '').replace(/"/g, '""')}"`,
                    r.check_in || '',
                    r.status || '',
                    r.payment_status || '',
                    r.amount || 0,
                    r.guests || 0
                ].join(',');
                csvContent += line + '\n';
            });

            const encodedUri = encodeURI(csvContent);
            const link = document.createElement('a');
            link.setAttribute('href', encodedUri);
            link.setAttribute('download', `hinaguan_admin_report_${isoDate(new Date())}.csv`);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        });
    }

    // Include Ledger in Print Checkbox Listener (Default is not included)
    if (includeLedgerInPrintCheckbox) {
        includeLedgerInPrintCheckbox.addEventListener('change', () => {
            if (includeLedgerInPrintCheckbox.checked) {
                document.body.classList.add('print-with-ledger');
            } else {
                document.body.classList.remove('print-with-ledger');
            }
        });
    }

    // Standard Report Print PDF Button Handler
    if (printButton) {
        printButton.addEventListener('click', () => {
            if (includeLedgerInPrintCheckbox && includeLedgerInPrintCheckbox.checked) {
                document.body.classList.add('print-with-ledger');
            } else {
                document.body.classList.remove('print-with-ledger');
            }

            const filteredRows = getFilteredRows();
            updatePrintLabels(filteredRows);

            window.print();
        });
    }

    // ==========================================
    // ADMIN RESERVATION LEDGER MODAL & PAGINATION HANDLERS
    // ==========================================
    const openAdminLedgerModal = () => {
        if (!adminLedgerModal) return;
        adminLedgerModal.classList.remove('hidden');
        adminLedgerModal.classList.add('flex');
        adminLedgerModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        if (adminLedgerSearchInput) {
            setTimeout(() => adminLedgerSearchInput.focus(), 60);
        }
    };

    const closeAdminLedgerModal = () => {
        if (!adminLedgerModal) return;
        adminLedgerModal.classList.add('hidden');
        adminLedgerModal.classList.remove('flex');
        adminLedgerModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    openAdminLedgerModalBtn?.addEventListener('click', openAdminLedgerModal);
    openAdminLedgerModalBtnHeader?.addEventListener('click', openAdminLedgerModal);
    closeAdminLedgerModalBtn?.addEventListener('click', closeAdminLedgerModal);
    closeAdminLedgerModalBtnFooter?.addEventListener('click', closeAdminLedgerModal);

    adminLedgerModal?.addEventListener('click', (e) => {
        if (e.target === adminLedgerModal || e.target.hasAttribute('data-close-admin-ledger-modal')) {
            closeAdminLedgerModal();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && adminLedgerModal && !adminLedgerModal.classList.contains('hidden')) {
            closeAdminLedgerModal();
        }
    });

    // ==========================================
    // STAFF COLLECTIONS BREAKDOWN MODAL HANDLERS
    // ==========================================
    const openStaffCollectionsModal = () => {
        if (!staffCollectionsModal) return;
        staffCollectionsModal.classList.remove('hidden');
        staffCollectionsModal.classList.add('flex');
        staffCollectionsModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    };

    const closeStaffCollectionsModal = () => {
        if (!staffCollectionsModal) return;
        staffCollectionsModal.classList.add('hidden');
        staffCollectionsModal.classList.remove('flex');
        staffCollectionsModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    openStaffCollectionsModalBtn?.addEventListener('click', openStaffCollectionsModal);
    kpiStaffCollectionsCard?.addEventListener('click', openStaffCollectionsModal);
    closeStaffCollectionsModalBtn?.addEventListener('click', closeStaffCollectionsModal);
    closeStaffCollectionsModalBtnFooter?.addEventListener('click', closeStaffCollectionsModal);

    staffCollectionsModal?.addEventListener('click', (e) => {
        if (e.target === staffCollectionsModal || e.target.hasAttribute('data-close-staff-collections-modal')) {
            closeStaffCollectionsModal();
        }
    });

    // ===============================================
    // SPECIFIC STAFF PAYMENTS DETAIL MODAL HANDLERS
    // ===============================================
    let currentStaffPayments = [];
    let currentStaffName = '';

    const openStaffPaymentsDetailModal = (staffName, payments, total) => {
        if (!staffPaymentsDetailModal) return;
        currentStaffName = staffName;
        currentStaffPayments = payments || [];

        if (staffPaymentsDetailModalTitle) {
            staffPaymentsDetailModalTitle.textContent = staffName === 'All Staff Personnel'
                ? 'All Staff Remittance Payments'
                : `Payments Handled by ${staffName}`;
        }
        if (staffPaymentsDetailBadge) {
            staffPaymentsDetailBadge.textContent = `${currentStaffPayments.length} ${currentStaffPayments.length === 1 ? 'payment' : 'payments'}`;
        }
        if (staffPaymentsDetailAvatar) {
            const initials = staffName.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2) || 'ST';
            staffPaymentsDetailAvatar.textContent = initials;
        }
        if (staffPaymentsDetailTotalAmount) {
            staffPaymentsDetailTotalAmount.textContent = formatMoney(total);
        }
        if (staffPaymentsSearchInput) {
            staffPaymentsSearchInput.value = '';
        }

        const periodLabel = document.getElementById('staffPaymentsPeriodLabel');
        if (periodLabel) {
            let pText = '';
            if (appliedStartDate && appliedEndDate) {
                pText = `(${appliedStartDate} to ${appliedEndDate})`;
            } else if (appliedStartDate) {
                pText = `(${appliedStartDate})`;
            } else if (appliedEndDate) {
                pText = `(Until ${appliedEndDate})`;
            } else {
                pText = `(All Time)`;
            }
            if (appliedSession) {
                pText += ` • ${appliedSession.toUpperCase()}`;
            }
            periodLabel.textContent = pText;
        }

        renderStaffPaymentsDetailTable(currentStaffPayments);

        staffPaymentsDetailModal.classList.remove('hidden');
        staffPaymentsDetailModal.classList.add('flex');
        staffPaymentsDetailModal.setAttribute('aria-hidden', 'false');
    };

    const closeStaffPaymentsDetailModal = () => {
        if (!staffPaymentsDetailModal) return;
        staffPaymentsDetailModal.classList.add('hidden');
        staffPaymentsDetailModal.classList.remove('flex');
        staffPaymentsDetailModal.setAttribute('aria-hidden', 'true');
    };

    const renderStaffPaymentsDetailTable = (paymentsToRender) => {
        const tbody = document.getElementById('staffPaymentsDetailTableBody');
        const tfoot = document.getElementById('staffPaymentsDetailTableFoot');
        if (!tbody) return;

        tbody.innerHTML = '';

        if (!paymentsToRender || paymentsToRender.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="py-8 text-center text-xs text-hp-text-muted">
                        <i class="bi bi-search text-xl block mb-1 opacity-50"></i>
                        No payment records found matching the filter.
                    </td>
                </tr>
            `;
            if (tfoot) tfoot.innerHTML = '';
            return;
        }

        const totalFiltered = paymentsToRender.reduce((sum, p) => sum + Number(p.payment_amount || 0), 0);

        paymentsToRender.forEach(p => {
            let formattedDate = p.date || '';
            if (p.date) {
                try {
                    const [y, m, d] = p.date.split('-');
                    const dt = new Date(y, m - 1, d);
                    formattedDate = dt.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
                } catch (e) {
                    formattedDate = p.date;
                }
            }

            const timeStr = p.time || '';
            const sessionBadge = p.session === 'overnight'
                ? `<span class="rounded bg-indigo-500/15 text-indigo-700 dark:text-indigo-400 px-1.5 py-0.5 text-[0.62rem] font-bold uppercase tracking-wider">Night</span>`
                : `<span class="rounded bg-amber-500/15 text-amber-700 dark:text-amber-400 px-1.5 py-0.5 text-[0.62rem] font-bold uppercase tracking-wider">Day</span>`;

            const resId = p.reservation_id ? `Res #${p.reservation_id}` : 'Walk-in Direct';
            const booker = p.booker_name || 'Guest';
            const resType = p.reservation_type ? `(${p.reservation_type})` : '';

            const actionClean = (p.action || 'Payment').replace(/_/g, ' ');
            const titleClean = p.title || actionClean;
            const desc = p.description || titleClean;

            tbody.innerHTML += `
                <tr class="hover:bg-glass-hover/50 transition-colors">
                    <td class="py-3 px-3 whitespace-nowrap">
                        <div class="font-bold text-hp-text">${formattedDate}</div>
                        <div class="flex items-center gap-1.5 text-[0.68rem] text-hp-text-muted mt-0.5">
                            <span>${timeStr}</span>
                            ${sessionBadge}
                        </div>
                    </td>
                    <td class="py-3 px-3">
                        <div class="font-bold text-hp-text flex items-center gap-1.5 flex-wrap">
                            <span class="rounded bg-black/5 dark:bg-white/10 px-1.5 py-0.5 text-[0.68rem] font-mono">${resId}</span>
                            <span>${booker}</span>
                        </div>
                        ${resType ? `<div class="text-[0.65rem] text-hp-text-muted mt-0.5 capitalize">${resType}</div>` : ''}
                    </td>
                    <td class="py-3 px-3">
                        <span class="inline-flex items-center rounded-md bg-amber-500/10 dark:bg-amber-500/20 px-2 py-0.5 text-[0.68rem] font-bold capitalize text-amber-800 dark:text-amber-300">
                            ${titleClean}
                        </span>
                    </td>
                    <td class="py-3 px-3 max-w-xs sm:max-w-md">
                        <div class="text-[0.72rem] text-hp-text leading-snug line-clamp-2" title="${desc.replace(/"/g, '&quot;')}">
                            ${desc}
                        </div>
                    </td>
                    <td class="py-3 px-3 text-right whitespace-nowrap">
                        <div class="font-bold text-sm text-emerald-600 dark:text-emerald-400">
                            ${formatMoney(p.payment_amount)}
                        </div>
                        <div class="text-[0.62rem] text-hp-text-muted">Cash received</div>
                    </td>
                </tr>
            `;
        });

        if (tfoot) {
            tfoot.innerHTML = `
                <tr class="bg-gray-50 dark:bg-[#121513]">
                    <td colspan="4" class="py-3 px-3 uppercase tracking-wider text-[0.7rem] font-bold text-hp-text">
                        Total Matching Payments (${paymentsToRender.length} ${paymentsToRender.length === 1 ? 'payment' : 'payments'})
                    </td>
                    <td class="py-3 px-3 text-right text-sm font-bold text-emerald-600 dark:text-emerald-400 whitespace-nowrap">
                        ${formatMoney(totalFiltered)}
                    </td>
                </tr>
            `;
        }
    };

    closeStaffPaymentsDetailModalBtn?.addEventListener('click', closeStaffPaymentsDetailModal);
    closeStaffPaymentsDetailModalBtnFooter?.addEventListener('click', closeStaffPaymentsDetailModal);
    backToStaffCollectionsBtn?.addEventListener('click', closeStaffPaymentsDetailModal);

    staffPaymentsDetailModal?.addEventListener('click', (e) => {
        if (e.target === staffPaymentsDetailModal || e.target.hasAttribute('data-close-staff-payments-detail-modal')) {
            closeStaffPaymentsDetailModal();
        }
    });

    staffPaymentsSearchInput?.addEventListener('input', (e) => {
        const query = (e.target.value || '').trim().toLowerCase();
        if (!query) {
            renderStaffPaymentsDetailTable(currentStaffPayments);
            return;
        }

        const filtered = currentStaffPayments.filter(p => {
            const resId = String(p.reservation_id || '').toLowerCase();
            const booker = String(p.booker_name || '').toLowerCase();
            const title = String(p.title || '').toLowerCase();
            const action = String(p.action || '').toLowerCase();
            const desc = String(p.description || '').toLowerCase();
            const date = String(p.date || '').toLowerCase();
            return resId.includes(query) || booker.includes(query) || title.includes(query) || action.includes(query) || desc.includes(query) || date.includes(query);
        });

        renderStaffPaymentsDetailTable(filtered);
    });

    // ===============================================
    // KPI BREAKDOWN MODAL (Reservations / Guests / Revenue)
    // ===============================================
    const kpiBreakdownModal = document.getElementById('kpiBreakdownModal');
    const kpiBreakdownIcon = document.getElementById('kpiBreakdownIcon');
    const kpiBreakdownModalTitle = document.getElementById('kpiBreakdownModalTitle');
    const kpiBreakdownModalSubtitle = document.getElementById('kpiBreakdownModalSubtitle');
    const kpiBreakdownStats = document.getElementById('kpiBreakdownStats');
    const kpiBreakdownSearchInput = document.getElementById('kpiBreakdownSearchInput');
    const kpiBreakdownTableHead = document.getElementById('kpiBreakdownTableHead');
    const kpiBreakdownTableBody = document.getElementById('kpiBreakdownTableBody');
    const kpiBreakdownTableFoot = document.getElementById('kpiBreakdownTableFoot');
    const kpiBreakdownFooterCount = document.getElementById('kpiBreakdownFooterCount');
    const closeKpiBreakdownModalBtn = document.getElementById('closeKpiBreakdownModalBtn');
    const closeKpiBreakdownModalBtnFooter = document.getElementById('closeKpiBreakdownModalBtnFooter');

    let activeKpiMode = 'reservations';
    let currentKpiRows = [];
    let kpiFilteredRows = [];
    let kpiCurrentPage = 1;
    const KPI_PAGE_SIZE = 100;

    const kpiBreakdownPrevBtn = document.getElementById('kpiBreakdownPrevBtn');
    const kpiBreakdownNextBtn = document.getElementById('kpiBreakdownNextBtn');
    const kpiBreakdownPageNumbers = document.getElementById('kpiBreakdownPageNumbers');
    const kpiReservationDetailModal = document.getElementById('kpiReservationDetailModal');
    const kpiResDetailTitle = document.getElementById('kpiResDetailTitle');
    const kpiResDetailStatusBadge = document.getElementById('kpiResDetailStatusBadge');
    const kpiResDetailTypeBadge = document.getElementById('kpiResDetailTypeBadge');
    const kpiResDetailSubtitle = document.getElementById('kpiResDetailSubtitle');
    const kpiResDetailBody = document.getElementById('kpiResDetailBody');
    const closeKpiResDetailBtn = document.getElementById('closeKpiResDetailBtn');
    const closeKpiResDetailBtnFooter = document.getElementById('closeKpiResDetailBtnFooter');
    const backToKpiBreakdownBtn = document.getElementById('backToKpiBreakdownBtn');

    const escapeKpiHtml = (val) => String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const getKpiStatusBadge = (status) => {
        const s = String(status || '').toLowerCase();
        if (s.includes('checked in') || s === 'active') {
            return 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/25';
        }
        if (s.includes('checked out') || s.includes('completed')) {
            return 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-white/10 dark:text-slate-300 dark:border-white/15';
        }
        if (s.includes('confirm')) {
            return 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/25';
        }
        if (s.includes('cancel')) {
            return 'bg-red-50 text-red-700 border-red-200 dark:bg-red-500/15 dark:text-red-300 dark:border-red-500/25';
        }
        return 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/25';
    };

    const renderKpiPaginationControls = (totalRows) => {
        const totalPages = Math.max(1, Math.ceil(totalRows / KPI_PAGE_SIZE));
        if (kpiCurrentPage > totalPages) kpiCurrentPage = totalPages;
        if (kpiCurrentPage < 1) kpiCurrentPage = 1;

        if (kpiBreakdownPrevBtn) kpiBreakdownPrevBtn.disabled = kpiCurrentPage <= 1 || totalRows === 0;
        if (kpiBreakdownNextBtn) kpiBreakdownNextBtn.disabled = kpiCurrentPage >= totalPages || totalRows === 0;

        if (kpiBreakdownPageNumbers) {
            kpiBreakdownPageNumbers.innerHTML = '';
            const addBtn = (p) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = p;
                btn.className = p === kpiCurrentPage
                    ? 'inline-flex h-8 min-w-[32px] items-center justify-center rounded-lg bg-[#1c5c3c] px-2 text-xs font-semibold text-white cursor-default'
                    : 'inline-flex h-8 min-w-[32px] cursor-pointer items-center justify-center rounded-lg border border-slate-300 bg-white px-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10';
                btn.addEventListener('click', () => {
                    kpiCurrentPage = p;
                    renderKpiBreakdownTable(kpiFilteredRows);
                });
                kpiBreakdownPageNumbers.appendChild(btn);
            };
            const addEllipsis = () => {
                const s = document.createElement('span');
                s.textContent = '…';
                s.className = 'px-1 text-xs text-slate-400 select-none';
                kpiBreakdownPageNumbers.appendChild(s);
            };

            if (totalPages <= 7) {
                for (let p = 1; p <= totalPages; p++) addBtn(p);
            } else {
                addBtn(1);
                let s = Math.max(2, kpiCurrentPage - 1);
                let e = Math.min(totalPages - 1, kpiCurrentPage + 1);
                if (kpiCurrentPage <= 3) { s = 2; e = 4; }
                else if (kpiCurrentPage >= totalPages - 2) { s = totalPages - 3; e = totalPages - 1; }
                if (s > 2) addEllipsis();
                for (let p = s; p <= e; p++) addBtn(p);
                if (e < totalPages - 1) addEllipsis();
                addBtn(totalPages);
            }
        }
    };

    const renderKpiBreakdownTable = (rows) => {
        if (!kpiBreakdownTableHead || !kpiBreakdownTableBody || !kpiBreakdownTableFoot) return;
        kpiFilteredRows = rows || [];

        const isGuests = activeKpiMode === 'guests';
        const isRevenue = activeKpiMode === 'revenue';

        kpiBreakdownTableHead.innerHTML = `
            <tr>
                <th class="px-4 py-2.5">ID</th>
                <th class="px-3 py-2.5">Guest / Booker</th>
                <th class="px-3 py-2.5">Check-In</th>
                <th class="px-3 py-2.5">Amenities</th>
                <th class="px-3 py-2.5">Status</th>
                ${isRevenue
                ? '<th class="px-3 py-2.5">Payment</th><th class="px-4 py-2.5 text-right">Amount</th>'
                : isGuests
                    ? '<th class="px-3 py-2.5">Session</th><th class="px-4 py-2.5 text-right">Guests</th>'
                    : '<th class="px-3 py-2.5 text-right">Guests</th><th class="px-4 py-2.5 text-right">Amount</th>'}
            </tr>
        `;

        renderKpiPaginationControls(kpiFilteredRows.length);

        if (!kpiFilteredRows.length) {
            kpiBreakdownTableBody.innerHTML = `
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-xs text-slate-500 dark:text-slate-400">
                        No matching records found.
                    </td>
                </tr>
            `;
            kpiBreakdownTableFoot.innerHTML = '';
            if (kpiBreakdownFooterCount) kpiBreakdownFooterCount.textContent = '0 records';
            return;
        }

        const startIdx = (kpiCurrentPage - 1) * KPI_PAGE_SIZE;
        const endIdx = Math.min(startIdx + KPI_PAGE_SIZE, kpiFilteredRows.length);
        const pageRows = kpiFilteredRows.slice(startIdx, endIdx);

        let totalGuestsAll = 0;
        let totalAmountAll = 0;
        kpiFilteredRows.forEach((r) => {
            totalGuestsAll += Number(r.guests || 0);
            totalAmountAll += Number(r.amount || 0);
        });

        kpiBreakdownTableBody.innerHTML = pageRows.map((r) => {
            const guests = Number(r.guests || 0);
            const amount = Number(r.amount || 0);

            const idStr = `#${String(r.id || '').padStart(4, '0')}`;
            const sessionLabel = r.session === 'overnight' ? 'Overnight' : 'Daytime';
            const checkInStr = r.check_in ? `${escapeKpiHtml(r.check_in)} · ${sessionLabel}` : sessionLabel;

            const rightCols = isRevenue
                ? `<td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 whitespace-nowrap">${escapeKpiHtml(r.payment_status || 'Paid')}</td>
                   <td class="px-4 py-2.5 text-right font-semibold text-slate-900 dark:text-white whitespace-nowrap">${formatMoney(amount)}</td>`
                : isGuests
                    ? `<td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 whitespace-nowrap">${sessionLabel}</td>
                       <td class="px-4 py-2.5 text-right font-semibold text-slate-900 dark:text-white whitespace-nowrap">${guests}</td>`
                    : `<td class="px-3 py-2.5 text-right text-slate-700 dark:text-slate-200 whitespace-nowrap">${guests}</td>
                       <td class="px-4 py-2.5 text-right font-semibold text-slate-900 dark:text-white whitespace-nowrap">${formatMoney(amount)}</td>`;

            return `
                <tr class="kpi-breakdown-row cursor-pointer transition-colors hover:bg-slate-50 dark:hover:bg-white/[0.04]" data-reservation-id="${escapeKpiHtml(r.id)}" title="Click to view reservation details & staff handler">
                    <td class="px-4 py-2.5 font-semibold text-[#1c5c3c] dark:text-emerald-400 whitespace-nowrap">${escapeKpiHtml(idStr)}</td>
                    <td class="px-3 py-2.5 font-medium text-slate-900 dark:text-white">${escapeKpiHtml(r.customer_name || 'Guest')}</td>
                    <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 whitespace-nowrap">${checkInStr}</td>
                    <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 max-w-[220px] truncate" title="${escapeKpiHtml(r.amenities || 'None')}">${escapeKpiHtml(r.amenities || 'None')}</td>
                    <td class="px-3 py-2.5 whitespace-nowrap">
                        <span class="inline-flex items-center rounded border px-2 py-0.5 text-[11px] font-semibold ${getKpiStatusBadge(r.status)}">${escapeKpiHtml(r.status || 'Pending')}</span>
                    </td>
                    ${rightCols}
                </tr>
            `;
        }).join('');

        kpiBreakdownTableFoot.innerHTML = isRevenue
            ? `<tr>
                   <td colspan="6" class="px-4 py-2.5 text-[11px] uppercase tracking-wider">Total (${kpiFilteredRows.length} ${kpiFilteredRows.length === 1 ? 'reservation' : 'reservations'})</td>
                   <td class="px-4 py-2.5 text-right text-sm text-[#2a6a8f] dark:text-[#6ea9c9] whitespace-nowrap">${formatMoney(totalAmountAll)}</td>
               </tr>`
            : isGuests
                ? `<tr>
                       <td colspan="6" class="px-4 py-2.5 text-[11px] uppercase tracking-wider">Total (${kpiFilteredRows.length} ${kpiFilteredRows.length === 1 ? 'reservation' : 'reservations'})</td>
                       <td class="px-4 py-2.5 text-right text-sm text-[#4b8022] dark:text-[#96c76e] whitespace-nowrap">${totalGuestsAll} guests</td>
                   </tr>`
                : `<tr>
                       <td colspan="5" class="px-4 py-2.5 text-[11px] uppercase tracking-wider">Total (${kpiFilteredRows.length} ${kpiFilteredRows.length === 1 ? 'reservation' : 'reservations'})</td>
                       <td class="px-3 py-2.5 text-right whitespace-nowrap">${totalGuestsAll}</td>
                       <td class="px-4 py-2.5 text-right whitespace-nowrap">${formatMoney(totalAmountAll)}</td>
                   </tr>`;

        if (kpiBreakdownFooterCount) {
            kpiBreakdownFooterCount.textContent = `Showing ${startIdx + 1}–${endIdx} of ${kpiFilteredRows.length} records`;
        }
    };

    const openKpiReservationDetailModal = (row) => {
        if (!kpiReservationDetailModal || !row) return;
        const idStr = `#${String(row.id || '').padStart(4, '0')}`;
        if (kpiResDetailTitle) kpiResDetailTitle.textContent = `Reservation ${idStr} · ${row.customer_name || 'Guest'}`;
        if (kpiResDetailStatusBadge) {
            kpiResDetailStatusBadge.className = `inline-flex items-center rounded border px-2 py-0.5 text-[11px] font-semibold ${getKpiStatusBadge(row.status)}`;
            kpiResDetailStatusBadge.textContent = row.status || 'Pending';
        }
        if (kpiResDetailTypeBadge) {
            kpiResDetailTypeBadge.textContent = row.reservation_type || 'Online';
        }
        if (kpiResDetailSubtitle) {
            kpiResDetailSubtitle.textContent = 'Guest details, stay schedule, and staff handling log';
        }

        const handlers = Array.isArray(row.staff_handlers) ? row.staff_handlers : [];
        const uniqueStaffNames = Array.from(new Set(handlers.map(h => h.staff_name).filter(Boolean)));
        const primaryHandler = uniqueStaffNames.length ? uniqueStaffNames.join(', ') : 'None yet (Online booking / awaiting staff)';
        const stayDays = Number(row.total_days || 1);
        const stayLabel = stayDays > 1 ? `${stayDays} Days` : '1 Day';
        const schedText = (row.end_date && row.end_date !== row.check_in)
            ? `${row.check_in || '—'} (${row.start_slot || 'Daytime'}) → ${row.end_date} (${row.end_slot || 'Daytime'})`
            : `${row.check_in || '—'} · ${row.start_slot || (row.session === 'overnight' ? 'Overnight' : 'Daytime')}`;

        const handlersHtml = handlers.length > 0
            ? `<div class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white dark:divide-white/10 dark:border-white/10 dark:bg-white/[0.02]">
                ${handlers.map(h => `
                    <div class="flex items-start justify-between gap-3 px-3.5 py-2.5">
                        <div class="min-w-0">
                            <div class="font-semibold text-slate-900 dark:text-white">${escapeKpiHtml(h.staff_name)}</div>
                            <div class="text-[11px] text-slate-600 dark:text-slate-300">${escapeKpiHtml(h.title)}${h.description ? ' — ' + escapeKpiHtml(h.description) : ''}</div>
                        </div>
                        <div class="shrink-0 text-right">
                            ${h.payment_amount > 0 ? `<div class="font-semibold text-emerald-700 dark:text-emerald-400">${formatMoney(h.payment_amount)}</div>` : ''}
                            <div class="text-[11px] text-slate-400">${escapeKpiHtml(h.timestamp || '')}</div>
                        </div>
                    </div>
                `).join('')}
               </div>`
            : `<div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-3 text-slate-500 dark:border-white/10 dark:bg-white/[0.02] dark:text-slate-400">
                   No staff action has been recorded for this reservation yet.
               </div>`;

        if (kpiResDetailBody) {
            kpiResDetailBody.innerHTML = `
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 dark:border-white/10 dark:bg-white/[0.03]">
                        <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Guest / Booker</div>
                        <div class="mt-0.5 font-semibold text-slate-900 dark:text-white">${escapeKpiHtml(row.customer_name || 'Guest')}</div>
                        <div class="mt-1 text-[11px] text-slate-600 dark:text-slate-300">
                            ${row.phone ? escapeKpiHtml(row.phone) : 'No phone'}${row.email ? ' · ' + escapeKpiHtml(row.email) : ''}
                        </div>
                    </div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2.5 dark:border-white/10 dark:bg-white/[0.03]">
                        <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Handled By (Staff)</div>
                        <div class="mt-0.5 font-semibold text-slate-900 dark:text-white">${escapeKpiHtml(primaryHandler)}</div>
                        <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">${handlers.length} logged staff ${handlers.length === 1 ? 'action' : 'actions'}</div>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <div class="rounded-lg border border-slate-200 px-3 py-2 dark:border-white/10">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Guests</div>
                        <div class="mt-0.5 font-semibold text-slate-900 dark:text-white">${Number(row.guests || 0)} pax</div>
                    </div>
                    <div class="rounded-lg border border-slate-200 px-3 py-2 dark:border-white/10">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Duration</div>
                        <div class="mt-0.5 font-semibold text-slate-900 dark:text-white">${stayLabel}</div>
                    </div>
                    <div class="rounded-lg border border-slate-200 px-3 py-2 dark:border-white/10">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Payment</div>
                        <div class="mt-0.5 font-semibold text-slate-900 dark:text-white">${escapeKpiHtml(row.payment_status || 'Paid')}</div>
                    </div>
                    <div class="rounded-lg border border-slate-200 px-3 py-2 dark:border-white/10">
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Amount Paid</div>
                        <div class="mt-0.5 font-semibold text-slate-900 dark:text-white">${formatMoney(row.amount)}</div>
                    </div>
                </div>

                <div class="rounded-lg border border-slate-200 px-3.5 py-2.5 dark:border-white/10">
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Schedule &amp; Amenities</div>
                    <div class="mt-0.5 font-medium text-slate-900 dark:text-white">${escapeKpiHtml(schedText)}</div>
                    <div class="mt-1 text-slate-600 dark:text-slate-300">Amenities: ${escapeKpiHtml(row.amenities || 'None')}</div>
                </div>

                <div>
                    <div class="mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Staff Handling Activity</div>
                    ${handlersHtml}
                </div>
            `;
        }

        kpiReservationDetailModal.classList.remove('hidden');
        kpiReservationDetailModal.classList.add('flex');
        kpiReservationDetailModal.setAttribute('aria-hidden', 'false');
    };

    const closeKpiReservationDetailModal = () => {
        if (!kpiReservationDetailModal) return;
        kpiReservationDetailModal.classList.add('hidden');
        kpiReservationDetailModal.classList.remove('flex');
        kpiReservationDetailModal.setAttribute('aria-hidden', 'true');
    };

    const openKpiBreakdownModal = (mode) => {
        if (!kpiBreakdownModal) return;
        activeKpiMode = mode;
        currentKpiRows = getFilteredRows();

        const totalCount = currentKpiRows.length;
        const totalGuests = currentKpiRows.reduce((s, r) => s + Number(r.guests || 0), 0);
        const totalRevenue = currentKpiRows.reduce((s, r) => s + Number(r.amount || 0), 0);
        const daytimeRows = currentKpiRows.filter(r => r.session !== 'overnight');
        const overnightRows = currentKpiRows.filter(r => r.session === 'overnight');

        if (mode === 'reservations') {
            if (kpiBreakdownIcon) {
                kpiBreakdownIcon.className = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#e7f3ec] text-[#1c5c3c] dark:bg-[#1e2220] dark:text-[#6ab88c]';
                kpiBreakdownIcon.innerHTML = '<i class="bi bi-calendar-check text-base"></i>';
            }
            if (kpiBreakdownModalTitle) kpiBreakdownModalTitle.textContent = 'Total Reservations Breakdown';
            if (kpiBreakdownModalSubtitle) kpiBreakdownModalSubtitle.textContent = 'Active reservations matching your current report filters';
            if (kpiBreakdownStats) {
                kpiBreakdownStats.innerHTML = `
                    <div><span class="text-slate-500 dark:text-slate-400">Reservations:</span> <strong class="text-slate-900 dark:text-white">${totalCount}</strong></div>
                    <div><span class="text-slate-500 dark:text-slate-400">Daytime:</span> <strong class="text-slate-900 dark:text-white">${daytimeRows.length}</strong></div>
                    <div><span class="text-slate-500 dark:text-slate-400">Overnight:</span> <strong class="text-slate-900 dark:text-white">${overnightRows.length}</strong></div>
                `;
            }
        } else if (mode === 'guests') {
            const daytimeGuests = daytimeRows.reduce((s, r) => s + Number(r.guests || 0), 0);
            const overnightGuests = overnightRows.reduce((s, r) => s + Number(r.guests || 0), 0);
            const avgGuests = totalCount > 0 ? (totalGuests / totalCount).toFixed(1) : '0';
            if (kpiBreakdownIcon) {
                kpiBreakdownIcon.className = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#eaf5e1] text-[#4b8022] dark:bg-[#213316] dark:text-[#96c76e]';
                kpiBreakdownIcon.innerHTML = '<i class="bi bi-people text-base"></i>';
            }
            if (kpiBreakdownModalTitle) kpiBreakdownModalTitle.textContent = 'Total Guests Breakdown';
            if (kpiBreakdownModalSubtitle) kpiBreakdownModalSubtitle.textContent = 'Visitor volume across filtered reservations';
            if (kpiBreakdownStats) {
                kpiBreakdownStats.innerHTML = `
                    <div><span class="text-slate-500 dark:text-slate-400">Total Guests:</span> <strong class="text-slate-900 dark:text-white">${totalGuests}</strong></div>
                    <div><span class="text-slate-500 dark:text-slate-400">Avg / Booking:</span> <strong class="text-slate-900 dark:text-white">${avgGuests}</strong></div>
                    <div><span class="text-slate-500 dark:text-slate-400">Daytime / Overnight:</span> <strong class="text-slate-900 dark:text-white">${daytimeGuests} / ${overnightGuests}</strong></div>
                `;
            }
        } else {
            const daytimeRev = daytimeRows.reduce((s, r) => s + Number(r.amount || 0), 0);
            const overnightRev = overnightRows.reduce((s, r) => s + Number(r.amount || 0), 0);
            const avgRev = totalCount > 0 ? totalRevenue / totalCount : 0;
            if (kpiBreakdownIcon) {
                kpiBreakdownIcon.className = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#e5f0f6] text-[#2a6a8f] dark:bg-[#182c38] dark:text-[#6ea9c9]';
                kpiBreakdownIcon.innerHTML = '<i class="bi bi-cash-coin text-base"></i>';
            }
            if (kpiBreakdownModalTitle) kpiBreakdownModalTitle.textContent = 'Total Revenue Breakdown';
            if (kpiBreakdownModalSubtitle) kpiBreakdownModalSubtitle.textContent = 'Gross revenue from filtered reservations';
            if (kpiBreakdownStats) {
                kpiBreakdownStats.innerHTML = `
                    <div><span class="text-slate-500 dark:text-slate-400">Gross Revenue:</span> <strong class="text-slate-900 dark:text-white">${formatMoney(totalRevenue)}</strong></div>
                    <div><span class="text-slate-500 dark:text-slate-400">Avg / Booking:</span> <strong class="text-slate-900 dark:text-white">${formatMoney(avgRev)}</strong></div>
                    <div><span class="text-slate-500 dark:text-slate-400">Day / Night:</span> <strong class="text-slate-900 dark:text-white">${formatMoney(daytimeRev)} / ${formatMoney(overnightRev)}</strong></div>
                `;
            }
        }

        if (kpiBreakdownSearchInput) kpiBreakdownSearchInput.value = '';
        kpiCurrentPage = 1;
        renderKpiBreakdownTable(currentKpiRows);

        kpiBreakdownModal.classList.remove('hidden');
        kpiBreakdownModal.classList.add('flex');
        kpiBreakdownModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    };

    const closeKpiBreakdownModal = () => {
        if (!kpiBreakdownModal) return;
        kpiBreakdownModal.classList.add('hidden');
        kpiBreakdownModal.classList.remove('flex');
        kpiBreakdownModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    [
        ['kpiReservationsCard', 'reservations'],
        ['kpiGuestsCard', 'guests'],
        ['kpiRevenueCard', 'revenue'],
    ].forEach(([cardId, mode]) => {
        const cardEl = document.getElementById(cardId);
        if (!cardEl) return;
        cardEl.addEventListener('click', () => openKpiBreakdownModal(mode));
        cardEl.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                openKpiBreakdownModal(mode);
            }
        });
    });

    closeKpiBreakdownModalBtn?.addEventListener('click', closeKpiBreakdownModal);
    closeKpiBreakdownModalBtnFooter?.addEventListener('click', closeKpiBreakdownModal);
    kpiBreakdownModal?.addEventListener('click', (e) => {
        if (e.target === kpiBreakdownModal || e.target.hasAttribute('data-close-kpi-breakdown-modal')) {
            closeKpiBreakdownModal();
        }
    });

    kpiBreakdownSearchInput?.addEventListener('input', (e) => {
        const q = (e.target.value || '').trim().toLowerCase();
        kpiCurrentPage = 1;
        if (!q) {
            renderKpiBreakdownTable(currentKpiRows);
            return;
        }
        const filtered = currentKpiRows.filter((r) => {
            const haystack = `${r.id || ''} ${r.customer_name || ''} ${r.amenities || ''} ${r.status || ''} ${r.check_in || ''} ${r.payment_status || ''}`.toLowerCase();
            return haystack.includes(q);
        });
        renderKpiBreakdownTable(filtered);
    });

    kpiBreakdownPrevBtn?.addEventListener('click', () => {
        if (kpiCurrentPage > 1) {
            kpiCurrentPage--;
            renderKpiBreakdownTable(kpiFilteredRows);
        }
    });

    kpiBreakdownNextBtn?.addEventListener('click', () => {
        const totalPages = Math.max(1, Math.ceil(kpiFilteredRows.length / KPI_PAGE_SIZE));
        if (kpiCurrentPage < totalPages) {
            kpiCurrentPage++;
            renderKpiBreakdownTable(kpiFilteredRows);
        }
    });

    kpiBreakdownTableBody?.addEventListener('click', (e) => {
        const tr = e.target.closest('tr.kpi-breakdown-row');
        if (!tr) return;
        const resId = tr.dataset.reservationId;
        const found = currentKpiRows.find(r => String(r.id) === String(resId));
        if (found) {
            openKpiReservationDetailModal(found);
        }
    });

    closeKpiResDetailBtn?.addEventListener('click', closeKpiReservationDetailModal);
    closeKpiResDetailBtnFooter?.addEventListener('click', closeKpiReservationDetailModal);
    backToKpiBreakdownBtn?.addEventListener('click', closeKpiReservationDetailModal);
    kpiReservationDetailModal?.addEventListener('click', (e) => {
        if (e.target === kpiReservationDetailModal || e.target.hasAttribute('data-close-kpi-res-detail')) {
            closeKpiReservationDetailModal();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (kpiReservationDetailModal && !kpiReservationDetailModal.classList.contains('hidden')) {
                closeKpiReservationDetailModal();
                return;
            }
            if (kpiBreakdownModal && !kpiBreakdownModal.classList.contains('hidden')) {
                closeKpiBreakdownModal();
                return;
            }
            if (staffPaymentsDetailModal && !staffPaymentsDetailModal.classList.contains('hidden')) {
                closeStaffPaymentsDetailModal();
                return;
            }
            if (staffCollectionsModal && !staffCollectionsModal.classList.contains('hidden')) {
                closeStaffCollectionsModal();
            }
        }
    });

    adminLedgerSearchInput?.addEventListener('input', () => {
        ledgerSearchQuery = (adminLedgerSearchInput.value || '').trim().toLowerCase();
        ledgerCurrentPage = 1;
        renderLedgerPagination();
    });

    document.getElementById('adminLedgerFirstPageBtn')?.addEventListener('click', () => {
        ledgerCurrentPage = 1;
        renderLedgerPagination();
        const container = reservationsTable?.closest('.overflow-y-auto');
        if (container) container.scrollTop = 0;
    });

    document.getElementById('adminLedgerPrevPageBtn')?.addEventListener('click', () => {
        if (ledgerCurrentPage > 1) {
            ledgerCurrentPage--;
            renderLedgerPagination();
            const container = reservationsTable?.closest('.overflow-y-auto');
            if (container) container.scrollTop = 0;
        }
    });

    document.getElementById('adminLedgerNextPageBtn')?.addEventListener('click', () => {
        ledgerCurrentPage++;
        renderLedgerPagination();
        const container = reservationsTable?.closest('.overflow-y-auto');
        if (container) container.scrollTop = 0;
    });

    document.getElementById('adminLedgerLastPageBtn')?.addEventListener('click', () => {
        const allRows = Array.from(reservationsTable?.querySelectorAll('tbody tr.admin-ledger-row') || []);
        const matchingCount = allRows.filter((row) => {
            const mf = matchesFilter({
                amenities: row.dataset.amenity,
                status: row.dataset.status,
                check_in: row.dataset.checkin,
                session: row.dataset.session
            });
            if (!mf) return false;
            if (ledgerSearchQuery && !row.dataset.search?.includes(ledgerSearchQuery)) return false;
            return true;
        }).length;
        const totalPages = Math.max(1, Math.ceil(matchingCount / LEDGER_PAGE_SIZE));
        ledgerCurrentPage = totalPages;
        renderLedgerPagination();
        const container = reservationsTable?.closest('.overflow-y-auto');
        if (container) container.scrollTop = 0;
    });

    // ==========================================
    // SECTION SWITCHING (Matrix vs Standard vs AI Studio)
    // ==========================================
    const tabMatrix = document.getElementById('tabMatrixReports');
    const tabStandard = document.getElementById('tabStandardReports');
    const tabAi = document.getElementById('tabAiReports');
    const sectionMatrix = document.getElementById('matrixReportsSection');
    const sectionStandard = document.getElementById('standardReportsSection');
    const sectionAi = document.getElementById('aiReportsSection');

    const tabActiveClasses = ['is-active', 'bg-[#1c5c3c]', 'text-white', 'shadow-md', 'shadow-[#1c5c3c]/20'];
    const tabInactiveClasses = ['text-hp-text-muted', 'hover:text-hp-text', 'hover:bg-glass-hover'];

    const setTabButtonActive = (activeBtn, allBtns) => {
        allBtns.forEach(btn => {
            if (!btn) return;
            if (btn === activeBtn) {
                btn.classList.remove(...tabInactiveClasses);
                btn.classList.add(...tabActiveClasses);
            } else {
                btn.classList.remove(...tabActiveClasses);
                btn.classList.add(...tabInactiveClasses);
            }
        });
    };

    const renderStandardCharts = () => {
        if (!sectionStandard || sectionStandard.classList.contains('hidden')) return;
        const filteredRows = getFilteredRows();
        const filteredStaff = getFilteredStaffCollections();
        updateStaffCollectionsChart(filteredStaff);
        updateCharts(filteredRows);
        if (revenueChart) {
            revenueChart.resize();
            revenueChart.update('none');
        }
        if (staffCollectionsChart) {
            staffCollectionsChart.resize();
            staffCollectionsChart.update('none');
        }
    };

    const switchSection = (mode) => {
        const tabs = [tabMatrix, tabStandard];
        [sectionMatrix, sectionStandard].forEach(s => s?.classList.add('hidden'));

        if (mode === 'standard') {
            setTabButtonActive(tabStandard, tabs);
            sectionStandard?.classList.remove('hidden');
            localStorage.setItem('admin_reports_active_tab', 'standard');
            // Trigger chart render and resize once unhidden and painted by the browser
            requestAnimationFrame(() => {
                setTimeout(() => {
                    renderStandardCharts();
                }, 50);
            });
        } else {
            setTabButtonActive(tabMatrix, tabs);
            sectionMatrix?.classList.remove('hidden');
            localStorage.setItem('admin_reports_active_tab', 'matrix');
        }
    };

    tabMatrix?.addEventListener('click', () => switchSection('matrix'));
    tabStandard?.addEventListener('click', () => switchSection('standard'));

    // Observe size changes on standard reports section so charts reliably resize on visibility changes
    if (typeof ResizeObserver !== 'undefined' && sectionStandard) {
        let lastObservedWidth = 0;
        const ro = new ResizeObserver((entries) => {
            for (const entry of entries) {
                const curWidth = Math.round(entry.contentRect.width);
                if (curWidth > 50 && !sectionStandard.classList.contains('hidden')) {
                    if (lastObservedWidth === 0 || !revenueChart || !staffCollectionsChart || revenueChart.width === 0 || staffCollectionsChart.width === 0) {
                        renderStandardCharts();
                    } else if (Math.abs(curWidth - lastObservedWidth) > 10) {
                        revenueChart?.resize();
                        staffCollectionsChart?.resize();
                    }
                    lastObservedWidth = curWidth;
                } else if (sectionStandard.classList.contains('hidden')) {
                    lastObservedWidth = 0;
                }
            }
        });
        ro.observe(sectionStandard);
    }

    // Window resize handler
    window.addEventListener('resize', () => {
        if (sectionStandard && !sectionStandard.classList.contains('hidden')) {
            revenueChart?.resize();
            staffCollectionsChart?.resize();
        }
    });

    // Theme toggle observer
    const themeObserver = new MutationObserver(() => {
        if (sectionStandard && !sectionStandard.classList.contains('hidden')) {
            renderStandardCharts();
        }
    });
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

    // Check saved tab state or hash
    const savedTab = localStorage.getItem('admin_reports_active_tab');
    if (window.location.hash === '#ai' || savedTab === 'ai') {
        switchSection('ai');
    } else if (window.location.hash === '#standard' || window.location.hash === '#ledger' || savedTab === 'standard') {
        switchSection('standard');
    } else {
        switchSection('matrix');
    }

    // ==========================================
    // AI REPORT STUDIO CONTROLLER
    // ==========================================
    const aiForm = document.getElementById('aiReportForm');
    const aiQueryInput = document.getElementById('aiQueryInput');
    const aiSubmitBtn = document.getElementById('aiSubmitBtn');
    const aiSubmitIcon = document.getElementById('aiSubmitIcon');
    const aiSubmitText = document.getElementById('aiSubmitText');
    const aiClearBtn = document.getElementById('aiClearBtn');
    const aiEmptyState = document.getElementById('aiEmptyState');
    const aiLoadingState = document.getElementById('aiLoadingState');
    const aiLoadingText = document.getElementById('aiLoadingText');
    const aiReportResults = document.getElementById('aiReportResults');
    const aiPresetCards = document.querySelectorAll('.ai-preset-card');
    const aiSuggestBtns = document.querySelectorAll('.ai-suggest-btn');

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // Suggestion buttons fill
    aiSuggestBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            if (aiQueryInput) {
                aiQueryInput.value = btn.dataset.fill || btn.textContent.trim();
                aiQueryInput.focus();
            }
        });
    });

    // Clear input
    aiClearBtn?.addEventListener('click', () => {
        if (aiQueryInput) {
            aiQueryInput.value = '';
            aiQueryInput.focus();
        }
    });

    // Preset cards trigger immediate generation
    aiPresetCards.forEach(card => {
        card.addEventListener('click', () => {
            const prompt = card.dataset.aiPrompt || '';
            if (aiQueryInput) {
                aiQueryInput.value = prompt;
            }
            generateAiReport(prompt);
        });
    });

    // Form submit
    aiForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const query = aiQueryInput?.value?.trim() || '';
        if (!query) {
            aiQueryInput?.focus();
            return;
        }
        generateAiReport(query);
    });

    const generateAiReport = async (query) => {
        if (!query) return;

        // UI Loading state
        if (aiEmptyState) aiEmptyState.classList.add('hidden');
        if (aiReportResults) aiReportResults.classList.add('hidden');
        if (aiLoadingState) aiLoadingState.classList.remove('hidden');

        if (aiSubmitBtn) {
            aiSubmitBtn.disabled = true;
            if (aiSubmitText) aiSubmitText.textContent = 'Generating Analysis...';
            if (aiSubmitIcon) aiSubmitIcon.classList.add('animate-spin');
        }

        // Animated rotating loading messages
        const loadingMessages = [
            'Querying real-time park database...',
            'Mining reservations, guest demographics, and payments...',
            'Calculating revenue KPIs and financial forecasts...',
            'Formulating strategic executive insights...'
        ];
        let msgIndex = 0;
        const msgInterval = setInterval(() => {
            msgIndex = (msgIndex + 1) % loadingMessages.length;
            if (aiLoadingText) aiLoadingText.textContent = loadingMessages[msgIndex];
        }, 2200);

        try {
            const response = await fetch('/admin/api/reports/ai-analyze', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ query }),
            });

            clearInterval(msgInterval);

            const result = await response.json();

            if (!response.ok || !result.success || !result.data) {
                throw new Error(result.error || result.message || 'Failed to generate AI report');
            }

            renderAiReport(result.data, query);
        } catch (err) {
            clearInterval(msgInterval);
            console.error('AI Report Generation Error:', err);
            if (aiLoadingState) aiLoadingState.classList.add('hidden');
            if (aiReportResults) {
                aiReportResults.classList.remove('hidden');
                aiReportResults.innerHTML = `
                    <div class="rounded-3xl border border-red-500/20 bg-red-500/10 p-6 text-center shadow-glass">
                        <div class="mb-3 inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-red-500/20 text-red-600 dark:text-red-400">
                            <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </div>
                        <h4 class="m-0 mb-1 text-base font-bold text-hp-text">Analysis Generation Error</h4>
                        <p class="m-0 mb-4 text-xs text-hp-text-muted max-w-md mx-auto">${err.message || 'Unable to complete AI analysis right now. Please try again.'}</p>
                        <button type="button" class="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition-all hover:bg-emerald-700" onclick="window.retryAiReport()">
                            Retry Query
                        </button>
                    </div>
                `;
            }
        } finally {
            if (aiLoadingState) aiLoadingState.classList.add('hidden');
            if (aiSubmitBtn) {
                aiSubmitBtn.disabled = false;
                if (aiSubmitText) aiSubmitText.textContent = 'Generate AI Analysis';
                if (aiSubmitIcon) aiSubmitIcon.classList.remove('animate-spin');
            }
        }
    };

    window.retryAiReport = () => {
        const query = aiQueryInput?.value?.trim();
        if (query) generateAiReport(query);
    };

    const renderAiReport = (report, originalQuery) => {
        if (!aiReportResults) return;

        aiReportResults.classList.remove('hidden');

        const dateStr = new Date().toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });

        // 1. Key Metrics HTML
        let metricsHtml = '';
        if (Array.isArray(report.key_metrics) && report.key_metrics.length > 0) {
            metricsHtml = `
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-${Math.min(report.key_metrics.length, 4)}">
                    ${report.key_metrics.map(m => {
                let changeClass = 'text-hp-text-muted bg-glass';
                if (m.change_type === 'positive') changeClass = 'text-emerald-700 bg-emerald-500/10 border-emerald-500/20';
                else if (m.change_type === 'negative') changeClass = 'text-rose-700 bg-rose-500/10 border-rose-500/20';

                return `
                            <article class="flex flex-col justify-between rounded-2xl border border-glass-border bg-glass p-5 shadow-glass">
                                <span class="text-xs font-bold uppercase tracking-wider text-hp-text-muted">${m.label || 'Metric'}</span>
                                <div class="my-2 text-2xl md:text-3xl font-display font-bold text-hp-text">${m.value || '0'}</div>
                                ${m.subtext ? `<span class="inline-block self-start rounded-lg border border-glass-border px-2.5 py-1 text-[0.7rem] font-semibold ${changeClass}">${m.subtext}</span>` : ''}
                            </article>
                        `;
            }).join('')}
                </div>
            `;
        }

        // 2. Analytical Insights HTML
        let insightsHtml = '';
        if (Array.isArray(report.insights) && report.insights.length > 0) {
            insightsHtml = `
                <section class="rounded-3xl border border-glass-border bg-glass p-6 shadow-glass">
                    <div class="mb-4 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400">
                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                            </div>
                            <h3 class="m-0 text-base font-bold text-hp-text">Analytical Findings & Key Observations</h3>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        ${report.insights.map(item => {
                let badgeBg = 'bg-glass text-hp-text-muted';
                if (item.badge === 'High Impact') badgeBg = 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30';
                else if (item.badge === 'Trend') badgeBg = 'bg-blue-500/15 text-blue-700 dark:text-blue-300 border border-blue-500/30';
                else if (item.badge === 'Opportunity') badgeBg = 'bg-purple-500/15 text-purple-700 dark:text-purple-300 border border-purple-500/30';
                else if (item.badge === 'Alert') badgeBg = 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/30';

                return `
                                <div class="flex flex-col justify-between rounded-2xl border border-glass-border bg-glass-hover/40 p-4 transition-all hover:bg-glass-hover">
                                    <div>
                                        <div class="mb-2 flex items-center justify-between gap-2">
                                            <h4 class="m-0 text-sm font-bold text-hp-text">${item.headline || 'Key Insight'}</h4>
                                            ${item.badge ? `<span class="rounded-full px-2 py-0.5 text-[0.65rem] font-bold ${badgeBg}">${item.badge}</span>` : ''}
                                        </div>
                                        <p class="m-0 text-xs leading-relaxed text-hp-text-muted">${item.description || ''}</p>
                                    </div>
                                </div>
                            `;
            }).join('')}
                    </div>
                </section>
            `;
        }

        // 3. Breakdown Table HTML
        let tableHtml = '';
        if (report.table_data && Array.isArray(report.table_data.headers) && Array.isArray(report.table_data.rows)) {
            tableHtml = `
                <section class="rounded-3xl border border-glass-border bg-glass p-6 shadow-glass">
                    <div class="mb-4 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-purple-500/10 text-purple-600 dark:text-purple-400">
                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            </div>
                            <h3 class="m-0 text-base font-bold text-hp-text">${report.table_data.title || 'Structured Breakdown Table'}</h3>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-glass-border text-[0.7rem] uppercase tracking-wider text-hp-text-muted">
                                    ${report.table_data.headers.map(h => `<th class="py-3 px-4 font-bold">${h}</th>`).join('')}
                                </tr>
                            </thead>
                            <tbody>
                                ${report.table_data.rows.map(row => `
                                    <tr class="border-b border-glass-border/40 hover:bg-glass-hover/50">
                                        ${row.map((cell, idx) => `<td class="py-3 px-4 ${idx === 0 ? 'font-semibold text-hp-text' : 'text-hp-text-muted'}">${cell}</td>`).join('')}
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                </section>
            `;
        }

        // 4. Strategic Recommendations HTML
        let recsHtml = '';
        if (Array.isArray(report.recommendations) && report.recommendations.length > 0) {
            recsHtml = `
                <section class="rounded-3xl border border-glass-border bg-glass p-6 shadow-glass">
                    <div class="mb-4 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-500/10 text-teal-600 dark:text-teal-400">
                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                            </div>
                            <h3 class="m-0 text-base font-bold text-hp-text">Actionable Executive Recommendations</h3>
                        </div>
                    </div>
                    <div class="flex flex-col gap-3">
                        ${report.recommendations.map((rec, idx) => `
                            <div class="flex items-start gap-4 rounded-2xl border border-glass-border bg-glass-hover/40 p-4 transition-all hover:border-teal-500/30">
                                <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-xl bg-teal-500/20 text-xs font-bold text-teal-700 dark:text-teal-300">
                                    ${idx + 1}
                                </div>
                                <div class="flex flex-col">
                                    <h4 class="m-0 mb-1 text-sm font-bold text-hp-text">${rec.action || 'Strategic Action'}</h4>
                                    <p class="m-0 text-xs leading-relaxed text-hp-text-muted">${rec.detail || ''}</p>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </section>
            `;
        }

        // Assemble Full AI Report dynamically - only include components if present
        let sections = [];

        // Header and Executive Summary
        let summaryInner = report.executive_summary ? `
            <div class="pt-6">
                <div class="rounded-2xl border border-emerald-500/20 bg-emerald-500/5 p-5">
                    <div class="mb-2 flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Executive Summary
                    </div>
                    <p class="m-0 text-sm leading-relaxed text-hp-text font-medium">${report.executive_summary}</p>
                </div>
            </div>
        ` : '';

        sections.push(`
            <section class="rounded-3xl border border-glass-border bg-glass p-6 md:p-8 shadow-glass">
                <div class="flex flex-wrap items-center justify-between gap-4 ${summaryInner ? 'border-b border-glass-border pb-6' : ''}">
                    <div>
                        <div class="mb-2 flex items-center gap-2">
                            <span class="rounded-full bg-emerald-500/15 border border-emerald-500/30 px-3 py-0.5 text-xs font-bold text-emerald-700 dark:text-emerald-400">✨ AI Executive Intelligence</span>
                            <span class="text-xs text-hp-text-muted">• Generated ${dateStr}</span>
                        </div>
                        <h2 class="m-0 text-2xl md:text-3xl font-display font-bold text-hp-text">${report.title || 'Executive Analysis Report'}</h2>
                        <p class="m-0 mt-1 text-xs text-hp-text-muted italic">Query: "${originalQuery}"</p>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <button type="button" id="copyAiReportBtn" class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-glass-border bg-glass px-3.5 py-2 text-xs font-semibold text-hp-text transition-all hover:bg-glass-hover">
                            <svg class="h-4 w-4 text-hp-green-mid" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/></svg>
                            <span id="copyAiReportText">Copy Report</span>
                        </button>
                        <button type="button" id="printAiReportBtn" class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-glass-border bg-glass px-3.5 py-2 text-xs font-semibold text-hp-text transition-all hover:bg-glass-hover">
                            <svg class="h-4 w-4 text-hp-green-mid" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            Print Report
                        </button>
                    </div>
                </div>

                ${summaryInner}
            </section>
        `);

        if (metricsHtml) sections.push(metricsHtml);
        if (insightsHtml) sections.push(insightsHtml);
        if (tableHtml) sections.push(tableHtml);
        if (recsHtml) sections.push(recsHtml);

        // Follow-up Prompt Box
        sections.push(`
            <div class="rounded-3xl border border-glass-border bg-glass p-5 shadow-glass">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                        </div>
                        <div>
                            <h4 class="m-0 text-sm font-bold text-hp-text">Want to dig deeper into this data?</h4>
                            <p class="m-0 text-xs text-hp-text-muted">Ask a follow-up question or explore another scenario</p>
                        </div>
                    </div>
                    <button type="button" class="cursor-pointer shrink-0 rounded-xl border border-glass-border bg-glass px-4 py-2 text-xs font-semibold text-hp-text hover:bg-glass-hover" onclick="window.scrollTo({ top: document.getElementById('aiReportForm').offsetTop - 80, behavior: 'smooth' }); document.getElementById('aiQueryInput').focus();">
                        Ask Follow-up ↑
                    </button>
                </div>
            </div>
        `);

        aiReportResults.innerHTML = sections.join('\n');

        // Copy button handling
        const copyBtn = document.getElementById('copyAiReportBtn');
        const copyText = document.getElementById('copyAiReportText');
        copyBtn?.addEventListener('click', () => {
            let textToCopy = `HINAGUAN NATURE PARK - AI EXECUTIVE REPORT\n`;
            textToCopy += `Title: ${report.title || 'Executive Analysis'}\n`;
            textToCopy += `Date: ${dateStr}\n\n`;
            if (report.executive_summary) {
                textToCopy += `EXECUTIVE SUMMARY:\n${report.executive_summary}\n\n`;
            }

            if (Array.isArray(report.key_metrics) && report.key_metrics.length > 0) {
                textToCopy += `KEY METRICS:\n`;
                report.key_metrics.forEach(m => {
                    textToCopy += `• ${m.label}: ${m.value} (${m.subtext || ''})\n`;
                });
                textToCopy += `\n`;
            }

            if (Array.isArray(report.insights) && report.insights.length > 0) {
                textToCopy += `KEY INSIGHTS:\n`;
                report.insights.forEach(i => {
                    textToCopy += `• ${i.headline}: ${i.description}\n`;
                });
                textToCopy += `\n`;
            }

            if (Array.isArray(report.recommendations) && report.recommendations.length > 0) {
                textToCopy += `STRATEGIC RECOMMENDATIONS:\n`;
                report.recommendations.forEach((r, idx) => {
                    textToCopy += `${idx + 1}. ${r.action}: ${r.detail}\n`;
                });
            }

            navigator.clipboard.writeText(textToCopy).then(() => {
                if (copyText) copyText.textContent = '✓ Copied!';
                setTimeout(() => {
                    if (copyText) copyText.textContent = 'Copy Report';
                }, 2000);
            });
        });

        // Print button handling
        const printBtn = document.getElementById('printAiReportBtn');
        printBtn?.addEventListener('click', () => {
            window.print();
        });
    };

    applyFilters();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof window.AppPage?.['admin_reports'] === 'function') {
            window.AppPage['admin_reports']();
        }
    });
} else {
    if (document.getElementById('matrixReportsSection') || document.getElementById('standardReportsSection')) {
        if (typeof window.AppPage?.['admin_reports'] === 'function') {
            window.AppPage['admin_reports']();
        }
    }
}