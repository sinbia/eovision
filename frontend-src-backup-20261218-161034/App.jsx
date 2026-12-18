
import { useMemo, useState } from 'react';
import './App.css';

const initialTransactions = [
  { id: 1, type: 'expense', category: '식비', title: '점심 식사', date: '12.16', amount: 12000 },
  { id: 2, type: 'expense', category: '교통', title: '교통비', date: '12.16', amount: 3500 },
  { id: 3, type: 'income', category: '사업수입', title: '프로젝트 수입', date: '12.15', amount: 8800000 },
  { id: 4, type: 'expense', category: '생활', title: '생활용품 구매', date: '12.15', amount: 28500 },
];

const navItems = [
  { id: 'home', icon: '⌂', label: '홈' },
  { id: 'transactions', icon: '▤', label: '내역' },
  { id: 'add', icon: '+', label: '등록' },
  { id: 'assets', icon: '◈', label: '자산' },
  { id: 'chronicle', icon: '▦', label: '기록' },
];

const money = (value) =>
  new Intl.NumberFormat('ko-KR').format(value);

function App() {
  const [transactions, setTransactions] = useState(initialTransactions);
  const [activeMenu, setActiveMenu] = useState('home');
  const [showForm, setShowForm] = useState(false);
  const [type, setType] = useState('expense');
  const [amount, setAmount] = useState('');
  const [category, setCategory] = useState('식비');
  const [title, setTitle] = useState('');

  const summary = useMemo(() => {
    const income = transactions
      .filter((item) => item.type === 'income')
      .reduce((sum, item) => sum + item.amount, 0);

    const expense = transactions
      .filter((item) => item.type === 'expense')
      .reduce((sum, item) => sum + item.amount, 0);

    return { income, expense };
  }, [transactions]);

  const openForm = () => {
    setType('expense');
    setAmount('');
    setCategory('식비');
    setTitle('');
    setShowForm(true);
  };

  const handleNavigation = (id) => {
    if (id === 'add') {
      openForm();
      return;
    }
    setActiveMenu(id);
  };

  const handleSave = (event) => {
    event.preventDefault();

    const value = Number(amount.replace(/,/g, ''));

    if (!value || value <= 0) {
      alert('금액을 입력해 주세요.');
      return;
    }

    const now = new Date();

    const newTransaction = {
      id: Date.now(),
      type,
      category,
      title: title.trim() || category,
      date: `${now.getMonth() + 1}.${String(now.getDate()).padStart(2, '0')}`,
      amount: value,
    };

    setTransactions((prev) => [newTransaction, ...prev]);
    setShowForm(false);
    setActiveMenu('home');
  };

  const pageTitle = {
    home: '대시보드',
    transactions: '거래 내역',
    assets: '자산 관리',
    chronicle: 'Chronicle',
  };

  return (
    <div className="app-shell">
      <header className="top-header">
        <div className="brand">
          <div className="brand-mark">E</div>
          <div>
            <div className="brand-name">EOVISION</div>
            <div className="brand-sub">CHRONICLE</div>
          </div>
        </div>
        <button className="icon-button" aria-label="알림">♧</button>
      </header>

      <main className="main-content">
        <div className="page-heading">
          <div>
            <p className="eyebrow">PERSONAL FINANCE</p>
            <h1>{pageTitle[activeMenu] || '대시보드'}</h1>
          </div>
          <span className="today-badge">2026. 12</span>
        </div>

        {activeMenu === 'home' && (
          <Dashboard
            summary={summary}
            transactions={transactions}
            onAdd={openForm}
            onShowAll={() => setActiveMenu('transactions')}
          />
        )}

        {activeMenu === 'transactions' && (
          <TransactionPage transactions={transactions} onAdd={openForm} />
        )}

        {activeMenu === 'assets' && <AssetsPage />}
        {activeMenu === 'chronicle' && <ChroniclePage transactions={transactions} />}
      </main>

      <nav className="bottom-nav">
        {navItems.map((item) => (
          <button
            key={item.id}
            className={`nav-item ${activeMenu === item.id ? 'active' : ''} ${item.id === 'add' ? 'add-nav' : ''}`}
            onClick={() => handleNavigation(item.id)}
          >
            <span className="nav-icon">{item.icon}</span>
            <span>{item.label}</span>
          </button>
        ))}
      </nav>

      {showForm && (
        <div className="modal-backdrop" onClick={() => setShowForm(false)}>
          <section
            className="entry-modal"
            onClick={(event) => event.stopPropagation()}
          >
            <div className="modal-handle" />
            <div className="modal-heading">
              <div>
                <p className="eyebrow">QUICK ENTRY</p>
                <h2>거래 등록</h2>
              </div>
              <button className="close-button" onClick={() => setShowForm(false)}>✕</button>
            </div>

            <form onSubmit={handleSave}>
              <div className="type-selector">
                <button
                  type="button"
                  className={type === 'expense' ? 'selected expense' : ''}
                  onClick={() => {
                    setType('expense');
                    setCategory('식비');
                  }}
                >
                  지출
                </button>
                <button
                  type="button"
                  className={type === 'income' ? 'selected income' : ''}
                  onClick={() => {
                    setType('income');
                    setCategory('사업수입');
                  }}
                >
                  수입
                </button>
              </div>

              <label className="field-label">금액</label>
              <div className="amount-input">
                <span>₩</span>
                <input
                  type="number"
                  inputMode="numeric"
                  placeholder="0"
                  value={amount}
                  onChange={(event) => setAmount(event.target.value)}
                  autoFocus
                  required
                />
              </div>

              <label className="field-label" htmlFor="category">카테고리</label>
              <select
                id="category"
                value={category}
                onChange={(event) => setCategory(event.target.value)}
              >
                {(type === 'expense'
                  ? ['식비', '교통', '생활', '쇼핑', '주거', '의료', '교육', '기타']
                  : ['사업수입', '급여', '이자', '기타']
                ).map((item) => (
                  <option key={item} value={item}>{item}</option>
                ))}
              </select>

              <label className="field-label" htmlFor="title">내용</label>
              <input
                id="title"
                className="text-input"
                placeholder="예: 점심 식사"
                value={title}
                onChange={(event) => setTitle(event.target.value)}
              />

              <button className="save-button" type="submit">거래 저장하기</button>
            </form>
          </section>
        </div>
      )}
    </div>
  );
}

