<template>
  <div class="home">
    <!-- Hero -->
    <section class="hero" aria-labelledby="hero-title">
      <div class="hero__grid" aria-hidden="true" />
      <div class="hero__inner">
        <div class="hero__bike">
          <HeroBike />
        </div>
        <div class="hero__copy">
          <p class="rl-eyebrow hero__eyebrow">Bike sizing from real geometry</p>
          <h1 id="hero-title" class="rl-display hero__title">Find the size<br />that <span class="rl-accent">fits.</span></h1>
          <div class="hero__side">
            <p class="hero__lead">
              Height and inseam in. The right size of 20 road, gravel and mountain bikes out, from the brands' own geometry.
              Free, no account needed.
            </p>
            <router-link :to="fitLink" class="btn btn-accent hero__cta">
              Find my size
              <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                <path d="M4 10h12M11 5l5 5-5 5" />
              </svg>
            </router-link>
          </div>
        </div>
      </div>
    </section>

    <!-- Ticker -->
    <div class="ticker" aria-hidden="true">
      <div class="ticker__track">
        <template v-for="n in 2" :key="n">
          <span v-for="(t, i) in tickerItems" :key="n + '-' + i" class="ticker__item">{{ t }}<span class="ticker__star">✶</span></span>
        </template>
      </div>
    </div>

    <!-- Toolkit -->
    <section class="section" aria-labelledby="tools-title">
      <div class="section__head section__head--center">
        <span class="rl-eyebrow">01 — The toolkit</span>
        <h2 id="tools-title" class="section__title">Everything for the right fit</h2>
      </div>
      <div class="tools">
        <router-link v-for="c in cards" :key="c.title" :to="c.to" class="tool">
          <div class="tool__art" aria-hidden="true">
            <svg v-if="c.art === 'size'" viewBox="0 0 200 200">
              <path d="M52 140 L92 70 L156 72 L150 96 L92 140 Z" class="art-line" />
              <path d="M52 140 L30 140" class="art-line" />
              <path d="M92 140 V 66 H 156" class="art-accent-dash" />
              <circle cx="92" cy="140" r="5" class="art-accent-fill" />
              <circle cx="156" cy="70" r="5" class="art-accent-fill" />
              <path d="M92 44 H 156 M92 38 V 50 M156 38 V 50" class="art-accent" />
              <path d="M176 70 V 140 M170 70 H 182 M170 140 H 182" class="art-accent" />
            </svg>
            <svg v-else-if="c.art === 'compare'" viewBox="0 0 200 200">
              <path d="M40 140 L80 72 L148 74 L142 98 L80 140 Z" class="art-line" />
              <path d="M48 146 L92 66 L162 70 L156 96 L92 146 Z" class="art-accent" />
              <circle cx="80" cy="140" r="4" class="art-ink-fill" />
              <circle cx="92" cy="146" r="4" class="art-accent-fill" />
            </svg>
            <svg v-else-if="c.art === 'tyre'" viewBox="0 0 200 200">
              <circle cx="100" cy="104" r="62" class="art-line art-thick" />
              <circle cx="100" cy="104" r="46" class="art-line" />
              <path d="M62 132 A 48 48 0 1 1 138 132" class="art-accent art-thick" />
              <path d="M100 104 L 128 78" class="art-line art-thick" />
              <circle cx="100" cy="104" r="6" class="art-ink-fill" />
            </svg>
            <svg v-else viewBox="0 0 200 200">
              <path d="M36 52 H164 M36 80 H164 M36 108 H164 M36 136 H164 M36 164 H164" class="art-line" />
              <path d="M84 40 V 172 M124 40 V 172" class="art-line" />
              <rect x="36" y="94" width="128" height="28" class="art-accent-block" />
              <path d="M36 108 H164" class="art-line" />
            </svg>
          </div>
          <h3 class="tool__title">{{ c.title }}</h3>
          <p class="tool__text">{{ c.text }}</p>
          <span class="rl-link">{{ c.button }}</span>
        </router-link>
      </div>
    </section>

    <!-- Quick fit -->
    <section class="quick" aria-labelledby="quick-title">
      <div class="quick__inner">
        <div class="quick__head">
          <span class="rl-eyebrow quick__eyebrow">02 — Quick fit</span>
          <h2 id="quick-title" class="rl-display quick__title">What size<br />am I?</h2>
        </div>

        <form v-if="!auth.user" class="quick__form" novalidate @submit.prevent="onQuickFit">
          <div class="quick__field">
            <label for="qf-height" class="quick__label">Height (cm)</label>
            <input
              id="qf-height"
              v-model="quick.height_cm"
              type="number"
              inputmode="decimal"
              min="120"
              max="220"
              placeholder="178"
              class="quick__input"
              :aria-invalid="Boolean(quickErrors.height_cm)"
              aria-describedby="qf-height-err"
            />
            <span id="qf-height-err" class="quick__error">{{ quickErrors.height_cm }}</span>
          </div>
          <div class="quick__field">
            <label for="qf-inseam" class="quick__label">Inseam (cm)</label>
            <input
              id="qf-inseam"
              v-model="quick.inseam_cm"
              type="number"
              inputmode="decimal"
              min="50"
              max="110"
              placeholder="84"
              class="quick__input"
              :aria-invalid="Boolean(quickErrors.inseam_cm)"
              aria-describedby="qf-inseam-err"
            />
            <span id="qf-inseam-err" class="quick__error">{{ quickErrors.inseam_cm }}</span>
          </div>
          <fieldset class="quick__types">
            <legend class="visually-hidden">Type of bike</legend>
            <button
              v-for="d in DISCIPLINES"
              :key="d.value"
              type="button"
              class="quick__type"
              :class="{ 'quick__type--on': quick.type === d.value }"
              :aria-pressed="quick.type === d.value"
              @click="quick.type = d.value"
            >
              {{ d.label }}
            </button>
          </fieldset>
          <button type="submit" class="quick__submit">Show my sizes →</button>
          <p class="quick__note">
            Saved in this browser only. <router-link to="/body-measurements">How to measure your inseam</router-link>
          </p>
        </form>

        <div v-else class="quick__form">
          <p class="quick__signed-in">We use the measurements saved in your account.</p>
          <div class="quick__types">
            <router-link v-for="d in DISCIPLINES" :key="d.value" :to="`/ranking?type=${d.value}`" class="quick__type">
              {{ d.label }}
            </router-link>
          </div>
          <router-link to="/body-measurements" class="quick__submit text-center">Update my measurements</router-link>
        </div>
      </div>
    </section>

    <!-- Sizing report -->
    <section class="section report" aria-labelledby="report-title">
      <div class="report__sheet" aria-hidden="true">
        <div class="sheet">
          <div class="sheet__top">
            <span>RIDE LAB · SIZING REPORT</span>
            <span>PDF</span>
          </div>
          <div class="sheet__bike">
            <span class="sheet__label">Your bike</span>
            <span class="sheet__bar sheet__bar--wide" />
          </div>
          <div v-for="row in sheetRows" :key="row" class="sheet__row">
            <span>{{ row }}</span>
            <span class="sheet__bar" />
          </div>
          <div class="sheet__foot">
            <span class="sheet__stamp">FITS</span>
          </div>
        </div>
      </div>
      <div class="report__copy">
        <span class="rl-eyebrow">03 — Sizing report</span>
        <h2 id="report-title" class="section__title">Your full fit,<br />on one page</h2>
        <p class="report__text">
          Stem length, spacers, saddle height, setback, bar width and crank length for every bike that fits you. A PDF to take
          to the shop.
        </p>
        <dl class="prices">
          <div class="prices__row">
            <dt>One report</dt>
            <dd>€9.99</dd>
          </div>
          <div class="prices__row">
            <dt>6 months unlimited</dt>
            <dd>€19</dd>
          </div>
        </dl>
        <router-link to="/premium" class="btn btn-primary report__cta">Get the report</router-link>
      </div>
    </section>

    <!-- Why -->
    <section class="why" aria-labelledby="why-title">
      <div class="why__inner">
        <div class="why__head">
          <h2 id="why-title" class="rl-display why__title">Why Ride Lab</h2>
          <p class="why__lede">
            Every size we recommend is calculated, not guessed: published frame geometry, your measurements and
            formulas from bike-fit research. Here is the method, and where each part comes from.
          </p>
        </div>
        <div class="why__grid">
          <div v-for="(w, i) in whys" :key="w.title" class="why__item">
            <span class="why__num">0{{ i + 1 }}</span>
            <h3 class="why__item-title">{{ w.title }}</h3>
            <p class="why__text">{{ w.text }}</p>
          </div>
        </div>

        <!-- The method, step by step, with the formulas the sizing code uses -->
        <div class="science" aria-labelledby="science-title">
          <div class="science__bar">
            <h3 id="science-title" class="science__title">The method</h3>
            <span class="science__tag">Contact-point model · 4 steps</span>
          </div>
          <ol class="steps">
            <li v-for="st in steps" :key="st.title" class="step">
              <span class="step__id">{{ st.id }}</span>
              <h4 class="step__title">{{ st.title }}</h4>
              <p class="step__formula" v-html="st.formula"></p>
              <p class="step__text">{{ st.text }}</p>
              <p v-if="st.refs" class="step__refs">
                Sources:
                <a v-for="r in st.refs" :key="r" :href="'#ref-' + r" class="step__ref">[{{ r }}]</a>
              </p>
            </li>
          </ol>

          <dl class="figures">
            <div v-for="f in figures" :key="f.label" class="figure">
              <dt class="figure__label">{{ f.label }}</dt>
              <dd class="figure__value">{{ f.value }}</dd>
            </div>
          </dl>

          <div class="refs">
            <h3 class="refs__title">Research we build on</h3>
            <ol class="refs__list">
              <li v-for="(r, i) in references" :id="'ref-' + (i + 1)" :key="r.cite" class="ref">
                <span class="ref__num">[{{ i + 1 }}]</span>
                <span class="ref__body">
                  <span class="ref__cite">{{ r.cite }}</span>
                  <span class="ref__use">{{ r.use }}</span>
                  <a v-if="r.url" :href="r.url" class="ref__link" target="_blank" rel="noopener">{{ r.linkText }}</a>
                </span>
              </li>
            </ol>
          </div>

          <div class="science__foot">
            <p class="science__note">
              A well-founded starting point, not a replacement for a professional bike fit: saddle, shoes and how your body
              moves can change the right setup by a few millimetres.
            </p>
            <router-link to="/methodology" class="science__link">Read the full method &rarr;</router-link>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, reactive } from 'vue'
