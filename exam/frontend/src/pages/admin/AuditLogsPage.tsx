import { useQuery } from '@tanstack/react-query';
import { api, ApiResponse } from '@/lib/api';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Card, Skeleton } from '@/components/ui';
import { formatDateTime } from '@/lib/utils';

export function AuditLogsPage() {
  const { data, isLoading } = useQuery({
    queryKey: ['audit-logs'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/audit-logs')).data.data,
  });

  return (
    <AppShell title="System & Security Audit Logs">
      {isLoading ? (
        <Skeleton className="h-64" />
      ) : (
        <Card className="overflow-x-auto">
          <table className="w-full text-sm text-left">
            <thead className="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500">
              <tr>
                <th className="px-4 py-3">Timestamp</th>
                <th className="px-4 py-3">User</th>
                <th className="px-4 py-3">Action</th>
                <th className="px-4 py-3">IP Address</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-200 dark:divide-slate-800">
              {data?.map((log) => (
                <tr key={log.id}>
                  <td className="px-4 py-3 text-xs text-slate-500">{formatDateTime(log.created_at)}</td>
                  <td className="px-4 py-3 font-medium">{log.user?.name || 'System'}</td>
                  <td className="px-4 py-3"><Badge tone="indigo">{log.action}</Badge></td>
                  <td className="px-4 py-3 font-mono text-xs">{log.ip_address || '—'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </Card>
      )}
    </AppShell>
  );
}
