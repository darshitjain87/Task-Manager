const BASE = '/api/tasks';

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
    err.fields = body?.errors ?? null;
    throw err;
  }
  return body;
}

export const listTasks = () => request(`${BASE}?limit=100`);
export const createTask = (task) =>
  request(BASE, { method: 'POST', body: JSON.stringify(task) });
export const updateTask = (id, task) =>
  request(`${BASE}/${id}`, { method: 'PUT', body: JSON.stringify(task) });
export const deleteTask = (id) => request(`${BASE}/${id}`, { method: 'DELETE' });