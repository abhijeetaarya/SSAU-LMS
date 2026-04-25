import React, { useState } from 'react';
import Counter from './components/Counter';
import CardGrid from './components/CardGrid';
import ApiFetcher from './components/ApiFetcher';

export default function App() {
  return (
    <div style={{ maxWidth: 900, margin: '0 auto', padding: 24, fontFamily: 'Inter, sans-serif' }}>
      <h1 style={{ marginBottom: 8 }}>React + Vite + CodeIgniter 4</h1>
      <p style={{ color: '#666', marginBottom: 32 }}>
        This demo page proves React is integrated into the CI4 app.
      </p>

      <section style={{ marginBottom: 32 }}>
        <h2>Counter</h2>
        <Counter />
      </section>

      <section style={{ marginBottom: 32 }}>
        <h2>Feature Cards</h2>
        <CardGrid />
      </section>

      <section style={{ marginBottom: 32 }}>
        <h2>API Integration</h2>
        <ApiFetcher />
      </section>
    </div>
  );
}
