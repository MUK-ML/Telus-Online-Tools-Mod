import { useEffect, useState } from "react";
import {
  ISSUE_TABS,
  itProvider,
  type IssueDetail,
  type IssueTabId,
  type ItProvider,
  type ItView
} from "../auth/it-fixtures";
import { ItChrome } from "./ItChrome";
import styles from "./EditIssuePage.module.css";

export interface EditIssuePageProps {
  issueId: number;
  displayName: string;
  notice?: string;
  provider?: ItProvider;
  onHome: () => void;
  onNavigate: (view: ItView) => void;
  onNotice?: (message: string | undefined) => void;
  onBackToList: () => void;
}

export function EditIssuePage({
  issueId,
  displayName,
  notice,
  provider,
  onHome,
  onNavigate,
  onNotice,
  onBackToList
}: EditIssuePageProps) {
  const [api] = useState(() => provider ?? itProvider);
  const [issue, setIssue] = useState<IssueDetail | undefined>();
  const [activeTab, setActiveTab] = useState<IssueTabId>("submission");
  const [showLockedBanner, setShowLockedBanner] = useState(true);

  useEffect(() => {
    let cancelled = false;
    void api.getIssue(issueId).then((row) => {
      if (!cancelled) {
        setIssue(row);
        setShowLockedBanner(Boolean(row?.lockedByCategory));
        setActiveTab("submission");
      }
    });
    return () => {
      cancelled = true;
    };
  }, [api, issueId]);

  const title = issue
    ? `Edit Issue number ${issue.issueNumber} :: ${issue.brief}`
    : "Edit Issue";

  const renderValue = (value: string) =>
    value.trim() ? (
      <span className={styles.value}>{value}</span>
    ) : (
      <span className={styles.emptyValue}>—</span>
    );

  return (
    <ItChrome
      activeMenu="viewIssues"
      displayName={displayName}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
      showSearch={false}
    >
      {issue?.lockedByCategory && showLockedBanner ? (
        <div className={styles.lockedBanner} role="alert">
          <p>The Issue is locked. It belongs to a different category.</p>
          <button
            aria-label="Dismiss locked message"
            onClick={() => setShowLockedBanner(false)}
            type="button"
          >
            ×
          </button>
        </div>
      ) : null}

      {!issue ? (
        <div className={styles.panel}>
          <p>Issue not found.</p>
          <button onClick={onBackToList} type="button">
            Back to View Issues
          </button>
        </div>
      ) : (
        <section aria-label={title} className={styles.panel}>
          <h1 className={styles.legend}>{title}</h1>
          <h2 className={styles.projectTitle}>Project: {issue.projectCodeName}</h2>

          <div className={styles.actions}>
            <button
              disabled={issue.lockedByCategory}
              onClick={() =>
                onNotice?.(
                  issue.lockedByCategory
                    ? "Issue is locked and cannot be saved."
                    : `Issue #${issue.issueNumber} saved (mock).`
                )
              }
              type="button"
            >
              Save
            </button>
            <button
              disabled={issue.lockedByCategory}
              onClick={() => {
                onNotice?.(`Issue #${issue.issueNumber} saved (mock).`);
                onBackToList();
              }}
              type="button"
            >
              Save &amp; Exit
            </button>
            <button onClick={onBackToList} type="button">
              Back to View Issues
            </button>
          </div>

          <ul className={styles.tabs} role="tablist">
            {ISSUE_TABS.map((tab) => (
              <li key={tab.id}>
                <button
                  aria-selected={activeTab === tab.id}
                  className={
                    activeTab === tab.id ? styles.tabActive : styles.tab
                  }
                  onClick={() => setActiveTab(tab.id)}
                  role="tab"
                  type="button"
                >
                  {tab.label}
                </button>
              </li>
            ))}
          </ul>

          {activeTab === "submission" ? (
            <table className={styles.fieldTable}>
              <tbody>
                <tr>
                  <th scope="row">
                    <span className={styles.required}>*</span> Issue Brief
                    <span aria-hidden="true" className={styles.handle}>
                      ⋮⋮
                    </span>
                  </th>
                  <td>{renderValue(issue.brief)}</td>
                </tr>
                <tr>
                  <th scope="row">
                    <span className={styles.required}>*</span> Project Code name
                    <span aria-hidden="true" className={styles.handle}>
                      ⋮⋮
                    </span>
                  </th>
                  <td>{renderValue(issue.projectCodeName)}</td>
                </tr>
                <tr>
                  <th scope="row">
                    <span className={styles.required}>*</span> Issue State
                    <span aria-hidden="true" className={styles.handle}>
                      ⋮⋮
                    </span>
                  </th>
                  <td>{renderValue(issue.status)}</td>
                </tr>
                <tr>
                  <th scope="row">
                    Category
                    <span aria-hidden="true" className={styles.handle}>
                      ⋮⋮
                    </span>
                  </th>
                  <td>{renderValue(issue.category)}</td>
                </tr>
                <tr>
                  <th scope="row">
                    Functional Area
                    <span aria-hidden="true" className={styles.handle}>
                      ⋮⋮
                    </span>
                  </th>
                  <td>{renderValue(issue.functionalArea)}</td>
                </tr>
                <tr>
                  <th scope="row">
                    Found in Phase
                    <span aria-hidden="true" className={styles.handle}>
                      ⋮⋮
                    </span>
                  </th>
                  <td>{renderValue(issue.foundInPhase)}</td>
                </tr>
                <tr>
                  <th scope="row">
                    Detailed Description
                    <span aria-hidden="true" className={styles.handle}>
                      ⋮⋮
                    </span>
                  </th>
                  <td>{renderValue(issue.detailedDescription)}</td>
                </tr>
              </tbody>
            </table>
          ) : null}

          {activeTab === "assessment" ? (
            <table className={styles.fieldTable}>
              <tbody>
                <tr>
                  <th scope="row">Assessment Notes</th>
                  <td>{renderValue(issue.assessmentNotes)}</td>
                </tr>
                <tr>
                  <th scope="row">TELUS Priority</th>
                  <td>{renderValue(issue.priority)}</td>
                </tr>
              </tbody>
            </table>
          ) : null}

          {activeTab === "vendorComments" ? (
            <table className={styles.fieldTable}>
              <tbody>
                <tr>
                  <th scope="row">Vendor Activities/Comments</th>
                  <td>{renderValue(issue.vendorComments)}</td>
                </tr>
              </tbody>
            </table>
          ) : null}

          {activeTab === "reporter" ? (
            <table className={styles.fieldTable}>
              <tbody>
                <tr>
                  <th scope="row">Reporter Comments</th>
                  <td>{renderValue(issue.reporterComments)}</td>
                </tr>
              </tbody>
            </table>
          ) : null}

          {activeTab === "history" ? (
            <table className={styles.historyTable}>
              <thead>
                <tr>
                  <th scope="col">When</th>
                  <th scope="col">Who</th>
                  <th scope="col">Action</th>
                </tr>
              </thead>
              <tbody>
                {issue.history.map((entry) => (
                  <tr key={`${entry.when}-${entry.action}`}>
                    <td>{entry.when}</td>
                    <td>{entry.who}</td>
                    <td>{entry.action}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          ) : null}
        </section>
      )}
    </ItChrome>
  );
}
