<!-- Guest Chatbot Widget -->
<div class="chatbot-widget" id="chatbotWidget" data-logo="{{ asset('storage/design_images/main_logo.jpeg') }}">

    <!-- Minimal AI Text Bubble Pop-up -->
    <aside class="chatbot-proactive-bubble chatbot-proactive-bubble--simple" id="chatbotProactiveBubble" hidden aria-live="polite" role="dialog" aria-label="Chatbot Greeting">
        <div class="chatbot-proactive-bubble__card chatbot-proactive-bubble__card--simple" id="proactiveBubbleCard" role="button" tabindex="0" title="Click to chat">
            <span class="chatbot-proactive-bubble__simple-text"><i class="bi bi-chat-dots-fill text-emerald-600 me-1"></i> Need assistance? Ask Bren!</span>
            <button type="button" class="chatbot-proactive-bubble__close-icon" id="proactiveCloseIcon" aria-label="Dismiss message" title="Dismiss">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div class="chatbot-proactive-bubble__tail" aria-hidden="true"></div>
    </aside>

    <button class="chatbot-toggle" id="chatbotToggle" aria-label="Open chatbot" aria-expanded="false">
        <span class="chatbot-toggle__label">Bren AI Assistant</span>
        <div class="chatbot-toggle__icon chatbot-toggle__icon--chat chatbot-toggle__logo-wrap">
            <img src="{{ asset('storage/design_images/main_logo.jpeg') }}" alt="Hinaguan Nature Park Logo" class="chatbot-toggle__logo-img">
        </div>
        <svg class="chatbot-toggle__icon chatbot-toggle__icon--close" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
        </svg>
    </button>

    <!-- Centered Fullscreen Modal Backdrop -->
    <div class="chatbot-fullscreen-backdrop" id="chatbotFullscreenBackdrop" hidden></div>

    <div class="chatbot-window" id="chatbotWindow" hidden>
        <div class="chatbot-header">
            <div class="chatbot-header__content">
                <div class="chatbot-avatar">
                    <img src="{{ asset('storage/design_images/main_logo.jpeg') }}" alt="Hinaguan Nature Park logo">
                    <span class="chatbot-avatar__status" aria-hidden="true"></span>
                </div>
                <div>
                    <h4 class="chatbot-header__title">Bren</h4>
                    <p class="chatbot-header__subtitle"><span class="chatbot-header__dot" aria-hidden="true"></span> Bren AI Assistant &middot; Online</p>
                </div>
            </div>
            <div class="chatbot-header__actions">
                <button type="button" class="chatbot-fullscreen" id="chatbotFullscreen" aria-label="Expand to center modal" title="Expand to center modal">
                    <svg class="chatbot-fullscreen__icon--expand" id="chatbotExpandIcon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                    </svg>
                    <svg class="chatbot-fullscreen__icon--compress hidden" id="chatbotCompressIcon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 14h6m0 0v6m0-6L3 21m17-7h-6m0 0v6m0-6l7 7M10 4v6m0 0H4m6 0L3 3m10 7h6m-6 0V4m0 6l7-7"/>
                    </svg>
                </button>
                <button type="button" class="chatbot-clear" id="chatbotClear" aria-label="Delete conversation" title="Delete conversation">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </button>
                <button class="chatbot-close" id="chatbotClose" aria-label="Close chatbot">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="chatbot-messages" id="chatbotMessages">
            <div class="chatbot-message chatbot-message--bot">
                <div class="chatbot-message__avatar">
                    <img src="{{ asset('storage/design_images/main_logo.jpeg') }}" alt="Hinaguan Logo" class="chatbot-avatar-img">
                </div>
                <div class="chatbot-message__body">
                    <div class="chatbot-message__meta">
                        <span class="chatbot-message__author">Bren</span>
                    </div>
                    <div class="chatbot-message__content">
                        <p>Hello and welcome to <strong>Hinaguan Nature Park</strong>! I am <strong>Bren</strong>, your <strong>Bren AI Assistant</strong>. I can suggest the best amenities for your group size, check live availability &amp; expected checkout times, and guide you through online or walk-in booking. How may I help you today?</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="chatbot-quick" id="chatbotQuick">
            <span class="chatbot-quick__label">Ask Bren</span>
            <div class="chatbot-quick__chips">
                <button type="button" class="chatbot-chip" data-quick-reply="I want to book an online reservation"><i class="bi bi-calendar-plus me-1 text-emerald-600"></i> Book via Chat</button>
                <button type="button" class="chatbot-chip" data-quick-reply="What amenities are available today and what are their rates?">Available Amenities</button>
                <button type="button" class="chatbot-chip" data-quick-reply="Suggest the best amenity for our group of 10 people">Suggest for 10 Pax</button>
                <button type="button" class="chatbot-chip" data-quick-reply="How do I book an amenity online?">How to Book Online</button>
                <button type="button" class="chatbot-chip" data-quick-reply="What are the entrance fees and operating sessions?">Entrance Fees &amp; Hours</button>
            </div>
        </div>

        <div class="chatbot-model-selector" id="chatbotModelSelector" hidden>
            <svg class="chatbot-model-selector__icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4M4 19h4M13 3l2.5 6.5L22 12l-6.5 2.5L13 21l-2.5-6.5L4 12l6.5-2.5L13 3z"/>
            </svg>
            <label for="chatbotModel" class="chatbot-model-label">AI Model</label>
            <select id="chatbotModel" class="chatbot-model-select">
                <option value="gpt-6-luna" selected>OpenAI GPT-6 Luna (Primary)</option>
                <option value="openrouter/free">OpenRouter Free (Backup)</option>
            </select>
            <button type="button" class="chatbot-model-selector__hide" id="chatbotModelHide" aria-label="Hide AI Model Selector" title="Hide AI Model Selector">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Docked Bottom Booking Action Bar (Permanently hidden for conversational booking experience) -->
        <div class="chatbot-dock hidden border-t border-emerald-200/90 bg-emerald-50/95 dark:border-emerald-900/60 dark:bg-emerald-950/95 px-3 py-1.5 flex items-center justify-between gap-2 shadow-sm transition-all" id="chatbotDock" style="display: none !important;" aria-hidden="true">
            <div class="flex flex-col justify-center min-w-0 pr-1">
                <div class="flex items-center gap-1 leading-none mb-0.5">
                    <span class="inline-block h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse flex-shrink-0"></span>
                    <span class="text-[9px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400" id="chatbotDockBadgeText">Booking Mode</span>
                </div>
                <span class="font-semibold text-xs text-emerald-950 dark:text-emerald-100 truncate" id="chatbotDockSchedule">Step 1: Pick Dates</span>
            </div>
            <div class="flex items-center gap-1.5 flex-shrink-0">
                <button type="button" class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-[11px] shadow-sm transition-colors flex items-center gap-1 cursor-pointer" id="chatbotDockActionBtn">
                    <i class="bi bi-calendar3 text-[12px]" id="chatbotDockActionIcon"></i> <span id="chatbotDockActionText">Pick Dates</span>
                </button>
                <button type="button" class="px-2 py-1 rounded-lg bg-white/90 hover:bg-red-50 text-red-600 hover:text-red-700 border border-red-200/80 dark:bg-zinc-800 dark:hover:bg-red-950/40 dark:text-red-400 dark:border-red-900/60 font-semibold text-[11px] shadow-xs transition-colors flex items-center gap-1 cursor-pointer" id="chatbotDockCancelBtn" title="Cancel booking mode">
                    <i class="bi bi-x-circle text-[11px]"></i> <span>Cancel</span>
                </button>
            </div>
        </div>

        <div class="chatbot-input-wrapper">
            <form class="chatbot-form" id="chatbotForm">
                <input
                    type="text"
                    class="chatbot-input"
                    id="chatbotInput"
                    placeholder="Type your message…"
                    autocomplete="off"
                    aria-label="Chat message input"
                >
                <button type="submit" class="chatbot-send" id="chatbotSend" aria-label="Send message">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                </button>
            </form>
            <p class="chatbot-input-wrapper__hint">AI may occasionally get things wrong &mdash; please verify details with the park.</p>
        </div>

        <!-- Delete Conversation Confirmation Modal -->
        <div class="chatbot-modal-overlay" id="chatbotDeleteModal" hidden>
            <div class="chatbot-modal" role="dialog" aria-modal="true" aria-labelledby="guestChatbotDeleteTitle">
                <div class="chatbot-modal__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>
                <h4 class="chatbot-modal__title" id="guestChatbotDeleteTitle">Delete Conversation</h4>
                <p class="chatbot-modal__text">Are you sure you want to delete the conversation? You won't be able to retrieve it again.</p>
                <div class="chatbot-modal__actions">
                    <button type="button" class="chatbot-modal__btn chatbot-modal__btn--cancel" id="chatbotCancelDelete">Cancel</button>
                    <button type="button" class="chatbot-modal__btn chatbot-modal__btn--danger" id="chatbotConfirmDelete">Yes, Delete</button>
                </div>
            </div>
        </div>
    </div> <!-- /.chatbot-window -->
