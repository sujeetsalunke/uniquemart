import React from 'react';
import { AlertCircle, CheckCircle2, Info, AlertTriangle } from 'lucide-react';

export type AlertVariant = 'success' | 'error' | 'warning' | 'info';

const ALERT_STYLES: Record<AlertVariant, { container: string; iconColor: string; Icon: React.ComponentType<{ className?: string }> }> = {
  success: {
    container: 'bg-[#16A34A]/[0.06] border-[#16A34A]/30 text-slate-900',
    iconColor: 'text-[#16A34A]',
    Icon: CheckCircle2,
  },
  error: {
    container: 'bg-[#DC2626]/[0.06] border-[#DC2626]/30 text-slate-900',
    iconColor: 'text-[#DC2626]',
    Icon: AlertCircle,
  },
  warning: {
    container: 'bg-[#F59E0B]/[0.08] border-[#F59E0B]/40 text-slate-900',
    iconColor: 'text-[#D97706]',
    Icon: AlertTriangle,
  },
  info: {
    container: 'bg-[#0284C7]/[0.06] border-[#0284C7]/30 text-slate-900',
    iconColor: 'text-[#0284C7]',
    Icon: Info,
  },
};

interface AlertProps {
  variant?: AlertVariant;
  title?: string;
  children: React.ReactNode;
  className?: string;
}

export function Alert({ variant = 'info', title, children, className = '' }: AlertProps) {
  const { container, iconColor, Icon } = ALERT_STYLES[variant];

  return (
    <div
      role={variant === 'error' ? 'alert' : 'status'}
      className={`flex items-start gap-3 rounded-xl border px-4 py-3.5 text-sm leading-relaxed ${container} ${className}`}
    >
      <Icon className={`w-5 h-5 shrink-0 mt-0.5 ${iconColor}`} />
      <div className="min-w-0 flex-1 space-y-0.5">
        {title && <p className="font-heading font-bold text-slate-900 text-sm">{title}</p>}
        <div className="text-slate-700 text-[13px] sm:text-sm">{children}</div>
      </div>
    </div>
  );
}
