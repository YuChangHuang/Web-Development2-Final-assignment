<template>
  <article class="legal-page">
    <!-- GUESS: a plain-language starting point, not legal advice. Have it checked before launch. -->
    <h1 class="h2 mb-1">Terms of use</h1>
    <p class="text-secondary small">Last updated: {{ SITE.legalLastUpdated }}</p>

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

    <h2 class="h5 mt-4">Premium</h2>
    <ul>
      <li>
        Premium is a one-time payment (the price is shown on the Premium page before you pay) that unlocks Premium features
        for one year from the moment of payment. It does not renew automatically.
      </li>
      <li>Payments are handled by Stripe.</li>
      <li>
        Premium is digital content that starts straight away. When you buy it you ask us to start immediately and agree
        that you then lose your 14-day right of withdrawal. If Premium does not work as described, email us and we will fix
        it or refund you.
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
import { SITE } from '@/siteInfo'
</script>
