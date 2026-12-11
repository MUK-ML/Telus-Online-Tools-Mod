import { FormEvent, useMemo, useState } from "react";
import {
  ADD_ISSUE_TABS,
  CATEGORY_OPTIONS,
  FOUND_IN_PHASE_OPTIONS,
  FUNCTIONAL_AREA_OPTIONS,
  ISSUE_STATE_OPTIONS,
  PROJECT_CODE_OPTIONS,
  itProvider,
  type IssueTabId,
  type ItProvider,
  type ItView
} from "../auth/it-fixtures";
import { ItChrome } from "./ItChrome";
import styles from "./EditIssuePage.module.css";

export interface AddIssuePageProps {
  displayName: string;
  notice?: string;
  provider?: ItProvider;
  onHome: () => void;
  onNavigate: (view: ItView) => void;
  onSaved: (message: string, options?: { stay?: boolean; issueId?: number }) => void;
}

type AddTabId = Exclude<IssueTabId, "history">;

export function AddIssuePage({
  displayName,
  notice,
  provider,
  onHome,
  onNavigate,
  onSaved
}: AddIssuePageProps) {
  const [api] = useState(() => provider ?? itProvider);
  const [activeTab, setActiveTab] = useState<AddTabId>("submission");
  const [brief, setBrief] = useState("");
  const [internalUseOnly, setInternalUseOnly] = useState(false);
  const [projectCodeName, setProjectCodeName] = useState(
    PROJECT_CODE_OPTIONS[0] ?? ""
  );
  const [status, setStatus] = useState<(typeof ISSUE_STATE_OPTIONS)[number]>("Open");
  const [category, setCategory] = useState("");
  const [functionalArea, setFunctionalArea] = useState("");
  const [foundInPhase, setFoundInPhase] = useState("");
  const [detailedDescription, setDetailedDescription] = useState("");
  const [assessmentNotes, setAssessmentNotes] = useState("");
  const [vendorComments, setVendorComments] = useState("");
  const [reporterComments, setReporterComments] = useState("");
  const [error, setError] = useState<string | undefined>();
  const [pending, setPending] = useState(false);

  const requiredMissing = useMemo(() => {
    const missing: string[] = [];
    if (!brief.trim()) missing.push("Issue Brief");
    if (!projectCodeName) missing.push("Project Code name");
    if (!status) missing.push("Issue State");
    return missing;
  }, [brief, projectCodeName, status]);

  const appendTimestamp = () => {
    const stamp = `Local Admin [2026-12-08 19:21]: `;
    setDetailedDescription((current) =>
      current.trim() ? `${current}\n${stamp}` : stamp
    );
  };

  const handleSave = async (exitAfterSave: boolean) => {
    if (requiredMissing.length > 0) {
      setError(`Required fields missing: ${requiredMissing.join(", ")}.`);
      setActiveTab("submission");
      return;
    }
    setError(undefined);
    setPending(true);
    try {
      const created = await api.createIssue({
        brief,
        internalUseOnly,
        projectCodeName,
        status,
        category,
        functionalArea,
        foundInPhase,
        detailedDescription,
        assessmentNotes,
        vendorComments,
        reporterComments,
        vendor: "Demo OEM",
        priority: "Priority 2"
      });
      onSaved(`Issue #${created.issueNumber} created.`, {
        stay: !exitAfterSave,
        issueId: created.id
      });
    } finally {
      setPending(false);
    }
  };

  const handleSubmit = (event: FormEvent) => {
    event.preventDefault();
    void handleSave(true);
  };

  const actionButtons = (
    <div className={styles.actions}>
      <button
        disabled={pending}
        onClick={() => void handleSave(false)}
        type="button"
      >
        Save
      </button>
      <button disabled={pending} form="add-issue-form" type="submit">
        Save &amp; Exit
      </button>
    </div>
  );

  return (
    <ItChrome
      activeMenu="addIssue"
      displayName={displayName}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
      showSearch={false}
    >
      <form className={styles.panel} id="add-issue-form" onSubmit={handleSubmit}>
        <h1 className={styles.legend}>Add an Issue</h1>
        <h2 className={styles.projectTitle}>Select project from dropdown</h2>

        {actionButtons}

        {error ? (
          <p className={styles.fieldError} role="alert">
            {error}
          </p>
        ) : null}

        <ul className={styles.tabs} role="tablist">
          {ADD_ISSUE_TABS.map((tab) => (
            <li key={tab.id}>
              <button
                aria-selected={activeTab === tab.id}
                className={activeTab === tab.id ? styles.tabActive : styles.tab}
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
                <td>
                  <div className={styles.fieldControls}>
                    <input
                      aria-label="Issue Brief"
                      onChange={(event) => setBrief(event.target.value)}
                      type="text"
                      value={brief}
                    />
                    <label className={styles.inlineCheck}>
                      <input
                        checked={internalUseOnly}
                        onChange={(event) =>
                          setInternalUseOnly(event.target.checked)
                        }
                        type="checkbox"
                      />
                      Internal Use Only
                    </label>
                  </div>
                </td>
              </tr>
              <tr>
                <th scope="row">
                  <span className={styles.required}>*</span> Project Code name
                  <span aria-hidden="true" className={styles.handle}>
                    ⋮⋮
                  </span>
                </th>
                <td>
                  <div className={styles.fieldControls}>
                    <select
                      aria-label="Project Code name"
                      onChange={(event) => setProjectCodeName(event.target.value)}
                      value={projectCodeName}
                    >
                      {PROJECT_CODE_OPTIONS.map((option) => (
                        <option key={option} value={option}>
                          {option}
                        </option>
                      ))}
                    </select>
                  </div>
                </td>
              </tr>
              <tr>
                <th scope="row">
                  <span className={styles.required}>*</span> Issue State
                  <span aria-hidden="true" className={styles.handle}>
                    ⋮⋮
                  </span>
                </th>
                <td>
                  <div className={styles.fieldControls}>
                    <select
                      aria-label="Issue State"
                      onChange={(event) =>
                        setStatus(
                          event.target.value as (typeof ISSUE_STATE_OPTIONS)[number]
                        )
                      }
                      value={status}
                    >
                      {ISSUE_STATE_OPTIONS.map((option) => (
                        <option key={option} value={option}>
                          {option}
                        </option>
                      ))}
                    </select>
                  </div>
                </td>
              </tr>
              <tr>
                <th scope="row">
                  Category
                  <span aria-hidden="true" className={styles.handle}>
                    ⋮⋮
                  </span>
                </th>
                <td>
                  <div className={styles.fieldControls}>
                    <select
                      aria-label="Category"
                      onChange={(event) => setCategory(event.target.value)}
                      value={category}
                    >
                      <option value="">Select from the list</option>
                      {CATEGORY_OPTIONS.map((option) => (
                        <option key={option} value={option}>
                          {option}
                        </option>
                      ))}
                    </select>
                  </div>
                </td>
              </tr>
              <tr>
                <th scope="row">
                  Functional Area
                  <span aria-hidden="true" className={styles.handle}>
                    ⋮⋮
                  </span>
                </th>
                <td>
                  <div className={styles.fieldControls}>
                    <select
                      aria-label="Functional Area"
                      onChange={(event) => setFunctionalArea(event.target.value)}
                      value={functionalArea}
                    >
                      <option value="">Select from the list</option>
                      {FUNCTIONAL_AREA_OPTIONS.map((option) => (
                        <option key={option} value={option}>
                          {option}
                        </option>
                      ))}
                    </select>
                  </div>
                </td>
              </tr>
              <tr>
                <th scope="row">
                  Found in Phase
                  <span aria-hidden="true" className={styles.handle}>
                    ⋮⋮
                  </span>
                </th>
                <td>
                  <div className={styles.fieldControls}>
                    <select
                      aria-label="Found in Phase"
                      onChange={(event) => setFoundInPhase(event.target.value)}
                      value={foundInPhase}
                    >
                      <option value="">Select from the list</option>
                      {FOUND_IN_PHASE_OPTIONS.map((option) => (
                        <option key={option} value={option}>
                          {option}
                        </option>
                      ))}
                    </select>
                  </div>
                </td>
              </tr>
              <tr>
                <th scope="row">
                  Detailed Description
                  <span aria-hidden="true" className={styles.handle}>
                    ⋮⋮
                  </span>
                </th>
                <td>
                  <div className={styles.timestampRow}>
                    <button onClick={appendTimestamp} type="button">
                      Add Timestamp
                    </button>
                  </div>
                  <textarea
                    aria-label="Detailed Description"
                    className={styles.textArea}
                    onChange={(event) =>
                      setDetailedDescription(event.target.value)
                    }
                    value={detailedDescription}
                  />
                </td>
              </tr>
            </tbody>
          </table>
        ) : null}

        {activeTab === "assessment" ? (
          <table className={styles.fieldTable}>
            <tbody>
              <tr>
                <th scope="row">Assessment Notes</th>
                <td>
                  <textarea
                    aria-label="Assessment Notes"
                    className={styles.textArea}
                    onChange={(event) => setAssessmentNotes(event.target.value)}
                    value={assessmentNotes}
                  />
                </td>
              </tr>
            </tbody>
          </table>
        ) : null}

        {activeTab === "vendorComments" ? (
          <table className={styles.fieldTable}>
            <tbody>
              <tr>
                <th scope="row">Vendor Activities/Comments</th>
                <td>
                  <textarea
                    aria-label="Vendor Activities/Comments"
                    className={styles.textArea}
                    onChange={(event) => setVendorComments(event.target.value)}
                    value={vendorComments}
                  />
                </td>
              </tr>
            </tbody>
          </table>
        ) : null}

        {activeTab === "reporter" ? (
          <table className={styles.fieldTable}>
            <tbody>
              <tr>
                <th scope="row">Reporter Comments</th>
                <td>
                  <textarea
                    aria-label="Reporter Comments"
                    className={styles.textArea}
                    onChange={(event) => setReporterComments(event.target.value)}
                    value={reporterComments}
                  />
                </td>
              </tr>
            </tbody>
          </table>
        ) : null}

        {actionButtons}
      </form>
    </ItChrome>
  );
}
