<?php

namespace App\Tools\Lab\Livewire;

use App\Tools\Lab\Models\StemSong;
use App\Tools\Lab\Services\StemSongStore;
use Livewire\Attributes\On;
use Livewire\Component;

/** What Stem Splitter's saved songs take on the server, under its section on the Settings page. */
class StemStorage extends Component
{
    /** The bar follows the cap set above it. */
    #[On('setting-saved')]
    public function refresh(): void {}

    public function remove(int $id, StemSongStore $store): void
    {
        $store->delete(StemSong::where('user_id', auth()->id())->findOrFail($id));

        $this->dispatch('toast', message: 'Removed from the server.');
    }

    public function render(StemSongStore $store)
    {
        return view('tools.lab.stem-storage', [
            'used' => $store->used(),
            'cap' => $store->cap(),
            'room' => max(0, $store->diskFree() - StemSongStore::DISK_RESERVE_BYTES),
            'songs' => StemSong::where('user_id', auth()->id())->whereNotNull('ready_at')
                ->orderByDesc('bytes')->get(['id', 'title', 'artist', 'bytes']),
        ]);
    }
}
