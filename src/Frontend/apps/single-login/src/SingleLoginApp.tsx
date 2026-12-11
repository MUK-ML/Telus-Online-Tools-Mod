import { useCallback, useMemo, useState, type ReactNode } from "react";
import {
  createDemoAuthProvider,
  type DemoAuthProvider,
  type DemoFlowState,
  type DemoView,
  type MockIdentity,
  type MockMfaChallenge
} from "./auth/demo-auth-provider";
import { EmbeddedToolPage } from "./components/EmbeddedToolPage";
import { LoginPage } from "./components/LoginPage";
import { MfaPage } from "./components/MfaPage";
import { OnlineToolFormPage } from "./components/OnlineToolFormPage";
import { OnlineToolsPage } from "./components/OnlineToolsPage";
import { ProfilePage } from "./components/ProfilePage";
import { SystemTablesPage } from "./components/SystemTablesPage";
import { UserGroupFormPage } from "./components/UserGroupFormPage";
import { UserGroupsPage } from "./components/UserGroupsPage";
import { UserFormPage } from "./components/UserFormPage";
import { UserSessionsPage } from "./components/UserSessionsPage";
import { UsersPage } from "./components/UsersPage";
import { WelcomePage } from "./components/WelcomePage";
import { PortalNavProvider } from "./portal/PortalNavContext";

export interface SingleLoginAppProps {
  /** Inject a provider for tests or a future approved API adapter. */
  provider?: DemoAuthProvider;
  /** Injectable clock for MFA cooldown UI; keep in sync with the provider clock in tests. */
  now?: () => number;
}

interface AppState extends DemoFlowState {
  challenge: MockMfaChallenge | null;
  identity: MockIdentity | null;
  successMessage?: string;
  editingEntityId?: number | null;
  selectedToolRoute?: string | null;
}

const initialState: AppState = {
  view: "login",
  pending: false,
  challenge: null,
  identity: null,
  editingEntityId: null,
  selectedToolRoute: null
};

