/** One-line label for a catalogue bike in selects (brand, model, stack/reach). */
export function catalogueBikeOptionLabel(b) {
  if (!b) return ''
  const geo =
    b.stack_mm != null && b.reach_mm != null
      ? `Stack ${b.stack_mm} mm / Reach ${b.reach_mm} mm`
      : b.stack_mm != null
        ? `Stack ${b.stack_mm} mm`
        : b.reach_mm != null
          ? `Reach ${b.reach_mm} mm`
          : ''
  const tail = geo ? ` · ${geo}` : ''
  return `${b.brand} ${b.model}${tail}`
}

/** Model years a catalogue row covers: "2024" or "2020–2022" when one frame generation spans several years. */
export function bikeYears(b) {
  if (!b || b.year == null) return ''
  return b.year_to && b.year_to !== b.year ? `${b.year}–${b.year_to}` : String(b.year)
}
