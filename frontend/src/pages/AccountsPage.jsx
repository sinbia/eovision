import React from 'react'
import { useOutletContext } from 'react-router-dom'
import AccountsTable from '../components/desktop/AccountsTable.jsx'
import AccountCards from '../components/mobile/AccountCards.jsx'
import { accounts, totalAccountBalance } from '../utils/demoData.js'
import { formatWon } from '../utils/format.js'

export default function AccountsPage() {
  const { isMobile } = useOutletContext()
  return (
    <div className="page-stack">
      <section className="card metric-card">
        <span className="metric-label">전체 계좌 잔액</span>
        <strong className="page-amount amount">{formatWon(totalAccountBalance)}</strong>
        <span className="muted">계좌 {accounts.length}개</span>
      </section>
      <section className="card">
        <div className="card-heading"><h2>계좌 목록</h2></div>
        {isMobile ? <AccountCards accounts={accounts} /> : <AccountsTable accounts={accounts} />}
      </section>
    </div>
  )
}
