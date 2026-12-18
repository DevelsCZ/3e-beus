<?php

declare(strict_types=1);

namespace Database\Seeders\Project;

use Devels\Platform\Seeding\ProjectDataSeeder;
use Devels\Usp\Contracts\Models\Usp;

/**
 * The figures in the blue band under the front page's heading — "2003, rok založení firmy"
 * — from `database/data/usps.json`, one selling point each, found by its position.
 */
final class UspSeeder extends ProjectDataSeeder
{
    public function run(): void
    {
        if (! $this->pluginEnabled('usp')) {
            return;
        }

        foreach ($this->data('usps') as $index => $usp) {
            if (! is_array($usp)) {
                continue;
            }

            $this->record(Usp::class, ['position' => (int) $index + 1], [
                'title' => $this->translations($this->texts($usp['title'] ?? null)),
                'text' => $this->translations($this->texts($usp['text'] ?? null)),
                'is_active' => true,
            ]);
        }
    }

    /**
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
