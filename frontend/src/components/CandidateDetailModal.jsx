import React, { useEffect, useState } from 'react';
import { X, ShieldCheck, FileText, Briefcase, MapPin, Phone, Mail, Award } from 'lucide-react';
import { api } from '../api/client';
import { StatusBadge } from './Badges';

export function CandidateDetailModal({ candidateId, onClose }) {
  const [cand, setCand] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    if (!candidateId) return;
    setLoading(true);
    api
      .candidateDetail(candidateId)
      .then(setCand)
      .finally(() => setLoading(false));
  }, [candidateId]);

  if (!candidateId) return null;

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm"
      onClick={onClose}
    >
      <div
        className="w-full max-w-3xl max-h-[88vh] overflow-y-auto rounded-3xl bg-slate-900 border border-slate-700/80 shadow-2xl"
        onClick={(e) => e.stopPropagation()}
      >
        <div className="sticky top-0 z-10 px-6 py-4 bg-[#06142E]/95 backdrop-blur border-b border-slate-800 flex items-center justify-between">
          <div className="flex items-center gap-3">
            <div className="w-1.5 h-8 rounded-full bg-gradient-to-b from-cyan-400 to-blue-600" />
            <div>
              <h3 className="text-base font-bold text-white">
                {cand ? cand.full_name : 'Loading Candidate Profile...'}
              </h3>
              {cand && (
                <p className="text-xs text-sky-300 font-mono">
                  {cand.candidate_code} • {cand.preferred_trade} ({cand.experience_years} yrs)
                </p>
              )}
            </div>
          </div>
          <button
            onClick={onClose}
            className="p-2 rounded-xl bg-slate-800/80 hover:bg-slate-700 text-slate-300 hover:text-white transition"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        {loading || !cand ? (
          <div className="p-8 text-center text-sm text-slate-400">Loading candidate details...</div>
        ) : (
          <div className="p-6 space-y-6">
            {/* Status & Identity Grid */}
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div className="p-4 rounded-2xl bg-slate-950/80 border border-slate-800 space-y-2">
                <div className="flex items-center justify-between">
                  <span className="text-xs text-slate-400">Identity &amp; Contact</span>
                  <StatusBadge label={cand.identity_verification_status} />
                </div>
                <div className="text-xs space-y-1 text-slate-300">
                  <div>Father: <span className="text-white">{cand.father_name || '—'}</span></div>
                  <div>CNIC: <span className="font-mono text-sky-300">{cand.cnic_masked}</span></div>
                  <div>Passport: <span className="font-mono text-slate-200">{cand.passport_no_masked || '—'}</span> (Exp: {cand.passport_expiry?.slice(0, 10) || '—'})</div>
                  <div className="flex items-center gap-1.5 pt-1">
                    <Phone className="w-3.5 h-3.5 text-slate-500" /> {cand.phone}
                  </div>
                  {cand.email && (
                    <div className="flex items-center gap-1.5">
                      <Mail className="w-3.5 h-3.5 text-slate-500" /> {cand.email}
                    </div>
                  )}
                  <div className="flex items-center gap-1.5">
                    <MapPin className="w-3.5 h-3.5 text-slate-500" /> {cand.city} • Availability: {cand.availability}
                  </div>
                </div>
              </div>

              <div className="p-4 rounded-2xl bg-slate-950/80 border border-slate-800 space-y-2.5">
                <div className="flex items-center justify-between">
                  <span className="text-xs text-slate-400">Profile &amp; Skills</span>
                  <StatusBadge label={cand.status} />
                </div>
                <p className="text-xs text-slate-300 leading-relaxed">{cand.cv_summary || 'No summary provided.'}</p>
                <div className="flex flex-wrap gap-1.5 pt-1">
                  {(cand.skills || []).map((s) => (
                    <span key={s} className="px-2 py-0.5 rounded-md bg-sky-500/15 text-sky-300 border border-sky-500/25 text-[11px]">
                      {s}
                    </span>
                  ))}
                </div>
                <div className="flex flex-wrap gap-1.5">
                  {(cand.certifications || []).map((c) => (
                    <span key={c} className="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-300 border border-emerald-500/25 text-[11px] flex items-center gap-1">
                      <Award className="w-3 h-3" /> {c}
                    </span>
                  ))}
                </div>
              </div>
            </div>

            {/* Documents */}
            <div className="space-y-2.5">
              <h4 className="text-xs font-semibold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                <FileText className="w-3.5 h-3.5 text-sky-400" />
                Documents &amp; OCR ({cand.documents?.length || 0})
              </h4>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                {(cand.documents || []).map((doc) => (
                  <div key={doc.id} className="p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 space-y-1.5">
                    <div className="flex items-center justify-between gap-2">
                      <span className="text-xs font-semibold text-white">{doc.doc_type}</span>
                      <StatusBadge label={doc.verification_status} />
                    </div>
                    <div className="text-[11px] font-mono text-slate-400 truncate">
                      {doc.file_name} • OCR {doc.ocr_confidence}%
                    </div>
                  </div>
                ))}
              </div>
            </div>

            {/* Applications */}
            <div className="space-y-2.5">
              <h4 className="text-xs font-semibold uppercase tracking-wider text-slate-400 flex items-center gap-1.5">
                <Briefcase className="w-3.5 h-3.5 text-cyan-400" />
                Job Applications &amp; Decisions ({cand.applications?.length || 0})
              </h4>
              {cand.applications?.length > 0 ? (
                <div className="space-y-2">
                  {cand.applications.map((app) => (
                    <div key={app.id} className="p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 flex flex-wrap items-center justify-between gap-2">
                      <div>
                        <div className="text-xs font-semibold text-white">{app.demand?.title}</div>
                        <div className="text-[11px] text-slate-400">
                          {app.demand?.employer?.name} • Match {app.match_score}%
                        </div>
                        {app.recruiter_decision_reason && (
                          <div className="text-[11px] text-sky-300 mt-0.5">{app.recruiter_decision_reason}</div>
                        )}
                      </div>
                      <StatusBadge label={app.status} />
                    </div>
                  ))}
                </div>
              ) : (
                <p className="text-xs text-slate-500">No active applications yet.</p>
              )}
            </div>

            <div className="p-3 rounded-xl bg-slate-950/80 border border-slate-800 text-[11px] text-slate-400 flex items-center gap-2">
              <ShieldCheck className="w-4 h-4 text-emerald-400 shrink-0" />
              <span>
                Consent {cand.consent_version} • NADRA Ref: <span className="font-mono text-slate-200">{cand.nadra_ref || 'Pending'}</span>
              </span>
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
