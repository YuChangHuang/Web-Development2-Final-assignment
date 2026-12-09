<template>
  <PageHeader :eyebrow="t('method.eyebrow')" :title="t('method.title')">
    <template #lead>
      {{ t('method.lead') }}
    </template>
    <dl class="mh-figures">
      <div v-for="f in figures" :key="f.label" class="mh-figure">
        <dt>{{ f.label }}</dt>
        <dd>{{ f.value }}</dd>
      </div>
    </dl>
  </PageHeader>

  <div class="m">
    <nav class="m-toc" :aria-label="t('method.tocAria')">
      <span class="m-eyebrow">{{ t('method.tocAria') }}</span>
      <ol>
        <li v-for="s in toc" :key="s.id"><a :href="'#' + s.id">{{ s.label }}</a></li>
      </ol>
    </nav>

    <section id="overview" class="m-section">
      <span class="m-eyebrow">{{ t('method.ovEyebrow') }}</span>
      <h2 class="m-h2">{{ t('method.ovTitle') }}</h2>
      <p class="m-lead">{{ t('method.ovLead') }}</p>
      <ol class="m-steps">
        <li v-for="st in steps" :key="st.id" class="m-step">
          <span class="m-step__id">{{ st.id }}</span>
          <h3 class="m-step__title"><a :href="'#' + st.anchor">{{ st.title }}</a></h3>
          <p class="m-step__text">{{ st.text }}</p>
        </li>
      </ol>
    </section>

    <section id="saddle" class="m-section">
      <span class="m-eyebrow">{{ t('method.sadEyebrow') }}</span>
      <h2 class="m-h2">{{ t('method.sadTitle') }}</h2>
      <div class="m-cols">
        <div>
          <Rich k="method.sadP1" tag="p" />
          <h3 class="m-h3">{{ t('method.sadModel') }}</h3>
          <Rich k="method.sadP2" tag="p" />
          <div class="m-formula">
            <div><var>D</var> = |hip − ankle|</div>
            <div>θ<sub>knee</sub> = 180° − arccos( (<var>T</var>² + <var>S</var>² − <var>D</var>²) / 2<var>TS</var> )</div>
            <div class="m-formula__note">{{ t('method.formulaNote') }}</div>
          </div>
          <table class="m-table">
            <caption>{{ t('method.capTargets') }}</caption>
            <tbody>
              <tr><th>{{ t('method.rowKnee') }}</th><td>36°</td><td><Rich k="method.rowKneeNote" /></td></tr>
              <tr><th>{{ t('method.rowAnkle') }}</th><td>116°</td><td>{{ t('method.rowAnkleNote') }}</td></tr>
              <tr><th>{{ t('method.rowLow') }}</th><td>{{ t('method.rowLowVal') }}</td><td>{{ t('method.rowLowNote') }}</td></tr>
              <tr><th>{{ t('method.rowHigh') }}</th><td>{{ t('method.rowHighVal') }}</td><td>{{ t('method.rowHighNote') }}</td></tr>
              <tr><th>{{ t('method.rowSeg') }}</th><td>{{ t('method.rowSegVal') }}</td><td><Rich k="method.rowSegNote" /></td></tr>
              <tr><th>{{ t('method.rowCrank') }}</th><td>{{ t('method.rowCrankVal') }}</td><td>{{ t('method.rowCrankNote') }}</td></tr>
              <tr><th>{{ t('method.rowSeat') }}</th><td>{{ t('method.rowSeatVal') }}</td><td>{{ t('method.rowSeatNote') }}</td></tr>
            </tbody>
          </table>
          <Rich k="method.sadStatic" tag="p" class="m-small" />
        </div>

        <div class="m-lab" aria-labelledby="lab-title">
          <div class="m-lab__head">
            <span class="m-eyebrow m-eyebrow--dark">{{ t('method.labEyebrow') }}</span>
            <h3 id="lab-title" class="m-lab__title">{{ t('method.labTitle') }}</h3>
          </div>
          <svg class="m-lab__svg" :viewBox="viewBox" role="img" :aria-label="svgLabel">
            <circle :cx="0" :cy="0" :r="lab.crankMm" class="svg-crank" />
            <line :x1="0" :y1="0" :x2="pts.saddle.x" :y2="-pts.saddle.y" class="svg-frame" />
            <line :x1="0" :y1="0" :x2="0" :y2="lab.crankMm" class="svg-crankarm" />
            <rect :x="pts.saddle.x - 120" :y="-pts.saddle.y - 14" width="250" height="14" rx="7" class="svg-saddle" />
            <template v-if="pose">
              <polyline :points="legPoints" class="svg-leg" />
              <circle v-for="(p, k) in pose.points" :key="k" :cx="p.x" :cy="-p.y" r="11" class="svg-joint" />
              <text :x="pose.points.knee.x + 26" :y="-pose.points.knee.y + 8" class="svg-label">{{ pose.knee.toFixed(0) }}°</text>
              <text :x="pose.points.ankle.x - 150" :y="-pose.points.ankle.y + 10" class="svg-label svg-label--muted">{{ pose.ankle.toFixed(0) }}°</text>
            </template>
            <circle :cx="0" :cy="0" r="14" class="svg-bb" />
            <text :x="30" :y="-20" class="svg-label svg-label--muted">{{ t('method.bb') }}</text>
          </svg>
          <div class="m-lab__controls">
            <label>{{ t('method.labHeight') }} <output>{{ lab.heightCm }} cm</output>
              <input v-model.number="lab.heightCm" type="range" min="150" max="205" step="1" />
            </label>
            <label>{{ t('method.labInseam') }} <output>{{ lab.inseamCm }} cm</output>
              <input v-model.number="lab.inseamCm" type="range" min="65" max="100" step="0.5" />
            </label>
            <label>{{ t('method.labCrank') }} <output>{{ lab.crankMm }} mm</output>
              <input v-model.number="lab.crankMm" type="range" min="155" max="180" step="2.5" />
            </label>
            <label>{{ t('method.labSeat') }} <output>{{ lab.seatAngle }}°</output>
              <input v-model.number="lab.seatAngle" type="range" min="71" max="77" step="0.5" />
            </label>
            <label>{{ t('method.labFlex') }}
              <select v-model="lab.flex">
                <option value="low">{{ t('method.flexLow') }}</option>
                <option value="medium">{{ t('method.flexMed') }}</option>
                <option value="high">{{ t('method.flexHigh') }}</option>
              </select>
            </label>
          </div>
          <dl class="m-lab__out">
            <div><dt>{{ t('method.labModel') }}</dt><dd>{{ shModel }} mm</dd></div>
            <div><dt>{{ t('method.labLemond') }}</dt><dd>{{ shLemond }} mm</dd></div>
            <div><dt>{{ t('method.labDiff') }}</dt><dd>{{ diffText }}</dd></div>
          </dl>
          <p class="m-lab__note">{{ t('method.labNote') }}</p>
        </div>
      </div>

      <h3 class="m-h3">{{ t('method.calibTitle') }}</h3>
      <p>{{ t('method.calib', { hip: HIP_ABOVE_SADDLE_MM, pedal: PEDAL_STACK_MM }) }}</p>
    </section>

    <section id="position" class="m-section">
      <span class="m-eyebrow">{{ t('method.posEyebrow') }}</span>
      <h2 class="m-h2">{{ t('method.posTitle') }}</h2>
      <div class="m-formula">
        <div><var>x</var><sub>saddle</sub> = −<var>H</var> · cos θ<sub>seat</sub></div>
        <div><var>y</var><sub>saddle</sub> = <var>H</var> · sin θ<sub>seat</sub></div>
      </div>
      <p>{{ t('method.posP') }}</p>
    </section>

    <section id="bar" class="m-section">
      <span class="m-eyebrow">{{ t('method.barEyebrow') }}</span>
      <h2 class="m-h2">{{ t('method.barTitle') }}</h2>
      <Rich k="method.barP" tag="p" />
      <div class="m-table-wrap">
        <table class="m-table m-table--grid">
          <caption>{{ t('method.capRef') }}</caption>
          <thead>
            <tr><th></th><th>{{ t('method.thRoad') }}</th><th>{{ t('method.thGravel') }}</th><th>{{ t('method.thMtb') }}</th><th>{{ t('method.thStudy') }}</th></tr>
          </thead>
          <tbody>
            <tr><th><var>k</var><sub>reach</sub></th><td>38.1%</td><td>36.6%</td><td>39.1%</td><td>35.9 ± 1.2%</td></tr>
            <tr><th>{{ t('method.rowDropRace') }}</th><td>15.5%</td><td>9.5%</td><td>4.8%</td><td rowspan="3">13.0 ± 3.6%</td></tr>
            <tr><th>{{ t('method.rowDropSport') }}</th><td>13.0%</td><td>7.0%</td><td>1.8%</td></tr>
            <tr><th>{{ t('method.rowDropComfort') }}</th><td>10.0%</td><td>4.5%</td><td>−1.2%</td></tr>
          </tbody>
        </table>
      </div>
      <p class="m-small">{{ t('method.barSmall') }}</p>
      <table class="m-table">
        <caption>{{ t('method.capAnswers') }}</caption>
        <tbody>
          <tr><th>{{ t('method.ansStyle') }}</th><td>{{ t('method.ansStyleVal') }}</td><td>{{ t('method.ansStyleNote') }}</td></tr>
          <tr><th>{{ t('method.ansFlex') }}</th><td>{{ t('method.ansFlexVal') }}</td><td><Rich k="method.ansFlexNote" /></td></tr>
          <tr><th>{{ t('method.ansNew') }}</th><td>{{ t('method.ansNewVal') }}</td><td>{{ t('method.ansNewNote') }}</td></tr>
          <tr><th>{{ t('method.ansBack') }}</th><td>{{ t('method.ansBackVal') }}</td><td>{{ t('method.ansBackNote') }}</td></tr>
          <tr><th>{{ t('method.ansHand') }}</th><td>{{ t('method.ansHandVal') }}</td><td>{{ t('method.ansHandNote') }}</td></tr>
          <tr><th>{{ t('method.ansShort') }}</th><td>{{ t('method.ansShortVal') }}</td><td>{{ t('method.ansShortNote') }}</td></tr>
        </tbody>
      </table>
    </section>

    <section id="frame" class="m-section">
      <span class="m-eyebrow">{{ t('method.frmEyebrow') }}</span>
      <h2 class="m-h2">{{ t('method.frmTitle') }}</h2>
      <Rich k="method.frmP" tag="p" />
      <div class="m-formula">
        <div>bar = (reach, stack) + (spacers + 35 mm) · steerer + stem · <var>u</var><sub>stem</sub></div>
        <div>{{ t('method.formulaMiss') }}</div>
        <div>{{ t('method.formulaCost') }}</div>
      </div>
      <p>{{ t('method.frmP2') }}</p>
      <div class="m-verdicts">
        <div class="m-verdict"><span class="fit-verdict fit-verdict--recommended">{{ t('fit.verdict.recommended') }}</span><p>{{ t('method.verdictGoodP') }}</p></div>
        <div class="m-verdict"><span class="fit-verdict fit-verdict--adjust">{{ t('fit.verdict.adjust') }}</span><p>{{ t('method.verdictAdjP') }}</p></div>
        <div class="m-verdict"><span class="fit-verdict fit-verdict--not_recommended">{{ t('fit.verdict.not_recommended') }}</span><p>{{ t('method.verdictPoorP') }}</p></div>
      </div>
      <p class="m-small">{{ t('method.frmSmall') }}</p>
    </section>

    <section id="parts" class="m-section">
      <span class="m-eyebrow">{{ t('method.partsEyebrow') }}</span>
      <h2 class="m-h2">{{ t('method.partsTitle') }}</h2>
      <Rich k="method.partsP" tag="p" />
    </section>

    <section id="own-bike" class="m-section">
      <span class="m-eyebrow">{{ t('method.ownEyebrow') }}</span>
      <h2 class="m-h2">{{ t('method.ownTitle') }}</h2>
      <p>{{ t('method.ownP') }}</p>
      <table class="m-table">
        <caption>{{ t('method.capKeep') }}</caption>
        <tbody>
          <tr><th>{{ t('method.ownFrame') }}</th><td>{{ t('method.ownFrameNote') }}</td></tr>
          <tr><th>{{ t('method.ownSh') }}</th><td>{{ t('method.ownShNote') }}</td></tr>
          <tr><th>{{ t('method.ownSet') }}</th><td>{{ t('method.ownSetNote') }}</td></tr>
          <tr><th>{{ t('method.ownStem') }}</th><td>{{ t('method.ownStemNote') }}</td></tr>
          <tr><th>{{ t('method.ownBar') }}</th><td>{{ t('method.ownBarNote') }}</td></tr>
          <tr><th>{{ t('method.ownCrank') }}</th><td>{{ t('method.ownCrankNote') }}</td></tr>
        </tbody>
      </table>
      <p class="m-small">{{ t('method.ownSmall') }}</p>
      <h3 class="m-h3">{{ t('method.evTitle') }}</h3>
      <p class="m-small">{{ t('method.evLead') }}</p>
      <ol class="m-refs">
        <li v-for="r in reportEvidence" :id="'ref-' + r.id" :key="r.id" class="m-ref">
          <p class="m-ref__cite">{{ r.cite }}</p>
          <p class="m-ref__use">{{ t('method.evidence.' + r.id) }}</p>
          <a v-if="r.url" :href="r.url" class="m-ref__link" target="_blank" rel="noopener">{{ linkLabel(r) }}</a>
        </li>
      </ol>
    </section>

    <section id="video" class="m-section">
      <span class="m-eyebrow">{{ t('method.vidEyebrow') }}</span>
      <h2 class="m-h2">{{ t('method.vidTitle') }}</h2>
      <p>{{ t('method.vidP1') }}</p>
      <p>{{ t('method.vidP2') }}</p>
      <table class="m-table">
        <caption>{{ t('method.vidCap') }}</caption>
        <tbody>
          <tr v-for="r in VIDEO_ROWS" :key="r"><th>{{ t('vc.joint.' + r) }}</th><td>{{ t('method.vidRow.' + r) }}</td></tr>
        </tbody>
      </table>
      <p>{{ t('method.vidP3') }}</p>
      <p class="m-small">{{ t('method.vidSmall') }}</p>
      <ol class="m-refs">
        <li v-for="r in videoEvidence" :id="'ref-' + r.id" :key="r.id" class="m-ref">
          <p class="m-ref__cite">{{ r.cite }}</p>
          <p class="m-ref__use">{{ t('method.vidEv.' + r.id) }}</p>
          <a v-if="r.url" :href="r.url" class="m-ref__link" target="_blank" rel="noopener">{{ r.linkText }}</a>
        </li>
      </ol>
      <router-link to="/video-check" class="btn btn-outline-dark mt-2">{{ t('nav.videoCheck') }} →</router-link>
    </section>

    <section id="data" class="m-section">
      <span class="m-eyebrow">{{ t('method.dataEyebrow') }}</span>
      <h2 class="m-h2">{{ t('method.dataTitle') }}</h2>
      <p>{{ t('method.dataP') }}</p>
    </section>

    <section id="limits" class="m-section">
      <span class="m-eyebrow">{{ t('method.limEyebrow') }}</span>
      <h2 class="m-h2">{{ t('method.limTitle') }}</h2>
      <ul class="m-list">
        <li>{{ t('method.lim1') }}</li>
        <li>{{ t('method.lim2') }}</li>
        <li>{{ t('method.lim3') }}</li>
        <li>{{ t('method.lim4') }}</li>
      </ul>
      <Rich k="method.limP" tag="p" />
    </section>

    <section id="references" class="m-section">
      <span class="m-eyebrow">{{ t('method.refEyebrow') }}</span>
      <h2 class="m-h2">{{ t('method.refTitle') }}</h2>
      <ol class="m-refs">
        <li v-for="r in references" :id="'ref-' + r.id" :key="r.id" class="m-ref">
          <p class="m-ref__cite">{{ r.cite }}</p>
          <p class="m-ref__use">{{ t('method.uses.' + r.id) }}</p>
          <a v-if="r.url" :href="r.url" class="m-ref__link" target="_blank" rel="noopener">{{ linkLabel(r) }}</a>
        </li>
      </ol>
      <p class="m-small">{{ t('method.lemond') }}</p>
    </section>

    <div class="m-cta">
      <p>{{ t('method.cta') }}</p>
      <router-link to="/ranking" class="btn btn-accent">{{ t('nav.findSize') }}</router-link>
    </div>
  </div>
