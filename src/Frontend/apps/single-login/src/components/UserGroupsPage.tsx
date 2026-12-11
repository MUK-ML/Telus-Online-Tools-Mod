import { useEffect, useState } from "react";
import {
  systemEntitiesProvider,
  type SystemEntitiesProvider,
  type UserGroup
} from "../auth/system-entities-fixtures";
import { AuthenticatedChrome } from "./AuthenticatedChrome";
import styles from "./AdminShared.module.css";

export interface UserGroupsPageProps {
  displayName: string;
  notice?: string;
  provider?: SystemEntitiesProvider;
  onHome: () => void;
  onSystemTables: () => void;
  onUsers: () => void;
  onUserSessions: () => void;
  onSignOut: () => void;
  onProfile: () => void;
  hideProfile?: boolean;
  onAddGroup: () => void;
  onEditGroup: (id: number) => void;
}

export function UserGroupsPage({
  displayName,
  notice,
  provider,
  onHome,
  onSystemTables,
  onUsers,
  onUserSessions,
  onSignOut,
  onProfile,
  hideProfile = false,
  onAddGroup,
  onEditGroup
}: UserGroupsPageProps) {
  const [entities] = useState(() => provider ?? systemEntitiesProvider);
  const [groups, setGroups] = useState<UserGroup[]>([]);
  const [toolNamesById, setToolNamesById] = useState<Record<number, string>>({});
  const [selected, setSelected] = useState<number[]>([]);

  useEffect(() => {
    let cancelled = false;
    void Promise.all([entities.listGroups(), entities.listTools()]).then(
      ([groupRows, toolRows]) => {
        if (cancelled) {
          return;
        }
        setGroups(groupRows);
        setToolNamesById(
          Object.fromEntries(toolRows.map((tool) => [tool.id, tool.name]))
        );
      }
    );
    return () => {
      cancelled = true;
    };
  }, [entities]);

  const allSelected =
    groups.length > 0 && groups.every((group) => selected.includes(group.id));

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
            <span className={styles.breadcrumbCurrent}>Users Groups</span>
          </li>
        </ol>
      </nav>

      <div className={styles.actionsRow}>
        <button className={styles.primaryButton} onClick={onAddGroup} type="button">
          + Add New User Group
        </button>
        <p className={styles.paginationNote}>No more pages</p>
      </div>

      <div className={styles.tableWrap}>
        <table className={styles.table}>
          <thead>
            <tr>
              <th className={styles.center} scope="col">
                <input
                  aria-label="Select all groups"
                  checked={allSelected}
                  onChange={(event) => {
                    setSelected(event.target.checked ? groups.map((group) => group.id) : []);
                  }}
                  type="checkbox"
                />
              </th>
              <th scope="col">Group</th>
              <th scope="col">Admin Access</th>
              <th scope="col">Tools Access</th>
              <th scope="col"># Of Users</th>
              <th scope="col">Description</th>
              <th className={styles.center} scope="col">
                Actions
              </th>
            </tr>
          </thead>
          <tbody>
            {groups.map((group) => (
              <tr key={group.id}>
                <td className={styles.center}>
                  <input
                    aria-label={`Select ${group.name}`}
                    checked={selected.includes(group.id)}
                    onChange={(event) => {
                      setSelected((current) =>
                        event.target.checked
                          ? [...current, group.id]
                          : current.filter((id) => id !== group.id)
                      );
                    }}
                    type="checkbox"
                  />
                </td>
                <td>{group.name}</td>
                <td>{group.adminAccess ? "Yes" : "No"}</td>
                <td>
                  <ul className={styles.accessList}>
                    {group.toolIds.map((toolId) => (
                      <li key={toolId}>{toolNamesById[toolId] ?? `Tool ${toolId}`}</li>
                    ))}
                  </ul>
                </td>
                <td>{group.usersCount}</td>
                <td>{group.description}</td>
                <td className={styles.center}>
                  <button
                    className={styles.primaryButton}
                    onClick={() => onEditGroup(group.id)}
                    type="button"
                  >
                    ✎ Edit
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </AuthenticatedChrome>
  );
}
