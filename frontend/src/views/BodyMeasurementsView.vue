<template>
  <PageHeader :eyebrow="t('meas.eyebrow')" :title="t('meas.title')">
    <template #lead>
      <template v-if="auth.user">{{ t('meas.savedAccount') }}</template>
      <template v-else>{{ t('meas.noAccount') }}
        <router-link to="/register">{{ t('fit.createAccount') }}</router-link> {{ t('meas.otherDevices') }}</template>
    </template>
  </PageHeader>
  <div class="row g-4 g-xl-5 bm">
    <div class="col-lg-7 order-2 order-lg-1">

      <div v-if="filledFromBrowser" class="alert alert-info small">
        {{ t('meas.filled') }}
      </div>

      <form class="bm-form" novalidate @submit.prevent="save">
        <section class="bm-section" aria-labelledby="bm-s1">
          <header class="bm-section__head">
            <span class="bm-num">01</span>
            <div>
              <h2 id="bm-s1" class="bm-title">{{ t('meas.s1') }}</h2>
              <p class="bm-sub">{{ t('meas.s1sub') }}</p>
            </div>
          </header>
          <div class="bm-grid">
            <div
              v-for="f in fields"
              :key="f.key"
              class="bm-field"
              :class="{
                'is-active': active === f.key,
                'is-filled': isFilled(f.key),
                'is-invalid': shownErrors[f.key],
              }"
              @focusin="active = f.key"
            >
              <label :for="'m-' + f.key" class="bm-field__label">
                <span>{{ f.label }}</span>
                <span class="bm-tag" :class="{ 'bm-tag--req': !f.optional }">{{ f.optional ? t('meas.optional') : t('meas.requiredTag') }}</span>
              </label>
              <div class="bm-input">
                <input
                  :id="'m-' + f.key"
                  v-model.number="form[f.key]"
                  type="number"
                  inputmode="decimal"
                  step="0.1"
                  :min="RANGES[f.key][0]"
                  :max="RANGES[f.key][1]"
                  class="bm-input__control"
                  :aria-invalid="shownErrors[f.key] ? 'true' : undefined"
                  :aria-describedby="'m-' + f.key + '-help'"
                />
                <span class="bm-input__unit" aria-hidden="true">{{ f.unit }}</span>
              </div>
              <div v-if="shownErrors[f.key]" class="bm-msg bm-msg--error">{{ shownErrors[f.key] }}</div>
              <div v-else-if="check.warnings[f.key]" class="bm-msg bm-msg--warn">{{ check.warnings[f.key] }}</div>
              <div :id="'m-' + f.key + '-help'" class="bm-help">{{ f.help }}</div>
            </div>
          </div>
        </section>

        <section class="bm-section" aria-labelledby="bm-s2">
          <header class="bm-section__head">
            <span class="bm-num">02</span>
            <div>
              <h2 id="bm-s2" class="bm-title">{{ t('meas.s2') }}</h2>
              <p class="bm-sub">{{ t('meas.s2sub') }}</p>
            </div>
          </header>
          <fieldset v-for="c in choices" :key="c.key" class="bm-choice" @focusin="active = c.key">
            <legend class="bm-field__label"><span>{{ c.label }}</span></legend>
            <p class="bm-help mt-0 mb-2">{{ c.help }}</p>
            <div class="bm-seg" :class="{ 'bm-seg--4': c.options.length === 4 }">
              <label v-for="o in c.options" :key="o.value" class="bm-seg__opt" :class="{ 'is-on': form[c.key] === o.value }">
                <input v-model="form[c.key]" type="radio" :name="'m-' + c.key" :value="o.value" class="bm-seg__radio" />
                <span class="bm-seg__title">{{ o.title }}</span>
                <span class="bm-seg__sub">{{ o.sub }}</span>
              </label>
            </div>
          </fieldset>
        </section>

        <section class="bm-section" aria-labelledby="bm-s3">
          <header class="bm-section__head">
            <span class="bm-num">03</span>
            <div>
              <h2 id="bm-s3" class="bm-title">{{ t('meas.s3') }}</h2>
              <p class="bm-sub">{{ t('meas.s3sub') }}</p>
            </div>
          </header>
          <div class="bm-chips" @focusin="active = 'pain'">
            <label v-for="p in PAIN" :key="p.value" class="bm-chip" :class="{ 'is-on': form.pain.includes(p.value) }">
              <input :id="'m-pain-' + p.value" v-model="form.pain" type="checkbox" :value="p.value" class="bm-chip__box" />
              <span class="bm-chip__tick" aria-hidden="true" />
              {{ p.label }}
            </label>
          </div>
        </section>

        <div class="bm-footer">
          <div v-if="auth.user && !consentAt" class="form-check mb-3">
            <input id="m-consent" v-model="consent" class="form-check-input" type="checkbox" :class="{ 'is-invalid': shownErrors.consent }" />
            <label for="m-consent" class="form-check-label small">
              {{ t('meas.consent') }}
              <router-link to="/privacy">{{ t('meas.howHandle') }}</router-link>
            </label>
            <div v-if="shownErrors.consent" class="invalid-feedback d-block">{{ shownErrors.consent }}</div>
          </div>
          <div v-if="msg" class="alert alert-success py-2">
            {{ msg }} <router-link v-if="existing" to="/ranking">{{ t('meas.seeFit') }}</router-link>
          </div>
          <div v-if="error" class="alert alert-danger py-2">{{ error }}</div>
          <div class="bm-actions">
            <div class="bm-progress" aria-live="polite">
              <span class="bm-progress__count">{{ requiredDone }}/2</span> {{ t('meas.requiredFilled') }}
            </div>
            <div class="d-flex gap-2 flex-wrap">
              <button v-if="existing" type="button" class="btn btn-danger" @click="remove">{{ t('common.delete') }}</button>
              <button type="submit" class="btn btn-primary">{{ existing ? t('common.update') : t('common.save') }}</button>
            </div>
          </div>
          <FitDisclaimer class="mt-3" />
        </div>
      </form>
    </div>

    <div class="col-lg-5 order-1 order-lg-2 bm-col-guide">
      <aside class="bm-aside" :aria-label="t('meas.howTo')">
        <div class="bm-aside__head">
          <span class="bm-aside__eyebrow">{{ t('meas.howTo') }}</span>
          <span class="bm-aside__live"><span class="bm-dot" aria-hidden="true" />{{ t('meas.live') }}</span>
        </div>
        <MeasureGuide :active="active" :values="form" />
        <div class="bm-tip" aria-live="polite">
          <h3 class="bm-tip__title">{{ tip.title }}</h3>
          <ol v-if="tip.steps" class="bm-tip__steps">
            <li v-for="(s, i) in tip.steps" :key="i">{{ s }}</li>
          </ol>
          <p v-else class="bm-tip__text">{{ tip.text }}</p>
        </div>
      </aside>
    </div>
  </div>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { tl } from '@/i18n'