</template>

<script setup>
import Rich from '@/components/RichText.vue'
import { computed, reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import { FIT_REFERENCES as references, REPORT_EVIDENCE as reportEvidence, VIDEO_EVIDENCE as videoEvidence } from '@/utils/fitResearch'
const VIDEO_ROWS = ['knee', 'trunk', 'hip', 'elbow', 'shoulder', 'ankle']
import { HIP_ABOVE_SADDLE_MM, PEDAL_STACK_MM, saddleHeight } from '@/utils/riderModel'

const { t } = useI18n()

const figures = computed(() => [
  { label: t('method.figModels'), value: '215' },
  { label: t('method.figSizes'), value: '1394' },
  { label: t('method.figKnee'), value: '36°' },
  { label: t('method.figSetups'), value: '80' },
])

const toc = computed(() => [
  { id: 'overview', label: t('method.tocOverview') },
  { id: 'saddle', label: t('method.tocSaddle') },
  { id: 'position', label: t('method.tocPosition') },
  { id: 'bar', label: t('method.tocBar') },
  { id: 'frame', label: t('method.tocFrame') },
  { id: 'parts', label: t('method.tocParts') },
  { id: 'data', label: t('method.tocData') },
  { id: 'limits', label: t('method.tocLimits') },
  { id: 'references', label: t('method.tocReferences') },
])

const steps = computed(() => [
  { id: 'A', anchor: 'saddle', title: t('method.stepA'), text: t('method.stepAText') },
  { id: 'B', anchor: 'position', title: t('method.stepB'), text: t('method.stepBText') },
  { id: 'C', anchor: 'bar', title: t('method.stepC'), text: t('method.stepCText') },
  { id: 'D', anchor: 'frame', title: t('method.stepD'), text: t('method.stepDText') },
])

function linkLabel(r) {
  if (r.linkText === 'Full text (PDF)') return t('method.fullText')
  if (r.linkText === 'PubMed') return t('method.pubmed')
  return r.linkText
}

// Live calculator: same model as the server (RiderModel.php).
const lab = reactive({ heightCm: 180, inseamCm: 84.5, crankMm: 172.5, seatAngle: 73.5, flex: 'medium' })
const kneeTarget = computed(() => 36 + ({ low: 3, medium: 0, high: -2 })[lab.flex])
const result = computed(() => saddleHeight({
  heightCm: lab.heightCm,
  inseamCm: lab.inseamCm,
  crankMm: lab.crankMm,
  seatAngleDeg: lab.seatAngle,
  kneeDeg: kneeTarget.value,
}))
const pose = computed(() => result.value.pose)
const shModel = computed(() => Math.round(result.value.saddleHeight))
const shLemond = computed(() => Math.round(0.883 * lab.inseamCm * 10))
const diffText = computed(() => {
  const d = shModel.value - shLemond.value
  return `${d > 0 ? '+' : ''}${d} mm`
})
const pts = computed(() => {
  const a = (lab.seatAngle * Math.PI) / 180
  const sh = result.value.saddleHeight
  return { saddle: { x: -sh * Math.cos(a), y: sh * Math.sin(a) } }
})
const legPoints = computed(() => {
  if (!pose.value) return ''
  const p = pose.value.points
  return [p.hip, p.knee, p.ankle, p.ball].map((q) => `${q.x.toFixed(1)},${(-q.y).toFixed(1)}`).join(' ')
})
const viewBox = '-420 -980 820 1220'
const svgLabel = computed(() => t('method.labAlt', {
  height: shModel.value,
  knee: pose.value ? pose.value.knee.toFixed(0) : 36,
}))
</script>

<style scoped>
.mh-figures {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  margin: 0;
  border-top: 1px solid var(--rl-line-dark);
}
.mh-figure {
  padding: 24px 24px 8px 0;
}
.mh-figure dt {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  font-weight: 400;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--rl-on-dark-muted);
}
.mh-figure dd {
  margin: 4px 0 0;
  font-family: var(--rl-font-display);
  font-weight: 700;
  font-size: clamp(40px, 4.5vw, 60px);
  line-height: 1;
  color: #fff;
}

