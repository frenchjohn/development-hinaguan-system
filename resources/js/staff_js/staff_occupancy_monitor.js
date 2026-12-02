window.AppPage = window.AppPage || {};
window.AppPage['staff_occupancy_monitor'] = function () {

    function toISODateString(d) {
        const year = d.getFullYear();
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    const todayStr = toISODateString(new Date());

    const formatReservationId = (id) => {
        if (!id) return '';
        const digits = String(id).replace(/\D/g, '');
        return digits.length < 3 ? digits.padStart(3, '0') : digits;
    };

    const OCC_CATEGORY_STORAGE_KEY = 'staffOccupancyActiveCategory';
    const OCC_AVAILABILITY_STORAGE_KEY = 'staffOccupancyAvailabilityFilter';
    const OCC_SEARCH_STORAGE_KEY = 'staffOccupancySearchQuery';

    const readSessionState = (key, fallback = '') => {
        try {
            const val = sessionStorage.getItem(key);
            return val !== null ? val : fallback;
        } catch {
            return fallback;
        }
    };

    const writeSessionState = (key, val) => {
        try {
            if (val === null || val === undefined || val === '') {
                sessionStorage.removeItem(key);
            } else {
                sessionStorage.setItem(key, String(val));
            }
        } catch {}
    };

    // State initialized from URL query params or inputs
    const urlParams = new URLSearchParams(window.location.search);
    let appliedStartDate = urlParams.get('start_date') || document.getElementById('modalStartDateInput')?.value || todayStr;
    let appliedEndDate   = urlParams.get('end_date')   || (document.getElementById('modalEndDateInput')?.value ? document.getElementById('modalEndDateInput').value : appliedStartDate);
    let appliedSession   = (urlParams.get('session')   || document.getElementById('modalSessionSelect')?.value || 'all').toLowerCase();
    let activeCategory   = readSessionState(OCC_CATEGORY_STORAGE_KEY, 'all');
    let currentAbortController = null;

    // ------------------------------------------------------------
    // 1. DATE & SESSION FILTER MODAL CONTROLLER
    // ------------------------------------------------------------
    function getDateFilterModal() {
        return document.getElementById('dateFilterModal');
    }

    function openModal() {
        const modal = getDateFilterModal();
        if (!modal) return;

        const startInp = document.getElementById('modalStartDateInput');
        const endInp   = document.getElementById('modalEndDateInput');
        const sessSel  = document.getElementById('modalSessionSelect');

        if (startInp) startInp.value = appliedStartDate || todayStr;
        if (endInp)   endInp.value   = (appliedEndDate && appliedEndDate !== appliedStartDate) ? appliedEndDate : '';
        if (sessSel)  sessSel.value  = appliedSession || 'all';

        modal.classList.remove('hidden');
        modal.classList.add('flex', 'is-open');
        modal.setAttribute('aria-hidden', 'false');
    }

    function closeModal() {
        const modal = getDateFilterModal();
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex', 'is-open');
        modal.setAttribute('aria-hidden', 'true');
    }

    function applyPreset(preset) {
        const startInp = document.getElementById('modalStartDateInput');
        const endInp   = document.getElementById('modalEndDateInput');
        if (!startInp || !endInp) return;

        const now = new Date();
        if (preset === 'today') {
            startInp.value = todayStr;
            endInp.value = '';
        } else if (preset === 'tomorrow') {
            const tmr = new Date();
            tmr.setDate(tmr.getDate() + 1);
            startInp.value = toISODateString(tmr);
            endInp.value = '';
        } else if (preset === 'weekend') {
            const day = now.getDay();
            const diffToSat = (6 - day + 7) % 7;
            const sat = new Date(now);
            sat.setDate(now.getDate() + diffToSat);
            const sun = new Date(sat);
            sun.setDate(sat.getDate() + 1);
            startInp.value = toISODateString(sat);
            endInp.value = toISODateString(sun);
        } else if (preset === 'week') {
            const dayOfWeek = now.getDay();
            const start = new Date(now);
            start.setDate(now.getDate() - (dayOfWeek === 0 ? 6 : dayOfWeek - 1));
            const end = new Date(start);
            end.setDate(start.getDate() + 6);
            startInp.value = toISODateString(start);
            endInp.value = toISODateString(end);
        } else if (preset === 'month') {
            const start = new Date(now.getFullYear(), now.getMonth(), 1);
            const end = new Date(now.getFullYear(), now.getMonth() + 1, 0);
            startInp.value = toISODateString(start);
            endInp.value = toISODateString(end);
        }
    }

    function resetModalInputs() {
        const startInp = document.getElementById('modalStartDateInput');
        const endInp   = document.getElementById('modalEndDateInput');
        const sessSel  = document.getElementById('modalSessionSelect');
        if (startInp) startInp.value = todayStr;
        if (endInp)   endInp.value   = '';
        if (sessSel)  sessSel.value  = 'all';
    }

    function applyDateFilter() {
        const startInp = document.getElementById('modalStartDateInput');
        const endInp   = document.getElementById('modalEndDateInput');
        const sessSel  = document.getElementById('modalSessionSelect');

        let startVal = (startInp?.value ?? '').trim() || todayStr;
        let endVal   = (endInp?.value   ?? '').trim() || startVal;

        if (startVal && endVal && startVal > endVal) {
            const temp = startVal;
            startVal = endVal;
            endVal = temp;
        }

        const sessionVal = (sessSel?.value ?? 'all').toLowerCase();
        closeModal();

        const url = new URL(window.location.href);
        url.searchParams.set('start_date', startVal);
        url.searchParams.set('end_date', endVal);
        if (sessionVal && sessionVal !== 'all') {
            url.searchParams.set('session', sessionVal);
        } else {
            url.searchParams.delete('session');
        }

        fetchOccupancyData(url, startVal, endVal, sessionVal);
    }

    function resetFiltersToToday() {
        const searchInp = document.getElementById('searchAmenities');
        const availSel  = document.getElementById('availabilityFilter');
        if (searchInp) {
            searchInp.value = '';
            toggleClearSearchBtn();
        }
        if (availSel) availSel.value = 'all';

        activeCategory = 'all';
        writeSessionState(OCC_CATEGORY_STORAGE_KEY, 'all');
        writeSessionState(OCC_AVAILABILITY_STORAGE_KEY, 'all');
        writeSessionState(OCC_SEARCH_STORAGE_KEY, '');

        const url = new URL(window.location.href);
        url.searchParams.delete('start_date');
        url.searchParams.delete('end_date');
        url.searchParams.delete('session');

        fetchOccupancyData(url, todayStr, todayStr, 'all');
    }

    function updateTriggerButtonUI() {
        const isFiltered = Boolean(
            (appliedStartDate && appliedStartDate !== todayStr) ||
            (appliedEndDate && appliedEndDate !== appliedStartDate && appliedEndDate !== todayStr) ||
            (appliedSession && appliedSession !== 'all')
        );

        const dot = document.getElementById('dateFilterActiveDot');
        if (dot) {
            if (isFiltered) dot.classList.remove('hidden');
            else dot.classList.add('hidden');
        }

        const clearBtn = document.getElementById('clearFiltersBtn');
        if (clearBtn) {
            if (isFiltered) clearBtn.classList.remove('hidden');
            else clearBtn.classList.add('hidden');
        }

        const btnLabel = document.getElementById('dateFilterBtnLabel');
        if (!btnLabel) return;

        const parts = [];
        if (appliedStartDate && appliedEndDate) {
            if (appliedStartDate === appliedEndDate) {
                if (appliedStartDate === todayStr) {
                    if (appliedSession && appliedSession !== 'all') {
                        parts.push('Today');
                    }
                } else {
                    try {
                        const [y, m, d] = appliedStartDate.split('-');
                        const dObj = new Date(y, m - 1, d);
                        parts.push(dObj.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }));
                    } catch {
                        parts.push(appliedStartDate);
                    }
                }
            } else {
                try {
                    const [y1, m1, d1] = appliedStartDate.split('-');
                    const [y2, m2, d2] = appliedEndDate.split('-');
                    const d1Obj = new Date(y1, m1 - 1, d1);
                    const d2Obj = new Date(y2, m2 - 1, d2);
                    const s1 = d1Obj.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                    const s2 = d2Obj.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                    parts.push(`${s1} – ${s2}`);
                } catch {
                    parts.push(`${appliedStartDate} – ${appliedEndDate}`);
                }
            }
        } else if (appliedStartDate && appliedStartDate !== todayStr) {
            try {
                const [y, m, d] = appliedStartDate.split('-');
                const dObj = new Date(y, m - 1, d);
                parts.push(dObj.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }));
            } catch {
                parts.push(appliedStartDate);
            }
        }

        if (appliedSession === 'daytime') {
            parts.push('Daytime');
        } else if (appliedSession === 'nighttime' || appliedSession === 'overnight') {
            parts.push('Overnight');
        }

        btnLabel.textContent = parts.length > 0 ? parts.join(' • ') : 'Filter by Date & Session';
    }

    function toggleClearSearchBtn() {
        const searchInp = document.getElementById('searchAmenities');
        const clearBtn  = document.getElementById('clearSearchBtn');
        if (!clearBtn) return;
        if (searchInp && searchInp.value.trim().length > 0) {
            clearBtn.classList.remove('hidden');
        } else {
            clearBtn.classList.add('hidden');
        }
    }

    // ------------------------------------------------------------
    // 2. SEAMLESS AJAX DATA FETCH & DOM SWAP
    // ------------------------------------------------------------
    function fetchOccupancyData(url, newStart, newEnd, newSession) {
        if (currentAbortController) {
            currentAbortController.abort();
        }
        currentAbortController = new AbortController();
        const { signal } = currentAbortController;

        const container = document.getElementById('occupancyDataContainer');
        const btnLabel = document.getElementById('dateFilterBtnLabel');
        if (btnLabel) {
            btnLabel.dataset.prevText = btnLabel.textContent;
            btnLabel.textContent = 'Updating...';
        }

        fetch(url.toString(), {
            signal,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) throw new Error('Network error: ' + response.status);
            return response.text();
        })
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            // 1. Update KPI Counters Strip (on top)
            const newKpis = doc.getElementById('occupancyKpiStrip');
            const curKpis = document.getElementById('occupancyKpiStrip');
            if (curKpis && newKpis) {
                curKpis.innerHTML = newKpis.innerHTML;
            }

            // 2. Update Date Range & Active Status Badge (below counters)
            const newBadge = doc.getElementById('occupancyDateRangeBadge');
            const curBadge = document.getElementById('occupancyDateRangeBadge');
            if (curBadge && newBadge) {
                curBadge.innerHTML = newBadge.innerHTML;
            }

            // 3. Update Dynamic Occupancy Data Container (below toolbar)
            const newContainer = doc.getElementById('occupancyDataContainer');
            if (container && newContainer) {
                container.innerHTML = newContainer.innerHTML;
            }

            appliedStartDate = newStart;
            appliedEndDate   = newEnd;
            appliedSession   = newSession;

            window.history.pushState(null, '', url.toString());

            updateTriggerButtonUI();
            rebindContainerEvents();
        })
        .catch(err => {
            if (err.name === 'AbortError') return;
            console.error('Failed to update occupancy data:', err);
            if (btnLabel && btnLabel.dataset.prevText) {
                btnLabel.textContent = btnLabel.dataset.prevText;
            }
        });
    }

    // ------------------------------------------------------------
    // 3. CATEGORY PILL FILTERING
    // ------------------------------------------------------------
    function syncActiveCategoryPill() {
        const categoryPills = document.querySelectorAll('[data-category-filter]');
        if (!categoryPills.length) return;

        const targetLower = (activeCategory || 'all').toLowerCase();
        let matchedPill = Array.from(categoryPills).find(
            p => (p.dataset.categoryFilter || 'all').toLowerCase() === targetLower
        );

        if (!matchedPill) {
            activeCategory = 'all';
            writeSessionState(OCC_CATEGORY_STORAGE_KEY, 'all');
            matchedPill = Array.from(categoryPills).find(
                p => (p.dataset.categoryFilter || 'all').toLowerCase() === 'all'
            ) || categoryPills[0];
        }

        categoryPills.forEach(p => {
            const isSelected = p === matchedPill;
            p.classList.toggle('is-active', isSelected);
            p.classList.toggle('bg-hp-green', isSelected);
            p.classList.toggle('text-white', isSelected);
            p.classList.toggle('border-hp-green', isSelected);
            p.classList.toggle('bg-glass', !isSelected);
            p.classList.toggle('text-hp-text', !isSelected);
            p.classList.toggle('border-glass-border', !isSelected);
        });
    }

    function bindCategoryPills() {
        const categoryPills = document.querySelectorAll('[data-category-filter]');
        categoryPills.forEach(pill => {
            pill.onclick = () => {
                activeCategory = pill.dataset.categoryFilter || 'all';
                writeSessionState(OCC_CATEGORY_STORAGE_KEY, activeCategory);
                syncActiveCategoryPill();
                applyFilters();
            };
        });
        syncActiveCategoryPill();
    }

    // ------------------------------------------------------------
    // 4. CLIENT-SIDE AMENITY CARDS FILTER
    // ------------------------------------------------------------
    function applyFilters() {
        const searchInput = document.getElementById('searchAmenities');
        const availabilityFilter = document.getElementById('availabilityFilter');

        const searchTerm = (searchInput?.value || '').toLowerCase().trim();
        const selectedTimeSlot = appliedSession || 'all';
        const selectedAvailability = availabilityFilter?.value || 'all';
        const cards = document.querySelectorAll('.occupancy-card');

        cards.forEach(card => {
            const amenityName = (card.dataset.amenityName || '').toLowerCase();
            const cardCategory = (card.closest('.occupancy-category-group')?.dataset.category || '').toLowerCase();
            const matchesCategory = (activeCategory === 'all') || (cardCategory === activeCategory.toLowerCase());

            const availableSlotsArray = (card.dataset.availableSlots || '')
                .split(',')
                .map(s => s.trim().toLowerCase())
                .filter(Boolean);
            const unavailableSlotsArray = (card.dataset.unavailableSlots || '')
                .split(',')
                .map(s => s.trim().toLowerCase())
                .filter(Boolean);

            let occupied = [];
            let reserved = [];
            try {
                occupied = JSON.parse(card.dataset.occupiedJson || '[]');
                reserved = JSON.parse(card.dataset.reservedJson || '[]');
            } catch (e) {}

            const isOccupied = occupied.length > 0;
            const isReserved = reserved.length > 0;
            const isAvailable = availableSlotsArray.length > 0;

            const matchesSearch = !searchTerm || amenityName.includes(searchTerm);

            let matchesTimeSlotAndAvailability = true;
            if (selectedTimeSlot === 'all') {
                if (selectedAvailability === 'available') {
                    matchesTimeSlotAndAvailability = isAvailable && !isOccupied && !isReserved;
                } else if (selectedAvailability === 'occupied') {
                    matchesTimeSlotAndAvailability = isOccupied;
                } else if (selectedAvailability === 'reserved') {
                    matchesTimeSlotAndAvailability = isReserved;
                } else if (selectedAvailability === 'unavailable') {
                    matchesTimeSlotAndAvailability = isOccupied || isReserved || unavailableSlotsArray.length > 0;
                }
            } else {
                const isSlotAvailable = availableSlotsArray.includes(selectedTimeSlot);
                const isSlotUnavailable = unavailableSlotsArray.includes(selectedTimeSlot);

                const isSlotOccupied = occupied.some(item => {
                    const slots = (item.today_slots || []).map(s => s.toLowerCase());
                    return slots.includes(selectedTimeSlot) || (item.time_slot || '').toLowerCase().includes(selectedTimeSlot);
                });
                const isSlotReserved = reserved.some(item => {
                    const slots = (item.today_slots || []).map(s => s.toLowerCase());
                    return slots.includes(selectedTimeSlot) || (item.time_slot || '').toLowerCase().includes(selectedTimeSlot);
                });

                if (selectedAvailability === 'all') {
                    matchesTimeSlotAndAvailability = true;
                } else if (selectedAvailability === 'available') {
                    matchesTimeSlotAndAvailability = isSlotAvailable && !isSlotOccupied && !isSlotReserved;
                } else if (selectedAvailability === 'occupied') {
                    matchesTimeSlotAndAvailability = isSlotOccupied;
                } else if (selectedAvailability === 'reserved') {
                    matchesTimeSlotAndAvailability = isSlotReserved;
                } else if (selectedAvailability === 'unavailable') {
                    matchesTimeSlotAndAvailability = isSlotUnavailable || isSlotOccupied || isSlotReserved;
                }
            }

            if (matchesSearch && matchesTimeSlotAndAvailability && matchesCategory) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });

        // Update category group sections visibility
        const categoryGroups = document.querySelectorAll('.occupancy-category-group');
        let totalVisibleCards = 0;
        categoryGroups.forEach(group => {
            const groupCards = group.querySelectorAll('.occupancy-card');
            const visibleInGroup = Array.from(groupCards).filter(c => c.style.display !== 'none');
            totalVisibleCards += visibleInGroup.length;
            group.style.display = visibleInGroup.length > 0 ? '' : 'none';
        });

        // Global empty state
        const container = document.getElementById('occupancyGroupsContainer');
        let emptyState = document.querySelector('.occupancy-empty');

        if (totalVisibleCards === 0) {
            if (!emptyState && container) {
                emptyState = document.createElement('div');
                emptyState.className = 'occupancy-empty py-12 text-center text-hp-text-muted';
                emptyState.innerHTML = '<p class="text-sm font-semibold">No amenities match your filters</p>';
                container.appendChild(emptyState);
            }
            if (emptyState) {
                emptyState.style.display = 'block';
            }
        } else if (emptyState) {
            emptyState.style.display = 'none';
        }
    }

    // ------------------------------------------------------------
    // 5. AMENITY DETAIL MODAL CONTROLLER
    // ------------------------------------------------------------
    function getAmenityDetailModal() {
        return document.getElementById('amenityDetailModal');
    }

    function openDetailModal(card) {
        const detailModal = getAmenityDetailModal();
        if (!detailModal) return;

        const modalTitle = document.getElementById('modalAmenityTitle');
        const modalStatusBadge = document.getElementById('modalAmenityStatusBadge');
        const modalImg = document.getElementById('modalAmenityImg');
        const modalImgPlaceholder = document.getElementById('modalAmenityImgPlaceholder');
        const modalSubImages = document.getElementById('modalAmenitySubImages');
        const modalDesc = document.getElementById('modalAmenityDesc');
        const modalDaytimePrice = document.getElementById('modalDaytimePrice');
        const modalNighttimePrice = document.getElementById('modalNighttimePrice');
        const modalDayAircon = document.getElementById('modalDayAircon');
        const modalNightAircon = document.getElementById('modalNightAircon');
        const modalAddHead = document.getElementById('modalAddHead');
        const modalCapacity = document.getElementById('modalCapacity');
        const modalStatusList = document.getElementById('modalStatusList');

        const displayName = card.dataset.displayName || 'Amenity Details';
        const imageSrc = card.dataset.imageSrc || '';
        let subImages = [];
        try {
            subImages = JSON.parse(card.dataset.subImagesJson || '[]');
        } catch (e) {}

        const description = card.dataset.description || 'No description available.';
        const daytimePrice = card.dataset.daytimePrice || 'N/A';
        const nighttimePrice = card.dataset.nighttimePrice || 'N/A';
        const daytimeAirconPrice = card.dataset.daytimeAirconPrice || 'N/A';
        const nighttimeAirconPrice = card.dataset.nighttimeAirconPrice || 'N/A';
        const additionalPerHead = card.dataset.additionalPerHead || 'N/A';
        const minCap = card.dataset.minCap || 'N/A';
        const maxCap = card.dataset.maxCap || 'N/A';

        let occupied = [];
        let reserved = [];
        try {
            occupied = JSON.parse(card.dataset.occupiedJson || '[]');
            reserved = JSON.parse(card.dataset.reservedJson || '[]');
        } catch (e) {}

        if (modalTitle) modalTitle.textContent = displayName;
        if (modalStatusBadge) {
            if (occupied.length > 0) {
                modalStatusBadge.textContent = 'Occupied';
                modalStatusBadge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800';
            } else if (reserved.length > 0) {
                modalStatusBadge.textContent = 'Reserved';
                modalStatusBadge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800';
            } else {
                modalStatusBadge.textContent = 'Available';
                modalStatusBadge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800';
            }
        }
        if (modalDesc) modalDesc.textContent = description;
        if (modalDaytimePrice) modalDaytimePrice.textContent = daytimePrice;
        if (modalNighttimePrice) modalNighttimePrice.textContent = nighttimePrice;
        if (modalDayAircon) modalDayAircon.textContent = daytimeAirconPrice;
        if (modalNightAircon) modalNightAircon.textContent = nighttimeAirconPrice;
        if (modalAddHead) modalAddHead.textContent = additionalPerHead;
        if (modalCapacity) modalCapacity.textContent = `${minCap} - ${maxCap} guests`;

        const allImages = Array.from(new Set([imageSrc, ...(Array.isArray(subImages) ? subImages : [])].filter(Boolean)));
        if (allImages.length > 0) {
            if (modalImg) {
                modalImg.src = allImages[0];
                modalImg.style.display = 'block';
            }
            if (modalImgPlaceholder) modalImgPlaceholder.style.display = 'none';
        } else {
            if (modalImg) modalImg.style.display = 'none';
            if (modalImgPlaceholder) modalImgPlaceholder.style.display = 'flex';
        }

        if (modalSubImages) {
            modalSubImages.innerHTML = '';
            if (allImages.length > 1) {
                modalSubImages.classList.remove('hidden');
                allImages.forEach((src, idx) => {
                    const thumbBtn = document.createElement('button');
                    thumbBtn.type = 'button';
                    thumbBtn.className = `relative h-14 w-20 shrink-0 overflow-hidden rounded-lg border-2 transition-all cursor-pointer bg-[#f4f7f5] dark:bg-[#121513] ${idx === 0 ? 'border-emerald-600 ring-2 ring-emerald-500/30' : 'border-[#dbe3de] dark:border-[#282c29] opacity-75 hover:opacity-100'}`;
                    thumbBtn.setAttribute('aria-label', `View photo ${idx + 1}`);
                    thumbBtn.innerHTML = `<img src="${escapeOccHtml(src)}" alt="${escapeOccHtml(displayName)} photo ${idx + 1}" class="h-full w-full object-cover">`;
                    thumbBtn.addEventListener('click', () => {
                        if (modalImg) modalImg.src = src;
                        modalSubImages.querySelectorAll('button').forEach((b) => {
                            b.classList.remove('border-emerald-600', 'ring-2', 'ring-emerald-500/30');
                            b.classList.add('border-[#dbe3de]', 'dark:border-[#282c29]', 'opacity-75');
                        });
                        thumbBtn.classList.add('border-emerald-600', 'ring-2', 'ring-emerald-500/30');
                        thumbBtn.classList.remove('border-[#dbe3de]', 'dark:border-[#282c29]', 'opacity-75');
                    });
                    modalSubImages.appendChild(thumbBtn);
                });
            } else {
                modalSubImages.classList.add('hidden');
            }
        }

        if (modalStatusList) {
            modalStatusList.innerHTML = '';
            const formatSlotDisplay = (val) => {
                if (!val) return '';
                return String(val).replace(/nighttime/gi, 'Overnight');
            };

            if (occupied.length === 0 && reserved.length === 0) {
                modalStatusList.innerHTML = '<p class="status-empty">Available for booking today.</p>';
            } else {
                occupied.forEach(item => {
                    const div = document.createElement('div');
                    div.className = 'status-badge status-badge--occupied';
                    const guestCount = Number(item.guest_count ?? 0);
                    const sharedTag = item.is_shared_group ? ` &middot; <span class="rounded-full bg-amber-500/90 text-white px-2 py-0.5 text-xs font-bold shadow-sm">Shared Group (${item.total_amenities_count || 2} Amenities)</span>` : '';
                    const slotLabel = formatSlotDisplay(item.time_slot_label || item.time_slot);
                    div.innerHTML = `<strong>Occupied</strong> (Reservation #${formatReservationId(item.reservation_id)} - ${slotLabel})${sharedTag} &middot; ${guestCount} guest${guestCount === 1 ? '' : 's'} inside`;
                    modalStatusList.appendChild(div);
                });
                reserved.forEach(item => {
                    const div = document.createElement('div');
                    div.className = 'status-badge status-badge--reserved';
                    const sharedTag = item.is_shared_group ? ` &middot; <span class="rounded-full bg-amber-500/90 text-white px-2 py-0.5 text-xs font-bold shadow-sm">Shared Group (${item.total_amenities_count || 2} Amenities)</span>` : '';
                    const reservationDate = item.reservation_date || item.date || 'Today';
                    const slotLabel = formatSlotDisplay(item.time_slot_label || item.time_slot);
                    div.innerHTML = `<strong>Reserved</strong> (${reservationDate}) (Reservation #${formatReservationId(item.reservation_id)} - ${slotLabel})${sharedTag}`;
                    modalStatusList.appendChild(div);
                });
            }
        }

        detailModal.classList.add('is-open');
        detailModal.setAttribute('aria-hidden', 'false');
    }

    function closeDetailModal() {
        const detailModal = getAmenityDetailModal();
        if (!detailModal) return;
        detailModal.classList.remove('is-open');
        detailModal.setAttribute('aria-hidden', 'true');
    }

    // ------------------------------------------------------------
    // 6. CARD EVENTS & KPI ANIMATIONS
    // ------------------------------------------------------------
    function bindCardEvents() {
        const cards = document.querySelectorAll('.occupancy-card');
        cards.forEach(card => {
            card.onclick = function() {
                openDetailModal(this);
            };

            card.setAttribute('tabindex', '0');
            card.setAttribute('role', 'button');
            card.setAttribute('aria-label', `View details for ${card.querySelector('.occupancy-card__name')?.textContent || 'Amenity'}`);

            card.onkeydown = function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.click();
                }
            };
        });
    }

    function animateKpiCounters() {
        document.querySelectorAll('.occupancy-stat__value[data-count]').forEach(el => {
            const target = parseInt(el.dataset.count || '0', 10);
            el.textContent = isNaN(target) ? 0 : target;
        });
    }

    function rebindContainerEvents() {
        bindCategoryPills();
        bindCardEvents();
        animateKpiCounters();
        applyFilters();
    }

    // ------------------------------------------------------------
    // 7. INPUT LISTENERS
    // ------------------------------------------------------------
    const searchInput = document.getElementById('searchAmenities');
    if (searchInput) {
        const savedSearch = readSessionState(OCC_SEARCH_STORAGE_KEY, '');
        if (savedSearch && !searchInput.value) {
            searchInput.value = savedSearch;
            toggleClearSearchBtn();
        }
        searchInput.oninput = () => {
            writeSessionState(OCC_SEARCH_STORAGE_KEY, searchInput.value);
            toggleClearSearchBtn();
            applyFilters();
        };
    }

    const availabilityFilter = document.getElementById('availabilityFilter');
    if (availabilityFilter) {
        const savedAvail = readSessionState(OCC_AVAILABILITY_STORAGE_KEY, 'all');
        if (savedAvail && Array.from(availabilityFilter.options).some(opt => opt.value === savedAvail)) {
            availabilityFilter.value = savedAvail;
        }
        availabilityFilter.onchange = () => {
            writeSessionState(OCC_AVAILABILITY_STORAGE_KEY, availabilityFilter.value);
            applyFilters();
        };
    }

    // ------------------------------------------------------------
    // 8. DELEGATED EVENT HANDLER (GLOBAL & ROBUST)
    // ------------------------------------------------------------
    if (!window.__staffOccupancyDelegatedBound) {
        window.__staffOccupancyDelegatedBound = true;

        document.addEventListener('click', (e) => {
            // A. Open date modal
            if (e.target.closest('#openDateFilterModalBtn')) {
                e.preventDefault();
                openModal();
                return;
            }

            // B. Close date modal
            if (e.target.closest('#closeDateFilterModalBtn') || e.target.closest('#modalCancelFilterBtn')) {
                e.preventDefault();
                closeModal();
                return;
            }

            // C. Apply date filter
            if (e.target.closest('#modalApplyFilterBtn')) {
                e.preventDefault();
                applyDateFilter();
                return;
            }

            // D. Reset inside date modal
            if (e.target.closest('#modalResetFilterBtn')) {
                e.preventDefault();
                resetModalInputs();
                return;
            }

            // E. Quick Presets
            const presetBtn = e.target.closest('[data-preset]');
            if (presetBtn) {
                e.preventDefault();
                applyPreset(presetBtn.dataset.preset);
                return;
            }

            // F. Clear filters (Reset to Today)
            if (e.target.closest('#clearFiltersBtn')) {
                e.preventDefault();
                resetFiltersToToday();
                return;
            }

            // G. Clear search button
            if (e.target.closest('#clearSearchBtn')) {
                e.preventDefault();
                const searchInp = document.getElementById('searchAmenities');
                if (searchInp) {
                    searchInp.value = '';
                    writeSessionState(OCC_SEARCH_STORAGE_KEY, '');
                    toggleClearSearchBtn();
                    applyFilters();
                    searchInp.focus();
                }
                return;
            }

            // H. Backdrop click on date modal
            const dateModal = getDateFilterModal();
            if (dateModal && e.target === dateModal) {
                closeModal();
                return;
            }

            // I. Close Amenity Detail modal
            if (
                e.target.closest('#closeAmenityDetailModal') ||
                e.target.closest('#closeAmenityDetailModalBtn') ||
                e.target.closest('#closeAmenityDetailModalFooter')
            ) {
                e.preventDefault();
                closeDetailModal();
                return;
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const kpiModal = document.getElementById('occupancyKpiModal');
                if (kpiModal && !kpiModal.classList.contains('hidden')) {
                    closeOccKpiModal();
                    return;
                }
                const dateModal = getDateFilterModal();
                if (dateModal && !dateModal.classList.contains('hidden')) {
                    closeModal();
                    return;
                }
                const detailModal = getAmenityDetailModal();
                if (detailModal && detailModal.classList.contains('is-open')) {
                    closeDetailModal();
                    return;
                }
            }
        });
    }

    // ------------------------------------------------------------
    // 5. KPI COUNTER SUMMARY MODAL (Amenities, Occupied, Reserved, Available, Rate, Visitors)
    // ------------------------------------------------------------
    let activeOccKpiMode = 'all';
    let activeOccKpiCategory = 'all';
    let currentOccKpiRows = [];

    const escapeOccHtml = (val) => String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const parseCardJson = (raw) => {
        try { return JSON.parse(raw || '[]'); } catch { return []; }
    };

    const collectLiveAmenityItems = () => {
        const cards = Array.from(document.querySelectorAll('.occupancy-card'));
        return cards.map((card) => {
            const catEl = card.closest('.occupancy-category-group, .occupancy-category');
            const catTitle = catEl?.dataset?.category || catEl?.querySelector('h2, h3, .occupancy-category__title')?.textContent?.trim() || 'Amenities';
            const occupied = parseCardJson(card.dataset.occupiedJson);
            const reserved = parseCardJson(card.dataset.reservedJson);
            const status = occupied.length > 0 ? 'occupied' : (reserved.length > 0 ? 'reserved' : 'available');
            return {
                cardEl: card,
                id: card.dataset.amenityId || '',
                name: card.dataset.displayName || card.dataset.amenityName || 'Amenity',
                category: catTitle,
                dayPrice: card.dataset.daytimePrice || '—',
                nightPrice: card.dataset.nighttimePrice || '—',
                minCap: card.dataset.minCap || '—',
                maxCap: card.dataset.maxCap || '—',
                occupied,
                reserved,
                status,
            };
        });
    };

    const getOccStatusBadge = (status) => {
        if (status === 'occupied') return 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300';
        if (status === 'reserved') return 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300';
        return 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300';
    };

    const renderOccKpiTable = (rows) => {
        const thead = document.getElementById('occupancyKpiTableHead');
        const tbody = document.getElementById('occupancyKpiTableBody');
        const countEl = document.getElementById('occupancyKpiFooterCount');
        if (!thead || !tbody) return;

        if (activeOccKpiMode === 'visitors') {
            thead.innerHTML = `
                <tr>
                    <th class="px-4 py-2.5">Res #</th>
                    <th class="px-3 py-2.5">Guest / Booker</th>
                    <th class="px-3 py-2.5">Type</th>
                    <th class="px-3 py-2.5">Check-In &amp; Session</th>
                    <th class="px-4 py-2.5 text-right">Guests Inside</th>
                </tr>
            `;
            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-xs text-slate-500 dark:text-slate-400">No checked-in visitors without an amenity right now.</td></tr>';
                if (countEl) countEl.textContent = '0 visitor groups';
                return;
            }
            tbody.innerHTML = rows.map(v => `
                <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                    <td class="px-4 py-2.5 font-semibold text-slate-700 dark:text-slate-200 whitespace-nowrap">#${escapeOccHtml(formatReservationId(v.id))}</td>
                    <td class="px-3 py-2.5 font-medium text-slate-900 dark:text-white">${escapeOccHtml(v.booker_name)}</td>
                    <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 whitespace-nowrap">${escapeOccHtml(v.reservation_type)}</td>
                    <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 whitespace-nowrap">${escapeOccHtml(v.check_in_at)} · ${escapeOccHtml(v.slot)}</td>
                    <td class="px-4 py-2.5 text-right font-semibold text-slate-900 dark:text-white whitespace-nowrap">${Number(v.guests_inside || 0)}</td>
                </tr>
            `).join('');
            if (countEl) countEl.textContent = `Showing ${rows.length} of ${currentOccKpiRows.length} visitor groups`;
            return;
        }

        if (activeOccKpiMode === 'rate') {
            thead.innerHTML = `
                <tr>
                    <th class="px-4 py-2.5">Category</th>
                    <th class="px-3 py-2.5 text-right">Total</th>
                    <th class="px-3 py-2.5 text-right">Occupied</th>
                    <th class="px-3 py-2.5 text-right">Reserved</th>
                    <th class="px-3 py-2.5 text-right">Available</th>
                    <th class="px-4 py-2.5 text-right">In Use %</th>
                </tr>
            `;
            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center text-xs text-slate-500 dark:text-slate-400">No category data found.</td></tr>';
                if (countEl) countEl.textContent = '0 categories';
                return;
            }
            tbody.innerHTML = rows.map(c => `
                <tr class="hover:bg-slate-50 dark:hover:bg-white/[0.02]">
                    <td class="px-4 py-2.5 font-semibold text-slate-900 dark:text-white">${escapeOccHtml(c.category)}</td>
                    <td class="px-3 py-2.5 text-right text-slate-700 dark:text-slate-200">${c.total}</td>
                    <td class="px-3 py-2.5 text-right font-medium text-rose-600 dark:text-rose-400">${c.occupied}</td>
                    <td class="px-3 py-2.5 text-right font-medium text-amber-600 dark:text-amber-400">${c.reserved}</td>
                    <td class="px-3 py-2.5 text-right font-medium text-emerald-600 dark:text-emerald-400">${c.available}</td>
                    <td class="px-4 py-2.5 text-right font-semibold text-slate-900 dark:text-white">${c.rate}%</td>
                </tr>
            `).join('');
            if (countEl) countEl.textContent = `Showing ${rows.length} categories`;
            return;
        }

        const showBookingCol = activeOccKpiMode === 'occupied' || activeOccKpiMode === 'reserved';
        thead.innerHTML = `
            <tr>
                <th class="px-4 py-2.5">Amenity</th>
                <th class="px-3 py-2.5">Category</th>
                <th class="px-3 py-2.5">Capacity</th>
                <th class="px-3 py-2.5">${showBookingCol ? 'Guest / Reservation' : 'Day / Night Rate'}</th>
                <th class="px-4 py-2.5 text-right">Status</th>
            </tr>
        `;

        if (!rows.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center text-xs text-slate-500 dark:text-slate-400">No matching amenities found.</td></tr>';
            if (countEl) countEl.textContent = '0 amenities';
            return;
        }

        tbody.innerHTML = rows.map(item => {
            const list = activeOccKpiMode === 'occupied' ? item.occupied : (activeOccKpiMode === 'reserved' ? item.reserved : []);
            const bookingSummary = list.length
                ? list.map(b => `${escapeOccHtml(b.booker_name || b.guest_name || 'Guest')} (#${escapeOccHtml(formatReservationId(b.reservation_id || b.id || ''))})`).join(', ')
                : `${escapeOccHtml(item.dayPrice)} / ${escapeOccHtml(item.nightPrice)}`;
            const statusLabel = item.status === 'occupied' ? 'Occupied' : (item.status === 'reserved' ? 'Reserved' : 'Available');

            return `
                <tr class="occ-kpi-amenity-row cursor-pointer transition-colors hover:bg-slate-50 dark:hover:bg-white/[0.04]" data-amenity-id="${escapeOccHtml(item.id)}" title="Click to view amenity details">
                    <td class="px-4 py-2.5 font-semibold text-[#155e3c] dark:text-emerald-400 whitespace-nowrap">${escapeOccHtml(item.name)}</td>
                    <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 whitespace-nowrap">${escapeOccHtml(item.category)}</td>
                    <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300 whitespace-nowrap">${escapeOccHtml(item.minCap)}–${escapeOccHtml(item.maxCap)} pax</td>
                    <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300">${showBookingCol ? bookingSummary : `${escapeOccHtml(item.dayPrice)} / ${escapeOccHtml(item.nightPrice)}`}</td>
                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                        <span class="inline-flex items-center rounded border px-2 py-0.5 text-[11px] font-semibold ${getOccStatusBadge(item.status)}">${statusLabel}</span>
                    </td>
                </tr>
            `;
        }).join('');
        if (countEl) countEl.textContent = `Showing ${rows.length} of ${currentOccKpiRows.length} amenities`;
    };

    function openOccKpiModal(mode) {
        const modal = document.getElementById('occupancyKpiModal');
        const titleEl = document.getElementById('occupancyKpiModalTitle');
        const subtitleEl = document.getElementById('occupancyKpiModalSubtitle');
        const statsEl = document.getElementById('occupancyKpiStats');
        const searchInp = document.getElementById('occupancyKpiSearchInput');
        if (!modal) return;

        activeOccKpiMode = mode;
        const allItems = collectLiveAmenityItems();
        const occCount = allItems.filter(i => i.status === 'occupied').length;
        const resCount = allItems.filter(i => i.status === 'reserved').length;
        const availCount = allItems.filter(i => i.status === 'available').length;

        if (mode === 'occupied') {
            currentOccKpiRows = allItems.filter(i => i.status === 'occupied');
            if (titleEl) titleEl.textContent = 'Occupied Amenities';
            if (subtitleEl) subtitleEl.textContent = 'Units currently occupied by checked-in guests';
            if (statsEl) statsEl.innerHTML = `<span>Occupied: <strong class="text-rose-600 dark:text-rose-400">${occCount}</strong></span><span>Total Units: <strong>${allItems.length}</strong></span>`;
        } else if (mode === 'reserved') {
            currentOccKpiRows = allItems.filter(i => i.status === 'reserved');
            if (titleEl) titleEl.textContent = 'Reserved Amenities';
            if (subtitleEl) subtitleEl.textContent = 'Units with upcoming reservations for the selected schedule';
            if (statsEl) statsEl.innerHTML = `<span>Reserved: <strong class="text-amber-600 dark:text-amber-400">${resCount}</strong></span><span>Total Units: <strong>${allItems.length}</strong></span>`;
        } else if (mode === 'available') {
            currentOccKpiRows = allItems.filter(i => i.status === 'available');
            if (titleEl) titleEl.textContent = 'Available Amenities';
            if (subtitleEl) subtitleEl.textContent = 'Units ready to book for the selected schedule';
            if (statsEl) statsEl.innerHTML = `<span>Available: <strong class="text-emerald-600 dark:text-emerald-400">${availCount}</strong></span><span>Total Units: <strong>${allItems.length}</strong></span>`;
        } else if (mode === 'rate') {
            const byCat = {};
            allItems.forEach(item => {
                if (!byCat[item.category]) {
                    byCat[item.category] = { category: item.category, total: 0, occupied: 0, reserved: 0, available: 0, rate: 0 };
                }
                byCat[item.category].total++;
                byCat[item.category][item.status]++;
            });
            currentOccKpiRows = Object.values(byCat).map(c => ({
                ...c,
                rate: c.total > 0 ? Math.round(((c.occupied + c.reserved) / c.total) * 100) : 0,
            }));
            const overallRate = allItems.length > 0 ? Math.round(((occCount + resCount) / allItems.length) * 100) : 0;
            if (titleEl) titleEl.textContent = 'Occupancy Rate Breakdown';
            if (subtitleEl) subtitleEl.textContent = 'Utilization across each amenity category';
            if (statsEl) statsEl.innerHTML = `<span>Overall Rate: <strong>${overallRate}%</strong></span><span>In Use: <strong>${occCount + resCount} of ${allItems.length}</strong></span>`;
        } else if (mode === 'visitors') {
            currentOccKpiRows = Array.isArray(window.OCCUPANCY_VISITORS_LIST) ? window.OCCUPANCY_VISITORS_LIST : [];
            const totalPax = currentOccKpiRows.reduce((s, v) => s + Number(v.guests_inside || 0), 0);
            if (titleEl) titleEl.textContent = 'Visitors Inside (No Amenity)';
            if (subtitleEl) subtitleEl.textContent = 'Checked-in guests currently inside without a reserved cottage or room';
            if (statsEl) statsEl.innerHTML = `<span>Total Guests: <strong>${totalPax}</strong></span><span>Groups: <strong>${currentOccKpiRows.length}</strong></span>`;
        } else {
            currentOccKpiRows = allItems;
            if (titleEl) titleEl.textContent = 'All Amenities Summary';
            if (subtitleEl) subtitleEl.textContent = 'Complete list of park units and live availability';
            if (statsEl) statsEl.innerHTML = `<span>Total: <strong>${allItems.length}</strong></span><span class="text-emerald-600 dark:text-emerald-400">Available: <strong>${availCount}</strong></span><span class="text-rose-600 dark:text-rose-400">Occupied: <strong>${occCount}</strong></span><span class="text-amber-600 dark:text-amber-400">Reserved: <strong>${resCount}</strong></span>`;
        }

        if (searchInp) searchInp.value = '';
        activeOccKpiCategory = 'all';
        renderOccKpiCategoryButtons();
        applyOccKpiFilters();

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
    }

    function renderOccKpiCategoryButtons() {
        const bar = document.getElementById('occupancyKpiCategoryBar');
        if (!bar) return;

        const supportsCategories = ['all', 'occupied', 'reserved', 'available'].includes(activeOccKpiMode);
        if (!supportsCategories || !currentOccKpiRows.length) {
            bar.classList.add('hidden');
            bar.classList.remove('flex');
            bar.innerHTML = '';
            return;
        }

        const counts = {};
        currentOccKpiRows.forEach((item) => {
            const cat = item.category || 'Other';
            counts[cat] = (counts[cat] || 0) + 1;
        });

        const categories = Object.keys(counts);
        const makeBtn = (catKey, label, count) => {
            const isActive = activeOccKpiCategory === catKey;
            const cls = isActive
                ? 'inline-flex h-7 cursor-pointer items-center gap-1.5 rounded-lg bg-[#155e3c] px-2.5 text-[11px] font-semibold text-white'
                : 'inline-flex h-7 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-[11px] font-medium text-slate-700 transition-colors hover:bg-slate-100 dark:border-white/10 dark:bg-white/5 dark:text-slate-200 dark:hover:bg-white/10';
            return `<button type="button" class="${cls}" data-occ-kpi-cat="${escapeOccHtml(catKey)}"><span>${escapeOccHtml(label)}</span><span class="opacity-75">${count}</span></button>`;
        };

        bar.innerHTML = makeBtn('all', 'All', currentOccKpiRows.length)
            + categories.map(cat => makeBtn(cat, cat, counts[cat])).join('');
        bar.classList.remove('hidden');
        bar.classList.add('flex');
    }

    function applyOccKpiFilters() {
        const searchInp = document.getElementById('occupancyKpiSearchInput');
        const q = (searchInp?.value || '').trim().toLowerCase();
        const supportsCategories = ['all', 'occupied', 'reserved', 'available'].includes(activeOccKpiMode);

        let filtered = currentOccKpiRows;
        if (supportsCategories && activeOccKpiCategory !== 'all') {
            filtered = filtered.filter(item => (item.category || 'Other') === activeOccKpiCategory);
        }
        if (q) {
            filtered = filtered.filter(item => JSON.stringify(item).toLowerCase().includes(q));
        }
        renderOccKpiTable(filtered);
    }

    function closeOccKpiModal() {
        const modal = document.getElementById('occupancyKpiModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
    }

    if (!window.__occKpiModalBound) {
        window.__occKpiModalBound = true;
        document.addEventListener('click', (e) => {
            const kpiCard = e.target.closest('[data-kpi-modal]');
            if (kpiCard) {
                openOccKpiModal(kpiCard.dataset.kpiModal);
                return;
            }
            const catBtn = e.target.closest('[data-occ-kpi-cat]');
            if (catBtn) {
                activeOccKpiCategory = catBtn.dataset.occKpiCat || 'all';
                renderOccKpiCategoryButtons();
                applyOccKpiFilters();
                return;
            }
            if (e.target.closest('#closeOccKpiModalXBtn') || e.target.closest('#closeOccKpiModalBtn') || e.target.hasAttribute('data-close-occ-kpi-modal')) {
                closeOccKpiModal();
                return;
            }
            const amRow = e.target.closest('tr.occ-kpi-amenity-row');
            if (amRow) {
                const amId = amRow.dataset.amenityId;
                closeOccKpiModal();
                const card = document.querySelector(`.occupancy-card[data-amenity-id="${amId}"]`);
                card?.click();
            }
        });
        document.addEventListener('keydown', (e) => {
            if ((e.key === 'Enter' || e.key === ' ') && e.target.matches('[data-kpi-modal]')) {
                e.preventDefault();
                openOccKpiModal(e.target.dataset.kpiModal);
            }
        });
        document.addEventListener('input', (e) => {
            if (e.target.id !== 'occupancyKpiSearchInput') return;
            applyOccKpiFilters();
        });
    }

    // Initial run
    updateTriggerButtonUI();
    toggleClearSearchBtn();
    rebindContainerEvents();
};

document.addEventListener('DOMContentLoaded', () => window.AppPage['staff_occupancy_monitor']());