<script setup lang="ts">
import type { FetchError } from 'ofetch'
import { ChevronDown, ChevronLeft, ChevronRight } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import {
  Card,
  CardContent,
  CardFooter,
  CardHeader,
  CardTitle,
} from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { cn } from '@/lib/utils'
import type { BookingListRow } from '@/utils/bookingFormValidation'
import { validateBookingForm } from '@/utils/bookingFormValidation'
import { HTTP_CONFLICT, HTTP_UNPROCESSABLE_ENTITY } from '@/utils/httpStatus'
import {
  bookingsOnDay,
  buildMonthColumns,
  formatMonthTitle,
} from '@/utils/occupancyCalendar'

definePageMeta({ ssr: false })

interface ResourceDto {
  id: string
  name: string
}

interface ResourcesResponse {
  data: ResourceDto[]
}

interface BookingCreateResponse {
  data: {
    id: string
    customer_name: string
    start_at: string
    end_at: string
  }
}

interface BookingsListResponse {
  data: BookingListRow[]
}

const { apiBase, apiUrl } = useReservationApi()

const { data: resourcesRes, pending: resourcesPending, error: resourcesError } = useFetch<ResourcesResponse>(
  () => apiUrl('/api/resources'),
  { key: 'booking-resources', server: false },
)

const {
  data: bookingsRes,
  pending: bookingsPending,
  error: bookingsError,
  refresh: refreshBookings,
} = useFetch<BookingsListResponse>(
  () => apiUrl('/api/bookings'),
  { key: 'booking-list', server: false },
)

const resources = computed(() => resourcesRes.value?.data ?? [])
const bookings = computed(() => bookingsRes.value?.data ?? [])

const form = reactive({
  resourceId: '',
  startAt: '',
  endAt: '',
  customerName: '',
})

function dateInputToLaravelStart(isoDate: string): string {
  return isoDate ? `${isoDate} 00:00:00` : ''
}

function dateInputToLaravelEnd(isoDate: string): string {
  return isoDate ? `${isoDate} 23:59:59` : ''
}

const bookingBody = computed(() => ({
  resource_id: form.resourceId.trim(),
  start_at: dateInputToLaravelStart(form.startAt),
  end_at: dateInputToLaravelEnd(form.endAt),
  customer_name: form.customerName.trim(),
}))

const {
  data: bookingData,
  error: bookingError,
  execute: submitBooking,
  pending: submitting,
} = useFetch<BookingCreateResponse>(() => apiUrl('/api/bookings'), {
  method: 'POST',
  body: bookingBody,
  immediate: false,
  watch: false,
  server: false,
  getCachedData: () => undefined,
})

const successMessage = ref<string | null>(null)
const displayError = ref<string | null>(null)

/** Zgodnie z API / APP_TIMEZONE — unika przesunięcia dnia (UTC vs lokalna przeglądarka). */
const BOOKING_DISPLAY_TIMEZONE = 'Europe/Warsaw'

const dfBookingDate = new Intl.DateTimeFormat('en-CA', {
  timeZone: BOOKING_DISPLAY_TIMEZONE,
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
})

const dfBookingTime = new Intl.DateTimeFormat('pl-PL', {
  timeZone: BOOKING_DISPLAY_TIMEZONE,
  hour: '2-digit',
  minute: '2-digit',
  hour12: false,
})

function formatBookingDateTime(iso: string): string {
  const ms = Date.parse(iso.includes('T') ? iso : iso.replace(' ', 'T'))
  if (Number.isNaN(ms)) {
    return iso
  }
  const d = new Date(ms)
  const ymd = dfBookingDate.format(d)
  const [y, m, dd] = ymd.split('-')
  return `${dd}-${m}-${y} ${dfBookingTime.format(d)}`
}

const now = new Date()
const viewYear = ref(now.getFullYear())
const viewMonthIndex = ref(now.getMonth())

const monthColumns = computed(() =>
  buildMonthColumns(viewYear.value, viewMonthIndex.value),
)

const monthTitle = computed(() =>
  formatMonthTitle(viewYear.value, viewMonthIndex.value),
)

interface CalendarPadCell {
  kind: 'pad'
}

interface CalendarDayCell {
  kind: 'day'
  isToday: boolean
  dayOfMonth: number
  list: BookingListRow[]
  tooltip: string
  aria: string
}

type CalendarBodyCell = CalendarPadCell | CalendarDayCell

