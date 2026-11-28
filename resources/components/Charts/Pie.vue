<script setup>
  import { computed, nextTick, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue'
  import { Chart, ArcElement, PieController, Tooltip } from 'chart.js'
  import { typeLabel, useDataset } from '../../composables/useDataset'
  import { percent, prefersReducedMotion } from '../../utils/format'

  Chart.register([ArcElement, PieController, Tooltip])

  const emit = defineEmits(['update:modelValue', 'hover'])
  const props = defineProps({
    modelValue: {
      type: String,
      default: 'page',
    },
    preview: {
      type: Object,
      default: () => ({
        highlight: null,
        hover: null,
        target: 'page',
      }),
    },
    page: {
      type: Object,
      required: true,
    },
    pages: {
      type: Array,
      required: true,
      default: () => [],
    },
    files: {
      type: Array,
      required: true,
      default: () => [],
    },
    current: {
      type: Number,
      default: 0,
    },
    limit: {
      type: Number,
      default: 5,
    },
  })

  const { chunks } = useDataset(props)
  const canvas = ref()
  const chart = shallowRef()
  let hovered = null
  let inside = false

  const active = computed(() => props.preview.hover ?? props.preview.highlight)
  const labels = computed(() => chunks.value.map((item) => item.label))
  const data = computed(() => chunks.value.map((item) => item.size))
  const isEmpty = computed(() => !data.value.some((size) => size > 0))
  const background = computed(() => chunks.value.map((item) => (active.value && active.value !== item.id ? item.hover : item.color)))

  onMounted(() => draw())
  onBeforeUnmount(() => {
    chart.value?.destroy()
    chart.value = null
  })

  watch([labels, data, background], () => update())

  watch(
    () => window.panel.theme?.current,
    async () => {
      await nextTick()
      requestAnimationFrame(() => {
        if (chart.value) {
          chart.value.data.datasets[0].borderColor = surface()
          chart.value.update('none')
        }
      })
    },
  )

  function draw() {
    chart.value = new Chart(canvas.value, {
      type: 'pie',
      options: {
        responsive: true,
        animation: prefersReducedMotion() ? false : { animateRotate: true, duration: 700, easing: 'easeOutQuart' },
        layout: {
          padding: 15,
        },
        interaction: {
          mode: 'point',
        },
        onHover: (event, elements) => onHover(event, elements),
        onClick: (event, elements) => onClick(elements),
        plugins: {
          tooltip: {
            callbacks: {
              label: (context) => {
                const item = chunks.value[context.dataIndex]
                return item ? ` ${item.nice} · ${percent(item.share)}` : ''
              },
              footer: (context) => {
                const type = chunks.value[context[0]?.dataIndex]?.type
                return type ? typeLabel(type) : null
              },
            },
          },
        },
      },
      data: {
        labels: labels.value,
        datasets: [
          {
            label: 'Dataset',
            data: data.value,
            backgroundColor: background.value,
            borderColor: surface(),
            borderWidth: 2,
            hoverBorderWidth: 2,
            hoverOffset: 6,
          },
        ],
      },
    })
  }

  function update() {
    if (!chart.value) {
      return
    }

    chart.value.data.labels = labels.value
    chart.value.data.datasets[0].data = data.value
    chart.value.data.datasets[0].backgroundColor = background.value
    chart.value.update()
  }

  function onHover(event, elements) {
    // Chart.js handles events a frame late and replays the last one after every update,
    // so the hover is only trusted while the pointer is over the canvas
    const item = inside && elements.length ? chunks.value[elements[0].index] : null
    const id = item?.id ?? null

    event.native.target.style.cursor = item && isClickable(item) ? 'pointer' : 'default'

    if (id !== hovered) {
      hovered = id
      emit('hover', id)
    }
  }

  function onMove() {
    inside = true
  }

  function onLeave() {
    inside = false
    canvas.value.style.cursor = 'default'

    if (hovered !== null) {
      hovered = null
      emit('hover', null)
    }
  }

  function onClick(elements) {
    const item = elements.length ? chunks.value[elements[0].index] : null

    if (!item || !isClickable(item)) {
      return
    }

    if (props.modelValue === 'page') {
      hovered = null
      emit('hover', null)
      emit('update:modelValue', item.id)
    } else {
      onLeave()
      window.panel.view.open(`x-ray/${item.id}`)
    }
  }

  function isClickable(item) {
    if (props.modelValue === 'page') {
      return (props.page[item.id]?.count ?? 0) > 0
    }

    return item.type === 'page'
  }

  function surface() {
    const box = canvas.value?.closest('.k-x-ray-area-box') ?? canvas.value?.parentElement
    return box ? getComputedStyle(box).backgroundColor : '#fff'
  }
</script>

<template>
  <div class="k-x-ray-chart">
    <canvas ref="canvas" :class="{ 'is-hidden': isEmpty }" @mousemove="onMove" @mouseleave="onLeave"></canvas>
    <k-empty v-if="isEmpty" icon="x-ray-pie-chart" class="k-x-ray-chart-empty">{{ $t('beebmx.x-ray.empty') }}</k-empty>
  </div>
</template>

<style scoped>
  .k-x-ray-chart {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 300px;
    max-height: 300px;
    width: 100%;
  }
  .k-x-ray-chart .is-hidden {
    visibility: hidden;
  }
  .k-x-ray-chart-empty {
    position: absolute;
    inset: 15px;
    width: auto;
    height: auto;
    display: flex;
    align-items: center;
    justify-content: center;
  }
</style>
