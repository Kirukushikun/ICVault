@php
    // Same field and button treatment the import review cards use — editing a
    // question should feel identical wherever you're doing it.
    $field = 'w-full bg-white/3 border border-border rounded-[8px] px-3 py-2.5 text-[12.5px] text-white focus:outline-none focus:border-red transition-colors';
    $ghost = 'px-[15px] py-[7px] rounded-[7px] border border-border text-[11.5px] font-semibold text-text-muted transition-colors';

    $logo = fn (string $name) => \App\Platform\Support\TechLogo::find($name);

    // Questions carry a little markup. Everything is escaped first, then only
    // complete pairs of these three tags are let back in.
    $rich = function (?string $text) {
        $html = e($text, false);
        foreach (['code', 'strong', 'em'] as $tag) {
            $html = preg_replace("~&lt;{$tag}&gt;(.*?)&lt;/{$tag}&gt;~s", "<{$tag}>$1</{$tag}>", $html);
        }

        return new \Illuminate\Support\HtmlString($html);
    };

    $searching = $search !== '';
    $reading = $book || $everything || $searching;
    $title = $book?->name ?? ($searching ? 'Search results' : 'Every question');

    // Books fill the top shelf first and move down as there are more of them.
    // $free is what's left of the shelf the last one lands on, at full width.
    $shelf = 870;
    $free = $shelf;
    $shelves = 1;
    $books = [];
    foreach ($categories as $category) {
        // Thickness grows with the square root, so a book of 200 doesn't fill a shelf by itself.
        $width = $category->questions_count ? min(104, 40 + (int) round(7 * sqrt($category->questions_count))) : 32;
        // Tall enough for its name, otherwise a little uneven like a real shelf.
        $height = min(204, max([176, 162, 188, 170, 156][$category->id % 5], 88 + 8 * Str::length($category->name)));
        if ($width > $free) {
            $shelves++;
            $free = $shelf;
        }
        $free -= $width;
        $books[] = [$category, $width, $height];
    }

    // Ornaments take the space that's left: beside the last book, then any of the three shelves still empty.
    $ornaments = ['clock', 'trophy', 'plant', 'lamp', 'frame', 'globe', 'stack'];
    $beside = array_splice($ornaments, 0, max(0, min(2, intdiv($free - 60, 150))));
    $below = array_slice(array_chunk($ornaments, 3), 0, max(0, 3 - $shelves));

    // A narrower case needs more shelves for the same books, which leaves fewer for ornaments.
    $emptyAt = function (int $shelf) use ($books) {
        $shelves = 1;
        $free = $shelf;
        foreach ($books as [, $width]) {
            if ($width > $free) {
                $shelves++;
                $free = $shelf;
            }
            $free -= $width;
        }

        return max(0, 3 - $shelves);
    };
    $emptyMedium = $emptyAt(530);
    $emptySmall = $emptyAt(260);

    $leave = $editingId ? 'Discard your changes to this question?' : null;
@endphp

