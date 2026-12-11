import { FormEvent, useEffect, useState } from "react";
import {
  systemEntitiesProvider,
  type SystemEntitiesProvider
} from "../auth/system-entities-fixtures";
import { AuthenticatedChrome } from "./AuthenticatedChrome";
import styles from "./AdminShared.module.css";

export interface OnlineToolFormPageProps {
  displayName: string;
  toolId?: number | null;
  notice?: string;
  provider?: SystemEntitiesProvider;
  onHome: () => void;
  onSystemTables: () => void;
  onOnlineTools: () => void;
  onUsers: () => void;
  onUserSessions: () => void;
  onSignOut: () => void;
  onProfile: () => void;
  hideProfile?: boolean;
  onSaved: (message: string) => void;
}

export function OnlineToolFormPage({
  displayName,
  toolId,
  notice,
  provider,
  onHome,
  onSystemTables,
  onOnlineTools,
  onUsers,
  onUserSessions,
  onSignOut,
  onProfile,
  hideProfile = false,
  onSaved
}: OnlineToolFormPageProps) {
  const [entities] = useState(() => provider ?? systemEntitiesProvider);
  const [name, setName] = useState("");
  const [loginUrl, setLoginUrl] = useState("");
  const [preferenceMatch, setPreferenceMatch] = useState("");
  const [passcode, setPasscode] = useState("");
  const [enabled, setEnabled] = useState(false);
  const [errors, setErrors] = useState<string[]>([]);
  const isEdit = toolId != null;

  useEffect(() => {
    if (toolId == null) {
      return;
    }

    let cancelled = false;
    void entities.getTool(toolId).then((tool) => {
      if (!cancelled && tool) {
        setName(tool.name);
        setLoginUrl(tool.loginUrl);
        setPreferenceMatch(tool.preferenceMatch);
        setPasscode(tool.passcode);
        setEnabled(tool.enabled);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [entities, toolId]);

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault();
    const nextErrors: string[] = [];
    if (!name.trim()) {
      nextErrors.push("Name is required.");
    }
    if (!loginUrl.trim()) {
      nextErrors.push("Single Login URL is required.");
    }
    if (!passcode.trim()) {
      nextErrors.push("Passcode is required.");
    }
    setErrors(nextErrors);
    if (nextErrors.length > 0) {
      return;
    }

    const saved = await entities.saveTool({
      id: toolId ?? undefined,
      name: name.trim(),
      loginUrl: loginUrl.trim(),
      preferenceMatch: preferenceMatch.trim(),
      passcode: passcode.trim(),
      enabled
    });
    onSaved(`Online tool "${saved.name}" saved.`);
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
            <button className={styles.breadcrumbLink} onClick={onSystemTables} type="button">
              System Tables
            </button>
          </li>
          <li>
            <button className={styles.breadcrumbLink} onClick={onOnlineTools} type="button">
              Online Tools
            </button>
          </li>
          <li>
            <span className={styles.breadcrumbCurrent}>
              {isEdit ? name || "Edit Online Tool" : "New Online Tool"}
            </span>
          </li>
        </ol>
      </nav>

      <div className={styles.buttonRow}>
        <button className={styles.primaryButton} form="online-tool-form" type="submit">
          Save
        </button>
        <button className={styles.neutralButton} onClick={onOnlineTools} type="button">
          Cancel
        </button>
      </div>

      <ul className={styles.tabs}>
        <li className={styles.tabActive}>Online Tool Details</li>
      </ul>

      <form className={styles.formGrid} id="online-tool-form" onSubmit={handleSubmit}>
        {errors.length > 0 ? (
          <div role="alert">
            {errors.map((error) => (
              <p className={styles.fieldError} key={error}>
                {error}
              </p>
            ))}
          </div>
        ) : null}

        <div className={styles.field}>
          <label htmlFor="tool-name">
            Name<span className={styles.required}>*</span>
          </label>
          <input
            id="tool-name"
            onChange={(event) => setName(event.target.value)}
            value={name}
          />
        </div>
        <div className={styles.field}>
          <label htmlFor="tool-login-url">
            Single Login URL<span className={styles.required}>*</span>
          </label>
          <input
            id="tool-login-url"
            onChange={(event) => setLoginUrl(event.target.value)}
            value={loginUrl}
          />
        </div>
        <div className={styles.field}>
          <label htmlFor="tool-preference">Preference Match</label>
          <input
            id="tool-preference"
            onChange={(event) => setPreferenceMatch(event.target.value)}
            value={preferenceMatch}
          />
        </div>
        <div className={styles.field}>
          <label htmlFor="tool-passcode">
            Passcode<span className={styles.required}>*</span>
          </label>
          <input
            id="tool-passcode"
            onChange={(event) => setPasscode(event.target.value)}
            value={passcode}
          />
        </div>
        <div className={styles.field}>
          <label htmlFor="tool-enabled">
            Enabled<span className={styles.required}>*</span>
          </label>
          <select
            id="tool-enabled"
            onChange={(event) => setEnabled(event.target.value === "1")}
            value={enabled ? "1" : "0"}
          >
            <option value="0">No</option>
            <option value="1">Yes</option>
          </select>
        </div>
      </form>
    </AuthenticatedChrome>
  );
}
