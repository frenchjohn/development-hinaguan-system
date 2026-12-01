function initStaffChatbot() {
    const chatbotWidget = document.getElementById('chatbotWidget');
    const chatbotToggle = document.getElementById('chatbotToggle');
    const chatbotWindow = document.getElementById('chatbotWindow');
    const chatbotClose = document.getElementById('chatbotClose');
    const chatbotForm = document.getElementById('chatbotForm');
    const chatbotInput = document.getElementById('chatbotInput');
    const chatbotMessages = document.getElementById('chatbotMessages');
    const chatbotSend = document.getElementById('chatbotSend');
    const chatbotClear = document.getElementById('chatbotClear');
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

    // Proactive Speech Bubble Elements
    const chatbotProactiveBubble = document.getElementById('chatbotProactiveBubble');
    const proactiveHeadline = document.getElementById('proactiveHeadline');
    const proactiveMessageText = document.getElementById('proactiveMessageText');
    const proactiveFollowupText = document.getElementById('proactiveFollowupText');
    const proactiveActionBtn = document.getElementById('proactiveActionBtn');
    const proactiveActionLabel = document.getElementById('proactiveActionLabel');
    const proactiveNevermindBtn = document.getElementById('proactiveNevermindBtn');
    const proactiveCloseIcon = document.getElementById('proactiveCloseIcon');

    let currentProactiveData = null;

    if (!chatbotWidget || !chatbotToggle || !chatbotWindow) return;
    if (chatbotWidget.__staffChatbotInitialized) return;
    chatbotWidget.__staffChatbotInitialized = true;

    // Escape HTML to prevent XSS
    const escapeHtml = (text) => {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    };

    const CONFUSED_FALLBACK = "I'm sorry, i couldnt understand and im confuse can you state it again";
    const sanitizeChatbotContent = (text) => {
        if (!text) return '';
        if (/(?:user\s+safety|response\s+safety)/i.test(text)) {
            return CONFUSED_FALLBACK;
        }
        return text;
    };

    // Format bot responses with clean markdown rendering (including tables)
    const formatBotMessage = (text) => {
        const cleanText = sanitizeChatbotContent(text).replace(/\[PDF_REPORT\][\s\S]*?\[\/PDF_REPORT\]/gi, '').trim();
        let formatted = escapeHtml(cleanText);

        // Convert Markdown tables into clean HTML tables
        formatted = formatted.replace(/(?:^\|.+\|\r?\n\|[\s:|\-]+\|\r?\n(?:\|.+\|(?:\r?\n|$))+)/gm, (tableBlock) => {
            const lines = tableBlock.trim().split(/\r?\n/).filter(Boolean);
            if (lines.length < 2) return tableBlock;
            const parseRow = (line) => line.replace(/^\||\|$/g, '').split('|').map(c => c.trim());
            const headers = parseRow(lines[0]);
            const bodyLines = lines.slice(2);
            const thead = `<thead><tr>${headers.map(h => `<th class="bg-emerald-800 text-white px-2.5 py-1.5 font-semibold whitespace-nowrap border-b border-emerald-900">${h}</th>`).join('')}</tr></thead>`;
            const tbody = `<tbody>${bodyLines.map((rowLine, idx) => {
                const cells = parseRow(rowLine);
                const bg = idx % 2 === 1 ? 'bg-emerald-50/40 dark:bg-white/[0.03]' : 'bg-white dark:bg-transparent';
                return `<tr class="${bg}">${headers.map((_, i) => `<td class="px-2.5 py-1.5 border-b border-slate-200/70 dark:border-white/10 align-top">${cells[i] ?? ''}</td>`).join('')}</tr>`;
            }).join('')}</tbody>`;
            return `<div class="my-2 overflow-x-auto rounded-lg border border-slate-200 dark:border-white/15"><table class="staff-chat-table w-full text-left text-[11px] border-collapse">${thead}${tbody}</table></div>`;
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
        formatted = formatted.replace(/<\/div>\n/g, '</div>').replace(/\n/g, '<br>');
        return formatted;
    };

    const getCsrfToken = () => {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || document.querySelector('input[name="_token"]')?.value
            || '';
    };

    // Load window state (open / model preference) from localStorage
    const loadPreferences = () => {
        try {
            const saved = localStorage.getItem('staffChatbotPrefs');
            if (saved) {
                return JSON.parse(saved);
            }
        } catch (e) {
            console.error('Error loading chatbot prefs:', e);
        }
        return { isOpen: false, selectedModel: null };
    };

    const savePreferences = (isOpen, selectedModel) => {
        try {
            localStorage.setItem('staffChatbotPrefs', JSON.stringify({ isOpen, selectedModel }));
        } catch (e) {
            console.error('Error saving chatbot prefs:', e);
        }
    };

    const prefs = loadPreferences();
    let isOpen = prefs.isOpen || false;
    let selectedModel = prefs.selectedModel || null;
    let conversationCleared = false;
    let isClearingConversation = false;
    let clearArmTimer = null;
    let messages = [];
    const defaultInputPlaceholder = chatbotInput?.getAttribute('placeholder') || '';

    const setClearingState = (clearing) => {
        isClearingConversation = clearing;
        if (chatbotInput) {
            chatbotInput.disabled = clearing;
            if (clearing) {
                chatbotInput.setAttribute('placeholder', 'Clearing conversation...');
            } else {
                chatbotInput.setAttribute('placeholder', defaultInputPlaceholder);
            }
        }
        if (chatbotSend) chatbotSend.disabled = clearing;
        if (chatbotClear) chatbotClear.disabled = clearing;
        document.querySelectorAll('[data-quick-reply]').forEach((chip) => {
            chip.disabled = clearing;
        });

        if (clearing && chatbotMessages) {
            if (chatbotQuick) chatbotQuick.hidden = true;
            chatbotMessages.innerHTML = `
                <div class="flex flex-col items-center justify-center gap-2 py-10 text-xs text-slate-500">
                    <span class="inline-block h-5 w-5 animate-spin rounded-full border-2 border-emerald-600 border-t-transparent"></span>
                    <span>Clearing conversation...</span>
                </div>
            `;
        }
    };

    const getBotLogoUrl = () => {
        return chatbotWidget?.getAttribute('data-logo')
            || document.querySelector('.chatbot-avatar img')?.src
            || '/storage/design_images/main_logo.jpeg';
    };

    // Add message to chat UI
    const addMessage = (content, isBot = true, modelTag = null, pdfMeta = null) => {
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

            const contentEl = messageDiv.querySelector('.chatbot-message__content');
            if (contentEl && pdfMeta?.pdf_url) {
                const actionWrap = document.createElement('div');
                actionWrap.className = 'mt-2.5 flex flex-wrap gap-2';
                const previewLink = document.createElement('a');
                previewLink.href = pdfMeta.pdf_url;
                previewLink.target = '_blank';
                previewLink.rel = 'noopener noreferrer';
                previewLink.className = 'inline-flex items-center gap-1.5 rounded-lg bg-[#155e3c] px-3 py-1.5 text-xs font-semibold text-white no-underline shadow-xs transition hover:bg-[#114b30]';
                previewLink.innerHTML = `<i class="bi bi-file-earmark-pdf-fill"></i><span>Preview PDF${pdfMeta.pdf_title ? ': ' + escapeHtml(pdfMeta.pdf_title) : ''}</span>`;
                actionWrap.appendChild(previewLink);
                contentEl.appendChild(actionWrap);
            } else if (contentEl && contentEl.querySelector('table.staff-chat-table')) {
                const tableEl = contentEl.querySelector('table.staff-chat-table');
                const exportWrap = document.createElement('div');
                exportWrap.className = 'mt-2 flex flex-wrap gap-2';
                const exportBtn = document.createElement('button');
                exportBtn.type = 'button';
                exportBtn.className = 'inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-emerald-700/30 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-900 transition hover:bg-emerald-100 dark:border-emerald-400/30 dark:bg-emerald-950/40 dark:text-emerald-200';
                exportBtn.innerHTML = '<i class="bi bi-file-earmark-pdf"></i><span>Preview PDF</span>';
                exportBtn.addEventListener('click', async () => {
                    const columns = Array.from(tableEl.querySelectorAll('thead th')).map(th => th.textContent.trim());
                    const rows = Array.from(tableEl.querySelectorAll('tbody tr')).map(tr =>
                        Array.from(tr.querySelectorAll('td')).map(td => td.textContent.trim())
                    );
                    if (!columns.length) return;
                    const origHtml = exportBtn.innerHTML;
                    exportBtn.disabled = true;
                    exportBtn.innerHTML = '<span>Generating PDF...</span>';
                    try {
                        const res = await fetch('/chatbot/pdf/export', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': getCsrfToken(),
                                'Accept': 'application/pdf',
                            },
                            body: JSON.stringify({
                                title: 'Hinaguan Nature Park - Staff Report',
                                columns,
                                rows,
                            }),
                        });
                        if (!res.ok) throw new Error('Export failed');
                        const blob = await res.blob();
                        const url = URL.createObjectURL(blob);
                        window.open(url, '_blank', 'noopener,noreferrer');
                    } catch (err) {
                        console.error('Table PDF export failed:', err);
                        alert('Unable to preview PDF right now.');
                    } finally {
                        exportBtn.disabled = false;
                        exportBtn.innerHTML = origHtml;
                    }
                });
                exportWrap.appendChild(exportBtn);
                contentEl.appendChild(exportWrap);
            }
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
    };

    const showWelcomeMessage = () => {
        chatbotMessages.innerHTML = '';
        chatbotWidget.classList.remove('is-conversation');
        addMessage('Hello! I\'m Bren, your Bren AI Assistant for staff operations. I can walk you through check-ins, guest records, reservations, and park operations. How can I help your shift today?', true);
    };

    // Load database history
    const loadDatabaseHistory = async () => {
        try {
            const res = await fetch('/chatbot/history', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            if (res.ok) {
                const data = await res.json();
                const dbMessages = data.messages || [];
                if (dbMessages.length > 0) {
                    chatbotMessages.innerHTML = '';
                    chatbotWidget.classList.add('is-conversation');
                    messages = dbMessages;
                    dbMessages.forEach((msg) => {
                        addMessage(msg.content, msg.isBot, null, msg.pdf_url ? { pdf_url: msg.pdf_url, pdf_title: msg.pdf_title } : null);
                    });
                } else {
                    showWelcomeMessage();
                }
            }
        } catch (e) {
            console.error('Failed to load staff chatbot history from database:', e);
        }
    };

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
        }, 300);
    }

    // Restore selected model
    const modelSelect = document.getElementById('chatbotModel');
    if (modelSelect) {
        if (selectedModel) {
            modelSelect.value = selectedModel;
        }
        if (!modelSelect.value) {
            modelSelect.value = 'gpt-6-luna';
        }
        selectedModel = modelSelect.value;
        savePreferences(isOpen, selectedModel);
    }

    modelSelect?.addEventListener('change', (e) => {
        selectedModel = e.target.value;
        savePreferences(isOpen, selectedModel);
    });

    // Model selector toggle / hide handlers
    const modelSelector = document.getElementById('chatbotModelSelector');
    const modelHideBtn = document.getElementById('chatbotModelHide');
    modelHideBtn?.addEventListener('click', () => {
        if (modelSelector) {
            modelSelector.hidden = true;
        }
    });

    const currentUserId = chatbotWidget?.getAttribute('data-user-id') || '0';
    const storageKeyDismissed = `staff_chatbot_proactive_dismissed_${currentUserId}`;
    const storageKeyResId = `staff_last_announced_res_id_${currentUserId}`;
    const storageKeyAnnouncedKeys = `staff_announced_keys_${currentUserId}`;

    // Dismiss Proactive Speech Bubble
    const dismissProactiveBubble = () => {
        if (!chatbotProactiveBubble || chatbotProactiveBubble.hidden) return;
        chatbotProactiveBubble.classList.add('is-hiding');
        sessionStorage.setItem(storageKeyDismissed, Date.now().toString());
        setTimeout(() => {
            chatbotProactiveBubble.hidden = true;
            chatbotProactiveBubble.classList.remove('is-hiding');
        }, 280);
    };

    // Show Proactive Speech Bubble
    const showProactiveBubble = (data) => {
        if (!chatbotProactiveBubble || isOpen) return;
        currentProactiveData = data;
        if (proactiveHeadline) proactiveHeadline.textContent = data.headline || 'Notice';
        if (proactiveMessageText) proactiveMessageText.textContent = data.message || '';
        if (proactiveFollowupText) proactiveFollowupText.textContent = data.follow_up || '';
        if (proactiveActionLabel) proactiveActionLabel.textContent = data.action_button_text || 'Explore';
        chatbotProactiveBubble.hidden = false;
    };

    // Check & trigger proactive AI greeting
    const checkProactiveGreeting = async (force = false) => {
        if (isOpen && !force) return;
        
        if (force) {
            sessionStorage.removeItem(storageKeyDismissed);
        }

        const lastDismissed = sessionStorage.getItem(storageKeyDismissed);
        const now = Date.now();
        if (!force && lastDismissed && (now - parseInt(lastDismissed, 10)) < 180000) {
            return; // 3 minute cooldown after user dismissal
        }

        const lastAnnounced = sessionStorage.getItem(storageKeyResId) || '0';
        const announcedKeysRaw = sessionStorage.getItem(storageKeyAnnouncedKeys) || '';
        const url = `/chatbot/proactive?last_announced_res_id=${encodeURIComponent(lastAnnounced)}&announced_keys=${encodeURIComponent(announcedKeysRaw)}${force ? '&force=1' : ''}`;

        try {
            const res = await fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            if (res.ok) {
                const data = await res.json();
                if (Array.isArray(data.announced_keys)) {
                    sessionStorage.setItem(storageKeyAnnouncedKeys, data.announced_keys.join(','));
                } else if (data.announced_key) {
                    const keysSet = new Set(announcedKeysRaw.split(',').filter(Boolean));
                    keysSet.add(data.announced_key);
                    sessionStorage.setItem(storageKeyAnnouncedKeys, Array.from(keysSet).join(','));
                }
                if (data.announced_res_id) {
                    sessionStorage.setItem(storageKeyResId, data.announced_res_id.toString());
                }
                if (data.has_message) {
                    showProactiveBubble(data);
                    // Ensure it is in the chat list as well
                    const fullSpeech = data.full_speech || `${data.message}\n\n${data.follow_up}`;
                    const exists = messages.some(m => m.content === fullSpeech);
                    if (!exists) {
                        addMessage(fullSpeech, true);
                        messages.push({ content: fullSpeech, isBot: true });
                        chatbotWidget.classList.add('is-conversation');
                    }
                }
            }
        } catch (e) {
            console.debug('Staff proactive greeting check skipped:', e);
        }
    };

    window.checkStaffChatbotProactive = checkProactiveGreeting;
    window.addEventListener('activity:new', () => checkProactiveGreeting(true));

    // Toggle chatbot window
    const toggleChatbot = () => {
        isOpen = !isOpen;
        chatbotWindow.hidden = !isOpen;
        chatbotWidget?.classList.toggle('is-open', isOpen);
        chatbotToggle.setAttribute('aria-expanded', isOpen);
        chatbotToggle.setAttribute('aria-label', isOpen ? 'Close chatbot' : 'Open chatbot');
        
        if (isOpen) {
            if (window.innerWidth <= 640 && window.visualViewport) {
                chatbotWindow.style.height = `${window.visualViewport.height}px`;
            }
            dismissProactiveBubble();
            chatbotInput.focus();
            setTimeout(() => {
                if (chatbotMessages) {
                    chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
                }
            }, 50);
        } else {
            chatbotWindow.style.height = '';
        }
        
        savePreferences(isOpen, selectedModel);
    };

    if (window.visualViewport) {
        const updateMobileViewportHeight = () => {
            if (!isOpen) return;
            if (window.innerWidth <= 640) {
                chatbotWindow.style.height = `${window.visualViewport.height}px`;
                if (chatbotMessages) chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
            } else {
                chatbotWindow.style.height = '';
            }
        };
        window.visualViewport.addEventListener('resize', updateMobileViewportHeight);
        window.visualViewport.addEventListener('scroll', updateMobileViewportHeight);
    }

    chatbotToggle?.addEventListener('click', toggleChatbot);
    chatbotClose?.addEventListener('click', toggleChatbot);

    // Proactive bubble button listeners
    proactiveNevermindBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        dismissProactiveBubble();
    });

    proactiveCloseIcon?.addEventListener('click', (e) => {
        e.stopPropagation();
        dismissProactiveBubble();
    });

    proactiveActionBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        const prompt = currentProactiveData?.quick_action_prompt;
        dismissProactiveBubble();
        if (!isOpen) toggleChatbot();
        if (prompt && chatbotInput && chatbotForm) {
            chatbotInput.value = prompt;
            setTimeout(() => {
                if (typeof chatbotForm.requestSubmit === 'function') {
                    chatbotForm.requestSubmit();
                } else {
                    chatbotForm.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
                }
            }, 150);
        }
    });

    chatbotProactiveBubble?.querySelector('.chatbot-proactive-bubble__body')?.addEventListener('click', () => {
        dismissProactiveBubble();
        if (!isOpen) toggleChatbot();
    });

    // Delete conversation confirmation modal workflow
    const chatbotDeleteModal = document.getElementById('chatbotDeleteModal');
    const chatbotCancelDelete = document.getElementById('chatbotCancelDelete');
    const chatbotConfirmDelete = document.getElementById('chatbotConfirmDelete');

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
        if (e.target === chatbotDeleteModal) {
            closeDeleteModal();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && chatbotDeleteModal && !chatbotDeleteModal.hidden) {
            closeDeleteModal();
        }
    });

    chatbotConfirmDelete?.addEventListener('click', async () => {
        if (isClearingConversation) return;
        closeDeleteModal();
        conversationCleared = true;
        messages = [];
        setClearingState(true);

        try {
            await fetch('/chatbot/clear', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({}),
                __skipBusy: true,
            });
        } catch (e) {
            console.error('Error clearing chatbot history in database:', e);
        } finally {
            setClearingState(false);
        }

        showWelcomeMessage();
        showQuickChips();
        chatbotInput?.focus();
    });

    // Quick-reply chips: send the preset question
    document.querySelectorAll('[data-quick-reply]').forEach((chip) => {
        chip.addEventListener('click', () => {
            if (isClearingConversation || !chatbotInput || !chatbotForm) return;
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
        if (e.key === 'Escape' && isOpen) {
            toggleChatbot();
        }
    });

    // Show typing indicator
    const showTyping = () => {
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

    // Remove typing indicator
    const hideTyping = () => {
        const typingDiv = document.getElementById('chatbotTyping');
        if (typingDiv) {
            typingDiv.remove();
        }
        if (chatbotWidget.classList.contains('is-conversation')) {
            hideQuickChipsWithIdleReset();
        }
    };

    // Handle form submission
    chatbotForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (isClearingConversation) return;
        
        const message = chatbotInput.value.trim();
        if (!message) return;

        // Command to show/toggle AI Model selector
        if (message.toLowerCase() === '/aimodel') {
            chatbotInput.value = '';
            if (modelSelector) {
                modelSelector.hidden = !modelSelector.hidden;
            }
            return;
        }
        
        const modelSelect = document.getElementById('chatbotModel');
        const activeModel = modelSelect ? modelSelect.value : 'gpt-6-luna';
        
        // Add user message to UI immediately
        addMessage(message, false);
        messages.push({ content: message, isBot: false });
        chatbotInput.value = '';
        
        chatbotWidget.classList.add('is-conversation');
        conversationCleared = false;
        hideQuickChipsWithIdleReset();
        
        showTyping();
        chatbotSend.disabled = true;
        
        try {
            const response = await fetch('/chatbot', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    message,
                    model: activeModel
                }),
                __skipBusy: true,
            });
            
            const data = await response.json();
            
            hideTyping();
            
            if (conversationCleared) return;
            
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
                addMessage(data.reply, true, data.active_model, data.pdf_url ? { pdf_url: data.pdf_url, pdf_title: data.pdf_title } : null);
                messages.push({ content: data.reply, isBot: true });
            } else {
                addMessage('I apologize, but I encountered an error. Please try again.', true);
            }
        } catch (error) {
            console.error('Chatbot error:', error);
            hideTyping();
            if (conversationCleared) return;
            addMessage('I apologize, but the service is temporarily unavailable. Please try again later.', true);
        } finally {
            chatbotSend.disabled = isClearingConversation;
            if (!isClearingConversation) {
                chatbotInput.focus();
            }
        }
    });

    // Fetch conversation from database and check proactive greeting
    loadDatabaseHistory().then(() => {
        setTimeout(() => {
            checkProactiveGreeting();
        }, 2200);
    });

    // Periodic proactive check every 90 seconds
    if (window.__staffChatbotInterval) {
        clearInterval(window.__staffChatbotInterval);
    }
    window.__staffChatbotInterval = setInterval(() => {
        if (document.visibilityState === 'visible' && !isOpen) {
            checkProactiveGreeting();
        }
    }, 90000);
}

window.initStaffChatbot = initStaffChatbot;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initStaffChatbot);
} else {
    initStaffChatbot();
}

window.addEventListener('spa:navigated', () => {
    initStaffChatbot();
});
