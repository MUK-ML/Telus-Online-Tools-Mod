import { FormEvent, useEffect, useState } from "react";
import {
  chamberProvider,
  type ChamberProvider
} from "../auth/chamber-fixtures";
import { ChamberChrome } from "./ChamberChrome";
import styles from "./AdminShared.module.css";

export interface UserGroupFormPageProps {
  displayName: string;
  groupId?: number | null;
  notice?: string;
  provider?: ChamberProvider;
  onHome: () => void;
  onSystemTables: () => void;
  onBookings: () => void;
  onUserGroups: () => void;
  onSaved: (message: string) => void;
}

export function UserGroupFormPage({
  displayName,
  groupId,
  notice,
  provider,
  onHome,
  onSystemTables,
  onBookings,
  onUserGroups,
  onSaved
}: UserGroupFormPageProps) {
  const [api] = useState(() => provider ?? chamberProvider);
  const [name, setName] = useState("");
  const [description, setDescription] = useState("");
  const [adminAccess, setAdminAccess] = useState(false);
  const [viewAllBookings, setViewAllBookings] = useState(false);
  const [bookingRestriction1w, setBookingRestriction1w] = useState(false);
  const [error, setError] = useState<string | undefined>();
  const isEdit = groupId != null;

  useEffect(() => {
    if (groupId == null) {
      return;
    }
    let cancelled = false;
    void api.getGroup(groupId).then((group) => {
      if (!cancelled && group) {
        setName(group.name);
        setDescription(group.description);
        setAdminAccess(group.adminAccess);
        setViewAllBookings(group.viewAllBookings);
        setBookingRestriction1w(group.bookingRestriction1w);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [api, groupId]);

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault();
    if (!name.trim() || !description.trim()) {
      setError("User Group Name and Description are required.");
      return;
    }
    setError(undefined);
    const saved = await api.saveGroup({
      id: groupId ?? undefined,
      name: name.trim(),
      description: description.trim(),
      adminAccess,
      viewAllBookings,
      bookingRestriction1w
    });
    onSaved(`User group "${saved.name}" saved.`);
  };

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
            <button
              className={styles.breadcrumbLink}
              onClick={onUserGroups}
              type="button"
            >
              User Group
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
        <button className={styles.primaryButton} form="group-form" type="submit">
          Save
        </button>
        <button className={styles.neutralButton} onClick={onUserGroups} type="button">
          Cancel
        </button>
      </div>

      <form className={styles.formGrid} id="group-form" onSubmit={handleSubmit}>
        {error ? (
          <p className={styles.fieldError} role="alert" style={{ gridColumn: "1 / -1" }}>
            {error}
          </p>
        ) : null}

        <div className={styles.field}>
          <label htmlFor="group-name">
            User Group Name<span className={styles.required}>*</span>
          </label>
          <input
            id="group-name"
            onChange={(event) => setName(event.target.value)}
            value={name}
          />
        </div>

        <div className={`${styles.field} ${styles.span2}`}>
          <label htmlFor="group-description">
            Description<span className={styles.required}>*</span>
          </label>
          <textarea
            id="group-description"
            onChange={(event) => setDescription(event.target.value)}
            rows={6}
            value={description}
          />
        </div>

        <div className={`${styles.permissions} ${styles.span3}`}>
          <h2 className={styles.permissionsTitle}>Special Permissions</h2>
          <div className={styles.formGrid}>
            <div className={styles.field}>
              <label htmlFor="group-admin">
                Admin Access<span className={styles.required}>*</span>
              </label>
              <select
                id="group-admin"
                onChange={(event) => setAdminAccess(event.target.value === "1")}
                value={adminAccess ? "1" : "0"}
              >
                <option value="0">No</option>
                <option value="1">Yes</option>
              </select>
            </div>
            <div className={styles.field}>
              <label htmlFor="group-view-all">
                View All Bookings<span className={styles.required}>*</span>
              </label>
              <select
                id="group-view-all"
                onChange={(event) => setViewAllBookings(event.target.value === "1")}
                value={viewAllBookings ? "1" : "0"}
              >
                <option value="0">No</option>
                <option value="1">Yes</option>
              </select>
            </div>
            <div className={styles.field}>
              <label htmlFor="group-restriction">
                Booking Restrction - 1 Week<span className={styles.required}>*</span>
              </label>
              <select
                id="group-restriction"
                onChange={(event) =>
                  setBookingRestriction1w(event.target.value === "1")
                }
                value={bookingRestriction1w ? "1" : "0"}
              >
                <option value="0">No</option>
                <option value="1">Yes</option>
              </select>
            </div>
          </div>
        </div>
      </form>
    </ChamberChrome>
  );
}
