import { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Download, Send } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { useToast } from '@/contexts/ToastContext';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, Select, Skeleton } from '@/components/ui';

export function ResultsAdminPage() {
  const { toast } = useToast();
  const qc = useQueryClient();
  const [selectedExamId, setSelectedExamId] = useState('');

  const { data: exams } = useQuery({
    queryKey: ['admin-exams'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/exams')).data.data,
  });

  const { data: results, isLoading } = useQuery({
    queryKey: ['admin-results', selectedExamId],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/results', { params: { exam_id: selectedExamId || undefined } })).data.data,
  });

  const publishBulk = async () => {
    if (!selectedExamId) {
      toast('Select an examination first to bulk publish.', 'warning');
      return;
    }
    const res = await api.post<ApiResponse<any>>(`/results/exams/${selectedExamId}/publish`);
    toast(res.data.message, 'success');
    qc.invalidateQueries({ queryKey: ['admin-results'] });
  };

  const exportCsv = async () => {
    const res = await api.get('/reports/results/export', { params: { exam_id: selectedExamId || undefined }, responseType: 'blob' });
    const url = URL.createObjectURL(res.data);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'exam_results_report.csv';
    a.click();
    URL.revokeObjectURL(url);
  };

  return (
    <AppShell title="Result Management & Publication">
      <div className="space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <Select value={selectedExamId} onChange={(e) => setSelectedExamId(e.target.value)} className="w-72">
            <option value="">All Examinations</option>
            {exams?.map((e) => <option key={e.id} value={e.id}>{e.title}</option>)}
          </Select>

          <div className="flex gap-2">
            <Button variant="outline" size="sm" onClick={exportCsv}><Download className="h-4 w-4" /> Export CSV</Button>
            <Button size="sm" onClick={publishBulk}><Send className="h-4 w-4" /> Publish Exam Results</Button>
          </div>
        </div>

        {isLoading ? (
          <Skeleton className="h-64" />
        ) : (
          <Card className="overflow-x-auto">
            <table className="w-full text-sm text-left">
              <thead className="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500">
                <tr>
                  <th className="px-4 py-3">Student</th>
                  <th className="px-4 py-3">Exam</th>
                  <th className="px-4 py-3">Marks</th>
                  <th className="px-4 py-3">% / Grade</th>
                  <th className="px-4 py-3">Rank</th>
                  <th className="px-4 py-3">Published</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-200 dark:divide-slate-800">
                {results?.map((r) => (
                  <tr key={r.id}>
                    <td className="px-4 py-3 font-medium">{r.student?.user?.name}</td>
                    <td className="px-4 py-3">{r.exam?.title}</td>
                    <td className="px-4 py-3">{r.obtained_marks} / {r.total_marks}</td>
                    <td className="px-4 py-3">{r.percentage}% ({r.grade})</td>
                    <td className="px-4 py-3">#{r.rank ?? '—'}</td>
                    <td className="px-4 py-3">
                      <Badge tone={r.is_published ? 'green' : 'amber'}>{r.is_published ? 'Published' : 'Pending'}</Badge>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </Card>
        )}
      </div>
    </AppShell>
  );
}
