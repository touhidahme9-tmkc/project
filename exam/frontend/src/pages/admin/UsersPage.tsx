import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Plus, Upload, Download } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { useToast } from '@/contexts/ToastContext';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, Input, Modal, Select, Skeleton } from '@/components/ui';

export function UsersPage() {
  const { toast } = useToast();
  const qc = useQueryClient();
  const [roleFilter, setRoleFilter] = useState('');
  const [search, setSearch] = useState('');
  const [createOpen, setCreateOpen] = useState(false);
  const [importOpen, setImportOpen] = useState(false);
  const [csvFile, setCsvFile] = useState<File | null>(null);
  const [form, setForm] = useState({
    name: '', email: '', phone: '', password: 'Password@123', role_slug: 'student', student_code: '', roll_number: '',
  });

  const { data, isLoading } = useQuery({
    queryKey: ['users', roleFilter, search],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/users', { params: { role: roleFilter || undefined, search: search || undefined } })).data.data,
  });

  const handleCreate = async (e: React.FormEvent) => {
    e.preventDefault();
    try {
      await api.post('/users', form);
      toast('User created successfully.', 'success');
      setCreateOpen(false);
      qc.invalidateQueries({ queryKey: ['users'] });
    } catch (err: any) {
      toast(err?.response?.data?.message || 'Error creating user.', 'error');
    }
  };

  const handleImport = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!csvFile) return;
    const fd = new FormData();
    fd.append('file', csvFile);
    try {
      const res = await api.post<ApiResponse<any>>('/students/import', fd, { headers: { 'Content-Type': 'multipart/form-data' } });
      toast(res.data.message, 'success');
      setImportOpen(false);
      qc.invalidateQueries({ queryKey: ['users'] });
    } catch (err: any) {
      toast(err?.response?.data?.message || 'CSV import failed.', 'error');
    }
  };

  const toggleStatus = async (id: number, current: string) => {
    const status = current === 'active' ? 'suspended' : 'active';
    await api.patch(`/users/${id}/status`, { status });
    toast(`Account ${status}.`, 'success');
    qc.invalidateQueries({ queryKey: ['users'] });
  };

  const exportCsv = async () => {
    const res = await api.get('/students/export', { responseType: 'blob' });
    const url = URL.createObjectURL(res.data);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'students_export.csv';
    a.click();
    URL.revokeObjectURL(url);
  };

  return (
    <AppShell title="Users, Students & Examiners">
      <div className="space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div className="flex flex-wrap gap-2">
            <Input placeholder="Search name or email..." value={search} onChange={(e) => setSearch(e.target.value)} className="w-56" />
            <Select value={roleFilter} onChange={(e) => setRoleFilter(e.target.value)} className="w-44">
              <option value="">All Roles</option>
              <option value="student">Students</option>
              <option value="examiner">Examiners</option>
              <option value="invigilator">Invigilators</option>
              <option value="institution_admin">Institution Admins</option>
            </Select>
          </div>
          <div className="flex flex-wrap gap-2">
            <Button variant="outline" size="sm" onClick={exportCsv}><Download className="h-4 w-4" /> Export CSV</Button>
            <Button variant="outline" size="sm" onClick={() => setImportOpen(true)}><Upload className="h-4 w-4" /> Import Students</Button>
            <Button size="sm" onClick={() => setCreateOpen(true)}><Plus className="h-4 w-4" /> Add User</Button>
          </div>
        </div>

        {isLoading ? (
          <Skeleton className="h-64" />
        ) : (
          <Card className="overflow-x-auto">
            <table className="w-full text-sm text-left">
              <thead className="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500">
                <tr>
                  <th className="px-4 py-3">Name & Email</th>
                  <th className="px-4 py-3">Role</th>
                  <th className="px-4 py-3">Code / Roll</th>
                  <th className="px-4 py-3">Status</th>
                  <th className="px-4 py-3 text-right">Action</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-200 dark:divide-slate-800">
                {data?.map((u) => (
                  <tr key={u.id}>
                    <td className="px-4 py-3">
                      <p className="font-medium">{u.name}</p>
                      <p className="text-xs text-slate-500">{u.email}</p>
                    </td>
                    <td className="px-4 py-3"><Badge tone="indigo">{u.roles?.[0]?.name}</Badge></td>
                    <td className="px-4 py-3 text-xs text-slate-500">
                      {u.student?.student_code || u.examiner?.employee_code || '—'} {u.student?.roll_number ? `(${u.student.roll_number})` : ''}
                    </td>
                    <td className="px-4 py-3"><Badge tone={u.status === 'active' ? 'green' : 'red'}>{u.status}</Badge></td>
                    <td className="px-4 py-3 text-right">
                      <Button size="sm" variant="outline" onClick={() => toggleStatus(u.id, u.status)}>
                        {u.status === 'active' ? 'Suspend' : 'Activate'}
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </Card>
        )}
      </div>

      <Modal open={createOpen} onClose={() => setCreateOpen(false)} title="Create User Account">
        <form onSubmit={handleCreate} className="space-y-3">
          <Select value={form.role_slug} onChange={(e) => setForm({ ...form, role_slug: e.target.value })}>
            <option value="student">Student</option>
            <option value="examiner">Teacher / Examiner</option>
            <option value="invigilator">Invigilator</option>
            <option value="institution_admin">Institution Admin</option>
          </Select>
          <Input required placeholder="Full Name" value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
          <Input required type="email" placeholder="Email Address" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
          <Input placeholder="Phone" value={form.phone} onChange={(e) => setForm({ ...form, phone: e.target.value })} />
          <Input required type="password" placeholder="Password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} />
          {form.role_slug === 'student' && (
            <div className="grid grid-cols-2 gap-2">
              <Input placeholder="Student Code" value={form.student_code} onChange={(e) => setForm({ ...form, student_code: e.target.value })} />
              <Input placeholder="Roll Number" value={form.roll_number} onChange={(e) => setForm({ ...form, roll_number: e.target.value })} />
            </div>
          )}
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setCreateOpen(false)}>Cancel</Button>
            <Button type="submit">Create User</Button>
          </div>
        </form>
      </Modal>

      <Modal open={importOpen} onClose={() => setImportOpen(false)} title="Bulk Student CSV Import">
        <form onSubmit={handleImport} className="space-y-4 text-sm">
          <p className="text-slate-500">Upload a CSV with columns: <code>name, email, phone, student_code, roll_number, admission_number</code></p>
          <Input type="file" accept=".csv,.txt" required onChange={(e) => setCsvFile(e.target.files?.[0] || null)} />
          <div className="flex justify-end gap-2">
            <Button type="button" variant="outline" onClick={() => setImportOpen(false)}>Cancel</Button>
            <Button type="submit">Import CSV</Button>
          </div>
        </form>
      </Modal>
    </AppShell>
  );
}
