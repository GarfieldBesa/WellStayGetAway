<template>
  <div class="container detail-page">
    <div class="breadcrumb">
      <RouterLink to="/">&larr; Back to all listings</RouterLink>
    </div>

    <div v-if="loading" class="state-box">
      <p>Loading property details...</p>
    </div>

    <div v-else-if="error" class="state-box state-error">
      <h3>Property not available</h3>
      <p>{{ error }}</p>
      <RouterLink to="/" class="btn btn-primary">Browse Listings</RouterLink>
    </div>

    <template v-else-if="property">
      <div class="detail-layout">
        <!-- Main Showcase -->
        <article class="detail-main">
          <!-- Multi-Image Editorial Gallery (Clicking any image opens Carousel Modal) -->
          <div
            class="detail-gallery"
            :class="`gallery-count-${Math.min(galleryImages.length, 5)}`"
          >
            <div
              v-for="(img, idx) in visibleGalleryImages"
              :key="img.url + '-' + idx"
              class="gallery-tile"
              :class="{ 'gallery-tile-main': idx === 0 }"
              role="button"
              tabindex="0"
              :aria-label="`View photo ${idx + 1} of ${galleryImages.length}`"
              @click="openCarousel(idx)"
              @keydown.enter.prevent="openCarousel(idx)"
            >
              <img :src="img.url" :alt="img.caption || property.title" />

              <div v-if="idx === 0" class="media-badges">
                <span class="pill" :class="property.listing_type === 'rent' ? 'pill-rent' : 'pill-sale'">
                  {{ property.listing_type_label }}
                </span>
                <span v-if="property.is_featured" class="pill pill-featured">Featured</span>
              </div>

              <div
                v-if="idx === visibleGalleryImages.length - 1 && galleryImages.length > visibleGalleryImages.length"
                class="gallery-more-overlay"
              >
                +{{ galleryImages.length - visibleGalleryImages.length }} more
              </div>
            </div>

            <button
              v-if="galleryImages.length > 1"
              type="button"
              class="gallery-show-all-btn"
              @click="openCarousel(0)"
            >
              &#9783; Show all {{ galleryImages.length }} photos
            </button>
          </div>

          <ImageCarouselModal
            :open="carouselOpen"
            :images="galleryImages"
            :start-index="carouselStartIndex"
            :title="property.title"
            @close="carouselOpen = false"
          />

          <div class="detail-header">
            <div>
              <div class="detail-type">
                {{ property.city }}<template v-if="property.state">, {{ property.state }}</template>
                <template v-if="property.rating">
                  &middot; &#9733; {{ Number(property.rating).toFixed(2) }}<template v-if="property.reviews_count > 0"> ({{ property.reviews_count }})</template>
                </template>
              </div>
              <h1 class="detail-title">{{ property.title }}</h1>
              <p class="detail-address">{{ property.full_address }}</p>
            </div>
            <div class="detail-price-box">
              <div class="detail-price">
                {{ currencySymbol }}{{ Math.round(availability.nightly_rate || property.nightly_rate || property.price).toLocaleString() }}<span> / night</span>
              </div>
              <div class="detail-price-sub">
                {{ property.max_guests }} guests &middot; {{ property.bedrooms }} beds &middot; {{ formattedBathrooms }} baths
              </div>
            </div>
          </div>

          <div class="specs-strip">
            <div class="spec-item">
              <div class="spec-label">Bedrooms</div>
              <div class="spec-val">{{ property.bedrooms }}</div>
            </div>
            <div class="spec-item">
              <div class="spec-label">Bathrooms</div>
              <div class="spec-val">{{ formattedBathrooms }}</div>
            </div>
            <div class="spec-item">
              <div class="spec-label">Interior Area</div>
              <div class="spec-val">
                <template v-if="property.area_sqm">{{ property.area_sqm.toLocaleString() }} sqm</template>
                <template v-else-if="property.area_sqft">{{ property.area_sqft.toLocaleString() }} sq ft</template>
                <template v-else>&mdash;</template>
              </div>
            </div>
            <div class="spec-item">
              <div class="spec-label">Min Stay</div>
              <div class="spec-val">{{ property.min_nights || 1 }} {{ (property.min_nights || 1) === 1 ? 'night' : 'nights' }}</div>
            </div>
          </div>

          <!-- Interactive Multi-Channel Synced Availability Calendar -->
          <AvailabilityCalendar
            :blocked-dates="availability.blocked_dates"
            :connected-channels="availability.connected_channels"
            v-model:check-in="form.check_in"
            v-model:check-out="form.check_out"
          />

          <section class="detail-section">
            <h2>About this property</h2>
            <p class="detail-description">{{ property.description }}</p>
          </section>

          <section class="detail-section">
            <h2>Stay Details &amp; Policies</h2>
            <div class="policy-grid">
              <div class="policy-item">
                <span class="policy-label">Check-in Time</span>
                <strong>{{ formatTime(property.check_in_time || '14:00') }}</strong>
              </div>
              <div class="policy-item">
                <span class="policy-label">Check-out Time</span>
                <strong>{{ formatTime(property.check_out_time || '12:00') }}</strong>
              </div>
              <div v-if="property.cleaning_fee" class="policy-item">
                <span class="policy-label">Cleaning Fee</span>
                <strong>{{ currencySymbol }}{{ Math.round(property.cleaning_fee).toLocaleString() }}</strong>
              </div>
              <div v-if="property.security_deposit" class="policy-item">
                <span class="policy-label">Security Deposit</span>
                <strong>{{ currencySymbol }}{{ Math.round(property.security_deposit).toLocaleString() }}</strong>
              </div>
              <div v-if="property.host_contact_phone" class="policy-item">
                <span class="policy-label">Host / Property Contact</span>
                <strong>{{ property.host_contact_phone }}</strong>
              </div>
              <div class="policy-item">
                <span class="policy-label">Monthly / Asking Rate</span>
                <strong>{{ property.formatted_price }}{{ property.price_suffix }}</strong>
              </div>
            </div>
          </section>

          <section v-if="property.landmarks" class="detail-section">
            <h2>Nearby Landmarks &amp; Access</h2>
            <p class="detail-description">{{ property.landmarks }}</p>
          </section>

          <section v-if="property.house_rules" class="detail-section">
            <h2>House Rules &amp; Guest Instructions</h2>
            <p class="detail-description">{{ property.house_rules }}</p>
          </section>

          <section v-if="property.amenities?.length" class="detail-section">
            <h2>Amenities &amp; Features</h2>
            <div class="amenities-list">
              <span v-for="amenity in property.amenities" :key="amenity" class="amenity-badge">
                &#10003; {{ amenity }}
              </span>
            </div>
          </section>
        </article>

        <!-- Sticky Booking & Inquiry Card -->
        <aside class="detail-sidebar">
          <div class="inquiry-card">
            <h2>Send Inquiries</h2>
            <p class="inquiry-sub">
              <template v-if="hasSelectedStay">
                Your selected dates are currently open across all synced channels. Send your inquiry directly to Mary Ann Mendoza.
              </template>
              <template v-else>
                Pick open dates on the calendar or send an inquiry directly to Mary Ann Mendoza for <strong>{{ property.title }}</strong>.
              </template>
            </p>

            <!-- Selected Stay Summary Box -->
            <div v-if="form.check_in || form.check_out" class="stay-summary">
              <div class="stay-dates">
                <div>
                  <span class="stay-label">Check-in</span>
                  <strong>{{ form.check_in || 'Select' }}</strong>
                </div>
                <span class="stay-arrow">&rarr;</span>
                <div>
                  <span class="stay-label">Check-out</span>
                  <strong>{{ form.check_out || 'Select' }}</strong>
                </div>
              </div>
              <div v-if="selectedNights > 0 && availability.nightly_rate" class="stay-breakdown">
                <div class="stay-total">
                  <span>{{ currencySymbol }}{{ Math.round(availability.nightly_rate).toLocaleString() }} &times; {{ selectedNights }} night{{ selectedNights === 1 ? '' : 's' }}</span>
                  <strong>{{ currencySymbol }}{{ staySubtotal.toLocaleString() }}</strong>
                </div>
                <div v-if="cleaningFee > 0" class="stay-fee-row">
                  <span>Cleaning fee</span>
                  <span>{{ currencySymbol }}{{ cleaningFee.toLocaleString() }}</span>
                </div>
                <div v-if="cleaningFee > 0" class="stay-total stay-grand">
                  <span>Estimated Total</span>
                  <strong>{{ currencySymbol }}{{ (staySubtotal + cleaningFee).toLocaleString() }}</strong>
                </div>
              </div>
            </div>

            <form class="inquiry-form" @submit.prevent="handleInquirySubmit">
              <div v-if="inquiryError" class="alert-error">{{ inquiryError }}</div>
              <div v-if="fieldErrors.check_in" class="alert-error">{{ fieldErrors.check_in[0] }}</div>

              <div class="field">
                <label for="inq-name">Full Name *</label>
                <input
                  id="inq-name"
                  v-model="form.name"
                  type="text"
                  class="input"
                  placeholder="Full name"
                  required
                />
                <span v-if="fieldErrors.name" class="field-error">{{ fieldErrors.name[0] }}</span>
              </div>

              <div class="field">
                <label for="inq-email">Email Address *</label>
                <input
                  id="inq-email"
                  v-model="form.email"
                  type="email"
                  class="input"
                  placeholder="Email address"
                  required
                />
                <span v-if="fieldErrors.email" class="field-error">{{ fieldErrors.email[0] }}</span>
              </div>

              <div class="form-row-2">
                <div class="field">
                  <label for="inq-phone">Phone</label>
                  <input
                    id="inq-phone"
                    v-model="form.phone"
                    type="tel"
                    class="input"
                    placeholder="+63 9XX XXX XXXX"
                  />
                </div>
                <div class="field">
                  <label for="inq-guests">Guests</label>
                  <input
                    id="inq-guests"
                    v-model.number="form.guests"
                    type="number"
                    min="1"
                    max="20"
                    class="input"
                  />
                </div>
              </div>

              <label v-if="hasSelectedStay" class="reserve-toggle">
                <input v-model="form.reserve_dates" type="checkbox" />
                <span>Instantly book &amp; block these dates across synced channels</span>
              </label>

              <div class="field">
                <label for="inq-message">Message *</label>
                <textarea
                  id="inq-message"
                  v-model="form.message"
                  class="input"
                  rows="3"
                  placeholder="Share your preferred check-in time, questions, or special requests..."
                  required
                ></textarea>
                <span v-if="fieldErrors.message" class="field-error">{{ fieldErrors.message[0] }}</span>
              </div>

              <button type="submit" class="btn btn-primary btn-block" :disabled="submitting">
                {{
                  submitting
                    ? 'Sending...'
                    : hasSelectedStay && form.reserve_dates
                      ? 'Confirm & Send Inquiry'
                      : 'Send Inquiries'
                }}
              </button>
            </form>
          </div>
        </aside>
      </div>

      <!-- Inquiry Confirmation Modal -->
      <Teleport to="body">
        <div
          v-if="confirmationModalOpen"
          class="confirm-modal-backdrop"
          role="dialog"
          aria-modal="true"
          aria-labelledby="inquiry-confirm-title"
          @click.self="closeConfirmationModal"
        >
          <div class="confirm-modal-card">
            <button
              type="button"
              class="confirm-modal-close"
              aria-label="Close confirmation"
              @click="closeConfirmationModal"
            >
              &times;
            </button>
            <div class="confirm-modal-icon" aria-hidden="true">&#10003;</div>
            <h3 id="inquiry-confirm-title" class="confirm-modal-title">Inquiry Sent</h3>
            <p class="confirm-modal-message">
              {{ inquirySuccess }}
            </p>
            <div class="confirm-modal-meta">
              <div><strong>Listing:</strong> {{ property.title }}</div>
              <div><strong>Sent to:</strong> Mary Ann Mendoza ({{ inquiryRecipientEmail }})</div>
              <div v-if="lastSubmittedDates">
                <strong>Selected Dates:</strong> {{ lastSubmittedDates }}
              </div>
            </div>
            <button type="button" class="btn btn-primary btn-block" @click="closeConfirmationModal">
              Done
            </button>
          </div>
        </div>
      </Teleport>

      <!-- Related Properties -->
      <section v-if="related.length" class="related-section">
        <div class="section-head">
          <h2>Similar Properties</h2>
          <RouterLink to="/" class="btn btn-text">View all listings &rarr;</RouterLink>
        </div>
        <div class="property-grid">
          <PropertyCard v-for="item in related" :key="item.id" :property="item" />
        </div>
      </section>
    </template>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import AvailabilityCalendar from '../components/AvailabilityCalendar.vue'
