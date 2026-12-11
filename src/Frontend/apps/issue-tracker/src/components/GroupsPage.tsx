import { useEffect, useState } from "react";
import {
  itProvider,
  type ItGroup,
  type ItProvider,
  type ItView
} from "../auth/it-fixtures";
import { AdminSubNav } from "./AdminSubNav";
import { ItChrome } from "./ItChrome";
import styles from "./AdminShared.module.css";

export interface GroupsPageProps {
  displayName: string;
  notice?: string;
  provider?: ItProvider;
  onHome: () => void;
  onNavigate: (view: ItView) => void;
  onNotice?: (message: string | undefined) => void;
}

export function GroupsPage({
  displayName,
  notice,
  provider,
  onHome,
  onNavigate,
  onNotice
}: GroupsPageProps) {
  const [api] = useState(() => provider ?? itProvider);
  const [groups, setGroups] = useState<ItGroup[]>([]);
  const [reloadToken, setReloadToken] = useState(0);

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
  }, [api, reloadToken]);

  const handleDelete = async (group: ItGroup) => {
    try {
      await api.deleteGroup(group.id);
      onNotice?.(`Group ${group.name} deleted successfully`);
      setReloadToken((current) => current + 1);
    } catch (error) {
      onNotice?.(
        error instanceof Error ? error.message : "Unable to delete group."
      );
    }
  };

  return (
    <ItChrome
      activeMenu="groups"
      displayName={displayName}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
    >
      <AdminSubNav
        active="groups"
        addLabel="Add new group"
        onAdd={() => onNavigate("addGroup")}
        onNavigate={onNavigate}
        rowCount={groups.length}
      />

      <div className={styles.tableWrap}>
        <table className={styles.table}>
          <thead>
            <tr>
              <th scope="col">Group Name</th>
              <th scope="col">Available Modules</th>
              <th scope="col">Primes Group</th>
              <th className={styles.center} scope="col">
                Edit
              </th>
              <th className={styles.center} scope="col">
                Delete
              </th>
            </tr>
          </thead>
          <tbody>
            {groups.map((group) => (
              <tr key={group.id}>
                <td>{group.name}</td>
                <td>
                  <button
                    className={styles.linkButton}
                    onClick={() =>
                      onNotice?.(
                        `${group.name} modules: ${group.modules.join(", ") || "No modules added"}`
                      )
                    }
                    type="button"
                  >
                    View Module Access
                  </button>
                </td>
                <td>{group.primesGroup ? "Yes" : "No"}</td>
                <td className={styles.center}>
                  <button
                    aria-label={`Edit group ${group.name}`}
                    className={styles.iconButton}
                    onClick={() => onNotice?.(`Modify group ${group.name} (mock).`)}
                    type="button"
                  >
                    ✎
                  </button>
                </td>
                <td className={styles.center}>
                  <button
                    aria-label={`Delete group ${group.name}`}
                    className={styles.deleteButton}
                    onClick={() => void handleDelete(group)}
                    type="button"
                  >
                    ✕
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </ItChrome>
  );
}
