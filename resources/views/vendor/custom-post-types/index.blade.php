{{--
    A post type's archive — on this site the open positions (Volná místa) — as the design
    draws it: the grey band with the type's name and description, one row per post with
    its excerpt (the kind of contract, the shifts, the start) and a "Mám zájem" button to
    the inquiry, a line about the CV, and the inquiry itself.

    Overrides the theme's `custom-post-types::index`. A post's title leads to its own page,
    where the full description is.

    `$item`, not `$post`, in the loop: the layout's SEO partial reads `$post` as the page's
    subject, and an archive has none.
--}}
@extends('theme::layouts.app')

@section('title', $archiveTitle)

@section('content')
    @include('site.page-head', [
        'heading' => $archiveTitle,
        'eyebrow' => __('site.jobs.eyebrow'),
        'lead' => filled($archiveDescription ?? null) ? $archiveDescription : null,
    ])

    @php($email = app(Devels\Platform\Site\Operator::class)->details()['email'] ?? null)
    <section class="b-section" data-custom-post-archive>
        <div class="b-container b-jobs">
            @if ($posts->isNotEmpty())
                <div class="b-jobs__list">
                    @foreach ($posts as $item)
                        <article class="b-jobs__item" data-custom-post-card>
                            <div>
                                <h2 class="b-h3"><a href="{{ url((string) Devels\CustomPostTypes\Paths::forPost($item)) }}"@navigate>{{ $item->postTitle() }}</a></h2>
                                @if (filled($item->postExcerpt()))
                                    <p class="b-muted">{{ $item->postExcerpt() }}</p>
                                @endif
                            </div>
                            <a href="#poptavka" class="b-btn b-btn--secondary b-btn--small">{{ __('site.jobs.interested') }}</a>
                        </article>
                    @endforeach
                </div>

                @if ($posts->hasPages())
                    <div data-custom-post-pagination>{{ $posts->links('theme::partials.pagination') }}</div>
                @endif
            @else
                <p class="b-muted" data-custom-post-archive-empty>{{ __('site.jobs.empty') }}</p>
            @endif

            <p class="b-muted">
                @if (filled($email))
                    {{ __('site.jobs.cv', ['email' => $email]) }}
                @else
                    {{ __('site.jobs.cv_without_email') }}
                @endif
                <a href="#poptavka" class="b-link">{{ __('site.jobs.form') }}</a>.
            </p>
        </div>
    </section>

    @include('site.inquiry', ['divider' => true])
@endsection
