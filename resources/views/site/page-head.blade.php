{{--
    The grey band at the top of a content page: the eyebrow with the design's slanted
    stripe, the heading and the lead — the page's eyebrow, title and excerpt.

    Receives: $heading, $eyebrow (optional), $lead (optional)
--}}
<section class="b-pagehead" data-page-hero>
    <div class="b-container b-pagehead__inner">
        @if (filled($eyebrow ?? null))
            <p class="b-eyebrow" data-content-eyebrow>{{ $eyebrow }}</p>
        @endif
        <h1 class="b-h1">{{ $heading }}</h1>
        @if (filled($lead ?? null))
            <p class="b-lead">{{ $lead }}</p>
        @endif
    </div>
</section>
