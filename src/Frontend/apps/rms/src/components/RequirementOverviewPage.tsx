import { useEffect, useState } from "react";
import {
  rmsProvider,
  type RmsProvider,
  type RmsVersionRow,
  type RmsView
} from "../auth/rms-fixtures";
import { RmsChrome } from "./RmsChrome";
import styles from "./RequirementOverviewPage.module.css";

export interface RequirementOverviewPageProps {
  notice?: string;
  provider?: RmsProvider;
  onHome: () => void;
  onNavigate: (view: RmsView) => void;
  onNotice?: (message: string | undefined) => void;
  onOpenDetails: (versionId: number) => void;
  onOpenRequirements: (versionId: number) => void;
}

export function RequirementOverviewPage({
  notice,
  provider,
  onHome,
  onNavigate,
  onNotice,
  onOpenDetails,
  onOpenRequirements
}: RequirementOverviewPageProps) {
  const [api] = useState(() => provider ?? rmsProvider);
  const [versions, setVersions] = useState<RmsVersionRow[]>([]);

  useEffect(() => {
    let cancelled = false;
    void api.listVersions().then((rows) => {
      if (!cancelled) {
        setVersions(rows);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [api]);

  const grouped = versions.reduce<Array<{ status: string; rows: RmsVersionRow[] }>>(
    (groups, row) => {
      const existing = groups.find((group) => group.status === row.status);
      if (existing) {
        existing.rows.push(row);
      } else {
        groups.push({ status: row.status, rows: [row] });
      }
      return groups;
    },
    []
  );

  return (
    <RmsChrome
      activeMenu="development"
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
      pageTitle="Development Tool - Requirement Overview"
    >
      <div className={styles.panel}>
        <div className={styles.toolbar}>
          <button
            className={styles.secondaryButton}
            onClick={() => {
              onNavigate("delta");
              onNotice?.("Opened Delta Generator (mock).");
            }}
            type="button"
          >
            Delta Generator
          </button>
          <button
            className={styles.secondaryButton}
            onClick={() => {
              onNavigate("addVersion");
              onNotice?.("Opened Add New Version (mock).");
            }}
            type="button"
          >
            Add New Version
          </button>
        </div>

        <table className={styles.table}>
          <thead>
            <tr>
              <th scope="col">Status</th>
              <th scope="col">Version</th>
              <th scope="col">Subjects</th>
              <th scope="col">
                <span className={styles.visuallyHidden}>Actions</span>
              </th>
            </tr>
          </thead>
          <tbody>
            {grouped.length === 0 ? (
              <tr>
                <td className={styles.empty} colSpan={4}>
                  No Requirement versions found.
                </td>
              </tr>
            ) : (
              grouped.flatMap((group) => [
                <tr className={styles.statusRow} key={`status-${group.status}`}>
                  <td colSpan={4}>{group.status}</td>
                </tr>,
                ...group.rows.map((row) => (
                  <tr key={row.id}>
                    <td />
                    <td>{row.version}</td>
                    <td>{row.subjects}</td>
                    <td className={styles.actions}>
                      <button
                        className={styles.secondaryButton}
                        onClick={() => onOpenRequirements(row.id)}
                        type="button"
                      >
                        View Requirements
                      </button>
                      <button
                        className={styles.secondaryButton}
                        onClick={() => onOpenDetails(row.id)}
                        type="button"
                      >
                        Details
                      </button>
                    </td>
                  </tr>
                ))
              ])
            )}
          </tbody>
        </table>
      </div>
    </RmsChrome>
  );
}