import ImageCarouselModal from '../components/ImageCarouselModal.vue'
import PropertyCard from '../components/PropertyCard.vue'
import { fetchPropertyAvailability, fetchPropertyBySlug, submitInquiry } from '../api/client'

const props = defineProps({
  slug: {
    type: String,
    required: true,
  },
})

const property = ref(null)
const related = ref([])
const availability = ref({
  nightly_rate: 0,
  connected_channels: [],
  blocked_ranges: [],
  blocked_dates: [],
  last_synced_at: null,
})
const loading = ref(true)
const error = ref('')
const carouselOpen = ref(false)
const carouselStartIndex = ref(0)

const galleryImages = computed(() => {
  if (!property.value) return []
  if (Array.isArray(property.value.images) && property.value.images.length > 0) {
    return property.value.images
  }
  return property.value.image_url
    ? [{ url: property.value.image_url, caption: property.value.title }]
    : []
})

const visibleGalleryImages = computed(() => galleryImages.value.slice(0, 5))

function openCarousel(index = 0) {
  carouselStartIndex.value = index
  carouselOpen.value = true
}

const submitting = ref(false)
const inquirySuccess = ref('')
const inquiryError = ref('')
const fieldErrors = ref({})
const confirmationModalOpen = ref(false)
const inquiryRecipientEmail = ref('maryann.mendoza@wellstaygetaway.com')
const lastSubmittedDates = ref('')

