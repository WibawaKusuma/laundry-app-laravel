import { toast } from 'vue-sonner';

const DEFAULT_TITLES = {
  success: 'Berhasil',
  error: 'Terjadi Kesalahan',
  warning: 'Peringatan',
  info: 'Informasi',
};

/**
 * Composable for triggering floating toast notifications via shadcn-vue Sonner (vue-sonner).
 * Completely replaces native browser alert() and provides swipe-to-dismiss feedback.
 */
export function useToast() {
  const notify = (message, type = 'success', options = {}) => {
    if (!message) return;
    const text = typeof message === 'string' ? message : (message?.message || String(message));
    const title = options.title || DEFAULT_TITLES[type] || DEFAULT_TITLES.success;

    const sonnerOptions = {
      description: text,
      duration: options.duration ?? 4200,
    };

    if (options.action?.label && typeof options.action?.onClick === 'function') {
      sonnerOptions.action = {
        label: options.action.label,
        onClick: options.action.onClick,
      };
    }

    const fn = toast[type] || toast.success;
    return fn(title, sonnerOptions);
  };

  return {
    success: (msg, opts) => notify(msg, 'success', opts),
    error: (msg, opts) => notify(msg, 'error', opts),
    warning: (msg, opts) => notify(msg, 'warning', opts),
    info: (msg, opts) => notify(msg, 'info', opts),
    show: notify,
  };
}
