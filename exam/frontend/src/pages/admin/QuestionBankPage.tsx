import React, { useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Plus, Copy, CheckCircle, Download, Upload } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { useToast } from '@/contexts/ToastContext';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, Input, Modal, Select, Skeleton, Textarea } from '@/components/ui';

const QUESTION_TYPES = [
  'single_mcq', 'multiple_mcq', 'true_false', 'fill_blank', 'short_answer',
  'long_descriptive', 'numerical', 'match_following', 'image_based',
  'passage_based', 'assertion_reason', 'file_upload',
];

export function QuestionBankPage() {
  const { toast } = useToast();
  const qc = useQueryClient();
  const [search, setSearch] = useState('');
  const [typeFilter, setTypeFilter] = useState('');
  const [diffFilter, setDiffFilter] = useState('');
  const [modalOpen, setModalOpen] = useState(false);
  const [editingId, setEditingId] = useState<number | null>(null);
  const [importOpen, setImportOpen] = useState(false);
  const [csvFile, setCsvFile] = useState<File | null>(null);

  const [form, setForm] = useState({
    question_type: 'single_mcq',
    difficulty: 'medium',
    status: 'approved',
    title: '',
    content: '',
    equation_latex: '',
    explanation: '',
    max_marks: '2',
    negative_marks: '0.5',
    optA: '',
    optB: '',
    optC: '',
    optD: '',
    correctKey: 'A',
  });

  const { data, isLoading } = useQuery({
    queryKey: ['questions', search, typeFilter, diffFilter],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/questions', {
      params: { search: search || undefined, question_type: typeFilter || undefined, difficulty: diffFilter || undefined },
    })).data.data,
  });

  const saveQuestion = async (e: React.FormEvent) => {
    e.preventDefault();
    const isObjective = ['single_mcq', 'multiple_mcq', 'true_false', 'image_based', 'passage_based', 'assertion_reason'].includes(form.question_type);
    const options = isObjective
      ? [
          { option_key: 'A', content: form.optA || 'Option A', is_correct: form.correctKey === 'A' },
          { option_key: 'B', content: form.optB || 'Option B', is_correct: form.correctKey === 'B' },
          ...(form.question_type !== 'true_false'
            ? [
                { option_key: 'C', content: form.optC || 'Option C', is_correct: form.correctKey === 'C' },
                { option_key: 'D', content: form.optD || 'Option D', is_correct: form.correctKey === 'D' },
              ]
            : []),
        ]
      : [];

    const payload = {
      question_type: form.question_type,
      difficulty: form.difficulty,
      status: form.status,
      title: form.title,
      content: form.content,
      equation_latex: form.equation_latex || null,
      explanation: form.explanation || null,
      max_marks: Number(form.max_marks),
      negative_marks: Number(form.negative_marks),
      options,
    };

    try {
      if (editingId) {
        await api.put(`/questions/${editingId}`, payload);
        toast('New immutable question version created.', 'success');
      } else {
        await api.post('/questions', payload);
        toast('Question added to bank.', 'success');
      }
      setModalOpen(false);
      setEditingId(null);
      qc.invalidateQueries({ queryKey: ['questions'] });
    } catch (err: any) {
      toast(err?.response?.data?.message || 'Failed to save question.', 'error');
    }
  };

  const approveQuestion = async (id: number) => {
    await api.patch(`/questions/${id}/status`, { status: 'approved' });
    toast('Question approved.', 'success');
    qc.invalidateQueries({ queryKey: ['questions'] });
  };

  const duplicateQuestion = async (id: number) => {
    await api.post(`/questions/${id}/duplicate`);
    toast('Question duplicated.', 'success');
    qc.invalidateQueries({ queryKey: ['questions'] });
  };

  const exportCsv = async () => {
    const res = await api.get('/questions/export', { responseType: 'blob' });
    const url = URL.createObjectURL(res.data);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'question_bank_export.csv';
    a.click();
    URL.revokeObjectURL(url);
  };

  const handleImport = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!csvFile) return;
    const fd = new FormData();
    fd.append('file', csvFile);
    await api.post('/questions/import', fd, { headers: { 'Content-Type': 'multipart/form-data' } });
    toast('Questions imported.', 'success');
    setImportOpen(false);
    qc.invalidateQueries({ queryKey: ['questions'] });
  };

  return (
    <AppShell title="Question Bank">
      <div className="space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div className="flex flex-wrap gap-2">
            <Input placeholder="Search questions..." value={search} onChange={(e) => setSearch(e.target.value)} className="w-56" />
            <Select value={typeFilter} onChange={(e) => setTypeFilter(e.target.value)} className="w-44">
              <option value="">All 12 Types</option>
              {QUESTION_TYPES.map((t) => <option key={t} value={t}>{t.replace('_', ' ')}</option>)}
            </Select>
            <Select value={diffFilter} onChange={(e) => setDiffFilter(e.target.value)} className="w-36">
              <option value="">All Levels</option>
              <option value="easy">Easy</option>
              <option value="medium">Medium</option>
              <option value="hard">Hard</option>
              <option value="expert">Expert</option>
            </Select>
          </div>

          <div className="flex flex-wrap gap-2">
            <Button variant="outline" size="sm" onClick={exportCsv}><Download className="h-4 w-4" /> Export</Button>
            <Button variant="outline" size="sm" onClick={() => setImportOpen(true)}><Upload className="h-4 w-4" /> Import</Button>
            <Button size="sm" onClick={() => { setEditingId(null); setModalOpen(true); }}><Plus className="h-4 w-4" /> New Question</Button>
          </div>
        </div>

        {isLoading ? (
          <Skeleton className="h-64" />
        ) : (
          <div className="space-y-3">
            {data?.map((q) => (
              <Card key={q.id} className="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div className="space-y-1">
                  <div className="flex flex-wrap items-center gap-2">
                    <Badge tone="indigo">{q.question_type}</Badge>
                    <Badge tone="sky">{q.difficulty}</Badge>
                    <Badge tone={q.status === 'approved' ? 'green' : 'amber'}>{q.status}</Badge>
                    <span className="text-xs text-slate-500">v{q.current_version} • +{q.latest_version?.max_marks} Marks</span>
                  </div>
                  <p className="font-medium text-sm">{q.latest_version?.title || q.latest_version?.content}</p>
                  <p className="text-xs text-slate-500 line-clamp-2">{q.latest_version?.content}</p>
                </div>

                <div className="flex items-center gap-2 shrink-0">
                  {q.status !== 'approved' && (
                    <Button size="sm" variant="outline" onClick={() => approveQuestion(q.id)}>
                      <CheckCircle className="h-3.5 w-3.5" /> Approve
                    </Button>
                  )}
                  <Button size="sm" variant="outline" onClick={() => duplicateQuestion(q.id)}>
                    <Copy className="h-3.5 w-3.5" /> Duplicate
                  </Button>
                  <Button
                    size="sm"
                    variant="outline"
                    onClick={() => {
                      setEditingId(q.id);
                      setForm({
                        ...form,
                        question_type: q.question_type,
                        difficulty: q.difficulty,
                        title: q.latest_version?.title || '',
                        content: q.latest_version?.content || '',
                        max_marks: String(q.latest_version?.max_marks || 2),
                        negative_marks: String(q.latest_version?.negative_marks || 0),
                      });
                      setModalOpen(true);
                    }}
                  >
                    New Version
                  </Button>
                </div>
              </Card>
            ))}
          </div>
        )}
      </div>

      <Modal open={modalOpen} onClose={() => setModalOpen(false)} title={editingId ? 'Create New Question Version' : 'Create Question'} maxWidth="max-w-2xl">
        <form onSubmit={saveQuestion} className="space-y-3">
          <div className="grid grid-cols-3 gap-2">
            <Select value={form.question_type} onChange={(e) => setForm({ ...form, question_type: e.target.value })}>
              {QUESTION_TYPES.map((t) => <option key={t} value={t}>{t}</option>)}
            </Select>
            <Select value={form.difficulty} onChange={(e) => setForm({ ...form, difficulty: e.target.value })}>
              <option value="easy">Easy</option>
              <option value="medium">Medium</option>
              <option value="hard">Hard</option>
              <option value="expert">Expert</option>
            </Select>
            <Select value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })}>
              <option value="approved">Approved</option>
              <option value="draft">Draft</option>
            </Select>
          </div>
          <Input placeholder="Question Title" value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} />
          <Textarea required placeholder="Question Content" value={form.content} onChange={(e) => setForm({ ...form, content: e.target.value })} />
          <Input placeholder="LaTeX Equation (optional, e.g. E = mc^2)" value={form.equation_latex} onChange={(e) => setForm({ ...form, equation_latex: e.target.value })} />
          <div className="grid grid-cols-2 gap-2">
            <Input type="number" step="0.25" required placeholder="Max Marks" value={form.max_marks} onChange={(e) => setForm({ ...form, max_marks: e.target.value })} />
            <Input type="number" step="0.25" placeholder="Negative Marks" value={form.negative_marks} onChange={(e) => setForm({ ...form, negative_marks: e.target.value })} />
          </div>

          {['single_mcq', 'multiple_mcq', 'true_false', 'image_based', 'passage_based', 'assertion_reason'].includes(form.question_type) && (
            <div className="space-y-2 p-3 rounded-lg bg-slate-50 dark:bg-slate-900">
              <p className="text-xs font-semibold">Answer Options</p>
              <div className="grid grid-cols-2 gap-2">
                <Input placeholder="Option A" value={form.optA} onChange={(e) => setForm({ ...form, optA: e.target.value })} />
                <Input placeholder="Option B" value={form.optB} onChange={(e) => setForm({ ...form, optB: e.target.value })} />
                {form.question_type !== 'true_false' && (
                  <>
                    <Input placeholder="Option C" value={form.optC} onChange={(e) => setForm({ ...form, optC: e.target.value })} />
                    <Input placeholder="Option D" value={form.optD} onChange={(e) => setForm({ ...form, optD: e.target.value })} />
                  </>
                )}
              </div>
              <Select value={form.correctKey} onChange={(e) => setForm({ ...form, correctKey: e.target.value })}>
                <option value="A">Correct: A</option>
                <option value="B">Correct: B</option>
                <option value="C">Correct: C</option>
                <option value="D">Correct: D</option>
              </Select>
            </div>
          )}

          <Textarea placeholder="Answer Explanation (shown in review)" value={form.explanation} onChange={(e) => setForm({ ...form, explanation: e.target.value })} />
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="outline" onClick={() => setModalOpen(false)}>Cancel</Button>
            <Button type="submit">Save Question</Button>
          </div>
        </form>
      </Modal>

      <Modal open={importOpen} onClose={() => setImportOpen(false)} title="Import Questions CSV">
        <form onSubmit={handleImport} className="space-y-3 text-sm">
          <p className="text-slate-500">Columns: <code>type, difficulty, title, content, max_marks, negative_marks, option_a, option_b, option_c, option_d, correct_option</code></p>
          <Input type="file" accept=".csv,.txt" required onChange={(e) => setCsvFile(e.target.files?.[0] || null)} />
          <div className="flex justify-end gap-2">
            <Button type="button" variant="outline" onClick={() => setImportOpen(false)}>Cancel</Button>
            <Button type="submit">Import</Button>
          </div>
        </form>
      </Modal>
    </AppShell>
  );
}
