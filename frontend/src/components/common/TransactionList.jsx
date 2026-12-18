import React from 'react'
import { transactionAmount } from '../../utils/format.js'
import { transactionLabels } from '../../utils/demoData.js'

export default function TransactionList({ transactions }) {
  if (transactions.length === 0) return <p className="empty-message">해당 거래가 없습니다.</p>

  return (
    <ul className="transaction-list">
      {transactions.map(t => (
        <li className="transaction-row" key={t.id}>
          <span className={'transaction-type ' + t.type.toLowerCase()}>{transactionLabels[t.type]}</span>
          <div className="row-description">
            <strong>{t.description}</strong>
            <span>{t.date.slice(5).replace('-', '/')} · {t.account}</span>
          </div>
          <strong className={'amount ' + t.type.toLowerCase()}>{transactionAmount(t)}</strong>
        </li>
      ))}
    </ul>
  )
}
