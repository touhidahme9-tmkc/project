import { useQuery } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import { BookOpen, Award, TrendingUp, CheckCircle2, Bell, Clock, Play } from 'lucide-react';
import { ResponsiveContainer, AreaChart, Area, XAxis, YAxis, Tooltip, CartesianGrid } from 'recharts';
import { api, ApiResponse } from '@/lib/api';
import { useAuth } from '@/contexts/AuthContext';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, KpiCard, Skeleton } from '@/components/ui';
import { formatDateTime } from '@/lib/utils';

export function StudentDashboardPage() {
  const { user } = useAuth();
  const { data, isLoading } = useQuery({
    queryKey: ['student-dashboard'],
    queryFn: async () => (await api.get<ApiResponse<any>>('/dashboard/student')).data.data,
  });

  return (
    <AppShell title="Student Dashboard">
      <div className="space-y-6">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <h2 className="text-2xl font-bold tracking-tight">Welcome back, {user?.name}</h2>
            <p className="text-sm text-slate-500">
              {user?.institution?.name} • Student ID: {user?.student?.student_code}
            </p>
          </div>
          <Link to="/student/exams">
            <Button>Browse All Examinations</Button>
          </Link>
        </div>

        {isLoading ? (
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {[1, 2, 3, 4].map((i) => <Skeleton key={i} className="h-28" />)}
          </div>
        ) : (
          <>
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
              <KpiCard label="Completed Exams" value={data?.kpis?.completed_exams ?? 0} icon={<CheckCircle2 className="h-5 w-5" />} tone="indigo" />
              <KpiCard label="Average Score" value={`${data?.kpis?.average_score ?? 0}%`} icon={<TrendingUp className="h-5 w-5" />} tone="sky" />
              <KpiCard label="Pass Percentage" value={`${data?.kpis?.pass_percentage ?? 0}%`} icon={<BookOpen className="h-5 w-5" />} tone="green" />
              <KpiCard
                label="Certificates / Alerts"
                value={`${data?.kpis?.certificates_count ?? 0} / ${data?.kpis?.unread_notifications ?? 0}`}
                sublabel="Issued / Unread"
                icon={<Award className="h-5 w-5" />}
                tone="amber"
              />
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
              <Card className="p-5 lg:col-span-2">
                <div className="flex items-center justify-between mb-4">
                  <h3 className="font-semibold">Performance Trend</h3>
                  <Badge tone="indigo">Published Results</Badge>
                </div>
                {data?.performance_trend?.length ? (
                  <div className="h-64">
                    <ResponsiveContainer width="100%" height="100%">
                      <AreaChart data={data.performance_trend}>
                        <CartesianGrid strokeDasharray="3 3" stroke="#E2E8F0" />
                        <XAxis dataKey="exam" fontSize={12} />
                        <YAxis domain={[0, 100]} fontSize={12} />
                        <Tooltip />
                        <Area type="monotone" dataKey="percentage" stroke="#4F46E5" fill="#EEF2FF" strokeWidth={2} />
                      </AreaChart>
                    </ResponsiveContainer>
                  </div>
                ) : (
                  <div className="h-52 flex items-center justify-center text-sm text-slate-500">
                    Complete an examination and await result publication to view your trend.
                  </div>
                )}
              </Card>

              <Card className="p-5">
                <div className="flex items-center justify-between mb-4">
                  <h3 className="font-semibold">Recent Results</h3>
                  <Link to="/student/results" className="text-xs text-primary hover:underline">View all</Link>
                </div>
                <div className="space-y-3">
                  {data?.recent_results?.length ? (
                    data.recent_results.map((r: any) => (
                      <Link
                        key={r.id}
                        to={`/student/results/${r.id}`}
                        className="block p-3 rounded-lg border border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/50"
                      >
                        <div className="flex items-center justify-between">
                          <span className="text-sm font-medium truncate">{r.exam?.title}</span>
                          <Badge tone={r.pass_status === 'pass' ? 'green' : 'red'}>{r.percentage}%</Badge>
                        </div>
                        <p className="text-xs text-slate-500 mt-1">Grade: {r.grade} • Rank: {r.rank ?? '—'}</p>
                      </Link>
                    ))
                  ) : (
                    <p className="text-sm text-slate-500">No published results yet.</p>
                  )}
                </div>
              </Card>
            </div>

            <Card className="p-5">
              <div className="flex items-center justify-between mb-4">
                <h3 className="font-semibold flex items-center gap-2">
                  <Bell className="h-4 w-4 text-primary" /> Available & Upcoming Examinations
                </h3>
                <Link to="/student/exams" className="text-xs text-primary hover:underline">All Exams</Link>
              </div>
              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                {data?.available_exams?.map((exam: any) => (
                  <div key={exam.id} className="p-4 rounded-xl border border-slate-200 dark:border-slate-800 flex flex-col justify-between gap-3">
                    <div>
                      <div className="flex items-center justify-between gap-2">
                        <Badge tone="sky">{exam.subject?.name || exam.category}</Badge>
                        <span className="text-xs text-slate-500">{exam.duration_minutes} mins</span>
                      </div>
                      <h4 className="font-semibold mt-2">{exam.title}</h4>
                      <p className="text-xs text-slate-500 mt-1 flex items-center gap-1">
                        <Clock className="h-3.5 w-3.5" /> {formatDateTime(exam.starts_at)}
                      </p>
                    </div>
                    <div className="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800">
                      <span className="text-xs font-medium">{exam.exam_questions_count} Qs • {exam.total_marks} Marks</span>
                      <Link to={`/student/exams/${exam.id}/instructions`}>
                        <Button size="sm">
                          <Play className="h-3.5 w-3.5" /> Open
                        </Button>
                      </Link>
                    </div>
                  </div>
                ))}
              </div>
            </Card>
          </>
        )}
      </div>
    </AppShell>
  );
}
