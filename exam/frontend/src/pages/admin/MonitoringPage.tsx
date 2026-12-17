import { useState } from 'react';
import { useParams, Link } from 'react-router-dom';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Clock, ShieldAlert, StopCircle, RefreshCw } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { useToast } from '@/contexts/ToastContext';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, Input, KpiCard, Modal, Skeleton } from '@/components/ui';
import { formatDuration } from '@/lib/utils';

export function MonitoringPage() {
  const { examId } = useParams();
  const { toast } = useToast();
  const qc = useQueryClient();
  const [search, setSearch] = useState('');
  const [interventionModal, setInterventionModal] = useState<{ attemptId: number; action: string } | null>(null);
  const [reason, setReason] = useState('');
  const [extraMins, setExtraMins] = useState('10');

  const { data: exams } = useQuery({
    queryKey: ['monitoring-exams-list'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/exams')).data.data,
    enabled: !examId,
  });

  const activeExamId = examId || exams?.[0]?.id;

  const { data, isLoading } = useQuery({
    queryKey: ['live-monitoring', activeExamId],
    queryFn: async () => (await api.get<ApiResponse<any>>(`/monitoring/exams/${activeExamId}/live`)).data.data,
    enabled: !!activeExamId,
    refetchInterval: 10000,
  });

  const applyIntervention = async () => {
    if (!interventionModal) return;
    try {
      await api.post(`/monitoring/attempts/${interventionModal.attemptId}/interventions`, {
        action: interventionModal.action,
        extra_minutes: interventionModal.action === 'grant_extra_time' ? Number(extraMins) : undefined,
        reason,
      });
      toast('Intervention applied and audited.', 'success');
      setInterventionModal(null);
      setReason('');
      qc.invalidateQueries({ queryKey: ['live-monitoring', activeExamId] });
    } catch (err: any) {
      toast(err?.response?.data?.message || 'Intervention failed.', 'error');
    }
  };

  const filteredAttempts = (data?.attempts || []).filter((a: any) =>
    !search || a.student_name.toLowerCase().includes(search.toLowerCase()) || (a.roll_number || '').toLowerCase().includes(search.toLowerCase())
  );

  return (
    <AppShell title="Live Examination Monitoring">
      {!activeExamId ? (
        <Skeleton className="h-48" />
      ) : isLoading ? (
        <Skeleton className="h-64" />
      ) : (
        <div className="space-y-6">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 className="text-xl font-bold">{data?.exam?.title}</h2>
              <p className="text-xs text-slate-500">Auto-refreshes every 10s • Code: {data?.exam?.code}</p>
            </div>
            <Link to="/admin/exams"><Button variant="outline" size="sm">Switch Exam</Button></Link>
          </div>

          <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <KpiCard label="Currently Attempting" value={data?.summary?.in_progress ?? 0} icon={<RefreshCw className="h-5 w-5" />} tone="sky" />
            <KpiCard label="Disconnected" value={data?.summary?.disconnected ?? 0} icon={<ShieldAlert className="h-5 w-5" />} tone="amber" />
            <KpiCard label="Submitted" value={data?.summary?.submitted ?? 0} icon={<Clock className="h-5 w-5" />} tone="green" />
            <KpiCard label="Auto-Submitted" value={data?.summary?.auto_submitted ?? 0} icon={<StopCircle className="h-5 w-5" />} tone="red" />
          </div>

          <Card className="p-4 space-y-4">
            <div className="flex items-center justify-between gap-3">
              <h3 className="font-semibold">Live Student Sessions</h3>
              <Input placeholder="Search student or roll..." value={search} onChange={(e) => setSearch(e.target.value)} className="w-60" />
            </div>

            <div className="overflow-x-auto">
              <table className="w-full text-sm text-left">
                <thead className="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500">
                  <tr>
                    <th className="px-4 py-3">Student</th>
                    <th className="px-4 py-3">Connection</th>
                    <th className="px-4 py-3">Answered</th>
                    <th className="px-4 py-3">Remaining</th>
                    <th className="px-4 py-3">Incidents</th>
                    <th className="px-4 py-3">Status</th>
                    <th className="px-4 py-3 text-right">Interventions</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-200 dark:divide-slate-800">
                  {filteredAttempts.map((a: any) => (
                    <tr key={a.attempt_id}>
                      <td className="px-4 py-3 font-medium">{a.student_name}<p className="text-xs text-slate-500">{a.roll_number}</p></td>
                      <td className="px-4 py-3">
                        <Badge tone={a.connection_status === 'online' ? 'green' : a.connection_status === 'disconnected' ? 'amber' : 'slate'}>
                          {a.connection_status}
                        </Badge>
                      </td>
                      <td className="px-4 py-3">{a.answered_count}</td>
                      <td className="px-4 py-3 font-mono">{formatDuration(a.remaining_seconds)}</td>
                      <td className="px-4 py-3"><Badge tone={a.incidents_count > 0 ? 'red' : 'slate'}>{a.incidents_count}</Badge></td>
                      <td className="px-4 py-3"><Badge tone="indigo">{a.status}</Badge></td>
                      <td className="px-4 py-3 text-right space-x-1">
                        {a.status === 'in_progress' && (
                          <>
                            <Button size="sm" variant="outline" onClick={() => setInterventionModal({ attemptId: a.attempt_id, action: 'grant_extra_time' })}>
                              +Time
                            </Button>
                            <Button size="sm" variant="danger" onClick={() => setInterventionModal({ attemptId: a.attempt_id, action: 'force_submit' })}>
                              Force End
                            </Button>
                          </>
                        )}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </Card>
        </div>
      )}

      <Modal open={!!interventionModal} onClose={() => setInterventionModal(null)} title="Authorised Examination Intervention">
        <div className="space-y-3">
          {interventionModal?.action === 'grant_extra_time' && (
            <div>
              <label className="text-xs font-medium">Extra Minutes</label>
              <Input type="number" value={extraMins} onChange={(e) => setExtraMins(e.target.value)} />
            </div>
          )}
          <div>
            <label className="text-xs font-medium">Audit Reason (Required)</label>
            <Input required value={reason} onChange={(e) => setReason(e.target.value)} placeholder="e.g., Network disruption verified by invigilator" />
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button variant="outline" onClick={() => setInterventionModal(null)}>Cancel</Button>
            <Button onClick={applyIntervention} disabled={!reason.trim()}>Confirm Intervention</Button>
          </div>
        </div>
      </Modal>
    </AppShell>
  );
}
