<template>
  <PageHeader compact :eyebrow="$t('aff.legal')" :title="$t('footer.privacy')" :lead="$t('aff.updated', { date: SITE.legalLastUpdated })" />
  <article class="legal-page">
    <EnglishOnlyNote />
    <!-- GUESS: a plain-language starting point for a small site in the EU, not legal advice.
         Have it checked before you rely on it, and update it when you add analytics, ads or newsletters. -->

    <p>
      This policy explains what personal data {{ SITE.name }} collects, why, and what your rights are. {{ SITE.name }} is
      run from {{ SITE.country }} and follows the EU General Data Protection Regulation (GDPR). You can reach us at
      <a :href="'mailto:' + SITE.contactEmail">{{ SITE.contactEmail }}</a>.
    </p>

    <h2 class="h5 mt-4">What we collect</h2>
    <ul>
      <li>
        <strong>Account details:</strong> your username, email address and a scrambled (hashed) version of your password.
        We never store the password itself.
      </li>
      <li>
        <strong>Body measurements:</strong> height, inseam, arm span, shoulder width, riding style, flexibility, riding
        experience and, if you enter them, weight and any pain or old injuries you tick. Pain is health data: we use it only
        to adjust your fit result and never share it. Without an account they stay in your own browser; we only receive them for the moment it takes
        to work out your result, and do not store them. With an account we store them only after you tick the box that
        allows it.
      </li>
      <li>
        <strong>Your bikes:</strong> the setups, notes, dates and photos you add under My bikes.
      </li>
      <li>
        <strong>Payments and reports:</strong> if you buy a sizing report or pass, we store the Stripe checkout and payment
        references, the product, the amount, the currency, the payment status, your pass end date and the reports you make
        (a copy of your measurements and results). Card details go straight to Stripe and never reach us.
      </li>
      <li>
        <strong>Shop link clicks:</strong> when you click a Check price button we record which link, which bike, on which
        page, and when. We do not record who you are, your IP address or your browser for this.
      </li>
      <li>
        <strong>Visit counts:</strong> to see which pages help people, your browser tells us what happened (for example
        "page viewed", "entered measurements", "saw their size", "clicked a shop") and on which page, plus the website you
        came from for the first page of a visit. No cookie, IP address, browser details or account is linked to it, so it
        cannot be traced back to you. Browsers with Do Not Track switched on send nothing. We keep these counts for about
        13 months.
      </li>
      <li>
        <strong>Size feedback and bike requests:</strong> if you tell us whether your bike's size fits, we store the bike,
        the size, your answer and, if you entered them, your height and inseam rounded to whole centimetres. A bike request
        stores only the brand, model and note you type. Neither is linked to you.
      </li>
      <li>
        <strong>Abuse protection:</strong> to stop password guessing and spam we count attempts per visitor for a short time
        (for example 15 minutes). We store a scrambled code made from your IP address, never the address itself, and delete
        it when that time is up.
      </li>
    </ul>

    <h2 class="h5 mt-4">Why we use it</h2>
    <ul>
      <li>
        To run your account and show you your saved bikes. The legal basis is our agreement with you when you sign up.
      </li>
      <li>
        To store your body measurements in your account and show you sizes that fit. Measurements such as weight can say
        something about your health, so the legal basis is your explicit consent. You can withdraw it at any time by
        deleting your measurements; that does not affect anything we did before.
      </li>
      <li>To process payments for reports and passes and keep the records the law requires. The legal basis is our agreement with you and our legal duties.</li>
      <li>
        To count shop link clicks, so we can see which bikes people are interested in and check the commissions we are
        paid. The legal basis is our legitimate interest in running the site.
      </li>
    </ul>
    <p>We do not sell your data, and we never share your body measurements with shops.</p>

    <h2 class="h5 mt-4">Cookies and local storage</h2>
    <p>
      {{ SITE.name }} does not set tracking or advertising cookies. When you log in, your browser keeps a login token in
      local storage so you stay signed in. It is removed when you log out. If you use the size tool without an account, your
      measurements are kept in your browser's local storage so you don't have to type them again; delete them on the
      measurements page. Both are strictly necessary for the service you asked for, so they do not need cookie consent.
    </p>
    <p>
      When you click through to a shop, that shop and its affiliate network (for example AWIN) may set their own cookies to
      record that you came from {{ SITE.name }}. When you pay you are sent to Stripe's checkout page, where
      Stripe may use cookies for security and fraud prevention. Those are covered by the shop's or Stripe's own privacy
      policy.
    </p>

    <h2 class="h5 mt-4">Who else handles your data</h2>
    <ul>
      <li><strong>Stripe</strong> processes payments.</li>
      <li><strong>Our hosting provider</strong> (Hetzner, in the EU) stores the website and database.</li>
    </ul>

    <h2 class="h5 mt-4">How long we keep it</h2>
    <p>
      We keep your account data until you delete your account. Payment records are kept for as long as tax law requires
      (in {{ SITE.country }}, usually 7 years); when you delete your account they are kept without your name or email.
      Click records are kept for up to 24 months.
    </p>

    <h2 class="h5 mt-4">Your rights</h2>
    <p>
      You can see, correct, export or delete your data, or object to how we use it. On your
      <router-link to="/account">account page</router-link> you can download all your data as a file and delete your
      account in one step; you can also delete your measurements and bikes on their own pages, or email us. If you are unhappy with how we handle your data, you can complain
      to your national data protection authority (in the Netherlands, the {{ SITE.dataProtectionAuthority }}).
    </p>

    <h2 class="h5 mt-4">Changes</h2>
    <p>If we change this policy we will update the date at the top of this page.</p>
  </article>
</template>

<script setup>
import EnglishOnlyNote from '@/components/EnglishOnlyNote.vue'
import { SITE } from '@/siteInfo'
</script>
