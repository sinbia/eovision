import React from 'react'
import { Outlet, useLocation } from 'react-router-dom'
import DesktopLayout from './DesktopLayout.jsx'
import MobileLayout from './MobileLayout.jsx'
import { getPageTitle } from '../routes/navigation.js'
import useMobileViewport from '../utils/useMobileViewport.js'

/**
 * 공통 레이아웃 선택기.
 * URL·업무 페이지·업무 상태는 한 번만 구성하여 화면 크기 변경 시에도 유지한다.
 */
export default function AppLayout() {
  const { pathname } = useLocation()
  const isMobile = useMobileViewport()
  const title = getPageTitle(pathname)

  return (
    <div className={'app-shell ' + (isMobile ? 'layout-mobile' : 'layout-desktop')}>
      {isMobile ? <MobileLayout title={title} /> : <DesktopLayout title={title} />}
      <main className="main-area" id="main-content">
        <div className="page-container">
          <Outlet context={{isMobile}} />
        </div>
      </main>
    </div>
  )
}
