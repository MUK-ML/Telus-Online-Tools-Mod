import { useEffect, useMemo, useState } from "react";
import {
  DEMO_TRP_DEVICE_LEADS,
  DEMO_TRP_VENDORS,
  trpProvider,
  type TrpProject,
  type TrpProvider,
  type TrpView
} from "../auth/trp-fixtures";
import { TrpChrome } from "./TrpChrome";
import styles from "./ProjectListPage.module.css";

export interface ProjectListPageProps {
  activeMenu?: "projectList" | "scoreProject";
  pageTitle?: string;
  showAddButton?: boolean;
  notice?: string;
  provider?: TrpProvider;
  onHome: () => void;
  onNavigate: (view: TrpView) => void;
  onNotice?: (message: string | undefined) => void;
  onOpenDetails: (projectId: number) => void;
  onOpenValidationProgress: (projectId: number) => void;
  onAddProject?: () => void;
}

export function ProjectListPage({
  activeMenu = "projectList",
  pageTitle = "Validation Projects - Project List",
  showAddButton = true,
  notice,
  provider,
  onHome,
  onNavigate,
  onNotice,
  onOpenDetails,
  onOpenValidationProgress,
  onAddProject
}: ProjectListPageProps) {
  const [api] = useState(() => provider ?? trpProvider);
  const [projects, setProjects] = useState<TrpProject[]>([]);
  const [showCancelled, setShowCancelled] = useState(false);
  const [years, setYears] = useState("1");
  const [selectedVendors, setSelectedVendors] = useState<string[]>([
    ...DEMO_TRP_VENDORS
  ]);
  const [selectedLeads, setSelectedLeads] = useState<string[]>([
    ...DEMO_TRP_DEVICE_LEADS
  ]);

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
    return projects.filter((project) => {
      if (!showCancelled && project.cancelled) {
        return false;
      }
      if (
        selectedVendors.length > 0 &&
        !selectedVendors.includes(project.vendor)
      ) {
        return false;
      }
      if (
        selectedLeads.length > 0 &&
        project.deviceLead &&
        !selectedLeads.includes(project.deviceLead)
      ) {
        return false;
      }
      return true;
    });
  }, [projects, showCancelled, selectedVendors, selectedLeads]);

  const grouped = visible.reduce<Array<{ vendor: string; rows: TrpProject[] }>>(
    (groups, row) => {
      const existing = groups.find((group) => group.vendor === row.vendor);
      if (existing) {
        existing.rows.push(row);
      } else {
        groups.push({ vendor: row.vendor, rows: [row] });
      }
      return groups;
    },
    []
  );

  const toggleValue = (
    values: string[],
    value: string,
    setter: (next: string[]) => void
  ) => {
    setter(
      values.includes(value)
        ? values.filter((entry) => entry !== value)
        : [...values, value]
    );
  };

  const resetFilters = () => {
    setShowCancelled(false);
    setYears("1");
    setSelectedVendors([...DEMO_TRP_VENDORS]);
    setSelectedLeads([...DEMO_TRP_DEVICE_LEADS]);
    onNotice?.("Filters reset.");
  };

  return (
    <TrpChrome
      activeMenu={activeMenu}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
      pageTitle={pageTitle}
    >
      <div className={styles.layout}>
        <aside aria-label="Filters" className={styles.filters}>
          <div className={styles.filtersHeader}>Filters</div>

          <div className={styles.filterSection}>
            <label className={styles.checkboxRow}>
              <input
                checked={showCancelled}
                onChange={(event) => setShowCancelled(event.target.checked)}
                type="checkbox"
              />
              Show Cancelled Projects
            </label>

            <label className={styles.fieldLabel} htmlFor="show-years">
              Show Projects in:
            </label>
            <select
              id="show-years"
              onChange={(event) => setYears(event.target.value)}
              value={years}
            >
              <option value="1">Past 1 year</option>
              <option value="3">Past 3 years</option>
              <option value="5">Past 5 years</option>
              <option value="30">All years</option>
            </select>
          </div>

          <div className={styles.filterSection}>
            <div className={styles.filterHeading}>
              <h2>Vendor</h2>
              <span className={styles.countBadge}>
                {selectedVendors.length}/{DEMO_TRP_VENDORS.length}
              </span>
            </div>
            <div className={styles.filterControls}>
              <button
                className={styles.filterBtn}
                onClick={() => setSelectedVendors([...DEMO_TRP_VENDORS])}
                type="button"
              >
                Select All
              </button>
              <button
                className={styles.filterBtn}
                onClick={() => setSelectedVendors([])}
                type="button"
              >
                Deselect All
              </button>
            </div>
            <ul className={styles.optionList}>
              {DEMO_TRP_VENDORS.map((vendor) => (
                <li key={vendor}>
                  <label>
                    <input
                      checked={selectedVendors.includes(vendor)}
                      onChange={() =>
                        toggleValue(selectedVendors, vendor, setSelectedVendors)
                      }
                      type="checkbox"
                    />
                    {vendor}
                  </label>
                </li>
              ))}
            </ul>
          </div>

          <div className={styles.filterSection}>
            <div className={styles.filterHeading}>
              <h2>Device Lead</h2>
              <span className={styles.countBadge}>
                {selectedLeads.length}/{DEMO_TRP_DEVICE_LEADS.length}
              </span>
            </div>
            <div className={styles.filterControls}>
              <button
                className={styles.filterBtn}
                onClick={() => setSelectedLeads([...DEMO_TRP_DEVICE_LEADS])}
                type="button"
              >
                Select All
              </button>
              <button
                className={styles.filterBtn}
                onClick={() => setSelectedLeads([])}
                type="button"
              >
                Deselect All
              </button>
            </div>
            <ul className={styles.optionList}>
              {DEMO_TRP_DEVICE_LEADS.map((lead) => (
                <li key={lead}>
                  <label>
                    <input
                      checked={selectedLeads.includes(lead)}
                      onChange={() =>
                        toggleValue(selectedLeads, lead, setSelectedLeads)
                      }
                      type="checkbox"
                    />
                    {lead}
                  </label>
                </li>
              ))}
            </ul>
          </div>

          <button
            className={styles.resetButton}
            onClick={resetFilters}
            type="button"
          >
            Reset All Filters
          </button>
        </aside>

        <div className={styles.content}>
          <table className={styles.table}>
            <thead>
              <tr>
                <th scope="col">Project Name</th>
                <th scope="col">Brand</th>
                <th scope="col">Device Lead</th>
                <th scope="col">Phase</th>
                <th scope="col">Completed Phase</th>
                <th scope="col">Actions</th>
              </tr>
            </thead>
            <tbody>
              {grouped.length === 0 ? (
                <tr>
                  <td className={styles.empty} colSpan={6}>
                    No projects found.
                  </td>
                </tr>
              ) : (
                grouped.flatMap((group) => [
                  <tr className={styles.vendorRow} key={`vendor-${group.vendor}`}>
                    <td colSpan={6}>{group.vendor}</td>
                  </tr>,
                  ...group.rows.map((project) => (
                    <tr key={project.id}>
                      <td>{project.projectName || "\u00a0"}</td>
                      <td>{project.brand || "\u00a0"}</td>
                      <td>{project.deviceLead || "\u00a0"}</td>
                      <td>
                        {project.phase ? `${project.phase} []` : "\u00a0"}
                      </td>
                      <td>
                        {project.completedPhase.length > 0
                          ? project.completedPhase.join(", ")
                          : "\u00a0"}
                      </td>
                      <td className={styles.actions}>
                        <button
                          className={styles.actionButton}
                          onClick={() => onOpenDetails(project.id)}
                          type="button"
                        >
                          Details
                        </button>
                        <button
                          className={styles.actionButton}
                          onClick={() => onOpenValidationProgress(project.id)}
                          type="button"
                        >
                          Validation Progress
                        </button>
                      </td>
                    </tr>
                  ))
                ])
              )}
            </tbody>
          </table>
        </div>
      </div>

      {showAddButton && onAddProject ? (
        <button
          aria-label="Add Project"
          className={styles.fab}
          onClick={onAddProject}
          type="button"
        >
          +
        </button>
      ) : null}
    </TrpChrome>
  );
}
