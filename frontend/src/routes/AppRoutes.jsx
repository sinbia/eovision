import React from 'react'
import { Navigate, Route, Routes } from 'react-router-dom'
import RequireAuth from '../auth/RequireAuth.jsx'
import LoginPage from '../pages/LoginPage.jsx'
import AppLayout from '../layouts/AppLayout.jsx'
import DashboardPage from '../pages/DashboardPage.jsx'
import AccountsPage from '../pages/AccountsPage.jsx'
import TransactionsPage from '../pages/TransactionsPage.jsx'
import BalancePage from '../pages/BalancePage.jsx'
import { otherAssetBalance, liabilityBalance } from '../utils/demoData.js'

export default function AppRoutes() {
  return (
    <Routes>
      <Route path="/login" element={<LoginPage />} />
      <Route element={<RequireAuth />}>
        <Route element={<AppLayout />}>
          <Route index element={<DashboardPage />} />
          <Route path="accounts" element={<AccountsPage />} />
          <Route path="transactions" element={<TransactionsPage />} />
          <Route path="assets" element={<BalancePage label="자산" balance={otherAssetBalance} />} />
          <Route path="liabilities" element={<BalancePage label="부채" balance={liabilityBalance} />} />
          <Route path="*" element={<Navigate to="/" replace />} />
        </Route>
      </Route>
    </Routes>
  )
}
