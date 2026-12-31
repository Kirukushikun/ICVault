<div>
    {{-- Question pool file --}}
    <div class="mt-12 mb-2">
        <div class="flex items-center gap-3.5 text-[9.5px] font-bold tracking-[0.22em] uppercase text-white/28 mb-5.5 after:content-[''] after:flex-1 after:h-px after:bg-border">Question Pool File</div>

        <div class="flex flex-col items-start gap-0 pb-5.5">
            <div class="flex items-center gap-4 w-full mb-2.5">
                <div class="w-7 flex justify-center opacity-75"><x-lucide-download class="w-[18px] h-[18px]" /></div>
                <div class="flex-1">
                    <div class="text-[13.5px] font-medium">Export Pool</div>
                    <div class="text-[11px] text-text-muted">Download your question pool as JSON — doubles as a portable backup</div>
                </div>
            </div>
            <div class="flex gap-2.5 flex-wrap ml-11 max-[560px]:ml-0 mb-4">
                <span class="text-[11px] text-text-muted"><strong class="text-white font-semibold">{{ $questionCount }}</strong> questions</span>
                <span class="text-[11px] text-text-muted before:content-['·'] before:opacity-30 before:mr-1.5"><strong class="text-white font-semibold">{{ $categoryCount }}</strong> categories</span>
                <span class="text-[11px] text-text-muted before:content-['·'] before:opacity-30 before:mr-1.5"><strong class="text-white font-semibold">{{ $sessionCount }}</strong> sessions</span>
                <span class="text-[11px] text-text-muted before:content-['·'] before:opacity-30 before:mr-1.5"><strong class="text-white font-semibold">{{ $avgRecall }}%</strong> avg recall</span>
            </div>
            <div class="flex gap-2.5 flex-wrap ml-11 max-[560px]:ml-0">
                <button wire:click="exportJson" class="flex items-center gap-2 px-4 py-2 rounded-lg border border-white/10 bg-white/3 text-xs font-semibold text-text-muted hover:border-cyan-400/35 hover:bg-cyan-400/5 hover:text-white transition-colors">
                    <span class="text-[9px] font-bold tracking-[0.1em] px-1.5 py-0.5 rounded bg-cyan-400/14 text-cyan-400">JSON</span> Full Backup
                </button>
                <button wire:click="exportCsv" class="flex items-center gap-2 px-4 py-2 rounded-lg border border-white/10 bg-white/3 text-xs font-semibold text-text-muted hover:border-green/35 hover:bg-green/5 hover:text-white transition-colors">
                    <span class="text-[9px] font-bold tracking-[0.1em] px-1.5 py-0.5 rounded bg-green/14 text-[#4fcf95]">CSV</span> Questions Only
                </button>
                <button wire:click="exportMarkdown" class="flex items-center gap-2 px-4 py-2 rounded-lg border border-white/10 bg-white/3 text-xs font-semibold text-text-muted hover:border-red/35 hover:bg-red/5 hover:text-[#ec5c86] transition-colors">
                    <span class="text-[9px] font-bold tracking-[0.1em] px-1.5 py-0.5 rounded bg-red/14 text-[#ec5c86]">.md</span> Obsidian Format
                </button>
            </div>
        </div>

        <div class="flex flex-col items-start gap-0">
            <div class="flex items-center gap-4 w-full mb-2.5">
                <div class="w-7 flex justify-center opacity-75"><x-lucide-folder-open class="w-[18px] h-[18px]" /></div>
                <div class="flex-1">
                    <div class="text-[13.5px] font-medium">Import / Restore</div>
                    <div class="text-[11px] text-text-muted">Upload a previous vault export or import questions from another format</div>
                </div>
            </div>

            <label class="flex flex-col items-center gap-1 w-full mt-1 border-[1.5px] border-dashed border-white/10 rounded-xl p-[22px_20px] text-center cursor-pointer relative hover:border-red/35 hover:bg-red/3 transition-colors">
                <input type="file" accept=".json" wire:model="importFile" class="absolute inset-0 opacity-0 cursor-pointer" />
                <div class="text-[13px] font-medium">Drop a backup file or click to browse</div>
                <div class="text-[11px] text-text-muted">Accepts .json (full vault export)</div>
                <div class="flex justify-center gap-1.5 mt-2.5">
                    <span class="text-[9.5px] font-bold tracking-[0.1em] px-2.5 py-1 rounded-full bg-cyan-400/14 text-cyan-400">.json</span>
                </div>
            </label>
            @error('importFile') <div class="text-[11px] text-[#ec5c86] mt-2 ml-11 max-[560px]:ml-0">{{ $message }}</div> @enderror

            @if ($importFile)
                <div class="flex items-center gap-2.5 mt-2.5 ml-11 max-[560px]:ml-0 px-3.5 py-2 rounded-lg bg-red/6 border border-red/20 text-xs w-fit">
                    <x-lucide-file-text class="w-3.5 h-3.5" />
                    <span class="font-medium">{{ $importFile->getClientOriginalName() }}</span>
                    <button wire:click="$set('importFile', null)" class="text-text-muted hover:text-[#ec5c86] ml-1"><x-lucide-x class="w-3.5 h-3.5" /></button>
                </div>
            @endif

            <div class="flex items-center flex-wrap gap-x-4 gap-y-3 mt-3.5">
                <span class="text-[11px] text-text-muted">On conflict:</span>
                <div class="flex gap-3.5">
                    <label class="flex items-center gap-1.5 text-xs cursor-pointer max-[640px]:py-2" :class="$wire.importMode === 'merge' ? 'text-white' : 'text-text-muted'">
                        <input type="radio" wire:model="importMode" value="merge" class="hidden" />
                        <span class="w-[13px] h-[13px] rounded-full border-[1.5px] flex items-center justify-center" :class="$wire.importMode === 'merge' ? 'border-red' : 'border-white/20'">
                            <span x-show="$wire.importMode === 'merge'" class="w-[5px] h-[5px] rounded-full bg-red"></span>
                        </span>
                        Merge
                    </label>
                    <label class="flex items-center gap-1.5 text-xs cursor-pointer max-[640px]:py-2" :class="$wire.importMode === 'replace' ? 'text-white' : 'text-text-muted'">
                        <input type="radio" wire:model="importMode" value="replace" class="hidden" />
                        <span class="w-[13px] h-[13px] rounded-full border-[1.5px] flex items-center justify-center" :class="$wire.importMode === 'replace' ? 'border-red' : 'border-white/20'">
                            <span x-show="$wire.importMode === 'replace'" class="w-[5px] h-[5px] rounded-full bg-red"></span>
                        </span>
                        Replace All
                    </label>
                </div>
                <button wire:click="runImport" :disabled="!$wire.importFile"
                        class="ml-auto shrink-0 text-[11px] font-bold tracking-[0.09em] uppercase px-4.5 py-2 rounded-lg border-[1.5px] transition-all"
                        :class="$wire.importFile ? 'text-white border-red/55 bg-red/18 hover:bg-red/28 hover:border-red/75 cursor-pointer' : 'text-white/30 border-white/8 bg-white/3 pointer-events-none'">
                    Import
                </button>
            </div>
        </div>
    </div>
</div>
