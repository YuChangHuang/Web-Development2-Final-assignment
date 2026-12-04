export function emptyMyBikeForm() {
  return {
    bike_id: '',
    nickname: '',
    notes: '',
    stack_mm: '',
    reach_mm: '',
    head_tube_angle: '',
    seat_tube_angle: '',
    purchased_on: '',
    last_service_on: '',
    weight_kg: '',
    groupset: '',
    wheelset: '',
    tires: '',
    crank_length_mm: '',
    stem_length_mm: '',
    handlebar_width_mm: '',
    stem_angle_deg: '',
    spacers_mm: '',
    saddle_height_mm: '',
    saddle_setback_mm: '',
    bar_reach_mm: '',
    cockpit: 'separate',
    build_key: '',
    build_size: '',
    parts: {},
  }
}

/** Fill form fields from GET /api/my-bikes/:id (or list item with same shape). */
export function syncMyBikeFormFromApi(form, item) {
  if (!item) return
  form.bike_id = item.bike_id != null && item.bike_id !== '' ? item.bike_id : ''
  form.nickname = item.nickname ?? ''
  form.notes = item.notes ?? ''
  form.stack_mm = item.stack_mm != null ? String(item.stack_mm) : ''
  form.reach_mm = item.reach_mm != null ? String(item.reach_mm) : ''
  form.head_tube_angle = item.head_tube_angle != null ? String(item.head_tube_angle) : ''
  form.seat_tube_angle = item.seat_tube_angle != null ? String(item.seat_tube_angle) : ''
  form.purchased_on = item.purchased_on ? String(item.purchased_on).slice(0, 10) : ''
  form.last_service_on = item.last_service_on ? String(item.last_service_on).slice(0, 10) : ''
  form.weight_kg = item.weight_kg != null ? String(item.weight_kg) : ''
  form.groupset = item.groupset ?? ''
  form.wheelset = item.wheelset ?? ''
  form.tires = item.tires ?? ''
  form.crank_length_mm = item.crank_length_mm != null ? String(item.crank_length_mm) : ''
  form.stem_length_mm = item.stem_length_mm != null ? String(item.stem_length_mm) : ''
  form.handlebar_width_mm = item.handlebar_width_mm != null ? String(item.handlebar_width_mm) : ''
  for (const k of ['stem_angle_deg', 'spacers_mm', 'saddle_height_mm', 'saddle_setback_mm', 'bar_reach_mm']) {
    form[k] = item[k] != null ? String(Number(item[k])) : ''
  }
  form.cockpit = item.cockpit || 'separate'
  form.build_key = item.build_key || ''
  form.build_size = item.build_size || ''
  form.parts = item.parts_overrides ? JSON.parse(JSON.stringify(item.parts_overrides)) : legacyOverrides(item)
}

/** A bike saved before parts existed: every value it has is the rider's own. */
function legacyOverrides(item) {
  const out = {}
  for (const p of item.parts || []) {
    for (const [f, v] of Object.entries(p.fields)) {
      if (v.status !== 'empty') (out[p.key] ||= {})[f] = v.value
    }
  }
  return out
}

export function myBikeFormToPayload(form) {
  const num = (v) => (v === '' || v == null ? null : Number(v))
  const float = (v) => (v === '' || v == null ? null : parseFloat(String(v), 10))
  return {
    bike_id: form.bike_id === '' || form.bike_id === null ? null : Number(form.bike_id),
    nickname: form.nickname.trim() || null,
    notes: form.notes.trim() || null,
    stack_mm: num(form.stack_mm),
    reach_mm: num(form.reach_mm),
    head_tube_angle: float(form.head_tube_angle),
    seat_tube_angle: float(form.seat_tube_angle),
    purchased_on: form.purchased_on || null,
    last_service_on: form.last_service_on || null,
    weight_kg: float(form.weight_kg),
    // The parts (stem, bar, cranks...) travel as the stock build plus the rider's changes; the server
    // fills the older one-number columns from them.
    build_key: form.build_key || null,
    build_size: form.build_size || null,
    parts: form.parts || {},
  }
}
