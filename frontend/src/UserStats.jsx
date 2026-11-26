import { useEffect, useState } from 'react';
import { getUserStats } from './api';
import { useAuth } from './AuthContext';

export default function UserStats({ version }) {
  const { expireSession } = useAuth();
  const [rows, setRows] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  async function load() {
    setLoading(true);
    setError(null);
    try {
      const res = await getUserStats();
      setRows(res.data);
    } catch (err) {
      if (err.status === 401) expireSession();
      else setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    load();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [version]);

  return (
    <section className="card">
      <h2>Tasks per user</h2>

      {loading && <p>Loading…</p>}

      {error && (
        <p className="error">
          Could not load stats: {error} <button onClick={load}>Retry</button>
        </p>
      )}

      {!loading && !error && (
        <table className="stats">
          <thead>
            <tr>
              <th>User</th><th>Total</th><th>Todo</th><th>In progress</th><th>Done</th>
            </tr>
          </thead>
          <tbody>
            {rows.map((r) => (
              <tr key={r.id}>
                <td>{r.email}</td>
                <td>{r.total}</td>
                <td>{r.todo}</td>
                <td>{r.in_progress}</td>
                <td>{r.done}</td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </section>
  );
}