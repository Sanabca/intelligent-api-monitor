import { useQuery } from '@tanstack/react-query';
import { ArrowLeft, ChevronDown, ChevronRight, Layers, List } from 'lucide-react';
import { Fragment, useMemo, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import StatusBadge from '../components/StatusBadge';
import { api } from '../lib/api';

function normalizeErrorKey(item) {
  if (!item.error_message) {
    return '';
  }
  if (item.status === 'degraded') {
    return 'latency_threshold_exceeded';
  }
  return item.error_message.replace(/\b\d+(\.\d+)?\s*(ms|milliseconds)\b/gi, '<time>');
}

function groupConsecutiveResults(results) {
  if (!results.length) {
    return [];
  }

  const groups = [];

  for (const item of results) {
    const key = `${item.status}|${item.http_status ?? ''}|${normalizeErrorKey(item)}`;
    const last = groups[groups.length - 1];

    if (last && last.key === key) {
      last.items.push(item);
      last.oldestAt = item.checked_at || last.oldestAt;
      if (item.response_time_ms !== null && item.response_time_ms !== undefined) {
        last.latencies.push(item.response_time_ms);
      }
    } else {
      groups.push({
        id: item.id,
        key,
        status: item.status,
        http_status: item.http_status,
        error_message: item.error_message,
        latestAt: item.checked_at,
        oldestAt: item.checked_at,
        latencies:
          item.response_time_ms !== null && item.response_time_ms !== undefined
            ? [item.response_time_ms]
            : [],
        items: [item],
      });
    }
  }

  return groups.map((group) => {
    const count = group.latencies.length;
    const avgLatency = count
      ? Math.round(group.latencies.reduce((sum, val) => sum + val, 0) / count)
      : null;
    const minLatency = count ? Math.min(...group.latencies) : null;
    const maxLatency = count ? Math.max(...group.latencies) : null;

    return {
      ...group,
      count: group.items.length,
      avgLatency,
      minLatency,
      maxLatency,
    };
  });
}

function formatTimeRange(oldestAt, latestAt) {
  if (!latestAt) {
    return '—';
  }
  const latest = new Date(latestAt).toLocaleString();
  if (!oldestAt || oldestAt === latestAt) {
    return latest;
  }
  const oldest = new Date(oldestAt);
  const latestDate = new Date(latestAt);
  const sameDay = oldest.toDateString() === latestDate.toDateString();

  const startLabel = sameDay
    ? oldest.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' })
    : oldest.toLocaleString();
  const endLabel = sameDay
    ? latestDate.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' })
    : latest;

  return sameDay ? `${oldest.toLocaleDateString()} · ${startLabel} – ${endLabel}` : `${startLabel} – ${endLabel}`;
}

export default function EndpointResultsPage() {
  const { id } = useParams();
  const [statusFilter, setStatusFilter] = useState('');
  const [viewMode, setViewMode] = useState('grouped');
  const [expandedGroupId, setExpandedGroupId] = useState(null);

  const { data: endpointData } = useQuery({
    queryKey: ['endpoint', id],
    queryFn: async () => (await api.get(`/endpoints/${id}`)).data,
  });

  const { data: resultsData, isLoading } = useQuery({
    queryKey: ['endpoint-results', id, statusFilter],
    queryFn: async () => {
      const params = new URLSearchParams({ per_page: '100' });
      if (statusFilter) {
        params.set('status', statusFilter);
      }
      return (await api.get(`/endpoints/${id}/results?${params.toString()}`)).data;
    },
    refetchInterval: 30000,
  });

  const endpoint = endpointData?.data;
  const results = resultsData?.data || [];

  const groupedResults = useMemo(() => groupConsecutiveResults(results), [results]);

  const summary = useMemo(() => {
    if (!results.length) {
      return { total: 0, uptime: null, avgLatency: null };
    }
    const passing = results.filter((r) => r.status !== 'failed').length;
    const latencies = results
      .map((r) => r.response_time_ms)
      .filter((v) => v !== null && v !== undefined);
    const avgLatency = latencies.length
      ? Math.round(latencies.reduce((sum, v) => sum + v, 0) / latencies.length)
      : null;

    return {
      total: results.length,
      uptime: Math.round((passing / results.length) * 1000) / 10,
      avgLatency,
    };
  }, [results]);

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <Link to="/endpoints" className="inline-flex items-center gap-1.5 text-sm text-slate-400 hover:text-white mb-2">
            <ArrowLeft className="w-4 h-4" />
            Back to Endpoints
          </Link>
          <div className="flex items-center gap-3 flex-wrap">
            <h1 className="text-2xl font-semibold text-white">{endpoint?.name || 'Endpoint History'}</h1>
            {endpoint?.current_status && <StatusBadge status={endpoint.current_status} />}
          </div>
          {endpoint?.url && <p className="text-sm text-slate-400 mt-1">{endpoint.url}</p>}
        </div>

        <div className="flex items-center gap-2 flex-wrap">
          <div className="inline-flex rounded-lg bg-slate-900 border border-slate-700 p-0.5">
            <button
              type="button"
              onClick={() => setViewMode('grouped')}
              className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-medium transition cursor-pointer ${
                viewMode === 'grouped' ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white'
              }`}
            >
              <Layers className="w-3.5 h-3.5" />
              Grouped
            </button>
            <button
              type="button"
              onClick={() => setViewMode('raw')}
              className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-medium transition cursor-pointer ${
                viewMode === 'raw' ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white'
              }`}
            >
              <List className="w-3.5 h-3.5" />
              All Checks
            </button>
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
      </div>

      {/* Summary Cards */}
      <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div className="bg-slate-900 border border-slate-800 rounded-xl p-4">
          <div className="text-xs text-slate-400 uppercase tracking-wider">Recent Availability</div>
          <div className="mt-1 text-2xl font-semibold text-white">
            {summary.uptime !== null ? `${summary.uptime}%` : '—'}
          </div>
          <div className="text-xs text-slate-500 mt-0.5">Across last {summary.total} check(s)</div>
        </div>

        <div className="bg-slate-900 border border-slate-800 rounded-xl p-4">
          <div className="text-xs text-slate-400 uppercase tracking-wider">Avg Response Time</div>
          <div className="mt-1 text-2xl font-semibold text-white">
            {summary.avgLatency !== null ? `${summary.avgLatency} ms` : '—'}
          </div>
          <div className="text-xs text-slate-500 mt-0.5">
            {endpoint?.check_interval ? `Checked every ${endpoint.check_interval}s` : 'Response latency'}
          </div>
        </div>

        <div className="bg-slate-900 border border-slate-800 rounded-xl p-4">
          <div className="text-xs text-slate-400 uppercase tracking-wider">Status Streaks</div>
          <div className="mt-1 text-2xl font-semibold text-white">{groupedResults.length}</div>
          <div className="text-xs text-slate-500 mt-0.5">Distinct consecutive states</div>
        </div>
      </div>

      <div className="bg-slate-900 border border-slate-800 rounded-xl overflow-hidden">
        {isLoading ? (
          <div className="p-6 text-slate-400">Loading check history...</div>
        ) : results.length === 0 ? (
          <div className="p-8 text-center text-slate-400">No monitoring results recorded yet.</div>
        ) : viewMode === 'grouped' ? (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="bg-slate-950/60 text-slate-400 border-b border-slate-800">
                <tr>
                  <th className="px-4 py-3 font-medium">Time Window</th>
                  <th className="px-4 py-3 font-medium">Status</th>
                  <th className="px-4 py-3 font-medium">Checks</th>
                  <th className="px-4 py-3 font-medium">HTTP Code</th>
                  <th className="px-4 py-3 font-medium">Latency</th>
                  <th className="px-4 py-3 font-medium">Details</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800">
                {groupedResults.map((group) => {
                  const isExpanded = expandedGroupId === group.id;
                  const canExpand = group.count > 1;
                  return (
                    <Fragment key={group.id}>
                      <tr
                        onClick={() => canExpand && setExpandedGroupId(isExpanded ? null : group.id)}
                        className={`hover:bg-slate-800/30 ${canExpand ? 'cursor-pointer' : ''}`}
                      >
                        <td className="px-4 py-3 text-slate-300 whitespace-nowrap">
                          <div className="flex items-center gap-2">
                            {canExpand ? (
                              isExpanded ? (
                                <ChevronDown className="w-4 h-4 text-slate-400 shrink-0" />
                              ) : (
                                <ChevronRight className="w-4 h-4 text-slate-400 shrink-0" />
                              )
                            ) : (
                              <span className="w-4 shrink-0" />
                            )}
                            <span>{formatTimeRange(group.oldestAt, group.latestAt)}</span>
                          </div>
                        </td>
                        <td className="px-4 py-3">
                          <StatusBadge status={group.status} />
                        </td>
                        <td className="px-4 py-3">
                          <span className="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-800 text-slate-200 border border-slate-700">
                            {group.count} {group.count === 1 ? 'check' : 'checks'}
                          </span>
                        </td>
                        <td className="px-4 py-3 text-slate-300">{group.http_status ?? '—'}</td>
                        <td className="px-4 py-3 text-slate-300 whitespace-nowrap">
                          {group.avgLatency !== null ? (
                            group.count > 1 && group.minLatency !== group.maxLatency ? (
                              <span>
                                ~{group.avgLatency} ms{' '}
                                <span className="text-xs text-slate-500">
                                  ({group.minLatency}–{group.maxLatency})
                                </span>
                              </span>
                            ) : (
                              `${group.avgLatency} ms`
                            )
                          ) : (
                            '—'
                          )}
                        </td>
                        <td className="px-4 py-3 text-rose-300 text-xs max-w-md truncate">
                          {group.status === 'degraded' && group.count > 1 ? (
                            <span className="text-amber-300">
                              Response time exceeded latency threshold
                            </span>
                          ) : group.error_message ? (
                            <span className={group.status === 'degraded' ? 'text-amber-300' : 'text-rose-300'}>
                              {group.error_message}
                            </span>
                          ) : (
                            <span className="text-slate-500">Passing health check</span>
                          )}
                        </td>
                      </tr>

                      {isExpanded && (
                        <tr className="bg-slate-950/50">
                          <td colSpan={6} className="px-8 py-3">
                            <div className="text-xs text-slate-400 mb-2">
                              Individual checks in this streak ({group.count}):
                            </div>
                            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                              {group.items.map((item) => (
                                <div
                                  key={item.id}
                                  className="flex items-center justify-between px-3 py-1.5 rounded-lg bg-slate-900 border border-slate-800 text-xs"
                                >
                                  <span className="text-slate-300">
                                    {item.checked_at ? new Date(item.checked_at).toLocaleString() : '—'}
                                  </span>
                                  <span className="text-slate-400">
                                    {item.response_time_ms !== null ? `${item.response_time_ms} ms` : '—'}
                                  </span>
                                </div>
                              ))}
                            </div>
                          </td>
                        </tr>
                      )}
                    </Fragment>
                  );
                })}
              </tbody>
            </table>
          </div>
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
