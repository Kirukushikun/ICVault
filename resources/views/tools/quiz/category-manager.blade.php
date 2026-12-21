<div>
    {{-- Categories --}}
    <div class="mt-12 mb-2">
        <div class="flex items-center gap-3.5 text-[9.5px] font-bold tracking-[0.22em] uppercase text-white/28 mb-5.5 after:content-[''] after:flex-1 after:h-px after:bg-border">Categories</div>

        <div class="flex flex-col gap-1.5 mb-4">
            @forelse ($categories as $category)
                <div class="flex items-center gap-3 py-2 px-3 rounded-lg border border-white/5" wire:key="category-{{ $category->id }}">
                    <span class="w-3 h-3 rounded-full shrink-0" style="background:{{ $category->color }}"></span>
                    <span class="text-[13px] font-medium flex-1">{{ $category->name }}</span>
                    <span class="text-[11px] text-text-muted">{{ $category->questions_count }} question{{ $category->questions_count === 1 ? '' : 's' }}</span>
                    <button
                        wire:click="deleteCategory({{ $category->id }})"
                        wire:confirm="Delete '{{ $category->name }}'?{{ $category->questions_count ? ' This also deletes its '.$category->questions_count.' question(s).' : '' }}"
                        class="text-[11px] text-red/70 hover:text-red shrink-0"
                    >Delete</button>
                </div>
            @empty
                <div class="text-[12px] text-text-muted">No categories yet.</div>
            @endforelse
        </div>

        <form wire:submit="addCategory" class="flex items-center gap-2.5 flex-wrap">
            <input type="color" wire:model="newCategoryColor" class="w-9 h-9 rounded-lg border border-border bg-transparent cursor-pointer p-0.5" />
            <input type="text" wire:model="newCategoryName" placeholder="New category name…"
                   class="flex-1 min-w-[180px] bg-transparent border border-border rounded-lg px-3.5 py-2 text-[12.5px] text-white placeholder:text-text-muted focus:outline-none focus:border-red/50" />
            <button type="submit" class="shrink-0 text-[11px] font-bold tracking-[0.09em] uppercase px-4 py-2 rounded-lg border-[1.5px] border-red/45 bg-red/13 text-[#ec5c86] hover:border-red hover:bg-red/28 hover:text-white transition-colors">Add Category</button>
        </form>
        @error('newCategoryName') <div class="text-[11px] text-[#ec5c86] mt-2">{{ $message }}</div> @enderror
        @error('newCategoryColor') <div class="text-[11px] text-[#ec5c86] mt-2">{{ $message }}</div> @enderror
    </div>
</div>
