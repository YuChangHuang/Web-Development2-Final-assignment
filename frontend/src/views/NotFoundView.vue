<template>
  <PageHeader :eyebrow="t('nf.eyebrow')" :title="t('meta.not-found.title')" :lead="t('nf.lead')">
    <div class="d-flex flex-wrap gap-2">
      <router-link to="/" class="btn btn-accent">{{ t('nf.home') }}</router-link>
      <router-link to="/bikes" class="btn rl-btn-ghost">{{ t('footer.catalogue') }}</router-link>
    </div>
  </PageHeader>
</template>

<script setup>
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
</script>
