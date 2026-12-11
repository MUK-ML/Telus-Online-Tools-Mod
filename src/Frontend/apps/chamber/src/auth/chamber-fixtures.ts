export type BookingStatus = "available" | "tentative" | "confirmed" | "cancelled";

export interface ChamberInfo {
  id: number;
  label: string;
}

export interface ChamberUser {
  id: number;
  name: string;
}

export interface Booking {
  id: number;
  chamberId: number;
  date: string; // YYYY-MM-DD
  startHour: number; // 8-16
  endHour: number; // exclusive end hour boundary; 9 means ends 9:00 AM
  tester: string;
  phone: string;
  bookedBy: string;
  status: Exclude<BookingStatus, "available">;
  comment: string;
  createdAt: string;
  history: string[];
}

export interface UserGroup {
  id: number;
  name: string;
  description: string;
  adminAccess: boolean;
  viewAllBookings: boolean;
  bookingRestriction1w: boolean;
  userCount: number;
}

export interface DraftBooking {
  chamberId: number;
  date: string;
  startHour: number;
  endHour: number;
  tester: string;
  phone: string;
  bookedBy: string;
  comment: string;
}

export const CHAMBERS: ChamberInfo[] = [
  { id: 1, label: "Chamber 1" },
  { id: 2, label: "Chamber 2" },
  { id: 3, label: "Chamber 3" },
  { id: 4, label: "Chamber 4" },
  { id: 5, label: "Chamber 5" },
  { id: 6, label: "Chamber 6" }
];

export const CHAMBER_SUBLABEL: Record<number, string> = {
  6: "(Bloor East RAN)"
};

export const HOURS = [8, 9, 10, 11, 12, 13, 14, 15, 16];

export const CHAMBER_USERS: ChamberUser[] = [
  { id: 1, name: "Local Admin" },
  { id: 2, name: "General User" }
];

export const INITIAL_BOOKINGS: Booking[] = [
  {
    id: 1,
    chamberId: 1,
    date: "2026-11-05",
    startHour: 9,
    endHour: 11,
    tester: "Local Admin",
    phone: "",
    bookedBy: "Local Admin",
    status: "confirmed",
    comment: "Local seed booking",
    createdAt: "2026-11-05 16:51:17",
    history: ["[Local Admin-2026-11-05 16:51:17] Local seed booking"]
  }
];

export const INITIAL_USER_GROUPS: UserGroup[] = [
  {
    id: 1,
    name: "Administrators",
    description: "Chamber admins",
    adminAccess: true,
    viewAllBookings: true,
    bookingRestriction1w: false,
    userCount: 1
  },
  {
    id: 2,
    name: "General Users",
    description: "Default chamber users",
    adminAccess: false,
    viewAllBookings: false,
    bookingRestriction1w: true,
    userCount: 0
  }
];

export function formatHour(hour: number): string {
  const meridiem = hour >= 12 ? "PM" : "AM";
  const display = hour % 12 || 12;
  return `${display}:00 ${meridiem}`;
}

export function formatDisplayDate(isoDate: string): string {
  const [year, month, day] = isoDate.split("-").map(Number);
  const date = new Date(year, month - 1, day);
  return date.toLocaleDateString("en-US", {
    weekday: "long",
    month: "2-digit",
    day: "2-digit",
    year: "numeric"
  });
}

