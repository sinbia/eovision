import React, { useState } from 'react'
import { Navigate, useLocation } from 'react-router-dom'
import { useAuth } from '../auth/AuthContext.js'
import SessionGate from '../components/common/SessionGate.jsx'
import ThemeToggle from '../components/common/ThemeToggle.jsx'
import { menu } from '../routes/navigation.js'

export default function LoginPage() {
  const { status, notice, busy, signIn } = useAuth()
  const location = useLocation()
  const [loginId, setLoginId] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState('')
  const redirectTo = menu.some(item => item.path === location.state?.from)
    ? location.state.from : '/'

  if (status === 'checking' || status === 'error') return <SessionGate />
  if (status === 'authenticated') return <Navigate to={redirectTo} replace />

  async function handleSubmit(event) {
    event.preventDefault()
    if (busy) return
    setError('')
    if (!loginId.trim() || !password) {
      setError('아이디와 비밀번호를 입력해 주세요.')
      return
    }
    try {
      await signIn(loginId.trim(), password)
    } catch (err) {
      setError(err.message || '로그인에 실패했습니다.')
    } finally {
      setPassword('')
    }
  }

  return (
    <main className="auth-screen">
      <div className="auth-theme"><ThemeToggle /></div>
      <section className="auth-card" aria-labelledby="login-title">
        <div className="auth-brand">
          <span className="brand-mark" aria-hidden="true">E</span>
          <span className="brand-text"><strong>EOVISION</strong><span>Chronicle</span></span>
        </div>
        <h1 id="login-title">로그인</h1>
        {notice && !error && <p className="auth-notice" role="status">{notice}</p>}
        <form className="auth-form" onSubmit={handleSubmit} aria-busy={busy === 'login'}>
          <div className="auth-field">
            <label htmlFor="login-id">아이디</label>
            <input id="login-id" name="username" autoComplete="username" required
              value={loginId} onChange={e => setLoginId(e.target.value)} disabled={!!busy}
              placeholder="아이디를 입력하세요" autoCapitalize="none" spellCheck={false} />
          </div>
          <div className="auth-field">
            <label htmlFor="login-password">비밀번호</label>
            <input id="login-password" name="password" type="password" autoComplete="current-password"
              required value={password} onChange={e => setPassword(e.target.value)} disabled={!!busy}
              placeholder="비밀번호를 입력하세요" />
          </div>
          {error && <p className="auth-feedback" role="alert">{error}</p>}
          <button className="auth-primary" type="submit" disabled={!!busy}>
            {busy === 'login' ? '로그인 중…' : '로그인'}
          </button>
        </form>
      </section>
    </main>
  )
}
