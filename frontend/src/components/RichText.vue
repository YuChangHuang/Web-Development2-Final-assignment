<template>
  <component :is="tag">
    <template v-for="(p, i) in parts" :key="i">
      <strong v-if="p.kind === 'b'">{{ p.text }}</strong>
      <em v-else-if="p.kind === 'i'">{{ p.text }}</em>
      <a v-else-if="p.kind === 'cite'" :href="'#ref-' + p.id" class="m-cite">{{ p.text }}</a>
      <router-link v-else-if="p.kind === 'to'" :to="p.id">{{ p.text }}</router-link>
      <a v-else-if="p.kind === 'mail'" :href="'mailto:' + p.id">{{ p.text }}</a>
      <a v-else-if="p.kind === 'a'" :href="p.id" target="_blank" rel="noopener">{{ p.text }}</a>
      <template v-else>{{ p.text }}</template>
    </template>
  </component>
</template>

<script setup>
// Renders a translated string with a few markers, so legal and method pages can keep
// links and emphasis without putting HTML in the message catalogue:
//   [[b¦bold]]  [[i¦italic]]  [[cite:id¦label]]  [[to:/path¦label]]  [[mail:addr¦label]]  [[a:https://…¦label]]
// The broken bar is the separator on purpose: vue-i18n treats "|" as a plural split.
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

const props = defineProps({
  k: { type: String, required: true },
  tag: { type: String, default: 'span' },
  args: { type: Object, default: () => ({}) },
})

const { t } = useI18n()
const re = /\[\[(b|i)¦([^\]]+)\]\]|\[\[(cite|to|mail|a):([^¦\]]+)¦([^\]]+)\]\]/g

const parts = computed(() => {
  const s = String(t(props.k, props.args))
  const out = []
  let last = 0
  for (const m of s.matchAll(re)) {
    if (m.index > last) out.push({ kind: 't', text: s.slice(last, m.index) })
    if (m[1]) out.push({ kind: m[1], text: m[2] })
    else out.push({ kind: m[3], id: m[4], text: m[5] })
    last = m.index + m[0].length
  }
  if (last < s.length) out.push({ kind: 't', text: s.slice(last) })
  return out
})
</script>

<style scoped>
.m-cite {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  white-space: nowrap;
  text-decoration: none;
  color: var(--rl-ink);
  background: var(--rl-mist);
  padding: 1px 5px;
}
.m-cite:hover {
  background: var(--rl-accent);
}
</style>
