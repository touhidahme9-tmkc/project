import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Shield, KeyRound, Monitor } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { useAuth } from '@/contexts/AuthContext';
import { useToast } from '@/contexts/ToastContext';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, Input } from '@/components/ui';
import { formatDateTime } from '@/lib/utils';

export function ProfilePage() {
  const { user, refreshUser } = useAuth();
  const { toast } = useToast();
  const qc = useQueryClient();

  const [passwords, setPasswords] = useState({ current_password: '', password: '', password_confirmation: '' });

  const { data: sessions } = useQuery({
    queryKey: ['auth-sessions'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/auth/sessions')).data.data,
  });

  const handlePasswordChange = async (e: React.FormEvent) => {
    e.preventDefault();
    try {
      await api.post('/auth/change-password', passwords);
      toast('Password updated successfully.', 'success');
      setPasswords({ current_password: '', password: '', password_confirmation: '' });
    } catch (err: any) {
      toast(err?.response?.data?.message || 'Failed to update password.', 'error');
    }
  };

  const toggle2fa = async () => {
    await api.post('/auth/2fa/toggle', { enabled: !user?.two_factor_enabled });
    await refreshUser();
    toast('Two-factor authentication updated.', 'success');
  };

  const revokeSession = async (id: number) => {
    await api.delete(`/auth/sessions/${id}`);
    qc.invalidateQueries({ queryKey: ['auth-sessions'] });
    toast('Session revoked.', 'success');
  };

  return (
    <AppShell title="Profile & Security Settings">
      <div className="max-w-3xl mx-auto space-y-6">
        <Card className="p-6 space-y-2">
          <h3 className="font-semibold text-base">Account Information</h3>
          <p className="text-sm"><strong>Name:</strong> {user?.name}</p>
          <p className="text-sm"><strong>Email:</strong> {user?.email}</p>
          <p className="text-sm"><strong>Institution:</strong> {user?.institution?.name || 'Platform Global'}</p>
          <div className="pt-2 flex items-center gap-2">
            <Shield className="h-4 w-4 text-primary" />
            <span className="text-sm">Two-Factor Authentication:</span>
            <Badge tone={user?.two_factor_enabled ? 'green' : 'slate'}>
              {user?.two_factor_enabled ? 'Enabled' : 'Disabled'}
            </Badge>
            <Button size="sm" variant="outline" onClick={toggle2fa}>
              {user?.two_factor_enabled ? 'Disable 2FA' : 'Enable 2FA'}
            </Button>
          </div>
        </Card>

        <Card className="p-6">
          <h3 className="font-semibold text-base flex items-center gap-2 mb-4">
            <KeyRound className="h-4 w-4 text-primary" /> Change Password
          </h3>
          <form onSubmit={handlePasswordChange} className="space-y-3 max-w-md">
            <Input type="password" placeholder="Current password" required value={passwords.current_password} onChange={(e) => setPasswords({ ...passwords, current_password: e.target.value })} />
            <Input type="password" placeholder="New password (min 8 chars)" required value={passwords.password} onChange={(e) => setPasswords({ ...passwords, password: e.target.value })} />
            <Input type="password" placeholder="Confirm new password" required value={passwords.password_confirmation} onChange={(e) => setPasswords({ ...passwords, password_confirmation: e.target.value })} />
            <Button type="submit">Update Password</Button>
          </form>
        </Card>

        <Card className="p-6 space-y-3">
          <h3 className="font-semibold text-base flex items-center gap-2">
            <Monitor className="h-4 w-4 text-primary" /> Active Sessions
          </h3>
          {sessions?.map((s) => (
            <div key={s.id} className="flex items-center justify-between p-3 rounded-lg border border-slate-200 dark:border-slate-800 text-sm">
              <div>
                <p className="font-medium">{s.name} {s.is_current && <Badge tone="green">Current</Badge>}</p>
                <p className="text-xs text-slate-500">Created: {formatDateTime(s.created_at)}</p>
              </div>
              {!s.is_current && (
                <Button size="sm" variant="outline" onClick={() => revokeSession(s.id)}>Revoke</Button>
              )}
            </div>
          ))}
        </Card>
      </div>
    </AppShell>
  );
}
