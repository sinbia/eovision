import React from 'react'
import { NavLink } from 'react-router-dom'
import { menu } from '../../routes/navigation.js'

export default function DesktopNav() {
  return (
    <nav className="side-nav" aria-label="PC 주 메뉴">
      {menu.map(item => (
        <NavLink key={item.path} to={item.path} end={item.path === '/'}
          className={({isActive}) => 'nav-item' + (isActive ? ' is-active' : '')}>
          {item.label}
        </NavLink>
      ))}
    </nav>
  )
}
