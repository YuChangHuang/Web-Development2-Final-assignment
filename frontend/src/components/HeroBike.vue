<template>
  <svg
    class="hero-bike"
    :class="{ 'hero-bike--animate': animate }"
    viewBox="0 0 1000 620"
    role="img"
    aria-label="Technical drawing of a road bike, with its stack and reach marked"
  >
    <!-- ground -->
    <line x1="30" y1="563" x2="970" y2="563" class="hb-ground" />
    <ellipse cx="510" cy="566" rx="380" ry="7" class="hb-shadow" />

    <!-- wheels -->
    <g v-for="w in wheels" :key="w.id">
      <circle :cx="w.x" :cy="w.y" r="162" class="hb-tyre draw" pathLength="1" />
      <circle :cx="w.x" :cy="w.y" r="153" class="hb-bead" />
      <circle :cx="w.x" :cy="w.y" r="132" class="hb-rim-fill" />
      <circle :cx="w.x" :cy="w.y" r="146" class="hb-rim-line draw" pathLength="1" />
      <circle :cx="w.x" :cy="w.y" r="118" class="hb-rim-line draw" pathLength="1" />
      <circle
        v-if="w.id === 'front'"
        :cx="w.x"
        :cy="w.y"
        r="132"
        class="hb-rim-decal"
        pathLength="100"
        stroke-dasharray="9 41"
        stroke-dashoffset="-4"
      />
      <line
        v-for="(s, i) in w.spokes"
        :key="i"
        :x1="s.x1"
        :y1="s.y1"
        :x2="s.x2"
        :y2="s.y2"
        class="hb-spoke"
      />
      <circle :cx="w.x" :cy="w.y" r="15" class="hb-hub" />
      <circle :cx="w.x" :cy="w.y" r="4" class="hb-axle" />
    </g>

    <!-- front disc rotor (behind fork) -->
    <circle cx="790" cy="400" r="44" class="hb-rotor" />
    <circle cx="790" cy="400" r="36" class="hb-rotor-inner" />

    <!-- cassette -->
    <circle v-for="r in [34, 29, 24, 19]" :key="'c' + r" cx="230" cy="400" :r="r" class="hb-cog" />

    <!-- chain -->
    <path d="M230 366 L450 362" class="hb-chain" />
    <path d="M450 478 L262 464 L246 452" class="hb-chain" />

    <!-- rear derailleur -->
    <path d="M236 412 L252 438 L246 462" class="hb-part-line" />
    <circle cx="252" cy="438" r="7" class="hb-pulley" />
    <circle cx="246" cy="462" r="7" class="hb-pulley" />

    <!-- frame -->
    <path d="M230 400 L450 420" class="hb-tube hb-stay draw" pathLength="1" />
    <path d="M230 400 L428 258" class="hb-tube hb-stay draw" pathLength="1" />
    <path d="M450 420 Q 416 320 402 176" class="hb-tube hb-seat draw" pathLength="1" />
    <path d="M396 180 L692 174" class="hb-tube hb-top draw" pathLength="1" />
    <path d="M450 420 L706 236" class="hb-tube hb-down draw" pathLength="1" />
    <path d="M690 166 L710 240" class="hb-tube hb-head draw" pathLength="1" />
    <path d="M708 238 Q 742 330 790 400" class="hb-tube hb-fork draw" pathLength="1" />

    <!-- bottle + cage on the down tube -->
    <g transform="rotate(-35.6 548 302)">
      <rect x="488" y="288" width="122" height="28" rx="10" class="hb-bottle" />
      <rect x="596" y="292" width="20" height="20" rx="4" class="hb-bottle-cap" />
    </g>

    <!-- cockpit: spacers, stem, bar, hood -->
    <rect x="684" y="152" width="14" height="14" class="hb-part" transform="rotate(-15 691 159)" />
    <path d="M692 156 L752 144" class="hb-tube hb-stem draw" pathLength="1" />
    <path d="M752 144 Q 800 138 808 166 Q 816 210 784 228 L 764 232" class="hb-bar draw" pathLength="1" />
    <path d="M770 140 Q 796 128 806 148 L 800 170 Q 786 160 774 156 Z" class="hb-hood" />

    <!-- seatpost + saddle -->
    <path d="M402 176 L394 138" class="hb-tube hb-post draw" pathLength="1" />
    <path d="M326 128 Q 362 118 428 122 L 448 127 Q 430 138 366 138 Q 338 138 326 128 Z" class="hb-saddle" />

    <!-- crankset -->
    <circle cx="450" cy="420" r="56" class="hb-teeth" />
    <circle cx="450" cy="420" r="50" class="hb-ring draw" pathLength="1" />
    <g class="hb-spider">
      <line x1="450" y1="420" x2="450" y2="376" />
      <line x1="450" y1="420" x2="492" y2="434" />
      <line x1="450" y1="420" x2="476" y2="456" />
      <line x1="450" y1="420" x2="424" y2="456" />
      <line x1="450" y1="420" x2="408" y2="434" />
    </g>
    <path d="M450 420 L408 346" class="hb-crank hb-crank--back" />
    <path d="M450 420 L494 494" class="hb-crank" />
    <rect x="478" y="490" width="36" height="10" rx="3" class="hb-pedal" />
    <circle cx="450" cy="420" r="12" class="hb-hub" />

    <!-- geometry overlay -->
    <g class="hb-geo">
      <path d="M450 420 V 170 H 690" class="hb-geo-guide" />
      <path d="M450 112 H 690 M450 102 V 122 M690 102 V 122" class="hb-geo-dim" />
      <path d="M912 170 V 420 M902 170 H 922 M902 420 H 922" class="hb-geo-dim" />
      <path d="M690 170 H 902 M450 420 H 902" class="hb-geo-ext" />
      <circle cx="450" cy="420" r="6" class="hb-geo-dot" />
      <circle cx="690" cy="170" r="6" class="hb-geo-dot" />
      <text x="570" y="96" text-anchor="middle" class="hb-geo-label">REACH</text>
      <text x="934" y="300" class="hb-geo-label" transform="rotate(90 934 300)" text-anchor="middle">STACK</text>
      <text x="462" y="448" class="hb-geo-small">BB</text>
      <text x="704" y="160" class="hb-geo-small">HT</text>
    </g>
  </svg>
