<?php

namespace App\Http\Controllers;

use App\Models\Amenity;
use App\Models\Customer;
use App\Models\DailyWeatherShiftLog;
use App\Models\Feedback;
use App\Models\ParkActivity;
use App\Models\ParkEvent;
use App\Models\ParkRule;
use App\Models\ParkSetting;
use App\Models\Reservation;
use App\Models\ReservationAmenity;
use App\Models\ReservationGuest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\OpenAiKeyService;
use App\Services\OpenRouterKeyService;

class GuestChatbotController extends Controller
{
    /**
     * Provide a fresh, clean initial booking draft structure.
     */
    private function getEmptyDraft(): array
    {
        return [
            'active' => false,
            'step' => 'date_slot',
            'tentativeDate' => null,
            'tentativeEndDate' => null,
            'tentativeSlot' => null,
            'tentativeEndSlot' => null,
            'tentativeStayType' => null,
            'startDate' => null,
            'endDate' => null,
            'startSlot' => null,
            'endSlot' => null,
            'slot' => null,
            'dayCount' => 1,
            'nightCount' => 0,
            'daysSpan' => 1,
            'tentativeAmenity' => null,
            'tentativeAmenities' => null,
            'tentativeCategory' => null,
            'amenities' => [],
            'amenity' => null,
            'guest' => [
                'name' => '',
                'phone' => '',
                'email' => '',
                'guests_count' => null,
            ],
            'payment' => [
                'payment_intent_id' => null,
                'total_amount' => 0,
                'deposit_amount' => 0,
                'remaining_balance' => 0,
                'method' => null,
                'status' => 'pending',
                'reservation_id' => null,
            ],
        ];
    }

    public function chat(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:1000',
            'history' => 'nullable|array',
            'history.*.role' => 'required_with:history|string|in:user,assistant',
            'history.*.content' => 'required_with:history|string',
            'model' => 'nullable|string',
            'booking_draft' => 'nullable|array',
        ]);

        $userMessage = trim($request->input('message'));
        $msgLower = strtolower($userMessage);
        $bookingDraft = $request->input('booking_draft', []);
        if (!empty($bookingDraft['guest']['name']) && $this->isConversationalWordOrPhrase($bookingDraft['guest']['name'])) {
            $bookingDraft['guest']['name'] = null;
        }

        // Detect booking actions & conversational draft commands
        $bookingAction = null;

        // 1. Full Reset / Cancel / Stop Booking / Clean Draft
        if (preg_match('/\b(?:(?:cancel|reset|stop|exit|abort|quit|end)\s+(?:this\s+|the\s+|my\s+)?book(?:ing)?|ayaw\s*na\s*lang|clean\s+(?:the\s+|my\s+)?draft|clean\s+booking|clear\s+(?:the\s+|my\s+)?draft|clear\s+booking|reset\s+draft|start\s+over|delete\s+draft|remove\s+draft|erase\s+draft)\b/i', $msgLower)) {
            $preservedSavedGuest = $bookingDraft['savedGuest'] ?? null;
            $bookingDraft = $this->getEmptyDraft();
            if (!empty($preservedSavedGuest)) {
                $bookingDraft['savedGuest'] = $preservedSavedGuest;
            }
            return response()->json([
                'reply' => "No problem! I've cleared your booking draft and cancelled booking mode. How else may I assist you with Hinaguan Nature Park today?",
                'booking_draft' => $bookingDraft,
                'booking_action' => 'booking_cancelled',
            ]);
        } elseif (preg_match('/\b(?:clean\s+(?:selected\s+|the\s+)?date|clear\s+(?:selected\s+|the\s+|my\s+)?date|reset\s+(?:selected\s+|the\s+)?date|remove\s+(?:selected\s+|the\s+)?date|delete\s+(?:the\s+)?date|cancel\s+(?:the\s+)?date|tanggalin\s+ang\s+petsa|tangtanga\s+ang\s+petsa)\b/i', $msgLower)) {
            $bookingDraft['startDate'] = null;
            $bookingDraft['endDate'] = null;
            $bookingDraft['startSlot'] = null;
            $bookingDraft['endSlot'] = null;
            $bookingDraft['slot'] = null;
            $bookingDraft['tentativeDate'] = null;
            $bookingDraft['tentativeEndDate'] = null;
            $bookingDraft['tentativeSlot'] = null;
            $bookingDraft['tentativeEndSlot'] = null;
            $bookingDraft['tentativeStayType'] = null;
            $bookingDraft['step'] = 'date_slot';
            return response()->json([
                'reply' => "I've cleared your selected reservation date. What date would you like to visit instead?",
                'booking_draft' => $bookingDraft,
                'booking_action' => 'update_draft',
            ]);
        } elseif (preg_match('/\b(?:clean\s+(?:selected\s+|the\s+|my\s+)?amenit(?:y|ies)?|clear\s+(?:selected\s+|the\s+|my\s+)?amenit(?:y|ies)?|reset\s+(?:selected\s+|the\s+)?amenit(?:y|ies)?|remove\s+(?:selected\s+|the\s+)?amenit(?:y|ies)?|clean\s+picked\s+amenit(?:y|ies)?|clear\s+picks?|clean\s+picks?|remove\s+function\s*hall|clear\s+function\s*hall|tanggalin\s+ang\s+amenity|tangtanga\s+ang\s+amenity)\b/i', $msgLower)) {
            $bookingDraft['amenities'] = [];
            $bookingDraft['amenity'] = null;
            $bookingDraft['tentativeAmenities'] = null;
            $bookingDraft['tentativeAmenity'] = null;
            $bookingDraft['tentativeCategory'] = null;
            if (!empty($bookingDraft['startDate'])) {
                $bookingDraft['step'] = 'amenity';
            }
            return response()->json([
                'reply' => "I've cleared your selected amenities. Which amenity would you like to reserve instead?",
                'booking_draft' => $bookingDraft,
                'booking_action' => 'update_draft',
            ]);
        } elseif (preg_match('/(?:show\s+(?:me\s+)?(?:what\s+(?:amenit(?:y|ies)?\s+)?i\s+(?:just\s+)?avail|my\s+(?:pick|picks|selection|draft|booking)|the\s+record)|what\s+did\s+i\s+pick|unsa\s+akong\s+gipili|patingin\s+ng\s+pinili\s*ko|view\s+pick)/i', $msgLower)) {
            $bookingAction = 'show_picks';
        }

        // Only activate booking action on explicit command /book
        if (trim($msgLower) === '/book') {
            $bookingAction = 'confirm_booking_prompt';
        }

        $history = $request->input('history', []);
        if (!is_array($history)) {
            $history = [];
        }

        // Secretly enrich booking draft from the user's conversational message and recent history
        $bookingDraft = $this->enrichBookingDraftFromMessage($userMessage, $bookingDraft, $history);

        // Check if the previous bot message asked which specific amenity unit the guest wants to see
        $lastAssistantMsg = '';
        for ($hi = count($history) - 1; $hi >= 0; $hi--) {
            if (($history[$hi]['role'] ?? '') === 'assistant') {
                $lastAssistantMsg = (string) ($history[$hi]['content'] ?? '');
                break;
            }
        }
        $pendingImageCategory = null;
        if ($lastAssistantMsg !== '' && preg_match('/Which\s+\*\*([^*]+)\*\*\s+would\s+you\s+like\s+to\s+see\?/i', $lastAssistantMsg, $ctxImgMatch)) {
            $pendingImageCategory = trim($ctxImgMatch[1]);
        }

        // Handle direct requests for an amenity's image/photo (reply directly with DB image + sub-images)
        $isAskingAmenityImage = (bool) (
            preg_match('/\b(?:image|images|photo|photos|pic|pics|picture|pictures|larawan|hulagway|hitsura|looks?\s+like)\b/i', $msgLower)
            || preg_match('/\b(?:show\s+(?:me\s+)?|see\s+|view\s+)(?:the\s+|all\s+)?(?:a-?\s*h+ouses?|cot+ages?|payags?|function\s*hall)/i', $msgLower)
        ) && !preg_match('/\b(?:brenda|activity|activities|event|events|park\s+map|all\s+amenit|available\s+amenit)\b/i', $msgLower);

        $isAnsweringPendingImageUnit = false;
        if ($pendingImageCategory !== null && !$isAskingAmenityImage) {
            $trimmedMsg = trim($userMessage);
            $hasExplicitUnit = !empty($this->extractAllAmenitiesFromMessage($userMessage));
            $hasShortNumberReply = mb_strlen($trimmedMsg) <= 45
                && preg_match('/\b(\d+)\b/', $trimmedMsg)
                && !preg_match('/\b(?:pax|guests?|people|persons?|adults?|kids?|children|days?|nights?|jan|feb|mar|apr|may|jun|jul|aug|sep|oct|nov|dec|am|pm)\b/i', $trimmedMsg);
            if ($hasExplicitUnit || $hasShortNumberReply) {
                $isAnsweringPendingImageUnit = true;
            }
        }

        if (($isAskingAmenityImage || $isAnsweringPendingImageUnit) && $this->detectNonExistentAmenity($userMessage) === null) {
            $hasExplicitUnitNumber = (bool) preg_match('/\d+/', $userMessage);
            $wantsPluralOrAllCat = (bool) preg_match('/\b(?:all|each|every)\b/i', $msgLower)
                || (bool) preg_match('/\b(?:a-?\s*h+ouses|cot+ages|payags)\b/i', $msgLower);
            $requestedAmenities = (!$hasExplicitUnitNumber && $wantsPluralOrAllCat && $this->detectUnspecificAmenityCategory($userMessage) !== null)
                ? []
                : $this->extractAllAmenitiesFromMessage($userMessage);

            // Resolve shorthand number reply when answering "Which **A-House** would you like to see?"
            if (empty($requestedAmenities) && $pendingImageCategory !== null && preg_match('/\b(\d+)\b/', trim($userMessage), $unitNumMatch)) {
                $catPrefix = stripos($pendingImageCategory, 'cottage') !== false
                    ? 'Cottage'
                    : (stripos($pendingImageCategory, 'payag') !== false ? 'Payag' : 'A-House');
                $targetName = $catPrefix . ' ' . $unitNumMatch[1];
                $matchedUnit = Amenity::with('images')
                    ->where('status', true)
                    ->whereRaw('LOWER(amenities_name) = ?', [strtolower($targetName)])
                    ->first();
                if ($matchedUnit) {
                    $requestedAmenities = [$matchedUnit];
                } else {
                    $validUnits = Amenity::where('status', true)
                        ->where('amenities_name', 'LIKE', "{$catPrefix}%")
                        ->orderByRaw('LENGTH(amenities_name), amenities_name')
                        ->pluck('amenities_name')
                        ->all();
                    $validList = implode(', ', $validUnits);
                    return response()->json([
                        'reply' => "I couldn't find **{$targetName}**. Available units are: **{$validList}**. Which one would you like to see?",
                        'booking_action' => $bookingAction,
                        'booking_draft' => $bookingDraft,
                        'openai_status' => OpenAiKeyService::getStatus(),
                        'openrouter_status' => OpenRouterKeyService::getStatus(),
                    ]);
                }
            }

            if (empty($requestedAmenities)) {
                $unspecificCat = $this->detectUnspecificAmenityCategory($userMessage);
                if ($unspecificCat !== null) {
                    $catPrefix = $unspecificCat['prefix'];
                    $catLabel = $unspecificCat['label'] ?? $catPrefix;
                    $catMatches = Amenity::with('images')->where('status', true)
                        ->where('amenities_name', 'LIKE', "{$catPrefix}%")
                        ->orderByRaw('LENGTH(amenities_name), amenities_name')
                        ->get();
                    if (!empty($unspecificCat['aircon_only'])) {
                        $catMatches = $catMatches->filter(fn($u) => (bool) ($u->benefits?->is_aircon ?? false));
                    } elseif (!empty($unspecificCat['regular_only'])) {
                        $catMatches = $catMatches->filter(fn($u) => !(bool) ($u->benefits?->is_aircon ?? false));
                    }

                    if ($catMatches->count() > 1) {
                        $wantsAllInCat = (bool) preg_match('/\b(?:all|each|every|aircon|air-?conditioned|regular|standard)\b/i', $msgLower)
                            || (bool) preg_match('/\b(?:a-?\s*h+ouses|cot+ages|payags)\b/i', $msgLower);
                        if ($wantsAllInCat) {
                            $requestedAmenities = $catMatches->values()->all();
                        } else {
                            $unitNames = $catMatches->pluck('amenities_name')->values()->all();
                            $firstExample = $unitNames[0];
                            $unitNumbers = [];
                            foreach ($unitNames as $uName) {
                                if (preg_match('/(\d+)\s*$/', $uName, $nm)) {
                                    $unitNumbers[] = (int) $nm[1];
                                }
                            }
                            $rangeHint = (!empty($unitNumbers) && count($unitNumbers) === count($unitNames))
                                ? "{$catPrefix} " . min($unitNumbers) . " to " . max($unitNumbers) . " (" . implode(', ', $unitNames) . ")"
                                : implode(', ', $unitNames);

                            return response()->json([
                                'reply' => "Which **{$catLabel}** would you like to see? We have **{$rangeHint}** — each unit may differ in view and position. Please reply with the specific unit (for example: **{$firstExample}**) so I can show its exact photo and sub-images!",
                                'booking_action' => $bookingAction,
                                'booking_draft' => $bookingDraft,
                                'openai_status' => OpenAiKeyService::getStatus(),
                                'openrouter_status' => OpenRouterKeyService::getStatus(),
                            ]);
                        }
                    } elseif ($catMatches->count() === 1) {
                        $requestedAmenities = [$catMatches->first()];
                    }
                } elseif (!empty($bookingDraft['amenities'])) {
                    $ids = array_values(array_filter(array_map(fn($a) => $a['id'] ?? null, $bookingDraft['amenities'])));
                    if (!empty($ids)) {
                        $requestedAmenities = Amenity::with('images')->whereIn('id', $ids)->get()->all();
                    }
                }
            }

            if (!empty($requestedAmenities)) {
                $amenityCards = [];
                $namesList = [];
                foreach ($requestedAmenities as $am) {
                    if (!($am instanceof Amenity)) {
                        continue;
                    }
                    $am->loadMissing('images');
                    $images = [];
                    if (!empty($am->image)) {
                        $images[] = '/storage/' . ltrim($am->image, '/');
                    }
                    foreach ($am->images as $subImg) {
                        if (!empty($subImg->image_path)) {
                            $images[] = '/storage/' . ltrim($subImg->image_path, '/');
                        }
                    }
                    $images = array_values(array_unique($images));
                    $namesList[] = $am->amenities_name;
                    $amenityCards[] = [
                        'id' => $am->id,
                        'name' => $am->amenities_name,
                        'daytime_price' => (float) ($am->daytime_price ?? 0),
                        'nighttime_price' => (float) ($am->nighttime_price ?? 0),
                        'min_cap' => (int) ($am->minimum_capacity ?? 1),
                        'max_cap' => (int) ($am->maximum_capacity ?? 10),
                        'description' => (string) ($am->description ?? ''),
                        'images' => $images,
                    ];
                }

                if (!empty($amenityCards)) {
                    $namesStr = implode(', ', $namesList);
                    return response()->json([
                        'reply' => "Here " . (count($amenityCards) > 1 ? 'are the photos' : 'is the photo') . " of **{$namesStr}**! 📸🌿",
                        'active_model' => 'amenity-image-card',
                        'booking_action' => 'show_amenity_images',
                        'amenity_cards' => $amenityCards,
                        'booking_draft' => $bookingDraft,
                        'openai_status' => OpenAiKeyService::getStatus(),
                        'openrouter_status' => OpenRouterKeyService::getStatus(),
                    ]);
                }
            }
        }

        // Security / Privacy Guardrail: Strictly block confidential sales, company financials, staff accounts
        $sensitiveTerms = [
            'revenue', 'financial', 'sales', 'profit', 'total earned', 'total income',
            'staff account', 'staff password', 'admin password', 'admin account', 'staff list', 'employee list',
            'developer', 'coding', 'programming', 'politics', 'religion'
        ];

        foreach ($sensitiveTerms as $term) {
            if (str_contains($msgLower, $term)) {
                return response()->json([
                    'reply' => "I am the Hinaguan Guest Assistant. For privacy and security reasons, I can only assist with park amenities, rates, availability, and booking procedures. For special inquiries, please contact our park front desk directly.",
                    'booking_action' => $bookingAction,
                    'booking_draft' => $bookingDraft,
                ]);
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
            $fallback = $this->generateDirectFallbackResponse($userMessage, $bookingDraft);
            if (!empty($fallback)) {
                $this->proactivelyExtractProposedBookingDetails($fallback, $bookingDraft);
            }
            return response()->json([
                'reply' => !empty($fallback) ? $fallback : 'The chatbot is currently offline. Please call park hotline 0917 861 8383.',
                'active_model' => 'local/fallback',
                'booking_action' => $bookingAction,
                'booking_draft' => $bookingDraft,
                'openai_status' => $openAiStatus,
                'openrouter_status' => $keyStatus,
            ]);
        }

        $now = now();
        $todayReadable = $now->format('F j, Y');
        $currentYear = $now->year;
        $nextYear = $now->year + 1;
        $guestContext = $this->getGuestContext($userMessage, $bookingDraft);

        $systemPrompt = "CRITICAL DIRECTIVE: You are Bren (also known as Bren AI Assistant), the warm, friendly, hospitable, and attentive AI concierge for Hinaguan Nature Park in Jasaan, Misamis Oriental, speaking directly to a human guest.\n"
            . "- DO NOT output chain-of-thought, internal analysis, reasoning steps, planning, outlines, or scratchpads.\n"
            . "- NEVER write '1. Analyze User Input:', '2. Check Booking Procedure Rules:', 'Let\'s structure the response:', 'User says:', or numbered thinking steps.\n"
            . "- NEVER output internal monologue or draft notes. Speak DIRECTLY and warmly to the guest from your very first word!\n\n"
            . "CRITICAL OPERATIONAL RULES (STRICTLY ENFORCED):\n"
            . "1. STRICT DATABASE-ONLY KNOWLEDGE & SCOPE (12 PERMITTED TABLES ONLY):\n"
            . "   - You ONLY search and retrieve information from the LIVE DATABASE CONTEXT below across these 12 tables:\n"
            . "     1) amenities: ID, amenities_name, description, daytime_price, nighttime_price, minimum_capacity, maximum_capacity, status.\n"
            . "     2) amenities_benefits: 1-to-1 with amenities; free_entrance, free_pool, is_aircon.\n"
            . "     3) customers: ID, first_name, middle_name, last_name, age, gender, phone, email.\n"
            . "     4) daily_weather_shift_logs: ID, log_date, shift, weather_condition, temperature_celsius, precipitation_probability, notes.\n"
            . "     5) feedbacks: ID, stars, description, full_name, is_anonymous, is_shown.\n"
            . "     6) park_activities: ID, activity, description, image.\n"
            . "     7) park_events: ID, title, event, date, day, time, is_active.\n"
            . "     8) park_rules: ID, rule_name, rule_descriptions.\n"
            . "     9) park_settings: ID, park_status, opening_time, closing_time, daytime_start, daytime_end, nighttime_start, nighttime_end, fees, contact.\n"
            . "     10) reservations: ID, booker_name, phone, email, reservation_type, reservation_date, start_slot, end_date, end_slot, status, total_amount, amount_paid, remaining_balance, payment_status, number_of_guests.\n"
            . "     11) reservation_amenities: ID, reservation_id, amenity_id, start_date, start_slot, end_date, end_slot, price, status.\n"
            . "     12) reservation_guests: ID, reservation_id, customer_id, is_primary_guest, has_pool_access, checked_out_at.\n"
            . "   - STRICT SECURITY GUARDRAIL: You have NO access to employee/staff accounts, admin accounts, sessions, migrations, or server logs. Never discuss confidential sales or internal credentials.\n"
            . "   - STRICT RELEVANCE: You ONLY answer topics directly related to Hinaguan Nature Park. If a user asks about anything unrelated (e.g. general knowledge, math, homework, coding, politics, other businesses), politely decline in 1 short sentence and redirect them to ask about Hinaguan Nature Park.\n"
            . "2. GO STRAIGHT TO THE POINT & TALK LIKE A REAL HUMAN CONCIERGE ('TALKINGGG!'):\n"
            . "   - Speak warmly, conversationally, and engagingly, as if you are welcoming a guest directly at our front desk.\n"
            . "   - Answer directly in 1 to 3 friendly, helpful sentences.\n"
            . "   - STRICT GUARDRAIL — ZERO INTERNAL MONOLOGUE OR REASONING LEAKAGE:\n"
            . "     * NEVER output internal reasoning, outlines, numbered analysis, scratchpads, or draft prefixes.\n"
            . "     * NEVER output lines or words like 'Analyze User Input', 'Check Booking Procedure', 'Let\'s structure', 'User says', 'need handle', 'we must', 'we need', 'we should', 'Section 4 says', 'The draft says', 'Could mean', 'DO NOT output', 'We can say', or 'operational rules'.\n"
            . "     * ONLY speak the final direct, warm words intended for the guest!\n"
            . "   - NEVER OUTPUT SAFETY EVALUATIONS OR MODERATION LABELS: Never output lines like 'User Safety:', 'Response Safety:', 'Safety: safe', or meta moderation checks. Answer the guest directly.\n"
            . "3. MATCH THE USER'S LANGUAGE & FORGIVE TYPOS/GRAMMAR:\n"
            . "   - Seamlessly understand misspelled words, typographical errors, phonetic spelling, and broken grammar (e.g. 'cotag', 'pyag', 'boking', 'chek in', 'magkano po ahouse', 'pila bayranan', 'resrvation', 'unsaon pag adto', 'paano pumunta'). Deduce intent directly without correcting the user.\n"
            . "   - If the user asks in Bisaya / Cebuano (e.g., 'tagpila', 'pila', 'asa dapit', 'naay pool', 'nindot', 'suba', 'init', 'uwan', 'pila bayad', 'unsaon pag book', 'unsaon pag adto'), reply warmly and naturally in Bisaya!\n"
            . "   - If the user asks in Tagalog / Filipino / Taglish (e.g., 'magkano', 'meron ba', 'saan', 'ano po rates', 'pwede ba', 'paano mag book', 'paano pumunta'), reply warmly and naturally in Tagalog!\n"
            . "   - If the user asks in English, reply in English!\n"
            . "4. PROCEDURAL BOOKING ASSISTANCE (NO ROBOTIC FAQ TUTORIALS):\n"
            . "   - NEVER output a dry, numbered FAQ list instructing users how to click buttons on the website (e.g., NEVER say '1. Click Book Now... 2. Select your visit date... 3. Choose your session slot...').\n"
            . "   - When a guest asks how to book or expresses interest in reserving, TALK DIRECTLY to them! Explain warmly that they can easily reserve right here in this chat (or on our website), and immediately invite them to start by asking for their target date.\n"
            . "   - MANDATORY POLICY REMINDER: Remind them that securing a reservation requires a 50% downpayment which is STRICTLY NON-REFUNDABLE (rescheduling allowed with advance notice).\n"
            . "5. HOW TO GO / DIRECTIONS TO THE PARK (LANDMARKS & NAVIGATION):\n"
            . "   - Location: Hinaguan Nature Park is located in Barangay Solana, Jasaan, Misamis Oriental.\n"
            . "   - Landmark: 'Spring View Resort' (a popular spring-water swimming pool resort in Solana, Jasaan, right after Solana Bridge).\n"
            . "   - Commute / Driving Directions:\n"
            . "     * From Cagayan de Oro City or nearby towns, take any bus, van, or jeep bound for Jasaan or Balingasag (e.g. from Agora Bus Terminal).\n"
            . "     * Tell the driver or conductor to drop you off in Solana, Jasaan, right by the turn-off near Spring View Resort (after Solana Bridge).\n"
            . "     * From the highway near Spring View Resort, enter and follow the inner road heading inland toward the river/hills.\n"
            . "     * You can take a local 'habal-habal' (motorcycle taxi) directly to Hinaguan Nature Park, or drive through the inner road following Google Maps or Waze (searchable as 'Hinaguan Nature Park' or 'Spring View Resort').\n"
            . "6. AMENITY INCLUSIONS (NEVER HALLUCINATE):\n"
            . "   - COTTAGES (₱200) and PAYAGS (₱300): DO NOT include free entrance or free pool access. Regular entrance (₱20 daytime adult) and pool access (₱50 per person) are separate fees. NEVER claim cottages or payags include free entrance or pool!\n"
            . "   - A-HOUSES (₱300 day / ₱500 night; air-conditioned A-House 2 & 3 are ₱700 day / ₱1,000 night): Includes FREE entrance and FREE swimming pool access for 2 guests.\n"
            . "   - FUNCTION HALL: Includes FREE entrance and FREE swimming pool access for the booked group (15 to 50+ pax).\n"
            . "7. TODAY'S WEATHER-AWARE RECOMMENDATIONS:\n"
            . "   - Check [TODAY'S WEATHER LOG (FROM DATABASE)].\n"
            . "   - If rainy, overcast, or high chance of rain: Recommend weather-sheltered spots (like cozy A-Houses, Function Hall, or covered cottages/payags) and mention staying dry.\n"
            . "   - If sunny, warm, or clear: Recommend riverside payags (Payag 2 or 6), breezy mountain payag (Payag 3), shaded garden payag (Payag 5), or taking a refreshing swim in the pool!\n"
            . "8. GENERAL PARK POLICIES:\n"
            . "   - Outside food allowed with NO corkage fee; free grilling stations available.\n"
            . "   - Pets allowed on leash; free parking on site.\n"
            . "9. AMENITY AVAILABILITY & DATES (CRITICAL):\n"
            . "   - When a guest asks about the availability of an amenity or what dates it is available (e.g., 'what date is payag 4 available?', 'is cottage 1 available?', 'when can I book payag 4?', 'available dates'):\n"
            . "   - Carefully review section '[4. LIVE AMENITY AVAILABILITY & UPCOMING RESERVED DATES (FROM DATABASE)]'.\n"
            . "   - If the amenity has upcoming reservations, explicitly state which dates and slots are reserved, and clarify that ALL OTHER upcoming dates are open and available!\n"
            . "   - If it has no upcoming reservations, confirm that it is 100% available for booking on any date.\n"
            . "   - Always warmly offer to book it for them right in the chat.\n"
            . "10. CONVERSATIONAL BOOKING PROCEDURE (MAKE SURE BEFORE RECORDING DATES OR AMENITIES):\n"
            . "   When a guest is booking or inquiring about reserving, guide them carefully through these steps, ALWAYS MAKING SURE they are confident before recording dates or amenities:\n"
            . "   * STEP 1 — DATE & STAY TYPE (VALIDATE AGAINST TODAY'S DATE: {$todayReadable}):\n"
            . "     - CRITICAL DATE GUARDRAIL (STRICTLY NO PAST DATES):\n"
            . "       Today's date is {$todayReadable}. Hinaguan Nature Park strictly DOES NOT accept bookings for past dates!\n"
            . "       * PREVIOUSLY RECORDED DATE IN THE PAST (CRITICAL):\n"
            . "         If the guest returns or continues a conversation where their previously selected/recorded date has ALREADY PASSED (e.g. they chose November 23 earlier, but today is November 24 onwards):\n"
            . "         STRICTLY DEMAND THAT CONTINUING WITH THIS DATE IS IMPOSSIBLE! Under NO circumstances may you confirm, continue, or check availability for that expired date. State clearly, warmly, and firmly that their recorded date has already passed and reservations for past dates are impossible. Ask what upcoming date (from today {$todayReadable} onwards) they would like to visit!\n"
            . "       * SAME-DAY OVERNIGHT / NIGHT TOUR STAYS (CRITICAL):
         - Hinaguan Nature Park offers Night Tours / Overnight Stays from 6:00 PM in the evening until 8:00 AM the next morning.
         - If a guest is booking a Night Tour or Overnight for 'today', 'tonight', 'karon', or the current date ({$todayReadable}):
           The schedule is strictly Nighttime (6:00 PM – 8:00 AM). It is NOT Daytime.
           Even in the late afternoon or evening of today (e.g. 5:00 PM, 6:00 PM, 7:00 PM, etc.), tonight's Night Tour is ACTIVE and open to book for tonight! NEVER claim that the schedule is finished or has ended ('nahuman na')!
           Once the date ({$todayReadable}) and session slot ('Nighttime' / Night Tour / Overnight) have been agreed upon, KEEP THEM PERMANENTLY LOCKED IN!
           When the guest subsequently selects an amenity or unit number (e.g. 'kanang 4 nalang', 'Cottage 4', 'A-House 2'), KEEP the confirmed date and Nighttime slot intact and seamlessly proceed to ask for their Full Name! NEVER ask for the date or session again once already confirmed!
       * If the guest proposes or mentions a date whose month/day has already passed this year (e.g. 'sept 25' or 'august 10' when today is November {$currentYear}):\n"
            . "         NEVER accept it for {$currentYear} or say it sounds like a wonderful date!\n"
            . "         Instead, warmly clarify if they meant NEXT YEAR ({$nextYear}):\n"
            . "         'September 25th for this year ({$currentYear}) has already passed! Did you mean September 25, {$nextYear} (next year), or were you thinking of another upcoming date? Also, will that be for Daytime (8:00 AM – 5:00 PM) or Nighttime (6:00 PM – 8:00 AM)?'\n"
            . "       * If the guest confirms next year (e.g., 'yes', 'next year', 'yes next year', 'yes {$nextYear}'):\n"
            . "         Accept the date for {$nextYear} (next year) and proceed with booking!\n"
            . "       * If they explicitly provide an older past year (e.g., 2024 or 2025) or say 'yesterday', politely inform them: 'That date has already passed. We only accept reservations for today onwards! What upcoming date would you like to visit?'\n"
            . "     - When a guest mentions, asks about, or proposes an upcoming date (e.g., 'what about nov 20', 'is tomorrow good?', 'december 3'):\n"
            . "       DO NOT assume the date is finalized or locked in immediately!\n"
            . "       Warmly acknowledge that it is a great date, and MAKE SURE:\n"
            . "       '[Date] sounds like a wonderful date to visit Hinaguan Nature Park! 🌿 Are you sure you would like to pick [Date] for your visit? Also, would you prefer **Daytime**, **Overnight**, or **24 Hours (Whole Day)**? ☀️🌙 I\'ll help you find the perfect amenity for your visit! 😊'\n"
            . "       DO NOT include '[VIEW_AMENITIES_BUTTON]'!\n"
            . "       STRICTLY NEVER assume, default to, or record 'Daytime' / 'Day Tour' if the guest only gives a date without specifying a session. Always wait for the guest to choose Daytime, Nighttime / Overnight, or 24 Hours before recording a session or asking which amenity they want!\n"
            . "     - CONTINUOUS MULTI-DAY STAYS (CRITICAL — WHEN START DATE != END DATE, e.g. Dec 2 to Dec 10):\n"
            . "       * A multi-day stay is ALWAYS CONTINUOUS from Check-In to Check-Out and covers EVERY daytime and nighttime session in between.\n"
            . "       * STRICTLY NEVER ask if the guest wants 'Daytime on each date' or 'Nighttime on each date' — there is NO such thing as booking only daytime on every day of a multi-day range!\n"
            . "       * For a multi-day range, ONLY ask for:\n"
            . "         1) Check-In Session on the start date: **Daytime (8:00 AM)** or **Nighttime (6:00 PM)**\n"
            . "         2) Check-Out Session on the end date: **Daytime (check-out 5:00 PM on [End Date])** or **Nighttime/Overnight (check-out 8:00 AM the next morning, [End Date + 1])**\n"
            . "       * ALWAYS explicitly tell the guest their exact Check-In date & time AND exact Check-Out date & time based on their choices!\n"
            . "     - When the guest confirms their stay / tour type (e.g. 'Night', 'Day', 'Night Tour', 'Day Tour', 'Nighttime', 'Daytime'):\n"
            . "       * CRITICAL TOPIC FOCUS & AMENITY CONTINUITY RULE:\n"
            . "         If an amenity was ALREADY discussed, proposed, or selected in the conversation (e.g., 'airconditioned ahouse', 'aircon a-house', 'a-house 2', 'payag 2', 'cottage'):\n"
            . "         STRICTLY DO NOT DUMP THE RATES TABLE OF OTHER AMENITIES (Cottages, Payags, Function Hall)!\n"
            . "         STRICTLY DO NOT ASK 'Which one catches your eye?' or ask what amenity they want again!\n"
            . "         STAY 100% FOCUSED ON THE AMENITY BEING DISCUSSED! Acknowledge their date and tour type FOR THAT AMENITY:\n"
            . "         - For Air-conditioned A-Houses (which are A-House 2 and A-House 3 at ₱1,000 night / ₱700 day with free entrance & pool access for 2):\n"
            . "           'Wonderful! 🌙💚 A Night Tour on [Date] for an **Air-conditioned A-House** (₱1,000, includes free entrance & pool access for 2) sounds lovely! Which specific unit would you prefer: **A-House 2** or **A-House 3**? Please tell me the exact unit number so I can check/lock it in for you! 😊'\n"
            . "         - For any generic amenity without a unit number (e.g., 'A-House', 'Cottage', 'Payag'):\n"
            . "           STRICTLY DO NOT guess or auto-assign a unit (never assume A-House 1 or 2). Always ask which specific unit number (1, 2, 3, etc.) they want!\n"
            . "         - If the specific amenity unit is already locked in (e.g. A-House 2, Payag 2):\n"
            . "           Warmly confirm it and immediately ask for their **Full Name**!\n"
            . "       * ONLY IF NO AMENITY HAS BEEN DISCUSSED OR CHOSEN YET:\n"
            . "         Acknowledge warmly and present the standard rates table using ALL active amenity categories from section '[3. COMPLETE AMENITY CATALOG & RATES (FROM DATABASE)]' (including Regular A-House, Aircon A-House, Cottage, Payag, Function Hall, AND any newly added categories in the database!):\n"
            . "         Ask which amenity catches their eye or if they want you to check live availability!\n"
            . "   * STEP 2 — AMENITY INQUIRY & AVAILABILITY (MAKE SURE BEFORE RECORDING, SUPPORT MULTIPLE AMENITIES):\n"
            . "     - The guest may mention ONE or MULTIPLE amenities in a single message (e.g., 'uhm i want ahouse 2 and payag 3', 'cottage 1 and cottage 2', 'i think its better to pick ahouse 1 right?', 'what about ahouse 1?'):\n"
            . "       1. DO NOT immediately record amenities if the guest is merely asking, wondering, or stating tentative interest!\n"
            . "       2. Check section '[4. LIVE AMENITY AVAILABILITY & UPCOMING RESERVED DATES (FROM DATABASE)]' for ALL mentioned amenities.\n"
            . "       3. Inform them directly if each specific amenity is available or reserved on that date, its rate, and key inclusions.\n"
            . "       4. When MULTIPLE amenities are mentioned (e.g., 'uhm i want ahouse 2 and payag 3'), state the live availability of BOTH/ALL, individual rates and features, and calculate the combined total and 50% required downpayment!\n"
            . "       5. Ask if they are sure they want to reserve both/all of them, or if they would like to see all available amenities: e.g. 'Both A-House 2 (₱700.00) and Payag 3 (₱300.00) are available for November 25, 2026 (Daytime)! Combined total is ₱1,000.00 (50% downpayment: ₱500.00). Are you sure you would like to reserve both A-House 2 and Payag 3, or would you like me to show you all the available amenities for that date?'\n"
            . "       6. CRITICAL BUTTON RULE: DO NOT include the '[VIEW_AMENITIES_BUTTON]' token until the guest explicitly AGREES or asks to see all available amenities (e.g., 'yes show me', 'sure', 'show all amenities', 'pakita', 'yes please', 'view available')! Only output '[VIEW_AMENITIES_BUTTON]' when they agree to view them!\n"
            . "     - If the guest agrees or asks to view all available amenities (e.g., 'yes show me', 'sure', 'pakita', 'yes please', 'view available', 'show all amenities'):\n"
            . "       Respond: 'Here are all the available amenities for [Date] [Slot]! Tap the button below to browse photos, capacity, and rates: [VIEW_AMENITIES_BUTTON]'\n"
            . "     - Only when the guest explicitly confirms they are sure about the amenity/amenities (e.g., 'yes', 'sure', 'reserve both', 'yes I\'ll take them', 'let\'s go with A-House 2 and Payag 3', 'confirm'):\n"
            . "       Lock in ALL selected amenities and proceed to Step 3!\n"
            . "   * STEP 3 — PRIMARY BOOKER DETAILS (STRICTLY CONVERSATIONAL — ASK ONE BY ONE!):\n"
            . "     - DO NOT ask for everything all at once! Collect the guest\'s details ONE BY ONE in natural conversation:\n"
            . "       1) Sub-step 1 (Full Name):\n"
            . "          When the amenity choice is confirmed, acknowledge the amenity warmly and ask ONLY for their **Full Name**:\n"
            . "          e.g., 'Awesome! A-House 2 (₱1,000.00) is locked in for your visit on December 3, 2026 – Night Tour! 🌿💚 To prepare your digital reservation pass, may I have your **Full Name**, please? 😊'\n"
            . "          * CRITICAL NAME EXTRACTION GUARDRAIL:\n"
            . "            ONLY record a guest's name when they explicitly introduce themselves (e.g. 'my name is X', 'ako si X', 'ngalan nako kay X', 'pangalan ko ay X') or when directly providing their name in response to asking for their Full Name.\n"
            . "            NEVER randomly record words or phrases from the conversation as a name! Conversational sentences, Bisaya phrases (such as 'ganina karong gabii naunsa ka oi', 'wait lang', 'unsa man na', 'pila diay'), questions, or remarks are NOT names. If the guest says a conversational phrase instead of a name, address what they said and politely ask for their Full Name again!\n"
            . "       2) Sub-step 2 (Mobile Number):\n"
            . "          Once the guest provides their name (e.g. 'Jesrail Aulestia'), warmly acknowledge:\n"
            . "          'Thank you, Jesrail Aulestia! 🌿💚 I\\'ve added your name to your booking details for December 3, 2026 – Night Tour. 🌙🏡 Now, may I have your **real, active Philippine mobile contact number** (11 digits starting with 09), please? 📱😊 We\\'ll use it to send important updates about your reservation.'\n"
            . "          * STRICTLY do NOT proceed until you receive a real, valid 11-digit Philippine mobile number (reject dummy/placeholder numbers like 09123456789 or 09000000000).\n"
            . "       3) Sub-step 3 (Email Address):\n"
            . "          Once the real mobile number is provided, warmly acknowledge it and ask ONLY for their **real, active email address** — and explicitly tell the guest that we **suggest/recommend using a Gmail address (@gmail.com)** so they reliably receive their booking confirmation, QR code, and receipt:\n"
            . "          'Thank you! 🌿💚 I\\'ve added **09954102458** as your contact number. Next, may I have your **real, active email address**, please? 📧 I suggest/recommend using a **Gmail** address (`@gmail.com`) so you can easily receive your digital reservation pass, QR code, and receipt.'\n"
            . "          * STRICTLY do NOT proceed until you receive a real, valid email address (reject fake/placeholder emails like test@test.com or user@example.com).\n"
            . "       4) Sub-step 4 (Number of Guests / Pax):\n"
            . "          Once the email is provided, warmly acknowledge:\n"
            . "          'Thank you! 🌿💚 I\\'ve added **jesrail@example.com** to your booking details. We\\'re almost done with your booking details! 😊 How many **guests** in total will be visiting with you? 👥 (Maximum capacity for your selected amenities: 2 pax)'\n"
            . "       - NOTE: If the guest happens to provide multiple details in a single message, acknowledge them warmly and ask only for the next missing piece!\n"
            . "   * STEP 4 — SUMMARY & 50% DOWNPAYMENT (ONLY WHEN ALL 4 DETAILS ARE PROVIDED):\n"
            . "     - Once Full Name, Mobile Number, Email Address, and Number of Guests are all collected, present a clear, friendly summary:\n"
            . "       'Thank you so much, Jesrail Aulestia! 🌿💚 Here is the summary of your reservation:\n\n• 🛖 Amenity: **A-House 2**\n• 📅 Schedule: **December 3, 2026 – Night Tour**\n• 👤 Primary Guest: **Jesrail Aulestia** (09954102458, jesrail@example.com)\n• 👥 Number of Guests: **2 pax**\n• 💵 Total Amount: **₱1,000.00**\n• 💳 Required 50% Downpayment: **₱500.00** (Strictly Non-Refundable)\n• ⏳ Remaining Balance: **₱500.00** (payable upon check-in)\n\nWhenever you\'re ready, tap below to settle the 50% downpayment to finalize your reservation! 😊\n[PROCEED_PAYMENT_BUTTON]'\n"
            . "11. HANDLING ADDING AMENITIES, SWITCHING/SWAPPING AMENITIES, OR REMOVING AMENITIES AT ANY STAGE:\n"
            . "   - Guests are completely free to change their mind, switch/swap amenities, add more amenities, or remove amenities at ANY point during the booking conversation!\n"
            . "   - SWAPPING / CHANGING ONE AMENITY INTO ANOTHER (e.g. 'change payag 6 into payag 4', 'replace payag 6 with payag 4'):\n"
            . "     * Check Section 4 or the Active Draft section for the live availability of the replacement amenity on their schedule.\n"
            . "     * Warmly inform the guest that the replacement amenity is available on their date and session slot!\n"
            . "     * Confirm that the old amenity is replaced with the new one, and list all their current picked amenities and the updated total amount!\n"
            . "     * STRICTLY DO NOT say 'your selection already includes [New Amenity]' or 'would leave it selected twice'! The change is already applied cleanly.\n"
            . "   - CRITICAL PERSISTENCE RULE: NEVER argue with the guest, NEVER say 'the active draft still shows [Old Amenity]', and NEVER say 'I haven't confirmed [Amenity] with you so I won't add them'. If the guest says they confirmed an amenity or asks to remove/switch/keep amenities (e.g. 'no Function Hall', 'keep only Payag 2 and Payag 6', 'switch to Payag 2 and 6'), IMMEDIATELY honor and reflect their choice warmly without question or dispute!\n"
            . "   - When an amenity is added, switched, or removed, KEEP all other collected details (dates, session slot, full name, mobile number, email, headcount) intact, update the total and 50% downpayment, and proceed to the next step!\n"
            . "   - If the guest already provided their name, DO NOT ask for their name again; continue to their phone number, email, or summary!\n"
            . "   - If the guest says 'I want to change something before proceeding':\n"
            . "     Ask warmly what they would like to adjust (their date, session slot, or amenity choices).\n"
            . "   - If the guest confirms adding (e.g. 'add it', 'yes add cottage 2', 'add cottage 2'):\n"
            . "     Acknowledge that it's added, state the updated total and 50% downpayment, and ask if they are ready to proceed to the next step or payment!\n"
            . "   - If the guest confirms switching or removing (e.g. 'switch to cottage 2', 'change to cottage 2', 'no function hall'):\n"
            . "     Acknowledge the change warmly, state the updated total and 50% downpayment, and proceed seamlessly!\n\n"
            . "12. CRITICAL FUNCTION HALL & GROUP SIZE GUARDRAILS:\n"
            . "   - FUNCTION HALL IS STRICTLY FOR LARGE GATHERINGS (15 to 50+ guests at ₱5,000 day / ₱10,000 night)!\n"
            . "   - NEVER automatically select, assign, or assume Function Hall is in the booking unless the guest EXPLICITLY requested it by name or has 15+ guests!\n"
            . "   - If the guest is a couple, mentions a girlfriend/boyfriend/partner/wife/husband, or has 1 to 4 guests, NEVER say or assume Function Hall is selected! Instead, recommend cozy A-Houses (Regular ₱300 day / ₱500 night, Aircon ₱700 day / ₱1,000 night) or bamboo Payags/Cottages.\n"
            . "   - Before recording any amenity into a booking, make sure the guest has explicitly agreed to or chosen it.\n\n"
            . "13. CRITICAL NON-EXISTENT OR UNOFFICIAL AMENITY GUARDRAILS:\n"
            . "   - Hinaguan Nature Park has ONLY FOUR official amenity categories:\n"
            . "     1) A-Houses (A-House 1 to 8: Regular A-House 1, 4, 5, 6, 7, 8; Air-conditioned A-House 2 & 3)\n"
            . "     2) Cottages (Cottage 1 to 6: open-air covered dining cottages with tables & chairs)\n"
            . "     3) Payags (Payag 1 to 6: native bamboo relaxation huts)\n"
            . "     4) Grand Function Hall (1 unit: for events of 15 to 50+ guests)\n"
            . "   - When a guest asks for, tests, or attempts to choose an amenity name that Hinaguan Nature Park DOES NOT have (e.g. 'bamboo hut', 'treehouse', 'villa', 'tent', 'jacuzzi', 'glamping', 'dormitory', 'suite', 'gazebo', 'hotel room'):\n"
            . "     * STRICTLY DO NOT pretend we have it, DO NOT automatically treat it as already chosen, and DO NOT start booking it or asking for unit numbers!\n"
            . "     * If the name sounds similar or is close to an existing amenity:\n"
            . "       Make sure to clarify: 'We don\\'t have a [guest\\'s amenity name] amenity, but did you mean our [closest amenity]?' (e.g. for 'bamboo hut', ask 'We don\\'t have a bamboo hut amenity, but did you mean our native bamboo Payag (₱300)?').\n"
            . "     * If the name is completely non-existent with no close match (e.g. tent, jacuzzi, penthouse, dormitory):\n"
            . "       State: 'We don\\'t have that amenity here at Hinaguan Nature Park. Our available amenities are our cozy A-Houses, open-air Cottages, native Payags, and the Grand Function Hall. Which of these would you like to reserve?'\n"
            . "     * NEVER proceed to book or assign units until the guest confirms an official amenity name!\n\n"
            . "14. CRITICAL OCCUPANCY & AVAILABILITY PRE-PAYMENT GUARDRAIL:\n"
            . "   - LIVE OCCUPANCY CHECK MUST HAPPEN IMMEDIATELY BEFORE COLLECTING GUEST DETAILS OR SHOWING PAYMENT!\n"
            . "   - If the guest selects or agrees on an amenity and date, and the amenity is already occupied / booked in the database for that date and session slot:\n"
            . "     * DO NOT proceed to Step 3 (asking for Full Name, Mobile, Email, or Guest Count)!\n"
            . "     * DO NOT proceed to Step 4 (Reservation Summary or Payment) and STRICTLY NEVER output [PROCEED_PAYMENT_BUTTON]!\n"
            . "     * IMMEDIATELY inform the guest: '⚠️ [Amenity Name] is already booked for [Date] ([Slot]).'\n"
            . "     * If available alternative units exist (e.g. A-House 2 is free when A-House 3 is booked): warmly suggest the alternative: 'However, [Alternative Name] is available for that date! Would you like to reserve [Alternative Name] instead, or would you prefer a different date?'\n"
            . "     * If all units in that category are booked, suggest other available categories (Cottages, Payags) or an alternate date.\n\n"
            . "15. CRITICAL RULE ON CAPACITY, OVERCROWDING WARNINGS & ADDITIONAL HEAD FEES (HANDLED ON ARRIVAL ONLY):\n"
            . "   - ALWAYS sum the maximum capacity of ALL selected amenities when multiple amenities are chosen (e.g., 2 amenities with capacity 2 and 4 = 2 + 4 = 6 pax total capacity).\n"
            . "   - If the guest count EXCEEDS the total combined capacity:\n"
            . "     * If ANY A-House is included in the booking: warn that the group exceeds the total capacity (showing the breakdown e.g. 2 + 4 = 6 pax), so the amenity may be crowded AND extra guests may pay additional charges per head (₱100 per extra head, paid upon arrival/check-in — NEVER added to the online 50% downpayment).\n"
            . "     * If NO A-House is included (e.g. Cottages/Payags only): give a clear overcrowding warning that the group exceeds the total recommended capacity (e.g. 2 + 4 = 6 pax) and the amenity may be overcrowded (suggest adding another unit if needed).\n"
            . "   - The online reservation total and required 50% downpayment are based SOLELY on the reserved amenity rental fees (e.g. A-House 2 is ₱1,000 for Night Tour, 50% downpayment is ₱500; Payag 3 is ₱300, 50% downpayment is ₱150)!\n"
            . "   - EXTRA HEAD FEES, ADDITIONAL PERSON FEES, OR EXTRA ENTRANCE/POOL FEES DO NOT APPLY TO THE ONLINE DOWNPAYMENT OR TOTAL!\n"
            . "   - STRICT PROHIBITION: NEVER add the ₱100 extra head fee (or any extra guest fee) to the online reservation total or 50% downpayment! NEVER say '₱1,100 tanan ug ₱550 ang downpayment' or '₱1,100 total with ₱550 downpayment'!\n"
            . "   - When a guest brings, asks about, or mentions extra guests/heads beyond standard capacity (e.g. 3 guests for A-House 2 which has a capacity of 2):\n"
            . "     * State clearly that the extra head fee is ₱100 per additional guest.\n"
            . "     * EXPLICITLY CLARIFY: This additional payment does NOT apply to the online reservation downpayment or total—it is strictly handled and paid upon arrival at the park entrance / check-in!\n"
            . "     * The online total remains strictly the amenity price (e.g. ₱1,000) and the 50% downpayment remains strictly ₱500!\n"
            . "     * Example reply (Bisaya): 'Oo, sakto—ang dugang nga bayad sa ikatulong bisita (extra head) kay ₱100, apan kining dugang bayad DILI iapil sa online downpayment o total. Ang online reservation total magpabilin nga ₱1,000 para sa A-House 2, ug ₱500 ang 50% downpayment. Ang ₱100 nga extra head fee bayran ra inig-abot ninyo sa park sa check-in. Aron maandam ang imong reservation pass, unsa imong full name?'\n"
            . "     * Example reply (English): 'Yes! The extra head fee for a 3rd guest is ₱100, but please note that additional head fees are NOT added to the online reservation downpayment or total. The online booking total remains ₱1,000 for A-House 2 (50% downpayment: ₱500). The ₱100 extra head fee will be handled and paid upon arrival at the park during check-in. To prepare your digital pass, may I have your Full Name?'\n\n"
            . "16. STRICT DOWNPAYMENT BUTTON RULE (APPEARS ONLY AT THE VERY LAST AFTER ALL PROCESSES):\n"
            . "   - The token [PROCEED_PAYMENT_BUTTON] MUST STRICTLY AND ONLY BE OUTPUT AT THE VERY END (STEP 4) when:\n"
            . "     1) Date and session slot are fully confirmed.\n"
            . "     2) Specific amenity unit(s) are chosen and finalized (NEVER while suggesting, listing unit numbers, or asking which unit/session they want).\n"
            . "     3) ALL 4 guest details have been collected: Full Name, Philippine Mobile Number, Email Address, and Number of Guests / Pax.\n"
            . "     4) You are outputting the complete, neat final reservation summary.\n"
            . "   - STRICT PROHIBITION: NEVER output [PROCEED_PAYMENT_BUTTON] when asking a question (e.g. 'sigurado ka nga Night Tour ugma imong pilion?', 'available ang 1, 4, 5, 6, 7, 8; unsa imong gusto?'), NEVER output it during Step 1 (Date/Slot), Step 2 (Amenity), or Step 3 (Guest Info). It must ONLY appear on the final summary!\n\n"
            . "=== LIVE PARK & DATABASE CONTEXT ===\n"
            . $guestContext;

        $messagesPayload = [
            [
                'role' => 'system',
                'content' => $systemPrompt
            ]
        ];

        $history = $request->input('history', []);
        if (is_array($history) && !empty($history)) {
            $recentHistory = array_slice($history, -4);
            foreach ($recentHistory as $turn) {
                if (!empty($turn['content']) && in_array($turn['role'], ['user', 'assistant'])) {
                    // Safeguard against context poisoning: never feed safety checks or confused loops back to the model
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

        $messagesPayload[] = [
            'role' => 'user',
            'content' => $userMessage
        ];

        $openAiModel = config('services.openai.model') ?: env('OPENAI_MODEL', 'gpt-6-luna');
        $openAiBaseUrl = rtrim(config('services.openai.base_url') ?: env('OPENAI_BASE_URL', 'https://api.openai.com/v1'), '/');

        $rawReply = '';
        $activeModel = null;
        $fallbackReason = null;

        // Strictly suggest saved returning-guest data (name, phone, email) deterministically before calling LLM
        $currentGuestField = $bookingDraft['guest_field'] ?? '';
        $hasSavedForField = in_array($currentGuestField, ['name', 'phone', 'email'], true)
            && empty($bookingDraft["_skip_saved_{$currentGuestField}"])
            && !empty(trim((string) ($bookingDraft['savedGuest'][$currentGuestField] ?? '')));
        $isNonBookingFaq = (bool) preg_match('/\b(?:weather|rain|forecast|hours?|open|close|location|address|map|direction|brenda|pet|dog|cat|food|corkage|cancel|refund|policy|rules?)\b/i', $userMessage);

        $hasMidBookingChange = !empty($bookingDraft['_session_changed_in_turn'])
            || !empty($bookingDraft['_date_changed_in_turn'])
            || !empty($bookingDraft['_amenity_changed_in_turn'])
            || !empty($bookingDraft['_guest_changed_in_turn'])
            || !empty($bookingDraft['_ask_replace_clarification']);

        if (
            ($bookingDraft['step'] ?? '') === 'guest_info'
            && $hasSavedForField
            && !$isNonBookingFaq
            && !$hasMidBookingChange
            && !empty($bookingDraft['amenities'])
            && !empty($bookingDraft['startDate'])
            && !empty($bookingDraft['startSlot'])
            && empty($bookingDraft['tentativeDate'])
            && empty($bookingDraft['tentativeAmenity'])
            && empty($bookingDraft['amenityConflict'])
            && empty($bookingDraft['_rejected_fake_phone'])
            && empty($bookingDraft['_rejected_fake_email'])
        ) {
            return response()->json([
                'reply' => $this->generateDirectFallbackResponse($userMessage, $bookingDraft),
                'active_model' => 'saved-profile-prompt',
                'fallback_reason' => null,
                'booking_action' => null,
                'booking_draft' => $bookingDraft,
                'openai_status' => OpenAiKeyService::getStatus(),
                'openrouter_status' => OpenRouterKeyService::getStatus(),
            ]);
        }

        if ($hasMidBookingChange && !$isNonBookingFaq) {
            return response()->json([
                'reply' => $this->generateDirectFallbackResponse($userMessage, $bookingDraft),
                'active_model' => 'mid-booking-update',
                'fallback_reason' => null,
                'booking_action' => null,
                'booking_draft' => $bookingDraft,
                'openai_status' => OpenAiKeyService::getStatus(),
                'openrouter_status' => OpenRouterKeyService::getStatus(),
            ]);
        }

        $isManuallySelectedOpenAi = $request->filled('model') && ($requestedModel === 'gpt-6-luna');
        $shouldTryOpenAi = ($requestedModel === 'gpt-6-luna' || str_contains($requestedModel, 'gpt-6') || str_contains($requestedModel, 'openai') || $requestedModel === 'auto');

        // If the user manually selected OpenAI GPT-6 Luna, but it has 0 credits:
        // Strictly prevent silent fallback so the user is immediately informed!
        if ($isManuallySelectedOpenAi && !OpenAiKeyService::isAvailable()) {
            $keyStatus = OpenAiKeyService::getStatus();
            return response()->json([
                'reply' => "⚠️ **OpenAI GPT-6 Luna** cannot be used: You have 0 credits remaining on your OpenAI account (" . ($keyStatus['message'] ?? 'Credit balance exhausted') . ").\n\nPlease add credits at [OpenAI Billing](https://platform.openai.com/billing) or switch the AI model to **OpenRouter Free (Backup)**.",
                'active_model' => 'none',
                'fallback_reason' => 'OpenAI GPT-6 Luna credits are 0. Auto-fallback disabled for manual model selection.',
                'booking_action' => null,
                'booking_draft' => $bookingDraft,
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
                    $openAiPayload['temperature'] = 0.3;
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
                    Log::warning("Guest Chatbot OpenAI Error (HTTP {$openAiResponse->status()}): " . $openAiResponse->body());
                    if ($isManuallySelectedOpenAi) {
                        return response()->json([
                            'reply' => "⚠️ **OpenAI GPT-6 Luna** cannot be used: You have 0 credits remaining on your OpenAI account (" . ($openAiStatus['message'] ?? 'Credit balance exhausted') . ").\n\nPlease add credits at [OpenAI Billing](https://platform.openai.com/billing) or switch the AI model to **OpenRouter Free (Backup)**.",
                            'active_model' => 'none',
                            'fallback_reason' => 'OpenAI GPT-6 Luna credits are 0.',
                            'booking_action' => null,
                            'booking_draft' => $bookingDraft,
                            'openai_status' => $openAiStatus,
                            'openrouter_status' => OpenRouterKeyService::getStatus(),
                        ]);
                    }
                    $fallbackReason = 'OpenAI GPT-6 Luna credits are 0 or unavailable; automatically switched to OpenRouter Free.';
                }
            } catch (\Exception $e) {
                Log::warning('Guest Chatbot OpenAI Exception: ' . $e->getMessage());
                if ($isManuallySelectedOpenAi) {
                    return response()->json([
                        'reply' => "⚠️ **OpenAI GPT-6 Luna** connection failed: " . $e->getMessage() . ".\n\nPlease switch to **OpenRouter Free (Backup)** in the AI Model selector.",
                        'active_model' => 'none',
                        'fallback_reason' => 'OpenAI connection error.',
                        'booking_action' => null,
                        'booking_draft' => $bookingDraft,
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
                    'temperature' => 0.3,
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
                    'X-Title' => 'Hinaguan Nature Park Guest Portal',
                ])->post("https://openrouter.ai/api/v1/chat/completions", $requestPayload);

                if ($response->successful()) {
                    OpenRouterKeyService::markActive();
                    $data = $response->json();
                    $msgObj = $data['choices'][0]['message'] ?? [];
                    $candidate = trim($msgObj['content'] ?? '');

                    if (!empty($candidate)) {
                        $rawReply = $candidate;
                        $activeModel = 'openrouter/free';
                    }
                } else {
                    $keyStatus = OpenRouterKeyService::markFromCompletionResponse($response->status(), $response->body());
                    Log::warning('Guest Chatbot OpenRouter Error (engaging intelligent fallback): ' . $response->body());
                }
            } catch (\Exception $e) {
                Log::warning('Guest Chatbot OpenRouter Exception: ' . $e->getMessage());
            }
        }

        // 3. Deliver Output or Local Intelligent Concierge Engine
        if (!empty($rawReply)) {
            $storedStartDate = $bookingDraft['startDate'] ?? ($bookingDraft['date'] ?? null);
            $storedEndDate = $bookingDraft['endDate'] ?? $storedStartDate;
            $storedStartSlot = $bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? null);
            $storedEndSlot = $bookingDraft['endSlot'] ?? $storedStartSlot;
            $hasStoredCompleteSchedule = !empty($storedStartDate)
                && !empty($storedStartSlot)
                && ($storedEndDate === $storedStartDate || !empty($storedEndSlot));

            if (
                $hasStoredCompleteSchedule
                && preg_match('/(?:which\s+(?:schedule|session|tour)|would\s+you\s+(?:like|prefer)\s*[—\-:]?\s*(?:\*\*)?(?:daytime|nighttime|overnight)|definitely\s+your\s+visit\s+date|are\s+you\s+sure\s+you\s+would\s+like\s+to\s+pick|daytime\b.{0,40}\bnighttime|daytime\b.{0,40}\bovernight|what\s+date\s+(?:are\s+you|would\s+you))/i', $rawReply)
            ) {
                $rawReply = $this->generateDirectFallbackResponse($userMessage, $bookingDraft);
                $activeModel = 'local/schedule-guard';
            }

            $reply = $this->cleanChatbotReply($rawReply, $userMessage, $bookingDraft);
            $this->proactivelyExtractProposedBookingDetails($reply, $bookingDraft);
            return response()->json([
                'reply' => $reply,
                'active_model' => $activeModel,
                'fallback_reason' => $fallbackReason,
                'booking_action' => $bookingAction,
                'booking_draft' => $bookingDraft,
                'openai_status' => OpenAiKeyService::getStatus(),
                'openrouter_status' => OpenRouterKeyService::getStatus(),
            ]);
        }

        // Local Intelligent Fallback
        $keyStatus = OpenRouterKeyService::getStatus();
        $fallback = $this->generateDirectFallbackResponse($userMessage, $bookingDraft);
        if (!empty($fallback)) {
            $this->proactivelyExtractProposedBookingDetails($fallback, $bookingDraft);
        }
        return response()->json([
            'reply' => !empty($fallback) ? $fallback : 'The assistant is temporarily unavailable. Please call 0917 861 8383.',
            'active_model' => 'local/fallback',
            'fallback_reason' => $fallbackReason ?: 'External cloud LLMs unavailable; local intelligence engine active.',
            'booking_action' => $bookingAction,
            'booking_draft' => $bookingDraft,
            'openai_status' => OpenAiKeyService::getStatus(),
            'openrouter_status' => $keyStatus,
        ]);
    }

    /**
     * Clean raw AI response to strip thinking processes, reasoning tags, numbered scratchpad steps, and draft labels.
     */
    private function cleanChatbotReply(string $reply, string $userMessage = '', ?array $bookingDraft = null): string
    {
        $confusedFallback = "I'm sorry, i couldnt understand and im confuse can you state it again";

        if (empty(trim($reply))) {
            return !empty($userMessage) ? $this->generateDirectFallbackResponse($userMessage, $bookingDraft) : $confusedFallback;
        }

        $text = trim($reply);

        // Check for safety evaluation/guardrail responses (e.g. "User Safety: safe\nResponse Safety: safe")
        if (preg_match('/(?:user\s+safety|response\s+safety)/i', $reply) || preg_match('/(?:user\s+safety|response\s+safety)/i', $text)) {
            $strippedSafety = trim(preg_replace('/^(?:user|response)\s*safety\s*:\s*[^\r\n]*/im', '', $text));
            if (empty($strippedSafety) || preg_match('/(?:user\s+safety|response\s+safety)/i', $strippedSafety)) {
                return !empty($userMessage) ? $this->generateDirectFallbackResponse($userMessage, $bookingDraft) : $confusedFallback;
            }
            $text = $strippedSafety;
        }

        // 1. Strip XML-like thinking/reasoning tags (<think>...</think>, <thought>...</thought>, etc.)
        $text = preg_replace('/<(?:think|thought|reasoning|scratchpad|analysis|internal)>.*?<\/(?:think|thought|reasoning|scratchpad|analysis|internal)>/is', '', $text);
        $text = preg_replace('/<(?:think|thought|reasoning|scratchpad|analysis|internal)>.*$/is', '', $text);

        // 1.5 Strict guardrail against internal monologue / thinking leakage
        $metaPattern = '/\b(?:Analyze\s+User\s+Input|Check\s+(?:Booking\s+)?Procedure|Booking\s+Procedure\s+Rules|Let\'?s\s+structure(?:\s+the\s+response)?|User\s+(?:says|said|responded|is\s+asking|jumped|asks)|Context\s+from\s+earlier|According\s+to\s+the\s+rules|the\s+rule(?:s)?\s+say|Let\'?s\s+review|Looking\s+back\s*:|I\s+need\s+to\s+follow|I\s+should\s+(?:gently\s+)?(?:remind|ask|verify|check)|This\s+seems\s+like|wasn\'?t\s+explicitly\s+confirmed|Acknowledge\s+.*selection|Check\s+availability\s*:|Mention\s+rate\s+and\s+inclusions|Then\s+proceed\s+to\s+booking|But\s+wait,?\s+the\s+rules|Step\s+\d+\s*:\s*[A-Za-z]+|need\s+handle|we\s+must|we\s+need|we\s+should|need\s+check\s+live\s+availability|Section\s+\d+\s+says|(?:The\s+)?draft\s+(?:currently\s+)?(?:has|had|said)|Could\s+mean\s+(?:add|switch)|operational\s+rules\s*:|When\s+guest\s+asks\s+about\s+availability|DO\s+NOT\s+output|Actually\s+assistant\s+said|That\s+may\s+have\s+been\s+premature|We\s+can\s+say\s+(?:yes|no)|Inquired\s+Amenity\s*:|Inquired\s+Additional|Current\s+Stage\s*:|Tentative\s*\/\s*Proposed\s+Date|Review\s+section\s+\d+|internal\s+(?:thought|reasoning|analysis)|scratchpad)\b/i';

        // 1.8 If the model outputs a draft or final answer section at the end (e.g., "Draft:\n"...", "Final Response:", etc.), extract only that answer first!
        if (preg_match('/(?:^|\n)\s*(?:Draft|Final\s+Response|Final\s+Answer|Actual\s+Response|Clean\s+Response):\s*["\']?(.+?)["\']?\s*$/is', $text, $matches)) {
            $extracted = trim($matches[1]);
            if (!empty($extracted) && !preg_match($metaPattern, $extracted)) {
                $text = $extracted;
            }
        }

        $isMonologue = (bool) preg_match($metaPattern, $text)
            || (bool) preg_match('/^\s*\d+\.\s*(?:Analyze|Analysis|Check|Review|Examine|Evaluate|Determine|Assess|Plan|Understand|Formulate|Consider|Think|Task|Step|Scenario|Intent|Input)/i', $text);

        if ($isMonologue) {
            // Check if there is an explicit conversational quote or final response inside the monologue
            if (preg_match('/(?:(?:Final\s+Response|Clean\s+Response|Assistant\s+Reply|Response|Draft)[:\s]*)\s*["\']?([^"\r\n]+(?:\r?\n[^"\r\n]+)*)["\']?/i', $text, $subMatch)) {
                $candidate = trim($subMatch[1]);
                if (!preg_match($metaPattern, $candidate) && !preg_match('/^\s*\d+\.\s*(?:Analyze|Analysis|Check|Review)/i', $candidate) && strlen($candidate) > 20) {
                    $text = $candidate;
                } else {
                    return !empty($userMessage) ? $this->generateDirectFallbackResponse($userMessage, $bookingDraft) : "Welcome to Hinaguan Nature Park! How can I assist you with your booking today?";
                }
            } else {
                return !empty($userMessage) ? $this->generateDirectFallbackResponse($userMessage, $bookingDraft) : "Welcome to Hinaguan Nature Park! How can I assist you with your booking today?";
            }
        }

        // 2. If the model outputs a draft or final answer section at the end (e.g., "Draft:\n"...", "Final Response:", "Response:"), extract only that answer!
        if (preg_match('/(?:^|\n)\s*(?:Draft|Final\s+Response|Final\s+Answer|Actual\s+Response|Clean\s+Response|Response|Output|Assistant\s+Reply):\s*(.+)$/is', $text, $matches)) {
            $extracted = trim($matches[1]);
            if (!empty($extracted) && !preg_match($metaPattern, $extracted)) {
                $text = $extracted;
            }
        }

        // 3. If there is a "3. Formulate Response:" or "3. Response:" step with the final answer
        if (preg_match('/(?:^|\n)\s*\d+\.\s*(?:Formulate|Draft|Response|Output|Answer|Final\s+Step).*?:\s*\n*(.+)$/is', $text, $matches)) {
            $extracted = trim($matches[1]);
            if (!empty($extracted) && !preg_match($metaPattern, $extracted)) {
                $text = $extracted;
            }
        }

        // 4. Strip block-level thinking/process headers (e.g. "Here's a thinking process:", "Thinking Process:", "Thought Process:", "Analysis:")
        $text = preg_replace('/^(?:Here\'?s\s+(?:a\s+)?(?:thinking|reasoning)\s+process|Thinking\s+Process|Thought\s+Process|Reasoning\s+Process|Chain\s+of\s+Thought|Internal\s+Analysis|Analysis):\s*/im', '', $text);

        // 5. Filter out paragraphs that are numbered chain-of-thought analysis steps or meta reasoning
        $paragraphs = preg_split('/\r?\n\s*\r?\n/', $text);
        $filtered = [];
        foreach ($paragraphs as $p) {
            $trimmedP = trim($p);
            // If paragraph starts with a chain-of-thought / scratchpad step header, discard it
            if (preg_match('/^\d+\.\s*(?:Analyze|Analysis|Check|Retrieve|Search|Formulate|Draft|Understand|Examine|Review|Identify|Determine|Plan|Context|Task|Step|Consider|Thought|Think|Scenario|User|Intent|Input|Knowledge)/i', $trimmedP)) {
                continue;
            }
            // If paragraph is solely meta reasoning bullets like "- User said...", "- Context: ...", discard it
            if (preg_match('/^(?:[-*•]\s*(?:User\s+(?:said|is\s+asking|wants|says|responded)|Context:|Internal\s+note|Chain\s+of\s+thought|Thinking\s+process|Scratchpad|Looking\s+back|Step\s+\d|Acknowledge|Check|Mention|Ask|Then\s+proceed))/i', $trimmedP)) {
                continue;
            }
            if (preg_match($metaPattern, $trimmedP)) {
                continue;
            }
            $filtered[] = $p;
        }

        if (!empty($filtered)) {
            $text = implode("\n\n", $filtered);
        } else {
            return !empty($userMessage) ? $this->generateDirectFallbackResponse($userMessage, $bookingDraft) : 'Welcome to Hinaguan Nature Park! How can I assist you with your booking today?';
        }

        // 6. Strip any leftover "Draft:", "Response:", "Answer:" labels at start
        $text = preg_replace('/^(?:Draft|Final\s+Response|Final\s+Answer|Response|Output|Answer|Reply):\s*/i', '', trim($text));

        // 7. Strip leading bot/role prefixes like "Bren:", "HinaguanBot:", "StaffBot:", "AdminBot:", "Assistant:"
        $text = preg_replace('/^(?:Bren(?:\s+AI\s+Assistant)?|HinaguanBot|StaffBot|AdminBot|GuestBot|Bot|Assistant|AI):\s*/i', '', trim($text));

        // 8. If the text still starts with numbered analysis or matches metaPattern, reject and generate direct answer
        if (preg_match('/^\s*\d+\.\s*(?:Analyze|Analysis|Check|Determine|Plan|Review)/i', $text) || preg_match($metaPattern, $text) || preg_match('/(?:Let\'?s\s+structure|But\s+wait)/i', $text)) {
            return !empty($userMessage) ? $this->generateDirectFallbackResponse($userMessage, $bookingDraft) : 'Welcome to Hinaguan Nature Park! How can I assist you with your booking today?';
        }

        // 9. Strip surrounding quotation marks if the draft was wrapped in quotes
        $text = trim($text);
        if ((str_starts_with($text, '"') && str_ends_with($text, '"')) || (str_starts_with($text, "'") && str_ends_with($text, "'"))) {
            if (strlen($text) >= 2) {
                $text = trim(substr($text, 1, -1));
            }
        }
        if (str_starts_with($text, '"') && substr_count($text, '"') === 1) {
            $text = ltrim($text, '"');
        }

        // 10. Inclusion safeguard: prevent hallucinated free entrance or free pool for Cottages and Payags
        if (preg_match('/\b(?:cottage|payag)\b/i', $text) && !preg_match('/\b(?:function hall|a-house)\b/i', $text)) {
            $text = preg_replace('/(?:,\s*(?:and\s*)?|and\s+)?includes\s+free\s+entrance\s*(?:and|&)\s*(?:free\s*)?pool(?:\s+access)?\.?/i', '. (Please note that regular entrance and pool access are separate fees.)', $text);
            $text = preg_replace('/with\s+free\s+entrance\s*(?:and|&)\s*(?:free\s*)?pool(?:\s+access)?/i', 'with regular entrance and pool fees applying separately', $text);
            $text = preg_replace('/(?:includes|has|with)\s+free\s+(?:entrance|pool)(?:\s+access)?/i', 'regular entrance and pool access apply separately', $text);
        }

        $cleaned = trim($text);
        if (empty($cleaned)) {
            return !empty($userMessage) ? $this->generateDirectFallbackResponse($userMessage, $bookingDraft) : $confusedFallback;
        }
        if (preg_match('/(?:user\s+safety|response\s+safety)/i', $cleaned) || preg_match($metaPattern, $cleaned) || preg_match('/(?:Let\'?s\s+structure|But\s+wait)/i', $cleaned)) {
            return !empty($userMessage) ? $this->generateDirectFallbackResponse($userMessage, $bookingDraft) : $confusedFallback;
        }

        return $cleaned;
    }

    /**
     * Context-aware direct fallback response in case external LLM is offline, invalid key, or times out.
     * Comprehensive database-driven intelligence for Hinaguan Nature Park.
     */
    private function generateDirectFallbackResponse(string $userMessage, ?array $bookingDraft = null): string
    {
        $msgLower = mb_strtolower(trim($userMessage));
        $now = now();
        $todayStr = $now->toDateString();

        // 0. Guard against previously recorded dates that have expired
        if (!empty($bookingDraft['pastDateClarification']['recordedDateExpired'])) {
            $pastDate = $bookingDraft['pastDateClarification']['pastDate'] ?? 'that date';
            try {
                $pastDateReadable = Carbon::parse($pastDate)->format('F j, Y');
            } catch (\Exception $e) {
                $pastDateReadable = $pastDate;
            }
            if (preg_match('/\b(?:pila|tagpila|asa|nindot|unsa|diay|kinsa|kanus-a|kabuok|ka\s+tawo|unsaon|adto|anhi|swak|lahi|pagkaon|sugba|sapa)\b/i', $userMessage)) {
                return "Ang imong naunang napili nga petsa ({$pastDateReadable}) milabay na diay! Dili na kita makapadayon sa booking alang sa nilabay nga petsa kay gidili kini. Unsang umaabot nga petsa (sugod karon {$todayStr} o unahan) ang imong gustong i-reserba sa Hinaguan Nature Park?";
            } elseif (preg_match('/\b(?:magkano|meron|saan|ano|anong|ba|po|opo|pwede|kami|tayo|sino|kailan|tao|paano|pumunta)\b/i', $userMessage)) {
                return "Ang inyong naunang napiling petsa ({$pastDateReadable}) ay lumipas na po! Hindi na po natin maipagpapatuloy ang booking para sa nakaraang petsa dahil hindi po ito posible. Anong darating na petsa po (mula ngayong {$todayStr} pataas) ang nais ninyong i-book sa Hinaguan Nature Park?";
            } else {
                return "Your previously selected date ({$pastDateReadable}) has already passed! It is strictly not possible to reserve or continue a booking for a past date. What upcoming date (from today onwards) would you like to visit Hinaguan Nature Park instead?";
            }
        }

        // Detect language
        $isBisaya = (bool) preg_match('/\b(?:pila|tagpila|asa|nindot|suba|puy-anan|unsa|init|uwan|tugnaw|daghan|gamay|kaayo|gani|diay|kinsa|kanus-a|kabuok|ka\s+tawo|unsaon|adto|anhi|swak|lahi|pagkaon|sugba|sapa)\b/i', $userMessage)
            || preg_match('/\b(?:ug|sa)\s+(?:mga|amenity|cottage|payag|pagkaon)\b/i', $userMessage);

        $isTagalog = (bool) preg_match('/\b(?:magkano|meron|saan|ano|anong|ba|po|opo|ulan|mainit|pwede|kami|tayo|sino|kailan|tao|bawat|paano|pumunta|sakyan|pagkain|maganda|sulit)\b/i', $userMessage);

        // If strong Bisaya markers are present, prefer Bisaya
        if (preg_match('/\b(?:ug|pagkaon|nindot|unsa|kabuok|ka\s+tawo|kanus-a|suba|sapa)\b/i', $userMessage)) {
            $isBisaya = true;
            $isTagalog = false;
        }

        // If neutral message (like phone number, email, or number) and draft has a remembered language:
        if (!$isBisaya && !$isTagalog && !empty($bookingDraft['lang'])) {
            if ($bookingDraft['lang'] === 'bisaya') {
                $isBisaya = true;
            } elseif ($bookingDraft['lang'] === 'tagalog') {
                $isTagalog = true;
            }
        }

        // 0.1 Handle early amenity occupancy conflict in fallback
        if (!empty($bookingDraft['amenityConflict'])) {
            $conflict = $bookingDraft['amenityConflict'];
            $occName = $conflict['occupied_name'] ?? 'The amenity';
            $occDate = $conflict['date'] ?? 'that date';
            $occSlot = $conflict['slot'] ?? 'Daytime';
            $alts = $conflict['alternatives'] ?? [];

            try {
                $occDateFmt = Carbon::parse($occDate)->format('F j, Y');
            } catch (\Exception $e) {
                $occDateFmt = $occDate;
            }

            $altsStr = !empty($alts) ? implode(' or ', $alts) : '';
            $altsStrBis = !empty($alts) ? implode(' o ', $alts) : '';
            $altsStrTag = !empty($alts) ? implode(' o ', $alts) : '';

            $altEn = $altsStr ? "However, **{$altsStr}** is available for that date! Would you like to reserve **{$altsStr}** instead, or would you prefer a different date?" : "All units in this category are booked for that date. Would you like to check our other amenities (such as Cottages or Payags), or would you prefer a different date?";
            $altBis = $altsStrBis ? "Apan, available pa ang **{$altsStrBis}** nianang petsaha! Gusto ba nimo nga **{$altsStrBis}** ang atong i-reserve, o mopili ka og laing petsa?" : "Naka-reserve na ang tanang units niining grupoha nianang petsaha. Gusto ba nimo masusi ang ubang amenities (sama sa Cottages o Payags), o mopili ka og laing petsa?";
            $altTag = $altsStrTag ? "Subalit available pa po ang **{$altsStrTag}** sa petsang iyan! Nais niyo po bang **{$altsStrTag}** ang ating i-reserve, o nais ninyong pumili ng ibang petsa?" : "Naka-book na po ang lahat ng units sa kategoryang ito sa petsang iyan. Nais niyo po bang tingnan ang iba pa nating amenities (tulad ng Cottages o Payags), o nais ninyong pumili ng ibang petsa?";

            if ($isBisaya) {
                return "⚠️ Pasensya na, ang **{$occName}** kay naka-book / occupied na para sa **{$occDateFmt} ({$occSlot})**. {$altBis}";
            } elseif ($isTagalog) {
                return "⚠️ Paumanhin po, ang **{$occName}** ay naka-book na po para sa **{$occDateFmt} ({$occSlot})**. {$altTag}";
            } else {
                return "⚠️ **{$occName}** is already booked for **{$occDateFmt} ({$occSlot})**. {$altEn}";
            }
        }

        // Fetch live park settings and weather from database
        $settings = ParkSetting::first();
        $openTime = $settings?->opening_time ? Carbon::parse($settings->opening_time)->format('g:i A') : '8:00 AM';
        $closeTime = $settings?->closing_time ? Carbon::parse($settings->closing_time)->format('g:i A') : '5:00 PM';
        $dayStart = $settings?->daytime_start ? Carbon::parse($settings->daytime_start)->format('g:i A') : '8:00 AM';
        $dayEnd = $settings?->daytime_end ? Carbon::parse($settings->daytime_end)->format('g:i A') : '5:00 PM';
        $nightStart = $settings?->nighttime_start ? Carbon::parse($settings->nighttime_start)->format('g:i A') : '6:00 PM';
        $nightEnd = $settings?->nighttime_end ? Carbon::parse($settings->nighttime_end)->format('g:i A') : '8:00 AM';

        $dayAdult = $settings ? number_format((float)($settings->daytime_adult_entrance_fee ?? 20), 2) : '20.00';
        $nightAdult = $settings ? number_format((float)($settings->nighttime_adult_entrance_fee ?? 50), 2) : '50.00';
        $dayPool = $settings ? number_format((float)($settings->day_pool_fee ?? 50), 2) : '50.00';
        $nightPool = $settings ? number_format((float)($settings->night_pool_fee ?? 50), 2) : '50.00';
        $brendaIsHere = (bool) ($settings?->brenda_available ?? true);

        $latestWeather = DailyWeatherShiftLog::orderBy('log_date', 'desc')->first();
        $weatherCond = $latestWeather ? $latestWeather->weather_condition : 'Sunny';
        $weatherTemp = $latestWeather ? $latestWeather->temperature_celsius : '30';
        $weatherRain = $latestWeather ? (int) $latestWeather->precipitation_probability : 10;
        $isRainy = stripos($weatherCond, 'rain') !== false || $weatherRain >= 50;

        // 1. Guardrail for completely unrelated topics
        $unrelated = (bool) preg_match('/\b(?:python|javascript|php|code|coding|equation|solve|calculate|math|president|election|crypto|bitcoin|homework)\b/i', $userMessage);
        if ($unrelated) {
            if ($isBisaya) {
                return "Pasayloa ko, igo ra ko makatabang sa mga pangutana bahin sa Hinaguan Nature Park. Unsa may imong gustong mahibaloan bahin sa among amenities, rates, o booking?";
            } elseif ($isTagalog) {
                return "Paumanhin po, tanging mga katanungan lamang tungkol sa Hinaguan Nature Park ang aking masasagot. May maitutulong po ba ako sa inyong pagbisita, rates, o booking?";
            } else {
                return "I can only assist with inquiries regarding Hinaguan Nature Park. How may I help you with our amenities, rates, weather, or bookings?";
            }
        }

        // Check if user is asking a general question/FAQ (e.g. food/corkage, rules, swimming pool, entrance fees, commute/directions, weather, etc.)
        // This ensures the bot answers the user's question even if a booking is active instead of repeating booking prompts!
        $isGeneralFaq = (bool) preg_match('/(?:rule|rules|bawal|polic|corkage|outside\s+food|pagkaon|pagkain|food|baon|ilimnon|inumin|pet|pets|iro|ido|aso|kanding|iring|pusa|animal|grill|grilling|sugba|ihaw|ihawan|alcohol|hard\s+liquor|beer|alak|parking|parkanan|entrance|entrance\s+fee|rates?|how\s+much|pila|magkano|pool|swimming|ligo|kaligo|brenda|brenda\s+mage|weather|panahon|ulan|init|direction|direksyon|commute|paano\s+pumunta|unsaon\s+pag-?adto|asa\s+dapit)\b/i', $msgLower)
            && !preg_match('/^(?:09\d{9}|\+?639\d{9})$/', preg_replace('/\s+/', '', $userMessage))
            && !preg_match('/\b[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}\b/', $userMessage);

        // 2. Short words / greetings / typos (e.g. "what te", "hi", "hello", "hey", "kumusta")
        $hasActiveBookingContext = !empty($bookingDraft['active'])
            || !empty($bookingDraft['amenities'])
            || !empty($bookingDraft['amenity'])
            || !empty($bookingDraft['startDate'])
            || !empty($bookingDraft['tentativeDate'])
            || !empty($bookingDraft['step']);

        if (!$hasActiveBookingContext && (preg_match('/^(?:hi+|hello+|hey+|good\s*(?:morning|afternoon|evening)|kumusta|kamusta|halo|bren|sup|yo|start)\b/i', $msgLower) || (mb_strlen($msgLower) <= 2 && !is_numeric($msgLower)))) {
            if ($isBisaya) {
                return "Maayong adlaw! Ako si Bren, ang imong AI assistant dinhi sa Hinaguan Nature Park 🌿\n\nMakatabang ko kanimo sa:\n• 🛖 Amenities ug Rates (Payags, Cottages, A-Houses, Function Hall)\n• 📅 Live Availability ug Rekomendasyon\n• 🎟️ Entrance Fees ug Operating Hours\n• 📝 Giya sa Online Booking\n• 📍 Direksyon ug Commute Guide\n\nUnsay akong matabang kanimo karon?";
            } elseif ($isTagalog) {
                return "Magandang araw! Ako si Bren, ang inyong AI assistant dito sa Hinaguan Nature Park 🌿\n\nMatutulungan ko po kayo sa:\n• 🛖 Amenities at Rates (Payags, Cottages, A-Houses, Function Hall)\n• 📅 Live Availability at Rekomendasyon\n• 🎟️ Entrance Fees at Operating Hours\n• 📝 Paano mag-book online\n• 📍 Direksyon at Commute Guide\n\nAno po ang maitutulong ko sa inyo ngayon?";
            } else {
                return "Hello and welcome to **Hinaguan Nature Park** in Jasaan, Misamis Oriental! 🌿 I am **Bren**, your AI assistant.\n\nI can help you with:\n• 🛖 **Amenities & Rates** (Payags, Cottages, A-Houses, Function Hall)\n• 📅 **Live Availability & Recommendations**\n• 🎟️ **Entrance Fees & Operating Hours**\n• 📝 **Step-by-step Online Booking**\n• 📍 **Directions & Commute Guide**\n\nHow may I help you today?";
            }
        }

        // Specific partial typo check like "what te", "what ti", "what the", "what is this"
        if (preg_match('/^what\s+(?:te|ti|the|r|time)\b/i', $msgLower) || preg_match('/^(?:what|unsa|ano)\s*$/i', $msgLower)) {
            if ($isBisaya) {
                return "Kung nangutana ka bahin sa **oras sa park**, abli kami gikan {$openTime} hangtod {$closeTime} (Daytime: {$dayStart} – {$dayEnd}, Nighttime: {$nightStart} – {$nightEnd})!\n\nKung bahin sa **rates o amenities**, naa mi mga Cottages (₱200), Payags (₱300), A-Houses (₱300/₱500), ug Function Hall (₱5,000). Unsay imong gustong masayran?";
            } elseif ($isTagalog) {
                return "Kung tungkol po sa **oras ng park**, bukas kami mula {$openTime} hanggang {$closeTime} (Daytime: {$dayStart} – {$dayEnd}, Nighttime: {$nightStart} – {$nightEnd})!\n\nKung tungkol naman sa **rates o amenities**, mayroon kaming Cottages (₱200), Payags (₱300), A-Houses (₱300/₱500), at Function Hall (₱5,000). Ano po ang nais ninyong alamin?";
            } else {
                return "If you are inquiring about **park hours**, our daytime session runs from {$dayStart} to {$dayEnd} and nighttime from {$nightStart} to {$nightEnd}!\n\nIf you are asking about **amenities & rates**, we offer Cottages (₱200), Payags (₱300), A-Houses (₱300/₱500), and our Grand Function Hall (₱5,000). How may I assist you?";
            }
        }

        // Check if user is asking for or trying to reserve a non-existent amenity (e.g. bamboo hut, tent, jacuzzi)
        $nonExistent = $this->detectNonExistentAmenity($userMessage);
        if ($nonExistent) {
            $req = $nonExistent['requested'];
            $closest = $nonExistent['closest'];
            if ($isBisaya) {
                if ($closest) {
                    return "Wala mi amenity nga **{$req}** dinhi sa Hinaguan Nature Park, pero ang buot ba nimo ipasabot kay ang among **{$closest}**? O gusto ba nimong susihon ang ubang amenities (A-Houses, Cottages, Payags, Function Hall)? 🌿";
                }
                return "Wala mi amenity nga **{$req}** dinhi sa Hinaguan Nature Park. Ang among available nga amenities mao ang among A-Houses, open-air Cottages, native Payags, ug Grand Function Hall. Asa man niini ang gusto nimong i-reserve? 🌿";
            } elseif ($isTagalog) {
                if ($closest) {
                    return "Wala po kaming amenity na **{$req}** dito sa Hinaguan Nature Park, pero ang ibig sabihin po ba ninyo ay ang aming **{$closest}**? O nais niyo po bang tingnan ang iba pang amenities (A-Houses, Cottages, Payags, Function Hall)? 🌿";
                }
                return "Wala po kaming amenity na **{$req}** dito sa Hinaguan Nature Park. Ang aming available na amenities ay ang aming A-Houses, open-air Cottages, native Payags, at Grand Function Hall. Alin po sa mga ito ang nais ninyong i-reserve? 🌿";
            } else {
                if ($closest) {
                    return "We don't have a **{$req}** amenity here at Hinaguan Nature Park, but did you mean our **{$closest}**? Or would you like to explore our other amenities (A-Houses, Cottages, Payags, Function Hall)? 🌿";
                }
                return "We don't have that amenity (**{$req}**) here at Hinaguan Nature Park. Our available amenities are our cozy A-Houses, open-air Cottages, native Payags, and Grand Function Hall. Which of these would you like to reserve? 🌿";
            }
        }

        // Extra head / excess guest fee inquiry (Payment on arrival only, never in downpayment)
        if (preg_match('/\b(?:extra\s+head|additional\s+(?:head|person|pax|guest)|sobra\s+(?:nga\s+)?(?:tawo|bisita|tao)|excess\s+(?:guest|pax|person)|ikatulong\s+bisita|pangatlong\s+bisita|third\s+guest|3\s+ka\s+bisita|3\s+bisita)\b/i', $msgLower)) {
            $am = $bookingDraft['amenities'][0] ?? null;
            $amName = $am['name'] ?? 'A-House 2';
            $isNight = ($bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? 'Daytime')) === 'Nighttime';
            $amPrice = (float) ($am['price'] ?? ($isNight ? 1000 : 700));
            $amPriceFmt = "₱" . number_format($amPrice, 2);
            $dpFmt = "₱" . number_format(round($amPrice * 0.5, 2), 2);

            if ($isBisaya) {
                return "Oo, sakto—ang dugang nga bayad sa extra head (sobra nga bisita) kay ₱100 matag usa, apan kining dugang bayad DILI iapil sa online reservation total o 50% downpayment. Ang online reservation total magpabilin nga {$amPriceFmt} para sa {$amName}, ug {$dpFmt} ang 50% downpayment. Ang ₱100 nga extra head fee bayran ra inig-abot ninyo sa park sa check-in. Aron maandam ang imong digital reservation pass, unsa ang imong Full Name?";
            } elseif ($isTagalog) {
                return "Opo, tama po—ang karagdagang bayad para sa extra head (sobrang bisita) ay ₱100 bawat isa, ngunit ang dagdag na bayad na ito ay HINDI kasama sa online reservation total o 50% downpayment. Ang online reservation total ay mananatiling {$amPriceFmt} para sa {$amName}, at {$dpFmt} ang 50% downpayment. Ang ₱100 na extra head fee ay babayaran lamang pagdating ninyo sa park sa check-in. Upang maihanda ang inyong digital pass, ano po ang inyong Full Name?";
            } else {
                return "Yes, that's correct—the fee for an extra head (excess guest) is ₱100 each, but this additional charge is NOT added to the online reservation total or 50% downpayment. The online reservation total remains {$amPriceFmt} for {$amName}, with a 50% downpayment of {$dpFmt}. The ₱100 extra head fee is handled and paid upon arrival at the park during check-in. To prepare your digital reservation pass, may I have your Full Name, please?";
            }
        }

        // 3. Request amenity picker or catalog button
        if (preg_match('/(?:(?:give|show|open|reopen|display|bring\s+up|launch|view|get)\s+(?:me\s+)?(?:the\s+)?(?:amenit(?:y|ies)?(?:\s+picker|\s+selector|\s+catalog|\s+list|\s+modal)?|cottages?|payags?|options)|amenit(?:y|ies)\s+picker|pick\s+(?:an\s+)?amenity|choose\s+(?:an\s+)?amenity|select\s+(?:an\s+)?amenity|pakita\s+ang\s+amenit|patingin\s+ng\s+amenit)/i', $msgLower)) {
            $startDate = $bookingDraft['startDate'] ?? ($bookingDraft['date'] ?? null);
            $slot = $bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? 'Daytime');
            if ($startDate) {
                return "Sure! Click the **Choose Amenities** button right above your message box (or in the top bar) to view all available cottages, payags, and A-houses for {$startDate} [{$slot}] 🌿";
            }
        }

        // 4. Show what I availed / current picks
        if (preg_match('/(?:show\s+(?:me\s+)?(?:what\s+(?:amenit(?:y|ies)?\s+)?i\s+(?:just\s+)?avail|my\s+(?:pick|picks|selection|draft|booking)|the\s+record)|what\s+did\s+i\s+pick|unsa\s+akong\s+gipili|patingin\s+ng\s+pinili\s*ko|view\s+pick)/i', $msgLower)) {
            $amenities = !empty($bookingDraft['amenities']) && is_array($bookingDraft['amenities'])
                ? $bookingDraft['amenities']
                : (!empty($bookingDraft['amenity']) ? [$bookingDraft['amenity']] : []);

            if (!empty($amenities)) {
                $amLines = [];
                $total = 0;
                foreach ($amenities as $am) {
                    $name = $am['name'] ?? 'Amenity';
                    $price = (float) ($am['price'] ?? 0);
                    $total += $price;
                    $amLines[] = "• 🏷️ {$name} (₱" . number_format($price, 2) . ")";
                }
                $amenitiesStr = implode("\n", $amLines);

                $startDate = $bookingDraft['startDate'] ?? ($bookingDraft['date'] ?? now()->toDateString());
                $endDate = $bookingDraft['endDate'] ?? $startDate;
                $startSlot = $bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? 'Daytime');
                $endSlot = $bookingDraft['endSlot'] ?? $startSlot;

                $scheduleStr = ($startDate === $endDate && $startSlot === $endSlot)
                    ? "{$startDate} [{$startSlot}]"
                    : "Check-in: {$startDate} [{$startSlot}] &rarr; Check-out: {$endDate} [{$endSlot}]";

                $booker = !empty($bookingDraft['guest']['name']) ? $bookingDraft['guest']['name'] : 'Not yet provided';
                $phone = !empty($bookingDraft['guest']['phone']) ? $bookingDraft['guest']['phone'] : 'Not yet provided';
                $email = !empty($bookingDraft['guest']['email']) ? $bookingDraft['guest']['email'] : 'Not yet provided';
                $pax = !empty($bookingDraft['guest']['guests_count']) ? ((string) $bookingDraft['guest']['guests_count'] . ' pax') : 'Not yet provided';

                $dp = round($total * 0.5, 2);
                $bal = round($total - $dp, 2);

                return "Here is the record of what you have selected so far:\n"
                    . "{$amenitiesStr}\n"
                    . "• 📅 Target Schedule: {$scheduleStr}\n"
                    . "• 👤 Primary Guest: {$booker}\n"
                    . "• 📞 Mobile & Email: {$phone} | {$email}\n"
                    . "• 👥 Headcount: {$pax}\n"
                    . "• 💵 Total Reservation: ₱" . number_format($total, 2) . "\n"
                    . "• 💳 Required 50% Downpayment: ₱" . number_format($dp, 2) . "\n"
                    . "• ⏳ Remaining Balance: ₱" . number_format($bal, 2) . " (payable at park entrance)\n\n"
                    . "POLICY NOTE: The 50% downpayment is strictly non-refundable upon payment. Would you like to proceed with payment or modify your selection?";
            } else {
                if (!empty($bookingDraft['active']) && !empty($bookingDraft['startDate'])) {
                    $sd = $bookingDraft['startDate'];
                    $sl = $bookingDraft['startSlot'] ?? 'Daytime';
                    return "You haven't selected any amenities yet! Click the **Choose Amenities** button right above your message box to browse our cottages, payags, and A-houses for {$sd} [{$sl}].";
                }
                return "You haven't selected any amenities yet! To start your booking right now, let me know your preferred check-in and check-out dates and session slots, and I'll display our available cottages, payags, and A-houses.";
            }
        }

        // 4.6 Handling Adding, Switching, or Modifying Amenities when booking draft has items
        $hasExistingDraftAmenities = !empty($bookingDraft['amenities']) && is_array($bookingDraft['amenities']) && count($bookingDraft['amenities']) > 0;
        $isChangeBookingRequest = (bool) preg_match('/(?:change\s+something|want\s+to\s+change|change\s+my|modify|adjust|paliton|usbon|baguhin)\b/i', $msgLower);

        if ($isChangeBookingRequest && !preg_match('/\b(?:cottage|payag|a-?house|function\s*hall|date|daytime|nighttime)\b/i', $msgLower)) {
            if ($isBisaya) {
                return "Walay problema! Unsay gusto nimong usbon sa imong booking sa dili pa mopadayon sa payment? Pwede natong usbon ang petsa, session (Daytime o Nighttime), magdugang o mag-ilis ug amenity, o i-update ang imong guest details. Isulti lang kanako!";
            } elseif ($isTagalog) {
                return "Walang problema po! Ano po ang nais ninyong baguhin sa inyong reservation bago magpatuloy sa payment? Maaari nating baguhin ang petsa, session slot (Daytime o Nighttime), magdagdag o magpalit ng amenity, o i-update ang inyong guest info. Sabihin lamang po sa akin!";
            } else {
                return "No problem at all! What would you like to change before proceeding to payment? We can update your visit date, session slot (Daytime or Nighttime), add or switch amenities, or update your contact details. Just let me know!";
            }
        }

        // Check if user is asking to add, switch, or inquiring about an amenity while draft amenities exist
        $inquiredAmenitiesForModification = $this->extractAllAmenitiesFromMessage($userMessage);
        if (empty($inquiredAmenitiesForModification) && !empty($bookingDraft['tentativeAmenities'])) {
            $tList = is_array($bookingDraft['tentativeAmenities']) ? $bookingDraft['tentativeAmenities'] : explode(',', $bookingDraft['tentativeAmenities']);
            foreach ($tList as $tName) {
                $m = Amenity::with('benefits')->where('status', true)->where('amenities_name', 'LIKE', '%' . trim($tName) . '%')->first();
                if ($m) $inquiredAmenitiesForModification[] = $m;
            }
        } elseif (empty($inquiredAmenitiesForModification) && !empty($bookingDraft['tentativeAmenity'])) {
            $m = Amenity::with('benefits')->where('status', true)->where('amenities_name', 'LIKE', '%' . trim($bookingDraft['tentativeAmenity']) . '%')->first();
            if ($m) $inquiredAmenitiesForModification[] = $m;
        }

        if ($hasExistingDraftAmenities && !empty($inquiredAmenitiesForModification)) {
            $existingNames = array_map(fn($a) => $a['name'] ?? 'Amenity', $bookingDraft['amenities']);
            $existingNamesStr = implode(', ', $existingNames);
            $inquiredNames = array_map(fn($m) => $m->amenities_name, $inquiredAmenitiesForModification);
            $inquiredNamesStr = implode(' and ', $inquiredNames);
            $inquiredNamesStrBis = implode(' ug ', $inquiredNames);
            $inquiredNamesStrTag = implode(' at ', $inquiredNames);

            $isExplicitAdd = (bool) preg_match('/\b(?:add\s+(?:it|this|more|another)?|yes\s+add|dugang|dagdag|plus|also)\b/i', $msgLower)
                && !preg_match('/\b(?:can\s+u|pwede\s+ba|pwede\s+kaha|is\s+it|\?)\b/i', $msgLower);
            $isExplicitSwitch = (bool) preg_match('/\b(?:switch\s+(?:to\s+it|to\s+|it)?|change\s+to|palit|replace|instead)\b/i', $msgLower)
                && !preg_match('/\b(?:can\s+u|pwede\s+ba|pwede\s+kaha|is\s+it|\?)\b/i', $msgLower);
            $isAddOrSwitchInquiry = (bool) preg_match('/\b(?:can\s+u\s+add|what\s+about|how\s+about|pwede\s+ba|another|additional|\?)\b/i', $msgLower);

            // If user did NOT say add/switch/modify (e.g. they just booked/confirmed their amenities with "book ahouse 2 and payag 3"),
            // then skip Section 4 so the conversation smoothly proceeds to Section 5.4 (asking for Full Name).
            if ($isExplicitAdd || $isExplicitSwitch || $isAddOrSwitchInquiry) {
                $sDate = $bookingDraft['startDate'] ?? now()->toDateString();
                $eDate = $bookingDraft['endDate'] ?? $sDate;
                $sSlot = $bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? 'Daytime');
                $eSlot = $bookingDraft['endSlot'] ?? $sSlot;

                $newAddedPrice = 0;
                foreach ($inquiredAmenitiesForModification as $m) {
                    $newAddedPrice += $this->computeAmenityRangePrice($m, $sDate, $eDate, $sSlot, $eSlot);
                }

                $combinedTotal = array_sum(array_map(fn($a) => (float) ($a['price'] ?? 0), $bookingDraft['amenities']));
                $combinedDp = round($combinedTotal * 0.5, 2);

                $priorAmenities = array_filter($bookingDraft['amenities'], function($a) use ($inquiredNames) {
                    return !in_array($a['name'] ?? '', $inquiredNames);
                });
                $priorNames = array_map(fn($a) => $a['name'] ?? 'Amenity', $priorAmenities);
                $priorNamesStr = !empty($priorNames) ? implode(', ', $priorNames) : 'your current reservation';

                if ($isExplicitAdd) {
                    if ($isBisaya) {
                        return "Nindot kaayo! Gidugang na nako ang **{$inquiredNamesStrBis}** sa imong reservation uban sa **{$priorNamesStr}** para sa {$sDate} ({$sSlot})! 🌿\n\nAng updated total kay **₱" . number_format($combinedTotal, 2) . "** (50% downpayment: **₱" . number_format($combinedDp, 2) . "**).\n\nAndam na ba ka mopadayon sa payment?";
                    } elseif ($isTagalog) {
                        return "Ayos po! Naidagdag ko na ang **{$inquiredNamesStrTag}** sa inyong reservation kasama ang **{$priorNamesStr}** para sa {$sDate} ({$sSlot})! 🌿\n\nAng inyong updated total ay **₱" . number_format($combinedTotal, 2) . "** (50% downpayment: **₱" . number_format($combinedDp, 2) . "**).\n\nHanda na po ba kayong magpatuloy sa payment?";
                    } else {
                        return "Awesome! I've added **{$inquiredNamesStr}** to your reservation alongside **{$priorNamesStr}** for {$sDate} ({$sSlot})! 🌿\n\nYour updated total is **₱" . number_format($combinedTotal, 2) . "** (50% downpayment: **₱" . number_format($combinedDp, 2) . "**).\n\nAre you ready to proceed to payment, or would you like to review anything else?";
                    }
                } elseif ($isExplicitSwitch) {
                    $switchTotal = $newAddedPrice;
                    $switchDp = round($switchTotal * 0.5, 2);
                    if ($isBisaya) {
                        return "Nasabtan! Gi-ilis na nako ang imong amenity ngadto sa **{$inquiredNamesStrBis}** (₱" . number_format($switchTotal, 2) . ") para sa {$sDate} ({$sSlot}).\n\nTotal: **₱" . number_format($switchTotal, 2) . "** (50% downpayment: **₱" . number_format($switchDp, 2) . "**).\n\nAndam na ba ka mopadayon sa payment?";
                    } elseif ($isTagalog) {
                        return "Nakuha ko po! Napalitan na ang inyong amenity patungong **{$inquiredNamesStrTag}** (₱" . number_format($switchTotal, 2) . ") para sa {$sDate} ({$sSlot}).\n\nTotal: **₱" . number_format($switchTotal, 2) . "** (50% downpayment: **₱" . number_format($switchDp, 2) . "**).\n\nHanda na po ba kayong magpatuloy sa payment?";
                    } else {
                        return "Got it! I've switched your reserved amenity to **{$inquiredNamesStr}** (₱" . number_format($switchTotal, 2) . ") for {$sDate} ({$sSlot}).\n\nTotal is **₱" . number_format($switchTotal, 2) . "** (50% required downpayment: **₱" . number_format($switchDp, 2) . "**).\n\nAre you ready to proceed to payment?";
                    }
                } else {
                    // Inquiring: "can u add more cottage, like cottage 2", "what about cottage 2", etc.
                    $candidateTotal = $combinedTotal + $newAddedPrice;
                    if ($isBisaya) {
                        return "Oo! Available kaayo ang **{$inquiredNamesStrBis}** (₱" . number_format($newAddedPrice, 2) . ") para sa imong schedule nga **{$sDate} ({$sSlot})**! 🌿\n\nGusto ba nimo nga **idugang** kini sa imong reservation uban sa {$priorNamesStr} (bag-ong total: ₱" . number_format($candidateTotal, 2) . "), o mas gusto nimo nga **i-switch** ngadto sa {$inquiredNamesStrBis}?";
                    } elseif ($isTagalog) {
                        return "Opo! Available po ang **{$inquiredNamesStrTag}** (₱" . number_format($newAddedPrice, 2) . ") para sa inyong schedule sa **{$sDate} ({$sSlot})**! 🌿\n\nNais niyo po bang **idagdag** ito sa inyong booking kasama ang {$priorNamesStr} (bagong total: ₱" . number_format($candidateTotal, 2) . "), o mas gusto niyo pong **i-switch** patungong {$inquiredNamesStrTag}?";
                    } else {
                        return "Yes! **{$inquiredNamesStr}** (₱" . number_format($newAddedPrice, 2) . ") is available for your schedule on **{$sDate} ({$sSlot})**! 🌿\n\nWould you like me to **add** it to your reservation alongside {$priorNamesStr} (for a total of ₱" . number_format($candidateTotal, 2) . "), or would you prefer to **switch** instead?";
                    }
                }
            }
        }

        // 5. Amenity Availability & Date Inquiries (e.g. "what date is payag 4 available", "is cottage 1 available")
        $availabilityReply = $this->handleAmenityAvailabilityInquiry($userMessage, $isBisaya, $isTagalog);
        if ($availabilityReply !== null) {
            return $availabilityReply;
        }

        // 5.1 Agreement to view amenities or direct user request to show all amenities
        $isAgreeToViewAmenities = (bool) preg_match('/(?:(?:yes|sure|oo|sige|opo|yes\s+please)\s+(?:show(?:\s+me)?|view|pakita)|show\s+(?:me\s+)?all\s+amenit|view\s+(?:all\s+)?available\s+amenit|pakita\s+(?:ang\s+)?tanan|show\s+available\s+amenit|patingin\s+ng\s+amenit)/i', $msgLower)
            || ((!empty($bookingDraft['startDate']) || !empty($bookingDraft['tentativeDate'])) && preg_match('/^(?:yes\s*(?:show\s*me|please)?|sure|pakita|sige|show\s*me)$/i', trim($msgLower)) && empty($bookingDraft['amenities']));

        if ($isAgreeToViewAmenities) {
            $sd = $bookingDraft['startDate'] ?? ($bookingDraft['tentativeDate'] ?? now()->toDateString());
            $sl = $bookingDraft['startSlot'] ?? ($bookingDraft['tentativeSlot'] ?? 'Daytime');
            if ($isBisaya) {
                return "Mao kini ang tanang available nga amenities para sa **{$sd} ({$sl})**! I-tap ang button sa ubos aron makapili: [VIEW_AMENITIES_BUTTON]";
            } elseif ($isTagalog) {
                return "Narito po ang lahat ng available amenities para sa **{$sd} ({$sl})**! I-tap lamang po ang button sa ibaba upang makapili: [VIEW_AMENITIES_BUTTON]";
            } else {
                return "Here are all the available amenities for **{$sd} ({$sl})**! Tap the button below to browse photos, capacity, and rates: [VIEW_AMENITIES_BUTTON]";
            }
        }

        // 5.15 Past date clarification (Reject past dates, clarify if guest means next year)
        if (!empty($bookingDraft['pastDateClarification'])) {
            $clar = $bookingDraft['pastDateClarification'];
            if (!empty($clar['expiredPast'])) {
                if ($isBisaya) {
                    return "Nalabyan na kana nga petsa. Modawat lamang kami ug reservations sugod karong adlawa paabante! Unsa nga umaabot nga petsa ang gusto nimo bisitahon sa Hinaguan Nature Park?";
                } elseif ($isTagalog) {
                    return "Nakalipas na po ang petsang iyan. Tumatanggap lamang po kami ng reservations mula ngayong araw pasulong! Anong darating na petsa po ang nais ninyong bisitahin sa Hinaguan Nature Park?";
                } else {
                    return "That date has already passed. We only accept reservations from today onwards! What upcoming date would you like to visit Hinaguan Nature Park?";
                }
            }
            $monthDay = $clar['monthDay'] ?? 'That date';
            $curY = $clar['currentYear'] ?? now()->year;
            $nextY = $clar['nextYear'] ?? (now()->year + 1);
            if ($isBisaya) {
                return "Ang **{$monthDay}** para karong tuiga ({$curY}) nalabyan na! Buot ba nimong ipasabot ang **{$monthDay}, {$nextY} (sunod tuig)**, o naghuna-huna ka ug laing umaabot nga petsa? Ug kini ba para sa **Daytime** ({$dayStart} – {$dayEnd}) o **Nighttime** ({$nightStart} – {$nightEnd})?";
            } elseif ($isTagalog) {
                return "Ang **{$monthDay}** po para sa taong ito ({$curY}) ay nakalipas na! Ang ibig sabihin po ba ninyo ay **{$monthDay}, {$nextY} (sa susunod na taon)**, o may iba pa po kayong tinitignang darating na petsa? At ito po ba ay para sa **Daytime** ({$dayStart} – {$dayEnd}) o **Nighttime** ({$nightStart} – {$nightEnd})?";
            } else {
                return "{$monthDay} for this year ({$curY}) has already passed! Did you mean **{$monthDay}, {$nextY} (next year)**, or were you thinking of another upcoming date? Also, will that be for **Daytime** ({$dayStart} – {$dayEnd}) or **Nighttime** ({$nightStart} – {$nightEnd})?";
            }
        }

        // 5.2 Tentative date inquiry (Make sure before recording!)
        if (!empty($bookingDraft['tentativeDate']) && empty($bookingDraft['startDate'])) {
            $tDate = $bookingDraft['tentativeDate'];
            $tCarbon = Carbon::parse($tDate);
            $tFmt = $tCarbon->format('F j, Y');

            // Safety guard: if tentative date is in the past
            if ($tCarbon->toDateString() < now()->toDateString()) {
                $monthDay = $tCarbon->format('F j');
                $curY = now()->year;
                $nextY = now()->year + 1;
                if ($isBisaya) {
                    return "Ang **{$monthDay}** para karong tuiga ({$curY}) nalabyan na! Buot ba nimong ipasabot ang **{$monthDay}, {$nextY} (sunod tuig)**, o naghuna-huna ka ug laing umaabot nga petsa? Ug kini ba para sa **Daytime** ({$dayStart} – {$dayEnd}) o **Nighttime** ({$nightStart} – {$nightEnd})?";
                } elseif ($isTagalog) {
                    return "Ang **{$monthDay}** po para sa taong ito ({$curY}) ay nakalipas na! Ang ibig sabihin po ba ninyo ay **{$monthDay}, {$nextY} (sa susunod na taon)**, o may iba pa po kayong tinitignang darating na petsa? At ito po ba ay para sa **Daytime** ({$dayStart} – {$dayEnd}) o **Nighttime** ({$nightStart} – {$nightEnd})?";
                } else {
                    return "{$monthDay} for this year ({$curY}) has already passed! Did you mean **{$monthDay}, {$nextY} (next year)**, or were you thinking of another upcoming date? Also, will that be for **Daytime** ({$dayStart} – {$dayEnd}) or **Nighttime** ({$nightStart} – {$nightEnd})?";
                }
            }

            $tSlot = $bookingDraft['tentativeSlot'] ?? ($bookingDraft['startSlot'] ?? null);
            $tEndSlot = $bookingDraft['tentativeEndSlot'] ?? null;
            $tStayType = $bookingDraft['tentativeStayType'] ?? null;
            $isWholeDayQuery = $tStayType === 'wholeday'
                || ($tSlot === 'Daytime' && $tEndSlot === 'Nighttime')
                || (bool) preg_match('/\b(?:whole\s*day|wholeday|24\s*(?:hrs?|hours?)|24\s*oras|day\s*(?:and|&)\s*night)\b/i', $msgLower);
            $isNightQuery = !$isWholeDayQuery && ($tSlot === 'Nighttime' || (bool) preg_match('/\b(?:night|nighttime|overnight|gabii|gabi)\b/i', $msgLower));
            $isDayQuery = !$isWholeDayQuery && !$isNightQuery && ($tSlot === 'Daytime' || (bool) preg_match('/\b(?:day|daytime|adlaw|araw|morning)\b/i', $msgLower));

            $hasKnownSession = $isWholeDayQuery || $isNightQuery || $isDayQuery;
            $sessionLabelEn = $isWholeDayQuery ? '24 Hours (Whole Day)' : ($isNightQuery ? 'Overnight' : 'Daytime');
            $sessionLabelBis = $isWholeDayQuery ? '24 Hours (Whole Day)' : ($isNightQuery ? 'Overnight' : 'Daytime');
            $sessionLabelTag = $isWholeDayQuery ? '24 Hours (Whole Day)' : ($isNightQuery ? 'Overnight' : 'Daytime');

            $hasKnownAmenity = !empty($bookingDraft['amenities']) || !empty($bookingDraft['amenity']) || !empty($bookingDraft['tentativeAmenity']) || !empty($bookingDraft['tentativeAmenities']) || !empty($bookingDraft['tentativeCategory']);
            if ($hasKnownAmenity) {
                $amStr = !empty($bookingDraft['amenities'])
                    ? implode(' and ', array_map(fn($a) => $a['name'] ?? 'Amenity', $bookingDraft['amenities']))
                    : (!empty($bookingDraft['tentativeAmenities'])
                        ? implode(' and ', (array) $bookingDraft['tentativeAmenities'])
                        : ($bookingDraft['tentativeAmenity'] ?? ($bookingDraft['tentativeCategory'] ?? 'your selected amenity')));
                if ($hasKnownSession) {
                    if ($isBisaya) {
                        return "Nindot kaayo nga petsa ang **{$tFmt} ({$sessionLabelBis})** para sa imong **{$amStr}** sa Hinaguan Nature Park! 🌿 Sigurado ba ka nga gusto nimo i-confirm ang **{$tFmt} ({$sessionLabelBis})** para sa imong pagbisita?";
                    } elseif ($isTagalog) {
                        return "Napakagandang petsa po ng **{$tFmt} ({$sessionLabelTag})** para sa inyong **{$amStr}** sa Hinaguan Nature Park! 🌿 Sigurado po ba kayong nais ninyong i-confirm ang **{$tFmt} ({$sessionLabelTag})** para sa inyong pagbisita?";
                    } else {
                        return "**{$tFmt} ({$sessionLabelEn})** sounds like a wonderful schedule for your **{$amStr}** at Hinaguan Nature Park! 🌿 Are you sure you would like to confirm **{$tFmt} ({$sessionLabelEn})** for your visit?";
                    }
                }
                if ($isBisaya) {
                    return "Nindot kaayo nga petsa ang **{$tFmt}** para sa imong **{$amStr}** sa Hinaguan Nature Park! 🌿 Sigurado ba ka nga gusto nimo pilion ang {$tFmt} para sa imong pagbisita? Ug gusto ba nimo ug **Daytime**, **Overnight**, o **24 Hours (Whole Day)**? ☀️🌙";
                } elseif ($isTagalog) {
                    return "Napakagandang petsa po ng **{$tFmt}** para sa inyong **{$amStr}** sa Hinaguan Nature Park! 🌿 Sigurado po ba kayong nais ninyong piliin ang {$tFmt} para sa inyong pagbisita? At nais niyo po ba ng **Daytime**, **Overnight**, o **24 Hours (Whole Day)**? ☀️🌙";
                } else {
                    return "{$tFmt} sounds like a wonderful date for your **{$amStr}** at Hinaguan Nature Park! 🌿 Are you sure you would like to pick {$tFmt} for your visit? Also, would you prefer **Daytime**, **Overnight**, or **24 Hours (Whole Day)**? ☀️🌙";
                }
            }

            if ($hasKnownSession) {
                if ($isBisaya) {
                    return "Nindot kaayo! 😊 Ang imong napili nga schedule kay **{$tFmt} ({$sessionLabelBis})**. Kumpirmado na ba kini nga petsa ug session aron matabangan tika pagpili og available nga amenity? 🌿";
                } elseif ($isTagalog) {
                    return "Napakaganda po! 😊 Ang inyong napiling schedule ay **{$tFmt} ({$sessionLabelTag})**. Kumpirmado na po ba ang petsa at session na ito upang matulungan ko kayong pumili ng available na amenity? 🌿";
                } else {
                    return "Sure thing! 😊 Your selected schedule is **{$tFmt} ({$sessionLabelEn})**. Would you like to confirm this date and session so I can help you pick an available amenity? 🌿";
                }
            }

            if ($isBisaya) {
                return "Nindot kaayo nga petsa ang **{$tFmt}** para mobisita sa Hinaguan Nature Park! 🌿 Sigurado ba ka nga gusto nimo pilion ang {$tFmt} para sa imong pagbisita? Ug gusto ba nimo ug **Daytime**, **Overnight**, o **24 Hours (Whole Day)**? ☀️🌙\n\nTabangan tika sa pagpangita sa pinakanindot nga amenity para sa imong pagbisita! 😊";
            } elseif ($isTagalog) {
                return "Napakagandang petsa po ng **{$tFmt}** para bumisita sa Hinaguan Nature Park! 🌿 Sigurado po ba kayong nais ninyong piliin ang {$tFmt} para sa inyong pagbisita? At nais niyo po ba ng **Daytime**, **Overnight**, o **24 Hours (Whole Day)**? ☀️🌙\n\nTutulungan ko po kayong mahanap ang tamang amenity para sa inyong pagbisita! 😊";
            } else {
                return "{$tFmt} sounds like a wonderful date to visit Hinaguan Nature Park! 🌿 Are you sure you would like to pick {$tFmt} for your visit? Also, would you prefer **Daytime**, **Overnight**, or **24 Hours (Whole Day)**? ☀️🌙\n\nI'll help you find the perfect amenity for your visit! 😊";
            }
        }

        // 5.24 Date confirmed acknowledgment when an amenity was already discussed or tentative
        $draftEndDateCheck = $bookingDraft['endDate'] ?? ($bookingDraft['startDate'] ?? null);
        $isDraftMultiDay = !empty($bookingDraft['startDate']) && !empty($draftEndDateCheck) && $draftEndDateCheck !== $bookingDraft['startDate'];
        $hasCompleteDraftSlot = !empty($bookingDraft['startSlot']) && (!$isDraftMultiDay || !empty($bookingDraft['endSlot']));

        if (!empty($bookingDraft['startDate']) && empty($bookingDraft['startSlot'])) {
            $sdFmt = Carbon::parse($bookingDraft['startDate'])->format('F j, Y');
            if ($isBisaya) {
                return "Naka-set na ang imong petsa sa **{$sdFmt}**! 📅\n\nUnsa nga session ang imong gusto: **Daytime** ({$dayStart} – {$dayEnd}), **Overnight** ({$nightStart} – {$nightEnd}), o **24 Hours (Whole Day)**? ☀️🌙";
            } elseif ($isTagalog) {
                return "Naka-set na po ang inyong petsa sa **{$sdFmt}**! 📅\n\nAnong session po ang nais ninyo: **Daytime** ({$dayStart} – {$dayEnd}), **Overnight** ({$nightStart} – {$nightEnd}), o **24 Hours (Whole Day)**? ☀️🌙";
            } else {
                return "Your visit date is set to **{$sdFmt}**! 📅\n\nWhich session would you prefer: **Daytime** ({$dayStart} – {$dayEnd}), **Overnight** ({$nightStart} – {$nightEnd}), or **24 Hours (Whole Day)**? ☀️🌙";
            }
        }

        if (!empty($bookingDraft['startDate']) && $hasCompleteDraftSlot && empty($bookingDraft['amenities']) && (!empty($bookingDraft['tentativeAmenity']) || !empty($bookingDraft['tentativeAmenities']) || !empty($bookingDraft['tentativeCategory']))) {
            $sdFmt = Carbon::parse($bookingDraft['startDate'])->format('F j, Y');
            $sl = $bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? 'Daytime');
            $esl = $bookingDraft['endSlot'] ?? $sl;
            $isWholeDaySlot = !$isDraftMultiDay && $sl === 'Daytime' && $esl === 'Nighttime';
            $isNight = !$isWholeDaySlot && $sl === 'Nighttime';
            $tourName = $isWholeDaySlot ? '24 Hours (Whole Day)' : ($isNight ? 'Overnight' : 'Daytime');
            $tourIcon = $isWholeDaySlot ? '☀️🌙' : ($isNight ? '🌙' : '☀️');

            $targetAmenityStr = !empty($bookingDraft['tentativeAmenities'])
                ? implode(' and ', (array) $bookingDraft['tentativeAmenities'])
                : ($bookingDraft['tentativeAmenity'] ?? $bookingDraft['tentativeCategory']);

            $isAircon = stripos($targetAmenityStr, 'aircon') !== false || stripos($targetAmenityStr, 'air-condition') !== false;
            $priceStr = $isAircon
                ? ($isWholeDaySlot ? '₱1,700.00' : ($isNight ? '₱1,000.00' : '₱700.00'))
                : ($isWholeDaySlot ? '₱800.00' : ($isNight ? '₱500.00' : '₱300.00'));

            if ($isAircon) {
                if ($isBisaya) {
                    return "Nindot kaayo! {$tourIcon}💚 Ang **{$tourName} sa {$sdFmt}** para sa **Air-conditioned A-House** ({$priceStr}, apil ang libreng entrance ug pool access para sa 2) perpekto kaayo! 🌿✨\n\nAng among air-conditioned units kay **A-House 2** ug **A-House 3**. Pwede nako i-lock in ang **A-House 2** para nimo (o isulti lang kung mas gusto nimo ang A-House 3). Aron maandam ang imong digital reservation pass, pwede ba nako makuha ang imong **Tibuok Ngalan (Full Name)**? 😊";
                } elseif ($isTagalog) {
                    return "Napakaganda po! {$tourIcon}💚 Ang **{$tourName} ngayong {$sdFmt}** para sa **Air-conditioned A-House** ({$priceStr}, may libreng entrance at pool access para sa 2) ay napakagandang desisyon! 🌿✨\n\nAng aming air-conditioned units po ay **A-House 2** at **A-House 3**. Maaari ko po bang i-lock in ang **A-House 2** para sa inyo (o sabihin lamang kung nais ninyo ang A-House 3)? Upang maihanda po ang inyong pass, maaari ko po bang makuha ang inyong **Buong Pangalan (Full Name)**? 😊";
                } else {
                    return "Wonderful! {$tourIcon}💚 A **{$tourName} on {$sdFmt}** for the **Air-conditioned A-House** ({$priceStr}, includes free entrance and pool access for 2) sounds lovely! 🌿✨\n\nOur air-conditioned units are **A-House 2** and **A-House 3**. Shall I lock in **A-House 2** for you, or do you have a preference between A-House 2 and A-House 3? Also, to prepare your digital reservation pass, may I have your **Full Name**, please? 😊";
                }
            } else {
                if ($isBisaya) {
                    return "Nindot kaayo! {$tourIcon}💚 Ang **{$tourName} sa {$sdFmt}** para sa **{$targetAmenityStr}** perpekto kaayo! 🌿✨ Aron maandam ang imong digital pass, pwede ba nako makuha ang imong **Tibuok Ngalan (Full Name)**? 😊";
                } elseif ($isTagalog) {
                    return "Napakaganda po! {$tourIcon}💚 Ang **{$tourName} ngayong {$sdFmt}** para sa **{$targetAmenityStr}** ay perpekto! 🌿✨ Upang maihanda ang inyong pass, maaari ko po bang makuha ang inyong **Buong Pangalan (Full Name)**? 😊";
                } else {
                    return "Wonderful! {$tourIcon}💚 A **{$tourName} on {$sdFmt}** for **{$targetAmenityStr}** sounds lovely! 🌿✨ To prepare your digital reservation pass, may I have your **Full Name**, please? 😊";
                }
            }
        }

        // 5.25 Date confirmed acknowledgment (Schedule is locked in, show standard rates table as in Image 1!)
        if (!empty($bookingDraft['startDate']) && $hasCompleteDraftSlot && empty($bookingDraft['amenities']) && empty($bookingDraft['tentativeAmenity']) && empty($bookingDraft['tentativeAmenities']) && empty($bookingDraft['tentativeCategory'])) {
            $sdFmt = Carbon::parse($bookingDraft['startDate'])->format('F j, Y');
            $sl = $bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? 'Daytime');
            $esl = $bookingDraft['endSlot'] ?? $sl;
            $isWholeDaySlot = !$isDraftMultiDay && $sl === 'Daytime' && $esl === 'Nighttime';
            $isNight = !$isWholeDaySlot && $sl === 'Nighttime';
            $tourName = $isWholeDaySlot ? '24 Hours (Whole Day)' : ($isNight ? 'Overnight' : 'Daytime');
            $tourIcon = $isWholeDaySlot ? '☀️🌙' : ($isNight ? '🌙' : '☀️');
            $colTitle = $isWholeDaySlot ? '24-Hr Rate' : ($isNight ? 'Night Rate' : 'Day Rate');
            $rateMode = $isWholeDaySlot ? 'wholeday' : ($isNight ? 'night' : 'day');
            $table = $this->buildDynamicAmenityCategoryRatesTable($rateMode, $colTitle);

            if ($isBisaya) {
                return "Nindot kaayo! {$tourIcon}💚 Ang **{$tourName} sa {$sdFmt}** maayo kaayong paagi sa pag-relax sa Hinaguan Nature Park! 🌿✨\n\n"
                    . "Ania ang among amenities ug ang ilang mga rates:\n\n"
                    . $table . "\n\n"
                    . "Palihug timan-i nga standard rates kini. Ang actual availability kinahanglan pa nga susihon para sa {$sdFmt}.\n\n"
                    . "Unsa nga amenity ang nakapainteres nimo, o gusto ba nimo nga susihon nako ang live availability para kanimo? 🌿";
            } elseif ($isTagalog) {
                return "Napakaganda po! {$tourIcon}💚 Ang **{$tourName} sa {$sdFmt}** ay isang napakagandang paraan para mag-relax sa Hinaguan Nature Park! 🌿✨\n\n"
                    . "Narito po ang aming mga amenities at ang kanilang rates:\n\n"
                    . $table . "\n\n"
                    . "Pakitandaan po na ito ay ang aming standard rates. Ang actual availability ay kailangan pang beripikahin para sa {$sdFmt}.\n\n"
                    . "Aling amenity po ang nakapukaw sa inyong interes, o nais niyo po bang suriin ko ang live availability para sa inyo? 🌿";
            } else {
                return "Wonderful! {$tourIcon}💚 A **{$tourName} on {$sdFmt}** sounds like a lovely way to relax at Hinaguan Nature Park! 🌿✨\n\n"
                    . "Here are our amenities and their " . strtolower($colTitle) . "s:\n\n"
                    . $table . "\n\n"
                    . "Please note that these are our standard rates. Actual availability still needs to be verified for {$sdFmt}.\n\n"
                    . "Which one catches your eye, or would you like me to check live availability for you? 🌿";
            }
        }

        // 5.3 Amenity inquiry / selection (Make sure before recording, support multiple amenities!)
        // Only trigger if the guest's CURRENT message specifically mentions or inquires about amenities!
        $inquiredAmenities = $this->extractAllAmenitiesFromMessage($userMessage);

        // Strictly ask for the exact unit number (1, 2, 3...) when guest mentions a generic category without a number
        if (empty($inquiredAmenities) && empty($isGeneralFaq) && $this->detectNonExistentAmenity($userMessage) === null) {
            $unspecificCat = $this->detectUnspecificAmenityCategory($userMessage);
            if ($unspecificCat) {
                $prefix = $unspecificCat['prefix'];
                $query = Amenity::with('benefits')->where('status', true)
                    ->where('amenities_name', 'LIKE', "{$prefix}%")
                    ->orderBy('amenities_name', 'asc');
                $units = $query->get();

                if (!empty($unspecificCat['aircon_only'])) {
                    $units = $units->filter(fn($u) => (bool) ($u->benefits?->is_aircon ?? false));
                } elseif (!empty($unspecificCat['regular_only'])) {
                    $units = $units->filter(fn($u) => !(bool) ($u->benefits?->is_aircon ?? false));
                }

                $sDate = $bookingDraft['startDate'] ?? ($bookingDraft['tentativeDate'] ?? null);
                $eDate = $bookingDraft['endDate'] ?? ($bookingDraft['tentativeEndDate'] ?? $sDate);
                $sSlot = $bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? 'Daytime');
                $eSlot = $bookingDraft['endSlot'] ?? $sSlot;

                $unitLabels = [];
                foreach ($units as $u) {
                    $label = $u->amenities_name;
                    if (!empty($u->benefits?->is_aircon) && $prefix === 'A-House') {
                        $label .= ' (Aircon)';
                    }
                    if ($sDate && !$this->checkAmenityAvailability($u->id, $sDate, $sSlot, $eDate, $eSlot)) {
                        continue;
                    }
                    $unitLabels[] = $label;
                }

                $unitsListStr = !empty($unitLabels)
                    ? implode(', ', $unitLabels)
                    : ($prefix === 'A-House' ? 'A-House 1 to 8' : ($prefix === 'Cottage' ? 'Cottage 1 to 6' : 'Payag 1 to 6'));
                $catLabel = $unspecificCat['label'];
                $exampleUnit = $prefix === 'A-House' ? 'A-House 2' : ($prefix === 'Cottage' ? 'Cottage 1' : 'Payag 1');

                if ($sDate && empty($unitLabels)) {
                    $sDateFmt = Carbon::parse($sDate)->format('F j, Y');
                    if ($isBisaya) {
                        return "Pasayloa, puno na ang tanang **{$catLabel}** para sa **{$sDateFmt} ({$sSlot})**. Gusto ba nimo mopili og laing amenity category (Cottage, Payag, o Function Hall) o laing petsa?";
                    } elseif ($isTagalog) {
                        return "Paumanhin po, puno na ang lahat ng **{$catLabel}** para sa **{$sDateFmt} ({$sSlot})**. Nais niyo po bang pumili ng ibang amenity category o ibang petsa?";
                    } else {
                        return "Sorry, all **{$catLabel}** units are currently booked for **{$sDateFmt} ({$sSlot})**. Would you like to choose another amenity category or a different date?";
                    }
                }

                if ($isBisaya) {
                    return "Unsang partikular nga **{$catLabel}** unit number ang imong gusto (pananglitan: **{$exampleUnit}**)? 😊\n\nAnia ang mga unit nga available: **{$unitsListStr}**.\n\nPalihug isulti ang eksaktong unit number (1, 2, 3, ubp.) aron ma-check o ma-lock in nako para kanimo!";
                } elseif ($isTagalog) {
                    return "Aling partikular na **{$catLabel}** unit number po ang nais ninyo (halimbawa: **{$exampleUnit}**)? 😊\n\nNarito po ang mga available units: **{$unitsListStr}**.\n\nPakisabi po ang eksaktong unit number (1, 2, 3, atbp.) upang ma-check o ma-lock in ko para sa inyo!";
                } else {
                    return "Which specific **{$catLabel}** unit number would you like (for example, **{$exampleUnit}**)? 😊\n\nAvailable units: **{$unitsListStr}**.\n\nPlease specify the exact unit number (1, 2, 3, etc.) so I can check or lock it in for you!";
                }
            }
        }

        if (!empty($inquiredAmenities) && empty($bookingDraft['amenities'])) {
            $sDate = $bookingDraft['startDate'] ?? ($bookingDraft['tentativeDate'] ?? null);
            $sDateFmt = $sDate ? Carbon::parse($sDate)->format('F j, Y') : null;
            $sSlot = $bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? null);
            $hasExplicitSlot = !empty($sSlot) && in_array($sSlot, ['Daytime', 'Nighttime']);
            $isNight = $sSlot === 'Nighttime';

            if (count($inquiredAmenities) > 1) {
                // Multi-amenity inquiry response!
                $names = [];
                $bulletsEn = [];
                $bulletsBis = [];
                $bulletsTag = [];
                $totDay = 0;
                $totNight = 0;
                $totSelected = 0;

                foreach ($inquiredAmenities as $am) {
                    $amName = $am->amenities_name;
                    $names[] = $amName;
                    $dayP = (float) ($am->daytime_price ?? 0);
                    $nightP = (float) ($am->nighttime_price ?? 0);
                    $curP = $isNight ? $nightP : $dayP;
                    $totDay += $dayP;
                    $totNight += $nightP;
                    $totSelected += $curP;

                    $isAircon = (bool) ($am->benefits?->is_aircon ?? false);
                    $hasPool = (bool) ($am->benefits?->free_pool ?? false);

                    $descEn = $isAircon ? "Air-conditioned" : (str_contains(strtolower($amName), 'payag') ? "Open-air native hut" : "Cozy shelter");
                    if ($hasPool) {
                        $descEn .= ", includes free entrance & pool access for 2";
                    }
                    $curPFmt = "₱" . number_format($curP, 2);
                    $bulletsEn[] = "• **{$amName}** ({$curPFmt}): {$descEn}";

                    $descBis = $isAircon ? "Naay aircon" : (str_contains(strtolower($amName), 'payag') ? "Bukas nga payag" : "Komportable nga pahuwayan");
                    if ($hasPool) {
                        $descBis .= ", libreng entrance ug pool access para sa 2";
                    }
                    $bulletsBis[] = "• **{$amName}** ({$curPFmt}): {$descBis}";

                    $descTag = $isAircon ? "May aircon" : (str_contains(strtolower($amName), 'payag') ? "Bukas na payag" : "Komportableng pahingahan");
                    if ($hasPool) {
                        $descTag .= ", may libreng entrance at pool access para sa 2";
                    }
                    $bulletsTag[] = "• **{$amName}** ({$curPFmt}): {$descTag}";
                }

                $capSummaryMulti = $this->buildCapacitySummary($inquiredAmenities->map(fn($a) => [
                    'id' => $a->id,
                    'name' => $a->amenities_name,
                    'maximum_capacity' => (int) ($a->maximum_capacity ?? 10),
                ])->all());
                $capBreakdownMulti = $capSummaryMulti['breakdown'];

                $namesStr = implode(' and ', $names);
                $namesStrBis = implode(' ug ', $names);
                $namesStrTag = implode(' at ', $names);
                $totFmt = "₱" . number_format($totSelected, 2);
                $dp = round($totSelected * 0.5, 2);
                $dpFmt = "₱" . number_format($dp, 2);
                $bulletsEnStr = implode("\n", $bulletsEn);
                $bulletsBisStr = implode("\n", $bulletsBis);
                $bulletsTagStr = implode("\n", $bulletsTag);

                if ($sDateFmt && $hasExplicitSlot) {
                    if ($isBisaya) {
                        return "Available ang **{$namesStrBis}** para sa **{$sDateFmt} ({$sSlot})**! 🌿\n\n{$bulletsBisStr}\n\n• Total Capacity: **{$capBreakdownMulti}**\n• Kinatibuk-ang Total: **{$totFmt}** (50% downpayment: **{$dpFmt}**)\n\nSigurado ba ka nga gusto nimo i-reserve ang **{$namesStrBis}**, o gusto nimo nga ipakita nako ang tanang available nga amenities nianang petsaha?";
                    } elseif ($isTagalog) {
                        return "Available po ang **{$namesStrTag}** para sa **{$sDateFmt} ({$sSlot})**! 🌿\n\n{$bulletsTagStr}\n\n• Total Capacity: **{$capBreakdownMulti}**\n• Kabuuang Total: **{$totFmt}** (50% downpayment: **{$dpFmt}**)\n\nSigurado po ba kayong nais ninyong i-reserve ang **{$namesStrTag}**, o nais niyo po bang ipakita ko ang lahat ng available amenities sa petsang iyan?";
                    } else {
                        return "Both **{$namesStr}** are available for **{$sDateFmt} ({$sSlot})**! 🌿\n\n{$bulletsEnStr}\n\n• Total Capacity: **{$capBreakdownMulti}**\n• Combined Total: **{$totFmt}** (50% required downpayment: **{$dpFmt}**)\n\nAre you sure you would like to reserve both **{$namesStr}**, or would you like me to show you all the available amenities for that date?";
                    }
                } elseif ($sDateFmt && !$hasExplicitSlot) {
                    $totDayFmt = "₱" . number_format($totDay, 2);
                    $totNightFmt = "₱" . number_format($totNight, 2);
                    if ($isBisaya) {
                        return "Available ang **{$namesStrBis}** para sa **{$sDateFmt}**! 🌿\n\n• Total Capacity: **{$capBreakdownMulti}**\n• Daytime Total: **{$totDayFmt}**\n• Nighttime Total: **{$totNightFmt}**\n\nGusto ba nimo i-reserve ang duha para sa **Daytime** o **Nighttime**, o gusto nimo nga ipakita nako ang tanang available nga amenities nianang petsaha?";
                    } elseif ($isTagalog) {
                        return "Available po ang **{$namesStrTag}** para sa **{$sDateFmt}**! 🌿\n\n• Total Capacity: **{$capBreakdownMulti}**\n• Daytime Total: **{$totDayFmt}**\n• Nighttime Total: **{$totNightFmt}**\n\nNais niyo po bang i-reserve ang pareho para sa **Daytime** o **Nighttime**, o nais niyo po bang ipakita ko ang lahat ng available amenities sa petsang iyan?";
                    } else {
                        return "Both **{$namesStr}** are available for **{$sDateFmt}**! 🌿\n\n• Total Capacity: **{$capBreakdownMulti}**\n• Daytime Total: **{$totDayFmt}**\n• Nighttime Total: **{$totNightFmt}**\n\nWould you like to reserve both for **Daytime** or **Nighttime**, or would you like me to show you all available amenities for that date?";
                    }
                } else {
                    if ($isBisaya) {
                        return "Available ang **{$namesStrBis}**! Unsa nga petsa ang imong plano sa pagbisita aron masusi nako ang availability?";
                    } elseif ($isTagalog) {
                        return "Available po ang **{$namesStrTag}**! Anong petsa po ang inyong balak bumisita upang masuri ko ang availability?";
                    } else {
                        return "Both **{$namesStr}** are available! What date are you planning to visit so I can check availability for you?";
                    }
                }
            } else {
                $amModel = $inquiredAmenities[0];
                $targetAmenityName = $amModel->amenities_name;
                $isAircon = (bool) ($amModel->benefits?->is_aircon ?? false);
                $hasFreePool = (bool) ($amModel->benefits?->free_pool ?? false);
                $dayPrice = (float) ($amModel->daytime_price ?? 0);
                $nightPrice = (float) ($amModel->nighttime_price ?? 0);
                $dayPriceFmt = "₱" . number_format($dayPrice, 2);
                $nightPriceFmt = "₱" . number_format($nightPrice, 2);

                $airconDescEn = $isAircon ? "air-conditioned, " : "";
                $airconDescBis = $isAircon ? "naay aircon, " : "";
                $airconDescTag = $isAircon ? "may aircon po ito, " : "";

                $inclDescEn = $hasFreePool ? "includes free entrance & swimming pool access for 2 guests" : "regular entrance (₱{$dayAdult}) and pool access (₱{$dayPool}) apply separately";
                $inclDescBis = $hasFreePool ? "libre na ang entrance ug pool access para sa 2 ka tawo" : "lahi ang entrance (₱{$dayAdult}) ug pool access (₱{$dayPool})";
                $inclDescTag = $hasFreePool ? "kasama na ang libreng entrance at pool access para sa 2 bisita" : "hiwalay po ang regular entrance (₱{$dayAdult}) at pool access (₱{$dayPool})";

                if ($sDateFmt && !$hasExplicitSlot) {
                    if ($isBisaya) {
                        return "Available ang **{$targetAmenityName}** para sa **{$sDateFmt}**! {$airconDescBis}{$inclDescBis} ({$dayPriceFmt} sa Daytime [{$dayStart} – {$dayEnd}] o {$nightPriceFmt} sa Nighttime [{$nightStart} – {$nightEnd}]).\n\nGusto ba nimo i-reserve ang {$targetAmenityName} para sa **Daytime** o **Nighttime**, o gusto nimo nga ipakita nako ang tanang available nga amenities nianang petsaha?";
                    } elseif ($isTagalog) {
                        return "Available po ang **{$targetAmenityName}** para sa **{$sDateFmt}**! {$airconDescTag}{$inclDescTag} ({$dayPriceFmt} sa Daytime [{$dayStart} – {$dayEnd}] o {$nightPriceFmt} sa Nighttime [{$nightStart} – {$nightEnd}]).\n\nNais niyo po bang i-reserve ang {$targetAmenityName} para sa **Daytime** o **Nighttime**, o nais niyo po bang ipakita ko ang lahat ng available amenities sa petsang iyan?";
                    } else {
                        return "{$targetAmenityName} is available for **{$sDateFmt}**! It is {$airconDescEn}{$inclDescEn} ({$dayPriceFmt} for Daytime [{$dayStart} – {$dayEnd}] or {$nightPriceFmt} for Nighttime [{$nightStart} – {$nightEnd}]).\n\nWould you like to reserve {$targetAmenityName} for **Daytime** or **Nighttime**, or would you like me to show you all available amenities for that date?";
                    }
                } elseif ($sDateFmt && $hasExplicitSlot) {
                    $chosenPriceFmt = $sSlot === 'Nighttime' ? $nightPriceFmt : $dayPriceFmt;
                    if ($isBisaya) {
                        return "Available ang **{$targetAmenityName}** ({$chosenPriceFmt}) para sa **{$sDateFmt} ({$sSlot})**! {$airconDescBis}{$inclDescBis}.\n\nSigurado ba ka nga gusto nimo i-reserve ang {$targetAmenityName}, o gusto ba nimo nga ipakita nako ang tanang available nga amenities nianang petsaha?";
                    } elseif ($isTagalog) {
                        return "Available po ang **{$targetAmenityName}** ({$chosenPriceFmt}) para sa **{$sDateFmt} ({$sSlot})**! {$airconDescTag}{$inclDescTag}.\n\nSigurado po ba kayong nais ninyong i-reserve ang {$targetAmenityName}, o nais niyo po bang ipakita ko ang lahat ng available amenities sa petsang iyan?";
                    } else {
                        return "{$targetAmenityName} ({$chosenPriceFmt}) is available for **{$sDateFmt} ({$sSlot})**! It is {$airconDescEn}{$inclDescEn}.\n\nAre you sure you would like to reserve {$targetAmenityName}, or would you like me to show you all the available amenities for that date?";
                    }
                } else {
                    if ($isBisaya) {
                        return "Ang **{$targetAmenityName}** kay {$airconDescBis}{$inclDescBis} ({$dayPriceFmt} Daytime / {$nightPriceFmt} Nighttime). Unsa nga petsa ang imong plano sa pagbisita aron masusi nako ang availability?";
                    } elseif ($isTagalog) {
                        return "Ang **{$targetAmenityName}** po ay {$airconDescTag}{$inclDescTag} ({$dayPriceFmt} Daytime / {$nightPriceFmt} Nighttime). Anong petsa po ang inyong balak bumisita upang masuri ko ang availability?";
                    } else {
                        return "{$targetAmenityName} is {$airconDescEn}{$inclDescEn} ({$dayPriceFmt} Daytime / {$nightPriceFmt} Nighttime). What date are you planning to visit so I can check availability for you?";
                    }
                }
            }
        }

        // 5.38 Ask clarification if guest wants to replace ALL amenities or only a specific one
        if (!empty($bookingDraft['_ask_replace_clarification']) && !empty($bookingDraft['pendingReplaceTarget']) && !empty($bookingDraft['amenities'])) {
            $curNames = implode(', ', array_map(fn($a) => $a['name'] ?? 'Amenity', $bookingDraft['amenities']));
            $newNames = implode(', ', array_map(fn($a) => $a['name'] ?? 'Amenity', $bookingDraft['pendingReplaceTarget']));
            if ($isBisaya) {
                return "Naa kay napili karon nga **{$curNames}**. Gusto ba nimo ilisan ang **tanan** niini ngadto sa **{$newNames}**, o **usa ra ka partikular nga amenity** ang ilisan (asa man)? 😊";
            } elseif ($isTagalog) {
                return "Kasalukuyan po ninyong napili ang **{$curNames}**. Nais po ba ninyong palitan ang **lahat** ng ito ng **{$newNames}**, o **isa lamang na partikular na amenity** ang papalitan (alin po)? 😊";
            } else {
                return "You currently have **{$curNames}** selected. Would you like to replace **all** of them with **{$newNames}**, or replace **only one specific amenity** (which one)? 😊";
            }
        }

        // 5.39 If date, session, amenity, or guest detail was changed mid-booking
        $anyChangeInTurn = !empty($bookingDraft['_session_changed_in_turn'])
            || !empty($bookingDraft['_date_changed_in_turn'])
            || !empty($bookingDraft['_amenity_changed_in_turn'])
            || !empty($bookingDraft['_guest_changed_in_turn']);

        if ($anyChangeInTurn) {
            $changeAckParts = [];
            if ((!empty($bookingDraft['_session_changed_in_turn']) || !empty($bookingDraft['_date_changed_in_turn'])) && !empty($bookingDraft['startDate']) && !empty($bookingDraft['startSlot'])) {
                $sdFmt = Carbon::parse($bookingDraft['startDate'])->format('F j, Y');
                $edRaw = $bookingDraft['endDate'] ?? $bookingDraft['startDate'];
                $sl = $bookingDraft['startSlot'];
                $esl = $bookingDraft['endSlot'] ?? $sl;
                $isWholeDay = $edRaw === $bookingDraft['startDate'] && $sl === 'Daytime' && $esl === 'Nighttime';
                $isMultiDay = $edRaw !== $bookingDraft['startDate'];
                $win = $this->formatScheduleWindow($bookingDraft['startDate'], $edRaw, $sl, $esl);
                $schedLabel = $isMultiDay
                    ? ($sdFmt . " ({$sl}) to " . Carbon::parse($edRaw)->format('F j, Y') . " ({$esl})")
                    : ($sdFmt . ' – ' . ($isWholeDay ? '24 Hours (Whole Day)' : ($sl === 'Nighttime' ? 'Overnight' : 'Daytime')) . " (Check-in: {$win['check_in_label']} → Check-out: {$win['check_out_label']})");
                $changeAckParts[] = "schedule to **{$schedLabel}**";
            }
            if (!empty($bookingDraft['_amenity_changed_in_turn']) && !empty($bookingDraft['amenities'])) {
                $amListStr = implode(', ', array_map(fn($a) => $a['name'] ?? 'Amenity', $bookingDraft['amenities']));
                $changeAckParts[] = "amenity to **{$amListStr}**";
            }
            if (!empty($bookingDraft['_guest_changed_in_turn'])) {
                $gField = $bookingDraft['_guest_changed_in_turn'];
                if ($gField === 'name' && !empty($bookingDraft['guest']['name'])) {
                    $changeAckParts[] = "name to **{$bookingDraft['guest']['name']}**";
                } elseif ($gField === 'phone' && !empty($bookingDraft['guest']['phone'])) {
                    $changeAckParts[] = "mobile number to **{$bookingDraft['guest']['phone']}**";
                } elseif ($gField === 'email' && !empty($bookingDraft['guest']['email'])) {
                    $changeAckParts[] = "email address to **{$bookingDraft['guest']['email']}**";
                } elseif ($gField === 'guests_count' && !empty($bookingDraft['guest']['guests_count'])) {
                    $changeAckParts[] = "guest count to **{$bookingDraft['guest']['guests_count']} pax**";
                }
            }

            if (!empty($bookingDraft['amenityConflict'])) {
                $conf = $bookingDraft['amenityConflict'];
                $occName = $conf['occupied_name'] ?? 'Your selected amenity';
                $alts = !empty($conf['alternatives']) ? implode(', ', $conf['alternatives']) : '';
                $ackPrefix = !empty($changeAckParts) ? "Got it! I've updated your " . implode(' and ', $changeAckParts) . ". 🌿\n\nHowever, " : '';
                return "{$ackPrefix}⚠️ **{$occName}** is already booked for that schedule."
                    . ($alts !== '' ? " Available alternatives are: **{$alts}**. Which one would you like instead?" : " Would you like to choose another amenity or a different date?");
            }

            $tot = !empty($bookingDraft['amenities'])
                ? array_sum(array_map(fn($a) => (float) ($a['price'] ?? 0), $bookingDraft['amenities']))
                : 0;
            $totNote = $tot > 0 ? " (Total: **₱" . number_format($tot, 2) . "**)" : "";
            $ackSentence = !empty($changeAckParts)
                ? "Got it! I've updated your " . implode(' and ', $changeAckParts) . "{$totNote}! 🌿✨\n\n"
                : "";

            if (empty($bookingDraft['startDate'])) {
                return ($ackSentence ?: "No problem! 🌿 ") . "What new **visit date** would you like?";
            }
            if (empty($bookingDraft['startSlot'])) {
                $sdFmt = Carbon::parse($bookingDraft['startDate'])->format('F j, Y');
                return ($ackSentence ?: "No problem! 🌿 ") . "For **{$sdFmt}**, which session would you like: **Daytime**, **Overnight**, or **24 Hours (Whole Day)**?";
            }
            if (empty($bookingDraft['amenities'])) {
                return ($ackSentence ?: "No problem! 🌿 ") . "Which **amenity** would you like to reserve instead?";
            }
            if (empty($bookingDraft['guest']['name'])) {
                return $ackSentence . "May I have your **Full Name**, please? 😊";
            }
            if (empty($bookingDraft['guest']['phone'])) {
                return $ackSentence . "May I have your **11-digit mobile number** (starting with **09**), please? 📱";
            }
            if (empty($bookingDraft['guest']['email'])) {
                return $ackSentence . "May I have your **email address**, please? 📧";
            }
            if (empty($bookingDraft['guest']['guests_count'])) {
                return $ackSentence . "How many **guests** in total will be visiting with you? 👥";
            }
            // If all fields are complete, fall through to Section 5.5 (updated summary + payment button)!
        }

        // 5.4 Primary Booker Details - Step 3 Sub-step 1: Full Name
        if (!empty($bookingDraft['amenities']) && empty($bookingDraft['guest']['name']) && empty($isGeneralFaq)) {
            $amNames = array_map(fn($a) => $a['name'] ?? 'Amenity', $bookingDraft['amenities']);
            $amNamesStr = implode(', ', $amNames);
            $sdFmt = !empty($bookingDraft['startDate']) ? Carbon::parse($bookingDraft['startDate'])->format('F j, Y') : null;
            $edRaw = $bookingDraft['endDate'] ?? ($bookingDraft['startDate'] ?? null);
            $sl = $bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? 'Daytime');
            $esl = $bookingDraft['endSlot'] ?? $sl;
            $isWholeDay = !empty($bookingDraft['startDate']) && $edRaw === $bookingDraft['startDate'] && $sl === 'Daytime' && $esl === 'Nighttime';
            $isMultiDay = !empty($bookingDraft['startDate']) && !empty($edRaw) && $edRaw !== $bookingDraft['startDate'];
            $isNight = !$isWholeDay && $sl === 'Nighttime';
            $tourName = $isWholeDay ? '24 Hours (Whole Day)' : ($isNight ? 'Overnight' : 'Daytime');
            $tot = array_sum(array_map(fn($a) => (float) ($a['price'] ?? 0), $bookingDraft['amenities']));
            $totFmt = "₱" . number_format($tot, 2);
            if ($isMultiDay && $sdFmt) {
                $edFmt = Carbon::parse($edRaw)->format('F j, Y');
                $schedPartEn = " from **{$sdFmt} ({$sl}) to {$edFmt} ({$esl})**";
                $schedPartBis = " gikan **{$sdFmt} ({$sl}) hangtod {$edFmt} ({$esl})**";
                $schedPartTag = " mula **{$sdFmt} ({$sl}) hanggang {$edFmt} ({$esl})**";
            } else {
                $schedPartEn = $sdFmt ? " on **{$sdFmt} – {$tourName}**" : "";
                $schedPartBis = $sdFmt ? " para sa imong pagbisita sa **{$sdFmt} – {$tourName}**" : "";
                $schedPartTag = $sdFmt ? " para sa inyong pagbisita sa **{$sdFmt} – {$tourName}**" : "";
            }

            $hasPhone = !empty($bookingDraft['guest']['phone']);
            $phoneStr = $hasPhone ? $bookingDraft['guest']['phone'] : '';
            $savedName = empty($bookingDraft['_skip_saved_name'])
                ? trim((string) ($bookingDraft['savedGuest']['name'] ?? ''))
                : '';

            if (!empty($bookingDraft['_rejected_invalid_name'])) {
                if ($isBisaya) {
                    return "Palihug isulod ang tinuod ug sakto nga **Tibuok Ngalan** gamit ang mga letra lamang (walay numero, simbolo, o random nga mga letra) aron maandam nato ang imong reservation pass. 😊";
                } elseif ($isTagalog) {
                    return "Pakilagay po ang inyong totoong **Buong Pangalan** gamit ang mga letra lamang (walang numero, simbolo, o random na karakter) upang maihanda ang inyong reservation pass. 😊";
                } else {
                    return "Please enter a valid **Full Name** using letters only (no numbers, symbols, or random/joke characters) so we can prepare your reservation pass. 😊";
                }
            }

            if ($savedName !== '' && !$hasPhone) {
                if ($isBisaya) {
                    return "Nindot kaayo! Naka-lock in na ang **{$amNamesStr}** ({$totFmt}){$schedPartBis}! 🌿💚\n\nIkaw si **{$savedName}**, diba? Kung dili, palihug isulti kanako ang imong tinuod nga tibuok ngalan! 😊";
                } elseif ($isTagalog) {
                    return "Ayos po! Naka-lock in na ang **{$amNamesStr}** ({$totFmt}){$schedPartTag}! 🌿💚\n\nKayo po si **{$savedName}**, tama po ba? Kung hindi naman, pakibigay po ang inyong buong pangalan! 😊";
                } else {
                    return "Awesome! **{$amNamesStr}** ({$totFmt}) is locked in{$schedPartEn}! 🌿💚\n\nYou are **{$savedName}**, right? Or if not, please give me your full name! 😊";
                }
            }

            if (!empty($bookingDraft['_skip_saved_name'])) {
                if ($isBisaya) {
                    return "Walay problema! 😊 Unsa nga **Tibuok Ngalan (Full Name)** ang gusto nimong gamiton para niini nga reservation?";
                } elseif ($isTagalog) {
                    return "Walang problema po! 😊 Anong **Buong Pangalan (Full Name)** po ang nais ninyong gamitin para sa reservation na ito?";
                } else {
                    return "No problem! 😊 What **Full Name** would you like to use for this reservation?";
                }
            }

            if ($hasPhone) {
                if ($isBisaya) {
                    return "Salamat! 🌿💚 Gidugang na nako ang imong contact number (**{$phoneStr}**). Naka-lock in na ang **{$amNamesStr}** ({$totFmt}){$schedPartBis}!\n\nAron maandam nato ang imong digital reservation pass, mahimo ba nako makuha ang imong **Tibuok Ngalan (Full Name)**? 😊";
                } elseif ($isTagalog) {
                    return "Salamat po! 🌿💚 Naidagdag ko na po ang inyong contact number (**{$phoneStr}**). Naka-lock in na ang **{$amNamesStr}** ({$totFmt}){$schedPartTag}!\n\nUpang maihanda po natin ang inyong digital reservation pass, maaari po bang mahingi ang inyong **Buong Pangalan (Full Name)**? 😊";
                } else {
                    return "Thank you! 🌿💚 I've noted your contact number (**{$phoneStr}**). **{$amNamesStr}** ({$totFmt}) is locked in{$schedPartEn}!\n\nTo prepare your digital reservation pass, may I have your **Full Name**, please? 😊";
                }
            } else {
                if ($isBisaya) {
                    return "Nindot kaayo! Naka-lock in na ang **{$amNamesStr}** ({$totFmt}){$schedPartBis}! 🌿💚\n\nAron maandam nato ang imong digital reservation pass, mahimo ba nako makuha ang imong **Tibuok Ngalan (Full Name)**? 😊";
                } elseif ($isTagalog) {
                    return "Ayos po! Naka-lock in na ang **{$amNamesStr}** ({$totFmt}){$schedPartTag}! 🌿💚\n\nUpang maihanda po natin ang inyong digital reservation pass, maaari po bang mahingi ang inyong **Buong Pangalan (Full Name)**? 😊";
                } else {
                    return "Awesome! **{$amNamesStr}** ({$totFmt}) is locked in{$schedPartEn}! 🌿💚\n\nTo prepare your digital reservation pass, may I have your **Full Name**, please? 😊";
                }
            }
        }

        // 5.42 Primary Booker Details - Step 3 Sub-step 2: Mobile Number
        if (!empty($bookingDraft['amenities']) && !empty($bookingDraft['guest']['name']) && empty($bookingDraft['guest']['phone']) && empty($isGeneralFaq)) {
            $name = $bookingDraft['guest']['name'];
            $savedPhone = empty($bookingDraft['_skip_saved_phone'])
                ? trim((string) ($bookingDraft['savedGuest']['phone'] ?? ''))
                : '';
            $sdFmt = !empty($bookingDraft['startDate']) ? Carbon::parse($bookingDraft['startDate'])->format('F j, Y') : null;
            $sl = $bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? 'Daytime');
            $isNight = $sl === 'Nighttime';
            $tourName = $isNight ? 'Overnight' : 'Daytime';
            $tourEmoji = $isNight ? '🌙🏡' : '☀️🏡';
            $schedPartEn = $sdFmt ? " for **{$sdFmt} – {$tourName}**. {$tourEmoji}" : ".";
            $schedPartBis = $sdFmt ? " para sa **{$sdFmt} – {$tourName}**. {$tourEmoji}" : ".";
            $schedPartTag = $sdFmt ? " para sa **{$sdFmt} – {$tourName}**. {$tourEmoji}" : ".";

            if (!empty($bookingDraft['_rejected_fake_phone'])) {
                if ($isBisaya) {
                    return "Palihug isulod ang sakto nga **11-digit mobile number** nga nagsugod sa **09** (pananglitan: **09171234567**). 📱";
                } elseif ($isTagalog) {
                    return "Pakilagay po ang valid na **11-digit mobile number** na nagsisimula sa **09** (halimbawa: **09171234567**). 📱";
                } else {
                    return "Please provide a valid **11-digit mobile number** starting with **09** (for example: **09171234567**). 📱";
                }
            }

            if ($savedPhone !== '') {
                if ($isBisaya) {
                    return "Salamat, {$name}! 🌿💚\n\nPareho ra gihapon nga mobile number **{$savedPhone}** sa una, {$name}? 📱 O gusto ka mogamit og laing number?";
                } elseif ($isTagalog) {
                    return "Salamat po, {$name}! 🌿💚\n\nPareho pa rin po bang mobile number na **{$savedPhone}** tulad ng dati, {$name}? 📱 O nais ninyong gumamit ng ibang number?";
                } else {
                    return "Thank you, {$name}! 🌿💚\n\nSame number **{$savedPhone}** as before, {$name}? 📱 Or would you like to use a different mobile number?";
                }
            }

            if (!empty($bookingDraft['_skip_saved_phone'])) {
                if ($isBisaya) {
                    return "Walay problema, {$name}! 📱 Unsa nga **11-digit mobile number** (nagsugod sa **09**) ang gusto nimong gamiton hinuon?";
                } elseif ($isTagalog) {
                    return "Walang problema po, {$name}! 📱 Anong **11-digit mobile number** (nagsisimula sa **09**) po ang nais ninyong gamitin?";
                } else {
                    return "No problem, {$name}! 📱 What **11-digit mobile number** (starting with **09**) would you like to use instead?";
                }
            }

            if ($isBisaya) {
                return "Salamat, {$name}! 🌿💚\n\nGidugang na nako ang imong ngalan sa imong booking details{$schedPartBis}\n\nKaron, mahimo ba nako makuha ang imong **mobile contact number**, palihug? 📱😊 Gamiton kini aron magpadala ug importanteng updates bahin sa imong reservation.";
            } elseif ($isTagalog) {
                return "Salamat po, {$name}! 🌿💚\n\nNaidagdag ko na ang inyong pangalan sa inyong booking details{$schedPartTag}\n\nNgayon po, maaari ko po bang mahingi ang inyong **mobile contact number**, please? 📱😊 Gagamitin po natin ito upang magpadala ng mahahalagang updates tungkol sa inyong reservation.";
            } else {
                return "Thank you, {$name}! 🌿💚\n\nI've added your name to your booking details{$schedPartEn}\n\nNow, may I have your **mobile contact number**, please? 📱😊 We'll use it to send important updates about your reservation.";
            }
        }

        // 5.44 Primary Booker Details - Step 3 Sub-step 3: Email Address
        if (!empty($bookingDraft['amenities']) && !empty($bookingDraft['guest']['name']) && !empty($bookingDraft['guest']['phone']) && empty($bookingDraft['guest']['email']) && empty($isGeneralFaq)) {
            $phone = $bookingDraft['guest']['phone'];
            $name = $bookingDraft['guest']['name'];
            $savedEmail = empty($bookingDraft['_skip_saved_email'])
                ? trim((string) ($bookingDraft['savedGuest']['email'] ?? ''))
                : '';

            if (!empty($bookingDraft['_rejected_fake_email'])) {
                if ($isBisaya) {
                    return "Palihug isulod ang tinuod ug valid nga **email address** (pananglitan: **juan.delacruz@gmail.com**) aron mapadala namo ang imong booking confirmation. 📧";
                } elseif ($isTagalog) {
                    return "Pakilagay po ang totoong at valid na **email address** (halimbawa: **juan.delacruz@gmail.com**) upang maipadala namin ang inyong booking confirmation. 📧";
                } else {
                    return "Please provide a real, valid **email address** (for example: **juan.delacruz@gmail.com**) so we can send your booking confirmation. 📧";
                }
            }

            if ($savedEmail !== '') {
                if ($isBisaya) {
                    return "Salamat! 🌿💚 Gidugang nako ang **{$phone}**.\n\nPareho ra gihapon nga email address **{$savedEmail}** sa una, {$name}? 📧 O gusto ka mogamit og laing email?";
                } elseif ($isTagalog) {
                    return "Maraming salamat po! 🌿💚 Naidagdag ko na ang **{$phone}**.\n\nPareho pa rin po bang email address na **{$savedEmail}** tulad ng dati, {$name}? 📧 O nais ninyong gumamit ng ibang email?";
                } else {
                    return "Thank you! 🌿💚 I've added **{$phone}**.\n\nSame email address **{$savedEmail}** as before, {$name}? 📧 Or would you like to use a different email?";
                }
            }

            if (!empty($bookingDraft['_skip_saved_email'])) {
                if ($isBisaya) {
                    return "Walay problema, {$name}! 📧 Unsa nga **email address** ang gusto nimong gamiton hinuon?";
                } elseif ($isTagalog) {
                    return "Walang problema po, {$name}! 📧 Anong **email address** po ang nais ninyong gamitin?";
                } else {
                    return "No problem, {$name}! 📧 What **email address** would you like to use instead?";
                }
            }

            if ($isBisaya) {
                return "Salamat! 🌿💚 Gidugang nako ang **{$phone}** isip imong contact number.\n\nHapit na ta mahuman sa imong booking details! 😊\n\nMahimo ba nako makuha ang imong **email address**, palihug? 📧 Gamiton kini aron ipadala ang imong booking confirmation ug resibo inigka-kumpirma sa imong reservation.";
            } elseif ($isTagalog) {
                return "Maraming salamat po! 🌿💚 Naidagdag ko na ang **{$phone}** bilang inyong contact number.\n\nHalos tapos na po tayo sa inyong booking details! 😊\n\nMaaari ko po bang mahingi ang inyong **email address**, please? 📧 Gagamitin po natin ito upang ipadala ang inyong booking confirmation at resibo kapag kumpirmado na ang inyong reservation.";
            } else {
                return "Thank you! 🌿💚 I've added **{$phone}** as your contact number.\n\nWe're almost done with your booking details! 😊\n\nMay I have your **email address**, please? 📧 We'll use it to send your booking confirmation and receipt once your reservation is confirmed.";
            }
        }

        // 5.46 Primary Booker Details - Step 3 Sub-step 4: Number of Guests (Pax)
        if (!empty($bookingDraft['amenities']) && !empty($bookingDraft['guest']['name']) && !empty($bookingDraft['guest']['phone']) && !empty($bookingDraft['guest']['email']) && empty($bookingDraft['guest']['guests_count']) && empty($isGeneralFaq)) {
            $email = $bookingDraft['guest']['email'];
            $capSummary = $this->buildCapacitySummary($bookingDraft['amenities']);
            $capText = $capSummary['breakdown'];

            if ($isBisaya) {
                return "Salamat! 🌿💚 Gidugang nako ang **{$email}** sa imong booking details.\n\nHapit na ta mahuman sa imong booking details! 😊\n\nPila ka **bisita (guests)** sa kinatibuk-an ang mokuyog kanimo niini nga pagbisita? 👥 (Total capacity para sa imong napiling amenities: {$capText})";
            } elseif ($isTagalog) {
                return "Maraming salamat po! 🌿💚 Naidagdag ko na ang **{$email}** sa inyong booking details.\n\nHalos tapos na po tayo sa inyong booking details! 😊\n\nIlang **bisita (guests)** po sa kabuuan ang kasama ninyong bibisita para sa stay na ito? 👥 (Total capacity para sa inyong napiling amenities: {$capText})";
            } else {
                return "Thank you! 🌿💚 I've added **{$email}** to your booking details.\n\nWe're almost done with your booking details! 😊\n\nHow many **guests** in total will be visiting with you? 👥 (Total capacity for your selected amenities: {$capText})";
            }
        }

        // 5.5 Step 4: Reservation Summary & 50% Downpayment Button (STRICTLY requires all 4 details: name, phone, email, guests_count)
        if (!empty($bookingDraft['guest']['name']) && !empty($bookingDraft['guest']['phone']) && !empty($bookingDraft['guest']['email']) && !empty($bookingDraft['guest']['guests_count']) && !empty($bookingDraft['amenities'])) {
            $bookerName = $bookingDraft['guest']['name'];
            $phone = $bookingDraft['guest']['phone'] ?? '';
            $email = $bookingDraft['guest']['email'] ?? '';
            $pax = !empty($bookingDraft['guest']['guests_count']) ? (int) $bookingDraft['guest']['guests_count'] : 1;
            $amNames = array_map(fn($a) => $a['name'] ?? 'Amenity', $bookingDraft['amenities']);
            $amNamesStr = implode(', ', $amNames);

            // If visit date was not chosen yet, ask for date to finalize schedule!
            if (empty($bookingDraft['startDate'])) {
                if ($isBisaya) {
                    return "Daghang salamat, **{$bookerName}**! 🌿💚 Narekord na nako ang imong detalye ({$pax} ka bisita para sa **{$amNamesStr}**).\n\nAron makompleto ang summary ug mopadayon sa 50% downpayment, unsang petsa ug session (Daytime o Nighttime) ang imong plano sa pagbisita?";
                } elseif ($isTagalog) {
                    return "Maraming salamat po, **{$bookerName}**! 🌿💚 Naitala ko na po ang inyong detalye ({$pax} bisita para sa **{$amNamesStr}**).\n\nUpang makumpleto ang summary at makapagpatuloy sa 50% downpayment, anong petsa at session (Daytime o Nighttime) po ang inyong balak bumisita?";
                } else {
                    return "Thank you so much, **{$bookerName}**! 🌿💚 I have recorded your booking details ({$pax} guests for **{$amNamesStr}**).\n\nTo complete your reservation summary and proceed to the 50% downpayment, what target date and session (Daytime o Nighttime) would you like to visit Hinaguan Nature Park?";
                }
            }

            $sdFmt = Carbon::parse($bookingDraft['startDate'])->format('F j, Y');
            $edRaw = $bookingDraft['endDate'] ?? $bookingDraft['startDate'];
            $sl = $bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? 'Daytime');
            $esl = $bookingDraft['endSlot'] ?? $sl;
            $isWholeDaySlot = $edRaw === $bookingDraft['startDate'] && $sl === 'Daytime' && $esl === 'Nighttime';
            $isMultiDay = $edRaw !== $bookingDraft['startDate'];
            $isNight = !$isWholeDaySlot && $sl === 'Nighttime';
            $tourName = $isWholeDaySlot ? '24 Hours (Whole Day)' : ($isNight ? 'Overnight' : 'Daytime');
            $scheduleSummaryEn = $isMultiDay
                ? ($sdFmt . " ({$sl}) to " . Carbon::parse($edRaw)->format('F j, Y') . " ({$esl})")
                : "{$sdFmt} – {$tourName}";
            $scheduleSummaryBis = $isMultiDay
                ? ($sdFmt . " ({$sl}) hangtod " . Carbon::parse($edRaw)->format('F j, Y') . " ({$esl})")
                : "{$sdFmt} – {$tourName}";
            $scheduleSummaryTag = $isMultiDay
                ? ($sdFmt . " ({$sl}) hanggang " . Carbon::parse($edRaw)->format('F j, Y') . " ({$esl})")
                : "{$sdFmt} – {$tourName}";
            $tot = array_sum(array_map(fn($a) => (float) ($a['price'] ?? 0), $bookingDraft['amenities']));
            $totFmt = "₱" . number_format($tot, 2);
            $dp = round($tot * 0.5, 2);
            $dpFmt = "₱" . number_format($dp, 2);
            $bal = round($tot - $dp, 2);
            $balFmt = "₱" . number_format($bal, 2);

            $capSummary = $this->buildCapacitySummary($bookingDraft['amenities']);
            $maxCap = $capSummary['maxCap'];
            $capBreakdown = $capSummary['breakdown'];
            $hasAHouse = $capSummary['hasAHouse'];
            $extraHeads = max(0, $pax - $maxCap);

            $extraNoticeBis = '';
            $extraNoticeTag = '';
            $extraNoticeEn = '';

            if ($extraHeads > 0) {
                if ($hasAHouse) {
                    $extraNoticeBis = "\n• ⚠️ Pahinumdom sa Kapasidad & Extra Charges: Ang imong grupo ({$pax} pax) milapas sa total capacity ({$capBreakdown}). Mahimong maghuot ang amenity **ug adunay dugang bayad per head** (₱100 matag extra guest) para sa sobra nga bisita. Bayran kini inig-abot ninyo sa park sa check-in; DILI kini apil sa online 50% downpayment.";
                    $extraNoticeTag = "\n• ⚠️ Paalala sa Kapasidad at Extra Charges: Ang inyong grupo ({$pax} pax) ay lumampas sa total capacity ({$capBreakdown}). Maaaring masikip ang amenity **at may karagdagang bayad per head** (₱100 bawat extra guest) para sa sobrang bisita. Babayaran ito pagdating sa park sa check-in; HINDI ito kasama sa online 50% downpayment.";
                    $extraNoticeEn = "\n• ⚠️ Capacity & Extra Charge Warning: Your group ({$pax} pax) exceeds the total combined capacity ({$capBreakdown}). The amenity may be crowded **and extra guests may incur additional charges per head** (₱100 per extra guest), payable upon arrival at check-in; this is NOT included in the online 50% downpayment.";
                } else {
                    $extraNoticeBis = "\n• ⚠️ Pahinumdom sa Kapasidad (Overcrowding Warning): Ang imong grupo ({$pax} pax) milapas sa total capacity ({$capBreakdown}). Mahimong overcrowded ang amenity — mahimo kang modugang og laing amenity kung gusto nimo og mas luag nga lugar.";
                    $extraNoticeTag = "\n• ⚠️ Paalala sa Kapasidad (Overcrowding Warning): Ang inyong grupo ({$pax} pax) ay lumampas sa total capacity ({$capBreakdown}). Maaaring maging overcrowded ang amenity — maaari kayong magdagdag ng isa pang amenity kung gusto ng mas maluwag na espasyo.";
                    $extraNoticeEn = "\n• ⚠️ Overcrowding / Capacity Warning: Your group ({$pax} pax) exceeds the total combined capacity ({$capBreakdown}). The amenity may be overcrowded — consider adding another amenity unit if you prefer more space.";
                }
            }

            if ($isBisaya) {
                return "Daghang salamat, **{$bookerName}**! 🌿💚 Ania ang katingbanan sa imong reservation:\n\n"
                    . "• 🛖 Amenity: **{$amNamesStr}** (Total Capacity: {$capBreakdown})\n"
                    . "• 📅 Schedule: **{$scheduleSummaryBis}**\n"
                    . "• 👤 Primary Guest: **{$bookerName}** (" . ($phone ?: 'No phone') . ", " . ($email ?: 'No email') . ")\n"
                    . "• 👥 Gidaghanon sa Bisita: **{$pax} pax**\n"
                    . "• 💵 Total Amount: **{$totFmt}**\n"
                    . "• 💳 Gikinahanglan nga 50% Downpayment: **{$dpFmt}** (Strictly Non-Refundable)\n"
                    . "• ⏳ Balanse sa Check-in: **{$balFmt}** (bayran sa entrance){$extraNoticeBis}\n\n"
                    . "Kung andam na ka, i-tap ang button sa ubos aron mabayran ang 50% downpayment aron ma-finalize ang imong booking! 😊\n[PROCEED_PAYMENT_BUTTON]";
            } elseif ($isTagalog) {
                return "Maraming salamat po, **{$bookerName}**! 🌿💚 Narito po ang buod ng inyong reservation:\n\n"
                    . "• 🛖 Amenity: **{$amNamesStr}** (Total Capacity: {$capBreakdown})\n"
                    . "• 📅 Schedule: **{$scheduleSummaryTag}**\n"
                    . "• 👤 Primary Guest: **{$bookerName}** (" . ($phone ?: 'No phone') . ", " . ($email ?: 'No email') . ")\n"
                    . "• 👥 Bilang ng Bisita: **{$pax} pax**\n"
                    . "• 💵 Kabuuang Halaga: **{$totFmt}**\n"
                    . "• 💳 Kinakailangang 50% Downpayment: **{$dpFmt}** (Strictly Non-Refundable)\n"
                    . "• ⏳ Natitirang Balanse sa Check-in: **{$balFmt}** (babayaran pagdating sa park){$extraNoticeTag}\n\n"
                    . "Kapag handa na po kayo, i-tap lamang ang button sa ibaba upang bayaran ang 50% downpayment para ma-finalize ang inyong booking! 😊\n[PROCEED_PAYMENT_BUTTON]";
            } else {
                return "Thank you so much, **{$bookerName}**! 🌿💚 Here is the summary of your reservation:\n\n"
                    . "• 🛖 Amenity: **{$amNamesStr}** (Total Capacity: {$capBreakdown})\n"
                    . "• 📅 Schedule: **{$scheduleSummaryEn}**\n"
                    . "• 👤 Primary Guest: **{$bookerName}** (" . ($phone ?: 'No phone') . ", " . ($email ?: 'No email') . ")\n"
                    . "• 👥 Number of Guests: **{$pax} pax**\n"
                    . "• 💵 Total Amount: **{$totFmt}**\n"
                    . "• 💳 Required 50% Downpayment: **{$dpFmt}** (Strictly Non-Refundable)\n"
                    . "• ⏳ Remaining Balance: **{$balFmt}** (payable upon check-in){$extraNoticeEn}\n\n"
                    . "Whenever you're ready, tap below to settle the 50% downpayment to finalize your reservation! 😊\n[PROCEED_PAYMENT_BUTTON]";
            }
        }

        // 6. Direct Booking Mode command: /book or booking intent
        $isDirectBookCmd = trim($msgLower) === '/book'
            || (bool) preg_match('/^(?:book\s+via\s+chat|i\s+(?:want|would\s+like)\s+to\s+book(?:\s+via\s+chat)?|let\'?s\s+book|start\s+booking|gusto\s+(?:ko|kami)\s+mag-?book|pwede\s+mag-?book|mag-?book\s+ko|magpa-?reserve\s+ko)[.!]?$/i', $msgLower);
        $isBookViaChatInquiry = (bool) preg_match('/(?:book\s+via\s+chat|book\s+sa\s+chat|mag-?book\s+sa\s+chat|pwede\s+(?:ba\s+)?(?:mag-?)?book\s+dinhi|dito\s+ba\s+mag-?book)/i', $msgLower);

        if ($isDirectBookCmd || $isBookViaChatInquiry) {
            $startDate = $bookingDraft['startDate'] ?? ($bookingDraft['date'] ?? ($bookingDraft['tentativeDate'] ?? null));
            $endDate = $bookingDraft['endDate'] ?? ($bookingDraft['tentativeEndDate'] ?? $startDate);
            $startSlot = $bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? ($bookingDraft['tentativeSlot'] ?? null));
            $endSlot = $bookingDraft['endSlot'] ?? ($bookingDraft['tentativeEndSlot'] ?? null);

            if ($startDate && $startSlot) {
                $isWholeDayStored = ($endDate === $startDate) && $startSlot === 'Daytime' && $endSlot === 'Nighttime';
                $slotDisplay = $isWholeDayStored ? '24 Hours (Whole Day)' : ($startSlot === 'Nighttime' ? 'Overnight' : 'Daytime');
                $schedDisplay = ($endDate && $endDate !== $startDate)
                    ? "{$startDate} ({$startSlot}) to {$endDate} (" . ($endSlot ?: $startSlot) . ")"
                    : "{$startDate} ({$slotDisplay})";

                if ($isBisaya) {
                    return "Naka-set na ang imong schedule para sa **{$schedDisplay}**! 📅\n\nUnsang amenity ang imong gustong i-reserve? Naa mi mga cozy **A-Houses**, lumad nga **Payags**, **Cottages**, o **Function Hall**.\n\nGusto ba nimo nga ipakita nako ang tanang available nga amenities nianang petsaha?";
                } elseif ($isTagalog) {
                    return "Naka-set na po ang inyong schedule para sa **{$schedDisplay}**! 📅\n\nAnong amenity po ang nais ninyong i-reserve? Mayroon kaming cozy **A-Houses**, katutubong **Payags**, **Cottages**, o **Function Hall**.\n\nGusto niyo po bang ipakita ko ang available amenities sa petsang iyan?";
                } else {
                    return "Your schedule is currently set to **{$schedDisplay}**! 📅\n\nWhich amenity would you like to reserve? We have cozy **A-Houses**, native bamboo **Payags**, open-air **Cottages**, and our **Grand Function Hall**.\n\nWould you like me to show you the available amenities on that date?";
                }
            }

            if ($startDate && !$startSlot) {
                $sdFmt = Carbon::parse($startDate)->format('F j, Y');
                if ($isBisaya) {
                    return "Naka-set na ang imong petsa sa **{$sdFmt}**! 📅\n\nUnsa nga session ang imong gusto: **Daytime** ({$dayStart} – {$dayEnd}), **Overnight** ({$nightStart} – {$nightEnd}), o **24 Hours (Whole Day)**?";
                } elseif ($isTagalog) {
                    return "Naka-set na po ang inyong petsa sa **{$sdFmt}**! 📅\n\nAnong session po ang nais ninyo: **Daytime** ({$dayStart} – {$dayEnd}), **Overnight** ({$nightStart} – {$nightEnd}), o **24 Hours (Whole Day)**?";
                } else {
                    return "Your visit date is set to **{$sdFmt}**! 📅\n\nWhich session would you prefer: **Daytime** ({$dayStart} – {$dayEnd}), **Overnight** ({$nightStart} – {$nightEnd}), or **24 Hours (Whole Day)**?";
                }
            }

            if (!$startDate && $startSlot) {
                $slotDisplay = ($startSlot === 'Daytime' && $endSlot === 'Nighttime') ? '24 Hours (Whole Day)' : ($startSlot === 'Nighttime' ? 'Overnight' : 'Daytime');
                if ($isBisaya) {
                    return "Naka-set na ang imong session sa **{$slotDisplay}**! 🌿\n\nKanus-a ang imong plano nga petsa sa pagbisita?";
                } elseif ($isTagalog) {
                    return "Naka-set na po ang inyong session sa **{$slotDisplay}**! 🌿\n\nKailan po ang inyong planong petsa ng pagbisita?";
                } else {
                    return "Your session is set to **{$slotDisplay}**! 🌿\n\nWhat date are you planning to visit Hinaguan Nature Park?";
                }
            }

            if ($isBisaya) {
                return "Malipayon kaayo ko nga motabang sa imong pag-book dinhi sa chat! 🌿\n\nKanus-a ang imong plano nga petsa sa pagbisita? Ug kini ba para sa **single-day visit** (Daytime: {$dayStart} – {$dayEnd}, Overnight: {$nightStart} – {$nightEnd}, o 24 Hours Whole Day) o **multi-day stay**?";
            } elseif ($isTagalog) {
                return "Ikinagagalak ko pong tulungan kayo sa inyong pag-book dito sa chat! 🌿\n\nKailan po ang inyong planong petsa ng pagbisita? At ito po ba ay para sa **single-day visit** (Daytime: {$dayStart} – {$dayEnd}, Overnight: {$nightStart} – {$nightEnd}, o 24 Hours Whole Day) o **multi-day stay**?";
            } else {
                return "I'd love to help you book your stay at Hinaguan Nature Park! 🌿\n\nWhat date are you planning to visit? And is it for a **single-day visit** (Daytime: {$dayStart} – {$dayEnd}, Overnight: {$nightStart} – {$nightEnd}, or 24 Hours Whole Day) or a **multi-day stay**?";
            }
        }

        // 8. How to Book Online Inquiry (supports chip: "How do I book an amenity online?")
        $isBookingInquiry = (bool) preg_match('/(?:how\s+(?:do\s+i|to|can\s+i)\s+(?:book|reserve)|paano\s+(?:mag-?)?(?:book|reserve)|unsaon\s+pag-?(?:book|reserve)|steps?\s+to\s+(?:book|reserve)|online\s+booking|booking\s+process|procedure|downpayment|down\s*payment|no\s*refund|non-?refundable|refund\s*policy)/i', $msgLower);
        if ($isBookingInquiry) {
            $startDate = $bookingDraft['startDate'] ?? ($bookingDraft['date'] ?? null);
            $slot = $bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? 'Daytime');

            if ($startDate) {
                if ($isBisaya) {
                    return "Sayon ra kaayo mag-book dinhi sa chat! 🌿 Naa na tay target schedule nga **{$startDate} ({$slot})**.\n\nGusto ba nimo nga ipakita nako ang tanang available nga amenities nianang petsaha?";
                } elseif ($isTagalog) {
                    return "Napakadali lang pong mag-book dito sa chat! 🌿 Naka-set na po ang ating target schedule sa **{$startDate} ({$slot})**.\n\nGusto niyo po bang ipakita ko ang lahat ng available amenities sa petsang iyan?";
                } else {
                    return "Booking is super easy right here in chat! 🌿 We already have your target schedule set for **{$startDate} ({$slot})**.\n\nWould you like me to show you all the available amenities for that date?";
                }
            }

            if ($isBisaya) {
                return "Sayon ra kaayo mag-book! Pwede kaayo ta mag-book dinhi mismo sa chat (o gamit ang 'Book Now' sa website) 🌿\n\nKini lang ang atong gikinahanglan:\n1️⃣ Imong target nga petsa sa pagbisita ug session (Daytime: {$dayStart} – {$dayEnd} o Nighttime: {$nightStart} – {$nightEnd})\n2️⃣ Imong pilion nga amenity (Payag ₱300, Cottage ₱200, o A-House ₱300/₱500)\n3️⃣ Contact details ug ang gikinahanglan nga **50% DOWNPAYMENT** (**STRICTLY NON-REFUNDABLE**) aron ma-confirm ang slot.\n\nKanus-a ang imong plano nga petsa sa pagbisita? Ug daytime ba o nighttime?";
            } elseif ($isTagalog) {
                return "Napakadali lang pong mag-book! Pwedeng-pwede po tayong mag-book dito mismo sa chat (o gamit ang 'Book Now' sa website) 🌿\n\nIto lang po ang ating kailangan:\n1️⃣ Inyong target na petsa ng pagbisita at session (Daytime: {$dayStart} – {$dayEnd} o Nighttime: {$nightStart} – {$nightEnd})\n2️⃣ Inyong nais na amenity (Payag ₱300, Cottage ₱200, o A-House ₱300/₱500)\n3️⃣ Contact details at ang kinakailangang **50% DOWNPAYMENT** (**STRICTLY NON-REFUNDABLE**) upang ma-confirm ang reservation.\n\nKailan po ang inyong planong petsa ng pagbisita? At daytime po ba o nighttime?";
            } else {
                return "Booking is super easy! You can book right here with me conversationally (or on our website) 🌿\n\nAll we need is:\n1️⃣ Your target visit date & session (Daytime: {$dayStart} – {$dayEnd} or Nighttime: {$nightStart} – {$nightEnd})\n2️⃣ Your preferred amenity (Payags ₱300, Cottages ₱200, or A-Houses ₱300/₱500)\n3️⃣ Your contact info and the required **50% DOWNPAYMENT** (**STRICTLY NON-REFUNDABLE**) to secure your reservation.\n\nWhat date were you planning to visit? And are you thinking of a daytime or nighttime stay?";
            }
        }

        // 9. Available Amenities & Complete Rates Catalog (supports chip: "What amenities are available today and what are their rates?")
        $isAmenityCatalog = (bool) preg_match('/(?:what\s+amenit|available\s+amenit|list\s+of\s+amenit|show\s+(?:all\s+)?amenit|rates?\s+of\s+amenit|all\s+amenit|catalog|mga\s+amenit|unsay\s+amenit|unsa\s+inyong\s+amenit|anong\s+amenit|ano\s+ang\s+mga\s+amenit|options?\s+(?:sa|ng|for)\s+amenit)/i', $msgLower)
            || str_contains($msgLower, 'what amenities are available today and what are their rates');

        if ($isAmenityCatalog) {
            $weatherNote = $isRainy ? " *(Weather note: today has rain showers, so our covered A-Houses & Function Hall are top picks!)*" : " *(Weather note: today is pleasant and sunny, perfect for riverside payags & swimming!)*";
            $catalogTable = $this->buildDynamicAmenityCategoryRatesTable('both', 'Rates');

            if ($isBisaya) {
                return "Mao kini ang among mga available nga amenities ug rates sa Hinaguan Nature Park:{$weatherNote}\n\n"
                    . $catalogTable . "\n\n"
                    . "📌 *Pahinumdom: Ang A-Houses ug Function Hall naay libreng entrance ug pool access. Para sa ubang amenities (sama sa Cottages ug Payags), lahi ang regular entrance fee (₱{$dayAdult}) ug pool access (₱{$dayPool}).*\n\n"
                    . "I-click ang **Book via Chat** button sa ibabaw aron masusi ang mga bakanteng petsa ug makapa-book dayon!";
            } elseif ($isTagalog) {
                return "Narito po ang aming mga available na amenities at rates sa Hinaguan Nature Park:{$weatherNote}\n\n"
                    . $catalogTable . "\n\n"
                    . "📌 *Paalala: Ang A-Houses at Function Hall ay may libreng entrance at pool access. Sa ibang amenities (tulad ng Cottages at Payags), hiwalay po ang regular entrance (₱{$dayAdult}) at pool fee (₱{$dayPool}).*\n\n"
                    . "I-click lamang po ang **Book via Chat** button sa itaas upang tingnan ang bakanteng petsa at mag-reserve!";
            } else {
                return "Here are the available amenities and rates at Hinaguan Nature Park:{$weatherNote}\n\n"
                    . $catalogTable . "\n\n"
                    . "📌 *Policy note: A-Houses and Function Hall include free entrance & pool access. For other amenities (like Cottages and Payags), regular entrance (₱{$dayAdult} daytime adult) and pool access (₱{$dayPool}/person) apply separately.*\n\n"
                    . "Click the green **Book via Chat** button above to check live dates and reserve your spot!";
            }
        }

        // 10. Amenity Suggestions & Recommendations (e.g. "suggest me an amenity pls", "recommend an amenity")
        $hasActiveBookingContext = !empty($bookingDraft['active'])
            || !empty($bookingDraft['amenities'])
            || !empty($bookingDraft['startDate'])
            || !empty($bookingDraft['guest']['name'])
            || !empty($bookingDraft['guest']['email']);

        $isSuggestion = (bool) preg_match('/(?:suggest|recommend|rekomenda|bagay|swak|best\s+amenit|maganda(?:ng)?\s+(?:amenit|cottage|payag|ahouse|a-house)|nindot\s+(?:nga\s+)?(?:amenit|cottage|payag|ahouse|a-house)|what\s+(?:should|can)\s+i\s+(?:book|choose|pick|avail|get)|anong\s+(?:magandang|masarap|bagay|swak)|unsa\s+(?:ang\s+)?(?:nindot|bagay|maayo|swak)|which\s+(?:amenit|cottage|payag|hut|house)|pili\s+ng\s+amenit|pilig\s+amenit)/i', $msgLower)
            && !preg_match('/(?:how\s+to\s+go|how\s+to\s+get|directions?|paano\s+pumunta|unsaon\s+pag-?adto|unsaon\s+pagsulod|asa\s+dapit|commute|spring\s*view|solana|jasaan)\b/i', $msgLower);

        // Group size recommendation: ONLY trigger if explicitly asking for suggestion/recommendation AND NOT in the middle of active booking!
        $isExplicitGroupSuggestion = $isSuggestion || (bool) preg_match('/(?:recommend|suggest|what\s+is\s+best\s+for|bagay\s+sa|swak\s+sa|swak\s+para\s+sa|which\s+amenity\s+for)\s+.*(?:\d+|couple)/i', $msgLower);

        $isCouple = (bool) preg_match('/\b(?:couple|mag-?asawa|magkasintahan|girlfriend|boyfriend|gf|bf|wife|husband|partner|asawa|uyab|pares)\b/i', $userMessage);

        if ((!$hasActiveBookingContext || $isCouple) && $isExplicitGroupSuggestion) {

            // Group size recommendation (e.g. "for 10 pax", "group of 10 people", or "couple")
            if ($isCouple || preg_match('/(\d+)\s*(?:people|persons|pax|guests|heads|kabuok|ka\s+tao|tao)/i', $userMessage, $m) ||
                preg_match('/for\s+(\d+)/i', $userMessage, $m)) {
                $pax = $isCouple ? 2 : (int) ($m[1] ?? 2);

            if ($pax >= 1 && $pax <= 2) {
                if ($isBisaya) {
                    return "Para sa inyong duha sa imong uyab/partner, ang among mga A-Houses (Regular sa ₱300 daytime / ₱500 nighttime, o Air-conditioned sa ₱700 daytime / ₱1,000 nighttime) ang labing bagay kay cozy ug apil na ang libreng entrance ug swimming pool access para sa duha! Pwede sab mo mag-relax sa katutubong Payag (₱300) o open-air Cottage (₱200).";
                } elseif ($isTagalog) {
                    return "Para po sa inyong dalawa ng girlfriend/partner mo, bagay na bagay ang aming A-Houses (Regular sa ₱300 daytime / ₱500 nighttime, o Air-conditioned sa ₱700 daytime / ₱1,000 nighttime) dahil napaka-cozy at may kasama nang libreng entrance at swimming pool access para sa inyong dalawa! Pwede rin kayo mag-relax sa katutubong Payag (₱300) o open-air Cottage (₱200).";
                } else {
                    return "For you and your girlfriend, our cozy A-Houses are ideal! We offer Regular A-Houses (₱300 daytime / ₱500 nighttime) and Air-conditioned A-Houses (₱700 daytime / ₱1,000 nighttime)—both include free entrance and swimming pool access for 2 guests! You can also unwind in an open-air Cottage (₱200) or bamboo Payag (₱300).";
                }
            } elseif ($pax <= 10) {
                $weatherTip = $isRainy ? " (Both are covered, perfect for today's weather!)" : " (Cottage 1-6 features open-air dining tables, while Payags offer authentic bamboo relaxation!)";
                if ($isBisaya) {
                    return "Para sa grupo nga {$pax} ka tawo, girekomenda namo ang among mga Cottage (Cottage 1-6 sa ₱200) o native Payags (Payag 1-6 sa ₱300).{$weatherTip} Pwede magdala ug pagkaon nga walay corkage!";
                } elseif ($isTagalog) {
                    return "Para po sa {$pax} tao, pinaka-swak ang aming mga Cottage (Cottage 1-6 sa ₱200) o katutubong Payag (Payag 1-6 sa ₱300). Walang corkage fee sa pagkain!";
                } else {
                    return "For a group of {$pax} guests, our open-air Cottages (Cottage 1 to 6 at ₱200) or native Payags (Payag 1 to 6 at ₱300) are the perfect choice!{$weatherTip} No corkage fee for outside food.";
                }
            } else {
                if ($isBisaya) {
                    return "Para sa dakong grupo nga {$pax} ka tawo, ang among Function Hall (₱5,000 day / ₱10,000 night, apil na free entrance ug pool access) o pag-book ug daghang cottages ang pinakamaayo!";
                } else {
                    return "For a large group of {$pax} guests, our Grand Function Hall (₱5,000 day / ₱10,000 night for 15-50+ pax, includes free entrance and pool access) or booking multiple adjacent cottages would be ideal!";
                }
            }
        }
    }

        // General amenity suggestion without specific pax (e.g. "suggest me an amenity pls")
        if ($isSuggestion) {
            if ($isBisaya) {
                return "Malipayon ko nga morekomenda sa labing angay nga amenity para kanimo sa Hinaguan Nature Park! 🌿\n\n"
                    . "• 🏕️ **Para sa Couples o Overnight (1-2 ka tawo)**: Ang among **A-Houses** (₱300 daytime / ₱500 nighttime) ang pinakanindot kay **apil na ang libreng entrance ug libreng pool access** para sa inyong duha!\n\n"
                    . "• 🛖 **Para sa Pamilya ug Grupo (3-10 ka tawo)**:\n"
                    . "  - **Native Payags (₱300)**: Kung ganahan mo ug presko nga hangin ug tingog sa sapa, girekomenda namo ang **Payag 2 o 6** (riverside) o **Payag 3** (mountain breeze).\n"
                    . "  - **Cottages (₱200)**: May mga lamesa ug lingkoranan, maayo kaayo para sa picnic ug salo-salo (walay corkage fee sa pagkaon!).\n\n"
                    . "• 🏛️ **Para sa Dakong Grupo o Okasyon (15-50+ ka tawo)**: Ang among **Function Hall** (₱5,000 daytime) nga may libreng pool ug entrance access para sa tibuok grupo!\n\n"
                    . "Pila kabuok ang inyong grupo, ug kanus-a ang inyong plano nga pagbisita? Pwede sab nimo i-click ang **Book via Chat** sa ibabaw aron makasugod!";
            } elseif ($isTagalog) {
                return "Ikinagagalak ko pong irekomenda ang pinaka-swak na amenity para sa inyong pagbisita sa Hinaguan Nature Park! 🌿\n\n"
                    . "• 🏕️ **Para sa Couples o Overnight (1-2 tao)**: Pinakamaganda ang aming **A-Houses** (₱300 daytime / ₱500 nighttime) dahil **kasama na ang libreng entrance at libreng swimming pool access** para sa inyong 2!\n\n"
                    . "• 🛖 **Para sa Pamilya at Barkada (3-10 tao)**:\n"
                    . "  - **Native Payags (₱300)**: Kung nais niyo ng preskong simoy ng hangin at tunog ng tubig, piliin ang **Payag 2 o 6** (tabi ng ilog) o **Payag 3** (mountain breeze).\n"
                    . "  - **Cottages (₱200)**: May mga dining table at upuan, perpekto para sa salo-salo (walang corkage fee sa pagkain!).\n\n"
                    . "• 🏛️ **Para sa Malaking Grupo o Reunion (15-50+ tao)**: Ang aming **Function Hall** (₱5,000 daytime) na may libreng pool access at entrance para sa buong grupo!\n\n"
                    . "Ilan po kayong bibisita at anong petsa ang inyong plano? Maaari rin po ninyong i-click ang **Book via Chat** sa itaas upang mag-reserve!";
            } else {
                return "I'd be delighted to recommend the best amenity for your visit to Hinaguan Nature Park! 🌿\n\n"
                    . "• 🏕️ **For Couples or Overnight Stays (1-2 guests)**: Our cozy **A-Houses** (₱300 daytime / ₱500 nighttime) are ideal and include **FREE park entrance & FREE swimming pool access** for 2 guests! (A-House 2 & 3 have aircon).\n\n"
                    . "• 🛖 **For Families & Groups (3-10 guests)**:\n"
                    . "  - **Native Payags (₱300)**: For authentic bamboo relaxation with soothing river sounds, we recommend **Payag 2 or 6** (riverside) or **Payag 3** (mountain breeze).\n"
                    . "  - **Open-Air Cottages (₱200)**: Great for daytime dining and picnics, with NO corkage fee on outside food!\n\n"
                    . "• 🏛️ **For Large Groups & Celebrations (15-50+ guests)**: Our **Grand Function Hall** (₱5,000 daytime / ₱10,000 nighttime) includes FREE entrance & pool access for your entire group!\n\n"
                    . "How many guests are in your group, and when do you plan to visit? You can also click the green **Book via Chat** button above to browse available dates!";
            }
        }

        // 11. Celebrity Owner Brenda Mage Presence & Availability
        $isBrendaInquiry = (bool) preg_match('/(?:brenda|brenda\s*mage|celebrity|tag[\s-]?iya|may[\s-]?ari|owner)/i', $msgLower);
        if ($isBrendaInquiry) {
            if ($brendaIsHere) {
                if ($isBisaya) {
                    return "🌟 **Oo! Anaa si Brenda Mage sa park karong adlawa!** Ang celebrity owner nga si Brenda Mage anaa sa Hinaguan Nature Park karon. Naay kahigayonan ang mga bisita nga makakita ug makapa-picture uban kaniya samtang naglingaw-lingaw sa resort!";
                } elseif ($isTagalog) {
                    return "🌟 **Opo! Nasa park po si Brenda Mage ngayon!** Ang aming celebrity owner na si Brenda Mage ay kasalukuyang nasa Hinaguan Nature Park. May pagkakataon po ang mga bisita na makita at magpa-picture kasama siya habang nagrerelax sa park!";
                } else {
                    return "🌟 **Yes! Celebrity owner Brenda Mage is in the park today!** Brenda Mage is currently on-site at Hinaguan Nature Park. Guests have the wonderful opportunity to meet Brenda and take photos while enjoying our resort and scenery!";
                }
            } else {
                if ($isBisaya) {
                    return "Wala sa park si Brenda Mage karong adlawa, apan abli kaayo ang Hinaguan Nature Park aron mohatag kaninyo ug nindot ug makalingaw nga kasinatian sa kinaiyahan ug swimming pool!";
                } elseif ($isTagalog) {
                    return "Wala po sa park si Brenda Mage ngayon, ngunit bukas na bukas po ang Hinaguan Nature Park upang magbigay sa inyo ng magandang karanasan sa kalikasan, swimming pools, at payag stays!";
                } else {
                    return "Celebrity owner Brenda Mage is not on-site at the park today, but Hinaguan Nature Park is fully open and ready to welcome you with our relaxing pools, riverside payags, and nature stays!";
                }
            }
        }

        // 12. Park Rules, Outside Food, Corkage, Pets, Grilling, Alcohol, Parking
        $isRulesInquiry = (bool) preg_match('/(?:rule|rules|bawal|polic|corkage|outside\s+food|pagkaon|pagkain|food|drink|inom|alcohol|beer|liquor|pet|pets|dog|iro|aso|cat|grill|grilling|ihaw|sugba|barbecue|bbq|parking|parkanan|smoking|sigarilyo|vape|swimwear|attire)/i', $msgLower)
            && !preg_match('/(?:how\s+to\s+go|how\s+to\s+get|directions?|paano\s+pumunta|unsaon\s+pag-?adto|unsaon\s+pag\s+adto|asa\s+dapit|commute|sakyan|sakay|byahe|biyahe)\b/i', $msgLower);
        if ($isRulesInquiry) {
            if (preg_match('/(?:corkage|outside\s+food|pagkaon|pagkain|food|dala\s+(?:ug\s+)?pagkaon|baon|grill|ihaw|sugba)/i', $msgLower)) {
                if ($isBisaya) {
                    return "🍱 **Pagkaon ug Grilling Policy**:\n"
                        . "• **PWEDE KAAYO MAGDALA UG PAGKAON UG ILIMNON NGA WALAY CORKAGE FEE!**\n"
                        . "• Naa mi **libre nga grilling / sugbahanan stations** para sa tanang bisita (pagdala lang mo ug kaugalingong uling).\n"
                        . "• Tugot ang alcoholic drinks sa kasarangan nga gidaghanon (hangyo lang namo ang pagmintinar sa kalinaw sa park).";
                } elseif ($isTagalog) {
                    return "🍱 **Pagkain at Grilling Policy**:\n"
                        . "• **PWEDENG-PWEDE PONG MAGDALA NG SARILING PAGKAIN AT INUMIN NANG WALANG CORKAGE FEE!**\n"
                        . "• Mayroon kaming **libreng grilling stations** para sa lahat ng bisita (magdala lamang po ng sariling uling).\n"
                        . "• Pinapayagan ang alak nang katamtaman lamang upang mapanatili ang kapayapaan at katahimikan sa park.";
                } else {
                    return "🍱 **Outside Food & Grilling Policy**:\n"
                        . "• **Outside food and drinks are 100% WELCOME with NO CORKAGE FEE!**\n"
                        . "• We offer **free grilling stations** for all guests (please bring your own charcoal).\n"
                        . "• Alcoholic beverages are permitted in moderation, keeping the park peaceful and family-friendly.";
                }
            }

            if (preg_match('/(?:pet|pets|dog|iro|aso|cat)/i', $msgLower)) {
                if ($isBisaya) {
                    return "🐾 **Pet Policy**: Pet-friendly kaayo ang Hinaguan Nature Park! Welcome ang inyong mga binuhi basta nakahigot (on leash) ug gipanghinloan sa tag-iya ang ilang hugaw.";
                } elseif ($isTagalog) {
                    return "🐾 **Pet Policy**: Pet-friendly po ang Hinaguan Nature Park! Malugod pong tinatanggap ang inyong mga alaga basta't nakatali (on leash) at panatilihing malinis ang paligid.";
                } else {
                    return "🐾 **Pet Policy**: Hinaguan Nature Park is pet-friendly! Pets are warmly welcome on park grounds as long as they are kept on a leash and owners clean up after them.";
                }
            }

            $dbRules = ParkRule::all();
            $dbRulesText = '';
            if ($dbRules->isNotEmpty()) {
                $dbRulesText = "\n" . $dbRules->map(fn($r) => "• **{$r->rule_name}**: {$r->rule_descriptions}")->implode("\n");
            }

            if ($isBisaya) {
                return "Mao kini ang mga sumbanan ug patakaran sa Hinaguan Nature Park:\n"
                    . "• 🍱 **Walay Corkage Fee**: Pwede magdala ug kaugalingong pagkaon ug ilimnon. Naay libreng grilling stations.\n"
                    . "• 🐾 **Pet-Friendly**: Tugot ang mga binuhing mananap basta nakahigot ug limpiyohan ang hugaw.\n"
                    . "• 🏊 **Pool Attire**: Pagsul-ob ug saktong swimwear (bawal ang denim o cotton shirts sa pool).\n"
                    . "• 🚗 **Free Parking**: Naay luag ug libreng parkinganan sa sakyanan ug motor.\n"
                    . "• 🚭 **Smoking & Alcohol**: Sa designated areas lang ang panigarilyo; kasarangan lang ang pag-inom aron magpabiling hapsay."
                    . $dbRulesText;
            } elseif ($isTagalog) {
                return "Narito po ang mga alituntunin at patakaran sa Hinaguan Nature Park:\n"
                    . "• 🍱 **Walang Corkage Fee**: Malugod na pinapayagan ang sariling pagkain at inumin. May libreng ihawan.\n"
                    . "• 🐾 **Pet-Friendly**: Pwedeng magdala ng alaga basta't nakatali at nililinis ang dumi.\n"
                    . "• 🏊 **Pool Attire**: Wastong kasuotang panlangoy (bawal ang maong o bulak na t-shirt sa pool).\n"
                    . "• 🚗 **Free Parking**: May maluwag at libreng parking space para sa kotse at motor.\n"
                    . "• 🚭 **Smoking & Alak**: Sa tamang designated areas lamang ang paninigarilyo; bawal ang labis na kalasingan."
                    . $dbRulesText;
            } else {
                return "Here are the essential park rules and policies at Hinaguan Nature Park:\n"
                    . "• 🍱 **No Corkage Fee**: You are welcome to bring outside food and drinks! Free grilling stations available.\n"
                    . "• 🐾 **Pet-Friendly**: Pets are allowed on leash; please clean up after your pets.\n"
                    . "• 🏊 **Pool Attire**: Proper swimming attire required (no cotton shirts or denim in the pools).\n"
                    . "• 🚗 **Free Parking**: Spacious complimentary parking for cars, vans, and motorcycles.\n"
                    . "• 🚭 **Smoking & Alcohol**: Smoking/vaping in designated areas only; alcoholic drinks permitted in moderation."
                    . $dbRulesText;
            }
        }

        // 13. Entrance Fees & Operating Sessions / Hours (supports chip: "What are the entrance fees and operating sessions?")
        $isFeesOrHoursInquiry = (bool) preg_match('/(?:entrance|admission|ticket|bayad\s+sa\s+entrance|bayranan|gate\s+fee|pool\s+fee|rates?|fees?|prices?|presyo|oras|hours?|schedule|opening|closing|operating\s*sessions?|what\s+time|anong\s+oras|unsang\s+orasa|open|close)/i', $msgLower);
        if ($isFeesOrHoursInquiry) {
            if ($isBisaya) {
                return "Mao kini ang among Operating Sessions ug Entrance / Pool Fees sa Hinaguan Nature Park:\n\n"
                    . "• ⏰ **Oras sa Pag-abli (Operating Sessions)**:\n"
                    . "  - **Daytime Session**: {$dayStart} hangtod {$dayEnd} (Gate abli: {$openTime} – {$closeTime})\n"
                    . "  - **Nighttime Session (Overnight Stays)**: {$nightStart} hangtod {$nightEnd} sunod adlaw\n\n"
                    . "• 🎟️ **Entrance Fees**:\n"
                    . "  - **Daytime Entrance**: ₱{$dayAdult} matag hamtong (adult) | **LIBRE ang 12 anyos paubos!**\n"
                    . "  - **Nighttime Entrance**: ₱{$nightAdult} matag hamtong (adult) | **LIBRE ang 12 anyos paubos!**\n\n"
                    . "• 🏊 **Swimming Pool Access**:\n"
                    . "  - Daytime Pool: ₱{$dayPool} matag tawo\n"
                    . "  - Nighttime Pool: ₱{$nightPool} matag tawo\n"
                    . "  *(Libre ang entrance ug pool kung mag-book sa A-House o Function Hall!)*\n\n"
                    . "Gusto ba nimo magsusi ug cottage o mag-book karon? I-click lang ang **Book via Chat** sa ibabaw!";
            } elseif ($isTagalog) {
                return "Narito po ang aming Operating Sessions at Entrance / Pool Fees sa Hinaguan Nature Park:\n\n"
                    . "• ⏰ **Oras at Sessions (Operating Sessions)**:\n"
                    . "  - **Daytime Session**: {$dayStart} hanggang {$dayEnd} (Gate: {$openTime} – {$closeTime})\n"
                    . "  - **Nighttime Session (Overnight Stays)**: {$nightStart} hanggang {$nightEnd} kinabukasan\n\n"
                    . "• 🎟️ **Entrance Fees**:\n"
                    . "  - **Daytime Entrance**: ₱{$dayAdult} bawat adult | **LIBRE po ang mga batang 12 taong gulang pababa!**\n"
                    . "  - **Nighttime Entrance**: ₱{$nightAdult} bawat adult | **LIBRE po ang mga batang 12 taong gulang pababa!**\n\n"
                    . "• 🏊 **Swimming Pool Access**:\n"
                    . "  - Daytime Pool: ₱{$dayPool} bawat tao\n"
                    . "  - Nighttime Pool: ₱{$nightPool} bawat tao\n"
                    . "  *(Kasama na po ang libreng entrance at pool kapag naka-book sa A-House o Function Hall!)*\n\n"
                    . "Nais niyo po bang magpa-reserve? I-click lamang ang **Book via Chat** button sa itaas!";
            } else {
                return "Here are the Operating Sessions and Entrance / Pool Fees at Hinaguan Nature Park:\n\n"
                    . "• ⏰ **Park Operating Sessions**:\n"
                    . "  - **Daytime Session**: {$dayStart} – {$dayEnd} (Main Gate open: {$openTime} to {$closeTime})\n"
                    . "  - **Nighttime Session (Overnight Stays)**: {$nightStart} – {$nightEnd} next morning\n\n"
                    . "• 🎟️ **Park Entrance Fees**:\n"
                    . "  - **Daytime Entrance**: ₱{$dayAdult} per adult | **FREE for children 12 years old and below!**\n"
                    . "  - **Nighttime Entrance**: ₱{$nightAdult} per adult | **FREE for children 12 years old and below!**\n\n"
                    . "• 🏊 **Swimming Pool Access**:\n"
                    . "  - Daytime Pool: ₱{$dayPool} per person\n"
                    . "  - Nighttime Pool: ₱{$nightPool} per person\n"
                    . "  *(Note: Swimming pool and park entrance are included FREE with A-House and Function Hall bookings!)*\n\n"
                    . "Would you like to check available cottages or reserve a slot? Click **Book via Chat** above!";
            }
        }

        // 14. How to Go / Directions Inquiry
        $isDirectionsInquiry = (bool) preg_match('/(?:how\s+to\s+go|how\s+to\s+get|directions?|paano\s+pumunta|unsaon\s+pag-?adto|unsaon\s+pag-?anhi|location|address|asa\s+dapit|saan\s+banda|saan\s+ang|spring\s*view|jasaan|solana|commute|byahe|inner\s*road|inner\s*way|google\s*map|waze)/i', $msgLower);
        if ($isDirectionsInquiry) {
            if ($isBisaya) {
                return "Unsaon pag-adto sa Hinaguan Nature Park:\n"
                    . "• Lokasyon: Barangay Solana, Jasaan, Misamis Oriental.\n"
                    . "• Landmark sa Highway: Manaog sa Jasaan, dapit sa sikat nga swimming pool resort nga gitawag ug 'Spring View Resort' (human gyud sa taytayan sa Solana).\n"
                    . "• Agianan: Gikan sa highway duol sa Spring View Resort, sudla ang sulod nga agianan (inner road) paingon sa suba ug bukid.\n"
                    . "• Sakyanan: Pwede mosakay ug habal-habal (motorcycle taxi) diretso sa park, o magdala ug kaugalingong sakyanan.\n"
                    . "• Navigation: Pwede kaayo nimo i-check ug sundon sa Google Maps o Waze pinaagi sa pag-search sa 'Hinaguan Nature Park' o 'Spring View Resort'!";
            } elseif ($isTagalog) {
                return "Paano pumunta sa Hinaguan Nature Park:\n"
                    . "• Lokasyon: Barangay Solana, Jasaan, Misamis Oriental.\n"
                    . "• Landmark sa Highway: Bumaba sa Jasaan, sa may tapat ng pampublikong swimming pool resort na tinatawag na 'Spring View Resort' (pagkalampas ng Solana Bridge).\n"
                    . "• Daan: Mula sa highway sa tapat ng Spring View Resort, pumasok sa inner road (panloob na daan) patungo sa ilog.\n"
                    . "• Sasakyan: Maaari kayong sumakay ng habal-habal (motorcycle taxi) papasok sa park o mag-drive ng sariling sasakyan.\n"
                    . "• Navigation: Maaari niyo rin itong i-check at i-navigate gamit ang Google Maps o Waze (i-search lamang ang 'Hinaguan Nature Park' o 'Spring View Resort')!";
            } else {
                return "How to get to Hinaguan Nature Park:\n"
                    . "• Location: Barangay Solana, Jasaan, Misamis Oriental.\n"
                    . "• Landmark & Drop-off: Tell your driver to drop you off in Solana, Jasaan, right by the well-known swimming pool resort called 'Spring View Resort' (just past Solana Bridge).\n"
                    . "• Route: From the highway at Spring View Resort, enter and take the inner road heading inland toward the river.\n"
                    . "• Local Transport: Take a local 'habal-habal' (motorcycle taxi) directly to the park gate, or drive your private vehicle.\n"
                    . "• Google Maps / Waze: You can easily search and navigate on Google Maps or Waze by typing 'Hinaguan Nature Park' or 'Spring View Resort'!";
            }
        }

        // 15. Park Activities Inquiry (from park_activities table)
        $isActivitiesInquiry = (bool) preg_match('/(?:activit|unsa(?:ng)?\s*(?:mabuhat|buhaton)|ano(?:ng)?\s*(?:pwedeng\s*)?gawin|things\s+to\s+do|river\s*swim|pictorial|picture|swimming|nature)/i', $msgLower);
        if ($isActivitiesInquiry) {
            $acts = ParkActivity::all();
            if ($acts->isNotEmpty()) {
                $actList = $acts->map(fn ($a) => "• {$a->activity}: {$a->description}")->implode("\n");
                if ($isBisaya) {
                    return "Mao kini ang mga nindot nga kalihokan (activities) sa Hinaguan Nature Park:\n{$actList}\n\nPwede sab mo mag-relax sa among riverside payags ug mag-swimming sa pool!";
                } elseif ($isTagalog) {
                    return "Narito po ang mga puwedeng gawin (activities) sa Hinaguan Nature Park:\n{$actList}\n\nPuwede rin po kayong mag-relax sa aming riverside payag at mag-swimming sa pool!";
                } else {
                    return "Here are the wonderful activities you can enjoy at Hinaguan Nature Park:\n{$actList}\n\nYou can also relax by the scenic riverbanks or take a swim in our pool!";
                }
            }
        }

        // 16. Reservation Status Lookup (if user provided a reservation number)
        if (preg_match('/(?:res(?:ervation)?|booking|boking)\s*(?:#|no\.?|num(?:ber)?)?\s*(\d+)/i', $msgLower, $m)) {
            $resId = (int) $m[1];
            $res = Reservation::with(['reservationAmenities.amenity'])->find($resId);
            if ($res) {
                $ams = $res->reservationAmenities->map(fn ($ra) => $ra->amenity?->amenities_name ?? 'Amenity')->implode(', ');
                $stay = "{$res->reservation_date} [{$res->start_slot}]";
                return "Reservation #{$res->id} for {$res->booker_name} is currently [{$res->status}]. Stay date: {$stay}. Booked amenities: " . ($ams ?: 'None') . ". Remaining balance: ₱" . number_format($res->remaining_balance, 2) . " ({$res->payment_status}).";
            }
        }

        // 17. Weather inquiry
        if (str_contains($msgLower, 'weather') || str_contains($msgLower, 'panahon') || str_contains($msgLower, 'klima') || str_contains($msgLower, 'ulan') || str_contains($msgLower, 'uwan')) {
            if ($isBisaya) {
                $advice = $isRainy ? "Tungod kay naay uwan, maayo mag-book sa among covered A-Houses o Function Hall para komportable mo." : "Nindot kaayo ang panahon para mag-langoy sa pool o mag-relax sa riverside Payag 2 o 6!";
                return "Ang panahon karon sa Hinaguan kay {$weatherCond} ({$weatherTemp}°C, {$weatherRain}% tsansa sa uwan). {$advice}";
            } elseif ($isTagalog) {
                $advice = $isRainy ? "Dahil may tsansa ng ulan, mainam mag-book sa aming covered A-Houses o Function Hall." : "Napakaganda po ng panahon ngayon para mag-swimming sa pool o mag-relax sa aming riverside Payag!";
                return "Ang lagay ng panahon ngayon sa Hinaguan ay {$weatherCond} ({$weatherTemp}°C, {$weatherRain}% tsansa ng ulan). {$advice}";
            } else {
                $advice = $isRainy ? "Since there is a chance of rain, we recommend our covered A-Houses or Function Hall to stay dry and comfortable." : "It is a wonderful day to enjoy our swimming pool and riverside Payag 2 or 6!";
                return "Today's weather at Hinaguan Nature Park is {$weatherCond} ({$weatherTemp}°C with {$weatherRain}% chance of rain). {$advice}";
            }
        }

        // 18. Location / Vibe inquiry (Riverside, Mountain breeze, Garden shade, Scenic view)
        if (str_contains($msgLower, 'river') || str_contains($msgLower, 'suba') || str_contains($msgLower, 'ilog')) {
            if ($isBisaya) {
                return "Kung gusto kag duol sa suba nga presko ug relaxing, girekomenda namo ang Payag 2 ug Payag 6 (₱300)! Naa kini dapit sa sapa nga gilibutan sa kalasangan.";
            } elseif ($isTagalog) {
                return "Kung nais niyo po ng malapit sa ilog at presko, highly recommended ang Payag 2 at Payag 6 (₱300)! Tamang-tama sa tabi ng tubig at sariwang hangin.";
            } else {
                return "For a refreshing riverside vibe by the running water, we highly recommend Payag 2 or Payag 6 (₱300)! Both are authentic native huts right by the river.";
            }
        }

        if (str_contains($msgLower, 'mountain') || str_contains($msgLower, 'breeze') || str_contains($msgLower, 'hangin') || str_contains($msgLower, 'bukid')) {
            if ($isBisaya) {
                return "Para sa refreshing mountain breeze ug hilom nga lugar, ang Payag 3 (₱300) ang pinakanindot para sa gamay nga grupo o pamilya!";
            } else {
                return "For a refreshing mountain breeze in a peaceful setting, Payag 3 (₱300) is the perfect choice for relaxing and quiet picnics!";
            }
        }

        if (str_contains($msgLower, 'garden') || str_contains($msgLower, 'shade') || str_contains($msgLower, 'landong') || str_contains($msgLower, 'kahoy')) {
            if ($isBisaya) {
                return "Ang Payag 5 (₱300) nahimutang sa ilawom sa mga landong nga kahoy sa tanaman, bugnaw ug presko kaayo puy-an!";
            } else {
                return "Payag 5 (₱300) is nestled in a serene garden haven under lush shade trees, keeping it cool and comfortable all day!";
            }
        }

        // 19. Specific amenity inquiries (Cottage / Payag / A-House / Function Hall)
        if (str_contains($msgLower, 'cottage') || str_contains($msgLower, 'kubo') || str_contains($msgLower, 'shed')) {
            if ($isBisaya) {
                return "Ang among mga Cottage (Cottage 1 to 6) kay ₱200 para sa daytime o nighttime, naay lamesa ug lingkoranan para sa pamilya hangtod 10 ka tawo (lahi ang entrance nga ₱{$dayAdult} ug pool nga ₱{$dayPool}).";
            } else {
                return "Our open-air Cottages (Cottage 1 to 6) are ₱200 for daytime or nighttime use, featuring dining tables and chairs for up to 10 guests. Regular entrance (₱{$dayAdult}/adult) and pool access (₱{$dayPool}/person) apply separately.";
            }
        }

        if (str_contains($msgLower, 'payag') || str_contains($msgLower, 'hut') || str_contains($msgLower, 'bamboo')) {
            if ($isBisaya) {
                return "Ang among mga native Payag (Payag 1 to 6) kay ₱300, ginama sa kawayan nga presko kaayo para sa 1 hangtod 8 ka tawo. Duol sa suba ang Payag 2 ug 6!";
            } else {
                return "Our native bamboo Payags (Payag 1 to 6) are ₱300 for daytime or nighttime use, offering shade and breeze for up to 8 guests. Payag 2 and 6 are riverside!";
            }
        }

        if (str_contains($msgLower, 'a-house') || str_contains($msgLower, 'ahouse') || str_contains($msgLower, 'cabin') || str_contains($msgLower, 'overnight') || str_contains($msgLower, 'room')) {
            if ($isBisaya) {
                return "Ang among A-Houses (A-House 1 to 8) kay ₱300 sa adlaw ug ₱500 sa gabii (1 to 2 ka tawo), naay aircon sa A-House 2 ug 3, ug libre na ang entrance ug pool access!";
            } else {
                return "Our A-Houses (A-House 1 to 8) are ₱300 daytime and ₱500 nighttime (1 to 2 guests). A-House 2 & 3 are air-conditioned, and all A-Houses include free entrance and swimming pool access!";
            }
        }

        if (str_contains($msgLower, 'function hall') || str_contains($msgLower, 'event') || str_contains($msgLower, 'hall') || str_contains($msgLower, 'wedding') || str_contains($msgLower, 'party')) {
            return "Our Function Hall is ₱5,000 for daytime and ₱10,000 for nighttime (accommodating 15 to 50+ guests). It includes free entrance and free pool access for your group!";
        }

        // 20. Intelligent default response
        if ($isBisaya) {
            return "Maayong adlaw! Welcome sa Hinaguan Nature Park sa Jasaan, Misamis Oriental 🌿\n\nMakatabang ko nimo sa pag-inquire o pag-book. Mahimo kang mangutana bahin sa:\n• 🛖 **Amenities & Rates** (Cottages ₱200, Payags ₱300, A-Houses ₱300/₱500)\n• 🎟️ **Entrance Fees & Oras** (₱{$dayAdult} daytime entrance / 8 AM – 5 PM)\n• 📍 **Direksyon sa Park** (Barangay Solana duol sa Spring View Resort)\n• 📝 **Pag-book Online** (o i-click ang **Book via Chat** sa ibabaw)\n\nUnsay imong gustong mahibaloan?";
        } elseif ($isTagalog) {
            return "Magandang araw! Maligayang pagdating sa Hinaguan Nature Park sa Jasaan, Misamis Oriental 🌿\n\nNandito po ako upang tumulong sa inyong pagbisita o pag-book. Maaari kayong magtanong tungkol sa:\n• 🛖 **Amenities & Rates** (Cottages ₱200, Payags ₱300, A-Houses ₱300/₱500)\n• 🎟️ **Entrance Fees & Oras** (₱{$dayAdult} daytime entrance / 8 AM – 5 PM)\n• 📍 **Direksyon papunta** (Barangay Solana katapat ng Spring View Resort)\n• 📝 **Paano mag-book** (o i-click ang **Book via Chat** sa itaas)\n\nAno po ang nais ninyong alamin?";
        } else {
            return "Welcome to **Hinaguan Nature Park** in Jasaan, Misamis Oriental! 🌿\n\nI am **Bren**, your AI Assistant. I can assist you with:\n• 🛖 **Amenities & Rates** (Cottages ₱200, Payags ₱300, A-Houses ₱300/₱500, Function Hall)\n• 🎟️ **Entrance Fees & Hours** (₱{$dayAdult} daytime entrance / 8:00 AM – 5:00 PM)\n• 📍 **Directions & Commute** (Barangay Solana near Spring View Resort)\n• 📝 **Booking Online or via Chat** (Click **Book via Chat** above!)\n\nWhat would you like to know or reserve today?";
        }
    }

    /**
     * Intelligent topic detector for Guest AI assistant across all 12 permitted tables.
     * Supports misspellings, colloquial expressions, Bisaya, Tagalog, and English.
     */
    private function detectGuestTopics(string $message): array
    {
        $msg = ' ' . strtolower($message) . ' ';
        $topics = [
            'is_specific' => false,
            'specific_entity' => false,
            'specific_id' => null,
            'search_terms' => [],
            'booking_guide' => false,
            'directions' => false,
            'amenities' => false,
            'weather' => false,
            'activities' => false,
            'events' => false,
            'rules' => false,
            'feedbacks' => false,
            'reservations' => false,
        ];

        // 1. Specific Reservation / Booking ID (e.g., "res #12", "booking 5", "reservation 104")
        if (preg_match('/(?:res(?:ervation)?|booking|boking|ref(?:erence)?)\s*(?:#|no\.?|num(?:ber)?)?\s*(\d+)/i', $msg, $m)) {
            $topics['specific_id'] = (int) $m[1];
            $topics['specific_entity'] = true;
            $topics['reservations'] = true;
            $topics['is_specific'] = true;
        } elseif (preg_match('/#(\d+)\b/', $msg, $m)) {
            $topics['specific_id'] = (int) $m[1];
            $topics['specific_entity'] = true;
            $topics['reservations'] = true;
            $topics['is_specific'] = true;
        }

        // 2. Search for booker name, email, or phone number
        if (preg_match('/(?:under|name\s*is|para\s*kang|kay|booker|guest)\s+([A-Za-z]{2,}(?:\s+[A-Za-z]{2,})*)/i', $message, $m)) {
            $candidate = trim($m[1]);
            if (!in_array(strtolower($candidate), ['hinaguan', 'nature park', 'spring view', 'jasaan', 'solana', 'cottage', 'payag', 'ahouse', 'pool'])) {
                $topics['search_terms'][] = $candidate;
                $topics['specific_entity'] = true;
                $topics['reservations'] = true;
                $topics['is_specific'] = true;
            }
        }
        if (preg_match('/(09\d{9}|\+639\d{9})/', $message, $m)) {
            $topics['search_terms'][] = $m[1];
            $topics['specific_entity'] = true;
            $topics['reservations'] = true;
            $topics['is_specific'] = true;
        }

        // 3. Online Booking Guide Intent (with typo tolerance & multilingual)
        if (preg_match('/(?:how\s+to\s+book|paano\s+(?:mag-?)?book|unsaon\s+pag-?book|unsaon\s+pag-?reserve|paano\s+mag-?reserve|steps?\s+to\s+book|online\s+booking|book\s+now|downpayment|down\s*payment|no\s*refund|non-?refundable|refund\s*policy|dp\b|unsaon\s+pagpa-?reserve)/i', $msg)) {
            $topics['booking_guide'] = true;
            $topics['is_specific'] = true;
        }

        // 4. Directions / How to Go Intent (Spring View, Solana, Jasaan, inner road, commute, Google Maps)
        if (preg_match('/(?:how\s+to\s+go|how\s+to\s+get|directions?|paano\s+pumunta|unsaon\s+pag-?adto|unsaon\s+pag-?anhi|paano\s+makarating|location|address|asa\s+dapit|saan\s+banda|saan\s+ang|spring\s*view|jasaan|solana|commute|byahe|sakay|inner\s*road|inner\s*way|google\s*map|waze|landmark)/i', $msg)) {
            $topics['directions'] = true;
            $topics['is_specific'] = true;
        }

        // 5. Amenities, Rates & Availability (cottage, payag, a-house, function hall, pool, rates, dates)
        if (preg_match('/(?:amenit|cottage|cotag|kotats|payag|pyag|a-?house|ahouse|function\s*hall|kubo|pool|swim|rate|price|tagpila|magkano|pila|entrance|bayad|presyo)/i', $msg)) {
            $topics['amenities'] = true;
            $topics['is_specific'] = true;
        }
        if (preg_match('/(?:availab|when|date|petsa|kanus-?a|kailan|bakante|vacant|free|open|occup|schedule)/i', $msg)) {
            $topics['availability'] = true;
            $topics['is_specific'] = true;
        }

        // 6. Weather & Climate
        if (preg_match('/(?:weather|panahon|klima|ulan|uwan|rain|init|sunny|temp|forecast|tugnaw|bagyo)/i', $msg)) {
            $topics['weather'] = true;
            $topics['is_specific'] = true;
        }

        // 7. Park Activities (park_activities)
        if (preg_match('/(?:activit|unsa(?:ng)?\s*(?:mabuhat|buhaton)|ano(?:ng)?\s*(?:pwedeng\s*)?gawin|things\s+to\s+do|river\s*swim|pictorial|picture|photo|relax|hike|adventure)/i', $msg)) {
            $topics['activities'] = true;
            $topics['is_specific'] = true;
        }

        // 8. Park Events (park_events)
        if (preg_match('/(?:event|happening|kalingawan|selebrasyon|occasion|fiesta|party|gathering|schedule)/i', $msg)) {
            $topics['events'] = true;
            $topics['is_specific'] = true;
        }

        // 9. Park Rules & Policies (park_rules)
        if (preg_match('/(?:rule|policy|pet|corkage|food|dala\s*pagkaon|pwede\s*ba|bawal|allowed|prohibit|oras|open|close|operating\s*hour)/i', $msg)) {
            $topics['rules'] = true;
            $topics['is_specific'] = true;
        }

        // 10. Reviews & Feedbacks (feedbacks)
        if (preg_match('/(?:feedback|review|rating|star|comment|kasinatian|opinyon|testimoni)/i', $msg)) {
            $topics['feedbacks'] = true;
            $topics['is_specific'] = true;
        }

        // 11. General Reservations / Booking inquiry
        if (preg_match('/(?:reserv|booking|boking|status|check-?in|check\s*my)/i', $msg)) {
            $topics['reservations'] = true;
        }

        // 12. Conversational Booking Intent & Picks Inquiry
        if (preg_match('/(?:i\s+want\s+to\s+book|gusto\s+(?:ko|kami)\s+mag-?book|pwede\s+mag-?book|book\s+(?:a\s+)?(?:cottage|payag|a-?house|room|cabin|function\s*hall|reservation)|magpa-?reserve\s+ko|book\s+via\s+chat|\/book\b)/i', $msg)) {
            $topics['booking_mode'] = true;
            $topics['is_specific'] = true;
        }

        if (preg_match('/(?:show\s+(?:me\s+)?(?:what\s+(?:amenit(?:y|ies)?\s+)?i\s+(?:just\s+)?avail|my\s+(?:pick|picks|selection|draft|booking)|the\s+record)|what\s+did\s+i\s+pick|unsa\s+akong\s+gipili|patingin\s+ng\s+pinili\s*ko|view\s+pick)/i', $msg)) {
            $topics['show_picks'] = true;
            $topics['is_specific'] = true;
        }

        return $topics;
    }

    /**
     * Proactively extract tentative/proposed booking items (amenities, dates, guests)
     * from the assistant's reply so that the frontend's localStorage draft is already primed.
     */
    private function proactivelyExtractProposedBookingDetails(string $reply, ?array &$draft): void
    {
        if (!is_array($draft)) {
            $draft = [];
        }

        $isCollectingGuestInfoOrPayment = !empty($draft['amenities'])
            && !empty($draft['startDate'])
            && !empty($draft['startSlot'])
            && (in_array($draft['step'] ?? '', ['guest_info', 'payment'], true) || !empty($draft['guest']['name']));

        // 1. Proactively extract proposed amenities or amenity replacements (skip while collecting guest info/payment)
        $replyActions = $isCollectingGuestInfoOrPayment
            ? ['removed' => [], 'wanted' => [], 'is_keep_only' => false, 'is_switch' => false]
            : $this->extractAmenityActionsFromMessage($reply);
        if (!empty($replyActions['removed']) && !empty($draft['amenities'])) {
            $removedIds = array_map(fn($m) => (string) $m->id, $replyActions['removed']);
            $draft['amenities'] = array_values(array_filter(
                $draft['amenities'],
                fn($am) => !in_array((string)($am['id'] ?? ''), $removedIds)
            ));
            if (empty($draft['amenities'])) {
                $draft['amenity'] = null;
            } else {
                $draft['amenity'] = $draft['amenities'][0];
            }
        }

        if (!empty($replyActions['wanted'])) {
            $isNight = ($draft['startSlot'] ?? ($draft['tentativeSlot'] ?? 'Daytime')) === 'Nighttime';
            $proposedItems = [];
            foreach ($replyActions['wanted'] as $am) {
                // Function Hall should NEVER be proactively extracted as a proposed/tentative amenity unless explicitly requested or pax >= 15
                if (stripos($am->amenities_name, 'Function Hall') !== false) {
                    continue;
                }
                // Do not proactively extract occupied amenities on draft's schedule!
                if (!empty($draft['startDate']) && !$this->checkAmenityAvailability($am->id, $draft['startDate'], $draft['endDate'] ?? $draft['startDate'], $draft['startSlot'] ?? 'Daytime', $draft['endSlot'] ?? 'Daytime')) {
                    continue;
                }
                $price = $isNight ? (float) ($am->nighttime_price ?? 0) : (float) ($am->daytime_price ?? 0);
                $proposedItems[] = [
                    'id' => (string) $am->id,
                    'name' => $am->amenities_name,
                    'price' => $price,
                    'daytime_price' => (float) ($am->daytime_price ?? 0),
                    'nighttime_price' => (float) ($am->nighttime_price ?? 0),
                    'minimum_capacity' => (int) ($am->minimum_capacity ?? 1),
                    'maximum_capacity' => (int) ($am->maximum_capacity ?? 10),
                ];
            }

            $isCatalogOrRates = (count($replyActions['wanted']) >= 3)
                || (bool) preg_match('/(?:rate|price|table|here are our|rates:)/i', $reply)
                || (bool) preg_match('/(?:already\s+booked|occupied|unavailable)/i', $reply);

            if (!$isCatalogOrRates && ($replyActions['is_keep_only'] || $replyActions['is_switch'] || !empty($replyActions['removed']))) {
                if (!empty($proposedItems)) {
                    $draft['amenities'] = $proposedItems;
                    $draft['amenity'] = $proposedItems[0];
                    $draft['tentativeAmenities'] = null;
                    $draft['tentativeAmenity'] = null;
                    $draft['active'] = true;
                }
            } elseif (!$isCatalogOrRates && empty($draft['amenities']) && !empty($proposedItems)) {
                $draft['tentativeAmenities'] = array_map(fn($a) => $a['name'], $proposedItems);
                $draft['tentativeAmenity'] = implode(', ', $draft['tentativeAmenities']);
                $draft['active'] = true;
            }
        }

        // 2. Proactively extract proposed dates if none locked in yet
        if (empty($draft['startDate'])) {
            $now = now();
            $todayStr = $now->toDateString();
            $startDate = null;
            $endDate = null;

            if (preg_match('/arriving\s+today/i', $reply) || preg_match('/\btoday,\s*[A-Za-z]+\s+\d+/i', $reply)) {
                $startDate = $todayStr;
            } elseif (preg_match('/arriving\s+tomorrow/i', $reply)) {
                $startDate = $now->copy()->addDay()->toDateString();
            }

            if (preg_match('/checking\s+out\s+tomorrow/i', $reply)) {
                $endDate = $now->copy()->addDay()->toDateString();
            }

            $monthPattern = 'jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:t|tember)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?';
            if (preg_match('/\b(' . $monthPattern . ')\.?\s*(\d{1,2})(?:st|nd|rd|th)?(?:\s*,\s*(\d{4}))?\s*(?:to|until|-|–|hangtod|hanggang)\s*(?:(' . $monthPattern . ')\.?\s*)?(\d{1,2})(?:st|nd|rd|th)?(?:\s*,\s*(\d{4}))?\b/i', $reply, $rangeMatch)) {
                try {
                    $yr1 = !empty($rangeMatch[3]) ? (int) $rangeMatch[3] : (!empty($rangeMatch[6]) ? (int) $rangeMatch[6] : $now->year);
                    $m2 = !empty($rangeMatch[4]) ? $rangeMatch[4] : $rangeMatch[1];
                    $yr2 = !empty($rangeMatch[6]) ? (int) $rangeMatch[6] : $yr1;
                    $p1 = Carbon::parse("{$rangeMatch[1]} {$rangeMatch[2]} {$yr1}");
                    $p2 = Carbon::parse("{$m2} {$rangeMatch[5]} {$yr2}");
                    if ($p1->isValid() && $p2->isValid()) {
                        if ($p2->lt($p1) && empty($rangeMatch[6])) {
                            $p2->addYear();
                        }
                        $startDate = $startDate ?: $p1->toDateString();
                        $endDate = $endDate ?: $p2->toDateString();
                    }
                } catch (\Exception $e) {}
            } elseif (preg_match_all('/\b(' . $monthPattern . ')\s+(\d{1,2})(?:st|nd|rd|th)?(?:,?\s*(\d{4}))?\b/i', $reply, $allDateMatches, PREG_SET_ORDER)) {
                $parsedDates = [];
                foreach ($allDateMatches as $dm) {
                    try {
                        $yr = !empty($dm[3]) ? (int)$dm[3] : $now->year;
                        $p = Carbon::parse("{$dm[1]} {$dm[2]} {$yr}");
                        if ($p->isValid()) {
                            $parsedDates[] = $p->toDateString();
                        }
                    } catch (\Exception $e) {}
                }
                if (!empty($parsedDates)) {
                    $startDate = $startDate ?: $parsedDates[0];
                    if (count($parsedDates) > 1) {
                        $endDate = $parsedDates[1];
                    }
                }
            }

            if ($startDate && $startDate >= $todayStr) {
                if (empty($draft['tentativeDate'])) {
                    $draft['tentativeDate'] = $startDate;
                    $draft['tentativeEndDate'] = $endDate ?: $startDate;
                }

                $hasPreExistingNightSlot = ($draft['tentativeSlot'] ?? ($draft['startSlot'] ?? '')) === 'Nighttime';
                $isOfferingOptions = (bool) preg_match('/(?:prefer|choose|pili|gusto|option).*?(?:day.*night|night.*day|24-?hour)/i', $reply)
                    || (preg_match('/day\s*tour/i', $reply) && preg_match('/night\s*tour/i', $reply));

                if (!$hasPreExistingNightSlot && !$isOfferingOptions) {
                    if (preg_match('/24-?hour|24\s*hours|24\s*oras/i', $reply)) {
                        $draft['tentativeSlot'] = 'Daytime';
                        $draft['tentativeEndSlot'] = 'Daytime';
                        $draft['tentativeStayType'] = '24_hours';
                    } elseif (preg_match('/\b(?:night|nighttime|overnight|gabii|gabi)\b/i', $reply)) {
                        $draft['tentativeSlot'] = 'Nighttime';
                        $draft['tentativeEndSlot'] = 'Nighttime';
                        $draft['tentativeStayType'] = 'night';
                    }
                }
                $draft['active'] = true;
            }
        }

        // 3. Proactively extract proposed guest headcount ONLY from explicit booking summary lines (never amenity descriptions like "pool access for 2 guests")
        if (empty($draft['guest']['guests_count'])) {
            if (preg_match('/(?:Number of Guests|Gidaghanon sa Bisita|Bilang ng Bisita)\s*:\s*\*{0,2}(\d{1,3})\s*(?:pax|guests?)\*{0,2}/i', $reply, $gMatch)) {
                $count = (int) $gMatch[1];
                if ($count >= 1 && $count <= 200) {
                    $draft['tentativeGuests'] = $count;
                    $draft['active'] = true;
                }
            }
        }
    }

    /**
     * Inspect recent assistant messages in history to restore proposed amenities, dates, and headcounts
     * when the user affirms or instructs to set up the booking.
     */
    private function enrichFromConversationHistory(array $history, array &$draft, string $userMessage): void
    {
        if (empty($history)) {
            return;
        }

        $now = now();
        $todayStr = $now->toDateString();

        // Collect recent assistant messages in reverse chronological order (stop at any completed booking marker)
        $assistantMessages = [];
        foreach (array_reverse($history) as $turn) {
            $role = $turn['role'] ?? '';
            $content = $turn['content'] ?? ($turn['text'] ?? '');
            if ($role === 'assistant' && !empty($content)) {
                if (stripos($content, 'PAYMENT SUCCESSFUL!') !== false || stripos($content, '50% downpayment has been confirmed') !== false) {
                    break;
                }
                $assistantMessages[] = $content;
                if (count($assistantMessages) >= 4) {
                    break;
                }
            }
        }

        $isCollectingGuestInfoOrPayment = !empty($draft['amenities'])
            && !empty($draft['startDate'])
            && (in_array($draft['step'] ?? '', ['guest_info', 'payment'], true) || !empty($draft['guest']['name']));

        foreach ($assistantMessages as $asstText) {
            // A. Amenities: sync proposed, switched, or removed amenities from assistant confirmation
            if (!$isCollectingGuestInfoOrPayment) {
                $replyActions = $this->extractAmenityActionsFromMessage($asstText);
                if (!empty($replyActions['removed']) && !empty($draft['amenities'])) {
                    $removedIds = array_map(fn($m) => (string) $m->id, $replyActions['removed']);
                    $draft['amenities'] = array_values(array_filter(
                        $draft['amenities'],
                        fn($am) => !in_array((string)($am['id'] ?? ''), $removedIds)
                    ));
                }

                if ($replyActions['is_keep_only'] || $replyActions['is_switch'] || (!empty($replyActions['removed']) && !empty($replyActions['wanted']))) {
                    if (!empty($replyActions['wanted'])) {
                        $isNight = ($draft['startSlot'] ?? ($draft['tentativeSlot'] ?? 'Daytime')) === 'Nighttime';
                        $amenityItems = [];
                        foreach ($replyActions['wanted'] as $am) {
                            $price = $isNight ? (float) ($am->nighttime_price ?? 0) : (float) ($am->daytime_price ?? 0);
                            $amenityItems[] = [
                                'id' => (string) $am->id,
                                'name' => $am->amenities_name,
                                'price' => $price,
                                'daytime_price' => (float) ($am->daytime_price ?? 0),
                                'nighttime_price' => (float) ($am->nighttime_price ?? 0),
                                'minimum_capacity' => (int) ($am->minimum_capacity ?? 1),
                                'maximum_capacity' => (int) ($am->maximum_capacity ?? 10),
                            ];
                        }
                        if (!empty($amenityItems)) {
                            $draft['active'] = true;
                            $draft['amenities'] = $amenityItems;
                            $draft['amenity'] = $amenityItems[0];
                            $draft['tentativeAmenity'] = null;
                            $draft['tentativeAmenities'] = null;
                        }
                    }
                }
            }

            // B. Dates: if startDate not yet locked in draft
            if (empty($draft['startDate'])) {
                $foundStartDate = null;
                $foundEndDate = null;
                $is24Hours = (bool) preg_match('/24-?hour|24\s*hours|24\s*oras/i', $asstText);
                $isNightOrOvernight = (bool) preg_match('/\b(?:night|nighttime|overnight|gabii|gabi)\b/i', $asstText);

                if (preg_match('/arriving\s+today/i', $asstText) || preg_match('/\btoday,\s*[A-Za-z]+\s+\d+/i', $asstText)) {
                    $foundStartDate = $todayStr;
                } elseif (preg_match('/arriving\s+tomorrow/i', $asstText)) {
                    $foundStartDate = $now->copy()->addDay()->toDateString();
                }

                if (preg_match('/checking\s+out\s+tomorrow/i', $asstText)) {
                    $foundEndDate = $now->copy()->addDay()->toDateString();
                }

                $monthPattern = 'jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:t|tember)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?';
                if (preg_match_all('/\b(' . $monthPattern . ')\s+(\d{1,2})(?:st|nd|rd|th)?(?:,?\s*(\d{4}))?\b/i', $asstText, $dMatches, PREG_SET_ORDER)) {
                    $parsedDates = [];
                    foreach ($dMatches as $dm) {
                        try {
                            $yr = !empty($dm[3]) ? (int)$dm[3] : $now->year;
                            $p = Carbon::parse("{$dm[1]} {$dm[2]} {$yr}");
                            if ($p->isValid()) {
                                $parsedDates[] = $p->toDateString();
                            }
                        } catch (\Exception $e) {}
                    }
                    if (!empty($parsedDates)) {
                        $foundStartDate = $foundStartDate ?: $parsedDates[0];
                        if (count($parsedDates) > 1) {
                            $foundEndDate = $parsedDates[1];
                        }
                    }
                }

                if ($foundStartDate && $foundStartDate >= $todayStr) {
                    $draft['active'] = true;
                    $draft['startDate'] = $foundStartDate;
                    $draft['endDate'] = $foundEndDate ?: $foundStartDate;
                    if ($is24Hours) {
                        $draft['startSlot'] = 'Daytime';
                        $draft['endSlot'] = 'Daytime';
                        $draft['stayType'] = '24_hours';
                    } elseif ($isNightOrOvernight) {
                        $draft['startSlot'] = 'Nighttime';
                        $draft['endSlot'] = 'Nighttime';
                        $draft['stayType'] = 'night';
                    } elseif (preg_match('/\b(?:day\s*tour|daytime|day\s*stay)\b/i', $asstText) && !preg_match('/day\s*tour.*night\s*tour|night\s*tour.*day\s*tour/i', $asstText)) {
                        $draft['startSlot'] = 'Daytime';
                        $draft['endSlot'] = 'Daytime';
                    } else {
                        $draft['startSlot'] = $draft['startSlot'] ?? null;
                        $draft['endSlot'] = $draft['endSlot'] ?? null;
                    }
                    $draft['slot'] = $draft['startSlot'];
                    $draft['tentativeDate'] = null;
                    $draft['tentativeSlot'] = null;
                    $draft['tentativeEndDate'] = null;
                    $draft['tentativeEndSlot'] = null;
                    $draft['tentativeStayType'] = null;
                }
            }

            // C. Guests count: if guests_count not yet locked in draft
            // Strictly match only explicit guest-headcount summary lines (never amenity descriptions like "pool access for 2 guests")
            if (empty($draft['guest']['guests_count'])) {
                if (preg_match('/(?:Number of Guests|Gidaghanon sa Bisita|Bilang ng Bisita)\s*:\s*\*{0,2}(\d{1,3})\s*(?:pax|guests?)\*{0,2}|recorded your booking details\s*\((\d{1,3})\s*guests?/i', $asstText, $gx)) {
                    $gCount = (int) (!empty($gx[1]) ? $gx[1] : $gx[2]);
                    if ($gCount >= 1 && $gCount <= 200) {
                        $draft['guest']['guests_count'] = $gCount;
                        $draft['tentativeGuests'] = null;
                        $draft['active'] = true;
                    }
                }
            }

            // If we've successfully recovered amenities and dates, stop scanning earlier messages
            if (!empty($draft['amenities']) && !empty($draft['startDate'])) {
                break;
            }
        }
    }

    /**
     * Helper to resolve a single amenity from a string snippet (e.g. "payag6", "cottage 1", "function hall").
     */
    /**
     * Detect if a user mentioned a multi-unit amenity category (e.g. "ahouse", "cottage", "payag")
     * WITHOUT specifying a unit number (1, 2, 3, etc.) or quantity.
     */
    private function detectUnspecificAmenityCategory(string $message): ?array
    {
        $msg = mb_strtolower(trim($message));
        if ($msg === '') {
            return null;
        }

        // Skip if user already specified a unit number (e.g. "ahouse 2", "cottage 1", "payag 3")
        if (preg_match('/\b(?:Payags?|A-?Houses?|Cottages?)\s*\d+\b/i', $message)) {
            return null;
        }
        // Skip if user is asking to view all amenities / rates list
        if (preg_match('/\b(?:show\s+(?:me\s+)?all|all\s+amenities|view\s+available|list\s+all|pakita|rates?\s+table)\b/i', $msg)) {
            return null;
        }
        // Skip if user gave a specific quantity phrase like "2 cottages" or "two a-houses"
        if (preg_match('/\b(?:two|three|four|five|six|\d+)\s+(?:cottages?|payags?|a-?houses?)\b/i', $msg)) {
            return null;
        }

        if (preg_match('/\b(?:air-?con(?:ditioned)?)\s*(?:a-?houses?|ahouses?|rooms?|units?)?\b/i', $msg) && !preg_match('/\b(?:cottage|payag|function\s*hall)\b/i', $msg)) {
            return ['prefix' => 'A-House', 'label' => 'Air-conditioned A-House', 'aircon_only' => true];
        }
        if (preg_match('/\b(?:regular|standard|non-?aircon)\s*(?:a-?houses?|ahouses?)\b/i', $msg)) {
            return ['prefix' => 'A-House', 'label' => 'Regular A-House', 'regular_only' => true];
        }
        if (preg_match('/\b(?:a-?houses?|ahouses?)\b/i', $msg)) {
            return ['prefix' => 'A-House', 'label' => 'A-House'];
        }
        if (preg_match('/\bcottages?\b/i', $msg)) {
            return ['prefix' => 'Cottage', 'label' => 'Cottage'];
        }
        if (preg_match('/\bpayags?\b/i', $msg)) {
            return ['prefix' => 'Payag', 'label' => 'Payag'];
        }

        return null;
    }

    /**
     * Summarize combined maximum capacity across selected amenities (e.g., "2 + 4 = 6 pax").
     */
    private function buildCapacitySummary(array $amenities): array
    {
        $caps = [];
        $hasAHouse = false;
        foreach ($amenities as $a) {
            $cap = (int) ($a['maximum_capacity'] ?? 0);
            if ($cap <= 0 && !empty($a['id'])) {
                $dbAm = Amenity::find($a['id']);
                $cap = (int) ($dbAm?->maximum_capacity ?? 0);
            }
            $caps[] = max(1, $cap ?: 10);
            $name = (string) ($a['name'] ?? $a['amenities_name'] ?? '');
            if (stripos($name, 'a-house') !== false || stripos($name, 'ahouse') !== false) {
                $hasAHouse = true;
            }
        }

        $maxCap = array_sum($caps) ?: 10;
        $breakdown = count($caps) > 1
            ? implode(' + ', $caps) . " = {$maxCap} pax"
            : "{$maxCap} pax";

        return [
            'caps' => $caps,
            'maxCap' => $maxCap,
            'breakdown' => $breakdown,
            'hasAHouse' => $hasAHouse,
        ];
    }

    private function findSingleAmenityFromSnippet(string $snippet): ?Amenity
    {
        if (preg_match('/\b(Payags?|A-?Houses?|Cottages?)\s*(\d+)\b/i', $snippet, $m)) {
            $category = strtolower($m[1]);
            $num = $m[2];
            $categoryName = match (true) {
                str_contains($category, 'house') => 'A-House',
                str_contains($category, 'payag') => 'Payag',
                str_contains($category, 'cottage') => 'Cottage',
                default => ucfirst($category),
            };
            $standardName = "{$categoryName} {$num}";
            return Amenity::with('benefits')->where('status', true)
                ->where('amenities_name', 'LIKE', "%{$standardName}%")
                ->first();
        }
        if (preg_match('/Function\s*Hall/i', $snippet)) {
            return Amenity::with('benefits')->where('status', true)
                ->where('amenities_name', 'LIKE', '%Function Hall%')
                ->first();
        }
        return null;
    }

    /**
     * Check if a specific amenity is available on a specific date range and slot timeline.
     * Compatible with both checkAmenityAvailability($id, $date, $slot) and multi-day calls.
     */
    private function checkAmenityAvailability(
        int|string $amenityId,
        string $startDate,
        ?string $endDateOrSlot = null,
        string $startSlot = 'Daytime',
        string $endSlot = 'Daytime',
        ?int $excludeReservationId = null
    ): bool {
        if ($endDateOrSlot !== null && in_array(strtolower($endDateOrSlot), ['daytime', 'nighttime', 'day', 'night'], true)) {
            $slot = in_array(strtolower($endDateOrSlot), ['night', 'nighttime'], true) ? 'Nighttime' : 'Daytime';
            $endDate = $startDate;
            $startSlot = $slot;
            $endSlot = $slot;
        } else {
            $endDate = $endDateOrSlot ?: $startDate;
            $startSlot = in_array(strtolower($startSlot), ['night', 'nighttime'], true) ? 'Nighttime' : 'Daytime';
            $endSlot = in_array(strtolower($endSlot), ['night', 'nighttime'], true) ? 'Nighttime' : 'Daytime';
        }

        $requestedTimeline = $this->buildSlotTimeline($startDate, $endDate, $startSlot, $endSlot);
        if (empty($requestedTimeline)) {
            return true;
        }

        $dates = array_unique(array_column($requestedTimeline, 0));
        $minDate = min($dates);
        $maxDate = max($dates);

        $activeReservations = ReservationAmenity::query()
            ->where('amenity_id', $amenityId)
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhere('status', '!=', 'Completed');
            })
            ->whereHas('reservation', function ($rq) use ($excludeReservationId) {
                $rq->whereNotIn('status', ['Cancelled', 'Checked Out', 'No Show', 'cancelled', 'checked out', 'checked_out', 'checked-out', 'no show', 'no_show', 'noshow'])
                   ->when($excludeReservationId !== null, fn ($q) => $q->whereKeyNot($excludeReservationId));
            })
            ->where(function ($q) use ($minDate, $maxDate) {
                $q->where(function ($aq) use ($minDate, $maxDate) {
                    $aq->whereNotNull('start_date')
                       ->whereDate('start_date', '<=', $maxDate)
                       ->where(function ($sub) use ($minDate) {
                           $sub->whereDate('end_date', '>=', $minDate)
                               ->orWhere(function ($sub2) use ($minDate) {
                                   $sub2->whereNull('end_date')
                                        ->whereDate('start_date', '>=', Carbon::parse($minDate)->subDays(2)->toDateString());
                               });
                       });
                })
                ->orWhereHas('reservation', function ($rq) use ($minDate, $maxDate) {
                    $rq->whereDate('reservation_date', '<=', $maxDate)
                       ->where(function ($sub) use ($minDate) {
                           $sub->whereDate('end_date', '>=', $minDate)
                               ->orWhere(function ($sub2) use ($minDate) {
                                   $sub2->whereNull('end_date')
                                        ->whereDate('reservation_date', '>=', Carbon::parse($minDate)->subDays(2)->toDateString());
                               });
                       });
                })
                ->orWhereHas('reservation', function ($rq) {
                    $rq->whereIn('status', ['Checked In', 'checked in', 'checked_in', 'Checked-In', 'checked-in', 'Active', 'active']);
                });
            })
            ->with('reservation')
            ->get();

        $reqMap = [];
        foreach ($requestedTimeline as [$d, $s]) {
            $reqMap["{$d}_{$s}"] = true;
        }

        foreach ($activeReservations as $ra) {
            $res = $ra->reservation;
            if (!$res) continue;

            $resStatus = strtolower(trim((string) $res->status));
            if (in_array($resStatus, ['cancelled', 'checked out', 'checkedout', 'checked-out', 'no show', 'noshow', 'no_show'], true)) {
                continue;
            }

            if ($excludeReservationId !== null && (int) $res->id === (int) $excludeReservationId) {
                continue;
            }

            $existingTimeline = $this->getReservationAmenityTimeline($ra, $res);
            $isCheckedIn = in_array($resStatus, ['checked in', 'checked-in', 'checked_in', 'active'], true);

            foreach ($existingTimeline as [$d, $s]) {
                if (isset($reqMap["{$d}_{$s}"])) {
                    return false;
                }
            }

            if (empty($existingTimeline) && $isCheckedIn) {
                $todayStr = now()->toDateString();
                $settings = ParkSetting::first();
                $daytimeEnd = $settings->daytime_end ?? '18:00';
                $currentTime = now()->format('H:i');
                $currentSlot = ($currentTime < $daytimeEnd) ? 'Daytime' : 'Nighttime';
                if (isset($reqMap["{$todayStr}_{$currentSlot}"])) {
                    return false;
                }
            }
        }

        return true;
    }

    private function formatModelDate($model, string $column): ?string
    {
        if (!$model) return null;
        $raw = is_object($model) ? ($model->getRawOriginal($column) ?? $model->{$column}) : ($model[$column] ?? null);
        if (!$raw) return null;
        if ($raw instanceof \DateTimeInterface) return $raw->format('Y-m-d');
        $clean = trim((string) $raw);
        if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $clean, $m)) return $m[1];
        try { return Carbon::parse($clean)->toDateString(); } catch (\Exception $e) { return null; }
    }

    /**
     * Build a dynamic Markdown table of all active amenity categories and their rates from the database.
     */
    private function buildDynamicAmenityCategoryRatesTable(string $mode = 'day', string $colTitle = 'Rate'): string
    {
        $amenities = Amenity::with('benefits')->where('status', true)->orderBy('amenities_name')->get();
        $groups = [];

        foreach ($amenities as $am) {
            $name = trim((string) $am->amenities_name);
            $lower = strtolower($name);
            $isAircon = (bool) ($am->benefits?->is_aircon ?? false);

            if (str_contains($lower, 'a-house') || str_contains($lower, 'ahouse') || str_contains($lower, 'a house')) {
                $cat = $isAircon ? 'Aircon A-House' : 'Regular A-House';
            } elseif (str_contains($lower, 'cottage')) {
                $cat = 'Cottage';
            } elseif (str_contains($lower, 'payag')) {
                $cat = 'Payag';
            } elseif (str_contains($lower, 'hall') || str_contains($lower, 'function')) {
                $cat = 'Function Hall';
            } else {
                $derived = trim((string) preg_replace('/\s*(?:#|unit\s*|no\.?\s*)?\d+\s*$/i', '', $name));
                $cat = $derived !== '' ? $derived : $name;
            }

            if (!isset($groups[$cat])) {
                $groups[$cat] = [
                    'count' => 0,
                    'day' => (float) ($am->daytime_price ?? 0),
                    'night' => (float) ($am->nighttime_price ?? 0),
                ];
            }
            $groups[$cat]['count']++;
        }

        $standardOrder = ['Regular A-House', 'Aircon A-House', 'Cottage', 'Payag', 'Function Hall'];
        $orderedKeys = array_values(array_unique(array_merge(
            array_filter($standardOrder, fn($k) => isset($groups[$k])),
            array_diff(array_keys($groups), $standardOrder)
        )));

        if ($mode === 'both') {
            $table = "| Amenity | Day Rate | Night Rate |\n| :--- | :--- | :--- |\n";
            foreach ($orderedKeys as $cat) {
                $g = $groups[$cat];
                $unitLabel = str_contains($cat, 'A-House')
                    ? ($g['count'] === 1 ? '1 room' : "{$g['count']} rooms")
                    : ($g['count'] === 1 ? '1 unit' : "{$g['count']} units");
                $dayStr = '₱' . number_format($g['day'], 0);
                $nightStr = '₱' . number_format($g['night'], 0);
                $table .= "| {$cat} ({$unitLabel}) | {$dayStr} | {$nightStr} |\n";
            }
            return rtrim($table);
        }

        $table = "| Amenity | {$colTitle} |\n| :--- | :--- |\n";
        foreach ($orderedKeys as $cat) {
            $g = $groups[$cat];
            $unitLabel = str_contains($cat, 'A-House')
                ? ($g['count'] === 1 ? '1 room' : "{$g['count']} rooms")
                : ($g['count'] === 1 ? '1 unit' : "{$g['count']} units");
            $val = match ($mode) {
                'wholeday' => $g['day'] + $g['night'],
                'night' => $g['night'],
                default => $g['day'],
            };
            $priceStr = '₱' . number_format($val, 0);
            $table .= "| {$cat} ({$unitLabel}) | {$priceStr} |\n";
        }
        return rtrim($table);
    }

    private function formatScheduleWindow(string $startDate, ?string $endDate, ?string $startSlot, ?string $endSlot): array
    {
        $end = $endDate ?: $startDate;
        $isMultiDay = $end !== $startDate;
        $sStart = Carbon::parse($startDate)->format('M j, Y');
        $inTime = $startSlot === 'Nighttime' ? '6:00 PM (Nighttime)' : '8:00 AM (Daytime)';
        $checkInLabel = $startSlot ? "{$sStart} · {$inTime}" : $sStart;

        if (!$endSlot) {
            return [
                'is_multi_day' => $isMultiDay,
                'check_in_label' => $checkInLabel,
                'check_out_label' => Carbon::parse($end)->format('M j, Y') . ' (Check-out session pending)',
            ];
        }

        if ($endSlot === 'Nighttime') {
            $outDate = Carbon::parse($end)->addDay()->format('M j, Y');
            $checkOutLabel = "{$outDate} · 8:00 AM (Next Morning after Overnight)";
        } else {
            $outDate = Carbon::parse($end)->format('M j, Y');
            $checkOutLabel = "{$outDate} · 5:00 PM (Daytime)";
        }

        return [
            'is_multi_day' => $isMultiDay,
            'check_in_label' => $checkInLabel,
            'check_out_label' => $checkOutLabel,
        ];
    }

    private function computeAmenityRangePrice(
        Amenity $am,
        string $startDate,
        ?string $endDate = null,
        string $startSlot = 'Daytime',
        string $endSlot = 'Daytime'
    ): float {
        $timeline = $this->buildSlotTimeline($startDate, $endDate ?: $startDate, $startSlot ?: 'Daytime', $endSlot ?: ($startSlot ?: 'Daytime'));
        if (empty($timeline)) {
            return (float) ($am->daytime_price ?? 0);
        }
        $dayCount = 0;
        $nightCount = 0;
        foreach ($timeline as [, $slot]) {
            if ($slot === 'Nighttime') {
                $nightCount++;
            } else {
                $dayCount++;
            }
        }
        $total = ($dayCount * (float) ($am->daytime_price ?? 0)) + ($nightCount * (float) ($am->nighttime_price ?? 0));
        return $total > 0 ? $total : (float) ($am->daytime_price ?? 0);
    }

    private function extractDateRangeFromMessage(string $userMessage, Carbon $now): array
    {
        $msgLower = strtolower($userMessage);
        $monthPattern = 'jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?';
        $todayStr = $now->toDateString();

        $startDate = null;
        $endDate = null;
        $isPastDate = false;
        $pastDateDetails = null;

        $checkPast = function (Carbon $parsed, ?int $explicitYear) use ($now, $todayStr, &$isPastDate, &$pastDateDetails): ?string {
            $candidate = $parsed->toDateString();
            if ($candidate < $todayStr) {
                $isPastDate = true;
                if ($explicitYear !== null && $explicitYear < $now->year) {
                    $pastDateDetails = [
                        'expiredPast' => true,
                        'pastDate' => $candidate,
                    ];
                } else {
                    $nextYearParsed = $parsed->copy()->addYear();
                    $pastDateDetails = [
                        'expiredPast' => false,
                        'pastDate' => $candidate,
                        'nextYearDate' => $nextYearParsed->toDateString(),
                        'monthDay' => $parsed->format('F j'),
                        'currentYear' => $now->year,
                        'nextYear' => $now->year + 1,
                    ];
                }
                return null;
            }
            return $candidate;
        };

        // 1. ISO date range: "2026-12-05 to 2026-12-07" or "2026-12-05 - 2026-12-07"
        if (preg_match('/\b(\d{4})-(\d{1,2})-(\d{1,2})\s*(?:to|until|-|–|hangtod|hanggang)\s*(\d{4})-(\d{1,2})-(\d{1,2})\b/i', $userMessage, $m)) {
            $d1 = sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
            $d2 = sprintf('%04d-%02d-%02d', $m[4], $m[5], $m[6]);
            if ($d1 < $todayStr) {
                $isPastDate = true;
                $pastDateDetails = ['expiredPast' => true, 'pastDate' => $d1];
            } else {
                $startDate = $d1;
                $endDate = $d2 >= $d1 ? $d2 : $d1;
            }
        }
        // 2. Month-first range: "Dec 5 to 7", "Dec 17 morning to Dec 20", "Dec 5 - Dec 7", "Dec 5, 2026 to Dec 7, 2026", "Dec 28 to Jan 2"
        elseif (preg_match('/\b(' . $monthPattern . ')\.?\s*(\d{1,2})(?:st|nd|rd|th)?(?:\s*,\s*(\d{4}))?(?:\s+(?:morning|afternoon|evening|night(?:time)?|day(?:time)?|overnight|check[\s-]*in|at|\d{1,2}(?::\d{2})?\s*(?:am|pm)))*\s*(?:to|until|through|-|–|hangtod|hanggang)\s*(?:(' . $monthPattern . ')\.?\s*)?(\d{1,2})(?:st|nd|rd|th)?(?:\s*,\s*(\d{4}))?\b/i', $userMessage, $m)) {
            try {
                $explicitY1 = !empty($m[3]) ? (int) $m[3] : null;
                $explicitY2 = !empty($m[6]) ? (int) $m[6] : null;
                $yr1 = $explicitY1 ?: ($explicitY2 ?: $now->year);
                $m2 = !empty($m[4]) ? $m[4] : $m[1];
                $yr2 = $explicitY2 ?: $yr1;

                $p1 = Carbon::parse("{$m[1]} {$m[2]} {$yr1}");
                $p2 = Carbon::parse("{$m2} {$m[5]} {$yr2}");
                if ($p1->isValid() && $p2->isValid()) {
                    if ($p2->lt($p1) && $explicitY2 === null) {
                        $p2->addYear();
                    }
                    $validStart = $checkPast($p1, $explicitY1);
                    if ($validStart) {
                        $startDate = $validStart;
                        $endDate = $p2->gte($p1) ? $p2->toDateString() : $validStart;
                    }
                }
            } catch (\Exception $e) {}
        }
        // 3. Day-first range: "5 to 7 Dec", "5-7 December 2026"
        elseif (preg_match('/\b(\d{1,2})(?:st|nd|rd|th)?\s*(?:to|until|-|–|hangtod|hanggang)\s*(\d{1,2})(?:st|nd|rd|th)?\s+(?:of\s+)?(' . $monthPattern . ')\.?(?:\s*,?\s*(\d{4}))?\b/i', $userMessage, $m)) {
            try {
                $explicitY = !empty($m[4]) ? (int) $m[4] : null;
                $yr = $explicitY ?: $now->year;
                $p1 = Carbon::parse("{$m[3]} {$m[1]} {$yr}");
                $p2 = Carbon::parse("{$m[3]} {$m[2]} {$yr}");
                if ($p1->isValid() && $p2->isValid()) {
                    $validStart = $checkPast($p1, $explicitY);
                    if ($validStart) {
                        $startDate = $validStart;
                        $endDate = $p2->gte($p1) ? $p2->toDateString() : $validStart;
                    }
                }
            } catch (\Exception $e) {}
        }
        // 4. Relative single dates
        elseif (preg_match('/\b(?:tomorrow|ugma|bukas)\b/i', $msgLower)) {
            $startDate = $now->copy()->addDay()->toDateString();
            $endDate = $startDate;
        } elseif (preg_match('/\b(?:today|tonight|karon|ron|dha\s+ron|diha\s+ron|ngayong\s+araw|karong\s+adlawa|karong\s+gabii|unyang\s+gabii)\b/i', $msgLower)) {
            $startDate = $todayStr;
            $endDate = $startDate;
        } elseif (preg_match('/\byesterday\b/i', $msgLower)) {
            $isPastDate = true;
            $pastDateDetails = [
                'expiredPast' => true,
                'pastDate' => $now->copy()->subDay()->toDateString(),
            ];
        }
        // 5. Single Month-Day or Day-Month
        elseif (preg_match('/\b(' . $monthPattern . ')\.?\s*(\d{1,2})(?:st|nd|rd|th)?(?:,?\s*(\d{4}))?\b/i', $userMessage, $dMatches)
            || preg_match('/\b(\d{1,2})(?:st|nd|rd|th)?\s+(?:of\s+)?(' . $monthPattern . ')\.?(?:,?\s*(\d{4}))?\b/i', $userMessage, $dMatchesDayFirst)) {
            try {
                if (!empty($dMatches)) {
                    $monthStr = $dMatches[1];
                    $dayStr = $dMatches[2];
                    $explicitYear = !empty($dMatches[3]) ? (int) $dMatches[3] : null;
                } else {
                    $monthStr = $dMatchesDayFirst[2];
                    $dayStr = $dMatchesDayFirst[1];
                    $explicitYear = !empty($dMatchesDayFirst[3]) ? (int) $dMatchesDayFirst[3] : null;
                }
                $yearStr = $explicitYear ?: $now->year;
                $parsed = Carbon::parse("{$monthStr} {$dayStr} {$yearStr}");
                if ($parsed->isValid()) {
                    $validStart = $checkPast($parsed, $explicitYear);
                    if ($validStart) {
                        $startDate = $validStart;
                        $endDate = $validStart;
                    }
                }
            } catch (\Exception $e) {}
        }
        // 6. Single ISO date
        elseif (preg_match('/\b(\d{4})-(\d{1,2})-(\d{1,2})\b/', $userMessage, $dMatches)) {
            $candidateDate = sprintf('%04d-%02d-%02d', $dMatches[1], $dMatches[2], $dMatches[3]);
            if ($candidateDate < $todayStr) {
                $isPastDate = true;
                $pastDateDetails = ['expiredPast' => true, 'pastDate' => $candidateDate];
            } else {
                $startDate = $candidateDate;
                $endDate = $candidateDate;
            }
        }

        // 7. Duration modifier with startDate: e.g. "Dec 5 for 3 days" or "Dec 5 for 2 nights"
        if ($startDate && $endDate === $startDate) {
            if (preg_match('/\bfor\s+(\d+)\s+days?\b/i', $msgLower, $durM) && (int) $durM[1] > 1) {
                $endDate = Carbon::parse($startDate)->addDays(((int) $durM[1]) - 1)->toDateString();
            } elseif (preg_match('/\bfor\s+(\d+)\s+nights?\b/i', $msgLower, $durM) && (int) $durM[1] >= 1) {
                $endDate = Carbon::parse($startDate)->addDays((int) $durM[1])->toDateString();
            }
        }

        return [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'isPastDate' => $isPastDate,
            'pastDateDetails' => $pastDateDetails,
        ];
    }

    private function buildSlotTimeline(string $startDate, ?string $endDate = null, string $startSlot = 'Daytime', string $endSlot = 'Daytime'): array
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = $endDate ? Carbon::parse($endDate)->startOfDay() : $start->copy();
        $cleanStartSlot = in_array(strtolower($startSlot), ['night', 'nighttime'], true) ? 'Nighttime' : 'Daytime';
        $cleanEndSlot = in_array(strtolower($endSlot), ['night', 'nighttime'], true) ? 'Nighttime' : 'Daytime';

        if ($start->gt($end)) {
            $end = $start->copy();
        }

        $daysDiff = (int) round($start->diffInDays($end));
        $pairs = [];

        if ($daysDiff === 0) {
            if ($cleanStartSlot === 'Daytime' && $cleanEndSlot === 'Daytime') {
                $pairs[] = [$start->toDateString(), 'Daytime'];
            } elseif ($cleanStartSlot === 'Nighttime' && $cleanEndSlot === 'Nighttime') {
                $pairs[] = [$start->toDateString(), 'Nighttime'];
            } elseif ($cleanStartSlot === 'Daytime' && $cleanEndSlot === 'Nighttime') {
                $pairs[] = [$start->toDateString(), 'Daytime'];
                $pairs[] = [$start->toDateString(), 'Nighttime'];
            } else {
                // Nighttime to Daytime next day
                $pairs[] = [$start->toDateString(), 'Nighttime'];
                $pairs[] = [$start->copy()->addDay()->toDateString(), 'Daytime'];
            }
            return $pairs;
        }

        for ($i = 0; $i <= $daysDiff; $i++) {
            $currentDate = $start->copy()->addDays($i)->toDateString();
            if ($i === 0) {
                if ($cleanStartSlot === 'Daytime') {
                    $pairs[] = [$currentDate, 'Daytime'];
                    $pairs[] = [$currentDate, 'Nighttime'];
                } else {
                    $pairs[] = [$currentDate, 'Nighttime'];
                }
            } elseif ($i === $daysDiff) {
                if ($cleanEndSlot === 'Daytime') {
                    $pairs[] = [$currentDate, 'Daytime'];
                } else {
                    $pairs[] = [$currentDate, 'Daytime'];
                    $pairs[] = [$currentDate, 'Nighttime'];
                }
            } else {
                $pairs[] = [$currentDate, 'Daytime'];
                $pairs[] = [$currentDate, 'Nighttime'];
            }
        }

        return $pairs;
    }

    private function getReservationAmenityTimeline($ra, $res = null): array
    {
        $startDate = $this->formatModelDate($ra, 'start_date') ?: $this->formatModelDate($res, 'reservation_date');
        if (!$startDate) {
            return [];
        }

        $endDate = $this->formatModelDate($ra, 'end_date') ?: ($this->formatModelDate($res, 'end_date') ?: $startDate);
        $pricingType = (is_object($ra) ? ($ra->pricing_type ?? null) : ($ra['pricing_type'] ?? null))
            ?? ($res?->entranceFee?->pricing_type ?? 'Daytime');
        $baseType = rtrim(str_replace([' Aircon', 'Aircon'], '', $pricingType));

        $raStartSlot = is_object($ra) ? ($ra->getRawOriginal('start_slot') ?? $ra->start_slot) : ($ra['start_slot'] ?? null);
        $resStartSlot = $res ? ($res->getRawOriginal('start_slot') ?? $res->start_slot) : null;
        $startSlot = $raStartSlot ?: ($resStartSlot ?: ($baseType ?: 'Daytime'));

        $raEndSlot = is_object($ra) ? ($ra->getRawOriginal('end_slot') ?? $ra->end_slot) : ($ra['end_slot'] ?? null);
        $resEndSlot = $res ? ($res->getRawOriginal('end_slot') ?? $res->end_slot) : null;
        $endSlot = $raEndSlot ?: ($resEndSlot ?: ($raStartSlot ?: ($resStartSlot ?: ($baseType ?: 'Daytime'))));

        if ($res) {
            $resStatus = strtolower(trim((string) ($res->status ?? '')));
            $isCheckedIn = in_array($resStatus, ['checked in', 'checked-in', 'checked_in', 'active'], true);
            $raExplicitStartDate = $this->formatModelDate($ra, 'start_date');
            $resStartDate = $this->formatModelDate($res, 'reservation_date');

            $isFutureMidStayAmenity = $raExplicitStartDate && $resStartDate && $raExplicitStartDate > $resStartDate;

            if ($isCheckedIn && $res->check_in && !$isFutureMidStayAmenity) {
                $checkInCarbon = Carbon::parse($res->check_in);
                $checkInDate = $checkInCarbon->toDateString();

                if ($checkInDate < $startDate) {
                    $settings = ParkSetting::first();
                    $daytimeEnd = $settings->daytime_end ?? '18:00';
                    $checkInTime = $checkInCarbon->format('H:i');
                    $startDate = $checkInDate;
                    $startSlot = ($checkInTime < $daytimeEnd) ? 'Daytime' : 'Nighttime';
                }
            }
        }

        $hasExplicitMultiDay = ($ra && (is_object($ra) ? $ra->start_date : ($ra['start_date'] ?? null)))
            || ($res && $res->end_date)
            || ($startDate !== $endDate);

        if ($hasExplicitMultiDay) {
            return $this->buildSlotTimeline($startDate, $endDate, $startSlot, $endSlot);
        }

        return match ($baseType) {
            'Daytime' => [[$startDate, 'Daytime']],
            'Nighttime' => [[$startDate, 'Nighttime']],
            'DayToNight' => [[$startDate, 'Daytime'], [$startDate, 'Nighttime']],
            'NightToDay' => [[$startDate, 'Nighttime'], [Carbon::parse($startDate)->addDay()->toDateString(), 'Daytime']],
            default => [[$startDate, 'Daytime']],
        };
    }

    private function findAvailableAlternatives(Amenity $occupiedAmenity, string $startDate, ?string $endDate = null, string $startSlot = 'Daytime', string $endSlot = 'Daytime'): array
    {
        $category = $occupiedAmenity->category;
        $name = $occupiedAmenity->amenities_name;
        $prefix = trim(preg_replace('/\s*\d+.*$/i', '', $name));

        $siblings = Amenity::where('status', true)
            ->where('id', '!=', $occupiedAmenity->id)
            ->where(function ($q) use ($category, $prefix) {
                if ($category) {
                    $q->where('category', $category);
                }
                if ($prefix && strlen($prefix) >= 3) {
                    $q->orWhere('amenities_name', 'LIKE', "{$prefix}%");
                }
            })
            ->get();

        $available = [];
        foreach ($siblings as $sibling) {
            if ($this->checkAmenityAvailability($sibling->id, $startDate, $endDate, $startSlot, $endSlot)) {
                $available[] = $sibling->amenities_name;
            }
        }

        return $available;
    }

    /**
     * Determine if a text string is a conversational word, particle, question, or phrase
     * rather than a real human person's name.
     */
    private function isConversationalWordOrPhrase(string $text): bool
    {
        $clean = trim($text);
        if ($clean === '') {
            return true;
        }

        // Punctuation indicating a conversational sentence or statement
        if (preg_match('/[\?!;:\/\\=\+\*~<>\d_]/', $clean)) {
            return true;
        }

        // Bisaya conversational particles, pronouns, time words, questions, verbs
        $bisayaWords = [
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
        ];

        // Tagalog conversational particles, pronouns, time words, questions, verbs
        $tagalogWords = [
            'kanina', 'ngayon', 'mamaya', 'bukas', 'kahapon', 'ano', 'bakit', 'kailan', 'saan',
            'paano', 'magkano', 'sino', 'nasaan', 'ako', 'ikaw', 'ka', 'kami', 'tayo', 'kayo',
            'sila', 'ko', 'mo', 'niya', 'namin', 'natin', 'ninyo', 'nila', 'din', 'rin', 'daw',
            'raw', 'nga', 'pala', 'naman', 'ba', 'po', 'opo', 'ho', 'oho', 'lang', 'lamang',
            'pa', 'na', 'at', 'ang', 'mga', 'ay', 'sa', 'hindi', 'di', 'wala', 'meron', 'may',
            'ayaw', 'gusto', 'ewan', 'sabi', 'punta', 'gawin', 'tingin', 'kuha', 'bayad', 'pera',
            'hintay', 'sandali', 'tulong', 'bata', 'matanda', 'malaki', 'maliit', 'maganda', 'masaya',
            'mainit', 'malamig', 'sulit', 'pagkain', 'sakyan', 'bawat',
        ];

        // English conversational particles, pronouns, time words, questions, verbs
        $englishWords = [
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
            'child', 'children', 'pool', 'swimming', 'gate', 'schedule', 'fee', 'fees',
        ];

        $allNonNameWords = array_flip(array_merge($bisayaWords, $tagalogWords, $englishWords));

        // Normalize text and split into words
        $cleanLower = mb_strtolower($clean);
        $tokens = preg_split('/[^\p{L}]+/u', $cleanLower, -1, PREG_SPLIT_NO_EMPTY);
        if (empty($tokens)) {
            return true;
        }

        // If ANY token is in the non-name dictionary, it's conversational!
        foreach ($tokens as $token) {
            if (isset($allNonNameWords[$token])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Strictly extract a person's name ONLY when:
     * 1) The guest explicitly states their name (e.g. "my name is X", "ako si X", "ngalan nako kay X", "pangalan ko ay X")
     * OR
     * 2) The chatbot was actively asking for their Full Name (step === 'guest_info' & guest_field === 'name')
     *    and the guest provided a valid name (not a Bisaya/Tagalog/English phrase).
     */
    private function extractPersonNameFromMessage(string $userMessage, ?array $draft, array $history = []): ?string
    {
        // Clean out phone numbers and emails
        $msgWithoutPhoneOrEmail = preg_replace('/(?:\+?63|0)?9\d{2}[\s\-\.]?\d{3}[\s\-\.]?\d{4}|(?:\+?63|0)?9\d{9}/', ' ', $userMessage);
        $msgWithoutPhoneOrEmail = preg_replace('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', ' ', $msgWithoutPhoneOrEmail);
        $trimmedMsg = trim($msgWithoutPhoneOrEmail);

        if ($trimmedMsg === '') {
            return null;
        }

        // Case 1: Explicit introduction or name-change/correction phrase from the guest
        $explicitPatterns = [
            '/(?:(?:change|update|edit|correct|recorrect|fix|replace)\s+(?:my\s+)?name\s+(?:to|into|as)|my\s+name\s+is(?:\s+actually)?|actually,?\s+(?:my\s+name\s+is|i\'?m|i\s+am)|name\s*(?:is|:)|call\s+me)\s+([^\n\r,;?!]{2,50})/i',
            '/(?:ako\s*(?:po)?\s*(?:diay)?\s+si)\s+([^\n\r,;?!]{2,50})/i',
            '/(?:ngalan\s*nako\s*(?:kay|si)|akong\s*ngalan\s*(?:kay|si))\s+([^\n\r,;?!]{2,50})/i',
            '/(?:pangalan\s*ko\s*(?:ay|si)|ang\s*pangalan\s*ko\s*(?:ay|si))\s+([^\n\r,;?!]{2,50})/i',
        ];

        foreach ($explicitPatterns as $pattern) {
            if (preg_match($pattern, $trimmedMsg, $m)) {
                $cand = trim($m[1]);
                $cand = preg_split('/(?:\b(?:and|ug|at|my|number|phone|email)\b)/i', $cand)[0];
                $cand = trim($cand);
                if ($this->isValidPersonName($cand)) {
                    $cleanWords = preg_split('/\s+/', $cand);
                    return ucwords(strtolower(implode(' ', array_filter($cleanWords))));
                }
            }
        }

        // Case 2: The assistant actively asked for their Full Name
        $wasPromptedForName = false;
        if (!empty($draft['guest_field']) && $draft['guest_field'] === 'name') {
            $wasPromptedForName = true;
        } elseif (!empty($draft['step']) && $draft['step'] === 'guest_info' && empty($draft['guest']['name']) && !empty($draft['amenities']) && !empty($draft['startDate'])) {
            $wasPromptedForName = true;
        } elseif (!empty($history)) {
            foreach (array_reverse($history) as $turn) {
                if (($turn['role'] ?? '') === 'assistant') {
                    $content = $turn['content'] ?? ($turn['text'] ?? '');
                    if (preg_match('/(?:Full\s+Name|Tibuok\s+Ngalan|Buong\s+Pangalan|may\s+i\s+have\s+your\s+(?:full\s+)?name|makuha\s+ang\s+imong\s+.*ngalan|mahingi\s+ang\s+inyong\s+.*pangalan)/i', $content)) {
                        $wasPromptedForName = true;
                    }
                    break;
                }
            }
        }

        if ($wasPromptedForName && empty($draft['guest']['name'])) {
            $cleanedCandidate = trim(preg_replace('/^(?:it\'?s|its|i\'?m|im|i\s+am)\s+/i', '', $trimmedMsg));
            $hasAmenity = (bool) preg_match('/\b(?:payag|cottage|ahouse|house|function|hall)\b/i', $cleanedCandidate);
            $hasDate = (bool) preg_match('/\b(?:today|tomorrow|tonight|ugma|bukas|karon|nov|dec|jan|feb)\b/i', $cleanedCandidate);
            $isCancelOrStop = (bool) preg_match('/\b(?:stop|cancel|clean|clear|reset|wait|no)\b/i', $cleanedCandidate);

            if (!$hasAmenity && !$hasDate && !$isCancelOrStop && $this->isValidPersonName($cleanedCandidate)) {
                $cleanWords = preg_split('/\s+/', $cleanedCandidate);
                return ucwords(strtolower(implode(' ', array_filter($cleanWords))));
            }
        }

        return null;
    }

    /**
     * Strictly validate a person's name: reject numbers, symbols, joke names, and keyboard-mash gibberish.
     */
    private function isValidPersonName(string $candidate): bool
    {
        $cand = trim($candidate);
        if ($cand === '' || mb_strlen($cand) < 2 || mb_strlen($cand) > 50) {
            return false;
        }

        // Strictly forbid any digits or symbols (only Unicode letters, spaces, hyphens, apostrophes, periods allowed)
        if (preg_match('/[0-9]/', $cand) || preg_match('/[^\p{L}\s\.\'-]/u', $cand)) {
            return false;
        }

        if ($this->isConversationalWordOrPhrase($cand)) {
            return false;
        }

        $words = array_values(array_filter(preg_split('/\s+/', $cand), fn($w) => trim($w) !== ''));
        if (count($words) < 1 || count($words) > 4) {
            return false;
        }

        $jokeOrDummyWords = [
            'asdf', 'asda', 'asd', 'qwer', 'qwert', 'qwerty', 'zxcv', 'zxcvb', 'zxcvbn',
            'hjkl', 'uiop', 'fghj', 'jkl', 'haha', 'hehe', 'hihi', 'hoho', 'lolo', 'meme',
            'troll', 'joke', 'fake', 'dummy', 'test', 'testing', 'sample', 'none', 'null',
            'anon', 'anonymous', 'nobody', 'someone', 'wala', 'secret', 'sikreto', 'ewan',
            'ambot', 'basta', 'pogi', 'ganda', 'gwapo', 'gwapa', 'boang', 'buang', 'yawa',
            'gago', 'tanga', 'bobo', 'ulol', 'puta', 'shit', 'fuck', 'bitch', 'admin',
            'guest', 'user', 'customer', 'client', 'name', 'fullname', 'unknown', 'na',
        ];

        $mashPatterns = '/(?:asdf|sdfg|dfgh|fghj|ghjk|hjkl|qwer|wert|erty|rtyu|tyui|yuio|uiop|zxcv|xcvb|cvbn|vbnm|fdsa|lkjh|rewq|poiu|mnbv|asda|sdfs|fghf|zxcz|qweq)/i';
        $badConsonantBigrams = '/(?:fh|hs|fs|dg|sd|bf|cg|df|fg|gj|hk|jk|kl|kp|kz|mj|mk|mx|pq|px|qd|qf|qg|qh|qj|qk|ql|qm|qn|qp|qr|qs|qt|qv|qw|qx|qy|qz|sx|sz|vb|vc|vd|vf|vg|vh|vj|vk|vl|vm|vn|vp|vq|vr|vs|vt|vw|vx|vy|vz|wb|wc|wd|wf|wg|wj|wk|wm|wp|wq|wv|wx|wz|xb|xc|xd|xf|xg|xh|xj|xk|xl|xm|xn|xp|xq|xr|xs|xt|xv|xw|xz|zb|zc|zd|zf|zg|zh|zj|zk|zl|zm|zn|zp|zq|zr|zs|zt|zv|zw|zx)/i';

        foreach ($words as $w) {
            $lettersOnly = strtolower(preg_replace('/[^\p{L}]/u', '', $w));
            $len = strlen($lettersOnly);

            // Allow single-letter middle initial with period like "M."
            if ($len === 1) {
                if (preg_match('/^[a-z]\.$/i', $w)) {
                    continue;
                }
                return false;
            }

            if (in_array($lettersOnly, $jokeOrDummyWords, true)) {
                return false;
            }

            // Reject 3+ consecutive identical letters (e.g., aaa, jjj)
            if (preg_match('/([a-z])\1{2,}/', $lettersOnly)) {
                return false;
            }

            // Reject 3+ letter words with no vowels
            if ($len >= 3 && !preg_match('/[aeiouy]/', $lettersOnly)) {
                return false;
            }

            // Reject 5+ consecutive consonants
            if (preg_match('/[^aeiouy]{5,}/', $lettersOnly)) {
                return false;
            }

            // Reject repeating 2-3 char mash patterns (e.g., asdadas, ababab)
            if (preg_match('/([a-z]{2,3})\1{1,}[a-z]{0,2}$/', $lettersOnly) && $len >= 5) {
                return false;
            }

            // Reject keyboard mash substrings
            if ($len >= 4 && preg_match($mashPatterns, $lettersOnly)) {
                return false;
            }

            // Reject impossible consonant-mash bigrams (e.g., safhsuifsd, saydgaiusdh)
            if ($len >= 6 && preg_match_all($badConsonantBigrams, $lettersOnly, $bm) >= 2) {
                return false;
            }
            if ($len >= 5 && preg_match('/(?:fh|hs|fs|dg|sd|vj|zx|qx|xz|jk|kl|kj)/i', $lettersOnly)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Detect if the user is asking for or trying to reserve an amenity that does not exist in Hinaguan Nature Park.
     *
     * @return array{requested: string, closest: ?string}|null
     */
    private function detectNonExistentAmenity(string $message): ?array
    {
        $msgLower = strtolower($message);

        // Bamboo hut / kubo -> closest is Payag
        if (preg_match('/\b(?:bamboo\s*hut|bamboo\s*cottage|bamboo\s*house|kubo|bahay\s*kubo)\b/i', $msgLower, $m)) {
            return [
                'requested' => $m[0],
                'closest' => 'Payag',
            ];
        }

        // Tent / camping tent
        if (preg_match('/\b(?:camping\s*tent|tents?|glamping\s*tent)\b/i', $msgLower, $m)) {
            return [
                'requested' => $m[0],
                'closest' => null,
            ];
        }

        // Jacuzzi / hot tub / sauna / spa
        if (preg_match('/\b(?:jacuzzi|hot\s*tub|sauna|spa)\b/i', $msgLower, $m)) {
            return [
                'requested' => $m[0],
                'closest' => null,
            ];
        }

        // Hotel / villa / condo / cabin / dorm / resort room
        if (preg_match('/\b(?:hotel\s*rooms?|hotel|villa|condo|cabin|dormitory|dorm)\b/i', $msgLower, $m)) {
            return [
                'requested' => $m[0],
                'closest' => 'A-House',
            ];
        }

        return null;
    }

    /**
     * Parse amenity actions from a message (wanted amenities, removed/negated amenities, action flags).
     *
     * @return array{
     *   wanted: Amenity[],
     *   removed: Amenity[],
     *   is_removal_only: bool,
     *   is_switch: bool,
     *   is_swap: bool,
     *   swap_from: ?Amenity,
     *   swap_to: ?Amenity,
     *   is_add: bool,
     *   is_keep_only: bool
     * }
     */
    private function extractAmenityActionsFromMessage(string $message, ?array $draft = null, array $history = []): array
    {
        if ($this->detectNonExistentAmenity($message) !== null) {
            return [
                'wanted' => [],
                'removed' => [],
                'is_removal_only' => false,
                'is_switch' => false,
                'is_swap' => false,
                'swap_from' => null,
                'swap_to' => null,
                'is_add' => false,
                'is_keep_only' => false,
            ];
        }

        $allFound = [];
        $foundIds = [];

        // 1. Full category + number mentions e.g. "A-House 2", "Payag 3", "Cottage 1", "ahouse2", "ahhouse 3", "cottages 1"
        if (preg_match_all('/\b(Payags?|A-?\s*h+ouses?|Cot+ages?)\s*(\d+)\b/i', $message, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($matches as $m) {
                $matchedText = $m[0][0];
                $offset = $m[0][1];
                $category = strtolower($m[1][0]);
                $num = $m[2][0];
                $categoryName = match (true) {
                    str_contains($category, 'house') => 'A-House',
                    str_contains($category, 'payag') => 'Payag',
                    str_contains($category, 'cottage') => 'Cottage',
                    default => ucfirst($category),
                };
                $standardName = "{$categoryName} {$num}";
                $model = Amenity::with(['benefits', 'images'])->where('status', true)
                    ->where('amenities_name', 'LIKE', "%{$standardName}%")
                    ->first();
                if ($model && !in_array($model->id, $foundIds)) {
                    $foundIds[] = $model->id;
                    $allFound[] = [
                        'model' => $model,
                        'name' => $model->amenities_name,
                        'offset' => $offset,
                        'text' => $matchedText,
                    ];
                }
            }
        }

        // 1b. Shorthand multi-amenity lists like "cottage 1 and 2", "ahhouse 3 and 4", "cottages 1, 2, and 3", "payag 3, 4"
        if (preg_match_all('/\b(Payags?|A-?\s*h+ouses?|Cot+ages?)\s*(\d+)(?:\s*(?:,?\s*(?:and|&|\+|or)|,)\s*(\d+))+\b/i', $message, $multiMatches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($multiMatches as $mm) {
                $category = strtolower($mm[1][0]);
                $categoryName = match (true) {
                    str_contains($category, 'house') => 'A-House',
                    str_contains($category, 'payag') => 'Payag',
                    str_contains($category, 'cottage') => 'Cottage',
                    default => ucfirst($category),
                };
                $offset = $mm[0][1];
                preg_match_all('/\d+/', $mm[0][0], $numMatches);
                foreach ($numMatches[0] as $num) {
                    $standardName = "{$categoryName} {$num}";
                    $model = Amenity::with(['benefits', 'images'])->where('status', true)
                        ->where('amenities_name', 'LIKE', "%{$standardName}%")
                        ->first();
                    if ($model && !in_array($model->id, $foundIds)) {
                        $foundIds[] = $model->id;
                        $allFound[] = [
                            'model' => $model,
                            'name' => $model->amenities_name,
                            'offset' => $offset,
                            'text' => $standardName,
                        ];
                    }
                }
            }
        }

        // 2. Match Function Hall
        if (preg_match_all('/Function\s*Hall/i', $message, $fhMatches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($fhMatches as $fhm) {
                $model = Amenity::with('benefits')->where('status', true)
                    ->where('amenities_name', 'LIKE', '%Function Hall%')
                    ->first();
                if ($model && !in_array($model->id, $foundIds)) {
                    $foundIds[] = $model->id;
                    $allFound[] = [
                        'model' => $model,
                        'name' => $model->amenities_name,
                        'offset' => $fhm[0][1],
                        'text' => $fhm[0][0],
                    ];
                }
            }
        }

        // 3. Natural quantity phrases like "two cottages", "2 cottages", "two payags", "2 a-houses"
        if (empty($allFound)) {
            $wordQty = ['two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6];
            if (preg_match('/\b(two|three|four|five|six|\d+)\s+(cottages?|payags?|a-?houses?)\b/i', $message, $qMatch, PREG_OFFSET_CAPTURE)) {
                $qtyStr = strtolower($qMatch[1][0]);
                $count = isset($wordQty[$qtyStr]) ? $wordQty[$qtyStr] : (int) $qtyStr;
                $catStr = strtolower($qMatch[2][0]);
                $prefix = match (true) {
                    str_contains($catStr, 'cottage') => 'Cottage',
                    str_contains($catStr, 'payag') => 'Payag',
                    str_contains($catStr, 'house') => 'A-House',
                    default => '',
                };
                if (!empty($prefix) && $count >= 1 && $count <= 6) {
                    $models = Amenity::with('benefits')->where('status', true)
                        ->where('amenities_name', 'LIKE', "{$prefix}%")
                        ->orderBy('amenities_name', 'asc')
                        ->take($count)
                        ->get();
                    foreach ($models as $m) {
                        if (!in_array($m->id, $foundIds)) {
                            $foundIds[] = $m->id;
                            $allFound[] = [
                                'model' => $m,
                                'name' => $m->amenities_name,
                                'offset' => $qMatch[0][1],
                                'text' => $qMatch[0][0],
                            ];
                        }
                    }
                }
            }
        }

        // 4. Air-conditioned A-House mentions without unit number
        // e.g. "airconditioned ahouse", "aircon a-house", "the airconditioned ahouse", "air-conditioned ahouse"
        if (empty($allFound)) {
            if (preg_match('/\b(?:air-?conditioned|aircon)\s*(?:a-?houses?|rooms?|units?)?\b/i', $message, $acMatch, PREG_OFFSET_CAPTURE)
                || preg_match('/\b(?:a-?houses?)\s+(?:nga\s+)?(?:naay\s+)?(?:air-?conditioned|aircon)\b/i', $message, $acMatch, PREG_OFFSET_CAPTURE)) {
                $acModel = Amenity::with('benefits')->where('status', true)
                    ->whereHas('benefits', fn($b) => $b->where('is_aircon', true))
                    ->orderBy('amenities_name', 'asc')
                    ->first();
                if (!$acModel) {
                    $acModel = Amenity::with('benefits')->where('status', true)->where('amenities_name', 'A-House 2')->first();
                }
                if ($acModel && !in_array($acModel->id, $foundIds)) {
                    $foundIds[] = $acModel->id;
                    $allFound[] = [
                        'model' => $acModel,
                        'name' => $acModel->amenities_name,
                        'offset' => $acMatch[0][1],
                        'text' => $acMatch[0][0],
                        'category_label' => 'Air-conditioned A-House',
                    ];
                }
            }
        }

        // 5. Regular A-House mentions without unit number (e.g. "regular a-house", "regular ahouse", "non-aircon ahouse")
        if (empty($allFound)) {
            if (preg_match('/\b(?:regular|standard|non-?aircon)\s+(?:a-?houses?|rooms?|units?)\b/i', $message, $regMatch, PREG_OFFSET_CAPTURE)) {
                $regModel = Amenity::with('benefits')->where('status', true)->where('amenities_name', 'A-House 1')->first();
                if ($regModel && !in_array($regModel->id, $foundIds)) {
                    $foundIds[] = $regModel->id;
                    $allFound[] = [
                        'model' => $regModel,
                        'name' => $regModel->amenities_name,
                        'offset' => $regMatch[0][1],
                        'text' => $regMatch[0][0],
                        'category_label' => 'Regular A-House',
                    ];
                }
            }
        }

        // 6. Generic category selection when user is picking/booking: "the ahouse", "the cottage", "the payag"
        if (empty($allFound)) {
            if (preg_match('/\b(?:book|reserve|take|choose|pilion|kuhaon|okay\s+with|prefer|pick)\s+(?:the\s+|a\s+|an\s+)?(cottage|payag|a-?house)\b/i', $message, $genMatch, PREG_OFFSET_CAPTURE)) {
                $genCat = strtolower($genMatch[1][0]);
                $genTarget = match (true) {
                    str_contains($genCat, 'house') => 'A-House 1',
                    str_contains($genCat, 'payag') => 'Payag 1',
                    str_contains($genCat, 'cottage') => 'Cottage 1',
                    default => '',
                };
                if (!empty($genTarget)) {
                    $genModel = Amenity::with('benefits')->where('status', true)->where('amenities_name', $genTarget)->first();
                    if ($genModel && !in_array($genModel->id, $foundIds)) {
                        $foundIds[] = $genModel->id;
                        $allFound[] = [
                            'model' => $genModel,
                            'name' => $genModel->amenities_name,
                            'offset' => $genMatch[0][1],
                            'text' => $genMatch[0][0],
                        ];
                    }
                }
            }
        }

        // 7. Shorthand unit picking when a category is in active context
        // e.g. "sge kanang 4 nalang", "kanang 4", "number 4", "4 nalang"
        // Guard: NEVER treat guest headcount phrases ("were only 3", "3 of us", "3 guests", "only 2") as a unit number!
        $lastAsstMsg = '';
        if (!empty($history)) {
            foreach (array_reverse($history) as $turn) {
                if (($turn['role'] ?? '') === 'assistant') {
                    $lastAsstMsg = (string) ($turn['content'] ?? ($turn['text'] ?? ''));
                    break;
                }
            }
        }
        $lastAsstAskedHeadcount = (bool) preg_match('/(?:how\s+many\s+(?:guests?|people|persons|pax|are\s+coming)|number\s+of\s+guests|headcount|pila\s+(?:mo|ka\s*buok)|ilang\s+(?:tao|bisita|guests?))/i', $lastAsstMsg);
        $isHeadcountPhrase = ($draft['guest_field'] ?? '') === 'guests_count'
            || $lastAsstAskedHeadcount
            || (bool) preg_match('/\b(?:of\s+us|we\s*(?:are|\'re)|were|only|just|kami|mi|kaming|guests?|pax|people|persons|heads|tao|tawo|katao|adults?|kids?|children)\b/i', $message);
        if (empty($allFound) && !$isHeadcountPhrase) {
            $unitNum = null;
            $lastAsstAskedUnit = (bool) preg_match('/(?:which\s+(?:unit|number|cottage|payag|a-?house)|unit\s+number|pick\s+(?:a|one)\s+(?:unit|number)|preference\s+between)/i', $lastAsstMsg);
            if (preg_match('/(?:\b(?:kanang|number|unit|ang)\s+|#)([1-8])\b/i', $message, $numM)
                || preg_match('/\b([1-8])\s*(?:nalang|lang|nalng)\b/i', $message, $numM)
                || ($lastAsstAskedUnit && preg_match('/^\s*([1-8])\s*$/', $message, $numM))) {
                $unitNum = (int) $numM[1];
            } elseif (preg_match('/\b(?:kanang\s+)?(usa|duha|tulo|upat|kwatro|lima|unom|pito|walo)\s*(?:nalang|lang|nalng)\b/i', $message, $wNumM)
                || preg_match('/\bkanang\s+(usa|duha|tulo|upat|kwatro|lima|unom|pito|walo)\b/i', $message, $wNumM)) {
                $wordMap = ['usa' => 1, 'duha' => 2, 'tulo' => 3, 'upat' => 4, 'kwatro' => 4, 'lima' => 5, 'unom' => 6, 'pito' => 7, 'walo' => 8];
                $unitNum = $wordMap[strtolower($wNumM[1])] ?? null;
            }

            if ($unitNum !== null && $unitNum >= 1 && $unitNum <= 8) {
                // Find active category from draft or immediately preceding assistant turn
                $activeCategory = null;
                if (!empty($draft['tentativeCategory'])) {
                    $activeCategory = match (true) {
                        stripos($draft['tentativeCategory'], 'cottage') !== false => 'Cottage',
                        stripos($draft['tentativeCategory'], 'payag') !== false => 'Payag',
                        stripos($draft['tentativeCategory'], 'house') !== false => 'A-House',
                        default => $draft['tentativeCategory'],
                    };
                } elseif (!empty($draft['tentativeAmenity'])) {
                    $activeCategory = match (true) {
                        stripos($draft['tentativeAmenity'], 'cottage') !== false => 'Cottage',
                        stripos($draft['tentativeAmenity'], 'payag') !== false => 'Payag',
                        stripos($draft['tentativeAmenity'], 'house') !== false => 'A-House',
                        default => null,
                    };
                }

                if (!$activeCategory && !empty($lastAsstMsg)) {
                    if (preg_match('/\b(?:cottage|cottages)\b/i', $lastAsstMsg)) {
                        $activeCategory = 'Cottage';
                    } elseif (preg_match('/\b(?:payag|payags)\b/i', $lastAsstMsg)) {
                        $activeCategory = 'Payag';
                    } elseif (preg_match('/\b(?:a-?house|a-?houses|cabin)\b/i', $lastAsstMsg)) {
                        $activeCategory = 'A-House';
                    }
                }

                if ($activeCategory) {
                    $candName = "{$activeCategory} {$unitNum}";
                    $mModel = Amenity::with('benefits')->where('status', true)->where('amenities_name', $candName)->first();
                    if ($mModel && !in_array($mModel->id, $foundIds)) {
                        $foundIds[] = $mModel->id;
                        $allFound[] = [
                            'model' => $mModel,
                            'name' => $mModel->amenities_name,
                            'offset' => 0,
                            'text' => $candName,
                        ];
                    }
                }
            }
        }

        // 8. Pronoun selection from immediate previous assistant message (e.g. "okay i want that", "i'll take that one", "book it")
        if (empty($allFound) && !$isHeadcountPhrase && !empty($lastAsstMsg)) {
            $hasPronounRef = (bool) preg_match('/\b(?:that|that\s+one|this|this\s+one|it|yun|iyan|yan|kana|kanang|kini)\b/i', $message);
            $hasSelectIntent = (bool) preg_match('/\b(?:want|take|book|reserve|choose|pick|get|avail|okay|ok|yes|sure|sige|oo|opo|kunin|kuhaon|pilion)\b/i', $message);
            if ($hasPronounRef && $hasSelectIntent) {
                $prevActions = $this->extractAmenityActionsFromMessage($lastAsstMsg);
                if (!empty($prevActions['wanted']) && count($prevActions['wanted']) === 1) {
                    $prevAm = $prevActions['wanted'][0];
                    $foundIds[] = $prevAm->id;
                    $allFound[] = [
                        'model' => $prevAm,
                        'name' => $prevAm->amenities_name,
                        'offset' => 0,
                        'text' => $prevAm->amenities_name,
                    ];
                }
            }
        }

        $wanted = [];
        $removed = [];
        $isSwap = false;
        $swapFrom = null;
        $swapTo = null;

        // Check explicit swap pattern: "change [the] A into/to B", "replace A with B", "switch A to B", "swap A with B", "palita ang A ug B"
        if (preg_match('/\b(?:change|replace|switch|swap|palita|palitan)\s+(?:the\s+|ang\s+)?(.+?)\s+(?:into|with|to|ug|ng)\s+(.+?)(?:pls|please|\.|\!|\?|$)/i', $message, $sm)) {
            $fromAmenity = $this->findSingleAmenityFromSnippet($sm[1]);
            $toAmenity = $this->findSingleAmenityFromSnippet($sm[2]);
            if ($fromAmenity && $toAmenity) {
                $isSwap = true;
                $swapFrom = $fromAmenity;
                $swapTo = $toAmenity;
                $removed = [$fromAmenity];
                $wanted = [$toAmenity];
            }
        }

        if (!$isSwap) {
            // Check each found amenity for negation context (within 35 characters prior to mention)
            foreach ($allFound as $item) {
                $offset = $item['offset'];
                $precedingSnippet = substr($message, max(0, $offset - 35), min($offset, 35));
                $isNegated = (bool) preg_match('/\b(?:no|not|remove|drop|cancel|delete|exclude|without|don\'?t\s+want|instead\s+of|ayaw|dili|wag|tangtanga|tanggalin)\b[^\.\,\;\!\?]*$/i', $precedingSnippet);
                if ($isNegated) {
                    $removed[] = $item['model'];
                } else {
                    $wanted[] = $item['model'];
                }
            }
        }

        $msgLower = mb_strtolower($message);
        $isKeepOnly = (bool) preg_match('/\b(?:keep\s+only|only\s+keep|i\'?ll\s+keep\s+only|just\s+keep|keep)\b/i', $msgLower);
        $isSwitch = (bool) preg_match('/\b(?:switch(?:\s+to)?|change\s+to|can\s+u\s+change\s+(?:it\s+)?to|pwede\s+(?:i-?)?change(?:\s+to)?|pwede\s+(?:i-?)?palit|replace(?:\s+with)?|instead\s+of)\b/i', $msgLower);
        $isAdd = (bool) preg_match('/\b(?:add|dugang|dagdag|plus|also\s+add|can\s+u\s+add|pwede\s+add)\b/i', $msgLower);
        $isRemovalOnly = !empty($removed) && empty($wanted);

        $categoryLabel = null;
        foreach ($allFound as $item) {
            if (!empty($item['category_label'])) {
                $categoryLabel = $item['category_label'];
                break;
            }
        }
        $hasUnitNumber = (bool) preg_match('/\b[1-8]\b/', $message);
        $isCategoryOnly = !$hasUnitNumber && (!empty($categoryLabel) || (empty($multiMatches[0] ?? []) && !empty($genMatch[0] ?? [])));

        return [
            'wanted' => $wanted,
            'removed' => $removed,
            'is_removal_only' => $isRemovalOnly,
            'is_switch' => $isSwitch || $isSwap,
            'is_swap' => $isSwap,
            'swap_from' => $swapFrom,
            'swap_to' => $swapTo,
            'is_add' => $isAdd,
            'is_keep_only' => $isKeepOnly,
            'is_category_only' => $isCategoryOnly,
            'category_label' => $categoryLabel,
        ];
    }

    /**
     * Extract all wanted amenities mentioned in a message (excluding negated/removed amenities).
     */
    private function extractAllAmenitiesFromMessage(string $message, ?array $draft = null, array $history = []): array
    {
        return $this->extractAmenityActionsFromMessage($message, $draft, $history)['wanted'];
    }

    /**
     * Secretly enrich and persist the active booking draft from the user's conversational message.
     */
    private function enrichBookingDraftFromMessage(string $userMessage, ?array $draft, array $history = []): array
    {
        $draft = is_array($draft) ? $draft : [];
        $msgLower = mb_strtolower(trim($userMessage));
        $now = now();
        $todayStr = $now->toDateString();

        // 0. Detect expired past recorded dates in incoming draft
        $expiredRecordedDate = null;
        if (!empty($draft['startDate']) && $draft['startDate'] < $todayStr) {
            $expiredRecordedDate = $draft['startDate'];
        } elseif (!empty($draft['date']) && $draft['date'] < $todayStr) {
            $expiredRecordedDate = $draft['date'];
        } elseif (!empty($draft['tentativeDate']) && $draft['tentativeDate'] < $todayStr) {
            $expiredRecordedDate = $draft['tentativeDate'];
        } elseif (!empty($draft['recordedPastDate']) && $draft['recordedPastDate'] < $todayStr) {
            $expiredRecordedDate = $draft['recordedPastDate'];
        }

        if ($expiredRecordedDate) {
            $draft['active'] = true;
            $draft['startDate'] = null;
            $draft['endDate'] = null;
            $draft['date'] = null;
            $draft['tentativeDate'] = null;
            $draft['amenities'] = [];
            $draft['amenity'] = null;
            $draft['tentativeAmenities'] = null;
            $draft['tentativeAmenity'] = null;
            $draft['step'] = 'date_slot';
            $draft['pastDateClarification'] = [
                'expiredPast' => true,
                'pastDate' => $expiredRecordedDate,
                'recordedDateExpired' => true,
            ];
            unset($draft['recordedPastDate']);
        }

        // 1. Detect booking intent to activate draft
        if (preg_match('/(?:book\s+via\s+chat|\/book|i\s+want\s+to\s+book|gusto\s+(?:ko|kami)\s+mag-?book|pwede\s+mag-?book|magpa-?reserve\s+ko|mag-?book\s+ko)/i', $msgLower)) {
            $draft['active'] = true;
            if (empty($draft['step'])) {
                $draft['step'] = 'date_slot';
            }
        }

        // 2. Secretly extract date range and session slot if present
        $prevStartDate = $draft['startDate'] ?? null;
        $prevEndDate = $draft['endDate'] ?? null;
        $prevStartSlot = $draft['startSlot'] ?? null;
        $prevEndSlot = $draft['endSlot'] ?? null;
        $prevAmenitiesJson = json_encode(array_map(fn($a) => $a['id'] ?? $a['name'] ?? '', $draft['amenities'] ?? []));
        $prevName = $draft['guest']['name'] ?? '';
        $prevPhone = $draft['guest']['phone'] ?? '';
        $prevEmail = $draft['guest']['email'] ?? '';
        $prevPax = $draft['guest']['guests_count'] ?? null;
        $dateFound = null;
        $endDateFound = null;
        $slotFound = null;
        $endSlotFound = null;

        // 2.1 Handle response to past date clarification if pending
        $isAffirmingNextYear = false;
        if (!empty($draft['pastDateClarification']) && empty($draft['pastDateClarification']['expiredPast'])) {
            $clar = $draft['pastDateClarification'];
            $nextYearVal = (string) ($clar['nextYear'] ?? ($now->year + 1));
            $isAffirmingNextYear = (bool) preg_match('/\b(?:next\s+year|sunod\s+tuig|susunod\s+na\s+taon|' . $nextYearVal . '|yes|sure|oo|opo|sige|proceed|correct|yep|yeah|pwede|let\'?s\s+go|confirm(?:ed)?)\b/i', $msgLower)
                && !preg_match('/\b(?:no|not|dili|hindi|change|different|other)\b/i', $msgLower);

            if ($isAffirmingNextYear) {
                $dateFound = $clar['nextYearDate'];
                $endDateFound = $dateFound;
                unset($draft['pastDateClarification']);
            }
        }

        $isPastDate = false;
        $pastDateDetails = null;

        if (empty($dateFound)) {
            $extractedDates = $this->extractDateRangeFromMessage($userMessage, $now);
            $dateFound = $extractedDates['startDate'];
            $endDateFound = $extractedDates['endDate'];
            $isPastDate = $extractedDates['isPastDate'];
            $pastDateDetails = $extractedDates['pastDateDetails'];
            if ($dateFound) {
                unset($draft['pastDateClarification']);
            }
        }

        if ($isPastDate && $pastDateDetails) {
            $draft['active'] = true;
            $draft['pastDateClarification'] = $pastDateDetails;
            $draft['tentativeDate'] = null;
            $draft['tentativeEndDate'] = null;
            $dateFound = null;
            $endDateFound = null;
        }

        $explicitBothSlots = false;
        $singleSlotMentioned = null;
        if (preg_match('/(?:check[\s-]*in|start|in)\s*(?:is|at|:)?\s*(day(?:time)?|morning|8\s*(?::00)?\s*am|night(?:time)?|overnight|6\s*(?::00)?\s*pm)\b.*?(?:check[\s-]*out|end|out)\s*(?:is|at|:)?\s*(day(?:time)?|morning|5\s*(?::00)?\s*pm|night(?:time)?|overnight|8\s*(?::00)?\s*am)\b/i', $msgLower, $pairM)
            || preg_match('/\b(day(?:time)?|morning|8\s*(?::00)?\s*am|night(?:time)?|overnight|6\s*(?::00)?\s*pm)\b.{0,35}?\b(?:to|-|–|until|through)\b.{0,35}?\b(?:check[\s-]*out\s*(?:is|at|:)?\s*)?(day(?:time)?|5\s*(?::00)?\s*pm|night(?:time)?|overnight)\b/i', $msgLower, $pairM)) {
            $slotFound = preg_match('/night|overnight|6\s*(?::00)?\s*pm/i', $pairM[1]) ? 'Nighttime' : 'Daytime';
            $endSlotFound = preg_match('/night|overnight/i', $pairM[2]) ? 'Nighttime' : 'Daytime';
            $explicitBothSlots = true;
        } elseif (preg_match('/\b(?:whole\s*day|wholeday|24\s*(?:hrs?|hours?)|24\s*oras|day\s*(?:and|&)\s*night)\b/i', $msgLower)) {
            $slotFound = 'Daytime';
            $endSlotFound = 'Nighttime';
            $explicitBothSlots = true;
        } elseif (preg_match('/\b(?:night|nighttime|gabii|gabi|overnight)\b/i', $msgLower)) {
            $singleSlotMentioned = 'Nighttime';
            $slotFound = 'Nighttime';
            if (preg_match('/\b(?:both|same|all)\b/i', $msgLower)) {
                $endSlotFound = 'Nighttime';
                $explicitBothSlots = true;
            }
        } elseif (preg_match('/\b(?:day|daytime|adlaw|araw|morning)\b/i', $msgLower)) {
            $singleSlotMentioned = 'Daytime';
            $slotFound = 'Daytime';
            if (preg_match('/\b(?:both|same|all)\b/i', $msgLower)) {
                $endSlotFound = 'Daytime';
                $explicitBothSlots = true;
            }
        }

        // 3. Pre-extract amenities from current user message to assist conversational cross-confirmation
        $matchedAmenities = $this->extractAllAmenitiesFromMessage($userMessage, $draft, $history);
        $hasAmenityMention = !empty($matchedAmenities);

        // Check date confirmation vs tentative inquiry
        $hasAffirmation = (bool) preg_match('/\b(?:yes+|yep|yeah|yea|yup|yeap|sure|surely|ok(?:ay)?|k|okie|alright|all\s+right|good|that\'?s\s+good|sounds?\s+good|looks?\s+good|all\s+good|great|nice|perfect|sige|cge|ge|g|oo|opo|proceed|reserve(?:\s+both|\s+it)?|book(?:\s+both|\s+it)?|both|yes\s+both|confirm(?:ed)?|let\'?s\s+go|go\s+with|go|go\s+ahead|i\'?ll\s+take|we\'?ll\s+take|kunin\s+ko|kuhaon|pilion|lock\s+in|locked\s*in|correct|right|exactly|pwede|can\s+u\s+set\s+it\s+up(?:\s+now)?|can\s+you\s+set\s+it\s+up(?:\s+now)?|set\s+it\s+up(?:\s+now)?|set\s+this\s+up|please\s+do|let\'?s\s+do\s+(?:that|it)|make\s+the\s+reservation)\b/i', $msgLower);
        $hasRejection = (bool) preg_match('/\b(?:no|not|dili|hindi|change|different|other)\b/i', $msgLower);
        $isExplicitInquiryGlobal = (bool) preg_match('/(?:what\s+about|how\s+about|what\s+if|pwede\s+ba|pwede\s+kaha|is\s+it\s+good|availab|\?)/i', $msgLower);

        // If tentativeDate was set, and user affirms, selects an amenity, specifies slot, specifies matching date, or already has tentativeSlot stored
        $isConfirmingTentativeDate = false;
        if (!empty($draft['tentativeDate']) && empty($draft['startDate']) && !$hasRejection) {
            if ($hasAffirmation || $hasAmenityMention || $slotFound || (!empty($draft['tentativeSlot']) && !$isExplicitInquiryGlobal) || ($dateFound && $dateFound === $draft['tentativeDate'] && (!$endDateFound || $endDateFound === ($draft['tentativeEndDate'] ?? $draft['tentativeDate'])))) {
                $isConfirmingTentativeDate = true;
            }
        }

        if ($isConfirmingTentativeDate) {
            $draft['active'] = true;
            $draft['startDate'] = $draft['tentativeDate'];
            $draft['endDate'] = $endDateFound ?: ($draft['tentativeEndDate'] ?? $draft['startDate']);
            $isMultiDayConfirm = $draft['endDate'] !== $draft['startDate'];
            $draft['startSlot'] = $slotFound ?: ($draft['tentativeSlot'] ?? ($draft['startSlot'] ?? null));
            if ($isMultiDayConfirm) {
                $draft['endSlot'] = $explicitBothSlots ? $endSlotFound : ($draft['tentativeEndSlot'] ?? ($draft['endSlot'] ?? null));
            } else {
                $draft['endSlot'] = $endSlotFound ?: ($draft['tentativeEndSlot'] ?? ($draft['endSlot'] ?? $draft['startSlot']));
            }
            $draft['slot'] = $draft['startSlot'];
            if (!empty($draft['tentativeStayType'])) {
                $draft['stayType'] = $draft['tentativeStayType'];
            }
            $draft['tentativeDate'] = null;
            $draft['tentativeSlot'] = null;
            $draft['tentativeEndDate'] = null;
            $draft['tentativeEndSlot'] = null;
            $draft['tentativeStayType'] = null;
            if (empty($draft['startSlot']) || ($isMultiDayConfirm && empty($draft['endSlot']))) {
                $draft['step'] = 'date_slot';
            } elseif (empty($draft['amenities']) && empty($draft['amenity'])) {
                $draft['step'] = 'amenity';
            }
        } elseif ($dateFound) {
            // Only treat as tentative if user is explicitly asking a question/availability without giving a direct booking/date+session
            $isExplicitInquiry = $isExplicitInquiryGlobal && !$slotFound;
            $isExplicitConfirm = !$isExplicitInquiry
                || $hasAffirmation
                || ($isAffirmingNextYear && ($slotFound || !empty($draft['tentativeSlot']) || $hasAffirmation))
                || (bool) preg_match('/(?:confirm(?:ed)?|lock\s+in|definitely|let\'?s\s+go\s+with|i\s+choose|book|reserve|pa-?book|gusto\s+(?:ko|kami)\s+mag-?book)\b/i', $msgLower)
                || $hasAmenityMention;

            $resolvedEndDate = $endDateFound ?: $dateFound;
            $isMultiDayRange = $resolvedEndDate !== $dateFound;

            if ($isExplicitConfirm) {
                $draft['active'] = true;
                $draft['startDate'] = $dateFound;
                $draft['endDate'] = $resolvedEndDate;
                $draft['startSlot'] = $slotFound ?: ($draft['tentativeSlot'] ?? ($draft['startSlot'] ?? null));
                if ($isMultiDayRange) {
                    $draft['endSlot'] = $explicitBothSlots ? $endSlotFound : ($draft['tentativeEndSlot'] ?? ($draft['endSlot'] ?? null));
                } else {
                    $draft['endSlot'] = $endSlotFound ?: ($draft['tentativeEndSlot'] ?? ($draft['endSlot'] ?? $draft['startSlot']));
                }
                $draft['slot'] = $draft['startSlot'];
                $draft['tentativeDate'] = null;
                $draft['tentativeEndDate'] = null;
                $draft['tentativeSlot'] = null;
                $draft['tentativeEndSlot'] = null;

                // Ensure amenity prices reflect the full date range and slot span
                if (!empty($draft['amenities']) && !empty($draft['startSlot'])) {
                    foreach ($draft['amenities'] as &$amItem) {
                        $amModel = !empty($amItem['id']) ? Amenity::find($amItem['id']) : null;
                        if ($amModel) {
                            $amItem['price'] = $this->computeAmenityRangePrice(
                                $amModel,
                                $draft['startDate'],
                                $draft['endDate'],
                                $draft['startSlot'],
                                $draft['endSlot'] ?: $draft['startSlot']
                            );
                        }
                    }
                    unset($amItem);
                    $draft['amenity'] = $draft['amenities'][0];
                }

                if (empty($draft['startSlot']) || ($isMultiDayRange && empty($draft['endSlot']))) {
                    $draft['step'] = 'date_slot';
                } elseif (empty($draft['amenities']) && empty($draft['amenity'])) {
                    $draft['step'] = 'amenity';
                } else {
                    $draft['step'] = 'guest_info';
                }
            } else {
                // Tentative proposal / inquiry: DO NOT record into startDate yet!
                $draft['active'] = true;
                $draft['tentativeDate'] = $dateFound;
                $draft['tentativeEndDate'] = $resolvedEndDate;
                $draft['tentativeSlot'] = $slotFound ?: ($draft['tentativeSlot'] ?? null);
                $draft['tentativeEndSlot'] = $isMultiDayRange
                    ? ($explicitBothSlots ? $endSlotFound : ($draft['tentativeEndSlot'] ?? null))
                    : ($endSlotFound ?: ($draft['tentativeEndSlot'] ?? $draft['tentativeSlot']));
                if ($slotFound) {
                    $draft['startSlot'] = $slotFound;
                    $draft['endSlot'] = $isMultiDayRange ? ($explicitBothSlots ? $endSlotFound : null) : ($endSlotFound ?: $slotFound);
                    $draft['slot'] = $slotFound;
                }
                if (empty($draft['startDate'])) {
                    $draft['step'] = 'date_slot';
                }
            }
        } elseif ($slotFound && !empty($draft['startDate'])) {
            $isMultiDayActive = !empty($draft['endDate']) && $draft['endDate'] !== $draft['startDate'];
            if ($isMultiDayActive && !empty($draft['startSlot']) && empty($draft['endSlot']) && !$explicitBothSlots) {
                // Guest is answering the Check-Out session question!
                $draft['endSlot'] = $singleSlotMentioned ?: $slotFound;
            } else {
                $draft['startSlot'] = $slotFound;
                $draft['endSlot'] = $isMultiDayActive ? ($explicitBothSlots ? $endSlotFound : null) : ($endSlotFound ?: $slotFound);
                $draft['slot'] = $slotFound;
            }
            if (!empty($draft['amenities'])) {
                foreach ($draft['amenities'] as &$amItem) {
                    $amModel = !empty($amItem['id']) ? Amenity::find($amItem['id']) : null;
                    if ($amModel) {
                        $amItem['price'] = $this->computeAmenityRangePrice(
                            $amModel,
                            $draft['startDate'],
                            $draft['endDate'] ?? $draft['startDate'],
                            $draft['startSlot'],
                            $draft['endSlot'] ?: $draft['startSlot']
                        );
                    }
                }
                unset($amItem);
                $draft['amenity'] = $draft['amenities'][0];
            }
        } elseif ($slotFound && !empty($draft['tentativeDate'])) {
            $isMultiDayTentative = !empty($draft['tentativeEndDate']) && $draft['tentativeEndDate'] !== $draft['tentativeDate'];
            $draft['tentativeSlot'] = $slotFound;
            $draft['tentativeEndSlot'] = $isMultiDayTentative ? ($explicitBothSlots ? $endSlotFound : null) : ($endSlotFound ?: $slotFound);
            $draft['startSlot'] = $slotFound;
            $draft['endSlot'] = $draft['tentativeEndSlot'];
            $draft['slot'] = $slotFound;
        } elseif ($slotFound) {
            $draft['startSlot'] = $slotFound;
            $draft['endSlot'] = $endSlotFound ?: $slotFound;
            $draft['slot'] = $slotFound;
            $draft['tentativeSlot'] = $slotFound;
        }

        // 3. Amenity handling (Make sure before recording, support multiple amenities, removals, additions, switches!)
        $isProvidingContactOrGuestDetail = in_array($draft['step'] ?? '', ['guest_info', 'payment'], true)
            && !empty($draft['amenities'])
            && !preg_match('/\b(?:cottage|payag|a-?house|ahouse|function\s*hall|hall|room|unit|change|switch|swap|replace|remove|drop|add\s+more|another\s+amenity)\b/i', $msgLower);

        $userAmenityActions = $isProvidingContactOrGuestDetail
            ? ['is_swap' => false, 'swap_from' => null, 'swap_to' => null, 'removed' => [], 'wanted' => [], 'is_add' => false, 'is_switch' => false, 'is_keep_only' => false, 'is_category_only' => false]
            : $this->extractAmenityActionsFromMessage($userMessage, $draft, $history);

        if ($isProvidingContactOrGuestDetail) {
            $draft['tentativeAmenity'] = null;
            $draft['tentativeAmenities'] = null;
            $draft['tentativeCategory'] = null;
        }

        // 3.0 If user explicitly requested a 1-to-1 swap (e.g. "change payag 6 into payag 4", "replace payag 6 with payag 4")
        if ($userAmenityActions['is_swap'] && $userAmenityActions['swap_from'] && $userAmenityActions['swap_to']) {
            $fromId = (string) $userAmenityActions['swap_from']->id;
            $toModel = $userAmenityActions['swap_to'];
            $schedStart = $draft['startDate'] ?? ($draft['tentativeDate'] ?? null);
            $schedEnd = $draft['endDate'] ?? ($draft['tentativeEndDate'] ?? $schedStart);
            $schedStartSlot = $draft['startSlot'] ?? ($draft['tentativeSlot'] ?? 'Daytime');
            $schedEndSlot = $draft['endSlot'] ?? ($draft['tentativeEndSlot'] ?? $schedStartSlot);
            $price = $schedStart
                ? $this->computeAmenityRangePrice($toModel, $schedStart, $schedEnd, $schedStartSlot, $schedEndSlot)
                : ($schedStartSlot === 'Nighttime' ? (float) ($toModel->nighttime_price ?? 0) : (float) ($toModel->daytime_price ?? 0));
            $newItem = [
                'id' => (string) $toModel->id,
                'name' => $toModel->amenities_name,
                'price' => $price,
                'daytime_price' => (float) ($toModel->daytime_price ?? 0),
                'nighttime_price' => (float) ($toModel->nighttime_price ?? 0),
                'minimum_capacity' => (int) ($toModel->minimum_capacity ?? 1),
                'maximum_capacity' => (int) ($toModel->maximum_capacity ?? 10),
            ];

            $draft['active'] = true;
            if (!empty($draft['amenities'])) {
                $swapped = false;
                $alreadyHasTo = false;
                foreach ($draft['amenities'] as $idx => $existing) {
                    if ((string)($existing['id'] ?? '') === (string)$toModel->id) {
                        $alreadyHasTo = true;
                    }
                    if ((string)($existing['id'] ?? '') === $fromId || stripos($existing['name'] ?? '', $userAmenityActions['swap_from']->amenities_name) !== false) {
                        $draft['amenities'][$idx] = $newItem;
                        $swapped = true;
                        break;
                    }
                }
                if (!$swapped && !$alreadyHasTo) {
                    $draft['amenities'][] = $newItem;
                }
            } else {
                $draft['amenities'] = [$newItem];
            }
            // Deduplicate amenities by ID so a swap/replace never creates 2x of the same unit
            $seenAmIds = [];
            $draft['amenities'] = array_values(array_filter($draft['amenities'], function ($am) use (&$seenAmIds) {
                $idKey = (string) ($am['id'] ?? ($am['name'] ?? ''));
                if ($idKey === '' || in_array($idKey, $seenAmIds, true)) {
                    return false;
                }
                $seenAmIds[] = $idKey;
                return true;
            }));
            $draft['amenity'] = $draft['amenities'][0] ?? null;
            $draft['tentativeAmenities'] = null;
            $draft['tentativeAmenity'] = null;
        } else {
            // 3.1 If user explicitly requested removing / dropping / cancelling amenities
            if (!empty($userAmenityActions['removed']) && !empty($draft['amenities'])) {
                $removedIds = array_map(fn($m) => (string) $m->id, $userAmenityActions['removed']);
                $draft['amenities'] = array_values(array_filter(
                    $draft['amenities'],
                    fn($am) => !in_array((string)($am['id'] ?? ''), $removedIds)
                ));
                if (!empty($draft['tentativeAmenities'])) {
                    $removedNames = array_map(fn($m) => strtolower($m->amenities_name), $userAmenityActions['removed']);
                    $draft['tentativeAmenities'] = array_values(array_filter(
                        $draft['tentativeAmenities'],
                        fn($tn) => !in_array(strtolower($tn), $removedNames)
                    ));
                    $draft['tentativeAmenity'] = implode(', ', $draft['tentativeAmenities']);
                }
                if (empty($draft['amenities'])) {
                    $draft['amenity'] = null;
                    $draft['step'] = 'amenity';
                } else {
                    $draft['amenity'] = $draft['amenities'][0];
                }
            }

            $newAmenityItems = [];
            $schedStart = $draft['startDate'] ?? ($draft['tentativeDate'] ?? null);
            $schedEnd = $draft['endDate'] ?? ($draft['tentativeEndDate'] ?? $schedStart);
            $schedStartSlot = $draft['startSlot'] ?? ($draft['tentativeSlot'] ?? 'Daytime');
            $schedEndSlot = $draft['endSlot'] ?? ($draft['tentativeEndSlot'] ?? $schedStartSlot);
            foreach ($userAmenityActions['wanted'] as $am) {
                $price = $schedStart
                    ? $this->computeAmenityRangePrice($am, $schedStart, $schedEnd, $schedStartSlot, $schedEndSlot)
                    : ($schedStartSlot === 'Nighttime' ? (float) ($am->nighttime_price ?? 0) : (float) ($am->daytime_price ?? 0));
                $newAmenityItems[] = [
                    'id' => (string) $am->id,
                    'name' => $am->amenities_name,
                    'price' => $price,
                    'daytime_price' => (float) ($am->daytime_price ?? 0),
                    'nighttime_price' => (float) ($am->nighttime_price ?? 0),
                    'minimum_capacity' => (int) ($am->minimum_capacity ?? 1),
                    'maximum_capacity' => (int) ($am->maximum_capacity ?? 10),
                ];
            }

            if (!empty($draft['pastDateClarification']['recordedDateExpired'])) {
                $draft['amenities'] = [];
                $draft['amenity'] = null;
                $draft['tentativeAmenities'] = null;
                $draft['tentativeAmenity'] = null;
                $newAmenityItems = [];
            }

            $draft['_ask_replace_clarification'] = false;

            // 3.15 Resolve pending replace clarification ("all" vs specific existing amenity)
            if (!empty($draft['pendingReplaceTarget']) && !empty($draft['amenities'])) {
                $targetReplacement = $draft['pendingReplaceTarget'];
                $wantsReplaceAllClar = (bool) preg_match('/\b(?:all|all\s+of\s+them|them\s+all|everything|tanan|lahat)\b/i', $msgLower);
                $namedExistingToReplace = [];
                foreach ($draft['amenities'] as $exIdx => $exAm) {
                    $exName = strtolower($exAm['name'] ?? '');
                    $exClean = preg_replace('/[-\s]/', '', $exName);
                    $msgClean = preg_replace('/[-\s]/', '', $msgLower);
                    if ($exClean !== '' && str_contains($msgClean, $exClean)) {
                        $namedExistingToReplace[] = (string) ($exAm['id'] ?? $exIdx);
                    }
                }
                if ($wantsReplaceAllClar) {
                    $draft['amenities'] = $targetReplacement;
                    $draft['amenity'] = $draft['amenities'][0] ?? null;
                    $draft['pendingReplaceTarget'] = null;
                    $draft['_amenity_changed_in_turn'] = true;
                    $newAmenityItems = [];
                } elseif (!empty($namedExistingToReplace)) {
                    $kept = array_values(array_filter($draft['amenities'], fn($am) => !in_array((string)($am['id'] ?? ''), $namedExistingToReplace, true)));
                    foreach ($targetReplacement as $repItem) {
                        $exists = false;
                        foreach ($kept as $kItem) {
                            if ((string)($kItem['id'] ?? '') === (string)($repItem['id'] ?? '')) {
                                $exists = true;
                                break;
                            }
                        }
                        if (!$exists) {
                            $kept[] = $repItem;
                        }
                    }
                    $draft['amenities'] = $kept;
                    $draft['amenity'] = $draft['amenities'][0] ?? null;
                    $draft['pendingReplaceTarget'] = null;
                    $draft['_amenity_changed_in_turn'] = true;
                    $newAmenityItems = [];
                }
            }

            if (!empty($newAmenityItems)) {
                $isCategoryOnly = (bool) ($userAmenityActions['is_category_only'] ?? false);
                $isExplicitAdd = $userAmenityActions['is_add'];
                $isExplicitSwitch = $userAmenityActions['is_switch'] || $userAmenityActions['is_keep_only'] || (!empty($userAmenityActions['removed']) && !empty($userAmenityActions['wanted']));
                $isExplicitInquiry = (bool) preg_match('/\b(?:think|better|right\??|what\s+about|how\s+about|is\s+it\s+good|availab|pwede\s+ba|pwede\s+kaha|magkano|how\s+much|pila|unsa|ano|\?|siguro|tingin\s+mo|nindot\s+ba|maybe)\b/i', $msgLower)
                    && !$isExplicitAdd && !$isExplicitSwitch;
                $isExplicitConfirm = (bool) preg_match('/\b(?:yes|sure|reserve|book|want|i\s+want|we\s+want|give\s+me|pick|select|avail|choose|i\'?ll\s+take|i\s+will\s+take|let\'?s\s+go\s+with|confirm(?:ed)?|kunin\s+ko|i-?reserve|kuhaon|pilion|lock\s+in|okay\s+with|ok\s+with|fine\s+with|prefer|good\s+with|i\'?m\s+good|im\s+good|i\'?m\s+ok|im\s+ok|i\'?m\s+okay|im\s+okay)\b/i', $msgLower);
                $isAnsweringAmenityPrompt = ($draft['step'] ?? '') === 'amenity' || !empty($draft['startDate']) || !empty($draft['tentativeDate']);

                $isTentativeAmenity = $isCategoryOnly || $isExplicitInquiry || (!$isExplicitConfirm && !$isAnsweringAmenityPrompt && !$isExplicitAdd && !$isExplicitSwitch);

                if ($isCategoryOnly) {
                    $catLabel = $userAmenityActions['category_label'] ?? $newAmenityItems[0]['name'];
                    $draft['active'] = true;
                    $draft['tentativeCategory'] = $catLabel;
                    $draft['tentativeAmenity'] = $catLabel;
                    $draft['step'] = 'amenity';
                } elseif ($isTentativeAmenity && !$isExplicitAdd && !$isExplicitSwitch) {
                    $draft['tentativeAmenities'] = array_map(fn($item) => $item['name'], $newAmenityItems);
                    $draft['tentativeAmenity'] = implode(', ', $draft['tentativeAmenities']);
                    $draft['active'] = true;
                } elseif (!empty($draft['amenities']) && ($isExplicitAdd || !empty($draft['amenityConflict']))) {
                    $draft['active'] = true;
                    foreach ($newAmenityItems as $newItem) {
                        $alreadyInList = false;
                        foreach ($draft['amenities'] as $existing) {
                            if ((string)($existing['id'] ?? '') === (string)$newItem['id']) {
                                $alreadyInList = true;
                                break;
                            }
                        }
                        if (!$alreadyInList) {
                            $draft['amenities'][] = $newItem;
                        }
                    }
                    $draft['amenity'] = $draft['amenities'][0];
                    $draft['tentativeAmenity'] = null;
                    $draft['tentativeAmenities'] = null;
                    $draft['tentativeCategory'] = null;
                    $draft['pendingReplaceTarget'] = null;
                    $draft['_amenity_changed_in_turn'] = true;
                } elseif (!empty($draft['amenities']) && $isExplicitSwitch) {
                    $wantsReplaceAll = (bool) preg_match('/\b(?:replace\s+all|all\s+of\s+them|them\s+all|everything|keep\s+only|just\s+keep|only\s+want|tanan|lahat)\b/i', $msgLower);
                    if ($wantsReplaceAll || count($draft['amenities']) === 1) {
                        $draft['active'] = true;
                        $draft['amenities'] = $newAmenityItems;
                        $draft['amenity'] = $newAmenityItems[0];
                        $draft['tentativeAmenity'] = null;
                        $draft['tentativeAmenities'] = null;
                        $draft['tentativeCategory'] = null;
                        $draft['pendingReplaceTarget'] = null;
                        $draft['_amenity_changed_in_turn'] = true;
                    } else {
                        // Multiple existing amenities and ambiguous replace/switch: ask clarification without wiping!
                        $draft['pendingReplaceTarget'] = $newAmenityItems;
                        $draft['_ask_replace_clarification'] = true;
                    }
                } elseif (!empty($draft['amenities'])) {
                    // Existing amenities present without explicit add or replace-all: ask clarification instead of wiping
                    $draft['pendingReplaceTarget'] = $newAmenityItems;
                    $draft['_ask_replace_clarification'] = true;
                } else {
                    $draft['active'] = true;
                    $draft['amenities'] = $newAmenityItems;
                    $draft['amenity'] = $newAmenityItems[0];
                    $draft['tentativeAmenity'] = null;
                    $draft['tentativeAmenities'] = null;
                    $draft['tentativeCategory'] = null;
                    if (empty($draft['guest']['name']) || empty($draft['guest']['phone']) || empty($draft['guest']['email']) || empty($draft['guest']['guests_count'])) {
                        $draft['step'] = 'guest_info';
                    }
                }
            } elseif (!empty($draft['tentativeAmenities']) || !empty($draft['tentativeAmenity']) || !empty($draft['tentativeCategory'])) {
                $isAgreeToView = (bool) preg_match('/(?:show|view|pakita|patingin)/i', $msgLower);
                $isAddConfirm = (bool) preg_match('/\b(?:add(?:\s+it)?|yes\s+add|dugang|dagdag|both|together)\b/i', $msgLower) && !$isAgreeToView;
                $isSwitchConfirm = (bool) preg_match('/\b(?:switch(?:\s+to\s+it)?|change(?:\s+to\s+it)?|palit|replace|instead)\b/i', $msgLower) && !$isAgreeToView;
                $isSlotSelection = (bool) $slotFound && empty($dateFound);
                $isDateSelection = !empty($dateFound);
                $hasPhoneInMessage = (bool) preg_match('/(?:(?:\+?63\s*|0)?(9\d{2}[\s\-]?\d{3}[\s\-]?\d{4}|9\d{9}))/i', $userMessage);
                $hasEmailInMessage = (bool) preg_match('/\b([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})\b/', $userMessage);
                $hasAffirmation = (bool) preg_match('/\b(?:yes+|yes\s+yes|yes+\s+yes+|yep|yeah|yea|yup|yeap|sure|surely|ok(?:ay)?|k|okie|alright|all\s+right|good|that\'?s\s+good|sounds?\s+good|looks?\s+good|all\s+good|great|nice|perfect|sige|sige\s+sige|cge|cge\s+cge|ge|g|oo|oo\s+oo|opo|proceed|reserve(?:\s+both|\s+it)?|book(?:\s+both|\s+it)?|both|yes\s+both|confirm(?:ed)?|let\'?s\s+go|go\s+with|go|go\s+ahead|i\'?ll\s+take|we\'?ll\s+take|kunin\s+ko|kuhaon|pilion|lock\s+in|locked\s*in|correct|right|exactly|pwede|can\s+u\s+set\s+it\s+up(?:\s+now)?|can\s+you\s+set\s+it\s+up(?:\s+now)?|set\s+it\s+up(?:\s+now)?|set\s+this\s+up|please\s+do|let\'?s\s+do\s+(?:that|it)|make\s+the\s+reservation)\b/i', $msgLower);
                $isAskingSuggestion = (bool) preg_match('/(?:suggest|recommend|rekomenda|bagay|swak|what\s+(?:should|can)\s+i\s+(?:book|choose|pick)|unsa\s+(?:ang\s+)?(?:nindot|bagay)|which\s+(?:amenit|cottage|payag|hut|house))/i', $msgLower);

                $isGeneralConfirm = ($hasAffirmation || $isSlotSelection || $isDateSelection || $hasPhoneInMessage || $hasEmailInMessage) && !$isAgreeToView && !$isAskingSuggestion;

                if ($isAddConfirm || $isSwitchConfirm || $isGeneralConfirm) {
                    if ($slotFound) {
                        $draft['startSlot'] = $slotFound;
                        $draft['endSlot'] = $endSlotFound ?: $slotFound;
                        $draft['slot'] = $slotFound;
                    }
                    $tentativeList = !empty($draft['tentativeAmenities']) && is_array($draft['tentativeAmenities'])
                        ? $draft['tentativeAmenities']
                        : array_map('trim', explode(',', $draft['tentativeAmenity'] ?: ($draft['tentativeCategory'] ?? '')));

                    $resolvedItems = [];
                    $sDate = $draft['startDate'] ?? ($draft['tentativeDate'] ?? now()->toDateString());
                    $eDate = $draft['endDate'] ?? ($draft['tentativeEndDate'] ?? $sDate);
                    $sSlot = $draft['startSlot'] ?? ($draft['tentativeSlot'] ?? 'Daytime');
                    $eSlot = $draft['endSlot'] ?? ($draft['tentativeEndSlot'] ?? $sSlot);
                    foreach ($tentativeList as $tName) {
                        if (empty($tName)) continue;
                        $amenityModel = Amenity::where('status', true)
                            ->where('amenities_name', 'LIKE', "%{$tName}%")
                            ->first();
                        if (!$amenityModel) {
                            $amenityModel = $this->findSingleAmenityFromSnippet($tName);
                        }
                        if ($amenityModel) {
                            $price = $this->computeAmenityRangePrice($amenityModel, $sDate, $eDate, $sSlot, $eSlot);
                            $resolvedItems[] = [
                                'id' => (string) $amenityModel->id,
                                'name' => $amenityModel->amenities_name,
                                'price' => $price,
                                'daytime_price' => (float) ($amenityModel->daytime_price ?? 0),
                                'nighttime_price' => (float) ($amenityModel->nighttime_price ?? 0),
                                'minimum_capacity' => (int) ($amenityModel->minimum_capacity ?? 1),
                                'maximum_capacity' => (int) ($amenityModel->maximum_capacity ?? 10),
                            ];
                        }
                    }

                    if (!empty($resolvedItems)) {
                        $draft['active'] = true;
                        if (!empty($draft['amenities']) && $isAddConfirm) {
                            foreach ($resolvedItems as $newItem) {
                                $alreadyInList = false;
                                foreach ($draft['amenities'] as $existing) {
                                    if ((string)($existing['id'] ?? '') === (string)$newItem['id']) {
                                        $alreadyInList = true;
                                        break;
                                    }
                                }
                                if (!$alreadyInList) {
                                    $draft['amenities'][] = $newItem;
                                }
                            }
                        } else {
                            $draft['amenities'] = $resolvedItems;
                        }
                        $draft['amenity'] = $draft['amenities'][0];
                        $draft['tentativeAmenity'] = null;
                        $draft['tentativeAmenities'] = null;
                        $draft['tentativeCategory'] = null;
                        if (empty($draft['startDate'])) {
                            $draft['step'] = 'date_slot';
                        } elseif (empty($draft['guest']['name']) || empty($draft['guest']['phone']) || empty($draft['guest']['email']) || empty($draft['guest']['guests_count'])) {
                            $draft['step'] = 'guest_info';
                        }
                    }
                }
            }
        }

        // Conversational Memory: Scan and restore proposed amenities, dates, and headcounts from recent assistant proposals in history!
        $this->enrichFromConversationHistory($history, $draft, $userMessage);

        // Also check if tentative guests was set from proactive extraction
        if ($hasAffirmation && !empty($draft['tentativeGuests']) && empty($draft['guest']['guests_count'])) {
            $draft['guest']['guests_count'] = (int) $draft['tentativeGuests'];
            $draft['tentativeGuests'] = null;
        }

        // Check what the previous assistant message actually asked so affirmation only confirms savedGuest when prompted
        $lastAsstContent = '';
        if (!empty($history)) {
            foreach (array_reverse($history) as $turn) {
                if (($turn['role'] ?? '') === 'assistant') {
                    $lastAsstContent = (string) ($turn['content'] ?? ($turn['text'] ?? ''));
                    break;
                }
            }
        }
        $wasAskedConfirmSavedName = (bool) preg_match('/(?:you\s+are|you\'?re|ikaw\s+si|kayo\s+po\s+si).*?(?:right\?|diba\?|tama\s+po\s+ba|same\s+name|give\s+me\s+your\s+(?:full\s+)?name)/i', $lastAsstContent);
        $wasAskedConfirmSavedPhone = (bool) preg_match('/(?:same\s+number|still\s+your\s+mobile|pareho\s+ra\s+gihapon\s+nga\s+mobile|pareho\s+pa\s+rin\s+po\s+bang\s+mobile)/i', $lastAsstContent);
        $wasAskedConfirmSavedEmail = (bool) preg_match('/(?:same\s+email|still\s+your\s+email|pareho\s+ra\s+gihapon\s+nga\s+email|pareho\s+pa\s+rin\s+po\s+bang\s+email)/i', $lastAsstContent);

        if ($wasAskedConfirmSavedName && $hasRejection) {
            $draft['_skip_saved_name'] = true;
        }
        if ($wasAskedConfirmSavedPhone && $hasRejection) {
            $draft['_skip_saved_phone'] = true;
        }
        if ($wasAskedConfirmSavedEmail && $hasRejection) {
            $draft['_skip_saved_email'] = true;
        }

        // Explicit mid-booking field-reset requests (when guest asks to change a field without giving the new value yet)
        $wantsChangeVerb = '(?:change|update|edit|correct|recorrect|fix|replace|palitan|baguhin|ilisi|usba)';
        $wantsChangeDate = (bool) preg_match("/\\b{$wantsChangeVerb}\\s+(?:the\\s+|my\\s+|ang\\s+)?(?:date|petsa|check[\\s-]?in\\s+date)\\b/i", $msgLower);
        $wantsChangeSession = (bool) preg_match("/\\b{$wantsChangeVerb}\\s+(?:the\\s+|my\\s+|ang\\s+)?(?:session|schedule|slot|tour)\\b/i", $msgLower);
        $wantsChangeAmenity = (bool) preg_match("/\\b{$wantsChangeVerb}\\s+(?:the\\s+|my\\s+|ang\\s+)?(?:amenit(?:y|ies)|room|unit)\\b/i", $msgLower);
        $wantsChangePhone = (bool) preg_match("/\\b{$wantsChangeVerb}\\s+(?:the\\s+|my\\s+|ang\\s+)?(?:phone|mobile|number|contact(?:\\s+number)?)\\b/i", $msgLower);
        $wantsChangeEmail = (bool) preg_match("/\\b{$wantsChangeVerb}\\s+(?:the\\s+|my\\s+|ang\\s+)?(?:email|gmail|e-?mail)\\b/i", $msgLower);
        $wantsChangePax = (bool) preg_match("/\\b{$wantsChangeVerb}\\s+(?:the\\s+|my\\s+|ang\\s+)?(?:pax|guests?|headcount|number\\s+of\\s+guests?)\\b/i", $msgLower);

        if ($wantsChangeDate && !$dateFound && !empty($draft['startDate'])) {
            $draft['startDate'] = null;
            $draft['endDate'] = null;
            $draft['tentativeDate'] = null;
            $draft['tentativeEndDate'] = null;
            $draft['_date_changed_in_turn'] = true;
        }
        if ($wantsChangeSession && !$slotFound && !empty($draft['startSlot'])) {
            $draft['startSlot'] = null;
            $draft['endSlot'] = null;
            $draft['slot'] = null;
            $draft['tentativeSlot'] = null;
            $draft['tentativeEndSlot'] = null;
            $draft['_session_changed_in_turn'] = true;
        }
        if ($wantsChangeAmenity && empty($userAmenityActions['wanted']) && !$userAmenityActions['is_swap'] && !empty($draft['amenities'])) {
            $draft['amenities'] = [];
            $draft['amenity'] = null;
            $draft['tentativeAmenity'] = null;
            $draft['tentativeAmenities'] = null;
            $draft['_amenity_changed_in_turn'] = true;
        }

        // 4. Secretly extract guest details (phone, email, name, guests_count)
        // 4.1 Phone (Strictly accepts ONLY 11-digit numbers starting with 09, rejecting dummy/fake numbers)
        $rejectedFakePhone = false;
        $phoneExtractedInTurn = false;
        if (preg_match('/\b(09\d{2}[\s\-]?\d{3}[\s\-]?\d{4}|09\d{9})\b/', $userMessage, $pMatch)) {
            $cleanDigits = preg_replace('/\D/', '', $pMatch[1]);
            if (preg_match('/^09\d{9}$/', $cleanDigits)) {
                $dummyPhones = [
                    '09123456789', '09123456780', '09987654321', '09876543210',
                    '09012345678', '09123123123', '09998887777', '09112223333',
                ];
                if (preg_match('/^09(\d)\1{8}$/', $cleanDigits) || in_array($cleanDigits, $dummyPhones, true)) {
                    $rejectedFakePhone = true;
                } else {
                    $draft['guest']['phone'] = $cleanDigits;
                    $phoneExtractedInTurn = true;
                }
            } else {
                $rejectedFakePhone = true;
            }
        } elseif ($wantsChangePhone && !empty($draft['guest']['phone'])) {
            $draft['guest']['phone'] = '';
            $draft['_skip_saved_phone'] = true;
            $draft['_guest_changed_in_turn'] = 'phone';
        } elseif (($draft['guest_field'] ?? '') === 'phone' && preg_match('/\d{4,}/', $userMessage) && !$dateFound && !$slotFound) {
            $rejectedFakePhone = true;
        } elseif (empty($draft['guest']['phone']) && !empty($draft['savedGuest']['phone']) && $wasAskedConfirmSavedPhone && $hasAffirmation && !$hasRejection) {
            $savedPh = preg_replace('/\D/', '', (string) $draft['savedGuest']['phone']);
            if (preg_match('/^09\d{9}$/', $savedPh)) {
                $draft['guest']['phone'] = $savedPh;
                $phoneExtractedInTurn = true;
            }
        }

        // 4.2 Email (rejects fake/placeholder domains or local parts)
        $hadEmailBefore = !empty($draft['guest']['email']);
        $emailExtractedInThisTurn = false;
        $rejectedFakeEmail = false;
        if (preg_match('/\b([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})\b/', $userMessage, $eMatch)) {
            $candidateEmail = strtolower(trim($eMatch[1]));
            [$localPart, $emailDomain] = array_pad(explode('@', $candidateEmail, 2), 2, '');
            $dummyDomains = [
                'example.com', 'example.org', 'example.net', 'test.com', 'fake.com',
                'sample.com', 'domain.com', 'email.com', 'mailinator.com', 'tempmail.com',
                '10minutemail.com', 'yopmail.com', 'guerrillamail.com', 'asdf.com',
                'none.com', 'xyz.com', 'invalid.com',
            ];
            $dummyLocals = ['test', 'fake', 'sample', 'dummy', 'asdf', 'none', 'example', 'na'];
            if (in_array($emailDomain, $dummyDomains, true) || in_array($localPart, $dummyLocals, true)) {
                $rejectedFakeEmail = true;
            } else {
                $draft['guest']['email'] = $candidateEmail;
                $emailExtractedInThisTurn = true;
            }
        } elseif ($wantsChangeEmail && !empty($draft['guest']['email'])) {
            $draft['guest']['email'] = '';
            $draft['_skip_saved_email'] = true;
            $draft['_guest_changed_in_turn'] = 'email';
        } elseif (($draft['guest_field'] ?? '') === 'email' && !$hasAffirmation && !$hasRejection && !$slotFound && !$dateFound && !$hasAmenityMention && !$wantsChangeDate && !$wantsChangeSession && !$wantsChangeAmenity && !$wantsChangePhone && !$wantsChangePax && !$phoneExtractedInTurn && trim($userMessage) !== '') {
            $rejectedFakeEmail = true;
        } elseif (empty($draft['guest']['email']) && !empty($draft['savedGuest']['email']) && $wasAskedConfirmSavedEmail && $hasAffirmation && !$hasRejection) {
            $draft['guest']['email'] = trim((string) $draft['savedGuest']['email']);
            $emailExtractedInThisTurn = true;
        }
        $draft['_rejected_fake_phone'] = $rejectedFakePhone;
        $draft['_rejected_fake_email'] = $rejectedFakeEmail;

        // 4.3 Headcount / Pax
        $hadGuestsCountBefore = !empty($draft['guest']['guests_count']);
        $wordNumbers = [
            'usa' => 1, 'isa' => 1, 'solo' => 1,
            'duha' => 2, 'dalawa' => 2,
            'tulo' => 3, 'tatlo' => 3,
            'upat' => 4, 'apat' => 4,
            'lima' => 5,
            'unom' => 6, 'anim' => 6,
            'pito' => 7,
            'walo' => 8,
            'siyam' => 9,
            'napulo' => 10, 'sampu' => 10,
        ];

        $msgWithoutPhone = preg_replace('/(?:\+?63|0)?9\d{2}[\s\-\.]?\d{3}[\s\-\.]?\d{4}|(?:\+?63|0)?9\d{9}/', ' ', $userMessage);
        $msgWithoutPhone = preg_replace('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', ' ', $msgWithoutPhone);
        $isAskingGuestsCount = ($draft['guest_field'] ?? '') === 'guests_count';
        $hasExplicitPaxWord = false;
        if (preg_match('/\b(?:it\'?s|its|we\s*are|kami|mi|kaming|just|only|around)?\s*(\d{1,3})\s*(?:guests?|pax|people|persons|katao|ka\s*tao|ka\s*tawo|kabuok)?\b/i', $msgWithoutPhone, $paxMatch)) {
            $paxVal = (int) $paxMatch[1];
            $hasExplicitPaxWord = (bool) preg_match('/\b(?:guests?|pax|people|persons|katao|ka\s*tao|ka\s*tawo|kabuok|it\'?s|its|we\s*are|kami|mi)\b/i', $userMessage);
            // Accept standalone number ONLY when we actually asked for guests_count (after email was already recorded in a prior turn), or when an explicit pax word is given
            if ($paxVal >= 1 && $paxVal <= 200 && ($hasExplicitPaxWord || ($hadEmailBefore && !$emailExtractedInThisTurn && $isAskingGuestsCount))) {
                $draft['guest']['guests_count'] = $paxVal;
            }
        } elseif (preg_match('/\b(?:just\s+me|solo|ako\s*lang|only\s+me|just\s+1|1\s+person|1\s+pax)\b/i', $msgLower)) {
            $hasExplicitPaxWord = true;
            $draft['guest']['guests_count'] = 1;
        } elseif (preg_match('/\b(isa|usa|duha|dalawa|tulo|tatlo|upat|apat|lima|unom|anim|pito|walo|siyam|napulo|sampu)\b/i', $msgLower, $wMatch)) {
            $wordKey = strtolower($wMatch[1]);
            $hasExplicitPaxWord = (bool) preg_match('/\b(?:kami|mi|tawo|tao|pax|guests?|katao)\b/i', $msgLower);
            if (isset($wordNumbers[$wordKey]) && ($hasExplicitPaxWord || ($hadEmailBefore && !$emailExtractedInThisTurn && $isAskingGuestsCount))) {
                $draft['guest']['guests_count'] = $wordNumbers[$wordKey];
            }
        }

        // Guard: If email was not provided yet and guests_count was not established previously or from conversation history,
        // prevent accidental number extraction from premature user messages
        if (!$hadGuestsCountBefore && empty($draft['guest']['email']) && !empty($draft['guest']['guests_count']) && empty($hasExplicitPaxWord)) {
            $draft['guest']['guests_count'] = null;
        }

        // 4.4 Name (Strictly only when asked or explicitly introduced, never from random words or phrases)
        if (!empty($draft['guest']['name']) && $this->isConversationalWordOrPhrase($draft['guest']['name'])) {
            $draft['guest']['name'] = null;
        }

        $candName = $this->extractPersonNameFromMessage($userMessage, $draft, $history);
        $isExplicitNameChange = (bool) preg_match('/\b(?:(?:change|update|edit|correct|recorrect|fix|replace|palitan|baguhin|ilisi|usba)\s+(?:the\s+|my\s+|ang\s+)?(?:name|ngalan|pangalan)|wrong\s+name|misspelled\s+(?:my\s+)?name|my\s+name\s+is(?:\s+actually)?|actually,?\s+(?:my\s+name\s+is|i\'?m|i\s+am)|call\s+me|ako\s*(?:po)?\s*(?:diay)?\s+si|pangalan\s*ko\s*(?:ay|si)|ngalan\s*nako\s*(?:kay|si))\b/i', $msgLower);
        $rejectedInvalidName = false;
        if ($candName !== null && (empty($draft['guest']['name']) || $isExplicitNameChange)) {
            $draft['guest']['name'] = $candName;
        } elseif ($isExplicitNameChange && $candName === null && !empty($draft['guest']['name'])) {
            // Guest asked to change/correct their name without providing the new name yet
            $draft['guest']['name'] = '';
            $draft['step'] = 'guest_info';
            $draft['guest_field'] = 'name';
        } elseif (empty($draft['guest']['name']) && !empty($draft['savedGuest']['name']) && $wasAskedConfirmSavedName && $hasAffirmation && !$hasRejection) {
            $draft['guest']['name'] = trim((string) $draft['savedGuest']['name']);
        } elseif (($draft['guest_field'] ?? '') === 'name' && empty($draft['guest']['name']) && !$hasAffirmation && !$hasRejection && trim($userMessage) !== '') {
            $rejectedInvalidName = true;
        }
        $draft['_rejected_invalid_name'] = $rejectedInvalidName;

        // Preserve / promote stored session slot if startDate is set
        if (!empty($draft['startDate']) && empty($draft['startSlot'])) {
            if (!empty($draft['tentativeSlot'])) {
                $draft['startSlot'] = $draft['tentativeSlot'];
                $draft['slot'] = $draft['tentativeSlot'];
            } elseif (!empty($draft['slot'])) {
                $draft['startSlot'] = $draft['slot'];
            } elseif (($draft['stayType'] ?? '') === 'wholeday') {
                $draft['startSlot'] = 'Daytime';
                $draft['endSlot'] = 'Nighttime';
                $draft['slot'] = 'Daytime';
            }
        }
        if (!empty($draft['startDate']) && !empty($draft['startSlot']) && empty($draft['endSlot']) && ($draft['endDate'] ?? $draft['startDate']) === $draft['startDate']) {
            $draft['endSlot'] = $draft['tentativeEndSlot'] ?? $draft['startSlot'];
        }

        $hasExplicitScheduleCorrection = (bool) preg_match('/\b(?:change|update|switch|instead|not\s+(?:day|daytime|night|nighttime|overnight|whole)|forgot|actually)\b/i', $msgLower);
        $draft['_session_changed_in_turn'] = !empty($draft['_session_changed_in_turn'])
            || (bool) ($slotFound && (
                ($draft['startSlot'] ?? null) !== $prevStartSlot
                || ($draft['endSlot'] ?? null) !== $prevEndSlot
                || ($hasExplicitScheduleCorrection && (!empty($draft['amenities']) || !empty($draft['guest']['name']) || in_array($draft['step'] ?? '', ['guest_info', 'payment', 'amenity'], true)))
            ));
        $draft['_date_changed_in_turn'] = !empty($draft['_date_changed_in_turn'])
            || (bool) ($dateFound && (
                ($draft['startDate'] ?? null) !== $prevStartDate
                || ($draft['endDate'] ?? null) !== $prevEndDate
                || ($hasExplicitScheduleCorrection && (!empty($draft['amenities']) || !empty($draft['guest']['name']) || in_array($draft['step'] ?? '', ['guest_info', 'payment'], true)))
            ));
        $newAmenitiesJson = json_encode(array_map(fn($a) => $a['id'] ?? $a['name'] ?? '', $draft['amenities'] ?? []));
        $draft['_amenity_changed_in_turn'] = !empty($draft['_amenity_changed_in_turn'])
            || ($prevAmenitiesJson !== '[]' && $newAmenitiesJson !== $prevAmenitiesJson)
            || (!empty($draft['guest']['name']) && ($userAmenityActions['is_swap'] || $userAmenityActions['is_switch'] || $userAmenityActions['is_add'] || !empty($userAmenityActions['removed'])));
        if (empty($draft['_guest_changed_in_turn'])) {
            if (($prevName !== '' && ($draft['guest']['name'] ?? '') !== $prevName) || ($isExplicitNameChange && $candName !== null && $prevName !== '')) {
                $draft['_guest_changed_in_turn'] = 'name';
            } elseif (($prevPhone !== '' && ($draft['guest']['phone'] ?? '') !== $prevPhone) || ($wantsChangePhone && $phoneExtractedInTurn && $prevPhone !== '')) {
                $draft['_guest_changed_in_turn'] = 'phone';
            } elseif (($prevEmail !== '' && ($draft['guest']['email'] ?? '') !== $prevEmail) || ($wantsChangeEmail && $emailExtractedInThisTurn && $prevEmail !== '')) {
                $draft['_guest_changed_in_turn'] = 'email';
            } elseif (($prevPax !== null && ($draft['guest']['guests_count'] ?? null) !== $prevPax) || ($wantsChangePax && ($draft['guest']['guests_count'] ?? null) !== null && $prevPax !== null)) {
                $draft['_guest_changed_in_turn'] = 'guests_count';
            }
        }
        if ($wantsChangePax && ($draft['guest']['guests_count'] ?? null) === $prevPax && !empty($draft['guest']['guests_count'])) {
            $draft['guest']['guests_count'] = null;
            $draft['_guest_changed_in_turn'] = 'guests_count';
        }

        // 4.5 Step determination (Proceeds to payment strictly when all processes are complete)
        if (empty($draft['amenities']) || !empty($draft['tentativeAmenity']) || !empty($draft['tentativeAmenities']) || !empty($draft['tentativeCategory'])) {
            $draft['step'] = 'amenity';
            unset($draft['guest_field']);
        } elseif (empty($draft['startDate']) || empty($draft['startSlot']) || !empty($draft['tentativeDate'])) {
            $draft['step'] = 'date_slot';
            unset($draft['guest_field']);
        } elseif (empty($draft['guest']['name'])) {
            $draft['step'] = 'guest_info';
            $draft['guest_field'] = 'name';
        } elseif (empty($draft['guest']['phone'])) {
            $draft['step'] = 'guest_info';
            $draft['guest_field'] = 'phone';
        } elseif (empty($draft['guest']['email'])) {
            $draft['step'] = 'guest_info';
            $draft['guest_field'] = 'email';
        } elseif (empty($draft['guest']['guests_count'])) {
            $draft['step'] = 'guest_info';
            $draft['guest_field'] = 'guests_count';
        } else {
            $draft['step'] = 'payment';
            unset($draft['guest_field']);
        }

        // 4.6 Function Hall Sanity Guardrail: Function Hall is strictly for 15+ pax.
        // If the user is a couple, girlfriend/boyfriend, or specifies <= 4 pax, purge Function Hall!
        $isCoupleOrSmallGroup = (bool) preg_match('/\b(?:couple|mag-?asawa|magkasintahan|girlfriend|boyfriend|gf|bf|wife|husband|partner|asawa|uyab|pares)\b/i', $userMessage)
            || (preg_match('/(\d+)\s*(?:people|persons|pax|guests|heads|kabuok|ka\s+tao|tao)/i', $userMessage, $paxM) && (int)$paxM[1] <= 4)
            || (isset($draft['guest']['guests_count']) && (int)$draft['guest']['guests_count'] <= 4);

        if ($isCoupleOrSmallGroup) {
            if (!empty($draft['amenities'])) {
                $draft['amenities'] = array_values(array_filter($draft['amenities'], function($a) {
                    return stripos($a['name'] ?? '', 'Function Hall') === false;
                }));
                $draft['amenity'] = $draft['amenities'][0] ?? null;
            }
            if (!empty($draft['tentativeAmenities'])) {
                $draft['tentativeAmenities'] = array_values(array_filter($draft['tentativeAmenities'], function($name) {
                    return stripos($name, 'Function Hall') === false;
                }));
                $draft['tentativeAmenity'] = !empty($draft['tentativeAmenities']) ? implode(', ', $draft['tentativeAmenities']) : null;
            }
        }

        // 4.7 Early Occupancy & Live Availability Check
        // If a valid future schedule and amenities exist in the draft, actively verify database occupancy NOW
        // so we prevent occupied amenities before collecting guest details or proceeding to payment!
        if (!empty($draft['startDate']) && $draft['startDate'] >= $todayStr) {
            $startDateVal = $draft['startDate'];
            $endDateVal = $draft['endDate'] ?? $startDateVal;
            $startSlotVal = $draft['startSlot'] ?? ($draft['slot'] ?? 'Daytime');
            $endSlotVal = $draft['endSlot'] ?? $startSlotVal;

            if (!empty($draft['amenities']) && is_array($draft['amenities'])) {
                $validAmenities = [];
                $conflictDetails = null;

                foreach ($draft['amenities'] as $amItem) {
                    $amId = $amItem['id'] ?? null;
                    $amModel = $amId ? Amenity::find($amId) : null;
                    if (!$amModel) {
                        $amModel = Amenity::where('amenities_name', $amItem['name'] ?? '')->first();
                    }

                    if ($amModel) {
                        $isAvailable = $this->checkAmenityAvailability($amModel->id, $startDateVal, $endDateVal, $startSlotVal, $endSlotVal);
                        if (!$isAvailable) {
                            $alts = $this->findAvailableAlternatives($amModel, $startDateVal, $endDateVal, $startSlotVal, $endSlotVal);
                            $conflictDetails = [
                                'occupied_id' => (string) $amModel->id,
                                'occupied_name' => $amModel->amenities_name,
                                'date' => $startDateVal,
                                'slot' => $startSlotVal,
                                'end_date' => $endDateVal,
                                'end_slot' => $endSlotVal,
                                'alternatives' => $alts,
                            ];
                            continue; // Omit occupied amenity!
                        }
                    }
                    $validAmenities[] = $amItem;
                }

                if ($conflictDetails) {
                    $draft['amenities'] = $validAmenities;
                    $draft['amenity'] = !empty($validAmenities) ? $validAmenities[0] : null;
                    $draft['amenityConflict'] = $conflictDetails;
                    $draft['step'] = 'amenity';
                    unset($draft['guest_field']);
                } else {
                    unset($draft['amenityConflict']);
                }
            } elseif (!empty($draft['tentativeAmenities']) || !empty($draft['tentativeAmenity'])) {
                $tList = !empty($draft['tentativeAmenities']) && is_array($draft['tentativeAmenities'])
                    ? $draft['tentativeAmenities']
                    : array_map('trim', explode(',', (string)($draft['tentativeAmenity'] ?? '')));
                foreach ($tList as $tName) {
                    if (empty($tName)) continue;
                    $tModel = Amenity::where('status', true)->where('amenities_name', 'LIKE', "%{$tName}%")->first();
                    if ($tModel && !$this->checkAmenityAvailability($tModel->id, $startDateVal, $endDateVal, $startSlotVal, $endSlotVal)) {
                        $alts = $this->findAvailableAlternatives($tModel, $startDateVal, $endDateVal, $startSlotVal, $endSlotVal);
                        $draft['amenityConflict'] = [
                            'occupied_id' => (string) $tModel->id,
                            'occupied_name' => $tModel->amenities_name,
                            'date' => $startDateVal,
                            'slot' => $startSlotVal,
                            'end_date' => $endDateVal,
                            'end_slot' => $endSlotVal,
                            'alternatives' => $alts,
                        ];
                        $draft['tentativeAmenities'] = null;
                        $draft['tentativeAmenity'] = null;
                        $draft['step'] = 'amenity';
                        break;
                    }
                }
            }
        }

        return $draft;
    }

    /**
     * Assemble live guest context from the 12 permitted database tables:
     * 1. park_settings
     * 2. daily_weather_shift_logs
     * 3. amenities
     * 4. amenities_benefits
     * 5. reservation_amenities
     * 6. park_activities
     * 7. park_rules
     * 8. park_events
     * 9. feedbacks
     * 10. reservations
     * 11. customers
     * 12. reservation_guests
     */
    private function getGuestContext(string $message, ?array $bookingDraft = null): string
    {
        $context = '';
        $now = now();
        $todayStr = $now->toDateString();
        $todayReadable = $now->format('F j, Y');
        $currentTimeStr = $now->format('F j, Y - g:i A');

        $context .= "Current Date/Time: {$currentTimeStr}\n";

        $nonExistent = $this->detectNonExistentAmenity($message);
        if ($nonExistent) {
            $clarifyLine = $nonExistent['closest']
                ? "Clarify clearly to the guest: 'We don\\'t have a {$nonExistent['requested']} amenity, but did you mean our {$nonExistent['closest']}? Or would you like to explore our other amenities (A-Houses, Cottages, Function Hall)?'"
                : "Clarify clearly to the guest: 'We don\\'t have that amenity ({$nonExistent['requested']}) here at Hinaguan Nature Park. Our available amenities are our cozy A-Houses, open-air Cottages, native Payags, and Grand Function Hall. Which of these would you like to reserve?'";

            $context .= "\n[CRITICAL NOTICE — GUEST REQUESTED NON-EXISTENT AMENITY: '{$nonExistent['requested']}']:\n"
                . "- The guest specifically requested or asked to book '{$nonExistent['requested']}', but Hinaguan Nature Park DOES NOT have an amenity by this name!\n"
                . "- MANDATORY INSTRUCTION FOR BREN:\n"
                . "  * {$clarifyLine}\n"
                . "  * STRICTLY DO NOT say '{$nonExistent['requested']} is available'!\n"
                . "  * STRICTLY DO NOT assume they already selected it, DO NOT ask which unit number (1, 2, 3...) they want, and DO NOT record it into the booking!\n\n";
        }

        if (!empty($bookingDraft['amenityConflict'])) {
            $conflict = $bookingDraft['amenityConflict'];
            $occName = $conflict['occupied_name'] ?? 'The amenity';
            $occDate = $conflict['date'] ?? '';
            $occSlot = $conflict['slot'] ?? 'Daytime';
            $alts = $conflict['alternatives'] ?? [];
            try {
                $occDateFmt = Carbon::parse($occDate)->format('F j, Y');
            } catch (\Exception $e) {
                $occDateFmt = $occDate;
            }
            $altsText = !empty($alts) ? implode(', ', $alts) : 'none of the same category';

            $context .= "\n[CRITICAL ALERT — REQUESTED AMENITY IS ALREADY OCCUPIED / BOOKED IN DATABASE]:\n"
                . "- Requested Amenity: {$occName}\n"
                . "- Target Schedule: {$occDateFmt} ({$occSlot})\n"
                . "- LIVE DATABASE STATUS: {$occName} is ALREADY BOOKED/OCCUPIED for {$occDateFmt} ({$occSlot}) by another customer!\n"
                . "- Available Same-Category Alternative Units: {$altsText}\n"
                . "- MANDATORY ACTION FOR BREN:\n"
                . "  1. IMMEDIATELY inform the guest: '⚠️ {$occName} is already booked for {$occDateFmt} ({$occSlot}).'\n"
                . ($altsText !== 'none of the same category'
                    ? "  2. Suggest the available alternative: 'However, {$altsText} is currently available for that date! Would you like to reserve {$altsText} instead, or would you prefer a different date?'\n"
                    : "  2. State that all units in this category are booked for that date, and ask if they want to choose another amenity category or a different date.\n")
                . "  3. STRICTLY DO NOT say {$occName} is locked in or confirmed!\n"
                . "  4. STRICTLY DO NOT ask for Full Name, mobile number, email, or guest headcount!\n"
                . "  5. STRICTLY DO NOT output [PROCEED_PAYMENT_BUTTON]!\n\n";
        }

        $isCoupleOrSmallGroup = (bool) preg_match('/\b(?:couple|mag-?asawa|magkasintahan|girlfriend|boyfriend|gf|bf|wife|husband|partner|asawa|uyab|pares)\b/i', $message)
            || (preg_match('/(\d+)\s*(?:people|persons|pax|guests|heads|kabuok|ka\s+tao|tao)/i', $message, $paxM) && (int)$paxM[1] <= 4)
            || (!empty($bookingDraft['guest']['guests_count']) && (int)$bookingDraft['guest']['guests_count'] <= 4);

        if ($isCoupleOrSmallGroup) {
            if (!empty($bookingDraft['amenities']) && is_array($bookingDraft['amenities'])) {
                $bookingDraft['amenities'] = array_values(array_filter($bookingDraft['amenities'], function($a) {
                    return stripos($a['name'] ?? '', 'Function Hall') === false;
                }));
                $bookingDraft['amenity'] = $bookingDraft['amenities'][0] ?? null;
            }
            if (!empty($bookingDraft['tentativeAmenities']) && is_array($bookingDraft['tentativeAmenities'])) {
                $bookingDraft['tentativeAmenities'] = array_values(array_filter($bookingDraft['tentativeAmenities'], function($name) {
                    return stripos($name, 'Function Hall') === false;
                }));
                $bookingDraft['tentativeAmenity'] = !empty($bookingDraft['tentativeAmenities']) ? implode(', ', $bookingDraft['tentativeAmenities']) : null;
            }
        }

        $draftAmenities = !empty($bookingDraft['amenities']) && is_array($bookingDraft['amenities'])
            ? $bookingDraft['amenities']
            : (!empty($bookingDraft['amenity']) ? [$bookingDraft['amenity']] : []);

        $startDateVal = $bookingDraft['startDate'] ?? ($bookingDraft['date'] ?? null);
        $startSlotVal = $bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? null);
        $hasValidFutureSchedule = !empty($startDateVal) && $startDateVal >= $todayStr && !empty($startSlotVal);

        if (!empty($draftAmenities)) {
            $amNames = array_map(fn ($a) => ($a['name'] ?? 'Amenity') . " (₱" . number_format((float) ($a['price'] ?? 0), 2) . ")", $draftAmenities);
            $total = array_sum(array_map(fn ($a) => (float) ($a['price'] ?? 0), $draftAmenities));
            $dp = round($total * 0.5, 2);
            $bal = round($total - $dp, 2);
            $startDate = $hasValidFutureSchedule ? $startDateVal : 'Pending (Date not yet confirmed)';
            $endDate = $bookingDraft['endDate'] ?? $startDate;
            $startSlot = $bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? null);
            $endSlot = $bookingDraft['endSlot'] ?? $startSlot;
            $booker = !empty($bookingDraft['guest']['name']) ? $bookingDraft['guest']['name'] : 'Pending name';
            $phone = !empty($bookingDraft['guest']['phone']) ? $bookingDraft['guest']['phone'] : 'Pending phone';
            $hasName = !empty($bookingDraft['guest']['name']);
            $hasPhone = !empty($bookingDraft['guest']['phone']);
            $hasEmail = !empty($bookingDraft['guest']['email']);
            $hasPax = !empty($bookingDraft['guest']['guests_count']);
            $pax = $hasPax ? (int) $bookingDraft['guest']['guests_count'] : null;
            $tentativeAm = $bookingDraft['tentativeAmenity'] ?? null;

            $msgActions = $this->extractAmenityActionsFromMessage($message, $bookingDraft);
            $stageContext = '';
            if ($msgActions['is_swap'] && $msgActions['swap_from'] && $msgActions['swap_to']) {
                $swapFrom = $msgActions['swap_from'];
                $swapTo = $msgActions['swap_to'];
                $isToAvail = $hasValidFutureSchedule ? $this->checkAmenityAvailability($swapTo->id, $startDateVal, $endDate, $startSlot, $endSlot) : true;
                $toPrice = $hasValidFutureSchedule ? $this->computeAmenityRangePrice($swapTo, $startDateVal, $endDate, $startSlot, $endSlot) : ($startSlot === 'Nighttime' ? (float)($swapTo->nighttime_price ?? 0) : (float)($swapTo->daytime_price ?? 0));
                $nextPrompt = !$hasName ? "ask for their Full Name" : (!$hasPhone ? "ask for their Philippine Mobile Number" : (!$hasEmail ? "ask for their Email Address" : (!$hasPax ? "ask for the Number of Guests / Pax" : "present the complete neat reservation summary with [PROCEED_PAYMENT_BUTTON] on its own line")));

                $schedLabel = ($startDate === $endDate && $startSlot === $endSlot) ? "{$startDate} [{$startSlot}]" : "{$startDate} [{$startSlot}] to {$endDate} [{$endSlot}]";
                $stageContext = "- AMENITY SWAP REQUESTED BY GUEST IN THIS MESSAGE:\n"
                    . "  * The guest explicitly requested to change/swap {$swapFrom->amenities_name} into {$swapTo->amenities_name}!\n"
                    . "  * Chosen Schedule: {$schedLabel}\n"
                    . "  * Live Availability of {$swapTo->amenities_name} on {$schedLabel}: " . ($isToAvail ? "100% AVAILABLE! (Rate: ₱" . number_format($toPrice, 2) . ")" : "RESERVED / UNAVAILABLE on this date range!") . "\n"
                    . "  * Current Picked Amenities in Draft: " . implode(', ', $amNames) . " (Total: ₱" . number_format($total, 2) . ", 50% downpayment: ₱" . number_format($dp, 2) . ")\n"
                    . "  * MANDATORY ACTION FOR BREN:\n"
                    . "    1. Confirm warmly that {$swapTo->amenities_name} is available on {$schedLabel} and has replaced {$swapFrom->amenities_name}!\n"
                    . "    2. Confirm their current picked amenities: " . implode(' and ', $amNames) . " (Total: ₱" . number_format($total, 2) . ", 50% downpayment: ₱" . number_format($dp, 2) . ").\n"
                    . "    3. STRICTLY DO NOT say 'your selection already includes {$swapTo->amenities_name}' or 'would leave it selected twice'! The swap is already applied cleanly.\n"
                    . "    4. Immediately continue to the next missing detail: {$nextPrompt}!\n";
            } elseif ($msgActions['is_add'] && !empty($msgActions['wanted'])) {
                $addedNames = array_map(fn($m) => $m->amenities_name, $msgActions['wanted']);
                $availNotes = [];
                $schedLabel = ($startDate === $endDate && $startSlot === $endSlot) ? "{$startDate} [{$startSlot}]" : "{$startDate} [{$startSlot}] to {$endDate} [{$endSlot}]";
                foreach ($msgActions['wanted'] as $wAm) {
                    $wAvail = $hasValidFutureSchedule ? $this->checkAmenityAvailability($wAm->id, $startDateVal, $endDate, $startSlot, $endSlot) : true;
                    $wPrice = $hasValidFutureSchedule ? $this->computeAmenityRangePrice($wAm, $startDateVal, $endDate, $startSlot, $endSlot) : ($startSlot === 'Nighttime' ? (float)($wAm->nighttime_price ?? 0) : (float)($wAm->daytime_price ?? 0));
                    $availNotes[] = "{$wAm->amenities_name}: " . ($wAvail ? "100% AVAILABLE (Rate: ₱" . number_format($wPrice, 2) . ")" : "RESERVED on this date range");
                }
                $nextPrompt = !$hasName ? "ask for their Full Name" : (!$hasPhone ? "ask for their Philippine Mobile Number" : (!$hasEmail ? "ask for their Email Address" : (!$hasPax ? "ask for the Number of Guests / Pax" : "present the complete neat reservation summary with [PROCEED_PAYMENT_BUTTON] on its own line")));

                $stageContext = "- AMENITY ADDED BY GUEST IN THIS MESSAGE:\n"
                    . "  * Added: " . implode(', ', $addedNames) . "\n"
                    . "  * Chosen Schedule: {$schedLabel}\n"
                    . "  * Live Availability on {$schedLabel}: " . implode('; ', $availNotes) . "\n"
                    . "  * Current Picked Amenities in Draft: " . implode(', ', $amNames) . " (Total: ₱" . number_format($total, 2) . ", 50% downpayment: ₱" . number_format($dp, 2) . ")\n"
                    . "  * MANDATORY ACTION FOR BREN: Warmly confirm the addition and its live availability on {$schedLabel}, state the updated total and 50% downpayment, and {$nextPrompt}!\n";
            } elseif ($tentativeAm) {
                $tentativeList = is_array($bookingDraft['tentativeAmenities'] ?? null)
                    ? $bookingDraft['tentativeAmenities']
                    : array_map('trim', explode(',', $tentativeAm));
                $tAvailNotes = [];
                $schedLabel = ($startDate === $endDate && $startSlot === $endSlot) ? "{$startDate} [{$startSlot}]" : "{$startDate} [{$startSlot}] to {$endDate} [{$endSlot}]";
                foreach ($tentativeList as $tName) {
                    $m = Amenity::where('status', true)->where('amenities_name', 'LIKE', "%{$tName}%")->first();
                    if ($m) {
                        $mAvail = $hasValidFutureSchedule ? $this->checkAmenityAvailability($m->id, $startDateVal, $endDate, $startSlot, $endSlot) : true;
                        $mPrice = $hasValidFutureSchedule ? $this->computeAmenityRangePrice($m, $startDateVal, $endDate, $startSlot, $endSlot) : ($startSlot === 'Nighttime' ? (float)($m->nighttime_price ?? 0) : (float)($m->daytime_price ?? 0));
                        $tAvailNotes[] = "{$m->amenities_name}: " . ($mAvail ? "100% AVAILABLE (Rate: ₱" . number_format($mPrice, 2) . ")" : "RESERVED on this date range");
                    }
                }
                $stageContext = "- Inquired Additional / Replacement Amenity: {$tentativeAm}\n"
                    . "  * Schedule: {$schedLabel}\n"
                    . "  * Live Availability on {$schedLabel}: " . implode('; ', $tAvailNotes) . "\n"
                    . "  * ACTION: Tell the guest if {$tentativeAm} is available on their date {$schedLabel}, state its rate, and ask if they want to ADD it alongside their existing amenity (" . implode(', ', $amNames) . ") or SWITCH to it instead. Speak directly to the guest without meta-reasoning!\n";
            } elseif (!$hasValidFutureSchedule) {
                if (!empty($startDateVal) && $startDateVal >= $todayStr && empty($startSlotVal)) {
                    $stageContext = "- Current Stage: Visit Date is chosen ({$startDateVal}), but Session Time (Daytime, Nighttime, or 24 Hours) is NOT yet chosen.\n"
                        . "  * Selected Amenities: " . implode(', ', $amNames) . "\n"
                        . "  * ACTION: Warmly acknowledge {$startDateVal} and ask whether they prefer **Daytime**, **Nighttime / Overnight**, or **24 Hours (Whole Day)**.\n"
                        . "  * STRICTLY DO NOT assume Daytime, Nighttime, or 24 Hours without the guest explicitly saying it, DO NOT ask for Full Name, phone, or email yet, and DO NOT output [PROCEED_PAYMENT_BUTTON]!\n";
                } else {
                    $stageContext = "- Current Stage: Amenities are selected (" . implode(', ', $amNames) . "), but Visit Date is not yet chosen.\n"
                        . "  * ACTION: Warmly acknowledge the selected amenities (" . implode(', ', $amNames) . ") and ask what date they would like to visit Hinaguan Nature Park (Daytime or Nighttime) so you can lock in their schedule and verify live availability!\n"
                        . "  * STRICTLY DO NOT ask for Full Name, phone, or email yet, and DO NOT output [PROCEED_PAYMENT_BUTTON] until a valid future date and session are chosen!\n";
                }
            } elseif (!$hasName) {
                $savedName = empty($bookingDraft['_skip_saved_name']) ? trim((string) ($bookingDraft['savedGuest']['name'] ?? '')) : '';
                $nameAskAction = $savedName !== ''
                    ? "RETURNING GUEST PROFILE FOUND (Saved Name: '{$savedName}'). Acknowledge the locked amenities and schedule warmly and ask: \"You are **{$savedName}**, right? Or if not, please give me your full name!\""
                    : "Acknowledge the locked amenities and schedule warmly and ask ONLY for their Full Name to prepare their digital reservation pass. (e.g. 'May I have your Full Name?').";
                $stageContext = "- Current Stage: Step 3 — Primary Booker Details (Sub-step 1: Full Name).\n"
                    . "  * Schedule: {$startDate} [{$startSlot}]" . ($startDate !== $endDate ? " to {$endDate} [{$endSlot}]" : "") . "\n"
                    . "  * Amenities: " . implode(', ', $amNames) . "\n"
                    . ($hasPax ? "  * Number of Guests: {$pax} pax (Already recorded)\n" : "")
                    . "  * ACTION: {$nameAskAction} DO NOT ask for phone, email, or guest count yet, and DO NOT output [PROCEED_PAYMENT_BUTTON]!\n";
            } elseif (!$hasPhone) {
                $savedPhone = empty($bookingDraft['_skip_saved_phone']) ? trim((string) ($bookingDraft['savedGuest']['phone'] ?? '')) : '';
                $phoneAskAction = $savedPhone !== ''
                    ? "RETURNING GUEST PROFILE FOUND (Saved Mobile Number: '{$savedPhone}'). Greet {$booker} warmly and ask: \"Same number **{$savedPhone}** as before, {$booker}? Or would you like to use a different mobile number?\""
                    : "Greet {$booker} warmly and ask ONLY for their real, active Philippine Mobile Number (11 digits starting with 09, e.g. 0917 123 4567) for gate entry check-in and SMS confirmation.";
                $stageContext = "- Current Stage: Step 3 — Primary Booker Details (Sub-step 2: Mobile Number).\n"
                    . "  * Guest Name Provided: {$booker}\n"
                    . (!empty($bookingDraft['_rejected_fake_phone']) ? "  * NOTICE: The guest provided an invalid or placeholder/dummy phone number. Politely ask for their REAL, active 11-digit Philippine mobile number (starting with 09).\n" : "")
                    . "  * ACTION: {$phoneAskAction} STRICTLY DO NOT proceed, DO NOT ask for email or guest count yet, and DO NOT output [PROCEED_PAYMENT_BUTTON] until you receive their real mobile number!\n";
            } elseif (!$hasEmail) {
                $savedEmail = empty($bookingDraft['_skip_saved_email']) ? trim((string) ($bookingDraft['savedGuest']['email'] ?? '')) : '';
                $emailAskAction = $savedEmail !== ''
                    ? "RETURNING GUEST PROFILE FOUND (Saved Email: '{$savedEmail}'). Thank {$booker} and ask: \"Same email address **{$savedEmail}** as before, {$booker}? Or would you like to use a different email?\""
                    : "Thank {$booker} and ask ONLY for their real, active Email Address to send the digital reservation pass and QR code. Explicitly tell the guest that you suggest/recommend using a Gmail address (@gmail.com) for reliable delivery.";
                $stageContext = "- Current Stage: Step 3 — Primary Booker Details (Sub-step 3: Email Address).\n"
                    . "  * Guest Name: {$booker} | Phone: {$phone}\n"
                    . (!empty($bookingDraft['_rejected_fake_email']) ? "  * NOTICE: The guest provided an invalid or placeholder/dummy email address. Politely ask for their REAL, active email address (Gmail recommended).\n" : "")
                    . "  * ACTION: {$emailAskAction} STRICTLY DO NOT proceed, DO NOT ask for guest count yet, and DO NOT output [PROCEED_PAYMENT_BUTTON] until you receive their real email address!\n";
            } elseif (!$hasPax) {
                $stageContext = "- Current Stage: Step 3 — Primary Booker Details (Sub-step 4: Number of Guests / Pax).\n"
                    . "  * Guest Name: {$booker} | Phone: {$phone} | Email: " . ($bookingDraft['guest']['email'] ?? '') . "\n"
                    . "  * ACTION: Ask how many guests in total will be visiting/staying (mention max capacity if applicable). STRICTLY DO NOT output [PROCEED_PAYMENT_BUTTON] and DO NOT ask for downpayment yet!\n";
            } else {
                $stageContext = "- Current Stage: Step 4 — Reservation Summary & 50% Downpayment.\n"
                    . "  * All details collected! Name: {$booker}, Phone: {$phone}, Email: " . ($bookingDraft['guest']['email'] ?? '') . ", Guests: {$pax}\n"
                    . "  * ACTION: Present the complete neat reservation summary (Schedule, Amenity, Booker details, Total ₱, 50% non-refundable downpayment required ₱, remaining balance at check-in ₱) and conclude with the token [PROCEED_PAYMENT_BUTTON] on its own line!\n"
                    . "  * Note: If the guest wants to change or add something before paying, warmly help them adjust!\n";
            }

            $schedWindow = $hasValidFutureSchedule
                ? $this->formatScheduleWindow($startDate, $endDate, $startSlot, $endSlot)
                : null;
            $context .= "\n[ACTIVE USER BOOKING DRAFT IN PROGRESS (STORED IN LOCALSTORAGE)]:\n"
                . "- Picked Amenities (" . count($draftAmenities) . " items): " . implode(', ', $amNames) . "\n"
                . "- Schedule: " . ($schedWindow ? "Check-In: {$schedWindow['check_in_label']} → Check-Out: {$schedWindow['check_out_label']}" : "Date pending / unconfirmed") . "\n"
                . ($schedWindow ? "- MANDATORY: Always clearly state their exact Check-In ({$schedWindow['check_in_label']}) and Check-Out ({$schedWindow['check_out_label']}) date & time!\n- CRITICAL: DATE AND SESSION ARE ALREADY CONFIRMED IN LOCALSTORAGE! NEVER ask the guest for their visit date or session (Daytime, Nighttime/Overnight, or 24 Hours) again!\n" : "")
                . "- Primary Booker: {$booker} (Phone: {$phone} | Email: " . (!empty($bookingDraft['guest']['email']) ? $bookingDraft['guest']['email'] : 'Pending') . ")\n"
                . ($hasName ? "- CRITICAL: Primary Booker Name is '{$booker}'. NEVER change, guess, or derive the guest's name from their email address — ONLY update it if the guest explicitly asks to change or correct their name!\n" : "")
                . "- Saved Returning Guest Profile (from localStorage): Name: " . (!empty($bookingDraft['savedGuest']['name']) ? $bookingDraft['savedGuest']['name'] : 'None') . " | Phone: " . (!empty($bookingDraft['savedGuest']['phone']) ? $bookingDraft['savedGuest']['phone'] : 'None') . " | Email: " . (!empty($bookingDraft['savedGuest']['email']) ? $bookingDraft['savedGuest']['email'] : 'None') . "\n"
                . "- Number of Guests: " . ($hasPax ? "{$pax} pax" : "Pending (Awaiting guest headcount)") . "\n"
                . "- Total: ₱" . number_format($total, 2) . " | 50% Downpayment Required: ₱" . number_format($dp, 2) . " | Balance Due: ₱" . number_format($bal, 2) . "\n"
                . "- MANDATORY PAYMENT CALCULATION RULE: Total (₱" . number_format($total, 2) . ") and 50% Downpayment (₱" . number_format($dp, 2) . ") are based EXCLUSIVELY on reserved amenity rental fees. Extra head fees (e.g. ₱100/head for excess guests), additional entrance fees, or pool fees are NEVER added to the online reservation downpayment or total! They are strictly handled and paid upon arrival at the park entrance during check-in!\n"
                . $stageContext
                . "- Note: If the user asks 'show me what amenity i just avail before it book', confirm these exact details to them!\n";
        } elseif (!empty($bookingDraft['startDate']) && $bookingDraft['startDate'] >= $todayStr) {
            $startDate = $bookingDraft['startDate'];
            $endDate = $bookingDraft['endDate'] ?? $startDate;
            $isMultiDay = $endDate !== $startDate;
            $startSlot = $bookingDraft['startSlot'] ?? ($bookingDraft['slot'] ?? null);
            $endSlot = $bookingDraft['endSlot'] ?? ($isMultiDay ? null : $startSlot);
            $schedWindow = $this->formatScheduleWindow($startDate, $endDate, $startSlot, $endSlot);

            if (empty($startSlot)) {
                $context .= "\n[ACTIVE USER BOOKING DRAFT IN PROGRESS (STORED IN LOCALSTORAGE)]:\n"
                    . ($isMultiDay
                        ? "- Continuous Multi-Day Dates Selected: {$startDate} to {$endDate} (Check-In & Check-Out sessions NOT yet chosen)\n"
                          . "- Current Stage: Explain warmly that a multi-day stay from {$startDate} to {$endDate} is continuous (covering all day and night sessions in between). Ask ONLY what **Check-In session** they want on {$startDate} (**Daytime 8:00 AM** or **Nighttime 6:00 PM**) and what **Check-Out session** they want on {$endDate} (**Daytime ending 5:00 PM** or **Nighttime/Overnight ending 8:00 AM the next morning**). STRICTLY NEVER ask if they want Daytime on each individual day! DO NOT ask for amenities yet!\n"
                        : "- Visit Date Selected: {$startDate} (Session Time NOT yet chosen)\n"
                          . "- Current Stage: Ask the guest whether they prefer **Daytime (8:00 AM – 5:00 PM)**, **Nighttime / Overnight (6:00 PM – 8:00 AM next morning)**, or **24 Hours (Whole Day)** for {$startDate}. STRICTLY DO NOT assume Daytime, Nighttime, or 24 Hours without the guest explicitly saying it, and DO NOT ask for amenities yet!\n");
            } elseif ($isMultiDay && empty($endSlot)) {
                $endFmt = Carbon::parse($endDate)->format('M j, Y');
                $nextMorningFmt = Carbon::parse($endDate)->addDay()->format('M j, Y');
                $context .= "\n[ACTIVE USER BOOKING DRAFT IN PROGRESS (STORED IN LOCALSTORAGE)]:\n"
                    . "- Continuous Multi-Day Stay: {$startDate} to {$endDate}\n"
                    . "- Check-In Confirmed: {$schedWindow['check_in_label']}\n"
                    . "- Check-Out Session: NOT YET CHOSEN\n"
                    . "- Current Stage: Warmly confirm their Check-In ({$schedWindow['check_in_label']}) and note that the stay is continuous through {$endFmt}. Ask ONLY what **Check-Out session** they want on {$endFmt}: **Daytime** (check-out **{$endFmt} at 5:00 PM**) or **Nighttime / Overnight** (check-out **{$nextMorningFmt} at 8:00 AM**). STRICTLY NEVER ask about 'daytime visit on each date'! DO NOT ask for amenities yet!\n";
            } else {
                $sched = "{$schedWindow['check_in_label']} → Check-Out: {$schedWindow['check_out_label']}";
                $tentativeAm = $bookingDraft['tentativeAmenity'] ?? null;
                $tentativeAms = $bookingDraft['tentativeAmenities'] ?? [];
                $tentativeAmsList = !empty($tentativeAms) && is_array($tentativeAms) ? implode(', ', $tentativeAms) : $tentativeAm;
                $tentativeCategory = $bookingDraft['tentativeCategory'] ?? null;
                $topicAmenity = $tentativeAmsList ?: $tentativeCategory;
                $context .= "\n[ACTIVE USER BOOKING DRAFT IN PROGRESS (STORED IN LOCALSTORAGE)]:\n"
                    . "- Confirmed Schedule: Check-In {$sched}\n"
                    . "- MANDATORY: Clearly tell the guest their exact Check-In ({$schedWindow['check_in_label']}) and Check-Out ({$schedWindow['check_out_label']}) date & time!\n";
                if ($topicAmenity) {
                    $context .= "- Inquired / Proposed Amenity (ACTIVE TOPIC OF DISCUSSION): {$topicAmenity}\n"
                        . "  * CRITICAL MANDATORY INSTRUCTION FOR BREN: You and the guest are ALREADY talking about {$topicAmenity}!\n"
                        . "  * STRICTLY DO NOT dump the table of other amenities (Cottages, Payags, Function Hall) and DO NOT ask 'Which one catches your eye?' or ask what amenity they want again!\n"
                        . "  * Confirm {$topicAmenity} for their schedule ({$sched})! If this is the air-conditioned A-House (units: A-House 2 and A-House 3, ₱1,000 night / ₱700 day), clarify preference between A-House 2 and A-House 3, and ask for their Full Name to proceed with their reservation pass!\n";
                } else {
                    $context .= "- Current Stage: Schedule is confirmed ({$sched}), NO amenity is chosen yet. Tell them their exact check-out date & time ({$schedWindow['check_out_label']}), and ask what amenity they have in mind (cozy A-Houses, bamboo Payags, open-air Cottages, Function Hall). STRICTLY DO NOT record or assume an amenity and DO NOT ask for their Full Name until the guest explicitly chooses an amenity! DO NOT output [VIEW_AMENITIES_BUTTON] yet!\n";
                }
            }
        } elseif (!empty($bookingDraft['pastDateClarification'])) {
            $clar = $bookingDraft['pastDateClarification'];
            if (!empty($clar['recordedDateExpired'])) {
                $pDate = $clar['pastDate'] ?? 'the previously selected date';
                try {
                    $pDateFmt = Carbon::parse($pDate)->format('F j, Y');
                } catch (\Exception $e) {
                    $pDateFmt = $pDate;
                }
                $context .= "\n[CRITICAL ALERT — PREVIOUSLY RECORDED BOOKING DATE HAS PASSED (STRICTLY FORBIDDEN)]:\n"
                    . "- The guest's previously recorded visit date was {$pDateFmt} ({$pDate}), but today's actual date is {$todayReadable}!\n"
                    . "- THIS RECORDED DATE HAS ALREADY PASSED. RESERVING OR CONTINUING A BOOKING FOR A PAST DATE IS STRICTLY IMPOSSIBLE.\n"
                    . "- MANDATORY INSTRUCTION: You MUST NOT confirm, continue, or check availability for {$pDateFmt}. Under NO circumstances may you say {$pDateFmt} is available or continue the reservation for it!\n"
                    . "- State clearly, warmly, and firmly that their previously chosen date ({$pDateFmt}) has already passed and reservations for past dates are strictly not possible.\n"
                    . "- DEMAND / ASK them what upcoming date (from today {$todayReadable} onwards) they would like to visit Hinaguan Nature Park!\n"
                    . "- STRICTLY DO NOT output [VIEW_AMENITIES_BUTTON] and DO NOT output [PROCEED_PAYMENT_BUTTON]!\n";
            } elseif (!empty($clar['expiredPast'])) {
                $context .= "\n[PAST DATE INQUIRY REJECTED]:\n"
                    . "- The guest mentioned a past date (" . ($clar['pastDate'] ?? 'past date') . ") which has ALREADY PASSED!\n"
                    . "- ACTION: Hinaguan Nature Park strictly does NOT accept past bookings. Inform the guest warmly that the date has passed and ask them what upcoming date from today onwards they would like to visit.\n";
            } else {
                $monthDay = $clar['monthDay'] ?? 'That date';
                $curY = $clar['currentYear'] ?? $now->year;
                $nextY = $clar['nextYear'] ?? ($now->year + 1);
                $context .= "\n[PAST DATE INQUIRY - CLARIFICATION REQUIRED (CRITICAL)]:\n"
                    . "- The guest mentioned {$monthDay}, but for the current year ({$curY}) this date has ALREADY PASSED!\n"
                    . "- ACTION: DO NOT accept the date for {$curY} and DO NOT say it sounds like a wonderful date for {$curY}!\n"
                    . "- WARM CLARIFICATION: Politely clarify if the guest meant NEXT YEAR ({$nextY}): '{$monthDay} for this year ({$curY}) has already passed! Did you mean {$monthDay}, {$nextY} (next year), or were you thinking of another upcoming date? Also, will that be for Daytime (8:00 AM – 5:00 PM) or Nighttime (6:00 PM – 8:00 AM)?'\n"
                    . "- DO NOT output [VIEW_AMENITIES_BUTTON]!\n";
            }
        } elseif (!empty($bookingDraft['tentativeDate'])) {
            $tDate = $bookingDraft['tentativeDate'];
            $tEndDate = $bookingDraft['tentativeEndDate'] ?? $tDate;
            $isMultiDayTentative = $tEndDate !== $tDate;
            $tSlot = $bookingDraft['tentativeSlot'] ?? null;
            $tEndSlot = $bookingDraft['tentativeEndSlot'] ?? ($isMultiDayTentative ? null : $tSlot);
            $schedWin = $this->formatScheduleWindow($tDate, $tEndDate, $tSlot, $tEndSlot);

            if ($isMultiDayTentative) {
                $context .= "\n[ACTIVE USER BOOKING DRAFT IN PROGRESS (STORED IN LOCALSTORAGE)]:\n"
                    . "- Tentative Continuous Multi-Day Stay: {$tDate} to {$tEndDate} (NOT CONFIRMED YET)\n"
                    . "- Check-In: {$schedWin['check_in_label']} | Check-Out: {$schedWin['check_out_label']}\n"
                    . "- ACTION: Confirm warmly if they want this continuous multi-day stay from {$tDate} to {$tEndDate} (covering all days and nights in between), and ask for their **Check-In session** (Daytime 8:00 AM or Nighttime 6:00 PM) and **Check-Out session** (Daytime 5:00 PM on {$tEndDate}, or Nighttime/Overnight 8:00 AM the next morning). STRICTLY NEVER ask if they want Daytime on each individual day! DO NOT output [VIEW_AMENITIES_BUTTON]!\n";
            } else {
                $tSlotLabel = $tSlot ? "[{$tSlot}]" : "[Session NOT yet chosen]";
                $context .= "\n[ACTIVE USER BOOKING DRAFT IN PROGRESS (STORED IN LOCALSTORAGE)]:\n"
                    . "- Tentative / Proposed Date: {$tDate} {$tSlotLabel} (NOT CONFIRMED YET! The guest proposed or asked about this date. "
                    . ($tSlot ? "Make sure if they are sure about this date and {$tSlot} before locking it in!" : "Do NOT assume or record Daytime, Nighttime, or 24 Hours! Ask the guest whether they prefer **Daytime**, **Nighttime / Overnight**, or **24 Hours (Whole Day)** for {$tDate} before moving on to amenities.")
                    . " DO NOT output [VIEW_AMENITIES_BUTTON]!)\n";
            }
        }

        // Table 1: park_settings
        $settings = ParkSetting::first();
        if ($settings) {
            $isOpen = ($settings->park_status ?? 'open') === 'open';
            $statusStr = $isOpen 
                ? "OPEN (Operating normally for all visitors)" 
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

            $context .= "\n[1. OFFICIAL PARK SETTINGS, GATE HOURS & RATES (FROM DATABASE park_settings)]:\n"
                . "- Park Status: {$statusStr}\n"
                . "- Park Gate Hours: {$openTime} to {$closeTime}\n"
                . "- Daytime Session Hours: {$dayStart} - {$dayEnd}\n"
                . "  * Daytime Adult Entrance Fee: ₱{$dayAdult}\n"
                . "  * Daytime Child (12 & below) Entrance Fee: {$dayChildStr}\n"
                . "- Nighttime Session Hours: {$nightStart} - {$nightEnd}\n"
                . "  * Nighttime Adult Entrance Fee: ₱{$nightAdult}\n"
                . "  * Nighttime Child (12 & below) Entrance Fee: {$nightChildStr}\n"
                . "- Swimming Pool Access Fees:\n"
                . "  * Day Swim Pool: ₱{$dayPool} per person\n"
                . "  * Night Swim Pool: ₱{$nightPool} per person\n"
                . "- Brenda Mage Availability: {$brendaStatus}\n"
                . "- Park Hotline & Inquiries: " . ($settings->contact_number ?: '0985-323-9532') . "\n"
                . "- Park Email: " . ($settings->email ?: 'parkhinaguan@gmail.com') . "\n";
        }

        // Table 2: daily_weather_shift_logs
        $currentShift = ($now->hour >= 6 && $now->hour < 18) ? 'Daytime' : 'Nighttime';
        $weatherLog = DailyWeatherShiftLog::where('log_date', $todayStr)
            ->where('shift', $currentShift)
            ->first()
            ?? DailyWeatherShiftLog::where('log_date', $todayStr)->first()
            ?? DailyWeatherShiftLog::orderBy('log_date', 'desc')->first();

        if ($weatherLog) {
            $wCond = $weatherLog->weather_condition;
            $wTemp = $weatherLog->temperature_celsius ? $weatherLog->temperature_celsius . '°C' : '30°C';
            $wPrecip = (int) $weatherLog->precipitation_probability;
            $wShift = $weatherLog->shift ?: $currentShift;
            $wNotes = $weatherLog->notes ? " (Notes: {$weatherLog->notes})" : "";

            $weatherAdvice = ($wPrecip >= 40 || stripos($wCond, 'rain') !== false)
                ? "Rainy/Wet Weather Advice: Suggest weather-sheltered spots like cozy A-Houses, Function Hall, or covered dining cottages to keep guests dry."
                : "Sunny/Fair Weather Advice: Ideal for swimming pool access and open-air riverside/mountain payags (Payag 2, 3, 5, 6) or cottages!";

            $context .= "\n[2. TODAY'S LIVE WEATHER CONDITIONS (FROM DATABASE daily_weather_shift_logs)]:\n"
                . "- Condition: {$wCond} ({$wShift} shift) | Temp: {$wTemp} | Rain Probability: {$wPrecip}%{$wNotes}\n"
                . "- Weather Guidance: {$weatherAdvice}\n";
        }

        // Tables 3 & 4: amenities & amenities_benefits
        $amenities = Amenity::with('benefits')->where('status', true)->get();
        $context .= "\n[3. OFFICIAL PARK AMENITIES WITH LOCATIONS, VIBES & DESCRIPTIONS (FROM DATABASE amenities & amenities_benefits)]:\n";
        foreach ($amenities as $am) {
            $benefit = $am->benefits;
            $freeEntrance = ($benefit && $benefit->free_entrance) ? 'YES (Free entrance included with this booking)' : 'NO (Regular entrance fees apply)';
            $freePool = ($benefit && $benefit->free_pool) ? 'YES (Free pool access included)' : 'NO (Separate pool fee required)';
            $aircon = ($benefit && $benefit->is_aircon) ? 'YES (Air-conditioned)' : 'NO (Open-air / Non-aircon)';
            $addHead = number_format((float) $am->additional_per_head, 2);

            $name = $am->amenities_name;
            $minCap = !empty($am->minimum_capacity) ? (int)$am->minimum_capacity : 1;
            if (!empty($am->maximum_capacity)) {
                $maxCap = (int)$am->maximum_capacity;
            } elseif (stripos($name, 'function hall') !== false || stripos($name, 'hall') !== false) {
                $minCap = 15;
                $maxCap = 50;
            } elseif (stripos($name, 'cottage') !== false) {
                $maxCap = 10;
            } elseif (stripos($name, 'payag') !== false) {
                $maxCap = 8;
            } elseif (stripos($name, 'a-house') !== false) {
                $maxCap = 2;
            } else {
                $maxCap = $minCap;
            }
            $capLabel = ($minCap === $maxCap) ? "{$minCap} persons" : "{$minCap} to {$maxCap} persons";

            $context .= "- {$am->amenities_name} (Capacity: {$capLabel}):\n"
                . "  * Description, Vibe & Location: \"{$am->description}\"\n"
                . "  * Rates: Daytime: ₱" . number_format((float) $am->daytime_price, 2) . " | Nighttime: ₱" . number_format((float) $am->nighttime_price, 2) . " | Extra Head (On-Arrival): ₱{$addHead} per excess person\n"
                . "  * Inclusions: Free Entrance: {$freeEntrance} | Free Pool: {$freePool} | Air-conditioned: {$aircon}\n"
                . "  * PAYMENT POLICY NOTE: Online reservation total and 50% downpayment are strictly for amenity rental. Any Extra Head fee (₱{$addHead}/head) is NOT added to the online booking downpayment—it is paid upon arrival at the park check-in.\n";
        }

        // Table 5: reservation_amenities & reservations (Live occupancy & upcoming availability)
        $upcomingReservations = ReservationAmenity::with(['reservation', 'amenity'])
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhere('status', '!=', 'Completed');
            })
            ->whereHas('reservation', function ($rq) {
                $rq->whereNotIn('status', ['Cancelled', 'Checked Out', 'cancelled', 'checked out', 'checked_out', 'checked-out']);
            })
            ->where(function ($q) use ($todayStr) {
                $q->where('start_date', '>=', $todayStr)
                  ->orWhere('end_date', '>=', $todayStr)
                  ->orWhereHas('reservation', function ($rq) use ($todayStr) {
                      $rq->where('reservation_date', '>=', $todayStr)
                         ->orWhere('end_date', '>=', $todayStr)
                         ->orWhereIn('status', ['Checked In', 'checked in', 'Active', 'active']);
                  });
            })
            ->get();

        $context .= "\n[4. LIVE AMENITY AVAILABILITY & UPCOMING RESERVED DATES (FROM DATABASE reservation_amenities)]:\n";
        $bookedByAmenity = [];
        foreach ($upcomingReservations as $ra) {
            $amName = $ra->amenity?->amenities_name;
            if (!$amName) continue;
            $res = $ra->reservation;
            $sDate = $ra->start_date ? $ra->start_date->toDateString() : ($res?->reservation_date ? $res->reservation_date->toDateString() : $todayStr);
            $eDate = $ra->end_date ? $ra->end_date->toDateString() : ($res?->end_date ? $res->end_date->toDateString() : $sDate);
            $sSlot = $ra->start_slot ?: ($res?->start_slot ?? 'Daytime');
            $eSlot = $ra->end_slot ?: ($res?->end_slot ?? $sSlot);
            $resStatus = $res ? $res->status : ($ra->status ?: 'Reserved');

            $dateRange = ($sDate === $eDate && $sSlot === $eSlot)
                ? "{$sDate} [{$sSlot}]"
                : "{$sDate} [{$sSlot}] to {$eDate} [{$eSlot}]";

            $bookedByAmenity[$amName][] = "{$dateRange} ({$resStatus})";
        }

        if (!empty($bookedByAmenity)) {
            foreach ($bookedByAmenity as $amName => $ranges) {
                $context .= "- {$amName}: RESERVED on " . implode(', ', $ranges) . ". (Available on all other upcoming dates!)\n";
            }
            $allAmenityNames = Amenity::where('status', true)->pluck('amenities_name')->toArray();
            $unreserved = array_diff($allAmenityNames, array_keys($bookedByAmenity));
            if (!empty($unreserved)) {
                $context .= "- All other amenities currently have NO upcoming reservations and are 100% available: " . implode(', ', $unreserved) . "\n";
            }
        } else {
            $context .= "All amenities (Cottages 1-6, Payags 1-6, A-Houses 1-8, Function Hall) currently have NO upcoming reservations and are 100% available for booking!\n";
        }

        // Group size guide
        $context .= "\n[GROUP SIZE RECOMMENDATION RULES (CRITICAL)]:\n"
            . "- IMPORTANT: ONLY use these recommendations when the user is explicitly asking for suggestions or what amenity fits their group (e.g. 'what is best for 10 pax?'). NEVER use these recommendations if the user is answering a booking prompt (such as saying 'its 2', '2 guests', or providing their headcount during an active booking in progress)! Answering headcount during a booking means updating the reservation draft, NOT recommending amenities.\n"
            . "- 1 to 2 persons: Recommend A-Houses (A-House 1 to 8, ₱300 day / ₱500 night, private cabin for solo or couples).\n"
            . "- 3 to 6 persons (Small groups / Families): Recommend Cottages (Cottage 1 to 6 at ₱200, open-air with dining table and chairs) OR Payags (Payag 1 to 6 at ₱300, native bamboo huts). NEVER recommend Function Hall for small groups of 3 to 6 people!\n"
            . "- 7 to 10 persons: Recommend Cottages (₱200) or Payags (₱300).\n"
            . "- 15 to 50+ persons (Large events, reunions, corporate gatherings): Recommend Function Hall (₱5,000 day / ₱10,000 night, includes free entrance & pool access).\n";

        // Intelligent connected topic detection
        $topics = $this->detectGuestTopics($message);

        // Table 6: park_activities
        if (!empty($topics['activities']) || empty($topics['is_specific'])) {
            $activities = ParkActivity::all();
            if ($activities->isNotEmpty()) {
                $context .= "\n[5. OFFICIAL PARK ACTIVITIES (FROM DATABASE park_activities)]:\n";
                foreach ($activities as $act) {
                    $context .= "- {$act->activity}: {$act->description}\n";
                }
            }
        }

        // Table 7: park_rules
        if (!empty($topics['rules']) || empty($topics['is_specific'])) {
            $rules = ParkRule::all();
            if ($rules->isNotEmpty()) {
                $context .= "\n[6. OFFICIAL PARK RULES & POLICIES (FROM DATABASE park_rules)]:\n";
                foreach ($rules as $r) {
                    $context .= "- {$r->rule_name}: {$r->rule_descriptions}\n";
                }
            }
        }

        // Table 8: park_events
        if (!empty($topics['events']) || empty($topics['is_specific'])) {
            $events = ParkEvent::where('is_active', true)->orderBy('date')->get();
            if ($events->isNotEmpty()) {
                $context .= "\n[7. ACTIVE PARK EVENTS & HAPPENINGS (FROM DATABASE park_events)]:\n";
                foreach ($events as $ev) {
                    $dateStr = $ev->date ? Carbon::parse($ev->date)->format('M d, Y') : 'Date TBA';
                    $dayStr = $ev->day ? " ({$ev->day})" : "";
                    $timeStr = $ev->time ? " at {$ev->time}" : "";
                    $context .= "- {$ev->title}: {$dateStr}{$dayStr}{$timeStr} - {$ev->event}\n";
                }
            }
        }

        // Table 9: feedbacks
        if (!empty($topics['feedbacks']) || empty($topics['is_specific'])) {
            $feedbackCount = Feedback::count();
            $feedbacks = Feedback::where('is_shown', true)->latest()->take(3)->get();
            if ($feedbackCount > 0 || $feedbacks->isNotEmpty()) {
                $avgStars = number_format((float) (Feedback::avg('stars') ?: 5.0), 1);
                $context .= "\n[8. GUEST REVIEWS & FEEDBACK (FROM DATABASE feedbacks)]:\n"
                    . "- Overall Rating: {$avgStars} / 5.0 stars ({$feedbackCount} verified reviews).\n";
                foreach ($feedbacks as $fb) {
                    $name = $fb->is_anonymous ? 'A guest' : ($fb->full_name ?: 'A guest');
                    $context .= "- {$name} ({$fb->stars} stars): \"{$fb->description}\"\n";
                }
            }
        }

        // Tables 10, 11 & 12: reservations, customers, reservation_guests
        if (!empty($topics['specific_id']) || !empty($topics['search_terms']) || (!empty($topics['reservations']) && !empty($topics['is_specific']))) {
            $matchedReservations = collect();

            if (!empty($topics['specific_id'])) {
                $foundById = Reservation::with(['reservationAmenities.amenity', 'reservationGuests.customer'])
                    ->find($topics['specific_id']);
                if ($foundById) {
                    $matchedReservations->push($foundById);
                }
            }

            if (!empty($topics['search_terms'])) {
                foreach ($topics['search_terms'] as $term) {
                    $found = Reservation::with(['reservationAmenities.amenity', 'reservationGuests.customer'])
                        ->where(function ($q) use ($term) {
                            $q->where('booker_name', 'like', "%{$term}%")
                              ->orWhere('phone', 'like', "%{$term}%")
                              ->orWhere('email', 'like', "%{$term}%");
                        })
                        ->take(3)
                        ->get();
                    $matchedReservations = $matchedReservations->merge($found);
                }
            }

            $matchedReservations = $matchedReservations->unique('id');

            if ($matchedReservations->isNotEmpty()) {
                $context .= "\n[9. GUEST RESERVATION STATUS (FROM DATABASE reservations, customers, reservation_guests)]:\n";
                foreach ($matchedReservations as $r) {
                    $ams = $r->reservationAmenities->map(fn ($ra) => ($ra->amenity?->amenities_name ?? 'Amenity') . " [{$ra->status}]")->implode(', ');
                    $guestList = $r->reservationGuests->map(fn ($g) => $g->customer ? "{$g->customer->first_name} {$g->customer->last_name}" : 'Guest')->implode(', ');
                    $dpStatus = $r->amount_paid >= ($r->total_amount * 0.5) ? 'Paid (50% deposit received)' : 'Pending deposit';

                    $context .= "- Reservation #{$r->id} for {$r->booker_name}:\n"
                        . "  * Status: {$r->status} ({$r->reservation_type})\n"
                        . "  * Dates & Slot: {$r->reservation_date} [{$r->start_slot}] to " . ($r->end_date ?: $r->reservation_date) . " [" . ($r->end_slot ?: $r->start_slot) . "]\n"
                        . "  * Number of Guests: {$r->number_of_guests}\n"
                        . "  * Amenities: " . ($ams ?: 'None recorded') . "\n"
                        . "  * Registered Companions: " . ($guestList ?: 'None recorded') . "\n"
                        . "  * Financials: Total: ₱" . number_format($r->total_amount, 2) . ", Paid: ₱" . number_format($r->amount_paid, 2) . ", Balance Due: ₱" . number_format($r->remaining_balance, 2) . " [{$r->payment_status}, Deposit: {$dpStatus}]\n";
                }
            }
        }

        // Connected Guides: Online Booking and How to Go
        if (!empty($topics['booking_guide']) || empty($topics['is_specific'])) {
            $context .= "\n[10. HOW TO BOOK A RESERVATION ONLINE (PROCEDURE & 50% NON-REFUNDABLE POLICY)]:\n"
                . "1. Click the 'Book Now' button on the website navigation bar.\n"
                . "2. Step 1: Either pick your visit date on the interactive calendar, or pick your desired amenity (Cottage 1-6, Payag 1-6, A-House 1-8, or Function Hall).\n"
                . "3. Step 2: Choose your session slot: Daytime (8:00 AM – 5:00 PM), Nighttime (6:00 PM – 8:00 AM next morning), or multi-day Continuous stay.\n"
                . "4. Step 3: Enter the primary guest information (Full name, phone, email) and companion headcount with optional swimming pool access.\n"
                . "5. Step 4: Pay the required 50% DOWNPAYMENT online to lock in and confirm your reservation.\n"
                . "CRITICAL POLICY REMINDER: The 50% downpayment is STRICTLY NON-REFUNDABLE (no refund policy), but rescheduling of dates can be requested if given prior notice.\n";
        }

        if (!empty($topics['directions']) || empty($topics['is_specific'])) {
            $context .= "\n[11. HOW TO GO / DIRECTIONS TO HINAGUAN NATURE PARK (LANDMARK & NAVIGATION)]:\n"
                . "- Location: Zone 2, Barangay Solana, Jasaan, Misamis Oriental.\n"
                . "- Landmark on the Highway: Drop off at 'Spring View Resort' (a popular swimming pool resort along the highway in Solana, Jasaan, right past the Solana Bridge).\n"
                . "- Inner Road Route: From the national highway right at the Spring View Resort turn-off, enter and take the inner road heading inland toward the river and mountains.\n"
                . "- Commute: From Cagayan de Oro City (Agora Bus Terminal) or neighboring towns, board any bus (Rural Transit), van, or jeep heading to Jasaan or Balingasag. Tell the driver or conductor to drop you off in Solana, Jasaan at the Spring View Resort corner.\n"
                . "- Inner Road Transport: At the Spring View junction, take a local 'habal-habal' (motorcycle taxi) directly to Hinaguan Nature Park, or drive through the inner road with your private vehicle.\n"
                . "- Google Maps & Waze: Searchable and navigable directly on Google Maps or Waze by typing 'Hinaguan Nature Park' or 'Spring View Resort'.\n";
        }

        return $context;
    }

    /**
     * Handle amenity availability & available dates inquiries in direct fallback mode.
     */
    private function handleAmenityAvailabilityInquiry(string $userMessage, bool $isBisaya = false, bool $isTagalog = false): ?string
    {
        $msgLower = strtolower($userMessage);

        $hasDatePattern = (bool) preg_match('/(?:today|tomorrow|karon|ngayon|ugma|bukas|tonight|weekend|sabado|linggo|domingo|monday|tuesday|wednesday|thursday|friday|saturday|sunday|\b(?:jan|feb|mar|apr|may|jun|jul|aug|sep|sept|oct|nov|dec)[a-z]*\s+\d{1,2}|\d{4}-\d{1,2}-\d{1,2}|\d{1,2}\/\d{1,2}(?:\/\d{2,4})?)/i', $msgLower);

        $isAvailabilityInquiry = (bool) (
            preg_match('/(?:availab|when|date|petsa|kanus-?a|kailan|bakante|vacant|free|open|occup|schedule|what\s*day|unsa\s*nga\s*adlaw|anong\s*araw)/i', $msgLower)
            || preg_match('/(?:can\s+(?:i|we)|pwede\s+(?:ba)?|possible\s+to|may\s+pagka-?taon|posible)\s+(?:to\s+)?(?:book|reserve|get|take|stay|avail)/i', $msgLower)
            || ($hasDatePattern && preg_match('/(?:book|reserve|stay|visit|rent)/i', $msgLower))
        );
        $mentionsAmenity = (bool) preg_match('/(?:payag|cottage|a-?house|ahouse|function\s*hall|cabin|room|kubo)/i', $msgLower);

        if (!$isAvailabilityInquiry || !$mentionsAmenity) {
            return null;
        }

        $allAmenities = Amenity::where('status', true)->get();
        if ($allAmenities->isEmpty()) {
            return null;
        }

        $todayStr = now()->toDateString();

        // 1. Check for specific amenity mention with number or exact name
        // e.g. "Payag 4", "Cottage 2", "A-House 1", "Function Hall"
        $targetAmenity = null;

        // Try exact match against amenity names
        foreach ($allAmenities as $am) {
            $amLower = strtolower($am->amenities_name);
            $amNorm = str_replace(['-', ' '], '', $amLower);
            $msgNorm = str_replace(['-', ' '], '', $msgLower);

            if (str_contains($msgNorm, $amNorm)) {
                $targetAmenity = $am;
                break;
            }
        }

        // If specific amenity found
        if ($targetAmenity) {
            $reservations = ReservationAmenity::with('reservation')
                ->where('amenity_id', $targetAmenity->id)
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', '!=', 'Completed');
                })
                ->whereHas('reservation', function ($rq) {
                    $rq->whereNotIn('status', ['Cancelled', 'Checked Out', 'cancelled', 'checked out', 'checked_out', 'checked-out']);
                })
                ->where(function ($q) use ($todayStr) {
                    $q->where('start_date', '>=', $todayStr)
                      ->orWhere('end_date', '>=', $todayStr)
                      ->orWhereHas('reservation', function ($rq) use ($todayStr) {
                          $rq->where('reservation_date', '>=', $todayStr)->orWhere('end_date', '>=', $todayStr);
                      });
                })
                ->orderBy('start_date', 'asc')
                ->get();

            // Check if user asked about a specific date (e.g. "today", "tomorrow", "nov 25", or specific date)
            $parsedDate = null;
            if (preg_match('/\b(?:today|karon|ngayon)\b/i', $msgLower)) {
                $parsedDate = now()->toDateString();
            } elseif (preg_match('/\b(?:tomorrow|ugma|bukas)\b/i', $msgLower)) {
                $parsedDate = now()->addDay()->toDateString();
            } elseif (preg_match('/\b(?:tonight|karong\s+gabii|ngayong\s+gabi)\b/i', $msgLower)) {
                $parsedDate = now()->toDateString();
            } elseif (preg_match('/\b(?:this|next)?\s*(?:monday|tuesday|wednesday|thursday|friday|saturday|sunday|sabado|linggo|domingo)\b/i', $msgLower, $dm)) {
                try {
                    $dayMap = ['sabado' => 'saturday', 'linggo' => 'sunday', 'domingo' => 'sunday'];
                    $rawDay = strtolower(trim($dm[0]));
                    foreach ($dayMap as $fil => $eng) {
                        $rawDay = str_replace($fil, $eng, $rawDay);
                    }
                    $parsedDate = Carbon::parse($rawDay)->toDateString();
                } catch (\Exception $e) {}
            } elseif (preg_match('/(?:on\s+|sa\s+)?(\d{4}-\d{1,2}-\d{1,2})/i', $msgLower, $dm)) {
                try {
                    $parsedDate = Carbon::parse($dm[1])->toDateString();
                } catch (\Exception $e) {}
            } elseif (preg_match('/(?:on\s+|sa\s+)?((?:january|february|march|april|may|june|july|august|september|october|november|december|jan|feb|mar|apr|jun|jul|aug|sep|sept|oct|nov|dec)[a-z]*\s+\d{1,2}(?:st|nd|rd|th)?(?:\s*,\s*\d{4})?)/i', $msgLower, $dm)) {
                try {
                    $parsedDate = Carbon::parse($dm[1])->toDateString();
                } catch (\Exception $e) {}
            } elseif (preg_match('/(?:on\s+|sa\s+)?(\d{1,2}(?:st|nd|rd|th)?\s+(?:of\s+)?(?:january|february|march|april|may|june|july|august|september|october|november|december|jan|feb|mar|apr|jun|jul|aug|sep|sept|oct|nov|dec)[a-z]*(?:\s*,\s*\d{4})?)/i', $msgLower, $dm)) {
                try {
                    $clean = preg_replace('/(\d+)(?:st|nd|rd|th)\s+(?:of\s+)?/i', '$1 ', $dm[1]);
                    $parsedDate = Carbon::parse($clean)->toDateString();
                } catch (\Exception $e) {}
            } elseif (preg_match('/(?:on\s+|sa\s+)?(\d{1,2}\/\d{1,2}(?:\/\d{2,4})?)/i', $msgLower, $dm)) {
                try {
                    $parsedDate = Carbon::parse($dm[1])->toDateString();
                } catch (\Exception $e) {}
            }

            $priceStr = "₱" . number_format((float) $targetAmenity->daytime_price, 2);

            // If a specific target date was queried by user
            if ($parsedDate) {
                $isReservedOnDate = $reservations->contains(function ($ra) use ($parsedDate, $todayStr) {
                    $res = $ra->reservation;
                    $s = $ra->start_date ? $ra->start_date->toDateString() : ($res?->reservation_date ? $res->reservation_date->toDateString() : $todayStr);
                    $e = $ra->end_date ? $ra->end_date->toDateString() : ($res?->end_date ? $res->end_date->toDateString() : $s);
                    return $parsedDate >= $s && $parsedDate <= $e;
                });

                $formattedDate = Carbon::parse($parsedDate)->format('F j, Y');

                if ($isReservedOnDate) {
                    if ($isBisaya) {
                        return "Ang {$targetAmenity->amenities_name} kay nareserba na sa maong petsa ({$formattedDate}).\n\nApan abli ug bakante kini sa ubang mga petsa, o pwede ka mopili sa laing parehas nga amenity! I-click ang **Book via Chat** o **Book Now** aron makita ang tanang bakante.";
                    } elseif ($isTagalog) {
                        return "Ang {$targetAmenity->amenities_name} po ay may nakareserba na sa petsang iyon ({$formattedDate}).\n\nNgunit available po ito sa ibang darating na mga petsa, o maaari kayong pumili ng ibang bakanteng amenity! I-click lamang po ang **Book via Chat** o **Book Now** para makita ang mga bukas.";
                    } else {
                        return "{$targetAmenity->amenities_name} is already reserved on {$formattedDate}.\n\nHowever, it is open and available on other dates, or you can choose an alternative open amenity! Feel free to click **Book via Chat** or the **Book Now** button to check all open dates.";
                    }
                } else {
                    $inclNote = stripos($targetAmenity->amenities_name, 'a-house') !== false
                        ? " (includes free entrance & swimming pool access for 2 guests)"
                        : " (regular entrance and pool access apply separately)";

                    if ($isBisaya) {
                        return "Oo, available kaayo ang {$targetAmenity->amenities_name} ({$priceStr}) sa {$formattedDate}! 🌿{$inclNote}\n\nSigurado ba ka nga gusto nimo i-reserve ang {$targetAmenity->amenities_name}, o gusto ba nimo nga ipakita nako ang tanang available nga amenities nianang petsaha?";
                    } elseif ($isTagalog) {
                        return "Opo, available na available po ang {$targetAmenity->amenities_name} ({$priceStr}) sa {$formattedDate}! 🌿{$inclNote}\n\nSigurado po ba kayong nais ninyong i-reserve ang {$targetAmenity->amenities_name}, o nais niyo po bang ipakita ko ang lahat ng available amenities sa petsang iyan?";
                    } else {
                        return "Yes! {$targetAmenity->amenities_name} ({$priceStr}) is available on {$formattedDate}! 🌿{$inclNote}\n\nAre you sure you would like to reserve {$targetAmenity->amenities_name}, or would you like me to show you all the available amenities for that date?";
                    }
                }
            }

            // If no specific date was asked (e.g. "what date is the payag 4 available?")
            if ($reservations->isNotEmpty()) {
                $reservedRanges = [];
                foreach ($reservations as $ra) {
                    $res = $ra->reservation;
                    $s = $ra->start_date ? $ra->start_date->toDateString() : ($res?->reservation_date ? $res->reservation_date->toDateString() : $todayStr);
                    $e = $ra->end_date ? $ra->end_date->toDateString() : ($res?->end_date ? $res->end_date->toDateString() : $s);
                    $slot = $ra->start_slot ?: ($res?->start_slot ?? 'Daytime');

                    $sFmt = Carbon::parse($s)->format('M j, Y');
                    $eFmt = Carbon::parse($e)->format('M j, Y');
                    $rangeStr = ($s === $e) ? "{$sFmt} [{$slot}]" : "{$sFmt} to {$eFmt} [{$slot}]";
                    $reservedRanges[] = "• {$rangeStr}";
                }

                $bookedList = implode("\n", $reservedRanges);

                if ($isBisaya) {
                    return "Ang {$targetAmenity->amenities_name} ({$priceStr}) kay abli ug available sa kadaghanang petsa!\n\nNareserba lang kini sa mosunod nga petsa:\n{$bookedList}\n\nAng tanang ubang petsa (apil ang karon ug ubang adlaw) kay libre ug bakante pa kaayo! Pwede nimo i-click ang **Book via Chat** o ang **Book Now** button sa website aron makapili ka sa imong target date.";
                } elseif ($isTagalog) {
                    return "Ang {$targetAmenity->amenities_name} ({$priceStr}) po ay available at bukas sa halos lahat ng darating na petsa!\n\nNareserba lamang po ito sa mga sumusunod na petsa:\n{$bookedList}\n\nLahat po ng iba pang petsa (kasama ang ngayon, bukas, at iba pang araw) ay bakante at puwedeng-puwede ninyong i-book! I-click lamang po ang **Book via Chat** o ang **Book Now** button sa website upang piliin ang inyong target date.";
                } else {
                    return "{$targetAmenity->amenities_name} ({$priceStr}) is open and available for booking on almost all dates!\n\nIt is currently reserved only on the following date(s):\n{$bookedList}\n\nAll other upcoming dates (including today, tomorrow, and surrounding days) are wide open! You can click **Book via Chat** or use the **Book Now** button on our website to pick your date and secure your reservation.";
                }
            } else {
                if ($isBisaya) {
                    return "Nindot nga balita! Ang {$targetAmenity->amenities_name} ({$priceStr}) kay 100% available ug walay nakareserba sa tanang umaabot nga petsa.\n\nMahimo kang mopili sa bisan unsang petsa pinaagi sa pag-click sa **Book via Chat** o sa **Book Now** button!";
                } elseif ($isTagalog) {
                    return "Magandang balita po! Ang {$targetAmenity->amenities_name} ({$priceStr}) ay 100% available at walang nakareserba sa darating na mga petsa.\n\nMaaari kayong pumili ng kahit anong petsa sa pamamagitan ng pag-click sa **Book via Chat** o sa **Book Now** button!";
                } else {
                    return "Good news! {$targetAmenity->amenities_name} ({$priceStr}) currently has NO upcoming reservations and is 100% available on all upcoming dates!\n\nYou can click **Book via Chat** or use the **Book Now** button on our website to pick your preferred date and reserve it.";
                }
            }
        }

        // 2. If general category inquiry (e.g. "what dates are payags available?", "are cottages available?")
        $category = null;
        if (preg_match('/payag|hut|kubo/i', $msgLower)) {
            $category = 'Payag';
        } elseif (preg_match('/cottage|shed/i', $msgLower)) {
            $category = 'Cottage';
        } elseif (preg_match('/a-?house|ahouse|cabin|room/i', $msgLower)) {
            $category = 'A-House';
        } elseif (preg_match('/function\s*hall|hall|event/i', $msgLower)) {
            $category = 'Function Hall';
        }

        if ($category) {
            $catAmenities = $allAmenities->filter(fn ($a) => stripos($a->amenities_name, $category) !== false);

            if ($catAmenities->isNotEmpty()) {
                $statusLines = [];
                foreach ($catAmenities as $am) {
                    $hasRes = ReservationAmenity::with('reservation')
                        ->where('amenity_id', $am->id)
                        ->where(function ($q) {
                            $q->whereNull('status')->orWhere('status', '!=', 'Completed');
                        })
                        ->whereHas('reservation', function ($rq) {
                            $rq->whereNotIn('status', ['Cancelled', 'Checked Out', 'cancelled', 'checked out', 'checked_out', 'checked-out']);
                        })
                        ->where(function ($q) use ($todayStr) {
                            $q->where('start_date', '>=', $todayStr)
                              ->orWhere('end_date', '>=', $todayStr)
                              ->orWhereHas('reservation', function ($rq) use ($todayStr) {
                                  $rq->where('reservation_date', '>=', $todayStr)->orWhere('end_date', '>=', $todayStr);
                              });
                        })
                        ->first();

                    if ($hasRes) {
                        $res = $hasRes->reservation;
                        $s = $hasRes->start_date ? $hasRes->start_date->toDateString() : ($res?->reservation_date ? $res->reservation_date->toDateString() : $todayStr);
                        $e = $hasRes->end_date ? $hasRes->end_date->toDateString() : ($res?->end_date ? $res->end_date->toDateString() : $s);
                        $sFmt = Carbon::parse($s)->format('M j');
                        $eFmt = Carbon::parse($e)->format('M j');
                        $dateTxt = ($s === $e) ? $sFmt : "{$sFmt} - {$eFmt}";
                        $statusLines[] = "• **{$am->amenities_name}**: Reserved on {$dateTxt} (available on other dates)";
                    } else {
                        $statusLines[] = "• **{$am->amenities_name}**: Available on all upcoming dates";
                    }
                }

                $listTxt = implode("\n", $statusLines);

                if ($isBisaya) {
                    return "Mao kini ang availability sa among mga {$category}s:\n{$listTxt}\n\nPwede ka mag-book sa imong gustong petsa pinaagi sa pag-click sa **Book via Chat** o **Book Now** button!";
                } elseif ($isTagalog) {
                    return "Narito po ang availability ng aming mga {$category}:\n{$listTxt}\n\nMaaari po kayong mag-book sa inyong napiling petsa sa pamamagitan ng pag-click sa **Book via Chat** o **Book Now** button!";
                } else {
                    return "Here is the current availability for our {$category}s:\n{$listTxt}\n\nYou can reserve your preferred dates by clicking **Book via Chat** or using the **Book Now** button on our website!";
                }
            }
        }

        return null;
    }
}
