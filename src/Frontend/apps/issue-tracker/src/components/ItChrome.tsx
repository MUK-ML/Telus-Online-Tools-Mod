import { FormEvent, ReactNode, useState } from "react";
import type { ItView } from "../auth/it-fixtures";
import styles from "./ItChrome.module.css";

export interface ItChromeProps {
  displayName: string;
  groupName?: string;
  activeMenu: ItView;
  notice?: string;
  showSearch?: boolean;
  onNavigate: (view: ItView) => void;
  onHome: () => void;
  onSearch?: (query: string) => void;
  children: ReactNode;
}

const MENU_ITEMS: Array<{ view: ItView; label: string }> = [
  { view: "viewIssues", label: "View Issues" },
  { view: "addIssue", label: "Add Issue" },
  { view: "users", label: "Users" },
  { view: "groups", label: "Groups" },
  { view: "systemTables", label: "System Tables" },
  { view: "tipDocuments", label: "TIP Documents" },
  { view: "export", label: "Export" },
  { view: "import", label: "Import" },
  { view: "reports", label: "Reports" }
];

function resolveActiveMenu(activeMenu: ItView): ItView {
  if (activeMenu === "editIssue") {
    return "viewIssues";
  }
  if (activeMenu === "addUser") {
    return "users";
  }
  if (activeMenu === "addGroup") {
    return "groups";
  }
  return activeMenu;
}

export function ItChrome({
  activeMenu,
  notice,
  showSearch = true,
  onNavigate,
  onHome,
  onSearch,
  children
}: ItChromeProps) {
  const [searchText, setSearchText] = useState("");
  const currentMenu = resolveActiveMenu(activeMenu);

  const handleSearch = (event: FormEvent) => {
    event.preventDefault();
    onSearch?.(searchText.trim());
  };

  return (
    <div className={styles.page}>
      <nav aria-label="Issue Tracker" className={styles.navbar}>
        <div className={styles.navbarInner}>
          <button
            aria-label="Issue Tracker home"
            className={styles.brand}
            onClick={onHome}
            type="button"
          >
            Issue Tracker
          </button>

          <ul className={styles.navList}>
            {MENU_ITEMS.map((item) => {
              const active = currentMenu === item.view;
              return (
                <li key={item.view}>
                  <button
                    aria-current={active ? "page" : undefined}
                    className={active ? styles.navActive : styles.navButton}
                    onClick={() => onNavigate(item.view)}
                    type="button"
                  >
                    {item.label}
                  </button>
                </li>
              );
            })}
          </ul>
        </div>
      </nav>

      {showSearch ? (
        <div className={styles.fastAccess}>
          <form className={styles.searchForm} onSubmit={handleSearch}>
            <label className={styles.visuallyHidden} htmlFor="issue-quick-search">
              Issue number(s) / Keywords
            </label>
            <input
              id="issue-quick-search"
              onChange={(event) => setSearchText(event.target.value)}
              placeholder="Issue number(s) / Keywords"
              type="search"
              value={searchText}
            />
            <button type="submit">Search</button>
          </form>
        </div>
      ) : null}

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
        <ul aria-label="Headers legend" className={styles.legend}>
          <li className={styles.legendTitle}>Headers Legend:</li>
          <li>
            <span
              aria-hidden="true"
              className={`${styles.swatch} ${styles.filterSwatch}`}
            />
            Filter Applied
          </li>
          <li>
            <span
              aria-hidden="true"
              className={`${styles.swatch} ${styles.orderSwatch}`}
            />
            Order Applied
          </li>
          <li>
            <span
              aria-hidden="true"
              className={`${styles.swatch} ${styles.bothSwatch}`}
            />
            Filter &amp; Order Applied
          </li>
        </ul>
        <p className={styles.footerMeta}>
          Issue Tracker local-dev — Local Dev 2026 — TELUS Confidential
        </p>
      </footer>
    </div>
  );
}
