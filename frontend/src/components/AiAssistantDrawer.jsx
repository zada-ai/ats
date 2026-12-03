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
    <div className="fixed inset-0 z-50 flex justify-end bg-[#1B3054]/50 backdrop-blur-sm">
      <div className="w-full max-w-md bg-white border-l border-[#DCE2EC] h-full flex flex-col shadow-2xl">
        <div className="px-5 py-4 border-b border-[#DCE2EC] flex items-center justify-between bg-[#1B3054] text-white">
          <div className="flex items-center gap-2.5">
            <div className="p-2 rounded-xl bg-[#E7BD5A]/20 text-[#E7BD5A]">
              <Bot className="w-5 h-5" />
            </div>
            <div>
              <h3 className="text-sm font-bold text-white">Recruitment AI Assistant</h3>
              <p className="text-xs text-slate-300">EN / Roman Urdu • Role-scoped ({role})</p>
            </div>
          </div>
          <button onClick={onClose} className="p-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-white/10 transition">
            <X className="w-4 h-4" />
          </button>
        </div>

        <div className="flex-1 overflow-y-auto p-5 space-y-4 bg-[#F7F9FC]">
          <div className="p-3.5 rounded-xl bg-[#E7BD5A]/15 border border-[#E7BD5A]/50 text-xs text-[#1B3054] flex gap-2.5">
            <ShieldAlert className="w-4 h-4 shrink-0 text-[#1B3054] mt-0.5" />
            <span>
              Safety Guard: AI proposes lists &amp; estimates cost only. Never executes bulk sends, hiring decisions, or exports without human approval.
            </span>
          </div>

          <div className="space-y-2">
            <p className="text-xs font-semibold text-[#4C5B77] uppercase tracking-wider">Quick Prompts</p>
            <div className="flex flex-wrap gap-2">
              {[
                'Find TIG welders for this demand and prepare a delegation on Monday',
                'Meri application ka status kya hai?',
              ].map((q) => (
                <button
                  key={q}
                  type="button"
                  onClick={() => setPrompt(q)}
                  className="text-left text-xs px-3 py-1.5 rounded-lg bg-white hover:bg-[#1B3054]/5 text-[#1B3054] border border-[#DCE2EC] font-medium transition"
                >
                  {q}
                </button>
              ))}
            </div>
          </div>

          {result && (
            <div className="p-4 rounded-xl bg-white border border-[#DCE2EC] shadow-sm space-y-3">
              <div className="flex items-center gap-2 text-[#1B3054] text-xs font-bold">
                <Sparkles className="w-4 h-4 text-[#E7BD5A]" />
                Assistant Proposal
              </div>
              <p className="text-sm text-[#1B3054] leading-relaxed">{result.reply}</p>

              {result.fairness_note && (
                <p className="text-[11px] text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-2.5 py-1.5">
                  {result.fairness_note}
                </p>
              )}

              {result.proposed_candidates?.length > 0 && (
                <div className="space-y-1.5 pt-1">
                  <p className="text-xs font-semibold text-[#4C5B77]">Proposed Roster ({result.proposed_candidates.length})</p>
                  {result.proposed_candidates.map((c) => (
                    <div key={c.id} className="flex items-center justify-between text-xs bg-[#F7F9FC] px-3 py-2 rounded-lg border border-[#DCE2EC]">
                      <div>
                        <span className="font-semibold text-[#1B3054]">{c.name}</span>
                        <span className="ml-2 text-[11px] text-[#4C5B77]">{c.code}</span>
                      </div>
                      <span className="font-medium text-[#1B3054]">{c.experience}</span>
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
                  className="w-full mt-2 py-2.5 px-3 btn-primary text-xs flex items-center justify-center gap-2"
                >
                  <CheckCircle2 className="w-4 h-4 text-[#E7BD5A]" />
                  Approve Proposal &amp; Send to Delegation Queue
                </button>
              )}
            </div>
          )}
        </div>

        <form onSubmit={handleAsk} className="p-4 border-t border-[#DCE2EC] bg-white flex gap-2">
          <input
            value={prompt}
            onChange={(e) => setPrompt(e.target.value)}
            placeholder="Ask in English or Roman Urdu..."
            className="flex-1 brand-input px-3.5 py-2.5 text-sm"
          />
          <button
            type="submit"
            disabled={loading}
            className="px-4 py-2.5 btn-primary disabled:opacity-50 text-sm flex items-center gap-1.5"
          >
            <Send className="w-4 h-4" />
          </button>
        </form>
      </div>
    </div>
  );
}