</div> <!-- /.chatbot-widget -->

<!-- Modals outside the chatbox, centered directly in the browser viewport using Tailwind CSS -->
<!-- Step 0 Modal: Terms & Conditions and Agreement Modal -->
<div class="fixed inset-0 z-[100000] flex items-center justify-center bg-slate-950/70 backdrop-blur-md p-3 sm:p-5 hidden" id="chatbotTermsModal">
    <div class="relative w-full max-w-3xl max-h-[92vh] bg-white dark:bg-slate-900 rounded-2xl shadow-2xl flex flex-col overflow-hidden border border-emerald-100 dark:border-slate-800" role="dialog" aria-modal="true" aria-labelledby="cbTermsModalTitle">
        <!-- Header -->
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 bg-slate-50/95 dark:bg-slate-800/90 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-lg shrink-0">
                    <i class="bi bi-file-earmark-text"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-emerald-950 dark:text-emerald-300 m-0" id="cbTermsModalTitle">Terms &amp; Conditions and Park Policies</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0">Please review and agree to our reservation policies before booking</p>
                </div>
            </div>
            <button type="button" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white hover:bg-slate-200 dark:hover:bg-slate-700 transition cursor-pointer" id="cbTermsModalClose" aria-label="Close Terms &amp; Conditions" title="Close">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <!-- Body / Content (Loaded dynamically from Park Rules & Guidelines) -->
        @php
            $chatbotParkRules = $parkRules ?? \App\Models\ParkRule::orderBy('id')->get();
        @endphp
        <div class="p-5 sm:p-6 overflow-y-auto flex-1 min-h-0 space-y-5 text-slate-700 dark:text-slate-300 text-sm leading-relaxed" id="cbTermsModalBody">
            @if($chatbotParkRules->count() > 0)
                @foreach($chatbotParkRules as $index => $rule)
                    <section class="cb-terms-section">
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-700 pb-1.5 mb-2 flex items-center gap-2">
                            <span class="w-5 h-5 rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-xs font-bold shrink-0">{{ $index + 1 }}</span>
                            <span>{{ $rule->rule_name }}</span>
                        </h4>
                        <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed whitespace-pre-line m-0">{{ $rule->rule_descriptions }}</p>
                    </section>
                @endforeach
            @else
                <section class="cb-terms-section">
                    <h4 class="text-sm font-bold text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-700 pb-1.5 mb-2">Park Rules &amp; Terms</h4>
                    <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed m-0">Please follow all Hinaguan Nature Park safety, booking, and cleanliness guidelines during your stay.</p>
                </section>
            @endif
        </div>

        <!-- AI Assistant Accuracy Notice -->
        <div class="px-5 py-2.5 border-t border-amber-200 dark:border-amber-900/60 bg-amber-50/90 dark:bg-amber-950/40 shrink-0 flex items-start gap-2.5 text-xs text-amber-900 dark:text-amber-200">
            <i class="bi bi-exclamation-triangle-fill text-amber-600 dark:text-amber-400 text-sm mt-0.5 shrink-0"></i>
            <p class="m-0 leading-relaxed">
                <strong>AI Booking Notice:</strong> Bren AI can occasionally make mistakes. Please carefully verify your selected dates, sessions, amenities, guest count, and contact details before completing your downpayment.
            </p>
        </div>

        <!-- Footer -->
        <div class="px-5 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50/95 dark:bg-slate-800/90 shrink-0 flex flex-col sm:flex-row items-center justify-between gap-3" id="cbTermsModalFooter">
            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-200 w-full sm:w-auto" for="cbAgreeTermsCheckbox">
                <input type="checkbox" id="cbAgreeTermsCheckbox" class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 border-slate-300 dark:border-slate-700 dark:bg-slate-800 cursor-pointer">
                <span>I have read, understood, and agree to the <strong>Terms &amp; Conditions</strong>.</span>
            </label>

            <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                <button type="button" id="cbCancelTermsBtn" class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold text-slate-600 hover:text-slate-800 dark:text-slate-300 dark:hover:text-white hover:bg-slate-200/70 dark:hover:bg-slate-800 transition cursor-pointer">
                    Cancel
                </button>
                <button type="button" id="cbProceedTermsBtn" class="px-5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-emerald-700 hover:bg-emerald-800 text-white shadow-sm disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-emerald-700 transition flex items-center gap-2 cursor-pointer" disabled>
                    <span>I Agree &amp; Continue</span>
                    <i class="bi bi-arrow-right"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Step 1 Modal: Date & Session Range Selection Modal -->
