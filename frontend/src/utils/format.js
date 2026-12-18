const wonNumber = new Intl.NumberFormat('ko-KR', {
  minimumFractionDigits: 0,
  maximumFractionDigits: 2,
})

export const formatWon = (value) => wonNumber.format(value) + '원'

export function transactionAmount(transaction) {
  const prefix = transaction.type === 'INCOME' ? '+' : transaction.type === 'EXPENSE' ? '-' : ''
  return prefix + formatWon(transaction.amount)
}
