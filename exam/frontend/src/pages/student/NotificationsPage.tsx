import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Bell, CheckCheck } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, EmptyState, Skeleton } from '@/components/ui';
import { formatDateTime } from '@/lib/utils';

export function NotificationsPage() {
  const qc = useQueryClient();
  const { data, isLoading } = useQuery({
    queryKey: ['notifications'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/notifications')).data.data,
  });

  const markAllRead = async () => {
    await api.post('/notifications/read-all');
    qc.invalidateQueries({ queryKey: ['notifications'] });
  };

  return (
    <AppShell title="Notifications">
      <div className="max-w-3xl mx-auto space-y-4">
        <div className="flex justify-end">
          <Button variant="outline" size="sm" onClick={markAllRead}>
            <CheckCheck className="h-4 w-4" /> Mark All Read
          </Button>
        </div>

        {isLoading ? (
          <Skeleton className="h-48" />
        ) : !data?.length ? (
          <EmptyState title="All caught up" description="You have no notifications at this time." />
        ) : (
          <div className="space-y-3">
            {data.map((n) => (
              <Card key={n.id} className="p-4 flex items-start justify-between gap-4">
                <div className="flex items-start gap-3">
                  <Bell className="h-5 w-5 text-primary mt-0.5 shrink-0" />
                  <div>
                    <p className="font-semibold text-sm">{n.title}</p>
                    <p className="text-sm text-slate-600 dark:text-slate-300 mt-0.5">{n.body}</p>
                    <p className="text-xs text-slate-400 mt-1">{formatDateTime(n.created_at)}</p>
                  </div>
                </div>
                {!n.read_at && <Badge tone="indigo">Unread</Badge>}
              </Card>
            ))}
          </div>
        )}
      </div>
    </AppShell>
  );
}
