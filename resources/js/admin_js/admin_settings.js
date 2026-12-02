window.AppPage = window.AppPage || {};
window.AppPage['admin_settings'] = function () {
    // Drill-down navigation functionality
    const settingsMenu = document.getElementById('settingsMenu');
    const menuCards = document.querySelectorAll('.admin-settings__menu-card, #settingsMenu [data-target]');
    const contentSections = document.querySelectorAll('.admin-settings__content');
    const backButtons = document.querySelectorAll('.admin-settings__back-btn');

    // Handle menu card clicks
    menuCards.forEach(card => {
        card.addEventListener('click', () => {
            const targetId = card.getAttribute('data-target');
            if (targetId) {
                try { sessionStorage.setItem('adminSettingsActiveSection', targetId); } catch (e) {}
            }

            // Hide menu
            if (settingsMenu) {
                settingsMenu.classList.add('admin-settings__menu--hidden');
            }

            // Show target content
            contentSections.forEach(section => {
                section.classList.add('admin-settings__content--hidden');
            });
            const targetContent = document.getElementById(targetId);
            if (targetContent) {
                targetContent.classList.remove('admin-settings__content--hidden');
            }
        });
    });

    // Handle back button clicks
    backButtons.forEach(backBtn => {
        backBtn.addEventListener('click', () => {
            try { sessionStorage.removeItem('adminSettingsActiveSection'); } catch (e) {}

            // Hide all content sections
            contentSections.forEach(section => {
                section.classList.add('admin-settings__content--hidden');
            });

            // Show menu
            if (settingsMenu) {
                settingsMenu.classList.remove('admin-settings__menu--hidden');
            }
        });
    });

    // Restore previously active section if any (URL ?section= takes precedence)
    try {
        const urlSection = new URLSearchParams(window.location.search).get('section');
        const savedSection = urlSection || sessionStorage.getItem('adminSettingsActiveSection');
        if (savedSection) {
            if (urlSection) sessionStorage.setItem('adminSettingsActiveSection', urlSection);
            const targetContent = document.getElementById(savedSection);
            if (targetContent && settingsMenu) {
                settingsMenu.classList.add('admin-settings__menu--hidden');
                contentSections.forEach(section => {
                    section.classList.add('admin-settings__content--hidden');
                });
                targetContent.classList.remove('admin-settings__content--hidden');
            }
        }
    } catch (e) {}

    // Park Activities management controls.
    const addActivityBtn = document.getElementById('addActivityBtn');
    const addActivityModal = document.getElementById('addActivityModal');
    const cancelActivityBtn = document.getElementById('cancelActivityBtn');
    const closeAddActivityXBtn = document.getElementById('closeAddActivityXBtn');
    const activityImageInput = document.getElementById('activityImageInput');
    const activityImagePreview = document.getElementById('activityImagePreview');
    const activityImagePlaceholder = document.getElementById('activityImagePlaceholder');

    // Move all dialogs/modals to body so dashboard stacking contexts and sticky header cannot cover them.
    document.querySelectorAll('.admin-settings__modal, #addActivityModal, #editActivityModal, #parkSettingsPreviewModal, #addGalleryModal, #editGalleryModal, #deleteGalleryModal').forEach(modalEl => {
        if (modalEl && modalEl.parentElement !== document.body) {
            document.body.appendChild(modalEl);
        }
    });

    const closeActivityModal = () => {
        addActivityModal?.classList.add('hidden');
        addActivityModal?.classList.remove('flex', 'is-open');
        addActivityModal?.setAttribute('aria-hidden', 'true');
        if (activityImageInput) activityImageInput.value = '';
        activityImagePreview?.classList.add('hidden');
        if (activityImagePreview) activityImagePreview.removeAttribute('src');
        activityImagePlaceholder?.classList.remove('hidden');
        window.dispatchEvent(new CustomEvent('modal:closed'));
    };

    addActivityBtn?.addEventListener('click', () => {
        addActivityModal?.classList.remove('hidden');
        addActivityModal?.classList.add('flex', 'is-open');
        addActivityModal?.setAttribute('aria-hidden', 'false');
    });

    cancelActivityBtn?.addEventListener('click', closeActivityModal);
    closeAddActivityXBtn?.addEventListener('click', closeActivityModal);

    addActivityModal?.addEventListener('click', (event) => {
        if (event.target === addActivityModal) closeActivityModal();
    });

    activityImageInput?.addEventListener('change', () => {
        const file = activityImageInput.files?.[0];
        if (!file || !activityImagePreview) {
            activityImagePreview?.classList.add('hidden');
            activityImagePlaceholder?.classList.remove('hidden');
            return;
        }

        const previewUrl = URL.createObjectURL(file);
        activityImagePreview.src = previewUrl;
        activityImagePreview.classList.remove('hidden');
        activityImagePlaceholder?.classList.add('hidden');
        activityImagePreview.onload = () => URL.revokeObjectURL(previewUrl);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && addActivityModal?.classList.contains('flex')) closeActivityModal();
    });

    if (new URLSearchParams(window.location.search).get('section') === 'park-activities') {
        settingsMenu?.classList.add('admin-settings__menu--hidden');
        contentSections.forEach((section) => section.classList.add('admin-settings__content--hidden'));
        document.getElementById('park-activities')?.classList.remove('admin-settings__content--hidden');
    }

    // Edit Activity Modal & Search/Filter/Sort
    const editActivityModal = document.getElementById('editActivityModal');
    const editActivityForm = document.getElementById('editActivityForm');
    const editActivityNameInput = document.getElementById('editActivityNameInput');
    const editActivityDescInput = document.getElementById('editActivityDescInput');
    const editActivityImageInput = document.getElementById('editActivityImageInput');
    const editActivityImagePreview = document.getElementById('editActivityImagePreview');
    const editActivityImagePlaceholder = document.getElementById('editActivityImagePlaceholder');
    const closeEditActivityXBtn = document.getElementById('closeEditActivityXBtn');
    const cancelEditActivityBtn = document.getElementById('cancelEditActivityBtn');

    const closeEditActivityModal = () => {
        if (!editActivityModal) return;
        editActivityModal.classList.add('hidden');
        editActivityModal.classList.remove('flex', 'is-open');
        if (editActivityImageInput) editActivityImageInput.value = '';
    };

    const openEditActivityModal = (card) => {
        if (!editActivityModal || !card) return;
        const updateUrl = card.dataset.updateUrl || '';
        const name = card.dataset.activityName || '';
        const desc = card.dataset.activityDesc || '';
        const imgUrl = card.dataset.activityImage || '';

        if (editActivityForm) editActivityForm.action = updateUrl;
        if (editActivityNameInput) editActivityNameInput.value = name;
        if (editActivityDescInput) editActivityDescInput.value = desc;
        if (editActivityImageInput) editActivityImageInput.value = '';

        if (imgUrl && editActivityImagePreview) {
            editActivityImagePreview.src = imgUrl;
            editActivityImagePreview.classList.remove('hidden');
            editActivityImagePlaceholder?.classList.add('hidden');
        } else {
            editActivityImagePreview?.classList.add('hidden');
            editActivityImagePreview?.removeAttribute('src');
            editActivityImagePlaceholder?.classList.remove('hidden');
        }

        editActivityModal.classList.remove('hidden');
        editActivityModal.classList.add('flex', 'is-open');
        editActivityNameInput?.focus();
    };

    document.querySelectorAll('[data-edit-activity]').forEach((button) => {
        button.addEventListener('click', () => {
            const card = button.closest('.park-activity-card');
            openEditActivityModal(card);
        });
    });

    closeEditActivityXBtn?.addEventListener('click', closeEditActivityModal);
    cancelEditActivityBtn?.addEventListener('click', closeEditActivityModal);
    editActivityModal?.addEventListener('click', (event) => {
        if (event.target === editActivityModal || event.target.hasAttribute('data-close-edit-activity')) {
            closeEditActivityModal();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && editActivityModal?.classList.contains('flex')) {
            closeEditActivityModal();
        }
    });

    editActivityImageInput?.addEventListener('change', () => {
        const file = editActivityImageInput.files?.[0];
        if (!file || !editActivityImagePreview) return;
        const previewUrl = URL.createObjectURL(file);
        editActivityImagePreview.src = previewUrl;
        editActivityImagePreview.classList.remove('hidden');
        editActivityImagePlaceholder?.classList.add('hidden');
        editActivityImagePreview.onload = () => URL.revokeObjectURL(previewUrl);
    });

    // Search, Filter & Sort for Park Activities
    const parkActivitiesGrid = document.getElementById('parkActivitiesGrid');
    const parkActivitiesSearchInput = document.getElementById('parkActivitiesSearchInput');
    const parkActivitiesImageFilter = document.getElementById('parkActivitiesImageFilter');
    const parkActivitiesSortSelect = document.getElementById('parkActivitiesSortSelect');
    const parkActivitiesCountLabel = document.getElementById('parkActivitiesCountLabel');
    const parkActivitiesEmptyFilter = document.getElementById('parkActivitiesEmptyFilter');

    const applyParkActivitiesFilterAndSort = () => {
        if (!parkActivitiesGrid) return;
        const cards = Array.from(parkActivitiesGrid.querySelectorAll('.park-activity-card'));
        const q = (parkActivitiesSearchInput?.value || '').trim().toLowerCase();
        const imgFilter = parkActivitiesImageFilter?.value || 'all';
        const sortBy = parkActivitiesSortSelect?.value || 'default';

        cards.sort((a, b) => {
            if (sortBy === 'name_asc') {
                return (a.dataset.activityName || '').localeCompare(b.dataset.activityName || '');
            }
            if (sortBy === 'name_desc') {
                return (b.dataset.activityName || '').localeCompare(a.dataset.activityName || '');
            }
            if (sortBy === 'newest') {
                return Number(b.dataset.activityCreated || 0) - Number(a.dataset.activityCreated || 0);
            }
            if (sortBy === 'oldest') {
                return Number(a.dataset.activityCreated || 0) - Number(b.dataset.activityCreated || 0);
            }
            return Number(a.dataset.activityIndex || 0) - Number(b.dataset.activityIndex || 0);
        });

        let visibleCount = 0;
        cards.forEach((card) => {
            parkActivitiesGrid.appendChild(card);
            const name = (card.dataset.activityName || '').toLowerCase();
            const desc = (card.dataset.activityDesc || '').toLowerCase();
            const hasImage = card.dataset.activityHasImage === '1';

            const matchesQuery = !q || name.includes(q) || desc.includes(q);
            const matchesImg = imgFilter === 'all'
                || (imgFilter === 'with_image' && hasImage)
                || (imgFilter === 'without_image' && !hasImage);

            const show = matchesQuery && matchesImg;
            card.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });

        if (parkActivitiesCountLabel) {
            parkActivitiesCountLabel.textContent = `${visibleCount} ${visibleCount === 1 ? 'activity' : 'activities'}`;
        }
        if (parkActivitiesEmptyFilter) {
            parkActivitiesEmptyFilter.classList.toggle('hidden', visibleCount > 0 || cards.length === 0);
        }
    };

    parkActivitiesSearchInput?.addEventListener('input', applyParkActivitiesFilterAndSort);
    parkActivitiesImageFilter?.addEventListener('change', applyParkActivitiesFilterAndSort);
    parkActivitiesSortSelect?.addEventListener('change', applyParkActivitiesFilterAndSort);

    // Gallery Settings management controls
    const gallerySearchInput = document.getElementById('gallerySearchInput');
    const gallerySettingsGrid = document.getElementById('gallerySettingsGrid');
    const galleryCountLabel = document.getElementById('galleryCountLabel');
    const galleryEmptyFilter = document.getElementById('galleryEmptyFilter');

    if (gallerySearchInput && gallerySettingsGrid) {
        gallerySearchInput.addEventListener('input', () => {
            const q = gallerySearchInput.value.trim().toLowerCase();
            const cards = Array.from(gallerySettingsGrid.querySelectorAll('.gallery-setting-card'));
            let visible = 0;
            cards.forEach(card => {
                const fname = (card.dataset.galleryFilename || '').toLowerCase();
                const show = !q || fname.includes(q);
                card.classList.toggle('hidden', !show);
                if (show) visible++;
            });
            if (galleryCountLabel) {
                galleryCountLabel.textContent = `${visible} ${visible === 1 ? 'photo' : 'photos'}`;
            }
            if (galleryEmptyFilter) {
                galleryEmptyFilter.classList.toggle('hidden', visible > 0 || cards.length === 0);
            }
        });
    }

    const addGalleryModal = document.getElementById('addGalleryModal');
    const addGalleryImageBtn = document.getElementById('addGalleryImageBtn');
    const cancelAddGalleryBtn = document.getElementById('cancelAddGalleryBtn');
    const closeAddGalleryXBtn = document.getElementById('closeAddGalleryXBtn');
    const addGalleryImagesInput = document.getElementById('addGalleryImagesInput');
    const addGalleryPreviewGrid = document.getElementById('addGalleryPreviewGrid');

    const closeAddGalleryModal = () => {
        if (!addGalleryModal) return;
        addGalleryModal.style.display = 'none';
        if (addGalleryImagesInput) addGalleryImagesInput.value = '';
        if (addGalleryPreviewGrid) {
            addGalleryPreviewGrid.innerHTML = '';
            addGalleryPreviewGrid.classList.add('hidden');
        }
    };

    addGalleryImageBtn?.addEventListener('click', () => {
        if (addGalleryModal) addGalleryModal.style.display = 'flex';
    });
    cancelAddGalleryBtn?.addEventListener('click', closeAddGalleryModal);
    closeAddGalleryXBtn?.addEventListener('click', closeAddGalleryModal);
    addGalleryModal?.addEventListener('click', (e) => {
        if (e.target === addGalleryModal) closeAddGalleryModal();
    });

    addGalleryImagesInput?.addEventListener('change', (e) => {
        if (!addGalleryPreviewGrid) return;
        addGalleryPreviewGrid.innerHTML = '';
        const files = Array.from(e.target.files || []);
        if (files.length === 0) {
            addGalleryPreviewGrid.classList.add('hidden');
            return;
        }
        addGalleryPreviewGrid.classList.remove('hidden');
        files.forEach(file => {
            const reader = new FileReader();
            reader.onload = (ev) => {
                const img = document.createElement('img');
                img.src = ev.target.result;
                img.alt = file.name;
                img.className = 'h-20 w-full rounded-lg border border-[var(--border)] object-cover';
                addGalleryPreviewGrid.appendChild(img);
            };
            reader.readAsDataURL(file);
        });
    });

    const editGalleryModal = document.getElementById('editGalleryModal');
    const editGalleryCurrentFilename = document.getElementById('editGalleryCurrentFilename');
    const editGalleryPreviewImg = document.getElementById('editGalleryPreviewImg');
    const editGalleryNewName = document.getElementById('editGalleryNewName');
    const editGalleryReplaceInput = document.getElementById('editGalleryReplaceInput');
    const cancelEditGalleryBtn = document.getElementById('cancelEditGalleryBtn');
    const closeEditGalleryXBtn = document.getElementById('closeEditGalleryXBtn');

    const closeEditGalleryModal = () => {
        if (!editGalleryModal) return;
        editGalleryModal.style.display = 'none';
        if (editGalleryReplaceInput) editGalleryReplaceInput.value = '';
    };

    document.querySelectorAll('[data-edit-gallery-image]').forEach(btn => {
        btn.addEventListener('click', () => {
            const filename = btn.getAttribute('data-edit-gallery-image') || '';
            const url = btn.getAttribute('data-edit-gallery-url') || '';
            if (editGalleryCurrentFilename) editGalleryCurrentFilename.value = filename;
            if (editGalleryNewName) editGalleryNewName.value = filename.replace(/\.[^.]+$/, '');
            if (editGalleryPreviewImg) editGalleryPreviewImg.src = url;
            if (editGalleryReplaceInput) editGalleryReplaceInput.value = '';
            if (editGalleryModal) editGalleryModal.style.display = 'flex';
        });
    });

    editGalleryReplaceInput?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (!file || !editGalleryPreviewImg) return;
        const reader = new FileReader();
        reader.onload = (ev) => { editGalleryPreviewImg.src = ev.target.result; };
        reader.readAsDataURL(file);
    });

    cancelEditGalleryBtn?.addEventListener('click', closeEditGalleryModal);
    closeEditGalleryXBtn?.addEventListener('click', closeEditGalleryModal);
    editGalleryModal?.addEventListener('click', (e) => {
        if (e.target === editGalleryModal) closeEditGalleryModal();
    });

    const deleteGalleryModal = document.getElementById('deleteGalleryModal');
    const deleteGalleryFilenameInput = document.getElementById('deleteGalleryFilenameInput');
    const deleteGalleryFilenameLabel = document.getElementById('deleteGalleryFilenameLabel');
    const deleteGalleryPreviewImg = document.getElementById('deleteGalleryPreviewImg');
    const cancelDeleteGalleryBtn = document.getElementById('cancelDeleteGalleryBtn');

    const closeDeleteGalleryModal = () => {
        if (deleteGalleryModal) deleteGalleryModal.style.display = 'none';
    };

    document.querySelectorAll('[data-delete-gallery-image]').forEach(btn => {
        btn.addEventListener('click', () => {
            const filename = btn.getAttribute('data-delete-gallery-image') || '';
            const url = btn.getAttribute('data-delete-gallery-url') || '';
            if (deleteGalleryFilenameInput) deleteGalleryFilenameInput.value = filename;
            if (deleteGalleryFilenameLabel) deleteGalleryFilenameLabel.textContent = filename;
            if (deleteGalleryPreviewImg) deleteGalleryPreviewImg.src = url;
            if (deleteGalleryModal) deleteGalleryModal.style.display = 'flex';
        });
    });

    cancelDeleteGalleryBtn?.addEventListener('click', closeDeleteGalleryModal);
    deleteGalleryModal?.addEventListener('click', (e) => {
        if (e.target === deleteGalleryModal) closeDeleteGalleryModal();
    });

    // Park Settings Edit functionality
    const editParkSettingsBtn = document.getElementById('editParkSettingsBtn');
    const cancelParkSettingsBtn = document.getElementById('cancelParkSettingsBtn');
    const parkSettingsForm = document.getElementById('parkSettingsForm');
    const parkSettingsFormActions = document.getElementById('parkSettingsFormActions');
    const parkSettingsInputs = parkSettingsForm ? parkSettingsForm.querySelectorAll('input, select, textarea') : [];
    const parkSettingsSuccessModal = document.getElementById('parkSettingsSuccessModal');
    const closeParkSettingsSuccessModal = document.getElementById('closeParkSettingsSuccessModal');

    const parkStatusOpen = document.getElementById('park_status_open');
    const parkStatusClosed = document.getElementById('park_status_closed');
    const closeDescriptionWrapper = document.getElementById('closeDescriptionWrapper');
    const closeDescriptionInput = document.getElementById('close_description');

    // Handle Park Status Radio Toggle
    const updateCloseDescriptionVisibility = () => {
        if (parkStatusClosed?.checked) {
            closeDescriptionWrapper?.classList.remove('hidden');
        } else {
            closeDescriptionWrapper?.classList.add('hidden');
            if (closeDescriptionInput) {
                closeDescriptionInput.value = '';
            }
        }
    };

    parkStatusOpen?.addEventListener('change', updateCloseDescriptionVisibility);
    parkStatusClosed?.addEventListener('change', updateCloseDescriptionVisibility);

    // Store original values for cancel functionality
    let originalParkSettingsValues = {};
    let originalRadioValues = {};

    editParkSettingsBtn?.addEventListener('click', () => {
        // Store original values
        parkSettingsInputs.forEach(input => {
            if (input.type === 'radio') {
                if (input.checked) {
                    originalRadioValues[input.name] = input.value;
                }
            } else {
                originalParkSettingsValues[input.id || input.name] = input.value;
            }
            input.disabled = false;
        });

        // Show form actions, hide edit button
        parkSettingsFormActions?.classList.remove('admin-settings__form-actions--hidden');
        editParkSettingsBtn?.classList.add('admin-settings__btn--hidden');
    });

    cancelParkSettingsBtn?.addEventListener('click', () => {
        // Restore original values
        parkSettingsInputs.forEach(input => {
            if (input.type === 'radio') {
                input.checked = (originalRadioValues[input.name] === input.value);
            } else {
                input.value = originalParkSettingsValues[input.id || input.name] || '';
            }
            input.disabled = true;
        });

        updateCloseDescriptionVisibility();

        // Hide form actions, show edit button
        parkSettingsFormActions?.classList.add('admin-settings__form-actions--hidden');
        editParkSettingsBtn?.classList.remove('admin-settings__btn--hidden');
    });

    const parkSettingsPreviewModal = document.getElementById('parkSettingsPreviewModal');
    const parkSettingsPreviewList = document.getElementById('parkSettingsPreviewList');
    const closeParkSettingsPreviewXBtn = document.getElementById('closeParkSettingsPreviewXBtn');
    const cancelParkSettingsPreviewBtn = document.getElementById('cancelParkSettingsPreviewBtn');
    const confirmParkSettingsPreviewBtn = document.getElementById('confirmParkSettingsPreviewBtn');

    const escapeSettingsHtml = (val) => String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const formatTime12h = (val) => {
        if (!val) return '—';
        const parts = String(val).split(':');
        if (parts.length < 2) return val;
        let h = parseInt(parts[0], 10);
        const m = parts[1].padStart(2, '0');
        if (Number.isNaN(h)) return val;
        const ampm = h >= 12 ? 'PM' : 'AM';
        h = h % 12 || 12;
        return `${h}:${m} ${ampm}`;
    };

    const formatFeeVal = (val) => `₱${Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

    const PARK_SETTING_FIELDS = [
        { key: 'park_status', label: 'Park Status', group: 'Status & Contact', type: 'radio', fmt: (v) => v === 'closed' ? 'Park Closed' : 'Park Open' },
        { key: 'close_description', label: 'Closure Notice', group: 'Status & Contact', type: 'text', fmt: (v) => v || '—' },
        { key: 'brenda_available', label: "Brenda's Availability", group: 'Status & Contact', type: 'radio', fmt: (v) => v === '0' ? 'Not in the Park' : 'In the Park' },
        { key: 'contact_number', label: 'Contact Number', group: 'Status & Contact', type: 'text', fmt: (v) => v || '—' },
        { key: 'email', label: 'Park Email', group: 'Status & Contact', type: 'text', fmt: (v) => v || '—' },
        { key: 'facebook_link', label: 'Facebook Link', group: 'Status & Contact', type: 'text', fmt: (v) => v || '—' },
        { key: 'daytime_start', label: 'Daytime Start', group: 'Operating Hours', type: 'time', fmt: formatTime12h },
        { key: 'daytime_end', label: 'Daytime End', group: 'Operating Hours', type: 'time', fmt: formatTime12h },
        { key: 'nighttime_start', label: 'Nighttime Start', group: 'Operating Hours', type: 'time', fmt: formatTime12h },
        { key: 'nighttime_end', label: 'Nighttime End', group: 'Operating Hours', type: 'time', fmt: formatTime12h },
        { key: 'daytime_adult_entrance_fee', label: 'Daytime Adult Entrance', group: 'Entrance & Pool Fees', type: 'fee', fmt: formatFeeVal },
        { key: 'daytime_child_entrance_fee', label: 'Daytime Child Entrance', group: 'Entrance & Pool Fees', type: 'fee', fmt: formatFeeVal },
        { key: 'day_pool_fee', label: 'Day Pool Fee', group: 'Entrance & Pool Fees', type: 'fee', fmt: formatFeeVal },
        { key: 'nighttime_adult_entrance_fee', label: 'Nighttime Adult Entrance', group: 'Entrance & Pool Fees', type: 'fee', fmt: formatFeeVal },
        { key: 'nighttime_child_entrance_fee', label: 'Nighttime Child Entrance', group: 'Entrance & Pool Fees', type: 'fee', fmt: formatFeeVal },
        { key: 'night_pool_fee', label: 'Night Pool Fee', group: 'Entrance & Pool Fees', type: 'fee', fmt: formatFeeVal },
    ];

    const collectParkSettingsDiffs = () => {
        const diffs = [];
        PARK_SETTING_FIELDS.forEach((field) => {
            let oldVal = '';
            let newVal = '';

            if (field.type === 'radio') {
                oldVal = String(originalRadioValues[field.key] ?? '');
                const checkedEl = parkSettingsForm?.querySelector(`input[name="${field.key}"]:checked`);
                newVal = String(checkedEl ? checkedEl.value : oldVal);
            } else {
                const el = document.getElementById(field.key) || parkSettingsForm?.querySelector(`[name="${field.key}"]`);
                oldVal = String(originalParkSettingsValues[field.key] ?? '');
                newVal = String(el ? el.value : '');
            }

            const isDifferent = field.type === 'fee'
                ? Math.abs(Number(oldVal || 0) - Number(newVal || 0)) > 0.001
                : field.type === 'time'
                    ? oldVal.slice(0, 5) !== newVal.slice(0, 5)
                    : oldVal.trim() !== newVal.trim();

            if (isDifferent) {
                diffs.push({
                    group: field.group,
                    label: field.label,
                    before: field.fmt(oldVal),
                    after: field.fmt(newVal),
                });
            }
        });
        return diffs;
    };

    const openParkSettingsPreviewModal = (diffs) => {
        if (!parkSettingsPreviewModal || !parkSettingsPreviewList) return;

        if (!diffs.length) {
            parkSettingsPreviewList.innerHTML = `
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-5 text-center text-xs text-slate-500 dark:border-white/10 dark:bg-white/[0.03] dark:text-slate-400">
                    No changes detected. Click <strong>Confirm &amp; Save</strong> to save as-is or <strong>Back to Edit</strong> to adjust.
                </div>
            `;
        } else {
            const grouped = {};
            diffs.forEach((d) => {
                (grouped[d.group] = grouped[d.group] || []).push(d);
            });

            parkSettingsPreviewList.innerHTML = Object.entries(grouped).map(([groupName, items]) => `
                <div>
                    <div class="mb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">${escapeSettingsHtml(groupName)}</div>
                    <div class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white dark:divide-white/10 dark:border-white/10 dark:bg-white/[0.02]">
                        ${items.map((item) => `
                            <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5">
                                <span class="font-medium text-slate-700 dark:text-slate-200">${escapeSettingsHtml(item.label)}</span>
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="text-slate-400 line-through">${escapeSettingsHtml(item.before)}</span>
                                    <span class="text-slate-400" aria-hidden="true">→</span>
                                    <span class="font-semibold text-[#155e3c] dark:text-emerald-400">${escapeSettingsHtml(item.after)}</span>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `).join('');
        }

        parkSettingsPreviewModal.classList.remove('hidden');
        parkSettingsPreviewModal.classList.add('flex');
    };

    const closeParkSettingsPreviewModal = () => {
        if (!parkSettingsPreviewModal) return;
        parkSettingsPreviewModal.classList.add('hidden');
        parkSettingsPreviewModal.classList.remove('flex');
    };

    const submitParkSettingsForm = async () => {
        if (!parkSettingsForm) return;
        const formData = new FormData(parkSettingsForm);
        if (confirmParkSettingsPreviewBtn) {
            confirmParkSettingsPreviewBtn.disabled = true;
            confirmParkSettingsPreviewBtn.textContent = 'Saving...';
        }

        try {
            const response = await fetch(parkSettingsForm.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                }
            });

            if (response.ok) {
                const data = await response.json();

                // Update original values
                parkSettingsInputs.forEach(input => {
                    if (input.type === 'radio') {
                        if (input.checked) {
                            originalRadioValues[input.name] = input.value;
                        }
                    } else {
                        originalParkSettingsValues[input.id || input.name] = input.value;
                    }
                    input.disabled = true;
                });

                closeParkSettingsPreviewModal();

                // Show success modal
                if (parkSettingsSuccessModal) {
                    parkSettingsSuccessModal.style.display = 'flex';
                }

                parkSettingsFormActions?.classList.add('admin-settings__form-actions--hidden');
                editParkSettingsBtn?.classList.remove('admin-settings__btn--hidden');

                // If header status pill exists, update it dynamically
                const headerStatusBadge = document.querySelector('[data-park-status-badge]');
                if (headerStatusBadge && data.park_status) {
                    if (data.park_status === 'closed') {
                        headerStatusBadge.className = 'dash-header__status-badge dash-header__status-badge--closed';
                        headerStatusBadge.setAttribute('data-status', 'closed');
                        headerStatusBadge.innerHTML = `
                            <span class="dash-header__status-dot"></span>
                            <span class="font-semibold">Park Closed</span>
                        `;
                        const tooltip = headerStatusBadge.parentElement?.querySelector('[data-park-status-tooltip]');
                        if (tooltip) {
                            tooltip.textContent = data.close_description || 'The park is temporarily closed.';
                        }
                    } else {
                        headerStatusBadge.className = 'dash-header__status-badge';
                        headerStatusBadge.setAttribute('data-status', 'open');
                        headerStatusBadge.innerHTML = `
                            <span class="dash-header__status-dot"></span>
                            <span class="font-semibold">Park Open</span>
                        `;
                        const tooltip = headerStatusBadge.parentElement?.querySelector('[data-park-status-tooltip]');
                        if (tooltip) {
                            tooltip.textContent = 'The park is currently open to visitors and guests.';
                        }
                    }
                }
            } else {
                const errorData = await response.json();
                console.error('Error updating park settings:', errorData);
            }
        } catch (error) {
            console.error('Error:', error);
        } finally {
            if (confirmParkSettingsPreviewBtn) {
                confirmParkSettingsPreviewBtn.disabled = false;
                confirmParkSettingsPreviewBtn.textContent = 'Confirm & Save';
            }
        }
    };

    // Handle park settings form submission -> open preview modal first
    parkSettingsForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        if (parkSettingsPreviewModal) {
            const diffs = collectParkSettingsDiffs();
            openParkSettingsPreviewModal(diffs);
        } else {
            submitParkSettingsForm();
        }
    });

    confirmParkSettingsPreviewBtn?.addEventListener('click', submitParkSettingsForm);
    cancelParkSettingsPreviewBtn?.addEventListener('click', closeParkSettingsPreviewModal);
    closeParkSettingsPreviewXBtn?.addEventListener('click', closeParkSettingsPreviewModal);
    parkSettingsPreviewModal?.addEventListener('click', (e) => {
        if (e.target === parkSettingsPreviewModal || e.target.hasAttribute('data-close-park-preview')) {
            closeParkSettingsPreviewModal();
        }
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && parkSettingsPreviewModal && !parkSettingsPreviewModal.classList.contains('hidden')) {
            closeParkSettingsPreviewModal();
        }
    });

    // Close success modal
    closeParkSettingsSuccessModal?.addEventListener('click', () => {
        if (parkSettingsSuccessModal) {
            parkSettingsSuccessModal.style.display = 'none';
        }
    });

    // Close modal when clicking outside
    parkSettingsSuccessModal?.addEventListener('click', (e) => {
        if (e.target === parkSettingsSuccessModal) {
            parkSettingsSuccessModal.style.display = 'none';
        }
    });

    const changePasswordForm = document.getElementById('changePasswordForm');
    const changeEmailForm = document.getElementById('changeEmailForm');
    const togglePasswordBtn = document.getElementById('togglePasswordBtn');
    const toggleEmailBtn = document.getElementById('toggleEmailBtn');
    const cancelPasswordBtn = document.getElementById('cancelPasswordBtn');
    const cancelEmailBtn = document.getElementById('cancelEmailBtn');
    const otpPasswordModal = document.getElementById('otpPasswordModal');
    const otpEmailModal = document.getElementById('otpEmailModal');
    const verifyPasswordOtpBtn = document.getElementById('verifyPasswordOtpBtn');
    const verifyEmailOtpBtn = document.getElementById('verifyEmailOtpBtn');
    const cancelPasswordOtpBtn = document.getElementById('cancelPasswordOtpBtn');
    const cancelEmailOtpBtn = document.getElementById('cancelEmailOtpBtn');
    const otpPasswordCodeInput = document.getElementById('otpPasswordCode');
    const otpEmailCodeInput = document.getElementById('otpEmailCode');

    // Get submit buttons
    const passwordSubmitBtn = changePasswordForm ? changePasswordForm.querySelector('button[type="submit"]') : null;
    const emailSubmitBtn = changeEmailForm ? changeEmailForm.querySelector('button[type="submit"]') : null;

    let pendingPasswordData = null;
    let pendingEmailData = null;
    let isPasswordLoading = false;
    let isEmailLoading = false;

    // ===== PASSWORD SECTION =====

    const changePasswordModal = document.getElementById('changePasswordModal');
    const changeEmailModal = document.getElementById('changeEmailModal');
    const closePasswordModalXBtn = document.getElementById('closePasswordModalXBtn');
    const closeEmailModalXBtn = document.getElementById('closeEmailModalXBtn');

    const setModalButtonsDisabled = (buttons, disabled) => {
        buttons.forEach((btn) => {
            if (!btn) return;
            btn.disabled = disabled;
            btn.classList.toggle('opacity-50', disabled);
            btn.classList.toggle('cursor-not-allowed', disabled);
        });
    };

    const closePasswordModal = () => {
        if (isPasswordLoading) return;
        if (changePasswordModal) {
            changePasswordModal.style.display = 'none';
            changePasswordModal.setAttribute('aria-hidden', 'true');
        }
        changePasswordForm?.reset();
        clearErrors(['currentPasswordError', 'newPasswordError', 'confirmPasswordError']);
    };

    const closeEmailModal = () => {
        if (isEmailLoading) return;
        if (changeEmailModal) {
            changeEmailModal.style.display = 'none';
            changeEmailModal.setAttribute('aria-hidden', 'true');
        }
        changeEmailForm?.reset();
        const errEl = document.getElementById('newEmailError');
        if (errEl) errEl.textContent = '';
    };

    // Open password modal
    if (togglePasswordBtn) {
        togglePasswordBtn.addEventListener('click', function () {
            if (changePasswordModal) {
                changePasswordModal.style.display = 'flex';
                changePasswordModal.setAttribute('aria-hidden', 'false');
            }
        });
    }

    // Cancel / close password modal
    if (cancelPasswordBtn) cancelPasswordBtn.addEventListener('click', closePasswordModal);
    if (closePasswordModalXBtn) closePasswordModalXBtn.addEventListener('click', closePasswordModal);
    if (changePasswordModal) {
        changePasswordModal.addEventListener('click', (e) => {
            if (e.target === changePasswordModal) closePasswordModal();
        });
    }

    // Handle Change Password Form
    if (changePasswordForm) {
        changePasswordForm.addEventListener('submit', async function (e) {
            e.preventDefault();

            const currentPassword = document.getElementById('currentPassword').value;
            const newPassword = document.getElementById('newPassword').value;
            const confirmPassword = document.getElementById('confirmPassword').value;

            // Clear previous errors
            clearErrors(['currentPasswordError', 'newPasswordError', 'confirmPasswordError']);

            // Validation
            if (!currentPassword || !newPassword || !confirmPassword) {
                showError('currentPasswordError', 'All fields are required');
                return;
            }

            if (newPassword.length < 8) {
                showError('newPasswordError', 'Password must be at least 8 characters');
                return;
            }

            if (newPassword !== confirmPassword) {
                showError('confirmPasswordError', 'Passwords do not match');
                return;
            }

            // Send OTP
            try {
                isPasswordLoading = true;
                setModalButtonsDisabled([cancelPasswordBtn, closePasswordModalXBtn], true);
                if (passwordSubmitBtn) {
                    passwordSubmitBtn.disabled = true;
                    passwordSubmitBtn.classList.add('loading');
                }
                const originalText = passwordSubmitBtn ? passwordSubmitBtn.textContent : 'Send OTP Code';
                if (passwordSubmitBtn) passwordSubmitBtn.textContent = 'Sending...';

                const response = await fetch('/admin/send-password-otp', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('input[name="_token"]')?.value || '',
                    },
                    body: JSON.stringify({
                        current_password: currentPassword,
                        new_password: newPassword,
                    }),
                });

                const data = await response.json();

                if (!response.ok) {
                    const errorFieldMap = {
                        current_password: 'currentPasswordError',
                        new_password: 'newPasswordError',
                        confirm_password: 'confirmPasswordError',
                    };
                    if (data.errors) {
                        Object.keys(data.errors).forEach((key) => {
                            const targetId = errorFieldMap[key] || (key + 'Error');
                            showError(targetId, data.errors[key][0]);
                        });
                    } else {
                        showError('currentPasswordError', data.message || 'Failed to send OTP');
                    }
                    isPasswordLoading = false;
                    setModalButtonsDisabled([cancelPasswordBtn, closePasswordModalXBtn], false);
                    if (passwordSubmitBtn) {
                        passwordSubmitBtn.disabled = false;
                        passwordSubmitBtn.classList.remove('loading');
                        passwordSubmitBtn.textContent = originalText;
                    }
                    return;
                }

                // Store password data for OTP verification
                pendingPasswordData = {
                    current_password: currentPassword,
                    new_password: newPassword,
                };

                // Show OTP Modal
                if (otpPasswordModal) otpPasswordModal.style.display = 'flex';
                if (otpPasswordCodeInput) otpPasswordCodeInput.focus();
                isPasswordLoading = false;
                setModalButtonsDisabled([cancelPasswordBtn, closePasswordModalXBtn], false);
                if (passwordSubmitBtn) {
                    passwordSubmitBtn.disabled = false;
                    passwordSubmitBtn.classList.remove('loading');
                    passwordSubmitBtn.textContent = originalText;
                }
            } catch (error) {
                console.error('Error:', error);
                showError('currentPasswordError', 'An error occurred. Please try again.');
                isPasswordLoading = false;
                setModalButtonsDisabled([cancelPasswordBtn, closePasswordModalXBtn], false);
                if (passwordSubmitBtn) {
                    passwordSubmitBtn.disabled = false;
                    passwordSubmitBtn.classList.remove('loading');
                    passwordSubmitBtn.textContent = 'Send OTP Code';
                }
            }
        });
    }

    // Handle Password OTP Verification
    if (verifyPasswordOtpBtn) {
        verifyPasswordOtpBtn.addEventListener('click', async function () {
            const otpCode = otpPasswordCodeInput ? otpPasswordCodeInput.value.trim() : '';

            // Clear previous errors
            const errEl = document.getElementById('otpPasswordError');
            if (errEl) errEl.textContent = '';

            if (!otpCode || otpCode.length !== 6 || isNaN(otpCode)) {
                showError('otpPasswordError', 'Please enter a valid 6-digit OTP code');
                return;
            }

            try {
                verifyPasswordOtpBtn.disabled = true;
                verifyPasswordOtpBtn.classList.add('loading');

                const response = await fetch('/admin/verify-password-otp', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('input[name="_token"]')?.value || '',
                    },
                    body: JSON.stringify({
                        otp_code: otpCode,
                        new_password: pendingPasswordData.new_password,
                    }),
                });

                const data = await response.json();

                if (!response.ok) {
                    showError('otpPasswordError', data.message || 'OTP verification failed');
                    verifyPasswordOtpBtn.disabled = false;
                    verifyPasswordOtpBtn.classList.remove('loading');
                    return;
                }

                // Success
                if (otpPasswordModal) otpPasswordModal.style.display = 'none';
                closePasswordModal();
                pendingPasswordData = null;
                if (otpPasswordCodeInput) otpPasswordCodeInput.value = '';
                verifyPasswordOtpBtn.disabled = false;
                verifyPasswordOtpBtn.classList.remove('loading');
                showSuccessMessage('Password changed successfully!');
            } catch (error) {
                console.error('Error:', error);
                showError('otpPasswordError', 'An error occurred. Please try again.');
                verifyPasswordOtpBtn.disabled = false;
                verifyPasswordOtpBtn.classList.remove('loading');
            }
        });
    }

    // Handle Cancel Password OTP
    if (cancelPasswordOtpBtn) {
        cancelPasswordOtpBtn.addEventListener('click', function () {
            if (otpPasswordModal) otpPasswordModal.style.display = 'none';
            if (otpPasswordCodeInput) otpPasswordCodeInput.value = '';
            const errEl = document.getElementById('otpPasswordError');
            if (errEl) errEl.textContent = '';
            pendingPasswordData = null;
        });
    }

    // ===== EMAIL SECTION =====

    // Open email modal
    if (toggleEmailBtn) {
        toggleEmailBtn.addEventListener('click', function () {
            if (changeEmailModal) {
                changeEmailModal.style.display = 'flex';
                changeEmailModal.setAttribute('aria-hidden', 'false');
            }
        });
    }

    // Cancel / close email modal
    if (cancelEmailBtn) cancelEmailBtn.addEventListener('click', closeEmailModal);
    if (closeEmailModalXBtn) closeEmailModalXBtn.addEventListener('click', closeEmailModal);
    if (changeEmailModal) {
        changeEmailModal.addEventListener('click', (e) => {
            if (e.target === changeEmailModal) closeEmailModal();
        });
    }

    // Handle Change Email Form
    if (changeEmailForm) {
        changeEmailForm.addEventListener('submit', async function (e) {
            e.preventDefault();

            const newEmail = document.getElementById('newEmail').value;

            // Clear previous errors
            const errEl = document.getElementById('newEmailError');
            if (errEl) errEl.textContent = '';

            // Validation
            if (!newEmail) {
                showError('newEmailError', 'Email is required');
                return;
            }

            if (!isValidEmail(newEmail)) {
                showError('newEmailError', 'Please enter a valid email address');
                return;
            }

            // Send OTP
            try {
                isEmailLoading = true;
                setModalButtonsDisabled([cancelEmailBtn, closeEmailModalXBtn], true);
                if (emailSubmitBtn) {
                    emailSubmitBtn.disabled = true;
                    emailSubmitBtn.classList.add('loading');
                }
                const originalText = emailSubmitBtn ? emailSubmitBtn.textContent : 'Send OTP Code';
                if (emailSubmitBtn) emailSubmitBtn.textContent = 'Sending...';

                const response = await fetch('/admin/send-email-otp', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('input[name="_token"]')?.value || '',
                    },
                    body: JSON.stringify({
                        new_email: newEmail,
                    }),
                });

                const data = await response.json();

                if (!response.ok) {
                    const emailErr = data.errors?.new_email?.[0] || data.message || 'Failed to send OTP';
                    showError('newEmailError', emailErr);
                    isEmailLoading = false;
                    setModalButtonsDisabled([cancelEmailBtn, closeEmailModalXBtn], false);
                    if (emailSubmitBtn) {
                        emailSubmitBtn.disabled = false;
                        emailSubmitBtn.classList.remove('loading');
                        emailSubmitBtn.textContent = originalText;
                    }
                    return;
                }

                // Store email data for OTP verification
                pendingEmailData = {
                    new_email: newEmail,
                };

                // Show OTP Modal
                if (otpEmailModal) otpEmailModal.style.display = 'flex';
                if (otpEmailCodeInput) otpEmailCodeInput.focus();
                isEmailLoading = false;
                setModalButtonsDisabled([cancelEmailBtn, closeEmailModalXBtn], false);
                if (emailSubmitBtn) {
                    emailSubmitBtn.disabled = false;
                    emailSubmitBtn.classList.remove('loading');
                    emailSubmitBtn.textContent = originalText;
                }
            } catch (error) {
                console.error('Error:', error);
                showError('newEmailError', 'An error occurred. Please try again.');
                isEmailLoading = false;
                setModalButtonsDisabled([cancelEmailBtn, closeEmailModalXBtn], false);
                if (emailSubmitBtn) {
                    emailSubmitBtn.disabled = false;
                    emailSubmitBtn.classList.remove('loading');
                    emailSubmitBtn.textContent = 'Send OTP Code';
                }
            }
        });
    }

    // Handle Email OTP Verification
    if (verifyEmailOtpBtn) {
        verifyEmailOtpBtn.addEventListener('click', async function () {
            const otpCode = otpEmailCodeInput ? otpEmailCodeInput.value.trim() : '';

            // Clear previous errors
            const errEl = document.getElementById('otpEmailError');
            if (errEl) errEl.textContent = '';

            if (!otpCode || otpCode.length !== 6 || isNaN(otpCode)) {
                showError('otpEmailError', 'Please enter a valid 6-digit OTP code');
                return;
            }

            try {
                verifyEmailOtpBtn.disabled = true;
                verifyEmailOtpBtn.classList.add('loading');

                const response = await fetch('/admin/verify-email-otp', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('input[name="_token"]')?.value || '',
                    },
                    body: JSON.stringify({
                        otp_code: otpCode,
                        new_email: pendingEmailData.new_email,
                    }),
                });

                const data = await response.json();

                if (!response.ok) {
                    showError('otpEmailError', data.message || 'OTP verification failed');
                    verifyEmailOtpBtn.disabled = false;
                    verifyEmailOtpBtn.classList.remove('loading');
                    return;
                }

                // Success
                if (otpEmailModal) otpEmailModal.style.display = 'none';
                const curDisplay = document.getElementById('currentEmailDisplay');
                if (curDisplay) curDisplay.textContent = pendingEmailData.new_email;
                closeEmailModal();
                pendingEmailData = null;
                if (otpEmailCodeInput) otpEmailCodeInput.value = '';
                verifyEmailOtpBtn.disabled = false;
                verifyEmailOtpBtn.classList.remove('loading');
                showSuccessMessage('Email changed successfully!');
            } catch (error) {
                console.error('Error:', error);
                showError('otpEmailError', 'An error occurred. Please try again.');
                verifyEmailOtpBtn.disabled = false;
                verifyEmailOtpBtn.classList.remove('loading');
            }
        });
    }

    // Handle Cancel Email OTP
    if (cancelEmailOtpBtn) {
        cancelEmailOtpBtn.addEventListener('click', function () {
            if (otpEmailModal) otpEmailModal.style.display = 'none';
            if (otpEmailCodeInput) otpEmailCodeInput.value = '';
            const errEl = document.getElementById('otpEmailError');
            if (errEl) errEl.textContent = '';
            pendingEmailData = null;
        });
    }

    // ===== PARK RULES MANAGEMENT SECTION =====
    const viewParkRuleModal = document.getElementById('viewParkRuleModal');
    const viewRuleIdBadge = document.getElementById('viewRuleIdBadge');
    const viewRuleModalTitle = document.getElementById('viewRuleModalTitle');
    const viewRuleModalUpdated = document.getElementById('viewRuleModalUpdated');
    const viewRuleModalDesc = document.getElementById('viewRuleModalDesc');
    const viewModalEditBtn = document.getElementById('viewModalEditBtn');
    const viewModalDeleteBtn = document.getElementById('viewModalDeleteBtn');
    const closeViewRuleModalBtn = document.getElementById('closeViewRuleModalBtn');
    const closeViewRuleModalXBtn = document.getElementById('closeViewRuleModalXBtn');

    const parkRuleModal = document.getElementById('parkRuleModal');
    const parkRuleModalTitle = document.getElementById('parkRuleModalTitle');
    const parkRuleModalSubtitle = document.getElementById('parkRuleModalSubtitle');
    const addRuleBtn = document.getElementById('addRuleBtn');
    const cancelRuleModalBtn = document.getElementById('cancelRuleModalBtn');
    const parkRuleForm = document.getElementById('parkRuleForm');
    const ruleIdInput = document.getElementById('ruleIdInput');
    const ruleNameInput = document.getElementById('ruleNameInput');
    const ruleDescInput = document.getElementById('ruleDescInput');
    const saveRuleSubmitBtn = document.getElementById('saveRuleSubmitBtn');
    const parkRulesGrid = document.getElementById('parkRulesGrid');
    const emptyParkRulesState = document.getElementById('emptyParkRulesState');

    const deleteParkRuleModal = document.getElementById('deleteParkRuleModal');
    const deleteRuleConfirmText = document.getElementById('deleteRuleConfirmText');
    const deleteRuleIdInput = document.getElementById('deleteRuleIdInput');
    const confirmDeleteRuleBtn = document.getElementById('confirmDeleteRuleBtn');
    const cancelDeleteRuleBtn = document.getElementById('cancelDeleteRuleBtn');

    let activeRuleData = null;

    // Open Rule Details / View Modal on Click
    parkRulesGrid?.addEventListener('click', (e) => {
        const item = e.target.closest('.park-rule-item');
        if (!item) return;

        const ruleId = item.getAttribute('data-rule-id');
        const ruleName = item.getAttribute('data-rule-name') || '';
        const ruleDesc = item.getAttribute('data-rule-desc') || '';
        const ruleUpdated = item.getAttribute('data-rule-updated') || 'Recently';

        activeRuleData = {
            id: ruleId,
            name: ruleName,
            description: ruleDesc,
            updated: ruleUpdated,
        };

        if (viewRuleIdBadge) viewRuleIdBadge.textContent = `#${ruleId}`;
        if (viewRuleModalTitle) viewRuleModalTitle.textContent = ruleName;
        if (viewRuleModalUpdated) viewRuleModalUpdated.textContent = `Updated ${ruleUpdated}`;
        if (viewRuleModalDesc) viewRuleModalDesc.textContent = ruleDesc;

        if (viewParkRuleModal) viewParkRuleModal.style.display = 'flex';
    });

    // Close View Modal
    const closeViewModal = () => {
        if (viewParkRuleModal) viewParkRuleModal.style.display = 'none';
    };

    closeViewRuleModalBtn?.addEventListener('click', closeViewModal);
    closeViewRuleModalXBtn?.addEventListener('click', closeViewModal);
    viewParkRuleModal?.addEventListener('click', (e) => {
        if (e.target === viewParkRuleModal) closeViewModal();
    });

    // Switch from View Modal to Edit Modal
    viewModalEditBtn?.addEventListener('click', () => {
        if (!activeRuleData) return;
        closeViewModal();

        if (ruleIdInput) ruleIdInput.value = activeRuleData.id;
        if (ruleNameInput) ruleNameInput.value = activeRuleData.name;
        if (ruleDescInput) ruleDescInput.value = activeRuleData.description;
        if (parkRuleModalTitle) parkRuleModalTitle.textContent = 'Edit Park Rule';
        if (parkRuleModalSubtitle) parkRuleModalSubtitle.textContent = `Update the configuration for Rule #${activeRuleData.id}.`;
        clearErrors(['ruleNameError', 'ruleDescError']);

        if (parkRuleModal) parkRuleModal.style.display = 'flex';
        ruleNameInput?.focus();
    });

    // Switch from View Modal to Delete Modal
    viewModalDeleteBtn?.addEventListener('click', () => {
        if (!activeRuleData) return;
        closeViewModal();

        if (deleteRuleIdInput) deleteRuleIdInput.value = activeRuleData.id;
        if (deleteRuleConfirmText) deleteRuleConfirmText.textContent = `Are you sure you want to delete "${activeRuleData.name}" (Rule #${activeRuleData.id})? This action cannot be undone.`;

        if (deleteParkRuleModal) deleteParkRuleModal.style.display = 'flex';
    });

    // Open Add Rule Modal
    addRuleBtn?.addEventListener('click', () => {
        if (!parkRuleModal) return;
        parkRuleForm?.reset();
        if (ruleIdInput) ruleIdInput.value = '';
        if (parkRuleModalTitle) parkRuleModalTitle.textContent = 'Add Park Rule';
        if (parkRuleModalSubtitle) parkRuleModalSubtitle.textContent = 'Create a new operational rule or guideline for Hinaguan Nature Park.';
        clearErrors(['ruleNameError', 'ruleDescError']);
        parkRuleModal.style.display = 'flex';
        ruleNameInput?.focus();
    });

    // Close Add / Edit Rule Modal
    cancelRuleModalBtn?.addEventListener('click', () => {
        if (parkRuleModal) parkRuleModal.style.display = 'none';
        parkRuleForm?.reset();
        clearErrors(['ruleNameError', 'ruleDescError']);
    });

    parkRuleModal?.addEventListener('click', (e) => {
        if (e.target === parkRuleModal) {
            parkRuleModal.style.display = 'none';
            parkRuleForm?.reset();
        }
    });

    // Handle Add / Edit Rule Form Submission
    parkRuleForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearErrors(['ruleNameError', 'ruleDescError']);

        const ruleId = ruleIdInput ? ruleIdInput.value.trim() : '';
        const ruleName = ruleNameInput ? ruleNameInput.value.trim() : '';
        const ruleDesc = ruleDescInput ? ruleDescInput.value.trim() : '';

        if (!ruleName) {
            showError('ruleNameError', 'Rule name is required.');
            return;
        }
        if (!ruleDesc) {
            showError('ruleDescError', 'Rule description is required.');
            return;
        }

        const isEditing = Boolean(ruleId);
        const url = isEditing ? `/admin/settings/rules/${ruleId}` : '/admin/settings/rules';
        const method = isEditing ? 'PUT' : 'POST';

        if (saveRuleSubmitBtn) {
            saveRuleSubmitBtn.disabled = true;
            saveRuleSubmitBtn.classList.add('loading');
        }

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const response = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    rule_name: ruleName,
                    rule_descriptions: ruleDesc,
                }),
            });

            const data = await response.json();

            if (response.ok) {
                if (parkRuleModal) parkRuleModal.style.display = 'none';
                parkRuleForm.reset();
                showSuccessMessage(data.message || (isEditing ? 'Park rule updated successfully!' : 'Park rule created successfully!'));

                if (isEditing) {
                    // Update existing item in DOM
                    const card = document.getElementById(`parkRuleCard_${ruleId}`);
                    if (card) {
                        const nameEl = card.querySelector('.rule-name-display');
                        if (nameEl) nameEl.textContent = data.rule.rule_name;
                        card.setAttribute('data-rule-name', data.rule.rule_name);
                        card.setAttribute('data-rule-desc', data.rule.rule_descriptions);
                        card.setAttribute('data-rule-updated', 'Just now');
                    }
                } else {
                    // Create new compact item in DOM
                    if (emptyParkRulesState) emptyParkRulesState.remove();
                    const newRule = data.rule;
                    const newItem = document.createElement('div');
                    newItem.className = 'park-rule-item group relative flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[rgba(13,44,29,0.1)] bg-white px-4 py-3.5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[var(--hp-green)] hover:shadow-md dark:border-white/10 dark:bg-white/5 dark:hover:border-[var(--hp-gold)]';
                    newItem.id = `parkRuleCard_${newRule.id}`;
                    newItem.setAttribute('data-rule-id', newRule.id);
                    newItem.setAttribute('data-rule-name', newRule.rule_name);
                    newItem.setAttribute('data-rule-desc', newRule.rule_descriptions);
                    newItem.setAttribute('data-rule-updated', 'Just now');
                    newItem.innerHTML = `
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[rgba(26,58,31,0.08)] text-xs font-bold text-[var(--hp-green)] transition-colors group-hover:bg-[var(--hp-green)] group-hover:text-white dark:bg-[rgba(200,164,93,0.15)] dark:text-[var(--hp-gold)] dark:group-hover:bg-[var(--hp-gold)] dark:group-hover:text-black">
                                #${newRule.id}
                            </span>
                            <span class="truncate text-sm font-semibold text-[var(--hp-text)] rule-name-display">
                                ${escapeHtml(newRule.rule_name)}
                            </span>
                        </div>
                        <div class="flex items-center text-[var(--hp-text-muted)] group-hover:text-[var(--hp-green)] dark:group-hover:text-[var(--hp-gold)] transition-colors">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </div>
                    `;
                    parkRulesGrid?.prepend(newItem);
                }
            } else {
                if (data.errors) {
                    if (data.errors.rule_name) showError('ruleNameError', data.errors.rule_name[0]);
                    if (data.errors.rule_descriptions) showError('ruleDescError', data.errors.rule_descriptions[0]);
                } else {
                    showError('ruleNameError', data.message || 'Failed to save park rule.');
                }
            }
        } catch (error) {
            console.error('Error saving park rule:', error);
            showError('ruleNameError', 'Network error occurred while saving.');
        } finally {
            if (saveRuleSubmitBtn) {
                saveRuleSubmitBtn.disabled = false;
                saveRuleSubmitBtn.classList.remove('loading');
            }
        }
    });

    // Cancel Delete Modal
    cancelDeleteRuleBtn?.addEventListener('click', () => {
        if (deleteParkRuleModal) deleteParkRuleModal.style.display = 'none';
        if (deleteRuleIdInput) deleteRuleIdInput.value = '';
    });

    deleteParkRuleModal?.addEventListener('click', (e) => {
        if (e.target === deleteParkRuleModal) {
            deleteParkRuleModal.style.display = 'none';
        }
    });

    // Confirm Delete Rule
    confirmDeleteRuleBtn?.addEventListener('click', async () => {
        const ruleId = deleteRuleIdInput ? deleteRuleIdInput.value.trim() : '';
        if (!ruleId) return;

        if (confirmDeleteRuleBtn) {
            confirmDeleteRuleBtn.disabled = true;
            confirmDeleteRuleBtn.classList.add('loading');
        }

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const response = await fetch(`/admin/settings/rules/${ruleId}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            const data = await response.json();

            if (response.ok) {
                if (deleteParkRuleModal) deleteParkRuleModal.style.display = 'none';
                const card = document.getElementById(`parkRuleCard_${ruleId}`);
                if (card) {
                    card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.95)';
                    setTimeout(() => card.remove(), 300);
                }
                showSuccessMessage(data.message || 'Park rule deleted successfully!');
            } else {
                alert(data.message || 'Failed to delete park rule.');
            }
        } catch (error) {
            console.error('Error deleting park rule:', error);
            alert('A network error occurred while deleting.');
        } finally {
            if (confirmDeleteRuleBtn) {
                confirmDeleteRuleBtn.disabled = false;
                confirmDeleteRuleBtn.classList.remove('loading');
            }
        }
    });

    // ===== HELPER FUNCTIONS =====

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function showError(elementId, message) {
        const errorElement = document.getElementById(elementId);
        if (errorElement) {
            errorElement.textContent = message;
        }
    }

    function clearErrors(errorIds) {
        errorIds.forEach((id) => {
            const element = document.getElementById(id);
            if (element) {
                element.textContent = '';
            }
        });
    }

    // ===== PARK EVENTS MANAGEMENT SECTION =====
    const viewParkEventModal = document.getElementById('viewParkEventModal');
    const viewEventIdBadge = document.getElementById('viewEventIdBadge');
    const viewEventModalTitle = document.getElementById('viewEventModalTitle');
    const viewEventModalMeta = document.getElementById('viewEventModalMeta');
    const viewEventModalDateDisplay = document.getElementById('viewEventModalDateDisplay');
    const viewEventModalDayDisplay = document.getElementById('viewEventModalDayDisplay');
    const viewEventModalTimeDisplay = document.getElementById('viewEventModalTimeDisplay');
    const viewEventModalDesc = document.getElementById('viewEventModalDesc');
    const viewEventModalEditBtn = document.getElementById('viewEventModalEditBtn');
    const viewEventModalDeleteBtn = document.getElementById('viewEventModalDeleteBtn');
    const closeViewEventModalBtn = document.getElementById('closeViewEventModalBtn');
    const closeViewEventModalXBtn = document.getElementById('closeViewEventModalXBtn');

    const parkEventModal = document.getElementById('parkEventModal');
    const parkEventModalTitle = document.getElementById('parkEventModalTitle');
    const parkEventModalSubtitle = document.getElementById('parkEventModalSubtitle');
    const addEventBtn = document.getElementById('addEventBtn');
    const cancelEventModalBtn = document.getElementById('cancelEventModalBtn');
    const closeAddEventModalXBtn = document.getElementById('closeAddEventModalXBtn');
    const parkEventForm = document.getElementById('parkEventForm');
    const eventIdInput = document.getElementById('eventIdInput');
    const eventTitleInput = document.getElementById('eventTitleInput');
    const eventDateInput = document.getElementById('eventDateInput');
    const eventDayInput = document.getElementById('eventDayInput');
    const eventTimeInput = document.getElementById('eventTimeInput');
    const eventDescInput = document.getElementById('eventDescInput');
    const saveEventSubmitBtn = document.getElementById('saveEventSubmitBtn');

    const deleteParkEventModal = document.getElementById('deleteParkEventModal');
    const deleteEventConfirmText = document.getElementById('deleteEventConfirmText');
    const deleteEventIdInput = document.getElementById('deleteEventIdInput');
    const confirmDeleteEventBtn = document.getElementById('confirmDeleteEventBtn');
    const cancelDeleteEventBtn = document.getElementById('cancelDeleteEventBtn');

    const backToMenuFromEvents = document.getElementById('backToMenuFromEvents');
    const parkEventsGrid = document.getElementById('parkEventsGrid');

    let currentViewingEventData = null;

    // Helper: Calculate Day of Week from Date String
    function getDayOfWeek(dateString) {
        if (!dateString) return '';
        const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        const dateObj = new Date(dateString + 'T00:00:00');
        return days[dateObj.getDay()] || '';
    }

    // Auto-fill day when date changes in Add/Edit modal
    if (eventDateInput && eventDayInput) {
        eventDateInput.addEventListener('change', function () {
            if (this.value) {
                eventDayInput.value = getDayOfWeek(this.value);
            }
        });
    }

    // Back to Menu from Event Settings
    if (backToMenuFromEvents) {
        backToMenuFromEvents.addEventListener('click', function () {
            const eventSettingsView = document.getElementById('event-settings');
            const menuCardsGrid = document.getElementById('menuCardsGrid');
            if (eventSettingsView) eventSettingsView.classList.add('admin-settings__content--hidden');
            if (menuCardsGrid) menuCardsGrid.classList.remove('admin-settings__menu-grid--hidden');
        });
    }

    // Open View Event Modal when clicking an event card
    function attachEventCardListeners() {
        document.querySelectorAll('.park-event-item').forEach(card => {
            card.onclick = function () {
                const eventId = this.getAttribute('data-event-id');
                const title = this.getAttribute('data-event-title');
                const date = this.getAttribute('data-event-date');
                const day = this.getAttribute('data-event-day') || getDayOfWeek(date);
                const time = this.getAttribute('data-event-time') || '';
                const desc = this.getAttribute('data-event-desc');
                const updated = this.getAttribute('data-event-updated');

                currentViewingEventData = { id: eventId, title, date, day, time, desc, updated };

                if (viewEventIdBadge) viewEventIdBadge.textContent = `#${eventId}`;
                if (viewEventModalTitle) viewEventModalTitle.textContent = title;
                if (viewEventModalMeta) viewEventModalMeta.textContent = `${date} · ${day}${time ? ' · ' + time : ''}`;
                if (viewEventModalDateDisplay) viewEventModalDateDisplay.textContent = date || 'Not set';
                if (viewEventModalDayDisplay) viewEventModalDayDisplay.textContent = day || 'Not set';
                if (viewEventModalTimeDisplay) viewEventModalTimeDisplay.textContent = time || 'Not specified';
                if (viewEventModalDesc) viewEventModalDesc.textContent = desc;

                if (viewParkEventModal) viewParkEventModal.style.display = 'flex';
            };
        });
    }
    attachEventCardListeners();

    // Close View Event Modal
    function closeViewEventModal() {
        if (viewParkEventModal) viewParkEventModal.style.display = 'none';
        currentViewingEventData = null;
    }
    if (closeViewEventModalBtn) closeViewEventModalBtn.addEventListener('click', closeViewEventModal);
    if (closeViewEventModalXBtn) closeViewEventModalXBtn.addEventListener('click', closeViewEventModal);

    // Open Add Event Modal
    if (addEventBtn) {
        addEventBtn.addEventListener('click', function () {
            if (parkEventForm) parkEventForm.reset();
            if (eventIdInput) eventIdInput.value = '';
            if (parkEventModalTitle) parkEventModalTitle.textContent = 'Add Park Event';
            if (parkEventModalSubtitle) parkEventModalSubtitle.textContent = 'Schedule a new event for Hinaguan Nature Park.';
            if (saveEventSubmitBtn) saveEventSubmitBtn.textContent = 'Save Event';
            clearEventErrors();
            if (parkEventModal) parkEventModal.style.display = 'flex';
        });
    }

    // Open Edit Event Modal from View Modal
    if (viewEventModalEditBtn) {
        viewEventModalEditBtn.addEventListener('click', function () {
            if (!currentViewingEventData) return;
            const eventData = { ...currentViewingEventData };
            closeViewEventModal();

            clearEventErrors();
            if (eventIdInput) eventIdInput.value = eventData.id;
            if (eventTitleInput) eventTitleInput.value = eventData.title;
            if (eventDateInput) eventDateInput.value = eventData.date;
            if (eventDayInput) eventDayInput.value = eventData.day || getDayOfWeek(eventData.date);
            if (eventTimeInput) eventTimeInput.value = eventData.time || '';
            if (eventDescInput) eventDescInput.value = eventData.desc;

            if (parkEventModalTitle) parkEventModalTitle.textContent = 'Edit Park Event';
            if (parkEventModalSubtitle) parkEventModalSubtitle.textContent = 'Update details for this scheduled park event.';
            if (saveEventSubmitBtn) saveEventSubmitBtn.textContent = 'Update Event';

            if (parkEventModal) parkEventModal.style.display = 'flex';
        });
    }

    // Close Add/Edit Event Modal
    function closeAddEditEventModal() {
        if (parkEventModal) parkEventModal.style.display = 'none';
        if (parkEventForm) parkEventForm.reset();
        clearEventErrors();
    }
    if (cancelEventModalBtn) cancelEventModalBtn.addEventListener('click', closeAddEditEventModal);
    if (closeAddEventModalXBtn) closeAddEventModalXBtn.addEventListener('click', closeAddEditEventModal);

    function clearEventErrors() {
        ['eventTitleError', 'eventDateError', 'eventDayError', 'eventTimeError', 'eventDescError'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.textContent = '';
        });
    }

    // Submit Add/Edit Event Form
    if (parkEventForm) {
        parkEventForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            clearEventErrors();

            const isEdit = !!eventIdInput.value;
            const eventId = eventIdInput.value;
            const url = isEdit ? `/admin/settings/events/${eventId}` : '/admin/settings/events';
            const method = isEdit ? 'PUT' : 'POST';

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                document.querySelector('input[name="_token"]')?.value;

            const payload = {
                title: eventTitleInput.value.trim(),
                date: eventDateInput.value,
                day: eventDayInput.value.trim() || getDayOfWeek(eventDateInput.value),
                time: eventTimeInput ? eventTimeInput.value.trim() : '',
                event: eventDescInput.value.trim(),
            };

            if (!payload.title) {
                const el = document.getElementById('eventTitleError');
                if (el) el.textContent = 'Event title is required.';
                return;
            }
            if (!payload.date) {
                const el = document.getElementById('eventDateError');
                if (el) el.textContent = 'Event date is required.';
                return;
            }
            if (!payload.event) {
                const el = document.getElementById('eventDescError');
                if (el) el.textContent = 'Event description is required.';
                return;
            }

            if (saveEventSubmitBtn) {
                saveEventSubmitBtn.disabled = true;
                saveEventSubmitBtn.classList.add('loading');
            }

            try {
                const response = await fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify(payload),
                });

                const data = await response.json();

                if (!response.ok) {
                    if (data.errors) {
                        if (data.errors.title) document.getElementById('eventTitleError').textContent = data.errors.title[0];
                        if (data.errors.date) document.getElementById('eventDateError').textContent = data.errors.date[0];
                        if (data.errors.time) document.getElementById('eventTimeError').textContent = data.errors.time[0];
                        if (data.errors.event) document.getElementById('eventDescError').textContent = data.errors.event[0];
                    } else {
                        showSuccessMessage(data.message || 'Failed to save event.');
                    }
                    return;
                }

                closeAddEditEventModal();
                showSuccessMessage(isEdit ? 'Event updated successfully!' : 'Event created successfully!');

                const event = data.event;
                const monthName = new Date(event.date + 'T00:00:00').toLocaleString('en-US', { month: 'short' }).toUpperCase();
                const dayNum = new Date(event.date + 'T00:00:00').getDate();
                const timeText = event.time ? ` · ${event.time}` : '';

                if (isEdit) {
                    const card = document.getElementById(`parkEventCard_${event.id}`);
                    if (card) {
                        card.setAttribute('data-event-title', event.title);
                        card.setAttribute('data-event-date', event.date);
                        card.setAttribute('data-event-day', event.day);
                        card.setAttribute('data-event-time', event.time || '');
                        card.setAttribute('data-event-desc', event.event);
                        card.setAttribute('data-event-updated', event.updated_at);

                        const titleEl = card.querySelector('.event-title-display');
                        if (titleEl) titleEl.textContent = event.title;

                        const metaEl = card.querySelector('.min-w-0 span:last-child');
                        if (metaEl) metaEl.textContent = `${event.day}${timeText} · ${event.event.substring(0, 35)}`;

                        const monthEl = card.querySelector('.flex-col span:first-child');
                        if (monthEl) monthEl.textContent = monthName;

                        const dayNumEl = card.querySelector('.flex-col span:last-child');
                        if (dayNumEl) dayNumEl.textContent = dayNum;
                    }
                } else {
                    const emptyState = document.getElementById('emptyParkEventsState');
                    if (emptyState) emptyState.remove();

                    const newCard = document.createElement('div');
                    newCard.className = 'park-event-item group relative flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[rgba(13,44,29,0.1)] bg-white px-4 py-3.5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-[var(--hp-green)] hover:shadow-md dark:border-white/10 dark:bg-white/5 dark:hover:border-[var(--hp-gold)]';
                    newCard.id = `parkEventCard_${event.id}`;
                    newCard.setAttribute('data-event-id', event.id);
                    newCard.setAttribute('data-event-title', event.title);
                    newCard.setAttribute('data-event-date', event.date);
                    newCard.setAttribute('data-event-day', event.day);
                    newCard.setAttribute('data-event-time', event.time || '');
                    newCard.setAttribute('data-event-desc', event.event);
                    newCard.setAttribute('data-event-updated', event.updated_at);

                    newCard.innerHTML = `
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="flex flex-col items-center justify-center shrink-0 w-12 py-1 rounded-lg bg-[rgba(26,58,31,0.08)] text-[var(--hp-green)] transition-colors group-hover:bg-[var(--hp-green)] group-hover:text-white dark:bg-[rgba(200,164,93,0.15)] dark:text-[var(--hp-gold)] dark:group-hover:bg-[var(--hp-gold)] dark:group-hover:text-black">
                                <span class="text-[0.65rem] font-bold uppercase tracking-wider">${monthName}</span>
                                <span class="text-base font-extrabold leading-none">${dayNum}</span>
                            </div>
                            <div class="min-w-0">
                                <span class="truncate block text-sm font-semibold text-[var(--hp-text)] event-title-display">${event.title}</span>
                                <span class="text-xs text-[var(--hp-text-muted)] block truncate">${event.day}${timeText} · ${event.event.substring(0, 35)}</span>
                            </div>
                        </div>
                        <div class="flex items-center text-[var(--hp-text-muted)] group-hover:text-[var(--hp-green)] dark:group-hover:text-[var(--hp-gold)] transition-colors">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </div>
                    `;
                    if (parkEventsGrid) parkEventsGrid.prepend(newCard);
                    attachEventCardListeners();
                }
            } catch (err) {
                console.error('Error saving event:', err);
                showSuccessMessage('An unexpected error occurred.');
            } finally {
                if (saveEventSubmitBtn) {
                    saveEventSubmitBtn.disabled = false;
                    saveEventSubmitBtn.classList.remove('loading');
                }
            }
        });
    }

    // Delete Event Logic
    if (viewEventModalDeleteBtn) {
        viewEventModalDeleteBtn.addEventListener('click', function () {
            if (!currentViewingEventData) return;
            const eventId = currentViewingEventData.id;
            const title = currentViewingEventData.title;

            closeViewEventModal();

            if (deleteEventIdInput) deleteEventIdInput.value = eventId;
            if (deleteEventConfirmText) deleteEventConfirmText.textContent = `Are you sure you want to delete "${title}"? This action cannot be undone.`;
            if (deleteParkEventModal) deleteParkEventModal.style.display = 'flex';
        });
    }

    if (cancelDeleteEventBtn) {
        cancelDeleteEventBtn.addEventListener('click', function () {
            if (deleteParkEventModal) deleteParkEventModal.style.display = 'none';
            if (deleteEventIdInput) deleteEventIdInput.value = '';
        });
    }

    if (confirmDeleteEventBtn) {
        confirmDeleteEventBtn.addEventListener('click', async function () {
            const eventId = deleteEventIdInput ? deleteEventIdInput.value : '';
            if (!eventId) return;

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                document.querySelector('input[name="_token"]')?.value;

            confirmDeleteEventBtn.disabled = true;

            try {
                const res = await fetch(`/admin/settings/events/${eventId}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                });

                if (res.ok) {
                    if (deleteParkEventModal) deleteParkEventModal.style.display = 'none';
                    const card = document.getElementById(`parkEventCard_${eventId}`);
                    if (card) card.remove();

                    if (parkEventsGrid && parkEventsGrid.children.length === 0) {
                        parkEventsGrid.innerHTML = `
                            <div class="col-span-full py-10 text-center text-sm text-[var(--hp-text-muted)]" id="emptyParkEventsState">
                                No park events created yet. Click "Add Event" above to create one.
                            </div>
                        `;
                    }
                    showSuccessMessage('Park event deleted successfully.');
                } else {
                    showSuccessMessage('Failed to delete park event.');
                }
            } catch (err) {
                console.error('Delete error:', err);
                showSuccessMessage('An error occurred while deleting.');
            } finally {
                confirmDeleteEventBtn.disabled = false;
            }
        });
    }

    function isValidEmail(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(email);
    }

    function showSuccessMessage(message) {
        const successDiv = document.createElement('div');
        successDiv.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background-color: #10b981;
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 0.75rem;
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.35);
            z-index: 2000;
            animation: slideIn 0.3s ease;
            font-weight: 600;
            font-size: 0.9rem;
        `;
        successDiv.textContent = message;
        document.body.appendChild(successDiv);

        setTimeout(() => {
            successDiv.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => {
                successDiv.remove();
            }, 300);
        }, 3000);
    }

    // Allow OTP input only for numbers
    if (otpPasswordCodeInput) {
        otpPasswordCodeInput.addEventListener('keypress', function (e) {
            if (!/[0-9]/.test(e.key)) {
                e.preventDefault();
            }
        });
    }

    if (otpEmailCodeInput) {
        otpEmailCodeInput.addEventListener('keypress', function (e) {
            if (!/[0-9]/.test(e.key)) {
                e.preventDefault();
            }
        });
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => window.AppPage['admin_settings']());
} else {
    window.AppPage['admin_settings']();
}