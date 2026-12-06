<template>
  <PageHeader :eyebrow="t('footer.about')" :title="t('about.title', { name: SITE.name })" :lead="t('about.lead', { name: SITE.name })" />
  <article class="legal-page">
    <h2 class="h5 mt-4">{{ t('about.whatH') }}</h2>
    <p>{{ t('about.what', { name: SITE.name }) }}</p>

    <h2 class="h5 mt-4">{{ t('about.numbersH') }}</h2>
    <p>{{ t('about.numbers') }}</p>

    <h2 class="h5 mt-4">{{ t('about.paidH', { name: SITE.name }) }}</h2>
    <p>{{ t('about.paid') }}</p>
    <ul>
      <li><strong>{{ t('about.checkPrice') }}</strong> {{ t('about.checkPriceText') }}</li>
      <li><strong>{{ t('about.report') }}</strong>{{ t('about.reportText') }}</li>
    </ul>
    <i18n-t keypath="about.neither" tag="p" scope="global">
      <template #link><router-link to="/affiliate-disclosure">{{ t('about.disclosureLink') }}</router-link></template>
    </i18n-t>

    <h2 class="h5 mt-4">{{ t('about.scoresH') }}</h2>
    <p>
      {{ t('about.scores') }} <router-link to="/methodology">{{ t('about.readHow') }}</router-link>.
      {{ t('about.scores2') }}
    </p>

    <h2 class="h5 mt-4">{{ t('about.contactH') }}</h2>
    <p>
      {{ t('about.contact') }}
      <a :href="'mailto:' + SITE.contactEmail">{{ SITE.contactEmail }}</a>
    </p>
  </article>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { SITE } from '@/siteInfo'

const { t } = useI18n()
</script>