</template>

<script setup>
import { onMounted, ref } from 'vue'

function spokes(cx, cy, count = 24) {
  const out = []
  for (let i = 0; i < count; i++) {
    const a = (i / count) * Math.PI * 2
    // tangential lacing: leave the hub at one angle, reach the rim a little further round
    const b = a + (i % 2 ? 0.42 : -0.42)
    out.push({
      x1: +(cx + Math.cos(a) * 14).toFixed(1),
      y1: +(cy + Math.sin(a) * 14).toFixed(1),
      x2: +(cx + Math.cos(b) * 118).toFixed(1),
      y2: +(cy + Math.sin(b) * 118).toFixed(1),
    })
  }
  return out
}

const wheels = [
  { id: 'rear', x: 230, y: 400, spokes: spokes(230, 400) },
  { id: 'front', x: 790, y: 400, spokes: spokes(790, 400) },
]

const animate = ref(false)
onMounted(() => {
  const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
  if (!reduce) requestAnimationFrame(() => (animate.value = true))
})
</script>

<style scoped>
.hero-bike {
  display: block;
  width: 100%;
  height: auto;
  overflow: visible;
}
.hb-ground { stroke: #2e322e; stroke-width: 1.5; }
.hb-shadow { fill: #000; opacity: 0.45; }

.hb-tyre { fill: none; stroke: #2c302c; stroke-width: 13; }
.hb-bead { fill: none; stroke: #4a4f4a; stroke-width: 1; }
.hb-rim-fill { fill: none; stroke: #191c19; stroke-width: 28; }
.hb-rim-line { fill: none; stroke: #8e938d; stroke-width: 1.4; }
.hb-rim-decal { fill: none; stroke: var(--rl-accent); stroke-width: 6; }
.hb-spoke { stroke: #6f746e; stroke-width: 1; }
.hb-hub { fill: #101110; stroke: #c9ccc6; stroke-width: 2; }
.hb-axle { fill: #c9ccc6; }
.hb-rotor { fill: none; stroke: #5b605a; stroke-width: 3; stroke-dasharray: 5 3; }
.hb-rotor-inner { fill: none; stroke: #3c403b; stroke-width: 1; }
.hb-cog { fill: none; stroke: #7d827c; stroke-width: 2; stroke-dasharray: 2 1.6; }
.hb-chain { fill: none; stroke: #9a9f99; stroke-width: 4; stroke-dasharray: 3 2; }
.hb-part-line { fill: none; stroke: #b5b9b3; stroke-width: 5; stroke-linecap: round; stroke-linejoin: round; }
.hb-pulley { fill: #101110; stroke: #b5b9b3; stroke-width: 2; }

.hb-tube { fill: none; stroke: #e9ebe6; stroke-linecap: round; stroke-linejoin: round; }
.hb-stay { stroke-width: 9; }
.hb-seat { stroke-width: 15; }
.hb-top { stroke-width: 13; }
.hb-down { stroke-width: 21; }
.hb-head { stroke-width: 22; }
.hb-fork { stroke-width: 11; }
.hb-stem { stroke-width: 10; }
.hb-post { stroke-width: 10; stroke: #b5b9b3; }
.hb-bar { fill: none; stroke: #e9ebe6; stroke-width: 8; stroke-linecap: round; }
.hb-hood { fill: #2a2e2a; stroke: #b5b9b3; stroke-width: 1.5; }
.hb-part { fill: #2a2e2a; stroke: #b5b9b3; stroke-width: 1.5; }
.hb-saddle { fill: #e9ebe6; }
.hb-bottle { fill: #1c1f1c; stroke: #8e938d; stroke-width: 1.5; }
.hb-bottle-cap { fill: var(--rl-accent); }

.hb-teeth { fill: none; stroke: #c9ccc6; stroke-width: 6; stroke-dasharray: 3 2.4; }
.hb-ring { fill: #141614; stroke: #c9ccc6; stroke-width: 2; }
.hb-spider line { stroke: #c9ccc6; stroke-width: 6; stroke-linecap: round; }
.hb-crank { fill: none; stroke: #e9ebe6; stroke-width: 11; stroke-linecap: round; }
.hb-crank--back { stroke: #4a4f4a; }
.hb-pedal { fill: #e9ebe6; }

.hb-geo-guide { fill: none; stroke: var(--rl-accent); stroke-width: 1.5; stroke-dasharray: 6 6; opacity: 0.8; }
.hb-geo-dim { fill: none; stroke: var(--rl-accent); stroke-width: 1.8; }
.hb-geo-ext { fill: none; stroke: var(--rl-accent); stroke-width: 1; stroke-dasharray: 2 6; opacity: 0.45; }
.hb-geo-dot { fill: var(--rl-accent); }
.hb-geo-label { fill: var(--rl-accent); font-family: var(--rl-font-mono); font-size: 15px; letter-spacing: 0.18em; }
.hb-geo-small { fill: #9a9f99; font-family: var(--rl-font-mono); font-size: 12px; letter-spacing: 0.12em; }

/* Draw-in on first load */
.hero-bike--animate .draw {
  stroke-dasharray: 1;
  stroke-dashoffset: 1;
  animation: hb-draw 1.6s cubic-bezier(0.65, 0, 0.35, 1) forwards;
}
.hero-bike--animate .hb-tube.draw { animation-delay: 0.25s; }
.hero-bike--animate .hb-geo {
  opacity: 0;
  animation: hb-fade 0.8s ease-out 1.5s forwards;
}
@keyframes hb-draw { to { stroke-dashoffset: 0; } }
@keyframes hb-fade { to { opacity: 1; } }
</style>
