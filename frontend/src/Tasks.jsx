import { useEffect, useState } from 'react';
import { listTasks, createTask, updateTask, deleteTask } from './api';
import { useAuth } from './AuthContext';
import TaskForm, { STATUSES } from './TaskForm';
import UserStats from './UserStats';

export default function Tasks() {
  const { user, isAdmin, logout, expireSession } = useAuth();
  const [tasks, setTasks] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [editing, setEditing] = useState(null); // null = closed, {} = new, task = edit
  const [busyId, setBusyId] = useState(null);
  const [actionError, setActionError] = useState(null);
  const [statsVersion, setStatsVersion] = useState(0); // bump to refresh the admin stats
  const refreshStats = () => setStatsVersion((v) => v + 1);

  // A 401 means the session ended: go back to login. Anything else is shown as an error.
  function handleError(err, show) {
    if (err.status === 401) expireSession();
    else show(err.message);
  }

  async function load() {
    setLoading(true);
    setError(null);
    try {
      const res = await listTasks();
      setTasks(res.data);
    } catch (err) {
      handleError(err, setError);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    load();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  async function save(data) {
    try {
      if (editing.id) {
        await updateTask(editing.id, data);
      } else {
        await createTask(data);
      }
    } catch (err) {
      if (err.status === 401) expireSession();
      throw err;
    }
    setEditing(null);
    load();
    refreshStats();
  }

  async function changeStatus(task, status) {
    setBusyId(task.id);
    setActionError(null);
    try {
      const updated = await updateTask(task.id, { status });
      setTasks((prev) => prev.map((t) => (t.id === task.id ? { ...t, ...updated } : t)));
      refreshStats();
    } catch (err) {
      handleError(err, setActionError);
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
      refreshStats();
    } catch (err) {
      handleError(err, setActionError);
    } finally {
      setBusyId(null);
    }
  }

  return (
    <main>
      <header className="row between">
        <h1>Task Manager</h1>
        <div className="row">
          <span className="meta">{user.email} · {user.role}</span>
          <button onClick={logout}>Log out</button>
          {!editing && <button onClick={() => setEditing({})}>Add task</button>}
        </div>
      </header>

      {editing && (
        <TaskForm
          key={editing.id ?? 'new'}
          task={editing}
          isAdmin={isAdmin}
          onSubmit={save}
          onCancel={() => setEditing(null)}
        />
      )}

      {isAdmin && <UserStats version={statsVersion} />}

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
            Due: {task.due_date ?? '—'}
            {isAdmin && <> · Owner: {task.owner_email ?? 'unassigned'}</>}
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