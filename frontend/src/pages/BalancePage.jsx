import React from 'react'
import { formatWon } from '../utils/format.js'

export default function BalancePage({ label, balance }) {
  return (
    <div className="page-stack">
      <section className="card metric-card">
        <span className="metric-label">{label} 합계</span>
        <strong className="page-amount amount">{formatWon(balance)}</strong>
      </section>
      <section className="card">
        <div className="card-heading"><h2>{label} 목록</h2></div>
        <div className="empty-state">
          <strong>등록 내역이 없습니다.</strong>
          <p>테스트 데이터를 기준으로 표시하고 있습니다.</p>
        </div>
      </section>
    </div>
  )
}
