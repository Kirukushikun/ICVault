{{-- One ornament for the Library's bookcase, drawn like the Stack Vault illustrations: white outline, one pink part. --}}
@php
    [$width, $height] = ['lamp' => [112, 168], 'plant' => [82, 110], 'globe' => [104, 142], 'stack' => [112, 64], 'clock' => [66, 80], 'trophy' => [72, 92], 'frame' => [96, 76]][$prop];
@endphp
<svg class="lb-prop" viewBox="0 0 {{ $width }} {{ $height }}" style="width:{{ $width }}px" fill="var(--paper)" stroke="var(--ink)" stroke-width="2.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">
@switch($prop)
    @case('lamp')
        <defs><linearGradient id="lbLight" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ec5c86" stop-opacity=".5"/><stop offset="1" stop-color="#ec5c86" stop-opacity="0"/></linearGradient></defs>
        <path d="M6 70L-34 168H66L48 60Z" fill="url(#lbLight)" stroke="none"/>
        <path d="M84 156L98 90L50 34" fill="none" stroke-width="8"/>
        <path d="M84 156L98 90L50 34" fill="none" stroke="var(--paper)" stroke-width="2.6"/>
        <circle cx="98" cy="90" r="6"/>
        <path d="M58 160Q58 150 84 150T110 160V166H58Z"/>
        <ellipse cx="27" cy="67" rx="12" ry="9" fill="#ec5c86"/>
        <path d="M34 24L57 39L49 62Q28 58 5 71Q8 41 34 24Z"/>
        <circle cx="48" cy="31" r="5.5"/>
        @break
    @case('plant')
        <path d="M41 60C41 38 27 24 8 20C9 42 21 55 41 60Z"/>
        <path d="M41 60C41 38 55 24 74 20C73 42 61 55 41 60Z"/>
        <path d="M41 60C29 42 31 18 41 3C51 18 53 42 41 60ZM41 60V24" />
        <path d="M18 70H64L58 108H24Z" fill="#ec5c86"/>
        <rect x="13" y="59" width="56" height="13" rx="2"/>
        @break
    @case('globe')
        <path d="M52 5A50 50 0 0 1 52 107" fill="none"/>
        <path d="M52 107V124"/>
        <path d="M26 126H78L84 140H20Z"/>
        <circle cx="52" cy="56" r="41"/>
        <path d="M28 36Q40 20 54 27T60 47Q50 52 46 62Q32 58 28 36ZM64 66Q78 60 82 70Q76 86 64 86Z" fill="#ec5c86" stroke-width="2"/>
        <path d="M52 15C30 34 30 78 52 97M52 15C74 34 74 78 52 97M11 56H93" fill="none" stroke-width="1.8"/>
        @break
    @case('stack')
        <path d="M3 43H108V62H3ZM12 23H100V43H12ZM6 4H92V23H6Z"/>
        <path d="M12 23H34V43H12Z" fill="#ec5c86"/>
        <path d="M84 43V62M76 4V23M70 4V23" fill="none" stroke-width="2"/>
        @break
    @case('clock')
        <path d="M18 63L10 78M48 63L56 78M13 14L22 6M53 14L44 6" fill="none"/>
        <circle cx="33" cy="39" r="29"/>
        <path d="M33 39V21" fill="none"/>
        <path d="M33 39L45 46" fill="none" stroke="#ec5c86"/>
        @break
    @case('trophy')
        <path d="M18 14H5C5 32 12 38 21 40M54 14H67C67 32 60 38 51 40" fill="none"/>
        <path d="M18 5H54V32C54 49 46 57 36 57S18 49 18 32Z"/>
        <path d="M36 15L39.500 23 48 24 42 30 43.500 38 36 34 28.500 38 30 30 24 24 32.500 23Z" fill="#ec5c86" stroke-width="1.8"/>
        <path d="M36 57V72M20 72H52V90H20Z"/>
        @break
    @case('frame')
        <rect x="3" y="3" width="90" height="71"/>
        <rect x="14" y="14" width="68" height="49" stroke-width="2"/>
        <circle cx="64" cy="28" r="6" fill="#ec5c86" stroke="none"/>
        <path d="M14 56L34 34L48 49L58 40L82 60" fill="none" stroke-width="2"/>
        @break
@endswitch
</svg>
