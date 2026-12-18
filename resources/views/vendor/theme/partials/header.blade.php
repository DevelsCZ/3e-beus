{{--
    The top of every page, as the design draws it: a navy bar with the address and the
    phone, then the logo, the header menu and the inquiry button. On a narrow screen the
    menu folds behind a button.

    The address and the phone are the operator's (Settings → Operator), the menu is the
    `header` menu (Navigation), the logo is the one under Settings → Branding.

    Receives: nothing
--}}
@php
    $links = [];
    $operator = app(Devels\Platform\Site\Operator::class)->details();
    $branding = app(Devels\Platform\Branding\Branding::class);
    $home = url(app(Devels\Platform\I18n\Locales::class)->localized('/'));
@endphp
@plugin('navigation')
    @php($links = app(Devels\Navigation\Navigation::class)->render('header'))
@endplugin

@if (isset($operator['address']) || isset($operator['phone']))
    <div class="b-topbar" data-topbar>
        <div class="b-container b-topbar__inner">
            @isset($operator['address'])
                <span>{{ str_replace("\n", ', ', $operator['address']) }}</span>
            @endisset
            @isset($operator['phone'])
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $operator['phone']) }}" class="b-topbar__phone">{{ $operator['phone'] }}</a>
            @endisset
        </div>
    </div>
@endif

<header
    class="b-header"
    x-data="{ open: false }"
    x-on:keydown.escape.window="if (open) { open = false; $refs.toggle.focus(); }"
    data-header
>
    <div class="b-container b-header__inner">
        <a href="{{ $home }}"@navigate class="b-header__brand">
            @if ($branding->logo())
                <img src="{{ $branding->logo() }}" alt="{{ __('site.header.home', ['name' => $branding->logoAlt()]) }}" width="106" height="56">
            @else
                <span>{{ $branding->siteName() }}</span>
            @endif
        </a>

        <button
            type="button"
            class="b-header__toggle"
            x-ref="toggle"
            x-on:click="open = ! open"
            :aria-expanded="open.toString()"
            aria-expanded="false"
            aria-controls="primary-navigation"
            data-mobile-menu-toggle
        >
            <span>{{ __('site.header.menu') }}</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path x-show="! open" d="M4 6h16M4 12h16M4 18h16" />
                <path x-show="open" x-cloak d="M6 6l12 12M6 18L18 6" />
            </svg>
        </button>

        <nav id="primary-navigation" class="b-header__nav" :class="{ 'is-open': open }" aria-label="{{ __('site.header.navigation') }}">
            @foreach ($links as $link)
                <a
                    href="{{ $link->url }}"@navigate($link->url, $link->newTab)
                    @if ($link->newTab) target="_blank" rel="noopener noreferrer" @endif
                    @class(['b-header__link', 'is-current' => $link->isCurrent()])
                    @if ($link->isCurrent()) aria-current="page" @endif
                >{{ $link->label }}</a>
            @endforeach
            <a href="#poptavka" class="b-btn b-btn--primary b-header__cta" x-on:click="open = false">{{ __('site.inquiry.cta') }}</a>
        </nav>
    </div>
</header>