const form = reactive({
  name: '',
  email: '',
  phone: '',
  guests: 2,
  check_in: '',
  check_out: '',
  reserve_dates: true,
  message: '',
})

const formattedBathrooms = computed(() => {
  const val = Number(property.value?.bathrooms || 0)
  return Number.isInteger(val) ? String(val) : val.toFixed(1)
})

const currencySymbol = computed(() => property.value?.currency_symbol || availability.value?.currency_symbol || '₱')

const cleaningFee = computed(() => Math.round(Number(property.value?.cleaning_fee || availability.value?.cleaning_fee || 0)))

const staySubtotal = computed(() => Math.round(Number(availability.value?.nightly_rate || property.value?.nightly_rate || 0)) * selectedNights.value)

function formatTime(time24) {
  if (!time24 || !time24.includes(':')) return time24 || ''
  const [hStr, mStr] = time24.split(':')
  const h = Number(hStr)
  const suffix = h >= 12 ? 'PM' : 'AM'
  const h12 = h % 12 === 0 ? 12 : h % 12
  return `${h12}:${mStr} ${suffix}`
}

const hasSelectedStay = computed(() => Boolean(form.check_in && form.check_out))

const selectedNights = computed(() => {
  if (!form.check_in || !form.check_out) return 0
  const start = new Date(form.check_in + 'T00:00:00')
  const end = new Date(form.check_out + 'T00:00:00')
  return Math.max(0, Math.round((end - start) / 86400000))
})

