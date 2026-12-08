import { clsx } from 'clsx';
import { twMerge } from 'tailwind-merge';

/**
 * Merge Tailwind CSS classes safely without style conflicts (shadcn-vue pattern).
 */
export function cn(...inputs) {
  return twMerge(clsx(inputs));
}
