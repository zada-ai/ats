import React from 'react';

const TONE_MAP = {
  'Officially verified': 'bg-emerald-50 text-emerald-800 border-emerald-200',
  'Officially Verified': 'bg-emerald-50 text-emerald-800 border-emerald-200',
  Active: 'bg-emerald-50 text-emerald-800 border-emerald-200',
  Approved: 'bg-emerald-50 text-emerald-800 border-emerald-200',
  Delivered: 'bg-emerald-50 text-emerald-800 border-emerald-200',
  Fit: 'bg-emerald-50 text-emerald-800 border-emerald-200',
  Issued: 'bg-emerald-50 text-emerald-800 border-emerald-200',
  Selected: 'bg-emerald-50 text-emerald-800 border-emerald-200',
  Paid: 'bg-emerald-50 text-emerald-800 border-emerald-200',
  Confirmed: 'bg-emerald-50 text-emerald-800 border-emerald-200',
  'Checked In': 'bg-emerald-50 text-emerald-800 border-emerald-200',
  Contacted: 'bg-emerald-50 text-emerald-800 border-emerald-200',
  'Employer Selected': 'bg-emerald-50 text-emerald-800 border-emerald-200',
  'Ready for Deployment': 'bg-emerald-50 text-emerald-800 border-emerald-200',

  'Staff reviewed': 'bg-[#1B3054]/10 text-[#1B3054] border-[#1B3054]/20',
  'OCR extracted': 'bg-[#1B3054]/10 text-[#1B3054] border-[#1B3054]/20',
  'OCR Extracted': 'bg-[#1B3054]/10 text-[#1B3054] border-[#1B3054]/20',
  'OCR Processing': 'bg-[#E7BD5A]/20 text-[#1B3054] border-[#E7BD5A]/60',
  Queued: 'bg-[#E7BD5A]/20 text-[#1B3054] border-[#E7BD5A]/60',
  'Submitted to Admin': 'bg-[#1B3054]/10 text-[#1B3054] border-[#1B3054]/20',
  'Under Review': 'bg-[#1B3054]/10 text-[#1B3054] border-[#1B3054]/20',
  Shortlisted: 'bg-[#1B3054]/10 text-[#1B3054] border-[#1B3054]/20',
  'Interview Scheduled': 'bg-[#1B3054]/10 text-[#1B3054] border-[#1B3054]/20',
  Protector: 'bg-[#1B3054]/10 text-[#1B3054] border-[#1B3054]/20',
  Medical: 'bg-[#1B3054]/10 text-[#1B3054] border-[#1B3054]/20',
  Visa: 'bg-[#1B3054]/10 text-[#1B3054] border-[#1B3054]/20',

  Pending: 'bg-[#E7BD5A]/20 text-[#1B3054] border-[#E7BD5A]/60',
  'Pending Verification': 'bg-[#E7BD5A]/20 text-[#1B3054] border-[#E7BD5A]/60',
  Scheduled: 'bg-[#E7BD5A]/20 text-[#1B3054] border-[#E7BD5A]/60',
  Invited: 'bg-[#E7BD5A]/20 text-[#1B3054] border-[#E7BD5A]/60',
  Matched: 'bg-[#E7BD5A]/20 text-[#1B3054] border-[#E7BD5A]/60',
  'Needs correction': 'bg-amber-50 text-amber-800 border-amber-200',
  'Needs Correction': 'bg-amber-50 text-amber-800 border-amber-200',
  'On Hold': 'bg-amber-50 text-amber-800 border-amber-200',

  Mismatch: 'bg-rose-50 text-rose-800 border-rose-200',
  Expired: 'bg-rose-50 text-rose-800 border-rose-200',
  Unavailable: 'bg-slate-100 text-[#4C5B77] border-slate-200',
  Reversed: 'bg-rose-50 text-rose-800 border-rose-200',
  Declined: 'bg-rose-50 text-rose-800 border-rose-200',
  Rejected: 'bg-rose-50 text-rose-800 border-rose-200',
  Failed: 'bg-rose-50 text-rose-800 border-rose-200',
  'Pending Configuration': 'bg-amber-50 text-amber-800 border-amber-200',
  'Skipped (Opt-out)': 'bg-slate-100 text-[#4C5B77] border-slate-200',
};

export function StatusBadge({ label }) {
  const cls = TONE_MAP[label] || 'bg-slate-100 text-[#4C5B77] border-slate-200';
  return (
    <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border ${cls}`}>
      {label}
    </span>
  );
}

export function QrPassSvg({ token = 'FR-QR-8841-1046', size = 112 }) {
  const cells = 11;
  const seed = token.split('').reduce((acc, ch, i) => acc + ch.charCodeAt(0) * (i + 7), 0);
  const rects = [];

  for (let r = 0; r < cells; r++) {
    for (let c = 0; c < cells; c++) {
      const isCorner =
        (r < 3 && c < 3) ||
        (r < 3 && c >= cells - 3) ||
        (r >= cells - 3 && c < 3);
      const bit = ((seed + r * 31 + c * 17 + r * c * 13) % 5) < 2;
      if (isCorner || bit) {
        rects.push(
          <rect
            key={`${r}-${c}`}
            x={c * 10 + 5}
            y={r * 10 + 5}
            width={8.5}
            height={8.5}
            rx={1.5}
            fill={isCorner ? '#1B3054' : '#4C5B77'}
          />
        );
      }
    }
  }

  return (
    <div className="inline-flex flex-col items-center p-2.5 bg-white rounded-xl border border-[#DCE2EC] shadow-sm">
      <svg width={size} height={size} viewBox="0 0 120 120" aria-label={`QR Pass ${token}`}>
        <rect width="120" height="120" fill="#ffffff" rx="8" />
        {rects}
      </svg>
      <span className="mt-1.5 text-[10px] font-semibold text-[#1B3054] tracking-tight">
        {token}
      </span>
    </div>
  );
}
