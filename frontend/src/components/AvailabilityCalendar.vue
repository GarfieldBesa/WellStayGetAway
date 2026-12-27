<template>
  <section class="detail-section availability-section">
    <div class="avail-header">
      <div>
        <h2>Live Availability Calendar</h2>
        <p class="avail-sub">
          Automatically synced — dates booked on external platforms are blocked in real time.
        </p>
      </div>

      <div v-if="connectedChannels.length" class="synced-badges">
        <span
          v-for="ch in connectedChannels"
          :key="ch.channel"
          class="channel-pill"
          :style="{ borderColor: ch.color + '44', color: ch.color, background: ch.color + '12' }"
        >
          <span class="channel-dot" :style="{ background: ch.color }"></span>
          {{ ch.label }} Synced
        </span>
      </div>
    </div>

    <div class="cal-controls">
      <button type="button" class="btn btn-outline btn-sm" :disabled="isAtCurrentMonth" @click="prevMonth">
        &larr; Prev
      </button>
      <div class="cal-month-title">{{ monthLabel }}</div>
      <button type="button" class="btn btn-outline btn-sm" @click="nextMonth">
        Next &rarr;
      </button>
    </div>

    <div class="cal-grid">
      <div v-for="dow in weekdays" :key="dow" class="cal-dow">{{ dow }}</div>

      <div v-for="blank in leadingBlanks" :key="'b-' + blank" class="cal-day cal-blank"></div>

      <button
        v-for="cell in monthCells"
        :key="cell.iso"
        type="button"
        class="cal-day"
        :class="{
          'is-past': cell.isPast,
          'is-blocked': cell.isBlocked,
          'is-selected-start': cell.iso === checkIn,
          'is-selected-end': cell.iso === checkOut,
          'is-in-range': isInSelectedRange(cell.iso),
          'is-today': cell.isToday,
        }"
        :disabled="cell.isPast || (cell.isBlocked && !canSelectAsCheckout(cell.iso))"
        :title="cell.tooltip"
        @click="onDayClick(cell)"
      >
        <span class="cal-day-num">{{ cell.day }}</span>
        <span
          v-if="cell.isBlocked"
          class="cal-block-dot"
          :style="{ background: sourceColor(cell.blockedInfo.source) }"
        ></span>
      </button>
    </div>

    <div v-if="rangeWarning" class="cal-warning">{{ rangeWarning }}</div>

    <div class="cal-footer">
      <div class="cal-legend">
        <span><i class="legend-swatch swatch-open"></i> Available</span>
        <span><i class="legend-swatch swatch-selected"></i> Selected Stay</span>
        <span><i class="legend-swatch swatch-airbnb"></i> Airbnb</span>
        <span><i class="legend-swatch swatch-agoda"></i> Agoda</span>
        <span><i class="legend-swatch swatch-booking"></i> Booking.com</span>
        <span><i class="legend-swatch swatch-other"></i> Other OTA / Blocked</span>
      </div>

      <button v-if="checkIn || checkOut" type="button" class="btn btn-text btn-sm" @click="clearSelection">
        Clear dates
      </button>
    </div>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
  blockedDates: {
    type: Array,
    default: () => [],
  },
  connectedChannels: {
    type: Array,
    default: () => [],
  },
  checkIn: {
    type: String,
    default: '',
  },
  checkOut: {
    type: String,
    default: '',
  },
})

const emit = defineEmits(['update:checkIn', 'update:checkOut'])

const weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
const today = new Date()
today.setHours(0, 0, 0, 0)

const todayIso = toIso(today)
const viewYear = ref(today.getFullYear())
const viewMonth = ref(today.getMonth())
const rangeWarning = ref('')

const blockedMap = computed(() => {
  const map = new Map()
  for (const item of props.blockedDates) {
    map.set(item.date, item)
  }
  return map
})

const isAtCurrentMonth = computed(
  () => viewYear.value === today.getFullYear() && viewMonth.value === today.getMonth()
)

