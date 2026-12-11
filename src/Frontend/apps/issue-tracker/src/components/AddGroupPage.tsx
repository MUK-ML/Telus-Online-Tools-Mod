import { FormEvent, Fragment, useMemo, useState } from "react";
import {
  GROUP_CATEGORY_OPTIONS,
  GROUP_DEFAULT_FIELD_OPTIONS,
  GROUP_FIELD_ACCESS_OPTIONS,
  GROUP_MODULE_OPTIONS,
  itProvider,
  type ItProvider,
  type ItView
} from "../auth/it-fixtures";
import { ItChrome } from "./ItChrome";
import styles from "./AdminShared.module.css";

export interface AddGroupPageProps {
  displayName: string;
  notice?: string;
  provider?: ItProvider;
  onHome: () => void;
  onNavigate: (view: ItView) => void;
  onSaved: (message: string) => void;
}

type GroupTab =
  | "basic"
  | "modules"
  | "defaultFields"
  | "fieldsAccess";

export function AddGroupPage({
  displayName,
  notice,
  provider,
  onHome,
  onNavigate,
  onSaved
}: AddGroupPageProps) {
  const [api] = useState(() => provider ?? itProvider);
  const [activeTab, setActiveTab] = useState<GroupTab>("basic");
  const [name, setName] = useState("");
  const [primesGroup, setPrimesGroup] = useState(false);
  const [categories, setCategories] = useState<string[]>([]);
  const [modules, setModules] = useState<string[]>([]);
  const [defaultFields, setDefaultFields] = useState<string[]>([]);
  const [fieldAccess, setFieldAccess] = useState(
    GROUP_FIELD_ACCESS_OPTIONS.map((field) => ({
      ...field,
      access: "Read" as "Read" | "Read & Write",
      selected: true
    }))
  );
  const [error, setError] = useState<string | undefined>();
  const [pending, setPending] = useState(false);

  const missing = useMemo(() => {
    const required: string[] = [];
    if (!name.trim()) required.push("Group Name");
    if (categories.length === 0) required.push("Categories");
    if (modules.length === 0) required.push("Modules");
    return required;
  }, [name, categories, modules]);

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

  const handleSave = async (event: FormEvent) => {
    event.preventDefault();
    if (missing.length > 0) {
      setError(`Required fields missing: ${missing.join(", ")}.`);
      if (!name.trim() || categories.length === 0) {
        setActiveTab("basic");
      } else if (modules.length === 0) {
        setActiveTab("modules");
      }
      return;
    }
    setError(undefined);
    setPending(true);
    try {
      const created = await api.createGroup({
        name,
        primesGroup,
        categories,
        modules,
        defaultFields,
        fieldAccess
      });
      onSaved(`Group ${created.name} saved`);
    } finally {
      setPending(false);
    }
  };

  const sections = [...new Set(fieldAccess.map((field) => field.section))];

  return (
    <ItChrome
      activeMenu="groups"
      displayName={displayName}
      notice={notice}
      onHome={onHome}
      onNavigate={onNavigate}
      showSearch={false}
    >
      <form className={styles.panel} onSubmit={(event) => void handleSave(event)}>
        <h1 className={styles.legend}>
          <button
            className={styles.legendLink}
            onClick={() => onNavigate("groups")}
            type="button"
          >
            Groups list
          </button>{" "}
          :: Add Group
        </h1>

        {error ? (
          <p className={styles.fieldError} role="alert">
            {error}
          </p>
        ) : null}

        <ul className={styles.tabs} role="tablist">
          {(
            [
              ["basic", "Basic Information"],
              ["modules", "Modules Permissions"],
              ["defaultFields", "Default Fields View"],
              ["fieldsAccess", "Fields Access"]
            ] as const
          ).map(([id, label]) => (
            <li key={id}>
              <button
                aria-selected={activeTab === id}
                className={activeTab === id ? styles.tabActive : styles.tab}
                onClick={() => setActiveTab(id)}
                role="tab"
                type="button"
              >
                {label}
              </button>
            </li>
          ))}
        </ul>

        {activeTab === "basic" ? (
          <>
            <div className={styles.fieldRow}>
              <label htmlFor="group-name">
                <span className={styles.required}>*</span> Group Name
              </label>
              <input
                id="group-name"
                onChange={(event) => setName(event.target.value)}
                type="text"
                value={name}
              />
            </div>
            <div className={styles.fieldRow}>
              <span>
                <span className={styles.required}>*</span> Primes Group holder
              </span>
              <div className={styles.radioRow}>
                <label>
                  <input
                    checked={primesGroup}
                    name="primes"
                    onChange={() => setPrimesGroup(true)}
                    type="radio"
                  />{" "}
                  Yes
                </label>
                <label>
                  <input
                    checked={!primesGroup}
                    name="primes"
                    onChange={() => setPrimesGroup(false)}
                    type="radio"
                  />{" "}
                  No
                </label>
              </div>
            </div>
            <div className={styles.fieldRow}>
              <label htmlFor="group-categories">
                <span className={styles.required}>*</span> Categories
              </label>
              <div>
                <span className={styles.hint}>
                  Ctrl+Left click for selecting more than one category
                </span>
                <select
                  className={styles.multiSelect}
                  id="group-categories"
                  multiple
                  onChange={(event) =>
                    setCategories(
                      Array.from(event.target.selectedOptions).map(
                        (option) => option.value
                      )
                    )
                  }
                  value={categories}
                >
                  {GROUP_CATEGORY_OPTIONS.map((option) => (
                    <option key={option} value={option}>
                      {option}
                    </option>
                  ))}
                </select>
              </div>
            </div>
          </>
        ) : null}

        {activeTab === "modules" ? (
          <table className={`${styles.table} ${styles.modulesTable}`}>
            <thead>
              <tr>
                <th className={styles.center} scope="col">
                  Select
                </th>
                <th scope="col">Module</th>
              </tr>
            </thead>
            <tbody>
              {GROUP_MODULE_OPTIONS.map((moduleName) => (
                <tr key={moduleName}>
                  <td className={styles.center}>
                    <input
                      aria-label={`Select module ${moduleName}`}
                      checked={modules.includes(moduleName)}
                      onChange={() =>
                        toggleValue(modules, moduleName, setModules)
                      }
                      type="checkbox"
                    />
                  </td>
                  <td>{moduleName}</td>
                </tr>
              ))}
            </tbody>
          </table>
        ) : null}

        {activeTab === "defaultFields" ? (
          <table className={`${styles.table} ${styles.modulesTable}`}>
            <thead>
              <tr>
                <th className={styles.center} scope="col">
                  <input
                    aria-label="Select all default fields"
                    checked={
                      defaultFields.length === GROUP_DEFAULT_FIELD_OPTIONS.length
                    }
                    onChange={(event) =>
                      setDefaultFields(
                        event.target.checked
                          ? [...GROUP_DEFAULT_FIELD_OPTIONS]
                          : []
                      )
                    }
                    type="checkbox"
                  />
                </th>
                <th scope="col">Field</th>
              </tr>
            </thead>
            <tbody>
              {GROUP_DEFAULT_FIELD_OPTIONS.map((field) => (
                <tr key={field}>
                  <td className={styles.center}>
                    <input
                      aria-label={`Select field ${field}`}
                      checked={defaultFields.includes(field)}
                      onChange={() =>
                        toggleValue(defaultFields, field, setDefaultFields)
                      }
                      type="checkbox"
                    />
                  </td>
                  <td>{field}</td>
                </tr>
              ))}
            </tbody>
          </table>
        ) : null}

        {activeTab === "fieldsAccess" ? (
          <div className={styles.tableWrap}>
            <table className={`${styles.table} ${styles.modulesTable}`}>
              <thead>
                <tr>
                  <th className={styles.center} scope="col">
                    <input
                      aria-label="Select all fields access"
                      checked={fieldAccess.every((field) => field.selected)}
                      onChange={(event) =>
                        setFieldAccess((current) =>
                          current.map((field) => ({
                            ...field,
                            selected: event.target.checked
                          }))
                        )
                      }
                      type="checkbox"
                    />
                  </th>
                  <th scope="col">Field</th>
                  <th scope="col">Type</th>
                  <th scope="col">Access</th>
                </tr>
              </thead>
              <tbody>
                {sections.map((section) => (
                  <Fragment key={section}>
                    <tr>
                      <td
                        colSpan={4}
                        style={{ background: "var(--tot-color-brand-soft)", fontWeight: 700 }}
                      >
                        {section}
                      </td>
                    </tr>
                    {fieldAccess
                      .filter((field) => field.section === section)
                      .map((field) => (
                        <tr key={`${section}-${field.field}`}>
                          <td className={styles.center}>
                            <input
                              aria-label={`Select access field ${field.field}`}
                              checked={field.selected}
                              onChange={() =>
                                setFieldAccess((current) =>
                                  current.map((entry) =>
                                    entry.field === field.field &&
                                    entry.section === field.section
                                      ? {
                                          ...entry,
                                          selected: !entry.selected
                                        }
                                      : entry
                                  )
                                )
                              }
                              type="checkbox"
                            />
                          </td>
                          <td>{field.field}</td>
                          <td>{field.type}</td>
                          <td>
                            <select
                              aria-label={`${field.field} access`}
                              className={styles.accessSelect}
                              onChange={(event) =>
                                setFieldAccess((current) =>
                                  current.map((entry) =>
                                    entry.field === field.field &&
                                    entry.section === field.section
                                      ? {
                                          ...entry,
                                          access: event.target.value as
                                            | "Read"
                                            | "Read & Write"
                                        }
                                      : entry
                                  )
                                )
                              }
                              value={field.access}
                            >
                              <option value="Read">Read</option>
                              <option value="Read & Write">Read & Write</option>
                            </select>
                          </td>
                        </tr>
                      ))}
                  </Fragment>
                ))}
              </tbody>
            </table>
          </div>
        ) : null}

        <button className={styles.saveButton} disabled={pending} type="submit">
          Save
        </button>
      </form>
    </ItChrome>
  );
}
