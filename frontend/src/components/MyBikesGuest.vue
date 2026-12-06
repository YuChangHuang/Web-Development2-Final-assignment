<template>
  <div class="mbg">
    <section class="mbg-hero">
      <div class="mbg-hero__text">
        <p class="mbg-eyebrow">{{ t('mbg.eyebrow') }}</p>
        <h2 class="mbg-title">{{ t('mbg.title') }}</h2>
        <p class="mbg-lead">
          {{ t('mbg.lead') }}
        </p>
        <div class="d-flex flex-wrap gap-2 mt-3">
          <router-link class="btn btn-accent" :to="{ path: '/register', query: { redirect: '/my-bikes' } }">{{ t('mbg.createFree') }}</router-link>
          <router-link class="btn btn-outline-dark" :to="{ path: '/login', query: { redirect: '/my-bikes' } }">{{ t('nav.login') }}</router-link>
        </div>
        <p class="mbg-small">{{ t('mbg.small') }}</p>
      </div>

      <!-- A small, static preview of the parts editor (not a form). -->
      <div class="mbg-demo" aria-hidden="true">
        <div class="mbg-demo__bar">
          <span>Giant</span><span>TCR Advanced Pro</span><span>2025</span><span>M</span>
        </div>
        <div class="mbg-demo__note"><b>{{ t('mbg.loaded') }}</b> TCR Advanced Pro 1 Di2, {{ t('rep.sizeLower', { size: 'M' }) }}</div>
        <div class="mbg-demo__part mbg-demo__part--mod">
          <div class="mbg-demo__head">{{ t('pe.part.stem').toLocaleUpperCase() }} <i class="mbg-tag mbg-tag--mod">{{ t('pe.modified') }}</i></div>
          <div class="mbg-demo__row"><span>{{ t('pe.length') }}</span><b>90 mm</b><em>{{ t('pe.stockVal', { v: '100 mm' }) }}</em></div>
          <div class="mbg-demo__row"><span>{{ t('pe.angle') }}</span><b>−10°</b></div>
        </div>
        <div class="mbg-demo__part">
          <div class="mbg-demo__head">{{ t('pe.part.bar').toLocaleUpperCase() }} <i class="mbg-tag">{{ t('mb.stock') }}</i></div>
          <div class="mbg-demo__row"><span>{{ t('pe.width') }}</span><b>420 mm</b></div>
        </div>
        <div class="mbg-demo__part">
          <div class="mbg-demo__head">{{ t('pe.part.crank').toLocaleUpperCase() }} <i class="mbg-tag">{{ t('mb.stock') }}</i></div>
          <div class="mbg-demo__row"><span>{{ t('pe.length') }}</span><b>172.5 mm</b></div>
        </div>
      </div>
    </section>

    <ol class="mbg-steps">
      <li>
        <span class="mbg-num">01</span>
        <h3>{{ t('mbg.s1') }}</h3>
        <p>{{ t('mbg.s1t') }}</p>
      </li>
      <li>
        <span class="mbg-num">02</span>
        <h3>{{ t('mbg.s2') }}</h3>
        <p>{{ t('mbg.s2t') }}</p>
      </li>
      <li>
        <span class="mbg-num">03</span>
        <h3>{{ t('mbg.s3') }}</h3>
        <p>{{ t('mbg.s3t') }}</p>
      </li>
      <li>
        <span class="mbg-num">04</span>
        <h3>{{ t('mbg.s4') }}</h3>
        <i18n-t keypath="mbg.s4t" tag="p" scope="global"><template #link><router-link to="/premium">{{ t('mbg.reportLink') }}</router-link></template></i18n-t>
      </li>
    </ol>

    <p v-if="brands.length" class="mbg-brands">
      {{ t('mbg.soFar') }} <strong>{{ brands.join(', ') }}</strong>. {{ t('mbg.more') }}
    </p>
  </div>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { onMounted, ref } from 'vue'
import api from '@/api/client'

const { t } = useI18n()

const brands = ref([])

onMounted(async () => {
  try {
    const { data } = await api.get('/api/bike-builds')
    const set = new Set()
    for (const m of data.models || []) if (m.years.some((y) => y.builds.length)) set.add(m.brand)
    brands.value = [...set].sort()
  } catch {
    brands.value = []
  }
})
</script>

