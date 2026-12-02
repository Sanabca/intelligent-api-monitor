import { AlertCircle, AlertTriangle, CheckCircle2, Info, X } from 'lucide-react';
import { createContext, useCallback, useContext, useEffect, useRef, useState } from 'react';

const FeedbackContext = createContext(null);

const TOAST_STYLES = {
  success: {
    container: 'bg-slate-900 border-emerald-500/40 text-emerald-200',
    icon: CheckCircle2,
    iconColor: 'text-emerald-400',
  },
  error: {
    container: 'bg-slate-900 border-rose-500/40 text-rose-200',
    icon: AlertCircle,
    iconColor: 'text-rose-400',
  },
  info: {
    container: 'bg-slate-900 border-indigo-500/40 text-indigo-200',
    icon: Info,
    iconColor: 'text-indigo-400',
  },
};

const CONFIRM_BUTTON_STYLES = {
  danger: 'bg-rose-600 hover:bg-rose-500 text-white',
  success: 'bg-emerald-600 hover:bg-emerald-500 text-white',
  warning: 'bg-amber-600 hover:bg-amber-500 text-white',
  primary: 'bg-indigo-600 hover:bg-indigo-500 text-white',
};

export function FeedbackProvider({ children }) {
  const [toasts, setToasts] = useState([]);
  const [dialog, setDialog] = useState(null);
  const resolverRef = useRef(null);
  const nextIdRef = useRef(1);

  const dismissToast = useCallback((id) => {
    setToasts((prev) => prev.filter((item) => item.id !== id));
  }, []);

  const addToast = useCallback(
    (type, message) => {
      const id = nextIdRef.current++;
      setToasts((prev) => [...prev, { id, type, message }]);
      setTimeout(() => {
        dismissToast(id);
      }, 4000);
    },
    [dismissToast]
  );

  const toast = {
    success: (message) => addToast('success', message),
    error: (message) => addToast('error', message),
    info: (message) => addToast('info', message),
  };

  const closeDialog = useCallback((result) => {
    setDialog(null);
    if (resolverRef.current) {
      resolverRef.current(result);
      resolverRef.current = null;
    }
  }, []);

  const confirm = useCallback(
    ({
      title = 'Confirm Action',
      message = 'Are you sure you want to proceed?',
      confirmLabel = 'Confirm',
      cancelLabel = 'Cancel',
      variant = 'primary',
    } = {}) => {
      if (resolverRef.current) {
        resolverRef.current(false);
      }

      return new Promise((resolve) => {
        resolverRef.current = resolve;
        setDialog({ title, message, confirmLabel, cancelLabel, variant });
      });
    },
    []
  );

  useEffect(() => {
    if (!dialog) {
      return;
    }

    function handleKeyDown(e) {
      if (e.key === 'Escape') {
        closeDialog(false);
      }
    }

    window.addEventListener('keydown', handleKeyDown);
    return () => window.removeEventListener('keydown', handleKeyDown);
  }, [dialog, closeDialog]);

  return (
    <FeedbackContext.Provider value={{ toast, confirm }}>
      {children}

      {/* Toast Container */}
      <div className="fixed top-4 right-4 z-50 flex flex-col gap-2.5 max-w-sm w-full pointer-events-none px-4 sm:px-0">
        {toasts.map((item) => {
          const style = TOAST_STYLES[item.type] || TOAST_STYLES.info;
          const Icon = style.icon;
          return (
            <div
              key={item.id}
              role="alert"
              className={`pointer-events-auto flex items-start gap-3 p-3.5 rounded-xl border shadow-xl backdrop-blur ${style.container}`}
            >
              <Icon className={`w-5 h-5 shrink-0 mt-0.5 ${style.iconColor}`} />
              <p className="text-sm flex-1 leading-snug">{item.message}</p>
              <button
                type="button"
                onClick={() => dismissToast(item.id)}
                className="text-slate-400 hover:text-white transition cursor-pointer"
                aria-label="Close notification"
              >
                <X className="w-4 h-4" />
              </button>
            </div>
          );
        })}
      </div>

      {/* Confirmation Modal */}
      {dialog && (
        <div
          className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/75 backdrop-blur-sm"
          onClick={() => closeDialog(false)}
        >
          <div
            role="dialog"
            aria-modal="true"
            className="w-full max-w-md bg-slate-900 border border-slate-800 rounded-2xl p-6 shadow-2xl space-y-4"
            onClick={(e) => e.stopPropagation()}
          >
            <div className="flex items-start gap-3">
              <div
                className={`p-2 rounded-lg shrink-0 ${
                  dialog.variant === 'danger'
                    ? 'bg-rose-500/15 text-rose-400'
                    : dialog.variant === 'success'
                      ? 'bg-emerald-500/15 text-emerald-400'
                      : dialog.variant === 'warning'
                        ? 'bg-amber-500/15 text-amber-400'
                        : 'bg-indigo-500/15 text-indigo-400'
                }`}
              >
                <AlertTriangle className="w-5 h-5" />
              </div>
              <div className="space-y-1">
                <h3 className="text-base font-semibold text-white">{dialog.title}</h3>
                <p className="text-sm text-slate-400 leading-relaxed">{dialog.message}</p>
              </div>
            </div>

            <div className="flex items-center justify-end gap-2.5 pt-2">
              <button
                type="button"
                onClick={() => closeDialog(false)}
                className="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-sm font-medium transition cursor-pointer"
              >
                {dialog.cancelLabel}
              </button>
              <button
                type="button"
                onClick={() => closeDialog(true)}
                className={`px-4 py-2 rounded-lg text-sm font-medium transition cursor-pointer ${
                  CONFIRM_BUTTON_STYLES[dialog.variant] || CONFIRM_BUTTON_STYLES.primary
                }`}
              >
                {dialog.confirmLabel}
              </button>
            </div>
          </div>
        </div>
      )}
    </FeedbackContext.Provider>
  );
}

export function useFeedback() {
  const ctx = useContext(FeedbackContext);
  if (!ctx) {
    throw new Error('useFeedback must be used inside FeedbackProvider');
  }
  return ctx;
}
