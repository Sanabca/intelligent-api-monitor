import { useQuery } from '@tanstack/react-query';
import { Activity, AlertTriangle, CheckCircle2, Clock, ServerCrash } from 'lucide-react';
import { useState } from 'react';
import { Area, AreaChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import { api } from '../lib/api';

function MetricCard({ label, value, icon: Icon, accent = 'text-indigo-400' }) {
  return (
    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5">
      <div className="flex items-center justify-between mb-2">
        <span className="text-sm text-slate-400">{label}</span>
        <Icon className={`w-4 h-4 ${accent}`} />
      </div>
      <div className="text-2xl font-semibold text-white">{value}</div>
    </div>
  );
}

export default function DashboardPage() {
  const [range, setRange] = useState('24h');

  const { data, isLoading, isError } = useQuery({
    queryKey: ['dashboard', range],
    queryFn: async () => (await api.get(`/dashboard?range=${range}`)).data,
    refetchInterval: 30000,
  });

  if (isLoading) {
    return <div className="text-slate-400">Loading dashboard metrics...</div>;
  }

  if (isError) {
    return <div className="text-rose-400">Failed to load dashboard metrics.</div>;
  }

  const summary = data?.summary || {};
  const series = (data?.response_time_series || []).map((pt) => ({
    ...pt,
    label: pt.timestamp?.slice(5, 16),
  }));

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-semibold text-white">Overview</h1>
          <p className="text-sm text-slate-400">Real-time API health, uptime, and latency trends (auto-refreshes every 30s)</p>
        </div>

        <div className="inline-flex rounded-lg bg-slate-900 border border-slate-800 p-1">
          {['24h', '7d'].map((r) => (
            <button
              key={r}
              onClick={() => setRange(r)}
              className={`px-3 py-1.5 rounded-md text-sm font-medium transition cursor-pointer ${
                range === r ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white'
              }`}
            >
              {r === '24h' ? 'Last 24h' : 'Last 7d'}
            </button>
          ))}
        </div>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <MetricCard label="Total Endpoints" value={summary.total_endpoints ?? 0} icon={Activity} />
        <MetricCard label="Healthy" value={summary.healthy_endpoints ?? 0} icon={CheckCircle2} accent="text-emerald-400" />
        <MetricCard label="Down" value={summary.down_endpoints ?? 0} icon={ServerCrash} accent="text-rose-400" />
        <MetricCard label="Active Incidents" value={summary.active_incidents ?? 0} icon={AlertTriangle} accent="text-amber-400" />
        <MetricCard
          label="Uptime / Avg Latency"
          value={`${summary.uptime_percentage !== null && summary.uptime_percentage !== undefined ? `${summary.uptime_percentage}%` : '—'} · ${summary.average_response_time_ms !== null && summary.average_response_time_ms !== undefined ? `${summary.average_response_time_ms}ms` : '—'}`}
          icon={Clock}
        />
      </div>

      <div className="bg-slate-900 border border-slate-800 rounded-xl p-6">
        <h2 className="text-base font-medium text-white mb-4">Average Response Time (ms)</h2>
        {series.length === 0 ? (
          <div className="h-64 flex items-center justify-center text-sm text-slate-500">
            No monitoring checks recorded in this time range yet.
          </div>
        ) : (
          <div className="h-72">
            <ResponsiveContainer width="100%" height="100%">
              <AreaChart data={series}>
                <defs>
                  <linearGradient id="latencyFill" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="5%" stopColor="#6366f1" stopOpacity={0.35} />
                    <stop offset="95%" stopColor="#6366f1" stopOpacity={0} />
                  </linearGradient>
                </defs>
                <CartesianGrid strokeDasharray="3 3" stroke="#1e293b" />
                <XAxis dataKey="label" stroke="#94a3b8" fontSize={12} />
                <YAxis stroke="#94a3b8" fontSize={12} unit="ms" />
                <Tooltip
                  contentStyle={{ backgroundColor: '#0f172a', borderColor: '#334155', color: '#f8fafc' }}
                />
                <Area
                  type="monotone"
                  dataKey="avg_response_time_ms"
                  name="Avg Latency (ms)"
                  stroke="#818cf8"
                  fillOpacity={1}
                  fill="url(#latencyFill)"
                />
              </AreaChart>
            </ResponsiveContainer>
          </div>
        )}
      </div>
    </div>
  );
}
