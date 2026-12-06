<template>
  <PageHeader compact :eyebrow="$t('aff.legal')" :title="$t('footer.terms')" :lead="$t('aff.updated', { date: SITE.legalLastUpdated })" />
  <article class="legal-page">
    <EnglishOnlyNote />
    <!-- GUESS: a plain-language starting point, not legal advice. Have it checked before launch. -->

    <p>By using {{ SITE.name }} you agree to these terms. If you do not agree, please do not use the site.</p>

    <h2 class="h5 mt-4">The service</h2>
    <p>
      {{ SITE.name }} offers tools to compare bike geometry, estimate bike fit, save your own bike setups and calculate
      tyre pressure. We may change, pause or stop any part of the service.
    </p>

    <h2 class="h5 mt-4">Fit scores and calculations are a guide only</h2>
    <p>
      Fit scores, rankings and tyre pressures come from simplified formulas and the data we have. They can be wrong or out
      of date. They are not professional advice. Check the brand's size chart, get a professional bike fit or a test ride,
      and follow the tyre and rim maker's pressure limits before you ride.
    </p>

    <h2 class="h5 mt-4">Your account</h2>
    <ul>
      <li>Keep your password private. You are responsible for what happens under your account.</li>
      <li>Only upload photos you own or have permission to use.</li>
      <li>Do not use {{ SITE.name }} to break the law, attack the site, or collect other people's data.</li>
      <li>We may close accounts that break these terms.</li>
    </ul>

    <h2 class="h5 mt-4">Sizing reports and the pass</h2>
    <ul>
      <li>
        A sizing report is a one-time payment for one report. The 6-month pass is a one-time payment that lets you make as
        many reports as you like and shows setup numbers on the fit pages for 6 months from payment. Buying the pass while
        one is running adds 6 months to the end date. Nothing renews automatically. Prices are shown before you pay and
        include VAT.
      </li>
      <li>Payments are handled by Stripe.</li>
      <li>
        Reports and the pass are digital content that starts straight away. When you buy you ask us to start immediately
        and agree that you then lose your legal 14-day right of withdrawal.
      </li>
      <li>
        30-day money-back promise: if you are not happy, email us within 30 days of paying and we refund the full amount.
        A refunded pass ends; a refunded report you have not used yet is removed.
      </li>
    </ul>

    <h2 class="h5 mt-4">Shops and affiliate links</h2>
    <p>
      {{ SITE.name }} links to shops and brands we do not control. Any purchase is between you and that shop, under the
      shop's own terms. Prices, stock and product details on their sites can differ from what {{ SITE.name }} shows. Some
      links are affiliate links, explained in our <router-link to="/affiliate-disclosure">affiliate disclosure</router-link>.
    </p>

    <h2 class="h5 mt-4">Content</h2>
    <p>
      The {{ SITE.name }} name, design and text belong to {{ SITE.name }}. Brand names and product names belong to their
      owners and are used only to identify their products.
    </p>

    <h2 class="h5 mt-4">Liability</h2>
    <p>
      {{ SITE.name }} is provided "as is". As far as the law allows, we are not liable for losses that come from using the
      site, from relying on its calculations, or from buying products through linked shops. Nothing in these terms limits
      rights you have under consumer law.
    </p>

    <h2 class="h5 mt-4">Law</h2>
    <p>These terms are governed by the law of {{ SITE.country }}.</p>

    <h2 class="h5 mt-4">Contact</h2>
    <p>Email <a :href="'mailto:' + SITE.contactEmail">{{ SITE.contactEmail }}</a>.</p>
  </article>
</template>

<script setup>
import EnglishOnlyNote from '@/components/EnglishOnlyNote.vue'
import { SITE } from '@/siteInfo'
</script>
