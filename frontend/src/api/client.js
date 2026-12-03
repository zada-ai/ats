const BASE = '/api/v1';
const TOKEN_KEY = 'fr_ats_token';

export function getStoredToken() {
  return localStorage.getItem(TOKEN_KEY);
}

export function setStoredToken(token) {
  if (token) localStorage.setItem(TOKEN_KEY, token);
  else localStorage.removeItem(TOKEN_KEY);
}

async function request(path, options = {}) {
  const token = getStoredToken();
  const res = await fetch(`${BASE}${path}`, {
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
      ...(options.headers || {}),
    },
    ...options,
  });

  const data = await res.json().catch(() => ({}));
  if (!res.ok) {
    throw new Error(data.message || `Request failed (${res.status})`);
  }
  return data;
}

export const api = {
  login: (email, password) =>
    request('/auth/login', { method: 'POST', body: JSON.stringify({ email, password }) }),
  me: () => request('/auth/me'),
  logout: () => request('/auth/logout', { method: 'POST' }),
  health: () => request('/health'),
  dashboard: () => request('/dashboard'),
  candidates: (q = '') => request(`/candidates${q ? `?q=${encodeURIComponent(q)}` : ''}`),
  candidateDetail: (id) => request(`/candidates/${id}`),
  createCandidate: (body) => request('/candidates', { method: 'POST', body: JSON.stringify(body) }),
  uploadDocument: (candidateId, body) =>
    request(`/candidates/${candidateId}/documents`, { method: 'POST', body: JSON.stringify(body) }),
  reviewDocument: (docId, body) =>
    request(`/documents/${docId}/review`, { method: 'PATCH', body: JSON.stringify(body) }),
  nadraCheck: (candidateId, simulate = 'success') =>
    request(`/candidates/${candidateId}/nadra-check`, {
      method: 'POST',
      body: JSON.stringify({ simulate }),
    }),
  demands: () => request('/demands'),
  createDemand: (body) => request('/demands', { method: 'POST', body: JSON.stringify(body) }),
  demandMatches: (demandId) => request(`/demands/${demandId}/matches`),
  updateDemand: (id, body) => request(`/demands/${id}`, { method: 'PATCH', body: JSON.stringify(body) }),
  shortlistCandidate: (demandId, body) =>
    request(`/demands/${demandId}/shortlist`, { method: 'POST', body: JSON.stringify(body) }),
  decideApplication: (appId, body) =>
    request(`/applications/${appId}/decide`, { method: 'POST', body: JSON.stringify(body) }),
  delegations: () => request('/delegations'),
  createDelegation: (body) => request('/delegations', { method: 'POST', body: JSON.stringify(body) }),
  inviteToDelegation: (delegationId, body) =>
    request(`/delegations/${delegationId}/invite`, { method: 'POST', body: JSON.stringify(body) }),
  rsvpInvitation: (token, rsvp_status) =>
    request(`/invitations/${token}/rsvp`, { method: 'POST', body: JSON.stringify({ rsvp_status }) }),
  checkinInvitation: (token) =>
    request(`/invitations/${token}/checkin`, { method: 'POST' }),
  assessInvitation: (invId, body) =>
    request(`/invitations/${invId}/assess`, { method: 'POST', body: JSON.stringify(body) }),
  processing: () => request('/processing'),
  updateProcessing: (id, body) =>
    request(`/processing/${id}`, { method: 'PATCH', body: JSON.stringify(body) }),
  finance: () => request('/finance'),
  createFinance: (body) =>
    request('/finance/transactions', { method: 'POST', body: JSON.stringify(body) }),
  reverseFinance: (id) =>
    request(`/finance/transactions/${id}/reverse`, { method: 'POST' }),
  workflows: () => request('/workflows'),
  toggleWorkflow: (id) => request(`/workflows/${id}/toggle`, { method: 'POST' }),
  outbox: () => request('/outbox'),
  auditLogs: () => request('/audit-logs'),
  aiAssistant: (prompt, role = 'Recruiter') =>
    request('/ai-assistant', { method: 'POST', body: JSON.stringify({ prompt, role }) }),
  clientCvs: () => request('/client-cvs'),
  uploadClientCv: async (formData) => {
    const res = await fetch(`${BASE}/client-cvs`, {
      method: 'POST',
      headers: { Accept: 'application/json' },
      body: formData,
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.message || `Upload failed (${res.status})`);
    return data;
  },
  contactClientCv: (id, body) =>
    request(`/client-cvs/${id}/contact`, { method: 'POST', body: JSON.stringify(body) }),
};
