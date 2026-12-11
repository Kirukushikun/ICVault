{{-- $badges: technology names. Logos alone, or with their names when $named. A technology without a logo shows its name. --}}
@php
  $items = collect($badges)->map(fn ($name) => ['name' => $name, 'logo' => \App\Platform\Support\TechLogo::find($name)]);

  // Without names, two technologies sharing a logo would look like a repeat.
  if (! ($named ?? false)) {
      $items = $items->groupBy(fn ($item) => $item['logo']['slug'] ?? $item['name'])
          ->map(fn ($same) => [...$same[0], 'name' => $same->pluck('name')->join(', ')]);
  }
@endphp
@if ($badges)
  <ul class="sv-badges" aria-label="Technologies">
    @foreach ($items as ['name' => $name, 'logo' => $logo])
      @if (! $logo)
        <li>{{ $name }}</li>
      @elseif ($named ?? false)
        <li class="sv-named"><svg viewBox="0 0 24 24" fill="{{ $logo['color'] }}" aria-hidden="true"><path d="{{ $logo['path'] }}"/></svg>{{ $name }}</li>
      @else
        <li class="sv-logo" title="{{ $name }}"><svg viewBox="0 0 24 24" fill="{{ $logo['color'] }}" role="img" aria-label="{{ $name }}"><path d="{{ $logo['path'] }}"/></svg></li>
      @endif
    @endforeach
  </ul>
@endif
