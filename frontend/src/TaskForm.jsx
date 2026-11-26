import { useState } from 'react';

export const STATUSES = ['todo', 'in-progress', 'done'];
const PRIORITIES = ['low', 'medium', 'high'];
const TITLE_MAX = 255;
const DESCRIPTION_MAX = 5000;
const USER_ID_MAX = 4294967295;

function validate(form, isAdmin) {
  const errors = {};

  const title = form.title.trim();
  if (!title) errors.title = 'Title is required.';
  else if (title.length > TITLE_MAX) errors.title = `Title must be at most ${TITLE_MAX} characters.`;

  if (form.description.trim().length > DESCRIPTION_MAX) {
    errors.description = `Description must be at most ${DESCRIPTION_MAX} characters.`;
  }

  if (form.due_date !== '' && !/^\d{4}-\d{2}-\d{2}$/.test(form.due_date)) {
    errors.due_date = 'Due date must be a valid date.';
  }

  if (isAdmin && form.user_id !== '') {
    const id = Number(form.user_id);
    if (!Number.isInteger(id) || id < 1 || id > USER_ID_MAX) {
      errors.user_id = 'Owner must be a positive whole number.';
    }
  }

  return errors;
}

export default function TaskForm({ task, isAdmin, onSubmit, onCancel }) {
  const [form, setForm] = useState({
    title: task?.title ?? '',
    description: task?.description ?? '',
    status: task?.status ?? 'todo',
    priority: task?.priority ?? 'medium',
    due_date: task?.due_date ?? '',
    user_id: task?.user_id ?? '',
  });
  const [errors, setErrors] = useState({});
  const [formError, setFormError] = useState(null);
  const [saving, setSaving] = useState(false);

  const change = (e) => {
    const { name, value } = e.target;
    setForm({ ...form, [name]: value });
    setErrors(({ [name]: _removed, ...rest }) => rest);
  };

  async function submit(e) {
    e.preventDefault();
    setFormError(null);

    const found = validate(form, isAdmin);
    setErrors(found);
    if (Object.keys(found).length > 0) return;

    setSaving(true);
    try {
      const payload = {
        title: form.title.trim(),
        description: form.description.trim() || null,
        status: form.status,
        priority: form.priority,
        due_date: form.due_date || null,
      };
      if (isAdmin) {
        payload.user_id = form.user_id === '' ? null : Number(form.user_id);
      }
      await onSubmit(payload);
    } catch (err) {
      if (err.fields) setErrors(err.fields);
      else setFormError(err.message);
      setSaving(false);
    }
  }

  return (
    <form className="card form" onSubmit={submit} noValidate>
      <h2>{task?.id ? 'Edit task' : 'New task'}</h2>

      <label>Title
        <input name="title" value={form.title} onChange={change} />
        {errors.title && <span className="error">{errors.title}</span>}
      </label>

      <label>Description
        <textarea name="description" value={form.description} onChange={change} rows={3} />
        {errors.description && <span className="error">{errors.description}</span>}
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
          {errors.due_date && <span className="error">{errors.due_date}</span>}
        </label>

        {isAdmin && (
          <label>Owner
            <input type="number" min="1" step="1" name="user_id" value={form.user_id} onChange={change} />
            {errors.user_id && <span className="error">{errors.user_id}</span>}
          </label>
        )}
      </div>

      {formError && <p className="error">{formError}</p>}

      <div className="row">
        <button type="submit" disabled={saving}>{saving ? 'Saving…' : 'Save'}</button>
        <button type="button" onClick={onCancel} disabled={saving}>Cancel</button>
      </div>
    </form>
  );
}