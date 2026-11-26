import { useState } from 'react';

export const STATUSES = ['todo', 'in-progress', 'done'];
const PRIORITIES = ['low', 'medium', 'high'];

export default function TaskForm({ task, onSubmit, onCancel }) {
  const [form, setForm] = useState({
    title: task?.title ?? '',
    description: task?.description ?? '',
    status: task?.status ?? 'todo',
    priority: task?.priority ?? 'medium',
    due_date: task?.due_date ?? '',
    user_id: task?.user_id ?? '',
  });
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState(null);

  const change = (e) => setForm({ ...form, [e.target.name]: e.target.value });

  async function submit(e) {
    e.preventDefault();
    setSaving(true);
    setError(null);
    try {
      await onSubmit({
        title: form.title,
        description: form.description || null,
        status: form.status,
        priority: form.priority,
        due_date: form.due_date || null,
        user_id: form.user_id === '' ? null : Number(form.user_id),
      });
    } catch (err) {
      setError(err.message);
      setSaving(false);
    }
  }

  return (
    <form className="card form" onSubmit={submit}>
      <h2>{task?.id ? 'Edit task' : 'New task'}</h2>

      <label>Title
        <input name="title" value={form.title} onChange={change} maxLength={255} required />
      </label>

      <label>Description
        <textarea name="description" value={form.description} onChange={change} rows={3} />
      </label>

      <div className="row">
        <label>Status
          <select name="status" value={form.status} onChange={change}>
            {STATUSES.map((s) => <option key={s}>{s}</option>)}
          </select>
        </label>

        <label>Priority
          <select name="priority" value={form.priority} onChange={change}>
            {PRIORITIES.map((p) => <option key={p}>{p}</option>)}
          </select>
        </label>

        <label>Due date
          <input type="date" name="due_date" value={form.due_date} onChange={change} />
        </label>

        <label>Owner
          <input type="number" min="1" name="user_id" value={form.user_id} onChange={change} />
        </label>
      </div>

      {error && <p className="error">{error}</p>}

      <div className="row">
        <button type="submit" disabled={saving}>{saving ? 'Saving…' : 'Save'}</button>
        <button type="button" onClick={onCancel} disabled={saving}>Cancel</button>
      </div>
    </form>
  );
}