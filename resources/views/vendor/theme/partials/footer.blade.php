{{--
    The foot of every page, as the design draws it: the white logo, the `footer` menu, and a
    line with the company — its legal name — its ID and its address from Settings → Operator.

    The logo is the design's white one (`public/images/brand/logo-inverse.png`): the logo
    uploaded under Settings → Branding is the one drawn on white in the header.

    Receives: nothing
--}}
@php
    $links = [];
    $operator = app(Devels\Platform\Site\Operator::class)->details();
    $branding = app(Devels\Platform\Branding\Branding::class);
    $legalName = app(Devels\Platform\Settings\Settings::class)->get(Devels\Platform\Site\OperatorSettings::GROUP, 'legal_name');
    $line = array_filter([
        '© '.now()->year.' '.(is_string($legalName) && $legalName !== '' ? $legalName : $operator['name'] ?? $branding->siteName()),
        isset($operator['company_id']) ? __('site.footer.company_id', ['id' => $operator['company_id']]) : null,
        isset($operator['address']) ? str_replace("\n", ', ', $operator['address']) : null,
    ]);
@endphp
@plugin('navigation')
    @php($links = app(Devels\Navigation\Navigation::class)->render('footer'))
@endplugin

<footer class="b-footer" data-footer>
    <div class="b-container b-footer__inner">
        <a href="{{ url(app(Devels\Platform\I18n\Locales::class)->localized('/')) }}"@navigate class="b-footer__brand">
            <img src="{{ asset('images/brand/logo-inverse.png') }}" alt="{{ __('site.header.home', ['name' => $branding->logoAlt()]) }}" width="106" height="56" loading="lazy">
        </a>

        @if ($links !== [])
            <nav class="b-footer__nav" aria-label="{{ __('site.footer.navigation') }}">
                @foreach ($links as $link)
                    <a href="{{ $link->url }}"@navigate($link->url, $link->newTab) @if ($link->newTab) target="_blank" rel="noopener noreferrer" @endif>{{ $link->label }}</a>
                @endforeach
            </nav>
        @endif

        <p class="b-footer__line">{{ implode(' · ', $line) }}</p>
    </div>
</footer>
