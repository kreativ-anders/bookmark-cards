<?php
/**
 * Brand mark "Fan": three cards at ±8° (front and middle in currentColor, back card in --signal petrol).
 * The masks cut the gaps between the cards, so the mark works on every background.
 * Decorative – the surrounding link carries the accessible name.
 * Master file: assets/images/logo.svg. Keep in sync with offline.html.
 */
?>
<svg class="logo" viewBox="0 0 64 64" aria-hidden="true" focusable="false">
  <defs>
    <mask id="logo-fan-back" maskUnits="userSpaceOnUse" x="0" y="0" width="64" height="64">
      <rect width="64" height="64" fill="#fff"/>
      <rect x="10.5" y="9.5" width="41" height="31" rx="7.5" transform="rotate(-2 31 25)" fill="#000"/>
      <rect x="19" y="22" width="42" height="32" rx="8" transform="rotate(4.8 40 38)" fill="#000"/>
    </mask>
    <mask id="logo-fan-mid" maskUnits="userSpaceOnUse" x="0" y="0" width="64" height="64">
      <rect width="64" height="64" fill="#fff"/>
      <rect x="19" y="22" width="42" height="32" rx="8" transform="rotate(4.8 40 38)" fill="#000"/>
    </mask>
  </defs>
  <rect x="4" y="17" width="38" height="28" rx="6" transform="rotate(-8 23 31)" style="fill: var(--signal, #0b6b64)" mask="url(#logo-fan-back)"/>
  <rect x="12" y="11" width="38" height="28" rx="6" transform="rotate(-2 31 25)" fill="currentColor" fill-opacity=".22" mask="url(#logo-fan-mid)"/>
  <g transform="rotate(4.8 40 38)" fill="currentColor"><path d="M27 24H53A6 6 0 0 1 59 30V31H21V30A6 6 0 0 1 27 24Z"/><path d="M21 33.5H59V46A6 6 0 0 1 53 52H27A6 6 0 0 1 21 46Z"/></g>
</svg>
