import React from 'react'
import { NavLink } from 'react-router-dom'
import DesktopNav from '../components/desktop/DesktopNav.jsx'
import PageHeader from '../components/common/PageHeader.jsx'

/**
 * PC용 화면 틀. 업무 화면은 AppLayout의 공통 Outlet에서 렌더링한다.
 */
export default function DesktopLayout({ title }) {
  return (
    <>
      <aside className="sidebar">
        <NavLink className="brand" to="/" aria-label="EOVISION Chronicle 홈">
          <span className="brand-mark" aria-hidden="true">E</span>
          <span className="brand-text"><strong>EOVISION</strong><span>Chronicle</span></span>
        </NavLink>
        <DesktopNav />
        <div className="sidebar-bottom">
          <div className="profile-mark" aria-hidden="true">D</div>
          <div><strong>Demo User</strong><span className="profile-caption">화면 미리보기</span></div>
        </div>
      </aside>
      <PageHeader title={title} />
    </>
  )
}
