<script setup>
  import { linkTo, typeIcons, typeLabel, useDataset } from '../../composables/useDataset'
  import { computed, ref, watch } from 'vue'
  import Icon from '../Icon/Item.vue'
  import ShareCell from './ShareCell.vue'

  const emit = defineEmits(['update:modelValue', 'paginate'])
  const props = defineProps({
    modelValue: {
      type: String,
      default: 'all',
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

  const showSearch = ref(false)
  const dropdown = ref()
  const { chunks, length, options, search, sort, sortBy, sortOn } = useDataset(props)

  // a new search starts at the first page of the results
  watch(search, () => emit('paginate', 1))
  watch([sort, sortBy], () => emit('paginate', 1))

  watch(
    () => props.page,
    () => {
      showSearch.value = false
      search.value = null
    },
  )

  const columns = computed(() => ({
    label: window.panel.$t('beebmx.x-ray.resource'),
    size: window.panel.$t('size'),
    type: window.panel.$t('type'),
  }))
  const buttons = computed(() => [
    {
      icon: 'filter',
      text: props.modelValue !== 'all' && activeFilter.value ? activeFilter.value.text : window.panel.$t('beebmx.x-ray.filter'),
      click: () => dropdown.value.toggle(),
    },
    { icon: showSearch.value ? 'cancel-small' : 'search', text: window.panel.$t('search'), click: () => onSearchToggle() },
  ])

  const typeOptions = computed(() =>
    Object.entries(props.page.types ?? {})
      .filter(([, size]) => size > 0)
      .map(([type]) => ({ icon: typeIcons[type] ?? 'file', text: typeLabel(type), type })),
  )

  const activeFilter = computed(() => [...options.value, ...typeOptions.value].find((option) => option.type === props.modelValue))

  const filter = computed(() => {
    const groups = options.value.filter((option) => option.type !== 'page')
    const items = typeOptions.value.length ? [...groups, '-', ...typeOptions.value] : groups

    return items.map((option) =>
      option === '-'
        ? option
        : {
            ...option,
            current: option.type === props.modelValue,
            click: () => emit('update:modelValue', option.type),
          },
    )
  })

  const emptyText = computed(() => {
    if (search.value) {
      return window.panel.$t('search.results.none')
    }

    return { pages: window.panel.$t('pages.empty'), files: window.panel.$t('files.empty') }[props.modelValue] ?? window.panel.$t('beebmx.x-ray.empty')
  })

  function onSearchToggle() {
    showSearch.value = !showSearch.value
    search.value = null
  }

  function paginate(pagination) {
    emit('paginate', pagination.page)
  }

  function ariaSort(column) {
    if (sortBy.value !== column) {
      return 'none'
    }

    return sort.value === 'asc' ? 'ascending' : 'descending'
  }

  function sortIcon(column) {
    if (sortBy.value !== column) {
      return 'sort'
    }

    return sort.value === 'asc' ? 'angle-up' : 'angle-down'
  }

  function optionsBy(item) {
    return [
      {
        text: window.panel.$t('beebmx.x-ray.inspect'),
        icon: 'x-ray-icon',
        link: `x-ray/${item.id}`,
        disabled: item.type !== 'page',
      },

      {
        text: window.panel.$t('beebmx.x-ray.area.view'),
        icon: 'x-ray-eye',
        link: item.panel,
      },
    ]
  }
</script>

<template>
  <div class="k-x-ray-area-resource">
    <k-section class="k-x-ray-area-resource-header" :label="$t('beebmx.x-ray.resources')" :buttons="buttons">
      <k-dropdown ref="dropdown" :options="filter" />
      <k-input v-if="showSearch" :autofocus="true" icon="search" :placeholder="$t('search')" type="search" @input="search = $event" @keydown.esc="onSearchToggle" />

      <div class="k-table">
        <table>
          <thead>
            <tr>
              <th data-mobile="true" class="k-x-ray-area-resource-cell-dot"></th>
              <th
                v-for="(label, column) in columns"
                :key="column"
                :data-mobile="column === 'type' ? null : 'true'"
                :aria-sort="ariaSort(column)"
                :class="{ 'is-sorted': sortBy === column }"
              >
                <button type="button" class="k-x-ray-sort" :title="$t('beebmx.x-ray.sort', { column: label })" @click="sortOn(column)">
                  {{ label }}
                  <k-icon :type="sortIcon(column)" />
                </button>
              </th>
              <th class="k-x-ray-area-resource-cell-share">{{ $t('beebmx.x-ray.share') }}</th>
              <th data-mobile="true" class="k-table-options-column"></th>
            </tr>
          </thead>
          <TransitionGroup tag="tbody" name="k-x-ray-row">
            <tr v-for="(item, index) in chunks" :key="item.id" class="k-x-ray-row" :style="{ '--index': index }">
              <td data-mobile="true"><Icon :item="item" :status="item?.status" /></td>
              <td class="k-x-ray-area-table-title" data-mobile="true">
                <k-link :to="linkTo(item)" class="k-x-ray-link">{{ item.label }}</k-link>
              </td>
              <td data-mobile="true">{{ item.nice }}</td>
              <td>{{ $t(`beebmx.x-ray.type.${item.type || 'page'}`) }}</td>
              <td><ShareCell :share="item.share" :color="item.color" /></td>
              <td data-mobile="true" class="k-table-options-column">
                <k-options-dropdown :options="optionsBy(item)" />
              </td>
            </tr>
            <tr v-if="!chunks.length" key="empty" class="k-x-ray-row-empty">
              <td colspan="6" data-mobile="true">{{ emptyText }}</td>
            </tr>
          </TransitionGroup>
        </table>
        <k-pagination class="k-table-pagination" :details="true" :limit="limit" :page="current" :total="length" @paginate="paginate" />
      </div>
    </k-section>
  </div>
</template>

<style scoped>
  .k-x-ray-area-resource {
    margin-top: var(--spacing-8);
  }
  .k-x-ray-area-resource .k-table {
    margin-top: var(--spacing-4);
  }
  .k-x-ray-area-resource-cell-dot {
    width: var(--spacing-12) !important;
  }
  .k-x-ray-area-resource-cell-share {
    width: 11rem !important;
  }
  .k-x-ray-sort {
    display: inline-flex;
    align-items: center;
    gap: var(--spacing-1);
    font: inherit;
    color: inherit;
    cursor: pointer;
  }
  .k-x-ray-sort .k-icon {
    --icon-size: 14px;
    opacity: 0.4;
  }
  .is-sorted .k-x-ray-sort .k-icon {
    opacity: 1;
  }
  .k-x-ray-sort:focus-visible {
    outline: var(--outline);
    border-radius: var(--rounded-sm);
  }
  .k-x-ray-area-table-title {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
</style>