import { track } from '@/utils/track'
import { computed, onMounted, reactive, ref } from 'vue'
import api from '@/api/client'
import FitDisclaimer from '@/components/FitDisclaimer.vue'
import MeasureGuide from '@/components/MeasureGuide.vue'
import { useAuthStore } from '@/stores/auth'
import {
  PLANK,
  RANGES,
  TOE_TOUCH,
  checkMeasurements,
  clearGuestMeasurements,
  loadGuestMeasurements,
  saveGuestMeasurements,
} from '@/utils/measurements'

const { t } = useI18n()

const auth = useAuthStore()

const FIELD_DEFS = [
  { key: 'height_cm', unit: 'cm' },
  { key: 'inseam_cm', unit: 'cm' },
  { key: 'sternum_height_cm', unit: 'cm', optional: true },
  { key: 'arm_length_cm', unit: 'cm', optional: true },
  { key: 'shoulder_width_cm', unit: 'cm', optional: true },
  { key: 'thigh_length_cm', unit: 'cm', optional: true },
  { key: 'weight_kg', unit: 'kg', optional: true },
]
const fields = computed(() =>
  FIELD_DEFS.map((f) => ({ ...f, label: t(`meas.fields.${f.key}.label`), help: t(`meas.fields.${f.key}.help`) })),
)

