import { useSyncExternalStore } from 'react'
import { MOBILE_MEDIA_QUERY } from '../routes/navigation.js'

function subscribe(onChange) {
  const mediaQuery = window.matchMedia(MOBILE_MEDIA_QUERY)
  mediaQuery.addEventListener('change', onChange)
  return () => mediaQuery.removeEventListener('change', onChange)
}

function getSnapshot() {
  return window.matchMedia(MOBILE_MEDIA_QUERY).matches
}

export default function useMobileViewport() {
  return useSyncExternalStore(subscribe, getSnapshot, () => false)
}
