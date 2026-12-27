<template>
  <header class="navbar">
    <div class="container navbar-inner">
      <div class="nav-left">
        <RouterLink to="/" class="brand">
          <span class="brand-icon" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 20 20" fill="none">
              <path
                d="M4.5 16.5V9.2C4.5 6.16 6.96 3.7 10 3.7C13.04 3.7 15.5 6.16 15.5 9.2V16.5"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
              />
              <path d="M8 16.5V11.2C8 10.1 8.9 9.2 10 9.2C11.1 9.2 12 10.1 12 11.2V16.5" stroke="currentColor" stroke-width="1.6" />
              <line x1="3" y1="16.5" x2="17" y2="16.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
            </svg>
          </span>
          <span class="brand-name">Well Stay Get Aways</span>
        </RouterLink>

        <nav class="nav-links" aria-label="Primary">
          <RouterLink to="/" class="nav-item" :class="{ active: route.name === 'home' && !route.query.featured }">
            Stays
          </RouterLink>
          <RouterLink
            :to="{ path: '/', hash: '#spotlight' }"
            class="nav-item"
          >
            Spotlight
          </RouterLink>
          <RouterLink
            :to="{ path: '/', hash: '#portfolio' }"
            class="nav-item"
          >
            Managed Portfolio
          </RouterLink>
        </nav>
      </div>

      <form class="nav-search" @submit.prevent="submitSearch">
        <input
          v-model="searchTerm"
          type="text"
          class="nav-search-input"
          placeholder="Search destination, villa, or condo..."
          aria-label="Search stays"
        />
        <button type="submit" class="nav-search-btn" aria-label="Search">
          <svg width="15" height="15" viewBox="0 0 20 20" fill="none">
            <circle cx="9" cy="9" r="5.75" stroke="currentColor" stroke-width="2" />
            <path d="M13.5 13.5L17 17" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
          </svg>
        </button>
      </form>

      <div class="nav-actions">
        <a :href="adminUrl" target="_blank" rel="noopener noreferrer" class="btn-admin-pill">
          <svg width="14" height="14" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <rect x="4.5" y="9" width="11" height="8" rx="2" stroke="currentColor" stroke-width="1.6" />
            <path d="M7 9V6.5C7 4.84 8.34 3.5 10 3.5C11.66 3.5 13 4.84 13 6.5V9" stroke="currentColor" stroke-width="1.6" />
          </svg>
          <span>Admin Login</span>
        </a>
      </div>
    </div>
  </header>
</template>

<script setup>
import { ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { ADMIN_PORTAL_URL } from '../api/client'

const route = useRoute()
const router = useRouter()
const adminUrl = ADMIN_PORTAL_URL

const searchTerm = ref(route.query.search ? String(route.query.search) : '')

watch(
  () => route.query.search,
  (val) => {
    searchTerm.value = val ? String(val) : ''
  }
)

function submitSearch() {
  const query = { ...route.query }
  if (searchTerm.value.trim()) {
    query.search = searchTerm.value.trim()
  } else {
    delete query.search
  }
  delete query.page
  router.push({ path: '/', query })
}
</script>
