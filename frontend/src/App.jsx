import React, { useEffect, useState } from 'react';
import {
  ShieldCheck, Users, Smartphone, Building2, Bot, Sparkles, RefreshCw,
  CheckCircle2, AlertCircle, FileUp, LogOut, Menu, X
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
import { BrandLogo } from './components/BrandLogo';

const PORTALS = [
  { id: 'admin', label: 'Control Center', icon: ShieldCheck, role: 'Super Admin' },
  { id: 'recruiter', label: 'Recruiter & ERP', icon: Users, role: 'Recruiter' },
  { id: 'client-cv', label: 'Client CV Portal', icon: FileUp, role: 'Client' },
  { id: 'candidate', label: 'Candidate PWA', icon: Smartphone, role: 'Candidate' },
  { id: 'employer', label: 'Employer Portal', icon: Building2, role: 'Employer' },
];

export default function App() {
  const [user, setUser] = useState(null);
  const [authChecked, setAuthChecked] = useState(false);
  const [showLogin, setShowLogin] = useState(() => window.location.pathname === '/login');
  const [portal, setPortal] = useState('admin');
  const [mobileNavOpen, setMobileNavOpen] = useState(false);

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

    const onUnauthorized = () => {
      setStoredToken(null);
      setUser(null);
      setShowLogin(true);
      navigateTo('/login');
      showToast('Session expired. Please sign in again.', 'error');
    };
    window.addEventListener('fr:unauthorized', onUnauthorized);
    return () => window.removeEventListener('fr:unauthorized', onUnauthorized);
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
      className={`fixed bottom-5 right-5 z-50 px-4 py-3 rounded-xl border shadow-xl flex items-center gap-2.5 text-xs font-semibold ${
        toast.type === 'error'
          ? 'bg-rose-50 border-rose-200 text-rose-800'
          : 'bg-white border-[#E7BD5A] text-[#1B3054]'
      }`}
    >
      {toast.type === 'error' ? (
        <AlertCircle className="w-4 h-4 text-rose-600 shrink-0" />
      ) : (
        <CheckCircle2 className="w-4 h-4 text-emerald-600 shrink-0" />
      )}
      <span>{toast.message}</span>
    </div>
  );

  if (!authChecked) {
    return (
      <div className="min-h-screen bg-white text-[#4C5B77] flex items-center justify-center text-sm font-medium">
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

  const sidebarContent = (
    <div className="flex flex-col h-full bg-[#1B3054] text-white">
      <div className="px-5 py-5 border-b border-white/10 flex items-center justify-between">
        <BrandLogo variant="dark" />
        <button
          type="button"
          onClick={() => setMobileNavOpen(false)}
          className="lg:hidden p-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-white/10"
        >
          <X className="w-4 h-4" />
        </button>
      </div>

      <div className="px-4 py-4 flex-1 overflow-y-auto space-y-1.5">
        <p className="px-3 pb-2 text-[10px] font-bold uppercase tracking-widest text-slate-300/70">
          Workspace Modules
        </p>
        {allowedPortals.map((p) => {
          const Icon = p.icon;
          const active = portal === p.id;
          return (
            <button
              key={p.id}
              onClick={() => {
                setPortal(p.id);
                navigateTo(`/portal/${p.id}`);
                setMobileNavOpen(false);
              }}
              className={`relative w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition ${
                active
                  ? 'bg-white/12 text-white shadow-sm'
                  : 'text-slate-300 hover:text-white hover:bg-white/8'
              }`}
            >
              {active && (
                <span className="absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-[#E7BD5A]" />
              )}
              <Icon className={`w-4 h-4 shrink-0 ${active ? 'text-[#E7BD5A]' : 'text-slate-300'}`} />
              <span className="truncate">{p.label}</span>
            </button>
          );
        })}
      </div>

      <div className="p-4 border-t border-white/10 space-y-3">
        <div className="p-3 rounded-xl bg-white/8 border border-white/10">
          <div className="text-xs font-bold text-white truncate">{user.name}</div>
          <div className="text-[11px] text-[#E7BD5A] font-medium mt-0.5">{user.role}</div>
        </div>
        <button
          onClick={handleLogout}
          className="w-full py-2.5 px-3 rounded-xl bg-white/8 hover:bg-rose-500/20 border border-white/15 hover:border-rose-400/50 text-xs font-semibold text-slate-200 hover:text-white flex items-center justify-center gap-2 transition"
        >
          <LogOut className="w-3.5 h-3.5" />
          Sign Out
        </button>
      </div>
    </div>
  );

  return (
    <div className="min-h-screen bg-[#F7F9FC] text-[#1B3054] flex">
      {/* Desktop Navy Sidebar */}
      <aside className="hidden lg:block w-64 shrink-0 sticky top-0 h-screen shadow-lg z-30">
        {sidebarContent}
      </aside>

      {/* Mobile Sidebar Drawer */}
      {mobileNavOpen && (
        <div className="fixed inset-0 z-50 lg:hidden flex">
          <div className="w-64 h-full shadow-2xl">{sidebarContent}</div>
          <div className="flex-1 bg-[#1B3054]/40 backdrop-blur-xs" onClick={() => setMobileNavOpen(false)} />
        </div>
      )}

      {/* Main White Content Column */}
      <div className="flex-1 min-w-0 flex flex-col">
        {/* Top White Navigation Bar */}
        <header className="sticky top-0 z-20 bg-white/95 backdrop-blur border-b border-[#DCE2EC]">
          <div className="px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <div className="flex items-center gap-3 min-w-0">
              <button
                type="button"
                onClick={() => setMobileNavOpen(true)}
                className="lg:hidden p-2 rounded-xl border border-[#DCE2EC] text-[#1B3054] hover:bg-[#F7F9FC]"
              >
                <Menu className="w-4 h-4" />
              </button>
              <div className="min-w-0">
                <div className="flex items-center gap-2">
                  <h1 className="text-base sm:text-lg font-bold text-[#1B3054] truncate">
                    {currentPortalMeta?.label || 'Foreign Recruit'}
                  </h1>
                  <span className="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#E7BD5A]/20 border border-[#E7BD5A]/60 text-[11px] font-bold text-[#1B3054]">
                    OEP 5355/RWP
                  </span>
                </div>
                <p className="text-xs text-[#4C5B77] hidden sm:block">
                  24/7 Overseas Recruitment ATS + ERP • {user.role} Workspace
                </p>
              </div>
            </div>

            <div className="flex items-center gap-2.5">
              <button
                onClick={refreshDashboard}
                className="p-2 btn-secondary text-[#4C5B77] hover:text-[#1B3054]"
                title="Refresh live data"
              >
                <RefreshCw className={`w-4 h-4 ${loading ? 'animate-spin text-[#1B3054]' : ''}`} />
              </button>
              <button
                onClick={() => setAiOpen(true)}
                className="px-3.5 py-2 btn-gold text-xs flex items-center gap-2 shadow-sm"
              >
                <Bot className="w-4 h-4" />
                <span className="hidden sm:inline">AI Assistant</span>
                <Sparkles className="w-3.5 h-3.5" />
              </button>
            </div>
          </div>
        </header>

        {/* Main Content Area */}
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

        <footer className="border-t border-[#DCE2EC] bg-white py-3 px-6 text-[11px] text-[#4C5B77] flex flex-wrap items-center justify-between gap-2">
          <span>24/7 Recruitment • Foreign Recruit • BEOE OEP Licence No. 5355/RWP</span>
          <span>Role-Based Access Active ({user.role})</span>
        </footer>
      </div>

      <AiAssistantDrawer
        open={aiOpen}
        onClose={() => setAiOpen(false)}
        role={user.role}
        onToast={showToast}
      />
      {toastBanner}
    </div>
  );
}
