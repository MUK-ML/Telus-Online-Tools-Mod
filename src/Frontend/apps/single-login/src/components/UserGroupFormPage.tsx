import { FormEvent, useEffect, useState } from "react";
import {
  systemEntitiesProvider,
  type OnlineTool,
  type SystemEntitiesProvider
} from "../auth/system-entities-fixtures";
import { AuthenticatedChrome } from "./AuthenticatedChrome";
import styles from "./AdminShared.module.css";

export interface UserGroupFormPageProps {
  displayName: string;
  groupId?: number | null;
  notice?: string;
  provider?: SystemEntitiesProvider;
  onHome: () => void;
  onSystemTables: () => void;
  onUserGroups: () => void;
  onUsers: () => void;
  onUserSessions: () => void;
  onSignOut: () => void;
  onProfile: () => void;
  hideProfile?: boolean;
  onSaved: (message: string) => void;
}

export function UserGroupFormPage({
  displayName,
  groupId,
  notice,
  provider,
  onHome,
  onSystemTables,
  onUserGroups,
  onUsers,
  onUserSessions,
  onSignOut,
  onProfile,
  hideProfile = false,
  onSaved
}: UserGroupFormPageProps) {
  const [entities] = useState(() => provider ?? systemEntitiesProvider);
  const [tools, setTools] = useState<OnlineTool[]>([]);
  const [name, setName] = useState("");
  const [description, setDescription] = useState("");
  const [adminAccess, setAdminAccess] = useState(false);
  const [toolIds, setToolIds] = useState<number[]>([]);
  const [errors, setErrors] = useState<string[]>([]);
  const isEdit = groupId != null;

  useEffect(() => {
    let cancelled = false;
    void entities.listTools().then((rows) => {
      if (!cancelled) {
        setTools(rows);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [entities]);

  useEffect(() => {
    if (groupId == null) {
      return;
    }

    let cancelled = false;
    void entities.getGroup(groupId).then((group) => {
      if (!cancelled && group) {
        setName(group.name);
        setDescription(group.description);
        setAdminAccess(group.adminAccess);
        setToolIds([...group.toolIds]);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [entities, groupId]);

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault();
    const nextErrors: string[] = [];
    if (!name.trim()) {
      nextErrors.push("Group Name is required.");
    }
    setErrors(nextErrors);
    if (nextErrors.length > 0) {
      return;
    }

    const saved = await entities.saveGroup({
      id: groupId ?? undefined,
      name: name.trim(),
      description: description.trim(),
      adminAccess,
      toolIds
    });
    onSaved(`User group "${saved.name}" saved.`);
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
            <button className={styles.breadcrumbLink} onClick={onUserGroups} type="button">
              Users Groups
            </button>
          </li>
          <li>
            <span className={styles.breadcrumbCurrent}>
              {isEdit ? name || "Edit User Group" : "New User Group"}
            </span>
          </li>
        </ol>
      </nav>

      <div className={styles.buttonRow}>
        <button className={styles.primaryButton} form="user-group-form" type="submit">
          Save
        </button>
        <button className={styles.neutralButton} onClick={onUserGroups} type="button">
          Cancel
        </button>
      </div>

      <ul className={styles.tabs}>
        <li className={styles.tabActive}>User Group Details</li>
      </ul>

      <form className={styles.formGrid} id="user-group-form" onSubmit={handleSubmit}>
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
          <label htmlFor="group-name">
            Group Name<span className={styles.required}>*</span>
          </label>
          <input
            id="group-name"
            onChange={(event) => setName(event.target.value)}
            value={name}
          />
        </div>
        <div className={styles.field}>
          <label htmlFor="group-description">Description</label>
          <input
            id="group-description"
            onChange={(event) => setDescription(event.target.value)}
            value={description}
          />
        </div>
        <div className={styles.field}>
          <label htmlFor="group-admin-access">
            Admin Access<span className={styles.required}>*</span>
          </label>
          <select
            id="group-admin-access"
            onChange={(event) => setAdminAccess(event.target.value === "1")}
            value={adminAccess ? "1" : "0"}
          >
            <option value="0">No</option>
            <option value="1">Yes</option>
          </select>
        </div>
        <fieldset className={styles.field}>
          <legend>Online Tools Access</legend>
          <div className={styles.checkboxList}>
            {tools.map((tool) => (
              <label className={styles.checkboxRow} key={tool.id}>
                <input
                  checked={toolIds.includes(tool.id)}
                  onChange={(event) => {
                    setToolIds((current) =>
                      event.target.checked
                        ? [...current, tool.id]
                        : current.filter((id) => id !== tool.id)
                    );
                  }}
                  type="checkbox"
                />
                <span>{tool.name}</span>
              </label>
            ))}
          </div>
        </fieldset>
      </form>
    </AuthenticatedChrome>
  );
}
