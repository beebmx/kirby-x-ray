<script setup>
  import { computed, onMounted, ref } from 'vue'
  import { color, getColor, typeLabel } from '../../composables/useDataset'
  import { niceSize, percent } from '../../utils/format'

  const emit = defineEmits(['filter'])
  const props = defineProps({
    page: {
      type: Object,
      required: true,
    },
    active: {
      type: String,
      default: null,
    },
  })

  const hovered = ref(null)
  const ready = ref(false)

  const total = computed(() => Object.values(props.page.types ?? {}).reduce((sum, size) => sum + (size || 0), 0))

  const entries = computed(() =>
    Object.entries(props.page.types ?? {})
      .filter(([, size]) => size > 0)
      .map(([type, size]) => ({
        type,
        size,
        label: typeLabel(type),
        nice: niceSize(size),
        share: size / total.value,
        color: getColor((color[type] ?? color.other).base),
      }))
      .sort((a, b) => b.size - a.size),
  )

  const summary = computed(() => entries.value.map((entry) => `${entry.label}: ${entry.nice} (${percent(entry.share)})`).join(', '))

  // the segments grow from 0 once the bar is in the page
  onMounted(() => requestAnimationFrame(() => (ready.value = true)))

  const selected = computed(() => entries.value.find((entry) => entry.type === props.active)?.type ?? null)

  function isDimmed(entry) {
    const focus = hovered.value ?? selected.value
    return focus !== null && focus !== entry.type
  }

  function toggle(entry) {
    emit('filter', selected.value === entry.type ? 'all' : entry.type)
  }
</script>

<template>
  <div class="k-x-ray-types">
    <template v-if="entries.length">
      <div class="k-x-ray-types-bar" role="img" :aria-label="summary">
        <span
          v-for="entry in entries"
          :key="entry.type"
          class="k-x-ray-types-segment"
          :class="{ 'is-dimmed': isDimmed(entry) }"
          :style="{ width: ready ? `${entry.share * 100}%` : '0%', background: entry.color }"
          :title="`${entry.label}: ${entry.nice}`"
          @mouseenter="hovered = entry.type"
          @mouseleave="hovered = null"
          @click="toggle(entry)"
        />
      </div>

      <ul class="k-x-ray-types-legend">
        <li v-for="entry in entries" :key="entry.type">
          <button
            type="button"
            class="k-x-ray-types-item"
            :class="{ 'is-dimmed': isDimmed(entry), 'is-active': selected === entry.type }"
            :aria-pressed="selected === entry.type"
            @mouseenter="hovered = entry.type"
            @mouseleave="hovered = null"
            @focus="hovered = entry.type"
            @blur="hovered = null"
            @click="toggle(entry)"
          >
            <span class="k-x-ray-types-dot" :style="{ background: entry.color }" aria-hidden="true" />
            <span class="k-x-ray-types-label">{{ entry.label }}</span>
            <span class="k-x-ray-types-size">{{ entry.nice }}</span>
            <span class="k-x-ray-types-share">{{ percent(entry.share) }}</span>
          </button>
        </li>
      </ul>
    </template>

    <k-empty v-else icon="file">{{ $t('files.empty') }}</k-empty>
  </div>
</template>

<style scoped>
  .k-x-ray-types {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-4);
    width: 100%;
  }
  .k-x-ray-types-bar {
    display: flex;
    gap: 2px;
    height: 0.875rem;
    border-radius: var(--rounded);
    background: light-dark(var(--color-gray-200), var(--color-gray-800));
    overflow: hidden;
  }
  .k-x-ray-types-segment {
    display: block;
    min-width: 3px;
    height: 100%;
    cursor: pointer;
  }
  .k-x-ray-types-legend {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(13rem, 1fr));
    gap: var(--spacing-2) var(--spacing-6);
  }
  .k-x-ray-types-item {
    display: flex;
    align-items: center;
    gap: var(--spacing-2);
    width: calc(100% + var(--spacing-4));
    padding: var(--spacing-1) var(--spacing-2);
    margin-inline: calc(var(--spacing-2) * -1);
    border-radius: var(--rounded);
    font: inherit;
    font-size: var(--text-sm);
    color: inherit;
    text-align: start;
    cursor: pointer;
  }
  .k-x-ray-types-item:hover,
  .k-x-ray-types-item.is-active {
    background: light-dark(var(--color-gray-200), var(--color-gray-800));
  }
  .k-x-ray-types-item:focus-visible {
    outline: var(--outline);
  }
  .k-x-ray-types-dot {
    flex-shrink: 0;
    width: 0.625rem;
    height: 0.625rem;
    border-radius: 50%;
  }
  .k-x-ray-types-label {
    flex-grow: 1;
  }
  .k-x-ray-types-size,
  .k-x-ray-types-share {
    font-variant-numeric: tabular-nums;
  }
  .k-x-ray-types-share {
    min-width: 3rem;
    text-align: end;
    color: var(--color-text-dimmed);
  }
  .is-dimmed {
    opacity: 0.35;
  }

  @media (prefers-reduced-motion: no-preference) {
    .k-x-ray-types-segment {
      transition:
        width 0.6s cubic-bezier(0.22, 1, 0.36, 1),
        opacity 0.2s;
    }
    .k-x-ray-types-item {
      transition:
        opacity 0.2s,
        background-color 0.15s;
    }
  }
</style>
