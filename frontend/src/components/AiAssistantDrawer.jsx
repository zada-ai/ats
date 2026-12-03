import React, { useState } from 'react';
import { Bot, Send, Sparkles, ShieldAlert, CheckCircle2, X } from 'lucide-react';
import { api } from '../api/client';

export function AiAssistantDrawer({ open, onClose, role, onToast }) {
  const [prompt, setPrompt] = useState(
    role === 'Candidate'
      ? 'Meri application ka status kya hai?'
      : 'Find TIG welders for this demand and prepare a delegation on Monday'
  );
  const [loading, setLoading] = useState(false);
  const [result, setResult] = useState(null);

  if (!open) return null;

  async function handleAsk(e) {
    e.preventDefault();
    if (!prompt.trim()) return;
    setLoading(true);
    try {
      const res = await api.aiAssistant(prompt, role);
      setResult(res);
    } catch (err) {
      onToast(err.message, 'error');
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="fixed inset-0 z-50 flex justify-end bg-slate-950/70 backdrop-blur-sm">
      <div className="w-full max-w-md bg-slate-900 border-l border-slate-800 h-full flex flex-col shadow-2xl">
        <div className="px-5 py-4 border-b border-slate-800 flex items-center justify-between bg-gradient-to-r from-slate-900 to-sky-950/60">
          <div className="flex items-center gap-2.5">
            <div className="p-2 rounded-xl bg-sky-500/20 text-sky-400">
              <Bot className="w-5 h-5" />
            </div>
            <div>
              <h3 className="text-sm font-semibold text-white">Recruitment AI Assistant</h3>
              <p className="text-xs text-slate-400">EN / Roman Urdu • Role-scoped ({role})</p>
            </div>
          </div>
          <button onClick={onClose} className="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800">
            <X className="w-4 h-4" />
          </button>
        </div>

        <div className="flex-1 overflow-y-auto p-5 space-y-4">
          <div className="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/25 text-xs text-amber-200 flex gap-2.5">
            <ShieldAlert className="w-4 h-4 shrink-0 text-amber-400 mt-0.5" />
            <span>
              Safety Guard: AI proposes lists &amp; estimates cost only. Never executes bulk sends, hiring decisions, or exports without human approval.
            </span>
          </div>

          <div className="space-y-2">
            <p className="text-xs font-medium text-slate-400 uppercase tracking-wider">Quick Prompts</p>
            <div className="flex flex-wrap gap-2">
              {[
                'Find TIG welders for this demand and prepare a delegation on Monday',
                'Meri application ka status kya hai?',
              ].map((q) => (
                <button
                  key={q}
                  type="button"
                  onClick={() => setPrompt(q)}
                  className="text-left text-xs px-3 py-1.5 rounded-lg bg-slate-800/80 hover:bg-slate-800 text-sky-300 border border-slate-700/70 transition"
                >
                  {q}
                </button>
              ))}
            </div>
          </div>

          {result && (
            <div className="p-4 rounded-xl bg-slate-800/70 border border-slate-700 space-y-3">
              <div className="flex items-center gap-2 text-sky-400 text-xs font-semibold">
                <Sparkles className="w-4 h-4" />
                Assistant Proposal
              </div>
              <p className="text-sm text-slate-200 leading-relaxed">{result.reply}</p>

              {result.fairness_note && (
                <p className="text-[11px] text-emerald-300/90 bg-emerald-500/10 border border-emerald-500/20 rounded-lg px-2.5 py-1.5">
                  {result.fairness_note}
                </p>
              )}

              {result.proposed_candidates?.length > 0 && (
                <div className="space-y-1.5 pt-1">
                  <p className="text-xs font-medium text-slate-400">Proposed Roster ({result.proposed_candidates.length})</p>
                  {result.proposed_candidates.map((c) => (
                    <div key={c.id} className="flex items-center justify-between text-xs bg-slate-900/80 px-3 py-2 rounded-lg border border-slate-800">
                      <div>
                        <span className="font-medium text-white">{c.name}</span>
                        <span className="ml-2 font-mono text-[11px] text-slate-400">{c.code}</span>
                      </div>
                      <span className="text-sky-300">{c.experience}</span>
                    </div>
                  ))}
                </div>
              )}

              {result.requires_approval && (
                <button
                  onClick={() => {
                    onToast(`Draft delegation & WhatsApp batch (PKR ${result.estimated_cost_pkr}) queued for Recruiter Approval.`, 'success');
                    onClose();
                  }}
                  className="w-full mt-2 py-2 px-3 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold flex items-center justify-center gap-2 transition"
                >
                  <CheckCircle2 className="w-4 h-4" />
                  Approve Proposal &amp; Send to Delegation Queue
                </button>
              )}
            </div>
          )}
        </div>

        <form onSubmit={handleAsk} className="p-4 border-t border-slate-800 bg-slate-900/90 flex gap-2">
          <input
            value={prompt}
            onChange={(e) => setPrompt(e.target.value)}
            placeholder="Ask in English or Roman Urdu..."
            className="flex-1 bg-slate-950 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-sky-500"
          />
          <button
            type="submit"
            disabled={loading}
            className="px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-500 disabled:opacity-50 text-white text-sm font-medium flex items-center gap-1.5 transition"
          >
            <Send className="w-4 h-4" />
          </button>
        </form>
      </div>
    </div>
  );
}
