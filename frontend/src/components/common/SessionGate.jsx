import React from 'react'
import { useAuth } from '../../auth/AuthContext.js'
import ThemeToggle from './ThemeToggle.jsx'

export default function SessionGate() {
  const { status, error, verifySession } = useAuth()
  return (
    <main className="auth-screen">
      <div className="auth-theme"><ThemeToggle /></div>
      <section className="auth-card" aria-busy={status === 'checking'}>
        <div className="auth-brand"><span className="brand-mark" aria-hidden="true">E</span><div className="brand-text"><strong>EOVISION</strong><span>Chronicle</span></div></div>
        {status === 'error' ? (
          <>
            <h1>연결을 확인해 주세요</h1>
            <p className="auth-feedback" role="alert">{error}</p>
            <button type="button" className="auth-primary" onClick={verifySession}>다시 연결</button>
          </>
        ) : (
          <p className="auth-loading" role="status">로그인 상태 확인 중…</p>
        )}
      </section>
    </main>
  )
}
