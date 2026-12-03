import React, { useEffect, useState } from 'react';
import {
  ShieldCheck, Users, Smartphone, Building2, Bot, Sparkles, RefreshCw,
  CheckCircle2, AlertCircle, FileUp, LogOut
} from 'lucide-react';
import { api, getStoredToken, setStoredToken } from './api/client';
import { SuperAdminDashboard } from './portals/SuperAdminDashboard';
import { RecruiterPortal } from './portals/RecruiterPortal';
import { CandidatePwaPortal } from './portals/CandidatePwaPortal';
import { EmployerPortal } from './portals/EmployerPortal';
import { ClientCvPortal } from './portals/ClientCvPortal';
import { AiAssistantDrawer } from './components/AiAssistantDrawer';
import { LoginScreen } from './components/LoginScreen';
import { LandingPage } from './components/LandingPage';

const PORTALS = [
  { id: 'admin', label: 'Super Admin Control Center', icon: ShieldCheck, role: 'Super Admin' },
  { id: 'recruiter', label: 'Recruiter / Staff Portal', icon: Users, role: 'Recruiter' },
  { id: 'client-cv', label: 'Client CV Portal', icon: FileUp, role: 'Client' },
  { id: 'candidate', label: 'Candidate Mobile PWA', icon: Smartphone, role: 'Candidate' },
  { id: 'employer', label: 'Employer Client Portal', icon: Building2, role: 'Employer' },
];

