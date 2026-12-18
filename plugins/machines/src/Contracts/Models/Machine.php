<?php

declare(strict_types=1);

namespace Devels\Beus\Machines\Contracts\Models;

use Devels\Beus\Machines\MachineGroup;

/**
 * One machine of the workshop, as the site and the block read it — whichever model the
 * resolver is pointed at.
 *
 * @api
 */
interface Machine
{
    /**
     * The record's public identifier: set when it is created and never changed afterwards.
     */
    public function uuid(): string;

    /**
     * The model's name — "Hermle C50".
     */
    public function name(): string;

    /**
     * What kind of machine it is — "CNC 5osé frézovací centrum" — in a language.
     */
    public function type(?string $locale = null): ?string;

    public function group(): MachineGroup;

    /**
     * The machine's figures in the order an editor put them, each a label and a value,
     * both plain text: a view escapes them.
     *
     * @return list<array{label: string, value: string}>
     */
    public function parameters(): array;

    /**
     * Its photo at a size, or null — what a missing one looks like is the theme's.
     */
    public function photoUrl(string $conversion = ''): ?string;

    public function isActive(): bool;
}
