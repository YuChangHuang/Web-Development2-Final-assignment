<template>
  <div class="measure-guide">
    <div class="mg-stage">
      <Transition name="mg-swap" mode="out-in">
        <svg v-if="pose === 'stand'" key="stand" viewBox="0 0 360 420" role="img" aria-labelledby="mg-stand-title" class="mg-plate">
          <title id="mg-stand-title">Measuring inseam and height: stand barefoot with your back to a wall, pull a book up firmly between your legs with the spine up, and measure from the floor to the top of the book. Height is floor to the top of the head.</title>
          <defs>
            <pattern id="mg-grid" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M20 0H0V20" class="mg-grid" /></pattern>
            <g id="mg-standing">
              <ellipse cx="180" cy="80" rx="15.5" ry="19.5" />
              <path d="M173 94 L187 94 L188 112 L172 112 Z" />
              <path d="M214 118C216.2 116.7 221.7 121.5 224 126C226.3 130.5 226.8 138 228 145C229.2 152 230 160.5 231 168C232 175.5 232.8 182.7 234 190C235.2 197.3 236.8 205.3 238 212C239.2 218.7 240.2 224.7 241 230C241.8 235.3 242.8 239.8 243 244C243.2 248.2 242.8 252 242 255C241.2 258 239.3 261.5 238 262C236.7 262.5 234.8 260.7 234 258C233.2 255.3 233.7 250.7 233 246C232.3 241.3 231.2 235.7 230 230C228.8 224.3 227.3 218.3 226 212C224.7 205.7 223.3 199 222 192C220.7 185 219.3 177 218 170C216.7 163 215.2 156 214 150C212.8 144 211 139.3 211 134C211 128.7 211.8 119.3 214 118Z" />
              <path d="M149 134C149 139.3 147.2 144 146 150C144.8 156 143.3 163 142 170C140.7 177 139.3 185 138 192C136.7 199 135.3 205.7 134 212C132.7 218.3 131.2 224.3 130 230C128.8 235.7 127.7 241.3 127 246C126.3 250.7 126.8 255.3 126 258C125.2 260.7 123.3 262.5 122 262C120.7 261.5 118.8 258 118 255C117.2 252 116.8 248.2 117 244C117.2 239.8 118.2 235.3 119 230C119.8 224.7 120.8 218.7 122 212C123.2 205.3 124.8 197.3 126 190C127.2 182.7 128 175.5 129 168C130 160.5 130.8 152 132 145C133.2 138 133.7 130.5 136 126C138.3 121.5 143.8 116.7 146 118C148.2 119.3 149 128.7 149 134Z" />
              <path d="M188 109C192.7 109.5 196 110.8 200 112C204 113.2 208.8 114 212 116C215.2 118 217.5 120.5 219 124C220.5 127.5 221.5 132.5 221 137C220.5 141.5 217.7 145.5 216 151C214.3 156.5 212.5 163.2 211 170C209.5 176.8 207.3 185.3 207 192C206.7 198.7 207.8 204 209 210C210.2 216 213 221.3 214 228C215 234.7 215.3 241.3 215 250C214.7 258.7 213.2 270.8 212 280C210.8 289.2 208.8 298 208 305C207.2 312 207.3 315.3 207 322C206.7 328.7 206.7 337.3 206 345C205.3 352.7 203.8 362 203 368C202.2 374 200.3 378 201 381C201.7 384 205.5 384.3 207 386C208.5 387.7 212.3 390 210 391C207.7 392 196 393.2 193 392C190 390.8 192.2 388 192 384C191.8 380 192.3 374.5 192 368C191.7 361.5 190.2 352.7 190 345C189.8 337.3 191 329.5 191 322C191 314.5 190.5 308.3 190 300C189.5 291.7 188.8 279.8 188 272C187.2 264.2 186.3 257.5 185 253C183.7 248.5 181.7 245 180 245C178.3 245 176.3 248.5 175 253C173.7 257.5 172.8 264.2 172 272C171.2 279.8 170.5 291.7 170 300C169.5 308.3 169 314.5 169 322C169 329.5 170.2 337.3 170 345C169.8 352.7 168.3 361.5 168 368C167.7 374.5 168.2 380 168 384C167.8 388 170 390.8 167 392C164 393.2 152.3 392 150 391C147.7 390 151.5 387.7 153 386C154.5 384.3 158.3 384 159 381C159.7 378 157.8 374 157 368C156.2 362 154.7 352.7 154 345C153.3 337.3 153.3 328.7 153 322C152.7 315.3 152.8 312 152 305C151.2 298 149.2 289.2 148 280C146.8 270.8 145.3 258.7 145 250C144.7 241.3 145 234.7 146 228C147 221.3 149.8 216 151 210C152.2 204 153.3 198.7 153 192C152.7 185.3 150.5 176.8 149 170C147.5 163.2 145.7 156.5 144 151C142.3 145.5 139.5 141.5 139 137C138.5 132.5 139.5 127.5 141 124C142.5 120.5 144.8 118 148 116C151.2 114 156 113.2 160 112C164 110.8 167.3 109.5 172 109C176.7 108.5 183.3 108.5 188 109Z" />
            </g>
          </defs>
          <rect width="360" height="420" class="mg-bg" />
          <rect width="360" height="420" fill="url(#mg-grid)" />
          <text x="18" y="28" class="mg-kicker">{{ kicker }}</text>

          <path d="M64 48 l-7 7M64 58 l-7 7M64 68 l-7 7M64 78 l-7 7M64 88 l-7 7M64 98 l-7 7M64 108 l-7 7M64 118 l-7 7M64 128 l-7 7M64 138 l-7 7M64 148 l-7 7M64 158 l-7 7M64 168 l-7 7M64 178 l-7 7M64 188 l-7 7M64 198 l-7 7M64 208 l-7 7M64 218 l-7 7M64 228 l-7 7M64 238 l-7 7M64 248 l-7 7M64 258 l-7 7M64 268 l-7 7M64 278 l-7 7M64 288 l-7 7M64 298 l-7 7M64 308 l-7 7M64 318 l-7 7M64 328 l-7 7M64 338 l-7 7M64 348 l-7 7M64 358 l-7 7M64 368 l-7 7M64 378 l-7 7M64 388 l-7 7" class="mg-hatch" />
          <path d="M56 392 l-7 7M66 392 l-7 7M76 392 l-7 7M86 392 l-7 7M96 392 l-7 7M106 392 l-7 7M116 392 l-7 7M126 392 l-7 7M136 392 l-7 7M146 392 l-7 7M156 392 l-7 7M166 392 l-7 7M176 392 l-7 7M186 392 l-7 7M196 392 l-7 7M206 392 l-7 7M216 392 l-7 7M226 392 l-7 7M236 392 l-7 7M246 392 l-7 7M256 392 l-7 7M266 392 l-7 7M276 392 l-7 7M286 392 l-7 7M296 392 l-7 7M306 392 l-7 7M316 392 l-7 7M326 392 l-7 7M336 392 l-7 7" class="mg-hatch" />
          <line x1="64" y1="44" x2="64" y2="392" class="mg-ground" />
          <line x1="50" y1="392" x2="344" y2="392" class="mg-ground" />

          <!-- rider: outline pass, then fill pass, so overlaps read as one shape -->
          <use href="#mg-standing" class="mg-body-edge" />
          <use href="#mg-standing" class="mg-body" />

          <g :key="'in-' + active" class="mg-set" :class="state('inseam_cm')">
            <rect x="156" y="236" width="48" height="15" class="mg-book" />
            <line x1="156" y1="239.5" x2="204" y2="239.5" class="mg-book-spine" />
            <path d="M175 270 l5 -5 l5 5 M175 280 l5 -5 l5 5" class="mg-push" />
            <line x1="38" y1="236" x2="156" y2="236" class="mg-ext" />
            <line x1="60" y1="236" x2="68" y2="236" class="mg-mark" />
            <text x="72" y="219" class="mg-note">TOP OF</text>
            <text x="72" y="230" class="mg-note">BOOK</text>
            <line x1="44" y1="392" x2="44" y2="236" pathLength="1" class="mg-dim mg-draw" /><path d="M38 236h12M38 392h12M40.5 239.5l7 -7M40.5 395.5l7 -7" class="mg-dim" />
            <text class="mg-label" transform="translate(34 314) rotate(-90)" text-anchor="middle">INSEAM<tspan v-if="shown('inseam_cm')" class="mg-value" dx="10">{{ shown('inseam_cm') }}</tspan></text>
          </g>

          <g :key="'h-' + active" class="mg-set" :class="state('height_cm')">
            <line x1="198" y1="60.5" x2="330" y2="60.5" class="mg-ext" />
            <line x1="318" y1="392" x2="318" y2="60.5" pathLength="1" class="mg-dim mg-draw" /><path d="M312 60.5h12M312 392h12M314.5 64.0l7 -7M314.5 395.5l7 -7" class="mg-dim" />
            <text class="mg-label" transform="translate(334 226) rotate(90)" text-anchor="middle">HEIGHT<tspan v-if="shown('height_cm')" class="mg-value" dx="10">{{ shown('height_cm') }}</tspan></text>
          </g>
        </svg>

        <svg v-else key="span" viewBox="0 0 360 260" role="img" aria-labelledby="mg-span-title" class="mg-plate">
          <title id="mg-span-title">Measuring arm span (arms straight out, fingertip to fingertip) and shoulder width (across the bony points at the top of the shoulders).</title>
          <defs>
            <pattern id="mg-grid2" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M20 0H0V20" class="mg-grid" /></pattern>
            <linearGradient id="mg-fade-g" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0.74" stop-color="#fff" />
              <stop offset="0.98" stop-color="#fff" stop-opacity="0" />
            </linearGradient>
            <mask id="mg-fade" maskUnits="userSpaceOnUse" x="0" y="0" width="360" height="260">
              <rect width="360" height="260" fill="url(#mg-fade-g)" />
            </mask>
            <g id="mg-tpose">
              <ellipse cx="180" cy="80" rx="15.5" ry="19.5" />
              <path d="M173 94 L187 94 L188 112 L172 112 Z" />
              <path d="M188 109C192.7 109.3 195.7 110.3 200 111C204.3 111.7 207.3 112.5 214 113C220.7 113.5 230.7 113.7 240 114C249.3 114.3 260 114.7 270 115C280 115.3 291.3 115.7 300 116C308.7 116.3 316.5 117 322 117C327.5 117 329.7 116 333 116C336.3 116 339.5 116.2 342 117C344.5 117.8 348 119.2 348 120.5C348 121.8 344.5 123.5 342 124.5C339.5 125.5 336.3 126.1 333 126.5C329.7 126.9 327.5 126.4 322 127C316.5 127.6 308.7 129 300 130C291.3 131 279.7 132 270 133C260.3 134 249.3 134.8 242 136C234.7 137.2 230.2 137.7 226 140C221.8 142.3 219.5 145 217 150C214.5 155 212.7 163 211 170C209.3 177 207.3 185.3 207 192C206.7 198.7 207.8 204 209 210C210.2 216 213 221.3 214 228C215 234.7 215.3 241.3 215 250C214.7 258.7 213.2 270.8 212 280C210.8 289.2 208.8 298 208 305C207.2 312 207.3 315.3 207 322C206.7 328.7 206.7 337.3 206 345C205.3 352.7 203.8 362 203 368C202.2 374 200.3 378 201 381C201.7 384 205.5 384.3 207 386C208.5 387.7 212.3 390 210 391C207.7 392 196 393.2 193 392C190 390.8 192.2 388 192 384C191.8 380 192.3 374.5 192 368C191.7 361.5 190.2 352.7 190 345C189.8 337.3 191 329.5 191 322C191 314.5 190.5 308.3 190 300C189.5 291.7 188.8 279.8 188 272C187.2 264.2 186.3 257.5 185 253C183.7 248.5 181.7 245 180 245C178.3 245 176.3 248.5 175 253C173.7 257.5 172.8 264.2 172 272C171.2 279.8 170.5 291.7 170 300C169.5 308.3 169 314.5 169 322C169 329.5 170.2 337.3 170 345C169.8 352.7 168.3 361.5 168 368C167.7 374.5 168.2 380 168 384C167.8 388 170 390.8 167 392C164 393.2 152.3 392 150 391C147.7 390 151.5 387.7 153 386C154.5 384.3 158.3 384 159 381C159.7 378 157.8 374 157 368C156.2 362 154.7 352.7 154 345C153.3 337.3 153.3 328.7 153 322C152.7 315.3 152.8 312 152 305C151.2 298 149.2 289.2 148 280C146.8 270.8 145.3 258.7 145 250C144.7 241.3 145 234.7 146 228C147 221.3 149.8 216 151 210C152.2 204 153.3 198.7 153 192C152.7 185.3 150.7 177 149 170C147.3 163 145.5 155 143 150C140.5 145 138.2 142.3 134 140C129.8 137.7 125.3 137.2 118 136C110.7 134.8 99.7 134 90 133C80.3 132 68.7 131 60 130C51.3 129 43.5 127.6 38 127C32.5 126.4 30.3 126.9 27 126.5C23.7 126.1 20.5 125.5 18 124.5C15.5 123.5 12 121.8 12 120.5C12 119.2 15.5 117.8 18 117C20.5 116.2 23.7 116 27 116C30.3 116 32.5 117 38 117C43.5 117 51.3 116.3 60 116C68.7 115.7 80 115.3 90 115C100 114.7 110.7 114.3 120 114C129.3 113.7 139.3 113.5 146 113C152.7 112.5 155.7 111.7 160 111C164.3 110.3 167.3 109.3 172 109C176.7 108.7 183.3 108.7 188 109Z" />
            </g>
          </defs>
          <rect width="360" height="260" class="mg-bg" />
          <rect width="360" height="260" fill="url(#mg-grid2)" />
          <text x="18" y="28" class="mg-kicker">{{ kicker }}</text>

          <g transform="translate(180 130) scale(0.92) translate(-180 -130)">
            <g mask="url(#mg-fade)">
              <use href="#mg-tpose" class="mg-body-edge" />
              <use href="#mg-tpose" class="mg-body" />
            </g>

            <g :key="'a-' + active" class="mg-set" :class="state('arm_span_cm')">
              <line x1="12" y1="120.5" x2="12" y2="50" class="mg-ext" />
              <line x1="348" y1="120.5" x2="348" y2="50" class="mg-ext" />
              <line x1="12" y1="56" x2="348" y2="56" pathLength="1" class="mg-dim mg-draw" /><path d="M12 50v12M348 50v12M8.5 59.5l7 -7M344.5 59.5l7 -7" class="mg-dim" />
              <text x="180" y="46" class="mg-label" text-anchor="middle">ARM SPAN<tspan v-if="shown('arm_span_cm')" class="mg-value" dx="10">{{ shown('arm_span_cm') }}</tspan></text>
            </g>

            <g :key="'s-' + active" class="mg-set" :class="state('shoulder_width_cm')">
              <line x1="146" y1="116" x2="146" y2="186" class="mg-ext" />
              <line x1="214" y1="116" x2="214" y2="186" class="mg-ext" />
              <circle cx="146" cy="114" r="3.2" class="mg-point" />
              <circle cx="214" cy="114" r="3.2" class="mg-point" />
              <line x1="146" y1="180" x2="214" y2="180" pathLength="1" class="mg-dim mg-draw" /><path d="M146 174v12M214 174v12M142.5 183.5l7 -7M210.5 183.5l7 -7" class="mg-dim" />
              <text x="180" y="202" class="mg-label mg-knock" text-anchor="middle">SHOULDER WIDTH</text>
              <text v-if="shown('shoulder_width_cm')" x="180" y="218" class="mg-label mg-value mg-knock" text-anchor="middle">{{ shown('shoulder_width_cm') }}</text>
              <text x="222" y="104" class="mg-note">BONY POINT</text>
            </g>
          </g>
        </svg>
      </Transition>
    </div>

    <dl class="mg-readout">
      <div v-for="r in READOUT" :key="r.key" class="mg-readout__cell" :class="{ 'is-active': active === r.key }">
        <dt>{{ r.label }}</dt>
        <dd>
          <template v-if="valid(r.key)">{{ values[r.key] }}<small> {{ r.unit }}</small></template>
          <template v-else>&mdash;</template>
        </dd>
      </div>
    </dl>
  </div>
