import { useEffect, useMemo, useState } from "react";
import {
  pcProvider,
  type PcProvider,
  type PcView,
  type Project,
  type ScheduleTab
} from "../auth/pc-fixtures";
import { PcChrome } from "./PcChrome";
import styles from "./PcShared.module.css";

export interface ScheduleOverviewPageProps {
  notice?: string;
  provider?: PcProvider;
  onHome: () => void;
  onNavigate: (view: PcView) => void;
}

type SortKey = "startDate" | "endDate" | "taDate";

export function ScheduleOverviewPage({
  notice,
  provider,
  onHome,
  onNavigate,
}: ScheduleOverviewPageProps) {
  const [api] = useState(() => provider ?? pcProvider);
  const [projects, setProjects] = useState<Project[]>([]);
  const [tab, setTab] = useState<ScheduleTab>("inProgress");
  const [sortKey, setSortKey] = useState<SortKey>("startDate");
  const [sortAsc, setSortAsc] = useState(true);

  useEffect(() => {
    let cancelled = false;
    void api.listProjects().then((rows) => {
      if (!cancelled) {
        setProjects(rows);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [api]);

  const rows = useMemo(() => {
    const filtered = projects.filter((project) => project.scheduleBucket === tab);
    return [...filtered].sort((left, right) => {
      const leftValue = left[sortKey];
      const rightValue = right[sortKey];
      if (leftValue < rightValue) {
        return sortAsc ? -1 : 1;
      }
      if (leftValue > rightValue) {
        return sortAsc ? 1 : -1;
      }
      return 0;
    });
  }, [projects, tab, sortKey, sortAsc]);

  const toggleSort = (key: SortKey) => {
    if (sortKey === key) {
      setSortAsc((current) => !current);
      return;
    }
    setSortKey(key);
    setSortAsc(true);
  };

  const isTaWeek = tab === "taWeek";

  return (
    <PcChrome
      activeMenu="projectCharter"
      breadcrumbs={[
        { label: "Home", onClick: onHome },
        { label: "Project Charter", onClick: () => onNavigate("projectList") },
        { label: "Schedule Overview" }
      ]}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
    >
      <ul className={styles.tabs}>
        {(
          [
            ["completed", "Completed (Last 30 Days)"],
            ["inProgress", "In-Progress"],
            ["upcoming", "Upcoming"],
            ["taWeek", "TA Date (Current Week)"]
          ] as const
        ).map(([id, label]) => (
          <li key={id}>
            <button
              className={`${styles.tabButton} ${tab === id ? styles.tabActive : ""}`}
              onClick={() => setTab(id)}
              type="button"
            >
              {label}
            </button>
          </li>
        ))}
      </ul>

      <div className={styles.tableWrap}>
        <table className={styles.table}>
          <thead>
            <tr>
              <th scope="col">Commercial Name</th>
              <th scope="col">Project Name</th>
              <th scope="col">Vendor</th>
              <th scope="col">{isTaWeek ? "Stage" : "Stage Phase"}</th>
              <th scope="col">MR Type</th>
              <th scope="col">
                <button
                  className={styles.sortButton}
                  onClick={() => toggleSort("startDate")}
                  type="button"
                >
                  Start Date {sortKey === "startDate" ? (sortAsc ? "▲" : "▼") : "↕"}
                </button>
              </th>
              <th scope="col">
                <button
                  className={styles.sortButton}
                  onClick={() => toggleSort("endDate")}
                  type="button"
                >
                  End Date {sortKey === "endDate" ? (sortAsc ? "▲" : "▼") : "↕"}
                </button>
              </th>
              {isTaWeek ? (
                <>
                  <th scope="col">Project Details</th>
                  <th scope="col">Brand</th>
                  <th scope="col">
                    <button
                      className={styles.sortButton}
                      onClick={() => toggleSort("taDate")}
                      type="button"
                    >
                      TA Date {sortKey === "taDate" ? (sortAsc ? "▲" : "▼") : "↕"}
                    </button>
                  </th>
                </>
              ) : (
                <>
                  <th scope="col">
                    <button
                      className={styles.sortButton}
                      onClick={() => toggleSort("taDate")}
                      type="button"
                    >
                      TA Date {sortKey === "taDate" ? (sortAsc ? "▲" : "▼") : "↕"}
                    </button>
                  </th>
                  <th scope="col">Project Window</th>
                  <th scope="col">Device Lead</th>
                  <th scope="col">Project Details</th>
                  <th scope="col">Action</th>
                </>
              )}
            </tr>
          </thead>
          <tbody>
            {rows.length === 0 ? (
              <tr>
                <td className={styles.empty} colSpan={isTaWeek ? 10 : 12}>
                  No projects in this view
                </td>
              </tr>
            ) : (
              rows.map((project) => (
                <tr key={project.id}>
                  <td>{project.commercialName}</td>
                  <td>{project.projectName}</td>
                  <td>{project.vendor}</td>
                  <td>{project.stagePhase}</td>
                  <td>{project.mrType}</td>
                  <td>{project.startDate}</td>
                  <td>{project.endDate}</td>
                  {isTaWeek ? (
                    <>
                      <td>{project.details}</td>
                      <td>{project.brand}</td>
                      <td>{project.taDate}</td>
                    </>
                  ) : (
                    <>
                      <td>{project.taDate}</td>
                      <td>{project.projectWindow}</td>
                      <td>
                        <div>{project.deviceLead}</div>
                        <span className={styles.woBadge}>WO: {project.workOrder}</span>
                      </td>
                      <td>{project.details}</td>
                      <td>
                        <button className={styles.primaryButton} type="button">
                          👁 View Project
                        </button>
                      </td>
                    </>
                  )}
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </PcChrome>
  );
}
