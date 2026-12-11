import { useEffect, useState } from "react";
import {
  createAdminUsersProvider,
  formatSessionTime,
  getToolColor,
  isRecentSession,
  type AdminUsersProvider,
  type ToolSessionSummary,
  type UserSessionRow
} from "../auth/admin-fixtures";
import { AuthenticatedChrome } from "./AuthenticatedChrome";
import styles from "./UserSessionsPage.module.css";

export interface UserSessionsPageProps {
  displayName: string;
  notice?: string;
  provider?: AdminUsersProvider;
  onHome: () => void;
  onSystemTables: () => void;
  onUsers: () => void;
  onUserSessions: () => void;
  onSignOut: () => void;
  onProfile: () => void;
  hideProfile?: boolean;
}

export function UserSessionsPage({
  displayName,
  notice,
  provider,
  onHome,
  onSystemTables,
  onUsers,
  onUserSessions,
  onSignOut,
  onProfile,
  hideProfile = false
}: UserSessionsPageProps) {
  const [admin] = useState(() => provider ?? createAdminUsersProvider());
  const [summaries, setSummaries] = useState<ToolSessionSummary[]>([]);
  const [sessions, setSessions] = useState<UserSessionRow[]>([]);

  useEffect(() => {
    let cancelled = false;
    void admin.getUserSessions().then((snapshot) => {
      if (!cancelled) {
        setSummaries(snapshot.summaries);
        setSessions(snapshot.sessions);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [admin]);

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
            <button
              className={styles.breadcrumbLink}
              onClick={onUserSessions}
              type="button"
            >
              Users Sessions
            </button>
          </li>
        </ol>
      </nav>

      <p className={styles.total}>
        Total number of sessions: <strong>{sessions.length}</strong>
      </p>

      <div className={styles.summaryWrap}>
        <table className={styles.table}>
          <thead>
            <tr>
              <th scope="col">Tool Name</th>
              <th scope="col">Session Count</th>
              <th scope="col">Active Sessions (1 Hour)</th>
            </tr>
          </thead>
          <tbody>
            {summaries.map((row) => (
              <tr key={row.toolName}>
                <td style={{ color: getToolColor(row.toolName), fontWeight: 700 }}>
                  {row.toolName}
                </td>
                <td>{row.sessionCount}</td>
                <td>{row.activeSessions}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <div className={styles.detailWrap}>
        <table className={styles.table}>
          <thead>
            <tr>
              <th scope="col">Tool</th>
              <th scope="col">User ID</th>
              <th scope="col">User Name</th>
              <th scope="col">User Group</th>
              <th scope="col">Last Activity Time</th>
            </tr>
          </thead>
          <tbody>
            {sessions.length === 0 ? (
              <tr>
                <td className={styles.empty} colSpan={5}>
                  No user sessions found
                </td>
              </tr>
            ) : (
              sessions.map((row, index) => {
                const recent = isRecentSession(row.lastActivityTime);
                return (
                  <tr key={`${row.toolName}-${row.userId}-${index}`}>
                    <td
                      style={{ color: getToolColor(row.toolName), fontWeight: 700 }}
                    >
                      {row.toolName}
                    </td>
                    <td>{row.userId}</td>
                    <td>{row.userName}</td>
                    <td>{row.userGroup}</td>
                    <td className={recent ? styles.recentActivity : undefined}>
                      {formatSessionTime(row.lastActivityTime)}
                    </td>
                  </tr>
                );
              })
            )}
          </tbody>
        </table>
      </div>
    </AuthenticatedChrome>
  );
}
