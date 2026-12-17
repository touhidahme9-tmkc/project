import React, { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from '@/contexts/AuthContext';
import { useToast } from '@/contexts/ToastContext';
import { Button, Card, Input } from '@/components/ui';

export function RegisterPage() {
  const { register } = useAuth();
  const { toast } = useToast();
  const navigate = useNavigate();

  const [form, setForm] = useState({
    institution_code: 'APEX01',
    name: '',
    email: '',
    phone: '',
    roll_number: '',
    admission_number: '',
    password: '',
    password_confirmation: '',
  });
  const [submitting, setSubmitting] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setSubmitting(true);
    try {
      await register(form);
      toast('Registration successful! Welcome to ExamPulse.', 'success');
      navigate('/student/dashboard');
    } catch (err: any) {
      toast(err?.response?.data?.message || 'Registration failed.', 'error');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="min-h-screen flex items-center justify-center bg-background p-4">
      <Card className="w-full max-w-lg p-6">
        <h1 className="text-xl font-bold">Student Registration</h1>
        <p className="text-sm text-slate-500 mt-1 mb-5">Create your student examination account</p>

        <form onSubmit={handleSubmit} className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div className="sm:col-span-2">
            <label className="block text-xs font-medium mb-1">Institution Code</label>
            <Input
              required
              value={form.institution_code}
              onChange={(e) => setForm({ ...form, institution_code: e.target.value.toUpperCase() })}
            />
          </div>
          <div className="sm:col-span-2">
            <label className="block text-xs font-medium mb-1">Full Name</label>
            <Input required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
          </div>
          <div>
            <label className="block text-xs font-medium mb-1">Email</label>
            <Input type="email" required value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
          </div>
          <div>
            <label className="block text-xs font-medium mb-1">Mobile Number</label>
            <Input value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} />
          </div>
          <div>
            <label className="block text-xs font-medium mb-1">Roll Number</label>
            <Input value={form.roll_number} onChange={(e) => setForm({ ...form, roll_number: e.target.value })} />
          </div>
          <div>
            <label className="block text-xs font-medium mb-1">Admission Number</label>
            <Input value={form.admission_number} onChange={(e) => setForm({ ...form, admission_number: e.target.value })} />
          </div>
          <div>
            <label className="block text-xs font-medium mb-1">Password</label>
            <Input type="password" required value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} />
          </div>
          <div>
            <label className="block text-xs font-medium mb-1">Confirm Password</label>
            <Input
              type="password"
              required
              value={form.password_confirmation}
              onChange={(e) => setForm({ ...form, password_confirmation: e.target.value })}
            />
          </div>
          <div className="sm:col-span-2 pt-2">
            <Button type="submit" className="w-full" disabled={submitting}>
              {submitting ? 'Creating Account...' : 'Register'}
            </Button>
          </div>
        </form>

        <p className="text-center text-xs text-slate-500 mt-4">
          Already registered?{' '}
          <Link to="/login" className="text-primary font-medium hover:underline">
            Sign in
          </Link>
        </p>
      </Card>
    </div>
  );
}
