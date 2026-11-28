<script setup>
  import { computed, onMounted, ref } from 'vue'
  import { niceSize } from '../../utils/format'

  const props = defineProps({
    pages: {
      type: Array,
      default: () => [],
    },
  })

  const ready = ref(false)

  // same icons as the rows of the tables and the colors of the Kirby status button
  const statuses = [
    { status: 'listed', icon: 'circle-filled', color: 'var(--color-green-600)' },
    { status: 'unlisted', icon: 'circle-half', color: 'var(--color-blue-600)' },
    { status: 'draft', icon: 'circle', color: 'var(--color-red-600)' },
  ]

  const groups = computed(() =>
    statuses.map((group) => {
      const pages = props.pages.filter((item) => item.page.status === group.status)
      const size = pages.reduce((sum, item) => sum + (item.page.size || 0), 0)

      return {
        ...group,
        count: pages.length,
        label: window.panel.$t(`page.status.${group.status}`),
        nice: niceSize(size),
        share: props.pages.length ? pages.length / props.pages.length : 0,
      }
    }),
  )

  onMounted(() => requestAnimationFrame(() => (ready.value = true)))
</script>

<template>
  <div class="k-x-ray-status">
    <template v-if="props.pages.length">
      <div class="k-x-ray-status-bar" aria-hidden="true">
        <span v-for="group in groups" :key="group.status" class="k-x-ray-status-segment" :style="{ width: ready ? `${group.share * 100}%` : '0%', background: group.color }" />
      </div>

      <ul class="k-x-ray-status-list">
        <li v-for="group in groups" :key="group.status" class="k-x-ray-status-item" :class="{ 'is-empty': group.count === 0 }">
          <k-icon :type="group.icon" :style="{ color: group.color }" />
          <span class="k-x-ray-status-label">{{ group.label }}</span>
          <span class="k-x-ray-status-count">{{ group.count }}</span>
          <span class="k-x-ray-status-size">{{ group.nice }}</span>
        </li>
      </ul>
    </template>

    <k-empty v-else icon="page">{{ $t('pages.empty') }}</k-empty>
  </div>
</template>

<style scoped>
  .k-x-ray-status {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-4);
    width: 100%;
  }
  .k-x-ray-status-bar {
    display: flex;
    gap: 2px;
    height: 0.875rem;
    border-radius: var(--rounded);
    background: light-dark(var(--color-gray-200), var(--color-gray-800));
    overflow: hidden;
  }
  .k-x-ray-status-segment {
    display: block;
    height: 100%;
  }
  .k-x-ray-status-list {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-2);
  }
  .k-x-ray-status-item {
    display: flex;
    align-items: center;
    gap: var(--spacing-2);
    font-size: var(--text-sm);
  }
  .k-x-ray-status-item.is-empty {
    opacity: 0.5;
  }
  .k-x-ray-status-label {
    flex-grow: 1;
  }
  .k-x-ray-status-count,
  .k-x-ray-status-size {
    font-variant-numeric: tabular-nums;
  }
  .k-x-ray-status-count {
    min-width: 2rem;
    text-align: end;
    font-weight: var(--font-semi);
  }
  .k-x-ray-status-size {
    min-width: 5rem;
    text-align: end;
    color: var(--color-text-dimmed);
  }

  @media (prefers-reduced-motion: no-preference) {
    .k-x-ray-status-segment {
      transition: width 0.6s cubic-bezier(0.22, 1, 0.36, 1);
    }
  }
</style>
