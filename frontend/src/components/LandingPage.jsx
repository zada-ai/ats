import React, { useEffect, useState } from 'react';
import {
  Briefcase, MapPin, ShieldCheck, FileUp, Send,
  CheckCircle2, LogIn, ArrowUpRight, FileText, Building2, Clock, Check
} from 'lucide-react';
import { api } from '../api/client';

export function LandingPage({ onOpenLogin, onToast }) {
  const [demands, setDemands] = useState([]);
  const [file, setFile] = useState(null);
  const [submitting, setSubmitting] = useState(false);
  const [submittedRef, setSubmittedRef] = useState(null);

  const [form, setForm] = useState({
    full_name: '',
    phone: '+92 300 ',
    email: '',
    preferred_trade: 'TIG Welder',
    experience_years: 3,
    city: 'Rawalpindi',
    cv_summary: '',
  });

  useEffect(() => {
    api
      .demands()
      .then((list) => setDemands(list.filter((d) => d.local_status === 'Active')))
      .catch(() => {});
  }, []);

  function handleApplyForJob(demand) {
    setForm((prev) => ({ ...prev, preferred_trade: demand.standardized_trade }));
    document.getElementById('cv-submit-section')?.scrollIntoView({ behavior: 'smooth' });
  }

  async function handleSubmitCv(e) {
    e.preventDefault();
    if (!file) {
      onToast('Please attach your CV file (PDF, DOC, DOCX, JPG, PNG).', 'error');
      return;
    }
    setSubmitting(true);
    try {
      const fd = new FormData();
      Object.entries(form).forEach(([k, v]) => fd.append(k, v));
      fd.append('cv_file', file);
      const created = await api.uploadClientCv(fd);
      setSubmittedRef(created);
      onToast(`CV submitted (${created.reference_code})! Admin will contact you shortly.`, 'success');
      setForm({
        full_name: '',
        phone: '+92 300 ',
        email: '',
        preferred_trade: 'TIG Welder',
        experience_years: 3,
        city: 'Rawalpindi',
        cv_summary: '',
      });
      setFile(null);
    } catch (err) {
      onToast(err.message, 'error');
    } finally {
      setSubmitting(false);
    }
  }

  const featured = demands[0];

  return (
    <div className="min-h-screen bg-[#F8FAFC] text-slate-900 flex flex-col">
      {/* Crisp White Navbar */}
      <header className="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
          <div className="flex items-center gap-3">
            <div className="w-2 h-8 bg-[#0B1F3A] rounded-sm" />
            <div>
              <div className="flex items-center gap-2">
                <span className="text-base sm:text-lg font-extrabold tracking-tight text-[#0B1F3A]">
                  FOREIGN RECRUIT
                </span>
                <span className="hidden sm:inline-flex px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px] font-mono font-semibold text-slate-700">
                  OEP 5355/RWP
                </span>
              </div>
              <p className="text-[11px] text-slate-500">Overseas Employment Promoter • Rawalpindi</p>
            </div>
          </div>

          <nav className="flex items-center gap-6 text-xs font-semibold">
            <a href="#active-hiring" className="hidden md:inline text-slate-600 hover:text-[#0B1F3A] transition">
              Open Demands
            </a>
            <a href="#cv-submit-section" className="hidden sm:inline text-slate-600 hover:text-[#0B1F3A] transition">
              Submit CV
            </a>
            <button
              onClick={onOpenLogin}
              className="px-4 py-2 rounded-lg bg-[#0B1F3A] hover:bg-[#132E54] text-white font-semibold flex items-center gap-1.5 transition"
            >
              <LogIn className="w-3.5 h-3.5" />
              Portal Login
            </button>
          </nav>
        </div>
      </header>

      {/* Editorial Split Hero — 100% Viewport Height */}
      <section className="bg-white border-b border-slate-200 overflow-hidden min-h-[calc(100vh-4rem)] flex items-center">
        <div className="max-w-7xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-10 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
          <div className="lg:col-span-6 space-y-6 animate-fade-up">
            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-800">
              <ShieldCheck className="w-4 h-4 text-emerald-600" />
              BEOE Licensed Promoter • Licence No. 5355/RWP
            </div>

            <h1 className="text-4xl sm:text-5xl font-extrabold tracking-tight text-[#0B1F3A] leading-[1.08]">
              Direct Gulf &amp; Overseas Placement for Skilled Workforce.
            </h1>

            <p className="text-base text-slate-600 max-w-xl leading-relaxed">
              Apply directly to verified manpower demands across Saudi Arabia, UAE, and Qatar. Submit your CV once—our Rawalpindi recruitment desk reviews, schedules trade tests, and handles visa &amp; protector processing.
            </p>

            <div className="flex flex-wrap gap-3 pt-1">
              <a
                href="#cv-submit-section"
                className="px-6 py-3 rounded-lg bg-[#0B1F3A] hover:bg-[#132E54] hover:-translate-y-0.5 text-white text-sm font-semibold inline-flex items-center gap-2 shadow-sm transition-all duration-200"
              >
                <FileUp className="w-4 h-4" />
                Submit Your CV
              </a>
              <a
                href="#active-hiring"
                className="px-6 py-3 rounded-lg bg-white hover:bg-slate-50 hover:-translate-y-0.5 border border-slate-300 text-slate-800 text-sm font-semibold inline-flex items-center gap-2 transition-all duration-200"
              >
                Browse Open Demands ({demands.length})
              </a>
            </div>

            <div className="pt-4 border-t border-slate-200 grid grid-cols-3 gap-6 max-w-lg">
              <div>
                <div className="text-xl font-bold text-[#0B1F3A]">5355/RWP</div>
                <div className="text-xs text-slate-500">Official OEP Licence</div>
              </div>
              <div>
                <div className="text-xl font-bold text-[#0B1F3A]">KSA • UAE</div>
                <div className="text-xs text-slate-500">Verified Employers</div>
              </div>
              <div>
                <div className="text-xl font-bold text-[#0B1F3A]">24 hrs</div>
                <div className="text-xs text-slate-500">Admin CV Screening</div>
              </div>
            </div>
          </div>

          {/* Hero Photography + Floating Live Demand Card */}
          <div className="lg:col-span-6 relative animate-fade-up-delay-1">
            <div className="rounded-2xl overflow-hidden shadow-2xl border border-slate-200 bg-slate-100">
              <img
                src="/images/hero-engineers.jpg"
                alt="Skilled Pakistani industrial engineers and TIG welders at Gulf facility"
                className="w-full h-[380px] sm:h-[460px] object-cover hover:scale-[1.02] transition-transform duration-700"
              />
            </div>

            {featured && (
              <div className="sm:absolute sm:bottom-4 sm:left-4 sm:right-4 mt-4 sm:mt-0 p-5 rounded-2xl bg-[#0B1F3A]/95 backdrop-blur-md text-white shadow-2xl border border-white/10 animate-float-slow">
                <div className="flex items-center justify-between gap-2">
                  <span className="text-[10px] font-mono uppercase tracking-wider text-sky-300">
                    Featured Demand • {featured.beoe_permission_no}
                  </span>
                  <span className="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[10px] font-semibold">
                    {featured.remaining_vacancies} Open
                  </span>
                </div>
                <div className="mt-1.5 flex flex-wrap items-center justify-between gap-3">
                  <div>
                    <h2 className="text-sm sm:text-base font-bold leading-snug">{featured.title}</h2>
                    <p className="text-xs text-slate-300 flex items-center gap-1.5 mt-0.5">
                      <Building2 className="w-3.5 h-3.5 text-sky-300" />
                      {featured.employer?.name} • {featured.salary} {featured.currency}
                    </p>
                  </div>
                  <button
                    onClick={() => handleApplyForJob(featured)}
                    className="px-4 py-2 rounded-lg bg-white hover:bg-slate-100 text-[#0B1F3A] text-xs font-bold inline-flex items-center gap-1 transition shrink-0"
                  >
                    Apply Now
                    <ArrowUpRight className="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>
            )}
          </div>
        </div>
      </section>

      {/* Open Manpower Demands Board */}
      <section id="active-hiring" className="max-w-7xl w-full mx-auto px-4 sm:px-6 py-14 space-y-6">
        <div className="flex flex-wrap items-end justify-between gap-4">
          <div>
            <h2 className="text-2xl font-bold text-[#0B1F3A]">Open Overseas Manpower Demands</h2>
            <p className="text-sm text-slate-600 mt-1">All positions carry verified BEOE permission numbers.</p>
          </div>
          <span className="text-xs font-mono text-slate-500">{demands.length} active position(s)</span>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-5 animate-fade-up-delay-2">
          {demands.map((d) => (
            <div
              key={d.id}
              className="p-6 rounded-xl bg-white border border-slate-200 hover:border-[#0B1F3A]/40 hover:-translate-y-1 hover:shadow-lg transition-all duration-300 flex flex-col justify-between gap-4"
            >
              <div className="space-y-3">
                <div className="flex items-center justify-between gap-2">
                  <span className="font-mono text-[11px] font-semibold px-2.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200">
                    {d.beoe_permission_no}
                  </span>
                  <span className="text-xs font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-0.5 rounded-full border border-emerald-200">
                    {d.remaining_vacancies} open
                  </span>
                </div>

                <div>
                  <h3 className="text-lg font-bold text-[#0B1F3A] flex items-center gap-2">
                    <Briefcase className="w-4 h-4 text-blue-700 shrink-0" />
                    {d.title}
                  </h3>
                  <p className="text-xs text-slate-500 mt-1">{d.employer?.name}</p>
                </div>

                <div className="flex flex-wrap gap-4 text-xs text-slate-700">
                  <span className="flex items-center gap-1">
                    <MapPin className="w-3.5 h-3.5 text-slate-400" /> {d.city}, {d.country}
                  </span>
                  <span className="font-mono font-semibold text-[#0B1F3A]">
                    {d.salary} {d.currency} / mo
                  </span>
                </div>

                {d.benefits && <p className="text-xs text-slate-500">Includes: {d.benefits}</p>}

                <div className="flex flex-wrap gap-1.5">
                  {(d.required_skills || []).map((skill) => (
                    <span key={skill} className="px-2 py-0.5 rounded bg-slate-100 text-[11px] text-slate-700">
                      {skill}
                    </span>
                  ))}
                </div>
              </div>

              <button
                onClick={() => handleApplyForJob(d)}
                className="w-full py-2.5 rounded-lg bg-slate-900 hover:bg-[#0B1F3A] text-white text-xs font-semibold flex items-center justify-center gap-1.5 transition"
              >
                Apply with CV
                <ArrowUpRight className="w-3.5 h-3.5" />
              </button>
            </div>
          ))}
        </div>
      </section>

      {/* Two-Column CV Submission Section */}
      <section id="cv-submit-section" className="bg-white border-t border-slate-200 py-16">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
          {/* Left Info Column + Trade Center Photo */}
          <div className="lg:col-span-5 space-y-6">
            <div className="rounded-2xl overflow-hidden border border-slate-200 shadow-md">
              <img
                src="/images/trade-center.jpg"
                alt="Foreign Recruit technical trade testing and recruitment center"
                className="w-full h-52 object-cover hover:scale-[1.03] transition-transform duration-700"
              />
            </div>
            <div>
              <span className="text-xs font-mono uppercase tracking-wider text-blue-700 font-semibold">
                Direct Candidate Intake
              </span>
              <h2 className="text-2xl sm:text-3xl font-extrabold text-[#0B1F3A] mt-1">
                Submit Your CV for Review
              </h2>
              <p className="text-sm text-slate-600 mt-2 leading-relaxed">
                Your CV is delivered straight to the Foreign Recruit Super Admin &amp; Recruitment Desk. Once reviewed, our staff contacts you via WhatsApp, Email, or Phone.
              </p>
            </div>

            <div className="space-y-3 pt-2">
              {[
                'Instant CV Reference Code (CV-2026-XXXX)',
                'Reviewed by licensed OEP 5355/RWP recruiters',
                'Trade test scheduling with digital QR pass',
                'Already have an account? Sign in to track status live',
              ].map((line) => (
                <div key={line} className="flex items-start gap-2.5 text-sm text-slate-700">
                  <Check className="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                  <span>{line}</span>
                </div>
              ))}
            </div>

            <div className="p-4 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
              <div className="text-xs text-slate-600">
                <strong className="text-[#0B1F3A] block">Staff, Employer, or Registered Client?</strong>
                Access your role-based dashboard.
              </div>
              <button
                type="button"
                onClick={onOpenLogin}
                className="px-4 py-2 rounded-lg bg-[#0B1F3A] text-white text-xs font-semibold shrink-0"
              >
                Sign In
              </button>
            </div>
          </div>

          {/* Right Form Column */}
          <div className="lg:col-span-7 p-6 sm:p-8 rounded-2xl bg-[#F8FAFC] border border-slate-200 shadow-sm space-y-5">
            {submittedRef && (
              <div className="p-4 rounded-xl bg-emerald-50 border border-emerald-200 flex items-start gap-3">
                <CheckCircle2 className="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" />
                <div className="text-xs text-emerald-900 space-y-0.5">
                  <div className="font-bold">CV Received — Reference: {submittedRef.reference_code}</div>
                  <p>
                    Thank you, {submittedRef.full_name}. Admin received <strong>{submittedRef.file_name}</strong> and will contact you at <strong>{submittedRef.phone}</strong>.
                  </p>
                </div>
              </div>
            )}

            <form onSubmit={handleSubmitCv} className="space-y-4">
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label className="text-xs font-semibold text-slate-700 block mb-1">Full Name *</label>
                  <input
                    required
                    value={form.full_name}
                    onChange={(e) => setForm({ ...form, full_name: e.target.value })}
                    placeholder="e.g. Muhammad Ali"
                    className="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:border-[#0B1F3A]"
                  />
                </div>
                <div>
                  <label className="text-xs font-semibold text-slate-700 block mb-1">Phone / WhatsApp *</label>
                  <input
                    required
                    value={form.phone}
                    onChange={(e) => setForm({ ...form, phone: e.target.value })}
                    className="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:border-[#0B1F3A]"
                  />
                </div>
                <div>
                  <label className="text-xs font-semibold text-slate-700 block mb-1">Email (Optional)</label>
                  <input
                    type="email"
                    value={form.email}
                    onChange={(e) => setForm({ ...form, email: e.target.value })}
                    placeholder="you@example.pk"
                    className="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:border-[#0B1F3A]"
                  />
                </div>
                <div>
                  <label className="text-xs font-semibold text-slate-700 block mb-1">City *</label>
                  <input
                    required
                    value={form.city}
                    onChange={(e) => setForm({ ...form, city: e.target.value })}
                    className="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:border-[#0B1F3A]"
                  />
                </div>
                <div>
                  <label className="text-xs font-semibold text-slate-700 block mb-1">Preferred Trade *</label>
                  <select
                    value={form.preferred_trade}
                    onChange={(e) => setForm({ ...form, preferred_trade: e.target.value })}
                    className="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:border-[#0B1F3A]"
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
                  <label className="text-xs font-semibold text-slate-700 block mb-1">Experience (Years) *</label>
                  <input
                    type="number"
                    min="0"
                    max="45"
                    required
                    value={form.experience_years}
                    onChange={(e) => setForm({ ...form, experience_years: Number(e.target.value) })}
                    className="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:border-[#0B1F3A]"
                  />
                </div>
              </div>

              <div>
                <label className="text-xs font-semibold text-slate-700 block mb-1">Experience &amp; Certifications</label>
                <textarea
                  rows={2}
                  value={form.cv_summary}
                  onChange={(e) => setForm({ ...form, cv_summary: e.target.value })}
                  placeholder="Mention Gulf experience, 6G/HTV/DAE certifications..."
                  className="w-full bg-white border border-slate-300 rounded-lg px-3.5 py-2 text-sm text-slate-900 focus:outline-none focus:border-[#0B1F3A]"
                />
              </div>

              <label className="flex flex-col items-center justify-center p-5 rounded-xl border-2 border-dashed border-slate-300 hover:border-[#0B1F3A] bg-white cursor-pointer transition">
                <FileText className="w-6 h-6 text-[#0B1F3A] mb-1.5" />
                <span className="text-xs font-semibold text-slate-800">
                  {file ? `${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)` : 'Click to attach CV (PDF, DOC, DOCX, JPG, PNG)'}
                </span>
                <input
                  type="file"
                  accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                  onChange={(e) => setFile(e.target.files?.[0] || null)}
                  className="hidden"
                />
              </label>

              <button
                type="submit"
                disabled={submitting}
                className="w-full py-3.5 rounded-lg bg-[#0B1F3A] hover:bg-[#132E54] disabled:opacity-50 text-white text-sm font-semibold flex items-center justify-center gap-2 transition"
              >
                <Send className="w-4 h-4" />
                {submitting ? 'Submitting CV...' : 'Submit CV Application'}
              </button>
            </form>
          </div>
        </div>
      </section>

      {/* Footer */}
      <footer className="bg-[#0B1F3A] text-slate-300 py-6 px-6 text-xs flex flex-wrap items-center justify-between gap-3">
        <span>Foreign Recruit — Overseas Employment Promoter • BEOE OEP Licence No. 5355/RWP</span>
        <button onClick={onOpenLogin} className="text-white hover:underline font-semibold">
          Portal Login →
        </button>
      </footer>
    </div>
  );
}
