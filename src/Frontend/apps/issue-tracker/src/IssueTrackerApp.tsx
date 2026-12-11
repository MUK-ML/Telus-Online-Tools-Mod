import { useCallback, useState } from "react";
import type { ItView } from "./auth/it-fixtures";
import { AddGroupPage } from "./components/AddGroupPage";
import { AddIssuePage } from "./components/AddIssuePage";
import { AddUserPage } from "./components/AddUserPage";
import { EditIssuePage } from "./components/EditIssuePage";
import { GroupsPage } from "./components/GroupsPage";
import { PlaceholderPage } from "./components/PlaceholderPage";
import { SystemTablesPage } from "./components/SystemTablesPage";
import { UsersPage } from "./components/UsersPage";
import { ViewIssuesPage } from "./components/ViewIssuesPage";

interface AppState {
  view: ItView;
  notice?: string;
  displayName: string;
  selectedIssueId?: number;
}

const initialState: AppState = {
  view: "viewIssues",
  displayName: "Local Admin"
};

const PLACEHOLDER_TITLES: Partial<Record<ItView, string>> = {
  tipDocuments: "TIP Documents",
  export: "Export",
  import: "Import",
  reports: "Reports"
};

export function IssueTrackerApp() {
  const [state, setState] = useState<AppState>(initialState);

  const goTo = useCallback((view: ItView) => {
    setState((current) => ({
      ...current,
      view,
      notice: undefined,
      selectedIssueId: undefined
    }));
  }, []);

  const setNotice = useCallback((message: string | undefined) => {
    setState((current) => ({ ...current, notice: message }));
  }, []);

  const shared = {
    displayName: state.displayName,
    notice: state.notice,
    onHome: () => goTo("viewIssues"),
    onNavigate: goTo
  };

  if (state.view === "addIssue") {
    return (
      <AddIssuePage
        {...shared}
        onSaved={(message, options) => {
          if (options?.stay && options.issueId != null) {
            setState((current) => ({
              ...current,
              view: "editIssue",
              selectedIssueId: options.issueId,
              notice: message
            }));
            return;
          }
          setState((current) => ({
            ...current,
            view: "viewIssues",
            selectedIssueId: undefined,
            notice: message
          }));
        }}
      />
    );
  }

  if (state.view === "editIssue" && state.selectedIssueId != null) {
    return (
      <EditIssuePage
        {...shared}
        issueId={state.selectedIssueId}
        onBackToList={() => goTo("viewIssues")}
        onNotice={setNotice}
      />
    );
  }

  if (state.view === "users") {
    return <UsersPage {...shared} onNotice={setNotice} />;
  }

  if (state.view === "addUser") {
    return (
      <AddUserPage
        {...shared}
        onSaved={(message) => {
          setState((current) => ({
            ...current,
            view: "users",
            notice: message
          }));
        }}
      />
    );
  }

  if (state.view === "groups") {
    return <GroupsPage {...shared} onNotice={setNotice} />;
  }

  if (state.view === "addGroup") {
    return (
      <AddGroupPage
        {...shared}
        onSaved={(message) => {
          setState((current) => ({
            ...current,
            view: "groups",
            notice: message
          }));
        }}
      />
    );
  }

  if (state.view === "systemTables") {
    return <SystemTablesPage {...shared} onNotice={setNotice} />;
  }

  if (state.view === "viewIssues") {
    return (
      <ViewIssuesPage
        {...shared}
        onNotice={setNotice}
        onOpenIssue={(issueId) =>
          setState((current) => ({
            ...current,
            view: "editIssue",
            selectedIssueId: issueId,
            notice: undefined
          }))
        }
      />
    );
  }

  return (
    <PlaceholderPage
      {...shared}
      activeMenu={state.view}
      title={PLACEHOLDER_TITLES[state.view] ?? "Issue Tracker"}
    />
  );
}
