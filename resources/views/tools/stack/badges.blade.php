@if ($badges)
  <ul class="sv-badges" aria-label="Technologies">
    @foreach ($badges as $badge)
      <li>{{ $badge }}</li>
    @endforeach
  </ul>
@endif
