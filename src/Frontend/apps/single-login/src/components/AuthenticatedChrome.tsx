import { ReactNode, useEffect, useId, useRef, useState } from "react";
import { usePortalNav } from "../portal/PortalNavContext";
import styles from "./AuthenticatedChrome.module.css";

export type AuthenticatedNav = "home" | "admin" | "tool";

export interface AuthenticatedChromeProps {
  displayName: string;
  activeNav: AuthenticatedNav;
  hideProfile?: boolean;
  notice?: string;
  onHome: () => void;
  onProfile: () => void;
  onSystemTables: () => void;
  onUsers: () => void;
  onUserSessions: () => void;
  onSignOut: () => void;
  children: ReactNode;
}

export function AuthenticatedChrome({
  displayName,
  activeNav,
  hideProfile = false,
  notice,
  onHome,
  onProfile,
  onSystemTables,
  onUsers,
  onUserSessions,
  onSignOut,
  children
}: AuthenticatedChromeProps) {
  const portal = usePortalNav();
  const userMenuId = useId();
  const [userOpen, setUserOpen] = useState(false);
  const [adminOpen, setAdminOpen] = useState(true);
  const [projectsOpen, setProjectsOpen] = useState(true);
  const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
  const headerRef = useRef<HTMLElement>(null);
  const sidebarId = useId();

  useEffect(() => {
    const onPointerDown = (event: MouseEvent) => {
      if (!headerRef.current?.contains(event.target as Node)) {
        setUserOpen(false);
      }
    };

    document.addEventListener("mousedown", onPointerDown);
    return () => document.removeEventListener("mousedown", onPointerDown);
  }, []);

  const tools = portal?.tools ?? [];
  const activeToolRoute = portal?.activeToolRoute ?? null;
  const selectTool = portal?.onSelectTool;
  const goHome = portal?.onHome ?? onHome;
  const goSystemTables = portal?.onSystemTables ?? onSystemTables;
  const goUsers = portal?.onUsers ?? onUsers;
  const goUserSessions = portal?.onUserSessions ?? onUserSessions;

  return (
    <div className={styles.page}>
      <nav aria-label="Online Portal" className={styles.navbar} ref={headerRef}>
        <div className={styles.navbarInner}>
          <button className={styles.brand} onClick={goHome} type="button">
            Online Portal
          </button>

          <div className={styles.headerActions}>
            <div className={styles.userMenu}>
              <button
                aria-controls={userMenuId}
                aria-expanded={userOpen}
                className={styles.userButton}
                onClick={() => setUserOpen((open) => !open)}
                type="button"
              >
                <span aria-hidden="true" className={styles.userIcon}>
                  <svg viewBox="0 0 24 24" focusable="false">
                    <circle cx="12" cy="8" r="3.25" fill="currentColor" />
                    <path
                      d="M5.5 19.25c.7-3.35 3.2-5 6.5-5s5.8 1.65 6.5 5"
                      fill="none"
                      stroke="currentColor"
                      strokeLinecap="round"
                      strokeWidth="1.75"
                    />
                  </svg>
                </span>
                <span className={styles.userName}>{displayName}</span>
                <span aria-hidden="true" className={styles.caret}>
                  ▾
                </span>
              </button>
              {userOpen ? (
                <ul
                  className={`${styles.dropdownMenu} ${styles.dropdownMenuEnd}`}
                  id={userMenuId}
                  role="menu"
                >
                  {hideProfile ? null : (
                    <li role="none">
                      <button
                        className={styles.dropdownItem}
                        onClick={() => {
                          setUserOpen(false);
                          onProfile();
                        }}
                        role="menuitem"
                        type="button"
                      >
                        <span aria-hidden="true">⚙</span> Profile
                      </button>
                    </li>
                  )}
                </ul>
              ) : null}
            </div>
            <button
              className={styles.headerSignOut}
              onClick={onSignOut}
              type="button"
            >
              <span aria-hidden="true" className={styles.signOutIcon}>
                <svg viewBox="0 0 24 24" focusable="false">
                  <path
                    d="M10 4.75H7.75A2.75 2.75 0 0 0 5 7.5v9a2.75 2.75 0 0 0 2.75 2.75H10"
                    fill="none"
                    stroke="currentColor"
                    strokeLinecap="round"
                    strokeWidth="1.75"
                  />
                  <path
                    d="M10.5 12h8.25M15.5 8.75 18.75 12 15.5 15.25"
                    fill="none"
                    stroke="currentColor"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeWidth="1.75"
                  />
                </svg>
              </span>
              Sign Out
            </button>
          </div>
        </div>
      </nav>

      <div
        className={`${styles.shellBody}${
          sidebarCollapsed ? ` ${styles.shellBodyCollapsed}` : ""
        }`}
      >
        <div className={styles.sidebarRail}>
        <aside
          aria-hidden={sidebarCollapsed}
          aria-label="Portal menu"
          className={`${styles.sidebar}${
            sidebarCollapsed ? ` ${styles.sidebarCollapsed}` : ""
          }`}
          id={sidebarId}
        >
          <button
            aria-current={activeNav === "home" ? "page" : undefined}
            className={
              activeNav === "home" ? styles.sidebarLinkActive : styles.sidebarHome
            }
            onClick={goHome}
            tabIndex={sidebarCollapsed ? -1 : undefined}
            type="button"
          >
            Welcome
          </button>

          <div className={styles.sidebarSection}>
            <button
              className={styles.sectionToggle}
              onClick={() => setProjectsOpen((open) => !open)}
              tabIndex={sidebarCollapsed ? -1 : undefined}
              type="button"
            >
              Projects
              <span aria-hidden="true">{projectsOpen ? "▾" : "▸"}</span>
            </button>
            {projectsOpen ? (
              <ul className={styles.sidebarList}>
                {tools.map((tool) => {
                  const active = activeToolRoute === tool.route;
                  return (
                    <li key={tool.route}>
                      <button
                        aria-current={active ? "page" : undefined}
                        className={
                          active ? styles.sidebarLinkActive : styles.sidebarLink
                        }
                        disabled={!tool.hasAccess || !selectTool}
                        onClick={() => selectTool?.(tool.route)}
                        tabIndex={sidebarCollapsed ? -1 : undefined}
                        type="button"
                      >
                        {tool.name}
                        {!tool.hasAccess ? (
                          <span className={styles.noAccessBadge}>No access</span>
                        ) : null}
                      </button>
                    </li>
                  );
                })}
              </ul>
            ) : null}
          </div>

          <div className={styles.sidebarSection}>
            <button
              className={styles.sectionToggle}
              onClick={() => setAdminOpen((open) => !open)}
              tabIndex={sidebarCollapsed ? -1 : undefined}
              type="button"
            >
              Admin Panel
              <span aria-hidden="true">{adminOpen ? "▾" : "▸"}</span>
            </button>
            {adminOpen ? (
              <ul className={styles.sidebarList}>
                <li>
                  <button
                    aria-current={
                      activeNav === "admin" ? "page" : undefined
                    }
                    className={
                      activeNav === "admin"
                        ? styles.sidebarLinkActive
                        : styles.sidebarLink
                    }
                    onClick={goSystemTables}
                    tabIndex={sidebarCollapsed ? -1 : undefined}
                    type="button"
                  >
                    System Tables
                  </button>
                </li>
                <li>
                  <button
                    className={styles.sidebarLink}
                    onClick={goUsers}
                    tabIndex={sidebarCollapsed ? -1 : undefined}
                    type="button"
                  >
                    Users
                  </button>
                </li>
                <li>
                  <button
                    className={styles.sidebarLink}
                    onClick={goUserSessions}
                    tabIndex={sidebarCollapsed ? -1 : undefined}
                    type="button"
                  >
                    User Sessions
                  </button>
                </li>
              </ul>
            ) : null}
          </div>
        </aside>

        <button
          aria-controls={sidebarId}
          aria-expanded={!sidebarCollapsed}
          aria-label={sidebarCollapsed ? "Expand side menu" : "Collapse side menu"}
          className={styles.sidebarToggle}
          onClick={() => setSidebarCollapsed((collapsed) => !collapsed)}
          type="button"
        >
          <span aria-hidden="true" className={styles.sidebarToggleIcon}>
            <svg viewBox="0 0 24 24" focusable="false" width="16" height="16">
              {sidebarCollapsed ? (
                <path
                  d="M10 6.5 15.5 12 10 17.5"
                  fill="none"
                  stroke="currentColor"
                  strokeLinecap="round"
                  strokeLinejoin="round"
                  strokeWidth="2.25"
                />
              ) : (
                <path
                  d="M14 6.5 8.5 12 14 17.5"
                  fill="none"
                  stroke="currentColor"
                  strokeLinecap="round"
                  strokeLinejoin="round"
                  strokeWidth="2.25"
                />
              )}
            </svg>
          </span>
        </button>
        </div>

        <main
          className={
            activeNav === "tool" ? styles.mainTool : styles.main
          }
        >
          {notice ? (
            <div className={styles.systemMessage} role="alert">
              <h2>System Message</h2>
              <p>{notice}</p>
            </div>
          ) : null}
          {children}
        </main>
      </div>

      <hr className={styles.footerRule} />
      <footer className={styles.footer}>
        <p className={styles.footerApp}>Online Portal local-1.0.0</p>
        <p className={styles.footerCopy}>© TELUS {new Date().getFullYear()}</p>
      </footer>
    </div>
  );
}
