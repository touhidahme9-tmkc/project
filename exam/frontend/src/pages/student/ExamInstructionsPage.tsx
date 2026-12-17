import { useState } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { Wifi, WifiOff, ShieldAlert, Play, CheckCircle2 } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { useToast } from '@/contexts/ToastContext';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, Input, Skeleton } from '@/components/ui';

export function ExamInstructionsPage() {
  const { examId } = useParams();
  const navigate = useNavigate();
  const { toast } = useToast();

  const [acknowledged, setAcknowledged] = useState(false);
  const [accessCode, setAccessCode] = useState('');
  const [starting, setStarting] = useState(false);
  const online = navigator.onLine;

  const { data, isLoading } = useQuery({
    queryKey: ['exam-instructions', examId],
    queryFn: async () => (await api.get<ApiResponse<any>>(`/student/exams/${examId}/instructions`)).data.data,
  });

  const handleStart = async () => {
    if (!acknowledged) {
      toast('Please acknowledge the examination instructions before starting.', 'warning');
      return;
    }
    setStarting(true);
    try {
      await api.post(`/student/exams/${examId}/start`, {
        instructions_acknowledged: true,
        access_code: accessCode || undefined,
      });
      navigate(`/student/exams/${examId}/attempt`);
    } catch (err: any) {
      toast(err?.response?.data?.message || 'Unable to start examination.', 'error');
    } finally {
      setStarting(false);
    }
  };

  if (isLoading) {
    return (
      <AppShell title="Examination Instructions">
        <Skeleton className="h-96" />
      </AppShell>
    );
  }

  const exam = data?.exam;

  return (
    <AppShell title="Pre-Examination Instructions">
      <div className="max-w-3xl mx-auto space-y-6">
        <Card className="p-6 space-y-5">
          <div className="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-4">
            <div>
              <Badge tone="indigo">{exam?.subject || exam?.category}</Badge>
              <h2 className="text-xl font-bold mt-2">{exam?.title}</h2>
              <p className="text-xs text-slate-500 mt-1">Exam Code: {exam?.code}</p>
            </div>
            <div className="flex items-center gap-2">
              {online ? (
                <Badge tone="green"><Wifi className="h-3.5 w-3.5 mr-1" /> Connection Ready</Badge>
              ) : (
                <Badge tone="red"><WifiOff className="h-3.5 w-3.5 mr-1" /> Offline</Badge>
              )}
            </div>
          </div>

          <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
            <div className="p-3 rounded-lg bg-slate-50 dark:bg-slate-900">
              <p className="text-xs text-slate-500">Questions</p>
              <p className="text-lg font-bold">{exam?.total_questions}</p>
            </div>
            <div className="p-3 rounded-lg bg-slate-50 dark:bg-slate-900">
              <p className="text-xs text-slate-500">Total Marks</p>
              <p className="text-lg font-bold">{exam?.total_marks}</p>
            </div>
            <div className="p-3 rounded-lg bg-slate-50 dark:bg-slate-900">
              <p className="text-xs text-slate-500">Duration</p>
              <p className="text-lg font-bold">{exam?.duration_minutes} mins</p>
            </div>
            <div className="p-3 rounded-lg bg-slate-50 dark:bg-slate-900">
              <p className="text-xs text-slate-500">Passing %</p>
              <p className="text-lg font-bold">{exam?.passing_percentage}%</p>
            </div>
          </div>

          <div className="space-y-2 text-sm">
            <h3 className="font-semibold">Marking & Navigation Rules</h3>
            <ul className="list-disc pl-5 space-y-1 text-slate-600 dark:text-slate-300">
              <li>Negative Marking: {exam?.settings?.negative_marking_enabled ? 'Enabled as per question marks' : 'Disabled'}</li>
              <li>Backward Navigation: {exam?.settings?.allow_backward_navigation ? 'Allowed' : 'Disabled (Sequential only)'}</li>
              <li>Auto-Submission: {exam?.settings?.auto_submit_on_expiry ? 'Automatic upon timer expiry' : 'Manual'}</li>
              <li>Attempts Used: {data?.attempts_used} / {data?.max_attempts}</li>
            </ul>
          </div>

          {exam?.instructions && (
            <div className="p-4 rounded-lg bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-sm whitespace-pre-line">
              {exam.instructions}
            </div>
          )}

          {exam?.requires_access_code && !data?.active_attempt_id && (
            <div>
              <label className="block text-sm font-medium mb-1">Examination Access Code</label>
              <Input value={accessCode} onChange={(e) => setAccessCode(e.target.value)} placeholder="Enter access code provided by invigilator" />
            </div>
          )}

          {!data?.eligible ? (
            <div className="p-4 rounded-lg bg-red-50 text-red-700 text-sm flex items-center gap-2">
              <ShieldAlert className="h-5 w-5 shrink-0" />
              <span>{data?.ineligible_reason}</span>
            </div>
          ) : (
            <div className="space-y-4 pt-2">
              <label className="flex items-start gap-2.5 text-sm cursor-pointer">
                <input
                  type="checkbox"
                  checked={acknowledged}
                  onChange={(e) => setAcknowledged(e.target.checked)}
                  className="mt-1 h-4 w-4 rounded border-slate-300 text-primary focus:ring-primary"
                />
                <span>I have read and understood all examination instructions, rules, and integrity guidelines.</span>
              </label>

              <div className="flex justify-end gap-3">
                <Button variant="outline" onClick={() => navigate('/student/exams')}>Back</Button>
                <Button onClick={handleStart} disabled={starting || !acknowledged || !online}>
                  {data?.active_attempt_id ? (
                    <><CheckCircle2 className="h-4 w-4" /> Resume Active Attempt</>
                  ) : (
                    <><Play className="h-4 w-4" /> {starting ? 'Starting...' : 'Start Examination'}</>
                  )}
                </Button>
              </div>
            </div>
          )}
        </Card>
      </div>
    </AppShell>
  );
}
