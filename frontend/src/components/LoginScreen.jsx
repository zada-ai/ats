import React, { useEffect, useState } from 'react';
import {
  Lock, Mail, ShieldCheck, Users, Building2, FileUp, LogIn,
  ArrowLeft, UserPlus, KeyRound, Phone, CheckCircle2
} from 'lucide-react';
import { api, setStoredToken } from '../api/client';
import { BrandLogo } from './BrandLogo';

const DEMO_ROLES = [
  {
    role: 'Super Admin',
    email: 'admin@foreignrecruit.com',
    desc: 'Control Center, CV Inbox & Contact, Rule Builder, Audit Logs',
    icon: ShieldCheck,
  },
  {
    role: 'Recruiter',
    email: 'recruiter@foreignrecruit.com',
    desc: 'Talent Pool, OCR/NADRA, AI Matching, Delegations & ERP',
    icon: Users,
  },
  {
    role: 'Client / Candidate',
    email: 'client@example.pk',
    desc: 'Upload CV to Admin, Mobile PWA, QR Pass & Application Tracker',
    icon: FileUp,
  },
  {
    role: 'Employer',
    email: 'employer@aljubail.example',
    desc: 'Assigned Demands & Shortlisted Trade Test Roster Only',
    icon: Building2,
  },
];

