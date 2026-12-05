import { defineStore } from 'pinia'

/** Catalogue filters. Kept here so they survive going to a bike page and back; the URL mirrors them. */
export const useCatalogStore = defineStore('catalog', {
  state: () => ({
    search: '',
    category: '',
    brands: [],
    year: '',
    sort: 'brand',
    page: 1,
  }),
  getters: {
    activeCount: (s) => (s.category ? 1 : 0) + s.brands.length + (s.year ? 1 : 0) + (s.search.trim() ? 1 : 0),
  },
  actions: {
    setFilters(partial) {
      Object.assign(this, partial)
    },
    resetPage() {
      this.page = 1
    },
    clear() {
      Object.assign(this, { search: '', category: '', brands: [], year: '', page: 1 })
    },
  },
})
