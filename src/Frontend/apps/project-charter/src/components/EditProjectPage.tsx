import { FormEvent, useEffect, useMemo, useState } from "react";
import {
  APN_OPTIONS,
  CONSUMER_OPTIONS,
  DEVICE_CATEGORY_OPTIONS,
  DEVICE_TYPE_OPTIONS,
  EDIT_PROJECT_TABS,
  INITIAL_BRAND_ROWS,
  MR_TYPE_OPTIONS,
  PLATFORM_OPTIONS,
  PROCESSING_TYPE_OPTIONS,
  PROJECT_TYPE_OPTIONS,
  SIGNED_OPTIONS,
  STAKEHOLDER_GROUPS,
  TIER_OPTIONS,
  VENDORS,
  pcProvider,
  type BrandRowState,
  type EditProjectTab,
  type PcProvider,
  type PcView,
  type Project
} from "../auth/pc-fixtures";
import { PcChrome } from "./PcChrome";
import styles from "./NewProjectPage.module.css";

export interface EditProjectPageProps {
  projectId: number;
  notice?: string;
  provider?: PcProvider;
  onHome: () => void;
  onNavigate: (view: PcView) => void;
  onSaved: (message: string, options?: { stay?: boolean }) => void;
}

const emptyStakeholders = Object.fromEntries(
  STAKEHOLDER_GROUPS.map((group) => [group.id, null as number | null])
);

