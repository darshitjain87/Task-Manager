import { useEffect, useState } from 'react';
import { listTasks, createTask, updateTask, deleteTask } from './api';
import TaskForm, { STATUSES } from './TaskForm';

export default function App() {
  const [tasks, setTasks] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [editing, setEditing] = useState(null); // null = closed, {} = new, task = edit
  const [busyId, setBusyId] = useState(null);
  const [actionError, setActionError] = useState(null);

  async function load() {
    setLoading(true);
    setError(null);
    try {
      const res = await listTasks();
      setTasks(res.data);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    load();
  }, []);

  async function save(data) {
    if (editing.id) {
      await updateTask(editing.id, data);
    } else {
      await createTask(data);
    }
    setEditing(null);
    load();
  }

  async function changeStatus(task, status) {
    setBusyId(task.id);
    setActionError(null);
    try {
      const updated = await updateTask(task.id, { status });
      setTasks((prev) => prev.map((t) => (t.id === task.id ? updated : t)));
    } catch (err) {
      setActionError(err.message);
    } finally {
      setBusyId(null);
    }
  }

  async function remove(task) {
    if (!window.confirm(`Delete "${task.title}"?`)) return;
    setBusyId(task.id);
    setActionError(null);
    try {
      await deleteTask(task.id);
      setTasks((prev) => prev.filter((t) => t.id !== task.id));
    } catch (err) {
      setActionError(err.message);
    } finally {
      setBusyId(null);
    }
  }

  return (
    <main>
      <header className="row between">
        <h1>Task Manager</h1>
        {!editing && <button onClick={() => setEditing({})}>Add task</button>}
      </header>

      {editing && (
        <TaskForm
          key={editing.id ?? 'new'}
          task={editing}
          onSubmit={save}
          onCancel={() => setEditing(null)}
        />
      )}

      {actionError && <p className="error">{actionError}</p>}

      {loading && <p>Loading tasks…</p>}

      {error && (
        <p className="error">
          Could not load tasks: {error} <button onClick={load}>Retry</button>
        </p>
      )}

      {!loading && !error && tasks.length === 0 && <p>No tasks yet.</p>}

      {!loading && !error && tasks.map((task) => (
        <article className="card" key={task.id}>
          <div className="row between">
            <h3>{task.title}</h3>
            <span className={`tag ${task.priority}`}>{task.priority}</span>
          </div>

          {task.description && <p>{task.description}</p>}

          <p className="meta">
            Due: {task.due_date ?? '—'} · Owner: {task.user_id ?? 'unassigned'}
          </p>

          <div className="row">
            <select
              value={task.status}
              disabled={busyId === task.id}
              onChange={(e) => changeStatus(task, e.target.value)}
            >
              {STATUSES.map((s) => <option key={s}>{s}</option>)}
            </select>
            <button onClick={() => setEditing(task)} disabled={busyId === task.id}>Edit</button>
            <button onClick={() => remove(task)} disabled={busyId === task.id}>Delete</button>
          </div>
        </article>
      ))}
    </main>
  );
}