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
        <div className="p-5 rounded-2xl bg-white border border-[#DCE2EC] shadow-lg">
          <div className="flex items-center justify-between">
            <span className="text-xs font-medium text-[#4C5B77]">Talent Pool</span>
            <Users className="w-4 h-4 text-[#1B3054]" />
          </div>
          <div className="mt-2 flex items-baseline gap-2">
            <span className="text-2xl font-bold text-[#1B3054]">{kpis.total_candidates ?? 0}</span>
            <span className="text-xs text-emerald-700">{kpis.verified_candidates ?? 0} NADRA Verified</span>
          </div>
          <p className="mt-1 text-[11px] text-[#4C5B77]">Target load: 50,000+ profiles</p>
        </div>

        <div className="p-5 rounded-2xl bg-white border border-[#DCE2EC] shadow-lg">
          <div className="flex items-center justify-between">
            <span className="text-xs font-medium text-[#4C5B77]">Authorized Demands</span>
            <Briefcase className="w-4 h-4 text-[#1B3054]" />
          </div>
          <div className="mt-2 flex items-baseline gap-2">
            <span className="text-2xl font-bold text-[#1B3054]">{kpis.active_demands ?? 0}</span>
            <span className="text-xs text-[#1B3054]">{kpis.open_vacancies ?? 0} open vacancies</span>
          </div>
          <p className="mt-1 text-[11px] text-[#4C5B77]">OEP Licence: 5355/RWP</p>
        </div>

        <div className="p-5 rounded-2xl bg-white border border-[#DCE2EC] shadow-lg">
          <div className="flex items-center justify-between">
            <span className="text-xs font-medium text-[#4C5B77]">Monthly API Spend</span>
            <DollarSign className="w-4 h-4 text-[#B4831D]" />
          </div>
          <div className="mt-2 flex items-baseline gap-2">
            <span className="text-2xl font-bold text-[#1B3054]">
              PKR {Number(kpis.api_spend_pkr ?? 0).toLocaleString()}
            </span>
            <span className="text-xs text-[#4C5B77]">/ 30,000 cap</span>
          </div>
          <div className="mt-2 h-1.5 w-full bg-[#E2E8F0] rounded-full overflow-hidden">
            <div
              className="h-full bg-[#E7BD5A] rounded-full"
              style={{ width: `${Math.min(100, ((kpis.api_spend_pkr || 0) / 30000) * 100)}%` }}
            />
          </div>
        </div>

        <div className="p-5 rounded-2xl bg-white border border-[#DCE2EC] shadow-lg">
          <div className="flex items-center justify-between">
            <span className="text-xs font-medium text-[#4C5B77]">Compliance &amp; Outbox</span>
            <ShieldCheck className="w-4 h-4 text-emerald-700" />
          </div>
          <div className="mt-2 flex items-baseline gap-2">
            <span className="text-2xl font-bold text-[#1B3054]">{kpis.messages_delivered ?? 0}</span>
            <span className="text-xs text-emerald-700">Delivered (0 dupes)</span>
          </div>
          <p className="mt-1 text-[11px] text-amber-700">{kpis.needs_correction ?? 0} doc(s) need correction</p>
        </div>
      </div>

      {/* Shared Client CVs Inbox */}
      <div className="p-6 rounded-2xl bg-white border border-[#DCE2EC] space-y-4 shadow-lg">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h3 className="text-sm font-semibold text-[#1B3054] flex items-center gap-2">
              <FileText className="w-4 h-4 text-[#1B3054]" />
              Shared Client CVs Inbox (From Client CV Portal)
            </h3>
            <p className="text-xs text-[#4C5B77]">
              Review CVs uploaded by clients, download files, and contact them directly via WhatsApp, Email, or Phone.
            </p>
          </div>
          <span className="text-xs font-mono px-2.5 py-1 rounded-full bg-amber-500/15 text-[#9A6E12] border border-amber-500/30">
            {clientCvs.filter((c) => c.status === 'Submitted to Admin').length} awaiting contact
          </span>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
          {clientCvs.map((cv) => (
            <div key={cv.id} className="p-4 rounded-xl bg-[#F7F9FC] border border-[#DCE2EC] space-y-2.5">
              <div className="flex items-start justify-between gap-2">
                <div>
                  <div className="flex items-center gap-2">
                    <span className="text-sm font-semibold text-[#1B3054]">{cv.full_name}</span>
                    <span className="font-mono text-[11px] text-[#1B3054]">{cv.reference_code}</span>
                  </div>
                  <p className="text-xs text-[#4C5B77]">
                    {cv.preferred_trade} • {cv.experience_years} yrs • {cv.city} • {cv.phone}
                  </p>
                </div>
                <StatusBadge label={cv.status} />
              </div>

              {cv.cv_summary && <p className="text-xs text-[#4C5B77]">{cv.cv_summary}</p>}

              <div className="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-[#DCE2EC]">
                <button
                  type="button"
                  onClick={async () => {
                    try {
                      await api.downloadClientCv(cv.id, cv.file_name);
                    } catch (err) {
                      onToast(err.message, 'error');
                    }
                  }}
                  className="inline-flex items-center gap-1.5 text-xs text-[#1B3054] hover:text-[#1B3054] font-mono"
                >
                  <Download className="w-3.5 h-3.5" />
                  {cv.file_name} ({cv.file_size_kb} KB)
                </button>
                <button
                  onClick={() => {
                    setContactTarget(cv);
                    setContactMsg(
                      `Assalam-o-Alaikum ${cv.full_name}, we reviewed your CV (${cv.reference_code}) for ${cv.preferred_trade}. Please confirm your availability for an interview.`
                    );
                  }}
                  className="px-3 py-1.5 rounded-lg bg-[#1B3054] hover:bg-[#13233E] text-white text-xs font-semibold flex items-center gap-1.5"
                >
                  <MessageSquare className="w-3.5 h-3.5" />
                  {cv.contacted_at ? 'Contact Again' : 'Contact Client'}
                </button>
              </div>

              {cv.contacted_at && (
                <p className="text-[11px] text-emerald-700 bg-emerald-500/10 border border-emerald-500/20 rounded-lg px-2.5 py-1.5">
                  Contacted via {cv.contact_channel}: &ldquo;{cv.contact_message}&rdquo;
                </p>
              )}
            </div>
          ))}
        </div>

        {contactTarget && (
          <form onSubmit={handleContactSubmit} className="p-4 rounded-xl bg-white border border-sky-500/50 space-y-3">
            <div className="flex items-center justify-between">
              <span className="text-xs font-semibold text-[#1B3054]">
                Contact {contactTarget.full_name} ({contactTarget.phone})
              </span>
              <button type="button" onClick={() => setContactTarget(null)} className="text-xs text-[#4C5B77] hover:text-[#1B3054]">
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
                      ? 'bg-[#1B3054] border-[#1B3054] text-white'
                      : 'bg-white border-[#DCE2EC] text-[#4C5B77] hover:text-[#1B3054]'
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
              className="w-full bg-white border border-[#DCE2EC] rounded-xl px-3 py-2 text-xs text-[#1B3054] focus:outline-none focus:border-[#1B3054]"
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
        <div className="lg:col-span-5 p-6 rounded-2xl bg-white border border-[#DCE2EC] space-y-4">
          <div className="flex items-center justify-between">
            <h3 className="text-sm font-semibold text-[#1B3054] flex items-center gap-2">
              <Activity className="w-4 h-4 text-[#1B3054]" />
              Recruitment Pipeline Funnel
            </h3>
            <span className="text-[11px] text-[#4C5B77]">Live DB counts</span>
          </div>
          <div className="space-y-3">
            {(data?.funnel || []).map((f) => {
              const pct = Math.max(8, Math.min(100, (f.count / Math.max(1, kpis.total_candidates || 7)) * 100));
              return (
                <div key={f.stage} className="space-y-1">
                  <div className="flex justify-between text-xs">
                    <span className="text-[#4C5B77]">{f.stage}</span>
                    <span className="font-mono font-semibold text-[#1B3054]">{f.count}</span>
                  </div>
                  <div className="h-2 bg-[#E2E8F0] rounded-full overflow-hidden">
                    <div className="h-full bg-gradient-to-r from-[#1B3054] to-[#E7BD5A] rounded-full" style={{ width: `${pct}%` }} />
                  </div>
                </div>
              );
            })}
          </div>
        </div>

        <div className="lg:col-span-7 p-6 rounded-2xl bg-white border border-[#DCE2EC] space-y-4">
          <div className="flex items-center justify-between flex-wrap gap-2">
            <h3 className="text-sm font-semibold text-[#1B3054] flex items-center gap-2">
              <Sliders className="w-4 h-4 text-[#1B3054]" />
              Monthly Operating Scenario &amp; API Cost Model (PKR)
            </h3>
            <span className="text-xs px-2.5 py-1 rounded-full bg-[#E7BD5A]/20 text-[#1B3054] border border-[#DCE2EC] font-mono">
              USD 1 = PKR 280
            </span>
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-1">
            <div>
              <label className="text-xs text-[#4C5B77] block mb-1.5">Candidates / mo</label>
              <div className="flex gap-1.5">
                {[500, 1000, 3000].map((v) => (
                  <button
                    key={v}
                    onClick={() => setMonthlyCandidates(v)}
                    className={`flex-1 py-1.5 rounded-lg text-xs font-semibold border transition ${
                      monthlyCandidates === v
                        ? 'bg-[#1B3054] border-[#1B3054] text-white'
                        : 'bg-white border-[#DCE2EC] text-[#4C5B77] hover:text-[#1B3054]'
                    }`}
                  >
                    {v.toLocaleString()}
                  </button>
                ))}
              </div>
            </div>

            <div>
              <label className="text-xs text-[#4C5B77] block mb-1.5">
                NADRA Verified: <span className="text-[#1B3054] font-semibold">{nadraPct}%</span>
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
              <label className="text-xs text-[#4C5B77] block mb-1.5">
                WhatsApp Utility Msgs: <span className="text-[#1B3054] font-semibold">{waMsgsPerCand}/cand</span>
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
              <div key={item.label} className="p-3 rounded-xl bg-[#F7F9FC] border border-[#DCE2EC]">
                <div className="text-[11px] text-[#4C5B77]">{item.label}</div>
                <div className="text-sm font-mono font-bold text-[#1B3054] mt-0.5">
                  {item.val.toLocaleString()}
                </div>
              </div>
            ))}
          </div>

          <div className="flex items-center justify-between pt-2 border-t border-[#DCE2EC] text-xs">
            <span className="text-[#4C5B77]">*NADRA PKR 35/check placeholder; provisional envelope PKR 20k–30k/mo.</span>
            <span className="text-base font-mono font-bold text-[#1B3054]">
              Total: PKR {totalScenarioPkr.toLocaleString()}/mo
            </span>
          </div>
        </div>
      </div>

      {/* Rule Builder + Provider Adapters */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div className="lg:col-span-7 p-6 rounded-2xl bg-white border border-[#DCE2EC] space-y-4">
          <div className="flex items-center justify-between">
            <h3 className="text-sm font-semibold text-[#1B3054]">Workflow Rule Builder (Versioned &amp; Auditable)</h3>
            <span className="text-[11px] text-[#4C5B77]">Click to pause/activate</span>
          </div>
          <div className="space-y-2.5">
            {workflows.map((rule) => (
              <div
                key={rule.id}
                className="p-3.5 rounded-xl bg-[#F7F9FC] border border-[#DCE2EC] flex items-start justify-between gap-4"
              >
                <div className="space-y-1">
                  <div className="flex items-center gap-2">
                    <span className="text-sm font-semibold text-[#1B3054]">{rule.name}</span>
                    <span className="font-mono text-[10px] px-1.5 py-0.5 rounded bg-[#E2E8F0] text-[#4C5B77]">
                      {rule.version}
                    </span>
                  </div>
                  <p className="text-xs text-[#1B3054]">When: {rule.trigger_event}</p>
                  <p className="text-xs text-[#4C5B77]">Action: {rule.action_summary}</p>
                </div>
                <button
                  onClick={() => handleToggleRule(rule.id)}
                  className={`shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border transition ${
                    rule.is_active
                      ? 'bg-emerald-500/15 text-emerald-700 border-emerald-500/30 hover:bg-emerald-500/25'
                      : 'bg-[#E2E8F0] text-[#4C5B77] border-[#DCE2EC] hover:text-[#1B3054]'
                  }`}
                >
                  {rule.is_active ? <PlayCircle className="w-3.5 h-3.5" /> : <PauseCircle className="w-3.5 h-3.5" />}
                  {rule.is_active ? 'Active' : 'Paused'}
                </button>
              </div>
            ))}
          </div>
        </div>

        <div className="lg:col-span-5 p-6 rounded-2xl bg-white border border-[#DCE2EC] space-y-4">
          <h3 className="text-sm font-semibold text-[#1B3054] flex items-center gap-2">
            <Cpu className="w-4 h-4 text-[#1B3054]" />
            Integration Adapters &amp; Release Gates
          </h3>
          <div className="space-y-2.5">
            {health?.adapters &&
              Object.entries(health.adapters).map(([key, info]) => (
                <div key={key} className="p-3 rounded-xl bg-[#F7F9FC] border border-[#DCE2EC] flex items-center justify-between">
                  <div>
                    <div className="text-xs font-semibold uppercase text-[#1B3054]">{key}</div>
                    <div className="text-[11px] text-[#4C5B77]">{info.mode}</div>
                  </div>
                  <span className="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-[#E7BD5A]/20 text-[#1B3054] border border-[#E7BD5A]/60">
                    {info.status}
                  </span>
                </div>
              ))}
          </div>

          <div className="p-3.5 rounded-xl bg-[#F7F9FC] border border-[#DCE2EC] text-xs text-[#4C5B77] flex gap-2">
            <Lock className="w-4 h-4 text-[#1B3054] shrink-0 mt-0.5" />
            <span>
              Super Admin cannot forge official NADRA/BEOE verification or delete append-only audit logs.
            </span>
          </div>
        </div>
      </div>

      {/* Immutable Audit Log */}
      <div className="p-6 rounded-2xl bg-white border border-[#DCE2EC] space-y-3">
        <h3 className="text-sm font-semibold text-[#1B3054] flex items-center gap-2">
          <CheckCircle2 className="w-4 h-4 text-emerald-700" />
          Immutable Audit Trail (Recent Events)
        </h3>
        <div className="overflow-x-auto">
          <table className="w-full text-left text-xs">
            <thead className="text-[#4C5B77] border-b border-[#DCE2EC]">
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
                <tr key={a.id} className="hover:bg-[#E2E8F0]/30">
                  <td className="py-2.5 pr-4 font-medium text-[#1B3054]">
                    {a.actor_name} <span className="text-[#4C5B77]">({a.actor_role})</span>
                  </td>
                  <td className="py-2.5 pr-4 font-mono text-[#1B3054]">{a.action}</td>
                  <td className="py-2.5 pr-4 font-mono text-[#4C5B77]">{a.entity_id}</td>
                  <td className="py-2.5 pr-4">
                    {a.old_state ? <span className="text-[#4C5B77]">{a.old_state} → </span> : null}
                    <StatusBadge label={a.new_state || 'Logged'} />
                  </td>
                  <td className="py-2.5 text-[#4C5B77]">{a.reason}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
    </div>
  );
}
