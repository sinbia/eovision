import React, { useState } from 'react'
import { useOutletContext } from 'react-router-dom'
import TransactionsTable from '../components/desktop/TransactionsTable.jsx'
import TransactionCards from '../components/mobile/TransactionCards.jsx'
import { transactions, totalIncome, totalExpense, demoMonth } from '../utils/demoData.js'
import { formatWon } from '../utils/format.js'

const options = [
  { value: 'ALL', label: '전체' },
  { value: 'INCOME', label: '수입' },
  { value: 'EXPENSE', label: '지출' },
  { value: 'TRANSFER', label: '이체' },
]

export default function TransactionsPage() {
  const { isMobile } = useOutletContext()
  const [filter, setFilter] = useState('ALL')
  const filtered = filter === 'ALL' ? transactions : transactions.filter(t => t.type === filter)
  return (
    <div className="page-stack">
      <section className="card two-metrics">
        <div><span className="metric-label">수입</span><strong className="page-amount income amount">{formatWon(totalIncome)}</strong></div>
        <div><span className="metric-label">지출</span><strong className="page-amount expense amount">{formatWon(totalExpense)}</strong></div>
      </section>
      <section className="card">
        <div className="card-heading"><h2>{demoMonth}</h2><span className="muted">{filtered.length}건</span></div>
        <div className="filters" role="group" aria-label="거래 유형 필터">
          {options.map(option => (
            <button type="button" key={option.value} aria-pressed={filter === option.value}
              className={'filter-button' + (filter === option.value ? ' active' : '')}
              onClick={() => setFilter(option.value)}>{option.label}</button>
          ))}
        </div>
        {isMobile ? <TransactionCards transactions={filtered} /> : <TransactionsTable transactions={filtered} />}
      </section>
    </div>
  )
}