<div class="fixed inset-0 z-[100000] flex items-center justify-center bg-slate-950/70 backdrop-blur-md p-3 sm:p-5 hidden" id="chatbotDateModal">
    <div class="relative w-full max-w-4xl max-h-[92vh] bg-white dark:bg-slate-900 rounded-2xl shadow-2xl flex flex-col overflow-hidden border border-emerald-100 dark:border-slate-800" role="dialog" aria-modal="true" aria-labelledby="chatbotDateModalTitle">
        <!-- Header -->
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 bg-slate-50/95 dark:bg-slate-800/90 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-lg shrink-0">
                    <i class="bi bi-calendar3"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-emerald-950 dark:text-emerald-300 m-0" id="chatbotDateModalTitle">Step 1: Select Dates &amp; Sessions</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0" id="chatbotDateModalSubtitle">Select continuous stay dates (up to 5 years ahead)</p>
                </div>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="hidden sm:inline-flex px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800" id="cbCalModalCurrent">Current: Oct 20, 2026</span>
                <button type="button" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white hover:bg-slate-200 dark:hover:bg-slate-700 transition cursor-pointer" id="cbDateModalClose" aria-label="Close calendar" title="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
        </div>

        <div class="p-4 sm:p-5 overflow-y-auto flex-1 min-h-0 space-y-4" id="cbDateModalBody"></div>
        <div class="px-5 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50/95 dark:bg-slate-800/90 shrink-0" id="cbDateModalFooter"></div>
    </div>
