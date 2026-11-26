const API = '/api';
const BASE = `${API}/tasks`;

async function request(url, options) {
  const res = await fetch(url, {
    headers: { 'Content-Type': 'application/json' },
    ...options,
  });
  const body = await res.json().catch(() => null);

  if (!res.ok) {
    const err = new Error(
      body?.errors
        ? Object.values(body.errors).join(' ')
        : body?.error || `Request failed (${res.status})`
    );
    err.status = res.status;
    err.fields = body?.errors ?? null;
    throw err;
  }
  return body;
}

export const getMe = () => request(`${API}/auth/me`);
export const login = (email, password) =>
  request(`${API}/auth/login`, { method: 'POST', body: JSON.stringify({ email, password }) });
export const register = (email, password) =>
  request(`${API}/auth/register`, { method: 'POST', body: JSON.stringify({ email, password }) });
export const logout = () => request(`${API}/auth/logout`, { method: 'POST' });

export const listTasks = () => request(`${BASE}?limit=100`);
export const createTask = (task) =>
  request(BASE, { method: 'POST', body: JSON.stringify(task) });
export const updateTask = (id, task) =>
  request(`${BASE}/${id}`, { method: 'PUT', body: JSON.stringify(task) });
export const deleteTask = (id) => request(`${BASE}/${id}`, { method: 'DELETE' });
export const getUserStats = () => request(`${API}/stats/users`);