import { useRouter } from 'vue-router'
import HeroBike from '@/components/HeroBike.vue'
import { useAuthStore } from '@/stores/auth'
import { checkMeasurements, loadGuestMeasurements, saveGuestMeasurements } from '@/utils/measurements'
import { track } from '@/utils/track'
import { FIT_REFERENCES as references } from '@/utils/fitResearch'

const auth = useAuthStore()
const router = useRouter()

const DISCIPLINES = [
  { value: 'road', label: 'Road' },
  { value: 'gravel', label: 'Gravel' },
  { value: 'mtb', label: 'Mountain' },
]

// Straight to the results when we already have measurements; otherwise to the form.
const fitLink = computed(() => (auth.user || loadGuestMeasurements() ? '/ranking' : '/body-measurements'))

const saved = loadGuestMeasurements()
const quick = reactive({
  height_cm: saved?.height_cm ?? '',
  inseam_cm: saved?.inseam_cm ?? '',
  type: 'road',
})
const quickErrors = reactive({ height_cm: '', inseam_cm: '' })

function onQuickFit() {
  const merged = { ...(loadGuestMeasurements() || {}), height_cm: quick.height_cm, inseam_cm: quick.inseam_cm }
  const { errors } = checkMeasurements(merged)
  quickErrors.height_cm = errors.height_cm || ''
  quickErrors.inseam_cm = errors.inseam_cm || ''
  if (quickErrors.height_cm || quickErrors.inseam_cm) return
  if (!saveGuestMeasurements(merged)) {
    // Storage blocked or full: the results page would not see these numbers.
    quickErrors.inseam_cm = 'This browser blocked saving your measurements. Allow site storage, or create an account to save them.'
    return
  }
  track('measurements_entered', { from: 'home' })
  router.push({ path: '/ranking', query: { type: quick.type } })
}

