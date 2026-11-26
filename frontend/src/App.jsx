import { useEffect } from 'react';
import { AuthProvider, useAuth } from './AuthContext';
import { usePath, navigate } from './router';
import AuthForm from './AuthForm';
import Tasks from './Tasks';

function Routes() {
  const { user, loading } = useAuth();
  const path = usePath();
  const isAuthPath = path === '/login' || path === '/register';

  // Where this visitor should be instead, or null if the current path is fine.
  const target = loading
    ? null
    : !user
      ? (isAuthPath ? null : '/login')
      : (path === '/' ? null : '/');

  useEffect(() => {
    if (target) navigate(target, true);
  }, [target]);

  if (loading) return <main><p>Loading…</p></main>;
  if (target) return null;

  if (!user) return <AuthForm mode={path === '/register' ? 'register' : 'login'} />;
  return <Tasks />;
}

export default function App() {
  return (
    <AuthProvider>
      <Routes />
    </AuthProvider>
  );
}