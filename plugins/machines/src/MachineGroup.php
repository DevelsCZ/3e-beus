<?php

declare(strict_types=1);

namespace Devels\Beus\Machines;

/**
 * The two lists the machines stand in on the site: the CNC machines with the measuring
 * machine, and the conventional ones.
 *
 * @api
 */
enum MachineGroup: string
{
    case Cnc = 'cnc';
    case Classic = 'classic';

    /**
     * The list's heading, in the current language.
     */
    public function label(): string
    {
        return (string) __('machines::site.groups.'.$this->value);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