const tickerItems = ['Road', 'Gravel', 'Mountain', '20 bikes', "Brands' own geometry", 'Stack and reach', 'Free, no account']

const cards = computed(() => {
  const list = [
    { art: 'size', title: 'Find my size', text: 'The best size of every bike for your body, with the reasons.', to: fitLink.value, button: 'Start' },
    { art: 'compare', title: 'Compare bikes', text: 'Two or three bikes side by side, and how each one fits you.', to: '/compare', button: 'Compare' },
    { art: 'tyre', title: 'Tyre pressure', text: 'Front and rear starting pressure for your weight, tyres and roads.', to: '/tyre-pressure', button: 'Calculate' },
    { art: 'catalogue', title: 'Bike catalogue', text: 'Geometry for every size, straight from the manufacturers.', to: '/bikes', button: 'Browse' },
  ]
  if (auth.user) {
    list.push({ art: 'catalogue', title: 'My bikes', text: 'Keep track of your own bikes and their setup.', to: '/my-bikes', button: 'View my bikes' })
  }
  return list
})

const sheetRows = ['Stem length', 'Spacers', 'Saddle height', 'Saddle setback', 'Bar width', 'Crank length']

const whys = [
  { title: "Brands' own numbers", text: 'Every size uses the geometry chart the manufacturer publishes, with the source and the date we checked it.' },
  { title: 'Stack and reach first', text: 'Not the sticker size. Size names differ between brands; stack and reach, measured from the bottom bracket, do not.' },
  { title: 'No paid placement', text: 'Affiliate links never change which size we recommend. The score comes only from geometry and your body.' },
]

