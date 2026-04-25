import React, { useState } from 'react';

export default function Counter() {
  const [count, setCount] = useState(0);

  const btnStyle = {
    padding: '8px 20px',
    margin: '0 6px',
    border: 'none',
    borderRadius: 6,
    cursor: 'pointer',
    fontSize: 16,
    fontWeight: 600,
    color: '#fff',
  };

  return (
    <div style={{ display: 'flex', alignItems: 'center', gap: 12 }}>
      <button
        style={{ ...btnStyle, background: '#dc3545' }}
        onClick={() => setCount(c => c - 1)}
      >
        &minus;
      </button>
      <span style={{ fontSize: 28, fontWeight: 700, minWidth: 60, textAlign: 'center' }}>
        {count}
      </span>
      <button
        style={{ ...btnStyle, background: '#198754' }}
        onClick={() => setCount(c => c + 1)}
      >
        +
      </button>
      <button
        style={{ ...btnStyle, background: '#6c757d' }}
        onClick={() => setCount(0)}
      >
        Reset
      </button>
    </div>
  );
}