.m {
  max-width: 1120px;
  margin: 0 auto;
}
.m-eyebrow {
  display: block;
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--rl-muted-2);
  margin-bottom: 10px;
}
.m-eyebrow--dark {
  color: var(--rl-accent);
}
.m-toc {
  border-top: 2px solid var(--rl-ink);
  padding: 16px 0 8px;
}
.m-toc ol {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-wrap: wrap;
  gap: 6px 24px;
}
.m-toc a {
  font-family: var(--rl-font-display);
  font-weight: 700;
  text-transform: uppercase;
  font-size: 17px;
  letter-spacing: 0.02em;
  text-decoration: none;
  color: var(--rl-ink);
}
.m-toc a:hover {
  text-decoration: underline;
}
.m-section {
  padding: clamp(40px, 6vw, 72px) 0 0;
  scroll-margin-top: 90px;
}
.m-h2 {
  margin: 0 0 18px;
  font-size: clamp(32px, 4vw, 52px);
}
.m-h3 {
  margin: 28px 0 10px;
  font-size: 22px;
}
.m-section p,
.m-list li {
  font-size: 16px;
  line-height: 1.65;
  max-width: 72ch;
}
.m-lead {
  font-size: 18px !important;
}
.m-small {
  font-size: 14px !important;
  color: var(--rl-muted-2);
}
.m-cite {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  white-space: nowrap;
  text-decoration: none;
  color: var(--rl-ink);
  background: var(--rl-mist);
  padding: 1px 5px;
}
.m-cite:hover {
  background: var(--rl-accent);
}
.m-steps {
  list-style: none;
  padding: 0;
  margin: 28px 0 0;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 24px;
}
.m-step {
  border-top: 2px solid var(--rl-ink);
  padding-top: 14px;
}
.m-step__id {
  font-family: var(--rl-font-mono);
  font-size: 13px;
  color: var(--rl-muted-2);
}
.m-step__title {
  margin: 6px 0 8px;
  font-size: 26px;
}
.m-step__title a {
  color: inherit;
  text-decoration: none;
}
.m-step__text {
  font-size: 15px !important;
  color: var(--rl-muted);
  margin: 0;
}
.m-cols {
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
  gap: 40px;
  align-items: start;
}
.m-formula {
  margin: 18px 0;
  padding: 16px 20px;
  background: var(--rl-night);
  color: #fff;
  border-left: 3px solid var(--rl-accent);
  font-family: var(--rl-font-mono);
  font-size: 14px;
  line-height: 1.9;
  overflow-x: auto;
}
.m-formula var {
  font-style: italic;
  color: var(--rl-accent);
}
.m-formula__note {
  margin-top: 6px;
  font-size: 12px;
  line-height: 1.5;
  color: var(--rl-on-dark-muted);
}
.m-table-wrap {
  overflow-x: auto;
}
.m-table {
  width: 100%;
  margin: 18px 0;
  border-collapse: collapse;
  font-size: 14px;
}
.m-table caption {
  caption-side: top;
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--rl-muted-2);
  padding: 0 0 8px;
}
.m-table th,
.m-table td {
  padding: 10px 12px 10px 0;
  border-top: 1px solid var(--rl-line);
  vertical-align: top;
  text-align: left;
}
.m-table th {
  font-weight: 600;
  white-space: nowrap;
}
.m-table td:nth-child(2) {
  font-family: var(--rl-font-mono);
  white-space: nowrap;
}
.m-table--grid thead th {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  font-weight: 400;
  text-transform: uppercase;
  color: var(--rl-muted-2);
}
.m-table--grid td {
  font-family: var(--rl-font-mono);
}