// Each step matches FitAnalysisService.php. Keep the two in step when the method changes.
const steps = [
  {
    id: 'A',
    title: 'Saddle height',
    formula: '<var>H</var><sub>saddle</sub> = 0.883 &times; <var>inseam</var>',
    text: 'Bottom bracket centre to saddle top: the LeMond method, the most widely used starting point. Research on knee angle at the bottom of the stroke shows why it is a start, not the final word.',
    refs: [1, 2, 3, 4],
  },
  {
    id: 'B',
    title: 'Saddle position',
    formula: '<var>x</var> = &minus;<var>H</var> cos &theta;<sub>seat</sub><br><var>y</var> = <var>H</var> sin &theta;<sub>seat</sub>',
    text: "On road and gravel bikes the saddle sits along the frame's own seat angle, so a steeper or slacker frame moves it forward or back. Mountain bikes use a fixed 76.5°, because brands measure their seat angles at very different saddle heights.",
  },
  {
    id: 'C',
    title: 'Hand position',
    formula: '&Delta;<var>x</var> = (<var>torso</var> + <var>arm</var>) &times; <var>k</var><br>drop = <var>H</var> &times; <var>d</var><sub>style</sub>',
    text: 'Torso = height minus inseam; arm = half the difference between arm span and shoulder width. Riding style, flexibility, experience and back, neck or hand pain shift the target higher and shorter.',
  },
  {
    id: 'D',
    title: 'Frame check',
    formula: 'bar = (<var>reach</var>, <var>stack</var>)<br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;+ spacers + stem',
    text: 'For each size we try every stem length (10 mm steps) and spacer stack (5 mm steps) along the real head angle. Good fit: hands within about 12 mm of the target with normal parts.',
  },
]

// Counted from app/database/data/bikes.csv and the stem/spacer ranges in FitAnalysisService.php.
const figures = [
  { label: 'Bike models', value: '20' },
  { label: 'Frame sizes', value: '122' },
  { label: 'Setups tested per size', value: 'up to 80' },
  { label: 'Paid rankings', value: '0' },
]

