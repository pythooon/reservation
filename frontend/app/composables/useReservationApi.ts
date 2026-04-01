export function useReservationApi() {
  const config = useRuntimeConfig()

  const apiBase = computed(() => String(config.public.apiBase).replace(/\/$/, ''))

  function apiUrl(path: string): string {
    const normalized = path.startsWith('/') ? path : `/${path}`

    return `${apiBase.value}${normalized}`
  }

  return { apiBase, apiUrl }
}