/* Lab */
.m-lab {
  position: sticky;
  top: 90px;
  background: var(--rl-night);
  color: #fff;
  padding: 24px;
}
.m-lab__title {
  margin: 0;
  font-size: 30px;
  color: #fff;
}
.m-lab__svg {
  display: block;
  width: 100%;
  max-height: 380px;
  margin: 12px 0 16px;
}
.svg-crank {
  fill: none;
  stroke: rgba(255, 255, 255, 0.2);
  stroke-width: 4;
  stroke-dasharray: 14 10;
}
.svg-frame {
  stroke: rgba(255, 255, 255, 0.35);
  stroke-width: 10;
  stroke-linecap: round;
}
.svg-crankarm {
  stroke: #fff;
  stroke-width: 12;
  stroke-linecap: round;
}
.svg-saddle {
  fill: rgba(255, 255, 255, 0.55);
}
.svg-leg {
  fill: none;
  stroke: var(--rl-accent);
  stroke-width: 14;
  stroke-linecap: round;
  stroke-linejoin: round;
}
.svg-joint {
  fill: var(--rl-night);
  stroke: var(--rl-accent);
  stroke-width: 5;
}
.svg-bb {
  fill: #fff;
}
.svg-label {
  font-family: var(--rl-font-mono);
  font-size: 46px;
  fill: var(--rl-accent);
}
.svg-label--muted {
  fill: var(--rl-on-dark-muted);
  font-size: 38px;
}
.m-lab__controls {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px 20px;
}
.m-lab__controls label {
  display: flex;
  flex-direction: column;
  gap: 4px;
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--rl-on-dark-muted);
}
.m-lab__controls output {
  color: #fff;
  float: right;
}
.m-lab__controls input[type='range'] {
  accent-color: var(--rl-accent);
  width: 100%;
}
.m-lab__controls select {
  background: var(--rl-night-2);
  color: #fff;
  border: 1px solid var(--rl-line-dark);
  padding: 6px 8px;
  font-family: var(--rl-font-body);
}
.m-lab__out {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px;
  margin: 20px 0 12px;
  padding-top: 16px;
  border-top: 1px solid var(--rl-line-dark);
}
.m-lab__out dt {
  font-family: var(--rl-font-mono);
  font-size: 11px;
  font-weight: 400;
  text-transform: uppercase;
  color: var(--rl-on-dark-muted);
}
.m-lab__out dd {
  margin: 4px 0 0;
  font-family: var(--rl-font-display);
  font-weight: 700;
  font-size: 30px;
  line-height: 1;
}
.m-lab__out div:first-child dd {
  color: var(--rl-accent);
}
.m-lab__note {
  margin: 0;
  font-size: 13px !important;
  color: var(--rl-on-dark-muted);
}