async function loadAvailability() {
  try {
    const avail = await fetchPropertyAvailability(props.slug)
    availability.value = avail
  } catch {
    availability.value = {
      nightly_rate: property.value?.nightly_rate || 0,
      connected_channels: [],
      blocked_ranges: [],
      blocked_dates: [],
      last_synced_at: null,
    }
  }
}

async function loadProperty() {
  loading.value = true
  error.value = ''
  inquirySuccess.value = ''
  inquiryError.value = ''
  fieldErrors.value = {}
  form.check_in = ''
  form.check_out = ''

  try {
    const response = await fetchPropertyBySlug(props.slug)
    property.value = response.data
    related.value = response.related || []
    await loadAvailability()
  } catch (err) {
    error.value = err.message || 'Listing could not be found.'
  } finally {
    loading.value = false
  }
}

async function handleInquirySubmit() {
  if (!property.value) return

  submitting.value = true
  inquiryError.value = ''
  fieldErrors.value = {}

  try {
    const submittedRange = form.check_in && form.check_out ? `${form.check_in} → ${form.check_out}` : ''
    const response = await submitInquiry({
      property_id: property.value.id,
      name: form.name,
      email: form.email,
      phone: form.phone || null,
      guests: form.guests || null,
      check_in: form.check_in || null,
      check_out: form.check_out || null,
      reserve_dates: Boolean(hasSelectedStay.value && form.reserve_dates),
      message: form.message,
    })
    inquirySuccess.value =
      response.message ||
      'Your inquiry has already been sent to Mary Ann Mendoza and she will get in touch shortly. Thank you.'
    inquiryRecipientEmail.value = response.recipient?.email || 'maryann.mendoza@wellstaygetaway.com'
    lastSubmittedDates.value = submittedRange
    confirmationModalOpen.value = true

    form.name = ''
    form.email = ''
    form.phone = ''
    form.check_in = ''
    form.check_out = ''
    form.message = ''

    // Refresh availability calendar immediately so newly booked dates show as blocked!
    await loadAvailability()
  } catch (err) {
    inquiryError.value = err.message || 'Could not submit inquiry. Please check the form.'
    fieldErrors.value = err.errors || {}
  } finally {
    submitting.value = false
  }
}

function closeConfirmationModal() {
  confirmationModalOpen.value = false
}

function handleModalKeydown(event) {
  if (event.key === 'Escape' && confirmationModalOpen.value) {
    closeConfirmationModal()
  }
}

watch(() => props.slug, loadProperty)
onMounted(() => {
  window.addEventListener('keydown', handleModalKeydown)
  loadProperty()
})
onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleModalKeydown)
})
</script>
