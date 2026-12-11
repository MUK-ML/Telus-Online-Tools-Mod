import { ReactNode, useEffect, useId, useRef, useState } from "react";
import type { RmsView } from "../auth/rms-fixtures";
import styles from "./RmsChrome.module.css";

export interface RmsChromeProps {
  activeMenu?: "development" | "myTools";
  pageTitle: string;
  notice?: string;
  onHome: () => void;
  onNavigate: (view: RmsView) => void;
  children: ReactNode;
}

type MenuKey = "development" | "myTools";

export function RmsChrome({
  activeMenu,
  pageTitle,
  notice,
  onHome,
  onNavigate,
  children
}: RmsChromeProps) {
  const [openMenu, setOpenMenu] = useState<MenuKey | null>(null);
  const headerRef = useRef<HTMLElement>(null);
  const developmentMenuId = useId();
  const myToolsMenuId = useId();

  useEffect(() => {
    const onPointerDown = (event: MouseEvent) => {
      if (!headerRef.current?.contains(event.target as Node)) {
        setOpenMenu(null);
      }
    };
    document.addEventListener("mousedown", onPointerDown);
    return () => document.removeEventListener("mousedown", onPointerDown);
  }, []);

  const toggle = (key: MenuKey) => {
    setOpenMenu((current) => (current === key ? null : key));
  };

  const go = (view: RmsView) => {
    setOpenMenu(null);
    onNavigate(view);
  };

  return (
    <div className={styles.page}>
      <nav aria-label="RMS" className={styles.navbar} ref={headerRef}>
        <div className={styles.navbarInner}>
          <button
            aria-label="RMS home"
            className={styles.brand}
            onClick={onHome}
            type="button"
          >
            RMS
          </button>

          <ul className={styles.navList}>
            <li className={styles.dropdown}>
              <button
                aria-controls={developmentMenuId}
                aria-expanded={openMenu === "development"}
                aria-label="Development Tool menu"
                className={
                  activeMenu === "development" ? styles.navActive : styles.navButton
                }
                onClick={() => toggle("development")}
                type="button"
              >
                Development Tool
                <span aria-hidden="true" className={styles.caret}>
                  ▾
                </span>
              </button>
              {openMenu === "development" ? (
                <ul className={styles.dropdownMenu} id={developmentMenuId} role="menu">
                  <li role="none">
                    <button
                      className={styles.dropdownItem}
                      onClick={() => go("overview")}
                      role="menuitem"
                      type="button"
                    >
                      Requirement Overview
                    </button>
                  </li>
                  <li role="none">
                    <button
                      className={styles.dropdownItem}
                      onClick={() => go("editor")}
                      role="menuitem"
                      type="button"
                    >
                      Requirement Editor
                    </button>
                  </li>
                </ul>
              ) : null}
            </li>

            <li className={styles.dropdown}>
              <button
                aria-controls={myToolsMenuId}
                aria-expanded={openMenu === "myTools"}
                aria-label="My Tools menu"
                className={
                  activeMenu === "myTools" ? styles.navActive : styles.navButton
                }
                onClick={() => toggle("myTools")}
                type="button"
              >
                My Tools
                <span aria-hidden="true" className={styles.caret}>
                  ▾
                </span>
              </button>
              {openMenu === "myTools" ? (
                <ul className={styles.dropdownMenu} id={myToolsMenuId} role="menu">
                  <li role="none">
                    <button
                      className={styles.dropdownItem}
                      onClick={() => go("admin")}
                      role="menuitem"
                      type="button"
                    >
                      Admin Tool
                    </button>
                  </li>
                </ul>
              ) : null}
            </li>
          </ul>
        </div>
      </nav>

      <div className={styles.titleBar}>
        <h1>{pageTitle}</h1>
      </div>

      <main className={styles.main}>
        {notice ? (
          <div className={styles.systemMessage} role="alert">
            <h2>System Message</h2>
            <p>{notice}</p>
          </div>
        ) : null}
        {children}
      </main>

      <footer className={styles.footer}>
        <p>TELUS Confidential || RMS Tool local-dev — TELUS © {new Date().getFullYear()}</p>
      </footer>
    </div>
  );
}
