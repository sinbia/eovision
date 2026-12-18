import React from 'react'
import { formatWon } from '../../utils/format.js'

export default function AccountCards({ accounts }) {
  return (
    <ul className="mobile-record-list">
      {accounts.map(account => (
        <li className="mobile-record" key={account.id}>
          <div className="mobile-record-head">
            <span className={'account-dot ' + account.color} aria-hidden="true" />
            <strong>{account.name}</strong>
          </div>
          <div className="mobile-record-foot">
            <span className="muted">{account.detail}</span>
            <strong className="amount">{formatWon(account.balance)}</strong>
          </div>
        </li>
      ))}
    </ul>
  )
}
