{{--
    The front page, as the design draws it: the heading beside the picture of the Hermle,
    the blue band of figures, whatever the editor wrote on the page, and the inquiry.

    The heading, the eyebrow, the lead and the picture are the front page's own (Stránky →
    the front page: title, eyebrow, excerpt, main image); the figures are the selling points
    (Výhody), the first four; the second button leads to the machine park's page.

    Overrides the theme's `home`. Without a published front page the theme's wording stands
    in, as in the theme.
--}}
@extends('theme::layouts.app')

@php
    $page = null;
@endphp
@plugin('pages')
    @php
        $page = app(Devels\Pages\Pages::class)->frontPage();
    @endphp
@endplugin
{{-- For the head: the front page's page, whose canonical is the root it is shown at. --}}
@php
    $pageMeta = ['subject' => $page, 'frontPage' => true];
@endphp

@section('content')
    @php
        $image = $page !== null ? Devels\Platform\Media\ContentImage::url($page) : null;
        $machines = null;
    @endphp
    @plugin('pages')
        @php
            $found = app(Devels\Pages\Pages::class)->findInAnyLanguage((string) config('site.machines_page'));
            $machines = $found !== null && app(Devels\Pages\Pages::class)->isVisible($found[0]) ? Devels\Pages\Paths::forPage($found[0]) : null;
        @endphp
    @endplugin

    <section class="b-hero" data-page-hero data-hero-size="large">
        <div class="b-container b-hero__inner">
            <div class="b-hero__text">
                @if (filled($page?->pageEyebrow()))
                    <p class="b-eyebrow" data-content-eyebrow>{{ $page->pageEyebrow() }}</p>
                @endif
                <h1 class="b-h1 b-h1--hero">{{ $page?->pageTitle() ?? __('theme::site.home.default_title') }}</h1>
                @if (filled($page?->pageExcerpt()))
                    <p class="b-lead">{{ $page->pageExcerpt() }}</p>
                @endif
                <div class="b-hero__actions">
                    <a href="#poptavka" class="b-btn b-btn--primary">{{ __('site.inquiry.cta') }}</a>
                    @if ($machines !== null)
                        <a href="{{ url($machines) }}"@navigate class="b-btn b-btn--secondary">{{ __('site.home.machines') }}</a>
                    @endif
                </div>
            </div>
            @if ($image !== null)
                <div class="b-hero__picture">
                    <span class="b-stripe b-stripe--wide b-stripe--end" aria-hidden="true"></span>
                    <img src="{{ $image }}" alt="{{ Devels\Platform\Media\ContentImage::alt($page, $page->pageTitle()) }}" fetchpriority="high">
                    <span class="b-stripe b-stripe--wide" aria-hidden="true"></span>
                </div>
            @endif
        </div>
    </section>

    @plugin('usp')
        @php
            $figures = app(Devels\Usp\Usps::class)->active(4);
        @endphp
        @if ($figures !== [])
            <section class="b-figures" aria-label="{{ __('site.home.figures') }}" data-figures>
                <div class="b-container b-figures__inner">
                    @foreach ($figures as $item)
                        <div class="b-figures__item">
                            <span class="b-figures__value">{{ $item->title() }}</span>
                            @if (filled($item->text()))
                                <span class="b-figures__label">{{ $item->text() }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    @endplugin

    @if ($page !== null)
        @include('theme::partials.page-content', ['html' => $page->pageContent(), 'contentContext' => Devels\Pages\Pages::CONTENT_TYPE])
    @endif

    @include('site.inquiry')
@endsection
