/**
 * Centralized color configuration for AidlY
 *
 * Priority colors: Progressive "heat" scale
 * - Low → Green (calm, safe, not pressing)
 * - Medium → Yellow (caution, needs attention)
 * - High → Orange (warning, should be handled soon)
 * - Urgent → Red (critical, top of the pile)
 *
 * Status colors: Workflow-oriented (cooler colors)
 * - Open → Blue (active, in progress, "we're on it")
 * - Pending → Yellow/Amber (waiting, customer action needed)
 * - Resolved → Green (done, looks good, positive closure)
 * - Closed → Gray (inactive, archived, conversation over)
 */

export const priorityColors = {
  low: {
    bg: 'bg-emerald-500',
    bgDark: '',
    text: 'text-white',
    textDark: '',
    border: 'border-transparent',
    borderDark: '',
    dot: 'bg-emerald-500',
    // For charts - green
    chart: '#10b981',
    chartOpacity: 'rgba(16, 185, 129, 0.7)',
  },
  medium: {
    bg: 'bg-amber-500',
    bgDark: '',
    text: 'text-white',
    textDark: '',
    border: 'border-transparent',
    borderDark: '',
    dot: 'bg-amber-500',
    // For charts - amber
    chart: '#f59e0b',
    chartOpacity: 'rgba(245, 158, 11, 0.7)',
  },
  high: {
    bg: 'bg-orange-500',
    bgDark: '',
    text: 'text-white',
    textDark: '',
    border: 'border-transparent',
    borderDark: '',
    dot: 'bg-orange-500',
    // For charts - orange
    chart: '#f97316',
    chartOpacity: 'rgba(249, 115, 22, 0.7)',
  },
  urgent: {
    bg: 'bg-rose-500',
    bgDark: '',
    text: 'text-white',
    textDark: '',
    border: 'border-transparent',
    borderDark: '',
    dot: 'bg-rose-500',
    // For charts - rose
    chart: '#f43f5e',
    chartOpacity: 'rgba(244, 63, 94, 0.7)',
  },
} as const;

export const statusColors = {
  open: {
    bg: 'bg-sky-500',
    bgDark: '',
    text: 'text-white',
    textDark: '',
    border: 'border-transparent',
    borderDark: '',
    dot: 'bg-sky-500',
    // For charts - sky
    chart: '#0ea5e9',
    chartOpacity: 'rgba(14, 165, 233, 0.7)',
  },
  pending: {
    bg: 'bg-amber-400',
    bgDark: '',
    text: 'text-white',
    textDark: '',
    border: 'border-transparent',
    borderDark: '',
    dot: 'bg-amber-400',
    // For charts - amber
    chart: '#fbbf24',
    chartOpacity: 'rgba(251, 191, 36, 0.7)',
  },
  resolved: {
    bg: 'bg-teal-500',
    bgDark: '',
    text: 'text-white',
    textDark: '',
    border: 'border-transparent',
    borderDark: '',
    dot: 'bg-teal-500',
    // For charts - teal
    chart: '#14b8a6',
    chartOpacity: 'rgba(20, 184, 166, 0.7)',
  },
  closed: {
    bg: 'bg-slate-400',
    bgDark: '',
    text: 'text-white',
    textDark: '',
    border: 'border-transparent',
    borderDark: '',
    dot: 'bg-slate-400',
    // For charts - slate
    chart: '#94a3b8',
    chartOpacity: 'rgba(148, 163, 184, 0.7)',
  },
  new: {
    bg: 'bg-indigo-500',
    bgDark: '',
    text: 'text-white',
    textDark: '',
    border: 'border-transparent',
    borderDark: '',
    dot: 'bg-indigo-500',
    // For charts - indigo
    chart: '#6366f1',
    chartOpacity: 'rgba(99, 102, 241, 0.7)',
  },
  cancelled: {
    bg: 'bg-pink-500',
    bgDark: '',
    text: 'text-white',
    textDark: '',
    border: 'border-transparent',
    borderDark: '',
    dot: 'bg-pink-500',
    // For charts - pink
    chart: '#ec4899',
    chartOpacity: 'rgba(236, 72, 153, 0.7)',
  },
  on_hold: {
    bg: 'bg-violet-500',
    bgDark: '',
    text: 'text-white',
    textDark: '',
    border: 'border-transparent',
    borderDark: '',
    dot: 'bg-violet-500',
    // For charts - violet
    chart: '#8b5cf6',
    chartOpacity: 'rgba(139, 92, 246, 0.7)',
  },
} as const;

export type Priority = keyof typeof priorityColors;
export type Status = keyof typeof statusColors;

/**
 * Get priority color configuration
 */
export function getPriorityColor(priority: string | undefined | null) {
  if (!priority) return priorityColors.medium;
  const key = priority.toLowerCase() as Priority;
  return priorityColors[key] || priorityColors.medium;
}

/**
 * Get status color configuration
 */
export function getStatusColor(status: string | undefined | null) {
  if (!status) return statusColors.open;
  const key = status.toLowerCase() as Status;
  return statusColors[key] || statusColors.open;
}

/**
 * Get priority label
 */
export function getPriorityLabel(priority: string | undefined | null): string {
  if (!priority) return 'Medium';
  return priority.charAt(0).toUpperCase() + priority.slice(1);
}

/**
 * Get status label
 */
export function getStatusLabel(status: string | undefined | null): string {
  if (!status) return 'Open';
  // Convert snake_case to Title Case
  return status
    .split('_')
    .map(word => word.charAt(0).toUpperCase() + word.slice(1))
    .join(' ');
}

/**
 * Get chart color for priority
 */
export function getPriorityChartColor(priority: string | undefined | null): string {
  if (!priority) return priorityColors.medium.chart;
  const key = priority.toLowerCase() as Priority;
  return priorityColors[key]?.chart || priorityColors.medium.chart;
}

/**
 * Get priority colors for charts (returns array of all priority colors)
 */
export function getAllPriorityChartColors(): string[] {
  return [
    priorityColors.low.chart,
    priorityColors.medium.chart,
    priorityColors.high.chart,
    priorityColors.urgent.chart,
  ];
}
