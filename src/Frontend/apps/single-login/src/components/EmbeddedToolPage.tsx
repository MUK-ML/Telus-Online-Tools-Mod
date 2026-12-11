import { lazy, Suspense } from "react";
import type { MockIdentity } from "../auth/demo-auth-provider";
import { AuthenticatedChrome } from "./AuthenticatedChrome";
import styles from "./EmbeddedToolPage.module.css";

const IssueTrackerApp = lazy(() =>
  import("@telus/tool-issue-tracker/app").then((module) => ({
    default: module.IssueTrackerApp
  }))
);

const ProjectCharterApp = lazy(() =>
  import("@telus/tool-project-charter/app").then((module) => ({
    default: module.ProjectCharterApp
  }))
);

const ChamberApp = lazy(() =>
  import("@telus/tool-chamber/app").then((module) => ({
    default: module.ChamberApp
  }))
);

const RmsApp = lazy(() =>
  import("@telus/tool-rms/app").then((module) => ({
    default: module.RmsApp
  }))
);

const TrpApp = lazy(() =>
  import("@telus/tool-trp/app").then((module) => ({
    default: module.TrpApp
  }))
);

export interface EmbeddedToolPageProps {
  identity: MockIdentity;
  toolRoute: string;
  notice?: string;
  onRestart: () => void;
  onHome: () => void;
  onProfile: () => void;
  onSystemTables: () => void;
  onUsers: () => void;
  onUserSessions: () => void;
}

function resolveToolName(identity: MockIdentity, route: string): string {
  return identity.toolEntries.find((entry) => entry.route === route)?.name ?? "Project";
}

function EmbeddedToolBody({ route, name }: { route: string; name: string }) {
  if (route.startsWith("/issue-tracker")) {
    return <IssueTrackerApp />;
  }
  if (route.startsWith("/project-charter")) {
    return <ProjectCharterApp />;
  }
  if (route.startsWith("/chamber")) {
    return <ChamberApp />;
  }
  if (route.startsWith("/rms")) {
    return <RmsApp />;
  }
  if (route.startsWith("/trp") && !route.startsWith("/trpms")) {
    return <TrpApp />;
  }

  return (
    <div className={styles.placeholder}>
      <h1>{name}</h1>
      <p>
        This project prototype will open here inside Online Portal. Full embedded
        workspace is available for Issue Tracker, Project Charter, Chamber, RMS,
        and TRP.
      </p>
    </div>
  );
}

export function EmbeddedToolPage({
  identity,
  toolRoute,
  notice,
  onRestart,
  onHome,
  onProfile,
  onSystemTables,
  onUsers,
  onUserSessions
}: EmbeddedToolPageProps) {
  const toolName = resolveToolName(identity, toolRoute);

  return (
    <AuthenticatedChrome
      activeNav="tool"
      displayName={identity.displayName}
      hideProfile={identity.signInMethod === "sso"}
      notice={notice}
      onHome={onHome}
      onProfile={onProfile}
      onSignOut={onRestart}
      onSystemTables={onSystemTables}
      onUserSessions={onUserSessions}
      onUsers={onUsers}
    >
      <div className={styles.frame} data-tool={toolName}>
        <Suspense
          fallback={
            <div className={styles.loading} role="status">
              Loading {toolName}…
            </div>
          }
        >
          <EmbeddedToolBody name={toolName} route={toolRoute} />
        </Suspense>
      </div>
    </AuthenticatedChrome>
  );
}