const calendarRows = computed(() => {
  const cols = buildMonthColumns(viewYear.value, viewMonthIndex.value)
  const bs = bookings.value
  return resources.value.map(r => ({
    id: r.id,
    name: r.name,
    cells: cols.map((col): CalendarBodyCell => {
      if (col.isPadding) {
        return { kind: 'pad' }
      }
      const list = bookingsOnDay(bs, r.id, col.date)
      const tooltip = list.length
        ? list
            .map(
              b =>
                `${formatBookingDateTime(b.start_at)} – ${formatBookingDateTime(b.end_at)}`,
            )
            .join('\n')
        : ''
      const aria = list.length
        ? `Zajęte (${list.length}): ${tooltip}`
        : `Wolne, ${r.name}, dzień ${col.dayOfMonth}`
      return {
        kind: 'day',
        isToday: col.isToday,
        dayOfMonth: col.dayOfMonth,
        list,
        tooltip,
        aria,
      }
    }),
  }))
})

function shiftMonth(delta: number): void {
  const d = new Date(viewYear.value, viewMonthIndex.value + delta, 1)
  viewYear.value = d.getFullYear()
  viewMonthIndex.value = d.getMonth()
}

const selectFieldClass = cn(
  'border-input bg-card font-sans text-card-foreground antialiased placeholder:text-muted-foreground selection:bg-primary selection:text-primary-foreground h-12 w-full min-w-0 cursor-pointer appearance-none rounded-md border py-0 pr-10 pl-3 text-base leading-none shadow-xs transition-[color,box-shadow] outline-none md:text-sm',
  'dark:bg-input/40',
  'focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50',
  'disabled:pointer-events-none disabled:cursor-not-allowed',
)

const formReady = computed(
  () => !resourcesPending.value && !resourcesError.value && resources.value.length > 0,
)

const submitDisabled = computed(
  () => submitting.value || !formReady.value,
)

async function onSubmit() {
  successMessage.value = null
  displayError.value = null

  const localCheck = validateBookingForm(
    form.resourceId,
    form.startAt,
    form.endAt,
    form.customerName,
    bookings.value,
  )
  if (!localCheck.ok) {
    displayError.value = localCheck.message
    return
  }

  await submitBooking()

  const err = bookingError.value as FetchError | undefined
  if (err) {
    const status = err.statusCode ?? err.status
    const data = err.data as { message?: string } | undefined
    if (status === HTTP_CONFLICT && data?.message) {
      displayError.value = data.message
    }
    else if (status === HTTP_UNPROCESSABLE_ENTITY) {
      displayError.value = 'Sprawdź wprowadzone dane.'
    }
    else {
      displayError.value = err.message || 'Nie udało się utworzyć rezerwacji.'
    }
    return
  }

  if (bookingData.value) {
    successMessage.value = `Rezerwacja zapisana dla ${bookingData.value.data.customer_name}.`
    form.customerName = ''
    await refreshBookings()
  }
}
</script>