const monthLabel = computed(() =>
  new Date(viewYear.value, viewMonth.value, 1).toLocaleDateString('en-US', {
    month: 'long',
    year: 'numeric',
  })
)

const leadingBlanks = computed(() => new Date(viewYear.value, viewMonth.value, 1).getDay())

const monthCells = computed(() => {
  const daysInMonth = new Date(viewYear.value, viewMonth.value + 1, 0).getDate()
  const cells = []

  for (let d = 1; d <= daysInMonth; d++) {
    const dt = new Date(viewYear.value, viewMonth.value, d)
    const iso = toIso(dt)
    const blockedInfo = blockedMap.value.get(iso) || null
    const isPast = iso < todayIso

    let tooltip = 'Available — click to select check-in / check-out'
    if (isPast) {
      tooltip = 'Past date'
    } else if (blockedInfo) {
      tooltip = `Unavailable — Booked via ${blockedInfo.source_label}`
    }

    cells.push({
      day: d,
      iso,
      isPast,
      isToday: iso === todayIso,
      isBlocked: Boolean(blockedInfo),
      blockedInfo,
      tooltip,
    })
  }

  return cells
})

function toIso(dt) {
  const y = dt.getFullYear()
  const m = String(dt.getMonth() + 1).padStart(2, '0')
  const d = String(dt.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

function addDays(iso, days) {
  const [y, m, d] = iso.split('-').map(Number)
  const dt = new Date(y, m - 1, d)
  dt.setDate(dt.getDate() + days)
  return toIso(dt)
}

function sourceColor(source) {
  if (source === 'airbnb') return '#ff385c'
  if (source === 'agoda') return '#e04f16'
  if (source === 'booking_com') return '#003580'
  if (source === 'expedia') return '#0f766e'
  if (source === 'trip_com') return '#2563eb'
  if (source === 'vrbo') return '#4f46e5'
  if (source === 'direct') return '#059669'
  return '#64748b'
}

/**
 * Hospitality rule: If a user already picked checkIn and clicks a day that IS blocked
 * as the *first* night of the next reservation, they may check OUT on that morning
 * provided no night strictly between checkIn and that day is blocked.
 */
function canSelectAsCheckout(iso) {
  if (!props.checkIn || props.checkOut || iso <= props.checkIn) {
    return false
  }
  return !rangeHasBlockedNight(props.checkIn, iso)
}

function rangeHasBlockedNight(startIso, endIso) {
  let cursor = startIso
  while (cursor < endIso) {
    if (blockedMap.value.has(cursor)) {
      return true
    }
    cursor = addDays(cursor, 1)
  }
  return false
}

function isInSelectedRange(iso) {
  return Boolean(props.checkIn && props.checkOut && iso > props.checkIn && iso < props.checkOut)
}

function onDayClick(cell) {
  rangeWarning.value = ''

  if (!props.checkIn || (props.checkIn && props.checkOut)) {
    if (cell.isBlocked) return
    emit('update:checkIn', cell.iso)
    emit('update:checkOut', '')
    return
  }

  if (cell.iso <= props.checkIn) {
    if (cell.isBlocked) return
    emit('update:checkIn', cell.iso)
    emit('update:checkOut', '')
    return
  }

  if (rangeHasBlockedNight(props.checkIn, cell.iso)) {
    rangeWarning.value =
      'Those dates cross nights already booked on Airbnb, Agoda, Booking.com, or another channel. Please select an open range.'
    emit('update:checkIn', '')
    emit('update:checkOut', '')
    return
  }

  emit('update:checkOut', cell.iso)
}

function clearSelection() {
  rangeWarning.value = ''
  emit('update:checkIn', '')
  emit('update:checkOut', '')
}

function prevMonth() {
  if (isAtCurrentMonth.value) return
  if (viewMonth.value === 0) {
    viewMonth.value = 11
    viewYear.value -= 1
  } else {
    viewMonth.value -= 1
  }
}

function nextMonth() {
  if (viewMonth.value === 11) {
    viewMonth.value = 0
    viewYear.value += 1
  } else {
    viewMonth.value += 1
  }
}
</script>
