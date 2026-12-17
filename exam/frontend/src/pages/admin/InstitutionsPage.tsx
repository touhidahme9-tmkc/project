import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Plus } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { useToast } from '@/contexts/ToastContext';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, Input, Modal, Skeleton } from '@/components/ui';

export function InstitutionsPage() {
  const { toast } = useToast();
  const qc = useQueryClient();
  const [open, setOpen] = useState(false);
  const [form, setForm] = useState({ name: '', code: '', email: '', admin_name: '', admin_email: '', admin_password: '' });

  const { data, isLoading } = useQuery({
    queryKey: ['institutions'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/institutions')).data.data,
  });

  const handleCreate = async (e: React.FormEvent) => {
    e.preventDefault();
    try {
      await api.post('/institutions', form);
      toast('Institution created.', 'success');
      setOpen(false);
      qc.invalidateQueries({ queryKey: ['institutions'] });
    } catch (err: any) {
      toast(err?.response?.data?.message || 'Failed to create institution.', 'error');
    }
  };

  const toggleStatus = async (id: number, current: string) => {
    const next = current === 'active' ? 'suspended' : 'active';
    await api.patch(`/institutions/${id}/status`, { status: next });
    toast(`Institution ${next}.`, 'success');
    qc.invalidateQueries({ queryKey: ['institutions'] });
  };

  return (
    <AppShell title="Institutions Management">
      <div className="space-y-4">
        <div className="flex justify-end">
          <Button onClick={() => setOpen(true)}><Plus className="h-4 w-4" /> Add Institution</Button>
        </div>

        {isLoading ? (
          <Skeleton className="h-64" />
        ) : (
          <Card className="overflow-x-auto">
            <table className="w-full text-sm text-left">
              <thead className="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500">
                <tr>
                  <th className="px-4 py-3">Institution</th>
                  <th className="px-4 py-3">Code</th>
                  <th className="px-4 py-3">Plan</th>
                  <th className="px-4 py-3">Users / Students / Exams</th>
                  <th className="px-4 py-3">Status</th>
                  <th className="px-4 py-3 text-right">Action</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-200 dark:divide-slate-800">
                {data?.map((inst) => (
                  <tr key={inst.id}>
                    <td className="px-4 py-3 font-medium">{inst.name}<p className="text-xs text-slate-500">{inst.email}</p></td>
                    <td className="px-4 py-3">{inst.code}</td>
                    <td className="px-4 py-3 uppercase text-xs">{inst.subscription_plan}</td>
                    <td className="px-4 py-3">{inst.users_count} / {inst.students_count} / {inst.exams_count}</td>
                    <td className="px-4 py-3"><Badge tone={inst.status === 'active' ? 'green' : 'red'}>{inst.status}</Badge></td>
                    <td className="px-4 py-3 text-right">
                      <Button size="sm" variant="outline" onClick={() => toggleStatus(inst.id, inst.status)}>
                        {inst.status === 'active' ? 'Suspend' : 'Activate'}
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </Card>
        )}
      </div>

      <Modal open={open} onClose={() => setOpen(false)} title="Create Institution">
        <form onSubmit={handleCreate} className="space-y-3">
          <Input required placeholder="Institution Name" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
          <Input required placeholder="Code (e.g. MIT01)" value={form.code} onChange={(e) => setForm({ ...form, code: e.target.value })} />
          <Input type="email" placeholder="Contact Email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
          <hr className="border-slate-200 dark:border-slate-800" />
          <p className="text-xs font-semibold text-slate-500">Initial Institution Admin (Optional)</p>
          <Input placeholder="Admin Name" value={form.admin_name} onChange={(e) => setForm({ ...form, admin_name: e.target.value })} />
          <Input type="email" placeholder="Admin Email" value={form.admin_email} onChange={(e) => setForm({ ...form, admin_email: e.target.value })} />
          <Input type="password" placeholder="Admin Password" value={form.admin_password} onChange={(e) => setForm({ ...form, admin_password: e.target.value })} />
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setOpen(false)}>Cancel</Button>
            <Button type="submit">Create</Button>
          </div>
        </form>
      </Modal>
    </AppShell>
  );
}
