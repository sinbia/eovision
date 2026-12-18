import React from 'react'
import { NavLink } from 'react-router-dom'
import DesktopNav from '../components/desktop/DesktopNav.jsx'
import { useAuth } from '../auth/AuthContext.js'
import LogoutButton from '../components/common/LogoutButton.jsx'
import PageHeader from '../components/common/PageHeader.jsx'

/**
 * PC용 화면 틀. 업무 화면은 AppLayout의 공통 Outlet에서 렌더링한다.
 */
export default function DesktopLayout({ title }) {
  const { user } = useAuth()
  return (
    <>
      <aside className="sidebar">
        <NavLink className="brand" to="/" aria-label="EOVISION Chronicle 홈">
          <span className="brand-mark" aria-hidden="true">E</span>
          <span className="brand-text"><strong>EOVISION</strong><span>Chronicle</span></span>
        </NavLink>
        <DesktopNav />
        <div className="sidebar-session">
          <div className="sidebar-bottom">
            <div className="profile-mark" aria-hidden="true">{user.userName.slice(0, 1).toUpperCase()}</div>
            <div className="profile-details"><strong>{user.userName}</strong><span className="profile-caption">{user.loginId}</span></div>
          </div>
          <LogoutButton />
        </div>
      </aside>
      <PageHeader title={title} />
    </>
  )
}
