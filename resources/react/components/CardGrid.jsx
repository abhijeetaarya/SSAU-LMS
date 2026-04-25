import React from 'react';

const cards = [
  { title: 'Vite Build', desc: 'Fast HMR in dev, optimised production bundles output to public/assets/react/.' },
  { title: 'CI4 Routing', desc: 'Standard CI4 controller serves the HTML shell; React takes over the #react-root div.' },
  { title: 'API Ready', desc: 'Fetch data from CI4 API routes using standard fetch() — no CORS issues since same origin.' },
];

const cardStyle = {
  flex: '1 1 250px',
  padding: 20,
  borderRadius: 10,
  background: '#f8f9fa',
  border: '1px solid #dee2e6',
};

export default function CardGrid() {
  return (
    <div style={{ display: 'flex', gap: 16, flexWrap: 'wrap' }}>
      {cards.map((c, i) => (
        <div key={i} style={cardStyle}>
          <h4 style={{ marginTop: 0 }}>{c.title}</h4>
          <p style={{ margin: 0, color: '#555', fontSize: 14 }}>{c.desc}</p>
        </div>
      ))}
    </div>
  );
}
