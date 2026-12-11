import { useCallback, useEffect, useState } from "react";
import {
  NavLink,
  useBeforeUnload,
  useBlocker,
  useParams,
} from "react-router-dom";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import {
  ArrowRight,
  ArrowUpRight,
  Camera,
  Check,
  ChevronRight,
  Clock3,
  FileText,
  Info,
  ListChecks,
  LockKeyhole,
  Mail,
  MapPin,
  RotateCcw,
  Save,
  Settings2,
  ShieldCheck,
  Sparkles,
} from "lucide-react";
import { __ } from "@/lib/utils";
import { post } from "@/lib/api";
import { Button } from "@/components/ui/button";
import { Input, Textarea } from "@/components/ui/input";
import { Switch } from "@/components/ui/switch";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogTitle,
} from "@/components/ui/dialog";
import { PageHeader, Panel, Spinner, ExternalLink } from "@/components/common";
import { NativePanel } from "@/components/native-panel";
import { RichText } from "@/components/rich-text";
import { Reasons } from "./settings/reasons";

const sections = [
  [
    "general",
    __("Eligibility"),
    Settings2,
    __("Decide when a return is welcome."),
  ],
  [
    "reasons",
    __("Return reasons"),
    ListChecks,
    __("Understand the why behind every return."),
  ],
  [
    "instructions",
    __("Instructions"),
    MapPin,
    __("Make the next step easy for your customers."),
  ],
  [
    "photos",
    __("Photo evidence"),
    Camera,
    __("A clearer picture of every request."),
  ],
  [
    "notifications",
    __("Notifications"),
    Mail,
    __("Keep your customers in the loop."),
  ],
  [
    "policy",
    __("Return policy"),
    FileText,
    __("Set clear expectations, from the start."),
  ],
  [
    "privacy",
    __("Privacy & data"),
    LockKeyhole,
    __("Thoughtful care for customer information."),
  ],
];
const makeDraft = (settings) => ({
  ...settings,
  reasons_text: Object.values(settings.reasons).join("\n"),
});

