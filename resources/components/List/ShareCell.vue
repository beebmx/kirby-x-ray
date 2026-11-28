<script setup>
  import { computed } from 'vue'
  import { percent } from '../../utils/format'

  const props = defineProps({
    share: {
      type: Number,
      default: 0,
    },
    color: {
      type: String,
      default: null,
    },
  })

  const width = computed(() => `${Math.min(Math.max(props.share, 0), 1) * 100}%`)
</script>

<template>
  <div class="k-x-ray-share">
    <span class="k-x-ray-share-value">{{ percent(props.share) }}</span>
    <span class="k-x-ray-share-track" aria-hidden="true">
      <span class="k-x-ray-share-bar" :style="{ width, background: props.color }" />
    </span>
  </div>
</template>

<style scoped>
  .k-x-ray-share {
    display: flex;
    align-items: center;
    gap: var(--spacing-2);
  }
  .k-x-ray-share-value {
    min-width: 3.25rem;
    font-variant-numeric: tabular-nums;
  }
  .k-x-ray-share-track {
    flex-grow: 1;
    height: 0.375rem;
    min-width: 2rem;
    border-radius: var(--rounded);
    background: light-dark(var(--color-gray-200), var(--color-gray-800));
    overflow: hidden;
  }
  .k-x-ray-share-bar {
    display: block;
    height: 100%;
    border-radius: inherit;
  }

  @media (prefers-reduced-motion: no-preference) {
    .k-x-ray-share-bar {
      transition: width 0.4s ease-out;
    }
  }
</style>
