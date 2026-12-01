<template>
  <PageHeader eyebrow="About" :title="'About ' + SITE.name" :lead="SITE.name + ' helps you pick a bike that fits your body, before you spend thousands on one.'" />
  <article class="legal-page">

    <h2 class="h5 mt-4">What we do</h2>
    <p>
      You enter a few body measurements, and {{ SITE.name }} compares them with the frame geometry (stack, reach and
      angles) of popular road, gravel and mountain bikes, size by size. You can compare up to three bikes side by side,
      see a ranking of the frames that fit you best, keep notes on your own bikes, and work out a starting tyre pressure.
    </p>

    <h2 class="h5 mt-4">Where the numbers come from</h2>
    <p>
      Geometry is copied from published manufacturer geometry charts. Each bike page links to the source. When a value is
      not published we show N/A rather than guess.
    </p>

    <h2 class="h5 mt-4">How {{ SITE.name }} is paid for</h2>
    <p>
      The core tools are free. There are two ways we earn money:
    </p>
    <ul>
      <li>
        <strong>Check price</strong> buttons. Some are affiliate links: if you buy after clicking one, the shop may pay us
        a small commission. You pay the same price.
      </li>
      <li><strong>The personal sizing report</strong>, an optional one-time payment: €9.99 for one report or €19 for a 6-month pass.</li>
    </ul>
    <p>
      Neither changes our fit scores or rankings, which come only from the geometry numbers and your measurements. Read
      the <router-link to="/affiliate-disclosure">affiliate disclosure</router-link> for details.
    </p>

    <h2 class="h5 mt-4">A note on fit scores</h2>
    <p>
      Fit results come from a contact-point method that works out where your saddle and hands need to be and whether each
      frame can get them there with normal parts. <router-link to="/methodology">Read exactly how it works</router-link>.
      They are not a replacement for a professional bike fit or a test ride. Always check the brand's own size chart before you buy.
    </p>

    <h2 class="h5 mt-4">Contact</h2>
    <p>
      Questions, corrections or partnership requests:
      <a :href="'mailto:' + SITE.contactEmail">{{ SITE.contactEmail }}</a>
    </p>
  </article>
</template>

<script setup>
import { SITE } from '@/siteInfo'
</script>
