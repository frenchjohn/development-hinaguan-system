window.AppPage = window.AppPage || {};
window.AppPage['admin_amenitiesmanagement'] = function () {


    const modal = document.getElementById('amenityModal');
    const openButtons = document.querySelectorAll('[data-open-amenity-modal]');
    const closeButtons = document.querySelectorAll('[data-close-amenity-modal]');
    const amenityRows = Array.from(document.querySelectorAll('.amenity-row'));
    const amenitySearch = document.getElementById('amenitySearch');
    const amenitySortColumn = document.getElementById('amenitySortColumn');
    const amenitySortOrder = document.getElementById('amenitySortOrder');
    const amenityStatus = document.getElementById('amenityStatus');
    const form = document.getElementById('amenityForm');
    const modalTitle = document.getElementById('amenityModalTitle');
    const submitButton = document.getElementById('amenitySubmitButton');
    const deleteButton = document.getElementById('amenityDeleteButton');
    const amenityIdInput = document.getElementById('amenityId');

    const fields = {
        amenities_name: document.getElementById('amenities_name'),
        daytime_price: document.getElementById('daytime_price'),
        nighttime_price: document.getElementById('nighttime_price'),
        is_aircon: document.getElementById('is_aircon'),
        free_entrance: document.getElementById('free_entrance'),
        free_pool: document.getElementById('free_pool'),
        additional_per_head: document.getElementById('additional_per_head'),
        minimum_capacity: document.getElementById('minimum_capacity'),
        maximum_capacity: document.getElementById('maximum_capacity'),
        description: document.getElementById('description'),
        image: document.getElementById('image'),
        status: document.getElementById('status'),
        sale_percentage: document.getElementById('sale_percentage'),
    };

    const dropZone = document.getElementById('imageDropZone');
    const imageInput = document.getElementById('image');
    const imageFileName = document.getElementById('imageFileName');

    const subImagesDropZone = document.getElementById('subImagesDropZone');
    const subImagesInput = document.getElementById('subImagesInput');
    const subImagesPreviewGrid = document.getElementById('subImagesPreviewGrid');
    const subImagesFileName = document.getElementById('subImagesFileName');
    const removedSubImagesContainer = document.getElementById('removedSubImagesContainer');
    let existingSubImages = [];
    let pendingSubFiles = [];
    let subImageBlobUrls = [];
    let isFormReadOnly = false;

    const editButton = document.getElementById('amenityEditButton');
    const imagePreview = document.getElementById('imagePreview');
    const imagePreviewImg = document.getElementById('imagePreviewImg');
    const imagePreviewBadge = document.getElementById('imagePreviewBadge');
    const removeImageBtn = document.getElementById('removeImageBtn');
    let currentPreviewBlobUrl = null;

    const setPreview = (url, badgeText = 'Image Preview', isBlob = false) => {
        if (currentPreviewBlobUrl && currentPreviewBlobUrl !== url) {
            URL.revokeObjectURL(currentPreviewBlobUrl);
            currentPreviewBlobUrl = null;
        }
        if (isBlob) {
            currentPreviewBlobUrl = url;
        }

        if (url) {
            imagePreviewImg.src = url;
            if (imagePreviewBadge) imagePreviewBadge.textContent = badgeText;
            imagePreview.style.display = 'block';
            if (removeImageBtn) {
                removeImageBtn.style.display = imageInput.disabled ? 'none' : 'flex';
            }
        } else {
            imagePreviewImg.src = '';
            imagePreview.style.display = 'none';
            if (removeImageBtn) {
                removeImageBtn.style.display = 'none';
            }
        }
    };

    const handleFileSelection = (file) => {
        if (!file) return;
        if (!file.type.startsWith('image/')) {
            alert('Please select a valid image file (PNG, JPG, JPEG, WEBP, etc.).');
            imageInput.value = '';
            return;
        }
        const blobUrl = URL.createObjectURL(file);
        const sizeStr = file.size > 1024 * 1024
            ? `${(file.size / (1024 * 1024)).toFixed(2)} MB`
            : `${(file.size / 1024).toFixed(1)} KB`;
        imageFileName.textContent = `${file.name} (${sizeStr})`;
        setPreview(blobUrl, 'New Image Preview', true);
    };

    const clearSelectedFile = () => {
        imageInput.value = '';
        const existingUrl = imagePreviewImg.dataset.existingUrl;
        const existingPath = document.getElementById('existingImage').value;

        if (existingUrl) {
            setPreview(existingUrl, 'Current Amenity Image', false);
            imageFileName.textContent = existingPath ? existingPath.split('/').pop() : 'Existing image';
        } else {
            setPreview(null);
            imageFileName.textContent = 'No file chosen';
        }
    };

    const syncPendingSubFilesInput = () => {
        if (!subImagesInput) return;
        const dt = new DataTransfer();
        pendingSubFiles.forEach((f) => dt.items.add(f));
        subImagesInput.files = dt.files;
    };

    const syncRemovedSubImagesInputs = () => {
        if (!removedSubImagesContainer) return;
        removedSubImagesContainer.innerHTML = '';
        existingSubImages
            .filter((img) => img.removed)
            .forEach((img) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'remove_sub_image_ids[]';
                input.value = String(img.id);
                removedSubImagesContainer.appendChild(input);
            });
    };

    const renderSubImagesPreview = () => {
        if (!subImagesPreviewGrid) return;
        subImageBlobUrls.forEach((u) => URL.revokeObjectURL(u));
        subImageBlobUrls = [];
        subImagesPreviewGrid.innerHTML = '';

        const activeExisting = existingSubImages.filter((img) => !img.removed);
        const totalCount = activeExisting.length + pendingSubFiles.length;

        if (totalCount === 0) {
            subImagesPreviewGrid.style.display = 'none';
            if (subImagesFileName) {
                subImagesFileName.textContent = 'No sub-images selected';
            }
            return;
        }

        subImagesPreviewGrid.style.display = 'grid';
        if (subImagesFileName) {
            const parts = [];
            if (activeExisting.length > 0) parts.push(`${activeExisting.length} saved`);
            if (pendingSubFiles.length > 0) parts.push(`${pendingSubFiles.length} new`);
            subImagesFileName.textContent = `${parts.join(', ')} sub-image${totalCount === 1 ? '' : 's'}`;
        }

        activeExisting.forEach((img) => {
            const card = document.createElement('div');
            card.className = 'relative overflow-hidden rounded-lg border border-[var(--border)] bg-black/5 aspect-square';
            const imgEl = document.createElement('img');
            imgEl.src = img.url;
            imgEl.alt = 'Saved sub-image';
            imgEl.className = 'h-full w-full object-cover';
            card.appendChild(imgEl);

            if (!isFormReadOnly) {
                const rmBtn = document.createElement('button');
                rmBtn.type = 'button';
                rmBtn.title = 'Remove sub-image';
                rmBtn.className = 'absolute right-1 top-1 flex h-6 w-6 cursor-pointer items-center justify-center rounded-md border-0 bg-black/70 text-white transition-colors hover:bg-red-600';
                rmBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>';
                rmBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    img.removed = true;
                    syncRemovedSubImagesInputs();
                    renderSubImagesPreview();
                });
                card.appendChild(rmBtn);
            }
            subImagesPreviewGrid.appendChild(card);
        });

        pendingSubFiles.forEach((file, idx) => {
            const blobUrl = URL.createObjectURL(file);
            subImageBlobUrls.push(blobUrl);
            const card = document.createElement('div');
            card.className = 'relative overflow-hidden rounded-lg border border-emerald-500/50 bg-black/5 aspect-square';
            const imgEl = document.createElement('img');
            imgEl.src = blobUrl;
            imgEl.alt = file.name;
            imgEl.className = 'h-full w-full object-cover';
            card.appendChild(imgEl);

            const badge = document.createElement('span');
            badge.className = 'absolute bottom-1 left-1 rounded bg-emerald-700/85 px-1.5 py-0.5 text-[9px] font-semibold text-white';
            badge.textContent = 'New';
            card.appendChild(badge);

            if (!isFormReadOnly) {
                const rmBtn = document.createElement('button');
                rmBtn.type = 'button';
                rmBtn.title = 'Remove selected sub-image';
                rmBtn.className = 'absolute right-1 top-1 flex h-6 w-6 cursor-pointer items-center justify-center rounded-md border-0 bg-black/70 text-white transition-colors hover:bg-red-600';
                rmBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>';
                rmBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    pendingSubFiles.splice(idx, 1);
                    syncPendingSubFilesInput();
                    renderSubImagesPreview();
                });
                card.appendChild(rmBtn);
            }
            subImagesPreviewGrid.appendChild(card);
        });
    };

    const addSubImageFiles = (fileList) => {
        if (!fileList || fileList.length === 0) return;
        let invalidCount = 0;
        Array.from(fileList).forEach((file) => {
            if (!file.type.startsWith('image/')) {
                invalidCount++;
                return;
            }
            const alreadyQueued = pendingSubFiles.some((f) => f.name === file.name && f.size === file.size && f.lastModified === file.lastModified);
            if (!alreadyQueued) {
                pendingSubFiles.push(file);
            }
        });
        if (invalidCount > 0) {
            alert('Some selected files were skipped because they are not valid images.');
        }
        syncPendingSubFilesInput();
        renderSubImagesPreview();
    };

    const setFormReadOnly = (readOnly) => {
        isFormReadOnly = readOnly;
        Object.values(fields).forEach(field => {
            if (field) field.disabled = readOnly;
        });
        if (subImagesInput) subImagesInput.disabled = readOnly;
        if (readOnly) {
            dropZone.classList.add('dropzone--disabled');
            if (subImagesDropZone) subImagesDropZone.classList.add('dropzone--disabled');
            if (removeImageBtn) removeImageBtn.style.display = 'none';
        } else {
            dropZone.classList.remove('dropzone--disabled');
            if (subImagesDropZone) subImagesDropZone.classList.remove('dropzone--disabled');
            if (removeImageBtn && imagePreview.style.display !== 'none') {
                removeImageBtn.style.display = 'flex';
            }
        }
        renderSubImagesPreview();
    };

    const openModal = () => {
        modal.classList.add('is-open');
    };

    const normalizeValue = (value) => {
        if (value === null || value === undefined || value === '') {
            return Number.POSITIVE_INFINITY;
        }
        const parsed = parseFloat(value);
        return Number.isFinite(parsed) ? parsed : Number.POSITIVE_INFINITY;
    };

    const filterAndSortRows = () => {
        const query = amenitySearch.value.trim().toLowerCase();
        const sortColumn = amenitySortColumn.value;
        const sortOrder = amenitySortOrder.value;
        const tbody = document.getElementById('amenitiesTableBody') || document.querySelector('.amenities-table tbody');

        const activeStatus = amenityStatus.value;
        let filteredRows = amenityRows.filter(row => {
            const name = row.dataset.amenitiesName.toLowerCase();
            const matchesName = name.includes(query);
            if (!matchesName) {
                return false;
            }
            if (activeStatus === 'all') {
                return true;
            }
            return row.dataset.status === activeStatus;
        });

        const compareRow = (a, b, field, direction = 'asc') => {
            const aValue = normalizeValue(a.dataset[field]);
            const bValue = normalizeValue(b.dataset[field]);
            if (aValue === bValue) return 0;
            return direction === 'asc' ? aValue - bValue : bValue - aValue;
        };

        if (sortColumn) {
            if (sortOrder === 'none') {
                filteredRows = filteredRows.filter(row => {
                    const value = row.dataset[sortColumn];
                    return value === '' || value === null || value === undefined;
                });
            } else {
                filteredRows.sort((a, b) => compareRow(a, b, sortColumn, sortOrder));
            }
        }

        tbody.innerHTML = '';
        if (filteredRows.length > 0) {
            filteredRows.forEach(row => tbody.appendChild(row));
        } else {
            const emptyRow = document.createElement('tr');
            emptyRow.innerHTML = '<td colspan="8" class="table-empty">No amenities found.</td>';
            tbody.appendChild(emptyRow);
        }
    };

    let isSubmitting = false;

    const setSubmitLoadingState = (loading) => {
        isSubmitting = loading;
        if (submitButton) {
            submitButton.disabled = loading;
            submitButton.classList.toggle('opacity-70', loading);
            submitButton.classList.toggle('cursor-not-allowed', loading);
            if (loading) {
                const isUpdate = Boolean(amenityIdInput?.value);
                submitButton.innerHTML = '<svg class="mr-1.5 inline-block h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg> ' + (isUpdate ? 'Updating...' : 'Creating...');
            } else {
                submitButton.textContent = amenityIdInput?.value ? 'Update Amenity' : 'Create Amenity';
            }
        }
        closeButtons.forEach((button) => {
            button.disabled = loading;
            button.classList.toggle('opacity-50', loading);
            button.classList.toggle('cursor-not-allowed', loading);
        });
    };

    const syncCapacityValidity = () => {
        if (!fields.minimum_capacity || !fields.maximum_capacity) return;
        const minRaw = fields.minimum_capacity.value.trim();
        const maxRaw = fields.maximum_capacity.value.trim();
        const minVal = minRaw === '' ? NaN : parseInt(minRaw, 10);
        const maxVal = maxRaw === '' ? NaN : parseInt(maxRaw, 10);

        if (minRaw === '' || isNaN(minVal) || minVal < 1) {
            fields.minimum_capacity.setCustomValidity('Minimum capacity is required (at least 1).');
        } else {
            fields.minimum_capacity.setCustomValidity('');
        }

        if (maxRaw === '' || isNaN(maxVal) || maxVal < 1) {
            fields.maximum_capacity.setCustomValidity('Maximum capacity is required (at least 1).');
        } else if (!isNaN(minVal) && maxVal < minVal) {
            fields.maximum_capacity.setCustomValidity('Maximum capacity must be at least minimum capacity.');
        } else {
            fields.maximum_capacity.setCustomValidity('');
        }
    };

    fields.minimum_capacity?.addEventListener('input', syncCapacityValidity);
    fields.maximum_capacity?.addEventListener('input', syncCapacityValidity);

    form?.addEventListener('submit', (event) => {
        if (isSubmitting) {
            event.preventDefault();
            return;
        }
        syncCapacityValidity();
        if (!form.reportValidity()) {
            event.preventDefault();
            return;
        }
        setSubmitLoadingState(true);
    });

    const closeModal = () => {
        if (isSubmitting) return;
        modal.classList.remove('is-open');
        form.reset();
        if (fields.is_aircon) fields.is_aircon.checked = false;
        if (fields.free_entrance) fields.free_entrance.checked = false;
        if (fields.free_pool) fields.free_pool.checked = false;
        amenityIdInput.value = '';
        document.getElementById('existingImage').value = '';
        imagePreviewImg.dataset.existingUrl = '';
        setPreview(null);
        modalTitle.textContent = 'Add New Amenity';
        submitButton.textContent = 'Create Amenity';
        submitButton.style.display = 'inline-flex';
        editButton.style.display = 'none';
        deleteButton.style.display = 'none';
        setFormReadOnly(false);
        form.action = form.dataset.storeUrl;
        form.method = 'POST';
        const methodInput = form.querySelector('input[name="_method"]');
        if (methodInput) methodInput.remove();
        imageFileName.textContent = 'No file chosen';
        dropZone.classList.remove('is-active');
        existingSubImages = [];
        pendingSubFiles = [];
        if (subImagesInput) subImagesInput.value = '';
        syncRemovedSubImagesInputs();
        renderSubImagesPreview();
        if (subImagesDropZone) subImagesDropZone.classList.remove('is-active');
    };

    const populateFormForEdit = (row) => {
        const amenityId = row.dataset.amenityId;
        const data = {
            amenities_name: row.dataset.amenitiesName,
            daytime_price: row.dataset.originalDaytimePrice || row.dataset.daytimePrice || row.querySelector('td:nth-child(2)').textContent.trim(),
            nighttime_price: row.dataset.originalNighttimePrice || row.dataset.nighttimePrice || row.querySelector('td:nth-child(3)').textContent.trim(),
            is_aircon: row.dataset.isAircon === '1',
            free_entrance: row.dataset.freeEntrance === '1',
            free_pool: row.dataset.freePool === '1',
            additional_per_head: row.dataset.additionalPerHead || '',
            minimum_capacity: row.dataset.minimumCapacity || '',
            maximum_capacity: row.dataset.maximumCapacity || '',
            description: row.dataset.description || '',
            imageUrl: row.dataset.imageUrl || '',
            imagePath: row.dataset.imagePath || '',
            status: row.dataset.status || 'enabled',
            sale_percentage: row.dataset.salePercentage || '0',
        };

        const baseUrl = form.dataset.updateBaseUrl;
        form.action = `${baseUrl}/${amenityId}`;
        form.method = 'POST';
        let methodInput = form.querySelector('input[name="_method"]');
        if (!methodInput) {
            methodInput = document.createElement('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            form.appendChild(methodInput);
        }
        methodInput.value = 'PUT';

        amenityIdInput.value = amenityId;
        fields.amenities_name.value = data.amenities_name;
        fields.daytime_price.value = data.daytime_price;
        fields.nighttime_price.value = data.nighttime_price;
        if (fields.is_aircon) fields.is_aircon.checked = data.is_aircon;
        if (fields.free_entrance) fields.free_entrance.checked = data.free_entrance;
        if (fields.free_pool) fields.free_pool.checked = data.free_pool;
        fields.additional_per_head.value = data.additional_per_head;
        fields.minimum_capacity.value = data.minimum_capacity;
        fields.maximum_capacity.value = data.maximum_capacity;
        fields.description.value = data.description;
        fields.status.value = data.status;
        fields.sale_percentage.value = data.sale_percentage;
        
        document.getElementById('existingImage').value = data.imagePath || '';
        imagePreviewImg.dataset.existingUrl = data.imageUrl || '';
        imageFileName.textContent = data.imageUrl ? data.imageUrl.split('/').pop() : 'No file chosen';

        if (data.imageUrl) {
            setPreview(data.imageUrl, 'Current Amenity Image', false);
        } else {
            setPreview(null);
        }

        try {
            const parsedSubs = row.dataset.subImages ? JSON.parse(row.dataset.subImages) : [];
            existingSubImages = Array.isArray(parsedSubs)
                ? parsedSubs.map((item) => ({ ...item, removed: false }))
                : [];
        } catch (e) {
            existingSubImages = [];
        }
        pendingSubFiles = [];
        if (subImagesInput) subImagesInput.value = '';
        syncRemovedSubImagesInputs();

        modalTitle.textContent = 'Amenity details';
        submitButton.textContent = 'Update Amenity';
        submitButton.style.display = 'none';
        editButton.style.display = 'inline-flex';
        deleteButton.style.display = 'inline-flex';
        setFormReadOnly(true);
        deleteButton.dataset.deleteAmenity = amenityId;
    };

    openButtons.forEach(button => {
        button.addEventListener('click', () => {
            closeModal();
            editButton.style.display = 'none';
            submitButton.style.display = 'inline-flex';
            deleteButton.style.display = 'none';
            setFormReadOnly(false);
            setPreview(null);
            openModal();
        });
    });

    closeButtons.forEach(button => {
        button.addEventListener('click', closeModal);
    });

    amenitySearch.addEventListener('input', filterAndSortRows);
    amenitySortColumn.addEventListener('change', filterAndSortRows);
    amenitySortOrder.addEventListener('change', filterAndSortRows);
    amenityStatus.addEventListener('change', filterAndSortRows);

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    // Add row click listeners (ignore clicks on the action buttons)
    amenityRows.forEach(row => {
        row.addEventListener('click', (event) => {
            if (event.target.closest('[data-action]')) return;
            populateFormForEdit(row);
            openModal();
        });
    });

    // Toast helper
    const showAmenityToast = (message, type = 'success') => {
        const toast = document.getElementById('amenityToast');
        const msgEl = document.getElementById('amenityToastMessage');
        const iconEl = document.getElementById('amenityToastIcon');
        if (!toast || !msgEl) return;

        msgEl.textContent = message;
        if (type === 'error') {
            toast.classList.remove('border-emerald-500/30', 'bg-[#0d2c1d]');
            toast.classList.add('border-red-500/40', 'bg-red-900');
            if (iconEl) {
                iconEl.classList.remove('bg-emerald-500');
                iconEl.classList.add('bg-red-500');
                iconEl.textContent = '!';
            }
        } else {
            toast.classList.remove('border-red-500/40', 'bg-red-900');
            toast.classList.add('border-emerald-500/30', 'bg-[#0d2c1d]');
            if (iconEl) {
                iconEl.classList.remove('bg-red-500');
                iconEl.classList.add('bg-emerald-500');
                iconEl.textContent = '✓';
            }
        }

        toast.classList.remove('hidden');
        toast.classList.add('flex');
        clearTimeout(window.__amenityToastTimer);
        window.__amenityToastTimer = setTimeout(() => {
            toast.classList.add('hidden');
            toast.classList.remove('flex');
        }, 3500);
    };

    // Custom Delete Confirmation Modal (uninterruptible while deleting)
    const deleteConfirmModal = document.getElementById('amenityDeleteConfirmModal');
    const deleteConfirmNameWrap = document.getElementById('amenityDeleteConfirmNameWrap');
    const deleteConfirmName = document.getElementById('amenityDeleteConfirmName');
    const closeAmenityDeleteBtn = document.getElementById('closeAmenityDeleteBtn');
    const cancelAmenityDeleteBtn = document.getElementById('cancelAmenityDeleteBtn');
    const confirmAmenityDeleteBtn = document.getElementById('confirmAmenityDeleteBtn');
    let pendingDeleteId = null;
    let isDeleting = false;

    const setDeleteLoadingState = (loading) => {
        isDeleting = loading;
        if (confirmAmenityDeleteBtn) {
            confirmAmenityDeleteBtn.disabled = loading;
            confirmAmenityDeleteBtn.classList.toggle('opacity-70', loading);
            confirmAmenityDeleteBtn.classList.toggle('cursor-not-allowed', loading);
            confirmAmenityDeleteBtn.innerHTML = loading
                ? '<svg class="h-3.5 w-3.5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg><span>Deleting...</span>'
                : '<span>Yes, Delete</span>';
        }
        [cancelAmenityDeleteBtn, closeAmenityDeleteBtn].forEach(btn => {
            if (!btn) return;
            btn.disabled = loading;
            btn.classList.toggle('opacity-50', loading);
            btn.classList.toggle('cursor-not-allowed', loading);
        });
    };

    const closeDeleteConfirmModal = () => {
        if (isDeleting || !deleteConfirmModal) return;
        deleteConfirmModal.classList.add('hidden');
        deleteConfirmModal.classList.remove('flex');
        deleteConfirmModal.setAttribute('aria-hidden', 'true');
        pendingDeleteId = null;
    };

    const openDeleteConfirmModal = (amenityId, amenityName = '') => {
        if (!amenityId || isDeleting) return;
        if (!deleteConfirmModal) return;
        pendingDeleteId = String(amenityId);
        if (deleteConfirmNameWrap && deleteConfirmName) {
            if (amenityName) {
                deleteConfirmName.textContent = amenityName;
                deleteConfirmNameWrap.classList.remove('hidden');
            } else {
                deleteConfirmNameWrap.classList.add('hidden');
            }
        }
        deleteConfirmModal.classList.remove('hidden');
        deleteConfirmModal.classList.add('flex');
        deleteConfirmModal.setAttribute('aria-hidden', 'false');
    };

    closeAmenityDeleteBtn?.addEventListener('click', closeDeleteConfirmModal);
    cancelAmenityDeleteBtn?.addEventListener('click', closeDeleteConfirmModal);
    deleteConfirmModal?.addEventListener('click', (e) => {
        if (e.target === deleteConfirmModal) closeDeleteConfirmModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && deleteConfirmModal && !deleteConfirmModal.classList.contains('hidden')) {
            closeDeleteConfirmModal();
        }
    });

    confirmAmenityDeleteBtn?.addEventListener('click', async () => {
        if (!pendingDeleteId || isDeleting) return;
        const targetId = pendingDeleteId;
        const csrfToken = document.querySelector('input[name="_token"]')?.value
            || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || '';

        setDeleteLoadingState(true);

        try {
            const response = await fetch(`${form.dataset.updateBaseUrl}/${targetId}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            const payload = await response.json().catch(() => ({}));
            if (!response.ok || payload.success === false) {
                throw new Error(payload.message || 'Unable to delete amenity.');
            }

            // Remove deleted row from local array and DOM
            const rowIdx = amenityRows.findIndex(r => String(r.dataset.amenityId) === String(targetId));
            if (rowIdx !== -1) {
                amenityRows[rowIdx].remove();
                amenityRows.splice(rowIdx, 1);
            } else {
                document.querySelector(`.amenity-row[data-amenity-id="${targetId}"]`)?.remove();
            }

            filterAndSortRows();
            setDeleteLoadingState(false);
            closeDeleteConfirmModal();
            if (modal?.classList.contains('is-open')) {
                closeModal();
            }
            showAmenityToast(payload.message || 'Amenity deleted successfully.', 'success');
        } catch (err) {
            setDeleteLoadingState(false);
            closeDeleteConfirmModal();
            showAmenityToast(err.message || 'Failed to delete amenity.', 'error');
        }
    });

    const deleteAmenityById = (amenityId, amenityName = '') => {
        if (!amenityId) return;
        const matchedRow = amenityRows.find(r => String(r.dataset.amenityId) === String(amenityId));
        const resolvedName = amenityName || matchedRow?.dataset.amenitiesName || fields.amenities_name?.value || '';
        openDeleteConfirmModal(amenityId, resolvedName);
    };

    amenityRows.forEach(row => {
        row.querySelectorAll('[data-action]').forEach((btn) => {
            btn.addEventListener('click', (event) => {
                event.stopPropagation();
                if (btn.dataset.action === 'edit') {
                    populateFormForEdit(row);
                    openModal();
                } else if (btn.dataset.action === 'delete') {
                    deleteAmenityById(row.dataset.amenityId, row.dataset.amenitiesName || '');
                }
            });
        });
    });

    // Initial filter/sort display
    filterAndSortRows();

    dropZone.addEventListener('click', () => {
        if (!imageInput.disabled) {
            imageInput.click();
        }
    });

    editButton.addEventListener('click', () => {
        setFormReadOnly(false);
        submitButton.style.display = 'inline-flex';
        editButton.style.display = 'none';
        if (removeImageBtn && imagePreview.style.display !== 'none') {
            removeImageBtn.style.display = 'flex';
        }
    });

    removeImageBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        clearSelectedFile();
    });

    ['dragenter', 'dragover'].forEach(eventName => {
        dropZone.addEventListener(eventName, (event) => {
            event.preventDefault();
            event.stopPropagation();
            dropZone.classList.add('is-active');
        });
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropZone.addEventListener(eventName, (event) => {
            event.preventDefault();
            event.stopPropagation();
            dropZone.classList.remove('is-active');
        });
    });

    dropZone.addEventListener('drop', (event) => {
        if (imageInput.disabled) {
            return;
        }
        const files = event.dataTransfer.files;
        if (files.length) {
            imageInput.files = files;
            handleFileSelection(files[0]);
        }
    });

    imageInput.addEventListener('change', (event) => {
        const file = event.target.files[0];
        handleFileSelection(file);
    });

    if (subImagesDropZone && subImagesInput) {
        subImagesDropZone.addEventListener('click', () => {
            if (!subImagesInput.disabled) {
                subImagesInput.click();
            }
        });

        ['dragenter', 'dragover'].forEach((eventName) => {
            subImagesDropZone.addEventListener(eventName, (event) => {
                event.preventDefault();
                event.stopPropagation();
                if (!subImagesInput.disabled) {
                    subImagesDropZone.classList.add('is-active');
                }
            });
        });

        ['dragleave', 'drop'].forEach((eventName) => {
            subImagesDropZone.addEventListener(eventName, (event) => {
                event.preventDefault();
                event.stopPropagation();
                subImagesDropZone.classList.remove('is-active');
            });
        });

        subImagesDropZone.addEventListener('drop', (event) => {
            if (subImagesInput.disabled) return;
            addSubImageFiles(event.dataTransfer.files);
        });

        subImagesInput.addEventListener('change', (event) => {
            addSubImageFiles(event.target.files);
        });
    }

    // Handle numeric-only price inputs
    ['daytime_price', 'nighttime_price', 'daytime_aircon_price', 'nighttime_aircon_price', 'additional_per_head', 'minimum_capacity', 'maximum_capacity'].forEach(id => {
        const input = document.getElementById(id);
        input?.addEventListener('input', () => {
            input.value = input.value.replace(/[^\d\.]/g, '');
        });
    });

    // Handle delete button inside Amenity Details modal
    deleteButton?.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const targetId = deleteButton.dataset.deleteAmenity || amenityIdInput?.value;
        deleteAmenityById(targetId, fields.amenities_name?.value || '');
    });
};

document.addEventListener('DOMContentLoaded', () => window.AppPage['admin_amenitiesmanagement']());