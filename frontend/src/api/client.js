// EOVISION Chronicle - 공통 HTTP API 클라이언트
// 호출 경로에는 API prefix를 포함하지 않는다. 예: /health, /auth/login
// 로컬: /api (Vite proxy), NAS 배포 시 VITE_API_BASE_URL=/chronicle/api.

const configuredBase = (import.meta.env?.VITE_API_BASE_URL || '/api').trim().replace(/\/+$/, '')
if (!/^\/(?!\/)(?:[A-Za-z0-9_-]+\/)*[A-Za-z0-9_-]+$/.test(configuredBase)) {
  throw new Error('VITE_API_BASE_URL은 동일 출처의 경로여야 합니다. 예: /api')
}
export const API_BASE_URL = configuredBase

const WRITE_METHODS = new Set(['POST', 'PUT', 'DELETE', 'PATCH'])
const ALLOWED_METHODS = new Set(['GET', ...WRITE_METHODS])

let csrfToken = null
let csrfPending = null
let csrfGeneration = 0
const unauthorizedListeners = new Set()

export class ApiError extends Error {
  constructor({ status = 0, code = 'API_ERROR', message = 'API 요청에 실패했습니다.', data = null, cause } = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.code = code
    this.data = data
    if (cause !== undefined) this.cause = cause
  }
}

/**
 * 세션 변경 또는 CSRF 오류 시 캐시를 비운다.
 * 이전 세션의 진행 중인 CSRF 응답이 새 세션 캐시를 덮어쓰지 않도록 세대를 구분한다.
 */
export function clearCsrfToken() {
  csrfGeneration += 1
  csrfToken = null
  csrfPending = null
}

export function setCsrfToken(token) {
  clearCsrfToken()
  if (typeof token === 'string' && token.trim() !== '') csrfToken = token
}

/**
 * 만료 등 공통 401 응답 알림. 로그인 실패(/auth/login)는 제외한다.
 * 라우팅과 화면 표시 여부는 이후 인증 상태 관리 모듈에서 결정한다.
 */
export function subscribeUnauthorized(listener) {
  if (typeof listener !== 'function') throw new TypeError('listener must be a function')
  unauthorizedListeners.add(listener)
  return () => unauthorizedListeners.delete(listener)
}

function notifyUnauthorized(error) {
  for (const listener of unauthorizedListeners) {
    try {
      listener(error)
    } catch {
      // 구독자 예외가 원래 API 오류를 가리지 않게 한다.
    }
  }
}

function makeUrl(path, query) {
  if (
    typeof path !== 'string' ||
    !path.startsWith('/') ||
    path.startsWith('//') ||
    /[?#\\]/.test(path) ||
    path.split('/').some(segment => segment === '.' || segment === '..')
  ) {
    throw new TypeError('API 경로는 /로 시작하는 상대 경로여야 합니다.')
  }

  const params = new URLSearchParams()
  for (const [key, value] of Object.entries(query ?? {})) {
    if (value === null || value === undefined) continue
    if (!['string', 'number', 'boolean'].includes(typeof value)) {
      throw new TypeError('조회 조건은 문자열, 숫자 또는 불리언이어야 합니다.')
    }
    params.set(key, String(value))
  }

  const search = params.toString()
  return API_BASE_URL + path + (search ? '?' + search : '')
}

function errorFromResponse(response, payload) {
  return new ApiError({
    status: response.status,
    code: typeof payload?.code === 'string' ? payload.code : 'HTTP_' + response.status,
    message: typeof payload?.message === 'string' ? payload.message : 'API 요청에 실패했습니다. (HTTP ' + response.status + ')',
    data: payload?.data ?? null,
  })
}

async function send(path, { method = 'GET', body, query, signal, token } = {}) {
  const url = makeUrl(path, query)
  const headers = { Accept: 'application/json' }

  if (body !== undefined) headers['Content-Type'] = 'application/json; charset=utf-8'
  if (token) headers['X-CSRF-Token'] = token

  const options = {
    method,
    credentials: 'same-origin',
    cache: 'no-store',
    headers,
    signal,
  }
  if (body !== undefined) options.body = JSON.stringify(body)

  let response
  let text
  try {
    response = await fetch(url, options)
    text = await response.text()
  } catch (cause) {
    if (cause?.name === 'AbortError' || signal?.aborted) throw cause
    throw new ApiError({
      code: 'NETWORK_ERROR',
      message: '서버에 연결할 수 없습니다. 연결 상태를 확인해 주세요.',
      cause,
    })
  }

  let payload
  try {
    payload = JSON.parse(text)
  } catch {
    if (!response.ok) throw errorFromResponse(response, null)
    throw new ApiError({
      status: response.status,
      code: 'INVALID_RESPONSE',
      message: '서버 응답 형식이 올바르지 않습니다.',
    })
  }

  if (!response.ok) throw errorFromResponse(response, payload)
  if (!payload || typeof payload !== 'object' || typeof payload.success !== 'boolean') {
    throw new ApiError({
      status: response.status,
      code: 'INVALID_RESPONSE',
      message: '서버 응답 형식이 올바르지 않습니다.',
    })
  }
  if (payload.success !== true) {
    throw new ApiError({
      status: response.status,
      code: payload.code || 'API_ERROR',
      message: payload.message || 'API 요청에 실패했습니다.',
      data: payload.data ?? null,
    })
  }

  // PHP 공통 응답 {success, code, message, data, timestamp}를 그대로 반환한다.
  return payload
}

/**
 * CSRF 토큰은 메모리에만 저장한다.
 * 최초 쓰기 요청 또는 세션 변경 뒤 필요할 때 발급한다.
 * 동시에 여러 쓰기 요청이 발생해도 토큰 발급 요청 하나를 공유한다.
 */
export async function getCsrfToken() {
  if (csrfToken) return csrfToken
  if (csrfPending) return csrfPending

  const generation = csrfGeneration
  const request = send('/auth/csrf')
    .then(response => {
      if (csrfGeneration !== generation) {
        throw new ApiError({ code: 'SESSION_CHANGED', message: '세션이 변경되었습니다. 다시 시도해 주세요.' })
      }

      const token = response.data?.csrfToken
      if (typeof token !== 'string' || token.trim() === '') {
        throw new ApiError({
          code: 'INVALID_CSRF_TOKEN',
          message: '보안 토큰을 발급받지 못했습니다.',
        })
      }

      csrfToken = token
      return token
    })

  csrfPending = request
  try {
    return await request
  } finally {
    if (csrfPending === request) csrfPending = null
  }
}

/**
 * 업무 공통 API 호출.
 * 쓰기 요청은 자동 재시도하지 않는다(중복 거래·등록 방지).
 */
export async function apiRequest(path, { method = 'GET', body, query, signal } = {}) {
  const httpMethod = method.toUpperCase()
  if (!ALLOWED_METHODS.has(httpMethod)) throw new TypeError('지원하지 않는 HTTP 메서드입니다.')
  if (httpMethod === 'GET' && body !== undefined) throw new TypeError('GET에는 요청 body를 사용할 수 없습니다.')

  try {
    const token = WRITE_METHODS.has(httpMethod) ? await getCsrfToken() : undefined
    return await send(path, { method: httpMethod, body, query, signal, token })
  } catch (error) {
    if (error instanceof ApiError) {
      if (error.status === 401 || error.status === 403) clearCsrfToken()
      if (error.status === 401 && path !== '/auth/login') notifyUnauthorized(error)
    }
    throw error
  }
}
