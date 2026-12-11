import { FormEvent, useId, useState } from "react";
import featureArtwork from "../assets/DCC_Homepage_Feature_tile_1.webp";
import styles from "./LoginPage.module.css";

export interface LoginPageProps {
  notice?: string;
  pending?: boolean;
  onLogin: (username: string, password: string) => void | Promise<void>;
  onSso: () => void | Promise<void>;
}

const USERNAME_MIN = 3;
const USERNAME_MAX = 20;
const PASSWORD_MAX = 20;

export function LoginPage({
  notice,
  pending = false,
  onLogin,
  onSso
}: LoginPageProps) {
  const formId = useId();
  const usernameId = `${formId}-username`;
  const passwordId = `${formId}-password`;
  const usernameErrorId = `${formId}-username-error`;
  const passwordErrorId = `${formId}-password-error`;

  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [usernameError, setUsernameError] = useState<string | undefined>();
  const [passwordError, setPasswordError] = useState<string | undefined>();
  const [helpOpen, setHelpOpen] = useState(false);

  const validate = (): boolean => {
    let valid = true;
    const trimmed = username.trim();

    if (!trimmed) {
      setUsernameError("Username is required.");
      valid = false;
    } else if (trimmed.length < USERNAME_MIN || trimmed.length > USERNAME_MAX) {
      setUsernameError(`Username must be ${USERNAME_MIN}-${USERNAME_MAX} characters.`);
      valid = false;
    } else {
      setUsernameError(undefined);
    }

    if (!password) {
      setPasswordError("Password is required.");
      valid = false;
    } else if (password.length > PASSWORD_MAX) {
      setPasswordError(`Password must be at most ${PASSWORD_MAX} characters.`);
      valid = false;
    } else {
      setPasswordError(undefined);
    }

    return valid;
  };

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (pending) {
      return;
    }

    if (!validate()) {
      return;
    }

    const submittedPassword = password;
    setPassword("");
    await onLogin(username.trim(), submittedPassword);
  };

  return (
    <div className={styles.page}>
      <div aria-hidden="true" className={styles.atmosphere} />

      <header className={styles.topBar}>
        <a className={styles.brand} href="/">
          Online Portal
        </a>
      </header>

      <main className={styles.stage}>
        <section aria-label="Sign in" className={styles.card}>
          {notice ? (
            <div className={styles.systemMessage} role="alert">
              <h2>System Message</h2>
              <p>{notice}</p>
            </div>
          ) : null}

          <section
            aria-labelledby="privacy-notice-title"
            className={styles.legalBlock}
          >
            <h2 className={styles.legalTitle} id="privacy-notice-title">
              Security, ethics &amp; privacy notice
            </h2>
            <p>
              The TELUS Intranet and internal TELUS computer applications provide
              access to confidential information about TELUS, its employees,
              contractors and customers. Access to, and use or disclosure of, this
              information is subject to TELUS&apos; Corporate Security, Ethics and
              Privacy Policies. All users must log in before accessing this
              information. By logging in, you confirm your understanding and
              acceptance of the foregoing.
            </p>
          </section>

          <div className={styles.cardGrid}>
            <form
              aria-busy={pending}
              autoComplete="off"
              className={styles.formColumn}
              name="subform"
              noValidate
              onSubmit={handleSubmit}
            >
              <p className={styles.eyebrow}>TELUS Online Tools</p>
              <h1 className={styles.legend}>Login</h1>
              <p className={styles.lead}>
                Sign in with your local credentials or continue with TELUS SSO.
              </p>

              <div className={styles.field}>
                <label className={styles.label} htmlFor={usernameId}>
                  Username
                </label>
                <div className={styles.inputGroup}>
                  <span aria-hidden="true" className={styles.affix}>
                    ⌂
                  </span>
                  <input
                    aria-describedby={
                      usernameError ? usernameErrorId : undefined
                    }
                    aria-invalid={usernameError ? true : undefined}
                    className={styles.input}
                    disabled={pending}
                    id={usernameId}
                    maxLength={USERNAME_MAX}
                    minLength={USERNAME_MIN}
                    name="username"
                    onChange={(event) => setUsername(event.target.value)}
                    placeholder="Type your username"
                    required
                    type="text"
                    value={username}
                  />
                </div>
                {usernameError ? (
                  <p
                    className={styles.fieldError}
                    id={usernameErrorId}
                    role="alert"
                  >
                    {usernameError}
                  </p>
                ) : null}
              </div>

              <div className={styles.field}>
                <label className={styles.label} htmlFor={passwordId}>
                  Password
                </label>
                <div className={styles.inputGroup}>
                  <span aria-hidden="true" className={styles.affix}>
                    *
                  </span>
                  <input
                    aria-describedby={
                      passwordError ? passwordErrorId : undefined
                    }
                    aria-invalid={passwordError ? true : undefined}
                    className={styles.input}
                    disabled={pending}
                    id={passwordId}
                    maxLength={PASSWORD_MAX}
                    name="passwd"
                    onChange={(event) => setPassword(event.target.value)}
                    placeholder="Type your password"
                    required
                    type="password"
                    value={password}
                  />
                </div>
                {passwordError ? (
                  <p
                    className={styles.fieldError}
                    id={passwordErrorId}
                    role="alert"
                  >
                    {passwordError}
                  </p>
                ) : null}
              </div>

              <div className={styles.actions}>
                <button
                  className={styles.loginButton}
                  disabled={pending}
                  id="loginBtn"
                  type="submit"
                >
                  {pending ? "Signing in…" : "Login"}
                </button>
                <p className={styles.orDivider}>OR</p>
                <button
                  className={styles.ssoButton}
                  disabled={pending}
                  id="login-sso"
                  onClick={() => {
                    if (!pending) {
                      void onSso();
                    }
                  }}
                  type="button"
                >
                  Login with TELUS SSO
                </button>
              </div>

              <div
                className={`${styles.helpHover}${helpOpen ? ` ${styles.helpOpen}` : ""}`}
                onBlur={(event) => {
                  if (!event.currentTarget.contains(event.relatedTarget as Node)) {
                    setHelpOpen(false);
                  }
                }}
                onMouseEnter={() => setHelpOpen(true)}
                onMouseLeave={() => setHelpOpen(false)}
              >
                <button
                  aria-controls="login-help-panel"
                  aria-expanded={helpOpen}
                  className={styles.helpTrigger}
                  onClick={() => setHelpOpen((current) => !current)}
                  type="button"
                >
                  Need help signing in?
                </button>
                <div
                  aria-hidden={!helpOpen}
                  className={styles.helpPanel}
                  id="login-help-panel"
                  role="region"
                  aria-label="Signing in help"
                >
                  <ul className={styles.helpList}>
                    <li>
                      <strong>TELUS team members</strong> — use{" "}
                      <em>Login with TELUS SSO</em>.
                    </li>
                    <li>
                      <strong>External users</strong> — enter the Username and
                      Password provided by your administrator.
                    </li>
                    <li>
                      Still stuck? Email <strong>Local Admin</strong> for
                      support.
                    </li>
                  </ul>
                </div>
              </div>
            </form>

            <aside className={styles.artworkColumn}>
              <img
                alt="Online Tools feature artwork"
                className={styles.artwork}
                src={featureArtwork}
              />
            </aside>
          </div>
        </section>
      </main>

      <footer className={styles.footer}>
        <p className={styles.footerApp}>Online Portal local-1.0.0</p>
        <p className={styles.footerCopy}>© TELUS {new Date().getFullYear()}</p>
      </footer>
    </div>
  );
}
