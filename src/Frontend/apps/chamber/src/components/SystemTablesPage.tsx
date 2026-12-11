import { useEffect, useState } from "react";
import {
  chamberProvider,
  type ChamberProvider
} from "../auth/chamber-fixtures";
import { ChamberChrome } from "./ChamberChrome";
import styles from "./AdminShared.module.css";

export interface SystemTablesPageProps {
  displayName: string;
  notice?: string;
  provider?: ChamberProvider;
  onHome: () => void;
  onSystemTables: () => void;
  onBookings: () => void;
  onUserGroups: () => void;
}

export function SystemTablesPage({
  displayName,
  notice,
  provider,
  onHome,
  onSystemTables,
  onBookings,
  onUserGroups,
}: SystemTablesPageProps) {
  const [api] = useState(() => provider ?? chamberProvider);
  const [bookingCount, setBookingCount] = useState(0);
  const [groupCount, setGroupCount] = useState(0);
  const [tentativeCount, setTentativeCount] = useState(0);

  useEffect(() => {
    let cancelled = false;
    void Promise.all([api.listBookings(), api.listGroups()]).then(
      ([bookings, groups]) => {
        if (cancelled) {
          return;
        }
        setBookingCount(bookings.filter((booking) => booking.status !== "cancelled").length);
        setTentativeCount(
          bookings.filter((booking) => booking.status === "tentative").length
        );
        setGroupCount(groups.length);
      }
    );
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
            <span className={styles.breadcrumbCurrent}>System Tables</span>
          </li>
        </ol>
      </nav>

      <div className={styles.hubGrid}>
        <div className={styles.hubCard}>
          <button onClick={onBookings} type="button">
            Bookings
          </button>
          <p>
            {bookingCount} total · {tentativeCount} tentative
          </p>
        </div>
        <div className={styles.hubCard}>
          <button onClick={onUserGroups} type="button">
            User Group
          </button>
          <p>{groupCount} groups</p>
        </div>
      </div>
    </ChamberChrome>
  );
}
