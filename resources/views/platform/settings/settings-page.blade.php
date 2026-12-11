@php
    $initials = str(auth()->user()->name)->explode(' ')->take(2)->map(fn ($p) => str($p)->substr(0, 1))->implode('');
@endphp

<div x-data="{ passVisible: false }" x-effect="if (! $wire.editing) passVisible = false">
    <div class="mb-7">
        <div class="text-[10px] font-semibold tracking-[0.25em] uppercase text-red mb-1.5">Configuration</div>
        <div class="font-display text-[28px] font-bold tracking-wide">Settings</div>
        <div class="text-[12.5px] text-text-muted mt-1.5 font-light max-w-[560px]">
            Your account and the platform itself. Each tool keeps its own settings alongside it.
        </div>
    </div>

    {{-- Account --}}
    <div class="mb-10">
        <div class="flex items-center gap-3.5 text-[9.5px] font-bold tracking-[0.22em] uppercase text-white/28 mb-5.5 after:content-[''] after:flex-1 after:h-px after:bg-border">Account</div>

        <div class="flex items-center gap-4 pb-5.5 mb-1 border-b border-white/5">
            <div class="w-12 h-12 rounded-full shrink-0 flex items-center justify-center font-display text-lg font-bold shadow-[0_0_0_3px_rgba(195,7,63,0.2)]" style="background:linear-gradient(135deg,var(--color-red-dim),var(--color-red))">{{ $initials }}</div>
            <div>
                <div class="text-[15px] font-semibold">{{ auth()->user()->name }}</div>
                <div class="text-[11px] text-text-muted mt-0.5">Personal · Full Access</div>
            </div>
            @if ($editing)
                <span class="ml-auto text-[11px] font-semibold tracking-[0.08em] uppercase pb-1.5 border-b text-[#ec5c86] border-red/40">Editing…</span>
            @else
                <button wire:click="startEdit" class="ml-auto text-[11px] font-semibold tracking-[0.08em] uppercase pb-1.5 border-b border-transparent text-text-muted hover:text-white transition-colors">Edit</button>
            @endif
        </div>

        <div class="flex flex-col">
            <div class="flex items-center gap-4 py-3.5 border-b border-white/5">
                <div class="w-[90px] shrink-0 text-[10px] font-bold tracking-[0.16em] uppercase text-text-muted">Name</div>
                <input type="text" wire:model="name" @disabled(! $editing)
                       class="flex-1 bg-transparent border-b py-1 text-[13px] focus:outline-none {{ $editing ? 'border-white/12 focus:border-red' : 'border-transparent opacity-50' }}" />
            </div>
            @error('name') <div class="text-[11px] text-[#ec5c86] mt-1 ml-[106px]">{{ $message }}</div> @enderror

            <div class="flex items-center gap-4 py-3.5 border-b border-white/5">
                <div class="w-[90px] shrink-0 text-[10px] font-bold tracking-[0.16em] uppercase text-text-muted">Email</div>
                <input type="email" wire:model="email" @disabled(! $editing)
                       class="flex-1 bg-transparent border-b py-1 text-[13px] focus:outline-none {{ $editing ? 'border-white/12 focus:border-red' : 'border-transparent opacity-50' }}" />
            </div>
            @error('email') <div class="text-[11px] text-[#ec5c86] mt-1 ml-[106px]">{{ $message }}</div> @enderror

            <div class="flex items-center gap-4 py-3.5">
                <div class="w-[90px] shrink-0 text-[10px] font-bold tracking-[0.16em] uppercase text-text-muted">Password</div>
                <div class="flex-1 relative">
                    <input :type="passVisible ? 'text' : 'password'" wire:model="password" @disabled(! $editing)
                           placeholder="{{ $editing ? 'Leave blank to keep current' : '••••••••••' }}"
                           class="w-full bg-transparent border-b py-1 text-[13px] tracking-[0.2em] focus:outline-none {{ $editing ? 'border-white/12 focus:border-red' : 'border-transparent opacity-50' }}" />
                    {{-- Only while editing: the saved password is stored hashed, so there is nothing to reveal otherwise. --}}
                    @if ($editing)
                        <button type="button" @click="passVisible = ! passVisible" :aria-pressed="passVisible"
                                :aria-label="passVisible ? 'Hide password' : 'Show password'"
                                class="absolute right-0 top-1/2 -translate-y-1/2 text-text-muted hover:text-white">
                            <x-lucide-eye x-show="! passVisible" class="w-4 h-4" aria-hidden="true" />
                            <x-lucide-eye-off x-show="passVisible" x-cloak class="w-4 h-4" aria-hidden="true" />
                        </button>
                    @endif
                </div>
            </div>
            @error('password') <div class="text-[11px] text-[#ec5c86] mt-1 ml-[106px]">{{ $message }}</div> @enderror
        </div>

        @if ($editing)
            <div class="flex items-center gap-3.5 pt-4">
                <button wire:click="save" class="text-[11.5px] font-bold tracking-[0.08em] uppercase text-red hover:opacity-75">Save Changes</button>
                <button wire:click="cancelEdit" class="text-[11.5px] text-text-muted hover:text-white tracking-[0.06em] uppercase">Cancel</button>
            </div>
        @endif
    </div>

    {{-- Backup: one zip of every tool's data, and the way back in --}}
    @php
        $flash = session('backup');
        $included = collect($backupTools)->map->name->implode(' · ');
    @endphp
    <div class="mb-10">
        <div class="flex items-center gap-3.5 text-[9.5px] font-bold tracking-[0.22em] uppercase text-white/28 mb-5.5 after:content-[''] after:flex-1 after:h-px after:bg-border">Backup</div>

        @if (isset($flash['restored']))
            <div class="mb-5 px-4 py-3 rounded-lg border border-green/35 bg-green/10 text-[12.5px] text-[#4fcf95]">
                Restored {{ number_format($flash['restored']['rows']) }} {{ Str::plural('row', $flash['restored']['rows']) }}
                and {{ number_format($flash['restored']['files']) }} {{ Str::plural('file', $flash['restored']['files']) }}.
                What was here before is kept in <span class="font-mono text-[11.5px]">storage/app/private/{{ $flash['restored']['safety_copy'] }}</span>.
            </div>
        @elseif (isset($flash['error']))
            <div class="mb-5 px-4 py-3 rounded-lg border border-red/40 bg-red/10 text-[12.5px] text-[#ec5c86]">{{ $flash['error'] }}</div>
        @endif

        <div class="flex items-start gap-4 py-3.5 border-b border-white/5">
            <div class="flex-1">
                <div class="text-[13.5px] font-medium">Download a backup</div>
                <div class="text-[11px] text-text-muted mt-0.5 max-w-[520px]">
                    One .zip with everything in {{ $included }}, including the files attached in Lab Vault.
                    Your login (name, email, password) is not in it.
                </div>
            </div>
            <a href="{{ route('backup.export') }}" download
               class="shrink-0 text-[11.5px] font-bold tracking-[0.08em] uppercase text-red hover:opacity-75 no-underline">Download</a>
        </div>

        <form method="POST" action="{{ route('backup.import') }}" enctype="multipart/form-data"
              x-data="{ name: null, sure: false }" class="py-3.5">
            @csrf
            <div class="flex items-start gap-4">
                <div class="flex-1">
                    <div class="text-[13.5px] font-medium">Restore from a backup</div>
                    <div class="text-[11px] text-text-muted mt-0.5 max-w-[520px]">
                        Replaces what is here with the contents of the file. A copy of the current data is saved first.
                    </div>
                    <input type="file" name="backup" accept=".zip,application/zip" x-ref="file" class="sr-only"
                           @change="name = $event.target.files[0]?.name ?? null; sure = false" />
                    <div class="flex items-center gap-3.5 mt-3 text-[12px]">
                        <button type="button" @click="$refs.file.click()"
                                class="font-semibold tracking-[0.06em] uppercase text-text-muted hover:text-white text-[11px]">Choose file</button>
                        <span class="text-text-muted truncate" x-text="name ?? 'No file chosen'"></span>
                    </div>
                    @error('backup') <div class="text-[11px] text-[#ec5c86] mt-2">{{ $message }}</div> @enderror
                </div>
                <div class="shrink-0 flex items-center gap-3.5">
                    <button type="button" x-show="name && ! sure" @click="sure = true"
                            class="text-[11.5px] font-bold tracking-[0.08em] uppercase text-red hover:opacity-75">Restore</button>
                    <template x-if="sure">
                        <div class="flex items-center gap-3.5">
                            <span class="text-[11.5px] text-[#ec5c86]">Replace everything?</span>
                            <button type="submit" class="text-[11.5px] font-bold tracking-[0.08em] uppercase text-red hover:opacity-75">Yes, restore</button>
                            <button type="button" @click="sure = false" class="text-[11.5px] text-text-muted hover:text-white tracking-[0.06em] uppercase">Cancel</button>
                        </div>
                    </template>
                </div>
            </div>
        </form>
    </div>

    {{-- Per-tool settings, discovered from the registry --}}
    @if ($toolsWithSettings->isNotEmpty())
        <div class="mb-10">
            <div class="flex items-center gap-3.5 text-[9.5px] font-bold tracking-[0.22em] uppercase text-white/28 mb-5.5 after:content-[''] after:flex-1 after:h-px after:bg-border">Tool Settings</div>

            @foreach ($toolsWithSettings as $tool)
                <a href="{{ $tool->settingsUrl() }}" wire:navigate
                   class="flex items-center gap-4 py-3.5 border-b border-white/5 last:border-b-0 no-underline text-white group">
                    <div class="w-7 flex justify-center opacity-75" style="color: {{ $tool->accent }}">
                        <x-dynamic-component :component="$tool->iconComponent()" class="w-[18px] h-[18px]" />
                    </div>
                    <div class="flex-1">
                        <div class="text-[13.5px] font-medium">{{ $tool->name }}</div>
                        <div class="text-[11px] text-text-muted">{{ $tool->tagline }}</div>
                    </div>
                    <span class="shrink-0 text-[13px] text-text-muted opacity-60 group-hover:opacity-100 group-hover:translate-x-[3px] transition-[transform,opacity] duration-200">→</span>
                </a>
            @endforeach
        </div>
    @endif
</div>
