<template>
  <div class="app-shell">
    <Navbar />
    <main class="app-main">
      <RouterView />
    </main>
    <footer class="site-footer">
      <div class="container footer-inner">
        <div class="footer-note">
          Well Stay Get Aways Property Management &middot; Curated Global Portfolio
        </div>
        <div class="footer-links">
          <RouterLink to="/">Guest Support</RouterLink>
          <a :href="adminUrl" target="_blank" rel="noopener noreferrer" class="footer-admin-link">
            Admin Portal
          </a>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { RouterLink, RouterView } from 'vue-router'
import Navbar from './components/Navbar.vue'
import { ADMIN_PORTAL_URL } from './api/client'

const adminUrl = ADMIN_PORTAL_URL
</script>
