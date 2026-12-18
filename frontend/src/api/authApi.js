import { apiRequest, clearCsrfToken, setCsrfToken } from './client.js'

/**
 * 로그인. 비밀번호는 서버 요청에만 사용하고 저장소에 넣지 않는다.
 * 로그인 시 서버에서 세션 ID가 재생성되므로 기존 CSRF 토큰을 폐기한다.
 */
export async function login(loginId, password) {
  clearCsrfToken()

  const response = await apiRequest('/auth/login', {
    method: 'POST',
    body: { loginId, password },
  })

  // 로그인 응답의 새 토큰을 활용한다. 없으면 다음 쓰기 요청 때 발급한다.
  setCsrfToken(response.data?.csrfToken)

  return response
}

/**
 * 현재 로그인 사용자 조회.
 */
export function getCurrentUser({ signal } = {}) {
  return apiRequest('/auth/me', { signal })
}

/**
 * 인증 상태 조회.
 */
export function checkAuthentication({ signal } = {}) {
  return apiRequest('/auth/check', { signal })
}

/**
 * 로그아웃. 정상 완료 시 메모리에 저장된 토큰도 폐기한다.
 */
export async function logout() {
  const response = await apiRequest('/auth/logout', { method: 'POST' })
  clearCsrfToken()
  return response
}
