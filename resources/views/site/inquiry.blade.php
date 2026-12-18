{{--
    "Napište nám, co potřebujete vyrobit": the inquiry under a page, as the design draws it
    on every page but the contact page — the form on the left, how to reach the company on
    the right, and the anchor `#poptavka` the header's button scrolls to.

    The heading and the line under it are the form's name and description, so an editor
    changes them where the form is edited (Kontaktní formuláře); the contact column is the
    operator's (Settings → Operator). Nothing is drawn while the form is missing or closed.

    Receives: $divider (optional) — the design's blue rule over the section, on the pages
    whose content ends on white
--}}
@php
    $form = null;
@endphp
@plugin('contact-forms')
    @php
        $form = app(Devels\ContactForms\ContactForms::class)->form((string) config('site.inquiry_form'));
    @endphp
@endplugin

@if ($form !== null && $form->isActive())
    @php
        $operator = app(Devels\Platform\Site\Operator::class)->details();
        $contactPage = null;
    @endphp
    @plugin('pages')
        @php
            $found = app(Devels\Pages\Pages::class)->findInAnyLanguage((string) config('site.contact_page'));
            $contactPage = $found !== null && app(Devels\Pages\Pages::class)->isVisible($found[0]) ? Devels\Pages\Paths::forPage($found[0]) : null;
        @endphp
    @endplugin

    <section id="poptavka" @class(['b-inquiry', 'b-inquiry--divided' => $divider ?? false]) data-inquiry>
        <div class="b-container b-inquiry__inner">
            <div class="b-inquiry__intro">
                <p class="b-eyebrow">{{ __('site.inquiry.eyebrow') }}</p>
                <h2 class="b-h2">{{ $form->formName() }}</h2>
                @if (filled($form->formDescription()))
                    <p class="b-muted">{{ $form->formDescription() }}</p>
                @endif
            </div>

            <div class="b-inquiry__grid">
                <livewire:contact-forms.form :form-key="$form->formKey()" wire:key="inquiry-{{ $form->formKey() }}" />

                <div class="b-inquiry__contact">
                    @isset($operator['name'])
                        <div>
                            <h3 class="b-h3">{{ $operator['name'] }}</h3>
                            @isset($operator['address'])
                                <p class="b-muted b-pre">{{ $operator['address'] }}</p>
                            @endisset
                        </div>
                    @endisset
                    @if (isset($operator['phone']) || isset($operator['email']))
                        <dl class="b-facts">
                            @isset($operator['phone'])
                                <div><dt>{{ __('site.inquiry.phone') }}</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $operator['phone']) }}">{{ $operator['phone'] }}</a></dd></div>
                            @endisset
                            @isset($operator['email'])
                                <div><dt>{{ __('site.inquiry.email') }}</dt><dd><a href="mailto:{{ $operator['email'] }}">{{ $operator['email'] }}</a></dd></div>
                            @endisset
                        </dl>
                    @endif
                    @if ($contactPage !== null)
                        <a href="{{ url($contactPage) }}"@navigate class="b-link">{{ __('site.inquiry.all_contacts') }}</a>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endif
