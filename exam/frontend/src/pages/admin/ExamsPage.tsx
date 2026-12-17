import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import { Plus, MonitorPlay, Send } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { useToast } from '@/contexts/ToastContext';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, Skeleton } from '@/components/ui';
import { formatDateTime } from '@/lib/utils';

export function ExamsPage() {
  const { toast } = useToast();
  const qc = useQueryClient();

  const { data, isLoading } = useQuery({
    queryKey: ['admin-exams'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/exams')).data.data,
  });

  const publishExam = async (id: number) => {
    try {
      await api.post(`/exams/${id}/publish`);
      toast('Examination published.', 'success');
      qc.invalidateQueries({ queryKey: ['admin-exams'] });
    } catch (err: any) {
      toast(err?.response?.data?.message || 'Cannot publish exam.', 'error');
    }
  };

  return (
    <AppShell title="Examinations">
      <div className="space-y-4">
        <div className="flex justify-end">
          <Link to="/admin/exams/create">
            <Button><Plus className="h-4 w-4" /> Create Examination (Wizard)</Button>
          </Link>
        </div>

        {isLoading ? (
          <Skeleton className="h-64" />
        ) : (
          <Card className="overflow-x-auto">
            <table className="w-full text-sm text-left">
              <thead className="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500">
                <tr>
                  <th className="px-4 py-3">Title & Code</th>
                  <th className="px-4 py-3">Category</th>
                  <th className="px-4 py-3">Duration / Marks</th>
                  <th className="px-4 py-3">Schedule</th>
                  <th className="px-4 py-3">Status</th>
                  <th className="px-4 py-3 text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-200 dark:divide-slate-800">
                {data?.map((e) => (
                  <tr key={e.id}>
                    <td className="px-4 py-3">
                      <p className="font-medium">{e.title}</p>
                      <p className="text-xs text-slate-500">{e.code} • {e.exam_questions_count} Qs</p>
                    </td>
                    <td className="px-4 py-3"><Badge tone="sky">{e.category}</Badge></td>
                    <td className="px-4 py-3">{e.duration_minutes} mins • {e.total_marks} Marks</td>
                    <td className="px-4 py-3 text-xs text-slate-500">{formatDateTime(e.starts_at)}</td>
                    <td className="px-4 py-3">
                      <Badge tone={e.status === 'published' ? 'green' : 'amber'}>{e.status}</Badge>
                    </td>
                    <td className="px-4 py-3 text-right space-x-2">
                      {e.status === 'draft' && (
                        <Button size="sm" onClick={() => publishExam(e.id)}>
                          <Send className="h-3.5 w-3.5" /> Publish
                        </Button>
                      )}
                      <Link to={`/admin/monitoring/${e.id}`}>
                        <Button size="sm" variant="outline"><MonitorPlay className="h-3.5 w-3.5" /> Monitor</Button>
                      </Link>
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
