import type { ItView } from "../auth/it-fixtures";
import styles from "./AdminShared.module.css";

export interface AdminSubNavProps {
  active: "systemTables" | "users" | "groups";
  addLabel?: string;
  rowCount?: number;
  onAdd?: () => void;
  onNavigate: (view: ItView) => void;
}

export function AdminSubNav({
  active,
  addLabel,
  rowCount,
  onAdd,
  onNavigate
}: AdminSubNavProps) {
  return (
    <div className={styles.adminBar}>
      {addLabel && onAdd ? (
        <button className={styles.addLink} onClick={onAdd} type="button">
          <span aria-hidden="true">＋</span> {addLabel}
        </button>
      ) : null}
      <button
        className={
          active === "systemTables" ? styles.navActive : styles.navLink
        }
        onClick={() => onNavigate("systemTables")}
        type="button"
      >
        System Tables
      </button>
      <button
        className={active === "users" ? styles.navActive : styles.navLink}
        onClick={() => onNavigate("users")}
        type="button"
      >
        Users
      </button>
      <button
        className={active === "groups" ? styles.navActive : styles.navLink}
        onClick={() => onNavigate("groups")}
        type="button"
      >
        Groups
      </button>
      {typeof rowCount === "number" ? (
        <span className={styles.rowCount}>{rowCount} rows | 1</span>
      ) : null}
    </div>
  );
}