export function SettingsPage({ bootstrap }) {
  const { section: requestedSection } = useParams();
  const section = sections.some(([key]) => key === requestedSection)
    ? requestedSection
    : "general";
  const [saved, setSaved] = useState(() => makeDraft(bootstrap.settings));
  const [draft, setDraft] = useState(saved);
  const queryClient = useQueryClient();
  const dirty = JSON.stringify(draft) !== JSON.stringify(saved);
  const set = (key, value) =>
    setDraft((previous) => ({ ...previous, [key]: value }));
  const blocker = useBlocker(
    ({ nextLocation }) =>
      dirty && !nextLocation.pathname.startsWith("/settings"),
  );
  useBeforeUnload(
    useCallback(
      (event) => {
        if (dirty) {
          event.preventDefault();
          event.returnValue = "";
        }
      },
      [dirty],
    ),
  );
  useEffect(() => {
    if (!dirty) {
      const fresh = makeDraft(bootstrap.settings);
      setSaved(fresh);
      setDraft(fresh);
    }
  }, [bootstrap.settings]);
  const mutation = useMutation({
    mutationFn: () => post("settings", draft),
    onSuccess: (settings) => {
      const fresh = makeDraft(settings);
      setSaved(fresh);
      setDraft(fresh);
      queryClient.setQueryData(["bootstrap"], (previous) => ({
        ...previous,
        settings,
      }));
      toast.success(__("Your return settings are saved."));
    },
  });
  const current = sections.find(([key]) => key === section);
  const submit = (event) => {
    event.preventDefault();
    mutation.mutate();
  };
  const toggleStatus = (status) =>
    set(
      "statuses",
      draft.statuses.includes(status)
        ? draft.statuses.filter((value) => value !== status)
        : [...draft.statuses, status],
    );
  return (
    <>
      <PageHeader
        eyebrow={__("YOUR STORE. YOUR RETURN EXPERIENCE.")}
        title={__("Return settings")}
        description={__("A few thoughtful details make all the difference.")}
      >
        <span className={`save-status ${dirty ? "unsaved" : ""}`}>
          {dirty ? (
            <>
              <span />
              {__("Unsaved changes")}
            </>
          ) : (
            <>
              <Check size={14} aria-hidden="true" />
              {__("All changes saved")}
            </>
          )}
        </span>
        <Button
          type="submit"
          form="return-settings"
          disabled={!dirty || mutation.isPending}
        >
          {mutation.isPending ? <Spinner /> : <Save />}
          {__("Save changes")}
        </Button>
      </PageHeader>
      <div className="settings-layout">
        <aside className="settings-sidebar">
          <span className="sidebar-label">{__("PREFERENCES")}</span>
          <nav aria-label={__("Settings sections")}>
            {sections.map(([key, label, Icon]) => (
              <NavLink
                key={key}
                to={`/settings/${key}`}
                className={section === key ? "active" : ""}
              >
                <Icon size={16} aria-hidden="true" />
                {label}
                <ChevronRight
                  size={13}
                  className="settings-nav-arrow"
                  aria-hidden="true"
                />
              </NavLink>
            ))}
          </nav>
          <div className="settings-help">
            <span>
              <ShieldCheck size={19} strokeWidth={1.6} aria-hidden="true" />
            </span>
            <strong>{__("Your store, in control.")}</strong>
            <p>
              {__(
                "Your return rules, customer data and decisions stay with you.",
              )}
            </p>
          </div>
        </aside>
        <div className="settings-content">
          <div className="settings-section-heading">
            <h2>{current[1]}</h2>
            <p>{current[3]}</p>
          </div>
          {mutation.error && (
            <div className="error-state" role="alert">
              <Info size={20} aria-hidden="true" />
              <p>{mutation.error.message}</p>
            </div>
          )}
          <form id="return-settings" onSubmit={submit}>
            <fieldset
              disabled={mutation.isPending}
              aria-busy={mutation.isPending}
            >
              {section === "general" && (
                <div className="eligibility-layout">
                  <div>
                    <Panel
                      title={__("The return window")}
                      description={__(
                        "Give your customers time to find their perfect fit.",
                      )}
                    >
                      <div className="field">
                        <label htmlFor="return-days">
                          {__("Accept returns within")}
                        </label>
                        <div className="number-with-unit">
                          <Input
                            id="return-days"
                            type="number"
                            min="1"
                            max="365"
                            step="1"
                            required
                            value={draft.days}
                            onChange={(event) =>
                              set("days", event.target.value)
                            }
                          />
                          <span>{__("days")}</span>
                        </div>
                        <p className="field-hint">
                          {__("Choose a window between 1 and 365 days.")}
                        </p>
                      </div>
                      <fieldset className="basis-fieldset">
                        <legend>{__("Start counting from")}</legend>
                        {[
                          [
                            "created",
                            __("Order placed"),
                            __("The date and time the order was created."),
                          ],
                          [
                            "delivered",
                            __("Recorded delivery"),
                            __("The delivery date recorded by your team."),
                          ],
                        ].map(([value, title, description]) => (
                          <label
                            key={value}
                            className={`radio-card ${draft.basis === value ? "selected" : ""}`}
                          >
                            <input
                              type="radio"
                              name="return-basis"
                              value={value}
                              checked={draft.basis === value}
                              onChange={() => set("basis", value)}
                            />
                            <span>
                              <strong>{title}</strong>
                              <small>{description}</small>
                            </span>
                          </label>
                        ))}
                      </fieldset>
                      {draft.basis === "delivered" && (
                        <p className="inline-info">
                          <Info size={15} aria-hidden="true" />
                          {__(
                            "Orders need a recorded delivery date. Completion dates are not used as a substitute.",
                          )}
                        </p>
                      )}
                    </Panel>
                    <Panel
                      title={__("Eligible orders")}
                      description={__(
                        "Choose which order statuses allow a return request.",
                      )}
                    >
                      <div className="status-choices">
                        {[
                          ["processing", __("Processing")],
                          ["completed", __("Completed")],
                        ].map(([value, label]) => (
                          <label
                            key={value}
                            className={
                              draft.statuses.includes(value) ? "selected" : ""
                            }
                          >
                            <input
                              type="checkbox"
                              checked={draft.statuses.includes(value)}
                              onChange={() => toggleStatus(value)}
                            />
                            {label}
                          </label>
                        ))}
                      </div>
                      {!draft.statuses.length && (
                        <p className="field-error">
                          {__("Select at least one order status.")}
                        </p>
                      )}
                      <p className="field-hint">
                        {__("Individual product exclusions still apply.")}
                      </p>
                    </Panel>
                  </div>
                  <aside>
                    <div className="policy-preview">
                      <span className="preview-icon">
                        <RotateCcw size={22} aria-hidden="true" />
                      </span>
                      <span className="eyebrow">
                        {__("YOUR RETURN PROMISE")}
                      </span>
                      <p className="preview-number">
                        {draft.days || "—"}
                        <span>{__("days")}</span>
                      </p>
                      <p>{__("A little peace of mind with every order.")}</p>
                      <div>
                        <span>{__("Window starts")}</span>
                        <strong>
                          {draft.basis === "created"
                            ? __("When the order is placed")
                            : __("On recorded delivery")}
                        </strong>
                      </div>
                      <div>
                        <span>{__("Eligible orders")}</span>
                        <strong>
                          {draft.statuses
                            .map((value) =>
                              value === "processing"
                                ? __("Processing")
                                : __("Completed"),
                            )
                            .join(" & ") || "—"}
                        </strong>
                      </div>
                      <span className="preview-note">
                        <Sparkles size={13} aria-hidden="true" />
                        {__("A preview of your current preferences")}
                      </span>
                    </div>
                    <p className="timezone-note">
                      <Clock3 size={14} aria-hidden="true" />
                      {__("Store timezone")}: {bootstrap.timezone || "UTC"}
                    </p>
                  </aside>
                </div>
              )}
              {section === "reasons" && (
                <Panel
                  title={__("Make it easy to tell you why")}
                  description={__(
                    "Customers select one reason for their whole return request.",
                  )}
                >
                  <Reasons
                    value={draft.reasons_text}
                    onChange={(value) => set("reasons_text", value)}
                  />
                </Panel>
              )}
              {section === "instructions" && (
                <>
                  <Panel
                    title={__("Where should returns go?")}
                    description={__(
                      "Share the address customers should use after approval.",
                    )}
                  >
                    <div className="field">
                      <label htmlFor="return-address">
                        {__("Return address")}
                      </label>
                      <Textarea
                        id="return-address"
                        rows={4}
                        maxLength={1500}
                        value={draft.address}
                        onChange={(event) => set("address", event.target.value)}
                        placeholder={__(
                          "Business name, street address, city and postal code",
                        )}
                      />
                    </div>
                  </Panel>
                  <Panel
                    title={__("A helpful next step")}
                    description={__(
                      "These instructions are sent to customers when you approve a return.",
                    )}
                  >
                    <RichText
                      disabled={mutation.isPending}
                      value={draft.instructions}
                      onChange={(value) => set("instructions", value)}
                    />
                    <p className="inline-info">
                      <Info size={15} aria-hidden="true" />
                      {__(
                        "Approving a return shares instructions. Refunds are reviewed separately after the products arrive.",
                      )}
                    </p>
                  </Panel>
                </>
              )}
              {section === "photos" && (
                <Panel
                  title={__("A picture can make things clearer")}
                  description={__(
                    "Let customers include optional photos with their request.",
                  )}
                >
                  <div className="toggle-setting">
                    <div>
                      <label htmlFor="allow-photos">
                        {__("Allow photo evidence")}
                      </label>
                      <p>{__("Up to three photos per return request.")}</p>
                    </div>
                    <Switch
                      id="allow-photos"
                      checked={draft.uploads}
                      onCheckedChange={(value) => set("uploads", value)}
                    />
                  </div>
                  <div className="photo-guidelines">
                    <Camera size={28} strokeWidth={1.2} aria-hidden="true" />
                    <div>
                      <strong>{__("Private by design")}</strong>
                      <p>
                        {__(
                          "JPEG, PNG or WebP. Up to 2 MiB and 20 megapixels per image. Photos are kept in private storage outside your public website.",
                        )}
                      </p>
                    </div>
                  </div>
                </Panel>
              )}
              {section === "notifications" && (
                <Panel
                  title={__("The right message, at the right moment")}
                  description={__(
                    "Seven WooCommerce emails keep your team and customers up to date.",
                  )}
                >
                  <div className="email-management-action">
                    <Button asChild variant="outline">
                      <a href={bootstrap.urls.emails}>
                        {__("Manage emails")}
                        <ArrowUpRight aria-hidden="true" />
                      </a>
                    </Button>
                  </div>
                  <div className="email-list">
                    {[
                      __("New request · Team notification"),
                      __("Request submitted"),
                      __("Return approved"),
                      __("Return rejected"),
                      __("Products received"),
                      __("Refund recorded"),
                      __("Return completed"),
                    ].map((label, index) => (
                      <div key={label}>
                        <span className="email-icon">
                          <Mail size={16} aria-hidden="true" />
                        </span>
                        <span>
                          <strong>{label}</strong>
                          <small>
                            {index === 0
                              ? __("Sent to your team")
                              : __("Sent to the customer")}
                          </small>
                        </span>
                      </div>
                    ))}
                  </div>
                  <p className="field-hint">
                    {__(
                      "Manage recipients, subjects and email styling in WooCommerce email settings.",
                    )}
                  </p>
                </Panel>
              )}
              {section === "privacy" && (
                <>
                  <Panel
                    title={__("Keep only what you need")}
                    description={__(
                      "Choose how long to retain evidence and notes on resolved returns.",
                    )}
                  >
                    <div className="field">
                      <label htmlFor="retention-days">
                        {__("Retention period")}
                      </label>
                      <div className="number-with-unit">
                        <Input
                          id="retention-days"
                          type="number"
                          min="0"
                          max="3650"
                          step="1"
                          required
                          value={draft.retention_days}
                          onChange={(event) =>
                            set("retention_days", event.target.value)
                          }
                        />
                        <span>{__("days")}</span>
                      </div>
                      <p className="field-hint">
                        {__(
                          "Set to 0 to turn off automatic cleanup. Open and unresolved returns are protected. Financial links are retained.",
                        )}
                      </p>
                    </div>
                    <div className="inline-info">
                      <ShieldCheck size={17} aria-hidden="true" />
                      <span>
                        {__(
                          "Personal data exports and erasure use WordPress privacy tools. Manage hosting backups separately.",
                        )}
                      </span>
                    </div>
                    <div className="privacy-links">
                      <ExternalLink href={bootstrap.urls.export}>
                        {__("Export personal data")}
                      </ExternalLink>
                      <ExternalLink href={bootstrap.urls.erase}>
                        {__("Erase personal data")}
                      </ExternalLink>
                    </div>
                  </Panel>
                  <Panel
                    title={__("When the plugin is removed")}
                    className="danger-zone"
                  >
                    <div className="toggle-setting">
                      <div>
                        <label htmlFor="delete-data">
                          {__("Delete plugin data on uninstall")}
                        </label>
                        <p>
                          {__(
                            "Permanently remove plugin-owned return data when uninstalling. WooCommerce orders and refunds are preserved.",
                          )}
                        </p>
                      </div>
                      <Switch
                        id="delete-data"
                        checked={draft.delete_data}
                        onCheckedChange={(value) => set("delete_data", value)}
                      />
                    </div>
                  </Panel>
                </>
              )}
              {[
                "general",
                "reasons",
                "instructions",
                "photos",
                "privacy",
              ].includes(section) && (
                <div className="settings-form-footer">
                  <span>{__("Make the experience yours.")}</span>
                  <Button type="submit" disabled={!dirty || mutation.isPending}>
                    {mutation.isPending ? <Spinner /> : <Check />}
                    {__("Save changes")}
                  </Button>
                </div>
              )}
            </fieldset>
          </form>
          {section === "photos" && (
            <div className="storage-status">
              <NativePanel html={bootstrap.storage_html} />
            </div>
          )}
          {section === "policy" && (
            <Panel
              title={__("Clear expectations. Fewer surprises.")}
              description={__(
                "Create a return policy draft using your saved settings.",
              )}
            >
              <div className="policy-intro">
                <span className="policy-document">
                  <FileText size={38} strokeWidth={1.2} aria-hidden="true" />
                </span>
                <div>
                  <h3>{__("Your policy, in your words.")}</h3>
                  <p>
                    {__(
                      "Start with a useful draft, add your store’s details and review it before publishing.",
                    )}
                  </p>
                </div>
              </div>
              {dirty && (
                <p className="inline-info">
                  <Info size={15} aria-hidden="true" />
                  {__(
                    "Save your changes first so the draft uses your latest preferences.",
                  )}
                </p>
              )}
              <NativePanel html={bootstrap.policy_html} />
            </Panel>
          )}
        </div>
      </div>
      <Dialog
        open={blocker.state === "blocked"}
        onOpenChange={(open) => !open && blocker.reset?.()}
      >
        <DialogContent>
          <DialogTitle>{__("Keep your changes?")}</DialogTitle>
          <DialogDescription>
            {__(
              "You have unsaved return settings. Stay here to save them, or discard them to leave.",
            )}
          </DialogDescription>
          <div className="dialog-actions">
            <Button variant="outline" onClick={() => blocker.reset()}>
              {__("Keep editing")}
            </Button>
            <Button variant="destructive" onClick={() => blocker.proceed()}>
              {__("Discard changes")}
            </Button>
          </div>
        </DialogContent>
      </Dialog>
    </>
  );
}
