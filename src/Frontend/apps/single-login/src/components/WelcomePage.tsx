import type { MockIdentity } from "../auth/demo-auth-provider";
import { AuthenticatedChrome } from "./AuthenticatedChrome";
import styles from "./WelcomePage.module.css";

export interface WelcomePageProps {
  identity: MockIdentity;
  notice?: string;
  onRestart: () => void;
  onHome: () => void;
  onProfile: () => void;
  onSystemTables: () => void;
  onUsers: () => void;
  onUserSessions: () => void;
}

export function WelcomePage({
  identity,
  notice,
  onRestart,
  onHome,
  onProfile,
  onSystemTables,
  onUsers,
  onUserSessions
}: WelcomePageProps) {
  return (
    <AuthenticatedChrome
      activeNav="home"
      displayName={identity.displayName}
      hideProfile={identity.signInMethod === "sso"}
      notice={notice}
      onHome={onHome}
      onProfile={onProfile}
      onSignOut={onRestart}
      onSystemTables={onSystemTables}
      onUserSessions={onUserSessions}
      onUsers={onUsers}
    >
      <section className={styles.hero} aria-labelledby="welcome-title">
        <p className={styles.eyebrow}>Online Portal</p>
        <h1 id="welcome-title">Welcome, {identity.displayName}</h1>
        <p className={styles.lead}>
          Select a project from the left menu to open it inside the portal, or use
          Admin Panel for Single Sign-On administration.
        </p>
      </section>
    </AuthenticatedChrome>
  );
}
