import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import './styles/tokens.css';
import App from './App.tsx';

// Entry point: mounts the React app into <div id="root"> in index.html.
// StrictMode runs extra checks in development only (e.g. runs effects twice
// to surface missing cleanup); it does nothing in production builds.
createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <App />
  </StrictMode>,
);
