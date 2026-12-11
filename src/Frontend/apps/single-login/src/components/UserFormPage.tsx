import { FormEvent, useEffect, useState } from "react";
import {
  adminUsersProvider,
  generateTemporaryPassword,
  type AdminUsersProvider,
  type AdminUser,
  type UserGroupOption
} from "../auth/admin-fixtures";
import { AuthenticatedChrome } from "./AuthenticatedChrome";
import styles from "./UserFormPage.module.css";

export interface UserFormPageProps {
  displayName: string;
  userId?: number | null;
  notice?: string;
  provider?: AdminUsersProvider;
  onHome: () => void;
  onSystemTables: () => void;
  onUsers: () => void;
  onUserSessions: () => void;
  onSignOut: () => void;
  onProfile: () => void;
  hideProfile?: boolean;
  onSaved: (message: string) => void;
}

type FormTab = "account" | "linkedTools";

export function UserFormPage({
  displayName,
  userId,
  notice,
  provider,
  onHome,
  onSystemTables,
  onUsers,
  onUserSessions,
  onSignOut,
  onProfile,
  hideProfile = false,
  onSaved
}: UserFormPageProps) {
  const [admin] = useState(() => provider ?? adminUsersProvider);
  const [groups, setGroups] = useState<UserGroupOption[]>([]);
  const [loadedUser, setLoadedUser] = useState<AdminUser | null>(null);
  const [activeTab, setActiveTab] = useState<FormTab>("account");
  const [firstName, setFirstName] = useState("");
  const [lastName, setLastName] = useState("");
  const [role, setRole] = useState("");
  const [email, setEmail] = useState("");
  const [phone, setPhone] = useState("");
  const [enabled, setEnabled] = useState(false);
  const [username, setUsername] = useState("");
  const [password, setPassword] = useState("");
  const [changePassword, setChangePassword] = useState(false);
  const [groupId, setGroupId] = useState<number | "">("");
  const [adminAccess, setAdminAccess] = useState(false);
  const [errors, setErrors] = useState<string[]>([]);
  const isEdit = userId != null;

  useEffect(() => {
    let cancelled = false;
    void admin.getUsers().then((snapshot) => {
      if (!cancelled) {
        setGroups(snapshot.groups);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [admin]);

  useEffect(() => {
    if (userId == null) {
      setLoadedUser(null);
      return;
    }

    let cancelled = false;
    void admin.getUser(userId).then((user) => {
      if (cancelled || !user) {
        return;
      }
      setLoadedUser(user);
      setFirstName(user.firstName);
      setLastName(user.lastName);
      setRole(user.role);
      setEmail(user.email);
      setPhone(user.phone);
      setEnabled(user.enabled);
      setUsername(user.username);
      setPassword("");
      setChangePassword(false);
      setGroupId(user.groupId);
      setAdminAccess(user.adminAccess);
    });
    return () => {
      cancelled = true;
    };
  }, [admin, userId]);

  const handleGeneratePassword = () => {
    setPassword(generateTemporaryPassword());
  };

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault();
    const nextErrors: string[] = [];
    if (!firstName.trim()) {
      nextErrors.push("First Name is required.");
    }
    if (!lastName.trim()) {
      nextErrors.push("Last Name is required.");
    }
    if (!email.trim()) {
      nextErrors.push("Email Address is required.");
    }
    if (!isEdit && !username.trim()) {
      nextErrors.push("User Name is required.");
    }
    if (!isEdit && !password.trim()) {
      nextErrors.push("Temporary Password is required.");
    }
    if (isEdit && changePassword && !password.trim()) {
      nextErrors.push("Password is required when changing password.");
    }
    if (groupId === "") {
      nextErrors.push("Group is required.");
    }
    setErrors(nextErrors);
    if (nextErrors.length > 0) {
      return;
    }

    const saved = await admin.saveUser({
      id: userId ?? undefined,
      firstName: firstName.trim(),
      lastName: lastName.trim(),
      role: role.trim(),
      email: email.trim(),
      phone: phone.trim(),
      username: username.trim(),
      groupId: Number(groupId),
      adminAccess,
      enabled,
      temporaryPassword: !isEdit || changePassword ? password : undefined
    });
    onSaved(`User "${saved.firstName} ${saved.lastName}" saved.`);
  };

  const breadcrumbName = isEdit
    ? loadedUser
      ? `${loadedUser.firstName} ${loadedUser.lastName}`.trim() || "Edit User"
      : "Edit User"
    : "New User";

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
            <button className={styles.breadcrumbLink} onClick={onUsers} type="button">
              Users
            </button>
          </li>
          <li>
            <span className={styles.breadcrumbCurrent}>{breadcrumbName}</span>
          </li>
        </ol>
      </nav>

      <div className={styles.buttonRow}>
        <button className={styles.primaryButton} form="user-form" type="submit">
          Save
        </button>
        <button className={styles.neutralButton} onClick={onUsers} type="button">
          Cancel
        </button>
      </div>

      {isEdit && loadedUser ? (
        <section aria-labelledby="current-user-info" className={styles.infoCard}>
          <div className={styles.infoHeader} id="current-user-info">
            Current User Information
          </div>
          <div className={styles.infoBody}>
            <h1 className={styles.infoTitle}>
              {loadedUser.firstName} {loadedUser.lastName}
            </h1>
            <p>
              <strong>Account Status:</strong>{" "}
              <span
                className={
                  loadedUser.enabled ? styles.statusActive : styles.statusInactive
                }
              >
                {loadedUser.enabled ? "Active" : "Inactive"}
              </span>
            </p>
            <p>
              <strong>Last Login:</strong>{" "}
              {loadedUser.lastLogin ? (
                <span className={styles.statusOk}>{loadedUser.lastLogin}</span>
              ) : (
                <span className={styles.statusWarn}>Never logged in</span>
              )}
            </p>
            <p>
              <strong>Lockout Status:</strong>{" "}
              {loadedUser.lockedOut ? (
                <span className={styles.statusWarn}>Locked out</span>
              ) : (
                <span className={styles.statusOk}>🔓 Not locked out</span>
              )}
            </p>
          </div>
        </section>
      ) : null}

      <ul className={styles.tabs}>
        <li>
          <button
            className={`${styles.tabButton} ${
              activeTab === "account" ? styles.tabActive : ""
            }`}
            onClick={() => setActiveTab("account")}
            type="button"
          >
            Account Details
          </button>
        </li>
        {isEdit ? (
          <li>
            <button
              className={`${styles.tabButton} ${
                activeTab === "linkedTools" ? styles.tabActive : ""
              }`}
              onClick={() => setActiveTab("linkedTools")}
              type="button"
            >
              Linked Tools
            </button>
          </li>
        ) : null}
      </ul>

      {activeTab === "account" ? (
        <form className={styles.formGrid} id="user-form" onSubmit={handleSubmit}>
          {errors.length > 0 ? (
            <div role="alert" style={{ gridColumn: "1 / -1" }}>
              {errors.map((error) => (
                <p className={styles.fieldError} key={error}>
                  {error}
                </p>
              ))}
            </div>
          ) : null}

          <div className={styles.column}>
            <div className={styles.field}>
              <label htmlFor="user-first-name">
                First Name<span className={styles.required}>*</span>
              </label>
              <input
                id="user-first-name"
                onChange={(event) => setFirstName(event.target.value)}
                value={firstName}
              />
            </div>
            <div className={styles.field}>
              <label htmlFor="user-last-name">
                Last Name<span className={styles.required}>*</span>
              </label>
              <input
                id="user-last-name"
                onChange={(event) => setLastName(event.target.value)}
                value={lastName}
              />
            </div>
            <div className={styles.field}>
              <label htmlFor="user-role">Role</label>
              <input
                id="user-role"
                onChange={(event) => setRole(event.target.value)}
                value={role}
              />
            </div>
            <div className={styles.field}>
              <label htmlFor="user-email">
                Email Address<span className={styles.required}>*</span>
              </label>
              <input
                id="user-email"
                onChange={(event) => setEmail(event.target.value)}
                value={email}
              />
            </div>
            <div className={styles.field}>
              <label htmlFor="user-phone">Phone Number</label>
              <input
                id="user-phone"
                onChange={(event) => setPhone(event.target.value)}
                value={phone}
              />
            </div>
            <div className={styles.field}>
              <label htmlFor="user-enabled">
                Account Enabled<span className={styles.required}>*</span>
              </label>
              <select
                id="user-enabled"
                onChange={(event) => setEnabled(event.target.value === "1")}
                value={enabled ? "1" : "0"}
              >
                <option value="0">No</option>
                <option value="1">Yes</option>
              </select>
            </div>
          </div>

          <div className={styles.column}>
            <div className={styles.field}>
              <label htmlFor="user-username">
                User Name
                {!isEdit ? <span className={styles.required}>*</span> : null}
              </label>
              <input
                id="user-username"
                onChange={(event) => setUsername(event.target.value)}
                readOnly={isEdit}
                value={username}
              />
            </div>

            <div className={styles.field}>
              {isEdit ? (
                <>
                  <div className={styles.passwordLabelRow}>
                    <label htmlFor="user-password">Change Password</label>
                    {changePassword ? (
                      <span className={styles.required}>*</span>
                    ) : null}
                  </div>
                  <div className={styles.radioRow}>
                    <label>
                      <input
                        checked={changePassword}
                        name="change-password"
                        onChange={() => {
                          setChangePassword(true);
                          setPassword(generateTemporaryPassword());
                        }}
                        type="radio"
                        value="yes"
                      />
                      Yes
                    </label>
                    <label>
                      <input
                        checked={!changePassword}
                        name="change-password"
                        onChange={() => {
                          setChangePassword(false);
                          setPassword("");
                        }}
                        type="radio"
                        value="no"
                      />
                      No
                    </label>
                  </div>
                  <input
                    id="user-password"
                    onChange={(event) => setPassword(event.target.value)}
                    readOnly={!changePassword}
                    value={password}
                  />
                </>
              ) : (
                <>
                  <div className={styles.passwordLabelRow}>
                    <label htmlFor="user-password">
                      Temporary Password<span className={styles.required}>*</span>
                    </label>
                    <button
                      className={styles.generateButton}
                      onClick={handleGeneratePassword}
                      type="button"
                    >
                      🔑 Generate password
                    </button>
                  </div>
                  <input
                    id="user-password"
                    onChange={(event) => setPassword(event.target.value)}
                    readOnly
                    value={password}
                  />
                </>
              )}
            </div>

            <div className={styles.field}>
              <label htmlFor="user-group">
                Group<span className={styles.required}>*</span>
              </label>
              <select
                id="user-group"
                onChange={(event) =>
                  setGroupId(
                    event.target.value === "" ? "" : Number(event.target.value)
                  )
                }
                value={groupId === "" ? "" : String(groupId)}
              >
                <option value="">Select from the list</option>
                {groups.map((group) => (
                  <option key={group.id} value={group.id}>
                    {group.name}
                  </option>
                ))}
              </select>
            </div>
          </div>

          <div className={styles.column}>
            <h2 className={styles.permissionsTitle}>Custom Permissions</h2>
            <div className={`${styles.field} ${styles.permissionsField}`}>
              <label htmlFor="user-admin-access">Admin Access</label>
              <select
                id="user-admin-access"
                onChange={(event) => setAdminAccess(event.target.value === "1")}
                value={adminAccess ? "1" : "0"}
              >
                <option value="0">No</option>
                <option value="1">Yes</option>
              </select>
            </div>
          </div>
        </form>
      ) : (
        <div>
          <div className={styles.linkedToolbar}>
            <button className={styles.primaryButton} type="button">
              Link all tools by Email Address
            </button>
            <button className={styles.neutralButton} type="button">
              Unlink all tools
            </button>
          </div>
          <div className={styles.tableWrap}>
            <table className={styles.table}>
              <thead>
                <tr>
                  <th className={styles.center} scope="col">
                    <input aria-label="Select all tools" type="checkbox" />
                  </th>
                  <th scope="col">Tool</th>
                  <th scope="col">Linked Account</th>
                  <th className={styles.center} scope="col">
                    Actions
                  </th>
                </tr>
              </thead>
              <tbody>
                {(loadedUser?.linkedTools ?? []).map((tool) => (
                  <tr key={tool.siteId}>
                    <td className={styles.center}>
                      <input aria-label={`Select ${tool.name}`} type="checkbox" />
                    </td>
                    <td>{tool.name}</td>
                    <td>
                      {tool.linked
                        ? `User ID ${tool.linked.userId} · ${tool.linked.name} · ${tool.linked.email}`
                        : "—"}
                    </td>
                    <td className={styles.center}>
                      <button className={styles.primaryButton} type="button">
                        {tool.linked ? "Unlink" : "Link by Email Address"}
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </AuthenticatedChrome>
  );
}
