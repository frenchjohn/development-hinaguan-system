import { Html5Qrcode } from 'html5-qrcode';
import { showToast, queueToast, showPendingToast, convertFlashToToast } from './toast.js';
import { openChargeCheckout } from './charge_checkout.js';

window.AppPage = window.AppPage || {};
window.AppPage['staff_reservations'] = function () {
    if (window.__staffReservationsAbortController) {
        window.__staffReservationsAbortController.abort();
    }
    window.__staffReservationsAbortController = new AbortController();
    const pageSignal = window.__staffReservationsAbortController.signal;

    window.addEventListener('spa:leaving', () => {
        if (window.__staffReservationsAbortController) {
            window.__staffReservationsAbortController.abort();
            window.__staffReservationsAbortController = null;
        }
    }, { once: true });

    const modal = document.getElementById('reservationModal');
    const modalBody = document.getElementById('reservationModalBody');
    const modalStatus = document.getElementById('reservationModalStatus');
    const closeButtons = document.querySelectorAll('[data-close-reservation-modal="true"]');
    const checkInModal = document.getElementById('checkInModal');
    const checkInForm = document.getElementById('checkInForm');
    const checkInCompanionModal = document.getElementById('checkInCompanionModal');
    const checkInCompanionForm = document.getElementById('checkInCompanionForm');
    const checkInBulkCompanionForm = document.getElementById('checkInBulkCompanionForm');
    const checkInCloseButtons = document.querySelectorAll('[data-close-check-in-modal="true"]');
    const scanQrBtn = document.getElementById('scanQrBtn');
    const scanQrModal = document.getElementById('scanQrModal');
    const stopQrBtn = document.getElementById('stopQrBtn');
    const qrScannerStatus = document.getElementById('qrScannerStatus');
    const qrScannerElement = document.getElementById('qrScanner');
    const scanQrCloseButtons = document.querySelectorAll('[data-close-scan-modal="true"]');
    const checkInCompanionCloseButtons = document.querySelectorAll('[data-close-check-in-companion-modal="true"]');
    const checkInAddCompanionBtn = document.getElementById('checkInAddCompanionBtn');
    const checkInBulkCompanionBtn = document.getElementById('checkInBulkCompanionBtn');
    const checkInCompanionList = document.getElementById('checkInCompanionList');
    const checkInCompanionHiddenFields = document.getElementById('checkInCompanionHiddenFields');
    const checkInPrimaryIsForeigner = document.getElementById('checkInPrimaryIsForeigner');
    const checkInCompanionIsForeigner = document.getElementById('checkInCompanionIsForeigner');
    const bulkCompanionModal = document.getElementById('bulkCompanionModal');
    const bulkCompanionBtnMinus = document.getElementById('bulkCompanionBtnMinus');
    const bulkCompanionBtnPlus = document.getElementById('bulkCompanionBtnPlus');
    const bulkQuantityInput = document.getElementById('bulkCompanionQuantity');

    if (bulkCompanionBtnMinus && bulkQuantityInput) {
        bulkCompanionBtnMinus.addEventListener('click', () => {
            let val = parseInt(bulkQuantityInput.value, 10) || 1;
            if (val > 1) {
                bulkQuantityInput.value = val - 1;
            }
        });
    }

    if (bulkCompanionBtnPlus && bulkQuantityInput) {
        bulkCompanionBtnPlus.addEventListener('click', () => {
            let val = parseInt(bulkQuantityInput.value, 10) || 1;
            if (val < parseInt(bulkQuantityInput.max || 50, 10)) {
                bulkQuantityInput.value = val + 1;
            }
        });
    }

    const bulkCompanionForm = document.getElementById('bulkCompanionForm');
    const bulkCompanionCloseButtons = document.querySelectorAll('[data-close-bulk-companion-modal="true"]');
    const companionSummaryModal = document.getElementById('companionSummaryModal');
    const companionSummaryBody = document.getElementById('companionSummaryBody');
    const companionSummaryCloseButtons = document.querySelectorAll('[data-close-companion-summary="true"]');
    const proceedToCheckInBtn = document.getElementById('proceedToCheckInBtn');
    const checkInConfirmationModal = document.getElementById('checkInConfirmationModal');
    const checkInConfirmationBody = document.getElementById('checkInConfirmationBody');
    const checkInConfirmationCloseButtons = document.querySelectorAll('[data-close-check-in-confirmation="true"]');
    const confirmCheckInBtn = document.getElementById('confirmCheckInBtn');
    let currentReservationData = null;
    let countdownTimer = null;
    const tableBody = document.getElementById('reservationTableBody');
    let rows = Array.from(tableBody?.querySelectorAll('.reservation-row') ?? []);
    const updateRowsReference = () => {
        rows = Array.from(tableBody?.querySelectorAll('.reservation-row') ?? []);
    };
    const searchInput = document.getElementById('reservationSearchInput');
    const searchClearBtn = document.getElementById('reservationSearchClearBtn');
    const sortSelect = document.getElementById('reservationSortSelect');
    const statusFilter = document.getElementById('reservationStatusFilter');
    const checkInFrom = document.getElementById('reservationDateFrom');
    const checkInTo = document.getElementById('reservationDateTo');
    const qrCameraSelect = document.getElementById('qrCameraSelect');
    const clearButton = document.getElementById('reservationFiltersClear');
    let html5QrCode = null;
    let qrScannerActive = false;
    const resultsCount = document.getElementById('reservationResultsCount');
    const filterToggle = document.getElementById('reservationFilterToggle');
    const filterPanel = document.getElementById('reservationFilterPanel');
    const refreshTableBtn = document.getElementById('refreshTableBtn');
    const reservationData = window.staffReservationData || {};
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const escapeHtml = (value) => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');

    const getInitials = (name) => String(name || '').trim().split(/\s+/)
        .filter(Boolean)
        .map(word => (word[0] || '').toUpperCase())
        .slice(0, 2)
        .join('') || '?';

    const formatPhilippinePhone = (phone) => {
        if (!phone) return '';
        const digits = String(phone).replace(/\D/g, '');
        if (digits.startsWith('639') && digits.length === 12) {
            return '09' + digits.slice(3);
        }
        if (digits.startsWith('9') && digits.length === 10) {
            return '0' + digits;
        }
        if (digits.startsWith('09') && digits.length === 11) {
            return digits;
        }
        return String(phone);
    };

    const formatReservationId = (id) => {
        if (id === null || id === undefined || id === '') return '';
        const digits = String(id).trim().replace(/\D/g, '');
        if (!digits) return String(id);
        return digits.length < 3 ? digits.padStart(3, '0') : digits;
    };

    const renderTimeSlots = (reservation) => {
        const slots = reservation?.time_slots || [];
        const totalDays = Number(reservation?.total_days || 1);
        if (totalDays > 1) {
            return `<span class="inline-flex items-center rounded-md border border-teal-200 bg-teal-50 px-2.5 py-0.5 text-[11px] font-semibold text-teal-800 dark:border-teal-800/40 dark:bg-teal-950/40 dark:text-teal-300 whitespace-nowrap">Continuous Stay (${totalDays}D)</span>`;
        }
        const badgeForSlot = (raw) => {
            const isNight = ['nighttime', 'overnight'].includes(String(raw).toLowerCase());
            const label = isNight ? 'Overnight' : escapeHtml(String(raw).replace(/nighttime/gi, 'Overnight'));
            const cls = isNight
                ? 'border-indigo-200 bg-indigo-50 text-indigo-800 dark:border-indigo-800/40 dark:bg-indigo-950/40 dark:text-indigo-300'
                : 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-800/40 dark:bg-amber-950/40 dark:text-amber-300';
            return `<span class="inline-flex items-center rounded-md border px-2.5 py-0.5 text-[11px] font-semibold ${cls} whitespace-nowrap">${label}</span>`;
        };
        if (slots.length > 0) {
            return `<div class="time-slot-labels flex flex-wrap items-center justify-center gap-1">${slots.map(badgeForSlot).join('')}</div>`;
        }
        return badgeForSlot(reservation?.start_slot || 'Daytime');
    };

    // Shared row markup (used by server rows, refresh + fallback renders)
    const buildRowCells = (reservation) => {
        const todayStr = new Date().toISOString().split('T')[0];
        const resDateStr = reservation.reservation_date ? String(reservation.reservation_date).split('T')[0] : '';
        const isToday = resDateStr === todayStr;
        const statusLower = String(reservation.status || '').toLowerCase();
        const isPendingOrConfirmed = ['pending', 'confirmed'].includes(statusLower);
        const isPastArrival = resDateStr && resDateStr < todayStr && isPendingOrConfirmed;

        let daysOverdue = 0;
        if (isPastArrival) {
            const rDate = new Date(resDateStr);
            const tDate = new Date(todayStr);
            daysOverdue = Math.max(1, Math.round((tDate - rDate) / (1000 * 60 * 60 * 24)));
        }

        const formatDate = (dateStr, endDateStr, totalDays) => {
            if (!dateStr) return '—';
            const date = new Date(dateStr);
            if (isNaN(date.getTime())) return dateStr;
            const sFormatted = date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
            const sDateOnly = String(dateStr).split('T')[0].split(' ')[0];
            const eDateOnly = endDateStr ? String(endDateStr).split('T')[0].split(' ')[0] : '';
            const daysCount = parseInt(totalDays, 10) || 1;

            if (eDateOnly && eDateOnly !== sDateOnly && daysCount > 1) {
                const endDate = new Date(endDateStr);
                const eFormatted = !isNaN(endDate.getTime())
                    ? endDate.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })
                    : endDateStr;
                if (eFormatted && eFormatted !== sFormatted) {
                    return `<div><p class="m-0 font-bold text-xs ${isPastArrival ? 'text-rose-600 dark:text-rose-400' : 'text-[var(--ink)]'}">${escapeHtml(sFormatted)} – ${escapeHtml(eFormatted)}</p><p class="m-0 mt-0.5 text-[10px] text-[var(--ink-muted)]">(${daysCount} Days Stay)</p>${isPastArrival ? `<p class="m-0 mt-0.5 text-[10px] font-semibold text-rose-600 dark:text-rose-400"><i class="bi bi-exclamation-triangle-fill me-1"></i>Overdue Arrival</p>` : ''}</div>`;
                }
            }
            return `<div><p class="m-0 font-bold text-xs ${isPastArrival ? 'text-rose-600 dark:text-rose-400' : 'text-[var(--ink)]'}">${escapeHtml(sFormatted)}</p><p class="m-0 mt-0.5 text-[10px] text-[var(--ink-muted)]">(1 Day Stay)</p>${isPastArrival ? `<p class="m-0 mt-0.5 text-[10px] font-semibold text-rose-600 dark:text-rose-400"><i class="bi bi-exclamation-triangle-fill me-1"></i>Overdue Arrival</p>` : ''}</div>`;
        };

        const badgeHtml = isToday
            ? `<span class="inline-flex items-center rounded border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-800 dark:border-emerald-800/40 dark:bg-emerald-950/40 dark:text-emerald-300">Today</span>`
            : (isPastArrival
                ? `<span class="inline-flex items-center rounded border border-red-200 bg-red-50 px-1.5 py-0.5 text-[10px] font-semibold text-red-700 dark:border-red-800/40 dark:bg-red-950/40 dark:text-red-300" title="Arrival date was ${escapeHtml(resDateStr)} (${daysOverdue} days overdue)">Overdue (${daysOverdue}d)</span>`
                : '');

        const statusColors = {
            pending: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/40',
            confirmed: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/40',
            'checked in': 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/40',
            'checked out': 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800/40',
            cancelled: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/40',
            'no show': 'bg-slate-50 text-slate-700 border-slate-200 dark:bg-slate-900/40 dark:text-slate-300 dark:border-slate-800/40',
        };
        const statusClass = statusColors[statusLower] || 'bg-gray-50 text-gray-700 border-gray-200 dark:bg-neutral-800 dark:text-gray-300 dark:border-neutral-700';

        return `
                <td class="py-3 px-4 text-center whitespace-nowrap border-b border-[var(--border)]">
                    <span class="inline-flex items-center gap-0.5 rounded-lg bg-gray-100 dark:bg-neutral-800 px-2 py-0.5 text-xs font-bold text-[var(--ink)] font-mono">
                        <i class="bi bi-hash text-[10px] text-[var(--ink-muted)]"></i>${escapeHtml(formatReservationId(reservation.id))}
                    </span>
                </td>
                <td class="py-3 px-4 border-b border-[var(--border)]">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-8 w-8 shrink-0 select-none items-center justify-center rounded-lg bg-[#155e3c] text-xs font-bold uppercase text-white">${escapeHtml(getInitials(reservation.booker_name))}</span>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-bold text-xs text-[var(--ink)] leading-snug">${escapeHtml(reservation.booker_name)}</span>
                                ${badgeHtml}
                            </div>
                            <p class="m-0 mt-0.5 text-[11px] text-[var(--ink-muted)] truncate max-w-xs">${escapeHtml(reservation.email)}</p>
                        </div>
                    </div>
                </td>
                <td class="py-3 px-4 whitespace-nowrap border-b border-[var(--border)]">${formatDate(reservation.reservation_date, reservation.end_date, reservation.total_days)}</td>
                <td class="py-3 px-4 text-center whitespace-nowrap border-b border-[var(--border)]">${renderTimeSlots(reservation)}</td>
                <td class="py-3 px-4 text-center whitespace-nowrap border-b border-[var(--border)]">
                    <span class="reservation-status inline-flex items-center justify-center rounded-lg border px-2.5 py-1 text-xs font-semibold ${statusClass}">${escapeHtml(reservation.status)}</span>
                </td>
                <td class="py-3 px-4 text-right whitespace-nowrap border-b border-[var(--border)]">
                    <span class="font-bold text-xs text-[var(--ink)]">₱${Number(reservation.total_amount || 0).toFixed(2)}</span>
                </td>
            `;
    };

    let pendingReservationId = null;
    let checkInCompanions = [];
    let existingReservationGuests = [];
    let primaryGuestToUpdate = null;
    let currentModalReservationId = null;
    let companionCount = 0;
    let bulkCompanionGroups = [];
    let checkInPrimaryGuest = {
        first_name: '',
        middle_name: '',
        last_name: '',
        age: '',
        gender: '',
        is_foreigner: false,
        phone: '',
        email: '',
        has_pool_access: false,
        amenity_id: '',
    };

    const checkInEntranceOption = document.getElementById('checkInEntranceOption');
    const checkInEntranceOptionHelp = document.getElementById('checkInEntranceOptionHelp');
    const checkInPoolOption = document.getElementById('checkInPoolOption');
    const checkInPoolOptionHelp = document.getElementById('checkInPoolOptionHelp');
    const checkInPrimaryGuestPoolWrap = document.getElementById('checkInPrimaryGuestPoolWrap');
    const checkInPrimaryGuestHasPool = document.getElementById('checkInPrimaryGuestHasPool');
    const checkInCompanionPoolWrap = document.getElementById('checkInCompanionPoolWrap');
    const checkInCompanionHasPool = document.getElementById('checkInCompanionHasPool');
    const checkInBulkCompanionPoolWrap = document.getElementById('checkInBulkCompanionPoolWrap');
    const checkInBulkCompanionQuantity = document.getElementById('checkInBulkCompanionQuantity');
    const checkInBulkPoolQuantity = document.getElementById('checkInBulkPoolQuantity');
    const checkInBulkPoolQtyHint = document.getElementById('checkInBulkPoolQtyHint');
    const checkInBulkQtyMinusBtn = document.getElementById('checkInBulkQtyMinusBtn');
    const checkInBulkQtyPlusBtn = document.getElementById('checkInBulkQtyPlusBtn');

    const syncCheckInEntranceOptionUI = () => {
        const opt = checkInEntranceOption?.value || 'all_paid';
        if (checkInEntranceOptionHelp) {
            if (opt === 'all_free') {
                checkInEntranceOptionHelp.textContent = 'All guests receive complimentary entrance at no additional charge (Promo • ₱0.00).';
            } else {
                checkInEntranceOptionHelp.textContent = 'All guests will pay the standard entrance fee based on age.';
            }
        }
    };

    const getResAmenityBenefits = (amenityId) => {
        if (!amenityId) return { free_entrance: false, free_pool: false };
        const resAmenities = currentReservationData?.reservation_amenities || [];
        if (amenityId === 'all') {
            const nonChargeable = resAmenities.filter(ra => {
                const am = ra.amenity || {};
                const fullAm = (window.ALL_AMENITIES || []).find(a => String(a.id) === String(am.id || ra.amenity_id));
                const perHead = parseFloat(am.additional_per_head ?? fullAm?.additional_per_head ?? ra.additional_per_head ?? 0) || 0;
                return perHead <= 0;
            });
            const hasFreeEntrance = nonChargeable.some(ra => {
                const am = ra.amenity || {};
                const fullAm = (window.ALL_AMENITIES || []).find(a => String(a.id) === String(am.id || ra.amenity_id));
                return Boolean(am.free_entrance || am.benefits?.free_entrance || fullAm?.benefits?.free_entrance || fullAm?.free_entrance);
            });
            const hasFreePool = nonChargeable.some(ra => {
                const am = ra.amenity || {};
                const fullAm = (window.ALL_AMENITIES || []).find(a => String(a.id) === String(am.id || ra.amenity_id));
                return Boolean(am.free_pool || am.benefits?.free_pool || fullAm?.benefits?.free_pool || fullAm?.free_pool);
            });
            return { free_entrance: hasFreeEntrance, free_pool: hasFreePool };
        }
        const ra = resAmenities.find(r => String(r.amenity?.id || r.amenity_id) === String(amenityId));
        if (!ra) {
            const fullAm = (window.ALL_AMENITIES || []).find(a => String(a.id) === String(amenityId));
            if (!fullAm) return { free_entrance: false, free_pool: false };
            return {
                free_entrance: Boolean(fullAm.free_entrance || fullAm.benefits?.free_entrance),
                free_pool: Boolean(fullAm.free_pool || fullAm.benefits?.free_pool),
            };
        }
        const am = ra.amenity || {};
        const fullAm = (window.ALL_AMENITIES || []).find(a => String(a.id) === String(am.id || ra.amenity_id));
        return {
            free_entrance: Boolean(am.free_entrance || am.benefits?.free_entrance || fullAm?.benefits?.free_entrance || fullAm?.free_entrance),
            free_pool: Boolean(am.free_pool || am.benefits?.free_pool || fullAm?.benefits?.free_pool || fullAm?.free_pool),
        };
    };

    const autoSyncCheckInPoolAccessPolicy = () => {
        if (!checkInPoolOption) return;

        const resAmenities = currentReservationData?.reservation_amenities || [];
        const defaultAmId = resAmenities.length === 1
            ? String(resAmenities[0].amenity?.id || resAmenities[0].amenity_id || '')
            : '';

        const guestModeVal = (checkInForm?.querySelector('input[name="check_in_guest_mode"]:checked')?.value)
            || (checkInForm?.querySelector('input[name="check_in_guest_mode"]')?.value)
            || 'with_primary';
        const hasPrimary = guestModeVal !== 'without_primary';

        let totalGuests = 0;
        let guestsWithPoolBenefit = 0;
        let guestsWithManualPool = 0;

        if (hasPrimary) {
            totalGuests += 1;
            const primaryAmId = (checkInPrimaryGuest.amenity_id !== undefined && checkInPrimaryGuest.amenity_id !== null)
                ? String(checkInPrimaryGuest.amenity_id).trim()
                : ((document.getElementById('checkInMainAmenity')?.value || '').trim() || defaultAmId);
            const pBenefits = getResAmenityBenefits(primaryAmId);
            if (pBenefits.free_pool) {
                guestsWithPoolBenefit += 1;
            } else if (checkInPrimaryGuest.has_pool_access || Boolean(checkInPrimaryGuestHasPool?.checked)) {
                guestsWithManualPool += 1;
            }
        }

        checkInCompanions.forEach((c) => {
            totalGuests += 1;
            const cAmId = (c.amenity_id !== undefined && c.amenity_id !== null && c.amenity_id !== '')
                ? String(c.amenity_id)
                : '';
            const cBenefits = getResAmenityBenefits(cAmId);
            if (cBenefits.free_pool) {
                guestsWithPoolBenefit += 1;
            } else if (c.has_pool_access) {
                guestsWithManualPool += 1;
            }
        });

        bulkCompanionGroups.forEach((g) => {
            const qty = parseInt(g.quantity, 10) || 1;
            totalGuests += qty;
            const gAmId = (g.amenity_id !== undefined && g.amenity_id !== null && g.amenity_id !== '')
                ? String(g.amenity_id)
                : '';
            const gBenefits = getResAmenityBenefits(gAmId);
            if (gBenefits.free_pool) {
                guestsWithPoolBenefit += qty;
            } else {
                const pQty = Math.min(Math.max(0, parseInt(g.pool_quantity, 10) || 0), qty);
                guestsWithManualPool += pQty;
            }
        });

        if (totalGuests > 0 && guestsWithPoolBenefit === totalGuests) {
            checkInPoolOption.value = 'all_free';
        } else if (guestsWithPoolBenefit > 0 || guestsWithManualPool > 0) {
            if (checkInPoolOption.value !== 'all_paid') {
                checkInPoolOption.value = 'specific';
            }
        } else {
            if (checkInPoolOption.value !== 'all_paid') {
                checkInPoolOption.value = 'no_pool';
            }
        }
    };

    const syncCheckInCompanionAmenityBenefitsUI = () => {
        const bulkAmSelect = document.getElementById('checkInBulkCompanionAmenity');
        const bulkAmId = bulkAmSelect?.value || '';
        const bulkBenefits = getResAmenityBenefits(bulkAmId);

        const bulkPoolWrap = document.getElementById('checkInBulkCompanionPoolWrap');
        const bulkPoolCheckbox = document.getElementById('checkInBulkCompanionHasPool');
        const bulkPoolBadge = document.getElementById('checkInBulkCompanionPoolBenefitBadge');
        const bulkPoolSubtext = document.getElementById('checkInBulkCompanionPoolSubtext');
        const bulkBenefitBadge = document.getElementById('checkInBulkCompanionAmenityBenefitBadge');
        const bulkBenefitText = document.getElementById('checkInBulkCompanionAmenityBenefitText');

        if (bulkPoolWrap && bulkPoolCheckbox) {
            bulkPoolWrap.style.display = 'flex';
            if (bulkBenefits.free_pool) {
                bulkPoolCheckbox.checked = true;
                bulkPoolCheckbox.disabled = true;
                if (bulkPoolBadge) bulkPoolBadge.classList.remove('hidden');
                if (bulkPoolSubtext) bulkPoolSubtext.textContent = 'Complimentary with assigned amenity';
            } else {
                bulkPoolCheckbox.disabled = false;
                if (bulkPoolCheckbox.dataset.manuallyChecked !== 'true') {
                    bulkPoolCheckbox.checked = false;
                }
                if (bulkPoolBadge) bulkPoolBadge.classList.add('hidden');
                if (bulkPoolSubtext) bulkPoolSubtext.textContent = 'Standard pool access fee applies (₱40/guest)';
            }
        }

        if (bulkBenefitBadge) {
            if (bulkBenefits.free_pool || bulkBenefits.free_entrance) {
                bulkBenefitBadge.classList.remove('hidden');
                bulkBenefitBadge.classList.add('flex');
                const parts = [];
                if (bulkBenefits.free_entrance) parts.push('Free Entrance');
                if (bulkBenefits.free_pool) parts.push('Free Pool Access');
                if (bulkBenefitText) bulkBenefitText.textContent = `Includes ${parts.join(' & ')}`;
            } else {
                bulkBenefitBadge.classList.add('hidden');
                bulkBenefitBadge.classList.remove('flex');
            }
        }

        const singleAmSelect = document.getElementById('checkInCompanionAmenity');
        const singleAmId = singleAmSelect?.value || '';
        const singleBenefits = getResAmenityBenefits(singleAmId);

        const singlePoolWrap = document.getElementById('checkInCompanionPoolWrap');
        const singlePoolCheckbox = document.getElementById('checkInCompanionHasPool');
        const singlePoolBadge = document.getElementById('checkInCompanionPoolBenefitBadge');
        const singlePoolSubtext = document.getElementById('checkInCompanionPoolSubtext');
        const singleBenefitBadge = document.getElementById('checkInCompanionAmenityBenefitBadge');
        const singleBenefitText = document.getElementById('checkInCompanionAmenityBenefitText');

        if (singlePoolWrap && singlePoolCheckbox) {
            singlePoolWrap.style.display = 'flex';
            if (singleBenefits.free_pool) {
                singlePoolCheckbox.checked = true;
                singlePoolCheckbox.disabled = true;
                if (singlePoolBadge) singlePoolBadge.classList.remove('hidden');
                if (singlePoolSubtext) singlePoolSubtext.textContent = 'Complimentary with assigned amenity';
            } else {
                singlePoolCheckbox.disabled = false;
                if (singlePoolCheckbox.dataset.manuallyChecked !== 'true') {
                    singlePoolCheckbox.checked = false;
                }
                if (singlePoolBadge) singlePoolBadge.classList.add('hidden');
                if (singlePoolSubtext) singlePoolSubtext.textContent = 'Grant pool access (Standard fee applies)';
            }
        }

        if (singleBenefitBadge) {
            if (singleBenefits.free_pool || singleBenefits.free_entrance) {
                singleBenefitBadge.classList.remove('hidden');
                singleBenefitBadge.classList.add('flex');
                const parts = [];
                if (singleBenefits.free_entrance) parts.push('Free Entrance');
                if (singleBenefits.free_pool) parts.push('Free Pool Access');
                if (singleBenefitText) singleBenefitText.textContent = `Includes ${parts.join(' & ')}`;
            } else {
                singleBenefitBadge.classList.add('hidden');
                singleBenefitBadge.classList.remove('flex');
            }
        }
    };

    const syncCheckInPoolOptionUI = () => {
        const opt = checkInPoolOption?.value || 'no_pool';
        const isSpecific = opt === 'specific';
        const isAllPaid = opt === 'all_paid';
        const isAllFree = opt === 'all_free';
        const isNoPool = opt === 'no_pool';

        if (checkInPrimaryGuestPoolWrap) {
            checkInPrimaryGuestPoolWrap.style.display = (isSpecific || isNoPool) ? 'flex' : 'none';
        }
        syncCheckInCompanionAmenityBenefitsUI();

        const poolCompactText = document.getElementById('checkInPoolCompactText');
        if (poolCompactText) {
            if (isNoPool) {
                poolCompactText.textContent = 'Pool: None';
            } else if (isSpecific) {
                poolCompactText.textContent = 'Pool: Specific Access';
            } else if (isAllPaid) {
                poolCompactText.textContent = 'Pool: All Paid';
            } else if (isAllFree) {
                poolCompactText.textContent = 'Pool: Free Promo';
            }
        }

        if (checkInPoolOptionHelp) {
            if (isNoPool) {
                checkInPoolOptionHelp.textContent = 'No pool fee will be charged for any guest in this reservation.';
            } else if (isSpecific) {
                checkInPoolOptionHelp.textContent = 'Custom: specify which primary guest, companions, and group counts have pool access.';
            } else if (isAllPaid) {
                checkInPoolOptionHelp.textContent = 'Standard pool fee will be applied to all guests in this reservation.';
            } else if (isAllFree) {
                checkInPoolOptionHelp.textContent = 'All guests receive complimentary pool access at no additional charge (Promo • ₱0.00).';
            }
        }

        const legacyInput = document.getElementById('checkInIncludePoolLegacy');
        if (legacyInput) {
            legacyInput.value = (isAllPaid || isAllFree || isSpecific) ? '1' : '0';
        }
    };

    const syncCheckInBulkPoolMax = () => {
        if (!checkInBulkCompanionQuantity || !checkInBulkPoolQuantity) return;
        const maxVal = parseInt(checkInBulkCompanionQuantity.value, 10) || 1;
        checkInBulkPoolQuantity.max = maxVal;
        const curPoolVal = parseInt(checkInBulkPoolQuantity.value, 10) || 0;
        const clampedVal = Math.min(Math.max(0, curPoolVal), maxVal);
        checkInBulkPoolQuantity.value = clampedVal;
        if (checkInBulkPoolQtyHint) {
            checkInBulkPoolQtyHint.textContent = `${clampedVal} of ${maxVal}`;
        }
    };

    checkInBulkCompanionQuantity?.addEventListener('input', syncCheckInBulkPoolMax);
    checkInBulkCompanionQuantity?.addEventListener('change', syncCheckInBulkPoolMax);
    checkInBulkPoolQuantity?.addEventListener('input', syncCheckInBulkPoolMax);
    checkInBulkPoolQuantity?.addEventListener('change', syncCheckInBulkPoolMax);

    checkInBulkQtyMinusBtn?.addEventListener('click', () => {
        if (!checkInBulkCompanionQuantity) return;
        const cur = parseInt(checkInBulkCompanionQuantity.value, 10) || 1;
        if (cur > 1) {
            checkInBulkCompanionQuantity.value = cur - 1;
            syncCheckInBulkPoolMax();
        }
    });

    checkInBulkQtyPlusBtn?.addEventListener('click', () => {
        if (!checkInBulkCompanionQuantity) return;
        const cur = parseInt(checkInBulkCompanionQuantity.value, 10) || 1;
        if (cur < 500) {
            checkInBulkCompanionQuantity.value = cur + 1;
            syncCheckInBulkPoolMax();
        }
    });

    const getAgeFromGroup = (ageGroup) => {
        const ageMap = {
            '0-12': 6,
            '13-17': 15,
            '18-59': 30,
            '60+': 65
        };
        return ageMap[ageGroup] || 30;
    };

    const getTotalCheckInCompanionCount = () => {
        const singleCount = checkInCompanions.length;
        const bulkCount = bulkCompanionGroups.reduce((acc, g) => acc + (parseInt(g.quantity, 10) || 0), 0);
        return singleCount + bulkCount;
    };

    const getGenderBadgeHtml = (gender) => {
        const isFemale = String(gender || '').trim().toLowerCase() === 'female';
        if (isFemale) {
            return `<span class="inline-flex h-6 w-6 items-center justify-center rounded-lg bg-pink-500/15 text-pink-600 dark:text-pink-400 border border-pink-500/25 shrink-0 shadow-2xs" title="Gender: Female"><i class="bi bi-gender-female text-xs font-bold"></i></span>`;
        }
        return `<span class="inline-flex h-6 w-6 items-center justify-center rounded-lg bg-blue-500/15 text-blue-600 dark:text-blue-400 border border-blue-500/25 shrink-0 shadow-2xs" title="Gender: Male"><i class="bi bi-gender-male text-xs font-bold"></i></span>`;
    };

    const getAgeBadgeHtml = (ageText) => {
        return `<span class="inline-flex items-center gap-1 rounded-md bg-emerald-100/70 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300 border border-emerald-300/70 dark:border-emerald-800/60 px-2 py-0.5 text-xs font-semibold shadow-2xs shrink-0">${escapeHtml(ageText)}</span>`;
    };

    const getNationalityBadgeHtml = (nationality) => {
        return `<span class="inline-flex items-center gap-1 rounded-md bg-amber-100/70 text-amber-900 dark:bg-amber-950/50 dark:text-amber-200 border border-amber-300/70 dark:border-amber-800/60 px-2 py-0.5 text-xs font-semibold shadow-2xs shrink-0">${escapeHtml(nationality)}</span>`;
    };

    // Modal Staged companion search and filter controls
    const checkInModalCompanionPreviewList = document.getElementById('checkInModalCompanionPreviewList');
    const checkInModalCompanionPreviewCountBadge = document.getElementById('checkInModalCompanionPreviewCountBadge');
    const checkInModalCompanionFooterSummary = document.getElementById('checkInModalCompanionFooterSummary');
    const checkInModalCompanionClearAllBtn = document.getElementById('checkInModalCompanionClearAllBtn');
    const toggleCheckInModalCompanionFilterBtn = document.getElementById('toggleCheckInModalCompanionFilterBtn');
    const checkInModalCompanionFilterToolbar = document.getElementById('checkInModalCompanionFilterToolbar');
    const checkInModalCompanionSearchInput = document.getElementById('checkInModalCompanionSearchInput');
    const checkInModalCompanionFilterGender = document.getElementById('checkInModalCompanionFilterGender');
    const checkInModalCompanionFilterAgeGroup = document.getElementById('checkInModalCompanionFilterAgeGroup');
    const checkInModalCompanionFilterResetBtn = document.getElementById('checkInModalCompanionFilterResetBtn');

    toggleCheckInModalCompanionFilterBtn?.addEventListener('click', () => {
        if (!checkInModalCompanionFilterToolbar) return;
        const isHidden = checkInModalCompanionFilterToolbar.classList.contains('hidden');
        if (isHidden) {
            checkInModalCompanionFilterToolbar.classList.remove('hidden');
            checkInModalCompanionFilterToolbar.classList.add('flex');
            toggleCheckInModalCompanionFilterBtn.classList.add('bg-hp-green/15', 'border-hp-green/40', 'text-hp-green');
            checkInModalCompanionSearchInput?.focus();
        } else {
            checkInModalCompanionFilterToolbar.classList.add('hidden');
            checkInModalCompanionFilterToolbar.classList.remove('flex');
            toggleCheckInModalCompanionFilterBtn.classList.remove('bg-hp-green/15', 'border-hp-green/40', 'text-hp-green');
        }
    });

    checkInModalCompanionSearchInput?.addEventListener('input', () => renderCheckInModalCompanionPreview());
    checkInModalCompanionFilterGender?.addEventListener('change', () => renderCheckInModalCompanionPreview());
    checkInModalCompanionFilterAgeGroup?.addEventListener('change', () => renderCheckInModalCompanionPreview());
    checkInModalCompanionFilterResetBtn?.addEventListener('click', () => {
        if (checkInModalCompanionSearchInput) checkInModalCompanionSearchInput.value = '';
        if (checkInModalCompanionFilterGender) checkInModalCompanionFilterGender.value = '';
        if (checkInModalCompanionFilterAgeGroup) checkInModalCompanionFilterAgeGroup.value = '';
        renderCheckInModalCompanionPreview();
    });

    // Check-In Companion Group Edit Modal Controls
    const checkInCompanionGroupEditModal = document.getElementById('checkInCompanionGroupEditModal');
    const checkInGroupEditForm = document.getElementById('checkInGroupEditForm');
    const checkInGroupEditGroupIndex = document.getElementById('checkInGroupEditGroupIndex');
    const checkInGroupEditDemographicsBadge = document.getElementById('checkInGroupEditDemographicsBadge');
    const checkInGroupEditAmenityBadge = document.getElementById('checkInGroupEditAmenityBadge');
    const checkInGroupEditQuantityInput = document.getElementById('checkInGroupEditQuantityInput');
    const checkInGroupEditQtyMinusBtn = document.getElementById('checkInGroupEditQtyMinusBtn');
    const checkInGroupEditQtyPlusBtn = document.getElementById('checkInGroupEditQtyPlusBtn');
    const checkInGroupEditAccessRow = document.getElementById('checkInGroupEditAccessRow');
    const checkInGroupEditPoolWrap = document.getElementById('checkInGroupEditPoolWrap');
    const checkInGroupEditPoolInput = document.getElementById('checkInGroupEditPoolInput');
    const checkInGroupEditPoolHint = document.getElementById('checkInGroupEditPoolHint');
    const checkInGroupEditPoolMinusBtn = document.getElementById('checkInGroupEditPoolMinusBtn');
    const checkInGroupEditPoolPlusBtn = document.getElementById('checkInGroupEditPoolPlusBtn');
    const checkInGroupEditPoolZeroBtn = document.getElementById('checkInGroupEditPoolZeroBtn');
    const checkInGroupEditPoolAllBtn = document.getElementById('checkInGroupEditPoolAllBtn');

    const openCheckInGroupEditModal = (groupIndex) => {
        const group = bulkCompanionGroups[groupIndex];
        if (!group || !checkInCompanionGroupEditModal) return;

        if (checkInGroupEditGroupIndex) checkInGroupEditGroupIndex.value = groupIndex;
        const nationality = group.is_foreigner ? 'Foreigner' : 'Filipino';
        const rateLabel = (group.age_group === '0-12') ? 'Child' : 'Adult';

        if (checkInGroupEditDemographicsBadge) {
            checkInGroupEditDemographicsBadge.innerHTML = `
                ${getGenderBadgeHtml(group.gender)}
                <span class="text-xs font-bold text-hp-text dark:text-gray-100">Age ${escapeHtml(group.age_group)} <span class="font-normal text-hp-text-muted">(${rateLabel})</span></span>
                <span class="text-hp-text-muted/40">•</span>
                <span class="inline-flex items-center text-xs font-medium text-hp-text-muted">${group.is_foreigner ? 'Foreigner' : 'Filipino'}</span>
            `;
            checkInGroupEditDemographicsBadge.className = 'flex flex-wrap items-center gap-2';
        }

        const resAmenities = currentReservationData?.reservation_amenities || [];
        if (checkInGroupEditAmenityBadge) {
            if (group.amenity_id === 'all') {
                checkInGroupEditAmenityBadge.innerHTML = `<i class="bi bi-house-door-fill me-1"></i>All Availed Amenities (No Extra Head Charge)`;
                checkInGroupEditAmenityBadge.classList.remove('hidden');
            } else if (group.amenity_id) {
                const foundAm = resAmenities.find(ra => String(ra.amenity?.id || ra.amenity_id) === String(group.amenity_id));
                if (foundAm) {
                    const amName = foundAm?.amenity?.amenities_name || 'Amenity';
                    checkInGroupEditAmenityBadge.innerHTML = `<i class="bi bi-house-door-fill me-1"></i>${escapeHtml(amName)}`;
                    checkInGroupEditAmenityBadge.classList.remove('hidden');
                } else {
                    checkInGroupEditAmenityBadge.classList.add('hidden');
                }
            } else {
                checkInGroupEditAmenityBadge.classList.add('hidden');
            }
        }

        const qty = parseInt(group.quantity, 10) || 1;
        if (checkInGroupEditQuantityInput) {
            checkInGroupEditQuantityInput.value = qty;
        }

        const groupBenefits = getResAmenityBenefits(group.amenity_id);
        const currentPoolOpt = checkInPoolOption?.value || 'no_pool';
        const showPool = !groupBenefits.free_pool && (currentPoolOpt === 'specific' || currentPoolOpt === 'no_pool');

        const curPool = Math.min(Math.max(0, parseInt(group.pool_quantity, 10) || 0), qty);
        if (checkInGroupEditPoolInput) {
            checkInGroupEditPoolInput.value = curPool;
            checkInGroupEditPoolInput.max = qty;
        }
        if (checkInGroupEditPoolHint) {
            checkInGroupEditPoolHint.textContent = `${curPool} of ${qty} with pool`;
        }

        if (checkInGroupEditAccessRow) {
            checkInGroupEditAccessRow.classList.toggle('hidden', !showPool);
        }
        if (checkInGroupEditPoolWrap) {
            checkInGroupEditPoolWrap.classList.toggle('hidden', !showPool);
        }

        checkInCompanionGroupEditModal.classList.add('is-open');
        checkInCompanionGroupEditModal.classList.remove('hidden');
        checkInCompanionGroupEditModal.setAttribute('aria-hidden', 'false');
    };

    const closeCheckInGroupEditModal = () => {
        if (!checkInCompanionGroupEditModal) return;
        checkInCompanionGroupEditModal.classList.remove('is-open');
        checkInCompanionGroupEditModal.classList.add('hidden');
        checkInCompanionGroupEditModal.setAttribute('aria-hidden', 'true');
        window.dispatchEvent(new CustomEvent('modal:closed'));
    };

    document.querySelectorAll('[data-close-checkin-group-edit-modal="true"]').forEach(btn => {
        btn.addEventListener('click', closeCheckInGroupEditModal);
    });

    const syncCheckInGroupEditHints = () => {
        const qty = Math.max(1, parseInt(checkInGroupEditQuantityInput?.value, 10) || 1);
        if (checkInGroupEditPoolInput) {
            checkInGroupEditPoolInput.max = qty;
            let poolVal = parseInt(checkInGroupEditPoolInput.value, 10) || 0;
            if (poolVal > qty) {
                poolVal = qty;
                checkInGroupEditPoolInput.value = qty;
            }
            if (checkInGroupEditPoolHint) {
                checkInGroupEditPoolHint.textContent = `${poolVal} of ${qty} with pool`;
            }
        }
    };

    checkInGroupEditQtyMinusBtn?.addEventListener('click', () => {
        if (!checkInGroupEditQuantityInput) return;
        const cur = parseInt(checkInGroupEditQuantityInput.value, 10) || 1;
        if (cur > 1) {
            checkInGroupEditQuantityInput.value = cur - 1;
            syncCheckInGroupEditHints();
        }
    });

    checkInGroupEditQtyPlusBtn?.addEventListener('click', () => {
        if (!checkInGroupEditQuantityInput) return;
        const cur = parseInt(checkInGroupEditQuantityInput.value, 10) || 1;
        if (cur < 500) {
            checkInGroupEditQuantityInput.value = cur + 1;
            syncCheckInGroupEditHints();
        }
    });

    checkInGroupEditQuantityInput?.addEventListener('input', syncCheckInGroupEditHints);

    checkInGroupEditPoolMinusBtn?.addEventListener('click', () => {
        if (!checkInGroupEditPoolInput) return;
        const cur = parseInt(checkInGroupEditPoolInput.value, 10) || 0;
        if (cur > 0) {
            checkInGroupEditPoolInput.value = cur - 1;
            syncCheckInGroupEditHints();
        }
    });

    checkInGroupEditPoolPlusBtn?.addEventListener('click', () => {
        if (!checkInGroupEditPoolInput || !checkInGroupEditQuantityInput) return;
        const max = Math.max(1, parseInt(checkInGroupEditQuantityInput.value, 10) || 1);
        const cur = parseInt(checkInGroupEditPoolInput.value, 10) || 0;
        if (cur < max) {
            checkInGroupEditPoolInput.value = cur + 1;
            syncCheckInGroupEditHints();
        }
    });

    checkInGroupEditPoolInput?.addEventListener('input', syncCheckInGroupEditHints);

    checkInGroupEditPoolZeroBtn?.addEventListener('click', () => {
        if (!checkInGroupEditPoolInput) return;
        checkInGroupEditPoolInput.value = 0;
        syncCheckInGroupEditHints();
    });

    checkInGroupEditPoolAllBtn?.addEventListener('click', () => {
        if (!checkInGroupEditPoolInput || !checkInGroupEditQuantityInput) return;
        const max = Math.max(1, parseInt(checkInGroupEditQuantityInput.value, 10) || 1);
        checkInGroupEditPoolInput.value = max;
        syncCheckInGroupEditHints();
    });

    checkInGroupEditForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const gIdx = parseInt(checkInGroupEditGroupIndex?.value, 10);
        if (isNaN(gIdx) || !bulkCompanionGroups[gIdx]) return;

        const group = bulkCompanionGroups[gIdx];
        const newQty = Math.max(1, parseInt(checkInGroupEditQuantityInput?.value, 10) || 1);
        const currentPoolOpt = checkInPoolOption?.value || 'no_pool';
        const groupBenefits = getResAmenityBenefits(group.amenity_id);

        group.quantity = newQty;

        let newPool = Math.min(Math.max(0, parseInt(checkInGroupEditPoolInput?.value, 10) || 0), newQty);
        if (groupBenefits.free_pool || currentPoolOpt === 'all_paid' || currentPoolOpt === 'all_free') {
            newPool = newQty;
        } else if (currentPoolOpt === 'no_pool' && newPool === 0) {
            newPool = 0;
        }
        group.pool_quantity = newPool;

        autoSyncCheckInPoolAccessPolicy();
        syncCheckInPoolOptionUI();
        renderCheckInCompanions();
        renderCheckInModalCompanionPreview();
        updateCheckInFeeSummary();
        syncCheckInCompanionAmenityDropdowns();
        closeCheckInGroupEditModal();
    });

    const handleCheckInBulkQtyChange = (bIdx, rawVal) => {
        if (isNaN(bIdx) || !bulkCompanionGroups[bIdx]) return;
        const group = bulkCompanionGroups[bIdx];
        let val = parseInt(rawVal, 10);
        if (isNaN(val) || val < 1) val = 1;
        if (val > 500) val = 500;
        group.quantity = val;
        const curPoolOpt = checkInPoolOption?.value || 'no_pool';
        const gBenefits = getResAmenityBenefits(group.amenity_id);
        if (gBenefits.free_pool || curPoolOpt === 'all_paid' || curPoolOpt === 'all_free') {
            group.pool_quantity = val;
        } else if (curPoolOpt === 'specific' || curPoolOpt === 'no_pool') {
            group.pool_quantity = Math.min(group.pool_quantity || 0, val);
        } else {
            group.pool_quantity = 0;
        }
        autoSyncCheckInPoolAccessPolicy();
        syncCheckInPoolOptionUI();
        renderCheckInCompanions();
        renderCheckInModalCompanionPreview();
        updateCheckInFeeSummary();
        syncCheckInCompanionAmenityDropdowns();
    };

    const renderCheckInModalCompanionPreview = () => {
        if (!checkInModalCompanionPreviewList) return;
        checkInModalCompanionPreviewList.innerHTML = '';

        const totalCount = getTotalCheckInCompanionCount();
        const currentEntranceOpt = checkInEntranceOption?.value || 'all_paid';
        const currentPoolOpt = checkInPoolOption?.value || 'no_pool';
        const resAmenities = currentReservationData?.reservation_amenities || [];

        if (checkInModalCompanionPreviewCountBadge) {
            checkInModalCompanionPreviewCountBadge.textContent = `${totalCount} companion${totalCount === 1 ? '' : 's'}`;
        }
        if (checkInModalCompanionFooterSummary) {
            checkInModalCompanionFooterSummary.textContent = totalCount === 0
                ? '0 companions added so far'
                : `${totalCount} companion${totalCount === 1 ? '' : 's'} staged (Ready to apply)`;
        }
        if (checkInModalCompanionClearAllBtn) {
            checkInModalCompanionClearAllBtn.classList.toggle('hidden', totalCount === 0);
        }

        const searchTerm = (checkInModalCompanionSearchInput?.value || '').trim().toLowerCase();
        const filterGender = (checkInModalCompanionFilterGender?.value || '').trim();
        const filterAgeGroup = (checkInModalCompanionFilterAgeGroup?.value || '').trim();

        if (checkInModalCompanionFilterResetBtn) {
            const isFiltered = Boolean(searchTerm || filterGender || filterAgeGroup);
            checkInModalCompanionFilterResetBtn.classList.toggle('hidden', !isFiltered);
            checkInModalCompanionFilterResetBtn.classList.toggle('inline-flex', isFiltered);
        }

        let visibleModalCount = 0;

        // Render Single Companions in modal preview
        checkInCompanions.forEach((companion, index) => {
            const fullName = `${companion.first_name || ''} ${companion.middle_name || ''} ${companion.last_name || ''}`.toLowerCase();
            const matchesSearch = !searchTerm || fullName.includes(searchTerm);
            const matchesGender = !filterGender || (companion.gender || '').toLowerCase() === filterGender.toLowerCase();

            let matchesAgeGroup = true;
            if (filterAgeGroup) {
                const parsedAge = parseInt(companion.age, 10);
                if (filterAgeGroup === '0-12') {
                    matchesAgeGroup = !isNaN(parsedAge) && parsedAge <= 12;
                } else if (filterAgeGroup === '13-17') {
                    matchesAgeGroup = !isNaN(parsedAge) && parsedAge >= 13 && parsedAge <= 17;
                } else if (filterAgeGroup === '18-59') {
                    matchesAgeGroup = !isNaN(parsedAge) && parsedAge >= 18 && parsedAge <= 59;
                } else if (filterAgeGroup === '60+') {
                    matchesAgeGroup = !isNaN(parsedAge) && parsedAge >= 60;
                }
            }

            if (!matchesSearch || !matchesGender || !matchesAgeGroup) {
                return;
            }

            visibleModalCount++;
            const nationality = companion.is_foreigner ? 'Foreigner' : 'Filipino';
            const parsedAge = parseInt(companion.age, 10);
            const rateLabel = (!isNaN(parsedAge) && parsedAge <= 12) ? 'Child' : 'Adult';

            const cAmId = companion.amenity_id || (resAmenities.length === 1 ? String(resAmenities[0].amenity?.id || resAmenities[0].amenity_id || '') : '');
            const cBenefits = getResAmenityBenefits(cAmId);

            let poolBadgeHtml = '';
            if (cBenefits.free_pool || currentPoolOpt === 'all_free') {
                poolBadgeHtml = '<span class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-emerald-500/30 bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 shadow-2xs shrink-0" title="Free Pool Access Included"><i class="bi bi-water text-xs"></i></span>';
            } else if (currentPoolOpt === 'all_paid') {
                poolBadgeHtml = '<span class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-sky-500/30 bg-sky-500/15 text-sky-600 dark:text-sky-400 shadow-2xs shrink-0" title="Pool Pass Included"><i class="bi bi-water text-xs"></i></span>';
            } else if (currentPoolOpt === 'specific' || currentPoolOpt === 'no_pool') {
                poolBadgeHtml = companion.has_pool_access
                    ? `<button type="button" class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-sky-500/35 bg-sky-500/20 text-sky-700 dark:text-sky-300 hover:bg-sky-500/30 shadow-2xs cursor-pointer transition-colors shrink-0" data-modal-toggle-companion-pool="${index}" title="Pool Pass Included (Click to remove)"><i class="bi bi-water text-xs"></i></button>`
                    : `<button type="button" class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-glass-border bg-glass/60 text-hp-text-muted/40 hover:text-hp-text hover:bg-glass shadow-2xs cursor-pointer transition-colors shrink-0" data-modal-toggle-companion-pool="${index}" title="No Pool Pass (Click to grant)"><i class="bi bi-water text-xs"></i></button>`;
            }

            const entranceBadgeHtml = (cBenefits.free_entrance || currentEntranceOpt === 'all_free')
                ? `<span class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-amber-500/30 bg-amber-500/15 text-amber-600 dark:text-amber-400 shadow-2xs shrink-0" title="Free Entrance (Promo)"><i class="bi bi-ticket-perforated-fill text-xs"></i></span>`
                : '';

            let amenityName = '';
            if (companion.amenity_id === 'all') {
                amenityName = 'All Availed Amenities (No Extra Head Charge)';
            } else if (companion.amenity_id) {
                const foundAm = resAmenities.find(ra => String(ra.amenity?.id || ra.amenity_id) === String(companion.amenity_id));
                if (foundAm) {
                    amenityName = foundAm?.amenity?.amenities_name || '';
                }
            }
            const amenityHtml = amenityName ? `
                <span class="text-hp-text-muted/40 font-light select-none">|</span>
                <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 dark:text-emerald-400 max-w-[140px] truncate shrink min-w-0" title="${escapeHtml(amenityName)}">
                    <i class="bi bi-house-door-fill text-xs text-emerald-600 shrink-0"></i> 
                    <span class="truncate">${escapeHtml(amenityName)}</span>
                </span>
            ` : '';

            const genderBadge = getGenderBadgeHtml(companion.gender);

            const item = document.createElement('div');
            item.className = 'group relative flex items-center justify-between gap-2.5 rounded-xl border border-glass-border bg-glass/80 p-2 sm:p-2.5 shadow-xs transition-all hover:border-hp-green/30 hover:bg-glass min-w-0 w-full overflow-hidden';
            item.innerHTML = `
                <div class="flex items-center gap-1.5 text-xs text-hp-text dark:text-gray-200 min-w-0 flex-1 flex-wrap">
                    <div class="flex items-center gap-1 font-bold text-hp-text dark:text-white shrink-0">
                        <i class="bi bi-person-fill text-hp-green text-sm"></i>
                        <span>${companion.first_name ? `${escapeHtml(companion.first_name)} ${escapeHtml(companion.last_name)}` : '1 guest'}</span>
                    </div>
                    <span class="text-hp-text-muted/40 font-light select-none">|</span>
                    ${genderBadge}
                    <span class="text-hp-text-muted/40 font-light select-none">|</span>
                    <span class="text-hp-text/85 dark:text-gray-300 shrink-0">${companion.age ? `${companion.age} yrs (${rateLabel})` : rateLabel}</span>
                    <span class="text-hp-text-muted/40 font-light select-none">|</span>
                    <span class="text-hp-text/85 dark:text-gray-300 shrink-0">${nationality}</span>
                    ${amenityHtml}
                </div>
                <div class="flex items-center gap-1.5 shrink-0 ml-auto">
                    <div class="flex items-center gap-1.5">
                        ${entranceBadgeHtml}
                        ${poolBadgeHtml}
                    </div>
                    <div class="flex items-center border-l border-glass-border pl-2 ml-0.5">
                        <button type="button" class="flex h-7 w-7 sm:h-8 sm:w-8 shrink-0 items-center justify-center rounded-xl border border-red-500/20 bg-red-500/10 text-red-500 hover:bg-red-500 hover:text-white transition-all duration-200 cursor-pointer shadow-xs active:scale-95 text-xs" data-modal-remove-single="${index}" title="Remove staged companion">
                            <i class="bi bi-trash3 text-xs"></i>
                        </button>
                    </div>
                </div>
            `;
            checkInModalCompanionPreviewList.appendChild(item);
        });

        // Render Bulk Companion Groups in modal preview
        bulkCompanionGroups.forEach((group, index) => {
            const matchesSearch = !searchTerm;
            const matchesGender = !filterGender || (group.gender || '').toLowerCase() === filterGender.toLowerCase();
            const matchesAgeGroup = !filterAgeGroup || group.age_group === filterAgeGroup;

            if (!matchesSearch || !matchesGender || !matchesAgeGroup) {
                return;
            }

            visibleModalCount++;
            const nationality = group.is_foreigner ? 'Foreigner' : 'Filipino';
            const rateLabel = (group.age_group === '0-12') ? 'Child' : 'Adult';

            const gAmId = group.amenity_id || (resAmenities.length === 1 ? String(resAmenities[0].amenity?.id || resAmenities[0].amenity_id || '') : '');
            const gBenefits = getResAmenityBenefits(gAmId);

            let bulkPoolBadgeHtml = '';
            if (gBenefits.free_pool || currentPoolOpt === 'all_free') {
                bulkPoolBadgeHtml = `<span class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-emerald-500/30 bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 shadow-2xs shrink-0" title="Free Pool Access for all ${group.quantity} guests"><i class="bi bi-water text-xs"></i></span>`;
            } else if (currentPoolOpt === 'all_paid') {
                bulkPoolBadgeHtml = `<span class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-sky-500/30 bg-sky-500/15 text-sky-600 dark:text-sky-400 shadow-2xs shrink-0" title="Pool Pass Included for all ${group.quantity} guests"><i class="bi bi-water text-xs"></i></span>`;
            } else if (currentPoolOpt === 'specific' || currentPoolOpt === 'no_pool') {
                const pQty = Math.min(Math.max(0, parseInt(group.pool_quantity, 10) || 0), group.quantity);
                group.pool_quantity = pQty;
                if (pQty === group.quantity && pQty > 0) {
                    bulkPoolBadgeHtml = `<span class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-sky-500/30 bg-sky-500/15 text-sky-600 dark:text-sky-400 shadow-2xs shrink-0" title="Pool Pass Included for all ${group.quantity} guests"><i class="bi bi-water text-xs"></i></span>`;
                } else if (pQty > 0) {
                    bulkPoolBadgeHtml = `<div class="inline-flex items-center gap-1 h-7 rounded-xl border border-sky-500/30 bg-sky-500/15 px-2 text-xs font-bold text-sky-700 dark:text-sky-300 shadow-2xs shrink-0" title="Pool access passes for ${pQty} of ${group.quantity} guests">
                        <i class="bi bi-water text-xs"></i>
                        <span>${pQty}/${group.quantity}</span>
                    </div>`;
                }
            }

            const bulkEntranceBadgeHtml = (gBenefits.free_entrance || currentEntranceOpt === 'all_free')
                ? `<span class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-amber-500/30 bg-amber-500/15 text-amber-600 dark:text-amber-400 shadow-2xs shrink-0" title="Free Entrance (Promo)"><i class="bi bi-ticket-perforated-fill text-xs"></i></span>`
                : '';

            let bulkAmenityName = '';
            if (group.amenity_id === 'all') {
                bulkAmenityName = 'All Availed Amenities (No Extra Head Charge)';
            } else if (group.amenity_id) {
                const foundAm = resAmenities.find(ra => String(ra.amenity?.id || ra.amenity_id) === String(group.amenity_id));
                if (foundAm) {
                    bulkAmenityName = foundAm?.amenity?.amenities_name || '';
                }
            }
            const bulkAmenityHtml = bulkAmenityName ? `
                <span class="text-hp-text-muted/40 font-light select-none">|</span>
                <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 dark:text-emerald-400 max-w-[140px] truncate shrink min-w-0" title="${escapeHtml(bulkAmenityName)}">
                    <i class="bi bi-house-door-fill text-xs text-emerald-600 shrink-0"></i> 
                    <span class="truncate">${escapeHtml(bulkAmenityName)}</span>
                </span>
            ` : '';

            const genderBadge = getGenderBadgeHtml(group.gender);

            const item = document.createElement('div');
            item.className = 'group relative flex items-center justify-between gap-2.5 rounded-xl border border-glass-border bg-glass/80 p-2 sm:p-2.5 shadow-xs transition-all hover:border-hp-green/40 hover:bg-glass cursor-pointer min-w-0 w-full overflow-hidden';
            item.setAttribute('data-modal-open-group-edit', index);
            item.setAttribute('title', 'Click to edit quantity and access passes');
            item.innerHTML = `
                <div class="flex items-center gap-1.5 text-xs text-hp-text dark:text-gray-200 min-w-0 flex-1 flex-wrap select-none pointer-events-none">
                    <div class="flex items-center gap-1 font-bold text-hp-text dark:text-white shrink-0">
                        <i class="bi bi-people-fill text-emerald-600 dark:text-emerald-400 text-sm"></i>
                        <span>${group.quantity} ${group.quantity === 1 ? 'guest' : 'guests'}</span>
                    </div>
                    <span class="text-hp-text-muted/40 font-light select-none">|</span>
                    ${genderBadge}
                    <span class="text-hp-text-muted/40 font-light select-none">|</span>
                    <span class="text-hp-text/85 dark:text-gray-300 shrink-0">${escapeHtml(group.age_group)} (${rateLabel})</span>
                    <span class="text-hp-text-muted/40 font-light select-none">|</span>
                    <span class="text-hp-text/85 dark:text-gray-300 shrink-0">${nationality}</span>
                    ${bulkAmenityHtml}
                </div>
                <div class="flex items-center gap-1.5 shrink-0 ml-auto">
                    <div class="flex items-center gap-1.5">
                        ${bulkEntranceBadgeHtml}
                        ${bulkPoolBadgeHtml}
                    </div>
                    <div class="flex items-center gap-1.5 border-l border-glass-border pl-2 ml-0.5">
                        <button type="button" class="flex h-7 w-7 sm:h-8 sm:w-8 items-center justify-center rounded-xl border border-glass-border bg-glass text-hp-text-muted hover:text-hp-green hover:border-hp-green/40 hover:bg-hp-green/10 transition-colors cursor-pointer text-xs shadow-2xs" data-modal-open-group-edit="${index}" title="Edit group">
                            <i class="bi bi-pencil-fill text-xs"></i>
                        </button>
                        <button type="button" class="flex h-7 w-7 sm:h-8 sm:w-8 shrink-0 items-center justify-center rounded-xl border border-red-500/20 bg-red-500/10 text-red-500 hover:bg-red-500 hover:text-white transition-all duration-200 cursor-pointer shadow-xs active:scale-95 text-xs" data-modal-remove-bulk="${index}" title="Remove staged bulk group">
                            <i class="bi bi-trash3 text-xs"></i>
                        </button>
                    </div>
                </div>
            `;
            checkInModalCompanionPreviewList.appendChild(item);
        });

        if (visibleModalCount === 0) {
            checkInModalCompanionPreviewList.innerHTML = totalCount === 0
                ? '<div class="py-8 text-center text-xs text-hp-text-muted/70 italic"><i class="bi bi-person-plus text-2xl block mb-1 opacity-50"></i>No companions staged yet.<br>Fill the form on the left to add companions.</div>'
                : '<div class="py-6 text-center text-xs text-hp-text-muted/70 italic"><i class="bi bi-search text-xl block mb-1 opacity-50"></i>No staged companions match the search/filter criteria.</div>';
        }
    };

    // In-modal preview click listeners (Remove single, remove bulk, toggle pool, open group edit)
    checkInModalCompanionPreviewList?.addEventListener('click', (e) => {
        const removeSingleBtn = e.target.closest('[data-modal-remove-single]');
        if (removeSingleBtn) {
            const idx = parseInt(removeSingleBtn.dataset.modalRemoveSingle, 10);
            if (!isNaN(idx) && checkInCompanions[idx]) {
                const comp = checkInCompanions[idx];
                const name = comp ? `${comp.first_name} ${comp.last_name}` : 'this companion';
                openRemoveCompanionModal(
                    `Are you sure you want to remove <strong>${escapeHtml(name)}</strong> from staged companions?`,
                    () => {
                        checkInCompanions.splice(idx, 1);
                        autoSyncCheckInPoolAccessPolicy();
                        syncCheckInPoolOptionUI();
                        renderCheckInCompanions();
                        renderCheckInModalCompanionPreview();
                        updateCheckInFeeSummary();
                        syncCheckInCompanionAmenityDropdowns();
                    }
                );
            }
            return;
        }

        const removeBulkBtn = e.target.closest('[data-modal-remove-bulk]');
        if (removeBulkBtn) {
            const bIdx = parseInt(removeBulkBtn.dataset.modalRemoveBulk, 10);
            if (!isNaN(bIdx) && bulkCompanionGroups[bIdx]) {
                const grp = bulkCompanionGroups[bIdx];
                const desc = grp ? `${grp.quantity} guests (${grp.gender}, Age ${grp.age_group})` : 'this bulk group';
                openRemoveCompanionModal(
                    `Are you sure you want to remove the staged bulk group with <strong>${escapeHtml(desc)}</strong>?`,
                    () => {
                        bulkCompanionGroups.splice(bIdx, 1);
                        autoSyncCheckInPoolAccessPolicy();
                        syncCheckInPoolOptionUI();
                        renderCheckInCompanions();
                        renderCheckInModalCompanionPreview();
                        updateCheckInFeeSummary();
                        syncCheckInCompanionAmenityDropdowns();
                    }
                );
            }
            return;
        }

        // Open Group Edit Modal from staged preview
        const openModalGroupEditBtn = e.target.closest('[data-modal-open-group-edit]');
        if (openModalGroupEditBtn && !e.target.closest('[data-modal-remove-bulk]')) {
            const bIdx = parseInt(openModalGroupEditBtn.dataset.modalOpenGroupEdit || openModalGroupEditBtn.getAttribute('data-modal-open-group-edit'), 10);
            if (!isNaN(bIdx) && bulkCompanionGroups[bIdx]) {
                openCheckInGroupEditModal(bIdx);
            }
            return;
        }

        // Toggle Single Companion Pool Pass inside modal preview
        const togglePoolBtn = e.target.closest('[data-modal-toggle-companion-pool]');
        if (togglePoolBtn) {
            const idx = parseInt(togglePoolBtn.dataset.modalToggleCompanionPool, 10);
            if (!isNaN(idx) && checkInCompanions[idx]) {
                checkInCompanions[idx].has_pool_access = !checkInCompanions[idx].has_pool_access;
                autoSyncCheckInPoolAccessPolicy();
                syncCheckInPoolOptionUI();
                renderCheckInCompanions();
                renderCheckInModalCompanionPreview();
                updateCheckInFeeSummary();
            }
            return;
        }
    });

    checkInModalCompanionClearAllBtn?.addEventListener('click', () => {
        if (checkInCompanions.length === 0 && bulkCompanionGroups.length === 0) return;
        openRemoveCompanionModal(
            `Are you sure you want to <strong>clear all staged companions</strong>?`,
            () => {
                checkInCompanions = [];
                bulkCompanionGroups = [];
                autoSyncCheckInPoolAccessPolicy();
                syncCheckInPoolOptionUI();
                renderCheckInCompanions();
                renderCheckInModalCompanionPreview();
                updateCheckInFeeSummary();
                syncCheckInCompanionAmenityDropdowns();
            }
        );
    });

    // Main Check-In Card Search & Filter controls
    const checkInCompanionCountBadge = document.getElementById('checkInCompanionCountBadge');
    const toggleCheckInCompanionFilterBtn = document.getElementById('toggleCheckInCompanionFilterBtn');
    const checkInCompanionFilterToolbar = document.getElementById('checkInCompanionFilterToolbar');
    const checkInCompanionSearchInput = document.getElementById('checkInCompanionSearchInput');
    const checkInCompanionFilterGender = document.getElementById('checkInCompanionFilterGender');
    const checkInCompanionFilterAgeGroup = document.getElementById('checkInCompanionFilterAgeGroup');
    const checkInCompanionFilterResetBtn = document.getElementById('checkInCompanionFilterResetBtn');

    toggleCheckInCompanionFilterBtn?.addEventListener('click', () => {
        if (!checkInCompanionFilterToolbar) return;
        const isHidden = checkInCompanionFilterToolbar.classList.contains('hidden');
        if (isHidden) {
            checkInCompanionFilterToolbar.classList.remove('hidden');
            checkInCompanionFilterToolbar.classList.add('flex');
            toggleCheckInCompanionFilterBtn.classList.add('bg-hp-green/15', 'border-hp-green/40', 'text-hp-green');
            checkInCompanionSearchInput?.focus();
        } else {
            checkInCompanionFilterToolbar.classList.add('hidden');
            checkInCompanionFilterToolbar.classList.remove('flex');
            toggleCheckInCompanionFilterBtn.classList.remove('bg-hp-green/15', 'border-hp-green/40', 'text-hp-green');
        }
    });

    checkInCompanionSearchInput?.addEventListener('input', () => renderCheckInCompanions());
    checkInCompanionFilterGender?.addEventListener('change', () => renderCheckInCompanions());
    checkInCompanionFilterAgeGroup?.addEventListener('change', () => renderCheckInCompanions());
    checkInCompanionFilterResetBtn?.addEventListener('click', () => {
        if (checkInCompanionSearchInput) checkInCompanionSearchInput.value = '';
        if (checkInCompanionFilterGender) checkInCompanionFilterGender.value = '';
        if (checkInCompanionFilterAgeGroup) checkInCompanionFilterAgeGroup.value = '';
        renderCheckInCompanions();
    });

    // Merges individually-added companions with bulk groups expanded into
    // individual companion records (used both for the summary UI hidden fields
    // and for the check-in payload).
    const getAllCheckInCompanions = () => {
        const opt = checkInPoolOption?.value || 'no_pool';
        const allCompanions = [];
        const resAmenities = currentReservationData?.reservation_amenities || [];
        const defaultAmId = resAmenities.length === 1 ? String(resAmenities[0].amenity?.id || resAmenities[0].amenity_id || '') : '';

        checkInCompanions.forEach((c) => {
            const cAmId = (c.amenity_id !== undefined && c.amenity_id !== null) ? String(c.amenity_id) : '';
            const cBenefits = getResAmenityBenefits(cAmId);
            const hasPool = (opt === 'all_paid' || opt === 'all_free' || cBenefits.free_pool) ? true : !!c.has_pool_access;
            allCompanions.push({
                ...c,
                has_pool_access: hasPool,
                amenity_id: cAmId,
            });
        });

        bulkCompanionGroups.forEach((group) => {
            const gAmId = (group.amenity_id !== undefined && group.amenity_id !== null) ? String(group.amenity_id) : '';
            const gBenefits = getResAmenityBenefits(gAmId);
            const poolLimit = (opt === 'all_paid' || opt === 'all_free' || gBenefits.free_pool) ? group.quantity : (group.pool_quantity || 0);
            for (let i = 0; i < group.quantity; i++) {
                allCompanions.push({
                    first_name: 'Companion',
                    middle_name: '',
                    last_name: `C${allCompanions.length + 1}`,
                    age: String(getAgeFromGroup(group.age_group)),
                    age_group: group.age_group,
                    gender: group.gender,
                    is_foreigner: !!group.is_foreigner,
                    phone: '',
                    email: '',
                    has_pool_access: i < poolLimit,
                    amenity_id: gAmId,
                });
            }
        });
        return allCompanions;
    };

    const renderCheckInCompanions = () => {
        if (!checkInCompanionList) return;
        checkInCompanionList.innerHTML = '';
        if (checkInCompanionHiddenFields) checkInCompanionHiddenFields.innerHTML = '';

        const totalCount = getTotalCheckInCompanionCount();
        const currentPoolOpt = checkInPoolOption?.value || 'no_pool';
        const currentEntranceOpt = checkInEntranceOption?.value || 'all_paid';
        const resAmenities = currentReservationData?.reservation_amenities || [];

        if (checkInCompanionCountBadge) {
            checkInCompanionCountBadge.textContent = `${totalCount} companion${totalCount === 1 ? '' : 's'} added`;
        }
        const sidebarCompBadge = document.getElementById('checkInSidebarCompanionsBadge');
        if (sidebarCompBadge) {
            sidebarCompBadge.textContent = totalCount;
        }

        const searchTerm = (checkInCompanionSearchInput?.value || '').trim().toLowerCase();
        const filterGender = (checkInCompanionFilterGender?.value || '').trim();
        const filterAgeGroup = (checkInCompanionFilterAgeGroup?.value || '').trim();

        if (checkInCompanionFilterResetBtn) {
            const isFiltered = Boolean(searchTerm || filterGender || filterAgeGroup);
            checkInCompanionFilterResetBtn.classList.toggle('hidden', !isFiltered);
            checkInCompanionFilterResetBtn.classList.toggle('inline-flex', isFiltered);
        }

        let visibleCount = 0;

        // Render individual companions (single additions)
        checkInCompanions.forEach((companion, index) => {
            const fullName = `${companion.first_name || ''} ${companion.middle_name || ''} ${companion.last_name || ''}`.toLowerCase();
            const matchesSearch = !searchTerm || fullName.includes(searchTerm);
            const matchesGender = !filterGender || (companion.gender || '').toLowerCase() === filterGender.toLowerCase();

            let matchesAgeGroup = true;
            if (filterAgeGroup) {
                const parsedAge = parseInt(companion.age, 10);
                if (filterAgeGroup === '0-12') {
                    matchesAgeGroup = !isNaN(parsedAge) && parsedAge <= 12;
                } else if (filterAgeGroup === '13-17') {
                    matchesAgeGroup = !isNaN(parsedAge) && parsedAge >= 13 && parsedAge <= 17;
                } else if (filterAgeGroup === '18-59') {
                    matchesAgeGroup = !isNaN(parsedAge) && parsedAge >= 18 && parsedAge <= 59;
                } else if (filterAgeGroup === '60+') {
                    matchesAgeGroup = !isNaN(parsedAge) && parsedAge >= 60;
                }
            }

            if (!matchesSearch || !matchesGender || !matchesAgeGroup) {
                return;
            }

            visibleCount++;
            const nationality = companion.is_foreigner ? 'Foreigner' : 'Filipino';
            const parsedAge = parseInt(companion.age, 10);
            const rateLabel = (!isNaN(parsedAge) && parsedAge <= 12) ? 'Child' : 'Adult';

            const cAmId = companion.amenity_id || (resAmenities.length === 1 ? String(resAmenities[0].amenity?.id || resAmenities[0].amenity_id || '') : '');
            const cBenefits = getResAmenityBenefits(cAmId);

            let poolBadgeHtml = '';
            if (cBenefits.free_pool || currentPoolOpt === 'all_free') {
                poolBadgeHtml = '<span class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-emerald-500/30 bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 shadow-2xs shrink-0" title="Free Pool Access Included"><i class="bi bi-water text-xs"></i></span>';
            } else if (currentPoolOpt === 'all_paid') {
                poolBadgeHtml = '<span class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-sky-500/30 bg-sky-500/15 text-sky-600 dark:text-sky-400 shadow-2xs shrink-0" title="Pool Pass Included"><i class="bi bi-water text-xs"></i></span>';
            } else if (currentPoolOpt === 'specific' || currentPoolOpt === 'no_pool') {
                poolBadgeHtml = companion.has_pool_access
                    ? `<button type="button" class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-sky-500/35 bg-sky-500/20 text-sky-700 dark:text-sky-300 hover:bg-sky-500/30 shadow-2xs cursor-pointer transition-colors shrink-0" data-toggle-companion-pool="${index}" title="Pool Pass Included (Click to remove)"><i class="bi bi-water text-xs"></i></button>`
                    : `<button type="button" class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-glass-border bg-glass/60 text-hp-text-muted/40 hover:text-hp-text hover:bg-glass shadow-2xs cursor-pointer transition-colors shrink-0" data-toggle-companion-pool="${index}" title="No Pool Pass (Click to grant)"><i class="bi bi-water text-xs"></i></button>`;
            }

            const entranceBadgeHtml = (cBenefits.free_entrance || currentEntranceOpt === 'all_free')
                ? `<span class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-amber-500/30 bg-amber-500/15 text-amber-600 dark:text-amber-400 shadow-2xs shrink-0" title="Free Entrance (Promo)"><i class="bi bi-ticket-perforated-fill text-xs"></i></span>`
                : '';

            let amenityName = '';
            if (companion.amenity_id === 'all') {
                amenityName = 'All Availed Amenities (No Extra Head Charge)';
            } else if (companion.amenity_id) {
                const foundAm = resAmenities.find(ra => String(ra.amenity?.id || ra.amenity_id) === String(companion.amenity_id));
                if (foundAm) {
                    amenityName = foundAm?.amenity?.amenities_name || '';
                }
            }
            const amenityHtml = amenityName ? `
                <span class="text-hp-text-muted/40 font-light select-none">|</span>
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-400 shrink-0" title="${escapeHtml(amenityName)}"><i class="bi bi-house-door-fill text-xs text-emerald-600"></i> <span>${escapeHtml(amenityName)}</span></span>
            ` : '';

            const genderBadge = getGenderBadgeHtml(companion.gender);

            const item = document.createElement('div');
            item.className = 'guest-companion-pill group flex items-center justify-between gap-3 p-2.5 sm:p-3 rounded-xl border border-glass-border bg-glass/80 transition-all hover:border-hp-green/30 hover:bg-glass shadow-xs';
            item.innerHTML = `
                <div class="flex items-center gap-2 text-xs text-hp-text dark:text-gray-200 min-w-0 flex-1 flex-wrap sm:flex-nowrap">
                    <div class="flex items-center gap-1.5 font-bold text-hp-text dark:text-white shrink-0">
                        <i class="bi bi-person-fill text-hp-green text-sm"></i>
                        <span>${companion.first_name ? `${escapeHtml(companion.first_name)} ${escapeHtml(companion.last_name)}` : '1 guest'}</span>
                    </div>
                    <span class="text-hp-text-muted/40 font-light select-none">|</span>
                    ${genderBadge}
                    <span class="text-hp-text-muted/40 font-light select-none">|</span>
                    <span class="text-hp-text/85 dark:text-gray-300 shrink-0">${companion.age ? `${companion.age} yrs (${rateLabel})` : rateLabel}</span>
                    <span class="text-hp-text-muted/40 font-light select-none">|</span>
                    <span class="text-hp-text/85 dark:text-gray-300 shrink-0">${nationality}</span>
                    ${amenityHtml}
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <div class="flex items-center gap-1.5">
                        ${entranceBadgeHtml}
                        ${poolBadgeHtml}
                    </div>
                    <div class="flex items-center border-l border-glass-border pl-2 ml-0.5">
                        <button type="button" class="flex h-7 w-7 sm:h-8 sm:w-8 shrink-0 items-center justify-center rounded-xl border border-red-500/20 bg-red-500/10 text-red-500 hover:bg-red-500 hover:text-white transition-all duration-200 cursor-pointer text-xs shadow-2xs active:scale-95" data-companion-index="${index}" title="Remove companion">
                            <i class="bi bi-trash3 text-xs"></i>
                        </button>
                    </div>
                </div>
            `;
            checkInCompanionList.appendChild(item);
        });

        // Render bulk companion groups
        bulkCompanionGroups.forEach((group, index) => {
            const matchesSearch = !searchTerm;
            const matchesGender = !filterGender || (group.gender || '').toLowerCase() === filterGender.toLowerCase();
            const matchesAgeGroup = !filterAgeGroup || group.age_group === filterAgeGroup;

            if (!matchesSearch || !matchesGender || !matchesAgeGroup) {
                return;
            }

            visibleCount++;
            const nationality = group.is_foreigner ? 'Foreigner' : 'Filipino';
            const rateLabel = (group.age_group === '0-12') ? 'Child' : 'Adult';

            const gAmId = group.amenity_id || (resAmenities.length === 1 ? String(resAmenities[0].amenity?.id || resAmenities[0].amenity_id || '') : '');
            const gBenefits = getResAmenityBenefits(gAmId);

            let bulkPoolBadgeHtml = '';
            if (gBenefits.free_pool || currentPoolOpt === 'all_free') {
                bulkPoolBadgeHtml = `<span class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-emerald-500/30 bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 shadow-2xs shrink-0" title="Free Pool Access for all ${group.quantity} guests"><i class="bi bi-water text-xs"></i></span>`;
            } else if (currentPoolOpt === 'all_paid') {
                bulkPoolBadgeHtml = `<span class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-sky-500/30 bg-sky-500/15 text-sky-600 dark:text-sky-400 shadow-2xs shrink-0" title="Pool Pass Included for all ${group.quantity} guests"><i class="bi bi-water text-xs"></i></span>`;
            } else if (currentPoolOpt === 'specific' || currentPoolOpt === 'no_pool') {
                const pQty = Math.min(Math.max(0, parseInt(group.pool_quantity, 10) || 0), group.quantity);
                group.pool_quantity = pQty;
                if (pQty === group.quantity && pQty > 0) {
                    bulkPoolBadgeHtml = `<span class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-sky-500/30 bg-sky-500/15 text-sky-600 dark:text-sky-400 shadow-2xs shrink-0" title="Pool Pass Included for all ${group.quantity} guests"><i class="bi bi-water text-xs"></i></span>`;
                } else if (pQty > 0) {
                    bulkPoolBadgeHtml = `<div class="inline-flex items-center gap-1 h-7 rounded-xl border border-sky-500/30 bg-sky-500/15 px-2 text-xs font-bold text-sky-700 dark:text-sky-300 shadow-2xs shrink-0" title="Pool access passes for ${pQty} of ${group.quantity} guests">
                        <i class="bi bi-water text-xs"></i>
                        <span>${pQty}/${group.quantity}</span>
                    </div>`;
                }
            }

            const bulkEntranceBadgeHtml = (gBenefits.free_entrance || currentEntranceOpt === 'all_free')
                ? `<span class="inline-flex h-7 w-7 items-center justify-center rounded-xl border border-amber-500/30 bg-amber-500/15 text-amber-600 dark:text-amber-400 shadow-2xs shrink-0" title="Free Entrance (Promo)"><i class="bi bi-ticket-perforated-fill text-xs"></i></span>`
                : '';

            let bulkAmenityName = '';
            if (group.amenity_id === 'all') {
                bulkAmenityName = 'All Availed Amenities (No Extra Head Charge)';
            } else if (group.amenity_id) {
                const foundAm = resAmenities.find(ra => String(ra.amenity?.id || ra.amenity_id) === String(group.amenity_id));
                if (foundAm) {
                    bulkAmenityName = foundAm?.amenity?.amenities_name || '';
                }
            }
            const bulkAmenityHtml = bulkAmenityName ? `
                <span class="text-hp-text-muted/40 font-light select-none">|</span>
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-400 shrink-0" title="${escapeHtml(bulkAmenityName)}"><i class="bi bi-house-door-fill text-xs text-emerald-600"></i> <span>${escapeHtml(bulkAmenityName)}</span></span>
            ` : '';

            const genderBadge = getGenderBadgeHtml(group.gender);

            const item = document.createElement('div');
            item.className = 'guest-companion-pill guest-companion-pill--bulk group flex items-center justify-between gap-3 p-2.5 sm:p-3 rounded-xl border border-glass-border bg-glass/80 transition-all hover:border-hp-green/40 hover:bg-glass cursor-pointer shadow-xs';
            item.setAttribute('data-open-group-edit', index);
            item.setAttribute('title', 'Click to edit quantity and pool passes');
            item.innerHTML = `
                <div class="flex items-center gap-2 text-xs text-hp-text dark:text-gray-200 min-w-0 flex-1 flex-wrap sm:flex-nowrap select-none pointer-events-none">
                    <div class="flex items-center gap-1.5 font-bold text-hp-text dark:text-white shrink-0">
                        <i class="bi bi-people-fill text-emerald-600 dark:text-emerald-400 text-sm"></i>
                        <span>${group.quantity} ${group.quantity === 1 ? 'guest' : 'guests'}</span>
                    </div>
                    <span class="text-hp-text-muted/40 font-light select-none">|</span>
                    ${genderBadge}
                    <span class="text-hp-text-muted/40 font-light select-none">|</span>
                    <span class="text-hp-text/85 dark:text-gray-300 shrink-0">${escapeHtml(group.age_group)} (${rateLabel})</span>
                    <span class="text-hp-text-muted/40 font-light select-none">|</span>
                    <span class="text-hp-text/85 dark:text-gray-300 shrink-0">${nationality}</span>
                    ${bulkAmenityHtml}
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <div class="flex items-center gap-1.5">
                        ${bulkEntranceBadgeHtml}
                        ${bulkPoolBadgeHtml}
                    </div>
                    <div class="flex items-center gap-1.5 border-l border-glass-border pl-2 ml-0.5">
                        <button type="button" class="flex h-7 w-7 sm:h-8 sm:w-8 items-center justify-center rounded-xl border border-glass-border bg-glass text-hp-text-muted hover:text-hp-green hover:border-hp-green/40 hover:bg-hp-green/10 transition-colors cursor-pointer text-xs shadow-2xs" data-open-group-edit="${index}" title="Edit group">
                            <i class="bi bi-pencil-fill text-xs"></i>
                        </button>
                        <button type="button" class="flex h-7 w-7 sm:h-8 sm:w-8 shrink-0 items-center justify-center rounded-xl border border-red-500/20 bg-red-500/10 text-red-500 hover:bg-red-500 hover:text-white transition-all duration-200 cursor-pointer text-xs shadow-2xs active:scale-95" data-bulk-index="${index}" title="Remove bulk group">
                            <i class="bi bi-trash3 text-xs"></i>
                        </button>
                    </div>
                </div>
            `;
            checkInCompanionList.appendChild(item);
        });

        if (visibleCount === 0) {
            checkInCompanionList.innerHTML = totalCount === 0
                ? '<p class="guest-empty text-xs text-hp-text-muted italic py-2">No companions added yet.</p>'
                : '<p class="guest-empty text-xs text-hp-text-muted italic py-2">No companions match the active filters.</p>';
        }

        // Generate individual companions from bulk groups for form submission
        const allCompanions = getAllCheckInCompanions();

        if (checkInCompanionHiddenFields) {
            allCompanions.forEach((companion, index) => {
                Object.entries(companion).forEach(([key, value]) => {
                    const field = document.createElement('input');
                    field.type = 'hidden';
                    field.name = `check_in_companions[${index}][${key}]`;
                    field.value = (typeof value === 'boolean') ? (value ? '1' : '0') : (value ?? '');
                    checkInCompanionHiddenFields.appendChild(field);
                });
            });
        }

        updateCheckInFeeSummary();
    };

    const openCheckInCompanionModal = () => {
        checkInCompanionForm?.reset();
        const singlePoolCheckbox = document.getElementById('checkInCompanionHasPool');
        if (singlePoolCheckbox) {
            singlePoolCheckbox.checked = false;
            singlePoolCheckbox.dataset.manuallyChecked = 'false';
        }
        checkInBulkCompanionForm?.reset();
        const bulkPoolCheckbox = document.getElementById('checkInBulkCompanionHasPool');
        if (bulkPoolCheckbox) {
            bulkPoolCheckbox.checked = false;
            bulkPoolCheckbox.dataset.manuallyChecked = 'false';
        }
        syncCheckInCompanionAmenityDropdowns();
        syncCheckInCompanionAmenityBenefitsUI();
        syncCheckInPoolOptionUI();
        syncCheckInBulkPoolMax();
        renderCheckInModalCompanionPreview();
        if (checkInCompanionModal) {
            checkInCompanionModal.classList.add('is-open');
            checkInCompanionModal.classList.remove('hidden');
            checkInCompanionModal.setAttribute('aria-hidden', 'false');
        }
    };

    const closeCheckInCompanionModal = () => {
        if (checkInCompanionModal) {
            checkInCompanionModal.classList.remove('is-open');
            checkInCompanionModal.classList.add('hidden');
            checkInCompanionModal.setAttribute('aria-hidden', 'true');
            window.dispatchEvent(new CustomEvent('modal:closed'));
        }
    };

    const openCompanionSummaryModal = () => {
        if (bulkCompanionGroups.length === 0) {
            // If no bulk companions, proceed directly to check-in confirmation
            openCheckInConfirmationModal();
            return;
        }

        const opt = checkInPoolOption?.value || 'no_pool';
        let html = '<div class="mb-3"><h4 class="font-bold text-sm text-hp-text dark:text-gray-200 mb-2">Companion Groups:</h4>';
        let totalCompanions = 0;

        bulkCompanionGroups.forEach(group => {
            const nationality = group.is_foreigner ? 'Foreigner' : 'Filipino';
            let poolGroupNote = '';
            if (opt === 'all_paid' || opt === 'all_free') {
                poolGroupNote = ` | <strong>Pool:</strong> All ${group.quantity}`;
            } else if (opt === 'specific') {
                poolGroupNote = ` | <strong>Pool:</strong> ${group.pool_quantity || 0} of ${group.quantity}`;
            }
            html += `
                <div class="p-2.5 bg-black/5 dark:bg-white/5 border border-glass-border rounded-xl mb-2 text-xs text-hp-text dark:text-gray-200">
                    <p class="m-0"><strong>Gender:</strong> ${group.gender} | <strong>Nationality:</strong> ${nationality} | <strong>Age Group:</strong> ${group.age_group} | <strong>Quantity:</strong> ${group.quantity}${poolGroupNote}</p>
                </div>
            `;
            totalCompanions += group.quantity;
        });

        html += `<p class="font-bold text-xs text-hp-text dark:text-gray-200 mt-2"><strong>Total Companions:</strong> ${totalCompanions}</p></div>`;
        html += '<p class="text-xs text-hp-text-muted mt-1">Please review the companion groups above before checking in.</p>';

        companionSummaryBody.innerHTML = html;
        if (companionSummaryModal) {
            companionSummaryModal.classList.add('is-open');
            companionSummaryModal.setAttribute('aria-hidden', 'false');
        }
    };

    const closeCompanionSummaryModal = () => {
        if (companionSummaryModal) {
            companionSummaryModal.classList.remove('is-open');
            companionSummaryModal.setAttribute('aria-hidden', 'true');
            window.dispatchEvent(new CustomEvent('modal:closed'));
        }
    };

    const openCheckInConfirmationModal = () => {
        // Clear any existing timer
        if (countdownTimer) {
            clearInterval(countdownTimer);
            countdownTimer = null;
        }

        // Check if reservation date is today
        const today = new Date().toISOString().split('T')[0];
        const reservationDate = currentReservationData?.reservation_date ?
            new Date(currentReservationData.reservation_date).toISOString().split('T')[0] : null;

        const isToday = reservationDate === today;

        const { adultCount, childCount, adultRate, childRate, entranceOpt, poolOpt, poolCount, poolRate, poolTotal, entranceTotal, extraHeadTotal, extraHeadBreakdown, total } = computeCheckInEntrance();
        const balance = Number(currentReservationData?.remaining_balance || 0);
        const grandTotal = total + balance;

        let poolText = 'Not included (₱0.00)';
        if (poolOpt === 'all_free') {
            poolText = `Free Promo (${poolCount} guests • ₱0.00)`;
        } else if (poolOpt === 'all_paid' || poolOpt === 'specific') {
            poolText = `${poolCount} guest${poolCount === 1 ? '' : 's'} × ₱${poolRate.toFixed(2)} = ₱${poolTotal.toFixed(2)}`;
        }

        let extraHeadHtml = '';
        if (extraHeadTotal > 0) {
            const breakdownLines = extraHeadBreakdown.map(b => `${escapeHtml(b.amenity_name)}: ${b.excess} extra × ₱${b.add_rate.toFixed(2)} = ₱${b.fee.toFixed(2)}`).join('<br>');
            extraHeadHtml = `
                <div class="flex justify-between items-center gap-4 px-3.5 py-2.5 border-t border-glass-border text-amber-700 dark:text-amber-300 bg-amber-500/10">
                    <span class="text-xs font-semibold">Extra Head Fee (${extraHeadBreakdown.reduce((s, b) => s + b.excess, 0)} extra)</span>
                    <strong class="text-xs font-bold">₱${extraHeadTotal.toFixed(2)}</strong>
                </div>
                <div class="px-3.5 py-2 text-[0.72rem] text-amber-800 dark:text-amber-200 bg-amber-500/10 border-t border-dashed border-amber-500/30">
                    ${breakdownLines}
                </div>
            `;
        }

        let html = `<p class="text-sm text-hp-text dark:text-gray-200 mb-3">Are you sure you want to check in <strong>Reservation #${escapeHtml(formatReservationId(currentReservationData?.id || pendingReservationId))}</strong> now?</p>`;

        html += `
            <div class="mt-3 border border-glass-border rounded-xl overflow-hidden bg-glass">
                <div class="px-3.5 py-2 bg-black/5 dark:bg-white/5 text-[0.7rem] font-bold uppercase tracking-wider text-hp-text-muted">Payment Summary</div>
                <div class="flex justify-between items-center gap-4 px-3.5 py-2.5 text-xs text-hp-text dark:text-gray-200">
                    <span>Entrance fee</span>
                    <strong class="font-bold">${entranceOpt === 'all_free' ? 'Free Promo (₱0.00)' : '₱' + entranceTotal.toFixed(2)}</strong>
                </div>
                <div class="flex justify-between items-center gap-4 px-3.5 py-2 border-t border-glass-border text-[0.75rem] text-hp-text-muted">
                    <span>${adultCount} adult${adultCount === 1 ? '' : 's'}${entranceOpt === 'all_free' ? ' (Free Promo)' : ' × ₱' + adultRate.toFixed(2)} + ${childCount} child${childCount === 1 ? '' : 'ren'}${entranceOpt === 'all_free' ? ' (Free Promo)' : ' × ₱' + childRate.toFixed(2)}</span>
                    <span>₱${entranceTotal.toFixed(2)}</span>
                </div>
                <div class="flex justify-between items-center gap-4 px-3.5 py-2.5 border-t border-glass-border text-xs text-hp-text dark:text-gray-200">
                    <span>Pool access</span>
                    <strong class="font-bold">${poolText}</strong>
                </div>
                ${extraHeadHtml}
                <div class="flex justify-between items-center gap-4 px-3.5 py-2.5 border-t border-glass-border text-xs text-hp-text dark:text-gray-200">
                    <span>Remaining reservation balance</span>
                    <strong class="font-bold">₱${balance.toFixed(2)}</strong>
                </div>
                <div class="flex justify-between items-center gap-4 px-3.5 py-3 bg-emerald-500/15 border-t border-glass-border">
                    <strong class="text-sm font-bold text-hp-text dark:text-gray-100">Total to pay</strong>
                    <strong class="text-sm font-black text-hp-green dark:text-emerald-400">₱${grandTotal.toFixed(2)}</strong>
                </div>
            </div>
            <p class="mt-3 text-xs text-hp-text-muted">This reservation will be marked as <strong>Checked In</strong> and paid.</p>
        `;

        if (!isToday && reservationDate) {
            html += `
                <div class="mt-3 p-3 bg-amber-500/15 border border-amber-500/30 rounded-xl text-amber-800 dark:text-amber-300 text-xs">
                    <strong><i class="bi bi-exclamation-triangle-fill me-1"></i>Warning:</strong> This reservation is not scheduled for today.<br>
                    <strong>Reservation Date:</strong> ${reservationDate}<br>
                    <strong>Today:</strong> ${today}
                </div>
            `;
        }

        checkInConfirmationBody.innerHTML = html;

        // Handle button cooldown for non-today reservations
        if (!isToday && reservationDate && confirmCheckInBtn) {
            confirmCheckInBtn.disabled = true;
            let countdown = 10;
            confirmCheckInBtn.textContent = `Please wait ${countdown}s...`;

            countdownTimer = setInterval(() => {
                countdown--;
                if (countdown > 0) {
                    confirmCheckInBtn.textContent = `Please wait ${countdown}s...`;
                } else {
                    clearInterval(countdownTimer);
                    countdownTimer = null;
                    confirmCheckInBtn.disabled = false;
                    confirmCheckInBtn.textContent = 'Yes, Check In';
                }
            }, 1000);
        } else if (confirmCheckInBtn) {
            confirmCheckInBtn.disabled = false;
            confirmCheckInBtn.textContent = 'Yes, Check In';
        }

        if (checkInConfirmationModal) {
            checkInConfirmationModal.classList.add('is-open');
            checkInConfirmationModal.setAttribute('aria-hidden', 'false');
        }
    };

    const closeCheckInConfirmationModal = () => {
        // Clear any existing timer when closing modal
        if (countdownTimer) {
            clearInterval(countdownTimer);
            countdownTimer = null;
        }

        if (checkInConfirmationModal) {
            checkInConfirmationModal.classList.remove('is-open');
            checkInConfirmationModal.setAttribute('aria-hidden', 'true');
            window.dispatchEvent(new CustomEvent('modal:closed'));
        }
    };

    // ── Entrance fee computation for online reservation check-in ──────────
    let checkInParkSettings = {
        daytime_adult_entrance_fee: 0,
        daytime_child_entrance_fee: 0,
        nighttime_adult_entrance_fee: 0,
        nighttime_child_entrance_fee: 0,
        day_pool_fee: 0,
        night_pool_fee: 0,
        daytime_start: '08:00',
        daytime_end: '17:00',
        nighttime_start: '18:00',
        nighttime_end: '08:00',
    };
    try {
        const raw = JSON.parse(document.querySelector('.resv-metrics')?.dataset.parkSettings || '{}');
        checkInParkSettings = { ...checkInParkSettings, ...raw };
    } catch (e) { /* ignore */ }

    const parseCheckInTime = (timeStr) => {
        const [hours, minutes] = String(timeStr || '').split(':').map(Number);
        return (hours || 0) * 60 + (minutes || 0);
    };

    const getCurrentCheckInSession = () => {
        const now = new Date();
        const current = now.getHours() * 60 + now.getMinutes();
        const start = parseCheckInTime(checkInParkSettings.daytime_start);
        const end = parseCheckInTime(checkInParkSettings.daytime_end);
        return current >= start && current < end ? 'daytime' : 'nighttime';
    };

    const getCheckInEffectivePeriod = () => {
        const reservation = currentReservationData;
        const firstAmenity = (reservation?.reservation_amenities || [])[0];
        const pricingType = firstAmenity?.pricing_type || '';
        if (pricingType.includes('NightToDay') || pricingType.includes('DayToNight')) return 'daytonight';
        if (pricingType.includes('Nighttime')) return 'nighttime';
        if (pricingType.includes('Daytime')) return 'daytime';
        return getCurrentCheckInSession();
    };

    const getCheckInPeriodLabel = (period) => {
        const labels = { daytime: 'Daytime', nighttime: 'Overnight', daytonight: 'Day to Night', nighttoday: 'Night to Day' };
        return labels[period] || period;
    };

    const computeCheckInEntrance = () => {
        const period = getCheckInEffectivePeriod();
        const ps = checkInParkSettings;

        let adultRate = 0;
        let childRate = 0;
        let poolRate = 0;
        if (period === 'nighttime') {
            adultRate = Number(ps.nighttime_adult_entrance_fee) || 0;
            childRate = Number(ps.nighttime_child_entrance_fee) || 0;
            poolRate = Number(ps.night_pool_fee) || 0;
        } else if (period === 'daytonight' || period === 'nighttoday') {
            adultRate = (Number(ps.daytime_adult_entrance_fee) || 0) + (Number(ps.nighttime_adult_entrance_fee) || 0);
            childRate = (Number(ps.daytime_child_entrance_fee) || 0) + (Number(ps.nighttime_child_entrance_fee) || 0);
            poolRate = (Number(ps.day_pool_fee) || 0) + (Number(ps.night_pool_fee) || 0);
        } else {
            adultRate = Number(ps.daytime_adult_entrance_fee) || 0;
            childRate = Number(ps.daytime_child_entrance_fee) || 0;
            poolRate = Number(ps.day_pool_fee) || 0;
        }

        let adultCount = 0;
        let childCount = 0;
        let payingAdultCount = 0;
        let payingChildCount = 0;
        let freeEntranceCount = 0;
        let poolCount = 0;
        let payingPoolCount = 0;

        const resAmenities = currentReservationData?.reservation_amenities || [];
        const poolOpt = checkInPoolOption?.value || 'no_pool';
        const entranceOpt = checkInEntranceOption?.value || 'all_paid';
        const guestModeVal = (checkInForm?.querySelector('input[name="check_in_guest_mode"]:checked')?.value)
            || (checkInForm?.querySelector('input[name="check_in_guest_mode"]')?.value)
            || 'with_primary';
        const hasPrimary = guestModeVal !== 'without_primary';

        if (hasPrimary) {
            const primaryAge = parseInt(checkInPrimaryGuest.age, 10);
            const isChild = !isNaN(primaryAge) && primaryAge <= 12;
            if (isChild) childCount += 1;
            else adultCount += 1;

            const pAmId = (checkInPrimaryGuest.amenity_id !== undefined && checkInPrimaryGuest.amenity_id !== null)
                ? String(checkInPrimaryGuest.amenity_id).trim()
                : ((document.getElementById('checkInMainAmenity')?.value || '').trim() || (resAmenities.length === 1 ? String(resAmenities[0].amenity?.id || resAmenities[0].amenity_id || '') : ''));
            const pBenefits = getResAmenityBenefits(pAmId);
            const pGetsFreeEnt = (entranceOpt === 'all_free') || pBenefits.free_entrance;
            if (pGetsFreeEnt) {
                freeEntranceCount += 1;
            } else {
                if (isChild) payingChildCount += 1; else payingAdultCount += 1;
            }

            const primaryWantsPool = Boolean(checkInPrimaryGuest.has_pool_access || checkInPrimaryGuestHasPool?.checked);
            const pHasPool = (poolOpt === 'all_paid' || poolOpt === 'all_free' || pBenefits.free_pool) || primaryWantsPool;
            if (pHasPool) {
                poolCount += 1;
                if (poolOpt !== 'all_free' && !pBenefits.free_pool) {
                    payingPoolCount += 1;
                }
            }
        }

        const companions = getAllCheckInCompanions();
        companions.forEach((companion) => {
            const companionAge = parseInt(companion.age, 10);
            const isChild = !isNaN(companionAge) && companionAge <= 12;
            if (isChild) childCount += 1;
            else adultCount += 1;

            const cAmId = (companion.amenity_id !== undefined && companion.amenity_id !== null)
                ? String(companion.amenity_id).trim()
                : (resAmenities.length === 1 ? String(resAmenities[0].amenity?.id || resAmenities[0].amenity_id || '') : '');
            const cBenefits = getResAmenityBenefits(cAmId);
            const cGetsFreeEnt = (entranceOpt === 'all_free') || cBenefits.free_entrance;
            if (cGetsFreeEnt) {
                freeEntranceCount += 1;
            } else {
                if (isChild) payingChildCount += 1; else payingAdultCount += 1;
            }

            const cHasPool = (poolOpt === 'all_paid' || poolOpt === 'all_free' || cBenefits.free_pool) || Boolean(companion.has_pool_access);
            if (cHasPool) {
                poolCount += 1;
                if (poolOpt !== 'all_free' && !cBenefits.free_pool) {
                    payingPoolCount += 1;
                }
            }
        });

        const entranceTotal = (payingAdultCount * adultRate) + (payingChildCount * childRate);
        const poolTotal = payingPoolCount * poolRate;

        // Calculate Extra Head Fee for booked amenities exceeding maximum capacity
        let extraHeadTotal = 0;
        const extraHeadBreakdown = [];
        if (resAmenities.length > 0) {
            const defaultAmenityId = resAmenities.length === 1 ? String(resAmenities[0].amenity?.id || resAmenities[0].amenity_id || '') : '';
            const amenityCounts = {};

            if (hasPrimary) {
                const pAmenityId = (checkInPrimaryGuest.amenity_id !== undefined && checkInPrimaryGuest.amenity_id !== null)
                    ? String(checkInPrimaryGuest.amenity_id).trim()
                    : ((document.getElementById('checkInMainAmenity')?.value || '').trim());
                if (pAmenityId && pAmenityId !== 'all' && pAmenityId !== 'no_amenity') {
                    amenityCounts[pAmenityId] = (amenityCounts[pAmenityId] || 0) + 1;
                }
            }

            companions.forEach(c => {
                const cAmenityId = (c.amenity_id !== undefined && c.amenity_id !== null)
                    ? String(c.amenity_id).trim()
                    : '';
                if (cAmenityId && cAmenityId !== 'all' && cAmenityId !== 'no_amenity') {
                    amenityCounts[cAmenityId] = (amenityCounts[cAmenityId] || 0) + 1;
                }
            });

            resAmenities.forEach(ra => {
                const am = ra.amenity || {};
                const amId = String(am.id || ra.amenity_id || '');
                const maxCap = (am.maximum_capacity !== null && am.maximum_capacity !== undefined && am.maximum_capacity !== '') ? parseInt(am.maximum_capacity, 10) : null;
                const addRate = parseFloat(am.additional_per_head) || 0;
                const count = amenityCounts[amId] || 0;

                if (maxCap !== null && !isNaN(maxCap) && count > maxCap) {
                    const excess = count - maxCap;
                    const fee = excess * addRate;
                    extraHeadTotal += fee;
                    extraHeadBreakdown.push({
                        amenity_name: am.amenities_name || 'Amenity',
                        assigned: count,
                        max_cap: maxCap,
                        excess,
                        add_rate: addRate,
                        fee
                    });
                }
            });
        }

        return {
            period,
            adultCount,
            childCount,
            payingAdultCount,
            payingChildCount,
            freeEntranceCount,
            adultRate,
            childRate,
            entranceOpt,
            poolOpt,
            poolCount,
            payingPoolCount,
            poolRate,
            poolTotal,
            entranceTotal,
            extraHeadTotal,
            extraHeadBreakdown,
            total: entranceTotal + poolTotal + extraHeadTotal,
        };
    };

    const updateCheckInFeeSummary = () => {
        const { period, adultCount, childCount, payingAdultCount, payingChildCount, adultRate, childRate, entranceOpt, poolOpt, poolCount, poolRate, poolTotal, entranceTotal, extraHeadTotal, extraHeadBreakdown, total } = computeCheckInEntrance();
        const totalAmount = Number(currentReservationData?.total_amount || 0);
        const balance = Number(currentReservationData?.remaining_balance || 0);
        const paidDeposit = Number(currentReservationData?.amount_paid !== undefined && currentReservationData?.amount_paid !== null ? currentReservationData.amount_paid : Math.max(0, totalAmount - balance));
        const grandTotal = total + balance;

        const badge = document.getElementById('checkInEffectivePeriodBadge');
        if (badge) badge.textContent = getCheckInPeriodLabel(period);

        const adultEl = document.getElementById('checkInAdultSummary');
        if (adultEl) {
            if (entranceOpt === 'all_free') {
                adultEl.textContent = `${adultCount} × ₱0.00 (Promo)`;
            } else if (payingAdultCount === 0 && adultCount > 0) {
                adultEl.textContent = `${adultCount} × ₱0.00 (Free Benefit)`;
            } else if (payingAdultCount < adultCount) {
                adultEl.textContent = `${payingAdultCount} × ₱${adultRate.toFixed(2)} (${adultCount - payingAdultCount} Free)`;
            } else {
                adultEl.textContent = `${adultCount} × ₱${adultRate.toFixed(2)}`;
            }
        }
        const childEl = document.getElementById('checkInChildSummary');
        if (childEl) {
            if (entranceOpt === 'all_free') {
                childEl.textContent = `${childCount} × ₱0.00 (Promo)`;
            } else if (payingChildCount === 0 && childCount > 0) {
                childEl.textContent = `${childCount} × ₱0.00 (Free Benefit)`;
            } else if (payingChildCount < childCount) {
                childEl.textContent = `${payingChildCount} × ₱${childRate.toFixed(2)} (${childCount - payingChildCount} Free)`;
            } else {
                childEl.textContent = `${childCount} × ₱${childRate.toFixed(2)}`;
            }
        }
        const poolEl = document.getElementById('checkInPoolSummary');
        if (poolEl) {
            if (poolOpt === 'no_pool') {
                poolEl.textContent = '₱0.00';
            } else if (poolOpt === 'all_free') {
                poolEl.textContent = '₱0.00 (Promo)';
            } else {
                poolEl.textContent = `₱${poolTotal.toFixed(2)} (${poolCount} pool pass${poolCount === 1 ? '' : 'es'})`;
            }
        }
        const extraHeadEl = document.getElementById('checkInExtraHeadSummary');
        if (extraHeadEl) {
            if (extraHeadTotal > 0) {
                const totalExcess = extraHeadBreakdown.reduce((sum, b) => sum + b.excess, 0);
                extraHeadEl.textContent = `₱${extraHeadTotal.toFixed(2)} (${totalExcess} extra)`;
            } else {
                extraHeadEl.textContent = '₱0.00';
            }
        }
        const entranceEl = document.getElementById('checkInEntranceTotal');
        if (entranceEl) entranceEl.textContent = `₱${(entranceTotal + poolTotal).toFixed(2)}`;
        const extraHeadTotalEl = document.getElementById('checkInExtraHeadTotal');
        if (extraHeadTotalEl) {
            extraHeadTotalEl.textContent = `₱${extraHeadTotal.toFixed(2)}`;
        }
        const bookingTotalEl = document.getElementById('checkInBookingTotalText');
        if (bookingTotalEl) bookingTotalEl.textContent = `₱${totalAmount.toFixed(2)}`;
        const bookingPaidEl = document.getElementById('checkInBookingPaidText');
        if (bookingPaidEl) bookingPaidEl.textContent = `₱${paidDeposit.toFixed(2)}`;
        const balanceEl = document.getElementById('checkInReservationBalance');
        if (balanceEl) balanceEl.textContent = `₱${balance.toFixed(2)}`;
        const grandEl = document.getElementById('checkInGrandTotal');
        if (grandEl) grandEl.textContent = `₱${grandTotal.toFixed(2)}`;
        const sidebarGrandEl = document.getElementById('checkInSidebarGrandTotalText');
        if (sidebarGrandEl) sidebarGrandEl.textContent = `₱${grandTotal.toFixed(2)}`;
        const sidebarFeesBadge = document.getElementById('checkInSidebarFeesBadge');
        if (sidebarFeesBadge) sidebarFeesBadge.textContent = `₱${grandTotal.toFixed(2)}`;

        const entranceCompactEl = document.getElementById('checkInEntranceCompactText');
        if (entranceCompactEl) {
            entranceCompactEl.textContent = entranceOpt === 'all_free' ? 'Entrance: Free Promo' : 'Entrance: Standard Rate';
        }
        const poolCompactEl = document.getElementById('checkInPoolCompactText');
        if (poolCompactEl) {
            if (poolOpt === 'no_pool') poolCompactEl.textContent = 'Pool: None';
            else if (poolOpt === 'all_free') poolCompactEl.textContent = 'Pool: Free Promo';
            else if (poolOpt === 'all_paid') poolCompactEl.textContent = 'Pool: All Paid';
            else poolCompactEl.textContent = `Pool: Specific (${poolCount})`;
        }
    };

    checkInPrimaryGuest = {
        first_name: '',
        middle_name: '',
        last_name: '',
        age: '',
        gender: '',
        is_foreigner: false,
        phone: '',
        email: '',
        has_pool_access: false,
        amenity_id: '',
    };

    const syncCheckInPrimaryGuestUI = () => {
        // Sync to hidden form inputs
        const hFirst = document.getElementById('checkInHiddenPrimaryFirstName');
        const hMiddle = document.getElementById('checkInHiddenPrimaryMiddleName');
        const hLast = document.getElementById('checkInHiddenPrimaryLastName');
        const hAge = document.getElementById('checkInHiddenPrimaryAge');
        const hGender = document.getElementById('checkInHiddenPrimaryGender');
        const hNat = document.getElementById('checkInHiddenPrimaryIsForeigner');
        const hPhone = document.getElementById('checkInHiddenPrimaryPhone');
        const hEmail = document.getElementById('checkInHiddenPrimaryEmail');
        const hPool = document.getElementById('checkInHiddenPrimaryHasPool');
        const hAmenity = document.getElementById('checkInHiddenPrimaryAmenityId');

        if (hFirst) hFirst.value = checkInPrimaryGuest.first_name || '';
        if (hMiddle) hMiddle.value = checkInPrimaryGuest.middle_name || '';
        if (hLast) hLast.value = checkInPrimaryGuest.last_name || '';
        if (hAge) hAge.value = checkInPrimaryGuest.age || '';
        if (hGender) hGender.value = checkInPrimaryGuest.gender || '';
        if (hNat) hNat.value = checkInPrimaryGuest.is_foreigner ? '1' : '0';
        if (hPhone) hPhone.value = checkInPrimaryGuest.phone || '';
        if (hEmail) hEmail.value = checkInPrimaryGuest.email || '';
        if (hPool) hPool.value = checkInPrimaryGuest.has_pool_access ? '1' : '0';
        if (hAmenity) hAmenity.value = checkInPrimaryGuest.amenity_id || '';

        // Sync directly to the inline form inputs
        const mFirst = document.getElementById('checkInMainFirstName');
        const mMiddle = document.getElementById('checkInMainMiddleName');
        const mLast = document.getElementById('checkInMainLastName');
        const mAge = document.getElementById('checkInMainAge');
        const mGender = document.getElementById('checkInMainGender');
        const mNat = document.getElementById('checkInMainIsForeigner');
        const mPhone = document.getElementById('checkInMainPhone');
        const mEmail = document.getElementById('checkInMainEmail');
        const mPool = document.getElementById('checkInPrimaryGuestHasPool');
        const mAmenity = document.getElementById('checkInMainAmenity');
        const poolRow = document.getElementById('checkInMainPoolAccessRow');
        const ageBadge = document.getElementById('checkInMainAgeBadge');

        if (mFirst && document.activeElement !== mFirst) mFirst.value = checkInPrimaryGuest.first_name || '';
        if (mMiddle && document.activeElement !== mMiddle) mMiddle.value = checkInPrimaryGuest.middle_name || '';
        if (mLast && document.activeElement !== mLast) mLast.value = checkInPrimaryGuest.last_name || '';
        if (mAge && document.activeElement !== mAge) mAge.value = checkInPrimaryGuest.age || '';
        if (mGender && document.activeElement !== mGender) mGender.value = checkInPrimaryGuest.gender || '';
        if (mNat && document.activeElement !== mNat) mNat.value = checkInPrimaryGuest.is_foreigner ? '1' : '0';
        if (mPhone && document.activeElement !== mPhone) mPhone.value = checkInPrimaryGuest.phone || '';
        if (mEmail && document.activeElement !== mEmail) mEmail.value = checkInPrimaryGuest.email || '';
        if (mAmenity && document.activeElement !== mAmenity) mAmenity.value = checkInPrimaryGuest.amenity_id || '';

        if (ageBadge) {
            const parsedAge = parseInt(checkInPrimaryGuest.age, 10);
            if (!isNaN(parsedAge) && parsedAge >= 0) {
                ageBadge.textContent = parsedAge <= 12 ? 'Child Rate' : 'Adult Rate';
                ageBadge.className = parsedAge <= 12
                    ? 'rounded px-1.5 py-0.2 text-[0.65rem] font-bold text-amber-700 bg-amber-500/10 dark:text-amber-300'
                    : 'rounded px-1.5 py-0.2 text-[0.65rem] font-bold text-emerald-700 bg-emerald-500/10 dark:text-emerald-300';
                ageBadge.classList.remove('hidden');
            } else {
                ageBadge.classList.add('hidden');
            }
        }

        const poolOpt = checkInPoolOption?.value || 'no_pool';
        const resAmenities = currentReservationData?.reservation_amenities || [];
        const primaryAmId = (checkInPrimaryGuest.amenity_id !== undefined && checkInPrimaryGuest.amenity_id !== null)
            ? String(checkInPrimaryGuest.amenity_id).trim()
            : ((document.getElementById('checkInMainAmenity')?.value || '').trim() || (resAmenities.length === 1 ? String(resAmenities[0].amenity?.id || resAmenities[0].amenity_id || '') : ''));
        const pBenefits = getResAmenityBenefits(primaryAmId);

        if (poolRow) {
            const poolSubText = poolRow.querySelector('p.text-\\[0\\.72rem\\]');
            if (pBenefits.free_pool) {
                poolRow.style.display = 'flex';
                if (mPool) {
                    mPool.checked = true;
                    mPool.disabled = true;
                }
                if (poolSubText) poolSubText.textContent = 'Complimentary pool access included with assigned amenity benefits (Promo • ₱0.00)';
            } else if (poolOpt === 'all_free') {
                poolRow.style.display = 'flex';
                if (mPool) {
                    mPool.checked = true;
                    mPool.disabled = true;
                }
                if (poolSubText) poolSubText.textContent = 'Free promo pool access included for all guests in this reservation';
            } else if (poolOpt === 'all_paid') {
                poolRow.style.display = 'flex';
                if (mPool) {
                    mPool.checked = true;
                    mPool.disabled = true;
                }
                if (poolSubText) poolSubText.textContent = 'Standard pool pass included for all guests';
            } else {
                poolRow.style.display = (poolOpt === 'specific' || poolOpt === 'no_pool') ? 'flex' : 'none';
                if (mPool) {
                    mPool.disabled = false;
                    mPool.checked = !!checkInPrimaryGuest.has_pool_access;
                }
                if (poolSubText) poolSubText.textContent = 'Grant pool access pass for primary guest (Standard pool fee applies without benefit)';
            }
        }

        // Ready badge indicator for main guest
        const readyBadge = document.getElementById('checkInMainGuestReadyBadge');
        const isComplete = Boolean(
            checkInPrimaryGuest.first_name &&
            checkInPrimaryGuest.last_name &&
            checkInPrimaryGuest.age &&
            checkInPrimaryGuest.gender
        );
        if (readyBadge) {
            if (isComplete) {
                readyBadge.className = 'inline-flex items-center gap-1 rounded-full border border-emerald-500/30 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400';
                readyBadge.innerHTML = '<i class="bi bi-check-circle-fill text-[10px]"></i><span>Verified</span>';
            } else {
                readyBadge.className = 'inline-flex items-center gap-1 rounded-full border border-amber-500/30 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700 dark:bg-amber-950/30 dark:text-amber-400';
                readyBadge.innerHTML = '<i class="bi bi-exclamation-circle-fill text-[10px]"></i><span>Details Needed</span>';
            }
        }

        // Sync Walk-In style Main Guest Card (Empty vs Filled state)
        const emptyState = document.getElementById('checkInMainGuestEmptyState');
        const filledState = document.getElementById('checkInMainGuestFilledState');
        const cardName = document.getElementById('checkInMainGuestCardName');
        const cardRateBadge = document.getElementById('checkInMainGuestCardRateBadge');
        const cardNat = document.getElementById('checkInMainGuestCardNationality');
        const cardDetails = document.getElementById('checkInMainGuestCardDetails');
        const cardContact = document.getElementById('checkInMainGuestCardContact');
        const sidebarStatus = document.getElementById('checkInMainGuestStatus');

        if (emptyState && filledState) {
            if (isComplete) {
                emptyState.classList.add('hidden');
                filledState.classList.remove('hidden');
                filledState.classList.add('flex');

                const fullName = [checkInPrimaryGuest.first_name, checkInPrimaryGuest.middle_name, checkInPrimaryGuest.last_name].filter(Boolean).join(' ');
                if (cardName) cardName.textContent = fullName;
                const parsedAge = parseInt(checkInPrimaryGuest.age, 10);
                if (cardRateBadge) {
                    cardRateBadge.textContent = (!isNaN(parsedAge) && parsedAge < 13) ? 'Child Rate' : 'Adult Rate';
                }
                if (cardNat) cardNat.textContent = checkInPrimaryGuest.is_foreigner ? 'Foreigner' : 'Filipino';
                if (cardDetails) cardDetails.textContent = `${checkInPrimaryGuest.age} yrs · ${checkInPrimaryGuest.gender}`;
                if (cardContact) cardContact.textContent = [checkInPrimaryGuest.phone, checkInPrimaryGuest.email].filter(Boolean).join(' · ') || 'No contact info';
            } else {
                emptyState.classList.remove('hidden');
                filledState.classList.add('hidden');
                filledState.classList.remove('flex');
            }
        }
        if (sidebarStatus) {
            if (isComplete) {
                sidebarStatus.className = 'walkin-status-indicator inline-flex items-center justify-center w-5 h-5 rounded border border-emerald-500/30 bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-[11px] font-semibold shrink-0';
                sidebarStatus.innerHTML = '<i class="bi bi-check text-xs"></i>';
            } else {
                sidebarStatus.className = 'walkin-status-indicator inline-flex items-center justify-center w-5 h-5 rounded border border-slate-300 dark:border-white/20 bg-slate-100 dark:bg-white/10 text-slate-400 text-[11px] font-semibold shrink-0';
                sidebarStatus.innerHTML = '<i class="bi bi-person text-[11px]"></i>';
            }
        }

        const err = document.getElementById('checkInMainGuestModalError');
        if (err && isComplete) {
            err.classList.add('hidden');
            clearCheckInMainGuestFieldErrors();
        }
    };

    const clearCheckInMainGuestFieldErrors = () => {
        ['checkInMainFirstName', 'checkInMainLastName', 'checkInMainAge', 'checkInMainGender'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.classList.remove('input-error-highlight');
        });
        const err = document.getElementById('checkInMainGuestModalError');
        if (err) err.classList.add('hidden');
    };

    const validateCheckInMainGuestFields = (highlightErrors = true) => {
        const requiredChecks = [
            { id: 'checkInMainFirstName', val: checkInPrimaryGuest.first_name },
            { id: 'checkInMainLastName', val: checkInPrimaryGuest.last_name },
            { id: 'checkInMainAge', val: checkInPrimaryGuest.age, isAge: true },
            { id: 'checkInMainGender', val: checkInPrimaryGuest.gender },
        ];

        let hasError = false;
        let firstInvalid = null;

        requiredChecks.forEach(({ id, val, isAge }) => {
            const el = document.getElementById(id);
            let isMissing = !val || String(val).trim() === '';
            if (!isMissing && isAge) {
                const parsed = parseInt(val, 10);
                if (isNaN(parsed) || parsed < 0) {
                    isMissing = true;
                }
            }

            if (isMissing) {
                hasError = true;
                if (!firstInvalid && el) firstInvalid = el;
                if (highlightErrors && el) {
                    el.classList.add('input-error-highlight');
                }
            } else if (el) {
                el.classList.remove('input-error-highlight');
            }
        });

        return { isValid: !hasError, firstInvalid };
    };

    // Bind inline input listeners for real-time reactivity
    const bindCheckInMainGuestInputs = () => {
        const mFirst = document.getElementById('checkInMainFirstName');
        const mMiddle = document.getElementById('checkInMainMiddleName');
        const mLast = document.getElementById('checkInMainLastName');
        const mAge = document.getElementById('checkInMainAge');
        const mGender = document.getElementById('checkInMainGender');
        const mNat = document.getElementById('checkInMainIsForeigner');
        const mPhone = document.getElementById('checkInMainPhone');
        const mEmail = document.getElementById('checkInMainEmail');
        const mPool = document.getElementById('checkInPrimaryGuestHasPool');

        mFirst?.addEventListener('input', (e) => {
            checkInPrimaryGuest.first_name = e.target.value.trim();
            if (checkInPrimaryGuest.first_name) mFirst.classList.remove('input-error-highlight');
            const hFirst = document.getElementById('checkInHiddenPrimaryFirstName');
            if (hFirst) hFirst.value = checkInPrimaryGuest.first_name;
            syncCheckInPrimaryGuestUI();
        });
        mMiddle?.addEventListener('input', (e) => {
            checkInPrimaryGuest.middle_name = e.target.value.trim();
            const hMiddle = document.getElementById('checkInHiddenPrimaryMiddleName');
            if (hMiddle) hMiddle.value = checkInPrimaryGuest.middle_name;
        });
        mLast?.addEventListener('input', (e) => {
            checkInPrimaryGuest.last_name = e.target.value.trim();
            if (checkInPrimaryGuest.last_name) mLast.classList.remove('input-error-highlight');
            const hLast = document.getElementById('checkInHiddenPrimaryLastName');
            if (hLast) hLast.value = checkInPrimaryGuest.last_name;
            syncCheckInPrimaryGuestUI();
        });
        mAge?.addEventListener('input', (e) => {
            checkInPrimaryGuest.age = e.target.value.trim();
            const parsedAge = parseInt(checkInPrimaryGuest.age, 10);
            if (!isNaN(parsedAge) && parsedAge >= 0) mAge.classList.remove('input-error-highlight');
            const hAge = document.getElementById('checkInHiddenPrimaryAge');
            if (hAge) hAge.value = checkInPrimaryGuest.age;
            syncCheckInPrimaryGuestUI();
            updateCheckInFeeSummary();
        });
        mGender?.addEventListener('change', (e) => {
            checkInPrimaryGuest.gender = e.target.value;
            if (checkInPrimaryGuest.gender) mGender.classList.remove('input-error-highlight');
            const hGender = document.getElementById('checkInHiddenPrimaryGender');
            if (hGender) hGender.value = checkInPrimaryGuest.gender;
            syncCheckInPrimaryGuestUI();
        });
        mNat?.addEventListener('change', (e) => {
            checkInPrimaryGuest.is_foreigner = e.target.value === '1';
            const hNat = document.getElementById('checkInHiddenPrimaryIsForeigner');
            if (hNat) hNat.value = checkInPrimaryGuest.is_foreigner ? '1' : '0';
            syncCheckInPrimaryGuestUI();
        });
        mPhone?.addEventListener('input', (e) => {
            checkInPrimaryGuest.phone = e.target.value.trim();
            const hPhone = document.getElementById('checkInHiddenPrimaryPhone');
            if (hPhone) hPhone.value = checkInPrimaryGuest.phone;
        });
        mEmail?.addEventListener('input', (e) => {
            checkInPrimaryGuest.email = e.target.value.trim();
            const hEmail = document.getElementById('checkInHiddenPrimaryEmail');
            if (hEmail) hEmail.value = checkInPrimaryGuest.email;
        });
        mPool?.addEventListener('change', (e) => {
            checkInPrimaryGuest.has_pool_access = e.target.checked;
            const hPool = document.getElementById('checkInHiddenPrimaryHasPool');
            if (hPool) hPool.value = checkInPrimaryGuest.has_pool_access ? '1' : '0';
            autoSyncCheckInPoolAccessPolicy();
            syncCheckInPoolOptionUI();
            syncCheckInPrimaryGuestUI();
            renderCheckInCompanions();
            renderCheckInModalCompanionPreview();
            updateCheckInFeeSummary();
        });
        const mAmenity = document.getElementById('checkInMainAmenity');
        mAmenity?.addEventListener('change', (e) => {
            checkInPrimaryGuest.amenity_id = e.target.value;
            const hAmenity = document.getElementById('checkInHiddenPrimaryAmenityId');
            if (hAmenity) hAmenity.value = checkInPrimaryGuest.amenity_id;
            autoSyncCheckInPoolAccessPolicy();
            syncCheckInPoolOptionUI();
            syncCheckInPrimaryGuestUI();
            renderCheckInCompanions();
            renderCheckInModalCompanionPreview();
            updateCheckInFeeSummary();
            syncCheckInCompanionAmenityDropdowns();
        });
    };
    bindCheckInMainGuestInputs();

    // Main Guest Sub-Modal Open/Close/Save (Walk-In Style)
    const checkInMainGuestModal = document.getElementById('checkInMainGuestModal');
    const openCheckInMainGuestModal = () => {
        if (!checkInMainGuestModal) return;
        checkInMainGuestModal.classList.add('is-open');
        checkInMainGuestModal.setAttribute('aria-hidden', 'false');
    };
    const closeCheckInMainGuestModal = () => {
        if (!checkInMainGuestModal) return;
        checkInMainGuestModal.classList.remove('is-open');
        checkInMainGuestModal.setAttribute('aria-hidden', 'true');
    };
    document.getElementById('checkInMainGuestCard')?.addEventListener('click', (e) => {
        if (e.target.closest('#checkInEditMainGuestBtn')) return;
        openCheckInMainGuestModal();
    });
    document.getElementById('checkInEditMainGuestBtn')?.addEventListener('click', (e) => {
        e.stopPropagation();
        openCheckInMainGuestModal();
    });
    document.querySelectorAll('[data-close-checkin-main-guest-modal="true"]').forEach(btn => {
        btn.addEventListener('click', closeCheckInMainGuestModal);
    });
    document.getElementById('saveCheckInMainGuestBtn')?.addEventListener('click', () => {
        const { isValid, firstInvalid } = validateCheckInMainGuestFields(true);
        const err = document.getElementById('checkInMainGuestModalError');
        if (!isValid) {
            if (err) err.classList.remove('hidden');
            firstInvalid?.focus();
            return;
        }
        if (err) err.classList.add('hidden');
        syncCheckInPrimaryGuestUI();
        closeCheckInMainGuestModal();
    });

    // Check-in tab switching (Walk-In 3-tab sidebar style)
    const switchCheckInTab = (targetId) => {
        document.querySelectorAll('.checkin-tab-pane').forEach(pane => {
            const isActive = pane.id === targetId;
            pane.classList.toggle('hidden', !isActive);
            pane.classList.toggle('flex', isActive);
        });
        document.querySelectorAll('[data-checkin-target]').forEach(btn => {
            btn.classList.toggle('is-active', btn.dataset.checkinTarget === targetId);
        });
        const scrollArea = document.getElementById('checkInScrollContent');
        if (scrollArea) scrollArea.scrollTop = 0;
    };

    document.querySelectorAll('[data-checkin-target]').forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.checkinTarget;
            if (target) switchCheckInTab(target);
        });
    });

    document.querySelectorAll('[data-checkin-step-to]').forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.checkinStepTo;
            if (target) switchCheckInTab(target);
        });
    });

    checkInPoolOption?.addEventListener('change', () => {
        syncCheckInPoolOptionUI();
        syncCheckInPrimaryGuestUI();
        renderCheckInCompanions();
        renderCheckInModalCompanionPreview();
        updateCheckInFeeSummary();
    });

    // Duplicate companion warning modal controls
    const duplicateCompanionModal = document.getElementById('duplicateCompanionModal');
    const duplicateCompanionMessage = document.getElementById('duplicateCompanionMessage');

    const showDuplicateCompanionModal = (message) => {
        if (duplicateCompanionMessage && message) {
            duplicateCompanionMessage.textContent = message;
        }
        if (duplicateCompanionModal) {
            duplicateCompanionModal.classList.add('is-open');
            duplicateCompanionModal.classList.remove('hidden');
            duplicateCompanionModal.setAttribute('aria-hidden', 'false');
        }
    };

    const closeDuplicateCompanionModal = () => {
        if (duplicateCompanionModal) {
            duplicateCompanionModal.classList.remove('is-open');
            duplicateCompanionModal.classList.add('hidden');
            duplicateCompanionModal.setAttribute('aria-hidden', 'true');
            window.dispatchEvent(new CustomEvent('modal:closed'));
        }
    };

    document.querySelectorAll('[data-close-duplicate-modal="true"]').forEach(btn => {
        btn.addEventListener('click', closeDuplicateCompanionModal);
    });

    // Remove Companion Confirmation Modal Controls
    const removeCompanionConfirmModal = document.getElementById('removeCompanionConfirmModal');
    const removeCompanionModalMessage = document.getElementById('removeCompanionModalMessage');
    const confirmRemoveCompanionBtn = document.getElementById('confirmRemoveCompanionBtn');
    let pendingRemoveAction = null;

    const openRemoveCompanionModal = (messageHtml, onConfirm) => {
        if (!removeCompanionConfirmModal) {
            if (typeof onConfirm === 'function') onConfirm();
            return;
        }
        if (removeCompanionModalMessage && messageHtml) {
            removeCompanionModalMessage.innerHTML = messageHtml;
        }
        pendingRemoveAction = onConfirm;
        removeCompanionConfirmModal.classList.add('is-open');
        removeCompanionConfirmModal.classList.remove('hidden');
        removeCompanionConfirmModal.setAttribute('aria-hidden', 'false');
    };

    const closeRemoveCompanionModal = () => {
        if (!removeCompanionConfirmModal) return;
        removeCompanionConfirmModal.classList.remove('is-open');
        removeCompanionConfirmModal.classList.add('hidden');
        removeCompanionConfirmModal.setAttribute('aria-hidden', 'true');
        pendingRemoveAction = null;
        window.dispatchEvent(new CustomEvent('modal:closed'));
    };

    document.querySelectorAll('[data-close-remove-companion-modal="true"]').forEach(btn => {
        btn.addEventListener('click', closeRemoveCompanionModal);
    });

    confirmRemoveCompanionBtn?.addEventListener('click', () => {
        if (typeof pendingRemoveAction === 'function') {
            pendingRemoveAction();
        }
        closeRemoveCompanionModal();
    });

    // Tab switching for companion modal (Single vs Bulk)
    const checkInCompanionTabs = document.querySelectorAll('[data-checkin-companion-tab]');
    const checkInCompanionTabContents = document.querySelectorAll('[data-checkin-companion-content]');

    checkInCompanionTabs.forEach(tab => {
        tab.addEventListener('click', () => {
            const targetTab = tab.dataset.checkinCompanionTab;
            checkInCompanionTabs.forEach(t => {
                t.classList.remove('guest-form__tab--active', 'bg-hp-green', 'text-white', 'shadow-xs');
                t.classList.add('bg-transparent', 'text-hp-text');
            });
            tab.classList.add('guest-form__tab--active', 'bg-hp-green', 'text-white', 'shadow-xs');
            tab.classList.remove('bg-transparent', 'text-hp-text');

            checkInCompanionTabContents.forEach(content => {
                if (content.dataset.checkinCompanionContent === targetTab) {
                    content.classList.remove('hidden');
                    content.classList.add('guest-form--tab-content--active');
                } else {
                    content.classList.add('hidden');
                    content.classList.remove('guest-form--tab-content--active');
                }
            });
        });
    });

    checkInAddCompanionBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        if (checkInAddCompanionBtn.disabled) return;
        checkInAddCompanionBtn.disabled = true;
        checkInAddCompanionBtn.classList.add('opacity-50', 'pointer-events-none');
        setTimeout(() => {
            checkInAddCompanionBtn.disabled = false;
            checkInAddCompanionBtn.classList.remove('opacity-50', 'pointer-events-none');
        }, 1000);
        openCheckInCompanionModal();
    });

    companionSummaryCloseButtons.forEach((button) => {
        button.addEventListener('click', closeCompanionSummaryModal);
    });

    checkInConfirmationCloseButtons.forEach((button) => {
        button.addEventListener('click', closeCheckInConfirmationModal);
    });

    proceedToCheckInBtn?.addEventListener('click', () => {
        closeCompanionSummaryModal();
        openCheckInConfirmationModal();
    });

    confirmCheckInBtn?.addEventListener('click', () => {
        closeCheckInConfirmationModal();
        submitCheckInForm();
    });

    // Single companion form submission with duplicate validation & 1s anti-double-click lock
    checkInCompanionForm?.addEventListener('submit', (e) => {
        e.preventDefault();

        const formData = new FormData(checkInCompanionForm);
        const firstName = (formData.get('first_name') || '').trim();
        const middleName = (formData.get('middle_name') || '').trim();
        const lastName = (formData.get('last_name') || '').trim();
        const ageVal = (formData.get('age') || '').trim();
        const parsedAge = parseInt(ageVal, 10);
        const genderVal = (formData.get('gender') || '').trim();
        const isForeigner = formData.get('is_foreigner') === '1';
        const currentPoolOpt = checkInPoolOption?.value || 'no_pool';
        const cAmenityId = String(formData.get('amenity_id') || '');

        // Check duplicate against primary guest
        const primaryFirst = (checkInForm?.querySelector('input[name="check_in_primary_guest[first_name]"]')?.value || '').trim();
        const primaryLast = (checkInForm?.querySelector('input[name="check_in_primary_guest[last_name]"]')?.value || '').trim();
        const primaryAge = parseInt(checkInForm?.querySelector('input[name="check_in_primary_guest[age]"]')?.value, 10);
        const primaryGender = checkInForm?.querySelector('select[name="check_in_primary_guest[gender]"]')?.value;
        const primaryIsForeigner = checkInForm?.querySelector('select[name="check_in_primary_guest[is_foreigner]"]')?.value === '1';

        const isMatchPrimary = firstName.toLowerCase() === primaryFirst.toLowerCase() &&
            lastName.toLowerCase() === primaryLast.toLowerCase() &&
            parsedAge === primaryAge &&
            genderVal.toLowerCase() === (primaryGender || '').toLowerCase() &&
            isForeigner === primaryIsForeigner;

        if (isMatchPrimary) {
            showDuplicateCompanionModal(`A guest with the name "${firstName} ${lastName}" is already registered as the primary guest.`);
            return;
        }

        // Check duplicate against staged single companions
        const isDuplicateSingle = checkInCompanions.some(c => {
            const sameFirst = (c.first_name || '').trim().toLowerCase() === firstName.toLowerCase();
            const sameMiddle = (c.middle_name || '').trim().toLowerCase() === middleName.toLowerCase();
            const sameLast = (c.last_name || '').trim().toLowerCase() === lastName.toLowerCase();
            const sameAge = parseInt(c.age, 10) === parsedAge;
            const sameGender = (c.gender || '').toLowerCase() === genderVal.toLowerCase();
            const sameNat = Boolean(c.is_foreigner) === isForeigner;
            return sameFirst && sameMiddle && sameLast && sameAge && sameGender && sameNat;
        });

        if (isDuplicateSingle) {
            showDuplicateCompanionModal(`A companion with the name "${firstName} ${lastName}" and identical demographic info is already in the list.`);
            return;
        }

        // 1-second anti-double-click lock on submit button
        const submitBtn = checkInCompanionForm.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-50', 'pointer-events-none');
            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-50', 'pointer-events-none');
            }, 1000);
        }

        const cBenefits = getResAmenityBenefits(cAmenityId);
        const singlePoolCheckbox = document.getElementById('checkInCompanionHasPool');
        const companionHasPool = cBenefits.free_pool
            ? true
            : Boolean(singlePoolCheckbox?.checked || formData.get('has_pool_access') === '1');

        const companion = {
            first_name: firstName || 'Companion',
            middle_name: middleName,
            last_name: lastName || 'Guest',
            age: ageVal,
            gender: genderVal || 'Male',
            is_foreigner: isForeigner,
            phone: (formData.get('phone') || '').trim(),
            email: (formData.get('email') || '').trim(),
            has_pool_access: companionHasPool,
            amenity_id: cAmenityId,
        };

        checkInCompanions.push(companion);
        autoSyncCheckInPoolAccessPolicy();
        syncCheckInPoolOptionUI();
        syncCheckInPrimaryGuestUI();
        renderCheckInCompanions();
        renderCheckInModalCompanionPreview();
        updateCheckInFeeSummary();

        checkInCompanionForm.reset();
        if (singlePoolCheckbox) {
            singlePoolCheckbox.checked = false;
            singlePoolCheckbox.dataset.manuallyChecked = 'false';
        }
        if (checkInCompanionIsForeigner) checkInCompanionIsForeigner.value = '0';
        syncCheckInCompanionAmenityDropdowns();
        syncCheckInCompanionAmenityBenefitsUI();
    });

    // Bulk companion form submission with duplicate validation & 1s anti-double-click lock
    checkInBulkCompanionForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        e.stopPropagation();

        const formData = new FormData(checkInBulkCompanionForm);
        const gender = formData.get('gender') || 'Male';
        const isForeigner = formData.get('is_foreigner') === '1';
        const ageGroup = formData.get('age_group') || '18-59';
        const quantity = parseInt(formData.get('quantity'), 10) || 1;
        const currentPoolOpt = checkInPoolOption?.value || 'no_pool';
        const bAmenityId = String(formData.get('amenity_id') || '');

        const bBenefits = getResAmenityBenefits(bAmenityId);
        const bulkPoolCheckbox = document.getElementById('checkInBulkCompanionHasPool');
        const bulkPoolChecked = Boolean(bulkPoolCheckbox?.checked || formData.get('has_pool_access') === '1');
        const poolQty = (bBenefits.free_pool || bulkPoolChecked) ? quantity : 0;

        const duplicateGroup = bulkCompanionGroups.find(
            group => group.gender === gender &&
                group.is_foreigner === isForeigner &&
                group.age_group === ageGroup &&
                String(group.amenity_id || '') === bAmenityId
        );

        const blockSameGroup = document.getElementById('checkInBlockSameGroup')?.checked ?? true;
        if (duplicateGroup && blockSameGroup) {
            showDuplicateCompanionModal(`A bulk companion group for "${gender}, Age ${ageGroup} (${isForeigner ? 'Foreigner' : 'Filipino'})" already exists. Please adjust its quantity on the staged preview instead of creating a duplicate.`);
            return;
        }

        // 1-second anti-double-click lock on submit button
        const submitBtn = checkInBulkCompanionForm.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-50', 'pointer-events-none');
            setTimeout(() => {
                submitBtn.disabled = false;
                submitBtn.classList.remove('opacity-50', 'pointer-events-none');
            }, 1000);
        }

        if (duplicateGroup && !blockSameGroup) {
            duplicateGroup.quantity = Math.min((duplicateGroup.quantity || 0) + quantity, 500);
            duplicateGroup.pool_quantity = Math.min(duplicateGroup.quantity, (duplicateGroup.pool_quantity || 0) + poolQty);
        } else {
            bulkCompanionGroups.push({
                gender,
                is_foreigner: isForeigner,
                age_group: ageGroup,
                quantity,
                pool_quantity: poolQty,
                amenity_id: bAmenityId,
            });
        }

        autoSyncCheckInPoolAccessPolicy();
        syncCheckInPoolOptionUI();
        syncCheckInPrimaryGuestUI();
        renderCheckInCompanions();
        renderCheckInModalCompanionPreview();
        updateCheckInFeeSummary();

        checkInBulkCompanionForm.reset();
        if (checkInBulkCompanionQuantity) checkInBulkCompanionQuantity.value = '1';
        if (bulkPoolCheckbox) {
            bulkPoolCheckbox.checked = false;
            bulkPoolCheckbox.dataset.manuallyChecked = 'false';
        }
        syncCheckInCompanionAmenityDropdowns();
        syncCheckInCompanionAmenityBenefitsUI();
        syncCheckInBulkPoolMax();
    });

    document.getElementById('checkInBulkCompanionHasPool')?.addEventListener('change', (e) => {
        if (!e.target.disabled) {
            e.target.dataset.manuallyChecked = e.target.checked ? 'true' : 'false';
        }
    });
    document.getElementById('checkInCompanionHasPool')?.addEventListener('change', (e) => {
        if (!e.target.disabled) {
            e.target.dataset.manuallyChecked = e.target.checked ? 'true' : 'false';
        }
    });

    // Delete / Toggle companion handlers on the main check-in card
    checkInCompanionList?.addEventListener('click', (e) => {
        const removeBtn = e.target.closest('[data-companion-index]') || e.target.closest('[data-bulk-index]') || e.target.closest('.guest-companion-pill__delete');
        if (removeBtn) {
            const index = removeBtn.dataset.companionIndex;
            const bulkIndex = removeBtn.dataset.bulkIndex;

            if (index !== undefined && index !== null && index !== '') {
                const idx = parseInt(index, 10);
                if (!isNaN(idx) && checkInCompanions[idx]) {
                    const comp = checkInCompanions[idx];
                    const name = comp ? `${comp.first_name} ${comp.last_name}` : 'this companion';
                    openRemoveCompanionModal(
                        `Are you sure you want to remove <strong>${escapeHtml(name)}</strong> from the companion list?`,
                        () => {
                            checkInCompanions.splice(idx, 1);
                            autoSyncCheckInPoolAccessPolicy();
                            syncCheckInPoolOptionUI();
                            syncCheckInPrimaryGuestUI();
                            renderCheckInCompanions();
                            renderCheckInModalCompanionPreview();
                            updateCheckInFeeSummary();
                            syncCheckInCompanionAmenityDropdowns();
                        }
                    );
                }
            } else if (bulkIndex !== undefined && bulkIndex !== null && bulkIndex !== '') {
                const bIdx = parseInt(bulkIndex, 10);
                if (!isNaN(bIdx) && bulkCompanionGroups[bIdx]) {
                    const grp = bulkCompanionGroups[bIdx];
                    const desc = grp ? `${grp.quantity} guests (${grp.gender}, Age ${grp.age_group})` : 'this bulk group';
                    openRemoveCompanionModal(
                        `Are you sure you want to remove the bulk companion group with <strong>${escapeHtml(desc)}</strong>?`,
                        () => {
                            bulkCompanionGroups.splice(bIdx, 1);
                            autoSyncCheckInPoolAccessPolicy();
                            syncCheckInPoolOptionUI();
                            syncCheckInPrimaryGuestUI();
                            renderCheckInCompanions();
                            renderCheckInModalCompanionPreview();
                            updateCheckInFeeSummary();
                            syncCheckInCompanionAmenityDropdowns();
                        }
                    );
                }
            }
            return;
        }

        // Click to open group edit modal
        const openGroupEditBtn = e.target.closest('[data-open-group-edit]');
        if (openGroupEditBtn && !e.target.closest('[data-bulk-index]')) {
            const bIdx = parseInt(openGroupEditBtn.dataset.openGroupEdit || openGroupEditBtn.getAttribute('data-open-group-edit'), 10);
            if (!isNaN(bIdx) && bulkCompanionGroups[bIdx]) {
                openCheckInGroupEditModal(bIdx);
            }
            return;
        }

        // Toggle single companion pool pass
        const togglePoolBtn = e.target.closest('[data-toggle-companion-pool]');
        if (togglePoolBtn) {
            const cIdx = parseInt(togglePoolBtn.dataset.toggleCompanionPool, 10);
            if (!isNaN(cIdx) && checkInCompanions[cIdx]) {
                checkInCompanions[cIdx].has_pool_access = !checkInCompanions[cIdx].has_pool_access;
                autoSyncCheckInPoolAccessPolicy();
                syncCheckInPoolOptionUI();
                syncCheckInPrimaryGuestUI();
                renderCheckInCompanions();
                renderCheckInModalCompanionPreview();
                updateCheckInFeeSummary();
            }
            return;
        }
    });

    checkInEntranceOption?.addEventListener('change', () => {
        syncCheckInEntranceOptionUI();
        updateCheckInFeeSummary();
    });

    checkInCompanionCloseButtons.forEach((button) => {
        button.addEventListener('click', closeCheckInCompanionModal);
    });

    // ── Check-In Modal Editing & Amenity Logic ───────────────
    let checkInReservationWasEdited = false;

    const formatDateForInput = (dateStr) => {
        if (!dateStr) return '';
        const cleanStr = String(dateStr).trim();
        if (/^\d{4}-\d{2}-\d{2}$/.test(cleanStr)) {
            return cleanStr;
        }
        const dt = new Date(cleanStr);
        if (isNaN(dt.getTime())) return cleanStr.replace(/T.*$/, '').replace(/Z$/, '');
        const y = dt.getFullYear();
        const m = String(dt.getMonth() + 1).padStart(2, '0');
        const d = String(dt.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    };

    const formatDisplayDate = (dStr) => {
        if (!dStr) return '';
        const d = new Date(dStr.includes('T') ? dStr : dStr + 'T00:00:00');
        if (isNaN(d.getTime())) return dStr;
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    };

    const calculateContinuousSlots = (startDateStr, endDateStr, startSlot = 'Daytime', endSlot = 'Daytime') => {
        if (!startDateStr) return { dayCount: 1, nightCount: 0, totalDays: 1 };
        const cleanStart = (startSlot || 'Daytime').includes('Night') ? 'Nighttime' : 'Daytime';
        const cleanEnd = (endSlot || 'Daytime').includes('Night') ? 'Nighttime' : 'Daytime';

        if (!endDateStr || startDateStr === endDateStr) {
            if (cleanStart === 'Daytime' && cleanEnd === 'Daytime') {
                return { dayCount: 1, nightCount: 0, totalDays: 1 };
            } else if (cleanStart === 'Nighttime' && cleanEnd === 'Nighttime') {
                return { dayCount: 0, nightCount: 1, totalDays: 1 };
            } else if (cleanStart === 'Daytime' && cleanEnd === 'Nighttime') {
                return { dayCount: 1, nightCount: 1, totalDays: 1 };
            } else {
                return { dayCount: 1, nightCount: 1, totalDays: 2 };
            }
        }

        const [sy, sm, sd] = startDateStr.split('-').map(Number);
        const [ey, em, ed] = endDateStr.split('-').map(Number);
        const start = new Date(sy, sm - 1, sd);
        const end = new Date(ey, em - 1, ed);

        let daysDiff = Math.round((end.getTime() - start.getTime()) / (1000 * 60 * 60 * 24));
        if (daysDiff < 0) daysDiff = 0;
        const totalDays = daysDiff + 1;

        let dayCount = 0;
        let nightCount = 0;

        for (let i = 0; i <= daysDiff; i++) {
            if (i === 0) {
                if (cleanStart === 'Daytime') {
                    dayCount++;
                    nightCount++;
                } else {
                    nightCount++;
                }
            } else if (i === daysDiff) {
                if (cleanEnd === 'Daytime') {
                    dayCount++;
                } else {
                    dayCount++;
                    nightCount++;
                }
            } else {
                dayCount++;
                nightCount++;
            }
        }

        return { dayCount, nightCount, totalDays };
    };

    const syncCheckInCompanionAmenityDropdowns = () => {
        const resAmenities = currentReservationData?.reservation_amenities || [];
        const companionAmenityWrap = document.getElementById('checkInCompanionAmenityWrap');
        const companionAmenitySelect = document.getElementById('checkInCompanionAmenity');
        const bulkAmenityWrap = document.getElementById('checkInBulkCompanionAmenityWrap');
        const bulkAmenitySelect = document.getElementById('checkInBulkCompanionAmenity');
        const mainAmenityWrap = document.getElementById('checkInMainAmenityWrap');
        const mainAmenitySelect = document.getElementById('checkInMainAmenity');

        if (resAmenities.length >= 1) {
            const guestModeVal = (checkInForm?.querySelector('input[name="check_in_guest_mode"]:checked')?.value)
                || (checkInForm?.querySelector('input[name="check_in_guest_mode"]')?.value)
                || 'with_primary';
            const hasPrimary = guestModeVal !== 'without_primary';
            const primaryAssignedId = (checkInPrimaryGuest.amenity_id !== undefined && checkInPrimaryGuest.amenity_id !== null)
                ? String(checkInPrimaryGuest.amenity_id).trim()
                : (mainAmenitySelect?.value || '').trim();

            // Include all availed amenities individually (with or without extra-head limits) for accurate per-amenity guest reporting
            const amenityStats = [];

            resAmenities.forEach(ra => {
                const am = ra.amenity || ra;
                const amId = String(am.id || ra.amenity_id || ra.id || '');
                const name = am.amenities_name || ra.amenity_name || 'Amenity';
                const maxCap = (am.maximum_capacity !== null && am.maximum_capacity !== undefined && am.maximum_capacity !== '')
                    ? parseInt(am.maximum_capacity, 10) : null;
                const perHeadFee = parseFloat(am.additional_per_head) || 0;
                const hasPerHeadCharge = perHeadFee > 0;

                let assignedCount = 0;
                if (hasPrimary && primaryAssignedId && primaryAssignedId === amId) {
                    assignedCount += 1;
                }

                // Single staged companions
                if (Array.isArray(checkInCompanions)) {
                    assignedCount += checkInCompanions.filter(c => String(c.amenity_id || '') === amId).length;
                }

                // Bulk companion groups
                if (Array.isArray(bulkCompanionGroups)) {
                    assignedCount += bulkCompanionGroups
                        .filter(g => String(g.amenity_id || '') === amId)
                        .reduce((sum, g) => sum + (parseInt(g.quantity, 10) || 0), 0);
                }

                const isFull = hasPerHeadCharge && maxCap !== null && assignedCount >= maxCap;

                amenityStats.push({
                    amId,
                    name,
                    maxCap,
                    perHeadFee,
                    hasPerHeadCharge,
                    assignedCount,
                    isFull,
                    freeEntrance: Boolean(ra.free_entrance || am.benefits?.free_entrance),
                    freePool: Boolean(ra.free_pool || am.benefits?.free_pool),
                });
            });

            // Determine ideal default: first non-full amenity (or first amenity if all have reached capacity)
            const firstAvailableAmenity = amenityStats.find(a => !a.isFull) || amenityStats[0];
            const idealDefault = firstAvailableAmenity ? firstAvailableAmenity.amId : '';

            let optionsHtml = '';
            amenityStats.forEach(item => {
                let capStr = '';
                if (item.hasPerHeadCharge) {
                    if (item.maxCap !== null) {
                        capStr = item.isFull ? `${item.assignedCount}/${item.maxCap} - Full` : `${item.assignedCount}/${item.maxCap}`;
                    } else {
                        capStr = `${item.assignedCount} assigned`;
                    }
                    const addFee = ` (+₱${item.perHeadFee.toFixed(2)}/extra head)`;
                    optionsHtml += `<option value="${item.amId}">${escapeHtml(item.name)} (${capStr}${addFee})</option>`;
                } else {
                    capStr = `${item.assignedCount} assigned`;
                    optionsHtml += `<option value="${item.amId}">${escapeHtml(item.name)} (${capStr})</option>`;
                }
            });

            optionsHtml += '<option value="">No amenity</option>';

            if (companionAmenitySelect) {
                const curVal = companionAmenitySelect.value;
                companionAmenitySelect.innerHTML = optionsHtml;
                const curItem = amenityStats.find(a => a.amId === curVal);
                if (curItem && curItem.isFull) {
                    companionAmenitySelect.value = idealDefault;
                } else if (curVal === '' || curItem) {
                    companionAmenitySelect.value = curVal;
                } else {
                    companionAmenitySelect.value = idealDefault;
                }
            }

            if (bulkAmenitySelect) {
                const curVal = bulkAmenitySelect.value;
                bulkAmenitySelect.innerHTML = optionsHtml;
                const curItem = amenityStats.find(a => a.amId === curVal);
                if (curItem && curItem.isFull) {
                    bulkAmenitySelect.value = idealDefault;
                } else if (curVal === '' || curItem) {
                    bulkAmenitySelect.value = curVal;
                } else {
                    bulkAmenitySelect.value = idealDefault;
                }
            }

            if (mainAmenitySelect) {
                const wasInitialized = mainAmenitySelect.dataset.initialized === 'true';
                const curVal = (checkInPrimaryGuest.amenity_id !== undefined && checkInPrimaryGuest.amenity_id !== null && checkInPrimaryGuest.amenity_id !== '')
                    ? String(checkInPrimaryGuest.amenity_id).trim()
                    : (mainAmenitySelect.value || '');
                mainAmenitySelect.innerHTML = optionsHtml;
                let chosenMain = '';
                if (wasInitialized) {
                    const isValidAmenity = curVal && resAmenities.some(ra => {
                        const am = ra.amenity || ra;
                        return String(am.id || ra.amenity_id || ra.id || '') === String(curVal);
                    });
                    const isNoAmenity = (curVal === '');

                    if (isValidAmenity || isNoAmenity) {
                        chosenMain = curVal;
                    } else {
                        chosenMain = idealDefault;
                    }
                } else {
                    chosenMain = idealDefault;
                    mainAmenitySelect.dataset.initialized = 'true';
                }
                mainAmenitySelect.value = chosenMain;
                checkInPrimaryGuest.amenity_id = chosenMain;
                const hAmenity = document.getElementById('checkInHiddenPrimaryAmenityId');
                if (hAmenity) hAmenity.value = chosenMain;
            }

            if (companionAmenityWrap) companionAmenityWrap.classList.remove('hidden');
            if (bulkAmenityWrap) bulkAmenityWrap.classList.remove('hidden');
            if (mainAmenityWrap) mainAmenityWrap.classList.remove('hidden');
        } else {
            const noAmHtml = '<option value="" selected>No amenity</option>';
            if (companionAmenitySelect) { companionAmenitySelect.innerHTML = noAmHtml; companionAmenitySelect.value = ''; }
            if (bulkAmenitySelect) { bulkAmenitySelect.innerHTML = noAmHtml; bulkAmenitySelect.value = ''; }
            if (mainAmenitySelect) { mainAmenitySelect.innerHTML = noAmHtml; mainAmenitySelect.value = ''; }
            checkInPrimaryGuest.amenity_id = '';
            const hAmenity = document.getElementById('checkInHiddenPrimaryAmenityId');
            if (hAmenity) hAmenity.value = '';
            if (companionAmenityWrap) companionAmenityWrap.classList.add('hidden');
            if (bulkAmenityWrap) bulkAmenityWrap.classList.add('hidden');
            if (mainAmenityWrap) mainAmenityWrap.classList.add('hidden');
        }
        syncCheckInCompanionAmenityBenefitsUI();
    };

    document.getElementById('checkInCompanionAmenity')?.addEventListener('change', syncCheckInCompanionAmenityBenefitsUI);
    document.getElementById('checkInBulkCompanionAmenity')?.addEventListener('change', syncCheckInCompanionAmenityBenefitsUI);

    const renderCheckInAmenities = () => {
        const reservation = currentReservationData;
        const resAmenities = reservation?.reservation_amenities || [];
        const amenitiesContainer = document.getElementById('checkInAmenitiesContainer');
        const amenitiesCountBadge = document.getElementById('checkInAmenitiesCountBadge');
        const sidebarAmenitiesBadge = document.getElementById('checkInSidebarAmenitiesBadge');
        const allAmenities = window.staffAmenitiesData || window.ALL_AMENITIES || [];

        const slot = reservation?.start_slot || reservation?.time_period || 'Daytime';
        const sDate = reservation?.check_in || reservation?.start_date || reservation?.reservation_date || '';
        const eDate = reservation?.check_out || reservation?.end_date || sDate;
        const masterStart = formatDateForInput(sDate);
        const masterEnd = formatDateForInput(eDate) || masterStart;

        if (amenitiesCountBadge) {
            amenitiesCountBadge.textContent = `${resAmenities.length} Booked`;
        }
        if (sidebarAmenitiesBadge) {
            sidebarAmenitiesBadge.textContent = String(resAmenities.length);
        }

        // Render View Cards
        if (amenitiesContainer) {
            amenitiesContainer.classList.remove('hidden');
            if (resAmenities.length === 0) {
                amenitiesContainer.innerHTML = `
                    <div class="flex flex-col items-center justify-center p-8 text-center text-slate-500 rounded-lg border border-dashed border-slate-300 bg-slate-50/50 dark:border-white/15 dark:bg-white/[0.02]">
                        <i class="bi bi-house-door text-2xl mb-1 text-slate-400"></i>
                        <span class="text-xs">No amenities reserved for this booking.</span>
                    </div>
                `;
            } else {
                let rowsHtml = '';
                resAmenities.forEach((ra, idx) => {
                    const am = ra.amenity || {};
                    const fullAm = allAmenities.find(a => String(a.id) === String(am.id || ra.amenity_id)) || {};
                    const amName = am.amenities_name || fullAm.amenities_name || 'Amenity';
                    const maxCap = (am.maximum_capacity !== null && am.maximum_capacity !== undefined && am.maximum_capacity !== '') ? am.maximum_capacity : (fullAm.maximum_capacity || 'No limit');
                    const addHead = parseFloat(am.additional_per_head || fullAm.additional_per_head || 0);
                    const addHeadText = addHead > 0 ? ` (+₱${addHead.toFixed(2)}/extra)` : '';

                    const bookingPrice = parseFloat(ra.price_at_booking ?? ra.price);
                    let price = !isNaN(bookingPrice) && bookingPrice > 0 ? bookingPrice : 0;
                    if (price === 0) {
                        const slotPrice = (slot === 'Nighttime')
                            ? (parseFloat(am.nighttime_price ?? fullAm.nighttime_price ?? 0))
                            : (parseFloat(am.daytime_price ?? fullAm.daytime_price ?? 0));
                        price = !isNaN(slotPrice) ? slotPrice : 0;
                    }

                    const hasFreeEntrance = Boolean(am.free_entrance || am.benefits?.free_entrance || fullAm.benefits?.free_entrance || fullAm.free_entrance);
                    const hasFreePool = Boolean(am.free_pool || am.benefits?.free_pool || fullAm.benefits?.free_pool || fullAm.free_pool);

                    rowsHtml += `
                        <tr class="border-b border-slate-100 last:border-0 hover:bg-slate-50/60 dark:border-white/10 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-3 align-middle">
                                <div class="font-bold text-xs text-slate-900 dark:text-white">${escapeHtml(amName)}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">Max ${maxCap} guests${addHeadText}</div>
                                ${(hasFreeEntrance || hasFreePool) ? `
                                    <div class="flex items-center gap-2 mt-1">
                                        ${hasFreeEntrance ? '<span class="inline-flex items-center gap-1 text-[10px] font-semibold text-amber-700 dark:text-amber-300"><i class="bi bi-ticket-perforated-fill"></i> Free Entrance</span>' : ''}
                                        ${hasFreePool ? '<span class="inline-flex items-center gap-1 text-[10px] font-semibold text-sky-700 dark:text-sky-300"><i class="bi bi-water"></i> Free Pool</span>' : ''}
                                    </div>
                                ` : ''}
                            </td>
                            <td class="px-4 py-3 align-middle text-right font-bold text-xs text-slate-900 dark:text-white whitespace-nowrap">₱${price.toFixed(2)}</td>
                            <td class="px-4 py-3 align-middle text-right whitespace-nowrap w-20">
                                ${resAmenities.length > 1 ? `
                                    <button type="button" class="checkin-remove-amenity-btn cursor-pointer rounded-md border border-red-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-red-600 hover:bg-red-50 dark:border-red-900/40 dark:bg-transparent dark:text-red-400" data-index="${idx}" title="Remove this amenity">
                                        Remove
                                    </button>
                                ` : '<span class="text-[11px] text-slate-400">—</span>'}
                            </td>
                        </tr>
                    `;
                });
                amenitiesContainer.innerHTML = `
                    <div class="w-full overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-white/[0.02]">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-slate-50 border-b border-slate-200 dark:bg-white/[0.03] dark:border-white/10">
                                <tr>
                                    <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">Amenity</th>
                                    <th class="px-4 py-2.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-500">Total</th>
                                    <th class="px-4 py-2.5 text-right text-[11px] font-bold uppercase tracking-wider text-slate-500 w-20"></th>
                                </tr>
                            </thead>
                            <tbody>${rowsHtml}</tbody>
                        </table>
                    </div>
                `;
            }
        }

        syncCheckInCompanionAmenityDropdowns();
    };

    // Remove amenity helper function
    const removeAmenityFromCheckIn = (index) => {
        if (!currentReservationData?.reservation_amenities) return;
        if (currentReservationData.reservation_amenities.length <= 1) {
            showToast('A reservation must have at least one reserved amenity.', 'warning');
            return;
        }

        const removed = currentReservationData.reservation_amenities.splice(index, 1)[0];
        checkInReservationWasEdited = true;

        // Recalculate reservation total amount and remaining balance
        let newResTotal = 0;
        currentReservationData.reservation_amenities.forEach(r => {
            newResTotal += Number(r.price_at_booking || 0);
        });
        const entranceFeeTotal = Number(currentReservationData?.entranceFee?.total_amount || 0);
        newResTotal += entranceFeeTotal;
        const paid = Number(currentReservationData.amount_paid || 0);
        currentReservationData.total_amount = newResTotal;
        currentReservationData.remaining_balance = Math.max(0, newResTotal - paid);

        updateCheckInFeeSummary();
        syncCheckInCompanionAmenityDropdowns();
        renderCheckInAmenities();

        if (checkInAmenityPickerModal && !checkInAmenityPickerModal.classList.contains('hidden')) {
            renderCheckInAmenityPicker();
        }

        const amName = removed?.amenity?.amenities_name || 'Amenity';
        showToast(`Removed ${amName} from reservation.`, 'info');
    };

    // Event delegation for removal buttons
    document.getElementById('checkInAmenitiesContainer')?.addEventListener('click', (e) => {
        const removeBtn = e.target.closest('.checkin-remove-amenity-btn');
        if (!removeBtn) return;
        const idx = parseInt(removeBtn.dataset.index, 10);
        if (!isNaN(idx)) removeAmenityFromCheckIn(idx);
    });

    // ── CHOOSE AMENITIES PICKER MODAL (FOR CHECK-IN WITH OCCUPIED & RESERVED STATUS) ──
    const checkInAmenityPickerModal = document.getElementById('checkInAmenityPickerModal');
    const openCheckInAddAmenityModalBtn = document.getElementById('openCheckInAddAmenityModalBtn');
    const checkInAmenityPickerContainer = document.getElementById('checkInAmenityPickerContainer');
    const checkInAmenityCategorySelect = document.getElementById('checkInAmenityCategorySelect');
    const checkInAmenityPickerStayBadge = document.getElementById('checkInAmenityPickerStayBadge');
    const checkInAmenityPickerSummaryText = document.getElementById('checkInAmenityPickerSummaryText');

    let checkInAmenityPickerStatusFilter = 'available';
    let checkInAmenityPickerCategoryFilter = 'all';
    let checkInCachedAmenityList = [];

    const categorizeAmenityForCheckIn = (name = '') => {
        const trimmed = (name || '').trim();
        const lower = trimmed.toLowerCase();
        if (lower.startsWith('a-house') || lower.startsWith('ahouse') || lower.includes('a-house')) return 'A-Houses';
        if (lower.startsWith('payag') || lower.includes('payag')) return 'Payags';
        if (lower.startsWith('cottage') || lower.includes('cottage')) return 'Cottages';
        if (lower.includes('function') || lower.includes('hall')) return 'Function Halls';
        if (lower.includes('room') || lower.includes('suite')) return 'Rooms';

        const words = trimmed.split(/[\s\-_0-9]/).filter(Boolean);
        if (words.length > 0 && words[0].length > 1) {
            const base = words[0].charAt(0).toUpperCase() + words[0].slice(1).toLowerCase();
            return base.endsWith('s') ? base : `${base}s`;
        }
        return 'Other Amenities';
    };

    const syncCheckInAmenityStatusFilterPills = () => {
        const pills = document.querySelectorAll('#checkInAmenityStatusFilters [data-picker-status]');
        pills.forEach(pill => {
            const st = pill.dataset.pickerStatus;
            if (st === checkInAmenityPickerStatusFilter) {
                pill.className = 'checkin-amenity-filter-pill is-active cursor-pointer rounded-lg px-2.5 sm:px-3 py-1 text-xs font-bold transition-all bg-hp-green text-white shadow-xs';
            } else {
                pill.className = 'checkin-amenity-filter-pill cursor-pointer rounded-lg px-2.5 sm:px-3 py-1 text-xs font-semibold text-hp-text transition-all bg-transparent hover:bg-black/5 dark:hover:bg-white/10';
            }
        });
    };

    const openCheckInAmenityPickerModal = () => {
        if (!checkInAmenityPickerModal) return;
        checkInAmenityPickerModal.classList.add('is-open');
        checkInAmenityPickerModal.classList.remove('hidden');
        checkInAmenityPickerModal.classList.add('flex');
        checkInAmenityPickerModal.setAttribute('aria-hidden', 'false');

        checkInAmenityPickerStatusFilter = 'available';
        checkInAmenityPickerCategoryFilter = 'all';
        if (checkInAmenityCategorySelect) checkInAmenityCategorySelect.value = 'all';
        syncCheckInAmenityStatusFilterPills();
        loadCheckInAmenityAvailability();
    };

    const closeCheckInAmenityPickerModal = () => {
        if (!checkInAmenityPickerModal) return;
        checkInAmenityPickerModal.classList.remove('is-open');
        checkInAmenityPickerModal.classList.add('hidden');
        checkInAmenityPickerModal.classList.remove('flex');
        checkInAmenityPickerModal.setAttribute('aria-hidden', 'true');
        window.dispatchEvent(new CustomEvent('modal:closed'));
    };

    const loadCheckInAmenityAvailability = async () => {
        if (!checkInAmenityPickerContainer) return;

        const sDate = currentReservationData?.check_in || currentReservationData?.start_date || currentReservationData?.reservation_date || document.getElementById('checkInReservationDate')?.value || '';
        const eDate = currentReservationData?.check_out || currentReservationData?.end_date || document.getElementById('checkInEndDate')?.value || sDate;
        const sSlot = currentReservationData?.start_slot || currentReservationData?.time_period || document.getElementById('checkInStartSlot')?.value || 'Daytime';
        const eSlot = currentReservationData?.end_slot || document.getElementById('checkInEndSlot')?.value || sSlot;

        const counts = calculateContinuousSlots(sDate, eDate, sSlot, eSlot);
        const sFmt = formatDisplayDate(sDate);
        const eFmt = formatDisplayDate(eDate);
        const spanLabel = counts.totalDays === 1 ? '1 Day' : `${counts.totalDays} Days`;

        if (checkInAmenityPickerStayBadge) {
            if (sDate === eDate) {
                checkInAmenityPickerStayBadge.textContent = `${sFmt} (${sSlot}) • ${spanLabel}`;
            } else {
                checkInAmenityPickerStayBadge.textContent = `${sFmt} (${sSlot}) → ${eFmt} (${eSlot}) • ${spanLabel}`;
            }
        }

        checkInAmenityPickerContainer.innerHTML = `
            <div class="flex items-center justify-center py-10 text-sm text-hp-text-muted">
                <svg class="mr-2 h-5 w-5 animate-spin text-hp-green" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                </svg>
                Checking amenity availability...
            </div>
        `;

        try {
            const params = new URLSearchParams({
                start_date: sDate,
                end_date: eDate,
                start_slot: sSlot,
                end_slot: eSlot,
                exclude_reservation_id: pendingReservationId || '',
            });

            const res = await fetch(`/api/amenities/availability?${params.toString()}`);
            if (!res.ok) throw new Error('Failed to fetch availability');
            const data = await res.json();
            checkInCachedAmenityList = data.amenities || [];
            if (Array.isArray(data.occupied_ids)) {
                window.ACTIVE_OCCUPIED_AMENITY_IDS = data.occupied_ids.map(String);
            }

            // Update Counts on pills: Available, Occupied, Reserved, All
            const availCount = checkInCachedAmenityList.filter(a => a.is_available).length;
            const occCount = checkInCachedAmenityList.filter(a => a.is_occupied).length;
            const resCount = checkInCachedAmenityList.filter(a => a.is_reserved).length;
            const allCount = checkInCachedAmenityList.length;

            const countAvailEl = document.getElementById('checkInCountAvailable');
            const countOccEl = document.getElementById('checkInCountOccupied');
            const countResEl = document.getElementById('checkInCountReserved');
            const countAllEl = document.getElementById('checkInCountAll');
            if (countAvailEl) countAvailEl.textContent = availCount;
            if (countOccEl) countOccEl.textContent = occCount;
            if (countResEl) countResEl.textContent = resCount;
            if (countAllEl) countAllEl.textContent = allCount;

            // Populate category select options
            if (checkInAmenityCategorySelect) {
                const uniqueCategories = Array.from(new Set(checkInCachedAmenityList.map(a => categorizeAmenityForCheckIn(a.amenities_name)))).sort();
                const currentVal = checkInAmenityCategorySelect.value;
                checkInAmenityCategorySelect.innerHTML = '<option value="all">All Categories</option>';
                uniqueCategories.forEach(cat => {
                    const opt = document.createElement('option');
                    opt.value = cat;
                    opt.textContent = cat;
                    checkInAmenityCategorySelect.appendChild(opt);
                });
                if (uniqueCategories.includes(currentVal)) {
                    checkInAmenityCategorySelect.value = currentVal;
                    checkInAmenityPickerCategoryFilter = currentVal;
                } else {
                    checkInAmenityCategorySelect.value = 'all';
                    checkInAmenityPickerCategoryFilter = 'all';
                }
            }

            syncCheckInAmenityStatusFilterPills();
            renderCheckInAmenityPicker();
        } catch (err) {
            console.error('Failed to load available amenities:', err);
            checkInAmenityPickerContainer.innerHTML = '<p class="px-4 py-8 text-center text-sm text-red-500 font-semibold">Failed to load amenity availability. Please close and retry.</p>';
        }
    };

    const renderCheckInAmenityPicker = () => {
        if (!checkInAmenityPickerContainer) return;

        const sDate = currentReservationData?.check_in || currentReservationData?.start_date || currentReservationData?.reservation_date || document.getElementById('checkInReservationDate')?.value || '';
        const eDate = currentReservationData?.check_out || currentReservationData?.end_date || document.getElementById('checkInEndDate')?.value || sDate;
        const sSlot = currentReservationData?.start_slot || currentReservationData?.time_period || document.getElementById('checkInStartSlot')?.value || 'Daytime';
        const eSlot = currentReservationData?.end_slot || document.getElementById('checkInEndSlot')?.value || sSlot;

        const counts = calculateContinuousSlots(sDate, eDate, sSlot, eSlot);
        const spanLabel = counts.totalDays === 1 ? '1 Day' : `${counts.totalDays} Days`;

        // Filter list based on active filters
        let filtered = checkInCachedAmenityList;
        if (checkInAmenityPickerStatusFilter === 'available') {
            filtered = filtered.filter(a => a.is_available);
        } else if (checkInAmenityPickerStatusFilter === 'occupied') {
            filtered = filtered.filter(a => a.is_occupied);
        } else if (checkInAmenityPickerStatusFilter === 'reserved') {
            filtered = filtered.filter(a => a.is_reserved);
        }

        if (checkInAmenityPickerCategoryFilter !== 'all') {
            filtered = filtered.filter(a => categorizeAmenityForCheckIn(a.amenities_name) === checkInAmenityPickerCategoryFilter);
        }

        // Update footer summary text
        if (checkInAmenityPickerSummaryText) {
            const statusLabel = checkInAmenityPickerStatusFilter === 'all' ? 'total' : checkInAmenityPickerStatusFilter;
            const catLabel = checkInAmenityPickerCategoryFilter === 'all' ? 'all categories' : checkInAmenityPickerCategoryFilter;
            checkInAmenityPickerSummaryText.textContent = `Showing ${filtered.length} ${statusLabel} in ${catLabel}`;
        }

        // Empty state
        if (filtered.length === 0) {
            checkInAmenityPickerContainer.innerHTML = `
                <div class="py-12 text-center text-hp-text-muted">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-hp-green/10 text-xl text-hp-green">
                        <i class="bi bi-inbox"></i>
                    </div>
                    <div class="text-sm font-bold text-hp-text dark:text-[#f3f4f6]">No amenities found</div>
                    <p class="text-xs text-hp-text-muted mt-1 max-w-[340px] mx-auto">No amenities match "${checkInAmenityPickerStatusFilter}" in "${checkInAmenityPickerCategoryFilter === 'all' ? 'All Categories' : checkInAmenityPickerCategoryFilter}".</p>
                    <button type="button" class="mt-3.5 cursor-pointer rounded-xl border border-hp-green bg-hp-green/10 px-4 py-2 text-xs font-bold text-hp-green hover:bg-hp-green hover:text-white transition-all" id="checkInResetAmenityFiltersBtn">
                        Show All Available Amenities
                    </button>
                </div>
            `;
            document.getElementById('checkInResetAmenityFiltersBtn')?.addEventListener('click', () => {
                checkInAmenityPickerStatusFilter = 'available';
                checkInAmenityPickerCategoryFilter = 'all';
                if (checkInAmenityCategorySelect) checkInAmenityCategorySelect.value = 'all';
                syncCheckInAmenityStatusFilterPills();
                renderCheckInAmenityPicker();
            });
            return;
        }

        // Group by category
        const groups = {};
        filtered.forEach(amenity => {
            const cat = categorizeAmenityForCheckIn(amenity.amenities_name);
            if (!groups[cat]) groups[cat] = [];
            groups[cat].push(amenity);
        });

        // Preferred order of categories: A-Houses, Payags, Cottages, Rooms, Function Halls, Others
        const preferredOrder = ['A-Houses', 'Payags', 'Cottages', 'Rooms', 'Function Halls'];
        const sortedCategories = Object.keys(groups).sort((a, b) => {
            const idxA = preferredOrder.indexOf(a);
            const idxB = preferredOrder.indexOf(b);
            if (idxA !== -1 && idxB !== -1) return idxA - idxB;
            if (idxA !== -1) return -1;
            if (idxB !== -1) return 1;
            return a.localeCompare(b);
        });

        checkInAmenityPickerContainer.innerHTML = '';
        const currentResAmenities = currentReservationData?.reservation_amenities || [];

        sortedCategories.forEach(cat => {
            const items = groups[cat];
            const groupWrap = document.createElement('div');
            groupWrap.className = 'overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-white/10 dark:bg-white/[0.02]';

            const availableCount = items.filter(a => a.is_available).length;
            const header = document.createElement('div');
            header.className = 'flex items-center justify-between border-b border-slate-200 bg-slate-50 px-4 py-2 dark:border-white/10 dark:bg-white/[0.03]';
            header.innerHTML = `
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">${escapeHtml(cat)}</span>
                    <span class="rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-bold text-slate-700 dark:bg-white/10 dark:text-slate-300">${items.length}</span>
                </div>
                <span class="text-[11px] font-medium text-slate-500">${availableCount} available</span>
            `;
            groupWrap.appendChild(header);

            const table = document.createElement('table');
            table.className = 'w-full text-left border-collapse';
            table.innerHTML = `
                <thead class="border-b border-slate-100 bg-white dark:border-white/10 dark:bg-transparent">
                    <tr>
                        <th class="px-4 py-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Amenity</th>
                        <th class="px-4 py-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Status</th>
                        <th class="px-4 py-2 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-400">Rate</th>
                        <th class="px-4 py-2 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-400 w-24"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10"></tbody>
            `;
            const tbody = table.querySelector('tbody');

            items.forEach(amenity => {
                const isAvailable = Boolean(amenity.is_available);
                const isOccupied = Boolean(amenity.is_occupied);
                const isAlreadySelected = currentResAmenities.some(ra => String(ra.amenity_id || ra.amenity?.id) === String(amenity.id));

                const hasFreeEntrance = Boolean(amenity.free_entrance || amenity.benefits?.free_entrance);
                const hasFreePool = Boolean(amenity.free_pool || amenity.benefits?.free_pool);

                const dayP = parseFloat(amenity.daytime_price) || 0;
                const nightP = parseFloat(amenity.nighttime_price) || 0;
                const calculatedPrice = (counts.dayCount * dayP) + (counts.nightCount * nightP);

                let statusBadgeHtml = '';
                if (isAvailable) {
                    statusBadgeHtml = '<span class="inline-flex rounded bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-300">Available</span>';
                } else if (isOccupied) {
                    statusBadgeHtml = '<span class="inline-flex rounded bg-red-50 border border-red-200 px-2 py-0.5 text-[11px] font-semibold text-red-700 dark:bg-red-950/30 dark:border-red-800 dark:text-red-300">Occupied</span>';
                } else {
                    statusBadgeHtml = '<span class="inline-flex rounded bg-amber-50 border border-amber-200 px-2 py-0.5 text-[11px] font-semibold text-amber-700 dark:bg-amber-950/30 dark:border-amber-800 dark:text-amber-300">Reserved</span>';
                }

                const tr = document.createElement('tr');
                tr.className = isAvailable ? 'hover:bg-slate-50/70 dark:hover:bg-white/[0.02]' : 'opacity-65';
                tr.innerHTML = `
                    <td class="px-4 py-2.5 align-middle">
                        <div class="font-semibold text-xs text-slate-900 dark:text-white">${escapeHtml(amenity.amenities_name)}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Cap: ${amenity.minimum_capacity || 1}–${amenity.maximum_capacity || 10} · Day ₱${dayP.toFixed(0)} · Night ₱${nightP.toFixed(0)}</div>
                        ${(hasFreeEntrance || hasFreePool) ? `
                            <div class="flex items-center gap-2 mt-0.5">
                                ${hasFreeEntrance ? '<span class="text-[10px] font-semibold text-amber-700 dark:text-amber-300"><i class="bi bi-ticket-perforated-fill me-0.5"></i>Free Entrance</span>' : ''}
                                ${hasFreePool ? '<span class="text-[10px] font-semibold text-sky-700 dark:text-sky-300"><i class="bi bi-water me-0.5"></i>Free Pool</span>' : ''}
                            </div>
                        ` : ''}
                    </td>
                    <td class="px-4 py-2.5 align-middle whitespace-nowrap">${statusBadgeHtml}</td>
                    <td class="px-4 py-2.5 align-middle text-right font-bold text-xs text-slate-900 dark:text-white whitespace-nowrap">₱${calculatedPrice.toFixed(2)}</td>
                    <td class="px-4 py-2.5 align-middle text-right whitespace-nowrap">
                        ${isAlreadySelected ? `
                            <button type="button" class="rounded-md bg-[#155e3c] px-3 py-1 text-[11px] font-semibold text-white cursor-default" disabled>Added</button>
                        ` : (isAvailable ? `
                            <button type="button" class="checkin-add-amenity-action-btn cursor-pointer rounded-md border border-[#155e3c] bg-white px-3 py-1 text-[11px] font-semibold text-[#155e3c] hover:bg-[#155e3c] hover:text-white transition-colors" data-amenity-id="${amenity.id}">+ Add</button>
                        ` : `
                            <button type="button" class="rounded-md border border-slate-200 bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-400 cursor-not-allowed" disabled>${isOccupied ? 'Occupied' : 'Reserved'}</button>
                        `)}
                    </td>
                `;
                tbody.appendChild(tr);
            });

            groupWrap.appendChild(table);
            checkInAmenityPickerContainer.appendChild(groupWrap);
        });
    };

    // Add amenity action listener
    checkInAmenityPickerContainer?.addEventListener('click', (e) => {
        const addBtn = e.target.closest('.checkin-add-amenity-action-btn');
        if (!addBtn) return;
        const amenityId = addBtn.dataset.amenityId;
        const amenity = checkInCachedAmenityList.find(a => String(a.id) === String(amenityId));
        if (!amenity) return;

        const sDate = currentReservationData?.check_in || currentReservationData?.start_date || currentReservationData?.reservation_date || document.getElementById('checkInReservationDate')?.value || '';
        const eDate = currentReservationData?.check_out || currentReservationData?.end_date || document.getElementById('checkInEndDate')?.value || sDate;
        const sSlot = currentReservationData?.start_slot || currentReservationData?.time_period || document.getElementById('checkInStartSlot')?.value || 'Daytime';
        const eSlot = currentReservationData?.end_slot || document.getElementById('checkInEndSlot')?.value || sSlot;

        const counts = calculateContinuousSlots(sDate, eDate, sSlot, eSlot);
        const dayP = parseFloat(amenity.daytime_price) || 0;
        const nightP = parseFloat(amenity.nighttime_price) || 0;
        const calculatedPrice = (counts.dayCount * dayP) + (counts.nightCount * nightP);

        if (!currentReservationData.reservation_amenities) {
            currentReservationData.reservation_amenities = [];
        }

        const newRa = {
            id: 'temp_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5),
            reservation_id: currentReservationData.id,
            amenity_id: amenity.id,
            amenity: amenity,
            start_date: sDate,
            end_date: eDate,
            start_slot: sSlot,
            end_slot: eSlot,
            quantity: 1,
            price_at_booking: calculatedPrice,
            price: calculatedPrice,
        };

        currentReservationData.reservation_amenities.push(newRa);
        checkInReservationWasEdited = true;

        // Recalculate reservation total amount and remaining balance
        let newResTotal = 0;
        currentReservationData.reservation_amenities.forEach(r => {
            newResTotal += Number(r.price_at_booking || 0);
        });
        const entranceFeeTotal = Number(currentReservationData?.entranceFee?.total_amount || 0);
        newResTotal += entranceFeeTotal;
        const paid = Number(currentReservationData.amount_paid || 0);
        currentReservationData.total_amount = newResTotal;
        currentReservationData.remaining_balance = Math.max(0, newResTotal - paid);

        updateCheckInFeeSummary();
        syncCheckInCompanionAmenityDropdowns();
        renderCheckInAmenities();
        renderCheckInAmenityPicker();

        showToast(`Added ${amenity.amenities_name} to reservation.`, 'success');
    });

    // Wire up picker open/close buttons & filters
    openCheckInAddAmenityModalBtn?.addEventListener('click', () => {
        openCheckInAmenityPickerModal();
    });

    document.querySelectorAll('[data-close-checkin-amenity-picker="true"]').forEach(btn => {
        btn.addEventListener('click', () => {
            closeCheckInAmenityPickerModal();
        });
    });

    document.querySelectorAll('#checkInAmenityStatusFilters [data-picker-status]').forEach(pill => {
        pill.addEventListener('click', () => {
            checkInAmenityPickerStatusFilter = pill.dataset.pickerStatus || 'available';
            syncCheckInAmenityStatusFilterPills();
            renderCheckInAmenityPicker();
        });
    });

    checkInAmenityCategorySelect?.addEventListener('change', (e) => {
        checkInAmenityPickerCategoryFilter = e.target.value || 'all';
        renderCheckInAmenityPicker();
    });

    const checkInRescheduleBtn = document.getElementById('checkInRescheduleBtn');
    checkInRescheduleBtn?.addEventListener('click', async () => {
        if (!pendingReservationId) return;
        await ensureAmenitiesLoaded();
        initEditCalendar(pendingReservationId);
        editCalState.sourceModal = 'checkin';
        openEditCalendarModal();
    });

    /**
     * Checks if an online reservation is eligible for check-in:
     * Allowed if current time is now or up to 1 hour before scheduled start time.
     * If before that window, check-in is not scheduled yet.
     */
    const getReservationScheduleCheck = (res) => {
        if (!res) {
            return { canCheckIn: true, message: '', earliestCheckIn: null, scheduledStart: null, formattedEarliest: '' };
        }

        let rawDate = res.reservation_date;
        if (!rawDate && res.reservation_amenities && res.reservation_amenities.length > 0) {
            rawDate = res.reservation_amenities[0].start_date;
        }
        if (!rawDate) {
            return { canCheckIn: true, message: '', earliestCheckIn: null, scheduledStart: null, formattedEarliest: '' };
        }

        let dateStr = '';
        const cleanStr = String(rawDate).trim();
        if (/^\d{4}-\d{2}-\d{2}/.test(cleanStr)) {
            dateStr = cleanStr.substring(0, 10);
        } else {
            const dt = new Date(cleanStr);
            if (!isNaN(dt.getTime())) {
                const y = dt.getFullYear();
                const m = String(dt.getMonth() + 1).padStart(2, '0');
                const d = String(dt.getDate()).padStart(2, '0');
                dateStr = `${y}-${m}-${d}`;
            }
        }

        if (!dateStr) {
            return { canCheckIn: true, message: '', earliestCheckIn: null, scheduledStart: null, formattedEarliest: '' };
        }

        const [year, month, day] = dateStr.split('-').map(Number);

        let slot = String(res.start_slot || '').toLowerCase();
        if (!slot && res.time_slots && res.time_slots.length > 0) {
            slot = String(res.time_slots[0]).toLowerCase();
        }
        if (!slot && res.reservation_amenities && res.reservation_amenities.length > 0) {
            const firstA = res.reservation_amenities[0];
            slot = String(firstA.start_slot || firstA.pricing_type || 'daytime').toLowerCase();
        }
        if (!slot) slot = 'daytime';

        // Refresh settings from DOM if needed
        if (!checkInParkSettings.daytime_start || checkInParkSettings.daytime_start === '06:00') {
            try {
                const raw = JSON.parse(document.querySelector('.resv-metrics')?.dataset.parkSettings || '{}');
                checkInParkSettings = { ...checkInParkSettings, ...raw };
            } catch (e) { /* ignore */ }
        }

        let startTimeStr = '08:00';
        if (slot.includes('night')) {
            startTimeStr = checkInParkSettings.nighttime_start || '18:00';
        } else {
            startTimeStr = checkInParkSettings.daytime_start || '08:00';
        }

        const timeParts = startTimeStr.split(':').map(Number);
        const h = timeParts[0] || 0;
        const m = timeParts[1] || 0;

        const scheduledStart = new Date(year, month - 1, day, h, m, 0, 0);
        // Earliest check-in is 1 hour before scheduled start
        const earliestCheckIn = new Date(scheduledStart.getTime() - (60 * 60 * 1000));
        const now = new Date();

        const localYear = now.getFullYear();
        const localMonth = String(now.getMonth() + 1).padStart(2, '0');
        const localDay = String(now.getDate()).padStart(2, '0');
        const localTodayStr = `${localYear}-${localMonth}-${localDay}`;

        if (dateStr < localTodayStr) {
            return {
                canCheckIn: false,
                isPast: true,
                isSessionPassed: false,
                earliestCheckIn,
                scheduledStart,
                formattedEarliest: '',
                message: 'This reservation date has already passed. Check-in cannot be confirmed.',
            };
        }

        // If scheduled today for Daytime session only, disable Confirm once current session is already Overnight
        let endDateStr = '';
        const rawEndDate = res.end_date || (res.reservation_amenities && res.reservation_amenities[0]?.end_date) || '';
        if (rawEndDate) {
            const es = String(rawEndDate).trim();
            if (/^\d{4}-\d{2}-\d{2}/.test(es)) {
                endDateStr = es.substring(0, 10);
            }
        }
        const endSlotRaw = String(res.end_slot || (res.reservation_amenities && res.reservation_amenities[0]?.end_slot) || slot).toLowerCase();
        const pricingTypeRaw = String(res.slot || (res.reservation_amenities && res.reservation_amenities[0]?.pricing_type) || '').toLowerCase();
        const isDaytimeOnlyToday = dateStr === localTodayStr
            && (!endDateStr || endDateStr === dateStr)
            && !slot.includes('night')
            && !endSlotRaw.includes('night')
            && !pricingTypeRaw.includes('night')
            && !pricingTypeRaw.includes('continuous')
            && !pricingTypeRaw.includes('whole');

        if (isDaytimeOnlyToday && getCurrentCheckInSession() === 'nighttime') {
            return {
                canCheckIn: false,
                isPast: true,
                isSessionPassed: true,
                earliestCheckIn,
                scheduledStart,
                formattedEarliest: '',
                message: "Today's Daytime session has already ended (current session is Overnight). Check-in cannot be confirmed.",
            };
        }

        if (now < earliestCheckIn) {
            const formattedDate = earliestCheckIn.toLocaleDateString('en-US', {
                month: 'short',
                day: 'numeric',
                year: 'numeric',
            });
            const formattedTime = earliestCheckIn.toLocaleTimeString('en-US', {
                hour: 'numeric',
                minute: '2-digit',
                hour12: true,
            });
            const formattedEarliest = `${formattedDate} · ${formattedTime}`;

            return {
                canCheckIn: false,
                isPast: false,
                earliestCheckIn,
                scheduledStart,
                formattedEarliest,
                message: `Not scheduled yet. Check-in opens 1 hour before the scheduled time (${formattedEarliest}).`,
            };
        }

        return {
            canCheckIn: true,
            isPast: false,
            earliestCheckIn,
            scheduledStart,
            formattedEarliest: '',
            message: '',
        };
    };

    const openCheckInModal = (reservationId) => {
        // Get reservation data
        const reservation = reservationData[reservationId];
        if (reservation) {
            const schedCheck = getReservationScheduleCheck(reservation);
            if (!schedCheck.canCheckIn) {
                if (typeof showToast === 'function') {
                    showToast(schedCheck.message, 'warning');
                } else {
                    alert(schedCheck.message);
                }
                return;
            }
        }

        closeModal();
        pendingReservationId = reservationId;
        checkInCompanions = [];
        bulkCompanionGroups = [];
        primaryGuestToUpdate = null;
        existingReservationGuests = [];
        checkInReservationWasEdited = false;

        const checkInTitle = document.getElementById('checkInModalTitle');
        if (checkInTitle) {
            checkInTitle.textContent = `Check In Reservation #${formatReservationId(reservationId)}`;
        }

        currentReservationData = reservation;
        const resAmenities = reservation?.reservation_amenities || [];

        if (reservation && reservation.reservation_guests) {
            existingReservationGuests = [...reservation.reservation_guests];

            // Find primary guest if it exists (only for updates, not for initial check-in)
            const primaryGuest = existingReservationGuests.find(g => g.is_primary_guest);
            if (primaryGuest && primaryGuest.customer) {
                primaryGuestToUpdate = primaryGuest;
            }
        }

        // 1. Setup Stay Schedule compact pills & popover details
        const sDate = reservation?.check_in || reservation?.start_date || reservation?.reservation_date || '';
        const eDate = reservation?.check_out || reservation?.end_date || sDate;
        const slot = reservation?.start_slot || reservation?.time_period || 'Daytime';
        const days = reservation?.total_days || 1;

        const sDisplay = formatDisplayDate(sDate);
        const eDisplay = formatDisplayDate(eDate);

        const compactTextEl = document.getElementById('checkInStayCompactText');
        if (compactTextEl) {
            compactTextEl.textContent = sDisplay === eDisplay ? `${sDisplay} • ${days} Day${days > 1 ? 's' : ''}` : `${sDisplay} – ${eDisplay} • ${days} Days`;
        }
        const slotDisplay = (slot || '').toLowerCase().includes('night') ? 'Overnight' : slot;
        const sessionBadgeEl = document.getElementById('checkInStaySessionBadge');
        if (sessionBadgeEl) {
            sessionBadgeEl.textContent = slotDisplay;
        }
        const schedSummaryEl = document.getElementById('checkInScheduleSummaryText');
        if (schedSummaryEl) {
            schedSummaryEl.textContent = `${days} Day${days > 1 ? 's' : ''} (${slotDisplay} Session)`;
        }
        const schedDatesEl = document.getElementById('checkInScheduleDatesText');
        if (schedDatesEl) {
            schedDatesEl.textContent = `Check-in: ${sDisplay} • Check-out: ${eDisplay}`;
        }

        // Populate hidden schedule inputs
        const hDate = document.getElementById('checkInReservationDate');
        const hEndDate = document.getElementById('checkInEndDate');
        const hStartSlot = document.getElementById('checkInStartSlot');
        const hEndSlot = document.getElementById('checkInEndSlot');
        if (hDate) hDate.value = formatDateForInput(sDate);
        if (hEndDate) hEndDate.value = formatDateForInput(eDate);
        if (hStartSlot) hStartSlot.value = slot;
        if (hEndSlot) hEndSlot.value = reservation?.end_slot || slot;

        const viewContainer = document.getElementById('checkInAmenitiesContainer');
        viewContainer?.classList.remove('hidden');

        // Render amenities
        renderCheckInAmenities();

        // Load active amenities list in background
        ensureAmenitiesLoaded().then(() => {
            renderCheckInAmenities();
        });

        checkInForm.reset();

        // 3. Check if any booked amenity includes free entrance or free pool benefits
        const hasFreeEntrance = resAmenities.some(ra => {
            const am = ra.amenity || {};
            const fullAm = (window.ALL_AMENITIES || []).find(a => String(a.id) === String(am.id || ra.amenity_id));
            return Boolean(am.free_entrance || am.benefits?.free_entrance || fullAm?.benefits?.free_entrance || fullAm?.free_entrance);
        });
        const hasFreePool = resAmenities.some(ra => {
            const am = ra.amenity || {};
            const fullAm = (window.ALL_AMENITIES || []).find(a => String(a.id) === String(am.id || ra.amenity_id));
            return Boolean(am.free_pool || am.benefits?.free_pool || fullAm?.benefits?.free_pool || fullAm?.free_pool);
        });

        if (checkInEntranceOption) {
            checkInEntranceOption.value = 'all_paid';
        }
        syncCheckInEntranceOptionUI();

        if (checkInPoolOption) {
            checkInPoolOption.value = 'no_pool';
        }
        if (checkInPrimaryGuestHasPool) {
            checkInPrimaryGuestHasPool.checked = false;
        }
        syncCheckInPoolOptionUI();

        // 4. Populate primary guest from booker info or existing primary guest
        let custFirst = '';
        let custMiddle = '';
        let custLast = '';
        let custAge = '';
        let custGender = '';
        let custNat = false;
        let custPhone = reservation?.phone || '';
        let custEmail = reservation?.email || '';
        let custPool = false;

        if (primaryGuestToUpdate && primaryGuestToUpdate.customer) {
            const c = primaryGuestToUpdate.customer;
            custFirst = c.first_name || '';
            custMiddle = c.middle_name || '';
            custLast = c.last_name || '';
            custAge = (c.age !== null && c.age !== undefined && c.age !== '') ? String(c.age) : '';
            custGender = c.gender || '';
            custNat = c.is_foreigner === 1 || c.is_foreigner === true;
            custPhone = c.phone || custPhone;
            custEmail = c.email || custEmail;
            custPool = !!primaryGuestToUpdate.has_pool_access;
        } else if (reservation?.booker_name) {
            const names = reservation.booker_name.trim().split(' ');
            custFirst = names[0] || '';
            custLast = names.slice(1).join(' ') || '';
        }

        const defaultAmId = resAmenities.length === 1
            ? String(resAmenities[0].amenity?.id || resAmenities[0].amenity_id || '')
            : '';

        checkInPrimaryGuest = {
            first_name: custFirst,
            middle_name: custMiddle,
            last_name: custLast,
            age: custAge,
            gender: custGender,
            is_foreigner: custNat,
            phone: custPhone,
            email: custEmail,
            has_pool_access: custPool,
            amenity_id: defaultAmId,
        };

        const mainAmenitySelect = document.getElementById('checkInMainAmenity');
        if (mainAmenitySelect) mainAmenitySelect.dataset.initialized = 'false';

        syncCheckInCompanionAmenityDropdowns();
        syncCheckInPrimaryGuestUI();

        const checkInAllowSms = document.getElementById('checkInAllowSms');
        if (checkInAllowSms) {
            checkInAllowSms.checked = reservation?.allow_sms !== false && reservation?.allow_sms !== 0 && reservation?.allow_sms !== '0';
        }
        const checkInAllowEmail = document.getElementById('checkInAllowEmail');
        if (checkInAllowEmail) {
            checkInAllowEmail.checked = reservation?.allow_email !== false && reservation?.allow_email !== 0 && reservation?.allow_email !== '0';
        }

        const guestModeWithPrimary = checkInForm.querySelector('input[name="check_in_guest_mode"][value="with_primary"]');
        if (guestModeWithPrimary) guestModeWithPrimary.checked = true;

        autoSyncCheckInPoolAccessPolicy();
        syncCheckInPoolOptionUI();
        syncCheckInPrimaryGuestUI();
        renderCheckInCompanions();
        renderCheckInModalCompanionPreview();
        switchCheckInTab('checkInAmenitiesTab');
        updateCheckInFeeSummary();
        clearCheckInMainGuestFieldErrors();

        if (checkInModal) {
            checkInModal.classList.add('is-open');
            checkInModal.classList.remove('hidden');
            checkInModal.setAttribute('aria-hidden', 'false');
        }
    };

    const closeCheckInModal = () => {
        pendingReservationId = null;
        checkInCompanions = [];
        bulkCompanionGroups = [];
        checkInReservationWasEdited = false;
        clearCheckInMainGuestFieldErrors();
        if (checkInModal) {
            checkInModal.classList.remove('is-open');
            checkInModal.classList.add('hidden');
            checkInModal.setAttribute('aria-hidden', 'true');
            window.dispatchEvent(new CustomEvent('modal:closed'));
        }
    };

    const parseReservationId = (text) => {
        if (!text || typeof text !== 'string') return null;
        try {
            const clean = text.trim();
            if (!clean) return null;

            // 1. Matches reservation_id=123 (query param or raw key=val)
            const matchParam = clean.match(/[?&]reservation_id=(\d+)/i) || clean.match(/^reservation_id=(\d+)$/i);
            if (matchParam && matchParam[1]) return matchParam[1];

            // 2. Matches URL path containing reservations/123 or check-ins/123
            const matchPath = clean.match(/\/(?:reservations|check-ins)\/(\d+)/i);
            if (matchPath && matchPath[1]) return matchPath[1];

            // 3. Matches JSON format: {"reservation_id": 123} or {"id": 123}
            if (clean.startsWith('{') && clean.endsWith('}')) {
                try {
                    const parsed = JSON.parse(clean);
                    const val = parsed.reservation_id || parsed.id || parsed.resId;
                    if (val && /^\d+$/.test(String(val))) return String(val);
                } catch (_) { }
            }

            // 4. Matches prefixes like #123, RES-123, REF-123, BOOKING-123
            const matchPrefix = clean.match(/^(?:#|res-|ref-|booking-)(\d+)$/i);
            if (matchPrefix && matchPrefix[1]) return matchPrefix[1];

            // 5. Standalone numeric string
            if (/^\d{1,8}$/.test(clean)) return clean;

            return null;
        } catch (error) {
            return null;
        }
    };

    const populateCameraOptions = (cameras) => {
        if (!qrCameraSelect) return;
        qrCameraSelect.innerHTML = cameras.map((camera) => `
            <option value="${camera.id}">${camera.label || camera.id}</option>
        `).join('');
    };

    const stopQrScanner = async () => {
        if (!html5QrCode || !qrScannerActive) return;
        try {
            await html5QrCode.stop();
        } catch (error) {
            console.warn('QR scanner stop error', error);
        }
        try {
            html5QrCode.clear();
        } catch (clearError) { /* element already cleared */ }
        qrScannerActive = false;
    };

    const closeScanModal = async () => {
        await stopQrScanner();
        if (scanQrModal) {
            scanQrModal.classList.remove('is-open');
            scanQrModal.setAttribute('aria-hidden', 'true');
            window.dispatchEvent(new CustomEvent('modal:closed'));
        }
    };

    const startQrScanner = async (cameraId) => {
        if (!qrScannerElement || !qrScannerStatus) return;

        if (!html5QrCode) {
            html5QrCode = new Html5Qrcode('qrScanner');
        }

        await stopQrScanner();

        await html5QrCode.start(
            cameraId,
            {
                fps: 10,
                // Adaptive QR box: a fixed 250x250 box throws "QR box size
                // provided is larger than the viewfinder size" whenever the
                // scanner container renders narrower than 250px (small
                // windows/narrow layouts), which kills the scanner entirely.
                qrbox: (viewfinderWidth, viewfinderHeight) => {
                    const minDimension = Math.min(viewfinderWidth, viewfinderHeight);
                    const side = Math.min(250, Math.max(100, Math.floor(minDimension * 0.75)));
                    return { width: side, height: side };
                },
                experimentalFeatures: { useBarCodeDetectorIfSupported: true },
            },
            async (decodedText) => {
                const reservationId = parseReservationId(decodedText);
                if (!reservationId) {
                    qrScannerStatus.textContent = 'QR scanned, but not a recognizable reservation code.';
                    return;
                }

                qrScannerStatus.textContent = `Found reservation ${reservationId}. Looking up...`;
                await stopQrScanner();

                try {
                    const response = await fetch(`/staff/check-ins/lookup?reservation_id=${encodeURIComponent(reservationId)}`, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    const body = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        qrScannerStatus.textContent = body.message || 'Reservation lookup failed.';
                        return;
                    }

                    if (body.reservation) {
                        reservationData[reservationId] = body.reservation;
                        await closeScanModal();

                        // Check if reservation is currently checked in or active (scanned twice)
                        const statusLower = (body.reservation.status || '').toLowerCase().trim();
                        const isCurrentlyCheckedIn = statusLower === 'checked in' || statusLower === 'active' || (body.reservation.check_in && !body.reservation.check_out && !statusLower.includes('cancel') && !statusLower.includes('no show'));

                        if (isCurrentlyCheckedIn) {
                            // Lead to staff checkins page and open the modal of that reservation
                            window.location.href = `/staff/check-ins?reservation_id=${encodeURIComponent(reservationId)}`;
                            return;
                        }

                        // Check schedule eligibility for online reservation check-in
                        const schedCheck = getReservationScheduleCheck(body.reservation);
                        if (!schedCheck.canCheckIn) {
                            qrScannerStatus.textContent = schedCheck.message;
                            if (typeof showToast === 'function') {
                                showToast(schedCheck.message, 'warning');
                            }
                            return;
                        }

                        // Otherwise proceed with normal check-in flow
                        openCheckInModal(reservationId);
                    } else {
                        qrScannerStatus.textContent = 'Reservation not found for scanned QR code.';
                    }
                } catch (lookupError) {
                    qrScannerStatus.textContent = 'Unable to fetch reservation details. Try again.';
                }
            },
            () => {
                // Per-frame "no QR detected" callback - intentionally silent
                // so the status message is not overwritten while scanning.
            }
        );

        qrScannerActive = true;
        qrScannerStatus.textContent = 'Scanning for QR code. Hold the QR in front of the camera.';
    };

    const openScanModal = async () => {
        if (!scanQrModal || !qrScannerElement || !qrScannerStatus) return;
        scanQrModal.classList.add('is-open');
        scanQrModal.setAttribute('aria-hidden', 'false');
        qrScannerStatus.textContent = 'Initializing camera...';

        if (!html5QrCode) {
            html5QrCode = new Html5Qrcode('qrScanner');
        }

        try {
            // getUserMedia (and therefore Html5Qrcode.getCameras) only exists
            // in secure contexts. Surface a clear message instead of a cryptic
            // failure when the app is served over plain HTTP.
            if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
                throw new Error('Camera access requires HTTPS or localhost. Open the app via http://localhost and allow camera permission.');
            }

            const cameras = await Html5Qrcode.getCameras();
            if (!cameras?.length) {
                throw new Error('No camera device found.');
            }

            populateCameraOptions(cameras);
            const preferredCamera = cameras.find((camera) => /back|rear|environment/i.test(camera.label));
            const externalCamera = cameras.find((camera) => !/front|integrated|face|webcam/i.test(camera.label));
            const cameraId = qrCameraSelect?.value || preferredCamera?.id || externalCamera?.id || cameras[0].id;
            if (qrCameraSelect) {
                qrCameraSelect.value = cameraId;
            }

            await startQrScanner(cameraId);
        } catch (error) {
            qrScannerStatus.textContent = `Camera error: ${error.message || 'Unable to access camera.'}`;
        }
    };

    // Both this script and its sibling page script can be loaded on the same
    // page (the check-ins page loads both), and both wire up the same
    // #scanQrBtn/#qrScanner elements. Two Html5Qrcode instances racing for
    // the same camera and container break scanning (duplicate video
    // elements, double lookups, stacked modals), so only the first
    // initializer may bind the QR controls. The claim is stored on the
    // element itself, so SPA navigations - which swap in a fresh DOM -
    // re-initialize correctly.
    if (scanQrBtn && scanQrBtn.dataset.qrScannerBound !== 'true') {
        scanQrBtn.dataset.qrScannerBound = 'true';

        qrCameraSelect?.addEventListener('change', async () => {
            const cameraId = qrCameraSelect.value;
            try {
                await startQrScanner(cameraId);
            } catch (error) {
                qrScannerStatus.textContent = `Camera error: ${error.message || 'Unable to start selected camera.'}`;
            }
        });

        scanQrBtn.addEventListener('click', () => {
            openScanModal();
        });

        document.querySelectorAll('[data-trigger-scan-qr]').forEach((btn) => {
            btn.addEventListener('click', () => {
                openScanModal();
            });
        });

        stopQrBtn?.addEventListener('click', async () => {
            await closeScanModal();
        });

        scanQrCloseButtons.forEach((button) => {
            button.addEventListener('click', async () => {
                await closeScanModal();
            });
        });
    }

    // Bind beforeunload once so SPA re-inits don't stack handlers
    if (!window.__staffReservationsUnloadBound) {
        window.__staffReservationsUnloadBound = true;
        window.addEventListener('beforeunload', async () => {
            await stopQrScanner();
        });
        // Stop the camera when the SPA router swaps away from this page.
        window.addEventListener('spa:leaving', async () => {
            await stopQrScanner();
        });
    }

    // Format reservation date to readable format (e.g. Sep 9, 2026)
    const formatDate = (dateStr) => {
        if (!dateStr) return 'N/A';
        const cleanStr = String(dateStr).trim();
        if (/^\d{4}-\d{2}-\d{2}$/.test(cleanStr)) {
            const [y, m, d] = cleanStr.split('-').map(Number);
            const dt = new Date(y, m - 1, d);
            return dt.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
        }
        const date = new Date(cleanStr);
        if (isNaN(date.getTime())) return cleanStr.replace(/T.*$/, '').replace(/Z$/, '');
        return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
    };

    const openModal = (reservationId) => {
        const id = typeof reservationId === 'object' && reservationId !== null ? reservationId.id : reservationId;
        const reservation = reservationData?.[id] ?? (typeof reservationId === 'object' ? reservationId : null);
        if (!reservation) {
            modalBody.innerHTML = '<p class="guest-empty">No reservation details available.</p>';
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            return;
        }

        // Store current reservation ID for edit functionality
        currentModalReservationId = id;

        const resvModalTitle = document.getElementById('reservationModalTitle');
        if (resvModalTitle) {
            resvModalTitle.textContent = 'Reservation Details';
        }
        const resvModalIdBadge = document.getElementById('reservationModalIdBadge');
        if (resvModalIdBadge) {
            resvModalIdBadge.textContent = `#${formatReservationId(reservation.id)}`;
        }

        // Ensure modal body is visible and edit form is hidden
        modalBody.hidden = false;
        const editForm = document.getElementById('reservationModalEditForm');
        if (editForm) {
            editForm.hidden = true;
        }

        const formatStayDate = (sDate, eDate, totalDays, startSlot, endSlot) => {
            if (!sDate) return 'N/A';
            const sFormatted = formatDate(sDate);
            const sSlotDisplay = (startSlot || 'Daytime') === 'Nighttime' ? 'Overnight' : (startSlot || 'Daytime');
            const eSlotDisplay = (endSlot || startSlot || 'Daytime') === 'Nighttime' ? 'Overnight' : (endSlot || startSlot || 'Daytime');
            const sDateOnly = String(sDate).split('T')[0].split(' ')[0];
            const eDateOnly = eDate ? String(eDate).split('T')[0].split(' ')[0] : '';

            if (eDateOnly && eDateOnly !== sDateOnly) {
                const eFormatted = formatDate(eDate);
                const diffDays = Math.round((new Date(`${eDateOnly}T00:00:00`) - new Date(`${sDateOnly}T00:00:00`)) / 86400000) + 1;
                const daysCount = Math.max(parseInt(totalDays, 10) || 1, isNaN(diffDays) ? 1 : diffDays);
                if (eFormatted && eFormatted !== sFormatted) {
                    return `${sFormatted} (${sSlotDisplay}) – ${eFormatted} (${eSlotDisplay}) (${daysCount} Days Stay)`;
                }
            }
            return `${sFormatted} (${sSlotDisplay})`;
        };

        const formatExpectedCheckout = (res) => {
            if (!res) return { date: 'N/A', session: 'Daytime', time: '', fullText: 'N/A' };

            let session = res.end_slot || res.start_slot;
            if (!session && res.reservation_amenities && res.reservation_amenities.length > 0) {
                const lastAmenity = res.reservation_amenities[res.reservation_amenities.length - 1];
                session = lastAmenity.end_slot || (lastAmenity.pricing_type && lastAmenity.pricing_type.toLowerCase().includes('night') ? 'Nighttime' : 'Daytime');
            }
            session = session ? (session.toLowerCase().includes('night') ? 'Nighttime' : 'Daytime') : 'Daytime';

            let rawDate = res.end_date || res.reservation_date;
            let formattedDate = 'N/A';
            let formattedTime = session === 'Nighttime' ? '8:00 AM' : '5:00 PM';

            if (res.checkout_at) {
                const dt = new Date(res.checkout_at);
                if (!isNaN(dt.getTime())) {
                    formattedDate = dt.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
                    formattedTime = dt.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
                }
            }

            if (formattedDate === 'N/A' && rawDate) {
                const [y, m, d] = rawDate.split('-').map(Number);
                const dt = new Date(y, m - 1, d);
                if (session === 'Nighttime') {
                    dt.setDate(dt.getDate() + 1);
                }
                formattedDate = dt.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
            }

            return {
                date: formattedDate,
                session: session === 'Nighttime' ? 'Overnight' : 'Daytime',
                time: formattedTime,
                fullText: `${formattedDate} · ${session === 'Nighttime' ? '8:00 AM (Next Morning)' : '5:00 PM (Daytime)'}`
            };
        };

        const rawGuests = reservation.reservation_guests || reservation.reservationGuests || reservation.guests || [];
        const rawAmenities = reservation.reservation_amenities || reservation.reservationAmenities || reservation.amenities || [];

        const printReservationReceipt = (res) => {
            if (!res) return;
            const printWindow = window.open('', '_blank', 'width=800,height=900');
            if (!printWindow) {
                window.print();
                return;
            }

            const totalAmount = Number(res.total_amount || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const amountPaid = Number(res.amount_paid || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const balance = Number(res.remaining_balance || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            const rAmenities = res.reservation_amenities || res.reservationAmenities || res.amenities || [];
            const amenitiesTableHtml = rAmenities.map((a) => {
                const name = a.amenity?.amenities_name || a.amenity_name || a.amenities_name || a.name || 'Amenity';
                const price = Number(a.price_at_booking || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                const slot = a.start_slot || res.start_slot || 'Daytime';
                return `<tr><td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; font-weight: 500;">${escapeHtml(name)} <span style="font-size: 11px; color: #6b7280;">(${escapeHtml(slot)})</span></td><td style="text-align: right; padding: 10px 0; border-bottom: 1px solid #e5e7eb; font-weight: 600;">₱${price}</td></tr>`;
            }).join('') || '<tr><td colspan="2" style="padding: 10px 0; color: #6b7280;">No amenities listed</td></tr>';

            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Reservation Receipt #${formatReservationId(res.id)} - Hinaguan Nature Park</title>
                    <style>
                        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 40px; color: #1c2b22; background: #fff; }
                        .receipt { max-width: 620px; margin: 0 auto; border: 1px solid #e5e7eb; padding: 32px; border-radius: 16px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
                        .header { text-align: center; border-bottom: 2px dashed #1c5c3c; padding-bottom: 20px; margin-bottom: 24px; }
                        .header h1 { margin: 0; color: #1c5c3c; font-size: 24px; font-weight: 800; letter-spacing: 0.05em; }
                        .header p { margin: 4px 0 0; color: #6b7280; font-size: 13px; }
                        .badge { display: inline-block; padding: 4px 12px; border-radius: 9999px; font-size: 12px; font-weight: 700; margin-top: 10px; background: rgba(28,92,60,0.1); color: #1c5c3c; }
                        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 24px; font-size: 13px; background: #f9fafb; padding: 16px; border-radius: 12px; }
                        .label { color: #6b7280; font-size: 11px; text-transform: uppercase; font-weight: bold; letter-spacing: 0.04em; }
                        .val { font-weight: 600; color: #111827; margin-top: 2px; font-size: 13px; }
                        .table-wrap { width: 100%; border-collapse: collapse; margin: 20px 0; font-size: 13px; }
                        .summary { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px; padding: 18px; margin-top: 20px; }
                        .summary-row { display: flex; justify-content: space-between; padding: 5px 0; font-size: 13px; color: #374151; }
                        .summary-row.total { font-weight: 800; font-size: 16px; border-top: 1px solid #86efac; padding-top: 10px; margin-top: 8px; color: #166534; }
                        .footer { text-align: center; margin-top: 32px; font-size: 11px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 18px; }
                        @media print { body { margin: 0; } .receipt { border: none; box-shadow: none; padding: 0; } }
                    </style>
                </head>
                <body>
                    <div class="receipt">
                        <div class="header">
                            <h1>HINAGUAN NATURE PARK</h1>
                            <p>Riverside Eco-Park & Sanctuary · Official Receipt</p>
                            <span class="badge">RESERVATION #${formatReservationId(res.id)}</span>
                        </div>
                        <div class="details-grid">
                            <div><div class="label">Booker Name</div><div class="val">${escapeHtml(res.booker_name || 'N/A')}</div></div>
                            <div><div class="label">Status</div><div class="val">${escapeHtml(res.status)}</div></div>
                            <div><div class="label">Contact Phone</div><div class="val">${escapeHtml(res.phone || 'N/A')}</div></div>
                            <div><div class="label">Contact Email</div><div class="val">${escapeHtml(res.email || 'N/A')}</div></div>
                            <div><div class="label">Check-In Date</div><div class="val">${escapeHtml(formatDate(res.reservation_date))} (${escapeHtml((res.start_slot || 'Daytime').toLowerCase().includes('night') ? 'Overnight' : (res.start_slot || 'Daytime'))})</div></div>
                            <div><div class="label">Number of Guests</div><div class="val">${escapeHtml(res.number_of_guests || 1)} Guests</div></div>
                        </div>
                        <table class="table-wrap">
                            <thead><tr style="text-align: left; border-bottom: 2px solid #e5e7eb;"><th style="padding-bottom: 8px; color: #4b5563;">Reserved Amenities</th><th style="text-align: right; padding-bottom: 8px; color: #4b5563;">Amount</th></tr></thead>
                            <tbody>${amenitiesTableHtml}</tbody>
                        </table>
                        <div class="summary">
                            <div class="summary-row"><span>Total Booking Cost:</span><span>₱${totalAmount}</span></div>
                            <div class="summary-row" style="color: #166534; font-weight: 600;"><span>Amount Paid:</span><span>₱${amountPaid}</span></div>
                            <div class="summary-row total"><span>Remaining Balance:</span><span>₱${balance}</span></div>
                        </div>
                        <div class="footer">
                            <p>Thank you for choosing Hinaguan Nature Park!</p>
                            <p>For any inquiries, please contact our support desk.</p>
                        </div>
                    </div>
                    <script>
                        window.onload = function() { window.print(); }
                    </script>
                </body>
                </html>
            `);
            printWindow.document.close();
        };

        const expectedCheckout = formatExpectedCheckout(reservation);

        const now = new Date();
        const localYear = now.getFullYear();
        const localMonth = String(now.getMonth() + 1).padStart(2, '0');
        const localDay = String(now.getDate()).padStart(2, '0');
        const todayStr = `${localYear}-${localMonth}-${localDay}`;

        let resDateStr = '';
        const rawResDate = reservation.reservation_date || (reservation.reservation_amenities?.[0]?.start_date);
        if (rawResDate) {
            const s = String(rawResDate).trim();
            if (/^\d{4}-\d{2}-\d{2}/.test(s)) {
                resDateStr = s.substring(0, 10);
            } else {
                const dt = new Date(s);
                if (!isNaN(dt.getTime())) {
                    const y = dt.getFullYear();
                    const m = String(dt.getMonth() + 1).padStart(2, '0');
                    const d = String(dt.getDate()).padStart(2, '0');
                    resDateStr = `${y}-${m}-${d}`;
                }
            }
        }

        const statusLower = String(reservation.status || '').toLowerCase();
        const isPendingOrConfirmed = ['pending', 'confirmed'].includes(statusLower);
        const isPastArrival = resDateStr && resDateStr < todayStr && isPendingOrConfirmed;

        // No-Show is enabled ONLY if the scheduled reservation date is in the past (< todayStr),
        // or if today, after expected checkout time has passed
        let isPastReservationDate = Boolean(resDateStr && resDateStr < todayStr);
        if (resDateStr && resDateStr === todayStr) {
            if (reservation.checkout_at) {
                const coDate = new Date(reservation.checkout_at);
                if (!isNaN(coDate.getTime()) && now >= coDate) {
                    isPastReservationDate = true;
                }
            } else {
                const slot = String(reservation.start_slot || '').toLowerCase();
                if (!slot.includes('night')) {
                    const endOfDaytime = new Date(localYear, now.getMonth(), now.getDate(), 17, 0, 0);
                    if (now >= endOfDaytime) {
                        isPastReservationDate = true;
                    }
                }
            }
        }

        const scheduleCheck = getReservationScheduleCheck(reservation);

        let overdueBannerHtml = '';
        if (isPastArrival) {
            const rDate = new Date(resDateStr);
            const tDate = new Date(todayStr);
            const daysOverdue = Math.max(1, Math.round((tDate - rDate) / (1000 * 60 * 60 * 24)));
            overdueBannerHtml = `
                <div class="mb-4 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center gap-2.5">
                    <svg class="w-4 h-4 shrink-0 text-rose-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                    </svg>
                    <div>
                        <strong>Arrival Reminder:</strong> Scheduled arrival was <strong>${escapeHtml(formatStayDate(reservation.reservation_date, reservation.end_date, reservation.total_days, reservation.start_slot, reservation.end_slot))}</strong> (${daysOverdue} ${daysOverdue === 1 ? 'day' : 'days'} ago). The guest has not yet checked in.
                    </div>
                </div>
            `;
        }

        let scheduleBannerHtml = '';
        if (isPendingOrConfirmed && !isPastArrival && !scheduleCheck.canCheckIn) {
            scheduleBannerHtml = `
                <div class="mb-4 p-3.5 rounded-xl bg-amber-50/90 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/40 text-amber-900 dark:text-amber-200 text-xs font-medium flex items-center gap-2.5">
                    <i class="bi bi-clock-history text-amber-600 dark:text-amber-400 text-base shrink-0"></i>
                    <div>
                        <strong>Upcoming Schedule:</strong> This booking is scheduled for <strong>${escapeHtml(formatStayDate(reservation.reservation_date, reservation.end_date, reservation.total_days, reservation.start_slot, reservation.end_slot))}</strong>. Check-in opens 1 hour before scheduled time (<strong>${escapeHtml(scheduleCheck.formattedEarliest)}</strong>).
                    </div>
                </div>
            `;
        }

        const sSlot = reservation.start_slot || 'Daytime';
        const eSlot = reservation.end_slot || reservation.start_slot || 'Daytime';
        const canReschedule = isPendingOrConfirmed;
        const activeResched = reservation.active_reschedule_request;
        const hasSubmittedRequest = !!(activeResched && activeResched.is_submitted);
        const hasActiveLink = !!(activeResched && activeResched.url && !activeResched.is_submitted);
        const isNight = sSlot.toLowerCase().includes('night');
        const slotPill = isNight
            ? `<span class="inline-flex items-center gap-1 rounded-full bg-indigo-600 text-white px-2.5 py-0.5 text-[11px] font-semibold"><svg class="w-3 h-3 text-indigo-100" fill="currentColor" viewBox="0 0 20 20"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"/></svg> Overnight</span>`
            : `<span class="inline-flex items-center gap-1 rounded-full bg-amber-500 text-white px-2.5 py-0.5 text-[11px] font-semibold"><svg class="w-3 h-3 text-amber-100" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z" clip-rule="evenodd"/></svg> Daytime</span>`;

        const totalAmountNum = Number(reservation.total_amount || 0);
        const amountPaidNum = Number(reservation.amount_paid || 0);
        const balanceNum = Number(reservation.remaining_balance || 0);
        const isFullyPaid = balanceNum <= 0 && totalAmountNum > 0;
        const isPartial = amountPaidNum > 0 && balanceNum > 0;

        let paymentStatusBadgeClass = 'bg-[#fef3c7] text-[#92400e] border-[#fde68a]';
        let paymentStatusLabel = reservation.payment_status || (isFullyPaid ? 'Paid in Full' : (isPartial ? 'Partially Paid' : 'Payment Pending'));

        if (isFullyPaid) {
            paymentStatusBadgeClass = 'bg-[#dcfce7] text-[#166534] border-[#bbf7d0]';
        } else if (isPartial) {
            paymentStatusBadgeClass = 'bg-[#fef3c7] text-[#92400e] border-[#fde68a]';
        } else {
            paymentStatusBadgeClass = 'bg-[#ffe4e6] text-[#9f1239] border-[#fecdd3]';
        }

        const formattedTotal = totalAmountNum.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const formattedPaid = amountPaidNum.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const formattedBalance = balanceNum.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        // Update Top Header Status Badge
        const modalStatus = document.getElementById('reservationModalStatus');
        if (modalStatus) {
            const statusText = reservation.status || 'Pending';
            modalStatus.innerHTML = `
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>${escapeHtml(statusText)}</span>
            `;
            const sLower = statusText.toLowerCase();
            if (sLower === 'confirmed' || sLower === 'checked in' || sLower === 'pending') {
                modalStatus.className = 'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold bg-[#e8f5e9] text-[#1b4332] border border-[#c8e6c9]/60 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/40';
            } else if (sLower === 'cancelled' || sLower === 'rejected') {
                modalStatus.className = 'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/40';
            } else if (sLower === 'no show' || sLower === 'noshow' || sLower === 'no-show') {
                modalStatus.className = 'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold bg-purple-50 text-purple-800 border border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800/40';
            } else {
                modalStatus.className = 'inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold bg-gray-100 text-gray-800 border border-gray-200 dark:bg-white/10 dark:text-gray-300 dark:border-white/10';
            }
        }

        // Generate Amenities items HTML if present
        const isPendingReservation = (reservation.status || '').toLowerCase() === 'pending';
        const amenitiesCardsHtml = rawAmenities.map((amenity) => {
            const name = amenity.amenity?.amenities_name || amenity.amenity_name || amenity.amenities_name || amenity.name || 'Amenity';
            const aSDate = amenity.start_date || reservation.reservation_date;
            const aEDate = amenity.end_date || reservation.end_date || aSDate;
            const aSSlot = amenity.start_slot || reservation.start_slot || 'Daytime';
            const aESlot = amenity.end_slot || reservation.end_slot || aSSlot;
            const aHasRange = aSDate && aEDate && aSDate !== aEDate;
            let pricingType = amenity.pricing_type || (aHasRange ? `Continuous Stay (${reservation.total_days || 1}D)` : aSSlot);
            if (typeof pricingType === 'string' && pricingType.toLowerCase().includes('nighttime')) {
                pricingType = pricingType.replace(/nighttime/gi, 'Overnight');
            }

            return `
                <div class="flex items-center justify-between p-2.5 rounded-xl border border-gray-100 dark:border-white/10 bg-white dark:bg-white/5 text-xs">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-7 h-7 rounded-lg bg-[#e8f5e9] text-[#1b4332] dark:bg-emerald-950/60 dark:text-emerald-300 flex items-center justify-center text-xs font-bold shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        </div>
                        <div class="min-w-0">
                            <span class="font-bold text-gray-900 dark:text-white truncate">${escapeHtml(name)}</span>
                            <span class="text-gray-400 ml-1.5 font-normal">(${escapeHtml(pricingType)})</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5 shrink-0 ml-2">
                        <div class="font-bold text-gray-900 dark:text-white font-mono">
                            ₱${Number(amenity.price_at_booking || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                        </div>
                        ${isPendingReservation ? `
                            <button type="button" class="change-amenity-trigger-btn inline-flex items-center gap-1 rounded-lg border border-hp-green/30 bg-hp-green/10 hover:bg-hp-green hover:text-white text-hp-green dark:text-emerald-300 dark:border-emerald-700/50 dark:hover:bg-emerald-600 px-2.5 py-1 text-[0.7rem] font-bold transition-all cursor-pointer shrink-0 shadow-2xs active:scale-95" data-ra-id="${amenity.id}" data-res-id="${reservation.id}" data-amenity-name="${escapeHtml(name)}" title="Change this amenity to another available unit of the same category and price">
                                <i class="bi bi-arrow-left-right text-[0.65rem]"></i>
                                <span>Change</span>
                            </button>
                        ` : ''}
                    </div>
                </div>
            `;
        }).join('');

        // Construct the 100% pixel-accurate modal matching screenshot
        modalBody.innerHTML = `
            <div class="space-y-4">
                ${overdueBannerHtml}
                ${scheduleBannerHtml}

                <!-- Main White Spacious Content Card -->
                <div class="rounded-2xl border border-gray-100 dark:border-white/10 bg-white dark:bg-[#1c221e] p-5 sm:p-6">
                    
                    <!-- Row 1: Reservation ID & Booker -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-4 gap-x-8">
                        <div>
                            <div class="text-xs font-medium text-gray-400 dark:text-gray-400">Reservation ID</div>
                            <div class="text-base font-bold text-[#1b4332] dark:text-emerald-400 font-mono mt-0.5">#${formatReservationId(reservation.id)}</div>
                        </div>
                        <div>
                            <div class="text-xs font-medium text-gray-400 dark:text-gray-400">Booker</div>
                            <div class="flex items-center gap-1.5 text-sm font-bold text-gray-900 dark:text-white mt-0.5">
                                <svg class="w-4 h-4 text-[#1b4332] dark:text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                <span class="truncate">${escapeHtml(reservation.booker_name || 'Unnamed Booker')}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Row 2: Contact & Reservation Stay -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-4 gap-x-8 mt-4">
                        <div>
                            <div class="text-xs font-medium text-gray-400 dark:text-gray-400 mb-1">Contact</div>
                            <div class="flex items-center gap-2 text-xs font-semibold text-gray-800 dark:text-gray-200">
                                <svg class="w-3.5 h-3.5 text-[#1b4332] dark:text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                <span>${escapeHtml(formatPhilippinePhone(reservation.phone) || 'No phone')}</span>
                            </div>
                            <div class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300 mt-1">
                                <svg class="w-3.5 h-3.5 text-[#1b4332] dark:text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                <span class="truncate">${escapeHtml(reservation.email || 'No email')}</span>
                            </div>
                            <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                                <span class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[0.67rem] font-semibold ${(reservation.allow_sms !== false && reservation.allow_sms !== 0 && reservation.allow_sms !== '0') ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-800/40' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-200/60 dark:border-amber-800/40'}" title="${(reservation.allow_sms !== false && reservation.allow_sms !== 0 && reservation.allow_sms !== '0') ? 'Guest receives SMS alerts & notices' : 'Guest opted out of SMS for privacy'}">
                                    <i class="bi ${(reservation.allow_sms !== false && reservation.allow_sms !== 0 && reservation.allow_sms !== '0') ? 'bi-chat-dots-fill' : 'bi-bell-slash-fill'}"></i>
                                    <span>SMS: ${(reservation.allow_sms !== false && reservation.allow_sms !== 0 && reservation.allow_sms !== '0') ? 'Allowed' : 'Opted Out'}</span>
                                </span>
                                <span class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[0.67rem] font-semibold ${(reservation.allow_email !== false && reservation.allow_email !== 0 && reservation.allow_email !== '0') ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-800/40' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-200/60 dark:border-amber-800/40'}" title="${(reservation.allow_email !== false && reservation.allow_email !== 0 && reservation.allow_email !== '0') ? 'Guest receives email receipts & updates' : 'Guest opted out of email receipts for privacy'}">
                                    <i class="bi ${(reservation.allow_email !== false && reservation.allow_email !== 0 && reservation.allow_email !== '0') ? 'bi-envelope-check-fill' : 'bi-envelope-slash-fill'}"></i>
                                    <span>Email: ${(reservation.allow_email !== false && reservation.allow_email !== 0 && reservation.allow_email !== '0') ? 'Allowed' : 'Opted Out'}</span>
                                </span>
                            </div>
                        </div>
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="text-xs font-medium text-gray-400 dark:text-gray-400">Reservation Stay</span>
                                ${canReschedule ? `
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        ${hasSubmittedRequest ? `
                                            <button type="button" class="view-submitted-resched-trigger inline-flex items-center gap-1.5 rounded-lg border border-amber-600/60 bg-amber-500/15 px-2.5 py-1 text-[0.7rem] font-bold text-amber-900 dark:text-amber-200 hover:bg-amber-600 hover:text-white transition-all cursor-pointer shrink-0 shadow-2xs active:scale-95" data-request-id="${activeResched.id}" data-request-type="${activeResched.request_type}" title="Active ${activeResched.request_type === 'refund' ? '50% refund' : 'reschedule'} request submitted by guest (awaiting staff confirmation). Click to review.">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                <i class="bi ${activeResched.request_type === 'refund' ? 'bi-cash-coin' : 'bi-calendar-check'} text-[0.7rem]"></i>
                                                <span>${activeResched.request_type === 'refund' ? 'Active Refund Request' : 'Active Resched Request'}</span>
                                            </button>
                                        ` : hasActiveLink ? `
                                            <button type="button" id="detailRequestReschedBtn" data-reservation-id="${reservation.id}" class="inline-flex items-center gap-1 rounded-lg border border-amber-600 bg-amber-500/15 px-2.5 py-1 text-[0.7rem] font-bold text-amber-900 dark:text-amber-200 hover:bg-amber-600 hover:text-white transition-all cursor-pointer shrink-0 shadow-2xs active:scale-95" title="Active reschedule link exists. Click to send link again via SMS">
                                                <i class="bi bi-arrow-repeat text-[0.7rem]"></i>
                                                <span>Send Link Again</span>
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse ml-0.5"></span>
                                            </button>
                                        ` : `
                                            <button type="button" id="detailRequestReschedBtn" data-reservation-id="${reservation.id}" class="inline-flex items-center gap-1 rounded-lg border border-amber-500/40 bg-amber-500/10 px-2.5 py-1 text-[0.7rem] font-bold text-amber-800 dark:text-amber-300 hover:bg-amber-500 hover:text-white transition-colors cursor-pointer shrink-0 shadow-2xs" title="Send guest temporary single-use reschedule link via SMS">
                                                <i class="bi bi-chat-left-dots-fill text-[0.65rem]"></i>
                                                <span>Request Resched</span>
                                            </button>
                                        `}
                                        <button type="button" id="detailRescheduleBtn" data-reservation-id="${reservation.id}" class="inline-flex items-center gap-1 rounded-lg border border-hp-green/30 bg-hp-green/10 px-2.5 py-1 text-[0.7rem] font-bold text-hp-green hover:bg-hp-green hover:text-white transition-colors cursor-pointer shrink-0 shadow-2xs" title="Reschedule stay dates or sessions">
                                            <span>Reschedule</span>
                                        </button>
                                    </div>
                                ` : ''}
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-gray-800 dark:text-gray-200 mt-0.5">
                                <svg class="w-4 h-4 text-[#1b4332] dark:text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                <span>${escapeHtml(formatStayDate(reservation.reservation_date, reservation.end_date, reservation.total_days, sSlot, eSlot))}</span>
                                ${slotPill}
                            </div>
                            ${hasSubmittedRequest ? `
                                <div class="mt-2.5 p-3 rounded-xl bg-amber-50/90 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-700/60 text-xs shadow-2xs">
                                    <div class="flex items-center justify-between gap-2 mb-1.5 flex-wrap">
                                        <div class="flex items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-600 text-white uppercase tracking-wider shadow-2xs">
                                                <i class="bi bi-clock-history"></i> Request Under Review
                                            </span>
                                            <span class="font-bold text-amber-950 dark:text-amber-200">
                                                ${activeResched.request_type === 'refund' ? '50% Downpayment Refund Requested' : 'Stay Reschedule Requested'}
                                            </span>
                                        </div>
                                        <button type="button" class="view-submitted-resched-trigger inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-600 hover:bg-amber-700 active:scale-95 text-white transition-all shadow-2xs cursor-pointer" data-request-id="${activeResched.id}" data-request-type="${activeResched.request_type}" title="Review this request in the Reschedule Requests list">
                                            <i class="bi bi-eye"></i> Review Request
                                        </button>
                                    </div>
                                    <div class="text-[11px] text-amber-900/90 dark:text-amber-200 space-y-0.5">
                                        <div>
                                            ${activeResched.request_type === 'refund'
                    ? `Guest requested a 50% refund of <strong>₱${Number(activeResched.refund_amount || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })}</strong> via <strong>${escapeHtml(activeResched.ewallet_provider || 'GCash')} (${escapeHtml(activeResched.ewallet_account_number || '')})</strong>.`
                    : `Guest submitted requested new date: <strong>${escapeHtml(activeResched.requested_date_formatted || activeResched.requested_date || '')}</strong>.`
                }
                                        </div>
                                        <div class="text-amber-800 dark:text-amber-300 font-semibold pt-0.5 flex items-center gap-1">
                                            <i class="bi bi-shield-lock"></i>
                                            <span>Sending another reschedule link is <strong>disabled</strong> while this request is awaiting staff confirmation.</span>
                                        </div>
                                    </div>
                                </div>
                            ` : hasActiveLink ? `
                                <div class="mt-2.5 p-2.5 rounded-xl bg-amber-50/90 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-700/60 text-xs">
                                    <div class="flex items-center justify-between gap-2 mb-1.5 flex-wrap">
                                        <div class="flex items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-600 text-white uppercase tracking-wider shadow-2xs">
                                                <i class="bi bi-link-45deg"></i> Link Still Active
                                            </span>
                                            <span class="text-[11px] font-semibold text-amber-900 dark:text-amber-200">${escapeHtml(activeResched.expires_human ? 'Expires ' + activeResched.expires_human : (activeResched.expires_at_formatted ? 'Valid until ' + activeResched.expires_at_formatted : 'Active'))}</span>
                                        </div>
                                        <button type="button" class="open-resend-link-btn text-[11px] font-bold text-amber-700 hover:text-amber-900 dark:text-amber-300 dark:hover:text-amber-100 hover:underline flex items-center gap-1 cursor-pointer" data-reservation-id="${reservation.id}" title="Send the active link again via SMS">
                                            <i class="bi bi-send text-[10px]"></i> Send Link Again
                                        </button>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <input type="text" readonly value="${escapeHtml(activeResched.url)}" class="w-full px-2.5 py-1 text-[11px] font-mono font-medium rounded-lg border border-amber-200 dark:border-amber-800/60 bg-white dark:bg-[#151a17] text-slate-800 dark:text-slate-100 select-all focus:outline-none truncate" />
                                        <button type="button" class="copy-resched-link-btn px-2.5 py-1 text-[11px] font-bold bg-amber-600 hover:bg-amber-700 active:scale-95 text-white rounded-lg cursor-pointer transition-all flex items-center gap-1 shrink-0 shadow-2xs" data-copy-url="${escapeHtml(activeResched.url)}" title="Copy active reschedule link">
                                            <i class="bi bi-clipboard"></i>
                                            <span>Copy</span>
                                        </button>
                                    </div>
                                </div>
                            ` : ''}
                        </div>
                    </div>

                    <!-- Divider Line -->
                    <div class="border-t border-gray-100 dark:border-white/10 my-4"></div>

                    <!-- Row 3: Expected Check-out & Guests -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-4 gap-x-8">
                        <div>
                            <div class="text-xs font-medium text-gray-400 dark:text-gray-400 mb-1">Expected Check-out</div>
                            <div class="flex items-center gap-2 text-xs font-bold text-[#1b4332] dark:text-emerald-400">
                                <svg class="w-4 h-4 text-[#1b4332] dark:text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                <span>${escapeHtml(expectedCheckout.fullText)}</span>
                            </div>
                        </div>
                        <div>
                            <div class="text-xs font-medium text-gray-400 dark:text-gray-400 mb-1">Expected Guests</div>
                            <div class="flex items-center gap-2 text-xs font-bold text-gray-900 dark:text-white">
                                <svg class="w-4 h-4 text-[#1b4332] dark:text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span>${escapeHtml(reservation.number_of_guests || 1)} Expected Guest${(reservation.number_of_guests > 1) ? 's' : ''}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Divider Line -->
                    <div class="border-t border-gray-100 dark:border-white/10 my-4"></div>

                    <!-- Row 4: Clean & Redesigned Payment Section -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-4 gap-x-8">
                        <div>
                            <div class="text-xs font-medium text-gray-400 dark:text-gray-400 mb-1">Payment</div>
                            <div class="flex items-center gap-2 text-xs">
                                <svg class="w-4 h-4 text-[#1b4332] dark:text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5">
                                    <span class="font-bold text-gray-900 dark:text-white">₱${formattedPaid} <span class="font-normal text-gray-400 text-[11px]">· Paid</span></span>
                                    <span class="font-bold ${balanceNum > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-emerald-700 dark:text-emerald-400'}">₱${formattedBalance} <span class="font-normal text-gray-400 text-[11px]">· Balance</span></span>
                                </div>
                            </div>
                            <div class="text-[11px] text-gray-400 font-medium mt-1 ml-6">Total: ₱${formattedTotal}</div>
                        </div>
                        <div>
                            <div class="text-xs font-medium text-gray-400 dark:text-gray-400 mb-1">Payment Status</div>
                            <div class="flex items-center gap-2 mt-0.5">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold border ${paymentStatusBadgeClass}">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    <span>${escapeHtml(paymentStatusLabel)}</span>
                                </span>
                                ${reservation.payment_method ? `<span class="text-[11px] text-gray-400 font-mono uppercase">(${escapeHtml(reservation.payment_method)})</span>` : ''}
                            </div>
                        </div>
                    </div>

                    <!-- Row 5: Guests on this Reservation Sub-Card -->
                    <div class="mt-5 rounded-xl border border-gray-100 dark:border-white/10 bg-gray-50/50 dark:bg-white/5 p-4">
                        <div class="text-xs font-bold text-gray-800 dark:text-gray-200 mb-3">Guests on this Reservation</div>
                        
                        <div class="flex items-center justify-between p-3 rounded-xl border border-gray-100 dark:border-white/10 bg-white dark:bg-white/5 shadow-2xs">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-8 h-8 rounded-full bg-[#e8f5e9] text-[#1b4332] dark:bg-emerald-950/60 dark:text-emerald-300 flex items-center justify-center font-bold text-xs shrink-0">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-[10px] uppercase font-semibold text-gray-400 tracking-wider">Primary Guest</div>
                                    <div class="text-xs font-bold text-gray-900 dark:text-white truncate">${escapeHtml(reservation.booker_name || 'Booker')} <span class="font-normal text-gray-500 text-[11px]">Booker</span></div>
                                    <div class="text-[11px] text-gray-500 truncate">${escapeHtml(reservation.email || 'No email')}</div>
                                </div>
                            </div>
                            <div class="shrink-0 ml-2">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#e8f5e9] text-[#1b4332] border border-[#c8e6c9] dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800">Primary</span>
                            </div>
                        </div>

                        ${rawGuests.filter(g => !g.is_primary_guest).map(g => {
                    const gName = [g.customer?.first_name, g.customer?.last_name].filter(Boolean).join(' ').trim() || 'Companion Guest';
                    const gEmail = g.customer?.email || 'No email';
                    return `
                                <div class="flex items-center justify-between p-3 rounded-xl border border-gray-100 dark:border-white/10 bg-white dark:bg-white/5 shadow-2xs mt-2">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-8 h-8 rounded-full bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300 flex items-center justify-center text-xs font-bold shrink-0">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-[10px] uppercase font-semibold text-gray-400 tracking-wider">Companion</div>
                                            <div class="text-xs font-bold text-gray-900 dark:text-white truncate">${escapeHtml(gName)}</div>
                                            <div class="text-[11px] text-gray-500 truncate">${escapeHtml(gEmail)}</div>
                                        </div>
                                    </div>
                                    <div class="shrink-0 ml-2">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-gray-100 text-gray-600 border border-gray-200 dark:bg-white/10 dark:text-gray-300 dark:border-white/10">Guest</span>
                                    </div>
                                </div>
                            `;
                }).join('')}
                    </div>

                    ${rawAmenities.length > 0 ? `
                        <!-- Reserved Amenities List -->
                        <div class="mt-4 pt-3 border-t border-gray-100 dark:border-white/10">
                            <div class="text-xs font-bold text-gray-800 dark:text-gray-200 mb-2.5 flex items-center justify-between">
                                <span>Reserved Amenities</span>
                                <span class="text-[11px] text-[#1b4332] dark:text-emerald-300 font-semibold">${rawAmenities.length} unit${rawAmenities.length !== 1 ? 's' : ''}</span>
                            </div>
                            <div class="grid gap-2">
                                ${amenitiesCardsHtml}
                            </div>
                        </div>
                    ` : ''}

                </div>
            </div>
        `;

        // Populate sticky action footer with Left Status actions (Cancelled / No-Show / Reopen) and Right Action buttons
        const resFooter = document.getElementById('reservationModalFooter');
        if (resFooter) {
            const currentStatus = String(reservation.status || '').trim();
            const statusLower = currentStatus.toLowerCase();
            const isPendingOrConfirmed = ['pending', 'confirmed'].includes(statusLower);
            const isCancelled = statusLower === 'cancelled';
            const isNoShow = ['no show', 'noshow', 'no-show'].includes(statusLower);
            const isCheckedIn = statusLower === 'checked in';
            const isCheckedOut = statusLower === 'checked out';

            // Left side HTML: Status management (Cancelled / No-Show / Reopen)
            let leftActionsHtml = '';
            if (isPendingOrConfirmed) {
                leftActionsHtml = `
                    <div class="flex items-center gap-2 flex-wrap" id="reservationModalFooterLeft">
                        <span class="text-[11px] font-semibold text-gray-400 dark:text-gray-400 uppercase tracking-wider hidden sm:inline-flex items-center gap-1">
                            <i class="bi bi-sliders text-[0.7rem]"></i> Status:
                        </span>
                        <button type="button" class="cursor-pointer rounded-xl border-0 bg-red-600 hover:bg-red-700 active:bg-red-800 text-white px-3.5 py-2 text-xs font-bold transition-all inline-flex items-center gap-1.5 shadow-sm active:scale-[0.98]" id="reservationCancelBtn" title="Cancel this reservation">
                            <i class="bi bi-x-circle text-xs"></i>
                            <span>Cancel</span>
                        </button>
                        <button type="button" class="${isPastReservationDate
                        ? 'cursor-pointer rounded-xl border-0 bg-purple-600 hover:bg-purple-700 active:bg-purple-800 text-white shadow-sm active:scale-[0.98]'
                        : 'cursor-not-allowed rounded-xl border border-gray-200 dark:border-white/10 bg-gray-100 dark:bg-white/5 text-gray-400 dark:text-gray-500 shadow-none opacity-60'} px-3.5 py-2 text-xs font-bold transition-all inline-flex items-center gap-1.5" id="reservationNoShowBtn" ${isPastReservationDate ? '' : 'disabled'} title="${isPastReservationDate ? 'Mark this guest as No-Show' : 'No-Show is disabled until the scheduled reservation date has passed'}">
                            <i class="bi bi-person-x text-xs"></i>
                            <span>No-Show</span>
                        </button>
                    </div>
                `;
            } else if (isCancelled || isNoShow) {
                const badgeLabel = isCancelled ? 'Cancelled' : 'No-Show';
                const badgeIcon = isCancelled ? 'bi-x-circle' : 'bi-person-x';
                const badgeClass = isCancelled
                    ? 'border-red-200 bg-red-50 text-red-700 dark:border-red-800/40 dark:bg-red-950/40 dark:text-red-300'
                    : 'border-purple-200 bg-purple-50 text-purple-700 dark:border-purple-800/40 dark:bg-purple-950/40 dark:text-purple-300';

                leftActionsHtml = `
                    <div class="flex items-center gap-2 flex-wrap" id="reservationModalFooterLeft">
                        <span class="inline-flex items-center gap-1.5 rounded-lg border ${badgeClass} px-2.5 py-1.5 text-xs font-semibold">
                            <i class="bi ${badgeIcon} text-xs"></i>
                            <span>${badgeLabel}</span>
                        </span>
                        <button type="button" class="cursor-pointer rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition-all hover:bg-gray-50 hover:border-gray-300 dark:border-white/15 dark:bg-white/5 dark:text-gray-300 dark:hover:bg-white/10 inline-flex items-center gap-1.5 shadow-2xs active:scale-[0.98]" id="reservationReopenBtn" title="Reopen reservation back to Pending">
                            <i class="bi bi-arrow-counterclockwise text-xs"></i>
                            <span>Reopen</span>
                        </button>
                    </div>
                `;
            } else if (isCheckedIn) {
                leftActionsHtml = `
                    <div class="flex items-center gap-2" id="reservationModalFooterLeft">
                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1.5 text-xs font-semibold text-blue-700 dark:border-blue-800/40 dark:bg-blue-950/40 dark:text-blue-300">
                            <i class="bi bi-geo-alt text-xs"></i>
                            <span>Currently In Park</span>
                        </span>
                    </div>
                `;
            } else if (isCheckedOut) {
                leftActionsHtml = `
                    <div class="flex items-center gap-2" id="reservationModalFooterLeft">
                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-purple-200 bg-purple-50 px-2.5 py-1.5 text-xs font-semibold text-purple-700 dark:border-purple-800/40 dark:bg-purple-950/40 dark:text-purple-300">
                            <i class="bi bi-check-all text-xs"></i>
                            <span>Completed Stay</span>
                        </span>
                    </div>
                `;
            } else {
                leftActionsHtml = `<div id="reservationModalFooterLeft"></div>`;
            }

            // Right side HTML: Standard Close, Confirm, Check Out
            let rightActionsHtml = '';
            if (isCheckedIn) {
                rightActionsHtml = `
                    <div class="flex items-center gap-2.5 ml-auto shrink-0" id="reservationModalFooterRight">
                        <button type="button" class="cursor-pointer rounded-xl border border-glass-border bg-white/80 dark:bg-white/10 px-5 py-2.5 text-xs font-semibold text-hp-text transition-all hover:bg-white dark:hover:bg-white/15 shadow-2xs" data-close-reservation-modal="true">Close</button>
                        <button type="button" class="cursor-pointer rounded-xl border-0 bg-emerald-600 px-7 py-2.5 text-xs font-bold text-white transition-all hover:bg-emerald-700 shadow-md inline-flex items-center gap-2 active:scale-[0.98]" id="reservationCheckOutBtn" data-reservation-checkout="${reservation.id}">
                            <i class="bi bi-box-arrow-right text-xs"></i>
                            <span>Check Out</span>
                        </button>
                    </div>
                `;
            } else if (isPendingOrConfirmed) {
                if (!scheduleCheck.canCheckIn) {
                    if (scheduleCheck.isPast) {
                        rightActionsHtml = `
                            <div class="flex items-center gap-2.5 ml-auto shrink-0 flex-wrap justify-end" id="reservationModalFooterRight">
                                <div class="text-[11px] text-rose-700 dark:text-rose-300 font-medium hidden sm:inline-flex items-center gap-1.5 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/60 px-2.5 py-1 rounded-lg">
                                    <i class="bi bi-exclamation-triangle text-xs"></i>
                                    <span>${scheduleCheck.isSessionPassed ? 'Daytime session has ended (Overnight)' : 'Reservation date has passed'}</span>
                                </div>
                                <button type="button" class="cursor-pointer rounded-xl border border-glass-border bg-white/80 dark:bg-white/10 px-5 py-2.5 text-xs font-semibold text-hp-text transition-all hover:bg-white dark:hover:bg-white/15 shadow-2xs" data-close-reservation-modal="true">Close</button>
                                <button type="button" disabled class="cursor-not-allowed opacity-60 rounded-xl border border-gray-300/80 bg-gray-200 dark:bg-white/10 dark:border-white/15 dark:text-gray-400 px-7 py-2.5 text-xs font-bold text-gray-500 shadow-none inline-flex items-center gap-2 select-none" id="reservationModalConfirmBtn" title="${escapeHtml(scheduleCheck.message)}">
                                    <i class="bi bi-slash-circle text-sm"></i>
                                    <span>Confirm</span>
                                </button>
                            </div>
                        `;
                    } else {
                        rightActionsHtml = `
                            <div class="flex items-center gap-2.5 ml-auto shrink-0 flex-wrap justify-end" id="reservationModalFooterRight">
                                <div class="text-[11px] text-amber-700 dark:text-amber-300 font-medium hidden sm:inline-flex items-center gap-1.5 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 px-2.5 py-1 rounded-lg">
                                    <i class="bi bi-clock-history text-xs"></i>
                                    <span>Check-in opens: ${escapeHtml(scheduleCheck.formattedEarliest)}</span>
                                </div>
                                <button type="button" class="cursor-pointer rounded-xl border border-glass-border bg-white/80 dark:bg-white/10 px-5 py-2.5 text-xs font-semibold text-hp-text transition-all hover:bg-white dark:hover:bg-white/15 shadow-2xs" data-close-reservation-modal="true">Close</button>
                                <button type="button" disabled class="cursor-not-allowed opacity-60 rounded-xl border border-gray-300/80 bg-gray-200 dark:bg-white/10 dark:border-white/15 dark:text-gray-400 px-6 py-2.5 text-xs font-bold text-gray-500 shadow-none inline-flex items-center gap-2 select-none" id="reservationModalConfirmBtn" title="${escapeHtml(scheduleCheck.message)}">
                                    <i class="bi bi-clock-history text-sm"></i>
                                    <span>Not Scheduled Yet</span>
                                </button>
                            </div>
                        `;
                    }
                } else {
                    rightActionsHtml = `
                        <div class="flex items-center gap-2.5 ml-auto shrink-0" id="reservationModalFooterRight">
                            <button type="button" class="cursor-pointer rounded-xl border border-glass-border bg-white/80 dark:bg-white/10 px-5 py-2.5 text-xs font-semibold text-hp-text transition-all hover:bg-white dark:hover:bg-white/15 shadow-2xs" data-close-reservation-modal="true">Close</button>
                            <button type="button" class="cursor-pointer rounded-xl border-0 bg-hp-green px-7 py-2.5 text-xs font-bold text-white transition-all hover:bg-hp-green-dark shadow-md active:scale-[0.98] inline-flex items-center gap-2" id="reservationModalConfirmBtn" data-open-check-in-modal="${reservation.id}">
                                <i class="bi bi-check2-circle text-sm"></i>
                                <span>Confirm</span>
                            </button>
                        </div>
                    `;
                }
            } else {
                rightActionsHtml = `
                    <div class="flex items-center gap-2.5 ml-auto shrink-0" id="reservationModalFooterRight">
                        <button type="button" class="cursor-pointer rounded-xl border border-glass-border bg-white/80 dark:bg-white/10 px-5 py-2.5 text-xs font-semibold text-hp-text transition-all hover:bg-white dark:hover:bg-white/15 shadow-2xs" data-close-reservation-modal="true">Close</button>
                    </div>
                `;
            }

            resFooter.innerHTML = `${leftActionsHtml}${rightActionsHtml}`;

            resFooter.querySelectorAll('[data-close-reservation-modal="true"]').forEach((btn) => {
                btn.addEventListener('click', closeModal);
            });

            const confirmBtn = resFooter.querySelector('#reservationModalConfirmBtn');
            if (confirmBtn) {
                confirmBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    if (confirmBtn.disabled || !scheduleCheck.canCheckIn) {
                        if (typeof showToast === 'function') {
                            showToast(scheduleCheck.message, 'warning');
                        }
                        return;
                    }
                    openCheckInModal(reservation.id);
                });
            }
            const checkOutBtn = resFooter.querySelector('#reservationCheckOutBtn');
            if (checkOutBtn) {
                checkOutBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    checkOutReservation(reservation.id);
                });
            }

            const cancelBtn = resFooter.querySelector('#reservationCancelBtn');
            if (cancelBtn) {
                cancelBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const resDisplay = `#${formatReservationId(reservation.id)} - ${reservation.booker_name || 'Guest'}`;
                    showConfirmModal(
                        'Cancel Reservation?',
                        `Are you sure you want to cancel this reservation (${resDisplay})?`,
                        () => updateReservationStatus(reservation.id, 'Cancelled'),
                        {
                            confirmText: 'Yes, Cancel',
                        }
                    );
                });
            }

            const noShowBtn = resFooter.querySelector('#reservationNoShowBtn');
            if (noShowBtn) {
                noShowBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    if (!isPastReservationDate) {
                        if (typeof showToast === 'function') {
                            showToast('Cannot mark as No-Show. This reservation date has not passed yet.', 'warning');
                        }
                        return;
                    }
                    const resDisplay = `#${formatReservationId(reservation.id)} - ${reservation.booker_name || 'Guest'}`;
                    showConfirmModal(
                        'Mark as No-Show?',
                        `Are you sure you want to mark this reservation (${resDisplay}) as No-Show?`,
                        () => updateReservationStatus(reservation.id, 'No Show'),
                        {
                            confirmText: 'Yes, Mark No-Show',
                        }
                    );
                });
            }

            const reopenBtn = resFooter.querySelector('#reservationReopenBtn');
            if (reopenBtn) {
                reopenBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    showConfirmModal(
                        'Reopen Reservation?',
                        `Are you sure you want to restore reservation #${formatReservationId(reservation.id)} back to Pending status?`,
                        () => updateReservationStatus(reservation.id, 'Pending')
                    );
                });
            }

            const reqReschedFooterBtn = resFooter.querySelector('#reservationRequestReschedBtn');
            if (reqReschedFooterBtn) {
                reqReschedFooterBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    openRequestReschedModal(reservation);
                });
            }

            const viewSubmittedFooterBtn = resFooter.querySelector('.view-submitted-resched-trigger');
            if (viewSubmittedFooterBtn) {
                viewSubmittedFooterBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const reqType = viewSubmittedFooterBtn.getAttribute('data-request-type');
                    const tabToOpen = reqType === 'refund' ? 'refund' : 'submitted';
                    if (typeof window.openReschedRequestsModalWithTab === 'function') {
                        window.openReschedRequestsModalWithTab(tabToOpen);
                    }
                });
            }
        }

        // Hook up close buttons inside modalBody if any
        modalBody.querySelectorAll('[data-close-reservation-modal="true"]').forEach((btn) => {
            btn.addEventListener('click', closeModal);
        });

        // Hook up View Submitted Resched / Refund buttons inside modalBody
        modalBody.querySelectorAll('.view-submitted-resched-trigger').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const reqType = btn.getAttribute('data-request-type');
                const tabToOpen = reqType === 'refund' ? 'refund' : 'submitted';
                if (typeof window.openReschedRequestsModalWithTab === 'function') {
                    window.openReschedRequestsModalWithTab(tabToOpen);
                }
            });
        });

        // Hook up Request Resched / Send Link Again button in Reservation Stay section
        const detailRequestReschedBtn = modalBody.querySelector('#detailRequestReschedBtn');
        if (detailRequestReschedBtn) {
            detailRequestReschedBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                openRequestReschedModal(reservation);
            });
        }

        // Hook up Send Link Again secondary button in active link callout if any
        modalBody.querySelectorAll('.open-resend-link-btn').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                openRequestReschedModal(reservation);
            });
        });

        // Hook up Copy Active Link button inside detail stay section
        modalBody.querySelectorAll('.copy-resched-link-btn').forEach((btn) => {
            btn.addEventListener('click', async (e) => {
                e.preventDefault();
                e.stopPropagation();
                const copyUrl = btn.getAttribute('data-copy-url');
                if (!copyUrl) return;
                try {
                    await navigator.clipboard.writeText(copyUrl);
                    const origHtml = btn.innerHTML;
                    btn.innerHTML = '<i class="bi bi-check2"></i> <span>Copied!</span>';
                    btn.classList.add('bg-emerald-600');
                    btn.classList.remove('bg-amber-600');
                    setTimeout(() => {
                        btn.innerHTML = origHtml;
                        btn.classList.remove('bg-emerald-600');
                        btn.classList.add('bg-amber-600');
                    }, 2000);
                    showToast('Active reschedule link copied to clipboard!', 'success');
                } catch (err) {
                    console.error('Clipboard copy error:', err);
                    prompt('Copy active reschedule link:', copyUrl);
                }
            });
        });

        // Hook up Reschedule button in Reservation Stay section
        const detailRescheduleBtn = modalBody.querySelector('#detailRescheduleBtn');
        if (detailRescheduleBtn) {
            detailRescheduleBtn.addEventListener('click', async (e) => {
                e.preventDefault();
                e.stopPropagation();
                await ensureAmenitiesLoaded();
                initEditCalendar(reservation.id);
                editCalState.sourceModal = 'detail';
                openEditCalendarModal();
            });
        }

        // Hook up Change Amenity buttons on individual booked amenities
        modalBody.querySelectorAll('.change-amenity-trigger-btn').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const resId = btn.getAttribute('data-res-id');
                const raId = btn.getAttribute('data-ra-id');
                openChangeAmenityModal(resId, raId);
            });
        });

        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
    };

    // ── Change Amenity Modal & Logic (for Pending Reservations) ───────
    const changeAmenityModal = document.getElementById('changeAmenityModal');
    const changeAmenityCloseButtons = document.querySelectorAll('[data-close-change-amenity="true"]');
    const confirmChangeAmenityBtn = document.getElementById('confirmChangeAmenityBtn');
    const changeAmenityOptionsContainer = document.getElementById('changeAmenityOptionsContainer');
    const changeAmenityChoicesCount = document.getElementById('changeAmenityChoicesCount');
    const changeAmenityCurrentName = document.getElementById('changeAmenityCurrentName');
    const changeAmenityCurrentPrice = document.getElementById('changeAmenityCurrentPrice');
    const changeAmenityCurrentRates = document.getElementById('changeAmenityCurrentRates');
    const changeAmenityCurrentSchedule = document.getElementById('changeAmenityCurrentSchedule');

    let currentChangeState = {
        resId: null,
        raId: null,
        selectedAmenityId: null,
    };

    const closeChangeAmenityModal = () => {
        if (changeAmenityModal) {
            changeAmenityModal.classList.remove('is-open');
            changeAmenityModal.setAttribute('aria-hidden', 'true');
        }
        currentChangeState = { resId: null, raId: null, selectedAmenityId: null };
    };

    changeAmenityCloseButtons.forEach((btn) => {
        btn.addEventListener('click', closeChangeAmenityModal);
    });

    const openChangeAmenityModal = async (resId, raId) => {
        if (!changeAmenityModal) return;

        currentChangeState = {
            resId,
            raId,
            selectedAmenityId: null,
        };

        if (confirmChangeAmenityBtn) {
            confirmChangeAmenityBtn.disabled = true;
            confirmChangeAmenityBtn.innerHTML = '<i class="bi bi-check2 text-xs"></i><span>Confirm Change</span>';
        }

        changeAmenityModal.classList.add('is-open');
        changeAmenityModal.setAttribute('aria-hidden', 'false');

        if (changeAmenityChoicesCount) changeAmenityChoicesCount.textContent = 'Checking availability...';
        if (changeAmenityOptionsContainer) {
            changeAmenityOptionsContainer.innerHTML = `
                <div class="py-8 flex flex-col items-center justify-center text-center text-gray-400 gap-2">
                    <div class="w-6 h-6 border-2 border-hp-green border-t-transparent rounded-full animate-spin"></div>
                    <span class="text-xs">Finding available replacement amenities in same category with matching prices...</span>
                </div>
            `;
        }

        try {
            const resp = await fetch(`/staff/reservations/${resId}/amenities/${raId}/available-replacements`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                }
            });
            const data = await resp.json().catch(() => ({}));

            if (!resp.ok || !data.success) {
                throw new Error(data.message || 'Unable to retrieve available replacement amenities.');
            }

            const curr = data.current_amenity || {};
            const sched = data.schedule || {};
            const replacements = data.replacements || [];

            if (changeAmenityCurrentName) {
                changeAmenityCurrentName.textContent = curr.name || 'Current Amenity';
            }
            if (changeAmenityCurrentRates) {
                changeAmenityCurrentRates.textContent = `Rates: Daytime ₱${Number(curr.daytime_price || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })} · Overnight ₱${Number(curr.nighttime_price || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })}`;
            }
            if (changeAmenityCurrentPrice) {
                const dayP = Number(curr.daytime_price || 0).toLocaleString('en-US', { minimumFractionDigits: 2 });
                changeAmenityCurrentPrice.textContent = `₱${dayP} / day`;
            }
            if (changeAmenityCurrentSchedule) {
                const sDate = formatDate(sched.start_date);
                const eDate = sched.end_date && sched.end_date !== sched.start_date ? ` – ${formatDate(sched.end_date)}` : '';
                changeAmenityCurrentSchedule.textContent = `Schedule: ${sDate}${eDate} (${sched.start_slot || 'Daytime'})`;
            }

            if (changeAmenityChoicesCount) {
                changeAmenityChoicesCount.textContent = `${replacements.length} unit${replacements.length === 1 ? '' : 's'} available`;
            }

            if (!replacements.length) {
                changeAmenityOptionsContainer.innerHTML = `
                    <div class="p-4 rounded-2xl border border-amber-200/80 bg-amber-50/70 dark:border-amber-900/40 dark:bg-amber-950/20 text-amber-800 dark:text-amber-300 text-xs text-center space-y-1">
                        <i class="bi bi-exclamation-circle text-lg text-amber-600 block"></i>
                        <p class="font-bold m-0">No Available Replacement Units</p>
                        <p class="text-[11px] text-amber-700 dark:text-amber-400 m-0">
                            There are no other active units in the same category (<strong>${escapeHtml(curr.category || 'amenity')}</strong>) with matching pricing (Daytime: ₱${Number(curr.daytime_price || 0).toFixed(2)}, Overnight: ₱${Number(curr.nighttime_price || 0).toFixed(2)}) available for these dates.
                        </p>
                    </div>
                `;
                return;
            }

            changeAmenityOptionsContainer.innerHTML = replacements.map((rep) => {
                const repDayP = Number(rep.daytime_price || 0).toLocaleString('en-US', { minimumFractionDigits: 2 });
                const repNightP = Number(rep.nighttime_price || 0).toLocaleString('en-US', { minimumFractionDigits: 2 });
                return `
                    <label class="amenity-choice-card group flex items-center justify-between p-3.5 rounded-2xl border border-gray-200/80 dark:border-white/10 bg-white dark:bg-white/5 hover:border-hp-green hover:bg-[#f0f9f3] dark:hover:bg-emerald-950/20 dark:hover:border-emerald-500 cursor-pointer transition-all shadow-2xs">
                        <div class="flex items-center gap-3 min-w-0">
                            <input type="radio" name="selectedReplacementUnit" value="${escapeHtml(rep.id)}" class="w-4 h-4 text-hp-green accent-hp-green shrink-0 cursor-pointer">
                            <div class="min-w-0">
                                <div class="font-bold text-gray-900 dark:text-white text-xs truncate group-hover:text-hp-green dark:group-hover:text-emerald-300">${escapeHtml(rep.amenities_name)}</div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                    Daytime: ₱${repDayP} · Overnight: ₱${repNightP} <span class="text-hp-green dark:text-emerald-400 font-semibold">(Price Matches)</span>
                                </div>
                            </div>
                        </div>
                        <div class="shrink-0 ml-2">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#e8f5e9] text-[#1b4332] dark:bg-emerald-950/60 dark:text-emerald-300 border border-[#c8e6c9]/60">
                                <i class="bi bi-check-circle-fill text-[0.65rem]"></i>
                                Available
                            </span>
                        </div>
                    </label>
                `;
            }).join('');

            const radios = changeAmenityOptionsContainer.querySelectorAll('input[name="selectedReplacementUnit"]');
            radios.forEach((radio) => {
                radio.addEventListener('change', () => {
                    currentChangeState.selectedAmenityId = radio.value;
                    if (confirmChangeAmenityBtn) {
                        confirmChangeAmenityBtn.disabled = false;
                    }
                });
            });

        } catch (err) {
            console.error('Error fetching available replacements:', err);
            if (changeAmenityChoicesCount) changeAmenityChoicesCount.textContent = 'Error';
            if (changeAmenityOptionsContainer) {
                changeAmenityOptionsContainer.innerHTML = `
                    <div class="p-4 rounded-xl border border-rose-200 bg-rose-50 dark:border-rose-900/40 dark:bg-rose-950/20 text-rose-800 dark:text-rose-300 text-xs text-center">
                        <i class="bi bi-x-circle text-base block mb-1 text-rose-600"></i>
                        ${escapeHtml(err.message || 'Failed to load available replacements.')}
                    </div>
                `;
            }
        }
    };

    confirmChangeAmenityBtn?.addEventListener('click', async () => {
        const { resId, raId, selectedAmenityId } = currentChangeState;
        if (!resId || !raId || !selectedAmenityId) return;

        confirmChangeAmenityBtn.disabled = true;
        confirmChangeAmenityBtn.innerHTML = `
            <div class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
            <span>Changing...</span>
        `;

        try {
            const resp = await fetch(`/staff/reservations/${resId}/amenities/${raId}/change`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    new_amenity_id: selectedAmenityId,
                })
            });

            const result = await resp.json().catch(() => ({}));

            if (!resp.ok || !result.success) {
                throw new Error(result.message || 'Unable to change amenity.');
            }

            closeChangeAmenityModal();

            if (result.reservation) {
                if (reservationData[resId]) {
                    reservationData[resId] = {
                        ...reservationData[resId],
                        ...result.reservation,
                    };
                }
                if (window.staffReservationData && window.staffReservationData[resId]) {
                    window.staffReservationData[resId] = {
                        ...window.staffReservationData[resId],
                        ...result.reservation,
                    };
                }

                // Re-open/refresh the main Reservation Details modal with fresh data
                openModal(resId);

                // Update table row
                if (typeof updateReservationTableRow === 'function') {
                    updateReservationTableRow(resId, reservationData[resId] || result.reservation);
                }
            }

            // Trigger notification polling / event so notification bell picks up the new activity log immediately
            window.dispatchEvent(new CustomEvent('activity:new'));
            if (typeof window.fetchActivityNotifications === 'function') {
                window.fetchActivityNotifications();
            }

            showSuccessModal(result.message || 'Amenity successfully changed! Activity log and notification recorded.');

        } catch (err) {
            console.error('Failed to change amenity:', err);
            window.alert(err.message || 'An error occurred while changing the amenity.');
            confirmChangeAmenityBtn.disabled = false;
            confirmChangeAmenityBtn.innerHTML = '<i class="bi bi-check2 text-xs"></i><span>Confirm Change</span>';
        }
    });

    const openReservationById = async (resId) => {
        if (!resId) return;
        const cleanId = String(resId).replace(/\D/g, '');
        if (!cleanId) return;

        if (!reservationData[cleanId]) {
            try {
                showToast(`Loading reservation #${formatReservationId(cleanId)}...`, 'info');
                const response = await fetch(`/staff/check-ins/lookup?reservation_id=${encodeURIComponent(cleanId)}`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const body = await response.json().catch(() => ({}));
                if (response.ok && body.reservation) {
                    reservationData[cleanId] = body.reservation;
                    if (window.staffReservationData) {
                        window.staffReservationData[cleanId] = body.reservation;
                    }
                } else {
                    showToast(body.message || `Reservation #${formatReservationId(cleanId)} not found.`, 'error');
                    return;
                }
            } catch (fetchErr) {
                showToast(`Unable to load reservation #${formatReservationId(cleanId)}.`, 'error');
                return;
            }
        }

        const res = reservationData[cleanId];
        if (!res) {
            showToast(`Reservation #${formatReservationId(cleanId)} not found.`, 'error');
            return;
        }

        // If reservation is currently checked in / active, lead to staff checkins page and open modal
        const statusLower = (res.status || '').toLowerCase().trim();
        const isCurrentlyCheckedIn = statusLower === 'checked in' || statusLower === 'active' || (res.check_in && !res.check_out && !statusLower.includes('cancel') && !statusLower.includes('no show'));

        if (isCurrentlyCheckedIn) {
            window.location.href = `/staff/check-ins?reservation_id=${encodeURIComponent(cleanId)}`;
            return;
        }

        const targetRow = document.querySelector(`tr[data-reservation-id="${cleanId}"]`);
        if (targetRow) {
            targetRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
            targetRow.classList.add('bg-emerald-100/80', 'dark:bg-emerald-950/60');
            setTimeout(() => {
                targetRow.classList.remove('bg-emerald-100/80', 'dark:bg-emerald-950/60');
            }, 3000);
        }

        if (scanQrModal && scanQrModal.classList.contains('is-open')) {
            await closeScanModal();
        }

        openModal(cleanId);
        showToast(`Opened reservation #${formatReservationId(cleanId)}`, 'success');
    };

    window.openReservationById = openReservationById;

    const updateReservationStatus = async (reservationId, targetStatus) => {
        try {
            const response = await fetch(`/staff/reservations/${reservationId}/status`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ status: targetStatus }),
            });

            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(data.message || `Failed to update status to ${targetStatus}.`);
            }

            const updatedRes = data.reservation;
            if (updatedRes) {
                if (reservationData[reservationId]) {
                    Object.assign(reservationData[reservationId], updatedRes);
                } else {
                    reservationData[reservationId] = updatedRes;
                }
                if (window.staffReservationData) {
                    if (window.staffReservationData[reservationId]) {
                        Object.assign(window.staffReservationData[reservationId], updatedRes);
                    } else {
                        window.staffReservationData[reservationId] = updatedRes;
                    }
                }
                if (typeof updateReservationTableRow === 'function') {
                    updateReservationTableRow(reservationId, updatedRes);
                }
                if (typeof applyFilters === 'function') {
                    applyFilters();
                }
                if (targetStatus === 'Cancelled' || targetStatus === 'No Show') {
                    closeModal();
                } else {
                    openModal(reservationId);
                }
            }

            window.dispatchEvent(new CustomEvent('app:data-mutated'));
            showToast(data.message || `Reservation #${formatReservationId(reservationId)} marked as ${targetStatus}.`);
        } catch (err) {
            console.error(err);
            window.alert(err.message || `Failed to update reservation status to ${targetStatus}.`);
        }
    };

    const closeModal = () => {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        const resvModalTitle = document.getElementById('reservationModalTitle');
        if (resvModalTitle) {
            resvModalTitle.textContent = 'Reservation Details';
        }
        const editForm = document.getElementById('reservationModalEditForm');
        if (editForm) {
            editForm.hidden = true;
        }
        // Make sure the reschedule calendar modal never outlives its parent.
        if (typeof closeEditCalendarModal === 'function') {
            closeEditCalendarModal();
        }
        window.dispatchEvent(new CustomEvent('modal:closed'));
    };

    const renderTableFromData = (data) => {
        tableBody.innerHTML = '';
        const todayStr = new Date().toISOString().split('T')[0];
        Object.values(data).forEach((reservation) => {
            const resDateStr = reservation.reservation_date ? String(reservation.reservation_date).split('T')[0] : '';
            const isToday = resDateStr === todayStr;
            const statusLower = String(reservation.status || '').toLowerCase();
            const isPendingOrConfirmed = ['pending', 'confirmed'].includes(statusLower);
            const isPastArrival = resDateStr && resDateStr < todayStr && isPendingOrConfirmed;

            const row = document.createElement('tr');
            row.className = `guest-row reservation-row ${isToday ? 'today-reservation' : ''} ${isPastArrival ? 'past-reservation' : ''} transition-colors hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer select-none`;
            row.setAttribute('data-reservation-id', reservation.id);
            row.setAttribute('data-booker-name', reservation.booker_name);
            row.setAttribute('data-email', reservation.email);
            row.setAttribute('data-phone', reservation.phone);
            row.setAttribute('data-reservation-date', reservation.reservation_date);
            row.setAttribute('data-status', reservation.status.toLowerCase());
            row.setAttribute('data-guests', reservation.number_of_guests);
            row.setAttribute('data-total-amount', reservation.total_amount);
            row.setAttribute('data-is-past', isPastArrival ? '1' : '0');
            row.setAttribute('data-search', `${formatReservationId(reservation.id)} #${formatReservationId(reservation.id)} ${reservation.id} #${reservation.id} ${(reservation.booker_name || '').toLowerCase()} ${(reservation.email || '').toLowerCase()} ${(reservation.phone || '').toLowerCase()} ${(reservation.status || '').toLowerCase()} ${isPastArrival ? 'past overdue' : ''} ${isToday ? 'today' : ''}`);
            row.setAttribute('tabindex', '0');
            row.setAttribute('role', 'button');
            row.setAttribute('aria-label', `View reservation details for ${reservation.booker_name} (#${formatReservationId(reservation.id)})`);

            // Format date to readable format (e.g., September 2, 2023)
            const formatDate = (dateStr) => {
                if (!dateStr) return 'N/A';
                const date = new Date(dateStr);
                if (isNaN(date.getTime())) return dateStr;
                const options = { year: 'numeric', month: 'long', day: 'numeric' };
                return date.toLocaleDateString('en-US', options);
            };

            row.innerHTML = buildRowCells(reservation);

            tableBody.appendChild(row);

            // Add click event listener
            row.addEventListener('click', () => openModal(reservation.id));
            row.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openModal(reservation.id);
                }
            });
        });

        // Update results count
        if (resultsCount) {
            resultsCount.textContent = `Showing ${Object.values(data).length} reservation${Object.values(data).length === 1 ? '' : 's'}`;
        }

        // Update rows reference so applyFilters operates on fresh rows
        updateRowsReference();

        // Re-apply current filters
        applyFilters();
    };

    const updateReservationTableRow = (resId, fullRes) => {
        const tableRow = document.querySelector(`tr[data-reservation-id="${resId}"]`);
        if (!tableRow || !fullRes) return;
        const bName = fullRes.booker_name || '';
        const bEmail = fullRes.email || '';
        const bPhone = fullRes.phone || '';
        const sDate = fullRes.reservation_date || '';
        const status = fullRes.status || '';
        const guests = fullRes.number_of_guests || 1;
        const todayStr = new Date().toISOString().split('T')[0];
        const resDateStr = sDate ? String(sDate).split('T')[0] : '';
        const isToday = resDateStr === todayStr;
        const statusLower = String(status || '').toLowerCase();
        const isPendingOrConfirmed = ['pending', 'confirmed'].includes(statusLower);
        const isPastArrival = resDateStr && resDateStr < todayStr && isPendingOrConfirmed;

        tableRow.className = `guest-row reservation-row ${isToday ? 'today-reservation' : ''} ${isPastArrival ? 'past-reservation' : ''} transition-colors hover:bg-black/5 dark:hover:bg-white/5 cursor-pointer select-none`;
        tableRow.setAttribute('data-booker-name', bName);
        tableRow.setAttribute('data-email', bEmail);
        tableRow.setAttribute('data-phone', bPhone);
        tableRow.setAttribute('data-reservation-date', sDate);
        tableRow.setAttribute('data-status', String(status).toLowerCase());
        tableRow.setAttribute('data-guests', guests);
        if (fullRes.total_amount !== undefined) {
            tableRow.setAttribute('data-total-amount', fullRes.total_amount);
        }
        tableRow.setAttribute('data-is-past', isPastArrival ? '1' : '0');
        tableRow.setAttribute('data-search', `${formatReservationId(resId)} #${formatReservationId(resId)} ${resId} #${resId} ${(bName || '').toLowerCase()} ${(bEmail || '').toLowerCase()} ${(bPhone || '').toLowerCase()} ${(status || '').toLowerCase()} ${isPastArrival ? 'past overdue' : ''} ${isToday ? 'today' : ''}`);

        tableRow.innerHTML = buildRowCells(fullRes);
    };

    closeButtons.forEach((button) => {
        button.addEventListener('click', closeModal);
    });

    // Edit reservation functionality
    const editReservationBtn = document.getElementById('editReservationBtn');
    const editForm = document.getElementById('reservationModalEditForm');
    const editReservationForm = document.getElementById('editReservationForm');
    const cancelEditBtn = document.getElementById('cancelEditBtn');

    // Confirmation modal functionality
    const confirmModal = document.getElementById('confirmModal');
    const confirmModalTitle = document.getElementById('confirmModalTitle');
    const confirmModalSubtitle = document.getElementById('confirmModalSubtitle');
    const confirmModalIconWrap = document.getElementById('confirmModalIconWrap');
    const confirmModalIcon = document.getElementById('confirmModalIcon');
    const confirmModalMessage = document.getElementById('confirmModalMessage');
    const confirmModalConfirm = document.getElementById('confirmModalConfirm');
    const confirmModalCancel = document.getElementById('confirmModalCancel');
    const confirmModalCloseButtons = document.querySelectorAll('[data-close-confirm-modal="true"]');

    let confirmCallback = null;
    let confirmLoadingText = 'Processing...';
    let isConfirmProcessing = false;

    const defaultConfirmBtnClass = 'inline-flex h-9 cursor-pointer items-center justify-center gap-2 rounded-lg border-0 bg-[#155e3c] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#114b30] disabled:cursor-not-allowed disabled:opacity-70';
    const setConfirmModalBusy = (busy) => {
        isConfirmProcessing = busy;
        if (confirmModalConfirm) {
            confirmModalConfirm.disabled = busy;
        }
        if (confirmModalCancel) {
            confirmModalCancel.disabled = busy;
            confirmModalCancel.classList.toggle('opacity-50', busy);
            confirmModalCancel.classList.toggle('cursor-not-allowed', busy);
            confirmModalCancel.classList.toggle('pointer-events-none', busy);
        }
        confirmModalCloseButtons.forEach((btn) => {
            if (btn.tagName === 'BUTTON') {
                btn.disabled = busy;
                btn.classList.toggle('opacity-50', busy);
            }
            btn.classList.toggle('pointer-events-none', busy);
        });
    };

    const showConfirmModal = (title, message, callback, options = {}) => {
        if (confirmModalTitle) confirmModalTitle.textContent = title;
        if (confirmModalMessage) confirmModalMessage.textContent = message;

        const label = options.confirmText || 'Yes';
        const isDanger = /cancel|delete/i.test(`${title} ${label}`);
        const isNoShow = /no-show|no show/i.test(`${title} ${label}`);
        confirmLoadingText = options.loadingText || (
            /cancel/i.test(`${title} ${label}`)
                ? 'Cancelling...'
                : /delete/i.test(`${title} ${label}`)
                    ? 'Deleting...'
                    : isNoShow
                        ? 'Marking No-Show...'
                        : 'Processing...'
        );

        if (confirmModalSubtitle) {
            confirmModalSubtitle.textContent = isDanger
                ? 'This action cannot be easily undone.'
                : isNoShow
                    ? 'The reservation will be marked as No Show.'
                    : 'Please review before continuing.';
        }
        if (confirmModalIconWrap && confirmModalIcon) {
            if (isDanger) {
                confirmModalIconWrap.className = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-red-600 dark:bg-red-950/50 dark:text-red-400';
                confirmModalIcon.className = 'bi bi-x-circle text-base';
            } else if (isNoShow) {
                confirmModalIconWrap.className = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-purple-50 text-purple-700 dark:bg-purple-950/50 dark:text-purple-400';
                confirmModalIcon.className = 'bi bi-person-x text-base';
            } else {
                confirmModalIconWrap.className = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-[#155e3c] dark:bg-emerald-950/50 dark:text-emerald-400';
                confirmModalIcon.className = 'bi bi-check2-circle text-base';
            }
        }

        if (confirmModalConfirm) {
            confirmModalConfirm.textContent = label;
            if (options.confirmClass) {
                confirmModalConfirm.className = options.confirmClass;
            } else if (isDanger) {
                confirmModalConfirm.className = 'inline-flex h-9 cursor-pointer items-center justify-center gap-2 rounded-lg border-0 bg-red-600 px-4 text-xs font-semibold text-white transition-colors hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-70';
            } else if (isNoShow) {
                confirmModalConfirm.className = 'inline-flex h-9 cursor-pointer items-center justify-center gap-2 rounded-lg border-0 bg-purple-700 px-4 text-xs font-semibold text-white transition-colors hover:bg-purple-800 disabled:cursor-not-allowed disabled:opacity-70';
            } else {
                confirmModalConfirm.className = defaultConfirmBtnClass;
            }
        }
        setConfirmModalBusy(false);
        confirmCallback = callback;
        confirmModal.classList.add('is-open');
        confirmModal.setAttribute('aria-hidden', 'false');
    };

    const closeConfirmModal = (force = false) => {
        if (isConfirmProcessing && !force) return;
        setConfirmModalBusy(false);
        confirmModal.classList.remove('is-open');
        confirmModal.setAttribute('aria-hidden', 'true');
        if (confirmModalConfirm) {
            confirmModalConfirm.textContent = 'Yes';
            confirmModalConfirm.className = defaultConfirmBtnClass;
        }
        confirmCallback = null;
        window.dispatchEvent(new CustomEvent('modal:closed'));
    };

    confirmModalCloseButtons.forEach((button) => {
        button.addEventListener('click', () => closeConfirmModal(false));
    });

    confirmModalCancel?.addEventListener('click', () => closeConfirmModal(false));

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && confirmModal && confirmModal.classList.contains('is-open')) {
            if (isConfirmProcessing) {
                e.preventDefault();
                e.stopPropagation();
                return;
            }
            closeConfirmModal(false);
        }
    });

    confirmModalConfirm?.addEventListener('click', async () => {
        if (isConfirmProcessing) return;
        if (!confirmCallback) {
            closeConfirmModal(true);
            return;
        }
        setConfirmModalBusy(true);
        if (confirmModalConfirm) {
            confirmModalConfirm.innerHTML = `<span class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-white/30 border-t-white" aria-hidden="true"></span><span>${escapeHtml(confirmLoadingText)}</span>`;
        }
        try {
            await confirmCallback();
        } finally {
            closeConfirmModal(true);
        }
    });

    // Success modal functionality
    const successModal = document.getElementById('successModal');
    const successModalTitle = document.getElementById('successModalTitle');
    const successModalMessage = document.getElementById('successModalMessage');
    const successModalClose = document.getElementById('successModalClose');
    const successModalCloseButtons = document.querySelectorAll('[data-close-success-modal="true"]');

    const showSuccessModal = (message) => {
        if (successModalMessage) successModalMessage.textContent = message;
        successModal.classList.add('is-open');
        successModal.setAttribute('aria-hidden', 'false');
    };

    const closeSuccessModal = () => {
        successModal.classList.remove('is-open');
        successModal.setAttribute('aria-hidden', 'true');
        window.dispatchEvent(new CustomEvent('modal:closed'));
    };

    successModalCloseButtons.forEach((button) => {
        button.addEventListener('click', closeSuccessModal);
    });

    successModalClose?.addEventListener('click', closeSuccessModal);

    const ensureAmenitiesLoaded = async () => {
        if (Array.isArray(window.staffAmenitiesData) && window.staffAmenitiesData.length > 0) {
            return window.staffAmenitiesData;
        }
        try {
            const res = await fetch('/staff/amenities-list', {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (res.ok) {
                const data = await res.json();
                if (Array.isArray(data.amenities) && data.amenities.length > 0) {
                    window.staffAmenitiesData = data.amenities;
                    return window.staffAmenitiesData;
                }
            }
        } catch (e) {
            console.error('Failed to fetch amenities list:', e);
        }
        return window.staffAmenitiesData || [];
    };

    const openEditForm = async (reservationId) => {
        if (!reservationData[reservationId] && window.staffReservationData?.[reservationId]) {
            reservationData[reservationId] = window.staffReservationData[reservationId];
        }
        const reservation = reservationData?.[reservationId];
        if (!reservation || !editForm) return;

        // Reset submit button state
        const submitButton = editReservationForm.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.textContent = 'Save Changes';
        }

        const sDate = formatDateForInput(reservation.reservation_date);
        const eDate = formatDateForInput(reservation.end_date) || sDate;
        const sSlot = reservation.start_slot || 'Daytime';
        const eSlot = reservation.end_slot || sSlot;

        // Populate form fields
        document.getElementById('editReservationId').value = reservation.id;
        document.getElementById('editBookerName').value = reservation.booker_name || '';
        document.getElementById('editEmail').value = reservation.email || '';
        document.getElementById('editPhone').value = reservation.phone || '';
        document.getElementById('editReservationDate').value = sDate;
        document.getElementById('editEndDate').value = eDate;
        document.getElementById('editStartSlot').value = sSlot;
        document.getElementById('editEndSlot').value = eSlot;
        document.getElementById('editGuests').value = reservation.number_of_guests || '';
        document.getElementById('editStatus').value = reservation.status || 'Pending';

        // Ensure active amenities are loaded
        await ensureAmenitiesLoaded();

        // Initialize state for the multi-day reschedule calendar
        initEditCalendar(reservationId);

        // Render booked amenities list for swapping and date editing
        renderEditAmenitiesList(reservation);

        // Update amenity select dropdown availability (disable unavailable amenities)
        updateAmenitySelectsAvailability(reservationId);

        // Update Stay Schedule Card in edit form
        updateEditFormScheduleCard();

        // Hide body, show edit form
        modalBody.hidden = true;
        editForm.hidden = false;
    };

    const closeEditForm = () => {
        if (editForm) {
            editForm.hidden = true;
        }
        if (modalBody) {
            modalBody.hidden = false;
        }
    };

    // ── Continuous Multi-Day Reschedule Calendar & Pricing Engine ────────
    let editCalState = {
        reservationId: null,
        month: null,
        year: null,
        startDate: '',
        endDate: '',
        startSlot: 'Daytime',
        endSlot: 'Daytime',
        selectingEnd: false,
        hoverDate: null,
        currentStartDate: '',
        currentEndDate: '',
        currentStartSlot: 'Daytime',
        currentEndSlot: 'Daytime',
        originalTotal: 0,
        amountPaid: 0,
        entranceFee: 0,
        amenities: [],
        availability: [],
    };

    const editCalGrid = document.getElementById('editCalGrid');
    const editCalTitle = document.getElementById('editCalTitle');
    const editCalPrev = document.getElementById('editCalPrev');
    const editCalNext = document.getElementById('editCalNext');
    const editCalTrigger = document.getElementById('editCalTrigger');
    const editCalTriggerValue = document.getElementById('editCalTriggerValue');
    const editCalTriggerSessions = document.getElementById('editCalTriggerSessions');
    const editStayDurationBadge = document.getElementById('editStayDurationBadge');
    const editPriceImpactCard = document.getElementById('editPriceImpactCard');
    const editPreviewTotal = document.getElementById('editPreviewTotal');
    const editPreviewPaid = document.getElementById('editPreviewPaid');
    const editPreviewBalance = document.getElementById('editPreviewBalance');
    const editPriceDiffBadge = document.getElementById('editPriceDiffBadge');
    const editCalendarModal = document.getElementById('editCalendarModal');
    const editCalModalCurrent = document.getElementById('editCalModalCurrent');
    const editCalCloseButtons = document.querySelectorAll('[data-close-edit-calendar="true"]');
    const editCalYear = document.getElementById('editCalYear');
    const editCalApplyBtn = document.getElementById('editCalApplyBtn');
    const editCalSummaryText = document.getElementById('editCalSummaryText');
    const editCalCostSummary = document.getElementById('editCalCostSummary');
    const editCalStepHelp = document.getElementById('editCalStepHelp');

    const editCalMaxYear = new Date().getFullYear() + 5;

    const todayISO = () => {
        const now = new Date();
        return now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
    };

    const formatDateLong = (dateStr) => {
        if (!dateStr) return '';
        const [y, m, d] = dateStr.split('-').map(Number);
        const dt = new Date(y, m - 1, d);
        if (isNaN(dt.getTime())) return dateStr;
        return dt.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
    };

    const renderEditAmenitiesList = (reservation) => {
        const container = document.getElementById('editAmenitiesList');
        if (!container) return;

        container.innerHTML = '';
        const amenities = reservation?.reservation_amenities || reservation?.reservationAmenities || [];
        const allAmenities = window.staffAmenitiesData || [];

        if (!amenities.length) {
            container.innerHTML = '<p class="text-xs text-hp-text-muted">No amenities booked for this reservation.</p>';
            return;
        }

        const masterStart = document.getElementById('editReservationDate')?.value || formatDateForInput(reservation.reservation_date);
        const masterEnd = document.getElementById('editEndDate')?.value || formatDateForInput(reservation.end_date) || masterStart;

        amenities.forEach((ra, idx) => {
            const raId = ra.id;
            const currentAmenityId = String(ra.amenity_id || ra.amenity?.id || '');
            const raStart = formatDateForInput(ra.start_date) || masterStart;
            const raEnd = formatDateForInput(ra.end_date) || masterEnd;
            const raStartSlot = ra.start_slot || 'Daytime';
            const raEndSlot = ra.end_slot || raStartSlot;

            let optionsHtml = '';
            let matchedCurrent = false;

            allAmenities.forEach((a) => {
                const isCurrent = String(a.id) === currentAmenityId;
                if (isCurrent) matchedCurrent = true;
                const selected = isCurrent ? 'selected' : '';
                const dayP = Number(a.daytime_price || 0).toFixed(2);
                optionsHtml += `<option value="${escapeHtml(a.id)}" ${selected}>${escapeHtml(a.amenities_name)} (₱${dayP})</option>`;
            });

            // If the booked amenity is not in the active list (e.g. customized or disabled), add it so user can see it
            if (!matchedCurrent && currentAmenityId) {
                const currentName = ra.amenity?.amenities_name || 'Booked Amenity';
                const dayP = Number(ra.amenity?.daytime_price || ra.price_at_booking || 0).toFixed(2);
                optionsHtml = `<option value="${escapeHtml(currentAmenityId)}" selected>${escapeHtml(currentName)} (₱${dayP})</option>` + optionsHtml;
            }

            const item = document.createElement('div');
            item.className = 'edit-amenity-item rounded-xl border border-glass-border bg-hp-cream p-3 grid gap-3 dark:bg-white/5 dark:border-white/10';
            item.setAttribute('data-ra-id', raId);
            item.setAttribute('data-index', idx);

            item.innerHTML = `
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-hp-text dark:text-[#f3f4f6]">Booked Amenity #${idx + 1}</span>
                    <span class="edit-amenity-price-tag text-xs font-bold text-hp-green dark:text-[#9ca3af]">₱${Number(ra.price_at_booking || 0).toFixed(2)}</span>
                </div>
                <div class="grid gap-1">
                    <label class="text-[0.75rem] font-semibold text-hp-text">Change / Swap Amenity</label>
                    <select class="edit-amenity-select w-full rounded-xl border border-glass-border bg-glass px-3 py-2 text-xs text-hp-text transition-colors focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
                        ${optionsHtml}
                    </select>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <div class="grid gap-1">
                        <label class="text-[0.72rem] font-semibold text-hp-text-muted">Amenity Check-In Date & Session</label>
                        <div class="flex gap-1.5">
                            <input type="date" class="edit-amenity-start-date flex-1 rounded-lg border border-glass-border bg-glass px-2.5 py-1.5 text-xs text-hp-text focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]" value="${raStart}" min="${masterStart}" max="${masterEnd}">
                            <select class="edit-amenity-start-slot rounded-lg border border-glass-border bg-glass px-2 py-1.5 text-xs text-hp-text focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
                                <option value="Daytime" ${raStartSlot === 'Daytime' ? 'selected' : ''}>Daytime</option>
                                <option value="Nighttime" ${raStartSlot === 'Nighttime' ? 'selected' : ''}>Overnight</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid gap-1">
                        <label class="text-[0.72rem] font-semibold text-hp-text-muted">Amenity Check-Out Date & Session</label>
                        <div class="flex gap-1.5">
                            <input type="date" class="edit-amenity-end-date flex-1 rounded-lg border border-glass-border bg-glass px-2.5 py-1.5 text-xs text-hp-text focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]" value="${raEnd}" min="${masterStart}" max="${masterEnd}">
                            <select class="edit-amenity-end-slot rounded-lg border border-glass-border bg-glass px-2 py-1.5 text-xs text-hp-text focus:border-hp-green focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-[#f3f4f6]">
                                <option value="Daytime" ${raEndSlot === 'Daytime' ? 'selected' : ''}>Daytime</option>
                                <option value="Nighttime" ${raEndSlot === 'Nighttime' ? 'selected' : ''}>Overnight</option>
                            </select>
                        </div>
                    </div>
                </div>
            `;

            item.querySelectorAll('select, input').forEach(input => {
                input.addEventListener('change', () => {
                    const sInput = item.querySelector('.edit-amenity-start-date');
                    const eInput = item.querySelector('.edit-amenity-end-date');
                    if (sInput && eInput && sInput.value > eInput.value) {
                        eInput.value = sInput.value;
                    }
                    updateEditFormScheduleCard();
                    updateAmenitySelectsAvailability();
                });
            });

            container.appendChild(item);
        });

        if (!allAmenities.length) {
            ensureAmenitiesLoaded().then((loaded) => {
                if (loaded && loaded.length > 0) {
                    renderEditAmenitiesList(reservation);
                    updateAmenitySelectsAvailability();
                    updateEditFormScheduleCard();
                }
            });
        }
    };

    const isRangesOverlapping = (s1, e1, slotS1, slotE1, s2, e2, slotS2, slotE2) => {
        if (!s1 || !s2) return false;
        const end1 = e1 || s1;
        const end2 = e2 || s2;

        const t1 = calculateContinuousSlotsTimeline(s1, end1, slotS1, slotE1);
        const t2 = calculateContinuousSlotsTimeline(s2, end2, slotS2, slotE2);

        const map1 = {};
        for (const [d, s] of t1) {
            map1[`${d}_${s}`] = true;
        }
        for (const [d, s] of t2) {
            if (map1[`${d}_${s}`]) return true;
        }
        return false;
    };

    const updateAmenitySelectsAvailability = async (reservationId) => {
        const amenityItems = document.querySelectorAll('.edit-amenity-item');
        if (!amenityItems.length) return;

        const resId = reservationId || document.getElementById('editReservationId')?.value;
        if (!resId) return;

        const ranges = [];
        amenityItems.forEach((item) => {
            const idx = item.getAttribute('data-index');
            const sDate = item.querySelector('.edit-amenity-start-date')?.value;
            const eDate = item.querySelector('.edit-amenity-end-date')?.value || sDate;
            const sSlot = item.querySelector('.edit-amenity-start-slot')?.value || 'Daytime';
            const eSlot = item.querySelector('.edit-amenity-end-slot')?.value || 'Daytime';

            if (sDate) {
                ranges.push({
                    index: Number(idx),
                    start_date: sDate,
                    end_date: eDate,
                    start_slot: sSlot,
                    end_slot: eSlot,
                });
            }
        });

        if (!ranges.length) return;

        try {
            const response = await fetch(`/staff/reservations/${resId}/check-amenities-availability`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({ ranges }),
            });

            if (!response.ok) return;

            const data = await response.json();
            const availabilityMap = data.availability || {};
            const allAmenities = window.staffAmenitiesData || [];

            const selectedByRow = {};
            amenityItems.forEach((item) => {
                const idx = item.getAttribute('data-index');
                const select = item.querySelector('.edit-amenity-select');
                selectedByRow[idx] = {
                    amenityId: select?.value,
                    sDate: item.querySelector('.edit-amenity-start-date')?.value,
                    eDate: item.querySelector('.edit-amenity-end-date')?.value,
                    sSlot: item.querySelector('.edit-amenity-start-slot')?.value,
                    eSlot: item.querySelector('.edit-amenity-end-slot')?.value,
                };
            });

            amenityItems.forEach((item) => {
                const idx = item.getAttribute('data-index');
                const select = item.querySelector('.edit-amenity-select');
                if (!select) return;

                const currentSelected = select.value;
                const unavailableForThisRow = availabilityMap[idx] || [];

                const takenByOtherRows = [];
                Object.keys(selectedByRow).forEach((otherIdx) => {
                    if (String(otherIdx) !== String(idx)) {
                        const other = selectedByRow[otherIdx];
                        const thisR = ranges.find(r => String(r.index) === String(idx));
                        if (other.amenityId && thisR) {
                            if (isRangesOverlapping(thisR.start_date, thisR.end_date, thisR.start_slot, thisR.end_slot, other.sDate, other.eDate, other.sSlot, other.eSlot)) {
                                takenByOtherRows.push(String(other.amenityId));
                            }
                        }
                    }
                });

                Array.from(select.options).forEach((opt) => {
                    const optValue = String(opt.value);
                    const amenityModel = allAmenities.find(a => String(a.id) === optValue);
                    const isTakenInDb = unavailableForThisRow.includes(optValue);
                    const isTakenByRow = takenByOtherRows.includes(optValue);
                    const isCurrent = (optValue === String(currentSelected));

                    const isUnavailable = (isTakenInDb || isTakenByRow) && !isCurrent;

                    opt.disabled = isUnavailable;
                    if (isUnavailable) {
                        opt.textContent = `${amenityModel?.amenities_name || optValue} (Unavailable)`;
                        opt.title = 'This amenity is unavailable for the selected dates/slots';
                    } else {
                        const dayP = amenityModel ? Number(amenityModel.daytime_price || 0).toFixed(2) : '0.00';
                        opt.textContent = `${amenityModel?.amenities_name || optValue} (₱${dayP})`;
                        opt.removeAttribute('title');
                    }
                });
            });
        } catch (err) {
            console.error('Check amenity options availability failed:', err);
        }
    };

    const calculateReservationPricing = (startDateStr, endDateStr, startSlot, endSlot) => {
        const { dayCount, nightCount, totalDays } = calculateContinuousSlots(startDateStr, endDateStr, startSlot, endSlot);

        let amenityTotal = 0;
        const amenityItems = document.querySelectorAll('.edit-amenity-item');

        if (amenityItems && amenityItems.length > 0) {
            const allAmenities = window.staffAmenitiesData || [];
            const origReservation = reservationData[editCalState.reservationId];
            const origAmenities = origReservation?.reservation_amenities || origReservation?.reservationAmenities || [];

            amenityItems.forEach((item) => {
                const selectedAmenityId = item.querySelector('.edit-amenity-select')?.value;
                const aStartDate = item.querySelector('.edit-amenity-start-date')?.value || startDateStr;
                const aEndDate = item.querySelector('.edit-amenity-end-date')?.value || aStartDate;
                const aStartSlot = item.querySelector('.edit-amenity-start-slot')?.value || 'Daytime';
                const aEndSlot = item.querySelector('.edit-amenity-end-slot')?.value || 'Daytime';

                const amenityModel = allAmenities.find(a => String(a.id) === String(selectedAmenityId));
                const aCounts = calculateContinuousSlots(aStartDate, aEndDate, aStartSlot, aEndSlot);

                const raId = item.dataset.raId;
                const origRa = origAmenities.find(r => String(r.id) === String(raId));
                const hasAircon = origRa ? String(origRa.pricing_type || '').includes('Aircon') : false;

                const dayPrice = amenityModel ? (hasAircon && amenityModel.daytime_aircon_price ? Number(amenityModel.daytime_aircon_price) : Number(amenityModel.daytime_price || 0)) : 0;
                const nightPrice = amenityModel ? (hasAircon && amenityModel.nighttime_aircon_price ? Number(amenityModel.nighttime_aircon_price) : Number(amenityModel.nighttime_price || 0)) : 0;
                const qty = Math.max(1, Number(origRa?.quantity) || 1);

                const itemPrice = ((aCounts.dayCount * dayPrice) + (aCounts.nightCount * nightPrice)) * qty;
                amenityTotal += itemPrice;

                const priceTag = item.querySelector('.edit-amenity-price-tag');
                if (priceTag) priceTag.textContent = `₱${itemPrice.toFixed(2)}`;
            });
        } else if (editCalState.amenities && editCalState.amenities.length > 0) {
            editCalState.amenities.forEach((a) => {
                const qty = Math.max(1, Number(a.quantity) || 1);
                const dayPrice = Number(a.daytime_price) || 0;
                const nightPrice = Number(a.nighttime_price) || 0;
                const price = ((dayCount * dayPrice) + (nightCount * nightPrice)) * qty;
                amenityTotal += price;
            });
        } else {
            amenityTotal = editCalState.originalTotal;
        }

        const entranceFee = Number(editCalState.entranceFee) || 0;
        const newTotal = amenityTotal + entranceFee;
        const amountPaid = Number(editCalState.amountPaid) || 0;
        const newBalance = Math.max(0, newTotal - amountPaid);
        const totalDiff = newTotal - editCalState.originalTotal;

        return {
            newTotal,
            newBalance,
            totalDiff,
            dayCount,
            nightCount,
            totalDays,
            amountPaid,
        };
    };

    const updateEditFormScheduleCard = () => {
        const sDate = document.getElementById('editReservationDate')?.value || editCalState.startDate;
        const eDate = document.getElementById('editEndDate')?.value || editCalState.endDate || sDate;
        const sSlot = document.getElementById('editStartSlot')?.value || editCalState.startSlot || 'Daytime';
        const eSlot = document.getElementById('editEndSlot')?.value || editCalState.endSlot || sSlot;

        if (!sDate) return;

        const pricing = calculateReservationPricing(sDate, eDate, sSlot, eSlot);

        const sDateOnly = sDate ? String(sDate).split('T')[0].split(' ')[0] : '';
        const eDateOnly = eDate ? String(eDate).split('T')[0].split(' ')[0] : '';
        const isSingleDay = !eDateOnly || sDateOnly === eDateOnly || (pricing && pricing.totalDays <= 1);

        if (editCalTriggerValue) {
            editCalTriggerValue.textContent = isSingleDay
                ? formatDateLong(sDate)
                : `${formatDateLong(sDate)} – ${formatDateLong(eDate)}`;
        }

        if (editCalTriggerSessions) {
            const sSlotName = sSlot === 'Nighttime' ? 'Overnight' : sSlot;
            const eSlotName = eSlot === 'Nighttime' ? 'Overnight' : eSlot;
            editCalTriggerSessions.textContent = isSingleDay
                ? (sSlotName === eSlotName ? `${sSlotName} Session` : `${sSlotName} to ${eSlotName}`)
                : `${sSlotName} check-in → ${eSlotName} check-out (${pricing.dayCount}D ${pricing.nightCount}N)`;
        }

        if (editStayDurationBadge) {
            editStayDurationBadge.textContent = `${pricing.totalDays} Day${pricing.totalDays > 1 ? 's' : ''} Stay`;
        }

        const hasScheduleChanged = (sDate !== editCalState.currentStartDate)
            || (eDate !== editCalState.currentEndDate)
            || (sSlot !== editCalState.currentStartSlot)
            || (eSlot !== editCalState.currentEndSlot);

        if (editPriceImpactCard) {
            if (hasScheduleChanged || pricing.totalDiff !== 0) {
                editPriceImpactCard.hidden = false;
                if (editPreviewTotal) editPreviewTotal.textContent = `₱${pricing.newTotal.toFixed(2)}`;
                if (editPreviewPaid) editPreviewPaid.textContent = `₱${pricing.amountPaid.toFixed(2)}`;
                if (editPreviewBalance) editPreviewBalance.textContent = `₱${pricing.newBalance.toFixed(2)}`;

                if (editPriceDiffBadge) {
                    if (pricing.totalDiff > 0) {
                        editPriceDiffBadge.innerHTML = `<span class="inline-block rounded-md bg-[#e65100]/10 px-2 py-0.5 text-[#e65100] dark:bg-[#ffb74d]/20 dark:text-[#ffb74d]">+₱${pricing.totalDiff.toFixed(2)} added to total & balance</span>`;
                    } else if (pricing.totalDiff < 0) {
                        editPriceDiffBadge.innerHTML = `<span class="inline-block rounded-md bg-hp-green/10 px-2 py-0.5 text-hp-green dark:bg-[#81c784]/20 dark:text-[#9ca3af]">-₱${Math.abs(pricing.totalDiff).toFixed(2)} reduced from total & balance</span>`;
                    } else {
                        editPriceDiffBadge.innerHTML = `<span class="text-hp-text-muted">Same total amount</span>`;
                    }
                }
            } else {
                editPriceImpactCard.hidden = true;
            }
        }
    };

    const populateEditCalYear = () => {
        if (!editCalYear) return;
        const currentYear = new Date().getFullYear();
        const fromYear = Math.min(currentYear, Number(editCalState.year) || currentYear);
        editCalYear.innerHTML = '';
        for (let year = fromYear; year <= editCalMaxYear; year++) {
            const option = document.createElement('option');
            option.value = year;
            option.textContent = year;
            editCalYear.appendChild(option);
        }
        editCalYear.value = String(editCalState.year);
    };

    const syncEditCalYearSelect = () => {
        if (editCalYear) editCalYear.value = String(editCalState.year);
    };

    const syncEditCalNextState = () => {
        if (!editCalNext) return;
        const atCap = editCalState.month === 12 && editCalState.year >= editCalMaxYear;
        editCalNext.disabled = atCap;
        editCalNext.classList.toggle('is-disabled', atCap);
    };

    const syncSessionButtonsUI = () => {
        document.querySelectorAll('#editStartSlotGroup .session-pill-btn').forEach((b) => {
            b.dataset.active = (b.dataset.slotVal === editCalState.startSlot) ? 'true' : 'false';
        });
        document.querySelectorAll('#editEndSlotGroup .session-pill-btn').forEach((b) => {
            b.dataset.active = (b.dataset.slotVal === editCalState.endSlot) ? 'true' : 'false';
        });
    };

    const updateEditCalendarCostSummary = () => {
        const sDate = editCalState.startDate;
        const eDate = editCalState.endDate || sDate;
        const sSlot = editCalState.startSlot;
        const eSlot = editCalState.endSlot;
        const editTopCheckoutBadge = document.getElementById('editTopCheckoutBadge');
        const editTopCheckInText = document.getElementById('editTopCheckInText');
        const editTopCheckoutFullText = document.getElementById('editTopCheckoutFullText');
        const editCalCheckoutDateText = document.getElementById('editCalCheckoutDateText');
        const editCalCheckoutSessionIcon = document.getElementById('editCalCheckoutSessionIcon');
        const editCalCheckoutSessionText = document.getElementById('editCalCheckoutSessionText');
        const editCalCheckInText = document.getElementById('editCalCheckInText');
        const editCalDaysBadgeText = document.getElementById('editCalDaysBadgeText');

        if (!sDate) {
            if (editCalSummaryText) editCalSummaryText.textContent = 'Please select a check-in date';
            if (editCalCostSummary) editCalCostSummary.textContent = '—';
            if (editCalCheckoutDateText) editCalCheckoutDateText.textContent = '—';
            if (editCalCheckInText) editCalCheckInText.textContent = '—';
            if (editCalDaysBadgeText) editCalDaysBadgeText.textContent = '—';
            if (editTopCheckoutBadge) editTopCheckoutBadge.textContent = '';
            if (editTopCheckInText) editTopCheckInText.textContent = '—';
            if (editTopCheckoutFullText) editTopCheckoutFullText.textContent = '—';
            return;
        }

        const pricing = calculateReservationPricing(sDate, eDate, sSlot, eSlot);
        const isNight = eSlot === 'Nighttime';
        const sLong = formatDateLong(sDate);

        // Physical departure calculation: Overnight checkout is NEXT MORNING at 8:00 AM
        const [ey, em, ed] = eDate.split('-').map(Number);
        const eDateObj = new Date(ey, em - 1, ed);
        if (isNight) {
            eDateObj.setDate(eDateObj.getDate() + 1);
        }
        const checkoutDateFmt = eDateObj.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        const checkoutTime = isNight ? '8:00 AM (Next Morning)' : '5:00 PM (Daytime)';
        const sessionLabel = isNight ? 'Overnight' : 'Daytime';

        if (editCalCheckoutDateText) {
            editCalCheckoutDateText.innerHTML = `${checkoutDateFmt} <span class="text-emerald-700 dark:text-emerald-300 font-bold">· ${checkoutTime}</span>`;
        }
        if (editCalCheckoutSessionText) {
            editCalCheckoutSessionText.textContent = sessionLabel;
        }
        if (editCalCheckoutSessionIcon) {
            editCalCheckoutSessionIcon.className = isNight ? 'bi bi-moon-stars-fill text-[0.65rem] text-indigo-400' : 'bi bi-sun-fill text-[0.65rem] text-amber-500';
        }
        const sSlotDisplay = sSlot === 'Nighttime' ? 'Overnight' : sSlot;
        if (editCalCheckInText) {
            editCalCheckInText.textContent = `${sLong} (${sSlotDisplay}) • ${pricing.totalDays} Day${pricing.totalDays === 1 ? '' : 's'} (${pricing.dayCount} Daytime, ${pricing.nightCount} Overnight)`;
        }
        if (editCalDaysBadgeText) {
            editCalDaysBadgeText.textContent = `${pricing.totalDays} Day${pricing.totalDays === 1 ? '' : 's'} Stay`;
        }
        if (editTopCheckoutBadge) {
            editTopCheckoutBadge.textContent = `${checkoutDateFmt} · ${isNight ? '8:00 AM' : '5:00 PM'}`;
        }
        if (editTopCheckInText) {
            const inTime = sSlot === 'Nighttime' ? 'Overnight (8:00 PM)' : 'Daytime (8:00 AM)';
            editTopCheckInText.textContent = `${sLong} · ${inTime}`;
        }
        if (editTopCheckoutFullText) {
            editTopCheckoutFullText.textContent = `${checkoutDateFmt} · ${checkoutTime}`;
        }

        if (editCalSummaryText) {
            editCalSummaryText.textContent = `Check-In: ${sLong} (${sSlotDisplay}) → Check-Out: ${checkoutDateFmt} at ${checkoutTime} · ${pricing.totalDays} Days (${pricing.dayCount}D ${pricing.nightCount}N)`;
        }

        if (editCalCostSummary) {
            const diffText = pricing.totalDiff > 0
                ? ` (+₱${pricing.totalDiff.toFixed(2)})`
                : (pricing.totalDiff < 0 ? ` (-₱${Math.abs(pricing.totalDiff).toFixed(2)})` : '');
            editCalCostSummary.textContent = `New Total: ₱${pricing.newTotal.toFixed(2)}${diffText} · Balance: ₱${pricing.newBalance.toFixed(2)}`;
        }
    };

    const calculateContinuousSlotsTimeline = (startDateStr, endDateStr, startSlot = 'Daytime', endSlot = 'Daytime') => {
        if (!startDateStr) return [];
        const cleanStart = (startSlot || 'Daytime').includes('Night') ? 'Nighttime' : 'Daytime';
        const cleanEnd = (endSlot || 'Daytime').includes('Night') ? 'Nighttime' : 'Daytime';

        const [sy, sm, sd] = startDateStr.split('-').map(Number);
        const [ey, em, ed] = (endDateStr || startDateStr).split('-').map(Number);
        const start = new Date(sy, sm - 1, sd);
        const end = new Date(ey, em - 1, ed);

        let daysDiff = Math.round((end.getTime() - start.getTime()) / (1000 * 60 * 60 * 24));
        if (daysDiff < 0) daysDiff = 0;

        const pairs = [];
        if (daysDiff === 0) {
            if (cleanStart === 'Daytime' && cleanEnd === 'Daytime') {
                pairs.push([startDateStr, 'Daytime']);
            } else if (cleanStart === 'Nighttime' && cleanEnd === 'Nighttime') {
                pairs.push([startDateStr, 'Nighttime']);
            } else if (cleanStart === 'Daytime' && cleanEnd === 'Nighttime') {
                pairs.push([startDateStr, 'Daytime']);
                pairs.push([startDateStr, 'Nighttime']);
            } else {
                pairs.push([startDateStr, 'Nighttime']);
                const nextDate = new Date(sy, sm - 1, sd + 1);
                const nextIso = `${nextDate.getFullYear()}-${String(nextDate.getMonth() + 1).padStart(2, '0')}-${String(nextDate.getDate()).padStart(2, '0')}`;
                pairs.push([nextIso, 'Daytime']);
            }
            return pairs;
        }

        for (let i = 0; i <= daysDiff; i++) {
            const curDt = new Date(sy, sm - 1, sd + i);
            const curIso = `${curDt.getFullYear()}-${String(curDt.getMonth() + 1).padStart(2, '0')}-${String(curDt.getDate()).padStart(2, '0')}`;
            if (i === 0) {
                if (cleanStart === 'Daytime') {
                    pairs.push([curIso, 'Daytime']);
                    pairs.push([curIso, 'Nighttime']);
                } else {
                    pairs.push([curIso, 'Nighttime']);
                }
            } else if (i === daysDiff) {
                if (cleanEnd === 'Daytime') {
                    pairs.push([curIso, 'Daytime']);
                } else {
                    pairs.push([curIso, 'Daytime']);
                    pairs.push([curIso, 'Nighttime']);
                }
            } else {
                pairs.push([curIso, 'Daytime']);
                pairs.push([curIso, 'Nighttime']);
            }
        }
        return pairs;
    };

    const isSlotAvailableOnDate = (iso, slotType = 'Daytime') => {
        if (!iso) return false;
        const today = todayISO();
        const entry = editCalState.availabilityMap?.[iso];
        if (!entry) {
            if (iso < today) return false;
            return false;
        }

        if (entry.is_past || iso < today) {
            return false;
        }

        if (slotType === 'Daytime') {
            return Boolean(entry.daytime);
        }
        if (slotType === 'Nighttime') {
            return Boolean(entry.nighttime);
        }
        if (slotType === 'Both') {
            return Boolean(entry.daytime && entry.nighttime);
        }
        return Boolean(entry.daytime || entry.nighttime);
    };

    const isRangeValidAndAvailable = (sDate, eDate, sSlot = editCalState.startSlot, eSlot = editCalState.endSlot) => {
        if (!sDate) return false;
        const e = eDate || sDate;
        if (sDate > e) return false;

        const timeline = calculateContinuousSlotsTimeline(sDate, e, sSlot, eSlot);
        if (!timeline.length) return false;

        for (const [d, s] of timeline) {
            if (!isSlotAvailableOnDate(d, s)) {
                return false;
            }
        }
        return true;
    };

    const initEditCalendar = (reservationId) => {
        const reservation = reservationData?.[reservationId];
        if (!reservation) return;

        const currentStart = formatDateForInput(reservation.reservation_date);
        const currentEnd = formatDateForInput(reservation.end_date) || currentStart;
        const currentStartSlot = reservation.start_slot || 'Daytime';
        const currentEndSlot = reservation.end_slot || currentStartSlot;
        const parts = currentStart ? currentStart.split('-').map(Number) : null;

        editCalState = {
            reservationId,
            month: parts ? parts[1] : new Date().getMonth() + 1,
            year: parts ? parts[0] : new Date().getFullYear(),
            startDate: currentStart,
            endDate: currentEnd,
            startSlot: currentStartSlot,
            endSlot: currentEndSlot,
            selectingEnd: false,
            hoverDate: null,
            currentStartDate: currentStart,
            currentEndDate: currentEnd,
            currentStartSlot,
            currentEndSlot,
            originalTotal: Number(reservation.total_amount || 0),
            amountPaid: Number(reservation.amount_paid || 0),
            entranceFee: 0,
            amenities: [],
            availability: [],
            availabilityMap: {},
            sourceModal: 'unknown',
        };

        populateEditCalYear();
        syncSessionButtonsUI();
        syncEditCalNextState();

        if (editCalModalCurrent) {
            const cStartOnly = currentStart ? String(currentStart).split('T')[0].split(' ')[0] : '';
            const cEndOnly = currentEnd ? String(currentEnd).split('T')[0].split(' ')[0] : '';
            const isDiff = cEndOnly && cEndOnly !== cStartOnly;
            editCalModalCurrent.textContent = currentStart ? `Current: ${formatDateLong(currentStart)}${isDiff ? ' – ' + formatDateLong(currentEnd) : ''}` : '';
            editCalModalCurrent.hidden = !currentStart;
        }

        if (editCalStepHelp) {
            editCalStepHelp.textContent = 'Click date to set check-in';
        }

        closeEditCalendarModal();
    };

    const loadEditCalendar = async () => {
        if (!editCalGrid || !editCalTitle || !editCalState.reservationId) return;

        const { reservationId, month, year } = editCalState;
        editCalGrid.classList.add('is-loading');
        editCalTitle.textContent = new Date(year, month - 1, 1).toLocaleDateString('en-US', { month: 'long' });
        syncEditCalYearSelect();
        syncEditCalNextState();

        try {
            const url = new URL(`/staff/reservations/${reservationId}/availability`, window.location.origin);
            url.searchParams.set('month', month);
            url.searchParams.set('year', year);

            if (currentReservationData && currentReservationData.reservation_amenities && currentReservationData.reservation_amenities.length > 0) {
                const aIds = currentReservationData.reservation_amenities.map(ra => ra.amenity_id || ra.amenity?.id).filter(Boolean);
                if (aIds.length > 0) {
                    url.searchParams.set('amenity_ids', aIds.join(','));
                }
            }

            const response = await fetch(url.toString(), { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Availability request failed');

            const payload = await response.json();
            editCalState.availability = payload.availability || [];
            if (!editCalState.availabilityMap) editCalState.availabilityMap = {};
            editCalState.availability.forEach((entry) => {
                editCalState.availabilityMap[entry.date] = entry;
            });

            if (payload.amenities) editCalState.amenities = payload.amenities;
            if (payload.entrance_fee !== undefined) editCalState.entranceFee = payload.entrance_fee;
            if (payload.amount_paid !== undefined) editCalState.amountPaid = payload.amount_paid;
            if (payload.total_amount !== undefined) editCalState.originalTotal = payload.total_amount;

            syncSessionButtonsUI();
            updateEditCalendarCostSummary();
            renderEditCalendar();
        } catch (error) {
            editCalGrid.innerHTML = '<p class="edit-calendar__error p-4 text-center text-xs text-red-500">Unable to load availability. Please try again.</p>';
        } finally {
            editCalGrid.classList.remove('is-loading');
        }
    };

    const renderEditCalendar = () => {
        if (!editCalGrid) return;

        const { month, year, startDate, endDate, selectingEnd, hoverDate, startSlot, endSlot } = editCalState;
        const daysInMonth = new Date(year, month, 0).getDate();
        const leading = new Date(year, month - 1, 1).getDay();
        const today = todayISO();

        editCalGrid.innerHTML = '';

        for (let i = 0; i < leading; i++) {
            const empty = document.createElement('div');
            empty.className = 'edit-calendar__day edit-calendar__day--empty opacity-0 pointer-events-none';
            editCalGrid.appendChild(empty);
        }

        for (let d = 1; d <= daysInMonth; d++) {
            const iso = `${year}-${String(month).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
            const entry = editCalState.availabilityMap?.[iso];

            let isAvailable = false;
            let isPast = false;

            if (!selectingEnd) {
                // Step 1: Selecting Check-in date
                isAvailable = isSlotAvailableOnDate(iso, startSlot);
                isPast = entry ? Boolean(entry.is_past) : (iso < today);
            } else {
                // Step 2: Selecting Check-out date
                if (iso < startDate) {
                    isAvailable = isSlotAvailableOnDate(iso, startSlot);
                    isPast = entry ? Boolean(entry.is_past) : (iso < today);
                } else {
                    isAvailable = isRangeValidAndAvailable(startDate, iso, startSlot, endSlot);
                    isPast = false;
                }
            }

            const isStart = iso === startDate;
            const isEnd = iso === endDate;
            const isInRange = startDate && endDate && iso > startDate && iso < endDate;
            const isHoverRange = selectingEnd && hoverDate && startDate && iso > startDate && iso <= hoverDate && isRangeValidAndAvailable(startDate, hoverDate, startSlot, endSlot);

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'edit-calendar__day';
            btn.textContent = d;
            btn.setAttribute('data-date', iso);

            if (isStart && isEnd) {
                btn.classList.add('is-range-start', 'is-range-end');
            } else if (isStart) {
                btn.classList.add('is-range-start');
            } else if (isEnd) {
                btn.classList.add('is-range-end');
            } else if (isInRange) {
                btn.classList.add('is-in-range');
            } else if (isHoverRange) {
                btn.classList.add('is-range-hover');
            }

            if (!isAvailable || isPast) {
                btn.classList.add('is-disabled');
                btn.disabled = true;
                btn.setAttribute('title', isPast ? 'Past date' : 'Booked / Unavailable');
                btn.setAttribute('aria-label', `${iso} unavailable (booked)`);
            } else {
                btn.classList.add('is-available');
                btn.setAttribute('aria-label', `${iso} available`);

                // Hover preview when selecting end date
                btn.addEventListener('mouseenter', () => {
                    if (editCalState.selectingEnd && editCalState.startDate && iso >= editCalState.startDate) {
                        if (isRangeValidAndAvailable(editCalState.startDate, iso, editCalState.startSlot, editCalState.endSlot)) {
                            editCalState.hoverDate = iso;
                            document.querySelectorAll('#editCalGrid .edit-calendar__day').forEach((dayBtn) => {
                                const date = dayBtn.getAttribute('data-date');
                                if (!date) return;
                                const inHover = date > editCalState.startDate && date <= iso;
                                dayBtn.classList.toggle('is-range-hover', inHover);
                            });
                        }
                    }
                });

                // Range click handling
                btn.addEventListener('click', () => {
                    if (!editCalState.selectingEnd) {
                        // First click: select check-in date
                        editCalState.startDate = iso;
                        editCalState.endDate = iso;
                        editCalState.selectingEnd = true;
                        editCalState.hoverDate = null;
                        if (editCalStepHelp) {
                            editCalStepHelp.textContent = 'Now click check-out date (or same date for 1 day)';
                        }
                        renderEditCalendar();
                        updateEditCalendarCostSummary();
                    } else {
                        // Second click: select check-out date
                        if (iso < editCalState.startDate) {
                            // User clicked an earlier date; restart with this as start date
                            editCalState.startDate = iso;
                            editCalState.endDate = iso;
                            editCalState.selectingEnd = true;
                            editCalState.hoverDate = null;
                            if (editCalStepHelp) {
                                editCalStepHelp.textContent = 'Now click check-out date (or same date for 1 day)';
                            }
                            renderEditCalendar();
                            updateEditCalendarCostSummary();
                        } else {
                            // Check that no unavailable dates are crossed in this continuous stay
                            if (!isRangeValidAndAvailable(editCalState.startDate, iso, editCalState.startSlot, editCalState.endSlot)) {
                                window.alert('Cannot select a continuous date range crossing booked or unavailable dates. All days in the stay must be available.');
                                return;
                            }

                            editCalState.endDate = iso;
                            editCalState.selectingEnd = false;
                            editCalState.hoverDate = null;
                            if (editCalStepHelp) {
                                editCalStepHelp.textContent = 'Dates selected! Click Apply Schedule to confirm.';
                            }
                            renderEditCalendar();
                            updateEditCalendarCostSummary();
                        }
                    }
                });
            }

            editCalGrid.appendChild(btn);
        }
    };

    // Session buttons listener
    document.querySelectorAll('.session-pill-btn').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const type = btn.dataset.slotType;
            const val = btn.dataset.slotVal;
            if (type === 'start') {
                editCalState.startSlot = val;
                if (editCalState.startDate === editCalState.endDate && val === 'Nighttime' && editCalState.endSlot === 'Daytime') {
                    editCalState.endSlot = 'Nighttime';
                }
            } else if (type === 'end') {
                editCalState.endSlot = val;
                if (editCalState.startDate === editCalState.endDate && val === 'Daytime' && editCalState.startSlot === 'Nighttime') {
                    editCalState.startSlot = 'Daytime';
                }
            }

            // If current selection is no longer valid with new session slots, validate and adjust if needed
            if (editCalState.startDate && !isSlotAvailableOnDate(editCalState.startDate, editCalState.startSlot)) {
                editCalState.startDate = null;
                editCalState.endDate = null;
                editCalState.selectingEnd = false;
                if (editCalStepHelp) {
                    editCalStepHelp.textContent = 'Selected date is booked for this session. Please click an available check-in date.';
                }
            } else if (editCalState.startDate && editCalState.endDate && !isRangeValidAndAvailable(editCalState.startDate, editCalState.endDate, editCalState.startSlot, editCalState.endSlot)) {
                editCalState.endDate = editCalState.startDate;
                editCalState.selectingEnd = true;
                if (editCalStepHelp) {
                    editCalStepHelp.textContent = 'Now click check-out date (or same date for 1 day)';
                }
            }

            syncSessionButtonsUI();
            updateEditCalendarCostSummary();
            renderEditCalendar();
        });
    });

    // Apply schedule button
    editCalApplyBtn?.addEventListener('click', async () => {
        if (!editCalState.startDate) {
            window.alert('Please select an available check-in date.');
            return;
        }

        const sDate = editCalState.startDate;
        const eDate = editCalState.endDate || sDate;
        const sSlot = editCalState.startSlot || 'Daytime';
        const eSlot = editCalState.endSlot || sSlot;

        if (!isRangeValidAndAvailable(sDate, eDate, sSlot, eSlot)) {
            window.alert('Cannot apply schedule: One or more selected dates or sessions are already booked. Please choose an available date range.');
            return;
        }

        const resId = editCalState.reservationId;

        // If triggered from the first modal (Reservation Details)
        if (editCalState.sourceModal === 'detail' && resId) {
            const res = reservationData[resId];
            if (!res) return;

            const originalApplyText = editCalApplyBtn.textContent;
            editCalApplyBtn.disabled = true;
            editCalApplyBtn.textContent = 'Saving...';

            try {
                const updatedAmenities = (res.reservation_amenities || []).map(ra => ({
                    id: ra.id,
                    amenity_id: ra.amenity_id || ra.amenity?.id,
                    start_date: sDate,
                    end_date: eDate,
                    start_slot: sSlot,
                    end_slot: eSlot,
                    quantity: ra.quantity || 1,
                }));

                const payloadData = {
                    booker_name: res.booker_name,
                    email: res.email,
                    phone: res.phone,
                    reservation_date: sDate,
                    end_date: eDate,
                    start_slot: sSlot,
                    end_slot: eSlot,
                    number_of_guests: res.number_of_guests || 1,
                    status: res.status || 'Pending',
                    amenities: updatedAmenities,
                };

                const response = await fetch(`/staff/reservations/${resId}/update`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(payloadData),
                });

                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(payload.message || 'Unable to reschedule reservation.');
                }

                const updated = payload.reservation || {};

                if (reservationData[resId]) {
                    reservationData[resId] = {
                        ...reservationData[resId],
                        ...updated,
                    };
                }
                if (window.staffReservationData && window.staffReservationData[resId]) {
                    window.staffReservationData[resId] = {
                        ...window.staffReservationData[resId],
                        ...updated,
                    };
                }

                updateReservationTableRow(resId, reservationData[resId]);
                closeEditCalendarModal();
                openModal(resId);
                showSuccessModal('Reservation schedule updated successfully!');
                showToast('Reservation schedule updated successfully!', 'success');
            } catch (err) {
                window.alert(err.message || 'Unable to reschedule reservation.');
            } finally {
                editCalApplyBtn.disabled = false;
                editCalApplyBtn.textContent = originalApplyText;
            }
            return;
        }

        const oldMasterStart = document.getElementById('editReservationDate')?.value || document.getElementById('checkInReservationDate')?.value || editCalState.currentStartDate;
        const newMasterStart = sDate;
        const newMasterEnd = eDate;

        let shiftDays = 0;
        if (oldMasterStart && newMasterStart && oldMasterStart !== newMasterStart) {
            const msOld = new Date(oldMasterStart).getTime();
            const msNew = new Date(newMasterStart).getTime();
            shiftDays = Math.round((msNew - msOld) / (1000 * 60 * 60 * 24));
        }

        const editResDate = document.getElementById('editReservationDate');
        if (editResDate) editResDate.value = sDate;
        const editEndDate = document.getElementById('editEndDate');
        if (editEndDate) editEndDate.value = eDate;
        const editStartSlot = document.getElementById('editStartSlot');
        if (editStartSlot) editStartSlot.value = sSlot;
        const editEndSlot = document.getElementById('editEndSlot');
        if (editEndSlot) editEndSlot.value = eSlot;

        const checkInResDate = document.getElementById('checkInReservationDate');
        if (checkInResDate) checkInResDate.value = sDate;
        const checkInEndDate = document.getElementById('checkInEndDate');
        if (checkInEndDate) checkInEndDate.value = eDate;
        const checkInStartSlot = document.getElementById('checkInStartSlot');
        if (checkInStartSlot) checkInStartSlot.value = sSlot;
        const checkInEndSlot = document.getElementById('checkInEndSlot');
        if (checkInEndSlot) checkInEndSlot.value = eSlot;

        // Match amenity dates automatically to the new master schedule in legacy edit form if present
        const amenityItems = document.querySelectorAll('.edit-amenity-item');
        amenityItems.forEach((item) => {
            const sInput = item.querySelector('.edit-amenity-start-date');
            const eInput = item.querySelector('.edit-amenity-end-date');

            if (sInput) {
                sInput.value = newMasterStart;
                sInput.min = newMasterStart;
                sInput.max = newMasterEnd;
            }

            if (eInput) {
                eInput.value = newMasterEnd;
                eInput.min = newMasterStart;
                eInput.max = newMasterEnd;
            }
        });

        // Also update check-in modal data and amenities if check-in modal is active
        if (pendingReservationId && currentReservationData) {
            currentReservationData.reservation_date = sDate;
            currentReservationData.end_date = eDate;
            currentReservationData.start_slot = sSlot;
            currentReservationData.end_slot = eSlot;
            const continuous = calculateContinuousSlots(sDate, eDate, sSlot, eSlot);
            currentReservationData.total_days = continuous.totalDays;

            if (currentReservationData.reservation_amenities) {
                currentReservationData.reservation_amenities.forEach(ra => {
                    ra.start_date = sDate;
                    ra.end_date = eDate;
                    ra.start_slot = sSlot;
                    ra.end_slot = eSlot;

                    const amSlots = calculateContinuousSlots(ra.start_date, ra.end_date, ra.start_slot, ra.end_slot);
                    const allAm = window.staffAmenitiesData || window.ALL_AMENITIES || [];
                    const amModel = allAm.find(a => String(a.id) === String(ra.amenity_id || ra.amenity?.id));
                    const dPrice = Number(amModel?.daytime_price || 0);
                    const nPrice = Number(amModel?.nighttime_price || 0);
                    const qty = Math.max(1, parseInt(ra.quantity, 10) || 1);
                    ra.price_at_booking = ((amSlots.dayCount * dPrice) + (amSlots.nightCount * nPrice)) * qty;
                });
            }

            let newTotal = 0;
            (currentReservationData.reservation_amenities || []).forEach(ra => {
                newTotal += Number(ra.price_at_booking || 0);
            });
            const entranceFeeTotal = Number(currentReservationData?.entranceFee?.total_amount || 0);
            newTotal += entranceFeeTotal;
            currentReservationData.total_amount = newTotal;
            const paid = Number(currentReservationData.amount_paid || 0);
            currentReservationData.remaining_balance = Math.max(0, newTotal - paid);

            const sDisplay = formatDisplayDate(sDate);
            const eDisplay = formatDisplayDate(eDate);
            const days = continuous.totalDays;
            const schedSummaryEl = document.getElementById('checkInScheduleSummaryText');
            if (schedSummaryEl) {
                schedSummaryEl.textContent = `${days} Day${days > 1 ? 's' : ''} (${sSlot} Session)`;
            }
            const schedDatesEl = document.getElementById('checkInScheduleDatesText');
            if (schedDatesEl) {
                schedDatesEl.textContent = `Check-in: ${sDisplay} • Check-out: ${eDisplay}`;
            }
            const sessionBadgeEl = document.getElementById('checkInStaySessionBadge');
            if (sessionBadgeEl) {
                sessionBadgeEl.textContent = sSlot;
            }

            renderCheckInAmenities();
            updateCheckInFeeSummary();
            checkInReservationWasEdited = true;
        }

        updateEditFormScheduleCard();
        updateAmenitySelectsAvailability();
        closeEditCalendarModal();
    });

    const closeEditCalendarModal = () => {
        if (editCalendarModal) {
            editCalendarModal.classList.remove('is-open', 'flex');
            editCalendarModal.classList.add('hidden');
            editCalendarModal.setAttribute('aria-hidden', 'true');
            window.dispatchEvent(new CustomEvent('modal:closed'));
        }
    };

    const openEditCalendarModal = () => {
        if (!editCalendarModal) return;
        editCalendarModal.classList.add('is-open', 'flex');
        editCalendarModal.classList.remove('hidden');
        editCalendarModal.setAttribute('aria-hidden', 'false');
        loadEditCalendar();
    };

    editCalTrigger?.addEventListener('click', () => {
        editCalState.sourceModal = 'editform';
        openEditCalendarModal();
    });

    editCalCloseButtons.forEach((button) => {
        button.addEventListener('click', closeEditCalendarModal);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && editCalendarModal && editCalendarModal.classList.contains('is-open')) {
            closeEditCalendarModal();
        }
    }, { signal: pageSignal });

    editCalYear?.addEventListener('change', () => {
        editCalState.year = Number(editCalYear.value) || editCalState.year;
        loadEditCalendar();
    });

    editCalPrev?.addEventListener('click', () => {
        editCalState.month -= 1;
        if (editCalState.month < 1) {
            editCalState.month = 12;
            editCalState.year -= 1;
        }
        syncEditCalYearSelect();
        loadEditCalendar();
    });

    editCalNext?.addEventListener('click', () => {
        if (editCalState.month === 12 && editCalState.year >= editCalMaxYear) return;
        editCalState.month += 1;
        if (editCalState.month > 12) {
            editCalState.month = 1;
            editCalState.year += 1;
        }
        syncEditCalYearSelect();
        loadEditCalendar();
    });

    editReservationBtn?.addEventListener('click', () => {
        if (currentModalReservationId) {
            const resId = currentModalReservationId;
            closeModal();
            openCheckInModal(resId);
        }
    });

    cancelEditBtn?.addEventListener('click', closeEditForm);

    editReservationForm?.addEventListener('submit', async (e) => {
        e.preventDefault();

        const formData = new FormData(editReservationForm);
        const reservationId = formData.get('reservation_id');
        const submitButton = editReservationForm.querySelector('button[type="submit"]');

        const amenitiesPayload = Array.from(document.querySelectorAll('.edit-amenity-item')).map(item => ({
            id: item.dataset.raId,
            amenity_id: item.querySelector('.edit-amenity-select')?.value,
            start_date: item.querySelector('.edit-amenity-start-date')?.value,
            end_date: item.querySelector('.edit-amenity-end-date')?.value,
            start_slot: item.querySelector('.edit-amenity-start-slot')?.value,
            end_slot: item.querySelector('.edit-amenity-end-slot')?.value,
        }));

        showConfirmModal(
            'Save Changes',
            'Are you sure you want to save these changes to the reservation?',
            async () => {
                if (submitButton) {
                    submitButton.disabled = true;
                    submitButton.textContent = 'Saving...';
                }

                try {
                    const response = await fetch(`/staff/reservations/${reservationId}/update`, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            booker_name: formData.get('booker_name'),
                            email: formData.get('email'),
                            phone: formData.get('phone'),
                            reservation_date: formData.get('reservation_date'),
                            end_date: formData.get('end_date'),
                            start_slot: formData.get('start_slot'),
                            end_slot: formData.get('end_slot'),
                            number_of_guests: formData.get('number_of_guests'),
                            status: formData.get('status'),
                            amenities: amenitiesPayload,
                        }),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        throw new Error(payload.message || 'Unable to update reservation.');
                    }

                    const updated = payload.reservation || {};

                    // Update global reservationData cache
                    if (reservationData[reservationId]) {
                        reservationData[reservationId] = {
                            ...reservationData[reservationId],
                            ...updated,
                        };
                    }

                    // Update table row with new data
                    const fullRes = reservationData[reservationId] || { id: reservationId, ...updated };
                    updateReservationTableRow(reservationId, fullRes);

                    closeModal();
                    showSuccessModal('Reservation updated successfully!');
                } catch (error) {
                    window.alert(error.message || 'Unable to update reservation.');
                    if (submitButton) {
                        submitButton.disabled = false;
                        submitButton.textContent = 'Save Changes';
                    }
                }
            }
        );
    });

    // Refresh table functionality
    refreshTableBtn?.addEventListener('click', async () => {
        if (typeof window.refreshActivePage === 'function') {
            await window.refreshActivePage(true);
            return;
        }
        try {
            const skeletonCount = Math.min(5, Object.keys(reservationData).length || 5);
            tableBody.innerHTML = '';
            for (let i = 0; i < skeletonCount; i++) {
                const skeletonRow = document.createElement('tr');
                skeletonRow.className = 'guest-row guest-row--skeleton';
                skeletonRow.innerHTML = `
                    <td>
                        <div class="skeleton skeleton-text skeleton-text--medium"></div>
                        <div class="skeleton skeleton-text skeleton-text--short"></div>
                    </td>
                    <td>
                        <div class="skeleton skeleton-text skeleton-text--short"></div>
                    </td>
                    <td>
                        <div class="skeleton skeleton-badge"></div>
                    </td>
                    <td>
                        <div class="skeleton skeleton-text skeleton-text--short"></div>
                    </td>
                    <td>
                        <div class="skeleton skeleton-badge"></div>
                    </td>
                    <td>
                        <div class="skeleton skeleton-text skeleton-text--short"></div>
                    </td>
                    <td>
                        <div class="skeleton resv-skeleton-action"></div>
                    </td>
                `;
                tableBody.appendChild(skeletonRow);
            }

            const response = await fetch('/staff/reservations/refresh', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error('Failed to refresh reservations');
            }

            const data = await response.json();

            if (data.reservations) {
                Object.assign(reservationData, data.reservations);
                renderTableFromData(reservationData);
            } else {
                throw new Error('No reservation data received');
            }
        } catch (error) {
            console.error('Error refreshing table:', error);
            window.alert('Failed to refresh table. Please try again.');
            renderTableFromData(reservationData);
        }
    });

    checkInCloseButtons.forEach((button) => {
        button.addEventListener('click', closeCheckInModal);
    });

    const checkOutReservation = async (reservationId) => {
        try {
            // Open charge modal DIRECTLY (skip confirmation modal)
            await openChargeCheckout(reservationId, async (charges) => {
                // After charges are handled, NOW do the actual checkout
                const response = await fetch(`/staff/reservations/${reservationId}/check-out`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({}),
                });
                const payload = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(payload.message || 'Unable to check out this reservation.');

                if (window.reservationsData && window.reservationsData[reservationId]) {
                    window.reservationsData[reservationId].status = 'Completed';
                }
                const resRow = document.querySelector(`tr[data-reservation-id="${reservationId}"]`);
                if (resRow) {
                    const statusPill = resRow.querySelector('.status-pill, .badge-status');
                    if (statusPill) {
                        statusPill.textContent = 'Completed';
                        statusPill.className = 'status-pill status-pill--completed';
                    }
                }
                closeModal();
                window.dispatchEvent(new CustomEvent('app:data-mutated'));
                showToast(`Reservation #${formatReservationId(reservationId)} checked out successfully.`);
            });
        } catch (error) {
            window.alert(error.message || 'Unable to check out this reservation.');
        }
    };

    const allGuestsCheckedOut = (reservation) => {
        if (!reservation.reservation_guests || reservation.reservation_guests.length === 0) {
            return false;
        }
        return reservation.reservation_guests.every(guest => guest.checked_out_at);
    };

    const handleReservationActionClick = (event) => {
        const checkOutTrigger = event.target.closest('[data-reservation-checkout]');
        if (checkOutTrigger) {
            event.preventDefault();
            checkOutReservation(checkOutTrigger.getAttribute('data-reservation-checkout'));
            return;
        }

        const trigger = event.target.closest('[data-open-check-in-modal]');
        if (!trigger) {
            return;
        }

        if (trigger.disabled || trigger.getAttribute('disabled') !== null) {
            event.preventDefault();
            return;
        }

        event.preventDefault();
        const resId = trigger.getAttribute('data-open-check-in-modal');
        if (resId) {
            openCheckInModal(resId);
        }
    };

    modal?.addEventListener('click', handleReservationActionClick);
    document.addEventListener('click', handleReservationActionClick, { signal: pageSignal });

    checkInForm?.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (!pendingReservationId) {
            return;
        }

        const { isValid, firstInvalid } = validateCheckInMainGuestFields(true);

        if (!isValid) {
            const noticeMsg = 'Please fill out the Main Guest information (first name, last name, age, and gender) before checking in.';
            if (typeof showToast === 'function') {
                showToast(noticeMsg, 'warning');
            }
            if (typeof switchCheckInTab === 'function') {
                switchCheckInTab('checkInGuestsTab');
            }
            const mainGuestCard = document.getElementById('checkInMainGuestCard');
            if (mainGuestCard) {
                mainGuestCard.classList.add('ring-2', 'ring-inset', 'ring-amber-400', 'border-amber-400');
                mainGuestCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(() => {
                    mainGuestCard.classList.remove('ring-2', 'ring-inset', 'ring-amber-400', 'border-amber-400');
                }, 2500);
            }
            const err = document.getElementById('checkInMainGuestModalError');
            if (err) {
                err.textContent = noticeMsg;
                err.classList.remove('hidden');
            }
            if (typeof openCheckInMainGuestModal === 'function') {
                openCheckInMainGuestModal();
            }
            if (firstInvalid) {
                setTimeout(() => firstInvalid.focus(), 50);
            }
            return;
        }

        const err = document.getElementById('checkInMainGuestModalError');
        if (err) {
            err.classList.add('hidden');
        }

        // Show companion summary modal instead of directly submitting
        openCompanionSummaryModal();
    });

    const submitCheckInForm = async () => {
        if (!pendingReservationId) {
            return;
        }

        const submitButton = document.getElementById('checkInSubmitBtn') || checkInForm.querySelector('button[type="submit"]');
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.innerHTML = '<span class="inline-flex items-center gap-2"><svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg> Checking in...</span>';
        }

        const formData = new FormData(checkInForm);
        const guestMode = formData.get('check_in_guest_mode') || 'with_primary';
        const poolOpt = checkInPoolOption?.value || 'no_pool';
        const primaryHasPool = (poolOpt === 'all_paid' || poolOpt === 'all_free')
            ? true
            : (poolOpt === 'specific' ? !!checkInPrimaryGuest.has_pool_access : false);

        const primaryGuest = guestMode === 'with_primary' ? {
            first_name: checkInPrimaryGuest.first_name || formData.get('check_in_primary_guest[first_name]') || '',
            middle_name: checkInPrimaryGuest.middle_name || formData.get('check_in_primary_guest[middle_name]') || '',
            last_name: checkInPrimaryGuest.last_name || formData.get('check_in_primary_guest[last_name]') || '',
            age: checkInPrimaryGuest.age || formData.get('check_in_primary_guest[age]') || '',
            gender: checkInPrimaryGuest.gender || formData.get('check_in_primary_guest[gender]') || 'Male',
            is_foreigner: checkInPrimaryGuest.is_foreigner !== undefined ? Boolean(checkInPrimaryGuest.is_foreigner) : (formData.get('check_in_primary_guest[is_foreigner]') === '1'),
            phone: checkInPrimaryGuest.phone || formData.get('check_in_primary_guest[phone]') || '',
            email: checkInPrimaryGuest.email || formData.get('check_in_primary_guest[email]') || '',
            has_pool_access: primaryHasPool,
            amenity_id: checkInPrimaryGuest.amenity_id || formData.get('check_in_primary_guest[amenity_id]') || '',
        } : null;

        if (checkInReservationWasEdited) {
            try {
                const amenitiesPayload = (currentReservationData?.reservation_amenities || []).map(ra => ({
                    id: ra.id && !String(ra.id).startsWith('temp_') ? ra.id : null,
                    amenity_id: ra.amenity_id || ra.amenity?.id,
                    start_date: formatDateForInput(ra.start_date || currentReservationData.reservation_date),
                    end_date: formatDateForInput(ra.end_date || currentReservationData.end_date || ra.start_date || currentReservationData.reservation_date),
                    start_slot: ra.start_slot || currentReservationData.start_slot || 'Daytime',
                    end_slot: ra.end_slot || currentReservationData.end_slot || 'Daytime',
                }));

                const bName = (primaryGuest && [primaryGuest.first_name, primaryGuest.last_name].filter(Boolean).join(' ').trim()) || currentReservationData?.booker_name || 'Guest';
                const bEmail = (primaryGuest && primaryGuest.email) || currentReservationData?.email || 'guest@example.com';
                const bPhone = (primaryGuest && primaryGuest.phone) || currentReservationData?.phone || '09000000000';
                const resDate = document.getElementById('checkInReservationDate')?.value || currentReservationData?.reservation_date;
                const endDate = document.getElementById('checkInEndDate')?.value || currentReservationData?.end_date || resDate;
                const startSlot = document.getElementById('checkInStartSlot')?.value || currentReservationData?.start_slot || 'Daytime';
                const endSlot = document.getElementById('checkInEndSlot')?.value || currentReservationData?.end_slot || 'Daytime';
                const totalGuests = Math.max(1, (primaryGuest ? 1 : 0) + (getAllCheckInCompanions()?.length || 0));

                const updateRes = await fetch(`/staff/reservations/${pendingReservationId}/update`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        booker_name: bName,
                        email: bEmail,
                        phone: bPhone,
                        reservation_date: resDate,
                        end_date: endDate,
                        start_slot: startSlot,
                        end_slot: endSlot,
                        number_of_guests: totalGuests,
                        status: currentReservationData?.status || 'Confirmed',
                        amenities: amenitiesPayload,
                    }),
                });
                const updatePayload = await updateRes.json().catch(() => ({}));
                if (!updateRes.ok) {
                    throw new Error(updatePayload.message || 'Unable to update reservation details before checking in.');
                }
                if (updatePayload.reservation) {
                    if (window.staffReservationData && window.staffReservationData[pendingReservationId]) {
                        window.staffReservationData[pendingReservationId] = {
                            ...window.staffReservationData[pendingReservationId],
                            ...updatePayload.reservation,
                        };
                    }
                    if (reservationData && reservationData[pendingReservationId]) {
                        reservationData[pendingReservationId] = {
                            ...reservationData[pendingReservationId],
                            ...updatePayload.reservation,
                        };
                    }
                    currentReservationData = {
                        ...(currentReservationData || {}),
                        ...updatePayload.reservation,
                    };
                }
            } catch (err) {
                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.innerHTML = '<i class="bi bi-check2-circle text-sm"></i><span>Check In Reservation</span>';
                }
                window.alert(err.message || 'Failed to save updated reservation details before check-in.');
                return;
            }
        }

        const { entranceOpt: compEntranceOpt, total: checkInExtrasTotal } = computeCheckInEntrance();
        const checkInRemainingBalance = Number(currentReservationData?.remaining_balance || 0);
        const checkInGrandTotal = Number((checkInExtrasTotal + checkInRemainingBalance).toFixed(2));

        try {
            const response = await fetch(`/staff/reservations/${pendingReservationId}/check-in`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    guest_mode: guestMode,
                    primary_guest: primaryGuest,
                    primary_guest_id: primaryGuestToUpdate?.customer_id || null,
                    companions: getAllCheckInCompanions(),
                    entrance_option: compEntranceOpt,
                    pool_option: poolOpt,
                    include_pool: (poolOpt === 'all_paid' || poolOpt === 'specific' || poolOpt === 'all_free') ? '1' : '0',
                    total_amount_to_pay: checkInGrandTotal,
                    amount_collected: checkInGrandTotal,
                    allow_sms: document.getElementById('checkInAllowSms') ? document.getElementById('checkInAllowSms').checked : true,
                    allow_email: document.getElementById('checkInAllowEmail') ? document.getElementById('checkInAllowEmail').checked : true,
                }),
            });

            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(payload.message || 'Unable to check in this reservation.');
            }

            if (window.reservationsData && window.reservationsData[pendingReservationId]) {
                window.reservationsData[pendingReservationId].status = 'Checked In';
                window.reservationsData[pendingReservationId].payment_status = 'Paid';
                window.reservationsData[pendingReservationId].allow_sms = document.getElementById('checkInAllowSms')?.checked ?? true;
                window.reservationsData[pendingReservationId].allow_email = document.getElementById('checkInAllowEmail')?.checked ?? true;
            }
            const resRow = document.querySelector(`tr[data-reservation-id="${pendingReservationId}"]`);
            if (resRow) {
                const statusPill = resRow.querySelector('.status-pill, .badge-status');
                if (statusPill) {
                    statusPill.textContent = 'Checked In';
                    statusPill.className = 'status-pill status-pill--checked-in';
                }
                const paymentPill = resRow.querySelector('.payment-status-pill, .badge-payment');
                if (paymentPill) {
                    paymentPill.textContent = 'PAID';
                }
            }
            closeCheckInModal();
            closeCompanionSummaryModal?.();
            closeModal?.();
            window.dispatchEvent(new CustomEvent('app:data-mutated'));
            queueToast(`Reservation #${formatReservationId(pendingReservationId)} checked in successfully and marked as Paid.`);
            window.location.reload();
        } catch (error) {
            window.alert(error.message || 'Unable to check in this reservation.');
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.innerHTML = '<i class="bi bi-check2-circle text-sm"></i><span>Check In Reservation</span>';
            }
        }
    };

    // Delegated click handler on tableBody for bulletproof row clicking
    tableBody?.addEventListener('click', (e) => {
        if (e.target.closest('button') || e.target.closest('a')) return;
        const row = e.target.closest('.reservation-row');
        if (row && row.dataset.reservationId) {
            openModal(row.dataset.reservationId);
        }
    });

    rows.forEach((row) => {
        const openForRow = () => {
            openModal(row.dataset.reservationId);
        };

        row.addEventListener('click', openForRow);
        row.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openForRow();
            }
        });
    });

    const applyFilters = () => {
        const query = searchInput?.value.trim().toLowerCase() || '';
        if (searchClearBtn) {
            searchClearBtn.classList.toggle('hidden', !query);
        }
        const sortValue = sortSelect?.value || 'date-asc';
        const statusValue = statusFilter?.value || 'all';
        const checkInFromValue = checkInFrom?.value || '';
        const checkInToValue = checkInTo?.value || '';

        let filteredRows = rows.filter((row) => {
            const searchText = (row.getAttribute('data-search') || '').toLowerCase();
            const matchesSearch = !query || searchText.includes(query);
            const matchesStatus = statusValue === 'all'
                || (statusValue === 'today' && row.classList.contains('today-reservation'))
                || (statusValue === 'past' && (row.classList.contains('past-reservation') || row.getAttribute('data-is-past') === '1'))
                || row.getAttribute('data-status') === statusValue;
            const reservationDate = row.getAttribute('data-reservation-date') || '';
            const matchesCheckInFrom = !checkInFromValue || !reservationDate || reservationDate >= checkInFromValue;
            const matchesCheckInTo = !checkInToValue || !reservationDate || reservationDate <= checkInToValue;
            return matchesSearch && matchesStatus && matchesCheckInFrom && matchesCheckInTo;
        });

        filteredRows.sort((left, right) => {
            const leftName = (left.getAttribute('data-booker-name') || '').trim().toLowerCase();
            const rightName = (right.getAttribute('data-booker-name') || '').trim().toLowerCase();
            const leftDate = left.getAttribute('data-reservation-date') || '';
            const rightDate = right.getAttribute('data-reservation-date') || '';
            const leftAmount = Number(left.getAttribute('data-total-amount') || 0);
            const rightAmount = Number(right.getAttribute('data-total-amount') || 0);

            switch (sortValue) {
                case 'date-desc':
                    return rightDate.localeCompare(leftDate);
                case 'name-asc':
                    return leftName.localeCompare(rightName);
                case 'name-desc':
                    return rightName.localeCompare(leftName);
                case 'amount-desc':
                    return rightAmount - leftAmount;
                case 'date-asc':
                default:
                    return leftDate.localeCompare(rightDate);
            }
        });

        rows.forEach((row) => {
            row.classList.add('is-hidden');
            row.style.display = 'none';
        });

        filteredRows.forEach((row) => {
            row.classList.remove('is-hidden');
            row.style.display = '';
            tableBody.appendChild(row);
        });

        if (resultsCount) {
            resultsCount.textContent = `Showing ${filteredRows.length} of ${rows.length} reservation${rows.length === 1 ? '' : 's'}`;
        }
    };

    [searchInput, sortSelect, statusFilter, checkInFrom, checkInTo].forEach((control) => {
        control?.addEventListener('input', applyFilters);
        control?.addEventListener('change', applyFilters);
    });

    clearButton?.addEventListener('click', () => {
        if (searchInput) searchInput.value = '';
        if (searchClearBtn) searchClearBtn.classList.add('hidden');
        if (sortSelect) sortSelect.value = 'date-asc';
        if (statusFilter) statusFilter.value = 'all';
        if (checkInFrom) checkInFrom.value = '';
        if (checkInTo) checkInTo.value = '';
        applyFilters();
    });

    searchClearBtn?.addEventListener('click', () => {
        if (searchInput) {
            searchInput.value = '';
            searchInput.focus();
        }
        if (searchClearBtn) searchClearBtn.classList.add('hidden');
        applyFilters();
    });

    document.addEventListener('keydown', (e) => {
        const isCmdOrCtrl = e.metaKey || e.ctrlKey;
        if ((isCmdOrCtrl && e.key.toLowerCase() === 'k') || (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName))) {
            e.preventDefault();
            searchInput?.focus();
            searchInput?.select();
        }
    }, { signal: pageSignal });

    // Filters are permanently visible and never toggle off
    if (filterPanel) {
        filterPanel.removeAttribute('hidden');
        filterPanel.classList.remove('guest-toolbar--collapsed');
    }

    // ------------------------------------------------------------
    // Live clock + session badge (park settings come from data-park-settings)
    // ------------------------------------------------------------
    const resvMetricsEl = document.querySelector('.resv-metrics');
    const resvDateEl = document.getElementById('resvDate');
    const resvTimeEl = document.getElementById('resvTime');
    const resvSessionEl = document.getElementById('resvSession');
    let resvParkSettings = {};
    try {
        resvParkSettings = JSON.parse(resvMetricsEl?.dataset.parkSettings || '{}');
    } catch (e) { /* ignore */ }

    const updateResvClock = () => {
        const now = new Date();
        if (resvDateEl) {
            resvDateEl.textContent = now.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
        }
        if (resvTimeEl) {
            resvTimeEl.textContent = now.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
        }
        if (resvSessionEl && resvParkSettings.nighttime_start && resvParkSettings.nighttime_end) {
            const cur = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
            const { nighttime_start: ns, nighttime_end: ne } = resvParkSettings;
            let period = 'Daytime';
            if (ns <= ne) {
                if (cur >= ns && cur <= ne) period = 'Nighttime';
            } else {
                if (cur >= ns || cur <= ne) period = 'Nighttime';
            }
            const label = period === 'Nighttime' ? 'OVERNIGHT' : period.toUpperCase();
            if (resvSessionEl.textContent !== label) {
                resvSessionEl.textContent = label;
                resvSessionEl.className = `resv-metric__badge resv-metric__badge--${period.toLowerCase()}`;
            }
        }
    };
    // Clear any previous timer so SPA re-inits don't stack intervals
    if (window.__resvClockTimer) clearInterval(window.__resvClockTimer);
    window.__resvClockTimer = setInterval(updateResvClock, 1000);
    updateResvClock();

    // ------------------------------------------------------------
    // CSV export (exports the currently visible/filtered rows)
    // ------------------------------------------------------------
    const exportCsvBtn = document.getElementById('exportCsvBtn');
    exportCsvBtn?.addEventListener('click', () => {
        const visibleRows = Array.from(document.querySelectorAll('#reservationTableBody .reservation-row'))
            .filter(row => row.style.display !== 'none');
        if (!visibleRows.length) {
            window.alert('No reservations to export.');
            return;
        }
        const header = ['Reservation ID', 'Main Guest', 'Email', 'Reservation Date', 'Session', 'Guests', 'Status', 'Amount'];
        const body = visibleRows.map(row => {
            const cells = row.querySelectorAll('td');
            return [
                `#${row.dataset.reservationId || ''}`,
                row.dataset.bookerName || '',
                row.dataset.email || '',
                cells[2]?.textContent.trim() || '',
                (cells[3]?.textContent || '').replace(/\s+/g, ' ').trim(),
                cells[4]?.textContent.trim() || '',
                cells[5]?.textContent.trim() || '',
                cells[6]?.textContent.trim() || '',
            ];
        });
        const csv = [header, ...body]
            .map(row => row.map(value => `"${String(value ?? '').replace(/"/g, '""')}"`).join(','))
            .join('\n');
        const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `reservations-${new Date().toISOString().slice(0, 10)}.csv`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    });

    // ------------------------------------------------------------
    // Add Walk-in → Check-Ins page (where walk-in guests are created)
    // ------------------------------------------------------------
    document.getElementById('addWalkInBtn')?.addEventListener('click', () => {
        window.location.href = '/staff/check-ins';
    });

    // ============================================================
    // Temporary Reservation Rescheduling System (PhilSMS Integration)
    // ============================================================
    const reschedRequestsModal = document.getElementById('reschedRequestsModal');
    const requestReschedModal = document.getElementById('requestReschedModal');
    const declineReschedModal = document.getElementById('declineReschedModal');
    const processRefundModal = document.getElementById('processRefundModal');
    const reschedRequestsBadge = document.getElementById('reschedRequestsBadge');

    let currentReschedFilter = 'submitted';
    let currentReschedTypeFilter = 'all';
    let allReschedRequestsCache = null;
    let allReschedCountsCache = null;
    let reschedPrefetchPromise = null;

    let currentReschedSmsContext = { bookerName: 'Guest', formattedResId: '000', contactNum: '09383763722' };
    let isSendingReschedSms = false;

    const buildReschedSmsTemplate = (templateKey, ctx = currentReschedSmsContext) => {
        const { bookerName, formattedResId, contactNum } = ctx;
        const reasonMap = {
            rain_flood: 'We regret to inform you that the park will not be available on your scheduled date due to heavy rain and flooding conditions.',
            amenity_unavailable: 'We regret to inform you that your reserved amenity is temporarily unavailable on your scheduled date.',
            park_closed: 'We regret to inform you that Hinaguan Nature Park will be closed on your scheduled date.',
            maintenance: 'We regret to inform you that your scheduled visit is affected by urgent park maintenance and safety works.',
            default: 'We regret to inform you that the park will not be available on your scheduled date due to unfavorable weather conditions.',
        };
        const reasonText = reasonMap[templateKey] || reasonMap.default;

        return `Hi ${bookerName},\n\n` +
            `This is from Hinaguan Nature Park regarding your reservation #${formattedResId}.\n\n` +
            `${reasonText}\n\n` +
            `You may choose a new preferred date or request a 50% refund using the link below.\n` +
            `Please note: the link will be available within 24 hours.\n\n` +
            `For further assistance, you may also call us at 📞 ${contactNum}.\n\n` +
            `Thank you for your kind understanding and continued support.\n\n` +
            `{link}`;
    };

    const setReschedPhoneEditMode = (editing) => {
        const phoneInput = document.getElementById('sendReschedPhone');
        const toggleBtn = document.getElementById('toggleEditReschedPhoneBtn');
        if (!phoneInput || !toggleBtn) return;

        toggleBtn.dataset.editing = editing ? 'true' : 'false';
        phoneInput.disabled = !editing;

        if (editing) {
            toggleBtn.innerHTML = '<i class="bi bi-check-lg"></i><span>Save</span>';
            toggleBtn.className = 'shrink-0 inline-flex items-center gap-1.5 px-3 py-2 text-xs font-bold rounded-xl border border-emerald-600 bg-emerald-600 text-white hover:bg-emerald-700 cursor-pointer transition-all';
            phoneInput.focus();
            phoneInput.select();
        } else {
            toggleBtn.innerHTML = '<i class="bi bi-pencil-square"></i><span>Edit</span>';
            toggleBtn.className = 'shrink-0 inline-flex items-center gap-1.5 px-3 py-2 text-xs font-bold rounded-xl border border-slate-300 dark:border-white/15 bg-white dark:bg-white/10 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/15 cursor-pointer transition-all';
        }
    };

    const setReschedSendingState = (sending) => {
        isSendingReschedSms = Boolean(sending);
        const submitBtn = document.getElementById('submitSendReschedBtn');
        const toggleBtn = document.getElementById('toggleEditReschedPhoneBtn');
        const messageEl = document.getElementById('sendReschedMessage');

        if (submitBtn) {
            submitBtn.disabled = isSendingReschedSms;
            submitBtn.classList.toggle('opacity-70', isSendingReschedSms);
            submitBtn.classList.toggle('cursor-not-allowed', isSendingReschedSms);
        }
        if (toggleBtn) {
            toggleBtn.disabled = isSendingReschedSms;
            toggleBtn.classList.toggle('opacity-50', isSendingReschedSms);
            toggleBtn.classList.toggle('pointer-events-none', isSendingReschedSms);
        }
        if (messageEl) {
            messageEl.readOnly = isSendingReschedSms;
        }
        document.querySelectorAll('.resched-sms-template-btn').forEach(btn => {
            btn.disabled = isSendingReschedSms;
            btn.classList.toggle('opacity-50', isSendingReschedSms);
            btn.classList.toggle('pointer-events-none', isSendingReschedSms);
        });
        document.querySelectorAll('[data-close-request-resched-modal="true"]').forEach(el => {
            if ('disabled' in el) el.disabled = isSendingReschedSms;
            el.classList.toggle('opacity-50', isSendingReschedSms);
            el.classList.toggle('pointer-events-none', isSendingReschedSms);
        });
    };

    // Open Send Reschedule SMS Modal
    const openRequestReschedModal = (reservation) => {
        if (!reservation) return;
        const resId = reservation.id;
        const bookerName = reservation.booker_name || 'Guest';

        const idInput = document.getElementById('sendReschedReservationId');
        const bookerEl = document.getElementById('sendReschedBookerName');
        const badgeEl = document.getElementById('sendReschedIdBadge');
        const dateEl = document.getElementById('sendReschedCurrentDate');
        const sessionEl = document.getElementById('sendReschedSession');
        const phoneInput = document.getElementById('sendReschedPhone');
        const messageInput = document.getElementById('sendReschedMessage');
        const prefixEl = document.getElementById('sendReschedPrefixPreview');
        const modalTitle = document.getElementById('requestReschedModalTitle');
        const submitBtn = document.getElementById('submitSendReschedBtn');
        const activeNotice = document.getElementById('sendReschedActiveNotice');
        const activeLinkInput = document.getElementById('sendReschedActiveLinkInput');
        const activeExpiryText = document.getElementById('sendReschedActiveExpiryText');

        if (idInput) idInput.value = resId;
        if (bookerEl) bookerEl.textContent = bookerName;
        if (badgeEl) badgeEl.textContent = `#${formatReservationId(resId)}`;
        if (dateEl) dateEl.textContent = reservation.reservation_date ? String(reservation.reservation_date).split('T')[0] : '—';
        if (sessionEl) sessionEl.textContent = `${reservation.start_slot || 'Daytime'} - ${reservation.end_slot || 'Daytime'}`;

        // Ensure phone starts with 09 (Philippine mobile standard) and starts disabled
        if (phoneInput) {
            phoneInput.value = formatPhilippinePhone(reservation.phone) || '';
        }
        setReschedPhoneEditMode(false);

        const activeResched = reservation.active_reschedule_request;
        if (activeResched && activeResched.is_submitted) {
            showToast(
                `Cannot send another link: Reservation #${formatReservationId(resId)} already has an active ${activeResched.request_type === 'refund' ? '50% refund' : 'reschedule'} request submitted by the guest awaiting staff confirmation. Please review or confirm the existing request first.`,
                'warning'
            );
            const tabToOpen = activeResched.request_type === 'refund' ? 'refund' : 'submitted';
            if (typeof window.openReschedRequestsModalWithTab === 'function') {
                window.openReschedRequestsModalWithTab(tabToOpen);
            }
            return;
        }

        const hasActiveLink = !!(activeResched && activeResched.url && !activeResched.is_submitted);
        const contactNum = window.PARK_CONTACT_NUMBER || '09383763722';
        const formattedResId = formatReservationId(resId);
        currentReschedSmsContext = { bookerName, formattedResId, contactNum };

        const defaultSmsMessage = buildReschedSmsTemplate('default', currentReschedSmsContext);
        document.querySelectorAll('.resched-sms-template-btn').forEach(btn => {
            btn.classList.remove('border-emerald-600', 'bg-emerald-50', 'text-emerald-800', 'dark:bg-emerald-950/50', 'dark:text-emerald-300');
        });

        if (hasActiveLink) {
            if (activeNotice) activeNotice.classList.remove('hidden');
            if (activeLinkInput) activeLinkInput.value = activeResched.url;
            if (activeExpiryText) {
                activeExpiryText.textContent = activeResched.expires_human
                    ? `Expires ${activeResched.expires_human}`
                    : (activeResched.expires_at_formatted ? `Valid until ${activeResched.expires_at_formatted}` : 'Expires in 24 hours');
            }
            if (modalTitle) modalTitle.textContent = 'Resend Reschedule / Refund Link (SMS)';
            if (submitBtn) submitBtn.innerHTML = '<i class="bi bi-arrow-repeat text-xs mr-1.5"></i><span>Send Link Again (SMS)</span>';
            if (messageInput) {
                messageInput.value = defaultSmsMessage;
            }
        } else {
            if (activeNotice) activeNotice.classList.add('hidden');
            if (modalTitle) modalTitle.textContent = 'Send Reschedule / Refund Link (SMS)';
            if (submitBtn) submitBtn.innerHTML = '<i class="bi bi-send-fill text-xs mr-1.5"></i><span>Send Reschedule SMS</span>';
            if (messageInput) {
                messageInput.value = defaultSmsMessage;
            }
        }

        if (prefixEl) prefixEl.textContent = `Hi ${bookerName}, regarding reservation #${formattedResId}`;

        const errAlert = document.getElementById('sendReschedErrorAlert');
        if (errAlert) {
            errAlert.classList.add('hidden');
            errAlert.textContent = '';
        }

        if (requestReschedModal) {
            requestReschedModal.classList.add('is-open');
            requestReschedModal.classList.remove('hidden');
            requestReschedModal.style.display = 'flex';
            requestReschedModal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('overflow-hidden');
        }
    };
    window.openRequestReschedModal = openRequestReschedModal;

    const closeRequestReschedModal = (force = false) => {
        if (isSendingReschedSms && !force) return;
        if (requestReschedModal) {
            requestReschedModal.classList.remove('is-open');
            requestReschedModal.classList.add('hidden');
            requestReschedModal.style.display = 'none';
            requestReschedModal.setAttribute('aria-hidden', 'true');
            const anyOpen = document.querySelectorAll('.guest-modal.is-open').length > 0;
            if (!anyOpen) {
                document.body.classList.remove('overflow-hidden');
            }
            window.dispatchEvent(new CustomEvent('modal:closed'));
        }
    };

    document.querySelectorAll('[data-close-request-resched-modal="true"]').forEach(btn => {
        btn.addEventListener('click', () => closeRequestReschedModal(false));
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && isSendingReschedSms && requestReschedModal?.classList.contains('is-open')) {
            e.preventDefault();
            e.stopPropagation();
        }
    }, true);

    // Edit / Save recipient mobile number toggle
    const toggleEditReschedPhoneBtn = document.getElementById('toggleEditReschedPhoneBtn');
    toggleEditReschedPhoneBtn?.addEventListener('click', () => {
        if (isSendingReschedSms) return;
        const isEditing = toggleEditReschedPhoneBtn.dataset.editing === 'true';
        const phoneEl = document.getElementById('sendReschedPhone');
        const errAlert = document.getElementById('sendReschedErrorAlert');

        if (!isEditing) {
            setReschedPhoneEditMode(true);
            return;
        }

        const val = (phoneEl?.value || '').trim();
        const cleanDigits = val.replace(/\D/g, '');
        if (!cleanDigits.startsWith('09') || cleanDigits.length !== 11) {
            if (errAlert) {
                errAlert.textContent = 'Please enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 09123456789).';
                errAlert.classList.remove('hidden');
            }
            phoneEl?.focus();
            return;
        }
        if (phoneEl) phoneEl.value = cleanDigits;
        if (errAlert) errAlert.classList.add('hidden');
        setReschedPhoneEditMode(false);
    });

    // Quick Reason Template chips
    document.querySelectorAll('.resched-sms-template-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            if (isSendingReschedSms) return;
            const tplKey = btn.getAttribute('data-template') || 'default';
            const messageInput = document.getElementById('sendReschedMessage');
            if (messageInput) {
                messageInput.value = buildReschedSmsTemplate(tplKey, currentReschedSmsContext);
            }
            document.querySelectorAll('.resched-sms-template-btn').forEach(b => {
                b.classList.remove('border-emerald-600', 'bg-emerald-50', 'text-emerald-800', 'dark:bg-emerald-950/50', 'dark:text-emerald-300');
            });
            btn.classList.add('border-emerald-600', 'bg-emerald-50', 'text-emerald-800', 'dark:bg-emerald-950/50', 'dark:text-emerald-300');
        });
    });

    // Auto-normalize phone input to 09 format when typing/pasting
    const sendReschedPhoneEl = document.getElementById('sendReschedPhone');
    sendReschedPhoneEl?.addEventListener('input', (e) => {
        let val = e.target.value.trim();
        if (val.startsWith('+63')) {
            val = '0' + val.slice(3).trim();
        } else if (val.startsWith('639')) {
            val = '0' + val.slice(2).trim();
        }
        e.target.value = val;
    });

    // Send Reschedule SMS submission (with confirmation modal & uninterruptable lock)
    const submitSendReschedBtn = document.getElementById('submitSendReschedBtn');
    submitSendReschedBtn?.addEventListener('click', () => {
        if (isSendingReschedSms) return;
        const resId = document.getElementById('sendReschedReservationId')?.value;
        const phone = document.getElementById('sendReschedPhone')?.value.trim();
        const message = document.getElementById('sendReschedMessage')?.value.trim();
        const errAlert = document.getElementById('sendReschedErrorAlert');

        if (!phone) {
            if (errAlert) {
                errAlert.textContent = 'Please enter the booker mobile number starting with 09.';
                errAlert.classList.remove('hidden');
            }
            return;
        }

        const cleanDigits = phone.replace(/\D/g, '');
        if (!cleanDigits.startsWith('09') || cleanDigits.length < 11) {
            if (errAlert) {
                errAlert.textContent = 'Please enter a valid 11-digit Philippine mobile number starting with 09 (e.g. 09123456789).';
                errAlert.classList.remove('hidden');
            }
            return;
        }

        if (!message) {
            if (errAlert) {
                errAlert.textContent = 'Please enter the SMS message content.';
                errAlert.classList.remove('hidden');
            }
            return;
        }

        if (errAlert) errAlert.classList.add('hidden');
        setReschedPhoneEditMode(false);

        showConfirmModal(
            'Send Reschedule SMS',
            `Send reschedule & 50% refund SMS to ${cleanDigits} for Reservation #${formatReservationId(resId)}? Once started, sending cannot be cancelled until finished.`,
            async () => {
                setReschedSendingState(true);
                const originalHtml = submitSendReschedBtn.innerHTML;
                submitSendReschedBtn.innerHTML = '<i class="bi bi-arrow-repeat animate-spin mr-1"></i> Sending SMS...';

                try {
                    const response = await fetch(`/staff/reservations/${resId}/send-reschedule-request`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ phone: cleanDigits, message }),
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        if (data.active_reschedule_request) {
                            if (window.staffReservationData && window.staffReservationData[resId]) {
                                window.staffReservationData[resId].active_reschedule_request = data.active_reschedule_request;
                            }
                            if (reservationData && reservationData[resId]) {
                                reservationData[resId].active_reschedule_request = data.active_reschedule_request;
                            }
                            if (currentReservationData && currentReservationData.id == resId) {
                                currentReservationData.active_reschedule_request = data.active_reschedule_request;
                            }
                        }
                        setReschedSendingState(false);
                        closeConfirmModal(true);
                        closeRequestReschedModal(true);
                        closeModal();
                        showSuccessModal(data.message || (data.is_resend ? `Active link still valid. Resent via SMS to ${cleanDigits}!` : `Temporary rescheduling link generated and SMS sent to ${cleanDigits}!`));
                        fetchReschedBadgeCount();
                    } else {
                        if (errAlert) {
                            errAlert.textContent = data.message || 'Failed to send reschedule request. Please try again.';
                            errAlert.classList.remove('hidden');
                            errAlert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        }
                    }
                } catch (err) {
                    console.error('Error sending reschedule request:', err);
                    if (errAlert) {
                        errAlert.textContent = 'A network error occurred while connecting to the SMS service.';
                        errAlert.classList.remove('hidden');
                        errAlert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                } finally {
                    setReschedSendingState(false);
                    submitSendReschedBtn.innerHTML = originalHtml;
                }
            },
            { confirmText: 'Yes, Send SMS', loadingText: 'Sending SMS...' }
        );
    });

    // Copy active link button inside requestReschedModal notice
    const copyActiveReschedLinkBtn = document.getElementById('copyActiveReschedLinkBtn');
    copyActiveReschedLinkBtn?.addEventListener('click', async () => {
        const linkInput = document.getElementById('sendReschedActiveLinkInput');
        const url = linkInput?.value?.trim();
        if (!url) return;
        try {
            await navigator.clipboard.writeText(url);
            const icon = document.getElementById('copyActiveIcon');
            const text = document.getElementById('copyActiveLinkText');
            if (icon) icon.className = 'bi bi-check2';
            if (text) text.textContent = 'Copied!';
            copyActiveReschedLinkBtn.classList.add('bg-emerald-600');
            copyActiveReschedLinkBtn.classList.remove('bg-amber-600');
            setTimeout(() => {
                if (icon) icon.className = 'bi bi-clipboard';
                if (text) text.textContent = 'Copy';
                copyActiveReschedLinkBtn.classList.remove('bg-emerald-600');
                copyActiveReschedLinkBtn.classList.add('bg-amber-600');
            }, 2000);
            showToast('Active reschedule link copied to clipboard!', 'success');
        } catch (err) {
            console.error('Clipboard copy error:', err);
            prompt('Copy active reschedule link:', url);
        }
    });

    // Reschedule Requests List Modal handlers
    const openReschedRequestsModal = () => {
        if (reschedRequestsModal) {
            reschedRequestsModal.classList.add('is-open');
            reschedRequestsModal.classList.remove('hidden');
            reschedRequestsModal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('overflow-hidden');
            if (allReschedRequestsCache !== null) {
                renderRescheduleRequestsTable();
                loadRescheduleRequests(currentReschedFilter, { silent: true });
            } else {
                loadRescheduleRequests(currentReschedFilter);
            }
        }
    };
    window.openReschedRequestsModal = openReschedRequestsModal;

    const openReschedRequestsModalWithTab = (tabName = 'submitted') => {
        const filterSelect = document.getElementById('reschedStatusFilter');
        const typeSelect = document.getElementById('reschedTypeFilter');
        if (tabName === 'refund') {
            if (filterSelect) filterSelect.value = 'all';
            if (typeSelect) typeSelect.value = 'refund';
            currentReschedFilter = 'all';
            currentReschedTypeFilter = 'refund';
        } else {
            if (filterSelect) filterSelect.value = tabName;
            if (typeSelect) typeSelect.value = 'all';
            currentReschedFilter = tabName;
            currentReschedTypeFilter = 'all';
        }
        openReschedRequestsModal();
    };
    window.openReschedRequestsModalWithTab = openReschedRequestsModalWithTab;

    const closeReschedRequestsModal = () => {
        if (reschedRequestsModal) {
            reschedRequestsModal.classList.remove('is-open');
            reschedRequestsModal.classList.add('hidden');
            reschedRequestsModal.setAttribute('aria-hidden', 'true');
            const anyOpen = document.querySelectorAll('.guest-modal.is-open').length > 0;
            if (!anyOpen) {
                document.body.classList.remove('overflow-hidden');
            }
            window.dispatchEvent(new CustomEvent('modal:closed'));
        }
    };

    document.getElementById('reschedRequestsBtn')?.addEventListener('click', openReschedRequestsModal);
    document.querySelectorAll('[data-close-resched-requests-modal="true"]').forEach(btn => {
        btn.addEventListener('click', closeReschedRequestsModal);
    });
    document.getElementById('refreshReschedRequestsBtn')?.addEventListener('click', () => {
        loadRescheduleRequests(currentReschedFilter);
    });

    // Status & Type filter dropdowns in Reschedule Requests modal
    const reschedStatusFilter = document.getElementById('reschedStatusFilter');
    if (reschedStatusFilter) {
        reschedStatusFilter.value = currentReschedFilter;
        reschedStatusFilter.addEventListener('change', () => {
            currentReschedFilter = reschedStatusFilter.value || 'submitted';
            if (allReschedRequestsCache !== null) {
                renderRescheduleRequestsTable();
            } else {
                loadRescheduleRequests(currentReschedFilter);
            }
        });
    }

    const reschedTypeFilter = document.getElementById('reschedTypeFilter');
    if (reschedTypeFilter) {
        reschedTypeFilter.value = currentReschedTypeFilter;
        reschedTypeFilter.addEventListener('change', () => {
            currentReschedTypeFilter = reschedTypeFilter.value || 'all';
            if (allReschedRequestsCache !== null) {
                renderRescheduleRequestsTable();
            } else {
                loadRescheduleRequests(currentReschedFilter);
            }
        });
    }

    const reschedRequestDetailModal = document.getElementById('reschedRequestDetailModal');
    let reschedRequestsById = {};

    const getReschedStatusInfo = (req) => {
        const isSub = req.status === 'submitted';
        const isApp = req.status === 'approved';
        const isDec = req.status === 'declined';
        const isExp = req.status === 'expired' || req.is_expired;

        if (req.is_refund) {
            if (isSub) {
                return {
                    label: 'Awaiting Refund',
                    badge: `<span class="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-800/40 dark:bg-amber-950/30 dark:text-amber-300">Awaiting Refund</span>`,
                };
            }
            if (isApp) {
                return {
                    label: 'Refund Sent',
                    badge: `<span class="inline-flex items-center rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 dark:border-emerald-800/40 dark:bg-emerald-950/30 dark:text-emerald-300">Refund Sent</span>`,
                };
            }
            if (isDec) {
                return {
                    label: 'Declined',
                    badge: `<span class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-2 py-0.5 text-[11px] font-semibold text-red-700 dark:border-red-800/40 dark:bg-red-950/30 dark:text-red-300">Declined</span>`,
                };
            }
            return {
                label: 'Expired',
                badge: `<span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-300">Expired</span>`,
            };
        }

        if (isSub) {
            return {
                label: 'Awaiting Action',
                badge: `<span class="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-800/40 dark:bg-amber-950/30 dark:text-amber-300">Awaiting Action</span>`,
            };
        }
        if (isApp) {
            return {
                label: 'Approved',
                badge: `<span class="inline-flex items-center rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 dark:border-emerald-800/40 dark:bg-emerald-950/30 dark:text-emerald-300">Approved</span>`,
            };
        }
        if (isDec) {
            return {
                label: 'Declined',
                badge: `<span class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-2 py-0.5 text-[11px] font-semibold text-red-700 dark:border-red-800/40 dark:bg-red-950/30 dark:text-red-300">Declined</span>`,
            };
        }
        if (isExp) {
            return {
                label: 'Expired',
                badge: `<span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-300">Expired</span>`,
            };
        }
        return {
            label: 'Link Sent (24h)',
            badge: `<span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-semibold text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-300">Link Sent (24h)</span>`,
        };
    };

    const closeReschedDetailModal = () => {
        if (!reschedRequestDetailModal) return;
        reschedRequestDetailModal.classList.remove('is-open');
        reschedRequestDetailModal.classList.add('hidden');
        reschedRequestDetailModal.setAttribute('aria-hidden', 'true');
        const anyOpen = document.querySelectorAll('.guest-modal.is-open').length > 0;
        if (!anyOpen) {
            document.body.classList.remove('overflow-hidden');
        }
        window.dispatchEvent(new CustomEvent('modal:closed'));
    };

    document.querySelectorAll('[data-close-resched-detail-modal="true"]').forEach(btn => {
        btn.addEventListener('click', closeReschedDetailModal);
    });

    const openReschedDetailModal = (req) => {
        if (!reschedRequestDetailModal || !req) return;

        const idEl = document.getElementById('reschedDetailId');
        const titleEl = document.getElementById('reschedDetailTitle');
        const subtitleEl = document.getElementById('reschedDetailSubtitle');
        const statusEl = document.getElementById('reschedDetailStatusBadge');
        const bodyEl = document.getElementById('reschedDetailBody');
        const footerEl = document.getElementById('reschedDetailFooter');

        const statusInfo = getReschedStatusInfo(req);
        const phoneDisplay = formatPhilippinePhone(req.phone);
        const isSub = req.status === 'submitted';

        if (idEl) idEl.textContent = `#${formatReservationId(req.reservation_id)}`;
        if (titleEl) titleEl.textContent = req.booker_name || 'Guest';
        if (subtitleEl) subtitleEl.textContent = `${req.is_refund ? '50% Downpayment Refund Request' : 'Reservation Reschedule Request'} • ${phoneDisplay}`;
        if (statusEl) statusEl.innerHTML = statusInfo.badge;

        if (bodyEl) {
            if (req.is_refund) {
                bodyEl.innerHTML = `
                    <div class="overflow-hidden rounded-lg border border-slate-200 dark:border-white/10 divide-y divide-slate-100 dark:divide-white/10">
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5 bg-slate-50/60 dark:bg-white/[0.02]">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Request Type</span>
                            <span class="col-span-2 font-semibold text-slate-900 dark:text-white">50% Downpayment Refund</span>
                        </div>
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">50% Refund Amount</span>
                            <div class="col-span-2">
                                <span class="font-bold text-slate-900 dark:text-white text-sm">${escapeHtml(req.refund_amount_formatted)}</span>
                                <span class="text-slate-400 ml-1">(Downpayment: ${escapeHtml(req.amount_paid_formatted || req.total_amount_formatted)})</span>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Receiving E-Wallet</span>
                            <div class="col-span-2 flex items-center gap-2 flex-wrap">
                                <span class="font-semibold text-slate-900 dark:text-white">${escapeHtml(req.ewallet_provider)} &bull;</span>
                                <span class="font-mono font-semibold text-slate-900 dark:text-white">${escapeHtml(req.ewallet_account_number)}</span>
                                <button type="button" class="btn-copy-ewallet inline-flex items-center gap-1 rounded border border-slate-300 bg-white px-2 py-0.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10 cursor-pointer" data-copy-text="${escapeHtml(req.ewallet_account_number)}">
                                    <i class="bi bi-clipboard"></i> Copy
                                </button>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Account Name</span>
                            <span class="col-span-2 font-semibold text-slate-900 dark:text-white">${escapeHtml(req.ewallet_account_name)}</span>
                        </div>
                        ${req.reason ? `
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Guest Reason</span>
                            <span class="col-span-2 text-slate-700 dark:text-slate-200">&ldquo;${escapeHtml(req.reason)}&rdquo;</span>
                        </div>` : ''}
                        ${req.refund_reference_number ? `
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Disbursed Ref #</span>
                            <span class="col-span-2 font-mono font-semibold text-slate-900 dark:text-white">${escapeHtml(req.refund_reference_number)}</span>
                        </div>` : ''}
                        ${req.approved_at ? `
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Disbursed By</span>
                            <span class="col-span-2 text-slate-800 dark:text-slate-200">${escapeHtml(req.approver_name || 'Staff')} (${escapeHtml(req.approved_at)})</span>
                        </div>` : ''}
                        ${req.decline_reason ? `
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Decline Reason</span>
                            <span class="col-span-2 text-red-600 dark:text-red-400">&ldquo;${escapeHtml(req.decline_reason)}&rdquo;</span>
                        </div>` : ''}
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5 bg-slate-50/60 dark:bg-white/[0.02]">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Submitted</span>
                            <span class="col-span-2 text-slate-600 dark:text-slate-300">${escapeHtml(req.created_at)} (${escapeHtml(req.created_at_human)})</span>
                        </div>
                    </div>
                `;
            } else {
                const amenitiesList = (req.amenities || []).length
                    ? (req.amenities || []).map(a => `<span class="inline-flex rounded border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] font-medium text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-200">${escapeHtml(a)}</span>`).join(' ')
                    : '<span class="text-slate-400">—</span>';

                bodyEl.innerHTML = `
                    <div class="overflow-hidden rounded-lg border border-slate-200 dark:border-white/10 divide-y divide-slate-100 dark:divide-white/10">
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5 bg-slate-50/60 dark:bg-white/[0.02]">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Request Type</span>
                            <span class="col-span-2 font-semibold text-slate-900 dark:text-white">Date Reschedule</span>
                        </div>
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Original Date</span>
                            <span class="col-span-2 font-semibold text-slate-900 dark:text-white">${escapeHtml(req.original_date)}</span>
                        </div>
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Requested New Date</span>
                            <span class="col-span-2 font-semibold ${isSub ? 'text-[#155e3c] dark:text-emerald-400' : 'text-slate-900 dark:text-white'}">
                                ${req.requested_date !== '—' ? escapeHtml(req.requested_date) : '<span class="italic text-slate-400 font-normal">Waiting for guest to submit</span>'}
                            </span>
                        </div>
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Amenities</span>
                            <div class="col-span-2 flex flex-wrap gap-1">${amenitiesList}</div>
                        </div>
                        ${req.replacement_amenity ? `
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Unit Swap</span>
                            <span class="col-span-2 font-semibold text-slate-900 dark:text-white">${escapeHtml(req.replacement_amenity.name)} <span class="font-normal text-slate-500">(Same Category &amp; Price)</span></span>
                        </div>` : ''}
                        ${req.approved_at ? `
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Reviewed By</span>
                            <span class="col-span-2 text-slate-800 dark:text-slate-200">${escapeHtml(req.approver_name || 'Staff')} (${escapeHtml(req.approved_at)})</span>
                        </div>` : ''}
                        ${req.decline_reason ? `
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Decline Reason</span>
                            <span class="col-span-2 text-red-600 dark:text-red-400">&ldquo;${escapeHtml(req.decline_reason)}&rdquo;</span>
                        </div>` : ''}
                        <div class="grid grid-cols-3 gap-3 px-4 py-2.5 bg-slate-50/60 dark:bg-white/[0.02]">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Timeline</span>
                            <div class="col-span-2 text-slate-600 dark:text-slate-300 space-y-0.5">
                                <div>Sent: ${escapeHtml(req.created_at)} (${escapeHtml(req.created_at_human)})</div>
                                ${req.used_at ? `<div>Guest Submitted: ${escapeHtml(req.used_at)}</div>` : `<div>Expires: ${escapeHtml(req.expires_at)}</div>`}
                            </div>
                        </div>
                    </div>
                `;
            }

            bodyEl.querySelectorAll('.btn-copy-ewallet').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    const text = btn.dataset.copyText;
                    if (!text) return;
                    navigator.clipboard.writeText(text).then(() => {
                        btn.innerHTML = '<i class="bi bi-check2"></i> Copied';
                        setTimeout(() => { btn.innerHTML = '<i class="bi bi-clipboard"></i> Copy'; }, 2000);
                    }).catch(() => {
                        const tempInput = document.createElement('input');
                        tempInput.value = text;
                        document.body.appendChild(tempInput);
                        tempInput.select();
                        document.execCommand('copy');
                        document.body.removeChild(tempInput);
                        btn.innerHTML = '<i class="bi bi-check2"></i> Copied';
                        setTimeout(() => { btn.innerHTML = '<i class="bi bi-clipboard"></i> Copy'; }, 2000);
                    });
                });
            });
        }

        if (footerEl) {
            footerEl.innerHTML = `
                <div class="flex items-center gap-2">
                    <button type="button" id="reschedDetailViewResBtn" class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10">
                        <i class="bi bi-eye"></i>
                        <span>View Reservation</span>
                    </button>
                    <button type="button" id="reschedDetailDeleteBtn" class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-red-200 bg-white px-3 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50 dark:border-red-900/40 dark:bg-transparent dark:text-red-400 dark:hover:bg-red-950/30">
                        <i class="bi bi-trash"></i>
                        <span>Delete</span>
                    </button>
                </div>
                <div class="flex items-center gap-2">
                    ${isSub && req.is_refund ? `
                        <button type="button" id="reschedDetailDeclineBtn" class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border-0 bg-red-600 px-3.5 text-xs font-semibold text-white transition-colors hover:bg-red-700">
                            <i class="bi bi-x-lg"></i>
                            <span>Decline</span>
                        </button>
                        <button type="button" id="reschedDetailProcessRefundBtn" class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border-0 bg-[#155e3c] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#114b30]">
                            <i class="bi bi-send-check"></i>
                            <span>Confirm Refund Sent</span>
                        </button>
                    ` : ''}
                    ${isSub && !req.is_refund ? `
                        <button type="button" id="reschedDetailDeclineBtn" class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border-0 bg-red-600 px-3.5 text-xs font-semibold text-white transition-colors hover:bg-red-700">
                            <i class="bi bi-x-lg"></i>
                            <span>Decline</span>
                        </button>
                        <button type="button" id="reschedDetailApproveBtn" class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border-0 bg-[#155e3c] px-4 text-xs font-semibold text-white transition-colors hover:bg-[#114b30]">
                            <i class="bi bi-check-lg"></i>
                            <span>Approve</span>
                        </button>
                    ` : ''}
                    ${!isSub ? `
                        <button type="button" data-close-resched-detail-modal="true" class="inline-flex h-9 cursor-pointer items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100 dark:border-white/15 dark:bg-transparent dark:text-slate-200 dark:hover:bg-white/10">
                            Close
                        </button>
                    ` : ''}
                </div>
            `;

            footerEl.querySelectorAll('[data-close-resched-detail-modal="true"]').forEach(b => {
                b.addEventListener('click', closeReschedDetailModal);
            });

            document.getElementById('reschedDetailViewResBtn')?.addEventListener('click', () => {
                closeReschedDetailModal();
                closeReschedRequestsModal();
                openModal(req.reservation_id);
            });

            document.getElementById('reschedDetailDeleteBtn')?.addEventListener('click', () => {
                showConfirmModal(
                    'Delete Reschedule Request',
                    'Are you sure you want to delete this reschedule request? This cannot be undone.',
                    async () => {
                        try {
                            const res = await fetch(`/staff/reschedule-requests/${req.id}`, {
                                method: 'DELETE',
                                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '' },
                            });
                            const data = await res.json();
                            if (data.success) {
                                closeReschedDetailModal();
                                loadRescheduleRequests(currentReschedFilter);
                            } else {
                                alert(data.message || 'Failed to delete.');
                            }
                        } catch (err) {
                            console.error(err);
                            alert('Network error. Could not delete the request.');
                        }
                    },
                    { confirmText: 'Yes, Delete' }
                );
            });

            document.getElementById('reschedDetailProcessRefundBtn')?.addEventListener('click', () => {
                openProcessRefundModal(req);
            });

            document.getElementById('reschedDetailDeclineBtn')?.addEventListener('click', () => {
                openDeclineReschedModal(req.id);
            });

            const approveBtn = document.getElementById('reschedDetailApproveBtn');
            approveBtn?.addEventListener('click', () => {
                const swapAmenity = req.replacement_amenity ? req.replacement_amenity.name : '';
                handleApproveResched(approveBtn, req.id, req.reservation_id, req.requested_date, swapAmenity);
            });
        }

        reschedRequestDetailModal.classList.add('is-open');
        reschedRequestDetailModal.classList.remove('hidden');
        reschedRequestDetailModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
    };

    const updateReschedFilterCounts = (counts) => {
        if (!counts) return;
        const filterSelect = document.getElementById('reschedStatusFilter');
        if (!filterSelect) return;
        const typeFiltered = (allReschedRequestsCache || []).filter(req => {
            if (currentReschedTypeFilter === 'refund') return !!req.is_refund;
            if (currentReschedTypeFilter === 'reschedule') return !req.is_refund;
            return true;
        });
        const useLocalCounts = allReschedRequestsCache !== null;
        const subC = useLocalCounts ? typeFiltered.filter(r => r.status === 'submitted').length : (counts.submitted ?? 0);
        const allC = useLocalCounts ? typeFiltered.length : (counts.all ?? 0);
        const pendC = useLocalCounts ? typeFiltered.filter(r => r.status === 'pending' && !r.is_expired).length : (counts.pending ?? 0);
        const appC = useLocalCounts ? typeFiltered.filter(r => r.status === 'approved').length : (counts.approved ?? 0);
        const decC = useLocalCounts ? typeFiltered.filter(r => r.status === 'declined').length : (counts.declined ?? 0);
        const expC = useLocalCounts ? typeFiltered.filter(r => r.status === 'expired' || r.is_expired).length : 0;

        const labels = {
            submitted: `Awaiting Action (${subC})`,
            all: `All Statuses (${allC})`,
            pending: `Link Sent / Pending (${pendC})`,
            approved: `Approved (${appC})`,
            declined: `Declined (${decC})`,
            expired: `Expired (${expC})`,
        };
        Array.from(filterSelect.options).forEach(opt => {
            if (labels[opt.value]) {
                opt.textContent = labels[opt.value];
            }
        });
    };

    const renderRescheduleRequestsTable = () => {
        const container = document.getElementById('reschedRequestsList');
        if (!container || allReschedRequestsCache === null) return;

        updateReschedFilterCounts(allReschedCountsCache || {});

        const filtered = allReschedRequestsCache.filter(req => {
            if (currentReschedTypeFilter === 'refund' && !req.is_refund) return false;
            if (currentReschedTypeFilter === 'reschedule' && req.is_refund) return false;

            if (currentReschedFilter === 'submitted') return req.status === 'submitted';
            if (currentReschedFilter === 'pending') return req.status === 'pending' && !req.is_expired;
            if (currentReschedFilter === 'approved') return req.status === 'approved';
            if (currentReschedFilter === 'declined') return req.status === 'declined';
            if (currentReschedFilter === 'expired') return req.status === 'expired' || !!req.is_expired;
            return true;
        });

        const totalShowingEl = document.getElementById('reschedRequestsTotalShowing');
        if (totalShowingEl) totalShowingEl.textContent = filtered.length;

        if (filtered.length === 0) {
            container.innerHTML = `
                <div class="py-12 text-center text-hp-text-muted text-xs">
                    <i class="bi bi-inbox text-3xl text-gray-300 dark:text-white/20 block mb-2"></i>
                    No reschedule or refund requests found for the selected filters.
                </div>
            `;
            return;
        }

        reschedRequestsById = {};
        filtered.forEach(r => {
            reschedRequestsById[String(r.id)] = r;
        });

        container.innerHTML = `
            <div class="overflow-x-auto rounded-lg border border-slate-200 dark:border-white/10">
                <table class="w-full border-collapse text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:border-white/10 dark:bg-white/[0.03] dark:text-slate-400">
                            <th class="px-4 py-2.5 whitespace-nowrap">ID</th>
                            <th class="px-4 py-2.5">Guest</th>
                            <th class="px-4 py-2.5 whitespace-nowrap">Type</th>
                            <th class="px-4 py-2.5">Schedule / Details</th>
                            <th class="px-4 py-2.5 whitespace-nowrap">Status</th>
                            <th class="px-4 py-2.5 whitespace-nowrap">Submitted</th>
                            <th class="px-4 py-2.5 text-right whitespace-nowrap"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white dark:divide-white/10 dark:bg-transparent">
                        ${filtered.map(req => {
            const statusInfo = getReschedStatusInfo(req);
            const phoneDisplay = formatPhilippinePhone(req.phone);
            const typeLabel = req.is_refund
                ? `<span class="font-medium text-slate-700 dark:text-slate-200">50% Refund</span>`
                : `<span class="font-medium text-slate-700 dark:text-slate-200">Reschedule</span>`;

            const detailSummary = req.is_refund
                ? `<span class="font-semibold text-slate-900 dark:text-white">${escapeHtml(req.refund_amount_formatted)}</span> <span class="text-slate-400">&bull; ${escapeHtml(req.ewallet_provider)}</span>`
                : `<span class="text-slate-500">${escapeHtml(req.original_date)}</span> <span class="text-slate-400">&rarr;</span> <span class="font-semibold text-slate-900 dark:text-white">${req.requested_date !== '—' ? escapeHtml(req.requested_date) : 'Pending input'}</span>`;

            return `
                                <tr class="resched-table-row cursor-pointer transition-colors hover:bg-slate-50 dark:hover:bg-white/[0.03]" data-resched-row-id="${req.id}">
                                    <td class="px-4 py-3 font-mono font-bold text-slate-700 dark:text-slate-200 whitespace-nowrap">#${formatReservationId(req.reservation_id)}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-900 dark:text-white leading-snug">${escapeHtml(req.booker_name)}</div>
                                        <div class="text-[11px] font-mono text-slate-400">${escapeHtml(phoneDisplay)}</div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">${typeLabel}</td>
                                    <td class="px-4 py-3">${detailSummary}</td>
                                    <td class="px-4 py-3 whitespace-nowrap">${statusInfo.badge}</td>
                                    <td class="px-4 py-3 text-slate-500 dark:text-slate-400 whitespace-nowrap">${escapeHtml(req.created_at_human || req.created_at)}</td>
                                    <td class="px-4 py-3 text-right text-slate-400 whitespace-nowrap">
                                        <i class="bi bi-chevron-right text-xs"></i>
                                    </td>
                                </tr>
                            `;
        }).join('')}
                    </tbody>
                </table>
            </div>
        `;

        container.querySelectorAll('.resched-table-row').forEach(row => {
            row.addEventListener('click', () => {
                const req = reschedRequestsById[String(row.dataset.reschedRowId)];
                if (req) {
                    openReschedDetailModal(req);
                }
            });
        });
    };

    const prefetchRescheduleRequests = () => {
        if (reschedPrefetchPromise) return reschedPrefetchPromise;
        reschedPrefetchPromise = fetch('/staff/reschedule-requests', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(res => (res.ok ? res.json() : Promise.reject(new Error('Failed to load requests'))))
            .then(data => {
                allReschedRequestsCache = data.requests || [];
                allReschedCountsCache = data.counts || {};
                const subCount = data.counts ? (data.counts.submitted || 0) : (data.submitted_count || 0);
                if (reschedRequestsBadge) {
                    if (subCount > 0) {
                        reschedRequestsBadge.textContent = subCount;
                        reschedRequestsBadge.classList.remove('hidden');
                    } else {
                        reschedRequestsBadge.classList.add('hidden');
                    }
                }
                updateReschedFilterCounts(allReschedCountsCache);
                return data;
            })
            .finally(() => {
                reschedPrefetchPromise = null;
            });
        return reschedPrefetchPromise;
    };

    // Fetch and render Reschedule Requests
    const loadRescheduleRequests = async (_filter = 'submitted', options = {}) => {
        const container = document.getElementById('reschedRequestsList');
        const silent = !!options.silent;

        if (container && !silent && allReschedRequestsCache === null) {
            container.innerHTML = `
                <div class="overflow-hidden rounded-lg border border-slate-200 dark:border-white/10">
                    <div class="divide-y divide-slate-100 dark:divide-white/10">
                        ${[1, 2, 3, 4].map(() => `
                            <div class="flex items-center gap-4 px-4 py-3 animate-pulse">
                                <div class="h-4 w-12 rounded bg-slate-200 dark:bg-white/10"></div>
                                <div class="h-4 w-32 rounded bg-slate-200 dark:bg-white/10"></div>
                                <div class="h-4 w-24 rounded bg-slate-100 dark:bg-white/5"></div>
                                <div class="h-4 w-40 rounded bg-slate-100 dark:bg-white/5"></div>
                                <div class="h-5 w-24 rounded bg-slate-200 dark:bg-white/10 ml-auto"></div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
        }

        try {
            await prefetchRescheduleRequests();
            renderRescheduleRequestsTable();
        } catch (err) {
            console.error('Error loading reschedule requests:', err);
            if (container && !silent) {
                container.innerHTML = `
                    <div class="py-12 text-center text-rose-600 text-xs">
                        <i class="bi bi-exclamation-triangle text-xl block mb-2"></i>
                        Failed to load reschedule requests. Please try refreshing.
                    </div>
                `;
            }
        }
    };

    // Handle Approve Reschedule
    const handleApproveResched = (btnEl, requestId, reservationId, requestedDate, swapAmenity = '') => {
        const swapNotice = swapAmenity ? `\n\nNote: This will also swap the reserved unit to "${swapAmenity}" (same category & rate).` : '';
        showConfirmModal(
            'Approve Reschedule?',
            `Are you sure you want to approve this reschedule request for Reservation #${formatReservationId(reservationId)} to ${requestedDate}? This will update the reservation date and notify the guest via SMS.${swapNotice}`,
            async () => {
                if (btnEl) {
                    btnEl.disabled = true;
                    btnEl.innerHTML = '<i class="bi bi-arrow-repeat animate-spin"></i> Approving...';
                }

                try {
                    const response = await fetch(`/staff/reschedule-requests/${requestId}/approve`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        if (reservationId) {
                            if (window.staffReservationData && window.staffReservationData[reservationId]) {
                                window.staffReservationData[reservationId].active_reschedule_request = null;
                            }
                            if (reservationData && reservationData[reservationId]) {
                                reservationData[reservationId].active_reschedule_request = null;
                            }
                            if (currentReservationData && currentReservationData.id == reservationId) {
                                currentReservationData.active_reschedule_request = null;
                            }
                        }
                        closeReschedDetailModal();
                        showSuccessModal(data.message || 'Reschedule request approved successfully!');
                        loadRescheduleRequests(currentReschedFilter);
                        fetchReschedBadgeCount();
                        document.getElementById('refreshTableBtn')?.click();
                        const resModal = document.getElementById('reservationModal');
                        if (resModal && resModal.classList.contains('is-open') && reservationId) {
                            openModal(reservationId);
                        }
                    } else {
                        showToast(data.message || 'Failed to approve reschedule request.', 'error');
                        if (btnEl) {
                            btnEl.disabled = false;
                            btnEl.innerHTML = '<i class="bi bi-check-lg"></i> <span>Approve</span>';
                        }
                    }
                } catch (err) {
                    console.error('Error approving reschedule:', err);
                    showToast('A network error occurred while approving the request.', 'error');
                    if (btnEl) {
                        btnEl.disabled = false;
                        btnEl.innerHTML = '<i class="bi bi-check-lg"></i> <span>Approve</span>';
                    }
                }
            },
            {
                confirmText: 'Yes, Approve',
            }
        );
    };

    // Handle Decline Reschedule
    const openDeclineReschedModal = (requestId) => {
        const idInput = document.getElementById('declineReschedRequestId');
        const reasonInput = document.getElementById('declineReschedReason');
        if (idInput) idInput.value = requestId;
        if (reasonInput) reasonInput.value = '';

        if (declineReschedModal) {
            declineReschedModal.classList.add('is-open');
            declineReschedModal.classList.remove('hidden');
            declineReschedModal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('overflow-hidden');
            setTimeout(() => reasonInput?.focus(), 50);
        }
    };

    const closeDeclineReschedModal = () => {
        if (declineReschedModal) {
            declineReschedModal.classList.remove('is-open');
            declineReschedModal.classList.add('hidden');
            declineReschedModal.setAttribute('aria-hidden', 'true');
            const anyOpen = document.querySelectorAll('.guest-modal.is-open').length > 0;
            if (!anyOpen) {
                document.body.classList.remove('overflow-hidden');
            }
            window.dispatchEvent(new CustomEvent('modal:closed'));
        }
    };

    document.querySelectorAll('[data-close-decline-resched-modal="true"]').forEach(btn => {
        btn.addEventListener('click', closeDeclineReschedModal);
    });

    document.getElementById('confirmDeclineReschedBtn')?.addEventListener('click', async () => {
        const requestId = document.getElementById('declineReschedRequestId')?.value;
        const declineReason = document.getElementById('declineReschedReason')?.value.trim();

        if (!requestId) return;

        const btn = document.getElementById('confirmDeclineReschedBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="bi bi-arrow-repeat animate-spin mr-1"></i> Declining...';

        try {
            const response = await fetch(`/staff/reschedule-requests/${requestId}/decline`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ decline_reason: declineReason }),
            });

            const data = await response.json();

            if (response.ok && data.success) {
                closeDeclineReschedModal();
                closeReschedDetailModal();
                showSuccessModal(data.message || 'Reschedule request has been declined.');
                loadRescheduleRequests(currentReschedFilter);
                fetchReschedBadgeCount();
                document.getElementById('refreshTableBtn')?.click();
                const resModal = document.getElementById('reservationModal');
                if (resModal && resModal.classList.contains('is-open') && currentReservationData) {
                    currentReservationData.active_reschedule_request = null;
                    openModal(currentReservationData.id);
                }
            } else {
                showToast(data.message || 'Failed to decline request.', 'error');
            }
        } catch (err) {
            console.error('Error declining request:', err);
            showToast('A network error occurred while declining the request.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = 'Yes, Decline';
        }
    });

    // ── Process 50% Refund Modal Handlers ───────────────────────────
    const openProcessRefundModal = (req) => {
        if (!processRefundModal || !req) return;
        const idInput = document.getElementById('processRefundRequestId');
        const bookerEl = document.getElementById('refundModalBookerName');
        const resIdEl = document.getElementById('refundModalResId');
        const amountEl = document.getElementById('refundModalAmount');
        const accountNameEl = document.getElementById('refundModalAccountName');
        const providerAndNumberEl = document.getElementById('refundModalProviderAndNumber');
        const copyBtn = document.getElementById('copyRefundNumberBtn');
        const copyBtnText = document.getElementById('copyRefundNumberBtnText');
        const refInput = document.getElementById('refundRefNumber');
        const notesInput = document.getElementById('refundStaffNotes');
        const confirmCheck = document.getElementById('confirmRefundTransferCheck');

        if (idInput) idInput.value = req.id;
        if (bookerEl) bookerEl.textContent = req.booker_name || 'Guest';
        if (resIdEl) resIdEl.textContent = `#${formatReservationId(req.reservation_id)}`;
        if (amountEl) amountEl.textContent = req.refund_amount_formatted || `₱${Number(req.refund_amount || 0).toLocaleString('en-US', { minimumFractionDigits: 2 })}`;
        if (accountNameEl) accountNameEl.textContent = req.ewallet_account_name || '—';
        if (providerAndNumberEl) providerAndNumberEl.textContent = `${req.ewallet_provider || 'GCash'} · ${req.ewallet_account_number || '—'}`;
        if (copyBtn) copyBtn.dataset.copyText = req.ewallet_account_number || '';
        if (copyBtnText) copyBtnText.textContent = 'Copy';
        if (refInput) refInput.value = '';
        if (notesInput) notesInput.value = '';
        if (confirmCheck) confirmCheck.checked = false;

        processRefundModal.classList.add('is-open');
        processRefundModal.classList.remove('hidden');
        processRefundModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
    };

    const closeProcessRefundModal = () => {
        if (processRefundModal) {
            processRefundModal.classList.remove('is-open');
            processRefundModal.classList.add('hidden');
            processRefundModal.setAttribute('aria-hidden', 'true');
            const anyOpen = document.querySelectorAll('.guest-modal.is-open').length > 0;
            if (!anyOpen) {
                document.body.classList.remove('overflow-hidden');
            }
            window.dispatchEvent(new CustomEvent('modal:closed'));
        }
    };

    document.querySelectorAll('[data-close-process-refund-modal="true"]').forEach(btn => {
        btn.addEventListener('click', closeProcessRefundModal);
    });

    document.getElementById('copyRefundNumberBtn')?.addEventListener('click', (e) => {
        const text = e.currentTarget.dataset.copyText;
        if (text) {
            navigator.clipboard.writeText(text).then(() => {
                const textSpan = document.getElementById('copyRefundNumberBtnText');
                if (textSpan) {
                    textSpan.textContent = 'Copied!';
                    setTimeout(() => { textSpan.textContent = 'Copy'; }, 2000);
                }
            }).catch(() => {
                const tempInput = document.createElement('input');
                tempInput.value = text;
                document.body.appendChild(tempInput);
                tempInput.select();
                document.execCommand('copy');
                document.body.removeChild(tempInput);
                const textSpan = document.getElementById('copyRefundNumberBtnText');
                if (textSpan) {
                    textSpan.textContent = 'Copied!';
                    setTimeout(() => { textSpan.textContent = 'Copy'; }, 2000);
                }
            });
        }
    });

    document.getElementById('confirmProcessRefundBtn')?.addEventListener('click', async () => {
        const requestId = document.getElementById('processRefundRequestId')?.value;
        const confirmCheck = document.getElementById('confirmRefundTransferCheck');
        const refNumber = document.getElementById('refundRefNumber')?.value.trim();
        const staffNotes = document.getElementById('refundStaffNotes')?.value.trim();

        if (confirmCheck && !confirmCheck.checked) {
            alert('Please check the confirmation box verifying that you have manually sent the 50% refund to the guest via GCash / e-wallet.');
            return;
        }

        if (!requestId) return;

        const btn = document.getElementById('confirmProcessRefundBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="bi bi-arrow-repeat animate-spin mr-1"></i> Recording Refund...';

        try {
            const response = await fetch(`/staff/reschedule-requests/${requestId}/approve`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    reference_number: refNumber,
                    notes: staffNotes,
                }),
            });

            const data = await response.json();

            if (response.ok && data.success) {
                closeProcessRefundModal();
                closeReschedDetailModal();
                showSuccessModal(data.message || '50% Refund has been processed and recorded successfully!');
                loadRescheduleRequests(currentReschedFilter);
                fetchReschedBadgeCount();
                document.getElementById('refreshTableBtn')?.click();
                const resModal = document.getElementById('reservationModal');
                if (resModal && resModal.classList.contains('is-open') && currentReservationData) {
                    currentReservationData.active_reschedule_request = null;
                    openModal(currentReservationData.id);
                }
            } else {
                showToast(data.message || 'Failed to process refund request.', 'error');
            }
        } catch (err) {
            console.error('Error confirming refund:', err);
            showToast('A network error occurred while processing the refund.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check2-circle text-xs"></i> <span>Confirm Refund Sent</span>';
        }
    });

    // Close any active reschedule modal on Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (processRefundModal && processRefundModal.classList.contains('is-open')) {
                closeProcessRefundModal();
                return;
            }
            if (declineReschedModal && declineReschedModal.classList.contains('is-open')) {
                closeDeclineReschedModal();
                return;
            }
            if (requestReschedModal && requestReschedModal.classList.contains('is-open')) {
                closeRequestReschedModal();
                return;
            }
            if (reschedRequestDetailModal && reschedRequestDetailModal.classList.contains('is-open')) {
                closeReschedDetailModal();
                return;
            }
            if (reschedRequestsModal && reschedRequestsModal.classList.contains('is-open')) {
                closeReschedRequestsModal();
                return;
            }
        }
    }, { signal: pageSignal });

    // Badge Count Poll / Prefetcher
    const fetchReschedBadgeCount = async () => {
        try {
            await prefetchRescheduleRequests();
        } catch (e) {
            // Ignore badge fetch error
        }
    };

    fetchReschedBadgeCount();

    applyFilters();

    // Success toasts — show anything queued for after a reload and convert
    // server-rendered flash banners (session('success')) into toasts.
    convertFlashToToast();
    showPendingToast();

    // Auto-open reservation if reservation_id query parameter is in URL (e.g. from hardware scanner redirect)
    const urlParams = new URLSearchParams(window.location.search);
    const paramResId = urlParams.get('reservation_id');
    if (paramResId) {
        setTimeout(() => {
            openReservationById(paramResId);
            try {
                const cleanUrl = window.location.pathname;
                window.history.replaceState({ spa: true, url: cleanUrl }, '', cleanUrl);
            } catch (_) { }
        }, 150);
    }

    // Listen for direct hardware scan event on this page
    if (!window.__staffResvScannerBound) {
        window.__staffResvScannerBound = true;
        window.addEventListener('scanner:scanned', (e) => {
            const resId = e.detail?.reservationId;
            if (resId && (window.location.pathname === '/staff/reservations' || window.location.pathname.endsWith('/staff/reservations'))) {
                openReservationById(resId);
            }
        });
    }
};

document.addEventListener('DOMContentLoaded', () => window.AppPage['staff_reservations']());