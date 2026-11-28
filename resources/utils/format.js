const units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB']

/**
 * The locale of the Panel user, e.g. `es_419` becomes `es-419`
 */
export function locale() {
  const code = window.panel?.translation?.code?.replace('_', '-')

  try {
    return code ? Intl.getCanonicalLocales(code)[0] : undefined
  } catch {
    return undefined
  }
}

/**
 * Same output as Kirby's `F::niceSize()`
 */
export function niceSize(bytes) {
  const size = Math.round(Number(bytes) || 0)

  if (size <= 0) {
    return '0 KB'
  }

  const unit = Math.min(Math.floor(Math.log(size) / Math.log(1024)), units.length - 1)
  const value = Math.round((size / 1024 ** unit) * 100) / 100

  return `${new Intl.NumberFormat(locale(), { maximumFractionDigits: 2 }).format(value)} ${units[unit]}`
}

export function percent(share) {
  return new Intl.NumberFormat(locale(), {
    style: 'percent',
    maximumFractionDigits: share > 0 && share < 0.1 ? 1 : 0,
  }).format(Number(share) || 0)
}

export function prefersReducedMotion() {
  return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false
}
