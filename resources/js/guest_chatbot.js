document.addEventListener('DOMContentLoaded', () => {
    const chatbotWidget = document.getElementById('chatbotWidget');
    const chatbotToggle = document.getElementById('chatbotToggle');
    const chatbotWindow = document.getElementById('chatbotWindow');
    const chatbotClose = document.getElementById('chatbotClose');
    const chatbotForm = document.getElementById('chatbotForm');
    const chatbotInput = document.getElementById('chatbotInput');
    const chatbotMessages = document.getElementById('chatbotMessages');
    const chatbotSend = document.getElementById('chatbotSend');
    const chatbotQuick = document.getElementById('chatbotQuick');
    const chatbotQuickChips = chatbotQuick?.querySelector('.chatbot-quick__chips');
    chatbotQuickChips?.addEventListener('wheel', (e) => {
        if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
            e.preventDefault();
            chatbotQuickChips.scrollLeft += e.deltaY;
        }
    }, { passive: false });

    let quickIdleTimer = null;
    const QUICK_IDLE_MS = 60000;

    const showQuickChips = () => {
        if (quickIdleTimer) {
            clearTimeout(quickIdleTimer);
            quickIdleTimer = null;
        }
        if (chatbotQuick) chatbotQuick.hidden = false;
    };

    const hideQuickChipsWithIdleReset = () => {
        if (chatbotQuick) chatbotQuick.hidden = true;
        if (quickIdleTimer) clearTimeout(quickIdleTimer);
        quickIdleTimer = setTimeout(() => {
            showQuickChips();
        }, QUICK_IDLE_MS);
    };
    const chatbotFullscreen = document.getElementById('chatbotFullscreen');
    const chatbotExpandIcon = document.getElementById('chatbotExpandIcon');
    const chatbotCompressIcon = document.getElementById('chatbotCompressIcon');
    const chatbotFullscreenBackdrop = document.getElementById('chatbotFullscreenBackdrop');

    // Top booking bar elements
    const chatbotBookingBar = document.getElementById('chatbotBookingBar');
    const chatbotBookingBarStepName = document.getElementById('chatbotBookingBarStepName');
    const chatbotBookingBarDesc = document.getElementById('chatbotBookingBarDesc');
    const chatbotBarActionBtn = document.getElementById('chatbotBarActionBtn');
    const chatbotBarActionBtnText = document.getElementById('chatbotBarActionBtnText');
    const chatbotBarViewPickBtn = document.getElementById('chatbotBarViewPickBtn');
    const chatbotBarViewPickIcon = document.getElementById('chatbotBarViewPickIcon');
    const chatbotBarViewPickText = document.getElementById('chatbotBarViewPickText');
    const chatbotBarCancelBtn = document.getElementById('chatbotBarCancelBtn');
    const cbBarStep1 = document.getElementById('cbBarStep1');
    const cbBarStep2 = document.getElementById('cbBarStep2');
    const cbBarStep3 = document.getElementById('cbBarStep3');
    const cbBarStep4 = document.getElementById('cbBarStep4');

    // Bottom Action Dock elements
    const chatbotDock = document.getElementById('chatbotDock');
    const chatbotDockBadge = document.getElementById('chatbotDockBadge');
    const chatbotDockBadgeText = document.getElementById('chatbotDockBadgeText');
    const chatbotDockSchedule = document.getElementById('chatbotDockSchedule');
    const chatbotDockActionBtn = document.getElementById('chatbotDockActionBtn');
    const chatbotDockActionIcon = document.getElementById('chatbotDockActionIcon');
    const chatbotDockActionText = document.getElementById('chatbotDockActionText');
    const chatbotDockCancelBtn = document.getElementById('chatbotDockCancelBtn');

    // Amenity Selection Modal elements
    const chatbotAmenityModal = document.getElementById('chatbotAmenityModal');
    const cbAmenityModalClose = document.getElementById('cbAmenityModalClose');
    const cbAmenityModalBody = document.getElementById('cbAmenityModalBody');
    const cbAmenityModalFooter = document.getElementById('cbAmenityModalFooter');
    const chatbotAmenityModalSubtitle = document.getElementById('chatbotAmenityModalSubtitle');

    const cbSuccessModal = document.getElementById('chatbotSuccessModal');
    const cbSuccessConfirmBtn = document.getElementById('cbSuccessConfirmBtn');

    const openSuccessModal = () => {
        if (!cbSuccessModal) return;
        cbSuccessModal.hidden = false;
        cbSuccessModal.classList.remove('hidden');
        cbSuccessModal.style.display = 'flex';
    };

    const closeSuccessModal = () => {
        if (!cbSuccessModal) return;
        cbSuccessModal.hidden = true;
        cbSuccessModal.classList.add('hidden');
        cbSuccessModal.style.display = 'none';
    };

    cbSuccessConfirmBtn?.addEventListener('click', closeSuccessModal);
    cbSuccessModal?.addEventListener('click', (e) => {
        if (e.target === cbSuccessModal) closeSuccessModal();
    });

    // Terms & Conditions and Agreement Modal elements
    const chatbotTermsModal = document.getElementById('chatbotTermsModal');
    const cbTermsModalClose = document.getElementById('cbTermsModalClose');
    const cbAgreeTermsCheckbox = document.getElementById('cbAgreeTermsCheckbox');
    const cbCancelTermsBtn = document.getElementById('cbCancelTermsBtn');
    const cbProceedTermsBtn = document.getElementById('cbProceedTermsBtn');

    const TERMS_STORAGE_KEY = 'hnp_chatbot_terms_accepted';

    const hasAcceptedTerms = () => {
        try {
            return sessionStorage.getItem(TERMS_STORAGE_KEY) === '1';
        } catch (e) {
            return false;
        }
    };

    const markTermsAccepted = () => {
        try {
            sessionStorage.setItem(TERMS_STORAGE_KEY, '1');
        } catch (e) { }
    };

    const clearTermsAccepted = () => {
        try {
            sessionStorage.removeItem(TERMS_STORAGE_KEY);
        } catch (e) { }
    };

    const updateTermsModalUI = () => {
        const accepted = hasAcceptedTerms();
        if (cbAgreeTermsCheckbox) cbAgreeTermsCheckbox.checked = accepted;
        if (cbProceedTermsBtn) cbProceedTermsBtn.disabled = !accepted;
    };

    let pendingTermsAction = null;
    let pendingTermsCancelAction = null;

    const openTermsModal = (onAgree = null, onCancel = null) => {
        if (!chatbotTermsModal) {
            if (typeof onAgree === 'function') onAgree();
            return;
        }
        pendingTermsAction = typeof onAgree === 'function' ? onAgree : null;
        pendingTermsCancelAction = typeof onCancel === 'function' ? onCancel : null;
        updateTermsModalUI();
        chatbotTermsModal.hidden = false;
        chatbotTermsModal.classList.remove('hidden');
        chatbotTermsModal.style.display = 'flex';
    };

    const closeTermsModal = (runCancel = false) => {
        if (!chatbotTermsModal) return;
        chatbotTermsModal.hidden = true;
        chatbotTermsModal.classList.add('hidden');
        chatbotTermsModal.style.display = 'none';
        if (runCancel) {
            const cancelCb = pendingTermsCancelAction;
            pendingTermsAction = null;
            pendingTermsCancelAction = null;
            if (typeof cancelCb === 'function') {
                cancelCb();
            }
        }
    };

    // Date & Session Range Modal elements
    const chatbotDateModal = document.getElementById('chatbotDateModal');
    const cbDateModalClose = document.getElementById('cbDateModalClose');
    const cbDateModalBody = document.getElementById('cbDateModalBody');
    const cbDateModalFooter = document.getElementById('cbDateModalFooter');
    const chatbotDateModalSubtitle = document.getElementById('chatbotDateModalSubtitle');

    // Step 3: Primary Booker Information Modal elements
    const chatbotGuestModal = document.getElementById('chatbotGuestModal');
    const cbGuestModalClose = document.getElementById('cbGuestModalClose');
    const cbGuestModalBody = document.getElementById('cbGuestModalBody');
    const cbGuestModalFooter = document.getElementById('cbGuestModalFooter');
    const chatbotGuestModalSubtitle = document.getElementById('chatbotGuestModalSubtitle');

    // Escape HTML to prevent XSS
    const escapeHtml = (text) => {
        const div = document.createElement('div');
        div.textContent = text || '';
        return div.innerHTML;
    };

    const formatReservationId = (id) => {
        if (id === null || id === undefined || id === '') return '';
        const digits = String(id).trim().replace(/\D/g, '');
        if (!digits) return String(id);
        return digits.length < 3 ? digits.padStart(3, '0') : digits;
    };

    const roundToTwo = (num) => Math.round((Number(num || 0) + Number.EPSILON) * 100) / 100;

    const CONFUSED_FALLBACK = "I'm sorry, i couldnt understand and im confuse can you state it again";
    const sanitizeChatbotContent = (text) => {
        if (!text) return '';
        if (/(?:user\s+safety|response\s+safety)/i.test(text)) {
            return CONFUSED_FALLBACK;
        }
        return text;
    };

    // Format bot responses with clean markdown rendering
    const formatBotMessage = (text) => {
        let formatted = escapeHtml(sanitizeChatbotContent(text));

        // Markdown table parser (extract before newlines are converted)
        const tables = [];
        formatted = formatted.replace(/(?:(?:^|\n)\|[^\n]+\|\r?\n(?:\|[^\n]+\|\r?\n?)+)/g, (tableText) => {
            const lines = tableText.trim().split(/\r?\n/).map(l => l.trim()).filter(Boolean);
            if (lines.length < 2) return tableText;

            let headerCells = [];
            let bodyRows = [];
            let hasSeparator = false;

            for (let i = 0; i < lines.length; i++) {
                const line = lines[i];
                if (/^\|[\s\-:]+(\|[\s\-:]+)+\|?$/.test(line)) {
                    hasSeparator = true;
                    continue;
                }
                const cells = line.split('|').slice(1, -1).map(c => c.trim());
                if (headerCells.length === 0 && !hasSeparator) {
                    headerCells = cells;
                } else {
                    bodyRows.push(cells);
                }
            }

            if (headerCells.length === 0 && bodyRows.length === 0) return tableText;

            let html = '<div class="overflow-x-auto my-2.5 rounded-xl border border-emerald-100 dark:border-emerald-800/60 bg-white/90 dark:bg-emerald-950/40 shadow-sm">';
            html += '<table class="w-full text-xs text-left divide-y divide-emerald-100 dark:divide-emerald-800/40">';
            if (headerCells.length > 0) {
                html += '<thead class="bg-emerald-50/90 dark:bg-emerald-900/40 text-emerald-950 dark:text-emerald-100 font-semibold">';
                html += '<tr>';
                headerCells.forEach((c, idx) => {
                    const alignClass = idx > 0 ? 'text-right' : 'text-left';
                    html += `<th class="px-3 py-2 ${alignClass}">${c}</th>`;
                });
                html += '</tr></thead>';
            }
            html += '<tbody class="divide-y divide-emerald-50/70 dark:divide-emerald-900/30 text-gray-700 dark:text-emerald-100/90">';
            bodyRows.forEach((row) => {
                html += '<tr class="hover:bg-emerald-50/40 dark:hover:bg-emerald-900/20 transition-colors">';
                row.forEach((cell, idx) => {
                    const alignClass = idx > 0 ? 'text-right font-medium text-emerald-900 dark:text-emerald-200' : 'text-left font-normal';
                    html += `<td class="px-3 py-2 ${alignClass}">${cell}</td>`;
                });
                html += '</tr>';
            });
            html += '</tbody></table></div>';

            const idx = tables.length;
            tables.push(html);
            return `%%TABLE_TOKEN_${idx}%%`;
        });

        // Headers
        formatted = formatted.replace(/^###\s+(.*)$/gm, '<h5 class="font-bold text-sm text-emerald-800 dark:text-emerald-300 mt-2 mb-1">$1</h5>');
        formatted = formatted.replace(/^##\s+(.*)$/gm, '<h4 class="font-bold text-base text-emerald-800 dark:text-emerald-300 mt-2 mb-1">$1</h4>');
        // Convert **bold** to <strong>bold</strong>
        formatted = formatted.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
        // Convert *italic* to <em>italic</em>
        formatted = formatted.replace(/\*(.*?)\*/g, '<em>$1</em>');
        // Convert bullet points (- or *)
        formatted = formatted.replace(/^[-*]\s+(.*)$/gm, '• $1');
        // Convert numbered lists
        formatted = formatted.replace(/^(\d+)\.\s+(.*)$/gm, '$1. $2');
        // Convert newlines to <br>
        formatted = formatted.replace(/\n/g, '<br>');

        // Restore tables
        tables.forEach((tblHtml, idx) => {
            formatted = formatted.replace(new RegExp(`(?:<br>)?%%TABLE_TOKEN_${idx}%%(?:<br>)?`, 'g'), tblHtml);
        });

        // Convert conversational booking button tokens
        formatted = formatted.replace(/\[(?:view_amenities(?:_button)?|available_amenities)\]/gi, `
            <div class="chatbot-inline-action-wrap mt-2.5 mb-1">
                <button type="button" class="cb-btn-view-amenities inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-semibold text-xs shadow-sm transition-all cursor-pointer">
                    <i class="bi bi-houses-fill text-sm"></i>
                    <span>✨ View Available Amenities</span>
                </button>
            </div>
        `);

        if (/\[(?:proceed_payment(?:_button)?|proceed_to_payment|pay_downpayment|downpayment_button)\]/i.test(formatted)) {
            removeProceedPaymentButtons();
        }
        formatted = formatted.replace(/\[(?:proceed_payment(?:_button)?|proceed_to_payment|pay_downpayment|downpayment_button)\]/gi, `
            <div class="chatbot-inline-action-wrap mt-2.5 mb-1">
                <button type="button" class="cb-btn-proceed-downpayment inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 active:scale-95 text-white font-bold text-xs sm:text-sm shadow-md transition-all cursor-pointer">
                    <i class="bi bi-credit-card-2-front-fill text-base"></i>
                    <span>💳 Proceed to 50% Downpayment</span>
                </button>
            </div>
        `);

        formatted = formatted.replace(/\[(?:enter_guest(?:_button)?|open_guest_modal|guest_details_button)\]/gi, `
            <div class="chatbot-inline-action-wrap mt-2 mb-1">
                <button type="button" class="cb-btn-open-guest-modal inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:hover:bg-emerald-900/80 dark:text-emerald-200 border border-emerald-300 dark:border-emerald-700 font-semibold text-xs transition-all cursor-pointer">
                    <i class="bi bi-person-vcard text-sm"></i>
                    <span>👤 Open Booker Details Form</span>
                </button>
            </div>
        `);

        return formatted;
    };

    // ─────────────────────────────────────────────────────────────
    // LocalStorage State Management
    // ─────────────────────────────────────────────────────────────
    const STATE_KEY = 'guestChatbotState';
    const DRAFT_KEY = 'guestChatbotBookingDraft';

    const getInitialDraft = () => ({
        active: false,
        step: 'date_slot', // 'date_slot' | 'amenity' | 'guest_info' | 'review' | 'payment' | 'confirmed'
        tentativeDate: null,
        tentativeSlot: null,
        startDate: null,
        endDate: null,
        startSlot: null, // 'Daytime' | 'Nighttime'
        endSlot: null,   // 'Daytime' | 'Nighttime'
        slot: null,      // backward compatibility
        dayCount: 1,
        nightCount: 0,
        daysSpan: 1,
        tentativeAmenity: null,
        amenities: [],        // array of selected amenities
        amenity: null,        // backward compatibility
        savedGuest: loadSavedGuest(),
        guest: {
            name: '',
            phone: '',
            email: '',
            guests_count: null,
        },
        payment: {
            payment_intent_id: null,
            total_amount: 0,
            deposit_amount: 0,
            remaining_balance: 0,
            method: null,
            status: 'pending',
            reservation_id: null,
        }
    });

    const SAVED_GUEST_KEY = 'hnp_guest_saved_profile';

    const loadSavedGuest = () => {
        let profile = { name: '', phone: '', email: '' };
        try {
            const raw = localStorage.getItem(SAVED_GUEST_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                profile = {
                    name: parsed?.name || '',
                    phone: parsed?.phone || '',
                    email: parsed?.email || '',
                };
            }
        } catch { }

        // Fallback: recover email/phone from saved chat history in localStorage (STATE_KEY) if missing
        if (!profile.email || !profile.phone) {
            try {
                const stateRaw = localStorage.getItem(STATE_KEY);
                if (stateRaw) {
                    const stateParsed = JSON.parse(stateRaw);
                    const msgs = Array.isArray(stateParsed?.messages) ? stateParsed.messages : [];
                    for (let i = msgs.length - 1; i >= 0; i--) {
                        const txt = String(msgs[i]?.content || '');
                        if (!profile.email) {
                            const emMatch = txt.match(/\b([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})\b/);
                            if (emMatch) {
                                const em = emMatch[1].toLowerCase();
                                if (!['parkhinaguan@gmail.com', 'jesrail@example.com'].includes(em) && !/@(example|test|fake|sample)\./i.test(em)) {
                                    profile.email = em;
                                }
                            }
                        }
                        if (!profile.phone) {
                            const phMatch = txt.match(/(?:\+?63\s*|0)?(9\d{2}[\s\-]?\d{3}[\s\-]?\d{4}|9\d{9})/);
                            if (phMatch) {
                                const digits = phMatch[1].replace(/\D/g, '');
                                if (digits.length === 10 && digits.startsWith('9')) {
                                    const cand = '0' + digits;
                                    if (!['09123456789', '09954102458'].includes(cand)) {
                                        profile.phone = cand;
                                    }
                                }
                            }
                        }
                        if (profile.email && profile.phone) break;
                    }
                    if (profile.email || profile.phone || profile.name) {
                        localStorage.setItem(SAVED_GUEST_KEY, JSON.stringify(profile));
                    }
                }
            } catch { }
        }

        return profile;
    };

    const saveSavedGuest = (guestObj) => {
        try {
            const current = loadSavedGuest();
            const merged = {
                name: (guestObj?.name || current.name || '').trim(),
                phone: (guestObj?.phone || current.phone || '').trim(),
                email: (guestObj?.email || current.email || '').trim(),
            };
            if (merged.name || merged.phone || merged.email) {
                localStorage.setItem(SAVED_GUEST_KEY, JSON.stringify(merged));
            }
        } catch { }
    };

    const loadBookingDraft = () => {
        try {
            const saved = localStorage.getItem(DRAFT_KEY);
            if (saved) {
                const parsed = JSON.parse(saved);
                if (!Array.isArray(parsed.amenities)) {
                    parsed.amenities = parsed.amenity ? [parsed.amenity] : [];
                }
                if (!parsed.startSlot && parsed.slot) parsed.startSlot = parsed.slot;
                if (!parsed.startSlot && parsed.tentativeSlot) parsed.startSlot = parsed.tentativeSlot;
                if (!parsed.endSlot && parsed.tentativeEndSlot) parsed.endSlot = parsed.tentativeEndSlot;
                if (!parsed.endSlot && parsed.slot) parsed.endSlot = parsed.slot;
                if (!parsed.dayCount) parsed.dayCount = 1;
                if (!parsed.daysSpan) parsed.daysSpan = 1;
                if (parsed.guest) {
                    // Reset legacy or defaulted count if guest contact details are incomplete
                    if (!parsed.guest.email || !parsed.guest.phone || !parsed.guest.name) {
                        parsed.guest.guests_count = null;
                    }
                }

                // If previously recorded date has passed, preserve it for backend refusal and reset active schedule
                const now = new Date();
                const todayStr = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
                if (parsed.startDate && parsed.startDate < todayStr) {
                    parsed.recordedPastDate = parsed.startDate;
                    parsed.startDate = null;
                    parsed.endDate = null;
                    parsed.tentativeDate = null;
                    parsed.amenities = [];
                    parsed.amenity = null;
                    parsed.tentativeAmenities = null;
                    parsed.tentativeAmenity = null;
                    parsed.step = 'date_slot';
                } else if (parsed.tentativeDate && parsed.tentativeDate < todayStr) {
                    parsed.tentativeDate = null;
                }

                return parsed;
            }
        } catch (e) {
            console.error('Error loading booking draft from localStorage:', e);
        }
        return getInitialDraft();
    };

    let bookingDraft = loadBookingDraft();

    const saveBookingDraft = () => {
        try {
            localStorage.setItem(DRAFT_KEY, JSON.stringify(bookingDraft));
        } catch (e) {
            console.error('Error saving booking draft to localStorage:', e);
        }
        updateBookingBarUI();
    };

    let isChatLockedForPayment = false;
    const DEFAULT_CHAT_PLACEHOLDER = chatbotInput?.getAttribute('placeholder') || 'Type your message...';

    const setChatInputLocked = (locked, placeholderText = null) => {
        isChatLockedForPayment = Boolean(locked);
        if (chatbotInput) {
            chatbotInput.disabled = isChatLockedForPayment;
            chatbotInput.placeholder = isChatLockedForPayment
                ? (placeholderText || 'Complete or cancel payment to continue chatting...')
                : DEFAULT_CHAT_PLACEHOLDER;
        }
        if (chatbotSend) {
            chatbotSend.disabled = isChatLockedForPayment;
        }
        if (chatbotQuickChips) {
            chatbotQuickChips.classList.toggle('pointer-events-none', isChatLockedForPayment);
            chatbotQuickChips.classList.toggle('opacity-50', isChatLockedForPayment);
        }
    };

    const removePaymentCards = () => {
        document.querySelectorAll('.chatbot-payment-card-wrap, .chatbot-qr-container').forEach((el) => {
            const msg = el.closest('.chatbot-message');
            if (msg) msg.remove();
            else el.remove();
        });
    };

    const removeProceedPaymentButtons = () => {
        document.querySelectorAll('.cb-btn-proceed-downpayment').forEach((btn) => {
            const wrap = btn.closest('.chatbot-inline-action-wrap');
            if (wrap && wrap.children.length <= 1) {
                wrap.remove();
            } else {
                btn.remove();
            }
        });
    };

    const clearBookingDraft = () => {
        stopPaymentPolling();
        removeProceedPaymentButtons();
        removePaymentCards();
        setChatInputLocked(false);
        isPaymentConfirmed = false;
        bookingSuccessCardRendered = false;
        isCheckingPayment = false;
        bookingDraft = getInitialDraft();
        localStorage.removeItem(DRAFT_KEY);
        clearTermsAccepted();
        closeDateModal();
        closeAmenityModal();
        closeGuestModal();
        updateBookingBarUI();
    };

    const calculateDraftTotal = () => {
        const list = bookingDraft.amenities && bookingDraft.amenities.length > 0
            ? bookingDraft.amenities
            : (bookingDraft.amenity ? [bookingDraft.amenity] : []);
        const isWholeDay = bookingDraft.startSlot === 'Daytime'
            && bookingDraft.endSlot === 'Nighttime'
            && (!bookingDraft.endDate || bookingDraft.endDate === bookingDraft.startDate);
        return list.reduce((sum, item) => {
            let itemPrice = Number(item.price) || 0;
            const dayP = Number(item.daytime_price) || 0;
            const nightP = Number(item.nighttime_price) || 0;
            if (isWholeDay && dayP > 0 && nightP > 0 && itemPrice <= dayP) {
                itemPrice = dayP + nightP;
            }
            return sum + itemPrice;
        }, 0);
    };

    const updateBookingBarUI = () => {
        // Suppress top booking bar and bottom dock to maintain pure conversational booking UX
        if (chatbotBookingBar) {
            chatbotBookingBar.hidden = true;
            chatbotBookingBar.classList.add('hidden');
            chatbotBookingBar.style.display = 'none';
        }
        if (chatbotDock) {
            chatbotDock.hidden = true;
            chatbotDock.classList.add('hidden');
            chatbotDock.style.display = 'none';
        }
    };

    // Load general chat state from localStorage
    const loadState = () => {
        try {
            const saved = localStorage.getItem(STATE_KEY);
            if (saved) {
                const parsed = JSON.parse(saved);
                if (Array.isArray(parsed.messages)) {
                    parsed.messages = parsed.messages.map(m => {
                        if (m.isBot) {
                            m.content = sanitizeChatbotContent(m.content);
                        }
                        return m;
                    });
                }
                return parsed;
            }
        } catch (e) {
            console.error('Error loading guest chatbot state:', e);
        }
        return { isOpen: false, messages: [], selectedModel: null };
    };

    const saveState = (isOpen, messages, selectedModel) => {
        try {
            localStorage.setItem(STATE_KEY, JSON.stringify({ isOpen, messages, selectedModel }));
        } catch (e) {
            console.error('Error saving guest chatbot state:', e);
        }
    };

    const initialState = loadState();
    let isOpen = initialState.isOpen || false;
    let messages = initialState.messages || [];
    let selectedModel = initialState.selectedModel || null;
    let paymentPollInterval = null;
    let isCheckingPayment = false;
    let isPaymentConfirmed = false;
    let bookingSuccessCardRendered = false;

    const stopPaymentPolling = () => {
        if (paymentPollInterval) {
            clearInterval(paymentPollInterval);
            paymentPollInterval = null;
        }
    };

    const getBotLogoUrl = () => {
        return chatbotWidget?.getAttribute('data-logo')
            || document.querySelector('.chatbot-avatar img')?.src
            || '/storage/design_images/main_logo.jpeg';
    };

    // Bind interactive buttons inside message bubbles
    const bindMessageActionButtons = (container) => {
        if (!container) return;
        container.querySelectorAll('.cb-btn-view-amenities').forEach(b => {
            if (b.dataset.bound) return;
            b.dataset.bound = '1';
            b.addEventListener('click', () => triggerAmenitySelection());
        });
        container.querySelectorAll('.cb-btn-proceed-downpayment').forEach(b => {
            if (b.dataset.bound) return;
            b.dataset.bound = '1';
            b.addEventListener('click', (e) => {
                const btn = e.currentTarget;
                btn.disabled = true;
                btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Connecting to payment…';
                initiateXenditPayment(btn);
            });
        });
        container.querySelectorAll('.cb-btn-open-guest-modal').forEach(b => {
            if (b.dataset.bound) return;
            b.dataset.bound = '1';
            b.addEventListener('click', () => openGuestModal());
        });
    };

    // Add plain text / markdown message to chat
    const addMessage = (content, isBot = true, shouldSave = true, modelTag = null) => {
        if (isBot) {
            content = sanitizeChatbotContent(content);
        }

        const messageDiv = document.createElement('div');
        messageDiv.className = `chatbot-message ${isBot ? 'chatbot-message--bot' : 'chatbot-message--user'}`;

        if (isBot) {
            let modelBadgeHtml = '';
            if (modelTag === 'none' || modelTag === 'system' || modelTag === 'notice') {
                modelBadgeHtml = `<span class="ml-2 inline-flex items-center text-[10px] font-semibold px-2 py-0.5 rounded-full border bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-950 dark:text-amber-300">System Notice</span>`;
            }
            messageDiv.innerHTML = `
                <div class="chatbot-message__avatar">
                    <img src="${getBotLogoUrl()}" alt="Hinaguan Logo" class="chatbot-avatar-img">
                </div>
                <div class="chatbot-message__body">
                    <div class="chatbot-message__meta flex items-center">
                        <span class="chatbot-message__author">Bren</span>
                        ${modelBadgeHtml}
                    </div>
                    <div class="chatbot-message__content">
                        <p>${formatBotMessage(content)}</p>
                    </div>
                </div>
            `;
            bindMessageActionButtons(messageDiv);
        } else {
            messageDiv.innerHTML = `
                <div class="chatbot-message__body">
                    <div class="chatbot-message__content">
                        <p>${escapeHtml(content)}</p>
                    </div>
                </div>
            `;
        }

        chatbotMessages.appendChild(messageDiv);
        chatbotMessages.scrollTop = chatbotMessages.scrollHeight;

        if (shouldSave) {
            messages.push({ content, isBot });
            saveState(isOpen, messages, selectedModel);
        }

        return messageDiv;
    };

    // Add custom HTML card inside a bot message bubble
    const addCustomCardMessage = (textIntro, cardElement, shouldSaveText = true) => {
        const messageDiv = document.createElement('div');
        messageDiv.className = 'chatbot-message chatbot-message--bot';

        const bodyDiv = document.createElement('div');
        bodyDiv.className = 'chatbot-message__body';

        bodyDiv.innerHTML = `
            <div class="chatbot-message__meta">
                <span class="chatbot-message__author">Bren</span>
            </div>
            <div class="chatbot-message__content">
                <p>${formatBotMessage(textIntro)}</p>
            </div>
        `;

        if (cardElement) {
            bodyDiv.appendChild(cardElement);
        }

        messageDiv.innerHTML = `
            <div class="chatbot-message__avatar">
                <img src="${getBotLogoUrl()}" alt="Hinaguan Logo" class="chatbot-avatar-img">
            </div>
        `;
        messageDiv.appendChild(bodyDiv);
        bindMessageActionButtons(messageDiv);

        chatbotMessages.appendChild(messageDiv);
        chatbotMessages.scrollTop = chatbotMessages.scrollHeight;

        if (shouldSaveText) {
            messages.push({ content: textIntro, isBot: true });
            saveState(isOpen, messages, selectedModel);
        }

        return messageDiv;
    };

    // Restore messages from localStorage
    if (messages.length > 0) {
        chatbotMessages.innerHTML = '';
        chatbotWidget.classList.add('is-conversation');
        messages.forEach(msg => {
            if (Array.isArray(msg.amenity_cards) && msg.amenity_cards.length > 0 && typeof renderAmenityImageCards === 'function') {
                addCustomCardMessage(msg.content || 'Here is the amenity photo:', renderAmenityImageCards(msg.amenity_cards), false);
            } else {
                addMessage(msg.content, msg.isBot, false);
            }
        });
    }

    // Restore window state
    if (isOpen) {
        chatbotWindow.hidden = false;
        chatbotWidget?.classList.add('is-open');
        chatbotToggle.setAttribute('aria-expanded', 'true');
        if (window.innerWidth <= 640 && window.visualViewport) {
            chatbotWindow.style.height = `${window.visualViewport.height}px`;
        }
        setTimeout(() => {
            if (chatbotMessages) chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
        }, 500);
    }

    // Initialize booking bar on load
    updateBookingBarUI();

    // ─────────────────────────────────────────────────────────────
    // Conversational Booking Workflow & Conflict Prevention
    // ─────────────────────────────────────────────────────────────

    // Helper: format YYYY-MM-DD to readable date
    const formatDateReadable = (dateStr) => {
        if (!dateStr) return '';
        try {
            const parts = dateStr.split('-');
            if (parts.length === 3) {
                const date = new Date(parts[0], parts[1] - 1, parts[2]);
                return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            }
        } catch (e) { }
        return dateStr;
    };

    // Helper: get tomorrow's date string YYYY-MM-DD
    const getOffsetDateString = (offsetDays = 0) => {
        const d = new Date();
        d.setDate(d.getDate() + offsetDays);
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    };

    let awaitingBookingConfirmation = false;

    // ─────────────────────────────────────────────────────────────
    // Conversational Action Buttons & Helpers
    // ─────────────────────────────────────────────────────────────
    const createViewAmenitiesButton = (label = '✨ View Available Amenities') => {
        const wrap = document.createElement('div');
        wrap.className = 'chatbot-inline-action-wrap mt-2.5 mb-1';
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'cb-btn-view-amenities inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-semibold text-xs shadow-sm transition-all cursor-pointer';
        btn.innerHTML = `<i class="bi bi-houses-fill text-sm"></i> <span>${escapeHtml(label)}</span>`;
        btn.addEventListener('click', () => {
            triggerAmenitySelection();
        });
        wrap.appendChild(btn);
        return wrap;
    };

    const createProceedPaymentButton = (depositAmount = 0) => {
        removeProceedPaymentButtons();
        const wrap = document.createElement('div');
        wrap.className = 'chatbot-inline-action-wrap mt-2.5 mb-1 flex flex-col gap-1.5';
        const notice = document.createElement('p');
        notice.className = 'm-0 text-[11px] leading-snug text-amber-800 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 rounded-lg px-2.5 py-1.5';
        notice.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1 text-amber-600"></i>AI may make mistakes — please double-check your dates, amenities, guest count, and contact details before paying.';
        wrap.appendChild(notice);
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'cb-btn-proceed-downpayment inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 active:scale-95 text-white font-bold text-xs sm:text-sm shadow-md transition-all cursor-pointer';
        btn.innerHTML = `<i class="bi bi-credit-card-2-front-fill text-base"></i> <span>Proceed to 50% Downpayment (₱${Number(depositAmount).toFixed(2)})</span>`;
        btn.addEventListener('click', (e) => {
            const b = e.currentTarget;
            b.disabled = true;
            b.innerHTML = '<i class="bi bi-hourglass-split"></i> Connecting to payment…';
            initiateXenditPayment(b);
        });
        wrap.appendChild(btn);
        return wrap;
    };

    const createEnterGuestDetailsButton = () => {
        const wrap = document.createElement('div');
        wrap.className = 'chatbot-inline-action-wrap mt-2 mb-1';
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'cb-btn-open-guest-modal inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:hover:bg-emerald-900/80 dark:text-emerald-200 border border-emerald-300 dark:border-emerald-700 font-semibold text-xs transition-all cursor-pointer';
        btn.innerHTML = `<i class="bi bi-person-vcard text-sm"></i> <span>Open Booker Details Form</span>`;
        btn.addEventListener('click', () => {
            openGuestModal();
        });
        wrap.appendChild(btn);
        return wrap;
    };

    // Typing indicator
    const setProceedPaymentButtonsDisabled = (disabled) => {
        document.querySelectorAll('.cb-btn-proceed-downpayment').forEach((btn) => {
            btn.disabled = Boolean(disabled);
            btn.classList.toggle('opacity-50', Boolean(disabled));
            btn.classList.toggle('pointer-events-none', Boolean(disabled));
        });
    };

    const showTyping = () => {
        setProceedPaymentButtonsDisabled(true);
        const existing = document.getElementById('chatbotTyping');
        if (existing) return;
        const typingDiv = document.createElement('div');
        typingDiv.className = 'chatbot-message chatbot-message--bot chatbot-message--typing';
        typingDiv.id = 'chatbotTyping';
        typingDiv.innerHTML = `
            <div class="chatbot-message__avatar">
                <img src="${getBotLogoUrl()}" alt="Hinaguan Logo" class="chatbot-avatar-img">
            </div>
            <div class="chatbot-message__body">
                <div class="chatbot-message__content">
                    <div class="chatbot-typing">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                </div>
            </div>
        `;
        chatbotMessages.appendChild(typingDiv);
        chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
    };

    const hideTyping = () => {
        setProceedPaymentButtonsDisabled(false);
        const typingDiv = document.getElementById('chatbotTyping');
        if (typingDiv) typingDiv.remove();
        if (chatbotWidget.classList.contains('is-conversation')) {
            hideQuickChipsWithIdleReset();
        }
    };

    // Central dispatcher: Sends user message and bookingDraft to Bren AI
    const sendMessagePayloadToBot = async (userMessage) => {
        if (isChatLockedForPayment) return;
        // Ensure expired past dates in bookingDraft are preserved as recordedPastDate and removed from active schedule
        const now = new Date();
        const todayStr = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
        if (bookingDraft.startDate && bookingDraft.startDate < todayStr) {
            bookingDraft.recordedPastDate = bookingDraft.startDate;
            bookingDraft.startDate = null;
            bookingDraft.endDate = null;
            bookingDraft.tentativeDate = null;
            bookingDraft.amenities = [];
            bookingDraft.amenity = null;
            bookingDraft.tentativeAmenities = null;
            bookingDraft.tentativeAmenity = null;
            bookingDraft.step = 'date_slot';
            saveBookingDraft();
        }

        const modelSelectEl = document.getElementById('chatbotModel');
        const currentModel = modelSelectEl ? modelSelectEl.value : 'gpt-6-luna';

        let postBookingMessages = messages;
        for (let i = messages.length - 1; i >= 0; i--) {
            const c = messages[i]?.content || '';
            if (c.includes('PAYMENT SUCCESSFUL!') || c.includes('50% downpayment has been confirmed')) {
                postBookingMessages = messages.slice(i + 1);
                break;
            }
        }

        const historyPayload = postBookingMessages
            .filter(m => !/(?:user\s+safety|response\s+safety)/i.test(m.content) && !m.content.includes("im confuse can you state it again"))
            .slice(-6)
            .map(m => ({
                role: m.isBot ? 'assistant' : 'user',
                content: m.content
            }));

        showTyping();
        if (chatbotSend) chatbotSend.disabled = true;

        bookingDraft.savedGuest = loadSavedGuest();

        try {
            const response = await fetch('/guest-chatbot', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    message: userMessage,
                    history: historyPayload,
                    model: currentModel,
                    booking_draft: bookingDraft,
                }),
            });

            const data = await response.json();
            hideTyping();
            if (chatbotSend) chatbotSend.disabled = false;

            if (conversationCleared) return;

            // Sync bookingDraft returned from backend as authoritative source of truth
            if (data.booking_draft) {
                if (data.booking_draft.guest) {
                    saveSavedGuest(data.booking_draft.guest);
                }
                bookingDraft = data.booking_draft;
                bookingDraft.savedGuest = loadSavedGuest();
                saveBookingDraft();
            }

    function renderAmenityImageCards(cards) {
        const cardsContainer = document.createElement('div');
        cardsContainer.style.display = 'flex';
        cardsContainer.style.flexDirection = 'column';
        cardsContainer.style.gap = '0.65rem';

        cards.forEach((am) => {
            const cardEl = document.createElement('div');
            cardEl.className = 'chatbot-booking-card';
            const imgs = Array.isArray(am.images) ? am.images : [];
            const mainImg = imgs[0] || '';
            const dayPrice = Number(am.daytime_price || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const nightPrice = Number(am.nighttime_price || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            cardEl.innerHTML = `
                <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;margin-bottom:0.45rem;">
                    <strong style="font-size:0.85rem;color:#0d2c1d;">${escapeHtml(am.name || 'Amenity')}</strong>
                    <span style="font-size:0.68rem;font-weight:700;color:#065f46;background:#d1fae5;padding:0.15rem 0.5rem;border-radius:999px;">${am.min_cap || 1}–${am.max_cap || 10} pax</span>
                </div>
                ${mainImg
                    ? `<div style="width:100%;height:175px;border-radius:0.65rem;overflow:hidden;border:1px solid #d1fae5;background:#f4f7f5;">
                           <img src="${escapeHtml(mainImg)}" alt="${escapeHtml(am.name || 'Amenity')}" class="cb-amenity-main-img" style="width:100%;height:100%;object-fit:cover;display:block;">
                       </div>`
                    : `<div style="width:100%;height:120px;border-radius:0.65rem;border:1px dashed #cbd5e1;display:flex;align-items:center;justify-content:center;font-size:0.74rem;color:#64748b;background:#f8fafc;">No photo uploaded yet</div>`
                }
                ${imgs.length > 1 ? `<div class="cb-amenity-thumbs" style="display:flex;gap:0.35rem;overflow-x:auto;margin-top:0.4rem;padding-bottom:0.15rem;">
                    ${imgs.map((src, idx) => `<button type="button" data-thumb-src="${escapeHtml(src)}" style="width:46px;height:36px;flex-shrink:0;border-radius:0.4rem;overflow:hidden;border:2px solid ${idx === 0 ? '#059669' : '#e2e8f0'};padding:0;cursor:pointer;background:#fff;">
                        <img src="${escapeHtml(src)}" alt="Photo ${idx + 1}" style="width:100%;height:100%;object-fit:cover;display:block;">
                    </button>`).join('')}
                </div>` : ''}
                <div style="display:flex;justify-content:space-between;gap:0.5rem;margin-top:0.45rem;font-size:0.72rem;color:#475569;">
                    <span>Daytime: <strong style="color:#0d2c1d;">₱${dayPrice}</strong></span>
                    <span>Overnight: <strong style="color:#0d2c1d;">₱${nightPrice}</strong></span>
                </div>
            `;

            const mainImgEl = cardEl.querySelector('.cb-amenity-main-img');
            cardEl.querySelectorAll('[data-thumb-src]').forEach((tBtn) => {
                tBtn.addEventListener('click', () => {
                    if (mainImgEl) mainImgEl.src = tBtn.getAttribute('data-thumb-src') || '';
                    cardEl.querySelectorAll('[data-thumb-src]').forEach((b) => { b.style.borderColor = '#e2e8f0'; });
                    tBtn.style.borderColor = '#059669';
                });
            });

            cardsContainer.appendChild(cardEl);
        });
        return cardsContainer;
    };

            if (data.booking_action === 'show_picks') {
                showBookingPicksSummary();
                return;
            } else if (data.booking_action === 'show_amenity_images' && Array.isArray(data.amenity_cards) && data.amenity_cards.length > 0) {
                const cardsContainer = renderAmenityImageCards(data.amenity_cards);
                addCustomCardMessage(data.reply || 'Here is the amenity photo:', cardsContainer, false);
                messages.push({ content: data.reply || 'Here is the amenity photo:', isBot: true, amenity_cards: data.amenity_cards });
                saveState(isOpen, messages, selectedModel);
                return;
            } else if (data.booking_action === 'cancel_booking' || data.booking_action === 'booking_cancelled') {
                clearBookingDraft();
            }

            if (data.openai_status) {
                const optGpt = modelSelect?.querySelector('option[value="gpt-6-luna"]');
                if (optGpt) {
                    if (data.openai_status.is_expired) {
                        optGpt.textContent = 'OpenAI GPT-6 Luna (Credits 0 - Depleted)';
                    } else {
                        optGpt.textContent = 'OpenAI GPT-6 Luna (Primary)';
                    }
                }
            }

            if (data.reply) {
                const msgEl = addMessage(data.reply, true, true, data.active_model);

                // If in payment step, attach the proceed payment button (only at the very end after all processes: schedule confirmed, amenity unit locked, and all 4 guest details completed)
                const hasAllGuestInfo = Boolean(
                    bookingDraft.guest?.name &&
                    bookingDraft.guest?.phone &&
                    bookingDraft.guest?.email &&
                    bookingDraft.guest?.guests_count &&
                    Number(bookingDraft.guest?.guests_count) > 0
                );

                const isFinalSummaryReply = Boolean(
                    data.reply && (
                        data.reply.includes('[PROCEED_PAYMENT_BUTTON]') ||
                        /\[PROCEED_PAYMENT_BUTTON\]/i.test(data.reply) ||
                        (
                            /(?:summary|downpayment|down\s*payment|reservation\s+pass|digital\s+pass)/i.test(data.reply) &&
                            /(?:total|₱|\bphp\b)/i.test(data.reply) &&
                            !/\b(?:\?|which|sigurado ka|pilion|unsang|available ang)\b/i.test(data.reply)
                        )
                    )
                );

                if (bookingDraft.active && (bookingDraft.step === 'payment' || bookingDraft.step === 'review') && !bookingDraft.tentativeAmenity && !bookingDraft.tentativeCategory && !bookingDraft.tentativeDate && !bookingDraft.amenityConflict && Array.isArray(bookingDraft.amenities) && bookingDraft.amenities.length > 0 && hasAllGuestInfo && isFinalSummaryReply && msgEl) {
                    if (!msgEl.querySelector('.cb-btn-proceed-downpayment')) {
                        const total = calculateDraftTotal();
                        const deposit = Math.max(roundToTwo(total * 0.5), total > 0 ? 20.00 : 0);
                        const btnWrap = createProceedPaymentButton(deposit);
                        msgEl.querySelector('.chatbot-message__body')?.appendChild(btnWrap);
                    }
                }

                // Show Terms & Conditions modal when AI is asking for date/session (or once booking date is active)
                const replyTextForTerms = String(data.reply || '');
                const aiAskedDateOrSession = /(?:what\s+date|which\s+date|when\s+(?:are\s+you|were\s+you)\s+planning|which\s+session|would\s+you\s+prefer\s+\*\*?daytime|daytime.*nighttime|overnight.*whole\s*day|single-day\s+visit|kailan|kanus-a|unsa\s+nga\s+petsa|anong\s+petsa)/i.test(replyTextForTerms);

                if (!hasAcceptedTerms() && ((bookingDraft.active && (bookingDraft.startDate || bookingDraft.step === 'date_slot')) || aiAskedDateOrSession)) {
                    openTermsModal(
                        () => { },
                        () => {
                            clearBookingDraft();
                            addMessage("No problem! Your booking draft was cleared. You can review and agree to our Terms & Conditions anytime when you're ready to book.", true);
                        }
                    );
                }
            } else {
                addMessage('I apologize, but I encountered an error. Please try again.', true);
            }
        } catch (error) {
            console.error('Guest chatbot error:', error);
            hideTyping();
            if (chatbotSend) chatbotSend.disabled = false;
            if (conversationCleared) return;
            addMessage('I apologize, but the service is temporarily unavailable. Please try again later.', true);
        } finally {
            if (chatbotSend) chatbotSend.disabled = false;
            chatbotInput?.focus();
        }
    };

    // ─────────────────────────────────────────────────────────────
    // Conversational Date & Session Parser (NLP)
    // ─────────────────────────────────────────────────────────────
    const parseDateAndSession = (rawText, referenceDate = new Date()) => {
        if (!rawText || typeof rawText !== 'string') return null;
        const text = rawText.trim().toLowerCase();

        // 1. Detect slot / session
        let startSlot = null;
        let endSlot = null;
        let isWholeDay = false;

        if (/\b(?:whole\s*day|wholeday|24\s*(?:hrs?|hours?)|day\s*(?:and|&)\s*night)\b/i.test(text)) {
            isWholeDay = true;
            startSlot = 'Daytime';
            endSlot = 'Nighttime';
        } else if (/\b(day(?:time)?|morning|8\s*(?::00)?\s*am|night(?:time)?|overnight|6\s*(?::00)?\s*pm)\b.{0,35}?\b(?:to|-|–|until|through)\b.{0,35}?\b(?:check[\s-]*out\s*(?:is|at|:)?\s*)?(day(?:time)?|5\s*(?::00)?\s*pm|night(?:time)?|overnight)\b/i.test(text)) {
            const pairM = text.match(/\b(day(?:time)?|morning|8\s*(?::00)?\s*am|night(?:time)?|overnight|6\s*(?::00)?\s*pm)\b.{0,35}?\b(?:to|-|–|until|through)\b.{0,35}?\b(?:check[\s-]*out\s*(?:is|at|:)?\s*)?(day(?:time)?|5\s*(?::00)?\s*pm|night(?:time)?|overnight)\b/i);
            startSlot = /night|overnight|6\s*(?::00)?\s*pm/i.test(pairM[1]) ? 'Nighttime' : 'Daytime';
            endSlot = /night|overnight/i.test(pairM[2]) ? 'Nighttime' : 'Daytime';
        } else if (/\b(?:night(?:time)?|overnight|evening|gabii|gabi)\b/i.test(text)) {
            startSlot = 'Nighttime';
            endSlot = 'Nighttime';
        } else if (/\b(?:day(?:time)?|morning|afternoon|buntag|hapon|adlaw|araw)\b/i.test(text)) {
            startSlot = 'Daytime';
            endSlot = 'Daytime';
        }

        if (!startSlot) {
            startSlot = null;
            endSlot = null;
        }

        const toIso = (d) => {
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${y}-${m}-${day}`;
        };

        const curYear = referenceDate.getFullYear();
        let startDate = null;
        let endDate = null;

        // Relative dates
        if (/\b(?:today|tonight|karon|ron|dha\s+ron|diha\s+ron|ngayong\s+araw|karong\s+adlawa|karong\s+gabii|unyang\s+gabii|ngayon)\b/i.test(text)) {
            const d = new Date(referenceDate);
            startDate = toIso(d);
            endDate = startDate;
        } else if (/\b(?:tomorrow|ugma|bukas)\b/i.test(text)) {
            const d = new Date(referenceDate);
            d.setDate(d.getDate() + 1);
            startDate = toIso(d);
            endDate = startDate;
        } else if (/\b(?:day\s+after\s+tomorrow|sunod\s+ugma|samakalawa)\b/i.test(text)) {
            const d = new Date(referenceDate);
            d.setDate(d.getDate() + 2);
            startDate = toIso(d);
            endDate = startDate;
        }

        // Days of week
        const daysOfWeek = {
            sunday: 0, sun: 0,
            monday: 1, mon: 1,
            tuesday: 2, tue: 2, tues: 2,
            wednesday: 3, wed: 3,
            thursday: 4, thu: 4, thur: 4, thurs: 4,
            friday: 5, fri: 5,
            saturday: 6, sat: 6
        };

        if (!startDate) {
            const dowMatch = text.match(/\b(?:this|next|coming)?\s*(sunday|monday|tuesday|wednesday|thursday|friday|saturday|sun|mon|tue|tues|wed|thu|thur|thurs|fri|sat)\b/i);
            if (dowMatch) {
                const targetDay = daysOfWeek[dowMatch[1].toLowerCase()];
                if (targetDay !== undefined) {
                    const currentDay = referenceDate.getDay();
                    let diff = targetDay - currentDay;
                    if (diff <= 0) diff += 7;
                    if (/next\s+/i.test(text) && diff < 7) diff += 7;
                    const d = new Date(referenceDate);
                    d.setDate(d.getDate() + diff);
                    startDate = toIso(d);
                    endDate = startDate;
                }
            }
        }

        // Month parsing
        const monthMap = {
            january: 1, jan: 1,
            february: 2, feb: 2,
            march: 3, mar: 3,
            april: 4, apr: 4,
            may: 5,
            june: 6, jun: 6,
            july: 7, jul: 7,
            august: 8, aug: 8,
            september: 9, sep: 9, sept: 9,
            october: 10, oct: 10,
            november: 11, nov: 11,
            december: 12, dec: 12
        };

        // Range like: "Nov 25 to Nov 27", "Dec 17 morning to Dec 20", "Nov25 to 27", "Nov 25 - 28", "December 1 to 5", "Nov 25 to Dec 2"
        if (!startDate) {
            const rangeRegex = /\b(jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?)\.?\s*(\d{1,2})(?:st|nd|rd|th)?(?:\s*,\s*(\d{4}))?(?:\s+(?:morning|afternoon|evening|night(?:time)?|day(?:time)?|overnight|check[\s-]*in|at|\d{1,2}(?::\d{2})?\s*(?:am|pm)))*\s*(?:to|until|through|-|–|hangtod|hanggang)\s*(?:(jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?)\.?\s*)?(\d{1,2})(?:st|nd|rd|th)?(?:\s*,\s*(\d{4}))?\b/i;
            const rMatch = text.match(rangeRegex);
            if (rMatch) {
                const m1 = monthMap[rMatch[1].toLowerCase()];
                const d1 = parseInt(rMatch[2], 10);
                const y1 = rMatch[3] ? parseInt(rMatch[3], 10) : curYear;

                const m2 = rMatch[4] ? monthMap[rMatch[4].toLowerCase()] : m1;
                const d2 = parseInt(rMatch[5], 10);
                const y2 = rMatch[6] ? parseInt(rMatch[6], 10) : y1;

                startDate = `${y1}-${String(m1).padStart(2, '0')}-${String(d1).padStart(2, '0')}`;
                endDate = `${y2}-${String(m2).padStart(2, '0')}-${String(d2).padStart(2, '0')}`;
            }
        }

        // Single month day: "Nov 25", "Nov25", "November 25, 2026", "25 Nov"
        if (!startDate) {
            const singleRegex = /\b(jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?)\.?\s*(\d{1,2})(?:st|nd|rd|th)?(?:\s*,\s*(\d{4}))?\b/i;
            const sMatch = text.match(singleRegex);
            if (sMatch) {
                const m = monthMap[sMatch[1].toLowerCase()];
                const d = parseInt(sMatch[2], 10);
                let y = sMatch[3] ? parseInt(sMatch[3], 10) : curYear;
                const candidate = new Date(y, m - 1, d);
                if (candidate < referenceDate && (referenceDate - candidate) > (30 * 86400000)) {
                    y += 1;
                }
                startDate = `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                endDate = startDate;
            }
        }

        // Format like: "25 Nov", "25th of November"
        if (!startDate) {
            const reverseMatch = /\b(\d{1,2})(?:st|nd|rd|th)?\s+(?:of\s+)?(jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?)\.?(?:\s*,\s*(\d{4}))?\b/i;
            const revMatch = text.match(reverseMatch);
            if (revMatch) {
                const d = parseInt(revMatch[1], 10);
                const m = monthMap[revMatch[2].toLowerCase()];
                const y = revMatch[3] ? parseInt(revMatch[3], 10) : curYear;
                startDate = `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                endDate = startDate;
            }
        }

        // ISO format: "2026-11-25"
        if (!startDate) {
            const isoMatch = text.match(/\b(\d{4})-(\d{1,2})-(\d{1,2})\b/);
            if (isoMatch) {
                startDate = `${isoMatch[1]}-${String(isoMatch[2]).padStart(2, '0')}-${String(isoMatch[3]).padStart(2, '0')}`;
                endDate = startDate;
            }
        }

        // Slash format: "11/25/2026", "11/25"
        if (!startDate) {
            const slashMatch = text.match(/\b(\d{1,2})\/(\d{1,2})(?:\/(\d{2,4}))?\b/);
            if (slashMatch) {
                const m = parseInt(slashMatch[1], 10);
                const d = parseInt(slashMatch[2], 10);
                let y = slashMatch[3] ? parseInt(slashMatch[3], 10) : curYear;
                if (y < 100) y += 2000;
                if (m >= 1 && m <= 12 && d >= 1 && d <= 31) {
                    startDate = `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                    endDate = startDate;
                }
            }
        }

        if (!startDate) return null;

        if (!endDate || endDate < startDate) {
            endDate = startDate;
        }

        const isMultiDay = startDate !== endDate;
        if (isMultiDay && isWholeDay) {
            endSlot = 'Nighttime';
        }

        return {
            startDate,
            endDate,
            startSlot,
            endSlot,
            isWholeDay,
            isMultiDay,
            success: true
        };
    };

    // ─────────────────────────────────────────────────────────────
    // Conversational Word & Phrase Validator (Checks Bisaya, Tagalog, English)
    // ─────────────────────────────────────────────────────────────
    const isConversationalWordOrPhrase = (text) => {
        if (!text || typeof text !== 'string') return true;
        const clean = text.trim();
        if (!clean) return true;
        // Punctuation indicating a conversational sentence or statement
        if (/[\?!;:\/\\=\+\*~<>\d_]/.test(clean)) return true;

        const nonNameWords = new Set([
            // Bisaya conversational particles, pronouns, time words, questions, verbs
            'ganina', 'karong', 'karon', 'gabii', 'buntag', 'hapon', 'ugma', 'gahapon', 'adlaw',
            'naunsa', 'unsa', 'ngano', 'kanus-a', 'kanusa', 'asa', 'pila', 'tagpila', 'kinsa', 'unsaon',
            'oi', 'oy', 'ay', 'ka', 'ko', 'mi', 'kami', 'mo', 'kamo', 'sila', 'nako', 'nimo', 'niya',
            'nato', 'ninyo', 'nila', 'man', 'ba', 'diay', 'gani', 'bitaw', 'lagi', 'pod', 'pud',
            'pa', 'na', 'sa', 'ug', 'og', 'ang', 'mga', 'sauna', 'unya', 'puhon', 'adto', 'anhi',
            'ari', 'dili', 'di', 'wala', 'wa', 'naa', 'may', 'ambot', 'libog', 'naglibog', 'sulti',
            'ingon', 'buhat', 'tan-aw', 'kita', 'sab', 'sad', 'kaayo', 'gamay', 'daghan', 'dako',
            'nindot', 'bata', 'bayad', 'kwarta', 'sakay', 'kaon', 'inum', 'tulog', 'lakaw', 'abot',
            'hulat', 'kadali', 'yawa', 'atay', 'buang', 'kol', 'boss', 'bai', 'bay', 'pre', 'dong',
            'day', 'te', 'kuya', 'ate', 'palihug', 'salamat', 'pasayloa', 'tabang', 'kaha', 'siguro',
            'puy-anan', 'suba', 'sapa', 'init', 'tugnaw', 'ulan', 'uwan',

            // Tagalog conversational particles, pronouns, time words, questions, verbs
            'kanina', 'ngayon', 'mamaya', 'bukas', 'kahapon', 'ano', 'bakit', 'kailan', 'saan',
            'paano', 'magkano', 'sino', 'nasaan', 'ako', 'ikaw', 'ka', 'kami', 'tayo', 'kayo',
            'sila', 'ko', 'mo', 'niya', 'namin', 'natin', 'ninyo', 'nila', 'din', 'rin', 'daw',
            'raw', 'nga', 'pala', 'naman', 'ba', 'po', 'opo', 'ho', 'oho', 'lang', 'lamang',
            'pa', 'na', 'at', 'ang', 'mga', 'ay', 'sa', 'hindi', 'di', 'wala', 'meron', 'may',
            'ayaw', 'gusto', 'ewan', 'sabi', 'punta', 'gawin', 'tingin', 'kuha', 'bayad', 'pera',
            'hintay', 'sandali', 'tulong', 'bata', 'matanda', 'malaki', 'maliit', 'maganda', 'masaya',
            'mainit', 'malamig', 'sulit', 'pagkain', 'sakyan', 'bawat',

            // English conversational particles, pronouns, time words, questions, verbs
            'what', 'why', 'how', 'when', 'where', 'who', 'which', 'is', 'are', 'was', 'were',
            'am', 'be', 'been', 'being', 'have', 'has', 'had', 'do', 'does', 'did', 'can',
            'could', 'would', 'should', 'shall', 'might', 'must', 'earlier',
            'tonight', 'today', 'tomorrow', 'yesterday', 'now', 'later', 'happened', 'happen',
            'you', 'your', 'yours', 'me', 'my', 'mine', 'we', 'our', 'ours', 'us', 'they',
            'their', 'theirs', 'them', 'he', 'him', 'his', 'she', 'her', 'hers', 'it', 'its',
            'this', 'that', 'these', 'those', 'there', 'here', 'some', 'any', 'all', 'both',
            'each', 'every', 'other', 'another', 'such', 'no', 'nor', 'not', 'only', 'own',
            'same', 'so', 'than', 'too', 'very', 'just', 'wait', 'moment', 'hello', 'hi',
            'hey', 'thanks', 'thank', 'please', 'sorry', 'welcome', 'good', 'bad', 'nice',
            'okay', 'ok', 'yes', 'sure', 'yep', 'yeah', 'book', 'booking', 'reserve',
            'reservation', 'cancel', 'change', 'reschedule', 'view', 'show', 'price', 'cost',
            'rate', 'amenity', 'payag', 'cottage', 'ahouse', 'house', 'function', 'hall',
            'room', 'slot', 'day', 'night', 'daytime', 'nighttime', 'pax', 'guest', 'guests',
            'person', 'persons', 'people', 'again', 'already', 'still', 'stop', 'clean', 'clear',
            'confirm', 'proceed', 'downpayment', 'payment', 'balance', 'total', 'heads', 'adult',
            'child', 'children', 'pool', 'swimming', 'gate', 'schedule', 'fee', 'fees'
        ]);

        const tokens = clean.toLowerCase().replace(/[^a-z\s]/g, ' ').split(/\s+/).filter(Boolean);
        if (tokens.length === 0) return true;
        return tokens.some(t => nonNameWords.has(t));
    };

    // ─────────────────────────────────────────────────────────────
    // Conversational Guest Info Parser (NLP)
    // ─────────────────────────────────────────────────────────────
    const isValidPersonName = (candidate) => {
        if (!candidate || typeof candidate !== 'string') return false;
        const cand = candidate.trim();
        if (cand.length < 2 || cand.length > 50) return false;
        // Strictly forbid digits and symbols (only letters, spaces, hyphens, apostrophes, periods)
        if (/[0-9]/.test(cand) || /[^\p{L}\s.'-]/u.test(cand)) return false;
        if (isConversationalWordOrPhrase(cand)) return false;

        const words = cand.split(/\s+/).filter(Boolean);
        if (words.length < 1 || words.length > 4) return false;

        const jokeOrDummyWords = new Set([
            'asdf', 'asda', 'asd', 'qwer', 'qwert', 'qwerty', 'zxcv', 'zxcvb', 'zxcvbn',
            'hjkl', 'uiop', 'fghj', 'jkl', 'haha', 'hehe', 'hihi', 'hoho', 'lolo', 'meme',
            'troll', 'joke', 'fake', 'dummy', 'test', 'testing', 'sample', 'none', 'null',
            'anon', 'anonymous', 'nobody', 'someone', 'wala', 'secret', 'sikreto', 'ewan',
            'ambot', 'basta', 'pogi', 'ganda', 'gwapo', 'gwapa', 'boang', 'buang', 'yawa',
            'gago', 'tanga', 'bobo', 'ulol', 'puta', 'shit', 'fuck', 'bitch', 'admin',
            'guest', 'user', 'customer', 'client', 'name', 'fullname', 'unknown', 'na'
        ]);
        const mashPatterns = /(?:asdf|sdfg|dfgh|fghj|ghjk|hjkl|qwer|wert|erty|rtyu|tyui|yuio|uiop|zxcv|xcvb|cvbn|vbnm|fdsa|lkjh|rewq|poiu|mnbv|asda|sdfs|fghf|zxcz|qweq)/i;
        const badConsonantBigrams = /(?:fh|hs|fs|dg|sd|bf|cg|df|fg|gj|hk|jk|kl|kp|kz|mj|mk|mx|pq|px|qd|qf|qg|qh|qj|qk|ql|qm|qn|qp|qr|qs|qt|qv|qw|qx|qy|qz|sx|sz|vb|vc|vd|vf|vg|vh|vj|vk|vl|vm|vn|vp|vq|vr|vs|vt|vw|vx|vy|vz|wb|wc|wd|wf|wg|wj|wk|wm|wp|wq|wv|wx|wz|xb|xc|xd|xf|xg|xh|xj|xk|xl|xm|xn|xp|xq|xr|xs|xt|xv|xw|xz|zb|zc|zd|zf|zg|zh|zj|zk|zl|zm|zn|zp|zq|zr|zs|zt|zv|zw|zx)/ig;

        for (const w of words) {
            const lettersOnly = w.toLowerCase().replace(/[^\p{L}]/gu, '');
            const len = lettersOnly.length;
            if (len === 1) {
                if (/^[a-z]\.$/i.test(w)) continue;
                return false;
            }
            if (jokeOrDummyWords.has(lettersOnly)) return false;
            if (/([a-z])\1{2,}/.test(lettersOnly)) return false;
            if (len >= 3 && !/[aeiouy]/.test(lettersOnly)) return false;
            if (/[^aeiouy]{5,}/.test(lettersOnly)) return false;
            if (len >= 5 && /([a-z]{2,3})\1{1,}[a-z]{0,2}$/.test(lettersOnly)) return false;
            if (len >= 4 && mashPatterns.test(lettersOnly)) return false;
            const badMatches = lettersOnly.match(badConsonantBigrams);
            if (len >= 6 && badMatches && badMatches.length >= 2) return false;
            if (len >= 5 && /(?:fh|hs|fs|dg|sd|vj|zx|qx|xz|jk|kl|kj)/i.test(lettersOnly)) return false;
        }
        return true;
    };

    const isRealPhilippinePhone = (phone) => {
        if (!phone || typeof phone !== 'string') return false;
        const clean = phone.replace(/\D/g, '');
        if (!/^09\d{9}$/.test(clean)) return false;
        // Reject all-same trailing digits (e.g. 09000000000, 09111111111)
        if (/^09(\d)\1{8}$/.test(clean)) return false;
        // Reject common dummy/placeholder sequences
        const dummyPhones = new Set([
            '09123456789', '09123456780', '09987654321', '09876543210',
            '09012345678', '09123123123', '09998887777', '09112223333'
        ]);
        return !dummyPhones.has(clean);
    };

    const isRealEmailAddress = (email) => {
        if (!email || typeof email !== 'string') return false;
        const trimmed = email.trim().toLowerCase();
        if (!/^[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}$/.test(trimmed)) return false;
        const [localPart, domain] = trimmed.split('@');
        const dummyDomains = new Set([
            'example.com', 'example.org', 'example.net', 'test.com', 'fake.com',
            'sample.com', 'domain.com', 'email.com', 'mailinator.com', 'tempmail.com',
            '10minutemail.com', 'yopmail.com', 'guerrillamail.com', 'asdf.com',
            'none.com', 'xyz.com', 'invalid.com'
        ]);
        const dummyLocals = new Set(['test', 'fake', 'sample', 'dummy', 'asdf', 'none', 'example', 'na']);
        if (dummyDomains.has(domain) || dummyLocals.has(localPart)) return false;
        return true;
    };

    const parseGuestInfoFromText = (text) => {
        if (!text || typeof text !== 'string') return null;

        // Mobile: Strictly 11 digits starting with 09 (e.g. 09171234567 or 0917 123 4567)
        const phoneMatch = text.match(/\b(09\d{2}[\s\-]?\d{3}[\s\-]?\d{4}|09\d{9})\b/);
        let phone = null;
        if (phoneMatch) {
            const clean = phoneMatch[1].replace(/[\s\-]/g, '');
            if (isRealPhilippinePhone(clean)) {
                phone = clean;
            }
        }

        // Email
        const emailMatch = text.match(/\b[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}\b/);
        const rawEmail = emailMatch ? emailMatch[0].trim() : null;
        const email = (rawEmail && isRealEmailAddress(rawEmail)) ? rawEmail : null;

        // Headcount
        let count = null;
        const paxMatch = text.match(/\b(?:it'?s|its|we\s*are|kami|mi|kaming|just|only|around)?\s*(\d{1,3})\s*(?:guests?|pax|people|persons|heads|ka\s*tawo|tao)\b/i)
            || text.match(/\b(?:we\s*are|it'?s|its|kami\s*kay|kaming)\s*(\d{1,3})\b/i);
        if (paxMatch) {
            count = parseInt(paxMatch[1], 10);
        } else if ((bookingDraft.step === 'guest_info' || (bookingDraft.amenities && bookingDraft.amenities.length > 0)) && bookingDraft.guest?.email && !emailMatch && !bookingDraft.guest?.guests_count) {
            let candidateText = text;
            if (phoneMatch) candidateText = candidateText.replace(phoneMatch[0], '');
            if (emailMatch) candidateText = candidateText.replace(emailMatch[0], '');
            const numMatch = candidateText.match(/\b(\d{1,3})\b/);
            if (numMatch) {
                const n = parseInt(numMatch[1], 10);
                if (n >= 1 && n <= 200) count = n;
            } else if (/\b(?:just\s+me|solo|ako\s*lang|only\s+me|just\s+1|1\s+person|1\s+pax)\b/i.test(candidateText)) {
                count = 1;
            } else {
                const wordNumberMap = {
                    'isa': 1, 'usa': 1, 'solo': 1,
                    'duha': 2, 'dalawa': 2,
                    'tulo': 3, 'tatlo': 3,
                    'upat': 4, 'apat': 4,
                    'lima': 5,
                    'unom': 6, 'anim': 6,
                    'pito': 7,
                    'walo': 8,
                    'siyam': 9,
                    'napulo': 10, 'sampu': 10
                };
                const wm = candidateText.match(/\b(isa|usa|duha|dalawa|tulo|tatlo|upat|apat|lima|unom|anim|pito|walo|siyam|napulo|sampu)\b/i);
                if (wm && wordNumberMap[wm[1].toLowerCase()]) {
                    count = wordNumberMap[wm[1].toLowerCase()];
                }
            }
        }

        // Name extraction (Strictly only when asked or explicitly introduced, never from random words or phrases)
        let name = null;
        const trimmed = text.replace(/^(?:it'?s|its|i'?m|im|i\s+am)\s+/i, '').trim();

        // 1. Explicit introduction or name-change/correction pattern
        const explicitNameMatch = text.match(/(?:(?:change|update|edit|correct|recorrect|fix|replace)\s+(?:my\s+)?name\s+(?:to|into|as)|my\s+name\s+is(?:\s+actually)?|actually,?\s+(?:my\s+name\s+is|i'?m|i\s+am)|name\s*(?:is|:)|call\s+me)\s+([^\n\r,;?!]{2,50})/i)
            || text.match(/(?:ako\s*(?:po)?\s*(?:diay)?\s+si)\s+([^\n\r,;?!]{2,50})/i)
            || text.match(/(?:ngalan\s*nako\s*(?:kay|si)|akong\s*ngalan\s*(?:kay|si))\s+([^\n\r,;?!]{2,50})/i)
            || text.match(/(?:pangalan\s*ko\s*(?:ay|si)|ang\s*pangalan\s*ko\s*(?:ay|si))\s+([^\n\r,;?!]{2,50})/i);

        if (explicitNameMatch) {
            let cand = explicitNameMatch[1].trim();
            cand = cand.split(/(?:\b(?:and|ug|at|my|number|phone|email)\b)/i)[0].trim();
            if (isValidPersonName(cand)) {
                const words = cand.split(/\s+/).filter(Boolean);
                name = words.map(w => w.charAt(0).toUpperCase() + w.slice(1).toLowerCase()).join(' ');
            }
        } else if (bookingDraft.step === 'guest_info' && bookingDraft.guest_field === 'name' && (!bookingDraft.guest || !bookingDraft.guest.name) && !phone && !email) {
            // 2. Only if the assistant actively asked for the Full Name
            const words = trimmed.split(/\s+/).filter(Boolean);
            const hasAmenity = /\b(?:payag|cottage|ahouse|house|function|hall)\b/i.test(trimmed);
            const hasDate = /\b(?:today|tomorrow|tonight|ugma|bukas|karon|nov|dec|jan|feb)\b/i.test(trimmed);
            const isCancelOrStop = /\b(?:stop|cancel|clean|clear|reset|wait|no)\b/i.test(trimmed);

            if (!hasAmenity && !hasDate && !isCancelOrStop && isValidPersonName(trimmed)) {
                name = words.map(w => w.charAt(0).toUpperCase() + w.slice(1).toLowerCase()).join(' ');
            }
        }

        if (!phone && !email && !name && !count) return null;

        return {
            name,
            phone,
            email,
            count
        };
    };

    // ─────────────────────────────────────────────────────────────
    // Conversational Booking Start (Purely Chat-Driven, No Popups)
    // ─────────────────────────────────────────────────────────────
    const startBookingMode = (prefilledDate = null) => {
        stopPaymentPolling();
        isPaymentConfirmed = false;
        bookingSuccessCardRendered = false;
        isCheckingPayment = false;

        bookingDraft.active = true;
        if (!bookingDraft.step) bookingDraft.step = 'date_slot';

        if (prefilledDate && prefilledDate.startDate) {
            bookingDraft.startDate = prefilledDate.startDate;
            bookingDraft.endDate = prefilledDate.endDate || prefilledDate.startDate;
            bookingDraft.startSlot = prefilledDate.startSlot || 'Daytime';
            bookingDraft.endSlot = prefilledDate.endSlot || prefilledDate.startSlot || 'Daytime';
            bookingDraft.slot = bookingDraft.startSlot;
            bookingDraft.step = 'amenity';
            saveBookingDraft();

            const schedText = `${formatDateReadable(bookingDraft.startDate)} (${bookingDraft.startSlot})`;
            sendMessagePayloadToBot(`I would like to book for ${schedText}.`);
            return;
        }

        saveBookingDraft();
        sendMessagePayloadToBot("I would like to book via chat.");
    };

    const askBookingConfirmation = () => {
        startBookingMode();
    };

    // Step 1: Create Date & Slot In-Chat Card (Compact trigger for Date Modal)
    const createDateSlotCard = () => {
        const card = document.createElement('div');
        card.className = 'chatbot-booking-card';

        const renderCardContent = () => {
            const hasDate = Boolean(bookingDraft.startDate);
            const accepted = hasAcceptedTerms();
            const startFmt = formatDateReadable(bookingDraft.startDate || getOffsetDateString(1));
            const endFmt = formatDateReadable(bookingDraft.endDate || bookingDraft.startDate || getOffsetDateString(1));
            const startSlot = bookingDraft.startSlot || 'Daytime';
            const endSlot = bookingDraft.endSlot || startSlot;

            const isSameDay = (bookingDraft.startDate || getOffsetDateString(1)) === (bookingDraft.endDate || bookingDraft.startDate || getOffsetDateString(1));
            const scheduleDesc = isSameDay
                ? `${startFmt} (${startSlot}${startSlot !== endSlot ? ' → ' + endSlot : ''})`
                : `${startFmt} [${startSlot}] → ${endFmt} [${endSlot}]`;

            card.innerHTML = `
                <div class="chatbot-card-header">
                    <span><i class="bi bi-calendar-event text-emerald-600 me-1.5"></i> 1. Schedule (${hasDate ? 'Selected' : 'Pick Dates'})</span>
                    <span class="text-xs text-emerald-600 font-bold">Multi-stay Ready</span>
                </div>

                <div class="chatbot-duration-banner">
                    <span id="cbInChatDurationBannerText"><i class="bi bi-calendar-range me-1.5 text-emerald-700"></i> ${scheduleDesc}</span>
                    <span class="chatbot-badge chatbot-badge--avail">Live Rates</span>
                </div>

                <p style="font-size:0.72rem;color:#4b5563;margin:0.25rem 0 0.45rem;line-height:1.4;">
                    ${accepted
                    ? (hasDate ? 'Schedule is saved. Click below to adjust dates/sessions or proceed to choose amenities.' : 'Open our schedule chooser dialog to pick check-in & check-out dates and daytime/nighttime sessions.')
                    : 'Please review and agree to our Terms & Conditions to proceed with picking dates & sessions.'}
                </p>

                <div style="display:flex;gap:0.35rem;flex-wrap:wrap;">
                    <button type="button" class="chatbot-action-btn chatbot-action-btn--primary" id="cbOpenDateModalBtn" style="flex:1;">
                        ${!accepted ? '<i class="bi bi-file-earmark-text me-1.5"></i> Review Terms &amp; Pick Dates' : (hasDate ? '<i class="bi bi-pencil-square me-1.5"></i> Modify Schedule' : '<i class="bi bi-calendar2-range me-1.5"></i> Select Dates &amp; Sessions')}
                    </button>
                    ${accepted ? `
                    <button type="button" class="chatbot-action-btn chatbot-action-btn--secondary" id="cbRevisitTermsBtn" title="Review Park Policies & Terms" style="padding:0.4rem 0.6rem;">
                        <i class="bi bi-file-text"></i>
                    </button>
                    ` : ''}
                </div>

                ${accepted && hasDate ? `
                <button type="button" class="chatbot-action-btn chatbot-action-btn--secondary" id="cbInChatProceedDateBtn" style="margin-top:0.35rem;">
                    Check Available Amenities <i class="bi bi-arrow-right ms-1"></i>
                </button>
                ` : ''}
            `;

            card.querySelector('#cbOpenDateModalBtn')?.addEventListener('click', () => {
                if (!hasAcceptedTerms()) {
                    openTermsModal();
                } else {
                    openDateModal();
                }
            });

            card.querySelector('#cbRevisitTermsBtn')?.addEventListener('click', () => {
                openTermsModal();
            });

            card.querySelector('#cbInChatProceedDateBtn')?.addEventListener('click', () => {
                const sDate = bookingDraft.startDate || getOffsetDateString(1);
                const eDate = bookingDraft.endDate || sDate;
                const sSlot = bookingDraft.startSlot || 'Daytime';
                const eSlot = bookingDraft.endSlot || sSlot;
                onDateSlotConfirmed(sDate, eDate, sSlot, eSlot);
            });
        };

        renderCardContent();
        return card;
    };

    // Step 1 Modal: Open Date & Session Range Choosing Modal (Image 2 Calendar Picker Style)
    const openDateModal = () => {
        if (!chatbotDateModal || !cbDateModalBody || !cbDateModalFooter) return;

        const todayStr = getOffsetDateString(0);
        let selectedStartDate = bookingDraft.startDate || todayStr;
        if (selectedStartDate < todayStr) selectedStartDate = todayStr;
        let selectedEndDate = bookingDraft.endDate || selectedStartDate;
        if (selectedEndDate < todayStr) selectedEndDate = selectedStartDate;
        let selectedStartSlot = bookingDraft.startSlot || 'Daytime';
        let selectedEndSlot = bookingDraft.endSlot || 'Daytime';

        let selectingEnd = false;
        let hoverDate = null;

        // Start calendar view on month of selectedStartDate
        const startParts = selectedStartDate.split('-').map(Number);
        let currentYear = startParts[0] || new Date().getFullYear();
        let currentMonth = startParts[1] || (new Date().getMonth() + 1);

        // Update header current date pill
        const curDatePill = document.getElementById('cbCalModalCurrent');
        if (curDatePill) {
            curDatePill.textContent = 'Current: ' + formatDateReadable(todayStr);
        }

        // Close button in header
        const closeBtn = document.getElementById('cbDateModalClose');
        closeBtn?.replaceWith(closeBtn.cloneNode(true));
        document.getElementById('cbDateModalClose')?.addEventListener('click', closeDateModal);

        // Helper to compute actual checkout date string (Overnight ends next morning)
        const getActualCheckoutDateStr = (dateStr, slot) => {
            if (slot === 'Nighttime') {
                const parts = dateStr.split('-').map(Number);
                const d = new Date(parts[0], parts[1] - 1, parts[2]);
                d.setDate(d.getDate() + 1);
                const y = d.getFullYear();
                const m = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                return `${y}-${m}-${day}`;
            }
            return dateStr;
        };

        // Render modal structure
        cbDateModalBody.innerHTML = `
            <!-- Check-in & Check-out Summary Bar (Top) -->
            <div class="chatbot-date-summary-card">
                <div class="chatbot-summary-boxes">
                    <!-- Check-In Box -->
                    <div class="chatbot-summary-box chatbot-summary-box--in">
                        <div class="chatbot-summary-box__badge chatbot-summary-box__badge--in">IN</div>
                        <div class="chatbot-summary-box__content">
                            <div class="chatbot-summary-box__label">Check-In Session</div>
                            <div class="chatbot-summary-box__val" id="cbTopCheckInText">—</div>
                        </div>
                    </div>

                    <!-- Check-Out Box -->
                    <div class="chatbot-summary-box chatbot-summary-box--out">
                        <div class="chatbot-summary-box__badge chatbot-summary-box__badge--out">
                            <i class="bi bi-box-arrow-right"></i>
                        </div>
                        <div class="chatbot-summary-box__content">
                            <div class="chatbot-summary-box__label">Check-Out Date &amp; Time</div>
                            <div class="chatbot-summary-box__val" id="cbTopCheckoutFullText">—</div>
                        </div>
                    </div>
                </div>

                <!-- Session Pickers -->
                <div class="chatbot-sessions-bar">
                    <div id="cbStartSlotCol">
                        <span class="chatbot-sessions-col__label">Check-In Session:</span>
                        <div class="chatbot-sessions-col__btns chatbot-sessions-col__btns--start" id="cbStartSlotGroup">
                            <button type="button" class="session-pill-btn" data-slot-type="start" data-slot-val="Daytime">
                                <i class="bi bi-sun-fill text-amber-500"></i>
                                <span>Daytime (6 AM)</span>
                            </button>
                            <button type="button" class="session-pill-btn" data-slot-type="start" data-slot-val="Nighttime">
                                <i class="bi bi-moon-stars-fill text-indigo-400"></i>
                                <span>Overnight (6 PM)</span>
                            </button>
                            <button type="button" class="session-pill-btn session-pill-btn--wholeday" data-slot-type="start" data-slot-val="WholeDay" id="cbWholeDayBtn">
                                <span class="session-wholeday-icons">
                                    <i class="bi bi-brightness-high-fill text-amber-500"></i>
                                    <i class="bi bi-moon-stars-fill text-indigo-400"></i>
                                </span>
                                <span>Whole Day (24 hrs)</span>
                                <span class="session-wholeday-badge">24h</span>
                            </button>
                        </div>
                    </div>
                    <div id="cbEndSlotCol">
                        <span class="chatbot-sessions-col__label">Check-Out Session: <span id="cbCheckoutDisabledBadge" class="text-[0.62rem] text-slate-400 font-normal italic ms-1">(Auto for 1 day)</span></span>
                        <div class="chatbot-sessions-col__btns" id="cbEndSlotGroup">
                            <button type="button" class="session-pill-btn" data-slot-type="end" data-slot-val="Daytime">
                                <i class="bi bi-sun-fill text-amber-500"></i>
                                <span>Daytime (6 PM)</span>
                            </button>
                            <button type="button" class="session-pill-btn" data-slot-type="end" data-slot-val="Nighttime">
                                <i class="bi bi-moon-stars-fill text-indigo-400"></i>
                                <span>Overnight (6 AM)</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Calendar Component (Image 2 style) -->
            <div class="edit-calendar">
                <div class="edit-calendar__head">
                    <button type="button" class="edit-calendar__nav" id="cbCalPrev" aria-label="Previous month">&lsaquo;</button>
                    <div class="edit-calendar__title-wrap">
                        <div class="edit-calendar__title" id="cbCalTitle">&mdash;</div>
                        <select class="edit-calendar__year" id="cbCalYear" aria-label="Select year"></select>
                    </div>
                    <button type="button" class="edit-calendar__nav" id="cbCalNext" aria-label="Next month">&rsaquo;</button>
                </div>

                <div class="edit-calendar__weekdays">
                    <span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span>
                </div>

                <div class="edit-calendar__grid" id="cbCalGrid"></div>

                <div class="edit-calendar__legend">
                    <div style="display:flex;align-items:center;gap:0.75rem;">
                        <span><span class="edit-calendar__legend-dot edit-calendar__legend-dot--selected"></span> Selected Range</span>
                        <span><span class="edit-calendar__legend-dot edit-calendar__legend-dot--unavailable"></span> Unavailable / Past</span>
                    </div>
                    <span id="cbCalStepHelp" class="edit-calendar__step-help">Click date to set check-in</span>
                </div>
            </div>
        `;

        // Render modal footer
        cbDateModalFooter.innerHTML = `
            <div class="chatbot-date-modal-footer">
                <div class="chatbot-date-footer-summary">
                    <div class="chatbot-date-footer-summary__out" id="cbCalCheckoutDateText">—</div>
                    <div class="chatbot-date-footer-summary__in" id="cbCalSummaryScheduleText">Check-In: —</div>
                    <div class="chatbot-date-footer-summary__badge" id="cbCalStayBadge">Daytime Stay</div>
                    <div class="chatbot-date-footer-weather" id="cbCalWeatherPreview" style="display:none;"></div>
                </div>
                <div style="display:flex;align-items:center;gap:0.5rem;flex-shrink:0;">
                    <button type="button" class="chatbot-action-btn chatbot-action-btn--secondary" id="cbCalCancelBtn" style="padding:0.5rem 0.85rem;font-size:0.8rem;">
                        Cancel
                    </button>
                    <button type="button" class="chatbot-action-btn chatbot-action-btn--primary" id="cbCalApplyBtn" style="padding:0.5rem 1.15rem;font-size:0.8rem;">
                        Confirm Dates &amp; Choose Amenities &rarr;
                    </button>
                </div>
            </div>
        `;

        // Elements
        const topCheckInText = cbDateModalBody.querySelector('#cbTopCheckInText');
        const topCheckoutFullText = cbDateModalBody.querySelector('#cbTopCheckoutFullText');
        const calTitle = cbDateModalBody.querySelector('#cbCalTitle');
        const calYear = cbDateModalBody.querySelector('#cbCalYear');
        const calPrev = cbDateModalBody.querySelector('#cbCalPrev');
        const calNext = cbDateModalBody.querySelector('#cbCalNext');
        const calGrid = cbDateModalBody.querySelector('#cbCalGrid');
        const calStepHelp = cbDateModalBody.querySelector('#cbCalStepHelp');
        const footerCheckoutText = cbDateModalFooter.querySelector('#cbCalCheckoutDateText');
        const footerScheduleText = cbDateModalFooter.querySelector('#cbCalSummaryScheduleText');
        const footerStayBadge = cbDateModalFooter.querySelector('#cbCalStayBadge');
        const cancelBtn = cbDateModalFooter.querySelector('#cbCalCancelBtn');
        const applyBtn = cbDateModalFooter.querySelector('#cbCalApplyBtn');
        const slotButtons = cbDateModalBody.querySelectorAll('.session-pill-btn');
        const startSlotGroup = cbDateModalBody.querySelector('#cbStartSlotGroup');
        const endSlotCol = cbDateModalBody.querySelector('#cbEndSlotCol');
        const wholeDayBtn = cbDateModalBody.querySelector('#cbWholeDayBtn');
        const checkoutDisabledBadge = cbDateModalBody.querySelector('#cbCheckoutDisabledBadge');

        cancelBtn?.addEventListener('click', closeDateModal);

        // Populate Year select (current year to +5 years)
        const baseYear = new Date().getFullYear();
        if (calYear) {
            calYear.innerHTML = '';
            for (let y = baseYear; y <= baseYear + 5; y++) {
                const opt = document.createElement('option');
                opt.value = y;
                opt.textContent = y;
                if (y === currentYear) opt.selected = true;
                calYear.appendChild(opt);
            }
            calYear.addEventListener('change', () => {
                currentYear = parseInt(calYear.value, 10);
                renderCalendar();
            });
        }

        // Navigation handlers
        calPrev?.addEventListener('click', () => {
            currentMonth--;
            if (currentMonth < 1) {
                currentMonth = 12;
                currentYear--;
            }
            if (calYear) calYear.value = currentYear;
            renderCalendar();
        });

        calNext?.addEventListener('click', () => {
            currentMonth++;
            if (currentMonth > 12) {
                currentMonth = 1;
                currentYear++;
            }
            if (calYear) calYear.value = currentYear;
            renderCalendar();
        });

        // Session button click handlers
        slotButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                const slotType = btn.dataset.slotType;
                const slotVal = btn.dataset.slotVal;
                const isSingleDay = selectedStartDate === selectedEndDate;

                if (slotType === 'start') {
                    selectedStartSlot = slotVal;
                    if (isSingleDay) {
                        if (slotVal === 'Daytime') selectedEndSlot = 'Daytime';
                        else if (slotVal === 'Nighttime') selectedEndSlot = 'Nighttime';
                        else if (slotVal === 'WholeDay') selectedEndSlot = 'Nighttime';
                    }
                } else {
                    if (isSingleDay) return; // Checkout session disabled for 1 day
                    selectedEndSlot = slotVal;
                }
                updateSummaryAndControls();
            });
        });

        // Live weather forecast preview fetcher for the selected check-in date
        let weatherAbortController = null;
        const fetchDateWeather = async (targetDate) => {
            const weatherContainer = cbDateModalFooter.querySelector('#cbCalWeatherPreview');
            if (!weatherContainer) return;
            if (!targetDate) {
                weatherContainer.style.display = 'none';
                weatherContainer.innerHTML = '';
                return;
            }

            if (weatherAbortController) {
                weatherAbortController.abort();
            }
            weatherAbortController = new AbortController();

            // Display loading indicator
            weatherContainer.style.display = 'flex';
            weatherContainer.innerHTML = `
                <div class="chatbot-weather-pill chatbot-weather-pill--loading">
                    <i class="bi bi-cloud-sun text-emerald-600 me-1 animate-pulse"></i> Checking forecast…
                </div>
            `;

            try {
                const res = await fetch(`/reservation/weather-preview?date=${encodeURIComponent(targetDate)}`, {
                    signal: weatherAbortController.signal,
                    headers: { 'Accept': 'application/json' }
                });

                if (!res.ok) {
                    weatherContainer.style.display = 'none';
                    weatherContainer.innerHTML = '';
                    return;
                }

                const data = await res.json();
                if (data && data.available) {
                    const iconHtml = data.icon
                        ? `<img src="${data.icon}" alt="${data.condition || 'Weather'}" class="chatbot-weather-pill__icon" />`
                        : '<i class="bi bi-cloud-sun text-emerald-600"></i>';

                    const tempStr = (data.max_temp_c !== null && data.min_temp_c !== null)
                        ? `${Math.round(data.max_temp_c)}° / ${Math.round(data.min_temp_c)}°C`
                        : (data.temp_c !== null ? `${Math.round(data.temp_c)}°C` : '');

                    const rainStr = (data.chance_of_rain !== null && data.chance_of_rain !== undefined)
                        ? `<span class="chatbot-weather-pill__rain"><i class="bi bi-cloud-rain me-1"></i>${data.chance_of_rain}% rain</span>`
                        : '';

                    weatherContainer.innerHTML = `
                        <div class="chatbot-weather-pill" title="Live weather forecast for ${formatDateReadable(targetDate)}">
                            ${iconHtml}
                            <div class="chatbot-weather-pill__details">
                                <span class="chatbot-weather-pill__cond">${data.condition || 'Forecast Available'}</span>
                                ${tempStr ? `<span class="chatbot-weather-pill__temp">${tempStr}</span>` : ''}
                                ${rainStr}
                            </div>
                        </div>
                    `;
                    weatherContainer.style.display = 'flex';
                } else {
                    weatherContainer.innerHTML = `
                        <div class="chatbot-weather-pill chatbot-weather-pill--info" title="${data?.message || 'Weather forecast is available for up to 3 days ahead.'}">
                            <i class="bi bi-info-circle me-1"></i> Forecast available up to 3 days ahead
                        </div>
                    `;
                    weatherContainer.style.display = 'flex';
                }
            } catch (err) {
                if (err.name !== 'AbortError') {
                    weatherContainer.style.display = 'none';
                    weatherContainer.innerHTML = '';
                }
            }
        };

        // Update top summary cards, session pills, and footer details
        const updateSummaryAndControls = () => {
            const isSingleDay = selectedStartDate === selectedEndDate;

            if (isSingleDay) {
                // Show Whole Day button and expand button group
                if (wholeDayBtn) wholeDayBtn.style.display = '';
                startSlotGroup?.classList.add('is-single-day');

                // Disable Checkout Session buttons
                endSlotCol?.classList.add('chatbot-sessions-col--disabled');
                if (checkoutDisabledBadge) checkoutDisabledBadge.style.display = '';

                // For 1 day, checkout session is auto-governed by check-in
                if (selectedStartSlot === 'Daytime') {
                    selectedEndSlot = 'Daytime';
                } else if (selectedStartSlot === 'Nighttime') {
                    selectedEndSlot = 'Nighttime';
                } else if (selectedStartSlot === 'WholeDay') {
                    selectedEndSlot = 'Nighttime';
                }
            } else {
                // Multi-day stay: hide Whole Day button and revert if it was selected
                if (wholeDayBtn) wholeDayBtn.style.display = 'none';
                startSlotGroup?.classList.remove('is-single-day');

                if (selectedStartSlot === 'WholeDay') {
                    selectedStartSlot = 'Daytime';
                }

                // Activate Checkout Session
                endSlotCol?.classList.remove('chatbot-sessions-col--disabled');
                if (checkoutDisabledBadge) checkoutDisabledBadge.style.display = 'none';
            }

            // Compute checkout date string
            let actualCheckoutDate = selectedEndDate;
            let inTimeStr = '';
            let outTimeStr = '';

            if (selectedStartSlot === 'WholeDay') {
                inTimeStr = 'Whole Day 24 hrs (6:00 AM)';
                actualCheckoutDate = getActualCheckoutDateStr(selectedStartDate, 'Nighttime');
                outTimeStr = '6:00 AM (Next Day · 24 hrs)';
            } else if (selectedStartSlot === 'Nighttime' && isSingleDay) {
                inTimeStr = 'Overnight (6:00 PM)';
                actualCheckoutDate = getActualCheckoutDateStr(selectedStartDate, 'Nighttime');
                outTimeStr = '6:00 AM (Overnight)';
            } else if (selectedStartSlot === 'Daytime' && isSingleDay) {
                inTimeStr = 'Daytime (6:00 AM)';
                actualCheckoutDate = selectedStartDate;
                outTimeStr = '6:00 PM (Daytime)';
            } else {
                // Multi-day
                inTimeStr = selectedStartSlot === 'Daytime' ? 'Daytime (6:00 AM)' : 'Overnight (6:00 PM)';
                actualCheckoutDate = getActualCheckoutDateStr(selectedEndDate, selectedEndSlot);
                outTimeStr = selectedEndSlot === 'Daytime' ? '6:00 PM (Daytime)' : '6:00 AM (Overnight)';
            }

            if (topCheckInText) {
                topCheckInText.textContent = `${formatDateReadable(selectedStartDate)} · ${inTimeStr}`;
            }
            if (topCheckoutFullText) {
                topCheckoutFullText.textContent = `${formatDateReadable(actualCheckoutDate)} · ${outTimeStr}`;
            }

            // Sync session button active states
            slotButtons.forEach(b => {
                const type = b.dataset.slotType;
                const val = b.dataset.slotVal;
                if (type === 'start') {
                    b.classList.toggle('is-selected', val === selectedStartSlot);
                } else if (type === 'end') {
                    b.classList.toggle('is-selected', val === selectedEndSlot);
                }
            });

            // Footer texts
            if (footerCheckoutText) {
                footerCheckoutText.textContent = `${formatDateReadable(actualCheckoutDate)} · ${outTimeStr}`;
            }
            if (footerScheduleText) {
                const startLabel = selectedStartSlot === 'WholeDay' ? 'Whole Day 24 hrs' : selectedStartSlot;
                footerScheduleText.textContent = `Check-In: ${formatDateReadable(selectedStartDate)} (${startLabel})`;
            }

            if (footerStayBadge) {
                if (selectedStartSlot === 'WholeDay') {
                    footerStayBadge.textContent = 'Whole Day Stay · 24 Hours (Day & Night)';
                } else if (isSingleDay) {
                    footerStayBadge.textContent = `Single Session Stay · 1 ${selectedStartSlot}`;
                } else {
                    const sD = new Date(selectedStartDate);
                    const eD = new Date(selectedEndDate);
                    const diffDays = Math.max(1, Math.round((eD - sD) / (1000 * 60 * 60 * 24)));
                    footerStayBadge.textContent = `${diffDays} Night${diffDays > 1 ? 's' : ''} Stay (${diffDays + 1} Days)`;
                }
            }

            // Step help text
            if (calStepHelp) {
                if (selectingEnd) {
                    calStepHelp.textContent = 'Click check-out date (or click same date for 1 day)';
                } else {
                    calStepHelp.textContent = 'Dates selected! Click any date to change check-in.';
                }
            }

            // Live weather preview on bottom-left of date picker modal
            fetchDateWeather(selectedStartDate);
        };

        // Render monthly calendar grid
        const renderCalendar = () => {
            if (!calGrid || !calTitle) return;

            const daysInMonth = new Date(currentYear, currentMonth, 0).getDate();
            const leading = new Date(currentYear, currentMonth - 1, 1).getDay();
            const monthName = new Date(currentYear, currentMonth - 1, 1).toLocaleDateString('en-US', { month: 'long' });

            calTitle.textContent = monthName;

            // Nav button states
            const now = new Date();
            const thisYear = now.getFullYear();
            const thisMonth = now.getMonth() + 1;
            if (calPrev) {
                calPrev.disabled = (currentYear === thisYear && currentMonth <= thisMonth);
            }
            if (calNext) {
                calNext.disabled = (currentYear >= thisYear + 5 && currentMonth >= 12);
            }

            calGrid.innerHTML = '';

            // Leading empty days
            for (let i = 0; i < leading; i++) {
                const empty = document.createElement('div');
                empty.className = 'edit-calendar__day edit-calendar__day--empty';
                calGrid.appendChild(empty);
            }

            // Month days
            for (let d = 1; d <= daysInMonth; d++) {
                const iso = `${currentYear}-${String(currentMonth).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                const isPast = iso < todayStr;

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'edit-calendar__day';
                btn.textContent = d;
                btn.dataset.date = iso;

                if (isPast) {
                    btn.classList.add('is-disabled');
                    btn.disabled = true;
                    btn.title = 'Past date';
                    btn.setAttribute('aria-label', `${iso} unavailable`);
                } else {
                    btn.classList.add('is-available');
                    btn.setAttribute('aria-label', `${iso} available`);

                    const isStart = iso === selectedStartDate;
                    const isEnd = iso === selectedEndDate;
                    const isInRange = selectedStartDate && selectedEndDate && iso > selectedStartDate && iso < selectedEndDate;
                    const isHoverRange = selectingEnd && hoverDate && selectedStartDate && iso > selectedStartDate && iso <= hoverDate;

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

                    // Hover preview
                    btn.addEventListener('mouseenter', () => {
                        if (selectingEnd && selectedStartDate && iso >= selectedStartDate) {
                            hoverDate = iso;
                            calGrid.querySelectorAll('.edit-calendar__day[data-date]').forEach(dayBtn => {
                                const dt = dayBtn.dataset.date;
                                if (!dt) return;
                                const inHov = dt > selectedStartDate && dt <= iso;
                                dayBtn.classList.toggle('is-range-hover', inHov);
                            });
                        }
                    });

                    // Click handler
                    btn.addEventListener('click', () => {
                        if (!selectingEnd) {
                            // Step 1: Select check-in date
                            selectedStartDate = iso;
                            selectedEndDate = iso;
                            selectingEnd = true;
                            hoverDate = null;
                        } else {
                            // Step 2: Select check-out date
                            if (iso < selectedStartDate) {
                                selectedStartDate = iso;
                                selectedEndDate = iso;
                                selectingEnd = true;
                                hoverDate = null;
                            } else {
                                selectedEndDate = iso;
                                selectingEnd = false;
                                hoverDate = null;
                            }
                        }
                        updateSummaryAndControls();
                        renderCalendar();
                    });
                }

                calGrid.appendChild(btn);
            }
        };

        calGrid?.addEventListener('mouseleave', () => {
            hoverDate = null;
            calGrid.querySelectorAll('.edit-calendar__day').forEach(b => b.classList.remove('is-range-hover'));
        });

        // Apply schedule
        applyBtn?.addEventListener('click', () => {
            if (!selectedStartDate) {
                alert('Please select a check-in date.');
                return;
            }
            if (!selectedEndDate) selectedEndDate = selectedStartDate;
            if (selectedEndDate < selectedStartDate) {
                selectedEndDate = selectedStartDate;
            }

            const isSingleDay = selectedStartDate === selectedEndDate;
            let confirmedStartSlot = selectedStartSlot;
            let confirmedEndSlot = selectedEndSlot;

            if (isSingleDay) {
                if (selectedStartSlot === 'WholeDay') {
                    confirmedStartSlot = 'Daytime';
                    confirmedEndSlot = 'Nighttime';
                } else {
                    confirmedStartSlot = selectedStartSlot;
                    confirmedEndSlot = selectedStartSlot;
                }
            }

            closeDateModal();
            onDateSlotConfirmed(selectedStartDate, selectedEndDate, confirmedStartSlot, confirmedEndSlot);
        });

        // Initialize view
        updateSummaryAndControls();
        renderCalendar();
        chatbotDateModal.hidden = false;
        chatbotDateModal.classList.remove('hidden');
    };

    const closeDateModal = () => {
        if (chatbotDateModal) {
            chatbotDateModal.hidden = true;
            chatbotDateModal.classList.add('hidden');
        }
    };

    // Date & Slot Confirmed -> Advance to Step 2 (Amenity)
    const onDateSlotConfirmed = async (startDate, endDate, startSlot, endSlot) => {
        bookingDraft.active = true;
        bookingDraft.startDate = startDate;
        bookingDraft.endDate = endDate || startDate;
        bookingDraft.startSlot = startSlot;
        bookingDraft.endSlot = endSlot;
        bookingDraft.slot = startSlot;
        bookingDraft.step = 'amenity';
        saveBookingDraft();

        if (chatbotDateModal && !chatbotDateModal.hidden) {
            closeDateModal();
        }

        if (!hasAcceptedTerms()) {
            openTermsModal(
                () => { },
                () => {
                    clearBookingDraft();
                    addMessage("No problem! Your booking draft was cleared. You can review and agree to our Terms & Conditions anytime when you're ready to book.", true);
                }
            );
        }

        const startFmt = formatDateReadable(startDate);
        const endFmt = formatDateReadable(endDate);
        let scheduleDesc = '';
        if (startDate === endDate) {
            if (startSlot === 'Daytime' && endSlot === 'Nighttime') {
                scheduleDesc = `${startFmt} [Whole Day 24 hrs]`;
            } else {
                scheduleDesc = `${startFmt} [${startSlot}]`;
            }
        } else {
            scheduleDesc = `${startFmt} [${startSlot}] to ${endFmt} [${endSlot}]`;
        }

        // Prefetch amenities silently in background
        try {
            const res = await fetch(`/guest-chatbot/booking/amenities?start_date=${startDate}&end_date=${endDate || startDate}&start_slot=${startSlot}&end_slot=${endSlot}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (res.ok && data.success && Array.isArray(data.amenities)) {
                cachedAmenities = data.amenities;
                cachedAmenitiesMeta = data;
                bookingDraft.dayCount = data.day_count || 1;
                bookingDraft.nightCount = data.night_count || 0;
                bookingDraft.daysSpan = data.days_span || 1;
                saveBookingDraft();
            }
        } catch (err) { }

        const userMsg = `I want to book for ${scheduleDesc}.`;
        addMessage(userMsg, false);
        sendMessagePayloadToBot(userMsg);
    };

    // Step 2: Create Amenity Selection In-Chat Card (Compact trigger for modal)
    const createAmenitySelectionCard = (amenities, metaData) => {
        const card = document.createElement('div');
        card.className = 'chatbot-booking-card';

        const availableCount = amenities.filter(a => a.is_available).length;
        const totalCount = amenities.length;
        const staySummary = `${metaData.day_count} Day · ${metaData.night_count} Night`;

        const renderCardContent = () => {
            const list = (bookingDraft.amenities && bookingDraft.amenities.length > 0)
                ? bookingDraft.amenities
                : (bookingDraft.amenity ? [bookingDraft.amenity] : []);

            const count = list.length;
            const subtotal = list.reduce((sum, a) => sum + Number(a.price), 0);

            let chosenHtml = '';
            if (count > 0) {
                chosenHtml = `
                    <div style="font-size:0.72rem;color:#065f46;font-weight:700;margin:0.35rem 0 0.2rem;display:flex;align-items:center;gap:0.3rem;">
                        <i class="bi bi-check-circle-fill text-emerald-600"></i>
                        <span>Selected Amenities (${count}):</span>
                    </div>
                    <div class="chatbot-cart-chips" style="margin-bottom:0.45rem;">
                        ${list.map(a => `<span class="chatbot-cart-chip">${escapeHtml(a.name)} · ₱${Number(a.price).toFixed(2)}</span>`).join('')}
                    </div>
                `;
            } else {
                chosenHtml = `
                    <p style="font-size:0.72rem;color:#6b7280;margin:0.35rem 0;">
                        No amenities chosen yet. Open our visual chooser dialog to see photos, rates, and pick multiple amenities comfortably.
                    </p>
                `;
            }

            card.innerHTML = `
                <div class="chatbot-card-header">
                    <span><i class="bi bi-houses text-emerald-600 me-1.5"></i> 2. Choose Amenities (${staySummary})</span>
                    <span class="text-xs font-semibold text-emerald-600">${availableCount} Available</span>
                </div>
                ${chosenHtml}
                <button type="button" class="chatbot-action-btn chatbot-action-btn--primary" id="cbOpenModalBtn">
                    ${count > 0 ? `<i class="bi bi-pencil-square me-1"></i> Modify Amenities (${count} Selected)` : '<i class="bi bi-houses me-1"></i> Open Amenity Chooser Modal'}
                </button>
                ${count > 0 ? `
                <button type="button" class="chatbot-action-btn chatbot-action-btn--secondary" id="cbContinueWithPicksBtn" style="margin-top:0.3rem;">
                    Continue with ${count} Amenit${count > 1 ? 'ies' : 'y'} (₱${subtotal.toFixed(2)}) <i class="bi bi-arrow-right ms-1"></i>
                </button>
                ` : ''}
            `;

            card.querySelector('#cbOpenModalBtn')?.addEventListener('click', () => {
                openAmenityModal(amenities, metaData);
            });

            card.querySelector('#cbContinueWithPicksBtn')?.addEventListener('click', () => {
                onAmenitiesConfirmed(list);
            });
        };

        renderCardContent();
        return card;
    };

    let cachedAmenities = null;
    let cachedAmenitiesMeta = null;

    const triggerAmenitySelection = async () => {
        if (!bookingDraft.startDate) {
            openDateModal();
            return;
        }
        if (cachedAmenities && cachedAmenities.length > 0 && cachedAmenitiesMeta) {
            openAmenityModal(cachedAmenities, cachedAmenitiesMeta);
            return;
        }
        showTyping();
        try {
            const startSlot = bookingDraft.startSlot || bookingDraft.slot || 'Daytime';
            const endSlot = bookingDraft.endSlot || bookingDraft.slot || 'Daytime';
            const res = await fetch(`/guest-chatbot/booking/amenities?start_date=${bookingDraft.startDate}&end_date=${bookingDraft.endDate || bookingDraft.startDate}&start_slot=${startSlot}&end_slot=${endSlot}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            hideTyping();
            if (res.ok && data.success && Array.isArray(data.amenities)) {
                cachedAmenities = data.amenities;
                cachedAmenitiesMeta = data;
                openAmenityModal(cachedAmenities, cachedAmenitiesMeta);
            }
        } catch (e) {
            hideTyping();
        }
    };

    // Open Amenity Choosing Modal (Full Viewport Dialog)
    // Open Amenity Choosing Modal (Full Viewport Dialog)
    const openAmenityModal = (amenities, metaData) => {
        if (!chatbotAmenityModal || !cbAmenityModalBody || !cbAmenityModalFooter) return;
        cachedAmenities = amenities;
        cachedAmenitiesMeta = metaData;

        // Display ONLY available amenities on this schedule!
        const availableAmenities = (amenities || []).filter(a => Boolean(a.is_available));

        const startFmt = formatDateReadable(metaData.start_date || bookingDraft.startDate);
        const endFmt = formatDateReadable(metaData.end_date || bookingDraft.endDate || metaData.start_date);
        const startSlot = metaData.start_slot || bookingDraft.startSlot || 'Daytime';
        const endSlot = metaData.end_slot || bookingDraft.endSlot || startSlot;
        const staySummary = `${metaData.day_count} Day · ${metaData.night_count} Night`;

        if (chatbotAmenityModalSubtitle) {
            chatbotAmenityModalSubtitle.textContent = `Available for ${startFmt} [${startSlot}] → ${endFmt} [${endSlot}] (${staySummary})`;
        }

        const categoryCounts = new Map();
        availableAmenities.forEach((a) => {
            const cat = (a.category || 'Other').trim();
            categoryCounts.set(cat, (categoryCounts.get(cat) || 0) + 1);
        });

        const standardOrder = ['Cottage', 'Payag', 'A-House', 'Function Hall'];
        const orderedCategories = [
            ...standardOrder.filter(cat => categoryCounts.has(cat)),
            ...[...categoryCounts.keys()].filter(cat => !standardOrder.includes(cat)).sort((a, b) => a.localeCompare(b))
        ];

        const getCategoryTabMeta = (category) => {
            switch (category) {
                case 'Cottage': return { label: 'Cottages', icon: 'bi-house' };
                case 'Payag': return { label: 'Payags', icon: 'bi-tree' };
                case 'A-House': return { label: 'A-Houses', icon: 'bi-house-door' };
                case 'Function Hall': return { label: 'Function Halls', icon: 'bi-building' };
                default: return { label: category, icon: 'bi-tag' };
            }
        };

        const getCategoryIconHtml = (category) => {
            switch (category) {
                case 'Payag': return '<i class="bi bi-tree text-emerald-600"></i>';
                case 'A-House': return '<i class="bi bi-house-door text-teal-600"></i>';
                case 'Function Hall': return '<i class="bi bi-building text-indigo-600"></i>';
                case 'Cottage': return '<i class="bi bi-house text-emerald-700"></i>';
                default: return '<i class="bi bi-tag text-emerald-600"></i>';
            }
        };

        const dynamicTabsHtml = orderedCategories.map((cat) => {
            const count = categoryCounts.get(cat) || 0;
            const meta = getCategoryTabMeta(cat);
            return `
                <button type="button" class="chatbot-tab-btn" data-cat="${escapeHtml(cat)}">
                    <i class="bi ${meta.icon} me-1"></i> ${escapeHtml(meta.label)} <span class="chatbot-tab-count">${count}</span>
                </button>`;
        }).join('');

        cbAmenityModalBody.innerHTML = `
            <!-- Category Filter Tabs -->
            <div class="chatbot-category-tabs" id="cbModalCategoryTabs">
                <button type="button" class="chatbot-tab-btn is-active" data-cat="all">
                    <i class="bi bi-grid-fill me-1"></i> All Available <span class="chatbot-tab-count">${availableAmenities.length}</span>
                </button>
                ${dynamicTabsHtml}
            </div>

            <!-- Responsive Amenities Grid -->
            <div class="chatbot-amenity-modal-grid" id="cbModalGrid"></div>
        `;

        cbAmenityModalFooter.innerHTML = `
            <div style="display:flex;align-items:center;justify-content:space-between;width:100%;gap:1rem;flex-wrap:wrap;">
                <div style="font-size:0.8rem;color:#047857;display:flex;align-items:center;gap:0.4rem;">
                    <i class="bi bi-info-circle-fill text-emerald-600"></i>
                    <span>Browse our available amenities above, then tell Bren in the chat which one you would like to reserve!</span>
                </div>
                <button type="button" class="chatbot-action-btn chatbot-action-btn--secondary" id="cbModalCancelBtn" style="padding:0.45rem 1.25rem;width:auto;">
                    <i class="bi bi-x-circle me-1"></i> Close &amp; Back to Chat
                </button>
            </div>
        `;

        const gridContainer = cbAmenityModalBody.querySelector('#cbModalGrid');
        const cancelBtn = cbAmenityModalFooter.querySelector('#cbModalCancelBtn');
        const tabsContainer = cbAmenityModalBody.querySelector('#cbModalCategoryTabs');
        const tabBtns = cbAmenityModalBody.querySelectorAll('#cbModalCategoryTabs .chatbot-tab-btn');

        if (tabsContainer) {
            tabsContainer.addEventListener('wheel', (e) => {
                if (tabsContainer.scrollWidth > tabsContainer.clientWidth && Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                    e.preventDefault();
                    tabsContainer.scrollLeft += e.deltaY;
                }
            }, { passive: false });
        }

        let currentCat = 'all';

        const renderGrid = (activeCat = 'all') => {
            gridContainer.innerHTML = '';
            const filtered = activeCat === 'all'
                ? availableAmenities
                : availableAmenities.filter(a => a.category === activeCat);

            if (filtered.length === 0) {
                gridContainer.innerHTML = `
                    <div style="font-size:0.85rem;color:#6b7280;text-align:center;padding:2.5rem 1rem;grid-column:1/-1;">
                        <i class="bi bi-calendar-x text-2xl text-emerald-600 mb-1.5 block"></i>
                        <strong>No available amenities found in this category for this schedule.</strong>
                    </div>
                `;
                return;
            }

            filtered.forEach(am => {
                const item = document.createElement('div');
                item.className = 'chatbot-amenity-item chatbot-amenity-item--display';
                item.style.cursor = 'pointer';
                item.style.transition = 'border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease';
                item.setAttribute('role', 'button');
                item.setAttribute('tabindex', '0');
                item.setAttribute('title', 'Click to view details & photos');
                item.dataset.amenityId = String(am.id);

                const badgeHtml = '<span class="chatbot-badge chatbot-badge--avail"><i class="bi bi-check-circle-fill me-1"></i> Available</span>';

                const thumbHtml = am.image
                    ? `<img src="${escapeHtml(am.image)}" alt="${escapeHtml(am.name)}" loading="lazy">`
                    : `<div class="chatbot-amenity-thumb-placeholder">${getCategoryIconHtml(am.category)}</div>`;

                const inclusions = [];
                inclusions.push(`<span class="chatbot-feature-pill"><i class="bi bi-people me-1"></i> ${am.minimum_capacity || 1}–${am.maximum_capacity || 10} pax</span>`);
                if (am.is_aircon) inclusions.push('<span class="chatbot-feature-pill"><i class="bi bi-snow me-1"></i> Aircon</span>');
                if (am.free_entrance) inclusions.push('<span class="chatbot-feature-pill"><i class="bi bi-ticket-perforated me-1"></i> Free Entrance</span>');
                if (am.free_pool) inclusions.push('<span class="chatbot-feature-pill"><i class="bi bi-water me-1"></i> Free Pool</span>');

                item.innerHTML = `
                    <div class="chatbot-amenity-thumb">${thumbHtml}</div>
                    <div class="chatbot-amenity-item__info">
                        <div class="chatbot-amenity-item__name">
                            <span>${escapeHtml(am.name)}</span>
                            ${badgeHtml}
                        </div>
                        <div class="chatbot-amenity-item__meta">
                            <span class="chatbot-amenity-item__price">₱${Number(am.price).toFixed(2)}</span>
                            <span class="chatbot-amenity-item__subprice">(${staySummary})</span>
                        </div>
                        <div class="chatbot-amenity-features">
                            ${inclusions.join('')}
                        </div>
                        ${am.description ? `<p style="font-size:0.72rem;color:#64748b;margin:0.25rem 0 0;line-height:1.25;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">${escapeHtml(am.description)}</p>` : ''}
                    </div>
                `;

                item.addEventListener('click', () => openAmenityDetailModal(am));
                item.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        openAmenityDetailModal(am);
                    }
                });

                gridContainer.appendChild(item);
            });
        };

        const openAmenityDetailModal = (am) => {
            const existing = document.getElementById('cbAmenityDetailModal');
            if (existing) existing.remove();

            const imgs = Array.isArray(am.images) && am.images.length > 0
                ? am.images
                : (am.image ? [am.image] : []);

            const dayRate = Number(am.daytime_price || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const nightRate = Number(am.nighttime_price || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const stayRate = Number(am.price || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const extraHead = Number(am.additional_per_head || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            const detailInclusions = [];
            detailInclusions.push(`<span class="chatbot-feature-pill"><i class="bi bi-people me-1"></i> ${am.minimum_capacity || 1}–${am.maximum_capacity || 10} pax</span>`);
            if (am.is_aircon) detailInclusions.push('<span class="chatbot-feature-pill"><i class="bi bi-snow me-1"></i> Aircon</span>');
            if (am.free_entrance) detailInclusions.push('<span class="chatbot-feature-pill"><i class="bi bi-ticket-perforated me-1"></i> Free Entrance</span>');
            if (am.free_pool) detailInclusions.push('<span class="chatbot-feature-pill"><i class="bi bi-water me-1"></i> Free Pool</span>');

            const modalEl = document.createElement('div');
            modalEl.id = 'cbAmenityDetailModal';
            modalEl.style.cssText = 'position:fixed;inset:0;z-index:100050;background:rgba(15,23,42,0.6);backdrop-filter:blur(3px);display:flex;align-items:center;justify-content:center;padding:1rem;';

            modalEl.innerHTML = `
                <div style="background:#ffffff;border-radius:1rem;max-width:620px;width:100%;max-height:90vh;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 24px 48px rgba(0,0,0,0.22);border:1px solid #d1fae5;">
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:0.9rem 1.25rem;border-bottom:1px solid #e5e7eb;background:#f8fafc;">
                        <div style="display:flex;align-items:center;gap:0.6rem;flex-wrap:wrap;">
                            <h3 style="margin:0;font-size:1.05rem;font-weight:700;color:#0d2c1d;">${escapeHtml(am.name)}</h3>
                            <span class="chatbot-badge chatbot-badge--avail"><i class="bi bi-check-circle-fill me-1"></i> Available</span>
                        </div>
                        <button type="button" id="cbDetailCloseBtn" aria-label="Close" style="background:none;border:none;font-size:1.25rem;color:#64748b;cursor:pointer;line-height:1;padding:0.2rem 0.4rem;">&times;</button>
                    </div>
                    <div style="padding:1.15rem 1.25rem;overflow-y:auto;display:flex;flex-direction:column;gap:0.95rem;">
                        ${imgs.length > 0
                            ? `<div>
                                   <div style="width:100%;height:260px;border-radius:0.75rem;overflow:hidden;border:1px solid #d1fae5;background:#f1f5f9;">
                                       <img id="cbDetailMainImg" src="${escapeHtml(imgs[0])}" alt="${escapeHtml(am.name)}" style="width:100%;height:100%;object-fit:cover;display:block;">
                                   </div>
                                   ${imgs.length > 1 ? `
                                   <div style="display:flex;gap:0.45rem;overflow-x:auto;margin-top:0.55rem;padding-bottom:0.2rem;">
                                       ${imgs.map((src, idx) => `
                                           <button type="button" class="cb-detail-thumb-btn" data-src="${escapeHtml(src)}" style="width:68px;height:52px;flex-shrink:0;border-radius:0.5rem;overflow:hidden;border:2px solid ${idx === 0 ? '#059669' : '#e2e8f0'};padding:0;cursor:pointer;background:#fff;">
                                               <img src="${escapeHtml(src)}" alt="${escapeHtml(am.name)} photo ${idx + 1}" style="width:100%;height:100%;object-fit:cover;display:block;">
                                           </button>
                                       `).join('')}
                                   </div>` : ''}
                               </div>`
                            : `<div style="width:100%;height:160px;border-radius:0.75rem;border:1px dashed #cbd5e1;display:flex;align-items:center;justify-content:center;font-size:0.85rem;color:#64748b;background:#f8fafc;">No photos uploaded yet</div>`
                        }

                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:0.55rem;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:0.75rem;padding:0.75rem 0.9rem;">
                            <div>
                                <div style="font-size:0.7rem;color:#047857;font-weight:600;text-transform:uppercase;">Selected Stay</div>
                                <div style="font-size:1.05rem;font-weight:800;color:#065f46;">₱${stayRate}</div>
                                <div style="font-size:0.68rem;color:#059669;">${escapeHtml(staySummary)}</div>
                            </div>
                            <div>
                                <div style="font-size:0.7rem;color:#047857;font-weight:600;text-transform:uppercase;">Daytime Rate</div>
                                <div style="font-size:0.95rem;font-weight:700;color:#0d2c1d;">₱${dayRate}</div>
                            </div>
                            <div>
                                <div style="font-size:0.7rem;color:#047857;font-weight:600;text-transform:uppercase;">Overnight Rate</div>
                                <div style="font-size:0.95rem;font-weight:700;color:#0d2c1d;">₱${nightRate}</div>
                            </div>
                            ${Number(am.additional_per_head || 0) > 0 ? `
                            <div>
                                <div style="font-size:0.7rem;color:#047857;font-weight:600;text-transform:uppercase;">Extra Head</div>
                                <div style="font-size:0.95rem;font-weight:700;color:#0d2c1d;">₱${extraHead}</div>
                            </div>` : ''}
                        </div>

                        <div class="chatbot-amenity-features" style="gap:0.35rem;">
                            ${detailInclusions.join('')}
                        </div>

                        <div>
                            <div style="font-size:0.78rem;font-weight:700;color:#0d2c1d;margin-bottom:0.25rem;">Description</div>
                            <p style="margin:0;font-size:0.84rem;line-height:1.5;color:#334155;">${escapeHtml(am.description || 'No description provided.')}</p>
                        </div>
                    </div>
                    <div style="padding:0.75rem 1.25rem;border-top:1px solid #e5e7eb;background:#f8fafc;display:flex;justify-content:flex-end;">
                        <button type="button" id="cbDetailBackBtn" class="chatbot-action-btn chatbot-action-btn--secondary" style="padding:0.45rem 1.1rem;width:auto;">
                            <i class="bi bi-arrow-left me-1"></i> Back to List
                        </button>
                    </div>
                </div>
            `;

            document.body.appendChild(modalEl);

            const closeDetail = () => modalEl.remove();
            modalEl.querySelector('#cbDetailCloseBtn')?.addEventListener('click', closeDetail);
            modalEl.querySelector('#cbDetailBackBtn')?.addEventListener('click', closeDetail);
            modalEl.addEventListener('click', (e) => {
                if (e.target === modalEl) closeDetail();
            });

            const mainImgEl = modalEl.querySelector('#cbDetailMainImg');
            const thumbBtns = modalEl.querySelectorAll('.cb-detail-thumb-btn');
            thumbBtns.forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (mainImgEl) mainImgEl.src = btn.getAttribute('data-src') || '';
                    thumbBtns.forEach((b) => { b.style.borderColor = '#e2e8f0'; });
                    btn.style.borderColor = '#059669';
                });
            });
        };

        tabBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                tabBtns.forEach(b => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                currentCat = btn.dataset.cat;
                renderGrid(currentCat);
            });
        });

        cancelBtn?.addEventListener('click', closeAmenityModal);

        renderGrid('all');
        chatbotAmenityModal.hidden = false;
        chatbotAmenityModal.classList.remove('hidden');
    };

    const closeAmenityModal = () => {
        if (chatbotAmenityModal) {
            chatbotAmenityModal.hidden = true;
            chatbotAmenityModal.classList.add('hidden');
        }
    };

    const closeGuestModal = () => {
        if (chatbotGuestModal) {
            chatbotGuestModal.hidden = true;
            chatbotGuestModal.classList.add('hidden');
        }
    };

    // Step 3 Modal: Open Primary Booker Information Modal (Suppressed in favor of conversational 1-by-1 in chat)
    const openGuestModal = () => {
        closeGuestModal();
        chatbotInput?.focus();
        return;
    };

    const _legacyOpenGuestModal = () => {
        if (!chatbotGuestModal || !cbGuestModalBody || !cbGuestModalFooter) return;

        // If dates or amenities are not yet selected, guide user
        if (!bookingDraft.startDate) {
            openDateModal();
            return;
        }

        const amenitiesList = bookingDraft.amenities && bookingDraft.amenities.length > 0
            ? bookingDraft.amenities
            : (bookingDraft.amenity ? [bookingDraft.amenity] : []);

        if (amenitiesList.length === 0) {
            triggerAmenitySelection();
            return;
        }

        const combinedMaxCap = amenitiesList.reduce((sum, a) => sum + (Number(a.maximum_capacity) || 10), 0) || 10;
        const totalAmount = calculateDraftTotal();
        const depositAmount = Math.max(roundToTwo(totalAmount * 0.5), totalAmount > 0 ? 20.00 : 0);

        const startFmt = formatDateReadable(bookingDraft.startDate);
        const endFmt = formatDateReadable(bookingDraft.endDate || bookingDraft.startDate);
        const scheduleStr = bookingDraft.startDate === (bookingDraft.endDate || bookingDraft.startDate)
            ? `${startFmt} [${bookingDraft.startSlot || bookingDraft.slot}]`
            : `${startFmt} [${bookingDraft.startSlot || 'Daytime'}] → ${endFmt} [${bookingDraft.endSlot || 'Daytime'}]`;

        if (chatbotGuestModalSubtitle) {
            chatbotGuestModalSubtitle.textContent = `Schedule: ${scheduleStr} · ${amenitiesList.length} Amenit${amenitiesList.length > 1 ? 'ies' : 'y'} Selected (Max ${combinedMaxCap} Pax)`;
        }

        const savedGuest = bookingDraft.guest || {};
        const initialGuestsCount = Math.min(Math.max(1, savedGuest.guests_count || 2), combinedMaxCap);

        // Render Modal Body with Tailwind classes
        cbGuestModalBody.innerHTML = `
            <!-- Booking Summary Banner -->
            <div class="rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/70 dark:bg-emerald-950/40 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-emerald-200/60 dark:border-emerald-800/40 pb-2.5">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-900/80 text-emerald-800 dark:text-emerald-200 border border-emerald-300 dark:border-emerald-700">
                            <i class="bi bi-calendar3"></i> ${escapeHtml(scheduleStr)}
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-teal-100 dark:bg-teal-900/80 text-teal-800 dark:text-teal-200 border border-teal-300 dark:border-teal-700">
                            <i class="bi bi-people-fill"></i> Up to ${combinedMaxCap} pax
                        </span>
                    </div>
                    <div class="text-right">
                        <span class="text-xs text-slate-500 dark:text-slate-400">Total:</span>
                        <strong class="text-sm font-bold text-emerald-900 dark:text-emerald-200 ml-1">₱${totalAmount.toFixed(2)}</strong>
                    </div>
                </div>

                <div>
                    <div class="text-xs font-semibold text-emerald-900 dark:text-emerald-300 mb-1.5 flex items-center gap-1.5">
                        <i class="bi bi-houses"></i> Selected Amenities (${amenitiesList.length}):
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        ${amenitiesList.map(a => `
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-medium bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-200 border border-emerald-200 dark:border-slate-700 shadow-xs">
                                <strong>${escapeHtml(a.name)}</strong>
                                <span class="text-emerald-600 dark:text-emerald-400 font-semibold">· ₱${Number(a.price).toFixed(2)}</span>
                                <span class="text-slate-400 text-[10px]">(${a.minimum_capacity || 1}–${a.maximum_capacity || 10} pax)</span>
                            </span>
                        `).join('')}
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs text-emerald-800 dark:text-emerald-300 bg-white/70 dark:bg-slate-900/60 rounded-lg px-3 py-2 border border-emerald-100 dark:border-slate-800">
                    <span class="flex items-center gap-1.5 font-medium">
                        <i class="bi bi-shield-check text-emerald-600 text-sm"></i> Required 50% Downpayment:
                    </span>
                    <strong class="text-emerald-700 dark:text-emerald-300 font-bold text-sm">₱${depositAmount.toFixed(2)}</strong>
                </div>
            </div>

            <!-- Error Notification Banner (Hidden by default) -->
            <div id="cbGuestModalError" class="hidden rounded-xl border border-rose-200 dark:border-rose-900/60 bg-rose-50 dark:bg-rose-950/40 p-3 text-xs text-rose-700 dark:text-rose-300 flex items-start gap-2">
                <i class="bi bi-exclamation-circle-fill text-rose-500 text-sm shrink-0 mt-0.5"></i>
                <div id="cbGuestModalErrorMsg" class="font-medium"></div>
            </div>

            <!-- Form Inputs -->
            <div class="space-y-3.5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5 flex items-center justify-between" for="cbGuestModalName">
                        <span class="flex items-center gap-1.5"><i class="bi bi-person text-emerald-600"></i> Full Name (Primary Booker) <span class="text-rose-500">*</span></span>
                        <span class="text-[11px] font-normal text-slate-400">Must match valid Government/Student ID</span>
                    </label>
                    <input type="text" id="cbGuestModalName" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition" placeholder="e.g. Juan Dela Cruz" value="${escapeHtml(savedGuest.name || '')}" autocomplete="name">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5" for="cbGuestModalPhone">
                            <span class="flex items-center gap-1.5"><i class="bi bi-telephone text-emerald-600"></i> Mobile Number (PH) <span class="text-rose-500">*</span></span>
                        </label>
                        <input type="tel" id="cbGuestModalPhone" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition" placeholder="0917 123 4567" value="${escapeHtml(savedGuest.phone || '')}" autocomplete="tel">
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">For gate entry check-in &amp; SMS confirmation.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5" for="cbGuestModalEmail">
                            <span class="flex items-center gap-1.5"><i class="bi bi-envelope text-emerald-600"></i> Email Address <span class="text-rose-500">*</span></span>
                        </label>
                        <input type="email" id="cbGuestModalEmail" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white text-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition" placeholder="juan@example.com" value="${escapeHtml(savedGuest.email || '')}" autocomplete="email">
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Digital reservation pass &amp; QR will be sent here.</p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5 flex items-center justify-between" for="cbGuestModalCount">
                        <span class="flex items-center gap-1.5"><i class="bi bi-people text-emerald-600"></i> Total Number of Guests <span class="text-rose-500">*</span></span>
                        <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">Max Capacity: ${combinedMaxCap} pax</span>
                    </label>
                    <div class="flex items-center gap-3">
                        <button type="button" id="cbGuestCountMinus" class="w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 flex items-center justify-center font-bold text-base transition active:scale-95 cursor-pointer">
                            <i class="bi bi-dash"></i>
                        </button>
                        <input type="number" id="cbGuestModalCount" min="1" max="${combinedMaxCap}" value="${initialGuestsCount}" class="w-24 text-center px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-bold text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500 transition">
                        <button type="button" id="cbGuestCountPlus" class="w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 flex items-center justify-center font-bold text-base transition active:scale-95 cursor-pointer">
                            <i class="bi bi-plus"></i>
                        </button>
                        <span class="text-xs text-slate-500 dark:text-slate-400">guest(s) joining the stay</span>
                    </div>
                </div>
            </div>
        `;

        // Render Modal Footer with Tailwind classes
        cbGuestModalFooter.innerHTML = `
            <div class="flex flex-col-reverse sm:flex-row items-center justify-between gap-2.5">
                <button type="button" id="cbGuestModalBackBtn" class="w-full sm:w-auto px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 hover:bg-slate-200 active:scale-95 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition cursor-pointer flex items-center justify-center gap-1.5">
                    <i class="bi bi-arrow-left"></i> Back to Amenities
                </button>
                <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                    <button type="button" id="cbGuestModalCancelBtn" class="px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="button" id="cbGuestModalSubmitBtn" class="flex-1 sm:flex-none px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white transition shadow-sm flex items-center justify-center gap-1.5 cursor-pointer">
                        Confirm &amp; Review Booking <i class="bi bi-arrow-right"></i>
                    </button>
                </div>
            </div>
        `;

        const nameInput = cbGuestModalBody.querySelector('#cbGuestModalName');
        const phoneInput = cbGuestModalBody.querySelector('#cbGuestModalPhone');
        const emailInput = cbGuestModalBody.querySelector('#cbGuestModalEmail');
        const countInput = cbGuestModalBody.querySelector('#cbGuestModalCount');
        const countMinus = cbGuestModalBody.querySelector('#cbGuestCountMinus');
        const countPlus = cbGuestModalBody.querySelector('#cbGuestCountPlus');
        const errorBox = cbGuestModalBody.querySelector('#cbGuestModalError');
        const errorMsg = cbGuestModalBody.querySelector('#cbGuestModalErrorMsg');

        const backBtn = cbGuestModalFooter.querySelector('#cbGuestModalBackBtn');
        const cancelBtn = cbGuestModalFooter.querySelector('#cbGuestModalCancelBtn');
        const submitBtn = cbGuestModalFooter.querySelector('#cbGuestModalSubmitBtn');

        const showError = (message, inputElement) => {
            if (errorMsg && errorBox) {
                errorMsg.textContent = message;
                errorBox.classList.remove('hidden');
                errorBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
            if (inputElement) {
                inputElement.focus();
                inputElement.classList.add('ring-2', 'ring-rose-500', 'border-transparent');
                setTimeout(() => {
                    inputElement.classList.remove('ring-2', 'ring-rose-500', 'border-transparent');
                }, 2500);
            }
        };

        const hideError = () => {
            if (errorBox) errorBox.classList.add('hidden');
        };

        [nameInput, phoneInput, emailInput, countInput].forEach(inp => {
            inp?.addEventListener('input', hideError);
        });

        countMinus?.addEventListener('click', () => {
            hideError();
            let val = parseInt(countInput.value || '1', 10);
            if (val > 1) countInput.value = val - 1;
        });

        countPlus?.addEventListener('click', () => {
            hideError();
            let val = parseInt(countInput.value || '1', 10);
            if (val < combinedMaxCap) countInput.value = val + 1;
        });

        backBtn?.addEventListener('click', () => {
            closeGuestModal();
            triggerAmenitySelection();
        });

        cancelBtn?.addEventListener('click', closeGuestModal);

        submitBtn?.addEventListener('click', () => {
            const name = (nameInput?.value || '').trim();
            const phone = (phoneInput?.value || '').trim();
            const email = (emailInput?.value || '').trim();
            const count = parseInt(countInput?.value || '1', 10);

            if (!name || name.length < 2 || !/^[\p{L}\s\.\-]+$/u.test(name)) {
                showError('Please enter a valid full name (letters, spaces, dots, or hyphens only).', nameInput);
                return;
            }

            const cleanPhone = phone.replace(/[\s\-\(\)\+]/g, '');
            if (!/^(?:09|639|9)\d{9}$/.test(cleanPhone)) {
                showError('Please enter a valid Philippine mobile number (e.g. 09171234567 or +63 917 123 4567).', phoneInput);
                return;
            }

            if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                showError('Please enter a valid email address for receiving your digital booking pass.', emailInput);
                return;
            }

            if (isNaN(count) || count < 1) {
                showError('Number of guests must be at least 1.', countInput);
                return;
            }

            if (count > combinedMaxCap) {
                showError(`The selected amenities can only accommodate up to ${combinedMaxCap} guests. Please adjust guest count or add more amenities.`, countInput);
                return;
            }

            const normalizedPhone = cleanPhone.startsWith('639')
                ? '0' + cleanPhone.slice(2)
                : (cleanPhone.startsWith('9') ? '0' + cleanPhone : cleanPhone);

            closeGuestModal();
            onGuestInfoSubmitted(name, normalizedPhone, email, count);
        });

        // Open modal
        chatbotGuestModal.hidden = false;
        chatbotGuestModal.classList.remove('hidden');

        // Autofocus first appropriate field
        setTimeout(() => {
            if (!nameInput?.value) {
                nameInput?.focus();
            } else if (!phoneInput?.value) {
                phoneInput?.focus();
            } else if (!emailInput?.value) {
                emailInput?.focus();
            }
        }, 100);
    };

    // Terms & Conditions Modal listeners
    cbTermsModalClose?.addEventListener('click', () => closeTermsModal(true));
    cbCancelTermsBtn?.addEventListener('click', () => closeTermsModal(true));

    cbAgreeTermsCheckbox?.addEventListener('change', () => {
        if (cbProceedTermsBtn) {
            cbProceedTermsBtn.disabled = !cbAgreeTermsCheckbox.checked;
        }
    });

    cbProceedTermsBtn?.addEventListener('click', () => {
        if (cbAgreeTermsCheckbox && !cbAgreeTermsCheckbox.checked) {
            return;
        }
        markTermsAccepted();
        const nextAction = pendingTermsAction;
        pendingTermsAction = null;
        pendingTermsCancelAction = null;
        closeTermsModal(false);
        if (typeof nextAction === 'function') {
            nextAction();
        } else {
            openDateModal();
        }
    });

    // Prevent closing Terms & Conditions by clicking outside backdrop (must agree or explicitly cancel)

    cbAmenityModalClose?.addEventListener('click', closeAmenityModal);

    chatbotAmenityModal?.addEventListener('click', (e) => {
        if (e.target === chatbotAmenityModal) closeAmenityModal();
    });

    cbDateModalClose?.addEventListener('click', closeDateModal);

    chatbotDateModal?.addEventListener('click', (e) => {
        if (e.target === chatbotDateModal) closeDateModal();
    });

    cbGuestModalClose?.addEventListener('click', closeGuestModal);

    chatbotGuestModal?.addEventListener('click', (e) => {
        if (e.target === chatbotGuestModal) closeGuestModal();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (chatbotDateModal && !chatbotDateModal.hidden) {
                closeDateModal();
            }
            if (chatbotAmenityModal && !chatbotAmenityModal.hidden) {
                closeAmenityModal();
            }
            if (chatbotGuestModal && !chatbotGuestModal.hidden) {
                closeGuestModal();
            }
        }
    });

    // Amenities Confirmed -> Advance to Step 3 (Guest Info)
    const onAmenitiesConfirmed = (selectedAmenities) => {
        if (chatbotAmenityModal && !chatbotAmenityModal.hidden) {
            closeAmenityModal();
        }
        bookingDraft.active = true;
        bookingDraft.amenities = selectedAmenities.map(am => ({
            id: String(am.id),
            name: am.name,
            category: am.category || 'Cottage',
            price: Number(am.price),
            daytime_price: Number(am.daytime_price),
            nighttime_price: Number(am.nighttime_price),
            minimum_capacity: Number(am.minimum_capacity) || 1,
            maximum_capacity: Number(am.maximum_capacity) || 10,
            is_aircon: Boolean(am.is_aircon),
            free_entrance: Boolean(am.free_entrance),
            free_pool: Boolean(am.free_pool),
            image: am.image || null,
        }));
        bookingDraft.amenity = bookingDraft.amenities[0]; // backward compatibility
        bookingDraft.step = 'guest_info';
        saveBookingDraft();

        const amNames = selectedAmenities.map(a => a.name).join(', ');
        const userMsg = `I would like to reserve ${amNames}.`;
        addMessage(userMsg, false);
        sendMessagePayloadToBot(userMsg);
    };

    // Shorthand for single selection
    const onAmenitySelected = (amenity) => {
        onAmenitiesConfirmed([amenity]);
    };

    // Attach quick amenity pick / browse chips under bot messages during Step 2
    const attachAmenityActionChips = (messageDiv, replyText) => {
        if (!messageDiv || !bookingDraft.active || bookingDraft.step !== 'amenity') return;

        const bodyDiv = messageDiv.querySelector('.chatbot-message__body');
        if (!bodyDiv) return;

        // Container for action chips
        const chipContainer = document.createElement('div');
        chipContainer.className = 'chatbot-amenity-recommend-bar mt-2 pt-2 border-t border-slate-200/80 dark:border-slate-800/80 flex flex-wrap items-center gap-1.5';

        // Extract mentioned amenities from reply text: e.g. "Cottage 1", "Payag 2", "A-House 1", "Function Hall"
        const regex = /\b(Riverside Cottage \d+|A-Frame (?:Riverside )?Cottage \d+|A-House \d+|Payag \d+|Cottage \d+|Function Hall)\b/gi;
        const matches = [...new Set((replyText.match(regex) || []).map(m => m.trim()))];

        if (matches.length > 0) {
            matches.slice(0, 3).forEach(name => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'px-2 py-1 rounded-md text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700 hover:bg-emerald-600 hover:text-white transition-all flex items-center gap-1 cursor-pointer';
                btn.innerHTML = `<i class="bi bi-plus-circle text-[10px]"></i> Select ${escapeHtml(name)}`;
                btn.addEventListener('click', async () => {
                    btn.disabled = true;
                    btn.innerHTML = `<i class="bi bi-hourglass-split"></i> Adding…`;
                    try {
                        const startSlot = bookingDraft.startSlot || bookingDraft.slot || 'Daytime';
                        const endSlot = bookingDraft.endSlot || bookingDraft.slot || 'Daytime';
                        const res = await fetch(`/guest-chatbot/booking/amenities?start_date=${bookingDraft.startDate}&end_date=${bookingDraft.endDate}&start_slot=${startSlot}&end_slot=${endSlot}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        const data = await res.json();
                        if (res.ok && data.success && Array.isArray(data.amenities)) {
                            const match = data.amenities.find(a => a.name.toLowerCase().includes(name.toLowerCase()) || name.toLowerCase().includes(a.name.toLowerCase()));
                            if (match) {
                                if (match.is_available) {
                                    const currentList = (bookingDraft.amenities && bookingDraft.amenities.length > 0) ? [...bookingDraft.amenities] : [];
                                    if (!currentList.some(a => String(a.id) === String(match.id))) {
                                        currentList.push(match);
                                    }
                                    onAmenitiesConfirmed(currentList);
                                    btn.innerHTML = `<i class="bi bi-check-lg"></i> Added!`;
                                    btn.className = 'px-2 py-1 rounded-md text-[11px] font-semibold bg-emerald-600 text-white cursor-default';
                                    return;
                                } else {
                                    alert(`${match.name} is already reserved for this schedule.`);
                                }
                            }
                        }
                    } catch (e) {
                        console.error('Error selecting amenity from chip:', e);
                    }
                    btn.disabled = false;
                    btn.innerHTML = `<i class="bi bi-plus-circle text-[10px]"></i> Select ${escapeHtml(name)}`;
                });
                chipContainer.appendChild(btn);
            });
        }

        // Always add a "Browse All Amenities" button
        const browseBtn = document.createElement('button');
        browseBtn.type = 'button';
        browseBtn.className = 'px-2 py-1 rounded-md text-[11px] font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-emerald-600 hover:text-white transition-all flex items-center gap-1 cursor-pointer';
        browseBtn.innerHTML = `<i class="bi bi-houses text-[11px]"></i> Browse Amenities (${bookingDraft.startDate || 'Calendar'})`;
        browseBtn.addEventListener('click', () => {
            triggerAmenitySelection();
        });
        chipContainer.appendChild(browseBtn);

        bodyDiv.appendChild(chipContainer);
    };

    // Step 3: Create Guest Info In-Chat Card (Compact trigger for Guest Modal)
    const createGuestInfoCard = () => {
        const card = document.createElement('div');
        card.className = 'chatbot-booking-card';

        const amenitiesList = bookingDraft.amenities && bookingDraft.amenities.length > 0
            ? bookingDraft.amenities
            : (bookingDraft.amenity ? [bookingDraft.amenity] : []);

        const combinedMaxCap = amenitiesList.reduce((sum, a) => sum + (Number(a.maximum_capacity) || 10), 0) || 10;
        const amNames = amenitiesList.map(a => a.name).join(', ') || 'Selected Amenity';
        const hasGuest = Boolean(bookingDraft.guest?.name);
        const guestName = bookingDraft.guest?.name || '';
        const guestPax = bookingDraft.guest?.guests_count || 1;

        card.innerHTML = `
            <div class="chatbot-card-header">
                <span><i class="bi bi-person-vcard text-emerald-600 me-1.5"></i> 3. Primary Booker Information</span>
                <span class="text-xs text-emerald-600 font-bold">${amenitiesList.length} Amenit${amenitiesList.length > 1 ? 'ies' : 'y'}</span>
            </div>
            <div style="font-size:0.75rem;color:#047857;margin-bottom:0.35rem;font-weight:600;">
                Selected: <strong>${escapeHtml(amNames)}</strong> (Max: ${combinedMaxCap} pax)
            </div>
            <p style="font-size:0.72rem;color:#4b5563;margin:0.2rem 0 0.45rem;line-height:1.4;">
                ${hasGuest
                ? `Saved Booker: <strong>${escapeHtml(guestName)}</strong> (${guestPax} pax). Click below to edit details or proceed.`
                : 'Please provide primary booker details to issue your digital pass, entry QR code, and confirmation.'}
            </p>
            <button type="button" class="chatbot-action-btn chatbot-action-btn--primary" id="cbOpenGuestModalBtn">
                <i class="bi bi-person-vcard me-1.5"></i> ${hasGuest ? 'Edit Booker Details (Modal)' : 'Enter Booker Information (Modal)'}
            </button>
            <div style="display:flex;gap:0.35rem;margin-top:0.35rem;">
                <button type="button" class="chatbot-action-btn chatbot-action-btn--secondary" id="cbCardBackAmenitiesBtn" style="flex:1;">
                    <i class="bi bi-houses me-1"></i> Change Amenities
                </button>
                ${hasGuest ? `
                <button type="button" class="chatbot-action-btn chatbot-action-btn--primary" id="cbCardProceedReviewBtn" style="flex:1;">
                    Review Booking <i class="bi bi-arrow-right ms-1"></i>
                </button>
                ` : ''}
            </div>
        `;

        card.querySelector('#cbOpenGuestModalBtn')?.addEventListener('click', () => {
            openGuestModal();
        });

        card.querySelector('#cbCardBackAmenitiesBtn')?.addEventListener('click', () => {
            triggerAmenitySelection();
        });

        card.querySelector('#cbCardProceedReviewBtn')?.addEventListener('click', () => {
            showBookingPicksSummary();
        });

        return card;
    };

    // Guest Info Submitted -> Advance to Step 4 (Payment Summary)
    const onGuestInfoSubmitted = (name, phone, email, count) => {
        bookingDraft.active = true;
        bookingDraft.guest = {
            name,
            phone,
            email,
            guests_count: count,
        };
        bookingDraft.step = 'payment';
        saveBookingDraft();

        const userMsg = `My booking details: Name: ${name}, Phone: ${phone}, Email: ${email}, Guests: ${count}`;
        addMessage(userMsg, false);
        sendMessagePayloadToBot(userMsg);
    };

    // Step 4 / "Show Me What Amenity I Just Availed" Summary Card
    const showBookingPicksSummary = (customTitle = null) => {
        const list = bookingDraft.amenities && bookingDraft.amenities.length > 0
            ? bookingDraft.amenities
            : (bookingDraft.amenity ? [bookingDraft.amenity] : []);

        if (!bookingDraft || list.length === 0) {
            if (bookingDraft && bookingDraft.active && bookingDraft.startDate) {
                addMessage(`You haven't selected any amenities yet! Opening our live amenity catalog for ${bookingDraft.startDate} [${bookingDraft.startSlot || 'Daytime'}] 🌿`, true);
                triggerAmenitySelection();
                return;
            }
            addMessage("You haven't selected any amenities yet! Would you like to start a booking now? Type 'book now' or click 'Book via Chat'.", true);
            return;
        }

        const title = customTitle || "Here is the record of what you availed and selected for your stay:";
        const card = createSummaryReceiptCard();
        addCustomCardMessage(title, card);
    };

    // Create Summary / Receipt Card (Supports Multi-Amenity Breakdown)
    const createSummaryReceiptCard = () => {
        const card = document.createElement('div');
        card.className = 'chatbot-booking-card';

        const amenitiesList = bookingDraft.amenities && bookingDraft.amenities.length > 0
            ? bookingDraft.amenities
            : (bookingDraft.amenity ? [bookingDraft.amenity] : []);

        const guest = bookingDraft.guest || {};
        const totalAmount = calculateDraftTotal();
        const depositAmount = Math.max(roundToTwo(totalAmount * 0.5), totalAmount > 0 ? 20.00 : 0);
        const remainingBalance = Math.max(0, roundToTwo(totalAmount - depositAmount));

        const startFmt = formatDateReadable(bookingDraft.startDate);
        const endFmt = formatDateReadable(bookingDraft.endDate || bookingDraft.startDate);
        const scheduleStr = bookingDraft.startDate === (bookingDraft.endDate || bookingDraft.startDate)
            ? `${startFmt} [${bookingDraft.startSlot || bookingDraft.slot}]`
            : `Check-in: ${startFmt} [${bookingDraft.startSlot || 'Daytime'}] → Check-out: ${endFmt} [${bookingDraft.endSlot || 'Daytime'}]`;

        const stayMeta = `${bookingDraft.daysSpan || 1} Day(s) (${bookingDraft.dayCount || 1} Day session(s), ${bookingDraft.nightCount || 0} Night session(s))`;

        const amenityItemsHtml = amenitiesList.map(am => `
            <div class="chatbot-receipt__amenity-row">
                <span><i class="bi bi-tag text-emerald-600 me-1"></i> <strong>${escapeHtml(am.name)}</strong> (${am.minimum_capacity || 1}–${am.maximum_capacity || 10} pax)</span>
                <strong>₱${Number(am.price).toFixed(2)}</strong>
            </div>
        `).join('');

        card.innerHTML = `
            <div class="chatbot-card-header">
                <span><i class="bi bi-receipt text-emerald-600 me-1.5"></i> Booking Summary &amp; Record</span>
                <span class="chatbot-badge chatbot-badge--avail">Ready to Book</span>
            </div>
            <div class="chatbot-receipt">
                <div style="font-size:0.72rem;font-weight:700;color:#065f46;margin-bottom:0.25rem;">
                    Availed Amenities (${amenitiesList.length}):
                </div>
                <div class="chatbot-receipt__amenity-list">
                    ${amenityItemsHtml}
                </div>
                <div class="chatbot-receipt__row">
                    <span><i class="bi bi-calendar3 text-emerald-700 me-1"></i> Schedule:</span>
                    <span style="text-align:right;">${scheduleStr}</span>
                </div>
                <div class="chatbot-receipt__row">
                    <span><i class="bi bi-hourglass-split text-emerald-700 me-1"></i> Duration:</span>
                    <span>${stayMeta}</span>
                </div>
                <div class="chatbot-receipt__row">
                    <span><i class="bi bi-person text-emerald-700 me-1"></i> Booker:</span>
                    <span>${escapeHtml(guest.name || 'Guest')} (${guest.guests_count || 1} pax)</span>
                </div>
                <div class="chatbot-receipt__row">
                    <span><i class="bi bi-telephone text-emerald-700 me-1"></i> Contact:</span>
                    <span>${escapeHtml(guest.phone || '')}</span>
                </div>
                <div class="chatbot-receipt__row">
                    <span><i class="bi bi-envelope text-emerald-700 me-1"></i> Email:</span>
                    <span>${escapeHtml(guest.email || '')}</span>
                </div>
                <div class="chatbot-receipt__row">
                    <span><i class="bi bi-cash-stack text-emerald-700 me-1"></i> Total Stay Amount:</span>
                    <strong style="color:#047857;">₱${totalAmount.toFixed(2)}</strong>
                </div>
                <div class="chatbot-receipt__row chatbot-receipt__row--highlight">
                    <span><i class="bi bi-credit-card-2-front text-emerald-700 me-1"></i> Required 50% Downpayment:</span>
                    <span>₱${depositAmount.toFixed(2)}</span>
                </div>
                <div class="chatbot-receipt__row">
                    <span><i class="bi bi-wallet2 text-emerald-700 me-1"></i> Balance at Entrance:</span>
                    <span>₱${remainingBalance.toFixed(2)}</span>
                </div>
                <div class="chatbot-receipt__notice">
                    <i class="bi bi-exclamation-triangle-fill text-amber-500 me-1"></i> <strong>POLICY REMINDER:</strong> The 50% downpayment is <strong>STRICTLY NON-REFUNDABLE</strong> (no refund policy), but date rescheduling can be requested with prior notice.
                </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:0.35rem;margin-top:0.65rem;">
                <button type="button" class="chatbot-action-btn chatbot-action-btn--primary" id="cbProceedPaymentBtn">
                    <i class="bi bi-credit-card me-1.5"></i> Proceed to 50% Downpayment (₱${depositAmount.toFixed(2)})
                </button>
                <div style="display:flex;gap:0.35rem;flex-wrap:wrap;">
                    <button type="button" class="chatbot-action-btn chatbot-action-btn--secondary" id="cbChangeAmenityBtn" style="flex:1;">
                        <i class="bi bi-pencil-square me-1"></i> Change Amenities
                    </button>
                    <button type="button" class="chatbot-action-btn chatbot-action-btn--secondary" id="cbEditBookerBtn" style="flex:1;">
                        <i class="bi bi-person-gear me-1"></i> Edit Booker
                    </button>
                    <button type="button" class="chatbot-action-btn chatbot-action-btn--danger" id="cbCancelBookingBtn" style="width:auto;">
                        <i class="bi bi-x-circle me-1"></i> Cancel
                    </button>
                </div>
            </div>
        `;

        const proceedBtn = card.querySelector('#cbProceedPaymentBtn');
        const changeBtn = card.querySelector('#cbChangeAmenityBtn');
        const editBookerBtn = card.querySelector('#cbEditBookerBtn');
        const cancelBtn = card.querySelector('#cbCancelBookingBtn');

        proceedBtn?.addEventListener('click', () => {
            proceedBtn.disabled = true;
            proceedBtn.textContent = 'Connecting to payment gateway…';
            initiateXenditPayment(proceedBtn);
        });

        changeBtn?.addEventListener('click', () => {
            triggerAmenitySelection();
        });

        editBookerBtn?.addEventListener('click', () => {
            bookingDraft.guest = {};
            bookingDraft.step = 'guest_info';
            saveBookingDraft();
            addMessage("Sure! Let's update your primary booker details. What is your **Full Name**?", true);
            chatbotInput?.focus();
        });

        cancelBtn?.addEventListener('click', () => {
            clearBookingDraft();
            addMessage("Booking mode cancelled. Your draft was cleared. Feel free to ask any other questions!", true);
        });

        return card;
    };

    // ─────────────────────────────────────────────────────────────
    // Xendit 50% Downpayment Integration (Multi-Amenity Array)
    // ─────────────────────────────────────────────────────────────

    // Step 5: Initiate Xendit Payment via create-intent (Supports Multi-Amenity Array)
    const initiateXenditPayment = async (actionButton) => {
        setChatInputLocked(true, 'Connecting to payment…');
        bookingDraft.step = 'payment';
        saveBookingDraft();

        const amenitiesList = bookingDraft.amenities && bookingDraft.amenities.length > 0
            ? bookingDraft.amenities
            : (bookingDraft.amenity ? [bookingDraft.amenity] : []);

        const isContinuous = (bookingDraft.startDate !== bookingDraft.endDate) || (bookingDraft.startSlot !== bookingDraft.endSlot);
        const slotType = isContinuous ? 'Continuous' : (bookingDraft.startSlot || bookingDraft.slot || 'Daytime');

        const payload = {
            booker_name: bookingDraft.guest.name,
            phone: bookingDraft.guest.phone,
            email: bookingDraft.guest.email,
            number_of_guests: bookingDraft.guest.guests_count,
            reservation_date: bookingDraft.startDate,
            end_date: bookingDraft.endDate || bookingDraft.startDate,
            start_slot: bookingDraft.startSlot || bookingDraft.slot || 'Daytime',
            end_slot: bookingDraft.endSlot || bookingDraft.slot || 'Daytime',
            check_in: bookingDraft.startDate,
            check_out: bookingDraft.endDate || bookingDraft.startDate,
            slot: slotType,
            total_days: bookingDraft.daysSpan || 1,
            amenities: amenitiesList.map(am => ({
                amenity_id: String(am.id),
                start_date: bookingDraft.startDate,
                end_date: bookingDraft.endDate || bookingDraft.startDate,
                start_slot: bookingDraft.startSlot || bookingDraft.slot || 'Daytime',
                end_slot: bookingDraft.endSlot || bookingDraft.slot || 'Daytime',
                pricing_type: slotType,
                price_at_booking: Number(am.price),
            }))
        };

        try {
            const response = await fetch('/reservation/create-intent', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify(payload),
            });

            const result = await response.json();

            if (response.ok && result.success) {
                bookingDraft.payment = {
                    payment_intent_id: result.payment_intent_id,
                    total_amount: result.total_amount,
                    deposit_amount: result.deposit_amount,
                    remaining_balance: result.remaining_balance,
                    status: 'pending',
                };
                saveBookingDraft();

                const paymentCard = createPaymentMethodCard(result);
                removeProceedPaymentButtons();
                setChatInputLocked(true, 'Choose a payment method or click Cancel to chat…');
                addCustomCardMessage(
                    `Your reservation session has been created! 🎉\n\nPlease select your preferred payment channel to pay the required **50% Downpayment (₱${Number(result.deposit_amount).toFixed(2)})**:`,
                    paymentCard
                );
            } else {
                setChatInputLocked(false);
                if (actionButton) {
                    actionButton.disabled = false;
                    actionButton.textContent = 'Retry 50% Downpayment';
                }
                const msg = result.message || 'Could not initiate payment session.';
                addMessage(`⚠️ ${msg}`, true);
            }
        } catch (err) {
            console.error('Error in create-intent:', err);
            setChatInputLocked(false);
            if (actionButton) {
                actionButton.disabled = false;
                actionButton.textContent = 'Retry 50% Downpayment';
            }
            addMessage('⚠️ Network error connecting to Xendit payment gateway. Please try again.', true);
        }
    };

    // Create Payment Methods Card (GCash, Maya, QR Ph)
    const createPaymentMethodCard = (intentData) => {
        const card = document.createElement('div');
        card.className = 'chatbot-booking-card chatbot-payment-card-wrap';

        const deposit = Number(intentData.deposit_amount || 0).toFixed(2);

        card.innerHTML = `
            <div class="chatbot-card-header">
                <span><i class="bi bi-credit-card me-1 text-emerald-600"></i> Choose 50% Downpayment Method</span>
                <span class="font-bold text-emerald-600">₱${deposit}</span>
            </div>
            <div class="chatbot-payment-grid">
                <button type="button" class="chatbot-pay-btn chatbot-pay-btn--gcash" data-pay-method="gcash">
                    <span>Pay with GCash</span>
                    <span>₱${deposit} &rarr;</span>
                </button>
                <button type="button" class="chatbot-pay-btn chatbot-pay-btn--maya" data-pay-method="paymaya">
                    <span>Pay with Maya</span>
                    <span>₱${deposit} &rarr;</span>
                </button>
                <button type="button" class="chatbot-pay-btn chatbot-pay-btn--qrph" data-pay-method="qrph">
                    <span>Pay with QR Ph (Any Bank / E-Wallet)</span>
                    <span>₱${deposit} &rarr;</span>
                </button>
            </div>
            <div id="cbPaymentWaitingBox" hidden style="margin-top:0.6rem;text-align:center;">
                <div class="chatbot-typing" style="margin:0 auto 0.4rem;">
                    <span></span><span></span><span></span>
                </div>
                <p id="cbPaymentWaitingText" style="font-size:0.75rem;color:#047857;font-weight:600;">Processing payment…</p>
            </div>
            <button type="button" id="cbCancelPaymentMethodBtn" style="margin-top:0.6rem;width:100%;padding:0.45rem 0.75rem;border-radius:0.5rem;border:1px solid #cbd5e1;background:#ffffff;color:#475569;font-size:0.75rem;font-weight:700;cursor:pointer;">
                Cancel
            </button>
        `;

        const buttons = card.querySelectorAll('[data-pay-method]');
        const waitingBox = card.querySelector('#cbPaymentWaitingBox');
        const waitingText = card.querySelector('#cbPaymentWaitingText');
        const cancelPayBtn = card.querySelector('#cbCancelPaymentMethodBtn');

        cancelPayBtn?.addEventListener('click', () => {
            stopPaymentPolling();
            removePaymentCards();
            bookingDraft.step = 'review';
            bookingDraft.payment = null;
            saveBookingDraft();
            setChatInputLocked(false);
            addMessage('Payment cancelled. You can continue chatting or make changes to your booking anytime! 😊', true);
            chatbotInput?.focus();
        });

        buttons.forEach(btn => {
            btn.dataset.originalHtml = btn.innerHTML;
            btn.addEventListener('click', () => {
                if (btn.disabled) return;
                const method = btn.dataset.payMethod;
                buttons.forEach(b => {
                    b.disabled = true;
                    b.style.pointerEvents = 'none';
                    b.style.cursor = 'not-allowed';
                    if (b === btn) {
                        b.style.opacity = '0.85';
                        b.innerHTML = `<span><i class="bi bi-arrow-repeat spin-icon me-1"></i> Loading ${method.toUpperCase()}…</span><span>Please wait</span>`;
                    } else {
                        b.style.opacity = '0.45';
                    }
                });
                if (waitingBox) waitingBox.hidden = false;
                if (waitingText) waitingText.textContent = `Connecting to ${method.toUpperCase()}…`;

                processXenditPayment(method, intentData.payment_intent_id, card);
            });
        });

        return card;
    };

    // Process payment with Xendit
    const processXenditPayment = async (methodType, paymentIntentId, cardElement) => {
        try {
            const response = await fetch('/reservation/process-payment', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({
                    payment_intent_id: paymentIntentId,
                    payment_method_type: methodType,
                }),
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                if (cardElement) {
                    const btns = cardElement.querySelectorAll('[data-pay-method]');
                    btns.forEach(b => {
                        b.disabled = false;
                        b.style.pointerEvents = '';
                        b.style.cursor = '';
                        b.style.opacity = '';
                        if (b.dataset.originalHtml) b.innerHTML = b.dataset.originalHtml;
                    });
                    const wb = cardElement.querySelector('#cbPaymentWaitingBox');
                    if (wb) wb.hidden = true;
                }
                addMessage(`⚠️ Payment initiation failed: ${result.message || 'Please try another method.'}`, true);
                return;
            }

            // Immediately succeeded (e.g. test simulator)
            if (result.status === 'succeeded') {
                handleSuccessfulBooking(result.reservation_id || paymentIntentId);
                return;
            }

            // QR Ph Flow: render the dynamic QR code directly inside chat!
            if (methodType === 'qrph' && (result.qr_image_url || result.qr_string)) {
                const qrCard = document.createElement('div');
                qrCard.className = 'chatbot-qr-container';
                const qrUrl = result.qr_image_url
                    || `https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=${encodeURIComponent(result.qr_string)}`;

                const simBtnHtml = result.is_test_mode
                    ? `<button type="button" class="chatbot-simulate-qr-btn" style="margin-top:0.55rem;width:100%;padding:0.45rem 0.75rem;border-radius:0.5rem;border:1px solid #047857;background:#ecfdf5;color:#065f46;font-size:0.72rem;font-weight:700;cursor:pointer;">Simulate Test Payment (Dev)</button>`
                    : '';

                qrCard.innerHTML = `
                    <div style="font-size:0.75rem;font-weight:700;color:#111827;margin-bottom:0.35rem;">
                        Scan QR Ph to Pay 50% Deposit
                    </div>
                    <img src="${qrUrl}" alt="QR Ph Payment Code" class="chatbot-qr-img">
                    <p class="chatbot-qr-caption">
                        Open GCash, Maya, ShopeePay, or your Mobile Banking app &rarr; Scan to pay <strong>₱${Number(bookingDraft.payment.deposit_amount).toFixed(2)}</strong>.
                    </p>
                    <div style="font-size:0.7rem;color:#047857;font-weight:600;margin-top:0.4rem;">
                        <i class="bi bi-arrow-repeat me-1 spin-icon"></i> Polling for automatic confirmation…
                    </div>
                    ${simBtnHtml}
                `;

                const simBtn = qrCard.querySelector('.chatbot-simulate-qr-btn');
                if (simBtn) {
                    simBtn.addEventListener('click', async () => {
                        simBtn.disabled = true;
                        simBtn.textContent = 'Simulating payment…';
                        try {
                            const simRes = await fetch('/reservation/simulate-qrph', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                                },
                                body: JSON.stringify({ payment_intent_id: paymentIntentId }),
                            });
                            const simJson = await simRes.json();
                            if (!simRes.ok || !simJson.success) {
                                simBtn.disabled = false;
                                simBtn.textContent = 'Simulate Test Payment (Dev)';
                                addMessage(`⚠️ Simulation failed: ${simJson.message || 'Please try again.'}`, true);
                            } else {
                                simBtn.textContent = 'Payment simulated! Confirming…';
                            }
                        } catch {
                            simBtn.disabled = false;
                            simBtn.textContent = 'Simulate Test Payment (Dev)';
                        }
                    });
                }

                addCustomCardMessage("Here is your dynamic QR Ph code. We'll automatically confirm your reservation as soon as payment is detected:", qrCard);
                startPaymentPolling(paymentIntentId);
                return;
            }

            // GCash / Maya flow: open redirect URL in popup window
            if (result.next_action?.redirect?.url) {
                const redirectUrl = result.next_action.redirect.url;
                const popup = window.open(
                    redirectUrl,
                    'hinaguan_xendit_payment',
                    'width=700,height=780,resizable=yes,scrollbars=yes,location=yes'
                );

                const listeningCard = document.createElement('div');
                listeningCard.className = 'chatbot-booking-card';
                listeningCard.innerHTML = `
                    <div style="font-size:0.8rem;font-weight:700;color:#065f46;margin-bottom:0.35rem;display:flex;align-items:center;gap:0.4rem;">
                        <span class="chatbot-booking-bar__pulse" aria-hidden="true"></span>
                        <span>Waiting for ${methodType.toUpperCase()} Confirmation…</span>
                    </div>
                    <p style="font-size:0.75rem;color:#374151;line-height:1.45;margin-bottom:0.5rem;">
                        Complete your 50% downpayment in the payment window that just opened. Don't close the chat &mdash; we are actively listening for confirmation and will confirm your reservation automatically once paid!
                    </p>
                    <div style="display:flex;flex-direction:column;gap:0.35rem;">
                        <button type="button" class="chatbot-action-btn chatbot-action-btn--primary" id="cbManualCheckPaymentBtn">
                            <i class="bi bi-arrow-repeat me-1.5"></i> I've Completed Payment (Check Now)
                        </button>
                        <a href="${redirectUrl}" target="_blank" class="chatbot-action-btn chatbot-action-btn--secondary" style="text-decoration:none;text-align:center;">
                            <i class="bi bi-box-arrow-up-right me-1.5"></i> Re-open Payment Window
                        </a>
                    </div>
                `;

                listeningCard.querySelector('#cbManualCheckPaymentBtn')?.addEventListener('click', async (e) => {
                    const btn = e.currentTarget;
                    btn.disabled = true;
                    btn.innerHTML = '<i class="bi bi-hourglass-split me-1.5"></i> Checking confirmation…';
                    await checkPaymentOnce(paymentIntentId);
                    setTimeout(() => {
                        if (!bookingSuccessCardRendered) {
                            btn.disabled = false;
                            btn.innerHTML = '<i class="bi bi-arrow-repeat me-1.5"></i> Check Again';
                        }
                    }, 2000);
                });

                addCustomCardMessage(
                    `Complete your 50% downpayment in the payment window that just opened.\n\nDon't close the chat &mdash; we are actively listening for confirmation and will confirm your reservation automatically once paid!`,
                    listeningCard
                );

                startPaymentPolling(paymentIntentId);
            } else {
                startPaymentPolling(paymentIntentId);
            }
        } catch (err) {
            console.error('Error processing Xendit payment:', err);
            addMessage('Network error communicating with payment gateway.', true);
        }
    };

    // Listen for cross-window messages from Xendit payment return page
    window.addEventListener('message', (event) => {
        if (event.data && event.data.source === 'hinaguan-xendit') {
            if (event.data.status === 'success' && !bookingSuccessCardRendered) {
                const intentId = bookingDraft.payment?.payment_intent_id || event.data.ref_id;
                if (intentId) {
                    checkPaymentOnce(intentId);
                }
            }
        }
    });

    // Start payment polling with single-execution guard
    const startPaymentPolling = (paymentIntentId) => {
        stopPaymentPolling();
        if (bookingSuccessCardRendered || isPaymentConfirmed || !paymentIntentId) return;

        let pollCount = 0;
        const maxPolls = 120; // 5 minutes max

        // Immediate check once after 1.2s to pick up fast returns
        setTimeout(() => {
            if (!bookingSuccessCardRendered && !isPaymentConfirmed) {
                checkPaymentOnce(paymentIntentId);
            }
        }, 1200);

        paymentPollInterval = setInterval(async () => {
            if (bookingSuccessCardRendered || isPaymentConfirmed) {
                stopPaymentPolling();
                return;
            }

            pollCount++;
            if (pollCount > maxPolls) {
                stopPaymentPolling();
                setChatInputLocked(false);
                addMessage("Payment session timed out. If you already completed payment, please check your email or contact park desk.", true);
                return;
            }

            await checkPaymentOnce(paymentIntentId);
        }, 2500);
    };

    const checkPaymentOnce = async (paymentIntentId) => {
        if (bookingSuccessCardRendered || isPaymentConfirmed || !paymentIntentId) {
            stopPaymentPolling();
            return;
        }
        if (isCheckingPayment) return;
        isCheckingPayment = true;

        try {
            const res = await fetch('/reservation/check-payment-status', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: JSON.stringify({ payment_intent_id: paymentIntentId }),
            });

            const data = await res.json();

            if (res.ok && data.success) {
                if (data.status === 'succeeded' || data.payment_status === 'Partially Paid' || data.payment_status === 'Paid') {
                    stopPaymentPolling();
                    if (!bookingSuccessCardRendered) {
                        handleSuccessfulBooking(data.reservation_id);
                    }
                    return;
                } else if (['failed', 'cancelled', 'expired'].includes(data.status)) {
                    stopPaymentPolling();
                    setChatInputLocked(false);
                    addMessage(`⚠️ Payment was ${data.status}. No charge was completed. You can try again anytime.`, true);
                    return;
                }
            }
        } catch (e) {
            console.error('Polling error:', e);
        } finally {
            isCheckingPayment = false;
        }
    };

    // Step 6: Payment Success & Confirmed Reservation Card (Guaranteed Single Execution)
    const handleSuccessfulBooking = (reservationId) => {
        stopPaymentPolling();
        removeProceedPaymentButtons();
        removePaymentCards();
        if (bookingSuccessCardRendered) return;
        bookingSuccessCardRendered = true;
        isPaymentConfirmed = true;

        // Persist only name, phone, and email for future bookings before clearing draft
        saveSavedGuest({
            name: bookingDraft?.guest?.name || '',
            phone: bookingDraft?.guest?.phone || '',
            email: bookingDraft?.guest?.email || '',
        });

        // Keep chat locked until the user clicks "Done & Close Booking"
        setChatInputLocked(true, 'Click "Done & Close Booking" above to continue chatting…');

        // Snapshot details before resetting draft state
        const depositPaid = Number(bookingDraft?.payment?.deposit_amount || 0).toFixed(2);
        const balanceRemaining = Number(bookingDraft?.payment?.remaining_balance || 0).toFixed(2);
        const bookerName = bookingDraft?.guest?.name || 'Valued Guest';

        const amenitiesList = bookingDraft?.amenities && bookingDraft.amenities.length > 0
            ? [...bookingDraft.amenities]
            : (bookingDraft?.amenity ? [bookingDraft.amenity] : []);
        const amNames = amenitiesList.map(a => a.name).join(', ') || 'Selected Amenity';

        const startFmt = formatDateReadable(bookingDraft?.startDate);
        const endFmt = formatDateReadable(bookingDraft?.endDate || bookingDraft?.startDate);
        const scheduleStr = bookingDraft?.startDate === (bookingDraft?.endDate || bookingDraft?.startDate)
            ? `${startFmt} [${bookingDraft?.startSlot || bookingDraft?.slot || 'Daytime'}]`
            : `${startFmt} [${bookingDraft?.startSlot || 'Daytime'}] → ${endFmt} [${bookingDraft?.endSlot || 'Daytime'}]`;

        const successCard = document.createElement('div');
        successCard.className = 'chatbot-booking-card';
        successCard.style.borderColor = '#059669';
        successCard.style.background = 'linear-gradient(180deg, rgba(209, 250, 229, 0.5) 0%, rgba(240, 253, 244, 0.95) 100%)';

        successCard.innerHTML = `
            <div style="text-align:center;padding:0.4rem 0;">
                <div style="font-size:2rem;line-height:1;margin-bottom:0.35rem;color:#059669;"><i class="bi bi-patch-check-fill"></i></div>
                <h4 style="font-weight:800;font-size:1rem;color:#065f46;margin-bottom:0.2rem;">Reservation Confirmed!</h4>
                <p style="font-size:0.75rem;color:#047857;">Thank you, <strong>${escapeHtml(bookerName)}</strong>! Your 50% downpayment was received.</p>
            </div>
            <div class="chatbot-receipt" style="margin-top:0.35rem;">
                <div class="chatbot-receipt__row">
                    <span>Reference / ID:</span>
                    <strong>#${reservationId ? formatReservationId(reservationId) : 'HNP'}</strong>
                </div>
                <div class="chatbot-receipt__row">
                    <span>50% Downpayment Paid:</span>
                    <strong style="color:#059669;">₱${depositPaid} (Confirmed)</strong>
                </div>
                <div class="chatbot-receipt__row">
                    <span>Remaining Balance:</span>
                    <span>₱${balanceRemaining} (Pay at Entrance)</span>
                </div>
                <div class="chatbot-receipt__row">
                    <span>Schedule:</span>
                    <span style="text-align:right;">${scheduleStr}</span>
                </div>
                <div class="chatbot-receipt__row">
                    <span>Booked Amenities:</span>
                    <strong style="text-align:right;">${escapeHtml(amNames)}</strong>
                </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:0.4rem;margin-top:0.65rem;">
                ${reservationId ? `
                <a href="/reservation/${reservationId}/download-pass" target="_blank" class="chatbot-action-btn chatbot-action-btn--primary" style="text-decoration:none;">
                    <i class="bi bi-qr-code me-1"></i> Download Digital QR Pass
                </a>
                ` : ''}
                <button type="button" class="chatbot-action-btn chatbot-action-btn--secondary" id="cbDoneBookingBtn">
                    <i class="bi bi-check2-circle me-1"></i> Done &amp; Close Booking
                </button>
            </div>
        `;

        const doneBtn = successCard.querySelector('#cbDoneBookingBtn');
        doneBtn?.addEventListener('click', () => {
            clearBookingDraft();
            doneBtn.disabled = true;
            doneBtn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Booking Closed';
            addMessage("You're all set! Present your digital pass upon arrival. Have a wonderful visit to Hinaguan Nature Park! 😊", true);
            chatbotInput?.focus();
        });

        addCustomCardMessage(
            "**PAYMENT SUCCESSFUL!** Your 50% downpayment has been confirmed and your booking is officially secured in our system.",
            successCard
        );

        // Show the Reservation Confirmed & Deposit Paid confirmation modal
        openSuccessModal();

        // Clear draft from localStorage now that reservation is confirmed
        bookingDraft = getInitialDraft();
        localStorage.removeItem(DRAFT_KEY);
        updateBookingBarUI();
    };

    // Top Bar action buttons & Step navigation
    cbBarStep1?.addEventListener('click', () => {
        openDateModal();
    });

    cbBarStep2?.addEventListener('click', () => {
        triggerAmenitySelection();
    });

    cbBarStep3?.addEventListener('click', () => {
        openGuestModal();
    });

    cbBarStep4?.addEventListener('click', () => {
        if (!bookingDraft.startDate) {
            openDateModal();
        } else if (!bookingDraft.amenities || bookingDraft.amenities.length === 0) {
            triggerAmenitySelection();
        } else if (!bookingDraft.guest?.name) {
            openGuestModal();
        } else {
            showBookingPicksSummary();
        }
    });

    chatbotBarActionBtn?.addEventListener('click', () => {
        switch (bookingDraft.step) {
            case 'date_slot':
                openDateModal();
                break;
            case 'amenity':
                triggerAmenitySelection();
                break;
            case 'guest_info':
                openGuestModal();
                break;
            case 'review':
            case 'payment':
            case 'confirmed':
                showBookingPicksSummary();
                break;
            default:
                openDateModal();
                break;
        }
    });

    chatbotBarViewPickBtn?.addEventListener('click', () => {
        const amCount = bookingDraft.amenities ? bookingDraft.amenities.length : (bookingDraft.amenity ? 1 : 0);
        switch (bookingDraft.step) {
            case 'date_slot':
                openDateModal();
                break;
            case 'amenity':
                triggerAmenitySelection();
                break;
            case 'guest_info':
                openGuestModal();
                break;
            case 'review':
            case 'payment':
            case 'confirmed':
                showBookingPicksSummary();
                break;
            default:
                if (!bookingDraft.startDate) {
                    openDateModal();
                } else if (amCount === 0) {
                    triggerAmenitySelection();
                } else {
                    showBookingPicksSummary();
                }
                break;
        }
    });

    chatbotDockActionBtn?.addEventListener('click', () => {
        const amCount = bookingDraft.amenities ? bookingDraft.amenities.length : (bookingDraft.amenity ? 1 : 0);
        switch (bookingDraft.step) {
            case 'date_slot':
                openDateModal();
                break;
            case 'amenity':
                if (amCount > 0) {
                    openGuestModal();
                } else {
                    triggerAmenitySelection();
                }
                break;
            case 'guest_info':
                openGuestModal();
                break;
            case 'review':
            case 'payment':
            case 'confirmed':
                showBookingPicksSummary();
                break;
            default:
                openDateModal();
                break;
        }
    });

    chatbotBarCancelBtn?.addEventListener('click', () => {
        clearBookingDraft();
        addMessage("Booking mode cancelled. Your draft was cleared. Feel free to ask any other questions!", true);
    });

    chatbotDockCancelBtn?.addEventListener('click', () => {
        clearBookingDraft();
        addMessage("Booking mode cancelled. Your draft was cleared. Feel free to ask any other questions!", true);
    });

    // Delegated click listener for in-chat action buttons across deep conversation history
    document.addEventListener('click', (e) => {
        const cancelBtn = e.target.closest('#chatbotDockCancelBtn') || e.target.closest('#chatbotBarCancelBtn') || e.target.closest('#cbCancelBookingBtn');
        if (cancelBtn) {
            e.preventDefault();
            e.stopPropagation();
            clearBookingDraft();
            addMessage("Booking mode cancelled. Your draft was cleared. Feel free to ask any other questions!", true);
            return;
        }

        const dateBtn = e.target.closest('#cbOpenDateModalBtn');
        if (dateBtn) {
            e.preventDefault();
            if (!hasAcceptedTerms()) {
                openTermsModal();
            } else {
                openDateModal();
            }
            return;
        }

        const termsBtn = e.target.closest('#cbRevisitTermsBtn');
        if (termsBtn) {
            e.preventDefault();
            openTermsModal();
            return;
        }

        const amenityBtn = e.target.closest('#cbOpenModalBtn');
        if (amenityBtn) {
            e.preventDefault();
            triggerAmenitySelection();
            return;
        }

        const guestBtn = e.target.closest('#cbOpenGuestModalBtn');
        if (guestBtn) {
            e.preventDefault();
            openGuestModal();
            return;
        }

        const backAmenitiesBtn = e.target.closest('#cbCardBackAmenitiesBtn');
        if (backAmenitiesBtn) {
            e.preventDefault();
            triggerAmenitySelection();
            return;
        }

        const dockBtn = e.target.closest('#chatbotDockActionBtn');
        if (dockBtn) {
            e.preventDefault();
            const amCount = bookingDraft.amenities ? bookingDraft.amenities.length : (bookingDraft.amenity ? 1 : 0);
            if (bookingDraft.step === 'amenity') {
                if (amCount > 0) openGuestModal();
                else triggerAmenitySelection();
            } else if (bookingDraft.step === 'date_slot') {
                openDateModal();
            } else if (bookingDraft.step === 'guest_info') {
                openGuestModal();
            } else {
                showBookingPicksSummary();
            }
            return;
        }

        const viewPickBtn = e.target.closest('#chatbotBarViewPickBtn');
        if (viewPickBtn) {
            e.preventDefault();
            if (bookingDraft.step === 'amenity') {
                triggerAmenitySelection();
            } else if (bookingDraft.step === 'date_slot') {
                openDateModal();
            } else if (bookingDraft.step === 'guest_info') {
                openGuestModal();
            } else {
                showBookingPicksSummary();
            }
            return;
        }

        const confirmBookingBtn = e.target.closest('#cbConfirmStartBookingBtn');
        if (confirmBookingBtn) {
            e.preventDefault();
            awaitingBookingConfirmation = false;
            confirmBookingBtn.disabled = true;
            confirmBookingBtn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Starting Booking…';
            startBookingMode();
            return;
        }

        const declineBookingBtn = e.target.closest('#cbDeclineStartBookingBtn');
        if (declineBookingBtn) {
            e.preventDefault();
            awaitingBookingConfirmation = false;
            declineBookingBtn.disabled = true;
            addMessage("No problem at all! 😊 Feel free to ask about our cottages, payags, pool rates, day/night schedules, or park policies anytime.", true);
            return;
        }
    });

    // ─────────────────────────────────────────────────────────────
    // Form Input NLP / Message Interceptor
    // ─────────────────────────────────────────────────────────────

    // Check if input is asking about their pick
    const isShowPickQuery = (text) => {
        return /(?:show\s+(?:me\s+)?(?:what\s+(?:amenit(?:y|ies)?\s+)?i\s+(?:just\s+)?avail|my\s+(?:pick|picks|selection|draft|booking)|the\s+record)|what\s+did\s+i\s+pick|unsa\s+akong\s+gipili|patingin\s+ng\s+pinili\s*ko|view\s+pick)/i.test(text);
    };

    // Check if input is asking to open/reopen the amenity picker or view amenity catalog
    const isAmenityPickerQuery = (text) => {
        return /(?:(?:give|show|open|reopen|display|bring\s+up|launch|view|get)\s+(?:me\s+)?(?:the\s+)?(?:amenit(?:y|ies)?(?:\s+picker|\s+selector|\s+catalog|\s+list|\s+modal)?|cottages?|payags?|options)|amenit(?:y|ies)\s+picker|pick\s+(?:an\s+)?amenity|choose\s+(?:an\s+)?amenity|select\s+(?:an\s+)?amenity|pakita\s+ang\s+amenit|patingin\s+ng\s+amenit)/i.test(text);
    };

    // Check if input is starting booking
    const isStartBookingQuery = (text) => {
        return /(?:(?:i\s+want|i'?d\s+like|we\s+want|want)\s+to\s+(?:book|reserve)|make\s+a\s+reservation|book\s+now|gusto\s+(?:ko|kami)\s+(?:mag-?book|magpa-?reserve)|pwede\s+mag-?book|(?:book|reserve)\s+(?:a\s+)?(?:cottage|payag|a-?house|room|cabin|function\s*hall|reservation)|magpa-?reserve\s+ko|book\s+via\s+chat|\/book\b)/i.test(text)
            && !/(?:how\s+to|paano|unsaon)/i.test(text);
    };

    // Check if user replied affirmatively (yes, sure, sige, oo, etc.)
    const isAffirmativeQuery = (text) => {
        return /^(?:yes|yep|yeah|sure|ok|okay|sige|oo|opo|proceed|agree|let'?s\s+(?:book|go|start|do\s+it)|cge|g|game|yes\s+please|start|tara|pwede|sige\s+po)\b/i.test(text.trim());
    };

    // Check if user replied negatively (no, not yet, wait, etc.)
    const isNegativeQuery = (text) => {
        return /^(?:no|nope|not\s+yet|dili|ayaw|wag|wait|sandali|later|cancel|stop|ayaw\s+sa|dili\s+pa)\b/i.test(text.trim());
    };

    // Check if input is cancelling booking
    const isCancelBookingQuery = (text) => {
        return /\b(?:cancel|reset|stop|exit|abort|quit|end)\s+(?:this\s+|the\s+|my\s+)?book(?:ing)?\b|ayaw\s+na\s+lang/i.test(text);
    };

    // ─────────────────────────────────────────────────────────────
    // UI Interactions & Proactive Bubble
    // ─────────────────────────────────────────────────────────────
    const modelSelect = document.getElementById('chatbotModel');
    if (modelSelect) {
        if (selectedModel) modelSelect.value = selectedModel;
        if (!modelSelect.value) modelSelect.value = 'gpt-6-luna';
        selectedModel = modelSelect.value;
        saveState(isOpen, messages, selectedModel);
        modelSelect.addEventListener('change', (e) => {
            selectedModel = e.target.value;
            saveState(isOpen, messages, selectedModel);
        });
    }

    const modelSelector = document.getElementById('chatbotModelSelector');
    const modelHideBtn = document.getElementById('chatbotModelHide');
    modelHideBtn?.addEventListener('click', () => {
        if (modelSelector) modelSelector.hidden = true;
    });

    // Proactive greeting pop-up
    const chatbotProactiveBubble = document.getElementById('chatbotProactiveBubble');
    const proactiveCloseIcon = document.getElementById('proactiveCloseIcon');
    const proactiveBubbleCard = document.getElementById('proactiveBubbleCard');
    const storageKeyProactive = 'guest_chatbot_proactive_shown';
    let proactiveTimer = null;

    const dismissProactiveBubble = () => {
        if (!chatbotProactiveBubble || chatbotProactiveBubble.hidden) return;
        chatbotProactiveBubble.classList.add('is-hiding');
        setTimeout(() => {
            chatbotProactiveBubble.hidden = true;
            chatbotProactiveBubble.classList.remove('is-hiding');
        }, 280);
    };

    const showProactiveBubble = () => {
        if (!chatbotProactiveBubble || isOpen) return;
        chatbotProactiveBubble.hidden = false;
    };

    proactiveCloseIcon?.addEventListener('click', (e) => {
        e.stopPropagation();
        dismissProactiveBubble();
    });

    proactiveBubbleCard?.addEventListener('click', (e) => {
        if (e.target.closest('#proactiveCloseIcon')) return;
        dismissProactiveBubble();
        if (!isOpen) toggleChatbot();
    });

    const isHomepage = window.location.pathname === '/' || window.location.pathname === '' || !!document.getElementById('hpSiteHeader');
    if (isHomepage && !sessionStorage.getItem(storageKeyProactive)) {
        if (!isOpen) {
            proactiveTimer = setTimeout(() => {
                if (!isOpen && !sessionStorage.getItem(storageKeyProactive)) {
                    sessionStorage.setItem(storageKeyProactive, 'true');
                    showProactiveBubble();
                }
            }, 5000);
        } else {
            sessionStorage.setItem(storageKeyProactive, 'true');
        }
    }

    let isClosingAnimation = false;

    // Toggle chatbot window with smooth opening and closing animations
    const toggleChatbot = () => {
        if (isClosingAnimation) return;

        if (isOpen) {
            isClosingAnimation = true;
            chatbotWindow.classList.add('is-closing');
            if (chatbotFullscreenBackdrop && isFullscreenModal) {
                chatbotFullscreenBackdrop.classList.remove('is-active');
            }
            chatbotWidget?.classList.remove('is-open');

            setTimeout(() => {
                isOpen = false;
                chatbotWindow.hidden = true;
                chatbotWindow.classList.remove('is-closing');
                setFullscreenMode(false, false);
                chatbotWindow.style.height = '';
                chatbotToggle.setAttribute('aria-expanded', 'false');
                chatbotToggle.setAttribute('aria-label', 'Open chatbot');
                saveState(false, messages, selectedModel);
                isClosingAnimation = false;
            }, 210);
            return;
        }

        isOpen = true;
        chatbotWindow.hidden = false;
        chatbotWindow.classList.remove('is-closing');
        chatbotWidget?.classList.add('is-open');
        chatbotToggle.setAttribute('aria-expanded', 'true');
        chatbotToggle.setAttribute('aria-label', 'Close chatbot');

        if (window.innerWidth <= 640 && window.visualViewport) {
            chatbotWindow.style.height = `${window.visualViewport.height}px`;
        }
        if (proactiveTimer) {
            clearTimeout(proactiveTimer);
            proactiveTimer = null;
        }
        sessionStorage.setItem(storageKeyProactive, 'true');
        dismissProactiveBubble();
        chatbotInput?.focus();
        setTimeout(() => {
            if (chatbotMessages) chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
        }, 50);

        saveState(true, messages, selectedModel);
    };

    // Fullscreen / Centered Modal Mode Toggle with smooth expand & minimize animations
    let isFullscreenModal = false;

    const setFullscreenMode = (enable, animate = true) => {
        if (enable) {
            isFullscreenModal = true;
            chatbotWindow?.classList.remove('is-fullscreen-minimizing');
            chatbotWindow?.classList.add('is-fullscreen');
            chatbotWidget?.classList.add('is-fullscreen');

            if (chatbotFullscreenBackdrop) {
                chatbotFullscreenBackdrop.hidden = false;
                requestAnimationFrame(() => {
                    chatbotFullscreenBackdrop.classList.add('is-active');
                });
            }

            if (chatbotExpandIcon && chatbotCompressIcon) {
                chatbotExpandIcon.classList.add('hidden');
                chatbotCompressIcon.classList.remove('hidden');
            }

            if (chatbotFullscreen) {
                chatbotFullscreen.setAttribute('title', 'Exit center modal');
                chatbotFullscreen.setAttribute('aria-label', 'Exit center modal');
            }

            chatbotWindow.style.height = '';
            setTimeout(() => {
                if (chatbotMessages) chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
            }, 60);
            return;
        }

        if (!isFullscreenModal) return;

        if (animate === false) {
            isFullscreenModal = false;
            chatbotWindow?.classList.remove('is-fullscreen', 'is-fullscreen-minimizing');
            chatbotWidget?.classList.remove('is-fullscreen');
            if (chatbotFullscreenBackdrop) {
                chatbotFullscreenBackdrop.hidden = true;
                chatbotFullscreenBackdrop.classList.remove('is-active');
            }
            if (chatbotExpandIcon && chatbotCompressIcon) {
                chatbotExpandIcon.classList.remove('hidden');
                chatbotCompressIcon.classList.add('hidden');
            }
            if (chatbotFullscreen) {
                chatbotFullscreen.setAttribute('title', 'Expand to center modal');
                chatbotFullscreen.setAttribute('aria-label', 'Expand to center modal');
            }
            return;
        }

        // Animated minimizing from center modal back to compact widget
        if (chatbotFullscreenBackdrop) {
            chatbotFullscreenBackdrop.classList.remove('is-active');
        }
        chatbotWindow?.classList.add('is-fullscreen-minimizing');

        setTimeout(() => {
            isFullscreenModal = false;
            chatbotWindow?.classList.remove('is-fullscreen', 'is-fullscreen-minimizing');
            chatbotWidget?.classList.remove('is-fullscreen');

            if (chatbotFullscreenBackdrop) {
                chatbotFullscreenBackdrop.hidden = true;
            }

            if (chatbotExpandIcon && chatbotCompressIcon) {
                chatbotExpandIcon.classList.remove('hidden');
                chatbotCompressIcon.classList.add('hidden');
            }

            if (chatbotFullscreen) {
                chatbotFullscreen.setAttribute('title', 'Expand to center modal');
                chatbotFullscreen.setAttribute('aria-label', 'Expand to center modal');
            }

            if (window.innerWidth <= 640 && window.visualViewport && isOpen) {
                chatbotWindow.style.height = `${window.visualViewport.height}px`;
            }

            if (chatbotMessages) chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
        }, 220);
    };

    const toggleFullscreenMode = () => {
        if (!isOpen) toggleChatbot();
        setFullscreenMode(!isFullscreenModal);
    };

    chatbotFullscreen?.addEventListener('click', toggleFullscreenMode);
    chatbotFullscreenBackdrop?.addEventListener('click', () => {
        setFullscreenMode(false);
    });

    chatbotToggle?.addEventListener('click', toggleChatbot);
    chatbotClose?.addEventListener('click', toggleChatbot);

    // Delete conversation confirmation modal
    const chatbotClear = document.getElementById('chatbotClear');
    const chatbotDeleteModal = document.getElementById('chatbotDeleteModal');
    const chatbotCancelDelete = document.getElementById('chatbotCancelDelete');
    const chatbotConfirmDelete = document.getElementById('chatbotConfirmDelete');
    let conversationCleared = false;

    const openDeleteModal = () => {
        if (!chatbotDeleteModal) return;
        chatbotDeleteModal.hidden = false;
        chatbotCancelDelete?.focus();
    };

    const closeDeleteModal = () => {
        if (!chatbotDeleteModal) return;
        chatbotDeleteModal.hidden = true;
        chatbotInput?.focus();
    };

    chatbotClear?.addEventListener('click', openDeleteModal);
    chatbotCancelDelete?.addEventListener('click', closeDeleteModal);
    chatbotDeleteModal?.addEventListener('click', (e) => {
        if (e.target === chatbotDeleteModal) closeDeleteModal();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && chatbotDeleteModal && !chatbotDeleteModal.hidden) closeDeleteModal();
    });

    chatbotConfirmDelete?.addEventListener('click', () => {
        closeDeleteModal();
        conversationCleared = true;
        messages = [];
        try {
            localStorage.removeItem(SAVED_GUEST_KEY);
        } catch { }
        saveState(isOpen, messages, selectedModel);
        clearBookingDraft();
        chatbotMessages.innerHTML = '';
        chatbotWidget.classList.remove('is-conversation');
        showQuickChips();
        addMessage("Hello! I'm Bren, your Bren AI Assistant. I can help you with our amenities, rates, live availability, and online reservations. What would you like to know?", true, false);
        chatbotInput?.focus();
    });

    // Quick-reply chips
    document.querySelectorAll('[data-quick-reply]').forEach((chip) => {
        chip.addEventListener('click', () => {
            if (!chatbotInput || !chatbotForm) return;

            // Direct start for "Book via Chat" chip
            if (chip.classList.contains('chatbot-chip--booking')) {
                addMessage("Book via Chat", false);
                chatbotWidget.classList.add('is-conversation');
                conversationCleared = false;
                hideQuickChipsWithIdleReset();
                startBookingMode();
                return;
            }

            chatbotInput.value = chip.dataset.quickReply || '';
            if (typeof chatbotForm.requestSubmit === 'function') {
                chatbotForm.requestSubmit();
            } else {
                chatbotForm.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
            }
        });
    });

    // Close on escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (isFullscreenModal) {
                setFullscreenMode(false);
                return;
            }
            if (chatbotProactiveBubble && !chatbotProactiveBubble.hidden) dismissProactiveBubble();
            if (isOpen) toggleChatbot();
        }
    });

    // ─────────────────────────────────────────────────────────────
    // Form Submit Handler
    // ─────────────────────────────────────────────────────────────
    chatbotForm?.addEventListener('submit', async (e) => {
        e.preventDefault();

        const rawMessage = chatbotInput.value.trim();
        if (!rawMessage) return;

        // Command to show/toggle AI Model selector
        if (rawMessage.toLowerCase() === '/aimodel') {
            chatbotInput.value = '';
            if (modelSelector) modelSelector.hidden = !modelSelector.hidden;
            return;
        }

        // Add user message to conversation
        addMessage(rawMessage, false);
        chatbotInput.value = '';
        chatbotWidget.classList.add('is-conversation');
        conversationCleared = false;
        hideQuickChipsWithIdleReset();

        // 1. Direct Interception: Show Picks ("show me what amenity i just avail before it book")
        if (isShowPickQuery(rawMessage)) {
            showBookingPicksSummary();
            return;
        }

        // 1.5 Direct Interception: Amenity Picker Query ("give me the amenity picker again", etc.)
        if (isAmenityPickerQuery(rawMessage)) {
            if (bookingDraft.active && bookingDraft.startDate) {
                addMessage(`Sure thing! Opening our live amenity catalog for ${bookingDraft.startDate} [${bookingDraft.startSlot || 'Daytime'}] 🌿`, true);
                triggerAmenitySelection();
                return;
            }
        }

        // 2. Cancel Booking
        if (isCancelBookingQuery(rawMessage)) {
            clearBookingDraft();
            addMessage("Booking mode has been cancelled. Your draft was cleared. How else may I assist you with Hinaguan Nature Park?", true);
            return;
        }

        // 3. Secretly Extract & Update Booking Draft (Dates, Amenity, Guest Info)
        const wasBookingActive = Boolean(bookingDraft.active);
        const wantsToBookViaChat = isStartBookingQuery(rawMessage) || /^(?:\/book|book\s+via\s+chat)$/i.test(rawMessage);
        if (wantsToBookViaChat) {
            bookingDraft.active = true;
            if (!bookingDraft.step) bookingDraft.step = 'date_slot';
        }

        // Secretly extract Date & Session if present
        const parsedDate = parseDateAndSession(rawMessage);
        if (parsedDate) {
            const isExplicitQuestion = /(?:what\s+about|how\s+about|what\s+if|is\s+it\s+okay|pwede\s+ba|pwede\s+kaha|okay\s+ba|availab|good\s+date|\?)/i.test(rawMessage);
            const hasExplicitBookOrConfirm = /\b(?:yes|sure|confirm|let'?s\s+go|go\s+with|i'?ll\s+take|book|reserve|lock\s+in)\b/i.test(rawMessage);
            const isTentativeDate = isExplicitQuestion && !hasExplicitBookOrConfirm && !parsedDate.startSlot;

            const hasAffirmation = /\b(?:yes|sure|yep|yeah|oo|opo|sige|proceed|confirm(?:ed)?|let'?s\s+go|go\s+with|okay|ok|pwede|locked\s*in|correct|right)\b/i.test(rawMessage);

            if (bookingDraft.tentativeDate && !bookingDraft.startDate && (hasAffirmation || parsedDate.startSlot || parsedDate.startDate === bookingDraft.tentativeDate)) {
                bookingDraft.active = true;
                bookingDraft.startDate = parsedDate.startDate || bookingDraft.tentativeDate;
                bookingDraft.endDate = parsedDate.endDate || bookingDraft.tentativeEndDate || bookingDraft.startDate;
                bookingDraft.startSlot = parsedDate.startSlot || bookingDraft.tentativeSlot || bookingDraft.startSlot || null;
                bookingDraft.endSlot = parsedDate.endSlot || parsedDate.startSlot || bookingDraft.tentativeEndSlot || bookingDraft.endSlot || bookingDraft.startSlot || null;
                bookingDraft.slot = bookingDraft.startSlot;
                bookingDraft.tentativeDate = null;
                bookingDraft.tentativeEndDate = null;
                bookingDraft.tentativeSlot = null;
                bookingDraft.tentativeEndSlot = null;
                if (!bookingDraft.startSlot) {
                    bookingDraft.step = 'date_slot';
                } else if (!bookingDraft.amenities || bookingDraft.amenities.length === 0) {
                    bookingDraft.step = 'amenity';
                }
                saveBookingDraft();
            } else if (!isTentativeDate) {
                bookingDraft.active = true;
                bookingDraft.startDate = parsedDate.startDate;
                bookingDraft.endDate = parsedDate.endDate || parsedDate.startDate;
                bookingDraft.startSlot = parsedDate.startSlot || bookingDraft.tentativeSlot || bookingDraft.startSlot || null;
                bookingDraft.endSlot = parsedDate.endSlot || parsedDate.startSlot || bookingDraft.tentativeEndSlot || bookingDraft.endSlot || bookingDraft.startSlot || null;
                bookingDraft.slot = bookingDraft.startSlot;
                bookingDraft.tentativeDate = null;
                bookingDraft.tentativeEndDate = null;
                bookingDraft.tentativeSlot = null;
                bookingDraft.tentativeEndSlot = null;
                if (!bookingDraft.startSlot) {
                    bookingDraft.step = 'date_slot';
                } else if (!bookingDraft.amenities || bookingDraft.amenities.length === 0) {
                    bookingDraft.step = 'amenity';
                }
                saveBookingDraft();
            } else {
                bookingDraft.active = true;
                bookingDraft.tentativeDate = parsedDate.startDate;
                bookingDraft.tentativeEndDate = parsedDate.endDate || parsedDate.startDate;
                bookingDraft.tentativeSlot = parsedDate.startSlot || bookingDraft.tentativeSlot || bookingDraft.startSlot || null;
                bookingDraft.tentativeEndSlot = parsedDate.endSlot || parsedDate.startSlot || bookingDraft.tentativeEndSlot || bookingDraft.endSlot || bookingDraft.tentativeSlot || null;
                saveBookingDraft();
            }

            // Silently prefetch amenities for this schedule if confirmed
            if (bookingDraft.startDate && bookingDraft.startSlot) {
                fetch(`/guest-chatbot/booking/amenities?start_date=${bookingDraft.startDate}&end_date=${bookingDraft.endDate}&start_slot=${bookingDraft.startSlot}&end_slot=${bookingDraft.endSlot}`, {
                    headers: { 'Accept': 'application/json' }
                }).then(r => r.json()).then(data => {
                    if (data.success && Array.isArray(data.amenities)) {
                        cachedAmenities = data.amenities;
                        cachedAmenitiesMeta = data;
                    }
                }).catch(() => { });
            }
        } else if (bookingDraft.startDate || bookingDraft.tentativeDate) {
            // If date is already stored in localStorage and user sends a session (day/overnight/wholeday)
            const msgLow = rawMessage.toLowerCase();
            let slotStart = null;
            let slotEnd = null;
            if (/\b(?:whole\s*day|wholeday|24\s*(?:hrs?|hours?)|24\s*oras|day\s*(?:and|&)\s*night)\b/i.test(msgLow)) {
                slotStart = 'Daytime';
                slotEnd = 'Nighttime';
            } else if (/\b(?:night(?:time)?|overnight|evening|gabii|gabi)\b/i.test(msgLow)) {
                slotStart = 'Nighttime';
                slotEnd = 'Nighttime';
            } else if (/\b(?:day(?:time)?|morning|afternoon|buntag|hapon|adlaw|araw)\b/i.test(msgLow)) {
                slotStart = 'Daytime';
                slotEnd = 'Daytime';
            }
            if (slotStart) {
                bookingDraft.active = true;
                if (!bookingDraft.startDate && bookingDraft.tentativeDate) {
                    bookingDraft.startDate = bookingDraft.tentativeDate;
                    bookingDraft.endDate = bookingDraft.tentativeEndDate || bookingDraft.tentativeDate;
                    bookingDraft.tentativeDate = null;
                    bookingDraft.tentativeEndDate = null;
                }
                bookingDraft.startSlot = slotStart;
                bookingDraft.endSlot = slotEnd;
                bookingDraft.slot = slotStart;
                bookingDraft.tentativeSlot = null;
                bookingDraft.tentativeEndSlot = null;
                if (!bookingDraft.amenities || bookingDraft.amenities.length === 0) {
                    bookingDraft.step = 'amenity';
                }
                saveBookingDraft();
                if (bookingDraft.startDate && bookingDraft.startSlot) {
                    fetch(`/guest-chatbot/booking/amenities?start_date=${bookingDraft.startDate}&end_date=${bookingDraft.endDate}&start_slot=${bookingDraft.startSlot}&end_slot=${bookingDraft.endSlot}`, {
                        headers: { 'Accept': 'application/json' }
                    }).then(r => r.json()).then(data => {
                        if (data.success && Array.isArray(data.amenities)) {
                            cachedAmenities = data.amenities;
                            cachedAmenitiesMeta = data;
                        }
                    }).catch(() => { });
                }
            }
        }

        // Secretly extract Amenity if named (e.g. "Payag 2", "A-House 1", "Cottage 3")
        const lower = rawMessage.toLowerCase();
        const hasExistingAmenities = bookingDraft.amenities && Array.isArray(bookingDraft.amenities) && bookingDraft.amenities.length > 0;

        // Detect amenity removal / negation (e.g. "remove function hall", "no function hall", "without function hall")
        let removedAnyAmenity = false;
        if (cachedAmenities && Array.isArray(cachedAmenities) && hasExistingAmenities) {
            const removedIds = new Set();
            cachedAmenities.forEach(a => {
                const namePattern = a.name.replace(/[-]/g, '\\s*[-]?\\s*');
                const negRegex = new RegExp('(?:no|not|remove|drop|cancel|delete|exclude|without|don\'?t\\s+want|instead\\s+of|ayaw|dili|wag|tangtanga|tanggalin)\\s+(?:the\\s+)?' + namePattern, 'i');
                if (negRegex.test(rawMessage)) {
                    removedIds.add(String(a.id));
                }
            });
            if (removedIds.size > 0) {
                removedAnyAmenity = true;
                bookingDraft.amenities = bookingDraft.amenities.filter(am => !removedIds.has(String(am.id)));
                if (bookingDraft.tentativeAmenities && Array.isArray(bookingDraft.tentativeAmenities)) {
                    bookingDraft.tentativeAmenities = bookingDraft.tentativeAmenities.filter(name => {
                        const m = cachedAmenities.find(ca => ca.name === name);
                        return !m || !removedIds.has(String(m.id));
                    });
                    bookingDraft.tentativeAmenity = bookingDraft.tentativeAmenities.join(', ');
                }
                bookingDraft.amenity = bookingDraft.amenities.length > 0 ? bookingDraft.amenities[0] : null;
                saveBookingDraft();
            }
        }

        const isExplicitAdd = /\b(?:add\s+(?:more|another|additional)?|dugang|dagdag|plus|also)\b/i.test(lower)
            && !/\b(?:can\s+u|pwede\s+ba|pwede\s+kaha|is\s+it|\?)\b/i.test(lower);
        const isExplicitSwitch = (/\b(?:switch\s+(?:to)?|change\s+to|palit|replace|instead)\b/i.test(lower) || /\b(?:keep\s+only|just\s+keep)\b/i.test(lower) || removedAnyAmenity)
            && !/\b(?:can\s+u|pwede\s+ba|pwede\s+kaha|is\s+it|\?)\b/i.test(lower);

        // Detect explicit swap pattern: "change [the] A into/to B", "replace A with B", etc.
        const swapRegex = /\b(?:change|replace|switch|swap|palita|palitan)\s+(?:the\s+|ang\s+)?(.+?)\s+(?:into|with|to|ug|ng)\s+(.+?)(?:pls|please|\.|\!|\?|$)/i;
        const swapMatch = rawMessage.match(swapRegex);
        let isSwapAction = false;
        if (swapMatch && cachedAmenities && Array.isArray(cachedAmenities)) {
            const findAmenity = (snippet) => {
                const m = snippet.match(/\b(payag|a-?house|cottage)\s*(\d+)\b/i);
                if (m) {
                    const cat = m[1].toLowerCase().replace(/[-\s]/g, '');
                    const target = (cat.includes('house') ? 'ahouse' : cat) + m[2];
                    return cachedAmenities.find(a => a.name.toLowerCase().replace(/[-\s]/g, '') === target);
                }
                if (/function\s*hall/i.test(snippet)) {
                    return cachedAmenities.find(a => /function\s*hall/i.test(a.name));
                }
                return null;
            };

            const fromAm = findAmenity(swapMatch[1]);
            const toAm = findAmenity(swapMatch[2]);
            if (fromAm && toAm) {
                isSwapAction = true;
                bookingDraft.active = true;
                const fromId = String(fromAm.id);
                if (bookingDraft.amenities && bookingDraft.amenities.length > 0) {
                    let swapped = false;
                    const alreadyHasTo = bookingDraft.amenities.some(a => String(a.id) === String(toAm.id));
                    for (let i = 0; i < bookingDraft.amenities.length; i++) {
                        if (String(bookingDraft.amenities[i].id) === fromId || bookingDraft.amenities[i].name.toLowerCase().includes(fromAm.name.toLowerCase())) {
                            bookingDraft.amenities[i] = toAm;
                            swapped = true;
                            break;
                        }
                    }
                    if (!swapped && !alreadyHasTo) {
                        bookingDraft.amenities.push(toAm);
                    }
                    const seenSwapIds = new Set();
                    bookingDraft.amenities = bookingDraft.amenities.filter(a => {
                        const k = String(a.id);
                        if (seenSwapIds.has(k)) return false;
                        seenSwapIds.add(k);
                        return true;
                    });
                } else {
                    bookingDraft.amenities = [toAm];
                }
                bookingDraft.amenity = bookingDraft.amenities[0];
                bookingDraft.tentativeAmenity = null;
                bookingDraft.tentativeAmenities = null;
                saveBookingDraft();
            }
        }

        if (!isSwapAction && (/(?:cottage|payag|a-?\s*h+ouse|cabin|function\s*hall|hall)\s*\d*/i.test(lower) || /\b(?:kanang\s+|number\s+|unit\s+|ang\s+)?([1-8])\s*(?:nalang|lang|nalng)?\b/i.test(lower))) {
            const isTentativeAm = /\b(?:think|better|right\??|what\s+about|how\s+about|is\s+it\s+good|availab|pwede\s+ba|pwede\s+kaha|magkano|how\s+much|pila|unsa|ano|\?|siguro|tingin\s+mo|nindot\s+ba|can\s+u\s+add|add\s+more|like|image|images|photo|photos|pic|pics|picture|pictures|looks?\s+like|see\s+the|show\s+me)\b/i.test(lower)
                || (!isExplicitSwitch && !isExplicitAdd && !/\b(?:yes|sure|reserve|book|want|i\s+want|we\s+want|give\s+me|pick|select|avail|choose|i'?ll\s+take|i\s+will\s+take|let'?s\s+go\s+with|confirm(?:ed)?|kunin\s+ko|i-?reserve|kuhaon|pilion|add\s+(?:cottage|payag|a-?house|it)|switch\s+to)\b/i.test(lower));

            if (cachedAmenities && Array.isArray(cachedAmenities)) {
                const cleanLower = lower.replace(/[-\s]/g, '');
                let foundMatches = [];
                const seenIds = new Set();

                // Direct clean name match
                cachedAmenities.forEach(a => {
                    const cleanAm = a.name.toLowerCase().replace(/[-\s]/g, '');
                    if (cleanLower.includes(cleanAm) && !seenIds.has(String(a.id))) {
                        seenIds.add(String(a.id));
                        foundMatches.push(a);
                    }
                });

                // Shorthand list match like "cottage 1 and 2", "payag 3, 4"
                const shorthandRegex = /\b(payag|a-?house|cottage)\s*(\d+)\s*(?:and|&|,|\+)\s*(\d+)\b/gi;
                let sm;
                while ((sm = shorthandRegex.exec(lower)) !== null) {
                    const cat = sm[1].toLowerCase().replace(/[-\s]/g, '');
                    const n1 = sm[2];
                    const n2 = sm[3];
                    [n1, n2].forEach(num => {
                        const target = (cat.includes('house') ? 'ahouse' : cat) + num;
                        const match = cachedAmenities.find(a => a.name.toLowerCase().replace(/[-\s]/g, '') === target);
                        if (match && !seenIds.has(String(match.id))) {
                            seenIds.add(String(match.id));
                            foundMatches.push(match);
                        }
                    });
                }

                // Shorthand unit picking when a category is in active context (e.g. "kanang 4 nalang")
                if (foundMatches.length === 0) {
                    const unitMatch = lower.match(/\b(?:kanang\s+|number\s+|unit\s+|ang\s+)?([1-8])\s*(?:nalang|lang|nalng)?\b/i);
                    if (unitMatch) {
                        const unitNum = unitMatch[1];
                        let activeCat = bookingDraft.tentativeCategory || '';
                        if (!activeCat && bookingDraft.tentativeAmenity) {
                            if (/cottage/i.test(bookingDraft.tentativeAmenity)) activeCat = 'cottage';
                            else if (/payag/i.test(bookingDraft.tentativeAmenity)) activeCat = 'payag';
                            else if (/a-?house/i.test(bookingDraft.tentativeAmenity)) activeCat = 'ahouse';
                        }
                        if (!activeCat && chatbotMessages) {
                            const lastBotBubble = chatbotMessages.querySelector('.chatbot-message--bot:last-of-type, .bot-message:last-of-type, [data-role="assistant"]:last-of-type');
                            const botText = lastBotBubble?.textContent || '';
                            if (/cottage/i.test(botText)) activeCat = 'cottage';
                            else if (/payag/i.test(botText)) activeCat = 'payag';
                            else if (/a-?house/i.test(botText)) activeCat = 'ahouse';
                        }
                        if (activeCat) {
                            const target = (activeCat.includes('house') ? 'ahouse' : activeCat) + unitNum;
                            const match = cachedAmenities.find(a => a.name.toLowerCase().replace(/[-\s]/g, '') === target);
                            if (match && !seenIds.has(String(match.id))) {
                                seenIds.add(String(match.id));
                                foundMatches.push(match);
                            }
                        }
                    }
                }

                // Filter out any match that is negated in rawMessage
                foundMatches = foundMatches.filter(a => {
                    const namePattern = a.name.replace(/[-]/g, '\\s*[-]?\\s*');
                    const negRegex = new RegExp('(?:no|not|remove|drop|cancel|delete|exclude|without|don\'?t\\s+want|instead\\s+of|ayaw|dili|wag|tangtanga|tanggalin)\\s+(?:the\\s+)?' + namePattern, 'i');
                    return !negRegex.test(rawMessage);
                });

                if (foundMatches.length > 0) {
                    if (isTentativeAm && !isExplicitAdd && !isExplicitSwitch) {
                        bookingDraft.active = true;
                        bookingDraft.tentativeAmenities = foundMatches.map(m => m.name);
                        bookingDraft.tentativeAmenity = foundMatches.map(m => m.name).join(', ');
                        saveBookingDraft();
                    } else if (hasExistingAmenities && (isExplicitAdd || bookingDraft.amenityConflict)) {
                        bookingDraft.active = true;
                        foundMatches.forEach(m => {
                            if (!bookingDraft.amenities.some(a => String(a.id) === String(m.id))) {
                                bookingDraft.amenities.push(m);
                            }
                        });
                        bookingDraft.amenity = bookingDraft.amenities[0];
                        bookingDraft.tentativeAmenity = null;
                        bookingDraft.tentativeAmenities = null;
                        saveBookingDraft();
                    } else if (hasExistingAmenities && isExplicitSwitch) {
                        const wantsReplaceAll = /\b(?:replace\s+all|all\s+of\s+them|them\s+all|everything|keep\s+only|just\s+keep)\b/i.test(lower);
                        if (wantsReplaceAll || bookingDraft.amenities.length === 1) {
                            bookingDraft.active = true;
                            bookingDraft.amenities = foundMatches;
                            bookingDraft.amenity = foundMatches[0];
                            bookingDraft.tentativeAmenity = null;
                            bookingDraft.tentativeAmenities = null;
                            saveBookingDraft();
                        }
                        // If >1 existing amenities and user didn't specify "all" or a 1-to-1 swap, keep existing amenities and let backend ask for clarification
                    } else if (hasExistingAmenities) {
                        // Do not silently wipe existing amenities when picking another; let backend clarify or append
                    } else {
                        bookingDraft.active = true;
                        bookingDraft.amenities = foundMatches;
                        bookingDraft.amenity = foundMatches[0];
                        bookingDraft.tentativeAmenity = null;
                        bookingDraft.tentativeAmenities = null;
                        if (!bookingDraft.startDate) {
                            bookingDraft.step = 'date_slot';
                        } else if (!bookingDraft.guest?.name || !bookingDraft.guest?.phone || !bookingDraft.guest?.email || !bookingDraft.guest?.guests_count) {
                            bookingDraft.step = 'guest_info';
                        }
                        saveBookingDraft();
                    }
                }
            }
        } else if (bookingDraft.tentativeAmenities?.length || bookingDraft.tentativeAmenity) {
            const isAgreeToView = /(?:show|view|pakita|patingin)/i.test(lower);
            const isAddConfirm = /\b(?:add(?:\s+it)?|yes\s+add|dugang|dagdag|both|together)\b/i.test(lower) && !isAgreeToView;
            const isSwitchConfirm = /\b(?:switch(?:\s+to\s+it)?|change(?:\s+to\s+it)?|palit|replace|instead)\b/i.test(lower) && !isAgreeToView;
            const hasPhoneInMsg = /(?:(?:\+?63\s*9|09)\d{2}[\s\-]?\d{3}[\s\-]?\d{4}|\b(?:09|639)\d{9}\b)/.test(rawMessage);
            const hasEmailInMsg = /\b[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}\b/.test(rawMessage);
            const hasAffirmation = /\b(?:yes+|yep|yeah|yea|yup|yeap|sure|surely|ok(?:ay)?|k|okie|alright|all\s+right|good|that'?s\s+good|sounds?\s+good|looks?\s+good|all\s+good|great|nice|perfect|sige|cge|ge|g|oo|opo|proceed|reserve(?:\s+both|\s+it)?|book(?:\s+both|\s+it)?|both|yes\s+both|confirm(?:ed)?|let'?s\s+go|go\s+with|go|go\s+ahead|i'?ll\s+take|we'?ll\s+take|kunin\s+ko|kuhaon|pilion|lock\s+in|locked\s*in|correct|right|exactly|pwede|can\s+u\s+set\s+it\s+up(?:\s+now)?|can\s+you\s+set\s+it\s+up(?:\s+now)?|set\s+it\s+up(?:\s+now)?|set\s+this\s+up|please\s+do|let'?s\s+do\s+(?:that|it)|make\s+the\s+reservation)\b/i.test(lower);
            const isGeneralConfirm = (hasAffirmation || hasPhoneInMsg || hasEmailInMsg) && !isAgreeToView;

            if ((isAddConfirm || isSwitchConfirm || isGeneralConfirm) && cachedAmenities && Array.isArray(cachedAmenities)) {
                const targetNames = bookingDraft.tentativeAmenities && bookingDraft.tentativeAmenities.length > 0
                    ? bookingDraft.tentativeAmenities
                    : (bookingDraft.tentativeAmenity ? bookingDraft.tentativeAmenity.split(',').map(s => s.trim()) : []);

                const confirmedMatches = cachedAmenities.filter(a => {
                    const cleanAm = a.name.toLowerCase().replace(/[-\s]/g, '');
                    return targetNames.some(tn => cleanAm === tn.toLowerCase().replace(/[-\s]/g, ''));
                });

                if (confirmedMatches.length > 0) {
                    bookingDraft.active = true;
                    if (hasExistingAmenities && isAddConfirm) {
                        confirmedMatches.forEach(m => {
                            if (!bookingDraft.amenities.some(a => String(a.id) === String(m.id))) {
                                bookingDraft.amenities.push(m);
                            }
                        });
                    } else {
                        bookingDraft.amenities = confirmedMatches;
                    }
                    bookingDraft.amenity = bookingDraft.amenities[0];
                    bookingDraft.tentativeAmenity = null;
                    bookingDraft.tentativeAmenities = null;
                    if (!bookingDraft.startDate) {
                        bookingDraft.step = 'date_slot';
                    } else if (!bookingDraft.guest?.name || !bookingDraft.guest?.phone || !bookingDraft.guest?.email || !bookingDraft.guest?.guests_count) {
                        bookingDraft.step = 'guest_info';
                    }
                    saveBookingDraft();
                }
            }
        }

        // Secretly extract Guest Details if present
        const guestInfo = parseGuestInfoFromText(rawMessage);
        if (guestInfo) {
            // If contact details are provided while tentative amenities exist, automatically finalize them!
            if ((bookingDraft.tentativeAmenities?.length || bookingDraft.tentativeAmenity) && (guestInfo.phone || guestInfo.email || guestInfo.name)) {
                const targetNames = bookingDraft.tentativeAmenities && bookingDraft.tentativeAmenities.length > 0
                    ? bookingDraft.tentativeAmenities
                    : (bookingDraft.tentativeAmenity ? bookingDraft.tentativeAmenity.split(',').map(s => s.trim()) : []);
                const confirmedMatches = cachedAmenities && Array.isArray(cachedAmenities)
                    ? cachedAmenities.filter(a => targetNames.some(tn => a.name.toLowerCase().replace(/[-\s]/g, '') === tn.toLowerCase().replace(/[-\s]/g, '')))
                    : [];
                if (confirmedMatches.length > 0) {
                    bookingDraft.amenities = confirmedMatches;
                    bookingDraft.amenity = confirmedMatches[0];
                    bookingDraft.tentativeAmenity = null;
                    bookingDraft.tentativeAmenities = null;
                }
            }

            const isExplicitNameChange = /\b(?:(?:change|update|edit|correct|recorrect|fix|replace|palitan|baguhin|ilisi|usba)\s+(?:the\s+|my\s+|ang\s+)?(?:name|ngalan|pangalan)|wrong\s+name|misspelled\s+(?:my\s+)?name|my\s+name\s+is(?:\s+actually)?|actually,?\s+(?:my\s+name\s+is|i'?m|i\s+am)|call\s+me|ako\s*(?:po)?\s*(?:diay)?\s+si|pangalan\s*ko\s*(?:ay|si)|ngalan\s*nako\s*(?:kay|si))\b/i.test(rawMessage);
            if (guestInfo.name && (!bookingDraft.guest?.name || isExplicitNameChange)) {
                bookingDraft.guest.name = guestInfo.name;
            }
            if (guestInfo.phone) bookingDraft.guest.phone = guestInfo.phone;
            if (guestInfo.email) bookingDraft.guest.email = guestInfo.email;
            if (guestInfo.count) bookingDraft.guest.guests_count = guestInfo.count;
            const hasAllGuestInfo = Boolean(
                bookingDraft.guest?.name &&
                bookingDraft.guest?.phone &&
                bookingDraft.guest?.email &&
                bookingDraft.guest?.guests_count &&
                Number(bookingDraft.guest?.guests_count) > 0
            );

            if (!bookingDraft.startDate) {
                bookingDraft.step = 'date_slot';
            } else if (hasAllGuestInfo && bookingDraft.amenities && bookingDraft.amenities.length > 0) {
                bookingDraft.step = 'payment';
            } else if (bookingDraft.amenities && bookingDraft.amenities.length > 0) {
                bookingDraft.step = 'guest_info';
            }
            saveBookingDraft();
        }

        // If in payment step and user says "proceed to payment" or "pay" (STRICTLY only if all guest details are completed)
        const canProceedPayment = Boolean(
            bookingDraft.guest?.name &&
            bookingDraft.guest?.phone &&
            bookingDraft.guest?.email &&
            bookingDraft.guest?.guests_count &&
            Number(bookingDraft.guest?.guests_count) > 0
        );
        if ((bookingDraft.step === 'payment' || bookingDraft.step === 'review') && canProceedPayment && !bookingDraft.amenityConflict && Array.isArray(bookingDraft.amenities) && bookingDraft.amenities.length > 0 && /^(?:proceed|pay|bayad|sige|proceed\s+to\s+payment|downpayment)\b/i.test(rawMessage.trim())) {
            initiateXenditPayment();
            return;
        }

        // Forward to AI Concierge!
        sendMessagePayloadToBot(rawMessage);
    });
});