</template>

<script setup>
// Live measuring plate for the measurements form. `active` is the field the rider is filling
// in; its dimension is drawn in, the others fade back. `values` echoes what they typed.
import { computed } from 'vue'

const props = defineProps({
  active: { type: String, default: null },
  values: { type: Object, default: () => ({}) },
})

const DIMS = ['height_cm', 'inseam_cm', 'arm_span_cm', 'shoulder_width_cm']
const READOUT = [
  { key: 'height_cm', label: 'Height', unit: 'cm' },
  { key: 'inseam_cm', label: 'Inseam', unit: 'cm' },
  { key: 'arm_span_cm', label: 'Arm span', unit: 'cm' },
  { key: 'shoulder_width_cm', label: 'Shoulders', unit: 'cm' },
  { key: 'weight_kg', label: 'Weight', unit: 'kg' },
]
const KICKERS = {
  height_cm: '01 / HEIGHT',
  inseam_cm: '02 / INSEAM',
  arm_span_cm: '03 / ARM SPAN',
  shoulder_width_cm: '04 / SHOULDER WIDTH',
}

const pose = computed(() => (['arm_span_cm', 'shoulder_width_cm'].includes(props.active) ? 'span' : 'stand'))
const kicker = computed(() => KICKERS[props.active] ?? (pose.value === 'span' ? 'ARM SPAN + SHOULDERS' : 'INSEAM + HEIGHT'))

