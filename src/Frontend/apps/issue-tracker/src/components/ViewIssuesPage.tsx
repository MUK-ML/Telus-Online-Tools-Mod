import { useEffect, useMemo, useState } from "react";
import {
  FILTER_OPTIONS,
  PROFILE_OPTIONS,
  PROJECT_OPTIONS,
  VENDOR_OPTIONS,
  itProvider,
  type IssueRow,
  type ItProvider,
  type ItView
} from "../auth/it-fixtures";
import { ItChrome } from "./ItChrome";
import styles from "./ItShared.module.css";

export interface ViewIssuesPageProps {
  displayName: string;
  notice?: string;
  provider?: ItProvider;
  onHome: () => void;
  onNavigate: (view: ItView) => void;
  onNotice?: (message: string | undefined) => void;
  onOpenIssue?: (issueId: number) => void;
}

export function ViewIssuesPage({
  displayName,
  notice,
  provider,
  onHome,
  onNavigate,
  onNotice,
  onOpenIssue
}: ViewIssuesPageProps) {
  const [api] = useState(() => provider ?? itProvider);
  const [issues, setIssues] = useState<IssueRow[]>([]);
  const [vendor, setVendor] = useState(VENDOR_OPTIONS[0]);
  const [project, setProject] = useState(PROJECT_OPTIONS[0]);
  const [profile, setProfile] = useState(PROFILE_OPTIONS[0]);
  const [filter, setFilter] = useState(FILTER_OPTIONS[0]);
  const [includeDeleted, setIncludeDeleted] = useState(false);
  const [searchQuery, setSearchQuery] = useState("");
  const [reloadToken, setReloadToken] = useState(0);

  useEffect(() => {
    let cancelled = false;
    void api.listIssues(includeDeleted).then((rows) => {
      if (!cancelled) {
        setIssues(rows);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [api, includeDeleted, reloadToken]);

  const visible = useMemo(() => {
    const query = searchQuery.trim().toLowerCase();
    return issues.filter((issue) => {
      if (vendor !== "All Vendors" && issue.vendor !== vendor) {
        return false;
      }
      if (project !== "All Projects" && issue.project !== project) {
        return false;
      }
      if (filter === "Open Issues" && issue.status !== "Open") {
        return false;
      }
      if (filter === "Closed Issues" && issue.status !== "Closed") {
        return false;
      }
      if (filter === "Priority 1" && issue.priority !== "Priority 1") {
        return false;
      }
      if (!query) {
        return true;
      }
      return `${issue.issueNumber} ${issue.brief} ${issue.status}`
        .toLowerCase()
        .includes(query);
    });
  }, [issues, vendor, project, filter, searchQuery]);

  const handleDelete = async (issue: IssueRow) => {
    await api.deleteIssue(issue.id);
    onNotice?.(`Issue #${issue.issueNumber} marked deleted (mock).`);
    setReloadToken((current) => current + 1);
  };

  return (
    <ItChrome
      activeMenu="viewIssues"
      displayName={displayName}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
      onSearch={(query) => {
        setSearchQuery(query);
        onNotice?.(
          query
            ? `Search applied for "${query}".`
            : "Search cleared."
        );
      }}
    >
      <div className={styles.toolbar}>
        <label className={styles.visuallyHidden} htmlFor="vendor-select">
          Vendor
        </label>
        <select
          id="vendor-select"
          onChange={(event) => setVendor(event.target.value)}
          value={vendor}
        >
          {VENDOR_OPTIONS.map((option) => (
            <option key={option} value={option}>
              {option}
            </option>
          ))}
        </select>

        <label className={styles.visuallyHidden} htmlFor="project-select">
          Project
        </label>
        <select
          id="project-select"
          onChange={(event) => setProject(event.target.value)}
          value={project}
        >
          {PROJECT_OPTIONS.map((option) => (
            <option key={option} value={option}>
              {option}
            </option>
          ))}
        </select>

        <label className={styles.visuallyHidden} htmlFor="profile-select">
          Profile
        </label>
        <select
          id="profile-select"
          onChange={(event) => setProfile(event.target.value)}
          value={profile}
        >
          {PROFILE_OPTIONS.map((option) => (
            <option key={option} value={option}>
              {option}
            </option>
          ))}
        </select>

        <label className={styles.visuallyHidden} htmlFor="filter-select">
          Filter
        </label>
        <select
          id="filter-select"
          onChange={(event) => setFilter(event.target.value)}
          value={filter}
        >
          {FILTER_OPTIONS.map((option) => (
            <option key={option} value={option}>
              {option}
            </option>
          ))}
        </select>

        <button
          className={styles.exportLink}
          onClick={() =>
            onNotice?.(
              `Export to Excel prepared for ${visible.length} issue(s) using ${profile} (mock).`
            )
          }
          type="button"
        >
          <span aria-hidden="true">📗</span> Export to Excel
        </button>

        <label className={styles.deletedToggle}>
          <input
            checked={includeDeleted}
            onChange={(event) => setIncludeDeleted(event.target.checked)}
            type="checkbox"
          />
          Include deleted Issues
        </label>

        <div className={styles.pagination} aria-label="Pagination">
          <span>{visible.length} rows</span>
          <button disabled type="button">
            «
          </button>
          <button disabled type="button">
            ‹
          </button>
          <button className={styles.paginationCurrent} type="button">
            1
          </button>
          <button disabled type="button">
            ›
          </button>
          <button disabled type="button">
            »
          </button>
        </div>
      </div>

      <div className={styles.tableWrap}>
        <table className={styles.table}>
          <thead>
            <tr>
              <th className={styles.center} scope="col">
                Action
              </th>
              <th scope="col">Issue #</th>
              <th scope="col">Brief</th>
              <th scope="col">Status</th>
              <th scope="col">Date Discovered</th>
              <th scope="col">Days Opened</th>
            </tr>
          </thead>
          <tbody>
            {visible.length === 0 ? (
              <tr className={styles.emptyRow}>
                <td colSpan={6}>No issues match the current filters.</td>
              </tr>
            ) : (
              visible.map((issue) => (
                <tr key={issue.id}>
                  <td className={styles.center}>
                    {!issue.deleted ? (
                      <button
                        aria-label={`Delete issue ${issue.issueNumber}`}
                        className={styles.deleteButton}
                        onClick={() => void handleDelete(issue)}
                        type="button"
                      >
                        ✕
                      </button>
                    ) : (
                      "—"
                    )}
                  </td>
                  <td>
                    <button
                      aria-label={`Open issue ${issue.issueNumber}`}
                      className={styles.issueLink}
                      onClick={() => onOpenIssue?.(issue.id)}
                      type="button"
                    >
                      {issue.issueNumber}
                    </button>
                  </td>
                  <td>{issue.brief}</td>
                  <td>{issue.status}</td>
                  <td>{issue.dateDiscovered}</td>
                  <td>{issue.daysOpened}</td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </ItChrome>
  );
}
