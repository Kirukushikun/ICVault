<div>
    {{-- Danger Zone --}}
    <div class="mb-10">
        <div class="flex items-center gap-3.5 text-[9.5px] font-bold tracking-[0.22em] uppercase text-white/28 mb-5.5 after:content-[''] after:flex-1 after:h-px after:bg-border">Danger Zone</div>

        <div class="flex items-center gap-4 py-3.5 border-b border-white/5 max-[560px]:flex-wrap max-[560px]:gap-3">
            <div class="flex-1 max-[560px]:basis-full">
                <div class="text-[13.5px] font-medium">Reset Streak</div>
                <div class="text-[11px] text-text-muted">Set your current streak back to zero. This can't be undone.</div>
            </div>
            <button wire:click="resetStreak" wire:confirm="Reset your current streak to zero?" class="shrink-0 text-[11px] font-bold tracking-[0.09em] uppercase px-4 py-2 rounded-lg border-[1.5px] border-red/30 bg-red/8 text-red/75 hover:border-red/65 hover:bg-red/18 hover:text-[#ec5c86] transition-colors">Reset Streak</button>
        </div>
        <div class="flex flex-col gap-0 py-3.5 border-b border-white/5">
            <div class="flex items-center gap-4 max-[560px]:flex-wrap max-[560px]:gap-3">
                <div class="flex-1 max-[560px]:basis-full">
                    <div class="text-[13.5px] font-medium">Clear Progress Data</div>
                    <div class="text-[11px] text-text-muted">Wipe all mastery scores and session history across every category — {{ $attemptCount }} attempt(s) across {{ $sessionCount }} session(s).</div>
                </div>
                <button wire:click="startClearConfirm" class="shrink-0 text-[11px] font-bold tracking-[0.09em] uppercase px-4 py-2 rounded-lg border-[1.5px] border-red/30 bg-red/8 text-red/75 hover:border-red/65 hover:bg-red/18 hover:text-[#ec5c86] transition-colors">Clear Progress</button>
            </div>
            @if ($confirmingClear)
                <div class="v-overlay" wire:keydown.escape.window="cancelClearConfirm" wire:click.self="cancelClearConfirm">
                    <div class="v-modal" role="dialog" aria-modal="true" aria-labelledby="clearConfirmTextTitle">
                        <form class="v-body" wire:submit="confirmClear">
                            <h2 id="clearConfirmTextTitle">Clear all progress?</h2>
                            <p>Every mastery score and the whole session history are wiped. This can't be undone.</p>
                            <input type="text" wire:model="clearConfirmText" placeholder="Type RESET to confirm" autocomplete="off" x-init="$el.focus()" class="v-input" />
                            @error('clearConfirmText') <p class="!text-[#ec5c86]">{{ $message }}</p> @enderror
                            <div class="v-acts">
                                <button type="button" wire:click="cancelClearConfirm" class="v-btn">Cancel</button>
                                <button type="submit" class="v-btn primary">Confirm</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
        <div class="flex flex-col gap-0 py-3.5">
            <div class="flex items-center gap-4 max-[560px]:flex-wrap max-[560px]:gap-3">
                <div class="flex-1 max-[560px]:basis-full">
                    <div class="text-[13.5px] font-medium">Delete All Questions</div>
                    <div class="text-[11px] text-text-muted">Remove every card from the question pool — {{ $questionCount }} question(s). Your vault will be empty.</div>
                </div>
                <button wire:click="startDeleteConfirm" class="shrink-0 text-[11px] font-bold tracking-[0.09em] uppercase px-4 py-2 rounded-lg border-[1.5px] border-red/45 bg-red/13 text-[#ec5c86] hover:border-red hover:bg-red/28 hover:text-white transition-colors">Delete All</button>
            </div>
            @if ($confirmingDelete)
                <div class="v-overlay" wire:keydown.escape.window="cancelDeleteConfirm" wire:click.self="cancelDeleteConfirm">
                    <div class="v-modal" role="dialog" aria-modal="true" aria-labelledby="deleteConfirmTextTitle">
                        <form class="v-body" wire:submit="confirmDelete">
                            <h2 id="deleteConfirmTextTitle">Delete all questions?</h2>
                            <p>Every question in the pool is removed. This can't be undone.</p>
                            <input type="text" wire:model="deleteConfirmText" placeholder="Type DELETE to confirm" autocomplete="off" x-init="$el.focus()" class="v-input" />
                            @error('deleteConfirmText') <p class="!text-[#ec5c86]">{{ $message }}</p> @enderror
                            <div class="v-acts">
                                <button type="button" wire:click="cancelDeleteConfirm" class="v-btn">Cancel</button>
                                <button type="submit" class="v-btn primary">Confirm</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
