import { ReactNode, useEffect, useId, useRef, useState } from "react";
import styles from "./ChamberChrome.module.css";

export type ChamberNav = "home" | "admin";

export interface ChamberChromeProps {
  activeNav: ChamberNav;
  notice?: string;
  onHome: () => void;
  onSystemTables: () => void;
  onBookings: () => void;
  onUserGroups: () => void;
  children: ReactNode;
}

export function ChamberChrome({
  activeNav,
  notice,
  onHome,
  onSystemTables,
  onBookings,
  onUserGroups,
  children
}: ChamberChromeProps) {
  const adminMenuId = useId();
  const [adminOpen, setAdminOpen] = useState(false);
  const headerRef = useRef<HTMLElement>(null);

  useEffect(() => {
    const onPointerDown = (event: MouseEvent) => {
      if (!headerRef.current?.contains(event.target as Node)) {
        setAdminOpen(false);
      }
    };
    document.addEventListener("mousedown", onPointerDown);
    return () => document.removeEventListener("mousedown", onPointerDown);
  }, []);

  return (
    <div className={styles.page}>
      <nav aria-label="Chamber" className={styles.navbar} ref={headerRef}>
        <div className={styles.navbarInner}>
          <button className={styles.brand} onClick={onHome} type="button">
            Chamber
          </button>

          <div className={styles.navMenus}>
            <ul className={styles.navList}>
              <li>
                <button
                  aria-current={activeNav === "home" ? "page" : undefined}
                  className={
                    activeNav === "home" ? styles.navLinkActive : styles.navButton
                  }
                  onClick={onHome}
                  type="button"
                >
                  Home
                </button>
              </li>
              <li className={styles.dropdown}>
                <button
                  aria-controls={adminMenuId}
                  aria-current={activeNav === "admin" ? "page" : undefined}
                  aria-expanded={adminOpen}
                  className={
                    activeNav === "admin" ? styles.navLinkActive : styles.navButton
                  }
                  onClick={() => {
                    setAdminOpen((open) => !open);
                  }}
                  type="button"
                >
                  Admin Panel
                  <span aria-hidden="true" className={styles.caret}>
                    ▾
                  </span>
                </button>
                {adminOpen ? (
                  <ul className={styles.dropdownMenu} id={adminMenuId} role="menu">
                    <li role="none">
                      <button
                        className={styles.dropdownItem}
                        onClick={() => {
                          setAdminOpen(false);
                          onSystemTables();
                        }}
                        role="menuitem"
                        type="button"
                      >
                        System Tables
                      </button>
                    </li>
                    <li role="none">
                      <button
                        className={styles.dropdownItem}
                        onClick={() => {
                          setAdminOpen(false);
                          onBookings();
                        }}
                        role="menuitem"
                        type="button"
                      >
                        Bookings
                      </button>
                    </li>
                    <li role="none">
                      <button
                        className={styles.dropdownItem}
                        onClick={() => {
                          setAdminOpen(false);
                          onUserGroups();
                        }}
                        role="menuitem"
                        type="button"
                      >
                        User Group
                      </button>
                    </li>
                  </ul>
                ) : null}
              </li>
            </ul>
          </div>
        </div>
      </nav>

      <main className={styles.main}>
        {notice ? (
          <div className={styles.systemMessage} role="alert">
            <h2>System Message</h2>
            <p>{notice}</p>
          </div>
        ) : null}
        {children}
      </main>

      <hr className={styles.footerRule} />
      <footer className={styles.footer}>
        <p className={styles.footerApp}>Chamber local-1.0.0</p>
        <p className={styles.footerCopy}>© TELUS {new Date().getFullYear()}</p>
      </footer>
    </div>
  );
}
