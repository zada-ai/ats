import React from 'react';

export function BrandLogo({ variant = 'light', compact = false }) {
  const isDarkBg = variant === 'dark';

  return (
    <div className="flex items-center gap-3 select-none">
      <div
        className={`relative flex items-center justify-center w-10 h-10 rounded-xl shrink-0 border ${
          isDarkBg
            ? 'bg-white/10 border-[#E7BD5A]/45'
            : 'bg-[#1B3054] border-[#1B3054]'
        }`}
      >
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <circle cx="12" cy="12" r="9.5" stroke="#E7BD5A" strokeWidth="1.6" />
          <path
            d="M12 6.5V12L15.5 14"
            stroke="#FFFFFF"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
          />
          <circle cx="18.5" cy="5.5" r="2" fill="#E7BD5A" />
        </svg>
      </div>

      <div className="leading-tight">
        <div className="flex items-center gap-1.5">
          <span
            className={`text-base font-extrabold tracking-tight ${
              isDarkBg ? 'text-white' : 'text-[#1B3054]'
            }`}
          >
            24/7
          </span>
          <span className="text-base font-bold tracking-tight text-[#E7BD5A]">
            RECRUITMENT
          </span>
        </div>
        {!compact && (
          <p
            className={`text-[11px] font-medium tracking-wide ${
              isDarkBg ? 'text-slate-300' : 'text-[#4C5B77]'
            }`}
          >
            Foreign Recruit • OEP 5355/RWP
          </p>
        )}
      </div>
    </div>
  );
}
