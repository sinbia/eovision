import React from 'react'
import LogoutButton from './LogoutButton.jsx'
import ThemeToggle from './ThemeToggle.jsx'

export default function PageHeader({ title, mobile = false }) {
  return (
    <header className="topbar">
      <div className="heading-group">
        {mobile && <span className="mobile-brand">EOVISION Chronicle</span>}
        <h1>{title}</h1>
        {mobile && <span className="demo-label">예시 데이터</span>}
      </div>
      <div className="topbar-actions">
        {!mobile && <span className="demo-label">예시 데이터</span>}
        <ThemeToggle />
        {mobile && <LogoutButton />}
      </div>
    </header>
  )
}
