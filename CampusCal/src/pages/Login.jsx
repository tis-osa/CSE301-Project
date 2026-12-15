import { useState } from "react";
import { api } from "../api.js";
import Field from "../components/Field.jsx";

function DemoAccounts() {
    return (
        <details className="demo">
            <summary>Demo accounts</summary>
            <p>student@jeffquant.test · organizer@jeffquant.test · admin@jeffquant.test</p>
            <p>
                Password: <code>Password123!</code>
            </p>
        </details>
    );
}

// Email and password state plus the submit call (US-01).
function useLogin(onLogin) {
    const [email, setEmail] = useState("");
    const [password, setPassword] = useState("");
    const [error, setError] = useState("");
    const [isBusy, setIsBusy] = useState(false);
    const submit = async (event) => {
        event.preventDefault();
        setIsBusy(true);
        setError("");
        try {
            onLogin(await api.login(email, password));
        } catch (err) {
            setError(err.message);
            setIsBusy(false);
        }
    };
    return { email, setEmail, password, setPassword, error, isBusy, submit };
}

function LoginFields({ form }) {
    return (
        <>
            <Field label="Email">
                <input
                    type="email"
                    value={form.email}
                    required
                    autoFocus
                    onChange={(e) => form.setEmail(e.target.value)}
                />
            </Field>
            <Field label="Password">
                <input
                    type="password"
                    value={form.password}
                    required
                    onChange={(e) => form.setPassword(e.target.value)}
                />
            </Field>
        </>
    );
}

// US-01: log in with email and password; the server decides the role.
function Login({ onLogin }) {
    const form = useLogin(onLogin);
    return (
        <section className="page narrow">
            <form className="card form enter" onSubmit={form.submit}>
                <h1 className="form-title">Log in</h1>
                <LoginFields form={form} />
                {form.error && (
                    <p className="error" role="alert">
                        {form.error}
                    </p>
                )}
                <button className="btn primary" disabled={form.isBusy}>
                    {form.isBusy ? "Logging in…" : "Log in"}
                </button>
                <DemoAccounts />
            </form>
        </section>
    );
}

export default Login;
