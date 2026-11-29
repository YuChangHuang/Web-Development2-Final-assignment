<template>
  <div class="measure-guide">
    <figure class="mb-3">
      <svg viewBox="0 0 220 260" role="img" aria-labelledby="mg-inseam-title" class="w-100">
        <title id="mg-inseam-title">Measuring inseam: stand against a wall with a book pulled up between your legs, and measure from the floor to the top of the book.</title>
        <!-- wall and floor -->
        <line x1="40" y1="10" x2="40" y2="240" class="mg-wall" />
        <line x1="20" y1="240" x2="210" y2="240" class="mg-wall" />
        <!-- person, front view, back to the wall -->
        <circle cx="110" cy="38" r="16" class="mg-body" />
        <path d="M110 54 L110 62 M84 66 Q110 58 136 66 L132 132 L88 132 Z" class="mg-body" />
        <path d="M84 68 L72 128 M136 68 L148 128" class="mg-body" />
        <path d="M92 132 L96 238 M128 132 L124 238" class="mg-body" />
        <path d="M110 140 L104 238 M110 140 L116 238" class="mg-body" />
        <!-- book -->
        <rect x="92" y="128" width="36" height="12" rx="1" class="mg-book" />
        <!-- mark on wall -->
        <line x1="40" y1="128" x2="92" y2="128" class="mg-dash" />
        <!-- measurement arrow -->
        <line x1="28" y1="131" x2="28" y2="237" class="mg-arrow" marker-start="url(#mg-head)" marker-end="url(#mg-head)" />
        <text x="12" y="190" class="mg-label" transform="rotate(-90 12 190)">Inseam</text>
        <!-- height arrow -->
        <line x1="186" y1="25" x2="186" y2="237" class="mg-arrow" marker-start="url(#mg-head)" marker-end="url(#mg-head)" />
        <line x1="126" y1="22" x2="194" y2="22" class="mg-dash" />
        <text x="200" y="140" class="mg-label" transform="rotate(90 200 140)">Height</text>
        <defs>
          <marker id="mg-head" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
            <path d="M0 0 L10 5 L0 10 Z" class="mg-head" />
          </marker>
        </defs>
      </svg>
      <figcaption class="small text-secondary">Inseam: book spine up, pulled up firmly like a saddle. Floor to the top of the book.</figcaption>
    </figure>
    <figure class="mb-0">
      <svg viewBox="0 0 260 150" role="img" aria-labelledby="mg-arm-title" class="w-100">
        <title id="mg-arm-title">Measuring arm span (fingertip to fingertip with arms straight out) and shoulder width (across the bony points at the top of the shoulders).</title>
        <circle cx="130" cy="30" r="14" class="mg-body" />
        <path d="M108 56 Q130 48 152 56 L148 130 L112 130 Z" class="mg-body" />
        <path d="M108 58 L18 58 M152 58 L242 58" class="mg-body" />
        <!-- arm span -->
        <line x1="14" y1="80" x2="246" y2="80" class="mg-arrow" marker-start="url(#mg-head2)" marker-end="url(#mg-head2)" />
        <text x="60" y="96" text-anchor="middle" class="mg-label">Arm span</text>
        <!-- shoulder width -->
        <line x1="108" y1="50" x2="152" y2="50" class="mg-arrow" marker-start="url(#mg-head2)" marker-end="url(#mg-head2)" />
        <text x="160" y="42" class="mg-label mg-small">Shoulder width</text>
        <defs>
          <marker id="mg-head2" viewBox="0 0 10 10" refX="5" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
            <path d="M0 0 L10 5 L0 10 Z" class="mg-head" />
          </marker>
        </defs>
      </svg>
      <figcaption class="small text-secondary">Arm span: arms straight out, fingertip to fingertip. Shoulder width: across the bony points on top.</figcaption>
    </figure>
  </div>
</template>

<style scoped>
.mg-wall {
  stroke: #999;
  stroke-width: 2;
}
.mg-body {
  fill: none;
  stroke: #222;
  stroke-width: 3;
  stroke-linecap: round;
  stroke-linejoin: round;
}
.mg-book {
  fill: #c0392b;
}
.mg-dash {
  stroke: #c0392b;
  stroke-width: 1.5;
  stroke-dasharray: 4 3;
}
.mg-arrow {
  stroke: #0b5ed7;
  stroke-width: 1.5;
}
.mg-head {
  fill: #0b5ed7;
}
.mg-label {
  font-size: 11px;
  fill: #0b5ed7;
  font-family: inherit;
}
.mg-small {
  font-size: 9px;
}
</style>