</script>

<style scoped>
/* ---------- Hero ---------- */
.hero {
  position: relative;
  background: var(--rl-night);
  color: var(--rl-on-dark);
  overflow: hidden;
  padding-top: 84px; /* room for the overlay header */
}
.hero__grid {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(to right, rgba(255, 255, 255, 0.035) 1px, transparent 1px),
    linear-gradient(to bottom, rgba(255, 255, 255, 0.035) 1px, transparent 1px);
  background-size: 80px 80px;
  pointer-events: none;
}
.hero__inner {
  position: relative;
  max-width: var(--rl-max);
  margin: 0 auto;
  padding: 0 var(--rl-gutter) 56px;
  min-height: 970px;
  display: flex;
  flex-direction: column;
  justify-content: flex-end;
}
.hero__bike {
  position: absolute;
  top: 0;
  right: var(--rl-gutter);
  width: min(940px, 64%);
  pointer-events: none;
}
.hero__copy {
  position: relative;
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 32px;
}
.hero__eyebrow {
  flex-basis: 100%;
  color: var(--rl-accent);
  margin: 0 0 -12px;
}
.hero__title {
  margin: 0;
  font-size: clamp(60px, 10.6vw, 172px);
  text-shadow: 0 2px 40px rgba(16, 17, 16, 0.6);
}
.hero__side {
  display: flex;
  flex-direction: column;
  gap: 22px;
  max-width: 360px;
}
.hero__lead {
  margin: 0;
  font-size: 17px;
  line-height: 1.5;
  color: #d6d8d4;
}
.hero__cta {
  align-self: flex-start;
  display: inline-flex;
  align-items: center;
  gap: 14px;
  padding: 16px 26px;
  font-size: 20px;
  font-weight: 700;
}

@media (max-width: 900px) {
  .hero__inner {
    min-height: 0;
    padding-top: 8px;
  }
  .hero__bike {
    position: relative;
    top: auto;
    right: auto;
    width: 100%;
    margin: 0 0 8px;
  }
}

/* ---------- Ticker ---------- */
.ticker {
  background: var(--rl-accent);
  color: var(--rl-ink);
  border-top: 2px solid var(--rl-ink);
  border-bottom: 2px solid var(--rl-ink);
  overflow: hidden;
}
.ticker__track {
  display: flex;
  width: max-content;
  padding: 14px 0;
  animation: ticker 40s linear infinite;
}
.ticker__item {
  font-family: var(--rl-font-mono);
  font-weight: 700;
  font-size: 17px;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  white-space: nowrap;
}
.ticker__star {
  display: inline-block;
  margin: 0 28px;
}
@keyframes ticker {
  to {
    transform: translateX(-50%);
  }
}
@media (prefers-reduced-motion: reduce) {
  .ticker__track {
    animation: none;
  }
}

/* ---------- Sections ---------- */
.section {
  max-width: var(--rl-max);
  margin: 0 auto;
  padding: clamp(72px, 9vw, 128px) var(--rl-gutter);
}
.section__head {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin-bottom: 56px;
}
.section__head--center {
  align-items: center;
  text-align: center;
}
.section__title {
  margin: 0;
  font-size: clamp(40px, 4.8vw, 68px);
  line-height: 0.95;
}

/* ---------- Tools ---------- */
.tools {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 28px 24px;
}
.tool {
  display: flex;
  flex-direction: column;
  gap: 14px;
  text-decoration: none;
  color: var(--rl-ink);
}
.tool__art {
  aspect-ratio: 4 / 5;
  background: var(--rl-mist);
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background-color 0.2s ease;
}
.tool__art svg {
  width: 62%;
  height: auto;
  transition: transform 0.35s cubic-bezier(0.2, 0.8, 0.2, 1);
}
.tool:hover .tool__art,
.tool:focus-visible .tool__art {
  background: var(--rl-ink);
}
.tool:hover .tool__art svg,
.tool:focus-visible .tool__art svg {
  transform: scale(1.06);
}
.tool:hover .art-line,
.tool:focus-visible .art-line {
  stroke: #fff;
}
.tool:hover .art-ink-fill,
.tool:focus-visible .art-ink-fill {
  fill: #fff;
}
.tool__title {
  margin: 4px 0 0;
  font-size: 30px;
  letter-spacing: 0.02em;
}
.tool__text {
  margin: 0;
  font-size: 15px;
  line-height: 1.5;
  color: var(--rl-muted);
}
.tool .rl-link {
  align-self: flex-start;
  margin-top: auto;
}

