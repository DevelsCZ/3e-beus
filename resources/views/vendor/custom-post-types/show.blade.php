{{--
    One custom post — on this site an open position — as the design draws a page: the grey
    band with the type's name over the post's title and excerpt, the description, the
    type's public custom fields, and the inquiry.

    Overrides the theme's `custom-post-types::show`, keeping its preview banner, the way back
    to the archive and the custom fields.

    `$post` keeps its name: the layout's SEO partial reads it as the page's subject.
--}}
@extends('theme::layouts.app')

@section('title', $post->postTitle())

@section('content')
    @include('custom-post-types::preview-banner')
    @php
        $type = $post->type();
        $archive = $type === null ? null : Devels\CustomPostTypes\Paths::archive($type);
    @endphp
    <article data-custom-post>
        @include('theme::partials.breadcrumb', ['items' => array_values(array_filter([
            $archive !== null ? ['label' => $type?->typeName() ?? $type?->typeKey(), 'url' => url($archive)] : null,
            ['label' => $post->postTitle()],
        ]))])

        @include('site.page-head', [
            'heading' => $post->postTitle(),
            'eyebrow' => $type?->typeName(),
            'lead' => filled($post->postExcerpt()) ? $post->postExcerpt() : null,
        ])

        @include('theme::partials.page-content', ['html' => $post->postContent(), 'contentContext' => Devels\CustomPostTypes\PostTypes::CONTENT_TYPE])

        @if ($post instanceof \Illuminate\Database\Eloquent\Model)
            @php($fields = app(\Devels\CustomFields\PublicFields::class)->render($post, $type?->fieldKeys() ?? []))
            @if (trim($fields->toHtml()) !== '')
                <section class="b-section" data-custom-post-fields>
                    <div class="b-container b-content">{{ $fields }}</div>
                </section>
            @endif
        @endif
    </article>

    @include('site.inquiry', ['divider' => true])
@endsection
