<template>
  <PageHeader compact :eyebrow="t('aff.legal')" :title="t('footer.affiliate')" :lead="t('aff.updated', { date: SITE.legalLastUpdated })" />
  <article class="legal-page">
    <i18n-t keypath="aff.intro" tag="p" scope="global">
      <template #btn><strong>{{ t('about.checkPrice') }}</strong></template>
      <template #name>{{ SITE.name }}</template>
    </i18n-t>

    <h2 class="h5 mt-4">{{ t('aff.meansH') }}</h2>
    <ul>
      <li v-for="(line, i) in tl('aff.means')" :key="i">{{ line }}</li>
    </ul>

    <h2 class="h5 mt-4">{{ t('aff.programsH') }}</h2>
    <!-- GUESS: list the programs here once you are approved, for example
         "Ride Lab is a participant in the AWIN affiliate network." If you join Amazon Associates you must also
         include the exact sentence Amazon requires: "As an Amazon Associate I earn from qualifying purchases." -->
    <p>{{ t('aff.programs') }}</p>

    <h2 class="h5 mt-4">{{ t('prem.questions') }}</h2>
    <i18n-t keypath="aff.email" tag="p" scope="global">
      <template #email><a :href="'mailto:' + SITE.contactEmail">{{ SITE.contactEmail }}</a></template>
    </i18n-t>
  </article>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { tl } from '@/i18n'
import { SITE } from '@/siteInfo'

const { t } = useI18n()
</script>
