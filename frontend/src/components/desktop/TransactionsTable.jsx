import React from 'react'
import { transactionAmount } from '../../utils/format.js'
import { transactionLabels } from '../../utils/demoData.js'

export default function TransactionsTable({ transactions }) {
  return (
    <div className="data-table-wrap">
      <table className="data-table" aria-label="거래 내역">
        <thead>
          <tr>
            <th scope="col">거래일</th><th scope="col">구분</th><th scope="col">거래 내용</th>
            <th scope="col">계좌</th><th scope="col" className="align-right">금액</th>
          </tr>
        </thead>
        <tbody>
          {transactions.map(t => (
            <tr key={t.id}>
              <td className="amount">{t.date}</td>
              <td><span className={'transaction-type ' + t.type.toLowerCase()}>{transactionLabels[t.type]}</span></td>
              <td><strong>{t.description}</strong></td>
              <td>{t.account}</td>
              <td className={'amount align-right ' + t.type.toLowerCase()}>{transactionAmount(t)}</td>
            </tr>
          ))}
          {transactions.length === 0 && (
            <tr><td colSpan={5} className="empty-cell">해당 거래가 없습니다.</td></tr>
          )}
        </tbody>
      </table>
    </div>
  )
}
