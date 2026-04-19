(function () {
  "use strict";

  const wpElement = window.wp && window.wp.element;
  if (!wpElement || typeof wpElement.createElement !== "function") {
    return;
  }

  const { createElement: h, Fragment, useCallback, useMemo, useState } = wpElement;

  const STEP_COUNT = 5;
  const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

  function cleanApiBase(input) {
    return String(input || "").replace(/\/+$/, "");
  }

  function safeNumber(input, fallback) {
    const num = Number(input);
    return Number.isFinite(num) ? num : fallback;
  }

  function formatMoney(cents, currency, locale) {
    const amount = Math.max(0, Number(cents || 0));
    try {
      return new Intl.NumberFormat(locale || "en-US", {
        style: "currency",
        currency: String(currency || "USD").toUpperCase(),
        minimumFractionDigits: 2
      }).format(amount / 100);
    } catch {
      return `$${(amount / 100).toFixed(2)}`;
    }
  }

  function toPayload(values, locale) {
    return {
      product_slug: String(values.product_slug || "").trim(),
      injury_slug: String(values.injury_slug || "").trim(),
      diagnosis_summary: String(values.diagnosis_summary || "").trim(),
      diagnosis_date: String(values.diagnosis_date || ""),
      exposure_start: String(values.exposure_start || ""),
      exposure_end: String(values.exposure_end || ""),
      still_using: Boolean(values.still_using),
      timeline: String(values.timeline || "").trim(),
      has_medical_records: Boolean(values.has_medical_records),
      has_prescription_records: Boolean(values.has_prescription_records),
      name: String(values.name || "").trim(),
      email: String(values.email || "").trim(),
      phone: String(values.phone || "").trim(),
      state: String(values.state || "").trim(),
      contact_preference: String(values.contact_preference || "email"),
      locale: String(locale || "en_US"),
      consent: Boolean(values.consent),
      priority_review: Boolean(values.priority_review)
    };
  }

  function focusField(root, name) {
    if (!root || !name) return;
    window.requestAnimationFrame(() => {
      const field = root.querySelector(`[name="${name}"]`);
      if (!field || typeof field.focus !== "function") return;
      field.focus();
    });
  }

  function validateStep(step, values, paymentEnabled) {
    const errors = {};

    if (step === 1) {
      if (!String(values.product_slug || "").trim()) {
        errors.product_slug = "Please provide the product slug.";
      }
    }

    if (step === 2) {
      if (!String(values.diagnosis_summary || "").trim()) {
        errors.diagnosis_summary = "Please summarize the diagnosis before continuing.";
      }
    }

    if (step === 3) {
      if (!String(values.timeline || "").trim()) {
        errors.timeline = "Please provide a treatment timeline.";
      }
    }

    if (step === 4) {
      const name = String(values.name || "").trim();
      const email = String(values.email || "").trim();

      if (!name) {
        errors.name = "Name is required.";
      }

      if (!email) {
        errors.email = "Email is required.";
      } else if (!EMAIL_RE.test(email)) {
        errors.email = "Please provide a valid email address.";
      }

      if (!values.consent) {
        errors.consent = "You must accept consent terms before submitting.";
      }
    }

    if (step === 5 && values.priority_review && !paymentEnabled) {
      errors.priority_review = "Priority review checkout is currently unavailable.";
    }

    const firstField = Object.keys(errors)[0] || "";
    return {
      valid: firstField === "",
      errors,
      firstField,
      message:
        firstField === ""
          ? ""
          : firstField === "priority_review"
            ? "Priority review is unavailable right now. You can still submit your case review."
            : "Please complete required fields before continuing."
    };
  }

  function validateAll(values, paymentEnabled) {
    let merged = {};
    let firstField = "";
    for (let step = 1; step <= STEP_COUNT; step += 1) {
      const result = validateStep(step, values, paymentEnabled);
      merged = { ...merged, ...result.errors };
      if (!firstField && result.firstField) {
        firstField = result.firstField;
      }
    }

    return {
      valid: firstField === "",
      errors: merged,
      firstField,
      message: firstField ? "Please complete required fields before submitting." : ""
    };
  }

  async function requestAttachmentToken(apiBase, submissionId) {
    const response = await fetch(`${apiBase}/case-reviews/${encodeURIComponent(submissionId)}/attachments`, {
      method: "POST",
      headers: {
        Accept: "application/json"
      }
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
      throw new Error(data.message || "Failed to request upload token.");
    }

    return String(data.upload_token || "");
  }

  async function uploadSingleAttachment(apiBase, submissionId, token, file) {
    const formData = new FormData();
    formData.append("upload_token", token);
    formData.append("file", file);

    const response = await fetch(`${apiBase}/case-reviews/${encodeURIComponent(submissionId)}/attachments`, {
      method: "POST",
      body: formData
    });

    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
      throw new Error(data.message || "Attachment upload failed.");
    }

    return data;
  }

  async function submitCaseReview(apiBase, payload, files, onProgress) {
    const response = await fetch(`${apiBase}/case-reviews`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json"
      },
      body: JSON.stringify(payload)
    });

    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
      throw new Error(data.message || "Case review submission failed.");
    }

    const submissionId = String(data.submission_id || "");
    if (!submissionId) {
      throw new Error("Submission ID missing from server response.");
    }

    let uploaded = 0;
    for (const file of files) {
      const token = await requestAttachmentToken(apiBase, submissionId);
      await uploadSingleAttachment(apiBase, submissionId, token, file);
      uploaded += 1;
      onProgress(`Uploading attachments... (${uploaded}/${files.length})`);
    }

    return {
      submissionId,
      uploaded,
      payment: data.payment && typeof data.payment === "object" ? data.payment : null,
      paymentStatus: String(data.payment_status || "not_requested"),
      priorityReview: Boolean(data.priority_review)
    };
  }

  async function startCheckout(apiBase, submissionId) {
    const currentUrl = new URL(window.location.href);
    currentUrl.searchParams.set("submission_id", submissionId);

    const successUrl = new URL(currentUrl.toString());
    successUrl.searchParams.set("payment", "success");

    const cancelUrl = new URL(currentUrl.toString());
    cancelUrl.searchParams.set("payment", "cancelled");

    const response = await fetch(`${apiBase}/case-reviews/${encodeURIComponent(submissionId)}/checkout-session`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json"
      },
      body: JSON.stringify({
        success_url: successUrl.toString(),
        cancel_url: cancelUrl.toString()
      })
    });

    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
      throw new Error(data.message || "Could not start checkout.");
    }

    if (!data.checkout_url) {
      throw new Error("Checkout URL missing from payment response.");
    }

    return String(data.checkout_url);
  }

  function classNames(...items) {
    return items.filter(Boolean).join(" ");
  }

  function TextField(props) {
    const {
      id,
      name,
      label,
      value,
      onChange,
      error,
      type,
      required,
      autoComplete,
      inputMode,
      placeholder,
      spellCheck,
      maxLength
    } = props;

    return h(
      "label",
      { className: classNames("medlaw-field", error && "has-error"), htmlFor: id },
      h("span", { className: "medlaw-field-label" }, label),
      h("input", {
        id,
        name,
        type: type || "text",
        value,
        required: Boolean(required),
        autoComplete: autoComplete || "off",
        inputMode,
        placeholder,
        spellCheck,
        maxLength,
        "aria-invalid": Boolean(error),
        "aria-describedby": error ? `${id}-error` : undefined,
        onChange: (event) => onChange(name, event.target.value)
      }),
      error
        ? h("span", { id: `${id}-error`, className: "medlaw-field-error", role: "alert" }, error)
        : null
    );
  }

  function TextAreaField(props) {
    const { id, name, label, value, onChange, error, rows, required, placeholder, maxLength } = props;

    return h(
      "label",
      { className: classNames("medlaw-field", error && "has-error"), htmlFor: id },
      h("span", { className: "medlaw-field-label" }, label),
      h("textarea", {
        id,
        name,
        value,
        rows: rows || 3,
        required: Boolean(required),
        placeholder,
        maxLength,
        "aria-invalid": Boolean(error),
        "aria-describedby": error ? `${id}-error` : undefined,
        onChange: (event) => onChange(name, event.target.value)
      }),
      error
        ? h("span", { id: `${id}-error`, className: "medlaw-field-error", role: "alert" }, error)
        : null
    );
  }

  function CheckboxField(props) {
    const { id, name, label, checked, onChange, error, required, disabled } = props;

    return h(
      "label",
      {
        className: classNames("medlaw-checkbox-field", error && "has-error", disabled && "is-disabled"),
        htmlFor: id
      },
      h("input", {
        id,
        name,
        type: "checkbox",
        checked: Boolean(checked),
        required: Boolean(required),
        disabled: Boolean(disabled),
        value: "1",
        "aria-invalid": Boolean(error),
        "aria-describedby": error ? `${id}-error` : undefined,
        onChange: (event) => onChange(name, event.target.checked)
      }),
      h("span", { className: "medlaw-checkbox-label" }, label),
      error
        ? h("span", { id: `${id}-error`, className: "medlaw-field-error", role: "alert" }, error)
        : null
    );
  }

  function StepIndicator(props) {
    const { step, current } = props;
    return h(
      "li",
      {
        "data-step-indicator": String(step),
        className: classNames(current === step && "is-active", step < current && "is-complete")
      },
      step === 1
        ? "1. Product"
        : step === 2
          ? "2. Injury"
          : step === 3
            ? "3. Timeline"
            : step === 4
              ? "4. Contact"
              : "5. Confirm"
    );
  }

  function CaseReviewApp(props) {
    const { root, apiBase, locale, paymentEnabled, paymentAmountCents, paymentCurrency } = props;
    const inputPrefix = root.id || "medlaw-case-review";

    const [step, setStep] = useState(1);
    const [values, setValues] = useState({
      product_slug: "",
      exposure_start: "",
      exposure_end: "",
      still_using: false,
      injury_slug: "",
      diagnosis_summary: "",
      diagnosis_date: "",
      timeline: "",
      has_medical_records: false,
      has_prescription_records: false,
      name: "",
      email: "",
      phone: "",
      state: "",
      contact_preference: "email",
      consent: false,
      priority_review: false
    });
    const [files, setFiles] = useState([]);
    const [fieldErrors, setFieldErrors] = useState({});
    const [feedback, setFeedback] = useState({ kind: "", message: "" });
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [isStartingCheckout, setIsStartingCheckout] = useState(false);
    const [result, setResult] = useState(null);

    const summaryRows = useMemo(
      () => [
        ["Product", values.product_slug || "-"],
        ["Diagnosis", values.diagnosis_summary || "-"],
        ["Timeline", values.timeline || "-"],
        ["Name", values.name || "-"],
        ["Email", values.email || "-"],
        ["Phone", values.phone || "-"],
        ["State", values.state || "-"],
        ["Contact", values.contact_preference || "-"],
        ["Priority Review", values.priority_review ? "Requested" : "Standard"]
      ],
      [values]
    );

    const paymentLabel = useMemo(() => {
      const amount = formatMoney(paymentAmountCents, paymentCurrency, locale);
      return `Request priority review (${amount})`;
    }, [paymentAmountCents, paymentCurrency, locale]);

    const setValue = useCallback((name, value) => {
      setValues((prev) => ({ ...prev, [name]: value }));
      setFieldErrors((prev) => {
        if (!prev[name]) return prev;
        const next = { ...prev };
        delete next[name];
        return next;
      });
    }, []);

    const applyValidation = useCallback(
      (validationResult) => {
        setFieldErrors(validationResult.errors);
        if (!validationResult.valid) {
          setFeedback({ kind: "error", message: validationResult.message || "Please check required fields." });
          focusField(root, validationResult.firstField);
          return false;
        }

        setFeedback({ kind: "", message: "" });
        return true;
      },
      [root]
    );

    const onPrev = useCallback(() => {
      if (isSubmitting || step === 1 || result) return;
      setStep((current) => Math.max(1, current - 1));
      setFeedback({ kind: "", message: "" });
    }, [isSubmitting, step, result]);

    const onNext = useCallback(() => {
      if (isSubmitting || result) return;
      const validation = validateStep(step, values, paymentEnabled);
      if (!applyValidation(validation)) return;

      setStep((current) => Math.min(STEP_COUNT, current + 1));
    }, [applyValidation, isSubmitting, paymentEnabled, result, step, values]);

    const onSubmit = useCallback(
      async (event) => {
        event.preventDefault();
        if (isSubmitting || result) return;

        const validation = validateAll(values, paymentEnabled);
        if (!applyValidation(validation)) {
          if (validation.firstField) {
            if (validation.firstField === "product_slug") setStep(1);
            if (validation.firstField === "diagnosis_summary") setStep(2);
            if (validation.firstField === "timeline") setStep(3);
            if (["name", "email", "consent"].includes(validation.firstField)) setStep(4);
            if (validation.firstField === "priority_review") setStep(5);
          }
          return;
        }

        setIsSubmitting(true);
        setFeedback({ kind: "info", message: "Submitting case review..." });

        try {
          const payload = toPayload(values, locale);
          const submitted = await submitCaseReview(apiBase, payload, files, (message) => {
            setFeedback({ kind: "info", message });
          });

          setResult(submitted);
          setStep(STEP_COUNT);
          const needsPayment = Boolean(submitted.priorityReview && submitted.payment && submitted.payment.required);
          setFeedback({
            kind: needsPayment ? "info" : "success",
            message: needsPayment
              ? "Case review submitted. Complete checkout to activate priority review."
              : "Case review submitted successfully."
          });
        } catch (error) {
          const message = error instanceof Error ? error.message : "Submission failed.";
          setFeedback({ kind: "error", message });
        } finally {
          setIsSubmitting(false);
        }
      },
      [apiBase, applyValidation, files, isSubmitting, locale, paymentEnabled, result, values]
    );

    const onCheckout = useCallback(async () => {
      if (!result || isStartingCheckout) return;
      setIsStartingCheckout(true);
      setFeedback({ kind: "info", message: "Starting secure checkout..." });

      try {
        const checkoutUrl = await startCheckout(apiBase, result.submissionId);
        window.location.assign(checkoutUrl);
      } catch (error) {
        const message = error instanceof Error ? error.message : "Could not start checkout.";
        setFeedback({ kind: "error", message });
        setIsStartingCheckout(false);
      }
    }, [apiBase, isStartingCheckout, result]);

    const submissionSummary = result
      ? result.uploaded > 0
        ? `${result.uploaded} attachment(s) uploaded successfully.`
        : "No attachments uploaded."
      : "";

    const showPaymentPanel = Boolean(
      result &&
        result.priorityReview &&
        result.payment &&
        (result.payment.required || result.paymentStatus === "pending" || result.paymentStatus === "unpaid")
    );

    return h(
      Fragment,
      null,
      h("h3", null, "Secure Case Review"),
      h(
        "p",
        { className: "medlaw-case-review-intro" },
        "Complete all steps for individualized review. Submission does not create attorney-client relationship."
      ),
      h(
        "ol",
        {
          className: "medlaw-case-review-stepper",
          "aria-label": "Case review steps",
          hidden: Boolean(result)
        },
        [1, 2, 3, 4, 5].map((item) => h(StepIndicator, { key: item, step: item, current: step }))
      ),
      h(
        "form",
        {
          method: "post",
          noValidate: true,
          onSubmit
        },
        h("input", {
          type: "text",
          name: "website",
          className: "medlaw-honeypot",
          autoComplete: "off",
          tabIndex: -1,
          "aria-hidden": "true",
          defaultValue: ""
        }),

        h(
          "fieldset",
          {
            "data-step-panel": "1",
            className: step === 1 && !result ? "is-active" : "",
            hidden: step !== 1 || Boolean(result)
          },
          h("legend", null, "Step 1: Product and exposure"),
          h(TextField, {
            id: `${inputPrefix}-product_slug`,
            name: "product_slug",
            label: "Product slug",
            value: values.product_slug,
            required: true,
            autoComplete: "off",
            error: fieldErrors.product_slug,
            onChange: setValue
          }),
          h(TextField, {
            id: `${inputPrefix}-exposure_start`,
            name: "exposure_start",
            label: "Approximate start date",
            type: "date",
            value: values.exposure_start,
            autoComplete: "off",
            error: fieldErrors.exposure_start,
            onChange: setValue
          }),
          h(TextField, {
            id: `${inputPrefix}-exposure_end`,
            name: "exposure_end",
            label: "Approximate end date",
            type: "date",
            value: values.exposure_end,
            autoComplete: "off",
            error: fieldErrors.exposure_end,
            onChange: setValue
          }),
          h(CheckboxField, {
            id: `${inputPrefix}-still_using`,
            name: "still_using",
            label: "I am still using this product.",
            checked: values.still_using,
            error: fieldErrors.still_using,
            onChange: setValue
          })
        ),

        h(
          "fieldset",
          {
            "data-step-panel": "2",
            className: step === 2 && !result ? "is-active" : "",
            hidden: step !== 2 || Boolean(result)
          },
          h("legend", null, "Step 2: Injury and diagnosis"),
          h(TextField, {
            id: `${inputPrefix}-injury_slug`,
            name: "injury_slug",
            label: "Injury slug",
            value: values.injury_slug,
            autoComplete: "off",
            error: fieldErrors.injury_slug,
            onChange: setValue
          }),
          h(TextAreaField, {
            id: `${inputPrefix}-diagnosis_summary`,
            name: "diagnosis_summary",
            label: "Diagnosis summary",
            value: values.diagnosis_summary,
            rows: 3,
            required: true,
            maxLength: 1200,
            error: fieldErrors.diagnosis_summary,
            onChange: setValue
          }),
          h(TextField, {
            id: `${inputPrefix}-diagnosis_date`,
            name: "diagnosis_date",
            label: "First diagnosis date",
            type: "date",
            value: values.diagnosis_date,
            autoComplete: "off",
            error: fieldErrors.diagnosis_date,
            onChange: setValue
          })
        ),

        h(
          "fieldset",
          {
            "data-step-panel": "3",
            className: step === 3 && !result ? "is-active" : "",
            hidden: step !== 3 || Boolean(result)
          },
          h("legend", null, "Step 3: Timeline and records"),
          h(TextAreaField, {
            id: `${inputPrefix}-timeline`,
            name: "timeline",
            label: "Treatment timeline",
            value: values.timeline,
            rows: 4,
            required: true,
            maxLength: 2000,
            error: fieldErrors.timeline,
            onChange: setValue
          }),
          h(CheckboxField, {
            id: `${inputPrefix}-has_medical_records`,
            name: "has_medical_records",
            label: "I have medical records available.",
            checked: values.has_medical_records,
            error: fieldErrors.has_medical_records,
            onChange: setValue
          }),
          h(CheckboxField, {
            id: `${inputPrefix}-has_prescription_records`,
            name: "has_prescription_records",
            label: "I have prescription records available.",
            checked: values.has_prescription_records,
            error: fieldErrors.has_prescription_records,
            onChange: setValue
          })
        ),

        h(
          "fieldset",
          {
            "data-step-panel": "4",
            className: step === 4 && !result ? "is-active" : "",
            hidden: step !== 4 || Boolean(result)
          },
          h("legend", null, "Step 4: Contact and consent"),
          h(TextField, {
            id: `${inputPrefix}-name`,
            name: "name",
            label: "Name",
            value: values.name,
            required: true,
            autoComplete: "name",
            maxLength: 100,
            error: fieldErrors.name,
            onChange: setValue
          }),
          h(TextField, {
            id: `${inputPrefix}-email`,
            name: "email",
            label: "Email",
            type: "email",
            value: values.email,
            required: true,
            autoComplete: "email",
            spellCheck: false,
            error: fieldErrors.email,
            onChange: setValue
          }),
          h(TextField, {
            id: `${inputPrefix}-phone`,
            name: "phone",
            label: "Phone",
            type: "tel",
            value: values.phone,
            autoComplete: "tel",
            inputMode: "tel",
            error: fieldErrors.phone,
            onChange: setValue
          }),
          h(TextField, {
            id: `${inputPrefix}-state`,
            name: "state",
            label: "State/Region",
            value: values.state,
            autoComplete: "address-level1",
            error: fieldErrors.state,
            onChange: setValue
          }),
          h(
            "label",
            { className: classNames("medlaw-field", fieldErrors.contact_preference && "has-error"), htmlFor: `${inputPrefix}-contact_preference` },
            h("span", { className: "medlaw-field-label" }, "Preferred contact method"),
            h(
              "select",
              {
                id: `${inputPrefix}-contact_preference`,
                name: "contact_preference",
                value: values.contact_preference,
                onChange: (event) => setValue("contact_preference", event.target.value)
              },
              h("option", { value: "email" }, "Email"),
              h("option", { value: "phone" }, "Phone")
            )
          ),
          h(CheckboxField, {
            id: `${inputPrefix}-consent`,
            name: "consent",
            label: "I agree to privacy and contact terms.",
            checked: values.consent,
            required: true,
            error: fieldErrors.consent,
            onChange: setValue
          })
        ),

        h(
          "fieldset",
          {
            "data-step-panel": "5",
            className: step === 5 && !result ? "is-active" : "",
            hidden: step !== 5 || Boolean(result)
          },
          h("legend", null, "Step 5: Review and submit"),
          h(
            "div",
            { className: "medlaw-review-summary", "data-review-summary": "1" },
            h(
              "ul",
              { className: "medlaw-review-summary-list" },
              summaryRows.map((entry) =>
                h(
                  "li",
                  { key: entry[0] },
                  h("strong", null, `${entry[0]}:`),
                  " ",
                  entry[1]
                )
              )
            )
          ),
          h(
            "label",
            { className: "medlaw-field", htmlFor: `${inputPrefix}-attachments` },
            h("span", { className: "medlaw-field-label" }, "Optional attachments"),
            h("input", {
              id: `${inputPrefix}-attachments`,
              type: "file",
              name: "attachments",
              multiple: true,
              onChange: (event) => {
                const nextFiles = event.target.files ? Array.from(event.target.files) : [];
                setFiles(nextFiles);
              }
            })
          ),
          h(
            "p",
            { className: "has-small-font-size" },
            "Attachments are uploaded to encrypted private storage after submission."
          ),
          h(CheckboxField, {
            id: `${inputPrefix}-priority_review`,
            name: "priority_review",
            label: paymentEnabled
              ? paymentLabel
              : "Priority review is currently unavailable. Submit a standard review.",
            checked: values.priority_review,
            error: fieldErrors.priority_review,
            disabled: !paymentEnabled,
            onChange: setValue
          })
        ),

        h("input", {
          type: "hidden",
          name: "locale",
          value: locale
        }),

        h(
          "div",
          {
            className: classNames(
              "medlaw-case-review-feedback",
              feedback.kind === "error" && "is-error",
              feedback.kind === "success" && "is-success",
              feedback.kind === "info" && "is-info"
            ),
            "aria-live": "polite",
            "data-form-feedback": "1"
          },
          feedback.message
        ),

        h(
          "div",
          {
            className: "medlaw-case-review-actions",
            hidden: Boolean(result)
          },
          h(
            "button",
            {
              type: "button",
              "data-step-prev": "1",
              disabled: isSubmitting || step === 1,
              onClick: onPrev
            },
            "Back"
          ),
          h(
            "button",
            {
              type: "button",
              "data-step-next": "1",
              hidden: step === STEP_COUNT,
              disabled: isSubmitting,
              onClick: onNext
            },
            "Next"
          ),
          h(
            "button",
            {
              type: "submit",
              "data-step-submit": "1",
              hidden: step !== STEP_COUNT,
              disabled: isSubmitting
            },
            isSubmitting ? "Submitting…" : "Submit Review"
          )
        ),

        h(
          "div",
          {
            className: "medlaw-case-review-success",
            "data-success-panel": "1",
            hidden: !result
          },
          h("h4", null, "Submission received"),
          h(
            "p",
            null,
            "Your submission ID: ",
            h("strong", { "data-submission-id": "1" }, result ? result.submissionId : "")
          ),
          h("p", { "data-upload-result": "1" }, submissionSummary),
          showPaymentPanel
            ? h(
              "div",
              { className: "medlaw-case-review-payment" },
              h("h5", null, "Complete Priority Review Checkout"),
              h(
                "p",
                null,
                "Priority review starts after payment confirmation. Standard submissions continue without payment."
              ),
              h(
                "button",
                {
                  type: "button",
                  className: "medlaw-case-review-payment-button",
                  disabled: isStartingCheckout,
                  onClick: onCheckout
                },
                isStartingCheckout ? "Redirecting to Checkout…" : "Pay Securely"
              )
            )
            : null
        )
      )
    );
  }

  function renderInto(root) {
    const apiBase = cleanApiBase(root.getAttribute("data-api-base"));
    if (!apiBase) return;

    const locale = root.getAttribute("data-locale") || "en_US";
    const paymentEnabled = root.getAttribute("data-priority-payment-enabled") === "1";
    const paymentAmountCents = safeNumber(root.getAttribute("data-priority-payment-amount-cents"), 0);
    const paymentCurrency = String(root.getAttribute("data-priority-payment-currency") || "usd").toLowerCase();

    const app = h(CaseReviewApp, {
      root,
      apiBase,
      locale,
      paymentEnabled,
      paymentAmountCents,
      paymentCurrency
    });

    if (typeof wpElement.createRoot === "function") {
      const mount = wpElement.createRoot(root);
      mount.render(app);
      return;
    }

    if (typeof wpElement.render === "function") {
      wpElement.render(app, root);
    }
  }

  function initAll() {
    document.querySelectorAll("[data-medlaw-case-review='1']").forEach((root) => {
      renderInto(root);
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initAll);
  } else {
    initAll();
  }
})();
