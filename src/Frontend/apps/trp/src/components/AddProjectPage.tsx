import { FormEvent, useState } from "react";
import type { TrpView } from "../auth/trp-fixtures";
import { TrpChrome } from "./TrpChrome";
import styles from "./AddProjectPage.module.css";

export interface AddProjectPageProps {
  notice?: string;
  onHome: () => void;
  onNavigate: (view: TrpView) => void;
  onBackToList: () => void;
  onCreated: (message: string) => void;
}

const VENDOR_OPTIONS = ["Local OEM"];
const BRAND_OPTIONS = ["TELUS", "Koodo"];
const TIER_OPTIONS = ["Tier 1", "Tier 2", "Tier 3"];
const CATEGORY_OPTIONS = ["Smartphone", "Tablet", "CM"];
const PHASE_OPTIONS = ["IOT", "DV", "PV"];
const DEVICE_LEAD_OPTIONS = ["Admin"];

export function AddProjectPage({
  notice,
  onHome,
  onNavigate,
  onBackToList,
  onCreated
}: AddProjectPageProps) {
  const [vendor, setVendor] = useState("");
  const [projectName, setProjectName] = useState("");
  const [modelName, setModelName] = useState("");
  const [modelNumber, setModelNumber] = useState("");
  const [brands, setBrands] = useState<string[]>(["TELUS"]);
  const [primaryBrand, setPrimaryBrand] = useState("TELUS");
  const [tier, setTier] = useState("");
  const [category, setCategory] = useState("");
  const [startPhase, setStartPhase] = useState("");
  const [deviceLead, setDeviceLead] = useState("");
  const [projectFolder, setProjectFolder] = useState("");
  const [details, setDetails] = useState("");
  const [error, setError] = useState<string | undefined>();

  const toggleBrand = (brand: string) => {
    setBrands((current) => {
      const next = current.includes(brand)
        ? current.filter((entry) => entry !== brand)
        : [...current, brand];
      if (!next.includes(primaryBrand) && next.length > 0) {
        setPrimaryBrand(next[0]);
      }
      return next;
    });
  };

  const handleSubmit = (event: FormEvent) => {
    event.preventDefault();
    if (!vendor || !projectName.trim() || brands.length === 0) {
      setError("Vendor, Project Name, and at least one Brand are required.");
      return;
    }
    setError(undefined);
    onCreated(`Project "${projectName.trim()}" created (mock).`);
  };

  return (
    <TrpChrome
      activeMenu="projectList"
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
      pageTitle="Validation Projects - Project List - Add Project"
    >
      <form className={styles.form} onSubmit={handleSubmit}>
        {error ? (
          <div className={styles.error} role="alert">
            {error}
          </div>
        ) : null}

        <table className={styles.table}>
          <tbody>
            <tr>
              <th scope="row">
                <label htmlFor="vendor">Vendor</label>
              </th>
              <td>
                <select
                  id="vendor"
                  onChange={(event) => setVendor(event.target.value)}
                  value={vendor}
                >
                  <option value="">Choose...</option>
                  {VENDOR_OPTIONS.map((option) => (
                    <option key={option} value={option}>
                      {option}
                    </option>
                  ))}
                </select>
              </td>
            </tr>
            <tr>
              <th scope="row">
                <label htmlFor="project-name">Project Name</label>
              </th>
              <td>
                <input
                  id="project-name"
                  onChange={(event) => setProjectName(event.target.value)}
                  type="text"
                  value={projectName}
                />
              </td>
            </tr>
            <tr>
              <th scope="row">
                <label htmlFor="model-name">Model Name</label>
              </th>
              <td>
                <input
                  id="model-name"
                  onChange={(event) => setModelName(event.target.value)}
                  type="text"
                  value={modelName}
                />
              </td>
            </tr>
            <tr>
              <th scope="row">
                <label htmlFor="model-number">Model Number</label>
              </th>
              <td>
                <input
                  id="model-number"
                  onChange={(event) => setModelNumber(event.target.value)}
                  type="text"
                  value={modelNumber}
                />
              </td>
            </tr>
            <tr>
              <th scope="row">Brand</th>
              <td>
                <div className={styles.brandRow}>
                  {BRAND_OPTIONS.map((brand) => (
                    <label key={brand} className={styles.checkbox}>
                      <input
                        checked={brands.includes(brand)}
                        onChange={() => toggleBrand(brand)}
                        type="checkbox"
                      />
                      {brand}
                    </label>
                  ))}
                  <label className={styles.primaryBrand}>
                    Primary Brand:
                    <select
                      aria-label="Primary Brand"
                      disabled={brands.length === 0}
                      onChange={(event) => setPrimaryBrand(event.target.value)}
                      value={primaryBrand}
                    >
                      {BRAND_OPTIONS.map((brand) => (
                        <option key={brand} value={brand}>
                          {brand}
                        </option>
                      ))}
                    </select>
                  </label>
                </div>
              </td>
            </tr>
            <tr>
              <th scope="row">
                <label htmlFor="tier">Tier</label>
              </th>
              <td>
                <select
                  id="tier"
                  onChange={(event) => setTier(event.target.value)}
                  value={tier}
                >
                  <option value="">Choose...</option>
                  {TIER_OPTIONS.map((option) => (
                    <option key={option} value={option}>
                      {option}
                    </option>
                  ))}
                </select>
              </td>
            </tr>
            <tr>
              <th scope="row">
                <label htmlFor="category">Category</label>
              </th>
              <td>
                <select
                  id="category"
                  onChange={(event) => setCategory(event.target.value)}
                  value={category}
                >
                  <option value="">Choose...</option>
                  {CATEGORY_OPTIONS.map((option) => (
                    <option key={option} value={option}>
                      {option}
                    </option>
                  ))}
                </select>
              </td>
            </tr>
            <tr>
              <th scope="row">
                <label htmlFor="start-phase">Start Phase</label>
              </th>
              <td>
                <select
                  id="start-phase"
                  onChange={(event) => setStartPhase(event.target.value)}
                  value={startPhase}
                >
                  <option value="">Choose...</option>
                  {PHASE_OPTIONS.map((option) => (
                    <option key={option} value={option}>
                      {option}
                    </option>
                  ))}
                </select>
              </td>
            </tr>
            <tr>
              <th scope="row">
                <label htmlFor="device-lead">Device Lead</label>
              </th>
              <td>
                <select
                  id="device-lead"
                  onChange={(event) => setDeviceLead(event.target.value)}
                  value={deviceLead}
                >
                  <option value="">Choose...</option>
                  {DEVICE_LEAD_OPTIONS.map((option) => (
                    <option key={option} value={option}>
                      {option}
                    </option>
                  ))}
                </select>
              </td>
            </tr>
            <tr>
              <th scope="row">
                <label htmlFor="project-folder">Project Folder</label>
              </th>
              <td>
                <input
                  className={styles.wideInput}
                  id="project-folder"
                  onChange={(event) => setProjectFolder(event.target.value)}
                  type="text"
                  value={projectFolder}
                />
              </td>
            </tr>
            <tr>
              <th scope="row">In-scope Test Areas</th>
              <td className={styles.mutedCell}>—</td>
            </tr>
            <tr>
              <th scope="row">In-scope Scope Bundles</th>
              <td className={styles.mutedCell}>—</td>
            </tr>
            <tr>
              <th scope="row">
                <label htmlFor="details">Details</label>
              </th>
              <td>
                <textarea
                  id="details"
                  onChange={(event) => setDetails(event.target.value)}
                  rows={3}
                  value={details}
                />
              </td>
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
                  <label className={styles.importLabel}>
                    Import from Project Charter:
                    <select aria-label="Import from Project Charter" disabled>
                      <option value="">Select a Project</option>
                    </select>
                  </label>
                  <button className={styles.secondaryButton} type="submit">
                    Create Project
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </form>
    </TrpChrome>
  );
}
