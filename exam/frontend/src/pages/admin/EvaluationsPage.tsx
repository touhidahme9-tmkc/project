import { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { api, ApiResponse } from '@/lib/api';
import { useToast } from '@/contexts/ToastContext';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, Input, Modal, Skeleton, Textarea } from '@/components/ui';

export function EvaluationsPage() {
  const { toast } = useToast();
  const qc = useQueryClient();
  const [activeAttemptId, setActiveAttemptId] = useState<number | null>(null);
  const [grades, setGrades] = useState<Record<number, { marks_awarded: string; feedback: string }>>({});

  const { data: evaluations, isLoading } = useQuery({
    queryKey: ['evaluations'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/evaluations')).data.data,
  });

  const { data: detail } = useQuery({
    queryKey: ['evaluation-detail', activeAttemptId],
    queryFn: async () => (await api.get<ApiResponse<any>>(`/evaluations/attempts/${activeAttemptId}`)).data.data,
    enabled: !!activeAttemptId,
  });

  const submitGrades = async (complete: boolean) => {
    if (!detail) return;
    const manualDetails = detail.details.filter((d: any) => !d.is_auto_evaluated);
    const payload = manualDetails.map((d: any) => ({
      evaluation_detail_id: d.id,
      marks_awarded: Number(grades[d.id]?.marks_awarded ?? d.marks_awarded ?? 0),
      feedback: grades[d.id]?.feedback ?? d.feedback ?? '',
    }));

    try {
      await api.post(`/evaluations/attempts/${activeAttemptId}/grade`, { grades: payload, complete });
      toast(complete ? 'Evaluation completed & result generated.' : 'Draft saved.', 'success');
      if (complete) setActiveAttemptId(null);
      qc.invalidateQueries({ queryKey: ['evaluations'] });
    } catch (err: any) {
      toast(err?.response?.data?.message || 'Error saving marks.', 'error');
    }
  };

  return (
    <AppShell title="Descriptive Evaluations">
      {isLoading ? (
        <Skeleton className="h-64" />
      ) : (
        <Card className="overflow-x-auto">
          <table className="w-full text-sm text-left">
            <thead className="bg-slate-50 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-xs uppercase text-slate-500">
              <tr>
                <th className="px-4 py-3">Student</th>
                <th className="px-4 py-3">Examination</th>
                <th className="px-4 py-3">Auto Marks</th>
                <th className="px-4 py-3">Manual Marks</th>
                <th className="px-4 py-3">Status</th>
                <th className="px-4 py-3 text-right">Action</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-200 dark:divide-slate-800">
              {evaluations?.map((ev) => (
                <tr key={ev.id}>
                  <td className="px-4 py-3 font-medium">{ev.attempt?.student?.user?.name}</td>
                  <td className="px-4 py-3">{ev.attempt?.exam?.title}</td>
                  <td className="px-4 py-3">{ev.auto_marks}</td>
                  <td className="px-4 py-3">{ev.manual_marks}</td>
                  <td className="px-4 py-3"><Badge tone={ev.status === 'completed' ? 'green' : 'amber'}>{ev.status}</Badge></td>
                  <td className="px-4 py-3 text-right">
                    <Button size="sm" onClick={() => setActiveAttemptId(ev.exam_attempt_id)}>Grade Answers</Button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </Card>
      )}

      <Modal open={!!activeAttemptId} onClose={() => setActiveAttemptId(null)} title="Manual Rubric Evaluation" maxWidth="max-w-3xl">
        <div className="space-y-4">
          {detail?.details?.filter((d: any) => !d.is_auto_evaluated).map((d: any) => {
            const qv = d.attempt_question?.question_version;
            const ans = d.attempt_question?.answer;
            return (
              <div key={d.id} className="p-4 rounded-xl border border-slate-200 dark:border-slate-800 space-y-3">
                <div className="flex justify-between">
                  <span className="font-semibold text-sm">{qv?.title || 'Descriptive Question'}</span>
                  <Badge tone="indigo">Max Marks: {d.max_marks}</Badge>
                </div>
                <p className="text-sm">{qv?.content}</p>
                <div className="p-3 rounded-lg bg-slate-50 dark:bg-slate-900 text-sm">
                  <p className="text-xs font-semibold text-slate-500 mb-1">Student Answer:</p>
                  <p className="whitespace-pre-line">{ans?.answer_text || 'No response submitted.'}</p>
                </div>
                {qv?.model_answer && (
                  <div className="p-3 rounded-lg bg-indigo-50/50 dark:bg-indigo-950/20 text-xs">
                    <strong>Model Answer:</strong> {qv.model_answer}
                  </div>
                )}
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-2">
                  <Input
                    type="number"
                    step="0.25"
                    max={d.max_marks}
                    min={0}
                    placeholder={`Marks (0-${d.max_marks})`}
                    value={grades[d.id]?.marks_awarded ?? d.marks_awarded}
                    onChange={(e) => setGrades({ ...grades, [d.id]: { ...grades[d.id], marks_awarded: e.target.value, feedback: grades[d.id]?.feedback ?? d.feedback ?? '' } })}
                  />
                  <Textarea
                    className="sm:col-span-2 min-h-[40px]"
                    placeholder="Examiner feedback..."
                    value={grades[d.id]?.feedback ?? d.feedback ?? ''}
                    onChange={(e) => setGrades({ ...grades, [d.id]: { ...grades[d.id], marks_awarded: grades[d.id]?.marks_awarded ?? String(d.marks_awarded), feedback: e.target.value } })}
                  />
                </div>
              </div>
            );
          })}
          <div className="flex justify-end gap-2 pt-2">
            <Button variant="outline" onClick={() => submitGrades(false)}>Save Draft</Button>
            <Button onClick={() => submitGrades(true)}>Complete Evaluation</Button>
          </div>
        </div>
      </Modal>
    </AppShell>
  );
}