<template>
  <ClientOnly>
    <main class="mx-auto flex w-full max-w-7xl flex-col gap-10 px-4 py-10 sm:gap-12 sm:py-14">
    <header class="space-y-2 text-center sm:text-left">
      <h1 class="font-sans text-2xl font-semibold tracking-tight text-foreground sm:text-3xl">
        Rezerwacja apartamentu
      </h1>
      <p class="text-sm leading-relaxed text-muted-foreground">
        Wybierz apartament i zakres dat, potwierdź rezerwację. Zajętość wszystkich apartamentów widać w kalendarzu poniżej.
      </p>
    </header>
    <Card class="overflow-visible border-border shadow-sm">
      <CardHeader class="space-y-1 pb-4">
        <CardTitle class="text-lg font-semibold tracking-tight">
          Nowa rezerwacja
        </CardTitle>
      </CardHeader>
      <CardContent class="space-y-8">
        <div class="space-y-2">
          <Label for="resource">Apartament</Label>
          <div v-if="resourcesPending" class="text-sm text-muted-foreground">
            Ładowanie apartamentów…
          </div>
          <div
            v-else-if="resourcesError"
            class="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"
            role="alert"
          >
            Nie udało się wczytać listy apartamentów. Sprawdź, czy API działa pod
            <code class="mx-0.5 rounded bg-black/5 px-1 font-mono text-xs dark:bg-white/10">{{ apiBase }}</code>.
          </div>
          <div
            v-else-if="resources.length === 0"
            class="text-sm text-muted-foreground"
          >
            Brak apartamentów w systemie.
          </div>
          <div
            v-else
            class="relative w-full"
          >
            <select
              id="resource"
              v-model="form.resourceId"
              :class="selectFieldClass"
              :disabled="submitting"
              aria-label="Wybierz apartament"
            >
              <option value="" disabled>
                Wybierz apartament
              </option>
              <option
                v-for="r in resources"
                :key="r.id"
                :value="String(r.id)"
              >
                {{ r.name }}
              </option>
            </select>
            <ChevronDown
              class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-muted-foreground"
              aria-hidden="true"
            />
          </div>
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
          <div class="space-y-2">
            <Label for="start">Początek</Label>
            <Input
              id="start"
              v-model="form.startAt"
              type="date"
              class="w-full"
              :disabled="!formReady"
            />
          </div>
          <div class="space-y-2">
            <Label for="end">Koniec</Label>
            <Input
              id="end"
              v-model="form.endAt"
              type="date"
              class="w-full"
              :disabled="!formReady"
              :min="form.startAt || undefined"
            />
          </div>
        </div>

        <div class="space-y-2">
          <Label for="customer">Nazwa klienta</Label>
          <Input
            id="customer"
            v-model="form.customerName"
            type="text"
            autocomplete="name"
            placeholder="Jan Kowalski"
            class="w-full"
            :disabled="!formReady"
          />
        </div>

        <div
          v-if="displayError"
          class="rounded-md border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-sm text-amber-950 dark:text-amber-100"
          role="alert"
        >
          {{ displayError }}
        </div>

        <div
          v-if="successMessage"
          class="rounded-md border border-emerald-500/40 bg-emerald-500/10 px-3 py-2 text-sm text-emerald-950 dark:text-emerald-100"
          role="status"
        >
          {{ successMessage }}
        </div>
      </CardContent>
      <CardFooter class="border-t border-border pt-6">
        <Button
          type="button"
          class="h-12 w-full px-6 text-base sm:w-auto sm:min-w-[12rem]"
          :disabled="submitDisabled"
          @click="onSubmit"
        >
          {{ submitting ? 'Wysyłanie…' : 'Zarezerwuj' }}
        </Button>
      </CardFooter>
    </Card>

    <Card class="border-border shadow-sm">
      <CardHeader class="flex flex-col gap-4 space-y-0 pb-4 sm:flex-row sm:items-center sm:justify-between">
        <CardTitle class="text-lg font-semibold tracking-tight">
          Zajętość apartamentów
        </CardTitle>
        <div
          v-if="!bookingsPending && !bookingsError"
          class="flex items-center gap-1"
        >
          <Button
            type="button"
            variant="outline"
            size="icon"
            class="size-9 shrink-0"
            :aria-label="`Poprzedni miesiąc, ${monthTitle}`"
            @click="shiftMonth(-1)"
          >
            <ChevronLeft class="size-4" />
          </Button>
          <span
            class="min-w-[10rem] text-center font-sans text-sm font-medium tabular-nums text-foreground"
          >
            {{ monthTitle }}
          </span>
          <Button
            type="button"
            variant="outline"
            size="icon"
            class="size-9 shrink-0"
            :aria-label="`Następny miesiąc po ${monthTitle}`"
            @click="shiftMonth(1)"
          >
            <ChevronRight class="size-4" />
          </Button>
        </div>
      </CardHeader>
      <CardContent class="px-2 sm:px-6">
        <div v-if="bookingsPending" class="text-sm text-muted-foreground">
          Ładowanie kalendarza…
        </div>
        <div
          v-else-if="bookingsError"
          class="text-sm text-destructive"
          role="alert"
        >
          Nie udało się wczytać rezerwacji.
        </div>
        <div
          v-else-if="resources.length === 0"
          class="text-sm text-muted-foreground"
        >
          Dodaj apartamenty w systemie, aby zobaczyć kalendarz.
        </div>
        <div
          v-else
          class="relative"
        >
          <div
            class="pointer-events-none absolute top-0 right-0 z-[12] hidden h-full w-14 rounded-r-xl bg-gradient-to-l from-card from-40% to-transparent sm:block dark:from-card"
            aria-hidden="true"
          />
          <div
            class="calendar-scroll max-w-full overflow-x-auto overflow-y-hidden rounded-xl border border-border/70 bg-gradient-to-b from-muted/50 to-muted/20 [-webkit-overflow-scrolling:touch] shadow-[inset_0_1px_0_0_rgba(255,255,255,0.06)] ring-1 ring-border/40 dark:from-muted/25 dark:to-muted/10 dark:shadow-[inset_0_1px_0_0_rgba(255,255,255,0.04)] dark:ring-border/50"
          >
            <table class="w-max min-w-full border-collapse text-left font-sans text-xs sm:text-sm">
            <thead>
              <tr class="border-b border-border bg-muted/40">
                <th
                  scope="col"
                  class="sticky left-0 z-20 min-w-[7rem] border-r border-border bg-muted/95 px-2 py-2 text-[10px] font-medium text-muted-foreground backdrop-blur-sm sm:min-w-[9rem] sm:px-3 sm:text-xs"
                >
                  Apartament
                </th>
                <th
                  v-for="(col, idx) in monthColumns"
                  :key="`h-${idx}`"
                  scope="col"
                  class="border-border border-l px-0 py-1 text-center font-normal sm:min-w-[2.25rem]"
                  :class="col.isPadding ? 'bg-muted/20' : ''"
                >
                  <template v-if="col.isPadding" />
                  <template v-else>
                    <span
                      class="block text-[9px] leading-none font-medium text-muted-foreground uppercase sm:text-[10px]"
                    >{{ col.weekdayShort }}</span>
                    <span
                      class="mt-0.5 block tabular-nums"
                      :class="col.isToday ? 'font-semibold text-primary' : 'text-foreground'"
                    >{{ col.dayOfMonth }}</span>
                  </template>
                </th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="row in calendarRows"
                :key="row.id"
                class="border-b border-border last:border-b-0"
              >
                <th
                  scope="row"
                  class="sticky left-0 z-10 min-w-[7rem] border-r border-border bg-card px-2 py-1.5 text-left text-xs font-medium text-foreground sm:min-w-[9rem] sm:px-3 sm:text-sm"
                >
                  {{ row.name }}
                </th>
                <td
                  v-for="(cell, cidx) in row.cells"
                  :key="`${row.id}-${cidx}`"
                  class="border-l border-border p-0 align-middle"
                  :class="cell.kind === 'pad' ? 'bg-muted/15' : ''"
                >
                  <template v-if="cell.kind === 'pad'" />
                  <template v-else>
                    <div
                      class="flex min-h-9 min-w-[1.75rem] items-center justify-center sm:min-h-10 sm:min-w-[2.25rem]"
                      :class="[
                        cell.isToday && !cell.list.length
                          ? 'bg-primary/5 ring-1 ring-inset ring-primary/25'
                          : '',
                        cell.list.length
                          ? 'bg-primary/35 dark:bg-primary/40'
                          : 'bg-transparent',
                      ]"
                      :title="cell.tooltip"
                      :aria-label="cell.aria"
                    >
                      <span
                        v-if="cell.list.length > 1"
                        class="text-[10px] font-semibold text-primary-foreground mix-blend-plus-lighter sm:text-xs"
                      >{{ cell.list.length }}</span>
                    </div>
                  </template>
                </td>
              </tr>
            </tbody>
          </table>
          </div>
        </div>
      </CardContent>
    </Card>
    </main>
    <template #fallback>
      <div
        class="mx-auto flex w-full max-w-7xl flex-col gap-10 px-4 py-10 sm:gap-12 sm:py-14"
        role="status"
        aria-busy="true"
      >
        <span class="sr-only">Ładowanie…</span>
        <div class="h-40 animate-pulse rounded-xl bg-muted/50" />
        <div class="h-72 animate-pulse rounded-xl bg-muted/50" />
      </div>
    </template>
  </ClientOnly>
