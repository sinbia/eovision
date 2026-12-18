import React from 'react'
import { HashRouter } from 'react-router-dom'
import AppRoutes from './routes/AppRoutes.jsx'

export default function App() {
  return (
    <HashRouter>
      <AppRoutes />
    </HashRouter>
  )
}
