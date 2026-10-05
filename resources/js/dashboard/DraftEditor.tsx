import { useState } from "react";
import { Button, Dialog, Field, SampleNote } from "./primitives";

export type DraftField = {
  name: string;
  label: string;
  value?: string | number;
  type?: "text" | "number" | "date" | "datetime-local" | "textarea";
  options?: string[];
  min?: number;
  max?: number;
  required?: boolean;
  hint?: string;
};

export default function DraftEditor({
  title,
  fields,
  onClose,
  onDraft,
}: {
  title: string;
  fields: DraftField[];
  onClose: () => void;
  onDraft: (values: Record<string, string>) => void;
}) {
  const [error, setError] = useState("");
  return (
    <Dialog title={title} onClose={onClose} wide>
      <form
        onSubmit={(event) => {
          event.preventDefault();
          const values = Object.fromEntries(
            new FormData(event.currentTarget).entries(),
          ) as Record<string, string>;
          if (values.start && values.end && values.end < values.start) {
            setError("La fecha final debe ser igual o posterior a la inicial.");
            return;
          }
          if (values.code && !/^[A-Z0-9_-]{3,24}$/.test(values.code)) {
            setError(
              "Usa 3–24 caracteres: mayúsculas, números, guiones o guion bajo.",
            );
            return;
          }
          onDraft(values);
          onClose();
        }}
      >
        <div className="form-grid">
          {fields.map((field) => (
            <Field key={field.name} label={field.label} hint={field.hint}>
              {field.options ? (
                <select
                  name={field.name}
                  defaultValue={field.value}
                  required={field.required ?? true}
                >
                  {field.options.map((option) => (
                    <option key={option}>{option}</option>
                  ))}
                </select>
              ) : field.type === "textarea" ? (
                <textarea
                  name={field.name}
                  defaultValue={field.value}
                  required={field.required ?? true}
                  maxLength={1200}
                />
              ) : (
                <input
                  name={field.name}
                  type={field.type ?? "text"}
                  defaultValue={field.value}
                  min={field.min}
                  max={field.max}
                  required={field.required ?? true}
                  maxLength={200}
                  step={field.type === "number" ? "0.01" : undefined}
                />
              )}
            </Field>
          ))}
        </div>
        {error && (
          <p className="form-error" role="alert">
            {error}
          </p>
        )}
        <SampleNote />
        <div className="form-actions">
          <Button type="button" variant="secondary" onClick={onClose}>
            Cancelar
          </Button>
          <Button type="submit">Aplicar borrador local</Button>
        </div>
      </form>
    </Dialog>
  );
}
