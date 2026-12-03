import React, { useState } from 'react';
import { Lock, Mail, ShieldCheck, Users, Building2, FileUp, LogIn, ArrowLeft } from 'lucide-react';
import { api, setStoredToken } from '../api/client';

const DEMO_ROLES = [
  {
    role: 'Super Admin',
    email: 'admin@foreignrecruit.com',
    desc: 'Control Center, CV Inbox & Contact, Rule Builder, Audit Logs',
    icon: ShieldCheck,
    color: 'from-blue-600/20 to-cyan-500/20 border-sky-500/40 text-sky-300',
  },
  {
    role: 'Recruiter',
    email: 'recruiter@foreignrecruit.com',
    desc: 'Talent Pool, OCR/NADRA, AI Matching, Delegations & ERP',
    icon: Users,
    color: 'from-indigo-600/20 to-blue-500/20 border-indigo-500/40 text-indigo-300',
  },
  {
    role: 'Client / Candidate',
    email: 'client@example.pk',
    desc: 'Upload CV to Admin, Mobile PWA, QR Pass & Application Tracker',
    icon: FileUp,
    color: 'from-emerald-600/20 to-teal-500/20 border-emerald-500/40 text-emerald-300',
  },
  {
    role: 'Employer',
    email: 'employer@aljubail.example',
    desc: 'Assigned Demands & Shortlisted Trade Test Roster Only',
    icon: Building2,
    color: 'from-amber-600/20 to-orange-500/20 border-amber-500/40 text-amber-300',
  },
];

export function LoginScreen({ onLoginSuccess, onBackToLanding, onToast }) {
  const [email, setEmail] = useState('admin@foreignrecruit.com');
  const [password, setPassword] = useState('demo1234');
  const [loading, setLoading] = useState(false);

  async function doLogin(targetEmail, targetPass) {
    setLoading(true);
    try {
      const res = await api.login(targetEmail, targetPass);
      setStoredToken(res.token);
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

  return (
    <div className="min-h-screen bg-[#040B1A] text-slate-100 flex items-center justify-center p-4">
      <div className="w-full max-w-4xl grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        {/* Left: Brand & Login Form */}
        <div className="lg:col-span-6 p-7 rounded-3xl bg-slate-900/90 border border-slate-800 shadow-2xl flex flex-col justify-between space-y-6">
          <div>
            {onBackToLanding && (
              <button
                type="button"
                onClick={onBackToLanding}
                className="mb-4 inline-flex items-center gap-1.5 text-xs text-sky-400 hover:text-sky-300"
              >
                <ArrowLeft className="w-3.5 h-3.5" /> Back to Public Landing Page
              </button>
            )}
            <div className="flex items-center gap-3">
              <div className="w-1.5 h-10 rounded-full bg-gradient-to-b from-cyan-400 to-blue-600" />
              <div>
                <h1 className="text-xl font-extrabold tracking-wide text-white">FOREIGN RECRUIT</h1>
                <p className="text-xs text-sky-300">BEOE OEP Licence No. 5355/RWP • ATS + ERP</p>
              </div>
            </div>
            <h2 className="mt-6 text-lg font-bold text-white">Role-Based Portal Sign In</h2>
            <p className="text-xs text-slate-400 mt-1">
              Server-enforced RBAC. Each role accesses only its authorized portal and records.
            </p>
          </div>

          <form onSubmit={handleSubmit} className="space-y-4">
            <div>
              <label className="text-xs text-slate-400 block mb-1.5">Email Address</label>
              <div className="relative">
                <Mail className="w-4 h-4 text-slate-500 absolute left-3.5 top-3" />
                <input
                  type="email"
                  required
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  className="w-full bg-slate-950 border border-slate-800 rounded-xl pl-10 pr-4 py-2.5 text-sm text-white focus:outline-none focus:border-sky-500"
                />
              </div>
            </div>
            <div>
              <label className="text-xs text-slate-400 block mb-1.5">Password</label>
              <div className="relative">
                <Lock className="w-4 h-4 text-slate-500 absolute left-3.5 top-3" />
                <input
                  type="password"
                  required
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  className="w-full bg-slate-950 border border-slate-800 rounded-xl pl-10 pr-4 py-2.5 text-sm text-white focus:outline-none focus:border-sky-500"
                />
              </div>
            </div>

            <button
              type="submit"
              disabled={loading}
              className="w-full py-3 rounded-xl bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 disabled:opacity-50 text-white text-sm font-semibold flex items-center justify-center gap-2 shadow-lg shadow-sky-950/50 transition"
            >
              <LogIn className="w-4 h-4" />
              {loading ? 'Signing in...' : 'Sign In'}
            </button>
          </form>

          <p className="text-[11px] text-slate-500">
            Demo password for all accounts: <code className="text-sky-300">demo1234</code>
          </p>
        </div>

        {/* Right: 1-Click Demo Role Cards */}
        <div className="lg:col-span-6 p-7 rounded-3xl bg-[#06142E]/80 border border-slate-800/90 space-y-4 flex flex-col justify-center">
          <div>
            <h3 className="text-sm font-bold text-white uppercase tracking-wider">Quick Demo Role Access</h3>
            <p className="text-xs text-slate-400 mt-0.5">Click any role below to sign in immediately with that role&apos;s permissions:</p>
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
                  className={`w-full text-left p-4 rounded-2xl bg-gradient-to-r ${item.color} border hover:brightness-110 transition flex items-start gap-3.5`}
                >
                  <div className="p-2.5 rounded-xl bg-slate-950/60 shrink-0">
                    <Icon className="w-5 h-5" />
                  </div>
                  <div className="flex-1 min-w-0">
                    <div className="flex items-center justify-between gap-2">
                      <span className="text-sm font-bold text-white">{item.role}</span>
                      <span className="font-mono text-[11px] opacity-80 truncate">{item.email}</span>
                    </div>
                    <p className="text-xs text-slate-300 mt-1">{item.desc}</p>
                  </div>
                </button>
              );
            })}
          </div>
        </div>
      </div>
    </div>
  );
}
