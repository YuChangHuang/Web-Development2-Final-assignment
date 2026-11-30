<template>
  <svg
    class="hero-bike"
    :class="{ 'hero-bike--animate': animate }"
    viewBox="0 0 1040 630"
    role="img"
    aria-label="Technical drawing of a road racing bike, with its stack and reach marked"
  >
    <!--
      Drawn to the proportions of a 56 cm endurance-race road bike at 0.55 px per mm:
      chainstay 410, BB drop 70, stack 570, reach 390, head angle 73°, seat angle 73.5°,
      700x25 tyres on 50 mm deep rims, 172.5 mm cranks, 53/39 chainrings.
    -->

    <!-- ground -->
    <line x1="20" y1="597" x2="1020" y2="597" class="hb-ground" />
    <ellipse cx="502" cy="600" rx="420" ry="6" class="hb-shadow" />

    <!-- non-drive-side parts, seen behind the bike -->
    <circle cx="775" cy="410" r="44" class="hb-rotor" />

    <!-- wheels -->
    <g v-for="w in wheels" :key="w.id">
      <line
        v-for="(s, i) in w.spokes"
        :key="i"
        :x1="s.x1"
        :y1="s.y1"
        :x2="s.x2"
        :y2="s.y2"
        class="hb-spoke"
      />
      <circle :cx="w.x" :cy="w.y" r="159.5" class="hb-rim-fill" />
      <circle :cx="w.x" :cy="w.y" r="173" class="hb-rim-line draw" pathLength="1" />
      <circle :cx="w.x" :cy="w.y" r="146" class="hb-rim-line draw" pathLength="1" />
      <circle
        :cx="w.x"
        :cy="w.y"
        r="159.5"
        class="hb-rim-decal"
        pathLength="100"
        stroke-dasharray="7 43"
        :stroke-dashoffset="w.id === 'front' ? -3 : -28"
      />
      <circle :cx="w.x" :cy="w.y" r="180" class="hb-tyre draw" pathLength="1" />
      <circle :cx="w.x" :cy="w.y" r="186.5" class="hb-tread" />
      <line :x1="w.x" :y1="w.y - 146" :x2="w.x" :y2="w.y - 132" class="hb-valve" />
      <circle :cx="w.x" :cy="w.y" r="16" class="hb-hub" />
      <circle :cx="w.x" :cy="w.y" r="5" class="hb-axle" />
    </g>

    <!-- non-drive crank arm and pedal, behind the frame -->
    <path d="M452 449 L385 382" class="hb-crank hb-crank--back" />
    <path d="M362 377 L408 376 L406 388 L365 390 Z" class="hb-pedal hb-pedal--back" />
    <circle cx="385" cy="382" r="4" class="hb-axle hb-axle--back" />

    <!-- cassette + rear derailleur -->
    <circle v-for="r in [28, 24, 20, 16, 12]" :key="'c' + r" cx="230" cy="410" :r="r" class="hb-cog" />
    <path d="M226 418 L240 432 L252 446" class="hb-part-line" />
    <path d="M246 436 L262 444 L254 478 L238 470 Z" class="hb-cage" />
    <circle cx="252" cy="446" r="7" class="hb-pulley" />
    <circle cx="246" cy="472" r="7" class="hb-pulley" />

    <!-- chain -->
    <path d="M230 382 L452 390" class="hb-chain" />
    <path d="M452 508 L250 479" class="hb-chain" />

    <!-- frame -->
    <path d="M230 410 L452 449" class="hb-tube hb-chainstay draw" pathLength="1" />
    <path d="M230 410 L388 231" class="hb-tube hb-seatstay draw" pathLength="1" />
    <path d="M452 449 L368 164" class="hb-tube hb-seat draw" pathLength="1" />
    <path d="M372 172 L668 146" class="hb-tube hb-top draw" pathLength="1" />
    <path d="M452 449 L694 222" class="hb-tube hb-down draw" pathLength="1" />
    <path d="M667 134 L694 226" class="hb-tube hb-head draw" pathLength="1" />
    <path d="M694 226 L700 246 Q 744 336 775 410" class="hb-tube hb-fork draw" pathLength="1" />
    <circle cx="230" cy="410" r="9" class="hb-dropout" />
    <circle cx="775" cy="410" r="9" class="hb-dropout" />

    <!-- bottle in its cage -->
    <g transform="rotate(-43 560 330)">
      <rect x="500" y="316" width="118" height="26" rx="10" class="hb-bottle" />
      <rect x="610" y="320" width="18" height="18" rx="4" class="hb-bottle-cap" />
    </g>

    <!-- seatpost, clamp and saddle -->
    <path d="M368 164 L339 72" class="hb-tube hb-post draw" pathLength="1" />
    <!-- road saddle in profile: flat padded top, thin shell, rails gripped by the post clamp -->
    <path d="M298 63 Q 318 75 338 75 Q 362 75 396 61" class="hb-rail" />
    <rect x="327" y="68" width="22" height="9" rx="2" class="hb-clamp" />
    <path d="M272 58 L 412 58" class="hb-shell" />
    <path
      d="M274 47 Q 268 47 268 52 Q 268 57 274 58 L 412 58 Q 420 57.5 422 55 Q 421 52 414 51 L 300 47.5 Z"
      class="hb-saddle"
    />

    <!-- cockpit: spacers, stem, drop bar, hood, lever -->
    <rect x="660" y="122" width="16" height="12" class="hb-clamp" transform="rotate(-17 668 128)" />
    <path d="M664 120 L668 116" class="hb-cap" />
    <path d="M666 124 L730 116" class="hb-tube hb-stem draw" pathLength="1" />
    <circle cx="730" cy="116" r="7" class="hb-bar-clamp" />
    <path d="M730 116 L764 115 Q 798 114 800 146 Q 801 176 774 188 L 736 193" class="hb-bar draw" pathLength="1" />
    <path d="M736 193 L742 192" class="hb-bar-end" />
    <path d="M758 112 Q 774 101 792 100 Q 804 100 806 109 L 799 121 Q 781 121 762 122 Z" class="hb-hood" />
    <path d="M798 118 Q 810 150 797 180" class="hb-lever" />

    <!-- crankset: 53/39 rings, spider, drive-side arm and pedal -->
    <circle cx="452" cy="449" r="59" class="hb-teeth" />
    <circle cx="452" cy="449" r="55" class="hb-ring draw" pathLength="1" />
    <circle cx="452" cy="449" r="43" class="hb-ring-small" />
    <g class="hb-spider">
      <line x1="452" y1="449" x2="490" y2="420" />
      <line x1="452" y1="449" x2="481" y2="488" />
      <line x1="452" y1="449" x2="414" y2="478" />
      <line x1="452" y1="449" x2="423" y2="410" />
    </g>
    <path d="M452 449 L519 516" class="hb-crank" />
    <path d="M496 510 L542 509 L540 521 L499 523 Z" class="hb-pedal" />
    <circle cx="519" cy="516" r="4" class="hb-axle" />
    <circle cx="452" cy="449" r="13" class="hb-hub" />

    <!-- geometry overlay -->
    <g class="hb-geo">
      <path d="M452 449 V 134 H 667" class="hb-geo-guide" />
      <path d="M452 96 H 667 M452 86 V 106 M667 86 V 106" class="hb-geo-dim" />
      <path d="M990 134 V 449 M980 134 H 1000 M980 449 H 1000" class="hb-geo-dim" />
      <path d="M810 134 H 980 M560 449 H 980" class="hb-geo-ext" />
      <circle cx="452" cy="449" r="6" class="hb-geo-dot" />
      <circle cx="667" cy="134" r="6" class="hb-geo-dot" />
      <text x="560" y="78" text-anchor="middle" class="hb-geo-label">REACH</text>
      <text x="1014" y="292" class="hb-geo-label" transform="rotate(90 1014 292)" text-anchor="middle">STACK</text>
    </g>
  </svg>
