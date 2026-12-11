import { ReactNode, useEffect, useId, useRef, useState } from "react";
import type { PcView } from "../auth/pc-fixtures";
import styles from "./PcChrome.module.css";

export interface BreadcrumbItem {
  label: string;
  onClick?: () => void;
}

export interface PcChromeProps {
  activeMenu?:
    | "projectCharter"
    | "search"
    | "logAnalyzer"
    | "management"
    | "asBuilt"
    | "admin";
  breadcrumbs: BreadcrumbItem[];
  notice?: string;
  onNavigate: (view: PcView) => void;
  onHome: () => void;
  children: ReactNode;
}

type MenuKey = NonNullable<PcChromeProps["activeMenu"]>;

export function PcChrome({
  activeMenu,
  breadcrumbs,
  notice,
  onNavigate,
  onHome,
  children
}: PcChromeProps) {
  const [openMenu, setOpenMenu] = useState<MenuKey | null>(null);
  const headerRef = useRef<HTMLElement>(null);
  const projectMenuId = useId();
  const searchMenuId = useId();
  const logMenuId = useId();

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

  const go = (view: PcView) => {
    setOpenMenu(null);
    onNavigate(view);
  };

  return (
    <div className={styles.page}>
      <nav aria-label="Project Charter" className={styles.navbar} ref={headerRef}>
        <div className={styles.navbarInner}>
          <button
            aria-label="Project Charter home"
            className={styles.brand}
            onClick={onHome}
            type="button"
          >
            Project Charter
          </button>

          <div className={styles.navMenus}>
            <ul className={styles.navList}>
              <li className={styles.dropdown}>
                <button
                  aria-controls={projectMenuId}
                  aria-expanded={openMenu === "projectCharter"}
                  aria-label="Project Charter menu"
                  className={
                    activeMenu === "projectCharter" ? styles.navActive : styles.navButton
                  }
                  onClick={() => toggle("projectCharter")}
                  type="button"
                >
                  Project Charter
                  <span aria-hidden="true" className={styles.caret}>
                    ▾
                  </span>
                </button>
                {openMenu === "projectCharter" ? (
                  <ul className={styles.dropdownMenu} id={projectMenuId} role="menu">
                    <li role="none">
                      <button
                        className={styles.dropdownItem}
                        onClick={() => go("projectList")}
                        role="menuitem"
                        type="button"
                      >
                        Project List
                      </button>
                    </li>
                    <li role="none">
                      <button
                        className={styles.dropdownItem}
                        onClick={() => go("newProject")}
                        role="menuitem"
                        type="button"
                      >
                        Add a New Project Charter
                      </button>
                    </li>
                    <li role="none">
                      <button
                        className={styles.dropdownItem}
                        onClick={() => go("scheduleOverview")}
                        role="menuitem"
                        type="button"
                      >
                        Schedule Overview
                      </button>
                    </li>
                  </ul>
                ) : null}
              </li>

              <li className={styles.dropdown}>
                <button
                  aria-controls={searchMenuId}
                  aria-expanded={openMenu === "search"}
                  aria-label="Search menu"
                  className={
                    activeMenu === "search" ? styles.navActive : styles.navButton
                  }
                  onClick={() => toggle("search")}
                  type="button"
                >
                  Search
                  <span aria-hidden="true" className={styles.caret}>
                    ▾
                  </span>
                </button>
                {openMenu === "search" ? (
                  <ul className={styles.dropdownMenu} id={searchMenuId} role="menu">
                    <li role="none">
                      <button
                        className={styles.dropdownItem}
                        onClick={() => go("searchProjectData")}
                        role="menuitem"
                        type="button"
                      >
                        🔍 Project Data
                      </button>
                    </li>
                    <li role="none">
                      <button
                        className={styles.dropdownItem}
                        onClick={() => go("searchTaTip")}
                        role="menuitem"
                        type="button"
                      >
                        📄 TA Letter & TIP Document
                      </button>
                    </li>
                    <li role="none">
                      <button
                        className={styles.dropdownItem}
                        onClick={() => go("searchLogs")}
                        role="menuitem"
                        type="button"
                      >
                        ☰ Logs
                      </button>
                    </li>
                  </ul>
                ) : null}
              </li>

              <li className={styles.dropdown}>
                <button
                  aria-controls={logMenuId}
                  aria-expanded={openMenu === "logAnalyzer"}
                  aria-label="Log Analyzer menu"
                  className={
                    activeMenu === "logAnalyzer" ? styles.navActive : styles.navButton
                  }
                  onClick={() => toggle("logAnalyzer")}
                  type="button"
                >
                  Log Analyzer
                  <span aria-hidden="true" className={styles.caret}>
                    ▾
                  </span>
                </button>
                {openMenu === "logAnalyzer" ? (
                  <ul className={styles.dropdownMenu} id={logMenuId} role="menu">
                    <li role="none">
                      <button
                        className={styles.dropdownItem}
                        onClick={() => go("logAnritsuCa")}
                        role="menuitem"
                        type="button"
                      >
                        Anritsu - CA
                      </button>
                    </li>
                    <li role="none">
                      <button
                        className={styles.dropdownItem}
                        onClick={() => go("logLteBands")}
                        role="menuitem"
                        type="button"
                      >
                        Anritsu - LTE Bands
                      </button>
                    </li>
                    <li role="none">
                      <button
                        className={styles.dropdownItem}
                        onClick={() => go("logNrBands")}
                        role="menuitem"
                        type="button"
                      >
                        Anritsu - NR Bands
                      </button>
                    </li>
                    <li role="none">
                      <button
                        className={styles.dropdownItem}
                        onClick={() => go("logEndcCombos")}
                        role="menuitem"
                        type="button"
                      >
                        Anritsu - EN DC Combos with MIMO
                      </button>
                    </li>
                    <li role="none">
                      <button
                        className={styles.dropdownItem}
                        onClick={() => go("logSaCombos")}
                        role="menuitem"
                        type="button"
                      >
                        Anritsu - SA Combos with MIMO
                      </button>
                    </li>
                  </ul>
                ) : null}
              </li>

              <li>
                <button
                  className={
                    activeMenu === "management" ? styles.navActive : styles.navButton
                  }
                  onClick={() => go("management")}
                  type="button"
                >
                  Management
                  <span aria-hidden="true" className={styles.caret}>
                    ▾
                  </span>
                </button>
              </li>
              <li>
                <button
                  className={
                    activeMenu === "asBuilt" ? styles.navActive : styles.navButton
                  }
                  onClick={() => go("asBuilt")}
                  type="button"
                >
                  As-Built Database
                </button>
              </li>
              <li>
                <button
                  className={
                    activeMenu === "admin" ? styles.navActive : styles.navButton
                  }
                  onClick={() => go("adminPanel")}
                  type="button"
                >
                  Admin Panel
                </button>
              </li>
            </ul>
          </div>
        </div>
      </nav>

      <div className={styles.breadcrumbBar}>
        <nav aria-label="Breadcrumb">
          <ol>
            {breadcrumbs.map((item, index) => (
              <li key={`${item.label}-${index}`}>
                {item.onClick ? (
                  <button
                    className={styles.breadcrumbLink}
                    onClick={item.onClick}
                    type="button"
                  >
                    {item.label}
                  </button>
                ) : (
                  <span className={styles.breadcrumbCurrent}>{item.label}</span>
                )}
              </li>
            ))}
          </ol>
        </nav>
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

      <hr className={styles.footerRule} />
      <footer className={styles.footer}>
        <p>Project Charter local-dev</p>
        <p>© TELUS Confidential {new Date().getFullYear()}</p>
      </footer>
    </div>
  );
}
