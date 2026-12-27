<template>
  <div class="container home-page">
    <!-- Category Filter Pill Strip -->
    <section class="category-bar">
      <div class="category-pills" role="tablist" aria-label="Property Categories">
        <button
          type="button"
          class="cat-pill"
          :class="{ active: filters.category === '' }"
          @click="selectCategory('')"
        >
          All Stays
        </button>

        <button
          v-for="cat in categoryItems"
          :key="cat.key"
          type="button"
          class="cat-pill"
          :class="{ active: filters.category === cat.key }"
          @click="selectCategory(cat.key)"
        >
          <span class="cat-icon" aria-hidden="true">{{ cat.icon }}</span>
          <span>{{ cat.label }}</span>
        </button>

        <button
          type="button"
          class="cat-pill cat-dates-btn"
          :class="{ active: showDateFilter || (filters.check_in && filters.check_out) }"
          @click="showDateFilter = !showDateFilter"
        >
          <span class="cat-icon" aria-hidden="true">&#128197;</span>
          <span>
            {{ filters.check_in && filters.check_out ? `${filters.check_in} → ${filters.check_out}` : 'Check Dates' }}
          </span>
        </button>
      </div>

      <div class="portfolio-count" v-if="!loading">
        {{ meta.total }} managed {{ meta.total === 1 ? 'property' : 'properties' }}
      </div>
    </section>

    <!-- Collapsible Live Availability Date Filter (Synced with Airbnb & Booking.com) -->
    <section v-if="showDateFilter" class="date-drawer">
      <div class="date-drawer-inner">
        <div class="date-drawer-copy">
          <strong>Check Live Availability</strong>
          <span>Filter out stays already booked on Airbnb, Agoda, Booking.com, or Direct calendars.</span>
        </div>
        <div class="date-drawer-controls">
          <input
            v-model="filters.check_in"
            type="date"
            :min="todayIso"
            class="input input-sm"
            aria-label="Check-in"
          />
          <span class="date-sep">&rarr;</span>
          <input
            v-model="filters.check_out"
            type="date"
            :min="filters.check_in || todayIso"
            class="input input-sm"
            aria-label="Check-out"
          />
          <button type="button" class="btn btn-dark btn-sm" @click="applyFilters">Apply</button>
          <button v-if="hasActiveFilters" type="button" class="btn btn-text btn-sm" @click="resetFilters">Reset</button>
        </div>
      </div>
    </section>

    <!-- Error State -->
    <div v-if="error" class="state-box state-error">
      <h3>Unable to load portfolio</h3>
      <p>{{ error }}</p>
      <p class="state-hint">
        Ensure the Laravel API server is running on <code>http://127.0.0.1:8000</code> (<code>php artisan serve</code>).
      </p>
      <button type="button" class="btn btn-dark" @click="loadProperties">Retry</button>
    </div>

    <!-- Loading Skeletons -->
    <template v-else-if="loading">
      <div class="spotlight-skeleton"></div>
      <div class="property-grid">
        <div v-for="n in 6" :key="n" class="skeleton-card">
          <div class="skeleton-img"></div>
          <div class="skeleton-body">
            <div class="skeleton-line w-60"></div>
            <div class="skeleton-line w-80"></div>
            <div class="skeleton-line w-40"></div>
          </div>
        </div>
      </div>
    </template>

    <!-- Empty State -->
    <div v-else-if="properties.length === 0" class="state-box">
      <template v-if="hasActiveFilters">
        <h3>No matching residences found</h3>
        <p>Try another category, broaden your search, or choose different stay dates.</p>
        <button type="button" class="btn btn-dark" @click="resetFilters">Show All Stays</button>
      </template>
      <template v-else>
        <h3>No stays published yet</h3>
        <p>Properties published from the WellStay GetAway Admin Portal will appear here automatically.</p>
      </template>
    </div>

    <template v-else>
      <!-- Featured Spotlight Card -->
      <section v-if="spotlightProperty" id="spotlight" class="spotlight-card">
        <div
          class="spotlight-media is-clickable"
          role="button"
          tabindex="0"
          :aria-label="`Open photo carousel for ${spotlightProperty.title}`"
          @click="openSpotlightModal"
          @keydown.enter.prevent="openSpotlightModal"
        >
          <img :src="spotlightProperty.image_url" :alt="spotlightProperty.title" />
          <span class="spotlight-badge">
            <span class="check-ring">&#10003;</span>
            {{ spotlightProperty.badge_label || 'Signature Residence' }}
          </span>
          <span v-if="spotlightImages.length > 1" class="spotlight-photo-pill">
            &#9783; {{ spotlightImages.length }} photos
          </span>
        </div>

        <div class="spotlight-content">
          <div>
            <div class="spotlight-meta-row">
              <span class="spotlight-location">
                {{ spotlightProperty.city }}<template v-if="spotlightProperty.state">, {{ spotlightProperty.state }}</template>
              </span>
              <span v-if="spotlightProperty.rating" class="rating-inline">
                <span class="star">&#9733;</span>
                <strong>{{ Number(spotlightProperty.rating).toFixed(2) }}</strong>
                <span v-if="spotlightProperty.reviews_count > 0" class="reviews-count">({{ spotlightProperty.reviews_count }})</span>
              </span>
            </div>

            <RouterLink :to="{ name: 'property-detail', params: { slug: spotlightProperty.slug } }">
              <h1 class="spotlight-title">{{ spotlightProperty.title }}</h1>
            </RouterLink>

            <p class="spotlight-desc">{{ spotlightExcerpt }}</p>

            <div class="spotlight-specs">
              {{ spotlightProperty.max_guests }} guests &middot; {{ spotlightProperty.bedrooms }} bedrooms &middot; {{ formattedSpotlightBaths }} baths
            </div>

            <div v-if="spotlightProperty.connected_channels?.length" class="spotlight-sync">
              <span class="sync-dot"></span>
              <span>Live calendar auto-synced across connected OTAs</span>
            </div>
          </div>

          <div class="spotlight-footer">
            <div class="spotlight-price">
              <strong>{{ spotlightProperty.currency_symbol || '₱' }}{{ Math.round(spotlightProperty.nightly_rate || spotlightProperty.price).toLocaleString() }}</strong>
              <span> / night</span>
            </div>
            <RouterLink
              :to="{ name: 'property-detail', params: { slug: spotlightProperty.slug } }"
              class="btn btn-dark btn-pill"
            >
              Reserve Stay
            </RouterLink>
          </div>
        </div>
      </section>

      <!-- Explore the Portfolio Grid -->
      <ImageCarouselModal
        v-if="spotlightProperty"
        :open="spotlightModalOpen"
        :images="spotlightImages"
        :start-index="0"
        :title="spotlightProperty.title"
        :detail-route="{ name: 'property-detail', params: { slug: spotlightProperty.slug } }"
        @close="spotlightModalOpen = false"
      />

      <section id="portfolio" class="portfolio-section">
        <div class="portfolio-header">
          <div>
            <h2 class="section-title">Explore the portfolio</h2>
            <p v-if="hasActiveFilters" class="active-filter-note">
              Filtered results
              <button type="button" class="link-reset" @click="resetFilters">Clear filters</button>
            </p>
          </div>
          <span class="section-sub">Verified host management across every stay</span>
        </div>

        <div class="property-grid">
          <PropertyCard v-for="property in gridProperties" :key="property.id" :property="property" />
        </div>

        <div v-if="meta.last_page > 1" class="pagination-bar">
          <button
            type="button"
            class="btn btn-outline btn-pill"
            :disabled="meta.current_page <= 1"
            @click="goToPage(meta.current_page - 1)"
          >
            &larr; Previous
          </button>
          <span class="pagination-info">Page {{ meta.current_page }} of {{ meta.last_page }}</span>
          <button
            type="button"
            class="btn btn-outline btn-pill"
            :disabled="meta.current_page >= meta.last_page"
            @click="goToPage(meta.current_page + 1)"
          >
            Next &rarr;
          </button>
        </div>
      </section>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import ImageCarouselModal from '../components/ImageCarouselModal.vue'