export function toIsoDate(date: Date): string {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

export function addDays(isoDate: string, days: number): string {
  const [year, month, day] = isoDate.split("-").map(Number);
  const date = new Date(year, month - 1, day);
  date.setDate(date.getDate() + days);
  return toIsoDate(date);
}

export function durationHours(startHour: number, endHour: number): string {
  const hours = endHour - startHour;
  return `${hours} hr`;
}

export function bookingCoversHour(booking: Booking, hour: number): boolean {
  return hour >= booking.startHour && hour < booking.endHour;
}

export function cellStatusFor(
  bookings: Booking[],
  chamberId: number,
  date: string,
  hour: number
): BookingStatus {
  const match = bookings.find(
    (booking) =>
      booking.chamberId === chamberId &&
      booking.date === date &&
      booking.status !== "cancelled" &&
      bookingCoversHour(booking, hour)
  );
  return match?.status ?? "available";
}

export type ChamberView =
  | "schedule"
  | "adminBookings"
  | "bookingForm"
  | "userGroups"
  | "userGroupForm"
  | "systemTables";

export interface ChamberProvider {
  listBookings(): Promise<Booking[]>;
  getBooking(id: number): Promise<Booking | undefined>;
  saveBooking(
    input: Omit<Booking, "id" | "history" | "createdAt"> & {
      id?: number;
      adminComment?: string;
    }
  ): Promise<Booking>;
  submitDrafts(drafts: DraftBooking[]): Promise<Booking[]>;
  listGroups(): Promise<UserGroup[]>;
  getGroup(id: number): Promise<UserGroup | undefined>;
  saveGroup(
    input: Omit<UserGroup, "id" | "userCount"> & { id?: number }
  ): Promise<UserGroup>;
}

function cloneBooking(booking: Booking): Booking {
  return { ...booking, history: [...booking.history] };
}

export function createChamberProvider(
  initialBookings: Booking[] = INITIAL_BOOKINGS,
  initialGroups: UserGroup[] = INITIAL_USER_GROUPS
): ChamberProvider {
  let bookings = initialBookings.map(cloneBooking);
  let groups = initialGroups.map((group) => ({ ...group }));
  let nextBookingId = Math.max(0, ...bookings.map((booking) => booking.id)) + 1;
  let nextGroupId = Math.max(0, ...groups.map((group) => group.id)) + 1;

  return {
    async listBookings() {
      return bookings.map(cloneBooking);
    },

    async getBooking(id) {
      const found = bookings.find((booking) => booking.id === id);
      return found ? cloneBooking(found) : undefined;
    },

    async saveBooking(input) {
      const now = "2026-12-02 14:00:00";
      if (input.id) {
        bookings = bookings.map((booking) => {
          if (booking.id !== input.id) {
            return booking;
          }
          const next = {
            ...booking,
            chamberId: input.chamberId,
            date: input.date,
            startHour: input.startHour,
            endHour: input.endHour,
            tester: input.tester,
            phone: input.phone,
            bookedBy: input.bookedBy,
            status: input.status,
            comment: input.comment
          };
          if (input.adminComment?.trim()) {
            next.history = [
              ...booking.history,
              `[Local Admin-${now}] ${input.adminComment.trim()}`
            ];
          }
          return next;
        });
        return cloneBooking(bookings.find((booking) => booking.id === input.id) as Booking);
      }

      const created: Booking = {
        id: nextBookingId++,
        chamberId: input.chamberId,
        date: input.date,
        startHour: input.startHour,
        endHour: input.endHour,
        tester: input.tester,
        phone: input.phone,
        bookedBy: input.bookedBy,
        status: input.status,
        comment: input.comment,
        createdAt: now,
        history: input.comment
          ? [`[Local Admin-${now}] ${input.comment}`]
          : []
      };
      bookings = [...bookings, created];
      return cloneBooking(created);
    },

    async submitDrafts(drafts) {
      const created: Booking[] = [];
      for (const draft of drafts) {
        const booking = await this.saveBooking({
          ...draft,
          status: "tentative",
          comment: draft.comment
        });
        created.push(booking);
      }
      return created;
    },

    async listGroups() {
      return groups.map((group) => ({ ...group }));
    },

    async getGroup(id) {
      const found = groups.find((group) => group.id === id);
      return found ? { ...found } : undefined;
    },

    async saveGroup(input) {
      if (input.id) {
        groups = groups.map((group) =>
          group.id === input.id
            ? {
                ...group,
                name: input.name,
                description: input.description,
                adminAccess: input.adminAccess,
                viewAllBookings: input.viewAllBookings,
                bookingRestriction1w: input.bookingRestriction1w
              }
            : group
        );
        return { ...(groups.find((group) => group.id === input.id) as UserGroup) };
      }

      const created: UserGroup = {
        id: nextGroupId++,
        name: input.name,
        description: input.description,
        adminAccess: input.adminAccess,
        viewAllBookings: input.viewAllBookings,
        bookingRestriction1w: input.bookingRestriction1w,
        userCount: 0
      };
      groups = [...groups, created];
      return { ...created };
    }
  };
}

export let chamberProvider = createChamberProvider();

export function resetChamberProvider(): void {
  chamberProvider = createChamberProvider();
}
