import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { GraduationCap, ShieldCheck } from 'lucide-react';
import { useAuth } from '@/contexts/AuthContext';
import { useToast } from '@/contexts/ToastContext';
import { Button, Card, Input } from '@/components/ui';

const DEMO_ACCOUNTS = [
  { label: 'Super Admin', email: 'superadmin@exampulse.io', password: 'Password@123' },
  { label: 'Institution Admin', email: 'admin@apex.edu', password: 'Password@123' },
  { label: 'Examiner', email: 'examiner@apex.edu', password: 'Password@123' },
  { label: 'Invigilator', email: 'invigilator@apex.edu', password: 'Password@123' },
  { label: 'Student', email: 'student@apex.edu', password: 'Password@123' },
];

export function LoginPage() {
  const { login } = useAuth();
  const { toast } = useToast();
  const navigate = useNavigate();

  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [otp, setOtp] = useState('');
  const [requires2fa, setRequires2fa] = useState(false);
  const [otpHint, setOtpHint] = useState<string | undefined>();
  const [submitting, setSubmitting] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setSubmitting(true);
    try {
      const res = await login(email, password, requires2fa ? otp : undefined);
      if (res.requires2fa) {
        setRequires2fa(true);
        setOtpHint(res.demoOtpHint);
        toast('Enter the 6-digit 2FA verification code.', 'info');
        return;
      }
      toast('Signed in successfully.', 'success');
      navigate('/');
    } catch (err: any) {
      toast(err?.response?.data?.message || 'Login failed. Check your credentials.', 'error');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="min-h-screen flex items-center justify-center bg-background p-4">
      <div className="w-full max-w-md space-y-6">
        <div className="text-center">
          <div className="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-primary text-white mb-3">
            <GraduationCap className="h-6 w-6" />
          </div>
          <h1 className="text-2xl font-bold tracking-tight">ExamPulse</h1>
          <p className="text-sm text-slate-500 mt-1">Online Examination Management System</p>
        </div>

        <Card className="p-6">
          <form onSubmit={handleSubmit} className="space-y-4">
            <div>
              <label className="block text-sm font-medium mb-1">Email Address</label>
              <Input
                type="email"
                required
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="you@institution.edu"
              />
            </div>

            <div>
              <label className="block text-sm font-medium mb-1">Password</label>
              <Input
                type="password"
                required
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                placeholder="••••••••"
              />
            </div>

            {requires2fa && (
              <div>
                <label className="block text-sm font-medium mb-1">2FA Verification Code</label>
                <Input
                  type="text"
                  required
                  value={otp}
                  onChange={(e) => setOtp(e.target.value)}
                  placeholder="6-digit OTP"
                />
                {otpHint && <p className="text-xs text-primary mt-1">Local dev OTP: {otpHint}</p>}
              </div>
            )}

            <Button type="submit" className="w-full" disabled={submitting}>
              {submitting ? 'Signing in...' : requires2fa ? 'Verify & Sign In' : 'Sign In'}
            </Button>
          </form>

          <div className="mt-4 flex items-center justify-between text-xs text-slate-500">
            <Link to="/register" className="text-primary hover:underline font-medium">
              Student Registration
            </Link>
            <Link to="/verify-certificate" className="inline-flex items-center gap-1 hover:underline">
              <ShieldCheck className="h-3.5 w-3.5" /> Verify Certificate
            </Link>
          </div>
        </Card>

        <Card className="p-4">
          <p className="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Demo Accounts (Quick Fill)</p>
          <div className="flex flex-wrap gap-1.5">
            {DEMO_ACCOUNTS.map((acc) => (
              <button
                key={acc.email}
                type="button"
                onClick={() => {
                  setEmail(acc.email);
                  setPassword(acc.password);
                }}
                className="text-xs px-2.5 py-1 rounded-md border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800"
              >
                {acc.label}
              </button>
            ))}
          </div>
        </Card>
      </div>
    </div>
  );
}
