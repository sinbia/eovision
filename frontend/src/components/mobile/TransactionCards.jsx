import React from 'react'
import { transactionAmount } from '../../utils/format.js'
import { transactionLabels } from '../../utils/demoData.js'

export default function TransactionCards({ transactions }) {
  if (transactions.length === 0) return <p className="empty-message">해당 거래가 없습니다.</p>

  return (
    <ul className="mobile-record-list">
      {transactions.map(t => (
        <li className="mobile-record" key={t.id}>
          <div className="mobile-record-head">
            <span className={'transaction-type ' + t.type.toLowerCase()}>{transactionLabels[t.type]}</span>
            <strong>{t.description}</strong>
            <span className="record-date muted">{t.date.slice(5).replace('-', '/')}</span>
          </div>
          <div className="mobile-record-foot">
            <span className="muted">{t.account}</span>
            <strong className={'amount ' + t.type.toLowerCase()}>{transactionAmount(t)}</strong>
          </div>
        </li>
      ))}
    </ul>
  )
}