<div class="library flex flex-col">
@verbatim
<style>
.library{--ink:#fff;--paper:#131217;--mute:var(--color-text-muted);--pink:#ec5c86}
.library button{cursor:pointer}
.library button:focus-visible{outline:2px solid var(--color-red);outline-offset:3px}

/* the bookcase: a cornice, three or more long shelves, and feet */
.lb-case{--wood:#2d121f;--floor:#3f2733;--row:258px;position:relative;margin:14px 12px 22px;border:3px solid var(--ink);border-top:0;padding:14px 14px 0;background:var(--wood);container-type:inline-size}
.lb-case::before{content:'';display:block;height:20px;margin:-14px -29px 12px;border:3px solid var(--ink);border-radius:3px;background:var(--floor)}
.lb-case::after{content:'';position:absolute;inset:auto 22px -20px;height:20px;border:solid var(--ink);border-width:0 3px;
  background:linear-gradient(var(--ink),var(--ink)) 0 100%/37px 3px no-repeat,linear-gradient(var(--ink),var(--ink)) 100% 100%/37px 3px no-repeat,linear-gradient(90deg,var(--wood) 34px,var(--ink) 34px 37px,transparent 37px calc(100% - 37px),var(--ink) calc(100% - 37px) calc(100% - 34px),var(--wood) calc(100% - 34px))}
/* Every shelf is the same height, so one repeating background draws them all and books can simply wrap:
   ceiling, back, floor, then the front edge of the board. The last board's lower line is the case's own border. */
.lb-shelves{display:flex;flex-wrap:wrap;align-content:flex-start;min-height:calc(var(--row)*3 + 3px);margin-bottom:-3px;padding:0 20px 0 12px;border:solid var(--ink);border-width:3px 3px 0;
  background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='15' height='258'%3E%3Cg%3E%3Cpath d='M0 0L15 13V223L0 240Z' fill='%231a0a12'/%3E%3Cpath d='M15 13V223' stroke='%23fff' stroke-opacity='.2' stroke-width='3'/%3E%3C/g%3E%3C/svg%3E") 0 0 repeat-y,url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='15' height='258'%3E%3Cg transform='matrix(-1 0 0 1 15 0)'%3E%3Cpath d='M0 0L15 13V223L0 240Z' fill='%231a0a12'/%3E%3Cpath d='M15 13V223' stroke='%23fff' stroke-opacity='.2' stroke-width='3'/%3E%3C/g%3E%3C/svg%3E") 100% 0 repeat-y,
  repeating-linear-gradient(#08070a 0 13px,#060508 13px 14px,#0c0b0f 34px calc(var(--row) - 35px),var(--floor) calc(var(--row) - 35px) calc(var(--row) - 18px),var(--ink) calc(var(--row) - 18px) calc(var(--row) - 15px),var(--wood) calc(var(--row) - 15px) calc(var(--row) - 3px),var(--ink) calc(var(--row) - 3px) var(--row))}
.lb-shelves>li{position:relative;display:flex;align-items:flex-end;justify-content:center;height:var(--row);padding-bottom:25px}
.lb-shelves>li:hover{z-index:3}
.lb-shelves>.lb-orn{flex:1 0 28%}
.lb-shelves>.lb-tail{flex:1 0 110px}
.lb-shelves>.lb-break{flex:0 0 100%;height:0;padding:0}
.lb-prop{flex:none;display:block;height:auto;overflow:visible}
.lb-book{--tint:var(--c);position:relative;display:flex;flex-direction:column;align-items:center;gap:12px;width:var(--w);height:var(--h);padding:26px 0 12px;margin-right:-3px;
  border:3px solid var(--ink);border-radius:2px;background:linear-gradient(color-mix(in srgb,var(--tint) 22%,var(--paper)),color-mix(in srgb,var(--tint) 10%,var(--paper)));
  transform-origin:bottom;transition:transform .22s cubic-bezier(.3,1.3,.6,1),filter .2s}
/* depth: the pages on top and the cover down the side, hidden by any taller neighbour */
.lb-book::before,.lb-book::after{content:'';position:absolute;border:3px solid var(--ink);background:var(--paper)}
.lb-book::before{left:-3px;right:-3px;bottom:calc(100% + 0px);height:15px;border-top-right-radius:3px;transform:skewX(-45deg);transform-origin:bottom;background:repeating-linear-gradient(var(--paper) 0 3px,rgba(255,255,255,.28) 3px 4px)}
.lb-book::after{top:-3px;bottom:-3px;left:100%;width:15px;border-top-right-radius:3px;transform:skewY(-45deg);transform-origin:left}
.lb-book:hover,.lb-book:focus-visible{transform:translateY(-10px)}
.lb-band{position:absolute;left:0;right:0;height:9px;background:var(--tint);border-block:2px solid var(--ink)}
.lb-band.t{top:10px}.lb-band.b{bottom:44px}
.lb-name{flex:1;min-height:0;max-height:calc(100% - 46px);writing-mode:vertical-rl;transform:rotate(180deg);font-family:var(--font-display);font-size:14px;font-weight:700;letter-spacing:.01em;line-height:1.15;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;text-align:center}
.lb-mark{display:grid;place-items:center;height:24px;margin-top:auto}
.lb-mark svg{width:22px;height:22px}
.lb-count{position:absolute;bottom:calc(100% + 18px);left:50%;translate:-30% 0;padding:3px 9px;border-radius:999px;background:var(--ink);color:#111;font-size:10.5px;font-weight:700;white-space:nowrap;opacity:0;transition:opacity .15s;pointer-events:none;z-index:2}
.lb-book:hover .lb-count,.lb-book:focus-visible .lb-count,.lb-hit .lb-count{opacity:1}
.lb-miss{filter:brightness(.32) saturate(.5)}
.lb-all{display:block;margin:34px auto 0;font-size:12.5px;font-weight:600;color:var(--pink)}
.lb-all:hover{text-decoration:underline;text-underline-offset:3px}

/* the open book */
.lb-open{position:relative;display:grid;grid-template-columns:minmax(0,5fr) minmax(0,7fr);border:3px solid var(--ink);border-radius:10px;background:var(--color-card-bg);animation:lb-open .3s cubic-bezier(.2,.8,.3,1)}
/* the stacked pages under the two on show */
.lb-open::after{content:'';position:absolute;inset:auto 10px -11px;height:8px;border:3px solid var(--ink);border-top:0;border-radius:0 0 9px 9px}
@keyframes lb-open{from{opacity:0;transform:perspective(1400px) rotateX(9deg) translateY(14px)}}
.lb-page{min-width:0;padding:26px 28px 24px;display:flex;flex-direction:column}
.lb-page+.lb-page{border-left:2px solid var(--ink);padding-top:60px;background:linear-gradient(90deg,rgba(0,0,0,.38),transparent 44px)}
.lb-page:first-child{background:linear-gradient(270deg,rgba(0,0,0,.38),transparent 44px)}
.lb-title{display:flex;align-items:center;gap:11px;margin-bottom:16px}
.lb-title svg{flex:none;width:24px;height:24px}
.lb-title h2{font-family:var(--font-display);font-size:21px;font-weight:700;line-height:1.15;overflow-wrap:anywhere}
.lb-title small{display:block;margin-top:2px;font-family:var(--font-sans);font-size:11px;font-weight:400;color:var(--mute)}
.lb-list{max-height:56vh;min-height:220px;overflow-y:auto;margin:0 -12px}
.lb-list button{display:grid;grid-template-columns:20px minmax(0,1fr) 8px;gap:8px;align-items:baseline;width:100%;padding:9px 12px;border-radius:8px;text-align:left;font-size:12.5px;line-height:1.5;color:rgba(255,255,255,.68);transition:background .15s,color .15s}
.lb-list button:hover{color:#fff;background:rgba(255,255,255,.04)}
.lb-list button[aria-current=true]{color:#fff;background:rgba(255,255,255,.08)}
.lb-list i{font-style:normal;font-size:10.5px;color:var(--mute);text-align:right}
.lb-list span{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:anywhere}
.lb-dot{width:8px;height:8px;border-radius:50%;background:var(--d)}
.lb-easy{--d:#4fcf95}.lb-medium{--d:#e0a94a}.lb-hard{--d:#ec5c86}.lb-every{--d:#fff}

/* difficulty ribbons hang over the top edge of the right-hand page */
.lb-ribbons{position:absolute;top:-3px;right:26px;display:flex;gap:7px;z-index:1}
.lb-ribbons button{height:36px;padding:0 11px 9px;background:color-mix(in srgb,var(--d) 26%,var(--paper));color:var(--d);font-size:10.5px;font-weight:700;letter-spacing:.04em;clip-path:polygon(0 0,100% 0,100% 100%,50% calc(100% - 8px),0 100%);transition:height .18s}
.lb-ribbons button:hover{height:41px}
.lb-ribbons button[aria-pressed=true]{height:46px;background:var(--d);color:#111}

.lb-meta{display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-bottom:14px;font-size:11px;color:var(--mute)}
.lb-q{font-size:17px;font-weight:500;line-height:1.5;overflow-wrap:anywhere}
.lb-label{margin:20px 0 8px;font-size:10px;font-weight:600;letter-spacing:.16em;text-transform:uppercase;color:var(--mute)}
.lb-options{display:grid;gap:6px}
.lb-options li{display:flex;gap:10px;padding:9px 13px;border:1px solid var(--color-border);border-radius:8px;font-size:13px;line-height:1.5;color:var(--mute);overflow-wrap:anywhere}
.lb-options li.ok{border-color:rgba(46,156,107,.55);background:rgba(46,156,107,.12);color:#fff}
.lb-options li.ok::after{content:'✓';margin-left:auto;font-weight:700;color:#4fcf95}
.lb-answer{padding:11px 14px;border:1px solid rgba(46,156,107,.55);border-radius:8px;background:rgba(46,156,107,.12);font-size:13px;line-height:1.6;white-space:pre-wrap;overflow-wrap:anywhere}
.lb-answer.code{font:12px/1.7 var(--font-mono);white-space:pre;overflow-x:auto}
.lb-why{font-size:13px;line-height:1.65;color:rgba(255,255,255,.75);overflow-wrap:anywhere}
.library code{font:.88em var(--font-mono);padding:2px 6px;border-radius:4px;background:rgba(255,255,255,.09)}
.lb-foot{display:flex;align-items:center;gap:8px;margin-top:auto;padding-top:26px}
.lb-foot .turn{display:flex;align-items:center;gap:4px;margin-left:auto;font-size:11.5px;color:var(--mute)}
.lb-foot .turn button{width:30px;height:30px;border-radius:7px;font-size:15px;color:#fff}
.lb-foot .turn button:hover:not(:disabled){background:rgba(255,255,255,.07)}
.lb-foot .turn button:disabled{opacity:.25;cursor:default}
.lb-empty{grid-column:1/-1;padding:70px 24px;text-align:center;color:var(--mute);font-size:13px}
.lb-empty b{display:block;margin-bottom:5px;font-family:var(--font-display);font-size:18px;color:#fff}

/* Books wrap onto more shelves in a narrow case, so ornaments step aside. */
@container (max-width:820px){.lb-shelves>.lb-tail,.lb-shelves>.lb-not-medium{display:none}}
@container (max-width:520px){.lb-shelves>.lb-not-small,.lb-shelves>.lb-orn:nth-child(3n){display:none}}
@media(max-width:760px){
  .lb-open{grid-template-columns:minmax(0,1fr)}
  .lb-page{padding:58px 20px 20px}
  .lb-page+.lb-page{border-left:0;border-top:2px solid var(--ink);padding-top:22px;background:none}
  .lb-page:first-child{background:none}
  .lb-list{max-height:230px;min-height:0}
  .lb-ribbons{right:16px}
}
/* phones: a narrower case and larger things to tap */
@media(max-width:640px){
  .lb-case{margin:14px 4px 22px;padding:12px 10px 0}
  .lb-case::before{margin:-12px -23px 12px}
  .lb-list button{padding:12px;font-size:14px}
  .lb-list i{font-size:11.5px}
  .lb-q{font-size:18px}
  .lb-options li,.lb-answer,.lb-why{font-size:14.5px}
  .lb-meta{font-size:12px}
  .lb-label{font-size:11px}
  .lb-ribbons{right:12px;gap:5px}
  .lb-ribbons button{padding:0 9px 9px;font-size:11.5px}
  .lb-foot{flex-wrap:wrap}
  .lb-foot .turn{font-size:12.5px}
  .lb-foot .turn button{width:42px;height:42px;font-size:17px}
  .lb-all{font-size:14px;padding:8px 0}
}
</style>
@endverbatim

    <div class="mb-7">
        <div class="text-[10px] font-semibold tracking-[0.25em] uppercase text-red mb-1.5">Question Pool</div>
        <div class="font-display text-[28px] font-bold tracking-wide">Library</div>
        <div class="text-[12.5px] text-text-muted mt-1.5 font-light max-w-[560px]">
            One book per category. The more questions it holds, the thicker it gets.
        </div>
    </div>

    <div class="flex items-center gap-3 mb-8">
        @if ($reading)
            <button type="button" wire:click="closeBook" @if ($leave) wire:confirm="{{ $leave }}" @endif class="{{ $ghost }} shrink-0 hover:text-white hover:border-white/25">← Shelf</button>
        @endif
        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            aria-label="Search questions"
            placeholder="{{ $book ? "Search in {$book->name}…" : 'Search every book…' }}"
            class="flex-1 min-w-0 bg-transparent border border-border rounded-[10px] px-3.5 py-2 text-[12.5px] text-white placeholder:text-text-muted focus:outline-none focus:border-red/50"
        />
    </div>

    @if (! $book && ! $everything)
        <div @class(['lb-case', 'order-1 !mt-14' => $searching]) aria-label="Bookcase" role="group">
            <ul class="lb-shelves">
                @foreach ($books as [$category, $width, $height])
                    @php
                        $shown = $searching ? $category->matches_count : $category->questions_count;
                        $mark = $logo($category->name);
                    @endphp
                    <li wire:key="book-{{ $category->id }}">
                        <button type="button" wire:click="$set('categoryId', '{{ $category->id }}')" title="{{ $category->name }}"
                                aria-label="{{ $category->name }}, {{ $shown }} {{ Str::plural($searching ? 'match' : 'question', $shown) }}"
                                @class(['lb-book', 'lb-hit' => $searching && $shown, 'lb-miss' => $searching && ! $shown])
                                style="--c:{{ $category->color }};--w:{{ $width }}px;--h:{{ $height }}px">
                            <span class="lb-band t"></span>
                            <span class="lb-name">{{ $category->name }}</span>
                            <span class="lb-band b"></span>
                            <span class="lb-mark">
                                @if ($mark)
                                    <svg viewBox="0 0 24 24" fill="{{ $mark['color'] }}" aria-hidden="true"><path d="{{ $mark['path'] }}"/></svg>
                                @else
                                    <x-lucide-book-open aria-hidden="true" />
                                @endif
                            </span>
                            <span class="lb-count">{{ $shown }} {{ Str::plural($searching ? 'match' : 'question', $shown) }}</span>
                        </button>
                    </li>
                @endforeach
                @foreach ($beside as $prop)
                    <li class="lb-tail" aria-hidden="true" wire:key="prop-{{ $prop }}">@include('tools.quiz.library-prop', ['prop' => $prop])</li>
                @endforeach
                @foreach ($below as $row)
                    <li class="lb-break" aria-hidden="true" wire:key="break-{{ $loop->index }}"></li>
                    @foreach ($row as $prop)
                        <li @class(['lb-orn', 'lb-not-medium' => $loop->parent->index >= $emptyMedium, 'lb-not-small' => $loop->parent->index >= $emptySmall]) aria-hidden="true" wire:key="prop-{{ $prop }}">@include('tools.quiz.library-prop', ['prop' => $prop])</li>
                    @endforeach
                @endforeach
            </ul>
        </div>
        @if (! $searching && $tabCounts['all'])
            <button type="button" wire:click="$set('everything', true)" class="lb-all">Open every question at once ({{ $tabCounts['all'] }}) →</button>
        @endif
    @endif

    @if ($reading)
        <section class="lb-open" wire:key="open-{{ $book?->id ?? ($everything ? 'every' : 'search') }}" aria-label="{{ $title }}">
            <div class="lb-ribbons" role="group" aria-label="Difficulty">
                @foreach (['all' => 'All', 'easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'] as $value => $label)
                    <button type="button" wire:click="$set('difficulty', '{{ $value }}')" aria-pressed="{{ $difficulty === $value ? 'true' : 'false' }}"
                            class="{{ $value === 'all' ? 'lb-every' : 'lb-'.$value }}">{{ $label }} {{ $tabCounts[$value] }}</button>
                @endforeach
            </div>

            @if (! $current)
                <div class="lb-empty">
                    @if ($searching || $difficulty !== 'all')
                        <b>No questions match</b>Try another word or ribbon.
                    @else
                        <b>This book is still empty</b>Questions you import into {{ $title }} show up here.
                    @endif
                </div>
            @else
                @php
                    $position = $questions->search(fn ($question) => $question->is($current));
                    $mark = $book ? $logo($book->name) : null;
                @endphp
                <div class="lb-page">
                    <div class="lb-title">
                        @if ($mark)
                            <svg viewBox="0 0 24 24" fill="{{ $mark['color'] }}" aria-hidden="true"><path d="{{ $mark['path'] }}"/></svg>
                        @endif
                        <h2>{{ $title }}<small>{{ $questions->count() }} {{ Str::plural('question', $questions->count()) }}</small></h2>
                    </div>
                    <ol class="lb-list">
                        @foreach ($questions as $question)
                            <li wire:key="question-{{ $question->id }}">
                                <button type="button" wire:click="read({{ $question->id }})" @if ($leave) wire:confirm="{{ $leave }}" @endif
                                        aria-current="{{ $question->is($current) ? 'true' : 'false' }}">
                                    <i>{{ $loop->iteration }}</i><span>{{ $rich($question->prompt) }}</span><b class="lb-dot lb-{{ $question->difficulty->value }}" title="{{ ucfirst($question->difficulty->value) }}"></b>
                                </button>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <div class="lb-page" wire:key="page-{{ $current->id }}-{{ $editingId === $current->id ? 'edit' : 'read' }}">
                    @if ($editingId === $current->id)
                <form wire:submit="updateQuestion">
                    <div class="flex gap-2.5 mb-3.5 max-[560px]:flex-col">
                        <select wire:model="editDifficulty" class="{{ $field }} py-2">
                            @foreach ($difficulties as $d)
                                <option value="{{ $d->value }}">{{ ucfirst($d->value) }}</option>
                            @endforeach
                        </select>
                        <select wire:model="editCategoryId" class="{{ $field }} py-2">
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <x-section-label class="mb-1.5">Question</x-section-label>
                    <textarea wire:model="editPrompt" rows="2" class="{{ $field }} font-semibold text-[13.5px] leading-[1.5] resize-y"></textarea>
                    @error('editPrompt') <div class="text-[11px] text-red mt-1.5">{{ $message }}</div> @enderror

                    @if ($current->type->value === 'multiple_choice')
                        <x-section-label class="mt-3.5 mb-1.5">Options — click to mark the correct one</x-section-label>
                        <div class="flex flex-col gap-1.5">
                            @foreach ($editOptions as $j => $option)
                                @php $isCorrect = $editAnswerIndex === $j; @endphp
                                <div wire:key="edit-option-{{ $j }}"
                                     @class([
                                        'flex items-center gap-2.5 pl-3 pr-2 py-1.5 rounded-[8px] border transition-colors',
                                        'bg-green/10 border-green/50' => $isCorrect,
                                        'bg-white/3 border-border' => ! $isCorrect,
                                     ])>
                                    <button type="button" wire:click="markCorrect({{ $j }})"
                                            title="Mark as the correct answer"
                                            @class([
                                                'w-[18px] h-[18px] rounded-full shrink-0 grid place-items-center text-[11px] font-bold leading-none transition-colors',
                                                'bg-green text-white' => $isCorrect,
                                                'border-[1.5px] border-text-muted hover:border-green' => ! $isCorrect,
                                            ])>{{ $isCorrect ? '✓' : '' }}</button>
                                    <input type="text" wire:model="editOptions.{{ $j }}" placeholder="Option text"
                                           class="flex-1 bg-transparent border-0 py-1 text-[13px] text-white focus:outline-none" />
                                    @if ($isCorrect)
                                        <span class="text-[9.5px] font-bold tracking-[0.1em] uppercase text-[#4fcf95]">Correct</span>
                                    @endif
                                    <button type="button" wire:click="removeOption({{ $j }})" title="Remove this option"
                                            class="w-6 h-6 shrink-0 rounded-[6px] text-text-muted hover:text-red hover:bg-white/5 transition-colors">×</button>
                                </div>
                            @endforeach
                        </div>
                        <button type="button" wire:click="addOption" class="mt-2 text-[11.5px] text-text-muted hover:text-red transition-colors">+ Add option</button>
                        @error('editOptions') <div class="text-[11px] text-red mt-1.5">{{ $message }}</div> @enderror
                    @else
                        <x-section-label class="mt-3.5 mb-1.5">Answer</x-section-label>
                        <textarea wire:model="editAnswer" rows="{{ $current->type->value === 'code' ? 4 : 2 }}"
                                  @class([$field, 'resize-y leading-[1.6]', 'font-mono text-[12px]' => $current->type->value === 'code'])></textarea>
                        @error('editAnswer') <div class="text-[11px] text-red mt-1.5">{{ $message }}</div> @enderror
                    @endif

                    <x-section-label class="mt-3.5 mb-1.5">Explanation</x-section-label>
                    <textarea wire:model="editExplanation" rows="2" placeholder="Optional — worth knowing after answering"
                              class="{{ $field }} text-[12.5px] text-text-muted leading-[1.6] resize-y"></textarea>

                    <div class="flex justify-end gap-2 mt-3.5 pt-3.5 border-t border-border">
                        <button type="button" wire:click="cancelEdit" class="{{ $ghost }} hover:border-red/60 hover:text-red">Cancel</button>
                        <button type="submit" class="{{ $ghost }} hover:border-green/60 hover:text-[#4fcf95]">Save Changes</button>
                    </div>
                </form>
                    @else
                        <div class="lb-meta">
                            <x-difficulty-badge :difficulty="$current->difficulty->value" />
                            <span>{{ ['multiple_choice' => 'Multiple choice', 'fill_blank' => 'Fill in the blank', 'code' => 'Write the code'][$current->type->value] }}{{ $book ? '' : ' · '.$current->category->name }}</span>
                        </div>
                        <div class="lb-q">{{ $rich($current->prompt) }}</div>

                        <div class="lb-label">Answer</div>
                        @if ($current->options_json)
                            <ul class="lb-options">
                                @foreach ($current->options_json as $option)
                                    <li @class(['ok' => $option === $current->answer])>{{ $rich($option) }}</li>
                                @endforeach
                            </ul>
                        @else
                            <div @class(['lb-answer', 'code' => $current->type->value === 'code'])>{{ $current->answer }}</div>
                        @endif

                        @if ($current->explanation)
                            <div class="lb-label">Why</div>
                            <div class="lb-why">{{ $rich($current->explanation) }}</div>
                        @endif

                        <div class="lb-foot">
                            <button type="button" wire:click="editQuestion({{ $current->id }})" class="{{ $ghost }} hover:text-white hover:border-white/25">Edit</button>
                            <button type="button" wire:click="deleteQuestion({{ $current->id }})" wire:confirm="Delete this question? This can't be undone."
                                    class="{{ $ghost }} hover:border-red/60 hover:text-[#ec5c86]">Delete</button>
                            <div class="turn">
                                <button type="button" aria-label="Previous question" @if ($position > 0) wire:click="read({{ $questions[$position - 1]->id }})" @else disabled @endif>‹</button>
                                {{ $position + 1 }} / {{ $questions->count() }}
                                <button type="button" aria-label="Next question" @if ($position < $questions->count() - 1) wire:click="read({{ $questions[$position + 1]->id }})" @else disabled @endif>›</button>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </section>
    @endif

    {{-- Only on the shelf: with a book open or a search running, the page is for reading. --}}
    @unless ($reading)
        @livewire(\App\Tools\Quiz\Livewire\CategoryManager::class)
    @endunless
</div>
