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
      <div className="lg:col-span-6 p-6 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-5 shadow-xl">
        <div className="flex items-start justify-between gap-3 pb-4 border-b border-slate-800">
          <div>
            <h2 className="text-base font-bold text-white flex items-center gap-2">
              <FileUp className="w-5 h-5 text-sky-400" />
              Client CV Submission Portal
            </h2>
            <p className="text-xs text-slate-400 mt-1">
              Upload your CV directly. It is shared immediately with Foreign Recruit Admin for review and contact.
            </p>
          </div>
          <span className="text-[11px] font-mono px-2.5 py-1 rounded-full bg-sky-500/15 text-sky-300 border border-sky-500/30">
            OEP 5355/RWP
          </span>
        </div>

        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label className="text-xs text-slate-400 block mb-1">Full Name *</label>
              <input
                required
                value={form.full_name}
                onChange={(e) => setForm({ ...form, full_name: e.target.value })}
                placeholder="e.g. Tariq Mehmood"
                className="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-sky-500"
              />
            </div>
            <div>
              <label className="text-xs text-slate-400 block mb-1">Phone / WhatsApp *</label>
              <input
                required
                value={form.phone}
                onChange={(e) => setForm({ ...form, phone: e.target.value })}
                className="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-sky-500"
              />
            </div>
            <div>
              <label className="text-xs text-slate-400 block mb-1">Email (Optional)</label>
              <input
                type="email"
                value={form.email}
                onChange={(e) => setForm({ ...form, email: e.target.value })}
                placeholder="client@example.pk"
                className="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-sky-500"
              />
            </div>
            <div>
              <label className="text-xs text-slate-400 block mb-1">City *</label>
              <input
                required
                value={form.city}
                onChange={(e) => setForm({ ...form, city: e.target.value })}
                className="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-sky-500"
              />
            </div>
            <div>
              <label className="text-xs text-slate-400 block mb-1">Trade / Role *</label>
              <select
                value={form.preferred_trade}
                onChange={(e) => setForm({ ...form, preferred_trade: e.target.value })}
                className="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-sky-500"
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
              <label className="text-xs text-slate-400 block mb-1">Experience (Years) *</label>
              <input
                type="number"
                min="0"
                max="45"
                required
                value={form.experience_years}
                onChange={(e) => setForm({ ...form, experience_years: Number(e.target.value) })}
                className="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-sky-500"
              />
            </div>
          </div>

          <div>
            <label className="text-xs text-slate-400 block mb-1">Brief Experience Summary</label>
            <textarea
              rows={2}
              value={form.cv_summary}
              onChange={(e) => setForm({ ...form, cv_summary: e.target.value })}
              placeholder="Gulf experience, certifications (6G, HTV, DAE), availability..."
              className="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-sm text-white focus:outline-none focus:border-sky-500"
            />
          </div>

          {/* File Dropzone */}
          <div>
            <label className="text-xs text-slate-400 block mb-1.5">Attach CV File (PDF, DOC, DOCX, JPG, PNG — max 10MB) *</label>
            <label className="flex flex-col items-center justify-center p-5 rounded-2xl border-2 border-dashed border-slate-700 hover:border-sky-500/70 bg-slate-950/70 cursor-pointer transition">
              <FileText className="w-7 h-7 text-sky-400 mb-2" />
              <span className="text-xs font-semibold text-white">
                {file ? `${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)` : 'Click to choose your CV file'}
              </span>
              <span className="text-[11px] text-slate-500 mt-0.5">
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
            className="w-full py-3 rounded-xl bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 disabled:opacity-50 text-white text-sm font-semibold flex items-center justify-center gap-2 shadow-lg shadow-sky-950/50 transition"
          >
            <Send className="w-4 h-4" />
            {submitting ? 'Sharing CV with Admin...' : 'Submit & Share CV with Admin'}
          </button>
        </form>
      </div>

      {/* Right: Shared CVs & Admin Contact Status */}
      <div className="lg:col-span-6 p-6 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-4">
        <div className="flex items-center justify-between pb-3 border-b border-slate-800">
          <div>
            <h3 className="text-sm font-bold text-white">Shared CVs &amp; Admin Contact Status</h3>
            <p className="text-xs text-slate-400">Live updates when Admin reviews your CV and reaches out</p>
          </div>
          <span className="text-xs font-mono text-sky-300">{submissions.length} submitted</span>
        </div>

        <div className="space-y-3 max-h-[600px] overflow-y-auto pr-1">
          {submissions.map((s) => (
            <div key={s.id} className="p-4 rounded-xl bg-slate-950/75 border border-slate-800 space-y-2.5">
              <div className="flex items-center justify-between gap-2">
                <div>
                  <span className="text-sm font-semibold text-white">{s.full_name}</span>
                  <span className="ml-2 font-mono text-[11px] text-sky-300">{s.reference_code}</span>
                </div>
                <StatusBadge label={s.status} />
              </div>

              <div className="text-xs text-slate-400 flex flex-wrap gap-x-3 gap-y-1">
                <span>{s.preferred_trade} ({s.experience_years} yrs)</span>
                <span>• {s.city}</span>
                <span>• File: <span className="text-slate-200 font-mono">{s.file_name}</span></span>
              </div>

              {s.contacted_at ? (
                <div className="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/25 space-y-1">
                  <div className="flex items-center justify-between text-[11px] text-emerald-300 font-semibold">
                    <span className="flex items-center gap-1.5">
                      {s.contact_channel === 'WhatsApp' && <MessageSquare className="w-3.5 h-3.5" />}
                      {s.contact_channel === 'Email' && <Mail className="w-3.5 h-3.5" />}
                      {s.contact_channel === 'Phone Call' && <PhoneCall className="w-3.5 h-3.5" />}
                      Admin Contacted via {s.contact_channel}
                    </span>
                    <span className="font-mono">{s.contacted_by}</span>
                  </div>
                  <p className="text-xs text-slate-200">{s.contact_message}</p>
                </div>
              ) : (
                <div className="flex items-center gap-1.5 text-[11px] text-amber-300">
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
