import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { createBrowserRouter, Navigate, RouterProvider } from 'react-router';
import './styles/tokens.css';
import { ApiError } from './api/client';
import { Layout } from './components/Layout';
import { StorePage } from './pages/StorePage';
import { ProductPage } from './pages/ProductPage';
import { NotFoundPage } from './pages/NotFoundPage';

// One cache for all server data (React Query).
const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      staleTime: 30_000, // data counts as fresh for 30 s: no refetch when revisiting a page
      // Retry once for errors that can be temporary (network, 5xx, Render cold
      // start). Never retry 4xx: a 404 or 422 won't change, it only delays the message.
      retry: (failureCount, error) =>
        failureCount < 1 && !(error instanceof ApiError && error.status >= 400 && error.status < 500),
    },
  },
});

// URL -> page. Every route renders inside <Layout> (header + footer).
const router = createBrowserRouter([
  {
    element: <Layout />,
    children: [
      { path: '/', element: <Navigate to="/store" replace /> }, // homepage comes later
      { path: '/store', element: <StorePage /> },
      { path: '/products/:slug', element: <ProductPage /> },
      { path: '*', element: <NotFoundPage /> },
    ],
  },
]);

// Entry point: mounts the React app into <div id="root"> in index.html.
// StrictMode runs extra checks in development only.
createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <QueryClientProvider client={queryClient}>
      <RouterProvider router={router} />
    </QueryClientProvider>
  </StrictMode>,
);