const CHOICE_DEFS = [
  { key: 'riding_style', values: ['race', 'sport', 'comfort'] },
  { key: 'experience', values: ['new', 'some', 'experienced'] },
  // Two home tests (as in professional fits) instead of asking riders to rate their own flexibility.
  { key: 'toe_touch', values: TOE_TOUCH },
  { key: 'plank', values: PLANK },
]
const choices = computed(() =>
  CHOICE_DEFS.map((c) => ({
    key: c.key,
    label: t(`meas.choices.${c.key}.label`),
    help: t(`meas.choices.${c.key}.help`),
    options: c.values.map((value) => ({
      value,
      title: t(`meas.choices.${c.key}.options.${value}.title`),
      sub: t(`meas.choices.${c.key}.options.${value}.sub`),
    })),
  })),
)

function emptyMeasurementsForm() {
  return {
    height_cm: null,
    inseam_cm: null,
    arm_span_cm: null,
    shoulder_width_cm: null,
    weight_kg: null,
    sternum_height_cm: null,
    arm_length_cm: null,
    thigh_length_cm: null,
    toe_touch: null,
    plank: null,
    riding_style: 'sport',
    flexibility: 'medium',
    experience: 'some',
    pain: [],
  }
}

const PAIN = computed(() => ['back', 'neck', 'hands', 'knees', 'saddle'].map((value) => ({ value, label: t(`meas.pain.${value}`) })))

const form = reactive(emptyMeasurementsForm())
const existing = ref(false)
const msg = ref('')
const error = ref('')
const submitted = ref(false)
const serverErrors = ref({})
const filledFromBrowser = ref(false)
const consent = ref(false)
const consentAt = ref(null)

const check = computed(() => checkMeasurements(form))

// Which field the rider is on; drives the live drawing and the tip on the right.
const active = ref(null)
const isFilled = (key) => typeof form[key] === 'number' && Number.isFinite(form[key])
const requiredDone = computed(() => ['height_cm', 'inseam_cm'].filter((k) => isFilled(k) && !check.value.errors[k]).length)

const TIP_KEYS = [
  'default', 'height_cm', 'inseam_cm', 'sternum_height_cm', 'arm_length_cm', 'shoulder_width_cm', 'thigh_length_cm', 'weight_kg',
  'riding_style', 'experience', 'toe_touch', 'plank', 'pain',
]
const tip = computed(() => {
  const k = TIP_KEYS.includes(active.value) ? active.value : 'default'
  const steps = tl(`meas.tips.${k}.steps`)
  return { title: t(`meas.tips.${k}.title`), text: steps.length ? '' : t(`meas.tips.${k}.text`), steps: steps.length ? steps : null }
})
// "Required" only after the first save attempt; out-of-range values right away.
const shownErrors = computed(() => {
  const out = { ...serverErrors.value }
  for (const [k, v] of Object.entries(check.value.errors)) {
    if (submitted.value || v !== t('meas.required')) out[k] = v
  }
  return out
})

function fill(data) {
  const empty = emptyMeasurementsForm()
  for (const k of Object.keys(empty)) form[k] = data?.[k] ?? empty[k]
  // Arm span is no longer asked for; drop any old value so the next save clears it.
  form.arm_span_cm = null
  // Older saves keep pain as a comma-separated string.
  if (typeof form.pain === 'string') form.pain = form.pain.split(',').filter(Boolean)
  if (!Array.isArray(form.pain)) form.pain = []
}

