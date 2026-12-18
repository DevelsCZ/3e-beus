<?php

declare(strict_types=1);

namespace Database\Seeders\Project;

use Devels\ContactForms\Contracts\Models\ContactForm;
use Devels\Platform\Seeding\ProjectDataSeeder;

/**
 * The inquiry form under every page and on the contact page, from
 * `database/data/inquiry-form.json`, found by its key.
 *
 * No recipients: until somebody names them in the form, the inquiries go to the site's
 * administrators, and every one is kept in the administration.
 */
final class InquiryFormSeeder extends ProjectDataSeeder
{
    public function run(): void
    {
        if (! $this->pluginEnabled('contact-forms')) {
            return;
        }

        $form = $this->data('inquiry-form');
        $fields = [];

        foreach (is_array($form['fields'] ?? null) ? $form['fields'] : [] as $field) {
            if (! is_array($field)) {
                continue;
            }

            $fields[] = [
                'key' => $field['key'],
                'label' => $this->translations($this->texts($field['label'] ?? null)),
                'kind' => $field['kind'],
                'required' => $field['required'] === true,
            ];
        }

        $this->record(ContactForm::class, ['key' => $form['key']], [
            'name' => $this->translations($this->texts($form['name'] ?? null)),
            'description' => $this->translations($this->texts($form['description'] ?? null)),
            'recipients' => [],
            'fields' => $fields,
            'submit_label' => $this->translations($this->texts($form['submit'] ?? null)),
            'success_message' => $this->translations($this->texts($form['success'] ?? null)),
            'store_submissions' => true,
            'is_active' => true,
        ]);
    }

    /**
     * The texts of one value of the data file, by language.
     *
     * @return array<string, string>
     */
    private function texts(mixed $value): array
    {
        $texts = [];

        foreach (is_array($value) ? $value : [] as $locale => $text) {
            if (is_string($locale) && is_string($text)) {
                $texts[$locale] = $text;
            }
        }

        return $texts;
    }
}
