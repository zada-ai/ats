import React from 'react';

const TONE_MAP = {
  'Officially verified': 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
  Active: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
  Approved: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
  Delivered: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
  Fit: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
  Issued: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
  Selected: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
  Paid: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
  Confirmed: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
  'Checked In': 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
  Contacted: 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',

  'Staff reviewed': 'bg-sky-500/15 text-sky-300 border-sky-500/30',
  'OCR extracted': 'bg-sky-500/15 text-sky-300 border-sky-500/30',
  'Submitted to Admin': 'bg-sky-500/15 text-sky-300 border-sky-500/30',
  'Under Review': 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30',
  Shortlisted: 'bg-sky-500/15 text-sky-300 border-sky-500/30',
  'Interview Scheduled': 'bg-indigo-500/15 text-indigo-300 border-indigo-500/30',
  Protector: 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30',
  Medical: 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30',
  Visa: 'bg-cyan-500/15 text-cyan-300 border-cyan-500/30',

  Pending: 'bg-amber-500/15 text-amber-300 border-amber-500/30',
  Scheduled: 'bg-amber-500/15 text-amber-300 border-amber-500/30',
  Invited: 'bg-amber-500/15 text-amber-300 border-amber-500/30',
  Matched: 'bg-amber-500/15 text-amber-300 border-amber-500/30',
  'Needs correction': 'bg-orange-500/15 text-orange-300 border-orange-500/30',
  'Needs Correction': 'bg-orange-500/15 text-orange-300 border-orange-500/30',
  'On Hold': 'bg-amber-500/15 text-amber-300 border-amber-500/30',

  Mismatch: 'bg-rose-500/15 text-rose-300 border-rose-500/30',
  Expired: 'bg-rose-500/15 text-rose-300 border-rose-500/30',
  Unavailable: 'bg-slate-500/20 text-slate-300 border-slate-500/30',
  Reversed: 'bg-rose-500/15 text-rose-300 border-rose-500/30',
  Declined: 'bg-rose-500/15 text-rose-300 border-rose-500/30',
};

export function StatusBadge({ label }) {
  const cls = TONE_MAP[label] || 'bg-slate-700/40 text-slate-300 border-slate-600/40';
  return (
    <span className={`inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border ${cls}`}>
      {label}
    </span>
  );
}

export function QrPassSvg({ token = 'FR-QR-8841-1046', size = 112 }) {
  // Deterministic visual QR matrix from token hash (zero CNIC stored)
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
            fill={isCorner ? '#0284c7' : '#0f172a'}
          />
        );
      }
    }
  }

  return (
    <div className="inline-flex flex-col items-center p-2.5 bg-white rounded-xl shadow-inner border border-slate-200">
      <svg width={size} height={size} viewBox="0 0 120 120" aria-label={`QR Pass ${token}`}>
        <rect width="120" height="120" fill="#ffffff" rx="8" />
        {rects}
      </svg>
      <span className="mt-1.5 font-mono text-[10px] font-semibold text-slate-700 tracking-tight">
        {token}
      </span>
    </div>
  );
}
