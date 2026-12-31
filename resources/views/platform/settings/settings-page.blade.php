@php
    $groupLabel = 'px-3 mb-1 text-[9px] font-bold tracking-[0.18em] uppercase text-white/25 max-[1000px]:hidden';
    $group = 'flex flex-col gap-1 max-[1000px]:flex-row';
@endphp

<div>
    <div class="mb-7">
        <div class="text-[10px] font-semibold tracking-[0.25em] uppercase text-red mb-1.5">Configuration</div>
        <div class="font-display text-[28px] font-bold tracking-wide">Settings</div>
    </div>

    <div class="grid grid-cols-[200px_minmax(0,1fr)] gap-10 items-start max-[1000px]:grid-cols-1 max-[1000px]:gap-6">

        <nav aria-label="Settings sections"
             class="sticky top-6 flex flex-col gap-6 max-[1000px]:static max-[1000px]:flex-row max-[1000px]:gap-1 max-[1000px]:overflow-x-auto max-[1000px]:whitespace-nowrap max-[1000px]:pb-3 max-[1000px]:border-b max-[1000px]:border-border">
            <div class="{{ $group }}">
                <div class="{{ $groupLabel }}">General</div>
                @foreach ($general as $section)
                    <x-settings-link :section="$section" :current="$section->key === $open->key" />
                @endforeach
            </div>

            @if ($tools)
                <div class="{{ $group }}">
                    <div class="{{ $groupLabel }}">Modules</div>
                    @foreach ($tools as $tool)
                        @php
                            $sections = $tool->settingsSections();
                            $own = $sections[0]->key === $tool->key ? array_shift($sections) : null;
                        @endphp

                        @if ($own)
                            <x-settings-link :section="$own" :current="$own->key === $open->key" />
                        @else
                            {{-- Nothing of its own to set: just the name its apps sit under. --}}
                            <div class="flex items-center gap-2.5 px-3 py-2.5 text-[12.5px] font-medium text-white/30 max-[1000px]:hidden">
                                <span class="w-4 flex justify-center"><x-dynamic-component :component="$tool->iconComponent()" class="w-[15px] h-[15px]" /></span> {{ $tool->name }}
                            </div>
                        @endif

                        @if ($sections)
                            <div class="flex flex-col gap-0.5 ml-3 pl-3 border-l border-border max-[1000px]:flex-row max-[1000px]:ml-0 max-[1000px]:pl-0 max-[1000px]:border-l-0">
                                @foreach ($sections as $section)
                                    <x-settings-link :section="$section" :current="$section->key === $open->key" />
                                @endforeach
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </nav>

        <section aria-labelledby="settings-section" wire:key="section-{{ $open->key }}">
            <div class="mb-5 pb-5 border-b border-border">
                <h2 id="settings-section" class="font-display text-[20px] font-bold tracking-wide">{{ $open->name }}</h2>
                @if ($open->description)
                    <div class="text-[12.5px] text-text-muted mt-1 font-light">{{ $open->description }}</div>
                @endif
            </div>

            @foreach ($open->fields as $field)
                <div class="flex items-center flex-wrap gap-x-4 gap-y-2.5 py-3.5 border-b border-white/5" wire:key="field-{{ $field->key }}">
                    <div class="w-7 flex justify-center opacity-75"><x-dynamic-component :component="$field->iconComponent()" class="w-[18px] h-[18px]" /></div>
                    <div class="flex-1 min-w-0">
                        <div class="text-[13.5px] font-medium">{{ $field->label }}</div>
                        <div class="text-[11px] text-text-muted">{{ $field->help }}</div>
                    </div>

                    @if ($field->type === 'toggle')
                        <x-toggle-switch wire:model.live="values.{{ $field->key }}" />
                    @elseif ($field->type === 'number')
                        @php $step = 'w-[26px] h-[26px] max-[640px]:w-9 max-[640px]:h-9 rounded-full border border-border text-text-muted hover:border-white/22 hover:text-white flex items-center justify-center disabled:opacity-30 disabled:pointer-events-none'; @endphp
                        <div class="flex items-center gap-2.5">
                            <button type="button" aria-label="Lower {{ $field->label }}" class="{{ $step }}" @disabled($values[$field->key] <= $field->min)
                                    wire:click="$set('values.{{ $field->key }}', {{ $values[$field->key] - 1 }})">−</button>
                            <span class="text-sm font-semibold min-w-[22px] text-center">{{ $values[$field->key] }}</span>
                            <button type="button" aria-label="Raise {{ $field->label }}" class="{{ $step }}" @disabled($values[$field->key] >= $field->max)
                                    wire:click="$set('values.{{ $field->key }}', {{ $values[$field->key] + 1 }})">+</button>
                        </div>
                    @else
                        <div class="basis-full flex gap-2 flex-wrap pl-11 max-[640px]:pl-0">
                            @foreach ($field->options as $value => $label)
                                @php $chosen = $values[$field->key] === $value; @endphp
                                <button type="button" wire:click="$set('values.{{ $field->key }}', '{{ $value }}')" aria-pressed="{{ $chosen ? 'true' : 'false' }}"
                                        @class([
                                            'text-[10.5px] font-semibold tracking-[0.07em] uppercase px-3.5 py-1.5 max-[640px]:py-2.5 rounded-full border-[1.5px] transition-all',
                                            'bg-red/12 border-red/40 text-[#ec5c86]' => $chosen,
                                            'border-border text-text-muted hover:border-white/18 hover:text-white' => ! $chosen,
                                        ])>{{ $label }}</button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach

            @if ($open->panel)
                <div @class(['mt-10' => $open->fields !== []])>
                    @livewire($open->panel, [], key('panel-'.$open->key))
                </div>
            @endif
        </section>
    </div>
</div>
