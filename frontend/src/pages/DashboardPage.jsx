import React from 'react'
import { Link } from 'react-router-dom'
import AccountList from '../components/common/AccountList.jsx'
import TransactionList from '../components/common/TransactionList.jsx'
import { accounts, transactions, demoMonth, netWorth, totalAccountBalance, totalIncome, totalExpense, otherAssetBalance, liabilityBalance } from '../utils/demoData.js'
import { formatWon } from '../utils/format.js'

export default function DashboardPage() {
  const maxFlow = Math.max(totalIncome, totalExpense, 1)

  return (
    <div className="dashboard">
      <div className="dashboard-intro">
        <h2>가족 재무 현황</h2>
        <span className="muted">{demoMonth} · 데모 기준</span>
      </div>

      <div className="overview-grid">
        <section className="card net-worth-card">
          <span className="metric-label">순자산</span>
          <div className="net-worth amount">{formatWon(netWorth)}</div>
          <div className="net-worth-breakdown">
            <div><span>계좌 잔액</span><strong className="amount">{formatWon(totalAccountBalance)}</strong></div>
            <div><span>별도 자산</span><strong className="amount">{formatWon(otherAssetBalance)}</strong></div>
            <div><span>부채 잔액</span><strong className="amount">{formatWon(liabilityBalance)}</strong></div>
          </div>
        </section>

        <section className="card cashflow-card">
          <div className="card-heading"><h2>12월 수입 · 지출</h2><Link to="/transactions" className="text-link">거래 내역</Link></div>
          <div className="flow-item">
            <div className="flow-metric"><span>수입</span><strong className="income amount">+{formatWon(totalIncome)}</strong></div>
            <div className="flow-track"><div className="flow-fill income-fill" style={{width: totalIncome / maxFlow * 100 + '%'}} /></div>
          </div>
          <div className="flow-item">
            <div className="flow-metric"><span>지출</span><strong className="expense amount">-{formatWon(totalExpense)}</strong></div>
            <div className="flow-track"><div className="flow-fill expense-fill" style={{width: totalExpense / maxFlow * 100 + '%'}} /></div>
          </div>
          <div className="flow-net"><span>순수입 (이체 제외)</span><strong className="amount">{formatWon(totalIncome - totalExpense)}</strong></div>
        </section>
      </div>

      <div className="detail-grid">
        <section className="card">
          <div className="card-heading"><h2>내 계좌</h2><Link to="/accounts" className="text-link">전체 보기</Link></div>
          <div className="composition-bar" role="img" aria-label={accounts.map(a => a.name + ' ' + formatWon(a.balance)).join(', ')}>
            {accounts.map(a => (
              <span key={a.id} className={a.color} style={{width: a.balance / totalAccountBalance * 100 + '%'}} />
            ))}
          </div>
          <AccountList accounts={accounts} />
        </section>
        <section className="card">
          <div className="card-heading"><h2>최근 거래</h2><Link to="/transactions" className="text-link">전체 보기</Link></div>
          <TransactionList transactions={transactions} />
        </section>
      </div>
    </div>
  )
}
