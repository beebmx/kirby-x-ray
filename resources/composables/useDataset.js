import { computed, ref } from 'vue'
import { locale } from '../utils/format'

// shared palette of the charts, tables and legends
export const color = {
  files: {
    base: '--color-blue-750',
    hover: '--color-gray-400',
  },
  pages: {
    base: '--color-green-700',
    hover: '--color-gray-400',
  },
  page: {
    base: '--color-green-400',
    hover: '--color-gray-400',
  },
  archive: {
    base: '--color-purple-600',
    hover: '--color-gray-400',
  },
  audio: {
    base: '--color-pink-600',
    hover: '--color-gray-400',
  },
  code: {
    base: '--color-red-600',
    hover: '--color-gray-400',
  },
  document: {
    base: '--color-blue-550',
    hover: '--color-gray-400',
  },
  image: {
    base: '--color-orange-600',
    hover: '--color-gray-400',
  },
  other: {
    base: '--color-gray-800',
    hover: '--color-gray-400',
  },
  video: {
    base: '--color-aqua-800',
    hover: '--color-gray-400',
  },
}

export function useDataset(props) {
  const filterBy = computed(() => props.modelValue)
  const search = ref(null)
  const sort = ref('desc')
  const sortBy = ref('size')

  const meta = computed(() => ({
    all: {
      id: props.page.id,
      title: props.page.title,
      label: props.page.label,
      icon: props.page.icon,
    },
    page: {
      id: props.page.id,
      title: props.page.title,
      label: props.page.label,
      icon: props.page.icon,
    },
    pages: {
      id: props.page.pages.id,
      title: props.page.pages.title,
      label: props.page.pages.label,
      icon: props.page.pages.icon,
    },
    files: {
      id: props.page.files.id,
      title: props.page.files.title,
      label: props.page.files.label,
      icon: props.page.files.icon,
    },
  }))

  const options = ref([
    {
      icon: 'dashboard',
      text: window.panel.$t('beebmx.x-ray.resources.all'),
      type: 'all',
    },
    {
      icon: meta.value['page'].icon,
      text: window.panel.$t('page'),
      type: 'page',
    },
    {
      icon: meta.value['pages'].icon,
      text: window.panel.$t('pages'),
      type: 'pages',
    },
    {
      icon: meta.value['files'].icon,
      text: window.panel.$t('files'),
      type: 'files',
    },
  ])

  const page = computed(() => [
    {
      color: getColor(color.pages.base, 1),
      hover: getColor(color.pages.hover, 0.5),
      id: 'pages',
      label: props.page.pages.title,
      nice: props.page.pages.nice,
      size: props.page.pages.size,
      uid: props.page.pages.uid,
      url: props.page.pages.url,
    },
    {
      color: getColor(color.files.base, 1),
      hover: getColor(color.files.hover, 0.5),
      id: 'files',
      label: props.page.files.title,
      nice: props.page.files.nice,
      size: props.page.files.size,
      uid: props.page.files.uid,
      url: props.page.files.url,
    },
  ])

  const pages = computed(() =>
    props.pages.map((item) => ({
      color: getColor(color.pages.base),
      hover: getColor(color.pages.hover, 0.5),
      id: item.page.id,
      label: item.page.title,
      nice: item.page.nice,
      panel: item.page.panel,
      size: item.page.size,
      status: item.page.status,
      type: item.page.type,
      uid: item.page.uid,
      url: item.page.url,
    })),
  )

  const files = computed(() =>
    props.files.map((file) => ({
      color: getColor(color[file.type].base),
      hover: getColor(color[file.type].hover, 0.5),
      id: file.id,
      label: file.title,
      nice: file.nice,
      panel: file.panel,
      size: file.size,
      type: file.type,
      uid: file.uid,
      url: file.url,
    })),
  )

  const all = computed(() => [...pages.value, ...files.value])

  const dataset = computed(() => {
    const data = {
      all: all.value,
      files: files.value,
      page: page.value,
      pages: pages.value,
    }

    return data[filterBy.value] ?? files.value.filter((file) => file.type === filterBy.value)
  })

  const total = computed(() => dataset.value.reduce((sum, item) => sum + (item.size || 0), 0))

  const parsed = computed(() => {
    const direction = sort.value === 'asc' ? 1 : -1
    const data = dataset.value.map((item) => ({ ...item, share: total.value > 0 ? (item.size || 0) / total.value : 0 })).sort((a, b) => direction * compare(a, b, sortBy.value))

    if (search.value) {
      const query = search.value.toLowerCase()
      return data.filter((item) =>
        String(item.label ?? '')
          .toLowerCase()
          .includes(query),
      )
    }

    return data
  })

  const chunks = computed(() => parsed.value.slice((props.current - 1) * props.limit, props.current * props.limit))
  const length = computed(() => parsed.value.length)

  // clicking the active column flips the direction,
  // a new column starts with the largest sizes or from A to Z
  function sortOn(column) {
    if (sortBy.value === column) {
      sort.value = sort.value === 'asc' ? 'desc' : 'asc'
    } else {
      sortBy.value = column
      sort.value = column === 'size' ? 'desc' : 'asc'
    }
  }

  return {
    chunks,
    dataset,
    length,
    options,
    search,
    sort,
    sortBy,
    sortOn,
    total,
  }
}

function compare(a, b, column) {
  const text = (value) => String(value ?? '')
  const collator = new Intl.Collator(locale(), { numeric: true, sensitivity: 'base' })

  if (column === 'label') {
    return collator.compare(text(a.label), text(b.label)) || a.size - b.size
  }

  if (column === 'type') {
    return collator.compare(typeLabel(a.type), typeLabel(b.type)) || a.size - b.size
  }

  return a.size - b.size
}

export const typeIcons = {
  archive: 'file-zip',
  audio: 'file-audio',
  code: 'file-code',
  document: 'file-document',
  image: 'file-image',
  other: 'file',
  video: 'file-video',
}

export function linkTo(item) {
  return item.type === 'page' ? `x-ray/${item.id}` : item.panel
}

export function typeLabel(type) {
  return window.panel.$t(`beebmx.x-ray.type.${type || 'page'}`)
}

export function getColor(color, opacity = 1) {
  const hsl = getComputedStyle(document.documentElement).getPropertyValue(color).trim()

  const { h, s, l } = parseToHsl(hsl)
  return `hsla(${h}, ${s}%, ${l}%, ${opacity})`
}

function parseToHsl(color) {
  const values = color.match(/\d+(\.\d+)?/g).map(Number)
  return { h: values[0], s: values[1], l: values[2] }
}
