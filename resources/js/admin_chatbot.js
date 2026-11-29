function initAdminChatbot() {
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
    if (chatbotWidget.__adminChatbotInitialized) return;
    chatbotWidget.__adminChatbotInitialized = true;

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

    const getCsrfToken = () => {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            || document.querySelector('input[name="_token"]')?.value
            || '';
    };

    // Format bot responses with enhanced clean markdown rendering
    const formatBotMessage = (text) => {
        let formatted = escapeHtml(sanitizeChatbotContent(text));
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
        return formatted;
    };

    // Load preferences from localStorage
    const loadPreferences = () => {
        try {
            const saved = localStorage.getItem('adminChatbotPrefs');
            if (saved) {
                return JSON.parse(saved);
            }
        } catch (e) {
            console.error('Error loading admin chatbot prefs:', e);
        }
        return { isOpen: false, selectedModel: null };
    };

    const savePreferences = (isOpen, selectedModel) => {
        try {
            localStorage.setItem('adminChatbotPrefs', JSON.stringify({ isOpen, selectedModel }));
        } catch (e) {
            console.error('Error saving admin chatbot prefs:', e);
        }
    };

    const prefs = loadPreferences();
    let isOpen = prefs.isOpen || false;
    let selectedModel = prefs.selectedModel || null;
    let conversationCleared = false;
    let clearArmTimer = null;
    let messages = [];

    const getBotLogoUrl = () => {
        return chatbotWidget?.getAttribute('data-logo')
            || document.querySelector('.chatbot-avatar img')?.src
            || '/storage/design_images/main_logo.jpeg';
    };

    // Add message to chat UI
    const addMessage = (content, isBot = true, modelTag = null) => {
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
                        <span class="chatbot-message__author">Admin Bren</span>
                        ${modelBadgeHtml}
                    </div>
                    <div class="chatbot-message__content">
                        <p>${formatBotMessage(content)}</p>
                    </div>
                </div>
            `;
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
        addMessage('Welcome, Administrator! I am Admin Bren, your Admin Bren AI Assistant. Ask me anything about recent operational activities, who performed check-ins or extensions, revenue analytics, guest demographics, or staff accounts.', true);
    };

    // Load database history
    const loadDatabaseHistory = async () => {
        try {
            const res = await fetch('/admin-chatbot/history', {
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
                        addMessage(msg.content, msg.isBot);
                    });
                } else {
                    showWelcomeMessage();
                }
            }
        } catch (e) {
            console.error('Failed to load admin chatbot history from database:', e);
        }
    };

    // Restore window state
    if (isOpen) {
        chatbotWindow.hidden = false;
        chatbotToggle.setAttribute('aria-expanded', 'true');
        chatbotWidget.classList.add('is-open');
        if (window.innerWidth <= 640 && window.visualViewport) {
            chatbotWindow.style.height = `${window.visualViewport.height}px`;
        }
        setTimeout(() => {
            if (chatbotMessages) chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
        }, 300);
    }

    // Restore model selection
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
    const storageKeyDismissed = `admin_chatbot_proactive_dismissed_${currentUserId}`;
    const storageKeyAnnouncedKeys = `admin_announced_keys_${currentUserId}`;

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
        if (proactiveActionLabel) proactiveActionLabel.textContent = data.action_button_text || 'Briefing';
        chatbotProactiveBubble.hidden = false;
    };

    // Check & trigger proactive AI greeting for Admin
    const checkProactiveGreeting = async (force = false) => {
        if (isOpen && !force) return;
        
        if (force) {
            sessionStorage.removeItem(storageKeyDismissed);
        }

        const lastDismissed = sessionStorage.getItem(storageKeyDismissed);
        const now = Date.now();
        if (!force && lastDismissed && (now - parseInt(lastDismissed, 10)) < 180000) {
            return; // 3 minute cooldown after dismissal
        }

        const announcedKeysRaw = sessionStorage.getItem(storageKeyAnnouncedKeys) || '';
        const url = `/admin-chatbot/proactive?announced_keys=${encodeURIComponent(announcedKeysRaw)}${force ? '&force=1' : ''}`;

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
            console.debug('Admin proactive greeting check skipped:', e);
        }
    };

    // Toggle chatbot
    const toggleChatbot = () => {
        isOpen = !isOpen;
        chatbotWindow.hidden = !isOpen;
        chatbotToggle.setAttribute('aria-expanded', isOpen.toString());
        chatbotWidget.classList.toggle('is-open', isOpen);
        savePreferences(isOpen, selectedModel);

        if (isOpen) {
            if (window.innerWidth <= 640 && window.visualViewport) {
                chatbotWindow.style.height = `${window.visualViewport.height}px`;
            }
            dismissProactiveBubble();
            chatbotInput?.focus();
            setTimeout(() => {
                if (chatbotMessages) {
                    chatbotMessages.scrollTop = chatbotMessages.scrollHeight;
                }
            }, 50);
        } else {
            chatbotWindow.style.height = '';
        }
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
        closeDeleteModal();
        conversationCleared = true;
        messages = [];

        try {
            await fetch('/admin-chatbot/clear', {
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
            console.error('Error clearing admin chatbot history in database:', e);
        }

        showWelcomeMessage();
        showQuickChips();
        chatbotInput?.focus();
    });

    // Quick-reply chips
    document.querySelectorAll('[data-quick-reply]').forEach((chip) => {
        chip.addEventListener('click', () => {
            if (!chatbotInput || !chatbotForm) return;
            chatbotInput.value = chip.dataset.quickReply || '';
            if (typeof chatbotForm.requestSubmit === 'function') {
                chatbotForm.requestSubmit();
            } else {
                chatbotForm.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
            }
        });
    });

    // Escape to close
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && isOpen) {
            toggleChatbot();
        }
    });

    // Typing indicator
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

    const hideTyping = () => {
        const typingDiv = document.getElementById('chatbotTyping');
        if (typingDiv) {
            typingDiv.remove();
        }
        if (chatbotWidget.classList.contains('is-conversation')) {
            hideQuickChipsWithIdleReset();
        }
    };

    // Form submit
    chatbotForm?.addEventListener('submit', async (e) => {
        e.preventDefault();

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
            const response = await fetch('/admin-chatbot', {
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
                addMessage(data.reply, true, data.active_model);
                messages.push({ content: data.reply, isBot: true });
            } else {
                addMessage('I apologize, but I encountered an error processing your query. Please try again.', true);
            }
        } catch (error) {
            console.error('Admin Chatbot error:', error);
            hideTyping();
            if (conversationCleared) return;
            addMessage('I apologize, but the admin intelligence service is temporarily unavailable.', true);
        } finally {
            chatbotSend.disabled = false;
            chatbotInput?.focus();
        }
    });

    // Fetch conversation from database and check proactive greeting
    loadDatabaseHistory().then(() => {
        setTimeout(() => {
            checkProactiveGreeting();
        }, 2200);
    });

    // Periodic proactive check every 90 seconds
    if (window.__adminChatbotInterval) {
        clearInterval(window.__adminChatbotInterval);
    }
    window.__adminChatbotInterval = setInterval(() => {
        if (document.visibilityState === 'visible' && !isOpen) {
            checkProactiveGreeting();
        }
    }, 90000);
}

window.initAdminChatbot = initAdminChatbot;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAdminChatbot);
} else {
    initAdminChatbot();
}

window.addEventListener('spa:navigated', () => {
    initAdminChatbot();
});
