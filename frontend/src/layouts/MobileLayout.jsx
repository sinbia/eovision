import React from 'react'
import MobileNav from '../components/mobile/MobileNav.jsx'
import PageHeader from '../components/common/PageHeader.jsx'

/**
 * 모바일용 화면 틀. 데스크톱 사이드바는 렌더링하지 않는다.
 */
export default function MobileLayout({ title }) {
  return (
    <>
      <PageHeader title={title} mobile />
      <MobileNav />
    </>
  )
}
