import React, { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { ShieldCheck, CheckCircle2, AlertCircle } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { Button, Card, Input, Badge } from '@/components/ui';

export function VerifyCertificatePage() {
  const [params] = useSearchParams();
  const [code, setCode] = useState(params.get('report') || params.get('code') || '');
  const [loading, setLoading] = useState(false);
  const [result, setResult] = useState<any>(null);
  const [error, setError] = useState<string | null>(null);

  const verify = async (targetCode: string) => {
    if (!targetCode.trim()) return;
    setLoading(true);
    setError(null);
    setResult(null);
    try {
      const res = await api.get<ApiResponse<any>>(`/certificates/verify/${encodeURIComponent(targetCode.trim())}`);
      setResult(res.data.data);
    } catch (err: any) {
      setError(err?.response?.data?.message || 'Verification code not found.');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    if (code) verify(code);
  }, []);

  return (
    <div className="min-h-screen flex items-center justify-center bg-background p-4">
      <div className="w-full max-w-lg space-y-5">
        <Card className="p-6">
          <div className="flex items-center gap-3 mb-4">
            <div className="p-2.5 rounded-lg bg-indigo-50 text-primary">
              <ShieldCheck className="h-6 w-6" />
            </div>
            <div>
              <h1 className="text-lg font-bold">Credential Verification</h1>
              <p className="text-xs text-slate-500">Verify an official Report Card or Certificate</p>
            </div>
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault();
              verify(code);
            }}
            className="flex gap-2"
          >
            <Input
              value={code}
              onChange={(e) => setCode(e.target.value)}
              placeholder="Enter CERT-... or RPT-... code"
              required
            />
            <Button type="submit" disabled={loading}>
              {loading ? 'Checking...' : 'Verify'}
            </Button>
          </form>

          {result && (
            <div className="mt-5 p-4 rounded-lg border border-emerald-200 bg-emerald-50/50 dark:bg-emerald-950/20 space-y-2 text-sm">
              <div className="flex items-center gap-2 text-emerald-700 font-semibold">
                <CheckCircle2 className="h-5 w-5" />
                <span>Verified Official Document</span>
                <Badge tone="green">{result.kind === 'certificate' ? 'Certificate' : 'Report Card'}</Badge>
              </div>
              <p><strong>Recipient:</strong> {result.recipient_name}</p>
              <p><strong>Institution:</strong> {result.institution_name}</p>
              {result.title && <p><strong>Title:</strong> {result.title}</p>}
              {result.exam_title && <p><strong>Examination:</strong> {result.exam_title}</p>}
              {result.percentage !== undefined && (
                <p><strong>Score:</strong> {result.percentage}% ({result.grade}) — {String(result.pass_status).toUpperCase()}</p>
              )}
              <p className="text-xs text-slate-500">Issued: {result.issued_at}</p>
            </div>
          )}

          {error && (
            <div className="mt-5 p-4 rounded-lg border border-red-200 bg-red-50/50 text-red-700 text-sm flex items-center gap-2">
              <AlertCircle className="h-5 w-5 shrink-0" />
              <span>{error}</span>
            </div>
          )}
        </Card>

        <div className="text-center">
          <Link to="/login" className="text-xs text-primary hover:underline">
            Return to Portal Login
          </Link>
        </div>
      </div>
    </div>
  );
}