function Dashboard({ summary, transactions, onAdd, onShowAll }) {
  const assets = 188500000;
  const liabilities = 60000000;
  const netWorth = assets - liabilities;

  return (
    <div className="dashboard">
      <section className="networth-card">
        <div className="card-topline">
          <span>MY NET WORTH</span>
          <span className="live-dot">● FINANCIAL STATUS</span>
        </div>
        <div className="networth-value">₩ {money(netWorth)}</div>
        <p className="networth-caption">나의 현재 순자산</p>

        <div className="asset-summary">
          <div>
            <span>총 자산</span>
            <strong>₩ {money(assets)}</strong>
          </div>
          <div>
            <span>총 부채</span>
            <strong>₩ {money(liabilities)}</strong>
          </div>
        </div>
      </section>

      <section className="cashflow-section">
        <div className="section-heading">
          <div>
            <p className="eyebrow">MONTHLY OVERVIEW</p>
            <h2>이번 달 현금 흐름</h2>
          </div>
          <span className="month-label">12월</span>
        </div>

        <div className="cashflow-grid">
          <div className="cashflow-card">
            <span className="flow-label">↗ 수입</span>
            <strong className="income-text">₩ {money(summary.income)}</strong>
          </div>
          <div className="cashflow-card">
            <span className="flow-label">↘ 지출</span>
            <strong className="expense-text">₩ {money(summary.expense)}</strong>
          </div>
        </div>

        <div className="flow-balance">
          <span>이번 달 순현금흐름</span>
          <strong className={summary.income - summary.expense >= 0 ? 'income-text' : 'expense-text'}>
            {summary.income - summary.expense >= 0 ? '+' : '-'}₩ {money(Math.abs(summary.income - summary.expense))}
          </strong>
        </div>
      </section>

      <section className="quick-actions">
        <button onClick={onAdd} className="quick-action-button">
          <span className="quick-icon expense-icon">−</span>
          <span>지출 등록</span>
        </button>
        <button onClick={onAdd} className="quick-action-button" >
          <span className="quick-icon income-icon">＋</span>
          <span>수입 등록</span>
        </button>
      </section>

      <section className="transactions-section">
        <div className="section-heading">
          <div>
            <p className="eyebrow">RECENT ACTIVITY</p>
            <h2>최근 거래 내역</h2>
          </div>
          <button className="text-button" onClick={onShowAll}>전체 보기 →</button>
        </div>

        <div className="transaction-list">
          {transactions.slice(0, 5).map((item) => (
            <TransactionItem key={item.id} item={item} />
          ))}
          {transactions.length === 0 && (
            <div className="empty-state">아직 등록된 거래가 없습니다.</div>
          )}
        </div>
      </section>
    </div>
  );
}

function TransactionItem({ item }) {
  const isIncome = item.type === 'income';

  return (
    <div className="transaction-item">
      <div className={`transaction-icon ${isIncome ? 'income-bg' : 'expense-bg'}`}>
        {isIncome ? '↗' : '↘'}
      </div>
      <div className="transaction-info">
        <strong>{item.title}</strong>
        <span>{item.category} · {item.date}</span>
      </div>
      <strong className={isIncome ? 'income-text' : 'expense-text'}>
        {isIncome ? '+' : '-'}₩ {money(item.amount)}
      </strong>
    </div>
  );
}

function TransactionPage({ transactions, onAdd }) {
  return (
    <section className="sub-page">
      <div className="section-heading">
        <h2>전체 거래</h2>
        <button className="text-button" onClick={onAdd}>＋ 등록</button>
      </div>
      <div className="transaction-list">
        {transactions.map((item) => (
          <TransactionItem key={item.id} item={item} />
        ))}
      </div>
    </section>
  );
}

function AssetsPage() {
  return (
    <section className="placeholder-card">
      <div className="placeholder-icon">◈</div>
      <h2>자산 관리</h2>
      <p>현금, 예금, 주식, 부동산과 부채를<br />한곳에서 관리할 수 있도록 준비 중이야.</p>
      <span>COMING SOON</span>
    </section>
  );
}

function ChroniclePage({ transactions }) {
  return (
    <section className="sub-page">
      <p className="eyebrow">YOUR FINANCIAL HISTORY</p>
      <h2>나의 재무 기록</h2>
      <p className="page-description">거래가 쌓이면 나만의 재무 타임라인이 만들어져.</p>
      {transactions.map((item) => (
        <div className="timeline-item" key={item.id}>
          <span className="timeline-dot" />
          <div>
            <span>{item.date}</span>
            <strong>{item.title}</strong>
            <p>{item.category} · ₩ {money(item.amount)}</p>
          </div>
        </div>
      ))}
    </section>
  );
}

export default App;