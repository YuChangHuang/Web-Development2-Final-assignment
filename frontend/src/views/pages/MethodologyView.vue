<template>
  <PageHeader eyebrow="Method · version 2 · December 2026" title="The Ride Lab method">
    <template #lead>
      How we turn your body measurements and a brand's geometry chart into a frame size, a stem and a saddle height.
      Every formula on this page is the one the site runs, and every number comes from a published study or is marked as
      our own assumption.
    </template>
    <dl class="mh-figures">
      <div v-for="f in figures" :key="f.label" class="mh-figure">
        <dt>{{ f.label }}</dt>
        <dd>{{ f.value }}</dd>
      </div>
    </dl>
  </PageHeader>
  <EnglishOnlyNote class="mt-3" />

  <div class="m">
    <!-- Contents -->
    <nav class="m-toc" aria-label="On this page">
      <span class="m-eyebrow">On this page</span>
      <ol>
        <li v-for="s in toc" :key="s.id"><a :href="'#' + s.id">{{ s.label }}</a></li>
      </ol>
    </nav>

    <!-- 1. Overview -->
    <section id="overview" class="m-section">
      <span class="m-eyebrow">01 · Overview</span>
      <h2 class="m-h2">A virtual rider on every frame</h2>
      <p class="m-lead">
        Bike fitters do not size bikes by the sticker. They decide where a rider's saddle and hands should be, then check
        whether a frame can put them there with normal parts. We do the same, for every size of every bike in the
        catalogue, in four steps.
      </p>
      <ol class="m-steps">
        <li v-for="st in steps" :key="st.id" class="m-step">
          <span class="m-step__id">{{ st.id }}</span>
          <h3 class="m-step__title"><a :href="'#' + st.anchor">{{ st.title }}</a></h3>
          <p class="m-step__text">{{ st.text }}</p>
        </li>
      </ol>
    </section>

    <!-- 2. Saddle height -->
    <section id="saddle" class="m-section">
      <span class="m-eyebrow">02 · Step A</span>
      <h2 class="m-h2">Saddle height from your knee angle</h2>
      <div class="m-cols">
        <div>
          <p>
            Older sizing tools multiply your inseam by a fixed number, such as LeMond's 0.883. Recent research sets the saddle
            by joint angle instead: how far your knee is bent when the pedal is at the bottom of the stroke
            <a href="#ref-swart-2019" class="m-cite">[Swart &amp; Holliday 2019]</a>
            <a href="#ref-bini-2011" class="m-cite">[Bini et al. 2011]</a>. A multiplier cannot know your crank length,
            your frame's seat angle or your foot length. A knee angle can, so we model the leg.
          </p>
          <h3 class="m-h3">The leg model</h3>
          <p>
            Your leg is a chain of four points, hip, knee, ankle and the ball of the foot, with segment lengths taken from
            standard body proportions and scaled to your inseam <a href="#ref-winter-2009" class="m-cite">[Winter 2009]</a>.
            The hip sits on the saddle, the ball of the foot on the pedal at 6 o'clock. We then search for the saddle height
            at which this chain bends the knee by the target angle while the ankle keeps its natural angle.
          </p>
          <div class="m-formula">
            <div><var>D</var> = |hip − ankle|</div>
            <div>θ<sub>knee</sub> = 180° − arccos( (<var>T</var>² + <var>S</var>² − <var>D</var>²) / 2<var>TS</var> )</div>
            <div class="m-formula__note">T = thigh, S = shank. Solve for saddle height H so that θ<sub>knee</sub> = 36° and θ<sub>ankle</sub> = 116°.</div>
          </div>
          <table class="m-table">
            <caption>Targets and inputs</caption>
            <tbody>
              <tr><th>Knee flexion at 6 o'clock</th><td>36°</td><td>Mean of 50 trained cyclists, ± 7° <a href="#ref-holliday-2021" class="m-cite">[Holliday &amp; Swart 2021]</a></td></tr>
              <tr><th>Ankle angle at 6 o'clock</th><td>116°</td><td>Same study, ± 7°</td></tr>
              <tr><th>Low flexibility</th><td>+3° knee</td><td>Less flexible riders ride lower saddles (same study)</td></tr>
              <tr><th>High flexibility / new rider</th><td>−2° / +2°</td><td>Kept inside one standard deviation</td></tr>
              <tr><th>Segment lengths</th><td>Height, inseam</td><td>Winter's proportions <a href="#ref-winter-2009" class="m-cite">[Winter 2009]</a></td></tr>
              <tr><th>Crank length</th><td>160–175 mm</td><td>From your inseam; see step E</td></tr>
              <tr><th>Seat angle</th><td>Frame's own</td><td>Road and gravel; mountain bikes use 76.5°</td></tr>
            </tbody>
          </table>
          <p class="m-small">
            Static or pedalling? A knee angle measured while you sit still is about 8–10° smaller than the same knee while
            pedalling <a href="#ref-bini-hume-2016" class="m-cite">[Bini &amp; Hume 2016]</a>
            <a href="#ref-priego-2016" class="m-cite">[Priego Quesada et al. 2016]</a>. Our 36° is a static value,
            measured the way Holliday &amp; Swart measured it.
          </p>
        </div>

        <!-- Live calculator -->
        <div class="m-lab" aria-labelledby="lab-title">
          <div class="m-lab__head">
            <span class="m-eyebrow m-eyebrow--dark">Try the model</span>
            <h3 id="lab-title" class="m-lab__title">Saddle height lab</h3>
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
            <text :x="30" :y="-20" class="svg-label svg-label--muted">BB</text>
          </svg>
          <div class="m-lab__controls">
            <label>Height <output>{{ lab.heightCm }} cm</output>
              <input v-model.number="lab.heightCm" type="range" min="150" max="205" step="1" />
            </label>
            <label>Inseam <output>{{ lab.inseamCm }} cm</output>
              <input v-model.number="lab.inseamCm" type="range" min="65" max="100" step="0.5" />
            </label>
            <label>Crank length <output>{{ lab.crankMm }} mm</output>
              <input v-model.number="lab.crankMm" type="range" min="155" max="180" step="2.5" />
            </label>
            <label>Seat angle <output>{{ lab.seatAngle }}°</output>
              <input v-model.number="lab.seatAngle" type="range" min="71" max="77" step="0.5" />
            </label>
            <label>Flexibility
              <select v-model="lab.flex">
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
              </select>
            </label>
          </div>
          <dl class="m-lab__out">
            <div><dt>Our model</dt><dd>{{ shModel }} mm</dd></div>
            <div><dt>LeMond 0.883 × inseam</dt><dd>{{ shLemond }} mm</dd></div>
            <div><dt>Difference</dt><dd>{{ diffText }}</dd></div>
          </dl>
          <p class="m-lab__note">
            Move the crank or the seat angle: the classic formula does not change, the knee-angle model does. Saddle height is
            measured from the centre of the bottom bracket to the top of the saddle, along the seat tube.
          </p>
        </div>
      </div>

      <h3 class="m-h3">Calibration, in the open</h3>
      <p>
        One number in the model is not measured directly: how high the hip joint sits above the saddle. We set it to
        {{ HIP_ABOVE_SADDLE_MM }} mm so that the average rider in Holliday &amp; Swart (180.7 cm tall, saddle height plus
        crank 942.8 mm) gets exactly their mean knee angle of 36°. That study did not report inseam or crank length, so we
        assumed an inseam of 47% of height and 172.5 mm cranks. Pedal, cleat and sole add {{ PEDAL_STACK_MM }} mm under
        the foot, also an assumption. For average proportions the model lands between 1% below and 5% above the LeMond
        formula, higher for tall riders with long feet and relatively short cranks, which the formula cannot see.
      </p>
    </section>

    <!-- 3. Saddle position -->
    <section id="position" class="m-section">
      <span class="m-eyebrow">03 · Step B</span>
      <h2 class="m-h2">Saddle position on this frame</h2>
      <div class="m-formula">
        <div><var>x</var><sub>saddle</sub> = −<var>H</var> · cos θ<sub>seat</sub></div>
        <div><var>y</var><sub>saddle</sub> = <var>H</var> · sin θ<sub>seat</sub></div>
      </div>
      <p>
        The saddle sits on the frame's own seat angle, so a steeper frame puts you further forward and the bar target moves
        with it. We use the brand's published angle on road and gravel bikes when it is between 70° and 77°, and 73.5°
        otherwise. Mountain bikes always use 76.5°, because brands measure their seat angles at very different saddle
        heights.
      </p>
    </section>

    <!-- 4. Bar position -->
    <section id="bar" class="m-section">
      <span class="m-eyebrow">04 · Step C</span>
      <h2 class="m-h2">Where your hands go</h2>
      <p>
        For the handlebar we follow the measures in Holliday &amp; Swart (2021). <strong>Reach</strong> is the horizontal
        distance from a line at 74° through the bottom bracket to the centre of the stem clamp, as a share of your height.
        <strong>Drop</strong> is how far the bar sits below the saddle top, as a share of saddle height. The study found
        that reach is best predicted by height, not by arm length, so arm span does not change your reach.
      </p>
      <div class="m-formula">
        <div><var>reach</var> = <var>k</var><sub>reach</sub> · height · <var>f</var><sub>style</sub> · <var>f</var><sub>flex</sub> · <var>f</var><sub>exp</sub> · <var>f</var><sub>pain</sub></div>
        <div><var>drop</var> = <var>H</var> · ( <var>d</var><sub>style</sub> + Δ<sub>flex</sub> + Δ<sub>exp</sub> + Δ<sub>pain</sub> + Δ<sub>small</sub> )</div>
      </div>
      <div class="m-table-wrap">
        <table class="m-table m-table--grid">
          <caption>Reference values</caption>
          <thead>
            <tr><th></th><th>Road</th><th>Gravel</th><th>Mountain</th><th>Study, trained road riders</th></tr>
          </thead>
          <tbody>
            <tr><th><var>k</var><sub>reach</sub></th><td>38.1%</td><td>36.6%</td><td>39.1%</td><td>35.9 ± 1.2%</td></tr>
            <tr><th>Drop, race</th><td>15.5%</td><td>9.5%</td><td>4.8%</td><td rowspan="3">13.0 ± 3.6%</td></tr>
            <tr><th>Drop, sport</th><td>13.0%</td><td>7.0%</td><td>1.8%</td></tr>
            <tr><th>Drop, comfort</th><td>10.0%</td><td>4.5%</td><td>−1.2%</td></tr>
          </tbody>
        </table>
      </div>
      <p class="m-small">
        Road reach is set 2.2 percentage points above the study mean, because that matched the brands' own size advice
        better in our tests. Gravel and mountain values are scaled from the road values and set against
        the brands' charts; we know of no comparable study for them, and say so.
      </p>
      <table class="m-table">
        <caption>What your answers change</caption>
        <tbody>
          <tr><th>Race / comfort style</th><td>reach × 1.02 / × 0.96</td><td>longer and lower, or shorter and higher</td></tr>
          <tr><th>Low / high flexibility</th><td>drop −3 / +2 points, reach × 0.98 / × 1.01</td><td>drop grows with hamstring flexibility <a href="#ref-holliday-2021" class="m-cite">[Holliday &amp; Swart 2021]</a></td></tr>
          <tr><th>New rider</th><td>drop −2 points, reach × 0.98</td><td>not used to a long, low position yet</td></tr>
          <tr><th>Back or neck pain</th><td>drop −2 points, reach × 0.98</td><td>the strongest pain counts, they do not add up</td></tr>
          <tr><th>Hand pain</th><td>drop −1 point, reach × 0.99</td><td>less weight on the hands</td></tr>
          <tr><th>Under 175 cm</th><td>drop −0.06 points per cm</td><td>small frames cannot go as low: wheel size sets a minimum stack</td></tr>
        </tbody>
      </table>
    </section>

    <!-- 5. Frame check -->
    <section id="frame" class="m-section">
      <span class="m-eyebrow">05 · Step D</span>
      <h2 class="m-h2">Can this frame put your hands there?</h2>
      <p>
        Every size starts at the top of its head tube: the brand's <em>stack</em> and <em>reach</em>. From there we try
        every stem length in 10 mm steps and every spacer stack in 5 mm steps that exists, following the real head angle
        and a −6° stem (0° on mountain bikes). That is up to 80 setups per size.
      </p>
      <div class="m-formula">
        <div>bar = (reach, stack) + (spacers + 35 mm) · steerer + stem · <var>u</var><sub>stem</sub></div>
        <div>miss = √( Δx² + (0.7 · Δy)² ) when the bar is too high, √( Δx² + Δy² ) otherwise</div>
        <div>cost = miss + penalty for unusual stems and spacer stacks</div>
      </div>
      <p>
        Being a little too high is easier to live with than being stretched out, so height above the target counts 30% less.
        The setup with the lowest cost wins, and the score is 100 − 1.5 × cost.
      </p>
      <div class="m-verdicts">
        <div class="m-verdict"><span class="fit-verdict fit-verdict--recommended">Good fit</span><p>Hands within about 12 mm of the target with a normal stem and spacers.</p></div>
        <div class="m-verdict"><span class="fit-verdict fit-verdict--adjust">Fits with changes</span><p>Within about 25 mm, or only with an unusual stem or spacer stack.</p></div>
        <div class="m-verdict"><span class="fit-verdict fit-verdict--not_recommended">Poor fit</span><p>No ordinary setup gets close.</p></div>
      </div>
      <p class="m-small">
        Normal stems: road 90–120 mm, gravel 70–110 mm, mountain 35–60 mm, moved by about 8 mm per 10 cm of rider height
        around 175 cm (4 mm on mountain bikes).
      </p>
    </section>

    <!-- 6. Components -->
    <section id="parts" class="m-section">
      <span class="m-eyebrow">06 · Step E</span>
      <h2 class="m-h2">Crank length and bar width</h2>
      <p>
        Within the usual range, crank length barely changes how power is shared between hip, knee and ankle
        <a href="#ref-barratt-2011" class="m-cite">[Barratt et al. 2011]</a>, so we pick it for fit and comfort: 160 mm
        below a 74 cm inseam, up to 175 mm above 90 cm, 5 mm shorter with knee pain, and never above 170 mm on mountain
        bikes for ground clearance. The leg model then lowers the saddle for longer cranks, about 1 mm per mm of crank.
        Drop bars come about as wide as your shoulders, in 2 cm steps; mountain bars are 760–780 mm.
      </p>
    </section>

    <!-- 6b. The rider's own bike -->
    <section id="own-bike" class="m-section">
      <span class="m-eyebrow">06 · Step F</span>
      <h2 class="m-h2">Checking the bike you already ride</h2>
      <p>
        The sizing report starts from your current bike and the numbers you give us: stem length and angle, spacers, bar
        width and reach, crank length, saddle height and setback. We place your hands with the same geometry as in step D,
        then compare every part with your target.
      </p>
      <table class="m-table">
        <caption>When we say keep, adjust or replace</caption>
        <tbody>
          <tr><th>Frame size</th><td>right size if your hands reach within 12 mm of the target with a normal-length stem of at most ±10° and spacers left under it; works if any setup gets within 25 mm; wrong size beyond that, and we name the size of the same model that fits better</td></tr>
          <tr><th>Saddle height</th><td>keep within 5 mm of the leg-model height for the crank you have; we also show the knee angle your current height gives</td></tr>
          <tr><th>Saddle setback</th><td>keep within 10 mm; beyond 20 mm a different seatpost may be needed</td></tr>
          <tr><th>Stem and spacers</th><td>keep if your hands are within 10 mm of the target; otherwise first try what is free (moving spacers, which can only go from under the stem to above it once the steerer is cut, or flipping the stem); a new stem only when it gets clearly closer</td></tr>
          <tr><th>Bar width</th><td>keep within one 2 cm size of shoulder width</td></tr>
          <tr><th>Crank length</th><td>keep within one size (2.5 mm); otherwise change at the next upgrade, or now if you have knee pain</td></tr>
        </tbody>
      </table>
      <p class="m-small">
        Setback, bar width and crank length follow rules of thumb rather than a study that found an optimum, and the
        report says so next to each of them. Missing numbers are replaced by common values (172.5 mm cranks, a −6° stem,
        20 mm of spacers) and the report lists every assumption it made.
      </p>
      <h3 class="m-h3">Evidence the report cites for what each part does</h3>
      <p class="m-small">
        These studies set no number in the method. The report uses them to explain why a verdict matters for comfort,
        injury risk, power or drag, and marks everything else as a rule of thumb or plain geometry.
      </p>
      <ol class="m-refs">
        <li v-for="r in reportEvidence" :id="'ref-' + r.id" :key="r.id" class="m-ref">
          <p class="m-ref__cite">{{ r.cite }}</p>
          <p class="m-ref__use">{{ r.use }}</p>
          <a v-if="r.url" :href="r.url" class="m-ref__link" target="_blank" rel="noopener">{{ r.linkText }}</a>
        </li>
      </ol>
    </section>

    <!-- 7. Geometry data -->
    <section id="data" class="m-section">
      <span class="m-eyebrow">07 · Data</span>
      <h2 class="m-h2">Where the geometry comes from</h2>
      <p>
        Stack, reach and angles are copied size by size from published geometry charts. Every bike page shows the source and
        the date we checked it. When a brand does not publish a value we show N/A instead of guessing, and a size without
        stack and reach is not scored. Tyre pressure, a separate tool, starts from total weight and real tyre width and is
        capped at 5 bar on hookless rims, the ETRTO limit; the limits printed on your tyre and rim always win.
      </p>
    </section>

    <!-- 8. Limits -->
    <section id="limits" class="m-section">
      <span class="m-eyebrow">08 · Limits</span>
      <h2 class="m-h2">What this cannot know</h2>
      <ul class="m-list">
        <li>Your body beyond the numbers you give: hip mobility, an old injury, one leg longer than the other.</li>
        <li>Saddle, shoe and cleat choice, which change your effective saddle height by several millimetres.</li>
        <li>How you move while pedalling. A fitter with video sees that; a model of a standard body cannot.</li>
        <li>A brand's mid-year geometry change that we have not picked up yet.</li>
      </ul>
      <p>
        A 2024 systematic review rated most bike-fit studies as low in quality
        <a href="#ref-husband-2024" class="m-cite">[Husband et al. 2024]</a>. So treat our result as a well-founded
        starting point. If something hurts, or you are spending a lot, a professional bike fit and a test ride are worth it.
        The size guide tables use average proportions (inseam 46% of height); your own measurements can move you a size.
        Shop links never change which size or bike we recommend; see the
        <router-link to="/affiliate-disclosure">affiliate disclosure</router-link>.
      </p>
    </section>

    <!-- 9. References -->
    <section id="references" class="m-section">
      <span class="m-eyebrow">09 · References</span>
      <h2 class="m-h2">Research we build on</h2>
      <ol class="m-refs">
        <li v-for="r in references" :id="'ref-' + r.id" :key="r.id" class="m-ref">
          <p class="m-ref__cite">{{ r.cite }}</p>
          <p class="m-ref__use">{{ r.use }}</p>
          <a v-if="r.url" :href="r.url" class="m-ref__link" target="_blank" rel="noopener">{{ r.linkText }}</a>
        </li>
      </ol>
      <p class="m-small">
        For comparison only: LeMond, G. &amp; Gordis, K. (1987), Greg LeMond's Complete Book of Bicycling, the source of the
        0.883 × inseam formula shown in the lab above. We no longer use it to size bikes.
      </p>
    </section>

    <div class="m-cta">
      <p>See what the method says for your body, on every bike in the catalogue.</p>
      <router-link to="/ranking" class="btn btn-accent">Find my size</router-link>
    </div>
  </div>
