import React, { createContext, useContext, useEffect, useState } from 'react';
import { api, ApiResponse } from '@/lib/api';
import { User } from '@/types';

interface AuthContextValue {
  user: User | null;
  loading: boolean;
  login: (email: string, password: string, otp?: string) => Promise<{ requires2fa?: boolean; demoOtpHint?: string }>;
  register: (payload: Record<string, string>) => Promise<void>;
  logout: () => Promise<void>;
  refreshUser: () => Promise<void>;
  hasPermission: (slug: string) => boolean;
  hasRole: (slug: string) => boolean;
}

const AuthContext = createContext<AuthContextValue | null>(null);

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [loading, setLoading] = useState(true);

  const refreshUser = async () => {
    const token = localStorage.getItem('oems_token');
    if (!token) {
      setUser(null);
      setLoading(false);
      return;
    }
    try {
      const res = await api.get<ApiResponse<User>>('/auth/me');
      setUser(res.data.data);
    } catch {
      localStorage.removeItem('oems_token');
      setUser(null);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    refreshUser();
  }, []);

  const login = async (email: string, password: string, otp?: string) => {
    const res = await api.post<ApiResponse<{ token?: string; user?: User; requires_2fa?: boolean; demo_otp_hint?: string }>>(
      '/auth/login',
      { email, password, otp }
    );
    const data = res.data.data;
    if (data.requires_2fa) {
      return { requires2fa: true, demoOtpHint: data.demo_otp_hint };
    }
    if (data.token && data.user) {
      localStorage.setItem('oems_token', data.token);
      setUser(data.user);
    }
    return {};
  };

  const register = async (payload: Record<string, string>) => {
    const res = await api.post<ApiResponse<{ token: string; user: User }>>('/auth/register', payload);
    localStorage.setItem('oems_token', res.data.data.token);
    setUser(res.data.data.user);
  };

  const logout = async () => {
    try {
      await api.post('/auth/logout');
    } finally {
      localStorage.removeItem('oems_token');
      setUser(null);
    }
  };

  const hasRole = (slug: string) => !!user?.roles?.some((r) => r.slug === slug);
  const hasPermission = (slug: string) => {
    if (!user) return false;
    if (hasRole('super_admin')) return true;
    return user.permissions?.includes(slug) ?? false;
  };

  return (
    <AuthContext.Provider value={{ user, loading, login, register, logout, refreshUser, hasPermission, hasRole }}>
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth must be used inside AuthProvider');
  return ctx;
}
