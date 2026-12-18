import React, { useState } from 'react'
import { useAuth } from '../../auth/AuthContext.js'

export default function LogoutButton() {
  const { busy, signOut } = useAuth()
  const [error, setError] = useState('')
  async function handleLogout() {
    setError('')
    try {
      await signOut()
    } catch (err) {
      setError(err.message || '로그아웃 요청에 실패했습니다.')
    }
  }
  return (
    <div className="logout-control">
      <button className="logout-button" type="button" disabled={!!busy} onClick={handleLogout}>
        {busy === 'logout' ? '종료 중…' : '로그아웃'}
      </button>
      {error && <p className="logout-error" role="alert">{error}</p>}
    </div>
  )
}
