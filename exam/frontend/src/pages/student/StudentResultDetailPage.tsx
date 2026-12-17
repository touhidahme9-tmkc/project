import { useState } from 'react';
import { useParams } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { ResponsiveContainer, PieChart, Pie, Cell, Tooltip } from 'recharts';
import { api, ApiResponse } from '@/lib/api';
import { useToast } from '@/contexts/ToastContext';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, Modal, Skeleton, Textarea } from '@/components/ui';

export function StudentResultDetailPage() {
  const { resultId } = useParams();
  const { toast } = useToast();
  const [reevalOpen, setReevalOpen] = useState(false);
  const [reason, setReason] = useState('');

  const { data, isLoading } = useQuery({
    queryKey: ['result-detail', resultId],
    queryFn: async () => (await api.get<ApiResponse<any>>(`/results/${resultId}`)).data.data,
  });

  const submitReeval = async () => {
    try {
      await api.post(`/results/${resultId}/reevaluate`, { reason });
      toast('Re-evaluation request submitted.', 'success');
      setReevalOpen(false);
      setReason('');
    } catch (err: any) {
      toast(err?.response?.data?.message || 'Failed to submit request.', 'error');
    }
  };

  if (isLoading) return <AppShell title="Result Analytics"><Skeleton className="h-96" /></AppShell>;

  const r = data?.result;
  const chartData = [
    { name: 'Correct', value: r?.correct_count || 0, color: '#16A34A' },
    { name: 'Incorrect', value: r?.incorrect_count || 0, color: '#DC2626' },
    { name: 'Unanswered', value: r?.unanswered_count || 0, color: '#94A3B8' },
  ];

  return (
    <AppShell title="Result Analytics & Review">
      <div className="space-y-6">
        <Card className="p-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
          <div>
            <Badge tone={r?.pass_status === 'pass' ? 'green' : 'red'}>{r?.pass_status?.toUpperCase()}</Badge>
            <h2 className="text-xl font-bold mt-2">{r?.exam?.title}</h2>
            <p className="text-xs text-slate-500 mt-1">Report No: {r?.report_number} • Rank: #{r?.rank ?? '—'} • Percentile: {r?.percentile ?? 0}%</p>
          </div>
          <div className="flex items-center gap-4">
            <div className="text-right">
              <p className="text-2xl font-bold text-primary">{r?.obtained_marks} / {r?.total_marks}</p>
              <p className="text-xs text-slate-500">{r?.percentage}% • Grade {r?.grade}</p>
            </div>
            <Button variant="outline" size="sm" onClick={() => setReevalOpen(true)}>Request Re-evaluation</Button>
          </div>
        </Card>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
          <Card className="p-5">
            <h3 className="font-semibold mb-3">Accuracy Breakdown</h3>
            <div className="h-52">
              <ResponsiveContainer width="100%" height="100%">
                <PieChart>
                  <Pie data={chartData} dataKey="value" nameKey="name" innerRadius={45} outerRadius={75}>
                    {chartData.map((entry, idx) => <Cell key={idx} fill={entry.color} />)}
                  </Pie>
                  <Tooltip />
                </PieChart>
              </ResponsiveContainer>
            </div>
          </Card>

          <Card className="p-5 md:col-span-2 space-y-3">
            <h3 className="font-semibold">Summary & Improvement Insights</h3>
            <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
              <div className="p-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/30"><p className="text-xs text-slate-500">Correct</p><p className="font-bold text-emerald-700">{r?.correct_count}</p></div>
              <div className="p-3 rounded-lg bg-red-50 dark:bg-red-950/30"><p className="text-xs text-slate-500">Incorrect</p><p className="font-bold text-red-700">{r?.incorrect_count}</p></div>
              <div className="p-3 rounded-lg bg-slate-100 dark:bg-slate-800"><p className="text-xs text-slate-500">Unanswered</p><p className="font-bold">{r?.unanswered_count}</p></div>
              <div className="p-3 rounded-lg bg-amber-50 dark:bg-amber-950/30"><p className="text-xs text-slate-500">Negative Marks</p><p className="font-bold text-amber-700">-{r?.negative_marks}</p></div>
            </div>
            <p className="text-sm text-slate-600 dark:text-slate-300">
              {Number(r?.percentage) >= 75
                ? 'Strong performance! Focus on maintaining speed and reviewing edge-case questions.'
                : 'Review incorrect responses below and practice medium/hard difficulty questions in this subject.'}
            </p>
          </Card>
        </div>

        {data?.review_allowed && data?.questions_review?.length > 0 && (
          <Card className="p-6 space-y-4">
            <h3 className="font-semibold">Question-by-Question Answer Review</h3>
            {data.questions_review.map((q: any, idx: number) => (
              <div key={idx} className="p-4 rounded-xl border border-slate-200 dark:border-slate-800 space-y-2">
                <div className="flex items-center justify-between gap-2">
                  <span className="text-xs font-semibold uppercase text-slate-500">Q{idx + 1} • {q.question_type} • {q.difficulty}</span>
                  <Badge tone={q.is_correct ? 'green' : 'amber'}>
                    {q.marks_awarded} / {q.max_marks} Marks
                  </Badge>
                </div>
                <p className="text-sm font-medium">{q.content}</p>
                {q.correct_options?.length > 0 && (
                  <p className="text-xs text-emerald-700 dark:text-emerald-400">
                    Correct Answer: {q.correct_options.join(', ')}
                  </p>
                )}
                {q.explanation && <p className="text-xs text-slate-500">Explanation: {q.explanation}</p>}
                {q.feedback && <p className="text-xs text-indigo-600">Examiner Feedback: {q.feedback}</p>}
              </div>
            ))}
          </Card>
        )}
      </div>

      <Modal open={reevalOpen} onClose={() => setReevalOpen(false)} title="Request Re-evaluation">
        <div className="space-y-4">
          <Textarea value={reason} onChange={(e) => setReason(e.target.value)} placeholder="Describe which question(s) and why you are requesting re-evaluation..." />
          <div className="flex justify-end gap-2">
            <Button variant="outline" onClick={() => setReevalOpen(false)}>Cancel</Button>
            <Button onClick={submitReeval} disabled={!reason.trim()}>Submit Request</Button>
          </div>
        </div>
      </Modal>
    </AppShell>
  );
}
