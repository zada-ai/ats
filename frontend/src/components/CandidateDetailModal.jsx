import React, { useEffect, useState } from 'react';
import { X, ShieldCheck, FileText, Briefcase, MapPin, Phone, Mail, Award, Download } from 'lucide-react';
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
      className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1B3054]/55 backdrop-blur-sm"
      onClick={onClose}
    >
      <div
        className="w-full max-w-3xl max-h-[88vh] overflow-y-auto rounded-2xl bg-white border border-[#DCE2EC] shadow-2xl"
        onClick={(e) => e.stopPropagation()}
      >
        <div className="sticky top-0 z-10 px-6 py-4 bg-[#1B3054] text-white flex items-center justify-between">
          <div className="flex items-center gap-3">
            <div className="w-1.5 h-8 rounded-full bg-[#E7BD5A]" />
            <div>
              <h3 className="text-base font-bold text-white">
                {cand ? cand.full_name : 'Loading Candidate Profile...'}
              </h3>
              {cand && (
                <p className="text-xs text-[#E7BD5A] font-medium">
                  {cand.candidate_code} • {cand.preferred_trade} ({cand.experience_years} yrs)
                </p>
              )}
            </div>
          </div>
          <button
            onClick={onClose}
            className="p-2 rounded-xl bg-white/10 hover:bg-white/20 text-white transition"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        {loading || !cand ? (
          <div className="p-8 text-center text-sm text-[#4C5B77]">Loading candidate details...</div>
        ) : (
          <div className="p-6 space-y-6 bg-[#F7F9FC]">
            {/* Status & Identity Grid */}
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div className="p-4 rounded-2xl bg-white border border-[#DCE2EC] space-y-2">
                <div className="flex items-center justify-between">
                  <span className="text-xs font-semibold text-[#4C5B77]">Identity &amp; Contact</span>
                  <StatusBadge label={cand.identity_verification_status} />
                </div>
                <div className="text-xs space-y-1 text-[#4C5B77]">
                  <div>Father: <span className="text-[#1B3054] font-medium">{cand.father_name || '—'}</span></div>
                  <div>CNIC: <span className="text-[#1B3054] font-semibold">{cand.cnic_masked}</span></div>
                  <div>Passport: <span className="text-[#1B3054] font-medium">{cand.passport_no_masked || '—'}</span> (Exp: {cand.passport_expiry?.slice(0, 10) || '—'})</div>
                  <div className="flex items-center gap-1.5 pt-1 text-[#1B3054]">
                    <Phone className="w-3.5 h-3.5 text-[#4C5B77]" /> {cand.phone}
                  </div>
                  {cand.email && (
                    <div className="flex items-center gap-1.5 text-[#1B3054]">
                      <Mail className="w-3.5 h-3.5 text-[#4C5B77]" /> {cand.email}
                    </div>
                  )}
                  <div className="flex items-center gap-1.5 text-[#1B3054]">
                    <MapPin className="w-3.5 h-3.5 text-[#4C5B77]" /> {cand.city} • Availability: {cand.availability}
                  </div>
                </div>
              </div>

              <div className="p-4 rounded-2xl bg-white border border-[#DCE2EC] space-y-2.5">
                <div className="flex items-center justify-between">
                  <span className="text-xs font-semibold text-[#4C5B77]">Profile &amp; Skills</span>
                  <StatusBadge label={cand.status} />
                </div>
                <p className="text-xs text-[#4C5B77] leading-relaxed">{cand.cv_summary || 'No summary provided.'}</p>
                <div className="flex flex-wrap gap-1.5 pt-1">
                  {(cand.skills || []).map((s) => (
                    <span key={s} className="px-2 py-0.5 rounded-md bg-[#1B3054]/8 text-[#1B3054] border border-[#1B3054]/15 text-[11px] font-medium">
                      {s}
                    </span>
                  ))}
                </div>
                <div className="flex flex-wrap gap-1.5">
                  {(cand.certifications || []).map((c) => (
                    <span key={c} className="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-medium flex items-center gap-1">
                      <Award className="w-3 h-3" /> {c}
                    </span>
                  ))}
                </div>
              </div>
            </div>

            {/* Documents */}
            <div className="space-y-2.5">
              <h4 className="text-xs font-bold uppercase tracking-wider text-[#4C5B77] flex items-center gap-1.5">
                <FileText className="w-3.5 h-3.5 text-[#1B3054]" />
                Documents &amp; OCR ({cand.documents?.length || 0})
              </h4>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                {(cand.documents || []).map((doc) => (
                  <div key={doc.id} className="p-3.5 rounded-xl bg-white border border-[#DCE2EC] space-y-1.5">
                    <div className="flex items-center justify-between gap-2">
                      <span className="text-xs font-semibold text-[#1B3054]">
                        {doc.doc_type} <span className="text-[10px] text-[#4C5B77]">(v{doc.version || 1})</span>
                      </span>
                      <StatusBadge label={doc.verification_status} />
                    </div>
                    <div className="flex items-center justify-between gap-2 text-[11px] text-[#4C5B77]">
                      <span className="truncate">{doc.file_name} • OCR {doc.ocr_confidence}%</span>
                      <button
                        type="button"
                        onClick={() => api.downloadCandidateDocument(doc.id, doc.file_name).catch(() => {})}
                        className="inline-flex items-center gap-1 text-[#1B3054] font-semibold hover:underline shrink-0"
                      >
                        <Download className="w-3 h-3" /> Download
                      </button>
                    </div>
                    {doc.expiry_date && (
                      <div className="text-[10px] text-[#4C5B77]">Expires: {String(doc.expiry_date).slice(0, 10)}</div>
                    )}
                    {doc.rejection_reason && (
                      <div className="text-[10px] text-rose-700 font-medium">Rejected: {doc.rejection_reason}</div>
                    )}
                  </div>
                ))}
              </div>
            </div>

            {/* Applications */}
            <div className="space-y-2.5">
              <h4 className="text-xs font-bold uppercase tracking-wider text-[#4C5B77] flex items-center gap-1.5">
                <Briefcase className="w-3.5 h-3.5 text-[#1B3054]" />
                Job Applications &amp; Decisions ({cand.applications?.length || 0})
              </h4>
              {cand.applications?.length > 0 ? (
                <div className="space-y-2">
                  {cand.applications.map((app) => (
                    <div key={app.id} className="p-3.5 rounded-xl bg-white border border-[#DCE2EC] flex flex-wrap items-center justify-between gap-2">
                      <div>
                        <div className="text-xs font-semibold text-[#1B3054]">{app.demand?.title}</div>
                        <div className="text-[11px] text-[#4C5B77]">
                          {app.demand?.employer?.name} • Match {app.match_score}%
                        </div>
                        {app.recruiter_decision_reason && (
                          <div className="text-[11px] text-[#1B3054] mt-0.5 font-medium">{app.recruiter_decision_reason}</div>
                        )}
                      </div>
                      <StatusBadge label={app.status} />
                    </div>
                  ))}
                </div>
              ) : (
                <p className="text-xs text-[#4C5B77]">No active applications yet.</p>
              )}
            </div>

            <div className="p-3 rounded-xl bg-white border border-[#DCE2EC] text-[11px] text-[#4C5B77] flex items-center gap-2">
              <ShieldCheck className="w-4 h-4 text-emerald-600 shrink-0" />
              <span>
                Consent {cand.consent_version} • NADRA Ref: <span className="font-semibold text-[#1B3054]">{cand.nadra_ref || 'Pending'}</span>
              </span>
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
