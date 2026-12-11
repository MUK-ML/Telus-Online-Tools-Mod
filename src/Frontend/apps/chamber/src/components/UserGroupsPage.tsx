import { useEffect, useState } from "react";
import {
  chamberProvider,
  type ChamberProvider,
  type UserGroup
} from "../auth/chamber-fixtures";
import { ChamberChrome } from "./ChamberChrome";
import styles from "./AdminShared.module.css";

export interface UserGroupsPageProps {
  displayName: string;
  notice?: string;
  provider?: ChamberProvider;
  onHome: () => void;
  onSystemTables: () => void;
  onBookings: () => void;
  onUserGroups: () => void;
  onAddGroup: () => void;
  onEditGroup: (id: number) => void;
}

export function UserGroupsPage({
  displayName,
  notice,
  provider,
  onHome,
  onSystemTables,
  onBookings,
  onUserGroups,
  onAddGroup,
  onEditGroup
}: UserGroupsPageProps) {
  const [api] = useState(() => provider ?? chamberProvider);
  const [groups, setGroups] = useState<UserGroup[]>([]);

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

  return (
    <ChamberChrome
      activeNav="admin"
      notice={notice}
      onBookings={onBookings}
      onHome={onHome}
      onSystemTables={onSystemTables}
      onUserGroups={onUserGroups}
    >
      <nav aria-label="Breadcrumb" className={styles.breadcrumb}>
        <ol>
          <li>
            <button className={styles.breadcrumbLink} onClick={onHome} type="button">
              Home
            </button>
          </li>
          <li>Admin Panel</li>
          <li>
            <button
              className={styles.breadcrumbLink}
              onClick={onSystemTables}
              type="button"
            >
              System Tables
            </button>
          </li>
          <li>
            <span className={styles.breadcrumbCurrent}>User Group</span>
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
              <th>Group Name</th>
              <th>Description</th>
              <th>Permissions</th>
              <th># of Users</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            {groups.map((group) => (
              <tr key={group.id}>
                <td>{group.name}</td>
                <td>{group.description}</td>
                <td>
                  <ul className={styles.accessList}>
                    {group.adminAccess ? <li>Admin Access</li> : null}
                    {group.viewAllBookings ? <li>View All Bookings</li> : null}
                    {group.bookingRestriction1w ? (
                      <li>Booking Restriction - 1 Week</li>
                    ) : null}
                  </ul>
                </td>
                <td>{group.userCount}</td>
                <td>
                  <button
                    className={styles.primaryButton}
                    onClick={() => onEditGroup(group.id)}
                    type="button"
                  >
                    ⚙ Edit
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </ChamberChrome>
  );
}
