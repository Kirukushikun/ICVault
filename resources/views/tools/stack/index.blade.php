<div class="stack-vault">
@include('tools.stack.styles')

<div class="mb-7">
  <div class="text-[10px] font-semibold tracking-[0.25em] uppercase text-red mb-1.5">Stack Vault</div>
  <div class="font-display text-[28px] font-bold tracking-wide">My Stack, Surface to Metal</div>
  <div class="text-[12.5px] text-text-muted mt-1.5 font-light max-w-[620px]">
    The plan first, then every layer you build on, from what people see down to what it runs on.
  </div>
</div>

{{-- The journey: stages zigzag down the column. Planning is 00, centred as the start, so the layers count from 01 on the left. --}}
@foreach ($stages as $stage)
  @unless ($loop->first)
    <svg class="sv-trail" viewBox="0 0 984 64" aria-hidden="true">@if ($loop->index === 1)<path d="M492 2C492 46 104 2 104 50"/>@else<path d="M302 6C540 26 880 -24 880 48" @if ($loop->index % 2) transform="matrix(-1 0 0 1 984 0)" @endif/>@endif</svg>
  @endunless
  <section class="sv-stage {{ $loop->first ? 'is-center' : ($loop->index % 2 ? 'is-left' : 'is-right') }}">
    <a href="{{ route('stack.show', $stage) }}" wire:navigate class="sv-art" tabindex="-1" aria-hidden="true">@include('tools.stack.art.'.$stage->icon)</a>
    <div class="sv-copy">
      <div class="sv-no">{{ sprintf('%02d', $loop->index) }}</div>
      <h2><a href="{{ route('stack.show', $stage) }}" wire:navigate>{{ $stage->name }}</a></h2>
      <p>{{ $stage->about() }}</p>
      @include('tools.stack.badges', ['badges' => $stage->technologies()])
      <a href="{{ route('stack.show', $stage) }}" wire:navigate class="sv-open">{{ $stage->playbooks_count ? $stage->playbooks_count.' '.Str::plural('playbook', $stage->playbooks_count) : 'Add playbooks' }} →</a>
    </div>
  </section>
@endforeach
</div>
