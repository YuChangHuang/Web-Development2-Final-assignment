<template>
  <PageHeader eyebrow="Method" title="How we size bikes">
    <template #lead>
      The same method a bike fitter uses, worked out for every size of every bike: where your saddle and hands need to be,
      and whether each frame can put them there with normal parts.
    </template>
  </PageHeader>
  <article class="legal-page method">
    <h2 class="h5 mt-4">1. Your contact points</h2>
    <p>From your measurements we work out where your body needs the saddle and the handlebars:</p>
    <ul>
      <li>
        <strong>Saddle height</strong> = inseam × 0.883, from the centre of the bottom bracket to the top of the saddle.
        This is the LeMond method, the most widely used starting point.
      </li>
      <li>
        <strong>Saddle position</strong> along the frame's seat angle (73.5° on road and gravel bikes when the brand does not
        publish a plausible one; mountain bikes always use 76.5°, because their published seat angles are measured at very
        different saddle heights).
      </li>
      <li>
        <strong>Hand position</strong>: how far forward of the saddle comes from your torso and arm length
        (height − inseam, plus half the difference between arm span and shoulder width); how far below the saddle comes from your saddle
        height and riding style. Racing riders sit longer and lower, comfort riders shorter and higher.
      </li>
      <li>
        <strong>Your answers</strong> move that target: low flexibility, being new to riding, or back, neck or hand pain
        each raise and shorten it a little. Several kinds of pain do not stack without limit; the strongest one counts.
      </li>
    </ul>

    <h2 class="h5 mt-4">2. Can this frame put your hands there?</h2>
    <p>
      For every size we try every stem length (in 10 mm steps) and spacer stack (in 5 mm steps) that exists, starting at the
      top of the head tube (the frame's <em>stack</em> and <em>reach</em>) and following the head angle and a −6° stem. The
      setup that gets your hands closest to the target wins, with a small preference for ordinary parts, the way brands'
      own size charts work.
    </p>
    <ul>
      <li><strong>Good fit</strong>: within about 12 mm of your target with a normal stem and spacers.</li>
      <li><strong>Fits with changes</strong>: within about 25 mm, or only with an unusual stem or spacer stack.</li>
      <li><strong>Poor fit</strong>: no ordinary setup gets close.</li>
    </ul>
    <p>
      "Normal" depends on the bike type (road stems 90–120 mm, gravel 70–110 mm, mountain 35–60 mm) and on your height:
      tall riders on big frames normally use longer stems. Being a little too high is counted as less bad than being
      stretched out.
    </p>

    <h2 class="h5 mt-4">3. Bar width and crank length</h2>
    <p>
      Drop bars about as wide as your shoulders, in the 2 cm steps bars come in; 760–780 mm on mountain bikes. Crank length
      from your inseam, in the lengths cranks are sold in; mountain bikes stay at 170 mm or shorter for ground clearance.
    </p>

    <h2 class="h5 mt-4">4. Where the geometry comes from</h2>
    <p>
      Stack, reach and angles are copied size by size from published geometry charts. Every bike page shows the source and
      the date we checked it. When a brand does not publish a value we show N/A instead of guessing, and a size without
      stack and reach is not scored.
    </p>

    <h2 class="h5 mt-4">5. Tyre pressure</h2>
    <p>
      Pressure rises with the total weight on the bike and falls with the tyre's real width; rough surfaces and wet weather
      lower it further, and the rear carries more weight than the front. It is calibrated so a 75 kg rider on a 10 kg road
      bike with 28 mm tubeless tyres on smooth asphalt gets about 4.4 / 4.6 bar. Hookless rims are capped at 5 bar, the
      ETRTO limit. The limits printed on your tyre and rim always win.
    </p>

    <h2 class="h5 mt-4">What this cannot know</h2>
    <ul>
      <li>Your body beyond the numbers you give: hip mobility, an old injury, one leg longer than the other.</li>
      <li>Saddle, shoe and cleat choice, which change your effective saddle height by several millimetres.</li>
      <li>A brand's mid-year geometry change that we have not picked up yet.</li>
    </ul>
    <p>
      So treat the result as a well-founded starting point. If something hurts, or you are spending a lot, a professional
      bike fit and a test ride are worth it. The size guide tables use average body proportions (inseam 46% of height);
      your own measurements can move you a size.
    </p>

    <h2 class="h5 mt-4">Research and sources</h2>
    <p>
      The saddle-height step uses the LeMond formula. The other studies below explain why it is a starting point: knee angle
      at the bottom of the pedal stroke is the better final check, and crank length matters less for power than for comfort.
    </p>
    <ol class="method__refs">
      <li v-for="r in references" :key="r.cite">
        {{ r.cite }} <span class="text-secondary">{{ r.use }}</span>{{ " " }}
        <a v-if="r.url" :href="r.url" target="_blank" rel="noopener">{{ r.linkText }}</a>
      </li>
    </ol>

    <h2 class="h5 mt-4">Independence</h2>
    <p>
      Shop links never change which size or bike we recommend: the fit comes only from the geometry and your measurements.
      See the <router-link to="/affiliate-disclosure">affiliate disclosure</router-link>.
    </p>

    <p class="mt-4">
      <router-link to="/ranking" class="btn btn-accent">Find my size</router-link>
    </p>
  </article>
</template>

<script setup>
import { FIT_REFERENCES as references } from '@/utils/fitResearch'
</script>

<style scoped>
.method__refs li {
  margin-bottom: 10px;
}
</style>
