import React, { useEffect, useState } from 'react';
import {
  Activity, ShieldCheck, Users, Briefcase, DollarSign, Cpu,
  Sliders, CheckCircle2, PauseCircle, PlayCircle, Lock, FileText, Download, Send, MessageSquare
} from 'lucide-react';
import { api } from '../api/client';
import { StatusBadge } from '../components/Badges';

export function SuperAdminDashboard({ data, onRefresh, onToast }) {
  const [workflows, setWorkflows] = useState([]);
  const [audits, setAudits] = useState([]);
  const [health, setHealth] = useState(null);
  const [clientCvs, setClientCvs] = useState([]);
  const [contactTarget, setContactTarget] = useState(null);
  const [contactChannel, setContactChannel] = useState('WhatsApp');
  const [contactMsg, setContactMsg] = useState('Assalam-o-Alaikum, we received your CV and would like to schedule your interview.');

  // Page 19 Monthly Operating Scenario interactive calculator
  const [monthlyCandidates, setMonthlyCandidates] = useState(1000);
  const [nadraPct, setNadraPct] = useState(30);
  const [waMsgsPerCand, setWaMsgsPerCand] = useState(1);

  async function loadAdminExtras() {
    const [w, a, h, cvs] = await Promise.all([
      api.workflows(),
      api.auditLogs(),
      api.health(),
      api.clientCvs(),
    ]);
    setWorkflows(w);
    setAudits(a);
    setHealth(h);
    setClientCvs(cvs);
  }

  useEffect(() => {
    loadAdminExtras();
  }, []);

  async function handleContactSubmit(e) {
    e.preventDefault();
    if (!contactTarget) return;
    try {
      await api.contactClientCv(contactTarget.id, {
        contact_channel: contactChannel,
        contact_message: contactMsg,
        status: 'Contacted',
      });
      onToast(`Contacted ${contactTarget.full_name} via ${contactChannel}.`, 'success');
      setContactTarget(null);
      await loadAdminExtras();
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  async function handleToggleRule(id) {
    try {
      const updated = await api.toggleWorkflow(id);
      setWorkflows((prev) => prev.map((r) => (r.id === id ? updated : r)));
      onToast(`Rule "${updated.name}" ${updated.is_active ? 'activated' : 'paused'}.`, 'success');
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  const kpis = data?.kpis || {};
  const nadraCost = Math.round(monthlyCandidates * (nadraPct / 100) * 35);
  const waCost = Math.round(monthlyCandidates * waMsgsPerCand * 4.2);
  const aiCost = monthlyCandidates * 3;
  const emailCost = Math.round(monthlyCandidates * 4 * 0.028);
  const otherCost = 1000;
  const totalScenarioPkr = nadraCost + waCost + aiCost + emailCost + otherCost;

  return (
    <div className="space-y-6">
      {/* KPI Grid */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div className="p-5 rounded-2xl bg-slate-900/80 border border-slate-800 shadow-lg">
          <div className="flex items-center justify-between">
            <span className="text-xs font-medium text-slate-400">Talent Pool</span>
            <Users className="w-4 h-4 text-sky-400" />
          </div>
          <div className="mt-2 flex items-baseline gap-2">
            <span className="text-2xl font-bold text-white">{kpis.total_candidates ?? 0}</span>
            <span className="text-xs text-emerald-400">{kpis.verified_candidates ?? 0} NADRA Verified</span>
          </div>
          <p className="mt-1 text-[11px] text-slate-500">Target load: 50,000+ profiles</p>
        </div>

        <div className="p-5 rounded-2xl bg-slate-900/80 border border-slate-800 shadow-lg">
          <div className="flex items-center justify-between">
            <span className="text-xs font-medium text-slate-400">Authorized Demands</span>
            <Briefcase className="w-4 h-4 text-cyan-400" />
          </div>
          <div className="mt-2 flex items-baseline gap-2">
            <span className="text-2xl font-bold text-white">{kpis.active_demands ?? 0}</span>
            <span className="text-xs text-cyan-300">{kpis.open_vacancies ?? 0} open vacancies</span>
          </div>
          <p className="mt-1 text-[11px] text-slate-500">OEP Licence: 5355/RWP</p>
        </div>

        <div className="p-5 rounded-2xl bg-slate-900/80 border border-slate-800 shadow-lg">
          <div className="flex items-center justify-between">
            <span className="text-xs font-medium text-slate-400">Monthly API Spend</span>
            <DollarSign className="w-4 h-4 text-amber-400" />
          </div>
          <div className="mt-2 flex items-baseline gap-2">
            <span className="text-2xl font-bold text-white">
              PKR {Number(kpis.api_spend_pkr ?? 0).toLocaleString()}
            </span>
            <span className="text-xs text-slate-400">/ 30,000 cap</span>
          </div>
          <div className="mt-2 h-1.5 w-full bg-slate-800 rounded-full overflow-hidden">
            <div
              className="h-full bg-gradient-to-r from-sky-500 to-cyan-400 rounded-full"
              style={{ width: `${Math.min(100, ((kpis.api_spend_pkr || 0) / 30000) * 100)}%` }}
            />
          </div>
        </div>

        <div className="p-5 rounded-2xl bg-slate-900/80 border border-slate-800 shadow-lg">
          <div className="flex items-center justify-between">
            <span className="text-xs font-medium text-slate-400">Compliance &amp; Outbox</span>
            <ShieldCheck className="w-4 h-4 text-emerald-400" />
          </div>
          <div className="mt-2 flex items-baseline gap-2">
            <span className="text-2xl font-bold text-white">{kpis.messages_delivered ?? 0}</span>
            <span className="text-xs text-emerald-400">Delivered (0 dupes)</span>
          </div>
          <p className="mt-1 text-[11px] text-orange-300">{kpis.needs_correction ?? 0} doc(s) need correction</p>
        </div>
      </div>

      {/* Shared Client CVs Inbox */}
      <div className="p-6 rounded-2xl bg-slate-900/80 border border-sky-500/30 space-y-4 shadow-lg">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h3 className="text-sm font-semibold text-white flex items-center gap-2">
              <FileText className="w-4 h-4 text-sky-400" />
              Shared Client CVs Inbox (From Client CV Portal)
            </h3>
            <p className="text-xs text-slate-400">
              Review CVs uploaded by clients, download files, and contact them directly via WhatsApp, Email, or Phone.
            </p>
          </div>
          <span className="text-xs font-mono px-2.5 py-1 rounded-full bg-amber-500/15 text-amber-300 border border-amber-500/30">
            {clientCvs.filter((c) => c.status === 'Submitted to Admin').length} awaiting contact
          </span>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
          {clientCvs.map((cv) => (
            <div key={cv.id} className="p-4 rounded-xl bg-slate-950/80 border border-slate-800 space-y-2.5">
              <div className="flex items-start justify-between gap-2">
                <div>
                  <div className="flex items-center gap-2">
                    <span className="text-sm font-semibold text-white">{cv.full_name}</span>
                    <span className="font-mono text-[11px] text-sky-300">{cv.reference_code}</span>
                  </div>
                  <p className="text-xs text-slate-400">
                    {cv.preferred_trade} • {cv.experience_years} yrs • {cv.city} • {cv.phone}
                  </p>
                </div>
                <StatusBadge label={cv.status} />
              </div>

              {cv.cv_summary && <p className="text-xs text-slate-300">{cv.cv_summary}</p>}

              <div className="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-800/80">
                <a
                  href={`/api/v1/client-cvs/${cv.id}/download`}
                  target="_blank"
                  rel="noreferrer"
                  className="inline-flex items-center gap-1.5 text-xs text-sky-300 hover:text-sky-200 font-mono"
                >
                  <Download className="w-3.5 h-3.5" />
                  {cv.file_name} ({cv.file_size_kb} KB)
                </a>
                <button
                  onClick={() => {
                    setContactTarget(cv);
                    setContactMsg(
                      `Assalam-o-Alaikum ${cv.full_name}, we reviewed your CV (${cv.reference_code}) for ${cv.preferred_trade}. Please confirm your availability for an interview.`
                    );
                  }}
                  className="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold flex items-center gap-1.5"
                >
                  <MessageSquare className="w-3.5 h-3.5" />
                  {cv.contacted_at ? 'Contact Again' : 'Contact Client'}
                </button>
              </div>

              {cv.contacted_at && (
                <p className="text-[11px] text-emerald-300 bg-emerald-500/10 border border-emerald-500/20 rounded-lg px-2.5 py-1.5">
                  Contacted via {cv.contact_channel}: &ldquo;{cv.contact_message}&rdquo;
                </p>
              )}
            </div>
          ))}
        </div>

        {contactTarget && (
          <form onSubmit={handleContactSubmit} className="p-4 rounded-xl bg-slate-950 border border-sky-500/50 space-y-3">
            <div className="flex items-center justify-between">
              <span className="text-xs font-semibold text-white">
                Contact {contactTarget.full_name} ({contactTarget.phone})
              </span>
              <button type="button" onClick={() => setContactTarget(null)} className="text-xs text-slate-400 hover:text-white">
                Cancel
              </button>
            </div>
            <div className="flex flex-wrap gap-2">
              {['WhatsApp', 'Email', 'Phone Call'].map((ch) => (
                <button
                  key={ch}
                  type="button"
                  onClick={() => setContactChannel(ch)}
                  className={`px-3 py-1.5 rounded-lg text-xs font-semibold border ${
                    contactChannel === ch
                      ? 'bg-sky-600 border-sky-500 text-white'
                      : 'bg-slate-900 border-slate-800 text-slate-400'
                  }`}
                >
                  {ch}
                </button>
              ))}
            </div>
            <textarea
              rows={2}
              required
              value={contactMsg}
              onChange={(e) => setContactMsg(e.target.value)}
              className="w-full bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-sky-500"
            />
            <button
              type="submit"
              className="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold inline-flex items-center gap-1.5"
            >
              <Send className="w-3.5 h-3.5" />
              Send &amp; Mark Contacted
            </button>
          </form>
        )}
      </div>

      {/* Funnel + Operating Cost Simulator */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div className="lg:col-span-5 p-6 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-4">
          <div className="flex items-center justify-between">
            <h3 className="text-sm font-semibold text-white flex items-center gap-2">
              <Activity className="w-4 h-4 text-sky-400" />
              Recruitment Pipeline Funnel
            </h3>
            <span className="text-[11px] text-slate-400">Live DB counts</span>
          </div>
          <div className="space-y-3">
            {(data?.funnel || []).map((f) => {
              const pct = Math.max(8, Math.min(100, (f.count / Math.max(1, kpis.total_candidates || 7)) * 100));
              return (
                <div key={f.stage} className="space-y-1">
                  <div className="flex justify-between text-xs">
                    <span className="text-slate-300">{f.stage}</span>
                    <span className="font-mono font-semibold text-white">{f.count}</span>
                  </div>
                  <div className="h-2 bg-slate-800 rounded-full overflow-hidden">
                    <div className="h-full bg-gradient-to-r from-blue-600 to-sky-400 rounded-full" style={{ width: `${pct}%` }} />
                  </div>
                </div>
              );
            })}
          </div>
        </div>

        <div className="lg:col-span-7 p-6 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-4">
          <div className="flex items-center justify-between flex-wrap gap-2">
            <h3 className="text-sm font-semibold text-white flex items-center gap-2">
              <Sliders className="w-4 h-4 text-cyan-400" />
              Monthly Operating Scenario &amp; API Cost Model (PKR)
            </h3>
            <span className="text-xs px-2.5 py-1 rounded-full bg-sky-500/15 text-sky-300 border border-sky-500/30 font-mono">
              USD 1 = PKR 280
            </span>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-1">
            <div>
              <label className="text-xs text-slate-400 block mb-1.5">Candidates / mo</label>
              <div className="flex gap-1.5">
                {[500, 1000, 3000].map((v) => (
                  <button
                    key={v}
                    onClick={() => setMonthlyCandidates(v)}
                    className={`flex-1 py-1.5 rounded-lg text-xs font-semibold border transition ${
                      monthlyCandidates === v
                        ? 'bg-sky-600 border-sky-500 text-white'
                        : 'bg-slate-950 border-slate-800 text-slate-400 hover:text-white'
                    }`}
                  >
                    {v.toLocaleString()}
                  </button>
                ))}
              </div>
            </div>

            <div>
              <label className="text-xs text-slate-400 block mb-1.5">
                NADRA Verified: <span className="text-white font-semibold">{nadraPct}%</span>
              </label>
              <input
                type="range"
                min="0"
                max="100"
                step="10"
                value={nadraPct}
                onChange={(e) => setNadraPct(Number(e.target.value))}
                className="w-full accent-sky-500"
              />
            </div>

            <div>
              <label className="text-xs text-slate-400 block mb-1.5">
                WhatsApp Utility Msgs: <span className="text-white font-semibold">{waMsgsPerCand}/cand</span>
              </label>
              <input
                type="range"
                min="1"
                max="5"
                value={waMsgsPerCand}
                onChange={(e) => setWaMsgsPerCand(Number(e.target.value))}
                className="w-full accent-cyan-400"
              />
            </div>
          </div>

          <div className="grid grid-cols-2 sm:grid-cols-5 gap-2.5 pt-2">
            {[
              { label: 'NADRA*', val: nadraCost },
              { label: 'WhatsApp', val: waCost },
              { label: 'AI Parse', val: aiCost },
              { label: 'SES Email', val: emailCost },
              { label: 'Other APIs', val: otherCost },
            ].map((item) => (
              <div key={item.label} className="p-3 rounded-xl bg-slate-950/80 border border-slate-800">
                <div className="text-[11px] text-slate-400">{item.label}</div>
                <div className="text-sm font-mono font-bold text-white mt-0.5">
                  {item.val.toLocaleString()}
                </div>
              </div>
            ))}
          </div>

          <div className="flex items-center justify-between pt-2 border-t border-slate-800 text-xs">
            <span className="text-slate-400">*NADRA PKR 35/check placeholder; provisional envelope PKR 20k–30k/mo.</span>
            <span className="text-base font-mono font-bold text-cyan-300">
              Total: PKR {totalScenarioPkr.toLocaleString()}/mo
            </span>
          </div>
        </div>
      </div>

      {/* Rule Builder + Provider Adapters */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div className="lg:col-span-7 p-6 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-4">
          <div className="flex items-center justify-between">
            <h3 className="text-sm font-semibold text-white">Workflow Rule Builder (Versioned &amp; Auditable)</h3>
            <span className="text-[11px] text-slate-400">Click to pause/activate</span>
          </div>
          <div className="space-y-2.5">
            {workflows.map((rule) => (
              <div
                key={rule.id}
                className="p-3.5 rounded-xl bg-slate-950/70 border border-slate-800 flex items-start justify-between gap-4"
              >
                <div className="space-y-1">
                  <div className="flex items-center gap-2">
                    <span className="text-sm font-semibold text-white">{rule.name}</span>
                    <span className="font-mono text-[10px] px-1.5 py-0.5 rounded bg-slate-800 text-slate-300">
                      {rule.version}
                    </span>
                  </div>
                  <p className="text-xs text-sky-300">When: {rule.trigger_event}</p>
                  <p className="text-xs text-slate-400">Action: {rule.action_summary}</p>
                </div>
                <button
                  onClick={() => handleToggleRule(rule.id)}
                  className={`shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border transition ${
                    rule.is_active
                      ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30 hover:bg-emerald-500/25'
                      : 'bg-slate-800 text-slate-400 border-slate-700 hover:text-white'
                  }`}
                >
                  {rule.is_active ? <PlayCircle className="w-3.5 h-3.5" /> : <PauseCircle className="w-3.5 h-3.5" />}
                  {rule.is_active ? 'Active' : 'Paused'}
                </button>
              </div>
            ))}
          </div>
        </div>

        <div className="lg:col-span-5 p-6 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-4">
          <h3 className="text-sm font-semibold text-white flex items-center gap-2">
            <Cpu className="w-4 h-4 text-sky-400" />
            Integration Adapters &amp; Release Gates
          </h3>
          <div className="space-y-2.5">
            {health?.adapters &&
              Object.entries(health.adapters).map(([key, info]) => (
                <div key={key} className="p-3 rounded-xl bg-slate-950/70 border border-slate-800 flex items-center justify-between">
                  <div>
                    <div className="text-xs font-semibold uppercase text-white">{key}</div>
                    <div className="text-[11px] text-slate-400">{info.mode}</div>
                  </div>
                  <span className="text-[11px] px-2.5 py-1 rounded-full bg-sky-500/10 text-sky-300 border border-sky-500/25">
                    {info.status}
                  </span>
                </div>
              ))}
          </div>

          <div className="p-3.5 rounded-xl bg-slate-950/90 border border-slate-800 text-xs text-slate-400 flex gap-2">
            <Lock className="w-4 h-4 text-sky-400 shrink-0 mt-0.5" />
            <span>
              Super Admin cannot forge official NADRA/BEOE verification or delete append-only audit logs.
            </span>
          </div>
        </div>
      </div>

      {/* Immutable Audit Log */}
      <div className="p-6 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-3">
        <h3 className="text-sm font-semibold text-white flex items-center gap-2">
          <CheckCircle2 className="w-4 h-4 text-emerald-400" />
          Immutable Audit Trail (Recent Events)
        </h3>
        <div className="overflow-x-auto">
          <table className="w-full text-left text-xs">
            <thead className="text-slate-400 border-b border-slate-800">
              <tr>
                <th className="py-2 pr-4">Actor</th>
                <th className="py-2 pr-4">Action</th>
                <th className="py-2 pr-4">Entity</th>
                <th className="py-2 pr-4">Transition</th>
                <th className="py-2">Reason</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-800/70">
              {audits.slice(0, 10).map((a) => (
                <tr key={a.id} className="hover:bg-slate-800/30">
                  <td className="py-2.5 pr-4 font-medium text-white">
                    {a.actor_name} <span className="text-slate-500">({a.actor_role})</span>
                  </td>
                  <td className="py-2.5 pr-4 font-mono text-sky-300">{a.action}</td>
                  <td className="py-2.5 pr-4 font-mono text-slate-300">{a.entity_id}</td>
                  <td className="py-2.5 pr-4">
                    {a.old_state ? <span className="text-slate-500">{a.old_state} → </span> : null}
                    <StatusBadge label={a.new_state || 'Logged'} />
                  </td>
                  <td className="py-2.5 text-slate-400">{a.reason}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
