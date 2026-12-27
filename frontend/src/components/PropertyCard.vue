<template>
  <RouterLink :to="{ name: 'property-detail', params: { slug: property.slug } }" class="property-card">
    <div class="property-media">
      <img :src="property.image_url" :alt="property.title" loading="lazy" />

      <span
        v-if="badgeText"
        class="card-badge"
        :class="isGoldBadge ? 'badge-gold' : 'badge-white'"
      >
        {{ badgeText }}
      </span>

      <button
        type="button"
        class="fav-btn"
        :class="{ saved: isFavorite }"
        :aria-label="isFavorite ? 'Remove from saved stays' : 'Save stay'"
        @click.prevent.stop="toggleFavorite"
      >
        <svg width="15" height="15" viewBox="0 0 20 20" :fill="isFavorite ? 'currentColor' : 'none'">
          <path
            d="M10 17.2C9.7 17.2 9.4 17.1 9.2 16.9C4.7 13.4 2.5 10.7 2.5 7.5C2.5 5 4.4 3.2 6.8 3.2C8.1 3.2 9.3 3.9 10 4.9C10.7 3.9 11.9 3.2 13.2 3.2C15.6 3.2 17.5 5 17.5 7.5C17.5 10.7 15.3 13.4 10.8 16.9C10.6 17.1 10.3 17.2 10 17.2Z"
            stroke="currentColor"
            stroke-width="1.6"
            stroke-linejoin="round"
          />
        </svg>
      </button>
    </div>

    <div class="property-body">
      <div class="card-top-row">
        <h3 class="property-title">{{ property.title }}</h3>
        <span v-if="property.rating" class="rating-inline">
          <span class="star">&#9733;</span>
          <span>{{ formattedRating }}</span>
        </span>
      </div>

      <p class="property-location">
        {{ property.city }}<template v-if="property.state">, {{ property.state }}</template>
        &middot; {{ property.max_guests }} guests &middot; {{ property.bedrooms }} {{ property.bedrooms === 1 ? 'bed' : 'beds' }}
      </p>

      <div class="card-bottom-row">
        <div class="property-price">
          <strong>{{ property.currency_symbol || '₱' }}{{ Math.round(property.nightly_rate || property.price).toLocaleString() }}</strong>
          <span> / night</span>
        </div>

        <span v-if="property.connected_channels?.length" class="sync-pill" :title="'Live calendar synced with ' + formattedChannels">
          <span class="sync-dot"></span>
          {{ formattedChannels }}
        </span>
      </div>
    </div>
  </RouterLink>
</template>

<script setup>
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'

const props = defineProps({
  property: {
    type: Object,
    required: true,
  },
})

const storageKey = 'well_stay_saved_stays'
const savedSet = new Set(JSON.parse(localStorage.getItem(storageKey) || '[]'))
const isFavorite = ref(savedSet.has(props.property.id))

function toggleFavorite() {
  const current = new Set(JSON.parse(localStorage.getItem(storageKey) || '[]'))
  if (current.has(props.property.id)) {
    current.delete(props.property.id)
    isFavorite.value = false
  } else {
    current.add(props.property.id)
    isFavorite.value = true
  }
  localStorage.setItem(storageKey, JSON.stringify([...current]))
}

const badgeText = computed(() => props.property.badge_label || props.property.category_label || '')
const isGoldBadge = computed(() =>
  ['Gold Managed', 'Signature Residence'].includes(badgeText.value)
)

const formattedRating = computed(() =>
  props.property.rating ? Number(props.property.rating).toFixed(2) : ''
)

const channelNames = {
  airbnb: 'Airbnb',
  agoda: 'Agoda',
  booking_com: 'Booking.com',
  expedia: 'Expedia',
  trip_com: 'Trip.com',
  vrbo: 'Vrbo',
  other: 'iCal',
}

const formattedChannels = computed(() =>
  (props.property.connected_channels || [])
    .map((ch) => channelNames[ch] || ch)
    .join(' · ')
)
</script>
