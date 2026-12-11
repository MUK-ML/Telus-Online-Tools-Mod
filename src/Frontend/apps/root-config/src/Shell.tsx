import { useEffect, useState } from "react";
import {
  CHAMBER_APP_NAME,
  ISSUE_TRACKER_APP_NAME,
  PROJECT_CHARTER_APP_NAME,
  resolveToolForPath,
  RMS_APP_NAME,
  SINGLE_LOGIN_APP_NAME,
  TRP_APP_NAME,
  toolApplications
} from "./applications";
import styles from "./Shell.module.css";

export function Shell() {
  const [pathname, setPathname] = useState(window.location.pathname);
  const activeTool = resolveToolForPath(pathname);
  const usesOwnChrome =
    activeTool?.name === SINGLE_LOGIN_APP_NAME ||
    activeTool?.name === CHAMBER_APP_NAME ||
    activeTool?.name === PROJECT_CHARTER_APP_NAME ||
    activeTool?.name === ISSUE_TRACKER_APP_NAME ||
    activeTool?.name === RMS_APP_NAME ||
    activeTool?.name === TRP_APP_NAME;

  useEffect(() => {
    const updatePathname = () => setPathname(window.location.pathname);

    window.addEventListener("single-spa:routing-event", updatePathname);
    window.addEventListener("popstate", updatePathname);

    return () => {
      window.removeEventListener("single-spa:routing-event", updatePathname);
      window.removeEventListener("popstate", updatePathname);
    };
  }, []);

  return (
    <div className={styles.shell}>
      {!usesOwnChrome ? (
        <header className={styles.header}>
          <a className={styles.brand} href="/" aria-label="Online Tools home">
            Online Tools
          </a>
          <nav aria-label="Tool applications" className={styles.navigation}>
            {toolApplications.map((application) => (
              <a
                aria-current={
                  activeTool?.name === application.name ? "page" : undefined
                }
                href={application.routePrefix}
                key={application.name}
              >
                {application.title}
              </a>
            ))}
          </nav>
        </header>
      ) : null}
      <main className={usesOwnChrome ? styles.mainAnonymous : styles.main}>
        {!activeTool && (
          <section aria-labelledby="welcome-title" className={styles.welcome}>
            <h1 id="welcome-title">Online Tools foundation</h1>
            <p>Select a tool to open its local microfrontend workspace.</p>
          </section>
        )}
        <div
          aria-label={activeTool ? `${activeTool.title} application` : undefined}
          id="tool-container"
        />
      </main>
    </div>
  );
}
