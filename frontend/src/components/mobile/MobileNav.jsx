import React from 'react'
import { NavLink } from 'react-router-dom'
import { menu } from '../../routes/navigation.js'

export default function MobileNav() {
  return (
    <nav className="mobile-nav" aria-label="모바일 하단 메뉴">
      {menu.map(item => (
        <NavLink key={item.path} to={item.path} end={item.path === '/'}
          className={({isActive}) => 'nav-item' + (isActive ? ' is-active' : '')}>
          {item.mobile}
        </NavLink>
      ))}
    </nav>
  )
}
