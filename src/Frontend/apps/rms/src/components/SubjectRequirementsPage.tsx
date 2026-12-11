import { useEffect, useState } from "react";
import {
  rmsProvider,
  type RmsProvider,
  type RmsVersionRow,
  type RmsView
} from "../auth/rms-fixtures";
import { RmsChrome } from "./RmsChrome";
import styles from "./SubjectRequirementsPage.module.css";

export interface SubjectRequirementsPageProps {
  versionId: number;
  subjectName?: string;
  notice?: string;
  provider?: RmsProvider;
  onHome: () => void;
  onNavigate: (view: RmsView) => void;
  onBackToSubjectList: () => void;
  onNotice?: (message: string | undefined) => void;
}

type TabId = "technical" | "visualAids";

export function SubjectRequirementsPage({
  versionId,
  subjectName = "GEN",
  notice,
  provider,
  onHome,
  onNavigate,
  onBackToSubjectList,
  onNotice
}: SubjectRequirementsPageProps) {
  const [api] = useState(() => provider ?? rmsProvider);
  const [version, setVersion] = useState<RmsVersionRow | undefined>();
  const [activeTab, setActiveTab] = useState<TabId>("technical");
  const [telusOption, setTelusOption] = useState("TELUS v");
  const [deviceOption, setDeviceOption] = useState("Smartphone v");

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

  const versionLabel = version?.version ?? "—";

  return (
    <RmsChrome
      activeMenu="development"
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
      pageTitle={`Development Tool - Subject Requirements (${subjectName})`}
    >
      <div className={styles.toolbar}>
        <div className={styles.generateGroup}>
          <button
            className={styles.secondaryButton}
            onClick={() => onNotice?.("Generate Spec started (mock).")}
            type="button"
          >
            Generate Spec
          </button>
          <label className={styles.inlineLabel}>
            for
            <select
              aria-label="Generate Spec target"
              onChange={(event) => setTelusOption(event.target.value)}
              value={telusOption}
            >
              <option value="TELUS v">TELUS v</option>
              <option value="TELUS">TELUS</option>
            </select>
          </label>
          <button
            className={styles.secondaryButton}
            onClick={() => onNotice?.("Generate CM started (mock).")}
            type="button"
          >
            Generate CM
          </button>
          <label className={styles.visuallyHidden} htmlFor="device-category-option">
            Device category
          </label>
          <select
            id="device-category-option"
            onChange={(event) => setDeviceOption(event.target.value)}
            value={deviceOption}
          >
            <option value="Smartphone v">Smartphone v</option>
            <option value="Tablet v">Tablet v</option>
            <option value="CM v">CM v</option>
          </select>
        </div>
      </div>

      <div className={styles.panel}>
        <ul className={styles.tabs} role="tablist">
          <li role="presentation">
            <button
              aria-selected={activeTab === "technical"}
              className={
                activeTab === "technical" ? styles.tabActive : styles.tab
              }
              onClick={() => setActiveTab("technical")}
              role="tab"
              type="button"
            >
              Technical Requirements
            </button>
          </li>
          <li role="presentation">
            <button
              aria-selected={activeTab === "visualAids"}
              className={
                activeTab === "visualAids" ? styles.tabActive : styles.tab
              }
              onClick={() => setActiveTab("visualAids")}
              role="tab"
              type="button"
            >
              Visual Aids
            </button>
          </li>
        </ul>

        {activeTab === "technical" ? (
          <div className={styles.tabPanel} role="tabpanel">
            <div className={styles.sectionBar}>
              {subjectName} - Technical Requirements ({versionLabel})
            </div>
            <table className={styles.table}>
              <thead>
                <tr>
                  <th rowSpan={2} scope="col">
                    Spec ID
                  </th>
                  <th rowSpan={2} scope="col">
                    Specification
                  </th>
                  <th rowSpan={2} scope="col">
                    Req Lvl
                  </th>
                  <th colSpan={3} scope="colgroup">
                    Device Category
                  </th>
                  <th rowSpan={2} scope="col">
                    Inscope Brands
                  </th>
                  <th rowSpan={2} scope="col">
                    Exclude From Spec
                  </th>
                </tr>
                <tr>
                  <th scope="col">S</th>
                  <th scope="col">T</th>
                  <th scope="col">CM</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td className={styles.empty} colSpan={8}>
                    No technical requirements found.
                  </td>
                </tr>
              </tbody>
            </table>
            <div className={styles.referencesBar}>References</div>
          </div>
        ) : (
          <div className={styles.tabPanel} role="tabpanel">
            <div className={styles.sectionBar}>{subjectName} - Visual Aids</div>
            <p className={styles.emptyMessage}>No Visual Aids found.</p>
          </div>
        )}

        <div className={styles.footerBar}>
          <button
            className={styles.secondaryButton}
            onClick={onBackToSubjectList}
            type="button"
          >
            Back To Subject List
          </button>
        </div>
      </div>
    </RmsChrome>
  );
}
