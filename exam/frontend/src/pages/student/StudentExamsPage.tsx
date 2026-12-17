import { useQuery } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import { Clock, Play, RotateCcw, Lock } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, EmptyState, Skeleton } from '@/components/ui';
import { formatDateTime } from '@/lib/utils';

export function StudentExamsPage() {
  const { data: exams, isLoading } = useQuery({
    queryKey: ['student-exams'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/student/exams')).data.data,
  });

  return (
    <AppShell title="My Examinations">
      {isLoading ? (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          {[1, 2, 3].map((i) => <Skeleton key={i} className="h-48" />)}
        </div>
      ) : !exams?.length ? (
        <EmptyState title="No examinations assigned" description="Check back later when your institution schedules an examination for your batch." />
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          {exams.map((exam) => (
            <Card key={exam.id} className="p-5 flex flex-col justify-between gap-4">
              <div>
                <div className="flex items-center justify-between gap-2">
                  <Badge tone="indigo">{exam.subject || exam.category}</Badge>
                  <Badge tone={exam.has_in_progress ? 'amber' : exam.can_start ? 'green' : 'slate'}>
                    {exam.has_in_progress ? 'In Progress' : exam.can_start ? 'Available' : 'Completed / Locked'}
                  </Badge>
                </div>
                <h3 className="font-semibold text-base mt-3">{exam.title}</h3>
                <p className="text-xs text-slate-500 mt-1">Code: {exam.code}</p>

                <div className="mt-3 space-y-1 text-xs text-slate-600 dark:text-slate-400">
                  <p className="flex items-center gap-1.5">
                    <Clock className="h-3.5 w-3.5" /> Window: {formatDateTime(exam.starts_at)} — {formatDateTime(exam.ends_at)}
                  </p>
                  <p>Duration: {exam.duration_minutes} mins • Max Marks: {exam.total_marks} • Questions: {exam.total_questions}</p>
                  <p>Attempts: {exam.attempts_used} / {exam.max_attempts}</p>
                </div>
              </div>

              <div className="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                {exam.has_in_progress ? (
                  <Link to={`/student/exams/${exam.id}/attempt`} className="w-full">
                    <Button className="w-full" variant="secondary">
                      <RotateCcw className="h-4 w-4" /> Resume Examination
                    </Button>
                  </Link>
                ) : exam.can_start ? (
                  <Link to={`/student/exams/${exam.id}/instructions`} className="w-full">
                    <Button className="w-full">
                      <Play className="h-4 w-4" /> View Instructions & Start
                    </Button>
                  </Link>
                ) : (
                  <Button className="w-full" variant="outline" disabled>
                    <Lock className="h-4 w-4" /> {exam.ineligible_reason || 'Attempt Limit Reached'}
                  </Button>
                )}
              </div>
            </Card>
          ))}
        </div>
      )}
    </AppShell>
  );
}
