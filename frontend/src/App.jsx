import React from 'react'
import { HashRouter } from 'react-router-dom'
import AppRoutes from './routes/AppRoutes.jsx'
import AuthProvider from './auth/AuthProvider.jsx'

export default function App() {
  return (
    <HashRouter>
      <AuthProvider>
        <AppRoutes />
      </AuthProvider>
    </HashRouter>
  )
}
