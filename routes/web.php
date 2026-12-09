<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\StaffChatbotController;
use App\Http\Controllers\GuestChatbotController;
use App\Http\Controllers\AdminChatbotController;
use App\Http\Controllers\HomeController;
use App\Mail\ReservationQrMail;
use App\Models\ActivityLog;
use App\Models\Amenity;
use App\Models\Customer;
use App\Models\Feedback;
use App\Models\Reservation;
use App\Models\ReservationAmenity;
use App\Models\ReservationGuest;
use App\Models\StaffAccount;
use App\Services\WeatherService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

// ── Continuous Stay & Booking slot helpers ─────────────────────────────────
$formatLocalDate = function ($val, ?string $column = null): ?string {
    if (! $val) return null;
    $raw = null;
    if ($column && is_object($val) && method_exists($val, 'getRawOriginal')) {
        $raw = $val->getRawOriginal($column);
    }
    if ($column && is_array($val)) {
        $raw = $val[$column] ?? null;
    }
    $raw = $raw ?? ($column && is_object($val) ? ($val->{$column} ?? null) : $val);
    if (! $raw) return null;
    if (is_string($raw)) {
        return substr(trim($raw), 0, 10);
    }
    if ($raw instanceof \DateTimeInterface) {
        return $raw->setTimezone(new \DateTimeZone(config('app.timezone', 'Asia/Manila')))->format('Y-m-d');
    }
    return \Illuminate\Support\Carbon::parse($raw)->format('Y-m-d');
};

// Returns an array of [$dateString, $slotType] pairs for a continuous stay.
// $slotType is either 'Daytime' or 'Nighttime'.
$continuousSlotTimeline = function (string $startDate, ?string $endDate = null, string $startSlot = 'Daytime', string $endSlot = 'Daytime'): array {
    $start = \Illuminate\Support\Carbon::parse($startDate)->startOfDay();
    $end = $endDate ? \Illuminate\Support\Carbon::parse($endDate)->startOfDay() : $start->copy();
    
    // Normalize slots (clean out Aircon if present)
    if (str_contains($startSlot, 'NightToDay')) {
        $cleanStartSlot = 'Nighttime';
    } elseif (str_contains($startSlot, 'DayToNight') || str_contains($startSlot, 'Daytime') || str_starts_with($startSlot, 'Day')) {
        $cleanStartSlot = 'Daytime';
    } else {
        $cleanStartSlot = 'Nighttime';
    }

    if (str_contains($endSlot, 'NightToDay')) {
        $cleanEndSlot = 'Daytime';
    } elseif (str_contains($endSlot, 'DayToNight') || str_contains($endSlot, 'Nighttime') || str_ends_with($endSlot, 'Night')) {
        $cleanEndSlot = 'Nighttime';
    } else {
        $cleanEndSlot = 'Daytime';
    }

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
};

// Returns day count, night count, and total days span for a continuous booking
$calculateContinuousSlotsCount = function (string $startDate, ?string $endDate = null, string $startSlot = 'Daytime', string $endSlot = 'Daytime') use ($continuousSlotTimeline): array {
    $timeline = $continuousSlotTimeline($startDate, $endDate, $startSlot, $endSlot);
    $dayCount = 0;
    $nightCount = 0;
    foreach ($timeline as [$d, $s]) {
        if ($s === 'Daytime') {
            $dayCount++;
        } else {
            $nightCount++;
        }
    }
    $start = \Illuminate\Support\Carbon::parse($startDate)->startOfDay();
    $end = $endDate ? \Illuminate\Support\Carbon::parse($endDate)->startOfDay() : $start->copy();
    return [
        'day_count' => $dayCount,
        'night_count' => $nightCount,
        'total_slots' => count($timeline),
        'days_span' => max(1, $start->diffInDays($end) + 1),
    ];
};

// Returns timeline for an existing ReservationAmenity / Reservation model
$getReservationAmenityTimeline = function ($ra, $res = null) use ($continuousSlotTimeline, $formatLocalDate): array {
    $startDate = $formatLocalDate($ra, 'start_date') ?: $formatLocalDate($res, 'reservation_date');

    if (! $startDate) {
        return [];
    }

    $endDate = $formatLocalDate($ra, 'end_date') ?: ($formatLocalDate($res, 'end_date') ?: $startDate);

    $pricingType = (is_object($ra) ? ($ra->pricing_type ?? null) : ($ra['pricing_type'] ?? null))
        ?? ($res?->entranceFee?->pricing_type ?? 'Daytime');
    $baseType = rtrim(str_replace([' Aircon', 'Aircon'], '', $pricingType));

    $raStartSlot = is_object($ra) ? ($ra->getRawOriginal('start_slot') ?? $ra->start_slot) : ($ra['start_slot'] ?? null);
    $resStartSlot = $res ? ($res->getRawOriginal('start_slot') ?? $res->start_slot) : null;
    $startSlot = $raStartSlot ?: ($resStartSlot ?: ($baseType ?: 'Daytime'));

    $raEndSlot = is_object($ra) ? ($ra->getRawOriginal('end_slot') ?? $ra->end_slot) : ($ra['end_slot'] ?? null);
    $resEndSlot = $res ? ($res->getRawOriginal('end_slot') ?? $res->end_slot) : null;
    $endSlot = $raEndSlot ?: ($resEndSlot ?: ($raStartSlot ?: ($resStartSlot ?: ($baseType ?: 'Daytime'))));

    // Early check-in: guest arrived before the scheduled start — occupy the amenity
    // from actual check-in until the original scheduled checkout (end_date/end_slot).
    // Note: Do NOT pull forward future mid-stay amenities that have an explicit start date after the reservation start.
    if ($res) {
        $resStatus = strtolower(trim((string) ($res->status ?? '')));
        $isCheckedIn = in_array($resStatus, ['checked in', 'checked-in', 'checked_in', 'active'], true);
        $raExplicitStartDate = $formatLocalDate($ra, 'start_date');
        $resStartDate = $formatLocalDate($res, 'reservation_date');

        $isFutureMidStayAmenity = $raExplicitStartDate && $resStartDate && $raExplicitStartDate > $resStartDate;

        if ($isCheckedIn && $res->check_in && ! $isFutureMidStayAmenity) {
            $checkInCarbon = \Illuminate\Support\Carbon::parse($res->check_in);
            $checkInDate = $checkInCarbon->toDateString();

            if ($checkInDate < $startDate) {
                $settings = \App\Models\ParkSetting::first();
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
        return $continuousSlotTimeline($startDate, $endDate, $startSlot, $endSlot);
    }

    return match ($baseType) {
        'Daytime' => [[$startDate, 'Daytime']],
        'Nighttime' => [[$startDate, 'Nighttime']],
        'DayToNight' => [[$startDate, 'Daytime'], [$startDate, 'Nighttime']],
        'NightToDay' => [[$startDate, 'Nighttime'], [\Illuminate\Support\Carbon::parse($startDate)->addDay()->toDateString(), 'Daytime']],
        default => [[$startDate, 'Daytime']],
    };
};

// Returns true when an amenity is already booked across any portion of a continuous range
$isAmenityRangeTaken = function (string $amenityId, string $startDate, ?string $endDate = null, string $startSlot = 'Daytime', string $endSlot = 'Daytime', ?int $excludeReservationId = null) use ($continuousSlotTimeline, $getReservationAmenityTimeline): bool {
    $requestedTimeline = $continuousSlotTimeline($startDate, $endDate, $startSlot, $endSlot);
    if (empty($requestedTimeline)) {
        return false;
    }

    $dates = array_unique(array_column($requestedTimeline, 0));
    $minDate = min($dates);
    $maxDate = max($dates);

    $activeAmenities = ReservationAmenity::query()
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
            // Amenity's own start_date / end_date overlap
            $q->where(function ($aq) use ($minDate, $maxDate) {
                $aq->whereNotNull('start_date')
                   ->whereDate('start_date', '<=', $maxDate)
                   ->where(function ($sub) use ($minDate) {
                       $sub->whereDate('end_date', '>=', $minDate)
                           ->orWhere(function ($sub2) use ($minDate) {
                               $sub2->whereNull('end_date')
                                    ->whereDate('start_date', '>=', \Illuminate\Support\Carbon::parse($minDate)->subDays(2)->toDateString());
                           });
                   });
            })
            // OR parent reservation's reservation_date / end_date overlap
            ->orWhereHas('reservation', function ($rq) use ($minDate, $maxDate) {
                $rq->whereDate('reservation_date', '<=', $maxDate)
                   ->where(function ($sub) use ($minDate) {
                       $sub->whereDate('end_date', '>=', $minDate)
                           ->orWhere(function ($sub2) use ($minDate) {
                               $sub2->whereNull('end_date')
                                    ->whereDate('reservation_date', '>=', \Illuminate\Support\Carbon::parse($minDate)->subDays(2)->toDateString());
                           });
                   });
            })
            // OR parent reservation is currently Checked In (active on site)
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

    foreach ($activeAmenities as $ra) {
        $res = $ra->reservation;
        if (! $res) continue;

        $resStatus = strtolower(trim((string) $res->status));
        if (in_array($resStatus, ['cancelled', 'checked out', 'checkedout', 'checked-out', 'no show', 'noshow', 'no_show'], true)) {
            continue;
        }

        if ($excludeReservationId !== null && (int) $res->id === (int) $excludeReservationId) {
            continue;
        }

        $existingTimeline = $getReservationAmenityTimeline($ra, $res);
        $isCheckedIn = in_array($resStatus, ['checked in', 'checked-in', 'checked_in', 'active'], true);

        foreach ($existingTimeline as [$d, $s]) {
            if (isset($reqMap["{$d}_{$s}"])) {
                return true;
            }
        }

        // Fallback for active stays with no computed timeline
        if (empty($existingTimeline) && $isCheckedIn) {
            $todayStr = now()->toDateString();
            $settings = \App\Models\ParkSetting::first();
            $daytimeEnd = $settings->daytime_end ?? '18:00';
            $currentTime = now()->format('H:i');
            $currentSlot = ($currentTime < $daytimeEnd) ? 'Daytime' : 'Nighttime';
            if (isset($reqMap["{$todayStr}_{$currentSlot}"])) {
                return true;
            }
        }
    }

    return false;
};

// Backward-compatible single-slot conflict helper
$isAmenitySlotTaken = function (string $amenityId, string $date, string $slot, ?int $excludeReservationId = null) use ($isAmenityRangeTaken): bool {
    $baseSlot = rtrim(str_replace([' Aircon', 'Aircon'], '', $slot));
    return match ($baseSlot) {
        'Daytime' => $isAmenityRangeTaken($amenityId, $date, $date, 'Daytime', 'Daytime', $excludeReservationId),
        'Nighttime' => $isAmenityRangeTaken($amenityId, $date, $date, 'Nighttime', 'Nighttime', $excludeReservationId),
        'DayToNight' => $isAmenityRangeTaken($amenityId, $date, $date, 'Daytime', 'Nighttime', $excludeReservationId),
        'NightToDay' => $isAmenityRangeTaken($amenityId, $date, \Illuminate\Support\Carbon::parse($date)->addDay()->toDateString(), 'Nighttime', 'Daytime', $excludeReservationId),
        default => false,
    };
};

// Returns the checkout datetime (Carbon) for a continuous stay amenity or reservation
$amenityContinuousCheckoutAt = function (?string $endDate, string $endSlot = 'Daytime'): ?\Illuminate\Support\Carbon {
    if (! $endDate) {
        return null;
    }

    $settings = \App\Models\ParkSetting::first();
    $dayEnd = \Illuminate\Support\Carbon::parse($settings->daytime_end ?? '18:00');
    $nightEnd = \Illuminate\Support\Carbon::parse($settings->nighttime_end ?? '06:00');

    $base = \Illuminate\Support\Carbon::parse($endDate);
    $cleanEndSlot = str_contains($endSlot, 'Night') ? 'Nighttime' : 'Daytime';

    if ($cleanEndSlot === 'Nighttime') {
        return $base->copy()->addDay()->setTime($nightEnd->hour, $nightEnd->minute);
    }

    return $base->copy()->setTime($dayEnd->hour, $dayEnd->minute);
};

// Returns checkout datetime for a single legacy slot
$amenityCheckoutAt = function (?string $date, ?string $slot): ?\Illuminate\Support\Carbon {
    if (! $date || ! $slot) {
        return null;
    }

    $settings = \App\Models\ParkSetting::first();
    $dayEnd = \Illuminate\Support\Carbon::parse($settings->daytime_end ?? '18:00');
    $nightEnd = \Illuminate\Support\Carbon::parse($settings->nighttime_end ?? '06:00');

    $base = \Illuminate\Support\Carbon::parse($date);
    $baseSlot = str_replace([' Aircon', 'Aircon'], '', $slot);

    return match (true) {
        str_contains($baseSlot, 'DayToNight') => $base->copy()->addDay()->setTime($nightEnd->hour, $nightEnd->minute),
        str_contains($baseSlot, 'NightToDay') => $base->copy()->addDay()->setTime($dayEnd->hour, $dayEnd->minute),
        str_contains($baseSlot, 'Daytime') => $base->copy()->setTime($dayEnd->hour, $dayEnd->minute),
        str_contains($baseSlot, 'Nighttime') => $base->copy()->addDay()->setTime($nightEnd->hour, $nightEnd->minute),
        default => null,
    };
};

// Returns the start datetime (Carbon) for an amenity based on start_date and start_slot
$amenityStartsAt = function (?string $startDate, string $startSlot = 'Daytime'): ?\Illuminate\Support\Carbon {
    if (! $startDate) {
        return null;
    }

    $settings = \App\Models\ParkSetting::first();
    $dayStart = \Illuminate\Support\Carbon::parse($settings->daytime_start ?? '08:00');
    $nightStart = \Illuminate\Support\Carbon::parse($settings->nighttime_start ?? '18:00');

    $base = \Illuminate\Support\Carbon::parse($startDate);
    $cleanStartSlot = str_contains($startSlot, 'Night') ? 'Nighttime' : 'Daytime';

    if ($cleanStartSlot === 'Nighttime') {
        return $base->copy()->setTime($nightStart->hour, $nightStart->minute);
    }

    return $base->copy()->setTime($dayStart->hour, $dayStart->minute);
};

// Returns the checkout Carbon datetime for a reservation based ONLY on its
// master stay schedule (reservation_date / end_date / end_slot / total_days).
// Amenity rows are intentionally ignored: amenities are boundary-enforced to
// never exceed the master schedule, so the reservation's own checkout date is
// the single source of truth for checkout reminders and counters.
$computeReservationCheckoutAt = function ($reservation) use ($amenityCheckoutAt, $amenityContinuousCheckoutAt): ?\Illuminate\Support\Carbon {
    if (! $reservation) {
        return null;
    }

    $startDate = $reservation->reservation_date;
    if (! $startDate) {
        return null;
    }

    $totalDays = max(1, (int) ($reservation->total_days ?? 1));
    $endDate = $reservation->end_date ?: ($totalDays > 1 ? \Illuminate\Support\Carbon::parse($startDate)->addDays($totalDays - 1)->toDateString() : $startDate);
    $endSlot = $reservation->end_slot ?: ($reservation->entranceFee?->pricing_type ?: $reservation->start_slot ?: 'Daytime');

    if ($reservation->end_date || $totalDays > 1) {
        return $amenityContinuousCheckoutAt($endDate, $endSlot);
    }

    return $amenityCheckoutAt($startDate, $endSlot);
};

$reservationCheckoutAt = function (?string $date, array $slots, ?string $endDate = null, ?string $endSlot = null) use ($amenityCheckoutAt, $amenityContinuousCheckoutAt): ?\Illuminate\Support\Carbon {
    if (! $date) {
        return null;
    }

    if ($endDate) {
        return $amenityContinuousCheckoutAt($endDate, $endSlot ?: 'Daytime');
    }

    $latest = null;
    foreach ($slots as $slot) {
        $end = $amenityCheckoutAt($date, $slot);
        if ($end && (! $latest || $end->gt($latest))) {
            $latest = $end;
        }
    }

    return $latest;
};

// Returns broken down occupied (Checked In) and reserved (Pending/Confirmed) amenity IDs across a continuous timeline
$getAmenityStatusForContinuousRange = function (string $startDate, ?string $endDate = null, string $startSlot = 'Daytime', string $endSlot = 'Daytime', ?int $excludeReservationId = null) use ($continuousSlotTimeline, $getReservationAmenityTimeline): array {
    $occupied = [];
    $reserved = [];

    $requestedTimeline = $continuousSlotTimeline($startDate, $endDate, $startSlot, $endSlot);
    if (! empty($requestedTimeline)) {
        $dates = array_unique(array_column($requestedTimeline, 0));
        $minDate = min($dates);
        $maxDate = max($dates);

        $activeAmenities = ReservationAmenity::query()
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhere('status', '!=', 'Completed');
            })
            ->whereHas('reservation', function ($rq) use ($excludeReservationId) {
                $rq->whereNotIn('status', ['Cancelled', 'Checked Out', 'cancelled', 'checked out', 'checked_out', 'checked-out']);
                if ($excludeReservationId) {
                    $rq->where('id', '!=', $excludeReservationId);
                }
            })
            ->where(function ($q) use ($minDate, $maxDate) {
                // Amenity's own start_date / end_date overlap
                $q->where(function ($aq) use ($minDate, $maxDate) {
                    $aq->whereNotNull('start_date')
                       ->whereDate('start_date', '<=', $maxDate)
                       ->where(function ($sub) use ($minDate) {
                           $sub->whereDate('end_date', '>=', $minDate)
                               ->orWhere(function ($sub2) use ($minDate) {
                                   $sub2->whereNull('end_date')
                                        ->whereDate('start_date', '>=', \Illuminate\Support\Carbon::parse($minDate)->subDays(2)->toDateString());
                               });
                       });
                })
                // OR parent reservation's reservation_date / end_date overlap
                ->orWhereHas('reservation', function ($rq) use ($minDate, $maxDate) {
                    $rq->whereDate('reservation_date', '<=', $maxDate)
                       ->where(function ($sub) use ($minDate) {
                           $sub->whereDate('end_date', '>=', $minDate)
                               ->orWhere(function ($sub2) use ($minDate) {
                                   $sub2->whereNull('end_date')
                                        ->whereDate('reservation_date', '>=', \Illuminate\Support\Carbon::parse($minDate)->subDays(2)->toDateString());
                               });
                       });
                })
                // OR parent reservation is currently Checked In (active on site)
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

        $todayStr = now()->toDateString();
        $settings = \App\Models\ParkSetting::first();
        $daytimeEnd = $settings->daytime_end ?? '18:00';
        $currentTime = now()->format('H:i');
        $currentSlot = ($currentTime < $daytimeEnd) ? 'Daytime' : 'Nighttime';
        $todaySlotKey = "{$todayStr}_{$currentSlot}";

        foreach ($activeAmenities as $ra) {
            if (! $ra->amenity_id) continue;
            $res = $ra->reservation;
            if (! $res) continue;
            if ($excludeReservationId && (int)$res->id === (int)$excludeReservationId) continue;

            $resStatus = strtolower(trim((string) $res->status));
            if (in_array($resStatus, ['cancelled', 'checked out', 'checkedout', 'checked-out'], true)) {
                continue;
            }

            $existingTimeline = $getReservationAmenityTimeline($ra, $res);
            $isCheckedIn = in_array($resStatus, ['checked in', 'checked-in', 'checked_in', 'active'], true) && empty($res->check_out);
            $matched = false;
            foreach ($existingTimeline as [$d, $s]) {
                if (isset($reqMap["{$d}_{$s}"])) {
                    $matched = true;
                    break;
                }
            }

            if (! $matched && $isCheckedIn && isset($reqMap[$todaySlotKey])) {
                $matched = true;
            }

            if ($matched) {
                if ($isCheckedIn) {
                    $occupied[] = (string) $ra->amenity_id;
                } else {
                    $reserved[] = (string) $ra->amenity_id;
                }
            }
        }
    }

    $occupied = array_values(array_unique($occupied));
    $reserved = array_values(array_unique(array_diff($reserved, $occupied)));

    return [
        'occupied' => $occupied,
        'reserved' => $reserved,
    ];
};

// Returns list of occupied/taken amenity IDs across a continuous timeline
$occupiedAmenityIdsForContinuousRange = function (string $startDate, ?string $endDate = null, string $startSlot = 'Daytime', string $endSlot = 'Daytime', ?int $excludeReservationId = null) use ($getAmenityStatusForContinuousRange): array {
    $res = $getAmenityStatusForContinuousRange($startDate, $endDate, $startSlot, $endSlot, $excludeReservationId);
    return array_values(array_unique(array_merge($res['occupied'], $res['reserved'])));
};

$occupiedAmenityIdsForSlot = function (string $date, string $slot) use ($occupiedAmenityIdsForContinuousRange): array {
    $baseSlot = rtrim(str_replace([' Aircon', 'Aircon'], '', $slot));
    return match ($baseSlot) {
        'Daytime' => $occupiedAmenityIdsForContinuousRange($date, $date, 'Daytime', 'Daytime'),
        'Nighttime' => $occupiedAmenityIdsForContinuousRange($date, $date, 'Nighttime', 'Nighttime'),
        'DayToNight' => $occupiedAmenityIdsForContinuousRange($date, $date, 'Daytime', 'Nighttime'),
        'NightToDay' => $occupiedAmenityIdsForContinuousRange($date, \Illuminate\Support\Carbon::parse($date)->addDay()->toDateString(), 'Nighttime', 'Daytime'),
        default => [],
    };
};

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::post('/chatbot', [StaffChatbotController::class, 'chat'])->name('chatbot.chat');
Route::get('/chatbot/history', [StaffChatbotController::class, 'history'])->name('chatbot.history');
Route::post('/chatbot/clear', [StaffChatbotController::class, 'clear'])->name('chatbot.clear');
Route::get('/chatbot/proactive', [StaffChatbotController::class, 'proactiveMessage'])->name('chatbot.proactive');
Route::get('/chatbot/pdf/{token}', [StaffChatbotController::class, 'downloadPdf'])->name('chatbot.pdf');
Route::post('/chatbot/pdf/export', [StaffChatbotController::class, 'exportPdf'])->name('chatbot.pdf.export');

Route::post('/admin-chatbot', [AdminChatbotController::class, 'chat'])->name('admin.chatbot.chat');
Route::get('/admin-chatbot/history', [AdminChatbotController::class, 'history'])->name('admin.chatbot.history');
Route::post('/admin-chatbot/clear', [AdminChatbotController::class, 'clear'])->name('admin.chatbot.clear');
Route::get('/admin-chatbot/proactive', [AdminChatbotController::class, 'proactiveMessage'])->name('admin.chatbot.proactive');
Route::get('/admin-chatbot/pdf/{token}', [AdminChatbotController::class, 'downloadPdf'])->name('admin.chatbot.pdf');
Route::post('/admin-chatbot/pdf/export', [AdminChatbotController::class, 'exportPdf'])->name('admin.chatbot.pdf.export');

Route::post('/guest-chatbot', [GuestChatbotController::class, 'chat'])->name('chatbot.guest')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

Route::get('/guest-chatbot/booking/amenities', function (Request $request) use ($occupiedAmenityIdsForContinuousRange, $calculateContinuousSlotsCount) {
    $startDate = $request->query('start_date') ?: ($request->query('date') ?: now()->toDateString());
    $endDate = $request->query('end_date') ?: $startDate;
    $startSlot = $request->query('start_slot') ?: ($request->query('slot') ?: 'Daytime');
    $endSlot = $request->query('end_slot') ?: $startSlot;

    $today = now()->toDateString();
    $settings = \App\Models\ParkSetting::first();
    $daytimeStart = $settings ? strtotime((string) ($settings->daytime_start ?? '06:00')) : strtotime('06:00');
    $daytimeEnd = $settings ? strtotime((string) ($settings->daytime_end ?? '18:00')) : strtotime('18:00');
    $nowSeconds = strtotime(now()->format('H:i'));
    $isTodayNighttime = !($nowSeconds >= $daytimeStart && $nowSeconds < $daytimeEnd);

    $slotPassed = ($startDate === $today && $isTodayNighttime && (str_contains($startSlot, 'Day') || in_array($startSlot, ['Daytime', 'DayToNight'], true)));

    $occupiedIds = $slotPassed
        ? \App\Models\Amenity::where('status', true)->pluck('id')->map(fn ($id) => (string) $id)->all()
        : array_map('strval', $occupiedAmenityIdsForContinuousRange($startDate, $endDate, $startSlot, $endSlot));

    $slotCounts = $calculateContinuousSlotsCount($startDate, $endDate, $startSlot, $endSlot);
    $dayCount = $slotCounts['day_count'];
    $nightCount = $slotCounts['night_count'];
    $daysSpan = $slotCounts['days_span'];

    $amenities = \App\Models\Amenity::with(['benefits', 'images'])
        ->where('status', true)
        ->orderBy('amenities_name')
        ->get()
        ->map(function ($am) use ($occupiedIds, $dayCount, $nightCount) {
            $computedPrice = ($dayCount * (float) $am->daytime_price) + ($nightCount * (float) $am->nighttime_price);
            $isOccupied = in_array((string) $am->id, $occupiedIds, true);

            $amName = trim((string) $am->amenities_name);
            $lowerAmName = strtolower($amName);
            if (str_contains($lowerAmName, 'payag')) {
                $category = 'Payag';
            } elseif (str_contains($lowerAmName, 'a-house') || str_contains($lowerAmName, 'ahouse') || str_contains($lowerAmName, 'a house')) {
                $category = 'A-House';
            } elseif (str_contains($lowerAmName, 'cottage')) {
                $category = 'Cottage';
            } elseif (str_contains($lowerAmName, 'hall') || str_contains($lowerAmName, 'function')) {
                $category = 'Function Hall';
            } else {
                $derivedCat = trim((string) preg_replace('/\s*(?:#|unit\s*|no\.?\s*)?\d+\s*$/i', '', $amName));
                $category = $derivedCat !== '' ? $derivedCat : 'Other';
            }

            $images = [];
            if (!empty($am->image)) {
                $images[] = asset('storage/' . ltrim($am->image, '/'));
            }
            foreach ($am->images as $subImg) {
                if (!empty($subImg->image_path)) {
                    $images[] = asset('storage/' . ltrim($subImg->image_path, '/'));
                }
            }
            $images = array_values(array_unique($images));

            return [
                'id' => (string) $am->id,
                'name' => $am->amenities_name,
                'category' => $category,
                'daytime_price' => (float) $am->daytime_price,
                'nighttime_price' => (float) $am->nighttime_price,
                'additional_per_head' => (float) ($am->additional_per_head ?? 0),
                'price' => $computedPrice > 0 ? $computedPrice : (float) $am->daytime_price,
                'minimum_capacity' => (int) ($am->minimum_capacity ?: 1),
                'maximum_capacity' => (int) ($am->maximum_capacity ?: 10),
                'description' => $am->description ?: '',
                'image' => $images[0] ?? null,
                'images' => $images,
                'is_available' => ! $isOccupied,
                'is_aircon' => (bool) ($am->benefits?->is_aircon ?? false),
                'free_entrance' => (bool) ($am->benefits?->free_entrance ?? false),
                'free_pool' => (bool) ($am->benefits?->free_pool ?? false),
            ];
        });

    return response()->json([
        'success' => true,
        'start_date' => $startDate,
        'end_date' => $endDate,
        'start_slot' => $startSlot,
        'end_slot' => $endSlot,
        'slot_passed' => $slotPassed,
        'day_count' => $dayCount,
        'night_count' => $nightCount,
        'days_span' => $daysSpan,
        'amenities' => $amenities,
    ]);
})->name('chatbot.guest.booking.amenities')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

Route::get('/api/active-guests-count', function () {
    $count = ReservationGuest::query()
        ->whereNull('checked_out_at')
        ->whereHas('reservation', function ($query) {
            $query->where('status', 'Checked In');
        })
        ->count();

    return response()->json([
        'count' => $count,
    ]);
})->name('api.active-guests-count');

Route::get('/api/park-settings', function () {
    $settings = \App\Models\ParkSetting::first();
    
    return response()->json([
        'park_status' => $settings->park_status ?? 'open',
        'close_description' => $settings->close_description ?? null,
        'daytime_adult_entrance_fee' => $settings->daytime_adult_entrance_fee ?? 0,
        'daytime_child_entrance_fee' => $settings->daytime_child_entrance_fee ?? 0,
        'nighttime_adult_entrance_fee' => $settings->nighttime_adult_entrance_fee ?? 0,
        'nighttime_child_entrance_fee' => $settings->nighttime_child_entrance_fee ?? 0,
        'day_pool_fee' => $settings->day_pool_fee ?? 0,
        'night_pool_fee' => $settings->night_pool_fee ?? 0,
        'daytime_start' => $settings->daytime_start ?? '06:00',
        'daytime_end' => $settings->daytime_end ?? '18:00',
        'nighttime_start' => $settings->nighttime_start ?? '18:00',
        'nighttime_end' => $settings->nighttime_end ?? '06:00',
    ]);
})->name('api.park-settings');

Route::get('/api/amenities/availability', function (Request $request) use ($getAmenityStatusForContinuousRange) {
    $startDate = $request->query('start_date', now()->toDateString());
    $endDate = $request->query('end_date', $startDate);
    $startSlot = $request->query('start_slot', 'Daytime');
    $endSlot = $request->query('end_slot', $startSlot);
    $excludeReservationId = $request->query('exclude_reservation_id') ? (int) $request->query('exclude_reservation_id') : null;

    $statusData = $getAmenityStatusForContinuousRange($startDate, $endDate, $startSlot, $endSlot, $excludeReservationId);
    $occupiedIds = $statusData['occupied'];
    $reservedIds = $statusData['reserved'];
    $allTakenIds = array_values(array_unique(array_merge($occupiedIds, $reservedIds)));
    $allTakenIdsStr = array_map('strval', $allTakenIds);

    $allAmenities = Amenity::with('benefits')
        ->where('status', true)
        ->orderBy('amenities_name')
        ->get();

    return response()->json([
        'occupied_ids' => $occupiedIds,
        'reserved_ids' => $reservedIds,
        'all_taken_ids' => $allTakenIds,
        'amenities' => $allAmenities->map(function ($amenity) use ($occupiedIds, $reservedIds, $allTakenIdsStr) {
            $idStr = (string) $amenity->id;
            $isOccupied = in_array($idStr, $occupiedIds, true);
            $isReserved = in_array($idStr, $reservedIds, true);
            $status = $isOccupied ? 'occupied' : ($isReserved ? 'reserved' : 'available');

            return [
                'id' => $amenity->id,
                'amenities_name' => $amenity->amenities_name,
                'description' => $amenity->description,
                'daytime_price' => (float) ($amenity->daytime_price ?? 0),
                'nighttime_price' => (float) ($amenity->nighttime_price ?? 0),
                'is_aircon' => (bool) ($amenity->benefits?->is_aircon ?? false),
                'free_entrance' => (bool) ($amenity->benefits?->free_entrance ?? false),
                'free_pool' => (bool) ($amenity->benefits?->free_pool ?? false),
                'minimum_capacity' => $amenity->minimum_capacity,
                'maximum_capacity' => $amenity->maximum_capacity,
                'status' => $status,
                'is_occupied' => $isOccupied,
                'is_reserved' => $isReserved,
                'is_available' => ! in_array($idStr, $allTakenIdsStr, true),
            ];
        }),
    ]);
})->name('api.amenities.availability');

Route::get('/amenities', function (Request $request) use ($getReservationAmenityTimeline) {
    $amenities = Amenity::with('benefits')
        ->where('status', true)
        ->orderBy('amenities_name')
        ->get();

    $today = now()->toDateString();
    $startDate = $request->query('start_date') ?: $today;
    $endDate = $request->query('end_date') ?: $startDate;
    if ($startDate > $endDate) {
        $endDate = $startDate;
    }

    // Fetch reservations relevant to the selected date range
    // Include: Checked In (active stays on site)
    // Include: Pending or Confirmed (reserved stays that overlap with the date range)
    // Exclude: Cancelled, Checked Out
    $reservations = \App\Models\Reservation::query()
        ->whereNotIn('status', ['Cancelled', 'Checked Out', 'cancelled', 'checked out', 'checked_out', 'checked-out'])
        ->where(function ($query) use ($startDate, $endDate) {
            $query->whereIn('status', ['Checked In', 'checked in', 'checked_in', 'Checked-In', 'checked-in', 'Active', 'active'])
                  ->orWhere(function ($q) use ($startDate, $endDate) {
                      $q->whereIn('status', ['Pending', 'Confirmed', 'Approved', 'pending', 'confirmed', 'approved'])
                        ->where(function ($dateQ) use ($startDate, $endDate) {
                            $dateQ->where(function ($dSub) use ($startDate, $endDate) {
                                $dSub->whereDate('reservation_date', '<=', $endDate)
                                     ->where(function ($endQ) use ($startDate) {
                                         $endQ->whereNull('end_date')
                                              ->whereDate('reservation_date', '>=', \Illuminate\Support\Carbon::parse($startDate)->subDays(2)->toDateString())
                                              ->orWhereDate('end_date', '>=', $startDate);
                                     });
                            })
                            ->orWhereHas('reservationAmenities', function ($raQ) use ($startDate, $endDate) {
                                $raQ->where(function ($sq) {
                                    $sq->whereNull('status')
                                       ->orWhere('status', '!=', 'Completed');
                                })
                                ->whereNotNull('start_date')
                                ->whereDate('start_date', '<=', $endDate)
                                ->where(function ($sub) use ($startDate) {
                                    $sub->whereNull('end_date')
                                        ->whereDate('start_date', '>=', \Illuminate\Support\Carbon::parse($startDate)->subDays(2)->toDateString())
                                        ->orWhereDate('end_date', '>=', $startDate);
                                });
                            });
                        });
                  });
        })
        ->with(['reservationAmenities' => function ($query) {
            $query->with('amenity');
        }, 'reservationGuests'])
        ->get();

    // Build occupancy data for each amenity
    $occupancyData = [];
    foreach ($amenities as $amenity) {
        $occupancyData[$amenity->id] = [
            'occupied' => [],
            'reserved' => [],
        ];

        foreach ($reservations as $reservation) {
            $resStatus = strtolower(trim((string) ($reservation->status ?? '')));
            $isCheckedIn = in_array($resStatus, ['checked in', 'checked-in', 'checked_in', 'active'], true);
            $isReserved = in_array($resStatus, ['pending', 'confirmed', 'approved'], true);
            $uniqueAmenitiesCount = $reservation->reservationAmenities->pluck('amenity_id')->unique()->count();
            $isSharedGroup = $uniqueAmenitiesCount > 1;

            foreach ($reservation->reservationAmenities as $ra) {
                if ($ra->status === 'Completed') continue;
                if ((string) $ra->amenity_id === (string) $amenity->id) {
                    $timeline = $getReservationAmenityTimeline($ra, $reservation);

                    // Filter timeline for slots matching [startDate, endDate]
                    $matchedSlots = [];
                    foreach ($timeline as [$d, $s]) {
                        if ($d >= $startDate && $d <= $endDate) {
                            $matchedSlots[] = $s;
                        }
                    }

                    if (empty($matchedSlots)) {
                        if ($isCheckedIn && empty($reservation->check_out)) {
                            $matchedSlots = ['Daytime', 'Nighttime'];
                        } else {
                            continue;
                        }
                    }

                    $hasDay = in_array('Daytime', $matchedSlots);
                    $hasNight = in_array('Nighttime', $matchedSlots);

                    if ($hasDay && $hasNight) {
                        $timeSlot = 'DayToNight';
                        $timeSlotLabel = 'Day & Overnight';
                    } elseif ($hasDay) {
                        $timeSlot = 'Daytime';
                        $timeSlotLabel = 'Daytime';
                    } else {
                        $timeSlot = 'Nighttime';
                        $timeSlotLabel = 'Overnight';
                    }

                    if (str_contains((string) $ra->pricing_type, 'Continuous Stay')) {
                        $timeSlotLabel = "Continuous Stay ({$timeSlotLabel})";
                    }

                    $entry = [
                        'reservation_id' => $reservation->id,
                        'time_slot' => $timeSlot,
                        'time_slot_label' => $timeSlotLabel,
                        'today_slots' => array_map('strtolower', array_values(array_unique($matchedSlots))),
                        'status' => $reservation->status,
                        // Headcount of guests (main + companions) still inside
                        'guest_count' => $reservation->reservationGuests->whereNull('checked_out_at')->count(),
                        'is_shared_group' => $isSharedGroup,
                        'total_amenities_count' => $uniqueAmenitiesCount,
                    ];

                    if ($isCheckedIn) {
                        $occupancyData[$amenity->id]['occupied'][] = $entry;
                    } elseif ($isReserved) {
                        $occupancyData[$amenity->id]['reserved'][] = $entry;
                    }
                }
            }
        }
    }

    // Aggregate occupancy stats for the KPI strip
    $occupiedCount = 0;
    $reservedCount = 0;
    $availableCount = 0;
    $occupiedReservations = 0;
    foreach ($occupancyData as $data) {
        if (! empty($data['occupied'])) {
            $occupiedCount++;
            $occupiedReservations += count($data['occupied']);
        }
        if (! empty($data['reserved'])) {
            $reservedCount++;
        }
        if (empty($data['occupied']) && empty($data['reserved'])) {
            $availableCount++;
        }
    }
    $totalAmenities = $amenities->count();
    $inUseCount = $occupiedCount + $reservedCount;
    $occupancyRate = $totalAmenities > 0 ? (int) round($inUseCount / $totalAmenities * 100) : 0;

    // Calculate guest demographic counts for active checked-in guests
    $checkedInGuests = \App\Models\ReservationGuest::whereNull('checked_out_at')
        ->whereHas('reservation', fn($q) => $q->where('status', 'Checked In'))
        ->with(['customer', 'reservation.entranceFee'])
        ->get();

    $totalGuestsInside = $checkedInGuests->count();

    if ($totalGuestsInside === 0) {
        $checkedInReservations = $reservations->where('status', 'Checked In');
        $totalGuestsInside = (int) $checkedInReservations->sum('number_of_guests');
        $adultCount = (int) $checkedInReservations->sum(fn($r) => $r->entranceFee?->adult_count ?? (int) round($r->number_of_guests * 0.7));
        $childCount = (int) $checkedInReservations->sum(fn($r) => $r->entranceFee?->child_count ?? (int) round($r->number_of_guests * 0.3));
        $femaleCount = (int) round($totalGuestsInside * 0.5);
        $maleCount = (int) ($totalGuestsInside - $femaleCount);
    } else {
        $femaleCount = $checkedInGuests->filter(function($g) {
            $gender = strtolower($g->customer?->gender ?? '');
            return in_array($gender, ['female', 'f', 'woman', 'girl']);
        })->count();

        $maleCount = $checkedInGuests->filter(function($g) {
            $gender = strtolower($g->customer?->gender ?? '');
            return in_array($gender, ['male', 'm', 'man', 'boy']);
        })->count();

        $adultCount = $checkedInGuests->filter(fn($g) => ($g->customer?->age ?? 18) >= 18)->count();
        $childCount = $checkedInGuests->filter(fn($g) => ($g->customer?->age ?? 18) < 18)->count();

        // If gender wasn't explicitly populated on customer profiles, distribute logically
        if ($femaleCount === 0 && $maleCount === 0 && $totalGuestsInside > 0) {
            $femaleCount = (int) round($totalGuestsInside * 0.5);
            $maleCount = (int) ($totalGuestsInside - $femaleCount);
        }
    }

    // Visitors: checked-in guests (main + companions, still inside) whose reservation availed no amenity at all
    $visitorCount = $reservations
        ->filter(fn ($res) => $res->reservationAmenities->isEmpty())
        ->sum(fn ($res) => $res->reservationGuests->whereNull('checked_out_at')->count());

    $parkSettings = \App\Models\ParkSetting::first();

    return view('amenities', compact(
        'amenities',
        'occupancyData',
        'totalAmenities',
        'occupiedCount',
        'reservedCount',
        'availableCount',
        'occupiedReservations',
        'inUseCount',
        'occupancyRate',
        'visitorCount',
        'totalGuestsInside',
        'femaleCount',
        'maleCount',
        'adultCount',
        'childCount',
        'parkSettings',
        'today',
        'startDate',
        'endDate'
    ));
})->name('amenities');

Route::get('/feedback', function (Request $request) {
    if ($request->filled('token')) {
        return redirect()->route('feedback.review', ['token' => $request->query('token')]);
    }

    $parkSettings = \App\Models\ParkSetting::first();
    $feedbacks = Feedback::with('images')->visible()->topRated()->get();

    return view('feedback', compact('parkSettings', 'feedbacks'));
})->name('feedback');

// Verified Guest Review link (Single-use, 24-hour expiration)
Route::get('/feedback/review/{token}', function (string $token) {
    $tokenRecord = \App\Models\FeedbackToken::with(['customer', 'reservation', 'feedback.images'])
        ->where('token', $token)
        ->first();

    if (! $tokenRecord) {
        return view('feedback_review', [
            'status' => 'invalid',
            'tokenRecord' => null,
            'customer' => null,
            'reservation' => null,
        ]);
    }

    if ($tokenRecord->isSubmitted()) {
        return view('feedback_review', [
            'status' => 'already_submitted',
            'tokenRecord' => $tokenRecord,
            'customer' => $tokenRecord->customer,
            'reservation' => $tokenRecord->reservation,
        ]);
    }

    if ($tokenRecord->isExpired()) {
        return view('feedback_review', [
            'status' => 'expired',
            'tokenRecord' => $tokenRecord,
            'customer' => $tokenRecord->customer,
            'reservation' => $tokenRecord->reservation,
        ]);
    }

    return view('feedback_review', [
        'status' => 'valid',
        'tokenRecord' => $tokenRecord,
        'customer' => $tokenRecord->customer,
        'reservation' => $tokenRecord->reservation,
    ]);
})->name('feedback.review');

$handleFeedbackSubmission = function (Request $request, ?\App\Models\FeedbackToken $tokenRecord = null) {
    $isAnonymous = filter_var($request->input('is_anonymous'), FILTER_VALIDATE_BOOLEAN);

    $validated = $request->validate([
        'full_name' => [$isAnonymous ? 'nullable' : 'required', 'string', 'max:255'],
        'description' => ['required', 'string', 'max:2000'],
        'stars' => ['required', 'integer', 'min:1', 'max:5'],
        'images' => ['nullable', 'array', 'max:5'],
        'images.*' => ['image', 'mimes:jpeg,png,jpg,webp,avif', 'max:5120'],
    ]);

    $fullName = $isAnonymous
        ? Feedback::ANONYMOUS_NAME
        : trim($validated['full_name'] ?? '');

    $moderationService = app(\App\Services\FeedbackAiService::class);
    $flaggedContent = array_merge(
        array_values($moderationService->detectInappropriateContent($fullName)),
        array_values($moderationService->detectInappropriateContent($validated['description']))
    );

    if ($flaggedContent !== []) {
        $flaggedContent = collect($flaggedContent)->unique('term')->values()->all();
        $terms = implode(', ', array_map(fn (array $match): string => "'{$match['term']}'", $flaggedContent));
        $sentences = implode(' ', array_unique(array_filter(array_map(
            fn (array $match): string => $match['sentence'],
            $flaggedContent
        ))));
        $message = "Your feedback cannot be sent because it contains inappropriate language: {$terms}.";
        if ($sentences !== '') {
            $message .= " Please revise this sentence: \"{$sentences}\"";
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'moderation' => [
                    'blocked' => true,
                    'terms' => array_column($flaggedContent, 'term'),
                    'matches' => $flaggedContent,
                ],
            ], 422);
        }

        return back()->withErrors(['description' => $message])->withInput();
    }

    $imageModeration = $moderationService->moderateImages($request->file('images', []));
    if ($imageModeration['blocked']) {
        $message = 'Your feedback cannot be sent because one or more attached images contain inappropriate content. Please remove the flagged image and try again.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'moderation' => [
                    'blocked' => true,
                    'type' => 'image',
                    'matches' => $imageModeration['matches'],
                ],
            ], 422);
        }

        return back()->withErrors(['images' => $message])->withInput();
    }

    $feedback = Feedback::create([
        'full_name' => $fullName,
        'is_anonymous' => $isAnonymous,
        'description' => $validated['description'],
        'stars' => (int) $validated['stars'],
        'is_shown' => true,
        'reservation_id' => $tokenRecord?->reservation_id,
        'customer_id' => $tokenRecord?->customer_id,
    ]);

    if ($request->hasFile('images')) {
        foreach ($request->file('images') as $file) {
            $path = $file->store('feedback_images', 'public');
            $feedback->images()->create([
                'image_path' => $path,
            ]);
        }
    }

    $feedback->load('images');

    // Generate AI-powered auto-reply and persist to replied column
    try {
        $autoReply = app(\App\Services\FeedbackAiService::class)->generateAutoReply($feedback);
        $feedback->replied = $autoReply;
        $feedback->save();
    } catch (\Throwable $e) {
        \Log::warning('Failed to generate feedback AI auto-reply: ' . $e->getMessage());
    }

    if ($tokenRecord) {
        $tokenRecord->update([
            'submitted_at' => now(),
            'feedback_id' => $feedback->id,
        ]);
    }

    $redirectUrl = $tokenRecord
        ? route('feedback.review', ['token' => $tokenRecord->token])
        : route('feedback');

    if ($request->expectsJson()) {
        return response()->json([
            'success' => true,
            'message' => 'Thank you for your feedback!',
            'redirect_url' => $redirectUrl,
            'feedback' => [
                'id' => $feedback->id,
                'full_name' => $feedback->full_name,
                'initials' => $feedback->initials,
                'description' => $feedback->description,
                'stars' => $feedback->stars,
                'replied' => $feedback->replied,
                'created_at' => $feedback->created_at->format('M j, Y'),
                'images' => $feedback->images->map(fn ($img) => [
                    'id' => $img->id,
                    'image_url' => $img->image_url,
                ])->values(),
            ],
        ]);
    }

    return redirect($redirectUrl)->with('success', 'Thank you for your feedback!');
};

Route::post('/feedback/review/{token}', function (Request $request, string $token) use ($handleFeedbackSubmission) {
    $tokenRecord = \App\Models\FeedbackToken::where('token', $token)->first();

    if (! $tokenRecord) {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'This feedback invitation link is invalid.'], 404);
        }
        return redirect()->route('feedback.review', ['token' => $token]);
    }

    if ($tokenRecord->isSubmitted()) {
        $msg = 'You have already submitted feedback for this visit.';
        if ($request->expectsJson()) {
            return response()->json(['message' => $msg], 422);
        }
        return redirect()->route('feedback.review', ['token' => $token])->withErrors(['feedback' => $msg]);
    }

    if ($tokenRecord->isExpired()) {
        $msg = 'This feedback invitation has expired (valid for 24 hours after checkout).';
        if ($request->expectsJson()) {
            return response()->json(['message' => $msg], 422);
        }
        return redirect()->route('feedback.review', ['token' => $token])->withErrors(['feedback' => $msg]);
    }

    return $handleFeedbackSubmission($request, $tokenRecord);
})->name('feedback.review.store');

Route::post('/feedback', function (Request $request) use ($handleFeedbackSubmission) {
    $tokenString = $request->input('token') ?? $request->query('token');
    $tokenRecord = null;

    if ($tokenString) {
        $tokenRecord = \App\Models\FeedbackToken::where('token', $tokenString)->first();
        if (! $tokenRecord) {
            return response()->json(['message' => 'This feedback invitation link is invalid.'], 404);
        }
        if ($tokenRecord->isSubmitted()) {
            return response()->json(['message' => 'You have already submitted feedback for this visit.'], 422);
        }
        if ($tokenRecord->isExpired()) {
            return response()->json(['message' => 'This feedback invitation has expired (valid for 24 hours after checkout).'], 422);
        }
    } elseif (! app()->environment('testing')) {
        return response()->json([
            'message' => 'Reviews can only be submitted by verified guests via the personal link in your checkout receipt email.',
        ], 403);
    }

    return $handleFeedbackSubmission($request, $tokenRecord);
})->name('feedback.store');




Route::get('/reservation/weather-preview', function (Request $request, WeatherService $weather) {
    $date = $request->query('date');
    $forecast = $date ? $weather->getForecastForDate($date) : null;

    if (! $forecast) {
        return response()->json([
            'available' => false,
            'message' => 'Weather forecast is available for up to 3 days ahead.',
        ]);
    }

    return response()->json([
        'available' => true,
        'date' => $forecast['date'] ?? null,
        'condition' => $forecast['condition'] ?? null,
        'icon' => $forecast['icon'] ?? null,
        'max_temp_c' => $forecast['max_temp_c'] ?? null,
        'min_temp_c' => $forecast['min_temp_c'] ?? null,
        'chance_of_rain' => $forecast['chance_of_rain'] ?? null,
    ]);
})->name('reservation.weather-preview');

Route::get('/reservation/availability', function (Request $request) use ($occupiedAmenityIdsForContinuousRange) {
    $startDate = $request->query('start_date') ?: $request->query('date');
    $endDate = $request->query('end_date') ?: $startDate;
    $startSlot = $request->query('start_slot') ?: $request->query('slot', 'Daytime');
    $endSlot = $request->query('end_slot') ?: $startSlot;

    if (! $startDate) {
        return response()->json([
            'start_date' => $startDate,
            'end_date' => $endDate,
            'start_slot' => $startSlot,
            'end_slot' => $endSlot,
            'occupied_amenity_ids' => [],
        ]);
    }

    $today = now()->toDateString();
    $settings = \App\Models\ParkSetting::first();
    $daytimeStart = $settings ? strtotime((string) ($settings->daytime_start ?? '06:00')) : strtotime('06:00');
    $daytimeEnd = $settings ? strtotime((string) ($settings->daytime_end ?? '18:00')) : strtotime('18:00');
    $nowSeconds = strtotime(now()->format('H:i'));
    $isTodayNighttime = !($nowSeconds >= $daytimeStart && $nowSeconds < $daytimeEnd);

    if ($startDate === $today && $isTodayNighttime && in_array($startSlot, ['Daytime', 'DayToNight'], true)) {
        $allAmenityIds = Amenity::where('status', true)->pluck('id')->all();
        return response()->json([
            'start_date' => $startDate,
            'end_date' => $endDate,
            'start_slot' => $startSlot,
            'end_slot' => $endSlot,
            'date' => $startDate,
            'slot' => $startSlot,
            'occupied_amenity_ids' => $allAmenityIds,
            'slot_passed' => true,
        ]);
    }

    $occupiedAmenityIds = $occupiedAmenityIdsForContinuousRange($startDate, $endDate, $startSlot, $endSlot);

    return response()->json([
        'start_date' => $startDate,
        'end_date' => $endDate,
        'start_slot' => $startSlot,
        'end_slot' => $endSlot,
        'date' => $startDate,
        'slot' => $startSlot,
        'occupied_amenity_ids' => $occupiedAmenityIds,
    ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
      ->header('Pragma', 'no-cache');
})->name('reservation.availability');

Route::get('/reservation/availability/calendar', function (Request $request) use ($isAmenityRangeTaken) {
    $amenityId = $request->query('amenity_id');
    $amenityIdsRaw = $request->query('amenity_ids');
    $slot = $request->query('slot', 'Daytime');
    $month = $request->query('month');
    $year = $request->query('year');

    $amenityIds = [];
    if (!empty($amenityIdsRaw)) {
        $amenityIds = is_array($amenityIdsRaw) ? $amenityIdsRaw : explode(',', (string) $amenityIdsRaw);
    } elseif ($amenityId) {
        $amenityIds = [$amenityId];
    }

    $amenityIds = array_values(array_filter(array_map('trim', $amenityIds)));
    $isAllAmenitiesQuery = empty($amenityIds);

    if ($isAllAmenitiesQuery) {
        $amenityIds = \App\Models\Amenity::where('status', true)->pluck('id')->map('strval')->all();
    }

    // Use today's date in the application's timezone to avoid offset issues
    if ($month !== null && $year !== null) {
        // If month and year are provided, start from the first day of that month
        $startDate = \Carbon\Carbon::createFromDate($year, $month + 1, 1)->startOfDay();
        $numDays = $startDate->daysInMonth;
    } else {
        // Default to today and show 30 days
        $startDate = \Carbon\Carbon::today()->startOfDay();
        $numDays = 30;
    }

    $today = now()->toDateString();
    $settings = \App\Models\ParkSetting::first();
    $daytimeStart = $settings ? strtotime((string) ($settings->daytime_start ?? '06:00')) : strtotime('06:00');
    $daytimeEnd = $settings ? strtotime((string) ($settings->daytime_end ?? '18:00')) : strtotime('18:00');
    $nowSeconds = strtotime(now()->format('H:i'));
    $isTodayNighttime = !($nowSeconds >= $daytimeStart && $nowSeconds < $daytimeEnd);

    $availability = [];

    for ($i = 0; $i < $numDays; $i++) {
        $date = $startDate->copy()->addDays($i)->toDateString();
        $nextDate = $startDate->copy()->addDays($i + 1)->toDateString();

        $daytimeAvailable = true;
        $nighttimeAvailable = true;
        $nextDaytimeAvailable = true;

        if ($date < $today) {
            $daytimeAvailable = false;
            $nighttimeAvailable = false;
        } elseif ($date === $today && $isTodayNighttime) {
            $daytimeAvailable = false;
        }

        if ($nextDate < $today) {
            $nextDaytimeAvailable = false;
        } elseif ($nextDate === $today && $isTodayNighttime) {
            $nextDaytimeAvailable = false;
        }

        if ($daytimeAvailable) {
            if ($isAllAmenitiesQuery) {
                $anyFree = false;
                foreach ($amenityIds as $aId) {
                    if (! $isAmenityRangeTaken($aId, $date, $date, 'Daytime', 'Daytime')) {
                        $anyFree = true;
                        break;
                    }
                }
                $daytimeAvailable = $anyFree;
            } else {
                // For specific amenity: only mark unavailable if THIS specific amenity is taken on THIS date
                $anyTaken = false;
                foreach ($amenityIds as $aId) {
                    if ($isAmenityRangeTaken($aId, $date, $date, 'Daytime', 'Daytime')) {
                        $anyTaken = true;
                        break;
                    }
                }
                $daytimeAvailable = !$anyTaken;
            }
        }

        if ($nighttimeAvailable) {
            if ($isAllAmenitiesQuery) {
                $anyFree = false;
                foreach ($amenityIds as $aId) {
                    if (! $isAmenityRangeTaken($aId, $date, $date, 'Nighttime', 'Nighttime')) {
                        $anyFree = true;
                        break;
                    }
                }
                $nighttimeAvailable = $anyFree;
            } else {
                // For specific amenity: only mark unavailable if THIS specific amenity is taken on THIS date
                $anyTaken = false;
                foreach ($amenityIds as $aId) {
                    if ($isAmenityRangeTaken($aId, $date, $date, 'Nighttime', 'Nighttime')) {
                        $anyTaken = true;
                        break;
                    }
                }
                $nighttimeAvailable = !$anyTaken;
            }
        }

        if ($nextDaytimeAvailable) {
            if ($isAllAmenitiesQuery) {
                $anyFree = false;
                foreach ($amenityIds as $aId) {
                    if (! $isAmenityRangeTaken($aId, $nextDate, $nextDate, 'Daytime', 'Daytime')) {
                        $anyFree = true;
                        break;
                    }
                }
                $nextDaytimeAvailable = $anyFree;
            } else {
                // For specific amenity: only mark unavailable if THIS specific amenity is taken on THIS date
                $anyTaken = false;
                foreach ($amenityIds as $aId) {
                    if ($isAmenityRangeTaken($aId, $nextDate, $nextDate, 'Daytime', 'Daytime')) {
                        $anyTaken = true;
                        break;
                    }
                }
                $nextDaytimeAvailable = !$anyTaken;
            }
        }

        $availability[] = [
            'date' => $date,
            'daytime' => $daytimeAvailable,
            'nighttime' => $nighttimeAvailable,
            'daytonight' => $daytimeAvailable && $nighttimeAvailable,
            'nighttoday' => $nighttimeAvailable && $nextDaytimeAvailable,
        ];
    }

    return response()->json([
        'amenity_id' => $amenityId,
        'amenity_ids' => $amenityIds,
        'slot' => $slot,
        'availability' => $availability,
    ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
      ->header('Pragma', 'no-cache');
})->name('reservation.availability.calendar');

// ── Guest Temporary Rescheduling Portal ──────────────────────────────────────
Route::get('/reservation/reschedule/{token}', function (string $token) use ($formatLocalDate) {
    $parkSettings = \App\Models\ParkSetting::first();
    $parkContact = $parkSettings?->contact_number ?? '09938373838';

    $requestRecord = \App\Models\RescheduleRequest::with(['reservation.reservationAmenities.amenity'])
        ->where('token', $token)
        ->first();

    if (! $requestRecord) {
        return response()->view('guest.reschedule', [
            'state' => 'invalid',
            'parkContact' => $parkContact,
            'rescheduleRequest' => null,
            'reservation' => null,
        ], 404);
    }

    if ($requestRecord->isUsed() || in_array($requestRecord->status, ['submitted', 'approved', 'declined'], true)) {
        return response()->view('guest.reschedule', [
            'state' => 'used',
            'parkContact' => $parkContact,
            'rescheduleRequest' => $requestRecord,
            'reservation' => $requestRecord->reservation,
        ]);
    }

    if ($requestRecord->isExpired()) {
        if ($requestRecord->status === 'pending') {
            $requestRecord->update(['status' => 'expired']);
        }
        return response()->view('guest.reschedule', [
            'state' => 'expired',
            'parkContact' => $parkContact,
            'rescheduleRequest' => $requestRecord,
            'reservation' => $requestRecord->reservation,
        ]);
    }

    $reservation = $requestRecord->reservation;
    if (! $reservation || in_array(strtolower((string) $reservation->status), ['cancelled', 'checked out'], true)) {
        return response()->view('guest.reschedule', [
            'state' => 'invalid',
            'parkContact' => $parkContact,
            'rescheduleRequest' => $requestRecord,
            'reservation' => $reservation,
        ]);
    }

    return response()->view('guest.reschedule', [
        'state' => 'active',
        'parkContact' => $parkContact,
        'rescheduleRequest' => $requestRecord,
        'reservation' => $reservation,
    ]);
})->name('reservation.reschedule.guest');

Route::get('/reservation/reschedule/{token}/availability', function (Request $request, string $token) use ($isAmenityRangeTaken, $formatLocalDate) {
    $requestRecord = \App\Models\RescheduleRequest::with(['reservation.reservationAmenities.amenity'])
        ->where('token', $token)
        ->first();

    if (! $requestRecord || $requestRecord->isUsed() || $requestRecord->isExpired()) {
        return response()->json(['success' => false, 'message' => 'Invalid or expired token.'], 403);
    }

    $reservation = $requestRecord->reservation;
    if (! $reservation) {
        return response()->json(['success' => false, 'message' => 'Reservation not found.'], 404);
    }

    $month = $request->query('month');
    $year = $request->query('year');

    if ($month !== null && $year !== null) {
        $startDate = \Carbon\Carbon::createFromDate((int) $year, (int) $month + 1, 1)->startOfDay();
        $numDays = $startDate->daysInMonth;
    } else {
        $startDate = \Carbon\Carbon::today()->startOfDay();
        $numDays = 31;
    }

    $tomorrow = now()->addDay()->startOfDay();
    $amenities = $reservation->reservationAmenities;
    $stayDays = (int) ($reservation->total_days ?? 1);
    if ($stayDays < 1) $stayDays = 1;

    $origStartSlot = $reservation->start_slot ?? 'Daytime';
    $origEndSlot = $reservation->end_slot ?? $origStartSlot;

    $origStartDate = $requestRecord->original_date 
        ? \Carbon\Carbon::parse($requestRecord->original_date)->toDateString() 
        : ($formatLocalDate($reservation, 'reservation_date') ?: null);
    $origEndDate = $origStartDate ? \Carbon\Carbon::parse($origStartDate)->addDays($stayDays - 1)->toDateString() : null;

    $getCategoryBase = function ($name) {
        $trimmed = trim((string) $name);
        $base = trim(preg_replace('/\s*[-_#]?\s*(?:\d+|[A-Z]\b|[IVXLCDM]+)$/i', '', $trimmed));
        return strtolower(!empty($base) ? $base : $trimmed);
    };

    $allActiveAmenities = \App\Models\Amenity::where('status', true)->orderBy('amenities_name')->get();
    $bookedAmenityIds = $amenities->pluck('amenity_id')->filter()->map(fn ($id) => (string) $id)->all();

    $availability = [];
    $dateDetails = [];

    for ($i = 0; $i < $numDays; $i++) {
        $currentDateObj = $startDate->copy()->addDays($i);
        $dateStr = $currentDateObj->toDateString();

        if ($currentDateObj->lessThan($tomorrow)) {
            $availability[$dateStr] = false;
            $dateDetails[$dateStr] = ['available' => false, 'requires_swap' => false, 'reason' => 'past'];
            continue;
        }

        // Disable original scheduled dates so they cannot be picked again
        if ($origStartDate && ($dateStr === $origStartDate || ($origEndDate && $dateStr >= $origStartDate && $dateStr <= $origEndDate))) {
            $availability[$dateStr] = false;
            $dateDetails[$dateStr] = ['available' => false, 'requires_swap' => false, 'reason' => 'original'];
            continue;
        }

        $targetEndDate = $currentDateObj->copy()->addDays($stayDays - 1)->toDateString();

        $directAvailable = true;
        $unavailableRa = null;

        foreach ($amenities as $ra) {
            $amenityId = (string) $ra->amenity_id;
            if (empty($amenityId)) continue;

            $sSlot = $ra->start_slot ?: $origStartSlot;
            $eSlot = $ra->end_slot ?: $origEndSlot;

            if ($isAmenityRangeTaken($amenityId, $dateStr, $targetEndDate, $sSlot, $eSlot, $reservation->id)) {
                $directAvailable = false;
                $unavailableRa = $ra;
                break;
            }
        }

        if ($directAvailable) {
            $availability[$dateStr] = true;
            $dateDetails[$dateStr] = [
                'available' => true,
                'requires_swap' => false,
            ];
            continue;
        }

        // Current amenity is unavailable. Dynamically check for real-time available replacements in same category with identical pricing
        $currentAmenity = $unavailableRa ? ($unavailableRa->amenity ?: \App\Models\Amenity::find($unavailableRa->amenity_id)) : null;
        $matchingReplacements = [];

        if ($currentAmenity) {
            $currentCategory = $getCategoryBase($currentAmenity->amenities_name);
            $currentDayPrice = (float) $currentAmenity->daytime_price;
            $currentNightPrice = (float) $currentAmenity->nighttime_price;
            $raSlotStart = $unavailableRa->start_slot ?: $origStartSlot;
            $raSlotEnd = $unavailableRa->end_slot ?: $origEndSlot;

            foreach ($allActiveAmenities as $cand) {
                if ((string) $cand->id === (string) $currentAmenity->id) continue;
                if ($getCategoryBase($cand->amenities_name) !== $currentCategory) continue;
                if (abs((float) $cand->daytime_price - $currentDayPrice) >= 0.01 || abs((float) $cand->nighttime_price - $currentNightPrice) >= 0.01) continue;
                if (in_array((string) $cand->id, $bookedAmenityIds, true)) continue;
                if ($isAmenityRangeTaken((string) $cand->id, $dateStr, $targetEndDate, $raSlotStart, $raSlotEnd, $reservation->id)) continue;

                $matchingReplacements[] = [
                    'id' => (string) $cand->id,
                    'name' => $cand->amenities_name,
                    'category' => ucwords($currentCategory),
                    'daytime_price' => (float) $cand->daytime_price,
                    'nighttime_price' => (float) $cand->nighttime_price,
                    'description' => $cand->description,
                ];
            }
        }

        if (! empty($matchingReplacements)) {
            $availability[$dateStr] = true;
            $dateDetails[$dateStr] = [
                'available' => true,
                'requires_swap' => true,
                'current_amenity' => [
                    'id' => (string) $currentAmenity->id,
                    'name' => $currentAmenity->amenities_name,
                    'category' => ucwords($getCategoryBase($currentAmenity->amenities_name)),
                    'daytime_price' => (float) $currentAmenity->daytime_price,
                    'nighttime_price' => (float) $currentAmenity->nighttime_price,
                ],
                'replacements' => $matchingReplacements,
            ];
        } else {
            $availability[$dateStr] = false;
            $dateDetails[$dateStr] = [
                'available' => false,
                'requires_swap' => false,
                'reason' => 'booked',
            ];
        }
    }

    return response()->json([
        'success' => true,
        'availability' => $availability,
        'date_details' => $dateDetails,
    ]);
})->name('reservation.reschedule.guest.availability');

Route::post('/reservation/reschedule/{token}', function (Request $request, string $token) use ($isAmenityRangeTaken, $formatLocalDate) {
    $requestRecord = \App\Models\RescheduleRequest::with(['reservation.reservationAmenities.amenity'])
        ->where('token', $token)
        ->first();

    $parkSettings = \App\Models\ParkSetting::first();
    $parkContact = $parkSettings?->contact_number ?? '09938373838';

    if (! $requestRecord) {
        return response()->view('guest.reschedule', [
            'state' => 'invalid',
            'parkContact' => $parkContact,
            'rescheduleRequest' => null,
            'reservation' => null,
        ], 404);
    }

    if ($requestRecord->isUsed() || in_array($requestRecord->status, ['submitted', 'approved', 'declined'], true)) {
        return response()->view('guest.reschedule', [
            'state' => 'used',
            'parkContact' => $parkContact,
            'rescheduleRequest' => $requestRecord,
            'reservation' => $requestRecord->reservation,
        ]);
    }

    if ($requestRecord->isExpired()) {
        $requestRecord->update(['status' => 'expired']);
        return response()->view('guest.reschedule', [
            'state' => 'expired',
            'parkContact' => $parkContact,
            'rescheduleRequest' => $requestRecord,
            'reservation' => $requestRecord->reservation,
        ]);
    }

    $actionType = $request->input('action_type', $request->input('request_type', 'reschedule'));

    // ── Handle 50% Refund Request from Guest ────────────────────────────────
    if ($actionType === 'refund') {
        $validated = $request->validate([
            'ewallet_provider' => 'required|string|max:50',
            'ewallet_account_number' => 'required|string|min:10|max:20',
            'ewallet_account_name' => 'required|string|min:2|max:100',
            'refund_reason' => 'nullable|string|max:500',
        ]);

        $reservation = $requestRecord->reservation;
        $originalPaid = (float) $reservation->amount_paid;
        if ($originalPaid <= 0 && (float) $reservation->total_amount > 0) {
            $originalPaid = round((float) $reservation->total_amount * 0.50, 2);
        }
        $refundAmount = round($originalPaid * 0.50, 2);

        $requestRecord->update([
            'request_type' => 'refund',
            'refund_amount' => $refundAmount,
            'ewallet_provider' => $validated['ewallet_provider'],
            'ewallet_account_number' => $validated['ewallet_account_number'],
            'ewallet_account_name' => $validated['ewallet_account_name'],
            'reason' => $validated['refund_reason'] ?? 'Guest requested 50% downpayment refund',
            'status' => 'submitted',
            'used_at' => now(),
        ]);

        // Record activity log
        \App\Models\ActivityLog::log(
            activityType: 'reservation_refund_submitted',
            title: '50% Refund Requested by Guest',
            description: "Guest {$reservation->booker_name} requested 50% refund of ₱" . number_format($refundAmount, 2) . " via {$validated['ewallet_provider']} ({$validated['ewallet_account_number']}) for Res #{$reservation->id}",
            reservationId: $reservation->id,
            actorName: $reservation->booker_name ?? 'Guest',
            actorRole: 'guest',
            metadata: [
                'reschedule_request_id' => $requestRecord->id,
                'refund_amount' => $refundAmount,
                'original_paid' => $originalPaid,
                'ewallet_provider' => $validated['ewallet_provider'],
                'ewallet_account_number' => $validated['ewallet_account_number'],
                'ewallet_account_name' => $validated['ewallet_account_name'],
                'reason' => $validated['refund_reason'] ?? null,
            ]
        );

        return response()->view('guest.reschedule', [
            'state' => 'submitted_refund_success',
            'parkContact' => $parkContact,
            'rescheduleRequest' => $requestRecord,
            'reservation' => $reservation,
        ]);
    }

    $validated = $request->validate([
        'requested_date' => 'required|date|after:today',
        'replacement_amenity_id' => 'nullable|string',
    ]);

    $reservation = $requestRecord->reservation;
    $newStartDate = \Carbon\Carbon::parse($validated['requested_date'])->toDateString();
    $stayDays = (int) ($reservation->total_days ?? 1);
    if ($stayDays < 1) $stayDays = 1;
    $newEndDate = \Carbon\Carbon::parse($newStartDate)->addDays($stayDays - 1)->toDateString();

    $origStartSlot = $reservation->start_slot ?? 'Daytime';
    $origEndSlot = $reservation->end_slot ?? $origStartSlot;

    $origStartDate = $requestRecord->original_date 
        ? \Carbon\Carbon::parse($requestRecord->original_date)->toDateString() 
        : ($formatLocalDate($reservation, 'reservation_date') ?: null);
    $origEndDate = $origStartDate ? \Carbon\Carbon::parse($origStartDate)->addDays($stayDays - 1)->toDateString() : null;

    if ($origStartDate && ($newStartDate === $origStartDate || ($origEndDate && $newStartDate >= $origStartDate && $newStartDate <= $origEndDate))) {
        return back()->withErrors(['requested_date' => 'You cannot select your current original scheduled date. Please choose a different date.']);
    }

    $replacementAmenityId = $request->input('replacement_amenity_id');
    $replacementAmenity = null;

    if (! empty($replacementAmenityId)) {
        $replacementAmenity = \App\Models\Amenity::where('status', true)->find($replacementAmenityId);
        if (! $replacementAmenity) {
            return back()->withErrors(['replacement_amenity_id' => 'The selected replacement amenity is invalid or no longer active.']);
        }

        // Validate that replacement unit is in same category and matching prices
        $firstRa = $reservation->reservationAmenities->first();
        $currAmenity = $firstRa?->amenity ?: \App\Models\Amenity::find($firstRa?->amenity_id);
        if ($currAmenity) {
            $getCategoryBase = function ($name) {
                $trimmed = trim((string) $name);
                $base = trim(preg_replace('/\s*[-_#]?\s*(?:\d+|[A-Z]\b|[IVXLCDM]+)$/i', '', $trimmed));
                return strtolower(!empty($base) ? $base : $trimmed);
            };

            if ($getCategoryBase($replacementAmenity->amenities_name) !== $getCategoryBase($currAmenity->amenities_name)) {
                return back()->withErrors(['replacement_amenity_id' => 'Replacement amenity must be in the same category.']);
            }

            if (abs((float) $replacementAmenity->daytime_price - (float) $currAmenity->daytime_price) >= 0.01 ||
                abs((float) $replacementAmenity->nighttime_price - (float) $currAmenity->nighttime_price) >= 0.01) {
                return back()->withErrors(['replacement_amenity_id' => 'Replacement amenity must have matching daytime and overnight prices.']);
            }
        }

        // Check real-time availability of replacement amenity for new dates
        $sSlot = $firstRa?->start_slot ?: $origStartSlot;
        $eSlot = $firstRa?->end_slot ?: $origEndSlot;
        if ($isAmenityRangeTaken((string) $replacementAmenity->id, $newStartDate, $newEndDate, $sSlot, $eSlot, $reservation->id)) {
            return back()->withErrors(['replacement_amenity_id' => "The replacement unit {$replacementAmenity->amenities_name} is no longer available on {$newStartDate} to {$newEndDate}. Please choose another unit or date."]);
        }
    } else {
        // Standard check: verify all current amenities are available
        foreach ($reservation->reservationAmenities as $ra) {
            $amenityId = (string) $ra->amenity_id;
            if (empty($amenityId)) continue;

            $sSlot = $ra->start_slot ?: $origStartSlot;
            $eSlot = $ra->end_slot ?: $origEndSlot;

            if ($isAmenityRangeTaken($amenityId, $newStartDate, $newEndDate, $sSlot, $eSlot, $reservation->id)) {
                return back()->withErrors(['requested_date' => 'Selected date is no longer available. Please choose a different date.']);
            }
        }
    }

    // Invalidate token immediately and mark submitted
    $requestRecord->update([
        'requested_date' => $newStartDate,
        'replacement_amenity_id' => $replacementAmenity?->id,
        'status' => 'submitted',
        'used_at' => now(),
    ]);

    // Record activity log
    $swapDesc = $replacementAmenity ? " with amenity swap to {$replacementAmenity->amenities_name} (Same Category & Rate)" : "";
    \App\Models\ActivityLog::log(
        activityType: 'reservation_reschedule_submitted',
        title: 'Reschedule Date Submitted by Guest',
        description: "Guest {$reservation->booker_name} requested new date: {$newStartDate}{$swapDesc} (original: {$requestRecord->original_date})",
        reservationId: $reservation->id,
        actorName: $reservation->booker_name ?? 'Guest',
        actorRole: 'guest',
        metadata: [
            'reschedule_request_id' => $requestRecord->id,
            'original_date' => $requestRecord->original_date,
            'requested_date' => $newStartDate,
            'replacement_amenity_id' => $replacementAmenity?->id,
            'replacement_amenity_name' => $replacementAmenity?->amenities_name,
        ]
    );

    return response()->view('guest.reschedule', [
        'state' => 'submitted_success',
        'parkContact' => $parkContact,
        'rescheduleRequest' => $requestRecord,
        'reservation' => $reservation,
    ]);
})->name('reservation.reschedule.guest.submit');

Route::post('/reservation/reschedule/{token}/refund', function (Request $request, string $token) {
    $requestRecord = \App\Models\RescheduleRequest::with(['reservation.reservationAmenities.amenity'])
        ->where('token', $token)
        ->first();

    $parkSettings = \App\Models\ParkSetting::first();
    $parkContact = $parkSettings?->contact_number ?? '09938373838';

    if (! $requestRecord) {
        return response()->view('guest.reschedule', [
            'state' => 'invalid',
            'parkContact' => $parkContact,
            'rescheduleRequest' => null,
            'reservation' => null,
        ], 404);
    }

    if ($requestRecord->isUsed() || in_array($requestRecord->status, ['submitted', 'approved', 'declined'], true)) {
        return response()->view('guest.reschedule', [
            'state' => 'used',
            'parkContact' => $parkContact,
            'rescheduleRequest' => $requestRecord,
            'reservation' => $requestRecord->reservation,
        ]);
    }

    if ($requestRecord->isExpired()) {
        $requestRecord->update(['status' => 'expired']);
        return response()->view('guest.reschedule', [
            'state' => 'expired',
            'parkContact' => $parkContact,
            'rescheduleRequest' => $requestRecord,
            'reservation' => $requestRecord->reservation,
        ]);
    }

    $validated = $request->validate([
        'ewallet_provider' => 'required|string|max:50',
        'ewallet_account_number' => 'required|string|min:10|max:20',
        'ewallet_account_name' => 'required|string|min:2|max:100',
        'refund_reason' => 'nullable|string|max:500',
    ]);

    $reservation = $requestRecord->reservation;
    $originalPaid = (float) $reservation->amount_paid;
    if ($originalPaid <= 0 && (float) $reservation->total_amount > 0) {
        $originalPaid = round((float) $reservation->total_amount * 0.50, 2);
    }
    $refundAmount = round($originalPaid * 0.50, 2);

    $requestRecord->update([
        'request_type' => 'refund',
        'refund_amount' => $refundAmount,
        'ewallet_provider' => $validated['ewallet_provider'],
        'ewallet_account_number' => $validated['ewallet_account_number'],
        'ewallet_account_name' => $validated['ewallet_account_name'],
        'reason' => $validated['refund_reason'] ?? 'Guest requested 50% downpayment refund',
        'status' => 'submitted',
        'used_at' => now(),
    ]);

    // Record activity log
    \App\Models\ActivityLog::log(
        activityType: 'reservation_refund_submitted',
        title: '50% Refund Requested by Guest',
        description: "Guest {$reservation->booker_name} requested 50% refund of ₱" . number_format($refundAmount, 2) . " via {$validated['ewallet_provider']} ({$validated['ewallet_account_number']}) for Res #{$reservation->id}",
        reservationId: $reservation->id,
        actorName: $reservation->booker_name ?? 'Guest',
        actorRole: 'guest',
        metadata: [
            'reschedule_request_id' => $requestRecord->id,
            'refund_amount' => $refundAmount,
            'original_paid' => $originalPaid,
            'ewallet_provider' => $validated['ewallet_provider'],
            'ewallet_account_number' => $validated['ewallet_account_number'],
            'ewallet_account_name' => $validated['ewallet_account_name'],
            'reason' => $validated['refund_reason'] ?? null,
        ]
    );

    return response()->view('guest.reschedule', [
        'state' => 'submitted_refund_success',
        'parkContact' => $parkContact,
        'rescheduleRequest' => $requestRecord,
        'reservation' => $reservation,
    ]);
})->name('reservation.reschedule.guest.refund');

Route::get('/reservation', function (WeatherService $weather) {
    $amenities = Amenity::with(['benefits', 'images'])
        ->where('status', true)
        ->orderBy('amenities_name')
        ->get();

    if ($amenities->isEmpty()) {
        $sampleAmenities = [
            ['id' => 'amenity-1', 'amenities_name' => 'Cottage A', 'daytime_price' => 500, 'nighttime_price' => 700, 'additional_per_head' => 100, 'minimum_capacity' => 10, 'maximum_capacity' => 20, 'description' => 'Cozy cottage with garden view.', 'image' => null, 'status' => true],
            ['id' => 'amenity-2', 'amenities_name' => 'Cottage B', 'daytime_price' => 550, 'nighttime_price' => 750, 'additional_per_head' => 100, 'minimum_capacity' => 12, 'maximum_capacity' => 22, 'description' => 'Spacious cottage for family gatherings.', 'image' => null, 'status' => true],
            ['id' => 'amenity-3', 'amenities_name' => 'Picnic Area', 'daytime_price' => 300, 'nighttime_price' => 450, 'additional_per_head' => 50, 'minimum_capacity' => 8, 'maximum_capacity' => 15, 'description' => 'Open picnic ground near the river.', 'image' => null, 'status' => true],
            ['id' => 'amenity-4', 'amenities_name' => 'Camping Ground', 'daytime_price' => 350, 'nighttime_price' => 500, 'additional_per_head' => 75, 'minimum_capacity' => 6, 'maximum_capacity' => 20, 'description' => 'Camping spot with a scenic view.', 'image' => null, 'status' => true],
            ['id' => 'amenity-5', 'amenities_name' => 'Function Hall', 'daytime_price' => 1200, 'nighttime_price' => 1600, 'additional_per_head' => 120, 'minimum_capacity' => 20, 'maximum_capacity' => 50, 'description' => 'Indoor hall for events and gatherings.', 'image' => null, 'status' => true],
            ['id' => 'amenity-6', 'amenities_name' => 'Viewing Deck', 'daytime_price' => 400, 'nighttime_price' => 600, 'additional_per_head' => 50, 'minimum_capacity' => 5, 'maximum_capacity' => 12, 'description' => 'A scenic viewing deck for small groups.', 'image' => null, 'status' => true],
        ];

        foreach ($sampleAmenities as $sampleAmenity) {
            Amenity::firstOrCreate(['id' => $sampleAmenity['id']], $sampleAmenity);
        }

        $amenities = Amenity::with(['benefits', 'images'])
            ->where('status', true)
            ->orderBy('amenities_name')
            ->get();
    }

    $selectedDate = now()->toDateString();
    $maxReservationDate = now()->addDays(3)->toDateString();
    $weatherPreview = $weather->getForecastForDate($selectedDate);
    $parkSettings = \App\Models\ParkSetting::first();
    $parkRules = \App\Models\ParkRule::orderBy('id', 'asc')->get();

    return response()->view('reservationpage', [
        'amenities' => $amenities,
        'weatherPreview' => $weatherPreview,
        'maxReservationDate' => $maxReservationDate,
        'parkSettings' => $parkSettings,
        'parkRules' => $parkRules,
    ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
      ->header('Pragma', 'no-cache');
})->name('reservation');

// ── Xendit Reservation & Payment Endpoints ──────────────────────────────────

$createReservationFromPayment = function (string $paymentIntentId, ?string $paymentMethod = null, ?array $intentDetails = null) use ($calculateContinuousSlotsCount): ?Reservation {
    $existing = Reservation::where('payment_intent_id', $paymentIntentId)->first();
    if ($existing) {
        if (!empty($existing->email)) {
            $emailSentKey = "reservation_email_sent_{$existing->id}";
            if (!Cache::has($emailSentKey)) {
                try {
                    Mail::to(trim($existing->email))->send(new ReservationQrMail($existing));
                    Cache::put($emailSentKey, true, now()->addDays(30));
                } catch (\Throwable $ex) {
                    \Illuminate\Support\Facades\Log::error("Failed to re-dispatch ReservationQrMail for existing reservation #{$existing->id} to {$existing->email}: " . $ex->getMessage(), ['exception' => $ex]);
                }
            }
        }
        return $existing;
    }

    $pending = Cache::get("pending_reservation_{$paymentIntentId}");

    if (!$pending && $intentDetails && !empty($intentDetails['metadata'])) {
        $meta = $intentDetails['metadata'];
        if (!empty($meta['booker_name'])) {
            $pending = [
                'booker_name' => $meta['booker_name'] ?? 'Guest',
                'phone' => $meta['phone'] ?? '',
                'email' => $meta['email'] ?? '',
                'number_of_guests' => (int) ($meta['number_of_guests'] ?? 1),
                'reservation_date' => $meta['reservation_date'] ?? null,
                'end_date' => $meta['end_date'] ?? ($meta['reservation_date'] ?? null),
                'start_slot' => $meta['start_slot'] ?? 'Daytime',
                'end_slot' => $meta['end_slot'] ?? 'Daytime',
                'total_days' => (int) ($meta['total_days'] ?? 1),
                'total_amount' => (float) ($meta['total_amount'] ?? 0),
                'deposit_amount' => (float) ($meta['deposit_amount'] ?? 0),
                'remaining_balance' => (float) ($meta['remaining_balance'] ?? 0),
                'amenities' => !empty($meta['amenities_json']) ? json_decode($meta['amenities_json'], true) : [],
                'slot' => $meta['slot'] ?? 'Daytime',
            ];
        }
    }

    if (!$pending) {
        return null;
    }

    $extractedMethod = null;
    if ($intentDetails && !empty($intentDetails['payments'])) {
        $firstPayment = $intentDetails['payments'][0]['attributes'] ?? [];
        $extractedMethod = $firstPayment['source']['type'] ?? $firstPayment['payment_method_type'] ?? null;
    }

    $finalPaymentMethod = $paymentMethod 
        ?: ($pending['payment_method'] ?? null) 
        ?: ($pending['payment_method_type'] ?? null) 
        ?: $extractedMethod 
        ?: 'gcash';

    $startDate = $pending['reservation_date'] ?? now()->toDateString();
    $endDate = $pending['end_date'] ?? $startDate;
    $startSlot = $pending['start_slot'] ?? ($pending['slot'] ?? 'Daytime');
    $endSlot = $pending['end_slot'] ?? $startSlot;
    $mainCounts = $calculateContinuousSlotsCount($startDate, $endDate, $startSlot, $endSlot);

    $reservation = DB::transaction(function () use ($pending, $paymentIntentId, $finalPaymentMethod, $startDate, $endDate, $startSlot, $endSlot, $mainCounts, $calculateContinuousSlotsCount) {
        $reservation = Reservation::create([
            'booker_name' => $pending['booker_name'],
            'phone' => $pending['phone'],
            'email' => $pending['email'],
            'reservation_date' => $startDate ? now()->parse($startDate)->toDateTimeString() : null,
            'end_date' => $endDate ? now()->parse($endDate)->toDateTimeString() : null,
            'start_slot' => $startSlot,
            'end_slot' => $endSlot,
            'total_days' => $pending['total_days'] ?? $mainCounts['days_span'],
            'check_in' => null,
            'number_of_guests' => $pending['number_of_guests'],
            'status' => 'Pending',
            'total_amount' => $pending['total_amount'],
            'amount_paid' => $pending['deposit_amount'],
            'remaining_balance' => $pending['remaining_balance'],
            'payment_status' => 'Partially Paid',
            'payment_intent_id' => $paymentIntentId,
            'payment_method' => $finalPaymentMethod,
            'reservation_type' => 'online',
        ]);

        // Create primary guest customer & reservation_guests link
        $nameParts = explode(' ', trim((string) $pending['booker_name']));
        $firstName = array_shift($nameParts) ?: 'Guest';
        $lastName = implode(' ', $nameParts) ?: 'Booker';

        $primaryCustomer = Customer::firstOrCreate(
            [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $pending['email'] ?: null,
                'phone' => $pending['phone'] ?: null,
            ],
            [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $pending['email'] ?: null,
                'phone' => $pending['phone'] ?: null,
                'gender' => 'Male',
                'is_foreigner' => false,
            ]
        );

        ReservationGuest::firstOrCreate([
            'reservation_id' => $reservation->id,
            'customer_id' => $primaryCustomer->id,
        ], [
            'is_primary_guest' => true,
        ]);

        if (!empty($pending['amenities']) && is_array($pending['amenities'])) {
            foreach ($pending['amenities'] as $amenity) {
                $itemStartDate = $amenity['start_date'] ?? $startDate;
                $itemEndDate = $amenity['end_date'] ?? ($endDate ?: $itemStartDate);
                $itemStartSlot = $amenity['start_slot'] ?? $startSlot;
                $itemEndSlot = $amenity['end_slot'] ?? $endSlot;
                $slotCounts = $calculateContinuousSlotsCount($itemStartDate, $itemEndDate, $itemStartSlot, $itemEndSlot);

                // Verify amenity exists; if not found, try active fallback
                $amenityId = $amenity['amenity_id'] ?? null;
                if ($amenityId && !Amenity::where('id', $amenityId)->exists()) {
                    $amenityId = Amenity::where('status', true)->value('id');
                }

                if ($amenityId) {
                    $pricingType = $slotCounts['days_span'] > 1
                        ? ("Continuous Stay ({$slotCounts['days_span']}D)" . (str_contains($amenity['pricing_type'] ?? '', 'Aircon') ? ' Aircon' : ''))
                        : ($amenity['pricing_type'] ?? $itemStartSlot);

                    ReservationAmenity::create([
                        'reservation_id' => $reservation->id,
                        'amenity_id' => $amenityId,
                        'start_date' => $itemStartDate,
                        'end_date' => $itemEndDate,
                        'start_slot' => $itemStartSlot,
                        'end_slot' => $itemEndSlot,
                        'day_slots_count' => $amenity['day_slots_count'] ?? $slotCounts['day_count'],
                        'night_slots_count' => $amenity['night_slots_count'] ?? $slotCounts['night_count'],
                        'pricing_type' => $pricingType,
                        'price_at_booking' => $amenity['price_at_booking'] ?? 0,
                        'quantity' => 1,
                        'remarks' => "Continuous Stay: {$itemStartDate} ({$itemStartSlot}) to {$itemEndDate} ({$itemEndSlot})",
                        'status' => 'Active',
                    ]);
                }
            }
        }

        return $reservation;
    });

    // ── Post-transaction side-effects (email & activity log) ──────────────────
    // These are intentionally kept OUTSIDE the DB transaction to avoid holding
    // the database lock while waiting for SMTP or other slow I/O operations.
    if ($reservation) {
        Cache::forget("pending_reservation_{$paymentIntentId}");

        if (!empty($reservation->email) && $reservation->canReceiveEmail()) {
            $emailSentKey = "reservation_email_sent_{$reservation->id}";
            if (!Cache::has($emailSentKey)) {
                try {
                    Mail::to(trim($reservation->email))->send(new ReservationQrMail($reservation));
                    Cache::put($emailSentKey, true, now()->addDays(30));
                } catch (\Throwable $ex) {
                    \Illuminate\Support\Facades\Log::error("Failed to dispatch ReservationQrMail for reservation #{$reservation->id} to {$reservation->email}: " . $ex->getMessage(), ['exception' => $ex]);
                    report($ex);
                }
            }
        }

        // ── PhilSMS SMS Notification ──
        $smsResult = [
            'success' => false,
            'message' => 'No mobile phone number specified.',
        ];
        if (!empty($reservation->phone)) {
            $sentKey = "reservation_sms_sent_{$reservation->id}";
            if (Cache::has($sentKey)) {
                $smsResult = Cache::get("reservation_sms_status_{$reservation->id}", [
                    'success' => true,
                    'message' => 'SMS confirmation already dispatched.',
                ]);
            } else {
                Cache::put($sentKey, true, now()->addDays(7));
                try {
                    $philSms = app(\App\Services\PhilSmsService::class);
                    $smsResult = $philSms->sendReservationConfirmation($reservation);
                } catch (\Throwable $smsEx) {
                    \Illuminate\Support\Facades\Log::error("Failed to dispatch PhilSMS confirmation for reservation #{$reservation->id}: " . $smsEx->getMessage(), ['exception' => $smsEx]);
                    report($smsEx);
                    $smsResult = [
                        'success' => false,
                        'message' => 'Failed to dispatch SMS: ' . $smsEx->getMessage(),
                    ];
                }
                Cache::put("reservation_sms_status_{$reservation->id}", $smsResult, now()->addHours(2));
            }
        }

        ActivityLog::log(
            activityType: 'online_reservation_created',
            paymentAmount: (float) $reservation->amount_paid,
            title: 'New Online Reservation',
            description: "New online reservation #{$reservation->id} from {$reservation->booker_name} ({$reservation->number_of_guests} guests) for " . ($reservation->reservation_date ? \Illuminate\Support\Carbon::parse($reservation->reservation_date)->format('M d, Y') : 'upcoming date'),
            reservationId: $reservation->id,
            actorName: $reservation->booker_name,
            actorRole: 'guest',
            staffId: null,
            metadata: [
                'total_amount' => $reservation->total_amount,
                'amount_paid' => $reservation->amount_paid,
                'number_of_guests' => $reservation->number_of_guests,
                'booker_name' => $reservation->booker_name,
            ]
        );
    }

    return $reservation;
};

Route::post('/reservation/check-existing', function (Request $request) {
    $data = $request->validate([
        'booker_name' => ['nullable', 'string', 'max:255'],
        'phone' => ['nullable', 'string', 'max:50'],
        'email' => ['nullable', 'string', 'max:255'],
    ]);

    $rawName = trim($data['booker_name'] ?? '');
    $rawPhone = trim($data['phone'] ?? '');
    $rawEmail = strtolower(trim($data['email'] ?? ''));

    // Extract last 10 digits of mobile number for matching
    $cleanPhoneDigits = preg_replace('/\D/', '', $rawPhone);
    $last10Phone = strlen($cleanPhoneDigits) >= 10 ? substr($cleanPhoneDigits, -10) : $cleanPhoneDigits;

    if ($rawName === '' && empty($last10Phone) && $rawEmail === '') {
        return response()->json([
            'has_existing' => false,
            'has_exact_match' => false,
            'matches' => [],
        ]);
    }

    $today = now()->toDateString();

    // Query reservations with Pending or Confirmed status that are active or upcoming
    $query = \App\Models\Reservation::query()
        ->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(status)'), ['pending', 'confirmed'])
        ->where(function ($q) use ($today) {
            $q->whereDate('check_out', '>=', $today)
              ->orWhereDate('end_date', '>=', $today)
              ->orWhereDate('check_in', '>=', $today)
              ->orWhereDate('reservation_date', '>=', $today);
        });

    $query->where(function ($q) use ($rawName, $last10Phone, $rawEmail) {
        $hasCondition = false;
        if ($rawName !== '') {
            $q->whereRaw('LOWER(TRIM(booker_name)) = ?', [strtolower($rawName)]);
            $hasCondition = true;
        }
        if (!empty($last10Phone) && strlen($last10Phone) >= 7) {
            if ($hasCondition) {
                $q->orWhere('phone', 'LIKE', '%' . $last10Phone . '%');
            } else {
                $q->where('phone', 'LIKE', '%' . $last10Phone . '%');
                $hasCondition = true;
            }
        }
        if ($rawEmail !== '') {
            if ($hasCondition) {
                $q->orWhereRaw('LOWER(TRIM(email)) = ?', [$rawEmail]);
            } else {
                $q->whereRaw('LOWER(TRIM(email)) = ?', [$rawEmail]);
                $hasCondition = true;
            }
        }
    });

    $existingReservations = $query->with('reservationAmenities.amenity')->orderBy('id', 'desc')->take(5)->get();

    if ($existingReservations->isEmpty()) {
        return response()->json([
            'has_existing' => false,
            'has_exact_match' => false,
            'matches' => [],
        ]);
    }

    $matches = [];
    $hasExactMatch = false;

    $maskName = function ($fullName) {
        $fullName = trim($fullName ?? '');
        if ($fullName === '') return 'Guest';
        $parts = preg_split('/\s+/', $fullName);
        if (count($parts) === 1) {
            return ucfirst(strtolower($parts[0]));
        }
        $firstName = ucfirst(strtolower($parts[0]));
        $lastName = end($parts);
        $lastInitial = strtoupper(substr($lastName, 0, 1)) . '.';
        return $firstName . ' ' . $lastInitial;
    };

    $maskPhone = function ($phone) {
        $phone = trim($phone ?? '');
        if ($phone === '') return 'N/A';
        $hasPlus = str_starts_with($phone, '+');
        $digits = preg_replace('/\D/', '', $phone);
        if (strlen($digits) <= 4) {
            return ($hasPlus ? '+' : '') . str_repeat('x', strlen($digits));
        }
        $maskCount = 3;
        $visible = substr($digits, 0, -$maskCount);
        return ($hasPlus ? '+' : '') . $visible . str_repeat('x', $maskCount);
    };

    $maskEmail = function ($email) {
        $email = strtolower(trim($email ?? ''));
        if ($email === '' || !str_contains($email, '@')) return 'N/A';
        [$user, $domain] = explode('@', $email, 2);
        $len = strlen($user);
        if ($len <= 2) {
            $maskedUser = substr($user, 0, 1) . '***';
        } elseif ($len <= 4) {
            $maskedUser = substr($user, 0, 2) . '***';
        } elseif ($len <= 8) {
            $maskedUser = substr($user, 0, 4) . '***';
        } else {
            $visibleLen = max(4, min(9, $len - 2));
            $maskedUser = substr($user, 0, $visibleLen) . '***';
        }
        return $maskedUser . '@' . $domain;
    };

    foreach ($existingReservations as $res) {
        $matchedFields = [];

        $resName = strtolower(trim($res->booker_name ?? ''));
        if ($rawName !== '' && $resName === strtolower($rawName)) {
            $matchedFields[] = 'name';
        }

        $resPhoneDigits = preg_replace('/\D/', '', $res->phone ?? '');
        $resLast10 = strlen($resPhoneDigits) >= 10 ? substr($resPhoneDigits, -10) : $resPhoneDigits;
        if (!empty($last10Phone) && !empty($resLast10) && $resLast10 === $last10Phone) {
            $matchedFields[] = 'phone';
        }

        $resEmail = strtolower(trim($res->email ?? ''));
        if ($rawEmail !== '' && $resEmail === $rawEmail) {
            $matchedFields[] = 'email';
        }

        $isExact = count($matchedFields) === 3;
        if ($isExact) {
            $hasExactMatch = true;
        }

        $amenityNames = $res->reservationAmenities
            ->map(fn ($ra) => $ra->amenity->name ?? null)
            ->filter()
            ->values()
            ->all();

        $checkInFormatted = $res->check_in ? \Carbon\Carbon::parse($res->check_in)->format('M d, Y') : ($res->reservation_date ? \Carbon\Carbon::parse($res->reservation_date)->format('M d, Y') : 'N/A');
        $checkOutFormatted = $res->check_out ? \Carbon\Carbon::parse($res->check_out)->format('M d, Y') : ($res->end_date ? \Carbon\Carbon::parse($res->end_date)->format('M d, Y') : $checkInFormatted);

        $matches[] = [
            'id' => $res->id,
            'booker_name' => $maskName($res->booker_name),
            'phone' => $maskPhone($res->phone),
            'email' => $maskEmail($res->email),
            'check_in' => $checkInFormatted,
            'check_out' => $checkOutFormatted,
            'slot' => $res->start_slot ?? ($res->slot ?? 'Daytime'),
            'status' => ucfirst(strtolower($res->status)),
            'amenities' => $amenityNames,
            'matched_fields' => $matchedFields,
            'is_exact' => $isExact,
        ];
    }

    return response()->json([
        'has_existing' => true,
        'has_exact_match' => $hasExactMatch,
        'matches' => $matches,
    ]);
})->name('reservation.check-existing')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

Route::post('/reservation/create-intent', function (Request $request) use ($isAmenityRangeTaken, $calculateContinuousSlotsCount) {
    $data = $request->validate([
        'booker_name' => ['required', 'string', 'max:255', 'regex:/^[\pL\s]+$/u'],
        'phone' => ['required', 'string', 'regex:/^(\+?63\s?|0)?9[\d\s-]{8,12}$/'],
        'email' => ['required', 'string', 'email', 'max:255'],
        'number_of_guests' => ['required', 'integer', 'min:1'],
        'check_in' => ['nullable', 'date'],
        'reservation_date' => ['nullable', 'date'],
        'end_date' => ['nullable', 'date'],
        'start_slot' => ['nullable', 'string'],
        'end_slot' => ['nullable', 'string'],
        'total_days' => ['nullable', 'integer'],
        'slot' => ['nullable', 'string'],
        'amenities' => ['nullable', 'array'],
        'amenities.*.amenity_id' => ['required_with:amenities', 'string'],
        'amenities.*.start_date' => ['nullable', 'date'],
        'amenities.*.end_date' => ['nullable', 'date'],
        'amenities.*.start_slot' => ['nullable', 'string'],
        'amenities.*.end_slot' => ['nullable', 'string'],
        'amenities.*.pricing_type' => ['nullable', 'string'],
        'amenities.*.price_at_booking' => ['required_with:amenities', 'numeric'],
        'amenities.*.day_slots_count' => ['nullable', 'integer'],
        'amenities.*.night_slots_count' => ['nullable', 'integer'],
        'amenity_id' => ['nullable', 'string'],
        'pricing_type' => ['nullable', 'string'],
        'price_at_booking' => ['nullable', 'numeric'],
    ], [
        'booker_name.regex' => 'The booker name may only contain letters and spaces (no numbers or symbols).',
        'phone.regex' => 'The phone number must be a valid Philippine mobile number (e.g. +63 9XX XXX XXXX or 09XXXXXXXXX).',
        'email.email' => 'Please enter a valid email address.',
    ]);

    $cleanPhoneDigits = preg_replace('/\D/', '', $data['phone']);
    if (str_starts_with($cleanPhoneDigits, '09') && strlen($cleanPhoneDigits) === 11) {
        $data['phone'] = '+63' . substr($cleanPhoneDigits, 1);
    } elseif (str_starts_with($cleanPhoneDigits, '639') && strlen($cleanPhoneDigits) === 12) {
        $data['phone'] = '+' . $cleanPhoneDigits;
    } elseif (str_starts_with($cleanPhoneDigits, '9') && strlen($cleanPhoneDigits) === 10) {
        $data['phone'] = '+63' . $cleanPhoneDigits;
    }

    $reservationDate = $data['reservation_date'] ?? $data['check_in'] ?? now()->toDateString();
    $endDate = $data['end_date'] ?? $reservationDate;
    $startSlot = $data['start_slot'] ?? ($data['slot'] ?? 'Daytime');
    $endSlot = $data['end_slot'] ?? $startSlot;

    $amenities = is_array($data['amenities'] ?? null) && count($data['amenities']) > 0
        ? $data['amenities']
        : [[
            'amenity_id' => $data['amenity_id'] ?? null,
            'start_date' => $reservationDate,
            'end_date' => $endDate,
            'start_slot' => $startSlot,
            'end_slot' => $endSlot,
            'pricing_type' => $data['pricing_type'] ?? $startSlot,
            'price_at_booking' => $data['price_at_booking'] ?? 0,
        ]];

    $amenities = array_values(array_filter($amenities, fn ($amenity) => ! empty($amenity['amenity_id'])));

    if ($amenities === []) {
        return response()->json([
            'success' => false,
            'message' => 'At least one amenity is required.',
        ], 422);
    }

    $today = now()->toDateString();

    // Check slot conflicts and today restrictions for each amenity item
    foreach ($amenities as &$amenity) {
        $itemStartDate = $amenity['start_date'] ?? $reservationDate;
        $itemEndDate = $amenity['end_date'] ?? ($endDate ?: $itemStartDate);
        $itemStartSlot = $amenity['start_slot'] ?? $startSlot;
        $itemEndSlot = $amenity['end_slot'] ?? $endSlot;
        $amenityId = $amenity['amenity_id'];

        $amenityModel = Amenity::find($amenityId);
        if (!$amenityModel) {
            return response()->json([
                'success' => false,
                'message' => 'The selected amenity does not exist or is no longer available. Please refresh the page and select an amenity.',
            ], 422);
        }

        $settings = \App\Models\ParkSetting::first();
        $daytimeStart = $settings ? strtotime((string) ($settings->daytime_start ?? '06:00')) : strtotime('06:00');
        $daytimeEnd = $settings ? strtotime((string) ($settings->daytime_end ?? '18:00')) : strtotime('18:00');
        $nowSeconds = strtotime(now()->format('H:i'));
        $isTodayNighttime = !($nowSeconds >= $daytimeStart && $nowSeconds < $daytimeEnd);

        if ($itemStartDate === $today && $isTodayNighttime && (str_contains($itemStartSlot, 'Day') || in_array($itemStartSlot, ['Daytime', 'DayToNight'], true))) {
            return response()->json([
                'success' => false,
                'message' => 'Daytime bookings are not allowed for today as the daytime session has already concluded. Please choose Nighttime or select an upcoming date.',
            ], 409);
        }

        // Validate amenity schedule is strictly within overall reservation date and session range
        if ($itemStartDate < $reservationDate || $itemEndDate > $endDate) {
            $name = $amenityModel->amenities_name;
            return response()->json([
                'success' => false,
                'message' => "The schedule for {$name} ({$itemStartDate} to {$itemEndDate}) must fall within the overall reservation dates ({$reservationDate} to {$endDate}).",
            ], 422);
        }

        $startSlotNorm = (str_contains($startSlot, 'DayToNight') || str_contains($startSlot, 'Daytime') || str_starts_with($startSlot, 'Day')) ? 'Daytime' : 'Nighttime';
        $itemStartSlotNorm = (str_contains($itemStartSlot, 'DayToNight') || str_contains($itemStartSlot, 'Daytime') || str_starts_with($itemStartSlot, 'Day')) ? 'Daytime' : 'Nighttime';
        $endSlotNorm = (str_contains($endSlot, 'DayToNight') || str_contains($endSlot, 'Nighttime') || str_contains($endSlot, 'Night')) ? 'Nighttime' : 'Daytime';
        $itemEndSlotNorm = (str_contains($itemEndSlot, 'DayToNight') || str_contains($itemEndSlot, 'Nighttime') || str_contains($itemEndSlot, 'Night')) ? 'Nighttime' : 'Daytime';

        if ($itemStartDate === $reservationDate && $startSlotNorm === 'Nighttime' && $itemStartSlotNorm === 'Daytime') {
            $name = $amenityModel->amenities_name;
            return response()->json([
                'success' => false,
                'message' => "The start slot for {$name} on {$reservationDate} cannot be Daytime because the reservation starts at Nighttime.",
            ], 422);
        }

        if ($itemEndDate === $endDate && $endSlotNorm === 'Daytime' && $itemEndSlotNorm === 'Nighttime') {
            $name = $amenityModel->amenities_name;
            return response()->json([
                'success' => false,
                'message' => "The end slot for {$name} on {$endDate} cannot be Nighttime because the reservation ends at Daytime.",
            ], 422);
        }

        if ($itemStartDate === $itemEndDate && $itemStartSlotNorm === 'Nighttime' && $itemEndSlotNorm === 'Daytime') {
            $name = $amenityModel->amenities_name;
            return response()->json([
                'success' => false,
                'message' => "The schedule for {$name} on {$itemStartDate} is invalid: Daytime cannot end after Nighttime start on the same day.",
            ], 422);
        }

        if ($isAmenityRangeTaken($amenityId, $itemStartDate, $itemEndDate, $itemStartSlot, $itemEndSlot)) {
            $name = $amenityModel->amenities_name;
            return response()->json([
                'success' => false,
                'message' => "{$name} is already booked for some or all of the selected dates ({$itemStartDate} to {$itemEndDate}). Please choose a different date range or amenity.",
            ], 409);
        }

        $slotCounts = $calculateContinuousSlotsCount($itemStartDate, $itemEndDate, $itemStartSlot, $itemEndSlot);
        $amenity['day_slots_count'] = $slotCounts['day_count'];
        $amenity['night_slots_count'] = $slotCounts['night_count'];
        $amenity['start_date'] = $itemStartDate;
        $amenity['end_date'] = $itemEndDate;
        $amenity['start_slot'] = $itemStartSlot;
        $amenity['end_slot'] = $itemEndSlot;
    }
    unset($amenity);

    $totalAmount = array_sum(array_column($amenities, 'price_at_booking'));
    $depositPercentage = config('xendit.deposit_percentage', 50);
    $depositAmount = round($totalAmount * ($depositPercentage / 100), 2);
    $remainingBalance = round($totalAmount - $depositAmount, 2);

    $mainCounts = $calculateContinuousSlotsCount($reservationDate, $endDate, $startSlot, $endSlot);

    // Prepare pending payload
    $pendingPayload = [
        'booker_name' => $data['booker_name'],
        'phone' => $data['phone'],
        'email' => $data['email'],
        'number_of_guests' => $data['number_of_guests'],
        'reservation_date' => $reservationDate,
        'end_date' => $endDate,
        'start_slot' => $startSlot,
        'end_slot' => $endSlot,
        'total_days' => $data['total_days'] ?? $mainCounts['days_span'],
        'slot' => $startSlot,
        'amenities' => $amenities,
        'total_amount' => $totalAmount,
        'deposit_amount' => $depositAmount,
        'remaining_balance' => $remainingBalance,
    ];

    // Generate a unique reference ID for this payment session (used in place of PaymentIntent ID)
    $referenceId = 'HNP-' . now()->format('ymdHis') . '-' . strtoupper(\Illuminate\Support\Str::random(6));

    // Enforce minimum deposit (₱20)
    $depositAmount = max((float) $depositAmount, 20.00);
    $pendingPayload['deposit_amount'] = $depositAmount;

    Cache::put("pending_reservation_{$referenceId}", $pendingPayload, now()->addHours(2));

    return response()->json([
        'success'           => true,
        'payment_intent_id' => $referenceId,   // frontend treats this as payment_intent_id
        'client_key'        => null,            // not needed for Xendit
        'total_amount'      => $totalAmount,
        'deposit_amount'    => $depositAmount,
        'remaining_balance' => $remainingBalance,
    ]);
})->name('reservation.create-intent')->withoutMiddleware([VerifyCsrfToken::class]);

Route::post('/reservation/process-payment', function (Request $request) use ($createReservationFromPayment) {
    $data = $request->validate([
        'payment_intent_id'   => ['required', 'string'],
        'payment_method_type' => ['required', 'string', 'in:gcash,paymaya,qrph'],
    ]);

    $referenceId = $data['payment_intent_id'];
    $methodType  = $data['payment_method_type'];

    $pending = Cache::get("pending_reservation_{$referenceId}");
    if ($pending) {
        $pending['payment_method'] = $methodType;
        Cache::put("pending_reservation_{$referenceId}", $pending, now()->addHours(2));
    }

    $depositAmount = max((float) ($pending['deposit_amount'] ?? 0), 20.00);

    // Xendit requires HTTPS redirect URLs even in test mode.
    // In local development (http://localhost or http://127.0.0.1), we use a valid
    // HTTPS placeholder — payment confirmation is handled by polling, not the redirect.
    $appUrl     = rtrim(config('app.url', url('/')), '/');
    $appHost    = parse_url($appUrl, PHP_URL_HOST) ?? 'localhost';
    $isLocalDev = in_array($appHost, ['localhost', '127.0.0.1'], true)
        || str_ends_with($appHost, '.local');

    if ($isLocalDev) {
        // Valid HTTPS placeholder — user gets redirected here after Xendit test payment,
        // but polling (check-payment-status) is what actually confirms the reservation.
        $successUrl = 'https://xendit.co/?xendit_return=success&ref_id=' . urlencode($referenceId);
        $cancelUrl  = 'https://xendit.co/?xendit_return=cancelled';
    } else {
        $successUrl = $appUrl . '/reservation/payment-return?status=success&ref_id=' . urlencode($referenceId);
        $cancelUrl  = $appUrl . '/reservation/payment-return?status=cancelled&ref_id=' . urlencode($referenceId);
    }

    try {
        $xendit = app(\App\Services\XenditService::class);

        if ($methodType === 'qrph') {
            // ── QR Ph ────────────────────────────────────────────────────────
            $qr = $xendit->createQRCode($depositAmount, $referenceId);
            Cache::put("xendit_charge_{$referenceId}", [
                'type'    => 'qr',
                'id'      => $qr['id'],
                'channel' => 'qrph',
            ], now()->addHours(2));

            $qrImageUrl = null;
            if (!empty($qr['qr_string'])) {
                try {
                    $qrCode = new \Endroid\QrCode\QrCode($qr['qr_string']);
                    $writer = new \Endroid\QrCode\Writer\SvgWriter();
                    $qrImageUrl = $writer->write($qrCode)->getDataUri();
                } catch (\Throwable $qrEx) {
                    $qrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=280x280&data=' . urlencode($qr['qr_string']);
                }
            }

            return response()->json([
                'success'            => true,
                'status'             => 'pending',
                'payment_intent_id'  => $referenceId,
                'qr_string'          => $qr['qr_string'],
                'qr_image_url'       => $qrImageUrl,
                'is_test_mode'       => $xendit->isTestMode(),
                'next_action'        => null,
                'reservation_id'     => null,
            ]);
        }

        // ── GCash / Maya ──────────────────────────────────────────────────────
        $channelMap  = ['gcash' => 'PH_GCASH', 'paymaya' => 'PH_PAYMAYA'];
        $channelCode = $channelMap[$methodType] ?? 'PH_GCASH';

        $charge = $xendit->createEWalletCharge(
            $depositAmount,
            $channelCode,
            $referenceId,
            [
                'success_redirect_url' => $successUrl,
                'failure_redirect_url' => $cancelUrl,
                'cancel_redirect_url'  => $cancelUrl,
            ],
            [
                'booker_name'  => substr($pending['booker_name'] ?? '', 0, 40),
                'phone'        => substr($pending['phone'] ?? '', 0, 20),
            ]
        );

        Cache::put("xendit_charge_{$referenceId}", [
            'type'    => 'ewallet',
            'id'      => $charge['id'],
            'channel' => $channelCode,
        ], now()->addHours(2));

        $normalizedStatus = \App\Services\XenditService::normalizeStatus($charge['status']);
        $reservation      = null;
        $smsStatus        = null;

        // Immediately succeeded (rare but possible in test mode)
        if ($normalizedStatus === 'succeeded') {
            $reservation = $createReservationFromPayment($referenceId, strtolower($channelCode), []);
            if ($reservation) {
                $smsStatus = Cache::get("reservation_sms_status_{$reservation->id}");
            }
        }

        return response()->json([
            'success'           => true,
            'status'            => $normalizedStatus,
            'next_action'       => $charge['checkout_url']
                ? ['redirect' => ['url' => $charge['checkout_url']]]
                : null,
            'payment_intent_id' => $referenceId,
            'reservation_id'    => $reservation?->id,
            'sms_status'        => $smsStatus ? ($smsStatus['success'] ?? false) : null,
            'sms_message'       => $smsStatus ? ($smsStatus['message'] ?? '') : null,
        ]);

    } catch (\Throwable $e) {
        report($e);
        return response()->json([
            'success' => false,
            'message' => \App\Services\XenditService::readableError($e),
        ], 400);
    }
})->name('reservation.process-payment')->withoutMiddleware([VerifyCsrfToken::class]);

Route::post('/reservation/simulate-qrph', function (Request $request) {
    $data = $request->validate([
        'payment_intent_id' => ['required', 'string'],
    ]);

    $referenceId = $data['payment_intent_id'];
    $xendit      = app(\App\Services\XenditService::class);

    if (! $xendit->isTestMode()) {
        return response()->json([
            'success' => false,
            'message' => 'Simulation is only allowed in Xendit test mode.',
        ], 403);
    }

    $chargeInfo = Cache::get("xendit_charge_{$referenceId}");
    $pending    = Cache::get("pending_reservation_{$referenceId}");

    if (! $chargeInfo || ($chargeInfo['type'] ?? '') !== 'qr' || empty($chargeInfo['id'])) {
        return response()->json([
            'success' => false,
            'message' => 'QR Ph payment session not found or expired.',
        ], 404);
    }

    $depositAmount = max((float) ($pending['deposit_amount'] ?? 0), 20.00);

    try {
        $xendit->simulateQRCodePayment($chargeInfo['id'], $depositAmount);
        Cache::put("xendit_qr_paid_{$referenceId}", true, now()->addHours(2));
        return response()->json([
            'success' => true,
            'message' => 'Test QR Ph payment simulated.',
        ]);
    } catch (\Throwable $e) {
        report($e);
        return response()->json([
            'success' => false,
            'message' => \App\Services\XenditService::readableError($e),
        ], 400);
    }
})->name('reservation.simulate-qrph')->withoutMiddleware([VerifyCsrfToken::class]);

Route::post('/reservation/check-payment-status', function (Request $request) use ($createReservationFromPayment) {
    $data = $request->validate([
        'payment_intent_id' => ['required', 'string'],
    ]);

    $referenceId = $data['payment_intent_id'];

    // Already created — return immediately
    $existing = Reservation::where('payment_intent_id', $referenceId)->first();
    if ($existing) {
        $smsStatus = Cache::get("reservation_sms_status_{$existing->id}");
        return response()->json([
            'success'        => true,
            'status'         => 'succeeded',
            'payment_status' => $existing->payment_status,
            'reservation_id' => $existing->id,
            'sms_status'     => $smsStatus ? ($smsStatus['success'] ?? false) : null,
            'sms_message'    => $smsStatus ? ($smsStatus['message'] ?? '') : null,
        ]);
    }

    $chargeInfo = Cache::get("xendit_charge_{$referenceId}");
    if (! $chargeInfo) {
        return response()->json(['success' => true, 'status' => 'pending']);
    }

    try {
        $xendit = app(\App\Services\XenditService::class);

        if ($chargeInfo['type'] === 'ewallet') {
            $charge = $xendit->getEWalletCharge($chargeInfo['id']);
            $status = \App\Services\XenditService::normalizeStatus($charge['status']);
        } else {
            if (Cache::get("xendit_qr_paid_{$referenceId}")) {
                $status = 'succeeded';
            } else {
                $qr     = $xendit->getQRCode($chargeInfo['id']);
                $status = \App\Services\XenditService::normalizeStatus($qr['status']);
            }
        }

        $reservation = null;
        $smsStatus   = null;

        if ($status === 'succeeded') {
            $paymentMethod = strtolower($chargeInfo['channel'] ?? 'gcash');
            $reservation   = $createReservationFromPayment($referenceId, $paymentMethod, []);
            if ($reservation) {
                $smsStatus = Cache::get("reservation_sms_status_{$reservation->id}");
            }
        }

        return response()->json([
            'success'        => true,
            'status'         => $status,
            'payment_status' => $reservation
                ? $reservation->payment_status
                : ($status === 'succeeded' ? 'Partially Paid' : 'Unpaid'),
            'reservation_id' => $reservation?->id,
            'sms_status'     => $smsStatus ? ($smsStatus['success'] ?? false) : null,
            'sms_message'    => $smsStatus ? ($smsStatus['message'] ?? '') : null,
        ]);

    } catch (\Throwable $e) {
        return response()->json([
            'success' => false,
            'message' => \App\Services\XenditService::readableError($e),
        ], 400);
    }
})->name('reservation.check-payment-status')->withoutMiddleware([VerifyCsrfToken::class]);

// ── Xendit Payment Return (redirect back after GCash/Maya authorization) ──────
Route::get('/reservation/payment-return', function (Request $request) use ($createReservationFromPayment) {
    $status      = $request->query('status', 'error');   // 'success' | 'cancelled' | 'error'
    $referenceId = (string) $request->query('ref_id', '');
    $reservation = null;

    if ($status === 'success' && $referenceId !== '') {
        // Check if reservation was already created (idempotent)
        $reservation = Reservation::where('payment_intent_id', $referenceId)->first();

        if (! $reservation) {
            $chargeInfo = Cache::get("xendit_charge_{$referenceId}");
            if ($chargeInfo) {
                try {
                    $xendit = app(\App\Services\XenditService::class);
                    if ($chargeInfo['type'] === 'ewallet') {
                        $charge      = $xendit->getEWalletCharge($chargeInfo['id']);
                        $chargeStatus = \App\Services\XenditService::normalizeStatus($charge['status']);
                    } else {
                        $qr           = $xendit->getQRCode($chargeInfo['id']);
                        $chargeStatus = \App\Services\XenditService::normalizeStatus($qr['status']);
                    }

                    if ($chargeStatus === 'succeeded') {
                        $paymentMethod = strtolower($chargeInfo['channel'] ?? 'gcash');
                        $reservation   = $createReservationFromPayment($referenceId, $paymentMethod, []);
                    } else {
                        $status = 'processing';
                    }
                } catch (\Throwable $e) {
                    $status = 'processing';
                }
            } else {
                $status = 'processing';
            }
        }

        // Ensure booking confirmation email is dispatched upon successful return
        if ($reservation && !empty($reservation->email)) {
            $emailSentKey = "reservation_email_sent_{$reservation->id}";
            if (!Cache::has($emailSentKey)) {
                try {
                    Mail::to(trim($reservation->email))->send(new ReservationQrMail($reservation));
                    Cache::put($emailSentKey, true, now()->addDays(30));
                } catch (\Throwable $ex) {
                    \Illuminate\Support\Facades\Log::error("Failed to dispatch ReservationQrMail on payment-return for reservation #{$reservation->id} to {$reservation->email}: " . $ex->getMessage(), ['exception' => $ex]);
                }
            }
        }
    }

    return view('reservation_payment_return', [
        'status'      => $reservation ? 'success' : $status,
        'reservation' => $reservation,
    ]);
})->name('reservation.payment-return');

Route::post('/reservation/prototype', function (Request $request) use ($isAmenityRangeTaken, $calculateContinuousSlotsCount) {
    $data = $request->validate([
        'booker_name' => ['required', 'string', 'max:255'],
        'phone' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255'],
        'number_of_guests' => ['required', 'integer', 'min:1'],
        'amenity_id' => ['required', 'string'],
        'pricing_type' => ['required', 'string'],
        'price_at_booking' => ['required', 'numeric'],
        'check_in' => ['nullable', 'date'],
        'check_out' => ['nullable', 'date'],
        'reservation_date' => ['nullable', 'date'],
        'end_date' => ['nullable', 'date'],
        'start_slot' => ['nullable', 'string'],
        'end_slot' => ['nullable', 'string'],
        'slot' => ['nullable', 'string'],
    ]);

    $startDate = $data['reservation_date'] ?? $data['check_in'] ?? now()->toDateString();
    $endDate = $data['end_date'] ?? ($data['check_out'] ?? $startDate);
    $startSlot = $data['start_slot'] ?? ($data['slot'] ?? 'Daytime');
    $endSlot = $data['end_slot'] ?? $startSlot;

    $amenityModel = Amenity::find($data['amenity_id']);
    if (! $amenityModel) {
        return response()->json([
            'success' => false,
            'message' => 'The selected amenity does not exist.',
        ], 422);
    }

    if ($isAmenityRangeTaken($data['amenity_id'], $startDate, $endDate, $startSlot, $endSlot)) {
        return response()->json([
            'success' => false,
            'message' => "{$amenityModel->amenities_name} is already booked for the selected dates/session.",
        ], 409);
    }

    $slotCounts = $calculateContinuousSlotsCount($startDate, $endDate, $startSlot, $endSlot);
    $totalAmount = (float) $data['price_at_booking'];
    $depositAmount = round($totalAmount * 0.5, 2);
    $remainingBalance = round($totalAmount - $depositAmount, 2);

    $reservation = DB::transaction(function () use ($data, $startDate, $endDate, $startSlot, $endSlot, $slotCounts, $totalAmount, $depositAmount, $remainingBalance) {
        $res = Reservation::create([
            'booker_name' => $data['booker_name'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'reservation_date' => $startDate ? now()->parse($startDate)->toDateTimeString() : null,
            'end_date' => $endDate ? now()->parse($endDate)->toDateTimeString() : null,
            'check_in' => $startDate,
            'check_out' => $endDate,
            'start_slot' => $startSlot,
            'end_slot' => $endSlot,
            'total_days' => $slotCounts['days_span'],
            'number_of_guests' => $data['number_of_guests'],
            'status' => 'Pending',
            'total_amount' => $totalAmount,
            'amount_paid' => $depositAmount,
            'remaining_balance' => $remainingBalance,
            'payment_status' => 'Partially Paid',
            'payment_method' => 'online',
            'reservation_type' => 'online',
        ]);

        $nameParts = explode(' ', trim((string) $data['booker_name']));
        $firstName = array_shift($nameParts) ?: 'Guest';
        $lastName = implode(' ', $nameParts) ?: 'Booker';

        $customer = Customer::firstOrCreate(
            [
                'email' => $data['email'],
            ],
            [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $data['email'],
                'phone' => $data['phone'],
                'gender' => 'Male',
                'is_foreigner' => false,
            ]
        );

        ReservationGuest::create([
            'reservation_id' => $res->id,
            'customer_id' => $customer->id,
            'is_primary_guest' => true,
        ]);

        ReservationAmenity::create([
            'reservation_id' => $res->id,
            'amenity_id' => $data['amenity_id'],
            'start_date' => $startDate,
            'end_date' => $endDate,
            'start_slot' => $startSlot,
            'end_slot' => $endSlot,
            'day_slots_count' => $slotCounts['day_count'],
            'night_slots_count' => $slotCounts['night_count'],
            'pricing_type' => $data['pricing_type'],
            'price_at_booking' => $totalAmount,
            'quantity' => 1,
            'remarks' => 'Online reservation. Slot: ' . $startSlot,
            'status' => 'Active',
        ]);

        return $res;
    });

    if (!empty($data['email']) && $reservation->canReceiveEmail()) {
        $emailSentKey = "reservation_email_sent_{$reservation->id}";
        if (!Cache::has($emailSentKey)) {
            try {
                Mail::to(trim($data['email']))->send(new ReservationQrMail($reservation));
                Cache::put($emailSentKey, true, now()->addDays(30));
            } catch (\Throwable $exception) {
                \Illuminate\Support\Facades\Log::error("Failed to dispatch prototype ReservationQrMail to {$data['email']}: " . $exception->getMessage(), ['exception' => $exception]);
                report($exception);
            }
        }
    }

    // ── PhilSMS SMS Notification (Prototype) ──
    $smsResult = [
        'success' => false,
        'message' => 'No mobile phone number specified.',
    ];
    if (!empty($reservation->phone)) {
        $sentKey = "reservation_sms_sent_{$reservation->id}";
        if (Cache::has($sentKey)) {
            $smsResult = Cache::get("reservation_sms_status_{$reservation->id}", [
                'success' => true,
                'message' => 'SMS confirmation already dispatched.',
            ]);
        } else {
            Cache::put($sentKey, true, now()->addDays(7));
            try {
                $philSms = app(\App\Services\PhilSmsService::class);
                $smsResult = $philSms->sendReservationConfirmation($reservation);
            } catch (\Throwable $smsEx) {
                \Illuminate\Support\Facades\Log::error("Failed to dispatch prototype PhilSMS confirmation for reservation #{$reservation->id}: " . $smsEx->getMessage(), ['exception' => $smsEx]);
                report($smsEx);
                $smsResult = [
                    'success' => false,
                    'message' => 'Failed to dispatch SMS: ' . $smsEx->getMessage(),
                ];
            }
            Cache::put("reservation_sms_status_{$reservation->id}", $smsResult, now()->addHours(2));
        }
    }

    ActivityLog::log(
        activityType: 'online_reservation_created',
        paymentAmount: (float) $reservation->amount_paid,
        title: 'New Online Reservation',
        description: "New online reservation #{$reservation->id} from {$reservation->booker_name} ({$reservation->number_of_guests} guests)",
        reservationId: $reservation->id,
        actorName: $reservation->booker_name,
        actorRole: 'guest',
        staffId: null,
        metadata: [
            'total_amount' => $reservation->total_amount,
            'amount_paid' => $reservation->amount_paid,
            'number_of_guests' => $reservation->number_of_guests,
            'booker_name' => $reservation->booker_name,
        ]
    );

    return response()->json([
        'success' => true,
        'reservation_id' => $reservation->id,
        'message' => 'Prototype reservation recorded and marked partially paid.',
        'sms_status' => $smsResult['success'] ?? false,
        'sms_message' => $smsResult['message'] ?? '',
    ]);
})->name('reservation.prototype')->withoutMiddleware([VerifyCsrfToken::class]);

Route::get('/reservation/{id}/sms-status', function ($id) {
    $reservation = Reservation::find($id);
    if (!$reservation) {
        return response()->json(['success' => false, 'message' => 'Reservation not found'], 404);
    }
    $cached = Cache::get("reservation_sms_status_{$id}");
    if ($cached) {
        return response()->json([
            'success' => true,
            'sms_status' => $cached['success'] ?? false,
            'sms_message' => $cached['message'] ?? '',
            'phone' => $reservation->phone,
        ]);
    }
    return response()->json([
        'success' => true,
        'sms_status' => null,
        'sms_message' => 'SMS status not yet available.',
        'phone' => $reservation->phone,
    ]);
})->name('reservation.sms-status');

Route::get('/reservation/{id}/download-pass', function ($id) {
    $reservation = Reservation::findOrFail($id);
    $pdfService = app(\App\Services\ReservationPdfService::class);
    $pdf = $pdfService->generatePdf($reservation);

    return $pdf->download("Hinaguan-Reservation-Pass-{$reservation->id}.pdf");
})->name('reservation.download-pass');

Route::get('/reservation/{id}/download-receipt', function ($id) {
    $reservation = Reservation::with(['reservationGuests.customer', 'reservationAmenities.amenity', 'entranceFee', 'reservationCharges'])->findOrFail($id);
    $primaryGuest = $reservation->reservationGuests->firstWhere('is_primary_guest', true) ?: $reservation->reservationGuests->first();
    $customer = $primaryGuest?->customer ?? new \App\Models\Customer([
        'first_name' => $reservation->booker_name ?: 'Valued',
        'last_name' => 'Guest',
        'email' => $reservation->email,
        'phone' => $reservation->phone,
    ]);

    $checkInDateTime = $reservation->check_in ? $reservation->check_in->format('F j, Y g:i A') : ($reservation->reservation_date ? $reservation->reservation_date->format('F j, Y') : now()->format('F j, Y g:i A'));
    $checkOutDateTime = $reservation->check_out ? $reservation->check_out->format('F j, Y g:i A') : now()->format('F j, Y g:i A');

    $pdfService = app(\App\Services\ReceiptPdfService::class);
    $totalCost = (float) ($reservation->total_amount ?: $reservation->amount_paid ?: 0);

    if (request()->boolean('preview')) {
        $data = $pdfService->buildData(
            customer: $customer,
            reservation: $reservation,
            checkInDateTime: $checkInDateTime,
            checkOutDateTime: $checkOutDateTime,
            totalCost: $totalCost
        );
        return response()->view('pdf.checkout-receipt', $data);
    }

    $pdf = $pdfService->generatePdf(
        customer: $customer,
        reservation: $reservation,
        checkInDateTime: $checkInDateTime,
        checkOutDateTime: $checkOutDateTime,
        totalCost: $totalCost
    );

    return $pdf->download("Hinaguan-Receipt-Res-{$reservation->id}.pdf");
})->name('reservation.download-receipt');

Route::post('/xendit/webhook', function (Request $request) use ($createReservationFromPayment) {
    // Verify the callback token from Xendit dashboard
    $token = $request->header('x-callback-token', '');
    if (! \App\Services\XenditService::verifyWebhookToken($token)) {
        return response()->json(['status' => 'unauthorized'], 401);
    }

    $event = $request->input('event');
    $data  = $request->input('data', []);

    // EWallet capture: data.reference_id is our reference ID
    if (in_array($event, ['ewallet.capture', 'ewallet.void'], true)) {
        $referenceId = $data['reference_id'] ?? null;
        $status      = $data['status'] ?? 'PENDING';

        if ($referenceId && \App\Services\XenditService::normalizeStatus($status) === 'succeeded') {
            $channel = strtolower($data['channel_code'] ?? 'gcash');
            $createReservationFromPayment($referenceId, $channel, []);
        }
    }

    // QR code captured
    if ($event === 'qr_code.payment') {
        $referenceId = $data['reference_id'] ?? null;
        if ($referenceId) {
            $createReservationFromPayment($referenceId, 'qrph', []);
        }
    }

    return response()->json(['status' => 'ok']);
})->name('xendit.webhook')->withoutMiddleware([VerifyCsrfToken::class]);

Route::post('/reservation/check-in/{reservation}', function (Request $request, Reservation $reservation) {
    // Harden: only authenticated staff/admin may check a reservation in.
    $user = $request->session()->get('auth_user');
    if (! $user || ! in_array($user['role'], ['staff', 'admin'], true)) {
        return response()->json(['message' => 'Unauthorized'], 403);
    }

    if ($reservation->status === 'Checked In') {
        return response()->json([
            'success' => true,
            'reservation_id' => $reservation->id,
            'message' => 'Reservation is already checked in.',
        ]);
    }

    $updateData = [
        'status' => 'Checked In',
        'check_in' => now()->toDateTimeString(),
    ];
    if ($request->has('allow_sms')) {
        $updateData['allow_sms'] = filter_var($request->input('allow_sms'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true;
    }
    if ($request->has('allow_email')) {
        $updateData['allow_email'] = filter_var($request->input('allow_email'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true;
    }
    $reservation->update($updateData);

    $staffName = $user['name'] ?? 'Staff User';
    ActivityLog::log(
        activityType: 'check_in',
        title: 'Guest Checked In',
        description: "Reservation #{$reservation->id} ({$reservation->booker_name}) checked in by {$staffName}",
        reservationId: $reservation->id,
        actorName: $staffName,
        actorRole: $user['role'] ?? 'staff',
        staffId: (string) ($user['id'] ?? ''),
        metadata: ['staff_name' => $staffName]
    );

    return response()->json([
        'success' => true,
        'reservation_id' => $reservation->id,
        'message' => 'Reservation checked in successfully.',
    ]);
})->name('reservation.check-in');

Route::get('/park-portal', [LoginController::class, 'show'])->name('login');
Route::post('/park-portal', [LoginController::class, 'authenticate'])->name('login.submit');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        // Optimize queries by only fetching needed data
        $totalReservations = Reservation::count();
        $totalGuests = Reservation::sum('number_of_guests');
        $todayVisitors = Reservation::whereDate('check_in', now()->toDateString())->sum('number_of_guests');
        $currentMonthRevenue = Reservation::whereMonth('check_in', now()->month)
            ->whereYear('check_in', now()->year)
            ->sum('amount_paid');
        $pendingReservations = Reservation::where('status', 'Pending')->count();
        $cancelledReservations = Reservation::where('status', 'Cancelled')->count();
        $checkedInGuests = ReservationGuest::query()
            ->whereNull('checked_out_at')
            ->whereHas('reservation', function ($query) {
                $query->where('status', 'Checked In');
            })
            ->count();

        // Get recent reservations with eager loading for display only
        $recentReservations = Reservation::with(['reservationAmenities.amenity', 'reservationGuests.customer'])
            ->orderByDesc('created_at')
            ->take(4)
            ->get();

        // Calculate unique customer count from recent reservations only (for performance)
        $uniqueCustomerCount = $recentReservations
            ->flatMap(function ($reservation) {
                $guestNames = $reservation->reservationGuests
                    ->map(fn ($guest) => trim(($guest->customer?->first_name ?? '') . ' ' . ($guest->customer?->last_name ?? '')))
                    ->filter();

                return $guestNames->push($reservation->booker_name)->filter();
            })
            ->unique()
            ->filter()
            ->count();

        // Calculate top amenity from recent reservations only (for performance)
        $topAmenity = $recentReservations
            ->flatMap(fn ($reservation) => $reservation->reservationAmenities)
            ->groupBy(fn ($item) => $item->amenity?->amenities_name ?? 'Unknown')
            ->map(fn ($items) => [
                'name' => $items->first()->amenity?->amenities_name ?? 'Unknown',
                'count' => $items->count(),
            ])
            ->sortByDesc('count')
            ->values()
            ->first();

        // Reservation status breakdown for the donut chart
        $statusBreakdown = Reservation::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        // 7-day executive financial & booking trend analysis
        $paymentTypes = [
            'walkin_created', 'check_in', 'online_reservation_created',
            'companion_added', 'amenity_added', 'additional_charge_paid',
            'stay_extended', 'amenity_extended', 'check_out', 'amenity_checked_out',
            'reservation_refund_processed',
        ];

        $weekDays = [];
        $weekDates = [];
        $weekFullDates = [];
        $weekRevenue = [];
        $weekDeskRevenue = [];
        $weekOnlineRevenue = [];
        $weekBookings = [];
        $weekGuests = [];

        for ($i = 6; $i >= 0; $i--) {
            $dt = now()->subDays($i);
            $dateStr = $dt->toDateString();
            $weekDays[] = $dt->format('D');
            $weekDates[] = $dt->format('M d');
            $weekFullDates[] = $dt->format('l, M d, Y');

            // Front-desk collections handled by staff
            $deskCol = (float) \App\Models\ActivityLog::query()
                ->whereIn('activity_type', $paymentTypes)
                ->whereDate('created_at', $dateStr)
                ->whereNotNull('staff_id')
                ->sum('payment_amount');

            // Online payments / downpayments
            $onlineCol = (float) \App\Models\ActivityLog::query()
                ->whereIn('activity_type', $paymentTypes)
                ->whereDate('created_at', $dateStr)
                ->where(function ($q) {
                    $q->whereNull('staff_id')->orWhere('actor_role', 'guest');
                })
                ->sum('payment_amount');

            $onlineResCreated = \App\Models\ActivityLog::query()
                ->where('activity_type', 'online_reservation_created')
                ->whereDate('created_at', $dateStr)
                ->where('payment_amount', '<=', 0)
                ->with('reservation')
                ->get();
            foreach ($onlineResCreated as $log) {
                $dep = (float) ($log->metadata['amount_paid'] ?? ($log->reservation->amount_paid ?? 0));
                if ($dep <= 0 && $log->reservation && (float) $log->reservation->total_amount > 0) {
                    $dep = round((float) $log->reservation->total_amount * 0.50, 2);
                }
                $onlineCol += $dep;
            }

            $dayTotalCol = $deskCol + $onlineCol;
            $checkInPaidFallback = (float) Reservation::query()
                ->whereDate('check_in', $dateStr)
                ->whereNotIn('status', ['Cancelled'])
                ->sum('amount_paid');
            if ($dayTotalCol <= 0 && $checkInPaidFallback > 0) {
                $dayTotalCol = $checkInPaidFallback;
                $deskCol = $checkInPaidFallback;
            }

            $weekDeskRevenue[] = round($deskCol, 2);
            $weekOnlineRevenue[] = round($onlineCol, 2);
            $weekRevenue[] = round($dayTotalCol, 2);

            $dayBookings = Reservation::query()
                ->where(function ($q) use ($dateStr) {
                    $q->whereDate('created_at', $dateStr)
                      ->orWhereDate('reservation_date', $dateStr);
                })
                ->whereNotIn('status', ['Cancelled'])
                ->count();

            $dayGuests = (int) Reservation::query()
                ->where(function ($q) use ($dateStr) {
                    $q->whereDate('check_in', $dateStr)
                      ->orWhereDate('reservation_date', $dateStr);
                })
                ->whereNotIn('status', ['Cancelled'])
                ->sum('number_of_guests');

            $weekBookings[] = $dayBookings;
            $weekGuests[] = $dayGuests;
        }

        $total7DayRevenue = array_sum($weekRevenue);
        $avgDailyRevenue = count($weekRevenue) > 0 ? $total7DayRevenue / count($weekRevenue) : 0;

        $peakRevIdx = 0;
        $maxRev = 0;
        foreach ($weekRevenue as $idx => $rVal) {
            if ($rVal > $maxRev) {
                $maxRev = $rVal;
                $peakRevIdx = $idx;
            }
        }
        $peakRevDay = $maxRev > 0 ? "{$weekDays[$peakRevIdx]} (₱" . number_format($maxRev, 2) . ")" : 'None';

        $total7DayBookings = array_sum($weekBookings);
        $total7DayGuests = array_sum($weekGuests);

        $peakBookIdx = 0;
        $maxBook = 0;
        foreach ($weekBookings as $idx => $bVal) {
            if ($bVal > $maxBook) {
                $maxBook = $bVal;
                $peakBookIdx = $idx;
            }
        }
        $peakBookDay = $maxBook > 0 ? "{$weekDays[$peakBookIdx]} ({$maxBook} bookings)" : 'None';

        $recentActivities = ActivityLog::orderByDesc('created_at')->take(10)->get();

        $predictionReport = app(\App\Services\VisitorPredictionService::class)->predictForDate(now()->toDateString());

        return view('admin.admin_dashboard', [
            'totalReservations' => $totalReservations,
            'totalGuests' => $totalGuests,
            'todayVisitors' => $todayVisitors,
            'currentMonthRevenue' => $currentMonthRevenue,
            'pendingReservations' => $pendingReservations,
            'cancelledReservations' => $cancelledReservations,
            'checkedInGuests' => $checkedInGuests,
            'uniqueCustomerCount' => $uniqueCustomerCount,
            'topAmenity' => $topAmenity,
            'recentReservations' => $recentReservations,
            'recentActivities' => $recentActivities,
            'statusBreakdown' => $statusBreakdown,
            'weekRevenue' => $weekRevenue,
            'weekDeskRevenue' => $weekDeskRevenue,
            'weekOnlineRevenue' => $weekOnlineRevenue,
            'weekBookings' => $weekBookings,
            'weekGuests' => $weekGuests,
            'weekDays' => $weekDays,
            'weekDates' => $weekDates,
            'weekFullDates' => $weekFullDates,
            'total7DayRevenue' => $total7DayRevenue,
            'avgDailyRevenue' => $avgDailyRevenue,
            'peakRevDay' => $peakRevDay,
            'total7DayBookings' => $total7DayBookings,
            'total7DayGuests' => $total7DayGuests,
            'peakBookDay' => $peakBookDay,
            'predictionReport' => $predictionReport,
            'openRouterStatus' => \App\Services\OpenRouterKeyService::getStatus(),
        ]);
    })->name('dashboard');

    Route::get('/amenities', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        $amenities = Amenity::with(['benefits', 'images'])->orderBy('amenities_name')->get();

        return view('admin.admin_amenitiesmanagement', [
            'amenities' => $amenities,
            'totalAmenities' => $amenities->count(),
            'enabledAmenities' => $amenities->where('status', true)->count(),
            'disabledAmenities' => $amenities->where('status', false)->count(),
            'onSaleAmenities' => $amenities->filter(fn ($a) => $a->sale_percentage && $a->sale_percentage > 0)->count(),
        ]);
    })->name('amenities');

    Route::get('/feedback', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        $feedbacks = Feedback::with('images')->orderByDesc('created_at')->get();
        $aiService = app(\App\Services\FeedbackAiService::class);
        $aiInsights = $aiService->generateExecutiveInsights($feedbacks);

        return view('admin.admin_feedback', [
            'feedbacks' => $feedbacks,
            'totalFeedbacks' => $feedbacks->count(),
            'shownFeedbacks' => $feedbacks->where('is_shown', true)->count(),
            'hiddenFeedbacks' => $feedbacks->where('is_shown', false)->count(),
            'averageStars' => $feedbacks->count() > 0 ? round($feedbacks->avg('stars'), 1) : 0,
            'todayFeedbacks' => $feedbacks->filter(fn ($f) => $f->created_at->isToday())->count(),
            'aiInsights' => $aiInsights,
        ]);
    })->name('feedback');

    Route::post('/feedback/ai-insights/refresh', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $feedbacks = Feedback::with('images')->orderByDesc('created_at')->get();
        $aiService = app(\App\Services\FeedbackAiService::class);
        $aiInsights = $aiService->generateExecutiveInsights($feedbacks, forceFresh: true);

        return response()->json([
            'success' => true,
            'insights' => $aiInsights,
        ]);
    })->name('feedback.ai.refresh');

    Route::patch('/feedback/{feedback}/visibility', function (Request $request, Feedback $feedback) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'is_shown' => ['required', 'boolean'],
        ]);

        $feedback->update(['is_shown' => $validated['is_shown']]);

        ActivityLog::log(
            activityType: 'feedback_visibility',
            title: $validated['is_shown'] ? 'Feedback Shown' : 'Feedback Hidden',
            description: "Admin ".($validated['is_shown'] ? 'showed' : 'hid')." guest feedback from {$feedback->full_name}",
            actorName: $user['name'] ?? 'Admin User',
            actorRole: $user['role'] ?? 'admin',
            staffId: isset($user['id']) ? (string) $user['id'] : null,
            metadata: ['feedback_id' => $feedback->id, 'is_shown' => $validated['is_shown']]
        );

        return response()->json([
            'success' => true,
            'message' => $validated['is_shown'] ? 'Feedback is now visible on the website.' : 'Feedback is now hidden from the website.',
            'feedback' => $feedback->fresh(),
        ]);
    })->name('feedback.visibility');

    Route::delete('/feedback/{feedback}', function (Request $request, Feedback $feedback) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $guestName = $feedback->full_name;
        $feedbackId = $feedback->id;
        $feedback->delete();

        ActivityLog::log(
            activityType: 'feedback_deleted',
            title: 'Feedback Deleted',
            description: "Admin deleted guest feedback from {$guestName}",
            actorName: $user['name'] ?? 'Admin User',
            actorRole: $user['role'] ?? 'admin',
            staffId: isset($user['id']) ? (string) $user['id'] : null,
            metadata: ['feedback_id' => $feedbackId, 'guest_name' => $guestName]
        );

        return response()->json([
            'success' => true,
            'message' => 'Feedback deleted successfully.',
        ]);
    })->name('feedback.destroy');

    Route::post('/amenities', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'amenities_name' => ['required', 'string', 'max:255'],
            'daytime_price' => ['required', 'numeric'],
            'nighttime_price' => ['required', 'numeric'],
            'additional_per_head' => ['nullable', 'numeric'],
            'minimum_capacity' => ['nullable', 'numeric'],
            'maximum_capacity' => ['nullable', 'numeric'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'file', 'image', 'max:4096'],
            'sub_images' => ['nullable', 'array'],
            'sub_images.*' => ['file', 'image', 'max:4096'],
            'status' => ['nullable', 'in:enabled,disabled'],
            'sale_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_aircon' => ['nullable', 'boolean'],
            'free_entrance' => ['nullable', 'boolean'],
            'free_pool' => ['nullable', 'boolean'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('amenities_images', 'public');
        }

        $salePercentage = $data['sale_percentage'] ?? 0;
        $daytimePrice = $data['daytime_price'];
        $nighttimePrice = $data['nighttime_price'];

        // Calculate current prices based on sale percentage
        $currentDaytimePrice = $salePercentage > 0 ? $daytimePrice * (1 - $salePercentage / 100) : $daytimePrice;
        $currentNighttimePrice = $salePercentage > 0 ? $nighttimePrice * (1 - $salePercentage / 100) : $nighttimePrice;

        $amenity = Amenity::create([
            'id' => Str::uuid(),
            'amenities_name' => $data['amenities_name'],
            'daytime_price' => $currentDaytimePrice,
            'nighttime_price' => $currentNighttimePrice,
            'original_daytime_price' => $daytimePrice,
            'original_nighttime_price' => $nighttimePrice,
            'additional_per_head' => $data['additional_per_head'] ?? null,
            'minimum_capacity' => $data['minimum_capacity'] ?? null,
            'maximum_capacity' => $data['maximum_capacity'] ?? null,
            'description' => $data['description'] ?? null,
            'image' => $imagePath,
            'status' => ($data['status'] ?? 'enabled') === 'enabled',
            'sale_percentage' => $salePercentage,
        ]);

        \App\Models\AmenityBenefit::updateOrCreate(
            ['amenity_id' => $amenity->id],
            [
                'is_aircon' => $request->boolean('is_aircon'),
                'free_entrance' => $request->boolean('free_entrance'),
                'free_pool' => $request->boolean('free_pool'),
            ]
        );

        if ($request->hasFile('sub_images')) {
            foreach ($request->file('sub_images') as $idx => $subFile) {
                $subPath = $subFile->store('ameinities_sub_images', 'public');
                \App\Models\AmenityImage::create([
                    'amenity_id' => $amenity->id,
                    'image_path' => $subPath,
                    'sort_order' => $idx,
                ]);
            }
        }

        return redirect()->route('admin.amenities')->with('success', 'Amenity created successfully.');
    })->name('amenities.store');

    Route::put('/amenities/{amenity}', function (Request $request, Amenity $amenity) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'amenities_name' => ['required', 'string', 'max:255'],
            'daytime_price' => ['required', 'numeric'],
            'nighttime_price' => ['required', 'numeric'],
            'additional_per_head' => ['nullable', 'numeric'],
            'minimum_capacity' => ['nullable', 'numeric'],
            'maximum_capacity' => ['nullable', 'numeric'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'file', 'image', 'max:4096'],
            'existing_image' => ['nullable', 'string', 'max:255'],
            'sub_images' => ['nullable', 'array'],
            'sub_images.*' => ['file', 'image', 'max:4096'],
            'remove_sub_image_ids' => ['nullable', 'array'],
            'remove_sub_image_ids.*' => ['integer'],
            'status' => ['nullable', 'in:enabled,disabled'],
            'sale_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_aircon' => ['nullable', 'boolean'],
            'free_entrance' => ['nullable', 'boolean'],
            'free_pool' => ['nullable', 'boolean'],
        ]);

        $imagePath = $data['existing_image'] ?? $amenity->image;
        if ($request->hasFile('image')) {
            if ($amenity->image) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($amenity->image);
            }
            $imagePath = $request->file('image')->store('amenities_images', 'public');
        }

        $salePercentage = $data['sale_percentage'] ?? 0;
        $daytimePrice = $data['daytime_price'];
        $nighttimePrice = $data['nighttime_price'];

        // Calculate current prices based on sale percentage
        $currentDaytimePrice = $salePercentage > 0 ? $daytimePrice * (1 - $salePercentage / 100) : $daytimePrice;
        $currentNighttimePrice = $salePercentage > 0 ? $nighttimePrice * (1 - $salePercentage / 100) : $nighttimePrice;

        $amenity->update([
            'amenities_name' => $data['amenities_name'],
            'daytime_price' => $currentDaytimePrice,
            'nighttime_price' => $currentNighttimePrice,
            'original_daytime_price' => $daytimePrice,
            'original_nighttime_price' => $nighttimePrice,
            'additional_per_head' => $data['additional_per_head'] ?? null,
            'minimum_capacity' => $data['minimum_capacity'] ?? null,
            'maximum_capacity' => $data['maximum_capacity'] ?? null,
            'description' => $data['description'] ?? null,
            'image' => $imagePath,
            'status' => ($data['status'] ?? 'enabled') === 'enabled',
            'sale_percentage' => $salePercentage,
        ]);

        \App\Models\AmenityBenefit::updateOrCreate(
            ['amenity_id' => $amenity->id],
            [
                'is_aircon' => $request->boolean('is_aircon'),
                'free_entrance' => $request->boolean('free_entrance'),
                'free_pool' => $request->boolean('free_pool'),
            ]
        );

        $removeIds = array_filter(array_map('intval', $data['remove_sub_image_ids'] ?? []));
        if (! empty($removeIds)) {
            $toRemove = \App\Models\AmenityImage::where('amenity_id', $amenity->id)
                ->whereIn('id', $removeIds)
                ->get();
            foreach ($toRemove as $subImg) {
                if ($subImg->image_path) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($subImg->image_path);
                }
                $subImg->delete();
            }
        }

        if ($request->hasFile('sub_images')) {
            $nextSort = ((int) \App\Models\AmenityImage::where('amenity_id', $amenity->id)->max('sort_order')) + 1;
            foreach ($request->file('sub_images') as $subFile) {
                $subPath = $subFile->store('ameinities_sub_images', 'public');
                \App\Models\AmenityImage::create([
                    'amenity_id' => $amenity->id,
                    'image_path' => $subPath,
                    'sort_order' => $nextSort++,
                ]);
            }
        }

        return redirect()->route('admin.amenities')->with('success', 'Amenity updated successfully.');
    })->name('amenities.update');

    Route::delete('/amenities/{amenity}', function (Request $request, Amenity $amenity) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        if ($amenity->image) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($amenity->image);
        }

        foreach ($amenity->images as $subImg) {
            if ($subImg->image_path) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($subImg->image_path);
            }
        }

        $amenityName = $amenity->amenities_name;
        $amenity->delete();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Amenity \"{$amenityName}\" deleted successfully.",
            ]);
        }

        return redirect()->route('admin.amenities')->with('success', 'Amenity deleted successfully.');
    })->name('amenities.destroy');

    Route::get('/users', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        $staffAccounts = StaffAccount::orderBy('name')->get();

        return view('admin.admin_usermanagement', [
            'staffAccounts' => $staffAccounts,
            'totalStaff' => $staffAccounts->count(),
            'activeStaff' => $staffAccounts->where('ban_status', false)->count(),
            'bannedStaff' => $staffAccounts->where('ban_status', true)->count(),
        ]);
    })->name('users');

    Route::post('/users', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:staff_accounts,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'ban_status' => ['nullable', 'boolean'],
        ]);

        $staff = StaffAccount::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'ban_status' => (bool) ($data['ban_status'] ?? false),
        ]);

        $adminName = $user['name'] ?? 'Admin User';
        ActivityLog::log(
            activityType: 'staff_created',
            title: 'Staff Account Created',
            description: "Staff account '{$staff->name}' ({$staff->email}) was created by {$adminName}",
            actorName: $adminName,
            actorRole: 'admin',
            staffId: (string) $staff->id,
            metadata: ['staff_id' => $staff->id, 'staff_name' => $staff->name, 'staff_email' => $staff->email]
        );

        return redirect()->route('admin.users')->with('success', 'Staff account created successfully.');
    })->name('users.store');

    Route::put('/users/{staffAccount}', function (Request $request, StaffAccount $staffAccount) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:staff_accounts,email,' . $staffAccount->id],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'ban_status' => ['nullable', 'boolean'],
        ]);

        $update = [
            'name' => $data['name'],
            'email' => $data['email'],
            'ban_status' => (bool) ($data['ban_status'] ?? false),
        ];

        if (! empty($data['password'])) {
            $update['password'] = Hash::make($data['password']);
        }

        $staffAccount->update($update);

        $adminName = $user['name'] ?? 'Admin User';
        ActivityLog::log(
            activityType: 'staff_updated',
            title: 'Staff Account Updated',
            description: "Staff account '{$staffAccount->name}' was updated by {$adminName}",
            actorName: $adminName,
            actorRole: 'admin',
            staffId: (string) $staffAccount->id,
            metadata: ['staff_id' => $staffAccount->id, 'staff_name' => $staffAccount->name]
        );

        return redirect()->route('admin.users')->with('success', 'Staff account updated successfully.');
    })->name('users.update');

    Route::patch('/users/{staffAccount}/ban', function (Request $request, StaffAccount $staffAccount) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        $staffAccount->update([
            'ban_status' => ! $staffAccount->ban_status,
        ]);

        $adminName = $user['name'] ?? 'Admin User';
        $actionText = $staffAccount->ban_status ? 'banned' : 'unbanned';
        ActivityLog::log(
            activityType: $staffAccount->ban_status ? 'staff_banned' : 'staff_unbanned',
            title: 'Staff Account ' . ucfirst($actionText),
            description: "Staff account '{$staffAccount->name}' was {$actionText} by {$adminName}",
            actorName: $adminName,
            actorRole: 'admin',
            staffId: (string) $staffAccount->id,
            metadata: ['staff_id' => $staffAccount->id, 'staff_name' => $staffAccount->name, 'ban_status' => $staffAccount->ban_status]
        );

        return redirect()->route('admin.users')->with('success', $staffAccount->ban_status ? 'Staff account banned.' : 'Staff account unbanned.');
    })->name('users.toggle-ban');

    Route::delete('/users/{staffAccount}', function (Request $request, StaffAccount $staffAccount) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        $staffAccount->delete();

        return redirect()->route('admin.users')->with('success', 'Staff account deleted successfully.');
    })->name('users.destroy');

    Route::get('/announcements', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        // Fetch reservations with eager loading
        $reservations = Reservation::with([
            'reservationGuests.customer',
            'reservationAmenities.amenity',
        ])
        ->orderByDesc('id')
        ->get();

        $mappedReservations = $reservations->map(function ($r) {
            $primaryGuest = $r->reservationGuests->firstWhere('is_primary_guest', true);
            $primaryCustomer = $primaryGuest?->customer;

            $primaryName = $primaryCustomer
                ? trim(($primaryCustomer->first_name ?? '') . ' ' . ($primaryCustomer->middle_name ? $primaryCustomer->middle_name . ' ' : '') . ($primaryCustomer->last_name ?? ''))
                : ($r->booker_name ?: 'Guest #' . $r->id);

            $phone = $primaryCustomer?->phone ?: $r->phone;
            $email = $primaryCustomer?->email ?: $r->email;

            // Companions: all guests that are NOT primary
            $companionGuests = $r->reservationGuests->filter(fn ($g) => ! $g->is_primary_guest)->values();

            $companionList = $companionGuests->map(function ($g) {
                $cust = $g->customer;
                $name = $cust ? trim(($cust->first_name ?? '') . ' ' . ($cust->middle_name ? $cust->middle_name . ' ' : '') . ($cust->last_name ?? '')) : 'Companion';
                return [
                    'id' => $g->id,
                    'name' => $name ?: 'Companion',
                    'age' => $cust?->age,
                    'gender' => $cust?->gender ? ucfirst($cust->gender) : '—',
                    'is_foreigner' => (bool) ($cust?->is_foreigner ?? false),
                    'has_pool_access' => (bool) $g->has_pool_access,
                    'checked_out_at' => $g->checked_out_at ? \Illuminate\Support\Carbon::parse($g->checked_out_at)->format('M d, Y h:i A') : null,
                    'is_checked_out' => ! is_null($g->checked_out_at),
                ];
            });

            $companionCount = $companionList->count();
            if ($companionCount === 0 && (int) $r->number_of_guests > 1) {
                $companionCount = (int) $r->number_of_guests - 1;
            }

            // Check if reservation is active (status is 'Checked In' and not checked out)
            $isActive = ($r->status === 'Checked In' && is_null($r->check_out));

            $amenitiesSummary = $r->reservationAmenities->map(function ($ra) {
                $name = $ra->amenity?->amenities_name ?? 'Amenity';
                return ($ra->quantity > 1) ? "{$name} (x{$ra->quantity})" : $name;
            })->filter()->values()->all();

            return [
                'id' => $r->id,
                'booker_name' => $r->booker_name,
                'main_guest_name' => $primaryName,
                'phone' => $phone ?: '',
                'display_phone' => \App\Services\PhilSmsService::formatDisplayPhone($phone),
                'email' => $email ?: '',
                'companion_count' => $companionCount,
                'companions' => $companionList,
                'number_of_guests' => (int) ($r->number_of_guests ?: ($companionCount + 1)),
                'amenities' => $amenitiesSummary,
                'reservation_date' => $r->reservation_date ? \Illuminate\Support\Carbon::parse($r->reservation_date)->format('M d, Y') : '—',
                'reservation_date_iso' => $r->reservation_date ? \Illuminate\Support\Carbon::parse($r->reservation_date)->format('Y-m-d') : null,
                'check_in' => $r->check_in ? \Illuminate\Support\Carbon::parse($r->check_in)->format('M d, Y h:i A') : '—',
                'check_in_iso' => $r->check_in ? \Illuminate\Support\Carbon::parse($r->check_in)->format('Y-m-d') : null,
                'check_out' => $r->check_out ? \Illuminate\Support\Carbon::parse($r->check_out)->format('M d, Y h:i A') : null,
                'check_out_iso' => $r->check_out ? \Illuminate\Support\Carbon::parse($r->check_out)->format('Y-m-d') : null,
                'start_slot' => $r->start_slot ?? 'Daytime',
                'end_slot' => $r->end_slot ?? 'Daytime',
                'status' => $r->status,
                'is_active' => $isActive,
                'allow_sms' => (bool) ($r->canReceiveSms()),
                'allow_email' => (bool) ($r->canReceiveEmail()),
                'formatted_id' => $r->formatted_id,
            ];
        });

        $activeCount = $mappedReservations->where('is_active', true)->count();
        $activeOptedOutSmsCount = $mappedReservations->where('is_active', true)->where('allow_sms', false)->count();
        $eligibleActiveCount = $mappedReservations->where('is_active', true)->where('allow_sms', true)->count();
        $totalOptedOutSmsCount = $mappedReservations->where('allow_sms', false)->count();
        $totalCount = $mappedReservations->count();
        $checkedOutCount = $mappedReservations->where('status', 'Checked Out')->count();
        $confirmedCount = $mappedReservations->where('status', 'Confirmed')->count();
        $pendingCount = $mappedReservations->where('status', 'Pending')->count();

        // Active guests on site = sum of number_of_guests for active reservations
        $activeGuestsOnSite = $mappedReservations->where('is_active', true)->sum('number_of_guests');
        $activeCompanionsOnSite = $mappedReservations->where('is_active', true)->sum('companion_count');

        // Recent announcements
        $recentAnnouncements = \App\Models\Announcement::orderByDesc('created_at')->take(20)->get();
        $totalAnnouncementsCount = \App\Models\Announcement::count();
        $totalSmsSentCount = (int) \App\Models\Announcement::sum('recipient_count');

        return view('admin.admin_announcement', [
            'reservations' => $mappedReservations,
            'activeCount' => $activeCount,
            'activeOptedOutSmsCount' => $activeOptedOutSmsCount,
            'eligibleActiveCount' => $eligibleActiveCount,
            'totalOptedOutSmsCount' => $totalOptedOutSmsCount,
            'totalCount' => $totalCount,
            'checkedOutCount' => $checkedOutCount,
            'confirmedCount' => $confirmedCount,
            'pendingCount' => $pendingCount,
            'activeGuestsOnSite' => $activeGuestsOnSite,
            'activeCompanionsOnSite' => $activeCompanionsOnSite,
            'recentAnnouncements' => $recentAnnouncements,
            'totalAnnouncementsCount' => $totalAnnouncementsCount,
            'totalSmsSentCount' => $totalSmsSentCount,
        ]);
    })->name('announcements');

    Route::post('/announcements/send-sms', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'reservation_ids' => ['required', 'array', 'min:1'],
            'reservation_ids.*' => ['required', 'integer'],
            'message' => ['required', 'string', 'min:3', 'max:1000'],
            'category' => ['nullable', 'string', 'max:50'],
            'title' => ['nullable', 'string', 'max:100'],
            'deduplicate' => ['nullable', 'boolean'],
        ]);

        $reservationIds = $validated['reservation_ids'];
        $messageText = trim($validated['message']);
        $category = $validated['category'] ?? 'sms_broadcast';
        $title = !empty($validated['title']) ? trim($validated['title']) : 'SMS Announcement';
        $deduplicate = (bool) ($validated['deduplicate'] ?? true);

        $reservations = Reservation::with(['reservationGuests.customer'])
            ->whereIn('id', $reservationIds)
            ->get();

        if ($reservations->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No matching reservations found.',
            ], 404);
        }

        $philSms = app(\App\Services\PhilSmsService::class);
        $sentCount = 0;
        $failedCount = 0;
        $deliveryDetails = [];
        $recipientPhones = [];
        $seenPhones = [];

        foreach ($reservations as $reservation) {
            $primaryGuest = $reservation->reservationGuests->firstWhere('is_primary_guest', true);
            $phone = $primaryGuest?->customer?->phone ?: $reservation->phone;
            $guestName = $primaryGuest?->customer
                ? trim(($primaryGuest->customer->first_name ?? '') . ' ' . ($primaryGuest->customer->last_name ?? ''))
                : ($reservation->booker_name ?: "Guest #{$reservation->id}");

            if (method_exists($reservation, 'canReceiveSms') && ! $reservation->canReceiveSms()) {
                $deliveryDetails[] = [
                    'reservation_id' => $reservation->id,
                    'guest_name' => $guestName,
                    'phone' => $phone,
                    'status' => 'skipped',
                    'reason' => 'Guest opted out of SMS notifications (Privacy preference)',
                ];
                continue;
            }

            if (empty($phone)) {
                $failedCount++;
                $deliveryDetails[] = [
                    'reservation_id' => $reservation->id,
                    'guest_name' => $guestName,
                    'phone' => null,
                    'status' => 'failed',
                    'reason' => 'No phone number provided',
                ];
                continue;
            }

            // Skip duplicate phone numbers when deduplication is enabled (compare normalized 639XXXXXXXXX format)
            $normalizedPhone = \App\Services\PhilSmsService::formatRecipient((string) $phone);
            $dedupeKey = $normalizedPhone !== '' ? $normalizedPhone : trim((string) $phone);
            if ($deduplicate && in_array($dedupeKey, $seenPhones, true)) {
                $deliveryDetails[] = [
                    'reservation_id' => $reservation->id,
                    'guest_name' => $guestName,
                    'phone' => $phone,
                    'status' => 'skipped',
                    'reason' => 'Duplicate phone number — one SMS per number is enabled',
                ];
                continue;
            }

            $recipientPhones[] = $dedupeKey;
            if ($deduplicate) $seenPhones[] = $dedupeKey;

            try {
                $result = $philSms->sendSms($phone, $messageText);
                $isSuccess = (bool) ($result['success'] ?? false);
                $isTokenMissing = (($result['error'] ?? '') === 'MISSING_API_TOKEN');

                $statusStr = $isSuccess ? 'sent' : ($isTokenMissing ? 'simulated' : 'failed');

                if ($isSuccess || $isTokenMissing) {
                    $sentCount++;
                } else {
                    $failedCount++;
                }

                $deliveryDetails[] = [
                    'reservation_id' => $reservation->id,
                    'guest_name' => $guestName,
                    'phone' => $phone,
                    'status' => $statusStr,
                    'response' => $result['message'] ?? '',
                ];
            } catch (\Throwable $e) {
                $failedCount++;
                $deliveryDetails[] = [
                    'reservation_id' => $reservation->id,
                    'guest_name' => $guestName,
                    'phone' => $phone,
                    'status' => 'failed',
                    'reason' => $e->getMessage(),
                ];
            }
        }

        $overallStatus = ($failedCount === 0) ? 'sent' : (($sentCount > 0) ? 'partial' : 'failed');

        $announcement = \App\Models\Announcement::create([
            'title' => $title,
            'message' => $messageText,
            'category' => $category,
            'target_type' => 'selected_reservations',
            'recipient_count' => $sentCount,
            'target_reservation_ids' => $reservationIds,
            'recipient_phones' => array_values(array_unique($recipientPhones)),
            'delivery_status' => $overallStatus,
            'delivery_details' => $deliveryDetails,
            'created_by' => $user['name'] ?? 'Admin',
        ]);

        // Log to ActivityLog
        \App\Models\ActivityLog::log(
            activityType: 'sms_announcement',
            title: "Dispatched SMS Announcement: {$title}",
            description: "Sent SMS to {$sentCount} selected reservation(s). Message: " . \Illuminate\Support\Str::limit($messageText, 80),
            actorName: $user['name'] ?? 'Admin',
            actorRole: 'admin',
            metadata: [
                'announcement_id' => $announcement->id,
                'reservations_count' => count($reservationIds),
                'sent_count' => $sentCount,
                'failed_count' => $failedCount,
                'category' => $category,
            ]
        );

        $skippedOptOutCount = collect($deliveryDetails)->where('reason', 'Guest opted out of SMS notifications (Privacy preference)')->count();
        $messageSuffix = '';
        if ($failedCount > 0) {
            $messageSuffix .= " ({$failedCount} failed or skipped due to missing phone number)";
        }
        if ($skippedOptOutCount > 0) {
            $messageSuffix .= " ({$skippedOptOutCount} skipped per guest privacy preference)";
        }

        return response()->json([
            'success' => true,
            'message' => "SMS announcement dispatched to {$sentCount} recipient(s)." . $messageSuffix,
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'skipped_opt_out_count' => $skippedOptOutCount,
            'announcement' => $announcement,
        ]);
    })->name('announcements.send_sms');

    Route::delete('/announcements/{id}', function (Request $request, $id) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $announcement = \App\Models\Announcement::find($id);
        if ($announcement) {
            $announcement->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Announcement record deleted.',
        ]);
    })->name('announcements.destroy');

    Route::get('/reports', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        // Fetch all park amenities for column customizer & monitoring matrix
        $allAmenities = \App\Models\Amenity::orderBy('amenities_name', 'asc')->get();

        // Optimize by fetching needed fields for aggregations and daily guest occupancy matrix
        $reservations = Reservation::select('id', 'reservation_type', 'payment_status', 'amount_paid', 'status', 'number_of_guests', 'booker_name', 'reservation_date', 'end_date', 'start_slot', 'end_slot', 'total_days', 'check_in', 'check_out', 'created_at')
            ->with(['reservationAmenities.amenity', 'reservationGuests.customer'])
            ->orderByDesc('created_at')
            ->get();

        $totalReservations = $reservations->count();
        $checkedInGuests = ReservationGuest::query()
            ->whereNull('checked_out_at')
            ->whereHas('reservation', function ($query) {
                $query->where('status', 'Checked In');
            })
            ->count();

        $revenue = $reservations->sum('amount_paid');
        $pendingReservations = $reservations->where('status', 'Pending')->count();
        $cancelledReservations = $reservations->where('status', 'Cancelled')->count();

        $reservationTypeBreakdown = $reservations
            ->groupBy('reservation_type')
            ->map(fn ($items, $type) => [
                'type' => ucfirst(str_replace('_', ' ', $type)),
                'count' => $items->count(),
            ])
            ->values();

        $paymentStatusBreakdown = $reservations
            ->groupBy('payment_status')
            ->map(fn ($items, $status) => [
                'status' => $status,
                'count' => $items->count(),
            ])
            ->values();

        $amenityBreakdown = $reservations
            ->flatMap(fn ($reservation) => $reservation->reservationAmenities)
            ->groupBy(fn ($item) => $item->amenity?->amenities_name ?? 'Unknown')
            ->map(fn ($items) => [
                'name' => $items->first()->amenity?->amenities_name ?? 'Unknown',
                'count' => $items->count(),
                'revenue' => $items->sum(fn ($item) => (float) $item->price_at_booking * (int) $item->quantity),
            ])
            ->sortByDesc('count')
            ->values();

        $totalGuests = $reservations->sum('number_of_guests');

        $uniqueCustomers = $reservations
            ->flatMap(function ($reservation) {
                $guestNames = $reservation->reservationGuests
                    ->map(fn ($guest) => trim(($guest->customer?->first_name ?? '') . ' ' . ($guest->customer?->last_name ?? '')))
                    ->filter();

                return $guestNames->push($reservation->booker_name)->filter();
            })
            ->unique()
            ->filter()
            ->values();

        $customerCount = $uniqueCustomers->count();

        $mostBookedAmenity = $amenityBreakdown->first()['name'] ?? 'None';
        $mostBookedAmenityCount = $amenityBreakdown->first()['count'] ?? 0;

        $dailyBookingCounts = $reservations
            ->filter(fn ($reservation) => $reservation->reservation_date)
            ->groupBy(fn ($reservation) => $reservation->reservation_date)
            ->map->count()
            ->sortDesc();

        $peakBookedDay = $dailyBookingCounts->keys()->first() ?? null;
        $peakBookedDayCount = $dailyBookingCounts->first() ?? 0;

        $monthlyBookingCounts = $reservations
            ->filter(fn ($reservation) => $reservation->reservation_date)
            ->groupBy(fn ($reservation) => \Illuminate\Support\Carbon::parse($reservation->reservation_date)->format('F Y'))
            ->map->count()
            ->sortDesc();

        $peakBookedMonth = $monthlyBookingCounts->keys()->first() ?? null;
        $peakBookedMonthCount = $monthlyBookingCounts->first() ?? 0;

        // Collect all distinct amenity names for standard filter & matrix
        $amenityOptions = $allAmenities->pluck('amenities_name')->unique()->sort()->values();
        if ($amenityOptions->isEmpty()) {
            $amenityOptions = $amenityBreakdown->pluck('name')->unique()->sort()->values();
        }

        $statusOptions = $reservations
            ->pluck('status')
            ->unique()
            ->sort()
            ->values();

        $checkInDates = $reservations
            ->map(fn ($r) => $r->check_in ?? $r->reservation_date)
            ->filter()
            ->sort()
            ->values();

        $firstCheckInDate = $checkInDates->first() ? \Illuminate\Support\Carbon::parse($checkInDates->first())->timezone(config('app.timezone', 'Asia/Manila'))->toDateString() : now()->toDateString();
        $lastCheckInDate = $checkInDates->last() ? \Illuminate\Support\Carbon::parse($checkInDates->last())->timezone(config('app.timezone', 'Asia/Manila'))->toDateString() : now()->toDateString();

        // Compute amenity categories for quick grouping
        $amenityCategories = [
            'a_houses' => [
                'name' => 'A-Houses',
                'ids' => $allAmenities->filter(fn ($a) => stripos($a->amenities_name, 'A-House') !== false || stripos($a->amenities_name, 'A House') !== false)->pluck('id')->values()->all(),
                'count' => $allAmenities->filter(fn ($a) => stripos($a->amenities_name, 'A-House') !== false || stripos($a->amenities_name, 'A House') !== false)->count(),
            ],
            'cottages' => [
                'name' => 'Cottages',
                'ids' => $allAmenities->filter(fn ($a) => stripos($a->amenities_name, 'Cottage') !== false)->pluck('id')->values()->all(),
                'count' => $allAmenities->filter(fn ($a) => stripos($a->amenities_name, 'Cottage') !== false)->count(),
            ],
            'rooms_others' => [
                'name' => 'Rooms & Other Amenities',
                'ids' => $allAmenities->filter(fn ($a) => stripos($a->amenities_name, 'A-House') === false && stripos($a->amenities_name, 'A House') === false && stripos($a->amenities_name, 'Cottage') === false)->pluck('id')->values()->all(),
                'count' => $allAmenities->filter(fn ($a) => stripos($a->amenities_name, 'A-House') === false && stripos($a->amenities_name, 'A House') === false && stripos($a->amenities_name, 'Cottage') === false)->count(),
            ],
        ];

        // Prepare complete client-safe report dataset for standard view & monitoring matrix
        $reservationActivityLogs = \App\Models\ActivityLog::with('staff')
            ->whereIn('reservation_id', $reservations->pluck('id'))
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('reservation_id');

        $reportData = [
            'allAmenities' => $allAmenities->map(fn ($a) => [
                'id' => (string) $a->id,
                'name' => (string) $a->amenities_name,
                'category' => (stripos($a->amenities_name, 'A-House') !== false || stripos($a->amenities_name, 'A House') !== false) 
                    ? 'a_houses' 
                    : ((stripos($a->amenities_name, 'Cottage') !== false) ? 'cottages' : 'rooms_others'),
            ])->values()->all(),
            'rawRows' => $reservations->map(function ($r) use ($reservationActivityLogs) {
                $effectiveCheckIn = $r->check_in 
                    ? \Illuminate\Support\Carbon::parse($r->check_in)->timezone(config('app.timezone', 'Asia/Manila'))->format('Y-m-d')
                    : ($r->reservation_date ? \Illuminate\Support\Carbon::parse($r->reservation_date)->format('Y-m-d') : null);

                $slot = strtolower((string) ($r->start_slot ?? ''));
                if (str_contains($slot, 'day') || str_contains($slot, 'morning') || str_contains($slot, 'afternoon')) {
                    $session = 'daytime';
                } elseif (str_contains($slot, 'night') || str_contains($slot, 'overnight')) {
                    $session = 'overnight';
                } else {
                    $checkInTime = $r->check_in ? \Illuminate\Support\Carbon::parse($r->check_in)->timezone(config('app.timezone', 'Asia/Manila')) : null;
                    if ($checkInTime) {
                        $hour = (int) $checkInTime->format('G');
                        $session = ($hour >= 6 && $hour < 18) ? 'daytime' : 'overnight';
                    } else {
                        $session = 'daytime';
                    }
                }

                $totalDays = max(1, (int) ($r->total_days ?? 1));
                $effectiveEndDate = $r->end_date
                    ? \Illuminate\Support\Carbon::parse($r->end_date)->format('Y-m-d')
                    : ($effectiveCheckIn && $totalDays > 1
                        ? \Illuminate\Support\Carbon::parse($effectiveCheckIn)->addDays($totalDays - 1)->format('Y-m-d')
                        : $effectiveCheckIn);

                $logsForRes = $reservationActivityLogs->get($r->id, collect());
                $staffHandlers = $logsForRes
                    ->filter(function ($log) {
                        $role = strtolower((string) ($log->actor_role ?? ''));
                        if ($role === 'guest' || $role === 'customer' || $role === 'system') {
                            return false;
                        }
                        if (stripos((string) ($log->title ?? ''), 'Requested by Guest') !== false) {
                            return false;
                        }
                        return !empty($log->staff_id) || $role === 'staff' || $role === 'admin';
                    })
                    ->map(function ($log) {
                        $staffName = (string) ($log->staff?->name ?? $log->actor_name ?? ($log->metadata['staff_name'] ?? 'Staff'));
                        $dt = $log->created_at ? $log->created_at->timezone(config('app.timezone', 'Asia/Manila'))->format('M d, Y · h:i A') : '';
                        return [
                            'staff_name' => $staffName,
                            'title' => (string) ($log->title ?: ucfirst(str_replace('_', ' ', (string) ($log->action ?? $log->activity_type ?? 'Handled')))),
                            'description' => (string) ($log->description ?? ''),
                            'payment_amount' => (float) ($log->payment_amount ?? 0),
                            'timestamp' => $dt,
                        ];
                    })->values()->all();

                return [
                    'id' => (int) $r->id,
                    'customer_name' => (string) $r->booker_name,
                    'phone' => (string) ($r->phone ?? ''),
                    'email' => (string) ($r->email ?? ''),
                    'reservation_type' => (string) ($r->reservation_type ?? 'Online'),
                    'amenities' => (string) ($r->reservationAmenities->pluck('amenity.amenities_name')->filter()->join(', ') ?: 'None'),
                    'status' => (string) $r->status,
                    'payment_status' => (string) ($r->payment_status ?? 'Paid'),
                    'check_in' => $effectiveCheckIn,
                    'end_date' => $effectiveEndDate,
                    'total_days' => $totalDays,
                    'start_slot' => (string) ($r->start_slot ?: ($session === 'overnight' ? 'Nighttime' : 'Daytime')),
                    'end_slot' => (string) ($r->end_slot ?: ($r->start_slot ?: ($session === 'overnight' ? 'Nighttime' : 'Daytime'))),
                    'amount' => (float) $r->amount_paid,
                    'guests' => (int) $r->number_of_guests,
                    'session' => $session,
                    'staff_handlers' => $staffHandlers,
                ];
            })->values()->all(),
            'reservations' => $reservations->map(function ($r) {
                $tz = config('app.timezone', 'Asia/Manila');
                $totalDays = (int) ($r->total_days ?? 1);
                $effectiveCheckIn = $r->check_in 
                    ? \Illuminate\Support\Carbon::parse($r->check_in)->timezone($tz)->format('Y-m-d')
                    : ($r->reservation_date ? \Illuminate\Support\Carbon::parse($r->reservation_date)->format('Y-m-d') : null);

                // Base end date from reservation schedule
                $effectiveEndDate = $r->end_date
                    ? \Illuminate\Support\Carbon::parse($r->end_date)->format('Y-m-d')
                    : (($effectiveCheckIn && $totalDays > 1)
                        ? \Illuminate\Support\Carbon::parse($effectiveCheckIn)->addDays($totalDays - 1)->format('Y-m-d')
                        : $effectiveCheckIn);

                // If the guest has already checked out, cap occupancy at the actual stay nights/days:
                // - Same-day checkout never spills to the next day.
                // - Morning checkout (< 12:00 PM) after an overnight stay does not count the checkout morning as a new stay day.
                $checkOutCarbon = $r->check_out ? \Illuminate\Support\Carbon::parse($r->check_out)->timezone($tz) : null;
                $checkOutDateOnly = $checkOutCarbon?->format('Y-m-d');
                $checkOutHour = $checkOutCarbon ? (int) $checkOutCarbon->format('G') : null;

                if ($checkOutCarbon && $effectiveCheckIn) {
                    if ($checkOutDateOnly <= $effectiveCheckIn) {
                        $effectiveEndDate = $effectiveCheckIn;
                    } elseif ($checkOutHour < 12) {
                        $prevDay = $checkOutCarbon->copy()->subDay()->format('Y-m-d');
                        $effectiveEndDate = $prevDay >= $effectiveCheckIn ? $prevDay : $effectiveCheckIn;
                    } else {
                        $effectiveEndDate = $checkOutDateOnly;
                    }
                } elseif ($effectiveCheckIn && $effectiveEndDate && $effectiveEndDate > $effectiveCheckIn) {
                    // For active/un-checked-out reservations: if end_slot is Nighttime on end_date, that night is stayed;
                    // if start_slot is Nighttime and end_slot is Daytime on the very next day (1-night overnight), only count check-in night.
                    $sSlotRaw = strtolower((string) ($r->start_slot ?? ''));
                    $eSlotRaw = strtolower((string) ($r->end_slot ?? ''));
                    $diffDays = (int) \Illuminate\Support\Carbon::parse($effectiveCheckIn)->diffInDays(\Illuminate\Support\Carbon::parse($effectiveEndDate));
                    if ($diffDays === 1 && str_contains($sSlotRaw, 'night') && str_contains($eSlotRaw, 'day')) {
                        $effectiveEndDate = $effectiveCheckIn;
                    }
                }

                $effectiveTotalDays = ($effectiveCheckIn && $effectiveEndDate && $effectiveEndDate >= $effectiveCheckIn)
                    ? max(1, (int) \Illuminate\Support\Carbon::parse($effectiveCheckIn)->diffInDays(\Illuminate\Support\Carbon::parse($effectiveEndDate)) + 1)
                    : max(1, $totalDays);

                $slotText = strtolower(trim((string) ($r->start_slot ?? '') . ' ' . (string) ($r->end_slot ?? '')));
                $isOvernight = $effectiveTotalDays > 1
                    || str_contains($slotText, 'night')
                    || str_contains($slotText, 'overnight')
                    || str_contains($slotText, 'whole')
                    || str_contains($slotText, '24');
                if (!$isOvernight && $slotText === '' && $r->check_in) {
                    $checkInHour = (int) \Illuminate\Support\Carbon::parse($r->check_in)->timezone($tz)->format('G');
                    $isOvernight = ($checkInHour < 6 || $checkInHour >= 18);
                }

                $formatGuestEntry = function ($g) use ($tz) {
                    $name = trim(implode(' ', array_filter([
                        $g->customer?->first_name ?? '',
                        $g->customer?->middle_name ?? '',
                        $g->customer?->last_name ?? '',
                    ])));

                    return [
                        'id' => (int) $g->id,
                        'name' => $name !== '' ? $name : 'Guest',
                        'is_primary' => (bool) $g->is_primary_guest,
                        'gender' => $g->customer?->gender,
                        'age' => $g->customer?->age,
                        'is_foreigner' => (bool) ($g->customer?->is_foreigner ?? false),
                        'checked_out_at' => $g->checked_out_at
                            ? \Illuminate\Support\Carbon::parse($g->checked_out_at)->timezone($tz)->format('M d, Y · g:i A')
                            : null,
                    ];
                };

                $hasAssignedAmenities = $r->reservationGuests->contains(fn ($g) => !empty($g->amenity_id));

                return [
                    'id' => (int) $r->id,
                    'formatted_id' => $r->formatted_id ?? str_pad((string) $r->id, 3, '0', STR_PAD_LEFT),
                    'customer_name' => (string) $r->booker_name,
                    'status' => (string) $r->status,
                    'payment_status' => (string) ($r->payment_status ?? 'Paid'),
                    'reservation_type' => (string) $r->reservation_type,
                    'start_slot' => (string) ($r->start_slot ?? 'Daytime'),
                    'end_slot' => (string) ($r->end_slot ?? $r->start_slot ?? 'Daytime'),
                    'is_overnight' => $isOvernight,
                    'check_in' => $effectiveCheckIn,
                    'check_out' => $checkOutCarbon?->format('M d, Y · g:i A'),
                    'check_out_date' => $checkOutDateOnly,
                    'check_out_hour' => $checkOutHour,
                    'end_date' => $effectiveEndDate,
                    'total_days' => $effectiveTotalDays,
                    'guests' => (int) $r->number_of_guests,
                    'amount' => (float) $r->amount_paid,
                    'male_count' => (int) $r->reservationGuests->filter(fn ($g) => strtolower($g->customer?->gender ?? '') === 'male' && !($g->customer?->is_foreigner ?? false))->count(),
                    'female_count' => (int) $r->reservationGuests->filter(fn ($g) => strtolower($g->customer?->gender ?? '') === 'female' && !($g->customer?->is_foreigner ?? false))->count(),
                    'foreigner_count' => (int) $r->reservationGuests->filter(fn ($g) => (bool) ($g->customer?->is_foreigner ?? false))->count(),
                    'has_assigned_amenities' => $hasAssignedAmenities,
                    'all_guest_names' => $r->reservationGuests->map($formatGuestEntry)->values()->all(),
                    'amenities' => $r->reservationAmenities->map(fn ($ra) => [
                        'amenity_id' => (string) $ra->amenity_id,
                        'amenity_name' => (string) ($ra->amenity?->amenities_name ?? 'Unknown'),
                        'amenity_status' => (string) ($ra->status ?? 'Active'),
                        'start_date' => $effectiveCheckIn ?? ($ra->start_date ? \Illuminate\Support\Carbon::parse($ra->start_date)->format('Y-m-d') : ($r->reservation_date ? \Illuminate\Support\Carbon::parse($r->reservation_date)->format('Y-m-d') : null)),
                        'end_date' => $effectiveEndDate ?? ($ra->end_date ? \Illuminate\Support\Carbon::parse($ra->end_date)->format('Y-m-d') : ($r->end_date ? \Illuminate\Support\Carbon::parse($r->end_date)->format('Y-m-d') : null)),
                        'quantity' => (int) ($ra->quantity ?? 1),
                        'assigned_guests' => (int) $r->reservationGuests->filter(fn ($g) => !empty($g->amenity_id) && (string) $g->amenity_id === (string) $ra->amenity_id)->count(),
                        'guest_names' => $r->reservationGuests
                            ->filter(fn ($g) => !empty($g->amenity_id) && (string) $g->amenity_id === (string) $ra->amenity_id)
                            ->map($formatGuestEntry)
                            ->values()
                            ->all(),
                    ])->values()->all(),
                ];
            })->values()->all(),
        ];

        $parkSettings = \App\Models\ParkSetting::first();
        $daytimeHoursFormatted = '8:00 AM – 5:00 PM';
        $overnightHoursFormatted = '6:00 PM – 8:00 AM';
        $dayStart = $parkSettings->daytime_start ?? '08:00:00';
        $dayEnd = $parkSettings->daytime_end ?? '17:00:00';
        $nightStart = $parkSettings->nighttime_start ?? '18:00:00';
        $nightEnd = $parkSettings->nighttime_end ?? '08:00:00';

        if ($parkSettings) {
            if ($parkSettings->daytime_start && $parkSettings->daytime_end) {
                $daytimeHoursFormatted = \Illuminate\Support\Carbon::parse($parkSettings->daytime_start)->format('g:i A') . ' – ' . \Illuminate\Support\Carbon::parse($parkSettings->daytime_end)->format('g:i A');
            }
            if ($parkSettings->nighttime_start && $parkSettings->nighttime_end) {
                $overnightHoursFormatted = \Illuminate\Support\Carbon::parse($parkSettings->nighttime_start)->format('g:i A') . ' – ' . \Illuminate\Support\Carbon::parse($parkSettings->nighttime_end)->format('g:i A');
            }
        }

        // Fetch staff cash & remittance collection activity logs
        $staffLogs = \App\Models\ActivityLog::with(['staff', 'reservation'])
            ->where(function ($q) {
                $q->whereNotNull('staff_id')->orWhere('actor_role', 'staff');
            })
            ->where('payment_amount', '>', 0)
            ->orderByDesc('created_at')
            ->get();

        $reportData['staffCollections'] = $staffLogs->map(function ($log) use ($dayStart, $dayEnd, $nightStart, $nightEnd) {
            $logTime = $log->created_at ? $log->created_at->timezone(config('app.timezone', 'Asia/Manila')) : now();
            $time24 = $logTime->format('H:i:s');
            $dateIso = $logTime->format('Y-m-d');

            $isDay = ($time24 >= $dayStart && $time24 <= $dayEnd);
            $isNight = ($nightStart > $nightEnd)
                ? ($time24 >= $nightStart || $time24 <= $nightEnd)
                : ($time24 >= $nightStart && $time24 <= $nightEnd);

            $session = $isDay ? 'daytime' : ($isNight ? 'overnight' : 'daytime');

            return [
                'id' => (int) $log->id,
                'staff_id' => $log->staff_id,
                'staff_name' => (string) ($log->staff?->name ?? $log->actor_name ?? 'Staff User'),
                'payment_amount' => (float) $log->payment_amount,
                'date' => $dateIso,
                'time' => $logTime->format('h:i A'),
                'session' => $session,
                'action' => (string) ($log->action ?? $log->activity_type ?? 'payment'),
                'title' => (string) ($log->title ?: 'Payment Received'),
                'description' => (string) ($log->description ?: ''),
                'reservation_id' => $log->reservation_id,
                'booker_name' => (string) ($log->reservation?->booker_name ?? ''),
                'phone' => (string) ($log->reservation?->phone ?? ''),
                'reservation_type' => (string) ($log->reservation?->reservation_type ?? ''),
            ];
        })->values()->all();

        $thisMonthStart = now()->startOfMonth()->toDateString();
        $thisMonthEnd = now()->endOfMonth()->toDateString();
        $totalStaffCollections = (float) $staffLogs->sum('payment_amount');
        $thisMonthStaffCollections = (float) $staffLogs->filter(function ($log) use ($thisMonthStart, $thisMonthEnd) {
            $d = $log->created_at ? $log->created_at->timezone(config('app.timezone', 'Asia/Manila'))->toDateString() : '';
            return $d >= $thisMonthStart && $d <= $thisMonthEnd;
        })->sum('payment_amount');

        return view('admin.admin_reports', [
            'allAmenities' => $allAmenities,
            'amenityCategories' => $amenityCategories,
            'reportData' => $reportData,
            'reservations' => $reservations,
            'totalReservations' => $totalReservations,
            'checkedInGuests' => $checkedInGuests,
            'totalGuests' => $totalGuests,
            'customerCount' => $customerCount,
            'revenue' => $revenue,
            'pendingReservations' => $pendingReservations,
            'cancelledReservations' => $cancelledReservations,
            'reservationTypeBreakdown' => $reservationTypeBreakdown,
            'paymentStatusBreakdown' => $paymentStatusBreakdown,
            'amenityBreakdown' => $amenityBreakdown,
            'amenityOptions' => $amenityOptions,
            'statusOptions' => $statusOptions,
            'mostBookedAmenity' => $mostBookedAmenity,
            'mostBookedAmenityCount' => $mostBookedAmenityCount,
            'peakBookedDay' => $peakBookedDay,
            'peakBookedDayCount' => $peakBookedDayCount,
            'peakBookedMonth' => $peakBookedMonth,
            'peakBookedMonthCount' => $peakBookedMonthCount,
            'firstCheckInDate' => $firstCheckInDate,
            'lastCheckInDate' => $lastCheckInDate,
            'parkSettings' => $parkSettings,
            'daytimeHoursFormatted' => $daytimeHoursFormatted,
            'overnightHoursFormatted' => $overnightHoursFormatted,
            'totalStaffCollections' => $totalStaffCollections,
            'thisMonthStaffCollections' => $thisMonthStaffCollections,
        ]);
    })->name('reports');

    Route::post('/api/reports/ai-analyze', [\App\Http\Controllers\AdminReportAiController::class, 'analyze'])->name('reports.ai_analyze');

    // ── Payment Transactions ──────────────────────────────────────────────────
    Route::get('/payment', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        $paymentTypes = [
            'walkin_created', 'check_in', 'online_reservation_created',
            'companion_added', 'amenity_added', 'additional_charge_paid',
            'stay_extended', 'amenity_extended', 'check_out', 'amenity_checked_out',
            'reservation_refund_processed',
        ];

        $rawLogs = \App\Models\ActivityLog::with('reservation')
            ->whereIn('activity_type', $paymentTypes)
            ->orderByDesc('created_at')
            ->get();

        $parkSettings = \App\Models\ParkSetting::first();
        $dayStart   = $parkSettings->daytime_start ?? '08:00:00';
        $dayEnd     = $parkSettings->daytime_end   ?? '17:00:00';
        $nightStart = $parkSettings->nighttime_start ?? '18:00:00';
        $nightEnd   = $parkSettings->nighttime_end   ?? '08:00:00';

        $formatTimeStr = function ($val, $fallback) {
            if (!$val) return $fallback;
            try {
                $clean = strlen($val) === 5 ? $val . ':00' : $val;
                return \Carbon\Carbon::createFromFormat('H:i:s', $clean)->format('g:i A');
            } catch (\Exception $e) {
                return $val;
            }
        };

        $daytimeHoursFormatted   = $formatTimeStr($dayStart, '8:00 AM') . ' – ' . $formatTimeStr($dayEnd, '5:00 PM');
        $overnightHoursFormatted = $formatTimeStr($nightStart, '6:00 PM') . ' – ' . $formatTimeStr($nightEnd, '8:00 AM');

        $transactions = $rawLogs->map(function ($log) use ($dayStart, $dayEnd, $nightStart, $nightEnd) {
            $isOnline = ($log->actor_role === 'guest') || is_null($log->staff_id);
            $amount = (float) ($log->payment_amount ?? 0);
            if ($amount <= 0 && $log->activity_type === 'online_reservation_created') {
                $amount = (float) ($log->metadata['amount_paid'] ?? ($log->reservation->amount_paid ?? 0));
                if ($amount <= 0 && $log->reservation && (float) $log->reservation->total_amount > 0) {
                    $amount = round((float) $log->reservation->total_amount * 0.50, 2);
                }
            }

            $time24 = $log->created_at->format('H:i:s');
            $resSlot = strtolower($log->reservation->start_slot ?? '');
            $isDay = ($time24 >= $dayStart && $time24 <= $dayEnd);
            $isNight = ($nightStart > $nightEnd)
                ? ($time24 >= $nightStart || $time24 <= $nightEnd)
                : ($time24 >= $nightStart && $time24 <= $nightEnd);

            if ($isDay) {
                $session = 'daytime';
            } elseif ($isNight) {
                $session = 'overnight';
            } elseif (str_contains($resSlot, 'night')) {
                $session = 'overnight';
            } else {
                $session = 'daytime';
            }

            return [
                'id'              => $log->id,
                'date'            => $log->created_at->format('M d, Y'),
                'time'            => $log->created_at->format('h:i A'),
                'time_24'         => $time24,
                'session'         => $session,
                'datetime_iso'    => $log->created_at->format('Y-m-d'),
                'timestamp'       => $log->created_at->timestamp,
                'reservation_id'  => $log->reservation_id,
                'activity_type'   => $log->activity_type,
                'title'           => $log->title,
                'description'     => $log->description,
                'payment_amount'  => $amount,
                'actor_name'      => $log->actor_name,
                'actor_role'      => $log->actor_role,
                'staff_id'        => $log->staff_id,
                'is_online'       => $isOnline,
            ];
        });

        $totalCollected    = (float) $transactions->sum('payment_amount');
        $totalOnline       = (float) $transactions->where('is_online', true)->sum('payment_amount');
        $totalStaffHandled = $totalCollected - $totalOnline;
        $transactionCount  = $transactions->count();

        // All staff accounts — always show every staff in the filter dropdown
        $staffList = \App\Models\StaffAccount::orderBy('name')->pluck('name')->all();

        return view('admin.admin_payment', compact(
            'transactions', 'totalCollected', 'totalOnline', 'totalStaffHandled', 'transactionCount', 'staffList',
            'parkSettings', 'daytimeHoursFormatted', 'overnightHoursFormatted'
        ));
    })->name('payment');

    Route::get('/payment/pdf', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        $startDate = trim((string) $request->query('start_date', ''));
        $endDate   = trim((string) $request->query('end_date', ''));
        $session   = trim((string) $request->query('session', ''));
        $type      = trim((string) $request->query('type', ''));
        $staff     = trim((string) $request->query('staff', ''));
        $search    = trim((string) $request->query('search', ''));

        if ($startDate !== '' && $endDate !== '' && $startDate > $endDate) {
            $tmp = $startDate;
            $startDate = $endDate;
            $endDate = $tmp;
        }

        $paymentTypes = [
            'walkin_created', 'check_in', 'online_reservation_created',
            'companion_added', 'amenity_added', 'additional_charge_paid',
            'stay_extended', 'amenity_extended', 'check_out', 'amenity_checked_out',
            'reservation_refund_processed',
        ];

        $rawLogs = \App\Models\ActivityLog::with('reservation')
            ->whereIn('activity_type', $paymentTypes)
            ->orderByDesc('created_at')
            ->get();

        $parkSettings = \App\Models\ParkSetting::first();
        $dayStart   = $parkSettings->daytime_start ?? '08:00:00';
        $dayEnd     = $parkSettings->daytime_end   ?? '17:00:00';
        $nightStart = $parkSettings->nighttime_start ?? '18:00:00';
        $nightEnd   = $parkSettings->nighttime_end   ?? '08:00:00';

        $formatTimeStr = function ($val, $fallback) {
            if (!$val) return $fallback;
            try {
                $clean = strlen($val) === 5 ? $val . ':00' : $val;
                return \Carbon\Carbon::createFromFormat('H:i:s', $clean)->format('g:i A');
            } catch (\Exception $e) {
                return $val;
            }
        };

        $daytimeHoursFormatted   = $formatTimeStr($dayStart, '8:00 AM') . ' – ' . $formatTimeStr($dayEnd, '5:00 PM');
        $overnightHoursFormatted = $formatTimeStr($nightStart, '6:00 PM') . ' – ' . $formatTimeStr($nightEnd, '8:00 AM');

        $transactions = $rawLogs->map(function ($log) use ($dayStart, $dayEnd, $nightStart, $nightEnd) {
            $isOnline = ($log->actor_role === 'guest') || is_null($log->staff_id);
            $amount = (float) ($log->payment_amount ?? 0);
            if ($amount <= 0 && $log->activity_type === 'online_reservation_created') {
                $amount = (float) ($log->metadata['amount_paid'] ?? ($log->reservation->amount_paid ?? 0));
                if ($amount <= 0 && $log->reservation && (float) $log->reservation->total_amount > 0) {
                    $amount = round((float) $log->reservation->total_amount * 0.50, 2);
                }
            }

            $time24 = $log->created_at->format('H:i:s');
            $resSlot = strtolower($log->reservation->start_slot ?? '');
            $isDay = ($time24 >= $dayStart && $time24 <= $dayEnd);
            $isNight = ($nightStart > $nightEnd)
                ? ($time24 >= $nightStart || $time24 <= $nightEnd)
                : ($time24 >= $nightStart && $time24 <= $nightEnd);

            if ($isDay) {
                $session = 'daytime';
            } elseif ($isNight) {
                $session = 'overnight';
            } elseif (str_contains($resSlot, 'night')) {
                $session = 'overnight';
            } else {
                $session = 'daytime';
            }

            return [
                'id'              => $log->id,
                'date'            => $log->created_at->format('M d, Y'),
                'time'            => $log->created_at->format('h:i A'),
                'time_24'         => $time24,
                'session'         => $session,
                'datetime_iso'    => $log->created_at->format('Y-m-d'),
                'timestamp'       => $log->created_at->timestamp,
                'reservation_id'  => $log->reservation_id,
                'activity_type'   => $log->activity_type,
                'title'           => $log->title,
                'description'     => $log->description,
                'payment_amount'  => $amount,
                'actor_name'      => $log->actor_name,
                'actor_role'      => $log->actor_role,
                'staff_id'        => $log->staff_id,
                'is_online'       => $isOnline,
            ];
        });

        // 1. Date filter (exact single date or bounded range)
        if ($startDate !== '' && $endDate !== '') {
            $transactions = $transactions->filter(function ($tx) use ($startDate, $endDate) {
                return $tx['datetime_iso'] >= $startDate && $tx['datetime_iso'] <= $endDate;
            });
        } elseif ($startDate !== '') {
            $transactions = $transactions->filter(function ($tx) use ($startDate) {
                return $tx['datetime_iso'] === $startDate;
            });
        } elseif ($endDate !== '') {
            $transactions = $transactions->filter(function ($tx) use ($endDate) {
                return $tx['datetime_iso'] <= $endDate;
            });
        }

        // 2. Session filter
        if ($session !== '') {
            $transactions = $transactions->filter(function ($tx) use ($session) {
                return $tx['session'] === $session;
            });
        }

        // 3. Type filter
        if ($type !== '') {
            $transactions = $transactions->filter(function ($tx) use ($type) {
                return $tx['activity_type'] === $type;
            });
        }

        // 4. Staff filter
        if ($staff !== '') {
            $transactions = $transactions->filter(function ($tx) use ($staff) {
                if ($staff === '__online__') {
                    return $tx['is_online'];
                }
                return (! $tx['is_online']) && ($tx['actor_name'] === $staff);
            });
        }

        // 5. Search query filter
        if ($search !== '') {
            $q = mb_strtolower($search);
            $transactions = $transactions->filter(function ($tx) use ($q) {
                $searchTarget = mb_strtolower(
                    ($tx['title'] ?? '') . ' ' .
                    ($tx['actor_name'] ?? '') . ' ' .
                    ($tx['reservation_id'] ?? '') . ' ' .
                    ($tx['description'] ?? '')
                );
                return str_contains($searchTarget, $q);
            });
        }

        // Reset collection keys
        $transactions = $transactions->values();

        $totalCollected    = (float) $transactions->sum('payment_amount');
        $totalOnline       = (float) $transactions->where('is_online', true)->sum('payment_amount');
        $totalStaffHandled = $totalCollected - $totalOnline;
        $transactionCount  = $transactions->count();

        // Descriptive filter labels for header metadata
        $dateFilterLabel = 'All Dates';
        if ($startDate !== '' && $endDate !== '') {
            if ($startDate === $endDate) {
                try {
                    $dateFilterLabel = \Carbon\Carbon::parse($startDate)->format('M d, Y');
                } catch (\Throwable $e) {
                    $dateFilterLabel = $startDate;
                }
            } else {
                try {
                    $dateFilterLabel = \Carbon\Carbon::parse($startDate)->format('M d, Y') . ' — ' . \Carbon\Carbon::parse($endDate)->format('M d, Y');
                } catch (\Throwable $e) {
                    $dateFilterLabel = "{$startDate} — {$endDate}";
                }
            }
        } elseif ($startDate !== '') {
            try {
                $dateFilterLabel = \Carbon\Carbon::parse($startDate)->format('M d, Y');
            } catch (\Throwable $e) {
                $dateFilterLabel = $startDate;
            }
        } elseif ($endDate !== '') {
            try {
                $dateFilterLabel = 'Until ' . \Carbon\Carbon::parse($endDate)->format('M d, Y');
            } catch (\Throwable $e) {
                $dateFilterLabel = "Until {$endDate}";
            }
        }

        $sessionFilterLabel = 'All Sessions';
        if ($session === 'daytime') {
            $sessionFilterLabel = 'Daytime (' . $daytimeHoursFormatted . ')';
        } elseif ($session === 'overnight') {
            $sessionFilterLabel = 'Overnight (' . $overnightHoursFormatted . ')';
        }

        $typeLabelMap = [
            'walkin_created'              => 'Walk-In Check-In',
            'check_in'                    => 'Check-In Payment',
            'online_reservation_created'  => 'Online Downpayment',
            'companion_added'             => 'Companion Added',
            'amenity_added'               => 'Amenity Added',
            'additional_charge_paid'      => 'Damage / Extra Charge',
            'stay_extended'               => 'Stay Extension',
            'amenity_extended'            => 'Amenity Extension',
            'check_out'                   => 'Check-Out',
            'amenity_checked_out'         => 'Amenity Check-Out',
        ];
        $typeFilterLabel = $type !== '' ? ($typeLabelMap[$type] ?? ucfirst($type)) : 'All Types';

        $staffFilterLabel = 'All Staff / Online';
        if ($staff === '__online__') {
            $staffFilterLabel = 'Online / Guest';
        } elseif ($staff !== '') {
            $staffFilterLabel = $staff;
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.payment-transactions', [
            'transactions'        => $transactions,
            'totalCollected'     => $totalCollected,
            'totalOnline'        => $totalOnline,
            'totalStaffHandled'  => $totalStaffHandled,
            'transactionCount'   => $transactionCount,
            'dateFilterLabel'    => $dateFilterLabel,
            'sessionFilterLabel' => $sessionFilterLabel,
            'typeFilterLabel'    => $typeFilterLabel,
            'staffFilterLabel'   => $staffFilterLabel,
            'searchQuery'        => $search,
            'generatedAt'        => now()->format('M d, Y h:i A'),
            'generatedBy'        => $user['name'] ?? 'Admin',
        ])->setPaper('a4', 'landscape');

        $fileName = 'Payment_Transactions_' . now()->format('Y-m-d_His') . '.pdf';
        return $pdf->stream($fileName);
    })->name('payment.pdf');

    Route::get('/settings', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }
        $parkSettings = \App\Models\ParkSetting::first();
        $parkRules = \App\Models\ParkRule::orderBy('id', 'asc')->get();
        $parkEvents = \App\Models\ParkEvent::orderBy('date', 'asc')->get();
        $parkActivities = \App\Models\ParkActivity::orderBy('id', 'asc')->get();
        $galleryDir = public_path('storage/gallery_images');
        $galleryImages = [];
        if (is_dir($galleryDir)) {
            $files = scandir($galleryDir);
            natsort($files);
            foreach ($files as $file) {
                if (in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif', 'jfif', 'avif'])) {
                    $fullPath = $galleryDir . DIRECTORY_SEPARATOR . $file;
                    $sizeBytes = @filesize($fullPath) ?: 0;
                    $mtime = @filemtime($fullPath) ?: time();
                    $galleryImages[] = [
                        'filename' => $file,
                        'url' => asset('storage/gallery_images/' . $file) . '?v=' . $mtime,
                        'size_kb' => round($sizeBytes / 1024, 1),
                        'modified' => date('M d, Y g:i A', $mtime),
                    ];
                }
            }
        }
        return view('admin.admin_settings', [
            'parkSettings' => $parkSettings,
            'parkRules' => $parkRules,
            'parkEvents' => $parkEvents,
            'parkActivities' => $parkActivities,
            'galleryImages' => $galleryImages,
        ]);
    })->name('settings');

    Route::post('/settings/park/update', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'contact_number' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'park_status' => 'required|in:open,closed',
            'close_description' => 'nullable|string|max:1000',
            'daytime_start' => 'required',
            'daytime_end' => 'required',
            'nighttime_start' => 'required',
            'nighttime_end' => 'required',
            'daytime_adult_entrance_fee' => 'required|numeric|min:0',
            'daytime_child_entrance_fee' => 'required|numeric|min:0',
            'nighttime_adult_entrance_fee' => 'required|numeric|min:0',
            'nighttime_child_entrance_fee' => 'required|numeric|min:0',
            'day_pool_fee' => 'required|numeric|min:0',
            'night_pool_fee' => 'required|numeric|min:0',
            'facebook_link' => 'nullable|url|max:255',
            'brenda_available' => 'nullable',
        ]);

        $validated['brenda_available'] = $request->boolean('brenda_available', true);

        if ($validated['park_status'] === 'open') {
            $validated['close_description'] = null;
        }

        $parkSettings = \App\Models\ParkSetting::first();
        if (!$parkSettings) {
            $parkSettings = new \App\Models\ParkSetting();
        }

        $previousStatus = $parkSettings->park_status ?? 'open';
        $previousDesc = $parkSettings->close_description ?? null;
        $previousBrenda = (bool) ($parkSettings->brenda_available ?? true);
        $previousHours = [
            'daytime_start' => (string) ($parkSettings->daytime_start ?? '08:01'),
            'daytime_end' => (string) ($parkSettings->daytime_end ?? '18:00'),
            'nighttime_start' => (string) ($parkSettings->nighttime_start ?? '18:01'),
            'nighttime_end' => (string) ($parkSettings->nighttime_end ?? '08:00'),
        ];
        $previousFees = [
            'daytime_adult_entrance_fee' => (float) ($parkSettings->daytime_adult_entrance_fee ?? 0),
            'daytime_child_entrance_fee' => (float) ($parkSettings->daytime_child_entrance_fee ?? 0),
            'day_pool_fee' => (float) ($parkSettings->day_pool_fee ?? 0),
            'nighttime_adult_entrance_fee' => (float) ($parkSettings->nighttime_adult_entrance_fee ?? 0),
            'nighttime_child_entrance_fee' => (float) ($parkSettings->nighttime_child_entrance_fee ?? 0),
            'night_pool_fee' => (float) ($parkSettings->night_pool_fee ?? 0),
        ];
        $previousContact = [
            'contact_number' => (string) ($parkSettings->contact_number ?? ''),
            'email' => (string) ($parkSettings->email ?? ''),
            'facebook_link' => (string) ($parkSettings->facebook_link ?? ''),
        ];

        $parkSettings->fill($validated);
        $parkSettings->save();

        // Activity Log for Park Status Change
        if ($previousStatus !== $validated['park_status'] || ($validated['park_status'] === 'closed' && $previousDesc !== $validated['close_description'])) {
            $statusLabel = $validated['park_status'] === 'open' ? 'Open' : 'Closed';
            $descText = $validated['park_status'] === 'closed' && !empty($validated['close_description']) 
                ? "Admin set park status to Closed: {$validated['close_description']}"
                : "Admin set park status to {$statusLabel}";

            \App\Models\ActivityLog::log(
                activityType: 'park_status_updated',
                title: "Park Status: {$statusLabel}",
                description: $descText,
                reservationId: null,
                actorName: $user['name'] ?? 'Admin User',
                actorRole: $user['role'] ?? 'admin',
            );
        }

        // Activity Log for Brenda Availability Change
        if ($previousBrenda !== (bool) $validated['brenda_available']) {
            $brendaLabel = $validated['brenda_available'] ? 'In the Park' : 'Not Available';
            \App\Models\ActivityLog::log(
                activityType: 'brenda_status_updated',
                title: "Brenda: {$brendaLabel}",
                description: "Admin updated Brenda's park availability to: {$brendaLabel}",
                reservationId: null,
                actorName: $user['name'] ?? 'Admin User',
                actorRole: $user['role'] ?? 'admin',
            );
        }

        // Activity Log for Operating Hours Change
        $hourLabels = [
            'daytime_start' => 'Daytime Start',
            'daytime_end' => 'Daytime End',
            'nighttime_start' => 'Nighttime Start',
            'nighttime_end' => 'Nighttime End',
        ];
        $hourChanges = [];
        foreach ($hourLabels as $key => $label) {
            $oldT = substr((string) ($previousHours[$key] ?? ''), 0, 5);
            $newT = substr((string) ($validated[$key] ?? ''), 0, 5);
            if ($oldT !== $newT) {
                $oldFmt = $oldT ? \Illuminate\Support\Carbon::parse($oldT)->format('g:i A') : '—';
                $newFmt = $newT ? \Illuminate\Support\Carbon::parse($newT)->format('g:i A') : '—';
                $hourChanges[] = "{$label}: {$oldFmt} → {$newFmt}";
            }
        }
        if (!empty($hourChanges)) {
            \App\Models\ActivityLog::log(
                activityType: 'park_hours_updated',
                title: 'Park Operating Hours Updated',
                description: 'Admin updated operating hours: ' . implode(', ', $hourChanges),
                reservationId: null,
                actorName: $user['name'] ?? 'Admin User',
                actorRole: $user['role'] ?? 'admin',
            );
        }

        // Activity Log for Entrance & Pool Fees Change
        $feeLabels = [
            'daytime_adult_entrance_fee' => 'Day Adult Entrance',
            'daytime_child_entrance_fee' => 'Day Child Entrance',
            'day_pool_fee' => 'Day Pool Fee',
            'nighttime_adult_entrance_fee' => 'Night Adult Entrance',
            'nighttime_child_entrance_fee' => 'Night Child Entrance',
            'night_pool_fee' => 'Night Pool Fee',
        ];
        $feeChanges = [];
        foreach ($feeLabels as $key => $label) {
            $oldVal = (float) ($previousFees[$key] ?? 0);
            $newVal = (float) ($validated[$key] ?? 0);
            if (abs($oldVal - $newVal) > 0.001) {
                $feeChanges[] = "{$label}: ₱" . number_format($oldVal, 2) . ' → ₱' . number_format($newVal, 2);
            }
        }
        if (!empty($feeChanges)) {
            \App\Models\ActivityLog::log(
                activityType: 'park_fees_updated',
                title: 'Park Entrance & Pool Fees Updated',
                description: 'Admin updated fees: ' . implode(', ', $feeChanges),
                reservationId: null,
                actorName: $user['name'] ?? 'Admin User',
                actorRole: $user['role'] ?? 'admin',
            );
        }

        // Activity Log for Contact & Links Change
        $contactLabels = [
            'contact_number' => 'Contact Number',
            'email' => 'Park Email',
            'facebook_link' => 'Facebook Link',
        ];
        $contactChanges = [];
        foreach ($contactLabels as $key => $label) {
            $oldVal = trim((string) ($previousContact[$key] ?? ''));
            $newVal = trim((string) ($validated[$key] ?? ''));
            if ($oldVal !== $newVal) {
                $contactChanges[] = "{$label}: " . ($oldVal ?: '—') . ' → ' . ($newVal ?: '—');
            }
        }
        if (!empty($contactChanges)) {
            \App\Models\ActivityLog::log(
                activityType: 'park_contact_updated',
                title: 'Park Contact Info Updated',
                description: 'Admin updated contact info: ' . implode(', ', $contactChanges),
                reservationId: null,
                actorName: $user['name'] ?? 'Admin User',
                actorRole: $user['role'] ?? 'admin',
            );
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Park settings updated successfully.',
                'park_status' => $parkSettings->park_status,
                'close_description' => $parkSettings->close_description,
                'brenda_available' => (bool) $parkSettings->brenda_available,
            ]);
        }

        return redirect()->route('admin.settings')->with('success', 'Park settings updated successfully.');
    })->name('settings.park.update');

    // Park Activities Management Routes
    Route::post('/settings/activities', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'activity' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpeg,png,jpg,webp,avif', 'max:5120'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('activity_images', 'public');
        }

        $activity = \App\Models\ParkActivity::create($validated);

        return redirect()->route('admin.settings', ['section' => 'park-activities'])->with('success', "Activity '{$activity->activity}' created successfully.");
    })->name('settings.activities.store');

    Route::put('/settings/activities/{parkActivity}', function (Request $request, \App\Models\ParkActivity $parkActivity) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'activity' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpeg,png,jpg,webp,avif', 'max:5120'],
        ]);

        if ($request->hasFile('image')) {
            if ($parkActivity->image && ! str_starts_with($parkActivity->image, 'images/')) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($parkActivity->image);
            }
            $validated['image'] = $request->file('image')->store('activity_images', 'public');
        } else {
            unset($validated['image']);
        }

        $parkActivity->update($validated);

        return redirect()->route('admin.settings', ['section' => 'park-activities'])->with('success', "Activity '{$parkActivity->activity}' updated successfully.");
    })->name('settings.activities.update');

    // Gallery Settings Management Routes (public/storage/gallery_images)
    Route::post('/settings/gallery', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }
        $request->validate([
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['required', 'file', 'image', 'mimes:jpeg,png,jpg,webp,gif,avif', 'max:15360'],
        ]);
        $galleryDir = public_path('storage/gallery_images');
        if (! is_dir($galleryDir)) {
            mkdir($galleryDir, 0755, true);
        }
        $usedNums = [];
        foreach (scandir($galleryDir) as $f) {
            if (preg_match('/^image_(\d+)\./i', $f, $m)) {
                $usedNums[(int) $m[1]] = true;
            }
        }
        $uploadedCount = 0;
        foreach ($request->file('images', []) as $file) {
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
            if ($ext === 'jpeg') $ext = 'jpg';
            $nextNum = 1;
            while (isset($usedNums[$nextNum]) || !empty(glob($galleryDir . DIRECTORY_SEPARATOR . "image_{$nextNum}.*"))) {
                $nextNum++;
            }
            $usedNums[$nextNum] = true;
            $targetName = "image_{$nextNum}.{$ext}";
            $file->move($galleryDir, $targetName);
            $uploadedCount++;
        }
        return redirect()->route('admin.settings', ['section' => 'gallery-settings'])
            ->with('success', $uploadedCount === 1 ? 'Gallery photo added successfully.' : "{$uploadedCount} gallery photos added successfully.");
    })->name('settings.gallery.store');

    Route::put('/settings/gallery', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }
        $validated = $request->validate([
            'current_filename' => ['required', 'string', 'max:255'],
            'new_name' => ['nullable', 'string', 'max:120'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:8192'],
        ]);
        $galleryDir = public_path('storage/gallery_images');
        $currentName = basename($validated['current_filename']);
        $currentPath = $galleryDir . DIRECTORY_SEPARATOR . $currentName;
        if (! is_file($currentPath)) {
            return redirect()->route('admin.settings', ['section' => 'gallery-settings'])
                ->with('error', 'Gallery image not found.');
        }
        $currentExt = strtolower(pathinfo($currentName, PATHINFO_EXTENSION) ?: 'jpg');
        $currentBase = pathinfo($currentName, PATHINFO_FILENAME);
        $desiredBase = trim((string) ($validated['new_name'] ?? ''));
        if ($desiredBase !== '') {
            $desiredBase = pathinfo($desiredBase, PATHINFO_FILENAME);
            $desiredBase = preg_replace('/[^A-Za-z0-9._-]+/', '_', $desiredBase);
            $desiredBase = trim($desiredBase, '. _-');
        }
        if ($desiredBase === '') {
            $desiredBase = $currentBase;
        }
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $newExt = strtolower($file->getClientOriginalExtension() ?: $currentExt);
            if ($newExt === 'jpeg') $newExt = 'jpg';
            $targetName = "{$desiredBase}.{$newExt}";
            $targetPath = $galleryDir . DIRECTORY_SEPARATOR . $targetName;
            if ($targetName !== $currentName && file_exists($targetPath)) {
                $targetName = $desiredBase . '_' . time() . '.' . $newExt;
                $targetPath = $galleryDir . DIRECTORY_SEPARATOR . $targetName;
            }
            @unlink($currentPath);
            $file->move($galleryDir, $targetName);
        } elseif ($desiredBase !== $currentBase) {
            $targetName = "{$desiredBase}.{$currentExt}";
            $targetPath = $galleryDir . DIRECTORY_SEPARATOR . $targetName;
            if (file_exists($targetPath)) {
                return redirect()->route('admin.settings', ['section' => 'gallery-settings'])
                    ->with('error', "A gallery image named '{$targetName}' already exists.");
            }
            @rename($currentPath, $targetPath);
        }
        return redirect()->route('admin.settings', ['section' => 'gallery-settings'])
            ->with('success', 'Gallery image updated successfully.');
    })->name('settings.gallery.update');

    Route::delete('/settings/gallery', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return redirect()->route('login');
        }
        $validated = $request->validate([
            'filename' => ['required', 'string', 'max:255'],
        ]);
        $galleryDir = public_path('storage/gallery_images');
        $targetName = basename($validated['filename']);
        $targetPath = $galleryDir . DIRECTORY_SEPARATOR . $targetName;
        if (is_file($targetPath)) {
            @unlink($targetPath);
        }
        return redirect()->route('admin.settings', ['section' => 'gallery-settings'])
            ->with('success', "Gallery image '{$targetName}' deleted successfully.");
    })->name('settings.gallery.destroy');

    // Park Rules CRUD Routes
    Route::post('/settings/rules', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (!$user || $user['role'] !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'rule_name' => ['required', 'string', 'max:255'],
            'rule_descriptions' => ['required', 'string', 'max:2000'],
        ]);

        $rule = \App\Models\ParkRule::create($validated);

        \App\Models\ActivityLog::log(
            activityType: 'rule_created',
            title: 'Park Rule Created',
            description: "Admin created park rule: {$rule->rule_name}",
            reservationId: null,
            actorName: $user['name'] ?? 'Admin User',
            actorRole: $user['role'] ?? 'admin',
            staffId: isset($user['id']) ? (string) $user['id'] : null,
            metadata: ['rule_id' => $rule->id, 'rule_name' => $rule->rule_name]
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Park rule created successfully.',
                'rule' => $rule,
            ]);
        }

        return redirect()->route('admin.settings')->with('success', 'Park rule created successfully.');
    })->name('settings.rules.store');

    Route::put('/settings/rules/{parkRule}', function (Request $request, \App\Models\ParkRule $parkRule) {
        $user = $request->session()->get('auth_user');
        if (!$user || $user['role'] !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'rule_name' => ['required', 'string', 'max:255'],
            'rule_descriptions' => ['required', 'string', 'max:2000'],
        ]);

        $parkRule->update($validated);

        \App\Models\ActivityLog::log(
            activityType: 'rule_updated',
            title: 'Park Rule Updated',
            description: "Admin updated park rule: {$parkRule->rule_name}",
            reservationId: null,
            actorName: $user['name'] ?? 'Admin User',
            actorRole: $user['role'] ?? 'admin',
            staffId: isset($user['id']) ? (string) $user['id'] : null,
            metadata: ['rule_id' => $parkRule->id, 'rule_name' => $parkRule->rule_name]
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Park rule updated successfully.',
                'rule' => $parkRule,
            ]);
        }

        return redirect()->route('admin.settings')->with('success', 'Park rule updated successfully.');
    })->name('settings.rules.update');

    Route::delete('/settings/rules/{parkRule}', function (Request $request, \App\Models\ParkRule $parkRule) {
        $user = $request->session()->get('auth_user');
        if (!$user || $user['role'] !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $ruleName = $parkRule->rule_name;
        $ruleId = $parkRule->id;
        $parkRule->delete();

        \App\Models\ActivityLog::log(
            activityType: 'rule_deleted',
            title: 'Park Rule Deleted',
            description: "Admin deleted park rule: {$ruleName}",
            reservationId: null,
            actorName: $user['name'] ?? 'Admin User',
            actorRole: $user['role'] ?? 'admin',
            staffId: isset($user['id']) ? (string) $user['id'] : null,
            metadata: ['rule_id' => $ruleId, 'rule_name' => $ruleName]
        );

        return response()->json([
            'success' => true,
            'message' => 'Park rule deleted successfully.',
        ]);
    })->name('settings.rules.delete');

    // Park Events Management Routes
    Route::post('/settings/events', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (!$user || $user['role'] !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'date' => 'required|date',
            'day' => 'nullable|string|max:50',
            'time' => 'nullable|string|max:100',
            'event' => 'required|string|max:2000',
            'is_active' => 'nullable|boolean',
        ]);

        if (empty($validated['day'])) {
            $validated['day'] = \Carbon\Carbon::parse($validated['date'])->format('l');
        }

        $event = \App\Models\ParkEvent::create($validated);

        \App\Models\ActivityLog::log(
            activityType: 'event_created',
            title: 'Park Event Created',
            description: "Admin created new event: '{$event->title}' scheduled on {$event->date->format('M d, Y')} ({$event->day})",
            reservationId: null,
            actorName: $user['name'] ?? 'Admin User',
            actorRole: $user['role'] ?? 'admin',
            staffId: isset($user['id']) ? (string) $user['id'] : null,
            metadata: ['event_id' => $event->id, 'title' => $event->title, 'date' => $event->date->toDateString(), 'day' => $event->day]
        );

        return response()->json([
            'success' => true,
            'message' => 'Park event created successfully.',
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'date' => $event->date->format('Y-m-d'),
                'day' => $event->day,
                'time' => $event->time,
                'event' => $event->event,
                'is_active' => $event->is_active,
                'updated_at' => $event->updated_at->diffForHumans(),
            ],
        ]);
    })->name('settings.events.store');

    Route::put('/settings/events/{parkEvent}', function (Request $request, \App\Models\ParkEvent $parkEvent) {
        $user = $request->session()->get('auth_user');
        if (!$user || $user['role'] !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'date' => 'required|date',
            'day' => 'nullable|string|max:50',
            'time' => 'nullable|string|max:100',
            'event' => 'required|string|max:2000',
            'is_active' => 'nullable|boolean',
        ]);

        if (empty($validated['day'])) {
            $validated['day'] = \Carbon\Carbon::parse($validated['date'])->format('l');
        }

        $parkEvent->update($validated);

        \App\Models\ActivityLog::log(
            activityType: 'event_updated',
            title: 'Park Event Updated',
            description: "Admin updated event: '{$parkEvent->title}' scheduled on {$parkEvent->date->format('M d, Y')} ({$parkEvent->day})",
            reservationId: null,
            actorName: $user['name'] ?? 'Admin User',
            actorRole: $user['role'] ?? 'admin',
            staffId: isset($user['id']) ? (string) $user['id'] : null,
            metadata: ['event_id' => $parkEvent->id, 'title' => $parkEvent->title, 'date' => $parkEvent->date->toDateString(), 'day' => $parkEvent->day]
        );

        return response()->json([
            'success' => true,
            'message' => 'Park event updated successfully.',
            'event' => [
                'id' => $parkEvent->id,
                'title' => $parkEvent->title,
                'date' => $parkEvent->date->format('Y-m-d'),
                'day' => $parkEvent->day,
                'time' => $parkEvent->time,
                'event' => $parkEvent->event,
                'is_active' => $parkEvent->is_active,
                'updated_at' => $parkEvent->updated_at->diffForHumans(),
            ],
        ]);
    })->name('settings.events.update');

    Route::delete('/settings/events/{parkEvent}', function (Request $request, \App\Models\ParkEvent $parkEvent) {
        $user = $request->session()->get('auth_user');
        if (!$user || $user['role'] !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $title = $parkEvent->title;
        $id = $parkEvent->id;
        $dateStr = $parkEvent->date ? $parkEvent->date->format('M d, Y') : 'N/A';
        $parkEvent->delete();

        \App\Models\ActivityLog::log(
            activityType: 'event_deleted',
            title: 'Park Event Deleted',
            description: "Admin deleted event: '{$title}' ({$dateStr})",
            reservationId: null,
            actorName: $user['name'] ?? 'Admin User',
            actorRole: $user['role'] ?? 'admin',
            staffId: isset($user['id']) ? (string) $user['id'] : null,
            metadata: ['event_id' => $id, 'title' => $title]
        );

        return response()->json([
            'success' => true,
            'message' => 'Park event deleted successfully.',
        ]);
    })->name('settings.events.delete');

    Route::post('/send-password-otp', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8'],
        ]);

        $admin = \App\Models\AdminAccount::find($user['id']);

        // Verify current password
        if (!Hash::check($data['current_password'], $admin->password)) {
            return response()->json([
                'errors' => [
                    'current_password' => ['Current password is incorrect'],
                ],
            ], 422);
        }

        // Generate and store OTP
        $otp = random_int(100000, 999999);
        $admin->update(['password_otp' => $otp]);

        // Send OTP email
        try {
            Mail::to($admin->email)->send(new \App\Mail\AdminSettingsOtpMail($otp, $admin->name));
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'Failed to send OTP email'], 500);
        }

        return response()->json(['message' => 'OTP sent to recovery email']);
    })->name('send-password-otp')->withoutMiddleware([VerifyCsrfToken::class]);

    Route::post('/verify-password-otp', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'otp_code' => ['required', 'string', 'size:6'],
            'new_password' => ['required', 'string', 'min:8'],
        ]);

        $admin = \App\Models\AdminAccount::find($user['id']);

        // Verify OTP
        if ($admin->password_otp !== $data['otp_code']) {
            return response()->json(['message' => 'Invalid OTP code'], 422);
        }

        // Update password and clear OTP
        $admin->update([
            'password' => Hash::make($data['new_password']),
            'password_otp' => null,
        ]);

        return response()->json(['message' => 'Password changed successfully']);
    })->name('verify-password-otp')->withoutMiddleware([VerifyCsrfToken::class]);

    Route::post('/send-email-otp', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'new_email' => ['required', 'email', 'unique:admin_accounts,email'],
        ]);

        $admin = \App\Models\AdminAccount::find($user['id']);

        // Generate and store OTP
        $otp = random_int(100000, 999999);
        $admin->update(['password_otp' => $otp]);

        // Send OTP email to CURRENT email
        try {
            Mail::to($admin->email)->send(new \App\Mail\AdminEmailChangeOtpMail($otp, $admin->name, $data['new_email']));
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'Failed to send OTP email'], 500);
        }

        return response()->json(['message' => 'OTP sent to your current email']);
    })->name('send-email-otp')->withoutMiddleware([VerifyCsrfToken::class]);

    Route::post('/verify-email-otp', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'otp_code' => ['required', 'string', 'size:6'],
            'new_email' => ['required', 'email'],
        ]);

        $admin = \App\Models\AdminAccount::find($user['id']);

        // Verify OTP
        if ($admin->password_otp !== $data['otp_code']) {
            return response()->json(['message' => 'Invalid OTP code'], 422);
        }

        // Update email and clear OTP
        $admin->update([
            'email' => $data['new_email'],
            'password_otp' => null,
        ]);

        // Update session
        $user['email'] = $data['new_email'];
        $request->session()->put('auth_user', $user);

        return response()->json(['message' => 'Email changed successfully']);
    })->name('verify-email-otp')->withoutMiddleware([VerifyCsrfToken::class]);

    Route::get('/api/recent-activities', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $type = $request->query('type');
        $search = $request->query('search');

        $query = ActivityLog::query()->orderByDesc('created_at');

        if ($type && $type !== 'all') {
            if ($type === 'extensions') {
                $query->whereIn('activity_type', ['stay_extended', 'amenity_extended']);
            } elseif ($type === 'checkins_outs') {
                $query->whereIn('activity_type', ['check_in', 'check_out', 'amenity_checked_out']);
            } elseif ($type === 'amenities') {
                $query->whereIn('activity_type', ['amenity_added', 'amenity_extended', 'amenity_checked_out']);
            } elseif ($type === 'staff') {
                $query->whereIn('activity_type', ['staff_created', 'staff_updated', 'staff_banned', 'staff_unbanned', 'staff_deleted']);
            } else {
                $query->where('activity_type', $type);
            }
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('actor_name', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('reservation_id', 'like', "%{$search}%");
            });
        }

        $activities = $query->take(30)->get();

        return response()->json([
            'activities' => $activities->map(function ($act) {
                return [
                    'id' => $act->id,
                    'type' => $act->activity_type,
                    'title' => $act->title,
                    'description' => $act->description,
                    'reservation_id' => $act->reservation_id,
                    'actor_name' => $act->actor_name,
                    'actor_role' => $act->actor_role,
                    'staff_id' => $act->staff_id,
                    'created_at_human' => $act->created_at ? $act->created_at->diffForHumans() : 'Recently',
                    'created_at_formatted' => $act->created_at ? $act->created_at->format('M d, Y · g:i A') : '',
                ];
            }),
        ]);
    })->name('api.recent-activities');
});

// Shared Activity Log Notifications API for Admin & Staff (Per-Account Scoped)
Route::get('/api/activity-notifications', function (Request $request) {
    $user = $request->session()->get('auth_user');
    if (! $user || ! in_array($user['role'] ?? '', ['admin', 'staff'])) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    $userRole = $user['role'] ?? 'staff';
    $userId = (int) ($user['id'] ?? 0);
    $dbLastSeenId = \App\Models\UserActivityRead::getLastSeenId($userRole, $userId);
    $queryLastSeenId = (int) $request->query('last_seen_id', 0);
    $effectiveLastSeenId = max($dbLastSeenId, $queryLastSeenId);

    $clientLatestId = (int) $request->query('latest_id', 0);
    $sinceId = (int) $request->query('since_id', 0);
    $checkOnly = $request->boolean('check_only');
    $limit = min(50, max(5, (int) $request->query('limit', 25)));

    $latestId = \App\Models\ActivityLog::max('id') ?? 0;
    
    // Calculate unread count specifically for this logged-in account
    $unreadCount = \App\Models\ActivityLog::where('id', '>', $effectiveLastSeenId)->count();

    // Fast check-only heartbeat
    if ($checkOnly) {
        $hasNew = $clientLatestId > 0 ? ($latestId > $clientLatestId) : false;
        return response()->json([
            'has_new' => $hasNew,
            'latest_id' => $latestId,
            'unread_count' => $unreadCount,
            'last_seen_id' => $effectiveLastSeenId,
        ]);
    }

    // Fetch activities
    $query = \App\Models\ActivityLog::query()->orderByDesc('id');
    if ($sinceId > 0) {
        $query->where('id', '>', $sinceId);
    } else {
        $query->take($limit);
    }
    $activities = $query->get();

    return response()->json([
        'has_new' => true,
        'latest_id' => $latestId,
        'unread_count' => $unreadCount,
        'last_seen_id' => $effectiveLastSeenId,
        'activities' => $activities->map(function ($act) use ($effectiveLastSeenId) {
            $paymentAmount = (float) ($act->payment_amount ?? 0);
            $formattedAmount = null;
            if ($paymentAmount > 0) {
                $formattedAmount = '₱' . number_format($paymentAmount, 2);
            } elseif ($paymentAmount < 0) {
                $formattedAmount = '-₱' . number_format(abs($paymentAmount), 2);
            }
            return [
                'id' => $act->id,
                'type' => $act->activity_type,
                'action' => $act->action ?: $act->activity_type,
                'payment_amount' => $paymentAmount,
                'formatted_amount' => $formattedAmount,
                'title' => $act->title,
                'description' => $act->description,
                'reservation_id' => $act->reservation_id,
                'actor_name' => $act->actor_name,
                'actor_role' => $act->actor_role,
                'staff_id' => $act->staff_id,
                'is_new' => ($act->id > $effectiveLastSeenId),
                'created_at_human' => $act->created_at ? $act->created_at->diffForHumans() : 'Recently',
                'created_at_formatted' => $act->created_at ? $act->created_at->format('M d, Y · g:i A') : '',
                'created_at_timestamp' => $act->created_at ? $act->created_at->timestamp : 0,
            ];
        }),
    ]);
})->name('api.activity-notifications');

// Fetch All Activity Logs with Search & Date Filters for Modal
Route::get('/api/activity-notifications/all', function (Request $request) {
    $user = $request->session()->get('auth_user');
    if (! $user || ! in_array($user['role'] ?? '', ['admin', 'staff'])) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    $userRole = $user['role'] ?? 'staff';
    $userId = (int) ($user['id'] ?? 0);
    $dbLastSeenId = \App\Models\UserActivityRead::getLastSeenId($userRole, $userId);

    $queryLastSeenId = (int) $request->query('last_seen_id', 0);
    $effectiveLastSeenId = max($dbLastSeenId, $queryLastSeenId);

    $search = trim((string) $request->query('search', ''));
    $startDate = $request->query('start_date');
    $endDate = $request->query('end_date');
    $type = $request->query('type');

    $query = \App\Models\ActivityLog::query()->orderByDesc('id');

    if ($search !== '') {
        $query->where(function ($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%")
              ->orWhere('actor_name', 'like', "%{$search}%")
              ->orWhere('action', 'like', "%{$search}%")
              ->orWhere('activity_type', 'like', "%{$search}%");
            if (is_numeric($search)) {
                $q->orWhere('reservation_id', (int) $search);
            }
        });
    }

    if (! empty($type) && $type !== 'all') {
        if ($type === 'check_in') {
            $query->where(function ($q) {
                $q->whereIn('action', ['check_in', 'checked_in'])
                  ->orWhereIn('activity_type', ['check_in', 'checked_in']);
            });
        } elseif ($type === 'check_out') {
            $query->where(function ($q) {
                $q->whereIn('action', ['check_out', 'checked_out', 'amenity_checked_out'])
                  ->orWhereIn('activity_type', ['check_out', 'amenity_checked_out']);
            });
        } elseif ($type === 'amenities') {
            $query->where(function ($q) {
                $q->where('action', 'like', '%amenity%')
                  ->orWhere('action', 'like', '%extend%')
                  ->orWhere('activity_type', 'like', '%amenity%')
                  ->orWhere('activity_type', 'stay_extended');
            });
        } elseif ($type === 'charges') {
            $query->where(function ($q) {
                $q->where('action', 'like', '%charge%')
                  ->orWhere('activity_type', 'like', '%charge%');
            });
        } elseif ($type === 'rules') {
            $query->where('activity_type', 'like', 'rule_%');
        } elseif ($type === 'staff') {
            $query->where('activity_type', 'like', 'staff_%');
        } else {
            $query->where(function ($q) use ($type) {
                $q->where('action', $type)->orWhere('activity_type', $type);
            });
        }
    }

    if (! empty($startDate)) {
        $query->whereDate('created_at', '>=', $startDate);
    }
    if (! empty($endDate)) {
        $query->whereDate('created_at', '<=', $endDate);
    }

    $activities = $query->take(300)->get();

    return response()->json([
        'total' => $activities->count(),
        'activities' => $activities->map(function ($act) use ($effectiveLastSeenId) {
            $paymentAmount = (float) ($act->payment_amount ?? 0);
            $formattedAmount = null;
            if ($paymentAmount > 0) {
                $formattedAmount = '₱' . number_format($paymentAmount, 2);
            } elseif ($paymentAmount < 0) {
                $formattedAmount = '-₱' . number_format(abs($paymentAmount), 2);
            }
            return [
                'id' => $act->id,
                'type' => $act->activity_type,
                'action' => $act->action ?: $act->activity_type,
                'payment_amount' => $paymentAmount,
                'formatted_amount' => $formattedAmount,
                'title' => $act->title,
                'description' => $act->description,
                'reservation_id' => $act->reservation_id,
                'actor_name' => $act->actor_name,
                'actor_role' => $act->actor_role,
                'staff_id' => $act->staff_id,
                'is_new' => ($act->id > $effectiveLastSeenId),
                'created_at_human' => $act->created_at ? $act->created_at->diffForHumans() : 'Recently',
                'created_at_formatted' => $act->created_at ? $act->created_at->format('M d, Y · g:i A') : '',
                'created_at_full' => $act->created_at ? $act->created_at->format('l, F j, Y \a\t g:i A') : '',
                'created_at_date' => $act->created_at ? $act->created_at->format('Y-m-d') : '',
                'created_at_timestamp' => $act->created_at ? $act->created_at->timestamp : 0,
            ];
        }),
    ]);
})->name('api.activity-notifications.all');

// Fetch Single Activity Log Details
Route::get('/api/activity-notifications/{id}', function (Request $request, $id) {
    $user = $request->session()->get('auth_user');
    if (! $user || ! in_array($user['role'] ?? '', ['admin', 'staff'])) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    $userRole = $user['role'] ?? 'staff';
    $userId = (int) ($user['id'] ?? 0);
    $dbLastSeenId = \App\Models\UserActivityRead::getLastSeenId($userRole, $userId);

    $act = \App\Models\ActivityLog::find((int) $id);
    if (! $act) {
        return response()->json(['message' => 'Activity not found'], 404);
    }

    $paymentAmount = (float) ($act->payment_amount ?? 0);

    return response()->json([
        'activity' => [
            'id' => $act->id,
            'type' => $act->activity_type,
            'action' => $act->action ?: $act->activity_type,
            'payment_amount' => $paymentAmount,
            'formatted_amount' => $paymentAmount > 0 ? '₱' . number_format($paymentAmount, 2) : null,
            'title' => $act->title,
            'description' => $act->description,
            'reservation_id' => $act->reservation_id,
            'actor_name' => $act->actor_name,
            'actor_role' => $act->actor_role,
            'staff_id' => $act->staff_id,
            'is_new' => ($act->id > $dbLastSeenId),
            'metadata' => $act->metadata,
            'created_at_human' => $act->created_at ? $act->created_at->diffForHumans() : 'Recently',
            'created_at_formatted' => $act->created_at ? $act->created_at->format('M d, Y · g:i A') : '',
            'created_at_full' => $act->created_at ? $act->created_at->format('l, F j, Y \a\t g:i A') : '',
            'created_at_date' => $act->created_at ? $act->created_at->format('Y-m-d') : '',
            'created_at_timestamp' => $act->created_at ? $act->created_at->timestamp : 0,
        ]
    ]);
})->name('api.activity-notifications.detail');

// Mark Activity Logs as Read specifically for the authenticated Account
Route::post('/api/activity-notifications/mark-read', function (Request $request) {
    $user = $request->session()->get('auth_user');
    if (! $user || ! in_array($user['role'] ?? '', ['admin', 'staff'])) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    $lastSeenId = (int) $request->input('last_seen_id', 0);
    if ($lastSeenId <= 0) {
        $lastSeenId = \App\Models\ActivityLog::max('id') ?? 0;
    }

    $userRole = $user['role'] ?? 'staff';
    $userId = (int) ($user['id'] ?? 0);

    \App\Models\UserActivityRead::setLastSeenId($userRole, $userId, $lastSeenId);

    return response()->json([
        'success' => true,
        'last_seen_id' => $lastSeenId,
        'unread_count' => 0,
    ]);
})->name('api.activity-notifications.mark-read');

// Real-time Event Stream (Server-Sent Events) - waits and pushes ONLY when new activity logs are added
Route::get('/api/activity-notifications/stream', function (Request $request) {
    $user = $request->session()->get('auth_user');
    if (! $user || ! in_array($user['role'] ?? '', ['admin', 'staff'])) {
        return response()->json(['message' => 'Unauthorized'], 401);
    }

    $userRole = $user['role'] ?? 'staff';
    $userId = (int) ($user['id'] ?? 0);
    $dbLastSeenId = \App\Models\UserActivityRead::getLastSeenId($userRole, $userId);

    $initialLatestId = (int) $request->query('latest_id', 0);

    // Save session to release lock so standard browsing/AJAX requests are never blocked
    $request->session()->save();

    return response()->stream(function () use ($initialLatestId, $dbLastSeenId) {
        if (ob_get_level() > 0) ob_end_flush();
        flush();

        $currentLatestId = $initialLatestId > 0 ? $initialLatestId : (\App\Models\ActivityLog::max('id') ?? 0);
        $startTime = time();
        $timeout = 25; // 25s streaming connection per cycle

        while ((time() - $startTime) < $timeout) {
            if (connection_aborted()) {
                break;
            }

            $maxId = \App\Models\ActivityLog::max('id') ?? 0;

            if ($maxId > $currentLatestId) {
                $newLogs = \App\Models\ActivityLog::where('id', '>', $currentLatestId)
                    ->orderBy('id', 'asc')
                    ->get();

                $currentLatestId = $maxId;

                foreach ($newLogs as $act) {
                    $payload = [
                        'id' => $act->id,
                        'type' => $act->activity_type,
                        'title' => $act->title,
                        'description' => $act->description,
                        'reservation_id' => $act->reservation_id,
                        'actor_name' => $act->actor_name,
                        'actor_role' => $act->actor_role,
                        'staff_id' => $act->staff_id,
                        'is_new' => true,
                        'created_at_human' => $act->created_at ? $act->created_at->diffForHumans() : 'Recently',
                        'created_at_formatted' => $act->created_at ? $act->created_at->format('M d, Y · g:i A') : '',
                        'created_at_timestamp' => $act->created_at ? $act->created_at->timestamp : 0,
                    ];

                    echo "event: new_activity\n";
                    echo "data: " . json_encode($payload) . "\n\n";
                    flush();
                }
            }

            usleep(750000); // 0.75s sleep within persistent server connection
        }

        echo ": keepalive\n\n";
        flush();
    }, 200, [
        'Content-Type' => 'text/event-stream',
        'Cache-Control' => 'no-cache, no-transform',
        'Connection' => 'keep-alive',
        'X-Accel-Buffering' => 'no',
    ]);
})->name('api.activity-notifications.stream');

Route::prefix('staff')->name('staff.')->group(function () use ($isAmenitySlotTaken, $isAmenityRangeTaken, $calculateContinuousSlotsCount, $continuousSlotTimeline, $getReservationAmenityTimeline, $amenityCheckoutAt, $amenityContinuousCheckoutAt, $amenityStartsAt, $reservationCheckoutAt, $computeReservationCheckoutAt, $formatLocalDate) {
    Route::get('/dashboard', function (Request $request) use ($computeReservationCheckoutAt) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return redirect()->route('login');
        }

        $today = now()->toDateString();

        $todayCheckIns = Reservation::query()
            ->whereDate('check_in', $today)
            ->where('status', 'Checked In')
            ->count();

        $pendingReservationsCount = Reservation::query()
            ->where('reservation_type', 'online')
            ->where('payment_status', '!=', 'Unpaid')
            ->where(function ($query) {
                $query->where('status', 'Pending')
                    ->orWhere('status', 'Confirmed');
            })
            ->count();

        $guestsOnSiteCount = ReservationGuest::query()
            ->whereNull('checked_out_at')
            ->whereHas('reservation', function ($query) {
                $query->where('status', 'Checked In');
            })
            ->count();

        $recentActivity = collect([
            [
                'text' => 'New online reservations need confirmation.',
                'time' => 'Just updated',
            ],
        ]);

        $latestReservations = Reservation::query()
            ->with(['reservationGuests.customer'])
            ->orderByDesc('created_at')
            ->take(4)
            ->get();

        $activityItems = $latestReservations->map(function ($reservation) {
            $guestNames = $reservation->reservationGuests->map(function ($guestEntry) {
                return trim(($guestEntry->customer?->first_name ?? '') . ' ' . ($guestEntry->customer?->last_name ?? ''));
            })->filter()->implode(', ');

            return [
                'text' => $guestNames !== ''
                    ? $guestNames . ' reserved ' . $reservation->number_of_guests . ' guest' . ($reservation->number_of_guests > 1 ? 's' : '') . ' for ' . $reservation->check_in
                    : 'Reservation received for ' . $reservation->check_in,
                'time' => $reservation->created_at?->diffForHumans() ?? 'recently added',
            ];
        })->values();

        // ---- Chart data for the staff operational dashboard ----
        // 7-day daily guest traffic, check-ins, and front-desk collections
        $weekDays = [];
        $weekDates = [];
        $weekFullDates = [];
        $weekCheckInCounts = [];
        $weekWalkInCheckIns = [];
        $weekOnlineCheckIns = [];
        $weekGuestsAdmitted = [];
        $weekDeskCollections = [];
        $weekTotalCollections = [];
        $weekReservationCounts = [];
        $weekRevenue = [];

        $paymentTypes = [
            'walkin_created', 'check_in', 'online_reservation_created',
            'companion_added', 'amenity_added', 'additional_charge_paid',
            'stay_extended', 'amenity_extended', 'check_out', 'amenity_checked_out',
            'reservation_refund_processed',
        ];

        for ($i = 6; $i >= 0; $i--) {
            $dt = now()->subDays($i);
            $dateStr = $dt->toDateString();
            $dayShort = $dt->format('D');
            $dateShort = $dt->format('M d');
            $fullDateStr = $dt->format('D, M d, Y');

            $weekDays[] = $dayShort;
            $weekDates[] = $dateShort;
            $weekFullDates[] = $fullDateStr;

            // Check-ins handled on this date
            $dayCheckIns = Reservation::query()
                ->whereDate('check_in', $dateStr)
                ->whereNotIn('status', ['Cancelled'])
                ->get(['id', 'reservation_type', 'number_of_guests', 'amount_paid']);

            $checkInTotal = $dayCheckIns->count();
            $walkInCount = $dayCheckIns->where('reservation_type', 'walk-in')->count();
            $onlineCount = $checkInTotal - $walkInCount;

            // Guests admitted on this date
            $guestsCount = (int) $dayCheckIns->sum('number_of_guests');
            if ($guestsCount === 0 && $checkInTotal > 0) {
                $guestsCount = ReservationGuest::query()
                    ->whereHas('reservation', fn($q) => $q->whereDate('check_in', $dateStr)->whereNotIn('status', ['Cancelled']))
                    ->count();
            }

            // Desk collections (staff-handled activity logs)
            $deskCol = (float) \App\Models\ActivityLog::query()
                ->whereIn('activity_type', $paymentTypes)
                ->whereDate('created_at', $dateStr)
                ->whereNotNull('staff_id')
                ->sum('payment_amount');

            // Total payments recorded on this date
            $totalCol = (float) \App\Models\ActivityLog::query()
                ->whereIn('activity_type', $paymentTypes)
                ->whereDate('created_at', $dateStr)
                ->sum('payment_amount');

            $weekCheckInCounts[] = $checkInTotal;
            $weekWalkInCheckIns[] = $walkInCount;
            $weekOnlineCheckIns[] = $onlineCount;
            $weekGuestsAdmitted[] = $guestsCount;
            $weekDeskCollections[] = $deskCol;
            $weekTotalCollections[] = $totalCol;

            // Backward compatibility
            $weekReservationCounts[] = Reservation::query()
                ->whereDate('reservation_date', $dt)
                ->whereNotIn('status', ['Cancelled'])
                ->count();
            $weekRevenue[] = (float) $dayCheckIns->sum('amount_paid');
        }

        $todayRevenue = $weekDeskCollections[6] ?? ($weekRevenue[6] ?? 0);
        $totalWeekGuests = array_sum($weekGuestsAdmitted);
        $totalWeekCheckIns = array_sum($weekCheckInCounts);
        $totalWeekDeskCollections = array_sum($weekDeskCollections);

        // Peak guest activity day
        $peakIdx = 0;
        $maxGuests = 0;
        foreach ($weekGuestsAdmitted as $idx => $gCount) {
            if ($gCount > $maxGuests) {
                $maxGuests = $gCount;
                $peakIdx = $idx;
            }
        }
        $peakDayLabel = $maxGuests > 0 ? "{$weekDays[$peakIdx]} ({$maxGuests} guests)" : 'None';

        // Reservation status breakdown (only statuses that actually exist).
        $statusCounts = Reservation::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();
        $statusBreakdown = collect(['Pending', 'Confirmed', 'Checked In', 'Checked Out', 'Cancelled'])
            ->mapWithKeys(fn ($status) => [$status => (int) ($statusCounts[$status] ?? 0)])
            ->filter()
            ->toArray();

        // Most booked amenities (by reservation_amenities rows).
        $topAmenities = ReservationAmenity::query()
            ->selectRaw('amenity_id, COUNT(*) as total')
            ->whereNotNull('amenity_id')
            ->with('amenity')
            ->groupBy('amenity_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get()
            ->map(fn ($ra) => [
                'name' => $ra->amenity?->amenities_name ?? 'Unknown',
                'total' => (int) $ra->total,
            ]);
        $topAmenityMax = $topAmenities->max('total') ?: 1;

        // Today's expected arrivals (still pending confirmation or confirmed).
        $todayArrivals = Reservation::query()
            ->whereDate('reservation_date', now()->toDateString())
            ->whereIn('status', ['Pending', 'Confirmed'])
            ->orderBy('reservation_date')
            ->get(['booker_name', 'number_of_guests', 'status', 'reservation_date']);

        // Calculate due checkouts for dashboard alert.
        // Reference is ONLY the reservation's own expected checkout
        // (master stay schedule) — amenity checkouts never trigger the alert.
        $dashboardGuestsDue = 0;
        $dashboardResDue = 0;
        $dashboardNearCheckout = 0;

        $activeReservationsDashboard = Reservation::query()
            ->with(['reservationGuests'])
            ->whereNotNull('check_in')
            ->where('status', 'Checked In')
            ->get();

        foreach ($activeReservationsDashboard as $res) {
            $coAt = $computeReservationCheckoutAt($res);
            if ($coAt) {
                $coCarbon = \Carbon\Carbon::parse($coAt);
                if ($coCarbon->isPast()) {
                    $dashboardResDue++;
                    $dashboardGuestsDue += $res->reservationGuests->whereNull('checked_out_at')->count();
                } elseif ($coCarbon->diffInMinutes(now()) <= 60) {
                    $dashboardNearCheckout++;
                }
            }
        }

        $activeCheckedInCount = $activeReservationsDashboard->count();

        // All-time totals (ever checked in, including already checked out)
        $totalReservationsCheckedIn = \App\Models\Reservation::query()
            ->whereIn('status', ['Checked In', 'Checked Out'])
            ->whereNotNull('check_in')
            ->count();
        $totalGuestsCheckedIn = \App\Models\ReservationGuest::query()
            ->whereHas('reservation', fn ($q) => $q->whereIn('status', ['Checked In', 'Checked Out'])->whereNotNull('check_in'))
            ->count();

        // Pulled from active (checked-in, not yet checked-out) reservation guests.
        $liveGuestIds = ReservationGuest::query()
            ->whereNull('checked_out_at')
            ->whereHas('reservation', fn ($q) => $q->where('status', 'Checked In')->whereNotNull('check_in'))
            ->with(['customer', 'reservation'])
            ->get();

        $laDemoMale     = 0; $laDemoFemale   = 0;
        $laDemoForeign  = 0; $laDemoFilipino = 0;
        $laAgeKids      = 0; $laAgeTeen      = 0; $laAgeAdult = 0; $laAgeSenior = 0;
        $laPoolWith     = 0; $laPoolWithout   = 0;

        foreach ($liveGuestIds as $rg) {
            $c       = $rg->customer;
            $gender  = strtolower($c->gender ?? '');
            $foreign = (bool) ($c->is_foreigner ?? false);
            $age     = is_numeric($c->age ?? null) ? (int) $c->age : null;

            if ($gender === 'male')        $laDemoMale++;
            elseif ($gender === 'female')  $laDemoFemale++;
            if ($foreign)                  $laDemoForeign++;
            else                           $laDemoFilipino++;

            if ($age !== null) {
                if ($age <= 12)      $laAgeKids++;
                elseif ($age <= 17)  $laAgeTeen++;
                elseif ($age <= 59)  $laAgeAdult++;
                else                 $laAgeSenior++;
            }

            if ($rg->has_pool_access) $laPoolWith++;
            else                      $laPoolWithout++;
        }

        $laTotalLive        = $liveGuestIds->count();
        $laPctMale          = $laTotalLive > 0 ? round(($laDemoMale    / $laTotalLive) * 100) : 0;
        $laPctFemale        = $laTotalLive > 0 ? round(($laDemoFemale  / $laTotalLive) * 100) : 0;
        $laPctForeign       = $laTotalLive > 0 ? round(($laDemoForeign / $laTotalLive) * 100) : 0;
        $laPctFilipino      = $laTotalLive > 0 ? round(($laDemoFilipino/ $laTotalLive) * 100) : 0;
        $laPctKids          = $laTotalLive > 0 ? round(($laAgeKids     / $laTotalLive) * 100) : 0;
        $laPctTeen          = $laTotalLive > 0 ? round(($laAgeTeen     / $laTotalLive) * 100) : 0;
        $laPctAdult         = $laTotalLive > 0 ? round(($laAgeAdult    / $laTotalLive) * 100) : 0;
        $laPctSenior        = $laTotalLive > 0 ? round(($laAgeSenior   / $laTotalLive) * 100) : 0;
        $laPoolAccessPct    = $laTotalLive > 0 ? round(($laPoolWith     / $laTotalLive) * 100) : 0;

        // Walk-in vs Online breakdown for active guests and reservations
        $activeWalkInGuests = 0;
        $activeOnlineGuests = 0;
        $activeWalkInReservations = 0;
        $activeOnlineReservations = 0;

        foreach ($liveGuestIds as $rg) {
            $reservationType = $rg->reservation->reservation_type ?? 'online';
            if ($reservationType === 'walk-in') {
                $activeWalkInGuests++;
            } else {
                $activeOnlineGuests++;
            }
        }

        foreach ($activeReservationsDashboard as $res) {
            $reservationType = $res->reservation_type ?? 'online';
            if ($reservationType === 'walk-in') {
                $activeWalkInReservations++;
            } else {
                $activeOnlineReservations++;
            }
        }

        $predictionReport = app(\App\Services\VisitorPredictionService::class)->predictForDate(now()->toDateString());

        return view('staff.staff_dashboard', compact(
            'todayCheckIns',
            'pendingReservationsCount',
            'guestsOnSiteCount',
            'activityItems',
            'weekDays',
            'weekDates',
            'weekFullDates',
            'weekCheckInCounts',
            'weekWalkInCheckIns',
            'weekOnlineCheckIns',
            'weekGuestsAdmitted',
            'weekDeskCollections',
            'weekTotalCollections',
            'totalWeekGuests',
            'totalWeekCheckIns',
            'totalWeekDeskCollections',
            'peakDayLabel',
            'weekReservationCounts',
            'weekRevenue',
            'todayRevenue',
            'statusBreakdown',
            'topAmenities',
            'topAmenityMax',
            'todayArrivals',
            'dashboardGuestsDue',
            'dashboardResDue',
            'dashboardNearCheckout',
            'predictionReport',
            'activeCheckedInCount',
            'totalGuestsCheckedIn',
            'totalReservationsCheckedIn',
            // Live analytics
            'laTotalLive',
            'laDemoMale',    'laDemoFemale',   'laDemoForeign', 'laDemoFilipino',
            'laPctMale',     'laPctFemale',    'laPctForeign',  'laPctFilipino',
            'laAgeKids',     'laAgeTeen',      'laAgeAdult',    'laAgeSenior',
            'laPctKids',     'laPctTeen',      'laPctAdult',    'laPctSenior',
            'laPoolWith',    'laPoolWithout',  'laPoolAccessPct',
            // Walk-in vs Online breakdown
            'activeWalkInGuests', 'activeOnlineGuests',
            'activeWalkInReservations', 'activeOnlineReservations'
        ));
    })->name('dashboard');

    Route::get('/reservations', function (Request $request, \App\Services\WeatherService $weather) use ($computeReservationCheckoutAt, $formatLocalDate) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return redirect()->route('login');
        }

        $reservations = Reservation::query()
            ->with(['reservationAmenities.amenity', 'reservationGuests.customer', 'rescheduleRequests'])
            ->where('reservation_type', 'online')
            ->where('payment_status', '!=', 'Unpaid')
            ->where(function ($query) {
                $query->whereNull('check_in')
                    ->orWhere('check_in', '');
            })
            ->where(function ($query) {
                $query->where('status', 'Pending')
                    ->orWhere('status', 'Confirmed');
            })
            ->orderBy('created_at', 'desc')
            ->get();

        $allAmenities = Amenity::where('status', true)->orderBy('amenities_name')->get();

        $reservationData = $reservations->mapWithKeys(function ($reservation) use ($computeReservationCheckoutAt, $formatLocalDate) {
            // Extract unique time slots from reservation amenities
            $timeSlots = $reservation->reservationAmenities
                ->pluck('pricing_type')
                ->map(function ($pricingType) {
                    // Normalize pricing type to base slot (remove Aircon suffix)
                    $baseSlot = str_replace([' Aircon', 'Aircon'], '', $pricingType);
                    // Map to standard slot names
                    if (str_contains($baseSlot, 'DayToNight')) return 'DayToNight';
                    if (str_contains($baseSlot, 'NightToDay')) return 'NightToDay';
                    if (str_contains($baseSlot, 'Daytime')) return 'Daytime';
                    if (str_contains($baseSlot, 'Nighttime')) return 'Nighttime';
                    return $baseSlot;
                })
                ->unique()
                ->values()
                ->sort()
                ->toArray();

            $checkoutAt = $computeReservationCheckoutAt($reservation);

            return [$reservation->id => [
                'id' => $reservation->id,
                'formatted_id' => $reservation->formatted_id,
                'booker_name' => $reservation->booker_name,
                'phone' => $reservation->phone,
                'email' => $reservation->email,
                'reservation_date' => $formatLocalDate($reservation, 'reservation_date'),
                'end_date' => $formatLocalDate($reservation, 'end_date'),
                'start_slot' => $reservation->start_slot ?? 'Daytime',
                'end_slot' => $reservation->end_slot ?? 'Daytime',
                'total_days' => $reservation->total_days ?? 1,
                'check_in' => $reservation->check_in,
                'checkout_at' => $checkoutAt?->toIso8601String(),
                'number_of_guests' => $reservation->number_of_guests,
                'status' => $reservation->status,
                'reservation_type' => $reservation->reservation_type,
                'total_amount' => $reservation->total_amount,
                'amount_paid' => $reservation->amount_paid,
                'remaining_balance' => $reservation->remaining_balance,
                'payment_status' => $reservation->payment_status,
                'time_slots' => $timeSlots,
                'reservation_amenities' => $reservation->reservationAmenities->map(function ($reservationAmenity) use ($formatLocalDate) {
                    return [
                        'id' => $reservationAmenity->id,
                        'amenity_id' => $reservationAmenity->amenity_id,
                        'pricing_type' => $reservationAmenity->pricing_type,
                        'price_at_booking' => $reservationAmenity->price_at_booking,
                        'quantity' => $reservationAmenity->quantity,
                        'remarks' => $reservationAmenity->remarks,
                        'start_date' => $formatLocalDate($reservationAmenity, 'start_date'),
                        'end_date' => $formatLocalDate($reservationAmenity, 'end_date'),
                        'start_slot' => $reservationAmenity->start_slot,
                        'end_slot' => $reservationAmenity->end_slot,
                        'day_slots_count' => $reservationAmenity->day_slots_count,
                        'night_slots_count' => $reservationAmenity->night_slots_count,
                        'amenity' => [
                            'id' => $reservationAmenity->amenity?->id,
                            'amenities_name' => $reservationAmenity->amenity?->amenities_name,
                            'daytime_price' => (float) ($reservationAmenity->amenity?->daytime_price ?? 0),
                            'nighttime_price' => (float) ($reservationAmenity->amenity?->nighttime_price ?? 0),
                            'is_aircon' => (bool) ($reservationAmenity->amenity?->benefits?->is_aircon ?? false),
                            'free_entrance' => (bool) ($reservationAmenity->amenity?->benefits?->free_entrance ?? false),
                            'free_pool' => (bool) ($reservationAmenity->amenity?->benefits?->free_pool ?? false),
                            'minimum_capacity' => $reservationAmenity->amenity?->minimum_capacity,
                            'maximum_capacity' => $reservationAmenity->amenity?->maximum_capacity !== null && $reservationAmenity->amenity?->maximum_capacity !== '' ? (int) $reservationAmenity->amenity->maximum_capacity : null,
                            'additional_per_head' => (float) ($reservationAmenity->amenity?->additional_per_head ?? 0),
                        ],
                    ];
                })->values(),
                'reservation_guests' => $reservation->reservationGuests->map(function ($guestEntry) {
                    $customer = $guestEntry->customer;
                    return [
                        'id' => $guestEntry->id,
                        'customer_id' => $customer?->id,
                        'amenity_id' => $guestEntry->amenity_id,
                        'is_primary_guest' => (bool) $guestEntry->is_primary_guest,
                        'customer' => [
                            'first_name' => $customer?->first_name,
                            'middle_name' => $customer?->middle_name,
                            'last_name' => $customer?->last_name,
                            'age' => $customer?->age,
                            'gender' => $customer?->gender,
                            'is_foreigner' => (bool) ($customer?->is_foreigner ?? false),
                            'phone' => $customer?->phone,
                            'email' => $customer?->email,
                        ],
                    ];
                })->values(),
                'allow_sms' => (bool) ($reservation->allow_sms ?? true),
                'allow_email' => (bool) ($reservation->allow_email ?? true),
                'active_reschedule_request' => (function () use ($reservation) {
                    // Check for unconfirmed submitted request first (reschedule or refund awaiting staff action)
                    $submitted = $reservation->rescheduleRequests
                        ->where('status', 'submitted')
                        ->sortByDesc('created_at')
                        ->first();

                    if ($submitted) {
                        $isRefund = $submitted->isRefund();
                        return [
                            'id' => $submitted->id,
                            'token' => $submitted->token,
                            'url' => url('/reservation/reschedule/' . $submitted->token),
                            'status' => 'submitted',
                            'is_submitted' => true,
                            'request_type' => $isRefund ? 'refund' : 'reschedule',
                            'type_label' => $isRefund ? '50% Refund Request' : 'Reschedule Request',
                            'refund_amount' => $submitted->refund_amount,
                            'ewallet_provider' => $submitted->ewallet_provider,
                            'ewallet_account_number' => $submitted->ewallet_account_number,
                            'ewallet_account_name' => $submitted->ewallet_account_name,
                            'requested_date' => $submitted->requested_date ? $submitted->requested_date->format('Y-m-d') : null,
                            'requested_date_formatted' => $submitted->requested_date ? $submitted->requested_date->format('M d, Y') : null,
                            'created_at' => $submitted->created_at ? $submitted->created_at->toIso8601String() : null,
                            'created_at_formatted' => $submitted->created_at ? $submitted->created_at->format('M d, Y g:i A') : null,
                            'created_human' => $submitted->created_at ? $submitted->created_at->diffForHumans() : null,
                        ];
                    }

                    // Otherwise check for active pending link awaiting guest action
                    $active = $reservation->rescheduleRequests
                        ->where('status', 'pending')
                        ->filter(fn ($r) => (! $r->expires_at || $r->expires_at->isFuture()) && ! $r->used_at)
                        ->sortByDesc('created_at')
                        ->first();

                    if (! $active) return null;

                    return [
                        'id' => $active->id,
                        'token' => $active->token,
                        'url' => url('/reservation/reschedule/' . $active->token),
                        'status' => 'pending',
                        'is_submitted' => false,
                        'request_type' => 'pending_link',
                        'type_label' => 'Pending Link',
                        'created_at' => $active->created_at ? $active->created_at->toIso8601String() : null,
                        'expires_at' => $active->expires_at ? $active->expires_at->toIso8601String() : null,
                        'expires_at_formatted' => $active->expires_at ? $active->expires_at->format('M d, Y g:i A') : null,
                        'expires_human' => $active->expires_at ? $active->expires_at->diffForHumans() : null,
                    ];
                })(),
            ]];
        });

        $pendingCount = $reservations->count();
        $todayCheckIns = Reservation::query()
            ->whereDate('check_in', now()->toDateString())
            ->where('status', 'Checked In')
            ->count();

        $todayObj = now()->startOfDay();
        $todayScheduledCount = 0;
        $pastScheduleCount = 0;
        $expectedGuests = 0;

        foreach ($reservations as $res) {
            $dateStr = $formatLocalDate($res, 'reservation_date') ?? ($res->reservation_date ? \Carbon\Carbon::parse($res->reservation_date)->format('Y-m-d') : null);
            $resDateObj = $dateStr ? \Carbon\Carbon::parse($dateStr)->startOfDay() : null;

            if ($resDateObj) {
                if ($resDateObj->equalTo($todayObj)) {
                    $todayScheduledCount++;
                    $expectedGuests += (int) ($res->number_of_guests ?? 0);
                } elseif ($resDateObj->lessThan($todayObj)) {
                    $pastScheduleCount++;
                }
            }
        }

        $scheduledOrPastCount = $todayScheduledCount + $pastScheduleCount;

        $activeOccupiedAmenityIds = ReservationAmenity::query()
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhere('status', '!=', 'Completed');
            })
            ->whereHas('reservation', function ($rq) {
                $rq->whereIn('status', ['Checked In', 'checked in', 'checked_in', 'Checked-In', 'checked-in', 'Active', 'active'])
                   ->whereNull('check_out');
            })
            ->pluck('amenity_id')
            ->map('strval')
            ->unique()
            ->values()
            ->all();

        // ── Weather alerts for upcoming reservations ─────────────────────────
        // Build a list of reservations whose dates fall within the 3-day forecast
        // window AND have a significant chance of rain (>= 50%) or a rainy condition
        // DURING the reservation's own session window (Daytime or Nighttime).
        // Rain that only falls outside the session hours does NOT trigger a warning.
        $weatherAlerts = [];
        try {
            $forecast = $weather->getMultiDayForecast(3);
            if ($forecast && !empty($forecast['days'])) {
                // Build a lookup: date => forecast day
                $forecastByDate = [];
                foreach ($forecast['days'] as $day) {
                    if (!empty($day['date'])) {
                        $forecastByDate[$day['date']] = $day;
                    }
                }

                // Load park session windows for filtering hourly data
                $parkSettingsForAlert = \App\Models\ParkSetting::first();
                $daytimeStartHour   = (int) \Carbon\Carbon::parse($parkSettingsForAlert?->daytime_start   ?? '08:00')->format('G'); // 8
                $daytimeEndHour     = (int) \Carbon\Carbon::parse($parkSettingsForAlert?->daytime_end     ?? '17:00')->format('G'); // 17
                $nighttimeStartHour = (int) \Carbon\Carbon::parse($parkSettingsForAlert?->nighttime_start ?? '18:00')->format('G'); // 18
                $nighttimeEndHour   = (int) \Carbon\Carbon::parse($parkSettingsForAlert?->nighttime_end   ?? '08:00')->format('G'); // 8

                $rainyPattern = '/rain|drizzle|shower|thunder|storm|typhoon/i';

                foreach ($reservations as $res) {
                    $resDateStr = $formatLocalDate($res, 'reservation_date')
                        ?? ($res->reservation_date
                            ? \Carbon\Carbon::parse($res->reservation_date)->format('Y-m-d')
                            : null);

                    if (!$resDateStr || !isset($forecastByDate[$resDateStr])) {
                        continue;
                    }

                    $day = $forecastByDate[$resDateStr];

                    // ── Determine the hours that belong to this reservation's session ──
                    $startSlotRaw = strtolower((string) ($res->start_slot ?? 'daytime'));

                    if (str_contains($startSlotRaw, 'night') && !str_contains($startSlotRaw, 'day')) {
                        // Pure Nighttime: 18:00 → 23:59 of reservation_date (next-morning hours are next date's issue)
                        $sessionHours = range($nighttimeStartHour, 23);
                        // Also include early-morning wrap-up hours (0 to nighttimeEndHour - 1) on same date data if available
                        if ($nighttimeEndHour > 0) {
                            $sessionHours = array_merge($sessionHours, range(0, $nighttimeEndHour - 1));
                        }
                        $sessionLabel = 'Nighttime';
                    } elseif (str_contains($startSlotRaw, 'daytonight') || str_contains($startSlotRaw, 'nighttoday')) {
                        // Multi-slot spanning both: check all hours
                        $sessionHours = range(0, 23);
                        $sessionLabel = 'Overnight';
                    } else {
                        // Daytime (default): 08:00 → 17:00
                        // Hours: daytimeStartHour to daytimeEndHour - 1 (inclusive of end hour since it closes then)
                        $sessionHours = range($daytimeStartHour, $daytimeEndHour);
                        $sessionLabel = 'Daytime';
                    }

                    // ── Filter hourly forecast to session hours and compute rain risk ──
                    $hourlyData = $day['hourly'] ?? $day['hours'] ?? [];
                    $sessionRainChance = 0;
                    $sessionCondition  = '';
                    $sessionIsRainy    = false;

                    if (!empty($hourlyData)) {
                        $sessionHourEntries = array_filter(
                            $hourlyData,
                            fn($h) => in_array((int) ($h['hour'] ?? -1), $sessionHours, true)
                        );

                        foreach ($sessionHourEntries as $h) {
                            $hChance = (int) ($h['chance_of_rain'] ?? 0);
                            if ($hChance > $sessionRainChance) {
                                $sessionRainChance = $hChance;
                                $sessionCondition  = (string) ($h['condition'] ?? '');
                            }
                            if (preg_match($rainyPattern, (string) ($h['condition'] ?? ''))) {
                                $sessionIsRainy = true;
                            }
                        }

                        // Treat >= 50% chance-of-rain in session as rainy
                        $sessionIsRainy = $sessionIsRainy || $sessionRainChance >= 50;

                        // If no hourly data matched session (e.g. today's past hours filtered), fall back to daily
                        if (empty($sessionHourEntries)) {
                            $sessionRainChance = (int) ($day['chance_of_rain'] ?? 0);
                            $sessionCondition  = (string) ($day['condition'] ?? '');
                            $sessionIsRainy    = $sessionRainChance >= 50 || preg_match($rainyPattern, $sessionCondition);
                        }
                    } else {
                        // No hourly breakdown — fall back to daily chance (less precise)
                        $sessionRainChance = (int) ($day['chance_of_rain'] ?? 0);
                        $sessionCondition  = (string) ($day['condition'] ?? '');
                        $sessionIsRainy    = $sessionRainChance >= 50 || preg_match($rainyPattern, $sessionCondition);
                    }

                    // Only flag if rain actually overlaps the session
                    if (!$sessionIsRainy) continue;

                    // Collect amenity names for context
                    $amenityNames = $res->reservationAmenities
                        ->map(fn ($ra) => $ra->amenity?->amenities_name)
                        ->filter()
                        ->unique()
                        ->values()
                        ->all();

                    $weatherAlerts[] = [
                        'reservation_id' => $res->id,
                        'booker_name'    => $res->booker_name,
                        'date'           => $resDateStr,
                        'date_label'     => \Carbon\Carbon::parse($resDateStr)->format('M j, Y'),
                        'day_name'       => $day['day_name'] ?? \Carbon\Carbon::parse($resDateStr)->format('l'),
                        'session'        => $res->start_slot ?? 'Daytime',
                        'session_label'  => $sessionLabel,
                        'condition'      => $sessionCondition ?: ((string) ($day['condition'] ?? '')),
                        'icon'           => $day['icon'] ?? null,
                        'rain_chance'    => $sessionRainChance,
                        'amenity_names'  => $amenityNames,
                        'max_temp_c'     => $day['max_temp_c'] ?? null,
                        'min_temp_c'     => $day['min_temp_c'] ?? null,
                    ];
                }

                // Sort by date then rain_chance desc
                usort($weatherAlerts, function ($a, $b) {
                    $dateCmp = strcmp($a['date'], $b['date']);
                    return $dateCmp !== 0 ? $dateCmp : ($b['rain_chance'] <=> $a['rain_chance']);
                });
            }
        } catch (\Throwable $e) {
            // Weather alerts are non-critical; silently skip on failure
            $weatherAlerts = [];
        }

        return view('staff.staff_reservations', compact(
            'reservations',
            'reservationData',
            'pendingCount',
            'todayCheckIns',
            'todayScheduledCount',
            'pastScheduleCount',
            'scheduledOrPastCount',
            'expectedGuests',
            'allAmenities',
            'activeOccupiedAmenityIds',
            'weatherAlerts'
        ));
    })->name('reservations');

    Route::get('/occupancy-monitor', function (Request $request) use ($getReservationAmenityTimeline) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return redirect()->route('login');
        }

        $amenities = \App\Models\Amenity::with('images')->where('status', true)
            ->orderBy('amenities_name')
            ->get();

        $today = now()->toDateString();
        $startDate = $request->query('start_date') ?: $today;
        $endDate = $request->query('end_date') ?: $startDate;
        if ($startDate > $endDate) {
            $endDate = $startDate;
        }

        $session = strtolower((string) $request->query('session', 'all'));
        if (!in_array($session, ['all', 'daytime', 'nighttime'], true)) {
            $session = 'all';
        }

        // Fetch reservations relevant to the selected date range
        // Include: Checked In (active stays on site)
        // Include: Pending or Confirmed (reserved stays that overlap with the date range)
        // Exclude: Cancelled, Checked Out
        $reservations = \App\Models\Reservation::query()
            ->whereNotIn('status', ['Cancelled', 'Checked Out', 'cancelled', 'checked out', 'checked_out', 'checked-out'])
            ->where(function ($query) use ($startDate, $endDate, $today) {
                $query->where(function ($dateQ) use ($startDate, $endDate) {
                    $dateQ->where(function ($dSub) use ($startDate, $endDate) {
                        $dSub->whereDate('reservation_date', '<=', $endDate)
                             ->where(function ($endQ) use ($startDate) {
                                 $endQ->whereNull('end_date')
                                      ->whereDate('reservation_date', '>=', \Illuminate\Support\Carbon::parse($startDate)->subDays(2)->toDateString())
                                      ->orWhereDate('end_date', '>=', $startDate);
                             });
                    })
                    ->orWhereHas('reservationAmenities', function ($raQ) use ($startDate, $endDate) {
                        $raQ->where(function ($sq) {
                            $sq->whereNull('status')
                               ->orWhere('status', '!=', 'Completed');
                        })
                        ->whereNotNull('start_date')
                        ->whereDate('start_date', '<=', $endDate)
                        ->where(function ($sub) use ($startDate) {
                            $sub->whereNull('end_date')
                                ->whereDate('start_date', '>=', \Illuminate\Support\Carbon::parse($startDate)->subDays(2)->toDateString())
                                ->orWhereDate('end_date', '>=', $startDate);
                        });
                    });
                });

                if ($today >= $startDate && $today <= $endDate) {
                    $query->orWhere(function ($activeQ) {
                        $activeQ->whereIn('status', ['Checked In', 'checked in', 'checked_in', 'Checked-In', 'checked-in', 'Active', 'active'])
                                ->whereNull('check_out');
                    });
                }
            })
            ->with(['reservationAmenities' => function ($query) {
                $query->with('amenity');
            }, 'reservationGuests'])
            ->get();

        // Build occupancy data for each amenity
        $occupancyData = [];
        foreach ($amenities as $amenity) {
            $occupancyData[$amenity->id] = [
                'occupied' => [],
                'reserved' => [],
            ];

            foreach ($reservations as $reservation) {
                $resStatus = strtolower(trim((string) ($reservation->status ?? '')));
                $isCheckedIn = in_array($resStatus, ['checked in', 'checked-in', 'checked_in', 'active'], true);
                $isReserved = in_array($resStatus, ['pending', 'confirmed', 'approved'], true);
                $uniqueAmenitiesCount = $reservation->reservationAmenities->pluck('amenity_id')->unique()->count();
                $isSharedGroup = $uniqueAmenitiesCount > 1;

                foreach ($reservation->reservationAmenities as $ra) {
                    if ($ra->status === 'Completed') continue;
                    if ((string) $ra->amenity_id === (string) $amenity->id) {
                        $timeline = $getReservationAmenityTimeline($ra, $reservation);

                        // Filter timeline for slots matching [startDate, endDate]
                        $matchedSlots = [];
                        foreach ($timeline as [$d, $s]) {
                            if ($d >= $startDate && $d <= $endDate) {
                                if ($session === 'all' || strtolower($s) === $session) {
                                    $matchedSlots[] = $s;
                                }
                            }
                        }

                        if (empty($matchedSlots)) {
                            // Only if today falls within the selected range, an active checked-in guest
                            // without checkout is considered on site for today's slots.
                            if ($isCheckedIn && empty($reservation->check_out) && $today >= $startDate && $today <= $endDate) {
                                if ($session === 'all') {
                                    $matchedSlots = ['Daytime', 'Nighttime'];
                                } elseif ($session === 'daytime') {
                                    $matchedSlots = ['Daytime'];
                                } elseif ($session === 'nighttime') {
                                    $matchedSlots = ['Nighttime'];
                                }
                            } else {
                                continue;
                            }
                        }

                        $hasDay = in_array('Daytime', $matchedSlots);
                        $hasNight = in_array('Nighttime', $matchedSlots);

                        if ($hasDay && $hasNight) {
                            $timeSlot = 'DayToNight';
                            $timeSlotLabel = 'Day & Overnight';
                        } elseif ($hasDay) {
                            $timeSlot = 'Daytime';
                            $timeSlotLabel = 'Daytime';
                        } else {
                            $timeSlot = 'Nighttime';
                            $timeSlotLabel = 'Overnight';
                        }

                        if (str_contains((string) $ra->pricing_type, 'Continuous Stay')) {
                            $timeSlotLabel = "Continuous Stay ({$timeSlotLabel})";
                        }

                        $entry = [
                            'reservation_id' => $reservation->id,
                            'time_slot' => $timeSlot,
                            'time_slot_label' => $timeSlotLabel,
                            'today_slots' => array_map('strtolower', array_values(array_unique($matchedSlots))),
                            'status' => $reservation->status,
                            // Headcount of guests (main + companions) still inside
                            'guest_count' => $reservation->reservationGuests->whereNull('checked_out_at')->count(),
                            'is_shared_group' => $isSharedGroup,
                            'total_amenities_count' => $uniqueAmenitiesCount,
                        ];

                        if ($isCheckedIn && ($today >= $startDate && $today <= $endDate)) {
                            $occupancyData[$amenity->id]['occupied'][] = $entry;
                        } else {
                            $occupancyData[$amenity->id]['reserved'][] = $entry;
                        }
                    }
                }
            }
        }

        // Aggregate occupancy stats for the KPI strip
        $occupiedCount = 0;
        $reservedCount = 0;
        $availableCount = 0;
        $occupiedReservations = 0;
        foreach ($occupancyData as $data) {
            if (! empty($data['occupied'])) {
                $occupiedCount++;
                $occupiedReservations += count($data['occupied']);
            }
            if (! empty($data['reserved'])) {
                $reservedCount++;
            }
            if (empty($data['occupied']) && empty($data['reserved'])) {
                $availableCount++;
            }
        }
        $totalAmenities = $amenities->count();
        $inUseCount = $occupiedCount + $reservedCount;
        $occupancyRate = $totalAmenities > 0 ? (int) round($inUseCount / $totalAmenities * 100) : 0;

        // Visitors: checked-in guests (main + companions, still inside) whose
        // reservation availed no amenity at all (only applicable if today is in inspected range).
        $visitorReservations = ($today >= $startDate && $today <= $endDate)
            ? $reservations->filter(fn ($res) => $res->reservationAmenities->isEmpty() && in_array(strtolower(trim((string) $res->status)), ['checked in', 'checked-in', 'checked_in', 'active']))
            : collect();

        $visitorCount = $visitorReservations->sum(fn ($res) => $res->reservationGuests->whereNull('checked_out_at')->count());

        $visitorsList = $visitorReservations->map(function ($res) {
            $insideGuests = $res->reservationGuests->whereNull('checked_out_at');
            $checkInAt = $res->check_in ? \Illuminate\Support\Carbon::parse($res->check_in)->timezone(config('app.timezone', 'Asia/Manila'))->format('M d, Y · h:i A') : '—';
            return [
                'id' => (int) $res->id,
                'booker_name' => (string) ($res->booker_name ?? 'Guest'),
                'reservation_type' => (string) ($res->reservation_type ?? 'Walk-In'),
                'guests_inside' => (int) $insideGuests->count(),
                'check_in_at' => $checkInAt,
                'slot' => (string) ($res->start_slot ?: 'Daytime'),
            ];
        })->values()->all();

        return view('staff.staff_occupancy_monitor', compact(
            'amenities',
            'occupancyData',
            'totalAmenities',
            'occupiedCount',
            'reservedCount',
            'availableCount',
            'occupiedReservations',
            'inUseCount',
            'occupancyRate',
            'visitorCount',
            'visitorsList',
            'today',
            'startDate',
            'endDate',
            'session'
        ));
    })->name('occupancy-monitor');

    Route::get('/reports', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return redirect()->route('login');
        }

        $staffId = $user['id'];
        $staffAccount = \App\Models\StaffAccount::find($staffId);
        $staffName = $staffAccount ? $staffAccount->name : ($user['name'] ?? 'Staff User');
        $staffEmail = $staffAccount ? $staffAccount->email : ($user['email'] ?? '');

        $parkSettings = \App\Models\ParkSetting::first();
        $daytimeHoursFormatted = '8:00 AM – 5:00 PM';
        $overnightHoursFormatted = '6:00 PM – 8:00 AM';
        $daytimeStart = '08:00:00';
        $daytimeEnd = '17:00:00';
        $nighttimeStart = '18:00:00';
        $nighttimeEnd = '08:00:00';
        if ($parkSettings) {
            if ($parkSettings->daytime_start && $parkSettings->daytime_end) {
                $daytimeHoursFormatted = \Illuminate\Support\Carbon::parse($parkSettings->daytime_start)->format('g:i A') . ' – ' . \Illuminate\Support\Carbon::parse($parkSettings->daytime_end)->format('g:i A');
                $daytimeStart = \Illuminate\Support\Carbon::parse($parkSettings->daytime_start)->format('H:i:s');
                $daytimeEnd = \Illuminate\Support\Carbon::parse($parkSettings->daytime_end)->format('H:i:s');
            }
            if ($parkSettings->nighttime_start && $parkSettings->nighttime_end) {
                $overnightHoursFormatted = \Illuminate\Support\Carbon::parse($parkSettings->nighttime_start)->format('g:i A') . ' – ' . \Illuminate\Support\Carbon::parse($parkSettings->nighttime_end)->format('g:i A');
                $nighttimeStart = \Illuminate\Support\Carbon::parse($parkSettings->nighttime_start)->format('H:i:s');
                $nighttimeEnd = \Illuminate\Support\Carbon::parse($parkSettings->nighttime_end)->format('H:i:s');
            }
        }

        // Determine current real-time session
        $currentTime = now()->format('H:i:s');
        $currentSession = ($currentTime >= $daytimeStart && $currentTime < $daytimeEnd) ? 'Daytime' : 'Overnight';

        // Filter parameters
        $preset = $request->get('preset', 'today');
        $dateFrom = $request->get('date_from');
        $dateTo = $request->get('date_to');
        $sessionFilter = $request->get('session', 'all'); // 'all', 'daytime', 'nighttime', 'overnight'
        $actionFilter = $request->get('action', 'all');

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $thisWeekStart = now()->startOfWeek()->toDateString();
        $thisWeekEnd = now()->endOfWeek()->toDateString();
        $thisMonthStart = now()->startOfMonth()->toDateString();
        $thisMonthEnd = now()->endOfMonth()->toDateString();
        $lastMonthStart = now()->subMonth()->startOfMonth()->toDateString();
        $lastMonthEnd = now()->subMonth()->endOfMonth()->toDateString();

        if ($preset === 'today') {
            $filterFrom = $today;
            $filterTo = $today;
        } elseif ($preset === 'yesterday') {
            $filterFrom = $yesterday;
            $filterTo = $yesterday;
        } elseif ($preset === 'this_week') {
            $filterFrom = $thisWeekStart;
            $filterTo = $thisWeekEnd;
        } elseif ($preset === 'this_month') {
            $filterFrom = $thisMonthStart;
            $filterTo = $thisMonthEnd;
        } elseif ($preset === 'last_month') {
            $filterFrom = $lastMonthStart;
            $filterTo = $lastMonthEnd;
        } elseif ($preset === 'custom' && ($dateFrom || $dateTo)) {
            $filterFrom = $dateFrom;
            $filterTo = $dateTo;
        } elseif ($preset === 'all') {
            $filterFrom = null;
            $filterTo = null;
        } else {
            $preset = ($preset === 'custom') ? 'custom' : 'all';
            $filterFrom = ($preset === 'custom') ? ($dateFrom ?: null) : null;
            $filterTo = ($preset === 'custom') ? ($dateTo ?: null) : null;
        }

        // Base query for authenticated staff member's logs
        $query = \App\Models\ActivityLog::with([
            'reservation.reservationGuests.customer',
            'reservation.reservationAmenities.amenity',
            'reservation.entranceFee'
        ])
        ->where('staff_id', $staffId);

        if ($filterFrom && $filterTo) {
            $query->whereDate('created_at', '>=', $filterFrom)
                  ->whereDate('created_at', '<=', $filterTo);
        } elseif ($filterFrom) {
            $query->whereDate('created_at', '=', $filterFrom);
        } elseif ($filterTo) {
            $query->whereDate('created_at', '<=', $filterTo);
        }

        if ($actionFilter && $actionFilter !== 'all') {
            if ($actionFilter === 'checked_out') {
                $query->whereIn('action', ['checked_out', 'check_out']);
            } else {
                $query->where('action', $actionFilter);
            }
        }

        $allLogs = $query->orderByDesc('id')->get();

        // Filter by shift / session
        if ($sessionFilter === 'daytime') {
            $logs = $allLogs->filter(function ($log) use ($daytimeStart, $daytimeEnd) {
                $t = $log->created_at ? $log->created_at->format('H:i:s') : '00:00:00';
                return $t >= $daytimeStart && $t < $daytimeEnd;
            })->values();
        } elseif ($sessionFilter === 'nighttime' || $sessionFilter === 'overnight') {
            $logs = $allLogs->filter(function ($log) use ($daytimeStart, $daytimeEnd) {
                $t = $log->created_at ? $log->created_at->format('H:i:s') : '00:00:00';
                return $t < $daytimeStart || $t >= $daytimeEnd;
            })->values();
        } else {
            $logs = $allLogs;
        }

        // Metrics calculations
        $totalCollections = (float) $logs->sum('payment_amount');
        $checkInsCount = $logs->where('action', 'checked_in')->count();
        $checkOutsCount = $logs->filter(fn($l) => in_array($l->action, ['checked_out', 'check_out']))->count();

        // Unique reservations handled and guest headcount
        $handledReservations = $logs->pluck('reservation')->filter()->unique('id');
        $totalReservationsHandled = $handledReservations->count();
        $totalGuestsHandled = $handledReservations->sum('number_of_guests');

        // Guest demographics from handled reservation records (Gender, Age, Nationality)
        $profiledCustomers = $handledReservations
            ->flatMap(fn ($res) => $res->reservationGuests ?? collect())
            ->map(fn ($rg) => $rg->customer)
            ->filter()
            ->unique('id');

        $demographics = [
            'total' => $profiledCustomers->count(),
            'male' => 0,
            'female' => 0,
            'other_gender' => 0,
            'kids' => 0,      // 0-12
            'teens' => 0,     // 13-17
            'adults' => 0,    // 18-59
            'seniors' => 0,   // 60+
            'unknown_age' => 0,
            'filipino' => 0,
            'foreigner' => 0,
        ];

        foreach ($profiledCustomers as $cust) {
            $g = strtolower(trim((string) ($cust->gender ?? '')));
            if ($g === 'male' || $g === 'm') {
                $demographics['male']++;
            } elseif ($g === 'female' || $g === 'f') {
                $demographics['female']++;
            } else {
                $demographics['other_gender']++;
            }

            if ($cust->age !== null && $cust->age !== '' && is_numeric($cust->age)) {
                $ageVal = (int) $cust->age;
                if ($ageVal <= 12) {
                    $demographics['kids']++;
                } elseif ($ageVal <= 17) {
                    $demographics['teens']++;
                } elseif ($ageVal <= 59) {
                    $demographics['adults']++;
                } else {
                    $demographics['seniors']++;
                }
            } else {
                $demographics['unknown_age']++;
            }

            if ($cust->is_foreigner) {
                $demographics['foreigner']++;
            } else {
                $demographics['filipino']++;
            }
        }

        // Revenue breakdown by category
        $checkInCollections = (float) $logs->where('action', 'checked_in')->sum('payment_amount');

        $damageLogs = $logs->where('action', 'additional_charge_paid');
        $damageChargesCount = $damageLogs->count();
        $damageChargesCollected = (float) $damageLogs->sum('payment_amount');

        $amenityLogs = $logs->where('action', 'added_amenity');
        $amenitiesAddedCount = $amenityLogs->count();
        $amenitiesCollected = (float) $amenityLogs->sum('payment_amount');

        $companionLogs = $logs->where('action', 'companion_added');
        $companionsCount = $companionLogs->count();
        $companionsCollected = (float) $companionLogs->sum('payment_amount');

        $extensionLogs = $logs->where('action', 'reservation_extended');
        $extensionsCount = $extensionLogs->count();
        $extensionsCollected = (float) $extensionLogs->sum('payment_amount');

        $cancelledCount = $logs->where('action', 'cancelled')->count();
        $noShowCount = $logs->where('action', 'no_show')->count();

        // Prepare ledger rows
        $ledgerRows = $logs->map(function ($log) use ($daytimeStart, $daytimeEnd) {
            $res = $log->reservation;
            $resGuests = $res?->reservationGuests ?? collect();
            $guest = $resGuests->firstWhere('is_main_guest', true)?->customer ?? $resGuests->first()?->customer;
            $guestName = $guest ? trim(($guest->first_name ?? '') . ' ' . ($guest->last_name ?? '')) : ($res?->booker_name ?? 'N/A');
            $guestsCount = $res?->number_of_guests ?? 0;

            $customers = $resGuests->map(fn ($rg) => $rg->customer)->filter();
            $demoParts = [];
            if ($customers->isNotEmpty()) {
                $mCount = $customers->filter(fn ($c) => strtolower(trim((string) ($c->gender ?? ''))) === 'male')->count();
                $fCount = $customers->filter(fn ($c) => strtolower(trim((string) ($c->gender ?? ''))) === 'female')->count();
                $oCount = $customers->count() - $mCount - $fCount;
                $genderBits = [];
                if ($mCount > 0) $genderBits[] = "{$mCount}M";
                if ($fCount > 0) $genderBits[] = "{$fCount}F";
                if ($oCount > 0) $genderBits[] = "{$oCount} Other";
                if (!empty($genderBits)) $demoParts[] = implode('/', $genderBits);

                $ages = $customers->pluck('age')->filter(fn ($a) => $a !== null && $a !== '' && is_numeric($a))->map(fn ($a) => (int) $a);
                if ($ages->isNotEmpty()) {
                    $minA = $ages->min();
                    $maxA = $ages->max();
                    $demoParts[] = $minA === $maxA ? "Age {$minA}" : "Ages {$minA}–{$maxA}";
                }

                $forCount = $customers->filter(fn ($c) => (bool) $c->is_foreigner)->count();
                $filCount = $customers->count() - $forCount;
                $natBits = [];
                if ($filCount > 0) $natBits[] = "{$filCount} Filipino";
                if ($forCount > 0) $natBits[] = "{$forCount} Foreigner";
                if (!empty($natBits)) $demoParts[] = implode(', ', $natBits);
            }
            $guestDemographics = !empty($demoParts) ? implode(' • ', $demoParts) : '';

            $timeStr = $log->created_at ? $log->created_at->format('H:i:s') : '00:00:00';
            $sessionTag = ($timeStr >= $daytimeStart && $timeStr < $daytimeEnd) ? 'Daytime' : 'Overnight';

            return [
                'id' => $log->id,
                'timestamp' => $log->created_at ? $log->created_at->format('M d, Y h:i A') : 'N/A',
                'date_raw' => $log->created_at ? $log->created_at->format('Y-m-d') : '',
                'time_raw' => $log->created_at ? $log->created_at->format('h:i A') : '',
                'session_tag' => $sessionTag,
                'action' => $log->action,
                'title' => $log->title ?: ucwords(str_replace('_', ' ', $log->action)),
                'description' => $log->description,
                'reservation_id' => $log->reservation_id,
                'guest_name' => $guestName,
                'guests_count' => $guestsCount,
                'guest_demographics' => $guestDemographics,
                'payment_amount' => (float) $log->payment_amount,
                'formatted_amount' => number_format($log->payment_amount, 2),
                'metadata' => $log->metadata,
            ];
        });

        return view('staff.staff_reports', compact(
            'staffName',
            'staffId',
            'staffEmail',
            'currentSession',
            'preset',
            'filterFrom',
            'filterTo',
            'sessionFilter',
            'actionFilter',
            'totalCollections',
            'checkInsCount',
            'checkOutsCount',
            'totalReservationsHandled',
            'totalGuestsHandled',
            'checkInCollections',
            'damageChargesCount',
            'damageChargesCollected',
            'amenitiesAddedCount',
            'amenitiesCollected',
            'companionsCount',
            'companionsCollected',
            'extensionsCount',
            'extensionsCollected',
            'cancelledCount',
            'noShowCount',
            'ledgerRows',
            'demographics',
            'parkSettings',
            'daytimeHoursFormatted',
            'overnightHoursFormatted'
        ));
    })->name('reports');


    Route::post('/api/reports/ai-analyze', [\App\Http\Controllers\AdminReportAiController::class, 'analyze'])->name('reports.ai_analyze');

    Route::get('/check-ins', function (Request $request) use ($amenityCheckoutAt, $amenityContinuousCheckoutAt, $amenityStartsAt, $reservationCheckoutAt, $computeReservationCheckoutAt, $isAmenitySlotTaken, $formatLocalDate) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return redirect()->route('login');
        }

        $customers = Customer::whereHas('reservationGuests', function ($q) {
            $q->whereNull('checked_out_at')
              ->whereHas('reservation', function ($resQuery) {
                  $resQuery->where('status', 'Checked In')
                           ->whereNotNull('check_in');
              });
        })->with(['reservationGuests' => function ($query) {
            $query->whereNull('checked_out_at')
                  ->whereHas('reservation', function ($resQuery) {
                      $resQuery->where('status', 'Checked In')
                               ->whereNotNull('check_in');
                  })
                  ->with([
                      'reservation' => function ($reservationQuery) {
                          $reservationQuery->with(['reservationAmenities.amenity', 'entranceFee', 'reservationGuests.customer']);
                      },
                      'customer',
                  ]);
        }])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $activeReservations = Reservation::whereNotNull('check_in')
            ->where('status', 'Checked In')
            ->where(function ($query) {
                $query->whereNull('check_out')
                      ->orWhereHas('reservationGuests', function ($q) {
                          $q->whereNull('checked_out_at');
                      });
            })
            ->with(['reservationGuests' => function ($query) {
                $query->with('customer');
            }, 'reservationAmenities.amenity', 'entranceFee'])
            ->orderBy('check_in', 'desc')
            ->get();

        // Time slots that drive the checkout timer. With amenities the amenity
        // rows win; without them the entrance fee's time period is used.
        $reservationTimeSlots = function ($reservation) {
            $slots = $reservation->reservationAmenities
                ->map(fn ($ra) => str_replace([' Aircon', 'Aircon'], '', (string) $ra->pricing_type))
                ->unique()
                ->values()
                ->toArray();

            if (empty($slots) && $reservation->entranceFee?->pricing_type) {
                $slots = [$reservation->entranceFee->pricing_type];
            }

            return $slots;
        };

        // Build a lookup map of all active reservations for the check-in modal.
        // Keep in sync with the reservation count update above in the check-in
        // handler (a GET request must never mutate data).
        $reservationData = $activeReservations->mapWithKeys(function ($reservation) use ($amenityCheckoutAt, $amenityContinuousCheckoutAt, $amenityStartsAt, $computeReservationCheckoutAt, $formatLocalDate) {
            $primaryGuest = $reservation->reservationGuests->firstWhere('is_primary_guest', true);
            $primaryCustomer = $primaryGuest?->customer;

            $checkoutAt = $computeReservationCheckoutAt($reservation);

            return [$reservation->id => [
                'id' => $reservation->id,
                'formatted_id' => $reservation->formatted_id,
                'booker_name' => $reservation->booker_name,
                'check_in' => $reservation->check_in,
                'check_out' => $reservation->check_out,
                'reservation_date' => $formatLocalDate($reservation, 'reservation_date'),
                'end_date' => $formatLocalDate($reservation, 'end_date'),
                'start_slot' => $reservation->start_slot ?? 'Daytime',
                'end_slot' => $reservation->end_slot ?? 'Daytime',
                'total_days' => $reservation->total_days ?? 1,
                'checkout_at' => $checkoutAt?->toIso8601String(),
                'status' => $reservation->status,
                'reservation_type' => $reservation->reservation_type,
                'number_of_guests' => $reservation->number_of_guests,
                'total_amount' => $reservation->total_amount,
                'amount_paid' => $reservation->amount_paid,
                'remaining_balance' => $reservation->remaining_balance,
                'payment_status' => $reservation->payment_status,
                'phone' => $primaryCustomer?->phone ?? $reservation->phone,
                'email' => $primaryCustomer?->email ?? $reservation->email,
                'reservation_guests' => $reservation->reservationGuests->map(function ($guestEntry) {
                    $customer = $guestEntry->customer;
                    return [
                        'id' => $guestEntry->id,
                        'customer_id' => $customer?->id,
                        'amenity_id' => $guestEntry->amenity_id,
                        'is_primary_guest' => (bool) $guestEntry->is_primary_guest,
                        'has_pool_access' => (bool) $guestEntry->has_pool_access,
                        'checked_out_at' => $guestEntry->checked_out_at,
                        'customer' => [
                            'first_name' => $customer?->first_name,
                            'middle_name' => $customer?->middle_name,
                            'last_name' => $customer?->last_name,
                            'age' => $customer?->age,
                            'gender' => $customer?->gender,
                            'is_foreigner' => (bool) ($customer?->is_foreigner ?? false),
                            'phone' => $customer?->phone,
                            'email' => $customer?->email,
                        ],
                    ];
                })->values(),
                'reservation_amenities' => $reservation->reservationAmenities->map(function ($amenity) use ($amenityCheckoutAt, $amenityContinuousCheckoutAt, $amenityStartsAt, $reservation, $formatLocalDate) {
                    $raStartDate = $formatLocalDate($amenity, 'start_date') ?: $formatLocalDate($reservation, 'reservation_date');
                    $raEndDate = $formatLocalDate($amenity, 'end_date') ?: ($formatLocalDate($reservation, 'end_date') ?: $raStartDate);
                    $raStartSlot = $amenity->start_slot ?: ($reservation->start_slot ?: 'Daytime');
                    $raEndSlot = $amenity->end_slot ?: ($reservation->end_slot ?: $amenity->pricing_type ?: 'Daytime');

                    if ($amenity->start_date || $amenity->end_date || $reservation->end_date || ($reservation->total_days && $reservation->total_days > 1)) {
                        $amCheckoutAt = $amenityContinuousCheckoutAt($raEndDate, $raEndSlot);
                    } else {
                        $amCheckoutAt = $amenityCheckoutAt($raStartDate, $amenity->pricing_type ?: $raEndSlot);
                    }

                    $amStartsAt = $amenityStartsAt($raStartDate, $raStartSlot);

                    return [
                        'id' => $amenity->id,
                        'amenity_name' => $amenity->amenity?->amenities_name ?? ($amenity->amenity_id ?? 'Unknown'),
                        'pricing_type' => $amenity->pricing_type,
                        'price' => $amenity->price_at_booking ?? 0,
                        'price_at_booking' => $amenity->price_at_booking ?? 0,
                        'quantity' => $amenity->quantity ?? 1,
                        'amenity_id' => $amenity->amenity_id,
                        'minimum_capacity' => $amenity->amenity?->minimum_capacity,
                        'maximum_capacity' => $amenity->amenity?->maximum_capacity !== null && $amenity->amenity?->maximum_capacity !== '' ? (int) $amenity->amenity->maximum_capacity : null,
                        'additional_per_head' => (float) ($amenity->amenity?->additional_per_head ?? 0),
                        'status' => $amenity->status ?? 'Active',
                        'start_date' => $raStartDate,
                        'end_date' => $raEndDate,
                        'start_slot' => $raStartSlot,
                        'end_slot' => $raEndSlot,
                        'day_slots_count' => $amenity->day_slots_count,
                        'night_slots_count' => $amenity->night_slots_count,
                        'free_entrance' => (bool) ($amenity->amenity?->benefits?->free_entrance ?? false),
                        'free_pool' => (bool) ($amenity->amenity?->benefits?->free_pool ?? false),
                        'is_aircon' => (bool) ($amenity->amenity?->benefits?->is_aircon ?? false),
                        'starts_at' => $amStartsAt?->toIso8601String(),
                        'checkout_at' => $amCheckoutAt?->toIso8601String(),
                    ];
                })->values(),
                'entrance_fee' => $reservation->entranceFee ? [
                    'pricing_type' => $reservation->entranceFee->pricing_type,
                    'total_amount' => (float) $reservation->entranceFee->total_amount,
                    'pool_fee' => (float) $reservation->entranceFee->pool_fee,
                    'adult_count' => $reservation->entranceFee->adult_count,
                    'child_count' => $reservation->entranceFee->child_count,
                ] : null,
                'allow_sms' => (bool) ($reservation->allow_sms ?? true),
                'allow_email' => (bool) ($reservation->allow_email ?? true),
            ]];
        });

        $amenities = Amenity::with(['benefits', 'images'])
            ->where('status', true)
            ->orderBy('amenities_name')
            ->get();

        // Amenities with NO reservation today are the only ones the walk-in
        // picker may offer.
        $today = now()->toDateString();
        $availableAmenityIds = $amenities
            ->filter(fn ($amenity) => ! $isAmenitySlotTaken($amenity->id, $today, 'Daytime') && ! $isAmenitySlotTaken($amenity->id, $today, 'Nighttime'))
            ->pluck('id')
            ->all();

        // Current session (daytime vs nighttime) limits the pickable periods.
        $settings = \App\Models\ParkSetting::first();
        $daytimeStart = $settings ? strtotime((string) ($settings->daytime_start ?? '06:00')) : strtotime('06:00');
        $daytimeEnd = $settings ? strtotime((string) ($settings->daytime_end ?? '18:00')) : strtotime('18:00');
        $nowSeconds = strtotime(now()->format('H:i'));
        $currentPeriod = ($nowSeconds >= $daytimeStart && $nowSeconds < $daytimeEnd) ? 'daytime' : 'nighttime';
        $currentSlotName = $currentPeriod === 'nighttime' ? 'Nighttime' : 'Daytime';

        // Amenities occupied today for the current session (cannot be added mid-stay today)
        $occupiedTodayAmenityIds = $amenities
            ->filter(fn ($amenity) => $isAmenitySlotTaken($amenity->id, $today, $currentSlotName))
            ->pluck('id')
            ->all();

        $guestData = $customers->mapWithKeys(function ($customer) use ($computeReservationCheckoutAt, $formatLocalDate) {
            return [$customer->id => [
                'id' => $customer->id,
                'first_name' => $customer->first_name,
                'middle_name' => $customer->middle_name,
                'last_name' => $customer->last_name,
                'age' => $customer->age,
                'gender' => $customer->gender,
                'is_foreigner' => (bool) $customer->is_foreigner,
                'phone' => $customer->phone,
                'email' => $customer->email,
                'reservation_guests' => $customer->reservationGuests->map(function ($reservationGuest) use ($computeReservationCheckoutAt, $formatLocalDate) {
                    return [
                        'id' => $reservationGuest->id,
                        'checked_out_at' => $reservationGuest->checked_out_at,
                        'is_primary_guest' => (bool) $reservationGuest->is_primary_guest,
                        'has_pool_access' => (bool) $reservationGuest->has_pool_access,
                        'reservation' => $reservationGuest->reservation ? [
                            'id' => $reservationGuest->reservation->id,
                            'reservation_type' => $reservationGuest->reservation->reservation_type,
                            'status' => $reservationGuest->reservation->status,
                            'check_in' => $reservationGuest->reservation->check_in,
                            'booker_name' => $reservationGuest->reservation->booker_name,
                            'reservation_date' => $formatLocalDate($reservationGuest->reservation, 'reservation_date'),
                            'end_date' => $formatLocalDate($reservationGuest->reservation, 'end_date'),
                            'start_slot' => $reservationGuest->reservation->start_slot ?? 'Daytime',
                            'end_slot' => $reservationGuest->reservation->end_slot ?? 'Daytime',
                            'total_days' => $reservationGuest->reservation->total_days ?? 1,
                            'checkout_at' => $computeReservationCheckoutAt($reservationGuest->reservation)?->toIso8601String(),
                            'reservation_amenities' => $reservationGuest->reservation->reservationAmenities->map(function ($reservationAmenity) {
                                return [
                                    'pricing_type' => $reservationAmenity->pricing_type,
                                    'amenity' => [
                                        'amenities_name' => $reservationAmenity->amenity?->amenities_name,
                                    ],
                                ];
                            })->values(),
                            'reservation_guests' => $reservationGuest->reservation->reservationGuests->map(function ($guestEntry) {
                                return [
                                    'is_primary_guest' => (bool) $guestEntry->is_primary_guest,
                                    'has_pool_access' => (bool) $guestEntry->has_pool_access,
                                    'customer' => [
                                        'first_name' => $guestEntry->customer?->first_name,
                                        'last_name' => $guestEntry->customer?->last_name,
                                    ],
                                ];
                            })->values(),
                        ] : null,
                    ];
                })->values(),
            ]];
        });

        // Default sort for check-ins: nearest to checkout first.
        // Overdue / past checkouts and soonest upcoming checkouts come first.
        $activeReservations = $activeReservations->sortBy(function ($reservation) use ($reservationData) {
            $checkoutAtStr = $reservationData[$reservation->id]['checkout_at'] ?? null;
            if (!$checkoutAtStr) {
                return 9999999999;
            }
            return \Carbon\Carbon::parse($checkoutAtStr)->timestamp;
        })->values();

        return view('staff.staff_check_ins', compact('customers', 'guestData', 'amenities', 'activeReservations', 'reservationData', 'availableAmenityIds', 'occupiedTodayAmenityIds', 'currentPeriod', 'currentSlotName', 'settings'));
    })->name('checkins');

    Route::get('/check-ins/lookup', function (Request $request) use ($amenityCheckoutAt, $amenityContinuousCheckoutAt, $amenityStartsAt, $computeReservationCheckoutAt, $formatLocalDate) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $reservationId = $request->query('reservation_id');
        if (! $reservationId) {
            return response()->json(['message' => 'Reservation ID is required'], 422);
        }

        $reservation = Reservation::query()
            ->with(['reservationGuests.customer', 'reservationAmenities.amenity'])
            ->where('id', $reservationId)
            ->first();

        if (! $reservation) {
            return response()->json(['message' => 'Reservation not found.'], 404);
        }

        return response()->json([
            'reservation' => [
                'id' => $reservation->id,
                'booker_name' => $reservation->booker_name,
                'email' => $reservation->email,
                'phone' => $reservation->phone,
                'reservation_date' => $formatLocalDate($reservation, 'reservation_date'),
                'end_date' => $formatLocalDate($reservation, 'end_date'),
                'start_slot' => $reservation->start_slot ?? 'Daytime',
                'end_slot' => $reservation->end_slot ?? 'Daytime',
                'total_days' => $reservation->total_days ?? 1,
                'check_in' => $reservation->check_in,
                'check_out' => $reservation->check_out,
                'checkout_at' => $computeReservationCheckoutAt($reservation)?->toIso8601String(),
                'reservation_type' => $reservation->reservation_type,
                'number_of_guests' => $reservation->number_of_guests,
                'status' => $reservation->status,
                'payment_status' => $reservation->payment_status,
                'total_amount' => $reservation->total_amount,
                'amount_paid' => $reservation->amount_paid,
                'remaining_balance' => $reservation->remaining_balance,
                'reservation_guests' => $reservation->reservationGuests->map(function ($guestEntry) {
                    $customer = $guestEntry->customer;
                    return [
                        'id' => $guestEntry->id,
                        'customer_id' => $guestEntry->customer_id,
                        'is_primary_guest' => (bool) $guestEntry->is_primary_guest,
                        'has_pool_access' => (bool) $guestEntry->has_pool_access,
                        'checked_out_at' => $guestEntry->checked_out_at,
                        'customer' => [
                            'first_name' => $customer?->first_name,
                            'middle_name' => $customer?->middle_name,
                            'last_name' => $customer?->last_name,
                            'age' => $customer?->age,
                            'gender' => $customer?->gender,
                            'is_foreigner' => (bool) ($customer?->is_foreigner ?? false),
                            'phone' => $customer?->phone,
                            'email' => $customer?->email,
                        ],
                    ];
                })->values(),
                'reservation_amenities' => $reservation->reservationAmenities->map(function ($amenity) use ($amenityCheckoutAt, $amenityContinuousCheckoutAt, $amenityStartsAt, $reservation, $formatLocalDate) {
                    $raStartDate = $formatLocalDate($amenity, 'start_date') ?: $formatLocalDate($reservation, 'reservation_date');
                    $raEndDate = $formatLocalDate($amenity, 'end_date') ?: ($formatLocalDate($reservation, 'end_date') ?: $raStartDate);
                    $raStartSlot = $amenity->start_slot ?: ($reservation->start_slot ?: 'Daytime');
                    $raEndSlot = $amenity->end_slot ?: ($reservation->end_slot ?: $amenity->pricing_type ?: 'Daytime');

                    if ($amenity->start_date || $amenity->end_date || $reservation->end_date || ($reservation->total_days && $reservation->total_days > 1)) {
                        $amCheckoutAt = $amenityContinuousCheckoutAt($raEndDate, $raEndSlot);
                    } else {
                        $amCheckoutAt = $amenityCheckoutAt($raStartDate, $amenity->pricing_type ?: $raEndSlot);
                    }

                    $amStartsAt = $amenityStartsAt($raStartDate, $raStartSlot);

                    return [
                        'id' => $amenity->id,
                        'amenity_id' => $amenity->amenity_id,
                        'amenity_name' => $amenity->amenity?->amenities_name,
                        'minimum_capacity' => $amenity->amenity?->minimum_capacity,
                        'maximum_capacity' => $amenity->amenity?->maximum_capacity !== null && $amenity->amenity?->maximum_capacity !== '' ? (int) $amenity->amenity->maximum_capacity : null,
                        'additional_per_head' => (float) ($amenity->amenity?->additional_per_head ?? 0),
                        'pricing_type' => $amenity->pricing_type,
                        'price_at_booking' => $amenity->price_at_booking,
                        'quantity' => $amenity->quantity,
                        'start_date' => $raStartDate,
                        'end_date' => $raEndDate,
                        'start_slot' => $raStartSlot,
                        'end_slot' => $raEndSlot,
                        'day_slots_count' => $amenity->day_slots_count,
                        'night_slots_count' => $amenity->night_slots_count,
                        'starts_at' => $amStartsAt?->toIso8601String(),
                        'checkout_at' => $amCheckoutAt?->toIso8601String(),
                    ];
                })->values(),
            ],
        ]);
    })->name('checkins.lookup');

    Route::get('/records', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return redirect()->route('login');
        }

        // Get all record reservation guests (from Checked Out, No Show, or Cancelled reservations, or with checked_out_at)
        $checkedOutGuests = ReservationGuest::with(['customer', 'reservation' => function ($query) {
            $query->with(['reservationAmenities.amenity', 'reservationGuests.customer']);
        }])
            ->where(function ($query) {
                $query->whereNotNull('checked_out_at')
                    ->orWhereHas('reservation', function ($rq) {
                        $rq->whereIn('status', ['Checked Out', 'No Show', 'Cancelled'])
                            ->orWhereNotNull('check_out');
                    });
            })
            ->whereHas('reservation', function ($rq) {
                $rq->whereNotIn('status', ['Pending']);
            })
            ->get();

        // ── Bulk companion grouping ──────────────────────────────────────────
        $isBulkCompanionName = function (?string $name): bool {
            $name = strtolower(trim((string) $name));
            return str_starts_with($name, 'bulk') || str_contains($name, 'companion');
        };

        // Bulk companions are stored with a midpoint age (6/15/30/65); map it
        // back to the age group the staff picked at check-in.
        $bulkAgeGroupLabel = function ($age): string {
            if ($age === null || $age === '') return 'N/A';
            if (! is_numeric($age)) return (string) $age;
            $age = (int) $age;
            if ($age <= 12) return '0-12';
            if ($age <= 17) return '13-17';
            if ($age <= 59) return '18-59';
            return '60+';
        };

        $bulkGroupMembers = [];
        $regularGuestEntries = collect();

        foreach ($checkedOutGuests as $rg) {
            $customer = $rg->customer;
            if ($customer && $isBulkCompanionName($customer->first_name)) {
                $ageGroup = $bulkAgeGroupLabel($customer->age);
                $gender = strtolower((string) ($customer->gender ?? 'N/A'));
                $nationality = $customer->is_foreigner ? 'Foreigner' : 'Filipino';
                $groupKey = "{$rg->reservation_id}|{$ageGroup}|{$gender}|{$nationality}";
                $bulkGroupMembers[$groupKey][] = $rg;
            } else {
                $regularGuestEntries->push($rg);
            }
        }

        // Normalize a raw datetime (the model returns strings, not Carbon)
        // into an ISO-ish string for sorting and JSON.
        $toDateTimeString = function ($value): ?string {
            if ($value === null || $value === '') return null;
            return \Carbon\Carbon::parse($value)->toDateTimeString();
        };

        $bulkGroups = collect($bulkGroupMembers)->map(function (array $members, string $key) use ($bulkAgeGroupLabel, $toDateTimeString) {
            $first = $members[0];
            $customer = $first->customer;
            $sorted = collect($members)->sortByDesc(fn ($m) => $m->checked_out_at ?: ($m->reservation?->check_out ?: ($m->reservation?->reservation_date ?: $m->created_at)))->values();
            $ageGroup = $bulkAgeGroupLabel($customer->age);
            $gender = $customer->gender ?? 'N/A';
            $nationality = $customer->is_foreigner ? 'Foreigner' : 'Filipino';
            $resStatus = trim((string) ($first->reservation?->status ?? 'Checked Out'));
            $groupStatus = in_array($resStatus, ['No Show', 'no show', 'No show', 'no_show']) ? 'No Show' : (in_array($resStatus, ['Cancelled', 'cancelled', 'Cancel']) ? 'Cancelled' : 'Checked Out');
            $effectiveDate = $sorted->first()?->checked_out_at ?: ($first->reservation?->check_out ?: ($first->reservation?->reservation_date ?: $first->created_at));

            return [
                'key' => $key,
                'reservation_id' => $first->reservation_id,
                'name' => 'Bulk Companions',
                'age_group' => $ageGroup,
                'gender' => $gender,
                'nationality' => $nationality,
                'status' => $groupStatus,
                'count' => count($members),
                'has_pool_access' => collect($members)->contains(fn ($m) => (bool) $m->has_pool_access),
                'pool_access_count' => collect($members)->filter(fn ($m) => (bool) $m->has_pool_access)->count(),
                'checked_out_at' => $toDateTimeString($effectiveDate),
                'members' => $sorted->map(fn ($m) => [
                    'customer_id' => $m->customer_id,
                    'has_pool_access' => (bool) $m->has_pool_access,
                    'check_in' => $toDateTimeString($m->reservation?->check_in),
                    'checked_out_at' => $toDateTimeString($m->checked_out_at),
                ])->all(),
            ];
        })->values();

        // Table rows: regular guest entries + one merged row per bulk group,
        // ordered by most recent activity/check-out.
        $guestRows = $regularGuestEntries
            ->map(fn ($rg) => ['type' => 'guest', 'entry' => $rg])
            ->concat($bulkGroups->map(fn ($group) => ['type' => 'bulk', 'group' => $group]))
            ->sortByDesc(function ($row) use ($toDateTimeString) {
                if ($row['type'] === 'bulk') {
                    return (string) ($row['group']['checked_out_at'] ?? '');
                }
                $entry = $row['entry'];
                $dt = $entry->checked_out_at ?: ($entry->reservation?->check_out ?: ($entry->reservation?->reservation_date ?: $entry->created_at));
                return $dt ? $toDateTimeString($dt) : '';
            })
            ->values();

        $bulkGroupData = $bulkGroups->mapWithKeys(fn ($group) => [$group['key'] => $group]);

        // Get all completed/history reservations with status Checked Out, No Show, or Cancelled
        $checkedOutReservations = Reservation::with([
            'reservationAmenities.amenity',
            'reservationGuests.customer',
            'entranceFee',
            'reservationCharges',
            'rescheduleRequests.approver',
        ])
            ->where(function ($query) {
                $query->whereIn('status', ['Checked Out', 'No Show', 'Cancelled'])
                    ->orWhereNotNull('check_out')
                    ->orWhere(function ($sub) {
                        $sub->whereNotNull('check_in')
                            ->whereHas('reservationGuests')
                            ->whereDoesntHave('reservationGuests', function ($q) {
                                $q->whereNull('checked_out_at');
                            });
                    });
            })
            ->where('status', '!=', 'Pending')
            ->orderByRaw('COALESCE(check_out, reservation_date, created_at) DESC')
            ->get();

        $amenities = Amenity::where('status', true)
            ->orderBy('amenities_name')
            ->get();

        // Summary stats shown at the top of the records page.
        $guestRecordsCount = $checkedOutGuests->count();
        $completedReservationsCount = $checkedOutReservations->count();
        $checkedOutCount = $checkedOutReservations->filter(fn ($r) => in_array($r->status, ['Checked Out', 'Checked in', 'Checked In']) || $r->check_out !== null)->count();
        $noShowCount = $checkedOutReservations->where('status', 'No Show')->count();
        $cancelledCount = $checkedOutReservations->where('status', 'Cancelled')->count();
        $completedRevenue = (float) $checkedOutReservations->sum('amount_paid');
        $uniqueGuestsCount = $checkedOutGuests->pluck('customer_id')->unique()->filter()->count();

        // ── Quick Insights (records dashboard panel) ────────────────────────
        // Average length of stay in nights across completed stays.
        $stayLengths = [];
        foreach ($checkedOutReservations as $res) {
            if ($res->check_in && $res->check_out) {
                $hours = \Carbon\Carbon::parse($res->check_out)->diffInHours(\Carbon\Carbon::parse($res->check_in));
                if ($hours > 0) {
                    $stayLengths[] = $hours / 24;
                }
            }
        }
        $avgLengthOfStay = count($stayLengths) > 0 ? round(array_sum($stayLengths) / count($stayLengths), 1) : 0;

        // Returning guests: customers who appear in 2+ checked-out reservations.
        $reservationCustomerCounts = [];
        foreach ($checkedOutGuests as $rg) {
            if (! $rg->customer_id) continue;
            $reservationCustomerCounts[$rg->customer_id] = ($reservationCustomerCounts[$rg->customer_id] ?? 0) + 1;
        }
        $returningGuests = count(array_filter($reservationCustomerCounts, fn ($count) => $count > 1));
        $returningGuestsPct = $uniqueGuestsCount > 0 ? round(($returningGuests / $uniqueGuestsCount) * 100) : 0;

        // Daily revenue sparkline data for the last 7 days with checked-out stays.
        $revenueSeries = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = \Carbon\Carbon::now()->subDays($i)->format('Y-m-d');
            $dayRevenue = (float) $checkedOutReservations->filter(function ($res) use ($day) {
                $checkoutDate = $res->check_out ? \Carbon\Carbon::parse($res->check_out)->format('Y-m-d') : null;
                return $checkoutDate === $day;
            })->sum('amount_paid');
            $revenueSeries[] = [
                'date' => \Carbon\Carbon::parse($day)->format('M d'),
                'revenue' => $dayRevenue,
            ];
        }

        $guestData = $checkedOutGuests->mapWithKeys(function ($guest) {
            $hasPool = (bool) ($guest->has_pool_access ?? false);
            return [$guest->customer_id => [
                'id' => $guest->customer_id,
                'first_name' => $guest->customer->first_name ?? '',
                'middle_name' => $guest->customer->middle_name ?? '',
                'last_name' => $guest->customer->last_name ?? '',
                'age' => $guest->customer->age ?? '',
                'gender' => $guest->customer->gender ?? '',
                'is_foreigner' => (bool) ($guest->customer->is_foreigner ?? false),
                'email' => $guest->customer->email ?? '',
                'phone' => $guest->customer->phone ?? '',
                'has_pool_access' => $hasPool,
                'reservation_guests' => [[
                    'has_pool_access' => $hasPool,
                    'reservation' => $guest->reservation ? [
                        'id' => $guest->reservation->id,
                        'status' => $guest->reservation->status,
                        'reservation_date' => $guest->reservation->reservation_date,
                        'check_in' => $guest->reservation->check_in,
                        'check_out' => $guest->reservation->check_out,
                        'has_pool_access' => $hasPool,
                        'reservation_amenities' => $guest->reservation->reservationAmenities->map(function ($ra) {
                            return ['amenity' => ['amenities_name' => $ra->amenity?->amenities_name]];
                        })->toArray(),
                        'reservation_guests' => $guest->reservation->reservationGuests->map(function ($rg) {
                            return [
                                'is_primary_guest' => $rg->is_primary_guest,
                                'has_pool_access' => (bool) ($rg->has_pool_access ?? false),
                                'customer' => $rg->customer ? [
                                    'first_name' => $rg->customer->first_name,
                                    'last_name' => $rg->customer->last_name,
                                    'email' => $rg->customer->email,
                                    'phone' => $rg->customer->phone,
                                ] : null,
                            ];
                        })->toArray(),
                    ] : null,
                    'checked_out_at' => $guest->checked_out_at,
                ]],
            ]];
        });

        $formatGroupCheckout = function (array $members, ?string $fallbackCheckout = null): string {
            if (empty($members)) {
                return $fallbackCheckout ? \Carbon\Carbon::parse($fallbackCheckout)->format('M d, Y · h:i A') : 'Completed at checkout';
            }
            $counts = [];
            foreach ($members as $m) {
                $raw = $m['checked_out_at'] ?? $fallbackCheckout;
                $formatted = $raw ? \Carbon\Carbon::parse($raw)->format('M d, Y · h:i A') : 'Completed at checkout';
                $counts[$formatted] = ($counts[$formatted] ?? 0) + 1;
            }
            if (count($counts) <= 1) {
                return !empty($counts) ? (string) array_key_first($counts) : ($fallbackCheckout ? \Carbon\Carbon::parse($fallbackCheckout)->format('M d, Y · h:i A') : 'Completed at checkout');
            }
            $parts = [];
            foreach ($counts as $dateStr => $count) {
                $parts[] = "{$count}x ({$dateStr})";
            }
            return implode(', ', $parts);
        };

        $resIds = $checkedOutReservations->pluck('id')->filter()->all();
        $activityLogs = \App\Models\ActivityLog::with('staff')
            ->whereIn('reservation_id', $resIds)
            ->where(function ($q) {
                $q->whereIn('action', ['checked_in', 'check_in', 'checked_out', 'check_out', 'walkin_created', 'additional_charge_paid', 'companion_added', 'amenity_added', 'cancelled', 'reservation_cancelled', 'refund_processed', 'reservation_refund_processed'])
                  ->orWhereIn('activity_type', ['check_in', 'check_out', 'walkin_created', 'additional_charge_paid', 'companion_added', 'amenity_added', 'online_reservation_created', 'cancelled', 'reservation_cancelled', 'reservation_refund_processed', 'refund'])
                  ->orWhere('payment_amount', '!=', 0);
            })
            ->orderBy('created_at', 'asc')
            ->get()
            ->groupBy('reservation_id');

        $reservationData = $checkedOutReservations->mapWithKeys(function ($reservation) use ($formatGroupCheckout, $activityLogs) {
            $poolFee = (float) ($reservation->entranceFee?->pool_fee ?? 0);
            $poolOption = $reservation->entranceFee?->pool_option ?? 'no_pool';
            $poolAccessCount = (int) ($reservation->entranceFee?->pool_access_count ?? $reservation->reservationGuests->filter(fn($g) => (bool)$g->has_pool_access)->count());

            $companionGuests = $reservation->reservationGuests->filter(fn ($g) => ! $g->is_primary_guest);
            $bulkGroupsForRes = [];
            foreach ($companionGuests as $guest) {
                $customer = $guest->customer;
                $cName = strtolower(trim((string) ($customer->first_name ?? '')));
                $isBulk = str_starts_with($cName, 'bulk') || str_contains($cName, 'companion') || empty($customer?->first_name);
                if ($isBulk && $customer) {
                    $ageGroup = 'Unknown';
                    if (is_numeric($customer->age)) {
                        $age = (int) $customer->age;
                        $ageGroup = $age <= 12 ? '0-12' : ($age <= 17 ? '13-17' : ($age <= 59 ? '18-59' : '60+'));
                    }
                    $gender = $customer->gender ?? 'N/A';
                    $genderLower = strtolower($gender);
                    $nationality = $customer->is_foreigner ? 'Foreigner' : 'Filipino';
                    $key = "{$reservation->id}|{$ageGroup}|{$genderLower}|{$nationality}";
                    if (! isset($bulkGroupsForRes[$key])) {
                        $bulkGroupsForRes[$key] = [
                            'type' => 'bulk',
                            'key' => $key,
                            'name' => 'Bulk Companions',
                            'age_group' => $ageGroup,
                            'gender' => $gender,
                            'nationality' => $nationality,
                            'is_foreigner' => (bool) $customer->is_foreigner,
                            'has_pool_access' => false,
                            'pool_access_count' => 0,
                            'count' => 0,
                            'members' => [],
                        ];
                    }
                    $bulkGroupsForRes[$key]['count']++;
                    if ($guest->has_pool_access) {
                        $bulkGroupsForRes[$key]['has_pool_access'] = true;
                        $bulkGroupsForRes[$key]['pool_access_count']++;
                    }
                    $bulkGroupsForRes[$key]['members'][] = [
                        'customer_id' => $customer->id,
                        'has_pool_access' => (bool) $guest->has_pool_access,
                        'check_in' => $reservation->check_in ? \Carbon\Carbon::parse($reservation->check_in)->toDateTimeString() : null,
                        'checked_out_at' => $guest->checked_out_at ? \Carbon\Carbon::parse($guest->checked_out_at)->toDateTimeString() : null,
                    ];
                }
            }
            foreach ($bulkGroupsForRes as &$bg) {
                $bg['formatted_checkout'] = $formatGroupCheckout($bg['members'], $reservation->check_out);
            }
            unset($bg);

            $allCompMembers = $companionGuests->map(fn ($g) => [
                'customer_id' => $g->customer_id,
                'checked_out_at' => $g->checked_out_at ? \Carbon\Carbon::parse($g->checked_out_at)->toDateTimeString() : null,
            ])->all();
            $companionsCheckoutSummary = count($allCompMembers) > 0 ? $formatGroupCheckout($allCompMembers, $reservation->check_out) : null;

            $logsForRes = $activityLogs->get($reservation->id, collect());

            $checkInLog = $logsForRes->first(function ($l) {
                return in_array($l->action, ['checked_in', 'check_in'], true) || in_array($l->activity_type, ['check_in', 'walkin_created'], true);
            });

            $checkOutLog = $logsForRes->reverse()->first(function ($l) {
                return in_array($l->action, ['checked_out', 'check_out'], true) || $l->activity_type === 'check_out';
            });

            // Find refund request (if any)
            $refundRequest = $reservation->rescheduleRequests
                ? $reservation->rescheduleRequests->first(fn ($r) => $r->isRefund() || $r->status === 'approved' || (float) ($r->refund_amount ?? 0) > 0)
                : null;

            // Find refund and cancellation activity logs
            $refundLog = $logsForRes->first(function ($l) {
                return in_array($l->action, ['refund_processed', 'reservation_refund_processed', 'refund'], true)
                    || in_array($l->activity_type, ['refund_processed', 'reservation_refund_processed', 'refund'], true);
            });

            $cancelLog = $logsForRes->reverse()->first(function ($l) {
                return in_array($l->action, ['cancelled', 'reservation_cancelled'], true)
                    || in_array($l->activity_type, ['cancelled', 'reservation_cancelled'], true);
            });

            $refundedAmount = (float) ($reservation->refunded_amount ?? 0);
            if ($refundedAmount <= 0 && $refundRequest && (float) ($refundRequest->refund_amount ?? 0) > 0) {
                $refundedAmount = (float) $refundRequest->refund_amount;
            }
            if ($refundedAmount <= 0 && $refundLog && abs((float) ($refundLog->payment_amount ?? 0)) > 0) {
                $refundedAmount = abs((float) $refundLog->payment_amount);
            }

            $parkRetainedAmount = (float) ($reservation->amount_paid ?? 0);
            $totalBookingValue = (float) ($reservation->total_amount ?? 0);
            $originalDeposit = round($parkRetainedAmount + $refundedAmount, 2);
            if ($originalDeposit <= 0 && $reservation->reservation_type === 'online' && $totalBookingValue > 0) {
                $originalDeposit = round($totalBookingValue * 0.50, 2);
            }

            // Refund disbursement details
            $refundStaff = $refundRequest?->approver?->name 
                ?: ($refundLog?->staff?->name ?: ($refundLog?->actor_name ?: ($refundLog?->metadata['staff_name'] ?? null)));
            $refundDate = $refundRequest?->refunded_at 
                ? $refundRequest->refunded_at->format('M d, Y · h:i A') 
                : ($refundRequest?->approved_at 
                    ? $refundRequest->approved_at->format('M d, Y · h:i A') 
                    : ($refundLog?->created_at ? $refundLog->created_at->format('M d, Y · h:i A') : null));
            $refundReference = $refundRequest?->refund_reference_number 
                ?: ($refundLog?->metadata['reference_number'] ?? ($refundLog?->metadata['refund_reference_number'] ?? null));
            $refundNotes = $refundRequest?->refund_notes 
                ?: ($refundLog?->metadata['notes'] ?? ($refundLog?->description ?? null));
            $refundProvider = $refundRequest?->ewallet_provider 
                ?: ($refundLog?->metadata['ewallet_provider'] ?? ($reservation->payment_method ?: 'GCash'));
            $refundAccountName = $refundRequest?->ewallet_account_name 
                ?: ($refundLog?->metadata['ewallet_account_name'] ?? $reservation->booker_name);
            $refundAccountNumber = $refundRequest?->ewallet_account_number 
                ?: ($refundLog?->metadata['ewallet_account_number'] ?? $reservation->phone);

            // Cancellation details
            $cancelledStaff = $cancelLog 
                ? ($cancelLog->staff?->name ?: ($cancelLog->actor_name ?: ($cancelLog->metadata['staff_name'] ?? null))) 
                : ($refundStaff ?: null);
            $cancelledAt = $cancelLog?->created_at 
                ? $cancelLog->created_at->format('M d, Y · h:i A') 
                : ($refundDate ?: ($reservation->updated_at ? $reservation->updated_at->format('M d, Y · h:i A') : null));
            $cancellationReason = $cancelLog?->metadata['reason'] 
                ?: ($refundRequest?->reason ?: ($reservation->notes ?: null));

            $checkedInStaff = $checkInLog ? ($checkInLog->staff?->name ?: $checkInLog->actor_name ?: ($checkInLog->metadata['staff_name'] ?? null)) : null;
            $checkedInAt = $checkInLog?->created_at ? $checkInLog->created_at->format('M d, Y · h:i A') : null;

            $checkedOutStaff = $checkOutLog ? ($checkOutLog->staff?->name ?: $checkOutLog->actor_name ?: ($checkOutLog->metadata['staff_name'] ?? null)) : null;
            $checkedOutAt = $checkOutLog?->created_at ? $checkOutLog->created_at->format('M d, Y · h:i A') : null;

            if (!$checkedInStaff && $reservation->check_in) {
                $checkedInStaff = 'Staff User';
                $checkedInAt = \Carbon\Carbon::parse($reservation->check_in)->format('M d, Y · h:i A');
            }

            if (!$checkedOutStaff && ($reservation->check_out || $reservation->status === 'Checked Out')) {
                $checkedOutStaff = 'Staff User';
                $checkedOutAt = $reservation->check_out ? \Carbon\Carbon::parse($reservation->check_out)->format('M d, Y · h:i A') : null;
            }

            $resAmenitiesTotal = $reservation->reservationAmenities->reduce(function ($sum, $a) {
                $price = (float) ($a->subtotal ?? (($a->price_at_booking ?? $a->price ?? 0) * ($a->quantity ?? 1)));
                return $sum + $price;
            }, 0.0);
            $resChargesTotal = (float) $reservation->reservationCharges->sum('amount');
            $resTotalAmount = (float) ($reservation->total_amount ?? 0);
            $derivedEntranceFee = max(0.0, round($resTotalAmount - $resAmenitiesTotal - $poolFee - $resChargesTotal, 2));

            $rawEfTotal = (float) ($reservation->entranceFee?->total_amount ?? 0);
            $rawPoolFee = (float) ($reservation->entranceFee?->pool_fee ?? $poolFee);
            $rawBaseEntrance = max(0.0, round($rawEfTotal - $rawPoolFee, 2));

            $effectiveBaseEntrance = ($derivedEntranceFee > 0)
                ? $derivedEntranceFee
                : ($rawBaseEntrance > 0 ? $rawBaseEntrance : max(0.0, $rawEfTotal));

            $effectiveEntranceTotal = round($effectiveBaseEntrance + $rawPoolFee, 2);

            return [$reservation->id => [
                'id' => $reservation->id,
                'formatted_id' => $reservation->formatted_id,
                'booker_name' => $reservation->booker_name,
                'email' => $reservation->email,
                'phone' => $reservation->phone,
                'checked_in_staff' => $checkedInStaff,
                'checked_in_at' => $checkedInAt,
                'checked_out_staff' => $checkedOutStaff,
                'checked_out_at' => $checkedOutAt,
                'reservation_date' => $reservation->reservation_date ? \Carbon\Carbon::parse($reservation->reservation_date)->toDateTimeString() : null,
                'end_date' => $reservation->end_date ? \Carbon\Carbon::parse($reservation->end_date)->toDateTimeString() : null,
                'start_slot' => $reservation->start_slot ?? 'Daytime',
                'end_slot' => $reservation->end_slot ?? 'Daytime',
                'total_days' => (int) ($reservation->total_days ?? 1),
                'check_in' => $reservation->check_in ? \Carbon\Carbon::parse($reservation->check_in)->toDateTimeString() : null,
                'check_out' => $reservation->check_out ? \Carbon\Carbon::parse($reservation->check_out)->toDateTimeString() : null,
                'number_of_guests' => (int) ($reservation->number_of_guests ?? 1),
                'status' => $reservation->status,
                'reservation_type' => $reservation->reservation_type,
                'total_amount' => (float) ($reservation->total_amount ?? 0),
                'amount_paid' => (float) ($reservation->amount_paid ?? 0),
                'refunded_amount' => $refundedAmount,
                'park_retained_amount' => $parkRetainedAmount,
                'original_deposit' => $originalDeposit,
                'refund_details' => ($refundedAmount > 0 || $refundRequest) ? [
                    'has_refund' => $refundedAmount > 0,
                    'status' => $refundRequest?->status ?? ($refundedAmount > 0 ? 'approved' : 'none'),
                    'refund_amount' => $refundedAmount,
                    'ewallet_provider' => $refundProvider,
                    'ewallet_account_name' => $refundAccountName,
                    'ewallet_account_number' => $refundAccountNumber,
                    'reference_number' => $refundReference,
                    'notes' => $refundNotes,
                    'refunded_at' => $refundDate,
                    'staff_name' => $refundStaff,
                ] : null,
                'cancellation_details' => [
                    'is_cancelled' => in_array(strtolower((string) $reservation->status), ['cancelled', 'cancel'], true),
                    'cancelled_by' => $cancelledStaff,
                    'cancelled_at' => $cancelledAt,
                    'reason' => $cancellationReason,
                ],
                'remaining_balance' => (float) ($reservation->remaining_balance ?? 0),
                'payment_status' => $reservation->payment_status ?? 'Paid',
                'payment_method' => $reservation->payment_method ?? 'Cash',
                'notes' => $reservation->notes,
                'pool_fee' => $poolFee,
                'pool_option' => $poolOption,
                'pool_access_count' => $poolAccessCount,
                'created_at' => $reservation->created_at ? $reservation->created_at->format('M d, Y h:i A') : null,
                'bulk_groups' => array_values($bulkGroupsForRes),
                'companions_checkout_summary' => $companionsCheckoutSummary,
                'entrance_fee' => ($reservation->entranceFee || $effectiveBaseEntrance > 0) ? [
                    'pricing_type' => $reservation->entranceFee->pricing_type ?? ($reservation->start_slot ?? 'Daytime'),
                    'base_entrance_fee' => $effectiveBaseEntrance,
                    'adult_count' => (int) ($reservation->entranceFee->adult_count ?? $reservation->number_of_guests ?? 0),
                    'child_count' => (int) ($reservation->entranceFee->child_count ?? 0),
                    'senior_pwd_count' => (int) ($reservation->entranceFee->senior_pwd_count ?? 0),
                    'additional_guest_fee' => (float) ($reservation->entranceFee->additional_guest_fee ?? 0),
                    'total_entrance_fee' => $effectiveEntranceTotal,
                    'total_amount' => $effectiveEntranceTotal,
                    'pool_fee' => $rawPoolFee,
                    'pool_option' => $reservation->entranceFee->pool_option ?? ($rawPoolFee > 0 ? 'all_paid' : 'no_pool'),
                    'pool_access_count' => (int) ($reservation->entranceFee->pool_access_count ?? $poolAccessCount),
                ] : null,
                'reservation_guests' => $reservation->reservationGuests->map(function ($guest) use ($reservation) {
                    return [
                        'id' => $guest->id,
                        'customer_id' => $guest->customer_id,
                        'is_primary_guest' => (bool) $guest->is_primary_guest,
                        'has_pool_access' => (bool) ($guest->has_pool_access ?? false),
                        'name' => $guest->customer ? trim(($guest->customer->first_name ?? '') . ' ' . ($guest->customer->middle_name ? $guest->customer->middle_name . ' ' : '') . ($guest->customer->last_name ?? '')) : 'Companion',
                        'first_name' => $guest->customer->first_name ?? '',
                        'last_name' => $guest->customer->last_name ?? '',
                        'email' => $guest->customer->email ?? '',
                        'phone' => $guest->customer->phone ?? '',
                        'gender' => $guest->customer->gender ?? 'N/A',
                        'age' => $guest->customer->age ?? 'N/A',
                        'is_foreigner' => (bool) ($guest->customer->is_foreigner ?? false),
                        'checked_out_at' => $guest->checked_out_at ? \Carbon\Carbon::parse($guest->checked_out_at)->toDateTimeString() : null,
                        'check_in' => $reservation->check_in ? \Carbon\Carbon::parse($reservation->check_in)->toDateTimeString() : null,
                    ];
                })->all(),
                'reservation_amenities' => $reservation->reservationAmenities->map(function ($amenity) {
                    $price = (float) ($amenity->price_at_booking ?? $amenity->price ?? 0);
                    $qty = (int) ($amenity->quantity ?? 1);
                    return [
                        'amenity_id' => $amenity->amenity_id,
                        'amenity' => ['amenities_name' => $amenity->amenity?->amenities_name],
                        'amenity_name' => $amenity->amenity?->amenities_name ?? 'Amenity',
                        'pricing_type' => $amenity->pricing_type ?? 'Per Slot',
                        'price_at_booking' => $price,
                        'price' => $price,
                        'quantity' => $qty,
                        'time_slot' => $amenity->time_slot ?? null,
                        'start_time' => $amenity->start_time ?? null,
                        'end_time' => $amenity->end_time ?? null,
                        'subtotal' => (float) ($price * $qty),
                    ];
                })->toArray(),
                'reservation_charges' => $reservation->reservationCharges->map(function ($charge) {
                    return [
                        'id' => $charge->id,
                        'charge_type' => $charge->charge_type ?? 'Extra Charge',
                        'description' => $charge->description ?? 'Additional Fee',
                        'amount' => (float) ($charge->amount ?? 0),
                        'status' => $charge->status ?? 'Paid',
                        'amenity_name' => null,
                        'created_at' => $charge->created_at ? $charge->created_at->format('M d, Y h:i A') : null,
                    ];
                })->toArray(),
                'payment_history' => (function () use ($reservation, $logsForRes, $checkedInStaff, $refundedAmount, $refundProvider, $refundReference, $refundDate, $refundStaff) {
                    $paymentHistory = [];
                    $totalPaid = (float) ($reservation->amount_paid ?? 0);
                    $paymentLogs = $logsForRes->filter(fn ($l) => (float) ($l->payment_amount ?? 0) > 0);
                    $sumLoggedPayments = (float) $paymentLogs->sum('payment_amount');

                    $effectiveDeposit = round($totalPaid + $refundedAmount, 2);

                    if ($reservation->reservation_type === 'online') {
                        $onlineDeposit = round(max(0, $effectiveDeposit - $sumLoggedPayments), 2);
                        if ($onlineDeposit <= 0 && $effectiveDeposit > 0) {
                            $onlineDeposit = $effectiveDeposit;
                        }
                        if ($onlineDeposit > 0) {
                            $paymentHistory[] = [
                                'type' => 'downpayment',
                                'title' => 'Online Booking Downpayment',
                                'description' => 'Advance deposit paid online (' . ($reservation->payment_method ?: 'GCash') . ')',
                                'amount' => $onlineDeposit,
                                'method' => $reservation->payment_method ?: 'Online',
                                'date' => $reservation->created_at ? $reservation->created_at->format('M d, Y · h:i A') : null,
                                'staff_name' => 'Online Gateway',
                            ];
                        }
                    } elseif ($sumLoggedPayments <= 0 && $effectiveDeposit > 0) {
                        $paymentHistory[] = [
                            'type' => 'walkin_payment',
                            'title' => 'Walk-In Payment',
                            'description' => 'Paid at front desk upon check-in',
                            'amount' => $effectiveDeposit,
                            'method' => $reservation->payment_method ?: 'Cash',
                            'date' => $reservation->check_in ? \Carbon\Carbon::parse($reservation->check_in)->format('M d, Y · h:i A') : ($reservation->created_at ? $reservation->created_at->format('M d, Y · h:i A') : null),
                            'staff_name' => $checkedInStaff ?: 'Front Desk',
                        ];
                    }

                    foreach ($paymentLogs as $log) {
                        $actionTitle = match($log->action ?: $log->activity_type) {
                            'checked_in', 'check_in' => 'Check-In Payment (Remaining Balance)',
                            'companion_added' => 'Companion / Entrance Fee Payment',
                            'additional_charge_paid' => $log->title ?: 'Damage / Incidental Fee Payment',
                            'walkin_created' => 'Walk-In Payment',
                            default => $log->title ?: 'Payment Received',
                        };

                        $paymentHistory[] = [
                            'type' => $log->action ?: $log->activity_type,
                            'title' => $actionTitle,
                            'description' => $log->description,
                            'amount' => (float) $log->payment_amount,
                            'method' => $reservation->payment_method ?: 'Cash',
                            'date' => $log->created_at ? $log->created_at->format('M d, Y · h:i A') : null,
                            'staff_name' => $log->staff?->name ?: ($log->actor_name ?: 'Front Desk'),
                        ];
                    }

                    if ($refundedAmount > 0) {
                        $refNote = $refundReference ? " (Ref: {$refundReference})" : "";
                        $paymentHistory[] = [
                            'type' => 'refund',
                            'title' => '50% Cancellation Refund Sent',
                            'description' => 'Disbursed back to guest via ' . ($refundProvider ?: 'GCash') . $refNote,
                            'amount' => -$refundedAmount,
                            'method' => $refundProvider ?: 'GCash',
                            'date' => $refundDate ?: ($reservation->updated_at ? $reservation->updated_at->format('M d, Y · h:i A') : null),
                            'staff_name' => $refundStaff ?: 'Staff User',
                        ];
                    }

                    if (empty($paymentHistory) && $totalPaid > 0) {
                        $paymentHistory[] = [
                            'type' => 'settlement',
                            'title' => 'Total Settled Payment',
                            'description' => 'Recorded payment (' . ($reservation->payment_method ?: 'Cash') . ')',
                            'amount' => $totalPaid,
                            'method' => $reservation->payment_method ?: 'Cash',
                            'date' => $reservation->check_in ? \Carbon\Carbon::parse($reservation->check_in)->format('M d, Y · h:i A') : null,
                            'staff_name' => $checkedInStaff ?: 'Staff',
                        ];
                    }

                    return $paymentHistory;
                })(),
            ]];
        });

        $reservationAmounts = $checkedOutReservations->pluck('amount_paid', 'id')->toArray();

        $staffAccounts = \App\Models\StaffAccount::orderBy('name')->pluck('name')->filter()->all();
        $logStaffNames = $reservationData->pluck('checked_in_staff')
            ->merge($reservationData->pluck('checked_out_staff'))
            ->merge($reservationData->pluck('cancellation_details.cancelled_by'))
            ->merge($reservationData->pluck('refund_details.staff_name'))
            ->filter()->all();
        $staffMembersList = collect(array_merge($staffAccounts, $logStaffNames))
            ->map(fn($n) => trim((string)$n))
            ->filter(fn($n) => !empty($n) && !in_array(strtolower($n), ['n/a', 'none', 'unknown']))
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        return view('staff.staff_records', compact(
            'checkedOutGuests',
            'guestRows',
            'bulkGroupData',
            'checkedOutReservations',
            'guestData',
            'reservationData',
            'reservationAmounts',
            'staffMembersList',
            'amenities',
            'guestRecordsCount',
            'completedReservationsCount',
            'checkedOutCount',
            'noShowCount',
            'cancelledCount',
            'completedRevenue',
            'uniqueGuestsCount',
            'avgLengthOfStay',
            'returningGuests',
            'returningGuestsPct',
            'revenueSeries'
        ));
    })->name('records');

    Route::post('/check-ins/guests', function (Request $request) use ($calculateContinuousSlotsCount, $continuousSlotTimeline, $isAmenityRangeTaken, $isAmenitySlotTaken) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'guest_mode' => ['required', 'in:with_primary,visitors_only'],
            'reservation_type' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'start_slot' => ['nullable', 'in:Daytime,Nighttime'],
            'end_slot' => ['nullable', 'in:Daytime,Nighttime'],
            'total_days' => ['nullable', 'integer', 'min:1'],
            'check_in' => ['nullable', 'date'],
            'time_period' => ['nullable', 'in:daytime,nighttime,daytonight,nighttoday'],
            'entrance_option' => ['nullable', 'string', 'in:all_paid,specific,all_free'],
            'pool_option' => ['nullable', 'string', 'in:no_pool,specific,all_paid,all_free'],
            'include_pool' => ['nullable'],
            'primary_guest' => ['nullable', 'array'],
            'primary_guest.first_name' => ['nullable', 'string', 'max:255'],
            'primary_guest.middle_name' => ['nullable', 'string', 'max:255'],
            'primary_guest.last_name' => ['nullable', 'string', 'max:255'],
            'primary_guest.age' => ['nullable', 'integer', 'min:0'],
            'primary_guest.gender' => ['nullable', 'in:Male,Female'],
            'primary_guest.is_foreigner' => ['nullable', 'boolean'],
            'primary_guest.phone' => ['nullable', 'string', 'max:255'],
            'primary_guest.email' => ['nullable', 'email', 'max:255'],
            'primary_guest.has_pool_access' => ['nullable'],
            'primary_guest.is_free_entrance' => ['nullable'],
            'primary_guest.amenity_id' => ['nullable'],
            'companions' => ['nullable', 'array'],
            // Bulk companions submit empty names (they only carry an age group),
            // so names must be nullable — but stay required when the other name
            // IS present for individually-added companions.
            'companions.*.first_name' => ['nullable', 'required_with:companions.*.last_name', 'string', 'max:255'],
            'companions.*.middle_name' => ['nullable', 'string', 'max:255'],
            'companions.*.last_name' => ['nullable', 'required_with:companions.*.first_name', 'string', 'max:255'],
            'companions.*.age' => ['nullable', 'integer', 'min:0'],
            'companions.*.age_group' => ['nullable', 'string', 'max:255'],
            'companions.*.gender' => ['nullable', 'in:Male,Female'],
            'companions.*.is_foreigner' => ['nullable', 'boolean'],
            'companions.*.phone' => ['nullable', 'string', 'max:255'],
            'companions.*.email' => ['nullable', 'email', 'max:255'],
            'companions.*.has_pool_access' => ['nullable'],
            'companions.*.is_free_entrance' => ['nullable'],
            'companions.*.amenity_id' => ['nullable'],
            'selected_amenities' => ['nullable', 'array'],
            'selected_amenities.*.amenity_id' => ['required', 'string'],
            'selected_amenities.*.start_date' => ['nullable', 'date'],
            'selected_amenities.*.end_date' => ['nullable', 'date'],
            'selected_amenities.*.start_slot' => ['nullable', 'in:Daytime,Nighttime'],
            'selected_amenities.*.end_slot' => ['nullable', 'in:Daytime,Nighttime'],
            'selected_amenities.*.pricing_type' => ['nullable', 'string'],
            'selected_amenities.*.price_at_booking' => ['nullable', 'numeric'],
            'selected_amenities.*.is_aircon' => ['nullable', 'boolean'],
            'selected_amenities.*.quantity' => ['nullable', 'integer', 'min:1'],
            'total_amount' => ['nullable', 'numeric', 'min:0'],
            'allow_sms' => ['nullable'],
            'allow_email' => ['nullable'],
        ]);

        $startDate = $data['start_date'] ?? ($data['check_in'] ?? now()->toDateString());
        $endDate = $data['end_date'] ?? $startDate;
        $startSlot = $data['start_slot'] ?? 'Daytime';
        $endSlot = $data['end_slot'] ?? $startSlot;

        $mainCounts = $calculateContinuousSlotsCount($startDate, $endDate, $startSlot, $endSlot);
        $totalDays = $mainCounts['days_span'];

        // Build timeline set for master reservation bounds
        $masterTimeline = $continuousSlotTimeline($startDate, $endDate, $startSlot, $endSlot);
        $masterKeys = [];
        foreach ($masterTimeline as [$d, $s]) {
            $masterKeys["{$d}_{$s}"] = true;
        }

        $selectedAmenities = $data['selected_amenities'] ?? [];
        $hasAmenities = count($selectedAmenities) > 0;

        $processedAmenities = [];
        $amenityTotal = 0;

        foreach ($selectedAmenities as $item) {
            $amId = $item['amenity_id'] ?? null;
            if (! $amId) continue;

            $amenity = Amenity::find($amId);
            if (! $amenity) {
                return back()->withErrors(['selected_amenities' => "Amenity not found."])->withInput();
            }

            $itemStartDate = $item['start_date'] ?? $startDate;
            $itemEndDate = $item['end_date'] ?? ($itemStartDate ?: $startDate);
            $itemStartSlot = $item['start_slot'] ?? $startSlot;
            $itemEndSlot = $item['end_slot'] ?? $endSlot;

            $itemTimeline = $continuousSlotTimeline($itemStartDate, $itemEndDate, $itemStartSlot, $itemEndSlot);
            if (empty($itemTimeline)) {
                return back()->withErrors(['selected_amenities' => "Invalid date/session range for {$amenity->amenities_name}."])->withInput();
            }

            // Boundary enforcement: check that amenity stay is fully within master reservation bounds
            foreach ($itemTimeline as [$d, $s]) {
                if (! isset($masterKeys["{$d}_{$s}"])) {
                    return back()->withErrors([
                        'selected_amenities' => "The stay range for {$amenity->amenities_name} ({$itemStartDate} {$itemStartSlot} to {$itemEndDate} {$itemEndSlot}) exceeds the walk-in reservation stay window ({$startDate} {$startSlot} to {$endDate} {$endSlot})."
                    ])->withInput();
                }
            }

            // Conflict / availability check
            if ($isAmenityRangeTaken($amId, $itemStartDate, $itemEndDate, $itemStartSlot, $itemEndSlot)) {
                return back()->withErrors([
                    'selected_amenities' => "Amenity {$amenity->amenities_name} is already booked for {$itemStartDate} {$itemStartSlot} to {$itemEndDate} {$itemEndSlot}."
                ])->withInput();
            }

            $itemCounts = $calculateContinuousSlotsCount($itemStartDate, $itemEndDate, $itemStartSlot, $itemEndSlot);
            $hasAircon = ! empty($item['is_aircon']) || str_contains((string) ($item['pricing_type'] ?? ''), 'Aircon') || (bool) ($amenity->benefits?->is_aircon ?? false);

            $dayPrice = (float) ($amenity->daytime_price ?? 0);
            $nightPrice = (float) ($amenity->nighttime_price ?? 0);

            $quantity = max(1, (int) ($item['quantity'] ?? 1));
            $calculatedPrice = (($itemCounts['day_count'] * $dayPrice) + ($itemCounts['night_count'] * $nightPrice)) * $quantity;
            $amenityTotal += $calculatedPrice;

            $pricingType = $itemCounts['days_span'] > 1
                ? "Continuous Stay ({$itemCounts['days_span']}D)" . ($hasAircon ? ' Aircon' : '')
                : (($itemStartSlot === 'Daytime' && $itemEndSlot === 'Nighttime') ? ($hasAircon ? 'DayToNight Aircon' : 'DayToNight') : ($hasAircon ? "{$itemStartSlot} Aircon" : $itemStartSlot));

            $processedAmenities[] = [
                'amenity' => $amenity,
                'amenity_id' => $amenity->id,
                'start_date' => $itemStartDate,
                'end_date' => $itemEndDate,
                'start_slot' => $itemStartSlot,
                'end_slot' => $itemEndSlot,
                'day_slots_count' => $itemCounts['day_count'],
                'night_slots_count' => $itemCounts['night_count'],
                'pricing_type' => $pricingType,
                'price_at_booking' => $calculatedPrice,
                'quantity' => $quantity,
            ];
        }

        $primaryGuestCount = ($data['guest_mode'] === 'with_primary' && ! empty($data['primary_guest'])) ? 1 : 0;
        $companionCount = count($data['companions'] ?? []);
        $guestCount = $primaryGuestCount + $companionCount;

        // Adult/child counts from guest ages (12 and below = child), accounting for free entrance
        $adultCount = 0;
        $childCount = 0;
        $payingAdultCount = 0;
        $payingChildCount = 0;
        if ($primaryGuestCount) {
            $pFree = ! empty($data['primary_guest']['is_free_entrance']);
            $primaryAge = (int) ($data['primary_guest']['age'] ?? 99);
            if ($primaryAge <= 12) {
                $childCount++;
                if (! $pFree) $payingChildCount++;
            } else {
                $adultCount++;
                if (! $pFree) $payingAdultCount++;
            }
        }
        foreach ($data['companions'] ?? [] as $companionData) {
            $cFree = ! empty($companionData['is_free_entrance']);
            // Bulk companions send an age_group (0-12, 13-17, 18-59, 60+) instead of an age
            if (($companionData['age_group'] ?? null) === '0-12') {
                $childCount++;
                if (! $cFree) $payingChildCount++;
            } else {
                $companionAge = (int) ($companionData['age'] ?? 99);
                if ($companionAge <= 12) {
                    $childCount++;
                    if (! $cFree) $payingChildCount++;
                } else {
                    $adultCount++;
                    if (! $cFree) $payingAdultCount++;
                }
            }
        }

        $settings = \App\Models\ParkSetting::first();
        $dayAdult = (float) ($settings->daytime_adult_entrance_fee ?? 0);
        $dayChild = (float) ($settings->daytime_child_entrance_fee ?? 0);
        $nightAdult = (float) ($settings->nighttime_adult_entrance_fee ?? 0);
        $nightChild = (float) ($settings->nighttime_child_entrance_fee ?? 0);

        // Effective period for entrance pricing
        $effectivePeriod = match (true) {
            $mainCounts['night_count'] > 0 && $mainCounts['day_count'] > 0 => 'daytonight',
            $mainCounts['night_count'] > 0 => 'nighttime',
            default => 'daytime',
        };

        if ($effectivePeriod === 'nighttime') {
            $adultRate = $nightAdult;
            $childRate = $nightChild;
        } elseif ($effectivePeriod === 'daytonight') {
            $adultRate = $dayAdult + $nightAdult;
            $childRate = $dayChild + $nightChild;
        } else {
            $adultRate = $dayAdult;
            $childRate = $dayChild;
        }

        // Check if any selected amenity provides free entrance or free pool benefit
        $hasFreeEntrance = false;
        $hasFreePool = false;
        foreach ($processedAmenities as $pAm) {
            $am = $pAm['amenity'];
            if ($am) {
                $benefit = $am->benefit ?? null;
                if (! $benefit && method_exists($am, 'benefits')) {
                    $benefit = $am->benefits;
                }
                if ($benefit) {
                    if (! empty($benefit->free_entrance)) $hasFreeEntrance = true;
                    if (! empty($benefit->free_pool)) $hasFreePool = true;
                }
            }
        }

        $amenityBenefitsMap = [];
        if (! empty($processedAmenities)) {
            $nonChargeable = array_filter($processedAmenities, fn($pAm) => ((float) ($pAm['amenity']->additional_per_head ?? 0)) <= 0);
            $amenityBenefitsMap['all'] = [
                'free_entrance' => collect($nonChargeable)->contains(fn($pAm) => !empty($pAm['amenity']->benefit?->free_entrance)),
                'free_pool' => collect($nonChargeable)->contains(fn($pAm) => !empty($pAm['amenity']->benefit?->free_pool)),
            ];
            foreach ($processedAmenities as $pAm) {
                $amId = (string) $pAm['amenity_id'];
                $benefit = $pAm['amenity']->benefit;
                $amenityBenefitsMap[$amId] = [
                    'free_entrance' => ! empty($benefit->free_entrance),
                    'free_pool' => ! empty($benefit->free_pool),
                ];
            }
        }

        $entranceOption = $data['entrance_option'] ?? 'all_paid';
        $payingAdultCount = 0;
        $payingChildCount = 0;

        if ($primaryGuestCount) {
            $primaryAge = (int) ($data['primary_guest']['age'] ?? 99);
            $primaryIsChild = $primaryAge <= 12;
            $pAmId = (string) ($data['primary_guest']['amenity_id'] ?? '');
            $pHasFreeEnt = ($entranceOption === 'all_free')
                || (!empty($amenityBenefitsMap[$pAmId]['free_entrance']))
                || (!empty($data['primary_guest']['is_free_entrance']));
            if (! $pHasFreeEnt) {
                if ($primaryIsChild) $payingChildCount++; else $payingAdultCount++;
            }
        }

        foreach ($data['companions'] ?? [] as $companionData) {
            $cAmId = (string) ($companionData['amenity_id'] ?? '');
            $cIsChild = ($companionData['age_group'] ?? '') === '0-12' || (isset($companionData['age']) && is_numeric($companionData['age']) && (int) $companionData['age'] <= 12);
            $cHasFreeEnt = ($entranceOption === 'all_free')
                || (!empty($amenityBenefitsMap[$cAmId]['free_entrance']))
                || (!empty($companionData['is_free_entrance']));
            if (! $cHasFreeEnt) {
                if ($cIsChild) $payingChildCount++; else $payingAdultCount++;
            }
        }

        $entranceTotal = ($payingAdultCount * $adultRate) + ($payingChildCount * $childRate);

        // Pool option & pool access determination
        $poolOption = $data['pool_option'] ?? (! empty($data['include_pool']) ? 'all_paid' : 'no_pool');

        $dayPool = (float) ($settings->day_pool_fee ?? 0);
        $nightPool = (float) ($settings->night_pool_fee ?? 0);
        if ($effectivePeriod === 'nighttime') {
            $poolRate = $nightPool;
        } elseif ($effectivePeriod === 'daytonight') {
            $poolRate = $dayPool + $nightPool;
        } else {
            $poolRate = $dayPool;
        }

        $primaryHasPool = false;
        if ($primaryGuestCount) {
            $pAmId = (string) ($data['primary_guest']['amenity_id'] ?? '');
            $pBenefitPool = !empty($amenityBenefitsMap[$pAmId]['free_pool']);
            if ($poolOption === 'all_paid' || $poolOption === 'all_free' || $pBenefitPool) {
                $primaryHasPool = true;
            } elseif ($poolOption === 'specific') {
                $pVal = $data['primary_guest']['has_pool_access'] ?? null;
                $primaryHasPool = in_array($pVal, ['1', 1, true, 'true', 'on'], true);
            }
        }

        $poolCount = $primaryHasPool ? 1 : 0;
        $payingPoolCount = 0;
        if ($primaryHasPool && $poolOption !== 'all_free') {
            $pAmId = (string) ($data['primary_guest']['amenity_id'] ?? '');
            if (empty($amenityBenefitsMap[$pAmId]['free_pool'])) {
                $payingPoolCount++;
            }
        }

        $companionsWithPoolFlags = [];
        foreach ($data['companions'] ?? [] as $cIdx => $companionData) {
            $cAmId = (string) ($companionData['amenity_id'] ?? '');
            $cBenefitPool = !empty($amenityBenefitsMap[$cAmId]['free_pool']);
            $cHasPool = false;
            if ($poolOption === 'all_paid' || $poolOption === 'all_free' || $cBenefitPool) {
                $cHasPool = true;
            } elseif ($poolOption === 'specific') {
                $cVal = $companionData['has_pool_access'] ?? null;
                $cHasPool = in_array($cVal, ['1', 1, true, 'true', 'on'], true);
            }
            if ($cHasPool) {
                $poolCount++;
                if ($poolOption !== 'all_free' && ! $cBenefitPool) {
                    $payingPoolCount++;
                }
            }
            $companionsWithPoolFlags[$cIdx] = $cHasPool;
        }

        $poolFee = round($payingPoolCount * $poolRate, 2);

        // Calculate Additional Per Head fee for amenities exceeding capacity
        $extraHeadTotal = 0;
        if (! empty($processedAmenities)) {
            $defaultAmenityId = count($processedAmenities) === 1 ? (string) $processedAmenities[0]['amenity_id'] : null;
            $amenityGuestCounts = [];

            if ($primaryGuestCount) {
                $pAmId = array_key_exists('amenity_id', $data['primary_guest'] ?? [])
                    ? (string) ($data['primary_guest']['amenity_id'] ?? '')
                    : ($defaultAmenityId ?? '');
                if ($pAmId !== '' && $pAmId !== 'all' && $pAmId !== 'no_amenity') {
                    $amenityGuestCounts[$pAmId] = ($amenityGuestCounts[$pAmId] ?? 0) + 1;
                }
            }

            foreach ($data['companions'] ?? [] as $companionData) {
                $cAmId = array_key_exists('amenity_id', $companionData)
                    ? (string) ($companionData['amenity_id'] ?? '')
                    : ($defaultAmenityId ?? '');
                if ($cAmId !== '' && $cAmId !== 'all' && $cAmId !== 'no_amenity') {
                    $amenityGuestCounts[$cAmId] = ($amenityGuestCounts[$cAmId] ?? 0) + 1;
                }
            }

            foreach ($processedAmenities as $pAm) {
                $am = $pAm['amenity'];
                $maxCap = ($am->maximum_capacity !== null && $am->maximum_capacity !== '') ? (int) $am->maximum_capacity : null;
                $assignedCount = $amenityGuestCounts[(string) $am->id] ?? 0;
                if ($maxCap !== null && $assignedCount > $maxCap) {
                    $excess = $assignedCount - $maxCap;
                    $extraHeadTotal += $excess * (float) ($am->additional_per_head ?? 0);
                }
            }
        }

        // If total_amount was provided from the walk-in checking in form, record that exact total directly
        if (isset($data['total_amount']) && is_numeric($data['total_amount'])) {
            $grandTotal = round((float) $data['total_amount'], 2);
        } else {
            $grandTotal = round($entranceTotal + $poolFee + $amenityTotal + $extraHeadTotal, 2);
        }

        $primaryFirstName = trim((string) ($data['primary_guest']['first_name'] ?? '')) ?: 'Walk-In';
        $primaryLastName = trim((string) ($data['primary_guest']['last_name'] ?? '')) ?: 'Guest';
        $bookerName = trim("{$primaryFirstName} {$primaryLastName}");

        $allowSmsVal = $request->has('allow_sms')
            ? (filter_var($request->input('allow_sms'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true)
            : true;
        $allowEmailVal = $request->has('allow_email')
            ? (filter_var($request->input('allow_email'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true)
            : true;

        $reservation = Reservation::create([
            'booker_name' => $bookerName,
            'phone' => $data['primary_guest']['phone'] ?? '',
            'email' => $data['primary_guest']['email'] ?? '',
            'reservation_date' => $startDate,
            'end_date' => $endDate,
            'start_slot' => $startSlot,
            'end_slot' => $endSlot,
            'total_days' => $totalDays,
            'check_in' => now(),
            'number_of_guests' => $guestCount > 0 ? $guestCount : 1,
            'reservation_type' => $data['reservation_type'] ?? 'walk_in',
            'status' => 'Checked In',
            'total_amount' => $grandTotal,
            'amount_paid' => $grandTotal,
            'remaining_balance' => 0,
            'payment_status' => 'Paid',
            'allow_sms' => $allowSmsVal,
            'allow_email' => $allowEmailVal,
        ]);

        $entrancePricingType = match ($effectivePeriod) {
            'nighttime' => 'Nighttime',
            'daytonight' => 'DayToNight',
            default => 'Daytime',
        };

        $entranceFeeTotal = ($entranceOption === 'all_free' || $hasFreeEntrance) ? 0.0 : round($entranceTotal + $poolFee + $extraHeadTotal, 2);
        if ($hasFreeEntrance && $hasFreePool) {
            $entranceFeeTotal = round($extraHeadTotal, 2);
        }

        \App\Models\ReservationEntranceFee::create([
            'reservation_id' => $reservation->id,
            'pricing_type' => $entrancePricingType,
            'pool_option' => $poolOption,
            'total_amount' => $entranceFeeTotal,
            'pool_fee' => round($poolFee, 2),
            'pool_access_count' => $poolCount,
            'adult_count' => $adultCount,
            'child_count' => $childCount,
        ]);

        $primaryCustomer = null;
        if ($data['guest_mode'] === 'with_primary') {
            $primaryGuestData = $data['primary_guest'] ?? [];
            $primaryEmail = trim((string) ($primaryGuestData['email'] ?? '')) ?: null;
            $primaryPhone = trim((string) ($primaryGuestData['phone'] ?? '')) ?: null;
            $primaryIsForeigner = (bool) ($primaryGuestData['is_foreigner'] ?? false);

            $primaryCustomer = Customer::create([
                'first_name' => $primaryFirstName,
                'middle_name' => $primaryGuestData['middle_name'] ?? null,
                'last_name' => $primaryLastName,
                'age' => $primaryGuestData['age'] ?? null,
                'gender' => $primaryGuestData['gender'] ?? 'Male',
                'is_foreigner' => $primaryIsForeigner,
                'phone' => $primaryPhone,
                'email' => $primaryEmail,
            ]);

            $pAmId = array_key_exists('amenity_id', $primaryGuestData ?? [])
                ? (string) ($primaryGuestData['amenity_id'] ?? '')
                : ($defaultAmenityId ?? '');
            $primaryAmenityId = ($pAmId !== '' && $pAmId !== 'all' && $pAmId !== 'no_amenity') ? $pAmId : null;

            ReservationGuest::create([
                'reservation_id' => $reservation->id,
                'customer_id' => $primaryCustomer->id,
                'is_primary_guest' => true,
                'has_pool_access' => $primaryHasPool,
                'amenity_id' => $primaryAmenityId,
            ]);
        }

        foreach ($data['companions'] ?? [] as $cIdx => $companionData) {
            $companionFirstName = trim((string) ($companionData['first_name'] ?? '')) ?: 'Companion';
            $companionLastName = trim((string) ($companionData['last_name'] ?? '')) ?: 'Guest';
            $companionEmail = trim((string) ($companionData['email'] ?? '')) ?: null;
            $companionPhone = trim((string) ($companionData['phone'] ?? '')) ?: null;
            $companionIsForeigner = (bool) ($companionData['is_foreigner'] ?? false);
            $ageGroupMidpoint = ['0-12' => 6, '13-17' => 15, '18-59' => 30, '60+' => 65];
            $companionAge = $companionData['age'] ?? ($ageGroupMidpoint[$companionData['age_group'] ?? ''] ?? null);

            $companionCustomer = Customer::create([
                'first_name' => $companionFirstName,
                'middle_name' => $companionData['middle_name'] ?? null,
                'last_name' => $companionLastName,
                'age' => $companionAge,
                'gender' => $companionData['gender'] ?? 'Male',
                'is_foreigner' => $companionIsForeigner,
                'phone' => $companionPhone,
                'email' => $companionEmail,
            ]);

            $cAmId = array_key_exists('amenity_id', $companionData)
                ? (string) ($companionData['amenity_id'] ?? '')
                : ($defaultAmenityId ?? '');
            $compAmenityId = ($cAmId !== '' && $cAmId !== 'all' && $cAmId !== 'no_amenity') ? $cAmId : null;

            ReservationGuest::create([
                'reservation_id' => $reservation->id,
                'customer_id' => $companionCustomer->id,
                'is_primary_guest' => false,
                'has_pool_access' => $companionsWithPoolFlags[$cIdx] ?? false,
                'amenity_id' => $compAmenityId,
            ]);
        }

        foreach ($processedAmenities as $pAm) {
            ReservationAmenity::create([
                'reservation_id' => $reservation->id,
                'amenity_id' => $pAm['amenity_id'],
                'start_date' => $pAm['start_date'],
                'end_date' => $pAm['end_date'],
                'start_slot' => $pAm['start_slot'],
                'end_slot' => $pAm['end_slot'],
                'day_slots_count' => $pAm['day_slots_count'],
                'night_slots_count' => $pAm['night_slots_count'],
                'pricing_type' => $pAm['pricing_type'],
                'price_at_booking' => $pAm['price_at_booking'],
                'quantity' => $pAm['quantity'],
                'status' => 'Active',
                'remarks' => 'Walk-in reservation from staff check-ins',
            ]);
        }

        $staffUser = $request->session()->get('auth_user') ?? [];
        $staffName = $staffUser['name'] ?? 'Staff User';
        ActivityLog::log(
            action: 'checked_in',
            activityType: 'walkin_created',
            paymentAmount: (float) $reservation->total_amount,
            title: 'Walk-In Created & Checked In',
            description: "Walk-in reservation #{$reservation->id} ({$reservation->booker_name}, {$reservation->number_of_guests} guests) created and checked in by {$staffName}",
            reservationId: $reservation->id,
            actorName: $staffName,
            actorRole: $staffUser['role'] ?? 'staff',
            staffId: isset($staffUser['id']) && is_numeric($staffUser['id']) ? (int) $staffUser['id'] : null,
            metadata: [
                'total_amount' => $reservation->total_amount,
                'number_of_guests' => $reservation->number_of_guests,
                'staff_name' => $staffName,
            ]
        );

        return redirect()->route('staff.checkins')->with('success', 'Walk-in reservation checked in successfully.');
    })->name('checkins.guests.store');

    Route::post('/checkins/visit-only-check-in', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'guest_mode' => ['required', 'in:visitors_only'],
            'age_type' => ['required', 'in:adult,child'],
            'time_type' => ['required', 'in:daytime,nighttime,daytonight,nighttoday'],
            // Checkboxes send "on" — Laravel's boolean rule rejects it
            'include_pool' => ['required', 'in:on,1,true,0,false'],
            'total_amount' => ['required', 'numeric'],
            'companions' => ['nullable', 'array'],
            'companions.*.first_name' => ['nullable', 'string', 'max:255'],
            'companions.*.middle_name' => ['nullable', 'string', 'max:255'],
            'companions.*.last_name' => ['nullable', 'string', 'max:255'],
            'companions.*.age' => ['nullable', 'string', 'max:255'],
            'companions.*.gender' => ['nullable', 'in:Male,Female'],
            'companions.*.is_foreigner' => ['nullable', 'boolean'],
            'companions.*.phone' => ['nullable', 'string', 'max:255'],
            'companions.*.email' => ['nullable', 'email', 'max:255'],
        ]);

        // Entrance fee based on the main guest's age type + time period.
        $timeTypeToPricing = [
            'daytime' => 'Daytime',
            'nighttime' => 'Nighttime',
            'daytonight' => 'DayToNight',
            'nighttoday' => 'NightToDay',
        ];
        $pricingType = $timeTypeToPricing[$data['time_type']] ?? 'Daytime';

        $settings = \App\Models\ParkSetting::first();
        $isChild = $data['age_type'] === 'child';
        $combined = in_array($data['time_type'], ['daytonight', 'nighttoday'], true);
        if ($data['time_type'] === 'nighttime') {
            $adultRate = (float) ($settings->nighttime_adult_entrance_fee ?? 0);
            $childRate = (float) ($settings->nighttime_child_entrance_fee ?? 0);
        } elseif ($combined) {
            $adultRate = (float) ($settings->daytime_adult_entrance_fee ?? 0) + (float) ($settings->nighttime_adult_entrance_fee ?? 0);
            $childRate = (float) ($settings->daytime_child_entrance_fee ?? 0) + (float) ($settings->nighttime_child_entrance_fee ?? 0);
        } else {
            $adultRate = (float) ($settings->daytime_adult_entrance_fee ?? 0);
            $childRate = (float) ($settings->daytime_child_entrance_fee ?? 0);
        }

        $mainGuestFee = $isChild ? $childRate : $adultRate;
        $companionEntrance = 0;
        $childCount = $isChild ? 1 : 0;
        $adultCount = $isChild ? 0 : 1;
        foreach ($data['companions'] ?? [] as $companionData) {
            $compAge = (int) ($companionData['age'] ?? 99);
            if ($compAge <= 12) {
                $companionEntrance += $childRate;
                $childCount++;
            } else {
                $companionEntrance += $adultRate;
                $adultCount++;
            }
        }

        $poolFee = 0;
        if (! empty($data['include_pool'])) {
            $dayPool = (float) ($settings->day_pool_fee ?? 0);
            $nightPool = (float) ($settings->night_pool_fee ?? 0);
            if ($data['time_type'] === 'nighttime') {
                $poolFee = $nightPool;
            } elseif ($combined) {
                $poolFee = $dayPool + $nightPool;
            } else {
                $poolFee = $dayPool;
            }
        }

        if (isset($data['total_amount']) && is_numeric($data['total_amount'])) {
            $entranceTotal = round((float) $data['total_amount'], 2);
        } else {
            $entranceTotal = round($mainGuestFee + $companionEntrance + $poolFee, 2);
        }

        // Create a reservation for visit-only (without amenities)
        $reservation = Reservation::create([
            'booker_name' => 'Visit Only Guest',
            'phone' => '',
            'email' => '',
            'reservation_date' => now(),
            'check_in' => now(),
            'number_of_guests' => 1 + count($data['companions'] ?? []),
            'reservation_type' => 'walk_in',
            'status' => 'Checked In',
            'total_amount' => $entranceTotal,
            'amount_paid' => $entranceTotal,
            'remaining_balance' => 0,
            'payment_status' => 'Paid',
        ]);

        // Entrance fee lives in its own table — never a fake amenity row.
        \App\Models\ReservationEntranceFee::create([
            'reservation_id' => $reservation->id,
            'pricing_type' => $pricingType,
            'total_amount' => $entranceTotal,
            'pool_fee' => $poolFee,
            'adult_count' => $adultCount,
            'child_count' => $childCount,
        ]);

        // Create main guest record
        $mainGuest = Customer::create([
            'first_name' => 'Visit',
            'middle_name' => 'Only',
            'last_name' => 'Guest',
            'age' => $data['age_type'] === 'adult' ? '18' : '12',
            'gender' => 'Male',
            'is_foreigner' => false,
            'phone' => '',
            'email' => '',
        ]);

        ReservationGuest::create([
            'reservation_id' => $reservation->id,
            'customer_id' => $mainGuest->id,
            'is_primary_guest' => true,
            'checked_out_at' => null,
        ]);

        // Create companion records
        foreach ($data['companions'] ?? [] as $companionData) {
            $companion = Customer::create([
                'first_name' => $companionData['first_name'] ?? '',
                'middle_name' => $companionData['middle_name'] ?? '',
                'last_name' => $companionData['last_name'] ?? '',
                'age' => $companionData['age'] ?? '',
                'gender' => $companionData['gender'] ?? 'Male',
                'is_foreigner' => isset($companionData['is_foreigner']) ? $companionData['is_foreigner'] : false,
                'phone' => $companionData['phone'] ?? '',
                'email' => $companionData['email'] ?? '',
            ]);

            ReservationGuest::create([
                'reservation_id' => $reservation->id,
                'customer_id' => $companion->id,
                'is_primary_guest' => false,
                'checked_out_at' => null,
            ]);
        }

        $staffName = $user['name'] ?? 'Staff User';
        ActivityLog::log(
            action: 'checked_in',
            activityType: 'check_in',
            paymentAmount: (float) $entranceTotal,
            title: 'Visit-Only Guest Checked In',
            description: "Visit-only reservation #{$reservation->id} ({$reservation->number_of_guests} guests) checked in by {$staffName}",
            reservationId: $reservation->id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: isset($user['id']) && is_numeric($user['id']) ? (int) $user['id'] : null,
            metadata: [
                'total_amount' => $entranceTotal,
                'number_of_guests' => $reservation->number_of_guests,
                'staff_name' => $staffName,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Check-in successful',
            'reservation_id' => $reservation->id,
        ]);
    })->name('checkins.visit-only-check-in');

    Route::post('/reservations/{reservation}/check-in', function (Request $request, Reservation $reservation) use ($formatLocalDate) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Guard: Online reservations that are not scheduled yet cannot be checked in.
        // Check-in opens 1 hour before scheduled start time.
        if (strtolower($reservation->reservation_type ?? '') === 'online') {
            $parkSettings = \App\Models\ParkSetting::first();
            $startSlot = strtolower($reservation->start_slot ?? 'daytime');
            $startTimeStr = str_contains($startSlot, 'night')
                ? ($parkSettings?->nighttime_start ?? '18:00')
                : ($parkSettings?->daytime_start ?? '08:00');

            $startTimeFormatted = substr($startTimeStr, 0, 5);
            $resDateStr = $formatLocalDate ? $formatLocalDate($reservation, 'reservation_date') : substr((string) ($reservation->reservation_date ?? ''), 0, 10);
            if ($resDateStr) {
                try {
                    $todayDate = now(config('app.timezone', 'Asia/Manila'))->toDateString();
                    if ($resDateStr < $todayDate) {
                        return response()->json([
                            'message' => 'Cannot check in: this reservation date has already passed.',
                        ], 422);
                    }

                    $scheduledStart = \Carbon\Carbon::parse("{$resDateStr} {$startTimeFormatted}", config('app.timezone', 'Asia/Manila'));
                    $earliestCheckIn = $scheduledStart->copy()->subHour();
                    if (now(config('app.timezone', 'Asia/Manila'))->lessThan($earliestCheckIn)) {
                        $formattedEarliest = $earliestCheckIn->format('M j, Y · g:i A');
                        return response()->json([
                            'message' => "This reservation is not scheduled yet. Check-in opens 1 hour before the scheduled time ({$formattedEarliest}).",
                        ], 422);
                    }
                } catch (\Throwable $e) {
                    // proceed on parse error
                }
            }
        }

        $data = $request->validate([
            'guest_mode' => ['required', 'in:with_primary,visitors_only'],
            'primary_guest_id' => ['nullable', 'integer', 'exists:customers,id'],
            'primary_guest' => ['nullable', 'array'],
            'primary_guest.first_name' => ['nullable', 'string', 'max:255'],
            'primary_guest.middle_name' => ['nullable', 'string', 'max:255'],
            'primary_guest.last_name' => ['nullable', 'string', 'max:255'],
            'primary_guest.age' => ['nullable', 'max:255'],
            'primary_guest.gender' => ['nullable', 'in:Male,Female'],
            'primary_guest.is_foreigner' => ['nullable', 'boolean'],
            'primary_guest.phone' => ['nullable', 'string', 'max:255'],
            'primary_guest.email' => ['nullable', 'email', 'max:255'],
            'primary_guest.has_pool_access' => ['nullable'],
            'primary_guest.amenity_id' => ['nullable'],
            'companions' => ['nullable', 'array'],
            'companions.*.customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'companions.*.first_name' => ['nullable', 'required_with:companions.*.last_name', 'string', 'max:255'],
            'companions.*.middle_name' => ['nullable', 'string', 'max:255'],
            'companions.*.last_name' => ['nullable', 'required_with:companions.*.first_name', 'string', 'max:255'],
            'companions.*.age' => ['nullable', 'max:255'],
            'companions.*.age_group' => ['nullable', 'string', 'max:255'],
            'companions.*.gender' => ['nullable', 'in:Male,Female'],
            'companions.*.is_foreigner' => ['nullable', 'boolean'],
            'companions.*.phone' => ['nullable', 'string', 'max:255'],
            'companions.*.email' => ['nullable', 'email', 'max:255'],
            'companions.*.has_pool_access' => ['nullable'],
            'companions.*.amenity_id' => ['nullable'],
            'entrance_option' => ['nullable', 'in:all_paid,specific,all_free'],
            'pool_option' => ['nullable', 'in:no_pool,specific,all_paid,all_free'],
            'include_pool' => ['nullable'],
            'total_amount_to_pay' => ['nullable', 'numeric', 'min:0'],
            'amount_collected' => ['nullable', 'numeric', 'min:0'],
        ]);

        ReservationGuest::where('reservation_id', $reservation->id)->delete();

        // Check amenity benefits and map by amenity ID
        $resAmenities = $reservation->reservationAmenities()->with('amenity.benefit')->get();
        $amenityBenefitsMap = [];
        $hasAnyFreeEntrance = false;
        $hasAnyFreePool = false;
        foreach ($resAmenities as $ra) {
            $am = $ra->amenity;
            $perHeadFee = (float) ($am->additional_per_head ?? 0);
            $benefit = $am?->benefit;
            $freeEnt = (bool) ($benefit->free_entrance ?? false);
            $freePl = (bool) ($benefit->free_pool ?? false);
            if ($perHeadFee <= 0) {
                if ($freeEnt) $hasAnyFreeEntrance = true;
                if ($freePl) $hasAnyFreePool = true;
            }
            $amId = (string) $ra->amenity_id;
            $amenityBenefitsMap[$amId] = [
                'free_entrance' => $freeEnt,
                'free_pool' => $freePl,
            ];
        }

        $defaultAmenityId = $resAmenities->count() === 1 ? (string) $resAmenities->first()->amenity_id : null;

        // Pool option & pool access determination
        $poolOption = $data['pool_option'] ?? (! empty($data['include_pool']) ? 'all_paid' : 'no_pool');

        $primaryHasPool = false;
        if ($data['guest_mode'] === 'with_primary' && ! empty($data['primary_guest'])) {
            $pAmId = array_key_exists('amenity_id', $data['primary_guest'])
                ? (string) ($data['primary_guest']['amenity_id'] ?? '')
                : ($defaultAmenityId ?? '');
            $pBenefitPool = ($pAmId === 'all') ? $hasAnyFreePool : !empty($amenityBenefitsMap[$pAmId]['free_pool']);
            if ($poolOption === 'all_paid' || $poolOption === 'all_free' || $pBenefitPool) {
                $primaryHasPool = true;
            } elseif ($poolOption === 'specific') {
                $pVal = $data['primary_guest']['has_pool_access'] ?? null;
                $primaryHasPool = in_array($pVal, ['1', 1, true, 'true', 'on'], true);
            }
        }

        $poolCount = $primaryHasPool ? 1 : 0;
        $companionsWithPoolFlags = [];
        foreach ($data['companions'] ?? [] as $cIdx => $companionData) {
            $cAmId = array_key_exists('amenity_id', $companionData)
                ? (string) ($companionData['amenity_id'] ?? '')
                : ($defaultAmenityId ?? '');
            $cBenefitPool = ($cAmId === 'all') ? $hasAnyFreePool : !empty($amenityBenefitsMap[$cAmId]['free_pool']);
            $cHasPool = false;
            if ($poolOption === 'all_paid' || $poolOption === 'all_free' || $cBenefitPool) {
                $cHasPool = true;
            } elseif ($poolOption === 'specific') {
                $cVal = $companionData['has_pool_access'] ?? null;
                $cHasPool = in_array($cVal, ['1', 1, true, 'true', 'on'], true);
            }
            if ($cHasPool) {
                $poolCount++;
            }
            $companionsWithPoolFlags[$cIdx] = $cHasPool;
        }

        if ($poolOption === 'no_pool' && $poolCount > 0) {
            $poolOption = 'specific';
        }

        if ($data['guest_mode'] === 'with_primary' && ! empty($data['primary_guest'])) {
            $primaryGuestData = $data['primary_guest'];
            $primaryFirstName = trim((string) ($primaryGuestData['first_name'] ?? '')) ?: 'Main';
            $primaryLastName = trim((string) ($primaryGuestData['last_name'] ?? '')) ?: 'Guest';
            $primaryEmail = trim((string) ($primaryGuestData['email'] ?? '')) ?: null;
            $primaryPhone = trim((string) ($primaryGuestData['phone'] ?? '')) ?: null;

            $primaryIsForeigner = (bool) ($primaryGuestData['is_foreigner'] ?? false);

            // Always create a fresh customer row per reservation check-in.
            // Matching personal info must not collapse guests across reservations.
            $primaryCustomer = Customer::create([
                'first_name' => $primaryFirstName,
                'middle_name' => $primaryGuestData['middle_name'] ?? null,
                'last_name' => $primaryLastName,
                'age' => $primaryGuestData['age'] ?? null,
                'gender' => $primaryGuestData['gender'] ?? 'Male',
                'is_foreigner' => $primaryIsForeigner,
                'phone' => $primaryPhone,
                'email' => $primaryEmail,
            ]);

            $pAmId = array_key_exists('amenity_id', $primaryGuestData ?? [])
                ? (string) ($primaryGuestData['amenity_id'] ?? '')
                : ($defaultAmenityId ?? '');
            $primaryAmenityId = ($pAmId !== '' && $pAmId !== 'all' && $pAmId !== 'no_amenity') ? $pAmId : null;

            ReservationGuest::create([
                'reservation_id' => $reservation->id,
                'customer_id' => $primaryCustomer->id,
                'is_primary_guest' => true,
                'has_pool_access' => $primaryHasPool,
                'amenity_id' => $primaryAmenityId,
            ]);
        }

        foreach ($data['companions'] ?? [] as $cIdx => $companionData) {
            $companionFirstName = trim((string) ($companionData['first_name'] ?? '')) ?: 'Companion';
            $companionLastName = trim((string) ($companionData['last_name'] ?? '')) ?: 'Guest';
            $companionEmail = trim((string) ($companionData['email'] ?? '')) ?: null;
            $companionPhone = trim((string) ($companionData['phone'] ?? '')) ?: null;
            $companionIsForeigner = (bool) ($companionData['is_foreigner'] ?? false);
            $ageGroupMidpoint = ['0-12' => 6, '13-17' => 15, '18-59' => 30, '60+' => 65];
            $companionAge = $companionData['age'] ?? ($ageGroupMidpoint[$companionData['age_group'] ?? ''] ?? null);

            $companionCustomer = Customer::create([
                'first_name' => $companionFirstName,
                'middle_name' => $companionData['middle_name'] ?? null,
                'last_name' => $companionLastName,
                'age' => $companionAge,
                'gender' => $companionData['gender'] ?? 'Male',
                'is_foreigner' => $companionIsForeigner,
                'phone' => $companionPhone,
                'email' => $companionEmail,
            ]);

            $cAmId = array_key_exists('amenity_id', $companionData)
                ? (string) ($companionData['amenity_id'] ?? '')
                : ($defaultAmenityId ?? '');
            $compAmenityId = ($cAmId !== '' && $cAmId !== 'all' && $cAmId !== 'no_amenity') ? $cAmId : null;

            ReservationGuest::create([
                'reservation_id' => $reservation->id,
                'customer_id' => $companionCustomer->id,
                'is_primary_guest' => false,
                'has_pool_access' => $companionsWithPoolFlags[$cIdx] ?? false,
                'amenity_id' => $compAmenityId,
            ]);
        }

        $adultCount = 0;
        $childCount = 0;
        if ($data['guest_mode'] === 'with_primary' && ! empty($data['primary_guest'])) {
            $primaryAge = (int) ($data['primary_guest']['age'] ?? 99);
            if ($primaryAge <= 12) {
                $childCount++;
            } else {
                $adultCount++;
            }
        }
        foreach ($data['companions'] ?? [] as $companionData) {
            if (($companionData['age_group'] ?? null) === '0-12') {
                $childCount++;
            } else {
                $companionAge = (int) ($companionData['age'] ?? 99);
                if ($companionAge <= 12) {
                    $childCount++;
                } else {
                    $adultCount++;
                }
            }
        }

        $effectivePeriod = 'daytime';
        $hasAmenities = $reservation->reservationAmenities()->exists();
        if ($hasAmenities) {
            $firstAmenityPricingType = $reservation->reservationAmenities()->first()?->pricing_type;
            $amenityPeriodToEntrance = [
                'Daytime' => 'daytime',
                'Daytime Aircon' => 'daytime',
                'Nighttime' => 'nighttime',
                'Nighttime Aircon' => 'nighttime',
                'DayToNight' => 'daytonight',
                'DayToNight Aircon' => 'daytonight',
                'NightToDay' => 'daytonight',
                'NightToDay Aircon' => 'daytonight',
            ];
            $effectivePeriod = $amenityPeriodToEntrance[$firstAmenityPricingType] ?? 'daytime';
        } else {
            $settingsForSession = \App\Models\ParkSetting::first();
            $currentHour = now()->format('H:i');
            $nighttimeStart = $settingsForSession?->nighttime_start ?? '17:00';
            $nighttimeEnd = $settingsForSession?->nighttime_end ?? '06:00';
            if ($nighttimeStart && $nighttimeEnd) {
                if ($nighttimeStart <= $nighttimeEnd) {
                    if ($currentHour >= $nighttimeStart && $currentHour <= $nighttimeEnd) $effectivePeriod = 'nighttime';
                } else {
                    if ($currentHour >= $nighttimeStart || $currentHour <= $nighttimeEnd) $effectivePeriod = 'nighttime';
                }
            }
        }

        $periodPricingTypeMap = [
            'daytime' => 'Daytime',
            'nighttime' => 'Nighttime',
            'daytonight' => 'DayToNight',
        ];
        $storedPricingType = $periodPricingTypeMap[$effectivePeriod] ?? 'Daytime';

        $settings = \App\Models\ParkSetting::first();
        if ($effectivePeriod === 'nighttime') {
            $adultRate = (float) ($settings->nighttime_adult_entrance_fee ?? 0);
            $childRate = (float) ($settings->nighttime_child_entrance_fee ?? 0);
        } elseif ($effectivePeriod === 'daytonight') {
            $adultRate = (float) ($settings->daytime_adult_entrance_fee ?? 0) + (float) ($settings->nighttime_adult_entrance_fee ?? 0);
            $childRate = (float) ($settings->daytime_child_entrance_fee ?? 0) + (float) ($settings->nighttime_child_entrance_fee ?? 0);
        } else {
            $adultRate = (float) ($settings->daytime_adult_entrance_fee ?? 0);
            $childRate = (float) ($settings->daytime_child_entrance_fee ?? 0);
        }


        $entranceOption = $data['entrance_option'] ?? 'all_paid';
        $payingAdultCount = 0;
        $payingChildCount = 0;

        if ($data['guest_mode'] === 'with_primary' && ! empty($data['primary_guest'])) {
            $pAmId = array_key_exists('amenity_id', $data['primary_guest'])
                ? (string) ($data['primary_guest']['amenity_id'] ?? '')
                : ($defaultAmenityId ?? '');
            $pHasFreeEnt = ($entranceOption === 'all_free')
                || (($pAmId === 'all') ? $hasAnyFreeEntrance : !empty($amenityBenefitsMap[$pAmId]['free_entrance']));
            if (! $pHasFreeEnt) {
                $primaryAge = (int) ($data['primary_guest']['age'] ?? 99);
                if ($primaryAge <= 12) {
                    $payingChildCount++;
                } else {
                    $payingAdultCount++;
                }
            }
        }

        foreach ($data['companions'] ?? [] as $companionData) {
            $cAmId = array_key_exists('amenity_id', $companionData)
                ? (string) ($companionData['amenity_id'] ?? '')
                : ($defaultAmenityId ?? '');
            $cHasFreeEnt = ($entranceOption === 'all_free')
                || (($cAmId === 'all') ? $hasAnyFreeEntrance : !empty($amenityBenefitsMap[$cAmId]['free_entrance']));
            if (! $cHasFreeEnt) {
                if (($companionData['age_group'] ?? null) === '0-12' || ((int) ($companionData['age'] ?? 99)) <= 12) {
                    $payingChildCount++;
                } else {
                    $payingAdultCount++;
                }
            }
        }

        $entranceTotal = round(($payingAdultCount * $adultRate) + ($payingChildCount * $childRate), 2);

        $dayPool = (float) ($settings->day_pool_fee ?? 0);
        $nightPool = (float) ($settings->night_pool_fee ?? 0);
        if ($effectivePeriod === 'nighttime') {
            $poolRate = $nightPool;
        } elseif ($effectivePeriod === 'daytonight') {
            $poolRate = $dayPool + $nightPool;
        } else {
            $poolRate = $dayPool;
        }

        $payingPoolCount = 0;
        if ($data['guest_mode'] === 'with_primary' && ! empty($data['primary_guest']) && $primaryHasPool) {
            $pAmId = array_key_exists('amenity_id', $data['primary_guest'])
                ? (string) ($data['primary_guest']['amenity_id'] ?? '')
                : ($defaultAmenityId ?? '');
            $pFreePool = ($pAmId === 'all') ? $hasAnyFreePool : !empty($amenityBenefitsMap[$pAmId]['free_pool']);
            if ($poolOption !== 'all_free' && !$pFreePool) {
                $payingPoolCount++;
            }
        }

        foreach ($data['companions'] ?? [] as $cIdx => $companionData) {
            if (!empty($companionsWithPoolFlags[$cIdx])) {
                $cAmId = array_key_exists('amenity_id', $companionData)
                    ? (string) ($companionData['amenity_id'] ?? '')
                    : ($defaultAmenityId ?? '');
                $cFreePool = ($cAmId === 'all') ? $hasAnyFreePool : !empty($amenityBenefitsMap[$cAmId]['free_pool']);
                if ($poolOption !== 'all_free' && !$cFreePool) {
                    $payingPoolCount++;
                }
            }
        }

        $poolTotal = round($payingPoolCount * $poolRate, 2);

        // Calculate Additional Per Head Fee for amenities exceeding capacity limit
        $extraHeadTotal = 0;
        if ($resAmenities->isNotEmpty()) {
            $defaultAmenityId = $resAmenities->count() === 1 ? (string) $resAmenities->first()->amenity_id : null;
            $amenityGuestCounts = [];

            if ($data['guest_mode'] === 'with_primary' && ! empty($data['primary_guest'])) {
                $pAmId = array_key_exists('amenity_id', $data['primary_guest'])
                    ? (string) ($data['primary_guest']['amenity_id'] ?? '')
                    : ($defaultAmenityId ?? '');
                if ($pAmId !== '' && $pAmId !== 'all' && $pAmId !== 'no_amenity') {
                    $amenityGuestCounts[$pAmId] = ($amenityGuestCounts[$pAmId] ?? 0) + 1;
                }
            }

            foreach ($data['companions'] ?? [] as $companionData) {
                $cAmId = array_key_exists('amenity_id', $companionData)
                    ? (string) ($companionData['amenity_id'] ?? '')
                    : ($defaultAmenityId ?? '');
                if ($cAmId !== '' && $cAmId !== 'all' && $cAmId !== 'no_amenity') {
                    $amenityGuestCounts[$cAmId] = ($amenityGuestCounts[$cAmId] ?? 0) + 1;
                }
            }

            foreach ($resAmenities as $ra) {
                $am = $ra->amenity;
                if (! $am) continue;
                $maxCap = ($am->maximum_capacity !== null && $am->maximum_capacity !== '') ? (int) $am->maximum_capacity : null;
                $assignedCount = $amenityGuestCounts[(string) $am->id] ?? 0;
                if ($maxCap !== null && $assignedCount > $maxCap) {
                    $excess = $assignedCount - $maxCap;
                    $extraHeadTotal += $excess * (float) ($am->additional_per_head ?? 0);
                }
            }
        }

        $grandTotal = round($entranceTotal + $poolTotal + $extraHeadTotal, 2);

        \App\Models\ReservationEntranceFee::updateOrCreate(
            ['reservation_id' => $reservation->id],
            [
                'pricing_type' => $hasAmenities ? null : $storedPricingType,
                'pool_option' => $poolOption,
                'total_amount' => $grandTotal,
                'pool_fee' => $poolTotal,
                'pool_access_count' => $poolCount,
                'adult_count' => $adultCount,
                'child_count' => $childCount,
            ]
        );

        $oldTotal = (float) $reservation->total_amount;
        $oldPaid = (float) $reservation->amount_paid;
        $oldRemainingBalance = (float) $reservation->remaining_balance;
        
        // For online reservations, collect the remaining balance at check-in
        $remainingBalanceCollected = $oldRemainingBalance;

        // Use the exact total to pay shown on the reservation check-in modal if provided
        if (isset($data['total_amount_to_pay']) && is_numeric($data['total_amount_to_pay'])) {
            $amountCollectedAtCounter = round((float) $data['total_amount_to_pay'], 2);
        } elseif (isset($data['amount_collected']) && is_numeric($data['amount_collected'])) {
            $amountCollectedAtCounter = round((float) $data['amount_collected'], 2);
        } else {
            $amountCollectedAtCounter = round($remainingBalanceCollected + $grandTotal, 2);
        }
        
        // Update reservation payment state cleanly without over-charging
        $newTotal = round($oldTotal + $grandTotal, 2);
        $newPaid = round(min($newTotal, $oldPaid + $amountCollectedAtCounter), 2);
        $newRemainingBalance = round(max(0, $newTotal - $newPaid), 2);
        
        $reservationUpdates = [
            'check_in' => now()->toDateTimeString(),
            'status' => 'Checked In',
            'total_amount' => $newTotal,
            'amount_paid' => $newPaid,
            'remaining_balance' => $newRemainingBalance,
            'payment_status' => $newRemainingBalance <= 0 ? 'Paid' : 'Partially Paid',
        ];

        if ($request->has('allow_sms')) {
            $reservationUpdates['allow_sms'] = filter_var($request->input('allow_sms'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true;
        }
        if ($request->has('allow_email')) {
            $reservationUpdates['allow_email'] = filter_var($request->input('allow_email'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? true;
        }

        $reservation->update($reservationUpdates);

        $actualGuestCount = $reservation->reservationGuests()->count();
        if ((int) $reservation->number_of_guests !== $actualGuestCount) {
            $reservation->update(['number_of_guests' => $actualGuestCount]);
        }

        $staffName = $user['name'] ?? 'Staff User';
        
        ActivityLog::log(
            action: 'checked_in',
            activityType: 'check_in',
            paymentAmount: $amountCollectedAtCounter,
            title: 'Guest Checked In',
            description: "Reservation #{$reservation->id} ({$reservation->booker_name}, {$reservation->number_of_guests} guests) checked in by {$staffName}",
            reservationId: $reservation->id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: isset($user['id']) && is_numeric($user['id']) ? (int) $user['id'] : null,
            metadata: [
                'booker_name' => $reservation->booker_name,
                'number_of_guests' => $reservation->number_of_guests,
                'remaining_balance_collected' => $remainingBalanceCollected,
                'entrance_fee' => $grandTotal,
                'total_collected_at_counter' => $amountCollectedAtCounter,
                'staff_name' => $staffName,
            ]
        );

        return response()->json([
            'success' => true,
            'check_in' => $reservation->check_in,
            'status' => $reservation->status,
            'payment_status' => $reservation->payment_status,
            'entrance_fee' => $grandTotal,
            'collected_amount' => $amountCollectedAtCounter,
            'allow_sms' => (bool) ($reservation->allow_sms ?? true),
            'allow_email' => (bool) ($reservation->allow_email ?? true),
        ]);
    })->name('reservations.check-in');

    Route::post('/reservations/{reservation}/privacy-preferences', function (Request $request, Reservation $reservation) {
        $user = $request->session()->get('auth_user');
        if (! $user || ! in_array($user['role'], ['staff', 'admin'], true)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'allow_sms' => ['required', 'boolean'],
            'allow_email' => ['required', 'boolean'],
        ]);

        $reservation->update([
            'allow_sms' => (bool) $validated['allow_sms'],
            'allow_email' => (bool) $validated['allow_email'],
        ]);

        $staffName = $user['name'] ?? 'Staff User';
        ActivityLog::log(
            action: 'updated',
            activityType: 'privacy_preferences_updated',
            title: 'Privacy Preferences Updated',
            description: "Privacy preferences for Reservation #{$reservation->id} updated by {$staffName} (SMS: " . ($reservation->allow_sms ? 'Allowed' : 'Opted Out') . ", Email: " . ($reservation->allow_email ? 'Allowed' : 'Opted Out') . ")",
            reservationId: $reservation->id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: isset($user['id']) && is_numeric($user['id']) ? (int) $user['id'] : null,
            metadata: [
                'allow_sms' => (bool) $reservation->allow_sms,
                'allow_email' => (bool) $reservation->allow_email,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Privacy preferences updated successfully.',
            'allow_sms' => (bool) $reservation->allow_sms,
            'allow_email' => (bool) $reservation->allow_email,
        ]);
    })->name('reservations.privacy-preferences');

    // Add companion(s) — single or bulk — to an already checked-in reservation
    // (from the reservation detail modal on the staff check-ins page).
    Route::post('/reservations/{reservation}/add-companion', function (Request $request, Reservation $reservation) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'companions' => ['required', 'array', 'min:1'],
            // Bulk companions submit empty names (they only carry an age group),
            // so names must be nullable.
            'companions.*.first_name' => ['nullable', 'string', 'max:255'],
            'companions.*.middle_name' => ['nullable', 'string', 'max:255'],
            'companions.*.last_name' => ['nullable', 'string', 'max:255'],
            'companions.*.age' => ['nullable', 'integer', 'min:0'],
            'companions.*.age_group' => ['nullable', 'string', 'max:255'],
            'companions.*.gender' => ['nullable', 'in:Male,Female'],
            'companions.*.is_foreigner' => ['nullable', 'boolean'],
            'companions.*.phone' => ['nullable', 'string', 'max:255'],
            'companions.*.email' => ['nullable', 'email', 'max:255'],
            'companions.*.amenity_id' => ['nullable'],
            'companions.*.pool_access' => ['nullable'],
            'companions.*.has_pool_access' => ['nullable'],
            'companions.*.is_free_entrance' => ['nullable'],
            'companions.*.free_entrance' => ['nullable'],
        ]);

        $statusKey = strtolower((string) $reservation->status);
        if (! in_array($statusKey, ['checked in', 'checked-in', 'checked_in', 'active'], true)) {
            return response()->json(['message' => 'Only checked-in reservations can accept new companions.'], 422);
        }

        $resAmenities = $reservation->reservationAmenities()->with(['amenity.benefits', 'amenity.benefit'])->get();

        // Adult/child counts from the new companions (12 and below = child),
        // accounting for free entrance, plus how many of them get pool access.
        $adultCount = 0;
        $childCount = 0;
        $payingAdultCount = 0;
        $payingChildCount = 0;
        $poolCount = 0;
        $payingPoolCount = 0;
        foreach ($data['companions'] ?? [] as $companionData) {
            $cAmId = !empty($companionData['amenity_id']) ? (string) $companionData['amenity_id'] : null;
            $hasFreeEntrance = false;
            $hasFreePool = false;
            if ($cAmId && $cAmId !== 'no_amenity' && $resAmenities->isNotEmpty()) {
                if ($cAmId === 'all') {
                    foreach ($resAmenities as $ra) {
                        $am = $ra->amenity;
                        $perHead = (float) ($am?->additional_per_head ?? 0);
                        if ($perHead <= 0) {
                            $benefit = $am?->benefits ?? $am?->benefit ?? null;
                            if (!empty($benefit?->free_entrance)) $hasFreeEntrance = true;
                            if (!empty($benefit?->free_pool)) $hasFreePool = true;
                        }
                    }
                } else {
                    $ra = $resAmenities->firstWhere('amenity_id', $cAmId) ?: $resAmenities->firstWhere('id', $cAmId);
                    $am = $ra?->amenity;
                    if ($am) {
                        $benefit = $am->benefits ?? $am->benefit ?? null;
                        if ($benefit) {
                            if (!empty($benefit->free_entrance)) $hasFreeEntrance = true;
                            if (!empty($benefit->free_pool)) $hasFreePool = true;
                        }
                    }
                }
            }

            $wantsPoolExplicit = filter_var($companionData['pool_access'] ?? false, FILTER_VALIDATE_BOOLEAN)
                || filter_var($companionData['has_pool_access'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $wantsPool = $wantsPoolExplicit || $hasFreePool;
            if ($wantsPool) {
                $poolCount++;
                if (! $hasFreePool) {
                    $payingPoolCount++;
                }
            }

            $isFreeEntranceExplicit = filter_var($companionData['is_free_entrance'] ?? false, FILTER_VALIDATE_BOOLEAN)
                || filter_var($companionData['free_entrance'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $cFree = $isFreeEntranceExplicit || $hasFreeEntrance;
            if (($companionData['age_group'] ?? null) === '0-12') {
                $childCount++;
                if (! $cFree) $payingChildCount++;
            } else {
                $companionAge = (int) ($companionData['age'] ?? 99);
                if ($companionAge <= 12) {
                    $childCount++;
                    if (! $cFree) $payingChildCount++;
                } else {
                    $adultCount++;
                    if (! $cFree) $payingAdultCount++;
                }
            }
        }

        // Entrance period: the reservation's stored pricing_type (no amenities)
        // or its first amenity's pricing_type (with amenities).
        $entranceFee = \App\Models\ReservationEntranceFee::where('reservation_id', $reservation->id)->first();
        $pricingType = $entranceFee?->pricing_type;
        $effectivePeriod = match ($pricingType) {
            'Daytime' => 'daytime',
            'Nighttime' => 'nighttime',
            'DayToNight', 'NightToDay' => 'daytonight',
            default => null,
        };
        if (! $effectivePeriod) {
            $amenityPeriodToEntrance = [
                'Daytime' => 'daytime',
                'Daytime Aircon' => 'daytime',
                'Nighttime' => 'nighttime',
                'Nighttime Aircon' => 'nighttime',
                'DayToNight' => 'daytonight',
                'DayToNight Aircon' => 'daytonight',
                'NightToDay' => 'daytonight',
                'NightToDay Aircon' => 'daytonight',
            ];
            $firstAmenityPricingType = $reservation->reservationAmenities()->first()?->pricing_type;
            $effectivePeriod = $amenityPeriodToEntrance[$firstAmenityPricingType] ?? null;
        }
        if (! $effectivePeriod) {
            $slot = $reservation->start_slot ?: $reservation->end_slot;
            $effectivePeriod = match ($slot) {
                'Nighttime' => 'nighttime',
                'DayToNight', 'NightToDay' => 'daytonight',
                default => 'daytime',
            };
        }

        $settings = \App\Models\ParkSetting::first();
        $dayAdult = (float) ($settings->daytime_adult_entrance_fee ?? 0);
        $dayChild = (float) ($settings->daytime_child_entrance_fee ?? 0);
        $nightAdult = (float) ($settings->nighttime_adult_entrance_fee ?? 0);
        $nightChild = (float) ($settings->nighttime_child_entrance_fee ?? 0);

        if ($effectivePeriod === 'nighttime') {
            $adultRate = $nightAdult;
            $childRate = $nightChild;
        } elseif (in_array($effectivePeriod, ['daytonight', 'nighttoday'], true)) {
            $adultRate = $dayAdult + $nightAdult;
            $childRate = $dayChild + $nightChild;
        } else {
            $adultRate = $dayAdult;
            $childRate = $dayChild;
        }

        $newEntranceTotal = round(($payingAdultCount * $adultRate) + ($payingChildCount * $childRate), 2);

        // Pool fee: charged per companion that ticks pool access, priced by
        // the same effective period as the entrance fee (free pool waived by amenity benefit).
        $dayPool = (float) ($settings->day_pool_fee ?? 0);
        $nightPool = (float) ($settings->night_pool_fee ?? 0);
        if ($effectivePeriod === 'nighttime') {
            $poolRate = $nightPool;
        } elseif (in_array($effectivePeriod, ['daytonight', 'nighttoday'], true)) {
            $poolRate = $dayPool + $nightPool;
        } else {
            $poolRate = $dayPool;
        }
        $newPoolTotal = round($payingPoolCount * $poolRate, 2);

        // Additional per head fee if reservation has amenities with limits
        // Only companions explicitly assigned to a specific amenity consume its capacity
        $newExtraHeadFee = 0;
        if ($resAmenities->isNotEmpty()) {
            $amenityCounts = [];
            foreach ($resAmenities as $ra) {
                $amId = (string) ($ra->amenity_id ?: $ra->amenity?->id ?: $ra->id);
                $amenityCounts[$amId] = $reservation->reservationGuests()
                    ->whereNull('checked_out_at')
                    ->where(function ($q) use ($amId, $resAmenities) {
                        $q->where('amenity_id', $amId);
                        if ($resAmenities->count() === 1) {
                            $q->orWhereNull('amenity_id');
                        }
                    })
                    ->count();
            }

            foreach ($data['companions'] ?? [] as $companionData) {
                $cAmId = !empty($companionData['amenity_id']) ? (string) $companionData['amenity_id'] : null;
                if (! $cAmId || $cAmId === 'all' || $cAmId === 'no_amenity') {
                    continue; // "All Availed Amenities (No Extra Head Charge)" or "No amenity": no extra head fee for a specific amenity
                }

                $ra = $resAmenities->firstWhere('amenity_id', $cAmId) ?: $resAmenities->firstWhere('id', $cAmId);
                $am = $ra?->amenity;
                if ($am) {
                    $realAmId = (string) ($ra->amenity_id ?: $am->id);
                    $maxCap = ($am->maximum_capacity !== null && $am->maximum_capacity !== '') ? (int) $am->maximum_capacity : null;
                    $currentCount = $amenityCounts[$realAmId] ?? 0;
                    if ($maxCap !== null && $currentCount >= $maxCap) {
                        $newExtraHeadFee += (float) ($am->additional_per_head ?? 0);
                    }
                    $amenityCounts[$realAmId] = $currentCount + 1;
                }
            }
        }

        $newCompanionTotal = round($newEntranceTotal + $newPoolTotal + $newExtraHeadFee, 2);

        // Create customers + reservation guests (checked-in: no checked_out_at).
        foreach ($data['companions'] ?? [] as $companionData) {
            $companionFirstName = trim((string) ($companionData['first_name'] ?? '')) ?: 'Companion';
            $companionLastName = trim((string) ($companionData['last_name'] ?? '')) ?: 'Guest';
            $companionEmail = trim((string) ($companionData['email'] ?? '')) ?: null;
            $companionPhone = trim((string) ($companionData['phone'] ?? '')) ?: null;
            $companionIsForeigner = (bool) ($companionData['is_foreigner'] ?? false);

            $ageGroupMidpoint = ['0-12' => 6, '13-17' => 15, '18-59' => 30, '60+' => 65];
            $companionAge = $companionData['age'] ?? ($ageGroupMidpoint[$companionData['age_group'] ?? ''] ?? null);

            $companionCustomer = Customer::create([
                'first_name' => $companionFirstName,
                'middle_name' => $companionData['middle_name'] ?? null,
                'last_name' => $companionLastName,
                'age' => $companionAge,
                'gender' => $companionData['gender'] ?? 'Male',
                'is_foreigner' => $companionIsForeigner,
                'phone' => $companionPhone,
                'email' => $companionEmail,
            ]);

            $cAmId = !empty($companionData['amenity_id']) ? (string) $companionData['amenity_id'] : null;
            $targetAmenityId = ($cAmId && $cAmId !== 'all' && $cAmId !== 'no_amenity') ? $cAmId : null;
            if ($targetAmenityId && $resAmenities->isNotEmpty()) {
                $ra = $resAmenities->firstWhere('amenity_id', $targetAmenityId) ?: $resAmenities->firstWhere('id', $targetAmenityId);
                if ($ra && $ra->amenity_id) {
                    $targetAmenityId = (string) $ra->amenity_id;
                }
            }

            $hasFreePool = false;
            if ($cAmId && $cAmId !== 'no_amenity' && $resAmenities->isNotEmpty()) {
                if ($cAmId === 'all') {
                    foreach ($resAmenities as $ra) {
                        $am = $ra->amenity;
                        $benefit = $am?->benefits ?? $am?->benefit ?? null;
                        if (!empty($benefit?->free_pool)) {
                            $hasFreePool = true;
                            break;
                        }
                    }
                } else {
                    $ra = $resAmenities->firstWhere('amenity_id', $cAmId) ?: $resAmenities->firstWhere('id', $cAmId);
                    $am = $ra?->amenity;
                    $benefit = $am?->benefits ?? $am?->benefit ?? null;
                    if (!empty($benefit?->free_pool)) {
                        $hasFreePool = true;
                    }
                }
            }

            ReservationGuest::create([
                'reservation_id' => $reservation->id,
                'customer_id' => $companionCustomer->id,
                'is_primary_guest' => false,
                'has_pool_access' => ! empty($companionData['pool_access']) || ! empty($companionData['has_pool_access']) || $hasFreePool,
                'amenity_id' => $targetAmenityId,
            ]);
        }

        $actualGuestCount = $reservation->reservationGuests()->count();

        // Entrance fee record: keep adult/child counts + pool + total in sync
        // with every companion added (entrance AND pool are re-charged here).
        if ($entranceFee) {
            $entranceFee->update([
                'total_amount' => round((float) $entranceFee->total_amount + $newCompanionTotal, 2),
                'pool_fee' => round((float) $entranceFee->pool_fee + $newPoolTotal, 2),
                'pool_access_count' => ((int) ($entranceFee->pool_access_count ?? 0)) + $poolCount,
                'adult_count' => ((int) $entranceFee->adult_count) + $adultCount,
                'child_count' => ((int) $entranceFee->child_count) + $childCount,
            ]);
        } else {
            \App\Models\ReservationEntranceFee::create([
                'reservation_id' => $reservation->id,
                'pricing_type' => null,
                'pool_option' => $poolCount > 0 ? 'specific' : 'no_pool',
                'total_amount' => $newCompanionTotal,
                'pool_fee' => $newPoolTotal,
                'pool_access_count' => $poolCount,
                'adult_count' => $adultCount,
                'child_count' => $childCount,
            ]);
        }

        // Reservation totals: paid reservations (walk-ins) are settled at the
        // counter; partially-paid ones (online) add to the remaining balance.
        $newTotal = round((float) $reservation->total_amount + $newCompanionTotal, 2);
        $updates = [
            'total_amount' => $newTotal,
            'number_of_guests' => $actualGuestCount,
        ];
        if (strtolower((string) $reservation->payment_status) === 'paid') {
            $updates['amount_paid'] = round((float) $reservation->amount_paid + $newCompanionTotal, 2);
            $updates['remaining_balance'] = 0;
        } else {
            $updates['remaining_balance'] = round((float) $reservation->remaining_balance + $newCompanionTotal, 2);
        }
        $reservation->update($updates);

        $staffName = $user['name'] ?? 'Staff User';
        $addedCount = count($data['companions'] ?? []);
        ActivityLog::log(
            action: 'companion_added',
            activityType: 'companion_added',
            paymentAmount: (float) $newCompanionTotal,
            title: 'Companion(s) Added',
            description: "{$addedCount} companion(s) added to Reservation #{$reservation->id} ({$reservation->booker_name}) by {$staffName}",
            reservationId: $reservation->id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: isset($user['id']) && is_numeric($user['id']) ? (int) $user['id'] : null,
            metadata: [
                'added_count' => $addedCount,
                'new_number_of_guests' => $actualGuestCount,
                'staff_name' => $staffName,
            ]
        );

        $reservation->load(['reservationGuests.customer', 'reservationAmenities.amenity', 'entranceFee']);
        $formattedGuests = $reservation->reservationGuests->map(function ($rg) {
            return [
                'id' => $rg->id,
                'customer_id' => $rg->customer_id,
                'amenity_id' => $rg->amenity_id,
                'is_primary_guest' => (bool) $rg->is_primary_guest,
                'has_pool_access' => (bool) $rg->has_pool_access,
                'checked_out_at' => $rg->checked_out_at,
                'customer' => [
                    'id' => $rg->customer?->id,
                    'first_name' => $rg->customer?->first_name,
                    'middle_name' => $rg->customer?->middle_name,
                    'last_name' => $rg->customer?->last_name,
                    'age' => $rg->customer?->age,
                    'gender' => $rg->customer?->gender,
                    'is_foreigner' => (bool) ($rg->customer?->is_foreigner ?? false),
                    'phone' => $rg->customer?->phone,
                    'email' => $rg->customer?->email,
                ],
            ];
        })->values();

        return response()->json([
            'success' => true,
            'added' => count($data['companions'] ?? []),
            'entrance_fee' => $newEntranceTotal,
            'pool_fee' => $newPoolTotal,
            'extra_head_fee' => $newExtraHeadFee,
            'total_payment' => $newCompanionTotal,
            'number_of_guests' => $actualGuestCount,
            'total_amount' => (float) $reservation->total_amount,
            'amount_paid' => (float) $reservation->amount_paid,
            'remaining_balance' => (float) $reservation->remaining_balance,
            'reservation_guests' => $formattedGuests,
        ]);
    })->name('reservations.add-companion');

    // Calculate companion fee preview before adding to an active checked-in reservation
    Route::post('/reservations/{reservation}/calculate-companion-fee', function (Request $request, Reservation $reservation) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'companions' => ['required', 'array'],
            'companions.*.age' => ['nullable', 'integer', 'min:0'],
            'companions.*.age_group' => ['nullable', 'string', 'max:255'],
            'companions.*.pool_access' => ['nullable'],
            'companions.*.has_pool_access' => ['nullable'],
            'companions.*.is_free_entrance' => ['nullable'],
            'companions.*.free_entrance' => ['nullable'],
            'companions.*.amenity_id' => ['nullable'],
        ]);

        $adultCount = 0;
        $childCount = 0;
        $payingAdultCount = 0;
        $payingChildCount = 0;
        $freeCount = 0;
        $poolCount = 0;
        $payingPoolCount = 0;

        $resAmenities = $reservation->reservationAmenities()->with(['amenity.benefits', 'amenity.benefit'])->get();

        foreach ($data['companions'] ?? [] as $companionData) {
            $cAmId = !empty($companionData['amenity_id']) ? (string) $companionData['amenity_id'] : null;
            $hasFreeEntrance = false;
            $hasFreePool = false;
            if ($cAmId && $cAmId !== 'no_amenity' && $resAmenities->isNotEmpty()) {
                if ($cAmId === 'all') {
                    foreach ($resAmenities as $ra) {
                        $am = $ra->amenity;
                        $perHead = (float) ($am?->additional_per_head ?? 0);
                        if ($perHead <= 0) {
                            $benefit = $am?->benefits ?? $am?->benefit ?? null;
                            if (!empty($benefit?->free_entrance)) $hasFreeEntrance = true;
                            if (!empty($benefit?->free_pool)) $hasFreePool = true;
                        }
                    }
                } else {
                    $ra = $resAmenities->firstWhere('amenity_id', $cAmId) ?: $resAmenities->firstWhere('id', $cAmId);
                    $am = $ra?->amenity;
                    if ($am) {
                        $benefit = $am->benefits ?? $am->benefit ?? null;
                        if ($benefit) {
                            if (!empty($benefit->free_entrance)) $hasFreeEntrance = true;
                            if (!empty($benefit->free_pool)) $hasFreePool = true;
                        }
                    }
                }
            }

            $wantsPoolExplicit = filter_var($companionData['pool_access'] ?? false, FILTER_VALIDATE_BOOLEAN)
                || filter_var($companionData['has_pool_access'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $wantsPool = $wantsPoolExplicit || $hasFreePool;
            if ($wantsPool) {
                $poolCount++;
                if (! $hasFreePool) {
                    $payingPoolCount++;
                }
            }

            $isFreeEntranceExplicit = filter_var($companionData['is_free_entrance'] ?? false, FILTER_VALIDATE_BOOLEAN)
                || filter_var($companionData['free_entrance'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $cFree = $isFreeEntranceExplicit || $hasFreeEntrance;
            if ($cFree) {
                $freeCount++;
            }

            if (($companionData['age_group'] ?? null) === '0-12') {
                $childCount++;
                if (! $cFree) $payingChildCount++;
            } else {
                $companionAge = (int) ($companionData['age'] ?? 99);
                if ($companionAge <= 12) {
                    $childCount++;
                    if (! $cFree) $payingChildCount++;
                } else {
                    $adultCount++;
                    if (! $cFree) $payingAdultCount++;
                }
            }
        }

        $entranceFee = \App\Models\ReservationEntranceFee::where('reservation_id', $reservation->id)->first();
        $pricingType = $entranceFee?->pricing_type;
        $effectivePeriod = match ($pricingType) {
            'Daytime' => 'daytime',
            'Nighttime' => 'nighttime',
            'DayToNight', 'NightToDay' => 'daytonight',
            default => null,
        };
        if (! $effectivePeriod) {
            $amenityPeriodToEntrance = [
                'Daytime' => 'daytime',
                'Daytime Aircon' => 'daytime',
                'Nighttime' => 'nighttime',
                'Nighttime Aircon' => 'nighttime',
                'DayToNight' => 'daytonight',
                'DayToNight Aircon' => 'daytonight',
                'NightToDay' => 'daytonight',
                'NightToDay Aircon' => 'daytonight',
            ];
            $firstAmenityPricingType = $reservation->reservationAmenities()->first()?->pricing_type;
            $effectivePeriod = $amenityPeriodToEntrance[$firstAmenityPricingType] ?? null;
        }
        if (! $effectivePeriod) {
            $slot = $reservation->start_slot ?: $reservation->end_slot;
            $effectivePeriod = match ($slot) {
                'Nighttime' => 'nighttime',
                'DayToNight', 'NightToDay' => 'daytonight',
                default => 'daytime',
            };
        }

        $settings = \App\Models\ParkSetting::first();
        $dayAdult = (float) ($settings->daytime_adult_entrance_fee ?? 0);
        $dayChild = (float) ($settings->daytime_child_entrance_fee ?? 0);
        $nightAdult = (float) ($settings->nighttime_adult_entrance_fee ?? 0);
        $nightChild = (float) ($settings->nighttime_child_entrance_fee ?? 0);

        if ($effectivePeriod === 'nighttime') {
            $adultRate = $nightAdult;
            $childRate = $nightChild;
            $poolRate = (float) ($settings->night_pool_fee ?? 0);
        } elseif (in_array($effectivePeriod, ['daytonight', 'nighttoday'], true)) {
            $adultRate = $dayAdult + $nightAdult;
            $childRate = $dayChild + $nightChild;
            $poolRate = (float) ($settings->day_pool_fee ?? 0) + (float) ($settings->night_pool_fee ?? 0);
        } else {
            $adultRate = $dayAdult;
            $childRate = $dayChild;
            $poolRate = (float) ($settings->day_pool_fee ?? 0);
        }

        $newEntranceTotal = round(($payingAdultCount * $adultRate) + ($payingChildCount * $childRate), 2);
        $newPoolTotal = round($payingPoolCount * $poolRate, 2);

        $newExtraHeadFee = 0;
        $extraHeadCount = 0;
        if ($resAmenities->isNotEmpty()) {
            $amenityCounts = [];
            foreach ($resAmenities as $ra) {
                $amId = (string) ($ra->amenity_id ?: $ra->amenity?->id ?: $ra->id);
                $amenityCounts[$amId] = $reservation->reservationGuests()
                    ->whereNull('checked_out_at')
                    ->where(function ($q) use ($amId, $resAmenities) {
                        $q->where('amenity_id', $amId);
                        if ($resAmenities->count() === 1) {
                            $q->orWhereNull('amenity_id');
                        }
                    })
                    ->count();
            }

            foreach ($data['companions'] ?? [] as $companionData) {
                $cAmId = !empty($companionData['amenity_id']) ? (string) $companionData['amenity_id'] : null;
                if (! $cAmId || $cAmId === 'all' || $cAmId === 'no_amenity') {
                    continue; // "All Availed Amenities (No Extra Head Charge)" or "No amenity": no extra head fee for a specific amenity
                }

                $ra = $resAmenities->firstWhere('amenity_id', $cAmId) ?: $resAmenities->firstWhere('id', $cAmId);
                $am = $ra?->amenity;
                if ($am) {
                    $realAmId = (string) ($ra->amenity_id ?: $am->id);
                    $maxCap = ($am->maximum_capacity !== null && $am->maximum_capacity !== '') ? (int) $am->maximum_capacity : null;
                    $currentCount = $amenityCounts[$realAmId] ?? 0;
                    if ($maxCap !== null && $currentCount >= $maxCap) {
                        $newExtraHeadFee += (float) ($am->additional_per_head ?? 0);
                        $extraHeadCount++;
                    }
                    $amenityCounts[$realAmId] = $currentCount + 1;
                }
            }
        }

        $newCompanionTotal = round($newEntranceTotal + $newPoolTotal + $newExtraHeadFee, 2);

        return response()->json([
            'success' => true,
            'effective_period' => $effectivePeriod,
            'adult_rate' => $adultRate,
            'child_rate' => $childRate,
            'pool_rate' => $poolRate,
            'adult_count' => $adultCount,
            'child_count' => $childCount,
            'paying_adult_count' => $payingAdultCount,
            'paying_child_count' => $payingChildCount,
            'free_count' => $freeCount,
            'pool_count' => $poolCount,
            'paying_pool_count' => $payingPoolCount,
            'extra_head_count' => $extraHeadCount,
            'adult_subtotal' => round($payingAdultCount * $adultRate, 2),
            'child_subtotal' => round($payingChildCount * $childRate, 2),
            'entrance_fee' => $newEntranceTotal,
            'pool_fee' => $newPoolTotal,
            'extra_head_fee' => $newExtraHeadFee,
            'total_payment' => $newCompanionTotal,
        ]);
    })->name('reservations.calculate-companion-fee');

    // Extend / Adjust master stay schedule for an active checked-in reservation
    Route::post('/reservations/{reservation}/extend-stay', function (Request $request, Reservation $reservation) use ($calculateContinuousSlotsCount, $continuousSlotTimeline, $computeReservationCheckoutAt) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $statusKey = strtolower((string) $reservation->status);
        if (! in_array($statusKey, ['checked in', 'checked-in', 'checked_in', 'active'], true)) {
            return response()->json(['message' => 'Only checked-in reservations can have their stay adjusted.'], 422);
        }

        $data = $request->validate([
            'new_end_date' => ['required', 'date'],
            'new_end_slot' => ['required', 'in:Daytime,Nighttime'],
        ]);

        $origStartDate = $reservation->reservation_date ? \Illuminate\Support\Carbon::parse($reservation->reservation_date)->toDateString() : now()->toDateString();
        $origStartSlot = $reservation->start_slot ?? 'Daytime';

        $newEndDate = \Illuminate\Support\Carbon::parse($data['new_end_date'])->toDateString();
        $newEndSlot = $data['new_end_slot'];

        $newTimeline = $continuousSlotTimeline($origStartDate, $newEndDate, $origStartSlot, $newEndSlot);
        if (empty($newTimeline)) {
            return response()->json(['message' => "The new check-out date/session cannot be earlier than the reservation check-in date ({$origStartDate} [{$origStartSlot}])."], 422);
        }

        // Find the latest check-out among all active/booked amenities on this reservation
        $amenities = $reservation->reservationAmenities()
            ->where('status', '!=', 'Completed')
            ->get();
        if ($amenities->isEmpty()) {
            $amenities = $reservation->reservationAmenities()->get();
        }

        $latestAmenityEndDate = null;
        $latestAmenityEndSlot = 'Daytime';
        $latestAmenityTimelineCount = 0;
        $latestAmenityName = null;

        foreach ($amenities as $ra) {
            $amStart = $ra->start_date ? \Illuminate\Support\Carbon::parse($ra->start_date)->toDateString() : $origStartDate;
            $amEnd = $ra->end_date ? \Illuminate\Support\Carbon::parse($ra->end_date)->toDateString() : $amStart;
            $amStartSlot = $ra->start_slot ?? $origStartSlot;
            $amEndSlot = $ra->end_slot ?? 'Daytime';

            $amTimeline = $continuousSlotTimeline($origStartDate, $amEnd, $origStartSlot, $amEndSlot);
            if (count($amTimeline) > $latestAmenityTimelineCount) {
                $latestAmenityTimelineCount = count($amTimeline);
                $latestAmenityEndDate = $amEnd;
                $latestAmenityEndSlot = $amEndSlot;
                $latestAmenityName = $ra->amenity?->amenities_name ?? ($ra->amenity_id ?? 'Amenity');
            }
        }

        if ($latestAmenityTimelineCount > 0 && count($newTimeline) < $latestAmenityTimelineCount) {
            $formattedAmenityDate = \Illuminate\Support\Carbon::parse($latestAmenityEndDate)->format('M d, Y');
            return response()->json([
                'message' => "Cannot step back stay schedule before {$formattedAmenityDate} ({$latestAmenityEndSlot}) because {$latestAmenityName} is booked until that date and session. Amenity durations cannot be decreased."
            ], 422);
        }

        $newCounts = $calculateContinuousSlotsCount($origStartDate, $newEndDate, $origStartSlot, $newEndSlot);

        $reservation->update([
            'end_date' => $newEndDate,
            'end_slot' => $newEndSlot,
            'total_days' => $newCounts['days_span'],
        ]);

        $reservation->refresh();
        $newCheckoutAt = $computeReservationCheckoutAt($reservation);

        $staffName = $user['name'] ?? 'Staff User';
        ActivityLog::log(
            action: 'reservation_extended',
            activityType: 'stay_extended',
            paymentAmount: 0.00,
            title: 'Stay Extended',
            description: "Reservation #{$reservation->id} ({$reservation->booker_name}) extended stay from {$origStartDate} ({$origStartSlot}) to {$newEndDate} ({$newEndSlot}) by {$staffName}",
            reservationId: $reservation->id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: isset($user['id']) && is_numeric($user['id']) ? (int) $user['id'] : null,
            metadata: [
                'orig_start_date' => $origStartDate,
                'orig_start_slot' => $origStartSlot,
                'new_end_date' => $newEndDate,
                'new_end_slot' => $newEndSlot,
                'total_days' => $newCounts['days_span'],
                'staff_name' => $staffName,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Stay schedule updated successfully.',
            'end_date' => $newEndDate,
            'end_slot' => $newEndSlot,
            'total_days' => $newCounts['days_span'],
            'checkout_at' => $newCheckoutAt?->toIso8601String(),
        ]);
    })->name('reservations.extend-stay');

    // Extend an existing active amenity on a checked-in reservation
    Route::post('/reservations/{reservation}/amenities/{reservationAmenity}/extend', function (Request $request, Reservation $reservation, ReservationAmenity $reservationAmenity) use ($calculateContinuousSlotsCount, $continuousSlotTimeline, $isAmenityRangeTaken, $computeReservationCheckoutAt) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $statusKey = strtolower((string) $reservation->status);
        if (! in_array($statusKey, ['checked in', 'checked-in', 'checked_in', 'active'], true)) {
            return response()->json(['message' => 'Only checked-in reservations can extend amenities.'], 422);
        }

        if ($reservationAmenity->reservation_id !== $reservation->id) {
            return response()->json(['message' => 'Amenity does not belong to this reservation.'], 404);
        }

        if ($reservationAmenity->status === 'Completed') {
            return response()->json(['message' => 'Cannot extend an amenity that is already completed/checked out.'], 422);
        }

        $data = $request->validate([
            'new_end_date' => ['required', 'date'],
            'new_end_slot' => ['required', 'in:Daytime,Nighttime'],
        ]);

        $todayStr = now()->toDateString();
        $resStatus = strtolower(trim((string) ($reservation->status ?? '')));
        $isCheckedIn = in_array($resStatus, ['checked in', 'checked-in', 'checked_in', 'active'], true);

        $masterStartDate = $reservation->reservation_date ? \Illuminate\Support\Carbon::parse($reservation->reservation_date)->toDateString() : $todayStr;
        $masterEndDate = $reservation->end_date ? \Illuminate\Support\Carbon::parse($reservation->end_date)->toDateString() : $masterStartDate;
        $masterStartSlot = $reservation->start_slot ?? 'Daytime';
        $masterEndSlot = $reservation->end_slot ?? 'Daytime';

        // 1. If reservation checkout datetime extends past masterEndDate (e.g. overnight stay checkout next morning)
        $computedCheckoutAt = $computeReservationCheckoutAt($reservation);
        if ($computedCheckoutAt && $computedCheckoutAt->toDateString() > $masterEndDate) {
            $masterEndDate = $computedCheckoutAt->toDateString();
            $masterEndSlot = 'Daytime';
        }

        // 2. Single overnight booking (Nighttime to Nighttime on same date) carries over to next day morning
        if ($masterEndSlot === 'Nighttime' && $masterStartDate === $masterEndDate) {
            $nextDate = \Illuminate\Support\Carbon::parse($masterEndDate)->addDay()->toDateString();
            if ($nextDate > $masterEndDate) {
                $masterEndDate = $nextDate;
                $masterEndSlot = 'Daytime';
            }
        }

        // 3. For an active checked-in guest on site, their stay cannot end in the past
        if ($isCheckedIn && $masterEndDate < $todayStr) {
            $masterEndDate = $todayStr;
            $masterEndSlot = ($currentSession === 'Nighttime' || $reservation->end_slot === 'Nighttime') ? 'Nighttime' : 'Daytime';
        }

        if ($isCheckedIn && $masterEndDate === $todayStr && $currentSession === 'Nighttime') {
            $masterEndSlot = 'Nighttime';
        }

        if ($isCheckedIn && $reservation->end_slot === 'Nighttime' && $masterEndDate === $todayStr) {
            $masterEndSlot = 'Nighttime';
        }

        if ($masterEndDate < $masterStartDate) {
            $masterEndDate = $masterStartDate;
        }

        $masterTimeline = $continuousSlotTimeline($masterStartDate, $masterEndDate, $masterStartSlot, $masterEndSlot);
        $masterKeys = [];
        foreach ($masterTimeline as [$d, $s]) {
            $masterKeys["{$d}_{$s}"] = true;
        }

        $amenityStartDate = $reservationAmenity->start_date ? \Illuminate\Support\Carbon::parse($reservationAmenity->start_date)->toDateString() : $masterStartDate;
        $amenityStartSlot = $reservationAmenity->start_slot ?? $masterStartSlot;
        $currentAmenityEndDate = $reservationAmenity->end_date ? \Illuminate\Support\Carbon::parse($reservationAmenity->end_date)->toDateString() : $amenityStartDate;
        $currentAmenityEndSlot = $reservationAmenity->end_slot ?? $amenityStartSlot;

        $newAmenityEndDate = \Illuminate\Support\Carbon::parse($data['new_end_date'])->toDateString();
        $newAmenityEndSlot = $data['new_end_slot'];

        $oldTimeline = $continuousSlotTimeline($amenityStartDate, $currentAmenityEndDate, $amenityStartSlot, $currentAmenityEndSlot);
        $newTimeline = $continuousSlotTimeline($amenityStartDate, $newAmenityEndDate, $amenityStartSlot, $newAmenityEndSlot);

        if (count($newTimeline) <= count($oldTimeline)) {
            return response()->json(['message' => 'New amenity end date/session must be later than the current amenity schedule.'], 422);
        }

        // 1. Boundary enforcement: amenity cannot exceed the reservation master stay
        foreach ($newTimeline as [$d, $s]) {
            if (! isset($masterKeys["{$d}_{$s}"])) {
                return response()->json([
                    'message' => "The extended duration ({$newAmenityEndDate} [{$newAmenityEndSlot}]) exceeds the reservation's overall check-out schedule ({$masterEndDate} [{$masterEndSlot}]). Please extend the overall stay first."
                ], 422);
            }
        }

        // 2. Conflict check on the EXTENDED portion only:
        $addedSlots = array_slice($newTimeline, count($oldTimeline));
        if (! empty($addedSlots)) {
            $firstAddedDate = $addedSlots[0][0];
            $firstAddedSlot = $addedSlots[0][1];
            $lastAddedDate = $addedSlots[count($addedSlots) - 1][0];
            $lastAddedSlot = $addedSlots[count($addedSlots) - 1][1];

            if ($isAmenityRangeTaken((string) $reservationAmenity->amenity_id, $firstAddedDate, $lastAddedDate, $firstAddedSlot, $lastAddedSlot, $reservation->id)) {
                return response()->json([
                    'message' => "Cannot extend {$reservationAmenity->amenity?->amenities_name}. The amenity is already reserved by another guest during the requested extension period."
                ], 422);
            }
        }

        // Calculate extra cost for the added slots
        $amenity = $reservationAmenity->amenity;
        $hasAircon = str_contains((string) $reservationAmenity->pricing_type, 'Aircon') || (bool) ($amenity?->benefits?->is_aircon ?? false);
        $dayPrice = (float) ($amenity?->daytime_price ?? 0);
        $nightPrice = (float) ($amenity?->nighttime_price ?? 0);

        $extraDayCount = 0;
        $extraNightCount = 0;
        foreach ($addedSlots as [$d, $s]) {
            if ($s === 'Daytime') $extraDayCount++;
            else $extraNightCount++;
        }

        $quantity = max(1, (int) ($reservationAmenity->quantity ?? 1));
        $addedCost = round((($extraDayCount * $dayPrice) + ($extraNightCount * $nightPrice)) * $quantity, 2);

        $fullCounts = $calculateContinuousSlotsCount($amenityStartDate, $newAmenityEndDate, $amenityStartSlot, $newAmenityEndSlot);
        $newPricingType = $fullCounts['days_span'] > 1
            ? "Continuous Stay ({$fullCounts['days_span']}D)" . ($hasAircon ? ' Aircon' : '')
            : (($amenityStartSlot === 'Daytime' && $newAmenityEndSlot === 'Nighttime') ? ($hasAircon ? 'DayToNight Aircon' : 'DayToNight') : ($hasAircon ? "{$amenityStartSlot} Aircon" : $amenityStartSlot));

        $oldPrice = (float) $reservationAmenity->price_at_booking;
        $newAmenityPrice = round($oldPrice + $addedCost, 2);

        $reservationAmenity->update([
            'end_date' => $newAmenityEndDate,
            'end_slot' => $newAmenityEndSlot,
            'day_slots_count' => $fullCounts['day_count'],
            'night_slots_count' => $fullCounts['night_count'],
            'pricing_type' => $newPricingType,
            'price_at_booking' => $newAmenityPrice,
        ]);

        // Update reservation totals and amount paid (settled at counter)
        $updateFields = [
            'total_amount' => round((float) $reservation->total_amount + $addedCost, 2),
            'amount_paid' => round((float) $reservation->amount_paid + $addedCost, 2),
        ];

        if ($newAmenityEndDate > $reservation->end_date) {
            $updateFields['end_date'] = $newAmenityEndDate;
            $updateFields['end_slot'] = $newAmenityEndSlot;
            $sDate = \Illuminate\Support\Carbon::parse($reservation->reservation_date ?: $amenityStartDate)->startOfDay();
            $eDate = \Illuminate\Support\Carbon::parse($newAmenityEndDate)->startOfDay();
            $updateFields['total_days'] = max(1, (int) round($sDate->diffInDays($eDate)) + 1);
        } elseif ($newAmenityEndDate === $reservation->end_date && $newAmenityEndSlot === 'Nighttime' && $reservation->end_slot !== 'Nighttime') {
            $updateFields['end_slot'] = 'Nighttime';
        }

        $reservation->update($updateFields);

        $reservation->refresh();
        $newCheckoutAt = $computeReservationCheckoutAt($reservation);

        $staffName = $user['name'] ?? 'Staff User';
        $amenityName = $amenity?->amenities_name ?? 'Amenity';
        ActivityLog::log(
            action: 'reservation_extended',
            activityType: 'amenity_extended',
            paymentAmount: (float) $addedCost,
            title: 'Amenity Extended',
            description: "Reservation #{$reservation->id} ({$reservation->booker_name}) extended {$amenityName} to {$newAmenityEndDate} ({$newAmenityEndSlot}) by {$staffName} (₱" . number_format($addedCost, 2) . " added)",
            reservationId: $reservation->id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: isset($user['id']) && is_numeric($user['id']) ? (int) $user['id'] : null,
            metadata: [
                'amenity_id' => $reservationAmenity->amenity_id,
                'amenity_name' => $amenityName,
                'new_end_date' => $newAmenityEndDate,
                'new_end_slot' => $newAmenityEndSlot,
                'added_cost' => $addedCost,
                'staff_name' => $staffName,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "Extended {$amenity?->amenities_name} successfully.",
            'added_cost' => $addedCost,
            'new_total' => $reservation->total_amount,
            'new_end_date' => $newAmenityEndDate,
            'new_end_slot' => $newAmenityEndSlot,
            'checkout_at' => $newCheckoutAt?->toIso8601String(),
        ]);
    })->name('reservations.amenities.extend');

    // Add a brand-new amenity to an active checked-in reservation
    Route::post('/reservations/{reservation}/amenities/add', function (Request $request, Reservation $reservation) use ($amenityContinuousCheckoutAt, $amenityStartsAt, $calculateContinuousSlotsCount, $continuousSlotTimeline, $isAmenityRangeTaken, $computeReservationCheckoutAt) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $statusKey = strtolower((string) $reservation->status);
        if (! in_array($statusKey, ['checked in', 'checked-in', 'checked_in', 'active'], true)) {
            return response()->json(['message' => 'Only checked-in reservations can add amenities.'], 422);
        }

        $data = $request->validate([
            'amenity_id' => ['required', 'string', 'exists:amenities,id'],
            'start_date' => ['nullable', 'date'],
            'start_slot' => ['nullable', 'in:Daytime,Nighttime'],
            'end_date' => ['required', 'date'],
            'end_slot' => ['required', 'in:Daytime,Nighttime'],
            'is_aircon' => ['nullable', 'boolean'],
            'quantity' => ['nullable', 'integer', 'min:1'],
        ]);

        $amenity = Amenity::findOrFail($data['amenity_id']);

        $settingsForSession = \App\Models\ParkSetting::first();
        $currentHour = now()->format('H:i');
        $nighttimeStart = $settingsForSession?->nighttime_start ?? '17:00';
        $nighttimeEnd = $settingsForSession?->nighttime_end ?? '06:00';
        $currentSession = 'Daytime';
        if ($nighttimeStart && $nighttimeEnd) {
            if ($nighttimeStart <= $nighttimeEnd) {
                if ($currentHour >= $nighttimeStart && $currentHour <= $nighttimeEnd) $currentSession = 'Nighttime';
            } else {
                if ($currentHour >= $nighttimeStart || $currentHour <= $nighttimeEnd) $currentSession = 'Nighttime';
            }
        }

        $todayStr = now()->toDateString();
        $resStatus = strtolower(trim((string) ($reservation->status ?? '')));
        $isCheckedIn = in_array($resStatus, ['checked in', 'checked-in', 'checked_in', 'active'], true);

        $masterStartDate = $reservation->reservation_date ? \Illuminate\Support\Carbon::parse($reservation->reservation_date)->toDateString() : $todayStr;
        $masterEndDate = $reservation->end_date ? \Illuminate\Support\Carbon::parse($reservation->end_date)->toDateString() : $masterStartDate;
        $masterStartSlot = $reservation->start_slot ?? 'Daytime';
        $masterEndSlot = $reservation->end_slot ?? 'Daytime';

        // 1. If reservation checkout datetime extends past masterEndDate (e.g. overnight stay checkout next morning)
        $computedCheckoutAt = $computeReservationCheckoutAt($reservation);
        if ($computedCheckoutAt && $computedCheckoutAt->toDateString() > $masterEndDate) {
            $masterEndDate = $computedCheckoutAt->toDateString();
            $masterEndSlot = 'Daytime';
        }

        // 2. Single overnight booking (Nighttime to Nighttime on same date) carries over to next day morning
        if ($masterEndSlot === 'Nighttime' && $masterStartDate === $masterEndDate) {
            $nextDate = \Illuminate\Support\Carbon::parse($masterEndDate)->addDay()->toDateString();
            if ($nextDate > $masterEndDate) {
                $masterEndDate = $nextDate;
                $masterEndSlot = 'Daytime';
            }
        }

        // 3. For an active checked-in guest on site, their stay cannot end in the past
        if ($isCheckedIn && $masterEndDate < $todayStr) {
            $masterEndDate = $todayStr;
            $masterEndSlot = ($currentSession === 'Nighttime' || $reservation->end_slot === 'Nighttime') ? 'Nighttime' : 'Daytime';
        }

        if ($isCheckedIn && $masterEndDate === $todayStr && $currentSession === 'Nighttime') {
            $masterEndSlot = 'Nighttime';
        }

        if ($isCheckedIn && $reservation->end_slot === 'Nighttime' && $masterEndDate === $todayStr) {
            $masterEndSlot = 'Nighttime';
        }

        if ($masterEndDate < $masterStartDate) {
            $masterEndDate = $masterStartDate;
        }

        $masterTimeline = $continuousSlotTimeline($masterStartDate, $masterEndDate, $masterStartSlot, $masterEndSlot);
        $masterKeys = [];
        foreach ($masterTimeline as [$d, $s]) {
            $masterKeys["{$d}_{$s}"] = true;
        }

        $startDate = ! empty($data['start_date']) ? \Illuminate\Support\Carbon::parse($data['start_date'])->toDateString() : now()->toDateString();
        $startSlot = ! empty($data['start_slot']) ? $data['start_slot'] : $currentSession;
        $endDate = \Illuminate\Support\Carbon::parse($data['end_date'])->toDateString();
        $endSlot = $data['end_slot'];

        // Chronological ordering helper: Day < Night within the same day.
        $slotOrderIndex = fn (string $date, string $slot): int => ((int) strtotime($date)) * 2 + (str_contains($slot, 'Night') ? 1 : 0);

        // Checked-in mid-stay additions can start at the current active session on site today or any future session within stay
        $earliestDate = now()->toDateString();
        $earliestSlot = $currentSession;

        if ($slotOrderIndex($startDate, $startSlot) < $slotOrderIndex($earliestDate, $earliestSlot)) {
            return response()->json([
                'message' => "That session has already passed. The earliest available start for a new amenity is {$earliestDate} ({$earliestSlot}).",
            ], 422);
        }

        // Reject an end session chronologically before the start session
        // (e.g. start Aug 22 Nighttime -> end Aug 22 Daytime would otherwise
        // silently roll over into the next day).
        if ($slotOrderIndex($endDate, $endSlot) < $slotOrderIndex($startDate, $startSlot)) {
            return response()->json([
                'message' => "The end date/session ({$endDate} [{$endSlot}]) cannot be earlier than the start date/session ({$startDate} [{$startSlot}]).",
            ], 422);
        }

        $itemTimeline = $continuousSlotTimeline($startDate, $endDate, $startSlot, $endSlot);
        if (empty($itemTimeline)) {
            return response()->json(['message' => 'Invalid schedule selected for amenity.'], 422);
        }

        // 1. Boundary enforcement: cannot exceed master stay
        foreach ($itemTimeline as [$d, $s]) {
            if (! isset($masterKeys["{$d}_{$s}"])) {
                return response()->json([
                    'message' => "The requested schedule for {$amenity->amenities_name} ({$startDate} [{$startSlot}] to {$endDate} [{$endSlot}]) exceeds the reservation's overall check-out schedule ({$masterEndDate} [{$masterEndSlot}])."
                ], 422);
            }
        }

        // 2. Conflict check
        if ($isAmenityRangeTaken((string) $amenity->id, $startDate, $endDate, $startSlot, $endSlot, $reservation->id)) {
            return response()->json([
                'message' => "Amenity {$amenity->amenities_name} is already booked by another guest during the selected schedule ({$startDate} [{$startSlot}] to {$endDate} [{$endSlot}])."
            ], 422);
        }

        $itemCounts = $calculateContinuousSlotsCount($startDate, $endDate, $startSlot, $endSlot);
        $hasAircon = ! empty($data['is_aircon']) || (bool) ($amenity->benefits?->is_aircon ?? false);

        $dayPrice = (float) ($amenity->daytime_price ?? 0);
        $nightPrice = (float) ($amenity->nighttime_price ?? 0);

        $quantity = max(1, (int) ($data['quantity'] ?? 1));
        $totalAmenityCost = round((($itemCounts['day_count'] * $dayPrice) + ($itemCounts['night_count'] * $nightPrice)) * $quantity, 2);

        $pricingType = $itemCounts['days_span'] > 1
            ? "Continuous Stay ({$itemCounts['days_span']}D)" . ($hasAircon ? ' Aircon' : '')
            : (($startSlot === 'Daytime' && $endSlot === 'Nighttime') ? ($hasAircon ? 'DayToNight Aircon' : 'DayToNight') : ($hasAircon ? "{$startSlot} Aircon" : $startSlot));

        $newAmenity = ReservationAmenity::create([
            'reservation_id' => $reservation->id,
            'amenity_id' => $amenity->id,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'start_slot' => $startSlot,
            'end_slot' => $endSlot,
            'day_slots_count' => $itemCounts['day_count'],
            'night_slots_count' => $itemCounts['night_count'],
            'pricing_type' => $pricingType,
            'price_at_booking' => $totalAmenityCost,
            'quantity' => $quantity,
            'status' => 'Active',
            'remarks' => 'Added mid-stay from staff portal',
        ]);

        // Update reservation totals
        $updateFields = [
            'total_amount' => round((float) $reservation->total_amount + $totalAmenityCost, 2),
            'amount_paid' => round((float) $reservation->amount_paid + $totalAmenityCost, 2),
        ];

        if ($endDate > $reservation->end_date) {
            $updateFields['end_date'] = $endDate;
            $updateFields['end_slot'] = $endSlot;
            $sDate = \Illuminate\Support\Carbon::parse($reservation->reservation_date ?: $startDate)->startOfDay();
            $eDate = \Illuminate\Support\Carbon::parse($endDate)->startOfDay();
            $updateFields['total_days'] = max(1, (int) round($sDate->diffInDays($eDate)) + 1);
        } elseif ($endDate === $reservation->end_date && $endSlot === 'Nighttime' && $reservation->end_slot !== 'Nighttime') {
            $updateFields['end_slot'] = 'Nighttime';
        }

        $reservation->update($updateFields);

        $reservation->refresh();
        $newCheckoutAt = $computeReservationCheckoutAt($reservation);

        $staffName = $user['name'] ?? 'Staff User';
        ActivityLog::log(
            action: 'added_amenity',
            activityType: 'amenity_added',
            paymentAmount: (float) $totalAmenityCost,
            title: 'Amenity Added Mid-Stay',
            description: "Reservation #{$reservation->id} ({$reservation->booker_name}) added {$amenity->amenities_name} ({$startDate} [{$startSlot}] to {$endDate} [{$endSlot}]) by {$staffName} (₱" . number_format($totalAmenityCost, 2) . ")",
            reservationId: $reservation->id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: isset($user['id']) && is_numeric($user['id']) ? (int) $user['id'] : null,
            metadata: [
                'amenity_id' => $amenity->id,
                'amenity_name' => $amenity->amenities_name,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'start_slot' => $startSlot,
                'end_slot' => $endSlot,
                'cost' => $totalAmenityCost,
                'staff_name' => $staffName,
            ]
        );

        $amenityCheckout = $amenityContinuousCheckoutAt($endDate, $endSlot);
        $amenityStart = $amenityStartsAt($startDate, $startSlot);
        $newAmenity->load('amenity');

        return response()->json([
            'success' => true,
            'message' => "Added {$amenity->amenities_name} to reservation #{$reservation->id} successfully.",
            'amenity' => $newAmenity,
            'amenity_name' => $amenity->amenities_name,
            'added_cost' => $totalAmenityCost,
            'new_total' => $reservation->total_amount,
            'starts_at' => $amenityStart?->toIso8601String(),
            'checkout_at' => $amenityCheckout?->toIso8601String(),
            'reservation_checkout_at' => $newCheckoutAt?->toIso8601String(),
        ]);
    })->name('reservations.amenities.add');

    Route::get('/reservations/{reservation}/charges', function (Request $request, Reservation $reservation) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $reservation->load(['reservationCharges']);
        $charges = $reservation->reservationCharges->map(fn ($charge) => [
            'id' => $charge->id,
            'description' => $charge->description,
            'charge_type' => $charge->charge_type,
            'amount' => (float) $charge->amount,
            'status' => $charge->status,
        ])->values();

        return response()->json([
            'charges' => $charges,
            'unpaid_total' => (float) $reservation->reservationCharges->where('status', 'unpaid')->sum('amount'),
        ]);
    })->name('reservations.charges.index');

    Route::post('/reservations/{reservation}/charges', function (Request $request, Reservation $reservation) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'description' => ['nullable', 'string', 'max:2000'],
            'charge_type' => ['required', 'in:damage,cleaning,lost,others'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
        ]);

        $charge = $reservation->reservationCharges()->create($validated + ['status' => 'unpaid']);

        return response()->json([
            'success' => true,
            'charge' => [
                'id' => $charge->id,
                'description' => $charge->description,
                'charge_type' => $charge->charge_type,
                'amount' => (float) $charge->amount,
                'status' => $charge->status,
            ],
        ]);
    })->name('reservations.charges.store');

    Route::post('/reservations/{reservation}/charges/pay', function (Request $request, Reservation $reservation) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $unpaid = $reservation->reservationCharges()->where('status', 'unpaid')->get();
        if ($unpaid->isEmpty()) {
            return response()->json(['success' => true, 'paid_total' => 0]);
        }

        $paidTotal = (float) $unpaid->sum('amount');
        $reservation->reservationCharges()->where('status', 'unpaid')->update(['status' => 'paid']);
        $reservation->increment('total_amount', $paidTotal);
        $reservation->increment('amount_paid', $paidTotal);

        $staffName = $user['name'] ?? 'Staff User';
        $hasDamage = $unpaid->contains('charge_type', 'damage');
        $chargeTitle = $hasDamage ? 'Damage Charge Paid' : 'Additional Charge Paid';

        ActivityLog::log(
            action: 'additional_charge_paid',
            activityType: 'additional_charge_paid',
            paymentAmount: $paidTotal,
            title: $chargeTitle,
            description: "Reservation #{$reservation->id} ({$reservation->booker_name}) paid ₱" . number_format($paidTotal, 2) . " in charges ({$unpaid->pluck('charge_type')->unique()->implode(', ')}) with {$staffName}",
            reservationId: $reservation->id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: isset($user['id']) && is_numeric($user['id']) ? (int) $user['id'] : null,
            metadata: [
                'paid_total' => $paidTotal,
                'charge_count' => $unpaid->count(),
                'charges' => $unpaid->map(fn ($c) => [
                    'id' => $c->id,
                    'type' => $c->charge_type,
                    'amount' => (float) $c->amount,
                    'description' => $c->description,
                ])->toArray(),
                'staff_name' => $staffName,
            ]
        );

        return response()->json(['success' => true, 'paid_total' => $paidTotal]);
    })->name('reservations.charges.pay');

    Route::post('/reservations/{reservation}/check-out', function (Request $request, Reservation $reservation) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $staffName = $user['name'] ?? 'Staff User';
        $staffId = isset($user['id']) && is_numeric($user['id']) ? (int) $user['id'] : null;

        try {
            DB::beginTransaction();

            // Settle any remaining unpaid charges (e.g. damages or additional fees) upon checkout if not yet paid
            $unpaidCharges = $reservation->reservationCharges()->where('status', 'unpaid')->get();
            if ($unpaidCharges->isNotEmpty()) {
                $unpaidTotal = (float) $unpaidCharges->sum('amount');
                $reservation->reservationCharges()->where('status', 'unpaid')->update(['status' => 'paid']);
                $reservation->increment('total_amount', $unpaidTotal);
                $reservation->increment('amount_paid', $unpaidTotal);

                $hasDamage = $unpaidCharges->contains('charge_type', 'damage');
                $chargeTitle = $hasDamage ? 'Damage Charge Paid' : 'Additional Charge Paid';

                ActivityLog::log(
                    action: 'additional_charge_paid',
                    activityType: 'additional_charge_paid',
                    paymentAmount: $unpaidTotal,
                    title: $chargeTitle,
                    description: "Reservation #{$reservation->id} ({$reservation->booker_name}) paid ₱" . number_format($unpaidTotal, 2) . " in charges ({$unpaidCharges->pluck('charge_type')->unique()->implode(', ')}) during checkout with {$staffName}",
                    reservationId: $reservation->id,
                    actorName: $staffName,
                    actorRole: $user['role'] ?? 'staff',
                    staffId: $staffId,
                    metadata: [
                        'paid_total' => $unpaidTotal,
                        'charge_count' => $unpaidCharges->count(),
                        'charges' => $unpaidCharges->map(fn ($c) => [
                            'id' => $c->id,
                            'type' => $c->charge_type,
                            'amount' => (float) $c->amount,
                            'description' => $c->description,
                        ])->toArray(),
                        'staff_name' => $staffName,
                    ]
                );
            }

            // Only check out guests who haven't been checked out yet
            ReservationGuest::where('reservation_id', $reservation->id)
                ->whereNull('checked_out_at')
                ->update([
                    'checked_out_at' => now(),
                ]);

            // Update reservation checkout date and status
            $reservation->update([
                'check_out' => now()->toDateTimeString(),
                'status' => 'Checked Out',
            ]);

            // Auto-complete every availed amenity when the whole reservation checks out
            ReservationAmenity::where('reservation_id', $reservation->id)
                ->where('status', 'Active')
                ->update(['status' => 'Completed']);

            ActivityLog::log(
                action: 'checked_out',
                activityType: 'check_out',
                paymentAmount: 0.00,
                title: 'Guest Checked Out',
                description: "Reservation #{$reservation->id} ({$reservation->booker_name}) completed check out with {$staffName}",
                reservationId: $reservation->id,
                actorName: $staffName,
                actorRole: $user['role'] ?? 'staff',
                staffId: $staffId,
                metadata: [
                    'checked_out_at' => now()->toDateTimeString(),
                    'staff_name' => $staffName,
                ]
            );

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('Reservation checkout database transaction failed: ' . $e->getMessage(), [
                'reservation_id' => $reservation->id,
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to process checkout: ' . $e->getMessage(),
            ], 500);
        }

        // Send receipt emails safely outside the database transaction
        try {
            $reservation->load(['reservationGuests.customer', 'reservationAmenities.amenity', 'entranceFee', 'reservationCharges']);
            $checkInDateTime = $reservation->check_in
                ? ($reservation->check_in instanceof \DateTimeInterface ? $reservation->check_in->format('F j, Y g:i A') : \Carbon\Carbon::parse($reservation->check_in)->format('F j, Y g:i A'))
                : ($reservation->reservation_date ? \Carbon\Carbon::parse($reservation->reservation_date)->format('F j, Y') : now()->format('F j, Y g:i A'));
            $checkOutDateTime = now()->format('F j, Y g:i A');

            // Calculate total cost from amenities
            $totalCost = 0;
            $amenities = [];
            foreach ($reservation->reservationAmenities as $reservationAmenity) {
                $qty = max(1, (int) ($reservationAmenity->quantity ?? 1));
                $price = (float) ($reservationAmenity->price_at_booking ?? 0);
                $amenityCost = $price * $qty;
                $totalCost += $amenityCost;
                $amenities[] = [
                    'name' => $reservationAmenity->amenity?->amenities_name ?? 'Amenity',
                    'price' => $amenityCost,
                ];
            }

            $resTotal = (float) ($reservation->total_amount ?: $reservation->amount_paid ?: 0);
            if ($resTotal > 0) {
                $totalCost = $resTotal;
            }

            // Gather all recipients (guests with email + booker email)
            $recipientMap = [];
            foreach ($reservation->reservationGuests as $reservationGuest) {
                $customer = $reservationGuest->customer;
                if ($customer && !empty($customer->email)) {
                    $recipientMap[strtolower(trim($customer->email))] = $customer;
                }
            }

            if (!empty($reservation->email) && !isset($recipientMap[strtolower(trim($reservation->email))])) {
                $bookerCustomer = new \App\Models\Customer([
                    'first_name' => $reservation->booker_name ?: 'Valued',
                    'last_name' => 'Guest',
                    'email' => trim($reservation->email),
                    'phone' => $reservation->phone,
                ]);
                $recipientMap[strtolower(trim($reservation->email))] = $bookerCustomer;
            }

            \Log::info('Reservation checkout - attempting to send receipts', [
                'reservation_id' => $reservation->id,
                'recipients' => array_keys($recipientMap),
                'total_cost' => $totalCost,
            ]);

            if ($reservation->canReceiveEmail()) {
                foreach ($recipientMap as $email => $targetCustomer) {
                    try {
                        \Log::info('Sending checkout receipt to: ' . $email);
                        Mail::to($email)->send(
                            new \App\Mail\CheckoutReceiptMail(
                                $targetCustomer,
                                $reservation,
                                $amenities,
                                $checkInDateTime,
                                $checkOutDateTime,
                                $totalCost
                            )
                        );
                        \Log::info('Checkout receipt sent successfully to: ' . $email);
                    } catch (\Throwable $e) {
                        \Log::error('Failed to send checkout receipt email to ' . $email . ': ' . $e->getMessage(), [
                            'email' => $email,
                            'reservation_id' => $reservation->id,
                        ]);
                    }
                }
            } else {
                \Log::info("Skipping checkout receipt email for reservation #{$reservation->id}: guest opted out of email notifications (privacy preference).");
            }
        } catch (\Throwable $receiptEx) {
            \Log::error('Failed to process receipt generation/sending: ' . $receiptEx->getMessage(), [
                'reservation_id' => $reservation->id,
            ]);
        }

        return response()->json([
            'success' => true,
            'check_out' => $reservation->check_out,
        ]);
    })->name('reservations.checkout');

    Route::post('/reservations/{reservation}/amenities/{reservationAmenity}/check-out', function (Request $request, Reservation $reservation, ReservationAmenity $reservationAmenity) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Guard: the amenity must belong to this reservation
        if ($reservationAmenity->reservation_id !== $reservation->id) {
            return response()->json([
                'success' => false,
                'message' => 'Amenity does not belong to this reservation.',
            ], 422);
        }

        // Only Active amenities can be checked out; idempotent for already-completed ones
        if ($reservationAmenity->status === 'Completed') {
            return response()->json([
                'success' => true,
                'reservation_amenity_id' => $reservationAmenity->id,
                'status' => 'Completed',
                'message' => 'Amenity already completed.',
            ]);
        }

        $reservationAmenity->update(['status' => 'Completed']);

        $staffName = $user['name'] ?? 'Staff User';
        $amenityName = $reservationAmenity->amenity?->amenities_name ?? 'Amenity';
        ActivityLog::log(
            action: 'amenity_checked_out',
            activityType: 'amenity_checked_out',
            paymentAmount: 0.00,
            title: 'Amenity Checked Out',
            description: "Reservation #{$reservation->id} ({$reservation->booker_name}) checked out {$amenityName} with {$staffName}",
            reservationId: $reservation->id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: isset($user['id']) && is_numeric($user['id']) ? (int) $user['id'] : null,
            metadata: [
                'amenity_id' => $reservationAmenity->amenity_id,
                'amenity_name' => $amenityName,
                'staff_name' => $staffName,
            ]
        );

        return response()->json([
            'success' => true,
            'reservation_amenity_id' => $reservationAmenity->id,
            'status' => 'Completed',
            'message' => 'Amenity checked out successfully.',
        ]);
    })->name('reservations.amenities.checkout');

    Route::get('/reservations/{reservation}/availability', function (Request $request, Reservation $reservation) use ($isAmenityRangeTaken, $formatLocalDate, $getReservationAmenityTimeline, $continuousSlotTimeline) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $month = (int) $request->query('month', now()->month);
        $year = (int) $request->query('year', now()->year);
        $month = max(1, min(12, $month));

        $targetAmenityId = $request->query('amenity_id');
        $targetAmenityIds = $request->query('amenity_ids');

        if ($targetAmenityId) {
            $combos = collect([[
                'id' => null,
                'amenity_id' => $targetAmenityId,
                'amenity_name' => 'Amenity',
                'pricing_type' => 'Daytime',
                'has_aircon' => false,
                'daytime_price' => 0,
                'nighttime_price' => 0,
                'quantity' => 1,
                'price_at_booking' => 0,
                'start_slot' => 'Daytime',
                'end_slot' => 'Daytime',
            ]]);
        } elseif ($targetAmenityIds) {
            $ids = array_values(array_filter(array_map('trim', explode(',', (string) $targetAmenityIds))));
            $amenities = \App\Models\Amenity::whereIn('id', $ids)->get();
            $combos = $amenities->map(function ($amenity) {
                return [
                    'id' => null,
                    'amenity_id' => $amenity->id,
                    'amenity_name' => $amenity->amenities_name,
                    'pricing_type' => 'Daytime',
                    'has_aircon' => (bool) ($amenity->benefits?->is_aircon ?? false),
                    'daytime_price' => (float) $amenity->daytime_price,
                    'nighttime_price' => (float) $amenity->nighttime_price,
                    'quantity' => 1,
                    'price_at_booking' => (float) $amenity->daytime_price,
                    'start_slot' => 'Daytime',
                    'end_slot' => 'Daytime',
                ];
            });
        } else {
            // Gather all amenities belonging to this reservation
            $amenityItems = $reservation->reservationAmenities()
                ->with('amenity')
                ->get();

            $combos = $amenityItems
                ->filter(fn ($ra) => ! empty($ra->amenity_id))
                ->map(function ($ra) {
                    $hasAircon = str_contains((string) $ra->pricing_type, 'Aircon') || (bool) ($ra->amenity?->benefits?->is_aircon ?? false);
                    $amenity = $ra->amenity;

                    $dayPrice = $amenity ? (float) $amenity->daytime_price : 0;
                    $nightPrice = $amenity ? (float) $amenity->nighttime_price : 0;

                    return [
                        'id' => $ra->id,
                        'amenity_id' => $ra->amenity_id,
                        'amenity_name' => $amenity?->amenities_name ?? 'Amenity',
                        'pricing_type' => $ra->pricing_type,
                        'has_aircon' => $hasAircon,
                        'daytime_price' => $dayPrice,
                        'nighttime_price' => $nightPrice,
                        'quantity' => max(1, (int) $ra->quantity),
                        'price_at_booking' => (float) $ra->price_at_booking,
                        'start_slot' => $ra->start_slot ?? 'Daytime',
                        'end_slot' => $ra->end_slot ?? 'Daytime',
                    ];
                })
                ->values();
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $start = \Illuminate\Support\Carbon::parse($request->query('start_date'))->startOfDay();
            $end = \Illuminate\Support\Carbon::parse($request->query('end_date'))->startOfDay();
            if ($end->lt($start)) {
                $end = $start->copy();
            }
            $numDays = (int) $start->diffInDays($end) + 1;
        } else {
            $month = (int) $request->query('month', now()->month);
            $year = (int) $request->query('year', now()->year);
            $month = max(1, min(12, $month));
            $start = \Illuminate\Support\Carbon::createFromDate($year, $month, 1)->startOfDay();
            $numDays = $start->daysInMonth;
        }
        $minDate = $start->toDateString();
        $maxDate = $start->copy()->addDays($numDays - 1)->toDateString();

        $amenityIds = $combos->pluck('amenity_id')->unique()->filter()->values()->all();

        $activeBookedAmenities = ReservationAmenity::query()
            ->whereIn('amenity_id', $amenityIds)
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhere('status', '!=', 'Completed');
            })
            ->whereHas('reservation', function ($rq) use ($reservation) {
                $rq->whereNotIn('status', ['Cancelled', 'Checked Out', 'No Show', 'cancelled', 'checked out', 'checked_out', 'checked-out', 'no show', 'no_show', 'noshow'])
                   ->when($reservation->id, fn ($q) => $q->whereKeyNot($reservation->id));
            })
            ->where(function ($q) use ($minDate, $maxDate) {
                // Amenity's own start_date / end_date overlap
                $q->where(function ($aq) use ($minDate, $maxDate) {
                    $aq->whereNotNull('start_date')
                       ->whereDate('start_date', '<=', $maxDate)
                       ->where(function ($sub) use ($minDate) {
                           $sub->whereDate('end_date', '>=', $minDate)
                               ->orWhere(function ($sub2) use ($minDate) {
                                   $sub2->whereNull('end_date')
                                        ->whereDate('start_date', '>=', \Illuminate\Support\Carbon::parse($minDate)->subDays(2)->toDateString());
                               });
                       });
                })
                // OR parent reservation's reservation_date / end_date overlap
                ->orWhereHas('reservation', function ($rq) use ($minDate, $maxDate) {
                    $rq->whereDate('reservation_date', '<=', $maxDate)
                       ->where(function ($sub) use ($minDate) {
                           $sub->whereDate('end_date', '>=', $minDate)
                               ->orWhere(function ($sub2) use ($minDate) {
                                   $sub2->whereNull('end_date')
                                        ->whereDate('reservation_date', '>=', \Illuminate\Support\Carbon::parse($minDate)->subDays(2)->toDateString());
                               });
                       });
                })
                // OR parent reservation is currently Checked In (active on site)
                ->orWhereHas('reservation', function ($rq) {
                    $rq->whereIn('status', ['Checked In', 'checked in', 'checked_in', 'Checked-In', 'checked-in', 'Active', 'active']);
                });
            })
            ->with('reservation')
            ->get();

        $takenSlots = [];
        $todayStr = now()->toDateString();
        foreach ($activeBookedAmenities as $bRa) {
            $bRes = $bRa->reservation;
            if (! $bRes) continue;

            $resStatus = strtolower(trim((string) $bRes->status));
            if (in_array($resStatus, ['cancelled', 'checked out', 'checkedout', 'checked-out'], true)) {
                continue;
            }

            if ($reservation->id && (int) $bRes->id === (int) $reservation->id) {
                continue;
            }

            $tLine = $getReservationAmenityTimeline($bRa, $bRes);
            $aId = (string) $bRa->amenity_id;
            foreach ($tLine as [$d, $s]) {
                $takenSlots["{$aId}_{$d}_{$s}"] = true;
            }

            // If reservation is currently active / checked-in on site:
            $isCheckedIn = in_array($resStatus, ['checked in', 'checked-in', 'checked_in', 'active'], true) && empty($bRes->check_out);
            if ($isCheckedIn) {
                $takenSlots["{$aId}_{$todayStr}_Daytime"] = true;
                $takenSlots["{$aId}_{$todayStr}_Nighttime"] = true;

                $bStart = $formatLocalDate($bRa, 'start_date') ?: $formatLocalDate($bRes, 'reservation_date') ?: $todayStr;
                $bEnd = $formatLocalDate($bRa, 'end_date') ?: $formatLocalDate($bRes, 'end_date') ?: $todayStr;
                if ($bEnd < $todayStr) {
                    $bEnd = $todayStr;
                }
                $activeSlots = $continuousSlotTimeline($bStart, $bEnd, 'Daytime', 'Nighttime');
                foreach ($activeSlots as [$d, $s]) {
                    $takenSlots["{$aId}_{$d}_{$s}"] = true;
                }
            }
        }

        $today = now()->toDateString();
        $currentStartDate = $formatLocalDate($reservation, 'reservation_date');
        $currentEndDate = $formatLocalDate($reservation, 'end_date') ?: $currentStartDate;

        $availability = [];
        for ($i = 0; $i < $numDays; $i++) {
            $date = $start->copy()->addDays($i)->toDateString();
            $isPast = $date < $today;
            if ($date === $currentStartDate) {
                $isPast = false;
            }

            $daytimeAvail = true;
            $nighttimeAvail = true;

            foreach ($combos as $combo) {
                $aId = (string) $combo['amenity_id'];
                if (isset($takenSlots["{$aId}_{$date}_Daytime"])) {
                    $daytimeAvail = false;
                }
                if (isset($takenSlots["{$aId}_{$date}_Nighttime"])) {
                    $nighttimeAvail = false;
                }
            }

            $availability[] = [
                'date' => $date,
                'is_past' => $isPast,
                'daytime' => $daytimeAvail && ! $isPast,
                'nighttime' => $nighttimeAvail && ! $isPast,
                'available' => $daytimeAvail && ! $isPast,
                'full_available' => $daytimeAvail && $nighttimeAvail && ! $isPast,
            ];
        }

        $entranceFeeAmount = (float) ($reservation->entranceFee?->total_amount ?? 0);

        return response()->json([
            'reservation_id' => $reservation->id,
            'month' => $month,
            'year' => $year,
            'current_date' => $currentStartDate,
            'current_start_date' => $currentStartDate,
            'current_end_date' => $currentEndDate,
            'current_start_slot' => $reservation->start_slot ?? 'Daytime',
            'current_end_slot' => $reservation->end_slot ?? 'Daytime',
            'total_days' => max(1, (int) ($reservation->total_days ?? 1)),
            'slot' => $combos->pluck('pricing_type')->unique()->values(),
            'total_amount' => (float) $reservation->total_amount,
            'amount_paid' => (float) $reservation->amount_paid,
            'remaining_balance' => (float) $reservation->remaining_balance,
            'payment_status' => $reservation->payment_status,
            'entrance_fee' => $entranceFeeAmount,
            'amenities' => $combos,
            'availability' => $availability,
        ]);
    })->name('reservations.availability');

    Route::get('/amenities-list', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || ! in_array($user['role'] ?? '', ['staff', 'admin'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $amenities = Amenity::where('status', true)->orderBy('amenities_name')->get();
        return response()->json([
            'success' => true,
            'amenities' => $amenities,
        ]);
    })->name('amenities.list');

    Route::post('/reservations/{reservation}/check-amenities-availability', function (Request $request, Reservation $reservation) use ($isAmenityRangeTaken) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'ranges' => 'required|array',
            'ranges.*.index' => 'required',
            'ranges.*.start_date' => 'required|date',
            'ranges.*.end_date' => 'nullable|date',
            'ranges.*.start_slot' => 'nullable|string',
            'ranges.*.end_slot' => 'nullable|string',
        ]);

        $allAmenities = Amenity::where('status', true)->pluck('id')->all();
        $result = [];

        foreach ($validated['ranges'] as $range) {
            $idx = $range['index'];
            $sDate = \Illuminate\Support\Carbon::parse($range['start_date'])->toDateString();
            $eDate = !empty($range['end_date']) ? \Illuminate\Support\Carbon::parse($range['end_date'])->toDateString() : $sDate;
            $sSlot = !empty($range['start_slot']) ? (str_contains($range['start_slot'], 'Night') ? 'Nighttime' : 'Daytime') : 'Daytime';
            $eSlot = !empty($range['end_slot']) ? (str_contains($range['end_slot'], 'Night') ? 'Nighttime' : 'Daytime') : $sSlot;

            $unavailable = [];
            foreach ($allAmenities as $aId) {
                if ($isAmenityRangeTaken((string)$aId, $sDate, $eDate, $sSlot, $eSlot, $reservation->id)) {
                    $unavailable[] = (string)$aId;
                }
            }
            $result[$idx] = $unavailable;
        }

        return response()->json([
            'success' => true,
            'availability' => $result,
        ]);
    })->name('reservations.check-amenities-availability');

    Route::post('/reservations/{reservation}/update', function (Request $request, Reservation $reservation) use ($isAmenityRangeTaken, $calculateContinuousSlotsCount, $continuousSlotTimeline, $formatLocalDate, $computeReservationCheckoutAt) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'booker_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'reservation_date' => 'required|date',
            'end_date' => 'nullable|date',
            'start_slot' => 'nullable|string',
            'end_slot' => 'nullable|string',
            'number_of_guests' => 'required|integer|min:1',
            'status' => 'required|in:Pending,Confirmed,Checked In,Checked Out,Cancelled,No Show',
            'amenities' => 'nullable|array',
            'amenities.*.id' => 'nullable',
            'amenities.*.amenity_id' => 'nullable|string',
            'amenities.*.start_date' => 'nullable|date',
            'amenities.*.end_date' => 'nullable|date',
            'amenities.*.start_slot' => 'nullable|string',
            'amenities.*.end_slot' => 'nullable|string',
        ]);

        $currentStartDate = $formatLocalDate($reservation, 'reservation_date');
        $currentEndDate = $formatLocalDate($reservation, 'end_date') ?: $currentStartDate;
        $currentStartSlot = $reservation->start_slot ?? 'Daytime';
        $currentEndSlot = $reservation->end_slot ?? 'Daytime';

        $newStartDate = \Illuminate\Support\Carbon::parse($validated['reservation_date'])->toDateString();
        $newEndDate = !empty($validated['end_date'])
            ? \Illuminate\Support\Carbon::parse($validated['end_date'])->toDateString()
            : $newStartDate;
        
        $newStartSlot = !empty($validated['start_slot']) ? (str_contains($validated['start_slot'], 'Night') ? 'Nighttime' : 'Daytime') : 'Daytime';
        $newEndSlot = !empty($validated['end_slot']) ? (str_contains($validated['end_slot'], 'Night') ? 'Nighttime' : 'Daytime') : $newStartSlot;

        if ($newStartDate > $newEndDate) {
            $newEndDate = $newStartDate;
        }

        $scheduleChanged = ($newStartDate !== $currentStartDate)
            || ($newEndDate !== $currentEndDate)
            || ($newStartSlot !== $currentStartSlot)
            || ($newEndSlot !== $currentEndSlot);

        // Calculate day shift delta between old and new master start date
        $daysShift = 0;
        if ($currentStartDate && $newStartDate) {
            $daysShift = (int) round(\Illuminate\Support\Carbon::parse($currentStartDate)->diffInDays(\Illuminate\Support\Carbon::parse($newStartDate), false));
        }

        $mainCounts = $calculateContinuousSlotsCount($newStartDate, $newEndDate, $newStartSlot, $newEndSlot);
        $existingAmenities = $reservation->reservationAmenities()->with('amenity')->get();
        $submittedAmenities = $request->input('amenities', []);

        // Build target configuration for submitted amenities (supporting modifications, newly added amenities, and removals)
        $keptExistingRaIds = [];
        $preparedAmenities = [];

        if (!empty($submittedAmenities)) {
            foreach ($submittedAmenities as $sub) {
                $amenityId = $sub['amenity_id'] ?? null;
                if (empty($amenityId)) continue;

                $subId = !empty($sub['id']) ? (int) $sub['id'] : null;
                $ra = $subId ? $existingAmenities->firstWhere('id', $subId) : null;

                if ($ra) {
                    $keptExistingRaIds[] = $ra->id;
                    $oldRaStartDate = $formatLocalDate($ra, 'start_date') ?: $currentStartDate;
                    $oldRaEndDate = $formatLocalDate($ra, 'end_date') ?: ($currentEndDate ?: $oldRaStartDate);
                    $isFullStayAmenity = ($oldRaStartDate === $currentStartDate && $oldRaEndDate === $currentEndDate);
                } else {
                    $oldRaStartDate = null;
                    $oldRaEndDate = null;
                    $isFullStayAmenity = true;
                }

                if (!empty($sub['start_date']) && !$scheduleChanged) {
                    $targetStartDate = \Illuminate\Support\Carbon::parse($sub['start_date'])->toDateString();
                } else {
                    $targetStartDate = $newStartDate;
                }

                if (!empty($sub['end_date']) && !$scheduleChanged) {
                    $targetEndDate = \Illuminate\Support\Carbon::parse($sub['end_date'])->toDateString();
                } else {
                    $targetEndDate = $newEndDate;
                }

                $targetStartSlot = (!empty($sub['start_slot']) && !$scheduleChanged)
                    ? (str_contains($sub['start_slot'], 'Night') ? 'Nighttime' : 'Daytime')
                    : $newStartSlot;

                $targetEndSlot = (!empty($sub['end_slot']) && !$scheduleChanged)
                    ? (str_contains($sub['end_slot'], 'Night') ? 'Nighttime' : 'Daytime')
                    : $newEndSlot;

                // Clamp amenity stay dates within master reservation bounds
                if ($targetStartDate < $newStartDate) {
                    $targetStartDate = $newStartDate;
                }
                if ($targetEndDate > $newEndDate) {
                    $targetEndDate = $newEndDate;
                }
                if ($targetStartDate > $targetEndDate) {
                    $targetEndDate = $targetStartDate;
                }

                $preparedAmenities[] = [
                    'ra' => $ra,
                    'amenity_id' => $amenityId,
                    'start_date' => $targetStartDate,
                    'end_date' => $targetEndDate,
                    'start_slot' => $targetStartSlot,
                    'end_slot' => $targetEndSlot,
                    'quantity' => !empty($sub['quantity']) ? (int) $sub['quantity'] : ($ra ? max(1, (int) $ra->quantity) : 1),
                ];
            }

            // Delete any existing amenities that were removed by staff
            foreach ($existingAmenities as $exRa) {
                if (!in_array($exRa->id, $keptExistingRaIds, true)) {
                    $exRa->delete();
                }
            }
        } else {
            // Keep existing amenities if none submitted
            foreach ($existingAmenities as $ra) {
                $preparedAmenities[] = [
                    'ra' => $ra,
                    'amenity_id' => $ra->amenity_id,
                    'start_date' => $scheduleChanged ? $newStartDate : ($formatLocalDate($ra, 'start_date') ?: $newStartDate),
                    'end_date' => $scheduleChanged ? $newEndDate : ($formatLocalDate($ra, 'end_date') ?: $newEndDate),
                    'start_slot' => $scheduleChanged ? $newStartSlot : ($ra->start_slot ?: $newStartSlot),
                    'end_slot' => $scheduleChanged ? $newEndSlot : ($ra->end_slot ?: $newEndSlot),
                    'quantity' => max(1, (int) $ra->quantity),
                ];
            }
        }

        // Check availability for each attached amenity
        foreach ($preparedAmenities as $item) {
            $amenityId = $item['amenity_id'];
            if (empty($amenityId)) continue;

            if ($isAmenityRangeTaken($amenityId, $item['start_date'], $item['end_date'], $item['start_slot'], $item['end_slot'], $reservation->id)) {
                return response()->json([
                    'success' => false,
                    'message' => 'cant change date cause amenity aavailed is not available on selected date',
                ], 409);
            }
        }

        // Also check conflicts among prepared amenities in the SAME edit payload
        for ($i = 0; $i < count($preparedAmenities); $i++) {
            for ($j = $i + 1; $j < count($preparedAmenities); $j++) {
                if (!empty($preparedAmenities[$i]['amenity_id']) && $preparedAmenities[$i]['amenity_id'] === $preparedAmenities[$j]['amenity_id']) {
                    // Check date/slot overlap between item $i and item $j
                    $timelineI = $continuousSlotTimeline($preparedAmenities[$i]['start_date'], $preparedAmenities[$i]['end_date'], $preparedAmenities[$i]['start_slot'], $preparedAmenities[$i]['end_slot']);
                    $timelineJ = $continuousSlotTimeline($preparedAmenities[$j]['start_date'], $preparedAmenities[$j]['end_date'], $preparedAmenities[$j]['start_slot'], $preparedAmenities[$j]['end_slot']);
                    
                    $mapI = [];
                    foreach ($timelineI as [$d, $s]) { $mapI["{$d}_{$s}"] = true; }
                    foreach ($timelineJ as [$d, $s]) {
                        if (isset($mapI["{$d}_{$s}"])) {
                            return response()->json([
                                'success' => false,
                                'message' => 'cant change date cause amenity aavailed is not available on selected date',
                            ], 409);
                        }
                    }
                }
            }
        }

        // Update amenities records & calculate updated total
        $newAmenityTotal = 0;
        foreach ($preparedAmenities as $item) {
            $ra = $item['ra'];
            $amenityId = $item['amenity_id'];
            $amenityModel = \App\Models\Amenity::find($amenityId);

            $counts = $calculateContinuousSlotsCount($item['start_date'], $item['end_date'], $item['start_slot'], $item['end_slot']);
            $hasAircon = ($ra && str_contains((string) $ra->pricing_type, 'Aircon')) || (bool) ($amenityModel?->benefits?->is_aircon ?? false);

            $dayPrice = $amenityModel ? (float) $amenityModel->daytime_price : 0;
            $nightPrice = $amenityModel ? (float) $amenityModel->nighttime_price : 0;

            $quantity = max(1, (int) $item['quantity']);
            $amenityPrice = (($counts['day_count'] * $dayPrice) + ($counts['night_count'] * $nightPrice)) * $quantity;
            $newAmenityTotal += $amenityPrice;

            $pricingType = $counts['days_span'] > 1
                ? "Continuous Stay ({$counts['days_span']}D)" . ($hasAircon ? ' Aircon' : '')
                : (($item['start_slot'] === 'Daytime' && $item['end_slot'] === 'Nighttime') ? ($hasAircon ? 'DayToNight Aircon' : 'DayToNight') : ($hasAircon ? "{$item['start_slot']} Aircon" : $item['start_slot']));

            $raData = [
                'reservation_id' => $reservation->id,
                'amenity_id' => $amenityId,
                'start_date' => $item['start_date'],
                'end_date' => $item['end_date'],
                'start_slot' => $item['start_slot'],
                'end_slot' => $item['end_slot'],
                'day_slots_count' => $counts['day_count'],
                'night_slots_count' => $counts['night_count'],
                'pricing_type' => $pricingType,
                'price_at_booking' => round($amenityPrice, 2),
                'quantity' => $quantity,
                'remarks' => "Continuous Stay: {$item['start_date']} ({$item['start_slot']}) to {$item['end_date']} ({$item['end_slot']})",
            ];

            if ($ra) {
                $ra->update($raData);
            } else {
                \App\Models\ReservationAmenity::create($raData);
            }
        }

        $entranceFeeTotal = (float) ($reservation->entranceFee?->total_amount ?? 0);
        $newTotalAmount = round($newAmenityTotal + $entranceFeeTotal, 2);
        $amountPaid = (float) $reservation->amount_paid;
        $newRemainingBalance = max(0, round($newTotalAmount - $amountPaid, 2));

        $newPaymentStatus = $amountPaid >= $newTotalAmount
            ? 'Paid'
            : ($amountPaid > 0 ? 'Partially Paid' : 'Unpaid');

        $validated['total_amount'] = $newTotalAmount;
        $validated['remaining_balance'] = $newRemainingBalance;
        $validated['payment_status'] = $newPaymentStatus;
        $validated['reservation_date'] = $newStartDate ? now()->parse($newStartDate)->toDateTimeString() : null;
        $validated['end_date'] = $newEndDate ? now()->parse($newEndDate)->toDateTimeString() : null;
        $validated['start_slot'] = $newStartSlot;
        $validated['end_slot'] = $newEndSlot;
        $validated['total_days'] = $mainCounts['days_span'];

        unset($validated['amenities']);
        $reservation->update($validated);

        // Reload relation to return fresh data
        $reservation->load(['reservationAmenities.amenity', 'reservationGuests.customer', 'entranceFee']);

        $checkoutAt = $computeReservationCheckoutAt($reservation);

        $smsSent = false;
        $smsNote = '';
        if ($scheduleChanged) {
            try {
                $parkSettings = \App\Models\ParkSetting::first();
                $daytimeStart = $parkSettings?->daytime_start ?? '08:00';
                $nighttimeStart = $parkSettings?->nighttime_start ?? '18:00';
                $checkInTime = \Illuminate\Support\Carbon::parse($newStartSlot === 'Nighttime' ? $nighttimeStart : $daytimeStart)->format('g:i A');
                $checkInDate = \Illuminate\Support\Carbon::parse($newStartDate)->format('M d, Y');
                $checkInText = "{$checkInDate} at {$checkInTime}";
                $checkOutText = $checkoutAt ? ($checkoutAt->format('M d, Y') . ' at ' . $checkoutAt->format('g:i A')) : null;

                $philSms = app(\App\Services\PhilSmsService::class);
                $smsResult = $philSms->sendManualRescheduleNotice($reservation, $checkInText, $checkOutText);
                $smsSent = (bool) ($smsResult['success'] ?? false);

                if ($smsSent) {
                    $displayPhone = \App\Services\PhilSmsService::formatDisplayPhone($reservation->phone);
                    $smsNote = " SMS notification sent to {$displayPhone}.";
                } else {
                    Log::warning('[ManualRescheduleSMS] Failed to send schedule update SMS', [
                        'reservation_id' => $reservation->id,
                        'error' => $smsResult['error'] ?? null,
                        'message' => $smsResult['message'] ?? null,
                    ]);
                    $smsNote = ' (SMS notification could not be sent.)';
                }
            } catch (\Throwable $e) {
                Log::warning('[ManualRescheduleSMS] Exception while sending schedule update SMS: ' . $e->getMessage(), [
                    'reservation_id' => $reservation->id,
                ]);
                $smsNote = ' (SMS notification could not be sent.)';
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Reservation updated successfully.{$smsNote}",
            'sms_sent' => $smsSent,
            'reservation' => [
                'id' => $reservation->id,
                'booker_name' => $reservation->booker_name,
                'email' => $reservation->email,
                'phone' => $reservation->phone,
                'reservation_date' => $formatLocalDate($reservation, 'reservation_date'),
                'end_date' => $formatLocalDate($reservation, 'end_date'),
                'start_slot' => $reservation->start_slot ?? 'Daytime',
                'end_slot' => $reservation->end_slot ?? 'Daytime',
                'total_days' => $reservation->total_days ?? 1,
                'number_of_guests' => $reservation->number_of_guests,
                'status' => $reservation->status,
                'total_amount' => (float) $reservation->total_amount,
                'amount_paid' => (float) $reservation->amount_paid,
                'remaining_balance' => (float) $reservation->remaining_balance,
                'payment_status' => $reservation->payment_status,
                'checkout_at' => $checkoutAt?->toIso8601String(),
                'reservation_amenities' => $reservation->reservationAmenities->map(function ($ra) use ($formatLocalDate) {
                    return [
                        'id' => $ra->id,
                        'amenity_id' => $ra->amenity_id,
                        'amenity_name' => $ra->amenity?->amenities_name,
                        'pricing_type' => $ra->pricing_type,
                        'price_at_booking' => (float) $ra->price_at_booking,
                        'quantity' => (int) $ra->quantity,
                        'start_date' => $formatLocalDate($ra, 'start_date'),
                        'end_date' => $formatLocalDate($ra, 'end_date'),
                        'start_slot' => $ra->start_slot,
                        'end_slot' => $ra->end_slot,
                        'day_slots_count' => $ra->day_slots_count,
                        'night_slots_count' => $ra->night_slots_count,
                        'amenity' => [
                            'id' => $ra->amenity?->id,
                            'amenities_name' => $ra->amenity?->amenities_name,
                            'daytime_price' => (float) ($ra->amenity?->daytime_price ?? 0),
                            'nighttime_price' => (float) ($ra->amenity?->nighttime_price ?? 0),
                            'is_aircon' => (bool) ($ra->amenity?->benefits?->is_aircon ?? false),
                            'free_entrance' => (bool) ($ra->amenity?->benefits?->free_entrance ?? false),
                            'free_pool' => (bool) ($ra->amenity?->benefits?->free_pool ?? false),
                        ],
                    ];
                })->values(),
            ],
        ]);
    })->name('reservations.update');

    Route::get('/reservations/{reservation}/amenities/{reservationAmenity}/available-replacements', function (Request $request, Reservation $reservation, ReservationAmenity $reservationAmenity) use ($isAmenityRangeTaken, $formatLocalDate) {
        $user = $request->session()->get('auth_user');
        if (! $user || ! in_array($user['role'] ?? '', ['staff', 'admin'], true)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (strtolower(trim((string) $reservation->status)) !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Amenities can only be changed on pending reservations.',
            ], 422);
        }

        if ((int) $reservationAmenity->reservation_id !== (int) $reservation->id) {
            return response()->json([
                'success' => false,
                'message' => 'Amenity does not belong to this reservation.',
            ], 404);
        }

        $currentAmenity = $reservationAmenity->amenity ?: \App\Models\Amenity::find($reservationAmenity->amenity_id);
        if (! $currentAmenity) {
            return response()->json([
                'success' => false,
                'message' => 'Current amenity record not found.',
            ], 404);
        }

        $getCategoryBase = function ($name) {
            $trimmed = trim((string) $name);
            $base = trim(preg_replace('/\s*[-_#]?\s*(?:\d+|[A-Z]\b|[IVXLCDM]+)$/i', '', $trimmed));
            return strtolower(!empty($base) ? $base : $trimmed);
        };

        $currentCategory = $getCategoryBase($currentAmenity->amenities_name);
        $currentDayPrice = (float) $currentAmenity->daytime_price;
        $currentNightPrice = (float) $currentAmenity->nighttime_price;

        $sDate = $formatLocalDate($reservationAmenity, 'start_date') ?: ($formatLocalDate($reservation, 'reservation_date') ?: now()->toDateString());
        $eDate = $formatLocalDate($reservationAmenity, 'end_date') ?: ($formatLocalDate($reservation, 'end_date') ?: $sDate);
        $sSlot = $reservationAmenity->start_slot ?: ($reservation->start_slot ?: 'Daytime');
        $eSlot = $reservationAmenity->end_slot ?: ($reservation->end_slot ?: $sSlot);

        // Exclude other amenities already booked in the same reservation
        $otherBookedAmenityIds = $reservation->reservationAmenities()
            ->where('id', '!=', $reservationAmenity->id)
            ->pluck('amenity_id')
            ->filter()
            ->map(fn ($id) => (string) $id)
            ->all();

        $allActive = \App\Models\Amenity::where('status', true)->orderBy('amenities_name')->get();
        $replacements = [];

        foreach ($allActive as $cand) {
            if ((string) $cand->id === (string) $currentAmenity->id) {
                continue;
            }

            // 1. Same category constraint
            if ($getCategoryBase($cand->amenities_name) !== $currentCategory) {
                continue;
            }

            // 2. Same price constraint: BOTH daytime and overnight prices must match identically
            if (abs((float) $cand->daytime_price - $currentDayPrice) >= 0.01 ||
                abs((float) $cand->nighttime_price - $currentNightPrice) >= 0.01) {
                continue;
            }

            // 3. Not already booked in this reservation
            if (in_array((string) $cand->id, $otherBookedAmenityIds, true)) {
                continue;
            }

            // 4. Must be available on reservation schedule date/dates
            if ($isAmenityRangeTaken((string) $cand->id, $sDate, $eDate, $sSlot, $eSlot, $reservation->id)) {
                continue;
            }

            $replacements[] = [
                'id' => (string) $cand->id,
                'amenities_name' => $cand->amenities_name,
                'daytime_price' => (float) $cand->daytime_price,
                'nighttime_price' => (float) $cand->nighttime_price,
                'description' => $cand->description,
                'image' => $cand->image ? asset('storage/' . $cand->image) : null,
            ];
        }

        return response()->json([
            'success' => true,
            'current_amenity' => [
                'id' => (string) $currentAmenity->id,
                'name' => $currentAmenity->amenities_name,
                'category' => $currentCategory,
                'daytime_price' => $currentDayPrice,
                'nighttime_price' => $currentNightPrice,
            ],
            'schedule' => [
                'start_date' => $sDate,
                'end_date' => $eDate,
                'start_slot' => $sSlot,
                'end_slot' => $eSlot,
            ],
            'replacements' => $replacements,
        ]);
    })->name('reservations.amenities.available-replacements');

    Route::post('/reservations/{reservation}/amenities/{reservationAmenity}/change', function (Request $request, Reservation $reservation, ReservationAmenity $reservationAmenity) use ($isAmenityRangeTaken, $formatLocalDate, $computeReservationCheckoutAt) {
        $user = $request->session()->get('auth_user');
        if (! $user || ! in_array($user['role'] ?? '', ['staff', 'admin'], true)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (strtolower(trim((string) $reservation->status)) !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Amenities can only be changed on pending reservations.',
            ], 422);
        }

        if ((int) $reservationAmenity->reservation_id !== (int) $reservation->id) {
            return response()->json([
                'success' => false,
                'message' => 'Amenity does not belong to this reservation.',
            ], 404);
        }

        $validated = $request->validate([
            'new_amenity_id' => 'required|string',
        ]);

        $currentAmenity = $reservationAmenity->amenity ?: \App\Models\Amenity::find($reservationAmenity->amenity_id);
        if (! $currentAmenity) {
            return response()->json(['success' => false, 'message' => 'Current amenity record not found.'], 404);
        }

        $newAmenity = \App\Models\Amenity::where('id', $validated['new_amenity_id'])->first();
        if (! $newAmenity || ! $newAmenity->status) {
            return response()->json(['success' => false, 'message' => 'Selected replacement amenity is not active or does not exist.'], 422);
        }

        if ((string) $newAmenity->id === (string) $currentAmenity->id) {
            return response()->json(['success' => false, 'message' => 'Selected amenity is the same as current amenity.'], 422);
        }

        $getCategoryBase = function ($name) {
            $trimmed = trim((string) $name);
            $base = trim(preg_replace('/\s*[-_#]?\s*(?:\d+|[A-Z]\b|[IVXLCDM]+)$/i', '', $trimmed));
            return strtolower(!empty($base) ? $base : $trimmed);
        };

        $currentCategory = $getCategoryBase($currentAmenity->amenities_name);
        $newCategory = $getCategoryBase($newAmenity->amenities_name);

        if ($newCategory !== $currentCategory) {
            return response()->json(['success' => false, 'message' => 'Replacement amenity must be in the same category.'], 422);
        }

        $currentDayPrice = (float) $currentAmenity->daytime_price;
        $currentNightPrice = (float) $currentAmenity->nighttime_price;

        if (abs((float) $newAmenity->daytime_price - $currentDayPrice) >= 0.01 ||
            abs((float) $newAmenity->nighttime_price - $currentNightPrice) >= 0.01) {
            return response()->json(['success' => false, 'message' => 'Replacement amenity must have the same daytime and overnight price.'], 422);
        }

        $sDate = $formatLocalDate($reservationAmenity, 'start_date') ?: ($formatLocalDate($reservation, 'reservation_date') ?: now()->toDateString());
        $eDate = $formatLocalDate($reservationAmenity, 'end_date') ?: ($formatLocalDate($reservation, 'end_date') ?: $sDate);
        $sSlot = $reservationAmenity->start_slot ?: ($reservation->start_slot ?: 'Daytime');
        $eSlot = $reservationAmenity->end_slot ?: ($reservation->end_slot ?: $sSlot);

        // Check not already booked by another amenity on the same reservation
        $otherBookedAmenityIds = $reservation->reservationAmenities()
            ->where('id', '!=', $reservationAmenity->id)
            ->pluck('amenity_id')
            ->filter()
            ->map(fn ($id) => (string) $id)
            ->all();

        if (in_array((string) $newAmenity->id, $otherBookedAmenityIds, true)) {
            return response()->json(['success' => false, 'message' => 'The selected amenity is already part of this reservation.'], 422);
        }

        // Check availability
        if ($isAmenityRangeTaken((string) $newAmenity->id, $sDate, $eDate, $sSlot, $eSlot, $reservation->id)) {
            return response()->json(['success' => false, 'message' => 'The selected amenity is not available on the scheduled reservation dates.'], 409);
        }

        $oldAmenityId = $reservationAmenity->amenity_id;
        $oldAmenityName = $currentAmenity->amenities_name;

        // Update the reservation amenity record
        $reservationAmenity->update([
            'amenity_id' => $newAmenity->id,
        ]);

        $staffName = $user['name'] ?? 'Staff User';
        $staffId = isset($user['id']) && is_numeric($user['id']) ? (int) $user['id'] : null;

        // Activity log and notification creation
        \App\Models\ActivityLog::log(
            action: 'amenity_changed',
            activityType: 'amenity_changed',
            paymentAmount: 0.00,
            title: 'Amenity Changed',
            description: "Staff {$staffName} changed amenity from {$oldAmenityName} to {$newAmenity->amenities_name} for Reservation #{$reservation->id} ({$reservation->booker_name})",
            reservationId: $reservation->id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: $staffId,
            metadata: [
                'reservation_id' => $reservation->id,
                'booker_name' => $reservation->booker_name,
                'old_amenity_id' => $oldAmenityId,
                'old_amenity_name' => $oldAmenityName,
                'new_amenity_id' => $newAmenity->id,
                'new_amenity_name' => $newAmenity->amenities_name,
                'category' => $currentCategory,
                'daytime_price' => $currentDayPrice,
                'nighttime_price' => $currentNightPrice,
                'staff_name' => $staffName,
            ]
        );

        $reservation->load(['reservationAmenities.amenity', 'reservationGuests.customer', 'entranceFee']);
        $checkoutAt = $computeReservationCheckoutAt($reservation);

        return response()->json([
            'success' => true,
            'message' => "Amenity successfully changed from {$oldAmenityName} to {$newAmenity->amenities_name}.",
            'reservation' => [
                'id' => $reservation->id,
                'booker_name' => $reservation->booker_name,
                'email' => $reservation->email,
                'phone' => $reservation->phone,
                'reservation_date' => $formatLocalDate($reservation, 'reservation_date'),
                'end_date' => $formatLocalDate($reservation, 'end_date'),
                'start_slot' => $reservation->start_slot ?? 'Daytime',
                'end_slot' => $reservation->end_slot ?? 'Daytime',
                'total_days' => $reservation->total_days ?? 1,
                'number_of_guests' => $reservation->number_of_guests,
                'status' => $reservation->status,
                'total_amount' => (float) $reservation->total_amount,
                'amount_paid' => (float) $reservation->amount_paid,
                'remaining_balance' => (float) $reservation->remaining_balance,
                'payment_status' => $reservation->payment_status,
                'checkout_at' => $checkoutAt?->toIso8601String(),
                'reservation_amenities' => $reservation->reservationAmenities->map(function ($ra) use ($formatLocalDate) {
                    return [
                        'id' => $ra->id,
                        'amenity_id' => $ra->amenity_id,
                        'amenity_name' => $ra->amenity?->amenities_name,
                        'pricing_type' => $ra->pricing_type,
                        'price_at_booking' => (float) $ra->price_at_booking,
                        'quantity' => (int) $ra->quantity,
                        'start_date' => $formatLocalDate($ra, 'start_date'),
                        'end_date' => $formatLocalDate($ra, 'end_date'),
                        'start_slot' => $ra->start_slot,
                        'end_slot' => $ra->end_slot,
                        'day_slots_count' => $ra->day_slots_count,
                        'night_slots_count' => $ra->night_slots_count,
                        'amenity' => [
                            'id' => $ra->amenity?->id,
                            'amenities_name' => $ra->amenity?->amenities_name,
                            'daytime_price' => (float) ($ra->amenity?->daytime_price ?? 0),
                            'nighttime_price' => (float) ($ra->amenity?->nighttime_price ?? 0),
                            'is_aircon' => (bool) ($ra->amenity?->benefits?->is_aircon ?? false),
                            'free_entrance' => (bool) ($ra->amenity?->benefits?->free_entrance ?? false),
                            'free_pool' => (bool) ($ra->amenity?->benefits?->free_pool ?? false),
                        ],
                    ];
                })->values(),
            ],
        ]);
    })->name('reservations.amenities.change');

    Route::post('/reservations/{reservation}/reopen', function (Request $request, Reservation $reservation) use ($computeReservationCheckoutAt, $formatLocalDate) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $oldStatus = $reservation->status;
        $statusRaw = strtolower(trim((string) $oldStatus));
        $isCancelled = str_contains($statusRaw, 'cancel');
        $isNoShow = str_contains($statusRaw, 'no show') || str_contains($statusRaw, 'no_show') || str_contains($statusRaw, 'noshow');

        // STRICT GUARD: Only No Show and Cancelled are reopenable. Checked Out reservations CANNOT be reopened.
        if ((! $isCancelled && ! $isNoShow) || ! empty($reservation->check_out) || str_contains($statusRaw, 'checked out') || str_contains($statusRaw, 'checked_out')) {
            return response()->json([
                'success' => false,
                'message' => 'Only Cancelled or No Show reservations can be reopened. Checked Out reservations cannot be reopened.',
            ], 422);
        }

        // STRICT GUARD: Cannot reopen if expected check-in date/session has already passed.
        $expectedDateStr = $formatLocalDate($reservation, 'reservation_date');
        $todayStr = now()->toDateString();
        $startSlotLower = strtolower((string) ($reservation->start_slot ?? 'Daytime'));
        $isPastExpected = ! empty($expectedDateStr) && (
            $expectedDateStr < $todayStr
            || ($expectedDateStr === $todayStr && ! str_contains($startSlotLower, 'night') && now()->hour >= 17)
        );
        if ($isPastExpected) {
            return response()->json([
                'success' => false,
                'message' => 'This reservation cannot be reopened because its expected check-in has already passed.',
            ], 422);
        }

        $reservation->update([
            'status' => 'Pending',
            'reservation_type' => 'online',
            'check_in' => null,
            'check_out' => null,
        ]);

        // Reset any guest checkout timestamps
        $reservation->reservationGuests()->update(['checked_out_at' => null]);

        // Reactivate amenities if needed
        $reservation->reservationAmenities()->update(['status' => 'Active']);

        $staffName = $user['name'] ?? 'Staff User';
        ActivityLog::log(
            activityType: 'reservation_reopened',
            title: 'Reservation Reopened',
            description: "Reservation #{$reservation->id} ({$reservation->booker_name}) reopened from {$oldStatus} to Pending by {$staffName}",
            reservationId: $reservation->id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: (string) ($user['id'] ?? ''),
            metadata: [
                'previous_status' => $oldStatus,
                'new_status' => 'Pending',
            ]
        );

        $reservation->load(['reservationAmenities.amenity', 'reservationGuests.customer', 'entranceFee']);
        $checkoutAt = $computeReservationCheckoutAt($reservation);

        return response()->json([
            'success' => true,
            'message' => "Reservation #{$reservation->id} ({$reservation->booker_name}) reopened successfully! Status is now Pending and will appear on the Staff Reservations page.",
            'redirect_url' => route('staff.reservations'),
            'reservation' => [
                'id' => $reservation->id,
                'booker_name' => $reservation->booker_name,
                'status' => 'Pending',
                'reservation_type' => $reservation->reservation_type,
                'reservation_date' => $formatLocalDate($reservation, 'reservation_date'),
                'end_date' => $formatLocalDate($reservation, 'end_date'),
                'start_slot' => $reservation->start_slot,
                'end_slot' => $reservation->end_slot,
                'total_days' => $reservation->total_days,
                'total_amount' => (float) $reservation->total_amount,
                'amount_paid' => (float) $reservation->amount_paid,
                'remaining_balance' => (float) $reservation->remaining_balance,
                'payment_status' => $reservation->payment_status,
                'checkout_at' => $checkoutAt?->toIso8601String(),
            ],
        ]);
    })->name('reservations.reopen');

    Route::post('/reservations/{reservation}/status', function (Request $request, Reservation $reservation) use ($computeReservationCheckoutAt, $formatLocalDate) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'status' => 'required|in:Pending,Confirmed,Cancelled,No Show',
            'reason' => 'nullable|string|max:255',
        ]);

        $oldStatus = $reservation->status;
        $newStatus = $validated['status'];

        if ($newStatus === 'No Show') {
            $resDateStr = $formatLocalDate($reservation, 'reservation_date');
            $todayStr = now()->toDateString();

            if ($resDateStr && $resDateStr > $todayStr) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot mark this reservation as No-Show because its scheduled reservation date (' . \Illuminate\Support\Carbon::parse($resDateStr)->format('M d, Y') . ') has not passed yet.',
                ], 422);
            }

            if ($resDateStr && $resDateStr === $todayStr) {
                $checkoutAt = $computeReservationCheckoutAt($reservation);
                if ($checkoutAt && now()->lt($checkoutAt)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Cannot mark this reservation as No-Show because today\'s scheduled stay has not concluded yet (checkout: ' . $checkoutAt->format('g:i A') . ').',
                    ], 422);
                }
            }
        }

        $reservation->status = $newStatus;
        $reservation->save();

        $staffName = $user['name'] ?? 'Staff User';
        $title = match ($newStatus) {
            'Cancelled' => 'Reservation Cancelled',
            'No Show' => 'Reservation Marked as No-Show',
            'Pending' => 'Reservation Reopened',
            default => 'Reservation Status Updated',
        };
        $activityType = match ($newStatus) {
            'Cancelled' => 'reservation_cancelled',
            'No Show' => 'reservation_no_show',
            default => 'reservation_update',
        };
        $action = match ($newStatus) {
            'Cancelled' => 'cancelled',
            'No Show' => 'no_show',
            'Pending' => 'reservation_reopened',
            default => 'reservation_update',
        };

        ActivityLog::log(
            action: $action,
            activityType: $activityType,
            paymentAmount: 0.00,
            title: $title,
            description: "Reservation #{$reservation->id} ({$reservation->booker_name}) status changed from {$oldStatus} to {$newStatus} by {$staffName}",
            reservationId: $reservation->id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: isset($user['id']) && is_numeric($user['id']) ? (int) $user['id'] : null,
            metadata: [
                'previous_status' => $oldStatus,
                'new_status' => $newStatus,
                'reason' => $validated['reason'] ?? null,
            ]
        );

        $reservation->load(['reservationAmenities.amenity.benefits', 'reservationGuests.customer', 'entranceFee']);
        $checkoutAt = $computeReservationCheckoutAt($reservation);

        $smsSent = false;
        $smsNote = '';
        if (in_array($newStatus, ['Cancelled', 'No Show'], true) && $oldStatus !== $newStatus) {
            try {
                $philSms = app(\App\Services\PhilSmsService::class);
                $reason = $validated['reason'] ?? null;
                $smsResult = $newStatus === 'Cancelled'
                    ? $philSms->sendReservationCancelled($reservation, $reason)
                    : $philSms->sendReservationNoShow($reservation, $reason);

                $smsSent = (bool) ($smsResult['success'] ?? false);
                if ($smsSent) {
                    $displayPhone = \App\Services\PhilSmsService::formatDisplayPhone($reservation->phone);
                    $smsNote = " SMS notification sent to {$displayPhone}.";
                } else {
                    Log::warning('[ReservationStatusSMS] Failed to send status SMS', [
                        'reservation_id' => $reservation->id,
                        'status' => $newStatus,
                        'error' => $smsResult['error'] ?? null,
                        'message' => $smsResult['message'] ?? null,
                    ]);
                    $smsNote = ' (SMS notification could not be sent.)';
                }
            } catch (\Throwable $e) {
                Log::warning('[ReservationStatusSMS] Exception while sending status SMS: ' . $e->getMessage(), [
                    'reservation_id' => $reservation->id,
                    'status' => $newStatus,
                ]);
                $smsNote = ' (SMS notification could not be sent.)';
            }
        }

        $timeSlots = $reservation->reservationAmenities
            ->pluck('pricing_type')
            ->map(function ($pricingType) {
                $baseSlot = str_replace([' Aircon', 'Aircon'], '', $pricingType);
                if (str_contains($baseSlot, 'DayToNight')) return 'DayToNight';
                if (str_contains($baseSlot, 'NightToDay')) return 'NightToDay';
                if (str_contains($baseSlot, 'Daytime')) return 'Daytime';
                if (str_contains($baseSlot, 'Nighttime')) return 'Nighttime';
                return $baseSlot;
            })
            ->unique()
            ->values()
            ->sort()
            ->toArray();

        return response()->json([
            'success' => true,
            'message' => "Reservation #{$reservation->id} marked as {$newStatus}.{$smsNote}",
            'sms_sent' => $smsSent,
            'reservation' => [
                'id' => $reservation->id,
                'booker_name' => $reservation->booker_name,
                'email' => $reservation->email,
                'phone' => $reservation->phone,
                'reservation_date' => $formatLocalDate($reservation, 'reservation_date'),
                'end_date' => $formatLocalDate($reservation, 'end_date'),
                'start_slot' => $reservation->start_slot ?? 'Daytime',
                'end_slot' => $reservation->end_slot ?? 'Daytime',
                'time_slots' => $timeSlots,
                'total_days' => $reservation->total_days ?? 1,
                'number_of_guests' => $reservation->number_of_guests,
                'status' => $reservation->status,
                'total_amount' => (float) $reservation->total_amount,
                'amount_paid' => (float) $reservation->amount_paid,
                'remaining_balance' => (float) $reservation->remaining_balance,
                'payment_status' => $reservation->payment_status,
                'payment_method' => $reservation->payment_method,
                'checkout_at' => $checkoutAt?->toIso8601String(),
                'reservation_amenities' => $reservation->reservationAmenities->map(function ($ra) use ($formatLocalDate) {
                    return [
                        'id' => $ra->id,
                        'amenity_id' => $ra->amenity_id,
                        'amenity_name' => $ra->amenity?->amenities_name,
                        'pricing_type' => $ra->pricing_type,
                        'price_at_booking' => (float) $ra->price_at_booking,
                        'quantity' => (int) $ra->quantity,
                        'start_date' => $formatLocalDate($ra, 'start_date'),
                        'end_date' => $formatLocalDate($ra, 'end_date'),
                        'start_slot' => $ra->start_slot,
                        'end_slot' => $ra->end_slot,
                        'day_slots_count' => $ra->day_slots_count,
                        'night_slots_count' => $ra->night_slots_count,
                        'amenity' => [
                            'id' => $ra->amenity?->id,
                            'amenities_name' => $ra->amenity?->amenities_name,
                            'daytime_price' => (float) ($ra->amenity?->daytime_price ?? 0),
                            'nighttime_price' => (float) ($ra->amenity?->nighttime_price ?? 0),
                            'is_aircon' => (bool) ($ra->amenity?->benefits?->is_aircon ?? false),
                            'free_entrance' => (bool) ($ra->amenity?->benefits?->free_entrance ?? false),
                            'free_pool' => (bool) ($ra->amenity?->benefits?->free_pool ?? false),
                        ],
                    ];
                })->values(),
                'reservation_guests' => $reservation->reservationGuests->map(function ($guestEntry) {
                    $customer = $guestEntry->customer;
                    return [
                        'id' => $guestEntry->id,
                        'customer_id' => $customer?->id,
                        'amenity_id' => $guestEntry->amenity_id,
                        'is_primary_guest' => $guestEntry->is_primary_guest,
                        'checked_out_at' => $guestEntry->checked_out_at,
                        'customer' => $customer ? [
                            'id' => $customer->id,
                            'first_name' => $customer->first_name,
                            'middle_name' => $customer->middle_name,
                            'last_name' => $customer->last_name,
                            'age' => $customer->age,
                            'gender' => $customer->gender,
                            'is_foreigner' => $customer->is_foreigner,
                            'phone' => $customer->phone,
                            'email' => $customer->email,
                        ] : null,
                    ];
                })->values(),
            ],
        ]);
    })->name('reservations.update-status');

    // ── Staff Reschedule Requests Management ─────────────────────────────────
    Route::post('/reservations/{reservation}/send-reschedule-request', function (Request $request, Reservation $reservation) use ($formatLocalDate) {
        $user = $request->session()->get('auth_user');
        if (! $user || ! in_array($user['role'], ['staff', 'admin'], true)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'message' => 'nullable|string|max:1500',
            'phone' => 'nullable|string|max:30',
        ]);

        $statusRaw = strtolower(trim((string) $reservation->status));
        if (in_array($statusRaw, ['cancelled', 'checked out', 'no show'], true) || ! empty($reservation->check_in)) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot reschedule a reservation that is already cancelled, no-show, or checked in.',
            ], 422);
        }

        $recipientPhone = trim((string) ($request->input('phone') ?: $reservation->phone));
        if (empty($recipientPhone)) {
            return response()->json([
                'success' => false,
                'message' => 'Booker does not have a phone number on file. Please specify a phone number.',
            ], 422);
        }

        // Block sending if there is already an active unconfirmed request submitted by the guest
        $submittedRequest = \App\Models\RescheduleRequest::where('reservation_id', $reservation->id)
            ->where('status', 'submitted')
            ->latest()
            ->first();

        if ($submittedRequest) {
            $formattedId = $reservation->formatted_id ?: str_pad((string) $reservation->id, 4, '0', STR_PAD_LEFT);
            $typeLabel = $submittedRequest->isRefund() ? '50% downpayment refund' : 'reschedule';
            return response()->json([
                'success' => false,
                'message' => "Cannot send a new link: Reservation #{$formattedId} already has an active {$typeLabel} request submitted by the guest awaiting staff confirmation. Please review and confirm or decline the existing request first.",
            ], 422);
        }

        // Check if there is already an active pending request for this reservation
        $activeRequest = \App\Models\RescheduleRequest::where('reservation_id', $reservation->id)
            ->where('status', 'pending')
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->whereNull('used_at')
            ->latest()
            ->first();

        $isResend = false;
        if ($activeRequest) {
            // Cannot create a new link while one is already active!
            // Reuse the existing active token and link
            $reschedReq = $activeRequest;
            $token = $activeRequest->token;
            $rescheduleUrl = url('/reservation/reschedule/' . $token);
            $expiresAt = $activeRequest->expires_at;
            $isResend = true;
        } else {
            // Expire any stale pending requests for this reservation
            \App\Models\RescheduleRequest::where('reservation_id', $reservation->id)
                ->where('status', 'pending')
                ->update(['status' => 'expired']);

            $token = \Illuminate\Support\Str::random(48);
            $rescheduleUrl = url('/reservation/reschedule/' . $token);
            $expiresAt = now()->addHours(24);

            $origDate = $formatLocalDate($reservation, 'reservation_date')
                ?: ($reservation->reservation_date ? \Carbon\Carbon::parse($reservation->reservation_date)->toDateString() : now()->toDateString());

            $reschedReq = \App\Models\RescheduleRequest::create([
                'reservation_id' => $reservation->id,
                'token' => $token,
                'original_date' => $origDate,
                'status' => 'pending',
                'expires_at' => $expiresAt,
            ]);
        }

        $parkSettings = \App\Models\ParkSetting::first();
        $parkContact = $parkSettings?->contact_number ?: '09383763722';
        $bookerName = trim((string) $reservation->booker_name) ?: 'Valued Guest';
        $formattedId = $reservation->formatted_id ?: str_pad((string) $reservation->id, 4, '0', STR_PAD_LEFT);

        $inputMsg = trim((string) $request->input('message'));
        if (empty($inputMsg)) {
            $reasonSentence = "We regret to inform you that the park will not be available on your scheduled date due to unfavorable weather conditions.";
            $actualMessage = "Hi {$bookerName},\n\n"
                . "This is from Hinaguan Nature Park regarding your reservation #{$formattedId}.\n\n"
                . "{$reasonSentence}\n\n"
                . "You may choose a new preferred date or request a 50% refund using the link below.\n"
                . "Please note: the link will be available within 24 hours.\n\n"
                . "For further assistance, you may also call us at 📞 {$parkContact}.\n\n"
                . "Thank you for your kind understanding and continued support.\n\n"
                . "{$rescheduleUrl}";
        } else {
            if (str_contains($inputMsg, '{link}')) {
                $actualMessage = str_replace('{link}', $rescheduleUrl, $inputMsg);
            } elseif (! str_contains($inputMsg, $rescheduleUrl)) {
                if (str_contains($inputMsg, 'This is from Hinaguan Nature Park') || str_starts_with($inputMsg, 'Hi ')) {
                    $actualMessage = $inputMsg . "\n\n" . $rescheduleUrl;
                } else {
                    $reason = trim($inputMsg);
                    if (str_starts_with(strtolower($reason), 'due to ')) {
                        $reasonSentence = "We regret to inform you that the park will not be available on your scheduled date " . $reason . ".";
                    } elseif (str_starts_with(strtolower($reason), 'we regret to inform you')) {
                        $reasonSentence = $reason;
                    } else {
                        $reasonSentence = "We regret to inform you that the park will not be available on your scheduled date due to " . $reason . ".";
                    }

                    $actualMessage = "Hi {$bookerName},\n\n"
                        . "This is from Hinaguan Nature Park regarding your reservation #{$formattedId}.\n\n"
                        . "{$reasonSentence}\n\n"
                        . "You may choose a new preferred date or request a 50% refund using the link below.\n"
                        . "Please note: the link will be available within 24 hours.\n\n"
                        . "For further assistance, you may also call us at 📞 {$parkContact}.\n\n"
                        . "Thank you for your kind understanding and continued support.\n\n"
                        . "{$rescheduleUrl}";
                }
            } else {
                $actualMessage = $inputMsg;
            }
        }

        $reschedReq->update(['reason' => $actualMessage]);

        $philSms = app(\App\Services\PhilSmsService::class);
        $smsResult = $philSms->sendRescheduleLink($reservation, $actualMessage, $recipientPhone);

        $staffName = $user['name'] ?? 'Staff User';
        $displayPhone = \App\Services\PhilSmsService::formatDisplayPhone($recipientPhone);

        $actionTitle = $isResend ? 'Reschedule Link Resent via SMS' : 'Reschedule Link Sent via SMS';
        $actionDesc = $isResend
            ? "Active rescheduling link resent to {$reservation->booker_name} ({$displayPhone}) for Res #{$reservation->id} by {$staffName}"
            : "Rescheduling link sent to {$reservation->booker_name} ({$displayPhone}) for Res #{$reservation->id} by {$staffName}";

        ActivityLog::log(
            activityType: 'reservation_reschedule_link_sent',
            title: $actionTitle,
            description: $actionDesc,
            reservationId: $reservation->id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: (string) ($user['id'] ?? ''),
            metadata: [
                'reschedule_request_id' => $reschedReq->id,
                'recipient_phone' => $recipientPhone,
                'recipient_phone_display' => $displayPhone,
                'is_resend' => $isResend,
                'sms_success' => $smsResult['success'] ?? false,
                'sms_error' => $smsResult['error'] ?? null,
            ]
        );

        $activePayload = [
            'id' => $reschedReq->id,
            'token' => $token,
            'url' => $rescheduleUrl,
            'expires_at' => $expiresAt?->toIso8601String(),
            'expires_at_formatted' => $expiresAt?->format('M d, Y g:i A'),
            'expires_human' => $expiresAt?->diffForHumans(),
        ];

        if (! ($smsResult['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => 'Reschedule link was verified, but PhilSMS failed to deliver SMS: ' . ($smsResult['message'] ?? 'Unknown error'),
                'token' => $token,
                'reschedule_url' => $rescheduleUrl,
                'active_reschedule_request' => $activePayload,
                'is_resend' => $isResend,
                'sms_result' => $smsResult,
                'request_id' => $reschedReq->id,
            ], 422);
        }

        return response()->json([
            'success' => true,
            'is_resend' => $isResend,
            'message' => $isResend
                ? "Active link is still valid until {$expiresAt?->format('M d, g:i A')} ({$expiresAt?->diffForHumans()}). Link was resent via SMS to {$displayPhone}!"
                : "Temporary rescheduling link generated and SMS sent to {$displayPhone}!",
            'token' => $token,
            'reschedule_url' => $rescheduleUrl,
            'active_reschedule_request' => $activePayload,
            'sms_result' => $smsResult,
            'request_id' => $reschedReq->id,
        ]);
    })->name('reservations.send-reschedule-request');

    Route::get('/reschedule-requests', function (Request $request) use ($formatLocalDate) {
        $user = $request->session()->get('auth_user');
        if (! $user || ! in_array($user['role'], ['staff', 'admin'], true)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Auto-expire overdue pending requests
        \App\Models\RescheduleRequest::where('status', 'pending')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);

        $status = $request->query('status');
        $query = \App\Models\RescheduleRequest::with(['reservation.reservationAmenities.amenity', 'approver', 'replacementAmenity'])
            ->orderByDesc('created_at');

        if (! empty($status) && $status !== 'all') {
            if ($status === 'refund') {
                $query->where('request_type', 'refund');
            } elseif ($status === 'reschedule') {
                $query->where('request_type', 'reschedule');
            } else {
                $query->where('status', $status);
            }
        }

        $allRequests = $query->get();
        $counts = [
            'all' => \App\Models\RescheduleRequest::count(),
            'submitted' => \App\Models\RescheduleRequest::where('status', 'submitted')->count(),
            'pending' => \App\Models\RescheduleRequest::where('status', 'pending')->where('expires_at', '>=', now())->count(),
            'approved' => \App\Models\RescheduleRequest::where('status', 'approved')->count(),
            'declined' => \App\Models\RescheduleRequest::where('status', 'declined')->count(),
            'refund' => \App\Models\RescheduleRequest::where('request_type', 'refund')->count(),
        ];

        $items = $allRequests->map(function ($req) use ($formatLocalDate) {
            $res = $req->reservation;
            $stayDays = (int) ($res?->total_days ?? 1);
            if ($stayDays < 1) $stayDays = 1;

            $slot = $res?->start_slot ?? 'Daytime';

            $origStart = $req->original_date ? \Carbon\Carbon::parse($req->original_date)->toDateString() : null;
            $origEnd = $origStart && $stayDays > 1 ? \Carbon\Carbon::parse($origStart)->addDays($stayDays - 1)->toDateString() : $origStart;

            $reqStart = $req->requested_date ? \Carbon\Carbon::parse($req->requested_date)->toDateString() : null;
            $reqEnd = $reqStart && $stayDays > 1 ? \Carbon\Carbon::parse($reqStart)->addDays($stayDays - 1)->toDateString() : $reqStart;

            $origFormatted = $origStart ? \Carbon\Carbon::parse($origStart)->format('M d, Y') : '—';
            if ($origStart && $stayDays > 1) {
                $origFormatted .= ' – ' . \Carbon\Carbon::parse($origEnd)->format('M d, Y') . " ({$stayDays}D, {$slot})";
            } elseif ($origStart) {
                $origFormatted .= " ({$slot})";
            }

            $reqFormatted = $reqStart ? \Carbon\Carbon::parse($reqStart)->format('M d, Y') : '—';
            if ($reqStart && $stayDays > 1) {
                $reqFormatted .= ' – ' . \Carbon\Carbon::parse($reqEnd)->format('M d, Y') . " ({$stayDays}D, {$slot})";
            } elseif ($reqStart) {
                $reqFormatted .= " ({$slot})";
            }

            $refundAmt = (float) ($req->refund_amount ?? 0);
            $amountPaid = (float) ($res?->amount_paid ?? 0);
            $totalAmount = (float) ($res?->total_amount ?? 0);

            $approverName = $req->approver?->name;
            if (! $approverName && $req->approved_by) {
                $approverName = \App\Models\AdminAccount::find($req->approved_by)?->name 
                    ?: \App\Models\StaffAccount::find($req->approved_by)?->name;
            }
            if (! $approverName && $req->approved_at) {
                $approverName = 'Staff User';
            }

            return [
                'id' => $req->id,
                'reservation_id' => $req->reservation_id,
                'booker_name' => $res?->booker_name ?? 'Guest',
                'phone' => \App\Services\PhilSmsService::formatDisplayPhone($res?->phone),
                'phone_raw' => $res?->phone ?? '',
                'total_days' => $stayDays,
                'start_slot' => $slot,
                'original_date' => $origFormatted,
                'original_date_raw' => $origStart,
                'requested_date' => $reqFormatted,
                'requested_date_raw' => $reqStart,
                'requested_end_date_raw' => $reqEnd,
                'request_type' => $req->request_type ?? 'reschedule',
                'is_refund' => $req->isRefund(),
                'refund_amount' => $refundAmt,
                'refund_amount_formatted' => '₱' . number_format($refundAmt, 2),
                'ewallet_provider' => $req->ewallet_provider ?? 'GCash',
                'ewallet_account_number' => $req->ewallet_account_number ?? '',
                'ewallet_account_name' => $req->ewallet_account_name ?? '',
                'refund_reference_number' => $req->refund_reference_number ?? '',
                'refund_notes' => $req->refund_notes ?? '',
                'refunded_at' => $req->refunded_at ? $req->refunded_at->format('M d, Y g:i A') : null,
                'amount_paid' => $amountPaid,
                'amount_paid_formatted' => '₱' . number_format($amountPaid, 2),
                'total_amount' => $totalAmount,
                'total_amount_formatted' => '₱' . number_format($totalAmount, 2),
                'replacement_amenity' => $req->replacementAmenity ? [
                    'id' => (string) $req->replacementAmenity->id,
                    'name' => $req->replacementAmenity->amenities_name,
                    'daytime_price' => (float) $req->replacementAmenity->daytime_price,
                    'nighttime_price' => (float) $req->replacementAmenity->nighttime_price,
                ] : null,
                'status' => $req->status,
                'reason' => $req->reason,
                'decline_reason' => $req->decline_reason,
                'expires_at' => $req->expires_at ? $req->expires_at->format('M d, Y g:i A') : '—',
                'is_expired' => $req->isExpired(),
                'used_at' => $req->used_at ? $req->used_at->format('M d, Y g:i A') : null,
                'created_at' => $req->created_at ? $req->created_at->format('M d, Y g:i A') : '—',
                'created_at_human' => $req->created_at ? $req->created_at->diffForHumans() : '',
                'submitted_at_human' => $req->used_at ? $req->used_at->diffForHumans() : null,
                'approved_at' => $req->approved_at ? $req->approved_at->format('M d, Y g:i A') : null,
                'approver_name' => $approverName,
                'amenities' => $res?->reservationAmenities->map(fn($ra) => $ra->amenity?->amenities_name)->filter()->values()->all() ?? [],
            ];
        });

        return response()->json([
            'success' => true,
            'requests' => $items,
            'counts' => $counts,
            'submitted_count' => $counts['submitted'],
            'total_count' => $counts['all'],
        ]);
    })->name('reschedule-requests.index');

    Route::post('/reschedule-requests/{rescheduleRequest}/approve', function (Request $request, \App\Models\RescheduleRequest $rescheduleRequest) use ($isAmenityRangeTaken, $formatLocalDate, $computeReservationCheckoutAt) {
        $user = $request->session()->get('auth_user');
        if (! $user || ! in_array($user['role'], ['staff', 'admin'], true)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($rescheduleRequest->status !== 'submitted') {
            return response()->json([
                'success' => false,
                'message' => 'Only submitted reschedule or refund requests can be approved.',
            ], 422);
        }

        $reservation = $rescheduleRequest->reservation()->with(['reservationAmenities.amenity'])->first();
        if (! $reservation) {
            return response()->json(['success' => false, 'message' => 'Reservation not found.'], 404);
        }

        $staffId = $user['id'] ?? null;
        $staffName = $user['name'] ?? 'Staff User';

        // ── Case A: Process 50% Refund Request ───────────────────────────
        if ($rescheduleRequest->isRefund()) {
            $refNumber = trim((string) $request->input('reference_number', ''));
            $refundNotes = trim((string) $request->input('notes', ''));

            $originalPaid = (float) $reservation->amount_paid;
            if ($originalPaid <= 0 && (float) $reservation->total_amount > 0) {
                $originalPaid = round((float) $reservation->total_amount * 0.50, 2);
            }
            $refundAmount = (float) ($rescheduleRequest->refund_amount ?: round($originalPaid * 0.50, 2));
            $retainedAmount = max(0, round($originalPaid - $refundAmount, 2));

            // Update reservation: amount_paid reduces to retained 50%, refunded_amount holds the 50% returned, status becomes Cancelled
            $reservation->update([
                'amount_paid' => $retainedAmount,
                'refunded_amount' => $refundAmount,
                'remaining_balance' => 0.00,
                'status' => 'Cancelled',
            ]);

            // Release reserved amenities so date slots become available to other guests
            // Uses 'Completed' status to respect enum constraint and free slot availability
            $reservation->reservationAmenities()->update(['status' => 'Completed']);

            // Update request record
            $rescheduleRequest->update([
                'status' => 'approved',
                'approved_by' => $staffId,
                'approved_at' => now(),
                'refunded_at' => now(),
                'refund_reference_number' => $refNumber ?: null,
                'refund_notes' => $refundNotes ?: null,
            ]);

            // Log activity with explicit staff / actor attribution for notification and activity ledger
            $refText = $refNumber ? " (Ref: {$refNumber})" : "";
            $staffRole = $user['role'] ?? 'staff';
            $roleDisplay = ucfirst($staffRole);

            \App\Models\ActivityLog::log(
                activityType: 'reservation_refund_processed',
                title: "50% Refund Sent by {$staffName}",
                description: "50% refund of ₱" . number_format($refundAmount, 2) . " processed & sent by {$roleDisplay} {$staffName} via {$rescheduleRequest->ewallet_provider} ({$rescheduleRequest->ewallet_account_number}) to {$rescheduleRequest->ewallet_account_name}{$refText}. Reservation #{$reservation->id} cancelled. ₱" . number_format($retainedAmount, 2) . " retained.",
                reservationId: $reservation->id,
                actorName: $staffName,
                actorRole: $staffRole,
                staffId: (string) ($staffId ?? ''),
                paymentAmount: -($refundAmount),
                metadata: [
                    'reschedule_request_id' => $rescheduleRequest->id,
                    'original_paid' => $originalPaid,
                    'refund_amount' => $refundAmount,
                    'retained_amount' => $retainedAmount,
                    'ewallet_provider' => $rescheduleRequest->ewallet_provider,
                    'ewallet_account_number' => $rescheduleRequest->ewallet_account_number,
                    'ewallet_account_name' => $rescheduleRequest->ewallet_account_name,
                    'reference_number' => $refNumber,
                    'notes' => $refundNotes,
                    'refunded_by' => $staffName,
                    'refunded_by_role' => $staffRole,
                    'refunded_by_id' => $staffId,
                ]
            );

            // Send SMS notification to guest confirming refund is done & successful
            $smsResult = ['success' => false, 'message' => 'SMS not sent'];
            try {
                $philSms = app(\App\Services\PhilSmsService::class);
                $targetPhone = !empty($reservation->phone) ? $reservation->phone : ($rescheduleRequest->ewallet_account_number ?: '');
                $smsResult = $philSms->sendRefundApproved(
                    $reservation,
                    $refundAmount,
                    $rescheduleRequest->ewallet_provider ?: 'GCash',
                    $rescheduleRequest->ewallet_account_number ?: $targetPhone,
                    $refNumber ?: null
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("Failed to send refund approved SMS for reservation #{$reservation->id}: " . $e->getMessage());
                $smsResult = ['success' => false, 'error' => $e->getMessage()];
            }

            return response()->json([
                'success' => true,
                'message' => "50% refund of ₱" . number_format($refundAmount, 2) . " has been successfully processed by {$staffName}. Reservation #{$reservation->id} is cancelled and an SMS confirmation was dispatched to the guest.",
                'refund_amount' => $refundAmount,
                'retained_amount' => $retainedAmount,
                'refunded_by' => $staffName,
                'sms_result' => $smsResult,
            ]);
        }

        // ── Case B: Reschedule Date Change Request (Existing) ────────────
        $newStartDate = $rescheduleRequest->requested_date;
        if (empty($newStartDate)) {
            return response()->json(['success' => false, 'message' => 'No requested date found on this request.'], 422);
        }

        $origStartDate = $rescheduleRequest->original_date ?: $formatLocalDate($reservation, 'reservation_date');
        $daysDiff = 0;
        if ($origStartDate && $newStartDate) {
            $daysDiff = (int) round(\Carbon\Carbon::parse($origStartDate)->diffInDays(\Carbon\Carbon::parse($newStartDate), false));
        }

        $stayDays = (int) ($reservation->total_days ?? 1);
        if ($stayDays < 1) $stayDays = 1;
        $newEndDate = \Carbon\Carbon::parse($newStartDate)->addDays($stayDays - 1)->toDateString();

        $sSlot = $reservation->start_slot ?? 'Daytime';
        $eSlot = $reservation->end_slot ?? $sSlot;

        $replacementAmenity = null;
        if ($rescheduleRequest->replacement_amenity_id) {
            $replacementAmenity = \App\Models\Amenity::find($rescheduleRequest->replacement_amenity_id);
            if (! $replacementAmenity) {
                return response()->json([
                    'success' => false,
                    'message' => 'Requested replacement amenity was not found.',
                ], 404);
            }
        }

        // Final availability validation
        foreach ($reservation->reservationAmenities as $ra) {
            $amenityId = $replacementAmenity ? (string) $replacementAmenity->id : (string) $ra->amenity_id;
            if (empty($amenityId)) continue;

            $raStart = $ra->start_date ? \Carbon\Carbon::parse($ra->start_date)->addDays($daysDiff)->toDateString() : $newStartDate;
            $raEnd = $ra->end_date ? \Carbon\Carbon::parse($ra->end_date)->addDays($daysDiff)->toDateString() : $newEndDate;
            $raSSlot = $ra->start_slot ?: $sSlot;
            $raESlot = $ra->end_slot ?: $eSlot;

            if ($isAmenityRangeTaken($amenityId, $raStart, $raEnd, $raSSlot, $raESlot, $reservation->id)) {
                $name = $replacementAmenity ? $replacementAmenity->amenities_name : ($ra->amenity?->amenities_name ?? 'An amenity');
                return response()->json([
                    'success' => false,
                    'message' => "Cannot approve reschedule: {$name} is no longer available on {$raStart} to {$raEnd}.",
                ], 409);
            }
        }

        // Update reservation dates
        $reservation->reservation_date = $newStartDate;
        $reservation->end_date = $newEndDate;
        $reservation->save();

        // Update reservation amenities
        $swappedDetails = '';
        foreach ($reservation->reservationAmenities as $ra) {
            $raStart = $ra->start_date ? \Carbon\Carbon::parse($ra->start_date)->addDays($daysDiff)->toDateString() : $newStartDate;
            $raEnd = $ra->end_date ? \Carbon\Carbon::parse($ra->end_date)->addDays($daysDiff)->toDateString() : $newEndDate;
            $ra->start_date = $raStart;
            $ra->end_date = $raEnd;
            if ($replacementAmenity) {
                $prevName = $ra->amenity?->amenities_name ?? 'Previous Amenity';
                $ra->amenity_id = (string) $replacementAmenity->id;
                $ra->remarks = "Rescheduled & swapped from {$prevName} to {$replacementAmenity->amenities_name}: {$raStart} ({$ra->start_slot}) to {$raEnd} ({$ra->end_slot})";
                $swappedDetails = " (Amenity changed from {$prevName} to {$replacementAmenity->amenities_name})";
            } else {
                $ra->remarks = "Rescheduled: {$raStart} ({$ra->start_slot}) to {$raEnd} ({$ra->end_slot})";
            }
            $ra->save();
        }

        // Update reschedule request
        $rescheduleRequest->update([
            'status' => 'approved',
            'approved_by' => $user['id'],
            'approved_at' => now(),
        ]);

        // Send approval SMS confirmation via PhilSMS
        $parkSettings = \App\Models\ParkSetting::first();
        $daytimeStart = $parkSettings?->daytime_start ?? '08:00';
        $daytimeEnd = $parkSettings?->daytime_end ?? '18:00';
        $nighttimeStart = $parkSettings?->nighttime_start ?? '18:00';
        $nighttimeEnd = $parkSettings?->nighttime_end ?? '06:00';

        $cleanStartSlot = str_contains($sSlot, 'Night') ? 'Nighttime' : 'Daytime';
        $cleanEndSlot = str_contains($eSlot, 'Night') ? 'Nighttime' : 'Daytime';

        $checkInTime = \Carbon\Carbon::parse($cleanStartSlot === 'Nighttime' ? $nighttimeStart : $daytimeStart)->format('g:i A');
        $checkOutTime = \Carbon\Carbon::parse($cleanEndSlot === 'Nighttime' ? $nighttimeEnd : $daytimeEnd)->format('g:i A');

        $checkInDate = \Carbon\Carbon::parse($newStartDate)->format('M d, Y');
        if ($cleanEndSlot === 'Nighttime') {
            $checkOutDate = \Carbon\Carbon::parse($newEndDate)->addDay()->format('M d, Y');
        } else {
            $checkOutDate = \Carbon\Carbon::parse($newEndDate)->format('M d, Y');
        }

        $checkInText = "{$checkInDate} at {$checkInTime}";
        $checkOutText = "{$checkOutDate} at {$checkOutTime}";

        $philSms = app(\App\Services\PhilSmsService::class);
        $smsResult = $philSms->sendRescheduleApproval($reservation, $checkInText, $checkOutText);

        $staffName = $user['name'] ?? 'Staff User';
        ActivityLog::log(
            activityType: 'reservation_reschedule_approved',
            title: 'Reschedule Request Approved',
            description: "Reschedule request for Res #{$reservation->id} ({$reservation->booker_name}) approved to {$newStartDate}{$swappedDetails} by {$staffName}",
            reservationId: $reservation->id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: (string) ($user['id'] ?? ''),
            metadata: [
                'reschedule_request_id' => $rescheduleRequest->id,
                'old_date' => $origStartDate,
                'new_date' => $newStartDate,
                'replacement_amenity' => $replacementAmenity?->amenities_name,
                'check_in' => $checkInText,
                'check_out' => $checkOutText,
                'sms_success' => $smsResult['success'] ?? false,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => "Reservation #{$reservation->id} successfully rescheduled! Check-in: {$checkInText}, Check-out: {$checkOutText}.",
            'new_date' => $newStartDate,
            'check_in' => $checkInText,
            'check_out' => $checkOutText,
            'reservation_id' => $reservation->id,
        ]);
    })->name('reschedule-requests.approve');

    Route::post('/reschedule-requests/{rescheduleRequest}/decline', function (Request $request, \App\Models\RescheduleRequest $rescheduleRequest) {
        $user = $request->session()->get('auth_user');
        if (! $user || ! in_array($user['role'], ['staff', 'admin'], true)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $declineReason = trim((string) $request->input('decline_reason', ''));

        $rescheduleRequest->update([
            'status' => 'declined',
            'approved_by' => $user['id'],
            'approved_at' => now(),
            'decline_reason' => $declineReason ?: null,
        ]);

        $reservation = $rescheduleRequest->reservation;
        $staffName = $user['name'] ?? 'Staff User';

        if ($rescheduleRequest->isRefund()) {
            if ($reservation) {
                $philSms = app(\App\Services\PhilSmsService::class);
                $philSms->sendRefundDeclined($reservation, $declineReason ?: null);
            }

            ActivityLog::log(
                activityType: 'reservation_refund_declined',
                title: '50% Refund Request Declined',
                description: "50% refund request #{$rescheduleRequest->id} for Res #{$rescheduleRequest->reservation_id} declined by {$staffName}",
                reservationId: $rescheduleRequest->reservation_id,
                actorName: $staffName,
                actorRole: $user['role'] ?? 'staff',
                staffId: (string) ($user['id'] ?? ''),
                metadata: [
                    'reschedule_request_id' => $rescheduleRequest->id,
                    'decline_reason' => $declineReason,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => '50% Refund request has been declined and notification SMS sent to the guest.',
            ]);
        }

        if ($reservation) {
            $philSms = app(\App\Services\PhilSmsService::class);
            $philSms->sendRescheduleDeclined($reservation, $declineReason ?: null);
        }

        ActivityLog::log(
            activityType: 'reservation_reschedule_declined',
            title: 'Reschedule Request Declined',
            description: "Reschedule request #{$rescheduleRequest->id} for Res #{$rescheduleRequest->reservation_id} declined by {$staffName}",
            reservationId: $rescheduleRequest->reservation_id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: (string) ($user['id'] ?? ''),
            metadata: [
                'reschedule_request_id' => $rescheduleRequest->id,
                'decline_reason' => $declineReason,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Reschedule request has been declined and notification SMS sent to the guest.',
        ]);
    })->name('reschedule-requests.decline');

    Route::delete('/reschedule-requests/{rescheduleRequest}', function (Request $request, \App\Models\RescheduleRequest $rescheduleRequest) {
        $user = $request->session()->get('auth_user');
        if (! $user || ! in_array($user['role'], ['staff', 'admin'], true)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        $rescheduleRequest->delete();
        return response()->json(['success' => true, 'message' => 'Reschedule request deleted.']);
    })->name('reschedule-requests.destroy');

    Route::get('/reservations/refresh', function (Request $request) use ($computeReservationCheckoutAt, $formatLocalDate) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $reservations = Reservation::query()
            ->with(['reservationAmenities.amenity.benefits', 'reservationGuests.customer', 'rescheduleRequests'])
            ->where('reservation_type', 'online')
            ->where('payment_status', '!=', 'Unpaid')
            ->where(function ($query) {
                $query->whereNull('check_in')
                    ->orWhere('check_in', '');
            })
            ->where(function ($query) {
                $query->where('status', 'Pending')
                    ->orWhere('status', 'Confirmed');
            })
            ->orderBy('created_at', 'desc')
            ->get();

        $reservationData = $reservations->mapWithKeys(function ($reservation) use ($computeReservationCheckoutAt, $formatLocalDate) {
            $timeSlots = $reservation->reservationAmenities
                ->pluck('pricing_type')
                ->map(function ($pricingType) {
                    $baseSlot = str_replace([' Aircon', 'Aircon'], '', $pricingType);
                    if (str_contains($baseSlot, 'DayToNight')) return 'DayToNight';
                    if (str_contains($baseSlot, 'NightToDay')) return 'NightToDay';
                    if (str_contains($baseSlot, 'Daytime')) return 'Daytime';
                    if (str_contains($baseSlot, 'Nighttime')) return 'Nighttime';
                    return $baseSlot;
                })
                ->unique()
                ->values()
                ->sort()
                ->toArray();

            $checkoutAt = $computeReservationCheckoutAt($reservation);

            return [$reservation->id => [
                'id' => $reservation->id,
                'formatted_id' => $reservation->formatted_id,
                'booker_name' => $reservation->booker_name,
                'phone' => $reservation->phone,
                'email' => $reservation->email,
                'reservation_date' => $formatLocalDate($reservation, 'reservation_date'),
                'end_date' => $formatLocalDate($reservation, 'end_date'),
                'start_slot' => $reservation->start_slot ?? 'Daytime',
                'end_slot' => $reservation->end_slot ?? 'Daytime',
                'total_days' => $reservation->total_days ?? 1,
                'check_in' => $reservation->check_in,
                'checkout_at' => $checkoutAt?->toIso8601String(),
                'number_of_guests' => $reservation->number_of_guests,
                'status' => $reservation->status,
                'reservation_type' => $reservation->reservation_type,
                'total_amount' => $reservation->total_amount,
                'amount_paid' => $reservation->amount_paid,
                'remaining_balance' => $reservation->remaining_balance,
                'payment_status' => $reservation->payment_status,
                'time_slots' => $timeSlots,
                'reservation_amenities' => $reservation->reservationAmenities->map(function ($reservationAmenity) use ($formatLocalDate) {
                    return [
                        'id' => $reservationAmenity->id,
                        'amenity_id' => $reservationAmenity->amenity_id,
                        'pricing_type' => $reservationAmenity->pricing_type,
                        'price_at_booking' => $reservationAmenity->price_at_booking,
                        'quantity' => $reservationAmenity->quantity,
                        'remarks' => $reservationAmenity->remarks,
                        'start_date' => $formatLocalDate($reservationAmenity, 'start_date'),
                        'end_date' => $formatLocalDate($reservationAmenity, 'end_date'),
                        'start_slot' => $reservationAmenity->start_slot,
                        'end_slot' => $reservationAmenity->end_slot,
                        'day_slots_count' => $reservationAmenity->day_slots_count,
                        'night_slots_count' => $reservationAmenity->night_slots_count,
                        'amenity' => [
                            'id' => $reservationAmenity->amenity?->id,
                            'amenities_name' => $reservationAmenity->amenity?->amenities_name,
                            'daytime_price' => (float) ($reservationAmenity->amenity?->daytime_price ?? 0),
                            'nighttime_price' => (float) ($reservationAmenity->amenity?->nighttime_price ?? 0),
                            'is_aircon' => (bool) ($reservationAmenity->amenity?->benefits?->is_aircon ?? false),
                            'free_entrance' => (bool) ($reservationAmenity->amenity?->benefits?->free_entrance ?? false),
                            'free_pool' => (bool) ($reservationAmenity->amenity?->benefits?->free_pool ?? false),
                        ],
                    ];
                })->values(),
                'reservation_guests' => $reservation->reservationGuests->map(function ($guestEntry) {
                    $customer = $guestEntry->customer;
                    return [
                        'id' => $guestEntry->id,
                        'customer_id' => $customer?->id,
                        'amenity_id' => $guestEntry->amenity_id,
                        'is_primary_guest' => $guestEntry->is_primary_guest,
                        'checked_out_at' => $guestEntry->checked_out_at,
                        'customer' => $customer ? [
                            'id' => $customer->id,
                            'first_name' => $customer->first_name,
                            'middle_name' => $customer->middle_name,
                            'last_name' => $customer->last_name,
                            'age' => $customer->age,
                            'gender' => $customer->gender,
                            'is_foreigner' => $customer->is_foreigner,
                            'phone' => $customer->phone,
                            'email' => $customer->email,
                        ] : null,
                    ];
                })->values(),
                'allow_sms' => (bool) ($reservation->allow_sms ?? true),
                'allow_email' => (bool) ($reservation->allow_email ?? true),
                'active_reschedule_request' => (function () use ($reservation) {
                    // Check for unconfirmed submitted request first (reschedule or refund awaiting staff action)
                    $submitted = $reservation->rescheduleRequests
                        ->where('status', 'submitted')
                        ->sortByDesc('created_at')
                        ->first();

                    if ($submitted) {
                        $isRefund = $submitted->isRefund();
                        return [
                            'id' => $submitted->id,
                            'token' => $submitted->token,
                            'url' => url('/reservation/reschedule/' . $submitted->token),
                            'status' => 'submitted',
                            'is_submitted' => true,
                            'request_type' => $isRefund ? 'refund' : 'reschedule',
                            'type_label' => $isRefund ? '50% Refund Request' : 'Reschedule Request',
                            'refund_amount' => $submitted->refund_amount,
                            'ewallet_provider' => $submitted->ewallet_provider,
                            'ewallet_account_number' => $submitted->ewallet_account_number,
                            'ewallet_account_name' => $submitted->ewallet_account_name,
                            'requested_date' => $submitted->requested_date ? $submitted->requested_date->format('Y-m-d') : null,
                            'requested_date_formatted' => $submitted->requested_date ? $submitted->requested_date->format('M d, Y') : null,
                            'created_at' => $submitted->created_at ? $submitted->created_at->toIso8601String() : null,
                            'created_at_formatted' => $submitted->created_at ? $submitted->created_at->format('M d, Y g:i A') : null,
                            'created_human' => $submitted->created_at ? $submitted->created_at->diffForHumans() : null,
                        ];
                    }

                    // Otherwise check for active pending link awaiting guest action
                    $active = $reservation->rescheduleRequests
                        ->where('status', 'pending')
                        ->filter(fn ($r) => (! $r->expires_at || $r->expires_at->isFuture()) && ! $r->used_at)
                        ->sortByDesc('created_at')
                        ->first();

                    if (! $active) return null;

                    return [
                        'id' => $active->id,
                        'token' => $active->token,
                        'url' => url('/reservation/reschedule/' . $active->token),
                        'status' => 'pending',
                        'is_submitted' => false,
                        'request_type' => 'pending_link',
                        'type_label' => 'Pending Link',
                        'created_at' => $active->created_at ? $active->created_at->toIso8601String() : null,
                        'expires_at' => $active->expires_at ? $active->expires_at->toIso8601String() : null,
                        'expires_at_formatted' => $active->expires_at ? $active->expires_at->format('M d, Y g:i A') : null,
                        'expires_human' => $active->expires_at ? $active->expires_at->diffForHumans() : null,
                    ];
                })(),
            ]];
        })->toArray();

        return response()->json([
            'reservations' => $reservationData,
        ]);
    })->name('reservations.refresh');

    Route::post('/reservation-guests/{reservationGuest}/check-out', function (Request $request, ReservationGuest $reservationGuest) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $reservationGuest->update([
            'checked_out_at' => now(),
        ]);

        // Check if all guests in the reservation are now checked out
        $reservation = $reservationGuest->reservation;
        $allGuestsCheckedOut = false;

        if ($reservation) {
            $allGuestsCheckedOut = ReservationGuest::where('reservation_id', $reservation->id)
                ->whereNotNull('checked_out_at')
                ->count() === $reservation->reservationGuests->count();

            if ($allGuestsCheckedOut) {
                $reservation->update([
                    'check_out' => now()->toDateTimeString(),
                    'status' => 'Checked Out',
                ]);
            }
        }

        // Send receipt email if customer has email
        $customer = $reservationGuest->customer;
        \Log::info('Checkout attempt', [
            'reservation_guest_id' => $reservationGuest->id,
            'has_customer' => $customer ? true : false,
            'customer_email' => $customer?->email,
            'reservation_id' => $reservation?->id,
        ]);

        if ($customer && $customer->email) {
            try {
                $checkInDateTime = $reservation && $reservation->check_in
                    ? ($reservation->check_in instanceof \DateTimeInterface ? $reservation->check_in->format('F j, Y g:i A') : \Carbon\Carbon::parse($reservation->check_in)->format('F j, Y g:i A'))
                    : ($reservation && $reservation->reservation_date ? \Carbon\Carbon::parse($reservation->reservation_date)->format('F j, Y') : now()->format('F j, Y g:i A'));

                $checkOutDateTime = now()->format('F j, Y g:i A');

                // Calculate total cost from amenities
                $totalCost = 0;
                $amenities = [];

                if ($reservation) {
                    $reservation->load(['reservationAmenities.amenity', 'entranceFee', 'reservationCharges']);
                    foreach ($reservation->reservationAmenities as $reservationAmenity) {
                        $qty = max(1, (int) ($reservationAmenity->quantity ?? 1));
                        $price = (float) ($reservationAmenity->price_at_booking ?? 0);
                        $amenityCost = $price * $qty;
                        $totalCost += $amenityCost;
                        $amenities[] = [
                            'name' => $reservationAmenity->amenity?->amenities_name ?? 'Amenity',
                            'price' => $amenityCost,
                        ];
                    }
                    $resTotal = (float) ($reservation->total_amount ?: $reservation->amount_paid ?: 0);
                    if ($resTotal > 0) {
                        $totalCost = $resTotal;
                    }
                }

                if (!$reservation || $reservation->canReceiveEmail()) {
                    \Log::info('Sending checkout receipt', [
                        'customer_email' => $customer->email,
                        'total_cost' => $totalCost,
                    ]);

                    Mail::to($customer->email)->send(
                        new \App\Mail\CheckoutReceiptMail(
                            $customer,
                            $reservation,
                            $amenities,
                            $checkInDateTime,
                            $checkOutDateTime,
                            $totalCost
                        )
                    );

                    \Log::info('Checkout receipt sent successfully', [
                        'customer_email' => $customer->email,
                    ]);
                } else {
                    \Log::info("Skipping checkout receipt email for reservation #{$reservation->id}: guest opted out of email notifications (privacy preference).");
                }
            } catch (\Throwable $e) {
                \Log::error('Failed to send checkout receipt email: ' . $e->getMessage(), [
                    'customer_id' => $customer->id,
                    'reservation_guest_id' => $reservationGuest->id,
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        } else {
            \Log::info('No email sent - customer has no email', [
                'reservation_guest_id' => $reservationGuest->id,
            ]);
        }

        $staffName = $user['name'] ?? 'Staff User';
        $guestCustomer = $reservationGuest->customer;
        $guestName = trim(($guestCustomer?->first_name ?? '') . ' ' . ($guestCustomer?->last_name ?? '')) ?: 'Guest';
        $resInfo = $reservation ? " (Reservation #{$reservation->id} - {$reservation->booker_name})" : '';
        ActivityLog::log(
            activityType: 'check_out',
            title: 'Guest Checked Out',
            description: "{$guestName} checked out{$resInfo} with {$staffName}",
            reservationId: $reservation?->id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: isset($user['id']) && is_numeric($user['id']) ? (int) $user['id'] : null,
            metadata: [
                'reservation_guest_id' => $reservationGuest->id,
                'guest_name' => $guestName,
                'all_guests_checked_out' => $allGuestsCheckedOut,
                'staff_name' => $staffName,
            ]
        );

        return response()->json([
            'success' => true,
            'checked_out_at' => $reservationGuest->checked_out_at,
        ]);
    })->name('reservation-guests.checkout');

    Route::post('/reservation-guests/{reservationGuest}/undo-checkout', function (ReservationGuest $reservationGuest) {
        $reservationGuest->update(['checked_out_at' => null]);
        
        $reservation = $reservationGuest->reservation;
        if ($reservation && strtolower(str_replace(' ', '_', $reservation->status ?? '')) === 'checked_out') {
            // Revert reservation status to Checked In if it was automatically checked out
            $reservation->update([
                'check_out' => null,
                'status' => 'Checked In',
            ]);
        }
        
        return response()->json([
            'success' => true,
        ]);
    })->name('reservation-guests.undo-checkout');

    Route::post('/reservations/{reservation}/bulk-companions/check-out', function (Request $request, Reservation $reservation) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $data = $request->validate([
            'count' => ['required', 'integer', 'min:1', 'max:500'],
            // Optional group scoping (gender · age group · nationality) so a
            // bulk group row only ever checks out ITS OWN members.
            'gender' => ['nullable', 'in:Male,Female'],
            'age_group' => ['nullable', 'in:0-12,13-17,18-59,60+'],
            'is_foreigner' => ['nullable', 'boolean'],
            'pool_access_type' => ['nullable', 'in:with_pool,without_pool,any'],
        ]);

        // Bulk companions are detected by their generated name (they carry no
        // contact details, so each gets its own customer row named "Companion").
        $isBulkName = function ($name): bool {
            $name = strtolower(trim((string) $name));
            return str_starts_with($name, 'bulk') || str_contains($name, 'companion');
        };

        // Bulk age group from the stored representative midpoint age.
        $ageGroupOf = function ($age): string {
            $age = (int) ($age ?? 99);
            return $age <= 12 ? '0-12' : ($age <= 17 ? '13-17' : ($age <= 59 ? '18-59' : '60+'));
        };

        // Active bulk companions (still inside), oldest first so the earliest
        // check-ins leave first. The primary guest is never part of a bulk
        // group, even if their name happens to contain "companion". When a
        // group (gender/age group/nationality/pool_access_type) is supplied,
        // only members of that exact group are considered.
        $poolType = $data['pool_access_type'] ?? 'any';
        $activeBulk = $reservation->reservationGuests()
            ->whereNull('checked_out_at')
            ->where('is_primary_guest', false)
            ->get()
            ->filter(fn ($rg) => $rg->customer && $isBulkName($rg->customer->first_name))
            ->filter(function ($rg) use ($data, $ageGroupOf, $poolType) {
                $c = $rg->customer;
                if (! $c) return false;
                if ($data['gender'] && $c->gender !== $data['gender']) return false;
                if ($data['age_group'] && $ageGroupOf($c->age) !== $data['age_group']) return false;
                if ($data['is_foreigner'] !== null && (bool) $c->is_foreigner !== (bool) $data['is_foreigner']) return false;
                if ($poolType === 'with_pool' && ! (bool) $rg->has_pool_access) return false;
                if ($poolType === 'without_pool' && (bool) $rg->has_pool_access) return false;
                return true;
            })
            ->sortBy('id')
            ->values();

        $requested = (int) $data['count'];
        $toCheckOut = $activeBulk->take(max(1, min($requested, $activeBulk->count())));

        if ($toCheckOut->isEmpty()) {
            return response()->json([
                'success' => true,
                'checked_out' => 0,
                'requested' => $requested,
                'remaining' => 0,
                'message' => 'All bulk companions are already checked out.',
            ]);
        }

        $now = now();
        $checkedOut = 0;
        foreach ($toCheckOut as $rg) {
            $rg->update(['checked_out_at' => $now]);
            $checkedOut++;
        }

        // If every guest in the reservation is now out, close the reservation
        // (mirrors the single-guest checkout route).
        $totalGuests = $reservation->reservationGuests()->count();
        $outGuests = ReservationGuest::where('reservation_id', $reservation->id)
            ->whereNotNull('checked_out_at')
            ->count();
        if ($totalGuests > 0 && $outGuests >= $totalGuests) {
            $reservation->update([
                'check_out' => now()->toDateTimeString(),
                'status' => 'Checked Out',
            ]);
        }

        $staffName = $user['name'] ?? 'Staff User';
        ActivityLog::log(
            activityType: 'check_out',
            title: 'Bulk Companions Checked Out',
            description: "{$checkedOut} companion(s) checked out of Reservation #{$reservation->id} ({$reservation->booker_name}) with {$staffName}",
            reservationId: $reservation->id,
            actorName: $staffName,
            actorRole: $user['role'] ?? 'staff',
            staffId: isset($user['id']) && is_numeric($user['id']) ? (int) $user['id'] : null,
            metadata: [
                'checked_out_count' => $checkedOut,
                'staff_name' => $staffName,
            ]
        );

        return response()->json([
            'success' => true,
            'checked_out' => $checkedOut,
            'requested' => $requested,
            'remaining' => $activeBulk->count() - $checkedOut,
            'message' => "$checkedOut bulk companion(s) checked out successfully.",
        ]);
    })->name('reservations.bulk-companions.checkout');

    Route::get('/settings', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return redirect()->route('login');
        }
        return view('staff.staff_settings');
    })->name('settings');

    Route::post('/settings/update', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:staff_accounts,email,' . $user['id']],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $otp = random_int(100000, 999999);

        try {
            Mail::to($data['email'])->send(new \App\Mail\StaffSettingsOtpMail($otp, $data['name']));

            // Only store pending change after mail was sent successfully
            $request->session()->put('staff_profile_change', [
                'id' => $user['id'],
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'] ?? null,
                'otp' => $otp,
            ]);

        } catch (\Throwable $e) {
            \Log::error('OTP email failed: ' . $e->getMessage(), ['exception' => $e]);
            // Ensure we do not leave a pending change in session when send fails
            $request->session()->forget('staff_profile_change');
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unable to send OTP email right now.'], 500);
            }
            $request->session()->flash('error', 'Unable to send OTP email right now.');
            return redirect()->route('staff.settings');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'A verification code has been sent to your email.',
                'email' => $data['email'],
                'name' => $data['name'],
            ]);
        }

        return redirect()->route('staff.settings')->with('success', 'A verification code has been sent to your email.');
    })->name('settings.update');

    Route::post('/settings/verify', function (Request $request) {
        $user = $request->session()->get('auth_user');
        if (! $user || $user['role'] !== 'staff') {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Session expired. Please log in again.'], 401);
            }
            return redirect()->route('login');
        }

        $pending = $request->session()->get('staff_profile_change');
        $code = $request->validate(['code' => ['required', 'digits:6']])['code'];

        if (! $pending || (string) $pending['otp'] !== (string) $code) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'The verification code is invalid.'], 422);
            }
            return redirect()->route('staff.settings')->with('error', 'The verification code is invalid.');
        }

        $staffAccount = StaffAccount::findOrFail($pending['id']);
        $update = [
            'name' => $pending['name'],
            'email' => $pending['email'],
        ];

        if (! empty($pending['password'])) {
            $update['password'] = Hash::make($pending['password']);
        }

        $staffAccount->update($update);

        $request->session()->forget('staff_profile_change');
        $request->session()->put('auth_user', [
            'id' => $staffAccount->id,
            'name' => $staffAccount->name,
            'email' => $staffAccount->email,
            'role' => 'staff',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Your account details were updated successfully.',
                'user' => [
                    'name' => $staffAccount->name,
                    'email' => $staffAccount->email,
                ],
            ]);
        }

        return redirect()->route('staff.settings')->with('success', 'Your account details were updated successfully.');
    })->name('settings.verify');
});

// Fallback route to serve files under /storage/* if the public/storage symlink is missing or unresolved
Route::get('/storage/{path}', function (string $path) {
    $storagePath = storage_path('app/public/' . $path);
    if (file_exists($storagePath) && is_file($storagePath)) {
        return response()->file($storagePath);
    }
    abort(404);
})->where('path', '.*');

