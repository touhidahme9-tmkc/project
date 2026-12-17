import { useEffect, useRef, useState, useCallback } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import { Wifi, WifiOff, Clock, CheckCircle2, CloudOff, RefreshCw, Menu, X, Flag, Send } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { useToast } from '@/contexts/ToastContext';
import { Button, Card, Modal, Textarea, Input } from '@/components/ui';
import { MathText } from '@/components/shared/MathText';
import { cn, formatDuration } from '@/lib/utils';

interface QueuedSave {
  attempt_question_id: number;
  answer_payload: any;
  answer_text: string | null;
  is_answered: boolean;
  is_marked_for_review: boolean;
  client_sequence: number;
  client_saved_at: string;
}

export function CbtExamPage() {
  const { examId } = useParams();
  const navigate = useNavigate();
  const { toast } = useToast();

  const [state, setState] = useState<any>(null);
  const [loading, setLoading] = useState(true);
  const [currentIdx, setCurrentIdx] = useState(0);
  const [remainingSeconds, setRemainingSeconds] = useState(0);
  const [isOnline, setIsOnline] = useState(navigator.onLine);
  const [syncStatus, setSyncStatus] = useState<'saved' | 'saving' | 'offline' | 'failed'>('saved');
  const [paletteOpen, setPaletteOpen] = useState(false);
  const [submitModalOpen, setSubmitModalOpen] = useState(false);
  const [submitting, setSubmitting] = useState(false);

  const [answersMap, setAnswersMap] = useState<Record<number, { payload: any; text: string; isAnswered: boolean; marked: boolean; visited: boolean }>>({});
  const seqRef = useRef(1);
  const queueKey = `oems_offline_queue_${examId}`;

  // Load or resume attempt state
  useEffect(() => {
    let mounted = true;
    const init = async () => {
      try {
        const res = await api.post<ApiResponse<any>>(`/student/exams/${examId}/start`, {
          instructions_acknowledged: true,
        });
        if (!mounted) return;
        const data = res.data.data;
        setState(data);
        setRemainingSeconds(data.remaining_seconds);

        const initialMap: typeof answersMap = {};
        data.questions.forEach((q: any, idx: number) => {
          initialMap[q.attempt_question_id] = {
            payload: q.saved_answer?.answer_payload || null,
            text: q.saved_answer?.answer_text || '',
            isAnswered: q.saved_answer?.is_answered || false,
            marked: q.is_marked_for_review || false,
            visited: q.is_visited || idx === 0,
          };
        });
        setAnswersMap(initialMap);
        setLoading(false);

        if (data.exam?.settings?.require_fullscreen && document.documentElement.requestFullscreen) {
          document.documentElement.requestFullscreen().catch(() => {});
        }
      } catch (err: any) {
        toast(err?.response?.data?.message || 'Unable to load examination session.', 'error');
        navigate('/student/exams');
      }
    };
    init();
    return () => { mounted = false; };
  }, [examId]);

  const flushQueue = useCallback(async (attemptId: number) => {
    const raw = localStorage.getItem(queueKey);
    if (!raw) return;
    const queue: QueuedSave[] = JSON.parse(raw);
    if (!queue.length) return;

    setSyncStatus('saving');
    const remaining: QueuedSave[] = [];
    for (const item of queue) {
      try {
        await api.put(`/attempts/${attemptId}/answers`, item);
      } catch (err: any) {
        if (err?.response?.status === 409) {
          localStorage.removeItem(queueKey);
          navigate('/student/results');
          return;
        }
        remaining.push(item);
      }
    }
    if (remaining.length === 0) {
      localStorage.removeItem(queueKey);
      setSyncStatus('saved');
    } else {
      localStorage.setItem(queueKey, JSON.stringify(remaining));
      setSyncStatus('failed');
    }
  }, [queueKey, navigate]);

  // Network listeners
  useEffect(() => {
    const onOnline = () => {
      setIsOnline(true);
      if (state?.attempt_id) flushQueue(state.attempt_id);
    };
    const onOffline = () => {
      setIsOnline(false);
      setSyncStatus('offline');
    };
    window.addEventListener('online', onOnline);
    window.addEventListener('offline', onOffline);
    return () => {
      window.removeEventListener('online', onOnline);
      window.removeEventListener('offline', onOffline);
    };
  }, [state?.attempt_id, flushQueue]);

  // Tab visibility / integrity event logging
  useEffect(() => {
    if (!state?.attempt_id) return;
    const onVisibility = () => {
      if (document.hidden) {
        api.post(`/attempts/${state.attempt_id}/events`, { event_type: 'tab_hidden' }).catch(() => {});
      }
    };
    document.addEventListener('visibilitychange', onVisibility);
    return () => document.removeEventListener('visibilitychange', onVisibility);
  }, [state?.attempt_id]);

  // Countdown + Server Heartbeat every 20s
  useEffect(() => {
    if (!state?.attempt_id) return;
    const timer = setInterval(() => {
      setRemainingSeconds((prev) => {
        if (prev <= 1) {
          clearInterval(timer);
          handleConfirmSubmit(true);
          return 0;
        }
        return prev - 1;
      });
    }, 1000);

    const heartbeat = setInterval(async () => {
      if (!navigator.onLine) return;
      try {
        const res = await api.post<ApiResponse<any>>(`/attempts/${state.attempt_id}/heartbeat`, {
          session_token: state.session_token,
        });
        setRemainingSeconds(res.data.data.remaining_seconds);
        if (res.data.data.status !== 'in_progress') {
          toast('Examination was closed by server.', 'info');
          navigate('/student/exams');
        }
      } catch {}
    }, 20000);

    return () => {
      clearInterval(timer);
      clearInterval(heartbeat);
    };
  }, [state?.attempt_id]);

  const persistAnswer = async (aqId: number, updated: { payload: any; text: string; isAnswered: boolean; marked: boolean }) => {
    if (!state?.attempt_id) return;
    const payload: QueuedSave = {
      attempt_question_id: aqId,
      answer_payload: updated.payload,
      answer_text: updated.text || null,
      is_answered: updated.isAnswered,
      is_marked_for_review: updated.marked,
      client_sequence: ++seqRef.current,
      client_saved_at: new Date().toISOString(),
    };

    if (!navigator.onLine) {
      const existing: QueuedSave[] = JSON.parse(localStorage.getItem(queueKey) || '[]');
      localStorage.setItem(queueKey, JSON.stringify([...existing, payload]));
      setSyncStatus('offline');
      return;
    }

    setSyncStatus('saving');
    try {
      await api.put(`/attempts/${state.attempt_id}/answers`, payload);
      setSyncStatus('saved');
    } catch (err: any) {
      if (err?.response?.status === 409) {
        toast('Examination time expired or already submitted.', 'warning');
        navigate('/student/exams');
        return;
      }
      const existing: QueuedSave[] = JSON.parse(localStorage.getItem(queueKey) || '[]');
      localStorage.setItem(queueKey, JSON.stringify([...existing, payload]));
      setSyncStatus('failed');
    }
  };

  const handleConfirmSubmit = async (auto = false) => {
    if (!state?.attempt_id || submitting) return;
    setSubmitting(true);
    try {
      await flushQueue(state.attempt_id);
      await api.post(`/attempts/${state.attempt_id}/submit`, {
        idempotency_key: `sub-${state.attempt_id}`,
      });
      localStorage.removeItem(queueKey);
      toast(auto ? 'Time expired. Examination auto-submitted.' : 'Examination submitted successfully!', 'success');
      navigate('/student/exams');
    } catch {
      toast('Submission error. Please retry.', 'error');
    } finally {
      setSubmitting(false);
    }
  };

  if (loading || !state) {
    return (
      <div className="min-h-screen flex items-center justify-center bg-background">
        <p className="text-sm font-medium">Initializing secure examination session...</p>
      </div>
    );
  }

  const questions = state.questions;
  const currentQ = questions[currentIdx];
  const currentAns = answersMap[currentQ.attempt_question_id] || { payload: null, text: '', isAnswered: false, marked: false, visited: true };

  const updateCurrent = (patch: Partial<typeof currentAns>, autoSave = true) => {
    const next = { ...currentAns, ...patch, visited: true };
    setAnswersMap((prev) => ({ ...prev, [currentQ.attempt_question_id]: next }));
    if (autoSave) {
      persistAnswer(currentQ.attempt_question_id, next);
    }
  };

  const goToQuestion = (idx: number) => {
    if (!state.exam.settings?.allow_backward_navigation && idx < currentIdx) {
      toast('Backward navigation is disabled for this examination.', 'warning');
      return;
    }
    const target = questions[idx];
    setAnswersMap((prev) => ({
      ...prev,
      [target.attempt_question_id]: { ...prev[target.attempt_question_id], visited: true },
    }));
    setCurrentIdx(idx);
    setPaletteOpen(false);
  };

  const answeredCount = Object.values(answersMap).filter((a) => a.isAnswered).length;
  const markedCount = Object.values(answersMap).filter((a) => a.marked).length;
  const unansweredCount = questions.length - answeredCount;
  const completionPct = Math.round((answeredCount / Math.max(1, questions.length)) * 100);

  const getPaletteColor = (qId: number) => {
    const a = answersMap[qId];
    if (!a || !a.visited) return 'bg-slate-200 text-slate-700 dark:bg-slate-800 dark:text-slate-300'; // Grey: Not visited
    if (a.isAnswered && a.marked) return 'bg-sky-600 text-white'; // Blue: Answered & Marked
    if (a.marked) return 'bg-purple-600 text-white'; // Purple: Marked for review
    if (a.isAnswered) return 'bg-emerald-600 text-white'; // Green: Answered
    return 'bg-red-600 text-white'; // Red: Visited, Not answered
  };

  const PalettePanel = () => (
    <div className="space-y-4">
      <div className="grid grid-cols-2 gap-2 text-xs">
        <div className="p-2 rounded bg-slate-50 dark:bg-slate-900">Answered: <strong>{answeredCount}</strong></div>
        <div className="p-2 rounded bg-slate-50 dark:bg-slate-900">Unanswered: <strong>{unansweredCount}</strong></div>
        <div className="p-2 rounded bg-slate-50 dark:bg-slate-900">Marked: <strong>{markedCount}</strong></div>
        <div className="p-2 rounded bg-slate-50 dark:bg-slate-900">Progress: <strong>{completionPct}%</strong></div>
      </div>

      <div className="grid grid-cols-5 gap-2">
        {questions.map((q: any, idx: number) => (
          <button
            key={q.attempt_question_id}
            onClick={() => goToQuestion(idx)}
            className={cn(
              'h-9 rounded-lg text-xs font-semibold transition-all',
              getPaletteColor(q.attempt_question_id),
              idx === currentIdx && 'ring-2 ring-offset-2 ring-primary'
            )}
          >
            {idx + 1}
          </button>
        ))}
      </div>

      <div className="space-y-1.5 text-[11px] text-slate-600 dark:text-slate-400 pt-2 border-t border-slate-200 dark:border-slate-800">
        <div className="flex items-center gap-2"><span className="h-3 w-3 rounded bg-slate-300 inline-block" /> Not Visited</div>
        <div className="flex items-center gap-2"><span className="h-3 w-3 rounded bg-red-600 inline-block" /> Not Answered</div>
        <div className="flex items-center gap-2"><span className="h-3 w-3 rounded bg-emerald-600 inline-block" /> Answered</div>
        <div className="flex items-center gap-2"><span className="h-3 w-3 rounded bg-purple-600 inline-block" /> Marked for Review</div>
        <div className="flex items-center gap-2"><span className="h-3 w-3 rounded bg-sky-600 inline-block" /> Answered & Marked</div>
      </div>
    </div>
  );

  return (
    <div className="min-h-screen flex flex-col bg-background">
      {/* Distraction-free CBT Header */}
      <header className="h-16 bg-surface border-b border-slate-200 dark:border-slate-800 px-4 flex items-center justify-between gap-3 sticky top-0 z-30">
        <div className="min-w-0">
          <p className="text-sm font-bold truncate">{state.exam.title}</p>
          <p className="text-xs text-slate-500 truncate">{state.student_name} • {state.exam.institution?.name}</p>
        </div>

        <div className="flex items-center gap-2 sm:gap-3 shrink-0">
          <div className={cn('hidden sm:flex items-center gap-1.5 text-xs px-2.5 py-1 rounded-md border', isOnline ? 'border-emerald-200 text-emerald-700 bg-emerald-50' : 'border-red-200 text-red-700 bg-red-50')}>
            {isOnline ? <Wifi className="h-3.5 w-3.5" /> : <WifiOff className="h-3.5 w-3.5" />}
            <span>{isOnline ? 'Online' : 'Offline'}</span>
          </div>

          <div className="hidden md:flex items-center gap-1 text-xs text-slate-500">
            {syncStatus === 'saved' && <><CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" /> Saved</>}
            {syncStatus === 'saving' && <><RefreshCw className="h-3.5 w-3.5 animate-spin text-primary" /> Saving...</>}
            {syncStatus === 'offline' && <><CloudOff className="h-3.5 w-3.5 text-amber-600" /> Queued</>}
            {syncStatus === 'failed' && <><CloudOff className="h-3.5 w-3.5 text-red-600" /> Retry pending</>}
          </div>

          <div className={cn('flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-mono text-sm font-bold', remainingSeconds < 300 ? 'bg-red-100 text-red-700' : 'bg-indigo-50 text-primary')}>
            <Clock className="h-4 w-4" />
            <span>{formatDuration(remainingSeconds)}</span>
          </div>

          <Button size="sm" variant="danger" onClick={() => setSubmitModalOpen(true)}>
            <Send className="h-3.5 w-3.5" /> <span className="hidden sm:inline">Submit</span>
          </Button>

          <button onClick={() => setPaletteOpen(true)} className="lg:hidden p-2 rounded-lg border border-slate-200">
            <Menu className="h-4 w-4" />
          </button>
        </div>
      </header>

      {/* Body */}
      <div className="flex-1 max-w-7xl w-full mx-auto p-4 grid grid-cols-1 lg:grid-cols-4 gap-6">
        <div className="lg:col-span-3 flex flex-col justify-between gap-4">
          <Card className="p-6 space-y-5 flex-1">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
              <div className="flex items-center gap-2">
                <span className="text-sm font-bold text-primary">Question {currentIdx + 1} of {questions.length}</span>
                {currentQ.section_title && <span className="text-xs px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800">{currentQ.section_title}</span>}
              </div>
              <div className="text-xs font-medium text-slate-600 dark:text-slate-400">
                +{currentQ.marks} Marks {currentQ.negative_marks > 0 ? `• -${currentQ.negative_marks} Negative` : ''}
              </div>
            </div>

            {currentQ.passage_text && (
              <div className="p-4 rounded-lg bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-sm">
                <p className="text-xs font-semibold uppercase text-slate-500 mb-1">Passage</p>
                {currentQ.passage_text}
              </div>
            )}

            <div className="text-base leading-relaxed space-y-2">
              <p className="font-medium">{currentQ.content}</p>
              {currentQ.equation_latex && (
                <div className="p-3 rounded-lg bg-slate-50 dark:bg-slate-900 inline-block">
                  <MathText latex={currentQ.equation_latex} />
                </div>
              )}
            </div>

            {/* Answer Inputs by Question Type */}
            <div className="space-y-2.5 pt-2">
              {['single_mcq', 'true_false', 'image_based', 'passage_based', 'assertion_reason'].includes(currentQ.question_type) && (
                currentQ.options.map((opt: any) => {
                  const selected = currentAns.payload?.selected_option === opt.option_key;
                  return (
                    <label
                      key={opt.option_key}
                      className={cn(
                        'flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition-colors',
                        selected ? 'border-primary bg-indigo-50/70 dark:bg-indigo-950/30' : 'border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/40'
                      )}
                    >
                      <input
                        type="radio"
                        name={`q_${currentQ.attempt_question_id}`}
                        checked={selected}
                        onChange={() => updateCurrent({ payload: { selected_option: opt.option_key }, isAnswered: true })}
                        className="h-4 w-4 text-primary"
                      />
                      <span className="font-semibold text-xs px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800">{opt.option_key}</span>
                      <span className="text-sm">{opt.content}</span>
                    </label>
                  );
                })
              )}

              {currentQ.question_type === 'multiple_mcq' && (
                currentQ.options.map((opt: any) => {
                  const selectedArr: string[] = currentAns.payload?.selected_options || [];
                  const checked = selectedArr.includes(opt.option_key);
                  return (
                    <label
                      key={opt.option_key}
                      className={cn(
                        'flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition-colors',
                        checked ? 'border-primary bg-indigo-50/70 dark:bg-indigo-950/30' : 'border-slate-200 dark:border-slate-800'
                      )}
                    >
                      <input
                        type="checkbox"
                        checked={checked}
                        onChange={() => {
                          const nextArr = checked
                            ? selectedArr.filter((k) => k !== opt.option_key)
                            : [...selectedArr, opt.option_key];
                          updateCurrent({ payload: { selected_options: nextArr }, isAnswered: nextArr.length > 0 });
                        }}
                        className="h-4 w-4 rounded text-primary"
                      />
                      <span className="font-semibold text-xs px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800">{opt.option_key}</span>
                      <span className="text-sm">{opt.content}</span>
                    </label>
                  );
                })
              )}

              {currentQ.question_type === 'numerical' && (
                <Input
                  type="number"
                  step="any"
                  value={currentAns.payload?.value ?? ''}
                  onChange={(e) => {
                    const val = e.target.value;
                    updateCurrent({ payload: val !== '' ? { value: Number(val) } : null, text: val, isAnswered: val !== '' });
                  }}
                  placeholder="Enter numerical answer"
                  className="max-w-xs"
                />
              )}

              {currentQ.question_type === 'fill_blank' && (
                <Input
                  value={currentAns.text}
                  onChange={(e) => updateCurrent({ payload: { text: e.target.value }, text: e.target.value, isAnswered: e.target.value.trim() !== '' })}
                  placeholder="Type your answer..."
                  className="max-w-md"
                />
              )}

              {['short_answer', 'long_descriptive', 'file_upload'].includes(currentQ.question_type) && (
                <Textarea
                  rows={6}
                  value={currentAns.text}
                  onChange={(e) => updateCurrent({ text: e.target.value, isAnswered: e.target.value.trim() !== '' })}
                  placeholder="Write your detailed answer here..."
                />
              )}
            </div>
          </Card>

          {/* Controls */}
          <Card className="p-4 flex flex-wrap items-center justify-between gap-2">
            <div className="flex flex-wrap gap-2">
              <Button
                variant="outline"
                disabled={currentIdx === 0 || !state.exam.settings?.allow_backward_navigation}
                onClick={() => goToQuestion(currentIdx - 1)}
              >
                Previous
              </Button>
              <Button
                variant="outline"
                onClick={() => updateCurrent({ payload: null, text: '', isAnswered: false })}
              >
                Clear Response
              </Button>
              <Button
                variant="outline"
                onClick={() => updateCurrent({ marked: !currentAns.marked })}
              >
                <Flag className="h-3.5 w-3.5" /> {currentAns.marked ? 'Unmark Review' : 'Mark for Review'}
              </Button>
            </div>

            <div className="flex gap-2">
              <Button
                variant="secondary"
                onClick={() => {
                  updateCurrent({ marked: true });
                  if (currentIdx < questions.length - 1) goToQuestion(currentIdx + 1);
                }}
              >
                Save & Mark
              </Button>
              <Button
                onClick={() => {
                  if (currentIdx < questions.length - 1) goToQuestion(currentIdx + 1);
                  else setSubmitModalOpen(true);
                }}
              >
                {currentIdx < questions.length - 1 ? 'Save & Next' : 'Review & Submit'}
              </Button>
            </div>
          </Card>
        </div>

        {/* Desktop Palette */}
        <Card className="hidden lg:block p-4 h-fit sticky top-20">
          <h3 className="font-semibold text-sm mb-3">Question Palette</h3>
          <PalettePanel />
        </Card>
      </div>

      {/* Mobile Palette Drawer */}
      {paletteOpen && (
        <div className="fixed inset-0 z-50 lg:hidden flex justify-end">
          <div className="fixed inset-0 bg-slate-900/50" onClick={() => setPaletteOpen(false)} />
          <div className="relative w-72 bg-surface p-4 z-10 overflow-y-auto">
            <div className="flex items-center justify-between mb-4">
              <h3 className="font-semibold">Question Palette</h3>
              <button onClick={() => setPaletteOpen(false)}><X className="h-5 w-5" /></button>
            </div>
            <PalettePanel />
          </div>
        </div>
      )}

      {/* Submit Confirmation Modal */}
      <Modal open={submitModalOpen} onClose={() => setSubmitModalOpen(false)} title="Submit Examination">
        <div className="space-y-4 text-sm">
          <p>Are you sure you want to submit your examination? Once submitted, answers cannot be modified.</p>
          <div className="grid grid-cols-3 gap-2 text-center p-3 rounded-lg bg-slate-50 dark:bg-slate-900">
            <div><p className="text-xs text-slate-500">Total</p><p className="font-bold">{questions.length}</p></div>
            <div><p className="text-xs text-slate-500">Answered</p><p className="font-bold text-emerald-600">{answeredCount}</p></div>
            <div><p className="text-xs text-slate-500">Unanswered</p><p className="font-bold text-red-600">{unansweredCount}</p></div>
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button variant="outline" onClick={() => setSubmitModalOpen(false)}>Continue Exam</Button>
            <Button variant="danger" disabled={submitting} onClick={() => handleConfirmSubmit(false)}>
              {submitting ? 'Submitting...' : 'Confirm & Submit'}
            </Button>
          </div>
        </div>
      </Modal>
    </div>
  );
}