.art-line {
  fill: none;
  stroke: var(--rl-ink);
  stroke-width: 3;
  stroke-linejoin: round;
  stroke-linecap: round;
  transition: stroke 0.2s ease;
}
.art-thick {
  stroke-width: 6;
}
.art-accent {
  fill: none;
  stroke: #6f9a00;
  stroke-width: 3;
  stroke-linejoin: round;
  stroke-linecap: round;
}
.tool:hover .art-accent,
.tool:focus-visible .art-accent {
  stroke: var(--rl-accent);
}
.art-accent-dash {
  fill: none;
  stroke: #6f9a00;
  stroke-width: 2;
  stroke-dasharray: 5 5;
}
.art-accent-fill {
  fill: #6f9a00;
}
.art-accent-block {
  fill: var(--rl-accent);
}
.art-ink-fill {
  fill: var(--rl-ink);
}

/* ---------- Quick fit ---------- */
.quick {
  background: var(--rl-accent);
  color: var(--rl-ink);
}
.quick__inner {
  max-width: var(--rl-max);
  margin: 0 auto;
  padding: clamp(64px, 8vw, 112px) var(--rl-gutter);
  display: flex;
  flex-wrap: wrap;
  gap: 48px;
  align-items: flex-end;
}
.quick__head {
  flex: 1 1 420px;
  min-width: 0;
}
.quick__eyebrow {
  color: var(--rl-ink);
}
.quick__title {
  margin: 12px 0 0;
  font-size: clamp(64px, 9vw, 140px);
}
.quick__form {
  flex: 1 1 520px;
  min-width: 0;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}
