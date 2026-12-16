export function UniqueStripe({ className = '' }: { className?: string }) {
  return (
    <div className={`h-[3px] w-full flex overflow-hidden ${className}`} aria-hidden="true">
      <div className="flex-1 bg-[#0077B6]" />
      <div className="flex-1 bg-[#D32027]" />
      <div className="flex-1 bg-[#159A49]" />
      <div className="flex-1 bg-[#F5B800]" />
    </div>
  );
}
