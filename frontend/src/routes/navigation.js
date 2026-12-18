export const menu = [
  { path: '/', label: '대시보드', mobile: '홈' },
  { path: '/transactions', label: '거래 내역', mobile: '거래' },
  { path: '/accounts', label: '계좌 관리', mobile: '계좌' },
  { path: '/assets', label: '자산 관리', mobile: '자산' },
  { path: '/liabilities', label: '부채 관리', mobile: '부채' },
]

export const MOBILE_MEDIA_QUERY = '(max-width: 720px)'

export function getPageTitle(pathname) {
  return menu.find(item => item.path === pathname)?.label ?? '대시보드'
}
