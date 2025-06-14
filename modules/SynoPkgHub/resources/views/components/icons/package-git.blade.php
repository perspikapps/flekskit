@props(['class' => 'w-10 h-10'])

<svg viewBox="0 0 90 90" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['class' => $class]) }}>
    <!-- Box body -->
    <rect x="20" y="30" width="35" height="30" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>
    
    <!-- Box top face (3D effect) -->
    <polygon points="20,30 30,20 65,20 55,30" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>
    
    <!-- Box right face (3D effect) -->
    <polygon points="55,30 65,20 65,50 55,60" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>
    
    <!-- Package tape - vertical strip continuing on top and front faces -->
    <line x1="37.5" y1="30" x2="47.5" y2="20" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
    <line x1="37.5" y1="30" x2="37.5" y2="60" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
    
    <!-- Git logo shipping tag -->
    <g>
      <!-- Tag string -->
      <line x1="30" y1="30" x2="30" y2="35" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
      <!-- Git logo scaled down and centered -->
      <g transform="translate(25, 35) scale(0.04)">
        <path d="M251.172 116.594L139.4 4.828c-6.433-6.437-16.873-6.437-23.314 0l-23.21 23.21 29.443 29.443c6.842-2.312 14.688-.761 20.142 4.693 5.48 5.489 7.02 13.402 4.652 20.266l28.375 28.376c6.865-2.365 14.786-.835 20.269 4.657 7.663 7.66 7.663 20.075 0 27.74-7.665 7.666-20.08 7.666-27.749 0-5.764-5.77-7.188-14.235-4.27-21.336l-26.462-26.462-.003 69.637a19.82 19.82 0 0 1 5.188 3.71c7.663 7.66 7.663 20.076 0 27.747-7.665 7.662-20.086 7.662-27.74 0-7.663-7.671-7.663-20.086 0-27.746a19.654 19.654 0 0 1 6.421-4.281V94.196a19.378 19.378 0 0 1-6.421-4.281c-5.806-5.798-7.202-14.317-4.227-21.446L81.47 39.442l-76.64 76.635c-6.44 6.443-6.44 16.884 0 23.322l111.774 111.768c6.435 6.438 16.873 6.438 23.316 0l111.251-111.249c6.438-6.44 6.438-16.887 0-23.324" fill="currentColor"/>
      </g>
    </g>
    
    <!-- Motion lines - Left side -->
    <line x1="5" y1="25" x2="15" y2="25" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
    <line x1="7" y1="35" x2="17" y2="35" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
    <line x1="3" y1="45" x2="13" y2="45" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
    
    <!-- Motion lines - Right side -->
    
    <line x1="72" y1="35" x2="82" y2="35" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
    <line x1="70" y1="45" x2="80" y2="45" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
    <line x1="73" y1="55" x2="83" y2="55" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
    
    <!-- Motion lines - Top side (horizontal) -->
    <line x1="40" y1="8" x2="50" y2="8" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
    
    <!-- Motion lines - Bottom side (horizontal) -->
    <line x1="25" y1="75" x2="35" y2="75" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
    
</svg>
