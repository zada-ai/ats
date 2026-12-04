const BASE = '/api/v1';
const LEGACY_TOKEN_KEY = 'fr_ats_token';

// Clear any legacy localStorage token from pre-cookie builds
try {
  localStorage.removeItem(LEGACY_TOKEN_KEY);
} catch {
  // ignore storage errors
}

function getXsrfToken() {
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
  return match ? decodeURIComponent(match[1]) : null;
}

async function ensureCsrfCookie() {
  await fetch('/sanctum/csrf-cookie', {
    credentials: 'include',
    headers: { Accept: 'application/json' },
  });
}

export function getStoredToken() {
  return null;
}

export function setStoredToken() {
  try {
    localStorage.removeItem(LEGACY_TOKEN_KEY);
  } catch {
    // ignore
  }
}

async function request(path, options = {}) {
  const method = (options.method || 'GET').toUpperCase();
  if (['POST', 'PUT', 'PATCH', 'DELETE'].includes(method) && !getXsrfToken()) {
    await ensureCsrfCookie();
  }

  const xsrf = getXsrfToken();
  const res = await fetch(`${BASE}${path}`, {
    credentials: 'include',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      ...(xsrf ? { 'X-XSRF-TOKEN': xsrf } : {}),
      ...(options.headers || {}),
    },
    ...options,
  });

  const data = await res.json().catch(() => ({}));
  if (res.status === 401 && !['/auth/login', '/auth/me'].includes(path)) {
    window.dispatchEvent(new CustomEvent('fr:unauthorized'));
  }
  if (!res.ok) {
    throw new Error(data.message || `Request failed (${res.status})`);
  }
  return data;
}

export const api = {
  login: async (email, password) => {
    await ensureCsrfCookie();
    return request('/auth/login', { method: 'POST', body: JSON.stringify({ email, password }) });
  },
  me: () => request('/auth/me'),
  logout: () => request('/auth/logout', { method: 'POST' }),
  logoutAll: () => request('/auth/logout-all', { method: 'POST' }),
  requestCandidateOtp: async (body) => {
    await ensureCsrfCookie();
    return request('/auth/candidate/register-otp', { method: 'POST', body: JSON.stringify(body) });
  },
  registerCandidatePublic: async (body) => {
    await ensureCsrfCookie();
    return request('/auth/candidate/register', { method: 'POST', body: JSON.stringify(body) });
  },
  health: () => request('/health'),
  dashboard: () => request('/dashboard'),
  candidates: (q = '') => request(`/candidates${q ? `?q=${encodeURIComponent(q)}` : ''}`),
  candidateDetail: (id) => request(`/candidates/${id}`),
  createCandidate: (body) => request('/candidates', { method: 'POST', body: JSON.stringify(body) }),
  uploadDocument: (candidateId, body) =>
    request(`/candidates/${candidateId}/documents`, { method: 'POST', body: JSON.stringify(body) }),
  documentChecklist: (candidateId) =>
    request(`/candidates/${candidateId}/documents/checklist`),
  documentVersions: (documentId) =>
    request(`/documents/${documentId}/versions`),
  assignDocumentVerifier: (documentId, assigned_verifier_id) =>
    request(`/documents/${documentId}/assign`, {
      method: 'POST',
      body: JSON.stringify({ assigned_verifier_id }),
    }),
  downloadCandidateDocument: async (documentId, fileName = 'candidate-document') => {
    const res = await fetch(`${BASE}/documents/${documentId}/download`, {
      credentials: 'include',
    });
    if (res.status === 401) {
      window.dispatchEvent(new CustomEvent('fr:unauthorized'));
      throw new Error('Session expired. Please sign in again.');
    }
    if (!res.ok) {
      const data = await res.json().catch(() => ({}));
      throw new Error(data.message || `Download failed (${res.status})`);
    }
    const blob = await res.blob();
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = fileName;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  },
  uploadCandidateDocument: async (candidateId, formData) => {
    if (!getXsrfToken()) await ensureCsrfCookie();
    const xsrf = getXsrfToken();
    const res = await fetch(`${BASE}/candidates/${candidateId}/documents`, {
      method: 'POST',
      credentials: 'include',
      headers: {
        Accept: 'application/json',
        ...(xsrf ? { 'X-XSRF-TOKEN': xsrf } : {}),
      },
      body: formData,
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.message || `Document upload failed (${res.status})`);
    return data;
  },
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
    if (!getXsrfToken()) await ensureCsrfCookie();
    const xsrf = getXsrfToken();
    const res = await fetch(`${BASE}/client-cvs`, {
      method: 'POST',
      credentials: 'include',
      headers: {
        Accept: 'application/json',
        ...(xsrf ? { 'X-XSRF-TOKEN': xsrf } : {}),
      },
      body: formData,
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.message || `Upload failed (${res.status})`);
    return data;
  },
  downloadClientCv: async (id, fileName = 'cv-document') => {
    const res = await fetch(`${BASE}/client-cvs/${id}/download`, {
      credentials: 'include',
    });
    if (res.status === 401) {
      window.dispatchEvent(new CustomEvent('fr:unauthorized'));
      throw new Error('Session expired. Please sign in again.');
    }
    if (!res.ok) {
      const data = await res.json().catch(() => ({}));
      throw new Error(data.message || `Download failed (${res.status})`);
    }
    const blob = await res.blob();
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = fileName;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  },
  contactClientCv: (id, body) =>
    request(`/client-cvs/${id}/contact`, { method: 'POST', body: JSON.stringify(body) }),
};