</template>

<style scoped>
.calendar-scroll {
  scrollbar-width: thin;
  scrollbar-color: rgb(148 163 184 / 0.55) rgb(241 245 249 / 0.5);
  padding-bottom: 2px;
}

.dark .calendar-scroll {
  scrollbar-color: rgb(148 163 184 / 0.4) rgb(30 41 59 / 0.45);
}

.calendar-scroll::-webkit-scrollbar {
  height: 9px;
}

.calendar-scroll::-webkit-scrollbar-track {
  margin: 0 10px;
  border-radius: 9999px;
  background: rgb(241 245 249 / 0.6);
}

.dark .calendar-scroll::-webkit-scrollbar-track {
  background: rgb(30 41 59 / 0.5);
}

.calendar-scroll::-webkit-scrollbar-thumb {
  border-radius: 9999px;
  border: 2px solid transparent;
  background-clip: padding-box;
  background-color: rgb(100 116 139 / 0.45);
}

.calendar-scroll::-webkit-scrollbar-thumb:hover {
  background-color: rgb(71 85 105 / 0.65);
}

.dark .calendar-scroll::-webkit-scrollbar-thumb {
  background-color: rgb(148 163 184 / 0.35);
}

.dark .calendar-scroll::-webkit-scrollbar-thumb:hover {
  background-color: rgb(148 163 184 / 0.55);
}
</style>
