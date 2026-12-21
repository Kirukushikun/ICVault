@props(['section', 'current' => false])

<a href="{{ $section->url() }}" wire:navigate @class(['nav-item', 'active' => $current]) @if ($current) aria-current="page" @endif>
    <span class="w-4 flex justify-center opacity-90" @if ($section->accent) style="color: {{ $section->accent }}" @endif>
        <x-dynamic-component :component="$section->iconComponent()" class="w-[15px] h-[15px]" />
    </span> {{ $section->name }}
</a>
