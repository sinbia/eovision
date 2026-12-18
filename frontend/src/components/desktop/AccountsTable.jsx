import React from 'react'
import { formatWon } from '../../utils/format.js'

export default function AccountsTable({ accounts }) {
  return (
    <div className="data-table-wrap">
      <table className="data-table" aria-label="계좌 목록">
        <thead>
          <tr><th scope="col">계좌명</th><th scope="col">계좌 유형</th><th scope="col" className="align-right">현재 잔액</th></tr>
        </thead>
        <tbody>
          {accounts.map(account => (
            <tr key={account.id}>
              <td><span className="account-table-name"><span className={'account-dot ' + account.color} aria-hidden="true" /><strong>{account.name}</strong></span></td>
              <td>{account.detail}</td>
              <td className="amount align-right">{formatWon(account.balance)}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}
