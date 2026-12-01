import { useQuery } from '@tanstack/react-query';
import { ChevronRight } from 'lucide-react';
import { useState } from 'react';
import { Link } from 'react-router-dom';
import StatusBadge from '../components/StatusBadge';
import { api } from '../lib/api';

export default function IncidentsPage() {
  const [statusFilter, setStatusFilter] = useState('');

  const { data, isLoading } = useQuery({
    queryKey: ['incidents', statusFilter],
    queryFn: async () => {
      const params = statusFilter ? `?status=${statusFilter}` : '';
      return (await api.get(`/incidents${params}`)).data;
    },
    refetchInterval: 30000,
  });

  const incidents = data?.data || [];

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-semibold text-white">Incidents</h1>
          <p className="text-sm text-slate-400">Deduplicated outages with timelines and AI + RAG root-cause analysis.</p>
        </div>

        <select
          value={statusFilter}
          onChange={(e) => setStatusFilter(e.target.value)}
          className="px-3 py-2 rounded-lg bg-slate-900 border border-slate-700 text-sm text-white"
        >
          <option value="">All statuses</option>
          <option value="open">Open</option>
          <option value="investigating">Investigating</option>
          <option value="resolved">Resolved</option>
        </select>
      </div>

      <div className="bg-slate-900 border border-slate-800 rounded-xl divide-y divide-slate-800">
        {isLoading ? (
          <div className="p-6 text-slate-400">Loading incidents...</div>
        ) : incidents.length === 0 ? (
          <div className="p-8 text-center text-slate-400">No incidents found.</div>
        ) : (
          incidents.map((incident) => (
            <Link
              key={incident.id}
              to={`/incidents/${incident.id}`}
              className="flex items-center justify-between gap-4 p-5 hover:bg-slate-800/40 transition"
            >
              <div className="space-y-1 min-w-0">
                <div className="flex items-center gap-2.5 flex-wrap">
                  <span className="font-medium text-white">{incident.title}</span>
                  <StatusBadge status={incident.status} />
                  <StatusBadge status={incident.severity} />
                </div>
                <p className="text-sm text-slate-400 truncate">
                  {incident.error_summary || 'No error summary'}
                </p>
                <p className="text-xs text-slate-500">
                  Opened {incident.opened_at ? new Date(incident.opened_at).toLocaleString() : '—'} · {incident.consecutive_failures} consecutive failure(s)
                </p>
              </div>
              <ChevronRight className="w-5 h-5 text-slate-500 shrink-0" />
            </Link>
          ))
        )}
      </div>
    </div>
  );
}
