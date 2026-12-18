import React, { useCallback, useEffect, useRef, useState } from 'react'
import { AuthContext } from './AuthContext.js'
import { readSession } from './session.js'
import { login, logout, checkAuthentication } from '../api/authApi.js'
import { ApiError, clearCsrfToken, subscribeUnauthorized } from '../api/client.js'

const anonymous = notice => ({ status: 'anonymous', user: null, notice, error: '' })
const authenticated = user => ({ status: 'authenticated', user, notice: '', error: '' })
const checking = { status: 'checking', user: null, notice: '', error: '' }

export default function AuthProvider({ children }) {
  const [session, setSession] = useState(checking)
  const [busy, setBusy] = useState(null)
  const generation = useRef(0)
  const controller = useRef(null)
  const operation = useRef(null)

  const endSession = useCallback((notice = '') => {
    generation.current += 1
    controller.current?.abort()
    clearCsrfToken()
    setSession(anonymous(notice))
  }, [])

  const verifySession = useCallback(async () => {
    if (operation.current) return
    const epoch = ++generation.current
    controller.current?.abort()
    const request = new AbortController()
    controller.current = request
    setSession(checking)
    try {
      const user = readSession(await checkAuthentication({ signal: request.signal }))
      if (epoch !== generation.current) return
      if (user) setSession(authenticated(user))
      else endSession()
    } catch (error) {
      if (request.signal.aborted || epoch !== generation.current) return
      if (error.status === 401) endSession()
      else setSession({ ...checking, status: 'error', error: error.message || '서버 연결을 확인해 주세요.' })
    } finally {
      if (controller.current === request) controller.current = null
    }
  }, [endSession])

  useEffect(() => {
    const unsubscribe = subscribeUnauthorized(() => endSession('로그인이 필요합니다. 다시 로그인해 주세요.'))
    void verifySession()
    return () => {
      generation.current += 1
      controller.current?.abort()
      unsubscribe()
    }
  }, [endSession, verifySession])

  async function signIn(loginId, password) {
    if (operation.current) return
    operation.current = 'login'
    setBusy('login')
    const epoch = ++generation.current
    controller.current?.abort()
    setSession(anonymous(''))
    try {
      await login(loginId, password)
      if (epoch !== generation.current) throw new Error('인증 상태가 변경되었습니다. 다시 시도해 주세요.')
      const user = readSession(await checkAuthentication())
      if (!user || epoch !== generation.current) {
        throw new ApiError({ status: 401, code: 'UNAUTHORIZED', message: '로그인 세션을 확인할 수 없습니다.' })
      }
      setSession(authenticated(user))
    } catch (error) {
      // 로그인 API가 성공하고 인증 확인만 실패한 경우에도 보호 화면을 열지 않는다.
      if (epoch === generation.current) {
        clearCsrfToken()
        setSession(anonymous(''))
      }
      throw error
    } finally {
      operation.current = null
      setBusy(null)
    }
  }

  async function signOut() {
    if (operation.current) return
    operation.current = 'logout'
    setBusy('logout')
    const epoch = ++generation.current
    controller.current?.abort()
    try {
      await logout()
      if (epoch === generation.current) endSession()
    } catch (error) {
      // 이미 세션이 만료된 경우에는 로그인 화면으로 이동한다.
      if (error.status === 401) endSession()
      else throw error
    } finally {
      operation.current = null
      setBusy(null)
    }
  }

  return (
    <AuthContext.Provider value={{ ...session, busy, signIn, signOut, verifySession }}>
      {children}
    </AuthContext.Provider>
  )
}
