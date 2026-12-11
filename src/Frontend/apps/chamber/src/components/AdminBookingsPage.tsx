import { FormEvent, useEffect, useMemo, useState } from "react";
import {
  chamberProvider,
  durationHours,
  formatHour,
  type Booking,
  type ChamberProvider
} from "../auth/chamber-fixtures";
import { ChamberChrome } from "./ChamberChrome";
import styles from "./AdminShared.module.css";

export interface AdminBookingsPageProps {
  displayName: string;
  notice?: string;
  provider?: ChamberProvider;
  onHome: () => void;
  onSystemTables: () => void;
  onBookings: () => void;
  onUserGroups: () => void;
  onEditBooking: (id: number) => void;
}

export function AdminBookingsPage({
  displayName,
  notice,
  provider,
  onHome,
  onSystemTables,
  onBookings,
  onUserGroups,
  onEditBooking
}: AdminBookingsPageProps) {
  const [api] = useState(() => provider ?? chamberProvider);
  const [bookings, setBookings] = useState<Booking[]>([]);
  const [status, setStatus] = useState("all");
  const [bookedBy, setBookedBy] = useState("all");
  const [appliedStatus, setAppliedStatus] = useState("all");
  const [appliedBookedBy, setAppliedBookedBy] = useState("all");

  useEffect(() => {
    let cancelled = false;
    void api.listBookings().then((rows) => {
      if (!cancelled) {
        setBookings(rows);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [api]);

  const bookedByOptions = useMemo(
    () => [...new Set(bookings.map((booking) => booking.bookedBy))],
    [bookings]
  );

  const visible = useMemo(
    () =>
      bookings.filter((booking) => {
        if (appliedStatus !== "all" && booking.status !== appliedStatus) {
          return false;
        }
        if (appliedBookedBy !== "all" && booking.bookedBy !== appliedBookedBy) {
          return false;
        }
        return booking.status !== "cancelled";
      }),
    [bookings, appliedStatus, appliedBookedBy]
  );

  const handleFilter = (event: FormEvent) => {
    event.preventDefault();
    setAppliedStatus(status);
    setAppliedBookedBy(bookedBy);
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
            <span className={styles.breadcrumbCurrent}>Bookings</span>
          </li>
        </ol>
      </nav>

      <form className={styles.filterRow} onSubmit={handleFilter}>
        <label htmlFor="filter-status">Status</label>
        <select
          id="filter-status"
          onChange={(event) => setStatus(event.target.value)}
          value={status}
        >
          <option value="all">All</option>
          <option value="confirmed">Confirmed</option>
          <option value="tentative">Tentative</option>
        </select>

        <label htmlFor="filter-booked-by">Booked By</label>
        <select
          id="filter-booked-by"
          onChange={(event) => setBookedBy(event.target.value)}
          value={bookedBy}
        >
          <option value="all">All</option>
          {bookedByOptions.map((name) => (
            <option key={name} value={name}>
              {name}
            </option>
          ))}
        </select>

        <label htmlFor="filter-range">Date Range</label>
        <select defaultValue="all" id="filter-range">
          <option value="all">All</option>
        </select>
        <input aria-label="From date" type="date" />
        <span>To</span>
        <input aria-label="To date" type="date" />
        <button className={styles.primaryButton} type="submit">
          Filter
        </button>
        <span className={styles.paginationNote}>No more pages</span>
      </form>

      <div className={styles.tableWrap}>
        <table className={styles.table}>
          <thead>
            <tr>
              <th>ID</th>
              <th>Chamber</th>
              <th>Date</th>
              <th>Start</th>
              <th>End</th>
              <th>Duration</th>
              <th>Tester</th>
              <th>Phone #</th>
              <th>Booked By</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            {visible.map((booking) => (
              <tr key={booking.id}>
                <td>{booking.id}</td>
                <td>{booking.chamberId}</td>
                <td>{booking.date}</td>
                <td>{formatHour(booking.startHour)}</td>
                <td>{formatHour(booking.endHour)}</td>
                <td>{durationHours(booking.startHour, booking.endHour)}</td>
                <td>{booking.tester}</td>
                <td>{booking.phone}</td>
                <td>{booking.bookedBy}</td>
                <td>
                  <span
                    className={
                      booking.status === "confirmed"
                        ? styles.statusConfirmed
                        : styles.statusTentative
                    }
                  >
                    {booking.status === "confirmed" ? "Confirmed" : "Tentative"}
                  </span>
                </td>
                <td>
                  <button
                    className={styles.primaryButton}
                    onClick={() => onEditBooking(booking.id)}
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
