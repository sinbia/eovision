const THEME_KEY = 'chronicle.theme'
const THEME_EVENT = 'chronicle-theme-change'
let manualTheme = null

function savedTheme() {
  try {
    const value = localStorage.getItem(THEME_KEY)
    return value === 'light' || value === 'dark' ? value : null
  } catch {
    return null
  }
}

function systemTheme() {
  return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
}

function applyTheme(theme) {
  document.documentElement.dataset.theme = theme
  window.dispatchEvent(new Event(THEME_EVENT))
}

export function initializeTheme() {
  manualTheme = savedTheme()
  applyTheme(manualTheme ?? systemTheme())
}

export function getTheme() {
  return document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light'
}

export function setTheme(theme) {
  if (theme !== 'light' && theme !== 'dark') return
  manualTheme = theme
  try {
    localStorage.setItem(THEME_KEY, theme)
  } catch {
    // 테마 저장이 차단된 환경에서도 현재 화면 전환은 가능하다.
  }
  applyTheme(theme)
}

export function subscribeTheme(onChange) {
  const media = window.matchMedia('(prefers-color-scheme: dark)')
  const onSystemChange = () => {
    if (manualTheme === null) applyTheme(systemTheme())
  }
  const onThemeChange = () => onChange(getTheme())
  media.addEventListener('change', onSystemChange)
  window.addEventListener(THEME_EVENT, onThemeChange)
  onThemeChange()

  return () => {
    media.removeEventListener('change', onSystemChange)
    window.removeEventListener(THEME_EVENT, onThemeChange)
  }
}
