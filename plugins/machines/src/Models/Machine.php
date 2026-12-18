<?php

declare(strict_types=1);

namespace Devels\Beus\Machines\Models;

use Devels\Beus\Machines\Contracts\Models\Machine as MachineContract;
use Devels\Beus\Machines\MachineGroup;
use Devels\Platform\I18n\Translatable;
use Devels\Platform\I18n\Translates;
use Devels\Platform\Media\HasMainImage;
use Devels\Platform\Models\Concerns\Blameable;
use Devels\Platform\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;

/**
 * One machine of the workshop.
 *
 * Not final: a project points the resolver at its own subclass when it needs more.
 *
 * @property-read string $uuid
 * @property string $name
 * @property string|array<string, string>|null $type
 * @property string $group
 * @property array<int, mixed>|null $parameters
 * @property int $position
 * @property bool $is_active
 *
 * @api
 */
class Machine extends Model implements HasMedia, MachineContract, Translates
{
    use Blameable;

    // Its photo. The interface has to be on the class — Filament's upload field asks for
    // the interface rather than the methods.
    use HasMainImage;
    use HasUuid;
    use SoftDeletes;
    use Translatable;

    protected $table = 'machines';

    protected $guarded = [];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'group' => 'cnc',
        'is_active' => true,
        'position' => 0,
    ];

    /**
     * @return list<string>
     */
    public function translatableAttributes(): array
    {
        return ['type'];
    }

    // Methods named like their columns read them through `getAttributeValue()`, which never
    // looks for a relationship of that name (Core's docs/plugins/creating-a-plugin.md).
    public function name(): string
    {
        $name = $this->getAttributeValue('name');

        return is_string($name) ? $name : '';
    }

    public function type(?string $locale = null): ?string
    {
        return $this->translate('type', $locale);
    }

    public function group(): MachineGroup
    {
        $group = $this->getAttributeValue('group');

        return (is_string($group) ? MachineGroup::tryFrom($group) : null) ?? MachineGroup::Cnc;
    }

    /**
     * Rows with an empty label or value are left out: the form allows them while somebody
     * types, the site has nothing to show for them.
     *
     * @return list<array{label: string, value: string}>
     */
    public function parameters(): array
    {
        $rows = $this->getAttributeValue('parameters');
        $parameters = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            $label = is_array($row) && is_string($row['label'] ?? null) ? trim($row['label']) : '';
            $value = is_array($row) && is_string($row['value'] ?? null) ? trim($row['value']) : '';

            if ($label !== '' && $value !== '') {
                $parameters[] = ['label' => $label, 'value' => $value];
            }
        }

        return $parameters;
    }

    public function photoUrl(string $conversion = ''): ?string
    {
        return $this->mainImageUrl($conversion);
    }

    public function isActive(): bool
    {
        return (bool) $this->getAttribute('is_active');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'parameters' => 'array',
            'position' => 'integer',
        ];
    }
}
