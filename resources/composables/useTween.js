import { onBeforeUnmount, ref, watch } from 'vue'
import { prefersReducedMotion } from '../utils/format'

/**
 * Animates a number from its previous value to the new one,
 * starting from 0 when the component is mounted
 */
export function useTween(source, duration = 700) {
  const value = ref(0)
  let frame = null

  watch(
    source,
    (to) => {
      cancelAnimationFrame(frame)
      to = Number(to) || 0

      if (prefersReducedMotion()) {
        value.value = to
        return
      }

      const from = value.value
      const start = performance.now()

      const step = (now) => {
        const progress = Math.min((now - start) / duration, 1)
        // ease out cubic
        value.value = from + (to - from) * (1 - Math.pow(1 - progress, 3))

        if (progress < 1) {
          frame = requestAnimationFrame(step)
        }
      }

      frame = requestAnimationFrame(step)
    },
    { immediate: true },
  )

  onBeforeUnmount(() => cancelAnimationFrame(frame))

  return value
}