</template>

<script setup>
import { onMounted, ref } from 'vue'

/** Spokes from the hub flange to the inside of the rim. cross=0: radial, otherwise tangential lacing. */
function spokes(cx, cy, count, cross) {
  const out = []
  for (let i = 0; i < count; i++) {
    const a = (i / count) * Math.PI * 2
    const b = a + (cross ? (i % 2 ? cross : -cross) : 0)
    out.push({
      x1: +(cx + Math.cos(a) * 15).toFixed(1),
      y1: +(cy + Math.sin(a) * 15).toFixed(1),
      x2: +(cx + Math.cos(b) * 146).toFixed(1),
      y2: +(cy + Math.sin(b) * 146).toFixed(1),
    })
  }
  return out
}

const wheels = [
  { id: 'rear', x: 230, y: 410, spokes: spokes(230, 410, 24, 0.5) },
  { id: 'front', x: 775, y: 410, spokes: spokes(775, 410, 20, 0) },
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

/* wheels */
.hb-tyre { fill: none; stroke: #2f332f; stroke-width: 13; }
.hb-tread { fill: none; stroke: #474c47; stroke-width: 1; }
.hb-rim-fill { fill: none; stroke: #1b1e1b; stroke-width: 27; }
.hb-rim-line { fill: none; stroke: #8e938d; stroke-width: 1.4; }
.hb-rim-decal { fill: none; stroke: var(--rl-accent); stroke-width: 5; }
.hb-spoke { stroke: #737872; stroke-width: 1.1; }
.hb-valve { stroke: #8e938d; stroke-width: 3; stroke-linecap: round; }
.hb-hub { fill: #101110; stroke: #c9ccc6; stroke-width: 2; }
.hb-axle { fill: #c9ccc6; }
.hb-dropout { fill: #e9ebe6; }
.hb-rotor { fill: none; stroke: #3f443e; stroke-width: 3; stroke-dasharray: 5 3; }

/* drivetrain */
.hb-cog { fill: none; stroke: #7d827c; stroke-width: 2; stroke-dasharray: 2 1.6; }
.hb-chain { fill: none; stroke: #9a9f99; stroke-width: 4; stroke-dasharray: 3 2; }
.hb-part-line { fill: none; stroke: #b5b9b3; stroke-width: 6; stroke-linecap: round; stroke-linejoin: round; }
.hb-cage { fill: #2a2e2a; stroke: #b5b9b3; stroke-width: 1.5; stroke-linejoin: round; }
.hb-pulley { fill: #101110; stroke: #c9ccc6; stroke-width: 2; }
.hb-teeth { fill: none; stroke: #c9ccc6; stroke-width: 5; stroke-dasharray: 2.6 2.2; }
.hb-ring { fill: #141614; stroke: #c9ccc6; stroke-width: 2; }
.hb-ring-small { fill: none; stroke: #8e938d; stroke-width: 2; stroke-dasharray: 2.4 2; }
.hb-spider line { stroke: #8e938d; stroke-width: 7; stroke-linecap: round; }
.hb-crank { fill: none; stroke: #e9ebe6; stroke-width: 12; stroke-linecap: round; }
.hb-crank--back { stroke: #6b706a; }
.hb-pedal { fill: #e9ebe6; }
.hb-pedal--back { fill: #6b706a; }
.hb-axle--back { fill: #2a2e2a; }

/* frame */
.hb-tube { fill: none; stroke: #e9ebe6; stroke-linecap: round; stroke-linejoin: round; }
.hb-chainstay { stroke-width: 9; }
.hb-seatstay { stroke-width: 7; }
.hb-seat { stroke-width: 15; }
.hb-top { stroke-width: 13; }
.hb-down { stroke-width: 21; }
.hb-head { stroke-width: 20; }
.hb-fork { stroke-width: 12; }
.hb-stem { stroke-width: 11; }
.hb-post { stroke-width: 10; stroke: #b5b9b3; }
.hb-clamp { fill: #2a2e2a; stroke: #b5b9b3; stroke-width: 1.5; }
.hb-cap { stroke: #b5b9b3; stroke-width: 4; stroke-linecap: round; }

/* cockpit + saddle */
.hb-bar { fill: none; stroke: #e9ebe6; stroke-width: 8; stroke-linecap: round; stroke-linejoin: round; }
.hb-bar-end { stroke: #4a4f4a; stroke-width: 9; stroke-linecap: round; }
.hb-bar-clamp { fill: #2a2e2a; stroke: #e9ebe6; stroke-width: 2; }
.hb-hood { fill: #2a2e2a; stroke: #e9ebe6; stroke-width: 2; stroke-linejoin: round; }
.hb-lever { fill: none; stroke: #c9ccc6; stroke-width: 5; stroke-linecap: round; }
.hb-rail { fill: none; stroke: #8e938d; stroke-width: 3; stroke-linecap: round; }
.hb-saddle { fill: #e9ebe6; }
.hb-shell { fill: none; stroke: #4a4f4a; stroke-width: 4; stroke-linecap: round; }
.hb-bottle { fill: #1c1f1c; stroke: #8e938d; stroke-width: 1.5; }
.hb-bottle-cap { fill: var(--rl-accent); }

/* geometry overlay */
.hb-geo-guide { fill: none; stroke: var(--rl-accent); stroke-width: 1.5; stroke-dasharray: 6 6; opacity: 0.8; }
.hb-geo-dim { fill: none; stroke: var(--rl-accent); stroke-width: 1.8; }
.hb-geo-ext { fill: none; stroke: var(--rl-accent); stroke-width: 1; stroke-dasharray: 2 6; opacity: 0.45; }
.hb-geo-dot { fill: var(--rl-accent); }
.hb-geo-label { fill: var(--rl-accent); font-family: var(--rl-font-mono); font-size: 15px; letter-spacing: 0.18em; }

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
