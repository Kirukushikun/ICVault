{{-- Outlined isometric canvas with a brush jar in front of its lower corner, facing left. Mirrors the window and card in frontend. Outer shapes are stroked at 9, inner details at 6.5. Pink marks the paint and the curve point being edited. --}}
<svg class="sv-faces-left" viewBox="470 32 660 694" fill="var(--art-fill)" stroke="var(--art-line)" stroke-width="9" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">
  <!-- canvas -->
  <path d="M600 60L628 46L1118 180L1090 194Z"/>
  <path d="M1090 194L1118 180L1118 694L1090 708Z"/>
  <path d="M600 60L1090 194L1090 708L600 574Z"/>
  <g stroke-width="6.5" transform="matrix(1 .273 0 1 600 60)">
    <rect x="38" y="38" width="414" height="438"/>
    <!-- pen-tool curve -->
    <path d="M115 130H375" fill="none"/>
    <path class="sv-m-curve" pathLength="1" d="M115 366C115 226 165 130 245 130S375 226 375 366" fill="none"/>
    <path d="M225 110h40v40h-40z" fill="var(--pink)"/>
    <path d="M95 346h40v40h-40zM355 346h40v40h-40z"/>
    <circle cx="115" cy="130" r="15" fill="var(--art-line)" stroke="none"/><circle cx="375" cy="130" r="15" fill="var(--art-line)" stroke="none"/>
  </g>
  <!-- brush jar: each brush is drawn upright from its foot, then tilted -->
  <ellipse cx="600" cy="473" rx="65" ry="29"/>
  <g stroke-width="6.5">
    <g transform="translate(574 484) rotate(-13)"><g class="sv-m-brush">
      <path d="M-5 0L-11 -84 -8 -112H8L11 -84 5 0Z"/>
      <path d="M-9 -112L-14 -156H14L9 -112Z"/>
      <path d="M-14 -156C-30 -194 -14 -222 6 -262C14 -226 30 -192 14 -156Z"/>
      <path d="M-18 -202C-12 -224 -4 -240 6 -262C10 -242 18 -222 20 -200Q8 -188 0 -200T-18 -202Z" fill="var(--pink)"/>
    </g></g>
    <g transform="translate(626 486) rotate(9)"><g class="sv-m-brush" style="--i:1">
      <path d="M-6 0L-12 -70 -9 -98H9L12 -70 6 0Z"/>
      <path d="M-10 -98L-27 -136H27L10 -98Z"/>
      <path d="M-27 -136L-29 -212 29 -222 27 -136Z"/>
      <path d="M-28 -182L-29 -212 29 -222 28 -184Q14 -170 0 -182T-28 -182Z" fill="var(--pink)"/>
    </g></g>
  </g>
  <path d="M535 473V620.5A65 29 0 0 0 665 620.5V473A65 29 0 0 1 535 473Z"/>
  <path d="M535 523A65 29 0 0 0 665 523" fill="none" stroke-width="6.5"/>
</svg>
