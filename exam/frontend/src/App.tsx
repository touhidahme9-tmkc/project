import React from 'react';
import { BrowserRouter, Navigate, Route, Routes } from 'react-router-dom';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { AuthProvider, useAuth } from '@/contexts/AuthContext';
import { ThemeProvider } from '@/contexts/ThemeContext';
import { ToastProvider } from '@/contexts/ToastContext';

import { LoginPage } from '@/pages/auth/LoginPage';
import { RegisterPage } from '@/pages/auth/RegisterPage';
import { VerifyCertificatePage } from '@/pages/auth/VerifyCertificatePage';

import { StudentDashboardPage } from '@/pages/student/StudentDashboardPage';
import { StudentExamsPage } from '@/pages/student/StudentExamsPage';
import { ExamInstructionsPage } from '@/pages/student/ExamInstructionsPage';
import { CbtExamPage } from '@/pages/student/CbtExamPage';
import { StudentResultsPage } from '@/pages/student/StudentResultsPage';
import { StudentResultDetailPage } from '@/pages/student/StudentResultDetailPage';
import { StudentCertificatesPage } from '@/pages/student/StudentCertificatesPage';
import { NotificationsPage } from '@/pages/student/NotificationsPage';
import { ProfilePage } from '@/pages/student/ProfilePage';

import { AdminDashboardPage } from '@/pages/admin/AdminDashboardPage';
import { InstitutionsPage } from '@/pages/admin/InstitutionsPage';
import { UsersPage } from '@/pages/admin/UsersPage';
import { RolesPage } from '@/pages/admin/RolesPage';
import { AcademicsPage } from '@/pages/admin/AcademicsPage';
import { QuestionBankPage } from '@/pages/admin/QuestionBankPage';
import { ExamsPage } from '@/pages/admin/ExamsPage';
import { ExamWizardPage } from '@/pages/admin/ExamWizardPage';
import { MonitoringPage } from '@/pages/admin/MonitoringPage';
import { EvaluationsPage } from '@/pages/admin/EvaluationsPage';
import { ResultsAdminPage } from '@/pages/admin/ResultsAdminPage';
import { CertificatesAdminPage } from '@/pages/admin/CertificatesAdminPage';
import { ReportsPage } from '@/pages/admin/ReportsPage';
import { AuditLogsPage } from '@/pages/admin/AuditLogsPage';
import { SettingsPage } from '@/pages/admin/SettingsPage';

const queryClient = new QueryClient({
  defaultOptions: { queries: { retry: 1, refetchOnWindowFocus: false } },
});

function RoleRedirect() {
  const { user, loading, hasRole } = useAuth();
  if (loading) return <div className="min-h-screen flex items-center justify-center text-sm">Loading ExamPulse...</div>;
  if (!user) return <Navigate to="/login" replace />;
  if (hasRole('student') && !hasRole('institution_admin') && !hasRole('super_admin')) {
    return <Navigate to="/student/dashboard" replace />;
  }
  if (hasRole('invigilator') && !hasRole('institution_admin') && !hasRole('super_admin')) {
    return <Navigate to="/admin/monitoring" replace />;
  }
  return <Navigate to="/admin/dashboard" replace />;
}

function ProtectedRoute({ children }: { children: React.ReactNode }) {
  const { user, loading } = useAuth();
  if (loading) return <div className="min-h-screen flex items-center justify-center text-sm">Loading...</div>;
  if (!user) return <Navigate to="/login" replace />;
  return <>{children}</>;
}

export default function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <ThemeProvider>
        <ToastProvider>
          <AuthProvider>
            <BrowserRouter>
              <Routes>
                <Route path="/" element={<RoleRedirect />} />
                <Route path="/login" element={<LoginPage />} />
                <Route path="/register" element={<RegisterPage />} />
                <Route path="/verify-certificate" element={<VerifyCertificatePage />} />

                {/* Student Portal */}
                <Route path="/student/dashboard" element={<ProtectedRoute><StudentDashboardPage /></ProtectedRoute>} />
                <Route path="/student/exams" element={<ProtectedRoute><StudentExamsPage /></ProtectedRoute>} />
                <Route path="/student/exams/:examId/instructions" element={<ProtectedRoute><ExamInstructionsPage /></ProtectedRoute>} />
                <Route path="/student/exams/:examId/attempt" element={<ProtectedRoute><CbtExamPage /></ProtectedRoute>} />
                <Route path="/student/results" element={<ProtectedRoute><StudentResultsPage /></ProtectedRoute>} />
                <Route path="/student/results/:resultId" element={<ProtectedRoute><StudentResultDetailPage /></ProtectedRoute>} />
                <Route path="/student/certificates" element={<ProtectedRoute><StudentCertificatesPage /></ProtectedRoute>} />
                <Route path="/student/notifications" element={<ProtectedRoute><NotificationsPage /></ProtectedRoute>} />
                <Route path="/student/profile" element={<ProtectedRoute><ProfilePage /></ProtectedRoute>} />

                {/* Admin / Examiner / Invigilator Portal */}
                <Route path="/admin/dashboard" element={<ProtectedRoute><AdminDashboardPage /></ProtectedRoute>} />
                <Route path="/admin/institutions" element={<ProtectedRoute><InstitutionsPage /></ProtectedRoute>} />
                <Route path="/admin/users" element={<ProtectedRoute><UsersPage /></ProtectedRoute>} />
                <Route path="/admin/roles" element={<ProtectedRoute><RolesPage /></ProtectedRoute>} />
                <Route path="/admin/academics" element={<ProtectedRoute><AcademicsPage /></ProtectedRoute>} />
                <Route path="/admin/questions" element={<ProtectedRoute><QuestionBankPage /></ProtectedRoute>} />
                <Route path="/admin/exams" element={<ProtectedRoute><ExamsPage /></ProtectedRoute>} />
                <Route path="/admin/exams/create" element={<ProtectedRoute><ExamWizardPage /></ProtectedRoute>} />
                <Route path="/admin/monitoring" element={<ProtectedRoute><MonitoringPage /></ProtectedRoute>} />
                <Route path="/admin/monitoring/:examId" element={<ProtectedRoute><MonitoringPage /></ProtectedRoute>} />
                <Route path="/admin/evaluations" element={<ProtectedRoute><EvaluationsPage /></ProtectedRoute>} />
                <Route path="/admin/results" element={<ProtectedRoute><ResultsAdminPage /></ProtectedRoute>} />
                <Route path="/admin/certificates" element={<ProtectedRoute><CertificatesAdminPage /></ProtectedRoute>} />
                <Route path="/admin/reports" element={<ProtectedRoute><ReportsPage /></ProtectedRoute>} />
                <Route path="/admin/audit-logs" element={<ProtectedRoute><AuditLogsPage /></ProtectedRoute>} />
                <Route path="/admin/settings" element={<ProtectedRoute><SettingsPage /></ProtectedRoute>} />
              </Routes>
            </BrowserRouter>
          </AuthProvider>
        </ToastProvider>
      </ThemeProvider>
    </QueryClientProvider>
  );
}
