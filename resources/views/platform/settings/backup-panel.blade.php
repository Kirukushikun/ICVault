@php
    $flash = session('backup');
    $included = collect($backupTools)->map->name->implode(' · ');
@endphp

<div>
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
                One .zip with everything in {{ $included }}, your settings, and the files attached in Lab Vault.
                Your login (name, email, password) is not in it, nor are songs saved from Stem Splitter.
            </div>
        </div>
        <a href="{{ route('backup.export') }}" download
           class="shrink-0 text-[11.5px] font-bold tracking-[0.08em] uppercase text-red hover:opacity-75 no-underline">Download</a>
    </div>

    <form method="POST" action="{{ route('backup.import') }}" enctype="multipart/form-data"
          x-data="{
              name: null,
              async restore() {
                  const yes = await window.vault.confirm({
                      title: 'Replace everything with this backup?',
                      message: this.name + '\nWhat is here now is saved as a copy first.',
                      ok: 'Restore', danger: true,
                  });
                  if (yes) this.$root.requestSubmit();
              },
          }" class="py-3.5">
        @csrf
        <div class="flex items-start gap-4">
            <div class="flex-1">
                <div class="text-[13.5px] font-medium">Restore from a backup</div>
                <div class="text-[11px] text-text-muted mt-0.5 max-w-[520px]">
                    Replaces what is here with the contents of the file. A copy of the current data is saved first.
                </div>
                <input type="file" name="backup" accept=".zip,application/zip" x-ref="file" class="sr-only"
                       @change="name = $event.target.files[0]?.name ?? null" />
                <div class="flex items-center gap-3.5 mt-3 text-[12px]">
                    <button type="button" @click="$refs.file.click()"
                            class="font-semibold tracking-[0.06em] uppercase text-text-muted hover:text-white text-[11px]">Choose file</button>
                    <span class="text-text-muted truncate" x-text="name ?? 'No file chosen'"></span>
                </div>
                @error('backup') <div class="text-[11px] text-[#ec5c86] mt-2">{{ $message }}</div> @enderror
            </div>
            <div class="shrink-0 flex items-center gap-3.5">
                <button type="button" x-show="name" @click="restore()"
                        class="text-[11.5px] font-bold tracking-[0.08em] uppercase text-red hover:opacity-75">Restore</button>
            </div>
        </div>
    </form>
</div>
