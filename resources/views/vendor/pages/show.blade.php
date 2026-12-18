{{--
    A page, as the design draws it: the grey band with the eyebrow, the heading and the
    lead, the text — in columns when the editor wrote several headings — and the inquiry
    under it, unless the page carries the form itself (the contact page).

    Overrides the theme's `pages::show`; what it keeps from it: the preview banner, the
    breadcrumbs of a page with a parent, the slot under the content, the operator under the
    privacy policy and the hint under an empty page.
--}}
@extends('theme::layouts.app')

@section('title', $page->pageTitle())

@section('content')
    <article data-page>
        @include('pages::preview-banner')
        @include('pages::breadcrumbs')
        @include('site.page-head', [
            'heading' => $page->pageTitle(),
            'eyebrow' => $page->pageEyebrow(),
            'lead' => $page->pageExcerpt(),
        ])

        @include('theme::partials.page-content', ['html' => $page->pageContent(), 'contentContext' => Devels\Pages\Pages::CONTENT_TYPE])

        {{ app(\Devels\Platform\Theme\Slots\RenderSlots::class)->render('page.after-content', ['record' => $page]) }}

        @if (app(Devels\Pages\Pages::class)->isSystemPage($page, 'privacy-policy'))
            @include('theme::partials.legal.operator')
        @endif

        @if (blank($page->pageContent()))
            @can('platform.admin.access')
                <div class="b-container b-section">
                    <p class="b-placeholder">{{ __('theme::pages.empty_hint') }}</p>
                </div>
            @endcan
        @endif
    </article>

    @unless (App\Content\PageSections::hasBlock($page->pageContent(), 'contact-forms.form'))
        @include('site.inquiry', ['divider' => true])
    @endunless
@endsection
