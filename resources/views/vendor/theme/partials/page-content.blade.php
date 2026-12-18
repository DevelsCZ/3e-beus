{{--
    The body of a page or a post, as the editor wrote it, in the design's type.

    Every top-level heading the editor writes (`<h2>`) opens a column when there are two or
    more of them — "Profil firmy", "Služby" and "Co vyrábíme" side by side
    (`App\Content\PageSections`); the column holding the inquiry form is the anchor the
    header's button scrolls to. Text with fewer headings runs in one column.

    Unescaped, as the theme's own: the rich-content field sanitizes on save for anyone
    without `platform.content.html`. Core draws the blocks the editor placed.

    Nothing for content the editor left empty.

    Receives: $html, $contentContext (optional, the content type the blocks are drawn for)
--}}
@if (! App\Content\PageSections::isEmpty($html ?? null))
    @php($sections = App\Content\PageSections::of($html))
    <section class="b-section" data-page-content>
        <div class="b-container">
            @if ($sections === null)
                <div class="b-content">{{ Devels\Platform\Content\RichContentDocument::render($html, context: $contentContext ?? null) }}</div>
            @else
                @if ($sections->intro !== null)
                    <div class="b-content b-content--intro">{{ Devels\Platform\Content\RichContentDocument::render($sections->intro, context: $contentContext ?? null) }}</div>
                @endif
                <div @class(['b-columns', 'b-columns--two' => count($sections->columns) === 2]) data-page-columns>
                    @foreach ($sections->columns as $column)
                        <div class="b-content b-columns__column" @if (App\Content\PageSections::documentHasBlock($column, 'contact-forms.form')) id="poptavka" @endif>
                            {{ Devels\Platform\Content\RichContentDocument::render($column, context: $contentContext ?? null) }}
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endif
