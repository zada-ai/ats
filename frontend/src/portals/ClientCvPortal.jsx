import React, { useEffect, useState } from 'react';
import { FileUp, Send, CheckCircle2, FileText, MessageSquare, PhoneCall, Mail, Clock } from 'lucide-react';
import { api } from '../api/client';
import { StatusBadge } from '../components/Badges';

export function ClientCvPortal({ onRefresh, onToast }) {
  const [submissions, setSubmissions] = useState([]);
  const [submitting, setSubmitting] = useState(false);
  const [file, setFile] = useState(null);
  const [form, setForm] = useState({
    full_name: '',
    phone: '+92 300 5550142',
    email: '',
    preferred_trade: 'TIG Welder',
    experience_years: 4,
    city: 'Rawalpindi',
    cv_summary: '',
  });

  async function loadSubmissions() {
    try {
      const data = await api.clientCvs();
      setSubmissions(data);
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  useEffect(() => {
    loadSubmissions();
  }, []);

  async function handleSubmit(e) {
    e.preventDefault();
    if (!file) {
      onToast('Please select your CV file (PDF, DOC, DOCX, JPG, PNG).', 'error');
      return;
    }

    setSubmitting(true);
    try {
      const fd = new FormData();
      Object.entries(form).forEach(([k, v]) => fd.append(k, v));
      fd.append('cv_file', file);

      const created = await api.uploadClientCv(fd);
      onToast(`CV shared with Admin! Reference: ${created.reference_code}`, 'success');
      setForm({
        full_name: '',
        phone: '+92 300 5550142',
        email: '',
        preferred_trade: 'TIG Welder',
        experience_years: 4,
        city: 'Rawalpindi',
        cv_summary: '',
      });
      setFile(null);
      await loadSubmissions();
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      {/* Left: Client CV Upload Form */}
      <div className="lg:col-span-6 p-6 rounded-2xl bg-white border border-[#DCE2EC] space-y-5 shadow-xl">
        <div className="flex items-start justify-between gap-3 pb-4 border-b border-[#DCE2EC]">
          <div>
            <h2 className="text-base font-bold text-[#1B3054] flex items-center gap-2">
              <FileUp className="w-5 h-5 text-[#1B3054]" />
              Client CV Submission Portal
            </h2>
            <p className="text-xs text-[#4C5B77] mt-1">
              Upload your CV directly. It is shared immediately with Foreign Recruit Admin for review and contact.
            </p>
          </div>
          <span className="text-[11px] font-mono px-2.5 py-1 rounded-full bg-[#E7BD5A]/20 text-[#1B3054] border border-[#DCE2EC]">
            OEP 5355/RWP
          </span>
        </div>

        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label className="text-xs text-[#4C5B77] block mb-1">Full Name *</label>
              <input
                required
                value={form.full_name}
                onChange={(e) => setForm({ ...form, full_name: e.target.value })}
                placeholder="e.g. Tariq Mehmood"
                className="w-full bg-white border border-[#DCE2EC] rounded-xl px-3.5 py-2.5 text-sm text-[#1B3054] focus:outline-none focus:border-[#1B3054]"
              />
            </div>
            <div>
              <label className="text-xs text-[#4C5B77] block mb-1">Phone / WhatsApp *</label>
              <input
                required
                value={form.phone}
                onChange={(e) => setForm({ ...form, phone: e.target.value })}
                className="w-full bg-white border border-[#DCE2EC] rounded-xl px-3.5 py-2.5 text-sm text-[#1B3054] focus:outline-none focus:border-[#1B3054]"
              />
            </div>
            <div>
              <label className="text-xs text-[#4C5B77] block mb-1">Email (Optional)</label>
              <input
                type="email"
                value={form.email}
                onChange={(e) => setForm({ ...form, email: e.target.value })}
                placeholder="client@example.pk"
                className="w-full bg-white border border-[#DCE2EC] rounded-xl px-3.5 py-2.5 text-sm text-[#1B3054] focus:outline-none focus:border-[#1B3054]"
              />
            </div>
            <div>
              <label className="text-xs text-[#4C5B77] block mb-1">City *</label>
              <input
                required
                value={form.city}
                onChange={(e) => setForm({ ...form, city: e.target.value })}
                className="w-full bg-white border border-[#DCE2EC] rounded-xl px-3.5 py-2.5 text-sm text-[#1B3054] focus:outline-none focus:border-[#1B3054]"
              />
            </div>
            <div>
              <label className="text-xs text-[#4C5B77] block mb-1">Trade / Role *</label>
              <select
                value={form.preferred_trade}
                onChange={(e) => setForm({ ...form, preferred_trade: e.target.value })}
                className="w-full bg-white border border-[#DCE2EC] rounded-xl px-3.5 py-2.5 text-sm text-[#1B3054] focus:outline-none focus:border-[#1B3054]"
              >
                <option>TIG Welder</option>
                <option>Heavy Equipment Operator</option>
                <option>Industrial Electrician</option>
                <option>Pipe Fitter</option>
                <option>Mechanical Technician</option>
                <option>Safety Officer (HSE)</option>
              </select>
            </div>
            <div>
              <label className="text-xs text-[#4C5B77] block mb-1">Experience (Years) *</label>
              <input
                type="number"
                min="0"
                max="45"
                required
                value={form.experience_years}
                onChange={(e) => setForm({ ...form, experience_years: Number(e.target.value) })}
                className="w-full bg-white border border-[#DCE2EC] rounded-xl px-3.5 py-2.5 text-sm text-[#1B3054] focus:outline-none focus:border-[#1B3054]"
              />
            </div>
          </div>

          <div>
            <label className="text-xs text-[#4C5B77] block mb-1">Brief Experience Summary</label>
            <textarea
              rows={2}
              value={form.cv_summary}
              onChange={(e) => setForm({ ...form, cv_summary: e.target.value })}
              placeholder="Gulf experience, certifications (6G, HTV, DAE), availability..."
              className="w-full bg-white border border-[#DCE2EC] rounded-xl px-3.5 py-2 text-sm text-[#1B3054] focus:outline-none focus:border-[#1B3054]"
            />
          </div>

          {/* File Dropzone */}
          <div>
            <label className="text-xs text-[#4C5B77] block mb-1.5">Attach CV File (PDF, DOC, DOCX, JPG, PNG — max 10MB) *</label>
            <label className="flex flex-col items-center justify-center p-5 rounded-2xl border-2 border-dashed border-[#DCE2EC] hover:border-sky-500/70 bg-[#F7F9FC] cursor-pointer transition">
              <FileText className="w-7 h-7 text-[#1B3054] mb-2" />
              <span className="text-xs font-semibold text-[#1B3054]">
                {file ? `${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)` : 'Click to choose your CV file'}
              </span>
              <span className="text-[11px] text-[#4C5B77] mt-0.5">
                Shared securely with Super Admin Control Center
              </span>
              <input
                type="file"
                accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                onChange={(e) => setFile(e.target.files?.[0] || null)}
                className="hidden"
              />
            </label>
          </div>

          <button
            type="submit"
            disabled={submitting}
            className="w-full py-3 rounded-xl bg-[#1B3054] hover:bg-[#13233E] disabled:opacity-50 text-white text-sm font-semibold flex items-center justify-center gap-2 shadow-lg shadow-sky-950/50 transition"
          >
            <Send className="w-4 h-4" />
            {submitting ? 'Sharing CV with Admin...' : 'Submit & Share CV with Admin'}
          </button>
        </form>
      </div>

      {/* Right: Shared CVs & Admin Contact Status */}
      <div className="lg:col-span-6 p-6 rounded-2xl bg-white border border-[#DCE2EC] space-y-4">
        <div className="flex items-center justify-between pb-3 border-b border-[#DCE2EC]">
          <div>
            <h3 className="text-sm font-bold text-[#1B3054]">Shared CVs &amp; Admin Contact Status</h3>
            <p className="text-xs text-[#4C5B77]">Live updates when Admin reviews your CV and reaches out</p>
          </div>
          <span className="text-xs font-mono text-[#1B3054]">{submissions.length} submitted</span>
        </div>

        <div className="space-y-3 max-h-[600px] overflow-y-auto pr-1">
          {submissions.map((s) => (
            <div key={s.id} className="p-4 rounded-xl bg-white/75 border border-[#DCE2EC] space-y-2.5">
              <div className="flex items-center justify-between gap-2">
                <div>
                  <span className="text-sm font-semibold text-[#1B3054]">{s.full_name}</span>
                  <span className="ml-2 font-mono text-[11px] text-[#1B3054]">{s.reference_code}</span>
                </div>
                <StatusBadge label={s.status} />
              </div>

              <div className="text-xs text-[#4C5B77] flex flex-wrap gap-x-3 gap-y-1">
                <span>{s.preferred_trade} ({s.experience_years} yrs)</span>
                <span>• {s.city}</span>
                <span>• File: <span className="text-[#1B3054] font-mono">{s.file_name}</span></span>
              </div>

              {s.contacted_at ? (
                <div className="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/25 space-y-1">
                  <div className="flex items-center justify-between text-[11px] text-emerald-700 font-semibold">
                    <span className="flex items-center gap-1.5">
                      {s.contact_channel === 'WhatsApp' && <MessageSquare className="w-3.5 h-3.5" />}
                      {s.contact_channel === 'Email' && <Mail className="w-3.5 h-3.5" />}
                      {s.contact_channel === 'Phone Call' && <PhoneCall className="w-3.5 h-3.5" />}
                      Admin Contacted via {s.contact_channel}
                    </span>
                    <span className="font-mono">{s.contacted_by}</span>
                  </div>
                  <p className="text-xs text-[#1B3054]">{s.contact_message}</p>
                </div>
              ) : (
                <div className="flex items-center gap-1.5 text-[11px] text-[#9A6E12]">
                  <Clock className="w-3.5 h-3.5" />
                  Waiting for Admin review &amp; contact...
                </div>
              )}
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
