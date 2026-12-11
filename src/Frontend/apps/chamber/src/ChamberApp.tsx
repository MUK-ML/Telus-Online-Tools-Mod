import { useCallback, useState } from "react";
import type { ChamberView } from "./auth/chamber-fixtures";
import { AdminBookingsPage } from "./components/AdminBookingsPage";
import { BookingFormPage } from "./components/BookingFormPage";
import { SchedulePage } from "./components/SchedulePage";
import { SystemTablesPage } from "./components/SystemTablesPage";
import { UserGroupFormPage } from "./components/UserGroupFormPage";
import { UserGroupsPage } from "./components/UserGroupsPage";

interface AppState {
  view: ChamberView;
  notice?: string;
  editingId: number | null;
  displayName: string;
}

const initialState: AppState = {
  view: "schedule",
  editingId: null,
  displayName: "Local Admin"
};

export function ChamberApp() {
  const [state, setState] = useState<AppState>(initialState);

  const goTo = useCallback((view: ChamberView, editingId: number | null = null) => {
    setState((current) => ({
      ...current,
      view,
      editingId,
      notice: undefined
    }));
  }, []);

  const nav = {
    onHome: () => goTo("schedule"),
    onSystemTables: () => goTo("systemTables"),
    onBookings: () => goTo("adminBookings"),
    onUserGroups: () => goTo("userGroups")
  };

  if (state.view === "bookingForm" && state.editingId != null) {
    return (
      <BookingFormPage
        bookingId={state.editingId}
        displayName={state.displayName}
        notice={state.notice}
        onSaved={(message) =>
          setState((current) => ({
            ...current,
            view: "adminBookings",
            editingId: null,
            notice: message
          }))
        }
        {...nav}
      />
    );
  }

  if (state.view === "adminBookings") {
    return (
      <AdminBookingsPage
        displayName={state.displayName}
        notice={state.notice}
        onEditBooking={(id) => goTo("bookingForm", id)}
        {...nav}
      />
    );
  }

  if (state.view === "userGroupForm") {
    return (
      <UserGroupFormPage
        displayName={state.displayName}
        groupId={state.editingId}
        notice={state.notice}
        onSaved={(message) =>
          setState((current) => ({
            ...current,
            view: "userGroups",
            editingId: null,
            notice: message
          }))
        }
        {...nav}
      />
    );
  }

  if (state.view === "userGroups") {
    return (
      <UserGroupsPage
        displayName={state.displayName}
        notice={state.notice}
        onAddGroup={() => goTo("userGroupForm", null)}
        onEditGroup={(id) => goTo("userGroupForm", id)}
        {...nav}
      />
    );
  }

  if (state.view === "systemTables") {
    return (
      <SystemTablesPage
        displayName={state.displayName}
        notice={state.notice}
        {...nav}
      />
    );
  }

  return (
    <SchedulePage
      displayName={state.displayName}
      notice={state.notice}
      onEditBooking={(id) => goTo("bookingForm", id)}
      onNotice={(message) =>
        setState((current) => ({ ...current, notice: message }))
      }
      {...nav}
    />
  );
}