export function EditProjectPage({
  projectId,
  notice,
  provider,
  onHome,
  onNavigate,
  onSaved
}: EditProjectPageProps) {
  const [api] = useState(() => provider ?? pcProvider);
  const [loaded, setLoaded] = useState(false);
  const [projectMeta, setProjectMeta] = useState<
    Pick<Project, "projectName" | "statusName" | "tier" | "releaseName">
  >({
    projectName: "",
    statusName: "OPEN",
    tier: "",
    releaseName: "LAUNCH"
  });
  const [activeTab, setActiveTab] = useState<EditProjectTab>("Summary");
  const [consumer, setConsumer] = useState("");
  const [processingType, setProcessingType] = useState("Testing");
  const [tier, setTier] = useState("");
  const [vendor, setVendor] = useState("");
  const [modelNumber, setModelNumber] = useState("");
  const [oemCodename, setOemCodename] = useState("");
  const [msaSigned, setMsaSigned] = useState("NOT SIGNED");
  const [ndaSigned, setNdaSigned] = useState("NOT SIGNED");
  const [platform, setPlatform] = useState("");
  const [deviceCategory, setDeviceCategory] = useState("");
  const [deviceType, setDeviceType] = useState("Not Applicable");
  const [projectType, setProjectType] = useState("");
  const [maintenanceReleaseType, setMaintenanceReleaseType] =
    useState("Not Applicable");
  const [projectDetails, setProjectDetails] = useState("");
  const [brands, setBrands] = useState<BrandRowState[]>(() =>
    INITIAL_BRAND_ROWS.map((row) => ({ ...row }))
  );
  const [stakeholders, setStakeholders] = useState<Record<number, number | null>>(
    emptyStakeholders
  );
  const [openGroups, setOpenGroups] = useState<Record<number, boolean>>(() =>
    Object.fromEntries(STAKEHOLDER_GROUPS.map((group) => [group.id, false]))
  );
  const [tierModalOpen, setTierModalOpen] = useState(false);
  const [legendsOpen, setLegendsOpen] = useState(false);
  const [error, setError] = useState<string | undefined>();
  const [pending, setPending] = useState(false);

  useEffect(() => {
    let cancelled = false;
    void api.getProject(projectId).then((project) => {
      if (cancelled || !project) {
        return;
      }
      setProjectMeta({
        projectName: project.projectName,
        statusName: project.statusName,
        tier: project.tier,
        releaseName: project.releaseName
      });
      setConsumer(project.consumerM2m);
      setProcessingType(project.processingType || "Testing");
      setTier(project.tier);
      setVendor(project.vendor);
      setModelNumber(project.model);
      setOemCodename(project.oemCodename);
      setMsaSigned(project.msaSigned || "NOT SIGNED");
      setNdaSigned(project.ndaSigned || "NOT SIGNED");
      setPlatform(project.platform);
      setDeviceCategory(project.deviceCategory);
      setDeviceType(project.deviceType || "Not Applicable");
      setProjectType(project.projectType);
      setMaintenanceReleaseType(project.mrType || "Not Applicable");
      setProjectDetails(project.details);
      setBrands(project.brands.map((row) => ({ ...row })));
      setStakeholders({
        ...emptyStakeholders,
        ...project.stakeholders
      });
      setLoaded(true);
    });
    return () => {
      cancelled = true;
    };
  }, [api, projectId]);

  const requiredMissing = useMemo(() => {
    const missing: string[] = [];
    if (!consumer) missing.push("Consumer/M2M");
    if (!processingType) missing.push("Processing Type");
    if (!tier) missing.push("Tier");
    if (!vendor) missing.push("Vendor");
    if (!modelNumber.trim()) missing.push("Model Number");
    if (!oemCodename.trim()) missing.push("OEM Codename");
    if (!msaSigned) missing.push("MSA Signed");
    if (!ndaSigned) missing.push("NDA Signed");
    if (!platform) missing.push("Platform");
    if (!deviceCategory) missing.push("Device Category");
    if (!deviceType) missing.push("Device Type");
    if (!projectType) missing.push("Type of Project");
    if (!maintenanceReleaseType) missing.push("Maintenance Release Type");
    if (!projectDetails.trim()) missing.push("Project Details");
    return missing;
  }, [
    consumer,
    processingType,
    tier,
    vendor,
    modelNumber,
    oemCodename,
    msaSigned,
    ndaSigned,
    platform,
    deviceCategory,
    deviceType,
    projectType,
    maintenanceReleaseType,
    projectDetails
  ]);

  const updateBrand = (id: number, patch: Partial<BrandRowState>) => {
    setBrands((current) =>
      current.map((row) => (row.id === id ? { ...row, ...patch } : row))
    );
  };

  const buildInput = (draft: boolean) => ({
    consumer,
    processingType,
    tier,
    vendor,
    modelNumber: modelNumber.trim(),
    oemCodename: oemCodename.trim(),
    msaSigned,
    ndaSigned,
    platform,
    deviceCategory,
    deviceType,
    projectType,
    maintenanceReleaseType,
    projectDetails: projectDetails.trim(),
    brands,
    stakeholders,
    draft
  });

  const handleSave = async (mode: "draft" | "exit" | "continue") => {
    if (mode !== "draft" && requiredMissing.length > 0) {
      setError(`Required fields missing: ${requiredMissing.join(", ")}.`);
      return;
    }
    setError(undefined);
    setPending(true);
    try {
      const saved = await api.updateProject(
        projectId,
        buildInput(mode === "draft")
      );
      setProjectMeta({
        projectName: saved.projectName,
        statusName: saved.statusName,
        tier: saved.tier,
        releaseName: saved.releaseName
      });
      if (mode === "continue") {
        onSaved(`Project "${saved.projectName}" saved.`, { stay: true });
        return;
      }
      if (mode === "draft") {
        onSaved(`Draft saved for "${saved.projectName}".`, { stay: true });
        return;
      }
      onSaved(`Project "${saved.projectName}" saved.`);
    } finally {
      setPending(false);
    }
  };

  const handleSubmit = (event: FormEvent) => {
    event.preventDefault();
    void handleSave("exit");
  };

  return (
    <PcChrome
      activeMenu="projectCharter"
      breadcrumbs={[
        { label: "Projects", onClick: () => onNavigate("projectList") },
        { label: "Project Charter", onClick: () => onNavigate("projectList") },
        { label: projectMeta.projectName || "Edit Project" }
      ]}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
    >
      {!loaded ? (
        <p className={styles.loading}>Loading project…</p>
      ) : (
        <>
          <div className={styles.buttonRow}>
            <div className={styles.actionGroup}>
              <button
                className={styles.primaryButton}
                disabled={pending}
                onClick={() => void handleSave("draft")}
                type="button"
              >
                ✓ Save Draft
              </button>
              <button
                className={styles.primaryButton}
                disabled={pending}
                form="edit-project-form"
                type="submit"
              >
                ✉ Save and Exit
              </button>
              <button
                className={styles.primaryButton}
                disabled={pending}
                onClick={() => void handleSave("continue")}
                type="button"
              >
                ↻ Save and Continue
              </button>
              <button
                className={styles.secondaryButton}
                onClick={() =>
                  onSaved(
                    `Follow Up noted for "${projectMeta.projectName}" (mock).`,
                    { stay: true }
                  )
                }
                type="button"
              >
                ⚑ Follow Up
              </button>
              <button
                className={styles.secondaryButton}
                onClick={() =>
                  onSaved(
                    `Close Project requested for "${projectMeta.projectName}" (mock).`,
                    { stay: true }
                  )
                }
                type="button"
              >
                📁 Close Project
              </button>
            </div>
            <button
              className={styles.secondaryButton}
              onClick={() => setLegendsOpen(true)}
              type="button"
            >
              Legends For Audit Data
            </button>
          </div>

          <div className={styles.statusBar} role="status">
            <span>
              <strong>Project Name:</strong> {projectMeta.projectName || "—"}
            </span>
            <span>
              <strong>Status:</strong> {projectMeta.statusName}
            </span>
            <span>
              <strong>Tier:</strong> {projectMeta.tier || "—"}
            </span>
            <span>
              <strong>Release:</strong> {projectMeta.releaseName}
            </span>
          </div>

          <ul className={styles.tabs} role="tablist">
            {EDIT_PROJECT_TABS.map((tab) => (
              <li key={tab}>
                <button
                  aria-selected={activeTab === tab}
                  className={
                    activeTab === tab ? styles.tabActiveButton : styles.tabButton
                  }
                  onClick={() => setActiveTab(tab)}
                  role="tab"
                  type="button"
                >
                  {tab}
                </button>
              </li>
            ))}
          </ul>

          {error ? (
            <p className={styles.fieldError} role="alert">
              {error}
            </p>
          ) : null}

          {activeTab !== "Summary" ? (
            <div className={styles.tabPlaceholder}>
              <h2>{activeTab}</h2>
              <p>
                Prototype placeholder — legacy {activeTab} content reserved for later
                detail.
              </p>
            </div>
          ) : (
            <form id="edit-project-form" onSubmit={handleSubmit}>
              <div className={styles.layout}>
                <section aria-label="Project summary fields">
                  <table className={styles.fieldTable}>
                    <tbody>
                      <tr>
                        <th>
                          Consumer/M2M<span className={styles.required}>*</span>
                        </th>
                        <th>
                          Processing Type<span className={styles.required}>*</span>
                        </th>
                      </tr>
                      <tr>
                        <td>
                          <label className={styles.visuallyHidden} htmlFor="edit-consumer">
                            Consumer/M2M
                          </label>
                          <select
                            id="edit-consumer"
                            onChange={(event) => setConsumer(event.target.value)}
                            value={consumer}
                          >
                            <option value="">Select from the list</option>
                            {CONSUMER_OPTIONS.map((option) => (
                              <option key={option} value={option}>
                                {option}
                              </option>
                            ))}
                          </select>
                        </td>
                        <td>
                          <label
                            className={styles.visuallyHidden}
                            htmlFor="edit-processing-type"
                          >
                            Processing Type
                          </label>
                          <select
                            id="edit-processing-type"
                            onChange={(event) =>
                              setProcessingType(event.target.value)
                            }
                            value={processingType}
                          >
                            {PROCESSING_TYPE_OPTIONS.map((option) => (
                              <option key={option} value={option}>
                                {option}
                              </option>
                            ))}
                          </select>
                        </td>
                      </tr>

                      <tr>
                        <th>
                          <span className={styles.tierLabel}>
                            Tier<span className={styles.required}>*</span>
                            <button
                              aria-label="Tier definition"
                              className={styles.infoButton}
                              onClick={() => setTierModalOpen(true)}
                              type="button"
                            >
                              i
                            </button>
                          </span>
                        </th>
                        <th>
                          Vendor<span className={styles.required}>*</span>
                        </th>
                      </tr>
                      <tr>
                        <td>
                          <label className={styles.visuallyHidden} htmlFor="edit-tier">
                            Tier
                          </label>
                          <select
                            id="edit-tier"
                            onChange={(event) => setTier(event.target.value)}
                            value={tier}
                          >
                            <option value="">Select from the list</option>
                            {TIER_OPTIONS.map((option) => (
                              <option key={option} value={option}>
                                {option}
                              </option>
                            ))}
                          </select>
                        </td>
                        <td>
                          <label className={styles.visuallyHidden} htmlFor="edit-vendor">
                            Vendor
                          </label>
                          <select
                            id="edit-vendor"
                            onChange={(event) => setVendor(event.target.value)}
                            value={vendor}
                          >
                            <option value="">Select from the list</option>
                            {VENDORS.map((option) => (
                              <option key={option} value={option}>
                                {option}
                              </option>
                            ))}
                          </select>
                        </td>
                      </tr>

                      <tr>
                        <th>
                          Model Number<span className={styles.required}>*</span>
                        </th>
                        <th>
                          OEM Codename<span className={styles.required}>*</span>
                        </th>
                      </tr>
                      <tr>
                        <td>
                          <input
                            aria-label="Model Number"
                            onChange={(event) => setModelNumber(event.target.value)}
                            value={modelNumber}
                          />
                        </td>
                        <td>
                          <input
                            aria-label="OEM Codename"
                            onChange={(event) => setOemCodename(event.target.value)}
                            value={oemCodename}
                          />
                        </td>
                      </tr>

                      <tr>
                        <th>
                          MSA Signed<span className={styles.required}>*</span>
                        </th>
                        <th>
                          NDA Signed<span className={styles.required}>*</span>
                        </th>
                      </tr>
                      <tr>
                        <td>
                          <label className={styles.visuallyHidden} htmlFor="edit-msa">
                            MSA Signed
                          </label>
                          <select
                            id="edit-msa"
                            onChange={(event) => setMsaSigned(event.target.value)}
                            value={msaSigned}
                          >
                            {SIGNED_OPTIONS.map((option) => (
                              <option key={option} value={option}>
                                {option}
                              </option>
                            ))}
                          </select>
                        </td>
                        <td>
                          <label className={styles.visuallyHidden} htmlFor="edit-nda">
                            NDA Signed
                          </label>
                          <select
                            id="edit-nda"
                            onChange={(event) => setNdaSigned(event.target.value)}
                            value={ndaSigned}
                          >
                            {SIGNED_OPTIONS.map((option) => (
                              <option key={option} value={option}>
                                {option}
                              </option>
                            ))}
                          </select>
                        </td>
                      </tr>

                      <tr>
                        <th>
                          Platform<span className={styles.required}>*</span>
                        </th>
                        <th />
                      </tr>
                      <tr>
                        <td>
                          <label
                            className={styles.visuallyHidden}
                            htmlFor="edit-platform"
                          >
                            Platform
                          </label>
                          <select
                            id="edit-platform"
                            onChange={(event) => setPlatform(event.target.value)}
                            value={platform}
                          >
                            <option value="">Select from the list</option>
                            {PLATFORM_OPTIONS.map((option) => (
                              <option key={option} value={option}>
                                {option}
                              </option>
                            ))}
                          </select>
                        </td>
                        <td />
                      </tr>

                      <tr>
                        <th>
                          Device Category<span className={styles.required}>*</span>
                        </th>
                        <th>
                          Device Type<span className={styles.required}>*</span>
                        </th>
                      </tr>
                      <tr>
                        <td>
                          <label
                            className={styles.visuallyHidden}
                            htmlFor="edit-device-category"
                          >
                            Device Category
                          </label>
                          <select
                            id="edit-device-category"
                            onChange={(event) =>
                              setDeviceCategory(event.target.value)
                            }
                            value={deviceCategory}
                          >
                            <option value="">Select from the list</option>
                            {DEVICE_CATEGORY_OPTIONS.map((option) => (
                              <option key={option} value={option}>
                                {option}
                              </option>
                            ))}
                          </select>
                        </td>
                        <td>
                          <label
                            className={styles.visuallyHidden}
                            htmlFor="edit-device-type"
                          >
                            Device Type
                          </label>
                          <select
                            id="edit-device-type"
                            onChange={(event) => setDeviceType(event.target.value)}
                            value={deviceType}
                          >
                            {DEVICE_TYPE_OPTIONS.map((option) => (
                              <option key={option} value={option}>
                                {option}
                              </option>
                            ))}
                          </select>
                        </td>
                      </tr>

                      <tr>
                        <th>
                          Type of Project<span className={styles.required}>*</span>
                        </th>
                        <th>
                          Maintenance Release Type
                          <span className={styles.required}>*</span>
                        </th>
                      </tr>
                      <tr>
                        <td>
                          <label
                            className={styles.visuallyHidden}
                            htmlFor="edit-project-type"
                          >
                            Type of Project
                          </label>
                          <select
                            id="edit-project-type"
                            onChange={(event) => setProjectType(event.target.value)}
                            value={projectType}
                          >
                            <option value="">Select from the list</option>
                            {PROJECT_TYPE_OPTIONS.map((option) => (
                              <option key={option} value={option}>
                                {option}
                              </option>
                            ))}
                          </select>
                        </td>
                        <td>
                          <label className={styles.visuallyHidden} htmlFor="edit-mr-type">
                            Maintenance Release Type
                          </label>
                          <select
                            id="edit-mr-type"
                            onChange={(event) =>
                              setMaintenanceReleaseType(event.target.value)
                            }
                            value={maintenanceReleaseType}
                          >
                            {MR_TYPE_OPTIONS.map((option) => (
                              <option key={option} value={option}>
                                {option}
                              </option>
                            ))}
                          </select>
                        </td>
                      </tr>
                    </tbody>
                  </table>

                  <div className={styles.detailsBlock}>
                    <label htmlFor="edit-project-details">
                      Project Details<span className={styles.required}>*</span>
                    </label>
                    <div className={styles.editorToolbar} aria-hidden="true">
                      <button type="button">B</button>
                      <button type="button">I</button>
                      <button type="button">U</button>
                    </div>
                    <textarea
                      className={styles.detailsArea}
                      id="edit-project-details"
                      onChange={(event) => setProjectDetails(event.target.value)}
                      value={projectDetails}
                    />
                  </div>
                </section>

                <section aria-label="Brands and stakeholders">
                  <table className={styles.brandTable}>
                    <thead>
                      <tr>
                        <th scope="col">
                          Brand<span className={styles.required}>*</span>
                        </th>
                        <th scope="col">
                          Expected TA Date<span className={styles.required}>*</span>
                        </th>
                        <th scope="col">
                          APN<span className={styles.required}>*</span>
                        </th>
                        <th scope="col">Brand Scope</th>
                        <th scope="col">Brand Supported</th>
                      </tr>
                    </thead>
                    <tbody>
                      {brands.map((brand) => (
                        <tr key={brand.id}>
                          <td className={styles.brandName}>{brand.name}</td>
                          <td>
                            <input
                              aria-label={`${brand.name} Expected TA Date`}
                              onChange={(event) =>
                                updateBrand(brand.id, { taDate: event.target.value })
                              }
                              type="date"
                              value={brand.taDate}
                            />
                          </td>
                          <td>
                            <select
                              aria-label={`${brand.name} APN`}
                              onChange={(event) =>
                                updateBrand(brand.id, { apn: event.target.value })
                              }
                              value={brand.apn}
                            >
                              <option value="">Select from the list</option>
                              {APN_OPTIONS.map((option) => (
                                <option key={option.id} value={option.id}>
                                  {option.label}
                                </option>
                              ))}
                            </select>
                          </td>
                          <td>
                            <input
                              aria-label={`${brand.name} Brand Scope`}
                              checked={brand.inScope}
                              onChange={(event) =>
                                updateBrand(brand.id, {
                                  inScope: event.target.checked
                                })
                              }
                              type="checkbox"
                            />
                          </td>
                          <td>
                            <input
                              aria-label={`${brand.name} Brand Supported`}
                              checked={brand.supported}
                              onChange={(event) =>
                                updateBrand(brand.id, {
                                  supported: event.target.checked
                                })
                              }
                              type="checkbox"
                            />
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>

                  <div className={styles.stakeholders}>
                    <h2>Stakeholders list</h2>
                    <p className={styles.stakeholdersHint}>
                      Select the stakeholders for project from the list below.
                    </p>
                    {STAKEHOLDER_GROUPS.map((group) => (
                      <div className={styles.stakeholderGroup} key={group.id}>
                        <button
                          className={styles.stakeholderToggle}
                          onClick={() =>
                            setOpenGroups((current) => ({
                              ...current,
                              [group.id]: !current[group.id]
                            }))
                          }
                          type="button"
                        >
                          <span>{group.label}</span>
                          <span aria-hidden="true">
                            {openGroups[group.id] ? "▾" : "▸"}
                          </span>
                        </button>
                        {openGroups[group.id] ? (
                          <div
                            className={styles.stakeholderOptions}
                            role="radiogroup"
                          >
                            {group.options.map((option) => (
                              <label key={option.id}>
                                <input
                                  checked={stakeholders[group.id] === option.id}
                                  name={`edit-stakeholder-${group.id}`}
                                  onChange={() =>
                                    setStakeholders((current) => ({
                                      ...current,
                                      [group.id]: option.id
                                    }))
                                  }
                                  type="radio"
                                />
                                <span>
                                  {option.company} / {option.name} / {option.email}
                                </span>
                              </label>
                            ))}
                          </div>
                        ) : null}
                      </div>
                    ))}
                  </div>
                </section>
              </div>
            </form>
          )}

          <div className={styles.infoBanner}>
            * In case a Vendor, Platform, APN or any other value is not available for you
            to select or does not exist, feel free to send an email for the new option to
            be added.
          </div>
        </>
      )}

      {tierModalOpen ? (
        <div className={styles.modalBackdrop} role="presentation">
          <div
            aria-labelledby="edit-tier-definition-title"
            className={styles.modal}
            role="dialog"
          >
            <header>
              <h2 id="edit-tier-definition-title">Tiers Definition</h2>
              <button
                className={styles.secondaryButton}
                onClick={() => setTierModalOpen(false)}
                type="button"
              >
                Close
              </button>
            </header>
            <table>
              <thead>
                <tr>
                  <th>Tier</th>
                  <th>Tier Type</th>
                  <th>Notes</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>Grey Market</td>
                  <td>Placeholder</td>
                  <td>Not validated/approved by TELUS lab.</td>
                </tr>
                <tr>
                  <td>Tier 3</td>
                  <td>Network Ready (module approved)</td>
                  <td>Basic APN and regulatory checks.</td>
                </tr>
                <tr>
                  <td>Tier 2</td>
                  <td>Network Ready</td>
                  <td>Includes interoperability testing.</td>
                </tr>
                <tr>
                  <td>Tier 1</td>
                  <td>TELUS Certified</td>
                  <td>Full charter validation and post-launch support.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      ) : null}

      {legendsOpen ? (
        <div className={styles.modalBackdrop} role="presentation">
          <div
            aria-labelledby="audit-legends-title"
            className={styles.modal}
            role="dialog"
          >
            <header>
              <h2 id="audit-legends-title">Legends For Audit Data</h2>
              <button
                className={styles.secondaryButton}
                onClick={() => setLegendsOpen(false)}
                type="button"
              >
                Close
              </button>
            </header>
            <ul className={styles.legendList}>
              <li>Audit Passed.</li>
              <li>Audit Passed with comment.</li>
              <li>Audit Failed.</li>
              <li>Field data has been modified after audit.</li>
              <li>Field data has been modified after audit was failed.</li>
            </ul>
          </div>
        </div>
      ) : null}
    </PcChrome>
  );
}
