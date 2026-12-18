{{--
    A contact form — on this site the inquiry — as the design draws it: a grey card, short
    fields two abreast, the message, the attachment and the consent across, and the button
    under them on the left.

    Overrides the theme's `contact-forms::livewire.contact-form`. No heading: the inquiry
    section, and the contact page's own heading, say what the form is for. The fields are
    the theme's (`contact-forms/fields/<kind>`), restyled by `resources/css/site.css`.

    The contract with the component is the plugin's: one input per field bound to
    `answers.<key>`, the honeypot bound the same way and hidden from sight and from
    assistive technology, and one message per field from `$messages`.
--}}
@php($form = $this->form)
@php($key = $formKey)
@php($honeypot = (string) config('contact-forms.honeypot', 'website'))
@php($kinds = app(\Devels\ContactForms\Fields\FieldKindRegistry::class))

<div class="b-form" id="contact-form-{{ $key }}" data-contact-form="{{ $key }}">
    @if ($form === null)
        {{-- Deleted while the page was open. Nothing useful to draw. --}}
    @elseif ($sent)
        <p class="b-form__notice b-form__notice--sent" role="status" data-contact-form-sent>{{ $form->successMessage() ?? __('theme::contact.sent') }}</p>
    @elseif (! $form->isActive())
        <p class="b-form__notice" data-contact-form-closed>{{ __('theme::contact.closed') }}</p>
    @else
        <form wire:submit="submit" class="b-form__form">
            @if ($throttled)
                <p class="b-form__notice" role="alert" data-contact-form-throttled>{{ __('contact-forms::messages.throttled') }}</p>
            @endif
            {{-- Short fields two abreast; one left without a neighbour in its row takes the
                 whole row, as the theme lays them out. --}}
            @php($wideFields = (static function (array $fields) use ($kinds): array { $wide = []; $waiting = null; foreach ($fields as $field) { if ($kinds->takesRow($field)) { $wide[$field->key] = true; if ($waiting !== null) { $wide[$waiting] = true; } $waiting = null; } else { $waiting = $waiting === null ? $field->key : null; } } if ($waiting !== null) { $wide[$waiting] = true; } return $wide; })($form->formFields()))
            <div class="b-form__grid">
                @foreach ($form->formFields() as $field)
                    @php($id = 'contact-form-'.$key.'-'.$field->key)
                    @php($invalid = isset($messages[$field->key]))

                    <div wire:key="field-{{ $field->key }}" @class(['b-form__field', 'b-form__field--wide' => isset($wideFields[$field->key])])>
                        @include($kinds->viewFor($field), ['field' => $field, 'id' => $id, 'model' => 'answers.'.$field->key, 'invalid' => $invalid, 'error' => $id.'-error', 'input' => 'b-form__input'])

                        @if ($invalid)
                            <p id="{{ $id }}-error" class="b-form__error" role="alert">{{ $messages[$field->key] }}</p>
                        @endif
                    </div>
                @endforeach
            </div>

            <div aria-hidden="true" style="position:absolute;left:-9999px" tabindex="-1">
                <label for="contact-form-{{ $key }}-{{ $honeypot }}">{{ __('contact-forms::messages.leave_empty') }}</label>
                <input id="contact-form-{{ $key }}-{{ $honeypot }}" type="text" wire:model="answers.{{ $honeypot }}" tabindex="-1" autocomplete="off">
            </div>

            {{-- The challenge the contact forms asked for (CONTACT_FORMS_CAPTCHA), or nothing. --}}
            <x-platform::captcha :for="Devels\ContactForms\Spam\CaptchaGuard::form($formKey)" into="answers" />

            <button type="submit" wire:loading.attr="disabled" class="b-btn b-btn--primary b-form__submit">
                {{ $form->submitLabel() ?? __('theme::contact.send') }}
            </button>
        </form>
    @endif
</div>