.quick__field {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.quick__label {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}
.quick__input {
  height: 60px;
  padding: 0 16px;
  border: 2px solid var(--rl-ink);
  background: transparent;
  font: 600 22px var(--rl-font-body);
  color: var(--rl-ink);
  border-radius: 0;
  width: 100%;
}
.quick__input::placeholder {
  color: rgba(11, 11, 11, 0.45);
}
.quick__input:focus {
  outline: 3px solid var(--rl-ink);
  outline-offset: 2px;
}
.quick__error {
  min-height: 1.2em;
  font-size: 13px;
  font-weight: 600;
}
.quick__types {
  grid-column: 1 / -1;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  border: 0;
  padding: 0;
  margin: 0;
}
.quick__type {
  flex: 1 1 120px;
  height: 52px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 2px solid var(--rl-ink);
  background: transparent;
  color: var(--rl-ink);
  font: 700 18px var(--rl-font-display);
  letter-spacing: 0.08em;
  text-transform: uppercase;
  text-decoration: none;
  cursor: pointer;
}
.quick__type:hover {
  background: rgba(11, 11, 11, 0.08);
}
.quick__type--on,
.quick__type--on:hover {
  background: var(--rl-ink);
  color: var(--rl-accent);
}
.quick__submit {
  grid-column: 1 / -1;
  display: block;
  height: 64px;
  line-height: 64px;
  border: 0;
  background: var(--rl-ink);
  color: #fff;
  font: 700 22px var(--rl-font-display);
  letter-spacing: 0.08em;
  text-transform: uppercase;
  text-decoration: none;
  cursor: pointer;
}
.quick__submit:hover {
  background: #262826;
  color: #fff;
}
.quick__note,
.quick__signed-in {
  grid-column: 1 / -1;
  margin: 0;
  font-size: 14px;
}
.quick__signed-in {
  font-size: 17px;
}
@media (max-width: 520px) {
  .quick__form {
    grid-template-columns: minmax(0, 1fr);
  }
}

/* ---------- Report ---------- */
.report {
  display: flex;
  flex-wrap: wrap;
  gap: 56px;
  align-items: center;
}
.report__sheet {
  flex: 1 1 460px;
  min-width: 0;
  aspect-ratio: 5 / 4;
  background: var(--rl-mist);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 32px;
}
.sheet {
  width: min(380px, 100%);
  background: #fff;
  border: 2px solid var(--rl-ink);
  padding: 22px 22px 18px;
  transform: rotate(-3deg);
  box-shadow: 14px 14px 0 var(--rl-ink);
  display: flex;
  flex-direction: column;
  gap: 12px;
  font-family: var(--rl-font-mono);
  font-size: 11px;
  letter-spacing: 0.06em;
  text-transform: uppercase;
}
.sheet__top {
  display: flex;
  justify-content: space-between;
  padding-bottom: 10px;
  border-bottom: 2px solid var(--rl-ink);
  font-weight: 700;
}
.sheet__bike {
  display: flex;
  flex-direction: column;
  gap: 6px;
  padding-bottom: 6px;
}
.sheet__label {
  color: var(--rl-muted-2);
}
.sheet__row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  padding-bottom: 8px;
  border-bottom: 1px dashed var(--rl-line);
}
.sheet__bar {
  width: 64px;
  height: 10px;
  background: var(--rl-ink);
}
.sheet__bar--wide {
  width: 70%;
  height: 14px;
}
.sheet__foot {
  display: flex;
  justify-content: flex-end;
  padding-top: 4px;
}
.sheet__stamp {
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  font-size: 22px;
  letter-spacing: 0.04em;
  background: var(--rl-accent);
  padding: 2px 12px;
  transform: rotate(-4deg);
}
.report__copy {
  flex: 1 1 420px;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 20px;
}
.report__text {
  margin: 0;
  font-size: 17px;
  line-height: 1.55;
  color: var(--rl-muted);
  max-width: 480px;
}
.prices {
  margin: 0;
  max-width: 480px;
  border-top: 1px solid var(--rl-ink);
}
.prices__row {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  padding: 14px 0;
  border-bottom: 1px solid var(--rl-line);
}
.prices dt {
  font-family: var(--rl-font-display);
  font-weight: 600;
  font-size: 20px;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}
.prices dd {
  margin: 0;
  font-family: var(--rl-font-display);
  font-weight: 700;
  font-size: 36px;
}
.report__cta {
  align-self: flex-start;
  padding: 16px 28px;
  font-size: 20px;
}

