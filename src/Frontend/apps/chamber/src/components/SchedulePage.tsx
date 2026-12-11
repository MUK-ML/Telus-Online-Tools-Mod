import { FormEvent, Fragment, useEffect, useMemo, useState } from "react";
import {
  CHAMBERS,
  CHAMBER_SUBLABEL,
  CHAMBER_USERS,
  HOURS,
  addDays,
  cellStatusFor,
  chamberProvider,
  formatDisplayDate,
  formatHour,
  toIsoDate,
  type Booking,
  type ChamberProvider,
  type DraftBooking
} from "../auth/chamber-fixtures";
import { ChamberChrome } from "./ChamberChrome";
import styles from "./SchedulePage.module.css";

export type BookingsTab = "add" | "upcoming" | "past" | "admin";

export interface SchedulePageProps {
  displayName: string;
  notice?: string;
  provider?: ChamberProvider;
  onHome: () => void;
  onSystemTables: () => void;
  onBookings: () => void;
  onUserGroups: () => void;
  onEditBooking: (id: number) => void;
  onNotice?: (message: string | undefined) => void;
}

export function SchedulePage({
  displayName,
  notice,
  provider,
  onHome,
  onSystemTables,
  onBookings,
  onUserGroups,
  onEditBooking,
  onNotice
}: SchedulePageProps) {
  const [api] = useState(() => provider ?? chamberProvider);
  const [bookings, setBookings] = useState<Booking[]>([]);
  const [selectedDate, setSelectedDate] = useState("2026-12-02");
  const [tab, setTab] = useState<BookingsTab>("upcoming");
  const [expandedId, setExpandedId] = useState<number | null>(null);
  const [drafts, setDrafts] = useState<DraftBooking[]>([]);
  const [date, setDate] = useState("");
  const [chamberId, setChamberId] = useState(1);
  const [startHour, setStartHour] = useState(8);
  const [endHour, setEndHour] = useState(9);
  const [tester, setTester] = useState("");
  const [phone, setPhone] = useState("");
  const [bookedBy, setBookedBy] = useState(displayName);
  const [comment, setComment] = useState("");

  const reload = async () => {
    setBookings(await api.listBookings());
  };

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

  const todayIso = toIsoDate(new Date(2026, 11, 2));

  const upcoming = useMemo(
    () =>
      bookings
        .filter((booking) => booking.status !== "cancelled" && booking.date >= todayIso)
        .sort((a, b) => a.date.localeCompare(b.date)),
    [bookings, todayIso]
  );

  const past = useMemo(
    () =>
      bookings
        .filter((booking) => booking.status !== "cancelled" && booking.date < todayIso)
        .sort((a, b) => b.date.localeCompare(a.date)),
    [bookings, todayIso]
  );

  const tentative = useMemo(
    () => bookings.filter((booking) => booking.status === "tentative"),
    [bookings]
  );

  const adminGrouped = useMemo(() => {
    const map = new Map<string, { bookedBy: string; count: number; earliest: string }>();
    for (const booking of tentative) {
      const current = map.get(booking.bookedBy) ?? {
        bookedBy: booking.bookedBy,
        count: 0,
        earliest: booking.date
      };
      current.count += 1;
      if (booking.date < current.earliest) {
        current.earliest = booking.date;
      }
      map.set(booking.bookedBy, current);
    }
    return [...map.values()];
  }, [tentative]);

  const handleAddDraft = (event: FormEvent) => {
    event.preventDefault();
    if (!date || endHour <= startHour) {
      onNotice?.("Please provide a valid date and time range.");
      return;
    }
    setDrafts((current) => [
      ...current,
      {
        chamberId,
        date,
        startHour,
        endHour,
        tester,
        phone,
        bookedBy,
        comment
      }
    ]);
    setComment("");
    onNotice?.(undefined);
  };

  const handleSubmitDrafts = async () => {
    if (drafts.length === 0) {
      onNotice?.("Add at least one booking before submitting.");
      return;
    }
    await api.submitDrafts(drafts);
    setDrafts([]);
    await reload();
    setTab("upcoming");
    onNotice?.("Booking request submitted.");
  };

  const renderBookingTable = (rows: Booking[]) => (
    <table className={styles.table}>
      <thead>
        <tr>
          <th>Chamber</th>
          <th>Date</th>
          <th>Start</th>
          <th>End</th>
          <th>Tester</th>
          <th>Phone #</th>
          <th>Status</th>
          <th />
        </tr>
      </thead>
      <tbody>
        {rows.length === 0 ? (
          <tr>
            <td className={styles.empty} colSpan={8}>
              No Bookings
            </td>
          </tr>
        ) : (
          rows.map((booking) => (
            <Fragment key={booking.id}>
              <tr
                className={expandedId === booking.id ? styles.selectedRow : undefined}
              >
                <td>{booking.chamberId}</td>
                <td>
                  <button
                    className={styles.linkish}
                    onClick={() =>
                      setExpandedId((current) =>
                        current === booking.id ? null : booking.id
                      )
                    }
                    type="button"
                  >
                    {booking.date}
                  </button>
                </td>
                <td>
                  <button className={styles.linkish} type="button">
                    {formatHour(booking.startHour)}
                  </button>
                </td>
                <td>
                  <button className={styles.linkish} type="button">
                    {formatHour(booking.endHour)}
                  </button>
                </td>
                <td>
                  <button className={styles.linkish} type="button">
                    {booking.tester || "—"}
                  </button>
                </td>
                <td>{booking.phone || ""}</td>
                <td>
                  <span
                    className={
                      booking.status === "confirmed"
                        ? styles.badgeConfirmed
                        : styles.badgeTentative
                    }
                  >
                    {booking.status === "confirmed" ? "Confirmed" : "Tentative"}
                  </span>
                </td>
                <td>
                  <button
                    aria-label={
                      expandedId === booking.id ? "Collapse booking" : "Expand booking"
                    }
                    className={styles.secondaryButton}
                    onClick={() =>
                      setExpandedId((current) =>
                        current === booking.id ? null : booking.id
                      )
                    }
                    type="button"
                  >
                    {expandedId === booking.id ? "▲" : "🔍"}
                  </button>
                </td>
              </tr>
              {expandedId === booking.id ? (
                <tr className={styles.detailRow}>
                  <td colSpan={8}>
                    <div className={styles.detailBox}>
                      <div className={styles.detailMeta}>
                        <div>
                          <span className={styles.idBadge}>#{booking.id}</span>{" "}
                          Timestamp: {booking.createdAt}
                        </div>
                        <div className={styles.detailActions}>
                          <button
                            className={styles.primaryButton}
                            onClick={() => onEditBooking(booking.id)}
                            type="button"
                          >
                            Edit
                          </button>
                          <button className={styles.dangerButton} type="button">
                            Cancel
                          </button>
                          <button className={styles.warningButton} type="button">
                            show History
                          </button>
                        </div>
                      </div>
                      <p>
                        <strong>Comment:</strong>{" "}
                        {booking.history[0] ?? booking.comment ?? "—"}
                      </p>
                    </div>
                  </td>
                </tr>
              ) : null}
            </Fragment>
          ))
        )}
      </tbody>
    </table>
  );

  return (
    <ChamberChrome
      activeNav="home"
      notice={notice}
      onBookings={onBookings}
      onHome={onHome}
      onSystemTables={onSystemTables}
      onUserGroups={onUserGroups}
    >
      <nav aria-label="Breadcrumb" className={styles.breadcrumb}>
        <ol>
          <li>Home</li>
          <li>Schedule</li>
        </ol>
      </nav>

      <div className={styles.layout}>
        <section className={styles.panel} aria-label="Schedule calendar">
          <div className={styles.dateNav}>
            <button
              aria-label="Previous day"
              onClick={() => setSelectedDate((current) => addDays(current, -1))}
              type="button"
            >
              «
            </button>
            <div className={styles.dateLabel}>{formatDisplayDate(selectedDate)}</div>
            <button
              aria-label="Next day"
              onClick={() => setSelectedDate((current) => addDays(current, 1))}
              type="button"
            >
              »
            </button>
          </div>

          <div className={styles.gridWrap}>
            <table className={styles.grid}>
              <thead>
                <tr>
                  <th className={styles.timeCol} scope="col" />
                  {CHAMBERS.map((chamber) => (
                    <th key={chamber.id} scope="col">
                      {chamber.label}
                      {CHAMBER_SUBLABEL[chamber.id] ? (
                        <span className={styles.subLabel}>
                          {CHAMBER_SUBLABEL[chamber.id]}
                        </span>
                      ) : null}
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {HOURS.map((hour) => (
                  <tr key={hour}>
                    <th className={styles.timeCol} scope="row">
                      {formatHour(hour)}
                    </th>
                    {CHAMBERS.map((chamber) => {
                      const status = cellStatusFor(
                        bookings,
                        chamber.id,
                        selectedDate,
                        hour
                      );
                      const className =
                        status === "confirmed"
                          ? styles.cellConfirmed
                          : status === "tentative"
                            ? styles.cellTentative
                            : styles.cellAvailable;
                      return (
                        <td className={className} key={`${chamber.id}-${hour}`} />
                      );
                    })}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          <div className={styles.legend}>
            <span className={styles.badgeAvailable}>Available</span>
            <span className={styles.badgeTentative}>Tentative</span>
            <span className={styles.badgeConfirmed}>Confirmed</span>
          </div>
        </section>

        <section className={styles.panel} aria-label="Bookings">
          <ul className={styles.tabs}>
            <li className={styles.tabLabel}>Bookings ⋮⋮</li>
            {(
              [
                ["add", "Add New"],
                ["upcoming", "Upcoming"],
                ["past", "Past (30 days)"],
                ["admin", "Admin (Tentative)"]
              ] as const
            ).map(([id, label]) => (
              <li key={id}>
                <button
                  className={`${styles.tabButton} ${
                    tab === id ? styles.tabActive : ""
                  }`}
                  onClick={() => setTab(id)}
                  type="button"
                >
                  {label}
                  {id === "admin" ? (
                    <span className={styles.badgeCount}>{tentative.length}</span>
                  ) : null}
                </button>
              </li>
            ))}
          </ul>

          <div className={styles.tabPanel}>
            {tab === "add" ? (
              <>
                <form className={styles.formGrid} onSubmit={handleAddDraft}>
                  <label htmlFor="booking-date">
                    Date<span className={styles.required}>*</span>
                  </label>
                  <input
                    id="booking-date"
                    onChange={(event) => setDate(event.target.value)}
                    placeholder="mm/dd/yyyy"
                    type="date"
                    value={date}
                  />

                  <label htmlFor="booking-start">
                    Start<span className={styles.required}>*</span>
                  </label>
                  <select
                    id="booking-start"
                    onChange={(event) => setStartHour(Number(event.target.value))}
                    value={startHour}
                  >
                    {HOURS.map((hour) => (
                      <option key={hour} value={hour}>
                        {formatHour(hour)}
                      </option>
                    ))}
                  </select>

                  <label htmlFor="booking-end">
                    End<span className={styles.required}>*</span>
                  </label>
                  <select
                    id="booking-end"
                    onChange={(event) => setEndHour(Number(event.target.value))}
                    value={endHour}
                  >
                    {HOURS.filter((hour) => hour > startHour).map((hour) => (
                      <option key={hour} value={hour}>
                        {formatHour(hour)}
                      </option>
                    ))}
                    <option value={17}>{formatHour(17)}</option>
                  </select>

                  <label htmlFor="booking-chamber">
                    Chamber<span className={styles.required}>*</span>
                  </label>
                  <select
                    id="booking-chamber"
                    onChange={(event) => setChamberId(Number(event.target.value))}
                    value={chamberId}
                  >
                    {CHAMBERS.map((chamber) => (
                      <option key={chamber.id} value={chamber.id}>
                        {chamber.id === 6 ? "6 - Bloor East RAN" : chamber.id}
                      </option>
                    ))}
                  </select>

                  <label htmlFor="booking-tester">Tester</label>
                  <input
                    id="booking-tester"
                    onChange={(event) => setTester(event.target.value)}
                    placeholder="Person in chamber"
                    value={tester}
                  />

                  <label htmlFor="booking-phone">Phone #</label>
                  <input
                    id="booking-phone"
                    onChange={(event) => setPhone(event.target.value)}
                    placeholder="Tester phone #"
                    value={phone}
                  />

                  <label htmlFor="booking-by">
                    Booked By<span className={styles.required}>*</span>
                  </label>
                  <select
                    id="booking-by"
                    onChange={(event) => setBookedBy(event.target.value)}
                    value={bookedBy}
                  >
                    {CHAMBER_USERS.map((user) => (
                      <option key={user.id} value={user.name}>
                        {user.name}
                      </option>
                    ))}
                  </select>

                  <label htmlFor="booking-comment">Comment</label>
                  <textarea
                    id="booking-comment"
                    onChange={(event) => setComment(event.target.value)}
                    value={comment}
                  />

                  <div className={styles.formActions} style={{ gridColumn: "1 / -1" }}>
                    <button className={styles.secondaryButton} type="submit">
                      📅 Add Booking
                    </button>
                  </div>
                </form>

                <div className={styles.cartBox}>
                  <div className={styles.cartHeader}>
                    <button
                      className={styles.successOutline}
                      onClick={() => void handleSubmitDrafts()}
                      type="button"
                    >
                      ✓ Submit Booking Request
                    </button>
                  </div>
                  <table className={styles.table}>
                    <thead>
                      <tr>
                        <th>Chamber</th>
                        <th>Date</th>
                        <th>Start</th>
                        <th>End</th>
                        <th>Booked By</th>
                        <th>Tester</th>
                        <th>Phone #</th>
                        <th>Comment</th>
                      </tr>
                    </thead>
                    <tbody>
                      {drafts.length === 0 ? (
                        <tr>
                          <td className={styles.empty} colSpan={8}>
                            No draft bookings
                          </td>
                        </tr>
                      ) : (
                        drafts.map((draft, index) => (
                          <tr key={`${draft.date}-${index}`}>
                            <td>{draft.chamberId}</td>
                            <td>{draft.date}</td>
                            <td>{formatHour(draft.startHour)}</td>
                            <td>{formatHour(draft.endHour)}</td>
                            <td>{draft.bookedBy}</td>
                            <td>{draft.tester}</td>
                            <td>{draft.phone}</td>
                            <td>{draft.comment}</td>
                          </tr>
                        ))
                      )}
                    </tbody>
                  </table>
                </div>
              </>
            ) : null}

            {tab === "upcoming" ? renderBookingTable(upcoming) : null}
            {tab === "past" ? renderBookingTable(past) : null}

            {tab === "admin" ? (
              <table className={styles.table}>
                <thead>
                  <tr>
                    <th>Booked By</th>
                    <th style={{ textAlign: "center" }}># of Bookings</th>
                    <th style={{ textAlign: "right" }}>Earliest Start Day</th>
                  </tr>
                </thead>
                <tbody>
                  {adminGrouped.length === 0 ? (
                    <tr>
                      <td className={styles.empty} colSpan={3}>
                        No Bookings
                      </td>
                    </tr>
                  ) : (
                    adminGrouped.map((row) => (
                      <tr key={row.bookedBy}>
                        <td>{row.bookedBy}</td>
                        <td style={{ textAlign: "center" }}>{row.count}</td>
                        <td style={{ textAlign: "right" }}>{row.earliest}</td>
                      </tr>
                    ))
                  )}
                </tbody>
              </table>
            ) : null}
          </div>
        </section>
      </div>
    </ChamberChrome>
  );
}
