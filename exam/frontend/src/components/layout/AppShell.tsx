import React, { useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import {
  LayoutDashboard, Building2, Users, Shield, BookOpen, HelpCircle, FileText,
  MonitorPlay, CheckSquare, Award, BarChart3, Bell, Settings, LogOut,
  Menu, X, Sun, Moon, ChevronLeft, ChevronRight, GraduationCap, ClipboardList
} from 'lucide-react';
import { useAuth } from '@/contexts/AuthContext';
import { useTheme } from '@/contexts/ThemeContext';
import { cn } from '@/lib/utils';

interface NavItem {
  label: string;
  to: string;
  icon: React.ReactNode;
  permission?: string;
  roleOnly?: string;
}

export function AppShell({ children, title }: { children: React.ReactNode; title?: string }) {
  const { user, logout, hasPermission, hasRole } = useAuth();
  const { theme, toggleTheme } = useTheme();
  const location = useLocation();
  const navigate = useNavigate();
  const [collapsed, setCollapsed] = useState(false);
  const [mobileOpen, setMobileOpen] = useState(false);

  const isStudent = hasRole('student') && !hasRole('institution_admin') && !hasRole('super_admin');

  const studentNav: NavItem[] = [
    { label: 'Dashboard', to: '/student/dashboard', icon: <LayoutDashboard className="h-4 w-4" /> },
    { label: 'My Examinations', to: '/student/exams', icon: <FileText className="h-4 w-4" /> },
    { label: 'Results & Analytics', to: '/student/results', icon: <BarChart3 className="h-4 w-4" /> },
    { label: 'Certificates', to: '/student/certificates', icon: <Award className="h-4 w-4" /> },
    { label: 'Notifications', to: '/student/notifications', icon: <Bell className="h-4 w-4" /> },
    { label: 'Profile & Security', to: '/student/profile', icon: <Settings className="h-4 w-4" /> },
  ];

  const adminNav: NavItem[] = [
    { label: 'Dashboard', to: '/admin/dashboard', icon: <LayoutDashboard className="h-4 w-4" /> },
    { label: 'Institutions', to: '/admin/institutions', icon: <Building2 className="h-4 w-4" />, permission: 'institutions.manage' },
    { label: 'Users & Students', to: '/admin/users', icon: <Users className="h-4 w-4" />, permission: 'users.manage' },
    { label: 'Roles & Permissions', to: '/admin/roles', icon: <Shield className="h-4 w-4" />, permission: 'roles.manage' },
    { label: 'Academics', to: '/admin/academics', icon: <BookOpen className="h-4 w-4" />, permission: 'academics.manage' },
    { label: 'Question Bank', to: '/admin/questions', icon: <HelpCircle className="h-4 w-4" />, permission: 'questions.view' },
    { label: 'Examinations', to: '/admin/exams', icon: <FileText className="h-4 w-4" />, permission: 'exams.view' },
    { label: 'Live Monitoring', to: '/admin/monitoring', icon: <MonitorPlay className="h-4 w-4" />, permission: 'monitoring.view' },
    { label: 'Evaluations', to: '/admin/evaluations', icon: <CheckSquare className="h-4 w-4" />, permission: 'evaluations.grade' },
    { label: 'Results', to: '/admin/results', icon: <ClipboardList className="h-4 w-4" />, permission: 'results.manage' },
    { label: 'Certificates', to: '/admin/certificates', icon: <Award className="h-4 w-4" />, permission: 'certificates.manage' },
    { label: 'Reports & Analytics', to: '/admin/reports', icon: <BarChart3 className="h-4 w-4" />, permission: 'reports.view' },
    { label: 'Audit Logs', to: '/admin/audit-logs', icon: <Shield className="h-4 w-4" />, permission: 'audit.view' },
    { label: 'Settings', to: '/admin/settings', icon: <Settings className="h-4 w-4" /> },
  ];

  const navItems = isStudent
    ? studentNav
    : adminNav.filter((item) => !item.permission || hasPermission(item.permission));

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  const SidebarContent = () => (
    <div className="flex flex-col h-full">
      <div className="h-16 px-4 flex items-center justify-between border-b border-slate-200 dark:border-slate-800">
        <Link to="/" className="flex items-center gap-2.5 font-heading font-bold text-lg text-primary">
          <GraduationCap className="h-6 w-6 shrink-0" />
          {!collapsed && <span className="truncate">ExamPulse</span>}
        </Link>
        <button
          onClick={() => setCollapsed(!collapsed)}
          className="hidden lg:inline-flex p-1.5 rounded-md hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-500"
          aria-label="Toggle sidebar"
        >
          {collapsed ? <ChevronRight className="h-4 w-4" /> : <ChevronLeft className="h-4 w-4" />}
        </button>
      </div>

      <nav className="flex-1 overflow-y-auto p-3 space-y-1">
        {navItems.map((item) => {
          const active = location.pathname === item.to || location.pathname.startsWith(item.to + '/');
          return (
            <Link
              key={item.to}
              to={item.to}
              onClick={() => setMobileOpen(false)}
              className={cn(
                'flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
                active
                  ? 'bg-primary text-white shadow-sm'
                  : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'
              )}
              title={collapsed ? item.label : undefined}
            >
              {item.icon}
              {!collapsed && <span className="truncate">{item.label}</span>}
            </Link>
          );
        })}
      </nav>

      <div className="p-3 border-t border-slate-200 dark:border-slate-800">
        {!collapsed && (
          <div className="px-3 py-2 mb-2 rounded-lg bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
            <p className="text-xs font-semibold truncate">{user?.name}</p>
            <p className="text-[11px] text-slate-500 truncate">{user?.roles?.[0]?.name}</p>
          </div>
        )}
        <button
          onClick={handleLogout}
          className="w-full flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50 dark:hover:bg-red-950/30 transition-colors"
        >
          <LogOut className="h-4 w-4 shrink-0" />
          {!collapsed && <span>Sign Out</span>}
        </button>
      </div>
    </div>
  );

  return (
    <div className="min-h-screen flex bg-background text-slate-900 dark:text-slate-100">
      {/* Desktop Sidebar */}
      <aside
        className={cn(
          'hidden lg:flex flex-col border-r border-slate-200 dark:border-slate-800 bg-surface transition-all duration-200 shrink-0',
          collapsed ? 'w-[70px]' : 'w-64'
        )}
      >
        <SidebarContent />
      </aside>

      {/* Mobile Drawer */}
      {mobileOpen && (
        <div className="fixed inset-0 z-50 lg:hidden flex">
          <div className="fixed inset-0 bg-slate-900/50" onClick={() => setMobileOpen(false)} />
          <aside className="relative w-64 max-w-full bg-surface border-r border-slate-200 dark:border-slate-800 z-10">
            <button
              onClick={() => setMobileOpen(false)}
              className="absolute top-4 right-3 p-1 rounded-md text-slate-500"
            >
              <X className="h-5 w-5" />
            </button>
            <SidebarContent />
          </aside>
        </div>
      )}

      {/* Main Content */}
      <div className="flex-1 flex flex-col min-w-0">
        <header className="h-16 bg-surface border-b border-slate-200 dark:border-slate-800 px-4 sm:px-6 flex items-center justify-between gap-4 sticky top-0 z-30">
          <div className="flex items-center gap-3">
            <button
              onClick={() => setMobileOpen(true)}
              className="lg:hidden p-2 rounded-lg border border-slate-200 dark:border-slate-700"
              aria-label="Open menu"
            >
              <Menu className="h-4 w-4" />
            </button>
            <h1 className="text-base sm:text-lg font-bold tracking-tight truncate">
              {title || user?.institution?.name || 'ExamPulse Portal'}
            </h1>
          </div>

          <div className="flex items-center gap-2">
            <button
              onClick={toggleTheme}
              className="p-2 rounded-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-800"
              aria-label="Toggle theme"
            >
              {theme === 'dark' ? <Sun className="h-4 w-4 text-amber-400" /> : <Moon className="h-4 w-4 text-slate-600" />}
            </button>
          </div>
        </header>

        <main className="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto">{children}</main>
      </div>
    </div>
  );
}
