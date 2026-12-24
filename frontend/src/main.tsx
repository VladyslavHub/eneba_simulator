import { MutationCache, QueryCache, QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter, Route, Routes } from 'react-router'
import { ApiError } from './api/client'
import { setUser } from './auth'
import Layout from './components/Layout.tsx'
import RequireAuth from './components/RequireAuth.tsx'
import AccountPage from './pages/AccountPage.tsx'
import AuthPage from './pages/AuthPage.tsx'
import CartPage from './pages/CartPage.tsx'
import ForgotPasswordPage from './pages/ForgotPasswordPage.tsx'
import HomePage from './pages/HomePage.tsx'
import NotFoundPage from './pages/NotFoundPage.tsx'
import OrderPage from './pages/OrderPage.tsx'
import OrdersPage from './pages/OrdersPage.tsx'
import ProductPage from './pages/ProductPage.tsx'
import ResetPasswordPage from './pages/ResetPasswordPage.tsx'
import StorePage from './pages/StorePage.tsx'
import VerifyEmailPage from './pages/VerifyEmailPage.tsx'
import WishlistPage from './pages/WishlistPage.tsx'
import './index.css'

// A 401 from any request means the session ended, so show the app as signed out.
function onError(error: Error) {
  if (error instanceof ApiError && error.status === 401) setUser(queryClient, null)
}

const queryClient: QueryClient = new QueryClient({
  queryCache: new QueryCache({ onError }),
  mutationCache: new MutationCache({ onError }),
  defaultOptions: {
    queries: {
      // Retry while the server wakes up, but not on 4xx: asking again gives the same answer.
      retry: (failures, error) => !(error instanceof ApiError && error.status < 500) && failures < 3,
    },
  },
})

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <QueryClientProvider client={queryClient}>
      <BrowserRouter>
        <Routes>
          <Route element={<Layout />}>
            <Route path="/" element={<HomePage />} />
            <Route path="/store" element={<StorePage />} />
            <Route path="/product/:slug" element={<ProductPage />} />
            <Route path="/cart" element={<CartPage />} />
            {/* The key makes React start a fresh form when switching between the two. */}
            <Route path="/login" element={<AuthPage key="login" mode="login" />} />
            <Route path="/register" element={<AuthPage key="register" mode="register" />} />
            <Route path="/forgot-password" element={<ForgotPasswordPage />} />
            <Route path="/reset-password" element={<ResetPasswordPage />} />
            <Route path="/verify-email" element={<VerifyEmailPage />} />
            <Route element={<RequireAuth />}>
              <Route path="/account" element={<AccountPage />} />
              <Route path="/wishlist" element={<WishlistPage />} />
              <Route path="/orders" element={<OrdersPage />} />
              <Route path="/orders/:id" element={<OrderPage />} />
            </Route>
            <Route path="*" element={<NotFoundPage />} />
          </Route>
        </Routes>
      </BrowserRouter>
    </QueryClientProvider>
  </StrictMode>,
)
