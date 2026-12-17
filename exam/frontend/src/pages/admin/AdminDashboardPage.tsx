import { useQuery } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import { Users, FileText, HelpCircle, CheckSquare, Award, Plus } from 'lucide-react';
import { ResponsiveContainer, BarChart, Bar, XAxis, YAxis, Tooltip, PieChart, Pie, Cell, CartesianGrid } from 'recharts';
import { api, ApiResponse } from '@/lib/api';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, KpiCard, Skeleton } from '@/components/ui';
import { formatDateTime } from '@/lib/utils';

export function AdminDashboardPage() {
  const { data, isLoading } = useQuery({
    queryKey: ['admin-dashboard'],
    queryFn: async () => (await api.get<ApiResponse<any>>('/dashboard/admin')).data.data,
  });

  const k = data?.kpis;

  return (
    <AppShell title="Administration Dashboard">
      <div className="space-y-6">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h2 className="text-2xl font-bold tracking-tight">Overview & Operations</h2>
            <p className="text-sm text-slate-500">Live institutional metrics from MySQL records</p>
          </div>
          <div className="flex flex-wrap gap-2">
            <Link to="/admin/questions"><Button variant="outline" size="sm"><Plus className="h-4 w-4" /> Add Question</Button></Link>
            <Link to="/admin/exams/create"><Button size="sm"><Plus className="h-4 w-4" /> Create Exam</Button></Link>
          </div>
        </div>

        {isLoading ? (
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {[1, 2, 3, 4].map((i) => <Skeleton key={i} className="h-28" />)}
          </div>
        ) : (
          <>
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
              <KpiCard label="Total Students" value={k?.total_students ?? 0} sublabel={`${k?.total_examiners ?? 0} Examiners`} icon={<Users className="h-5 w-5" />} tone="indigo" />
              <KpiCard label="Active / Upcoming Exams" value={`${k?.active_exams ?? 0} / ${k?.upcoming_exams ?? 0}`} sublabel={`${k?.completed_exams ?? 0} Completed`} icon={<FileText className="h-5 w-5" />} tone="sky" />
              <KpiCard label="Question Bank" value={k?.total_questions ?? 0} sublabel="Approved & Draft" icon={<HelpCircle className="h-5 w-5" />} tone="amber" />
              <KpiCard label="Pending Evaluations" value={k?.pending_evaluations ?? 0} sublabel={`Avg Pass: ${k?.avg_pass_percentage ?? 0}%`} icon={<CheckSquare className="h-5 w-5" />} tone="green" />
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
              <Card className="p-5 lg:col-span-2">
                <h3 className="font-semibold mb-4">Subject-Wise Average Performance (%)</h3>
                {data?.subject_performance?.length ? (
                  <div className="h-64">
                    <ResponsiveContainer width="100%" height="100%">
                      <BarChart data={data.subject_performance}>
                        <CartesianGrid strokeDasharray="3 3" stroke="#E2E8F0" />
                        <XAxis dataKey="subject" fontSize={12} />
                        <YAxis domain={[0, 100]} fontSize={12} />
                        <Tooltip />
                        <Bar dataKey="avg_percentage" fill="#4F46E5" radius={[6, 6, 0, 0]} />
                      </BarChart>
                    </ResponsiveContainer>
                  </div>
                ) : (
                  <p className="text-sm text-slate-500 py-16 text-center">No evaluated results yet.</p>
                )}
              </Card>

              <Card className="p-5">
                <h3 className="font-semibold mb-4">Pass vs Fail Distribution</h3>
                <div className="h-64">
                  <ResponsiveContainer width="100%" height="100%">
                    <PieChart>
                      <Pie data={data?.pass_fail_distribution || []} dataKey="value" nameKey="name" innerRadius={45} outerRadius={75}>
                        <Cell fill="#16A34A" />
                        <Cell fill="#DC2626" />
                      </Pie>
                      <Tooltip />
                    </PieChart>
                  </ResponsiveContainer>
                </div>
              </Card>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
              <Card className="p-5">
                <h3 className="font-semibold mb-3">Recent Submissions</h3>
                <div className="space-y-2.5">
                  {data?.recent_submissions?.length ? (
                    data.recent_submissions.map((a: any) => (
                      <div key={a.id} className="flex items-center justify-between p-3 rounded-lg border border-slate-200 dark:border-slate-800 text-sm">
                        <div>
                          <p className="font-medium">{a.student?.user?.name}</p>
                          <p className="text-xs text-slate-500">{a.exam?.title}</p>
                        </div>
                        <Badge tone="green">{a.status}</Badge>
                      </div>
                    ))
                  ) : (
                    <p className="text-sm text-slate-500">No submissions recorded yet.</p>
                  )}
                </div>
              </Card>

              <Card className="p-5">
                <h3 className="font-semibold mb-3">Upcoming & Active Schedule</h3>
                <div className="space-y-2.5">
                  {data?.upcoming_schedule?.map((e: any) => (
                    <div key={e.id} className="flex items-center justify-between p-3 rounded-lg border border-slate-200 dark:border-slate-800 text-sm">
                      <div>
                        <p className="font-medium">{e.title}</p>
                        <p className="text-xs text-slate-500">{e.subject?.name} • {formatDateTime(e.starts_at)}</p>
                      </div>
                      <Link to={`/admin/monitoring/${e.id}`}>
                        <Button size="sm" variant="outline"><Award className="h-3.5 w-3.5" /> Monitor</Button>
                      </Link>
                    </div>
                  ))}
                </div>
              </Card>
            </div>
          </>
        )}
      </div>
    </AppShell>
  );
}
