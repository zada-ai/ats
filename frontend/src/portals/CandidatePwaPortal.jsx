import React, { useEffect, useState } from 'react';
import { Smartphone, Upload, CheckCircle2, Globe, ShieldCheck, CalendarCheck2 } from 'lucide-react';
import { api } from '../api/client';
import { QrPassSvg, StatusBadge } from '../components/Badges';

export function CandidatePwaPortal({ user, onRefresh, onToast }) {
  const [lang, setLang] = useState('en');
  const [candidates, setCandidates] = useState([]);
  const [activeCand, setActiveCand] = useState(null);
  const [delegations, setDelegations] = useState([]);
  const [docFile, setDocFile] = useState(null);
  const [docType, setDocType] = useState('Police Clearance');
  const isCandidateRole = user?.role === 'Candidate';

  const [form, setForm] = useState({
    full_name: '',
    father_name: '',
    phone: '+92 300 5550199',
    preferred_trade: 'TIG Welder',
    experience_years: 4,
    city: 'Rawalpindi',
    cnic_raw: '37405-9988776-1',
    passport_no: 'PK9988123',
    whatsapp_opt_in: true,
  });

  async function load() {
    const [c, d] = await Promise.all([api.candidates(), api.delegations()]);
    setCandidates(c);
    if (!activeCand && c.length > 0) setActiveCand(c[0]);
    else if (activeCand) {
      const updated = c.find((x) => x.id === activeCand.id);
      if (updated) setActiveCand(updated);
    }
    setDelegations(d);
  }

  useEffect(() => {
    load();
  }, []);

  async function handleRegister(e) {
    e.preventDefault();
    try {
      const created = await api.createCandidate({ ...form, language: lang });
      setActiveCand(created);
      onToast(`Registered! Candidate ID: ${created.candidate_code}`, 'success');
      await load();
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  async function handleRealUpload(e) {
    e.preventDefault();
    if (!activeCand || !docFile) {
      onToast('Please choose a PDF, JPG, or PNG document file.', 'error');
      return;
    }
    try {
      const fd = new FormData();
      fd.append('doc_type', docType);
      fd.append('document_file', docFile);
      await api.uploadCandidateDocument(activeCand.id, fd);
      onToast('Document uploaded securely to private storage.', 'success');
      setDocFile(null);
      await load();
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  async function handleSimulateUpload(blur = false) {
    if (!activeCand) return;
    try {
      await api.uploadDocument(activeCand.id, {
        doc_type: 'Police Clearance',
        file_name: blur ? 'police_blur_cam.jpg' : 'police_clearance_rwp.pdf',
        simulate_blur: blur,
      });
      onToast(
        blur ? 'AT-02 Quality Gate: Blurry upload flagged "Needs correction".' : 'OCR Extracted cleanly (95%+ confidence).',
        blur ? 'error' : 'success'
      );
      await load();
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  async function handleRsvp(token, status) {
    try {
      await api.rsvpInvitation(token, status);
      onToast(`RSVP updated to ${status}.`, 'success');
      await load();
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  const allInvitations = delegations.flatMap((d) =>
    (d.invitations || []).map((i) => ({ ...i, delegation: d }))
  );

  const t = {
    title: lang === 'ur' ? 'فارن ریکروٹ — امیدوار پورٹل' : 'Foreign Recruit — Candidate Self-Service PWA',
    subtitle: lang === 'ur' ? 'موبائل رجسٹریشن، دستاویزات اور انٹرویو پاس' : 'Single account • Stage-based uploads • QR Interview Pass',
    regHeading: lang === 'ur' ? 'نیا امیدوار اندراج' : 'Quick Candidate Registration',
    submit: lang === 'ur' ? 'محفوظ کریں اور آئی ڈی حاصل کریں' : 'Register & Get Candidate ID',
  };

  return (
    <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      {/* Left: Mobile PWA Preview Frame */}
      <div className="lg:col-span-5 flex justify-center">
        <div className="w-full max-w-sm rounded-[2.2rem] bg-white border-[6px] border-[#DCE2EC] shadow-2xl overflow-hidden">
          <div className="bg-[#1B3054] px-5 py-4 flex items-center justify-between">
            <div className="flex items-center gap-2">
              <Smartphone className="w-4 h-4 text-[#E7BD5A]" />
              <div>
                <div className="text-xs font-bold text-white">{t.title}</div>
                <div className="text-[10px] text-slate-300">{t.subtitle}</div>
              </div>
            </div>
            <button
              onClick={() => setLang((l) => (l === 'en' ? 'ur' : 'en'))}
              className="px-2 py-1 rounded-lg bg-white/15 text-[11px] font-semibold text-white flex items-center gap-1"
            >
              <Globe className="w-3 h-3 text-[#E7BD5A]" /> {lang === 'en' ? 'اردو' : 'EN'}
            </button>
          </div>

          <div className="p-4 space-y-4 max-h-[620px] overflow-y-auto">
            {/* Active Candidate Switcher (Staff/Admin only; Candidates see only their own record) */}
            {!isCandidateRole && (
              <div>
                <label className="text-[11px] text-[#4C5B77] block mb-1">Active Candidate Session</label>
                <select
                  value={activeCand?.id || ''}
                  onChange={(e) => setActiveCand(candidates.find((c) => c.id === Number(e.target.value)))}
                  className="w-full bg-white border border-[#DCE2EC] rounded-xl px-3 py-2 text-xs text-[#1B3054]"
                >
                  {candidates.map((c) => (
                    <option key={c.id} value={c.id}>
                      {c.candidate_code} — {c.full_name}
                    </option>
                  ))}
                </select>
              </div>
            )}

            {activeCand && (
              <>
                <div className="p-3.5 rounded-2xl bg-[#F7F9FC] border border-[#DCE2EC] space-y-2">
                  <div className="flex items-center justify-between">
                    <span className="text-xs font-bold text-[#1B3054]">{activeCand.full_name}</span>
                    <StatusBadge label={activeCand.status} />
                  </div>
                  <div className="text-[11px] text-[#4C5B77]">
                    CNIC: <span className="font-mono text-[#1B3054]">{activeCand.cnic_masked}</span> • {activeCand.preferred_trade}
                  </div>
                  <div className="flex items-center gap-1.5 text-[11px] text-emerald-700">
                    <ShieldCheck className="w-3.5 h-3.5" />
                    Identity: {activeCand.identity_verification_status}
                  </div>
                </div>

                {/* Real Private Document Upload + Non-Prod Simulation */}
                <div className="p-3.5 rounded-2xl bg-[#F7F9FC] border border-[#DCE2EC] space-y-2.5">
                  <div className="text-xs font-semibold text-[#1B3054] flex items-center gap-1.5">
                    <Upload className="w-3.5 h-3.5 text-[#1B3054]" />
                    Mobile Document Upload (OCR)
                  </div>
                  <form onSubmit={handleRealUpload} className="space-y-2">
                    <div className="flex gap-2">
                      <select
                        value={docType}
                        onChange={(e) => setDocType(e.target.value)}
                        className="brand-select px-2.5 py-1.5 text-[11px] flex-1"
                      >
                        <option>Police Clearance</option>
                        <option>Passport</option>
                        <option>CNIC Front/Back</option>
                        <option>Trade Certificate</option>
                      </select>
                      <button
                        type="submit"
                        className="py-1.5 px-3 rounded-xl bg-[#1B3054] hover:bg-[#13233E] text-white text-[11px] font-semibold shrink-0"
                      >
                        Upload File
                      </button>
                    </div>
                    <input
                      type="file"
                      accept=".pdf,.jpg,.jpeg,.png"
                      onChange={(e) => setDocFile(e.target.files?.[0] || null)}
                      className="w-full text-[11px] text-[#4C5B77] file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:bg-[#1B3054]/10 file:text-[#1B3054] file:font-semibold"
                    />
                  </form>
                  {!import.meta.env.PROD && (
                    <div className="grid grid-cols-2 gap-2 pt-1 border-t border-[#DCE2EC]">
                      <button
                        type="button"
                        onClick={() => handleSimulateUpload(false)}
                        className="py-1.5 px-2 rounded-xl bg-[#1B3054]/10 hover:bg-[#1B3054]/15 text-[#1B3054] text-[10px] font-semibold"
                      >
                        Demo: Clean OCR
                      </button>
                      <button
                        type="button"
                        onClick={() => handleSimulateUpload(true)}
                        className="py-1.5 px-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-semibold"
                      >
                        Demo: Blurry Photo
                      </button>
                    </div>
                  )}
                  <div className="space-y-1.5">
                    {(activeCand.documents || []).map((doc) => (
                      <div key={doc.id} className="flex items-center justify-between text-[11px] bg-white px-2.5 py-1.5 rounded-lg">
                        <span className="text-[#1B3054] truncate">{doc.doc_type}</span>
                        <StatusBadge label={doc.verification_status} />
                      </div>
                    ))}
                  </div>
                </div>

                {/* QR Pass & RSVP */}
                {allInvitations.slice(0, 1).map((inv) => (
                  <div key={inv.id} className="p-3.5 rounded-2xl bg-[#F7F9FC] border border-[#DCE2EC] space-y-3 text-center">
                    <div className="text-xs font-semibold text-[#1B3054] flex items-center justify-center gap-1.5">
                      <CalendarCheck2 className="w-4 h-4 text-[#1B3054]" />
                      Interview QR Pass (No CNIC Encoded)
                    </div>
                    <QrPassSvg token={inv.qr_token} size={108} />
                    <p className="text-[11px] text-[#4C5B77]">
                      {inv.delegation?.venue} • {inv.slot_time}
                    </p>
                    <div className="flex gap-2 justify-center">
                      <button
                        onClick={() => handleRsvp(inv.qr_token, 'Confirmed')}
                        className="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-[11px] font-semibold"
                      >
                        Confirm RSVP
                      </button>
                      <button
                        onClick={() => handleRsvp(inv.qr_token, 'Reschedule Requested')}
                        className="px-3 py-1.5 rounded-lg bg-[#E2E8F0] text-[#4C5B77] text-[11px] font-semibold"
                      >
                        Reschedule
                      </button>
                    </div>
                  </div>
                ))}
              </>
            )}
          </div>
        </div>
      </div>

      {/* Right: Self-Registration Form (Writes to Laravel SQLite) */}
      <div className="lg:col-span-7 p-6 rounded-2xl bg-white border border-[#DCE2EC] space-y-5">
        <div>
          <h3 className="text-base font-bold text-[#1B3054]">{t.regHeading}</h3>
          <p className="text-xs text-[#4C5B77] mt-1">
            Submits to <code className="text-[#1B3054]">POST /api/v1/candidates</code>, masks CNIC, logs consent v2.1, and triggers WhatsApp receipt.
          </p>
        </div>

        <form onSubmit={handleRegister} className="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label className="text-xs text-[#4C5B77] block mb-1">Full Name</label>
            <input
              required
              value={form.full_name}
              onChange={(e) => setForm({ ...form, full_name: e.target.value })}
              placeholder="e.g. Hamza Tariq"
              className="w-full bg-white border border-[#DCE2EC] rounded-xl px-3.5 py-2.5 text-sm text-[#1B3054]"
            />
          </div>
          <div>
            <label className="text-xs text-[#4C5B77] block mb-1">Father Name</label>
            <input
              value={form.father_name}
              onChange={(e) => setForm({ ...form, father_name: e.target.value })}
              placeholder="e.g. Tariq Iqbal"
              className="w-full bg-white border border-[#DCE2EC] rounded-xl px-3.5 py-2.5 text-sm text-[#1B3054]"
            />
          </div>
          <div>
            <label className="text-xs text-[#4C5B77] block mb-1">Phone / WhatsApp</label>
            <input
              required
              value={form.phone}
              onChange={(e) => setForm({ ...form, phone: e.target.value })}
              className="w-full bg-white border border-[#DCE2EC] rounded-xl px-3.5 py-2.5 text-sm text-[#1B3054]"
            />
          </div>
          <div>
            <label className="text-xs text-[#4C5B77] block mb-1">CNIC (Masked automatically)</label>
            <input
              required
              value={form.cnic_raw}
              onChange={(e) => setForm({ ...form, cnic_raw: e.target.value })}
              className="w-full bg-white border border-[#DCE2EC] rounded-xl px-3.5 py-2.5 text-sm font-mono text-[#1B3054]"
            />
          </div>
          <div>
            <label className="text-xs text-[#4C5B77] block mb-1">Preferred Trade</label>
            <select
              value={form.preferred_trade}
              onChange={(e) => setForm({ ...form, preferred_trade: e.target.value })}
              className="w-full bg-white border border-[#DCE2EC] rounded-xl px-3.5 py-2.5 text-sm text-[#1B3054]"
            >
              <option>TIG Welder</option>
              <option>Heavy Equipment Operator</option>
              <option>Industrial Electrician</option>
              <option>Pipe Fitter</option>
            </select>
          </div>
          <div>
            <label className="text-xs text-[#4C5B77] block mb-1">Experience (Years)</label>
            <input
              type="number"
              min="0"
              max="40"
              value={form.experience_years}
              onChange={(e) => setForm({ ...form, experience_years: Number(e.target.value) })}
              className="w-full bg-white border border-[#DCE2EC] rounded-xl px-3.5 py-2.5 text-sm text-[#1B3054]"
            />
          </div>
          <div className="sm:col-span-2 flex items-center gap-2 text-xs text-[#4C5B77]">
            <input
              type="checkbox"
              checked={form.whatsapp_opt_in}
              onChange={(e) => setForm({ ...form, whatsapp_opt_in: e.target.checked })}
              className="rounded accent-sky-500"
            />
            <span>I accept Privacy Notice v2.1-2026 and opt in to WhatsApp interview &amp; document alerts.</span>
          </div>
          <div className="sm:col-span-2">
            <button
              type="submit"
              className="w-full py-3 rounded-xl bg-gradient-to-r from-blue-600 to-sky-500 hover:from-blue-500 hover:to-sky-400 text-[#1B3054] text-sm font-semibold flex items-center justify-center gap-2 shadow-lg shadow-sky-950/50 transition"
            >
              <CheckCircle2 className="w-4 h-4" />
              {t.submit}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}
