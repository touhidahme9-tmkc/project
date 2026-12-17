import React, { useEffect, useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { api, ApiResponse } from '@/lib/api';
import { useAuth } from '@/contexts/AuthContext';
import { useToast } from '@/contexts/ToastContext';
import { AppShell } from '@/components/layout/AppShell';
import { Button, Card, Input, Select } from '@/components/ui';

export function SettingsPage() {
  const { user, refreshUser, hasRole } = useAuth();
  const { toast } = useToast();
  const isSuperAdmin = hasRole('super_admin');

  const { data: institutions } = useQuery({
    queryKey: ['institutions-settings-list'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/institutions')).data.data,
    enabled: isSuperAdmin,
  });

  const [selectedInstId, setSelectedInstId] = useState<number | null>(user?.institution_id ?? null);

  useEffect(() => {
    if (!selectedInstId && institutions?.length) {
      setSelectedInstId(institutions[0].id);
    }
  }, [institutions, selectedInstId]);

  const activeInst = isSuperAdmin
    ? institutions?.find((i) => i.id === selectedInstId) || institutions?.[0]
    : user?.institution;

  const [form, setForm] = useState({
    timezone: 'Asia/Kolkata',
    allow_student_registration: true,
    require_admin_2fa: false,
    report_signatory_name: '',
    report_signatory_title: '',
  });

  useEffect(() => {
    if (activeInst?.settings) {
      setForm({
        timezone: activeInst.settings.timezone || 'Asia/Kolkata',
        allow_student_registration: activeInst.settings.allow_student_registration ?? true,
        require_admin_2fa: activeInst.settings.require_admin_2fa ?? false,
        report_signatory_name: activeInst.settings.report_signatory_name || '',
        report_signatory_title: activeInst.settings.report_signatory_title || '',
      });
    }
  }, [activeInst?.id]);

  const save = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!activeInst) return;
    await api.put(`/institutions/${activeInst.id}/settings`, form);
    await refreshUser();
    toast('Institution settings saved.', 'success');
  };

  return (
    <AppShell title="Institution & Platform Settings">
      <div className="max-w-2xl mx-auto space-y-6">
        {isSuperAdmin && institutions && (
          <Card className="p-4">
            <label className="block text-xs font-medium mb-1">Select Institution to Configure</label>
            <Select
              value={activeInst?.id || ''}
              onChange={(e) => setSelectedInstId(Number(e.target.value))}
            >
              {institutions.map((i) => (
                <option key={i.id} value={i.id}>{i.name} ({i.code})</option>
              ))}
            </Select>
          </Card>
        )}

        {activeInst && (
          <Card className="p-6">
            <h3 className="font-semibold text-base mb-4">{activeInst.name} — Configuration</h3>
            <form onSubmit={save} className="space-y-4">
              <div>
                <label className="block text-xs font-medium mb-1">Timezone</label>
                <Input value={form.timezone} onChange={(e) => setForm({ ...form, timezone: e.target.value })} />
              </div>
              <div>
                <label className="block text-xs font-medium mb-1">Report Card Signatory Name</label>
                <Input value={form.report_signatory_name} onChange={(e) => setForm({ ...form, report_signatory_name: e.target.value })} />
              </div>
              <div>
                <label className="block text-xs font-medium mb-1">Report Card Signatory Title</label>
                <Input value={form.report_signatory_title} onChange={(e) => setForm({ ...form, report_signatory_title: e.target.value })} />
              </div>
              <label className="flex items-center gap-2 text-sm">
                <input
                  type="checkbox"
                  checked={form.allow_student_registration}
                  onChange={(e) => setForm({ ...form, allow_student_registration: e.target.checked })}
                  className="h-4 w-4 rounded text-primary"
                />
                <span>Allow Student Self-Registration</span>
              </label>
              <label className="flex items-center gap-2 text-sm">
                <input
                  type="checkbox"
                  checked={form.require_admin_2fa}
                  onChange={(e) => setForm({ ...form, require_admin_2fa: e.target.checked })}
                  className="h-4 w-4 rounded text-primary"
                />
                <span>Require 2FA for Administrators</span>
              </label>
              <Button type="submit">Save Settings</Button>
            </form>
          </Card>
        )}
      </div>
    </AppShell>
  );
}