async function load() {
  if (!auth.user) {
    const local = loadGuestMeasurements()
    if (local) {
      fill(local)
      existing.value = true
    }
    return
  }
  try {
    const { data } = await api.get('/api/body-measurements/me')
    fill(data)
    consentAt.value = data.consent_at ?? null
    existing.value = true
  } catch (e) {
    if (e.response?.status === 404) {
      existing.value = false
      const local = loadGuestMeasurements()
      fill(local)
      filledFromBrowser.value = Boolean(local)
    }
  }
}

async function save() {
  msg.value = ''
  error.value = ''
  serverErrors.value = {}
  submitted.value = true
  if (auth.user && !consentAt.value && !consent.value) {
    serverErrors.value = { consent: t('meas.consentErr') }
  }
  if (Object.keys(check.value.errors).length || serverErrors.value.consent) {
    error.value = t('meas.checkFields')
    return
  }
  if (!auth.user) {
    if (saveGuestMeasurements(form)) {
      existing.value = true
      msg.value = t('meas.savedBrowser')
      track('measurements_entered', { from: 'measurements' })
    } else {
      error.value = t('meas.blocked')
    }
    return
  }
  try {
    const payload = { ...form, consent: consent.value }
    const { data } = existing.value
      ? await api.put('/api/body-measurements/me', payload)
      : await api.post('/api/body-measurements', payload)
    msg.value = existing.value ? t('meas.updated') : t('meas.saved')
    existing.value = true
    consentAt.value = data.consent_at ?? consentAt.value
    if (filledFromBrowser.value) {
      clearGuestMeasurements()
      filledFromBrowser.value = false
    }
  } catch (e) {
    serverErrors.value = e.response?.data?.errors || {}
    error.value = e.response?.data?.error || t('meas.saveFailed')
  }
}

async function remove() {
  if (!confirm(t('meas.confirmDelete'))) return
  msg.value = ''
  error.value = ''
  if (!auth.user) {
    clearGuestMeasurements()
    existing.value = false
    fill(null)
    submitted.value = false
    msg.value = t('meas.deletedBrowser')
    return
  }
  try {
    await api.delete('/api/body-measurements/me')
    existing.value = false
    consentAt.value = null
    consent.value = false
    fill(null)
    submitted.value = false
    msg.value = t('meas.deleted')
  } catch (e) {
    error.value = e.response?.data?.error || t('meas.deleteFailed')
  }
}

onMounted(load)
</script>

<style scoped>
/* ---------- form ---------- */
.bm-section {
  border-top: 2px solid var(--rl-ink);
  padding: 1.25rem 0 2rem;
}
.bm-section__head {
  display: flex;
  gap: 1rem;
  align-items: flex-start;
  margin-bottom: 1.25rem;
}
.bm-num {
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  font-size: 2.6rem;
  line-height: 0.8;
  color: var(--rl-ink);
  -webkit-text-stroke: 0;
  min-width: 2.6rem;
}
.bm-title {
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  text-transform: uppercase;
  font-size: 1.6rem;
  line-height: 1;
  margin: 0 0 0.25rem;
}
.bm-sub {
  margin: 0;
  color: var(--rl-muted-2);
  font-size: 0.9rem;
}

.bm-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 0.75rem;
}
@media (min-width: 576px) {
  .bm-grid { grid-template-columns: 1fr 1fr; }
}

