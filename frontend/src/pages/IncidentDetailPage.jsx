import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { ArrowLeft, Bot, Clock } from 'lucide-react';
import { Link, useParams } from 'react-router-dom';
import StatusBadge from '../components/StatusBadge';
import { useFeedback } from '../context/FeedbackContext';
import { api, extractErrorMessage } from '../lib/api';

export default function IncidentDetailPage() {
  const { id } = useParams();
  const queryClient = useQueryClient();
  const { toast, confirm } = useFeedback();

  const { data, isLoading } = useQuery({
    queryKey: ['incident', id],
    queryFn: async () => (await api.get(`/incidents/${id}`)).data,
    refetchInterval: 15000,
  });

  const updateMutation = useMutation({
    mutationFn: (status) => api.patch(`/incidents/${id}`, { status }),
    onSuccess: (_res, status) => {
      queryClient.invalidateQueries({ queryKey: ['incident', id] });
      queryClient.invalidateQueries({ queryKey: ['incidents'] });
      queryClient.invalidateQueries({ queryKey: ['dashboard'] });
      toast.success(
        status === 'resolved' ? 'Incident marked as resolved.' : 'Incident marked as investigating.'
      );
    },
    onError: (err) => toast.error(extractErrorMessage(err)),
  });

  async function handleStatusChange(nextStatus) {
    const isResolve = nextStatus === 'resolved';
    const ok = await confirm({
      title: isResolve ? 'Resolve Incident?' : 'Mark as Investigating?',
      message: isResolve
        ? 'Are you sure you want to mark this incident as resolved?'
        : 'Confirm that you are actively investigating this incident.',
      confirmLabel: isResolve ? 'Mark Resolved' : 'Mark Investigating',
      variant: isResolve ? 'success' : 'warning',
    });
    if (ok) {
      updateMutation.mutate(nextStatus);
    }
  }

  if (isLoading) {
    return <div className="text-slate-400">Loading incident details...</div>;
  }

  const incident = data?.data;
  if (!incident) {
    return <div className="text-rose-400">Incident not found.</div>;
  }

  const analysis = incident.analysis;

  return (
    <div className="space-y-6">
      <div>
        <Link to="/incidents" className="inline-flex items-center gap-1.5 text-sm text-slate-400 hover:text-white mb-2">
          <ArrowLeft className="w-4 h-4" />
          Back to Incidents
        </Link>

        <div className="flex flex-wrap items-center justify-between gap-4">
          <div className="space-y-1">
            <div className="flex items-center gap-3 flex-wrap">
              <h1 className="text-2xl font-semibold text-white">{incident.title}</h1>
              <StatusBadge status={incident.status} />
              <StatusBadge status={incident.severity} />
            </div>
            <p className="text-sm text-slate-400">
              {incident.endpoint?.url} · {incident.error_summary}
            </p>
          </div>

          <div className="flex items-center gap-2">
            {incident.status === 'open' && (
              <button
                onClick={() => handleStatusChange('investigating')}
                disabled={updateMutation.isPending}
                className="px-3 py-1.5 rounded-lg bg-amber-500/20 hover:bg-amber-500/30 disabled:opacity-50 text-amber-300 text-sm font-medium border border-amber-500/30 cursor-pointer"
              >
                Mark Investigating
              </button>
            )}
            {incident.status !== 'resolved' && (
              <button
                onClick={() => handleStatusChange('resolved')}
                disabled={updateMutation.isPending}
                className="px-3 py-1.5 rounded-lg bg-emerald-500/20 hover:bg-emerald-500/30 disabled:opacity-50 text-emerald-300 text-sm font-medium border border-emerald-500/30 cursor-pointer"
              >
                Mark Resolved
              </button>
            )}
          </div>
        </div>
      </div>

      {/* AI Incident Analysis Card */}
      <div className="bg-slate-900 border border-indigo-500/30 rounded-xl p-6 space-y-5">
        <div className="flex items-center justify-between flex-wrap gap-2">
          <div className="flex items-center gap-2 text-indigo-300 font-medium">
            <Bot className="w-5 h-5" />
            <span>AI Incident Analysis</span>
          </div>
          {analysis && (
            <span className="text-xs px-2.5 py-1 rounded-full bg-indigo-500/15 text-indigo-300 border border-indigo-500/30 capitalize">
              Confidence: {analysis.confidence}
            </span>
          )}
        </div>

        {!analysis ? (
          <p className="text-sm text-slate-400">
            AI analysis is being generated in the background. Root causes and recommended actions will appear here shortly.
          </p>
        ) : (
          <div className="space-y-4">
            <div>
              <h3 className="text-xs uppercase tracking-wider text-slate-400 mb-1">Summary</h3>
              <p className="text-sm text-slate-200">{analysis.summary}</p>
            </div>

            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <h3 className="text-xs uppercase tracking-wider text-slate-400 mb-2">Possible Root Causes</h3>
                <ul className="list-disc list-inside space-y-1 text-sm text-slate-300">
                  {(analysis.root_causes || []).map((cause, idx) => (
                    <li key={idx}>{cause}</li>
                  ))}
                </ul>
              </div>

              <div>
                <h3 className="text-xs uppercase tracking-wider text-slate-400 mb-2">Recommended Actions</h3>
                <ol className="list-decimal list-inside space-y-1 text-sm text-slate-300">
                  {(analysis.recommended_actions || []).map((action, idx) => (
                    <li key={idx}>{action}</li>
                  ))}
                </ol>
              </div>
            </div>
          </div>
        )}
      </div>

      {/* Incident Timeline */}
      <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 space-y-4">
        <div className="flex items-center gap-2 font-medium text-white">
          <Clock className="w-4 h-4 text-slate-400" />
          <span>Timeline</span>
        </div>

        <div className="space-y-3">
          {(incident.timeline || []).map((entry, idx) => (
            <div key={idx} className="flex items-start justify-between gap-4 text-sm border-l-2 border-slate-700 pl-3">
              <div>
                <span className="font-medium text-slate-200 capitalize">{entry.event}</span>
                <p className="text-slate-400">{entry.message}</p>
              </div>
              <span className="text-xs text-slate-500 shrink-0">
                {entry.timestamp ? new Date(entry.timestamp).toLocaleString() : ''}
              </span>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
