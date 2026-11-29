<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Guest Reviews — Hinaguan Nature Park</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('storage/design_images/main_logo.jpeg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=montserrat:400,500,600,700|playfair-display:400,500,600,700|poppins:300,400,500,600,700" rel="stylesheet">
    @vite([
        'resources/css/app.css',
        'resources/css/feedback.css',
        'resources/css/chatbot.css',
        'resources/js/feedback.js',
        'resources/js/guest_chatbot.js',
    ])
</head>
<body class="antialiased fb-page">

    <div class="fb-site-header" id="fbSiteHeader">
        <header class="fb-header">
            <div class="fb-header__inner">
                <a href="{{ route('home') }}" class="fb-nav__back">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
                    <span>Back to Home</span>
                </a>
            </div>
        </header>
    </div>

    <main class="fb-main">
        <div class="fb-container">
            @php
                $totalFeedbacks = $feedbacks->count();
                $avgRating = $totalFeedbacks > 0 ? number_format($feedbacks->avg('stars'), 1) : '5.0';
                $count5 = $feedbacks->where('stars', 5)->count();
                $count4 = $feedbacks->where('stars', 4)->count();
                $count3 = $feedbacks->where('stars', 3)->count();
                $count2 = $feedbacks->where('stars', 2)->count();
                $count1 = $feedbacks->where('stars', 1)->count();
                $countMedia = $feedbacks->filter(fn($f) => $f->images && $f->images->count() > 0)->count();
                $countComments = $feedbacks->filter(fn($f) => !empty(trim($f->description)))->count();
            @endphp

            <header class="fb-hero !mb-4 md:!mb-8">
                <span class="fb-hero__label">Guest Reviews</span>
                <h1 class="fb-hero__title !text-2xl md:!text-4xl !mb-2">Stories From Our Guests</h1>
                <p class="fb-hero__desc !text-xs md:!text-sm">Every visit leaves a mark. Read honest, verified experiences from guests who explored Hinaguan Nature Park. Reviews are exclusively invited from verified guests following checkout.</p>

                @if (session('success'))
                    <div class="fb-alert fb-alert--success" role="status">{{ session('success') }}</div>
                @endif
            </header>

            {{-- Shopee-style Rating Summary & Filter Box --}}
            <section class="shopee-rating-card !flex !flex-col md:!flex-row !gap-3 md:!gap-8 !rounded-xl !border !border-slate-200 !bg-white !p-3.5 md:!p-6 !mb-4 md:!mb-8 !shadow-xs" aria-label="Review summary and filters">
                <div class="shopee-rating-card__left !w-full md:!w-56 !min-w-0 !flex !flex-row md:!flex-col !items-center !justify-between md:!justify-center !border-r-0 md:!border-r !border-b md:!border-b-0 !border-slate-100 !pb-3 md:!pb-0 md:!pr-6 !px-0 !gap-2">
                    <div class="flex items-center gap-2.5 md:flex-col md:gap-1">
                        <div class="shopee-rating-card__score-wrap !items-baseline">
                            <span class="shopee-rating-card__score !text-3xl md:!text-5xl" id="fbSummaryAvg">{{ $avgRating }}</span>
                            <span class="shopee-rating-card__score-sub !text-xs">out of 5</span>
                        </div>
                        <div class="shopee-rating-card__stars !m-0" aria-hidden="true">
                            @for ($s = 1; $s <= 5; $s++)
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="!h-4 !w-4 md:!h-5 md:!w-5 {{ $totalFeedbacks && $s <= ceil($feedbacks->avg('stars')) ? 'is-filled' : '' }}"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                            @endfor
                        </div>
                    </div>
                    <span class="shopee-rating-card__total-text !text-xs !text-slate-500 !whitespace-nowrap">
                        <span id="fbSummaryCount">{{ $totalFeedbacks }}</span> Total Review{{ $totalFeedbacks === 1 ? '' : 's' }}
                    </span>
                </div>

                <div class="shopee-rating-card__right !w-full !min-w-0 !gap-2.5">
                    <div class="shopee-filter-pills !flex !flex-nowrap md:!flex-wrap !overflow-x-auto md:!overflow-visible !gap-1.5 !pb-1 md:!pb-0 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" role="tablist" aria-label="Filter reviews">
                        <button type="button" class="shopee-pill is-active !shrink-0 !whitespace-nowrap !rounded-md !px-3 !py-1.5 !text-xs" data-shopee-filter="all">All (<span class="shopee-pill__count" id="countPillAll">{{ $totalFeedbacks }}</span>)</button>
                        <button type="button" class="shopee-pill !shrink-0 !whitespace-nowrap !rounded-md !px-3 !py-1.5 !text-xs" data-shopee-filter="5">5 Star (<span class="shopee-pill__count" id="countPill5">{{ $count5 }}</span>)</button>
                        <button type="button" class="shopee-pill !shrink-0 !whitespace-nowrap !rounded-md !px-3 !py-1.5 !text-xs" data-shopee-filter="4">4 Star (<span class="shopee-pill__count" id="countPill4">{{ $count4 }}</span>)</button>
                        <button type="button" class="shopee-pill !shrink-0 !whitespace-nowrap !rounded-md !px-3 !py-1.5 !text-xs" data-shopee-filter="3">3 Star (<span class="shopee-pill__count" id="countPill3">{{ $count3 }}</span>)</button>
                        <button type="button" class="shopee-pill !shrink-0 !whitespace-nowrap !rounded-md !px-3 !py-1.5 !text-xs" data-shopee-filter="2">2 Star (<span class="shopee-pill__count" id="countPill2">{{ $count2 }}</span>)</button>
                        <button type="button" class="shopee-pill !shrink-0 !whitespace-nowrap !rounded-md !px-3 !py-1.5 !text-xs" data-shopee-filter="1">1 Star (<span class="shopee-pill__count" id="countPill1">{{ $count1 }}</span>)</button>
                        <button type="button" class="shopee-pill !shrink-0 !whitespace-nowrap !rounded-md !px-3 !py-1.5 !text-xs" data-shopee-filter="media">With Media (<span class="shopee-pill__count" id="countPillMedia">{{ $countMedia }}</span>)</button>
                        <button type="button" class="shopee-pill !shrink-0 !whitespace-nowrap !rounded-md !px-3 !py-1.5 !text-xs" data-shopee-filter="comments">With Comments (<span class="shopee-pill__count" id="countPillComments">{{ $countComments }}</span>)</button>
                    </div>

                    <div class="shopee-rating-card__actions !flex !flex-row !items-center !gap-2">
                        <div class="shopee-search-wrap !flex-1 !min-w-0">
                            <svg class="shopee-search-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <input type="search" id="feedbackListSearch" placeholder="Search guest reviews..." class="shopee-search-input !h-9 !text-xs md:!text-sm" autocomplete="off">
                        </div>
                        <button type="button" class="fb-btn fb-btn--gold shopee-write-btn !w-auto !shrink-0 !whitespace-nowrap !h-9 !px-3 !text-xs" data-open-verified-info>
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="h-3.5 w-3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                            <span>Verified</span>
                        </button>
                    </div>
                </div>
            </section>

            <section class="!mx-auto !max-w-[72rem] !rounded-xl !border !border-slate-200 !bg-white !overflow-hidden" id="feedbackReviewList" aria-live="polite">
                @forelse ($feedbacks as $feedback)
                    @php
                        $imagesCount = $feedback->images ? $feedback->images->count() : 0;
                        $hasComment = !empty(trim($feedback->description));
                        $reviewerName = $feedback->full_name ?: 'Anonymous Guest';
                    @endphp
                    <article
                        class="fb-review-card !flex !flex-row !items-start !gap-3.5 !rounded-none !border-x-0 !border-t-0 !border-b !border-slate-200 last:!border-b-0 !bg-white !p-4 sm:!p-6 !shadow-none !m-0 hover:!bg-slate-50/50 transition-colors cursor-pointer"
                        data-guest-name="{{ strtolower($reviewerName) }}"
                        data-stars="{{ $feedback->stars }}"
                        data-has-media="{{ $imagesCount > 0 ? '1' : '0' }}"
                        data-has-comment="{{ $hasComment ? '1' : '0' }}"
                        tabindex="0"
                        role="button"
                        aria-label="View full review by {{ $reviewerName }}"
                    >
                        <script type="application/json" class="fb-card-data">
                            {!! json_encode([
                                'fullName' => $reviewerName,
                                'rawName' => $feedback->full_name,
                                'initials' => $feedback->initials,
                                'date' => $feedback->created_at->format('M j, Y'),
                                'stars' => $feedback->stars,
                                'description' => $feedback->description,
                                'replied' => $feedback->replied,
                                'images' => $feedback->images ? $feedback->images->map(fn($img) => [
                                    'id' => $img->id,
                                    'url' => $img->image_url,
                                ])->values() : [],
                            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
                        </script>

                        {{-- Left Column: Circular Avatar --}}
                        <span class="fb-review-card__avatar !h-9 !w-9 sm:!h-10 sm:!w-10 !shrink-0 !rounded-full !text-xs" aria-hidden="true">{{ $feedback->initials }}</span>

                        {{-- Right Column: Shopee-style Review Content --}}
                        <div class="min-w-0 flex-1">
                            <div class="text-xs sm:text-sm font-medium text-slate-800">{{ $reviewerName }}</div>

                            <div class="fb-review-card__stars !mt-1 !mb-0" aria-label="{{ $feedback->stars }} out of 5 stars">
                                @for ($s = 1; $s <= 5; $s++)
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" class="!h-3.5 !w-3.5 {{ $s <= $feedback->stars ? 'is-filled' : '' }}"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                                @endfor
                            </div>

                            <time class="mt-1 block text-[11px] sm:text-xs text-slate-400" datetime="{{ $feedback->created_at->toDateString() }}">
                                {{ $feedback->created_at->format('Y-m-d H:i') }} | Hinaguan Nature Park Experience
                            </time>

                            @if ($hasComment)
                                <p class="mt-2.5 mb-0 text-xs sm:text-sm leading-relaxed text-slate-700">{{ $feedback->description }}</p>
                            @endif

                            @if ($imagesCount > 0)
                                <div class="mt-3 flex flex-wrap gap-2" aria-label="Attached review photos">
                                    @foreach ($feedback->images->take(4) as $imgIdx => $img)
                                        <button type="button" class="fb-gallery-thumb relative !h-16 !w-16 sm:!h-[72px] sm:!w-[72px] !rounded !overflow-hidden !border !border-slate-200 !p-0" data-img-index="{{ $imgIdx }}" aria-label="View photo {{ $imgIdx + 1 }} by {{ $reviewerName }}">
                                            <img src="{{ $img->image_url }}" alt="Review photo {{ $imgIdx + 1 }} by {{ $reviewerName }}" class="h-full w-full object-cover" loading="lazy">
                                            @if ($imgIdx === 3 && $imagesCount > 4)
                                                <span class="absolute inset-0 flex items-center justify-center bg-black/50 text-xs font-bold text-white">+{{ $imagesCount - 4 }}</span>
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Shopee-style Seller/Management Response (1-line preview; full text in modal) --}}
                            @if ($feedback->replied)
                                <div class="mt-3 rounded bg-slate-100/90 px-3.5 py-2.5 text-xs" aria-label="Park Management Response">
                                    <div class="mb-1 font-medium text-slate-800">Park Management Response:</div>
                                    <p class="m-0 line-clamp-1 leading-relaxed text-slate-600">{{ $feedback->replied }}</p>
                                </div>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="fb-empty p-8 text-center text-sm text-slate-500" id="feedbackEmptyState">No reviews yet. Be the first to share your experience!</p>
                @endforelse
            </section>
            <p class="fb-empty hidden" id="feedbackNoFilterResults">No reviews match your filters.</p>
        </div>
    </main>

    <button type="button" class="fb-fab" data-open-verified-info aria-label="About verified guest reviews" title="About Verified Guest Reviews">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
    </button>

    {{-- Full Review Detail Modal for Guests --}}
    <div class="fb-modal" id="reviewDetailModal" aria-hidden="true" role="dialog" aria-labelledby="reviewDetailName">
        <div class="fb-modal__backdrop" data-close-review-detail></div>
        <div class="fb-modal__panel fb-modal__panel--detail" role="document">
            <button type="button" class="fb-modal__close" data-close-review-detail aria-label="Close">&times;</button>

            <div class="fb-detail-header">
                <span class="fb-review-card__avatar fb-detail-avatar" id="reviewDetailAvatar" aria-hidden="true"></span>
                <div class="fb-review-card__meta">
                    <h3 class="fb-review-card__name fb-detail-name" id="reviewDetailName"></h3>
                    <time class="fb-review-card__date" id="reviewDetailDate"></time>
                </div>
                <div class="fb-review-card__badge" id="reviewDetailBadge">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                    <span id="reviewDetailStarsBadge"></span>
                </div>
            </div>

            <div class="fb-review-card__stars fb-detail-stars" id="reviewDetailStars" aria-label="Rating"></div>

            <div class="fb-detail-body">
                <p class="fb-detail-text" id="reviewDetailDescription"></p>

                <div class="fb-detail-gallery hidden" id="reviewDetailGallerySection">
                    <div class="fb-detail-gallery__header">
                        <span class="fb-detail-gallery__title">Attached Photos</span>
                        <span class="fb-detail-gallery__count" id="reviewDetailGalleryCount"></span>
                    </div>
                    <div class="fb-detail-gallery__grid" id="reviewDetailGalleryGrid"></div>
                </div>

                {{-- Management Response in Modal --}}
                <div class="mt-4 hidden rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-xs" id="reviewDetailReplySection" aria-label="Park Management Response">
                    <div class="mb-1 font-semibold text-slate-800">Park Management Response</div>
                    <p class="m-0 whitespace-pre-line leading-relaxed text-slate-600" id="reviewDetailReplyText"></p>
                </div>
            </div>
        </div>
    </div>

    {{-- Verified Reviews Information Modal --}}
    <div class="fb-modal" id="verifiedInfoModal" aria-hidden="true" role="dialog" aria-labelledby="verifiedInfoTitle">
        <div class="fb-modal__backdrop" data-close-verified-info></div>
        <div class="fb-modal__panel" role="document" style="max-width:30rem; text-align:center; padding:2.25rem 2rem;">
            <button type="button" class="fb-modal__close" data-close-verified-info aria-label="Close">&times;</button>
            <div style="width:3.75rem; height:3.75rem; margin:0 auto 1.25rem; background:#e4efe2; border:1px solid #c3dac0; border-radius:50%; display:grid; place-items:center; color:#123322;">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-8 h-8">
                    <path fill-rule="evenodd" d="M12.516 2.17a.75.75 0 00-1.032 0 11.209 11.209 0 01-7.877 3.08.75.75 0 00-.722.515A12.74 12.74 0 002.25 9.75c0 5.942 4.064 10.933 9.563 12.348a.749.749 0 00.374 0c5.499-1.415 9.563-6.406 9.563-12.348 0-1.39-.223-2.73-.635-3.985a.75.75 0 00-.722-.516l-.143.001c-2.996 0-5.717-1.17-7.734-3.08zm3.094 8.016a.75.75 0 10-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 00-1.06 1.06l2.25 2.25a.75.75 0 001.14-.094l3.75-5.25z" clip-rule="evenodd" />
                </svg>
            </div>
            <h2 id="verifiedInfoTitle" class="fb-panel__title" style="margin-bottom:0.5rem; font-size:1.6rem;">Verified Reviews Only</h2>
            <p class="fb-panel__subtitle" style="font-size:0.9rem; color:#556254; line-height:1.6; margin-bottom:1.5rem;">
                To ensure authenticity and maintain real guest experiences, reviews can only be written by verified park visitors who have completed checkout.
            </p>
            <div style="background:#fdfbf7; border:1px dashed #d9ccb0; border-radius:10px; padding:1.15rem; margin-bottom:1.75rem; text-align:left; font-size:0.84rem; color:#4b5563; line-height:1.55;">
                <p style="margin:0 0 0.5rem; font-weight:700; color:#123322;">How it works:</p>
                <ol style="margin:0; padding-left:1.25rem;">
                    <li style="margin-bottom:0.35rem;">Visit and check out from Hinaguan Nature Park.</li>
                    <li style="margin-bottom:0.35rem;">Open your official checkout receipt in your email.</li>
                    <li>Click your private feedback invitation link (valid for 24 hours, 1 submission).</li>
                </ol>
            </div>
            <button type="button" class="fb-submit" data-close-verified-info style="margin-top:0;">Understood</button>
        </div>
    </div>

    {{-- Feedback Moderation Warning Modal --}}
    <div class="fb-modal fb-modal--warning" id="feedbackWarningModal" aria-hidden="true" role="alertdialog" aria-labelledby="feedbackWarningTitle" aria-describedby="feedbackWarningMessage">
        <div class="fb-modal__backdrop" data-close-feedback-warning></div>
        <div class="fb-modal__panel fb-warning-panel" role="document">
            <button type="button" class="fb-modal__close" data-close-feedback-warning aria-label="Close warning">&times;</button>
            <div class="fb-warning-icon" aria-hidden="true">!</div>
            <h2 id="feedbackWarningTitle" class="fb-panel__title">Feedback not sent</h2>
            <p id="feedbackWarningMessage" class="fb-panel__subtitle">Please revise your feedback and try again.</p>
            <button type="button" class="fb-submit fb-warning-panel__button" data-close-feedback-warning>Review Feedback</button>
        </div>
    </div>

    {{-- Photo Lightbox Modal --}}
    <div class="fb-lightbox" id="feedbackLightbox" aria-hidden="true" role="dialog" aria-label="Photo preview">
        <div class="fb-lightbox__backdrop" data-close-lightbox></div>
        
        {{-- Floating Top Header --}}
        <div class="fb-lightbox__header">
            <div class="fb-lightbox__guest-info">
                <span class="fb-lightbox__avatar" id="fbLightboxAvatar">G</span>
                <div>
                    <span class="fb-lightbox__guest-name" id="fbLightboxGuestName">Guest</span>
                    <span class="fb-lightbox__sub">Review Photo</span>
                </div>
            </div>
            
            <div class="fb-lightbox__actions">
                <span class="fb-lightbox__counter-badge" id="fbLightboxCounter">1 / 1</span>
                <button type="button" class="fb-lightbox__close-btn" data-close-lightbox aria-label="Close photo preview">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        {{-- Floating Previous Button --}}
        <button type="button" class="fb-lightbox__nav fb-lightbox__nav--prev" id="fbLightboxPrev" aria-label="Previous photo">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
        </button>

        {{-- Main Immersive Stage --}}
        <div class="fb-lightbox__stage">
            <img id="fbLightboxImage" src="" alt="Full size preview" class="fb-lightbox__img">
        </div>

        {{-- Floating Next Button --}}
        <button type="button" class="fb-lightbox__nav fb-lightbox__nav--next" id="fbLightboxNext" aria-label="Next photo">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
        </button>

        {{-- Bottom Filmstrip Thumbnails --}}
        <div class="fb-lightbox__filmstrip" id="fbLightboxFilmstrip"></div>
    </div>

    <x-guest_chatbot />
</body>
</html>
