import React, { useEffect, useState } from 'react';
import { Building2, Shield, Award, CheckCircle2, PlusCircle, XCircle, Clock } from 'lucide-react';
import { api } from '../api/client';
import { StatusBadge } from '../components/Badges';

export function EmployerPortal({ onRefresh, onToast }) {
  const [delegations, setDelegations] = useState([]);
  const [demands, setDemands] = useState([]);
  const [showForm, setShowForm] = useState(false);
  const [scores, setScores] = useState({});
  const [notes, setNotes] = useState({});

  const [reqForm, setReqForm] = useState({
    title: '',
    standardized_trade: 'TIG Welder',
    country: 'Saudi Arabia',
    city: 'Jubail',
    quantity: 25,
    salary: '3,000 - 3,500',
    currency: 'SAR',
    min_experience_years: 3,
    skills_text: 'TIG, 6G, Carbon Steel',
  });

  async function load() {
    const [del, dem] = await Promise.all([api.delegations(), api.demands()]);
    setDelegations(del);
    setDemands(dem.filter((d) => ['Active', 'Pending Verification', 'Draft'].includes(d.local_status)));
  }

  useEffect(() => {
    load();
  }, []);

  async function handleSubmitDemand(e) {
    e.preventDefault();
    try {
      const created = await api.createDemand({
        employer_id: 1,
        title: reqForm.title,
        standardized_trade: reqForm.standardized_trade,
        country: reqForm.country,
        city: reqForm.city,
        quantity: Number(reqForm.quantity),
        salary: reqForm.salary,
        currency: reqForm.currency,
        min_experience_years: Number(reqForm.min_experience_years),
        required_skills: reqForm.skills_text.split(',').map((s) => s.trim()).filter(Boolean),
      });
      onToast(`Manpower requirement submitted (${created.beoe_permission_no}) for OEP verification.`, 'success');
      setShowForm(false);
      setReqForm({ ...reqForm, title: '' });
      await load();
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  async function handleAssess(inv, outcome) {
    const score = Number(scores[inv.id] ?? inv.trade_test_score ?? 85);
    const note = notes[inv.id] ?? inv.trade_test_notes ?? `Employer panel marked ${outcome}.`;
    try {
      await api.assessInvitation(inv.id, {
        trade_test_score: score,
        trade_test_notes: note,
        assessment_outcome: outcome,
      });
      onToast(`${inv.candidate?.full_name} marked "${outcome}" (Score: ${score}/100).`, 'success');
      await load();
      onRefresh();
    } catch (err) {
      onToast(err.message, 'error');
    }
  }

  return (
    <div className="space-y-6">
      <div className="p-4 rounded-2xl bg-sky-500/10 border border-sky-500/25 flex flex-wrap items-center justify-between gap-3 text-xs text-sky-200">
        <div className="flex items-center gap-3">
          <Shield className="w-5 h-5 text-sky-400 shrink-0" />
          <span>
            <strong>Employer Client Portal (AT-07):</strong> Submit manpower requirements, review assigned shortlisted candidates, score trade tests, and confirm selections. Full talent pool &amp; CNIC scans are hidden.
          </span>
        </div>
        <button
          onClick={() => setShowForm((s) => !s)}
          className="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold flex items-center gap-1.5 shrink-0"
        >
          <PlusCircle className="w-4 h-4" />
          {showForm ? 'Close Form' : 'Request Manpower'}
        </button>
      </div>

      {/* Submit Manpower Requirement Form */}
      {showForm && (
        <form onSubmit={handleSubmitDemand} className="p-6 rounded-2xl bg-slate-900/90 border border-sky-500/40 space-y-4">
          <h3 className="text-sm font-bold text-white">Submit New Manpower Requirement (For OEP Approval)</h3>
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div className="sm:col-span-2">
              <label className="text-xs text-slate-400 block mb-1">Job Title *</label>
              <input
                required
                value={reqForm.title}
                onChange={(e) => setReqForm({ ...reqForm, title: e.target.value })}
                placeholder="e.g. 6G Alloy Pipe Welder — Jubail Plant"
                className="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-sm text-white"
              />
            </div>
            <div>
              <label className="text-xs text-slate-400 block mb-1">Trade *</label>
              <input
                required
                value={reqForm.standardized_trade}
                onChange={(e) => setReqForm({ ...reqForm, standardized_trade: e.target.value })}
                className="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-sm text-white"
              />
            </div>
            <div>
              <label className="text-xs text-slate-400 block mb-1">Vacancies *</label>
              <input
                type="number"
                min="1"
                required
                value={reqForm.quantity}
                onChange={(e) => setReqForm({ ...reqForm, quantity: e.target.value })}
                className="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-sm text-white"
              />
            </div>
            <div>
              <label className="text-xs text-slate-400 block mb-1">Salary Range *</label>
              <input
                required
                value={reqForm.salary}
                onChange={(e) => setReqForm({ ...reqForm, salary: e.target.value })}
                className="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-sm text-white"
              />
            </div>
            <div>
              <label className="text-xs text-slate-400 block mb-1">Required Skills (comma-separated)</label>
              <input
                required
                value={reqForm.skills_text}
                onChange={(e) => setReqForm({ ...reqForm, skills_text: e.target.value })}
                className="w-full bg-slate-950 border border-slate-800 rounded-xl px-3.5 py-2 text-sm text-white"
              />
            </div>
          </div>
          <button
            type="submit"
            className="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold"
          >
            Submit Requirement to Foreign Recruit
          </button>
        </form>
      )}

      {/* Demands List */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
        {demands.map((d) => (
          <div key={d.id} className="p-5 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-2">
            <div className="flex items-center justify-between">
              <span className="text-xs font-mono text-sky-300">{d.beoe_permission_no}</span>
              <StatusBadge label={d.local_status} />
            </div>
            <h3 className="text-base font-bold text-white flex items-center gap-2">
              <Building2 className="w-4 h-4 text-cyan-400" />
              {d.title}
            </h3>
            <p className="text-xs text-slate-400">
              {d.employer?.name} • {d.city}, {d.country} • {d.salary} {d.currency}
            </p>
            <div className="text-xs text-emerald-300 font-medium">
              {d.remaining_vacancies} of {d.quantity} vacancies remaining
            </div>
          </div>
        ))}
      </div>

      {/* Assigned Interview Roster & Scorecard */}
      <div className="p-6 rounded-2xl bg-slate-900/80 border border-slate-800 space-y-4">
        <h3 className="text-sm font-semibold text-white flex items-center gap-2">
          <Award className="w-4 h-4 text-cyan-400" />
          Assigned Interview Roster &amp; Trade Test Evaluation
        </h3>

        <div className="space-y-4">
          {delegations.flatMap((del) =>
            (del.invitations || []).map((inv) => (
              <div key={inv.id} className="p-4 rounded-xl bg-slate-950/75 border border-slate-800 space-y-3">
                <div className="flex flex-wrap items-start justify-between gap-3">
                  <div>
                    <div className="flex items-center gap-2">
                      <span className="text-sm font-semibold text-white">{inv.candidate?.full_name}</span>
                      <span className="font-mono text-xs text-slate-400">{inv.candidate?.candidate_code}</span>
                      <StatusBadge label={inv.assessment_outcome} />
                    </div>
                    <p className="text-xs text-slate-400 mt-1">
                      Trade: {inv.candidate?.preferred_trade} • {inv.candidate?.experience_years} yrs • Slot: {inv.slot_time}
                    </p>
                    {inv.candidate?.cv_summary && (
                      <p className="text-xs text-slate-300 mt-1.5">{inv.candidate.cv_summary}</p>
                    )}
                  </div>
                  <div className="text-right">
                    <span className="text-[11px] text-slate-400 block">Recorded Score</span>
                    <span className="text-base font-mono font-bold text-white">
                      {inv.trade_test_score ? `${inv.trade_test_score}/100` : 'Pending'}
                    </span>
                  </div>
                </div>

                {/* Employer Feedback & Decision Controls */}
                <div className="grid grid-cols-1 sm:grid-cols-12 gap-3 pt-2 border-t border-slate-800/80 items-center">
                  <div className="sm:col-span-2">
                    <label className="text-[10px] text-slate-400 block mb-1">Score (0-100)</label>
                    <input
                      type="number"
                      min="0"
                      max="100"
                      value={scores[inv.id] ?? inv.trade_test_score ?? 85}
                      onChange={(e) => setScores({ ...scores, [inv.id]: e.target.value })}
                      className="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs font-mono text-white"
                    />
                  </div>
                  <div className="sm:col-span-5">
                    <label className="text-[10px] text-slate-400 block mb-1">Panel Feedback Note</label>
                    <input
                      value={notes[inv.id] ?? inv.trade_test_notes ?? ''}
                      onChange={(e) => setNotes({ ...notes, [inv.id]: e.target.value })}
                      placeholder="e.g. Clean 6G root & hot pass..."
                      className="w-full bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-xs text-white"
                    />
                  </div>
                  <div className="sm:col-span-5 flex flex-wrap gap-2 sm:justify-end pt-3 sm:pt-0">
                    <button
                      onClick={() => handleAssess(inv, 'Selected')}
                      className="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold flex items-center gap-1"
                    >
                      <CheckCircle2 className="w-3.5 h-3.5" /> Select
                    </button>
                    <button
                      onClick={() => handleAssess(inv, 'Reserve')}
                      className="px-3 py-1.5 rounded-lg bg-amber-600/25 hover:bg-amber-600/40 text-amber-200 border border-amber-500/30 text-xs font-semibold flex items-center gap-1"
                    >
                      <Clock className="w-3.5 h-3.5" /> Reserve
                    </button>
                    <button
                      onClick={() => handleAssess(inv, 'Declined')}
                      className="px-3 py-1.5 rounded-lg bg-rose-600/20 hover:bg-rose-600/35 text-rose-200 border border-rose-500/30 text-xs font-semibold flex items-center gap-1"
                    >
                      <XCircle className="w-3.5 h-3.5" /> Decline
                    </button>
                  </div>
                </div>
              </div>
            ))
          )}
        </div>
      </div>
    </div>
  );
}