</template>

<script setup>
import EnglishOnlyNote from '@/components/EnglishOnlyNote.vue'
import { computed, reactive } from 'vue'
import { FIT_REFERENCES as references, REPORT_EVIDENCE as reportEvidence } from '@/utils/fitResearch'
import { HIP_ABOVE_SADDLE_MM, PEDAL_STACK_MM, saddleHeight } from '@/utils/riderModel'

const figures = [
  { label: 'Bike models', value: '20' },
  { label: 'Frame sizes', value: '122' },
  { label: 'Knee target', value: '36°' },
  { label: 'Setups per size', value: '80' },
]

const toc = [
  { id: 'overview', label: 'Overview' },
  { id: 'saddle', label: 'Saddle height' },
  { id: 'position', label: 'Saddle position' },
  { id: 'bar', label: 'Hand position' },
  { id: 'frame', label: 'Frame check' },
  { id: 'parts', label: 'Cranks and bars' },
  { id: 'data', label: 'Geometry data' },
  { id: 'limits', label: 'Limits' },
  { id: 'references', label: 'References' },
]

const steps = [
  { id: 'A', anchor: 'saddle', title: 'Saddle height', text: 'A leg model finds the height that bends your knee 36° at the bottom of the stroke.' },
  { id: 'B', anchor: 'position', title: 'Saddle position', text: "The saddle sits along this frame's seat angle." },
  { id: 'C', anchor: 'bar', title: 'Hand position', text: 'Reach from your height and drop from your saddle height, adjusted by style, flexibility and pain.' },
  { id: 'D', anchor: 'frame', title: 'Frame check', text: 'Up to 80 stem and spacer setups per size; the closest ordinary one decides the score.' },
]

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
const svgLabel = computed(() => `Leg model: saddle height ${shModel.value} mm, knee bent ${pose.value ? pose.value.knee.toFixed(0) : 36} degrees at the bottom of the stroke.`)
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
