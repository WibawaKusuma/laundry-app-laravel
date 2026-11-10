/**
 * Composable for triggering reactive floating toast notifications across the entire app.
 * Completely replaces native browser alert() and provides non-blocking, elegant feedback.
 */
export function useToast() {
  const notify = (message, type = 'success', options = {}) => {
    if (!message) return;
    const detail = {
      message: typeof message === 'string' ? message : (message?.message || String(message)),
      type,
      ...options,
    };

    if (typeof window !== 'undefined') {
      if (typeof window.$toast === 'function') {
        window.$toast(detail);
      } else {
        window.dispatchEvent(new CustomEvent('toast', { detail }));
      }
    }
  };

  return {
    success: (msg, opts) => notify(msg, 'success', opts),
    error: (msg, opts) => notify(msg, 'error', opts),
    warning: (msg, opts) => notify(msg, 'warning', opts),
    info: (msg, opts) => notify(msg, 'info', opts),
    show: notify,
  };
}

