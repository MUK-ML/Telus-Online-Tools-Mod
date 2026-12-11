import { useEffect, useState } from "react";
import {
  itProvider,
  type ItProvider,
  type ItUser,
  type ItView
} from "../auth/it-fixtures";
import { AdminSubNav } from "./AdminSubNav";
import { ItChrome } from "./ItChrome";
import styles from "./AdminShared.module.css";

export interface UsersPageProps {
  displayName: string;
  notice?: string;
  provider?: ItProvider;
  onHome: () => void;
  onNavigate: (view: ItView) => void;
  onNotice?: (message: string | undefined) => void;
}

export function UsersPage({
  displayName,
  notice,
  provider,
  onHome,
  onNavigate,
  onNotice
}: UsersPageProps) {
  const [api] = useState(() => provider ?? itProvider);
  const [users, setUsers] = useState<ItUser[]>([]);
  const [reloadToken, setReloadToken] = useState(0);

  useEffect(() => {
    let cancelled = false;
    void api.listUsers().then((rows) => {
      if (!cancelled) {
        setUsers(rows);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [api, reloadToken]);

  const handleDelete = async (user: ItUser) => {
    if (user.id === 1) {
      onNotice?.("Power user can NOT be deleted from the system.");
      return;
    }
    await api.deleteUser(user.id);
    onNotice?.(`User ${user.username} deleted from the system.`);
    setReloadToken((current) => current + 1);
  };

  return (
    <ItChrome
      activeMenu="users"
      displayName={displayName}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
    >
      <AdminSubNav
        active="users"
        addLabel="Add new user"
        onAdd={() => onNavigate("addUser")}
        onNavigate={onNavigate}
        rowCount={users.length}
      />

      <div className={styles.tableWrap}>
        <table className={styles.table}>
          <thead>
            <tr>
              <th scope="col">Username</th>
              <th scope="col">Full Name</th>
              <th scope="col">Group</th>
              <th scope="col">Enabled</th>
              <th scope="col">Created Issues</th>
              <th className={styles.center} scope="col">
                Edit
              </th>
              <th className={styles.center} scope="col">
                Delete
              </th>
            </tr>
          </thead>
          <tbody>
            {users.length === 0 ? (
              <tr>
                <td className={styles.empty} colSpan={7}>
                  NO RECORDS FOUND
                </td>
              </tr>
            ) : (
              users.map((user) => (
                <tr key={user.id}>
                  <td>{user.username}</td>
                  <td>
                    {user.firstName} {user.lastName}
                  </td>
                  <td>{user.groupName}</td>
                  <td>{user.enabled ? "Yes" : "No"}</td>
                  <td>{user.createdIssues}</td>
                  <td className={styles.center}>
                    <button
                      aria-label={`Edit user ${user.username}`}
                      className={styles.iconButton}
                      onClick={() =>
                        onNotice?.(
                          `Edit user ${user.firstName} ${user.lastName} (mock).`
                        )
                      }
                      type="button"
                    >
                      ✎
                    </button>
                  </td>
                  <td className={styles.center}>
                    <button
                      aria-label={`Delete user ${user.username}`}
                      className={styles.deleteButton}
                      onClick={() => void handleDelete(user)}
                      type="button"
                    >
                      ✕
                    </button>
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </ItChrome>
  );
}