.bm-field {
  position: relative;
  border: 1.5px solid var(--rl-line);
  background: #fff;
  padding: 0.85rem 1rem 0.8rem;
  transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
}
.bm-field::before {
  content: '';
  position: absolute;
  left: -1.5px;
  top: -1.5px;
  bottom: -1.5px;
  width: 4px;
  background: transparent;
  transition: background-color 0.15s ease;
}
.bm-field:hover { border-color: #b5b8b2; }
.bm-field.is-active {
  border-color: var(--rl-ink);
  box-shadow: 0 0 0 3px rgba(200, 245, 60, 0.55);
}
.bm-field.is-active::before { background: var(--rl-accent); }
.bm-field.is-filled:not(.is-active) { background: var(--rl-mist); }
.bm-field.is-invalid { border-color: #b42318; }

.bm-field__label {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.5rem;
  width: 100%;
  margin-bottom: 0.15rem;
  font-family: var(--rl-font-mono);
  font-size: 11.5px;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--rl-ink);
}
.bm-tag {
  font-size: 9.5px;
  letter-spacing: 0.1em;
  color: var(--rl-muted-2);
  border: 1px solid var(--rl-line);
  padding: 1px 6px;
}
.bm-tag--req {
  background: var(--rl-ink);
  color: #fff;
  border-color: var(--rl-ink);
}

.bm-input {
  display: flex;
  align-items: baseline;
  gap: 0.4rem;
  border-bottom: 1.5px solid var(--rl-line);
}
.bm-field.is-active .bm-input { border-bottom-color: var(--rl-ink); }
.bm-input__control {
  flex: 1;
  min-width: 0;
  border: 0;
  background: transparent;
  padding: 0.1rem 0 0.15rem;
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 700;
  font-size: 2.4rem;
  line-height: 1.1;
  color: var(--rl-ink);
  -moz-appearance: textfield;
  appearance: textfield;
}
.bm-input__control::-webkit-outer-spin-button,
.bm-input__control::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
.bm-input__control::placeholder { color: #dcdfd8; }
.bm-input__control:focus { outline: none; }
.bm-input__unit {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--rl-muted-2);
}

.bm-help {
  margin-top: 0.45rem;
  font-size: 0.8rem;
  line-height: 1.4;
  color: var(--rl-muted-2);
}
.bm-msg { margin-top: 0.45rem; font-size: 0.8rem; font-weight: 600; }
.bm-msg--error { color: #b42318; }
.bm-msg--warn { color: #8a5a00; }

/* segmented choices */
.bm-choice {
  border: 0;
  padding: 0;
  margin: 0 0 1.25rem;
  min-width: 0;
}
.bm-choice:last-child { margin-bottom: 0; }
.bm-choice legend { float: none; padding: 0; margin-bottom: 0.15rem; }
.bm-seg {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
}
.bm-seg--4 { grid-template-columns: repeat(4, 1fr); }
@media (max-width: 575.98px) {
  .bm-seg--4 { grid-template-columns: repeat(2, 1fr); }
}
.bm-seg__opt {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 0.1rem;
  padding: 0.7rem 0.8rem;
  border: 1.5px solid var(--rl-line);
  margin-left: -1.5px;
  cursor: pointer;
  background: #fff;
  transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}
.bm-seg__opt:first-child { margin-left: 0; }
.bm-seg__opt:hover { border-color: var(--rl-ink); z-index: 1; }
.bm-seg__opt.is-on {
  background: var(--rl-ink);
  border-color: var(--rl-ink);
  color: #fff;
  z-index: 2;
}
.bm-seg__opt.is-on::after {
  content: '';
  position: absolute;
  right: 8px;
  top: 8px;
  width: 8px;
  height: 8px;
  background: var(--rl-accent);
}
.bm-seg__radio {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}
.bm-seg__opt:has(.bm-seg__radio:focus-visible) { box-shadow: 0 0 0 3px var(--rl-accent); z-index: 3; }
.bm-seg__title {
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 700;
  text-transform: uppercase;
  font-size: 1.15rem;
  line-height: 1.05;
}
.bm-seg__sub {
  font-size: 0.75rem;
  color: var(--rl-muted-2);
}
.bm-seg__opt.is-on .bm-seg__sub { color: var(--rl-on-dark-muted); }

/* pain chips */
.bm-chips { display: flex; flex-wrap: wrap; gap: 0.5rem; }
.bm-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 0.85rem;
  border: 1.5px solid var(--rl-line);
  cursor: pointer;
  font-size: 0.88rem;
  background: #fff;
  transition: background-color 0.15s ease, border-color 0.15s ease;
}
.bm-chip:hover { border-color: var(--rl-ink); }
.bm-chip__box { position: absolute; opacity: 0; pointer-events: none; }
.bm-chip__tick {
  width: 14px;
  height: 14px;
  border: 1.5px solid var(--rl-ink);
  flex: none;
}
.bm-chip.is-on { background: var(--rl-ink); border-color: var(--rl-ink); color: #fff; }
.bm-chip.is-on .bm-chip__tick { background: var(--rl-accent); border-color: var(--rl-accent); }
.bm-chip:has(.bm-chip__box:focus-visible) { box-shadow: 0 0 0 3px var(--rl-accent); }

.bm-footer {
  border-top: 2px solid var(--rl-ink);
  padding-top: 1.25rem;
}
.bm-actions {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  flex-wrap: wrap;
}
.bm-progress {
  font-family: var(--rl-font-mono);
  font-size: 11.5px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--rl-muted-2);
}
.bm-progress__count {
  display: inline-block;
  background: var(--rl-accent);
  color: var(--rl-ink);
  font-weight: 700;
  padding: 1px 6px;
  margin-right: 0.3rem;
}

/* ---------- live guide ---------- */
.bm-aside {
  background: var(--rl-night);
  color: var(--rl-on-dark);
  border: 1px solid var(--rl-night);
}
@media (min-width: 992px) {
  .bm-aside {
    position: sticky;
    top: 24px;
  }
}
.bm-aside__head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.85rem 1rem;
  border-bottom: 1px solid var(--rl-line-dark);
}
.bm-aside__eyebrow {
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  text-transform: uppercase;
  font-size: 1.15rem;
  letter-spacing: 0.02em;
}
.bm-aside__live {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  font-family: var(--rl-font-mono);
  font-size: 10px;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: var(--rl-accent);
}
.bm-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--rl-accent);
  animation: bm-pulse 1.8s ease-in-out infinite;
}
@keyframes bm-pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.25; }
}
.bm-tip {
  padding: 1rem 1.1rem 1.15rem;
  border-top: 1px solid var(--rl-line-dark);
  min-height: 9.5rem;
}
.bm-tip__title {
  font-family: var(--rl-font-mono);
  font-size: 11.5px;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--rl-accent);
  margin: 0 0 0.6rem;
}
.bm-tip__steps {
  counter-reset: step;
  list-style: none;
  padding: 0;
  margin: 0;
}
.bm-tip__steps li {
  counter-increment: step;
  position: relative;
  padding-left: 2rem;
  margin-bottom: 0.45rem;
  font-size: 0.88rem;
  line-height: 1.45;
  color: #e6e8e2;
}
.bm-tip__steps li::before {
  content: counter(step, decimal-leading-zero);
  position: absolute;
  left: 0;
  top: 0.1rem;
  font-family: var(--rl-font-mono);
  font-size: 11px;
  color: var(--rl-on-dark-muted);
}
.bm-tip__text {
  margin: 0;
  font-size: 0.88rem;
  line-height: 1.5;
  color: #e6e8e2;
}
@media (prefers-reduced-motion: reduce) {
  .bm-dot { animation: none; }
}

/* Phones and tablets: the drawing pins to the top of the screen as a compact strip while the
   form scrolls under it. The column steps aside so the whole row is the sticky container. */
@media (max-width: 991.98px) {
  .bm-col-guide { display: contents; }
  .bm-aside {
    position: sticky;
    top: 0;
    z-index: 5;
    order: 1;
    flex: 0 0 auto;
    width: calc(100% - var(--bs-gutter-x));
    margin-inline: calc(var(--bs-gutter-x) * 0.5);
    align-self: flex-start;
  }
  .bm-aside__head,
  .bm-tip { display: none; }
  .bm-aside :deep(.mg-plate) { max-height: 30vh; }
  .bm-aside :deep(.mg-readout__cell) { padding: 0.4rem 0.45rem 0.45rem; }
  .bm-aside :deep(.mg-readout dd) { font-size: 1.1rem; }
}
</style>
