<template>
  <PageHeader compact :eyebrow="$t('aff.legal')" :title="$t('footer.terms')" :lead="$t('aff.updated', { date: SITE.legalLastUpdated })" />
  <article class="legal-page">
    <EnglishOnlyNote />

    <p>{{ t('terms.intro', siteArgs) }}</p>

    <h2 class="h5 mt-4">{{ t('terms.serviceH') }}</h2>
    <p>{{ t('terms.service', siteArgs) }}</p>

    <h2 class="h5 mt-4">{{ t('terms.guideH') }}</h2>
    <p>{{ t('terms.guide') }}</p>

    <h2 class="h5 mt-4">{{ t('terms.accountH') }}</h2>
    <ul>
      <li>{{ t('terms.account1') }}</li>
      <li>{{ t('terms.account2') }}</li>
      <li>{{ t('terms.account3', siteArgs) }}</li>
      <li>{{ t('terms.account4') }}</li>
    </ul>

    <h2 class="h5 mt-4">{{ t('terms.reportsH') }}</h2>
    <ul>
      <li>{{ t('terms.report1') }}</li>
      <li>{{ t('terms.report2') }}</li>
      <li>{{ t('terms.report3') }}</li>
      <li>{{ t('terms.report4') }}</li>
    </ul>

    <h2 class="h5 mt-4">{{ t('terms.shopsH') }}</h2>
    <Rich k="terms.shops" tag="p" :args="siteArgs" />

    <h2 class="h5 mt-4">{{ t('terms.contentH') }}</h2>
    <p>{{ t('terms.content', siteArgs) }}</p>

    <h2 class="h5 mt-4">{{ t('terms.liabilityH') }}</h2>
    <p>{{ t('terms.liability', siteArgs) }}</p>

    <h2 class="h5 mt-4">{{ t('terms.lawH') }}</h2>
    <p>{{ t('terms.law', siteArgs) }}</p>

    <h2 class="h5 mt-4">{{ t('terms.contactH') }}</h2>
    <Rich k="terms.contact" tag="p" :args="siteArgs" />
  </article>
</template>

<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import EnglishOnlyNote from '@/components/EnglishOnlyNote.vue'
import Rich from '@/components/RichText.vue'
import { SITE } from '@/siteInfo'

const { t } = useI18n()
const siteArgs = computed(() => ({
  name: SITE.name,
  country: SITE.country,
  email: SITE.contactEmail,
}))
</script>
