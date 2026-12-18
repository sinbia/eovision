// 2026-12-18 API 테스트 결과에서 가져온 UI 전용 예시 데이터.
// 이 파일은 실제 API 데이터와 분리하며 저장/수정 요청을 하지 않는다.
export const demoMonth = '2026년 12월'

export const accounts = [
  { id: '1', name: '현금 지갑', detail: '현금', balance: 585000, color: 'chart-1' },
  { id: '2', name: '주거래 은행', detail: '은행 계좌', balance: 4996500, color: 'chart-2' },
  { id: '3', name: '투자 계좌', detail: '증권', balance: 5000000, color: 'chart-3' },
  { id: '4', name: '가족 공동 계좌', detail: '은행 · 공동 소유', balance: 12000000, color: 'chart-4' },
]

export const transactions = [
  { id: '4', date: '2026-12-17', description: '계좌 간 이체', account: '주거래 은행 → 현금 지갑', type: 'TRANSFER', amount: 500000 },
  { id: '3', date: '2026-12-07', description: '교통비', account: '주거래 은행', type: 'EXPENSE', amount: 3500 },
  { id: '2', date: '2026-12-06', description: '점심 식사', account: '현금 지갑', type: 'EXPENSE', amount: 15000 },
  { id: '1', date: '2026-12-05', description: '월급', account: '주거래 은행', type: 'INCOME', amount: 3000000 },
]

export const transactionLabels = {
  INCOME: '수입',
  EXPENSE: '지출',
  TRANSFER: '이체',
}

export const totalAccountBalance = accounts.reduce((sum, account) => sum + account.balance, 0)
export const totalIncome = transactions.filter(t => t.type === 'INCOME').reduce((s, t) => s + t.amount, 0)
export const totalExpense = transactions.filter(t => t.type === 'EXPENSE').reduce((s, t) => s + t.amount, 0)
export const otherAssetBalance = 0
export const liabilityBalance = 0
export const netWorth = totalAccountBalance + otherAssetBalance - liabilityBalance
