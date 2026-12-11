import { FormEvent, useEffect, useMemo, useState } from "react";
import {
  VENDORS,
  pcProvider,
  type PcProvider,
  type PcView,
  type Project
} from "../auth/pc-fixtures";
import { PcChrome } from "./PcChrome";
import styles from "./PcShared.module.css";

export type ProjectSortKey =
  | "vendor"
  | "projectName"
  | "commercialName"
  | "model"
  | "consumerM2m"
  | "tier"
  | "date";

export interface ProjectListPageProps {
  notice?: string;
  provider?: PcProvider;
  onHome: () => void;
  onNavigate: (view: PcView) => void;
  onNotice?: (message: string | undefined) => void;
  onEditProject?: (projectId: number) => void;
}

export function ProjectListPage({
  notice,
  provider,
  onHome,
  onNavigate,
  onNotice,
  onEditProject
}: ProjectListPageProps) {
  const [api] = useState(() => provider ?? pcProvider);
  const [projects, setProjects] = useState<Project[]>([]);
  const [vendor, setVendor] = useState("all");
  const [appliedVendor, setAppliedVendor] = useState("all");
  const [openOnly, setOpenOnly] = useState(false);
  const [search, setSearch] = useState("");
  const [appliedSearch, setAppliedSearch] = useState("");
  const [sortKey, setSortKey] = useState<ProjectSortKey>("date");
  const [sortAsc, setSortAsc] = useState(false);
  const [selected, setSelected] = useState<number[]>([]);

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

  const visible = useMemo(() => {
    const query = appliedSearch.trim().toLowerCase();
    const filtered = projects.filter((project) => {
      if (appliedVendor !== "all" && project.vendor !== appliedVendor) {
        return false;
      }
      if (openOnly && !project.open) {
        return false;
      }
      if (!query) {
        return true;
      }
      return `${project.projectName} ${project.vendor} ${project.model} ${project.deviceLead}`
        .toLowerCase()
        .includes(query);
    });

    return [...filtered].sort((left, right) => {
      const leftValue = String(left[sortKey]).toLowerCase();
      const rightValue = String(right[sortKey]).toLowerCase();
      if (leftValue < rightValue) {
        return sortAsc ? -1 : 1;
      }
      if (leftValue > rightValue) {
        return sortAsc ? 1 : -1;
      }
      return 0;
    });
  }, [projects, appliedVendor, openOnly, appliedSearch, sortKey, sortAsc]);

  const toggleSort = (key: ProjectSortKey) => {
    if (sortKey === key) {
      setSortAsc((current) => !current);
      return;
    }
    setSortKey(key);
    setSortAsc(true);
  };

  const handleFilter = (event: FormEvent) => {
    event.preventDefault();
    setAppliedVendor(vendor);
  };

  const handleSearch = (event: FormEvent) => {
    event.preventDefault();
    setAppliedSearch(search);
  };

  return (
    <PcChrome
      activeMenu="projectCharter"
      breadcrumbs={[
        { label: "Home", onClick: onHome },
        { label: "Project Charter", onClick: () => onNavigate("projectList") },
        { label: "Project List" }
      ]}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
    >
      <div className={styles.toolbar}>
        <form className={styles.filterRow} onSubmit={handleFilter}>
          <label htmlFor="vendor-filter">Vendor</label>
          <select
            id="vendor-filter"
            onChange={(event) => setVendor(event.target.value)}
            value={vendor}
          >
            <option value="all">All Vendors</option>
            {VENDORS.map((name) => (
              <option key={name} value={name}>
                {name}
              </option>
            ))}
          </select>
          <button className={styles.secondaryButton} type="submit">
            Filter
          </button>
          <label>
            <input
              checked={openOnly}
              onChange={(event) => setOpenOnly(event.target.checked)}
              type="checkbox"
            />{" "}
            Show Open Projects Only
          </label>
        </form>

        <form className={styles.searchRow} onSubmit={handleSearch}>
          <input
            aria-label="Search term"
            onChange={(event) => setSearch(event.target.value)}
            placeholder="Search"
            type="search"
            value={search}
          />
          <button className={styles.secondaryButton} type="submit">
            Search
          </button>
        </form>
      </div>

      <div className={styles.actionsRow}>
        <button
          className={styles.primaryButton}
          onClick={() => onNavigate("newProject")}
          type="button"
        >
          + Add New Project
        </button>
        <p className={styles.paginationNote}>No more pages</p>
      </div>

      <div className={styles.tableWrap}>
        <table className={styles.table}>
          <thead>
            <tr>
              <th className={styles.center} scope="col">
                <input
                  aria-label="Select all projects"
                  checked={
                    visible.length > 0 &&
                    visible.every((project) => selected.includes(project.id))
                  }
                  onChange={(event) => {
                    setSelected(
                      event.target.checked ? visible.map((project) => project.id) : []
                    );
                  }}
                  type="checkbox"
                />
              </th>
              <th scope="col">MRs</th>
              {(
                [
                  ["vendor", "Vendor"],
                  ["projectName", "Project Name"],
                  ["commercialName", "Commercial Name"],
                  ["model", "Model"],
                  ["consumerM2m", "Consumer/M2M"],
                  ["tier", "Tier"],
                  ["date", "Date"]
                ] as const
              ).map(([key, label]) => (
                <th key={key} scope="col">
                  <button
                    className={styles.sortButton}
                    onClick={() => toggleSort(key)}
                    type="button"
                  >
                    {label}{" "}
                    {sortKey === key ? (sortAsc ? "▲" : "▼") : "↕"}
                  </button>
                </th>
              ))}
              <th scope="col">Device Lead</th>
              <th scope="col">Actions</th>
            </tr>
          </thead>
          <tbody>
            {visible.map((project) => (
              <tr key={project.id}>
                <td className={styles.center}>
                  <input
                    aria-label={`Select ${project.projectName}`}
                    checked={selected.includes(project.id)}
                    onChange={(event) => {
                      setSelected((current) =>
                        event.target.checked
                          ? [...current, project.id]
                          : current.filter((id) => id !== project.id)
                      );
                    }}
                    type="checkbox"
                  />
                </td>
                <td>
                  <span className={styles.badge}>{project.mrsCount}</span>
                </td>
                <td>{project.vendor}</td>
                <td>{project.projectName}</td>
                <td>{project.commercialName}</td>
                <td>{project.model}</td>
                <td>{project.consumerM2m}</td>
                <td>{project.tier}</td>
                <td>{project.date}</td>
                <td>{project.deviceLead}</td>
                <td>
                  <button
                    className={styles.primaryButton}
                    onClick={() =>
                      onEditProject
                        ? onEditProject(project.id)
                        : onNotice?.(
                            `Edit opened for ${project.projectName} (mock).`
                          )
                    }
                    type="button"
                  >
                    ✎ Edit
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </PcChrome>
  );
}
