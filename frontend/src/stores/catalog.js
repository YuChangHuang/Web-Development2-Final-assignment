import { defineStore } from 'pinia'

/** Minimal filters for the bike catalogue (small dataset — no advanced sort UI). */
export const useCatalogStore = defineStore('catalog', {
  state: () => ({
    search: '',
    category: '',
    page: 1,
  }),
  actions: {
    setFilters(partial) {
      Object.assign(this, partial)
    },
    resetPage() {
      this.page = 1
    },
  },
})