function valid(key) {
  const v = props.values?.[key]
  return typeof v === 'number' && Number.isFinite(v) && v > 0
}
function shown(key) {
  return valid(key) ? `${props.values[key]} CM` : ''
}
function state(key) {
  if (!DIMS.includes(props.active)) return ''
  return props.active === key ? 'is-on' : 'is-off'
}
</script>

<style scoped>
/* Technical-plate style to match the hero geometry drawing: dark plate, light outline on a
   dark figure, lime dimension lines with end bars, mono labels. */
.measure-guide {
  background: var(--rl-night);
  color: var(--rl-on-dark);
}
.mg-stage {
  position: relative;
}
.mg-plate {
  display: block;
  width: 100%;
  height: auto;
  max-height: 58vh;
  margin: 0 auto;
}
.mg-bg { fill: var(--rl-night); }
.mg-grid { fill: none; stroke: rgba(255, 255, 255, 0.045); stroke-width: 1; }
.mg-kicker {
  fill: var(--rl-accent);
  font-family: var(--rl-font-mono);
  font-size: 10px;
  letter-spacing: 0.14em;
}
.mg-ground { stroke: #8d918a; stroke-width: 1.5; }
.mg-hatch { fill: none; stroke: #4a4e48; stroke-width: 1; }
.mg-body-edge { fill: #e6e8e2; stroke: #e6e8e2; stroke-width: 3; stroke-linejoin: round; }
.mg-body { fill: #262926; }
.mg-book { fill: var(--rl-accent); }
.mg-book-spine { stroke: var(--rl-night); stroke-width: 1.2; }
.mg-push { fill: none; stroke: var(--rl-accent); stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; }
.mg-dim { stroke: var(--rl-accent); stroke-width: 1.4; fill: none; stroke-linecap: square; }
.mg-ext { stroke: var(--rl-accent); stroke-width: 1; stroke-dasharray: 3 3; opacity: 0.75; }
.mg-mark { stroke: var(--rl-accent); stroke-width: 3; }
.mg-point { fill: var(--rl-night); stroke: var(--rl-accent); stroke-width: 1.6; }
.mg-label {
  fill: var(--rl-accent);
  font-family: var(--rl-font-mono);
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.16em;
}
.mg-value { fill: #fff; }
.mg-knock { paint-order: stroke; stroke: var(--rl-night); stroke-width: 6px; stroke-linejoin: round; }
.mg-note {
  fill: var(--rl-on-dark-muted);
  font-family: var(--rl-font-mono);
  font-size: 9px;
  letter-spacing: 0.12em;
}

/* focus states: the active dimension draws itself in, the rest step back */
.mg-set { transition: opacity 0.25s ease; }
.mg-set.is-off { opacity: 0.12; }
.mg-set.is-on .mg-draw { animation: mg-draw 0.6s cubic-bezier(0.2, 0.7, 0.2, 1) both; }
.mg-set.is-on .mg-label { font-size: 13px; }
@keyframes mg-draw {
  from { stroke-dasharray: 1; stroke-dashoffset: 1; }
  to { stroke-dasharray: 1; stroke-dashoffset: 0; }
}
.mg-swap-enter-active,
.mg-swap-leave-active { transition: opacity 0.18s ease; }
.mg-swap-enter-from,
.mg-swap-leave-to { opacity: 0; }

/* live readout strip under the plate */
.mg-readout {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  margin: 0;
  border-top: 1px solid var(--rl-line-dark);
}
.mg-readout__cell {
  padding: 0.65rem 0.6rem 0.7rem;
  border-right: 1px solid var(--rl-line-dark);
  box-shadow: inset 0 -3px 0 transparent;
  transition: box-shadow 0.2s ease, background-color 0.2s ease;
  min-width: 0;
}
.mg-readout__cell:last-child { border-right: 0; }
.mg-readout__cell.is-active {
  background: rgba(200, 245, 60, 0.06);
  box-shadow: inset 0 -3px 0 var(--rl-accent);
}
.mg-readout dt {
  font-family: var(--rl-font-mono);
  font-size: 9.5px;
  font-weight: 400;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--rl-on-dark-muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.mg-readout dd {
  margin: 0.15rem 0 0;
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 700;
  font-size: 1.45rem;
  line-height: 1;
  color: #fff;
}
.mg-readout dd small {
  font-family: var(--rl-font-mono);
  font-style: normal;
  font-weight: 400;
  font-size: 9px;
  color: var(--rl-on-dark-muted);
}
.mg-readout__cell.is-active dd { color: var(--rl-accent); }
@media (prefers-reduced-motion: reduce) {
  .mg-set.is-on .mg-draw { animation: none; }
  .mg-swap-enter-active, .mg-swap-leave-active, .mg-set { transition: none; }
}
</style>
