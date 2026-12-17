import { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { api, ApiResponse } from '@/lib/api';
import { useToast } from '@/contexts/ToastContext';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, Skeleton } from '@/components/ui';

export function RolesPage() {
  const { toast } = useToast();
  const qc = useQueryClient();
  const [selectedRoleId, setSelectedRoleId] = useState<number | null>(null);

  const { data: roles, isLoading } = useQuery({
    queryKey: ['roles'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/roles')).data.data,
  });

  const { data: permissions } = useQuery({
    queryKey: ['permissions'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/permissions')).data.data,
  });

  const activeRole = roles?.find((r) => r.id === selectedRoleId) || roles?.[0];
  const activePermIds: number[] = activeRole?.permissions?.map((p: any) => p.id) || [];

  const togglePermission = async (permId: number) => {
    if (!activeRole || activeRole.slug === 'super_admin') return;
    const nextIds = activePermIds.includes(permId)
      ? activePermIds.filter((id) => id !== permId)
      : [...activePermIds, permId];
    try {
      await api.put(`/roles/${activeRole.id}/permissions`, { permission_ids: nextIds });
      toast('Permissions updated.', 'success');
      qc.invalidateQueries({ queryKey: ['roles'] });
    } catch (err: any) {
      toast(err?.response?.data?.message || 'Failed to update permissions.', 'error');
    }
  };

  return (
    <AppShell title="Roles & Granular Permissions">
      {isLoading ? (
        <Skeleton className="h-64" />
      ) : (
        <div className="grid grid-cols-1 lg:grid-cols-4 gap-6">
          <Card className="p-4 space-y-2 h-fit">
            <h3 className="font-semibold text-sm mb-2">System & Custom Roles</h3>
            {roles?.map((r) => (
              <button
                key={r.id}
                onClick={() => setSelectedRoleId(r.id)}
                className={`w-full text-left px-3 py-2 rounded-lg text-sm font-medium flex items-center justify-between ${
                  activeRole?.id === r.id ? 'bg-primary text-white' : 'hover:bg-slate-100 dark:hover:bg-slate-800'
                }`}
              >
                <span>{r.name}</span>
                <Badge tone="slate">{r.permissions?.length || 0}</Badge>
              </button>
            ))}
          </Card>

          <Card className="p-6 lg:col-span-3 space-y-4">
            <div className="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-3">
              <div>
                <h3 className="font-bold text-lg">{activeRole?.name}</h3>
                <p className="text-xs text-slate-500">{activeRole?.description}</p>
              </div>
              {activeRole?.slug === 'super_admin' && <Badge tone="amber">All Permissions Locked</Badge>}
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              {permissions?.map((p) => {
                const checked = activePermIds.includes(p.id);
                return (
                  <label
                    key={p.id}
                    className="flex items-start gap-3 p-3 rounded-lg border border-slate-200 dark:border-slate-800 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/40"
                  >
                    <input
                      type="checkbox"
                      checked={checked}
                      disabled={activeRole?.slug === 'super_admin'}
                      onChange={() => togglePermission(p.id)}
                      className="mt-0.5 h-4 w-4 rounded text-primary"
                    />
                    <div>
                      <p className="text-sm font-medium">{p.name}</p>
                      <p className="text-xs text-slate-500">{p.module} • <code>{p.slug}</code></p>
                    </div>
                  </label>
                );
              })}
            </div>
          </Card>
        </div>
      )}
    </AppShell>
  );
}
