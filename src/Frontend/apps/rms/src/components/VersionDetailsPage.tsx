import { useEffect, useState } from "react";
import {
  rmsProvider,
  type RmsProvider,
  type RmsVersionRow,
  type RmsView
} from "../auth/rms-fixtures";
import { RmsChrome } from "./RmsChrome";
import styles from "./VersionDetailsPage.module.css";

export interface VersionDetailsPageProps {
  versionId: number;
  notice?: string;
  provider?: RmsProvider;
  onHome: () => void;
  onNavigate: (view: RmsView) => void;
  onBackToList: () => void;
  onViewRequirements: (versionId: number) => void;
  onEditDetails: (versionId: number) => void;
}

export function VersionDetailsPage({
  versionId,
  notice,
  provider,
  onHome,
  onNavigate,
  onBackToList,
  onViewRequirements,
  onEditDetails
}: VersionDetailsPageProps) {
  const [api] = useState(() => provider ?? rmsProvider);
  const [version, setVersion] = useState<RmsVersionRow | undefined>();

  useEffect(() => {
    let cancelled = false;
    void api.getVersion(versionId).then((row) => {
      if (!cancelled) {
        setVersion(row);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [api, versionId]);

  return (
    <RmsChrome
      activeMenu="development"
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
      pageTitle="Development Tool - Version Details"
    >
      <table className={styles.detailTable}>
        <tbody>
          <tr>
            <th scope="row">Version Name</th>
            <td>{version?.version ?? "—"}</td>
          </tr>
          <tr>
            <th scope="row">In-scope Subjects</th>
            <td>{version ? `${version.subjects},` : "—"}</td>
          </tr>
          <tr>
            <th scope="row">Details</th>
            <td>{version?.details ?? "—"}</td>
          </tr>
          <tr>
            <th scope="row">Status</th>
            <td>{version?.status ?? "—"}</td>
          </tr>
          <tr>
            <td className={styles.actions} colSpan={2}>
              <button
                className={styles.secondaryButton}
                onClick={onBackToList}
                type="button"
              >
                Back to Version List
              </button>
              <div className={styles.actionGroup}>
                <button
                  className={styles.secondaryButton}
                  onClick={() => onViewRequirements(versionId)}
                  type="button"
                >
                  View Requirements
                </button>
                <button
                  className={styles.secondaryButton}
                  onClick={() => onEditDetails(versionId)}
                  type="button"
                >
                  Edit Version Details
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </RmsChrome>
  );
}
