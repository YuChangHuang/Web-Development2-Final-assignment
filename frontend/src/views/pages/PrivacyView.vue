<template>
  <PageHeader compact :eyebrow="$t('aff.legal')" :title="$t('footer.privacy')" :lead="$t('aff.updated', { date: SITE.legalLastUpdated })" />
  <article class="legal-page">
    <EnglishOnlyNote />

    <Rich k="privacy.intro" tag="p" :args="siteArgs" />

    <h2 class="h5 mt-4">{{ t('privacy.collectH') }}</h2>
    <ul>
      <li><Rich k="privacy.account" /></li>
      <li><Rich k="privacy.body" /> {{ t('privacy.bodyMore') }}</li>
      <li><Rich k="privacy.bikes" /></li>
      <li><Rich k="privacy.video" /></li>
      <li><Rich k="privacy.payments" /></li>
      <li><Rich k="privacy.clicks" /></li>
      <li><Rich k="privacy.visits" /></li>
      <li><Rich k="privacy.feedback" /></li>
      <li><Rich k="privacy.abuse" /></li>
    </ul>

    <h2 class="h5 mt-4">{{ t('privacy.whyH') }}</h2>
    <ul>
      <li>{{ t('privacy.whyAccount') }}</li>
      <li>{{ t('privacy.whyBody') }}</li>
      <li>{{ t('privacy.whyPay') }}</li>
      <li>{{ t('privacy.whyClicks') }}</li>
    </ul>
    <p>{{ t('privacy.noSell') }}</p>

    <h2 class="h5 mt-4">{{ t('privacy.cookiesH') }}</h2>
    <p>{{ t('privacy.cookies1', siteArgs) }}</p>
    <p>{{ t('privacy.cookies2', siteArgs) }}</p>

    <h2 class="h5 mt-4">{{ t('privacy.whoH') }}</h2>
    <ul>
      <li><Rich k="privacy.stripe" /></li>
      <li><Rich k="privacy.host" /></li>
    </ul>

    <h2 class="h5 mt-4">{{ t('privacy.keepH') }}</h2>
    <p>{{ t('privacy.keep', siteArgs) }}</p>

    <h2 class="h5 mt-4">{{ t('privacy.rightsH') }}</h2>
    <Rich k="privacy.rights" tag="p" :args="siteArgs" />

    <h2 class="h5 mt-4">{{ t('privacy.changesH') }}</h2>
    <p>{{ t('privacy.changes') }}</p>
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
  authority: SITE.dataProtectionAuthority,
}))
</script>
