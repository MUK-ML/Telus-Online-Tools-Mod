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

export type DocumentSearchMode = "taTip" | "logs";

export interface SearchDocumentsPageProps {
  mode: DocumentSearchMode;
  notice?: string;
  provider?: PcProvider;
  onHome: () => void;
  onNavigate: (view: PcView) => void;
}

export function SearchDocumentsPage({
  mode,
  notice,
  provider,
  onHome,
  onNavigate,
}: SearchDocumentsPageProps) {
  const [api] = useState(() => provider ?? pcProvider);
  const [projects, setProjects] = useState<Project[]>([]);
  const [vendor, setVendor] = useState("all");
  const [appliedVendor, setAppliedVendor] = useState("all");
  const [openOnly, setOpenOnly] = useState(false);
  const [search, setSearch] = useState("");
  const [appliedSearch, setAppliedSearch] = useState("");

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
    return projects.filter((project) => {
      if (appliedVendor !== "all" && project.vendor !== appliedVendor) {
        return false;
      }
      if (openOnly && !project.open) {
        return false;
      }
      if (!query) {
        return true;
      }
      return `${project.projectName} ${project.vendor} ${project.model}`
        .toLowerCase()
        .includes(query);
    });
  }, [projects, appliedVendor, openOnly, appliedSearch]);

  const handleFilter = (event: FormEvent) => {
    event.preventDefault();
    setAppliedVendor(vendor);
  };

  const handleSearch = (event: FormEvent) => {
    event.preventDefault();
    setAppliedSearch(search);
  };

  const title = mode === "taTip" ? "TA Letter & TIP Document" : "Logs";

  return (
    <PcChrome
      activeMenu="search"
      breadcrumbs={[
        { label: "Home", onClick: onHome },
        { label: "Search", onClick: () => onNavigate("searchProjectData") },
        { label: title }
      ]}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
    >
      <div className={styles.toolbar}>
        <form className={styles.filterRow} onSubmit={handleFilter}>
          <label htmlFor={`${mode}-vendor`}>Vendor</label>
          <select
            id={`${mode}-vendor`}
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
            {mode === "logs" ? "Show Open" : "Show Open Projects Only"}
          </label>
        </form>

        <form className={styles.searchRow} onSubmit={handleSearch}>
          <input
            aria-label="Search term"
            onChange={(event) => setSearch(event.target.value)}
            placeholder="Search term"
            type="search"
            value={search}
          />
          <button className={styles.secondaryButton} type="submit">
            Search
          </button>
        </form>
      </div>

      <div className={styles.actionsRow}>
        <span />
        <p className={styles.paginationNote}>No more pages</p>
      </div>

      <div className={styles.tableWrap}>
        <table className={styles.table}>
          <thead>
            <tr>
              <th scope="col">MRs</th>
              <th scope="col">Vendor</th>
              <th scope="col">Project Name</th>
              <th scope="col">Commercial Name</th>
              <th scope="col">Model</th>
              <th scope="col">Consumer/M2M</th>
              <th scope="col">Tier</th>
              {mode === "taTip" ? (
                <>
                  <th scope="col">TA Letter</th>
                  <th scope="col">TIP Document</th>
                </>
              ) : (
                <>
                  <th scope="col">B4 Log</th>
                  <th scope="col">B8 Log</th>
                  <th scope="col">B19 Log</th>
                </>
              )}
            </tr>
          </thead>
          <tbody>
            {visible.map((project) => (
              <tr key={project.id}>
                <td>
                  <span className={styles.badge}>{project.mrsCount}</span>
                </td>
                <td>{project.vendor}</td>
                <td>{project.projectName}</td>
                <td>{project.commercialName}</td>
                <td>{project.model}</td>
                <td>{project.consumerM2m}</td>
                <td>{project.tier}</td>
                {mode === "taTip" ? (
                  <>
                    <td>{project.taLetter}</td>
                    <td>{project.tipDocument}</td>
                  </>
                ) : (
                  <>
                    <td>{project.b4Log}</td>
                    <td>{project.b8Log}</td>
                    <td>{project.b19Log}</td>
                  </>
                )}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </PcChrome>
  );
}
