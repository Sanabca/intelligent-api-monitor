import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { ExternalLink, Pause, Play, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Link } from 'react-router-dom';
import StatusBadge from '../components/StatusBadge';
import { useFeedback } from '../context/FeedbackContext';
import { api, extractErrorMessage } from '../lib/api';

const INITIAL_FORM = {
  name: '',
  url: '',
  check_interval: 60,
  timeout_seconds: 10,
  expected_status: 200,
  failure_threshold: 3,
  latency_threshold_ms: 2000,
};

export default function EndpointsPage() {
  const queryClient = useQueryClient();
  const { toast, confirm } = useFeedback();
  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState(INITIAL_FORM);
  const [formError, setFormError] = useState('');

  const { data, isLoading } = useQuery({
    queryKey: ['endpoints'],
    queryFn: async () => (await api.get('/endpoints')).data,
    refetchInterval: 30000,
  });

  const createMutation = useMutation({
    mutationFn: (payload) => api.post('/endpoints', payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['endpoints'] });
      queryClient.invalidateQueries({ queryKey: ['dashboard'] });
      setForm(INITIAL_FORM);
      setFormError('');
      setShowForm(false);
      toast.success('Endpoint added successfully.');
    },
    onError: (err) => {
      const msg = extractErrorMessage(err);
      setFormError(msg);
      toast.error(msg);
    },
  });

  const toggleMutation = useMutation({
    mutationFn: ({ id, is_active }) => api.patch(`/endpoints/${id}`, { is_active }),
    onSuccess: (_res, variables) => {
      queryClient.invalidateQueries({ queryKey: ['endpoints'] });
      queryClient.invalidateQueries({ queryKey: ['dashboard'] });
      toast.success(variables.is_active ? 'Endpoint monitoring resumed.' : 'Endpoint monitoring paused.');
    },
    onError: (err) => toast.error(extractErrorMessage(err)),
  });

  const deleteMutation = useMutation({
    mutationFn: (id) => api.delete(`/endpoints/${id}`),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['endpoints'] });
      queryClient.invalidateQueries({ queryKey: ['dashboard'] });
      toast.success('Endpoint deleted successfully.');
    },
    onError: (err) => toast.error(extractErrorMessage(err)),
  });

  async function handleToggle(ep) {
    const action = ep.is_active ? 'Pause' : 'Resume';
    const ok = await confirm({
      title: `${action} Endpoint?`,
      message: ep.is_active
        ? `Are you sure you want to pause monitoring for "${ep.name}"?`
        : `Resume monitoring checks for "${ep.name}"?`,
      confirmLabel: action,
      variant: ep.is_active ? 'warning' : 'primary',
    });
    if (ok) {
      toggleMutation.mutate({ id: ep.id, is_active: !ep.is_active });
    }
  }

  async function handleDelete(ep) {
    const ok = await confirm({
      title: 'Delete Endpoint?',
      message: `Are you sure you want to delete "${ep.name}"? Its monitoring history and incidents will be permanently removed.`,
      confirmLabel: 'Delete',
      variant: 'danger',
    });
    if (ok) {
      deleteMutation.mutate(ep.id);
    }
  }

  function handleSubmit(e) {
    e.preventDefault();
    setFormError('');
    createMutation.mutate({
      ...form,
      check_interval: Number(form.check_interval),
      timeout_seconds: Number(form.timeout_seconds),
      expected_status: Number(form.expected_status),
      failure_threshold: Number(form.failure_threshold),
      latency_threshold_ms: Number(form.latency_threshold_ms),
    });
  }

  const endpoints = data?.data || [];

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-semibold text-white">Monitored Endpoints</h1>
          <p className="text-sm text-slate-400">Configure public HTTP/HTTPS GET endpoints and health thresholds.</p>
        </div>

        <button
          onClick={() => setShowForm((v) => !v)}
          className="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium transition cursor-pointer"
        >
          <Plus className="w-4 h-4" />
          {showForm ? 'Cancel' : 'Add Endpoint'}
        </button>
      </div>

      {showForm && (
        <form onSubmit={handleSubmit} className="bg-slate-900 border border-slate-800 rounded-xl p-6 space-y-4">
          <h2 className="text-base font-medium text-white">New Endpoint</h2>

          {formError && (
            <div className="p-3 rounded-lg bg-rose-500/10 border border-rose-500/30 text-sm text-rose-300">
              {formError}
            </div>
          )}

          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label className="block text-sm text-slate-300 mb-1">Name</label>
              <input
                type="text"
                required
                value={form.name}
                onChange={(e) => setForm({ ...form, name: e.target.value })}
                placeholder="Payment API"
                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-white"
              />
            </div>

            <div>
              <label className="block text-sm text-slate-300 mb-1">Public GET URL</label>
              <input
                type="url"
                required
                value={form.url}
                onChange={(e) => setForm({ ...form, url: e.target.value })}
                placeholder="https://api.example.com/health"
                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-white"
              />
            </div>

            <div>
              <label className="block text-sm text-slate-300 mb-1">Interval (seconds, min 60)</label>
              <input
                type="number"
                min={60}
                max={3600}
                value={form.check_interval}
                onChange={(e) => setForm({ ...form, check_interval: e.target.value })}
                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-white"
              />
            </div>

            <div>
              <label className="block text-sm text-slate-300 mb-1">Timeout (seconds)</label>
              <input
                type="number"
                min={1}
                max={30}
                value={form.timeout_seconds}
                onChange={(e) => setForm({ ...form, timeout_seconds: e.target.value })}
                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-white"
              />
            </div>

            <div>
              <label className="block text-sm text-slate-300 mb-1">Expected HTTP Status</label>
              <input
                type="number"
                min={100}
                max={599}
                value={form.expected_status}
                onChange={(e) => setForm({ ...form, expected_status: e.target.value })}
                className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-white"
              />
            </div>

            <div>
              <label className="block text-sm text-slate-300 mb-1">Failure Threshold / Latency (ms)</label>
              <div className="grid grid-cols-2 gap-2">
                <input
                  type="number"
                  min={1}
                  max={20}
                  value={form.failure_threshold}
                  onChange={(e) => setForm({ ...form, failure_threshold: e.target.value })}
                  className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-white"
                />
                <input
                  type="number"
                  min={100}
                  max={30000}
                  value={form.latency_threshold_ms}
                  onChange={(e) => setForm({ ...form, latency_threshold_ms: e.target.value })}
                  className="w-full px-3 py-2 rounded-lg bg-slate-950 border border-slate-700 text-white"
                />
              </div>
            </div>
          </div>

          <button
            type="submit"
            disabled={createMutation.isPending}
            className="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-white text-sm font-medium cursor-pointer"
          >
            {createMutation.isPending ? 'Saving...' : 'Save Endpoint'}
          </button>
        </form>
      )}

      <div className="bg-slate-900 border border-slate-800 rounded-xl overflow-hidden">
        {isLoading ? (
          <div className="p-6 text-slate-400">Loading endpoints...</div>
        ) : endpoints.length === 0 ? (
          <div className="p-8 text-center text-slate-400">No endpoints configured yet. Click "Add Endpoint" to start monitoring.</div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="bg-slate-950/60 text-slate-400 border-b border-slate-800">
                <tr>
                  <th className="px-4 py-3 font-medium">Endpoint</th>
                  <th className="px-4 py-3 font-medium">Status</th>
                  <th className="px-4 py-3 font-medium">Interval</th>
                  <th className="px-4 py-3 font-medium">Failures</th>
                  <th className="px-4 py-3 font-medium text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800">
                {endpoints.map((ep) => (
                  <tr key={ep.id} className="hover:bg-slate-800/30">
                    <td className="px-4 py-3">
                      <Link to={`/endpoints/${ep.id}`} className="font-medium text-white hover:text-indigo-400 flex items-center gap-1.5">
                        {ep.name}
                        <ExternalLink className="w-3.5 h-3.5 text-slate-500" />
                      </Link>
                      <div className="text-xs text-slate-400 truncate max-w-md">{ep.url}</div>
                    </td>
                    <td className="px-4 py-3">
                      <div className="flex items-center gap-2">
                        <StatusBadge status={ep.current_status} />
                        {!ep.is_active && <span className="text-xs text-slate-500">(paused)</span>}
                      </div>
                    </td>
                    <td className="px-4 py-3 text-slate-300">{ep.check_interval}s</td>
                    <td className="px-4 py-3 text-slate-300">
                      {ep.consecutive_failures} / {ep.failure_threshold}
                    </td>
                    <td className="px-4 py-3 text-right space-x-2">
                      <button
                        onClick={() => handleToggle(ep)}
                        disabled={toggleMutation.isPending}
                        title={ep.is_active ? 'Pause' : 'Resume'}
                        className="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
                      >
                        {ep.is_active ? <Pause className="w-4 h-4" /> : <Play className="w-4 h-4" />}
                      </button>
                      <button
                        onClick={() => handleDelete(ep)}
                        disabled={deleteMutation.isPending}
                        title="Delete"
                        className="p-1.5 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-slate-800 disabled:opacity-50 cursor-pointer"
                      >
                        <Trash2 className="w-4 h-4" />
                      </button>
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
