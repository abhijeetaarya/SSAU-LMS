import React, { useState } from 'react';

export default function ApiFetcher() {
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);

  const baseUrl = document.querySelector('meta[name="base-url"]')?.content || '';

  async function fetchData() {
    setLoading(true);
    setError(null);
    try {
      const res = await fetch(`${baseUrl}/api/demo-data`);
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const json = await res.json();
      setData(json);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  return (
    <div>
      <button
        onClick={fetchData}
        disabled={loading}
        style={{
          padding: '10px 24px',
          border: 'none',
          borderRadius: 6,
          background: '#0d6efd',
          color: '#fff',
          fontSize: 15,
          fontWeight: 600,
          cursor: loading ? 'wait' : 'pointer',
        }}
      >
        {loading ? 'Loading...' : 'Fetch from CI4 API'}
      </button>

      {error && (
        <div style={{ marginTop: 12, padding: 12, background: '#f8d7da', borderRadius: 6, color: '#842029' }}>
          Error: {error}
        </div>
      )}

      {data && (
        <pre style={{
          marginTop: 12,
          padding: 16,
          background: '#212529',
          color: '#0f0',
          borderRadius: 8,
          overflow: 'auto',
          fontSize: 13,
        }}>
          {JSON.stringify(data, null, 2)}
        </pre>
      )}
    </div>
  );
}
