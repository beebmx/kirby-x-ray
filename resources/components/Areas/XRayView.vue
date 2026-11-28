<script setup>
  import { computed, nextTick, reactive, ref, watch } from 'vue'
  import Pie from '../Charts/Pie.vue'
  import TypesBar from '../Charts/TypesBar.vue'
  import Overview from '../List/Overview.vue'
  import Resource from '../List/Resource.vue'
  import StatusSummary from '../List/StatusSummary.vue'
  import { useTween } from '../../composables/useTween'
  import { niceSize, prefersReducedMotion } from '../../utils/format'

  const props = defineProps({
    cache: Boolean,
    files: Array,
    page: Object,
    pages: Array,
    title: String,
    view: String,
    overview: {
      type: Number,
      default: 5,
    },
    resource: {
      type: Number,
      default: 10,
    },
  })

  const cleaning = ref(false)
  const resources = ref()
  const preview = reactive({
    highlight: null,
    hover: null,
    content: availableView(props.view),
    page: 1,
  })

  const resource = reactive({
    page: 1,
    content: 'all',
  })

  const cacheIcon = computed(() => (cleaning.value ? 'loader' : 'x-ray-brush'))
  const size = useTween(() => props.page.size)
  const pagesCount = useTween(() => props.page.pages.count)
  const pagesSize = useTween(() => props.page.pages.size)
  const filesCount = useTween(() => props.page.files.count)
  const filesSize = useTween(() => props.page.files.size)

  const stats = computed(() => {
    return [
      { value: niceSize(size.value), label: window.panel.$t('beebmx.x-ray.resource'), info: props.page.title, icon: 'dashboard' },
      { value: `${Math.round(pagesCount.value)} ${window.panel.$t('pages')}`, label: window.panel.$t('pages'), info: niceSize(pagesSize.value), icon: 'x-ray-pages' },
      { value: `${Math.round(filesCount.value)} ${window.panel.$t('files')}`, label: window.panel.$t('files'), info: niceSize(filesSize.value), icon: 'x-ray-files' },
    ]
  })

  watch(
    () => preview.content,
    () => {
      preview.page = 1
      preview.highlight = null
      preview.hover = null
    },
  )

  watch(
    () => props.page,
    () => {
      preview.content = availableView(props.view)
      preview.page = 1
      preview.highlight = null
      preview.hover = null
      resource.page = 1

      if (!['all', 'pages', 'files'].includes(resource.content) && !(props.page.types?.[resource.content] > 0)) {
        resource.content = 'all'
      }
    },
  )

  watch(
    () => resource.content,
    () => {
      resource.page = 1
    },
  )

  // the overview dropdown only lists the types with content,
  // so an empty `pages` or `files` type falls back to `page`
  function availableView(view) {
    if ((view === 'pages' && !props.page.pages.count) || (view === 'files' && !props.page.files.count)) {
      return 'page'
    }

    return view || 'page'
  }

  function paginate(page, type) {
    if (type === 'overview') {
      preview.page = page
      preview.highlight = null
    } else if (type === 'resource') {
      resource.page = page
    }
  }

  async function filterResources(type) {
    resource.content = type

    if (type !== 'all') {
      await nextTick()
      resources.value?.$el?.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth', block: 'start' })
    }
  }

  function highlightFor(target) {
    preview.highlight = target
  }

  function clearCache() {
    cleaning.value = true
    window.panel.api
      .post('x-ray/cache/clear', {
        id: props.page.id,
      })
      .then(({ success }) => {
        if (success) {
          window.panel.notification.success({
            message: window.panel.$t('beebmx.x-ray.cache.cleared'),
          })

          window.panel.view.refresh()
        } else {
          window.panel.notification.info({
            message: window.panel.$t('beebmx.x-ray.cache.empty'),
          })
        }
      })
      .catch((error) => {
        window.panel.notification.error(error)
      })
      .finally(() => {
        cleaning.value = false
      })
  }
</script>

<template>
  <k-panel-inside class="k-x-ray-area">
    <k-header>
      {{ props.page.title }}

      <template #buttons>
        <k-button-group>
          <k-button v-if="props.cache" :icon="cacheIcon" :disabled="cleaning" variant="filled" :title="props.page.title" @click="clearCache">{{
            $t('beebmx.x-ray.cache.clear')
          }}</k-button>
        </k-button-group>
      </template>
    </k-header>

    <div class="k-x-ray-area-stats">
      <k-stats :reports="stats" />
    </div>

    <div>
      <k-grid class="k-x-ray-area-grid" style="gap: var(--spacing-4)">
        <k-box class="k-x-ray-area-box k-x-ray-area-box-centered" align="center">
          <!-- prettier-ignore-->
          <Pie
            v-model="preview.content"
            :current="preview.page"
            :files="props.files"
            :limit="props.overview"
            :page="props.page"
            :pages="props.pages"
            :preview="preview"
            @hover="preview.hover = $event" />
        </k-box>

        <k-box class="k-x-ray-area-box k-x-ray-area-content" align="center">
          <Overview
            v-model="preview.content"
            :current="preview.page"
            :files="props.files"
            :hovered="preview.hover"
            :limit="props.overview"
            :page="props.page"
            :pages="props.pages"
            @paginate="paginate($event, 'overview')"
            @highlight="highlightFor"
            @hover="preview.hover = $event"
          />
        </k-box>
      </k-grid>
    </div>

    <k-grid class="k-x-ray-area-grid k-x-ray-area-details">
      <k-box class="k-x-ray-area-box k-x-ray-area-content">
        <k-section class="k-x-ray-area-box-section" :label="$t('beebmx.x-ray.types')">
          <TypesBar :page="props.page" :active="resource.content" @filter="filterResources" />
        </k-section>
      </k-box>

      <k-box class="k-x-ray-area-box">
        <k-section class="k-x-ray-area-box-section" :label="$t('beebmx.x-ray.status')">
          <StatusSummary :pages="props.pages" />
        </k-section>
      </k-box>
    </k-grid>

    <Resource
      ref="resources"
      v-model="resource.content"
      :current="resource.page"
      :files="props.files"
      :limit="props.resource"
      :page="props.page"
      :pages="props.pages"
      @paginate="paginate($event, 'resource')"
    />
  </k-panel-inside>
</template>

<style scoped>
  .k-x-ray-area-stats {
    display: grid;
    width: 100%;
    margin-bottom: var(--spacing-4);
  }
  .k-x-ray-area-grid {
    --columns: 1;
  }
  .k-x-ray-area-box {
    display: flex;
    background: light-dark(var(--color-gray-250), var(--color-gray-850));
    height: 100%;
    border-radius: var(--rounded-md);
    align-items: start;
  }
  .k-x-ray-area-box-centered {
    align-items: center;
  }
  .k-x-ray-area-details {
    gap: var(--spacing-4);
    margin-top: var(--spacing-4);
  }
  .k-x-ray-area-box-section {
    width: 100%;
    padding: var(--spacing-4);
  }

  @container (min-width: 30rem) {
    /**/
  }
  @media (min-width: 60rem) {
    .k-x-ray-area-grid {
      --columns: 3;
    }
    .k-x-ray-area-content {
      grid-column: span 2 / span 2;
    }
  }
</style>
