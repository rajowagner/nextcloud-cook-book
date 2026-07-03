/**
 * Format a scaled quantity for display: rounds sensibly and renders common
 * fractions so "0.5" shows as "½".
 */
const FRACTIONS = {
	0.25: '¼',
	0.5: '½',
	0.75: '¾',
	0.333: '⅓',
	0.667: '⅔',
}

export function formatQty(qty) {
	if (qty === null || qty === undefined || Number.isNaN(qty)) {
		return ''
	}

	const rounded = Math.round(qty * 100) / 100
	const whole = Math.floor(rounded)
	const frac = Math.round((rounded - whole) * 1000) / 1000

	// Snap to a nearby common fraction.
	for (const [value, glyph] of Object.entries(FRACTIONS)) {
		if (Math.abs(frac - Number(value)) < 0.02) {
			return whole > 0 ? `${whole}${glyph}` : glyph
		}
	}

	// Otherwise trim trailing zeroes.
	return String(rounded)
}

/** Scale an ingredient quantity from a base serving count to a target. */
export function scaleQty(qty, baseServings, targetServings) {
	if (qty === null || qty === undefined || !baseServings || !targetServings) {
		return qty
	}
	return (qty * targetServings) / baseServings
}

/** Human-readable total time, e.g. 75 -> "1 h 15 min". */
export function formatDuration(minutes) {
	if (!minutes) {
		return ''
	}
	const h = Math.floor(minutes / 60)
	const m = minutes % 60
	if (h && m) {
		return `${h} h ${m} min`
	}
	if (h) {
		return `${h} h`
	}
	return `${m} min`
}
