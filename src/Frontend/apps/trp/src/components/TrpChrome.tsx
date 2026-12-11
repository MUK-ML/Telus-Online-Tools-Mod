import { ReactNode } from "react";
import type { TrpView } from "../auth/trp-fixtures";
import styles from "./TrpChrome.module.css";

export interface TrpChromeProps {
  activeMenu: "projectList" | "scoreProject" | "adminTool";
  pageTitle: string;
  notice?: string;
  onHome: () => void;
  onNavigate: (view: TrpView) => void;
  children: ReactNode;
}

export function TrpChrome({
  activeMenu,
  pageTitle,
  notice,
  onHome,
  onNavigate,
  children
}: TrpChromeProps) {
  return (
    <div className={styles.page}>
      <nav aria-label="TRP" className={styles.navbar}>
        <div className={styles.navbarInner}>
          <button
            aria-label="TRP home"
            className={styles.brand}
            onClick={onHome}
            type="button"
          >
            TRP
          </button>

          <ul className={styles.navList}>
            <li>
              <button
                aria-current={activeMenu === "projectList" ? "page" : undefined}
                className={
                  activeMenu === "projectList" ? styles.navActive : styles.navButton
                }
                onClick={() => onNavigate("projectList")}
                type="button"
              >
                Project List
              </button>
            </li>
            <li>
              <button
                aria-current={
                  activeMenu === "scoreProject" ? "page" : undefined
                }
                className={
                  activeMenu === "scoreProject" ? styles.navActive : styles.navButton
                }
                onClick={() => onNavigate("scoreProject")}
                type="button"
              >
                SCORE Project
              </button>
            </li>
            <li>
              <button
                aria-current={activeMenu === "adminTool" ? "page" : undefined}
                className={
                  activeMenu === "adminTool" ? styles.navActive : styles.navButton
                }
                onClick={() => onNavigate("adminTool")}
                type="button"
              >
                Admin Tool
              </button>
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
        <p>TELUS Confidential || TRP local-dev — TELUS © {new Date().getFullYear()}</p>
      </footer>
    </div>
  );
}