export default function App() {
  const [user, setUser] = useState(null);
  const [authChecked, setAuthChecked] = useState(false);
  const [showLogin, setShowLogin] = useState(() => window.location.pathname === '/login');
  const [portal, setPortal] = useState('admin');

  function navigateTo(path) {
    if (window.location.pathname !== path) {
      window.history.pushState({}, '', path);
    }
  }

  useEffect(() => {
    const onPopState = () => {
      const p = window.location.pathname;
      setShowLogin(p === '/login');
      if (p.startsWith('/portal/')) {
        setPortal(p.replace('/portal/', ''));
      }
    };
    window.addEventListener('popstate', onPopState);
    return () => window.removeEventListener('popstate', onPopState);
  }, []);
  const [dashboard, setDashboard] = useState(null);
  const [aiOpen, setAiOpen] = useState(false);
  const [toast, setToast] = useState(null);
  const [loading, setLoading] = useState(false);

  function showToast(message, type = 'success') {
    setToast({ message, type });
    setTimeout(() => setToast(null), 4000);
  }

  async function refreshDashboard() {
    setLoading(true);
    try {
      const data = await api.dashboard();
      setDashboard(data);
    } catch {
      // handled on user action if offline
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    const token = getStoredToken();
    if (!token) {
      setAuthChecked(true);
      return;
    }
    api
      .me()
      .then((u) => {
        setUser(u);
        const pathPortal = window.location.pathname.startsWith('/portal/')
          ? window.location.pathname.replace('/portal/', '')
          : null;
        const target = pathPortal && u.allowed_portals?.includes(pathPortal)
          ? pathPortal
          : (u.allowed_portals?.[0] || 'admin');
        setPortal(target);
        navigateTo(`/portal/${target}`);
        refreshDashboard();
      })
      .catch(() => {
        setStoredToken(null);
      })
      .finally(() => setAuthChecked(true));
  }, []);

  function handleLoginSuccess(loggedInUser) {
    setUser(loggedInUser);
    const target = loggedInUser.allowed_portals?.[0] || 'admin';
    setPortal(target);
    navigateTo(`/portal/${target}`);
    refreshDashboard();
  }

  async function handleLogout() {
    try {
      await api.logout();
    } catch {
      // ignore
    }
    setStoredToken(null);
    setUser(null);
    setShowLogin(false);
    navigateTo('/');
    showToast('Signed out.', 'success');
  }

  const toastBanner = toast && (
    <div
      className={`fixed bottom-5 right-5 z-50 px-4 py-3 rounded-xl border shadow-2xl flex items-center gap-2.5 text-xs font-medium ${
        toast.type === 'error'
          ? 'bg-rose-950/95 border-rose-500/40 text-rose-200'
          : 'bg-emerald-950/95 border-emerald-500/40 text-emerald-200'
      }`}
    >
      {toast.type === 'error' ? (
        <AlertCircle className="w-4 h-4 text-rose-400 shrink-0" />
      ) : (
        <CheckCircle2 className="w-4 h-4 text-emerald-400 shrink-0" />
      )}
      <span>{toast.message}</span>
    </div>
  );

  if (!authChecked) {
    return (
      <div className="min-h-screen bg-[#040B1A] text-slate-400 flex items-center justify-center text-sm">
        Verifying session...
      </div>
    );
  }

  if (!user) {
    return (
      <>
        {showLogin ? (
          <LoginScreen
            onLoginSuccess={handleLoginSuccess}
            onBackToLanding={() => {
              setShowLogin(false);
              navigateTo('/');
            }}
            onToast={showToast}
          />
        ) : (
          <LandingPage
            onOpenLogin={() => {
              setShowLogin(true);
              navigateTo('/login');
            }}
            onToast={showToast}
          />
        )}
        {toastBanner}
      </>
    );
  }

  const allowedPortals = PORTALS.filter((p) => user.allowed_portals?.includes(p.id));
  const currentPortalMeta = allowedPortals.find((p) => p.id === portal) || allowedPortals[0];

  return (
    <div className="min-h-screen bg-[#040B1A] text-slate-100 flex flex-col">
      {/* Top Executive Header */}
      <header className="sticky top-0 z-40 border-b border-slate-800/80 bg-[#06142E]/95 backdrop-blur-md">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 py-3.5 flex flex-wrap items-center justify-between gap-4">
          <div className="flex items-center gap-3">
            <div className="w-1.5 h-9 rounded-full bg-gradient-to-b from-cyan-400 to-blue-600" />
            <div>
              <div className="flex items-center gap-2.5">
                <h1 className="text-base sm:text-lg font-extrabold tracking-wide text-white">
                  FOREIGN RECRUIT
                </h1>
                <span className="hidden sm:inline-flex items-center px-2 py-0.5 rounded-md bg-sky-500/15 border border-sky-500/30 text-[10px] font-mono font-semibold text-sky-300">
                  OEP LICENCE 5355/RWP
                </span>
              </div>
              <p className="text-[11px] text-sky-300/80 font-medium">
                Signed in as <span className="text-white font-semibold">{user.name}</span> •{' '}
                <span className="text-cyan-300">{user.role}</span>
              </p>
            </div>
          </div>

          <div className="flex items-center gap-2.5">
            <button
              onClick={refreshDashboard}
              className="p-2 rounded-xl bg-slate-900/80 border border-slate-800 text-slate-400 hover:text-white transition"
              title="Refresh live data"
            >
              <RefreshCw className={`w-4 h-4 ${loading ? 'animate-spin' : ''}`} />
            </button>
            <button
              onClick={() => setAiOpen(true)}
              className="px-3.5 py-2 rounded-xl bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 text-white text-xs font-semibold flex items-center gap-2 shadow-lg shadow-cyan-950/50 transition"
            >
              <Bot className="w-4 h-4" />
              <span className="hidden sm:inline">AI Assistant</span>
              <Sparkles className="w-3.5 h-3.5" />
            </button>
            <button
              onClick={handleLogout}
              className="px-3 py-2 rounded-xl bg-slate-900 border border-slate-700 hover:border-rose-500/50 text-slate-300 hover:text-rose-300 text-xs font-semibold flex items-center gap-1.5 transition"
            >
              <LogOut className="w-3.5 h-3.5" />
              Sign Out
            </button>
          </div>
        </div>

        {/* Role-Scoped Portal Tabs */}
        <div className="max-w-7xl mx-auto px-4 sm:px-6 pb-3 flex flex-wrap gap-2">
          {allowedPortals.map((p) => {
            const Icon = p.icon;
            const active = portal === p.id;
            return (
              <button
                key={p.id}
                onClick={() => {
                  setPortal(p.id);
                  navigateTo(`/portal/${p.id}`);
                }}
                className={`flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold border transition ${
                  active
                    ? 'bg-sky-500/20 text-sky-200 border-sky-400/50 shadow-sm'
                    : 'bg-slate-900/50 text-slate-400 border-slate-800/80 hover:text-white hover:border-slate-700'
                }`}
              >
                <Icon className="w-4 h-4 text-sky-400" />
                {p.label}
              </button>
            );
          })}
        </div>
      </header>

      {/* Main Content */}
      <main className="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-6">
        {portal === 'client-cv' && (
          <ClientCvPortal onRefresh={refreshDashboard} onToast={showToast} />
        )}
        {portal === 'admin' && (
          <SuperAdminDashboard data={dashboard} onRefresh={refreshDashboard} onToast={showToast} />
        )}
        {portal === 'recruiter' && (
          <RecruiterPortal onRefresh={refreshDashboard} onToast={showToast} />
        )}
        {portal === 'candidate' && (
          <CandidatePwaPortal user={user} onRefresh={refreshDashboard} onToast={showToast} />
        )}
        {portal === 'employer' && (
          <EmployerPortal onRefresh={refreshDashboard} onToast={showToast} />
        )}
      </main>

      <footer className="border-t border-slate-900 bg-slate-950/80 py-3 px-6 text-[11px] text-slate-500 flex flex-wrap items-center justify-between gap-2">
        <span>Foreign Recruit • BEOE OEP Licence No. 5355/RWP • ats.foreignrecruit.com</span>
        <span>Role-Based Access Active ({user.role}) • Synthetic Demo Data</span>
      </footer>

      <AiAssistantDrawer
        open={aiOpen}
        onClose={() => setAiOpen(false)}
        role={currentPortalMeta?.role || user.role}
        onToast={showToast}
      />

      {toastBanner}
    </div>
  );
}
