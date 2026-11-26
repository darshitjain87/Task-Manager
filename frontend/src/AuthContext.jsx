import { createContext, useContext, useEffect, useState } from 'react';
import * as api from './api';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    api.getMe()
      .then(setUser)
      .catch(() => setUser(null))
      .finally(() => setLoading(false));
  }, []);

  const value = {
    user,
    loading,
    isAdmin: user?.role === 'admin',
    login: async (email, password) => setUser(await api.login(email, password)),
    register: async (email, password) => {
      await api.register(email, password);
      setUser(await api.login(email, password));
    },
    logout: async () => {
      try { await api.logout(); } catch { /* session is cleared locally either way */ }
      setUser(null);
    },
    expireSession: () => setUser(null),
  };

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export const useAuth = () => useContext(AuthContext);