<style scoped>
.mbg-hero {
  display: grid;
  grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr);
  gap: 2rem;
  align-items: center;
  padding: 1.5rem 0 2rem;
  border-bottom: 1px solid var(--rl-line, #ddd);
}
@media (max-width: 860px) {
  .mbg-hero {
    grid-template-columns: 1fr;
  }
}
.mbg-eyebrow {
  font-family: var(--rl-font-mono, monospace);
  text-transform: uppercase;
  letter-spacing: 0.08em;
  font-size: 0.75rem;
  color: var(--rl-muted, #555);
  margin-bottom: 0.5rem;
}
.mbg-title {
  font-family: var(--rl-font-display, inherit);
  text-transform: uppercase;
  font-size: clamp(1.6rem, 3.2vw, 2.4rem);
  line-height: 1.02;
  margin-bottom: 0.75rem;
}
.mbg-lead {
  color: var(--rl-muted, #555);
  max-width: 38rem;
  margin-bottom: 0;
}
.mbg-small {
  font-size: 0.8rem;
  color: var(--rl-muted, #666);
  margin: 0.6rem 0 0;
}
.mbg-demo {
  background: var(--rl-ink, #0d0d0d);
  color: #fff;
  padding: 1rem;
  font-size: 0.85rem;
}
.mbg-demo__bar {
  display: grid;
  grid-template-columns: 1fr 1.6fr 0.8fr 0.5fr;
  gap: 0.35rem;
  margin-bottom: 0.6rem;
}
.mbg-demo__bar span {
  border: 1px solid rgba(255, 255, 255, 0.35);
  padding: 0.3rem 0.45rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.mbg-demo__note {
  border-left: 3px solid #fff;
  padding: 0.3rem 0.5rem;
  background: rgba(255, 255, 255, 0.08);
  margin-bottom: 0.6rem;
}
.mbg-demo__note b {
  background: #fff;
  color: #000;
  font-size: 0.7rem;
  padding: 1px 4px;
  margin-right: 0.35rem;
}
.mbg-demo__part {
  background: #fff;
  color: #111;
  border-left: 3px solid #9aa0a6;
  padding: 0.45rem 0.6rem;
  margin-top: 0.4rem;
}
.mbg-demo__part--mod {
  border-left-color: #d9480f;
}
.mbg-demo__head {
  font-family: var(--rl-font-display, inherit);
  font-weight: 700;
  letter-spacing: 0.02em;
  margin-bottom: 0.2rem;
}
.mbg-tag {
  font-style: normal;
  font-family: var(--rl-font-body, inherit);
  font-weight: 600;
  font-size: 0.7rem;
  background: #e9ecef;
  padding: 1px 5px;
  margin-left: 0.3rem;
}
.mbg-tag--mod {
  background: #d9480f;
  color: #fff;
}
.mbg-demo__row {
  display: flex;
  gap: 0.6rem;
  align-items: baseline;
}
.mbg-demo__row span {
  width: 4.5rem;
  color: #666;
}
.mbg-demo__row em {
  font-style: normal;
  color: #d9480f;
  font-size: 0.78rem;
}
.mbg-steps {
  list-style: none;
  padding: 0;
  margin: 2rem 0 1.5rem;
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 1.25rem;
}
@media (max-width: 860px) {
  .mbg-steps {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 480px) {
  .mbg-steps {
    grid-template-columns: 1fr;
  }
}
.mbg-steps li {
  border-top: 2px solid var(--rl-ink, #111);
  padding-top: 0.6rem;
}
.mbg-num {
  font-family: var(--rl-font-mono, monospace);
  color: var(--rl-muted, #555);
  font-size: 0.8rem;
}
.mbg-steps h3 {
  font-family: var(--rl-font-display, inherit);
  text-transform: uppercase;
  font-size: 1.1rem;
  margin: 0.2rem 0 0.35rem;
}
.mbg-steps p {
  font-size: 0.9rem;
  color: var(--rl-muted, #555);
  margin: 0;
}
.mbg-brands {
  font-size: 0.9rem;
  color: var(--rl-muted, #555);
}
</style>
