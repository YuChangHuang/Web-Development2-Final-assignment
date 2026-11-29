<template>
  <article class="legal-page">
    <h1 class="h2 mb-1">Affiliate disclosure</h1>
    <p class="text-secondary small">Last updated: {{ SITE.legalLastUpdated }}</p>

    <p>
      {{ SITE.name }} takes part in affiliate programs. When you click a <strong>Check price</strong> button and then buy
      something, the shop may pay {{ SITE.name }} a commission. The price you pay stays the same.
    </p>

    <h2 class="h5 mt-4">What this means for you</h2>
    <ul>
      <li>Shop links are the Check price buttons. They are marked as sponsored and open in a new tab.</li>
      <li>
        Fit scores, rankings and comparisons are calculated from bike geometry and your measurements only. Whether a bike
        has an affiliate link, or how much a shop pays, does not change them.
      </li>
      <li>Not every link earns us money. Some go straight to a brand's website without any commission.</li>
      <li>Prices and stock are set by the shops and can change at any time. Always check the final price on the shop's site.</li>
    </ul>

    <h2 class="h5 mt-4">Programs we work with</h2>
    <!-- GUESS: list the programs here once you are approved, for example
         "Ride Lab is a participant in the AWIN affiliate network." If you join Amazon Associates you must also
         include the exact sentence Amazon requires: "As an Amazon Associate I earn from qualifying purchases." -->
    <p>We work with bike shops and brands through affiliate networks. This page will list them as we join.</p>

    <h2 class="h5 mt-4">Questions</h2>
    <p>Email <a :href="'mailto:' + SITE.contactEmail">{{ SITE.contactEmail }}</a>.</p>
  </article>
</template>

<script setup>
import { SITE } from '@/siteInfo'
</script>
