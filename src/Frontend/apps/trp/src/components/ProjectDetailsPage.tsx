import { useEffect, useState } from "react";
import {
  trpProvider,
  type TrpProject,
  type TrpProvider,
  type TrpView
} from "../auth/trp-fixtures";
import { TrpChrome } from "./TrpChrome";
import styles from "./ProjectDetailsPage.module.css";

export interface ProjectDetailsPageProps {
  projectId: number;
  notice?: string;
  provider?: TrpProvider;
  onHome: () => void;
  onNavigate: (view: TrpView) => void;
  onBackToList: () => void;
  onOpenValidationProgress: (projectId: number) => void;
  onEditProject: (projectId: number) => void;
}

function displayValue(value: string | undefined): string {
  return value?.trim() ? value : "—";
}

export function ProjectDetailsPage({
  projectId,
  notice,
  provider,
  onHome,
  onNavigate,
  onBackToList,
  onOpenValidationProgress,
  onEditProject
}: ProjectDetailsPageProps) {
  const [api] = useState(() => provider ?? trpProvider);
  const [project, setProject] = useState<TrpProject | undefined>();
  const [showChangeLogs, setShowChangeLogs] = useState(false);
  const [showPhaseInfo, setShowPhaseInfo] = useState(false);

  useEffect(() => {
    let cancelled = false;
    void api.getProject(projectId).then((row) => {
      if (!cancelled) {
        setProject(row);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [api, projectId]);

  return (
    <TrpChrome
      activeMenu="projectList"
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
      pageTitle="Validation Projects - Project List - Project Details"
    >
      {!project ? (
        <p className={styles.empty}>Loading project details…</p>
      ) : (
        <>
          <table className={styles.detailTable}>
            <tbody>
              <tr>
                <th scope="row">Vendor</th>
                <td>{displayValue(project.vendor)}</td>
              </tr>
              <tr>
                <th scope="row">Project Name</th>
                <td>{displayValue(project.projectName)}</td>
              </tr>
              <tr>
                <th scope="row">Model Name</th>
                <td>{displayValue(project.modelName)}</td>
              </tr>
              <tr>
                <th scope="row">Model Number</th>
                <td>{displayValue(project.modelNumber)}</td>
              </tr>
              <tr>
                <th scope="row">Brand</th>
                <td>{displayValue(project.brand)}</td>
              </tr>
              <tr>
                <th scope="row">Tier</th>
                <td>{displayValue(project.tier)}</td>
              </tr>
              <tr>
                <th scope="row">Category</th>
                <td>{displayValue(project.category)}</td>
              </tr>
              <tr>
                <th scope="row">Device Lead</th>
                <td>{displayValue(project.deviceLead)}</td>
              </tr>
              <tr>
                <th scope="row">Phase</th>
                <td>
                  <div className={styles.phaseCell}>
                    <span>{displayValue(project.phase)}</span>
                    <button
                      className={styles.phaseInfoButton}
                      onClick={() => setShowPhaseInfo((current) => !current)}
                      type="button"
                    >
                      Phase Info
                    </button>
                    {showPhaseInfo ? (
                      <span className={styles.phaseHint}>
                        {displayValue(project.phaseInfo)}
                      </span>
                    ) : null}
                  </div>
                </td>
              </tr>
              <tr>
                <th scope="row">Project Folder</th>
                <td>{displayValue(project.projectFolder)}</td>
              </tr>
              <tr>
                <th scope="row">In-scope Test Areas</th>
                <td className={styles.mutedCell}>
                  {displayValue(project.inScopeTestAreas)}
                </td>
              </tr>
              <tr>
                <th scope="row">In-scope Scope Bundles</th>
                <td className={styles.mutedCell}>
                  {displayValue(project.inScopeScopeBundles)}
                </td>
              </tr>
              <tr>
                <th scope="row">Details</th>
                <td>{displayValue(project.details)}</td>
              </tr>
              <tr>
                <th scope="row">Status</th>
                <td>{displayValue(project.status)}</td>
              </tr>
              <tr>
                <td className={styles.actions} colSpan={2}>
                  <button
                    className={styles.secondaryButton}
                    onClick={onBackToList}
                    type="button"
                  >
                    Back to Project List
                  </button>
                  <div className={styles.actionGroup}>
                    <button
                      className={styles.secondaryButton}
                      onClick={() => onOpenValidationProgress(projectId)}
                      type="button"
                    >
                      Validation Progress
                    </button>
                    <button
                      className={styles.secondaryButton}
                      onClick={() => onEditProject(projectId)}
                      type="button"
                    >
                      Edit Project
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>

          <div className={styles.changeLogs}>
            <button
              className={styles.changeLogsButton}
              onClick={() => setShowChangeLogs((current) => !current)}
              type="button"
            >
              Show change logs [{showChangeLogs ? "−" : "+"}]
            </button>
            {showChangeLogs ? (
              <p className={styles.changeLogsPanel}>No change logs yet.</p>
            ) : null}
          </div>
        </>
      )}
    </TrpChrome>
  );
}
