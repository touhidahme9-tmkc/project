import { useQuery } from '@tanstack/react-query';
import { Award, Download } from 'lucide-react';
import { api, ApiResponse } from '@/lib/api';
import { AppShell } from '@/components/layout/AppShell';
import { Badge, Button, Card, EmptyState, Skeleton } from '@/components/ui';
import { formatDateTime } from '@/lib/utils';

export function StudentCertificatesPage() {
  const { data, isLoading } = useQuery({
    queryKey: ['student-certificates'],
    queryFn: async () => (await api.get<ApiResponse<any[]>>('/certificates')).data.data,
  });

  const downloadCert = async (id: number, code: string) => {
    const res = await api.get(`/certificates/${id}/download`, { responseType: 'blob' });
    const url = URL.createObjectURL(res.data);
    const a = document.createElement('a');
    a.href = url;
    a.download = `certificate-${code}.pdf`;
    a.click();
    URL.revokeObjectURL(url);
  };

  return (
    <AppShell title="My Certificates">
      {isLoading ? (
        <Skeleton className="h-48" />
      ) : !data?.length ? (
        <EmptyState title="No certificates issued yet" description="Certificates awarded for examinations and achievements will appear here." />
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
          {data.map((cert) => (
            <Card key={cert.id} className="p-5 space-y-3">
              <div className="flex items-center justify-between">
                <Award className="h-6 w-6 text-primary" />
                <Badge tone="indigo">{cert.type}</Badge>
              </div>
              <h3 className="font-semibold">{cert.title}</h3>
              <p className="text-xs text-slate-500">Verification Code: {cert.verification_code}</p>
              <p className="text-xs text-slate-500">Issued: {formatDateTime(cert.issued_at)}</p>
              <Button size="sm" className="w-full" onClick={() => downloadCert(cert.id, cert.verification_code)}>
                <Download className="h-3.5 w-3.5" /> Download PDF
              </Button>
            </Card>
          ))}
        </div>
      )}
    </AppShell>
  );
}
