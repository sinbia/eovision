// API /auth/check 응답을 화면에서 사용하는 공통 사용자 모델로 변환한다.
export function readSession(response) {
  const data = response?.data
  if (response?.success !== true || typeof data?.authenticated !== 'boolean') {
    throw new Error('인증 상태 응답 형식을 확인해 주세요.')
  }
  if (!data.authenticated) return null

  const raw = data.user
  const id = raw?.user_id ?? raw?.userId
  if ((typeof id !== 'string' && typeof id !== 'number') || String(id).trim() === '') {
    throw new Error('로그인 사용자 정보를 확인할 수 없습니다.')
  }
  const loginId = String(raw.login_id ?? raw.loginId ?? '')
  return {
    userId: String(id),
    loginId,
    userName: String(raw.user_name ?? raw.userName ?? loginId) || '사용자',
  }
}