.m-verdicts {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 16px;
  margin: 18px 0;
}
.m-verdict p {
  margin: 10px 0 0;
  font-size: 15px !important;
}
.m-list {
  padding-left: 1.1rem;
}
.m-refs {
  list-style: none;
  counter-reset: ref;
  padding: 0;
  margin: 0;
}
.m-ref {
  counter-increment: ref;
  position: relative;
  padding: 18px 0 18px 48px;
  border-top: 1px solid var(--rl-line);
  scroll-margin-top: 90px;
}
.m-ref::before {
  content: '[' counter(ref) ']';
  position: absolute;
  left: 0;
  top: 18px;
  font-family: var(--rl-font-mono);
  font-size: 13px;
  color: var(--rl-muted-2);
}
.m-ref:target {
  background: rgba(200, 245, 60, 0.18);
}
.m-ref__cite {
  margin: 0 0 4px;
  font-weight: 500;
}
.m-ref__use {
  margin: 0 0 6px;
  font-size: 15px !important;
  color: var(--rl-muted);
}
.m-ref__link {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  color: var(--rl-ink);
}
.m-cta {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  margin: 56px 0 24px;
  padding: 28px;
  background: var(--rl-mist);
}
.m-cta p {
  margin: 0;
  font-size: 18px;
  font-weight: 500;
}
@media (max-width: 900px) {
  .m-cols {
    grid-template-columns: minmax(0, 1fr);
  }
  .m-table th,
  .m-table td:nth-child(2) {
    white-space: normal;
  }
  .m-lab {
    position: static;
  }
}
@media (max-width: 480px) {
  .m-lab {
    padding: 18px 16px;
  }
  .m-lab__controls {
    grid-template-columns: 1fr;
  }
  .m-lab__out dd {
    font-size: 24px;
  }
}
</style>
