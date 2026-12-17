import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Plus, Download } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { useToast } from '@/contexts/ToastContext';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, Input, Modal, Select, Skeleton } from '@/components/ui';

export function CertificatesAdminPage() {
  const { toast } = useToast();
  const qc = useQueryClient();
  const [open, setOpen] = useState(false);
  const [form, setForm] = useState({ student_id: '', exam_id: '', type: 'achievement', title: '' });

  const { data: certs, isLoading } = useQuery({
    queryKey: ['admin-certificates'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/certificates')).data.data,
  });

  const { data: students } = useQuery({
    queryKey: ['students-list'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/users', { params: { role: 'student' } })).data.data,
  });

  const { data: exams } = useQuery({
    queryKey: ['admin-exams'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/exams')).data.data,
  });

  const issueCert = async (e: React.FormEvent) => {
    e.preventDefault();
    try {
      await api.post('/certificates', { ...form, student_id: Number(form.student_id), exam_id: form.exam_id ? Number(form.exam_id) : null });
      toast('Certificate issued.', 'success');
      setOpen(false);
      qc.invalidateQueries({ queryKey: ['admin-certificates'] });
    } catch (err: any) {
      toast(err?.response?.data?.message || 'Error issuing certificate.', 'error');
    }
  };

  const downloadCert = async (id: number, code: string) => {
    const res = await api.get(`/certificates/${id}/download`, { responseType: 'blob' });
    const url = URL.createObjectURL(res.data);
    const a = document.createElement('a');
    a.href = url;
    a.download = `certificate-${code}.pdf`;
    a.click();
    URL.revokeObjectURL(url);
  };

  return (
    <AppShell title="Certificate Management">
      <div className="space-y-4">
        <div className="flex justify-end">
          <Button onClick={() => setOpen(true)}><Plus className="h-4 w-4" /> Issue Certificate</Button>
        </div>

        {isLoading ? (
          <Skeleton className="h-64" />
        ) : (
          <Card className="overflow-x-auto">
            <table className="w-full text-sm text-left">
              <thead className="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500">
                <tr>
                  <th className="px-4 py-3">Verification Code</th>
                  <th className="px-4 py-3">Recipient</th>
                  <th className="px-4 py-3">Title & Type</th>
                  <th className="px-4 py-3 text-right">PDF</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-200 dark:divide-slate-800">
                {certs?.map((c) => (
                  <tr key={c.id}>
                    <td className="px-4 py-3 font-mono text-xs">{c.verification_code}</td>
                    <td className="px-4 py-3 font-medium">{c.student?.user?.name}</td>
                    <td className="px-4 py-3">{c.title} <Badge tone="indigo">{c.type}</Badge></td>
                    <td className="px-4 py-3 text-right">
                      <Button size="sm" variant="outline" onClick={() => downloadCert(c.id, c.verification_code)}>
                        <Download className="h-3.5 w-3.5" /> PDF
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </Card>
        )}
      </div>

      <Modal open={open} onClose={() => setOpen(false)} title="Issue Official Certificate">
        <form onSubmit={issueCert} className="space-y-3">
          <Select required value={form.student_id} onChange={(e) => setForm({ ...form, student_id: e.target.value })}>
            <option value="">Select Student...</option>
            {students?.map((u) => u.student && <option key={u.student.id} value={u.student.id}>{u.name} ({u.student.student_code})</option>)}
          </Select>
          <Select value={form.exam_id} onChange={(e) => setForm({ ...form, exam_id: e.target.value })}>
            <option value="">Optional Examination...</option>
            {exams?.map((ex) => <option key={ex.id} value={ex.id}>{ex.title}</option>)}
          </Select>
          <Select value={form.type} onChange={(e) => setForm({ ...form, type: e.target.value })}>
            <option value="completion">Completion</option>
            <option value="achievement">Achievement</option>
            <option value="participation">Participation</option>
            <option value="merit">Merit</option>
            <option value="custom">Custom</option>
          </Select>
          <Input required placeholder="Certificate Title" value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} />
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setOpen(false)}>Cancel</Button>
            <Button type="submit">Issue Certificate</Button>
          </div>
        </form>
      </Modal>
    </AppShell>
  );
}
