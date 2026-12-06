<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Amenity;
use App\Models\Announcement;
use App\Models\ChatbotMessage;
use App\Models\Customer;
use App\Models\DailyWeatherShiftLog;
use App\Models\Feedback;
use App\Models\ParkActivity;
use App\Models\ParkEvent;
use App\Models\ParkRule;
use App\Models\ParkSetting;
use App\Models\RescheduleRequest;
use App\Models\Reservation;
use App\Models\ReservationAmenity;
use App\Models\ReservationCharge;
use App\Models\ReservationEntranceFee;
use App\Models\ReservationGuest;
use App\Models\UserActivityRead;
use App\Services\OpenAiKeyService;
use App\Services\OpenRouterKeyService;
use App\Services\WeatherService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class StaffChatbotController extends Controller
{
    public function chat(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:1000',
            'history' => 'nullable|array',
            'history.*.role' => 'required_with:history|string|in:user,assistant',
            'history.*.content' => 'required_with:history|string',
            'model' => 'nullable|string',
        ]);

        $userMessage = trim($request->input('message'));
        $msgLower = strtolower($userMessage);
        $authUser = session('auth_user') ?? [];
        $userId = !empty($authUser['id']) ? (int) $authUser['id'] : null;

        // Persist user's message to database if authenticated
        $userMsgRecord = null;
        if ($userId) {
            $userMsgRecord = ChatbotMessage::create([
                'user_type' => 'staff',
                'user_id' => $userId,
                'role' => 'user',
                'content' => $userMessage,
                'model' => $request->input('model', 'openrouter/free'),
            ]);
        }

        // Security Guardrail: Staff chatbot CANNOT access staff account passwords or admin credentials
        $restrictedForStaff = [
            'staff password', 'admin password', 'all staff password',
            'admin credentials', 'database credentials', 'api key', 'secret key',
            'create admin', 'ban admin', 'delete admin',
            'staff account', 'admin account'
        ];

        foreach ($restrictedForStaff as $term) {
            if (str_contains($msgLower, $term)) {
                $guardrailReply = "I am the Staff Assistant. I cannot display or modify staff account credentials, passwords, or admin security accounts. Please consult the Park Administrator for system security management.";
                if ($userId) {
                    ChatbotMessage::create([
                        'user_type' => 'staff',
                        'user_id' => $userId,
                        'role' => 'assistant',
                        'content' => $guardrailReply,
                        'model' => $request->input('model', 'openrouter/free'),
                    ]);
                }
                return response()->json(['reply' => $guardrailReply]);
            }
        }

        // Check for completely off-topic questions
        $forbiddenTopics = ['write python code', 'solve math equation', 'celebrity gossip', 'astrology horoscope', 'cryptocurrency trading'];
        foreach ($forbiddenTopics as $topic) {
            if (stripos($userMessage, $topic) !== false) {
                $offTopicReply = "I can only assist with Hinaguan Nature Park staff operations, guest reservations, check-ins, checkouts, and demographic data mining.";
                if ($userId) {
                    ChatbotMessage::create([
                        'user_type' => 'staff',
                        'user_id' => $userId,
                        'role' => 'assistant',
                        'content' => $offTopicReply,
                        'model' => $request->input('model', 'openrouter/free'),
                    ]);
                }
                return response()->json(['reply' => $offTopicReply]);
            }
        }

        $requestedModel = $request->input('model', 'gpt-6-luna');
        if (empty($requestedModel)) {
            $requestedModel = 'gpt-6-luna';
        }

        $openAiKey = config('services.openai.key') ?: env('OPENAI_API_KEY');
        $openRouterKey = config('services.openrouter.key') ?: env('OPENROUTER_API_KEY');

        if (!$openAiKey && !$openRouterKey) {
            $openAiStatus = OpenAiKeyService::getStatus();
            $keyStatus = OpenRouterKeyService::getStatus();
            $fallback = $this->generateDirectStaffFallbackResponse($userMessage);
            if ($userId) {
                ChatbotMessage::create([
                    'user_type' => 'staff',
                    'user_id' => $userId,
                    'role' => 'assistant',
                    'content' => $fallback,
                    'model' => 'local/fallback',
                ]);
            }
            return response()->json([
                'reply' => $fallback,
                'active_model' => 'local/fallback',
                'openai_status' => $openAiStatus,
                'openrouter_status' => $keyStatus,
            ]);
        }

        $staffContext = $this->getStaffContext($userMessage);

        $systemPrompt = "You are Bren (also known as Bren AI Assistant), the intelligent and highly accurate AI Operations Assistant for park staff at Hinaguan Nature Park in Jasaan, Misamis Oriental.\n\n"
            . "CRITICAL OUTPUT RULES (STRICTLY ENFORCED):\n"
            . "- OUTPUT ONLY YOUR DIRECT CONVERSATIONAL RESPONSE. Never include internal reasoning, thinking steps, chain-of-thought, outlines, scratchpads, or draft prefixes.\n"
            . "- NEVER prefix your response with 'Draft:', 'Response:', 'Answer:', 'Bren:', or 'HinaguanBot:'. Start directly with your message to the staff member.\n"
            . "- NEVER OUTPUT SAFETY EVALUATIONS OR MODERATION LABELS: Never output lines like 'User Safety:', 'Response Safety:', 'Safety: safe', or meta moderation checks. Answer the query directly.\n"
            . "- Keep your answer concise, natural, and friendly (1 to 3 clear sentences). STRICTLY SUMMARY ONLY IN THE CHATBOX: NEVER dump raw database lines, NEVER say 'From the snippet:', and NEVER output a long list of rows in the chatbox. Give only a brief high-level summary (counts, totals, highlights), and put any full list/table inside `[PDF_REPORT]...[/PDF_REPORT]`.\n"
            . "- STRICT DATABASE ACCURACY (ZERO HALLUCINATION): Every name, reservation ID, rate, headcount, balance, and schedule must be derived STRICTLY from the LIVE DATABASE CONTEXT below. Never guess or invent numbers.\n\n"
            . "DATABASE COMPREHENSION & PARK LOGIC:\n"
            . "You have full read access to all operational database tables: reservations, reservation_amenities, reservation_charges, reservation_entrance_fees, reservation_guests, customers, amenities, amenities_benefits, amenity_images, park_settings, park_rules, park_events, park_activities, feedbacks, feedback_images, daily_weather_shift_logs, reschedule_requests, sms_notifications, and activity_logs. You strictly DO NOT have access to staff_accounts, admin_accounts, or users.\n"
            . "0. GUEST LIST vs RESERVATION LIST (CRITICAL): When staff asks for a 'guest list' or 'list of guests' (especially with stay time / stay duration), ALWAYS list the INDIVIDUAL REGISTERED GUESTS from `reservation_guests` + `customers` (each guest's name, reservation #, amenity, check-in time, check-out status, and exact stay duration), NOT just the reservation booker_name!\n"
            . "1. RESERVATIONS & LIFECYCLES: 'pending' (new online booking waiting approval), 'Confirmed' (downpayment received, confirmed), 'Checked In' (currently in park), 'Checked Out' (departed), 'Cancelled'.\n"
            . "   - DUE & OVERDUE CHECKOUTS: If a checked-in guest's scheduled checkout date is today OR in the past (e.g. scheduled for Oct 20 but today is Oct 24), they are due/overdue for checkout (staff may have forgotten to perform checkout). When asked who is due for checkout, always report both today's scheduled checkouts and any overdue checkouts, explicitly flagging overdue ones so staff can attend to them immediately.\n"
            . "2. FINANCIAL CALCULATION: Total = Entrance Fees + Amenities + Extra Charges. Remaining Balance = Total - Amount Paid. Always alert staff if a departing or checked-in guest has an unpaid balance.\n"
            . "3. SESSIONS & SLOTS: Daytime (8:00 AM - 5:00 PM), Nighttime (6:00 PM - 8:00 AM next day). Continuous Stay spans across multiple days/slots.\n"
            . "4. AMENITY INCLUSIONS: Cottages (₱200) & Payags (₱300) DO NOT include free entrance or free pool access (standard entrance & pool fees apply). A-Houses include FREE entrance and FREE pool access for 2 guests. Function Hall includes FREE entrance & pool access for the booked group.\n"
            . "5. RESCHEDULE REQUESTS (reschedule_requests): Rebooking requests submitted by guests with original date, requested date, reason, and status (pending/approved/declined).\n"
            . "6. EXTRA CHARGES & PENALTIES (reservation_charges): Additional fees for extra mattresses, damages, corkage, late checkout, or extra hours.\n"
            . "7. ANNOUNCEMENTS & SMS (sms_notifications): SMS broadcasts sent to park visitors via PhilSMS for alerts, reminders, or promos.\n"
            . "8. DEMOGRAPHICS MINING: Guest counts for Kids (0-12), Teens (13-17), Adults (18-59), Seniors (60+), Gender (Female vs Male), and Locals vs Foreigners.\n"
            . "9. PARK RULES & SETTINGS: Operating hours, pool/entrance rates, Brenda Mage presence, outside food allowed with NO corkage, free grilling, and pets on leash.\n\n"
            . "LINGUISTIC FLUENCY (TYPOS, GRAMMAR & MULTILINGUAL):\n"
            . "- Effortlessly understand misspelled words, typographical errors, and phonetic spelling (e.g., 'resched', 'boking', 'cotag', 'pyag', 'chek in', 'chekout', 'balans', 'pila kuwang', 'demografic'). Deduce the user's intent without correcting them.\n"
            . "- Forgive grammatical errors, shorthand, and broken sentences seamlessly.\n"
            . "- Understand Bisaya/Cebuano, Tagalog, Taglish, and English naturally.\n"
            . "- MATCH THE USER'S LANGUAGE:\n"
            . "  * If the staff member asks in Bisaya / Cebuano (e.g., 'pila tanan kita karon', 'kinsa ang naka-check in', 'naa bay nagpa-resched', 'pila kuwang ni...', 'tagpila ang cottage'), reply warmly and naturally in Bisaya!\n"
            . "  * If the staff member asks in Tagalog / Taglish (e.g., 'magkano sales ngayon', 'sino naka check in', 'may resched ba', 'paki-check balance'), reply warmly and naturally in Tagalog/Taglish!\n"
            . "  * If the staff member asks in English, reply in English!\n\n"
            . "PDF REPORT GENERATION (LIMITED TO STAFF OPERATIONAL DATA):\n"
            . "- Whenever the staff member asks for a **PDF**, **preview**, **report**, **list**, **table**, or **comparison** (such as checked-in guests, due/overdue checkouts, reservations for a date, guest demographics, reschedule requests, or amenity rates):\n"
            . "  1. STRICTLY DO NOT output a Markdown table or a long bulleted list of rows in the chatbox! Keep the visible message to 1–2 brief sentences confirming the PDF report is ready to preview.\n"
            . "  2. ALWAYS append a valid JSON block wrapped in `[PDF_REPORT]` and `[/PDF_REPORT]` at the very end of your message:\n"
            . "     `[PDF_REPORT]{\"title\":\"Report Title\",\"subtitle\":\"Date or Scope\",\"summary\":[\"Metric: Value\"],\"columns\":[\"Col 1\",\"Col 2\"],\"rows\":[[\"Val 1\",\"Val 2\"]],\"notes\":\"Optional note\",\"orientation\":\"portrait\"}[/PDF_REPORT]`\n"
            . "  3. Set `orientation` to `\"landscape\"` if there are 6 or more columns, otherwise `\"portrait\"`. NEVER include staff accounts, admin accounts, or credentials.\n\n"
            . "=== LIVE STAFF OPERATIONS & DATABASE CONTEXT ===\n"
            . $staffContext;

        $messagesPayload = [
            [
                'role' => 'system',
                'content' => $systemPrompt
            ]
        ];

        // Retrieve past conversation history from database (or fallback to request payload)
        if ($userId && $userMsgRecord) {
            $pastDbMessages = ChatbotMessage::forUser('staff', $userId)
                ->where('id', '<', $userMsgRecord->id)
                ->latest('id')
                ->take(6)
                ->get()
                ->reverse();

            foreach ($pastDbMessages as $msg) {
                // Safeguard against context poisoning: never feed safety checks or confused loops back to the model
                if (preg_match('/(?:user\s+safety|response\s+safety)/i', $msg->content) || str_contains($msg->content, "im confuse can you state it again")) {
                    continue;
                }
                $messagesPayload[] = [
                    'role' => $msg->role,
                    'content' => $msg->content,
                ];
            }
        } else {
            $history = $request->input('history', []);
            if (is_array($history) && !empty($history)) {
                $recentHistory = array_slice($history, -4);
                foreach ($recentHistory as $turn) {
                    if (!empty($turn['content']) && in_array($turn['role'], ['user', 'assistant'])) {
                        if (preg_match('/(?:user\s+safety|response\s+safety)/i', $turn['content']) || str_contains($turn['content'], "im confuse can you state it again")) {
                            continue;
                        }
                        $messagesPayload[] = [
                            'role' => $turn['role'],
                            'content' => $turn['content']
                        ];
                    }
                }
            }
        }

        $messagesPayload[] = [
            'role' => 'user',
            'content' => $userMessage
        ];

        $openAiModel = config('services.openai.model') ?: env('OPENAI_MODEL', 'gpt-6-luna');
        $openAiBaseUrl = rtrim(config('services.openai.base_url') ?: env('OPENAI_BASE_URL', 'https://api.openai.com/v1'), '/');

        $rawReply = '';
        $activeModel = null;
        $fallbackReason = null;

        $isManuallySelectedOpenAi = $request->filled('model') && ($requestedModel === 'gpt-6-luna');
        $shouldTryOpenAi = ($requestedModel === 'gpt-6-luna' || str_contains($requestedModel, 'gpt-6') || str_contains($requestedModel, 'openai') || $requestedModel === 'auto');

        // If staff manually selected OpenAI GPT-6 Luna, but it has 0 credits:
        // Strictly prevent silent fallback so staff is immediately informed!
        if ($isManuallySelectedOpenAi && !OpenAiKeyService::isAvailable()) {
            $keyStatus = OpenAiKeyService::getStatus();
            return response()->json([
                'reply' => "⚠️ **OpenAI GPT-6 Luna** cannot be used: You have 0 credits remaining on your OpenAI account (" . ($keyStatus['message'] ?? 'Credit balance exhausted') . ").\n\nPlease add credits at [OpenAI Billing](https://platform.openai.com/billing) or switch the AI model to **OpenRouter Free (Backup)**.",
                'active_model' => 'none',
                'fallback_reason' => 'OpenAI GPT-6 Luna credits are 0. Auto-fallback disabled for manual model selection.',
                'openai_status' => $keyStatus,
                'openrouter_status' => OpenRouterKeyService::getStatus(),
            ]);
        }

        // 1. Primary Model: OpenAI GPT-6 Luna
        if ($shouldTryOpenAi && !empty($openAiKey) && OpenAiKeyService::isAvailable()) {
            try {
                $openAiPayload = [
                    'model' => $openAiModel,
                    'messages' => $messagesPayload,
                    'max_completion_tokens' => 1200,
                ];
                if (!str_contains($openAiModel, 'gpt-6') && !str_contains($openAiModel, 'o1') && !str_contains($openAiModel, 'o3')) {
                    $openAiPayload['temperature'] = 0.2;
                }

                $openAiResponse = Http::timeout(25)->withHeaders([
                    'Authorization' => 'Bearer ' . $openAiKey,
                    'Content-Type' => 'application/json',
                ])->post("{$openAiBaseUrl}/chat/completions", $openAiPayload);

                if ($openAiResponse->successful()) {
                    OpenAiKeyService::markActive();
                    $data = $openAiResponse->json();
                    $msgObj = $data['choices'][0]['message'] ?? [];
                    $candidate = trim($msgObj['content'] ?? '');
                    if (!empty($candidate)) {
                        $rawReply = $candidate;
                        $activeModel = 'gpt-6-luna';
                    }
                } else {
                    $openAiStatus = OpenAiKeyService::markFromCompletionResponse($openAiResponse->status(), $openAiResponse->body());
                    Log::warning("Staff Chatbot OpenAI Error (HTTP {$openAiResponse->status()}): " . $openAiResponse->body());
                    if ($isManuallySelectedOpenAi) {
                        return response()->json([
                            'reply' => "⚠️ **OpenAI GPT-6 Luna** cannot be used: You have 0 credits remaining on your OpenAI account (" . ($openAiStatus['message'] ?? 'Credit balance exhausted') . ").\n\nPlease add credits at [OpenAI Billing](https://platform.openai.com/billing) or switch the AI model to **OpenRouter Free (Backup)**.",
                            'active_model' => 'none',
                            'fallback_reason' => 'OpenAI GPT-6 Luna credits are 0.',
                            'openai_status' => $openAiStatus,
                            'openrouter_status' => OpenRouterKeyService::getStatus(),
                        ]);
                    }
                    $fallbackReason = 'OpenAI GPT-6 Luna credits are 0 or unavailable; automatically switched to OpenRouter Free.';
                }
            } catch (\Exception $e) {
                Log::warning('Staff Chatbot OpenAI Exception: ' . $e->getMessage());
                if ($isManuallySelectedOpenAi) {
                    return response()->json([
                        'reply' => "⚠️ **OpenAI GPT-6 Luna** connection failed: " . $e->getMessage() . ".\n\nPlease switch to **OpenRouter Free (Backup)** in the AI Model selector.",
                        'active_model' => 'none',
                        'fallback_reason' => 'OpenAI connection error.',
                        'openai_status' => OpenAiKeyService::getStatus(),
                        'openrouter_status' => OpenRouterKeyService::getStatus(),
                    ]);
                }
                $fallbackReason = 'OpenAI connection error; automatically switched to OpenRouter Free.';
            }
        } elseif ($shouldTryOpenAi && !$isManuallySelectedOpenAi) {
            $fallbackReason = 'OpenAI GPT-6 Luna key is missing, expired, or credit is 0; automatically using OpenRouter Free backup.';
        }

        // 2. Backup Model: OpenRouter Free
        if (empty($rawReply) && !empty($openRouterKey)) {
            try {
                $requestPayload = [
                    'messages' => $messagesPayload,
                    'max_tokens' => 1200,
                    'temperature' => 0.2,
                    'models' => [
                        'recursive/flint-v1.0:free',
                        'liquid/lfm-2.5-2.6b:free',
                        'openrouter/free',
                    ],
                ];

                $response = Http::timeout(15)->withHeaders([
                    'Authorization' => 'Bearer ' . $openRouterKey,
                    'Content-Type' => 'application/json',
                    'HTTP-Referer' => request()->getHttpHost(),
                    'X-Title' => 'Hinaguan Nature Park Staff Portal',
                ])->post("https://openrouter.ai/api/v1/chat/completions", $requestPayload);

                if ($response->successful()) {
                    OpenRouterKeyService::markActive();
                    $data = $response->json();
                    $msgObj = $data['choices'][0]['message'] ?? [];
                    $candidate = trim($msgObj['content'] ?? '');

                    if (empty($candidate) && !empty($msgObj['reasoning'])) {
                        $candidate = $this->cleanChatbotReply($msgObj['reasoning']);
                    }

                    if (!empty($candidate)) {
                        $rawReply = $candidate;
                        $activeModel = 'openrouter/free';
                    }
                } else {
                    $keyStatus = OpenRouterKeyService::markFromCompletionResponse($response->status(), $response->body());
                    Log::warning('Staff Chatbot OpenRouter Error (engaging intelligent fallback): ' . $response->body());
                }
            } catch (\Exception $e) {
                Log::warning('Staff Chatbot OpenRouter Exception: ' . $e->getMessage());
            }
        }

        // 3. Deliver Output or Fallback to Local Database Intelligence Engine
        if (!empty($rawReply)) {
            $pdfMeta = $this->extractAndStorePdfReport($rawReply, $userId, $authUser['name'] ?? 'Staff Member', $userMessage);
            $reply = $this->cleanChatbotReply($pdfMeta['reply']);
            $storedContent = $reply;
            if (!empty($pdfMeta['pdf_url'])) {
                $storedContent .= "\n[PDF_LINK:" . $pdfMeta['pdf_url'] . "|" . ($pdfMeta['pdf_title'] ?? 'Preview PDF') . "]";
            }

            if ($userId) {
                ChatbotMessage::create([
                    'user_type' => 'staff',
                    'user_id' => $userId,
                    'role' => 'assistant',
                    'content' => $storedContent,
                    'model' => $activeModel ?: 'ai',
                ]);
            }

            return response()->json([
                'reply' => $reply,
                'pdf_url' => $pdfMeta['pdf_url'],
                'pdf_title' => $pdfMeta['pdf_title'],
                'active_model' => $activeModel,
                'fallback_reason' => $fallbackReason,
                'openai_status' => OpenAiKeyService::getStatus(),
                'openrouter_status' => OpenRouterKeyService::getStatus(),
            ]);
        }

        $keyStatus = OpenRouterKeyService::getStatus();
        $fallback = $this->generateDirectStaffFallbackResponse($userMessage);
        if ($userId) {
            ChatbotMessage::create([
                'user_type' => 'staff',
                'user_id' => $userId,
                'role' => 'assistant',
                'content' => $fallback,
                'model' => 'local/fallback',
            ]);
        }

        return response()->json([
            'reply' => $fallback,
            'active_model' => 'local/fallback',
            'fallback_reason' => $fallbackReason ?: 'External cloud LLMs unavailable; local intelligence engine active.',
            'openai_status' => OpenAiKeyService::getStatus(),
            'openrouter_status' => $keyStatus,
        ]);
    }

    /**
     * Get saved chat history for the logged-in staff member.
     */
    public function history(Request $request)
    {
        $authUser = session('auth_user');
        if (!$authUser || empty($authUser['id'])) {
            return response()->json(['messages' => []]);
        }

        $confusedFallback = "I'm sorry, i couldnt understand and im confuse can you state it again";

        $messages = ChatbotMessage::forUser('staff', (int) $authUser['id'])
            ->orderBy('id', 'asc')
            ->get(['id', 'role', 'content', 'created_at'])
            ->map(function ($msg) use ($confusedFallback) {
                $content = $msg->content;
                $pdfUrl = null;
                $pdfTitle = null;
                if (preg_match('/\[PDF_LINK:([^|\]]+)\|([^\]]*)\]/', $content, $pdfMatch)) {
                    $pdfUrl = trim($pdfMatch[1]);
                    $pdfTitle = trim($pdfMatch[2]);
                    $content = trim(str_replace($pdfMatch[0], '', $content));
                }
                if (preg_match('/(?:user\s+safety|response\s+safety)/i', $content)) {
                    $content = $confusedFallback;
                }
                return [
                    'id' => $msg->id,
                    'role' => $msg->role,
                    'content' => $content,
                    'pdf_url' => $pdfUrl,
                    'pdf_title' => $pdfTitle,
                    'isBot' => $msg->role === 'assistant',
                    'created_at' => $msg->created_at?->toIso8601String(),
                ];
            });

        return response()->json([
            'messages' => $messages,
            'active_model' => OpenAiKeyService::isAvailable() ? 'gpt-6-luna' : 'openrouter/free',
            'openai_status' => OpenAiKeyService::getStatus(),
            'openrouter_status' => OpenRouterKeyService::getStatus(),
        ]);
    }

    /**
     * Clear all saved chat history for the logged-in staff member.
     */
    public function clear(Request $request)
    {
        $authUser = session('auth_user');
        if (!$authUser || empty($authUser['id'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        ChatbotMessage::forUser('staff', (int) $authUser['id'])->delete();

        return response()->json(['success' => true, 'message' => 'Conversation history cleared.']);
    }

    /**
     * Generate real-time responsive / proactive AI greeting with contextual insight & follow-up question.
     */
    public function proactiveMessage(Request $request)
    {
        $authUser = session('auth_user') ?? [];
        if (empty($authUser) || empty($authUser['id'])) {
            return response()->json(['has_message' => false], 401);
        }

        $userId = (int) $authUser['id'];
        $rawName = !empty($authUser['name']) ? trim($authUser['name']) : 'Staff';
        $firstName = explode(' ', $rawName)[0];
        $now = now();
        $todayStr = $now->toDateString();
        $hour = (int) $now->format('G');
        $timeOfDay = ($hour < 12) ? 'morning' : (($hour < 17) ? 'afternoon' : 'evening');

        $settings = ParkSetting::first();
        $isParkClosed = ($settings?->park_status ?? 'open') === 'closed';
        $closeDesc = $settings?->close_description ?: 'scheduled maintenance';

        $sessionKeysName = "staff_announced_keys_{$userId}";
        $announcedKeys = (array) session($sessionKeysName, []);
        $clientKeys = array_filter(explode(',', (string) $request->query('announced_keys', '')));
        foreach ($clientKeys as $ck) {
            $announcedKeys[$ck] = true;
        }

        $resSessionKey = "staff_last_announced_res_id_{$userId}";
        $clientLastAnnounced = (int) $request->query('last_announced_res_id', 0);
        $sessionLastAnnounced = (int) session($resSessionKey, 0);
        $lastAnnouncedResId = max($clientLastAnnounced, $sessionLastAnnounced);

        // 1. Pending Reservations needing staff action (matching reservations awaiting confirmation)
        $pendingQuery = Reservation::query()
            ->whereIn('status', ['Pending', 'pending'])
            ->where(function ($query) {
                $query->whereNull('check_in')
                    ->orWhere('check_in', '');
            });

        $pendingCount = (clone $pendingQuery)->count();
        $latestPending = (clone $pendingQuery)->latest('id')->first();

        // Check if there is an unannounced brand new reservation
        $isBrandNew = false;
        if ($latestPending) {
            if ($lastAnnouncedResId === 0) {
                // On initial load, announce if created recently (last 15 mins) or if forced/new activity triggered
                $isRecent = $latestPending->created_at && $latestPending->created_at->diffInMinutes(now()) <= 15;
                if ($isRecent || $request->boolean('force')) {
                    $isBrandNew = true;
                } else {
                    $lastAnnouncedResId = $latestPending->id;
                    session([$resSessionKey => $latestPending->id]);
                }
            } elseif ($latestPending->id > $lastAnnouncedResId) {
                $isBrandNew = true;
            }
        }

        // 2. Checkouts Due or Overdue Today (includes past scheduled dates if staff forgot to check them out)
        $dueCheckoutsCount = Reservation::where('status', 'Checked In')
            ->whereNull('check_out')
            ->where(function ($q) use ($todayStr) {
                $q->whereDate('end_date', '<=', $todayStr)
                  ->orWhere(function ($q2) use ($todayStr) {
                      $q2->whereNull('end_date')->whereDate('reservation_date', '<=', $todayStr);
                  });
            })
            ->count();

        // 3. Checked-In Active Guests
        $activeGuestsCount = ReservationGuest::whereNull('checked_out_at')
            ->whereHas('reservation', fn($q) => $q->where('status', 'Checked In'))
            ->count();

        // 4. Revenue Comparisons
        $todayRevenue = (float) Reservation::whereDate('created_at', $todayStr)
            ->orWhereDate('reservation_date', $todayStr)
            ->sum('amount_paid');

        $yesterdayStr = $now->copy()->subDay()->toDateString();
        $yesterdayRevenue = (float) Reservation::whereDate('created_at', $yesterdayStr)
            ->orWhereDate('reservation_date', $yesterdayStr)
            ->sum('amount_paid');

        // 5. Live Weather
        $weatherCondition = 'Clear skies';
        $tempC = 29;
        $rainChance = 10;
        $isRaining = false;

        try {
            $weatherData = app(WeatherService::class)->getMultiDayForecast(1);
            if (!empty($weatherData['now'])) {
                $tempC = $weatherData['now']['temp_c'] ?? $tempC;
                $weatherCondition = $weatherData['now']['condition'] ?? $weatherCondition;
                $rainChance = $weatherData['now']['chance_of_rain'] ?? $rainChance;
                $isRaining = !empty($weatherData['now']['is_raining']) || $rainChance >= 60;
            }
        } catch (\Throwable $e) {
            // gracefully fallback
        }

        // Intelligently select the most timely insight scenario
        $scenario = 'default';
        $currentKey = "briefing_{$todayStr}_{$timeOfDay}";
        $headline = 'Shift Briefing';
        $message = "Good {$timeOfDay}, {$firstName}! All park operations are running smoothly today.";
        $followUp = "Would you like me to walk you through today's expected schedule or guest demographics?";
        $quickActionPrompt = "Give me an overview of today's schedule and expected guests";
        $actionBtnLabel = "View Overview";

        if ($isParkClosed) {
            $scenario = 'park_closed';
            $currentKey = "closed_{$closeDesc}";
            $headline = 'Park Closed Notice';
            $message = "Hey {$firstName}, just a reminder that the park is currently set to Closed (\"{$closeDesc}\").";
            $followUp = "Would you like to review operational details or check guest inquiries?";
            $quickActionPrompt = "Tell me the park closure status and guest guidelines";
            $actionBtnLabel = "Check Status";
        } elseif ($isBrandNew && $latestPending) {
            $scenario = 'pending_reservations';
            $currentKey = "pending_res_{$latestPending->id}";
            $headline = 'New Reservation';
            $message = "Hey {$firstName}, a new reservation is booked right now, go and check it!";
            $followUp = "Would you like me to summarize the booking details for {$latestPending->booker_name}?";
            $quickActionPrompt = "Summarize new reservation #{$latestPending->id} for {$latestPending->booker_name}";
            $actionBtnLabel = "Check Reservation";
            $lastAnnouncedResId = $latestPending->id;
            session([$resSessionKey => $latestPending->id]);
        } elseif ($dueCheckoutsCount > 0) {
            $scenario = 'due_checkouts';
            $currentKey = "due_checkouts_{$dueCheckoutsCount}_{$todayStr}";
            $headline = 'Due Checkouts';
            $plural = $dueCheckoutsCount > 1 ? "{$dueCheckoutsCount} reservations" : "1 reservation";
            $message = "Hey {$firstName}, we have {$plural} due or overdue for checkout today.";
            $followUp = "Would you like me to pull up their departure details and check for any outstanding balances or pending checkouts?";
            $quickActionPrompt = "Who is due for checkout today and do they have remaining balances?";
            $actionBtnLabel = "View Checkouts";
        } elseif ($todayRevenue > 0 && $todayRevenue >= $yesterdayRevenue) {
            $scenario = 'revenue_growth';
            $currentKey = "revenue_{$todayRevenue}_{$todayStr}";
            $headline = 'Revenue Milestone';
            $revFormatted = number_format($todayRevenue, 2);
            $message = "Wow {$firstName}, our revenue increased today, reaching ₱{$revFormatted}!";
            $followUp = "Would you like me to compare our current revenue and past collections?";
            $quickActionPrompt = "Compare current revenue with past collections and show top amenities";
            $actionBtnLabel = "Compare Revenue";
        } elseif ($activeGuestsCount >= 10) {
            $scenario = 'high_occupancy';
            $currentKey = "occupancy_" . floor($activeGuestsCount / 5) . "_{$todayStr}";
            $headline = 'Park Occupancy';
            $message = "Hey {$firstName}, the park is lively right now with {$activeGuestsCount} active guests inside!";
            $followUp = "Would you like me to check which cottages and amenities are still available for walk-ins?";
            $quickActionPrompt = "Check amenity availability and occupied slots for walk-ins";
            $actionBtnLabel = "Check Availability";
        } elseif ($isRaining || $rainChance >= 40) {
            $scenario = 'weather_rain';
            $currentKey = "weather_rain_{$weatherCondition}_" . round($rainChance / 20) . "_" . round($tempC / 2);
            $headline = 'Weather Alert';
            $message = "Heads up {$firstName}, there's a {$rainChance}% chance of rain in Jasaan ({$weatherCondition}, {$tempC}°C).";
            $followUp = "Would you like me to check the 3-day weather forecast for upcoming outdoor bookings?";
            $quickActionPrompt = "Check 3-day weather forecast and rain outlook";
            $actionBtnLabel = "Check Weather";
        } elseif (preg_match('/clear|sunny/i', $weatherCondition) || $tempC >= 27) {
            $scenario = 'weather_sunny';
            $currentKey = "weather_sunny_{$weatherCondition}_" . round($tempC / 2);
            $headline = 'Weather & Arrivals';
            $message = "Woah {$firstName}, we got nice weather right now in Jasaan ({$tempC}°C, {$weatherCondition})!";
            $followUp = "Would you like an overview of expected guest arrivals and remaining day slots?";
            $quickActionPrompt = "Show expected arrivals and day slot availability for today";
            $actionBtnLabel = "View Arrivals";
        }

        // If this exact announcement was already made and not forced, do not re-announce
        $alreadyAnnounced = !empty($announcedKeys[$currentKey]);
        if ($alreadyAnnounced && !$request->boolean('force')) {
            return response()->json([
                'has_message' => false,
                'scenario' => $scenario,
                'announced_key' => $currentKey,
                'announced_keys' => array_keys($announcedKeys),
                'announced_res_id' => $lastAnnouncedResId,
                'timestamp' => $now->toDateTimeString(),
                'openrouter_status' => OpenRouterKeyService::getStatus(),
            ]);
        }

        // Update announced keys in session
        $announcedKeys[$currentKey] = true;
        session([$sessionKeysName => $announcedKeys]);

        $fullSpeech = "{$message}\n\n{$followUp}";

        // Persist message to database if not already saved recently
        $lastMessage = ChatbotMessage::forUser('staff', $userId)->orderByDesc('id')->first();
        if (!$lastMessage || $lastMessage->content !== $fullSpeech) {
            ChatbotMessage::create([
                'user_type' => 'staff',
                'user_id' => $userId,
                'role' => 'assistant',
                'content' => $fullSpeech,
                'model' => 'openrouter/free',
            ]);
        }

        return response()->json([
            'has_message' => true,
            'scenario' => $scenario,
            'headline' => $headline,
            'message' => $message,
            'follow_up' => $followUp,
            'full_speech' => $fullSpeech,
            'quick_action_prompt' => $quickActionPrompt,
            'action_button_text' => $actionBtnLabel,
            'announced_key' => $currentKey,
            'announced_keys' => array_keys($announcedKeys),
            'announced_res_id' => $lastAnnouncedResId,
            'timestamp' => $now->toDateTimeString(),
            'openrouter_status' => OpenRouterKeyService::getStatus(),
        ]);
    }

    /**
     * Clean raw AI response to strip thinking processes, reasoning tags, numbered scratchpad steps, and draft labels.
     */
    private function cleanChatbotReply(string $reply): string
    {
        $confusedFallback = "I'm sorry, i couldnt understand and im confuse can you state it again";

        if (empty(trim($reply))) {
            return $confusedFallback;
        }

        $text = trim($reply);

        // Check for safety evaluation/guardrail responses (e.g. "User Safety: safe\nResponse Safety: safe")
        if (preg_match('/(?:user\s+safety|response\s+safety)/i', $reply) || preg_match('/(?:user\s+safety|response\s+safety)/i', $text)) {
            $strippedSafety = trim(preg_replace('/^(?:user|response)\s*safety\s*:\s*[^\r\n]*/im', '', $text));
            if (empty($strippedSafety) || preg_match('/(?:user\s+safety|response\s+safety)/i', $strippedSafety)) {
                return $confusedFallback;
            }
            $text = $strippedSafety;
        }

        // 1. Strip XML-like thinking/reasoning tags (<think>...</think>, <thought>...</thought>, etc.)
        $text = preg_replace('/<(?:think|thought|reasoning|scratchpad|analysis|internal)>.*?<\/(?:think|thought|reasoning|scratchpad|analysis|internal)>/is', '', $text);
        $text = preg_replace('/<(?:think|thought|reasoning|scratchpad|analysis|internal)>.*$/is', '', $text);

        // 2. If the model outputs a draft or final answer section at the end (e.g., "Draft:\n"...", "Final Response:", "Response:"), extract only that answer!
        if (preg_match('/(?:^|\n)\s*(?:Draft|Final\s+Response|Final\s+Answer|Actual\s+Response|Clean\s+Response|Response|Output|Assistant\s+Reply):\s*(.+)$/is', $text, $matches)) {
            $extracted = trim($matches[1]);
            if (!empty($extracted)) {
                $text = $extracted;
            }
        }

        // 3. If there is a "3. Formulate Response:" or "3. Response:" step with the final answer
        if (preg_match('/(?:^|\n)\s*\d+\.\s*(?:Formulate|Draft|Response|Output|Answer|Final\s+Step).*?:\s*\n*(.+)$/is', $text, $matches)) {
            $extracted = trim($matches[1]);
            if (!empty($extracted)) {
                $text = $extracted;
            }
        }

        // 4. Strip block-level thinking/process headers (e.g. "Here's a thinking process:", "Thinking Process:", "Thought Process:", "Analysis:")
        $text = preg_replace('/^(?:Here\'?s\s+(?:a\s+)?(?:thinking|reasoning)\s+process|Thinking\s+Process|Thought\s+Process|Reasoning\s+Process|Chain\s+of\s+Thought|Internal\s+Analysis|Analysis):\s*/im', '', $text);

        // 5. Filter out paragraphs that are numbered chain-of-thought analysis steps
        $paragraphs = preg_split('/\r?\n\s*\r?\n/', $text);
        if (count($paragraphs) > 1) {
            $filtered = [];
            foreach ($paragraphs as $p) {
                $trimmedP = trim($p);
                // If paragraph starts with a chain-of-thought / scratchpad step header, discard it
                if (preg_match('/^\d+\.\s*(?:Analyze|Analysis|Check|Retrieve|Search|Formulate|Draft|Understand|Examine|Review|Identify|Determine|Plan|Context|Task|Step|Consider|Thought|Think|Scenario|User|Intent|Input|Knowledge)/i', $trimmedP)) {
                    continue;
                }
                // If paragraph is solely meta reasoning bullets like "- User said...", "- Context: ...", discard it
                if (preg_match('/^(?:[-*•]\s+(?:User\s+said|Context:|Previous\s+turns:|The\s+|Now\s+|I\s+should|Mention\s+the|Direct\s+answer|No\s+thinking|Natural,))/i', $trimmedP)) {
                    continue;
                }
                $filtered[] = $p;
            }
            if (!empty($filtered)) {
                $text = implode("\n\n", $filtered);
            }
        }

        // 6. Strip any leftover "Draft:", "Response:", "Answer:" labels at start
        $text = preg_replace('/^(?:Draft|Final\s+Response|Final\s+Answer|Response|Output|Answer|Reply):\s*/i', '', trim($text));

        // 7. Strip leading bot/role prefixes like "Bren:", "HinaguanBot:", "StaffBot:", "AdminBot:", "Assistant:"
        $text = preg_replace('/^(?:Bren(?:\s+AI\s+Assistant)?|HinaguanBot|StaffBot|AdminBot|GuestBot|Bot|Assistant|AI):\s*/i', '', trim($text));

        // 8. Strip surrounding quotation marks if the draft was wrapped in quotes (e.g., `"Right now, ..."` or `'Right now, ...'`)
        $text = trim($text);
        if ((str_starts_with($text, '"') && str_ends_with($text, '"')) || (str_starts_with($text, "'") && str_ends_with($text, "'"))) {
            if (strlen($text) >= 2) {
                $text = trim(substr($text, 1, -1));
            }
        }
        // Also strip a leading quote if the draft was cut off with an unclosed leading quote (e.g. `"Right now, ...`)
        if (str_starts_with($text, '"') && substr_count($text, '"') === 1) {
            $text = ltrim($text, '"');
        }

        $cleaned = trim($text);
        if (empty($cleaned) || preg_match('/(?:user\s+safety|response\s+safety)/i', $cleaned)) {
            return $confusedFallback;
        }

        return $cleaned;
    }

    private function getStaffContext(string $message): string
    {
        $context = '';
        $now = now();
        $todayStr = $now->toDateString();
        $currentTimeStr = $now->format('F j, Y - g:i A');

        $context .= "Current Date/Time: {$currentTimeStr}\n";

        // BASELINE: Official Park Settings & Live Rates from park_settings table
        $settings = ParkSetting::first();
        if ($settings) {
            $isOpen = ($settings->park_status ?? 'open') === 'open';
            $statusStr = $isOpen 
                ? "OPEN (Operating normally for day and night visitors)" 
                : "CLOSED (Reason: " . ($settings->close_description ?: 'Temporarily closed for maintenance') . ")";

            $dayStart = $settings->daytime_start ? Carbon::parse($settings->daytime_start)->format('g:i A') : '8:00 AM';
            $dayEnd = $settings->daytime_end ? Carbon::parse($settings->daytime_end)->format('g:i A') : '5:00 PM';
            $nightStart = $settings->nighttime_start ? Carbon::parse($settings->nighttime_start)->format('g:i A') : '6:00 PM';
            $nightEnd = $settings->nighttime_end ? Carbon::parse($settings->nighttime_end)->format('g:i A') : '8:00 AM';

            $openTime = $settings->opening_time ? Carbon::parse($settings->opening_time)->format('g:i A') : '8:00 AM';
            $closeTime = $settings->closing_time ? Carbon::parse($settings->closing_time)->format('g:i A') : '5:00 PM';

            $dayAdult = number_format((float) ($settings->daytime_adult_entrance_fee ?? 0), 2);
            $dayChild = (float) ($settings->daytime_child_entrance_fee ?? 0);
            $dayChildStr = $dayChild > 0 ? "₱" . number_format($dayChild, 2) : "₱0.00 (FREE for children)";

            $nightAdult = number_format((float) ($settings->nighttime_adult_entrance_fee ?? 0), 2);
            $nightChild = (float) ($settings->nighttime_child_entrance_fee ?? 0);
            $nightChildStr = $nightChild > 0 ? "₱" . number_format($nightChild, 2) : "₱0.00 (FREE for children)";

            $dayPool = number_format((float) ($settings->day_pool_fee ?? 0), 2);
            $nightPool = number_format((float) ($settings->night_pool_fee ?? 0), 2);

            $brendaStatus = $settings->brenda_available ? "YES (Brenda Mage is available / at the park)" : "NO (Brenda Mage is not available today)";

            $context .= "\n[OFFICIAL PARK SETTINGS & LIVE RATES (park_settings)]:\n"
                . "- Park Operational Status: {$statusStr}\n"
                . "- General Park Hours: {$openTime} to {$closeTime}\n"
                . "- Daytime Session Hours: {$dayStart} - {$dayEnd} | Adult: ₱{$dayAdult}, Child (12 & below): {$dayChildStr}\n"
                . "- Nighttime Session Hours: {$nightStart} - {$nightEnd} | Adult: ₱{$nightAdult}, Child (12 & below): {$nightChildStr}\n"
                . "- Swimming Pool Access Fees: Day: ₱{$dayPool}/person, Night: ₱{$nightPool}/person\n"
                . "- Brenda Mage Presence: {$brendaStatus}\n"
                . "- Contact: " . ($settings->contact_number ?: '0985-323-9532') . " | Email: " . ($settings->email ?: 'parkhinaguan@gmail.com') . "\n";
        }

        // QUICK OPERATIONAL SNAPSHOT (Always present for baseline awareness)
        $checkedInCount = Reservation::where('status', 'Checked In')->count();
        $totalCheckedInGuests = (int) Reservation::where('status', 'Checked In')->sum('number_of_guests');
        $dueCheckoutsCount = Reservation::where('status', 'Checked In')
            ->whereNull('check_out')
            ->where(function ($q) use ($todayStr) {
                $q->whereDate('end_date', '<=', $todayStr)
                  ->orWhere(function ($q2) use ($todayStr) {
                      $q2->whereNull('end_date')->whereDate('reservation_date', '<=', $todayStr);
                  });
            })->count();
        $pendingCount = Reservation::where('status', 'pending')->count();
        $todayRevenue = (float) Reservation::whereDate('reservation_date', $todayStr)
            ->orWhereDate('created_at', $todayStr)
            ->sum('amount_paid');

        $context .= "\n[TODAY'S OPERATIONAL SUMMARY]:\n"
            . "- Active Checked-in: {$checkedInCount} reservations ({$totalCheckedInGuests} guests currently on site)\n"
            . "- Due / Overdue Checkouts: {$dueCheckoutsCount} reservations (scheduled today or past scheduled date with checkout pending)\n"
            . "- Pending Online Bookings Awaiting Action: {$pendingCount}\n"
            . "- Today's Collected Revenue: ₱" . number_format($todayRevenue, 2) . "\n";

        // INTELLIGENT CONNECTED TOPIC DETECTION (Retrieves data only if it connects to the user's inquiry)
        $topics = $this->detectStaffTopics($message);

        // 1. SPECIFIC ENTITY SEARCH (Reservation by ID or Customer / Booker by Name or Phone)
        if (!empty($topics['specific_entity']) || !empty($topics['search_terms'])) {
            $matchedReservations = collect();

            if (!empty($topics['specific_id'])) {
                $foundById = Reservation::with(['reservationAmenities.amenity', 'reservationGuests.customer', 'entranceFee', 'reservationCharges', 'rescheduleRequests'])
                    ->find($topics['specific_id']);
                if ($foundById) {
                    $matchedReservations->push($foundById);
                }
            }

            if (!empty($topics['search_terms'])) {
                foreach ($topics['search_terms'] as $term) {
                    $found = Reservation::with(['reservationAmenities.amenity', 'reservationGuests.customer', 'entranceFee', 'reservationCharges', 'rescheduleRequests'])
                        ->where(function ($q) use ($term) {
                            $q->where('booker_name', 'like', "%{$term}%")
                              ->orWhere('phone', 'like', "%{$term}%")
                              ->orWhere('email', 'like', "%{$term}%");
                        })
                        ->take(5)
                        ->get();
                    $matchedReservations = $matchedReservations->merge($found);
                }
            }

            $matchedReservations = $matchedReservations->unique('id');

            if ($matchedReservations->isNotEmpty()) {
                $context .= "\n[CONNECTED DATABASE RECORDS - MATCHED RESERVATIONS]:\n";
                foreach ($matchedReservations as $r) {
                    $ams = $r->reservationAmenities->map(fn ($ra) => ($ra->amenity?->amenities_name ?? 'Amenity') . " [{$ra->status}]")->implode(', ');
                    $guests = $r->reservationGuests->map(fn ($g) => $g->customer ? "{$g->customer->first_name} {$g->customer->last_name} (Age " . ($g->customer->age ?? 'N/A') . ", {$g->customer->gender})" : 'Guest')->implode(', ');
                    $charges = $r->reservationCharges->map(fn ($rc) => "{$rc->description}: ₱" . number_format($rc->amount, 2))->implode('; ');
                    $rescheds = $r->rescheduleRequests->map(fn ($rq) => "Date: {$rq->requested_date} [Status: {$rq->status}]")->implode('; ');

                    $context .= "- Reservation #{$r->id}: Booker {$r->booker_name} (Phone: {$r->phone}, Email: {$r->email})\n"
                        . "  * Status: {$r->status} ({$r->reservation_type}) | Guests: {$r->number_of_guests}\n"
                        . "  * Stay Schedule: {$r->reservation_date} [{$r->start_slot}] to " . ($r->end_date ?: $r->reservation_date) . " [" . ($r->end_slot ?: $r->start_slot) . "]\n"
                        . "  * Financials: Total: ₱" . number_format($r->total_amount, 2) . ", Paid: ₱" . number_format($r->amount_paid, 2) . ", Balance Due: ₱" . number_format($r->remaining_balance, 2) . " [{$r->payment_status}]\n"
                        . "  * Booked Amenities: " . ($ams ?: 'None') . "\n"
                        . "  * Registered Guests: " . ($guests ?: 'None recorded') . "\n";
                    if ($charges) {
                        $context .= "  * Extra Charges: {$charges}\n";
                    }
                    if ($rescheds) {
                        $context .= "  * Reschedule Requests: {$rescheds}\n";
                    }
                }
            }
        }

        // 2. RESCHEDULE REQUESTS TABLE (reschedule_requests)
        if (!empty($topics['reschedules'])) {
            $reschedRequests = RescheduleRequest::with('reservation')->orderByDesc('id')->take(10)->get();
            $context .= "\n[CONNECTED DATABASE RECORDS - RESCHEDULE REQUESTS (reschedule_requests)]:\n";
            if ($reschedRequests->isNotEmpty()) {
                foreach ($reschedRequests as $rq) {
                    $booker = $rq->reservation?->booker_name ?? 'Guest';
                    $context .= "- Request #{$rq->id} for Res #{$rq->reservation_id} ({$booker}): Original: {$rq->original_date} -> Requested: {$rq->requested_date} | Status: {$rq->status} | Reason: " . ($rq->reason ?: 'No reason stated') . "\n";
                }
            } else {
                $context .= "No reschedule requests found in database.\n";
            }
        }

        // 3. CHARGES & UNPAID BALANCES (reservation_charges & reservations)
        if (!empty($topics['charges'])) {
            $charges = ReservationCharge::with(['reservation'])->orderByDesc('id')->take(10)->get();
            $unpaidReservations = Reservation::where('remaining_balance', '>', 0)
                ->whereIn('status', ['Confirmed', 'Checked In'])
                ->orderByDesc('remaining_balance')
                ->take(10)
                ->get();

            $context .= "\n[CONNECTED DATABASE RECORDS - CHARGES & BALANCES (reservation_charges)]:\n";
            if ($charges->isNotEmpty()) {
                $context .= "Recent Charges Added:\n";
                foreach ($charges as $c) {
                    $booker = $c->reservation?->booker_name ?? 'Res #' . $c->reservation_id;
                    $am = $c->amenity?->amenities_name ? " (for {$c->amenity->amenities_name})" : "";
                    $context .= "- Charge #{$c->id}: ₱" . number_format($c->amount, 2) . " [{$c->charge_type}] for {$booker}{$am} - {$c->description} (Status: {$c->status})\n";
                }
            }
            if ($unpaidReservations->isNotEmpty()) {
                $context .= "Reservations with Remaining Balance to Collect:\n";
                foreach ($unpaidReservations as $ur) {
                    $context .= "- Res #{$ur->id}: {$ur->booker_name} | Balance Due: ₱" . number_format($ur->remaining_balance, 2) . " | Status: {$ur->status} | Phone: {$ur->phone}\n";
                }
            }
        }

        // 4. CHECK-INS & ON-SITE OCCUPANCY (reservations, reservation_amenities, reservation_guests, customers)
        if (!empty($topics['checkins']) || !empty($topics['guest_list']) || empty($topics['is_specific'])) {
            $checkedIn = Reservation::with(['reservationAmenities.amenity', 'reservationGuests.customer', 'reservationGuests.amenity'])
                ->where('status', 'Checked In')
                ->orderByDesc('check_in')
                ->get();

            $context .= "\n[CONNECTED DATABASE RECORDS - CURRENTLY CHECKED IN ON SITE ({$checkedIn->count()} reservations)]:\n";
            if ($checkedIn->isNotEmpty()) {
                foreach ($checkedIn as $res) {
                    $ams = $res->reservationAmenities->map(fn ($ra) => ($ra->amenity?->amenities_name ?? 'Amenity'))->implode(', ');
                    $balNotice = $res->remaining_balance > 0 ? " | ⚠️ BALANCE DUE: ₱" . number_format($res->remaining_balance, 2) : " | Paid";
                    $checkInAt = $res->check_in ? Carbon::parse($res->check_in) : ($res->created_at ? Carbon::parse($res->created_at) : null);
                    $checkInStr = $res->check_in ? Carbon::parse($res->check_in)->format('M d, Y g:i A') : ($res->reservation_date ? "{$res->reservation_date} ({$res->start_slot}, check-in timestamp not recorded)" : 'N/A');
                    $stayDuration = $this->formatStayDuration($res->check_in, $res->check_out, $res->reservation_date, $res->start_slot);
                    $guestNames = $res->reservationGuests->map(function ($g) use ($res) {
                        $c = $g->customer;
                        $name = $c ? trim("{$c->first_name} {$c->last_name}") : 'Guest';
                        $gIn = $res->check_in ?: $g->created_at;
                        $gDur = $this->formatStayDuration($gIn, $g->checked_out_at, $res->reservation_date, $res->start_slot);
                        $gStatus = $g->checked_out_at ? ('Checked out ' . Carbon::parse($g->checked_out_at)->format('M d g:i A')) : 'On-site';
                        return "{$name} [{$gStatus}, Stay: {$gDur}]";
                    })->implode('; ');
                    $context .= "- Res #{$res->id}: Booker {$res->booker_name} (Phone: {$res->phone}) | Pax: {$res->number_of_guests} | Check-In: {$checkInStr} | Stay Duration: {$stayDuration} | Scheduled Depart: " . ($res->end_date ?: $res->reservation_date) . " [" . ($res->end_slot ?: $res->start_slot) . "]{$balNotice} | Amenities: " . ($ams ?: 'None') . "\n";
                    if ($guestNames !== '') {
                        $context .= "  * Registered Guests: {$guestNames}\n";
                    }
                }
            } else {
                $context .= "No guests currently checked in.\n";
            }
        }

        // 4B. INDIVIDUAL GUEST LIST & STAY DURATION (reservation_guests + customers + reservations)
        if (!empty($topics['guest_list']) || !empty($topics['checkins']) || empty($topics['is_specific'])) {
            $guestRows = ReservationGuest::with(['customer', 'reservation', 'amenity'])
                ->orderByDesc('id')
                ->take(25)
                ->get();
            $totalGuestRecords = ReservationGuest::count();
            $onSiteGuestRecords = ReservationGuest::whereNull('checked_out_at')
                ->whereHas('reservation', fn ($q) => $q->where('status', 'Checked In'))
                ->count();

            $context .= "\n[CONNECTED DATABASE RECORDS - INDIVIDUAL GUEST LIST & STAY TIME (reservation_guests & customers, showing latest {$guestRows->count()} of {$totalGuestRecords} total, {$onSiteGuestRecords} currently on-site)]:\n";
            if ($guestRows->isNotEmpty()) {
                foreach ($guestRows as $rg) {
                    $c = $rg->customer;
                    $r = $rg->reservation;
                    $guestName = $c ? trim("{$c->first_name} {$c->last_name}") : 'Unknown Guest';
                    $ageStr = ($c && $c->age !== null) ? $c->age : 'N/A';
                    $genderStr = ($c && $c->gender) ? $c->gender : 'N/A';
                    $originStr = ($c && $c->is_foreigner) ? 'Foreigner' : 'Local';
                    $resId = $r ? "#{$r->id}" : 'N/A';
                    $resStatus = $r?->status ?? 'N/A';
                    $amName = $rg->amenity?->amenities_name ?? 'Entrance / Pool Only';
                    $poolStr = $rg->has_pool_access ? 'Pool: Yes' : 'Pool: No';
                    $checkInRaw = $r?->check_in ?: $rg->created_at;
                    $checkInFormatted = $checkInRaw ? Carbon::parse($checkInRaw)->format('M d, Y g:i A') : 'N/A';
                    $checkOutRaw = $rg->checked_out_at ?: $r?->check_out;
                    $checkOutFormatted = $checkOutRaw ? Carbon::parse($checkOutRaw)->format('M d, Y g:i A') : ($resStatus === 'Checked In' ? 'Still Checked In' : 'Not Checked Out');
                    $stayDur = $this->formatStayDuration($checkInRaw, $checkOutRaw, $r?->reservation_date, $r?->start_slot);

                    $context .= "- {$guestName} (Age: {$ageStr}, {$genderStr}, {$originStr}) | Res {$resId} [{$resStatus}] | Amenity: {$amName} ({$poolStr}) | Check-In: {$checkInFormatted} | Check-Out: {$checkOutFormatted} | Stay Duration: {$stayDur}\n";
                }
            } else {
                $context .= "No individual guests recorded in reservation_guests.\n";
            }
        }

        // 4C. ALL RECENT & ACTIVE RESERVATIONS (reservations + reservation_entrance_fees)
        if (!empty($topics['reservations']) || !empty($topics['entrance_fees'])) {
            $recentRes = Reservation::with(['reservationAmenities.amenity', 'entranceFee', 'reservationCharges'])
                ->orderByDesc('id')
                ->take(15)
                ->get();

            $context .= "\n[CONNECTED DATABASE RECORDS - RESERVATIONS & ENTRANCE FEES (reservations & reservation_entrance_fees, {$recentRes->count()} records)]:\n";
            foreach ($recentRes as $rr) {
                $ams = $rr->reservationAmenities->map(fn ($ra) => $ra->amenity?->amenities_name ?? 'Amenity')->implode(', ') ?: 'None';
                $checkInStr = $rr->check_in ? Carbon::parse($rr->check_in)->format('M d, Y g:i A') : 'Not yet checked in';
                $checkOutStr = $rr->check_out ? Carbon::parse($rr->check_out)->format('M d, Y g:i A') : ($rr->status === 'Checked In' ? 'Still on site' : 'N/A');
                $stayDur = $rr->check_in ? $this->formatStayDuration($rr->check_in, $rr->check_out, $rr->reservation_date, $rr->start_slot) : 'N/A';
                $entStr = $rr->entranceFee
                    ? "Entrance Fee: ₱" . number_format((float) ($rr->entranceFee->total_entrance_fee ?? 0), 2)
                    : "Entrance Fee: ₱0.00";
                $context .= "- Res #{$rr->id} [{$rr->status}]: {$rr->booker_name} | Pax: {$rr->number_of_guests} | Schedule: {$rr->reservation_date} [{$rr->start_slot}] to " . ($rr->end_date ?: $rr->reservation_date) . " [" . ($rr->end_slot ?: $rr->start_slot) . "] | Check-In: {$checkInStr} | Check-Out: {$checkOutStr} | Stay Duration: {$stayDur} | Amenities: {$ams} | {$entStr} | Total: ₱" . number_format((float) $rr->total_amount, 2) . " | Paid: ₱" . number_format((float) $rr->amount_paid, 2) . " | Bal: ₱" . number_format((float) $rr->remaining_balance, 2) . "\n";
            }
        }

        // 5. CHECKOUTS & DEPARTURES (reservations)
        if (!empty($topics['checkouts'])) {
            $todayDepartures = Reservation::with(['reservationAmenities.amenity'])
                ->where('status', 'Checked In')
                ->whereNull('check_out')
                ->where(function ($q) use ($todayStr) {
                    $q->whereDate('end_date', '<=', $todayStr)
                      ->orWhere(function ($q2) use ($todayStr) {
                          $q2->whereNull('end_date')->whereDate('reservation_date', '<=', $todayStr);
                      });
                })
                ->get();

            $context .= "\n[CONNECTED DATABASE RECORDS - DUE & OVERDUE CHECKOUTS ({$todayDepartures->count()} reservations)]:\n";
            if ($todayDepartures->isNotEmpty()) {
                foreach ($todayDepartures as $dep) {
                    $slot = $dep->end_slot ?: $dep->start_slot;
                    $expectedDate = $dep->end_date ?: $dep->reservation_date;
                    $isOverdue = $expectedDate && Carbon::parse($expectedDate)->toDateString() < $todayStr;
                    $dateNotice = $isOverdue
                        ? "⚠️ OVERDUE (Scheduled checkout was {$expectedDate} - staff checkout pending)"
                        : "Scheduled Today ({$todayStr})";
                    $expectedTime = strcasecmp((string)$slot, 'Nighttime') === 0 ? '6:00 AM (Next Morning)' : '5:00 PM - 6:00 PM (Today)';
                    $bal = $dep->remaining_balance > 0 ? " [⚠️ Collect balance: ₱" . number_format($dep->remaining_balance, 2) . "]" : " [Fully Paid]";
                    $context .= "- Res #{$dep->id}: {$dep->booker_name} ({$dateNotice} - Slot: {$slot} -> Checkout: {$expectedTime}){$bal}\n";
                }
            } else {
                $context .= "No guests currently due or overdue for departure.\n";
            }
        }

        // 6. GUEST DEMOGRAPHICS MINING (customers & reservation_guests)
        if (!empty($topics['demographics'])) {
            $allGuests = ReservationGuest::with('customer')->get();
            $kids = 0; $teens = 0; $adults = 0; $seniors = 0; $females = 0; $males = 0; $locals = 0; $foreigners = 0;

            foreach ($allGuests as $rg) {
                $c = $rg->customer;
                if (!$c) continue;

                if ($c->age !== null) {
                    if ($c->age <= 12) $kids++;
                    elseif ($c->age <= 17) $teens++;
                    elseif ($c->age <= 59) $adults++;
                    else $seniors++;
                }
                if (strtolower((string) $c->gender) === 'female') $females++;
                else $males++;

                if ($c->is_foreigner) $foreigners++;
                else $locals++;
            }

            $context .= "\n[CONNECTED DATABASE RECORDS - DEMOGRAPHICS MINING (customers & reservation_guests)]:\n"
                . "- Total Guests Recorded: {$allGuests->count()}\n"
                . "- Age Groups: Kids (0-12): {$kids}, Teens (13-17): {$teens}, Adults (18-59): {$adults}, Seniors (60+): {$seniors}\n"
                . "- Gender Breakdown: Female: {$females}, Male: {$males}\n"
                . "- Origin: Local Visitors: {$locals}, Foreign Visitors: {$foreigners}\n";
        }

        // 7. AMENITIES, RATES & INCLUSIONS (amenities & amenities_benefits)
        if (!empty($topics['amenities']) || empty($topics['is_specific'])) {
            $amenities = Amenity::with('benefits')->where('status', true)->get();
            $context .= "\n[CONNECTED DATABASE RECORDS - AMENITIES & INCLUSIONS (amenities)]:\n";
            foreach ($amenities as $am) {
                $b = $am->benefits;
                $freeEnt = ($b && $b->free_entrance) ? 'YES (Free entrance included)' : 'NO (Regular entrance fees apply)';
                $freePool = ($b && $b->free_pool) ? 'YES (Free pool included)' : 'NO (Pool fees apply)';
                $aircon = ($b && $b->is_aircon) ? 'YES (Air-conditioned)' : 'NO (Open-air / Non-aircon)';
                $addHead = number_format((float) $am->additional_per_head, 2);

                $minCap = !empty($am->minimum_capacity) ? (int) $am->minimum_capacity : 1;
                $maxCap = !empty($am->maximum_capacity) ? (int) $am->maximum_capacity : $minCap;
                $cap = ($minCap === $maxCap) ? "{$minCap} pax" : "{$minCap} to {$maxCap} pax";

                $context .= "- {$am->amenities_name} (Capacity: {$cap}):\n"
                    . "  * Day Rate: ₱" . number_format((float) $am->daytime_price, 2) . " | Night Rate: ₱" . number_format((float) $am->nighttime_price, 2) . " | Extra Head: ₱{$addHead} (Collected on arrival at check-in; not part of online downpayment)\n"
                    . "  * Inclusions: Free Entrance: {$freeEnt} | Free Pool: {$freePool} | Aircon: {$aircon}\n";
            }
        }

        // 8. PARK RULES & REGULATIONS (park_rules)
        if (!empty($topics['rules'])) {
            $rules = ParkRule::all();
            $context .= "\n[CONNECTED DATABASE RECORDS - OFFICIAL PARK RULES (park_rules)]:\n";
            foreach ($rules as $r) {
                $context .= "- {$r->rule_name}: {$r->rule_descriptions}\n";
            }
        }

        // 9. PARK EVENTS & HAPPENINGS (park_events)
        if (!empty($topics['events'])) {
            $events = ParkEvent::where('is_active', true)->orderBy('date')->get();
            $context .= "\n[CONNECTED DATABASE RECORDS - PARK EVENTS (park_events)]:\n";
            if ($events->isNotEmpty()) {
                foreach ($events as $ev) {
                    $d = $ev->date ? Carbon::parse($ev->date)->format('M d, Y') : 'Date TBA';
                    $t = $ev->time ? " at {$ev->time}" : "";
                    $context .= "- {$ev->title}: {$d}{$t} - {$ev->event}\n";
                }
            } else {
                $context .= "No active park events scheduled.\n";
            }
        }

        // 10. RECREATIONAL PARK ACTIVITIES (park_activities)
        if (!empty($topics['activities'])) {
            $activities = ParkActivity::all();
            $context .= "\n[CONNECTED DATABASE RECORDS - PARK ACTIVITIES (park_activities)]:\n";
            if ($activities->isNotEmpty()) {
                foreach ($activities as $act) {
                    $context .= "- {$act->activity}: {$act->description}\n";
                }
            } else {
                $context .= "Activities include swimming in the river/pools, sightseeing, picnics, and native relaxation.\n";
            }
        }

        // 11. GUEST REVIEWS & FEEDBACK (feedbacks & feedback_images)
        if (!empty($topics['feedback'])) {
            $feedbacks = Feedback::latest()->take(6)->get();
            $avgStars = Feedback::avg('stars');
            $context .= "\n[CONNECTED DATABASE RECORDS - REVIEWS & FEEDBACK (feedbacks)]:\n"
                . "- Average Rating: " . number_format((float) $avgStars, 1) . " / 5.0 stars (Total: " . Feedback::count() . " reviews)\n";
            foreach ($feedbacks as $fb) {
                $name = $fb->is_anonymous ? 'Anonymous Guest' : $fb->full_name;
                $context .= "- [{$fb->stars} Stars] {$name}: \"{$fb->description}\" (Replied: " . ($fb->replied ? 'Yes' : 'No') . ")\n";
            }
        }

        // 12. WEATHER & SHIFT LOGS (daily_weather_shift_logs & WeatherService)
        if (!empty($topics['weather'])) {
            $weatherLogs = DailyWeatherShiftLog::orderByDesc('log_date')->take(4)->get();
            $context .= "\n[CONNECTED DATABASE RECORDS - WEATHER SHIFT LOGS (daily_weather_shift_logs)]:\n";
            if ($weatherLogs->isNotEmpty()) {
                foreach ($weatherLogs as $wl) {
                    $context .= "- {$wl->log_date} ({$wl->shift} shift): {$wl->condition}, {$wl->temperature_c}°C, {$wl->rain_chance_percentage}% rain chance. Notes: " . ($wl->notes ?: 'None') . "\n";
                }
            }
            try {
                $weatherNow = app(WeatherService::class)->getMultiDayForecast(1);
                if (!empty($weatherNow['now'])) {
                    $context .= "Current Live Forecast for Jasaan: {$weatherNow['now']['condition']}, {$weatherNow['now']['temp_c']}°C, {$weatherNow['now']['chance_of_rain']}% rain chance.\n";
                }
            } catch (\Throwable $e) {}
        }

        // 13. ANNOUNCEMENTS & SMS (sms_notifications)
        if (!empty($topics['announcements'])) {
            $announcements = Announcement::orderByDesc('id')->take(6)->get();
            $context .= "\n[CONNECTED DATABASE RECORDS - SMS ANNOUNCEMENTS (sms_notifications)]:\n";
            if ($announcements->isNotEmpty()) {
                foreach ($announcements as $an) {
                    $context .= "- [{$an->category}] {$an->title}: \"{$an->message}\" | Recipients: {$an->recipient_count} | Status: {$an->delivery_status} | Sent: " . ($an->created_at ? $an->created_at->format('M d, Y g:i A') : 'N/A') . "\n";
                }
            } else {
                $context .= "No SMS announcements found in database.\n";
            }
        }

        // 14. SALES & CASHIER TOTALS (reservations)
        if (!empty($topics['sales'])) {
            $allRes = Reservation::all();
            $todayRes = Reservation::whereDate('reservation_date', $todayStr)->orWhereDate('created_at', $todayStr)->get();
            $thisWeekRes = Reservation::whereBetween('created_at', [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()])->get();

            $context .= "\n[CONNECTED DATABASE RECORDS - SALES & CASHIER COLLECTIONS (reservations)]:\n"
                . "- Today's Collected Sales: ₱" . number_format($todayRes->sum('amount_paid'), 2) . "\n"
                . "- This Week's Collected Sales: ₱" . number_format($thisWeekRes->sum('amount_paid'), 2) . "\n"
                . "- All-Time Total Collected: ₱" . number_format($allRes->sum('amount_paid'), 2) . "\n"
                . "- Total Pending Uncollected Balance: ₱" . number_format($allRes->sum('remaining_balance'), 2) . "\n";
        }

        // 15. ACTIVITY AUDIT TRAIL (activity_logs)
        if (!empty($topics['activity_logs'])) {
            $logs = ActivityLog::orderByDesc('id')->take(10)->get();
            $context .= "\n[CONNECTED DATABASE RECORDS - RECENT ACTIVITY AUDIT TRAIL (activity_logs)]:\n";
            if ($logs->isNotEmpty()) {
                foreach ($logs as $l) {
                    $t = $l->created_at ? $l->created_at->format('M d g:i A') : 'N/A';
                    $resId = $l->reservation_id ? " [Res #{$l->reservation_id}]" : "";
                    $context .= "- [{$t}]{$resId} {$l->description} (by {$l->actor_name})\n";
                }
            } else {
                $context .= "No activity logs recorded yet.\n";
            }
        }

        return $context;
    }

    /**
     * Detect specific topics, IDs, and search terms from the staff query.
     * Robustly tolerates misspellings, colloquialisms, Taglish, Tagalog, and Bisaya.
     */
    private function detectStaffTopics(string $message): array
    {
        $msgLower = mb_strtolower(trim($message));
        $topics = [
            'is_specific' => false,
            'specific_id' => null,
            'search_terms' => [],
            'reschedules' => false,
            'charges' => false,
            'checkins' => false,
            'checkouts' => false,
            'guest_list' => false,
            'reservations' => false,
            'entrance_fees' => false,
            'demographics' => false,
            'amenities' => false,
            'rules' => false,
            'events' => false,
            'activities' => false,
            'feedback' => false,
            'weather' => false,
            'announcements' => false,
            'sales' => false,
            'activity_logs' => false,
        ];

        // 1. Extract possible Reservation ID
        if (preg_match('/(?:#|\bres(?:ervation)?\s*#?|\bid\s*#?)\s*(\d+)/i', $msgLower, $matches)) {
            $topics['specific_id'] = (int) $matches[1];
            $topics['specific_entity'] = true;
            $topics['is_specific'] = true;
        } elseif (preg_match('/\b\d{1,6}\b/', $msgLower, $matches)) {
            $topics['specific_id'] = (int) $matches[0];
            $topics['specific_entity'] = true;
            $topics['is_specific'] = true;
        }

        // 2. Extract potential names or search words (words of 3+ letters excluding common keywords)
        $stopWords = ['the', 'and', 'for', 'are', 'what', 'who', 'how', 'pila', 'kinsa', 'unsa', 'naa', 'karon', 'kaha', 'ba', 'nga', 'ang', 'sa', 'og', 'ug', 'sino', 'ano', 'bakit', 'meron', 'wala', 'mga', 'bang', 'may', 'po', 'ngayon', 'today', 'check', 'show', 'give', 'list', 'park', 'hinaguan'];
        $words = preg_split('/[\s,\.\?!;:]+/', $msgLower);
        foreach ($words as $w) {
            $w = trim($w);
            if (mb_strlen($w) >= 3 && !in_array($w, $stopWords, true) && !is_numeric($w)) {
                // If it might be a customer name, check against Customer or Reservation booker_name
                if (Reservation::where('booker_name', 'like', "%{$w}%")->exists() || Customer::where('first_name', 'like', "%{$w}%")->orWhere('last_name', 'like', "%{$w}%")->exists()) {
                    $topics['search_terms'][] = $w;
                    $topics['specific_entity'] = true;
                    $topics['is_specific'] = true;
                }
            }
        }

        // 3. Reschedules / Date changes
        if (preg_match('/resched|reched|rebook|balhin|ilis|lipat|palit|move\s*date|postpone|change\s*date|bag[\s-]?o.*petsa/i', $msgLower)) {
            $topics['reschedules'] = true;
            $topics['is_specific'] = true;
        }

        // 4. Charges, Damages, Balances, Unpaid
        if (preg_match('/charge|penalty|penalties|damage|damages|mattress|corkage|korkage|guba|bayranan|utang|unpaid|kuwang|kulang|balance|balanse|remaining|bayad/i', $msgLower)) {
            $topics['charges'] = true;
            $topics['is_specific'] = true;
        }

        // 5. Check-ins, Headcount, Occupancy, Guest List & Stay Duration
        if (preg_match('/check[\s-]?in|sulod|loob|pumasok|nisulod|nisud|active\s*guest|headcount|occupancy|present|on[\s-]?site/i', $msgLower)) {
            $topics['checkins'] = true;
            $topics['is_specific'] = true;
        }

        if (preg_match('/\b(?:guest|guests|visitor|visitors|customer|customers)\b|stay\s*time|stay\s*duration|how\s+long|dugay|tagal|oras/i', $msgLower)) {
            $topics['guest_list'] = true;
            $topics['checkins'] = true;
            $topics['reservations'] = true;
            $topics['is_specific'] = true;
        }

        if (preg_match('/\b(?:reserv|booking|bookings|pending|confirmed)\b/i', $msgLower)) {
            $topics['reservations'] = true;
            $topics['is_specific'] = true;
        }

        if (preg_match('/\b(?:entrance|pool\s*fee)\b/i', $msgLower)) {
            $topics['entrance_fees'] = true;
            $topics['is_specific'] = true;
        }

        // 6. Checkouts, Departures
        if (preg_match('/check[\s-]?out|chekot|chckout|departure|gawas|nigawas|lumabas|alis|uwian|due|countdown/i', $msgLower)) {
            $topics['checkouts'] = true;
            $topics['is_specific'] = true;
        }

        // 7. Demographics & Age / Gender Breakdown
        if (preg_match('/demograph|demograf|bata|kid|child|teen|adult|senior|tigulang|gender|lalaki|lalake|babae|babaye|male|female|foreigner|dayo|local|lokal|edad|age/i', $msgLower)) {
            $topics['demographics'] = true;
            $topics['is_specific'] = true;
        }

        // 8. Amenities, Capacities & Rates
        if (preg_match('/amenit|cottag|cotag|payag|pyag|a[\s-]?house|ahouse|function\s*hall|hall|pool|swim|ligo|langoy|aircon|capacity|kapasidad|inclusions|libre|free|bakante|availab|presyo|rate|pila|tagpila|magkano|abang|rent/i', $msgLower)) {
            $topics['amenities'] = true;
            $topics['is_specific'] = true;
        }

        // 9. Rules & Guidelines
        if (preg_match('/rule|policy|policies|patakaran|balaod|bawal|pwede|allowed|prohibit|pet|iro|aso|smok|panigarilyo|inom|liquor|alcohol|curfew|attire|swimwear|grill/i', $msgLower)) {
            $topics['rules'] = true;
            $topics['is_specific'] = true;
        }

        // 10. Events & Celebrations
        if (preg_match('/event|happen|okasyon|pista|fiesta|celebrat|concert|party|kalendaryo|holiday/i', $msgLower)) {
            $topics['events'] = true;
            $topics['is_specific'] = true;
        }

        // 11. Recreational Activities
        if (preg_match('/activit|lingaw|buhaton|kayak|sakayan|hike|hiking|trail|trek|nature\s*walk|photo|pictorial|picture|attraction/i', $msgLower)) {
            $topics['activities'] = true;
            $topics['is_specific'] = true;
        }

        // 12. Reviews & Feedbacks
        if (preg_match('/feedback|review|rating|star|reklamo|complaint|komento|comment|ingon|satisfaction/i', $msgLower)) {
            $topics['feedback'] = true;
            $topics['is_specific'] = true;
        }

        // 13. Weather & Forecast
        if (preg_match('/weather|panahon|uwan|ulan|rain|init|sunny|init\s*kaayo|bagyo|storm|temp|temperature|forecast|shift\s*log/i', $msgLower)) {
            $topics['weather'] = true;
            $topics['is_specific'] = true;
        }

        // 14. Announcements & SMS
        if (preg_match('/announc|sms|text|blast|broadcast|pahibalo|anunsyo|notif/i', $msgLower)) {
            $topics['announcements'] = true;
            $topics['is_specific'] = true;
        }

        // 15. Sales & Cashier Collections
        if (preg_match('/sale|revenue|financial|income|halin|kita|gross|koleksyon|collection|total\s*bayad|cashier|walk[\s-]?in\s*sales|online\s*sales/i', $msgLower)) {
            $topics['sales'] = true;
            $topics['is_specific'] = true;
        }

        // 16. Activity Logs & Audit Trail
        if (preg_match('/audit|log|history|kinsa\s*nag|sino\s*nag|who\s*did|who\s*checked|who\s*approved|recent\s*action|gi[\s-]?update|gi[\s-]?usab|record/i', $msgLower)) {
            $topics['activity_logs'] = true;
            $topics['is_specific'] = true;
        }

        return $topics;
    }

    /**
     * Context-aware, intelligent direct fallback response for Staff Operations.
     * Guarantees 100% uptime even when the external LLM or OpenRouter API key is unavailable.
     */
    private function generateDirectStaffFallbackResponse(string $userMessage): string
    {
        $msgLower = mb_strtolower(trim($userMessage));
        $now = now();
        $todayStr = $now->toDateString();

        $isBisaya = (bool) preg_match('/\b(?:pila|tagpila|asa|nindot|suba|puy-anan|unsa|init|uwan|tugnaw|daghan|gamay|man|kaayo|gani|diay|kinsa|kanus-a|kabuok|ka\s+tao|unsaon|adto|anhi|sakay|kuwang|balans)\b/i', $userMessage);
        $isTagalog = (bool) preg_match('/\b(?:magkano|meron|saan|ano|ba|po|ulan|mainit|pwede|kami|tayo|sino|kailan|tao|bawat|paano|pumunta|sakyan|kulang)\b/i', $userMessage);

        // 1. Greetings / Introduction / "hii" / "hello"
        if (preg_match('/^(?:hi+|hello+|hey+|good\s*(?:morning|afternoon|evening)|kumusta|kamusta|halo|bren|start|sup|yo)\b/i', $msgLower) || mb_strlen($msgLower) <= 4) {
            if ($isBisaya) {
                return "Maayong adlaw! Ako si Bren, ang imong AI Operations Assistant dinhi sa Hinaguan Nature Park. Unsaon nako pagtabang sa mga check-in, check-out, demographics, o mga reserbasyon karon?";
            } elseif ($isTagalog) {
                return "Magandang araw! Ako si Bren, ang inyong AI Operations Assistant sa Hinaguan Nature Park. Paano kita matutulungan sa mga check-in, check-out, demographics, o mga reserbasyon ngayon?";
            } else {
                return "Hello! I am Bren, your AI Operations Assistant at Hinaguan Nature Park. How can I assist you with check-ins, departures, guest records, or demographics today?";
            }
        }

        // 2. Due Checkouts Today / Departures
        if (preg_match('/checkout|check[\s-]?out|due|depart|leaving|paggawas|gawas|aalis|alis/i', $msgLower)) {
            $dueCheckouts = Reservation::where(function ($q) use ($todayStr) {
                    $q->whereDate('end_date', '<=', $todayStr)
                      ->orWhere(function ($q2) use ($todayStr) {
                          $q2->whereNull('end_date')->whereDate('reservation_date', '<=', $todayStr);
                      });
                })
                ->whereIn('status', ['Checked In', 'checked in'])
                ->whereNull('check_out')
                ->with(['reservationAmenities.amenity'])
                ->get();

            if ($dueCheckouts->isNotEmpty()) {
                $lines = [];
                $todayCount = 0;
                $overdueCount = 0;

                foreach ($dueCheckouts as $res) {
                    $amenities = $res->reservationAmenities->map(fn($ra) => $ra->amenity?->amenities_name)->filter()->implode(', ') ?: 'General Stay';
                    $bal = (float) $res->remaining_balance;
                    $balText = $bal > 0 ? "₱" . number_format($bal, 2) . " unpaid balance ⚠️" : "Fully Paid ✅";
                    $slot = $res->end_slot ?: 'Daytime';
                    $endDate = $res->end_date ?: $res->reservation_date;
                    $isOverdue = $endDate && Carbon::parse($endDate)->toDateString() < $todayStr;

                    if ($isOverdue) {
                        $overdueCount++;
                        $statusBadge = "⚠️ **OVERDUE** (Scheduled: " . Carbon::parse($endDate)->format('M d, Y') . " [{$slot}]) — *Staff checkout pending*";
                    } else {
                        $todayCount++;
                        $statusBadge = "📅 **Scheduled Today** ({$slot})";
                    }

                    $lines[] = "• **Reservation #{$res->id}**: {$res->booker_name} ({$res->phone})\n  - Status: {$statusBadge}\n  - Amenity: {$amenities}\n  - Balance Status: {$balText}";
                }

                $header = "📋 **Checkouts Due & Overdue (" . $now->format('M d, Y') . ")**:\n";
                if ($overdueCount > 0 && $todayCount > 0) {
                    $header .= "Found **{$todayCount}** scheduled for today and **{$overdueCount}** overdue checkout(s) where staff has not yet recorded checkout:\n\n";
                } elseif ($overdueCount > 0) {
                    $header .= "Found **{$overdueCount}** overdue checkout(s) currently still checked in past their scheduled departure date (staff action required to complete checkout):\n\n";
                } else {
                    $header .= "Found **{$todayCount}** reservation(s) scheduled for checkout today:\n\n";
                }

                return $header . implode("\n\n", $lines);
            } else {
                return "There are no reservations scheduled or overdue for checkout today (" . $now->format('M d, Y') . "). All currently active guests have stays extending beyond today or have already concluded their visit and checked out.";
            }
        }

        // 3. Demographics Mining (Kids, Teens, Adults, Seniors, Gender, Nationality)
        if (preg_match('/demographic|kids?|seniors?|teens?|adults?|bata|tigulang|matanda|kabataan|gender|babae|lalaki|male|female|foreigner|local|headcount/i', $msgLower)) {
            $allGuests = ReservationGuest::with('customer')
                ->whereHas('reservation', function ($rq) {
                    $rq->whereIn('status', ['Checked In', 'checked in', 'Confirmed', 'confirmed']);
                })
                ->get();

            $kids = 0; $teens = 0; $adults = 0; $seniors = 0;
            $males = 0; $females = 0; $locals = 0; $foreigners = 0;

            foreach ($allGuests as $g) {
                $c = $g->customer;
                if (!$c) continue;
                $age = $c->age;
                if ($age !== null) {
                    if ($age <= 12) $kids++;
                    elseif ($age <= 17) $teens++;
                    elseif ($age <= 59) $adults++;
                    else $seniors++;
                }
                $gender = strtolower(trim((string)$c->gender));
                if ($gender === 'female' || $gender === 'f') $females++;
                elseif ($gender === 'male' || $gender === 'm') $males++;

                if ($c->is_foreigner) $foreigners++;
                else $locals++;
            }

            return "📊 **Guest Demographics Mining Summary (Active/Upcoming Reservations)**:\n"
                . "• **Age Distribution**:\n"
                . "  - 🧒 Kids (0-12 yrs): **{$kids}**\n"
                . "  - 🎒 Teens (13-17 yrs): **{$teens}**\n"
                . "  - 💼 Adults (18-59 yrs): **{$adults}**\n"
                . "  - 🧓 Seniors (60+ yrs): **{$seniors}**\n"
                . "• **Gender Breakdown**: 👩 Female: **{$females}** | 👨 Male: **{$males}**\n"
                . "• **Origin**: 🇵🇭 Local Visitors: **{$locals}** | 🌐 Foreign Visitors: **{$foreigners}**\n"
                . "• **Total Profiled Guests**: **{$allGuests->count()}**";
        }

        // 4. Active Check-ins / In-Park Guests
        if (preg_match('/check[\s-]?ins?|checked[\s-]?in|in[\s-]?park|inside|active|kasamtangan|sino.*naka-?check|kinsa.*naka-?check/i', $msgLower)) {
            $checkedIn = Reservation::whereIn('status', ['Checked In', 'checked in'])
                ->with(['reservationAmenities.amenity'])
                ->orderBy('id', 'desc')
                ->get();

            if ($checkedIn->isNotEmpty()) {
                $lines = [];
                foreach ($checkedIn as $res) {
                    $amenities = $res->reservationAmenities->map(fn($ra) => $ra->amenity?->amenities_name)->filter()->implode(', ') ?: 'General Park Visit';
                    $checkInDate = $res->check_in ? Carbon::parse($res->check_in)->format('M d, g:i A') : ($res->reservation_date ? Carbon::parse($res->reservation_date)->format('M d, Y') : 'Today');
                    $bal = (float) $res->remaining_balance;
                    $balText = $bal > 0 ? "₱" . number_format($bal, 2) . " unpaid" : "Paid";
                    $type = ucfirst($res->reservation_type ?? 'Online');
                    $lines[] = "• **Reservation #{$res->id}** ({$type}): **{$res->booker_name}** ({$res->phone})\n  - Amenity: {$amenities}\n  - Checked-in: {$checkInDate} | Balance: {$balText}";
                }
                return "🏨 **Currently Checked-In Guests ({$checkedIn->count()} Active)**:\n" . implode("\n\n", $lines);
            } else {
                return "There are currently no guests marked as 'Checked In' in the park right now.";
            }
        }

        // 5. Reschedule Requests
        if (preg_match('/resched|reched|rebook|balhin|ilis|lipat|change\s*date/i', $msgLower)) {
            $requests = RescheduleRequest::with(['reservation', 'replacementAmenity'])
                ->whereIn('status', ['submitted', 'pending'])
                ->latest('id')
                ->get();

            if ($requests->isNotEmpty()) {
                $lines = [];
                foreach ($requests as $r) {
                    $res = $r->reservation;
                    $guest = $res?->booker_name ?? 'Guest';
                    $newDate = $r->requested_date ? Carbon::parse($r->requested_date)->format('M d, Y') : 'Waiting for guest';
                    $origDate = $r->original_date ? Carbon::parse($r->original_date)->format('M d, Y') : 'N/A';
                    $swap = $r->replacementAmenity ? " | Swap Unit: {$r->replacementAmenity->amenities_name}" : "";
                    $status = ucfirst($r->status);
                    $lines[] = "• **Request #{$r->id}** (Res #{$r->reservation_id} - {$guest}):\n  - Original: {$origDate} &rarr; Requested: **{$newDate}**{$swap}\n  - Status: **{$status}**";
                }
                return "📅 **Pending Reschedule Requests ({$requests->count()})**:\n" . implode("\n\n", $lines);
            } else {
                return "There are currently no pending reschedule requests awaiting review.";
            }
        }

        // 6. Specific Reservation ID lookup (#1, res #5, id 11)
        if (preg_match('/(?:#|\bres(?:ervation)?\s*#?|\bid\s*#?)\s*(\d+)/i', $msgLower, $m) || preg_match('/\b\d{1,6}\b/', $msgLower, $m)) {
            $resId = (int) $m[1];
            $res = Reservation::with(['reservationAmenities.amenity', 'reservationCharges'])->find($resId);
            if ($res) {
                $amenities = $res->reservationAmenities->map(fn($ra) => $ra->amenity?->amenities_name)->filter()->implode(', ') ?: 'None';
                $sDate = $res->reservation_date ? Carbon::parse($res->reservation_date)->format('M d, Y') : 'N/A';
                $eDate = $res->end_date ? Carbon::parse($res->end_date)->format('M d, Y') : $sDate;
                $tot = number_format((float) $res->total_amount, 2);
                $paid = number_format((float) $res->amount_paid, 2);
                $bal = number_format((float) $res->remaining_balance, 2);

                return "📋 **Reservation #{$res->id} Overview**:\n"
                    . "• **Primary Guest**: {$res->booker_name} (📞 {$res->phone} | ✉️ {$res->email})\n"
                    . "• **Schedule**: {$sDate} ({$res->start_slot}) to {$eDate} ({$res->end_slot}) — Total: {$res->total_days} day(s)\n"
                    . "• **Status**: **{$res->status}** ({$res->reservation_type})\n"
                    . "• **Amenities**: {$amenities}\n"
                    . "• **Financials**: Total: ₱{$tot} | Paid: ₱{$paid} | Balance: **₱{$bal}** ({$res->payment_status})";
            }
        }

        // 7. Search by Booker Name
        $searchTerms = [];
        $words = preg_split('/[\s,\.\?!;:]+/', $msgLower);
        $stopWords = ['the', 'and', 'for', 'are', 'what', 'who', 'how', 'pila', 'kinsa', 'unsa', 'naa', 'karon', 'kaha', 'ba', 'nga', 'ang', 'sa', 'og', 'ug', 'sino', 'ano', 'bakit', 'meron', 'wala', 'mga', 'bang', 'may', 'po', 'ngayon', 'today', 'check', 'show', 'give', 'list', 'park', 'hinaguan', 'look', 'find'];
        foreach ($words as $w) {
            $w = trim($w);
            if (mb_strlen($w) >= 3 && !in_array($w, $stopWords, true) && !is_numeric($w)) {
                $match = Reservation::where('booker_name', 'like', "%{$w}%")->first();
                if ($match) {
                    $amenities = $match->reservationAmenities->map(fn($ra) => $ra->amenity?->amenities_name)->filter()->implode(', ') ?: 'None';
                    $sDate = $match->reservation_date ? Carbon::parse($match->reservation_date)->format('M d, Y') : 'N/A';
                    $bal = number_format((float) $match->remaining_balance, 2);
                    return "🔍 Found **Reservation #{$match->id}** for **{$match->booker_name}**:\n"
                        . "• Schedule: {$sDate} ({$match->start_slot})\n"
                        . "• Status: **{$match->status}** | Amenity: {$amenities}\n"
                        . "• Balance: ₱{$bal} | Contact: {$match->phone}";
                }
            }
        }

        // 8. Amenities & Rates
        if (preg_match('/amenit|cottag|payag|a[\\s-]?house|hall|rates?|presyo|tagpila|magkano|pool/i', $msgLower)) {
            $amenities = Amenity::where('status', true)->orderBy('daytime_price')->get();
            $lines = [];
            foreach ($amenities as $am) {
                $day = number_format((float) $am->daytime_price, 2);
                $night = number_format((float) $am->nighttime_price, 2);
                $lines[] = "• **{$am->amenities_name}**: Day ₱{$day} | Night ₱{$night} (Capacity: {$am->minimum_capacity}-{$am->maximum_capacity} pax)";
            }
            return "🏡 **Hinaguan Nature Park Amenities & Rates**:\n" . implode("\n", $lines) . "\n\nStandard Day session is 8:00 AM - 5:00 PM; Night session is 6:00 PM - 8:00 AM.";
        }

        // 9. Default operational assistant response
        $checkedCount = Reservation::whereIn('status', ['Checked In', 'checked in'])->count();
        $pendingCount = Reservation::whereIn('status', ['Pending', 'pending'])->count();
        $reschedCount = RescheduleRequest::where('status', 'submitted')->count();

        return "I am Bren, your AI Operations Assistant. Right now in Hinaguan Nature Park:\n"
            . "• **{$checkedCount}** reservations currently checked in\n"
            . "• **{$pendingCount}** online reservations pending approval\n"
            . "• **{$reschedCount}** reschedule requests awaiting review\n\n"
            . "You can ask me about **Due Checkouts Today**, **Demographics**, **Checked-In Guests**, **Reschedule Requests**, or look up any Reservation ID or guest name!";
    }

    /**
     * Extract [PDF_REPORT]{...}[/PDF_REPORT] from the AI reply (with limited staff DB fallback), cache it, and return clean text + PDF URL.
     */
    private function extractAndStorePdfReport(string $rawReply, ?int $userId, string $staffName = 'Staff Member', string $userMessage = ''): array
    {
        $cleanReply = $rawReply;
        $parsed = null;

        if (preg_match('/\[PDF_REPORT\](.*?)\[\/PDF_REPORT\]/is', $rawReply, $matches)) {
            $cleanReply = trim(str_replace($matches[0], '', $rawReply));
            $cleanReply = trim(preg_replace('/(?:^\|.+\|\r?\n\|[\s:|\-]+\|\r?\n(?:\|.+\|(?:\r?\n|$))+)/m', '', $cleanReply));
            $jsonStr = trim($matches[1]);
            $jsonStr = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $jsonStr);
            $jsonStr = preg_replace('/,\s*([\]}])/m', '$1', $jsonStr);
            $jsonStr = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', ' ', $jsonStr);
            $decoded = json_decode($jsonStr, true);
            if (is_array($decoded) && !empty($decoded['columns']) && is_array($decoded['columns'])) {
                $parsed = $decoded;
            }
        }

        $wantsReport = preg_match('/\b(pdf|preview|report|list|table|compare|comparable|export|download)\b/i', $userMessage)
            || stripos($cleanReply, 'ready to preview') !== false
            || stripos($cleanReply, 'ready to download') !== false;

        if (!$parsed && $wantsReport) {
            $parsed = $this->buildFallbackPdfReportFromDb($userMessage);
        }

        if (!is_array($parsed) || empty($parsed['columns']) || !is_array($parsed['columns'])) {
            return ['reply' => $cleanReply, 'pdf_url' => null, 'pdf_title' => null];
        }

        $token = Str::random(32);
        $reportData = [
            'user_id' => $userId,
            'reportScope' => 'Staff Operations Report',
            'title' => (string) ($parsed['title'] ?? 'Hinaguan Nature Park - Staff Report'),
            'subtitle' => (string) ($parsed['subtitle'] ?? ''),
            'summary' => is_array($parsed['summary'] ?? null) ? $parsed['summary'] : [],
            'columns' => array_values($parsed['columns']),
            'rows' => is_array($parsed['rows'] ?? null) ? array_values($parsed['rows']) : [],
            'notes' => (string) ($parsed['notes'] ?? ''),
            'orientation' => ($parsed['orientation'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait',
            'generatedAt' => now()->format('M d, Y h:i A'),
            'generatedBy' => $staffName,
        ];

        Cache::put("staff_chatbot_pdf_{$token}", $reportData, now()->addHours(2));

        // Keep chatbox message strictly as a concise summary when a PDF report is attached
        $summaryParts = array_slice($reportData['summary'], 0, 3);
        $summaryText = !empty($summaryParts) ? ' (' . implode(' • ', $summaryParts) . ')' : '';
        $isLongOrRawDump = mb_strlen($cleanReply) > 360
            || substr_count($cleanReply, "\n") > 4
            || stripos($cleanReply, 'From the snippet') !== false;

        if ($cleanReply === '' || $isLongOrRawDump) {
            $cleanReply = "Here is a summary of **{$reportData['title']}**{$summaryText}. Tap below to preview or download the full list.";
        }

        return [
            'reply' => $cleanReply,
            'pdf_url' => route('chatbot.pdf', ['token' => $token]),
            'pdf_title' => $reportData['title'],
        ];
    }

    /**
     * Format human-readable stay duration from check-in to check-out (or now).
     */
    private function formatStayDuration($checkIn, $checkOut = null, ?string $fallbackDate = null, ?string $fallbackSlot = null): string
    {
        try {
            $start = $checkIn ? Carbon::parse($checkIn) : null;
            if (!$start && $fallbackDate) {
                $slotHour = strcasecmp((string) $fallbackSlot, 'Nighttime') === 0 ? '18:00:00' : '08:00:00';
                $start = Carbon::parse("{$fallbackDate} {$slotHour}");
            }
            if (!$start) {
                return 'Unavailable';
            }

            $end = $checkOut ? Carbon::parse($checkOut) : now();
            if ($end->lessThan($start)) {
                return '0 mins (upcoming)';
            }

            $diffMinutes = $start->diffInMinutes($end);
            $days = intdiv($diffMinutes, 1440);
            $hours = intdiv($diffMinutes % 1440, 60);
            $mins = $diffMinutes % 60;

            $parts = [];
            if ($days > 0) $parts[] = $days . ' ' . ($days === 1 ? 'day' : 'days');
            if ($hours > 0) $parts[] = $hours . ' ' . ($hours === 1 ? 'hr' : 'hrs');
            if ($days === 0 && $mins > 0) $parts[] = $mins . ' ' . ($mins === 1 ? 'min' : 'mins');

            return !empty($parts) ? implode(', ', $parts) : 'Just checked in (< 1 min)';
        } catch (\Throwable $e) {
            return 'Unavailable';
        }
    }

    /**
     * Build a structured PDF report from limited staff-accessible operational tables only.
     */
    private function buildFallbackPdfReportFromDb(string $message): ?array
    {
        $now = now();

        if (preg_match('/\b(resched|rebook)\b/i', $message)) {
            $reqs = RescheduleRequest::with('reservation')->orderByDesc('id')->take(50)->get();
            $rows = $reqs->map(fn ($r) => [
                '#' . $r->id,
                '#' . $r->reservation_id,
                $r->reservation?->booker_name ?? 'Guest',
                $r->original_date ?: 'N/A',
                $r->requested_date ?: 'N/A',
                ucfirst((string) $r->status),
                (string) ($r->reason ?: '—'),
            ])->values()->all();

            return [
                'title' => 'Reschedule Requests Report',
                'subtitle' => 'Staff Operations View',
                'summary' => ['Total Requests: ' . $reqs->count()],
                'columns' => ['Req #', 'Res #', 'Guest', 'Original Date', 'Requested Date', 'Status', 'Reason'],
                'rows' => $rows,
                'orientation' => 'landscape',
            ];
        }

        if (preg_match('/\b(due|overdue|checkout|check-out)\b/i', $message)) {
            $todayStr = $now->toDateString();
            $due = Reservation::with(['reservationAmenities.amenity'])
                ->where('status', 'Checked In')
                ->whereNull('check_out')
                ->where(function ($q) use ($todayStr) {
                    $q->whereDate('end_date', '<=', $todayStr)
                      ->orWhere(function ($q2) use ($todayStr) {
                          $q2->whereNull('end_date')->whereDate('reservation_date', '<=', $todayStr);
                      });
                })->get();

            $rows = $due->map(function ($r) {
                $ams = $r->reservationAmenities->map(fn ($ra) => $ra->amenity?->amenities_name ?? 'Amenity')->implode(', ') ?: 'None';
                return [
                    '#' . $r->id,
                    $r->booker_name ?: 'Guest',
                    $r->end_date ?: $r->reservation_date,
                    $r->end_slot ?: $r->start_slot,
                    $ams,
                    (string) ($r->number_of_guests ?? 0),
                    'PHP ' . number_format((float) $r->remaining_balance, 2),
                ];
            })->values()->all();

            return [
                'title' => 'Due & Overdue Checkouts Report',
                'subtitle' => 'As of ' . $now->format('M d, Y'),
                'summary' => ['Total Due/Overdue: ' . $due->count()],
                'columns' => ['ID', 'Booker', 'Checkout Date', 'Slot', 'Amenities', 'Pax', 'Balance Due'],
                'rows' => $rows,
                'orientation' => 'landscape',
            ];
        }

        // Guest List & Stay Duration Report (when asking for guest list / guests / stay time)
        if (preg_match('/\b(guest\s*list|list\s+of\s+guests?|guests?\b|visitors?\b|customers?\b)\b/i', $message)
            && !preg_match('/\breservation\s*list\b/i', $message)) {
            $guestQuery = ReservationGuest::with(['customer', 'reservation', 'amenity'])
                ->orderByDesc('id');

            if (preg_match('/\b(checked\s*in|in-?park|active|currently|on[\s-]?site)\b/i', $message)) {
                $guestQuery->whereNull('checked_out_at')
                    ->whereHas('reservation', fn ($q) => $q->where('status', 'Checked In'));
            }

            $guests = $guestQuery->take(100)->get();
            $rows = $guests->map(function ($rg) {
                $c = $rg->customer;
                $r = $rg->reservation;
                $name = $c ? trim("{$c->first_name} {$c->last_name}") : 'Guest';
                $checkInRaw = $r?->check_in ?: $rg->created_at;
                $checkInStr = $checkInRaw ? Carbon::parse($checkInRaw)->format('M d, Y g:i A') : 'N/A';
                $checkOutRaw = $rg->checked_out_at ?: $r?->check_out;
                $checkOutStr = $checkOutRaw
                    ? Carbon::parse($checkOutRaw)->format('M d, Y g:i A')
                    : (($r?->status === 'Checked In') ? 'Currently Checked In' : ($r?->status ?? 'N/A'));
                $stayDur = $this->formatStayDuration($checkInRaw, $checkOutRaw, $r?->reservation_date, $r?->start_slot);

                return [
                    $name,
                    $r ? '#' . $r->id : 'N/A',
                    $r?->status ?? 'N/A',
                    $rg->amenity?->amenities_name ?? 'Entrance / Pool Only',
                    $checkInStr,
                    $checkOutStr,
                    $stayDur,
                ];
            })->values()->all();

            return [
                'title' => 'Guest List & Stay Duration Report',
                'subtitle' => 'Individual Registered Guests as of ' . $now->format('M d, Y g:i A'),
                'summary' => [
                    'Total Guests Listed: ' . $guests->count(),
                    'Currently On-Site: ' . $guests->filter(fn ($g) => !$g->checked_out_at && ($g->reservation?->status === 'Checked In'))->count(),
                ],
                'columns' => ['Guest Name', 'Res #', 'Status', 'Amenity', 'Check-In', 'Check-Out / Status', 'Stay Duration'],
                'rows' => $rows,
                'orientation' => 'landscape',
            ];
        }

        // Default: Checked-in / Today / Scoped Reservations & Amenities (staff operational view)
        $query = Reservation::with(['reservationAmenities.amenity']);
        $subtitle = 'Recent Reservations & Operations';

        if (preg_match('/\b(checked\s*in|in-?park|active|currently)\b/i', $message)) {
            $query->where('status', 'Checked In');
            $subtitle = 'Currently Checked-In Guests';
        } elseif (preg_match('/\btoday\b/i', $message)) {
            $query->whereDate('reservation_date', $now->toDateString());
            $subtitle = $now->format('F d, Y');
        } elseif (preg_match('/\bthis\s+month\b/i', $message)) {
            $query->whereMonth('reservation_date', $now->month)->whereYear('reservation_date', $now->year);
            $subtitle = $now->format('F Y');
        } elseif (preg_match('/\b(\d{4}-\d{2}-\d{2})\b/', $message, $isoM)) {
            $query->whereDate('reservation_date', $isoM[1]);
            $subtitle = $isoM[1];
        }

        $reservations = $query->orderByDesc('reservation_date')->orderByDesc('id')->take(100)->get();
        $rows = $reservations->map(function ($r) {
            $ams = $r->reservationAmenities->map(fn ($ra) => $ra->amenity?->amenities_name ?? 'Amenity')->implode(', ') ?: 'None';
            return [
                '#' . $r->id,
                $r->reservation_date ?: 'N/A',
                $r->booker_name ?: 'Guest',
                $r->start_slot ?: 'N/A',
                $ams,
                (string) ($r->number_of_guests ?? 0),
                $r->status ?: 'N/A',
                'PHP ' . number_format((float) $r->remaining_balance, 2),
            ];
        })->values()->all();

        return [
            'title' => 'Staff Operations Reservation Report',
            'subtitle' => $subtitle,
            'summary' => [
                'Total Reservations: ' . $reservations->count(),
                'Total Guests: ' . (int) $reservations->sum('number_of_guests'),
            ],
            'columns' => ['ID', 'Date', 'Booker', 'Slot', 'Booked Amenities', 'Pax', 'Status', 'Balance'],
            'rows' => $rows,
            'orientation' => 'landscape',
        ];
    }

    /**
     * Stream/download a cached PDF report generated by Staff Bren.
     */
    public function downloadPdf(Request $request, string $token)
    {
        $authUser = session('auth_user');
        if (!$authUser || !in_array($authUser['role'] ?? '', ['staff', 'admin'], true)) {
            abort(403, 'Unauthorized');
        }

        $reportData = Cache::get("staff_chatbot_pdf_{$token}");
        if (!$reportData || (!empty($reportData['user_id']) && (int) $reportData['user_id'] !== (int) $authUser['id'])) {
            abort(404, 'PDF report expired or not found. Please ask Bren to generate it again.');
        }

        $filename = Str::slug($reportData['title'] ?: 'staff-report') . '.pdf';
        $pdf = Pdf::loadView('pdf.admin-chatbot-report', $reportData)
            ->setPaper('a4', $reportData['orientation'] ?? 'portrait');

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    /**
     * Export any rendered Markdown table from the staff chatbot UI directly to PDF.
     */
    public function exportPdf(Request $request)
    {
        $authUser = session('auth_user');
        if (!$authUser || !in_array($authUser['role'] ?? '', ['staff', 'admin'], true)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:200'],
            'subtitle' => ['nullable', 'string', 'max:250'],
            'columns' => ['required', 'array', 'min:1'],
            'rows' => ['required', 'array'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $colCount = count($data['columns']);
        $reportData = [
            'reportScope' => 'Staff Operations Report',
            'title' => $data['title'] ?: 'Hinaguan Nature Park - Staff Report',
            'subtitle' => $data['subtitle'] ?? 'Generated from Staff Bren AI Assistant',
            'summary' => ['Total Rows: ' . count($data['rows'])],
            'columns' => array_values($data['columns']),
            'rows' => array_values($data['rows']),
            'notes' => $data['notes'] ?? '',
            'orientation' => $colCount >= 6 ? 'landscape' : 'portrait',
            'generatedAt' => now()->format('M d, Y h:i A'),
            'generatedBy' => $authUser['name'] ?? 'Staff Member',
        ];

        $filename = Str::slug($reportData['title']) . '.pdf';
        $pdf = Pdf::loadView('pdf.admin-chatbot-report', $reportData)
            ->setPaper('a4', $reportData['orientation']);

        return $pdf->stream($filename);
    }
}