import PropertyCard from '../components/PropertyCard.vue'
import { fetchProperties } from '../api/client'

const route = useRoute()
const router = useRouter()

const properties = ref([])
const loading = ref(true)
const error = ref('')
const showDateFilter = ref(false)
const spotlightModalOpen = ref(false)
const todayIso = new Date().toISOString().slice(0, 10)

const meta = ref({
  current_page: 1,
  last_page: 1,
  per_page: 12,
  total: 0,
})

const categoryItems = [
  { key: 'villas', label: 'Villas', icon: '⌂' },
  { key: 'city-lofts', label: 'City Lofts', icon: '◫' },
  { key: 'alpine', label: 'Alpine', icon: '△' },
  { key: 'coastal', label: 'Coastal', icon: '≈' },
  { key: 'historic', label: 'Historic', icon: '🏛' },
]

const filters = reactive({
  search: '',
  category: '',
  check_in: '',
  check_out: '',
  page: 1,
})

const hasActiveFilters = computed(() =>
  Boolean(filters.search || filters.category || (filters.check_in && filters.check_out))
)

const spotlightProperty = computed(() => {
  if (hasActiveFilters.value || meta.value.current_page > 1 || properties.value.length === 0) {
    return null
  }
  return properties.value.find((p) => p.is_featured) || properties.value[0]
})