export function SingleLoginApp({ provider, now }: SingleLoginAppProps) {
  const [auth] = useState(() => provider ?? createDemoAuthProvider());
  const [state, setState] = useState<AppState>(initialState);

  const setPending = (pending: boolean) => {
    setState((current) => ({ ...current, pending }));
  };

  const goToAuthenticatedView = useCallback(
    (view: DemoView, editingEntityId: number | null = null) => {
      setState((current) =>
        current.identity
          ? {
              ...current,
              view,
              editingEntityId,
              selectedToolRoute: null,
              notice: undefined
            }
          : current
      );
    },
    []
  );

  const openTool = useCallback((route: string) => {
    setState((current) =>
      current.identity
        ? {
            ...current,
            view: "tool",
            selectedToolRoute: route,
            editingEntityId: null,
            notice: undefined
          }
        : current
    );
  }, []);

  const handleLogin = useCallback(
    async (username: string, password: string) => {
      setPending(true);
      try {
        const result = await auth.login({ username, password });

        if (result.kind === "mfa") {
          setState({
            view: "mfa",
            pending: false,
            challenge: result.challenge,
            identity: null,
            notice: undefined,
            successMessage: undefined,
            editingEntityId: null
          });
          return;
        }

        if (result.kind === "captchaFailed") {
          setState({
            view: "login",
            pending: false,
            challenge: null,
            identity: null,
            notice: result.captcha.message,
            editingEntityId: null
          });
          return;
        }

        setState({
          view: "login",
          pending: false,
          challenge: null,
          identity: null,
          notice: result.message,
          editingEntityId: null
        });
      } catch {
        setState((current) => ({
          ...current,
          pending: false,
          notice: "Unable to complete sign-in. Please try again."
        }));
      }
    },
    [auth]
  );

  const handleSso = useCallback(async () => {
    setPending(true);
    try {
      const result = await auth.loginWithSso();

        if (result.kind === "success") {
        setState({
          view: "home",
          pending: false,
          challenge: null,
          identity: result.identity,
          notice: undefined,
          editingEntityId: null,
          selectedToolRoute: null
        });
        return;
      }

      setState({
        view: "login",
        pending: false,
        challenge: null,
        identity: null,
        notice: result.message,
        editingEntityId: null
      });
    } catch {
      setState((current) => ({
        ...current,
        pending: false,
        notice: "Unable to complete TELUS SSO sign-in. Please try again."
      }));
    }
  }, [auth]);

  const handleVerifyMfa = useCallback(
    async (code: string) => {
      setPending(true);
      try {
        const result = await auth.verifyMfa(code);

        if (result.kind === "verified") {
          setState({
            view: "home",
            pending: false,
            challenge: null,
            identity: result.identity,
            notice: undefined,
            successMessage: undefined,
            editingEntityId: null,
            selectedToolRoute: null
          });
          return;
        }

        if (result.kind === "exhausted" || result.kind === "preAuthExpired") {
          setState({
            view: "login",
            pending: false,
            challenge: null,
            identity: null,
            notice: result.message,
            editingEntityId: null
          });
          return;
        }

        setState({
          view: "mfa",
          pending: false,
          challenge: result.challenge,
          identity: null,
          notice: result.message,
          successMessage: undefined,
          editingEntityId: null
        });
      } catch {
        setState((current) => ({
          ...current,
          pending: false,
          notice: "Unable to verify the code. Please try again."
        }));
      }
    },
    [auth]
  );

  const handleResend = useCallback(async () => {
    setPending(true);
    try {
      const result = await auth.resendMfa();

      if (result.kind === "preAuthExpired" || result.kind === "noChallenge") {
        setState({
          view: "login",
          pending: false,
          challenge: null,
          identity: null,
          notice: result.message,
          editingEntityId: null
        });
        return;
      }

      setState({
        view: "mfa",
        pending: false,
        challenge: result.challenge,
        identity: null,
        notice: result.kind === "resent" ? undefined : result.message,
        successMessage: result.kind === "resent" ? result.message : undefined,
        editingEntityId: null
      });
    } catch {
      setState((current) => ({
        ...current,
        pending: false,
        notice: "Unable to resend the code. Please try again."
      }));
    }
  }, [auth]);

  const handleRestart = useCallback(() => {
    auth.reset();
    setState(initialState);
  }, [auth]);

  const hideProfile = state.identity?.signInMethod === "sso";

  const onHome = useCallback(() => goToAuthenticatedView("home"), [goToAuthenticatedView]);
  const onProfile = useCallback(
    () => goToAuthenticatedView("profile"),
    [goToAuthenticatedView]
  );
  const onSystemTables = useCallback(
    () => goToAuthenticatedView("systemTables"),
    [goToAuthenticatedView]
  );
  const onUsers = useCallback(
    () => goToAuthenticatedView("users"),
    [goToAuthenticatedView]
  );
  const onUserSessions = useCallback(
    () => goToAuthenticatedView("userSessions"),
    [goToAuthenticatedView]
  );
  const onOnlineTools = useCallback(
    () => goToAuthenticatedView("onlineTools"),
    [goToAuthenticatedView]
  );
  const onUserGroups = useCallback(
    () => goToAuthenticatedView("userGroups"),
    [goToAuthenticatedView]
  );

  const adminNav = {
    onHome,
    onProfile,
    onSystemTables,
    onUsers,
    onUserSessions,
    onSignOut: handleRestart,
    hideProfile
  };

  const entityNav = {
    ...adminNav,
    onOnlineTools,
    onUserGroups
  };

  const portalNav = useMemo(
    () => ({
      tools: state.identity?.toolEntries ?? [],
      activeToolRoute: state.selectedToolRoute ?? null,
      onSelectTool: openTool,
      onHome,
      onSystemTables,
      onUsers,
      onUserSessions
    }),
    [
      state.identity?.toolEntries,
      state.selectedToolRoute,
      openTool,
      onHome,
      onSystemTables,
      onUsers,
      onUserSessions
    ]
  );

  const withPortal = (node: ReactNode) => (
    <PortalNavProvider value={portalNav}>{node}</PortalNavProvider>
  );

  if (state.view === "onlineToolForm" && state.identity) {
    return withPortal(
      <OnlineToolFormPage
        displayName={state.identity.displayName}
        notice={state.notice}
        onOnlineTools={() => goToAuthenticatedView("onlineTools")}
        onSaved={(message) => {
          setState((current) => ({
            ...current,
            view: "onlineTools",
            editingEntityId: null,
            notice: message
          }));
        }}
        toolId={state.editingEntityId}
        {...adminNav}
      />
    );
  }

  if (state.view === "onlineTools" && state.identity) {
    return withPortal(
      <OnlineToolsPage
        displayName={state.identity.displayName}
        notice={state.notice}
        onAddTool={() => goToAuthenticatedView("onlineToolForm", null)}
        onEditTool={(id) => goToAuthenticatedView("onlineToolForm", id)}
        {...adminNav}
      />
    );
  }

  if (state.view === "userGroupForm" && state.identity) {
    return withPortal(
      <UserGroupFormPage
        displayName={state.identity.displayName}
        groupId={state.editingEntityId}
        notice={state.notice}
        onSaved={(message) => {
          setState((current) => ({
            ...current,
            view: "userGroups",
            editingEntityId: null,
            notice: message
          }));
        }}
        onUserGroups={() => goToAuthenticatedView("userGroups")}
        {...adminNav}
      />
    );
  }

  if (state.view === "userGroups" && state.identity) {
    return withPortal(
      <UserGroupsPage
        displayName={state.identity.displayName}
        notice={state.notice}
        onAddGroup={() => goToAuthenticatedView("userGroupForm", null)}
        onEditGroup={(id) => goToAuthenticatedView("userGroupForm", id)}
        {...adminNav}
      />
    );
  }

  if (state.view === "userForm" && state.identity) {
    return withPortal(
      <UserFormPage
        displayName={state.identity.displayName}
        notice={state.notice}
        onSaved={(message) => {
          setState((current) => ({
            ...current,
            view: "users",
            editingEntityId: null,
            notice: message
          }));
        }}
        userId={state.editingEntityId}
        {...adminNav}
      />
    );
  }

  if (state.view === "users" && state.identity) {
    return withPortal(
      <UsersPage
        displayName={state.identity.displayName}
        notice={state.notice}
        onAddUser={() => goToAuthenticatedView("userForm", null)}
        onEditUser={(id) => goToAuthenticatedView("userForm", id)}
        {...adminNav}
      />
    );
  }

  if (state.view === "userSessions" && state.identity) {
    return withPortal(
      <UserSessionsPage
        displayName={state.identity.displayName}
        notice={state.notice}
        {...adminNav}
      />
    );
  }

  if (state.view === "systemTables" && state.identity) {
    return withPortal(
      <SystemTablesPage
        displayName={state.identity.displayName}
        notice={state.notice}
        onNotice={(message) =>
          setState((current) => ({ ...current, notice: message }))
        }
        {...entityNav}
      />
    );
  }

  if (state.view === "profile" && state.identity) {
    return withPortal(
      <ProfilePage
        displayName={state.identity.displayName}
        notice={state.notice}
        onNotice={(message) =>
          setState((current) => ({ ...current, notice: message }))
        }
        {...adminNav}
      />
    );
  }

  if (state.view === "tool" && state.identity && state.selectedToolRoute) {
    return withPortal(
      <EmbeddedToolPage
        identity={state.identity}
        notice={state.notice}
        onHome={adminNav.onHome}
        onProfile={adminNav.onProfile}
        onRestart={handleRestart}
        onSystemTables={adminNav.onSystemTables}
        onUserSessions={adminNav.onUserSessions}
        onUsers={adminNav.onUsers}
        toolRoute={state.selectedToolRoute}
      />
    );
  }

  if (state.view === "home" && state.identity) {
    return withPortal(
      <WelcomePage
        identity={state.identity}
        notice={state.notice}
        onHome={adminNav.onHome}
        onProfile={adminNav.onProfile}
        onRestart={handleRestart}
        onSystemTables={adminNav.onSystemTables}
        onUserSessions={adminNav.onUserSessions}
        onUsers={adminNav.onUsers}
      />
    );
  }

  if (state.view === "mfa" && state.challenge) {
    return (
      <MfaPage
        challenge={state.challenge}
        notice={state.notice}
        now={now}
        onResend={handleResend}
        onVerify={handleVerifyMfa}
        pending={state.pending}
        successMessage={state.successMessage}
      />
    );
  }

  return (
    <LoginPage
      notice={state.notice}
      onLogin={handleLogin}
      onSso={handleSso}
      pending={state.pending}
    />
  );
}