</div>

<!-- Step 2 Modal: Amenity Selection Modal -->
<div class="fixed inset-0 z-[100000] flex items-center justify-center bg-slate-950/70 backdrop-blur-md p-3 sm:p-5 hidden" id="chatbotAmenityModal">
    <div class="relative w-full max-w-4xl max-h-[92vh] bg-white dark:bg-slate-900 rounded-2xl shadow-2xl flex flex-col overflow-hidden border border-emerald-100 dark:border-slate-800" role="dialog" aria-modal="true" aria-labelledby="chatbotAmenityModalTitle">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 bg-slate-50/95 dark:bg-slate-800/90 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-lg shrink-0">
                    <i class="bi bi-houses"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-emerald-950 dark:text-emerald-300 m-0" id="chatbotAmenityModalTitle">Available Amenities</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0" id="chatbotAmenityModalSubtitle">Available amenities for your selected schedule</p>
                </div>
            </div>
            <button type="button" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white hover:bg-slate-200 dark:hover:bg-slate-700 transition cursor-pointer" id="cbAmenityModalClose" aria-label="Close modal" title="Close">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="p-4 sm:p-5 overflow-y-auto flex-1 min-h-0 space-y-4" id="cbAmenityModalBody"></div>
        <div class="px-5 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50/95 dark:bg-slate-800/90 shrink-0" id="cbAmenityModalFooter"></div>
    </div>
