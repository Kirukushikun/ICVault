@php
    $size = fn (int $bytes) => $bytes >= 1024 ** 3 ? number_format($bytes / 1024 ** 3, 1).' GB' : number_format($bytes / 1024 ** 2).' MB';
    $full = min(100, (int) round($used / $cap * 100));
@endphp

<div>
    <div class="flex items-center gap-3.5 text-[9.5px] font-bold tracking-[0.22em] uppercase text-white/28 mb-5.5 after:content-[''] after:flex-1 after:h-px after:bg-border">Saved on the server</div>

    <div class="flex items-baseline justify-between gap-4 mb-2 text-[12.5px]">
        <span><strong class="font-semibold">{{ $size($used) }}</strong> <span class="text-text-muted">of {{ $size($cap) }}</span></span>
        <span class="text-[11px] text-text-muted">{{ $songs->count() }} {{ Str::plural('song', $songs->count()) }}</span>
    </div>
    <div class="h-1.5 rounded-full bg-white/9 overflow-hidden" role="meter" aria-label="Storage used" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $full }}">
        <div class="h-full rounded-full bg-red" style="width: {{ $full }}%"></div>
    </div>

    @if ($room < $cap - $used)
        <div class="mt-3 text-[11.5px] text-[#ec5c86]">
            The server's disk only has room for {{ $size($room) }} more, less than this cap allows. Saving stops there.
        </div>
    @endif

    <div class="flex flex-col mt-5">
        @forelse ($songs as $song)
            <div class="flex items-center gap-4 py-3 border-b border-white/5" wire:key="stem-song-{{ $song->id }}">
                <div class="flex-1 min-w-0">
                    <div class="text-[13px] font-medium truncate">{{ $song->title }}</div>
                    @if ($song->artist)
                        <div class="text-[11px] text-text-muted truncate">{{ $song->artist }}</div>
                    @endif
                </div>
                <span class="shrink-0 text-[11.5px] text-text-muted">{{ $size($song->bytes) }}</span>
                <button type="button" wire:click="remove({{ $song->id }})"
                        wire:confirm="Remove this song from the server? It stays only in browsers that already have it."
                        class="shrink-0 text-[11px] text-red/70 hover:text-red">Remove</button>
            </div>
        @empty
            <div class="text-[12px] text-text-muted">Nothing saved yet. In Stem Splitter, open a song's ⋮ menu and choose “Save to server”.</div>
        @endforelse
    </div>
</div>