export function LoginScreen({ onLoginSuccess, onBackToLanding, onToast }) {
  const [mode, setMode] = useState('login'); // 'login' | 'register'
  const [demoMode, setDemoMode] = useState(!import.meta.env.PROD);
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);

  // Public Candidate OTP Registration State
  const [otpSent, setOtpSent] = useState(false);
  const [cooldown, setCooldown] = useState(0);
  const [regForm, setRegForm] = useState({
    phone: '+92 300 ',
    email: '',
    cnic_raw: '',
    channel: 'WhatsApp',
    otp: '',
    full_name: '',
    password: '',
    password_confirmation: '',
    preferred_trade: 'TIG Welder',
    experience_years: 3,
    city: 'Rawalpindi',
    passport_no: '',
  });

  useEffect(() => {
    if (import.meta.env.PROD) {
      setDemoMode(false);
      return;
    }
    api
      .health()
      .then((h) => setDemoMode(Boolean(h?.demo_mode)))
      .catch(() => setDemoMode(false));
  }, []);

  useEffect(() => {
    if (cooldown <= 0) return;
    const t = setTimeout(() => setCooldown((c) => c - 1), 1000);
    return () => clearTimeout(t);
  }, [cooldown]);

  async function doLogin(targetEmail, targetPass) {
    setLoading(true);
    try {
      const res = await api.login(targetEmail, targetPass);
      setStoredToken(null);
      onLoginSuccess(res.user);
      onToast(`Signed in as ${res.user.name} (${res.user.role})`, 'success');
    } catch (err) {
      onToast(err.message, 'error');
    } finally {
      setLoading(false);
    }
  }

  function handleSubmit(e) {
    e.preventDefault();
    doLogin(email, password);
  }

  async function handleRequestOtp(e) {
    e.preventDefault();
    if (cooldown > 0) return;
    setLoading(true);
    try {
      const res = await api.requestCandidateOtp({
        phone: regForm.phone || null,
        email: regForm.email || null,
        cnic_raw: regForm.cnic_raw,
        channel: regForm.channel,
      });
      setOtpSent(true);
      setCooldown(60);
      onToast(res.message, 'success');
    } catch (err) {
      onToast(err.message, 'error');
    } finally {
      setLoading(false);
    }
  }

  async function handleRegisterCandidate(e) {
    e.preventDefault();
    if (regForm.password !== regForm.password_confirmation) {
      onToast('Passwords do not match.', 'error');
      return;
    }
    setLoading(true);
    try {
      const res = await api.registerCandidatePublic({
        ...regForm,
        experience_years: Number(regForm.experience_years),
      });
      setStoredToken(null);
      onLoginSuccess(res.user);
      onToast(`Account created (${res.candidate?.candidate_code}). Welcome to Foreign Recruit!`, 'success');
    } catch (err) {
      onToast(err.message, 'error');
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="min-h-screen bg-[#F7F9FC] text-[#1B3054] flex items-center justify-center p-4">
      <div className={`w-full ${demoMode && mode === 'login' ? 'max-w-4xl grid-cols-1 lg:grid-cols-12' : 'max-w-lg grid-cols-1'} grid gap-6 items-stretch`}>
        {/* Left / Main Card: Sign In or Public OTP Candidate Registration */}
        <div className={`${demoMode && mode === 'login' ? 'lg:col-span-6' : ''} p-7 brand-card flex flex-col justify-between space-y-6`}>
          <div>
            <div className="flex items-center justify-between gap-2 mb-4">
              {onBackToLanding ? (
                <button
                  type="button"
                  onClick={onBackToLanding}
                  className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#4C5B77] hover:text-[#1B3054] transition"
                >
                  <ArrowLeft className="w-3.5 h-3.5" /> Back to Landing Page
                </button>
              ) : <span />}

              <div className="inline-flex rounded-xl bg-[#F7F9FC] border border-[#DCE2EC] p-0.5 text-xs font-semibold">
                <button
                  type="button"
                  onClick={() => setMode('login')}
                  className={`px-3 py-1.5 rounded-lg transition ${mode === 'login' ? 'bg-[#1B3054] text-white' : 'text-[#4C5B77]'}`}
                >
                  Sign In
                </button>
                <button
                  type="button"
                  onClick={() => setMode('register')}
                  className={`px-3 py-1.5 rounded-lg transition ${mode === 'register' ? 'bg-[#1B3054] text-white' : 'text-[#4C5B77]'}`}
                >
                  Candidate Sign Up
                </button>
              </div>
            </div>

            <BrandLogo variant="light" />
            <h2 className="mt-5 text-xl font-bold text-[#1B3054]">
              {mode === 'login' ? 'Role-Based Portal Sign In' : 'Candidate Self-Registration (OTP)'}
            </h2>
            <p className="text-xs text-[#4C5B77] mt-1">
              {mode === 'login'
                ? 'Authenticated via HttpOnly secure session. Each role accesses only its authorized records.'
                : 'Verify your contact via 6-digit OTP to create your single Foreign Recruit candidate account.'}
            </p>
          </div>

          {mode === 'login' ? (
            <form onSubmit={handleSubmit} className="space-y-4">
              <div>
                <label className="text-xs font-semibold text-[#4C5B77] block mb-1.5">Email Address</label>
                <div className="relative">
                  <Mail className="w-4 h-4 text-[#4C5B77] absolute left-3.5 top-3" />
                  <input
                    type="email"
                    required
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                    placeholder="you@example.com"
                    className="w-full brand-input pl-10 pr-4 py-2.5 text-sm"
                  />
                </div>
              </div>
              <div>
                <label className="text-xs font-semibold text-[#4C5B77] block mb-1.5">Password</label>
                <div className="relative">
                  <Lock className="w-4 h-4 text-[#4C5B77] absolute left-3.5 top-3" />
                  <input
                    type="password"
                    required
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    placeholder="Enter your password"
                    className="w-full brand-input pl-10 pr-4 py-2.5 text-sm"
                  />
                </div>
              </div>

              <button
                type="submit"
                disabled={loading}
                className="w-full py-3 btn-primary disabled:opacity-50 text-sm flex items-center justify-center gap-2 shadow-sm"
              >
                <LogIn className="w-4 h-4 text-[#E7BD5A]" />
                {loading ? 'Signing in...' : 'Sign In'}
              </button>
            </form>
          ) : (
            <div className="space-y-4">
              {/* Step 1: Request OTP */}
              <form onSubmit={handleRequestOtp} className="p-4 rounded-xl bg-[#F7F9FC] border border-[#DCE2EC] space-y-3">
                <div className="text-xs font-bold text-[#1B3054] flex items-center gap-1.5">
                  <KeyRound className="w-4 h-4 text-[#E7BD5A]" />
                  Step 1 — Request Verification Code
                </div>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label className="text-[11px] font-semibold text-[#4C5B77] block mb-1">Phone / WhatsApp *</label>
                    <div className="relative">
                      <Phone className="w-3.5 h-3.5 text-[#4C5B77] absolute left-3 top-2.5" />
                      <input
                        required
                        value={regForm.phone}
                        onChange={(e) => setRegForm({ ...regForm, phone: e.target.value })}
                        className="w-full brand-input pl-8 pr-3 py-2 text-xs"
                      />
                    </div>
                  </div>
                  <div>
                    <label className="text-[11px] font-semibold text-[#4C5B77] block mb-1">CNIC Number *</label>
                    <input
                      required
                      minLength={13}
                      placeholder="37405-1234567-1"
                      value={regForm.cnic_raw}
                      onChange={(e) => setRegForm({ ...regForm, cnic_raw: e.target.value })}
                      className="w-full brand-input px-3 py-2 text-xs"
                    />
                  </div>
                </div>
                <div className="flex items-center justify-between gap-2">
                  <select
                    value={regForm.channel}
                    onChange={(e) => setRegForm({ ...regForm, channel: e.target.value })}
                    className="brand-select px-3 py-2 text-xs"
                  >
                    <option value="WhatsApp">WhatsApp OTP</option>
                    <option value="Email">Email OTP</option>
                  </select>
                  <button
                    type="submit"
                    disabled={loading || cooldown > 0}
                    className="px-4 py-2 btn-primary disabled:opacity-50 text-xs"
                  >
                    {cooldown > 0 ? `Resend in ${cooldown}s` : otpSent ? 'Resend OTP' : 'Send OTP'}
                  </button>
                </div>
              </form>

              {/* Step 2: Verify OTP & Complete Registration */}
              {otpSent && (
                <form onSubmit={handleRegisterCandidate} className="space-y-3">
                  <div className="text-xs font-bold text-[#1B3054] flex items-center gap-1.5">
                    <CheckCircle2 className="w-4 h-4 text-emerald-700" />
                    Step 2 — Verify OTP &amp; Create Account
                  </div>
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input
                      required
                      maxLength={6}
                      placeholder="6-Digit OTP *"
                      value={regForm.otp}
                      onChange={(e) => setRegForm({ ...regForm, otp: e.target.value })}
                      className="brand-input px-3 py-2 text-xs"
                    />
                    <input
                      required
                      placeholder="Full Name *"
                      value={regForm.full_name}
                      onChange={(e) => setRegForm({ ...regForm, full_name: e.target.value })}
                      className="brand-input px-3 py-2 text-xs"
                    />
                    <input
                      type="email"
                      required
                      placeholder="Email Address *"
                      value={regForm.email}
                      onChange={(e) => setRegForm({ ...regForm, email: e.target.value })}
                      className="brand-input px-3 py-2 text-xs"
                    />
                    <input
                      required
                      placeholder="City *"
                      value={regForm.city}
                      onChange={(e) => setRegForm({ ...regForm, city: e.target.value })}
                      className="brand-input px-3 py-2 text-xs"
                    />
                    <select
                      value={regForm.preferred_trade}
                      onChange={(e) => setRegForm({ ...regForm, preferred_trade: e.target.value })}
                      className="brand-select px-3 py-2 text-xs"
                    >
                      <option>TIG Welder</option>
                      <option>Pipe Fitter</option>
                      <option>Industrial Electrician</option>
                      <option>Heavy Equipment Operator</option>
                      <option>Safety Officer (HSE)</option>
                    </select>
                    <input
                      type="number"
                      min="0"
                      max="45"
                      required
                      placeholder="Experience (yrs)"
                      value={regForm.experience_years}
                      onChange={(e) => setRegForm({ ...regForm, experience_years: e.target.value })}
                      className="brand-input px-3 py-2 text-xs"
                    />
                    <input
                      type="password"
                      required
                      minLength={8}
                      placeholder="Password (min 8 chars) *"
                      value={regForm.password}
                      onChange={(e) => setRegForm({ ...regForm, password: e.target.value })}
                      className="brand-input px-3 py-2 text-xs"
                    />
                    <input
                      type="password"
                      required
                      minLength={8}
                      placeholder="Confirm Password *"
                      value={regForm.password_confirmation}
                      onChange={(e) => setRegForm({ ...regForm, password_confirmation: e.target.value })}
                      className="brand-input px-3 py-2 text-xs"
                    />
                  </div>
                  <button
                    type="submit"
                    disabled={loading}
                    className="w-full py-2.5 btn-primary disabled:opacity-50 text-xs flex items-center justify-center gap-2"
                  >
                    <UserPlus className="w-4 h-4 text-[#E7BD5A]" />
                    {loading ? 'Creating Account...' : 'Verify OTP & Register'}
                  </button>
                </form>
              )}
            </div>
          )}

          <p className="text-[11px] text-[#4C5B77]">
            Protected by Sanctum HttpOnly Sessions &amp; HMAC-SHA-256 CNIC privacy.
          </p>
        </div>

        {/* Right: Quick Demo Role Cards (Strictly Gated Behind Non-Production Environment) */}
        {demoMode && mode === 'login' && (
          <div className="lg:col-span-6 p-7 rounded-2xl bg-[#1B3054] text-white shadow-xl space-y-4 flex flex-col justify-center">
            <div>
              <div className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#E7BD5A]/20 border border-[#E7BD5A]/50 text-[11px] font-semibold text-[#E7BD5A] mb-2">
                24/7 Recruitment • Non-Prod Demo Mode
              </div>
              <h3 className="text-base font-bold text-white">Quick Demo Role Access</h3>
              <p className="text-xs text-slate-300 mt-0.5">
                Available only in local/non-production environments. Disabled automatically in production.
              </p>
            </div>

            <div className="space-y-3">
              {DEMO_ROLES.map((item) => {
                const Icon = item.icon;
                return (
                  <button
                    key={item.email}
                    type="button"
                    disabled={loading}
                    onClick={() => {
                      setEmail(item.email);
                      setPassword('demo1234');
                      doLogin(item.email, 'demo1234');
                    }}
                    className="w-full text-left p-4 rounded-xl bg-white/8 hover:bg-white/15 border border-white/15 hover:border-[#E7BD5A]/60 transition flex items-start gap-3.5"
                  >
                    <div className="p-2.5 rounded-xl bg-[#E7BD5A]/20 text-[#E7BD5A] shrink-0">
                      <Icon className="w-5 h-5" />
                    </div>
                    <div className="flex-1 min-w-0">
                      <div className="flex items-center justify-between gap-2">
                        <span className="text-sm font-bold text-white">{item.role}</span>
                        <span className="text-[11px] text-[#E7BD5A] truncate">{item.email}</span>
                      </div>
                      <p className="text-xs text-slate-300 mt-1">{item.desc}</p>
                    </div>
                  </button>
                );
              })}
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
