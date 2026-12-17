import { useQuery } from '@tanstack/react-query';
import { Download } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, Skeleton } from '@/components/ui';

export function ReportsPage() {
  const { data, isLoading } = useQuery({
    queryKey: ['reports-summary'],
    queryFn: async () => (await api.get<ApiResponse<any>>('/reports/summary')).data.data,
  });

  const exportCsv = async () => {
    const res = await api.get('/reports/results/export', { responseType: 'blob' });
    const url = URL.createObjectURL(res.data);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'exam_results_report.csv';
    a.click();
    URL.revokeObjectURL(url);
  };

  return (
    <AppShell title="Reports & Analytics">
      <div className="space-y-6">
        <div className="flex justify-end">
          <Button onClick={exportCsv}><Download className="h-4 w-4" /> Export All Results CSV</Button>
        </div>

        {isLoading ? (
          <Skeleton className="h-64" />
        ) : (
          <Card className="p-5 overflow-x-auto">
            <h3 className="font-semibold mb-4">Examination Completion & Pass Summary</h3>
            <table className="w-full text-sm text-left">
              <thead className="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500">
                <tr>
                  <th className="px-4 py-3">Exam</th>
                  <th className="px-4 py-3">Subject</th>
                  <th className="px-4 py-3">Attempts / Submitted</th>
                  <th className="px-4 py-3">Passes</th>
                  <th className="px-4 py-3">Avg %</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-200 dark:divide-slate-800">
                {data?.exam_reports?.map((e: any) => (
                  <tr key={e.id}>
                    <td className="px-4 py-3 font-medium">{e.title}</td>
                    <td className="px-4 py-3">{e.subject?.name || '—'}</td>
                    <td className="px-4 py-3">{e.attempts_count} / {e.submitted_count}</td>
                    <td className="px-4 py-3"><Badge tone="green">{e.pass_count}</Badge></td>
                    <td className="px-4 py-3 font-semibold">{e.results_avg_percentage ? Number(e.results_avg_percentage).toFixed(1) + '%' : '—'}</td>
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
