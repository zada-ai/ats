import React, { useEffect, useState } from 'react';
import {
  Search, FileCheck2, ShieldAlert, Sparkles, QrCode, Plane,
  Receipt, MessageSquare, AlertTriangle, RotateCcw, UserCheck, Eye, CheckCircle2, PlusCircle,
  Download, History, XCircle
} from 'lucide-react';
import { api } from '../api/client';
import { QrPassSvg, StatusBadge } from '../components/Badges';
import { CandidateDetailModal } from '../components/CandidateDetailModal';

const SUB_TABS = [
  { id: 'candidates', label: 'Talent Pool & OCR', icon: FileCheck2 },
  { id: 'demands', label: 'BEOE Demands & AI Match', icon: Sparkles },
  { id: 'delegations', label: 'Delegations & QR Desk', icon: QrCode },
  { id: 'processing', label: 'Overseas ERP', icon: Plane },
  { id: 'finance', label: 'Finance & Outbox', icon: Receipt },
];

export function RecruiterPortal({ user, onRefresh, onToast }) {
  const canApproveDocs = Boolean(
    user?.permissions?.includes('documents.approve') ||
    ['Super Admin', 'Administrator', 'Document Verifier'].includes(user?.role)
  );
  const [tab, setTab] = useState('candidates');
  const [candidates, setCandidates] = useState([]);
  const [selectedCand, setSelectedCand] = useState(null);
  const [modalCandId, setModalCandId] = useState(null);
  const [search, setSearch] = useState('');

  const [demands, setDemands] = useState([]);
  const [selectedDemand, setSelectedDemand] = useState(null);
  const [matchResult, setMatchResult] = useState(null);

  const [delegations, setDelegations] = useState([]);
  const [inviteCandId, setInviteCandId] = useState('');
  const [inviteSlot, setInviteSlot] = useState('10:00 AM');

  const [processing, setProcessing] = useState([]);
  const [finance, setFinance] = useState({ transactions: [], summary: {} });
  const [outbox, setOutbox] = useState([]);

  const [showTxnForm, setShowTxnForm] = useState(false);
  const [versionsMap, setVersionsMap] = useState({});
  const [rejectTarget, setRejectTarget] = useState(null);
  const [rejectReason, setRejectReason] = useState('');
  const [correctionTarget, setCorrectionTarget] = useState(null);
  const [correctionNotes, setCorrectionNotes] = useState('');
  const [txnForm, setTxnForm] = useState({
    type: 'Receipt',
    category: 'Authorized Protector & Processing Fee',
    description: 'Schedule A official receipt',
    amount_pkr: 24500,
  });

  async function loadAll() {
    const [c, d, del, proc, fin, out] = await Promise.all([
      api.candidates(search),
      api.demands(),
      api.delegations(),
      api.processing(),
      api.finance(),
      api.outbox(),
    ]);
    setCandidates(c);
    if (!selectedCand && c.length > 0) setSelectedCand(c[0]);
    else if (selectedCand) {
      const updated = c.find((x) => x.id === selectedCand.id);
      if (updated) setSelectedCand(updated);
    }
    if (!inviteCandId && c.length > 0) setInviteCandId(String(c[0].id));

    setDemands(d);
    if (!selectedDemand && d.length > 0) {
      setSelectedDemand(d[0]);
      api.demandMatches(d[0].id).then(setMatchResult);
    } else if (selectedDemand) {
      const updatedD = d.find((x) => x.id === selectedDemand.id);
      if (updatedD) {
        setSelectedDemand(updatedD);
        api.demandMatches(updatedD.id).then(setMatchResult);
      }
    }
    setDelegations(del);
    setProcessing(proc);
    setFinance(fin);
    setOutbox(out);
  }

  useEffect(() => {
    loadAll();
  }, [search]);

  async function handleSelectDemand(d) {
    setSelectedDemand(d);
    try {
      const res = await api.demandMatches(d.id);
      setMatchResult(res);
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  async function handleActivateDemand(d) {
    try {
      await api.updateDemand(d.id, { local_status: 'Active', source_status: 'Approved' });
      onToast(`Demand ${d.beoe_permission_no} approved & activated.`, 'success');
      await loadAll();
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  async function handleReviewDoc(docId, status, extra = {}) {
    try {
      await api.reviewDocument(docId, {
        verification_status: status,
        notes: extra.notes ?? (status === 'Staff reviewed' ? 'Verified legible against candidate profile.' : undefined),
        rejection_reason: extra.rejection_reason,
      });
      onToast(`Document marked "${status}" (Audit logged).`, 'success');
      setRejectTarget(null);
      setRejectReason('');
      setCorrectionTarget(null);
      setCorrectionNotes('');
      await loadAll();
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  async function handleToggleVersions(docId) {
    if (versionsMap[docId]) {
      setVersionsMap((prev) => {
        const copy = { ...prev };
        delete copy[docId];
        return copy;
      });
      return;
    }
    try {
      const list = await api.documentVersions(docId);
      setVersionsMap((prev) => ({ ...prev, [docId]: list }));
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  async function handleNadra(candId, simulate) {
    try {
      await api.nadraCheck(candId, simulate);
      onToast(`NADRA Sandbox check (${simulate}) completed & logged.`, 'success');
      await loadAll();
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  async function handleMatchDecision(matchItem, status) {
    if (!selectedDemand) return;
    try {
      await api.shortlistCandidate(selectedDemand.id, {
        candidate_id: matchItem.candidate.id,
        status,
        match_score: matchItem.match_score,
        reason: `Recruiter reviewed evidence (${matchItem.match_score}% match) and marked ${status}.`,
      });
      onToast(`${matchItem.candidate.full_name} marked "${status}".`, 'success');
      await handleSelectDemand(selectedDemand);
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  async function handleQrCheckin(token) {
    try {
      await api.checkinInvitation(token);
      onToast(`QR ${token} checked in at Rawalpindi desk.`, 'success');
      await loadAll();
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  async function handleIssueInvite(delegationId) {
    const cid = Number(inviteCandId || candidates[0]?.id);
    if (!cid) return;
    try {
      await api.inviteToDelegation(delegationId, {
        candidate_id: cid,
        slot_time: inviteSlot,
      });
      onToast(`QR Invite sent via WhatsApp (${inviteSlot}).`, 'success');
      await loadAll();
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  async function handleProcessingAdvance(item, patch) {
    try {
      await api.updateProcessing(item.id, patch);
      onToast(`Processing case #${item.id} updated.`, 'success');
      await loadAll();
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  async function handleCreateTxn(e) {
    e.preventDefault();
    try {
      await api.createFinance({
        ...txnForm,
        amount_pkr: Number(txnForm.amount_pkr),
      });
      onToast('Transaction recorded in append-only ledger.', 'success');
      setShowTxnForm(false);
      await loadAll();
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  async function handleReverseTxn(id) {
    try {
      await api.reverseFinance(id);
      onToast('Append-only reversal entry created.', 'success');
      await loadAll();
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  return (
    <div className="space-y-6">
      {/* Sub-navigation */}
      <div className="flex flex-wrap gap-2 p-1.5 rounded-2xl bg-white border border-[#DCE2EC]">
        {SUB_TABS.map((t) => {
          const Icon = t.icon;
          const active = tab === t.id;
          return (
            <button
              key={t.id}
              onClick={() => setTab(t.id)}
              className={`flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold transition ${
                active
                  ? 'bg-[#1B3054] text-white shadow-sm'
                  : 'text-[#4C5B77] hover:text-[#1B3054] hover:bg-[#E2E8F0]/70'
              }`}
            >
              <Icon className={`w-4 h-4 ${active ? 'text-[#E7BD5A]' : ''}`} />
              {t.label}
            </button>
          );
        })}
      </div>

      {/* TAB 1: TALENT POOL & OCR */}
      {tab === 'candidates' && (
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <div className="lg:col-span-5 p-5 rounded-2xl bg-white border border-[#DCE2EC] space-y-4">
            <div className="relative">
              <Search className="w-4 h-4 text-[#4C5B77] absolute left-3.5 top-3" />
              <input
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Search name, FR-CND code, trade, city..."
                className="w-full bg-white border border-[#DCE2EC] rounded-xl pl-10 pr-4 py-2.5 text-xs text-[#1B3054] placeholder-slate-500 focus:outline-none focus:border-[#1B3054]"
              />
            </div>

            <div className="space-y-2 max-h-[540px] overflow-y-auto pr-1">
              {candidates.map((c) => (
                <div
                  key={c.id}
                  onClick={() => setSelectedCand(c)}
                  className={`w-full cursor-pointer text-left p-3.5 rounded-xl border transition ${
                    selectedCand?.id === c.id
                      ? 'bg-[#E7BD5A]/15 border-[#1B3054] ring-1 ring-[#E7BD5A]/50'
                      : 'bg-[#F7F9FC] border-[#DCE2EC] hover:border-[#4C5B77]/50'
                  }`}
                >
                  <div className="flex items-center justify-between gap-2">
                    <span className="text-sm font-semibold text-[#1B3054]">{c.full_name}</span>
                    <StatusBadge label={c.identity_verification_status} />
                  </div>
                  <div className="mt-1 flex items-center justify-between text-xs text-[#4C5B77]">
                    <span>{c.preferred_trade} • {c.experience_years} yrs</span>
                    <span className="font-mono text-[11px]">{c.candidate_code}</span>
                  </div>
                  <div className="mt-2 flex items-center justify-between text-[11px] text-[#4C5B77]">
                    <span>CNIC: <span className="font-mono text-[#4C5B77]">{c.cnic_masked}</span></span>
                    <button
                      type="button"
                      onClick={(e) => {
                        e.stopPropagation();
                        setModalCandId(c.id);
                      }}
                      className="inline-flex items-center gap-1 text-[#1B3054] hover:text-[#1B3054] font-semibold"
                    >
                      <Eye className="w-3.5 h-3.5" /> View Modal
                    </button>
                  </div>
                </div>
              ))}
            </div>
          </div>

          <div className="lg:col-span-7 p-6 rounded-2xl bg-white border border-[#DCE2EC] space-y-5">
            {selectedCand ? (
              <>
                <div className="flex flex-wrap items-start justify-between gap-4 pb-4 border-b border-[#DCE2EC]">
                  <div>
                    <div className="flex items-center gap-2.5">
                      <h3 className="text-lg font-bold text-[#1B3054]">{selectedCand.full_name}</h3>
                      <span className="font-mono text-xs px-2 py-0.5 rounded bg-[#E2E8F0] text-[#1B3054]">
                        {selectedCand.candidate_code}
                      </span>
                    </div>
                    <p className="text-xs text-[#4C5B77] mt-1">
                      {selectedCand.preferred_trade} • {selectedCand.experience_years} yrs • {selectedCand.city} • CNIC{' '}
                      <span className="font-mono text-[#1B3054]">{selectedCand.cnic_masked}</span>
                    </p>
                  </div>
                  <div className="flex items-center gap-2">
                    <button
                      onClick={() => setModalCandId(selectedCand.id)}
                      className="px-3 py-1.5 rounded-lg bg-[#1B3054]/8 hover:bg-[#1B3054]/15 text-[#1B3054] border border-[#DCE2EC] text-xs font-semibold flex items-center gap-1.5 transition"
                    >
                      <Eye className="w-3.5 h-3.5" /> Full Profile Modal
                    </button>
                    <StatusBadge label={selectedCand.identity_verification_status} />
                  </div>
                </div>

                {/* NADRA Sandbox Adapter Controls */}
                <div className="p-4 rounded-xl bg-[#F7F9FC] border border-[#DCE2EC] space-y-3">
                  <div className="flex items-center justify-between flex-wrap gap-2">
                    <div>
                      <h4 className="text-xs font-semibold text-[#1B3054]">NADRA Verisys / Nishan Sandbox Adapter</h4>
                      <p className="text-[11px] text-[#4C5B77]">
                        Consent: {selectedCand.consent_version} • Ref:{' '}
                        <span className="font-mono text-[#1B3054]">{selectedCand.nadra_ref || 'Not checked yet'}</span>
                      </p>
                    </div>
                    <div className="flex gap-1.5">
                      <button
                        onClick={() => handleNadra(selectedCand.id, 'success')}
                        className="px-2.5 py-1.5 rounded-lg bg-emerald-600/20 hover:bg-emerald-600/30 text-emerald-700 border border-emerald-500/30 text-xs font-medium"
                      >
                        Run Verisys (Match)
                      </button>
                      <button
                        onClick={() => handleNadra(selectedCand.id, 'mismatch')}
                        className="px-2.5 py-1.5 rounded-lg bg-rose-600/20 hover:bg-rose-600/30 text-rose-700 border border-rose-500/30 text-xs font-medium"
                      >
                        Sim Mismatch
                      </button>
                      <button
                        onClick={() => handleNadra(selectedCand.id, 'unavailable')}
                        className="px-2.5 py-1.5 rounded-lg bg-[#E2E8F0] hover:bg-[#CBD5E1] text-[#1B3054] border border-[#DCE2EC] text-xs font-medium"
                      >
                        Sim Timeout
                      </button>
                    </div>
                  </div>
                </div>

                {/* Documents & OCR */}
                <div className="space-y-3">
                  <h4 className="text-xs font-semibold uppercase tracking-wider text-[#4C5B77]">
                    Document Intake, Local OCR &amp; Staff Review
                  </h4>
                  {(selectedCand.documents || []).map((doc) => (
                    <div key={doc.id} className="p-4 rounded-xl bg-[#F7F9FC] border border-[#DCE2EC] space-y-2.5">
                      <div className="flex items-center justify-between flex-wrap gap-2">
                        <div>
                          <span className="text-sm font-semibold text-[#1B3054]">{doc.doc_type}</span>
                          <span className="ml-2 text-xs text-[#4C5B77] font-semibold">v{doc.version || 1}</span>
                          <span className="ml-2 text-xs text-[#4C5B77]">{doc.file_name}</span>
                        </div>
                        <div className="flex items-center gap-2 flex-wrap">
                          <span className="text-[11px] text-[#1B3054] font-medium">OCR {doc.ocr_confidence}%</span>
                          {doc.expiry_date && (
                            <span className="text-[11px] text-[#4C5B77]">Exp: {String(doc.expiry_date).slice(0, 10)}</span>
                          )}
                          <StatusBadge label={doc.verification_status} />
                        </div>
                      </div>

                      {doc.mrz_data && (
                        <div className="p-2.5 rounded-lg bg-[#E7BD5A]/15 border border-[#E7BD5A]/50 text-[11px] text-[#1B3054] flex flex-wrap gap-3">
                          <span><strong>MRZ:</strong> {doc.mrz_data.format} ({doc.mrz_data.issuing_country})</span>
                          <span><strong>Passport:</strong> {doc.mrz_data.passport_number_masked}</span>
                          <span><strong>Check Digits:</strong> {doc.mrz_data.all_checks_valid ? 'Valid' : 'Failed'}</span>
                          {doc.mrz_data.cross_check && (
                            <span><strong>Profile Match:</strong> {doc.mrz_data.cross_check.name_matches_profile ? 'Matched' : 'Mismatch'}</span>
                          )}
                        </div>
                      )}

                      {doc.extracted_fields && (
                        <div className="grid grid-cols-2 sm:grid-cols-3 gap-2 text-[11px] bg-white p-2.5 rounded-lg border border-[#DCE2EC]">
                          {Object.entries(doc.extracted_fields).map(([k, v]) => (
                            <div key={k}>
                              <span className="text-[#4C5B77] block">{k}</span>
                              <span className="text-[#1B3054] font-medium break-words">
                                {typeof v === 'object' && v !== null ? JSON.stringify(v) : String(v)}
                              </span>
                            </div>
                          ))}
                        </div>
                      )}

                      {doc.rejection_reason && (
                        <p className="text-xs text-rose-700 font-medium flex items-center gap-1.5">
                          <XCircle className="w-3.5 h-3.5" /> Rejection Reason: {doc.rejection_reason}
                        </p>
                      )}

                      {doc.notes && (
                        <p className="text-xs text-amber-700 flex items-center gap-1.5">
                          <AlertTriangle className="w-3.5 h-3.5" /> {doc.notes}
                        </p>
                      )}

                      <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <div className="flex items-center gap-2">
                          <button
                            type="button"
                            onClick={() => api.downloadCandidateDocument(doc.id, doc.file_name).catch((e) => onToast(e.message, 'error'))}
                            className="px-2.5 py-1 rounded-lg bg-white hover:bg-[#F7F9FC] text-[#1B3054] border border-[#DCE2EC] text-xs font-semibold inline-flex items-center gap-1"
                          >
                            <Download className="w-3 h-3" /> Preview / Download
                          </button>
                          <button
                            type="button"
                            onClick={() => handleToggleVersions(doc.id)}
                            className="px-2.5 py-1 rounded-lg bg-white hover:bg-[#F7F9FC] text-[#4C5B77] border border-[#DCE2EC] text-xs font-semibold inline-flex items-center gap-1"
                          >
                            <History className="w-3 h-3" /> {versionsMap[doc.id] ? 'Hide Versions' : 'Versions'}
                          </button>
                        </div>
                        <div className="flex flex-wrap gap-1.5">
                          {canApproveDocs && (
                            <button
                              onClick={() => handleReviewDoc(doc.id, 'Officially verified')}
                              className="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition"
                            >
                              Approve
                            </button>
                          )}
                          <button
                            onClick={() => handleReviewDoc(doc.id, 'Staff reviewed')}
                            className="px-2.5 py-1 rounded-lg bg-[#1B3054]/8 hover:bg-[#1B3054]/15 text-[#1B3054] border border-[#DCE2EC] text-xs font-medium transition"
                          >
                            Staff Reviewed
                          </button>
                          <button
                            onClick={() => {
                              setCorrectionTarget(doc);
                              setCorrectionNotes(doc.notes || '');
                            }}
                            className="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-medium"
                          >
                            Request Correction
                          </button>
                          {canApproveDocs && (
                            <button
                              onClick={() => {
                                setRejectTarget(doc);
                                setRejectReason('');
                              }}
                              className="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-medium"
                            >
                              Reject
                            </button>
                          )}
                        </div>
                      </div>

                      {correctionTarget?.id === doc.id && (
                        <div className="p-3 rounded-xl bg-white border border-amber-200 space-y-2">
                          <input
                            value={correctionNotes}
                            onChange={(e) => setCorrectionNotes(e.target.value)}
                            placeholder="Explain what needs to be corrected..."
                            className="w-full brand-input px-3 py-1.5 text-xs"
                          />
                          <div className="flex gap-2 justify-end">
                            <button type="button" onClick={() => setCorrectionTarget(null)} className="px-2.5 py-1 text-xs text-[#4C5B77]">Cancel</button>
                            <button
                              type="button"
                              onClick={() => handleReviewDoc(doc.id, 'Needs correction', { notes: correctionNotes || 'Please upload a clearer copy.' })}
                              className="px-3 py-1 rounded-lg bg-amber-600 text-white text-xs font-semibold"
                            >
                              Send Correction Request
                            </button>
                          </div>
                        </div>
                      )}

                      {rejectTarget?.id === doc.id && (
                        <div className="p-3 rounded-xl bg-white border border-rose-200 space-y-2">
                          <input
                            value={rejectReason}
                            onChange={(e) => setRejectReason(e.target.value)}
                            placeholder="Mandatory rejection reason..."
                            className="w-full brand-input px-3 py-1.5 text-xs"
                          />
                          <div className="flex gap-2 justify-end">
                            <button type="button" onClick={() => setRejectTarget(null)} className="px-2.5 py-1 text-xs text-[#4C5B77]">Cancel</button>
                            <button
                              type="button"
                              onClick={() => handleReviewDoc(doc.id, 'Rejected', { rejection_reason: rejectReason })}
                              className="px-3 py-1 rounded-lg bg-rose-600 text-white text-xs font-semibold"
                            >
                              Confirm Reject
                            </button>
                          </div>
                        </div>
                      )}

                      {versionsMap[doc.id] && (
                        <div className="p-2.5 rounded-xl bg-white border border-[#DCE2EC] space-y-1.5">
                          <div className="text-[11px] font-bold text-[#1B3054]">Version History ({versionsMap[doc.id].length})</div>
                          {versionsMap[doc.id].map((ver) => (
                            <div key={ver.id} className="flex items-center justify-between text-[11px] text-[#4C5B77] border-t border-[#DCE2EC]/60 pt-1">
                              <span>
                                <strong>v{ver.version}</strong> • {ver.file_name} {ver.is_current ? '(Current)' : '(Archived)'}
                              </span>
                              <StatusBadge label={ver.verification_status} />
                            </div>
                          ))}
                        </div>
                      )}
                    </div>
                  ))}
                </div>
              </>
            ) : (
              <p className="text-sm text-[#4C5B77]">Select a candidate to inspect OCR and verification records.</p>
            )}
          </div>
        </div>
      )}

      {/* TAB 2: BEOE DEMANDS & AI MATCHING */}
      {tab === 'demands' && (
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <div className="lg:col-span-5 space-y-3">
            {demands.map((d) => (
              <div
                key={d.id}
                onClick={() => handleSelectDemand(d)}
                className={`w-full cursor-pointer text-left p-4 rounded-2xl border transition ${
                  selectedDemand?.id === d.id
                    ? 'bg-[#E7BD5A]/15 border-[#1B3054] ring-1 ring-[#E7BD5A]/50'
                    : 'bg-white border-[#DCE2EC] hover:border-[#4C5B77]/50'
                }`}
              >
                <div className="flex items-center justify-between gap-2">
                  <span className="font-mono text-xs text-[#1B3054]">{d.beoe_permission_no}</span>
                  <StatusBadge label={d.local_status} />
                </div>
                <h4 className="text-sm font-semibold text-[#1B3054] mt-1.5">{d.title}</h4>
                <p className="text-xs text-[#4C5B77] mt-1">
                  {d.employer?.name} • {d.country}
                </p>
                <div className="mt-2.5 flex items-center justify-between text-xs">
                  <span className="text-emerald-700 font-medium">
                    {d.remaining_vacancies} / {d.quantity} vacancies open
                  </span>
                  {d.local_status === 'Pending Verification' || d.local_status === 'Draft' ? (
                    <button
                      type="button"
                      onClick={(e) => {
                        e.stopPropagation();
                        handleActivateDemand(d);
                      }}
                      className="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-[11px] font-semibold flex items-center gap-1"
                    >
                      <CheckCircle2 className="w-3 h-3" /> Approve &amp; Activate
                    </button>
                  ) : (
                    <span className="font-mono text-[#4C5B77]">
                      {d.salary} {d.currency}
                    </span>
                  )}
                </div>
              </div>
            ))}
          </div>

          <div className="lg:col-span-7 p-6 rounded-2xl bg-white border border-[#DCE2EC] space-y-4">
            {matchResult?.blocked ? (
              <div className="p-5 rounded-xl bg-rose-500/10 border border-rose-500/30 text-rose-200 flex items-start gap-3">
                <ShieldAlert className="w-5 h-5 text-rose-700 shrink-0 mt-0.5" />
                <div>
                  <h4 className="text-sm font-semibold">Demand Blocked by Acceptance Gate (AT-04)</h4>
                  <p className="text-xs mt-1">{matchResult.reason}</p>
                </div>
              </div>
            ) : (
              <>
                <div className="flex items-center justify-between flex-wrap gap-2 pb-3 border-b border-[#DCE2EC]">
                  <div>
                    <h3 className="text-sm font-semibold text-[#1B3054] flex items-center gap-2">
                      <Sparkles className="w-4 h-4 text-[#1B3054]" />
                      Explainable Talent Matching — {selectedDemand?.standardized_trade}
                    </h3>
                    <p className="text-[11px] text-emerald-700/90 mt-0.5">
                      Fairness Guard: Photo, religion, ethnicity &amp; sex excluded from scoring. Human recruiter approves all shortlists.
                    </p>
                  </div>
                </div>

                <div className="space-y-3">
                  {(matchResult?.matches || []).map((m) => (
                    <div key={m.candidate.id} className="p-4 rounded-xl bg-[#F7F9FC] border border-[#DCE2EC] space-y-2.5">
                      <div className="flex items-center justify-between gap-2">
                        <button
                          type="button"
                          onClick={() => setModalCandId(m.candidate.id)}
                          className="text-left group"
                        >
                          <span className="text-sm font-semibold text-[#1B3054] group-hover:text-[#1B3054] underline decoration-slate-700">
                            {m.candidate.full_name}
                          </span>
                          <span className="ml-2 text-xs font-mono text-[#4C5B77]">{m.candidate.candidate_code}</span>
                        </button>
                        <div className="flex items-center gap-2">
                          <span className="px-2.5 py-0.5 rounded-full bg-[#1B3054] text-[#E7BD5A] text-xs font-bold">
                            {m.match_score}% Match
                          </span>
                          <StatusBadge label={m.application_status} />
                        </div>
                      </div>

                      <div className="flex flex-wrap gap-1.5 text-[11px]">
                        {m.matched_skills.map((s) => (
                          <span key={s} className="px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-700 border border-emerald-500/25">
                            ✓ {s}
                          </span>
                        ))}
                        {m.missing_evidence.map((s) => (
                          <span key={s} className="px-2 py-0.5 rounded bg-amber-500/15 text-[#9A6E12] border border-amber-500/25">
                            ! Missing: {s}
                          </span>
                        ))}
                      </div>

                      <div className="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <span className="text-[11px] text-[#4C5B77]">
                          {m.recruiter_decision_reason || 'Awaiting recruiter decision'}
                        </span>
                        <div className="flex gap-1.5">
                          <button
                            onClick={() => setModalCandId(m.candidate.id)}
                            className="px-2.5 py-1 rounded-lg bg-[#E2E8F0] hover:bg-slate-700 text-[#1B3054] text-xs font-medium flex items-center gap-1"
                          >
                            <Eye className="w-3 h-3" /> Details
                          </button>
                          <button
                            onClick={() => handleMatchDecision(m, 'Shortlisted')}
                            className="px-2.5 py-1 rounded-lg bg-[#1B3054] hover:bg-[#13233E] text-white text-xs font-medium"
                          >
                            Approve Shortlist
                          </button>
                          <button
                            onClick={() => handleMatchDecision(m, 'On Hold')}
                            className="px-2.5 py-1 rounded-lg bg-[#E2E8F0] hover:bg-slate-700 text-[#4C5B77] text-xs font-medium"
                          >
                            Hold
                          </button>
                        </div>
                      </div>
                    </div>
                  ))}
                </div>
              </>
            )}
          </div>
        </div>
      )}

      {/* TAB 3: DELEGATIONS & QR CHECK-IN */}
      {tab === 'delegations' && (
        <div className="space-y-6">
          {delegations.map((del) => (
            <div key={del.id} className="p-6 rounded-2xl bg-white border border-[#DCE2EC] space-y-5">
              <div className="flex flex-wrap items-start justify-between gap-4 pb-4 border-b border-[#DCE2EC]">
                <div>
                  <div className="flex items-center gap-2">
                    <h3 className="text-base font-bold text-[#1B3054]">{del.title}</h3>
                    <StatusBadge label={del.status} />
                  </div>
                  <p className="text-xs text-[#4C5B77] mt-1">
                    {del.venue} • {del.event_date?.slice(0, 16).replace('T', ' ')} ({del.timezone})
                  </p>
                  <p className="text-xs text-[#1B3054] mt-1">
                    Vacancies: {del.target_vacancies} • Invite Target: {del.invitation_target} • Office Capacity: {del.invitations?.length || 0}/{del.interview_capacity}
                  </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                  <select
                    value={inviteCandId}
                    onChange={(e) => setInviteCandId(e.target.value)}
                    className="bg-white border border-[#DCE2EC] rounded-xl px-3 py-2 text-xs text-[#1B3054]"
                  >
                    {candidates.map((c) => (
                      <option key={c.id} value={c.id}>
                        {c.candidate_code} — {c.full_name}
                      </option>
                    ))}
                  </select>
                  <input
                    value={inviteSlot}
                    onChange={(e) => setInviteSlot(e.target.value)}
                    className="w-24 bg-white border border-[#DCE2EC] rounded-xl px-2.5 py-2 text-xs text-[#1B3054]"
                  />
                  <button
                    onClick={() => handleIssueInvite(del.id)}
                    className="px-3.5 py-2 rounded-xl bg-[#1B3054] hover:bg-[#13233E] text-white text-xs font-semibold flex items-center gap-2"
                  >
                    <MessageSquare className="w-4 h-4" />
                    Issue QR Invite
                  </button>
                </div>
              </div>

              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                {(del.invitations || []).map((inv) => (
                  <div key={inv.id} className="p-4 rounded-xl bg-[#F7F9FC] border border-[#DCE2EC] flex gap-4 items-center">
                    <QrPassSvg token={inv.qr_token} size={88} />
                    <div className="flex-1 space-y-1.5">
                      <div className="flex items-center justify-between gap-2">
                        <button
                          type="button"
                          onClick={() => setModalCandId(inv.candidate?.id)}
                          className="text-sm font-semibold text-[#1B3054] hover:text-[#1B3054] underline decoration-slate-700 text-left"
                        >
                          {inv.candidate?.full_name}
                        </button>
                        <StatusBadge label={inv.attendance_status} />
                      </div>
                      <p className="text-xs text-[#4C5B77]">
                        Slot: <span className="text-[#1B3054] font-medium">{inv.slot_time}</span> • RSVP:{' '}
                        <span className="text-[#1B3054]">{inv.rsvp_status}</span>
                      </p>
                      <p className="text-[11px] text-[#4C5B77]">
                        Score: {inv.trade_test_score ?? 'Pending'} • Outcome: {inv.assessment_outcome}
                      </p>
                      <div className="pt-1 flex gap-2">
                        {inv.attendance_status !== 'Checked In' && (
                          <button
                            onClick={() => handleQrCheckin(inv.qr_token)}
                            className="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-medium flex items-center gap-1"
                          >
                            <UserCheck className="w-3.5 h-3.5" /> Scan QR Check-in
                          </button>
                        )}
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          ))}
        </div>
      )}

      {/* TAB 4: OVERSEAS ERP PROCESSING */}
      {tab === 'processing' && (
        <div className="space-y-4">
          {processing.map((p) => (
            <div key={p.id} className="p-5 rounded-2xl bg-white border border-[#DCE2EC] space-y-4">
              <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <button
                    type="button"
                    onClick={() => setModalCandId(p.candidate?.id)}
                    className="text-sm font-bold text-[#1B3054] hover:text-[#1B3054] underline decoration-slate-700"
                  >
                    {p.candidate?.full_name} <span className="font-mono text-xs text-[#4C5B77]">({p.candidate?.candidate_code})</span>
                  </button>
                  <p className="text-xs text-[#4C5B77]">
                    {p.demand?.title} • {p.demand?.employer?.name} • Offer: <span className="text-emerald-700">{p.offer_salary}</span>
                  </p>
                </div>
                <StatusBadge label={p.application?.status || 'Processing'} />
              </div>

              <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div className="p-3 rounded-xl bg-[#F7F9FC] border border-[#DCE2EC]">
                  <span className="text-[#4C5B77] block">1. Offer</span>
                  <span className="font-semibold text-[#1B3054]">{p.offer_status}</span>
                </div>
                <div className="p-3 rounded-xl bg-[#F7F9FC] border border-[#DCE2EC]">
                  <span className="text-[#4C5B77] block">2. Medical ({p.medical_clinic})</span>
                  <div className="mt-1 flex items-center justify-between">
                    <StatusBadge label={p.medical_status} />
                    {p.medical_status !== 'Fit' && (
                      <button
                        onClick={() => handleProcessingAdvance(p, { medical_status: 'Fit' })}
                        className="text-[11px] text-[#1B3054] hover:underline"
                      >
                        Mark Fit
                      </button>
                    )}
                  </div>
                </div>
                <div className="p-3 rounded-xl bg-[#F7F9FC] border border-[#DCE2EC]">
                  <span className="text-[#4C5B77] block">3. Visa ({p.visa_ref || 'Pending'})</span>
                  <div className="mt-1 flex items-center justify-between">
                    <StatusBadge label={p.visa_status} />
                    {p.visa_status !== 'Issued' && (
                      <button
                        onClick={() => handleProcessingAdvance(p, { visa_status: 'Issued', visa_ref: 'UAE-V-88412' })}
                        className="text-[11px] text-[#1B3054] hover:underline"
                      >
                        Record Visa
                      </button>
                    )}
                  </div>
                </div>
                <div className="p-3 rounded-xl bg-[#F7F9FC] border border-[#DCE2EC]">
                  <span className="text-[#4C5B77] block">4. Protector ({p.protector_ref || 'Pending'})</span>
                  <div className="mt-1 flex items-center justify-between">
                    <StatusBadge label={p.protector_status} />
                    {p.protector_status !== 'Cleared' && (
                      <button
                        onClick={() => handleProcessingAdvance(p, { protector_status: 'Cleared', ticket_ref: 'PIA-741-RWP' })}
                        className="text-[11px] text-[#1B3054] hover:underline"
                      >
                        Clear &amp; Ticket
                      </button>
                    )}
                  </div>
                </div>
              </div>
              {p.follow_up_notes && <p className="text-xs text-[#4C5B77]">Note: {p.follow_up_notes}</p>}
            </div>
          ))}
        </div>
      )}

      {/* TAB 5: FINANCE & OUTBOX */}
      {tab === 'finance' && (
        <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
          <div className="lg:col-span-7 p-6 rounded-2xl bg-white border border-[#DCE2EC] space-y-4">
            <div className="flex items-center justify-between">
              <h3 className="text-sm font-semibold text-[#1B3054]">Append-Only Finance &amp; API Ledger</h3>
              <button
                onClick={() => setShowTxnForm((s) => !s)}
                className="px-3 py-1.5 rounded-lg bg-[#1B3054] hover:bg-[#13233E] text-white text-xs font-semibold flex items-center gap-1"
              >
                <PlusCircle className="w-3.5 h-3.5" /> Record Receipt
              </button>
            </div>

            {showTxnForm && (
              <form onSubmit={handleCreateTxn} className="p-4 rounded-xl bg-white border border-[#1B3054]/30 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input
                  required
                  value={txnForm.category}
                  onChange={(e) => setTxnForm({ ...txnForm, category: e.target.value })}
                  placeholder="Category"
                  className="bg-white border border-[#DCE2EC] rounded-lg px-3 py-2 text-xs text-[#1B3054]"
                />
                <input
                  type="number"
                  min="1"
                  required
                  value={txnForm.amount_pkr}
                  onChange={(e) => setTxnForm({ ...txnForm, amount_pkr: e.target.value })}
                  className="bg-white border border-[#DCE2EC] rounded-lg px-3 py-2 text-xs text-[#1B3054]"
                />
                <button type="submit" className="px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold">
                  Save Entry
                </button>
              </form>
            )}

            <div className="space-y-2.5">
              {finance.transactions.map((t) => (
                <div key={t.id} className="p-3.5 rounded-xl bg-[#F7F9FC] border border-[#DCE2EC] flex items-center justify-between gap-3">
                  <div>
                    <div className="flex items-center gap-2">
                      <span className="text-xs font-mono text-[#1B3054]">{t.reference_no}</span>
                      <StatusBadge label={t.status} />
                    </div>
                    <p className="text-xs font-medium text-[#1B3054] mt-1">{t.category}</p>
                    <p className="text-[11px] text-[#4C5B77]">{t.description}</p>
                  </div>
                  <div className="text-right shrink-0">
                    <div className={`text-sm font-mono font-bold ${Number(t.amount_pkr) < 0 ? 'text-rose-700' : 'text-emerald-700'}`}>
                      PKR {Number(t.amount_pkr).toLocaleString()}
                    </div>
                    {t.status === 'Paid' && t.type !== 'Reversal' && (
                      <button
                        onClick={() => handleReverseTxn(t.id)}
                        className="mt-1 inline-flex items-center gap-1 text-[11px] text-[#9A6E12] hover:underline"
                      >
                        <RotateCcw className="w-3 h-3" /> Reverse
                      </button>
                    )}
                  </div>
                </div>
              ))}
            </div>
          </div>

          <div className="lg:col-span-5 p-6 rounded-2xl bg-white border border-[#DCE2EC] space-y-4">
            <h3 className="text-sm font-semibold text-[#1B3054]">WhatsApp &amp; Amazon SES Outbox</h3>
            <div className="space-y-2.5">
              {outbox.map((m) => (
                <div key={m.id} className="p-3.5 rounded-xl bg-[#F7F9FC] border border-[#DCE2EC] space-y-1">
                  <div className="flex items-center justify-between">
                    <span className="text-xs font-semibold text-[#1B3054]">{m.channel} ({m.category})</span>
                    <StatusBadge label={m.status} />
                  </div>
                  <p className="text-xs text-[#4C5B77]">{m.payload_summary}</p>
                  <div className="flex items-center justify-between text-[11px] text-[#4C5B77] font-mono">
                    <span>To: {m.recipient_masked}</span>
                    <span>PKR {Number(m.cost_pkr).toFixed(2)}</span>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>
      )}

      {/* Candidate Detail Modal */}
      <CandidateDetailModal candidateId={modalCandId} onClose={() => setModalCandId(null)} />
    </div>
  );
}
