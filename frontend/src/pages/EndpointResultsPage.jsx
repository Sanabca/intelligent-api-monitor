import { useQuery } from '@tanstack/react-query';
import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import StatusBadge from '../components/StatusBadge';
import { api } from '../lib/api';

export default function EndpointResultsPage() {
  const { id } = useParams();
  const [statusFilter, setStatusFilter] = useState('');

  const { data: endpointData } = useQuery({
    queryKey: ['endpoint', id],
    queryFn: async () => (await api.get(`/endpoints/${id}`)).data,
  });

  const { data: resultsData, isLoading } = useQuery({
    queryKey: ['endpoint-results', id, statusFilter],
    queryFn: async () => {
      const params = statusFilter ? `?status=${statusFilter}` : '';
      return (await api.get(`/endpoints/${id}/results${params}`)).data;
    },
    refetchInterval: 30000,
  });

  const endpoint = endpointData?.data;
  const results = resultsData?.data || [];

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <Link to="/endpoints" className="inline-flex items-center gap-1.5 text-sm text-slate-400 hover:text-white mb-2">
            <ArrowLeft className="w-4 h-4" />
            Back to Endpoints
          </Link>
          <h1 className="text-2xl font-semibold text-white">{endpoint?.name || 'Endpoint History'}</h1>
          {endpoint?.url && <p className="text-sm text-slate-400">{endpoint.url}</p>}
        </div>

        <select
          value={statusFilter}
          onChange={(e) => setStatusFilter(e.target.value)}
          className="px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white"
        >
          <option value="">All statuses</option>
          <option value="healthy">Healthy</option>
          <option value="degraded">Degraded</option>
          <option value="failed">Failed</option>
        </select>
      </div>

      <div className="bg-slate-900 border border-slate-800 rounded-xl overflow-hidden">
        {isLoading ? (
          <div className="p-6 text-slate-400">Loading check history...</div>
        ) : results.length === 0 ? (
          <div className="p-8 text-center text-slate-400">No monitoring results recorded yet.</div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="bg-slate-950/60 text-slate-400 border-b border-slate-800">
                <tr>
                  <th className="px-4 py-3 font-medium">Checked At</th>
                  <th className="px-4 py-3 font-medium">Status</th>
                  <th className="px-4 py-3 font-medium">HTTP Code</th>
                  <th className="px-4 py-3 font-medium">Latency</th>
                  <th className="px-4 py-3 font-medium">Error</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800">
                {results.map((r) => (
                  <tr key={r.id} className="hover:bg-slate-800/30">
                    <td className="px-4 py-3 text-slate-300">
                      {r.checked_at ? new Date(r.checked_at).toLocaleString() : '—'}
                    </td>
                    <td className="px-4 py-3">
                      <StatusBadge status={r.status} />
                    </td>
                    <td className="px-4 py-3 text-slate-300">{r.http_status ?? '—'}</td>
                    <td className="px-4 py-3 text-slate-300">
                      {r.response_time_ms !== null ? `${r.response_time_ms} ms` : '—'}
                    </td>
                    <td className="px-4 py-3 text-rose-300 text-xs max-w-md truncate">
                      {r.error_message || '—'}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}
