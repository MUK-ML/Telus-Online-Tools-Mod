import { FormEvent, useEffect, useState } from "react";
import {
  CHAMBERS,
  HOURS,
  chamberProvider,
  formatHour,
  type ChamberProvider
} from "../auth/chamber-fixtures";
import { ChamberChrome } from "./ChamberChrome";
import styles from "./AdminShared.module.css";

export interface BookingFormPageProps {
  displayName: string;
  bookingId: number;
  notice?: string;
  provider?: ChamberProvider;
  onHome: () => void;
  onSystemTables: () => void;
  onBookings: () => void;
  onUserGroups: () => void;
  onSaved: (message: string) => void;
}

export function BookingFormPage({
  displayName,
  bookingId,
  notice,
  provider,
  onHome,
  onSystemTables,
  onBookings,
  onUserGroups,
  onSaved
}: BookingFormPageProps) {
  const [api] = useState(() => provider ?? chamberProvider);
  const [date, setDate] = useState("");
  const [startHour, setStartHour] = useState(9);
  const [endHour, setEndHour] = useState(11);
  const [chamberId, setChamberId] = useState(1);
  const [tester, setTester] = useState("");
  const [phone, setPhone] = useState("");
  const [status, setStatus] = useState<"tentative" | "confirmed">("confirmed");
  const [bookedBy, setBookedBy] = useState("");
  const [adminComment, setAdminComment] = useState("");
  const [history, setHistory] = useState<string[]>([]);
  const [comment, setComment] = useState("");

  useEffect(() => {
    let cancelled = false;
    void api.getBooking(bookingId).then((booking) => {
      if (!cancelled && booking) {
        setDate(booking.date);
        setStartHour(booking.startHour);
        setEndHour(booking.endHour);
        setChamberId(booking.chamberId);
        setTester(booking.tester);
        setPhone(booking.phone);
        setStatus(booking.status === "tentative" ? "tentative" : "confirmed");
        setBookedBy(booking.bookedBy);
        setComment(booking.comment);
        setHistory(booking.history);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [api, bookingId]);

  const handleSave = async (event: FormEvent, email = false) => {
    event.preventDefault();
    const saved = await api.saveBooking({
      id: bookingId,
      date,
      startHour,
      endHour,
      chamberId,
      tester,
      phone,
      bookedBy,
      status,
      comment,
      adminComment
    });
    onSaved(
      email
        ? `Booking #${saved.id} saved and email queued.`
        : `Booking #${saved.id} saved.`
    );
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
            <button className={styles.breadcrumbLink} onClick={onBookings} type="button">
              Bookings
            </button>
          </li>
          <li>
            <span className={styles.breadcrumbCurrent}>#{bookingId}</span>
          </li>
        </ol>
      </nav>

      <div className={styles.buttonRow}>
        <button
          className={styles.primaryButton}
          onClick={(event) => void handleSave(event, false)}
          type="button"
        >
          Save
        </button>
        <button
          className={styles.tealButton}
          onClick={(event) => void handleSave(event, true)}
          type="button"
        >
          ✉ Save & Email
        </button>
        <button className={styles.neutralButton} onClick={onBookings} type="button">
          Cancel
        </button>
      </div>

      <div className={styles.card}>
        <div className={styles.cardHeader}>Booking Details</div>
        <div className={styles.cardBody}>
          <div className={styles.formGrid}>
            <div className={styles.field}>
              <label htmlFor="bk-date">
                Date<span className={styles.required}>*</span>
              </label>
              <input
                id="bk-date"
                onChange={(event) => setDate(event.target.value)}
                type="date"
                value={date}
              />
            </div>
            <div className={styles.field}>
              <label htmlFor="bk-start">
                Start<span className={styles.required}>*</span>
              </label>
              <select
                id="bk-start"
                onChange={(event) => setStartHour(Number(event.target.value))}
                value={startHour}
              >
                {HOURS.map((hour) => (
                  <option key={hour} value={hour}>
                    {formatHour(hour)}
                  </option>
                ))}
              </select>
            </div>
            <div className={styles.field}>
              <label htmlFor="bk-end">
                End<span className={styles.required}>*</span>
              </label>
              <select
                id="bk-end"
                onChange={(event) => setEndHour(Number(event.target.value))}
                value={endHour}
              >
                {HOURS.filter((hour) => hour > startHour)
                  .concat(17)
                  .map((hour) => (
                    <option key={hour} value={hour}>
                      {formatHour(hour)}
                    </option>
                  ))}
              </select>
            </div>

            <div className={styles.field}>
              <label htmlFor="bk-chamber">
                Chamber<span className={styles.required}>*</span>
              </label>
              <select
                id="bk-chamber"
                onChange={(event) => setChamberId(Number(event.target.value))}
                value={chamberId}
              >
                {CHAMBERS.map((chamber) => (
                  <option key={chamber.id} value={chamber.id}>
                    {chamber.id}
                  </option>
                ))}
              </select>
            </div>
            <div className={styles.field}>
              <label htmlFor="bk-tester">Tester</label>
              <input
                id="bk-tester"
                onChange={(event) => setTester(event.target.value)}
                value={tester}
              />
            </div>
            <div className={styles.field}>
              <label htmlFor="bk-phone">Phone #</label>
              <input
                id="bk-phone"
                onChange={(event) => setPhone(event.target.value)}
                placeholder="Tester phone #"
                value={phone}
              />
            </div>

            <div className={styles.field}>
              <label htmlFor="bk-status">
                Status<span className={styles.required}>*</span>
              </label>
              <select
                id="bk-status"
                onChange={(event) =>
                  setStatus(event.target.value as "tentative" | "confirmed")
                }
                value={status}
              >
                <option value="tentative">Tentative</option>
                <option value="confirmed">Confirmed</option>
              </select>
            </div>
            <div className={styles.bookedBy}>Booked By: {bookedBy}</div>

            <div className={`${styles.field} ${styles.span3}`}>
              <label htmlFor="bk-admin-comment">Admin Comment</label>
              <textarea
                id="bk-admin-comment"
                onChange={(event) => setAdminComment(event.target.value)}
                value={adminComment}
              />
            </div>
          </div>
        </div>
      </div>

      <section className={styles.card} style={{ marginTop: "1rem" }}>
        <div className={styles.cardHeader}>Past Comments</div>
        <div className={styles.cardBody}>
          {history.length === 0 ? (
            <p>No past comments.</p>
          ) : (
            history.map((entry) => <p key={entry}>{entry}</p>)
          )}
        </div>
      </section>
    </ChamberChrome>
  );
}
