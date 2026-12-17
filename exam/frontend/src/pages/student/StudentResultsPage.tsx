import { useQuery } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import { Download, Eye } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, EmptyState, Skeleton } from '@/components/ui';
import { formatDateTime } from '@/lib/utils';

export function StudentResultsPage() {
  const { data: results, isLoading } = useQuery({
    queryKey: ['student-results'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/student/results')).data.data,
  });

  const downloadPdf = async (id: number, reportNumber: string) => {
    const res = await api.get(`/results/${id}/report-card`, { responseType: 'blob' });
    const url = URL.createObjectURL(res.data);
    const a = document.createElement('a');
    a.href = url;
    a.download = `report-card-${reportNumber}.pdf`;
    a.click();
    URL.revokeObjectURL(url);
  };

  return (
    <AppShell title="My Published Results">
      {isLoading ? (
        <Skeleton className="h-64" />
      ) : !results?.length ? (
        <EmptyState title="No published results yet" description="Your results will appear here once evaluated and published by your institution." />
      ) : (
        <Card className="overflow-x-auto">
          <table className="w-full text-sm text-left">
            <thead className="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500">
              <tr>
                <th className="px-4 py-3">Examination</th>
                <th className="px-4 py-3">Score</th>
                <th className="px-4 py-3">Percentage</th>
                <th className="px-4 py-3">Grade / Rank</th>
                <th className="px-4 py-3">Status</th>
                <th className="px-4 py-3">Published</th>
                <th className="px-4 py-3 text-right">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-200 dark:divide-slate-800">
              {results.map((r) => (
                <tr key={r.id}>
                  <td className="px-4 py-3">
                    <p className="font-medium">{r.exam?.title}</p>
                    <p className="text-xs text-slate-500">{r.exam?.code} • {r.report_number}</p>
                  </td>
                  <td className="px-4 py-3 font-medium">{r.obtained_marks} / {r.total_marks}</td>
                  <td className="px-4 py-3 font-semibold">{r.percentage}%</td>
                  <td className="px-4 py-3">{r.grade} {r.rank ? `(#${r.rank})` : ''}</td>
                  <td className="px-4 py-3">
                    <Badge tone={r.pass_status === 'pass' ? 'green' : 'red'}>{r.pass_status.toUpperCase()}</Badge>
                  </td>
                  <td className="px-4 py-3 text-xs text-slate-500">{formatDateTime(r.published_at)}</td>
                  <td className="px-4 py-3 text-right space-x-2">
                    <Link to={`/student/results/${r.id}`}>
                      <Button size="sm" variant="outline"><Eye className="h-3.5 w-3.5" /> Analytics</Button>
                    </Link>
                    <Button size="sm" onClick={() => downloadPdf(r.id, r.report_number)}>
                      <Download className="h-3.5 w-3.5" /> PDF
                    </Button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </Card>
      )}
    </AppShell>
  );
}
