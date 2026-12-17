import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { api, ApiResponse } from '@/lib/api';
import { useToast } from '@/contexts/ToastContext';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, Input, Select, Textarea } from '@/components/ui';

const STEPS = ['Basic Info', 'Schedule', 'Question Paper', 'Exam Rules', 'Student Assignment', 'Review & Publish'];

export function ExamWizardPage() {
  const { toast } = useToast();
  const navigate = useNavigate();
  const [step, setStep] = useState(0);
  const [examId, setExamId] = useState<number | null>(null);

  const [basic, setBasic] = useState({
    title: '',
    code: 'EXAM-' + Math.floor(1000 + Math.random() * 9000),
    category: 'class_test',
    subject_id: '',
    description: '',
    instructions: 'Read all instructions carefully before starting.',
  });

  const [schedule, setSchedule] = useState({
    schedule_mode: 'flexible_duration',
    starts_at: new Date().toISOString().slice(0, 16),
    ends_at: new Date(Date.now() + 7 * 86400000).toISOString().slice(0, 16),
    duration_minutes: 60,
    grace_period_minutes: 10,
    timezone: 'Asia/Kolkata',
  });

  const [selectedQuestionIds, setSelectedQuestionIds] = useState<number[]>([]);
  const [rules, setRules] = useState({
    passing_percentage: 40,
    max_attempts: 1,
    negative_marking_enabled: true,
    partial_marking_enabled: false,
    randomize_questions: false,
    randomize_options: false,
    allow_backward_navigation: true,
    require_fullscreen: false,
    auto_submit_on_expiry: true,
    result_visibility: 'manual_publish',
  });

  const [assignedBatchIds, setAssignedBatchIds] = useState<number[]>([]);

  const { data: academics } = useQuery({
    queryKey: ['academics-overview'],
    queryFn: async () => (await api.get<ApiResponse<any>>('/academics/overview')).data.data,
  });

  const { data: questions } = useQuery({
    queryKey: ['questions-for-wizard'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/questions', { params: { status: 'approved', per_page: 50 } })).data.data,
  });

  const saveAndNext = async () => {
    try {
      if (step === 0) {
        if (!examId) {
          const res = await api.post<ApiResponse<any>>('/exams', {
            ...basic,
            subject_id: basic.subject_id || null,
          });
          setExamId(res.data.data.id);
        } else {
          await api.put(`/exams/${examId}`, { ...basic, subject_id: basic.subject_id || null });
        }
      } else if (step === 1 && examId) {
        await api.put(`/exams/${examId}`, schedule);
      } else if (step === 2 && examId) {
        if (selectedQuestionIds.length === 0) {
          toast('Select at least one question or use Auto-Generate.', 'warning');
          return;
        }
        await api.put(`/exams/${examId}/paper`, {
          questions: selectedQuestionIds.map((qId) => {
            const qObj = questions?.find((x) => x.id === qId);
            return {
              question_id: qId,
              marks: Number(qObj?.latest_version?.max_marks || 2),
              negative_marks: Number(qObj?.latest_version?.negative_marks || 0),
              is_compulsory: true,
            };
          }),
        });
      } else if (step === 3 && examId) {
        await api.put(`/exams/${examId}`, { passing_percentage: rules.passing_percentage });
        await api.put(`/exams/${examId}/settings`, rules);
      } else if (step === 4 && examId) {
        await api.put(`/exams/${examId}/assignments`, {
          assignments: assignedBatchIds.map((bId) => ({ assignable_type: 'batch', assignable_id: bId })),
        });
      }
      setStep((s) => Math.min(STEPS.length - 1, s + 1));
    } catch (err: any) {
      toast(err?.response?.data?.message || 'Validation error.', 'error');
    }
  };

  const publishExam = async () => {
    if (!examId) return;
    await api.post(`/exams/${examId}/publish`);
    toast('Examination published successfully!', 'success');
    navigate('/admin/exams');
  };

  return (
    <AppShell title="6-Step Examination Builder">
      <div className="max-w-4xl mx-auto space-y-6">
        <div className="flex flex-wrap gap-2">
          {STEPS.map((label, idx) => (
            <div
              key={label}
              className={`px-3 py-1.5 rounded-lg text-xs font-semibold ${
                idx === step ? 'bg-primary text-white' : idx < step ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-500'
              }`}
            >
              {idx + 1}. {label}
            </div>
          ))}
        </div>

        <Card className="p-6 space-y-4">
          {step === 0 && (
            <div className="space-y-3">
              <h3 className="font-semibold">Step 1: Basic Information</h3>
              <Input required placeholder="Examination Title" value={basic.title} onChange={(e) => setBasic({ ...basic, title: e.target.value })} />
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <Input required placeholder="Exam Code" value={basic.code} onChange={(e) => setBasic({ ...basic, code: e.target.value })} />
                <Select value={basic.category} onChange={(e) => setBasic({ ...basic, category: e.target.value })}>
                  <option value="practice_test">Practice Test</option>
                  <option value="mock_test">Mock Test</option>
                  <option value="class_test">Class Test</option>
                  <option value="semester_exam">Semester Exam</option>
                  <option value="final_exam">Final Exam</option>
                  <option value="certification">Certification</option>
                </Select>
                <Select value={basic.subject_id} onChange={(e) => setBasic({ ...basic, subject_id: e.target.value })}>
                  <option value="">Select Subject...</option>
                  {academics?.subjects?.map((s: any) => <option key={s.id} value={s.id}>{s.name}</option>)}
                </Select>
              </div>
              <Textarea placeholder="Description" value={basic.description} onChange={(e) => setBasic({ ...basic, description: e.target.value })} />
              <Textarea placeholder="Instructions for candidates" value={basic.instructions} onChange={(e) => setBasic({ ...basic, instructions: e.target.value })} />
            </div>
          )}

          {step === 1 && (
            <div className="space-y-3">
              <h3 className="font-semibold">Step 2: Schedule & Duration</h3>
              <Select value={schedule.schedule_mode} onChange={(e) => setSchedule({ ...schedule, schedule_mode: e.target.value })}>
                <option value="flexible_duration">Flexible Duration (Full duration inside window)</option>
                <option value="fixed_window">Fixed Window (Ends strictly at window close)</option>
              </Select>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="text-xs font-medium">Starts At</label>
                  <Input type="datetime-local" value={schedule.starts_at} onChange={(e) => setSchedule({ ...schedule, starts_at: e.target.value })} />
                </div>
                <div>
                  <label className="text-xs font-medium">Ends At</label>
                  <Input type="datetime-local" value={schedule.ends_at} onChange={(e) => setSchedule({ ...schedule, ends_at: e.target.value })} />
                </div>
                <div>
                  <label className="text-xs font-medium">Duration (Minutes)</label>
                  <Input type="number" value={schedule.duration_minutes} onChange={(e) => setSchedule({ ...schedule, duration_minutes: Number(e.target.value) })} />
                </div>
                <div>
                  <label className="text-xs font-medium">Grace Period (Minutes)</label>
                  <Input type="number" value={schedule.grace_period_minutes} onChange={(e) => setSchedule({ ...schedule, grace_period_minutes: Number(e.target.value) })} />
                </div>
              </div>
            </div>
          )}

          {step === 2 && (
            <div className="space-y-3">
              <div className="flex items-center justify-between">
                <h3 className="font-semibold">Step 3: Select Questions ({selectedQuestionIds.length} selected)</h3>
                <Button
                  size="sm"
                  variant="outline"
                  onClick={() => setSelectedQuestionIds((questions || []).map((q) => q.id))}
                >
                  Select All Approved
                </Button>
              </div>
              <div className="max-h-80 overflow-y-auto space-y-2">
                {questions?.map((q) => {
                  const checked = selectedQuestionIds.includes(q.id);
                  return (
                    <label key={q.id} className="flex items-start gap-3 p-3 rounded-lg border border-slate-200 dark:border-slate-800 cursor-pointer">
                      <input
                        type="checkbox"
                        checked={checked}
                        onChange={() =>
                          setSelectedQuestionIds((prev) =>
                            checked ? prev.filter((id) => id !== q.id) : [...prev, q.id]
                          )
                        }
                        className="mt-1 h-4 w-4 rounded text-primary"
                      />
                      <div className="text-sm">
                        <div className="flex gap-2">
                          <Badge tone="indigo">{q.question_type}</Badge>
                          <Badge tone="sky">{q.difficulty}</Badge>
                          <span className="text-xs text-slate-500">+{q.latest_version?.max_marks} Marks</span>
                        </div>
                        <p className="mt-1 font-medium">{q.latest_version?.content}</p>
                      </div>
                    </label>
                  );
                })}
              </div>
            </div>
          )}

          {step === 3 && (
            <div className="space-y-3">
              <h3 className="font-semibold">Step 4: Examination Rules</h3>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="text-xs font-medium">Passing Percentage</label>
                  <Input type="number" value={rules.passing_percentage} onChange={(e) => setRules({ ...rules, passing_percentage: Number(e.target.value) })} />
                </div>
                <div>
                  <label className="text-xs font-medium">Max Attempts</label>
                  <Input type="number" value={rules.max_attempts} onChange={(e) => setRules({ ...rules, max_attempts: Number(e.target.value) })} />
                </div>
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm pt-2">
                {[
                  ['negative_marking_enabled', 'Enable Negative Marking'],
                  ['partial_marking_enabled', 'Enable Partial Marking'],
                  ['randomize_questions', 'Randomize Question Order'],
                  ['randomize_options', 'Randomize Answer Options'],
                  ['allow_backward_navigation', 'Allow Backward Navigation'],
                  ['require_fullscreen', 'Require Fullscreen Mode'],
                  ['auto_submit_on_expiry', 'Auto-Submit on Timer Expiry'],
                ].map(([key, label]) => (
                  <label key={key} className="flex items-center gap-2 cursor-pointer">
                    <input
                      type="checkbox"
                      checked={(rules as any)[key]}
                      onChange={(e) => setRules({ ...rules, [key]: e.target.checked })}
                      className="h-4 w-4 rounded text-primary"
                    />
                    <span>{label}</span>
                  </label>
                ))}
              </div>
            </div>
          )}

          {step === 4 && (
            <div className="space-y-3">
              <h3 className="font-semibold">Step 5: Assign Eligible Batches</h3>
              <div className="space-y-2">
                {academics?.batches?.map((b: any) => {
                  const checked = assignedBatchIds.includes(b.id);
                  return (
                    <label key={b.id} className="flex items-center gap-2 p-3 rounded-lg border border-slate-200 dark:border-slate-800 cursor-pointer text-sm">
                      <input
                        type="checkbox"
                        checked={checked}
                        onChange={() =>
                          setAssignedBatchIds((prev) => (checked ? prev.filter((id) => id !== b.id) : [...prev, b.id]))
                        }
                        className="h-4 w-4 rounded text-primary"
                      />
                      <span className="font-medium">{b.name}</span>
                      <Badge tone="slate">{b.code}</Badge>
                    </label>
                  );
                })}
              </div>
            </div>
          )}

          {step === 5 && (
            <div className="space-y-3 text-sm">
              <h3 className="font-semibold text-base">Step 6: Review & Publish</h3>
              <p><strong>Title:</strong> {basic.title} ({basic.code})</p>
              <p><strong>Duration:</strong> {schedule.duration_minutes} minutes</p>
              <p><strong>Selected Questions:</strong> {selectedQuestionIds.length}</p>
              <p><strong>Assigned Batches:</strong> {assignedBatchIds.length}</p>
              <div className="flex gap-3 pt-3">
                <Button variant="outline" onClick={() => navigate('/admin/exams')}>Save as Draft</Button>
                <Button onClick={publishExam}>Publish Examination</Button>
              </div>
            </div>
          )}

          <div className="flex justify-between pt-4 border-t border-slate-200 dark:border-slate-800">
            <Button variant="outline" disabled={step === 0} onClick={() => setStep((s) => s - 1)}>Back</Button>
            {step < STEPS.length - 1 && (
              <Button onClick={saveAndNext}>Save & Continue</Button>
            )}
          </div>
        </Card>
      </div>
    </AppShell>
  );
}
