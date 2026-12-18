import React from 'react'
import { formatWon } from '../../utils/format.js'

export default function AccountList({ accounts }) {
  return (
    <ul className="account-list">
      {accounts.map(account => (
        <li key={account.id} className="account-row">
          <span className={'account-dot ' + account.color} aria-hidden="true"></span>
          <div className="row-description">
            <strong>{account.name}</strong>
            <span>{account.detail}</span>
          </div>
          <strong className="amount">{formatWon(account.balance)}</strong>
        </li>
      ))}
    </ul>
  )
}
