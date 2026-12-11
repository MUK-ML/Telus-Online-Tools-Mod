import { FormEvent, useEffect, useMemo, useState } from "react";
import {
  USER_PROJECT_OPTIONS,
  itProvider,
  type ItGroup,
  type ItProvider,
  type ItView
} from "../auth/it-fixtures";
import { ItChrome } from "./ItChrome";
import styles from "./AdminShared.module.css";

export interface AddUserPageProps {
  displayName: string;
  notice?: string;
  provider?: ItProvider;
  onHome: () => void;
  onNavigate: (view: ItView) => void;
  onSaved: (message: string) => void;
}

export function AddUserPage({
  displayName,
  notice,
  provider,
  onHome,
  onNavigate,
  onSaved
}: AddUserPageProps) {
  const [api] = useState(() => provider ?? itProvider);
  const [groups, setGroups] = useState<ItGroup[]>([]);
  const [activeTab, setActiveTab] = useState<"info" | "projects">("info");
  const [groupId, setGroupId] = useState(0);
  const [firstName, setFirstName] = useState("");
  const [lastName, setLastName] = useState("");
  const [email, setEmail] = useState("");
  const [enabled, setEnabled] = useState(false);
  const [projectIds, setProjectIds] = useState<number[]>([]);
  const [error, setError] = useState<string | undefined>();
  const [pending, setPending] = useState(false);

  useEffect(() => {
    let cancelled = false;
    void api.listGroups().then((rows) => {
      if (!cancelled) {
        setGroups(rows);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [api]);

  const missing = useMemo(() => {
    const required: string[] = [];
    if (!groupId) required.push("Group");
    if (!firstName.trim()) required.push("First name");
    if (!lastName.trim()) required.push("Last name");
    if (!email.trim()) required.push("Email");
    return required;
  }, [groupId, firstName, lastName, email]);

  const handleSave = async (event: FormEvent) => {
    event.preventDefault();
    if (missing.length > 0) {
      setError(`Required fields missing: ${missing.join(", ")}.`);
      setActiveTab("info");
      return;
    }
    setError(undefined);
    setPending(true);
    try {
      const created = await api.createUser({
        groupId,
        firstName,
        lastName,
        email,
        enabled,
        projectIds
      });
      onSaved(
        `User ${created.firstName} ${created.lastName} (${created.username}) has been saved`
      );
    } finally {
      setPending(false);
    }
  };

  const toggleProject = (id: number) => {
    setProjectIds((current) =>
      current.includes(id)
        ? current.filter((value) => value !== id)
        : [...current, id]
    );
  };

  return (
    <ItChrome
      activeMenu="users"
      displayName={displayName}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
      showSearch={false}
    >
      <form className={styles.panel} onSubmit={(event) => void handleSave(event)}>
        <h1 className={styles.legend}>
          <button
            className={styles.legendLink}
            onClick={() => onNavigate("users")}
            type="button"
          >
            Users list
          </button>{" "}
          :: Add user
        </h1>

        {error ? (
          <p className={styles.fieldError} role="alert">
            {error}
          </p>
        ) : null}

        <ul className={styles.tabs} role="tablist">
          <li>
            <button
              aria-selected={activeTab === "info"}
              className={activeTab === "info" ? styles.tabActive : styles.tab}
              onClick={() => setActiveTab("info")}
              role="tab"
              type="button"
            >
              User Information
            </button>
          </li>
          <li>
            <button
              aria-selected={activeTab === "projects"}
              className={
                activeTab === "projects" ? styles.tabActive : styles.tab
              }
              onClick={() => setActiveTab("projects")}
              role="tab"
              type="button"
            >
              Projects
            </button>
          </li>
        </ul>

        {activeTab === "info" ? (
          <>
            <div className={styles.sectionHeader}>Basic information</div>
            <div className={styles.fieldRow}>
              <label htmlFor="user-group">
                <span className={styles.required}>*</span> Group
              </label>
              <select
                id="user-group"
                onChange={(event) => setGroupId(Number(event.target.value))}
                value={groupId || ""}
              >
                <option value="">Select a group</option>
                {groups.map((group) => (
                  <option key={group.id} value={group.id}>
                    {group.name}
                  </option>
                ))}
              </select>
            </div>
            <div className={styles.fieldRow}>
              <label htmlFor="user-first-name">
                <span className={styles.required}>*</span> First name
              </label>
              <input
                id="user-first-name"
                onChange={(event) => setFirstName(event.target.value)}
                type="text"
                value={firstName}
              />
            </div>
            <div className={styles.fieldRow}>
              <label htmlFor="user-last-name">
                <span className={styles.required}>*</span> Last name
              </label>
              <input
                id="user-last-name"
                onChange={(event) => setLastName(event.target.value)}
                type="text"
                value={lastName}
              />
            </div>
            <div className={styles.fieldRow}>
              <label htmlFor="user-email">
                <span className={styles.required}>*</span> Email
              </label>
              <input
                id="user-email"
                onChange={(event) => setEmail(event.target.value)}
                type="email"
                value={email}
              />
            </div>
            <div className={styles.fieldRow}>
              <span>Enabled</span>
              <div className={styles.radioRow}>
                <label>
                  <input
                    checked={enabled}
                    name="enabled"
                    onChange={() => setEnabled(true)}
                    type="radio"
                  />{" "}
                  Yes
                </label>
                <label>
                  <input
                    checked={!enabled}
                    name="enabled"
                    onChange={() => setEnabled(false)}
                    type="radio"
                  />{" "}
                  No
                </label>
              </div>
            </div>
          </>
        ) : (
          <>
            <div className={styles.sectionHeader}>Projects</div>
            <div className={styles.projectChecks}>
              {USER_PROJECT_OPTIONS.map((project) => (
                <label key={project.id}>
                  <input
                    checked={projectIds.includes(project.id)}
                    onChange={() => toggleProject(project.id)}
                    type="checkbox"
                  />
                  {project.name}
                </label>
              ))}
            </div>
          </>
        )}

        <button className={styles.saveButton} disabled={pending} type="submit">
          Save
        </button>
      </form>
    </ItChrome>
  );
}
