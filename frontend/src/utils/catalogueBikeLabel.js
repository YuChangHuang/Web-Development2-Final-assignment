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
