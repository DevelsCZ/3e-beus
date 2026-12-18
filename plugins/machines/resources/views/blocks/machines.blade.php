{{--
    The machine park in a page: the machines by group on the left, the one picked open on the
    right with its photo and figures.

    Receives: $groups — a list of `group` (a `MachineGroup`) and `machines` (a list of
    `Contracts\Models\Machine`), every group with at least one machine.

    Every machine's detail is in the page — a search engine reads them all — and Alpine
    shows the one picked; the others wait under `x-cloak`, so the first machine is what a
    page shows before its script runs, and nothing jumps. Nothing at all, not an empty
    frame, when no machine is active.
--}}
@php
    $first = $groups[0]['machines'][0] ?? null;
@endphp
@if ($first !== null)
    <section
        class="machines-block not-prose"
        data-block="machines.park"
        x-data="{ picked: @js($first->uuid()) }"
    >
        <div class="machines-block__list" role="group" aria-label="{{ __('machines::site.list_label') }}">
            @foreach ($groups as $entry)
                <h2 class="machines-block__group">{{ $entry['group']->label() }}</h2>
                @foreach ($entry['machines'] as $item)
                    <button
                        type="button"
                        @class(['machines-block__pick', 'is-active' => $item->uuid() === $first->uuid()])
                        x-on:click="picked = @js($item->uuid())"
                        aria-controls="machine-{{ $item->uuid() }}"
                        aria-pressed="{{ $item->uuid() === $first->uuid() ? 'true' : 'false' }}"
                        x-bind:aria-pressed="(picked === @js($item->uuid())).toString()"
                        x-bind:class="{ 'is-active': picked === @js($item->uuid()) }"
                        data-machine-pick="{{ $item->uuid() }}"
                    >
                        <span class="machines-block__name">{{ $item->name() }}</span>
                        @if (filled($item->type()))
                            <span class="machines-block__type">{{ $item->type() }}</span>
                        @endif
                    </button>
                @endforeach
            @endforeach
        </div>

        <div class="machines-block__details" aria-live="polite">
            @foreach ($groups as $entry)
                @foreach ($entry['machines'] as $item)
                    <article
                        id="machine-{{ $item->uuid() }}"
                        class="machines-block__machine"
                        x-show="picked === @js($item->uuid())"
                        @if ($item->uuid() !== $first->uuid()) x-cloak @endif
                        data-machine="{{ $item->uuid() }}"
                    >
                        @if ($item->photoUrl() !== null)
                            <img
                                src="{{ $item->photoUrl(Devels\Platform\Media\MediaCollections::CARD) }}"
                                alt="{{ $item->name() }}"
                                @if ($item->uuid() !== $first->uuid()) loading="lazy" @endif
                                class="machines-block__photo"
                            >
                        @endif
                        <div class="machines-block__body">
                            @if (filled($item->type()))
                                <p class="machines-block__kind">{{ $item->type() }}</p>
                            @endif
                            <h3 class="machines-block__title">{{ $item->name() }}</h3>
                            @if ($item->parameters() !== [])
                                <dl class="machines-block__parameters">
                                    @foreach ($item->parameters() as $parameter)
                                        <div>
                                            <dt>{{ $parameter['label'] }}</dt>
                                            <dd>{{ $parameter['value'] }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endif
                        </div>
                    </article>
                @endforeach
            @endforeach
        </div>
    </section>
@endif
