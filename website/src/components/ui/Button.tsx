import React from 'react';
import Link from 'next/link';

export type ButtonVariant = 'primary' | 'dark' | 'secondary' | 'success' | 'danger' | 'ghost';
export type ButtonSize = 'sm' | 'md' | 'lg';

const VARIANT_CLASSES: Record<ButtonVariant, string> = {
  primary:
    'bg-[#D32027] hover:bg-[#B4191F] text-white border border-[#D32027] shadow-[0_1px_2px_rgba(211,32,39,0.24)] hover:shadow-[0_8px_18px_-6px_rgba(211,32,39,0.4)] hover:-translate-y-0.5 active:translate-y-0',
  dark:
    'bg-[#121316] hover:bg-[#1C1E20] text-white border border-[#121316] shadow-sm hover:shadow-md hover:-translate-y-0.5 active:translate-y-0',
  secondary:
    'bg-white hover:bg-[#E8F7EE] text-[#181A1C] hover:text-[#0D632E] border border-[#E2E4E7] hover:border-[#159A49] shadow-[0_1px_2px_rgba(18,19,22,0.04)] hover:-translate-y-0.5 active:translate-y-0',
  success:
    'bg-[#159A49] hover:bg-[#117E3B] text-white border border-[#159A49] shadow-[0_1px_2px_rgba(21,154,73,0.24)] hover:shadow-[0_8px_18px_-6px_rgba(21,154,73,0.4)] hover:-translate-y-0.5 active:translate-y-0',
  danger:
    'bg-[#D32F34] hover:bg-[#B4191F] text-white border border-[#D32F34] shadow-sm hover:shadow-md hover:-translate-y-0.5 active:translate-y-0',
  ghost:
    'bg-transparent hover:bg-[#F3F5F7] text-[#5D5E61] hover:text-[#181A1C] border border-transparent',
};

const SIZE_CLASSES: Record<ButtonSize, string> = {
  sm: 'h-9 px-4 text-xs rounded-full gap-1.5',
  md: 'min-h-[44px] px-5 text-sm rounded-full gap-2',
  lg: 'min-h-[48px] px-6 text-sm sm:text-[15px] rounded-full gap-2.5',
};

export function buttonClasses(variant: ButtonVariant = 'primary', size: ButtonSize = 'md', extra = ''): string {
  return `inline-flex items-center justify-center font-heading font-semibold tracking-tight transition-all duration-200 cursor-pointer disabled:opacity-50 disabled:pointer-events-none select-none ${VARIANT_CLASSES[variant]} ${SIZE_CLASSES[size]} ${extra}`.trim();
}

interface ButtonProps extends React.ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: ButtonVariant;
  size?: ButtonSize;
}

export function Button({ variant = 'primary', size = 'md', className = '', children, ...props }: ButtonProps) {
  return (
    <button className={buttonClasses(variant, size, className)} {...props}>
      {children}
    </button>
  );
}

interface ButtonLinkProps {
  href: string;
  variant?: ButtonVariant;
  size?: ButtonSize;
  className?: string;
  children: React.ReactNode;
  onClick?: () => void;
}

export function ButtonLink({ href, variant = 'primary', size = 'md', className = '', children, onClick }: ButtonLinkProps) {
  return (
    <Link href={href} onClick={onClick} className={buttonClasses(variant, size, className)}>
      {children}
    </Link>
  );
}
