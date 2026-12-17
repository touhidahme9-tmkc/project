import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Plus } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { useToast } from '@/contexts/ToastContext';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, Input, Select, Skeleton } from '@/components/ui';

export function AcademicsPage() {
  const { toast } = useToast();
  const qc = useQueryClient();
  const [courseForm, setCourseForm] = useState({ name: '', code: '' });
  const [subjectForm, setSubjectForm] = useState({ name: '', code: '', course_id: '' });
  const [batchForm, setBatchForm] = useState({ name: '', code: '' });

  const { data, isLoading } = useQuery({
    queryKey: ['academics-overview'],
    queryFn: async () => (await api.get<ApiResponse<any>>('/academics/overview')).data.data,
  });

  const addCourse = async (e: React.FormEvent) => {
    e.preventDefault();
    await api.post('/academics/courses', courseForm);
    toast('Course added.', 'success');
    setCourseForm({ name: '', code: '' });
    qc.invalidateQueries({ queryKey: ['academics-overview'] });
  };

  const addSubject = async (e: React.FormEvent) => {
    e.preventDefault();
    await api.post('/academics/subjects', { ...subjectForm, course_id: subjectForm.course_id || null });
    toast('Subject added.', 'success');
    setSubjectForm({ name: '', code: '', course_id: '' });
    qc.invalidateQueries({ queryKey: ['academics-overview'] });
  };

  const addBatch = async (e: React.FormEvent) => {
    e.preventDefault();
    await api.post('/academics/batches', batchForm);
    toast('Batch added.', 'success');
    setBatchForm({ name: '', code: '' });
    qc.invalidateQueries({ queryKey: ['academics-overview'] });
  };

  return (
    <AppShell title="Academic Management">
      {isLoading ? (
        <Skeleton className="h-64" />
      ) : (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <Card className="p-5 space-y-4">
            <h3 className="font-semibold">Courses ({data?.courses?.length || 0})</h3>
            <form onSubmit={addCourse} className="flex gap-2">
              <Input required placeholder="Course name" value={courseForm.name} onChange={(e) => setCourseForm({ ...courseForm, name: e.target.value })} />
              <Input required placeholder="Code" className="w-24" value={courseForm.code} onChange={(e) => setCourseForm({ ...courseForm, code: e.target.value })} />
              <Button type="submit" size="sm"><Plus className="h-4 w-4" /></Button>
            </form>
            <div className="space-y-2">
              {data?.courses?.map((c: any) => (
                <div key={c.id} className="p-3 rounded-lg border border-slate-200 dark:border-slate-800 flex justify-between text-sm">
                  <span className="font-medium">{c.name}</span>
                  <Badge tone="indigo">{c.code}</Badge>
                </div>
              ))}
            </div>
          </Card>

          <Card className="p-5 space-y-4">
            <h3 className="font-semibold">Subjects ({data?.subjects?.length || 0})</h3>
            <form onSubmit={addSubject} className="space-y-2">
              <div className="flex gap-2">
                <Input required placeholder="Subject name" value={subjectForm.name} onChange={(e) => setSubjectForm({ ...subjectForm, name: e.target.value })} />
                <Input required placeholder="Code" className="w-24" value={subjectForm.code} onChange={(e) => setSubjectForm({ ...subjectForm, code: e.target.value })} />
              </div>
              <div className="flex gap-2">
                <Select value={subjectForm.course_id} onChange={(e) => setSubjectForm({ ...subjectForm, course_id: e.target.value })}>
                  <option value="">Optional Course...</option>
                  {data?.courses?.map((c: any) => <option key={c.id} value={c.id}>{c.name}</option>)}
                </Select>
                <Button type="submit" size="sm">Add</Button>
              </div>
            </form>
            <div className="space-y-2">
              {data?.subjects?.map((s: any) => (
                <div key={s.id} className="p-3 rounded-lg border border-slate-200 dark:border-slate-800 flex justify-between text-sm">
                  <div>
                    <p className="font-medium">{s.name}</p>
                    <p className="text-xs text-slate-500">{s.chapters?.length || 0} chapters</p>
                  </div>
                  <Badge tone="sky">{s.code}</Badge>
                </div>
              ))}
            </div>
          </Card>

          <Card className="p-5 space-y-4">
            <h3 className="font-semibold">Batches ({data?.batches?.length || 0})</h3>
            <form onSubmit={addBatch} className="flex gap-2">
              <Input required placeholder="Batch name" value={batchForm.name} onChange={(e) => setBatchForm({ ...batchForm, name: e.target.value })} />
              <Input placeholder="Code" className="w-24" value={batchForm.code} onChange={(e) => setBatchForm({ ...batchForm, code: e.target.value })} />
              <Button type="submit" size="sm"><Plus className="h-4 w-4" /></Button>
            </form>
            <div className="space-y-2">
              {data?.batches?.map((b: any) => (
                <div key={b.id} className="p-3 rounded-lg border border-slate-200 dark:border-slate-800 flex justify-between text-sm">
                  <span className="font-medium">{b.name}</span>
                  <Badge tone="green">{b.code || 'Batch'}</Badge>
                </div>
              ))}
            </div>
          </Card>
        </div>
      )}
    </AppShell>
  );
}