</div>

<!-- Step 3 Modal: Primary Booker Information Modal -->
<div class="fixed inset-0 z-[100000] flex items-center justify-center bg-slate-950/70 backdrop-blur-md p-3 sm:p-5 hidden" id="chatbotGuestModal">
    <div class="relative w-full max-w-2xl max-h-[92vh] bg-white dark:bg-slate-900 rounded-2xl shadow-2xl flex flex-col overflow-hidden border border-emerald-100 dark:border-slate-800" role="dialog" aria-modal="true" aria-labelledby="chatbotGuestModalTitle">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 bg-slate-50/95 dark:bg-slate-800/90 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300 flex items-center justify-center text-lg shrink-0">
                    <i class="bi bi-person-vcard"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-emerald-950 dark:text-emerald-300 m-0" id="chatbotGuestModalTitle">Step 3: Primary Booker Information</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 m-0" id="chatbotGuestModalSubtitle">Enter details for your reservation pass &amp; booking confirmation</p>
                </div>
            </div>
            <button type="button" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white hover:bg-slate-200 dark:hover:bg-slate-700 transition cursor-pointer" id="cbGuestModalClose" aria-label="Close guest information modal" title="Close">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="p-4 sm:p-5 overflow-y-auto flex-1 min-h-0 space-y-4" id="cbGuestModalBody"></div>
        <div class="px-5 py-3.5 border-t border-slate-200 dark:border-slate-800 bg-slate-50/95 dark:bg-slate-800/90 shrink-0" id="cbGuestModalFooter"></div>
    </div>
</div>

