import { useState } from 'react';
import { useAuth } from './AuthContext';
import { navigate } from './router';

export default function AuthForm({ mode }) {
  const { login, register } = useAuth();
  const isLogin = mode === 'login';
  const [form, setForm] = useState({ email: '', password: '' });
  const [errors, setErrors] = useState({});
  const [formError, setFormError] = useState(null);
  const [busy, setBusy] = useState(false);

  const change = (e) => {
    const { name, value } = e.target;
    setForm({ ...form, [name]: value });
    setErrors(({ [name]: _removed, ...rest }) => rest);
  };

  async function submit(e) {
    e.preventDefault();
    setFormError(null);

    const found = {};
    if (!form.email.trim()) found.email = 'Email is required.';
    if (!form.password) found.password = 'Password is required.';
    else if (!isLogin && (form.password.length < 8 || form.password.length > 72)) {
      found.password = 'Password must be 8 to 72 characters.';
    }
    setErrors(found);
    if (Object.keys(found).length > 0) return;

    setBusy(true);
    try {
      await (isLogin ? login : register)(form.email.trim(), form.password);
    } catch (err) {
      if (err.fields) setErrors(err.fields);
      else setFormError(err.message);
      setBusy(false);
    }
  }

  return (
    <main className="auth">
      <form className="card form" onSubmit={submit} noValidate>
        <h2>{isLogin ? 'Log in' : 'Create account'}</h2>

        <label>Email
          <input type="email" name="email" value={form.email} onChange={change} autoComplete="email" />
          {errors.email && <span className="error">{errors.email}</span>}
        </label>

        <label>Password
          <input
            type="password"
            name="password"
            value={form.password}
            onChange={change}
            autoComplete={isLogin ? 'current-password' : 'new-password'}
          />
          {errors.password && <span className="error">{errors.password}</span>}
        </label>

        {formError && <p className="error">{formError}</p>}

        <div className="row between">
          <button type="submit" disabled={busy}>
            {busy ? 'Please wait…' : isLogin ? 'Log in' : 'Register'}
          </button>
          <button type="button" onClick={() => navigate(isLogin ? '/register' : '/login')} disabled={busy}>
            {isLogin ? 'Create account' : 'Back to login'}
          </button>
        </div>
      </form>
    </main>
  );
}