/* ---------- Why ---------- */
.why {
  background: var(--rl-night);
  color: var(--rl-on-dark);
}
.why__inner {
  max-width: var(--rl-max);
  margin: 0 auto;
  padding: clamp(72px, 9vw, 128px) var(--rl-gutter);
}
.why__head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 24px 64px;
  margin-bottom: 56px;
}
.why__lede {
  max-width: 520px;
  margin: 0;
  font-size: 17px;
  line-height: 1.6;
  color: var(--rl-on-dark-muted);
}
.why__title {
  margin: 0;
  font-size: clamp(48px, 6vw, 96px);
}
.why__grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 40px;
}
.why__item {
  display: flex;
  flex-direction: column;
  gap: 12px;
  border-top: 2px solid var(--rl-accent);
  padding-top: 20px;
}
.why__num {
  font-family: var(--rl-font-mono);
  font-size: 13px;
  color: var(--rl-accent);
}
.why__item-title {
  margin: 0;
  font-size: 30px;
}
.why__text {
  margin: 0;
  font-size: 16px;
  line-height: 1.55;
  color: var(--rl-on-dark-muted);
}
/* ---------- The method ---------- */
.science {
  margin-top: clamp(64px, 8vw, 104px);
}
.science__bar {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  justify-content: space-between;
  gap: 8px 24px;
  padding-bottom: 16px;
  border-bottom: 1px solid var(--rl-line-dark);
}
.science__title,
.refs__title {
  margin: 0;
  font-family: var(--rl-font-display);
  font-weight: 700;
  text-transform: uppercase;
  font-size: clamp(32px, 3.4vw, 48px);
  line-height: 1;
}
.science__tag {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--rl-on-dark-muted);
}
.steps {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
  border-left: 1px solid var(--rl-line-dark);
}
.step {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 28px 24px 32px;
  border-right: 1px solid var(--rl-line-dark);
  border-bottom: 1px solid var(--rl-line-dark);
}
.step__id {
  font-family: var(--rl-font-mono);
  font-size: 13px;
  color: var(--rl-accent);
}
.step__title {
  margin: 0;
  font-family: var(--rl-font-display);
  font-weight: 700;
  text-transform: uppercase;
  font-size: 24px;
}
.step__formula {
  margin: 0;
  padding: 14px 16px;
  background: var(--rl-night-2);
  border-left: 2px solid var(--rl-accent);
  font-family: var(--rl-font-mono);
  font-size: 14px;
  line-height: 1.5;
  color: var(--rl-on-dark);
  overflow-wrap: anywhere;
}
.step__formula :deep(var) {
  font-style: italic;
  color: var(--rl-accent);
}
.step__text {
  margin: 0;
  font-size: 15px;
  line-height: 1.55;
  color: var(--rl-on-dark-muted);
}
.step__refs {
  margin: auto 0 0;
  font-family: var(--rl-font-mono);
  font-size: 12px;
  color: var(--rl-on-dark-muted);
}
.step__ref {
  margin-left: 6px;
  color: var(--rl-accent);
  text-decoration: none;
}
.step__ref:hover {
  text-decoration: underline;
}
.figures {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 0;
  margin: 0;
  border-bottom: 1px solid var(--rl-line-dark);
}
.figure {
  padding: 32px 24px 28px 0;
}
.figure__label {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  font-weight: 400;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--rl-on-dark-muted);
}
.figure__value {
  margin: 6px 0 0;
  font-family: var(--rl-font-display);
  font-weight: 700;
  font-size: clamp(44px, 5vw, 64px);
  line-height: 1;
  color: var(--rl-on-dark);
}
.refs {
  display: grid;
  grid-template-columns: minmax(200px, 1fr) 3fr;
  gap: 24px 48px;
  padding: 48px 0 40px;
  border-bottom: 1px solid var(--rl-line-dark);
}
.refs__list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 20px;
}
.ref {
  display: flex;
  gap: 16px;
  scroll-margin-top: 120px;
}
.ref__num {
  flex: 0 0 32px;
  font-family: var(--rl-font-mono);
  font-size: 13px;
  color: var(--rl-accent);
}
.ref__body {
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.ref__cite {
  font-size: 15px;
  line-height: 1.5;
  color: var(--rl-on-dark);
}
.ref__use {
  font-size: 14px;
  line-height: 1.5;
  color: var(--rl-on-dark-muted);
}
.ref__link {
  align-self: flex-start;
  font-family: var(--rl-font-mono);
  font-size: 12px;
  color: var(--rl-accent);
}
.science__foot {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 16px 48px;
  padding-top: 32px;
}
.science__note {
  max-width: 640px;
  margin: 0;
  font-size: 14px;
  line-height: 1.55;
  color: var(--rl-on-dark-muted);
}
.science__link {
  font-family: var(--rl-font-display);
  font-weight: 700;
  text-transform: uppercase;
  font-size: 20px;
  letter-spacing: 0.02em;
  color: var(--rl-ink);
  background: var(--rl-accent);
  padding: 12px 22px;
  text-decoration: none;
}
.science__link:hover {
  background: var(--rl-on-dark);
  color: var(--rl-ink);
}
@media (max-width: 720px) {
  .refs {
    grid-template-columns: 1fr;
  }
  .steps {
    border-left: 0;
  }
  .step {
    border-right: 0;
    padding: 24px 0 28px;
  }
}
</style>
