@extends('layouts.app')

@section('title', 'Plan Amman with JST')
@section('page', 'home')

@section('content')
    <div class="public-site jst-landing">
        @include('components.public-header')

        <main>
            {{-- Hero: the first JST pilot is Amman, not a generic Jordan-wide destination page. --}}
            <section class="cinematic-hero" id="discover" aria-labelledby="landing-title">
                <figure class="cinematic-hero__scene">
                    {{-- Unsplash photo: Rainbow Street, Amman — Dilip Poddar. --}}
                    <img class="cinematic-hero__image"
                        src="https://images.unsplash.com/photo-1715582530848-e2d17d94cd47?auto=format&amp;fit=crop&amp;fm=jpg&amp;q=86&amp;w=2400"
                        alt="A street in Rainbow Street, Amman, beneath a canopy of colorful lanterns" fetchpriority="high"
                        decoding="async">
                    <span class="cinematic-hero__shade" aria-hidden="true"></span>
                    <figcaption class="cinematic-hero__location">
                        <span class="cinematic-hero__location-mark" aria-hidden="true"></span>
                        <span>Amman Governorate</span>
                        <span class="cinematic-hero__location-divider" aria-hidden="true"></span>
                        <span>Jordan</span>
                    </figcaption>
                </figure>

                <div class="cinematic-hero__content">
                    <p class="landing-kicker">
                        <span>JST</span>
                        <span class="landing-kicker__rule" aria-hidden="true"></span>
                        <span>Pilot · Amman Governorate</span>
                    </p>
                    <h1 id="landing-title">Plan Amman<br><em>with clarity.</em></h1>
                    <p class="cinematic-hero__intro">
                        JST turns verified local knowledge into a trip you can edit. Every suggestion shows where it came
                        from and when it was last checked.
                    </p>
                    <div class="hero-actions">
                        <a class="landing-action landing-action--gold" href="{{ route('register') }}">
                            <span>Start planning</span>
                            <i data-lucide="arrow-up-right" aria-hidden="true"></i>
                        </a>
                        <a class="landing-action landing-action--text" href="#how-it-works">
                            <span>See how it works</span>
                            <i data-lucide="arrow-down-right" aria-hidden="true"></i>
                        </a>
                    </div>
                    <p class="hero-disclaimer">Planning only. JST does not take bookings or payments.</p>
                </div>

                <div class="cinematic-hero__index" aria-hidden="true">
                    <span>01</span><span></span><span>THE AMMAN PILOT</span>
                </div>
                <a class="hero-scroll-cue" href="#trip-preview" aria-label="Scroll to trip preview">
                    <span>Scroll to explore</span>
                    <i data-lucide="arrow-down" aria-hidden="true"></i>
                </a>
            </section>

            {{-- A clearly marked illustrative preview; it is not live itinerary data. --}}
            <section class="trip-preview-section" id="trip-preview" aria-labelledby="trip-preview-title">
                <div class="section-shell trip-preview-layout">
                    <div class="trip-preview-copy reveal-on-scroll">
                        <p class="section-kicker"><span class="section-kicker__dot"></span> A more personal way to plan</p>
                        <h2 id="trip-preview-title">A day that stays <em>yours.</em></h2>
                        <p class="section-lead">
                            Start with what interests you. JST brings together destinations, activities and local knowledge,
                            then gives you a draft you can shape.
                        </p>
                        <a class="text-link text-link--dark" href="{{ route('register') }}">
                            <span>Build your own plan</span>
                            <i data-lucide="arrow-up-right" aria-hidden="true"></i>
                        </a>
                        <p class="preview-disclaimer">The itinerary beside this text is an illustrative interface preview,
                            not a live recommendation.</p>
                    </div>

                    <aside class="itinerary-preview reveal-on-scroll" aria-label="Illustrative Amman trip plan">
                        <div class="itinerary-preview__topline">
                            <span class="preview-overline"><span class="preview-status-dot"></span> ILLUSTRATIVE
                                PREVIEW</span>
                            <span class="preview-index">JST / 001</span>
                        </div>
                        <div class="itinerary-preview__heading">
                            <div>
                                <p class="itinerary-preview__day">Saturday · Amman</p>
                                <h3>Relaxed day for two</h3>
                            </div>
                            <span class="draft-label">Draft</span>
                        </div>

                        <ol class="itinerary-list">
                            <li class="itinerary-stop">
                                <time datetime="09:30">09:30</time>
                                <span class="itinerary-stop__rail" aria-hidden="true"></span>
                                <div class="itinerary-stop__content">
                                    <strong>Amman Citadel</strong>
                                    <span class="tier-label tier-label--official"><i></i> Official</span>
                                </div>
                                <i class="itinerary-stop__icon" data-lucide="landmark" aria-hidden="true"></i>
                            </li>
                            <li class="itinerary-stop">
                                <time datetime="12:00">12:00</time>
                                <span class="itinerary-stop__rail" aria-hidden="true"></span>
                                <div class="itinerary-stop__content">
                                    <strong>Lunch in Al-Balad</strong>
                                    <span class="tier-label tier-label--curated"><i></i> Curated</span>
                                </div>
                                <i class="itinerary-stop__icon" data-lucide="utensils" aria-hidden="true"></i>
                            </li>
                            <li class="itinerary-stop">
                                <time datetime="16:00">16:00</time>
                                <span class="itinerary-stop__rail" aria-hidden="true"></span>
                                <div class="itinerary-stop__content">
                                    <strong>Rainbow Street</strong>
                                    <span class="tier-label tier-label--community"><i></i> Community</span>
                                </div>
                                <i class="itinerary-stop__icon" data-lucide="coffee" aria-hidden="true"></i>
                            </li>
                        </ol>

                        <div class="itinerary-preview__note">
                            <i data-lucide="info" aria-hidden="true"></i>
                            <p>Sample layout. Check current details and opening hours before you go.</p>
                        </div>
                        <div class="itinerary-preview__footer">
                            <span><i data-lucide="route" aria-hidden="true"></i> Your plan, your pace</span>
                            <a href="{{ route('register') }}">Make it yours <i data-lucide="arrow-up-right"
                                    aria-hidden="true"></i></a>
                        </div>
                    </aside>
                </div>
            </section>

            <section class="how-section" id="how-it-works" aria-labelledby="how-title">
                <div class="section-shell">
                    <header class="section-heading section-heading--split reveal-on-scroll">
                        <div>
                            <p class="section-kicker"><span class="section-kicker__dot"></span> How it works</p>
                            <h2 id="how-title">From a question to<br>a plan you <em>own.</em></h2>
                        </div>
                        <p class="section-heading__aside">
                            Discover places, understand your options and build an itinerary that remains yours to review and
                            change.
                        </p>
                    </header>

                    <ol class="process-list">
                        <li class="process-step reveal-on-scroll">
                            <span class="process-step__number">01</span>
                            <div class="process-step__main">
                                <h3>Discover</h3>
                                <p>Browse destinations and activities in Amman.</p>
                            </div>
                            <i data-lucide="compass" aria-hidden="true"></i>
                        </li>
                        <li class="process-step reveal-on-scroll">
                            <span class="process-step__number">02</span>
                            <div class="process-step__main">
                                <h3>Get recommendations</h3>
                                <p>Explore suggestions grounded in curated records, with their sources shown.</p>
                            </div>
                            <i data-lucide="search-check" aria-hidden="true"></i>
                        </li>
                        <li class="process-step reveal-on-scroll">
                            <span class="process-step__number">03</span>
                            <div class="process-step__main">
                                <h3>Review a draft</h3>
                                <p>Generate a day-by-day trip. It stays a draft until you accept it.</p>
                            </div>
                            <i data-lucide="list-checks" aria-hidden="true"></i>
                        </li>
                        <li class="process-step reveal-on-scroll">
                            <span class="process-step__number">04</span>
                            <div class="process-step__main">
                                <h3>Edit and add</h3>
                                <p>Swap stops, add events and services, and reorder your days.</p>
                            </div>
                            <i data-lucide="sliders-horizontal" aria-hidden="true"></i>
                        </li>
                        <li class="process-step reveal-on-scroll">
                            <span class="process-step__number">05</span>
                            <div class="process-step__main">
                                <h3>Save the plan</h3>
                                <p>Keep your itinerary in your account and return to it whenever you need.</p>
                            </div>
                            <i data-lucide="bookmark-check" aria-hidden="true"></i>
                        </li>
                    </ol>
                </div>
            </section>

            <section class="trust-section" id="trust-layers" aria-labelledby="trust-title">
                <div class="section-shell trust-layout">
                    <div class="trust-intro reveal-on-scroll">
                        <p class="section-kicker section-kicker--light"><span class="section-kicker__dot"></span> Three
                            layers of trust</p>
                        <h2 id="trust-title">Know what<br>you are <em>reading.</em></h2>
                        <p>Every record on JST belongs to a layer. The layer is shown with the content, so you can
                            understand where it comes from.</p>
                        <div class="strata-mark" aria-hidden="true"><span></span><span></span><span></span></div>
                    </div>

                    <div class="trust-tiers">
                        <article class="trust-tier reveal-on-scroll">
                            <div class="trust-tier__top">
                                <span class="trust-tier__number">01</span>
                                <span class="tier-label tier-label--official"><i></i> Official</span>
                            </div>
                            <h3>The foundation</h3>
                            <p>Facts from records verified by JST administrators, shown with their source and last-checked
                                date.</p>
                        </article>
                        <article class="trust-tier reveal-on-scroll">
                            <div class="trust-tier__top">
                                <span class="trust-tier__number">02</span>
                                <span class="tier-label tier-label--curated"><i></i> Curated</span>
                            </div>
                            <h3>Reviewed by editors</h3>
                            <p>Guides, routes and descriptions written or checked by the content team, built on the official
                                layer.</p>
                        </article>
                        <article class="trust-tier reveal-on-scroll">
                            <div class="trust-tier__top">
                                <span class="trust-tier__number">03</span>
                                <span class="tier-label tier-label--community"><i></i> Community</span>
                            </div>
                            <h3>Shared by travelers</h3>
                            <p>Experiences and tips from people who have been there, moderated and clearly labeled as
                                community content.</p>
                        </article>
                    </div>
                </div>
            </section>

            <section class="destinations-section" id="destinations" aria-labelledby="destinations-title">
                <div class="section-shell">
                    <header class="section-heading section-heading--split section-heading--destinations reveal-on-scroll">
                        <div>
                            <p class="section-kicker"><span class="section-kicker__dot"></span> Start in Amman</p>
                            <h2 id="destinations-title">Places to build<br>a day <em>around.</em></h2>
                        </div>
                        <div class="section-heading__action">
                            <p>Explore the capital through its landmarks, neighborhoods and everyday character.</p>
                            <a class="text-link text-link--dark" href="{{ route('register') }}">
                                <span>Discover with JST</span>
                                <i data-lucide="arrow-up-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    </header>

                    <div class="destination-editorial-grid">
                        <article class="destination-feature destination-feature--large reveal-on-scroll">
                            <a href="{{ route('register') }}" class="destination-feature__link"
                                aria-label="Explore Amman Citadel with JST">
                                <img src="https://images.pexels.com/photos/5751737/pexels-photo-5751737.jpeg?auto=compress&amp;cs=tinysrgb&amp;w=1500"
                                    alt="The historic Umayyad Palace at the Amman Citadel" loading="lazy"
                                    decoding="async">
                                <span class="destination-feature__veil" aria-hidden="true"></span>
                                <span class="destination-feature__meta"><span>01 / HERITAGE</span><i
                                        data-lucide="arrow-up-right" aria-hidden="true"></i></span>
                                <span class="destination-feature__caption"><small>JABAL AL-QAL'A</small><strong>Amman
                                        Citadel</strong></span>
                            </a>
                        </article>
                        <article class="destination-feature destination-feature--theatre reveal-on-scroll">
                            <a href="{{ route('register') }}" class="destination-feature__link"
                                aria-label="Explore the Roman Theatre with JST">
                                <img src="https://images.pexels.com/photos/11932400/pexels-photo-11932400.jpeg?auto=compress&amp;cs=tinysrgb&amp;w=1200"
                                    alt="The Roman Theatre in downtown Amman" loading="lazy" decoding="async">
                                <span class="destination-feature__veil" aria-hidden="true"></span>
                                <span class="destination-feature__meta"><span>02 / HERITAGE</span><i
                                        data-lucide="arrow-up-right" aria-hidden="true"></i></span>
                                <span class="destination-feature__caption"><small>AL-BALAD</small><strong>Roman
                                        Theatre</strong></span>
                            </a>
                        </article>
                        <article class="destination-feature destination-feature--rainbow reveal-on-scroll">
                            <a href="{{ route('register') }}" class="destination-feature__link"
                                aria-label="Explore Rainbow Street with JST">
                                <img src="https://images.unsplash.com/photo-1715582530848-e2d17d94cd47?auto=format&amp;fit=crop&amp;fm=jpg&amp;q=84&amp;w=1200"
                                    alt="Colorful lanterns above Rainbow Street in Jabal Amman" loading="lazy"
                                    decoding="async">
                                <span class="destination-feature__veil" aria-hidden="true"></span>
                                <span class="destination-feature__meta"><span>03 / NEIGHBORHOOD</span><i
                                        data-lucide="arrow-up-right" aria-hidden="true"></i></span>
                                <span class="destination-feature__caption"><small>JABAL AMMAN</small><strong>Rainbow
                                        Street</strong></span>
                            </a>
                        </article>
                    </div>
                    <p class="destination-note">Illustrative destinations for the Amman pilot. Content and imagery should
                        be connected to reviewed JST records before launch.</p>
                </div>
            </section>

            <section class="events-section" id="events" aria-labelledby="events-title">
                <div class="section-shell events-layout">
                    <div class="events-visual reveal-on-scroll" aria-hidden="true">
                        <div class="events-visual__frame">
                            <span class="events-visual__eyebrow">YOUR DATES / YOUR INTERESTS</span>
                            <div class="events-visual__calendar">
                                <span class="events-visual__month">AMMAN · WHEN YOU GO</span>
                                <div class="events-visual__calendar-row"><span>01</span><span>Discover</span><i
                                        data-lucide="map-pin"></i></div>
                                <div class="events-visual__calendar-row"><span>02</span><span>Explore</span><i
                                        data-lucide="calendar-days"></i></div>
                                <div class="events-visual__calendar-row"><span>03</span><span>Add to your plan</span><i
                                        data-lucide="plus"></i></div>
                            </div>
                            <span class="events-visual__foot">A PLAN THAT FITS YOUR DAYS</span>
                        </div>
                    </div>
                    <div class="events-copy reveal-on-scroll">
                        <p class="section-kicker"><span class="section-kicker__dot"></span> Events and experiences</p>
                        <h2 id="events-title">Make room for<br>what's <em>happening.</em></h2>
                        <p>See what is on during your dates. Add events to the same plan as your stops, so your itinerary
                            reflects the days you are actually in Amman.</p>
                        <a class="text-link text-link--dark" href="{{ route('register') }}">
                            <span>Plan around your dates</span>
                            <i data-lucide="arrow-up-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </section>

            <section class="guides-section" id="guides" aria-labelledby="guides-title">
                <div class="section-shell guides-layout">
                    <div class="guides-copy reveal-on-scroll">
                        <p class="section-kicker"><span class="section-kicker__dot"></span> Guides and services</p>
                        <h2 id="guides-title">Local knowledge,<br>closer to the <em>place.</em></h2>
                        <p>Tourism companies and independent guides appear alongside the destinations they work with.
                            Explore their profiles and contact them directly.</p>
                        <p class="guides-disclaimer">JST helps you discover and plan. It does not handle bookings or
                            payments.</p>
                    </div>
                    <div class="guides-note reveal-on-scroll">
                        <span class="guides-note__index">JST / LOCAL CONNECTIONS</span>
                        <div class="guides-note__symbol" aria-hidden="true">
                            <span></span><span></span><span></span>
                        </div>
                        <p>From a place<br>to the people<br>who know it.</p>
                        <span class="guides-note__bottom">AMMAN GOVERNORATE · PILOT</span>
                    </div>
                </div>
            </section>

            <section class="closing-section" aria-labelledby="closing-title">
                <div class="section-shell closing-inner reveal-on-scroll">
                    <p class="section-kicker section-kicker--light"><span class="section-kicker__dot"></span> Jordan Smart
                        Travel</p>
                    <h2 id="closing-title">Every suggestion shows its source.<br><em>Every plan stays yours.</em></h2>
                    <div class="closing-bottom">
                        <p>Starting in Amman. More governorates will follow on the same foundation.</p>
                        <a class="landing-action landing-action--gold" href="{{ route('register') }}">
                            <span>Start planning</span>
                            <i data-lucide="arrow-up-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </section>
        </main>

        @include('components.site-footer')
    </div>
@endsection
