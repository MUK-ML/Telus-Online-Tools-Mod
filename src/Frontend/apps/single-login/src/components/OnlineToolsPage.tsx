import { useEffect, useState } from "react";
import {
  systemEntitiesProvider,
  type OnlineTool,
  type SystemEntitiesProvider
} from "../auth/system-entities-fixtures";
import { AuthenticatedChrome } from "./AuthenticatedChrome";
import styles from "./AdminShared.module.css";

export interface OnlineToolsPageProps {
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
  onAddTool: () => void;
  onEditTool: (id: number) => void;
}

export function OnlineToolsPage({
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
  onAddTool,
  onEditTool
}: OnlineToolsPageProps) {
  const [entities] = useState(() => provider ?? systemEntitiesProvider);
  const [tools, setTools] = useState<OnlineTool[]>([]);
  const [selected, setSelected] = useState<number[]>([]);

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

  const allSelected =
    tools.length > 0 && tools.every((tool) => selected.includes(tool.id));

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
            <span className={styles.breadcrumbCurrent}>Online Tools</span>
          </li>
        </ol>
      </nav>

      <div className={styles.actionsRow}>
        <button className={styles.primaryButton} onClick={onAddTool} type="button">
          + Add New Online Tool
        </button>
        <p className={styles.paginationNote}>No more pages</p>
      </div>

      <div className={styles.tableWrap}>
        <table className={styles.table}>
          <thead>
            <tr>
              <th className={styles.center} scope="col">
                <input
                  aria-label="Select all tools"
                  checked={allSelected}
                  onChange={(event) => {
                    setSelected(event.target.checked ? tools.map((tool) => tool.id) : []);
                  }}
                  type="checkbox"
                />
              </th>
              <th scope="col">Tool</th>
              <th scope="col">Status</th>
              <th scope="col">Linked Users</th>
              <th className={styles.center} scope="col">
                Actions
              </th>
            </tr>
          </thead>
          <tbody>
            {tools.map((tool) => (
              <tr
                className={tool.enabled ? undefined : styles.disabledRow}
                key={tool.id}
              >
                <td className={styles.center}>
                  <input
                    aria-label={`Select ${tool.name}`}
                    checked={selected.includes(tool.id)}
                    onChange={(event) => {
                      setSelected((current) =>
                        event.target.checked
                          ? [...current, tool.id]
                          : current.filter((id) => id !== tool.id)
                      );
                    }}
                    type="checkbox"
                  />
                </td>
                <td>{tool.name}</td>
                <td>{tool.enabled ? "Enabled" : "Disabled"}</td>
                <td>{tool.linkedUsers}</td>
                <td className={styles.center}>
                  <button
                    className={styles.primaryButton}
                    onClick={() => onEditTool(tool.id)}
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
