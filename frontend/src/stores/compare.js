import { defineStore } from 'pinia'

const KEY = 'ridelab.compare.v1'
export const COMPARE_MAX = 3

function load() {
  try {
    const raw = JSON.parse(localStorage.getItem(KEY) ?? '[]')
    return Array.isArray(raw) ? raw.filter((x) => x && Number.isFinite(Number(x.id))).slice(0, COMPARE_MAX) : []
  } catch {
    return []
  }
}

/**
 * The compare tray: up to three bikes (one frame size each), like a shopping cart.
 * Bikes are added from catalogue cards, bike pages or the search on /compare, and the
 * tray survives page changes and reloads (localStorage).
 * Item: {id, brand, model, year, year_to, frame_size, image_url, auto}
 */
export const useCompareStore = defineStore('compare', {
  state: () => ({ items: load(), flash: '' }),
  getters: {
    count: (s) => s.items.length,
    full: (s) => s.items.length >= COMPARE_MAX,
    ids: (s) => s.items.map((x) => x.id),
  },
  actions: {
    save() {
      try {
        localStorage.setItem(KEY, JSON.stringify(this.items))
      } catch {
        /* private mode: the tray still works for this visit */
      }
    },
    /** Same model already in the tray: index of it, or -1. */
    indexOfModel(brand, model) {
      return this.items.findIndex((x) => x.brand === brand && x.model === model)
    },
    has(brand, model) {
      return this.indexOfModel(brand, model) >= 0
    },
    /**
     * Add a bike, or swap the size when that model is already in. `slot` puts it in a given
     * column (replacing what was there). Returns false when the tray is full.
     */
    add(bike, slot = null) {
      const item = {
        id: Number(bike.id),
        brand: bike.brand,
        model: bike.model,
        year: bike.year ?? null,
        year_to: bike.year_to ?? null,
        frame_size: bike.frame_size ?? null,
        image_url: bike.image_url ?? null,
        // true when added without choosing a size (catalogue card): /compare may switch it to the rider's size
        auto: !!bike.auto,
      }
      const same = this.indexOfModel(item.brand, item.model)
      if (slot !== null && slot < COMPARE_MAX) {
        if (same >= 0 && same !== slot) this.items.splice(same, 1)
        const at = Math.min(slot, this.items.length)
        if (at < this.items.length) this.items[at] = item
        else this.items.push(item)
      } else if (same >= 0) {
        this.items[same] = item
      } else {
        if (this.full) return false
        this.items.push(item)
      }
      this.save()
      this.flash = `${item.brand} ${item.model}`
      return true
    },
    setSize(index, size) {
      const it = this.items[index]
      if (!it) return
      this.items[index] = { ...it, id: Number(size.id), frame_size: size.frame_size ?? null, auto: false }
      this.save()
    },
    removeAt(index) {
      this.items.splice(index, 1)
      this.save()
    },
    removeModel(brand, model) {
      const i = this.indexOfModel(brand, model)
      if (i >= 0) this.removeAt(i)
    },
    clear() {
      this.items = []
      this.save()
    },
    /** Replace everything, e.g. from a shared /compare?ids= link. */
    replace(items) {
      this.items = items.slice(0, COMPARE_MAX)
      this.save()
    },
  },
})
