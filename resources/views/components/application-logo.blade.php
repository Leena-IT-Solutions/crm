<svg viewBox="0 0 1024 1024" fill="none" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['aria-hidden' => 'true']) }}>
  <defs>
    <linearGradient id="crmBrandBg" x1="64" y1="48" x2="960" y2="984" gradientUnits="userSpaceOnUse">
      <stop offset="0%" stop-color="#6366F1"/>
      <stop offset="50%" stop-color="#4338CA"/>
      <stop offset="100%" stop-color="#1E1B4B"/>
    </linearGradient>
    <radialGradient id="crmBrandGlow" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(220 190) rotate(45) scale(560)">
      <stop offset="0%" stop-color="#A5B4FC" stop-opacity="0.32"/>
      <stop offset="100%" stop-color="#A5B4FC" stop-opacity="0"/>
    </radialGradient>
    <linearGradient id="crmBrandArrow" x1="478" y1="544" x2="770" y2="252" gradientUnits="userSpaceOnUse">
      <stop offset="0%" stop-color="#10B981"/>
      <stop offset="100%" stop-color="#5EEAB6"/>
    </linearGradient>
  </defs>
  <rect width="1024" height="1024" rx="230" fill="url(#crmBrandBg)"/>
  <rect width="1024" height="1024" rx="230" fill="url(#crmBrandGlow)"/>
  <g>
    <path d="M 638.5 688.5 A 216.0 216.0 0 1 1 459.2 328.8"
          stroke="#FFFFFF" stroke-width="70.0" stroke-linecap="round"/>
    <circle cx="638.5" cy="688.5" r="55.0" fill="#FFFFFF"/>
    <circle cx="275.0" cy="617.9" r="55.0" fill="#FFFFFF"/>
    <circle cx="459.2" cy="328.8" r="55.0" fill="#FFFFFF"/>
  </g>
  <g>
    <circle cx="478.0" cy="544.0" r="46.0" fill="url(#crmBrandArrow)"/>
    <path d="M 478.0 544.0 L 770.0 252.0"
          stroke="url(#crmBrandArrow)" stroke-width="66.0" stroke-linecap="round"/>
    <path d="M 612.0 252.0 L 770.0 252.0 L 770.0 410.0"
          stroke="url(#crmBrandArrow)" stroke-width="66.0" stroke-linecap="round" stroke-linejoin="round"/>
  </g>
</svg>
