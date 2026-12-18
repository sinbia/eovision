import React, { useEffect, useState } from 'react'
import { getTheme, setTheme, subscribeTheme } from '../../utils/theme.js'

export default function ThemeToggle() {
  const [theme, updateTheme] = useState(getTheme)
  useEffect(() => subscribeTheme(updateTheme), [])

  const nextTheme = theme === 'dark' ? 'light' : 'dark'
  const label = nextTheme === 'dark' ? '다크 모드' : '라이트 모드'

  return (
    <button className="theme-toggle" type="button" onClick={() => setTheme(nextTheme)}
      aria-label={label + '로 전환'} title={label + '로 전환'}>
      <span className="theme-symbol" aria-hidden="true">{nextTheme === 'dark' ? '☾' : '☀'}</span>
      <span className="theme-label">{label}</span>
    </button>
  )
}
