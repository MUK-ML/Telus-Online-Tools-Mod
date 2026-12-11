import { FormEvent, useEffect, useMemo, useState } from "react";
import {
  adminUsersProvider,
  type AdminUser,
  type AdminUsersProvider,
  type UserGroupOption
} from "../auth/admin-fixtures";
import { AuthenticatedChrome } from "./AuthenticatedChrome";
import styles from "./UsersPage.module.css";

export type UsersSortKey = "firstName" | "lastName" | "groupName";

export interface UsersPageProps {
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
  onAddUser: () => void;
  onEditUser: (id: number) => void;
}

export function UsersPage({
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
  onAddUser,
  onEditUser
}: UsersPageProps) {
  const [admin] = useState(() => provider ?? adminUsersProvider);
  const [groups, setGroups] = useState<UserGroupOption[]>([]);
  const [users, setUsers] = useState<AdminUser[]>([]);
  const [groupFilter, setGroupFilter] = useState(0);
  const [appliedGroupFilter, setAppliedGroupFilter] = useState(0);
  const [searchTerm, setSearchTerm] = useState("");
  const [appliedSearch, setAppliedSearch] = useState("");
  const [sortKey, setSortKey] = useState<UsersSortKey>("firstName");
  const [sortAsc, setSortAsc] = useState(true);
  const [selected, setSelected] = useState<number[]>([]);
  const [localNotice, setLocalNotice] = useState<string | undefined>();

  useEffect(() => {
    let cancelled = false;
    void admin.getUsers().then((snapshot) => {
      if (!cancelled) {
        setGroups(snapshot.groups);
        setUsers(snapshot.users);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [admin]);

  const visibleUsers = useMemo(() => {
    const query = appliedSearch.trim().toLowerCase();
    const filtered = users.filter((user) => {
      if (appliedGroupFilter !== 0 && user.groupId !== appliedGroupFilter) {
        return false;
      }

      if (!query) {
        return true;
      }

      const haystack = `${user.firstName} ${user.lastName} ${user.groupName}`.toLowerCase();
      return haystack.includes(query);
    });

    return [...filtered].sort((left, right) => {
      const leftValue = left[sortKey].toLowerCase();
      const rightValue = right[sortKey].toLowerCase();
      if (leftValue < rightValue) {
        return sortAsc ? -1 : 1;
      }
      if (leftValue > rightValue) {
        return sortAsc ? 1 : -1;
      }
      return 0;
    });
  }, [users, appliedGroupFilter, appliedSearch, sortKey, sortAsc]);

  const allVisibleSelected =
    visibleUsers.length > 0 &&
    visibleUsers.every((user) => selected.includes(user.id));

  const toggleSort = (key: UsersSortKey) => {
    if (sortKey === key) {
      setSortAsc((current) => !current);
      return;
    }
    setSortKey(key);
    setSortAsc(true);
  };

  const handleFilter = (event: FormEvent) => {
    event.preventDefault();
    setAppliedGroupFilter(groupFilter);
  };

  const handleSearch = (event: FormEvent) => {
    event.preventDefault();
    if (!/^[a-zA-Z0-9 ]*$/.test(searchTerm)) {
      setSearchTerm("");
      setLocalNotice(
        "Invalid search string. Only alphanumeric characters and spaces are allowed."
      );
      return;
    }
    setLocalNotice(undefined);
    setAppliedSearch(searchTerm);
  };

  return (
    <AuthenticatedChrome
      activeNav="admin"
      displayName={displayName}
      hideProfile={hideProfile}
      notice={notice ?? localNotice}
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
            <button className={styles.breadcrumbLink} onClick={onUsers} type="button">
              Users
            </button>
          </li>
        </ol>
      </nav>

      <div className={styles.toolbar}>
        <form className={styles.filterForm} onSubmit={handleFilter}>
          <label htmlFor="filter-group">Group</label>
          <select
            id="filter-group"
            onChange={(event) => setGroupFilter(Number(event.target.value))}
            value={groupFilter}
          >
            <option value={0}>All Groups</option>
            {groups.map((group) => (
              <option key={group.id} value={group.id}>
                {group.name}
              </option>
            ))}
          </select>
          <button className={styles.secondaryButton} type="submit">
            Filter
          </button>
        </form>

        <form className={styles.searchForm} onSubmit={handleSearch}>
          <span aria-hidden="true" className={styles.searchIcon}>
            🔍
          </span>
          <input
            aria-label="Search term"
            onChange={(event) => setSearchTerm(event.target.value)}
            placeholder="Search term"
            type="search"
            value={searchTerm}
          />
          <button className={styles.secondaryButton} type="submit">
            Search
          </button>
        </form>
      </div>

      <div className={styles.actionsRow}>
        <button className={styles.primaryButton} onClick={onAddUser} type="button">
          + Add New User
        </button>
        <p className={styles.paginationNote}>No more pages</p>
      </div>

      <div className={styles.tableWrap}>
        <table className={styles.table}>
          <thead>
            <tr>
              <th className={styles.center} scope="col">
                <input
                  aria-label="Select all users"
                  checked={allVisibleSelected}
                  onChange={(event) => {
                    if (event.target.checked) {
                      setSelected(visibleUsers.map((user) => user.id));
                    } else {
                      setSelected([]);
                    }
                  }}
                  type="checkbox"
                />
              </th>
              <th scope="col">
                <button
                  className={styles.sortButton}
                  onClick={() => toggleSort("firstName")}
                  type="button"
                >
                  First Name {sortKey === "firstName" ? (sortAsc ? "▲" : "▼") : "↕"}
                </button>
              </th>
              <th scope="col">
                <button
                  className={styles.sortButton}
                  onClick={() => toggleSort("lastName")}
                  type="button"
                >
                  Last Name {sortKey === "lastName" ? (sortAsc ? "▲" : "▼") : "↕"}
                </button>
              </th>
              <th scope="col">
                <button
                  className={styles.sortButton}
                  onClick={() => toggleSort("groupName")}
                  type="button"
                >
                  Group {sortKey === "groupName" ? (sortAsc ? "▲" : "▼") : "↕"}
                </button>
              </th>
              <th scope="col">Custom Access</th>
              <th className={styles.center} scope="col">
                Actions
              </th>
            </tr>
          </thead>
          <tbody>
            {visibleUsers.length === 0 ? (
              <tr>
                <td className={styles.empty} colSpan={6}>
                  Click on the &quot;Add New User&quot; button above to create a new User
                </td>
              </tr>
            ) : (
              visibleUsers.map((user) => (
                <tr key={user.id}>
                  <td className={styles.center}>
                    <input
                      aria-label={`Select ${user.firstName} ${user.lastName}`}
                      checked={selected.includes(user.id)}
                      onChange={(event) => {
                        setSelected((current) =>
                          event.target.checked
                            ? [...current, user.id]
                            : current.filter((id) => id !== user.id)
                        );
                      }}
                      type="checkbox"
                    />
                  </td>
                  <td>{user.firstName}</td>
                  <td>{user.lastName}</td>
                  <td>{user.groupName}</td>
                  <td>
                    {user.adminAccess ? (
                      <ul className={styles.accessList}>
                        <li>Admin Access</li>
                      </ul>
                    ) : null}
                  </td>
                  <td className={styles.center}>
                    <button
                      className={styles.primaryButton}
                      onClick={() => onEditUser(user.id)}
                      type="button"
                    >
                      ✎ Edit
                    </button>
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </AuthenticatedChrome>
  );
}