<!-- Step 6 Modal: Reservation Confirmed & Deposit Paid Modal -->
<div class="fixed inset-0 z-[100001] flex items-center justify-center bg-slate-950/70 backdrop-blur-md p-3 sm:p-5 hidden" id="chatbotSuccessModal" hidden>
    <div class="relative w-full max-w-3xl max-h-[92vh] bg-white dark:bg-slate-900 rounded-2xl shadow-2xl flex flex-col overflow-hidden border border-emerald-100 dark:border-slate-800" role="dialog" aria-modal="true" aria-labelledby="cbSuccessModalTitle">
        <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shrink-0">
            <h3 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-white m-0" id="cbSuccessModalTitle">Reservation Confirmed &amp; Deposit Paid!</h3>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 m-0 mt-1">Your reservation has been confirmed and locked. Please review your booking confirmation and check-in details below.</p>
        </div>

        <div class="p-5 sm:p-6 overflow-y-auto flex-1 min-h-0 space-y-5 text-slate-700 dark:text-slate-300 text-sm leading-relaxed" id="cbSuccessModalBody">
            <section class="cb-terms-section">
                <h4 class="text-sm font-bold text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-700 pb-1.5 mb-2.5">1. Booking Confirmation &amp; Entry QR Pass</h4>
                <ul class="list-disc pl-5 space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                    <li><strong class="text-slate-900 dark:text-white">Entry QR Code Emailed:</strong> We have emailed your official entry QR code, scheduled arrival date and time, availed amenities, and complete billing summary to your registered email address.</li>
                    <li><strong class="text-slate-900 dark:text-white">Check Your Inbox:</strong> Everything you need for your visit has been sent. Please check your inbox (as well as your spam or junk folder) for your confirmation email.</li>
                    <li><strong class="text-slate-900 dark:text-white">Required for Entry:</strong> Please bring your Entry QR Code (saved on your phone or printed). It is required upon arrival at the entrance counter for identity verification and express check-in.</li>
                </ul>
            </section>

            <section class="cb-terms-section">
                <h4 class="text-sm font-bold text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-700 pb-1.5 mb-2.5">2. Arrival &amp; Check-In Guidelines</h4>
                <ul class="list-disc pl-5 space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                    <li><strong class="text-slate-900 dark:text-white">Park Hours:</strong> Daytime visits run from {{ $daytimeStartFormatted ?? '8:00 AM' }} to {{ $daytimeEndFormatted ?? '5:00 PM' }}. Overnight stays begin at {{ $nighttimeStartFormatted ?? '6:00 PM' }} and conclude at {{ $nighttimeEndFormatted ?? '8:00 AM' }} the following morning.</li>
                    <li><strong class="text-slate-900 dark:text-white">Remaining Balance:</strong> Your 50% deposit has been credited. Any remaining 50% balance can be settled at the park counter upon arrival.</li>
                    <li><strong class="text-slate-900 dark:text-white">Valid ID:</strong> Please present at least one valid government or school ID matching the booker's name upon check-in.</li>
                </ul>
            </section>

            <section class="cb-terms-section">
                <h4 class="text-sm font-bold text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-700 pb-1.5 mb-2.5">3. Park Rules &amp; Reminders</h4>
                <ul class="list-disc pl-5 space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                    @if($chatbotParkRules->count() > 0)
                        @foreach($chatbotParkRules as $rule)
                            <li><strong class="text-slate-900 dark:text-white">{{ $rule->rule_name }}:</strong> <span class="whitespace-pre-line">{{ $rule->rule_descriptions }}</span></li>
                        @endforeach
                    @else
                        <li><strong class="text-slate-900 dark:text-white">Proper Pool Attire:</strong> Swimwear (rash guards, swim trunks, bathing suits) is required when using the pools. Cotton shirts and denim pants are strictly prohibited in the water.</li>
                        <li><strong class="text-slate-900 dark:text-white">Food &amp; Drinks:</strong> Guests may bring outside food and non-alcoholic drinks with zero corkage fee. Free outdoor grilling stations are available (please bring your own charcoal and utensils).</li>
                        <li><strong class="text-slate-900 dark:text-white">Quiet Hours:</strong> Quiet hours are observed from 10:00 PM to 6:00 AM for the comfort of all overnight guests and nature.</li>
                        <li><strong class="text-slate-900 dark:text-white">Clean As You Go (CLAYGO):</strong> Please help us keep the park clean and pristine by segregating and disposing of trash into labeled waste bins.</li>
                    @endif
                </ul>
            </section>
        </div>

        <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-800 bg-slate-50/95 dark:bg-slate-800/90 shrink-0 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
            <div class="flex flex-col gap-1 text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                <span class="inline-flex items-center gap-1.5">
                    <i class="bi bi-check-circle-fill"></i> Confirmation email dispatched
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <i class="bi bi-chat-dots-fill"></i> SMS confirmation dispatched
                </span>
            </div>

            <button type="button" id="cbSuccessConfirmBtn" class="px-6 py-2.5 rounded-xl text-xs sm:text-sm font-bold bg-[#0c261a] hover:bg-[#143d2a] text-white shadow-sm transition cursor-pointer self-end sm:self-auto">
                Got It!
            </button>
        </div>
    </div>
</div>

