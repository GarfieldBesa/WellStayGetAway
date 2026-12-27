<template>
  <Teleport to="body">
    <div
      v-if="open && normalizedImages.length"
      class="carousel-backdrop"
      role="dialog"
      aria-modal="true"
      :aria-label="title ? `${title} photo gallery` : 'Photo gallery'"
      @click.self="close"
    >
      <div class="carousel-modal">
        <header class="carousel-header">
          <div class="carousel-title-group">
            <h3 v-if="title" class="carousel-title">{{ title }}</h3>
            <span class="carousel-counter">
              {{ activeIndex + 1 }} / {{ normalizedImages.length }}
            </span>
          </div>

          <div class="carousel-header-actions">
            <RouterLink
              v-if="detailRoute"
              :to="detailRoute"
              class="carousel-detail-link"
              @click="close"
            >
              View Listing &rarr;
            </RouterLink>
            <button
              type="button"
              class="carousel-close-btn"
              aria-label="Close gallery"
              @click="close"
            >
              &times;
            </button>
          </div>
        </header>

        <div class="carousel-stage">
          <button
            v-if="normalizedImages.length > 1"
            type="button"
            class="carousel-nav carousel-prev"
            aria-label="Previous photo"
            @click="prev"
          >
            &#8249;
          </button>

          <div class="carousel-frame">
            <img
              :key="currentImage.url"
              :src="currentImage.url"
              :alt="currentImage.caption || title || 'Property photo'"
              class="carousel-img"
            />
          </div>

          <button
            v-if="normalizedImages.length > 1"
            type="button"
            class="carousel-nav carousel-next"
            aria-label="Next photo"
            @click="next"
          >
            &#8250;
          </button>
        </div>

        <div v-if="normalizedImages.length > 1" class="carousel-thumbs" role="tablist" aria-label="Gallery thumbnails">
          <button
            v-for="(img, idx) in normalizedImages"
            :key="img.url + '-' + idx"
            type="button"
            class="carousel-thumb"
            :class="{ active: idx === activeIndex }"
            :aria-label="`View photo ${idx + 1}`"
            @click="goTo(idx)"
          >
            <img :src="img.url" :alt="img.caption || `Photo ${idx + 1}`" />
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  images: {
    type: Array,
    default: () => [],
  },
  startIndex: {
    type: Number,
    default: 0,
  },
  title: {
    type: String,
    default: '',
  },
  detailRoute: {
    type: [String, Object],
    default: null,
  },
})

const emit = defineEmits(['close'])

const activeIndex = ref(0)

const normalizedImages = computed(() =>
  (props.images || [])
    .map((item) => (typeof item === 'string' ? { url: item, caption: props.title } : item))
    .filter((item) => item && item.url)
)

const currentImage = computed(
  () => normalizedImages.value[activeIndex.value] || normalizedImages.value[0] || { url: '', caption: '' }
)

function goTo(index) {
  const total = normalizedImages.value.length
  if (total === 0) return
  activeIndex.value = ((index % total) + total) % total
}

function next() {
  goTo(activeIndex.value + 1)
}

function prev() {
  goTo(activeIndex.value - 1)
}

function close() {
  emit('close')
}

function handleKeydown(event) {
  if (!props.open) return
  if (event.key === 'Escape') {
    close()
  } else if (event.key === 'ArrowRight') {
    next()
  } else if (event.key === 'ArrowLeft') {
    prev()
  }
}

watch(
  () => [props.open, props.startIndex],
  ([isOpen, start]) => {
    if (isOpen) {
      goTo(Number(start) || 0)
      document.body.style.overflow = 'hidden'
      window.addEventListener('keydown', handleKeydown)
    } else {
      document.body.style.overflow = ''
      window.removeEventListener('keydown', handleKeydown)
    }
  },
  { immediate: true }
)

onBeforeUnmount(() => {
  document.body.style.overflow = ''
  window.removeEventListener('keydown', handleKeydown)
})
</script>
