import React from 'react'
import { Navigate, Outlet, useLocation } from 'react-router-dom'
import { useAuth } from './AuthContext.js'
import SessionGate from '../components/common/SessionGate.jsx'

export default function RequireAuth() {
  const { status } = useAuth()
  const location = useLocation()
  if (status === 'checking' || status === 'error') return <SessionGate />
  if (status !== 'authenticated') {
    return <Navigate to="/login" replace state={{ from: location.pathname }} />
  }
  return <Outlet />
}