const spotlightImages = computed(() => {
  if (!spotlightProperty.value) return []
  if (Array.isArray(spotlightProperty.value.images) && spotlightProperty.value.images.length > 0) {
    return spotlightProperty.value.images
  }
  return spotlightProperty.value.image_url
    ? [{ url: spotlightProperty.value.image_url, caption: spotlightProperty.value.title }]
    : []
})

function openSpotlightModal() {
  spotlightModalOpen.value = true
}

const gridProperties = computed(() => {
  if (!spotlightProperty.value) return properties.value
  return properties.value.filter((p) => p.id !== spotlightProperty.value.id)
})

const spotlightExcerpt = computed(() => {
  const desc = spotlightProperty.value?.description || ''
  return desc.split('\n')[0]
})

const formattedSpotlightBaths = computed(() => {
  const val = Number(spotlightProperty.value?.bathrooms || 0)
  return Number.isInteger(val) ? String(val) : val.toFixed(1)
})

function syncFromRoute() {
  filters.search = route.query.search ? String(route.query.search) : ''
  filters.category = route.query.category ? String(route.query.category) : ''
  filters.check_in = route.query.check_in ? String(route.query.check_in) : ''
  filters.check_out = route.query.check_out ? String(route.query.check_out) : ''
  filters.page = route.query.page ? Number(route.query.page) : 1
  if (filters.check_in || filters.check_out) {
    showDateFilter.value = true
  }
}

function selectCategory(cat) {
  filters.category = cat
  applyFilters()
}

function applyFilters() {
  filters.page = 1
  const query = {}
  if (filters.search) query.search = filters.search
  if (filters.category) query.category = filters.category
  if (filters.check_in) query.check_in = filters.check_in
  if (filters.check_out) query.check_out = filters.check_out
  router.replace({ path: '/', query })
}

function resetFilters() {
  filters.search = ''
  filters.category = ''
  filters.check_in = ''
  filters.check_out = ''
  filters.page = 1
  showDateFilter.value = false
  router.replace({ path: '/' })
}

function goToPage(page) {
  filters.page = page
  router.replace({ path: '/', query: { ...route.query, page: String(page) } })
}

async function loadProperties() {
  loading.value = true
  error.value = ''

  try {
    const response = await fetchProperties({
      search: filters.search,
      category: filters.category,
      check_in: filters.check_in,
      check_out: filters.check_out,
      per_page: 12,
      page: filters.page,
    })

    properties.value = response.data || []
    if (response.meta) meta.value = response.meta
  } catch (err) {
    error.value = err.message || 'Could not reach the backend API.'
  } finally {
    loading.value = false
  }
}

watch(
  () => route.query,
  () => {
    syncFromRoute()
    loadProperties()
  }
)

onMounted(() => {
  syncFromRoute()
  loadProperties()
})
</script>
