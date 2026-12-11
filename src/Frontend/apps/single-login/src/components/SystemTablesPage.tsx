import { FormEvent, useEffect, useState } from "react";
import {
  createSystemTablesProvider,
  type SystemConfiguration,
  type SystemTablesProvider,
  type SystemTablesSnapshot
} from "../auth/system-tables-fixtures";
import { AuthenticatedChrome } from "./AuthenticatedChrome";
import styles from "./SystemTablesPage.module.css";

export interface SystemTablesPageProps {
  displayName: string;
  notice?: string;
  provider?: SystemTablesProvider;
  onHome: () => void;
  onSystemTables: () => void;
  onOnlineTools: () => void;
  onUserGroups: () => void;
  onUsers: () => void;
  onUserSessions: () => void;
  onSignOut: () => void;
  onProfile: () => void;
  hideProfile?: boolean;
  onNotice?: (message: string | undefined) => void;
}

export function SystemTablesPage({
  displayName,
  notice,
  provider,
  onHome,
  onSystemTables,
  onOnlineTools,
  onUserGroups,
  onUsers,
  onUserSessions,
  onSignOut,
  onProfile,
  hideProfile = false,
  onNotice
}: SystemTablesPageProps) {
  const [tables] = useState(() => provider ?? createSystemTablesProvider());
  const [snapshot, setSnapshot] = useState<SystemTablesSnapshot | null>(null);
  const [recaptchaEnabled, setRecaptchaEnabled] = useState(false);
  const [applicationVersion, setApplicationVersion] = useState("local-1.0.0");
  const [pending, setPending] = useState(false);

  useEffect(() => {
    let cancelled = false;

    void tables.getSnapshot().then((next) => {
      if (cancelled) {
        return;
      }

      setSnapshot(next);
      setRecaptchaEnabled(next.configuration.recaptchaEnabled);
      setApplicationVersion(next.configuration.applicationVersion);
    });

    return () => {
      cancelled = true;
    };
  }, [tables]);

  const handleSave = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (pending) {
      return;
    }

    setPending(true);
    try {
      const configuration: SystemConfiguration = {
        recaptchaEnabled,
        applicationVersion: applicationVersion.trim() || "local-1.0.0"
      };
      const result = await tables.saveConfiguration(configuration);
      setSnapshot((current) =>
        current
          ? { ...current, configuration: result.configuration }
          : current
      );
      setRecaptchaEnabled(result.configuration.recaptchaEnabled);
      setApplicationVersion(result.configuration.applicationVersion);
      onNotice?.(result.message);
    } finally {
      setPending(false);
    }
  };

  return (
    <AuthenticatedChrome
      activeNav="admin"
      displayName={displayName}
      hideProfile={hideProfile}
      notice={notice}
      onHome={onHome}
      onProfile={onProfile}
      onSignOut={onSignOut}
      onSystemTables={onSystemTables}
      onUserSessions={onUserSessions}
      onUsers={onUsers}
    >
      <nav aria-label="Breadcrumb" className={styles.breadcrumb}>
        <ol>
          <li>Admin Panel</li>
          <li>
            <button className={styles.breadcrumbLink} type="button">
              System Tables
            </button>
          </li>
        </ol>
      </nav>

      <section aria-labelledby="system-information-title" className={styles.card}>
        <header className={styles.cardHeader}>
          <h1 className={styles.cardTitle} id="system-information-title">
            System Information
          </h1>
        </header>
        <div className={styles.cardBody}>
          <div className={styles.infoGrid}>
            <div className={styles.infoRow}>
              <button
                className={styles.infoLabel}
                onClick={onOnlineTools}
                type="button"
              >
                Online Tools:
              </button>
              <div className={styles.badges}>
                <span>
                  Active{" "}
                  <span className={styles.badgeSuccess}>
                    {snapshot?.information.onlineTools.active ?? "—"}
                  </span>
                </span>
                <span>
                  Inactive{" "}
                  <span className={styles.badgeDanger}>
                    {snapshot?.information.onlineTools.inactive ?? "—"}
                  </span>
                </span>
              </div>
            </div>

            <div className={styles.infoRow}>
              <button
                className={styles.infoLabel}
                onClick={onUserGroups}
                type="button"
              >
                Users Groups:
              </button>
              <div className={styles.badges}>
                <span>
                  Active{" "}
                  <span className={styles.badgeSuccess}>
                    {snapshot?.information.usersGroups.active ?? "—"}
                  </span>
                </span>
              </div>
            </div>

            <div className={styles.infoRow}>
              <button className={styles.infoLabel} onClick={onUsers} type="button">
                Users:
              </button>
              <div className={styles.badges}>
                <span>
                  Active{" "}
                  <span className={styles.badgeSuccess}>
                    {snapshot?.information.users.active ?? "—"}
                  </span>
                </span>
                <span>
                  Inactive{" "}
                  <span className={styles.badgeDanger}>
                    {snapshot?.information.users.inactive ?? "—"}
                  </span>
                </span>
              </div>
            </div>
          </div>
        </div>
      </section>

      <form
        aria-labelledby="configuration-settings-title"
        className={styles.card}
        onSubmit={handleSave}
      >
        <header className={styles.cardHeader}>
          <h2 className={styles.cardTitle} id="configuration-settings-title">
            Configuration Settings
          </h2>
          <button
            className={styles.saveButton}
            disabled={pending}
            type="submit"
          >
            {pending ? "Saving…" : "Save Settings"}
          </button>
        </header>
        <div className={styles.cardBody}>
          <div className={styles.settingRow}>
            <label className={styles.settingLabel} htmlFor="check_recaptcha">
              reCAPTCHA Verification:
            </label>
            <div className={styles.settingControl}>
              <label className={styles.switch}>
                <input
                  checked={recaptchaEnabled}
                  id="check_recaptcha"
                  name="check_recaptcha"
                  onChange={(event) => setRecaptchaEnabled(event.target.checked)}
                  type="checkbox"
                />
                <span className={styles.slider} />
              </label>
              <span
                className={
                  recaptchaEnabled ? styles.badgeSuccess : styles.badgeDanger
                }
              >
                {recaptchaEnabled ? "Enabled" : "Disabled"}
              </span>
            </div>
          </div>

          <div className={styles.settingRow}>
            <label
              className={styles.settingLabel}
              htmlFor="site_application_version"
            >
              Application Version:
            </label>
            <div className={styles.settingControl}>
              <input
                className={styles.versionInput}
                id="site_application_version"
                maxLength={50}
                name="site_application_version"
                onChange={(event) => setApplicationVersion(event.target.value)}
                placeholder="e.g., v0.26.249"
                type="text"
                value={applicationVersion}
              />
            </div>
          </div>
        </div>
      </form>
    </AuthenticatedChrome>
  );
}
